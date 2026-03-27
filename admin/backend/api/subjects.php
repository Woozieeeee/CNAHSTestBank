<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get all courses (treating courses as subjects for faculty assignment)
    $stmt = $pdo->query("
        SELECT id, course_name as name, course_code as code, description, credits, created_at 
        FROM courses 
        ORDER BY course_name ASC
    ");
    
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $subjects,
        'count' => count($subjects)
    ]);
    
} catch (Exception $e) {
    error_log('Get subjects error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error occurred']);
}