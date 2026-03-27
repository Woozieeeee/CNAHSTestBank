<?php
/**
 * Initialize Settings Table
 * Run this once to create the user_settings table
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Drop table if exists (for clean setup)
    $pdo->exec("DROP TABLE IF EXISTS user_settings");
    
    // Create user_settings table
    $createTableSQL = "CREATE TABLE user_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        setting_type VARCHAR(50) NOT NULL,
        setting_key VARCHAR(100) NOT NULL,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_setting (user_id, setting_type, setting_key),
        INDEX idx_user_id (user_id),
        INDEX idx_setting_type (setting_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($createTableSQL);
    
    echo "✅ user_settings table created successfully!\n";
    echo "Table structure:\n";
    echo "- id (INT, AUTO_INCREMENT)\n";
    echo "- user_id (INT)\n";
    echo "- setting_type (VARCHAR(50))\n";
    echo "- setting_key (VARCHAR(100))\n";
    echo "- setting_value (TEXT)\n";
    echo "- created_at (TIMESTAMP)\n";
    echo "- updated_at (TIMESTAMP)\n";
    
} catch (Exception $e) {
    echo "❌ Error creating table: " . $e->getMessage() . "\n";
    exit(1);
}
