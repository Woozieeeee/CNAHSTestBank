<?php
// admin/backend/api/faculty_list_simple.php
// Returns active faculty list for selection

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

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
  $db = new Database();
  $pdo = $db->getConnection();
  
  $excludeSubjectId = isset($_GET['exclude_subject_id']) ? (int)$_GET['exclude_subject_id'] : 0;
  $excludeAnySubject = isset($_GET['exclude_any_subject']) ? (int)$_GET['exclude_any_subject'] : 0;
  $requireSubjectId = isset($_GET['require_subject_id']) ? (int)$_GET['require_subject_id'] : 0;

  // 1. Get ALL active faculty first
  $query = "SELECT id, username, email, first_name, middle_name, last_name FROM users WHERE role LIKE '%faculty%' AND status = 'active' ORDER BY last_name, first_name";
  $stmt = $pdo->prepare($query);
  $stmt->execute();
  $allFaculty = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  // 1b. If requiring a specific subject assignment, get valid faculty IDs
  $validFacultyIds = [];
  $checkSubjectRequirement = false;
  if ($requireSubjectId > 0) {
      $checkSubjectRequirement = true;
      $validStmt = $pdo->prepare("SELECT DISTINCT faculty_id FROM faculty_courses WHERE course_id = ? AND status = 'active'");
      $validStmt->execute([$requireSubjectId]);
      $validFacultyIds = $validStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
      $validFacultyIds = array_map('intval', $validFacultyIds);
  }

  // 2. Determine who to exclude
  $busyFacultyIds = [];
  
  if ($excludeAnySubject > 0 || $excludeSubjectId > 0) {
      // Strict Mode: Get IDs of anyone who has an active assignment
      $busyStmt = $pdo->prepare("SELECT DISTINCT faculty_id FROM faculty_courses WHERE status = 'active' AND faculty_id IS NOT NULL");
      $busyStmt->execute();
      $busyFacultyIds = $busyStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
      
      // Add debug logging if needed, or simply force integer conversion
      $busyFacultyIds = array_map('intval', $busyFacultyIds);
  } elseif ($excludeSubjectId > 0) {
      // Legacy/Specific Mode (if we ever want to revert to just checking one subject)
      // Currently the strict condition above covers this, but keeping logic clear
      $busyStmt = $pdo->prepare("SELECT DISTINCT faculty_id FROM faculty_courses WHERE course_id = ?");
      $busyStmt->execute([$excludeSubjectId]);
      $busyFacultyIds = $busyStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
  }

  // 3. Filter and Format
  $list = [];
  foreach ($allFaculty as $r) {
      $fid = (int)$r['id'];

      // Check subject requirement first
      if ($checkSubjectRequirement && !in_array($fid, $validFacultyIds)) {
          continue;
      }

      // Skip if busy
      // Ensure strict type checking isn't the issue by casting to int
      if (in_array($fid, $busyFacultyIds)) {
          continue;
      }

      $fn = trim($r['first_name'] ?? '');
      $mn = trim($r['middle_name'] ?? '');
      $ln = trim($r['last_name'] ?? '');
      $name = '';
      
      if ($ln !== '' && $fn !== '') { $name = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : ''); }
      elseif ($ln !== '') { $name = $ln; }
      elseif ($fn !== '') { $name = $fn; }
      else { $name = $r['username'] ?? ('ID ' . $r['id']); }
      
      $list[] = [
          'id' => (int)$r['id'],
          'name' => $name,
          'username' => $r['username'] ?? '',
          'email' => $r['email'] ?? ''
      ];
  }

  echo json_encode(['success'=>true,'data'=>$list,'count'=>count($list)]);

} catch (Throwable $e) {
  error_log('faculty_list_simple error: '.$e->getMessage());
  http_response_code(500);
  echo json_encode(['success'=>false,'error'=>'Server error']);
}
?>