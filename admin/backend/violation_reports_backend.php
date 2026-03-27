<?php
// admin/backend/violation_reports_backend.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../auth/auth_middleware.php';

try {
    AuthMiddleware::requireRole('admin');
} catch (Exception $e) {
    http_response_code(403);
    echo json_encode(['error' => $e->getMessage()]);
    exit();
}

$database = new Database();
$pdo = $database->getConnection();

header('Content-Type: application/json');
$action = $_SERVER['REQUEST_METHOD'] === 'GET' ? ($_GET['action'] ?? '') : ($_POST['action'] ?? '');

switch ($action) {
    case 'list':
        try {
            $sql = "
                SELECT 
                    v.id,
                    v.student_id,
                    CONCAT(u.first_name, ' ', u.last_name) as student_name,
                    e.title as course,
                    v.type as violation_type,
                    v.severity,
                    v.detected_at as reported_at,
                    v.evidence_path
                FROM violations v
                LEFT JOIN users u ON v.student_id = u.id
                LEFT JOIN exam_session_states ess ON v.exam_session_id = ess.session_id
                LEFT JOIN exams e ON ess.exam_id = e.id
                ORDER BY v.detected_at DESC
            ";
            $stmt = $pdo->query($sql);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Post-process to handle missing data
            foreach ($results as &$row) {
                if (empty($row['student_name'])) {
                     $row['student_name'] = $row['student_id'] ? ('Student #' . $row['student_id']) : 'Unknown Student';
                }
                if (empty($row['course'])) {
                    $row['course'] = 'Unknown Exam';
                }
            }

            echo json_encode($results);
        } catch (PDOException $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM violations WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => $stmt->rowCount() > 0]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}
?>