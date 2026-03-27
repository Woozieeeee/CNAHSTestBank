<?php
/**
 * Student Resource Saves API
 * Endpoint: /NewFolder/student/backend/api/resource_saves.php
 * Methods:
 *  - GET    List saved resources for the logged-in student (ordered by position)
 *  - POST   Save a resource for the logged-in student
 *  - DELETE Unsave a resource for the logged-in student
 *  - PUT    Reorder saved resources (move single item or set explicit order)
 * Auth: Requires logged-in student.
 */

// CORS: allow same-origin with credentials when Origin matches
$reqOrigin = isset($_SERVER['HTTP_ORIGIN']) ? (string)$_SERVER['HTTP_ORIGIN'] : '';
$host      = isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '';
if ($reqOrigin !== '' && $host !== '') {
    $oHost = parse_url($reqOrigin, PHP_URL_HOST);
    if ($oHost && strcasecmp($oHost, $host) === 0) {
        header('Access-Control-Allow-Origin: ' . $reqOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
}
header('Access-Control-Allow-Methods: GET, POST, DELETE, PUT, OPTIONS');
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
function json_ok(array $data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(array_merge(['success' => true], $data));
    exit;
}

// RBAC: students only
if (!isset($_SESSION['user_id']) || (strtolower((string)($_SESSION['role'] ?? '')) !== 'student')) {
    json_error(401, 'Unauthorized');
}

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) { json_error(500, 'Database connection failed'); }

$userId = (int)$_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// Helpers
function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function normalize_int_array($arr): array {
    if (!is_array($arr)) return [];
    $out = [];
    foreach ($arr as $v) {
        $n = (int)$v;
        if ($n > 0) $out[] = $n;
    }
    // de-duplicate while preserving order
    $uniq = [];
    foreach ($out as $v) { if (!in_array($v, $uniq, true)) $uniq[] = $v; }
    return $uniq;
}

try {
    if ($method === 'GET') {
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)($_GET['per_page'] ?? 50);
        if ($perPage < 1) $perPage = 50;
        if ($perPage > 100) $perPage = 100;
        $offset  = ($page - 1) * $perPage;

        $hasResources = false;
        $hasFacultyResources = false;
        try { $hasResources = (bool)$pdo->query("SHOW TABLES LIKE 'resources'")->fetchColumn(); } catch (Throwable $_) { $hasResources = false; }
        try { $hasFacultyResources = (bool)$pdo->query("SHOW TABLES LIKE 'faculty_resources'")->fetchColumn(); } catch (Throwable $_) { $hasFacultyResources = false; }

        if ($hasResources) {
            $stmtT = $pdo->prepare('SELECT COUNT(*) FROM resource_saves rs JOIN resources r ON r.id = rs.resource_id WHERE rs.user_id = :uid AND r.published = 1 AND r.deleted_at IS NULL');
            $stmtT->execute([':uid' => $userId]);
            $total = (int)$stmtT->fetchColumn();
            $sql = "SELECT r.id, r.category_id, r.title, r.description, r.type, r.mime_type, r.size_bytes,
                           r.duration_seconds, r.thumbnail_path, r.created_at,
                           1 AS saved, rs.position AS save_position, rs.created_at AS saved_at
                    FROM resource_saves rs
                    JOIN resources r ON r.id = rs.resource_id
                    WHERE rs.user_id = :uid AND r.published = 1 AND r.deleted_at IS NULL
                    ORDER BY COALESCE(rs.position, 2147483647) ASC, rs.created_at ASC
                    LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } elseif ($hasFacultyResources) {
            $stmtT = $pdo->prepare('SELECT COUNT(*) FROM resource_saves rs JOIN faculty_resources r ON r.id = rs.resource_id WHERE rs.user_id = :uid AND r.is_active = 1');
            $stmtT->execute([':uid' => $userId]);
            $total = (int)$stmtT->fetchColumn();
            $sql = "SELECT r.id, r.category_id, r.title, r.description, r.type, r.mime_type, r.file_size AS size_bytes,
                           r.duration AS duration_seconds, NULL AS thumbnail_path, r.created_at,
                           1 AS saved, rs.position AS save_position, rs.created_at AS saved_at,
                           s.name AS section_name, s.code AS section_code,
                           u.username AS owner_name, CONCAT(u.first_name, ' ', u.last_name) AS faculty_name
                    FROM resource_saves rs
                    JOIN faculty_resources r ON r.id = rs.resource_id
                    LEFT JOIN sections s ON r.section_id = s.id
                    LEFT JOIN users u ON u.id = r.faculty_id
                    WHERE rs.user_id = :uid AND r.is_active = 1
                    ORDER BY COALESCE(rs.position, 2147483647) ASC, rs.created_at ASC
                    LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            json_ok(['page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 0, 'items' => []]);
            return;
        }

        json_ok([
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int)ceil($total / ($perPage ?: 1)),
            'items' => $items,
        ]);
    }

    if ($method === 'POST') {
        $body = read_json_body();
        $rid = isset($body['resource_id']) ? (int)$body['resource_id'] : (int)($_POST['resource_id'] ?? 0);
        if ($rid < 1) { json_error(400, 'Missing or invalid resource_id'); }

        // Validate resource exists and is visible
        $stmtR = $pdo->prepare('SELECT id FROM resources WHERE id = :rid AND published = 1 AND deleted_at IS NULL LIMIT 1');
        $stmtR->execute([':rid' => $rid]);
        if (!$stmtR->fetchColumn()) { json_error(404, 'Resource not found'); }

        // Determine next position
        $stmtMax = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM resource_saves WHERE user_id = :uid');
        $stmtMax->execute([':uid' => $userId]);
        $nextPos = ((int)$stmtMax->fetchColumn()) + 1;

        // Insert or keep existing (do not override existing position)
        $sql = 'INSERT INTO resource_saves (user_id, resource_id, position) VALUES (:uid, :rid, :pos)
                ON DUPLICATE KEY UPDATE position = COALESCE(resource_saves.position, VALUES(position))';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $userId, ':rid' => $rid, ':pos' => $nextPos]);

        // Get position after insert
        $stmtP = $pdo->prepare('SELECT position, created_at FROM resource_saves WHERE user_id = :uid AND resource_id = :rid LIMIT 1');
        $stmtP->execute([':uid' => $userId, ':rid' => $rid]);
        $row = $stmtP->fetch(PDO::FETCH_ASSOC);

        json_ok(['resource_id' => $rid, 'saved' => true, 'position' => (int)($row['position'] ?? 0), 'saved_at' => $row['created_at'] ?? null], 201);
    }

    if ($method === 'DELETE') {
        // Resource ID via query or JSON
        $body = read_json_body();
        $rid = isset($_GET['resource_id']) ? (int)$_GET['resource_id'] : (int)($body['resource_id'] ?? 0);
        if ($rid < 1) { json_error(400, 'Missing or invalid resource_id'); }

        $pdo->beginTransaction();
        try {
            $stmtDel = $pdo->prepare('DELETE FROM resource_saves WHERE user_id = :uid AND resource_id = :rid');
            $stmtDel->execute([':uid' => $userId, ':rid' => $rid]);

            // Re-number remaining positions to keep them contiguous
            $stmtList = $pdo->prepare('SELECT resource_id FROM resource_saves WHERE user_id = :uid ORDER BY COALESCE(position, 2147483647) ASC, created_at ASC');
            $stmtList->execute([':uid' => $userId]);
            $ids = $stmtList->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
            $pos = 1;
            $stmtUpd = $pdo->prepare('UPDATE resource_saves SET position = :pos WHERE user_id = :uid AND resource_id = :rid');
            foreach ($ids as $id) {
                $stmtUpd->execute([':pos' => $pos++, ':uid' => $userId, ':rid' => (int)$id]);
            }
            $pdo->commit();
        } catch (Throwable $tx) {
            $pdo->rollBack();
            throw $tx;
        }

        json_ok(['resource_id' => $rid, 'unsaved' => true]);
    }

    if ($method === 'PUT') {
        $body = read_json_body();

        // Mode A: explicit order array
        $order = normalize_int_array($body['order'] ?? []);
        // Mode B: move single item to position
        $rid = isset($body['resource_id']) ? (int)$body['resource_id'] : 0;
        $newPos = isset($body['position']) ? (int)$body['position'] : 0;

        $pdo->beginTransaction();
        try {
            // Fetch current list
            $stmtCur = $pdo->prepare('SELECT resource_id FROM resource_saves WHERE user_id = :uid ORDER BY COALESCE(position, 2147483647) ASC, created_at ASC');
            $stmtCur->execute([':uid' => $userId]);
            $current = $stmtCur->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];

            if (!empty($order)) {
                // Keep only IDs that are currently saved by this user
                $filtered = array_values(array_intersect($order, $current));
                // Append the rest that were not specified, keeping their current relative order
                $remaining = array_values(array_diff($current, $filtered));
                $final = array_merge($filtered, $remaining);

                $stmtUpd = $pdo->prepare('UPDATE resource_saves SET position = :pos WHERE user_id = :uid AND resource_id = :rid');
                $p = 1;
                foreach ($final as $id) {
                    $stmtUpd->execute([':pos' => $p++, ':uid' => $userId, ':rid' => (int)$id]);
                }
                $pdo->commit();
                json_ok(['order' => $final]);
            }

            if ($rid > 0 && $newPos > 0) {
                // Move single item
                if (!in_array($rid, $current, true)) { throw new RuntimeException('Resource is not in saved list'); }
                // Remove and re-insert at new position (1-indexed)
                $without = array_values(array_filter($current, fn($x) => (int)$x !== $rid));
                $newPos = max(1, min($newPos, count($without) + 1));
                array_splice($without, $newPos - 1, 0, [$rid]);

                $stmtUpd = $pdo->prepare('UPDATE resource_saves SET position = :pos WHERE user_id = :uid AND resource_id = :rid');
                $p = 1;
                foreach ($without as $id) {
                    $stmtUpd->execute([':pos' => $p++, ':uid' => $userId, ':rid' => (int)$id]);
                }
                $pdo->commit();
                json_ok(['order' => $without, 'moved' => ['resource_id' => $rid, 'position' => $newPos]]);
            }

            // Nothing to do
            $pdo->rollBack();
            json_error(400, 'Invalid PUT payload: provide { order: [...]} or { resource_id, position }');
        } catch (Throwable $tx) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $tx;
        }
    }

    json_error(405, 'Method not allowed');
} catch (PDOException $e) {
    // Log minimal info and return safe error
    error_log('[resource_saves.php] DB error: ' . $e->getMessage());
    json_error(500, 'Database error');
} catch (Throwable $e) {
    error_log('[resource_saves.php] Error: ' . $e->getMessage());
    json_error(500, 'Server error');
}
