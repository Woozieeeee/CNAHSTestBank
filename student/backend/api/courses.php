<?php
/**
 * Student Courses API
 *
 * Endpoint: /NewFolder/student/backend/api/courses.php
 * Method: GET
 * Returns the distinct set of current courses for the logged-in student.
 *
 * Notes:
 * - Your schema uses exams with a column previously named `department`. You indicated
 *   it is being renamed to `course` (or `courses`). This API detects the available column
 *   and uses it as the course label. If none is found, it returns an empty list.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../../auth/auth_middleware.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    http_response_code($e->getCode() ?: 401);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

$studentId = AuthMiddleware::getCurrentUserId();

$items = [];
$termLabel = 'Current Semester';

try {
    require_once __DIR__ . '/../../../config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    if ($pdo) {
        // Detect which course-like column exists on exams
        $col = null;
        $q = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exams' AND COLUMN_NAME IN ('course','courses','department')");
        $cols = $q ? $q->fetchAll(PDO::FETCH_COLUMN) : [];
        if (in_array('course', $cols, true)) $col = 'course';
        elseif (in_array('courses', $cols, true)) $col = 'courses';
        elseif (in_array('department', $cols, true)) $col = 'department';

        if ($col) {
            // 1) Preferred: distinct courses from student's engaged exams (submitted or in-progress)
            $sql1 = "SELECT DISTINCT e.`$col` AS course_name\n                     FROM exam_session_states s\n                     JOIN exams e ON e.id = s.exam_id\n                     WHERE (s.student_id = :sid OR s.user_id = :sid)\n                       AND (s.status IN ('in_progress','submitted') OR s.submitted_at IS NOT NULL)\n                       AND e.`$col` IS NOT NULL AND e.`$col` <> ''\n                     ORDER BY e.`$col`";
            $stmt1 = $pdo->prepare($sql1);
            $stmt1->execute([':sid' => $studentId]);
            $rows = $stmt1->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 2) Fallback: distinct courses from currently available exams
            if (!count($rows)) {
                $sql2 = "SELECT DISTINCT e.`$col` AS course_name\n                         FROM exams e\n                         WHERE COALESCE(e.status, 'draft') IN ('active','scheduled')\n                           AND (e.start_time IS NULL OR e.start_time <= NOW())\n                           AND (e.end_time IS NULL OR e.end_time > NOW())\n                           AND e.`$col` IS NOT NULL AND e.`$col` <> ''\n                         ORDER BY e.`$col`";
                $stmt2 = $pdo->query($sql2);
                $rows = $stmt2 ? ($stmt2->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            }

            $items = array_map(function($r){ return [ 'title' => $r['course_name'] ]; }, $rows);
        }
    }
} catch (Throwable $e) {
    // Log minimal info for debugging
    if (is_dir(__DIR__ . '/../../../logs')) {
        error_log('[courses_api] ' . $e->getMessage() . "\n", 3, __DIR__ . '/../../../logs/student_courses_api.log');
    }
}

echo json_encode([
    'success' => true,
    'studentId' => $studentId,
    'term_label' => $termLabel,
    'count' => count($items),
    'items' => $items,
]);
?>
