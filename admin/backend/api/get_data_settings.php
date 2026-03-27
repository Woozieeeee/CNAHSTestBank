<?php
header('Content-Type: application/json');
try {
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
  AuthMiddleware::requireRole(['admin','super_admin']);
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
  $db = new Database();
  $pdo = $db->getConnection();
  $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
  $kv = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
  echo json_encode(['success'=>true,'data'=>[
    'enable_auto_backup' => isset($kv['enable_auto_backup']) ? (string)$kv['enable_auto_backup'] : '1',
    'backup_frequency'    => isset($kv['backup_frequency']) ? (string)$kv['backup_frequency'] : 'daily',
    'backup_retention'    => isset($kv['backup_retention']) ? (string)$kv['backup_retention'] : '30',
    'backup_format'       => isset($kv['backup_format']) ? (string)$kv['backup_format'] : 'sql',
    'annual_reset_enabled'=> isset($kv['annual_reset_enabled']) ? (string)$kv['annual_reset_enabled'] : '0',
    'annual_reset_date'   => isset($kv['annual_reset_date']) ? (string)$kv['annual_reset_date'] : (date('Y').'-01-01'),
    'annual_last_reset_at'=> isset($kv['annual_last_reset_at']) ? (string)$kv['annual_last_reset_at'] : 'Never',
  ]]);
} catch (Throwable $e) {
  http_response_code(401);
  echo json_encode(['success'=>false,'message'=>'Unauthorized']);
}

