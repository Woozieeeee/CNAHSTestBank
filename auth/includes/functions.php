<?php
require_once __DIR__ . '/db_connect.php';

// Generate the HTML content for verification emails
function getVerificationEmailContent($name, $verification_link) {
    return "<p>Hi {$name},</p>"
         . "<p>Please click the link below to verify your email address:</p>"
         . "<p><a href='{$verification_link}'>Verify Email</a></p>"
         . "<p>If you did not sign up, please ignore this email.</p>";
}

/**
 * Send verification email to user
 * 
 * @param string $email User's email
 * @param string $name User's name
 * @param string $token Verification token
 * @return bool True if email was sent successfully, false otherwise
 */
function sendVerificationEmail($email, $name, $token) {
    // In a real application, you would use PHPMailer or similar
    // This is a simplified version for demonstration
    
    $verification_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                         "://$_SERVER[HTTP_HOST]/auth/verify.php?token=$token";
    
    $subject = 'Verify Your Email Address';
    $message = getVerificationEmailContent($name, $verification_link);
    
    // For development, we'll just log the email
    error_log("Verification email to $email: $verification_link");
    
    // In production, you would use something like this:
    /*
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: noreply@example.com',
        'Reply-To: noreply@example.com',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($email, $subject, $message, implode("\r\n", $headers));
    */
    
    return true;
}

/**
 * Verify user's email token
 * 
 * @param string $token Verification token
 * @return array Result with status and message
 */
function verifyEmailToken($token) {
    global $pdo;
    
    try {
        // Check if token exists and is not expired
        $stmt = $pdo->prepare("
            SELECT u.*, pv.id as verification_id 
            FROM users u
            JOIN pending_verifications pv ON u.id = pv.user_id
            WHERE u.verification_token = ? 
            AND u.verification_expires > NOW()
            AND u.status = 'pending'
            AND pv.status = 'pending'
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid or expired verification token.'];
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Clear verification token only (keep status pending). Activation occurs after first login + password change
            $stmt = $pdo->prepare("UPDATE users SET verification_token = NULL, verification_expires = NULL WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Update verification status
            $stmt = $pdo->prepare("UPDATE pending_verifications SET status = 'approved', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$user['verification_id']]);
            
            $pdo->commit();
            
            return ['success' => true, 'message' => 'Email verified successfully. Please log in to complete setup and activate your account.'];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } catch (PDOException $e) {
        error_log('Verification error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred during verification.'];
    }
}

/**
 * Check if user is logged in
 * 
 * @return array|bool User data if logged in, false otherwise
 */
function isLoggedIn() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return $_SESSION['user'] ?? false;
}

/**
 * Redirect to login if not logged in
 * 
 * @param string $redirect URL to redirect to after login
 */
function requireLogin($redirect = '') {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $redirect;
        header('Location: /auth/login.php');
        exit();
    }
}

/**
 * Redirect to home if already logged in
 * 
 * @param string $redirect URL to redirect to
 */
function requireGuest($redirect = '/') {
    if (isLoggedIn()) {
        header("Location: $redirect");
        exit();
    }
}

/**
 * Set flash message
 * 
 * @param string $type Message type (success, error, etc.)
 * @param string $message Message content
 */
function setFlash($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 * 
 * @return array|null Flash message or null if none
 */
function getFlash() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    
    return $flash;
}
