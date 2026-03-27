<?php
/**
 * Section Statistics API
 * Endpoint: /NewFolder/student/backend/api/section_stats.php?section_id=123
 * Method: GET
 * Auth: Requires logged-in student.
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
// Ideally use middleware, but for lightweight API we can just check session
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$studentId = (int)$_SESSION['user_id'];
$sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;

if ($sectionId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid section ID']);
    exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
$db = new Database();
$pdo = $db->getConnection();

try {
    // 1. Get Faculty ID for this section (to fetch resources)
    // We assume resources are linked to the faculty teaching the section
    $facultyId = 0;
    try {
        $stmt = $pdo->prepare("SELECT faculty_id FROM section_faculty WHERE section_id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$sectionId]);
        $facultyId = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        // Table might not exist or other error, ignore
    }

    // 2. Count Active Exams
    // Exams specifically assigned to this section OR directly to this student for this section
    // AND currently available
    $activeExams = 0;
    $completedExams = 0;
    try {
        // Active Exams: Available now
        $sqlExams = "SELECT COUNT(DISTINCT e.id) 
                     FROM exams e 
                     WHERE e.section_id = :sid 
                     AND CONVERT_TZ(NOW(), @@session.time_zone, '+08:00') BETWEEN e.start_time AND e.end_time";
        
        $stmtExams = $pdo->prepare($sqlExams);
        $stmtExams->execute([':sid' => $sectionId]);
        $activeExams = (int)$stmtExams->fetchColumn();

        // Completed Exams
        // Check both 'submitted' status OR non-null submitted_at
        $sqlCompleted = "SELECT COUNT(DISTINCT exam_id) 
                         FROM exam_session_states 
                         WHERE user_id = :uid 
                         AND (status = 'submitted' OR submitted_at IS NOT NULL)
                         AND exam_id IN (SELECT id FROM exams WHERE section_id = :sid)";
        $stmtCompleted = $pdo->prepare($sqlCompleted);
        $stmtCompleted->execute([':uid' => $studentId, ':sid' => $sectionId]);
        $completedExams = (int)$stmtCompleted->fetchColumn();

    } catch (Exception $e) {
        error_log("SectionStats Active Exams Error: " . $e->getMessage());
    }

    // 3. Count Resources
    $resourcesCount = 0;
    try {
        $sqlResources = "SELECT COUNT(*) FROM faculty_resources WHERE section_id = ?";
        $stmtRes = $pdo->prepare($sqlResources);
        $stmtRes->execute([$sectionId]);
        $resourcesCount = (int)$stmtRes->fetchColumn();
    } catch (Exception $e) {
        error_log("SectionStats Resources Error: " . $e->getMessage());
    }

    // 4. Calculate Average Grade
    // Average of score_percent from exam_session_states for this student AND exams in this section
    $averageGrade = 0; // Default to 0 or null
    $hasGrades = false;
    try {
        // Join session_states with exams to filter by section_id
        $sqlGrade = "SELECT AVG(s.score_percent) 
                     FROM exam_session_states s
                     INNER JOIN exams e ON e.id = s.exam_id
                     WHERE s.user_id = :uid 
                     AND e.section_id = :sid 
                     AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)
                     AND s.score_percent IS NOT NULL";
        
        $stmtGrade = $pdo->prepare($sqlGrade);
        $stmtGrade->execute([':uid' => $studentId, ':sid' => $sectionId]);
        $result = $stmtGrade->fetchColumn();
        
        if ($result !== false && $result !== null) {
            $averageGrade = round((float)$result, 2); // Round to 2 decimals
            $hasGrades = true;
        }
    } catch (Exception $e) {
        error_log("SectionStats Avg Grade Error: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'stats' => [
            'active_exams' => $activeExams,
            'completed_exams' => $completedExams,
            'resources' => $resourcesCount,
            'average_grade' => $hasGrades ? $averageGrade . '%' : '--'
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server Error',
        'error' => $e->getMessage()
    ]);
}
