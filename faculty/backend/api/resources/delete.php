<?php
/**
 * Delete Resource API
 * Soft deletes a resource
 */

// Session will be managed by AuthMiddleware (admin_session for faculty)

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

header('Content-Type: application/json');

try {
    // Verify faculty authentication
    AuthMiddleware::requireRole('faculty');
    
    $faculty_id = $_SESSION['user_id'];
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id'])) {
        throw new Exception('Resource ID is required');
    }
    
    $resource_id = intval($input['id']);
    
    // Verify ownership
    $checkSql = "SELECT id FROM faculty_resources WHERE id = ? AND faculty_id = ? AND is_active = 1";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$resource_id, $faculty_id]);
    
    if ($checkStmt->rowCount() === 0) {
        throw new Exception('Resource not found or access denied');
    }
    
    // Soft delete
    $sql = "UPDATE faculty_resources 
            SET is_active = 0
            WHERE id = ? AND faculty_id = ?";
    
    $stmt = $pdo->prepare($sql);
    
    if (!$stmt->execute([$resource_id, $faculty_id])) {
        throw new Exception("Failed to delete resource");
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Resource deleted successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
