<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

// Helper function to sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags($data));
}

// Get all announcements
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC");
        $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $announcements]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching announcements']);
    }
}

// Create new announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $title = sanitize($data['title']);
        $content = sanitize($data['content']);
        $course = sanitize($data['course']);
        $priority = sanitize($data['priority']);
        $faculty_id = $_SESSION['user_id'];
        
        $stmt = $pdo->prepare("INSERT INTO announcements (title, content, course, priority, faculty_id, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([$title, $content, $course, $priority, $faculty_id]);
        
        echo json_encode(['success' => true, 'message' => 'Announcement created successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error creating announcement']);
    }
}

// Update announcement
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $id = sanitize($data['id']);
        $title = sanitize($data['title']);
        $content = sanitize($data['content']);
        $course = sanitize($data['course']);
        $priority = sanitize($data['priority']);
        
        $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ?, course = ?, priority = ?, updated_at = NOW() 
                              WHERE id = ? AND faculty_id = ?");
        
        $stmt->execute([$title, $content, $course, $priority, $id, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true, 'message' => 'Announcement updated successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating announcement']);
    }
}

// Delete announcement
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $id = sanitize($data['id']);
        
        $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ? AND faculty_id = ?");
        
        $stmt->execute([$id, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true, 'message' => 'Announcement deleted successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error deleting announcement']);
    }
}
