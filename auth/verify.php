<?php
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

session_start();

// Set default message
$_SESSION['verification_status'] = [
    'success' => false,
    'message' => 'Invalid verification link.'
];

try {
    // Check if token is provided
    if (empty($_GET['token'])) {
        throw new Exception('No verification token provided.');
    }
    
    $token = $_GET['token'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Check if token exists and is not expired
        $stmt = $pdo->prepare("
            SELECT u.id, u.status, pv.id as verification_id
            FROM users u
            JOIN pending_verifications pv ON u.id = pv.user_id
            WHERE u.verification_token = ? 
            AND u.verification_expires > NOW()
            AND u.status = 'pending'
        ");
        
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            throw new Exception('Invalid or expired verification link. Please register again or contact support.');
        }
        
        // Clear verification token (keep status as pending). Activation happens after first login + password change
        $stmt = $pdo->prepare("UPDATE users SET verification_token = NULL, verification_expires = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Delete from pending verifications
        $stmt = $pdo->prepare("DELETE FROM pending_verifications WHERE id = ?");
        $stmt->execute([$user['verification_id']]);
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION["verification_status"] = [
            'success' => true,
            'message' => 'Email verified successfully. You can now log in to complete setup and activate your account.'
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Verification error: " . $e->getMessage());
    $_SESSION['verification_status'] = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// Redirect to login page with status
header('Location: login.php');
exit();
