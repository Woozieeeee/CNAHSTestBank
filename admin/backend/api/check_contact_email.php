<?php
header('Content-Type: application/json');

// Admin auth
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
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
  $db = new Database();
  $pdo = $db->getConnection();
  $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'contact_email' LIMIT 1");
  $stmt->execute();
  $val = $stmt->fetchColumn();
  $exists = ($val !== false && $val !== null);
  echo json_encode([
    'success' => true,
    'exists' => $exists,
    'value' => $exists ? (string)$val : ''
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => 'Query failed']);
}
?>
