<?php
// ajax_force_change_password.php
// Updates password for the currently logged-in user (after OTP verify) and clears must_change_password

$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('user_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax'
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

function respond($ok, $msg = '', $redir = '', $code = 200, $details = null) {
    if (ob_get_length()) { @ob_end_clean(); }
    http_response_code($code);
    $payload = ['success' => (bool)$ok, 'message' => $msg, 'redirect' => $redir];
    if ($details !== null) $payload['details'] = $details;
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed', '', 405);
}

if (empty($_SESSION['user']) || empty($_SESSION['user']['id'])) {
    respond(false, 'Not authenticated', '/NewFolder/auth/login.php', 401);
}

$raw = file_get_contents('php://input');
$in  = json_decode($raw, true);
if (!is_array($in)) {
    // Support form-encoded fallback
    $in = $_POST;
}

$pwd  = (string)($in['password'] ?? '');
$pwd2 = (string)($in['confirm_password'] ?? '');

if (strlen($pwd) < 8) {
    respond(false, 'Password must be at least 8 characters long', '', 422);
}
if ($pwd !== $pwd2) {
    respond(false, 'Passwords do not match', '', 422);
}

require_once __DIR__ . '/../config/database.php';
try {
    $db  = new Database();
    $pdo = $db->getConnection();

    $hash = password_hash($pwd, PASSWORD_DEFAULT);

    // Try update with must_change_password and activate if was pending
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0, status = IF(status='pending','active',status) WHERE id = ?");
        $stmt->execute([$hash, (int)$_SESSION['user']['id']]);
    } catch (Throwable $e) {
        // Fallbacks if some columns are missing
        try {
            $stmt = $pdo->prepare('UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?');
            $stmt->execute([$hash, (int)$_SESSION['user']['id']]);
        } catch (Throwable $e2) {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hash, (int)$_SESSION['user']['id']]);
        }
        // Try separate activation; ignore if status column doesn't exist
        try {
            $pdo->prepare("UPDATE users SET status='active' WHERE id = ? AND status='pending'")
                ->execute([(int)$_SESSION['user']['id']]);
        } catch (Throwable $e3) { /* ignore */ }
    }

    // Clear session to force a fresh login after password change
    try {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            // Ensure cookie is removed using the same path as set earlier
            setcookie(session_name(), '', time() - 42000, $params['path'] ?: '/NewFolder', $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
        @session_write_close();
        @session_regenerate_id(true);
    } catch (Throwable $logoutErr) { /* ignore */ }

    // After password reset, require user to log in again
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'testbank.local';
    $base   = $scheme . '://' . $host;
    $redirect = '/NewFolder/auth/login.php?pw_changed=1';
    respond(true, 'Password updated successfully. Please log in again with your new password.', $redirect);
} catch (Throwable $e) {
    error_log('[ajax_force_change_password] ' . $e->getMessage());
    respond(false, 'Failed to update password. Please try again.', '', 500);
}
