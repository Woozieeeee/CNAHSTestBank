<?php
/**
 * Quick script to activate all pending users
 * Run this once to activate test accounts
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=testbank_db;charset=utf8mb4',
        'root',
        ''
    );
    
    $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE status = 'pending'");
    $stmt->execute();
    $count = $stmt->rowCount();
    
    echo "✅ Activated $count users\n";
    echo "All pending accounts are now active!\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
