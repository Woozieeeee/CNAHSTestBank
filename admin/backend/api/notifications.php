<?php
// Handle session name based on cookies
if (isset($_COOKIE['admin_session'])) {
    session_name('admin_session');
} elseif (isset($_COOKIE['user_session'])) {
    session_name('user_session');
}
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Helper to get current user ID
function getCurrentUserId() {
    return $_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? null;
}

try {
    $user_id = getCurrentUserId();
    if (!$user_id) {
        throw new Exception('Not logged in');
    }
    
    $db = new Database();
    $pdo = $db->getConnection();

    switch ($method) {
        case 'GET':
            // Fetch notifications
            $fetch_user_id = isset($_GET['user_id']) ? $_GET['user_id'] : $user_id;

            // Fetch notifications for the user (both read and unread)
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 10");
            $stmt->execute([$fetch_user_id]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $response['success'] = true;
            $response['notifications'] = $notifications;
            break;

        case 'PATCH':
            // Update notification (mark as read or toggle star)
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (isset($data['toggle_star']) && $data['toggle_star'] === true) {
                // Toggle star status
                if (!isset($data['id'])) {
                    throw new Exception('Notification ID is required');
                }
                
                $notification_id = $data['id'];
                // Toggle logic
                $stmt = $pdo->prepare("UPDATE notifications SET is_starred = NOT is_starred WHERE id = ? AND user_id = ?");
                $result = $stmt->execute([$notification_id, $user_id]);
                
                if ($result) {
                    $response['success'] = true;
                    $response['message'] = 'Notification updated';
                } else {
                    throw new Exception('Failed to update notification');
                }
            } elseif (isset($data['mark_all_read']) && $data['mark_all_read'] === true) {
                // Mark all notifications as read for a user
                // If user_id is provided in body, use it, otherwise use session
                $target_user_id = $data['user_id'] ?? $user_id;
                
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
                $result = $stmt->execute([$target_user_id]);
                
                if ($result) {
                    $response['success'] = true;
                    $response['message'] = 'All notifications marked as read';
                } else {
                    throw new Exception('Failed to mark all notifications as read');
                }
            } else {
                // Mark a single notification as read
                if (!isset($data['id'])) {
                    throw new Exception('Notification ID is required');
                }
                
                $notification_id = $data['id'];
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                $result = $stmt->execute([$notification_id, $user_id]);
                
                if ($result) {
                    $response['success'] = true;
                    $response['message'] = 'Notification marked as read';
                } else {
                    throw new Exception('Failed to mark notification as read');
                }
            }
            break;

        case 'DELETE':
            // Delete notification
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                throw new Exception('Notification ID is required');
            }
            
            $notification_id = $data['id'];
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            $result = $stmt->execute([$notification_id, $user_id]);
            
            if ($result) {
                $response['success'] = true;
                $response['message'] = 'Notification deleted';
            } else {
                throw new Exception('Failed to delete notification');
            }
            break;

        default:
            throw new Exception('Method not allowed');
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    if ($e->getMessage() === 'Method not allowed') {
        http_response_code(405);
    }
}

echo json_encode($response);
?>
