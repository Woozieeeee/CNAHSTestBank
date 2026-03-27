<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'exam_system');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // Create PDO connection
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Select the database
    $pdo->exec("USE `" . DB_NAME . "`");
    
    echo "Connected to database successfully.\n";
    
    // Get all update files
    $updateDir = __DIR__ . '/updates';
    $updateFiles = glob($updateDir . '/*.sql');
    
    // Sort files by name
    sort($updateFiles);
    
    // Check if updates table exists, if not create it
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `schema_updates` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `filename` VARCHAR(255) NOT NULL,
            `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `status` ENUM('pending', 'applied', 'failed') DEFAULT 'pending',
            `error` TEXT NULL,
            UNIQUE KEY `filename` (`filename`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    
    // Start transaction for all updates
    $pdo->beginTransaction();
    
    try {
        $applied = 0;
        $skipped = 0;
        $failed = 0;
        
        foreach ($updateFiles as $file) {
            $filename = basename($file);
            
            // Check if update was already applied
            $stmt = $pdo->prepare("SELECT * FROM `schema_updates` WHERE `filename` = ? AND `status` = 'applied'");
            $stmt->execute([$filename]);
            
            if ($stmt->fetch()) {
                echo "Skipping already applied update: $filename\n";
                $skipped++;
                continue;
            }
            
            // Mark as pending
            $pdo->prepare("
                INSERT INTO `schema_updates` (`filename`, `status`)
                VALUES (?, 'pending')
                ON DUPLICATE KEY UPDATE `status` = 'pending', `error` = NULL
            ")->execute([$filename]);
            
            echo "Applying update: $filename... ";
            
            try {
                // Read and execute SQL file
                $sql = file_get_contents($file);
                $pdo->exec($sql);
                
                // Mark as applied
                $pdo->prepare("
                    UPDATE `schema_updates` 
                    SET `status` = 'applied', `applied_at` = NOW() 
                    WHERE `filename` = ?
                ")->execute([$filename]);
                
                echo "DONE\n";
                $applied++;
                
            } catch (Exception $e) {
                // Mark as failed
                $pdo->prepare("
                    UPDATE `schema_updates` 
                    SET `status` = 'failed', `error` = ? 
                    WHERE `filename` = ?
                ")->execute([$e->getMessage(), $filename]);
                
                echo "FAILED: " . $e->getMessage() . "\n";
                $failed++;
                
                // Don't stop on error, continue with next update
                continue;
            }
        }
        
        // Commit all updates
        $pdo->commit();
        
        echo "\nUpdate summary:\n";
        echo "- Applied: $applied\n";
        echo "- Skipped: $skipped\n";
        echo "- Failed: $failed\n";
        
        if ($failed > 0) {
            echo "\nWARNING: Some updates failed. Please check the logs.\n";
            exit(1);
        }
        
        echo "\nAll updates applied successfully!\n";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "\nERROR: " . $e->getMessage() . "\n";
        exit(1);
    }
    
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}
