<?php
/**
 * Migration: Add subject_id to pre_approved_ids table
 * 
 * This migration adds support for subject assignment in pre-approved IDs
 * Run this script to update the database schema
 */

require_once __DIR__ . '/../../config/database.php';

$success = true;
$message = '';

try {
    global $pdo;
    
    // Check if subject_id column already exists
    $checkColumn = $pdo->prepare("
        SELECT COUNT(*) 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'pre_approved_ids' 
        AND COLUMN_NAME = 'subject_id'
    ");
    $checkColumn->execute();
    $columnExists = $checkColumn->fetchColumn() > 0;
    
    if ($columnExists) {
        $message = "subject_id column already exists in pre_approved_ids table.";
    } else {
        // Add subject_id column without foreign key constraint for now
        $pdo->exec("
            ALTER TABLE pre_approved_ids 
            ADD COLUMN subject_id INT(11) DEFAULT NULL AFTER section_id,
            ADD INDEX idx_subject_id (subject_id)
        ");
        
        $message = "Successfully added subject_id column to pre_approved_ids table.";
    }
    
    // Also ensure the updated_at column exists for audit purposes
    $checkUpdatedAt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'pre_approved_ids' 
        AND COLUMN_NAME = 'updated_at'
    ");
    $checkUpdatedAt->execute();
    $updatedAtExists = $checkUpdatedAt->fetchColumn() > 0;
    
    if (!$updatedAtExists) {
        $pdo->exec("
            ALTER TABLE pre_approved_ids 
            ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ");
        $message .= " Also added updated_at column for audit tracking.";
    }
    
} catch (PDOException $e) {
    $success = false;
    $message = "Migration failed: " . $e->getMessage();
}

// Output result
if (php_sapi_name() === 'cli') {
    echo $message . PHP_EOL;
    exit($success ? 0 : 1);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);
}