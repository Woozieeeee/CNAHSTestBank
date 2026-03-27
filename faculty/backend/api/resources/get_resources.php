<?php
/**
 * Get Resources API
 * Fetches faculty's resources with filtering and sorting
 */

// Don't start session here - let auth_middleware handle it
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

header('Content-Type: application/json');

try {
    // Verify faculty authentication
    AuthMiddleware::requireRole('faculty');
    
    $faculty_id = $_SESSION['user_id'];
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Get filters from query parameters
    $category = $_GET['category'] ?? '';
    $type = $_GET['type'] ?? '';
    $search = $_GET['search'] ?? '';
    $sort = $_GET['sort'] ?? 'newest';
    $section_id = !empty($_GET['section_id']) ? intval($_GET['section_id']) : null;
    
    // Build query with PDO - include section information
    $sql = "SELECT 
                r.id,
                r.type,
                r.title,
                r.description,
                r.file_path,
                r.file_name,
                r.file_size,
                r.mime_type,
                r.views,
                r.downloads,
                r.created_at,
                r.updated_at,
                r.section_id,
                r.visibility,
                (CASE WHEN r.visibility = 'published' THEN 1 ELSE 0 END) AS allow_download,
                s.name AS section_name,
                s.code AS section_code
            FROM faculty_resources r
            LEFT JOIN sections s ON r.section_id = s.id
            WHERE r.faculty_id = ? AND r.is_active = 1";
    
    $params = [$faculty_id];
    
    // Optional: filter by specific section
    if ($section_id) {
        // Verify faculty is assigned to this section
        $sectionCheck = $pdo->prepare(
            "SELECT COUNT(*) FROM section_faculty WHERE faculty_id = ? AND section_id = ?"
        );
        $sectionCheck->execute([$faculty_id, $section_id]);
        
        if ($sectionCheck->fetchColumn() == 0) {
            throw new Exception('You are not assigned to this section');
        }
        
        $sql .= " AND r.section_id = ?";
        $params[] = $section_id;
    }
    

    
    // Apply type filter
    if ($type !== 'all') {
        $sql .= " AND r.type = ?";
        $params[] = $type;
    }
    
    // Apply search filter
    if (!empty($search)) {
        $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Apply sorting
    switch ($sort) {
        case 'oldest':
            $sql .= " ORDER BY r.created_at ASC";
            break;
        case 'az':
            $sql .= " ORDER BY r.title ASC";
            break;
        case 'za':
            $sql .= " ORDER BY r.title DESC";
            break;
        case 'views':
            $sql .= " ORDER BY r.views DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY r.created_at DESC";
            break;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $statsQuery = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN type = 'pdf' THEN 1 ELSE 0 END) as pdf_count,
                    SUM(CASE WHEN type = 'video' THEN 1 ELSE 0 END) as video_count,
                    SUM(views) as total_views,
                    SUM(downloads) as total_downloads
                FROM faculty_resources
                WHERE faculty_id = ? AND is_active = 1";
    
    $statsStmt = $pdo->prepare($statsQuery);
    $statsStmt->execute([$faculty_id]);
    $statsRow = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Ensure statistics has valid values
    $statistics = [
        'total' => (int)($statsRow['total'] ?? 0),
        'pdf_count' => (int)($statsRow['pdf_count'] ?? 0),
        'video_count' => (int)($statsRow['video_count'] ?? 0),
        'total_views' => (int)($statsRow['total_views'] ?? 0),
        'total_downloads' => (int)($statsRow['total_downloads'] ?? 0)
    ];
    
    echo json_encode([
        'success' => true,
        'resources' => $resources,
        'statistics' => $statistics,
        'count' => count($resources)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
