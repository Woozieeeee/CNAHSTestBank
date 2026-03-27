<?php
/**
 * Faculty Resource Comment Reactions API
 * Endpoint: /NewFolder/faculty/backend/api/resources/reactions.php
 * Methods:
 *  - GET     Get reaction counts and current user's reaction for comments
 *            Params:
 *              - comment_ids=1,2,3 (preferred)
 *              - OR resource_id=7 (limits to comments under a resource)
 *  - POST    Set/Update current user's reaction for a comment
 *            Body JSON: { comment_id: <id>, reaction: "like"|"dislike" }
 *  - PUT     Same as POST (idempotent upsert)
 *  - DELETE  Clear current user's reaction for a comment
 *            Body JSON or query: { comment_id: <id> }
 * Auth: Requires logged-in faculty.
 */

// Start session with proper name for faculty
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

header('Content-Type: application/json');

$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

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

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function parse_id_list(?string $csv): array {
    if (!$csv) return [];
    $parts = array_filter(array_map('trim', explode(',', $csv)), fn($v) => $v !== '');
    $ids = [];
    foreach ($parts as $p) { $n = (int)$p; if ($n > 0) $ids[] = $n; }
    return array_values(array_unique($ids));
}

try {
    if ($method === 'GET') {
        $commentIds = [];
        if (isset($_GET['comment_ids'])) {
            $commentIds = parse_id_list((string)$_GET['comment_ids']);
            if (!$commentIds) { json_ok(['items' => new stdClass()]); }
        } elseif (isset($_GET['resource_id'])) {
            $rid = (int)$_GET['resource_id'];
            if ($rid < 1) { json_error(400, 'Missing or invalid resource_id'); }
            // Collect all comment ids for this resource (bounded by reasonable limit)
            $stmt = $pdo->prepare('SELECT id FROM faculty_resource_comments WHERE resource_id = :rid ORDER BY created_at DESC, id DESC LIMIT 500');
            $stmt->execute([':rid' => $rid]);
            $commentIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN, 0) ?: []);
            if (!$commentIds) { json_ok(['items' => new stdClass()]); }
        } else {
            json_error(400, 'Provide comment_ids or resource_id');
        }

        // Build placeholders
        $ph = implode(',', array_fill(0, count($commentIds), '?'));
        // Totals per comment
        $stmt1 = $pdo->prepare("SELECT comment_id,
                                        SUM(CASE WHEN reaction = 'like' THEN 1 ELSE 0 END) AS likes,
                                        SUM(CASE WHEN reaction = 'dislike' THEN 1 ELSE 0 END) AS dislikes
                                 FROM resource_comment_reactions
                                 WHERE comment_id IN ($ph)
                                 GROUP BY comment_id");
        $stmt1->execute($commentIds);
        $totals = [];
        foreach ($stmt1->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $cid = (int)$r['comment_id'];
            $totals[$cid] = [
                'likes' => (int)($r['likes'] ?? 0),
                'dislikes' => (int)($r['dislikes'] ?? 0),
            ];
        }
        // Current user's reaction per comment
        $stmt2 = $pdo->prepare("SELECT comment_id, reaction FROM resource_comment_reactions WHERE user_id = ? AND comment_id IN ($ph)");
        $stmt2->execute(array_merge([$userId], $commentIds));
        $mine = [];
        foreach ($stmt2->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $mine[(int)$r['comment_id']] = $r['reaction'];
        }
        // Compose
        $items = [];
        foreach ($commentIds as $cid) {
            $t = $totals[$cid] ?? ['likes' => 0, 'dislikes' => 0];
            $items[(string)$cid] = [
                'comment_id' => $cid,
                'likes' => (int)$t['likes'],
                'dislikes' => (int)$t['dislikes'],
                'my_reaction' => $mine[$cid] ?? null,
            ];
        }
        json_ok(['items' => (object)$items]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        $data = read_json_body();
        $cid = (int)($data['comment_id'] ?? 0);
        $reaction = isset($data['reaction']) ? strtolower(trim((string)$data['reaction'])) : '';
        if ($cid < 1) { json_error(400, 'Missing or invalid comment_id'); }
        if (!in_array($reaction, ['like', 'dislike'], true)) { json_error(400, 'Invalid reaction'); }
        // Ensure comment exists
        $stmtC = $pdo->prepare('SELECT id FROM faculty_resource_comments WHERE id = :id LIMIT 1');
        $stmtC->execute([':id' => $cid]);
        if (!$stmtC->fetchColumn()) { json_error(404, 'Comment not found'); }

        // Upsert reaction
        $sql = "INSERT INTO resource_comment_reactions (comment_id, user_id, reaction)
                VALUES (:cid, :uid, :reaction)
                ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':cid' => $cid, ':uid' => $userId, ':reaction' => $reaction]);

        // Return updated totals + mine
        $stmtT = $pdo->prepare("SELECT
                                  SUM(CASE WHEN reaction='like' THEN 1 ELSE 0 END) AS likes,
                                  SUM(CASE WHEN reaction='dislike' THEN 1 ELSE 0 END) AS dislikes
                                FROM resource_comment_reactions WHERE comment_id = :cid");
        $stmtT->execute([':cid' => $cid]);
        $t = $stmtT->fetch(PDO::FETCH_ASSOC) ?: ['likes' => 0, 'dislikes' => 0];
        json_ok(['item' => [
            'comment_id' => $cid,
            'likes' => (int)($t['likes'] ?? 0),
            'dislikes' => (int)($t['dislikes'] ?? 0),
            'my_reaction' => $reaction,
        ]], 200);
    }

    if ($method === 'DELETE') {
        $data = read_json_body();
        $cid = isset($_GET['comment_id']) ? (int)$_GET['comment_id'] : (int)($data['comment_id'] ?? 0);
        if ($cid < 1) { json_error(400, 'Missing or invalid comment_id'); }
        // Ensure comment exists
        $stmtC = $pdo->prepare('SELECT id FROM faculty_resource_comments WHERE id = :id LIMIT 1');
        $stmtC->execute([':id' => $cid]);
        if (!$stmtC->fetchColumn()) { json_error(404, 'Comment not found'); }

        $stmt = $pdo->prepare('DELETE FROM resource_comment_reactions WHERE comment_id = :cid AND user_id = :uid');
        $stmt->execute([':cid' => $cid, ':uid' => $userId]);

        $stmtT = $pdo->prepare("SELECT
                                  SUM(CASE WHEN reaction='like' THEN 1 ELSE 0 END) AS likes,
                                  SUM(CASE WHEN reaction='dislike' THEN 1 ELSE 0 END) AS dislikes
                                FROM resource_comment_reactions WHERE comment_id = :cid");
        $stmtT->execute([':cid' => $cid]);
        $t = $stmtT->fetch(PDO::FETCH_ASSOC) ?: ['likes' => 0, 'dislikes' => 0];
        json_ok(['item' => [
            'comment_id' => $cid,
            'likes' => (int)($t['likes'] ?? 0),
            'dislikes' => (int)($t['dislikes'] ?? 0),
            'my_reaction' => null,
        ]]);
    }

    json_error(405, 'Method not allowed');
} catch (PDOException $e) {
    error_log('[reactions.php] DB error: ' . $e->getMessage());
    json_error(500, 'Database error');
} catch (Throwable $e) {
    error_log('[reactions.php] Error: ' . $e->getMessage());
    json_error(500, 'Server error');
}
