<?php
// faculty/backend/api/session_ping.php
// Lightweight endpoint to refresh faculty session inactivity timer.

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Force AuthMiddleware to return JSON on failure by spoofing Accept header
$_SERVER['HTTP_ACCEPT'] = 'application/json';

// Use AuthMiddleware for consistent session handling
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

header('Content-Type: application/json');

// Check if user is authenticated (AuthMiddleware should have handled this, but just in case)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Not authenticated']);
    exit;
}

$shouldTouch = filter_input(INPUT_GET, 'touch', FILTER_VALIDATE_BOOLEAN);
if ($shouldTouch === null) {
    // Support numeric/legacy truthy values like touch=1
    $rawTouch = $_GET['touch'] ?? null;
    if ($rawTouch !== null) {
        $shouldTouch = in_array((string)$rawTouch, ['1','true','yes','on'], true);
    }
}

if ($shouldTouch) {
    // AuthMiddleware skips updating last_activity for session_ping.php
    // So we must do it manually here if touch is requested
    $_SESSION['last_activity'] = time();
    $_SESSION['last_user_activity'] = time();
    
    // Update active_sessions table
    try {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        if (class_exists('Database')) {
            $db = new Database();
            $pdo = $db->getConnection();
            if ($pdo) {
                $sid = session_id();
                $uid = (int)$_SESSION['user_id'];
                $role = $_SESSION['role'] ?? 'faculty';
                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
                
                $sql = "INSERT INTO active_sessions (session_id, user_id, role, ip_address, user_agent, last_activity) 
                        VALUES (:sid, :uid, :role, :ip, :ua, NOW()) 
                        ON DUPLICATE KEY UPDATE last_activity = NOW()";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':sid' => $sid,
                    ':uid' => $uid,
                    ':role' => $role,
                    ':ip' => $ip,
                    ':ua' => $ua
                ]);
            }
        }
    } catch (Throwable $e) {
        // Ignore DB errors for ping
        error_log("Session ping DB error: " . $e->getMessage());
    }
}

$timeoutMinutes = 30;
try {
    $role = $_SESSION['role'] ?? 'faculty';
    $timeoutMinutes = auth_get_session_timeout_minutes($role);
} catch (Throwable $e) {
    $timeoutMinutes = 30;
}

echo json_encode([
    'ok' => true,
    'ts' => $_SESSION['last_activity'] ?? time(),
    'timeout_minutes' => $timeoutMinutes
]);

