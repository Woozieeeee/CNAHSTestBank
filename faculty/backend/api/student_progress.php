<?php
/**
 * Student Progress API
 * Handles student progress tracking, performance analytics, and reporting
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
header('Content-Type: application/json');

// Include required files
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Initialize database
$database = new Database();
$db = $database->getConnection();

// Debug: Log session contents
error_log("Student Progress API - Session contents: " . print_r($_SESSION, true));

// Check authentication - support multiple session formats
$faculty_id = null;
if (isset($_SESSION['user']['id'])) {
    $faculty_id = $_SESSION['user']['id'];
} elseif (isset($_SESSION['user_id'])) {
    $faculty_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['faculty_user_id'])) {
    $faculty_id = $_SESSION['faculty_user_id'];
} elseif (isset($_SESSION['faculty_id'])) {
    $faculty_id = $_SESSION['faculty_id'];
} elseif (isset($_SESSION['id'])) {
    $faculty_id = $_SESSION['id'];
}

if (!$faculty_id) {
    error_log("Student Progress API - No faculty_id found. Session: " . print_r($_SESSION, true));
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please log in.',
        'debug' => 'No faculty ID found in session',
        'session_keys' => array_keys($_SESSION),
        'session_snapshot' => $_SESSION
    ]);
    exit;
}

// Check role - support multiple session formats
$role = null;
if (isset($_SESSION['user']['role'])) {
    $role = $_SESSION['user']['role'];
} elseif (isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
}

// Log role check
error_log("Student Progress API - Role: " . ($role ?? 'NULL'));

if (strtolower((string)$role) !== 'faculty') {
    error_log("Student Progress API - Role check failed. Expected 'faculty', got: " . ($role ?? 'NULL'));
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Access denied. Faculty only.',
        'debug' => 'Role mismatch'
    ]);
    exit;
}

// Get action
$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'courses':
            getCourses($db, $faculty_id);
            break;
        case 'overview':
            getOverview($db, $faculty_id);
            break;
        case 'list':
            getStudentsList($db, $faculty_id);
            break;
        case 'details':
            getStudentDetails($db, $faculty_id);
            break;
        case 'export':
            exportData($db, $faculty_id);
            break;
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
} catch (Exception $e) {
    error_log("Student Progress API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

/**
 * Get faculty courses
 */
function getCourses($db, $faculty_id) {
    $query = "SELECT DISTINCT s.id, s.code, s.name, COUNT(DISTINCT ss.student_id) as student_count
              FROM section_faculty sf
              INNER JOIN sections s ON s.id = sf.section_id
              LEFT JOIN section_students ss ON ss.section_id = s.id AND ss.status = 'active'
              WHERE sf.faculty_id = :faculty_id AND sf.status = 'active' AND s.status = 'active'
              GROUP BY s.id, s.code, s.name
              ORDER BY s.code, s.name";

    $stmt = $db->prepare($query);
    $stmt->bindValue(':faculty_id', (int)$faculty_id, PDO::PARAM_INT);
    $stmt->execute();

    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'courses' => $courses
    ]);
}

/**
 * Get overview statistics and charts
 */
function getOverview($db, $faculty_id) {
    $sectionId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : null;

    $params = [
        ':faculty_id' => (int)$faculty_id
    ];
    $baseCondition = "sf.faculty_id = :faculty_id AND sf.status = 'active' AND ss.status = 'active'";
    if (!empty($sectionId)) {
        $baseCondition .= " AND ss.section_id = :section_id";
        $params[':section_id'] = $sectionId;
    }

    $statsQuery = "SELECT 
        COUNT(DISTINCT ss.student_id) AS total_students,
        COALESCE(ROUND(AVG(CASE WHEN es.status IN ('completed', 'terminated') THEN es.score ELSE NULL END), 1), 0) AS class_average,
        COUNT(DISTINCT CASE WHEN es.score >= 75 AND es.status IN ('completed', 'terminated') THEN ss.student_id END) AS passing_students,
        COUNT(DISTINCT CASE WHEN (es.score < 70 OR es.score IS NULL) AND es.status IN ('completed', 'terminated') THEN ss.student_id END) AS at_risk_count
    FROM section_students ss
    INNER JOIN section_faculty sf ON sf.section_id = ss.section_id
    LEFT JOIN exam_participants ep ON ep.section_id = ss.section_id AND ep.student_id = ss.student_id
    LEFT JOIN exam_sessions es ON es.exam_id = ep.exam_id AND es.student_id = ep.student_id AND es.status IN ('completed', 'terminated')
    WHERE {$baseCondition}";

    $stmt = $db->prepare($statsQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
        'total_students' => 0,
        'class_average' => 0,
        'passing_students' => 0,
        'at_risk_count' => 0
    ];

    $stats['passing_rate'] = $stats['total_students'] > 0
        ? round(($stats['passing_students'] / $stats['total_students']) * 100, 1)
        : 0;

    $trendParams = $params;
    $trendCondition = "sf.faculty_id = :faculty_id AND sf.status = 'active'";
    if (!empty($sectionId)) {
        $trendCondition .= " AND ep.section_id = :section_id";
    }

    $trendQuery = "SELECT 
        DATE_FORMAT(es.completed_at, '%Y-%m-%d') AS week_date,
        ROUND(AVG(es.score), 1) AS avg_score
    FROM exam_sessions es
    INNER JOIN exam_participants ep ON ep.exam_id = es.exam_id AND ep.student_id = es.student_id
    INNER JOIN section_faculty sf ON sf.section_id = ep.section_id
    WHERE {$trendCondition}
        AND es.status IN ('completed', 'terminated')
        AND es.completed_at >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
    GROUP BY DATE(es.completed_at)
    ORDER BY es.completed_at ASC
    LIMIT 8";

    $stmt = $db->prepare($trendQuery);
    foreach ($trendParams as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $stmt->execute();
    $trend = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $trendLabels = [];
    $trendValues = [];
    foreach ($trend as $row) {
        $trendLabels[] = date('M d', strtotime($row['week_date']));
        $trendValues[] = (float)$row['avg_score'];
    }

    $distributionParams = $trendParams;
    $distributionCondition = $trendCondition;

    $distQuery = "SELECT 
        COUNT(CASE WHEN avg_score >= 90 THEN 1 END) AS excellent,
        COUNT(CASE WHEN avg_score >= 80 AND avg_score < 90 THEN 1 END) AS good,
        COUNT(CASE WHEN avg_score >= 70 AND avg_score < 80 THEN 1 END) AS average,
        COUNT(CASE WHEN avg_score < 70 OR avg_score IS NULL THEN 1 END) AS needs_improvement
    FROM (
        SELECT 
            ep.student_id,
            COALESCE(AVG(es.score), 0) AS avg_score
        FROM exam_sessions es
        INNER JOIN exam_participants ep ON ep.exam_id = es.exam_id AND ep.student_id = es.student_id
        INNER JOIN section_faculty sf ON sf.section_id = ep.section_id
        WHERE {$distributionCondition}
            AND es.status IN ('completed', 'terminated')
        GROUP BY ep.student_id
    ) AS student_averages";

    $stmt = $db->prepare($distQuery);
    foreach ($distributionParams as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $stmt->execute();
    $distribution = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
        'excellent' => 0,
        'good' => 0,
        'average' => 0,
        'needs_improvement' => 0
    ];

    echo json_encode([
        'success' => true,
        'statistics' => $stats,
        'charts' => [
            'performance_trend' => [
                'labels' => $trendLabels,
                'values' => $trendValues
            ],
            'distribution' => $distribution
        ]
    ]);
}

/**
 * Get students list with progress
 */
function getStudentsList($db, $faculty_id) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    $sectionId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : null;
    $performance = $_GET['performance'] ?? null;
    $search = $_GET['search'] ?? null;

    $conditions = [
        "sf.faculty_id = :faculty_id",
        "sf.status = 'active'",
        "ss.status = 'active'"
    ];

    $params = [
        ':faculty_id' => (int)$faculty_id
    ];

    if (!empty($sectionId)) {
        $conditions[] = "ss.section_id = :section_id";
        $params[':section_id'] = $sectionId;
    }

    if (!empty($search)) {
        $conditions[] = "(u.first_name LIKE :search1 OR u.last_name LIKE :search2 OR u.email LIKE :search3 OR u.id_number LIKE :search4)";
        $params[':search1'] = "%{$search}%";
        $params[':search2'] = "%{$search}%";
        $params[':search3'] = "%{$search}%";
        $params[':search4'] = "%{$search}%";
    }

    $where = implode(' AND ', $conditions);

    $query = "SELECT 
        u.id,
        u.id_number,
        u.first_name,
        u.last_name,
        u.email,
        u.profile_picture,
        ss.section_id,
        s.code AS section_code,
        s.name AS section_name,
        COALESCE(ROUND(AVG(CASE WHEN es.status IN ('completed', 'terminated') THEN es.score ELSE NULL END), 1), 0) AS average_score,
        COUNT(DISTINCT CASE WHEN es.status = 'terminated' THEN es.id END) AS terminated_count,
        COUNT(DISTINCT CASE WHEN es.score = 0 AND es.status IN ('completed', 'terminated') THEN es.id END) AS zero_score_count,
        (COUNT(DISTINCT ep.exam_id) - COUNT(DISTINCT CASE WHEN es.status IN ('completed', 'terminated') THEN es.exam_id END)) AS missed_count,
        0 AS attendance_rate,
        COALESCE(ROUND((COUNT(DISTINCT CASE WHEN es.status IN ('completed', 'terminated') THEN es.id END) / NULLIF(COUNT(DISTINCT ep.exam_id), 0)) * 100, 1), 0) AS completion_rate
    FROM section_students ss
    INNER JOIN section_faculty sf ON sf.section_id = ss.section_id
    INNER JOIN sections s ON s.id = ss.section_id
    INNER JOIN users u ON u.id = ss.student_id
    LEFT JOIN exam_participants ep ON ep.section_id = ss.section_id AND ep.student_id = ss.student_id
    LEFT JOIN exam_sessions es ON es.exam_id = ep.exam_id AND es.student_id = ep.student_id
    WHERE {$where}
    GROUP BY u.id, ss.section_id
    ORDER BY u.last_name, u.first_name
    LIMIT :limit OFFSET :offset";

    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $type = strpos($key, ':search') !== false ? PDO::PARAM_STR : PDO::PARAM_INT;
        $stmt->bindValue($key, $value, $type);
    }
    $stmt->bindValue(':limit', max(1, (int)$limit), PDO::PARAM_INT);
    $stmt->bindValue(':offset', max(0, (int)$offset), PDO::PARAM_INT);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($performance) {
        $students = array_filter($students, function ($student) use ($performance) {
            $score = (float)$student['average_score'];
            return match ($performance) {
                'excellent' => $score >= 90,
                'good' => $score >= 80 && $score < 90,
                'average' => $score >= 70 && $score < 80,
                'needs-improvement' => $score < 70,
                default => true,
            };
        });
        $students = array_values($students);
    }

    $countQuery = "SELECT COUNT(DISTINCT ss.student_id) AS total
        FROM section_students ss
        INNER JOIN section_faculty sf ON sf.section_id = ss.section_id
        INNER JOIN users u ON u.id = ss.student_id
        WHERE {$where}";

    $countStmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $type = strpos($key, ':search') !== false ? PDO::PARAM_STR : PDO::PARAM_INT;
        $countStmt->bindValue($key, $value, $type);
    }
    $countStmt->execute();
    $total = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    echo json_encode([
        'success' => true,
        'students' => $students,
        'total' => $total,
        'page' => $page,
        'limit' => $limit
    ]);
}

/**
 * Get student details
 */
function getStudentDetails($db, $faculty_id) {
    $student_id = $_GET['student_id'] ?? null;
    
    if (!$student_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Student ID is required'
        ]);
        return;
    }
    
    // Get student info
    $query = "SELECT 
        u.id,
        u.username as student_id,
        u.first_name,
        u.last_name,
        u.email,
        c.id as course_id,
        c.course_code,
        c.course_name,
        s.name as section_name,
        COALESCE(ROUND(AVG(CASE WHEN es.status IN ('completed', 'terminated') THEN es.score ELSE NULL END), 1), 0) as average_score,
        (COUNT(DISTINCT ep.exam_id) - COUNT(DISTINCT CASE WHEN es.status IN ('completed', 'terminated') THEN es.exam_id END)) as missed_exams,
        COALESCE(ROUND((COUNT(DISTINCT CASE WHEN es.status IN ('completed', 'terminated') THEN es.id END) / NULLIF(COUNT(DISTINCT ep.exam_id), 0)) * 100, 1), 0) as completion_rate
    FROM users u
    INNER JOIN section_students ss ON u.id = ss.student_id
    INNER JOIN section_faculty sf ON ss.section_id = sf.section_id
    INNER JOIN sections s ON ss.section_id = s.id
    INNER JOIN courses c ON s.course_id = c.id
    LEFT JOIN exam_participants ep ON ep.section_id = ss.section_id AND ep.student_id = ss.student_id
    LEFT JOIN exam_sessions es ON es.exam_id = ep.exam_id AND es.student_id = ep.student_id
    LEFT JOIN attendance a ON u.id = a.student_id
    LEFT JOIN lectures l ON c.id = l.course_id
    WHERE u.id = :student_id 
        AND sf.faculty_id = :faculty_id
        AND ss.status = 'active'
        AND sf.status = 'active'
    GROUP BY u.id, c.id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':faculty_id', $faculty_id);
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Student not found',
            'debug' => 'No active section assignment found for this faculty and student.'
        ]);
        return;
    }
    
    // Get exam history
    $examQuery = "SELECT 
        ex.title as exam_title,
        es.score,
        es.completed_at
    FROM exam_sessions es
    INNER JOIN exam_participants ep ON es.exam_id = ep.exam_id AND es.student_id = ep.student_id
    INNER JOIN sections s ON ep.section_id = s.id
    INNER JOIN section_faculty sf ON s.id = sf.section_id
    INNER JOIN exams ex ON es.exam_id = ex.id
    WHERE es.student_id = :student_id 
        AND sf.faculty_id = :faculty_id
        AND es.status IN ('completed', 'terminated')
        AND sf.status = 'active'
    GROUP BY es.id
    ORDER BY es.completed_at DESC";
    
    $stmt = $db->prepare($examQuery);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':faculty_id', $faculty_id);
    $stmt->execute();
    $student['exam_history'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'student' => $student
    ]);
}

/**
 * Export data to CSV
 */
function exportData($db, $faculty_id) {
    $course_id = $_GET['course_id'] ?? null;
    $performance = $_GET['performance'] ?? null;
    $search = $_GET['search'] ?? null;
    
    // Build WHERE clause
    $conditions = [
        "sf.faculty_id = :faculty_id",
        "sf.status = 'active'",
        "ss.status = 'active'"
    ];
    $params = [':faculty_id' => $faculty_id];

    if ($course_id) {
        $conditions[] = "ss.section_id = :course_id";
        $params[':course_id'] = $course_id;
    }
    if ($search) {
        $conditions[] = "(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search OR u.id_number LIKE :search)";
        $params[':search'] = "%$search%";
    }

    $where = implode(' AND ', $conditions);
    
    // Get students with updated schema
    $query = "SELECT 
        u.id_number as 'Student ID',
        CONCAT(u.first_name, ' ', u.last_name) as 'Name',
        u.email as 'Email',
        s.code as 'Section Code',
        s.name as 'Section Name',
        COALESCE(ROUND(AVG(CASE WHEN es.status IN ('completed', 'terminated') THEN es.score ELSE NULL END), 1), 0) as 'Average Score',
        COALESCE(ROUND((COUNT(DISTINCT CASE WHEN es.status IN ('completed', 'terminated') THEN es.id END) / NULLIF(COUNT(DISTINCT ep.exam_id), 0)) * 100, 1), 0) as 'Completion Rate',
        (COUNT(DISTINCT ep.exam_id) - COUNT(DISTINCT CASE WHEN es.status IN ('completed', 'terminated') THEN es.exam_id END)) as 'Missed Exams'
    FROM section_students ss
    INNER JOIN section_faculty sf ON sf.section_id = ss.section_id
    INNER JOIN sections s ON s.id = ss.section_id
    INNER JOIN users u ON u.id = ss.student_id
    LEFT JOIN exam_participants ep ON ep.section_id = ss.section_id AND ep.student_id = ss.student_id
    LEFT JOIN exam_sessions es ON es.exam_id = ep.exam_id AND es.student_id = ep.student_id
    WHERE $where
    GROUP BY u.id, s.id
    ORDER BY u.last_name, u.first_name";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="student_progress_' . date('Y-m-d') . '.csv"');
    
    // Output CSV
    $output = fopen('php://output', 'w');
    
    // Write headers
    if (!empty($students)) {
        fputcsv($output, array_keys($students[0]));
        
        // Write data
        foreach ($students as $student) {
            fputcsv($output, $student);
        }
    } else {
        // Write headers even if empty
        fputcsv($output, ['Student ID', 'Name', 'Email', 'Section Code', 'Section Name', 'Average Score', 'Completion Rate', 'Missed Exams']);
    }
    
    fclose($output);
    exit;
}
