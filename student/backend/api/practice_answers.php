<?php
/**
 * Practice Answers API (Student)
 * Endpoint: /NewFolder/student/backend/api/practice_answers.php
 * Methods:
 *  - GET    List answers by session_id (ownership enforced)
 *  - POST   Submit an answer { session_id, term_id, item_type:'mc'|'tf'|'sa', user_answer:any, is_correct:boolean, time_ms? }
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
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
function owns_session(PDO $pdo, int $uid, int $sessionId): bool {
    $st = $pdo->prepare('SELECT 1 FROM practice_sessions WHERE id = :sid AND user_id = :uid');
    $st->execute([':sid'=>$sessionId, ':uid'=>$uid]);
    return (bool)$st->fetchColumn();
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
try {
    if ($method === 'GET') {
        $sessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
        if ($sessionId < 1) json_error(422, 'session_id is required');
        if (!owns_session($pdo, $userId, $sessionId)) json_error(403, 'Forbidden');
        $st = $pdo->prepare('SELECT a.* FROM practice_answers a WHERE a.session_id = :sid ORDER BY a.id ASC');
        $st->execute([':sid'=>$sessionId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        json_ok(['items'=>$rows]);
    }

    if ($method === 'POST') {
        $b = read_json();
        $sessionId = (int)($b['session_id'] ?? 0);
        $termId = (int)($b['term_id'] ?? 0);
        $type = (string)($b['item_type'] ?? 'mc');
        $answer = $b['user_answer'] ?? null;
        $isCorrect = isset($b['is_correct']) ? (int)((bool)$b['is_correct']) : 0;
        $timeMs = isset($b['time_ms']) ? (int)$b['time_ms'] : null;
        if ($sessionId < 1 || $termId < 1) json_error(422, 'session_id and term_id are required');
        if (!in_array($type, ['mc','tf','sa'], true)) json_error(422, 'invalid item_type');
        if (!owns_session($pdo, $userId, $sessionId)) json_error(403, 'Forbidden');
        $answerJson = $answer===null ? null : (is_string($answer) ? $answer : json_encode($answer, JSON_UNESCAPED_UNICODE));
        $st = $pdo->prepare('INSERT INTO practice_answers (session_id, term_id, item_type, user_answer, is_correct, time_ms) VALUES (:sid,:tid,:t,:ans,:ok,:ms)');
        $st->execute([':sid'=>$sessionId, ':tid'=>$termId, ':t'=>$type, ':ans'=>$answerJson, ':ok'=>$isCorrect, ':ms'=>$timeMs]);
        $id = (int)$pdo->lastInsertId();
        json_ok(['item'=>['id'=>$id,'session_id'=>$sessionId,'term_id'=>$termId,'item_type'=>$type,'is_correct'=>$isCorrect,'time_ms'=>$timeMs]],201);
    }

    json_error(405,'Method not allowed');
} catch (PDOException $e) {
    error_log('[practice_answers.php] DB error: '.$e->getMessage());
    json_error(500,'Database error');
} catch (Throwable $e) {
    error_log('[practice_answers.php] Error: '.$e->getMessage());
    json_error(500,'Server error');
}
