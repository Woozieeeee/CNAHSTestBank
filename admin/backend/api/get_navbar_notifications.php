<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../../logs/php_error.log');

require_once __DIR__ . '/../../../auth/auth_middleware.php';
// Ensure Database class is loaded
if (!class_exists('SharedDatabase')) {
    require_once __DIR__ . '/../../../shared/lib/Database.php';
}
require_once __DIR__ . '/../../../shared/lib/Notification.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'unreadCount' => 0,
    'notifications' => [],
    'message' => ''
];

try {
    // 1. Auth Check
    AuthMiddleware::requireLogin();
    
    // 2. Allow admins and faculty
    $allowedRoles = ['super_admin', 'admin', 'administrator', 'faculty'];
    $currentRole = AuthMiddleware::getCurrentUserRole();
    
    // Normalize role for comparison
    $normalizedRole = strtolower(trim(str_replace(['_','-',' '], '', $currentRole)));
    
    $isAllowed = false;
    foreach ($allowedRoles as $r) {
        if ($normalizedRole === strtolower(trim(str_replace(['_','-',' '], '', $r)))) {
            $isAllowed = true;
            break;
        }
    }

    if (!$isAllowed) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized role: ' . $currentRole]);
        exit;
    }

    $currentUserId = AuthMiddleware::getCurrentUserId();
    
    // Debug logging
    // file_put_contents('php://stderr', "DEBUG_NOTIF: Role='$currentRole' Norm='$normalizedRole' UID='$currentUserId'\n");

    // Use SharedDatabase for consistency
    $pdo = SharedDatabase::getInstance()->getConnection();
    
    // Ensure schema is up to date
    if (class_exists('Notification')) {
        Notification::ensureSchema($pdo);
    }

    // 3. Robust Query
    $stmt = $pdo->prepare("
        SELECT id, title, message, type, link, category, created_at, is_read, is_urgent, is_starred
        FROM notifications 
        WHERE user_id = ? 
        ORDER BY is_read ASC, created_at DESC 
        LIMIT 20
    ");
    $stmt->execute([$currentUserId]);
    
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Count Unread
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmtCount->execute([$currentUserId]);
    $unreadCount = $stmtCount->fetchColumn();

    $response['success'] = true;
    $response['unreadCount'] = (int)$unreadCount;
    $response['notifications'] = $notifications;

} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>