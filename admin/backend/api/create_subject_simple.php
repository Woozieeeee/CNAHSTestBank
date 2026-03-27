<?php
// admin/backend/api/create_subject_simple.php
// Creates a subject/course without assigning faculty

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $course_code = trim($input['course_code'] ?? $input['code'] ?? '');
    $course_name = trim($input['course_name'] ?? $input['name'] ?? '');
    $description = trim($input['description'] ?? '');

    if ($course_code === '' || $course_name === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code and name are required']);
        exit;
    }

    if (strlen($course_code) > 20) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code must not exceed 20 characters']);
        exit;
    }
    if (strlen($course_name) > 100) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course name must not exceed 100 characters']);
        exit;
    }
    if ($description !== '' && strlen($description) > 500) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Description must not exceed 500 characters']);
        exit;
    }

    $db = new Database();
    $pdo = $db->getConnection();

    // Check uniqueness
    $check = $pdo->prepare('SELECT id FROM courses WHERE course_code = ?');
    $check->execute([$course_code]);
    if ($check->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code already exists']);
        exit;
    }

    $userId = AuthMiddleware::getCurrentUserId();
    $stmt = $pdo->prepare('INSERT INTO courses (course_code, course_name, description, created_by) VALUES (?, ?, ?, ?)');
    $stmt->execute([$course_code, $course_name, ($description !== '' ? $description : null), $userId]);
    $courseId = (int)$pdo->lastInsertId();

    echo json_encode(['success' => true, 'message' => 'Subject created', 'data' => [
        'id' => $courseId,
        'course_code' => $course_code,
        'course_name' => $course_name,
        'description' => $description !== '' ? $description : null
    ]]);
} catch (Throwable $e) {
    error_log('create_subject_simple error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to create subject']);
}
?>
