<?php
header('Content-Type: application/json');

// Ensure admin session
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

try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $dbPath = __DIR__ . '/../../../config/database.php';
    if (!file_exists($dbPath)) {
        throw new Exception('database.php not found');
    }
    require_once $dbPath;
    $database = new Database();
    $pdo      = $database->getConnection();
    $stmt     = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('site_name','organization_name','contact_email','timezone')");
    $kv       = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    // Fallback to code email config for contact_email if DB empty (guarded)
    $cfgPath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/api/v1/config/email_config.php';
    if (empty($kv['contact_email']) && is_string($cfgPath) && file_exists($cfgPath)) {
        $cfg = require $cfgPath;
        $smtp = is_array($cfg) ? ($cfg['smtp'] ?? []) : [];
        if (!empty($smtp['from_email'])) {
            $kv['contact_email'] = $smtp['from_email'];
        }
    }
    echo json_encode([
        'success' => true,
        'data' => [
            'site_name'         => $kv['site_name'] ?? 'Campus Portal',
            'organization_name' => $kv['organization_name'] ?? 'Your Institute',
            'contact_email'     => $kv['contact_email'] ?? 'admin@example.com',
            'timezone'          => 'Asia/Manila'
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load global settings']);
}
?>
