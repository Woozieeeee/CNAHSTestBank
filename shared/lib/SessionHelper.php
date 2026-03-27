<?php
/**
 * Session initialization helper
 * Ensures proper session setup for API calls
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default timezone
date_default_timezone_set('Asia/Manila');

// Helper function to ensure faculty session is properly initialized
function ensureFacultySession() {
    // If no user_id in session, check for authentication cookie or token
    if (!isset($_SESSION['user_id'])) {
        // Check for remember token or authentication header
        if (isset($_COOKIE['remember_token'])) {
            // Validate remember token against database
            // This is a simplified version - in production you'd validate properly
            require_once __DIR__ . '/Database.php';
            try {
                $db = Database::getInstance();
                $pdo = $db->getConnection();
                
                $stmt = $pdo->prepare("SELECT user_id, role FROM user_remember_tokens WHERE token = ? AND expires_at > NOW()");
                $stmt->execute([$_COOKIE['remember_token']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result) {
                    $_SESSION['user_id'] = $result['user_id'];
                    $_SESSION['role'] = $result['role'];
                    
                    // Update last activity
                    $stmt = $pdo->prepare("UPDATE user_remember_tokens SET last_used_at = NOW() WHERE token = ?");
                    $stmt->execute([$_COOKIE['remember_token']]);
                    
                    return true;
                }
            } catch (Exception $e) {
                // Log error but continue with normal flow
                error_log("Remember token validation failed: " . $e->getMessage());
            }
        }
        
        // For development/testing - allow manual session setup
        if (getenv('APP_ENV') === 'development' && isset($_GET['test_faculty_id'])) {
            $_SESSION['user_id'] = intval($_GET['test_faculty_id']);
            $_SESSION['role'] = 'faculty';
            return true;
        }
        
        return false;
    }
    
    return true;
}

// Ensure session is initialized
if (!ensureFacultySession()) {
    // Session could not be initialized
    require_once __DIR__ . '/Response.php';
    Response::unauthorized('Session not initialized');
    exit;
}