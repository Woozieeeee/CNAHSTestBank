<?php
// student/backend/api/session_lock.php
// Enforces single active session per user+exam with heartbeat

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Use the same auth/session handling as the student area to ensure user_id is populated
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
// Use the central Database class from config to avoid class name collision with includes/Database.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
// Ensure JSON response even if auth fails
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = (int)($e->getCode() ?: 401);
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage() ?: 'Unauthorized', 'code' => $code]);
    exit;
}

function json_out($ok, $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['success' => $ok], $data));
    exit;
}

try {
    $db = (new Database())->getConnection();

    // Ensure table exists (safe idempotent)
    $db->exec("CREATE TABLE IF NOT EXISTS exam_session_locks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        exam_id VARCHAR(64) NOT NULL,
        session_id VARCHAR(128) NOT NULL,
        device_id VARCHAR(128) NOT NULL,
        ip VARCHAR(64) DEFAULT NULL,
        user_agent VARCHAR(255) DEFAULT NULL,
        last_seen DATETIME NOT NULL,
        created_at DATETIME NOT NULL,
        expires_at DATETIME NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY uniq_user_exam (user_id, exam_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $input['action'] ?? ($_GET['action'] ?? 'status');

    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $examId = $input['examId'] ?? ($_GET['examId'] ?? '');
    $sessionId = $input['sessionId'] ?? '';
    $deviceId = $input['deviceId'] ?? '';
    $now = new DateTime('now');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if (!$userId || !$examId) {
        json_out(false, ['message' => 'Unauthorized or missing examId'], 401);
    }

    // Configurable heartbeat window
    $ttlSeconds = 30;        // lock expiry window
    $graceSeconds = 5;       // small grace
    $expiresAt = (clone $now)->modify("+{$ttlSeconds} seconds");

    if ($action === 'acquire') {
        // Check existing lock
        $stmt = $db->prepare("SELECT * FROM exam_session_locks WHERE user_id=? AND exam_id=? LIMIT 1");
        $stmt->execute([$userId, $examId]);
        $row = $stmt->fetch();

        if ($row) {
            $rowExpires = new DateTime($row['expires_at']);
            $isExpired = $rowExpires < (clone $now)->modify("-{$graceSeconds} seconds");
            if (!$isExpired && (int)$row['is_active'] === 1 && $row['device_id'] !== $deviceId) {
                json_out(false, [
                    'message' => 'Another active session is using this exam. Please close other devices or wait until it times out.',
                    'lock' => [
                        'deviceId' => $row['device_id'],
                        'lastSeen' => $row['last_seen'],
                    ]
                ], 423);
            }
            // Reclaim/refresh lock
            $upd = $db->prepare("UPDATE exam_session_locks SET session_id=?, device_id=?, ip=?, user_agent=?, last_seen=?, expires_at=?, is_active=1 WHERE id=?");
            $upd->execute([$sessionId, $deviceId, $ip, $ua, $now->format('Y-m-d H:i:s'), $expiresAt->format('Y-m-d H:i:s'), $row['id']]);
            json_out(true, ['acquired' => true, 'reused' => true]);
        } else {
            $ins = $db->prepare("INSERT INTO exam_session_locks (user_id, exam_id, session_id, device_id, ip, user_agent, last_seen, created_at, expires_at, is_active)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $ins->execute([$userId, $examId, $sessionId, $deviceId, $ip, $ua, $now->format('Y-m-d H:i:s'), $now->format('Y-m-d H:i:s'), $expiresAt->format('Y-m-d H:i:s')]);
            json_out(true, ['acquired' => true, 'reused' => false]);
        }
    }

    if ($action === 'heartbeat') {
        $upd = $db->prepare("UPDATE exam_session_locks SET last_seen=?, expires_at=?, is_active=1 WHERE user_id=? AND exam_id=? AND device_id=?");
        $ok = $upd->execute([$now->format('Y-m-d H:i:s'), $expiresAt->format('Y-m-d H:i:s'), $userId, $examId, $deviceId]);
        json_out((bool)$ok, ['ok' => (bool)$ok]);
    }

    if ($action === 'release') {
        $upd = $db->prepare("UPDATE exam_session_locks SET is_active=0 WHERE user_id=? AND exam_id=? AND device_id=?");
        $upd->execute([$userId, $examId, $deviceId]);
        json_out(true, ['released' => true]);
    }

    if ($action === 'status') {
        $stmt = $db->prepare("SELECT device_id, last_seen, expires_at, is_active FROM exam_session_locks WHERE user_id=? AND exam_id=? LIMIT 1");
        $stmt->execute([$userId, $examId]);
        $row = $stmt->fetch();
        json_out(true, ['lock' => $row ?: null]);
    }

    json_out(false, ['message' => 'Unknown action'], 400);

} catch (Throwable $e) {
    error_log('session_lock error: ' . $e->getMessage());
    json_out(false, ['message' => 'Internal error'], 500);
}
