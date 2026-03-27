<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['user_id']) || !isset($_GET['user_role'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
        exit;
    }
    
    $userId = (int)$_GET['user_id'];
    $userRole = strtolower(trim($_GET['user_role']));
    
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        exit;
    }
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Only show subject assignments for faculty members
    if ($userRole !== 'faculty') {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }
    
    // Get current course assignment for the faculty member (treating courses as subjects)
    $stmt = $pdo->prepare("
        SELECT fc.course_id as subject_id, c.course_name as subject_name, c.course_code as subject_code, fc.assigned_at
        FROM faculty_courses fc
        JOIN courses c ON fc.course_id = c.id
        WHERE fc.faculty_id = ?
        ORDER BY fc.assigned_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $result]);
    
} catch (Exception $e) {
    error_log('Get subject assignments error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error occurred']);
}