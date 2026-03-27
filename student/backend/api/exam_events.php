<?php
// student/backend/api/exam_events.php
// Records client-side exam violation events. Safe to call even without DB; logs to file.
// Auth: student required

// Force timezone
@date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

@ini_set('display_errors', '0');
@ini_set('html_errors', '0');

if (!headers_sent()) { @ob_start(); }

$emit = function(array $payload, int $status = 200){
    try { while (ob_get_level() > 0) { @ob_end_clean(); } } catch (Throwable $e) {}
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

try { AuthMiddleware::requireRole('student'); }
catch (Throwable $e) { $emit(['success'=>false,'message'=>'Unauthorized'], 401); }

$userId = AuthMiddleware::getCurrentUserId();

// Parse JSON body
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // List events for current user
    $examId = isset($_GET['examId']) ? (string)$_GET['examId'] : null;
    $sessionId = isset($_GET['sessionId']) ? (string)$_GET['sessionId'] : null;
    $limit = isset($_GET['limit']) ? max(1, min(500, (int)$_GET['limit'])) : 100;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $pageSize = isset($_GET['pageSize']) ? max(1, min(200, (int)$_GET['pageSize'])) : null; // if provided, overrides limit behavior
    if ($pageSize !== null) { $limit = $pageSize + 1; }
    $offset = ($pageSize !== null) ? ($page - 1) * $pageSize : 0;

    $items = [];
    // Try DB first
    try {
        require_once __DIR__ . '/../../../config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        if ($pdo) {
            $where = ['user_id = :uid'];
            $params = [':uid' => (string)$userId];
            if ($examId) { $where[] = 'exam_id = :eid'; $params[':eid'] = $examId; }
            if ($sessionId) { $where[] = 'session_id = :sid'; $params[':sid'] = $sessionId; }
            $sql = 'SELECT user_id, exam_id, session_id, type, meta_json, ip_address, user_agent, created_at
                    FROM exam_session_events
                    WHERE '.implode(' AND ', $where).' ORDER BY id DESC LIMIT '.($offset > 0 ? ':off,' : '').':lim';
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k=>$v) { $stmt->bindValue($k, $v); }
            if ($offset > 0) { $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT); }
            $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $items[] = [
                    'ts' => date('c', strtotime($r['created_at'])),
                    'user_id' => $r['user_id'],
                    'exam_id' => $r['exam_id'],
                    'session_id' => $r['session_id'],
                    'type' => $r['type'],
                    'meta' => $r['meta_json'] ? json_decode($r['meta_json'], true) : null,
                    'ip' => $r['ip_address'],
                    'ua' => $r['user_agent'],
                ];
            }
            $hasMore = false;
            if ($pageSize !== null && count($items) > $pageSize) { $hasMore = true; $items = array_slice($items, 0, $pageSize); }
            $emit(['success'=>true, 'items'=>$items, 'page'=>$page, 'pageSize'=>$pageSize ?? $limit, 'hasMore'=>$hasMore]);
        }
    } catch (Throwable $e) { /* continue to log fallback */ }

    // Fallback: read from log file
    $logFile = __DIR__ . '/../../../logs/exam_events.log';
    if (!is_file($logFile)) { $emit(['success'=>true,'items'=>[]]); }
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) ?: [];
    $lines = array_reverse($lines); // newest first
    $collected = 0; $skipped = 0; $window = $limit * 5; $scanned = 0;
    foreach ($lines as $line) {
      if ($scanned++ > $window && $pageSize !== null) break; // stop scanning after a window
      $row = json_decode($line, true);
      if (!is_array($row)) continue;
      if ((string)($row['user_id']??'') !== (string)$userId) continue;
      if ($examId && (string)($row['exam_id']??'') !== $examId) continue;
      if ($sessionId && (string)($row['session_id']??'') !== $sessionId) continue;
      if ($pageSize !== null) {
        if ($skipped < $offset) { $skipped++; continue; }
        if ($collected < $limit) { $items[] = $row; $collected++; if ($collected >= $limit) break; }
      } else {
        $items[] = $row; if (count($items) >= $limit) break;
      }
    }
    $hasMore = false;
    if ($pageSize !== null && count($items) > $pageSize) { $hasMore = true; $items = array_slice($items, 0, $pageSize); }
    $emit(['success'=>true,'items'=>$items, 'page'=>$page, 'pageSize'=>$pageSize ?? $limit, 'hasMore'=>$hasMore]);
}

// POST: record event
$raw = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) { $emit(['success'=>false,'message'=>'Invalid JSON'], 400); }

$type = isset($data['type']) ? (string)$data['type'] : '';
$examId = isset($data['exam_id']) ? (string)$data['exam_id'] : null;
session_start();
$sessionId = isset($data['session_id']) ? (string)$data['session_id'] : (session_id() ?: null);
$meta = isset($data['meta']) && is_array($data['meta']) ? $data['meta'] : [];
$ts = date('c');

if ($type === '') { $emit(['success'=>false,'message'=>'Missing type'], 400); }

// Write to log file (always)
$logFile = __DIR__ . '/../../../logs/exam_events.log';
try {
    $dir = dirname($logFile);
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $entry = [
        'ts' => $ts,
        'user_id' => $userId,
        'exam_id' => $examId,
        'session_id' => $sessionId,
        'type' => $type,
        'meta' => $meta,
        'ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
    ];
    file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND);
} catch (Throwable $e) {
    // continue
}

// Optional DB write (best-effort)
try {
    require_once __DIR__ . '/../../../config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    if ($pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS exam_session_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(64) NOT NULL,
            exam_id VARCHAR(64) NULL,
            session_id VARCHAR(128) NULL,
            type VARCHAR(64) NOT NULL,
            meta_json JSON NULL,
            ip_address VARCHAR(64) NULL,
            user_agent TEXT NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $stmt = $pdo->prepare("INSERT INTO exam_session_events (user_id, exam_id, session_id, type, meta_json, ip_address, user_agent, created_at)
            VALUES (:uid, :eid, :sid, :type, :meta, :ip, :ua, NOW())");
        $stmt->execute([
            ':uid' => (string)$userId,
            ':eid' => $examId,
            ':sid' => $sessionId,
            ':type' => $type,
            ':meta' => json_encode($meta),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);

        // --- Notification Logic ---
        $violationTypes = ['violation', 'focus_loss', 'fullscreen_exit', 'shortcut_blocked', 'terminated_focus_loss', 'webcam_disconnected'];
        
        // Check if exam is already submitted or completed to prevent false violations
        $isSubmitted = false;
        try {
            $chkStatus = $pdo->prepare("SELECT status FROM exam_session_states WHERE user_id = :uid AND exam_id = :eid LIMIT 1");
            $chkStatus->execute([':uid' => $userId, ':eid' => $examId]);
            $status = $chkStatus->fetchColumn();
            if ($status === 'submitted' || $status === 'completed') {
                $isSubmitted = true;
            }
        } catch (Throwable $_) {}

        if (in_array($type, $violationTypes) && !$isSubmitted) {
            // Insert into violations table for analytics
            $severity = 'medium';
            $vType = $type;
            $desc = "Automatically detected $type violation";
            
            // Refine generic 'violation' type using metadata
            if ($type === 'violation' && isset($meta['type'])) {
                $subType = $meta['type'];
                if ($subType === 'webcam_disconnected') {
                    $vType = 'Camera Violation';
                    $desc = "Camera disconnected during exam";
                    $severity = 'high';
                } elseif ($subType === 'focus_loss') {
                    $vType = 'Focus Loss';
                    $desc = "User navigated away from exam window";
                }
            }

            if ($type === 'terminated_focus_loss') {
                $severity = 'critical';
                $vType = 'Termination';
            } elseif ($type === 'fullscreen_exit') {
                $severity = 'high';
            } elseif ($type === 'shortcut_blocked') {
                $severity = 'low';
            }

            // Extract evidence URL from root or meta
            $evidenceUrl = null;
            if (isset($data['evidenceUrl'])) {
                $evidenceUrl = (string)$data['evidenceUrl'];
            } elseif (isset($meta['screenshot'])) {
                $evidenceUrl = (string)$meta['screenshot'];
            }

            try {
                // Try to insert with student_id if column exists (preferred)
                try {
                    $vStmt = $pdo->prepare("INSERT INTO violations (exam_session_id, student_id, type, severity, description, evidence_path, detected_at) VALUES (:sid, :uid, :type, :sev, :desc, :evidence, NOW())");
                    $vStmt->execute([
                        ':sid' => $sessionId,
                        ':uid' => $userId,
                        ':type' => $vType,
                        ':sev' => $severity,
                        ':desc' => $desc,
                        ':evidence' => $evidenceUrl
                    ]);
                } catch (Throwable $e1) {
                    // Fallback: maybe student_id or evidence_path is missing
                     $vStmt = $pdo->prepare("INSERT INTO violations (exam_session_id, type, severity, description, evidence_path, detected_at) VALUES (:sid, :type, :sev, :desc, :evidence, NOW())");
                     $vStmt->execute([
                        ':sid' => $sessionId,
                        ':type' => $vType,
                        ':sev' => $severity,
                        ':desc' => $desc,
                        ':evidence' => $evidenceUrl
                     ]);
                }
            } catch (Throwable $e) {
                // Fallback for old schema if evidence_path column doesn't exist
                try {
                     $vStmt = $pdo->prepare("INSERT INTO violations (exam_session_id, type, severity, description, detected_at) VALUES (:sid, :type, :sev, :desc, NOW())");
                     $vStmt->execute([
                        ':sid' => $sessionId,
                        ':type' => $vType,
                        ':sev' => $severity,
                        ':desc' => $desc
                     ]);
                } catch (Throwable $ex) {
                     error_log("Failed to insert violation: " . $ex->getMessage());
                }
            }

            require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/notifications/Notifier.php';
            
            // Get Student Name and Exam Title and Creator
            $infoStmt = $pdo->prepare("SELECT CONCAT(u.first_name, ' ', u.last_name) as student_name, e.title as exam_title, e.created_by_id, e.course_id 
                                   FROM users u 
                                   LEFT JOIN exams e ON e.id = :eid 
                                   WHERE u.id = :uid");
            $infoStmt->execute([':eid' => $examId, ':uid' => $userId]);
            $info = $infoStmt->fetch(PDO::FETCH_ASSOC);

            if ($info) {
                $sName = $info['student_name'] ?: "Student ID $userId";
                $eTitle = $info['exam_title'] ?: "Exam ID $examId";
                $creatorId = $info['created_by_id'];
                $courseId = isset($info['course_id']) ? $info['course_id'] : null;

                // Determine which faculty to notify (Section Faculty > Exam Creator)
                $facultyId = $creatorId; // Default fallback
                $sectionName = null;
                try {
                    // Try to find faculty via active section assignment
                    $facStmt = $pdo->prepare("SELECT sf.faculty_id, s.name as section_name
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
                     if ($fRow = $facStmt->fetch(PDO::FETCH_ASSOC)) {
                         $facultyId = $fRow['faculty_id'];
                         $sectionName = $fRow['section_name'];
                     }
                } catch (Throwable $e) {
                    // Fallback to creator if section lookup fails
                }
                
                $notifTitle = 'Exam Violation';
                $sNameWithSection = $sectionName ? "$sName ($sectionName)" : $sName;
                $msg = "Violation detected: $sNameWithSection in '$eTitle' (Type: $type)";
                
                if ($type === 'terminated_focus_loss') {
                     $notifTitle = 'Exam Terminated';
                     $msg = "SYSTEM ACTION: $sNameWithSection was terminated from '$eTitle' due to multiple violations.";
                } elseif ($type === 'violation') {
                     $count = isset($meta['count']) ? $meta['count'] : '?';
                     $subType = isset($meta['type']) ? $meta['type'] : '';
                     
                     $violationLabel = "Violation";
                     if ($subType === 'webcam_disconnected') {
                         $violationLabel = "Camera Violation";
                     } elseif ($subType === 'focus_loss') {
                         $violationLabel = "Focus Loss";
                     }
                     
                     $msg = "$violationLabel #$count detected: $sNameWithSection in '$eTitle'";
                     if (is_numeric($count) && $count >= 2) {
                         $notifTitle = 'Termination Triggered';
                         $msg .= ". Threshold reached - System terminating exam.";
                     }
                }
                
                $notifier = new Notifier($pdo);
                // Notify Admins
                $notifier->notifyAdmins($msg, false, 'danger', $notifTitle, "/NewFolder/admin/frontend/views/violation_history.php?exam_id=$examId");

                // Notify Faculty
                if ($facultyId) {
                    $sNameEncoded = urlencode($sName);
                    $link = "/NewFolder/faculty/frontend/views/students_management.php?exam_id=$examId&student_id=$userId&student_name=$sNameEncoded&tab=violations";
                    if ($courseId) {
                        $link .= "&course_id=$courseId";
                    }
                    $notifier->notifyUsers([(int)$facultyId], $msg, 'warning', $notifTitle, $link);
                }
            }
        }
    }
} catch (Throwable $e) {
    // ignore DB errors; logging to file is sufficient
}

$emit(['success'=>true]);
