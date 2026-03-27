<?php
/**
 * Student Recent Activity API
 * 
 * Aggregates recent activity items for the authenticated student.
 * Currently sources from the notifications table.
 *
 * GET /NewFolder/student/backend/api/recent_activity.php?limit=10
 *
 * Response:
 * {
 *   success: true,
 *   count: number,
 *   items: [
 *     {
 *       id: number,
 *       type: 'notification',
 *       title: string,
 *       details: string,
 *       timestamp: string (ISO8601),
 *       marker: 'success'|'info'|'warning'|'danger'|'secondary'
 *     }
 *   ]
 * }
 */

// CORS and JSON headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Session handled by auth_middleware

// Use global AuthMiddleware for consistent auth handling
require_once __DIR__ . '/../../../auth/auth_middleware.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    http_response_code($e->getCode() ?: 401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

$uid = AuthMiddleware::getCurrentUserId();

require_once __DIR__ . '/../../../config/database.php';

function currentStudentId(): ?int {
    if (isset($_SESSION['user']['id'])) return (int)$_SESSION['user']['id'];
    if (isset($_SESSION['user_id'])) return (int)$_SESSION['user_id'];
    if (isset($_SESSION['student_user_id'])) return (int)$_SESSION['student_user_id'];
    return null;
}

function pickMarkerFromMessage(string $msg): string {
    $m = strtolower($msg);
    // Positive
    if (strpos($m, 'completed') !== false || strpos($m, 'passed') !== false || strpos($m, 'congrat') !== false || strpos($m, 'grade') !== false || strpos($m, 'score') !== false) {
        return 'success';
    }
    // Informational / available / posted
    if (strpos($m, 'available') !== false || strpos($m, 'posted') !== false || strpos($m, 'new') !== false || strpos($m, 'updated') !== false) {
        return 'info';
    }
    // Warnings / deadlines
    if (strpos($m, 'due') !== false || strpos($m, 'deadline') !== false || strpos($m, 'reminder') !== false) {
        return 'warning';
    }
    // Errors / failed
    if (strpos($m, 'failed') !== false || strpos($m, 'error') !== false || strpos($m, 'issue') !== false) {
        return 'danger';
    }
    return 'secondary';
}

try {
    $uid = currentStudentId();
    if (!$uid) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit;
    }

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    if ($limit < 1) $limit = 10;
    if ($limit > 50) $limit = 50;

    $pdo = (new Database())->getConnection();

    // Fetch recent notifications for this user
    $stmt = $pdo->prepare("SELECT id, message, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    // PDO doesn't allow binding LIMIT as string in some drivers; cast to int explicitly
    $stmt->bindValue(1, $uid, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $items = [];
    foreach ($rows as $r) {
        $msg = (string)($r['message'] ?? '');
        $items[] = [
            'id' => (int)($r['id'] ?? 0),
            'type' => 'notification',
            'title' => $msg,
            'details' => '',
            'timestamp' => isset($r['created_at']) && $r['created_at'] !== '' ? date('c', strtotime($r['created_at'])) : date('c'),
            'marker' => pickMarkerFromMessage($msg)
        ];
    }

    echo json_encode([
        'success' => true,
        'count' => count($items),
        'items' => $items,
    ]);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
