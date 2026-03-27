<?php
/**
 * Student Resource Progress API
 * Endpoint: GET  /NewFolder/student/backend/api/resource_progress.php?resource_id=123
 *           POST /NewFolder/student/backend/api/resource_progress.php
 * Body (POST JSON): { resource_id, last_position_seconds, percent }
 * Auth: Requires logged-in student.
 */

// CORS: allow only same-origin and support credentials (session cookies)
// Note: Same-origin requests don't need CORS headers; we add them only when an Origin header is present and matches our host.
$reqOrigin = isset($_SERVER['HTTP_ORIGIN']) ? (string)$_SERVER['HTTP_ORIGIN'] : '';
$host     = isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '';
if ($reqOrigin !== '' && $host !== '') {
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

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// Session handled by auth_middleware
require_once __DIR__ . '/../../../auth/auth_middleware.php';
// Ensure session is started if auth_middleware didn't (though it should)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function json_error(int $code, string $message, array $extra = []): void {
    http_response_code($code);
    echo json_encode(array_merge(['success' => false, 'message' => $message], $extra));
    exit;
}

if (!isset($_SESSION['user_id']) || (strtolower((string)($_SESSION['role'] ?? '')) !== 'student')) {
    json_error(401, 'Unauthorized');
}

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) { json_error(500, 'Database connection failed'); }

$userId = (int)$_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rid = isset($_GET['resource_id']) ? (int)$_GET['resource_id'] : 0;
    
    // If resource_id provided, return specific progress
    if ($rid > 0) {
        $stmt = $pdo->prepare('SELECT last_position AS last_position_seconds, progress_percent AS percent, updated_at FROM resource_progress WHERE resource_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$rid, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { $row = ['last_position_seconds' => 0, 'percent' => 0.0, 'updated_at' => null]; }
        echo json_encode(['success' => true, 'resource_id' => $rid, 'progress' => $row]);
        exit;
    }

    // Otherwise, return list of resources with progress (filtered by course if provided)
    $course = isset($_GET['course']) ? trim($_GET['course']) : null;
    
    // Determine resources table
    $resourcesTable = 'resources';
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'faculty_resources'");
        if ($stmt->fetch()) {
            $resourcesTable = 'faculty_resources';
        }
    } catch (Exception $e) {}

    $sql = "SELECT 
                r.id, 
                r.title, 
                r.type, 
                COALESCE(rp.progress_percent, 0) as progress_percent,
                rp.last_position,
                rp.updated_at as last_accessed_at,
                rp.completed
            FROM $resourcesTable r
            LEFT JOIN resource_progress rp ON r.id = rp.resource_id AND rp.user_id = :uid
            WHERE 1=1";
    
    $params = [':uid' => $userId];

    if ($course) {
        // Check if course column exists
        $colCourse = null;
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM $resourcesTable LIKE 'course'");
            if ($stmt->fetch()) $colCourse = 'course';
            else {
                $stmt = $pdo->query("SHOW COLUMNS FROM $resourcesTable LIKE 'course_name'");
                if ($stmt->fetch()) $colCourse = 'course_name';
                else {
                    $stmt = $pdo->query("SHOW COLUMNS FROM $resourcesTable LIKE 'subject'");
                    if ($stmt->fetch()) $colCourse = 'subject';
                }
            }
        } catch (Exception $e) {}

        if ($colCourse) {
            $sql .= " AND r.$colCourse = :course";
            $params[':course'] = $course;
        }
    }

    $sql .= " ORDER BY rp.updated_at DESC, r.id DESC";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Normalize data
        foreach ($data as &$item) {
            $item['progress_percent'] = floatval($item['progress_percent']);
            $item['completed'] = (bool)$item['completed']; // Assuming tinyint 1/0
            // If completed flag is not set but progress is 100, set it
            if (!$item['completed'] && $item['progress_percent'] >= 100) {
                $item['completed'] = true;
            }
        }

        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    } catch (Exception $e) {
        json_error(500, 'Database error: ' . $e->getMessage());
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) { json_error(400, 'Invalid JSON'); }
    $rid = isset($input['resource_id']) ? (int)$input['resource_id'] : 0;
    $pos = isset($input['last_position_seconds']) ? (int)$input['last_position_seconds'] : 0;
    $pct = isset($input['percent']) ? (float)$input['percent'] : 0.0;
    if ($rid < 1) { json_error(400, 'Missing or invalid resource_id'); }
    if ($pos < 0) { $pos = 0; }
    if ($pct < 0) { $pct = 0.0; }
    if ($pct > 100) { $pct = 100.0; }

    // Upsert
    $sql = 'INSERT INTO resource_progress (resource_id, user_id, last_position, progress_percent) VALUES (:rid, :uid, :pos, :pct)
            ON DUPLICATE KEY UPDATE last_position = VALUES(last_position), progress_percent = VALUES(progress_percent), updated_at = CURRENT_TIMESTAMP';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':rid' => $rid, ':uid' => $userId, ':pos' => $pos, ':pct' => $pct]);
    echo json_encode(['success' => true, 'resource_id' => $rid, 'saved' => ['last_position_seconds' => $pos, 'percent' => $pct]]);
    exit;
}

json_error(405, 'Method not allowed');
