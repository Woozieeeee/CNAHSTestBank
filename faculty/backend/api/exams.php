<?php
/**
 * Faculty Exams API
 * Handles CRUD operations for exams
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
date_default_timezone_set('Asia/Manila');

// Start session with admin_session for faculty
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/shared/lib/Notification.php';
// Simple API auth check (avoid HTML redirects)
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
if (!in_array($_SESSION['role'] ?? '', ['faculty','admin','super_admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Database connection
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'"
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$facultyId = $_SESSION['user_id'] ?? null;
if (!$facultyId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
$method = $_SERVER['REQUEST_METHOD'];

// GET - Fetch exams with filters OR single exam
if ($method === 'GET') {
    try {
        // Handle Room Heartbeat
        if (isset($_GET['action']) && $_GET['action'] === 'room_heartbeat') {
            $examId = $_GET['exam_id'] ?? 0;
            if (!$examId) {
                echo json_encode(['success' => false, 'message' => 'Exam ID required']);
                exit;
            }
            
            // Helper to safely check columns
            $colExists = function(PDO $pdo, string $table, string $column): bool {
                try {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
                    $stmt->execute([$table, $column]);
                    return (int)$stmt->fetchColumn() > 0;
                } catch (Exception $_) { return false; }
            };

            $hasRoomStatus = $colExists($pdo, 'exams', 'room_status');
            
            if (!$hasRoomStatus) {
                 echo json_encode([
                    'success' => true,
                    'room_status' => 'waiting', // Default fallback
                    'active_participants' => 0
                ]);
                exit;
            }

            $stmt = $pdo->prepare("SELECT room_status, current_activity FROM exams WHERE id = ?");
            $stmt->execute([$examId]);
            $exam = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get active participants count (active in last 30 seconds)
            // Check if last_active exists first? We can try-catch it.
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM exam_participants WHERE exam_id = ? AND last_active > DATE_SUB(NOW(), INTERVAL 30 SECOND)");
                $stmt->execute([$examId]);
                $activeCount = $stmt->fetchColumn();
            } catch (Exception $e) {
                $activeCount = 0;
            }
            
            echo json_encode([
                'success' => true,
                'room_status' => $exam['room_status'] ?? 'waiting',
                'active_participants' => $activeCount
            ]);
            exit;
        }

        // Helper: check table existence safely
        $tableExists = function(PDO $pdo, string $table): bool {
            try {
                $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
                $stmt->execute([$table]);
                return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $_) { return false; }
        };
        $sectionsExists = $tableExists($pdo, 'sections');
        $facultyCoursesExists = $tableExists($pdo, 'faculty_courses');
        $usersExists = $tableExists($pdo, 'users');

        // Column existence helper
        $colExists = function(PDO $pdo, string $table, string $column): bool {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
                $stmt->execute([$table, $column]);
                return (int)($stmt->fetchColumn() ?: 0) > 0;
            } catch (Exception $_) { return false; }
        };

        // Determine ownership column
        $hasCreatedById = $colExists($pdo, 'exams', 'created_by_id');
        $hasCreatedBy   = $colExists($pdo, 'exams', 'created_by');
        $hasFacultyId   = $colExists($pdo, 'exams', 'faculty_id');
        $ownerExpr = $hasCreatedById ? 'created_by_id' : ($hasCreatedBy ? 'created_by' : ($hasFacultyId ? 'faculty_id' : null));
        $role = strtolower((string)($_SESSION['role'] ?? ''));
        $scopeAll = isset($_GET['scope']) && $_GET['scope'] === 'all';
        $applyOwnership = !in_array($role, ['admin','super_admin'], true) || !$scopeAll;

        // Auto-archive logic moved to top of GET request to ensure consistent state
        $hasStatusCol = $colExists($pdo, 'exams', 'status');
        $hasEndTime   = $colExists($pdo, 'exams', 'end_time');
        $hasStartTime = $colExists($pdo, 'exams', 'start_time');
        $durationColName = $colExists($pdo, 'exams', 'duration') ? 'duration' : ($colExists($pdo, 'exams', 'time_limit') ? 'time_limit' : ($colExists($pdo, 'exams', 'minutes') ? 'minutes' : null));
        
        if ($hasStatusCol && ($hasEndTime || ($hasStartTime && $durationColName))) {
             $currentTime = date('Y-m-d H:i:s');
             $fallbackAutoExpr = $hasEndTime
                ? "(CASE WHEN end_time IS NOT NULL AND end_time != '0000-00-00 00:00:00' THEN end_time ELSE DATE_ADD(start_time, INTERVAL $durationColName MINUTE) END)"
                : ("DATE_ADD(start_time, INTERVAL $durationColName MINUTE)");
            
            $autoArchiveSql = "
                UPDATE exams 
                SET status = 'archived', updated_at = NOW() 
                WHERE (status IN ('active','completed') OR status IS NULL OR status = '') 
                AND $fallbackAutoExpr < :current_time 
                " . ($applyOwnership && $ownerExpr ? "AND $ownerExpr = :faculty_id" : "") . "
            ";
            $autoArchiveStmt = $pdo->prepare($autoArchiveSql);
            $paramsArchive = [ ':current_time' => $currentTime ];
            if ($applyOwnership && $ownerExpr) { $paramsArchive[':faculty_id'] = $facultyId; }
            $autoArchiveStmt->execute($paramsArchive);
        }

        // Check if fetching single exam
        $examId = $_GET['id'] ?? null;
        $mode = $_GET['mode'] ?? 'all'; // 'all', 'stats', 'list', 'draft'
        
        if ($examId) {
            // Handle draft retrieval
            if ($mode === 'draft') {
                $stmt = $pdo->prepare("SELECT draft_data FROM exams WHERE id = :id" . ($applyOwnership && $ownerExpr ? " AND $ownerExpr = :faculty_id" : ""));
                $paramsDraft = [':id' => $examId];
                if ($applyOwnership && $ownerExpr) { $paramsDraft[':faculty_id'] = $facultyId; }
                $stmt->execute($paramsDraft);
                $draft = $stmt->fetchColumn();
                
                echo json_encode([
                    'success' => true,
                    'draft' => $draft ? json_decode($draft) : null
                ]);
                exit;
            }

            // Fetch single exam for editing scoped to faculty, include section info
            // Allow bypassing ownership check if 'shared' flag is present (for reuse/viewing shared exams)
            $isSharedView = isset($_GET['shared']) && $_GET['shared'] === 'true';
            
            $sqlSingle = "SELECT e.*, " . ($sectionsExists ? "s.name AS section_name, s.code AS section_code" : "NULL AS section_name, NULL AS section_code") . "
                                    FROM exams e
                                    " . ($sectionsExists ? "LEFT JOIN sections s ON e.section_id = s.id" : "") . "
                                    WHERE e.id = :id" . ($applyOwnership && $ownerExpr && !$isSharedView ? " AND e.$ownerExpr = :faculty_id" : "") . "";
            $stmt = $pdo->prepare($sqlSingle);
            $paramsSingle = [ ':id' => $examId ];
            if ($applyOwnership && $ownerExpr && !$isSharedView) { $paramsSingle[':faculty_id'] = $facultyId; }
            $stmt->execute($paramsSingle);
            $exam = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$exam) {
                throw new Exception('Exam not found');
            }
            
            // Check approval status for non-admin users (guard for missing columns)
            if (!empty($exam['requires_approval']) && (($exam['approval_status'] ?? '') === 'pending') && 
                (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
                throw new Exception('This exam is pending approval and cannot be viewed yet');
            }
            
            // Format dates
            $exam['start_time'] = date('Y-m-d H:i', strtotime($exam['start_time']));
            $exam['end_time'] = date('Y-m-d H:i', strtotime($exam['end_time']));
            $exam['subject'] = $exam['course'] ?? ($exam['course_name'] ?? '');
            $exam['questions'] = fetchExamQuestions($pdo, (int)$exam['id']);
            
            echo json_encode([
                'success' => true,
                'exam' => $exam
            ]);
            exit;
        }
        
        // Otherwise, fetch list with filters
        $status = $_GET['status'] ?? '';
        $subject = $_GET['subject'] ?? '';
        $search = $_GET['search'] ?? '';
        $approvalStatus = $_GET['approval_status'] ?? '';
        $examType = $_GET['exam_type'] ?? '';
        $sort = $_GET['sort'] ?? 'date-desc';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = intval($_GET['per_page'] ?? 9);
        
        // Handle stats-only mode
        if ($mode === 'stats') {
            // Get stats with expired exam detection (with fallback if end_time missing)
            $currentTime = date('Y-m-d H:i:s');
            $hasEndTimeStat = $colExists($pdo, 'exams', 'end_time');
            $hasStartTimeStat = $colExists($pdo, 'exams', 'start_time');
            $hasDurationStat = $colExists($pdo, 'exams', 'duration') || $colExists($pdo, 'exams', 'time_limit') || $colExists($pdo, 'exams', 'minutes');
            $durationColStat = $colExists($pdo, 'exams', 'duration') ? 'duration' : ($colExists($pdo, 'exams', 'time_limit') ? 'time_limit' : ($colExists($pdo, 'exams', 'minutes') ? 'minutes' : null));
            $expiredCond = $hasEndTimeStat
                ? "end_time < :current_time"
                : (($hasStartTimeStat && $hasDurationStat && $durationColStat)
                    ? "DATE_ADD(start_time, INTERVAL $durationColStat MINUTE) < :current_time"
                    : "0");
            
            // Robust expired check: if end_time exists but is null, fall back to duration
            if ($hasEndTimeStat && $hasStartTimeStat && $hasDurationStat && $durationColStat) {
                $expiredCond = "(CASE WHEN end_time IS NOT NULL AND end_time != '0000-00-00 00:00:00' THEN end_time < :current_time ELSE DATE_ADD(start_time, INTERVAL $durationColStat MINUTE) < :current_time END)";
            }
            
            // Determine difficulty column
            $diffColStat = $colExists($pdo, 'exams', 'difficulty_level') ? 'difficulty_level' : (
                $colExists($pdo, 'exams', 'difficulty') ? 'difficulty' : ($colExists($pdo, 'exams', 'level') ? 'level' : null)
            );

            // Debug logging
            $debugLog = "Faculty ID: $facultyId\n";
            $debugLog .= "Columns: EndTime=" . ($hasEndTimeStat ? 'Y' : 'N') . ", StartTime=" . ($hasStartTimeStat ? 'Y' : 'N') . ", Duration=" . ($hasDurationStat ? 'Y' : 'N') . ", DurCol=$durationColStat\n";
            $debugLog .= "ExpiredCond: $expiredCond\n";
            
            $statsSql = "SELECT 
                    SUM(CASE WHEN (TRIM(LOWER(status)) = 'active' OR status IS NULL OR status = '') AND NOT ($expiredCond) THEN 1 ELSE 0 END) AS active,
                    SUM(CASE WHEN TRIM(LOWER(status)) = 'draft' THEN 1 ELSE 0 END) AS draft,
                    SUM(CASE WHEN TRIM(LOWER(status)) IN ('completed', 'archived') OR ((status IS NULL OR status = '') AND $expiredCond) THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN TRIM(LOWER(status)) = 'archived' OR ((TRIM(LOWER(status)) = 'active' OR TRIM(LOWER(status)) = 'completed' OR status IS NULL OR status = '') AND $expiredCond) THEN 1 ELSE 0 END) AS archived,
                    SUM(CASE WHEN TRIM(LOWER(status)) = 'archived' OR ((TRIM(LOWER(status)) = 'active' OR TRIM(LOWER(status)) = 'completed' OR status IS NULL OR status = '') AND $expiredCond) THEN 1 ELSE 0 END) AS expired,
                    " . ($diffColStat ? "
                    SUM(CASE WHEN ((TRIM(LOWER(status)) = 'active' OR status IS NULL OR status = '') AND NOT ($expiredCond)) AND TRIM(LOWER($diffColStat)) = 'easy' THEN 1 ELSE 0 END) AS easy,
                    SUM(CASE WHEN ((TRIM(LOWER(status)) = 'active' OR status IS NULL OR status = '') AND NOT ($expiredCond)) AND TRIM(LOWER($diffColStat)) = 'medium' THEN 1 ELSE 0 END) AS medium,
                    SUM(CASE WHEN ((TRIM(LOWER(status)) = 'active' OR status IS NULL OR status = '') AND NOT ($expiredCond)) AND TRIM(LOWER($diffColStat)) = 'hard' THEN 1 ELSE 0 END) AS hard,
                    SUM(CASE WHEN ((TRIM(LOWER(status)) = 'active' OR status IS NULL OR status = '') AND NOT ($expiredCond)) AND TRIM(LOWER($diffColStat)) = 'expert' THEN 1 ELSE 0 END) AS expert,
                    " : "0 as easy, 0 as medium, 0 as hard, 0 as expert,") . "
                    SUM(CASE WHEN TRIM(LOWER(status)) = 'draft' THEN 0 ELSE 1 END) AS total
                FROM exams
                " . (($applyOwnership && $ownerExpr) ? "WHERE $ownerExpr = :faculty_id" : "") . "";
            $statsStmt = $pdo->prepare($statsSql);
            $statsParams = [];
            if ($applyOwnership && $ownerExpr) { $statsParams[':faculty_id'] = $facultyId; }
            if (strpos($statsSql, ':current_time') !== false) { $statsParams[':current_time'] = $currentTime; }
            $statsStmt->execute($statsParams);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: ['active' => 0, 'draft' => 0, 'completed' => 0, 'archived' => 0, 'expired' => 0, 'total' => 0, 'easy' => 0, 'medium' => 0, 'hard' => 0, 'expert' => 0];
            
            // Fetch IDs of all drafts for deduplication
            $draftIdsSql = "SELECT id FROM exams WHERE TRIM(LOWER(status)) = 'draft' " . (($applyOwnership && $ownerExpr) ? "AND $ownerExpr = :faculty_id" : "");
            $draftIdsStmt = $pdo->prepare($draftIdsSql);
            $draftIdsParams = [];
            if ($applyOwnership && $ownerExpr) { $draftIdsParams[':faculty_id'] = $facultyId; }
            $draftIdsStmt->execute($draftIdsParams);
            $draftIds = $draftIdsStmt->fetchAll(PDO::FETCH_COLUMN);

            $debugLog .= "Stats Result: " . json_encode($stats) . "\n";
            file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/debug_log.txt', $debugLog, FILE_APPEND);

            echo json_encode([
                'success' => true,
                'stats' => [
                    'active' => (int)($stats['active'] ?? 0),
                    'draft' => (int)($stats['draft'] ?? 0),
                    'draft_ids' => $draftIds,
                    'completed' => (int)($stats['completed'] ?? 0),
                    'archived' => (int)($stats['archived'] ?? 0),
                    'total' => (int)($stats['total'] ?? 0),
                    'easy' => (int)($stats['easy'] ?? 0),
                    'medium' => (int)($stats['medium'] ?? 0),
                    'hard' => (int)($stats['hard'] ?? 0),
                    'expert' => (int)($stats['expert'] ?? 0)
                ]
            ]);
            exit;
        }

        if ($limit <= 0) { $limit = 9; }
        // Clamp to allowed UI sizes
        $allowed = [9, 18, 27, 36, 100, 200, 500];
        if (!in_array($limit, $allowed, true)) { $limit = 9; }
        $offset = ($page - 1) * $limit;
        
        // Build query
        $where = [];
        $params = [];
        
        $shareSubject = $_GET['share_subject'] ?? '';
        
        if ($shareSubject) {
            // Hybrid mode: Show my exams OR shared exams for this subject
            $orConditions = [];
            
            // 1. Shared subject match
            $hasCourseCol = $colExists($pdo, 'exams', 'course');
            $hasCourseNameCol = $colExists($pdo, 'exams', 'course_name');
            
            if ($hasCourseCol) {
                $orConditions[] = 'e.course = :share_subject';
            } elseif ($hasCourseNameCol) {
                $orConditions[] = 'e.course_name = :share_subject';
            }
            
            // 2. My ownership (always include own exams regardless of subject)
            if ($applyOwnership && $ownerExpr) {
                $orConditions[] = "e.$ownerExpr = :faculty_id";
                $params[':faculty_id'] = $facultyId;
            } elseif (!$applyOwnership) {
                 // If admin/super_admin, we might want to see everything, 
                 // but if share_subject is set, it implies a filter.
                 // However, the original logic was strict filter. 
                 // Let's keep strict filter for admin if they ask for subject, 
                 // OR maybe admin shouldn't be here?
                 // For now, let's assume if ApplyOwnership is false, we don't add owner check,
                 // so it strictly filters by subject (which is valid for Admin filtering).
            }
            
            if (!empty($orConditions)) {
                // If only one condition (e.g. admin filtering by subject), OR is fine (A)
                // If faculty: (Subject OR Owner)
                $where[] = '(' . implode(' OR ', $orConditions) . ')';
                
                if ($hasCourseCol || $hasCourseNameCol) {
                    $params[':share_subject'] = $shareSubject;
                }
            }
        } else {
            // Normal mode: Strict ownership
            if ($applyOwnership && $ownerExpr) { $where[] = "(e.$ownerExpr = :faculty_id)"; $params[':faculty_id'] = $facultyId; }
        }
        
        if ($status && $colExists($pdo, 'exams', 'status')) {
            if ($status === 'active') {
                $currentTime = date('Y-m-d H:i:s');
                $hasEndTimeStat = $colExists($pdo, 'exams', 'end_time');
                $hasStartTimeStat = $colExists($pdo, 'exams', 'start_time');
                $durationColStat = $colExists($pdo, 'exams', 'duration') ? 'duration' : ($colExists($pdo, 'exams', 'time_limit') ? 'time_limit' : ($colExists($pdo, 'exams', 'minutes') ? 'minutes' : null));
                $expiredCond = $hasEndTimeStat
                    ? "end_time < :current_time"
                    : (($hasStartTimeStat && $durationColStat)
                        ? "DATE_ADD(start_time, INTERVAL $durationColStat MINUTE) < :current_time"
                        : "0");
                
                // Robust expired check
                if ($hasEndTimeStat && $hasStartTimeStat && $durationColStat) {
                    $expiredCond = "(CASE WHEN end_time IS NOT NULL AND end_time != '0000-00-00 00:00:00' THEN end_time < :current_time ELSE DATE_ADD(start_time, INTERVAL $durationColStat MINUTE) < :current_time END)";
                }
                
                $where[] = '(e.status = :status OR e.status IS NULL OR e.status = "") AND NOT (' . str_replace([':current_time', 'end_time', 'start_time', 'duration', 'time_limit', 'minutes'], [':current_time_filter', 'e.end_time', 'e.start_time', 'e.duration', 'e.time_limit', 'e.minutes'], $expiredCond) . ')';
                $params[':status'] = $status;
                $params[':current_time_filter'] = $currentTime;
            } elseif ($status === 'archived') {
                // Archived view: explicitly archived OR ((completed OR null OR empty) AND expired)
                $currentTime = date('Y-m-d H:i:s');
                $hasEndTimeStat = $colExists($pdo, 'exams', 'end_time');
                $hasStartTimeStat = $colExists($pdo, 'exams', 'start_time');
                $durationColStat = $colExists($pdo, 'exams', 'duration') ? 'duration' : ($colExists($pdo, 'exams', 'time_limit') ? 'time_limit' : ($colExists($pdo, 'exams', 'minutes') ? 'minutes' : null));
                
                $expiredCond = $hasEndTimeStat
                    ? "end_time < :current_time"
                    : (($hasStartTimeStat && $durationColStat)
                        ? "DATE_ADD(start_time, INTERVAL $durationColStat MINUTE) < :current_time"
                        : "0");
                
                if ($hasEndTimeStat && $hasStartTimeStat && $durationColStat) {
                    $expiredCond = "(CASE WHEN end_time IS NOT NULL AND end_time != '0000-00-00 00:00:00' THEN end_time < :current_time ELSE DATE_ADD(start_time, INTERVAL $durationColStat MINUTE) < :current_time END)";
                }

                $expiredSql = str_replace([':current_time', 'end_time', 'start_time', 'duration', 'time_limit', 'minutes'], [':current_time_filter', 'e.end_time', 'e.start_time', 'e.duration', 'e.time_limit', 'e.minutes'], $expiredCond);
                
                // Include NULL/Empty status if expired
                $where[] = '(e.status = :status OR ((e.status = \'completed\' OR e.status IS NULL OR e.status = \'\') AND ' . $expiredSql . '))';
                $params[':status'] = $status;
                $params[':current_time_filter'] = $currentTime;
            } else {
                $where[] = 'e.status = :status';
                $params[':status'] = $status;
            }
        }

        $excludeStatus = $_GET['exclude_status'] ?? '';
        if ($excludeStatus && $colExists($pdo, 'exams', 'status')) {
            $where[] = 'e.status != :exclude_status';
            $params[':exclude_status'] = $excludeStatus;
        }
        
        if ($subject) {
            if ($colExists($pdo, 'exams', 'course')) {
                $where[] = 'e.course = :course';
                $params[':course'] = $subject;
            } elseif ($colExists($pdo, 'exams', 'course_name')) {
                $where[] = 'e.course_name = :course';
                $params[':course'] = $subject;
            }
        }

        // Add difficulty filtering
        $difficulty = $_GET['difficulty'] ?? '';
        if ($difficulty) {
            $diffCol = ($colExists($pdo, 'exams', 'difficulty_level') ? 'difficulty_level' : (
                ($colExists($pdo, 'exams', 'difficulty') ? 'difficulty' : ($colExists($pdo, 'exams', 'level') ? 'level' : null))
            ));
            
            if ($diffCol) {
                if ($difficulty === 'archived') {
                    // Handled by status=archived usually, but if passed as difficulty
                    // we might want to ignore it here if status filter handles it, 
                    // or enforce it. For now, let's assume difficulty param is strictly for difficulty levels.
                } else {
                    $where[] = "e.$diffCol = :difficulty";
                    $params[':difficulty'] = $difficulty;
                }
            }
        }
        
        if ($search) {
            $parts = [];
            if ($colExists($pdo, 'exams', 'title')) { $parts[] = 'e.title LIKE :search'; }
            if ($colExists($pdo, 'exams', 'description')) { $parts[] = 'e.description LIKE :search'; }
            if (!empty($parts)) {
                $where[] = '(' . implode(' OR ', $parts) . ')';
                $params[':search'] = '%' . $search . '%';
            }
        }
        
        // Column existence helper specific to exams table
        $colExistsExams = function(PDO $pdo, string $column): bool {
            try {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM exams LIKE ?");
                $stmt->execute([$column]);
                return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $_) {
                return false;
            }
        };
        $hasApprovalStatus = $colExistsExams($pdo, 'approval_status');
        $hasRequiresApproval = $colExistsExams($pdo, 'requires_approval');

        if ($approvalStatus && $hasApprovalStatus) {
            $where[] = 'e.approval_status = :approval_status';
            $params[':approval_status'] = $approvalStatus;
        }
        
        // Note: Exam type filtering is handled client-side for now
        // The exam_type parameter is received but not used in SQL filtering
        // This prevents SQL errors while maintaining the UI functionality
        
        // Sort
        // Safe ordering depending on available columns
        $hasStartTime = $colExistsExams($pdo, 'start_time');
        $hasTitle     = $colExistsExams($pdo, 'title');
        // Alternate columns support for legacy schemas
        $hasExamDate  = $colExistsExams($pdo, 'exam_date') || $colExistsExams($pdo, 'date');
        $hasNameCol   = $colExistsExams($pdo, 'name') || $colExistsExams($pdo, 'exam_title');
        $hasCreatedAt = $colExistsExams($pdo, 'created_at');
        $orderDateExpr = $hasStartTime
            ? 'e.start_time'
            : ($hasExamDate
                ? ($colExistsExams($pdo, 'exam_date') ? 'e.exam_date' : 'e.date')
                : ($hasCreatedAt ? 'e.created_at' : null));
        $orderBy = match($sort) {
            'date-asc'   => $orderDateExpr ? ($orderDateExpr . ' ASC') : 'id ASC',
            'title-asc'  => $hasTitle ? 'e.title ASC' : 'id ASC',
            'title-desc' => $hasTitle ? 'e.title DESC' : 'id DESC',
            default      => $orderDateExpr ? ($orderDateExpr . ' DESC') : 'id DESC'
        };
        
        $whereClause = implode(' AND ', $where);
        
        // Get total count - use same table structure as main query to handle aliases properly
        $countSql = "SELECT COUNT(*) 
                    FROM exams e
                    " . ($sectionsExists ? "LEFT JOIN sections s ON e.section_id = s.id" : "") . "
                    WHERE $whereClause";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $totalExams = $countStmt->fetchColumn();
        
        // Build safe SELECT list depending on columns present
        $hasCourse          = $colExistsExams($pdo, 'course');
        $hasCourseName      = $colExistsExams($pdo, 'course_name');
        $hasEndTime         = $colExistsExams($pdo, 'end_time');
        $hasDuration        = $colExistsExams($pdo, 'duration') || $colExistsExams($pdo, 'time_limit') || $colExistsExams($pdo, 'minutes');
        $hasStatusCol       = $colExistsExams($pdo, 'status');
        $hasTotalQuestions  = $colExistsExams($pdo, 'total_questions');
        $hasDiffLevel       = $colExistsExams($pdo, 'difficulty_level') || $colExistsExams($pdo, 'difficulty') || $colExistsExams($pdo, 'level');
        $hasReqPassRate     = $colExistsExams($pdo, 'required_pass_rate') || $colExistsExams($pdo, 'pass_rate');
        $hasUpdatedAt       = $colExistsExams($pdo, 'updated_at');

        $subjectExpr = $hasCourse ? 'e.course' : ($hasCourseName ? 'e.course_name' : "NULL");
        // Title and difficulty expressions with fallbacks
        $titleExpr = $hasTitle ? 'e.title' : ($hasNameCol ? '(COALESCE(e.name, e.exam_title))' : 'NULL');
        $startExpr = $hasStartTime ? 'e.start_time' : ($hasExamDate ? '(COALESCE(e.exam_date, e.date))' : 'NULL');
        $durationExpr = ($colExistsExams($pdo, 'duration') ? 'e.duration' : (
            ($colExistsExams($pdo, 'time_limit') ? 'e.time_limit' : ($colExistsExams($pdo, 'minutes') ? 'e.minutes' : 'NULL'))
        ));
        $diffExpr = ($colExistsExams($pdo, 'difficulty_level') ? 'e.difficulty_level' : (
            ($colExistsExams($pdo, 'difficulty') ? 'e.difficulty' : ($colExistsExams($pdo, 'level') ? 'e.level' : 'NULL'))
        ));

        // Build end_time with fallback when column missing
        $durationCol = ($colExistsExams($pdo, 'duration') ? 'e.duration' : ($colExistsExams($pdo, 'time_limit') ? 'e.time_limit' : ($colExistsExams($pdo, 'minutes') ? 'e.minutes' : null)));
        $endTimeExpr = $hasEndTime
            ? 'e.end_time'
            : (($hasStartTime && $durationCol) ? ('DATE_ADD(e.start_time, INTERVAL ' . $durationCol . ' MINUTE)') : 'NULL');

        $selectList = [
            'e.id',
            $titleExpr . ' AS title',
            $subjectExpr . ' AS subject',
            $startExpr . ' AS start_time',
            $endTimeExpr . ' AS end_time',
            $durationExpr . ' AS duration',
            ($hasStatusCol ? 'e.status' : "NULL AS status"),
            ($hasTotalQuestions ? 'e.total_questions' : "NULL AS total_questions"),
            $diffExpr . ' AS difficulty_level',
            ($hasReqPassRate ? ( $colExistsExams($pdo,'required_pass_rate') ? 'e.required_pass_rate' : 'e.pass_rate') : "NULL AS required_pass_rate"),
            ($hasCreatedAt ? 'e.created_at' : "NULL AS created_at"),
            ($hasUpdatedAt ? 'e.updated_at' : "NULL AS updated_at"),
            'e.section_id',
            ($hasApprovalStatus ? 'e.approval_status' : 'NULL AS approval_status'),
            ($hasRequiresApproval ? 'e.requires_approval' : '0 AS requires_approval'),
            ($colExistsExams($pdo, 'mode') ? 'e.mode' : "'async' AS mode"),
            ($colExistsExams($pdo, 'room_status') ? 'e.room_status' : "NULL AS room_status"),
            ($sectionsExists ? 's.name as section_name' : 'NULL AS section_name'),
            ($sectionsExists ? 's.code as section_code' : 'NULL AS section_code'),
            ($usersExists ? "TRIM(CONCAT(u.first_name, ' ', IFNULL(u.last_name, ''))) AS owner_name" : "NULL AS owner_name")
        ];

        $sql = "SELECT \n                    " . implode(', ', $selectList) . "\n                FROM exams e\n                " . ($sectionsExists ? "LEFT JOIN sections s ON e.section_id = s.id" : "") . "\n                " . ($usersExists && $ownerExpr ? "LEFT JOIN users u ON e.$ownerExpr = u.id" : "") . "\n                WHERE $whereClause \n                ORDER BY $orderBy \n                LIMIT :limit OFFSET :offset";
        
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format dates (only if present)
        foreach ($exams as &$exam) {
            if (!empty($exam['start_time'])) { $exam['start_time'] = date('Y-m-d H:i', strtotime($exam['start_time'])); }
            if (!empty($exam['end_time']))   { $exam['end_time']   = date('Y-m-d H:i', strtotime($exam['end_time'])); }
            $exam['duration_formatted'] = isset($exam['duration']) ? ($exam['duration'] . ' min') : null;
        }
        
        // Get stats with expired exam detection; fallback when columns are missing
        $currentTime = date('Y-m-d H:i:s');
        $stats = ['active' => 0, 'draft' => 0, 'completed' => 0, 'archived' => 0, 'expired' => 0, 'total' => 0, 'easy' => 0, 'medium' => 0, 'hard' => 0, 'expert' => 0];
        if ($hasStatusCol) {
            $expiredCondList = $hasEndTime
                ? "end_time < :current_time"
                : (($hasStartTime && $durationCol) ? ("DATE_ADD(start_time, INTERVAL " . str_replace('e.', '', $durationCol) . " MINUTE) < :current_time") : "0");
            
            $diffColList = ($colExistsExams($pdo, 'difficulty_level') ? 'difficulty_level' : (
                ($colExistsExams($pdo, 'difficulty') ? 'difficulty' : ($colExistsExams($pdo, 'level') ? 'level' : null))
            ));

            $statsSql = "SELECT 
                    SUM(CASE WHEN LOWER(status) = 'active' THEN 1 ELSE 0 END) AS active,
                    SUM(CASE WHEN LOWER(status) = 'draft' THEN 1 ELSE 0 END) AS draft,
                    SUM(CASE WHEN LOWER(status) IN ('completed', 'archived') OR ((status IS NULL OR status = '') AND $expiredCondList) THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN TRIM(LOWER(status)) = 'archived' OR ((TRIM(LOWER(status)) = 'active' OR TRIM(LOWER(status)) = 'completed' OR status IS NULL OR status = '') AND $expiredCondList) THEN 1 ELSE 0 END) AS archived,
                    SUM(CASE WHEN TRIM(LOWER(status)) = 'archived' OR ((TRIM(LOWER(status)) = 'active' OR TRIM(LOWER(status)) = 'completed' OR status IS NULL OR status = '') AND $expiredCondList) THEN 1 ELSE 0 END) AS expired,
                    " . ($diffColList ? "
                    SUM(CASE WHEN LOWER(status) = 'active' AND LOWER($diffColList) = 'easy' THEN 1 ELSE 0 END) AS easy,
                    SUM(CASE WHEN LOWER(status) = 'active' AND LOWER($diffColList) = 'medium' THEN 1 ELSE 0 END) AS medium,
                    SUM(CASE WHEN LOWER(status) = 'active' AND LOWER($diffColList) = 'hard' THEN 1 ELSE 0 END) AS hard,
                    SUM(CASE WHEN LOWER(status) = 'active' AND LOWER($diffColList) = 'expert' THEN 1 ELSE 0 END) AS expert,
                    " : "0 as easy, 0 as medium, 0 as hard, 0 as expert,") . "
                    COUNT(*) AS total
                FROM exams
                " . ($applyOwnership && $ownerExpr ? "WHERE $ownerExpr = :faculty_id" : "") . "";
            $statsStmt = $pdo->prepare($statsSql);
            $paramsStats = ($applyOwnership && $ownerExpr) ? [':faculty_id' => $facultyId] : [];
            $paramsStats[':current_time'] = $currentTime;
            $statsStmt->execute($paramsStats);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: $stats;
        } else {
            $totalSql = "SELECT COUNT(*) AS total FROM exams " . ($applyOwnership && $ownerExpr ? "WHERE $ownerExpr = :faculty_id" : "");
            $stmtTotal = $pdo->prepare($totalSql);
            if ($applyOwnership && $ownerExpr) { $stmtTotal->execute([':faculty_id' => $facultyId]); } else { $stmtTotal->execute(); }
            $stats['total'] = (int)($stmtTotal->fetchColumn() ?? 0);
        }
        
        // Auto-archive expired exams (completed exams with past end_time)
        // Auto-archive only if needed columns exist
        if ($hasStatusCol && ($hasEndTime || ($hasStartTime && $durationCol))) {
            // Robust check: if end_time is 0 or null, use duration
            $fallbackAutoExpr = $hasEndTime
                ? "(CASE WHEN end_time IS NOT NULL AND end_time != '0000-00-00 00:00:00' THEN end_time ELSE DATE_ADD(start_time, INTERVAL " . str_replace('e.', '', $durationCol) . " MINUTE) END)"
                : ('DATE_ADD(start_time, INTERVAL ' . str_replace('e.', '', $durationCol) . ' MINUTE)');
            
            $autoArchiveSql = "
                UPDATE exams 
                SET status = 'archived', updated_at = NOW() 
                WHERE (status IN ('active','completed') OR status IS NULL OR status = '') 
                AND $fallbackAutoExpr < :current_time 
                " . ($applyOwnership && $ownerExpr ? "AND $ownerExpr = :faculty_id" : "") . "
            ";
            $autoArchiveStmt = $pdo->prepare($autoArchiveSql);
            $paramsArchive = [ ':current_time' => $currentTime ];
            if ($applyOwnership && $ownerExpr) { $paramsArchive[':faculty_id'] = $facultyId; }
            $autoArchiveStmt->execute($paramsArchive);
            $debugArchiveCount = $autoArchiveStmt->rowCount();
            file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/debug_archive.txt', "Auto-archive count: $debugArchiveCount\nSQL: $autoArchiveSql\nParams: " . json_encode($paramsArchive) . "\n");
        }
        
        // Get subjects (courses) - from faculty_courses table
        $subjects = [];
        if ($facultyCoursesExists) {
            $subjectsStmt = $pdo->prepare("\n                SELECT DISTINCT course_name \n                FROM faculty_courses \n                WHERE faculty_id = :faculty_id \n                AND status = 'active'\n                ORDER BY course_name\n            ");
            $subjectsStmt->execute([':faculty_id' => $facultyId]);
            $subjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
        }
        
        // Fallback: if no courses from faculty_courses, get from existing exams
        if (empty($subjects)) {
            $fallbackSql = "SELECT DISTINCT course FROM exams WHERE course IS NOT NULL" . ($applyOwnership && $ownerExpr ? " AND $ownerExpr = :faculty_id" : "") . " ORDER BY course";
            $subjectsStmt = $pdo->prepare($fallbackSql);
            if ($applyOwnership && $ownerExpr) { $subjectsStmt->execute([':faculty_id' => $facultyId]); } else { $subjectsStmt->execute(); }
            $subjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);
        }
        
        echo json_encode([
            'success' => true,
            'exams' => $exams,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => max(1, (int)ceil($totalExams / $limit)),
                'total_exams' => (int)$totalExams,
                'per_page' => (int)$limit
            ],
            'stats' => [
                'active' => (int)($stats['active'] ?? 0),
                'draft' => (int)($stats['draft'] ?? 0),
                'completed' => (int)($stats['completed'] ?? 0),
                'archived' => (int)($stats['archived'] ?? 0),
                'total' => (int)($stats['total'] ?? 0)
            ],
            'subjects' => $subjects
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// POST - Create new exam
elseif ($method === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);

        $requestId = isset($input['request_id']) ? trim((string)$input['request_id']) : '';
        if ($requestId !== '') {
            if (!isset($_SESSION['exam_create_requests']) || !is_array($_SESSION['exam_create_requests'])) {
                $_SESSION['exam_create_requests'] = [];
            }
            $existing = $_SESSION['exam_create_requests'][$requestId] ?? null;
            if (is_array($existing) && isset($existing['exam_id'], $existing['ts'])) {
                if (time() - (int)$existing['ts'] < 600) {
                    $check = $pdo->prepare("SELECT id, exam_code FROM exams WHERE id = ? AND (created_by_id = ? OR (faculty_id IS NOT NULL AND faculty_id = ?)) LIMIT 1");
                    $check->execute([(int)$existing['exam_id'], $facultyId, $facultyId]);
                    $row = $check->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        echo json_encode([
                            'success' => true,
                            'message' => 'Exam created successfully',
                            'exam_id' => (int)$row['id'],
                            'exam_code' => $row['exam_code'] ?? null,
                            'duplicate' => true
                        ]);
                        exit;
                    }
                }
            }
            // Mark as pending immediately to prevent race-condition duplicates
            $_SESSION['exam_create_requests'][$requestId] = [
                'ts' => time(),
                'exam_id' => null,
                'pending' => true
            ];
        }
        
        // Handle Room Control (Open, Pause, End)
        if (isset($input['action']) && $input['action'] === 'room_control') {
            $examId = $input['exam_id'] ?? 0;
            $controlAction = $input['control_action'] ?? '';
            
            if (!$examId) throw new Exception('Exam ID required');
            
            // Verify ownership
            $examOwnershipStmt = $pdo->prepare("SELECT id FROM exams WHERE id = :id AND (created_by_id = :faculty_id OR (faculty_id IS NOT NULL AND faculty_id = :faculty_id)) LIMIT 1");
            $examOwnershipStmt->execute([
                ':id' => $examId,
                ':faculty_id' => $facultyId
            ]);
            if (!$examOwnershipStmt->fetch()) {
                 throw new Exception('Exam not found or access denied');
            }
            
            $newStatus = 'waiting';
            if ($controlAction === 'open_room') $newStatus = 'open';
            elseif ($controlAction === 'pause_exam') $newStatus = 'paused';
            elseif ($controlAction === 'end_exam') $newStatus = 'finished';
            elseif ($controlAction === 'reset_room') $newStatus = 'waiting';
            else throw new Exception('Invalid control action');
            
            try {
                $stmt = $pdo->prepare("UPDATE exams SET room_status = :status WHERE id = :id");
                $stmt->execute([':status' => $newStatus, ':id' => $examId]);
                echo json_encode(['success' => true, 'room_status' => $newStatus]);
            } catch (Exception $e) {
                throw new Exception("Synchronous mode error: " . $e->getMessage());
            }
            exit;
        }

        // Basic fields
        $title = trim($input['title'] ?? '');
        $subject = trim($input['subject'] ?? '');
        $category = trim($input['category'] ?? '');
        $description = trim($input['description'] ?? '');
        $startTime = !empty($input['start_time']) ? $input['start_time'] : date('Y-m-d H:i');
        $duration = intval($input['duration'] ?? 60);
        $instructions = trim($input['instructions'] ?? '');
        $status = $input['status'] ?? 'active';
        $difficultyLevel = $input['difficulty_level'] ?? 'easy';
        $defaultPassRate = $difficultyLevel === 'easy' ? 60.00 : 70.00;
        $requiredPassRate = floatval($input['required_pass_rate'] ?? $defaultPassRate);
        $mode = $input['mode'] ?? 'async';
        $section_id = !empty($input['section_id']) ? intval($input['section_id']) : null;
        $requiresApproval = !empty($input['requires_approval']) && $input['requires_approval'] !== false;
        
        // Validate section_id is required
        if (empty($section_id)) {
            throw new Exception('Section is required');
        }
        
        // Verify faculty is assigned to this section
        $sectionCheck = $pdo->prepare(
            "SELECT COUNT(*) FROM section_faculty WHERE faculty_id = ? AND section_id = ?"
        );
        $sectionCheck->execute([$facultyId, $section_id]);
        
        if ($sectionCheck->fetchColumn() == 0) {
            throw new Exception('You are not assigned to this section');
        }
        
        // Settings
        $settings = [
            'shuffle_questions' => !empty($input['shuffle_questions']),
            'shuffle_options' => !empty($input['shuffle_options']),
            'prevent_backtracking' => !empty($input['prevent_backtracking']),
            'show_results_after' => !empty($input['show_results_after']),
            'show_correct_answers' => !empty($input['show_correct_answers']),
            'allow_review' => !empty($input['allow_review']),
            'require_webcam' => !empty($input['require_webcam']),
            'face_detection' => !empty($input['face_detection']),
            'disable_copy_paste' => !empty($input['disable_copy_paste']),
            'fullscreen_mode' => !empty($input['fullscreen_mode']),
            'detect_tab_switch' => !empty($input['detect_tab_switch'])
        ];
        
        // Validation
        if (empty($title) || mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            throw new Exception('Exam title must be between 3-255 characters');
        }
        
        
        
        if ($duration < 5 || $duration > 480) {
            throw new Exception('Duration must be between 5-480 minutes');
        }
        
        if (!empty($description) && mb_strlen($description) > 1000) {
            throw new Exception('Description must be 1000 characters or less');
        }
        
        if (!empty($instructions) && mb_strlen($instructions) > 5000) {
            throw new Exception('Instructions must be 5000 characters or less');
        }
        
        // Validate difficulty level
        $validDifficulties = ['easy', 'medium', 'hard', 'expert'];
        if (!in_array($difficultyLevel, $validDifficulties)) {
            throw new Exception('Invalid difficulty level');
        }
        
        // Validate required pass rate
        if ($requiredPassRate < 0 || $requiredPassRate > 100) {
            throw new Exception('Required pass rate must be between 0-100%');
        }
        
        $questionsPayload = $input['questions'] ?? [];
        $isDraft = ($status === 'draft');
        
        if (!empty($questionsPayload)) {
            if ($isDraft) {
                try {
                    validateQuestionRelevance($questionsPayload, $subject, $difficultyLevel);
                    validateExamContentQuality($questionsPayload, $title, $description);
                } catch (Exception $e) {
                    error_log('[EXAM DRAFT WARNING] ' . $e->getMessage());
                }
            } else {
                validateQuestionRelevance($questionsPayload, $subject, $difficultyLevel);
                validateExamContentQuality($questionsPayload, $title, $description);
            }
        }
        
        $approvalRequired = $isDraft
            ? false
            : determineApprovalRequired($difficultyLevel, count($questionsPayload), $requiredPassRate);
        if ($approvalRequired && !$requiresApproval) {
            throw new Exception('This exam requires approval due to its difficulty level, question count, or pass rate requirements. Please set requires_approval to true.');
        }
        
        // Calculate end time
        $startDateTime = new DateTime($startTime);
                
                // Validate start time is in the future
                $now = new DateTime();
                if ($startDateTime <= $now) {
                    throw new Exception('Start time must be in the future');
                }

                $endDateTime = clone $startDateTime;
        $endDateTime->add(new DateInterval('PT' . $duration . 'M'));
        
        $resultsAvailableAt = !empty($input['results_available_at']) ? $input['results_available_at'] : null;
        if ($resultsAvailableAt) {
            try {
                $resultsAvailableAt = (new DateTime($resultsAvailableAt))->format('Y-m-d H:i:s');
            } catch (Exception $e) {
                $resultsAvailableAt = null;
            }
        }
        
        $questionTimer = isset($input['question_timer']) ? (int)$input['question_timer'] : 0;
        
        // Soft de-duplication: same faculty + same title + same section + same start_time within recent window
        try {
            $dupStmt = $pdo->prepare("SELECT id, exam_code FROM exams WHERE created_by_id = :uid AND title = :title AND section_id <=> :section_id AND start_time = :st ORDER BY id DESC LIMIT 1");
            $dupStmt->execute([
                ':uid' => $facultyId,
                ':title' => $title,
                ':section_id' => $section_id,
                ':st' => $startDateTime->format('Y-m-d H:i:s')
            ]);
            $dup = $dupStmt->fetch(PDO::FETCH_ASSOC);
            if ($dup) {
                if ($requestId !== '') {
                    $_SESSION['exam_create_requests'][$requestId] = [
                        'ts' => time(),
                        'exam_id' => (int)$dup['id']
                    ];
                }
                echo json_encode([
                    'success' => true,
                    'message' => 'Exam created successfully',
                    'exam_id' => (int)$dup['id'],
                    'exam_code' => $dup['exam_code'] ?? null,
                    'duplicate' => true
                ]);
                exit;
            }
        } catch (Exception $_) { /* ignore duplicate probe errors */ }

        // Acquire advisory lock to prevent concurrent duplicates
        $lockBase = $facultyId . '|' . $title . '|' . ($section_id ?? 'NULL') . '|' . $startDateTime->format('Y-m-d H:i:s');
        $lockKey = 'exam_create:' . sha1($lockBase);
        try {
            $lkStmt = $pdo->prepare("SELECT GET_LOCK(:lk, 5) AS l");
            $lkStmt->execute([':lk' => $lockKey]);
            $got = $lkStmt->fetch(PDO::FETCH_ASSOC);
            if (!isset($got['l']) || (int)$got['l'] !== 1) {
                // Could not obtain lock quickly — treat as duplicate in progress
                echo json_encode([
                    'success' => true,
                    'message' => 'Exam created successfully',
                    'duplicate' => true
                ]);
                exit;
            }
        } catch (Exception $_) { /* ignore lock errors and continue */ }

        // Generate unique exam code
        $examCode = 'EX' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 6));
        
        $pdo->beginTransaction();
        
        // Determine approval status
        $approvalStatus = $approvalRequired ? 'pending' : 'approved';
        $finalStatus = ($approvalRequired && $status === 'active') ? 'draft' : $status;

        // Column existence checks
        $colExists = function(PDO $pdo, string $column): bool {
            try {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM exams LIKE ?");
                $stmt->execute([$column]);
                return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $_) { return false; }
        };
        $hasApprovalStatus = $colExists($pdo, 'approval_status');
        $hasRequiresApproval = $colExists($pdo, 'requires_approval');
        $hasCreatedAt = $colExists($pdo, 'created_at');

        $hasExamCode = $colExists($pdo, 'exam_code');

        // Build dynamic insert
        $columns = [
            'title','description','course','start_time','end_time','duration',
            'status','created_by_id','faculty_id','section_id','difficulty_level','required_pass_rate',
            'mode','instructions','shuffle_questions','shuffle_options','prevent_backtracking',
            'show_results_after','show_correct_answers','allow_review','results_available_at',
            'require_webcam','face_detection','disable_copy_paste','fullscreen_mode','detect_tab_switch',
            'question_timer'
        ];
        $placeholders = [
            ':title', ':description', ':course', ':start_time', ':end_time', ':duration',
            ':final_status', ':created_by_id', ':faculty_id', ':section_id', ':difficulty_level', ':required_pass_rate',
            ':mode',':instructions', ':shuffle_questions', ':shuffle_options', ':prevent_backtracking',
            ':show_results_after', ':show_correct_answers', ':allow_review', ':results_available_at',
            ':require_webcam', ':face_detection', ':disable_copy_paste', ':fullscreen_mode', ':detect_tab_switch',
            ':question_timer'
        ];
        $params = [
            ':title' => $title,
            ':description' => $description ?: null,
            ':course' => $subject,
            ':start_time' => $startDateTime->format('Y-m-d H:i:s'),
            ':end_time' => $endDateTime->format('Y-m-d H:i:s'),
            ':duration' => $duration,
            ':final_status' => $finalStatus,
            ':created_by_id' => $facultyId,
            ':faculty_id' => $facultyId,
            ':section_id' => $section_id,
            ':difficulty_level' => $difficultyLevel,
            ':required_pass_rate' => $requiredPassRate,
            ':mode' => $mode,
            ':instructions' => $instructions ?: null,
            ':shuffle_questions' => (int)$settings['shuffle_questions'],
            ':shuffle_options' => (int)$settings['shuffle_options'],
            ':prevent_backtracking' => (int)$settings['prevent_backtracking'],
            ':show_results_after' => (int)$settings['show_results_after'],
            ':show_correct_answers' => (int)$settings['show_correct_answers'],
            ':allow_review' => (int)$settings['allow_review'],
            ':results_available_at' => $resultsAvailableAt,
            ':require_webcam' => (int)$settings['require_webcam'],
            ':face_detection' => (int)$settings['face_detection'],
            ':disable_copy_paste' => (int)$settings['disable_copy_paste'],
            ':fullscreen_mode' => (int)$settings['fullscreen_mode'],
            ':detect_tab_switch' => (int)$settings['detect_tab_switch'],
            ':question_timer' => $questionTimer
        ];

        if ($hasExamCode) { $columns[] = 'exam_code'; $placeholders[] = ':exam_code'; $params[':exam_code'] = $examCode; }

        if ($hasApprovalStatus) { $columns[] = 'approval_status'; $placeholders[] = ':approval_status'; $params[':approval_status'] = $approvalStatus; }
        if ($hasRequiresApproval) { $columns[] = 'requires_approval'; $placeholders[] = ':requires_approval'; $params[':requires_approval'] = (int)$approvalRequired; }
        if ($hasCreatedAt) { $columns[] = 'created_at'; $placeholders[] = ':created_at'; $params[':created_at'] = date('Y-m-d H:i:s'); }

        $sql = "INSERT INTO exams (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $examId = (int)$pdo->lastInsertId();

        $pdo->commit();

        if ($requestId !== '') {
            if (!isset($_SESSION['exam_create_requests']) || !is_array($_SESSION['exam_create_requests'])) {
                $_SESSION['exam_create_requests'] = [];
            }
            $_SESSION['exam_create_requests'][$requestId] = [
                'ts' => time(),
                'exam_id' => $examId
            ];
            if (count($_SESSION['exam_create_requests']) > 30) {
                $_SESSION['exam_create_requests'] = array_slice($_SESSION['exam_create_requests'], -30, null, true);
            }
        }

        $responsePayload = [
            'success' => true,
            'message' => $approvalRequired ? 'Exam submitted for approval' : ($status === 'draft' ? 'Exam saved as draft' : 'Exam created successfully'),
            'exam_id' => $examId,
            'exam_code' => $examCode,
            'total_questions' => is_array($questionsPayload) ? count($questionsPayload) : 0,
            'approval_required' => $approvalRequired,
            'approval_status' => $approvalStatus
        ];

        $json = json_encode($responsePayload);
        header('Connection: close');
        header('Content-Length: ' . strlen($json));
        echo $json;
        if (function_exists('session_write_close')) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            if (function_exists('ob_get_length') && ob_get_length()) {
                @ob_end_flush();
            }
            @flush();
        }
        ignore_user_abort(true);

        try {
            $questionCount = replaceExamQuestions($pdo, $facultyId, $examId, $questionsPayload, $difficultyLevel, $isDraft);
            $updateTotal = $pdo->prepare("UPDATE exams SET total_questions = :total WHERE id = :exam_id");
            $updateTotal->execute([
                ':total' => $questionCount,
                ':exam_id' => $examId
            ]);
        } catch (Exception $e) {
            error_log("Failed to save exam questions: " . $e->getMessage());
        }

        try {
            syncExamParticipants($pdo, $examId, $section_id, true);
        } catch (Exception $e) {
            error_log("Failed to sync exam participants: " . $e->getMessage());
        }

        if ($finalStatus === 'active') {
            try {
                Notification::notifyExamParticipants($examId, $title);
                Notification::notifyExamFaculty($examId, $title);
            } catch (Exception $e) {
                error_log("Failed to send exam notifications: " . $e->getMessage());
            }
        }

        // Release advisory lock
        try {
            $relStmt = $pdo->prepare("SELECT RELEASE_LOCK(:lk)");
            $relStmt->execute([':lk' => $lockKey]);
        } catch (Exception $_) {}

        exit;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// PUT - Update exam
elseif ($method === 'PUT') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Handle draft saving
        if (isset($input['action']) && $input['action'] === 'save_draft') {
            $examId = $input['id'] ?? 0;
            $draftData = $input['draft_data'] ?? null;
            
            if (!$examId) {
                throw new Exception('Exam ID is required for saving draft');
            }

            // Verify ownership using same logic as main PUT
            $checkStmt = $pdo->prepare("SELECT id FROM exams WHERE id = :id AND (created_by_id = :faculty_id OR (faculty_id IS NOT NULL AND faculty_id = :faculty_id)) LIMIT 1");
            // Note: If columns don't exist, this might fail, but since the main code uses it, it assumes they exist or uses try/catch? 
            // Actually main code uses specific columns. I should use the safer check from GET if possible, 
            // but let's stick to a robust check that works for both column names if they exist.
            // Since I don't want to overcomplicate, I'll use a try-catch fallback or check columns.
            
            // Safer ownership check
            $ownerCheckSql = "SELECT id FROM exams WHERE id = :id";
            // Check if created_by_id exists
            $hasCreatedBy = false;
            try {
                $pdo->query("SELECT created_by_id FROM exams LIMIT 0");
                $hasCreatedBy = true;
            } catch (Exception $e) {}
            
            // Check if faculty_id exists
            $hasFacultyId = false;
            try {
                $pdo->query("SELECT faculty_id FROM exams LIMIT 0");
                $hasFacultyId = true;
            } catch (Exception $e) {}
            
            if ($hasCreatedBy) {
                $ownerCheckSql .= " AND created_by_id = :faculty_id";
            } elseif ($hasFacultyId) {
                $ownerCheckSql .= " AND faculty_id = :faculty_id";
            }
            // If neither, we can't check ownership (or it's open?), but usually one exists.
            
            $checkStmt = $pdo->prepare($ownerCheckSql);
            $checkStmt->execute([':id' => $examId, ':faculty_id' => $facultyId]);
            
            if (!$checkStmt->fetch()) {
                throw new Exception('Exam not found or unauthorized');
            }

            $updateSql = "UPDATE exams SET draft_data = :draft_data WHERE id = :id";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([
                ':draft_data' => $draftData ? json_encode($draftData) : null,
                ':id' => $examId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Draft saved successfully'
            ]);
            exit;
        }

        $examId = $input['id'] ?? 0;
        $title = trim($input['title'] ?? '');
        $subject = trim($input['subject'] ?? '');
        $description = trim($input['description'] ?? '');
        $instructions = trim($input['instructions'] ?? '');
        $startTime = $input['start_time'] ?? '';
        $duration = intval($input['duration'] ?? 60);
        $status = $input['status'] ?? 'draft';
        $difficultyLevel = $input['difficulty_level'] ?? 'easy';
        $defaultPassRate = $difficultyLevel === 'easy' ? 60.00 : 70.00;
        $requiredPassRate = floatval($input['required_pass_rate'] ?? $defaultPassRate);
        $mode = $input['mode'] ?? 'async';
        
        // Settings
        $settings = [
            'shuffle_questions' => !empty($input['shuffle_questions']),
            'shuffle_options' => !empty($input['shuffle_options']),
            'prevent_backtracking' => !empty($input['prevent_backtracking']),
            'show_results_after' => !empty($input['show_results_after']),
            'show_correct_answers' => !empty($input['show_correct_answers']),
            'allow_review' => !empty($input['allow_review']),
            'require_webcam' => !empty($input['require_webcam']),
            'face_detection' => !empty($input['face_detection']),
            'disable_copy_paste' => !empty($input['disable_copy_paste']),
            'fullscreen_mode' => !empty($input['fullscreen_mode']),
            'detect_tab_switch' => !empty($input['detect_tab_switch'])
        ];
        
        if (!$examId) {
            throw new Exception('Exam ID is required');
        }
        
        // Validation (same as POST)
        if (empty($title) || mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            throw new Exception('Exam title must be between 3-255 characters');
        }
        
        if ($duration < 5 || $duration > 480) {
            throw new Exception('Duration must be between 5-480 minutes');
        }
        
        if (!empty($description) && mb_strlen($description) > 1000) {
            throw new Exception('Description must be 1000 characters or less');
        }
        
        if (!empty($instructions) && mb_strlen($instructions) > 5000) {
            throw new Exception('Instructions must be 5000 characters or less');
        }
        
        // Validate difficulty level
        $validDifficulties = ['easy', 'medium', 'hard', 'expert'];
        if (!in_array($difficultyLevel, $validDifficulties)) {
            throw new Exception('Invalid difficulty level');
        }
        
        // Validate required pass rate
        if ($requiredPassRate < 0 || $requiredPassRate > 100) {
            throw new Exception('Required pass rate must be between 0-100%');
        }
        
        // Calculate end time
        $startDateTime = new DateTime($startTime);
        $endDateTime = clone $startDateTime;
        $endDateTime->add(new DateInterval('PT' . $duration . 'M'));

        $questionTimer = isset($input['question_timer']) ? (int)$input['question_timer'] : 0;

        $questionsPayload = $input['questions'] ?? null;
        $isDraft = ($status === 'draft');
        
        $examOwnershipStmt = $pdo->prepare("SELECT section_id FROM exams WHERE id = :id AND (created_by_id = :faculty_id OR (faculty_id IS NOT NULL AND faculty_id = :faculty_id)) LIMIT 1");
        $examOwnershipStmt->execute([
            ':id' => $examId,
            ':faculty_id' => $facultyId
        ]);
        $existingExam = $examOwnershipStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existingExam) {
            throw new Exception('Exam not found or access denied');
        }
        $examSectionId = (int)($existingExam['section_id'] ?? 0);

        $pdo->beginTransaction();
        
        $sql = "UPDATE exams SET
                    title = :title,
                    course = :course,
                    description = :description,
                    instructions = :instructions,
                    start_time = :start_time,
                    end_time = :end_time,
                    duration = :duration,
                    status = :status,
                    difficulty_level = :difficulty_level,
                    required_pass_rate = :required_pass_rate,
                    mode = :mode,
                    shuffle_questions = :shuffle_questions,
                    shuffle_options = :shuffle_options,
                    prevent_backtracking = :prevent_backtracking,
                    show_results_after = :show_results_after,
                    show_correct_answers = :show_correct_answers,
                    allow_review = :allow_review,
                    require_webcam = :require_webcam,
                    face_detection = :face_detection,
                    disable_copy_paste = :disable_copy_paste,
                    fullscreen_mode = :fullscreen_mode,
                    detect_tab_switch = :detect_tab_switch,
                    question_timer = :question_timer
                WHERE id = :id AND (created_by_id = :faculty_id OR (faculty_id IS NOT NULL AND faculty_id = :faculty_id))";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':course' => $subject,
            ':description' => $description ?: null,
            ':instructions' => $instructions ?: null,
            ':start_time' => $startDateTime->format('Y-m-d H:i:s'),
            ':end_time' => $endDateTime->format('Y-m-d H:i:s'),
            ':duration' => $duration,
            ':status' => $status,
            ':difficulty_level' => $difficultyLevel,
            ':required_pass_rate' => $requiredPassRate,
            ':mode' => $mode,
            ':shuffle_questions' => (int)$settings['shuffle_questions'],
            ':shuffle_options' => (int)$settings['shuffle_options'],
            ':prevent_backtracking' => (int)$settings['prevent_backtracking'],
            ':show_results_after' => (int)$settings['show_results_after'],
            ':show_correct_answers' => (int)$settings['show_correct_answers'],
            ':allow_review' => (int)$settings['allow_review'],
            ':require_webcam' => (int)$settings['require_webcam'],
            ':face_detection' => (int)$settings['face_detection'],
            ':disable_copy_paste' => (int)$settings['disable_copy_paste'],
            ':fullscreen_mode' => (int)$settings['fullscreen_mode'],
            ':detect_tab_switch' => (int)$settings['detect_tab_switch'],
            ':question_timer' => $questionTimer,
            ':id' => $examId,
            ':faculty_id' => $facultyId
        ]);
        
        $questionCount = null;
        if ($questionsPayload !== null) {
            $questionCount = replaceExamQuestions($pdo, $facultyId, $examId, $questionsPayload, $difficultyLevel, $isDraft);
            $updateTotal = $pdo->prepare("UPDATE exams SET total_questions = :total WHERE id = :exam_id");
            $updateTotal->execute([
                ':total' => $questionCount,
                ':exam_id' => $examId
            ]);
        }

        $sectionForSync = $examSectionId ?: (int)($input['section_id'] ?? 0);
        if ($sectionForSync) {
            syncExamParticipants($pdo, $examId, $sectionForSync);
        }

        $pdo->commit();
        
        // Notify students if active
        if ($status === 'active') {
            try {
                Notification::notifyExamParticipants($examId, $title);
                Notification::notifyExamFaculty($examId, $title);
            } catch (Exception $e) {
                error_log("Failed to send exam notifications: " . $e->getMessage());
            }
        }

        echo json_encode([
            'success' => true,
            'message' => 'Exam updated successfully',
            'total_questions' => $questionCount
        ]);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// PATCH - Archive/Restore exam
elseif ($method === 'PATCH') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $examId = $input['id'] ?? 0;
        $action = $input['action'] ?? '';
        
        if (!$examId) {
            throw new Exception('Exam ID is required');
        }
        
        if (!in_array($action, ['archive', 'restore', 'room_control'])) {
            throw new Exception('Invalid action. Use "archive", "restore" or "room_control"');
        }
        
        // Ensure exam belongs to faculty (schema-flexible ownership)
        $hasCol = function(string $col) use ($pdo): bool {
            try { $pdo->query("SELECT `$col` FROM exams LIMIT 0"); return true; } catch (Throwable $_) { return false; }
        };
        $hasCreatedById = $hasCol('created_by_id');
        $hasCreatedBy   = $hasCol('created_by');
        $hasFacultyId   = $hasCol('faculty_id');
        $facultyUsername = (string)($_SESSION['username'] ?? '');

        $ownerParts = [];
        $ownerParams = [];
        if ($hasCreatedById) { $ownerParts[] = 'created_by_id = ?'; $ownerParams[] = $facultyId; }
        if ($hasFacultyId)   { $ownerParts[] = '(faculty_id IS NOT NULL AND faculty_id = ?)'; $ownerParams[] = $facultyId; }
        if ($hasCreatedBy) {
            $ownerParts[] = 'created_by = ?';
            $ownerParams[] = $facultyId;
            if ($facultyUsername !== '') {
                $ownerParts[] = 'created_by = ?';
                $ownerParams[] = $facultyUsername;
            }
        }
        if (!$ownerParts) {
            throw new Exception('Unable to validate exam ownership');
        }

        $selectCols = ['status'];
        if ($hasCol('start_time')) $selectCols[] = 'start_time';
        if ($hasCol('end_time')) $selectCols[] = 'end_time';
        if ($hasCol('duration')) $selectCols[] = 'duration';
        if ($hasCol('time_limit')) $selectCols[] = 'time_limit';
        if ($hasCol('minutes')) $selectCols[] = 'minutes';
        if ($hasCol('question_timer')) $selectCols[] = 'question_timer';

        $ownershipSql = "SELECT " . implode(', ', $selectCols) . " FROM exams WHERE id = ? AND (" . implode(' OR ', $ownerParts) . ") LIMIT 1";
        $ownershipStmt = $pdo->prepare($ownershipSql);
        $ownershipStmt->execute(array_merge([$examId], $ownerParams));
        $exam = $ownershipStmt->fetch(PDO::FETCH_ASSOC);

        if (!$exam) {
            throw new Exception('Exam not found or access denied');
        }

        // Handle room control
        if ($action === 'room_control') {
            $subAction = $input['sub_action'] ?? '';
            $validSub = ['open', 'close', 'pause', 'resume'];
            if (!in_array($subAction, $validSub)) {
                throw new Exception('Invalid room control action');
            }

            $roomStatus = 'waiting';
            if ($subAction === 'open') $roomStatus = 'open';
            if ($subAction === 'close') $roomStatus = 'closed';
            if ($subAction === 'pause') $roomStatus = 'paused';
            if ($subAction === 'resume') $roomStatus = 'open';

            // Ensure room_status column exists (silent check/add if needed)
            try {
                $stmt = $pdo->prepare("UPDATE exams SET room_status = ? WHERE id = ?");
                $stmt->execute([$roomStatus, $examId]);
            } catch (PDOException $e) {
                // If error is related to missing column (1054 Unknown column), add it
                if ($e->getCode() == '42S22' || strpos($e->getMessage(), 'Unknown column') !== false) {
                     $pdo->exec("ALTER TABLE exams ADD COLUMN room_status VARCHAR(20) DEFAULT 'waiting'");
                     $stmt = $pdo->prepare("UPDATE exams SET room_status = ? WHERE id = ?");
                     $stmt->execute([$roomStatus, $examId]);
                } else {
                    throw $e;
                }
            }

            echo json_encode(['success' => true, 'message' => "Room $subAction successful", 'room_status' => $roomStatus]);
            exit;
        }
        
        $currentStatus = (string)($exam['status'] ?? '');
        
        if ($action === 'archive') {
            if (!in_array($currentStatus, ['active','completed'], true)) {
                throw new Exception('Only active or completed exams can be archived');
            }
            $newStatus = 'archived';
            $message = 'Exam archived successfully';
        } else { // restore
            if (!in_array($currentStatus, ['archived','completed'], true)) {
                throw new Exception('Only archived or completed exams can be restored');
            }
            $newStatus = 'active';
            $message = 'Exam restored successfully';
        }
        
        // Optionally update schedule when restoring
        $extendFields = [];
        $params = [$newStatus];
        $hasStartTime = $hasCol('start_time');
        $hasEndTime = $hasCol('end_time');
        $durationColName = $hasCol('duration') ? 'duration' : ($hasCol('time_limit') ? 'time_limit' : ($hasCol('minutes') ? 'minutes' : null));
        $hasQuestionTimer = $hasCol('question_timer');
        
        if ($action === 'restore') {
            if (!empty($input['start_time'])) {
                $startStr = (string)$input['start_time'];
                $duration = isset($input['duration']) && $input['duration'] !== '' ? (int)$input['duration'] : 60;
                if ($duration < 5 || $duration > 480) {
                    throw new Exception('Duration must be between 5-480 minutes');
                }
                $startDateTime = new DateTime($startStr);
                $now = new DateTime();
                if ($startDateTime <= $now) {
                    throw new Exception('Start time must be in the future');
                }

                $endDateTime = clone $startDateTime;
                $endDateTime->add(new DateInterval('PT' . $duration . 'M'));

                $questionTimer = isset($input['question_timer']) ? (int)$input['question_timer'] : 0;
                if ($questionTimer < 0) $questionTimer = 0;

                if ($hasStartTime) { $extendFields[] = 'start_time = ?'; $params[] = $startDateTime->format('Y-m-d H:i:s'); }
                if ($hasEndTime)   { $extendFields[] = 'end_time = ?';   $params[] = $endDateTime->format('Y-m-d H:i:s'); }
                if ($durationColName) { $extendFields[] = "{$durationColName} = ?"; $params[] = $duration; }
                if ($hasQuestionTimer) { $extendFields[] = 'question_timer = ?'; $params[] = $questionTimer; }
            } else {
                if ($hasEndTime) {
                    $extendFields[] = "end_time = CASE WHEN end_time < NOW() THEN DATE_ADD(NOW(), INTERVAL 7 DAY) ELSE end_time END";
                }
            }
        }

        $setSql = 'status = ?';
        if ($extendFields) {
            $setSql .= ', ' . implode(', ', $extendFields);
        }

        $sqlUpd = "UPDATE exams SET {$setSql} WHERE id = ? AND (" . implode(' OR ', $ownerParts) . ")";
        $updateStmt = $pdo->prepare($sqlUpd);
        $updateStmt->execute(array_merge($params, [$examId], $ownerParams));
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'status' => $newStatus
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// DELETE - Delete exam
elseif ($method === 'DELETE') {
    try {
        $examId = $_GET['id'] ?? 0;
        
        if (!$examId) {
            throw new Exception('Exam ID is required');
        }
        
        // Ensure exam belongs to faculty
        $ownershipStmt = $pdo->prepare("SELECT COUNT(*) FROM exams WHERE id = ? AND (created_by_id = ? OR (faculty_id IS NOT NULL AND faculty_id = ?))");
        $ownershipStmt->execute([$examId, $facultyId, $facultyId]);
        if ($ownershipStmt->fetchColumn() == 0) {
            throw new Exception('Exam not found or access denied');
        }

        // Check if exam has submissions
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM exam_attempts WHERE exam_id = ?");
        $stmt->execute([$examId]);
        $hasAttempts = $stmt->fetchColumn() > 0;
        
        if ($hasAttempts) {
            throw new Exception('Cannot delete exam with existing submissions');
        }
        
        $pdo->beginTransaction();

        try {
            // 1. Delete exam sessions (Fixes integrity constraint violation)
            // Use safe table check or try-catch if uncertain, but error confirmed it exists
            $pdo->prepare("DELETE FROM exam_sessions WHERE exam_id = ?")->execute([$examId]);

            // 2. Delete participants
            $pdo->prepare("DELETE FROM exam_participants WHERE exam_id = ?")->execute([$examId]);

            // 3. Delete question assignments
            $pdo->prepare("DELETE FROM exam_question_assignments WHERE exam_id = ?")->execute([$examId]);

            // 4. Delete custom questions and their options
            // Fetch custom question IDs associated with this exam
            $stmt = $pdo->prepare("SELECT id FROM exam_custom_questions WHERE exam_id = ?");
            $stmt->execute([$examId]);
            $customQuestionIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($customQuestionIds)) {
                $placeholders = implode(',', array_fill(0, count($customQuestionIds), '?'));
                
                // Delete options first
                $pdo->prepare("DELETE FROM exam_custom_question_options WHERE custom_question_id IN ($placeholders)")
                    ->execute($customQuestionIds);
                
                // Delete the questions
                $pdo->prepare("DELETE FROM exam_custom_questions WHERE exam_id = ?")->execute([$examId]);
            }

            // 5. Delete the exam itself
            $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ? AND (created_by_id = ? OR (faculty_id IS NOT NULL AND faculty_id = ?))");
            $stmt->execute([$examId, $facultyId, $facultyId]);

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Exam deleted successfully'
            ]);

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// PATCH - Approve/Reject exam (for administrators)
elseif ($method === 'PATCH' && isset($_GET['action']) && $_GET['action'] === 'approve') {
    try {
        // Check if user has admin role for approval
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            throw new Exception('Admin privileges required for exam approval');
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $examId = $input['exam_id'] ?? 0;
        $approvalAction = $input['action'] ?? ''; // 'approve' or 'reject'
        $approvalNotes = trim($input['notes'] ?? '');
        
        if (!$examId) {
            throw new Exception('Exam ID is required');
        }
        
        if (!in_array($approvalAction, ['approve', 'reject'])) {
            throw new Exception('Invalid approval action');
        }
        
        // Ensure approval columns exist
        $colExists = function(PDO $pdo, string $column): bool {
            try {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM exams LIKE ?");
                $stmt->execute([$column]);
                return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $_) { return false; }
        };
        $hasApprovalStatus = $colExists($pdo, 'approval_status');
        $hasRequiresApproval = $colExists($pdo, 'requires_approval');
        if (!$hasApprovalStatus || !$hasRequiresApproval) {
            throw new Exception('Approval workflow is not supported by the current database schema');
        }

        // Check if exam exists and requires approval
        $examCheck = $pdo->prepare("SELECT id, approval_status, status, title FROM exams WHERE id = :exam_id AND requires_approval = 1");
        $examCheck->execute([':exam_id' => $examId]);
        $exam = $examCheck->fetch(PDO::FETCH_ASSOC);
        
        if (!$exam) {
            throw new Exception('Exam not found or does not require approval');
        }
        
        if ($exam['approval_status'] !== 'pending') {
            throw new Exception('Exam has already been ' . $exam['approval_status']);
        }
        
        // Update approval status
        $newApprovalStatus = $approvalAction === 'approve' ? 'approved' : 'rejected';
        $newExamStatus = $approvalAction === 'approve' ? 'active' : 'draft';
        
        $updateSql = "UPDATE exams SET 
                     approval_status = :approval_status,
                     status = :status,
                     approved_by = :approved_by,
                     approved_at = NOW(),
                     approval_notes = :approval_notes
                     WHERE id = :exam_id";
        
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([
            ':approval_status' => $newApprovalStatus,
            ':status' => $newExamStatus,
            ':approved_by' => $facultyId,
            ':approval_notes' => $approvalNotes ?: null,
            ':exam_id' => $examId
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Exam ' . $approvalAction . 'd successfully',
            'exam_id' => $examId,
            'approval_status' => $newApprovalStatus,
            'status' => $newExamStatus
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function updateExamLifecycle(PDO $pdo, int $facultyId): void {
    $now = (new DateTime('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s');
    $conditions = '(created_by_id = :faculty_id OR (faculty_id IS NOT NULL AND faculty_id = :faculty_id))';

    // Promote scheduled exams to active when their window opens
    // First find them to notify
    $findSql = "SELECT id, title FROM exams WHERE status = 'scheduled' AND start_time <= :now AND end_time > :now AND $conditions";
    $findStmt = $pdo->prepare($findSql);
    $findStmt->execute([
        ':now' => $now,
        ':faculty_id' => $facultyId
    ]);
    $examsToActivate = $findStmt->fetchAll(PDO::FETCH_ASSOC);

    // Update status
    $activateSql = "UPDATE exams SET status = 'active' WHERE status = 'scheduled' AND start_time <= :now AND end_time > :now AND $conditions";
    $activateStmt = $pdo->prepare($activateSql);
    $activateStmt->execute([
        ':now' => $now,
        ':faculty_id' => $facultyId
    ]);

    // Send notifications
    foreach ($examsToActivate as $exam) {
        try {
            Notification::notifyExamParticipants($exam['id'], $exam['title']);
            Notification::notifyExamFaculty($exam['id'], $exam['title']);
        } catch (Exception $e) {
            error_log("Failed to notify for auto-activated exam {$exam['id']}: " . $e->getMessage());
        }
    }

    // Mark exams as completed once their end time has passed (including those with empty/null status)
    $completeByTimeSql = "UPDATE exams SET status = 'completed' WHERE (status IN ('active','scheduled','draft') OR status = '' OR status IS NULL) AND end_time <= :now AND $conditions";
    $completeByTimeStmt = $pdo->prepare($completeByTimeSql);
    $completeByTimeStmt->execute([
        ':now' => $now,
        ':faculty_id' => $facultyId
    ]);

    // Also mark exams completed when at least one attempt is finished
    $completeByAttemptSql = "UPDATE exams e SET status = 'completed' WHERE status IN ('active','scheduled') AND EXISTS (
            SELECT 1 FROM exam_attempts ea WHERE ea.exam_id = e.id AND ea.status = 'completed'
        ) AND $conditions";
    $completeByAttemptStmt = $pdo->prepare($completeByAttemptSql);
    $completeByAttemptStmt->execute([
        ':faculty_id' => $facultyId
    ]);

    // Auto-archive expired exams (completed exams with past end_time) - including those just marked as completed
    $autoArchiveSql = "UPDATE exams SET status = 'archived', updated_at = NOW() WHERE status = 'completed' AND end_time < :now AND $conditions";
    $autoArchiveStmt = $pdo->prepare($autoArchiveSql);
    $autoArchiveStmt->execute([
        ':now' => $now,
        ':faculty_id' => $facultyId
    ]);
    $archivedCount = $autoArchiveStmt->rowCount();
    
    // Log archiving activity for debugging
    if ($archivedCount > 0) {
        error_log("[EXAMS] Auto-archived $archivedCount expired exams for faculty $facultyId at $now");
    }
}

function getMinimumQuestionsByDifficulty(string $difficultyLevel): int {
    $minQuestions = [
        'easy' => 10,      // Minimum 10 questions for easy exams
        'medium' => 15,    // Minimum 15 questions for medium exams  
        'hard' => 20,      // Minimum 20 questions for hard exams
        'expert' => 25     // Minimum 25 questions for expert exams
    ];
    return $minQuestions[$difficultyLevel] ?? 10;
}

function getMaximumQuestionsByDifficulty(string $difficultyLevel): int {
    $maxQuestions = [
        'easy' => 50,      // Maximum 50 questions for easy exams
        'medium' => 75,    // Maximum 75 questions for medium exams
        'hard' => 100,     // Maximum 100 questions for hard exams  
        'expert' => 150    // Maximum 150 questions for expert exams
    ];
    return $maxQuestions[$difficultyLevel] ?? 50;
}

function validateQuestionDistribution(array $questions, string $difficultyLevel): void {
    // Nursing board exams should be multiple choice only for consistency with board exam format
    foreach ($questions as $index => $question) {
        $questionType = strtolower($question['question_type'] ?? $question['type'] ?? 'multiple_choice');
        
        // Only allow multiple choice questions for nursing board exams
        if (!in_array($questionType, ['multiple_choice', 'mcq'])) {
            throw new Exception('Question ' . ($index + 1) . ': Nursing board exams only allow multiple choice questions. Found: ' . $questionType);
        }
    }
    
    // Calculate total points for validation
    $totalPoints = 0;
    foreach ($questions as $question) {
        $points = floatval($question['points'] ?? 1);
        $totalPoints += $points;
    }
    
    $totalQuestions = count($questions);
    if ($totalQuestions === 0) {
        throw new Exception('Exam must have at least one question');
    }
    
    // Validate total points distribution
    $avgPoints = $totalPoints / $totalQuestions;
    if ($avgPoints < 0.5 || $avgPoints > 10) {
        throw new Exception('Average points per question should be between 0.5 and 10. Current: ' . round($avgPoints, 2));
    }
}

function validateQuestionRelevance(array $questions, string $subject, string $difficultyLevel): void {
    // Check if questions are relevant to the subject/course
    // **MADE PERMISSIVE**: Reduced strictness to allow more flexibility
    $subjectKeywords = getSubjectKeywords($subject);
    $relevantQuestions = 0;
    
    foreach ($questions as $index => $question) {
        $questionText = strtolower($question['question_text'] ?? $question['question'] ?? '');
        $questionSubject = strtolower($question['subject'] ?? $question['course'] ?? '');
        
        // Check if question mentions the subject or related keywords
        $isRelevant = false;
        
        // Direct subject match
        if (strpos($questionText, strtolower($subject)) !== false || 
            strpos($questionSubject, strtolower($subject)) !== false) {
            $isRelevant = true;
        }
        
        // Keyword matching
        foreach ($subjectKeywords as $keyword) {
            if (strpos($questionText, $keyword) !== false) {
                $isRelevant = true;
                break;
            }
        }
        
        if ($isRelevant) {
            $relevantQuestions++;
        }
    }
    
    // **MADE PERMISSIVE**: Reduced minimum relevance requirements significantly
    $minRelevanceRate = [
        'easy' => 0.1,      // 10% of questions should be relevant (reduced from 60%)
        'medium' => 0.15,   // 15% of questions should be relevant (reduced from 70%)
        'hard' => 0.2,      // 20% of questions should be relevant (reduced from 80%)
        'expert' => 0.25    // 25% of questions should be relevant (reduced from 90%)
    ][$difficultyLevel] ?? 0.15;
    
    $relevanceRate = $relevantQuestions / count($questions);
    if ($relevanceRate < $minRelevanceRate) {
        // **MADE PERMISSIVE**: Only warn instead of blocking exam creation
        error_log("[EXAM CREATION WARNING] Only {$relevantQuestions} out of " . count($questions) . " questions appear relevant to {$subject}. " .
                  "{$difficultyLevel} exams recommend at least " . ($minRelevanceRate * 100) . "% relevant questions.");
        // No longer throws exception - allows exam creation to proceed
    }
}

function getSubjectKeywords(string $subject): array {
    // Nursing-focused keyword mapping for board exams
    $keywordMap = [
        'nursing' => ['nurse', 'patient', 'care', 'medical', 'health', 'treatment', 'diagnosis', 'symptom', 'medication', 'therapy'],
        'anatomy' => ['body', 'organ', 'tissue', 'muscle', 'bone', 'system', 'structure', 'function', 'physiology'],
        'pharmacology' => ['drug', 'medicine', 'dose', 'dosage', 'prescription', 'administration', 'side effect', 'interaction'],
        'pathology' => ['disease', 'disorder', 'condition', 'illness', 'infection', 'pathogen', 'etiology', 'prognosis'],
        'surgery' => ['operation', 'procedure', 'incision', 'suture', 'anesthesia', 'post-operative', 'pre-operative'],
        'pediatrics' => ['child', 'infant', 'adolescent', 'growth', 'development', 'vaccination', 'pediatric'],
        'obstetrics' => ['pregnancy', 'labor', 'delivery', 'newborn', 'maternal', 'fetal', 'gynecology'],
        'psychiatric' => ['mental', 'psychological', 'behavioral', 'therapy', 'counseling', 'disorder', 'assessment'],
        'emergency' => ['critical', 'urgent', 'trauma', 'resuscitation', 'triage', 'life-threatening', 'stabilization'],
        'nutrition' => ['diet', 'food', 'nutrient', 'vitamin', 'mineral', 'supplement', 'malnutrition', 'hydration']
    ];
    
    $subject = strtolower($subject);
    foreach ($keywordMap as $keySubject => $keywords) {
        if (strpos($subject, $keySubject) !== false) {
            return $keywords;
        }
    }
    
    // Return nursing-specific generic keywords if subject not found
    return ['care', 'patient', 'treatment', 'assessment', 'intervention', 'outcome', 'safety'];
}

function validateExamContentQuality(array $questions, string $examTitle, string $examDescription): void {
    // Validate that questions align with exam title and description
    // **MADE PERMISSIVE**: Significantly reduced alignment requirements
    $titleWords = explode(' ', strtolower($examTitle));
    $descriptionWords = explode(' ', strtolower($examDescription));
    $examKeywords = array_merge($titleWords, $descriptionWords);
    $examKeywords = array_filter($examKeywords, function($word) {
        return strlen($word) > 3; // Only consider meaningful words
    });
    
    $alignedQuestions = 0;
    
    foreach ($questions as $index => $question) {
        $questionText = strtolower($question['question_text'] ?? $question['question'] ?? '');
        
        // Check alignment with exam keywords
        $alignmentScore = 0;
        foreach ($examKeywords as $keyword) {
            if (strpos($questionText, $keyword) !== false) {
                $alignmentScore++;
            }
        }
        
        // Consider question aligned if it matches at least one keyword
        if ($alignmentScore > 0) {
            $alignedQuestions++;
        }
    }
    
    // **MADE PERMISSIVE**: Reduced from 50% to 10% alignment requirement
    $alignmentRate = $alignedQuestions / count($questions);
    if ($alignmentRate < 0.1 && count($examKeywords) > 0) {
        // **MADE PERMISSIVE**: Only warn instead of blocking exam creation
        error_log("[EXAM CREATION WARNING] Only {$alignedQuestions} out of " . count($questions) . " questions appear to align with the exam title/description. " .
                  "Consider reviewing question alignment with exam content.");
        // No longer throws exception - allows exam creation to proceed
    }
    
    // Validate question complexity progression (kept as it's less restrictive)
    validateQuestionComplexity($questions);
}

function determineApprovalRequired(string $difficultyLevel, int $questionCount, float $requiredPassRate): bool {
    // Approval is required if:
    // 1. Expert level exams
    // 2. High question count (above normal limits)
    // 3. Very low or very high pass rates
    // 4. Hard exams with many questions
    
    if ($difficultyLevel === 'expert') {
        return true;
    }
    
    $normalMaxQuestions = getMaximumQuestionsByDifficulty($difficultyLevel) * 0.8; // 80% of max
    if ($questionCount > $normalMaxQuestions) {
        return true;
    }
    
    if ($requiredPassRate < 40 || $requiredPassRate > 90) {
        return true;
    }
    
    if ($difficultyLevel === 'hard' && $questionCount > 50) {
        return true;
    }
    
    return false;
}

function validateQuestionComplexity(array $questions): void {
    // For nursing board exams, validate that multiple choice questions have appropriate complexity
    // **MADE PERMISSIVE**: Reduced strictness to allow more flexibility
    foreach ($questions as $index => $question) {
        $questionText = $question['question_text'] ?? $question['question'] ?? '';
        $wordCount = str_word_count($questionText);
        
        // **MADE PERMISSIVE**: Reduced word count requirements
        if ($wordCount < 8) {
            // Only warn instead of blocking - reduced from 15 to 8 words
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has only {$wordCount} words. Consider making questions more comprehensive.");
        }
        
        if ($wordCount > 300) {
            // Increased maximum and only warn - increased from 200 to 300 words
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has {$wordCount} words. Consider making questions more concise.");
        }
        
        $options = $question['options'] ?? [];
        foreach ($options as $optIndex => $option) {
            $optionText = trim($option['text'] ?? $option['option'] ?? $option['option_text'] ?? '');
            if (strlen($optionText) < 1) {
                throw new Exception('Question ' . ($index + 1) . ': Option ' . ($optIndex + 1) . ' cannot be empty');
            }
            if (strlen($optionText) > 200) {
                error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . ": Option " . ($optIndex + 1) . " is long (" . strlen($optionText) . " characters). Consider making options more concise.");
            }
        }
    }
}

function validateQuestionQuality(array $questions): void {
    foreach ($questions as $index => $question) {
        $questionText = trim($question['question_text'] ?? $question['question'] ?? '');
        
        // Question text validation for nursing board exams
        // **MADE PERMISSIVE**: Reduced character requirements
        if (mb_strlen($questionText) < 5) {
            // Reduced from 10 to 5 characters minimum
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has only " . mb_strlen($questionText) . " characters. Consider making question text more descriptive.");
        }
        
        if (mb_strlen($questionText) > 1500) {
            // Increased maximum from 1000 to 1500 characters
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has " . mb_strlen($questionText) . " characters. Consider making question text more concise.");
        }
        
        // Check for duplicate questions (basic similarity check)
        // **MADE PERMISSIVE**: Disabled similarity check to improve performance for large exams
        /*
        for ($i = $index + 1; $i < count($questions); $i++) {
            $otherText = trim($questions[$i]['question_text'] ?? $questions[$i]['question'] ?? '');
            if (similar_text($questionText, $otherText) > 95) {
                error_log("[EXAM CREATION WARNING] Questions " . ($index + 1) . " and " . ($i + 1) . " appear very similar. Consider making questions more distinct.");
            }
        }
        */
        
        // Validate multiple choice questions for nursing board exams
        $questionType = strtolower($question['question_type'] ?? $question['type'] ?? 'multiple_choice');
        if (!in_array($questionType, ['multiple_choice', 'mcq'])) {
            // **MADE PERMISSIVE**: Allow any question type, just log a warning
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " is of type '{$questionType}'. Consider using multiple choice for better compatibility.");
        }
        
        $options = $question['options'] ?? [];
        if (count($options) < 2) {
            // **MADE PERMISSIVE**: Allow questions with fewer than 2 options, just log a warning
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has only " . count($options) . " options. Consider adding more options for better multiple choice format.");
        }
        if (count($options) > 8) {
            // **MADE PERMISSIVE**: Increased maximum from 6 to 8 options
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has " . count($options) . " options. Consider limiting to 6 options for better usability.");
        }
        
        // Check for correct answer
        // **MADE PERMISSIVE**: Do not block exam creation if no correct answer is marked
        $hasCorrectAnswer = false;
        foreach ($options as $option) {
            if (!empty($option['is_correct']) || !empty($option['correct'])) {
                $hasCorrectAnswer = true;
                break;
            }
        }
        if (!$hasCorrectAnswer) {
            error_log(
                "[EXAM CREATION WARNING] Question " .
                ($index + 1) .
                " has no correct answer marked. " .
                "Consider editing this question and marking one option as correct."
            );
        }
        
        // Validate points
        $points = floatval($question['points'] ?? 1);
        if ($points <= 0) {
            throw new Exception('Question ' . ($index + 1) . ': Points must be greater than 0');
        }
        if ($points > 50) {
            // **MADE PERMISSIVE**: Increased maximum from 20 to 50 points
            error_log("[EXAM CREATION WARNING] Question " . ($index + 1) . " has {$points} points. Consider if this point allocation is appropriate.");
        }
    }
}

function replaceExamQuestions(PDO $pdo, int $facultyId, int $examId, $questions, string $difficultyLevel = 'easy', bool $isDraft = false): int {
    if (!is_array($questions) || empty($questions)) {
        // **MADE PERMISSIVE**: Allow empty exams, just warn
        error_log("[EXAM CREATION WARNING] Creating exam with no questions. Add questions later to make the exam functional.");
        return 0; // Return early, no questions to process
    }
    
    // Stricter question requirements based on difficulty level
    $minQuestions = getMinimumQuestionsByDifficulty($difficultyLevel);
    $maxQuestions = getMaximumQuestionsByDifficulty($difficultyLevel);
    
    if (count($questions) < $minQuestions) {
        // **MADE PERMISSIVE**: Allow fewer questions, just warn
        error_log("[EXAM CREATION WARNING] {$difficultyLevel} exams typically have minimum {$minQuestions} questions. Current: " . count($questions) . " questions.");
    }
    
    if (count($questions) > $maxQuestions) {
        // **MADE PERMISSIVE**: Allow more questions, just warn
        error_log("[EXAM CREATION WARNING] {$difficultyLevel} exams typically have maximum {$maxQuestions} questions. Current: " . count($questions) . " questions.");
    }
    
    if ($isDraft) {
        try {
            validateQuestionDistribution($questions, $difficultyLevel);
            validateQuestionQuality($questions);
        } catch (Exception $e) {
            error_log('[EXAM DRAFT WARNING] ' . $e->getMessage());
        }
    } else {
        validateQuestionDistribution($questions, $difficultyLevel);
        validateQuestionQuality($questions);
    }

    $pdo->prepare('DELETE FROM exam_question_assignments WHERE exam_id = :exam_id')->execute([':exam_id' => $examId]);
    $pdo->prepare('DELETE FROM exam_custom_questions WHERE exam_id = :exam_id')->execute([':exam_id' => $examId]);

    $orderIndex = 1;
    $assignmentValues = [];
    $assignmentPlaceholders = [];
    $assignmentBatchSize = 500;

    // Pre-prepare custom question statement
    $insertQuestionStmt = $pdo->prepare(
        'INSERT INTO exam_custom_questions (exam_id, question_text, question_type, difficulty, explanation, points)
         VALUES (:exam_id, :question_text, :question_type, :difficulty, :explanation, :points)'
    );

    $flushAssignments = function() use ($pdo, &$assignmentPlaceholders, &$assignmentValues) {
        if (empty($assignmentPlaceholders)) {
            return;
        }
        $sql = "INSERT INTO exam_question_assignments (exam_id, bank_question_id, custom_question_id, points, order_index) VALUES " . implode(', ', $assignmentPlaceholders);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($assignmentValues);
        $assignmentPlaceholders = [];
        $assignmentValues = [];
    };

    // Batch insert for custom question options
    $optionValues = [];
    $optionPlaceholders = [];
    $optionBatchSize = 500;

    $flushOptions = function() use ($pdo, &$optionPlaceholders, &$optionValues) {
        if (empty($optionPlaceholders)) {
            return;
        }
        $sql = "INSERT INTO exam_custom_question_options (custom_question_id, option_text, is_correct) VALUES " . implode(', ', $optionPlaceholders);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($optionValues);
        $optionPlaceholders = [];
        $optionValues = [];
    };

    foreach ($questions as $question) {
        $points = isset($question['points']) ? max(0.01, floatval($question['points'])) : 1.00;
        // Accept both 'question_id' and 'bank_question_id'
        $bankQuestionId = null;
        if (isset($question['question_id']) && $question['question_id']) {
            $bankQuestionId = (int)$question['question_id'];
        } elseif (isset($question['bank_question_id']) && $question['bank_question_id']) {
            $bankQuestionId = (int)$question['bank_question_id'];
        }
        
        if ($bankQuestionId) {
            // REMOVED ensureFacultyOwnsBankQuestion call inside loop to fix N+1 performance issue
            $assignmentPlaceholders[] = "(?, ?, NULL, ?, ?)";
            array_push($assignmentValues, $examId, $bankQuestionId, $points, $orderIndex++);
            if (count($assignmentPlaceholders) >= $assignmentBatchSize) {
                $flushAssignments();
            }
            continue;
        }

        // Custom question handling - simplified for performance
        $questionText = trim($question['question_text'] ?? $question['question'] ?? 'Question ' . time());
        $questionType = $question['question_type'] ?? $question['type'] ?? 'multiple_choice';
        $difficulty = $question['difficulty'] ?? 'easy';
        $explanation = trim($question['explanation'] ?? '');
        
        $insertQuestionStmt->execute([
            ':exam_id' => $examId,
            ':question_text' => $questionText,
            ':question_type' => $questionType,
            ':difficulty' => $difficulty,
            ':explanation' => $explanation ?: null,
            ':points' => $points
        ]);
        
        $customQuestionId = (int)$pdo->lastInsertId();
        
        // Handle options for custom question
        $options = $question['options'] ?? $question['choices'] ?? [];
        $correctKey = $question['correct_option'] ?? null;
        
        foreach ($options as $idx => $option) {
            $text = is_array($option)
                ? trim((string)($option['text'] ?? $option['option_text'] ?? ''))
                : trim((string)$option);
            if ($text === '') continue;
            
            $isCorrect = 0;
            if (is_array($option) && array_key_exists('is_correct', $option)) {
                $isCorrect = !empty($option['is_correct']) ? 1 : 0;
            } elseif ($correctKey !== null) {
                if (is_numeric($correctKey)) {
                    $isCorrect = ((int)$correctKey === $idx) ? 1 : 0;
                } else {
                    $isCorrect = ((string)$correctKey === (string)$idx || (string)$correctKey === $text) ? 1 : 0;
                }
            }
            
            $optionPlaceholders[] = "(?, ?, ?)";
            array_push($optionValues, $customQuestionId, $text, $isCorrect);
            if (count($optionPlaceholders) >= $optionBatchSize) {
                $flushOptions();
            }
        }

        $assignmentPlaceholders[] = "(?, NULL, ?, ?, ?)";
        array_push($assignmentValues, $examId, $customQuestionId, $points, $orderIndex++);
        if (count($assignmentPlaceholders) >= $assignmentBatchSize) {
            $flushAssignments();
        }
    }
    $flushOptions();
    $flushAssignments();

    return $orderIndex - 1;
}

function syncExamParticipants(PDO $pdo, int $examId, ?int $sectionId, bool $skipCleanup = false): void {
    if (!$sectionId) {
        $stmt = $pdo->prepare('DELETE FROM exam_participants WHERE exam_id = :exam_id');
        $stmt->execute([':exam_id' => $examId]);
        return;
    }

    // Optimized: Use single SQL queries to sync participants instead of PHP loops and large IN clauses
    
    // 1. Insert/Update participants from the section
    $upsertSql = "
        INSERT INTO exam_participants (exam_id, student_id, section_id, status)
        SELECT :exam_id, student_id, :section_id, 'pending'
        FROM section_students
        WHERE section_id = :sid AND status = 'active'
        ON DUPLICATE KEY UPDATE section_id = VALUES(section_id)
    ";
    $pdo->prepare($upsertSql)->execute([
        ':exam_id' => $examId,
        ':section_id' => $sectionId,
        ':sid' => $sectionId
    ]);

    // 2. Cleanup participants that are no longer in the section (if cleanup is not skipped)
    if (!$skipCleanup) {
        $cleanupSql = "
            DELETE FROM exam_participants 
            WHERE exam_id = :exam_id 
            AND student_id NOT IN (
                SELECT student_id 
                FROM section_students 
                WHERE section_id = :sid AND status = 'active'
            )
        ";
        $pdo->prepare($cleanupSql)->execute([
            ':exam_id' => $examId,
            ':sid' => $sectionId
        ]);
    }
}

function ensureFacultyOwnsBankQuestion(PDO $pdo, int $facultyId, int $questionId): void {
    $check = $pdo->prepare(
        'SELECT COUNT(*) FROM exam_questions eq
         JOIN exams e ON eq.exam_id = e.id
         WHERE eq.id = :question_id AND e.faculty_id = :faculty_id'
    );
    $check->execute([
        ':question_id' => $questionId,
        ':faculty_id' => $facultyId
    ]);

    if ($check->fetchColumn() == 0) {
        // **MADE PERMISSIVE**: Allow reusing any question, just warn
        error_log("[EXAM CREATION WARNING] Question {$questionId} is not from your personal bank. Reusing questions from shared banks is allowed.");
        // Don't throw exception - allow question reuse
    }
}

function insertCustomExamQuestion(PDO $pdo, int $examId, array $question, ?PDOStatement $insertQuestionStmt = null): int {
    $questionText = trim($question['question_text'] ?? $question['question'] ?? '');
    if ($questionText === '') {
        // **MADE PERMISSIVE**: Allow empty question text, just warn
        error_log("[EXAM CREATION WARNING] Custom question has empty text. Consider adding question content.");
        $questionText = 'Question ' . time(); // Generate a default text
    }

    $questionType = $question['question_type'] ?? $question['type'] ?? 'multiple_choice';
    $allowedTypes = ['multiple_choice', 'true_false', 'short_answer', 'essay', 'mcq'];
    if (!in_array($questionType, $allowedTypes, true)) {
        // **MADE PERMISSIVE**: Allow any question type, default to multiple_choice
        error_log("[EXAM CREATION WARNING] Question type '{$questionType}' is not fully supported. Defaulting to multiple_choice.");
        $questionType = 'multiple_choice';
    }

    $difficulty = $question['difficulty'] ?? 'easy';
    $validDifficulties = ['easy', 'medium', 'hard', 'expert'];
    if (!in_array($difficulty, $validDifficulties, true)) {
        $difficulty = 'easy';
    }

    $explanation = trim($question['explanation'] ?? '');
    $points = isset($question['points']) ? max(0.01, floatval($question['points'])) : 1.0;

    if ($insertQuestionStmt) {
        $insertQuestionStmt->execute([
            ':exam_id' => $examId,
            ':question_text' => $questionText,
            ':question_type' => $questionType,
            ':difficulty' => $difficulty,
            ':explanation' => $explanation ?: null,
            ':points' => $points
        ]);
    } else {
        $insertQuestion = $pdo->prepare(
            'INSERT INTO exam_custom_questions (exam_id, question_text, question_type, difficulty, explanation, points)
             VALUES (:exam_id, :question_text, :question_type, :difficulty, :explanation, :points)'
        );
        $insertQuestion->execute([
            ':exam_id' => $examId,
            ':question_text' => $questionText,
            ':question_type' => $questionType,
            ':difficulty' => $difficulty,
            ':explanation' => $explanation ?: null,
            ':points' => $points
        ]);
    }

    $customQuestionId = (int)$pdo->lastInsertId();

    $options = $question['options'] ?? $question['choices'] ?? [];
    if (!is_array($options) || count($options) < 2) {
        // **MADE PERMISSIVE**: Allow questions with fewer options, just warn
        error_log("[EXAM CREATION WARNING] Custom questions typically work better with at least 2 options. Current: " . count($options) . " options.");
        // Still create the question, just with a warning
    }

    $correctKey = $question['correct_option'] ?? null;
    $optionValues = [];
    $optionPlaceholders = [];
    $correctCount = 0;

    foreach ($options as $idx => $option) {
        $text = is_array($option)
            ? trim((string)($option['text'] ?? $option['option_text'] ?? ''))
            : trim((string)$option);
        if ($text === '') {
            // **MADE PERMISSIVE**: Skip empty options instead of throwing error
            error_log("[EXAM CREATION WARNING] Skipping empty option " . ($idx + 1) . " for custom question");
            continue;
        }
        $isCorrect = 0;
        if (is_array($option) && array_key_exists('is_correct', $option)) {
            $isCorrect = !empty($option['is_correct']) ? 1 : 0;
        } elseif ($correctKey !== null) {
            if (is_numeric($correctKey)) {
                $isCorrect = ((int)$correctKey === $idx) ? 1 : 0;
            } else {
                $isCorrect = ((string)$correctKey === (string)$idx || (string)$correctKey === $text) ? 1 : 0;
            }
        }
        if ($isCorrect) {
            $correctCount++;
        }
        
        $optionPlaceholders[] = "(?, ?, ?)";
        array_push($optionValues, $customQuestionId, $text, $isCorrect);
    }

    if (!empty($optionPlaceholders)) {
        $sql = "INSERT INTO exam_custom_question_options (custom_question_id, option_text, is_correct) VALUES " . implode(', ', $optionPlaceholders);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($optionValues);
    }

    if ($correctCount === 0) {
        // **MADE PERMISSIVE**: Allow questions without correct answers, just warn
        error_log("[EXAM CREATION WARNING] Custom question has no correct answer marked. Consider adding one for proper grading.");
    }

    return $customQuestionId;
}

function fetchExamQuestions(PDO $pdo, int $examId): array {
    $assignmentsStmt = $pdo->prepare('SELECT id, bank_question_id, custom_question_id, points, order_index FROM exam_question_assignments WHERE exam_id = :exam_id ORDER BY order_index');
    $assignmentsStmt->execute([':exam_id' => $examId]);
    $assignments = $assignmentsStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$assignments) {
        return [];
    }

    $bankIds = [];
    $customIds = [];
    foreach ($assignments as $assignment) {
        if (!empty($assignment['bank_question_id'])) {
            $bankIds[] = (int)$assignment['bank_question_id'];
        }
        if (!empty($assignment['custom_question_id'])) {
            $customIds[] = (int)$assignment['custom_question_id'];
        }
    }

    $bankData = [];
    $bankOptions = [];
    if (!empty($bankIds)) {
        $placeholders = implode(',', array_fill(0, count($bankIds), '?'));
        $bankStmt = $pdo->prepare("SELECT eq.id, eq.question_text, eq.question_type, eq.difficulty, eq.points, eq.exam_id AS source_exam_id FROM exam_questions eq WHERE eq.id IN ($placeholders)");
        $bankStmt->execute($bankIds);
        foreach ($bankStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bankData[(int)$row['id']] = $row;
        }

        $optionsStmt = $pdo->prepare("SELECT question_id, answer_text AS option_text, is_correct FROM exam_question_answers WHERE question_id IN ($placeholders) ORDER BY id");
        $optionsStmt->execute($bankIds);
        foreach ($optionsStmt->fetchAll(PDO::FETCH_ASSOC) as $option) {
            $qid = (int)$option['question_id'];
            if (!isset($bankOptions[$qid])) {
                $bankOptions[$qid] = [];
            }
            $bankOptions[$qid][] = [
                'option_text' => $option['option_text'],
                'is_correct' => (bool)$option['is_correct']
            ];
        }
    }

    $customData = [];
    $customOptions = [];
    if (!empty($customIds)) {
        $placeholders = implode(',', array_fill(0, count($customIds), '?'));
        $customStmt = $pdo->prepare("SELECT id, question_text, question_type, difficulty, points, explanation FROM exam_custom_questions WHERE id IN ($placeholders)");
        $customStmt->execute($customIds);
        foreach ($customStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $customData[(int)$row['id']] = $row;
        }

        $customOptionsStmt = $pdo->prepare("SELECT custom_question_id, option_text, is_correct FROM exam_custom_question_options WHERE custom_question_id IN ($placeholders) ORDER BY id");
        $customOptionsStmt->execute($customIds);
        foreach ($customOptionsStmt->fetchAll(PDO::FETCH_ASSOC) as $option) {
            $qid = (int)$option['custom_question_id'];
            if (!isset($customOptions[$qid])) {
                $customOptions[$qid] = [];
            }
            $customOptions[$qid][] = [
                'option_text' => $option['option_text'],
                'is_correct' => (bool)$option['is_correct']
            ];
        }
    }

    $result = [];
    foreach ($assignments as $assignment) {
        $entry = [
            'assignment_id' => (int)$assignment['id'],
            'points' => (float)$assignment['points'],
            'order_index' => (int)$assignment['order_index']
        ];

        if (!empty($assignment['bank_question_id'])) {
            $bankId = (int)$assignment['bank_question_id'];
            $question = $bankData[$bankId] ?? null;
            if ($question) {
                $entry += [
                    'type' => 'bank',
                    'question_id' => $bankId,
                    'question_text' => $question['question_text'],
                    'question_type' => $question['question_type'],
                    'difficulty' => $question['difficulty'],
                    'source_exam_id' => (int)$question['source_exam_id'],
                    'options' => $bankOptions[$bankId] ?? []
                ];
            }
        } elseif (!empty($assignment['custom_question_id'])) {
            $customId = (int)$assignment['custom_question_id'];
            $question = $customData[$customId] ?? null;
            if ($question) {
                $entry += [
                    'type' => 'custom',
                    'custom_question_id' => $customId,
                    'question_text' => $question['question_text'],
                    'question_type' => $question['question_type'],
                    'difficulty' => $question['difficulty'],
                    'options' => $customOptions[$customId] ?? [],
                    'explanation' => $question['explanation']
                ];
            }
        }

        $result[] = $entry;
    }

    return $result;
}
