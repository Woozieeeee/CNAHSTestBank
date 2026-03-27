<?php
/**
 * Faculty Profile Stats API
 * Returns quick stats for the faculty profile dropdown
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
header('Content-Type: application/json');

// Include required files
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Initialize database
$database = new Database();
$db = $database->getConnection();

// Check authentication - support multiple session formats
$faculty_id = null;
if (isset($_SESSION['user']['id'])) {
    $faculty_id = $_SESSION['user']['id'];
} elseif (isset($_SESSION['user_id'])) {
    $faculty_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['faculty_user_id'])) {
    $faculty_id = $_SESSION['faculty_user_id'];
} elseif (isset($_SESSION['id'])) {
    $faculty_id = $_SESSION['id'];
}

if (!$faculty_id) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please log in.'
    ]);
    exit;
}

// Check role - support multiple session formats
$role = null;
if (isset($_SESSION['user']['role'])) {
    $role = $_SESSION['user']['role'];
} elseif (isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
}

if (strtolower((string)$role) !== 'faculty') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Access denied. Faculty only.'
    ]);
    exit;
}

try {
    // Get faculty email
    $email = $_SESSION['user']['email'] ?? $_SESSION['email'] ?? 'faculty@example.com';
    
    // Get total courses taught by this faculty
    $coursesQuery = "SELECT COUNT(DISTINCT id) as total_courses 
                     FROM courses 
                     WHERE faculty_id = :faculty_id 
                     AND status = 'active'";
    $stmt = $db->prepare($coursesQuery);
    $stmt->bindParam(':faculty_id', $faculty_id);
    $stmt->execute();
    $coursesData = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalCourses = (int)($coursesData['total_courses'] ?? 0);
    
    // Get total exams created by this faculty
    $examsQuery = "SELECT COUNT(DISTINCT e.id) as total_exams 
                   FROM exams e
                   INNER JOIN courses c ON e.course_id = c.id
                   WHERE c.faculty_id = :faculty_id";
    $stmt = $db->prepare($examsQuery);
    $stmt->bindParam(':faculty_id', $faculty_id);
    $stmt->execute();
    $examsData = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalExams = (int)($examsData['total_exams'] ?? 0);
    
    // Get pending alerts (violations that need review)
    $alertsQuery = "SELECT COUNT(DISTINCT v.id) as pending_alerts
                    FROM violations v
                    INNER JOIN exam_sessions es ON v.exam_session_id = es.id
                    INNER JOIN exams e ON es.exam_id = e.id
                    INNER JOIN courses c ON e.course_id = c.id
                    WHERE c.faculty_id = :faculty_id 
                    AND v.status = 'pending'";
    $stmt = $db->prepare($alertsQuery);
    $stmt->bindParam(':faculty_id', $faculty_id);
    $stmt->execute();
    $alertsData = $stmt->fetch(PDO::FETCH_ASSOC);
    $pendingAlerts = (int)($alertsData['pending_alerts'] ?? 0);
    
    // Return stats
    echo json_encode([
        'success' => true,
        'stats' => [
            'courses' => $totalCourses,
            'exams' => $totalExams,
            'alerts' => $pendingAlerts,
            'email' => $email
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Faculty Profile Stats API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
