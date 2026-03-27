<?php
/**
 * Get Grading Overview API
 * Returns statistics for grading dashboard
 */

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

// Initialize database
$database = new Database();
$db = $database->getConnection();

// Check authentication
$faculty_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$role = $_SESSION['role'] ?? $_SESSION['user']['role'] ?? null;

if (!$faculty_id) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get counts for each status
    // We only count submissions for exams created by this faculty
    
    $sql = "SELECT 
                SUM(CASE WHEN es.status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN es.status = 'partially_graded' THEN 1 ELSE 0 END) as partially_graded,
                SUM(CASE WHEN es.status = 'graded' OR es.status = 'completed' THEN 1 ELSE 0 END) as graded,
                SUM(CASE WHEN es.is_flagged = 1 OR es.status = 'flagged' OR es.status = 'terminated' THEN 1 ELSE 0 END) as flagged,
                SUM(CASE WHEN es.status = 'terminated' THEN 1 ELSE 0 END) as terminated
            FROM exam_sessions es
            JOIN exams e ON es.exam_id = e.id
            WHERE (e.created_by_id = ? OR e.faculty_id = ?)";

    $stmt = $db->prepare($sql);
    $stmt->execute([$faculty_id, $faculty_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Ensure all keys exist
    $data = [
        'pending' => (int)($result['pending'] ?? 0),
        'partially_graded' => (int)($result['partially_graded'] ?? 0),
        'graded' => (int)($result['graded'] ?? 0),
        'flagged' => (int)($result['flagged'] ?? 0),
        'terminated' => (int)($result['terminated'] ?? 0)
    ];
    
    echo json_encode(['status' => 'success', 'data' => $data]);

} catch (Exception $e) {
    error_log("Get Grading Overview Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
