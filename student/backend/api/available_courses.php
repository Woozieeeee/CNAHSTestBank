<?php
/**
 * Available Courses API
 * Lists courses and faculty that students can request to enroll in
 */

header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

try {
    AuthMiddleware::requireRole('student');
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

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $studentId = $_SESSION['user_id'] ?? null;
        $selectedCourse = $_GET['course'] ?? null;
        
        // Get unique courses (no faculty yet)
        $coursesSql = "SELECT DISTINCT
                        fc.course_name,
                        COUNT(DISTINCT fc.faculty_id) as faculty_count,
                        COUNT(DISTINCT e.id) as exam_count
                    FROM faculty_courses fc
                    LEFT JOIN exams e ON fc.course_name = e.course AND fc.faculty_id = e.created_by_id
                    WHERE fc.status = 'active'
                    GROUP BY fc.course_name
                    ORDER BY fc.course_name";
        
        $coursesStmt = $pdo->query($coursesSql);
        $courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get faculty for selected course
        $faculty = [];
        if ($selectedCourse) {
            $facultySql = "SELECT DISTINCT
                            fc.faculty_id,
                            CONCAT(u.first_name, ' ', u.last_name) as faculty_name,
                            u.email as faculty_email,
                            COUNT(DISTINCT e.id) as exam_count
                        FROM faculty_courses fc
                        JOIN users u ON fc.faculty_id = u.id
                        LEFT JOIN exams e ON fc.course_name = e.course AND fc.faculty_id = e.created_by_id
                        WHERE fc.course_name = ? AND fc.status = 'active' AND u.role = 'faculty'
                        GROUP BY fc.faculty_id
                        ORDER BY faculty_name";
            
            $facultyStmt = $pdo->prepare($facultySql);
            $facultyStmt->execute([$selectedCourse]);
            $faculty = $facultyStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Get student's enrolled courses (to prevent duplicate enrollment)
        $enrolledSql = "SELECT course_name, section, faculty_id, 
                               CONCAT(u.first_name, ' ', u.last_name) as faculty_name
                        FROM student_courses sc
                        JOIN users u ON sc.faculty_id = u.id
                        WHERE sc.student_id = ? AND sc.status = 'active'";
        $enrolledStmt = $pdo->prepare($enrolledSql);
        $enrolledStmt->execute([$studentId]);
        $enrolled = $enrolledStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get available sections
        $sections = [
            'Section A',
            'Section B', 
            'Section C',
            'Section D'
        ];
        
        echo json_encode([
            'success' => true,
            'courses' => $courses,
            'faculty' => $faculty,
            'sections' => $sections,
            'enrolled' => $enrolled
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
