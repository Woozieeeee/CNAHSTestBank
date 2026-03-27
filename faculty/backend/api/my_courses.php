<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

// Start session under admin_session for faculty portal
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

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
try {
    AuthMiddleware::requireRole('faculty');
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$facultyId = (int)($_SESSION['user_id'] ?? 0);

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Helpers
$tableExists = function($name) use ($pdo) {
    try { $st = $pdo->prepare('SHOW TABLES LIKE ?'); $st->execute([$name]); return (bool)$st->fetch(PDO::FETCH_NUM); } catch (Throwable $e) { return false; }
};
$colExists = function($t,$c) use ($pdo){
    try { $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?"); $st->execute([$t,$c]); return ((int)$st->fetchColumn()>0); } catch(Throwable $e){ return false; }
};

$items = [];

try {
    // 1) Primary: faculty_courses
    if ($tableExists('faculty_courses')) {
        $colsFC = [];
        foreach(['course_id','course_code','course_name','status'] as $c) {
            if ($colExists('faculty_courses', $c)) $colsFC[$c] = true;
        }

        $hasCourses = $tableExists('courses');
        $colsC = [];
        if ($hasCourses) {
            foreach(['id','course_code','course_name'] as $c) {
                if ($colExists('courses', $c)) $colsC[$c] = true;
            }
        }

        $select = [];
        $join = "";

        // ID
        $select[] = isset($colsFC['course_id']) ? 'fc.course_id' : 'NULL as course_id';

        // Code
        if ($hasCourses && isset($colsC['course_code']) && isset($colsFC['course_id'])) {
             $term = isset($colsFC['course_code']) ? "COALESCE(NULLIF(fc.course_code,''), c.course_code)" : "c.course_code";
             $select[] = "$term AS course_code";
        } else {
             $select[] = isset($colsFC['course_code']) ? "fc.course_code" : "NULL AS course_code";
        }

        // Name
        if ($hasCourses && isset($colsC['course_name']) && isset($colsFC['course_id'])) {
             $term = isset($colsFC['course_name']) ? "COALESCE(NULLIF(fc.course_name,''), c.course_name)" : "c.course_name";
             $select[] = "$term AS course_name";
             
             // Add JOIN
             if (isset($colsC['id'])) {
                 $join = " LEFT JOIN courses c ON fc.course_id = c.id ";
             }
        } else {
             $select[] = isset($colsFC['course_name']) ? "fc.course_name" : "NULL AS course_name";
        }

        $where = "WHERE fc.faculty_id = :fid";
        if (isset($colsFC['status'])) {
            $where .= " AND (fc.status IS NULL OR fc.status = 'active')";
        }

        $sql = "SELECT DISTINCT " . implode(',', $select) . " FROM faculty_courses fc $join $where";
        
        try {
            $st = $pdo->prepare($sql);
            $st->execute([':fid'=>$facultyId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $r) {
                $name = $r['course_name'];
                if (empty($name) && !empty($r['course_code'])) $name = $r['course_code'];
                
                if (!empty($name)) {
                    $items[] = [
                        'id' => $r['course_id'] ?? null,
                        'course_code' => $r['course_code'] ?? null,
                        'course_name' => $name
                    ];
                }
            }
        } catch (Exception $e) {
             error_log("Error querying faculty_courses: " . $e->getMessage());
        }
    }

    // 2) Fallback: sections via section_faculty → sections
    if (empty($items) && $tableExists('section_faculty') && $tableExists('sections')) {
        $codeCol = $colExists('sections','code') ? 's.code' : 'NULL';
        $nameCol = $colExists('sections','name') ? 's.name' : 'NULL';
        // Relaxed query: remove status check or handle it more gracefully if needed
        $st = $pdo->prepare("SELECT DISTINCT {$codeCol} AS code, {$nameCol} AS name FROM section_faculty sf LEFT JOIN sections s ON s.id = sf.section_id WHERE sf.faculty_id = :fid ORDER BY name, code");
        $st->execute([':fid'=>$facultyId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as $r) {
            $label = $r['name'] ?: ($r['code'] ?? null);
            if ($label) $items[] = ['id'=>null,'course_code'=>$r['code']??null,'course_name'=>$label];
        }
    }

    // 2.5) Another Fallback: Check 'subjects' table if linked via faculty_subjects
    if (empty($items) && $tableExists('faculty_subjects') && $tableExists('subjects')) {
        $st = $pdo->prepare("SELECT s.name, s.code FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = :fid");
        $st->execute([':fid'=>$facultyId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as $r) {
            $label = $r['name'] ?: ($r['code'] ?? null);
            if ($label) $items[] = ['id'=>null,'course_code'=>$r['code']??null,'course_name'=>$label];
        }
    }

    // 3) Final fallback: subjects from existing exams owned by faculty
    if (empty($items) && $tableExists('exams')) {
        // Try multiple column names for 'subject' since schema varies
        $possibleSubjectCols = ['course', 'subject', 'department', 'title'];
        $subjectCol = null;
        foreach ($possibleSubjectCols as $pc) {
            if ($colExists('exams', $pc)) {
                $subjectCol = $pc;
                break;
            }
        }
        
        $ownerCond = $colExists('exams','created_by_id') ? 'created_by_id = :fid' : ($colExists('exams','faculty_id') ? 'faculty_id = :fid' : '1=0');
        
        if ($subjectCol) {
            $st = $pdo->prepare("SELECT DISTINCT {$subjectCol} AS subject FROM exams WHERE {$ownerCond} AND {$subjectCol} IS NOT NULL AND {$subjectCol} <> '' ORDER BY {$subjectCol}");
            $st->execute([':fid'=>$facultyId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $r) { 
                 // Avoid adding if already exists (deduplicate)
                 $exists = false;
                 foreach ($items as $existing) {
                     if (strcasecmp($existing['course_name'], $r['subject']) === 0) {
                         $exists = true; 
                         break;
                     }
                 }
                 if (!$exists) {
                    $items[] = ['id'=>null,'course_code'=>null,'course_name'=>$r['subject']];
                 }
            }
        }
    }

    echo json_encode(['success'=>true,'count'=>count($items),'items'=>$items]);
} catch (Throwable $e) {
    error_log('my_courses error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to load assigned subjects']);
}
?>

