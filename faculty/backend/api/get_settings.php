<?php
/**
 * Get User Settings API
 * Retrieves all user settings
 */

// Start output buffering
ob_start();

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
    
    // Connect to database
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Check if user_settings table exists
    $checkTable = $pdo->query("SHOW TABLES LIKE 'user_settings'");
    
    if ($checkTable->rowCount() === 0) {
        // Table doesn't exist yet, return empty settings
        echo json_encode([
            'success' => true,
            'settings' => [
                'notifications' => [],
                'appearance' => [],
                'accessibility' => [],
                'privacy' => []
            ]
        ]);
        exit();
    }
    
    // Get all settings for this user
    $stmt = $pdo->prepare("
        SELECT setting_type, setting_key, setting_value 
        FROM user_settings 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Organize settings by type
    $settings = [
        'notifications' => [],
        'appearance' => [],
        'accessibility' => [],
        'privacy' => []
    ];
    
    foreach ($rows as $row) {
        $type = $row['setting_type'];
        $key = $row['setting_key'];
        $value = $row['setting_value'];
        
        // Convert string booleans back to actual booleans
        if ($value === '1' || $value === '0') {
            $value = ($value === '1');
        }
        
        if (isset($settings[$type])) {
            $settings[$type][$key] = $value;
        }
    }
    
    // Clear output buffer and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'settings' => $settings
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// End output buffering
ob_end_flush();
