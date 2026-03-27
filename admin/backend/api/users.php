<?php
// admin/backend/api/users.php
// API endpoint to fetch users with optional role filtering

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

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Get role filter from query parameter
    $roleFilter = isset($_GET['role']) ? strtolower(trim($_GET['role'])) : null;
    
    // Build query based on role filter
    if ($roleFilter === 'faculty') {
        // Get all users with faculty-related roles
        $stmt = $pdo->prepare('
            SELECT u.id, u.username, u.id_number, u.email, u.first_name, u.middle_name, u.last_name, u.role, u.status, u.created_at
            FROM users u
            WHERE u.role LIKE "%faculty%" AND u.status = "active"
            ORDER BY u.first_name ASC, u.last_name ASC
        ');
    } else {
        // Get all users
        $stmt = $pdo->prepare('
            SELECT u.id, u.username, u.id_number, u.email, u.first_name, u.middle_name, u.last_name, u.role, u.status, u.created_at
            FROM users u
            WHERE u.status = "active"
            ORDER BY u.first_name ASC, u.last_name ASC
        ');
    }
    
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo json_encode([
            'success' => true,
            'data' => [],
            'count' => 0,
            'message' => 'No users found'
        ]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $users,
        'count' => count($users),
        'message' => 'Users retrieved successfully'
    ]);
    
} catch (Throwable $e) {
    error_log('users API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to retrieve users. ' . $e->getMessage()
    ]);
}