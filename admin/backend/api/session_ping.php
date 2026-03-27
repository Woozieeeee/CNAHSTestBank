<?php
// admin/backend/api/session_ping.php
// Refresh admin session activity to prevent unintended logout and API 401s

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL); // Enable logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../../logs/php_error.log');

header('Content-Type: application/json');

try {
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    require_once __DIR__ . '/../../../auth/auth_middleware.php';
    require_once __DIR__ . '/../../../config/database.php';
    
    // Log for debugging
    // error_log("[SessionPing] Session ID: " . session_id() . ", Role: " . ($_SESSION['role'] ?? 'none'));

    AuthMiddleware::requireRole(['admin','super_admin']);
    
    // Update last activity marker used by middleware
    $_SESSION['last_activity'] = time();
    
    // Return current timeout minutes from system settings
    $db = new Database();
    $pdo = $db->getConnection();
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    $role = AuthMiddleware::getCurrentUserRole();
    $timeout = null;
    if ($role === 'super_admin' && isset($settings['session_timeout_super_admin'])) {
        $timeout = (int)$settings['session_timeout_super_admin'];
    } elseif ($role === 'admin' && isset($settings['session_timeout_admin'])) {
        $timeout = (int)$settings['session_timeout_admin'];
    }
    if (!$timeout) {
        $timeout = (int)($settings['session_timeout_minutes'] ?? 30);
    }
    if ($timeout < 1) { $timeout = 30; }
    echo json_encode(['success' => true, 'message' => 'ok', 'ts' => $_SESSION['last_activity'], 'timeoutMinutes' => $timeout]);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
}
?>