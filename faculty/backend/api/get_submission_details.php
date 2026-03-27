<?php
/**
 * Get Submission Details API
 * Get questions and answers for a submission
 */

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$faculty_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
if (!$faculty_id) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$submission_id = $_GET['submission_id'] ?? null;

if (!$submission_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Submission ID required']);
    exit;
}

try {
    // 1. Get session info
    $stmt = $db->prepare("SELECT es.*, e.title as exam_title, u.first_name, u.last_name, u.id_number 
                         FROM exam_sessions es 
                         JOIN exams e ON es.exam_id = e.id 
                         JOIN users u ON es.student_id = u.id 
                         WHERE es.id = ?");
    $stmt->execute([$submission_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        throw new Exception('Submission not found');
    }

    // 2. Calculate Time Taken
    $time_taken = 'N/A';
    if ($session['started_at']) {
        $start = new DateTime($session['started_at']);
        $end = null;
        
        if ($session['completed_at']) {
            $end = new DateTime($session['completed_at']);
        } elseif (!empty($session['auto_stopped_at'])) {
            $end = new DateTime($session['auto_stopped_at']);
        } else {
            // Try to find the last activity from responses
            $actStmt = $db->prepare("SELECT MAX(created_at) FROM exam_student_responses WHERE session_id = ?");
            $actStmt->execute([$submission_id]);
            $lastActivity = $actStmt->fetchColumn();
            
            if ($lastActivity) {
                $end = new DateTime($lastActivity);
            } elseif ($session['status'] === 'terminated') {
                 // Terminated but no responses? 0 time.
            }
        }
        
        if ($end) {
            $interval = $start->diff($end);
            $parts = [];
            if ($interval->h > 0) $parts[] = $interval->h . 'h';
            if ($interval->i > 0) $parts[] = $interval->i . 'm';
            if ($interval->s > 0) $parts[] = $interval->s . 's';
            $time_taken = empty($parts) ? '0s' : implode(' ', $parts);
        }
    }

    // 3. Get questions and responses
    $qSql = "SELECT 
                q.id, 
                q.question_text, 
                q.points as max_points, 
                q.question_type,
                er.response_text, 
                er.answer_id,
                er.points_earned, 
                er.feedback
             FROM exam_questions q
             LEFT JOIN exam_student_responses er ON er.question_id = q.id AND er.session_id = ?
             WHERE q.exam_id = ?
             ORDER BY q.id ASC";
             
    $qStmt = $db->prepare($qSql);
    $qStmt->execute([$submission_id, $session['exam_id']]);
    $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Calculate Scores
    $auto_graded_score = 0;
    $auto_graded_total = 0;
    $total_score_calc = 0;
    $total_possible = 0;
    $essay_questions = [];

    foreach ($questions as $q) {
        $max = floatval($q['max_points']);
        $earned = floatval($q['points_earned'] ?? 0);
        
        $total_possible += $max;
        $total_score_calc += $earned;

        if ($q['question_type'] === 'essay') {
            // Add to essay list for grading
            $essay_questions[] = [
                'id' => $q['id'],
                'question_text' => $q['question_text'],
                'student_answer' => $q['response_text'] ?? '(No answer provided)',
                'score' => $earned,
                'max_score' => $max,
                'feedback' => $q['feedback'] ?? '',
                'sample_answer' => '' // We don't have this in schema yet
            ];
        } else {
            // Auto-graded (MCQ, True/False)
            $auto_graded_score += $earned;
            $auto_graded_total += $max;
        }
    }

    // 5. Construct Response
    $response_data = [
        'student_name' => $session['first_name'] . ' ' . $session['last_name'],
        'exam_title' => $session['exam_title'],
        'submission_date' => $session['completed_at'] ?? $session['auto_stopped_at'] ?? $session['started_at'],
        'time_taken' => $time_taken,
        'auto_graded_score' => number_format($auto_graded_score, 2),
        'auto_graded_total' => number_format($auto_graded_total, 2),
        'total_score' => number_format($total_score_calc, 2),
        'total_possible' => number_format($total_possible, 2),
        'status' => $session['status'],
        'is_flagged' => $session['is_flagged'] ?? 0,
        'essay_questions' => $essay_questions
    ];

    echo json_encode([
        'status' => 'success',
        'data' => $response_data
    ]);

} catch (Exception $e) {
    error_log("Get Submission Details Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>