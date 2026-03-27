<?php
// admin/backend/api/section_subjects.php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../services/SubjectAssignmentService.php';

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
    
    $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
    
    $service = new SubjectAssignmentService();
    $items = $service->getSectionSubjects($sectionId);

    echo json_encode([
        'success' => true, 
        'data' => $items, 
        'count' => count($items)
    ]);

} catch (Throwable $e) {
    error_log('section_subjects error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
