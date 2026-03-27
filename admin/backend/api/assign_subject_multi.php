<?php
// Assign a subject (course) to multiple instructors within a section context, without removing other assignments
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

session_name('admin_session');
session_set_cookie_params([
  'lifetime' => 0,
  'path' => '/NewFolder',
  'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
  'httponly' => true,
  'samesite' => 'Lax'
]);
session_start();

try { AuthMiddleware::requireRole(['admin','super_admin']); } catch (Throwable $e) {
  http_response_code(401);
  echo json_encode(['success'=>false,'error'=>'Unauthorized']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

try {
  $input = json_decode(file_get_contents('php://input'), true) ?? [];
  $subjectId = isset($input['subject_id']) ? (int)$input['subject_id'] : 0;
  $sectionId = isset($input['section_id']) ? (int)$input['section_id'] : 0;
  $instructors = isset($input['instructor_ids']) && is_array($input['instructor_ids']) ? $input['instructor_ids'] : [];
  if ($subjectId <= 0 || $sectionId <= 0 || count($instructors) === 0) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'subject_id, section_id and instructor_ids are required']);
    exit;
  }

  $db = new Database();
  $pdo = $db->getConnection();

  // Ensure subject exists
  $st = $pdo->prepare('SELECT id FROM courses WHERE id = ?');
  $st->execute([$subjectId]);
  if (!$st->fetch()) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Subject not found']); exit; }

  // Filter instructors to those already assigned to the section
  $allowed = [];
  $chk = $pdo->prepare('SELECT faculty_id FROM section_faculty WHERE section_id = ? AND faculty_id = ?');
  foreach ($instructors as $iid) {
    $fid = (int)$iid; if ($fid <= 0) continue;
    $chk->execute([$sectionId, $fid]);
    if ($chk->fetch()) $allowed[] = $fid;
  }
  if (count($allowed) === 0) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'No valid instructors for this section']); exit; }

  // Insert faculty_courses rows if not existing
  $hasAssignedAt = false;
  try { $c = $pdo->query("SHOW COLUMNS FROM faculty_courses LIKE 'assigned_at'"); $hasAssignedAt = (bool)$c->fetch(); } catch (Throwable $_) {}

  $insCount = 0; $skipCount = 0;
  $exist = $pdo->prepare('SELECT 1 FROM faculty_courses WHERE faculty_id = ? AND course_id = ? LIMIT 1');
  foreach ($allowed as $fid) {
    $exist->execute([$fid, $subjectId]);
    if ($exist->fetch()) { $skipCount++; continue; }
    if ($hasAssignedAt) {
      $ins = $pdo->prepare('INSERT INTO faculty_courses (faculty_id, course_id, assigned_at) VALUES (?, ?, NOW())');
      $ins->execute([$fid, $subjectId]);
    } else {
      $ins = $pdo->prepare('INSERT INTO faculty_courses (faculty_id, course_id) VALUES (?, ?)');
      $ins->execute([$fid, $subjectId]);
    }
    $insCount++;
  }

  echo json_encode(['success'=>true,'message'=>'Assigned subject to instructors','data'=>['inserted'=>$insCount,'skipped'=>$skipCount]]);
} catch (Throwable $e) {
  error_log('assign_subject_multi error: '.$e->getMessage());
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Server error']);
}
?>
