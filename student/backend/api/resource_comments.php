<?php
/**
 * Student Resource Comments API
 * Endpoint: /NewFolder/student/backend/api/resource_comments.php
 * Methods:
 *  - GET    List comments for a resource (paginated)
 *  - POST   Create a new comment for a resource
 *  - PUT    Update own comment
 *  - DELETE Delete own comment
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

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// Session handled by auth_middleware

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

function normalize_sort($value): string {
    $v = strtolower(trim((string)$value));
    if ($v === 'oldest') return 'oldest';
    return 'newest';
}

/**
 * Sanitize rich-text HTML while allowing basic formatting and links.
 * Allowed tags: b, strong, i, em, u, p, br, ul, ol, li, a
 * Allowed attributes: href (http/https/mailto), target (_blank), rel (noopener noreferrer)
 */
function sanitize_html(string $html): string {
    $html = (string)$html;
    // Basic strip to allowed tags
    $allowed = '<b><strong><i><em><u><p><br><ul><ol><li><a>';
    $clean = strip_tags($html, $allowed);
    // Load DOM and scrub attributes
    $dom = new \DOMDocument();
    // Suppress errors on malformed HTML fragments
    libxml_use_internal_errors(true);
    $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $clean . '</body></html>';
    if ($dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
        $xpath = new \DOMXPath($dom);
        // Remove disallowed attributes from all elements
        foreach ($xpath->query('//*[@*]') as $node) {
            if (!($node instanceof \DOMElement)) { continue; }
            /** @var \DOMElement $el */
            $el = $node;
            // Whitelist by tag
            $tag = strtolower($el->nodeName);
            $attrsToKeep = [];
            if ($tag === 'a') { $attrsToKeep = ['href','target','rel']; }
            // Collect existing attributes
            $toRemove = [];
            if ($el->hasAttributes()) {
                foreach (iterator_to_array($el->attributes) as $attr) {
                    if (!in_array(strtolower($attr->nodeName), $attrsToKeep, true)) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
            }
            foreach ($toRemove as $name) { $el->removeAttribute($name); }
            // Validate href
            if ($tag === 'a' && $el->hasAttribute('href')) {
                $href = trim($el->getAttribute('href'));
                // Allow http, https, mailto, and relative paths
                if (!preg_match('/^(https?:\/\/|mailto:|\/)/i', $href)) {
                    $el->removeAttribute('href');
                }
                // Normalize rel/target when opening new tab
                $tgt = strtolower($el->getAttribute('target'));
                if ($tgt === '_blank') {
                    $el->setAttribute('rel', 'noopener noreferrer');
                } else {
                    // Ensure no dangerous target values
                    if ($tgt && $tgt !== '_self') { $el->setAttribute('target', '_self'); }
                }
            }
        }
        // Extract sanitized innerHTML from body
        $body = $dom->getElementsByTagName('body')->item(0);
        $out = '';
        if ($body) {
            foreach ($body->childNodes as $child) { $out .= $dom->saveHTML($child); }
        }
        $clean = $out;
    }
    libxml_clear_errors();
    return $clean;
}

try {
    if ($method === 'GET') {
        $rid     = isset($_GET['resource_id']) ? (int)$_GET['resource_id'] : 0;
        if ($rid < 1) { json_error(400, 'Missing or invalid resource_id'); }

        // Validate resource exists and is visible
        $stmtR = $pdo->prepare('SELECT id FROM resources WHERE id = :rid AND published = 1 AND deleted_at IS NULL LIMIT 1');
        $stmtR->execute([':rid' => $rid]);
        if (!$stmtR->fetchColumn()) { json_error(404, 'Resource not found'); }

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)($_GET['per_page'] ?? 20);
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;
        $offset  = ($page - 1) * $perPage;
        $sort    = normalize_sort($_GET['sort'] ?? 'newest');
        $orderBy = ($sort === 'oldest') ? 'c.created_at ASC, c.id ASC' : 'c.created_at DESC, c.id DESC';

        // Total
        $stmtT = $pdo->prepare('SELECT COUNT(*) FROM faculty_resource_comments c WHERE c.resource_id = :rid');
        $stmtT->execute([':rid' => $rid]);
        $total = (int)$stmtT->fetchColumn();

        // Items
        $sql = "SELECT c.id, c.resource_id, c.user_id, c.parent_id, c.body, c.created_at, c.updated_at,
                       u.username AS author_username,
                       TRIM(CONCAT_WS(' ', CONCAT_WS(', ', NULLIF(u.last_name, ''), NULLIF(u.first_name, '')), NULLIF(u.middle_name, ''))) AS author_full_name,
                       u.profile_picture AS author_profile_picture,
                       CASE WHEN c.user_id = :uid THEN 1 ELSE 0 END AS is_owner,
                       p.body AS parent_body,
                       pu.username AS parent_author_username,
                       TRIM(CONCAT_WS(' ', CONCAT_WS(', ', NULLIF(pu.last_name, ''), NULLIF(pu.first_name, '')), NULLIF(pu.middle_name, ''))) AS parent_author_full_name
                FROM faculty_resource_comments c
                JOIN users u ON u.id = c.user_id
                LEFT JOIN faculty_resource_comments p ON p.id = c.parent_id
                LEFT JOIN users pu ON pu.id = p.user_id
                WHERE c.resource_id = :rid
                ORDER BY $orderBy
                LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':rid', $rid, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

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
        $rid  = isset($body['resource_id']) ? (int)$body['resource_id'] : (int)($_POST['resource_id'] ?? 0);
        $rawHtml = isset($body['body']) ? (string)$body['body'] : (string)($_POST['body'] ?? '');
        $rawHtml = trim($rawHtml);
        $parentId = isset($body['parent_id']) ? (int)$body['parent_id'] : (int)($_POST['parent_id'] ?? 0);
        // Enforce length on plain text
        $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($rawHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($rid < 1) { json_error(400, 'Missing or invalid resource_id'); }
        if ($plain === '') { json_error(400, 'Comment body cannot be empty'); }
        if (mb_strlen($plain) > 5000) { json_error(413, 'Comment too long (max 5000 characters)'); }
        // Sanitize HTML
        $text = sanitize_html($rawHtml);

        // Validate resource exists and is visible
        $stmtR = $pdo->prepare('SELECT id FROM resources WHERE id = :rid AND published = 1 AND deleted_at IS NULL LIMIT 1');
        $stmtR->execute([':rid' => $rid]);
        if (!$stmtR->fetchColumn()) { json_error(404, 'Resource not found'); }

        // Validate parent if provided
        if ($parentId > 0) {
            $stmtP = $pdo->prepare('SELECT id FROM faculty_resource_comments WHERE id = :pid AND resource_id = :rid LIMIT 1');
            $stmtP->execute([':pid' => $parentId, ':rid' => $rid]);
            if (!$stmtP->fetchColumn()) { json_error(400, 'Invalid parent'); }
        } else { $parentId = null; }

        $stmt = $pdo->prepare('INSERT INTO faculty_resource_comments (resource_id, user_id, parent_id, body) VALUES (:rid, :uid, :pid, :body)');
        $stmt->execute([':rid' => $rid, ':uid' => $userId, ':pid' => $parentId, ':body' => $text]);
        $id = (int)$pdo->lastInsertId();

        // Return the created comment with author info
        $stmtC = $pdo->prepare("SELECT c.id, c.resource_id, c.user_id, c.parent_id, c.body, c.created_at, c.updated_at,
                                       u.username AS author_username,
                                       TRIM(CONCAT_WS(' ', CONCAT_WS(', ', NULLIF(u.last_name, ''), NULLIF(u.first_name, '')), NULLIF(u.middle_name, ''))) AS author_full_name,
                                       u.profile_picture AS author_profile_picture,
                                       CASE WHEN c.user_id = :uid THEN 1 ELSE 0 END AS is_owner,
                                       p.body AS parent_body,
                                       pu.username AS parent_author_username,
                                       TRIM(CONCAT_WS(' ', CONCAT_WS(', ', NULLIF(pu.last_name, ''), NULLIF(pu.first_name, '')), NULLIF(pu.middle_name, ''))) AS parent_author_full_name
                                FROM faculty_resource_comments c
                                JOIN users u ON u.id = c.user_id
                                LEFT JOIN faculty_resource_comments p ON p.id = c.parent_id
                                LEFT JOIN users pu ON pu.id = p.user_id
                                WHERE c.id = :id LIMIT 1");
        $stmtC->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmtC->fetch(PDO::FETCH_ASSOC) ?: null;

        json_ok(['item' => $row], 201);
    }

    if ($method === 'PUT') {
        $data = read_json_body();
        $id   = isset($data['id']) ? (int)$data['id'] : 0;
        $rawHtml = isset($data['body']) ? (string)$data['body'] : '';
        $rawHtml = trim($rawHtml);
        if ($id < 1) { json_error(400, 'Missing or invalid id'); }
        $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($rawHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($plain === '') { json_error(400, 'Comment body cannot be empty'); }
        if (mb_strlen($plain) > 5000) { json_error(413, 'Comment too long (max 5000 characters)'); }
        $text = sanitize_html($rawHtml);

        // Ensure the comment exists and belongs to current user
        $stmtOwn = $pdo->prepare('SELECT resource_id FROM faculty_resource_comments WHERE id = :id AND user_id = :uid LIMIT 1');
        $stmtOwn->execute([':id' => $id, ':uid' => $userId]);
        $rid = (int)$stmtOwn->fetchColumn();
        if ($rid < 1) { json_error(403, 'Forbidden: cannot edit this comment'); }

        $stmtU = $pdo->prepare('UPDATE faculty_resource_comments SET body = :body WHERE id = :id AND user_id = :uid');
        $stmtU->execute([':body' => $text, ':id' => $id, ':uid' => $userId]);

        // Return updated row
        $stmtC = $pdo->prepare("SELECT c.id, c.resource_id, c.user_id, c.body, c.created_at, c.updated_at,
                                       u.username AS author_username, TRIM(CONCAT_WS(' ', CONCAT_WS(', ', NULLIF(u.last_name, ''), NULLIF(u.first_name, '')), NULLIF(u.middle_name, ''))) AS author_full_name, u.profile_picture AS author_profile_picture,
                                       CASE WHEN c.user_id = :uid THEN 1 ELSE 0 END AS is_owner
                                FROM faculty_resource_comments c
                                JOIN users u ON u.id = c.user_id
                                WHERE c.id = :id LIMIT 1");
        $stmtC->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmtC->fetch(PDO::FETCH_ASSOC) ?: null;

        json_ok(['item' => $row]);
    }

    if ($method === 'DELETE') {
        $data = read_json_body();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($data['id'] ?? 0);
        if ($id < 1) { json_error(400, 'Missing or invalid id'); }

        // Ensure the comment exists and belongs to current user
        $stmtOwn = $pdo->prepare('SELECT id FROM faculty_resource_comments WHERE id = :id AND user_id = :uid LIMIT 1');
        $stmtOwn->execute([':id' => $id, ':uid' => $userId]);
        if (!$stmtOwn->fetchColumn()) { json_error(403, 'Forbidden: cannot delete this comment'); }

        // Delete parent and descendants in a transaction (portable across MySQL/MariaDB; doesn't rely on FK cascade)
        $pdo->beginTransaction();
        try {
            // 1) Collect all descendant comment IDs (BFS)
            $toVisit = [$id];
            $allChildren = [];
            while (!empty($toVisit)) {
                $placeholders = implode(',', array_fill(0, count($toVisit), '?'));
                $sql = 'SELECT id FROM faculty_resource_comments WHERE parent_id IN (' . $placeholders . ')';
                $stmt = $pdo->prepare($sql);
                foreach ($toVisit as $i => $val) { $stmt->bindValue($i + 1, (int)$val, PDO::PARAM_INT); }
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
                if (!$rows) break;
                $rows = array_map('intval', $rows);
                $allChildren = array_merge($allChildren, $rows);
                $toVisit = $rows;
            }

            // 2) Delete reactions for all descendants (and root) to avoid FK errors even if FK is missing
            $idsForReactions = $allChildren;
            $idsForReactions[] = $id;
            $idsForReactions = array_values(array_unique(array_map('intval', $idsForReactions)));
            if (!empty($idsForReactions)) {
                try {
                    $ph = implode(',', array_fill(0, count($idsForReactions), '?'));
                    $stmtDelReacts = $pdo->prepare('DELETE FROM resource_comment_reactions WHERE comment_id IN (' . $ph . ')');
                    foreach ($idsForReactions as $i => $val) { $stmtDelReacts->bindValue($i + 1, (int)$val, PDO::PARAM_INT); }
                    $stmtDelReacts->execute();
                } catch (Throwable $rxErr) {
                    // Reactions table might not exist on older setups; log and continue
                    error_log('[resource_comments.php] Reactions cascade skipped: ' . $rxErr->getMessage());
                }
            }

            // 3) Delete descendants first (any owner)
            if (!empty($allChildren)) {
                $ph = implode(',', array_fill(0, count($allChildren), '?'));
                $stmtDelChildren = $pdo->prepare('DELETE FROM faculty_resource_comments WHERE id IN (' . $ph . ')');
                foreach ($allChildren as $i => $val) { $stmtDelChildren->bindValue($i + 1, (int)$val, PDO::PARAM_INT); }
                $stmtDelChildren->execute();
            }

            // 4) Delete the parent (ownership enforced)
            $stmtDelParent = $pdo->prepare('DELETE FROM faculty_resource_comments WHERE id = :id AND user_id = :uid');
            $stmtDelParent->execute([':id' => $id, ':uid' => $userId]);
            $deletedParent = $stmtDelParent->rowCount();

            $pdo->commit();
            json_ok(['id' => $id, 'deleted' => ($deletedParent > 0), 'deleted_children' => count($allChildren)]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    json_error(405, 'Method not allowed');
} catch (PDOException $e) {
    error_log('[resource_comments.php] DB error: ' . $e->getMessage());
    json_error(500, 'Database error');
} catch (Throwable $e) {
    error_log('[resource_comments.php] Error: ' . $e->getMessage());
    json_error(500, 'Server error');
}
