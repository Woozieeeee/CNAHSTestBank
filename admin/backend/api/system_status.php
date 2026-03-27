<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !isAdmin()) {
    handleError('Unauthorized access', 401);
}

try {
    $db = getDBConnection();
    
    // Get server load
    $load = sys_getloadavg();
    $serverLoad = round($load[0] * 100 / 4); // Assuming 4 CPU cores, adjust as needed
    
    // Get active users
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE last_activity >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
    ");
    $stmt->execute();
    $activeUsers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get storage usage
    $totalSpace = disk_total_space('/');
    $freeSpace = disk_free_space('/');
    $usedSpace = $totalSpace - $freeSpace;
    $storageUsage = round(($usedSpace / $totalSpace) * 100);
    
    // Prepare response
    $response = [
        'success' => true,
        'status' => [
            'serverLoad' => $serverLoad,
            'activeUsers' => $activeUsers,
            'storageUsage' => $storageUsage
        ]
    ];
    
    sendResponse($response);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    handleError('Database error occurred');
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    handleError('An error occurred');
} 