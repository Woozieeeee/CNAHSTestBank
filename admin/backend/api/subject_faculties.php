<?php
// Returns faculties assigned to a given subject (course) via faculty_courses
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

session_name('admin_session');
session_start();

try { AuthMiddleware::requireRole(['admin','super_admin']); } catch (Throwable $e) {
  http_response_code(401);
  echo json_encode(['success'=>false,'error'=>'Unauthorized']);
  exit;
}

try {
  $subjectId = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
  if ($subjectId <= 0) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid subject_id']); exit; }
  $db = new Database();
  $pdo = $db->getConnection();
  $sql = "SELECT u.id, CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS name, u.username, u.email
          FROM faculty_courses fc INNER JOIN users u ON u.id = fc.faculty_id
          WHERE fc.course_id = ? AND (u.role LIKE '%faculty%') AND (u.status = 'active')
          ORDER BY u.last_name, u.first_name";
  $st = $pdo->prepare($sql);
  $st->execute([$subjectId]);
  $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'data'=>$items,'count'=>count($items)]);
} catch (Throwable $e) {
  error_log('subject_faculties error: '.$e->getMessage());
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Server error']);
}
?>
