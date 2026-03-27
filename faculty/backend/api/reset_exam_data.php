<?php
/**
 * Reset Exam Data API
 * Wipes exams and student score-related tables.
 * - Admin: scope=all → TRUNCATE core exam tables
 * - Faculty: scope=mine → delete only their exams and related records
 */

require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';

date_default_timezone_set('Asia/Manila');
AuthMiddleware::initSession();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    Response::error('Not authenticated', 401);
}
$role = $_SESSION['role'] ?? '';
$userId = (int)$_SESSION['user_id'];
$scope = ($_POST['scope'] ?? $_GET['scope'] ?? 'mine'); // 'all' or 'mine'

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root','',
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
    );

    $tableExists = function(string $t) use ($pdo) {
        try { $s = $pdo->prepare("SHOW TABLES LIKE ?"); $s->execute([$t]); return (bool)$s->fetch(PDO::FETCH_ASSOC); } catch (Exception $e) { return false; }
    };
    $colExists = function(string $t, string $c) use ($pdo) {
        try { $s = $pdo->prepare("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?"); $s->execute([$t,$c]); return ((int)$s->fetchColumn()>0); } catch (Exception $e) { return false; }
    };

    $isAdmin = in_array($role, ['admin','super_admin'], true);
    if ($scope === 'all' && !$isAdmin) {
        Response::error('Forbidden: admin only for scope=all', 403);
    }

    $result = ['mode'=>$scope, 'deleted'=>[]];
    $useTxn = ($scope !== 'all');
    if ($useTxn) { $pdo->beginTransaction(); }

    if ($scope === 'all') {
        // Global wipe by truncation
        $order = [
            'exam_student_responses',
            'exam_question_answers',
            'exam_questions',
            'exam_session_states',
            'exam_attempts',
            'exam_participants',
            'exam_sessions',
            'exams'
        ];
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($order as $t) {
            if ($tableExists($t)) {
                $pdo->exec("TRUNCATE TABLE `{$t}`");
                // Reset autoincrement if possible
                try { $pdo->exec("ALTER TABLE `{$t}` AUTO_INCREMENT = 1"); } catch (Exception $_) {}
                $result['deleted'][$t] = 'truncated';
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    } else {
        // Faculty-only wipe for their exams
        // Identify ownership column
        $ownerCol = $colExists('exams','created_by_id') ? 'created_by_id' : ($colExists('exams','faculty_id') ? 'faculty_id' : null);
        if (!$ownerCol) { throw new Exception('Ownership column not found in exams'); }

        // Get exam ids
        $examIds = [];
        $stmt = $pdo->prepare("SELECT id FROM exams WHERE {$ownerCol} = ?");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) { $examIds[] = (int)$id; }

        if (!empty($examIds)) {
            $in = implode(',', array_fill(0, count($examIds), '?'));
            // Questions by exam
            $qStmt = $pdo->prepare("SELECT id FROM exam_questions WHERE exam_id IN ($in)");
            $qStmt->execute($examIds);
            $questionIds = array_map('intval', $qStmt->fetchAll(PDO::FETCH_COLUMN));

            if (!empty($questionIds) && $tableExists('exam_question_answers')) {
                $inQ = implode(',', array_fill(0, count($questionIds), '?'));
                // Delete responses referencing question_id or answer_id
                if ($tableExists('exam_student_responses')) {
                    $hasQ = $colExists('exam_student_responses','question_id');
                    if ($hasQ) { $stmtDel = $pdo->prepare("DELETE FROM exam_student_responses WHERE question_id IN ($inQ)"); $stmtDel->execute($questionIds); }
                }
                $stmtDel = $pdo->prepare("DELETE FROM exam_question_answers WHERE question_id IN ($inQ)");
                $stmtDel->execute($questionIds);
                $result['deleted']['exam_question_answers'] = count($questionIds);
            }

            // Delete questions
            if ($tableExists('exam_questions')) {
                $inQ = implode(',', array_fill(0, count($questionIds), '?'));
                $stmtDel = $pdo->prepare("DELETE FROM exam_questions WHERE id IN ($inQ)");
                if (!empty($questionIds)) { $stmtDel->execute($questionIds); }
                $result['deleted']['exam_questions'] = count($questionIds);
            }

            // Delete sessions/attempts
            if ($tableExists('exam_sessions')) {
                $inE = implode(',', array_fill(0, count($examIds), '?'));
                $sessStmt = $pdo->prepare("SELECT id FROM exam_sessions WHERE exam_id IN ($inE)");
                $sessStmt->execute($examIds);
                $sessionIds = array_map('intval', $sessStmt->fetchAll(PDO::FETCH_COLUMN));

                if (!empty($sessionIds) && $tableExists('exam_session_states')) {
                    $inS = implode(',', array_fill(0, count($sessionIds), '?'));
                    $pdo->prepare("DELETE FROM exam_session_states WHERE session_id IN ($inS)")->execute($sessionIds);
                    $result['deleted']['exam_session_states'] = count($sessionIds);
                }

                if ($tableExists('exam_sessions')) {
                    $inS = implode(',', array_fill(0, count($sessionIds), '?'));
                    if (!empty($sessionIds)) { $pdo->prepare("DELETE FROM exam_sessions WHERE id IN ($inS)")->execute($sessionIds); }
                    $result['deleted']['exam_sessions'] = count($sessionIds);
                }
            }

            if ($tableExists('exam_attempts')) {
                $inE = implode(',', array_fill(0, count($examIds), '?'));
                $pdo->prepare("DELETE FROM exam_attempts WHERE exam_id IN ($inE)")->execute($examIds);
                $result['deleted']['exam_attempts'] = count($examIds);
            }

            if ($tableExists('exam_participants')) {
                $inE = implode(',', array_fill(0, count($examIds), '?'));
                $pdo->prepare("DELETE FROM exam_participants WHERE exam_id IN ($inE)")->execute($examIds);
                $result['deleted']['exam_participants'] = count($examIds);
            }

            // Finally delete exams
            $inE = implode(',', array_fill(0, count($examIds), '?'));
            $pdo->prepare("DELETE FROM exams WHERE id IN ($inE)")->execute($examIds);
            $result['deleted']['exams'] = count($examIds);
        }
    }

    if ($useTxn && $pdo->inTransaction()) { $pdo->commit(); }
    Response::success(['deleted'=>$result['deleted'], 'scope'=>$scope], 'Exam data reset complete');
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    Response::error('Reset failed: ' . $e->getMessage(), 500);
}
?>
