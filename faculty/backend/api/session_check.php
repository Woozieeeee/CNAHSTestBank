<?php
/**
 * Session Check API
 * Verifies current user session and returns status
 * Used by exam modal and other frontend components
 */

require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/lib/Database.php';

// Disable error reporting for JSON output
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

try {
    // Initialize session (handles admin_session vs user_session logic)
    AuthMiddleware::initSession();

    $isAuthenticated = false;
    $subject = null;

    // Check if user is logged in
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        // Check if session is expired (passing false to prevent redirect)
        // We use reflection or public method if available, but check() is the main one.
        // check(false) returns true if valid, false if expired/invalid.
        if (AuthMiddleware::check(false)) {
            $isAuthenticated = true;
            
            // Try to get subject from session or DB if needed
            $subject = $_SESSION['subject'] ?? null;
            
            // If subject not in session, we could optionally fetch it here, 
            // but the frontend has a fallback to fetch courses, so we'll stick to session data.
        }
    }

    echo json_encode([
        'success' => true,
        'session' => [
            'authenticated' => $isAuthenticated,
            'user_id' => $_SESSION['user_id'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'subject' => $subject,
            'full_name' => $_SESSION['full_name'] ?? null
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'session' => ['authenticated' => false],
        'error' => $e->getMessage()
    ]);
}
