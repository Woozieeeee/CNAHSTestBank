<?php
/**
 * REMASTERED Profile Stats API v2
 * Returns: Active Exams, Completed Exams, Average Grade (%)
 */

// 1. Error Handling Setup
error_reporting(E_ALL);
ini_set('display_errors', 0); 
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// 2. Session Management
require_once __DIR__ . '/../../../auth/auth_middleware.php';

// 3. Response Headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// 4. Authentication Check
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated',
        'stats' => [
            'active_exams' => '0',
            'completed_exams' => '0',
            'average_grade' => '0%'
        ]
    ]);
    exit;
}

$studentId = $_SESSION['user_id'];

try {
    // 5. Database Connection
    $configPath = __DIR__ . '/../../../config/database.php';
    if (!file_exists($configPath)) {
        throw new Exception("Database config not found at $configPath");
    }
    require_once $configPath;

    $db = new Database();
    $pdo = $db->getConnection();
    
    // 6. Get User Details
    $stmtUser = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
    $stmtUser->execute([$studentId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
    $email = $user['email'] ?? ($_SESSION['email'] ?? 'Student');

    // 7. Calculate Completed Exams & Average Grade
    $stmtCompleted = $pdo->prepare("
        SELECT score_percent 
        FROM exam_session_states 
        WHERE user_id = ? 
        AND (status = 'submitted' OR submitted_at IS NOT NULL)
        AND score_percent IS NOT NULL
    ");
    $stmtCompleted->execute([$studentId]);
    $scores = $stmtCompleted->fetchAll(PDO::FETCH_COLUMN);

    $completedExamsCount = count($scores);
    $averageGrade = "0%";

    if ($completedExamsCount > 0) {
        $totalScore = array_sum($scores);
        $averagePercent = $totalScore / $completedExamsCount;
        $averageGrade = round($averagePercent) . "%";
    }

    // 8. Count Active Exams (Available Now)
    // Exams the student is enrolled in (via section) AND are currently open
    $stmtActive = $pdo->prepare("
        SELECT COUNT(DISTINCT e.id) 
        FROM exams e
        JOIN section_students ss ON e.section_id = ss.section_id
        WHERE ss.student_id = :uid
        AND NOW() BETWEEN e.start_time AND e.end_time
    ");
    
    $stmtActive->execute([':uid' => $studentId]);
    $activeExamsCount = (int)$stmtActive->fetchColumn();

    // 9. Success Response
    echo json_encode([
        'success' => true,
        'stats' => [
            'active_exams' => (string)$activeExamsCount,
            'completed_exams' => (string)$completedExamsCount,
            'average_grade' => $averageGrade,
            'email' => $email
        ]
    ]);

} catch (Exception $e) {
    // 10. Robust Error Response
    error_log("Profile Stats Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'System error',
        'error' => $e->getMessage(),
        'stats' => [
            'active_exams' => '0',
            'completed_exams' => '0',
            'average_grade' => '0%'
        ]
    ]);
}
?>