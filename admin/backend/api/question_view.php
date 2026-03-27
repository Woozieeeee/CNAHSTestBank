<?php
// Read-only question details for admin
header('Content-Type: application/json');
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('admin_session');
        session_start();
    }
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $database = new Database();
    $pdo = $database->getConnection();
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$id) { echo json_encode(['success'=>false,'message'=>'Missing id']); exit; }
    $qsql = "SELECT eq.id, eq.question_text, eq.question_type, eq.points, eq.difficulty, eq.created_at, e.title AS exam_title
             FROM exam_questions eq JOIN exams e ON e.id = eq.exam_id WHERE eq.id = ?";
    $stmt = $pdo->prepare($qsql);
    $stmt->execute([$id]);
    $question = $stmt->fetch();
    if (!$question) { echo json_encode(['success'=>false,'message'=>'Not found']); exit; }
    $opts = $pdo->prepare("SELECT id, answer_text AS option_text, is_correct FROM exam_question_answers WHERE question_id = ? ORDER BY id");
    $opts->execute([$id]);
    $question['options'] = $opts->fetchAll();
    echo json_encode(['success'=>true,'question'=>$question]);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>

