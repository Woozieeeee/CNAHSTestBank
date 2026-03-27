<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

header('Content-Type: application/json');

require_csrf();

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['user_id']) || !isset($input['subject_id']) || !isset($input['user_role'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }
    
    $userId = (int)$input['user_id'];
    $subjectId = (int)$input['subject_id'];
    $userRole = strtolower(trim($input['user_role']));
    
    if ($userRole !== 'faculty') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Subject assignment is only available for faculty members']);
        exit;
    }
    
    if ($userId <= 0 || $subjectId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user or subject ID']);
        exit;
    }
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Check if user exists and is faculty
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'faculty'");
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Faculty member not found']);
        exit;
    }
    
    // Check if course exists (treating courses as subjects)
    $stmt = $pdo->prepare("SELECT id, course_name, course_code, description FROM courses WHERE id = ?");
    $stmt->execute([$subjectId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$course) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Course/Subject not found']);
        exit;
    }
    
    // Ensure table exists (simplified check, actual schema is more complex)
    $pdo->exec("CREATE TABLE IF NOT EXISTS faculty_courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        faculty_id INT NOT NULL,
        course_id INT NOT NULL,
        course_name VARCHAR(100) NOT NULL,
        course_code VARCHAR(20),
        description TEXT,
        status ENUM('active','inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (faculty_id, course_id)
    )");

    // Remove any existing course assignments for this faculty
    $stmt = $pdo->prepare("DELETE FROM faculty_courses WHERE faculty_id = ?");
    $stmt->execute([$userId]);
    
    // Assign the new course (treating as subject)
    $stmt = $pdo->prepare("INSERT INTO faculty_courses (faculty_id, course_id, course_name, course_code, description) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $subjectId, $course['course_name'], $course['course_code'], $course['description']]);
    
    // AUTOMATIC REMOVAL: Remove faculty from sections where they are assigned to a DIFFERENT subject
    // Since we just assigned them to $subjectId, they should NOT be in sections for any other subject.
    $cleanupStmt = $pdo->prepare("DELETE FROM section_faculty WHERE faculty_id = ? AND course_id != ?");
    $cleanupStmt->execute([$userId, $subjectId]);

    echo json_encode(['success' => true, 'message' => 'Subject assigned successfully']);
    
} catch (Exception $e) {
    error_log('Assign subject error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}