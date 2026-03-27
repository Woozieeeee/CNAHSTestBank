<?php
/**
 * Delete Section API
 * Handles foreign key constraints properly
 */

header('Content-Type: application/json');

session_name('admin_session');
session_start();

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

// Check auth
try {
    AuthMiddleware::requireRole(['admin', 'super_admin']);
} catch (Exception $e) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

require_csrf();

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$sectionId = isset($input['id']) ? (int)$input['id'] : 0;

if ($sectionId <= 0) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Invalid section ID']));
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Check section exists
    $stmt = $pdo->prepare("SELECT id, name FROM sections WHERE id = ?");
    $stmt->execute([$sectionId]);
    $section = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$section) {
        http_response_code(404);
        exit(json_encode(['success' => false, 'message' => 'Section not found']));
    }
    
    // Check faculty count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM section_faculty WHERE section_id = ?");
    $stmt->execute([$sectionId]);
    $facultyCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Check student count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM section_students WHERE section_id = ?");
    $stmt->execute([$sectionId]);
    $studentCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Cannot delete if has assignments
    if ($facultyCount > 0 || $studentCount > 0) {
        http_response_code(422);
        exit(json_encode([
            'success' => false,
            'message' => "Cannot delete. Section has $facultyCount faculty and $studentCount students."
        ]));
    }
    
    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
    
    // Delete section
    $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ?");
    $stmt->execute([$sectionId]);

    // Cleanup section_subjects
    $stmt = $pdo->prepare("DELETE FROM section_subjects WHERE section_id = ?");
    $stmt->execute([$sectionId]);
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Section deleted successfully',
        'data' => ['id' => $sectionId, 'name' => $section['name']]
    ]);
    
} catch (Exception $e) {
    // Re-enable foreign key checks in case of error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    } catch (Exception $ignored) {}
    
    error_log('Delete section error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
