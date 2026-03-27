<?php
header('Content-Type: application/json');
try {
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
  AuthMiddleware::requireRole(['admin','super_admin']);
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
  $db = new Database();
  $pdo = $db->getConnection();
  $kv = [];
  try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $kv = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
  } catch (Throwable $_) { $kv = []; }

  // Fallback to code config if DB not set
  $cfg = [];
  try {
    $cfg = require $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/api/v1/config/email_config.php';
  } catch (Throwable $_) { $cfg = []; }

  $smtp = $cfg['smtp'] ?? [];
  $out = [
    'smtp_host'     => $kv['smtp_host']     ?? ($smtp['host']     ?? ''),
    'smtp_port'     => (int)($kv['smtp_port'] ?? ($smtp['port']   ?? 587)),
    'smtp_secure'   => $kv['smtp_secure']   ?? ($smtp['encryption'] ?? 'tls'),
    'smtp_username' => $kv['smtp_username'] ?? ($smtp['username'] ?? ''),
    'smtp_password' => $kv['smtp_password'] ?? '', // do not expose code config password by default
    'from_email'    => $kv['from_email']    ?? ($smtp['from_email'] ?? ''),
    'from_name'     => $kv['from_name']     ?? ($smtp['from_name']  ?? 'CNAHS TestBank'),
  ];
  echo json_encode(['success'=>true,'data'=>$out]);
} catch (Throwable $e) {
  http_response_code(401);
  echo json_encode(['success'=>false,'message'=>'Unauthorized']);
}

