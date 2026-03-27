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
    
    // Get upcoming exams
    $stmt = $db->prepare("
        SELECT 
            e.exam_name as name,
            e.exam_date as date,
            CONCAT(e.duration, ' hours') as duration,
            COUNT(es.student_id) as students,
            CASE 
                WHEN e.exam_date > NOW() THEN 'Upcoming'
                WHEN e.exam_date <= NOW() AND e.end_time > NOW() THEN 'In Progress'
                ELSE 'Completed'
            END as status,
            CASE 
                WHEN e.exam_date > NOW() THEN 'warning'
                WHEN e.exam_date <= NOW() AND e.end_time > NOW() THEN 'info'
                ELSE 'success'
            END as statusColor
        FROM exams e
        LEFT JOIN exam_students es ON e.exam_id = es.exam_id
        WHERE e.exam_date >= CURDATE()
        GROUP BY e.exam_id
        ORDER BY e.exam_date ASC
        LIMIT 5
    ");
    $stmt->execute();
    $exams = $stmt->fetchAll();
    
    // Format dates
    foreach ($exams as &$exam) {
        $exam['date'] = formatDate($exam['date']);
    }
    
    // Prepare response
    $response = [
        'success' => true,
        'exams' => $exams
    ];
    
    sendResponse($response);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    handleError('Database error occurred');
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    handleError('An error occurred');
} 