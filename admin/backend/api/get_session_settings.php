<?php
header('Content-Type: application/json');
// Admin-only fetch of session timeout settings
try {
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
  AuthMiddleware::requireRole(['admin','super_admin']);
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
  $db = new Database();
  $pdo = $db->getConnection();
  if (!$pdo) { echo json_encode(['success'=>false,'message'=>'DB unavailable']); exit; }
  $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
  $kv = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
  $out = [
    'session_timeout_minutes' => (int)($kv['session_timeout_minutes'] ?? 30),
    'session_timeout_admin'   => isset($kv['session_timeout_admin']) ? (int)$kv['session_timeout_admin'] : null,
    'session_timeout_faculty' => isset($kv['session_timeout_faculty']) ? (int)$kv['session_timeout_faculty'] : null,
    'session_timeout_student' => isset($kv['session_timeout_student']) ? (int)$kv['session_timeout_student'] : null,
  ];
  echo json_encode(['success'=>true,'data'=>$out]);
} catch (Throwable $e) {
  http_response_code(401);
  echo json_encode(['success'=>false,'message'=>'Unauthorized']);
}

