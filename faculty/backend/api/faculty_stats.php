<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

// Initialize session safely
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

// Auth check: faculty/admin only
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}
$role = strtolower((string)($_SESSION['role'] ?? ''));
if (!in_array($role, ['faculty','admin','super_admin'], true)) {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Forbidden']);
    exit;
}

$facultyId = (int)$_SESSION['user_id'];

// Connect DB
try {
    $pdo = new PDO('mysql:host=localhost;dbname=exam_system;charset=utf8mb4','root','',[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_INIT_COMMAND=>"SET time_zone = '+08:00'"
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Database connection failed']);
    exit;
}

// Helpers
$tableExists = function($t) use ($pdo){
    try { $s=$pdo->prepare("SHOW TABLES LIKE ?"); $s->execute([$t]); return (bool)$s->fetch(PDO::FETCH_NUM); } catch(Throwable $e){ return false; }
};
$colExists = function($t,$c) use ($pdo){
    try { $s=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?"); $s->execute([$t,$c]); return ((int)$s->fetchColumn()>0); } catch(Throwable $e){ return false; }
};

try {
    // Safeguard required tables
    $hasSF = $tableExists('section_faculty');
    $hasSS = $tableExists('section_students');
    if (!$hasSF || !$hasSS) {
        echo json_encode(['success'=>true,'stats'=>[
            'total_students'=>0,
            'recent_students'=>0,
            'active_exams'=>0,
            'pending_violations'=>0,
            'timestamp'=>date('Y-m-d H:i:s')
        ], 'breakdown'=>[]]);
        exit;
    }

    // Total unique students
    $statusColSS = $colExists('section_students','status');
    $statusColSF = $colExists('section_faculty','status');
    $activeCondSS = $statusColSS ? "ss.status = 'active'" : '1=1';
    $activeCondSF = $statusColSF ? "sf.status = 'active'" : '1=1';
    
    $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
    $sectionCond = $sectionId > 0 ? "AND ss.section_id = :sid" : "";

    $sqlTotal = "SELECT COUNT(DISTINCT ss.student_id) AS total
                 FROM section_students ss
                 JOIN section_faculty sf ON sf.section_id = ss.section_id
                 WHERE sf.faculty_id = :fid AND {$activeCondSF} AND {$activeCondSS} {$sectionCond}";
    $st = $pdo->prepare($sqlTotal);
    $paramsTotal = [':fid'=>$facultyId];
    if ($sectionId > 0) { $paramsTotal[':sid'] = $sectionId; }
    $st->execute($paramsTotal);
    $total = (int)($st->fetchColumn() ?: 0);

    // Recent students (this semester) if enrolled_at exists
    $recent = 0;
    if ($colExists('section_students','enrolled_at')) {
        // Approximate current semester: last 120 days
        $st2 = $pdo->prepare("SELECT COUNT(DISTINCT ss.student_id) FROM section_students ss JOIN section_faculty sf ON sf.section_id = ss.section_id WHERE sf.faculty_id = :fid AND {$activeCondSF} AND {$activeCondSS} AND ss.enrolled_at >= DATE_SUB(NOW(), INTERVAL 120 DAY) {$sectionCond}");
        $st2->execute($paramsTotal);
        $recent = (int)($st2->fetchColumn() ?: 0);
    }

    // Active exams for faculty
    $activeExams = 0;
    if ($tableExists('exams')) {
        $hasCreatedBy = $colExists('exams','created_by_id');
        $hasFacultyCol = $colExists('exams','faculty_id');
        $ownerCond = $hasCreatedBy ? 'created_by_id = :fid' : ($hasFacultyCol ? 'faculty_id = :fid' : '1=0');
        
        $examSectionCond = "";
        $examParams = [':fid'=>$facultyId];
        
        if ($sectionId > 0) {
            // Try to filter exams by section
            if ($colExists('exams', 'section_id')) {
                $examSectionCond = "AND section_id = :sid";
                $examParams[':sid'] = $sectionId;
            } elseif ($colExists('exams', 'course_id')) {
                // Try to find course_id from section
                $courseId = 0;
                if ($colExists('sections', 'course_id')) {
                    $stC = $pdo->prepare("SELECT course_id FROM sections WHERE id = ?");
                    $stC->execute([$sectionId]);
                    $courseId = (int)$stC->fetchColumn();
                } elseif ($colExists('section_faculty', 'course_id')) {
                    $stC = $pdo->prepare("SELECT course_id FROM section_faculty WHERE section_id = ? AND faculty_id = ? LIMIT 1");
                    $stC->execute([$sectionId, $facultyId]);
                    $courseId = (int)$stC->fetchColumn();
                }
                
                if ($courseId > 0) {
                    $examSectionCond = "AND course_id = :cid";
                    $examParams[':cid'] = $courseId;
                }
            }
        }
        
        $st3 = $pdo->prepare("SELECT COUNT(*) FROM exams WHERE ({$ownerCond}) AND start_time <= NOW() AND end_time > NOW() {$examSectionCond}");
        $st3->execute($examParams);
        $activeExams = (int)($st3->fetchColumn() ?: 0);
    }

    // Pending violations
    $pendingViolations = 0;
    if ($tableExists('violations') && $tableExists('exam_sessions') && $tableExists('exams') && $tableExists('sections') && $tableExists('section_students')) {
        
        $baseJoins = " JOIN exam_sessions es ON v.exam_session_id = es.id
                       JOIN exams ex ON es.exam_id = ex.id
                       JOIN sections s ON s.course_id = ex.course_id
                       JOIN section_students ss ON s.id = ss.section_id AND ss.student_id = es.student_id";
        
        $violationsSql = "SELECT COUNT(DISTINCT v.id) FROM violations v " . $baseJoins;
        // Use 'pending' status to match violations_statistics.php
        $violationsParams = [':status' => 'pending'];
        $whereClause = " WHERE v.status = :status";
        
        if ($sectionId > 0) {
            $whereClause .= " AND s.id = :sid";
            $violationsParams[':sid'] = $sectionId;
        } else {
            // Filter by faculty's sections if no specific section selected
            $violationsSql .= " JOIN section_faculty sf ON s.id = sf.section_id";
            $whereClause .= " AND sf.faculty_id = :fid AND sf.status = 'active'";
            $violationsParams[':fid'] = $facultyId;
        }
        
        // Ensure student is active in section
        $whereClause .= " AND ss.status = 'active'";
        
        $violationsSql .= $whereClause;
        
        $stV = $pdo->prepare($violationsSql);
        $stV->execute($violationsParams);
        $pendingViolations = (int)$stV->fetchColumn();
    } elseif ($tableExists('violations')) {
        // Fallback simple count if relational tables missing
        $stV = $pdo->prepare("SELECT COUNT(*) FROM violations WHERE status = 'pending'");
        $stV->execute();
        $pendingViolations = (int)$stV->fetchColumn();
    }

    // Breakdown by section
    $labelColParts = [];
    $hasSections = $tableExists('sections');
    if ($hasSections) {
        $hasCode = $colExists('sections','code');
        $hasName = $colExists('sections','name');
        if ($hasCode && $hasName) { $labelColParts[] = "COALESCE(s.code, s.name)"; }
        elseif ($hasCode) { $labelColParts[] = 's.code'; }
        elseif ($hasName) { $labelColParts[] = 's.name'; }
    }
    $labelExpr = !empty($labelColParts) ? implode(', ', $labelColParts) : "CONCAT('Section ', ss.section_id)";
    $sqlBreakdown = "SELECT ss.section_id, {$labelExpr} AS section_label, COUNT(DISTINCT ss.student_id) AS student_count
                     FROM section_students ss
                     JOIN section_faculty sf ON sf.section_id = ss.section_id
                     " . ($hasSections ? "LEFT JOIN sections s ON s.id = ss.section_id" : "") . "
                     WHERE sf.faculty_id = :fid AND {$activeCondSF} AND {$activeCondSS}
                     GROUP BY ss.section_id " . ($hasSections ? ", section_label" : "") . "
                     ORDER BY student_count DESC, section_label";
    $st4 = $pdo->prepare($sqlBreakdown);
    $st4->execute([':fid'=>$facultyId]);
    $breakdown = $st4->fetchAll(PDO::FETCH_ASSOC) ?: [];

    echo json_encode([
        'success'=>true,
        'stats'=>[
            'total_students'=>$total,
            'recent_students'=>$recent,
            'active_exams'=>$activeExams,
            'pending_violations'=>$pendingViolations,
            'timestamp'=>date('Y-m-d H:i:s')
        ],
        'breakdown'=>$breakdown
    ]);
} catch (Throwable $e) {
    error_log('faculty_stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to compute stats']);
}
?>

