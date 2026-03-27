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
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $announcementId = $input['id'] ?? null;
    
    if (!$announcementId) {
        throw new Exception('Announcement ID is required');
    }
    
    // Delete announcement (only if owned by this faculty)
    $query = "DELETE FROM announcements 
              WHERE id = :id AND author_id = :faculty_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':id' => $announcementId,
        ':faculty_id' => $facultyId
    ]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Announcement not found or access denied');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Announcement deleted successfully'
    ]);
    
} catch (Exception $e) {
    error_log("[ANNOUNCEMENTS_DELETE] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
