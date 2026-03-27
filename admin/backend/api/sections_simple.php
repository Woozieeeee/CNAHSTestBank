<?php
header('Content-Type: application/json');
try {
  require_once __DIR__ . '/../../../auth/auth_middleware.php';
  require_once __DIR__ . '/../../../config/database.php';
  AuthMiddleware::requireRole(['admin','super_admin']);
  $db = new Database();
  $pdo = $db->getConnection();
  if (!$pdo) { echo json_encode(['success'=>false,'error'=>'No DB connection']); exit; }
  // Prefer common columns; fall back gracefully
  $cols = [];
  try { $q = $pdo->query("SHOW COLUMNS FROM sections"); foreach ($q as $c) { $cols[] = strtolower($c['Field']); } } catch (Throwable $__) {}
  $hasName = in_array('name',$cols,true);
  $hasCode = in_array('code',$cols,true);
  $hasDept = in_array('department',$cols,true);
  $select = [];
  $select[] = 'id';
  if ($hasName && $hasCode && $hasDept) {
    $select[] = 'COALESCE(name, code, CONCAT(code, " - ", department)) AS name';
    $select[] = 'code';
  } elseif ($hasName && $hasCode) {
    $select[] = 'COALESCE(name, code) AS name';
    $select[] = 'code';
  } elseif ($hasCode && $hasDept) {
    $select[] = 'CONCAT(code, " - ", department) AS name';
    $select[] = 'code';
  } elseif ($hasName) {
    $select[] = 'name';
    $select[] = 'NULL AS code';
  } elseif ($hasCode) {
    $select[] = 'code AS name';
    $select[] = 'code';
  } else {
    $select[] = 'NULL AS name';
    $select[] = 'NULL AS code';
  }
  $orderBy = $hasName ? 'name' : ($hasCode ? 'code' : 'id');
  $sql = 'SELECT '.implode(', ',$select).' FROM sections ORDER BY '.$orderBy.' ASC';
  $stmt = $pdo->query($sql);
  $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
  echo json_encode(['success'=>true,'data'=>$rows]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Server error: '.$e->getMessage()]);
}
