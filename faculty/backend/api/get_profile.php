<?php
/**
 * Get Faculty Profile API
 * Returns profile information for the currently logged-in faculty
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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
    $userId = $_SESSION['user_id'];
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->execute([':user_id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Remove sensitive information
    unset($user['password']);
    unset($user['password_hash']);
    unset($user['reset_token']);
    unset($user['reset_token_expiry']);
    
    // Check if faculty_profiles table exists
    $checkTable = $pdo->query("SHOW TABLES LIKE 'faculty_profiles'");
    if ($checkTable->rowCount() > 0) {
        // Get faculty profile data
        $stmt = $pdo->prepare("SELECT * FROM faculty_profiles WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $userId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($profile) {
            // Merge profile data (profile data takes precedence if keys overlap, 
            // but usually they shouldn't except id/user_id/timestamps)
            $user = array_merge($user, $profile);
        }
    }
    
    echo json_encode([
        'success' => true,
        'profile' => $user
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
