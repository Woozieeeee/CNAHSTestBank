<?php
/**
 * CSRF Protection Helper
 * Implements Synchronizer Token Pattern to prevent Cross-Site Request Forgery.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Only start session if not already started, though usually included where session exists
    // session_start(); 
}

/**
 * Generate a CSRF token and store it in the session.
 * If one already exists, return it (to allow multiple tabs to work).
 * 
 * @return string The CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify the provided token against the session token.
 * 
 * @param string|null $token The token from the form (usually $_POST['csrf_token'])
 * @return bool True if valid, False otherwise
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output a hidden input field with the CSRF token.
 * Usage: <?php echo csrf_field(); ?>
 * 
 * @return string HTML input element
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Middleware-style check.
 * Call this at the top of POST processing scripts.
 * If invalid, it stops execution (die/exit) or redirects.
 */
function require_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verify_csrf_token($token)) {
            http_response_code(403);
            die('CSRF validation failed. Please refresh the page and try again.');
        }
    }
}
?>
