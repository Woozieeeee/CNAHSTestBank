<?php
/**
 * Secure Captions Endpoint (WebVTT)
 * Endpoint: /NewFolder/student/backend/api/captions.php?id=123&token=...&lang=en
 * Method: GET
 * Auth: Requires logged-in student (or higher). Requires signed token (same as video stream token).
 */

// CORS: restrict to same-origin only; allow credentials for session cookies
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    $originHost = parse_url($origin, PHP_URL_HOST);
    $serverHost = $_SERVER['HTTP_HOST'] ?? '';
    if ($originHost && strcasecmp((string)$originHost, (string)$serverHost) === 0) {
        header("Access-Control-Allow-Origin: $origin");
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

require_once __DIR__ . '/../../../config/media.php';

function json_error_captions(int $code, string $message): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

$role = strtolower((string)($_SESSION['role'] ?? ''));
if (!isset($_SESSION['user_id']) || !in_array($role, ['student','faculty','admin','super_admin'], true)) {
    json_error_captions(401, 'Unauthorized');
}

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) { json_error_captions(500, 'Database connection failed'); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) { json_error_captions(400, 'Missing or invalid id'); }
$lang = isset($_GET['lang']) ? strtolower(trim((string)$_GET['lang'])) : '';

// Load resource
$stmt = $pdo->prepare('SELECT id, type, mime_type, file_path FROM resources WHERE id = :id AND published = 1 AND deleted_at IS NULL LIMIT 1');
$stmt->execute([':id' => $id]);
$res = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$res) { json_error_captions(404, 'Resource not found'); }
if (($res['type'] ?? '') !== 'video') { json_error_captions(400, 'Captions available for videos only'); }

// Resolve absolute path to the media file
function abs_path_captions(string $filePath): string {
    if (strlen($filePath) > 0 && ($filePath[0] === '/' || preg_match('/^[A-Za-z]:\\\\/', $filePath))) {
        return $filePath; // already absolute
    }
    $base = realpath(__DIR__ . '/../../../resources/uploads');
    return $base ? ($base . DIRECTORY_SEPARATOR . ltrim($filePath, '/\\')) : $filePath;
}

$file = abs_path_captions((string)$res['file_path']);
if (!$file || !is_file($file) || !is_readable($file)) {
    json_error_captions(404, 'Video file not found');
}

// Validate token: rid.uid.exp.sig using MEDIA_STREAM_SECRET
$userId = (int)$_SESSION['user_id'];
$token = isset($_GET['token']) ? (string)$_GET['token'] : '';
if ($token === '') { json_error_captions(403, 'Missing token'); }

function stream_secret_captions(): string {
    $secret = getenv('MEDIA_STREAM_SECRET');
    if (!$secret || $secret === '') { $secret = 'change-me-dev-secret'; }
    return $secret;
}
function b64urldecode_captions(string $s): string {
    $p = strtr($s, '-_', '+/');
    $pad = strlen($p) % 4;
    if ($pad) { $p .= str_repeat('=', 4 - $pad); }
    return base64_decode($p);
}
$parts = explode('.', $token);
if (count($parts) !== 4) { json_error_captions(403, 'Invalid token'); }
[$rid, $uid, $exp, $sig] = $parts;
if ((int)$rid !== $id || (int)$uid !== $userId) { json_error_captions(403, 'Invalid token subject'); }
if ((int)$exp < time()) { json_error_captions(403, 'Token expired'); }
$payload = $rid . '|' . $uid . '|' . $exp;
$calc = hash_hmac('sha256', $payload, stream_secret_captions(), true);
if (!hash_equals($calc, b64urldecode_captions($sig))) { json_error_captions(403, 'Invalid token signature'); }

// Locate captions near the video file
$dir = dirname($file);
$base = pathinfo($file, PATHINFO_FILENAME);

// Gather candidate .vtt files
$candidates = [];
$pattern = $dir . DIRECTORY_SEPARATOR . $base . '*.vtt';
foreach (glob($pattern) as $vtt) {
    if (!is_file($vtt) || !is_readable($vtt)) continue;
    $candidates[] = $vtt;
}
// Also consider plain basename.vtt
$plain = $dir . DIRECTORY_SEPARATOR . $base . '.vtt';
if (is_file($plain) && is_readable($plain) && !in_array($plain, $candidates, true)) {
    $candidates[] = $plain;
}

if (empty($candidates)) {
    json_error_captions(404, 'Captions not found');
}

// Pick the best match
function infer_lang_from_filename(string $filePath): string {
    $name = basename($filePath);
    // Match .xx.vtt or .xxx.vtt
    if (preg_match('/\.([a-z]{2,3})\.vtt$/i', $name, $m)) {
        return strtolower($m[1]);
    }
    return '';
}

$selected = null;
if ($lang !== '') {
    foreach ($candidates as $cand) {
        $code = infer_lang_from_filename($cand);
        if ($code === $lang) { $selected = $cand; break; }
        // Support common aliases for Filipino/Tagalog
        if (in_array($lang, ['fil','tl'], true) && in_array($code, ['fil','tl'], true)) { $selected = $cand; break; }
        if ($lang === 'en' && $code === 'eng') { $selected = $cand; break; }
    }
}
if ($selected === null) {
    // Prefer explicit language files, fallback to plain .vtt
    $preferredOrder = ['fil','tl','en','eng'];
    foreach ($preferredOrder as $pref) {
        foreach ($candidates as $cand) {
            if (infer_lang_from_filename($cand) === $pref) { $selected = $cand; break 2; }
        }
    }
    if ($selected === null) {
        // Otherwise pick the first one (stable order by sort)
        sort($candidates);
        $selected = $candidates[0];
    }
}

if (!$selected || !is_file($selected) || !is_readable($selected)) {
    json_error_captions(404, 'Caption file not readable');
}

// Serve as WebVTT
$size = filesize($selected);
header('Content-Type: text/vtt; charset=utf-8');
if ($size !== false) { header('Content-Length: ' . $size); }
$dlName = 'resource-' . $id;
$slang = infer_lang_from_filename($selected);
if ($slang !== '') { $dlName .= '-' . $slang; }
$dlName .= '.vtt';
header('Content-Disposition: inline; filename="' . $dlName . '"');
readfile($selected);

// Log caption access (non-fatal)
try {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $stmtLog = $pdo->prepare('INSERT INTO resource_access_logs (resource_id, user_id, action, ip, user_agent) VALUES (?,?,?,?,?)');
    $stmtLog->execute([$id, $userId, 'captions', $ip, $ua]);
} catch (Throwable $e) {}

exit;
