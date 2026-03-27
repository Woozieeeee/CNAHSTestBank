<?php
// admin/backend/api/import_section_assignments.php
// Import student section assignments from CSV data

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

session_name('admin_session');
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

$input = json_decode(file_get_contents('php://input'), true);
if (empty($input['rows']) || !is_array($input['rows'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid data format']);
    exit;
}

$rows = $input['rows'];
$results = [
    'success' => 0,
    'failed' => 0,
    'errors' => []
];

try {
    $pdo->beginTransaction();

    // Prepare statements
    $findUser = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ? OR id = ?) AND role = 'student' LIMIT 1");
    $findSection = $pdo->prepare("SELECT id FROM sections WHERE name = ? OR code = ? LIMIT 1");
    $checkAssign = $pdo->prepare("SELECT 1 FROM section_students WHERE section_id = ? AND student_id = ? LIMIT 1");
    $assignStmt = $pdo->prepare("INSERT INTO section_students (section_id, student_id, status, assigned_by, assigned_at) VALUES (?, ?, 'active', ?, NOW())");
    $adminId = $_SESSION['user_id'] ?? null;

    foreach ($rows as $index => $row) {
        // Skip empty rows or header (simple heuristic: if header contains 'Student' or 'ID')
        if (count($row) < 2) continue;
        
        $studentIdentifier = trim($row[0]);
        $sectionIdentifier = trim($row[1]);
        
        if (stripos($studentIdentifier, 'Student') !== false && stripos($sectionIdentifier, 'Section') !== false) {
            continue; // Skip probable header
        }
        
        if (empty($studentIdentifier) || empty($sectionIdentifier)) continue;

        // 1. Find Student
        $findUser->execute([$studentIdentifier, $studentIdentifier, $studentIdentifier]);
        $student = $findUser->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            $results['failed']++;
            $results['errors'][] = "Row " . ($index + 1) . ": Student '$studentIdentifier' not found";
            continue;
        }

        // 2. Find Section
        $findSection->execute([$sectionIdentifier, $sectionIdentifier]);
        $section = $findSection->fetch(PDO::FETCH_ASSOC);
        
        if (!$section) {
            $results['failed']++;
            $results['errors'][] = "Row " . ($index + 1) . ": Section '$sectionIdentifier' not found";
            continue;
        }

        // 3. Assign
        $checkAssign->execute([$section['id'], $student['id']]);
        if (!$checkAssign->fetch()) {
            $assignStmt->execute([$section['id'], $student['id'], $adminId]);
            $results['success']++;
        } else {
            // Already assigned, count as success or ignore? Let's ignore but not fail.
            // Maybe just log it?
        }
    }

    $pdo->commit();
    
    $msg = "Imported {$results['success']} assignments.";
    if ($results['failed'] > 0) {
        $msg .= " Failed: {$results['failed']}. First error: " . ($results['errors'][0] ?? 'Unknown');
    }

    echo json_encode([
        'success' => true,
        'message' => $msg,
        'details' => $results
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
