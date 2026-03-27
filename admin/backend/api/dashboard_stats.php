<?php
/**
 * Admin Dashboard Stats API
 * Returns key statistics for the admin dashboard and profile dropdown
 */

require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

// Check authentication
AuthMiddleware::requireRole(['admin', 'super_admin']);

try {
    // $pdo is already defined in the included config/database.php file
    
    // Safe counts (each query isolated)
    $totalUsers = 0;
    try { 
        // Align with Dashboard "System Status" -> "Users" count
        // Counts only currently active users
        $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(); 
    } catch (Throwable $e) {}
    
    $activeExams = 0;
    try { $activeExams = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'active' AND start_time <= NOW() AND end_time > NOW()")
        ->fetchColumn(); } catch (Throwable $e) {}
    
    $todayViolations = 0;
    try { $todayViolations = (int)$pdo->query("SELECT COUNT(*) FROM violations WHERE DATE(detected_at) = CURDATE()")
        ->fetchColumn(); } catch (Throwable $e) { $todayViolations = 0; }
    
    $activeStudents = 0;
    try { $activeStudents = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")
        ->fetchColumn(); } catch (Throwable $e) {}
    
    $activeFaculty = 0;
    try { $activeFaculty = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'faculty' AND status = 'active'")
        ->fetchColumn(); } catch (Throwable $e) {}
    
    $pendingApprovals = 0;
    try { $pendingApprovals = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")
        ->fetchColumn(); } catch (Throwable $e) {}

    // Get sections count
    $sectionsCount = 0;
    try { $sectionsCount = (int)$pdo->query("SELECT COUNT(*) FROM sections")->fetchColumn(); } catch (Throwable $e) { $sectionsCount = 0; }

    // Get subjects count (courses treated as subjects)
    $subjectsCount = 0;
    try { $subjectsCount = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn(); } catch (Throwable $e) { $subjectsCount = 0; }
    
    // Return the stats (always success; missing tables produce zeros)
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => [
            'totalUsers' => $totalUsers,
            'activeExams' => $activeExams,
            'todayViolations' => $todayViolations,
            'activeStudents' => $activeStudents,
            'activeFaculty' => $activeFaculty,
            'pendingApprovals' => $pendingApprovals,
            'sectionsCount' => $sectionsCount,
            'subjectsCount' => $subjectsCount,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Dashboard stats API error: " . $e->getMessage());
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch dashboard statistics',
        'error' => $e->getMessage()
    ]);
}
