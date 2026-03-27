<?php
/**
 * Question Bank Secure Wipe API
 * Clears all question bank questions and associated option/response data
 * - Faculty: wipes only their personal Question Bank exam
 * - Admin: can wipe all question bank questions system-wide with scope=all
 * Provides full audit trail and runs in a single transaction.
 */

require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../shared/lib/Audit.php';

date_default_timezone_set('Asia/Manila');

// Initialize session
AuthMiddleware::initSession();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    // AuthN/AuthZ
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        Response::error('Not authenticated', 401);
        exit;
    }
    $userId = (int)($_SESSION['user_id']);
    $role = $_SESSION['role'] ?? 'faculty';
    $isAdmin = in_array($role, ['admin', 'super_admin']);

    $db = Database::getInstance();
    $pdo = $db->getConnection();

    // Determine scope
    $scopeAll = isset($_POST['scope']) && $_POST['scope'] === 'all' && $isAdmin;

    // Identify target questions
    // Faculty scope: only questions belonging to their personal Question Bank exam
    // Admin scope: all questions from any exam titled "Question Bank"
    $findExamIdsSql = $scopeAll
        ? "SELECT id FROM exams WHERE title = 'Question Bank'"
        : "SELECT id FROM exams WHERE title = 'Question Bank' AND faculty_id = ?";
    $examRows = $scopeAll ? $db->fetchAll($findExamIdsSql) : $db->fetchAll($findExamIdsSql, [$userId]);
    $examIds = array_map(function ($r) { return (int)$r['id']; }, $examRows ?: []);

    if (!$scopeAll && empty($examIds)) {
        // Nothing to wipe; return success with zero counts
        Response::success([
            'deleted_questions' => 0,
            'deleted_options' => 0,
            'deleted_responses' => 0
        ], 'No Question Bank exam found for this faculty');
        exit;
    }

    // Build IN clause for questions
    $inClause = '';
    $params = [];
    if ($scopeAll) {
        $inClause = "e.title = 'Question Bank'";
    } else {
        $inClause = 'eq.exam_id IN (' . implode(',', array_fill(0, count($examIds), '?')) . ')';
        $params = $examIds;
    }

    // Collect question IDs to wipe
    $qidSql = $scopeAll
        ? "SELECT eq.id FROM exam_questions eq JOIN exams e ON e.id = eq.exam_id WHERE e.title = 'Question Bank'"
        : "SELECT eq.id FROM exam_questions eq WHERE eq.exam_id IN (" . implode(',', array_fill(0, count($examIds), '?')) . ")";
    $questionRows = $scopeAll ? $db->fetchAll($qidSql) : $db->fetchAll($qidSql, $examIds);
    $questionIds = array_map(function ($r) { return (int)$r['id']; }, $questionRows ?: []);

    // If nothing found, still respond gracefully
    if (empty($questionIds)) {
        Response::success([
            'deleted_questions' => 0,
            'deleted_options' => 0,
            'deleted_responses' => 0
        ], 'No questions found to delete');
        exit;
    }

    // Execute transactional wipe
    $pdo->beginTransaction();
    $deleted = [ 'questions' => 0, 'options' => 0, 'responses' => 0 ];

    // Delete responses first if table exists
    $hasResponses = false;
    try {
        $hasResponses = (bool)$db->fetchOne("SHOW TABLES LIKE 'exam_student_responses'");
    } catch (Exception $_) { $hasResponses = false; }
    if ($hasResponses) {
        // Use question_id when present
        $respHasQid = false;
        try { $respHasQid = (bool)$db->fetchOne("SHOW COLUMNS FROM exam_student_responses LIKE 'question_id'"); } catch (Exception $_) {}
        if ($respHasQid) {
            $in = implode(',', array_fill(0, count($questionIds), '?'));
            $stmt = $pdo->prepare("DELETE FROM exam_student_responses WHERE question_id IN ($in)");
            $stmt->execute($questionIds);
            $deleted['responses'] += (int)$stmt->rowCount();
        }
    }

    // Delete options
    $in = implode(',', array_fill(0, count($questionIds), '?'));
    $stmtOpt = $pdo->prepare("DELETE FROM exam_question_answers WHERE question_id IN ($in)");
    $stmtOpt->execute($questionIds);
    $deleted['options'] += (int)$stmtOpt->rowCount();

    // Delete questions
    $stmtQ = $pdo->prepare("DELETE FROM exam_questions WHERE id IN ($in)");
    $stmtQ->execute($questionIds);
    $deleted['questions'] += (int)$stmtQ->rowCount();

    $pdo->commit();

    // Audit trail
    Audit::record('question_bank_wipe', [
        'actor_id' => $userId,
        'scope' => $scopeAll ? 'all' : 'faculty',
        'exam_ids' => $examIds,
        'question_ids' => $questionIds,
        'deleted' => $deleted
    ]);

    Response::success([
        'deleted_questions' => $deleted['questions'],
        'deleted_options' => $deleted['options'],
        'deleted_responses' => $deleted['responses']
    ], 'Question bank wiped successfully');
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    Audit::record('question_bank_wipe_failed', [ 'error' => $e->getMessage() ]);
    Response::error('Failed to wipe question bank: ' . $e->getMessage(), 500);
}

?>
