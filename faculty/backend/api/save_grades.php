<?php
/**
 * Save Grades API
 * Saves grades and feedback for a student submission
 */

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

// Initialize database
$database = new Database();
$db = $database->getConnection();

// Check authentication
$faculty_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$role = $_SESSION['role'] ?? $_SESSION['user']['role'] ?? null;

if (!$faculty_id || $role !== 'faculty') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Get POST data
$submission_id = $_POST['submission_id'] ?? null;
$question_grades = $_POST['question_grades'] ?? [];
$flagged = $_POST['flagged'] ?? 'false';

if (!$submission_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Submission ID is required']);
    exit;
}

try {
    $db->beginTransaction();

    // Verify submission exists
    $stmt = $db->prepare("
        SELECT es.*, e.created_by_id 
        FROM exam_sessions es 
        JOIN exams e ON es.exam_id = e.id 
        WHERE es.id = ?
    ");
    $stmt->execute([$submission_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        throw new Exception('Submission not found');
    }

    if ($session['created_by_id'] != $faculty_id) {
        throw new Exception('Unauthorized: You can only grade exams you created');
    }

    $totalScore = 0;

    // Update individual question grades
    if (is_array($question_grades)) {
        foreach ($question_grades as $grade) {
            $qId = $grade['question_id'];
            $score = floatval($grade['score']);
            $feedback = $grade['feedback'] ?? null;
            
            $totalScore += $score;

            // Check if response exists
            $checkStmt = $db->prepare("SELECT id FROM exam_student_responses WHERE session_id = ? AND question_id = ?");
            $checkStmt->execute([$submission_id, $qId]);
            $response = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($response) {
                // Update existing response
                $sql = "UPDATE exam_student_responses SET points_earned = ?, feedback = ? WHERE id = ?";
                $updStmt = $db->prepare($sql);
                $updStmt->execute([$score, $feedback, $response['id']]);
            } else {
                // Insert new response
                $sql = "INSERT INTO exam_student_responses (session_id, question_id, points_earned, feedback) VALUES (?, ?, ?, ?)";
                $insStmt = $db->prepare($sql);
                $insStmt->execute([$submission_id, $qId, $score, $feedback]);
            }
        }
    }

    // Recalculate total score from all responses to include auto-graded questions
    $scoreStmt = $db->prepare("SELECT SUM(points_earned) FROM exam_student_responses WHERE session_id = ?");
    $scoreStmt->execute([$submission_id]);
    $totalScore = $scoreStmt->fetchColumn() ?: 0;

    // Update total score in exam_sessions
    $newStatus = ($session['status'] === 'pending' || $session['status'] === 'in_progress') ? 'completed' : $session['status'];
    
    // Handle flagging
    $isFlagged = ($flagged === 'true' || $flagged === true || $flagged === 1 || $flagged === '1') ? 1 : 0;

    $updSession = $db->prepare("UPDATE exam_sessions SET score = ?, status = ?, is_flagged = ? WHERE id = ?");
    $updSession->execute([$totalScore, $newStatus, $isFlagged, $submission_id]);

    $db->commit();

    echo json_encode(['status' => 'success', 'message' => 'Grades saved successfully']);

} catch (Exception $e) {
    $db->rollBack();
    error_log("Save Grades Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>