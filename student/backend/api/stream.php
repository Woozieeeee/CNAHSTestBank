<?php
/**
 * Secure Stream/Download Endpoint
 * Endpoint: /NewFolder/student/backend/api/stream.php?id=123&token=... (video)
 *           /NewFolder/student/backend/api/stream.php?id=123&view=1 (pdf inline)
 *           /NewFolder/student/backend/api/stream.php?id=123&download=1 (pdf download)
 * Methods: GET
 * Auth: Requires logged-in student. Video streaming requires signed token.
 * Features: HTTP 206 Range support for videos; audit logging.
 */

// Note: we only output JSON on error. On success for videos, we output binary stream with proper headers.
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
require_once __DIR__ . '/../../../auth/auth_middleware.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_write_close();

// Load media config (FFmpeg path, toggles, stream secret)
require_once __DIR__ . '/../../../config/media.php';

function json_error(int $code, string $message): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Helper: acquire a short-lived lock to prevent concurrent duplicate downloads
if (!function_exists('acquire_download_lock')) {
    function acquire_download_lock(int $rid, int $uid, int $ttl = 30): void {
        $dir = sys_get_temp_dir();
        $key = 'nf_dl_' . $rid . '_' . $uid . '.lock';
        $path = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $key;
        // If a recent lock exists, block
        if (file_exists($path)) {
            $mtime = @filemtime($path) ?: 0;
            if ((time() - $mtime) < max(5, $ttl)) {
                json_error(429, 'Another download is in progress. Please wait a moment.');
            }
            @unlink($path); // stale
        }
        $h = @fopen($path, 'x');
        if ($h === false) {
            json_error(429, 'Another download is in progress. Please wait a moment.');
        }
        @fclose($h);
        // Ensure cleanup
        register_shutdown_function(function() use ($path) { @unlink($path); });
    }
}

// Allow students and privileged roles
$role = strtolower((string)($_SESSION['role'] ?? ''));
if (!isset($_SESSION['user_id']) || !in_array($role, ['student','faculty','admin','super_admin'], true)) {
    json_error(401, 'Unauthorized');
}

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) { json_error(500, 'Database connection failed'); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) { json_error(400, 'Missing or invalid id'); }
$download = isset($_GET['download']) ? (int)$_GET['download'] : 0;
$view = isset($_GET['view']) ? (int)$_GET['view'] : 0;

// Load resource
// Detect resources table
$tbl = 'resources';
if ($pdo->query("SHOW TABLES LIKE 'faculty_resources'")->fetchColumn()) {
    $tbl = 'faculty_resources';
}
$publishedCond = ($tbl === 'resources') ? 'published = 1 AND deleted_at IS NULL' : 'visibility = "published"';
$sql = "SELECT id, title, type, mime_type, file_path, file_size AS size_bytes, 1 AS allow_download FROM {$tbl} WHERE id = :id AND {$publishedCond} LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$res = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$res) { json_error(404, 'Resource not found'); }

// Resolve file absolute path
function abs_path(string $filePath): string {
    if (strlen($filePath) > 0 && ($filePath[0] === '/' || preg_match('/^[A-Za-z]:\\\\/', $filePath))) {
        // Path starting with /NewFolder/... should be relative to docroot
        if (strpos($filePath, '/NewFolder/') === 0) {
            return rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . $filePath;
        }
        return $filePath;
    }
    return rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . '/NewFolder/' . ltrim($filePath, '/\\');
}

$file = abs_path((string)$res['file_path']);
if (!$file || !is_file($file) || !is_readable($file)) {
    json_error(404, 'File not found');
}

$userId = (int)$_SESSION['user_id'];
$type = $res['type'];
$mime = $res['mime_type'] ?: '';

// Normalize MIME for known types when missing
if ($type === 'pdf' && $mime === '') { $mime = 'application/pdf'; }

// Infer file extension from path or MIME for Content-Disposition filename
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if ($ext === '' || $ext === null) {
    if ($mime === 'application/pdf') { $ext = 'pdf'; }
    elseif ($mime === 'video/mp4') { $ext = 'mp4'; }
    elseif ($mime === 'video/webm') { $ext = 'webm'; }
    else { $ext = 'bin'; }
}

// Fallback MIME for videos when missing: infer from extension; default to mp4
if ($type === 'video' && $mime === '') {
    if ($ext === 'mp4') { $mime = 'video/mp4'; }
    elseif ($ext === 'webm') { $mime = 'video/webm'; }
    else { $mime = 'video/mp4'; }
}

// Helper: build a safe download filename based on title and id
if (!function_exists('build_download_filename')) {
    function build_download_filename($title, int $id, string $ext): string {
        $base = trim((string)$title);
        if ($base === '') { $base = 'resource-' . $id; }
        // Transliterate to ASCII when possible
        if (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base);
            if ($t !== false && $t !== null) { $base = $t; }
        }
        // Replace invalid filename chars with dashes
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
        $base = trim($base, '.-_');
        if ($base === '') { $base = 'resource-' . $id; }
        // Limit length to be safe across platforms
        if (strlen($base) > 100) { $base = substr($base, 0, 100); }
        return $base . '.' . ltrim($ext, '.');
    }
}

// Video streaming/download requires a valid token
if ($type === 'video') {
    // Determine download permission now; token still required
    $globalAllow = (string)getenv('MEDIA_ALLOW_VIDEO_DOWNLOADS') === '1';
    $perResourceAllow = ((int)($res['allow_download'] ?? 0)) === 1;
    $roleAllow = in_array($role, ['faculty','admin','super_admin'], true);
    $downloadAllowed = $globalAllow || $perResourceAllow || $roleAllow;
    if ($download && !$downloadAllowed) { json_error(403, 'Downloads not allowed for this video'); }
    $token = isset($_GET['token']) ? (string)$_GET['token'] : '';
    if ($token === '') { json_error(403, 'Missing token'); }
    if ($download) { acquire_download_lock($id, $userId, 30); }

    function stream_secret(): string {
        $secret = getenv('MEDIA_STREAM_SECRET');
        if (!$secret || $secret === '') { $secret = 'change-me-dev-secret'; }
        return $secret;
    }
    function b64urldecode(string $s): string {
        $p = strtr($s, '-_', '+/');
        $pad = strlen($p) % 4;
        if ($pad) { $p .= str_repeat('=', 4 - $pad); }
        return base64_decode($p);
    }
    // token format: rid.uid.exp.sig
    $parts = explode('.', $token);
    if (count($parts) !== 4) { json_error(403, 'Invalid token'); }
    [$rid, $uid, $exp, $sig] = $parts;
    if ((int)$rid !== $id || (int)$uid !== $userId) { json_error(403, 'Invalid token subject'); }
    if ((int)$exp < time()) { json_error(403, 'Token expired'); }
    $payload = $rid . '|' . $uid . '|' . $exp;
    $calc = hash_hmac('sha256', $payload, stream_secret(), true);
    if (!hash_equals($calc, b64urldecode($sig))) { json_error(403, 'Invalid token signature'); }
}

// At this point authorized. Serve file with Range support (videos) or as attachment for PDF download when requested.
$fp = fopen($file, 'rb');
if ($fp === false) { json_error(500, 'Failed to open file'); }

$size = filesize($file);
$start = 0;
$end = $size - 1;
$length = $size;

if ($type === 'video') {
    header('Content-Type: ' . $mime);
    header('Accept-Ranges: bytes');
    if ($download) {
        $filename = build_download_filename((string)($res['title'] ?? ''), $id, $ext);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
    }

    if (isset($_SERVER['HTTP_RANGE'])) {
        if (preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            $start = (int)$m[1];
            if ($m[2] !== '') {
                $end = (int)$m[2];
            }
            if ($end >= $size) { $end = $size - 1; }
            if ($start > $end || $start < 0) { fclose($fp); json_error(416, 'Invalid Range'); }
            $length = $end - $start + 1;
            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes $start-$end/$size");
        }
    }
    header('Content-Length: ' . $length);

    // Stream the bytes
    fseek($fp, $start);
    $chunk = 8192 * 16;
    while (!feof($fp) && $length > 0) {
        $read = ($length > $chunk) ? $chunk : $length;
        $buffer = fread($fp, $read);
        echo $buffer;
        flush();
        $length -= strlen($buffer);
        if (connection_status() != CONNECTION_NORMAL) { break; }
    }
    fclose($fp);

    // Log stream or download
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $action = $download ? 'download' : 'stream';
        $stmtLog = $pdo->prepare('INSERT INTO resource_access_logs (resource_id, user_id, action, ip, user_agent) VALUES (?,?,?,?,?)');
        $stmtLog->execute([$id, $userId, $action, $ip, $ua]);
        // Increment aggregated views counter (only for non-download stream)
        if ($action === 'stream' && $tbl === 'faculty_resources') {
            $pdo->prepare('UPDATE faculty_resources SET views = views + 1 WHERE id = ?')->execute([$id]);
        }
    } catch (Throwable $e) {}

    exit;
}

// For PDFs: allow inline view (default) or attachment when explicitly requested
if ($type === 'pdf') {
    header('Content-Type: ' . ($mime ?: 'application/pdf'));
    header('Content-Length: ' . $size);
    $filename = build_download_filename((string)($res['title'] ?? ''), $id, $ext);
    $disp = $download ? 'attachment' : 'inline';
    if ($download) { acquire_download_lock($id, $userId, 15); }
    header('Content-Disposition: ' . $disp . '; filename="' . $filename . '"');
    fpassthru($fp);
    fclose($fp);
    try {
        $action = $download ? 'download' : 'view';
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $stmtLog = $pdo->prepare('INSERT INTO resource_access_logs (resource_id, user_id, action, ip, user_agent) VALUES (?,?,?,?,?)');
        $stmtLog->execute([$id, $userId, $action, $ip, $ua]);
        if ($action === 'view' && $tbl === 'faculty_resources') {
            $pdo->prepare('UPDATE faculty_resources SET views = views + 1 WHERE id = ?')->execute([$id]);
        }
    } catch (Throwable $e) {}
    exit;
}

fclose($fp);
json_error(400, 'Unsupported request');
