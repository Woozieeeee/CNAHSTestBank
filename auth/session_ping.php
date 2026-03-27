<?php
// Determine session name from cookies before loading middleware
// This ensures we attach to the correct existing session (admin_session vs user_session)
// regardless of the folder this script is in.
if (isset($_COOKIE['admin_session'])) {
    session_name('admin_session');
} elseif (isset($_COOKIE['user_session'])) {
    session_name('user_session');
}

// Force root path for cookies
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_middleware.php';

// Suppress HTML output from errors
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    // We use check(false) to avoid redirecting inside the API call
    if (AuthMiddleware::check(false)) {
        echo json_encode(['success' => true]);
    } else {
        // If check fails, it means session is expired or invalid
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Session invalid']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
