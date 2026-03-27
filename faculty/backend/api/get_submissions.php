<?php
/**
 * Get Submissions API
 * List submissions for a student OR for all faculty exams (Grading Dashboard)
 */

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

// Initialize database
$database = new Database();
$db = $database->getConnection();

// Check authentication
$faculty_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
if (!$faculty_id) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Get filters
$student_id = $_GET['student_id'] ?? null;
$course_id = $_GET['course_id'] ?? $_GET['subject_id'] ?? null;
$section_id = $_GET['section_id'] ?? null;
$exam_id = $_GET['exam_id'] ?? null;
$status = $_GET['status'] ?? null;
$search = $_GET['search'] ?? null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;

try {
    // Base Query Components
    $select_fields = "
        es.id,
        es.exam_id,
        es.student_id,
        e.title as exam_title,
        COALESCE(c.course_name, 'General') as subject_name,
        es.started_at,
        es.completed_at,
        es.auto_stopped_at,
        es.status,
        es.is_flagged,
        es.score as total_score,
        (SELECT SUM(points) FROM exam_questions eq WHERE eq.exam_id = es.exam_id) as total_possible,
        (SELECT COUNT(*) FROM exam_student_responses er WHERE er.session_id = es.id) as answers_count,
        (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = es.exam_id AND eq.question_type = 'essay') as essay_count,
        (SELECT SUM(points_earned) FROM exam_student_responses er JOIN exam_questions eq ON er.question_id = eq.id WHERE er.session_id = es.id AND eq.question_type != 'essay') as auto_graded_score,
        (SELECT SUM(points) FROM exam_questions eq WHERE eq.exam_id = es.exam_id AND eq.question_type != 'essay') as auto_graded_total,
        u.first_name,
        u.last_name,
        CONCAT(u.first_name, ' ', u.last_name) as student_name
    ";

    $joins = "
        FROM exam_sessions es
        JOIN exams e ON es.exam_id = e.id
        LEFT JOIN courses c ON e.course_id = c.id
        JOIN users u ON es.student_id = u.id
    ";

    $where_conditions = [];
    $params = [];

    // Context: Student Profile vs Faculty Dashboard
    if ($student_id) {
        // Student Context: specific student
        // Resolve user ID logic...
        $userId = null;
        if (is_numeric($student_id)) {
            $stmt = $db->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$student_id]);
            $userId = $stmt->fetchColumn();
        }
        if (!$userId) {
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR id_number = ? LIMIT 1");
            $stmt->execute([$student_id, $student_id]);
            $userId = $stmt->fetchColumn();
        }
        
        if ($userId) {
            $where_conditions[] = "es.student_id = ?";
            $params[] = $userId;
        } else {
             // Invalid student ID provided
             echo json_encode(['status' => 'success', 'data' => [], 'pagination' => ['total' => 0, 'page' => 1]]);
             exit;
        }
    } else {
        // Faculty Context: all exams owned by faculty
        // We only show submissions for exams created by this faculty
        $where_conditions[] = "(e.created_by_id = ? OR e.faculty_id = ?)";
        $params[] = $faculty_id;
        $params[] = $faculty_id;
    }

    // Apply Filters
    if ($exam_id) {
        $where_conditions[] = "es.exam_id = ?";
        $params[] = $exam_id;
    }

    if ($section_id) {
        // If section_id is provided, we need to find the linked course_id
        $stmt = $db->prepare("SELECT course_id FROM sections WHERE id = ?");
        $stmt->execute([$section_id]);
        $linked_course_id = $stmt->fetchColumn();

        if ($linked_course_id) {
            // Filter by the Course ID associated with the section
            $where_conditions[] = "(e.course_id = ?)";
            $params[] = $linked_course_id;
        }
    } elseif ($course_id) {
        $where_conditions[] = "e.course_id = ?";
        $params[] = $course_id;
    }

    if ($status) {
        $where_conditions[] = "es.status = ?";
        $params[] = $status;
    }

    if ($search) {
        $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR e.title LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Combine Where Clause
    $where_sql = "";
    if (!empty($where_conditions)) {
        $where_sql = "WHERE " . implode(" AND ", $where_conditions);
    }

    // Count Total Query
    $count_sql = "SELECT COUNT(*) " . $joins . " " . $where_sql;
    $stmt = $db->prepare($count_sql);
    $stmt->execute($params);
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

    // Main Query
    $sql = "SELECT " . $select_fields . " " . $joins . " " . $where_sql . " ORDER BY es.completed_at DESC, es.started_at DESC LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($sql);
    // Bind all where params
    foreach ($params as $k => $v) {
        $stmt->bindValue($k + 1, $v);
    }
    // Bind limit/offset
    $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format Data
    foreach ($submissions as &$sub) {
        // Date logic
        $date = $sub['completed_at'] ?? $sub['auto_stopped_at'] ?? $sub['started_at'];
        $sub['submission_date'] = $date; // standard field for frontend
        $sub['submitted_at'] = $date;    // legacy support
        
        // Ensure numbers
        $sub['auto_graded_score'] = (float)($sub['auto_graded_score'] ?? 0);
        $sub['auto_graded_total'] = (float)($sub['auto_graded_total'] ?? 0);
        $sub['essay_count'] = (int)($sub['essay_count'] ?? 0);
    }

    echo json_encode([
        'status' => 'success', 
        'data' => $submissions,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total' => $total_records,
            'per_page' => $limit
        ]
    ]);

} catch (Exception $e) {
    error_log("Get Submissions Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>