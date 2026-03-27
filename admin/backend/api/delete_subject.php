<?php
// admin/backend/api/delete_subject.php
// Deletes a subject/course if not referenced by sections or enrollments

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $courseId = isset($input['course_id']) ? (int)$input['course_id'] : 0;
    if ($courseId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid course_id']);
        exit;
    }

    $db = new Database();
    $pdo = $db->getConnection();
    $pdo->beginTransaction();

    // Check references
    $refSections = 0; $refEnroll = 0;
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM sections WHERE course_id = ?');
        $stmt->execute([$courseId]);
        $refSections = (int)($stmt->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
    } catch (Throwable $_) {}
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM enrollments WHERE course_id = ?');
        $stmt->execute([$courseId]);
        $refEnroll = (int)($stmt->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
    } catch (Throwable $_) {}

    if ($refSections > 0 || $refEnroll > 0) {
        // Delete related records in sections and enrollments
        try {
            $pdo->prepare('DELETE FROM sections WHERE course_id = ?')->execute([$courseId]);
            $pdo->prepare('DELETE FROM enrollments WHERE course_id = ?')->execute([$courseId]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to remove references: ' . $e->getMessage()]);
            exit;
        }
    }

    // Remove faculty assignments for this course
    try {
        $pdo->prepare('DELETE FROM faculty_courses WHERE course_id = ?')->execute([$courseId]);
        // Also remove from section_subjects and section_faculty
        $pdo->prepare('DELETE FROM section_subjects WHERE course_id = ?')->execute([$courseId]);
        $pdo->prepare('DELETE FROM section_faculty WHERE course_id = ?')->execute([$courseId]);
    } catch (Throwable $_) {}

    // Delete the course
    $del = $pdo->prepare('DELETE FROM courses WHERE id = ?');
    $del->execute([$courseId]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Subject deleted']);
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) { try { $pdo->rollBack(); } catch (Throwable $_) {} }
    error_log('delete_subject error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to delete subject']);
}
?>
