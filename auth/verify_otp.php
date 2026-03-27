<?php
/**
 * verify_otp.php
 * Validates OTP from process_login, finalises login, and returns
 * JSON { success, message, redirect }.
 */

/* -----------------------------------------------------------------------
 * 0)  Session setup – MUST match process_login.php
 * -------------------------------------------------------------------- */
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_name('user_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

/* -----------------------------------------------------------------------
 * 1)  Basic PHP hygiene
 * -------------------------------------------------------------------- */
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

// Structured logging
function otp_log(string $step, array $ctx = []): void {
    $line = date('c') . ' [verify_otp] ' . $step . ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES);
    @file_put_contents(__DIR__ . '/../logs/auth_login.log', $line . PHP_EOL, FILE_APPEND);
}

function is_debug_local(): bool {
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    return (bool)$debug || $isLocal;
}

function sendJsonResponse(bool $ok, string $msg = '', string $redir = '', int $code = 200, $details = null, array $extra = []): never
{
    if (ob_get_length()) { ob_end_clean(); }   // ensure pure JSON
    http_response_code($code);
    $payload = ['success'=>$ok,'message'=>$msg,'redirect'=>$redir];
    foreach ($extra as $k=>$v) { $payload[$k] = $v; }
    if ($details !== null && is_debug_local()) {
        $payload['details'] = $details;
    }
    echo json_encode($payload);
    exit;
}

/* -----------------------------------------------------------------------
 * 2)  Only POST
 * -------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    otp_log('bad_method', ['method' => $_SERVER['REQUEST_METHOD'] ?? '']);
    sendJsonResponse(false, 'Invalid request method', '', 405);
}

/* -----------------------------------------------------------------------
 * 3)  Read payload
 * -------------------------------------------------------------------- */
$raw   = file_get_contents('php://input');
$input = json_decode($raw, true) ?: $_POST;
$otp   = isset($input['otp']) ? trim($input['otp']) : '';
$userId = $_SESSION['pending_user_id'] ?? null;

/* accept only 6-digit numeric code */
if (!$userId || !preg_match('/^\d{6}$/D', $otp)) {
    otp_log('validation_failed', ['has_user' => (bool)$userId, 'otp' => $otp]);
    sendJsonResponse(false, 'Missing or malformed parameters', '', 400, ['has_user' => (bool)$userId, 'otp_format_ok' => (bool)preg_match('/^\d{6}$/D',$otp)]);
}

/* -----------------------------------------------------------------------
 * 4)  DB + validation
 * -------------------------------------------------------------------- */
try {
    require_once __DIR__ . '/../config/database.php';
    $db   = new Database();
    $conn = $db->getConnection();

    // Try to fetch must_change_password; if column doesn't exist, fallback
    $mustChange = 0;
    try {
        $stmt = $conn->prepare(
            'SELECT approval_otp, otp_expires_at, id, first_name, middle_name, last_name,
                    email, username, role, status, COALESCE(must_change_password, 0) AS must_change_password
               FROM users
              WHERE id = ?
              LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $mustChange = (int)($user['must_change_password'] ?? 0);
    } catch (Throwable $ignored) {
        $stmt = $conn->prepare(
            'SELECT approval_otp, otp_expires_at, id, first_name, middle_name, last_name,
                    email, username, role, status
               FROM users
              WHERE id = ?
              LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $mustChange = 0; // column not available
    }

    $reason = null;
    if (!$user) {
        $reason = 'user_not_found';
    } elseif ($user['approval_otp'] !== $otp) {
        $reason = 'otp_mismatch';
    } elseif (strtotime($user['otp_expires_at']) < time()) {
        $reason = 'otp_expired';
    }
    if ($reason !== null) {
        otp_log('otp_invalid', ['user_id' => $userId, 'reason' => $reason]);
        sendJsonResponse(false, 'Invalid or expired OTP', '', 401, $reason);
    }

    /* ------------------------------------------------------------------
     * 5)  On first login (pending -> active) for students, enforce change password
     * ---------------------------------------------------------------- */
    $roleLower = strtolower($user['role'] ?? '');
    $wasPending = (isset($user['status']) && strtolower($user['status']) === 'pending');
    if ($roleLower === 'student' && $wasPending) {
        // Try to set must_change_password = 1 if column exists
        try {
            $tmp = $conn->prepare('UPDATE users SET must_change_password = 1 WHERE id = ?');
            $tmp->execute([$userId]);
            $mustChange = 1; // ensure response reflects it
        } catch (Throwable $ignored) {
            // Column may not exist; ignore
        }
        // Even if the column doesn't exist, we still need to force the flow
        // locally for pending students so the frontend shows the modal.
        if ((int)$mustChange !== 1) {
            $mustChange = 1;
        }
    }

    /* ------------------------------------------------------------------
     * 6)  Clear OTP only (status remains pending until password change)
     * ---------------------------------------------------------------- */
    $upd = $conn->prepare(
        'UPDATE users
            SET approval_otp = NULL,
                otp_expires_at = NULL
          WHERE id = ?'
    );
    $upd->execute([$userId]);
    otp_log('otp_cleared', ['user_id' => $userId]);

    /* ------------------------------------------------------------------
     * 7)  Promote to a full session
     * ---------------------------------------------------------------- */
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['role']      = $user['role'];
    $fullName = trim(preg_replace('/\s+/', ' ',
        ($user['first_name'] ?? '').' '.($user['middle_name'] ?? '').' '.($user['last_name'] ?? '')
    ));
    $_SESSION['full_name'] = $fullName;
    // Ensure student_name is set immediately so UI shows the correct name without a manual refresh
    $_SESSION['student_name'] = $_SESSION['full_name'];
    $_SESSION['user'] = [
        'id'            => $user['id'],
        'username'      => $user['username'],
        'email'         => $user['email'],
        'full_name'     => $_SESSION['full_name'],
        'role'          => $user['role'],
        'authenticated' => true
    ];
    // Fix: Ensure activity timestamps are fresh to prevent immediate session timeout
    $_SESSION['last_activity'] = time();
    $_SESSION['last_user_activity'] = time();

    // Single-session: record current session as the active one and write initial heartbeat
    try {
        // Check for concurrent session setting
        $allowConcurrent = false;
        try {
            $stmtSet = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'allow_concurrent_sessions'");
            $setting = $stmtSet->fetch(PDO::FETCH_ASSOC);
            $allowConcurrent = !empty($setting) && $setting['setting_value'] === '1';
        } catch (Throwable $e) {
            // ignore
        }

        // Ensure mapping table exists
        $conn->exec("CREATE TABLE IF NOT EXISTS user_single_sessions (
            user_id INT PRIMARY KEY,
            session_id VARCHAR(128) NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_user_single_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $sidNow = session_id();
        
        // If concurrent sessions not allowed, clear old sessions for this user
        if (!$allowConcurrent) {
             $del = $conn->prepare("DELETE FROM active_sessions WHERE user_id = ?");
             $del->execute([(int)$user['id']]);
        }

        $stmtUp = $conn->prepare('INSERT INTO user_single_sessions (user_id, session_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE session_id = VALUES(session_id), updated_at = CURRENT_TIMESTAMP');
        $stmtUp->execute([(int)$user['id'], $sidNow]);

        // Ensure active_sessions exists and upsert this session immediately
        $conn->exec("CREATE TABLE IF NOT EXISTS active_sessions (
            session_id VARCHAR(128) PRIMARY KEY,
            user_id INT NULL,
            role ENUM('super_admin','admin','faculty','student') NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            last_activity DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_active_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $ip   = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua   = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $stmtH = $conn->prepare("INSERT INTO active_sessions (session_id, user_id, role, ip_address, user_agent, last_activity)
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
        // ignore login post-steps errors
    }

    /* ------------------------------------------------------------------
     * 8) Redirect URL based on role or force password change
     * ---------------------------------------------------------------- */
    // Force change password for students if either the flag is set OR the account is pending.
    if ($roleLower === 'student' && (!empty($mustChange) || $wasPending)) {
        $redirect = '/NewFolder/auth/force_change_password.php';
    } else {
        switch (strtolower($user['role'])) {
            case 'superadmin':
            case 'super_admin':
                $redirect = '/NewFolder/super_admin/frontend/views/dashboard.php';
                break;
            case 'admin':
                $redirect = '/NewFolder/admin/frontend/views/dashboard.php';
                break;
            case 'faculty':
                $redirect = '/NewFolder/faculty/frontend/views/dashboard.php';
                break;
            default:                // student
                $redirect = '/NewFolder/student/frontend/views/dashboard.php';
                break;
        }
    }

    otp_log('otp_success', ['user_id' => $userId, 'redirect' => $redirect, 'role' => $roleLower, 'must_change_password' => (int)$mustChange]);
    sendJsonResponse(true, 'OTP verified', $redirect, 200, null, [
        'role' => $roleLower,
        'must_change_password' => (int)$mustChange
    ]);

} catch (Throwable $e) {
    otp_log('exception', ['error' => $e->getMessage()]);
    sendJsonResponse(false, 'Server error', '', 500, $e->getMessage());
}
