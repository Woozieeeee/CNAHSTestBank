<?php
// admin/backend/api/perform_annual_reset.php

// Disable error display immediately
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start output buffering
ob_start();

try {
    // Correct paths relative to admin/backend/api/
    require_once __DIR__ . '/../../../auth/auth_middleware.php';
    require_once __DIR__ . '/../../../includes/csrf_helper.php';
    require_once __DIR__ . '/../../../config/database.php';
    require_once __DIR__ . '/../services/BackupService.php';
    require_once __DIR__ . '/../services/AnnualResetService.php';

    // Clear buffer after includes
    ob_clean();

    // Ensure strictly JSON response
    header('Content-Type: application/json');

    // 1. Auth Check
    AuthMiddleware::requireRole(['admin', 'super_admin']);
    
    // 2. CSRF Check
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $csrf_token = $input['csrf_token'] ?? '';

    if (empty($csrf_token)) {
        // Try to get from headers
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $csrf_token = $headers['X-CSRF-Token'] ?? $headers['X-CSRF-TOKEN'] ?? $headers['x-csrf-token'] ?? '';
        
        // Fallback to $_SERVER (most reliable)
        if (empty($csrf_token)) {
            $csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
    }
    
    if (!verify_csrf_token($csrf_token)) {
        throw new Exception("Invalid CSRF token");
    }

    // 3. Perform Reset
    global $pdo;
    if (!isset($pdo)) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    $backupDir = __DIR__ . '/../../backups';
    $backupService = new BackupService($pdo, $backupDir);
    $resetService = new AnnualResetService($pdo, $backupService);

    // This returns an array of stats
    $stats = $resetService->performReset();
    
    echo json_encode(['success' => true, 'message' => 'Annual reset completed successfully', 'stats' => $stats]);

} catch (Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
