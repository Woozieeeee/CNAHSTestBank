<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Log function for debugging
function logDebug($message, $data = null) {
    error_log("[VIOLATIONS_STATS] " . $message . ($data ? " | Data: " . json_encode($data) : ""));
}

try {
    logDebug("Starting violations statistics request");
    
    $database = new Database();
    $db = $database->getConnection();
    
    logDebug("Database connection established");
    
    // Get current faculty user ID from session
    session_name('admin_session');
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
        logDebug("Session started");
    }
    
    $facultyId = $_SESSION['user_id'] ?? null;
    logDebug("Faculty ID from session", ['faculty_id' => $facultyId, 'role' => $_SESSION['role'] ?? 'none']);
    
    if (!$facultyId) {
        logDebug("ERROR: No faculty ID in session");
        throw new Exception('Faculty user not authenticated. Please log in again.');
    }
    
    // Get current semester/academic year filter
    $semester = $_GET['semester'] ?? 'current';
    
    // Common JOINS to link violations to sections taught by this faculty
    // This ensures we only count violations for students in sections this faculty teaches
    $joins = "
        INNER JOIN exam_sessions es ON v.exam_session_id = es.id
        INNER JOIN exams ex ON es.exam_id = ex.id
        INNER JOIN courses c ON ex.course_id = c.id
        INNER JOIN sections s ON c.id = s.course_id
        INNER JOIN section_students ss ON s.id = ss.section_id AND ss.student_id = es.student_id
        INNER JOIN section_faculty sf ON s.id = sf.section_id
    ";

    // Base WHERE clause - ONLY show violations from faculty's active sections
    $whereClause = "WHERE sf.faculty_id = :faculty_id AND sf.status = 'active' AND ss.status = 'active'";
    $params = [':faculty_id' => $facultyId];
    
    if ($semester === 'current') {
        // Assuming current semester is determined by date
        $whereClause .= " AND v.detected_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    } elseif ($semester === 'last') {
        $whereClause .= " AND v.detected_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) AND v.detected_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    }
    
    // Get total violations
    $totalQuery = "SELECT COUNT(DISTINCT v.id) as total 
                   FROM violations v
                   $joins
                   $whereClause";
    
    logDebug("Total violations query", ['query' => $totalQuery, 'params' => $params]);
    
    $totalStmt = $db->prepare($totalQuery);
    $totalStmt->execute($params);
    $totalResult = $totalStmt->fetch(PDO::FETCH_ASSOC);
    $total = $totalResult['total'] ?? 0;
    
    logDebug("Total violations result", ['total' => $total]);
    
    // Get pending violations
    $pendingQuery = "SELECT COUNT(DISTINCT v.id) as pending 
                     FROM violations v
                     $joins
                     $whereClause AND v.status = 'pending'";
    $pendingStmt = $db->prepare($pendingQuery);
    $pendingStmt->execute($params);
    $pendingResult = $pendingStmt->fetch(PDO::FETCH_ASSOC);
    $pending = $pendingResult['pending'] ?? 0;
    
    // Get verified violations (mapped from 'reviewed' status in DB)
    $verifiedQuery = "SELECT COUNT(DISTINCT v.id) as verified 
                      FROM violations v
                      $joins
                      $whereClause AND v.status = 'reviewed'";
    $verifiedStmt = $db->prepare($verifiedQuery);
    $verifiedStmt->execute($params);
    $verifiedResult = $verifiedStmt->fetch(PDO::FETCH_ASSOC);
    $verified = $verifiedResult['verified'] ?? 0;
    
    // Get dismissed violations
    $dismissedQuery = "SELECT COUNT(DISTINCT v.id) as dismissed 
                       FROM violations v
                       $joins
                       $whereClause AND v.status = 'dismissed'";
    $dismissedStmt = $db->prepare($dismissedQuery);
    $dismissedStmt->execute($params);
    $dismissedResult = $dismissedStmt->fetch(PDO::FETCH_ASSOC);
    $dismissed = $dismissedResult['dismissed'] ?? 0;
    
    // Get weekly trends
    $weeklyQuery = "SELECT 
        COUNT(DISTINCT CASE WHEN v.detected_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN v.id END) as this_week,
        COUNT(DISTINCT CASE WHEN v.detected_at >= DATE_SUB(NOW(), INTERVAL 2 WEEK) AND v.detected_at < DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN v.id END) as last_week
        FROM violations v
        $joins
        $whereClause";
    $weeklyStmt = $db->prepare($weeklyQuery);
    $weeklyStmt->execute($params);
    $weeklyResult = $weeklyStmt->fetch(PDO::FETCH_ASSOC);
    
    $thisWeek = $weeklyResult['this_week'] ?? 0;
    $lastWeek = $weeklyResult['last_week'] ?? 0;
    
    // Calculate percentage changes
    $totalChange = $lastWeek > 0 ? round((($thisWeek - $lastWeek) / $lastWeek) * 100, 1) : 0;
    $pendingChange = 5; // Mock for now
    $verifiedChange = 3; // Mock for now
    $dismissedChange = 2; // Mock for now
    
    $response = [
        'success' => true,
        'data' => [
            'total' => [
                'count' => $total,
                'change' => $totalChange,
                'trend' => $totalChange >= 0 ? 'up' : 'down'
            ],
            'pending' => [
                'count' => $pending,
                'change' => $pendingChange,
                'trend' => 'up',
                'new_this_week' => $thisWeek
            ],
            'verified' => [
                'count' => $verified,
                'change' => $verifiedChange,
                'trend' => 'up',
                'processed_this_week' => 3
            ],
            'dismissed' => [
                'count' => $dismissed,
                'change' => $dismissedChange,
                'trend' => 'up',
                'dismissed_this_week' => 2
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    logDebug("DATABASE ERROR", [
        'error' => $e->getMessage(),
        'code' => $e->getCode(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => $e->getMessage(),
        'sql_state' => $e->getCode()
    ]);
} catch (Exception $e) {
    logDebug("GENERAL ERROR", [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching violation statistics',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>