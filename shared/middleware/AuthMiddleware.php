<?php
/**
 * Unified Authentication Middleware
 * Handles session validation and role-based access control
 * 
 * @package Shared
 * @version 1.0.0
 * @date 2025-10-12
 */

require_once __DIR__ . '/../lib/Response.php';
require_once __DIR__ . '/../lib/Permissions.php';
require_once __DIR__ . '/../lib/Database.php';

class AuthMiddleware {
    
    // Session timeout in minutes (per role)
    private static $sessionTimeouts = [
        'student' => 30,
        'faculty' => 60,
        'admin' => 60,
        'super_admin' => 120
    ];
    
    /**
     * Initialize session
     */
    public static function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Determine correct session name for current app area
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            $isStudentArea = strpos($requestUri, '/NewFolder/student/') === 0;
            $sessionName = $isStudentArea ? 'user_session' : 'admin_session';

            // Normalize session name + cookie params before starting session
            session_name($sessionName);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            // Set secure session parameters
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Lax');
            if ($secure) {
                ini_set('session.cookie_secure', 1);
            }

            session_start();
        }
    }
    
    /**
     * Check if user is authenticated
     * 
     * @param bool $redirect Whether to redirect to login
     * @return bool
     */
    public static function check($redirect = true) {
        self::initSession();
        
        // Check if user is logged in
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            if ($redirect) {
                self::redirectToLogin('Please log in to continue');
            }
            return false;
        }
        
        // Check session timeout
        if (self::isSessionExpired()) {
            self::destroySession();
            if ($redirect) {
                self::redirectToLogin('Your session has expired. Please log in again.');
            }
            return false;
        }

        // Check for concurrent session enforcement
        if (self::isConcurrentSessionInvalid()) {
            self::destroySession();
            if ($redirect) {
                self::redirectToLogin('You have been logged out because you logged in on another device.');
            }
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        // Update active session in database
        self::updateActiveSession();
        
        return true;
    }
    
    /**
     * Check if the current session is invalid due to concurrent login
     * 
     * @return bool
     */
    private static function isConcurrentSessionInvalid() {
        if (!isset($_SESSION['user_id'])) return false;
        
        try {
            $db = Database::getInstance();
            
            // Check setting
            // We use a raw query or fetchOne depending on Database class capabilities
            // Assuming fetchOne works as seen in other methods
            $setting = $db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'allow_concurrent_sessions'");
            $allowConcurrent = !empty($setting) && $setting['setting_value'] === '1';
            
            if ($allowConcurrent) return false;

            // Check user_single_sessions
            // We need to handle the case where the table might not exist yet if migrations haven't run
            // But handle_login.php creates it.
            try {
                $validSession = $db->fetchOne("SELECT session_id FROM user_single_sessions WHERE user_id = ?", [$_SESSION['user_id']]);
                
                if ($validSession && $validSession['session_id'] !== session_id()) {
                    return true;
                }
            } catch (Exception $e) {
                // Table might not exist or other DB error. 
                // To be safe, we don't invalidate if we can't check.
                return false;
            }
            
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Require authentication
     * 
     * @param array $allowedRoles Optional array of allowed roles
     */
    public static function require($allowedRoles = null) {
        self::initSession();
        
        // Check authentication
        if (!self::check(false)) {
            Response::unauthorized('Authentication required');
        }
        
        // Check role-based access
        if ($allowedRoles !== null) {
            $currentRole = $_SESSION['role'] ?? null;
            
            if (!in_array($currentRole, $allowedRoles, true)) {
                Response::forbidden('You do not have permission to access this resource');
            }
        }
    }
    
    /**
     * Require specific permission
     * 
     * @param string $permission Required permission
     */
    public static function requirePermission($permission) {
        self::initSession();
        
        if (!self::check(false)) {
            Response::unauthorized('Authentication required');
        }
        
        $role = $_SESSION['role'] ?? null;
        
        if (!Permissions::has($role, $permission)) {
            Response::forbidden('You do not have permission to perform this action');
        }
    }
    
    /**
     * Check if session is expired
     * 
     * @return bool
     */
    private static function isSessionExpired() {
        if (!isset($_SESSION['last_activity'])) {
            return true;
        }
        
        $role = $_SESSION['role'] ?? 'student';
        $timeout = self::$sessionTimeouts[$role] ?? 30;
        $elapsed = time() - $_SESSION['last_activity'];
        
        return $elapsed > ($timeout * 60);
    }
    
    /**
     * Update active session in database
     */
    private static function updateActiveSession() {
        try {
            $db = Database::getInstance();
            $userId = $_SESSION['user_id'];
            $sessionId = session_id();
            
            // Check if active_sessions table exists
            $tableExists = $db->fetchOne(
                "SHOW TABLES LIKE 'active_sessions'"
            );
            
            if ($tableExists) {
                $db->query(
                    "INSERT INTO active_sessions (user_id, session_id, last_activity, ip_address, user_agent)
                     VALUES (?, ?, NOW(), ?, ?)
                     ON DUPLICATE KEY UPDATE 
                        last_activity = NOW(),
                        ip_address = VALUES(ip_address),
                        user_agent = VALUES(user_agent)",
                    [
                        $userId,
                        $sessionId,
                        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]
                );
            }
        } catch (Exception $e) {
            // Log error but don't break the flow
            error_log("Failed to update active session: " . $e->getMessage());
        }
    }
    
    /**
     * Destroy session
     */
    public static function destroySession() {
        self::initSession();
        
        // Remove active session from database
        try {
            $db = Database::getInstance();
            $sessionId = session_id();
            
            $db->delete('active_sessions', 'session_id = ?', [$sessionId]);
        } catch (Exception $e) {
            error_log("Failed to remove active session: " . $e->getMessage());
        }
        
        // Clear session data
        $_SESSION = [];
        
        // Delete session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Redirect to login page
     * 
     * @param string $message Optional message
     */
    private static function redirectToLogin($message = null) {
        $baseUrl = self::getBaseUrl();
        $redirectUrl = $baseUrl . '/login.php';
        
        if ($message) {
            $_SESSION['login_message'] = $message;
        }
        
        header("Location: {$redirectUrl}");
        exit;
    }
    
    /**
     * Get base URL
     * 
     * @return string
     */
    private static function getBaseUrl() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // Enforce localhost only by stripping any port that may appear in HTTP_HOST
        $hostname = explode(':', $host)[0] ?: 'localhost';
        return "{$protocol}://{$hostname}/NewFolder";
    }
    
    /**
     * Login user
     * 
     * @param int $userId
     * @param string $role
     * @param array $additionalData
     */
    public static function login($userId, $role, $additionalData = []) {
        self::initSession();
        
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        // Set session data
        $_SESSION['user_id'] = $userId;
        $_SESSION['role'] = $role;
        $_SESSION['last_activity'] = time();
        $_SESSION['login_time'] = time();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        // Add additional data
        foreach ($additionalData as $key => $value) {
            $_SESSION[$key] = $value;
        }
        
        // Update last login in database
        try {
            $db = Database::getInstance();
            $db->update(
                'users',
                ['last_login' => date('Y-m-d H:i:s')],
                'id = ?',
                [$userId]
            );
        } catch (Exception $e) {
            error_log("Failed to update last login: " . $e->getMessage());
        }
        
        // Create active session record
        try {
            $db = Database::getInstance();
            
            // Check concurrent session setting
            $setting = $db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'allow_concurrent_sessions'");
            $allowConcurrent = !empty($setting) && $setting['setting_value'] === '1';
            
            if (!$allowConcurrent) {
                // Remove all previous sessions for this user
                // The current session hasn't been inserted yet (updateActiveSession is next)
                $db->delete('active_sessions', 'user_id = ?', [$userId]);
            }
        } catch (Exception $e) {
            error_log("Failed to handle concurrent sessions: " . $e->getMessage());
        }

        self::updateActiveSession();
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        self::destroySession();
    }
    
    /**
     * Get current user data
     * 
     * @return array|null
     */
    public static function user() {
        self::initSession();
        
        if (!self::check(false)) {
            return null;
        }
        
        try {
            $db = Database::getInstance();
            $userId = $_SESSION['user_id'];
            
            $user = $db->fetchOne(
                "SELECT id, username, email, role, first_name, middle_name, last_name, 
                        profile_picture, status, last_login, created_at
                 FROM users 
                 WHERE id = ?",
                [$userId]
            );
            
            return $user ?: null;
        } catch (Exception $e) {
            error_log("Failed to fetch user data: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Check if user is locked
     * 
     * @param int $userId
     * @return bool
     */
    public static function isUserLocked($userId) {
        try {
            $db = Database::getInstance();
            
            $user = $db->fetchOne(
                "SELECT is_locked FROM users WHERE id = ?",
                [$userId]
            );
            
            return $user && $user['is_locked'] == 1;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Record failed login attempt
     * 
     * @param string $username
     */
    public static function recordFailedLogin($username) {
        try {
            $db = Database::getInstance();
            
            $db->query(
                "UPDATE users 
                 SET failed_login_attempts = failed_login_attempts + 1,
                     last_failed_login = NOW(),
                     is_locked = CASE WHEN failed_login_attempts >= 4 THEN 1 ELSE is_locked END
                 WHERE username = ?",
                [$username]
            );
        } catch (Exception $e) {
            error_log("Failed to record login attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Reset failed login attempts
     * 
     * @param int $userId
     */
    public static function resetFailedLogins($userId) {
        try {
            $db = Database::getInstance();
            
            $db->update(
                'users',
                [
                    'failed_login_attempts' => 0,
                    'last_failed_login' => null
                ],
                'id = ?',
                [$userId]
            );
        } catch (Exception $e) {
            error_log("Failed to reset login attempts: " . $e->getMessage());
        }
    }
}
