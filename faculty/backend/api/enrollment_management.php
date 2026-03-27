<?php
/**
 * Enrollment Management API
 * Handles enrollment CRUD operations for faculty
 */

header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

// Session
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

try {
    AuthMiddleware::requireRole('faculty');
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Database
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'"
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$facultyId = $_SESSION['user_id'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// GET - Fetch data
if ($method === 'GET') {
    try {
        switch ($action) {
            case 'students':
                // Get all students
                $stmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, email, id_number 
                                    FROM users 
                                    WHERE role = 'student' 
                                    ORDER BY last_name, first_name");
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'students' => $students]);
                break;

            case 'courses':
                // Get courses for this faculty
                $stmt = $pdo->prepare("SELECT DISTINCT course_name as name 
                                      FROM faculty_courses 
                                      WHERE faculty_id = ? AND status = 'active'
                                      ORDER BY course_name");
                $stmt->execute([$facultyId]);
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'courses' => $courses]);
                break;

            case 'faculty':
                // Get all faculty members
                $stmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, email 
                                    FROM users 
                                    WHERE role = 'faculty' 
                                    ORDER BY last_name, first_name");
                $faculty = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'faculty' => $faculty]);
                break;

            case 'recent':
                // Get recent enrollments
                $stmt = $pdo->prepare("SELECT 
                                        sc.id,
                                        sc.student_id,
                                        sc.course_name,
                                        sc.section,
                                        sc.status,
                                        sc.enrolled_at,
                                        CONCAT(s.first_name, ' ', s.last_name) as student_name,
                                        CONCAT(f.first_name, ' ', f.last_name) as faculty_name
                                      FROM student_courses sc
                                      JOIN users s ON sc.student_id = s.id
                                      LEFT JOIN users f ON sc.faculty_id = f.id
                                      WHERE sc.faculty_id = ?
                                      ORDER BY sc.enrolled_at DESC
                                      LIMIT 10");
                $stmt->execute([$facultyId]);
                $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Format dates
                foreach ($enrollments as &$enrollment) {
                    $enrollment['enrolled_at'] = date('M d, Y h:i A', strtotime($enrollment['enrolled_at']));
                }
                
                echo json_encode(['success' => true, 'enrollments' => $enrollments]);
                break;

            case 'requests_count':
                // Get pending enrollment requests count
                $stmt = $pdo->prepare("SELECT COUNT(*) as count 
                                      FROM enrollment_requests 
                                      WHERE faculty_id = ? AND status = 'pending'");
                $stmt->execute([$facultyId]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'count' => $result['count']]);
                break;

            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// POST - Create enrollment
elseif ($method === 'POST') {
    try {
        if ($action === 'create') {
            $input = json_decode(file_get_contents('php://input'), true);
            
            $studentId = (int)($input['student_id'] ?? 0);
            $courseName = trim($input['course_name'] ?? '');
            $section = trim($input['section'] ?? '');
            $enrollFacultyId = (int)($input['faculty_id'] ?? 0);
            $status = trim($input['status'] ?? 'active');
            $notes = trim($input['notes'] ?? '');
            
            if (!$studentId || !$courseName || !$enrollFacultyId) {
                throw new Exception('Student, course, and faculty are required');
            }
            
            if (!in_array($status, ['active', 'completed', 'dropped'])) {
                $status = 'active';
            }
            
            // Check if enrollment already exists
            $checkStmt = $pdo->prepare("SELECT id FROM student_courses 
                                       WHERE student_id = ? AND course_name = ? AND section = ? AND faculty_id = ?");
            $checkStmt->execute([$studentId, $courseName, $section, $enrollFacultyId]);
            
            if ($checkStmt->fetch()) {
                throw new Exception('This enrollment already exists');
            }
            
            // Insert enrollment
            $stmt = $pdo->prepare("INSERT INTO student_courses 
                                  (student_id, course_name, section, faculty_id, status, enrolled_at) 
                                  VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$studentId, $courseName, $section, $enrollFacultyId, $status]);
            
            // Get student name for response
            $studentStmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM users WHERE id = ?");
            $studentStmt->execute([$studentId]);
            $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'message' => "Successfully enrolled {$student['name']} in {$courseName}",
                'enrollment_id' => $pdo->lastInsertId()
            ]);
        } else {
            throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// DELETE - Remove enrollment
elseif ($method === 'DELETE') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $enrollmentId = (int)($input['enrollment_id'] ?? 0);
        
        if (!$enrollmentId) {
            throw new Exception('Enrollment ID is required');
        }
        
        // Verify enrollment belongs to this faculty
        $checkStmt = $pdo->prepare("SELECT id FROM student_courses WHERE id = ? AND faculty_id = ?");
        $checkStmt->execute([$enrollmentId, $facultyId]);
        
        if (!$checkStmt->fetch()) {
            throw new Exception('Enrollment not found or you do not have permission');
        }
        
        // Delete enrollment
        $stmt = $pdo->prepare("DELETE FROM student_courses WHERE id = ?");
        $stmt->execute([$enrollmentId]);
        
        echo json_encode(['success' => true, 'message' => 'Enrollment deleted successfully']);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
