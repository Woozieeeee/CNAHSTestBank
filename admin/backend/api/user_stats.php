<?php
session_start();

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');

// simple logger
function ustats_log(string $step, array $ctx = []): void {
    $line = date('c') . ' [user_stats] ' . $step . ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES);
    @file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/logs/admin_user_stats.log', $line . PHP_EOL, FILE_APPEND);
}

// Authorization: allow admin and super_admin
if (!isLoggedIn() || !(isAdmin() || isSuperAdmin())) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    $dbClass = new Database();
    $db = $dbClass->getConnection();

    // Compute counts
    // totalUsers: strictly active users (matching the Active Users tab filter)
    $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
    $activeStudents = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn();
    $facultyMembers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'faculty' AND status = 'active'")->fetchColumn();
    $pendingApproval = (int)$db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    // Currently online users (last 5 minutes window)
    $activeUsers = 0;
    try {
        $stmtAU = $db->prepare("SELECT COUNT(DISTINCT user_id) FROM active_sessions WHERE user_id IS NOT NULL AND last_activity >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        $stmtAU->execute();
        $activeUsers = (int)$stmtAU->fetchColumn();
    } catch (Throwable $eAU) {
        // Ignore if table not present yet
        $activeUsers = 0;
        ustats_log('active_users_query_failed', ['error' => $eAU->getMessage()]);
    }

    ustats_log('computed_stats', [
        'totalUsers' => $totalUsers,
        'activeStudents' => $activeStudents,
        'facultyMembers' => $facultyMembers,
        'pendingApproval' => $pendingApproval,
        'activeUsers' => $activeUsers
    ]);

    echo json_encode([
        'success' => true,
        'data' => [
            'totalUsers' => $totalUsers,
            'activeStudents' => $activeStudents,
            'facultyMembers' => $facultyMembers,
            'pendingApproval' => $pendingApproval,
            'activeUsers' => $activeUsers
        ]
    ]);
} catch (Throwable $e) {
    error_log('user_stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error computing stats']);
}
