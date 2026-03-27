<?php
require_once __DIR__ . '/AuthException.php';

// Debug logging
$debugLog = __DIR__ . '/../logs/auth_debug.log';
$uri = $_SERVER['REQUEST_URI'] ?? 'unknown';
// Only log if not an asset or unimportant file
if (strpos($uri, '.css') === false && strpos($uri, '.js') === false && strpos($uri, 'session_ping') === false) {
    $logMsg = date('c') . " [AuthMiddleware] Request: $uri\n";
    $logMsg .= "Cookies: " . json_encode($_COOKIE) . "\n";
    @file_put_contents($debugLog, $logMsg, FILE_APPEND);
}

// Start or resume role-specific session
if (session_status() === PHP_SESSION_NONE) {
    // Configure session cookie parameters and choose name by app area
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
    // Faculty and Student portals use 'user_session'. Admin uses 'admin_session' (or 'user_session' fallback).
    // Logic: If path is student, force user_session.
    // Faculty now shares admin_session with Admin to match login.php logic.
    // Otherwise (admin, shared, etc), default to admin_session unless specific cookie logic overrides.
    $desiredName = (strpos($uri, '/NewFolder/student/') === 0) ? 'user_session' : 'admin_session';
    
    // Fallback: If we are in admin area but only have user_session (e.g. fresh login), use user_session
    if ($desiredName === 'admin_session' && !isset($_COOKIE['admin_session']) && isset($_COOKIE['user_session'])) {
        $desiredName = 'user_session';
    }

    session_name($desiredName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Log session after start
if (strpos($uri, '.css') === false && strpos($uri, '.js') === false && strpos($uri, 'session_ping') === false) {
    $logMsg = "Session Name: " . session_name() . " ID: " . session_id() . "\n";
    $logMsg .= "Session Data: " . json_encode($_SESSION) . "\n";
    @file_put_contents($debugLog, $logMsg, FILE_APPEND);
}

// Inactivity timeout enforcement (centralized)
// Default to 30 minutes if setting is unavailable
$now = time();
$timeoutMinutes = 30;
// Ensure role/user_id are normalized before using role-specific timeout
if (isset($_SESSION['user']['id'])) {
    $_SESSION['user_id'] = $_SESSION['user']['id'];
    $_SESSION['role']    = $_SESSION['user']['role'];
}
$currentRole = isset($_SESSION['role']) ? strtolower((string)$_SESSION['role']) : null;
try {
    $timeoutMinutes = auth_get_session_timeout_minutes($currentRole);
    if ($timeoutMinutes < 1) {
        $timeoutMinutes = 30;
    }
} catch (Throwable $e) {
    $timeoutMinutes = 30; // fallback
}

// Check if user is actually logged in first
// If no user_id, they need to login (don't initialize last_activity)
if (!isset($_SESSION['user_id'])) {
    if (strpos($uri, '.css') === false && strpos($uri, '.js') === false) {
        @file_put_contents($debugLog, "Redirecting: No user_id in session.\n", FILE_APPEND);
    }

    // Detect API/AJAX request and return JSON
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    if (stripos($accept, 'application/json') !== false || $isAjax) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in.']);
        exit();
    }

    // Not logged in - redirect to login
    $orig = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/NewFolder/';
    $next = rawurlencode($orig);
    
    // Don't redirect if already on login page
    if (strpos($orig, '/login.php') === false) {
        $redirectUrl = '/NewFolder/auth/login.php?next=' . $next;

        // Check if session cookie exists but session is empty (meaning expired/GC'd)
        if (session_status() === PHP_SESSION_ACTIVE && isset($_COOKIE[session_name()])) {
            $redirectUrl .= '&expired=1';
        }

        header('Location: ' . $redirectUrl);
        exit();
    }
    // If on login page, just continue
    return;
}

// User is logged in - check timeout
// Initialize last_activity if not set (first request after login)
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = $now;
}

if (!isset($_SESSION['last_user_activity'])) {
    $_SESSION['last_user_activity'] = (int)$_SESSION['last_activity'];
}

// Check session timeout BEFORE updating last_activity
$sessionExpired = false;
$lastUserActivity = (int)$_SESSION['last_user_activity'];
$elapsed = $now - $lastUserActivity;
if ($elapsed > ($timeoutMinutes * 60)) {
    $sessionExpired = true;
}

// If session expired, handle it immediately - NO EXCEPTIONS
if ($sessionExpired) {
    error_log('[AUTH] Session expired! Elapsed: ' . $elapsed . 's, Timeout: ' . ($timeoutMinutes * 60) . 's');
    error_log('[AUTH] Request URI: ' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
    error_log('[AUTH] User ID: ' . ($_SESSION['user_id'] ?? 'none'));
    
    // Store session info before destroying
    $sessionName = session_name();
    $oldSessionId = session_id();
    
    // Clear ALL session data immediately
    $_SESSION = [];
    
    // Unset all session variables
    session_unset();
    
    // Destroy the session file on server
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    
    // Delete BOTH possible session cookies (admin_session and user_session)
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $cookieParams = [
            'expires'  => $now - 42000,
            'path'     => '/NewFolder',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax'
        ];
        
        // Delete current session cookie
        setcookie($sessionName, '', $cookieParams);
        
        // Also delete the other session type (just in case)
        $otherSessionName = ($sessionName === 'admin_session') ? 'user_session' : 'admin_session';
        setcookie($otherSessionName, '', $cookieParams);
        
        // Also try with default path
        setcookie($sessionName, '', array_merge($cookieParams, ['path' => '/']));
        setcookie($otherSessionName, '', array_merge($cookieParams, ['path' => '/']));
    }
    
    error_log('[AUTH] Session destroyed. Old ID: ' . $oldSessionId . ', Cookies cleared');
    
    // Detect API/AJAX request and return JSON
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    if (stripos($accept, 'application/json') !== false || $isAjax) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'expired' => true, 'message' => 'Session expired. Please log in again.']);
        exit();
    }
    
    // For browser requests, redirect to login immediately
    // Use JavaScript redirect as backup if headers already sent
    $orig = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/NewFolder/';
    // We don't include 'next' parameter for expired sessions to force redirect to main dashboard
    // This prevents confusion where users are redirected back to specific pages (like section dashboard)
    // after a session timeout, which might not be their intended destination.
    $loginUrl = '/NewFolder/auth/login.php?expired=1';
    
    error_log('[AUTH] Redirecting to: ' . $loginUrl);
    
    // Try header redirect first
    if (!headers_sent()) {
        header('Location: ' . $loginUrl);
        exit();
    }
    
    // Fallback: JavaScript redirect if headers already sent
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Session Expired</title>';
    echo '<style>body{font-family:system-ui;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f5f5f5;}';
    echo '.box{background:white;padding:2rem;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);text-align:center;max-width:400px;}';
    echo '.box h1{color:#f44336;margin:0 0 1rem;font-size:1.5rem;}';
    echo '.box p{color:#666;margin:0 0 1.5rem;}';
    echo '.box a{display:inline-block;background:#5a4fcf;color:white;padding:0.75rem 2rem;text-decoration:none;border-radius:4px;font-weight:500;}';
    echo '.box a:hover{background:#4a3fbf;}</style></head><body>';
    echo '<div class="box"><h1>⏱️ Session Expired</h1>';
    echo '<p>Your session has expired due to inactivity. Please log in again to continue.</p>';
    echo '<a href="' . htmlspecialchars($loginUrl) . '">Go to Login</a></div>';
    echo '<script>';
    echo 'console.log("[AUTH] Session expired, redirecting...");';
    echo 'document.cookie.split(";").forEach(c => {';
    echo '  document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");';
    echo '});';
    echo 'setTimeout(() => { window.location.href = ' . json_encode($loginUrl) . '; }, 100);';
    echo '</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($loginUrl) . '"></noscript>';
    echo '</body></html>';
    exit();
}

// Touch activity timestamps for any non-ping, non-refresh request
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$lastRequestUri = isset($_SESSION['last_request_uri']) ? (string)$_SESSION['last_request_uri'] : null;

// Treat same-URL GET requests as "refresh" so they don't extend inactivity timer
$isRefresh = ($method === 'GET' && $lastRequestUri !== null && $lastRequestUri === $requestUri);

$isPingRequest = (strpos($requestUri, 'session_ping.php') !== false) 
    || (strpos($requestUri, 'keepalive.php') !== false)
    || (strpos($requestUri, 'dashboard_stats.php') !== false)
    || (strpos($requestUri, 'security_control_dashboards.php') !== false)
    || (strpos($requestUri, 'get_navbar_notifications.php') !== false);

if (!$isPingRequest && !$isRefresh) {
    $_SESSION['last_activity'] = $now;
    $_SESSION['last_user_activity'] = $now;
}

// Remember last request URI to distinguish refresh vs navigation on next request
$_SESSION['last_request_uri'] = $requestUri;

// Enforce single active session per user - REMOVED PER REQUEST
// The legacy code here was causing false positives. 
// Concurrent session checking is now disabled at the application level.



// Ensure active_sessions table schema exists (creates and patches columns as needed)
function ensureActiveSessionsSchema(PDO $pdo): void {
    // Create table if missing
    $pdo->exec("CREATE TABLE IF NOT EXISTS active_sessions (
        session_id VARCHAR(128) PRIMARY KEY,
        user_id INT NULL,
        role ENUM('super_admin','admin','faculty','student') NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        last_activity DATETIME NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Patch missing columns one by one (idempotent)
    $columns = [
        'user_id'       => "ADD COLUMN user_id INT NULL AFTER session_id",
        'role'          => "ADD COLUMN role ENUM('super_admin','admin','faculty','student') NULL AFTER user_id",
        'ip_address'    => "ADD COLUMN ip_address VARCHAR(45) NULL AFTER role",
        'user_agent'    => "ADD COLUMN user_agent TEXT NULL AFTER ip_address",
        'last_activity' => "ADD COLUMN last_activity DATETIME NOT NULL AFTER user_agent",
        'created_at'    => "ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER last_activity",
        'updated_at'    => "ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at"
    ];
    foreach ($columns as $col => $sqlAdd) {
        try {
            $stmtCheck = $pdo->prepare("SHOW COLUMNS FROM active_sessions LIKE ?");
            $stmtCheck->execute([$col]);
            if ($stmtCheck->rowCount() === 0) {
                $pdo->exec("ALTER TABLE active_sessions $sqlAdd");
            }
        } catch (Throwable $e) {
            // Ignore; table/column may already exist with different definition
        }
    }
}

// Persist heartbeat to active_sessions for online tracking (logged-in users only)
try {
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        // Lazy-load DB only when needed
        require_once __DIR__ . '/../config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        if ($pdo) {
            // Ensure schema exists
            ensureActiveSessionsSchema($pdo);
            // Ensure table exists (cheap no-op if already created)
            $pdo->exec("CREATE TABLE IF NOT EXISTS active_sessions (
                session_id VARCHAR(128) PRIMARY KEY,
                user_id INT NULL,
                role ENUM('super_admin','admin','faculty','student') NULL,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                last_activity DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            $sid = session_id();
            $uid = (int)$_SESSION['user_id'];
            $role = isset($_SESSION['role']) ? strtolower((string)$_SESSION['role']) : null;
            $ip   = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : null;
            $ua   = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : null;
            // Upsert by session_id
            $sql = "INSERT INTO active_sessions (session_id, user_id, role, ip_address, user_agent, last_activity)
                    VALUES (:sid, :uid, :role, :ip, :ua, NOW())
                    ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), role = VALUES(role), ip_address = VALUES(ip_address), user_agent = VALUES(user_agent), last_activity = NOW()";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':sid' => $sid,
                ':uid' => $uid,
                ':role' => $role,
                ':ip' => $ip,
                ':ua' => $ua,
            ]);
            // Optional: prune very old rows occasionally (1% chance)
            if (mt_rand(1, 100) === 1) {
                // Remove entries older than 2 days to keep table small
                $pdo->exec("DELETE FROM active_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 2 DAY)");
            }
        }
    }
} catch (Throwable $e) {
    // Swallow errors to avoid impacting normal flow
}

// Always normalize session variables if user object exists (even if session already started elsewhere)
if (isset($_SESSION['user']['id'])) {
    $_SESSION['user_id'] = $_SESSION['user']['id'];
    $_SESSION['role']    = $_SESSION['user']['role'];
}

// Load roles definitions
require_once __DIR__ . '/roles.php';

// Helper: retrieve session timeout (minutes) from system settings
// Returns an integer >= 1, defaults to 30 on any error
function auth_get_session_timeout_minutes(?string $role = null): int {
    $default = 30;
    try {
        require_once __DIR__ . '/../config/database.php';
        
        // Attempt to create a connection using the Database class first
        if (class_exists('Database')) {
            $db = new Database();
            $pdo = $db->getConnection();
        } else {
            // Fallback to manual PDO if Database class is not available
            $dbHost = 'localhost';
            $dbName = 'exam_system';
            $dbUser = 'root';
            $dbPass = '';
            $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
        }
        
        if (!$pdo) { return $default; }

        // Normalize role
        $normalizedRole = null;
        if (!empty($role)) {
            $r = strtolower(trim((string)$role));
            $r = str_replace(['-', ' '], '_', $r);
            if (in_array($r, ['super_admin','admin','faculty','student'], true)) {
                $normalizedRole = $r;
            }
        }

        // Determine role-specific key if applicable
        $roleKey = null;
        if ($normalizedRole === 'super_admin') {
            $roleKey = 'session_timeout_super_admin';
        } elseif ($normalizedRole === 'admin') {
            $roleKey = 'session_timeout_admin';
        } elseif ($normalizedRole === 'faculty') {
            $roleKey = 'session_timeout_faculty';
        } elseif ($normalizedRole === 'student') {
            $roleKey = 'session_timeout_student';
        }

        $minutes = null;
        if ($roleKey !== null) {
            $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = :key LIMIT 1");
            $stmt->execute(['key' => $roleKey]);
            $value = $stmt->fetchColumn();
            if ($value !== false && $value !== null && $value !== '') {
                $minutes = (int)$value;
            }
        }

        // Fallback to global default setting
        if ($minutes === null || $minutes < 1) {
            $stmt2 = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'session_timeout_minutes' LIMIT 1");
            $stmt2->execute();
            $value2 = $stmt2->fetchColumn();
            $minutes = (int)$value2;
        }
        
        if ($minutes < 1) { $minutes = $default; }
        if ($minutes > 1440) { $minutes = 1440; } // cap at 24h
        return $minutes;
    } catch (Throwable $e) {
        // Swallow errors and use default
        return $default;
    }
}

class AuthMiddleware {
        public static function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            throw new AuthException('Authentication required.', 401);
        }
    }

    public static function requireRole($requiredRole) {
        self::requireLogin();

        // Normalize actual role
        $actual = isset($_SESSION['role']) ? strtolower(trim(str_replace(['_','-',' '], '', $_SESSION['role']))) : '';

        // Allow string or array input, normalize expected(s)
        $expectedRoles = is_array($requiredRole) ? $requiredRole : [$requiredRole];
        $normalized = array_map(function ($r) {
            return strtolower(trim(str_replace(['_','-',' '], '', (string)$r)));
        }, $expectedRoles);

                if (!in_array($actual, $normalized, true)) {
            error_log("AuthMiddleware role mismatch. actual={$actual}, expected=".json_encode($normalized));
            http_response_code(403);
            die('Forbidden: Insufficient permissions.');
        }
    }

    public static function requirePermission($permission) {
        self::requireLogin();
        
        if (!isset($_SESSION['role']) || !hasPermission($_SESSION['role'], $permission)) {
            http_response_code(403);
            die('Forbidden: Missing required permission.');
        }
    }

    public static function getCurrentUserRole() {
        return isset($_SESSION['role']) ? $_SESSION['role'] : null;
    }

    public static function getCurrentUserId() {
        return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

// Example usage in protected pages:
// require_once '../backend/config/auth_middleware.php';
// AuthMiddleware::requireRole(ROLE_ADMIN);
// AuthMiddleware::requirePermission('manage_exams');
?>
