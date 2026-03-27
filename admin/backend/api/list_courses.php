<?php
// admin/backend/api/list_courses.php
// Admin-only endpoint to list available courses for assignment

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';

// ----------------------------------------------------------------------------
// Admin authentication
// ----------------------------------------------------------------------------
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','super_admin'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    global $pdo;

    // Verify courses table exists; if not, return empty list gracefully
    $tableExists = false;
    try {
        $pdo->query("SELECT 1 FROM courses LIMIT 1");
        $tableExists = true;
    } catch (\Throwable $ignored) {
        $tableExists = false;
    }

    if (!$tableExists) {
        echo json_encode([
            'success' => true,
            'items' => [],
            'message' => 'Courses table not found. Please run migrations to enable course assignments.'
        ]);
        exit;
    }

    $stmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC, course_name ASC");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    echo json_encode([
        'success' => true,
        'count' => count($courses),
        'items' => $courses,
    ]);
} catch (\Throwable $e) {
    error_log('list_courses error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
