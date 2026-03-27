<?php
/**
 * Migration Runner for Faculty Support Tables
 * Run this file via browser: http://localhost/NewFolder/database/migrations/run_migration.php
 */

require_once __DIR__ . '/../../config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Migration Runner</title>";
echo "<style>body{font-family:monospace;padding:20px;background:#1a1a1a;color:#0f0;}";
echo ".success{color:#0f0;} .error{color:#f00;} .info{color:#0af;}</style></head><body>";

echo "<h1>Faculty Support Tables Migration</h1>";
echo "<p class='info'>Starting migration...</p>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Read migration file(s)
    $migrationFiles = [
        __DIR__ . '/20251013_create_faculty_support_tables.sql',
        __DIR__ . '/20251201_add_unique_index_system_settings.sql'
    ];

    $successCount = 0;
    $errorCount = 0;

    foreach ($migrationFiles as $migrationFile) {
        if (!file_exists($migrationFile)) {
            echo "<p class='info'>⚠ Skipping missing migration: " . htmlspecialchars($migrationFile) . "</p>";
            continue;
        }

        echo "<hr><h2>Executing migration: " . htmlspecialchars(basename($migrationFile)) . "</h2>";
        $sql = file_get_contents($migrationFile);
        // Split by semicolons and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $statement) {
            // Skip empty statements and comments
            if (empty($statement) || strpos($statement, '--') === 0 || strpos($statement, 'START TRANSACTION') === 0 || strpos($statement, 'COMMIT') === 0) {
                continue;
            }
            
            try {
                $db->exec($statement);
                $successCount++;
                
                // Extract table name for logging
                if (preg_match('/CREATE TABLE.*?`(\w+)`/i', $statement, $matches)) {
                    echo "<p class='success'>✓ Created table: {$matches[1]}</p>";
                }
            } catch (PDOException $e) {
                $errorCount++;
                // Check if it's a "table already exists" error (code 1050)
                if ($e->getCode() == '42S01' || strpos($e->getMessage(), 'already exists') !== false) {
                    if (preg_match('/CREATE TABLE.*?`(\w+)`/i', $statement, $matches)) {
                        echo "<p class='info'>⚠ Table already exists: {$matches[1]}</p>";
                    }
                } else {
                    echo "<p class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
                    echo "<pre class='error'>" . htmlspecialchars(substr($statement, 0, 200)) . "...</pre>";
                }
            }
        }
    }
    
    echo "<hr>";
    echo "<p class='success'><strong>Migration completed!</strong></p>";
    echo "<p class='info'>Statements executed: $successCount</p>";
    if ($errorCount > 0) {
        echo "<p class='error'>Errors encountered: $errorCount</p>";
    }
    
    // Verify tables
    echo "<hr><h2>Verification</h2>";
    $tables = ['courses', 'faculty_courses', 'enrollments', 'exams', 'lectures', 'attendance', 'violations'];
    
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->fetch();
        if ($exists) {
            $count = $db->query("SELECT COUNT(*) as cnt FROM `$table`")->fetch(PDO::FETCH_ASSOC);
            echo "<p class='success'>✓ Table `$table` exists ({$count['cnt']} rows)</p>";
        } else {
            echo "<p class='error'>✗ Table `$table` NOT FOUND</p>";
        }
    }
    
    echo "<hr><p class='info'>You can now close this window and refresh the Student Progress page.</p>";
    
} catch (Exception $e) {
    echo "<p class='error'><strong>FATAL ERROR:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre class='error'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</body></html>";
