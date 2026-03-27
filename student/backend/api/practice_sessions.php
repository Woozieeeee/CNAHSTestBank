<?php
/**
 * Practice Sessions API (Student)
 * Endpoint: /NewFolder/student/backend/api/practice_sessions.php
 * Methods:
 *  - GET    List my sessions (optional filters set_id, mode, active)
 *  - POST   Start a session { set_id, mode:'flashcards'|'learn'|'test', settings? }
 *  - PUT    Complete a session { id, completed_at? }
 */

$reqOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($reqOrigin && $host) {
    $oHost = parse_url($reqOrigin, PHP_URL_HOST);
    if ($oHost && strcasecmp($oHost, $host) === 0) {
        header('Access-Control-Allow-Origin: ' . $reqOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
}
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

function json_error(int $code, string $message, array $extra = []): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message] + $extra);
    exit;
}
function json_ok(array $data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => true] + $data);
    exit;
}

if (!isset($_SESSION['user_id']) || strtolower((string)($_SESSION['role'] ?? '')) !== 'student') {
    json_error(401, 'Unauthorized');
}
$userId = (int)$_SESSION['user_id'];

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) { json_error(500, 'Database connection failed'); }

function read_json(): array { $raw = file_get_contents('php://input'); $d = json_decode($raw ?: '[]', true); return is_array($d) ? $d : []; }
function owns_set(PDO $pdo, int $uid, int $setId): bool {
    $st = $pdo->prepare('SELECT 1 FROM practice_sets WHERE id = :sid AND owner_id = :uid');
    $st->execute([':sid'=>$setId, ':uid'=>$uid]);
    return (bool)$st->fetchColumn();
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
try {
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id > 0) {
            // Single session (ownership enforced)
            $st = $pdo->prepare('SELECT s.* FROM practice_sessions s INNER JOIN practice_sets ps ON ps.id = s.set_id WHERE s.id = :id AND s.user_id = :uid');
            $st->execute([':id'=>$id, ':uid'=>$userId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) json_error(404,'Not found');
            // decode settings JSON for convenience
            if (!empty($row['settings'])) {
                $decoded = json_decode($row['settings'], true);
                if (json_last_error() === JSON_ERROR_NONE) { $row['settings'] = $decoded; }
            }
            json_ok(['item'=>$row]);
        }
        $setId = isset($_GET['set_id']) ? (int)$_GET['set_id'] : 0;
        $mode  = isset($_GET['mode']) ? (string)$_GET['mode'] : '';
        $active = isset($_GET['active']) ? (int)$_GET['active'] : -1; // -1 any, 1 active (no completed_at), 0 completed
        $sql = 'SELECT s.* FROM practice_sessions s INNER JOIN practice_sets ps ON ps.id = s.set_id WHERE s.user_id = :uid';
        $params = [':uid'=>$userId];
        if ($setId > 0) { $sql .= ' AND s.set_id = :sid'; $params[':sid']=$setId; }
        if ($mode !== '') { $sql .= ' AND s.mode = :m'; $params[':m']=$mode; }
        if ($active === 1) { $sql .= ' AND s.completed_at IS NULL'; }
        if ($active === 0) { $sql .= ' AND s.completed_at IS NOT NULL'; }
        $sql .= ' ORDER BY s.started_at DESC, s.id DESC LIMIT 100';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        json_ok(['items'=>$rows]);
    }

    if ($method === 'POST') {
        $b = read_json();
        $setId = (int)($b['set_id'] ?? 0);
        $mode = (string)($b['mode'] ?? 'flashcards');
        $settings = $b['settings'] ?? null;
        if ($setId < 1) json_error(422,'set_id is required');
        if (!in_array($mode, ['flashcards','learn','test'], true)) json_error(422,'invalid mode');
        if (!owns_set($pdo, $userId, $setId)) json_error(403,'Forbidden');
        $settingsJson = $settings===null ? null : json_encode($settings, JSON_UNESCAPED_UNICODE);
        $st = $pdo->prepare('INSERT INTO practice_sessions (user_id, set_id, mode, settings) VALUES (:uid,:sid,:mode,:settings)');
        $st->execute([':uid'=>$userId, ':sid'=>$setId, ':mode'=>$mode, ':settings'=>$settingsJson]);
        $id = (int)$pdo->lastInsertId();
        json_ok(['item'=>['id'=>$id,'user_id'=>$userId,'set_id'=>$setId,'mode'=>$mode,'settings'=>$settings]],201);
    }

    if ($method === 'PUT') {
        $b = read_json();
        $id = (int)($b['id'] ?? 0);
        if ($id < 1) json_error(422,'id is required');
        // ensure ownership by joining sets
        $own = $pdo->prepare('SELECT s.id FROM practice_sessions s INNER JOIN practice_sets ps ON ps.id = s.set_id WHERE s.id = :id AND s.user_id = :uid');
        $own->execute([':id'=>$id, ':uid'=>$userId]);
        if (!$own->fetchColumn()) json_error(403,'Forbidden');
        $completedAt = isset($b['completed_at']) ? (string)$b['completed_at'] : null; // optional ISO string
        $sql = 'UPDATE practice_sessions SET completed_at = :ca WHERE id = :id';
        $pdo->prepare($sql)->execute([':ca'=>$completedAt ?: date('Y-m-d H:i:s'), ':id'=>$id]);
        json_ok(['updated'=>true]);
    }

    json_error(405,'Method not allowed');
} catch (PDOException $e) {
    error_log('[practice_sessions.php] DB error: '.$e->getMessage());
    json_error(500,'Database error');
} catch (Throwable $e) {
    error_log('[practice_sessions.php] Error: '.$e->getMessage());
    json_error(500,'Server error');
}
