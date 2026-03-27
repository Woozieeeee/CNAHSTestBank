<?php
/**
 * Practice Terms API (Student)
 * Endpoint: /NewFolder/student/backend/api/practice_terms.php
 * Methods:
 *  - GET    List terms by set_id (must own the set)
 *  - POST   Bulk add/update terms [{id?, term, definition, image_url?, extra?}]
 *  - DELETE Bulk delete terms by ids for a set
 */

// CORS for same-origin with credentials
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
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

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

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// Ensure a set belongs to current user
function assert_owns_set(PDO $pdo, int $userId, int $setId): void {
    $chk = $pdo->prepare('SELECT id FROM practice_sets WHERE id = :sid AND owner_id = :uid LIMIT 1');
    $chk->execute([':sid' => $setId, ':uid' => $userId]);
    if (!$chk->fetchColumn()) { json_error(403, 'Forbidden'); }
}

try {
    if ($method === 'GET') {
        $setId = isset($_GET['set_id']) ? (int)$_GET['set_id'] : 0;
        if ($setId < 1) { json_error(400, 'Missing or invalid set_id'); }
        assert_owns_set($pdo, $userId, $setId);

        $stmt = $pdo->prepare('SELECT id, set_id, term, definition, image_url, extra, created_at, updated_at FROM practice_terms WHERE set_id = :sid ORDER BY id ASC');
        $stmt->execute([':sid' => $setId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        json_ok(['items' => $items]);
    }

    if ($method === 'POST') {
        $body = read_json_body();
        $setId = (int)($body['set_id'] ?? 0);
        $terms = $body['terms'] ?? [];
        if ($setId < 1) { json_error(400, 'Missing or invalid set_id'); }
        if (!is_array($terms)) { json_error(400, 'Invalid terms payload'); }
        assert_owns_set($pdo, $userId, $setId);
        if (count($terms) > 500) { json_error(413, 'Too many items (max 500 per request)'); }

        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare('INSERT INTO practice_terms (set_id, term, definition, image_url, extra) VALUES (:sid, :term, :defn, :img, :extra)');
            $update = $pdo->prepare('UPDATE practice_terms SET term = :term, definition = :defn, image_url = :img, extra = :extra WHERE id = :id AND set_id = :sid');

            $results = ['created' => 0, 'updated' => 0, 'ids' => []];
            foreach ($terms as $t) {
                $id = isset($t['id']) ? (int)$t['id'] : 0;
                $term = trim((string)($t['term'] ?? ''));
                $defn = trim((string)($t['definition'] ?? ''));
                $img  = isset($t['image_url']) ? trim((string)$t['image_url']) : null;
                $extra = $t['extra'] ?? null;

                if ($term === '' || $defn === '') { continue; }
                if (mb_strlen($term) > 1000) { $term = mb_substr($term, 0, 1000); }
                if ($img !== null && $img !== '' && mb_strlen($img) > 1024) { $img = mb_substr($img, 0, 1024); }
                // Basic URL scheme validation
                if ($img !== null && $img !== '' && !preg_match('/^(https?:\/\/|\/)/i', $img)) { $img = null; }

                $extraJson = null;
                if ($extra !== null) {
                    if (is_string($extra)) {
                        $decoded = json_decode($extra, true);
                        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) { $extraJson = null; } else { $extraJson = json_encode($decoded, JSON_UNESCAPED_UNICODE); }
                    } else {
                        $extraJson = json_encode($extra, JSON_UNESCAPED_UNICODE);
                    }
                }

                if ($id > 0) {
                    $update->execute([':term' => $term, ':defn' => $defn, ':img' => ($img !== '' ? $img : null), ':extra' => $extraJson, ':id' => $id, ':sid' => $setId]);
                    $results['updated'] += $update->rowCount();
                    $results['ids'][] = $id;
                } else {
                    $insert->execute([':sid' => $setId, ':term' => $term, ':defn' => $defn, ':img' => ($img !== '' ? $img : null), ':extra' => $extraJson]);
                    $newId = (int)$pdo->lastInsertId();
                    $results['created'] += 1;
                    $results['ids'][] = $newId;
                }
            }
            $pdo->commit();
            json_ok($results, 201);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    if ($method === 'DELETE') {
        $data = read_json_body();
        $setId = isset($_GET['set_id']) ? (int)$_GET['set_id'] : (int)($data['set_id'] ?? 0);
        $ids = $data['ids'] ?? [];
        if ($setId < 1) { json_error(400, 'Missing or invalid set_id'); }
        if (!is_array($ids) || empty($ids)) { json_error(400, 'Missing ids'); }
        assert_owns_set($pdo, $userId, $setId);

        // Delete only rows that belong to this set
        $ids = array_values(array_filter(array_map('intval', $ids), fn($n) => $n > 0));
        if (empty($ids)) { json_error(400, 'No valid ids'); }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $sql = 'DELETE FROM practice_terms WHERE id IN (' . $ph . ') AND set_id = ?';
        $stmt = $pdo->prepare($sql);
        $i = 1; foreach ($ids as $tid) { $stmt->bindValue($i++, $tid, PDO::PARAM_INT); }
        $stmt->bindValue($i, $setId, PDO::PARAM_INT);
        $stmt->execute();
        json_ok(['deleted' => $stmt->rowCount()]);
    }

    json_error(405, 'Method not allowed');
} catch (PDOException $e) {
    error_log('[practice_terms.php] DB error: ' . $e->getMessage());
    json_error(500, 'Database error');
} catch (Throwable $e) {
    error_log('[practice_terms.php] Error: ' . $e->getMessage());
    json_error(500, 'Server error');
}
