<?php
// admin/backend/api/perform_restore.php
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';
require_once __DIR__ . '/../services/BackupService.php';

header('Content-Type: application/json');

try {
    // 1. Auth Check
    AuthMiddleware::requireRole(['admin', 'super_admin']);

    // 2. CSRF Check
    $data = json_decode(file_get_contents('php://input'), true);
    $csrf_token = $data['csrf_token'] ?? '';

    if (empty($csrf_token)) {
        // Try to get from headers
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $csrf_token = $headers['X-CSRF-Token'] ?? $headers['X-CSRF-TOKEN'] ?? $headers['x-csrf-token'] ?? '';
        
        // Fallback to $_SERVER
        if (empty($csrf_token)) {
            $csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
    }

    if (!verify_csrf_token($csrf_token)) {
        throw new Exception('Invalid CSRF token.');
    }

    if (empty($data['filename'])) {
        throw new Exception('Filename is required.');
    }

    $filename = $data['filename'];

    // 3. Setup Database & Service
    require_once __DIR__ . '/../../../config/database.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    $backupDir = __DIR__ . '/../../backups/';
    $backupService = new BackupService($pdo, $backupDir);
    
    // 4. Perform Restore
    $backupService->restoreBackup($filename);

    echo json_encode([
        'success' => true,
        'message' => 'System restored successfully. You may need to log in again.'
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
