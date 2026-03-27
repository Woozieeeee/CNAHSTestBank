<?php
// Disable error display and buffer output
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
ob_start();

// Use centralized auth middleware for consistency
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

// Ensure authentication: admin or faculty
try {
    AuthMiddleware::requireRole(['admin','faculty','super_admin']);
} catch (Exception $e) {
    http_response_code(401);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    // Dynamically build SELECT based on existing columns
    $columnsStmt = $pdo->query('SHOW COLUMNS FROM sections');
    $availableColumns = [];
    foreach ($columnsStmt as $col) {
        $availableColumns[] = strtolower($col['Field']);
    }
    
    $selectFields = ['id', 'name'];
    $optionalFields = ['code', 'department', 'description', 'capacity', 'status'];
    
    foreach ($optionalFields as $field) {
        if (in_array($field, $availableColumns)) {
            $selectFields[] = $field;
        }
    }
    
    $role = strtolower($_SESSION['role'] ?? '');
    if ($role === 'faculty') {
        // Return only sections assigned to this faculty
        $selectSql = 'SELECT ' . implode(', ', $selectFields) . ' FROM sections s 
                      JOIN section_faculty sf ON sf.section_id = s.id AND sf.status = "active"
                      WHERE sf.faculty_id = :fid
                      ORDER BY s.name ASC';
        $stmt = $pdo->prepare($selectSql);
        $stmt->execute([':fid' => (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0)]);
    } else {
        $selectSql = 'SELECT ' . implode(', ', $selectFields) . ' FROM sections ORDER BY name ASC';
        $stmt = $pdo->query($selectSql);
    }

    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    ob_clean();
    echo json_encode([
        'success' => true,
        'data' => $sections
    ]);
} catch (PDOException $e) {
    error_log('sections.php error: ' . $e->getMessage());
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log('sections.php error: ' . $e->getMessage());
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}

ob_end_flush();
exit();
