<?php
// admin/backend/api/assign_subject_to_section.php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../services/SubjectAssignmentService.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

session_name('admin_session');
session_start();

try { 
    AuthMiddleware::requireRole(['admin','super_admin']); 
} catch (Throwable $e) {
    http_response_code(401); 
    echo json_encode(['success'=>false,'error'=>'Unauthorized']); 
    exit; 
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $subjectId = isset($input['subject_id']) ? (int)$input['subject_id'] : 0;
    $sectionId = isset($input['section_id']) ? (int)$input['section_id'] : 0;
    $instructorIds = isset($input['instructor_ids']) && is_array($input['instructor_ids']) ? $input['instructor_ids'] : null;
    
    if ($subjectId <= 0 || $sectionId <= 0) { 
        http_response_code(400); 
        echo json_encode(['success'=>false,'error'=>'subject_id and section_id are required']); 
        exit; 
    }

    $db = new Database(); 
    $pdo = $db->getConnection();
    
    // Validate subject exists
    $st = $pdo->prepare('SELECT id FROM courses WHERE id = ?'); 
    $st->execute([$subjectId]); 
    if (!$st->fetch()) { 
        http_response_code(404); 
        echo json_encode(['success'=>false,'error'=>'Subject not found']); 
        exit; 
    }

    // Ensure table section_subjects exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS section_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        section_id INT NOT NULL,
        course_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (section_id, course_id)
    )");

    // Register subject to section (if not exists)
    $chkSub = $pdo->prepare("SELECT id FROM section_subjects WHERE section_id = ? AND course_id = ?");
    $chkSub->execute([$sectionId, $subjectId]);
    if (!$chkSub->fetch()) {
        $insSub = $pdo->prepare("INSERT INTO section_subjects (section_id, course_id) VALUES (?, ?)");
        $insSub->execute([$sectionId, $subjectId]);
    }

    $result = [];
    if ($instructorIds !== null) {
        $service = new SubjectAssignmentService();
        $result = $service->assignInstructors($sectionId, $subjectId, $instructorIds);
    }

    echo json_encode([
        'success'=>true,
        'message'=>'Subject assigned/updated',
        'data'=> [
            'cleared_old_instructors' => $result['cleared'] ?? 0,
            'added_new_instructors' => $result['added'] ?? 0
        ]
    ]);

} catch (Throwable $e) {
    error_log('assign_subject_to_section error: '.$e->getMessage());
    http_response_code(500); 
    echo json_encode(['success'=>false,'error'=>'Server error: ' . $e->getMessage()]);
}
