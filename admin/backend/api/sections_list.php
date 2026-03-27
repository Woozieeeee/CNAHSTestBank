<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

// Check authentication
try {
    AuthMiddleware::requireRole(['admin', 'super_admin']);
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

try {
    $database = new Database();
    $pdo = $database->getConnection();

    // Fetch all active sections with student counts
    $sql = "
        SELECT 
            s.id, 
            s.name, 
            s.department,
            (SELECT COUNT(*) FROM section_students ss WHERE ss.section_id = s.id AND ss.status = 'active') as student_count,
            (SELECT COUNT(*) FROM exams e WHERE e.status = 'active') as active_exams_count -- Global for now, or filter by course if needed
        FROM sections s
        WHERE s.status = 'active'
        ORDER BY s.name ASC
    ";

    $stmt = $pdo->query($sql);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $sections
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
