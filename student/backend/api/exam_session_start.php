<?php
/**
 * Start Exam Session API
 * Endpoint: /NewFolder/student/backend/api/exam_session_start.php?id=EXAM_ID
 * Method: GET
 * Auth: student
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

@ini_set('display_errors', '0');
@ini_set('html_errors', '0');

$emit = function(array $payload, int $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = method_exists($e, 'getCode') && $e->getCode() ? (int)$e->getCode() : 401;
    $emit(['success' => false, 'message' => $e->getMessage()], $code);
}

$examId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
if ($examId === '') { $emit(['success' => false, 'message' => 'Missing exam id'], 400); }

// Phase 2: Persist/restore session state while questions remain mock
try {
    $db = (new Database())->getConnection();
    // Ensure table for session state exists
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

    $nowTs = time();
    $durationMin = 30; // default/demo duration
    $examTitle = null;
    $examCourse = null;
    try {
        $colsStmt = $db->query("SHOW COLUMNS FROM exams");
        $colsRaw = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : [];
        $cols = array_map('strtolower', $colsRaw);
        $colDur = in_array('duration_minutes', $cols, true) ? 'duration_minutes' : (in_array('duration', $cols, true) ? 'duration' : null);
        $idCol = in_array('id', $cols, true) ? 'id' : (in_array('exam_id', $cols, true) ? 'exam_id' : null);
        $colTitle = null;
        foreach (['title','name','exam_title'] as $candidate) {
            if (in_array($candidate, $cols, true)) { $colTitle = $candidate; break; }
        }
        $colCourse = null;
        foreach (['course','course_name','course_code','subject','department'] as $candidate) {
            if (in_array($candidate, $cols, true)) { $colCourse = $candidate; break; }
        }
        $colCreatedBy = in_array('created_by_id', $cols, true) ? 'created_by_id' : (in_array('faculty_id', $cols, true) ? 'faculty_id' : null);
        $colCourseId = in_array('course_id', $cols, true) ? 'course_id' : null;
        $colMode = in_array('mode', $cols, true) ? 'mode' : null;
        $colRoomStatus = in_array('room_status', $cols, true) ? 'room_status' : null;
        $colRequireWebcam = in_array('require_webcam', $cols, true) ? 'require_webcam' : null;
        $colMaxViolations = in_array('max_violations', $cols, true) ? 'max_violations' : null;
        $colAutoSubmit = in_array('auto_submit_on_exit', $cols, true) ? 'auto_submit_on_exit' : null;
        $colQuestionTimer = in_array('question_timer', $cols, true) ? 'question_timer' : null;

        if ($idCol) {
            $selectParts = [];
            $selectParts[] = $colDur ? "e.`{$colDur}` AS duration_minutes" : "NULL AS duration_minutes";
            $selectParts[] = $colTitle ? "e.`{$colTitle}` AS exam_title" : "NULL AS exam_title";
            $selectParts[] = $colCourse ? "e.`{$colCourse}` AS exam_course" : "NULL AS exam_course";
            $selectParts[] = $colCreatedBy ? "e.`{$colCreatedBy}` AS created_by_id" : "NULL AS created_by_id";
            $selectParts[] = $colCourseId ? "e.`{$colCourseId}` AS course_id" : "NULL AS course_id";
            $selectParts[] = $colMode ? "e.`{$colMode}` AS mode" : "NULL AS mode";
            $selectParts[] = $colRoomStatus ? "e.`{$colRoomStatus}` AS room_status" : "NULL AS room_status";
            $selectParts[] = $colRequireWebcam ? "e.`{$colRequireWebcam}` AS require_webcam" : "0 AS require_webcam";
            $selectParts[] = $colMaxViolations ? "e.`{$colMaxViolations}` AS max_violations" : "3 AS max_violations";
            $selectParts[] = $colAutoSubmit ? "e.`{$colAutoSubmit}` AS auto_submit_on_exit" : "0 AS auto_submit_on_exit";
            $selectParts[] = $colQuestionTimer ? "e.`{$colQuestionTimer}` AS question_timer" : "0 AS question_timer";

            $sql = "SELECT " . implode(', ', $selectParts) . " FROM exams e WHERE e.`{$idCol}` = :id LIMIT 1";
            $stmtExam = $db->prepare($sql);
            $stmtExam->execute([':id' => $examId]);
            $rowExam = $stmtExam->fetch(PDO::FETCH_ASSOC);
            if ($rowExam) {
                if (isset($rowExam['duration_minutes']) && is_numeric($rowExam['duration_minutes'])) {
                    $durationMin = (int)$rowExam['duration_minutes'];
                }
                $examTitle = isset($rowExam['exam_title']) ? trim((string)$rowExam['exam_title']) : null;
                $examCourse = isset($rowExam['exam_course']) ? trim((string)$rowExam['exam_course']) : null;
                $createdById = isset($rowExam['created_by_id']) ? (int)$rowExam['created_by_id'] : null;
                $courseId = isset($rowExam['course_id']) ? (int)$rowExam['course_id'] : null;
                $mode = isset($rowExam['mode']) ? $rowExam['mode'] : 'async';
        $roomStatus = isset($rowExam['room_status']) ? $rowExam['room_status'] : 'closed';
        $startWindow = isset($rowExam['start_time']) ? strtotime($rowExam['start_time']) : null;
        $endWindow = isset($rowExam['end_time']) ? strtotime($rowExam['end_time']) : null;
        $requireWebcam = !empty($rowExam['require_webcam']);
        $maxViolations = isset($rowExam['max_violations']) ? (int)$rowExam['max_violations'] : 3;
        $autoSubmit = !empty($rowExam['auto_submit_on_exit']);
        $questionTimer = isset($rowExam['question_timer']) ? (int)$rowExam['question_timer'] : 0;
    }
}
} catch (Throwable $__) {
    // keep defaults
}

// Sync Mode Check: If waiting in lobby, record presence and return early
if (isset($mode) && $mode === 'sync_room') {
    // Check if the exam is closed or ended (strict sync logic)
    $isLive = isset($roomStatus) && $roomStatus === 'in_progress';
    $isWaiting = isset($roomStatus) && ($roomStatus === 'lobby_open' || $roomStatus === 'closed' || $roomStatus === 'paused');
    
    // If exam ended, block access unless it's a review (not handled here)
    if (isset($roomStatus) && $roomStatus === 'ended') {
        $emit(['success' => false, 'message' => 'This live exam session has ended.'], 403);
    }

    if (!$isLive) {
        // Record presence in lobby
        if (isset($userId) && $userId > 0) {
            try {
                // Check for existing attempt
                $stmt = $db->prepare("SELECT id, status FROM exam_attempts WHERE exam_id = ? AND student_id = ? ORDER BY id DESC LIMIT 1");
                $stmt->execute([$examId, $userId]);
                $attempt = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$attempt) {
                    // Create waiting attempt
                    $ins = $db->prepare("INSERT INTO exam_attempts (exam_id, student_id, attempt_number, status, created_at, updated_at) VALUES (?, ?, 1, 'waiting', NOW(), NOW())");
                    $ins->execute([$examId, $userId]);
                } elseif ($attempt['status'] === 'waiting') {
                    // Update timestamp (heartbeat)
                    $upd = $db->prepare("UPDATE exam_attempts SET updated_at = NOW() WHERE id = ?");
                    $upd->execute([$attempt['id']]);
                }
            } catch (Throwable $e) {
                // Ignore errors here to ensure the waiting message is still delivered
            }
        }

        $emit([
            'success' => true,
            'exam' => [
                'id' => $examId,
                'title' => $examTitle ?: 'Examination',
                'course' => $examCourse ?: '',
                'duration_minutes' => $durationMin,
                'mode' => $mode,
                'room_status' => $roomStatus,
                'question_timer' => $questionTimer ?? 0
            ],
            'questions' => [],
            'message' => 'Waiting for instructor to start the exam.'
        ]);
    }
}
// ASYNC MODE LOGIC (Standard):
// If mode is 'async', we ignore room_status and rely on start_time/end_time logic which is usually handled by the UI or general availability checks.
// However, let's strictly enforce the window here if provided.
if (isset($mode) && $mode === 'async') {
   // Optional: Add window check logic here if not already present in frontend/middleware
   // For now, we assume async exams are open if they appear in the list, or we can add a check:
   if ($startWindow && $nowTs < $startWindow) {
       $emit(['success' => false, 'message' => 'This exam is not yet available.'], 403);
   }
   if ($endWindow && $nowTs > $endWindow) {
       $emit(['success' => false, 'message' => 'This exam has expired.'], 403);
   }
}
    $nowStr = date('Y-m-d H:i:s', $nowTs);

    // Load existing state if any
    $stmt = $db->prepare("SELECT * FROM exam_session_states WHERE user_id=? AND exam_id=? LIMIT 1");
    $stmt->execute([$userId, $examId]);
    $row = $stmt->fetch();

    // INTEGRATION FIX: Ensure an exam_attempts record exists for reporting/violations
    $attemptId = null;
    if ($examId !== 'demo' && is_numeric($examId)) {
        // Check for existing in_progress attempt
        $attStmt = $db->prepare("SELECT id FROM exam_attempts WHERE student_id = ? AND exam_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1");
        $attStmt->execute([$userId, $examId]);
        $attemptId = $attStmt->fetchColumn();

        if (!$attemptId) {
            // Create new attempt
            $insAtt = $db->prepare("INSERT INTO exam_attempts (exam_id, student_id, attempt_number, started_at, status, ip_address, user_agent, created_at) VALUES (?, ?, 1, NOW(), 'in_progress', ?, ?, NOW())");
            $insAtt->execute([$examId, $userId, $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null]);
            $attemptId = $db->lastInsertId();

            // --- Notification: Student Started Exam ---
            if (isset($createdById) && $createdById > 0) {
                try {
                    require_once __DIR__ . '/../../../notifications/Notifier.php';
                    $notifier = new Notifier($db);
                    
                    // Get student name
                    $stuStmt = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM users WHERE id = ?");
                    $stuStmt->execute([$userId]);
                    $studentName = $stuStmt->fetchColumn() ?: "Student #$userId";
                    
                    $msg = "$studentName has started the exam '{$examTitle}'.";
                    $link = "/NewFolder/faculty/frontend/views/students_management.php?exam_id=$examId&student_id=$userId";
                    if (isset($courseId) && $courseId) {
                        $link .= "&course_id=$courseId";
                    }
                    $notifier->notifyUsers([$createdById], $msg, 'info', 'Exam Started', $link);
                } catch (Throwable $e) {
                    // Ignore notification errors
                }
            }
        }
    }

    // Use attempt ID as session ID if available, otherwise fallback to legacy string
    $sessionId = $attemptId ? (string)$attemptId : ($row['session_id'] ?? ('sess_' . substr(hash('sha256', $examId . '|' . session_id() . '|' . microtime(true)), 0, 16)));
    
    $endsAtStr = $row && !empty($row['ends_at']) ? $row['ends_at'] : date('Y-m-d H:i:s', $nowTs + ($durationMin * 60));
    // If stored ends_at is invalid or already past, reset to a fresh window so timer does not instantly expire (demo behavior)
    $endsAtTs = strtotime($endsAtStr);
    if ($endsAtTs === false || $endsAtTs < $nowTs) {
        $endsAtStr = date('Y-m-d H:i:s', $nowTs + ($durationMin * 60));
    }
    $answersJson = $row['answers_json'] ?? null;
    $currentIndex = isset($row['current_index']) ? (int)$row['current_index'] : null;

    if ($row) {
        // Ensure session_id present and ends_at initialized
        // Always set ends_at to the validated/refreshed value above
        $upd = $db->prepare("UPDATE exam_session_states SET session_id=?, ends_at=?, updated_at=? WHERE id=?");
        $upd->execute([$sessionId, $endsAtStr, $nowStr, $row['id']]);
    } else {
        // Insert a fresh row with ends_at initialized
        $ins = $db->prepare("INSERT INTO exam_session_states (user_id, exam_id, session_id, answers_json, current_index, ends_at, created_at, updated_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$userId, $examId, $sessionId, $answersJson, $currentIndex, $endsAtStr, $nowStr, $nowStr]);
    }
} catch (Throwable $e) {
    // If DB fails, proceed with ephemeral state (no persistence)
    $sessionId = 'sess_' . substr(hash('sha256', $examId . '|' . session_id() . '|' . microtime(true)), 0, 16);
    $nowTs = time();
    $durationMin = 30;
    $endsAtStr = date('Y-m-d H:i:s', $nowTs + ($durationMin * 60));
    $answersJson = null;
    $currentIndex = null;
}

    // Build questions
    $questions = [];
    if ($examId === 'demo') {
        $questions = getDemoQuestions();
    } else {
        try {
            // DEBUG LOGGING
            $logMsg = date('Y-m-d H:i:s') . " - Loading questions for ExamID: $examId, SessionID: $sessionId\n";
            file_put_contents(__DIR__ . '/../../../logs/exam_debug.log', $logMsg, FILE_APPEND);

            $questions = loadAssignedQuestions($db, (int)$examId, $sessionId);

            $logMsg = date('Y-m-d H:i:s') . " - Loaded " . count($questions) . " questions.\n";
            file_put_contents(__DIR__ . '/../../../logs/exam_debug.log', $logMsg, FILE_APPEND);

        } catch (Throwable $e) {
            $logMsg = date('Y-m-d H:i:s') . " - Error loading questions: " . $e->getMessage() . "\n";
            file_put_contents(__DIR__ . '/../../../logs/exam_debug.log', $logMsg, FILE_APPEND);
            
            error_log("Failed to load questions for exam $examId: " . $e->getMessage());
            // leave empty to avoid crashing the session start
        }
    }


$payload = [
    'success' => true,
    'exam' => [
        'id' => $examId,
        'title' => $examTitle ?: ($examId === 'demo' ? 'Demo Examination' : 'Sample Examination'),
        'course' => $examCourse ?: ($examId === 'demo' ? 'General Science' : ''),
        'duration_minutes' => $durationMin,
        'question_timer' => $questionTimer ?? 0,
        'available_from' => date('c', ($nowTs ?? time()) - 600),
        'available_until' => date('c', ($nowTs ?? time()) + 86400),
        'policy' => [
            'requireWebcam' => $requireWebcam ?? false,
            'maxViolations' => $maxViolations ?? 3,
            'autoSubmitOnExit' => $autoSubmit ?? false,
        ],
    ],
    'session' => [
        'session_id' => $sessionId,
        'started_at' => date('c', ($nowTs ?? time())),
        'ends_at' => date('c', strtotime($endsAtStr)),
        'answers' => $answersJson,
        'current_index' => $currentIndex,
    ],
    'questions' => $questions,
];

$logMsg = date('Y-m-d H:i:s') . " - Final Payload Questions Count: " . count($questions) . "\n";
file_put_contents(__DIR__ . '/../../../logs/exam_debug.log', $logMsg, FILE_APPEND);

$emit($payload);

function getDemoQuestions(): array {
    return [
        [
            'id' => 'q1',
            'type' => 'mcq_single',
            'text' => 'Which organelle is known as the powerhouse of the cell?',
            'correct' => ['B'],
            'options' => [
                ['key' => 'A', 'text' => 'Nucleus'],
                ['key' => 'B', 'text' => 'Mitochondrion'],
                ['key' => 'C', 'text' => 'Ribosome'],
                ['key' => 'D', 'text' => 'Golgi apparatus'],
            ],
        ],
        // ... keep existing demo questions trimmed for brevity ...
    ];
}

function loadAssignedQuestions(PDO $db, int $examId, string $sessionId): array {
    $questions = [];
    $assignments = $db->prepare('SELECT id, bank_question_id, custom_question_id, points, order_index FROM exam_question_assignments WHERE exam_id = :eid ORDER BY order_index');
    $assignments->execute([':eid' => $examId]);
    $rows = $assignments->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        $logMsg = date('Y-m-d H:i:s') . " - No assignments found for exam $examId\n";
        file_put_contents(__DIR__ . '/../../../logs/exam_debug.log', $logMsg, FILE_APPEND);
        return $questions;
    }

    $bankIds = [];
    $customIds = [];
    foreach ($rows as $row) {
        if (!empty($row['bank_question_id'])) {
            $bankIds[] = (int)$row['bank_question_id'];
        }
        if (!empty($row['custom_question_id'])) {
            $customIds[] = (int)$row['custom_question_id'];
        }
    }

    $logMsg = date('Y-m-d H:i:s') . " - Found " . count($rows) . " assignments. BankIDs: " . implode(',', $bankIds) . ", CustomIDs: " . implode(',', $customIds) . "\n";
    file_put_contents(__DIR__ . '/../../../logs/exam_debug.log', $logMsg, FILE_APPEND);

    $bankQuestions = [];
    $bankOptions = [];
    if ($bankIds) {
        $placeholders = implode(',', array_fill(0, count($bankIds), '?'));
        $stmt = $db->prepare("SELECT eq.id, eq.question_text, COALESCE(eq.question_type, 'multiple_choice') AS question_type FROM exam_questions eq WHERE eq.id IN ($placeholders)");
        $stmt->execute($bankIds);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $q) {
            $bankQuestions[(int)$q['id']] = $q;
        }

        $optStmt = $db->prepare("SELECT question_id, answer_text, is_correct FROM exam_question_answers WHERE question_id IN ($placeholders) ORDER BY id");
        $optStmt->execute($bankIds);
        foreach ($optStmt->fetchAll(PDO::FETCH_ASSOC) as $opt) {
            $qid = (int)$opt['question_id'];
            if (!isset($bankOptions[$qid])) {
                $bankOptions[$qid] = [];
            }
            $bankOptions[$qid][] = $opt;
        }
    }

    $customQuestions = [];
    $customOptions = [];
    if ($customIds) {
        $placeholders = implode(',', array_fill(0, count($customIds), '?'));
        $stmt = $db->prepare("SELECT id, question_text, question_type FROM exam_custom_questions WHERE id IN ($placeholders)");
        $stmt->execute($customIds);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $q) {
            $customQuestions[(int)$q['id']] = $q;
        }

        $optStmt = $db->prepare("SELECT custom_question_id, option_text, is_correct FROM exam_custom_question_options WHERE custom_question_id IN ($placeholders) ORDER BY id");
        $optStmt->execute($customIds);
        foreach ($optStmt->fetchAll(PDO::FETCH_ASSOC) as $opt) {
            $qid = (int)$opt['custom_question_id'];
            if (!isset($customOptions[$qid])) {
                $customOptions[$qid] = [];
            }
            $customOptions[$qid][] = $opt;
        }
    }

    $alphabet = range('A', 'Z');
    foreach ($rows as $row) {
        $question = null;
        $optionsSrc = [];
        if (!empty($row['bank_question_id']) && isset($bankQuestions[(int)$row['bank_question_id']])) {
            $question = $bankQuestions[(int)$row['bank_question_id']];
            $optionsSrc = $bankOptions[(int)$row['bank_question_id']] ?? [];
        } elseif (!empty($row['custom_question_id']) && isset($customQuestions[(int)$row['custom_question_id']])) {
            $question = $customQuestions[(int)$row['custom_question_id']];
            $optionsSrc = $customOptions[(int)$row['custom_question_id']] ?? [];
        }

        if (!$question) {
            continue;
        }

        $options = [];
        $shuffled = $optionsSrc;
        usort($shuffled, function($a, $b) use ($sessionId) {
            $ha = substr(sha1($sessionId . '|' . serialize($a)), 0, 8);
            $hb = substr(sha1($sessionId . '|' . serialize($b)), 0, 8);
            return $ha <=> $hb;
        });
        foreach (array_values($shuffled) as $idx => $opt) {
            $options[] = [
                'key' => $alphabet[$idx] ?? (string)($idx + 1),
                'text' => (string)($opt['answer_text'] ?? $opt['option_text'] ?? ''),
                'is_correct' => !empty($opt['is_correct'])
            ];
        }

        $questions[] = [
            'id' => (string)($row['id']),
            'type' => $question['question_type'] ?? 'multiple_choice',
            'text' => (string)($question['question_text'] ?? ''),
            'points' => isset($row['points']) ? (float)$row['points'] : 1,
            'options' => $options,
        ];
    }

    return $questions;
}
