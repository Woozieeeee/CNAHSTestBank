<?php
/**
 * Update Faculty Profile API
 * Handles profile information updates
 */

// Start output buffering to prevent any output before JSON
ob_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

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
    $sql = "UPDATE users SET 
            first_name = :first_name,
            middle_name = :middle_name,
            last_name = :last_name,
            email = :email,
            updated_at = NOW()
            WHERE id = :user_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':first_name' => $input['first_name'] ?? '',
        ':middle_name' => $input['middle_name'] ?? '',
        ':last_name' => $input['last_name'] ?? '',
        ':email' => $input['email'] ?? '',
        ':user_id' => $userId
    ]);
    

    
    // Handle profile picture upload if provided
    if (isset($input['profile_picture']) && !empty($input['profile_picture'])) {
        // This would handle base64 image upload
        // For now, we'll skip the actual file handling
        // You can implement this based on your file storage strategy
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Update session data
    $_SESSION['full_name'] = trim(($input['first_name'] ?? '') . ' ' . ($input['last_name'] ?? ''));
    $_SESSION['faculty_name'] = $_SESSION['full_name'];
    
    // Clear output buffer and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully',
        'data' => [
            'first_name' => $input['first_name'] ?? '',
            'middle_name' => $input['middle_name'] ?? '',
            'last_name' => $input['last_name'] ?? '',
            'email' => $input['email'] ?? ''
        ]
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

// End output buffering
ob_end_flush();
