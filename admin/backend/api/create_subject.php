<?php
// admin/backend/api/create_subject.php
// Creates a new subject/course

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $course_code = trim($input['course_code'] ?? '');
    $course_name = trim($input['course_name'] ?? '');
    $description = trim($input['description'] ?? '');
    $faculty_id = isset($input['faculty_id']) ? (int)$input['faculty_id'] : null;
    
    if (empty($course_code) || empty($course_name)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code and name are required']);
        exit;
    }
    
    /* 
    if (empty($faculty_id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Faculty is required for subject assignment']);
        exit;
    }
    */
    
    if (strlen($course_code) > 20) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code must not exceed 20 characters']);
        exit;
    }
    
    if (strlen($course_name) > 100) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course name must not exceed 100 characters']);
        exit;
    }
    

    

    
    if ($description !== '' && strlen($description) > 500) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Description must not exceed 500 characters']);
        exit;
    }
    
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Check if course code already exists
    $checkStmt = $pdo->prepare('SELECT id FROM courses WHERE course_code = ?');
    $checkStmt->execute([$course_code]);
    if ($checkStmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Course code already exists']);
        exit;
    }
    
    $userId = AuthMiddleware::getCurrentUserId();
    
    // Validate faculty exists and has faculty role
    if (!empty($faculty_id)) {
        $facultyCheck = $pdo->prepare('
            SELECT u.id, u.role 
            FROM users u
            WHERE u.id = ? AND u.role LIKE "%faculty%" AND u.status = "active"
        ');
        $facultyCheck->execute([$faculty_id]);
        $facultyRow = $facultyCheck->fetch();
        
        if (!$facultyRow) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Selected faculty does not exist or is not a faculty member']);
            exit;
        }
    }
    
    $stmt = $pdo->prepare('
        INSERT INTO courses (course_code, course_name, description, created_by) 
        VALUES (?, ?, ?, ?)
    ');
    
    $stmt->execute([
        $course_code,
        $course_name,
        $description ?: null,
        $userId
    ]);
    
    $courseId = $pdo->lastInsertId();
    
    // Automatically assign the subject to the faculty of the selected section
    if (!empty($faculty_id)) {
        $assignStmt = $pdo->prepare('
            INSERT INTO faculty_courses (faculty_id, course_id, course_name, course_code, description, status, semester, academic_year) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        // Get current semester and academic year (you may want to make these configurable)
        $currentSemester = 'First Semester';
        $currentAcademicYear = date('Y') . '-' . (date('Y') + 1);
        
        $assignStmt->execute([
            $faculty_id,
            $courseId,
            $course_name,
            $course_code,
            $description ?: null,
            'active',
            $currentSemester,
            $currentAcademicYear
        ]);
    }
    
    // Audit log
    try {
        $logStmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, description) VALUES (?, ?, ?)');
        $logStmt->execute([$userId, 'create_subject', "Created subject: $course_code - $course_name and assigned to faculty $faculty_id"]);
    } catch (Exception $e) {
        // Audit log failed, continue
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Subject created successfully and assigned to faculty',
        'data' => [
            'id' => $courseId,
            'course_code' => $course_code,
            'course_name' => $course_name,
            'description' => $description,
            'faculty_id' => $faculty_id
        ]
    ]);
    
} catch (Throwable $e) {
    error_log('create_subject error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to create subject. ' . $e->getMessage()
    ]);
}