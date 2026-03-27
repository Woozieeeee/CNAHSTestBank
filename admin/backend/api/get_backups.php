<?php
// admin/backend/api/get_backups.php

// Disable error display immediately to prevent HTML pollution in JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start output buffering to catch any potential stray output
ob_start();

try {
    // Correct paths relative to admin/backend/api/
    require_once __DIR__ . '/../../../auth/auth_middleware.php';
    require_once __DIR__ . '/../../../includes/csrf_helper.php';

    // Clear buffer after includes (in case they had whitespace)
    ob_clean();

    // Ensure strictly JSON response
    header('Content-Type: application/json');

    // 1. Auth Check
    AuthMiddleware::requireRole(['admin', 'super_admin']);
    
    // 2. Scan Directory
    // Backups are stored in admin/backups (../../backups from api)
    $backupDir = __DIR__ . '/../../backups';
    
    if (!is_dir($backupDir)) {
        // If directory doesn't exist, return empty list
        echo json_encode(['success' => true, 'backups' => []]);
        exit;
    }

    $files = scandir($backupDir);
    if ($files === false) {
        throw new Exception("Failed to scan backup directory.");
    }

    $backups = [];

    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || $file === '.htaccess') continue;
        
        $filepath = $backupDir . '/' . $file;
        if (is_file($filepath)) {
            $backups[] = [
                'filename' => $file,
                'date' => date('Y-m-d H:i:s', filemtime($filepath)),
                'size' => formatSizeUnits(filesize($filepath)),
                'download_url' => '/NewFolder/admin/backend/api/download_backup.php?file=' . urlencode($file)
            ];
        }
    }

    // Sort by date descending (newest first)
    usort($backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });

    echo json_encode(['success' => true, 'backups' => $backups]);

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
