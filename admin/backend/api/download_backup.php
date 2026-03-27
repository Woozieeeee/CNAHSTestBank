<?php
// admin/backend/api/download_backup.php

// Disable error display immediately
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start output buffering for error handling
ob_start();

try {
    // Correct paths relative to admin/backend/api/
    require_once __DIR__ . '/../../../auth/auth_middleware.php';

    // Clear buffer after includes
    ob_clean();

    // 1. Auth Check
    AuthMiddleware::requireRole(['admin', 'super_admin']);
    
    $file = $_GET['file'] ?? '';
    
    // Validate filename (prevent traversal)
    if (!$file || !preg_match('/^[a-zA-Z0-9_.-]+$/', $file)) {
        die('Invalid filename');
    }
    
    // Backups are stored in admin/backups (../../backups from api)
    $backupDir = __DIR__ . '/../../backups';
    $filepath = $backupDir . '/' . $file;
    
    if (!file_exists($filepath)) {
        http_response_code(404);
        die('File not found');
    }
    
    // 2. Serve File
    // Clean buffer before sending file
    if (ob_get_length()) ob_clean();
    
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.basename($filepath).'"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    
    readfile($filepath);
    exit;

} catch (Throwable $e) {
    // If error, clear buffer and return 500
    ob_end_clean();
    http_response_code(500);
    echo "Error: " . $e->getMessage();
}
