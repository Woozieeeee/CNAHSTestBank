<?php
// admin/backend/api/unassign_instructor_from_section.php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../services/SubjectAssignmentService.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

header('Content-Type: application/json');

try {
    AuthMiddleware::requireRole(['admin', 'super_admin']);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }

    require_csrf();
    
    $input = json_decode(file_get_contents('php://input'), true);
    $sectionId = isset($input['section_id']) ? (int)$input['section_id'] : 0;
    $facultyId = isset($input['faculty_id']) ? (int)$input['faculty_id'] : 0;
    $subjectId = isset($input['subject_id']) ? (int)$input['subject_id'] : 0;
    
    if ($sectionId <= 0 || $facultyId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing section or faculty ID']);
        exit;
    }

    $service = new SubjectAssignmentService();
    // Note: The service strictly requires subjectId. If subjectId is 0, the legacy behavior
    // is not supported in the strict service, but we can handle it here if absolutely needed.
    // However, the frontend should now always pass subjectId.
    
    $rows = 0;
    if ($subjectId > 0) {
        $rows = $service->unassignInstructor($sectionId, $subjectId, $facultyId);
    } else {
        // Legacy fallback - discourage usage, but keep for safety
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("DELETE FROM section_faculty WHERE section_id = ? AND faculty_id = ?");
        $stmt->execute([$sectionId, $facultyId]);
        $rows = $stmt->rowCount();
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Instructor unassigned successfully',
        'rows_deleted' => $rows
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
