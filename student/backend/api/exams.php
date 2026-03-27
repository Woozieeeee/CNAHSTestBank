<?php
// Force timezone to Philippine time (override any invalid ini value)
date_default_timezone_set('Asia/Manila');

// Set reasonable execution time limit
set_time_limit(30); // 30 seconds max
ini_set('max_execution_time', '30');

// Debug timezone info
// Helper to convert MySQL datetime (assumed Asia/Manila) to ISO in Asia/Manila
function toManilaIso(?string $mysqlDt): ?string {
    if (!$mysqlDt) return null;
    try {
        // Assume the datetime stored in MySQL is already in Asia/Manila local time (no TZ info)
        $dt = new DateTimeImmutable($mysqlDt, new DateTimeZone('Asia/Manila'));
        return $dt->format('c'); // ISO 8601 with +08:00 offset
    } catch (Throwable $e) {
        return null;
    }
}

$debug_info = [
    'php_timezone' => date_default_timezone_get(),
    'php_time' => date('Y-m-d H:i:s'),
    'php_timezone_abbr' => date('T'),
    'php_offset' => date('P'),
    'server_time' => date('Y-m-d H:i:s T'),
    'server_timestamp' => time(),
    'db_time' => null,
    'db_timezone' => null,
];

/**
 * Student Exams API (DB-backed with safe mock fallback)
 *
 * Endpoint: /NewFolder/student/backend/api/exams.php?type=available|upcoming|completed&page=1&per_page=10
 * Method: GET
 * Auth: Requires logged-in student via AuthMiddleware
 * Timezone: Asia/Manila (UTC+8)
 */

// JSON headers. For same-origin XHR with cookies, we do not use wildcard origin here.
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

// Ensure we never leak HTML errors into JSON
@ini_set('display_errors', '0');
@ini_set('html_errors', '0');
// if (!headers_sent()) { @ob_start(); }
// echo "DEBUG: Exams API Loaded\n";

// Global error handler to catch all errors
set_error_handler(function($severity, $message, $file, $line) {
    error_log("EXAMS API ERROR: $message in $file on line $line");
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Global exception handler
set_exception_handler(function($e) use (&$__hasEmitted, &$debug_info) {
    if (!$__hasEmitted) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        http_response_code(500);
        header('Content-Type: application/json');
        $response = [
            'success' => false,
            'message' => 'Internal server error.',
            'error' => $e->getMessage(),
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ];
        // Add debug info if available
        if (!empty($debug_info)) {
            $response['_debug'] = $debug_info;
        }
        echo json_encode($response);
    }
    exit;
});

// Helper to safely emit JSON (clears any buffered output first)
$__hasEmitted = false; // global flag to avoid duplicate responses
$emit = function(array $payload, int $status = 200) use (&$__hasEmitted, &$debug_info) {
    try {
        while (ob_get_level() > 0) { @ob_end_clean(); }
    } catch (Throwable $e) {}
    http_response_code($status);
    header('Content-Type: application/json');
    $__hasEmitted = true;
    
    // Add debug info to response if not in production
    if (!empty($debug_info) && !in_array(getenv('APP_ENV'), ['production', 'prod'])) {
        $payload['_debug'] = $debug_info;
    }
    
    echo json_encode($payload);
    exit;
};

// Load auth middleware
$authPath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
if (!file_exists($authPath)) {
    // Fallback for CLI/testing
    $authPath = __DIR__ . '/../../../auth/auth_middleware.php';
}
require_once $authPath;

// Auth (student)
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = method_exists($e, 'getCode') && $e->getCode() ? (int)$e->getCode() : 401;
    $emit(['success' => false, 'message' => $e->getMessage()], $code);
}

// Inputs
$type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'available';
$sectionFilter = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
$courseFilter = isset($_GET['course']) ? trim($_GET['course']) : null;
if ($courseFilter === '') $courseFilter = null;

if (!in_array($type, ['available','upcoming','missed','completed','results'], true)) { $type = 'available'; }

file_put_contents(__DIR__ . '/../../../logs/debug_sql_exams.log', "Type determined: $type\n", FILE_APPEND);

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = isset($_GET['per_page']) ? max(1, min(50, (int)$_GET['per_page'])) : 10;
$offset = ($page - 1) * $perPage;

$uid = AuthMiddleware::getCurrentUserId();
$nowIso = date('c');

// Minimal logger (optional)
$logFile = __DIR__ . '/../../../logs/student_exams_api.log';
$log = function(string $section, array $ctx = []) use ($logFile) {
    try {
        $dir = dirname($logFile);
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        if (!is_dir($dir)) { return; }
        $line = '['.date('Y-m-d H:i:s')."] {$section} " . json_encode($ctx);
        file_put_contents($logFile, $line.PHP_EOL, FILE_APPEND);
    } catch (Throwable $e) {}
};


// Global error/exception/shutdown handlers to guarantee JSON responses
set_exception_handler(function(Throwable $ex) use ($log, $emit, &$__hasEmitted) {
    $log('unhandled_exception', ['msg' => $ex->getMessage(), 'code' => $ex->getCode()]);
    if (!$__hasEmitted) {
        $emit([
            'success' => false,
            'message' => 'Internal server error.',
            'error' => $ex->getMessage(),
            'file' => basename($ex->getFile()),
            'line' => $ex->getLine(),
            'severity' => $ex->getCode()
        ], 500);
    }
});

set_error_handler(function(int $severity, string $message, string $file, int $line) use ($log, $emit, &$__hasEmitted) {
    // Respect @ operator suppressed errors
    if (!(error_reporting() & $severity)) { return false; }
    $log('php_error', ['sev' => $severity, 'msg' => $message, 'file' => $file, 'line' => $line]);
    if (!$__hasEmitted) {
        $emit([
            'success' => false,
            'message' => 'Internal server error.',
            'error' => $message,
            'file' => basename($file),
            'line' => $line,
            'severity' => $severity
        ], 500);
    }
    return true; // handled
});

register_shutdown_function(function() use ($log, $emit, &$__hasEmitted) {
    $err = error_get_last();
    if ($err && in_array($err['type'] ?? 0, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
        $log('fatal', $err);
        if (!$__hasEmitted) {
            // Cannot rely on $emit here because output buffering may be destroyed
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Internal server error.',
                'error' => $err['message'] ?? 'Unknown error',
                'file' => isset($err['file']) ? basename($err['file']) : 'Unknown',
                'line' => $err['line'] ?? 0,
                'type' => $err['type'] ?? 0
            ]);
        }
    }
});

// DB
require_once __DIR__ . '/../../../config/database.php';
$pdo = null;
try {
        $db = new Database();
        $pdo = $db->getConnection();
} catch (Throwable $e) {
    $log('db_error', ['msg' => $e->getMessage()]);
}

// Helper: check table existence
$tableExists = function($name) use ($pdo) {
    try {
        if (!$pdo) { return false; }
        // Avoid placeholders in SHOW; use quoted literal
        $like = $pdo->quote($name);
        $sql = "SHOW TABLES LIKE {$like}";
        $stmt = $pdo->query($sql);
        return $stmt && $stmt->fetchColumn() !== false;
    } catch (Throwable $e) { return false; }
};

// If schema exists, prefer DB path. We expect tables like `exams` and/or `exam_sessions`.
$hasExams = $tableExists('exams');
$hasSessions = $tableExists('exam_sessions');
$hasSessionStates = $tableExists('exam_session_states');
$hasExamParticipants = $tableExists('exam_participants');
// Detect columns in exam_session_states once (used for dynamic WHERE clauses)
$stateCols = [];
// Detect columns in exam_sessions for dynamic querying of completed exams
$sessCols = [];
if ($hasSessionStates && $pdo) {
    try {
        $stCols = $pdo->query("SHOW COLUMNS FROM exam_session_states");
        $stateCols = $stCols ? array_map(fn($r) => strtolower($r['Field'] ?? ''), $stCols->fetchAll(PDO::FETCH_ASSOC)) : [];
    } catch (Throwable $_) { $stateCols = []; }
}
if ($hasSessions && $pdo) {
    try {
        $seCols = $pdo->query("SHOW COLUMNS FROM exam_sessions");
        $sessCols = $seCols ? array_map(fn($r) => strtolower($r['Field'] ?? ''), $seCols->fetchAll(PDO::FETCH_ASSOC)) : [];
    } catch (Throwable $_) { $sessCols = []; }
}
$hasStateStatus = in_array('status', $stateCols, true);
$hasStateSubmittedAt = in_array('submitted_at', $stateCols, true);
// Detect optional hidden flag in exam_session_states so hidden sessions are excluded from Completed list
$stateHasHidden = in_array('hidden', $stateCols, true);
$stateHiddenCondSql = $stateHasHidden ? " AND (s.hidden IS NULL OR s.hidden = 0)" : "";
// Build reusable condition to detect submitted/completed/terminated rows in session_states
if ($hasStateStatus) {
    $condSessionCompleted = "(s.status IN ('submitted','completed','finished','auto_submitted')" . ($hasStateSubmittedAt ? " OR s.submitted_at IS NOT NULL" : '') . ")";
    $condSessionUnavailable = "(s.status IN ('submitted','completed','finished','terminated','aborted','expired','auto_submitted')" . ($hasStateSubmittedAt ? " OR s.submitted_at IS NOT NULL" : '') . ")";
} else {
    $condSessionCompleted = $hasStateSubmittedAt ? 's.submitted_at IS NOT NULL' : '1=0';
    $condSessionUnavailable = $condSessionCompleted;
}
// Map exam_sessions columns
$sessHasStatus = in_array('status', $sessCols, true);
$sessHasCompletedAt = in_array('completed_at', $sessCols, true);
$sessHasScorePercent = in_array('score_percent', $sessCols, true);
$sessHasScore = $sessHasScorePercent || in_array('score', $sessCols, true) || in_array('final_score', $sessCols, true);
$sessScoreCol = $sessHasScorePercent ? 'score_percent' : (in_array('score', $sessCols, true) ? 'score' : (in_array('final_score', $sessCols, true) ? 'final_score' : null));
$sessHasStudentId = in_array('student_id', $sessCols, true);
$sessHasUserId = in_array('user_id', $sessCols, true);
$sessHasId = in_array('id', $sessCols, true);
$sessHasSessionId = in_array('session_id', $sessCols, true);
// Detect optional hidden flag to allow students to hide completed exams without deleting stats
$sessHasHidden = in_array('hidden', $sessCols, true);
$sessStudentCol = $sessHasStudentId ? 'student_id' : ($sessHasUserId ? 'user_id' : null);
$sessCondCompleted = $sessHasStatus ? "(s.status IN ('completed','submitted','finished'))" : ($sessHasCompletedAt ? 's.completed_at IS NOT NULL' : '1=0');
$hasDbSchema = $hasExams || $hasSessions || $hasSessionStates;

file_put_contents(__DIR__ . '/../../../logs/debug_sql_exams.log', 
    "DB Status: PDO=" . ($pdo ? "OK" : "NULL") . 
    ", hasExams=" . ($hasExams?1:0) . 
    ", hasSessions=" . ($hasSessions?1:0) . 
    ", hasSessionStates=" . ($hasSessionStates?1:0) . 
    ", hasDbSchema=" . ($hasDbSchema?1:0) . "\n", 
    FILE_APPEND
);

if ($pdo && $hasDbSchema) {
    try {
        // NOTE: Exact schema is not finalized in repo; use conservative queries and graceful fallbacks.
        // The following attempts to read from typical columns if present; otherwise returns empty with success=true.

        // Build base SELECT fragments guarded by EXISTS for columns
        $items = [];
        $total = 0;

        // Attempt to discover columns (only if exams table exists)
        $cols = [];
        $hasStart = $hasEnd = false;
        $colStart = $colEnd = $colTitle = $colDur = $idCol = null;
        if ($hasExams) {
            $stmtCols = $pdo->query("SHOW COLUMNS FROM exams");
            $colsRaw = $stmtCols ? $stmtCols->fetchAll(PDO::FETCH_COLUMN) : [];
            foreach ($colsRaw as $c) { $cols[strtolower($c)] = true; }

            $hasStart = isset($cols['start_time']) || isset($cols['available_from']);
            $hasEnd   = isset($cols['end_time'])   || isset($cols['available_until']);
            $colStart = isset($cols['start_time']) ? 'start_time' : (isset($cols['available_from']) ? 'available_from' : null);
            $colEnd   = isset($cols['end_time'])   ? 'end_time'   : (isset($cols['available_until']) ? 'available_until' : null);
            $colTitle = isset($cols['title']) ? 'title' : (isset($cols['name']) ? 'name' : null);
            $colDur   = isset($cols['duration_minutes']) ? 'duration_minutes' : (isset($cols['duration']) ? 'duration' : null);
            // Policy columns (optional)
            $colRequireFs = isset($cols['require_fullscreen']) ? 'require_fullscreen' : null;
            $colMaxViol   = isset($cols['max_violations']) ? 'max_violations' : null;
            $colAllowCopy = isset($cols['allow_copy']) ? 'allow_copy' : null;
            $colAutoExit  = isset($cols['auto_submit_on_exit']) ? 'auto_submit_on_exit' : null;
            $colRequireWebcam = isset($cols['require_webcam']) ? 'require_webcam' : (isset($cols['require_camera']) ? 'require_camera' : null);
            $idCol    = isset($cols['id']) ? 'id' : (isset($cols['exam_id']) ? 'exam_id' : null);
            $colSectionId = isset($cols['section_id']) ? 'section_id' : null;
            $colFacultyId = isset($cols['faculty_id']) ? 'faculty_id' : (isset($cols['teacher_id']) ? 'teacher_id' : null);
            $colCreatedById = isset($cols['created_by_id']) ? 'created_by_id' : (isset($cols['created_by']) ? 'created_by' : null);
        }

        // If we can't identify minimally required columns, provide graceful fallbacks
        $demoExamId = 'demo_easy';

        if ($hasExams && (!$idCol || !$colTitle)) {
            if ($type === 'available') {
                // Gate synthetic demo by submission status
                $alreadySubmitted = false;
                if ($hasSessionStates && $pdo) {
                    try {
                        $chk = $pdo->prepare("SELECT 1 FROM exam_session_states WHERE user_id = :uid AND exam_id = :exam AND (status='submitted' OR submitted_at IS NOT NULL) LIMIT 1");
                        $chk->execute([':uid' => $uid, ':exam' => $demoExamId]);
                        $alreadySubmitted = (bool)$chk->fetchColumn();
                    } catch (Throwable $__) { $alreadySubmitted = false; }
                }
                if (!$alreadySubmitted) {
                    $emit([
                        'success' => true,
                        'type' => $type,
                        'pagination' => ['page' => 1, 'per_page' => 1, 'total' => 1],
                        'items' => [[
                            'exam_id' => $demoExamId,
                            'id' => $demoExamId,
                            'name' => 'Demo Examination',
                            'course' => 'General Science',
                            'section_id' => null,
                            'section_name' => null,
                            'section_code' => null,
                            'faculty_id' => null,
                            'faculty_name' => null,
                            'available_from' => toManilaIso(date('Y-m-d H:i:s', strtotime('-10 minutes'))),
                            'available_until' => toManilaIso(date('Y-m-d H:i:s', strtotime('+1 day'))),
                            'duration_minutes' => 30,
                            'questions_count' => 10,
                            'difficulty_level' => 'easy',
                            'status' => 'Available Now',
                            'status_badge' => 'success',
                            'require_fullscreen'  => true,
                            'max_violations'      => 3,
                            'allow_copy'          => false,
                            'auto_submit_on_exit' => false,
                        ]],
                        'mode' => 'db-partial-demo'
                    ], 200);
                } else {
                    $emit([
                        'success' => true,
                        'type' => $type,
                        'pagination' => ['page' => 1, 'per_page' => 1, 'total' => 0],
                        'items' => [],
                        'mode' => 'db-partial-empty'
                    ], 200);
                }
            } else {
                $emit([
                    'success' => true,
                    'type' => $type,
                    'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => 0],
                    'items' => [],
                    'mode' => 'db-partial-empty'
                ], 200);
            }
        }

        $where = '1=1';
        file_put_contents(__DIR__ . '/../../../logs/debug_sql_exams.log', "Starting eligibility checks\n", FILE_APPEND);
        $params = [];
        // Timezone is now set in db_config.php for all connections
        
        // CRITICAL: Filter by student eligibility.
        // Prefer the exam_participants table since it is kept in sync with faculty exams.
        $hasSectionId = isset($cols['section_id']);
        $hasFacultyId = isset($cols['faculty_id']);
        $hasCreatedBy  = isset($cols['created_by_id']) || isset($cols['created_by']);
        $createdByCol  = isset($cols['created_by_id']) ? 'created_by_id' : (isset($cols['created_by']) ? 'created_by' : null);
        $studentIdInt = (int)$uid;

        // Build OR-based eligibility so exams show even if some linkage tables are empty
        $eligibility = [];
        if ($hasExamParticipants && $idCol) {
            $sectionFilterSql = $sectionFilter > 0 ? " AND ep.section_id = " . (int)$sectionFilter : '';
            $eligibility[] = "EXISTS (SELECT 1 FROM exam_participants ep WHERE ep.exam_id = e.{$idCol} AND ep.student_id = {$studentIdInt}{$sectionFilterSql})";
        }
        if ($hasSectionId && $tableExists('section_students')) {
            $elig = "e.{$colSectionId} IN (SELECT section_id FROM section_students WHERE student_id = {$studentIdInt} AND status = 'active')";
            if ($sectionFilter > 0) { $elig .= " AND e.{$colSectionId} = " . (int)$sectionFilter; }
            $eligibility[] = $elig;
        }
        
        // Include faculty assignments from section_faculty (Courses & Enrollment page)
        if ($tableExists('section_faculty')) {
            try {
                // Get faculty IDs assigned to student's sections via section_faculty
                $facultyStmt = $pdo->prepare("
                    SELECT DISTINCT sf.faculty_id 
                    FROM section_faculty sf 
                    INNER JOIN section_students ss ON sf.section_id = ss.section_id 
                    WHERE ss.student_id = :uid AND sf.status = 'active'
                ");
                $facultyStmt->execute([':uid' => $uid]);
                $assignedFacultyIds = array_filter(array_map('intval', $facultyStmt->fetchAll(PDO::FETCH_COLUMN)));
                
                if (!empty($assignedFacultyIds)) {
                    $facultyElig = [];
                    if ($hasFacultyId) {
                        $facultyElig[] = "e.{$colFacultyId} IN (" . implode(',', $assignedFacultyIds) . ")";
                    }
                    if ($hasCreatedBy && $createdByCol) {
                        $facultyElig[] = "e.{$createdByCol} IN (" . implode(',', $assignedFacultyIds) . ")";
                    }
                    if (!empty($facultyElig)) {
                        $eligibility[] = "(" . implode(' OR ', $facultyElig) . ")";
                    }
                }
            } catch (Throwable $e) { /* ignore */ }
        }
        
        if ($tableExists('enrollments')) {
            try {
                $enrollStmt = $pdo->prepare("SELECT DISTINCT faculty_id FROM enrollments WHERE student_id = :uid AND status = 'enrolled'");
                $enrollStmt->execute([':uid' => $uid]);
                $facultyIds = array_filter(array_map('intval', $enrollStmt->fetchAll(PDO::FETCH_COLUMN)));
                if (!empty($facultyIds)) {
                    if ($hasFacultyId) {
                        $eligibility[] = "e.{$colFacultyId} IN (" . implode(',', $facultyIds) . ")";
                    } elseif ($hasCreatedBy && $createdByCol) {
                        $eligibility[] = "e.{$createdByCol} IN (" . implode(',', $facultyIds) . ")";
                    }
                }
            } catch (Throwable $e) { /* ignore */ }
        }
        if (!empty($eligibility)) {
            $where .= " AND (" . implode(' OR ', $eligibility) . ")";
        }
        // Strengthen eligibility for Missed tab: include any exam that has a recorded session or session state for the student
        /*
        if ($type === 'missed' && $idCol) {
            $missedLinks = [];
            if ($hasSessions && $sessStudentCol) {
                $missedLinks[] = "EXISTS (SELECT 1 FROM exam_sessions ms WHERE ms.exam_id = e.{$idCol} AND ms.{$sessStudentCol} = {$studentIdInt})";
            }
            if ($hasSessionStates) {
                $missedLinks[] = "EXISTS (SELECT 1 FROM exam_session_states mss WHERE mss.exam_id = e.{$idCol} AND mss.user_id = {$studentIdInt})";
            }
            if ($hasExamParticipants) {
                $missedLinks[] = "EXISTS (SELECT 1 FROM exam_participants mep WHERE mep.exam_id = e.{$idCol} AND mep.student_id = {$studentIdInt})";
            }
            if (!empty($missedLinks)) {
                $where .= " AND (" . implode(' OR ', $missedLinks) . ")";
            }
        }
        */
        
        if ($type === 'available' && $hasStart && $hasEnd) {
            $where .= " AND CONVERT_TZ(NOW(), @@session.time_zone, '+08:00') BETWEEN {$colStart} AND {$colEnd}";
        } elseif ($type === 'upcoming' && $hasEnd) {
            $where .= " AND ({$colEnd} > CONVERT_TZ(NOW(), @@session.time_zone, '+08:00') OR {$colEnd} IS NULL OR {$colEnd} = '0000-00-00 00:00:00')";
        } elseif ($type === 'missed' && $hasEnd) {
            // Exams whose window has closed (in Asia/Manila time) and student has not taken them
            // First convert the exam's end_time to Asia/Manila timezone, then compare with current time in Asia/Manila
            // Also include terminated exams (student cannot retake them) even if window is open
            
            $termCondState = ($hasSessionStates && $idCol) 
                ? "EXISTS (SELECT 1 FROM exam_session_states s WHERE s.user_id = {$studentIdInt} AND s.exam_id = e.{$idCol} AND s.status = 'terminated')" 
                : "0";
            $termCondSess = ($hasSessions && $idCol && $sessStudentCol && $sessHasStatus)
                ? "EXISTS (SELECT 1 FROM exam_sessions s WHERE s.{$sessStudentCol} = {$studentIdInt} AND s.exam_id = e.{$idCol} AND s.status = 'terminated')"
                : "0";
            
            $termCond = " OR ($termCondState) OR ($termCondSess)";
            $where .= " AND (({$colEnd} IS NOT NULL AND {$colEnd} <> '0000-00-00 00:00:00' AND {$colEnd} < CONVERT_TZ(NOW(), @@session.time_zone, '+08:00')){$termCond})";
        } elseif ($type === 'missed' && !$hasEnd) {
            $where .= " AND 1=0";
        } elseif ($type === 'completed') {
            // Completed exams
            if ($hasSessions) {
                // Primary: exam_sessions with dynamic column detection
                if ($sessStudentCol) {
                    $dateCol = $sessHasCompletedAt ? 'completed_at' : ($sessHasStatus ? 'updated_at' : null);
                    $scoreCol = $sessScoreCol; // may be null
                    $sessIdSelect = $sessHasSessionId ? 's.session_id AS session_id' : ($sessHasId ? 's.id AS session_id' : "NULL AS session_id");
                    // When students hide an exam (s.hidden = 1) we must exclude it from Completed view
                    $hiddenCondSql = $sessHasHidden ? " AND (s.hidden IS NULL OR s.hidden = 0)" : "";
                    $sectionFilterSql = $sectionFilter > 0 ? " AND e.section_id = " . (int)$sectionFilter : '';
                    
                    if ($hasExams && $idCol && $colTitle) {
                        $totalSql = "SELECT COUNT(*) FROM exam_sessions s LEFT JOIN exams e ON e.{$idCol} = s.exam_id WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}{$sectionFilterSql}";
                        $totalStmt = $pdo->prepare($totalSql);
                        $totalStmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                        $totalStmt->execute();
                        $total = (int)$totalStmt->fetchColumn();

                        $sql = "SELECT s.exam_id AS exam_id, "
                             . ($dateCol ? "s.{$dateCol} AS date_taken, " : "NULL AS date_taken, ")
                             . ($scoreCol ? "s.{$scoreCol} AS score_percent, " : "NULL AS score_percent, ")
                             . $sessIdSelect . ", e.{$colTitle} AS title, "
                             . ($colEnd ? "e.{$colEnd} AS available_until" : "NULL AS available_until") .
" FROM exam_sessions s
                                LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                                WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}{$sectionFilterSql}
                                ORDER BY " . ($dateCol ? "s.{$dateCol} DESC" : "s.updated_at DESC") . "
                                LIMIT :limit OFFSET :offset";
                    } else {
                        $totalSql = "SELECT COUNT(*) FROM exam_sessions s WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}";
                        $totalStmt = $pdo->prepare($totalSql);
                        $totalStmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                        $totalStmt->execute();
                        $total = (int)$totalStmt->fetchColumn();

                        $sql = "SELECT s.exam_id AS exam_id, "
                             . ($dateCol ? "s.{$dateCol} AS date_taken, " : "NULL AS date_taken, ")
                             . ($scoreCol ? "s.{$scoreCol} AS score_percent, " : "NULL AS score_percent, ")
                             . $sessIdSelect . "
                                FROM exam_sessions s
                                WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}
                                ORDER BY " . ($dateCol ? "s.{$dateCol} DESC" : "s.updated_at DESC") . "
                                LIMIT :limit OFFSET :offset";
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                    $stmt->execute();
                    $rows = $stmt->fetchAll();
                    // Helper: detect if a table has a column
                    $colExists = function(PDO $pdo, string $table, string $column): bool {
                        try { $like = $pdo->quote($column); $sql = "SHOW COLUMNS FROM `{$table}` LIKE {$like}"; return (bool)$pdo->query($sql)->fetch(); } catch (Throwable $__) { return false; }
                    };
                    // Helper to compute score percent (robust across schemas)
                    $computeSessPercent = function(PDO $pdo, $sessionId, $examId) use ($colExists){
                        try {
                            // Total questions: prefer exam_questions per exam; fallback to responses distinct questions; fallback to session_states.total
                            $totalQ = 0;
                            try {
                                $t = $pdo->prepare("SELECT COUNT(*) FROM exam_questions WHERE exam_id = :eid");
                                $t->execute([':eid' => $examId]);
                                $totalQ = (int)$t->fetchColumn();
                            } catch (Throwable $__) { $totalQ = 0; }
                            // Detect session FK in responses
                            $respSessCol = $colExists($pdo, 'exam_student_responses', 'session_id') ? 'session_id' : ($colExists($pdo, 'exam_student_responses', 'exam_session_id') ? 'exam_session_id' : null);
                            $respHasIsCorrect = $colExists($pdo, 'exam_student_responses', 'is_correct');
                            $respHasAnswerId = $colExists($pdo, 'exam_student_responses', 'answer_id');
                            $respHasQuestionId = $colExists($pdo, 'exam_student_responses', 'question_id');
                            $ansHasIsCorrect = $colExists($pdo, 'exam_question_answers', 'is_correct');
                            $stateHasCorrect = $colExists($pdo, 'exam_session_states', 'correct_count');
                            $stateHasTotal = $colExists($pdo, 'exam_session_states', 'total_questions') || $colExists($pdo, 'exam_session_states', 'questions_total');
                            $stateTotalCol = $colExists($pdo, 'exam_session_states', 'total_questions') ? 'total_questions' : ($colExists($pdo, 'exam_session_states', 'questions_total') ? 'questions_total' : null);
                            // Strategy 1: responses has is_correct
                            if ($respSessCol && $respHasIsCorrect) {
                                if ($totalQ <= 0 && $respHasQuestionId) {
                                    $q = $pdo->prepare("SELECT COUNT(DISTINCT question_id) FROM exam_student_responses WHERE {$respSessCol} = :sid");
                                    $q->execute([':sid' => $sessionId]);
                                    $totalQ = max($totalQ, (int)$q->fetchColumn());
                                }
                                $c = $pdo->prepare("SELECT COUNT(*) FROM exam_student_responses WHERE {$respSessCol} = :sid AND is_correct = 1");
                                $c->execute([':sid' => $sessionId]);
                                $correct = (int)$c->fetchColumn();
                                if ($totalQ > 0) return (int)floor(($correct * 100) / $totalQ);
                            }
                            // Strategy 2: join via answers table
                            if ($respSessCol && $respHasAnswerId && $ansHasIsCorrect) {
                                if ($totalQ <= 0 && $respHasQuestionId) {
                                    $q = $pdo->prepare("SELECT COUNT(DISTINCT question_id) FROM exam_student_responses WHERE {$respSessCol} = :sid");
                                    $q->execute([':sid' => $sessionId]);
                                    $totalQ = max($totalQ, (int)$q->fetchColumn());
                                }
                                $sql = "SELECT COUNT(*) FROM exam_student_responses r INNER JOIN exam_question_answers a ON a.id = r.answer_id AND a.is_correct = 1 WHERE r.{$respSessCol} = :sid";
                                $c = $pdo->prepare($sql);
                                $c->execute([':sid' => $sessionId]);
                                $correct = (int)$c->fetchColumn();
                                if ($totalQ > 0) return (int)floor(($correct * 100) / $totalQ);
                            }
                            // Strategy 3: use session_states aggregates
                            if ($stateHasCorrect && $stateHasTotal) {
                                $sql = "SELECT correct_count, {$stateTotalCol} AS totalQ FROM exam_session_states WHERE session_id = :sid ORDER BY submitted_at DESC, updated_at DESC LIMIT 1";
                                $s = $pdo->prepare($sql);
                                $s->execute([':sid' => $sessionId]);
                                $row = $s->fetch();
                                $corr = isset($row['correct_count']) ? (int)$row['correct_count'] : 0;
                                $tot = isset($row['totalQ']) ? (int)$row['totalQ'] : 0;
                                if ($tot > 0) return (int)floor(($corr * 100) / $tot);
                            }
                            // Strategy 4: answers_json fallback (map letters to answer_id deterministically per session)
                            try {
                                $sj = $pdo->prepare("SELECT answers_json FROM exam_session_states WHERE session_id = :sid LIMIT 1");
                                $sj->execute([':sid' => $sessionId]);
                                $aj = $sj->fetchColumn();
                                if ($aj) {
                                    $data = json_decode((string)$aj, true);
                                    if (is_array($data)) {
                                        // Build answers map per question with option letters
                                        $ansByQ = [];
                                        $alphabet = range('A','Z');
                                        $aStmt = $pdo->prepare("SELECT a.id AS answer_id, a.question_id, a.answer_text AS opt_text, a.is_correct FROM exam_question_answers a JOIN exam_questions q ON q.id = a.question_id WHERE q.exam_id = :eid ORDER BY a.question_id ASC, a.id ASC");
                                        $aStmt->execute([':eid' => $examId]);
                                        $byQ = [];
                                        while ($row = $aStmt->fetch(PDO::FETCH_ASSOC)) {
                                            $qid = (int)$row['question_id'];
                                            if (!isset($byQ[$qid])) { $byQ[$qid] = []; }
                                            $byQ[$qid][] = $row;
                                        }
                                        foreach ($byQ as $qid => $rows) {
                                            $sidForHash = (string)$sessionId;
                                            usort($rows, function($a, $b) use ($sidForHash) {
                                                $ha = substr(sha1($sidForHash . '|' . $a['answer_id']), 0, 8);
                                                $hb = substr(sha1($sidForHash . '|' . $b['answer_id']), 0, 8);
                                                if ($ha === $hb) return 0; return ($ha < $hb) ? -1 : 1;
                                            });
                                            $i = 0; $ansByQ[$qid] = [];
                                            foreach ($rows as $r) {
                                                $optKey = $alphabet[$i] ?? (string)($i+1); $i++;
                                                $ansByQ[$qid][] = [
                                                    'answer_id' => (int)$r['answer_id'],
                                                    'opt_key' => $optKey,
                                                    'is_correct' => (int)($r['is_correct'] ?? 0)
                                                ];
                                            }
                                        }
                                        // Tally
                                        $correct = 0; $countQ = 0;
                                        foreach ($data as $key => $val) {
                                            $qid = is_numeric($key) ? (int)$key : (isset($val['questionId']) ? (int)$val['questionId'] : null);
                                            if ($qid === null) { continue; }
                                            $countQ++;
                                            $aid = null;
                                            if (isset($val['answerId'])) { $aid = is_null($val['answerId']) ? null : (int)$val['answerId']; }
                                            elseif (isset($val['selectedAnswerId'])) { $aid = is_null($val['selectedAnswerId']) ? null : (int)$val['selectedAnswerId']; }
                                            elseif (isset($val['value']) && is_numeric($val['value'])) { $aid = (int)$val['value']; }
                                            elseif (isset($val['answer']) && is_array($val['answer']) && !empty($val['answer'])) {
                                                $letter = (string)$val['answer'][0];
                                                foreach (($ansByQ[$qid] ?? []) as $o) { if ((string)$o['opt_key'] === $letter) { $aid = (int)$o['answer_id']; break; } }
                                            }
                                            if ($aid !== null) {
                                                foreach (($ansByQ[$qid] ?? []) as $o) { if ((int)$o['answer_id'] === (int)$aid && (int)$o['is_correct'] === 1) { $correct++; break; } }
                                            }
                                        }
                                        $totQ = $totalQ > 0 ? $totalQ : $countQ;
                                        if ($totQ > 0) { return (int)floor(($correct * 100) / $totQ); }
                                    }
                                }
                            } catch (Throwable $__aj) { /* ignore */ }
                            return null;
                        } catch (Throwable $__) { return null; }
                    };
                    // Helper to find a state.session_id if sessions table lacks it
                    $findStateSessionId = function(PDO $pdo, $userId, $examId) use ($condSessionCompleted){
                        try {
                            $sql = "SELECT s.session_id FROM exam_session_states s
                                    WHERE s.user_id = :uid AND s.exam_id = :eid AND ($condSessionCompleted)
                                    ORDER BY s.submitted_at DESC, s.updated_at DESC LIMIT 1";
                            $q = $pdo->prepare($sql);
                            $q->execute([':uid' => $userId, ':eid' => $examId]);
                            $val = $q->fetchColumn();
                            return $val ? (string)$val : null;
                        } catch (Throwable $__) { return null; }
                    };
                    foreach ($rows as $r) {
                        $stored = isset($r['score_percent']) && $r['score_percent'] !== null ? (int)$r['score_percent'] : null;
                        $sessIdVal = $r['session_id'] ?? null;
                        if (($stored === null || $stored === 0)) {
                            if (!$sessIdVal) {
                                $sessIdVal = $findStateSessionId($pdo, $uid, $r['exam_id']);
                            }
                            if ($sessIdVal) {
                                $computed = $computeSessPercent($pdo, $sessIdVal, $r['exam_id']);
                                if ($computed !== null && $computed > 0) { $stored = $computed; }
                            }
                            // Final fallback: use session_states.score_percent for this user+exam if present
                            if ($stored === null || $stored === 0) {
                                try {
                                    $q = $pdo->prepare("SELECT score_percent FROM exam_session_states WHERE user_id = :uid AND exam_id = :eid AND ($condSessionCompleted) ORDER BY submitted_at DESC, updated_at DESC LIMIT 1");
                                    $q->execute([':uid' => $uid, ':eid' => $r['exam_id']]);
                                    $sp = $q->fetchColumn();
                                    if ($sp !== false) {
                                        $sp = (int)$sp;
                                        if ($sp > 0) { $stored = $sp; }
                                    }
                                } catch (Throwable $__) { /* ignore */ }
                            }
                        }
                        $items[] = [
                            'exam_id' => (string)($r['exam_id'] ?? ''),
                            'name' => (string)($r['title'] ?? ''),
                            'course' => null,
                            'date_taken' => isset($r['date_taken']) && $r['date_taken'] ? toManilaIso($r['date_taken']) : null,
                            'score_percent' => $stored,
                            'is_submitted' => true,
                            'available_until' => isset($r['available_until']) ? toManilaIso($r['available_until']) : null,
                        ];
                    }
                }

                // If none in sessions, fallback to session_states
                if (($total ?? 0) === 0 && $hasSessionStates) {
                    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM exam_session_states s WHERE s.user_id = :uid AND ($condSessionCompleted){$stateHiddenCondSql}");
                    $countStmt->execute([':uid' => $uid]);
                    $total = (int)$countStmt->fetchColumn();
                    if ($total > 0) {
                        // Detect if session_states has score_percent column
                        $stateHasScorePercent = in_array('score_percent', $stateCols, true);
                        $selectScore = $stateHasScorePercent ? 's.score_percent AS score_percent' : 'NULL AS score_percent';
                        if ($hasExams && $idCol && $colTitle) {
                            $sql2 = "SELECT s.exam_id AS exam_id, s.session_id AS session_id, s.submitted_at AS date_taken, {$selectScore}, e.{$colTitle} AS title, "
                                   . ($colEnd ? "e.{$colEnd} AS available_until" : "NULL AS available_until") .
" FROM exam_session_states s
                                     LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                                     WHERE s.user_id = :uid AND ($condSessionCompleted){$stateHiddenCondSql}
                                     ORDER BY s.submitted_at DESC, s.updated_at DESC
                                     LIMIT :limit OFFSET :offset";
                        } else {
                            $sql2 = "SELECT s.exam_id AS exam_id, s.session_id AS session_id, s.submitted_at AS date_taken, {$selectScore}
                                     FROM exam_session_states s
                                     WHERE s.user_id = :uid AND ($condSessionCompleted){$stateHiddenCondSql}
                                     ORDER BY s.submitted_at DESC, s.updated_at DESC
                                     LIMIT :limit OFFSET :offset";
                        }
                        $stmt2 = $pdo->prepare($sql2);
                        $stmt2->bindValue(':uid', $uid, PDO::PARAM_INT);
                        $stmt2->bindValue(':limit', $perPage, PDO::PARAM_INT);
                        $stmt2->bindValue(':offset', $offset, PDO::PARAM_INT);
                        $stmt2->execute();
                        $rows2 = $stmt2->fetchAll();
                        // Helper to compute percent from responses if needed
                        $computePercent = function(PDO $pdo, $sessionId, $examId) use ($colExists){
                            return (function() use ($pdo, $sessionId, $examId, $colExists){
                                // Reuse robust strategy from $computeSessPercent
                                $inner = function() use ($pdo, $sessionId, $examId, $colExists){
                                    // Total questions
                                    $totalQ = 0;
                                    try { $t = $pdo->prepare("SELECT COUNT(*) FROM exam_questions WHERE exam_id = :eid"); $t->execute([':eid' => $examId]); $totalQ = (int)$t->fetchColumn(); } catch (Throwable $__) { $totalQ = 0; }
                                    $respSessCol = $colExists($pdo, 'exam_student_responses', 'session_id') ? 'session_id' : ($colExists($pdo, 'exam_student_responses', 'exam_session_id') ? 'exam_session_id' : null);
                                    $respHasIsCorrect = $colExists($pdo, 'exam_student_responses', 'is_correct');
                                    $respHasAnswerId = $colExists($pdo, 'exam_student_responses', 'answer_id');
                                    $respHasQuestionId = $colExists($pdo, 'exam_student_responses', 'question_id');
                                    $ansHasIsCorrect = $colExists($pdo, 'exam_question_answers', 'is_correct');
                                    $stateHasCorrect = $colExists($pdo, 'exam_session_states', 'correct_count');
                                    $stateHasTotal = $colExists($pdo, 'exam_session_states', 'total_questions') || $colExists($pdo, 'exam_session_states', 'questions_total');
                                    $stateTotalCol = $colExists($pdo, 'exam_session_states', 'total_questions') ? 'total_questions' : ($colExists($pdo, 'exam_session_states', 'questions_total') ? 'questions_total' : null);
                                    if ($respSessCol && $respHasIsCorrect) {
                                        if ($totalQ <= 0 && $respHasQuestionId) { $q = $pdo->prepare("SELECT COUNT(DISTINCT question_id) FROM exam_student_responses WHERE {$respSessCol} = :sid"); $q->execute([':sid' => $sessionId]); $totalQ = max($totalQ, (int)$q->fetchColumn()); }
                                        $c = $pdo->prepare("SELECT COUNT(*) FROM exam_student_responses WHERE {$respSessCol} = :sid AND is_correct = 1"); $c->execute([':sid' => $sessionId]); $correct = (int)$c->fetchColumn(); if ($totalQ > 0) return (int)floor(($correct * 100) / $totalQ);
                                    }
                                    if ($respSessCol && $respHasAnswerId && $ansHasIsCorrect) {
                                        if ($totalQ <= 0 && $respHasQuestionId) { $q = $pdo->prepare("SELECT COUNT(DISTINCT question_id) FROM exam_student_responses WHERE {$respSessCol} = :sid"); $q->execute([':sid' => $sessionId]); $totalQ = max($totalQ, (int)$q->fetchColumn()); }
                                        $sql = "SELECT COUNT(*) FROM exam_student_responses r INNER JOIN exam_question_answers a ON a.id = r.answer_id AND a.is_correct = 1 WHERE r.{$respSessCol} = :sid"; $c = $pdo->prepare($sql); $c->execute([':sid' => $sessionId]); $correct = (int)$c->fetchColumn(); if ($totalQ > 0) return (int)floor(($correct * 100) / $totalQ);
                                    }
                                    if ($stateHasCorrect && $stateHasTotal) {
                                        $sql = "SELECT correct_count, {$stateTotalCol} AS totalQ FROM exam_session_states WHERE session_id = :sid ORDER BY submitted_at DESC, updated_at DESC LIMIT 1"; $s = $pdo->prepare($sql); $s->execute([':sid' => $sessionId]); $row = $s->fetch(); $corr = isset($row['correct_count']) ? (int)$row['correct_count'] : 0; $tot = isset($row['totalQ']) ? (int)$row['totalQ'] : 0; if ($tot > 0) return (int)floor(($corr * 100) / $tot);
                                    }
                                    // Strategy 4: answers_json fallback
                                    try {
                                        $sj = $pdo->prepare("SELECT answers_json FROM exam_session_states WHERE session_id = :sid LIMIT 1");
                                        $sj->execute([':sid' => $sessionId]);
                                        $aj = $sj->fetchColumn();
                                        if ($aj) {
                                            $data = json_decode((string)$aj, true);
                                            if (is_array($data)) {
                                                $ansByQ = [];
                                                $alphabet = range('A','Z');
                                                $aStmt = $pdo->prepare("SELECT a.id AS answer_id, a.question_id, a.answer_text AS opt_text, a.is_correct FROM exam_question_answers a JOIN exam_questions q ON q.id = a.question_id WHERE q.exam_id = :eid ORDER BY a.question_id ASC, a.id ASC");
                                                $aStmt->execute([':eid' => $examId]);
                                                $byQ = [];
                                                while ($row = $aStmt->fetch(PDO::FETCH_ASSOC)) { $qid = (int)$row['question_id']; if (!isset($byQ[$qid])) { $byQ[$qid] = []; } $byQ[$qid][] = $row; }
                                                foreach ($byQ as $qid => $rows) {
                                                    $sidForHash = (string)$sessionId;
                                                    usort($rows, function($a, $b) use ($sidForHash) { $ha = substr(sha1($sidForHash . '|' . $a['answer_id']), 0, 8); $hb = substr(sha1($sidForHash . '|' . $b['answer_id']), 0, 8); if ($ha === $hb) return 0; return ($ha < $hb) ? -1 : 1; });
                                                    $i = 0; $ansByQ[$qid] = [];
                                                    foreach ($rows as $r) { $optKey = $alphabet[$i] ?? (string)($i+1); $i++; $ansByQ[$qid][] = ['answer_id'=>(int)$r['answer_id'],'opt_key'=>$optKey,'is_correct'=>(int)($r['is_correct'] ?? 0)]; }
                                                }
                                                $correct = 0; $countQ = 0;
                                                foreach ($data as $key => $val) {
                                                    $qid = is_numeric($key) ? (int)$key : (isset($val['questionId']) ? (int)$val['questionId'] : null);
                                                    if ($qid === null) continue; $countQ++;
                                                    $aid = null;
                                                    if (isset($val['answerId'])) { $aid = is_null($val['answerId']) ? null : (int)$val['answerId']; }
                                                    elseif (isset($val['selectedAnswerId'])) { $aid = is_null($val['selectedAnswerId']) ? null : (int)$val['selectedAnswerId']; }
                                                    elseif (isset($val['value']) && is_numeric($val['value'])) { $aid = (int)$val['value']; }
                                                    elseif (isset($val['answer']) && is_array($val['answer']) && !empty($val['answer'])) { $letter = (string)$val['answer'][0]; foreach (($ansByQ[$qid] ?? []) as $o) { if ((string)$o['opt_key'] === $letter) { $aid = (int)$o['answer_id']; break; } } }
                                                    if ($aid !== null) { foreach (($ansByQ[$qid] ?? []) as $o) { if ((int)$o['answer_id'] === (int)$aid && (int)$o['is_correct'] === 1) { $correct++; break; } } }
                                                }
                                                $totQ = $totalQ > 0 ? $totalQ : $countQ; if ($totQ > 0) return (int)floor(($correct * 100) / $totQ);
                                            }
                                        }
                                    } catch (Throwable $__aj) { /* ignore */ }
                                    return null;
                                };
                                try { return $inner(); } catch (Throwable $__) { return null; }
                            })();
                        };
                        foreach ($rows2 as $r2) {
                            $pct = isset($r2['score_percent']) ? (int)$r2['score_percent'] : null;
                            if (($pct === null || $pct === 0) && !empty($r2['session_id'])) {
                                $calc = $computePercent($pdo, $r2['session_id'], $r2['exam_id']);
                                if ($calc !== null && $calc > 0) { $pct = $calc; }
                            }
                            $items[] = [
                                'exam_id' => (string)($r2['exam_id'] ?? ''),
                                'name' => (string)($r2['title'] ?? ''),
                                'course' => null,
                                'date_taken' => isset($r2['date_taken']) ? date('c', strtotime($r2['date_taken'])) : null,
                                'score_percent' => $pct,
                                'is_submitted' => true,
                                'available_until' => isset($r2['available_until']) ? toManilaIso($r2['available_until']) : null,
                            ];
                        }
                    }

                    // Compute class_average and percentile per exam
                    try {
                        $examIds = array_values(array_unique(array_filter(array_map(fn($x) => (string)($x['exam_id'] ?? ''), $items))));
                        if (!empty($examIds)) {
                            $scoresByExam = [];
                            // Prefer exam_sessions if score column exists
                            if ($hasSessions && $sessScoreCol) {
                                $in = implode(',', array_fill(0, count($examIds), '?'));
                                $q = $pdo->prepare("SELECT s.exam_id, CAST(s.{$sessScoreCol} AS DECIMAL(5,2)) AS s
                                                    FROM exam_sessions s
                                                    WHERE s.exam_id IN ($in) AND {$sessCondCompleted}{$hiddenCondSql} AND s.{$sessScoreCol} IS NOT NULL");
                                foreach ($examIds as $i => $v) { $q->bindValue($i+1, $v, PDO::PARAM_STR); }
                                $q->execute();
                                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
                                    $eid = (string)$row['exam_id'];
                                    $val = $row['s'];
                                    if ($val === null) continue;
                                    if (!isset($scoresByExam[$eid])) $scoresByExam[$eid] = [];
                                    $scoresByExam[$eid][] = (float)$val;
                                }
                            }
                            // Fallback to exam_session_states if needed or empty
                            if (empty($scoresByExam) && $hasSessionStates) {
                                $in = implode(',', array_fill(0, count($examIds), '?'));
                                $q = $pdo->prepare("SELECT s.exam_id, s.score_percent AS s
                                                    FROM exam_session_states s
                                                    WHERE s.exam_id IN ($in) AND ($condSessionCompleted){$stateHiddenCondSql} AND s.score_percent IS NOT NULL");
                                foreach ($examIds as $i => $v) { $q->bindValue($i+1, $v, PDO::PARAM_STR); }
                                $q->execute();
                                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
                                    $eid = (string)$row['exam_id'];
                                    $val = $row['s'];
                                    if ($val === null) continue;
                                    if (!isset($scoresByExam[$eid])) $scoresByExam[$eid] = [];
                                    $scoresByExam[$eid][] = (float)$val;
                                }
                            }

                            // Prepare quick lookups for class avg and percentile
                            $classAvg = [];
                            $sortedScores = [];
                            foreach ($scoresByExam as $eid => $arr) {
                                if (empty($arr)) continue;
                                $classAvg[$eid] = (int)round(array_sum($arr) / max(1, count($arr)));
                                sort($arr, SORT_NUMERIC); // ascending
                                $sortedScores[$eid] = $arr;
                            }

                            // Attach metrics per item
                            foreach ($items as $ix => $it) {
                                $eid = (string)($it['exam_id'] ?? '');
                                if ($eid === '') continue;
                                if (isset($classAvg[$eid])) { $items[$ix]['class_average'] = $classAvg[$eid]; }
                                // Percentile requires student's score
                                $stuScore = $it['score_percent'] ?? null;
                                if ($stuScore !== null && isset($sortedScores[$eid])) {
                                    $arr = $sortedScores[$eid];
                                    $n = count($arr);
                                    if ($n > 0) {
                                        // Nearest-rank percentile: rank = #scores <= student's score
                                        $rank = 0;
                                        // Binary search upper bound for stuScore
                                        $lo = 0; $hi = $n; // [lo, hi)
                                        while ($lo < $hi) {
                                            $mid = intdiv($lo + $hi, 2);
                                            if ($arr[$mid] <= (float)$stuScore) { $lo = $mid + 1; } else { $hi = $mid; }
                                        }
                                        $rank = $lo; // count of <=
                                        $pct = (int)ceil(($rank * 100) / max(1, $n));
                                        if ($pct < 1) $pct = 1; if ($pct > 100) $pct = 100;
                                        $items[$ix]['percentile'] = $pct;
                                    }
                                }
                            }
                            // Replace items in payload after enrichment
                            $payload['items'] = $items;
                        }
                    } catch (Throwable $_enrichErr) {
                        // ignore enrichment errors; keep base payload
                    }

                    // Summary for the student's visible rows
                    $scores = array_values(array_filter(array_map(fn($x) => $x['score_percent'] ?? null, $items), fn($v) => $v !== null));
                    if (!empty($scores)) {
                        $payload['summary'] = [
                            'totalExams' => $total,
                            'averageScore' => (int)round(array_sum($scores) / max(1, count($scores))),
                            'highestScore' => (int)max($scores),
                            'completionRate' => 100
                        ];
                    }
                }
                $emit($payload, 200);
            } elseif ($hasSessionStates) {
                // Fallback: exam_session_states
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM exam_session_states s WHERE s.user_id = :uid AND ($condSessionCompleted){$stateHiddenCondSql}");
                $countStmt->execute([':uid' => $uid]);
                $total = (int)$countStmt->fetchColumn();

                // Detect if session_states has score_percent column
                $stateHasScorePercent = in_array('score_percent', $stateCols, true);
                $selectScore2 = $stateHasScorePercent ? 's.score_percent AS score_percent' : 'NULL AS score_percent';
                if ($hasExams && $idCol && $colTitle) {
                    $sql = "SELECT s.exam_id AS exam_id, s.session_id AS session_id, s.submitted_at AS date_taken, {$selectScore2}, e.{$colTitle} AS title
                            FROM exam_session_states s
                            LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                            WHERE s.user_id = :uid AND ($condSessionCompleted){$stateHiddenCondSql}
                            ORDER BY s.submitted_at DESC, s.updated_at DESC
                            LIMIT :limit OFFSET :offset";
                } else {
                    $sql = "SELECT s.exam_id AS exam_id, s.session_id AS session_id, s.submitted_at AS date_taken, {$selectScore2}
                            FROM exam_session_states s
                            WHERE s.user_id = :uid AND ($condSessionCompleted){$stateHiddenCondSql}
                            ORDER BY s.submitted_at DESC, s.updated_at DESC
                            LIMIT :limit OFFSET :offset";
                }
                $stmt = $pdo->prepare($sql);
                // $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);
                $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll();
                // Helper to compute percent from responses if needed
                $computePercent2 = function(PDO $pdo, $sessionId, $examId) use ($colExists){
                    return (function() use ($pdo, $sessionId, $examId, $colExists){
                        $totalQ = 0;
                        try { $t = $pdo->prepare("SELECT COUNT(*) FROM exam_questions WHERE exam_id = :eid"); $t->execute([':eid' => $examId]); $totalQ = (int)$t->fetchColumn(); } catch (Throwable $__) { $totalQ = 0; }
                        $respSessCol = $colExists($pdo, 'exam_student_responses', 'session_id') ? 'session_id' : ($colExists($pdo, 'exam_student_responses', 'exam_session_id') ? 'exam_session_id' : null);
                        $respHasIsCorrect = $colExists($pdo, 'exam_student_responses', 'is_correct');
                        $respHasAnswerId = $colExists($pdo, 'exam_student_responses', 'answer_id');
                        $respHasQuestionId = $colExists($pdo, 'exam_student_responses', 'question_id');
                        $ansHasIsCorrect = $colExists($pdo, 'exam_question_answers', 'is_correct');
                        $stateHasCorrect = $colExists($pdo, 'exam_session_states', 'correct_count');
                        $stateHasTotal = $colExists($pdo, 'exam_session_states', 'total_questions') || $colExists($pdo, 'exam_session_states', 'questions_total');
                        $stateTotalCol = $colExists($pdo, 'exam_session_states', 'total_questions') ? 'total_questions' : ($colExists($pdo, 'exam_session_states', 'questions_total') ? 'questions_total' : null);
                        if ($respSessCol && $respHasIsCorrect) {
                            if ($totalQ <= 0 && $respHasQuestionId) { $q = $pdo->prepare("SELECT COUNT(DISTINCT question_id) FROM exam_student_responses WHERE {$respSessCol} = :sid"); $q->execute([':sid' => $sessionId]); $totalQ = max($totalQ, (int)$q->fetchColumn()); }
                            $c = $pdo->prepare("SELECT COUNT(*) FROM exam_student_responses WHERE {$respSessCol} = :sid AND is_correct = 1"); $c->execute([':sid' => $sessionId]); $correct = (int)$c->fetchColumn(); if ($totalQ > 0) return (int)floor(($correct * 100) / $totalQ);
                        }
                        if ($respSessCol && $respHasAnswerId && $ansHasIsCorrect) {
                            if ($totalQ <= 0 && $respHasQuestionId) { $q = $pdo->prepare("SELECT COUNT(DISTINCT question_id) FROM exam_student_responses WHERE {$respSessCol} = :sid"); $q->execute([':sid' => $sessionId]); $totalQ = max($totalQ, (int)$q->fetchColumn()); }
                            $sql = "SELECT COUNT(*) FROM exam_student_responses r INNER JOIN exam_question_answers a ON a.id = r.answer_id AND a.is_correct = 1 WHERE r.{$respSessCol} = :sid"; $c = $pdo->prepare($sql); $c->execute([':sid' => $sessionId]); $correct = (int)$c->fetchColumn(); if ($totalQ > 0) return (int)floor(($correct * 100) / $totalQ);
                        }
                        if ($stateHasCorrect && $stateHasTotal) {
                            $sql = "SELECT correct_count, {$stateTotalCol} AS totalQ FROM exam_session_states WHERE session_id = :sid ORDER BY submitted_at DESC, updated_at DESC LIMIT 1"; $s = $pdo->prepare($sql); $s->execute([':sid' => $sessionId]); $row = $s->fetch(); $corr = isset($row['correct_count']) ? (int)$row['correct_count'] : 0; $tot = isset($row['totalQ']) ? (int)$row['totalQ'] : 0; if ($tot > 0) return (int)floor(($corr * 100) / $tot);
                        }
                        // Strategy 4: answers_json fallback
                        try {
                            $sj = $pdo->prepare("SELECT answers_json FROM exam_session_states WHERE session_id = :sid LIMIT 1");
                            $sj->execute([':sid' => $sessionId]);
                            $aj = $sj->fetchColumn();
                            if ($aj) {
                                $data = json_decode((string)$aj, true);
                                if (is_array($data)) {
                                    $ansByQ = [];
                                    $alphabet = range('A','Z');
                                    $aStmt = $pdo->prepare("SELECT a.id AS answer_id, a.question_id, a.answer_text AS opt_text, a.is_correct FROM exam_question_answers a JOIN exam_questions q ON q.id = a.question_id WHERE q.exam_id = :eid ORDER BY a.question_id ASC, a.id ASC");
                                    $aStmt->execute([':eid' => $examId]);
                                    $byQ = [];
                                    while ($row = $aStmt->fetch(PDO::FETCH_ASSOC)) { $qid = (int)$row['question_id']; if (!isset($byQ[$qid])) { $byQ[$qid] = []; } $byQ[$qid][] = $row; }
                                    foreach ($byQ as $qid => $rows) {
                                        $sidForHash = (string)$sessionId;
                                        usort($rows, function($a, $b) use ($sidForHash) { $ha = substr(sha1($sidForHash . '|' . $a['answer_id']), 0, 8); $hb = substr(sha1($sidForHash . '|' . $b['answer_id']), 0, 8); if ($ha === $hb) return 0; return ($ha < $hb) ? -1 : 1; });
                                        $i = 0; $ansByQ[$qid] = [];
                                        foreach ($rows as $r) { $optKey = $alphabet[$i] ?? (string)($i+1); $i++; $ansByQ[$qid][] = ['answer_id'=>(int)$r['answer_id'],'opt_key'=>$optKey,'is_correct'=>(int)($r['is_correct'] ?? 0)]; }
                                    }
                                    $correct = 0; $countQ = 0;
                                    foreach ($data as $key => $val) {
                                        $qid = is_numeric($key) ? (int)$key : (isset($val['questionId']) ? (int)$val['questionId'] : null);
                                        if ($qid === null) continue; $countQ++;
                                        $aid = null;
                                        if (isset($val['answerId'])) { $aid = is_null($val['answerId']) ? null : (int)$val['answerId']; }
                                        elseif (isset($val['selectedAnswerId'])) { $aid = is_null($val['selectedAnswerId']) ? null : (int)$val['selectedAnswerId']; }
                                        elseif (isset($val['value']) && is_numeric($val['value'])) { $aid = (int)$val['value']; }
                                        elseif (isset($val['answer']) && is_array($val['answer']) && !empty($val['answer'])) { $letter = (string)$val['answer'][0]; foreach (($ansByQ[$qid] ?? []) as $o) { if ((string)$o['opt_key'] === $letter) { $aid = (int)$o['answer_id']; break; } } }
                                        if ($aid !== null) { foreach (($ansByQ[$qid] ?? []) as $o) { if ((int)$o['answer_id'] === (int)$aid && (int)$o['is_correct'] === 1) { $correct++; break; } } }
                                    }
                                    $totQ = $totalQ > 0 ? $totalQ : $countQ; if ($totQ > 0) return (int)floor(($correct * 100) / $totQ);
                                }
                            }
                        } catch (Throwable $__aj) { /* ignore */ }
                        return null;
                    })();
                };
                foreach ($rows as $r) {
                    $pct = isset($r['score_percent']) ? (int)$r['score_percent'] : null;
                    if (($pct === null || $pct === 0) && !empty($r['session_id'])) {
                        $calc = $computePercent2($pdo, $r['session_id'], $r['exam_id']);
                        if ($calc !== null && $calc > 0) { $pct = $calc; }
                    }
                    $items[] = [
                        'exam_id' => (string)($r['exam_id'] ?? ''),
                        'name' => (string)($r['title'] ?? ''),
                        'course' => null,
                        'date_taken' => isset($r['date_taken']) ? toManilaIso($r['date_taken']) : null,
                        'score_percent' => $pct,
                        'is_submitted' => true,
                    ];
                }
                $emit([
                    'success' => true,
                    'type' => $type,
                    'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
                    'items' => $items,
                    'mode' => 'db'
                ], 200);

            } else {
                // No sessions info available
                $emit([
                    'success' => true,
                    'type' => $type,
                    'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => 0],
                    'items' => [],
                    'mode' => 'db-no-sessions'
                ], 200);
            }
        } elseif ($type === 'results') {
            // Results: Return completed exams with scores and result availability
            $items = [];
            $total = 0;
            
            if ($hasSessions && $sessStudentCol) {
                // Count total completed exams (not hidden)
                $hiddenCondSql = $sessHasHidden ? " AND (s.hidden IS NULL OR s.hidden = 0)" : "";
                $sectionFilterSql = $sectionFilter > 0 ? " AND e.section_id = " . (int)$sectionFilter : '';

                if ($hasExams && $idCol && $colTitle) {
                    $totalSql = "SELECT COUNT(*) FROM exam_sessions s LEFT JOIN exams e ON e.{$idCol} = s.exam_id WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}{$sectionFilterSql}";
                    $totalStmt = $pdo->prepare($totalSql);
                    $totalStmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                    $totalStmt->execute();
                    $total = (int)$totalStmt->fetchColumn();
                    
                    // Fetch completed exams with details
                    $dateCol = $sessHasCompletedAt ? 'completed_at' : ($sessHasStatus ? 'updated_at' : null);
                    $scoreCol = $sessScoreCol; // may be null
                    $sessIdSelect = $sessHasSessionId ? 's.session_id AS session_id' : ($sessHasId ? 's.id AS session_id' : "NULL AS session_id");

                    $sql = "SELECT s.exam_id AS exam_id, "
                         . ($dateCol ? "s.{$dateCol} AS completed_at, " : "NULL AS completed_at, ")
                         . ($scoreCol ? "s.{$scoreCol} AS score, " : "NULL AS score, ")
                         . $sessIdSelect . ", e.{$colTitle} AS title, "
                         . ($colEnd ? "e.{$colEnd} AS available_until, " : "NULL AS available_until, ")
                         . ($colDur ? "e.{$colDur} AS duration, " : "NULL AS duration, ")
                         . "NULL AS course_code, NULL AS class_average, NULL AS percentile
                           FROM exam_sessions s
                           LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                           WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}{$sectionFilterSql}
                           ORDER BY " . ($dateCol ? "s.{$dateCol} DESC" : "s.updated_at DESC") . "
                           LIMIT :limit OFFSET :offset";
                } else {
                    $totalSql = "SELECT COUNT(*) FROM exam_sessions s WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}";
                    $totalStmt = $pdo->prepare($totalSql);
                    $totalStmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                    $totalStmt->execute();
                    $total = (int)$totalStmt->fetchColumn();
                    
                    // Fetch completed exams with details
                    $dateCol = $sessHasCompletedAt ? 'completed_at' : ($sessHasStatus ? 'updated_at' : null);
                    $scoreCol = $sessScoreCol; // may be null
                    $sessIdSelect = $sessHasSessionId ? 's.session_id AS session_id' : ($sessHasId ? 's.id AS session_id' : "NULL AS session_id");

                    $sql = "SELECT s.exam_id AS exam_id, "
                         . ($dateCol ? "s.{$dateCol} AS completed_at, " : "NULL AS completed_at, ")
                         . ($scoreCol ? "s.{$scoreCol} AS score, " : "NULL AS score, ")
                         . $sessIdSelect . ", NULL AS title, NULL AS available_until, NULL AS duration, NULL AS course_code, NULL AS class_average, NULL AS percentile
                           FROM exam_sessions s
                           WHERE s.{$sessStudentCol} = :uid AND {$sessCondCompleted}{$hiddenCondSql}
                           ORDER BY " . ($dateCol ? "s.{$dateCol} DESC" : "s.updated_at DESC") . "
                           LIMIT :limit OFFSET :offset";
                }
                
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Helper to compute score if missing
                $colExists = function(PDO $pdo, string $table, string $column): bool {
                    try { $like = $pdo->quote($column); $sql = "SHOW COLUMNS FROM `{$table}` LIKE {$like}"; return (bool)$pdo->query($sql)->fetch(); } catch (Throwable $__) { return false; }
                };
                
                $computeSessPercent = function(PDO $pdo, $sessionId, $examId) use ($colExists, $condSessionCompleted, $uid){
                    try {
                        // Try session_states first
                        $stateHasCorrect = $colExists($pdo, 'exam_session_states', 'correct_count');
                        $stateHasTotal = $colExists($pdo, 'exam_session_states', 'total_questions') || $colExists($pdo, 'exam_session_states', 'questions_total');
                        $stateTotalCol = $colExists($pdo, 'exam_session_states', 'total_questions') ? 'total_questions' : ($colExists($pdo, 'exam_session_states', 'questions_total') ? 'questions_total' : null);
                        
                        if ($stateHasCorrect && $stateHasTotal && $sessionId) {
                            $sql = "SELECT correct_count, {$stateTotalCol} AS totalQ FROM exam_session_states WHERE session_id = :sid ORDER BY submitted_at DESC, updated_at DESC LIMIT 1";
                            $s = $pdo->prepare($sql);
                            $s->execute([':sid' => $sessionId]);
                            $row = $s->fetch();
                            $corr = isset($row['correct_count']) ? (int)$row['correct_count'] : 0;
                            $tot = isset($row['totalQ']) ? (int)$row['totalQ'] : 0;
                            if ($tot > 0) return (int)floor(($corr * 100) / $tot);
                        }
                        
                        // Fallback to session_states.score_percent
                        if ($sessionId || $examId) {
                            $q = $pdo->prepare("SELECT score_percent FROM exam_session_states WHERE " . ($sessionId ? "session_id = :sid" : "user_id = :uid AND exam_id = :eid AND ($condSessionCompleted)") . " ORDER BY submitted_at DESC, updated_at DESC LIMIT 1");
                            if ($sessionId) {
                                $q->execute([':sid' => $sessionId]);
                            } else {
                                $q->execute([':uid' => $uid, ':eid' => $examId]);
                            }
                            $sp = $q->fetchColumn();
                            if ($sp !== false && (int)$sp > 0) return (int)$sp;
                        }
                        
                        return null;
                    } catch (Throwable $__) { return null; }
                };
                
                foreach ($rows as $r) {
                    $score = isset($r['score']) && $r['score'] !== null ? (int)$r['score'] : null;
                    $sessIdVal = $r['session_id'] ?? null;
                    
                    // Compute score if missing
                    if ($score === null || $score === 0) {
                        $computed = $computeSessPercent($pdo, $sessIdVal, $r['exam_id']);
                        if ($computed !== null && $computed > 0) {
                            $score = $computed;
                        }
                    }
                    
                    // Determine if results can be viewed (after exam window closes)
                    $canViewDetails = true;
                    if (!empty($r['available_until'])) {
                        try {
                            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
                            $until = new DateTimeImmutable($r['available_until'], new DateTimeZone('Asia/Manila'));
                            $canViewDetails = $now >= $until;
                        } catch (Throwable $__) {
                            $canViewDetails = true; // Default to allowing view if date parsing fails
                        }
                    }
                    
                    $items[] = [
                        'id' => (string)($r['exam_id'] ?? ''),
                        'exam_id' => (string)($r['exam_id'] ?? ''),
                        'title' => (string)($r['title'] ?? 'Untitled Exam'),
                        'course_code' => $r['course_code'] ?? null,
                        'completed_at' => isset($r['completed_at']) && $r['completed_at'] ? toManilaIso($r['completed_at']) : null,
                        'score' => $score,
                        'class_average' => $r['class_average'] ?? null,
                        'percentile' => $r['percentile'] ?? null,
                        'duration' => isset($r['duration']) ? (int)$r['duration'] : null,
                        'can_view_details' => $canViewDetails,
                        'available_until' => isset($r['available_until']) && $r['available_until'] ? toManilaIso($r['available_until']) : null
                    ];
                }
            }
            
            // Emit results response
            $emit([
                'success' => true,
                'type' => $type,
                'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
                'items' => $items,
                'mode' => $hasSessions ? 'db-results' : 'db-no-sessions'
            ], 200);
        }

        // If exams table is missing, provide a synthetic Demo for Available; Upcoming empty.
        if (!$hasExams) {
            if ($type === 'available') {
                // If session_states exists and demo already submitted by this user, do not show demo in Available
                if ($hasSessionStates && $pdo) {
                    try {
                        $chk = $pdo->prepare("SELECT 1 FROM exam_session_states WHERE user_id = :uid AND exam_id = 'demo' AND (status='submitted' OR submitted_at IS NOT NULL) LIMIT 1");
                        $chk->execute([':uid' => $uid]);
                        if ($chk->fetchColumn()) {
                            $emit([
                                'success' => true,
                                'type' => $type,
                                'pagination' => ['page' => 1, 'per_page' => 1, 'total' => 0],
                                'items' => [],
                                'mode' => 'db-no-exams-demo-hidden'
                            ], 200);
                        }
                    } catch (Throwable $__) { /* ignore; fall back to show demo */ }
                }
                $demo = [[
                    'exam_id' => 'demo',
                    'name' => 'Demo Examination',
                    'course' => 'General Science',
                    'section_id' => null,
                    'section_name' => null,
                    'section_code' => null,
                    'faculty_id' => null,
                    'faculty_name' => null,
                    'available_from' => toManilaIso(date('Y-m-d H:i:s', strtotime('-10 minutes'))),
                    'available_until' => toManilaIso(date('Y-m-d H:i:s', strtotime('+1 day'))),
                    'duration_minutes' => 30,
                    'questions_count' => 10,
                    'status' => 'Available Now',
                    'status_badge' => 'success',
                ]];
                $emit([
                    'success' => true,
                    'type' => $type,
                    'pagination' => ['page' => 1, 'per_page' => 1, 'total' => 1],
                    'items' => $demo,
                    'mode' => 'db-no-exams-demo'
                ], 200);
            } else {
                $emit([
                    'success' => true,
                    'type' => $type,
                    'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => 0],
                    'items' => [],
                    'mode' => 'db-no-exams'
                ], 200);
            }
        }

        // Count total for available/upcoming/missed (excluding already submitted if session_states exist)
        if (in_array($type, ['available','missed','upcoming'], true) && $hasSessionStates) {
            $condExcl = ($type === 'available' || $type === 'upcoming') ? $condSessionUnavailable : $condSessionCompleted;
            $countSql = "SELECT COUNT(*) FROM exams e WHERE {$where} AND NOT EXISTS (
                            SELECT 1 FROM exam_session_states s
                            WHERE s.user_id = {$uid} AND s.exam_id = e.{$idCol}
                              AND ($condExcl)
                         )";
            $countStmt = $pdo->prepare($countSql);
            // $countStmt->bindValue(':uid', $uid, PDO::PARAM_INT);
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();
        } else {
            $countSql = "SELECT COUNT(*) FROM exams WHERE {$where}";
            $total = (int)$pdo->query($countSql)->fetchColumn();
        }

        $selects = ["e.{$idCol} AS id"]; 
        if ($colTitle) { $selects[] = "e.{$colTitle} AS title"; }
        if ($colStart) { $selects[] = "e.{$colStart} AS start_time"; }
        if ($colEnd)   { $selects[] = "e.{$colEnd} AS end_time"; }
        if ($colDur)   { $selects[] = "e.{$colDur} AS duration_minutes"; }
        // Include policy columns when present
        if ($colRequireFs) { $selects[] = "e.{$colRequireFs} AS require_fullscreen"; }
        if ($colMaxViol)   { $selects[] = "e.{$colMaxViol} AS max_violations"; }
        if ($colAllowCopy) { $selects[] = "e.{$colAllowCopy} AS allow_copy"; }
        if ($colAutoExit)  { $selects[] = "e.{$colAutoExit} AS auto_submit_on_exit"; }
        if ($colRequireWebcam) { $selects[] = "e.{$colRequireWebcam} AS require_webcam"; }
        if ($colSectionId) {
            $selects[] = "e.{$colSectionId} AS section_id";
            $selects[] = "sec.name AS section_name";
            $selects[] = "sec.code AS section_code";
        }
        if ($colFacultyId) {
            $selects[] = "e.{$colFacultyId} AS faculty_id";
        }
        if ($colCreatedById) {
            $selects[] = "e.{$colCreatedById} AS created_by_id";
        }
        $facultyNameExprs = [];
        if ($colFacultyId) {
            $facultyNameExprs[] = "NULLIF(TRIM(CONCAT(COALESCE(fu.first_name,''),' ',COALESCE(fu.last_name,''))), '')";
        }
        $creatorAlias = null;
        if ($colCreatedById) {
            $creatorAlias = ($colFacultyId && $colFacultyId === $colCreatedById) ? 'fu' : 'cu';
            $facultyNameExprs[] = "NULLIF(TRIM(CONCAT(COALESCE({$creatorAlias}.first_name,''),' ',COALESCE({$creatorAlias}.last_name,''))), '')";
        }
        
        // Include faculty from section_faculty assignments
        if ($tableExists('section_faculty') && $tableExists('users')) {
            $selects[] = "sf.faculty_id AS assigned_faculty_id";
            $selects[] = "NULLIF(TRIM(CONCAT(COALESCE(sfu.first_name,''),' ',COALESCE(sfu.last_name,''))), '') AS assigned_faculty_name";
            if ($tableExists('courses')) {
                $selects[] = "sf.course_id AS assigned_subject_id";
                $selects[] = "c.course_name AS assigned_subject_name";
                $selects[] = "c.course_code AS assigned_subject_code";
            } else {
                $selects[] = "NULL AS assigned_subject_id";
                $selects[] = "NULL AS assigned_subject_name";
                $selects[] = "NULL AS assigned_subject_code";
            }
        }
        
        if (!empty($facultyNameExprs)) {
            $selects[] = 'COALESCE(' . implode(', ', $facultyNameExprs) . ') AS faculty_name';
        }
        
        $joins = '';
        // Join session state to detect terminated status
        if (in_array($type, ['available','missed'], true)) {
            if ($hasSessionStates) {
                $selects[] = "ess.status AS user_session_status";
                $joins .= " LEFT JOIN exam_session_states ess ON ess.exam_id = e.{$idCol} AND ess.user_id = {$uid}";
            }
            if ($hasSessions && $sessStudentCol && $sessHasStatus) {
                $selects[] = "es_sess.status AS user_session_status_sess";
                $joins .= " LEFT JOIN exam_sessions es_sess ON es_sess.exam_id = e.{$idCol} AND es_sess.{$sessStudentCol} = {$uid}";
            }
        }
        
        if ($colSectionId) { $joins .= " LEFT JOIN sections sec ON sec.id = e.{$colSectionId}"; }
        if ($colFacultyId) { $joins .= " LEFT JOIN users fu ON fu.id = e.{$colFacultyId}"; }
        if ($colCreatedById && $creatorAlias === 'cu') { $joins .= " LEFT JOIN users cu ON cu.id = e.{$colCreatedById}"; }
        
        // Join section_faculty to get assigned faculty from Courses & Enrollment
        if ($tableExists('section_faculty') && $tableExists('users') && $colSectionId) {
            $joins .= " LEFT JOIN section_faculty sf ON sf.section_id = e.{$colSectionId} AND sf.status = 'active'";
            $joins .= " LEFT JOIN users sfu ON sfu.id = sf.faculty_id";
            if ($tableExists('courses')) {
                $joins .= " LEFT JOIN courses c ON c.id = sf.course_id";
            }
        }
        // List query with exclusion of already-submitted
        if (in_array($type, ['available','missed','upcoming'], true) && $hasSessionStates) {
            $condExcl = ($type === 'available' || $type === 'upcoming') ? $condSessionUnavailable : $condSessionCompleted;
            $sql = "SELECT ".implode(', ', $selects)." FROM exams e{$joins}
                    WHERE {$where} AND NOT EXISTS (
                        SELECT 1 FROM exam_session_states s
                        WHERE s.user_id = {$uid} AND s.exam_id = e.{$idCol}
                          AND ($condExcl)
                    )
                    ORDER BY ".($colStart ? "e.{$colStart}" : "e.{$idCol}")." ASC LIMIT :limit OFFSET :offset";
        } else {
            $sql = "SELECT ".implode(', ', $selects)." FROM exams e{$joins} WHERE {$where} ORDER BY ".($colStart ? "e.{$colStart}" : "e.{$idCol}")." ASC LIMIT :limit OFFSET :offset";
        }
        
        // DEBUG LOGGING
        file_put_contents(__DIR__ . '/../../../logs/debug_sql_exams.log', 
             "SQL PREPARE:\n$sql\nParams: uid=$uid, type=$type\n", 
             FILE_APPEND
        );

        $stmt = $pdo->prepare($sql);
        if (in_array($type, ['available','missed','upcoming'], true) && $hasSessionStates) {
            // $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);
             // file_put_contents(__DIR__ . '/../../../logs/debug_sql_exams.log', "Bound :uid\n", FILE_APPEND);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        // Preload question counts. Prefer assignment table, fallback to legacy exam_questions.
        $countsById = [];
        try {
            if (!empty($rows)) {
                $ids = array_values(array_unique(array_map(fn($rr) => (string)$rr['id'], $rows)));
                if (!empty($ids)) {
                    $in = implode(',', array_fill(0, count($ids), '?'));
                    if ($tableExists('exam_question_assignments')) {
                        $q = $pdo->prepare("SELECT exam_id, COUNT(*) AS c FROM exam_question_assignments WHERE exam_id IN ($in) GROUP BY exam_id");
                        foreach ($ids as $i => $val) { $q->bindValue($i+1, $val, PDO::PARAM_STR); }
                        $q->execute();
                        foreach ($q->fetchAll() as $rowc) {
                            $countsById[(string)$rowc['exam_id']] = (int)$rowc['c'];
                        }
                    }
                    if (empty($countsById) && $tableExists('exam_questions')) {
                        $q = $pdo->prepare("SELECT exam_id, COUNT(*) AS c FROM exam_questions WHERE exam_id IN ($in) GROUP BY exam_id");
                        foreach ($ids as $i => $val) { $q->bindValue($i+1, $val, PDO::PARAM_STR); }
                        $q->execute();
                        foreach ($q->fetchAll() as $rowc) {
                            $countsById[(string)$rowc['exam_id']] = (int)$rowc['c'];
                        }
                    }
                }
            }
        } catch (Throwable $__) { /* ignore */ }
        foreach ($rows as $r) {
            // Skip paused adaptive levels in Available list
            if ($type === 'available' && !empty($pausedExamIds)) {
                $rid = (string)$r['id'];
                if (in_array($rid, $pausedExamIds, true)) { continue; }
            }
            // --- Determine status, badge & countdown ---
            $nowTs = time();
            $stTs = !empty($r['start_time']) ? strtotime($r['start_time']) : null;
            $etTs = !empty($r['end_time']) ? strtotime($r['end_time']) : null;
            $status = 'Scheduled';
            $badge  = 'primary';
            if ($stTs !== null && $etTs !== null) {
                if ($nowTs >= $stTs && $nowTs <= $etTs) {
                    $status = 'Open';
                    $badge  = 'success';
                } elseif ($nowTs < $stTs) {
                    $status = 'Upcoming';
                    $badge  = 'info';
                } else {
                    $status = 'Missed';
                    $badge  = 'danger';
                }
            }
            
            // Override if terminated
            if (isset($r['user_session_status']) && $r['user_session_status'] === 'terminated') {
                $status = 'Terminated';
                $badge  = 'dark';
            }
            
            if ($type === 'completed') {
                $status = 'Completed';
                $badge  = 'secondary';
            }
            $remainingSeconds = null;
            if ($status === 'Open' || $status === 'Upcoming') {
                $remainingSeconds = ($etTs ?? 0) - $nowTs;
                if ($remainingSeconds < 0) { $remainingSeconds = 0; }
            }
            $rid = (string)$r['id'];
            $items[] = [
                // Always include both keys for compatibility
                'exam_id' => $rid,
                'id'      => $rid,
                'name' => (string)($r['title'] ?? ''),
                'course' => null,
                'available_from' => isset($r['start_time']) ? toManilaIso($r['start_time']) : null,
                'available_until' => isset($r['end_time']) ? toManilaIso($r['end_time']) : null,
                'duration_minutes' => isset($r['duration_minutes']) ? (int)$r['duration_minutes'] : null,
                'questions_count' => $countsById[$rid] ?? null,
                'status' => $status,
                'remaining_seconds'=> $remainingSeconds,
                'start_local'      => isset($r['start_time']) ? toManilaIso($r['start_time']) : null,
                'end_local'        => isset($r['end_time']) ? toManilaIso($r['end_time']) : null,
                'status_badge'     => $badge,
                // Exam policy flags (defaults; can be overridden by schema in future)
                'require_fullscreen'  => isset($r['require_fullscreen']) ? (bool)$r['require_fullscreen'] : true,
                'max_violations'      => isset($r['max_violations']) ? (int)$r['max_violations'] : 3,
                'allow_copy'          => isset($r['allow_copy']) ? (bool)$r['allow_copy'] : false,
                'auto_submit_on_exit' => isset($r['auto_submit_on_exit']) ? (bool)$r['auto_submit_on_exit'] : false,
                'require_webcam'      => isset($r['require_webcam']) ? (bool)$r['require_webcam'] : false,
                'section_id'         => isset($r['section_id']) ? (int)$r['section_id'] : null,
                'section_name'       => isset($r['section_name']) ? (string)$r['section_name'] : null,
                'section_code'       => isset($r['section_code']) ? (string)$r['section_code'] : null,
                'faculty_id'         => isset($r['faculty_id']) && (int)$r['faculty_id'] > 0
                    ? (int)$r['faculty_id']
                    : (isset($r['created_by_id']) ? (int)$r['created_by_id'] : null),
                'faculty_name'       => isset($r['faculty_name']) ? (string)$r['faculty_name'] : null,
            ];
        }

        if ($type === 'missed') {
            $items = array_values(array_filter($items, static fn($it) => (string)($it['status'] ?? '') !== 'Scheduled'));
            $total = count($items);
        }

        // If exams table exists but no Available items were found, inject synthetic Demo unless already submitted
        if ($type === 'available') {
            $alreadySubmitted = false;
            if ($hasSessionStates && $pdo) {
                try {
                    $chk = $pdo->prepare("SELECT 1 FROM exam_session_states WHERE user_id = :uid AND exam_id = :exam AND (status='submitted' OR submitted_at IS NOT NULL) LIMIT 1");
                    $chk->execute([':uid' => $uid, ':exam' => $demoExamId]);
                    $alreadySubmitted = (bool)$chk->fetchColumn();
                } catch (Throwable $__) { $alreadySubmitted = false; }
            }
            $hasDemo = array_filter($items, static fn($it) => ($it['exam_id'] ?? '') === $demoExamId || ($it['id'] ?? '') === $demoExamId);
            if (!$alreadySubmitted && empty($hasDemo)) {
                $items[] = [
                    'exam_id' => $demoExamId,
                    'id' => $demoExamId,
                    'name' => 'Demo Examination',
                    'course' => 'General Science',
                    'section_id' => null,
                    'section_name' => null,
                    'section_code' => null,
                    'faculty_id' => null,
                    'faculty_name' => null,
                    'available_from' => toManilaIso(date('Y-m-d H:i:s', strtotime('-10 minutes'))),
                    'available_until' => toManilaIso(date('Y-m-d H:i:s', strtotime('+1 day'))),
                    'duration_minutes' => 30,
                    'questions_count' => 10,
                    'difficulty_level' => 'easy',
                    'status' => 'Open',
                    'status_badge' => 'success',
                    'require_fullscreen'  => true,
                    'max_violations'      => 3,
                    'allow_copy'          => false,
                    'auto_submit_on_exit' => false,
                ];
                $total++;
            }
        }

        if ($type === 'available' && !empty($items) && $pdo) {
            // Notification logic moved to notifications.php to avoid duplicates
        }
        // If Missed came back empty, provide a robust fallback using session status
        if ($type === 'missed' && $pdo && empty($items) && $hasSessions && $sessStudentCol) {
            try {
                $fallbackTotalSql = "SELECT COUNT(*) 
                                     FROM exam_sessions s 
                                     WHERE s.{$sessStudentCol} = :uid 
                                     AND (s.status IN ('terminated','expired','aborted'))";
                $tStmt = $pdo->prepare($fallbackTotalSql);
                $tStmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                $tStmt->execute();
                $total = (int)$tStmt->fetchColumn();

                $fallbackSql = "SELECT s.exam_id AS exam_id, s.status AS user_session_status, 
                                       e.{$colTitle} AS title,
                                       " . ($colStart ? "e.{$colStart} AS start_time," : "NULL AS start_time,") . "
                                       " . ($colEnd ? "e.{$colEnd} AS end_time," : "NULL AS end_time,") . "
                                       " . ($colDur ? "e.{$colDur} AS duration_minutes" : "NULL AS duration_minutes") . "
                                FROM exam_sessions s
                                LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                                WHERE s.{$sessStudentCol} = :uid 
                                  AND (s.status IN ('terminated','expired','aborted'))
                                ORDER BY " . ($colEnd ? "e.{$colEnd} DESC" : "s.updated_at DESC") . "
                                LIMIT :limit OFFSET :offset";
                $fStmt = $pdo->prepare($fallbackSql);
                $fStmt->bindValue(':uid', (string)$uid, PDO::PARAM_STR);
                $fStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                $fStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $fStmt->execute();
                $rows = $fStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $r) {
                    $nowTs = time();
                    $stTs = !empty($r['start_time']) ? strtotime($r['start_time']) : null;
                    $etTs = !empty($r['end_time']) ? strtotime($r['end_time']) : null;
                    $status = 'Missed';
                    $badge  = 'danger';
                    if (isset($r['user_session_status']) && $r['user_session_status'] === 'terminated') {
                        $status = 'Terminated';
                        $badge  = 'dark';
                    }
                    $items[] = [
                        'exam_id' => (string)($r['exam_id'] ?? ''),
                        'id' => (string)($r['exam_id'] ?? ''),
                        'name' => (string)($r['title'] ?? ''),
                        'course' => null,
                        'available_from' => isset($r['start_time']) ? toManilaIso($r['start_time']) : null,
                        'available_until' => isset($r['end_time']) ? toManilaIso($r['end_time']) : null,
                        'duration_minutes' => isset($r['duration_minutes']) ? (int)$r['duration_minutes'] : null,
                        'status' => $status,
                        'status_badge' => $badge
                    ];
                }
            } catch (Throwable $__) {
                // ignore fallback errors, keep items empty
            }
        }

        if ($type === 'missed') {
            $items = array_values(array_filter($items, static fn($it) => (string)($it['status'] ?? '') !== 'Scheduled'));
            $total = count($items);
        }
        $emit([
            'success' => true,
            'type' => $type,
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
            'items' => $items,
            'mode' => 'db'
        ], 200);
    } catch (Throwable $e) {
        echo "CAUGHT EXCEPTION: " . $e->getMessage() . "\n";
        echo $e->getTraceAsString();
        die();
        // fall through to mock
    }
}

// Mock fallback (no DB or DB error): expose Demo in Available until submitted in this session; then move to Completed
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$demoSubmitted = isset($_SESSION['demo_submitted']) && $_SESSION['demo_submitted'] === true;
$demoFallbackId = 'demo_easy';

$items = [];
if ($type === 'available') {
    if (!$demoSubmitted) {
        $items = [[
            'exam_id' => $demoFallbackId,
            'name' => 'Demo Examination',
            'course' => 'General Science',
            'section_id' => null,
            'section_name' => null,
            'section_code' => null,
            'faculty_id' => null,
            'faculty_name' => null,
            'available_from' => toManilaIso(date('Y-m-d H:i:s', strtotime('-10 minutes'))),
            'available_until' => toManilaIso(date('Y-m-d H:i:s', strtotime('+1 day'))),
            'duration_minutes' => 30,
            'questions_count' => 10,
            'difficulty_level' => 'easy',
            'status' => 'Available Now',
            'status_badge' => 'success',
        ]];
    } else {
        $items = [];
    }
} elseif ($type === 'upcoming') {
    $items = [];
} elseif ($type === 'completed') {
    if ($demoSubmitted) {
        $items = [[
            'exam_id' => $demoFallbackId,
            'name' => 'Demo Examination',
            'course' => 'General Science',
            'date_taken' => date('c'),
            'score_percent' => null,
            'is_submitted' => true,
            'difficulty_level' => 'easy',
        ]];
    } else {
        $items = [];
    }
}

$total = count($items);
$response = [
    'success' => true,
    'type' => $type,
    'pagination' => ['page' => 1, 'per_page' => $total ?: 1, 'total' => $total],
    'items' => $items,
    'mode' => 'mock'
];

if ($type === 'completed' && !empty($response['items'])) {
    $scores = array_column($response['items'], 'score_percent');
    if (!empty($scores)) {
        $response['summary'] = [
            'totalExams' => (int)$response['pagination']['total'],
            'averageScore' => (int)round(array_sum($scores) / max(1, count($scores))),
            'highestScore' => (int)max($scores),
            'completionRate' => 100,
        ];
    }
}

$emit($response, 200);
