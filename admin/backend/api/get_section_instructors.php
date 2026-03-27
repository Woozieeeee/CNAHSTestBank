<?php
// admin/backend/api/get_section_instructors.php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../services/SubjectAssignmentService.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    AuthMiddleware::requireRole(['admin', 'super_admin']);
    
    $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
    $subjectId = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
    
    $service = new SubjectAssignmentService();
    $instructors = $service->getAssignedInstructors($sectionId, $subjectId);
    
    echo json_encode(['success' => true, 'data' => $instructors]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
