<?php
// admin/backend/api/create_subject_for_section.php
// Creates a course/subject and assigns it to a specific section (sections.course_id)

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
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
    $course_code = trim($input['code'] ?? $input['course_code'] ?? '');
    $course_name = trim($input['name'] ?? $input['course_name'] ?? '');
    $section_id  = isset($input['section_id']) ? (int)$input['section_id'] : 0;
    if ($course_code === '' || $course_name === '' || $section_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code, name, and section are required']);
        exit;
    }

    $db = new Database();
    $pdo = $db->getConnection();
    $userId = AuthMiddleware::getCurrentUserId();

    // Create or reuse course by code
    $courseId = null;
    $check = $pdo->prepare('SELECT id FROM courses WHERE course_code = ?');
    $check->execute([$course_code]);
    $row = $check->fetch(PDO::FETCH_ASSOC);
    if ($row && isset($row['id'])) {
        $courseId = (int)$row['id'];
    } else {
        $ins = $pdo->prepare('INSERT INTO courses (course_code, course_name, created_by) VALUES (?, ?, ?)');
        $ins->execute([$course_code, $course_name, $userId]);
        $courseId = (int)$pdo->lastInsertId();
    }

    // Assign to section via sections.course_id if available; otherwise assign to instructors of the section
    $hasCourseIdCol = false;
    try {
        $col = $pdo->prepare('SHOW COLUMNS FROM sections LIKE ?');
        $col->execute(['course_id']);
        $hasCourseIdCol = (bool)$col->fetch();
    } catch (Throwable $_) {}

    if ($hasCourseIdCol) {
        $upd = $pdo->prepare('UPDATE sections SET course_id = ? WHERE id = ?');
        $upd->execute([$courseId, $section_id]);
    } else {
        // Fallback: assign subject to all instructors already linked to this section
        $fcHasAssignedAt = false;
        try {
            $col2 = $pdo->prepare('SHOW COLUMNS FROM faculty_courses LIKE ?');
            $col2->execute(['assigned_at']);
            $fcHasAssignedAt = (bool)$col2->fetch();
        } catch (Throwable $_) {}

        $facStmt = $pdo->prepare('SELECT faculty_id FROM section_faculty WHERE section_id = ?');
        $facStmt->execute([$section_id]);
        $facRows = $facStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($facRows as $r) {
            $fid = (int)($r['faculty_id'] ?? 0);
            if ($fid <= 0) continue;
            $chk = $pdo->prepare('SELECT 1 FROM faculty_courses WHERE faculty_id = ? AND course_id = ? LIMIT 1');
            $chk->execute([$fid, $courseId]);
            if (!$chk->fetch()) {
                if ($fcHasAssignedAt) {
                    $ins = $pdo->prepare('INSERT INTO faculty_courses (faculty_id, course_id, assigned_at) VALUES (?, ?, NOW())');
                    $ins->execute([$fid, $courseId]);
                } else {
                    // Minimal insert
                    $ins = $pdo->prepare('INSERT INTO faculty_courses (faculty_id, course_id) VALUES (?, ?)');
                    $ins->execute([$fid, $courseId]);
                }
            }
        }
    }

    // Optional audit
    try {
        $log = $pdo->prepare('INSERT INTO audit_logs (user_id, action, description) VALUES (?, ?, ?)');
        $log->execute([$userId, 'assign_subject_to_section', "Assigned course {$course_code} to section {$section_id}"]);
    } catch (Throwable $_) {}

    echo json_encode(['success' => true, 'message' => 'Subject added and assigned to section', 'data' => [
        'course_id' => $courseId,
        'course_code' => $course_code,
        'course_name' => $course_name,
        'section_id' => $section_id
    ]]);
} catch (Throwable $e) {
    error_log('create_subject_for_section error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to create and assign subject.']);
}
?>
