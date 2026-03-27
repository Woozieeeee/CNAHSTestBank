<?php
header('Content-Type: application/json');
try {
    if (session_status() === PHP_SESSION_NONE) { session_name('admin_session'); session_start(); }
    $role = $_SESSION['role'] ?? null;
    if (!in_array($role, ['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Forbidden']); exit; }
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $database = new Database();
    $pdo = $database->getConnection();
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $limit = isset($_GET['limit']) ? max(1, min(200, (int)$_GET['limit'])) : 50;
    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;

    // Check optional columns to avoid failing on older schemas
    $hasFacultyId = false; $hasTitle = true; $hasName = false;
    try {
        $col = $pdo->query("SHOW COLUMNS FROM exams LIKE 'faculty_id'")->fetch();
        $hasFacultyId = $col ? true : false;
    } catch (Throwable $_) { $hasFacultyId = false; }
    try {
        $colT = $pdo->query("SHOW COLUMNS FROM exams LIKE 'title'")->fetch();
        $hasTitle = $colT ? true : false;
    } catch (Throwable $_) { $hasTitle = false; }
    try {
        $colN = $pdo->query("SHOW COLUMNS FROM exams LIKE 'name'")->fetch();
        $hasName = $colN ? true : false;
    } catch (Throwable $_) { $hasName = false; }

    $select = "SELECT eq.id, eq.question_text, eq.question_type, eq.points, eq.difficulty, COALESCE(eq.created_at, NOW()) AS created_at";
    if ($hasTitle) { $select .= ", e.title AS exam_title"; }
    else if ($hasName) { $select .= ", e.name AS exam_title"; }
    else { $select .= ", CAST(e.id AS CHAR) AS exam_title"; }
    if ($hasFacultyId) { $select .= ", e.faculty_id"; }

    $from = " FROM exam_questions eq LEFT JOIN exams e ON e.id = eq.exam_id";
    $join = "";
    if ($hasFacultyId) { $join = " LEFT JOIN users u ON u.id = e.faculty_id"; }

    $where = " WHERE (:q = '' OR eq.question_text LIKE :like";
    if ($hasTitle) { $where .= " OR e.title LIKE :like"; }
    else if ($hasName) { $where .= " OR e.name LIKE :like"; }
    $where .= ")";

    $order = " ORDER BY eq.created_at DESC";
    $limitSql = " LIMIT :lim OFFSET :off";

    $sql = $select . $from . $join . $where . $order . $limitSql;
    $stmt = $pdo->prepare($sql);
    $like = '%' . $search . '%';
    $stmt->bindValue(':q', $search, PDO::PARAM_STR);
    $stmt->bindValue(':like', $like, PDO::PARAM_STR);
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    echo json_encode(['success'=>true,'questions'=>$rows]);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>
