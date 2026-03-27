<?php
header('Content-Type: application/json');
try {
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
  AuthMiddleware::requireRole(['admin','super_admin']);
  require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

  $db = new Database();
  $pdo = $db->getConnection();
  if (!$pdo) { echo json_encode(['success'=>false,'message'=>'DB connection error']); exit; }

  $pdo->exec('SET SESSION sql_notes = 0');

  $schemaStmt = $pdo->query('SELECT DATABASE()');
  $dbName = (string)$schemaStmt->fetchColumn();

  $created = [];
  $ensureIndex = function(string $table, string $indexName, string $ddl) use ($pdo, $dbName, &$created) {
    $check = $pdo->prepare('SELECT COUNT(1) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :tbl AND INDEX_NAME = :idx');
    $check->execute([':db'=>$dbName, ':tbl'=>$table, ':idx'=>$indexName]);
    $exists = (int)$check->fetchColumn() > 0;
    if (!$exists) {
      try { $pdo->exec($ddl); $created[] = "$table.$indexName"; } catch (Throwable $e) { /* ignore */ }
    }
  };

  // system_settings: fast key lookups
  $ensureIndex('system_settings', 'idx_setting_key', 'ALTER TABLE system_settings ADD INDEX idx_setting_key (setting_key)');
  $ensureIndex('system_settings', 'uniq_setting_key', 'ALTER TABLE system_settings ADD UNIQUE INDEX uniq_setting_key (setting_key)');

  // users: common filters
  $ensureIndex('users', 'idx_users_role', 'ALTER TABLE users ADD INDEX idx_users_role (role)');
  $ensureIndex('users', 'idx_users_status', 'ALTER TABLE users ADD INDEX idx_users_status (status)');
  $ensureIndex('users', 'idx_users_id_number', 'ALTER TABLE users ADD INDEX idx_users_id_number (id_number)');

  // sections relationships
  $ensureIndex('section_students', 'idx_ss_section', 'ALTER TABLE section_students ADD INDEX idx_ss_section (section_id)');
  $ensureIndex('section_students', 'idx_ss_student', 'ALTER TABLE section_students ADD INDEX idx_ss_student (student_id)');
  $ensureIndex('section_students', 'uniq_ss_pair', 'ALTER TABLE section_students ADD UNIQUE INDEX uniq_ss_pair (section_id, student_id)');

  $ensureIndex('section_faculty', 'idx_sf_section', 'ALTER TABLE section_faculty ADD INDEX idx_sf_section (section_id)');
  $ensureIndex('section_faculty', 'idx_sf_faculty', 'ALTER TABLE section_faculty ADD INDEX idx_sf_faculty (faculty_id)');
  $ensureIndex('section_faculty', 'uniq_sf_pair', 'ALTER TABLE section_faculty ADD UNIQUE INDEX uniq_sf_pair (section_id, faculty_id)');

  // resources & saves (for saved resources, browsing)
  $ensureIndex('resources', 'idx_resources_pub_del', 'ALTER TABLE resources ADD INDEX idx_resources_pub_del (published, deleted_at)');
  $ensureIndex('resources', 'idx_resources_type', 'ALTER TABLE resources ADD INDEX idx_resources_type (type)');

  $ensureIndex('resource_saves', 'idx_rs_user', 'ALTER TABLE resource_saves ADD INDEX idx_rs_user (user_id)');
  $ensureIndex('resource_saves', 'idx_rs_resource', 'ALTER TABLE resource_saves ADD INDEX idx_rs_resource (resource_id)');
  $ensureIndex('resource_saves', 'uniq_rs_pair', 'ALTER TABLE resource_saves ADD UNIQUE INDEX uniq_rs_pair (user_id, resource_id)');

  echo json_encode(['success'=>true,'created'=>$created]);
} catch (Throwable $e) {
  http_response_code(401);
  echo json_encode(['success'=>false,'message'=>'Unauthorized']);
}

