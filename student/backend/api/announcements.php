<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start output buffering to catch any unexpected output
ob_start();

try {
    // Use absolute paths from document root to avoid relative path issues
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/Database.php';

    // Session handled by auth_middleware

    // For now, let's use a default user ID for testing
    $userId = $_SESSION['user_id'] ?? 1;

    // Database connection
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Initialization failed: ' . $e->getMessage()]);
    exit;
}

// Handle different HTTP methods
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGetAnnouncements($db, $userId);
        break;
    case 'POST':
        handleMarkAsRead($db, $userId);
        break;
    case 'PUT':
        handleUpdatePreferences($db, $userId);
        break;
    default:
        ob_end_clean();
        header('Content-Type: application/json');
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
}

function handleGetAnnouncements($db, $userId) {
    try {
        // Get filters from query parameters
        $category = $_GET['category'] ?? '';
        $dateRange = $_GET['date_range'] ?? 'all';
        $readStatus = $_GET['read_status'] ?? '';
        $search = $_GET['search'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(5, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        
        // Build WHERE clause
        $whereConditions = ['a.is_active = 1'];
        $params = [];
        
        if ($category) {
            $whereConditions[] = 'a.category = ?';
            $params[] = $category;
        }
        
        if ($search) {
            $whereConditions[] = '(a.title LIKE ? OR a.content LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Date range filter
        switch ($dateRange) {
            case 'recent':
                $whereConditions[] = 'a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                break;
            case 'month':
                $whereConditions[] = 'a.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                break;
            case 'semester':
                $whereConditions[] = 'a.created_at >= DATE_SUB(NOW(), INTERVAL 120 DAY)';
                break;
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) as total
            FROM announcements a
            LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id AND ar.user_id = ?
            $whereClause
        ";
        
        $countStmt = $db->prepare($countSql);
        $countParams = array_merge([$userId], $params);
        $countStmt->execute($countParams);
        $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Get announcements with read status
        $sql = "
            SELECT 
                a.id,
                a.title,
                a.content,
                a.category,
                a.priority,
                a.author_name as author,
                a.created_at,
                a.updated_at,
                CASE WHEN ar.id IS NOT NULL THEN 1 ELSE 0 END as is_read,
                ar.read_at
            FROM announcements a
            LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id AND ar.user_id = ?
            $whereClause
            ORDER BY a.priority DESC, a.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $db->prepare($sql);
        $allParams = array_merge([$userId], $params, [$limit, $offset]);
        $stmt->execute($allParams);
        $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Apply read status filter after fetching (more efficient than complex SQL)
        if ($readStatus) {
            $announcements = array_filter($announcements, function($a) use ($readStatus) {
                return $readStatus === 'read' ? $a['is_read'] : !$a['is_read'];
            });
        }
        
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'announcements' => $announcements,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($totalCount / $limit),
                'total_count' => $totalCount,
                'per_page' => $limit
            ]
        ]);
        
    } catch (Exception $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to fetch announcements']);
    }
}

function handleMarkAsRead($db, $userId) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $announcementId = $input['announcement_id'] ?? null;
        
        if (!$announcementId) {
            ob_end_clean();
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Announcement ID required']);
            return;
        }
        
        // Check if already marked as read
        $checkSql = "SELECT id FROM announcement_reads WHERE user_id = ? AND announcement_id = ?";
        $checkStmt = $db->prepare($checkSql);
        $checkStmt->execute([$userId, $announcementId]);
        
        if (!$checkStmt->fetch()) {
            // Mark as read
            $insertSql = "INSERT INTO announcement_reads (user_id, announcement_id, read_at) VALUES (?, ?, NOW())";
            $insertStmt = $db->prepare($insertSql);
            $insertStmt->execute([$userId, $announcementId]);
        }
        
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Marked as read']);
        
    } catch (Exception $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to mark as read']);
    }
}

function handleUpdatePreferences($db, $userId) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $preferences = $input['preferences'] ?? [];
        
        // Update or insert notification preferences
        $sql = "
            INSERT INTO user_notification_preferences (user_id, preference_key, preference_value, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE preference_value = VALUES(preference_value), updated_at = NOW()
        ";
        
        $stmt = $db->prepare($sql);
        
        foreach ($preferences as $key => $value) {
            $stmt->execute([$userId, $key, $value ? '1' : '0']);
        }
        
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Preferences updated']);
        
    } catch (Exception $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update preferences']);
    }
}

?>
