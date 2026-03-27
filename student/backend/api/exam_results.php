<?php
// student/backend/api/exam_results.php
// Returns detailed results for a completed exam for the current student

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$emit = function(array $payload, int $status = 200) {
    http_response_code($status);
    echo json_encode($payload);
    exit;
};

try {
    require_once __DIR__ . '/../../../auth/auth_middleware.php';
    require_once __DIR__ . '/../../../config/database.php';
    AuthMiddleware::requireRole('student');

    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($userId <= 0) { $emit(['success'=>false,'message'=>'Unauthorized'], 401); }

    $examId = isset($_GET['exam_id']) ? trim((string)$_GET['exam_id']) : '';
    if ($examId === '') { $emit(['success'=>false,'message'=>'Missing exam_id'], 400); }

    $db = (new Database())->getConnection();

    // Check available tables
    $hasQuestions = (bool)$db->query("SHOW TABLES LIKE 'exam_questions'")->fetchColumn();
    $hasAnswers   = (bool)$db->query("SHOW TABLES LIKE 'exam_question_answers'")->fetchColumn();
    $hasResp      = (bool)$db->query("SHOW TABLES LIKE 'exam_student_responses'")->fetchColumn();

    // Load exam window to control answer reveal timing
    $examWindow = ['available_until' => null, 'results_available_at' => null];
    try {
        $es = $db->prepare("SELECT end_time AS available_until, results_available_at FROM exams WHERE id = :eid LIMIT 1");
        $es->execute([':eid' => $examId]);
        $er = $es->fetch(PDO::FETCH_ASSOC);
        if ($er) {
            if (isset($er['available_until'])) {
                $examWindow['available_until'] = $er['available_until'];
            }
            if (isset($er['results_available_at'])) {
                $examWindow['results_available_at'] = $er['results_available_at'];
            }
        }
    } catch (Throwable $__) { /* ignore */ }

    // Load session state (for answers_json fallback)
    $sess = null; $answersJson = null;
    try {
        $st = $db->prepare("SELECT session_id, answers_json, submitted_at, score_percent FROM exam_session_states WHERE user_id=? AND exam_id=? LIMIT 1");
        $st->execute([$userId, $examId]);
        $sess = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($sess) $answersJson = $sess['answers_json'] ?? null;
    } catch (Throwable $__) {}

    if (!$hasQuestions || !$hasAnswers) {
        $emit(['success'=>false,'message'=>'Results unavailable (questions table missing)'], 404);
    }

    // Fetch questions from assignments (supporting both bank and custom questions)
     $sql = "
         SELECT 
             eqa.id AS question_id,
             CASE 
                 WHEN eqa.bank_question_id IS NOT NULL THEN q.id 
                 ELSE cq.id 
             END AS original_id,
             CASE 
                 WHEN eqa.bank_question_id IS NOT NULL THEN q.question_text 
                 ELSE cq.question_text 
             END AS question_text,
             CASE 
                 WHEN eqa.bank_question_id IS NOT NULL THEN q.question_type 
                 ELSE cq.question_type 
             END AS question_type,
             CASE 
                 WHEN eqa.bank_question_id IS NOT NULL THEN COALESCE(q.points, 1) 
                 ELSE COALESCE(cq.points, 1) 
             END AS points,
             CASE 
                 WHEN eqa.bank_question_id IS NOT NULL THEN 'bank' 
                 ELSE 'custom' 
             END AS source
         FROM exam_question_assignments eqa
         LEFT JOIN exam_questions q ON eqa.bank_question_id = q.id
         LEFT JOIN exam_custom_questions cq ON eqa.custom_question_id = cq.id
         WHERE eqa.exam_id = :eid
         ORDER BY eqa.order_index ASC
     ";
     $qStmt = $db->prepare($sql);
     $qStmt->execute([':eid' => $examId]);
     $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
 
     // If no questions found via assignments, fallback to legacy check (direct exam_id link)
     if (empty($questions)) {
         $legacyStmt = $db->prepare("SELECT q.id AS question_id, q.id AS original_id, q.question_text, q.question_type, COALESCE(q.points,1) AS points, 'bank' as source
                                FROM exam_questions q WHERE q.exam_id = :eid ORDER BY q.id ASC");
         $legacyStmt->execute([':eid' => $examId]);
         $questions = $legacyStmt->fetchAll(PDO::FETCH_ASSOC);
     }
      
     // If no questions found, check if exam exists and create empty questions from answers_json
    if (!$questions && $answersJson) {
        // Try to reconstruct questions from the answers_json structure
        $decoded = json_decode($answersJson, true);
        if (is_array($decoded)) {
            $questionIds = array_keys($decoded);
            foreach ($questionIds as $qid) {
                if (is_numeric($qid)) {
                    $questions[] = [
                        'question_id' => (int)$qid,
                        'question_text' => '[Question text not available]',
                        'question_type' => 'multiple_choice',
                        'points' => 1,
                        'source' => 'bank' // Assumption for fallback
                    ];
                }
            }
        }
    }
    
    // If still no questions, allow empty results but warn
    if (!$questions) {
        // Don't return 404, just return empty results with a warning
        $questions = [];
    }

    // Map answers per question (include synthetic option keys A, B, C ... for mapping)
    $ansByQ = [];
    if (!empty($questions)) {
        $bankIds = [];
        $customIds = [];
        foreach ($questions as $q) {
            if (($q['source'] ?? 'bank') === 'bank') $bankIds[] = $q['question_id'];
            else $customIds[] = $q['question_id'];
        }

        // Fetch bank answers
        if (!empty($bankIds)) {
            $inBank = implode(',', array_map('intval', array_unique($bankIds)));
            if ($inBank) {
                $stmt = $db->query("SELECT question_id, id AS answer_id, answer_text AS opt_text, is_correct FROM exam_question_answers WHERE question_id IN ($inBank) ORDER BY id ASC");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $ansByQ['bank_' . $row['question_id']][] = $row;
                }
            }
        }

        // Fetch custom answers
        if (!empty($customIds)) {
            $inCustom = implode(',', array_map('intval', array_unique($customIds)));
            if ($inCustom) {
                $stmt = $db->query("SELECT custom_question_id AS question_id, id AS answer_id, option_text AS opt_text, is_correct FROM exam_custom_question_options WHERE custom_question_id IN ($inCustom) ORDER BY id ASC");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $ansByQ['custom_' . $row['question_id']][] = $row;
                }
            }
        }
    }

    // Map answers to questions
    foreach ($questions as &$q) {
        $qid = $q['question_id'];
        $source = $q['source'] ?? 'bank';
        $key = $source . '_' . $qid;
        
        $rows = $ansByQ[$key] ?? [];
        
        // Deterministic sort (optional, but good for consistency)
        $sidForHash = is_array($sess) && !empty($sess['session_id']) ? (string)$sess['session_id'] : 'nosid';
        usort($rows, function($a, $b) use ($sidForHash) {
             $ha = substr(sha1($sidForHash . '|' . $a['answer_id']), 0, 8);
             $hb = substr(sha1($sidForHash . '|' . $b['answer_id']), 0, 8);
             if ($ha === $hb) return 0; return ($ha < $hb) ? -1 : 1;
        });

        $q['options'] = [];
        $alphabet = range('A','Z');
        $i = 0;
        foreach ($rows as $r) {
             $optKey = $alphabet[$i] ?? (string)($i+1); 
             $i++;
             $q['options'][] = [
                 'answer_id'   => (int)$r['answer_id'],
                 'opt_key'     => $optKey,
                 'opt_text'    => (string)($r['opt_text'] ?? ''),
                 'is_correct'  => (int)($r['is_correct'] ?? 0)
             ];
        }
    }
    unset($q); // break reference

    // Fetch student's responses

    $respByQ = [];
    if ($hasResp && $sess && !empty($sess['session_id'])) {
        $rStmt = $db->prepare("SELECT question_id, answer_id, response_text FROM exam_student_responses WHERE session_id = :sid");
        $rStmt->execute([':sid' => $sess['session_id']]);
        while ($row = $rStmt->fetch(PDO::FETCH_ASSOC)) {
            $respByQ[(int)$row['question_id']] = [
                'aid' => isset($row['answer_id']) ? (int)$row['answer_id'] : null,
                'txt' => $row['response_text'] ?? null
            ];
        }
        // If no DB rows were found (e.g., dual-write skipped), fallback to answers_json
        if (empty($respByQ) && $answersJson) {
            $decoded = json_decode($answersJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $key => $val) {
                    $qid = is_numeric($key) ? (int)$key : (isset($val['questionId']) ? (int)$val['questionId'] : null);
                    if ($qid === null) continue;
                    $aid = null; $txt = null;
                    if (isset($val['answerId'])) $aid = is_null($val['answerId']) ? null : (int)$val['answerId'];
                    elseif (isset($val['selectedAnswerId'])) $aid = is_null($val['selectedAnswerId']) ? null : (int)$val['selectedAnswerId'];
                    elseif (isset($val['value']) && is_numeric($val['value'])) $aid = (int)$val['value'];
                    elseif (isset($val['answer']) && is_array($val['answer']) && !empty($val['answer'])) {
                        // Map letter key (e.g., 'A') to answer_id using ansByQ
                        $letter = (string)$val['answer'][0];
                        foreach (($ansByQ[$qid] ?? []) as $o) {
                            if (isset($o['opt_key']) && (string)$o['opt_key'] === $letter) { $aid = (int)$o['answer_id']; break; }
                        }
                    }
                    if (isset($val['responseText'])) $txt = (string)$val['responseText'];
                    $respByQ[$qid] = ['aid'=>$aid, 'txt'=>$txt];
                }
            }
        }
    } elseif ($answersJson) {
        // Fallback: parse JSON answers
        $decoded = json_decode($answersJson, true);
        if (is_array($decoded)) {
            foreach ($decoded as $key => $val) {
                $qid = is_numeric($key) ? (int)$key : (isset($val['questionId']) ? (int)$val['questionId'] : null);
                if ($qid === null) continue;
                $aid = null; $txt = null;
                if (isset($val['answerId'])) $aid = is_null($val['answerId']) ? null : (int)$val['answerId'];
                elseif (isset($val['selectedAnswerId'])) $aid = is_null($val['selectedAnswerId']) ? null : (int)$val['selectedAnswerId'];
                elseif (isset($val['value']) && is_numeric($val['value'])) $aid = (int)$val['value'];
                elseif (isset($val['answer']) && is_array($val['answer']) && !empty($val['answer'])) {
                    $letter = (string)$val['answer'][0];
                    foreach (($ansByQ[$qid] ?? []) as $o) {
                        if (isset($o['opt_key']) && (string)$o['opt_key'] === $letter) { $aid = (int)$o['answer_id']; break; }
                    }
                }
                if (isset($val['responseText'])) $txt = (string)$val['responseText'];
                $respByQ[$qid] = ['aid'=>$aid, 'txt'=>$txt];
            }
        }
    }

    // Determine if correct answers may be shown
    $now = new DateTimeImmutable('now');
    $canViewCorrect = false;
    
    // Priority: results_available_at > available_until
    if (!empty($examWindow['results_available_at'])) {
        try {
            $raa = new DateTimeImmutable($examWindow['results_available_at']);
            $canViewCorrect = $now >= $raa;
        } catch (Throwable $__) {
            $canViewCorrect = false;
        }
    } elseif (!empty($examWindow['available_until'])) {
        try {
            $au = new DateTimeImmutable($examWindow['available_until']);
            $canViewCorrect = $now >= $au;
        } catch (Throwable $__) {
            $canViewCorrect = false;
        }
    }

    // Build per-question result and totals
    $total = 0; $correct = 0; $wrong = 0; $unanswered = 0; $details = [];
    foreach ($questions as $q) {
        $qid = (int)$q['question_id'];
        $total++;
        $opts = $ansByQ[$qid] ?? [];
        $student = $respByQ[$qid] ?? ['aid'=>null,'txt'=>null];
        $correctAns = array_values(array_filter($opts, fn($o) => (int)($o['is_correct'] ?? 0) === 1));
        $correctAids = array_map(fn($o) => (int)$o['answer_id'], $correctAns);

        // Treat essay/open-ended as text-type as well
        $qt = strtolower((string)($q['question_type'] ?? ''));
        $isText = in_array($qt, ['text','essay','open_ended'], true);
        $isUnanswered = $isText ? !(isset($student['txt']) && strlen(trim((string)$student['txt']))>0) : (empty($student['aid']));
        $isCorrect = false;
        if (!$isUnanswered && !$isText) {
            $isCorrect = in_array((int)$student['aid'], $correctAids, true);
        }
        if ($isUnanswered) $unanswered++; else if ($isCorrect) $correct++; else $wrong++;

        $details[] = [
            'question_id' => $qid,
            'question_text' => $q['question_text'],
            'type' => $q['question_type'],
            'options' => $opts,
            'student_answer_id' => $student['aid'],
            'student_answer_text' => $student['txt'],
            'correct_answers' => $canViewCorrect ? array_map(fn($o)=>[
                'answer_id'=>(int)$o['answer_id'],
                'option_key'=>$o['opt_key'],
                'option_text'=>$o['opt_text']
            ], $correctAns) : [],
            'is_correct' => $isCorrect,
            'is_unanswered' => $isUnanswered,
            'answers_redacted' => !$canViewCorrect
        ];
    }

    $percent = $total > 0 ? (int)floor(($correct * 100) / $total) : 0;
    // Prefer computed percent if stored session score is missing or erroneously zero
    $stored = isset($sess['score_percent']) ? (int)$sess['score_percent'] : null;
    $scoreOut = ($stored === null || ($stored === 0 && $percent > 0)) ? $percent : $stored;

    $emit([
        'success' => true,
        'exam_id' => $examId,
        'submitted_at' => $sess['submitted_at'] ?? null,
        'score_percent' => $scoreOut,
        'totals' => [ 'total'=>$total, 'correct'=>$correct, 'wrong'=>$wrong, 'unanswered'=>$unanswered ],
        'details' => $details,
        'can_view_correct' => $canViewCorrect,
        'available_until' => $examWindow['available_until'] ?? null,
        ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
