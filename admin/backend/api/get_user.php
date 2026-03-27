<?php
// admin/backend/api/get_user.php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

header('Content-Type: application/json');

try {
    // Check auth using middleware
    AuthMiddleware::requireRole(['admin', 'super_admin']);
    $pdo = (new Database())->getConnection();

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        throw new Exception('Invalid ID');
    }
    
    // Fetch user details
    $stmt = $pdo->prepare("SELECT id, username, first_name, middle_name, last_name, email, role, status, id_number FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new Exception('User not found');
    }

    // Fetch sections
    $user['sections'] = [];
    if ($user['role'] === 'student') {
        $sStmt = $pdo->prepare("
            SELECT s.id, s.name, s.code 
            FROM section_students ss 
            JOIN sections s ON s.id = ss.section_id 
            WHERE ss.student_id = ?
        ");
        $sStmt->execute([$id]);
        $user['sections'] = $sStmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($user['role'] === 'faculty') {
         $sStmt = $pdo->prepare("
            SELECT s.id, s.name, s.code 
            FROM section_faculty sf 
            JOIN sections s ON s.id = sf.section_id 
            WHERE sf.faculty_id = ?
        ");
        $sStmt->execute([$id]);
        $user['sections'] = $sStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch faculty courses
        $cStmt = $pdo->prepare("
            SELECT fc.id, fc.course_name, fc.course_code, fc.description, fc.created_at 
            FROM faculty_courses fc 
            WHERE fc.faculty_id = ?
        ");
        $cStmt->execute([$id]);
        $user['courses'] = $cStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['success' => true, 'data' => $user]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>