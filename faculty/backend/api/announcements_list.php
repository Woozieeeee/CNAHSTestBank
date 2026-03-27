<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Start session FIRST
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Enforce authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $facultyId = $_SESSION['user_id'];
    
    // Get pagination parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    // Get filter parameters
    $course = $_GET['course'] ?? '';
    $priority = $_GET['priority'] ?? '';
    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    
    // Build WHERE clause
    $whereConditions = ["a.author_id = :faculty_id"];
    $params = [':faculty_id' => $facultyId];
    
    if (!empty($course)) {
        $whereConditions[] = "a.course_id = :course_id";
        $params[':course_id'] = $course;
    }
    
    if (!empty($priority)) {
        // Map priority names to numbers
        $priorityMap = ['general' => 1, 'important' => 2, 'urgent' => 3];
        if (isset($priorityMap[$priority])) {
            $whereConditions[] = "a.priority = :priority";
            $params[':priority'] = $priorityMap[$priority];
        }
    }
    
    if (!empty($status)) {
        if ($status === 'active') {
            $whereConditions[] = "a.is_active = 1";
        } elseif ($status === 'expired') {
            $whereConditions[] = "a.is_active = 0";
        } elseif ($status === 'scheduled') {
            $whereConditions[] = "a.created_at > NOW()";
        }
    }
    
    if (!empty($search)) {
        $whereConditions[] = "(a.title LIKE :search OR a.content LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM announcements a $whereClause";
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
    $total = $totalResult['total'] ?? 0;
    
    // Get announcements
    $query = "SELECT 
                a.id,
                a.title,
                a.content,
                a.category,
                a.priority,
                a.is_active,
                a.created_at,
                a.updated_at,
                CASE 
                    WHEN a.priority = 1 THEN 'general'
                    WHEN a.priority = 2 THEN 'important'
                    WHEN a.priority >= 3 THEN 'urgent'
                END as priority_name,
                CASE 
                    WHEN a.is_active = 1 THEN 'active'
                    ELSE 'expired'
                END as status,
                (SELECT COUNT(*) FROM announcement_reads ar WHERE ar.announcement_id = a.id) as views
              FROM announcements a
              $whereClause
              ORDER BY a.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $statsQuery = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN priority >= 3 THEN 1 ELSE 0 END) as urgent,
                    SUM(CASE WHEN created_at > NOW() THEN 1 ELSE 0 END) as scheduled
                   FROM announcements
                   WHERE author_id = :faculty_id";
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->execute([':faculty_id' => $facultyId]);
    $statistics = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate pagination
    $totalPages = ceil($total / $limit);
    
    echo json_encode([
        'success' => true,
        'announcements' => $announcements,
        'statistics' => $statistics,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total' => $total,
            'per_page' => $limit
        ]
    ]);
    
} catch (Exception $e) {
    error_log("[ANNOUNCEMENTS_LIST] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error loading announcements: ' . $e->getMessage()
    ]);
}
