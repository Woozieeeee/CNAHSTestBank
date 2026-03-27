<?php
// Debug logging
error_log("[ENROLLED_COUNT] Request received");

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
error_log("[ENROLLED_COUNT] Session data: " . json_encode($_SESSION));

// Enforce authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    error_log("[ENROLLED_COUNT] Unauthorized access");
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
    
    // Get semester filter
    $semester = $_GET['semester'] ?? 'current';
    
    // Build WHERE clause using SECTION-BASED logic
    // We join section_faculty to ensure the faculty teaches the section the student is in
    $whereConditions = ["sf.faculty_id = :faculty_id"];
    $whereConditions[] = "sf.status = 'active'";
    $whereConditions[] = "ss.status = 'active'";
    
    $params = [':faculty_id' => $facultyId];
    
    if ($semester === 'current') {
        // Assuming current semester logic based on enrollment date or similar
        // For now, let's assume active status covers "current" enrollment
        // But if we need time-based:
        $whereConditions[] = "ss.assigned_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    } elseif ($semester === 'last') {
        $whereConditions[] = "ss.assigned_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) AND ss.assigned_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Count unique enrolled students in sections taught by this faculty
    $query = "SELECT COUNT(DISTINCT ss.student_id) as total
              FROM section_students ss
              INNER JOIN sections s ON ss.section_id = s.id
              INNER JOIN section_faculty sf ON s.id = sf.section_id
              WHERE $whereClause";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'count' => (int)($result['total'] ?? 0)
    ]);
    
} catch (Exception $e) {
    error_log("[ENROLLED_COUNT] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching enrolled students count: ' . $e->getMessage()
    ]);
}
?>