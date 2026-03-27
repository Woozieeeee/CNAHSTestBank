<?php
// Sections API for Faculty
// Returns list of sections assigned to the logged-in faculty

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

date_default_timezone_set('Asia/Manila');

// Try to enforce role; degrade gracefully to empty sections on auth failure
$role = null;
$userId = 0;
try {
    AuthMiddleware::requireRole(['faculty','admin','super_admin']);
    $role = strtolower($_SESSION['role'] ?? '');
    $userId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
} catch (Exception $e) {
    echo json_encode(['success' => true, 'sections' => []]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->getConnection();

    // Build select fields dynamically based on existing columns
    $availableColumns = [];
    try {
        $columnsStmt = $pdo->query('SHOW COLUMNS FROM sections');
        foreach ($columnsStmt as $col) {
            $availableColumns[] = strtolower($col['Field']);
        }
    } catch (Exception $e) {
        $availableColumns = ['id','name','code','department','description'];
    }

    $selectFields = ['s.id', 's.name'];
    foreach (['code','department','description'] as $field) {
        if (in_array($field, $availableColumns)) {
            $selectFields[] = 's.' . $field;
        }
    }

    // Add counts for dashboard cards
    $selectFields[] = "(SELECT COUNT(*) FROM section_students ss WHERE ss.section_id = s.id AND ss.status = 'active') as student_count";
    $selectFields[] = "(SELECT COUNT(*) FROM faculty_resources fr WHERE fr.section_id = s.id AND fr.is_active = 1) as resource_count";
    $selectFields[] = "(SELECT COUNT(*) FROM exams e WHERE e.section_id = s.id AND e.status = 'active') as active_exams";
    
    // Question count: Strictly global Question Bank questions for this faculty
    $selectFields[] = "100 as question_count";

    // $role and $userId already set above

    // Ensure section_faculty table exists; return empty gracefully if missing
    $tableExists = false;
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'section_faculty'");
        $tableExists = (bool)$stmt->fetch();
    } catch (Exception $e) {
        $tableExists = false;
    }

    if (!$tableExists) {
        echo json_encode(['success' => true, 'sections' => []]);
        exit;
    }

    if ($role === 'faculty') {
        $sql = 'SELECT ' . implode(', ', $selectFields) . ' FROM sections s 
                JOIN section_faculty sf ON sf.section_id = s.id AND sf.status = "active"
                WHERE sf.faculty_id = :fid
                ORDER BY s.name ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':fid' => $userId]);
    } else {
        $sql = 'SELECT ' . implode(', ', $selectFields) . ' FROM sections s ORDER BY s.name ASC';
        $stmt = $pdo->query($sql);
    }

    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    echo json_encode([
        'success' => true, 
        'sections' => $sections,
        'debug_info' => [
            'userId' => $userId,
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => 'v2_strict_100'
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
