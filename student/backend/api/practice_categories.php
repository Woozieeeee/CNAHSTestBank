<?php
// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/database.php';

header('Content-Type: application/json');

$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($requestOrigin !== '' && $host !== '') {
    $originHost = parse_url($requestOrigin, PHP_URL_HOST);
    if ($originHost && strcasecmp($originHost, $host) === 0) {
        header('Access-Control-Allow-Origin: ' . $requestOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
} else {
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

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

function currentStudentId(): ?int {
    if (isset($_SESSION['user']['id'])) {
        return (int)$_SESSION['user']['id'];
    }
    if (isset($_SESSION['user_id'])) {
        return (int)$_SESSION['user_id'];
    }
    if (isset($_SESSION['student_user_id'])) {
        return (int)$_SESSION['student_user_id'];
    }
    return null;
}

$userId = currentStudentId();
if (!$userId) {
    json_error(401, 'Not authenticated');
}

$method = $_SERVER['REQUEST_METHOD'];
$db = new Database();
$pdo = $db->getConnection();

try {
    if ($method === 'GET') {
        $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : null;

        $sql = "SELECT id, name, created_by, color, icon 
                FROM practice_categories 
                WHERE created_by = :uid AND is_active = 1";
        
        $params = [':uid' => $userId];

        if ($sectionId) {
            $sql .= " AND (section_id = :section_id OR section_id IS NULL)";
            $params[':section_id'] = $sectionId;
        } else {
            $sql .= " AND section_id IS NULL";
        }

        $sql .= " ORDER BY name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        json_ok(['categories' => $categories]);

    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $sectionId = isset($input['section_id']) ? (int)$input['section_id'] : null;

        if (empty($name)) {
            json_error(400, 'Category name is required');
        }

        $check = $pdo->prepare("SELECT id FROM practice_categories WHERE name = :name AND created_by = :uid AND (section_id = :sid OR (section_id IS NULL AND :sid_null = 1))");
        $check->execute([
            ':name' => $name, 
            ':uid' => $userId, 
            ':sid' => $sectionId,
            ':sid_null' => $sectionId === null ? 1 : 0
        ]);
        if ($check->fetch()) {
            json_error(409, 'Category already exists');
        }

        $sql = "INSERT INTO practice_categories (name, created_by, section_id, color, icon, created_at, updated_at) VALUES (:name, :uid, :sid, :color, :icon, NOW(), NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name' => $name,
            ':uid' => $userId,
            ':sid' => $sectionId,
            ':color' => $input['color'] ?? '#6c757d',
            ':icon' => $input['icon'] ?? 'folder'
        ]);
        $newId = $pdo->lastInsertId();

        json_ok(['category' => [
            'id' => $newId,
            'name' => $name,
            'created_by' => $userId,
            'section_id' => $sectionId
        ]]);

    } elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id < 1) {
            json_error(400, 'ID required');
        }

        $stmt = $pdo->prepare("DELETE FROM practice_categories WHERE id = :id AND created_by = :uid");
        $stmt->execute([':id' => $id, ':uid' => $userId]);

        if ($stmt->rowCount() > 0) {
            json_ok(['deleted' => true]);
        } else {
            json_error(403, 'Cannot delete this category (not owner or not found)');
        }
    } else {
        json_error(405, 'Method not allowed');
    }
} catch (Exception $e) {
    error_log('[PracticeCategories] Error: ' . $e->getMessage());
    json_error(500, 'Internal server error: ' . $e->getMessage());
}
?>
