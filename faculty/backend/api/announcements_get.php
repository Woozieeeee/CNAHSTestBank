<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Start session FIRST
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Enforce authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $facultyId = $_SESSION['user_id'];
    $announcementId = $_GET['id'] ?? null;
    
    if (!$announcementId) {
        throw new Exception('Announcement ID is required');
    }
    
    // Get announcement
    $query = "SELECT 
                a.id,
                a.title,
                a.content,
                a.category,
                a.priority,
                a.is_active,
                a.created_at,
                a.updated_at,
                CASE 
                    WHEN a.priority = 1 THEN 'general'
                    WHEN a.priority = 2 THEN 'important'
                    WHEN a.priority >= 3 THEN 'urgent'
                END as priority_name,
                CASE 
                    WHEN a.is_active = 1 THEN 'active'
                    ELSE 'expired'
                END as status,
                (SELECT COUNT(*) FROM announcement_reads ar WHERE ar.announcement_id = a.id) as views
              FROM announcements a
              WHERE a.id = :id AND a.author_id = :faculty_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':id' => $announcementId,
        ':faculty_id' => $facultyId
    ]);
    
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$announcement) {
        throw new Exception('Announcement not found or access denied');
    }
    
    echo json_encode([
        'success' => true,
        'announcement' => $announcement
    ]);
    
} catch (Exception $e) {
    error_log("[ANNOUNCEMENTS_GET] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
