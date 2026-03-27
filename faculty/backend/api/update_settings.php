<?php
/**
 * Update Portal Settings API
 * Handles notification, appearance, accessibility, and privacy settings
 */

// Start output buffering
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
    
    if (!$input || !isset($input['setting_type'])) {
        throw new Exception('Invalid input data');
    }
    
    $userId = $_SESSION['user_id'];
    $settingType = $input['setting_type']; // notifications, appearance, accessibility, privacy
    $settings = $input['settings'] ?? [];
    
    // Connect to database
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Check if table exists, if not create it
    $tableExists = $pdo->query("SHOW TABLES LIKE 'user_settings'")->rowCount() > 0;
    
    if (!$tableExists) {
        $createTableSQL = "CREATE TABLE user_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            setting_type VARCHAR(50) NOT NULL,
            setting_key VARCHAR(100) NOT NULL,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_setting (user_id, setting_type, setting_key),
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($createTableSQL);
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Save each setting
    $stmt = $pdo->prepare("
        INSERT INTO user_settings (user_id, setting_type, setting_key, setting_value, created_at, updated_at)
        VALUES (:user_id, :setting_type, :setting_key, :setting_value, NOW(), NOW())
        ON DUPLICATE KEY UPDATE 
            setting_value = VALUES(setting_value),
            updated_at = NOW()
    ");
    
    foreach ($settings as $key => $value) {
        // Convert boolean to string
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }
        
        $stmt->execute([
            ':user_id' => $userId,
            ':setting_type' => $settingType,
            ':setting_key' => $key,
            ':setting_value' => $value
        ]);
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Update session if theme changed
    if ($settingType === 'appearance' && isset($settings['theme'])) {
        $_SESSION['theme'] = $settings['theme'];
    }
    
    // Clear output buffer and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => ucfirst($settingType) . ' settings updated successfully',
        'setting_type' => $settingType
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log the full error for debugging
    error_log("Settings Update Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_details' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}

// End output buffering
ob_end_flush();
