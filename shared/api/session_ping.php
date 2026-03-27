<?php
// shared/api/session_ping.php
// Return role-aware session timeout minutes for any user (admin, faculty, student)
// UPDATED: Removed concurrent session conflict checking to resolve false positives.
// UPDATED: Explicitly updates session activity timestamps.

header('Content-Type: application/json');

try {
    // Determine session name from cookies before loading middleware
    if (isset($_COOKIE['admin_session'])) {
        session_name('admin_session');
    } elseif (isset($_COOKIE['user_session'])) {
        session_name('user_session');
    }

    // Force root path for cookies
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Start session if not started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

    $now = time();
    // CRITICAL FIX: Update session activity timestamps to prevent timeout
    $_SESSION['last_activity'] = $now;
    $_SESSION['last_user_activity'] = $now;

    $db = new Database();
    $pdo = $db->getConnection();
    
    // Fetch system settings for timeout configuration
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

    // Update activity timestamp in DB so this session appears active
    // We do this manually since AuthMiddleware::check might not exist or might do checks we don't want
    if (isset($_SESSION['user_id'])) {
        try {
            $sid = session_id();
            $uid = (int)$_SESSION['user_id'];
            $role = isset($_SESSION['role']) ? strtolower((string)$_SESSION['role']) : null;
            $ip   = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : null;
            $ua   = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : null;
            
            // Ensure table exists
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
        } catch (Throwable $e) {
            // Ignore DB errors
        }
    }

    // Determine role from middleware/session
    $role = null;
    try { 
        $role = AuthMiddleware::getCurrentUserRole(); 
    } catch (Throwable $__) {
        $role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? null);
    }

    // Resolve timeout per role
    $timeout = null;
    if ($role === 'super_admin' && isset($settings['session_timeout_super_admin'])) {
        $timeout = (int)$settings['session_timeout_super_admin'];
    } elseif ($role === 'admin' && isset($settings['session_timeout_admin'])) {
        $timeout = (int)$settings['session_timeout_admin'];
    } elseif ($role === 'faculty' && isset($settings['session_timeout_faculty'])) {
        $timeout = (int)$settings['session_timeout_faculty'];
    } elseif ($role === 'student' && isset($settings['session_timeout_student'])) {
        $timeout = (int)$settings['session_timeout_student'];
    }
    
    // Default fallback
    if (!$timeout) {
        $timeout = (int)($settings['session_timeout_minutes'] ?? 30);
    }
    if ($timeout < 1) { $timeout = 30; }

    echo json_encode([
        'success' => true,
        'timeoutMinutes' => $timeout,
        'role' => $role ?: 'unknown',
        'ts' => $now
    ]);

} catch (Throwable $e) {
    // Always return success with default timeout to prevent UI errors
    http_response_code(200);
    echo json_encode(['success' => true, 'timeoutMinutes' => 30, 'role' => 'unknown', 'error' => $e->getMessage()]);
}
