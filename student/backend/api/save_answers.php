<?php
// student/backend/api/save_answers.php
// Persist autosave payload to DB and respond JSON; requires authenticated student.

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$emit = function(array $payload, int $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = method_exists($e, 'getCode') && $e->getCode() ? (int)$e->getCode() : 401;
    $emit(['success' => false, 'message' => $e->getMessage()], $code);
}

// Parse JSON body
$raw = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) {
    $emit(['success' => false, 'message' => 'Invalid JSON body'], 400);
}

$sessionId = isset($data['sessionId']) ? (string)$data['sessionId'] : '';
$answers   = isset($data['answers']) && is_array($data['answers']) ? $data['answers'] : [];
$current   = isset($data['currentQuestionIndex']) ? (int)$data['currentQuestionIndex'] : null;
// Optional fields if frontend sends them in future
$examId    = isset($data['examId']) ? (string)$data['examId'] : ($_GET['examId'] ?? '');

if ($sessionId === '') {
    $emit(['success' => false, 'message' => 'Missing sessionId'], 400);
}

// Persist into DB (idempotent upsert by user_id + exam_id)
try {
    $db = (new Database())->getConnection();

    // Ensure table exists (safe idempotent)
    $db->exec("CREATE TABLE IF NOT EXISTS exam_session_states (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        exam_id VARCHAR(64) NOT NULL,
        session_id VARCHAR(128) NOT NULL,
        answers_json LONGTEXT NULL,
        current_index INT NULL,
        ends_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_user_exam (user_id, exam_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($userId <= 0) { $emit(['success' => false, 'message' => 'Unauthorized'], 401); }

    // If examId is not explicitly provided by client, attempt to derive from sessionId prefix (best-effort, optional)
    if ($examId === '') {
        // No reliable mapping available; keep empty and rely on previously created row keyed by session_id if needed.
        // For now, require examId for correct upsert targeting.
    }

    if ($examId === '') {
        // Without examId, we cannot safely upsert on uniq_user_exam; respond with 400 to encourage client to include it.
        // Frontend can be updated to include examId in autosave payload if needed.
        // However, to maintain backward compat, try updating by session_id when a unique row exists.
        $stmt = $db->prepare("SELECT id, exam_id FROM exam_session_states WHERE user_id=? AND session_id=? LIMIT 1");
        $stmt->execute([$userId, $sessionId]);
        $row = $stmt->fetch();
        if ($row && !empty($row['exam_id'])) {
            $examId = (string)$row['exam_id'];
        }
    }

    if ($examId === '') {
        $emit(['success' => false, 'message' => 'Missing examId'], 400);
    }

    $answersJson = json_encode($answers, JSON_UNESCAPED_UNICODE);
    $now = (new DateTime('now'))->format('Y-m-d H:i:s');

    // Simple rate limiting: if updated within the last 5 seconds, skip write
    $throttled = false;
    $chk = $db->prepare("SELECT updated_at FROM exam_session_states WHERE user_id=? AND exam_id=? LIMIT 1");
    $chk->execute([$userId, $examId]);
    if ($row = $chk->fetch()) {
        $last = strtotime($row['updated_at'] ?? '1970-01-01 00:00:00');
        if ($last && (time() - $last) < 5) {
            $throttled = true;
        }
    }

    // Upsert: insert new or update existing by (user_id, exam_id)
    if (!$throttled) {
        $sql = "INSERT INTO exam_session_states (user_id, exam_id, session_id, answers_json, current_index, created_at, updated_at)
                VALUES (:uid, :eid, :sid, :ans, :idx, :now, :now)
                ON DUPLICATE KEY UPDATE session_id=VALUES(session_id), answers_json=VALUES(answers_json), current_index=VALUES(current_index), updated_at=VALUES(updated_at)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':uid' => $userId,
            ':eid' => $examId,
            ':sid' => $sessionId,
            ':ans' => $answersJson,
            ':idx' => $current,
            ':now' => $now,
        ]);
    }

    // Best-effort dual-write of per-question responses into exam_student_responses
    try {
        // Ensure table exists with a sane schema for per-question analytics
        $db->exec("CREATE TABLE IF NOT EXISTS exam_student_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL,
            question_id INT NOT NULL,
            answer_id INT NULL,
            response_text TEXT NULL,
            points_earned DECIMAL(5,2) DEFAULT 0.00,
            time_spent_seconds INT DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Try to add a helpful unique key for upsert semantics (ignore if exists)
        try { $db->exec("ALTER TABLE exam_student_responses ADD UNIQUE KEY uniq_session_question (session_id, question_id)"); } catch (Throwable $_) {}

        // Detect session_id column type to adapt to installations where it's VARCHAR in a pre-existing table
        $sidIsInt = true;
        try {
            $col = $db->query("SHOW COLUMNS FROM exam_student_responses LIKE 'session_id'")->fetch(PDO::FETCH_ASSOC);
            if ($col && isset($col['Type']) && stripos((string)$col['Type'], 'int') === false) { $sidIsInt = false; }
        } catch (Throwable $_) {}

        // Prepare insert/upsert statements depending on unique key availability
        $hasUnique = false;
        try {
            $idx = $db->query("SHOW INDEX FROM exam_student_responses WHERE Key_name='uniq_session_question'")->fetch(PDO::FETCH_ASSOC);
            $hasUnique = (bool)$idx;
        } catch (Throwable $_) {}

        // Normalize answers payload to a list of {question_id, answer_id|null, response_text|null, time_spent_seconds?}
        $rows = [];
        if (is_array($answers)) {
            foreach ($answers as $k => $v) {
                $questionId = null; $answerId = null; $respText = null; $spent = 0;
                if (is_array($v)) {
                    // Shape A: { questionId, answerId|selectedAnswerId|value, responseText, timeSpentSeconds }
                    $questionId = isset($v['questionId']) ? (int)$v['questionId'] : (is_numeric($k) ? (int)$k : null);
                    if (isset($v['answerId'])) { $answerId = is_null($v['answerId']) ? null : (int)$v['answerId']; }
                    elseif (isset($v['selectedAnswerId'])) { $answerId = is_null($v['selectedAnswerId']) ? null : (int)$v['selectedAnswerId']; }
                    elseif (isset($v['value']) && is_numeric($v['value'])) { $answerId = (int)$v['value']; }
                    // Map letter-based selection to answer_id later after we collect all qids
                    if (isset($v['responseText']) && is_string($v['responseText'])) { $respText = $v['responseText']; }
                    if (isset($v['timeSpentSeconds']) && is_numeric($v['timeSpentSeconds'])) { $spent = (int)$v['timeSpentSeconds']; }
                } else {
                    // Shape B: { [questionId]: answerId|string }
                    $questionId = is_numeric($k) ? (int)$k : null;
                    if (is_int($v) || (is_string($v) && ctype_digit($v))) { $answerId = (int)$v; }
                    elseif (is_string($v)) { $respText = $v; }
                }
                if ($questionId !== null) {
                    $rows[] = [
                        'question_id' => $questionId,
                        'answer_id' => $answerId,
                        'response_text' => $respText,
                        'time_spent_seconds' => $spent,
                        // Preserve raw letter(s) if present for mapping step
                        'raw_letters' => (is_array($v) && isset($v['answer']) && is_array($v['answer']) && !empty($v['answer'])) ? $v['answer'] : null,
                    ];
                }
            }
        }

        if (!empty($rows)) {
            // If any row lacks answer_id but has raw_letters, build a mapping from letters to answer_id per question
            $needMapQids = array_values(array_unique(array_map(function($r){ return ($r['answer_id']===null && is_array($r['raw_letters'])) ? (int)$r['question_id'] : null; }, $rows)));
            $needMapQids = array_values(array_filter($needMapQids, fn($v) => $v !== null));
            $letterMap = [];
            if (!empty($needMapQids)) {
                $inQ = implode(',', array_map('intval', $needMapQids));
                $stmtMap = $db->query("SELECT question_id, id AS answer_id FROM exam_question_answers WHERE question_id IN ($inQ) ORDER BY question_id ASC, id ASC");
                $byQ = [];
                while ($row = $stmtMap->fetch(PDO::FETCH_ASSOC)) {
                    $qid = (int)$row['question_id'];
                    if (!isset($byQ[$qid])) { $byQ[$qid] = []; }
                    $byQ[$qid][] = $row;
                }
                $alphabet = range('A','Z');
                $sidForHash = (string)$sessionId;
                foreach ($byQ as $qid => $rows) {
                    usort($rows, function($a, $b) use ($sidForHash) {
                        $ha = substr(sha1($sidForHash . '|' . $a['answer_id']), 0, 8);
                        $hb = substr(sha1($sidForHash . '|' . $b['answer_id']), 0, 8);
                        if ($ha === $hb) return 0; return ($ha < $hb) ? -1 : 1;
                    });
                    $i = 0; $letterMap[$qid] = [];
                    foreach ($rows as $r) {
                        $letter = $alphabet[$i] ?? (string)($i+1); $i++;
                        $letterMap[$qid][$letter] = (int)$r['answer_id'];
                    }
                }
                // Apply mapping
                foreach ($rows as &$r) {
                    if ($r['answer_id'] === null && is_array($r['raw_letters']) && !empty($r['raw_letters'])) {
                        $letter = (string)$r['raw_letters'][0];
                        if (isset($letterMap[$r['question_id']][$letter])) {
                            $r['answer_id'] = (int)$letterMap[$r['question_id']][$letter];
                        }
                    }
                }
                unset($r);
            }

            // Coerce session id based on detected type; if int required but non-numeric, skip writes safely
            $sidValue = $sidIsInt ? (ctype_digit((string)$sessionId) ? (int)$sessionId : null) : (string)$sessionId;
            if ($sidValue !== null && $sidValue !== '') {
                if ($hasUnique) {
                    $sql = "INSERT INTO exam_student_responses (session_id, question_id, answer_id, response_text, time_spent_seconds)
                            VALUES (:sid, :qid, :aid, :txt, :t)
                            ON DUPLICATE KEY UPDATE answer_id=VALUES(answer_id), response_text=VALUES(response_text), time_spent_seconds=VALUES(time_spent_seconds)";
                    $ins = $db->prepare($sql);
                    foreach ($rows as $r) {
                        $ins->execute([
                            ':sid' => $sidValue,
                            ':qid' => $r['question_id'],
                            ':aid' => $r['answer_id'],
                            ':txt' => $r['response_text'],
                            ':t'   => $r['time_spent_seconds'],
                        ]);
                    }
                } else {
                    // Fallback without unique key: try delete+insert to mimic upsert semantics
                    $del = $db->prepare("DELETE FROM exam_student_responses WHERE session_id = :sid AND question_id = :qid");
                    $ins = $db->prepare("INSERT INTO exam_student_responses (session_id, question_id, answer_id, response_text, time_spent_seconds) VALUES (:sid, :qid, :aid, :txt, :t)");
                    foreach ($rows as $r) {
                        $del->execute([':sid' => $sidValue, ':qid' => $r['question_id']]);
                        $ins->execute([
                            ':sid' => $sidValue,
                            ':qid' => $r['question_id'],
                            ':aid' => $r['answer_id'],
                            ':txt' => $r['response_text'],
                            ':t'   => $r['time_spent_seconds'],
                        ]);
                    }
                }
            } else {
                // Session id is required by schema; cannot persist rows if non-numeric while column is INT
                try {
                    $logDir = __DIR__ . '/../../../logs'; if (!is_dir($logDir)) { @mkdir($logDir, 0777, true); }
                    @file_put_contents($logDir . '/exam_autosave.log', json_encode(['ts'=>date('c'),'note'=>'skip_exam_student_responses','reason'=>'non_numeric_session_id_for_int_column','sessionId'=>$sessionId]) . PHP_EOL, FILE_APPEND);
                } catch (Throwable $_) {}
            }
        }
    } catch (Throwable $_) {
        // Never fail autosave due to analytics table issues
    }

    // Minimal telemetry log (non-fatal on failure)
    try {
        $logDir = __DIR__ . '/../../../logs';
        if (!is_dir($logDir)) { @mkdir($logDir, 0777, true); }
        $logFile = $logDir . '/exam_autosave.log';
        $entry = [
            'ts' => date('c'),
            'user_id' => $userId,
            'exam_id' => $examId,
            'sessionId' => $sessionId,
            'currentIndex' => $current,
            'answers_count' => is_array($answers) ? count($answers) : 0,
            'ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ];
        @file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND);
    } catch (Throwable $_) {}
} catch (Throwable $_) {
    // On DB error, still return a JSON error to let frontend react appropriately
    $emit(['success' => false, 'message' => 'Failed to persist autosave'], 500);
}

$emit(['success' => true, 'throttled' => isset($throttled) && $throttled]);

