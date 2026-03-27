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
    $facultyName = $_SESSION['full_name'] ?? 'Faculty';
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = $input['id'] ?? null;
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');
    $courseId = $input['course_id'] ?? null;
    $priority = $input['priority'] ?? 'general';
    $publishDate = $input['publish_date'] ?? null;
    $expiryDate = $input['expiry_date'] ?? null;
    $sendNotification = $input['send_notification'] ?? false;
    
    // Validation
    if (empty($title)) {
        throw new Exception('Title is required');
    }
    if (empty($content)) {
        throw new Exception('Content is required');
    }
    
    // Map priority names to numbers
    $priorityMap = ['general' => 1, 'important' => 2, 'urgent' => 3];
    $priorityValue = $priorityMap[$priority] ?? 1;
    
    // Determine category based on course
    $category = $courseId ? 'course' : 'general';
    
    if ($id) {
        // Update existing announcement
        $query = "UPDATE announcements 
                  SET title = :title,
                      content = :content,
                      category = :category,
                      priority = :priority,
                      updated_at = NOW()
                  WHERE id = :id AND author_id = :faculty_id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':category' => $category,
            ':priority' => $priorityValue,
            ':id' => $id,
            ':faculty_id' => $facultyId
        ]);
        
        $message = 'Announcement updated successfully';
        $announcementId = $id;
    } else {
        // Create new announcement
        $query = "INSERT INTO announcements 
                  (title, content, category, priority, author_name, author_id, is_active, created_at)
                  VALUES 
                  (:title, :content, :category, :priority, :author_name, :author_id, 1, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':category' => $category,
            ':priority' => $priorityValue,
            ':author_name' => $facultyName,
            ':author_id' => $facultyId
        ]);
        
        $announcementId = $db->lastInsertId();
        $message = 'Announcement created successfully';
    }
    
    // TODO: Send notifications if requested
    if ($sendNotification && $courseId) {
        // Get students enrolled in the course
        // Send email/push notifications
        // This would be implemented based on your notification system
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'announcement_id' => $announcementId
    ]);
    
} catch (Exception $e) {
    error_log("[ANNOUNCEMENTS_SAVE] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
