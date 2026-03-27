<?php
/**
 * Student Resources List API
 * Endpoint: /NewFolder/student/backend/api/resources.php
 * Method: GET
 * Auth: Requires logged-in student.
 * Features: search, filter (type/category), sort, paginate
 */

// JSON and CORS headers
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
// Release session lock immediately as we only read from it
session_write_close();

function json_error(int $code, string $message, array $extra = []): void {
    http_response_code($code);
    echo json_encode(array_merge(['success' => false, 'message' => $message], $extra));
    exit;
}

/**
 * Minimal API error logger for Student Resources endpoints.
 * Writes to /NewFolder/logs/student_resources_api.log if directory exists.
 */
function log_api_error(string $section, string $message, array $context = []): void {
    try {
        $dir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/logs';
        if (!is_dir($dir)) return;
        $entry = sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            $section,
            $message,
            $context ? json_encode($context) : ''
        );
        @file_put_contents($dir . '/student_resources_api.log', $entry, FILE_APPEND);
    } catch (Throwable $_) { /* ignore logging failures */ }
}

// RBAC: students only
if (!isset($_SESSION['user_id']) || (strtolower((string)($_SESSION['role'] ?? '')) !== 'student')) {
    json_error(401, 'Unauthorized');
}

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) {
    json_error(500, 'Database connection failed');
}

$studentId = (int)($_SESSION['user_id'] ?? 0);

// Utility: ensure per-user resource category override table exists
function ensure_resource_user_categories_table(PDO $pdo): void {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS resource_user_categories (
            user_id INT NOT NULL,
            resource_id INT NOT NULL,
            category_name VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, resource_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Throwable $_) { /* ignore */ }
}

// Lightweight map endpoint colocated for convenience
$mapParam = isset($_GET['map']) ? strtolower(trim((string)$_GET['map'])) : '';
$method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($mapParam === 'resource_categories') {
    try {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) { json_error(401, 'Unauthorized'); }
        ensure_resource_user_categories_table($pdo);

        if ($method === 'GET') {
            $stmt = $pdo->prepare('SELECT resource_id, category_name FROM resource_user_categories WHERE user_id = :uid');
            $stmt->execute([':uid' => $uid]);
            $map = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $rid = (int)($row['resource_id'] ?? 0);
                $cat = (string)($row['category_name'] ?? '');
                if ($rid > 0 && $cat !== '') $map[(string)$rid] = $cat;
            }
            echo json_encode(['success' => true, 'map' => $map]);
            exit;
        }

        if ($method === 'POST') {
            $body = json_decode(file_get_contents('php://input'), true) ?: [];
            $rid = (int)($body['resource_id'] ?? 0);
            $cat = trim((string)($body['category'] ?? ''));
            if ($rid <= 0 || $cat === '') { json_error(422, 'resource_id and category are required'); }
            $sql = 'INSERT INTO resource_user_categories (user_id, resource_id, category_name) VALUES (:uid, :rid, :cat)
                    ON DUPLICATE KEY UPDATE category_name = VALUES(category_name)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $uid, ':rid' => $rid, ':cat' => $cat]);
            echo json_encode(['success' => true]);
            exit;
        }

        json_error(405, 'Method Not Allowed');
    } catch (Throwable $e) {
        json_error(500, 'Map endpoint failed', ['error' => $e->getMessage()]);
    }
}

// Read query params
$q           = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$type        = isset($_GET['type']) ? strtolower(trim((string)$_GET['type'])) : '';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$section_id  = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
$sort        = isset($_GET['sort']) ? strtolower(trim((string)$_GET['sort'])) : 'newest';
$scope       = isset($_GET['scope']) ? strtolower(trim((string)$_GET['scope'])) : 'all'; // all|teachers|general
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = (int)($_GET['per_page'] ?? 10);
if ($perPage < 1) { $perPage = 10; }
if ($perPage > 50) { $perPage = 50; }
$offset      = ($page - 1) * $perPage;

// Stats mode: aggregated counts
$__statsParam = (int)($_GET['stats'] ?? 0);
$__modeParam  = isset($_GET['mode']) ? strtolower(trim((string)$_GET['mode'])) : '';
$__isStats = ($__statsParam === 1) || ($__modeParam === 'stats');
if ($__isStats) {
    try {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) { json_error(401, 'Unauthorized'); }

        // Breakdown by resource type for this student's accesses
        $sqlType = "SELECT r.type, COUNT(*) AS cnt
                    FROM resource_access_logs l
                    JOIN faculty_resources r ON r.id = l.resource_id
                    WHERE l.user_id = :uid
                    GROUP BY r.type";
        $stmtType = $pdo->prepare($sqlType);
        $stmtType->bindValue(':uid', $uid, PDO::PARAM_INT);
        $stmtType->execute();
        $byType = ['pdf' => 0, 'video' => 0];
        foreach ($stmtType->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $t = strtolower((string)($row['type'] ?? ''));
            if (!isset($byType[$t])) $byType[$t] = 0;
            $byType[$t] = (int)($row['cnt'] ?? 0);
        }

        // Breakdown by category removed

        // Breakdown by action (view/download/stream)
        $sqlAction = "SELECT l.action, COUNT(*) AS cnt
                      FROM resource_access_logs l
                      WHERE l.user_id = :uid
                      GROUP BY l.action";
        $stmtAction = $pdo->prepare($sqlAction);
        $stmtAction->bindValue(':uid', $uid, PDO::PARAM_INT);
        $stmtAction->execute();
        $byAction = ['view' => 0, 'download' => 0, 'stream' => 0];
        foreach ($stmtAction->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $a = strtolower((string)($row['action'] ?? ''));
            if (!isset($byAction[$a])) $byAction[$a] = 0;
            $byAction[$a] = (int)($row['cnt'] ?? 0);
        }

        echo json_encode([
            'success' => true,
            'stats' => [
                'by_type' => $byType,
                // by_category removed
                'by_action' => $byAction,
            ],
        ]);
        exit;
    } catch (Throwable $e) {
        log_api_error('stats', $e->getMessage(), [
            'uid' => (int)($_SESSION['user_id'] ?? 0)
        ]);
        json_error(500, 'Failed to load stats', ['error' => $e->getMessage()]);
    }
}

$recentActivity = (int)($_GET['recent_activity'] ?? 0);
// Dashboard summary mode: quick counts + latest items
if ((isset($_GET['summary']) && (int)$_GET['summary'] === 1) || (isset($_GET['mode']) && $_GET['mode'] === 'summary')) {
    try {
        // Totals by type
        $totalsSql = "SELECT LOWER(type) AS type, COUNT(*) AS cnt FROM faculty_resources WHERE is_active = 1 GROUP BY LOWER(type)";
        $totStmt = $pdo->query($totalsSql);
        $byType = ['pdf' => 0, 'video' => 0];
        foreach (($totStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) as $r) {
            $t = strtolower((string)($r['type'] ?? ''));
            if (!isset($byType[$t])) { $byType[$t] = 0; }
            $byType[$t] = (int)($r['cnt'] ?? 0);
        }

        // Latest 5 resources (id, title, type, created_at)
        $latestSql = "SELECT id, title, LOWER(type) AS type, created_at FROM faculty_resources WHERE is_active = 1 ORDER BY created_at DESC LIMIT 5";
        $latestStmt = $pdo->query($latestSql);
        $latest = array_map(function($r){
            return [
                'id' => (int)($r['id'] ?? 0),
                'title' => (string)($r['title'] ?? ''),
                'type' => (string)($r['type'] ?? ''),
                'created_at' => (string)($r['created_at'] ?? ''),
            ];
        }, ($latestStmt->fetchAll(PDO::FETCH_ASSOC) ?: []));

        $scopeCounts = [
            'all' => array_sum($byType),
            'teachers' => 0,
            'saved' => 0,
        ];

        try {
            // Count resources from faculty who teach this student
            $teacherSql = "SELECT COUNT(*) FROM faculty_resources r 
                          WHERE r.is_active = 1 
                          AND r.faculty_id IN (
                              SELECT DISTINCT sc.faculty_id 
                              FROM student_courses sc 
                              WHERE sc.student_id = :uid_teacher_count 
                              AND sc.status = 'active' 
                              AND sc.faculty_id IS NOT NULL
                          )";
            $teacherStmt = $pdo->prepare($teacherSql);
            $teacherStmt->execute([':uid_teacher_count' => $uid]);
            $scopeCounts['teachers'] = (int)($teacherStmt->fetchColumn() ?: 0);
        } catch (Throwable $_) {
            $scopeCounts['teachers'] = $scopeCounts['teachers'] ?? 0;
        }

        if ($studentId > 0) {
            try {
                $savedStmt = $pdo->prepare('SELECT COUNT(*) FROM resource_saves WHERE user_id = :uid');
                $savedStmt->execute([':uid' => $studentId]);
                $scopeCounts['saved'] = (int)($savedStmt->fetchColumn() ?: 0);
            } catch (Throwable $_) {
                $scopeCounts['saved'] = $scopeCounts['saved'] ?? 0;
            }
        }

        echo json_encode([
            'success' => true,
            'summary' => [
                'totals_by_type' => $byType,
                'totals_by_scope' => $scopeCounts,
                'latest' => $latest,
            ],
        ]);
        exit;
    } catch (Throwable $e) {
        log_api_error('summary', $e->getMessage());
        json_error(500, 'Failed to load resources summary', ['error' => $e->getMessage()]);
    }
}
if ($recentActivity === 1) {
    try {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) { json_error(401, 'Unauthorized'); }

        $action = isset($_GET['action']) ? strtolower(trim((string)$_GET['action'])) : '';
        $allowedActions = ['view','download','stream'];

        $w = ['l.user_id = :uid'];
        $p = [':uid' => $uid];
        if ($action !== '' && in_array($action, $allowedActions, true)) {
            $w[] = 'l.action = :action';
            $p[':action'] = $action;
        }
        // category_id check removed
        $whereSql = $w ? ('WHERE ' . implode(' AND ', $w)) : '';

        // Total count
        $sqlCount = "SELECT COUNT(*)
                     FROM resource_access_logs l
                     JOIN faculty_resources r ON r.id = l.resource_id
                     $whereSql";
        $stmtCount = $pdo->prepare($sqlCount);
        foreach ($p as $k => $v) { $stmtCount->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        $stmtCount->execute();
        $total = (int)$stmtCount->fetchColumn();

        // Data rows
        $sql = "SELECT l.id AS log_id, l.action, l.created_at,
                       r.id AS resource_id, r.title, r.type, NULL AS thumbnail_path, r.file_size AS size_bytes,
                       COALESCE(dlc.cnt, 0) AS download_count_total
                FROM resource_access_logs l
                JOIN faculty_resources r ON r.id = l.resource_id
                LEFT JOIN (
                  SELECT resource_id, COUNT(*) AS cnt
                  FROM resource_access_logs
                  WHERE action = 'download'
                  GROUP BY resource_id
                ) dlc ON dlc.resource_id = r.id
                $whereSql
                ORDER BY l.created_at DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($p as $k => $v) { $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        echo json_encode([
            'success' => true,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int)ceil($total / ($perPage ?: 1)),
            'items' => array_map(function($r) {
                return [
                    'id' => (int)($r['log_id'] ?? 0),
                    'resource_id' => (int)($r['resource_id'] ?? 0),
                    'title' => (string)($r['title'] ?? ''),
                    'type' => (string)($r['type'] ?? ''),
                    'action' => (string)($r['action'] ?? ''),
                    'created_at' => (string)($r['created_at'] ?? ''),
                    'thumbnail_path' => (string)($r['thumbnail_path'] ?? ''),
                    'size_bytes' => isset($r['size_bytes']) ? (int)$r['size_bytes'] : null,
                    'download_count_total' => isset($r['download_count_total']) ? (int)$r['download_count_total'] : 0,
                ];
            }, $rows),
        ]);
        exit;
    } catch (Throwable $e) {
        log_api_error('recent_activity', $e->getMessage(), [
            'uid' => (int)($_SESSION['user_id'] ?? 0),
            'page' => $page ?? null,
            'perPage' => $perPage ?? null
        ]);
        json_error(500, 'Failed to load recent activity', ['error' => $e->getMessage()]);
    }
}

$allowedTypes = ['pdf','video'];
$sortMap = [
    'newest'   => 'r.created_at DESC',
    'oldest'   => 'r.created_at ASC',
    'title'    => 'r.title ASC',
    'size'     => 'r.file_size DESC',
    'duration' => 'r.duration DESC'
];
$orderBy = $sortMap[$sort] ?? $sortMap['newest'];

// CRITICAL: Only show resources from student's enrolled sections
$where = ['r.is_active = 1'];
$where[] = '(
    EXISTS (SELECT 1 FROM section_students ss WHERE ss.student_id = :student_id_section AND ss.section_id = r.section_id)
)';
$params = [
    ':student_id_section' => $studentId
];

if ($q !== '') {
    // Use distinct placeholders for MySQL when emulation is off (duplicate named params cause HY093)
    $where[] = '(r.title LIKE :q_title OR r.description LIKE :q_desc)';
    $params[':q_title'] = "%$q%";
    $params[':q_desc']  = "%$q%";
}
if ($type !== '' && in_array($type, $allowedTypes, true)) {
    $where[] = 'r.type = :type';
    $params[':type'] = $type;
}
if ($category_id > 0) {
    $where[] = 'r.category_id = :category_id';
    $params[':category_id'] = $category_id;
}
if ($section_id > 0) {
    $where[] = 'r.section_id = :section_id';
    $params[':section_id'] = $section_id;
}

// Scope filtering
// general: same as default published resources
// teachers: resources uploaded by faculty who teach this student (via student_courses)
$uid = (int)($_SESSION['user_id'] ?? 0);
if ($scope === 'teachers') {
    $where[] = "r.faculty_id IN (
                    SELECT DISTINCT sf.faculty_id
                    FROM section_faculty sf
                    INNER JOIN section_students ss ON ss.section_id = sf.section_id
                    WHERE ss.student_id = :student_id_for_teachers
                )";
    $params[':student_id_for_teachers'] = $uid;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Total count
$sqlCount = "SELECT COUNT(*) FROM faculty_resources r $whereSql";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

// Data query (include saved flag/position for current user and section info)
$sql = "SELECT r.id, r.category_id, r.title, r.description, r.type, r.mime_type, r.file_size AS size_bytes,
               r.duration AS duration_seconds, NULL AS thumbnail_path, r.created_at, r.faculty_id AS uploaded_by,
               r.allow_download,
               r.section_id,
               s.name AS section_name,
               s.code AS section_code,
               c.course_name AS subject,
               u.username AS owner_name,
               CONCAT(u.first_name, ' ', u.last_name) AS faculty_name,
               CASE WHEN rs.id IS NULL THEN 0 ELSE 1 END AS saved,
               rs.position AS save_position,
               COALESCE(rp.progress_percent, 0) AS progress,
               rp.updated_at AS last_watched
        FROM faculty_resources r
        LEFT JOIN sections s ON r.section_id = s.id
        LEFT JOIN courses c ON s.course_id = c.id
        LEFT JOIN users u ON u.id = r.faculty_id
        LEFT JOIN resource_saves rs ON rs.user_id = :uid AND rs.resource_id = r.id
        LEFT JOIN resource_progress rp ON rp.user_id = :uid_rp AND rp.resource_id = r.id
        $whereSql
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':uid', $uid, PDO::PARAM_INT);
$stmt->bindValue(':uid_rp', $uid, PDO::PARAM_INT);
foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Do not return file_path for security; client will use details/stream endpoints

echo json_encode([
    'success' => true,
    'page' => $page,
    'per_page' => $perPage,
    'total' => $total,
    'total_pages' => (int)ceil($total / ($perPage ?: 1)),
    'items' => $items,
]);
