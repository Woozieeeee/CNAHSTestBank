<?php
/**
 * Get Student Progress API
 * Used for Live Exam Monitoring
 */

header('Content-Type: application/json');
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Check authentication
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'faculty' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

if (!$examId) {
    echo json_encode(['status' => 'error', 'message' => 'Exam ID is required']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Fetch students enrolled in this exam via sections
    // Join with exam_sessions to get live status
    // Join with violations to get LATEST violation screenshot
    $query = "
        SELECT 
            u.id, 
            CONCAT(u.first_name, ' ', u.last_name) as name,
            es.status,
            es.started_at,
            es.updated_at as last_activity,
            
            -- Progress Calculation
            (SELECT COUNT(*) FROM student_answers sa WHERE sa.exam_id = :exam_id AND sa.student_id = u.id) as answers_submitted,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = :exam_id) as total_questions,
            
            -- Latest Violation Screenshot
            (
                SELECT JSON_UNQUOTE(JSON_EXTRACT(v.data, '$.screenshot'))
                FROM violations v 
                WHERE v.student_id = u.id 
                AND v.exam_id = :exam_id 
                AND JSON_EXTRACT(v.data, '$.screenshot') IS NOT NULL
                ORDER BY v.created_at DESC 
                LIMIT 1
            ) as latest_screenshot,
            
            -- Latest Violation Type
            (
                SELECT v.type
                FROM violations v 
                WHERE v.student_id = u.id 
                AND v.exam_id = :exam_id 
                ORDER BY v.created_at DESC 
                LIMIT 1
            ) as latest_violation_type

        FROM users u
        JOIN section_students ss ON u.id = ss.student_id
        JOIN exams e ON e.section_id = ss.section_id
        LEFT JOIN exam_sessions es ON es.student_id = u.id AND es.exam_id = e.id
        WHERE e.id = :exam_id
    ";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':exam_id', $examId);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    foreach ($students as $student) {
        // Calculate progress %
        $total = $student['total_questions'] > 0 ? $student['total_questions'] : 1;
        $submitted = $student['answers_submitted'];
        $progress = round(($submitted / $total) * 100);

        // Determine effective status
        $status = $student['status'] ?? 'pending';
        
        // If 'in_progress' but no activity for 2 minutes -> 'idle'
        if ($status === 'in_progress' && $student['last_activity']) {
            $lastActivity = strtotime($student['last_activity']);
            if (time() - $lastActivity > 120) {
                $status = 'idle';
            }
        }
        
        // Time spent
        $timeSpent = 0;
        if ($student['started_at']) {
            $timeSpent = time() - strtotime($student['started_at']);
        }

        $data[] = [
            'id' => $student['id'],
            'name' => $student['name'],
            'status' => $status,
            'progress' => $progress,
            'answers_submitted' => $submitted,
            'total_questions' => $student['total_questions'],
            'time_spent' => $timeSpent,
            'latest_screenshot' => $student['latest_screenshot'],
            'latest_violation_type' => $student['latest_violation_type']
        ];
    }

    echo json_encode(['status' => 'success', 'data' => $data]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
