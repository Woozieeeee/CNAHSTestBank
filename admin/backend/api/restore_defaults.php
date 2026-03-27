<?php
// admin/backend/api/restore_defaults.php

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

header('Content-Type: application/json');

// Auth check
try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// DB
try {
    require_once __DIR__ . '/../../config/database.php';
    $database = new Database();
    $pdo      = $database->getConnection();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Optional audit
try { require_once __DIR__ . '/../admin_management_backend.php'; } catch (Throwable $e) {}

// Read payload
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) { $payload = []; }
$scope = $payload['scope'] ?? 'all';

// Keys to clear to restore defaults (views provide sensible fallbacks)
$keys = [
    // Global
    'site_name','organization_name','contact_email','timezone',
    // Session
    'session_timeout_minutes','session_timeout_admin','session_timeout_faculty','session_timeout_student',
    // Email/SMTP
    'smtp_host','smtp_port','smtp_secure','smtp_username','smtp_password','smtp_auth',
    // Data & Backup
    'enable_auto_backup','backup_frequency','backup_format','annual_reset_enabled','annual_reset_date','annual_last_reset_at'
];

// Allow future scoping by tab
if ($scope !== 'all') {
    $scopes = [
        'global' => ['site_name','organization_name','contact_email','timezone'],
        'account' => ['session_timeout_minutes','session_timeout_admin','session_timeout_faculty','session_timeout_student'],
        'email' => ['smtp_host','smtp_port','smtp_secure','smtp_username','smtp_password','smtp_auth'],
        'data' => ['enable_auto_backup','backup_frequency','backup_format','annual_reset_enabled','annual_reset_date','annual_last_reset_at']
    ];
    $keys = $scopes[$scope] ?? $keys;
}

try {
    $pdo->beginTransaction();
    $del = $pdo->prepare('DELETE FROM system_settings WHERE setting_key = :key');
    foreach ($keys as $k) {
        $del->execute(['key' => $k]);
        try {
            if (function_exists('logAudit')) {
                $uid = (int)($_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? 0));
                logAudit($pdo, $uid, 'restore_defaults', 'system_settings', null, "Cleared '$k' to restore default");
            }
        } catch (Throwable $t) { /* best-effort */ }
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to restore defaults']);
    exit;
}

echo json_encode(['success' => true]);
exit;
?>
