<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once __DIR__ . '/../../../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    
    // Get recent activity from violations and related actions
    $query = "SELECT 
                'violation_created' as activity_type,
                v.id as violation_id,
                v.created_at as timestamp,
                CONCAT(s.first_name, ' ', s.last_name) as student_name,
                v.violation_type,
                'System' as actor,
                'detected' as action
              FROM violations v 
              LEFT JOIN students s ON v.student_id = s.id 
              WHERE v.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
              
              UNION ALL
              
              SELECT 
                'violation_updated' as activity_type,
                v.id as violation_id,
                v.updated_at as timestamp,
                CONCAT(s.first_name, ' ', s.last_name) as student_name,
                v.violation_type,
                COALESCE(f.first_name, 'System') as actor,
                v.status as action
              FROM violations v 
              LEFT JOIN students s ON v.student_id = s.id 
              LEFT JOIN faculty f ON v.reviewed_by = f.id
              WHERE v.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
              AND v.updated_at != v.created_at
              
              ORDER BY timestamp DESC 
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the activities
    $formattedActivities = [];
    foreach ($activities as $activity) {
        $description = '';
        $type = 'info';
        
        if ($activity['activity_type'] === 'violation_created') {
            $description = "detected new violation #{$activity['violation_id']} - {$activity['violation_type']}";
            $type = 'new';
        } elseif ($activity['activity_type'] === 'violation_updated') {
            switch ($activity['action']) {
                case 'verified':
                    $description = "verified violation #{$activity['violation_id']}";
                    $type = 'verify';
                    break;
                case 'dismissed':
                    $description = "dismissed violation #{$activity['violation_id']}";
                    $type = 'dismiss';
                    break;
                default:
                    $description = "updated violation #{$activity['violation_id']}";
                    $type = 'review';
            }
        }
        
        $formattedActivities[] = [
            'id' => $activity['violation_id'],
            'timestamp' => $activity['timestamp'],
            'user' => $activity['actor'],
            'action' => $description,
            'type' => $type,
            'student' => $activity['student_name'],
            'violation_type' => $activity['violation_type']
        ];
    }
    
    $response = [
        'success' => true,
        'data' => $formattedActivities,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching recent activity',
        'error' => $e->getMessage()
    ]);
}
?>
