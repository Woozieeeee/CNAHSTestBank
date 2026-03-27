<?php
/**
 * Student Resource Details API
 * Endpoint: /NewFolder/student/backend/api/resource.php?id=123
 * Method: GET
 * Auth: Requires logged-in student.
 * Side-effect: logs a 'view' in resource_access_logs.
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Session handled by auth_middleware
require_once __DIR__ . '/../../../auth/auth_middleware.php';
// Ensure session is started if auth_middleware didn't (though it should)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_write_close();

// Load media config (FFmpeg path, toggles, stream secret)
require_once __DIR__ . '/../../../config/media.php';

function json_error(int $code, string $message, array $extra = []): void {
    http_response_code($code);
    echo json_encode(array_merge(['success' => false, 'message' => $message], $extra));
    exit;
}

// Allow students, faculty, admins to view details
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

$sql = "SELECT id, category_id, title, description, type, mime_type, file_size AS size_bytes,
               duration AS duration_seconds, allow_download, faculty_id AS uploaded_by, NULL AS thumbnail_path, file_path, created_at
        FROM faculty_resources
        WHERE id = :id AND is_active = 1
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$resource) { json_error(404, 'Resource not found'); }

// Build URLs and token for videos
function base_url(): string {
    // crude base path builder
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Strip any port to ensure localhost-only URLs
    $hostname = explode(':', $host)[0] ?: 'localhost';
    return $scheme . '://' . $hostname . '/NewFolder';
}

function stream_secret(): string {
    $secret = getenv('MEDIA_STREAM_SECRET');
    if (!$secret || $secret === '') {
        // Fallback dev secret; recommend setting MEDIA_STREAM_SECRET in config/media.php
        $secret = 'change-me-dev-secret';
        error_log('[resources] MEDIA_STREAM_SECRET not set; using fallback.');
    }
    return $secret;
}

function b64url(string $s): string {
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function generate_stream_token(int $rid, int $uid, int $ttlSeconds = 600): string {
    $exp = time() + max(60, $ttlSeconds);
    $payload = $rid . '|' . $uid . '|' . $exp;
    $sig = hash_hmac('sha256', $payload, stream_secret(), true);
    return $rid . '.' . $uid . '.' . $exp . '.' . b64url($sig);
}

$userId = (int)$_SESSION['user_id'];
$data = $resource;
unset($data['file_path']); // do not expose

if ($resource['type'] === 'video') {
    $token = generate_stream_token($id, $userId);
    $data['stream_url'] = base_url() . '/student/backend/api/stream.php?id=' . $id . '&token=' . urlencode($token);
    // Determine download permission: global toggle OR per-resource flag OR privileged role
    $globalAllow = (string)getenv('MEDIA_ALLOW_VIDEO_DOWNLOADS') === '1';
    $perResourceAllow = ((int)($resource['allow_download'] ?? 0)) === 1;
    $uploaderAllow = ((int)($resource['uploaded_by'] ?? 0)) === $userId; // uploader can always download
    $roleAllow = in_array($role, ['faculty','admin','super_admin'], true);
    $canDownload = $globalAllow || $perResourceAllow || $roleAllow || $uploaderAllow;
    $data['can_download'] = $canDownload ? true : false;
    if ($canDownload) {
        $data['download_url'] = base_url() . '/student/backend/api/stream.php?id=' . $id . '&token=' . urlencode($token) . '&download=1';
    }
    // Discover captions (WebVTT) next to the video file and expose secure URLs
    try {
        $videoPath = (string)($resource['file_path'] ?? '');
        $absBase = function(string $filePath): string {
            if (strlen($filePath) > 0 && ($filePath[0] === '/' || preg_match('/^[A-Za-z]:\\\\/', $filePath))) {
                return $filePath;
            }
            $base = realpath(__DIR__ . '/../../../resources/uploads');
            return $base ? ($base . DIRECTORY_SEPARATOR . ltrim($filePath, '/\\')) : $filePath;
        };
        $full = $absBase($videoPath);
        if ($full && is_file($full)) {
            $dir = dirname($full);
            $base = pathinfo($full, PATHINFO_FILENAME);
            $vtts = glob($dir . DIRECTORY_SEPARATOR . $base . '*.vtt') ?: [];
            $plain = $dir . DIRECTORY_SEPARATOR . $base . '.vtt';
            if (is_file($plain)) { $vtts[] = $plain; }
            // unique + sort for stable order
            $vtts = array_values(array_unique(array_filter($vtts, fn($p) => is_file($p) && is_readable($p))));
            sort($vtts);
            $inferLang = function(string $p): string {
                $name = basename($p);
                if (preg_match('/\.([a-z]{2,3})\.vtt$/i', $name, $m)) { return strtolower($m[1]); }
                return '';
            };
            $langLabel = function(string $code): string {
                $map = [
                    'en' => 'English', 'eng' => 'English',
                    'fil' => 'Filipino', 'tl' => 'Filipino',
                ];
                return $map[$code] ?? strtoupper($code ?: '');
            };
            $caps = [];
            foreach ($vtts as $p) {
                $lang = $inferLang($p);
                $label = $langLabel($lang);
                $url = base_url() . '/student/backend/api/captions.php?id=' . $id . '&token=' . urlencode($token);
                if ($lang !== '') { $url .= '&lang=' . urlencode($lang); }
                $caps[] = [
                    'lang' => $lang,
                    'label' => $label !== '' ? $label : 'Subtitles',
                    'url' => $url,
                    'kind' => 'subtitles'
                ];
            }
            if (!empty($caps)) {
                // Prefer English default when available, otherwise first
                $defaultIdx = 0;
                foreach ($caps as $i => $c) { if (in_array($c['lang'], ['en','eng'], true)) { $defaultIdx = $i; break; } }
                foreach ($caps as $i => &$c) { $c['default'] = ($i === $defaultIdx); }
                unset($c);
                $data['captions'] = $caps;
            }
        }
    } catch (Throwable $e) {
        // Non-fatal; omit captions on error
    }
} else if ($resource['type'] === 'pdf') {
    // Provide explicit inline view URL and download URL
    $data['view_url'] = base_url() . '/student/backend/api/stream.php?id=' . $id . '&view=1';
    $data['download_url'] = base_url() . '/student/backend/api/stream.php?id=' . $id . '&download=1';
    $data['can_download'] = true;
}

// Log view
try {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $stmtLog = $pdo->prepare('INSERT INTO resource_access_logs (resource_id, user_id, action, ip, user_agent) VALUES (?,?,?,?,?)');
    $stmtLog->execute([$id, $userId, 'view', $ip, $ua]);
    // Bump aggregate views counter
    $pdo->prepare('UPDATE faculty_resources SET views = views + 1 WHERE id = ?')->execute([$id]);
} catch (Throwable $e) {
    // non-fatal
}

echo json_encode(['success' => true, 'item' => $data]);
