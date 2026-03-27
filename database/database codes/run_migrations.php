<?php
/**
 * Database Migration Script
 * 
 * Run this script to apply all pending database migrations.
 * Usage (CLI): php run_migrations.php
 * Usage (Web): Access this file through your web browser
 */

// Check if running from command line
$isCli = (php_sapi_name() === 'cli');

// Output function that works in both CLI and web
function output($message, $type = 'info') {
    global $isCli;
    
    $colors = [
        'success' => '\033[0;32m',
        'error' => '\033[0;31m',
        'info' => '\033[0;36m',
        'warning' => '\033[1;33m',
        'reset' => '\033[0m'
    ];
    
    if ($isCli) {
        $color = $colors[$type] ?? $colors['info'];
        echo $color . $message . $colors['reset'] . PHP_EOL;
    } else {
        $class = $type === 'error' ? 'text-danger' : 'text-success';
        echo '<div class="' . $class . '">' . htmlspecialchars($message) . '</div>';
    }
}

// Start output buffering for web output
if (!$isCli) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><title>Database Migrations</title><link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="p-4"><div class="container"><h1>Database Migrations</h1><div class="mt-4">';
}

try {
    // Use root-level Database class for connection
    require_once __DIR__ . '/../../config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Create migrations table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `migrations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `migration` VARCHAR(255) NOT NULL,
        `batch` INT NOT NULL,
        `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Get all applied migrations
    $appliedMigrations = $pdo->query("SELECT migration FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
  
    // Get all migration files from both standard locations
    $searchDirs = [
        __DIR__ . '/migrations',              // database/database codes/migrations
        dirname(__DIR__) . '/migrations',     // database/migrations
    ];
    $allFiles = [];
    foreach ($searchDirs as $dir) {
        if (is_dir($dir)) {
            foreach (glob($dir . '/*.sql') as $file) {
                // De-duplicate by filename; prefer the first occurrence
                $name = basename($file);
                if (!isset($allFiles[$name])) {
                    $allFiles[$name] = $file;
                }
            }
        }
    }

    // Build list of pending migrations (by filename)
    $pendingByName = [];
    foreach ($allFiles as $name => $file) {
        if (!in_array($name, $appliedMigrations)) {
            $pendingByName[$name] = $file;
        }
    }
    
    $migrationsToRun = array_values($pendingByName);
    if (empty($migrationsToRun)) {
        output('No new migrations to apply.', 'success');
    } else {
        // Sort migrations by filename
        sort($migrationsToRun);
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            $batch = $pdo->query("SELECT IFNULL(MAX(batch), 0) + 1 as next_batch FROM migrations")->fetch()['next_batch'];
            
            foreach ($migrationsToRun as $file) {
                $migrationName = basename($file);
                output("Applying migration: {$migrationName}... ", 'info');
                
                // Read and execute the SQL file
                $sql = file_get_contents($file);
                $pdo->exec($sql);
                
                // Record the migration
                $stmt = $pdo->prepare("INSERT INTO migrations (migration, batch) VALUES (?, ?)");
                $stmt->execute([$migrationName, $batch]);
                
                output("Applied migration: {$migrationName}", 'success');
            }
            
            // Commit transaction
            $pdo->commit();
            
            output("\nAll migrations completed successfully!", 'success');
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $pdo->rollBack();
            throw $e;
        }
    }
    
} catch (Exception $e) {
    output("Error: " . $e->getMessage(), 'error');
    
    if (!$isCli) {
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    }
}

// Close output buffering for web output
if (!$isCli) {
    echo '</div></div></body></html>';
}
