<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root','',
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
    );
    $tables = ['exams','sections','faculty_courses'];
    $out = ['tables'=>[], 'columns'=>[]];
    foreach ($tables as $t) {
        try {
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$t]);
            $out['tables'][$t] = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) { $out['tables'][$t] = false; }
    }
    $cols = ['id','title','course','course_name','start_time','end_time','duration','status','total_questions','difficulty_level','required_pass_rate','created_by_id','faculty_id'];
    $out['columns']['exams'] = [];
    foreach ($cols as $c) {
        try {
            $s = $pdo->prepare("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = 'exams' AND column_name = ?");
            $s->execute([$c]);
            $out['columns']['exams'][$c] = ((int)$s->fetchColumn() > 0);
        } catch (Exception $e) { $out['columns']['exams'][$c] = false; }
    }
    echo json_encode(['success'=>true,'health'=>$out]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
?>

