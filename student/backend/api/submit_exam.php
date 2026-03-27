<?php
// student/backend/api/submit_exam.php
// Final submission endpoint: locks in answers and marks session as submitted.

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$emit = function(array $payload, int $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};

// Lightweight logger specifically for exam submissions
function exam_submit_log(string $line): void {
    try {
        $dir = __DIR__ . '/../../../logs';
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        $file = $dir . '/exam_submission.log';
        $ts = date('Y-m-d H:i:s');
        @file_put_contents($file, "[$ts] $line\n", FILE_APPEND);
    } catch (Throwable $__) { /* ignore */ }
}

// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/shared/lib/Notification.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = method_exists($e, 'getCode') && $e->getCode() ? (int)$e->getCode() : 401;
    $emit(['success' => false, 'message' => $e->getMessage()], $code);
}

$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
if (!is_array($body)) {
    $emit(['success' => false, 'message' => 'Invalid JSON body'], 400);
}

$sessionId = isset($body['sessionId']) ? (string)$body['sessionId'] : '';
$examId    = isset($body['examId']) ? (string)$body['examId'] : '';
$answers   = isset($body['answers']) && is_array($body['answers']) ? $body['answers'] : [];
// Temporary scoring approach: accept optional scorePercent from client until server-side scoring is wired
$scorePercent = isset($body['scorePercent']) ? (int)$body['scorePercent'] : null;
if ($scorePercent !== null) { $scorePercent = max(0, min(100, $scorePercent)); }
if ($sessionId === '' || $examId === '') {
    $emit(['success' => false, 'message' => 'Missing sessionId or examId'], 400);
}

try {
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($userId <= 0) { $emit(['success' => false, 'message' => 'Unauthorized'], 401); }

    // Open DB connection
    try {
        $db = (new Database())->getConnection();
    } catch (Throwable $e) {
        exam_submit_log("conn_fail uid={$userId} exam={$examId} sid={$sessionId} ip=" . ($_SERVER['REMOTE_ADDR'] ?? '-') . " msg=" . $e->getMessage());
        throw $e;
    }
    // Ensure table exists
    $db->exec("CREATE TABLE IF NOT EXISTS exam_session_states (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        exam_id VARCHAR(64) NOT NULL,
        session_id VARCHAR(128) NOT NULL,
        answers_json LONGTEXT NULL,
        current_index INT NULL,
        ends_at DATETIME NULL,
        status VARCHAR(32) NULL,
        submitted_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_user_exam (user_id, exam_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Patch legacy schemas: add missing columns if table pre-existed without them
    $cols = [
        'answers_json' => "ADD COLUMN answers_json LONGTEXT NULL AFTER session_id",
        'current_index' => "ADD COLUMN current_index INT NULL AFTER answers_json",
        'ends_at' => "ADD COLUMN ends_at DATETIME NULL AFTER current_index",
        'status' => "ADD COLUMN status VARCHAR(32) NULL AFTER ends_at",
        'submitted_at' => "ADD COLUMN submitted_at DATETIME NULL AFTER status",
        'score_percent' => "ADD COLUMN score_percent INT NULL AFTER submitted_at",
        'created_at' => "ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER submitted_at",
        'updated_at' => "ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at"
    ];
    foreach ($cols as $col => $alter) {
        try {
            $st = $db->prepare('SHOW COLUMNS FROM exam_session_states LIKE ?');
            $st->execute([$col]);
            if ($st->rowCount() === 0) {
                $db->exec("ALTER TABLE exam_session_states $alter");
            }
        } catch (Throwable $__) {
            // ignore; best-effort
        }
    }

    $answersJson = json_encode($answers, JSON_UNESCAPED_UNICODE);

    // Upsert then mark submitted
    try {
        $sql = "INSERT INTO exam_session_states (user_id, exam_id, session_id, answers_json, current_index, created_at, updated_at)
                VALUES (:uid, :eid, :sid, :ans, NULL, NOW(), NOW())
                ON DUPLICATE KEY UPDATE session_id=VALUES(session_id), answers_json=VALUES(answers_json), updated_at=NOW()";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':uid' => $userId,
            ':eid' => $examId,
            ':sid' => $sessionId,
            ':ans' => $answersJson,
        ]);
    } catch (Throwable $e) {
        $msg = 'Upsert failed: ' . $e->getMessage();
        exam_submit_log("upsert_fail uid={$userId} exam={$examId} sid={$sessionId} msg=" . $e->getMessage());
        throw new Exception($msg, 500);
    }

    // Compute server-side scoring and update per-question points_earned
    try {
        $hasQuestions = (bool)$db->query("SHOW TABLES LIKE 'exam_questions'")->fetchColumn();
        $hasAnswers   = (bool)$db->query("SHOW TABLES LIKE 'exam_question_answers'")->fetchColumn();
        $hasResp      = (bool)$db->query("SHOW TABLES LIKE 'exam_student_responses'")->fetchColumn();
        
        if ($hasQuestions && $hasAnswers && $hasResp) {
            // Normalize answers payload
            $normalized = [];
            if (is_array($answers)) {
                foreach ($answers as $k => $v) {
                    $qid = null; $aid = null; $txt = null; $time = 0;
                    if (is_array($v)) {
                        $qid = isset($v['questionId']) ? (int)$v['questionId'] : (is_numeric($k) ? (int)$k : null);
                        if (isset($v['answerId'])) { $aid = is_null($v['answerId']) ? null : (int)$v['answerId']; }
                        elseif (isset($v['selectedAnswerId'])) { $aid = is_null($v['selectedAnswerId']) ? null : (int)$v['selectedAnswerId']; }
                        elseif (isset($v['value']) && is_numeric($v['value'])) { $aid = (int)$v['value']; }
                        if (isset($v['responseText']) && is_string($v['responseText'])) { $txt = $v['responseText']; }
                        if (isset($v['timeSpentSeconds']) && is_numeric($v['timeSpentSeconds'])) { $time = (int)$v['timeSpentSeconds']; }
                        // Preserve letters if provided (e.g., answer: ['B'])
                        $letters = (isset($v['answer']) && is_array($v['answer']) && !empty($v['answer'])) ? $v['answer'] : null;
                    } else {
                        $qid = is_numeric($k) ? (int)$k : null;
                        if (is_int($v) || (is_string($v) && ctype_digit($v))) { $aid = (int)$v; }
                        elseif (is_string($v)) { $txt = $v; }
                        $letters = null;
                    }
                    if ($qid !== null) { $normalized[$qid] = ['aid' => $aid, 'txt' => $txt, 'letters' => $letters, 'time' => $time]; }
                }
            }

            // 1. Resolve Assignments to Original IDs and Source
            $assignMap = []; // qid (assignment_id) -> {orig_id, source, points}
            $inQ = implode(',', array_map('intval', array_keys($normalized)));
            
            if ($inQ) {
                // Check assignments
                $sql = "SELECT eqa.id, 
                            COALESCE(eqa.bank_question_id, eqa.custom_question_id) as original_id,
                            CASE WHEN eqa.bank_question_id IS NOT NULL THEN 'bank' ELSE 'custom' END as source,
                            COALESCE(q.points, cq.points, 1) as points
                        FROM exam_question_assignments eqa
                        LEFT JOIN exam_questions q ON eqa.bank_question_id = q.id
                        LEFT JOIN exam_custom_questions cq ON eqa.custom_question_id = cq.id
                        WHERE eqa.id IN ($inQ)";
                try {
                    $stmt = $db->query($sql);
                    if ($stmt) {
                        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $assignMap[(int)$r['id']] = $r;
                        }
                    }
                } catch (Throwable $ignore) {}
            }
            
            // 2. Fallback for legacy (if not in assignMap, assume it's a Bank Question ID)
            $legacyIds = [];
            foreach (array_keys($normalized) as $qid) {
                if (!isset($assignMap[$qid])) $legacyIds[] = $qid;
            }
            if (!empty($legacyIds)) {
                 $inLeg = implode(',', array_map('intval', $legacyIds));
                 $sql = "SELECT id, id as original_id, 'bank' as source, COALESCE(points, 1) as points FROM exam_questions WHERE id IN ($inLeg)";
                 try {
                     $stmt = $db->query($sql);
                     if ($stmt) {
                         while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                             $assignMap[(int)$r['id']] = $r;
                         }
                     }
                 } catch (Throwable $ignore) {}
            }

            // Map letters to answer_id using deterministic per-session order if needed
            if (!empty($normalized)) {
                $needMapQids = [];
                foreach ($normalized as $qid => $av) {
                    if (empty($av['aid']) && is_array($av['letters']) && !empty($av['letters'])) { $needMapQids[] = (int)$qid; }
                }
                $needMapQids = array_values(array_unique($needMapQids));
                
                if (!empty($needMapQids)) {
                    // Group by source/original_id
                    $bankOriginals = [];
                    $customOriginals = [];
                    $qidToOriginal = [];

                    foreach ($needMapQids as $nqid) {
                        $info = $assignMap[$nqid] ?? null;
                        if ($info) {
                            $orig = $info['original_id'];
                            $src = $info['source'];
                            $qidToOriginal[$nqid] = ['orig' => $orig, 'src' => $src];
                            if ($src === 'bank') $bankOriginals[] = $orig;
                            else $customOriginals[] = $orig;
                        }
                    }

                    $byQ = []; // keyed by QID (Assignment ID)
                    
                    // Fetch Bank Answers
                    if (!empty($bankOriginals)) {
                        $inB = implode(',', array_map('intval', array_unique($bankOriginals)));
                        $stmtMap = $db->query("SELECT question_id, id AS answer_id FROM exam_question_answers WHERE question_id IN ($inB) ORDER BY id ASC");
                        $bankAnswers = [];
                        while ($row = $stmtMap->fetch(PDO::FETCH_ASSOC)) {
                            $bankAnswers[$row['question_id']][] = $row;
                        }
                        // Map back to Assignment ID
                        foreach ($qidToOriginal as $nqid => $meta) {
                            if ($meta['src'] === 'bank' && isset($bankAnswers[$meta['orig']])) {
                                $byQ[$nqid] = $bankAnswers[$meta['orig']];
                            }
                        }
                    }

                    // Fetch Custom Answers
                    if (!empty($customOriginals)) {
                        $inC = implode(',', array_map('intval', array_unique($customOriginals)));
                        // Note: Custom table uses option_text, and id
                        $stmtMap = $db->query("SELECT custom_question_id AS question_id, id AS answer_id FROM exam_custom_question_options WHERE custom_question_id IN ($inC) ORDER BY id ASC");
                        $customAnswers = [];
                        while ($row = $stmtMap->fetch(PDO::FETCH_ASSOC)) {
                            $customAnswers[$row['question_id']][] = $row;
                        }
                        // Map back to Assignment ID
                        foreach ($qidToOriginal as $nqid => $meta) {
                            if ($meta['src'] === 'custom' && isset($customAnswers[$meta['orig']])) {
                                $byQ[$nqid] = $customAnswers[$meta['orig']];
                            }
                        }
                    }

                    $alphabet = range('A','Z');
                    $sidForHash = (string)$sessionId;
                    $letterMap = [];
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
                    foreach ($normalized as $qid => &$av) {
                        if (empty($av['aid']) && is_array($av['letters']) && !empty($av['letters'])) {
                            $letter = (string)$av['letters'][0];
                            if (isset($letterMap[$qid][$letter])) { $av['aid'] = (int)$letterMap[$qid][$letter]; }
                        }
                    }
                    unset($av);
                }
            }

            $totalPoints = 0.0; $earnedPoints = 0.0;
            if (!empty($normalized)) {
                $chkBank = $db->prepare("SELECT is_correct FROM exam_question_answers WHERE id = :aid LIMIT 1");
                // Check if custom options table exists before preparing (it should)
                $chkCustom = null;
                try {
                     $chkCustom = $db->prepare("SELECT is_correct FROM exam_custom_question_options WHERE id = :aid LIMIT 1");
                } catch (Throwable $e) {}

                $updPts = $db->prepare("UPDATE exam_student_responses SET points_earned = :p WHERE session_id = :sid AND question_id = :qid");

                // Check/Prepare exam_answers integration
                $insAns = null;
                try {
                    $hasExamAnswers = (bool)$db->query("SHOW TABLES LIKE 'exam_answers'")->fetchColumn();
                    if ($hasExamAnswers) {
                        // Ensure unique constraint for upsert
                        $hasUniq = false;
                        try {
                            $idx = $db->query("SHOW INDEX FROM exam_answers WHERE Key_name='uniq_attempt_question'")->fetch(PDO::FETCH_ASSOC);
                            $hasUniq = (bool)$idx;
                        } catch (Throwable $_) {}
                        
                        if (!$hasUniq) {
                             try { $db->exec("ALTER TABLE exam_answers ADD UNIQUE KEY uniq_attempt_question (attempt_id, question_id)"); } catch (Throwable $_) {}
                        }

                        $insAns = $db->prepare("INSERT INTO exam_answers 
                            (attempt_id, question_id, answer_text, selected_option, is_correct, points_earned, time_spent, answered_at)
                            VALUES (:aid, :qid, :txt, :opt, :corr, :pts, :time, NOW())
                            ON DUPLICATE KEY UPDATE 
                            answer_text=VALUES(answer_text), selected_option=VALUES(selected_option), 
                            is_correct=VALUES(is_correct), points_earned=VALUES(points_earned), time_spent=VALUES(time_spent)");
                    }
                } catch (Throwable $_) {}

                foreach ($normalized as $qid => $av) {
                    $info = $assignMap[$qid] ?? ['points' => 1, 'source' => 'bank']; 
                    $points = (float)$info['points'];
                    $source = $info['source'];
                    
                    $totalPoints += $points;
                    $earned = 0.0;
                    
                    if (!empty($av['aid'])) {
                        $aid = (int)$av['aid'];
                        $isCorrect = false;
                        if ($source === 'bank') {
                            $chkBank->execute([':aid' => $aid]);
                            $isCorrect = (bool)$chkBank->fetchColumn();
                        } elseif ($source === 'custom' && $chkCustom) {
                            $chkCustom->execute([':aid' => $aid]);
                            $isCorrect = (bool)$chkCustom->fetchColumn();
                        }
                        
                        if ($isCorrect) { $earned = $points; }
                    } else {
                        // For text/essay, leave 0; can be graded later
                    }
                    // Update per-question earned
                    $updPts->execute([':p' => $earned, ':sid' => $sessionId, ':qid' => $qid]);
                    $earnedPoints += $earned;

                    // INSERT INTO exam_answers (New Schema)
                    // Only if we have a valid numeric attempt_id and the insert statement is prepared
                    if ($insAns && is_numeric($sessionId)) {
                         try {
                             // Use original bank ID if available, otherwise fallback to assignment ID
                             // This ensures Question Bank stats work correctly
                             $targetQid = ($source === 'bank' && !empty($info['original_id'])) ? (int)$info['original_id'] : $qid;
                             
                             $answerText = $av['txt'] ?? null;
                             $selectedOption = $av['aid'] ?? null; // ID of the option selected
                             
                             $insAns->execute([
                                 ':aid' => (int)$sessionId, // Assuming sessionId is attempt_id
                                 ':qid' => $targetQid,
                                 ':txt' => $answerText,
                                 ':opt' => $selectedOption,
                                 ':corr' => isset($isCorrect) && $isCorrect ? 1 : 0,
                                 ':pts' => $earned,
                                 ':time' => $av['time'] ?? 0
                             ]);
                         } catch (Throwable $e) {
                             // Log error but don't fail the whole submission
                             exam_submit_log("exam_answers_insert_fail qid=$qid msg=" . $e->getMessage());
                         }
                    }
                }

                // Compute percentage (floor for stability)
                $scoreComputed = ($totalPoints > 0) ? (int)floor(($earnedPoints * 100) / $totalPoints) : 0;
                $scorePercent = $scoreComputed; // override client-provided
            }
        }
    } catch (Throwable $e) {
        exam_submit_log('scoring_error ' . $e->getMessage());
        // continue without failing submission
    }

    try {
        // Detect available columns to avoid errors on legacy schemas
        $colsStmt = $db->query("SHOW COLUMNS FROM exam_session_states");
        $fields = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $colNames = array_map(fn($r) => $r['Field'] ?? '', $fields);
        $sets = [];
        if (in_array('status', $colNames, true))       { $sets[] = "status='submitted'"; }
        if (in_array('submitted_at', $colNames, true)) { $sets[] = "submitted_at=NOW()"; }
        if (in_array('updated_at', $colNames, true))   { $sets[] = "updated_at=NOW()"; }
        if ($scorePercent !== null && in_array('score_percent', $colNames, true)) { $sets[] = "score_percent=" . (int)$scorePercent; }
        if (empty($sets)) { // last resort: try to add updated_at and use it
            try { $db->exec("ALTER TABLE exam_session_states ADD COLUMN updated_at DATETIME NULL"); } catch (Throwable $__) {}
            $sets[] = "updated_at=NOW()";
        }
        $sqlUpd = "UPDATE exam_session_states SET " . implode(', ', $sets) . " WHERE user_id=? AND exam_id=?";
        $upd = $db->prepare($sqlUpd);
        $upd->execute([$userId, $examId]);

        // INTEGRATION FIX: Update exam_attempts table to ensure reports work
        try {
            // Determine status: 'graded' if we have a score, 'submitted' otherwise
            // But since reports check IN ('graded', 'submitted'), we can default to 'graded' if score is present
            $finalStatus = ($scorePercent !== null) ? 'graded' : 'submitted';
            
            // We use the sessionId as attempt_id if it is numeric, otherwise find by exam/student
            $updAtt = null;
            if (is_numeric($sessionId)) {
                $updAtt = $db->prepare("UPDATE exam_attempts SET status = :st, score = :sc, submitted_at = NOW(), updated_at = NOW() WHERE id = :id");
                $updAtt->execute([':st' => $finalStatus, ':sc' => $scorePercent ?? 0, ':id' => $sessionId]);
            } else {
                // Fallback: update the most recent in_progress attempt
                $updAtt = $db->prepare("UPDATE exam_attempts SET status = :st, score = :sc, submitted_at = NOW(), updated_at = NOW() WHERE exam_id = :eid AND student_id = :uid AND status = 'in_progress' ORDER BY id DESC LIMIT 1");
                $updAtt->execute([':st' => $finalStatus, ':sc' => $scorePercent ?? 0, ':eid' => $examId, ':uid' => $userId]);
            }
        } catch (Throwable $e) {
            exam_submit_log("attempt_update_fail uid={$userId} exam={$examId} msg=" . $e->getMessage());
        }

        // Notify faculty of submission
        // Redundant notification removed as per user request (consolidated into the detailed notification below)
        /*
        try {
            Notification::notifyExamSubmission($examId, $userId);
        } catch (Throwable $e) {
            exam_submit_log("notify_fail uid={$userId} exam={$examId} msg=" . $e->getMessage());
        }
        */

        // INTEGRATION FIX: Also update exam_sessions table for live room monitoring (exam_control.php)
        // This ensures the "Submitted" count in the faculty dashboard is accurate.
        try {
            $updSess = $db->prepare("UPDATE exam_sessions SET status = 'completed', connection_status = 'inactive' WHERE exam_id = ? AND student_id = ?");
            $updSess->execute([$examId, $userId]);
        } catch (Throwable $e) {
            // Ignore if table doesn't exist or other error, as this is secondary to the main submission
        }
    } catch (Throwable $e) {
        $msg = 'Finalize failed: ' . $e->getMessage();
        exam_submit_log("finalize_fail uid={$userId} exam={$examId} sid={$sessionId} msg=" . $e->getMessage());
        throw new Exception($msg, 500);
    }

    // Adaptive difficulty cohort stats update (student-first)
    try {
        // Check if adaptive tables exist
        $hasLevels = (bool)$db->query("SHOW TABLES LIKE 'exam_adaptive_levels'")->fetchColumn();
        $hasStats  = (bool)$db->query("SHOW TABLES LIKE 'exam_adaptive_stats'")->fetchColumn();
        if ($hasLevels && $hasStats) {
            // Find flow/level for this exam
            $st = $db->prepare("SELECT l.flow_id, l.level_index, l.pass_threshold_percent FROM exam_adaptive_levels l WHERE l.exam_id = :eid LIMIT 1");
            $st->execute([':eid' => $examId]);
            $lvl = $st->fetch(PDO::FETCH_ASSOC);
            if ($lvl) {
                $flowId = (int)$lvl['flow_id'];
                $levelIndex = (int)$lvl['level_index'];
                $threshold = (int)$lvl['pass_threshold_percent'];

                // Upsert stats row
                $db->exec("INSERT INTO exam_adaptive_stats (flow_id, level_index, attempts_count, passed_count)
                           VALUES (".$flowId.", ".$levelIndex.", 0, 0)
                           ON DUPLICATE KEY UPDATE updated_at=NOW()");

                // Increment attempts and passed if applicable
                $incPassed = ($scorePercent !== null && $scorePercent >= $threshold) ? 1 : 0;
                $updStats = $db->prepare("UPDATE exam_adaptive_stats SET attempts_count = attempts_count + 1, passed_count = passed_count + :inc WHERE flow_id = :fid AND level_index = :lvl");
                $updStats->execute([':inc' => $incPassed, ':fid' => $flowId, ':lvl' => $levelIndex]);

                // Fetch current stats for anomaly detection
                $cur = $db->prepare("SELECT attempts_count, passed_count, paused FROM exam_adaptive_stats WHERE flow_id = :fid AND level_index = :lvl");
                $cur->execute([':fid' => $flowId, ':lvl' => $levelIndex]);
                $row = $cur->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $attempts = (int)$row['attempts_count'];
                    $passed   = (int)$row['passed_count'];
                    $paused   = (int)$row['paused'];
                    if ($attempts > 0) {
                        $passRate = (int)floor(($passed * 100) / max(1, $attempts));
                        // Simple suspicion heuristic: +20% above threshold with at least 20 attempts
                        if (!$paused && $attempts >= 20 && $passRate >= ($threshold + 20)) {
                            $reason = 'Abnormally high pass rate: ' . $passRate . '% vs threshold ' . $threshold . '%';
                            $pause = $db->prepare("UPDATE exam_adaptive_stats SET paused = 1, paused_reason = :r WHERE flow_id = :fid AND level_index = :lvl");
                            $pause->execute([':r' => $reason, ':fid' => $flowId, ':lvl' => $levelIndex]);
                        }
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Log but do not fail submission
        exam_submit_log('adaptive_stats_error ' . $e->getMessage());
    }

    // --- Notification Logic: Notify Faculty of Completion ---
    try {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/notifications/Notifier.php';
        
        // 1. Get Exam and Student Info
        $infoStmt = $db->prepare("SELECT e.title as exam_title, e.created_by_id, e.course_id, CONCAT(u.first_name, ' ', u.last_name) as student_name 
                                  FROM exams e 
                                  JOIN users u ON u.id = :uid 
                                  WHERE e.id = :eid");
        $infoStmt->execute([':uid' => $userId, ':eid' => $examId]);
        $info = $infoStmt->fetch(PDO::FETCH_ASSOC);

        if ($info) {
            $facultyId = null;

            // 2. Try to find faculty via active section assignment
            $facStmt = $db->prepare("SELECT sf.faculty_id
                                     FROM exams e
                                     JOIN courses c ON e.course_id = c.id
                                     JOIN sections s ON c.id = s.course_id
                                     JOIN section_students ss ON s.id = ss.section_id
                                     JOIN section_faculty sf ON s.id = sf.section_id
                                     WHERE e.id = :eid
                                       AND ss.student_id = :uid
                                       AND ss.status = 'active'
                                       AND sf.status = 'active'
                                     LIMIT 1");
            $facStmt->execute([':eid' => $examId, ':uid' => $userId]);
            $assignedFaculty = $facStmt->fetchColumn();

            // 3. Fallback to creator if no section assignment found
            $facultyId = $assignedFaculty ? $assignedFaculty : $info['created_by_id'];

            if ($facultyId) {
                $notifier = new Notifier($db);
                $title = "Exam Submitted";
                $msg = "{$info['student_name']} submitted '{$info['exam_title']}'";
                if ($scorePercent !== null) {
                    $msg .= " (Score: {$scorePercent}%)";
                }
                $link = "/NewFolder/faculty/frontend/views/students_management.php?exam_id={$examId}&student_id={$userId}";
                if (!empty($info['course_id'])) {
                    $link .= "&course_id={$info['course_id']}";
                }
                
                $notifier->notifyUsers([(int)$facultyId], $msg, 'success', $title, $link);
            }
        }
    } catch (Throwable $e) {
        exam_submit_log('notification_error ' . $e->getMessage());
    }

    // Mark session flag for demo completion to support mock/UI fallbacks when DB views are unavailable
    if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
    if ($examId === 'demo') { $_SESSION['demo_submitted'] = true; }
    $emit(['success' => true]);
} catch (Throwable $e) {
    error_log('submit_exam error: ' . $e->getMessage());
    exam_submit_log('fatal ' . $e->getMessage());
    // Surface a concise message to the client for debugging; avoid leaking stack traces
    $safeMsg = $e->getMessage() ?: 'Internal error';
    $emit(['success' => false, 'message' => $safeMsg], 500);
}

