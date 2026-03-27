<?php
// admin/backend/api/unassign_subject_from_section.php
// Detach a subject (course) from a section and remove its instructor assignments within that section

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }

    require_csrf();

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $sectionId = isset($input['section_id']) ? (int)$input['section_id'] : 0;
    $courseId  = isset($input['course_id']) ? (int)$input['course_id'] : 0;

    if ($sectionId <= 0 || $courseId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'section_id and course_id are required']);
        exit;
    }

    $db = new Database();
    $pdo = $db->getConnection();
    $pdo->beginTransaction();

    // Detach subject from section only; keep faculty assignments intact as requested
    $stmt = $pdo->prepare('DELETE FROM section_subjects WHERE section_id = ? AND course_id = ?');
    $stmt->execute([$sectionId, $courseId]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Subject removed from section; faculty assignments unchanged']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        try { $pdo->rollBack(); } catch (Throwable $_) {}
    }
    error_log('unassign_subject_from_section error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to remove subject from section']);
}
?>
