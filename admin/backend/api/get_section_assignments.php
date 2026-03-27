<?php
// admin/backend/api/get_section_assignments.php
// Fetch section assignments for students and faculty

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';

/* ------------------------------------------------------------------ */
/* 1. Admin authentication                                            */
/* ------------------------------------------------------------------ */
session_name('admin_session');
session_start();

if (!isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['admin','super_admin'], true)) {
    http_response_code(401);
    echo json_encode(['success'=>false,'error'=>'Unauthorized']);
    exit;
}

$db = new Database();
$pdo = $db->getConnection();

/* ------------------------------------------------------------------ */
/* 2. Parse parameters                                                */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

$userId   = intval($_GET['user_id'] ?? 0);
$userRole = strtolower(trim($_GET['user_role'] ?? ''));

if (!$userId || !in_array($userRole, ['student','faculty'], true)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Invalid parameters. Provide user_id and user_role (student/faculty).']);
    exit;
}

/* ------------------------------------------------------------------ */
/* 3. Fetch section assignments                                       */
/* ------------------------------------------------------------------ */
try {
    $assignments = [];

    if ($userRole === 'student') {
        $stmt = $pdo->prepare(
            "SELECT 
                ss.id,
                ss.section_id,
                s.name AS section_name,
                s.code AS section_code,
                ss.status,
                ss.assigned_at,
                CONCAT(u.first_name, ' ', u.last_name) AS assigned_by_name
             FROM section_students ss
             JOIN sections s ON s.id = ss.section_id
             LEFT JOIN users u ON u.id = ss.assigned_by
             WHERE ss.student_id = ?
             ORDER BY ss.assigned_at DESC"
        );
        $stmt->execute([$userId]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($userRole === 'faculty') {
        $stmt = $pdo->prepare(
            "SELECT 
                sf.id,
                sf.section_id,
                s.name AS section_name,
                s.code AS section_code,
                sf.status,
                sf.assigned_at,
                CONCAT(u.first_name, ' ', u.last_name) AS assigned_by_name
             FROM section_faculty sf
             JOIN sections s ON s.id = sf.section_id
             LEFT JOIN users u ON u.id = sf.assigned_by
             WHERE sf.faculty_id = ?
             ORDER BY sf.assigned_at DESC"
        );
        $stmt->execute([$userId]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'data' => $assignments
    ]);

} catch (Throwable $e) {
    error_log('get_section_assignments error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Failed to fetch assignments']);
}
