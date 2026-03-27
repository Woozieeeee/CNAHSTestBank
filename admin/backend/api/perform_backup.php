<?php
// admin/backend/api/perform_backup.php

// Disable error display immediately to prevent HTML pollution in JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start output buffering to catch any potential stray output
ob_start();

try {
    // Correct paths relative to admin/backend/api/
    require_once __DIR__ . '/../../../auth/auth_middleware.php';
    require_once __DIR__ . '/../../../includes/csrf_helper.php';
    require_once __DIR__ . '/../../../config/database.php';
    require_once __DIR__ . '/../services/BackupService.php';

    // Clear buffer after includes (in case they had whitespace)
    ob_clean();

    // Ensure strictly JSON response
    header('Content-Type: application/json');

    // 1. Auth Check
    AuthMiddleware::requireRole(['admin', 'super_admin']);
    
    // 2. CSRF Check
    // Assuming POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    $input = json_decode(file_get_contents('php://input'), true);
    // If using standard form submit or fetch with JSON body
    // Check headers for CSRF token if not in body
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
        // Debug logging
        $debugFile = __DIR__ . '/../../logs/csrf_debug.log';
        $debugMsg = date('c') . " [Backup] CSRF Failed. Token received: '$csrf_token'. Session token: '" . ($_SESSION['csrf_token'] ?? 'null') . "'. Headers: " . json_encode(function_exists('getallheaders') ? getallheaders() : $_SERVER) . "\n";
        @file_put_contents($debugFile, $debugMsg, FILE_APPEND);
        
        throw new Exception("Invalid CSRF token");
    }

    // 3. Create Backup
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
    $backupResult = $backupService->createBackup('sql');
    
    // Format response data for UI
    // $backupResult is array ['success', 'filename', 'filepath', 'download_url']
    $filename = $backupResult['filename'];
    $filepath = $backupResult['filepath'];
    
    $fileData = [
        'filename' => $filename,
        'date' => date('Y-m-d H:i:s', filemtime($filepath)),
        'size' => formatSizeUnits(filesize($filepath)),
        'download_url' => $backupResult['download_url']
    ];
    
    echo json_encode([
        'success' => true, 
        'message' => 'Backup created successfully', 
        'file' => $fileData
    ]);

} catch (Throwable $e) {
    // Catch any output generated so far
    ob_end_clean();
    
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function formatSizeUnits($bytes) {
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        $bytes = $bytes . ' bytes';
    } elseif ($bytes == 1) {
        $bytes = $bytes . ' byte';
    } else {
        $bytes = '0 bytes';
    }
    return $bytes;
}
