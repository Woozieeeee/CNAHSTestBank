<?php
// faculty/backend/api/notifications.php

require_once __DIR__ . '/../../../auth/auth_middleware.php';
// require_once __DIR__ . '/../../../config/database.php'; // CONFLICT
require_once __DIR__ . '/../../../shared/lib/Notification.php';

header('Content-Type: application/json');

AuthMiddleware::requireLogin();
// AuthMiddleware::requireRole('faculty'); // Optional: enforce role if this is strictly for faculty

$uid = AuthMiddleware::getCurrentUserId();
if (!$uid) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Use SharedDatabase directly to avoid ambiguity
$pdo = SharedDatabase::getInstance()->getConnection();

// Ensure schema
if (class_exists('Notification')) {
    Notification::ensureSchema($pdo);
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Fetch notifications with all fields needed for modern UI
        $stmt = $pdo->prepare("
            SELECT id, title, message, type, link, category, created_at, is_read, is_urgent, is_starred,
                   'System' as author
            FROM notifications 
            WHERE user_id = ? 
            ORDER BY is_read ASC, created_at DESC 
            LIMIT 50
        ");
        
        $stmt->execute([$uid]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Count unread
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $countStmt->execute([$uid]);
        $unreadCount = $countStmt->fetchColumn();

        echo json_encode([
            'success' => true, 
            'notifications' => $notifications, 
            'unread_count' => $unreadCount
        ]);
        exit;
    }

    if ($method === 'PATCH' || $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $action = $input['action'] ?? null;
        
        // Support toggle_star
        if (isset($input['toggle_star']) && !empty($input['id'])) {
             $stmt = $pdo->prepare("UPDATE notifications SET is_starred = NOT is_starred WHERE user_id = ? AND id = ?");
             $stmt->execute([$uid, (int)$input['id']]);
             echo json_encode(['success' => true]);
             exit;
        }

        if ($action === 'mark_read' && (!empty($input['notification_id']) || !empty($input['id']))) {
            $nid = !empty($input['notification_id']) ? $input['notification_id'] : $input['id'];
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id = ?");
            $stmt->execute([$uid, (int)$nid]);
            echo json_encode(['success' => true]);
            exit;
        }
        
        if ($action === 'mark_all_read') {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$uid]);
            echo json_encode(['success' => true]);
            exit;
        }
        
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
