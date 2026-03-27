<?php
/**
 * Simple session status check
 * Used to distinguish between session expiration and concurrent session conflicts
 * when the middleware returns 409.
 */

// Disable error reporting to prevent JSON corruption
error_reporting(0);

// Set headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Determine session name (logic mirrored from auth_middleware.php)
$sessionName = 'admin_session';
if (isset($_COOKIE['user_session']) && !isset($_COOKIE['admin_session'])) {
    $sessionName = 'user_session';
}

// Start session
session_name($sessionName);
session_start();

$status = 'expired';
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    $status = 'active';
}

// Close session to release lock
session_write_close();

echo json_encode(['status' => $status]);
