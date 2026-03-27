<?php
// 0) ensure session cookie is valid and consistent with admin area
$secure   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('admin_session');
session_set_cookie_params([
    'domain'   => $_SERVER['HTTP_HOST'],

    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// 1) start session now that path/name are set
session_start();

// 2) silence errors (adjust if you need debugging)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// 3) buffer output
ob_start();

require_once __DIR__ . '/common_functions.php';  // jsonResponse(), getPDO(), etc.

// Structured logging helpers
function admin_log(string $step, array $ctx = []): void {
    $line = date('c') . ' [handle_login] ' . $step . ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES);
    @file_put_contents(__DIR__ . '/../logs/admin_login.log', $line . PHP_EOL, FILE_APPEND);
}

function is_debug_local(): bool {
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    return (bool)$debug || $isLocal;
}

try {
    // 4) read JSON payload
    $input    = json_decode(file_get_contents('php://input'), true) ?: [];
    $username = trim($input['username'] ?? '');
    $password =          $input['password'] ?? '';
    $remember = !empty($input['remember_me']);

    if ($username === '' || $password === '') {
        admin_log('validation_failed', ['username_empty' => $username === '', 'password_empty' => $password === '']);
        jsonResponse(['success'=>false,'message'=>'Username and password required'], 400);
    }

    // 5) lookup admin user (by username OR email)
    $pdo  = getPDO();
    // Ensure users.middle_name exists (idempotent)
    try {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`");
    } catch (Throwable $e) {
        // ignore if the column already exists
    }
    $stmt = $pdo->prepare("
      SELECT id, username, email, password, role, status, first_name, middle_name, last_name
        FROM users
       WHERE (username = ? OR email = ?)
         AND role IN ('super_admin','admin','faculty')
       LIMIT 1
    ");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $reason = null;
    if (!$user) { $reason = 'not_found'; }
    elseif ($user['status'] !== 'active') { $reason = 'status_'.$user['status']; }
    elseif (!password_verify($password, $user['password'])) { $reason = 'bad_password'; }
    if ($reason !== null) {
        admin_log('invalid_credentials', ['username' => $username, 'reason' => $reason]);
        $payload = ['success'=>false,'message'=>'Incorrect ID number or password'];
        if (is_debug_local()) { $payload['details'] = $reason; }
        jsonResponse($payload, 401);
    }

    // 6) persist into session
    session_regenerate_id(true);
    // Build formatted full name: Last, First Middle
    $fn = trim($user['first_name'] ?? '');
    $mn = trim($user['middle_name'] ?? '');
    $ln = trim($user['last_name'] ?? '');
    if ($ln !== '' && $fn !== '') {
        $formattedFullName = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
    } elseif ($ln !== '') {
        $formattedFullName = $ln;
    } else {
        $formattedFullName = trim($fn . ($mn !== '' ? ' ' . $mn : ''));
    }

    $_SESSION['user'] = [
      'id'         => $user['id'],
      'username'   => $user['username'],
      'role'       => $user['role'],
      'first_name' => $user['first_name'],
      'middle_name'=> $user['middle_name'] ?? null,
      'last_name'  => $user['last_name'],
      'full_name'  => $formattedFullName,
      'authenticated' => true
    ];
    // Convenience top-level full_name for older UIs
    $_SESSION['full_name'] = $formattedFullName;
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['last_user_activity'] = time();

    // 7) extend cookie if “remember me”
    if ($remember) {
        $cp = session_get_cookie_params();
        setcookie(
          session_name(),
          session_id(),
          time() + 30*24*60*60,
          $cp['path'],
          $cp['domain'],
          $cp['secure'],
          $cp['httponly']
        );
    }
    
    // 7.5) Single-session enforcement: record current session as active and write initial heartbeat
    try {
        // Check for concurrent session setting
        $allowConcurrent = false;
        try {
            $stmtSet = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'allow_concurrent_sessions'");
            $setting = $stmtSet->fetch(PDO::FETCH_ASSOC);
            $allowConcurrent = !empty($setting) && $setting['setting_value'] === '1';
        } catch (Throwable $e) {
            // ignore
        }

        // Ensure mapping table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_single_sessions (
            user_id INT PRIMARY KEY,
            session_id VARCHAR(128) NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $sidNow = session_id();
        
        // If concurrent sessions not allowed, clear old sessions for this user
        if (!$allowConcurrent) {
             $del = $pdo->prepare("DELETE FROM active_sessions WHERE user_id = ?");
             $del->execute([(int)$user['id']]);
        }

        $stmtUp = $pdo->prepare('INSERT INTO user_single_sessions (user_id, session_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE session_id = VALUES(session_id), updated_at = CURRENT_TIMESTAMP');
        $stmtUp->execute([(int)$user['id'], $sidNow]);

        // Ensure active_sessions exists and upsert this session immediately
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
        $ip   = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua   = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $stmtH = $pdo->prepare("INSERT INTO active_sessions (session_id, user_id, role, ip_address, user_agent, last_activity)
                                VALUES (:sid,:uid,:role,:ip,:ua,NOW())
                                ON DUPLICATE KEY UPDATE user_id=VALUES(user_id), role=VALUES(role), ip_address=VALUES(ip_address), user_agent=VALUES(user_agent), last_activity=NOW()");
        $stmtH->execute([
            ':sid' => $sidNow,
            ':uid' => (int)$user['id'],
            ':role'=> strtolower((string)$user['role']),
            ':ip'  => $ip,
            ':ua'  => $ua,
        ]);
    } catch (Throwable $e) {
        // non-fatal
        admin_log('single_session_error', ['error' => $e->getMessage()]);
    }

    // 8) build redirect (site-relative)
    $root     = dirname(dirname($_SERVER['SCRIPT_NAME']));
    $roleKey  = strtolower($user['role']);
    
    if ($roleKey === 'faculty') {
        $subpath = '/faculty/frontend/views/dashboard.php';
    } elseif ($roleKey === 'student') {
        $subpath = '/student/frontend/views/dashboard.php';
    } else {
        // Admin and Super Admin (which is now effectively just Admin) go here
        $subpath = '/admin/frontend/views/dashboard.php';
    }
    $redirect = rtrim($root, '/') . $subpath;

    // Debug: include session info
    $cp = session_get_cookie_params();
    $sessionName = session_name();
    $sessionId = session_id();
    admin_log('login_success', ['username' => $username, 'user_id' => $user['id'], 'role' => $user['role']]);
    
    // CRITICAL: Write session data before sending response
    session_write_close();
    
    jsonResponse([
        'success'      => true,
        'redirect'     => $redirect,
        'session_name' => $sessionName,
        'session_id'   => $sessionId,
        'cookie_path'  => $cp['path'],
        'cookie_samesite' => $cp['samesite'] ?? ''
    ]);

} catch (\Throwable $e) {
    admin_log('exception', ['error' => $e->getMessage()]);
    $payload = ['success'=>false,'message'=>'Server error'];
    if (is_debug_local()) { $payload['details'] = $e->getMessage(); }
    jsonResponse($payload, 500);
}
