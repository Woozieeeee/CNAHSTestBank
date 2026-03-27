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
    
    // Get recent activities from various tables
    $activities = [];
    
    // Get recent student registrations
    $stmt = $db->prepare("
        SELECT 
            'user-plus' as icon,
            'primary' as iconColor,
            CONCAT(first_name, ' ', last_name) as title,
            'registered for the upcoming exam' as description,
            created_at
        FROM users 
        WHERE role = 'student' 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $activities = array_merge($activities, $stmt->fetchAll());
    
    // Get recent exam violations
    $stmt = $db->prepare("
        SELECT 
            'exclamation-triangle' as icon,
            'warning' as iconColor,
            'Exam Violation Reported' as title,
            CONCAT('Violation type: ', violation_type) as description,
            created_at
        FROM violations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $activities = array_merge($activities, $stmt->fetchAll());
    
    // Get recent exam completions
    $stmt = $db->prepare("
        SELECT 
            'check-circle' as icon,
            'success' as iconColor,
            'Exam Completed' as title,
            CONCAT(exam_name, ' completed by ', student_count, ' students') as description,
            completed_at as created_at
        FROM exam_completions 
        WHERE completed_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY completed_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $activities = array_merge($activities, $stmt->fetchAll());
    
    // Sort all activities by date
    usort($activities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Take only the 5 most recent activities
    $activities = array_slice($activities, 0, 5);
    
    // Add time ago to each activity
    foreach ($activities as &$activity) {
        $activity['timeAgo'] = getTimeAgo($activity['created_at']);
    }
    
    // Prepare response
    $response = [
        'success' => true,
        'activities' => $activities
    ];
    
    sendResponse($response);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    handleError('Database error occurred');
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    handleError('An error occurred');
} 