<?php
/**
 * Student Attendance Viewing API
 * View own attendance records
 * 
 * @package Student
 * @version 1.0.0
 * @date 2025-10-12
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

// Session handled by auth_middleware

// Load shared components
require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/lib/Helpers.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';

// Set headers
header('Content-Type: application/json');

// Authenticate user
AuthMiddleware::require(['student']);

// Get database instance
$db = Database::getInstance();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

try {
    $studentId = $_SESSION['user_id'];
    
    if ($method === 'GET') {
        handleGet($db, $studentId);
    } else {
        Response::error('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    error_log("My Attendance API Error: " . $e->getMessage());
    Response::serverError('An error occurred while processing your request', $e);
}

/**
 * GET: Retrieve student's attendance records
 * Query params:
 *   - course: Filter by course
 *   - exam_id: Filter by exam
 *   - summary: Get attendance summary
 */
function handleGet($db, $studentId) {
    $course = $_GET['course'] ?? null;
    $examId = $_GET['exam_id'] ?? null;
    $summary = isset($_GET['summary']);
    
    // Get attendance summary
    if ($summary) {
        $sql = "SELECT 
                    ea.course,
                    COUNT(*) as total_records,
                    SUM(CASE WHEN ea.status = 'present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN ea.status = 'late' THEN 1 ELSE 0 END) as late_count,
                    SUM(CASE WHEN ea.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN ea.status = 'excused' THEN 1 ELSE 0 END) as excused_count,
                    AVG(CASE WHEN ea.status IN ('present', 'late') THEN 100 ELSE 0 END) as attendance_rate,
                    AVG(ea.minutes_late) as avg_minutes_late
                FROM exam_attendance ea
                WHERE ea.student_id = ?";
        
        $params = [$studentId];
        
        if ($course) {
            $sql .= " AND ea.course = ?";
            $params[] = $course;
        }
        
        $sql .= " GROUP BY ea.course ORDER BY ea.course";
        
        $summaryData = $db->fetchAll($sql, $params);
        
        foreach ($summaryData as &$item) {
            $item['attendance_rate'] = round(floatval($item['attendance_rate']), 2);
            $item['avg_minutes_late'] = round(floatval($item['avg_minutes_late']), 2);
        }
        
        Response::success($summaryData, 'Attendance summary retrieved successfully');
    }
    
    // Build query for detailed records
    $sql = "SELECT 
                ea.*,
                e.title as exam_title,
                e.start_time as exam_start_time,
                e.total_questions,
                att.started_at as attempt_start_time,
                att.completed_at as attempt_completed_at,
                att.score as exam_score,
                u.first_name as faculty_first_name,
                u.last_name as faculty_last_name
            FROM exam_attendance ea
            INNER JOIN exams e ON e.id = ea.exam_id
            LEFT JOIN exam_attempts att ON att.id = ea.attempt_id
            LEFT JOIN users u ON u.id = ea.faculty_id
            WHERE ea.student_id = ?";
    
    $params = [$studentId];
    
    if ($course) {
        $sql .= " AND ea.course = ?";
        $params[] = $course;
    }
    
    if ($examId) {
        $sql .= " AND ea.exam_id = ?";
        $params[] = $examId;
    }
    
    $sql .= " ORDER BY ea.marked_at DESC";
    
    $records = $db->fetchAll($sql, $params);
    
    // Format dates and add computed fields
    foreach ($records as &$record) {
        $record['marked_at'] = Helpers::toManilaIso($record['marked_at']);
        $record['exam_start_time'] = Helpers::toManilaIso($record['exam_start_time']);
        $record['attempt_start_time'] = Helpers::toManilaIso($record['attempt_start_time']);
        $record['attempt_completed_at'] = Helpers::toManilaIso($record['attempt_completed_at']);
        $record['faculty_name'] = trim($record['faculty_first_name'] . ' ' . $record['faculty_last_name']);
        
        // Calculate percentage score
        if ($record['exam_score'] !== null && $record['total_questions'] > 0) {
            $record['percentage_score'] = round(($record['exam_score'] / $record['total_questions']) * 100, 2);
        } else {
            $record['percentage_score'] = null;
        }
        
        // Remove individual name fields
        unset($record['faculty_first_name'], $record['faculty_last_name']);
    }
    
    Response::success($records, 'Attendance records retrieved successfully', 200, [
        'total' => count($records)
    ]);
}
