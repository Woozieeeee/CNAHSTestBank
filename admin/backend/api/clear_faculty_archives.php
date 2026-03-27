<?php
// admin/backend/api/clear_faculty_archives.php
// Clears exam archives for all faculties. Admin/Super Admin only.

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

// ----------------------------------------------------------------------------
// Enhanced Auth & Validation
// ----------------------------------------------------------------------------
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Enhanced role validation
if (!isset($_SESSION['role'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required. Please log in.']);
    exit;
}

if (!in_array($_SESSION['role'], ['admin', 'super_admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied. Admin or Super Admin role required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Use POST.']);
    exit;
}

require_csrf();

try {
    global $pdo;
    $db = new Database();
    $pdo = $db->getConnection();

    // 1. Identify "archive" exams
    // Logic: Exams that are 'archived' OR 'completed' (depending on system definition of archive)
    // Assuming 'archived' status exists. If not, maybe delete completed exams older than X days?
    // User request: "clear all the exam archive of faculties"
    // We will target exams with status = 'archived'.
    
    // Check if 'archived' status is used
    $check = $pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'archived'");
    $count = $check->fetchColumn();

    if ($count == 0) {
        // Maybe check for 'completed' if no 'archived' exists?
        // But to be safe, let's strictly follow "archive".
        // If the user meant "archived" folder/files, we checked that earlier and it was empty/test scripts.
        // So this must be database records.
        
        echo json_encode([
            'success' => true,
            'message' => 'No archived exams found to clear.',
            'count' => 0
        ]);
        exit;
    }

    $pdo->beginTransaction();

    // 2. Delete related records first (if foreign keys don't cascade)
    // Delete attempts for archived exams
    $delAttempts = $pdo->prepare("
        DELETE ea FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        WHERE e.status = 'archived'
    ");
    $delAttempts->execute();
    $attemptsDeleted = $delAttempts->rowCount();

    // Delete questions for archived exams (if questions are exam-specific)
    // Assuming exam_questions table or similar linkage
    // Check if exam_questions exists
    $tables = $pdo->query("SHOW TABLES LIKE 'exam_questions'")->fetchAll();
    if (count($tables) > 0) {
        $delQuestions = $pdo->prepare("
            DELETE eq FROM exam_questions eq
            JOIN exams e ON eq.exam_id = e.id
            WHERE e.status = 'archived'
        ");
        $delQuestions->execute();
    }

    // 3. Delete the exams
    $delExams = $pdo->prepare("DELETE FROM exams WHERE status = 'archived'");
    $delExams->execute();
    $examsDeleted = $delExams->rowCount();

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => "Successfully cleared faculty exam archives.",
        'details' => [
            'exams_deleted' => $examsDeleted,
            'attempts_deleted' => $attemptsDeleted
        ]
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred',
        'details' => $e->getMessage()
    ]);
}
