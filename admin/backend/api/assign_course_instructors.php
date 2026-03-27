<?php
// Assign a subject (course) to multiple instructors
// Unlike assign_subject_multi.php, this does NOT require a section context.

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

session_name('admin_session');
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
  $courseId = isset($input['course_id']) ? (int)$input['course_id'] : 0;
  $facultyIds = isset($input['faculty_ids']) && is_array($input['faculty_ids']) ? $input['faculty_ids'] : [];

  if ($courseId <= 0 || count($facultyIds) === 0) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'course_id and faculty_ids are required']);
    exit;
  }

  $db = new Database();
  $pdo = $db->getConnection();

  // Get Course Details
  $cStmt = $pdo->prepare("SELECT id, course_name, course_code, description FROM courses WHERE id = ?");
  $cStmt->execute([$courseId]);
  $course = $cStmt->fetch(PDO::FETCH_ASSOC);

  if (!$course) {
    http_response_code(404);
    echo json_encode(['success'=>false,'error'=>'Course not found']);
    exit;
  }

  // Prepare check and insert statements
  $checkStmt = $pdo->prepare("SELECT id FROM faculty_courses WHERE faculty_id = ? AND course_id = ? AND status = 'active'");
  $insertStmt = $pdo->prepare("INSERT INTO faculty_courses (faculty_id, course_id, course_name, course_code, description, status) VALUES (?, ?, ?, ?, ?, 'active')");
  // Optional: If inactive record exists, reactivate it?
  $reactivateStmt = $pdo->prepare("UPDATE faculty_courses SET status = 'active', updated_at = NOW() WHERE id = ?");

  $assignedCount = 0;

  foreach ($facultyIds as $fid) {
      $fid = (int)$fid;
      if ($fid <= 0) continue;

      // Check existing active assignment (Global Check)
      $checkStmt->execute([$fid, $courseId]);
      $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

      if ($existing) {
          // Already active for THIS course, skip
          continue;
      }
      
      // Strict Rule Check: Is faculty assigned to ANY other active course?
      $checkGlobal = $pdo->prepare("SELECT c.course_name FROM faculty_courses fc JOIN courses c ON c.id = fc.course_id WHERE fc.faculty_id = ? AND fc.status = 'active' LIMIT 1");
      $checkGlobal->execute([$fid]);
      $busy = $checkGlobal->fetch(PDO::FETCH_ASSOC);
      
      if ($busy) {
          // Faculty is busy with another subject
          // We could skip or throw error. Since this is a bulk operation, we might want to skip but warn?
          // For now, let's skip and maybe count it as 'failed' or just ignore if we want to enforce strictness.
          // Or we can return an error immediately if we want to stop everything.
          // Let's return error for the first busy one found to let user know.
          http_response_code(400);
          echo json_encode(['success'=>false,'error'=>"Instructor (ID: $fid) is already assigned to '{$busy['course_name']}'"]);
          exit;
      }

      // Check for inactive assignment to reactivate
      $checkInactive = $pdo->prepare("SELECT id FROM faculty_courses WHERE faculty_id = ? AND course_id = ?");
      $checkInactive->execute([$fid, $courseId]);
      $inactive = $checkInactive->fetch(PDO::FETCH_ASSOC);

      if ($inactive) {
          $reactivateStmt->execute([$inactive['id']]);
      } else {
          $insertStmt->execute([
              $fid,
              $courseId,
              $course['course_name'],
              $course['course_code'],
              $course['description']
          ]);
      }
      $assignedCount++;
  }

  echo json_encode(['success'=>true, 'message'=>"Assigned $assignedCount instructors successfully"]);

} catch (Throwable $e) {
  error_log('assign_course_instructors error: '.$e->getMessage());
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Server error: ' . $e->getMessage()]);
}
?>