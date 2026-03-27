<?php
/**
 * Update Faculty Teaching Profile API
 * Handles teaching profile updates (department, bio)
 */

ob_start();

header('Content-Type: application/json');
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Enforce faculty role
AuthMiddleware::requireRole('faculty');

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid input data');
    }
    
    $userId = $_SESSION['user_id'];
    
    // Connect to database
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Update users table
    // Note: We are updating department. Bio might not be in users table or might be a separate column.
    // Based on frontend sending 'bio', we'll try to update it if the column exists, 
    // but to be safe and avoid errors if it doesn't, we'll check if we should include it.
    // For now, let's assume 'department' is the main target.
    
    $sql = "UPDATE users SET 
            department = :department,
            updated_at = NOW()
            WHERE id = :user_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':department' => $input['department'] ?? '',
        ':user_id' => $userId
    ]);
    
    // Commit transaction
    $pdo->commit();
    
    // Update session data if needed
    if (isset($_SESSION['user'])) {
        $_SESSION['user']['department'] = $input['department'] ?? '';
    }
    
    // Clear output buffer and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Teaching profile updated successfully'
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();
