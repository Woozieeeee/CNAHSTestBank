<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/NewFolder','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$role = strtolower((string)($_SESSION['role'] ?? ''));
if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

try {
    $pdo = new PDO('mysql:host=localhost;dbname=exam_system;charset=utf8mb4','root','',[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_INIT_COMMAND=>"SET time_zone = '+08:00'"
    ]);
} catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB connection failed']); exit; }

$tableExists = function($t) use ($pdo){ try { $s=$pdo->prepare("SHOW TABLES LIKE ?"); $s->execute([$t]); return (bool)$s->fetch(PDO::FETCH_NUM); } catch(Throwable $e){ return false; } };
$colExists = function($t,$c) use ($pdo){ try { $s=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?"); $s->execute([$t,$c]); return ((int)$s->fetchColumn()>0); } catch(Throwable $e){ return false; } };

$activities = [];
$limit = max(5, (int)($_GET['limit'] ?? 10));
$sinceDays = max(1, (int)($_GET['days'] ?? 7));
$sinceExpr = "DATE_SUB(NOW(), INTERVAL {$sinceDays} DAY)";

try {
    // Student role activities
    if ($role === 'student') {
        // Completed exam sessions
        if ($tableExists('exam_sessions')) {
            $hasCompleted = $colExists('exam_sessions','status');
            $hasStudent   = $colExists('exam_sessions','student_id');
            $hasUpdated   = $colExists('exam_sessions','updated_at');
            $timeCol      = $hasUpdated ? 'updated_at' : 'created_at';
            $sql = "SELECT 'exam_completed' AS type, es.exam_id, e.title AS title, es.score AS meta, es.{$timeCol} AS ts
                    FROM exam_sessions es LEFT JOIN exams e ON e.id = es.exam_id
                    WHERE es.student_id = :uid " . ($hasCompleted ? "AND es.status = 'completed'" : "") . " AND es.{$timeCol} >= {$sinceExpr}
                    ORDER BY es.{$timeCol} DESC LIMIT :lim";
            $st = $pdo->prepare($sql); $st->bindValue(':uid',$userId,PDO::PARAM_INT); $st->bindValue(':lim',$limit,PDO::PARAM_INT); $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $activities[] = [
                    'icon'=>'check-circle','color'=>'success',
                    'title'=>($row['title'] ?? 'Exam Completed'),
                    'description'=> isset($row['meta']) && $row['meta']!==null ? ('Score: '.round((float)$row['meta']).'%') : 'Completed an exam',
                    'timestamp'=>$row['ts'] ?? date('Y-m-d H:i:s')
                ];
            }
        }
    } else { // Faculty/Admin
        // New enrollments in faculty sections
        if ($tableExists('section_students') && $tableExists('section_faculty')) {
            $hasEnrolledAt = $colExists('section_students','enrolled_at');
            $timeCol = $hasEnrolledAt ? 'ss.enrolled_at' : 'sf.assigned_at';
            $sql = "SELECT 'enrollment' AS type, {$timeCol} AS ts, s.code AS section_code, ss.student_id
                    FROM section_students ss JOIN section_faculty sf ON sf.section_id = ss.section_id
                    LEFT JOIN sections s ON s.id = ss.section_id
                    WHERE sf.faculty_id = :fid AND {$timeCol} >= {$sinceExpr}
                    ORDER BY {$timeCol} DESC LIMIT :lim";
            $st = $pdo->prepare($sql); $st->bindValue(':fid',$userId,PDO::PARAM_INT); $st->bindValue(':lim',$limit,PDO::PARAM_INT); $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $activities[] = [
                    'icon'=>'user-plus','color'=>'primary',
                    'title'=>'New Enrollment',
                    'description'=> 'Student joined section ' . ($row['section_code'] ?? '—'),
                    'timestamp'=>$row['ts'] ?? date('Y-m-d H:i:s')
                ];
            }
        }

        // Violations in last period
        if ($tableExists('violations')) {
            $sql = "SELECT 'violation' AS type, v.violation_type, v.created_at AS ts
                    FROM violations v WHERE v.created_at >= {$sinceExpr}
                    ORDER BY v.created_at DESC LIMIT :lim";
            $st = $pdo->prepare($sql); $st->bindValue(':lim',$limit,PDO::PARAM_INT); $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $activities[] = [
                    'icon'=>'exclamation-triangle','color'=>'warning',
                    'title'=>'Violation Reported',
                    'description'=> 'Type: ' . ($row['violation_type'] ?? 'Unknown'),
                    'timestamp'=>$row['ts'] ?? date('Y-m-d H:i:s')
                ];
            }
        }

        // Exams created/updated
        if ($tableExists('exams')) {
            $hasCreatedBy = $colExists('exams','created_by_id');
            $hasUpdatedAt = $colExists('exams','updated_at');
            $ownerCond = $hasCreatedBy ? 'created_by_id = :fid' : ($colExists('exams','faculty_id') ? 'faculty_id = :fid' : '1=0');
            $timeCol = $hasUpdatedAt ? 'updated_at' : 'created_at';
            $sql = "SELECT 'exam_update' AS type, title, {$timeCol} AS ts FROM exams WHERE {$ownerCond} AND {$timeCol} >= {$sinceExpr} ORDER BY {$timeCol} DESC LIMIT :lim";
            $st = $pdo->prepare($sql); $st->bindValue(':fid',$userId,PDO::PARAM_INT); $st->bindValue(':lim',$limit,PDO::PARAM_INT); $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $activities[] = [
                    'icon'=>'file-alt','color'=>'info',
                    'title'=>$row['title'] ?? 'Exam Updated',
                    'description'=>'Exam updated',
                    'timestamp'=>$row['ts'] ?? date('Y-m-d H:i:s')
                ];
            }
        }
    }

    // Sort and cap
    usort($activities, function($a,$b){ return strtotime($b['timestamp']) - strtotime($a['timestamp']); });
    $activities = array_slice($activities, 0, $limit);

    echo json_encode(['success'=>true,'activities'=>$activities,'timestamp'=>date('Y-m-d H:i:s')]);
} catch (Throwable $e) {
    error_log('recent_activity error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to load activities']);
}
?>

