<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Log function for debugging
function logDebug($message, $data = null) {
    error_log("[VIOLATIONS_LIST] " . $message . ($data ? " | Data: " . json_encode($data) : ""));
}

// Start session first
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

logDebug("Request started", [
    'method' => $_SERVER['REQUEST_METHOD'],
    'query' => $_GET,
    'session_id' => session_id(),
    'user_id' => $_SESSION['user_id'] ?? 'none',
    'role' => $_SESSION['role'] ?? 'none'
]);

// Enforce authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    logDebug("Authentication failed", [
        'has_user_id' => isset($_SESSION['user_id']),
        'role' => $_SESSION['role'] ?? 'none'
    ]);
    
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in as faculty.']);
    exit();
}

// Include database connection
require_once __DIR__ . '/../../../config/database.php';

try {
    logDebug("Starting violations list request");
    
    $database = new Database();
    $db = $database->getConnection();
    
    logDebug("Database connection established");
    
    $facultyId = $_SESSION['user_id'];
    logDebug("Faculty ID", ['faculty_id' => $facultyId]);
    
    // Handle preflight requests
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
    
    // Get pagination parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    // Get search and filter parameters
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $semester = $_GET['semester'] ?? 'current';
    $courseId = $_GET['course'] ?? '';
    
    // Build WHERE clause using SECTION-BASED logic
    // We join section_faculty to ensure the faculty teaches the section the student is in
    $whereConditions = ["1=1"];
    $whereConditions[] = "sf.faculty_id = :faculty_id";
    $whereConditions[] = "sf.status = 'active'";
    $whereConditions[] = "ss.status = 'active'";
    
    $params = [':faculty_id' => $facultyId];
    
    if (!empty($search)) {
        $searchWildcard = '%' . $search . '%';
        $whereConditions[] = "(" .
            "u.first_name LIKE :search1 OR " .
            "u.last_name LIKE :search2 OR " .
            "CONCAT(u.first_name, ' ', u.last_name) LIKE :search3 OR " .
            "u.id_number LIKE :search4 OR " .
            "ex.title LIKE :search5 OR " .
            "v.type LIKE :search6 OR " .
            "s.name LIKE :search7 OR " .
            "v.status LIKE :search8 OR " .
            "DATE_FORMAT(v.detected_at, '%Y-%m-%d %H:%i:%s') LIKE :search9" .
        ")";
        $params[':search1'] = $searchWildcard;
        $params[':search2'] = $searchWildcard;
        $params[':search3'] = $searchWildcard;
        $params[':search4'] = $searchWildcard;
        $params[':search5'] = $searchWildcard;
        $params[':search6'] = $searchWildcard;
        $params[':search7'] = $searchWildcard;
        $params[':search8'] = $searchWildcard;
        $params[':search9'] = $searchWildcard;
    }
    
    if (!empty($status)) {
        $whereConditions[] = "v.status = :status";
        $params[':status'] = $status;
    }
    
    if (!empty($courseId)) {
        // Here courseId refers to the COURSE (e.g., Math 101), not the section
        $whereConditions[] = "ex.course_id = :course_id";
        $params[':course_id'] = $courseId;
    }
    
    if ($semester === 'current') {
        $whereConditions[] = "v.detected_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    } elseif ($semester === 'last') {
        $whereConditions[] = "v.detected_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) AND v.detected_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    
    // Common JOINS for both count and data queries
    // Ensure we map: Violation -> Session -> Exam -> Course -> Section -> SectionStudent -> SectionFaculty
    $joins = "
        INNER JOIN exam_sessions es ON v.exam_session_id = es.id
        INNER JOIN exams ex ON es.exam_id = ex.id
        INNER JOIN users u ON es.student_id = u.id 
        INNER JOIN courses c ON ex.course_id = c.id
        INNER JOIN sections s ON c.id = s.course_id
        INNER JOIN section_students ss ON s.id = ss.section_id AND ss.student_id = es.student_id
        INNER JOIN section_faculty sf ON s.id = sf.section_id
    ";
    
    logDebug("WHERE clause built", ['where' => $whereClause, 'params' => $params]);
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(DISTINCT v.id) as total 
                   FROM violations v 
                   $joins
                   $whereClause";
    
    logDebug("Count query", ['query' => $countQuery]);
    
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
    $total = $totalResult['total'] ?? 0;
    
    logDebug("Total count result", ['total' => $total]);
    
    // Get violations data with exam termination status
    $query = "SELECT 
                v.id,
                v.type as violation_type,
                v.status,
                v.detected_at as created_at,
                v.description as evidence_data,
                v.evidence_path,
                v.severity,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                u.id_number as student_number,
                u.id as student_id,
                ex.title as exam_title,
                ex.id as exam_id,
                es.id as exam_session_id,
                es.score as exam_score,
                es.status as exam_status,
                es.termination_reason,
                et.terminated_at as exam_terminated_at,
                CASE 
                    WHEN es.status = 'terminated' THEN 1 
                    ELSE 0 
                END as is_terminated,
                s.name as section_name
              FROM violations v 
              $joins
              LEFT JOIN exam_terminations et ON es.id = et.exam_session_id
              $whereClause
              GROUP BY v.id
              ORDER BY 
                CASE WHEN es.status = 'terminated' THEN 0 ELSE 1 END,
                v.detected_at DESC 
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $violations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the data with enhanced termination information
    $formattedViolations = [];
    foreach ($violations as $violation) {
        $isTerminated = (bool)$violation['is_terminated'];
        $examScore = $violation['exam_score'];
        
        // Create priority flag for terminated exams
        $priority = 'normal';
        if ($isTerminated) {
            $priority = 'critical';
        } elseif ($violation['severity'] === 'high' || $violation['severity'] === 'critical') {
            $priority = 'high';
        } elseif ($violation['severity'] === 'medium') {
            $priority = 'medium';
        }
        
        $formattedViolations[] = [
            'id' => $violation['id'],
            'student' => $violation['student_name'] ?? 'Unknown Student',
            'student_number' => $violation['student_number'] ?? 'N/A',
            'student_id' => $violation['student_id'],
            'section' => $violation['section_name'] ?? '',
            'exam' => $violation['exam_title'] ?? 'Unknown Exam',
            'exam_id' => $violation['exam_id'],
            'exam_session_id' => $violation['exam_session_id'],
            'type' => $violation['violation_type'] ?? 'Unknown',
            'status' => $violation['status'] ?? 'pending',
            'severity' => $violation['severity'] ?? 'medium',
            'timestamp' => date('M j, Y g:i A', strtotime($violation['created_at'])),
            'raw_timestamp' => $violation['created_at'],
            'evidence_available' => !empty($violation['evidence_data']) || !empty($violation['evidence_path']),
            'evidence_desc' => $violation['evidence_data'],
            'evidence_url' => !empty($violation['evidence_path']) ? $violation['evidence_path'] : null,
            'exam_score' => $examScore,
            'exam_status' => $violation['exam_status'] ?? 'unknown',
            'is_terminated' => $isTerminated,
            'termination_reason' => $violation['termination_reason'] ?? null,
            'exam_terminated_at' => $violation['exam_terminated_at'] ? date('M j, Y g:i A', strtotime($violation['exam_terminated_at'])) : null,
            'priority' => $priority,
            'priority_score' => $isTerminated ? 100 : (
                $violation['severity'] === 'critical' ? 80 :
                ($violation['severity'] === 'high' ? 60 :
                ($violation['severity'] === 'medium' ? 40 : 20))
            )
        ];
    }
    
    $response = [
        'success' => true,
        'data' => $formattedViolations,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($total / $limit),
            'total_records' => $total,
            'per_page' => $limit
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    logDebug("DATABASE ERROR", [
        'error' => $e->getMessage(),
        'code' => $e->getCode(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => $e->getMessage(),
        'sql_state' => $e->getCode()
    ]);
} catch (Exception $e) {
    logDebug("GENERAL ERROR", [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching violations list',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>
