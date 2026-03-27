<?php
/**
 * Retake Exam API
 * Allows faculty to reset a student's exam attempt
 * Endpoint: /NewFolder/faculty/backend/api/retake_exam.php
 * Method: POST
 */

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

try {
    // Auth Check
    session_name('admin_session');
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
        throw new Exception('Unauthorized access');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $submissionId = $input['submission_id'] ?? null;

    if (!$submissionId) {
        throw new Exception('Missing submission ID');
    }

    $db = (new Database())->getConnection();

    // Verify the submission belongs to an exam created by this faculty
    // submissionId corresponds to exam_sessions.id based on get_submissions.php
    $stmt = $db->prepare("
        SELECT es.exam_id, es.student_id, e.created_by_id, e.faculty_id
        FROM exam_sessions es 
        JOIN exams e ON es.exam_id = e.id 
        WHERE es.id = ?
    ");
    $stmt->execute([$submissionId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new Exception('Submission not found');
    }

    // Strict ownership check
    $userId = $_SESSION['user_id'];
    if (($row['created_by_id'] != $userId) && ($row['faculty_id'] != $userId)) {
        throw new Exception('Unauthorized to modify this exam');
    }

    $examId = $row['exam_id'];
    $studentId = $row['student_id'];

    $db->beginTransaction();

    // 1. Delete from exam_student_responses (answers)
    $delResp = $db->prepare("DELETE FROM exam_student_responses WHERE session_id = ?");
    $delResp->execute([$submissionId]);

    // 2. Delete from exam_sessions (the submission record)
    $delSess = $db->prepare("DELETE FROM exam_sessions WHERE id = ?");
    $delSess->execute([$submissionId]);

    // 3. Delete from exam_session_states (active session state)
    $delState = $db->prepare("DELETE FROM exam_session_states WHERE user_id = ? AND exam_id = ?");
    $delState->execute([$studentId, $examId]);

    // 4. Delete from exam_attempts (attempt tracking)
    $delAtt = $db->prepare("DELETE FROM exam_attempts WHERE student_id = ? AND exam_id = ?");
    $delAtt->execute([$studentId, $examId]);
    
    // 5. Delete from exam_results/grades if exists?
    // Assuming grades are stored in exam_sessions or computed on fly.

    $db->commit();

    echo json_encode(['success' => true, 'message' => 'Exam attempt reset successfully. The student can now retake the exam.']);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
