<?php
// Debug logging
error_log("[FACULTY_COURSES] Request received");

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session FIRST
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Debug session
error_log("[FACULTY_COURSES] Session data: " . json_encode($_SESSION));

// Enforce authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    error_log("[FACULTY_COURSES] Unauthorized access");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once __DIR__ . '/../../../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $facultyId = $_SESSION['user_id'];
    
    // Get distinct courses taught by this faculty using section tables
    // We group by course to show unique courses, counting students across all sections taught by this faculty
    $query = "SELECT 
                c.id,
                c.course_name as course_name,
                c.course_code as course_code,
                COUNT(DISTINCT ss.student_id) as student_count
              FROM section_faculty sf
              INNER JOIN sections s ON sf.section_id = s.id
              INNER JOIN courses c ON s.course_id = c.id
              LEFT JOIN section_students ss ON s.id = ss.section_id AND ss.status = 'active'
              WHERE sf.faculty_id = :faculty_id AND sf.status = 'active'
              GROUP BY c.id
              ORDER BY c.course_name ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':faculty_id' => $facultyId]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'courses' => $courses
    ]);
    
} catch (Exception $e) {
    error_log("[FACULTY_COURSES] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching faculty courses: ' . $e->getMessage()
    ]);
}
?>