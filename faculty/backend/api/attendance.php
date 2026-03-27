<?php
/**
 * Faculty Attendance Reports API
 * View and manage student attendance records
 * 
 * @package Faculty
 * @version 1.0.0
 * @date 2025-10-12
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

// Start session
session_start();

// Load shared components
require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/lib/Helpers.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';

// Set headers
header('Content-Type: application/json');

// Authenticate user
AuthMiddleware::require(['faculty']);

// Get database instance
$db = Database::getInstance();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

try {
    $facultyId = $_SESSION['user_id'];
    
    switch ($method) {
        case 'GET':
            handleGet($db, $facultyId);
            break;
            
        case 'PUT':
            handlePut($db, $facultyId);
            break;
            
        default:
            Response::error('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    error_log("Attendance API Error: " . $e->getMessage());
    Response::serverError('An error occurred while processing your request', $e);
}

/**
 * GET: Retrieve attendance records
 * Query params:
 *   - course: Filter by course
 *   - exam_id: Filter by exam
 *   - student_id: Filter by student
 *   - status: Filter by status (present, absent, late, excused)
 *   - summary: Get attendance summary
 *   - export: Export format (csv, json)
 */
function handleGet($db, $facultyId) {
    $course = $_GET['course'] ?? null;
    $examId = $_GET['exam_id'] ?? null;
    $studentId = $_GET['student_id'] ?? null;
    $status = $_GET['status'] ?? null;
    $summary = isset($_GET['summary']);
    $export = $_GET['export'] ?? null;
    
    // Get attendance summary
    if ($summary) {
        $sql = "SELECT 
                    ea.course,
                    COUNT(DISTINCT ea.student_id) as total_students,
                    COUNT(DISTINCT ea.exam_id) as total_exams,
                    COUNT(*) as total_records,
                    SUM(CASE WHEN ea.status = 'present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN ea.status = 'late' THEN 1 ELSE 0 END) as late_count,
                    SUM(CASE WHEN ea.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN ea.status = 'excused' THEN 1 ELSE 0 END) as excused_count,
                    AVG(CASE WHEN ea.status IN ('present', 'late') THEN 100 ELSE 0 END) as attendance_rate
                FROM exam_attendance ea
                WHERE ea.faculty_id = ?";
        
        $params = [$facultyId];
        
        if ($course) {
            $sql .= " AND ea.course = ?";
            $params[] = $course;
        }
        
        $sql .= " GROUP BY ea.course ORDER BY ea.course";
        
        $summaryData = $db->fetchAll($sql, $params);
        
        foreach ($summaryData as &$item) {
            $item['attendance_rate'] = round(floatval($item['attendance_rate']), 2);
        }
        
        Response::success($summaryData, 'Attendance summary retrieved successfully');
    }
    
    // Build query
    $sql = "SELECT 
                ea.*,
                u.username,
                u.first_name,
                u.last_name,
                u.email,
                e.title as exam_title,
                e.start_time as exam_start_time,
                att.started_at as attempt_start_time,
                att.completed_at as attempt_completed_at,
                att.score as exam_score,
                att.status as attempt_status
            FROM exam_attendance ea
            INNER JOIN users u ON u.id = ea.student_id
            INNER JOIN exams e ON e.id = ea.exam_id
            LEFT JOIN exam_attempts att ON att.id = ea.attempt_id
            WHERE ea.faculty_id = ?";
    
    $params = [$facultyId];
    
    if ($course) {
        $sql .= " AND ea.course = ?";
        $params[] = $course;
    }
    
    if ($examId) {
        $sql .= " AND ea.exam_id = ?";
        $params[] = $examId;
    }
    
    if ($studentId) {
        $sql .= " AND ea.student_id = ?";
        $params[] = $studentId;
    }
    
    if ($status) {
        $sql .= " AND ea.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY ea.marked_at DESC";
    
    $records = $db->fetchAll($sql, $params);
    
    // Format dates
    foreach ($records as &$record) {
        $record['marked_at'] = Helpers::toManilaIso($record['marked_at']);
        $record['exam_start_time'] = Helpers::toManilaIso($record['exam_start_time']);
        $record['attempt_start_time'] = Helpers::toManilaIso($record['attempt_start_time']);
        $record['attempt_completed_at'] = Helpers::toManilaIso($record['attempt_completed_at']);
        $record['student_name'] = trim($record['first_name'] . ' ' . $record['last_name']);
    }
    
    // Export if requested
    if ($export === 'csv') {
        exportToCsv($records);
        return;
    }
    
    Response::success($records, 'Attendance records retrieved successfully', 200, [
        'total' => count($records)
    ]);
}

/**
 * PUT: Update attendance record (manual override)
 * Body: {attendance_id, status, remarks}
 */
function handlePut($db, $facultyId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $attendanceId = $input['attendance_id'] ?? null;
    $status = $input['status'] ?? null;
    $remarks = $input['remarks'] ?? null;
    
    if (!$attendanceId || !$status) {
        Response::error('attendance_id and status are required', 400);
    }
    
    // Validate status
    $validStatuses = ['present', 'absent', 'late', 'excused'];
    if (!in_array($status, $validStatuses)) {
        Response::error('Invalid status. Must be one of: ' . implode(', ', $validStatuses), 400);
    }
    
    // Verify attendance belongs to faculty
    $attendance = $db->fetchOne(
        "SELECT * FROM exam_attendance WHERE id = ? AND faculty_id = ?",
        [$attendanceId, $facultyId]
    );
    
    if (!$attendance) {
        Response::error('Attendance record not found or access denied', 404);
    }
    
    // Update attendance
    $db->beginTransaction();
    
    try {
        $db->update(
            'exam_attendance',
            [
                'status' => $status,
                'remarks' => $remarks
            ],
            'id = ?',
            [$attendanceId]
        );
        
        // Log action
        $db->insert('audit_logs', [
            'user_id' => $facultyId,
            'action' => 'update_attendance',
            'target_type' => 'attendance',
            'target_id' => $attendanceId,
            'details' => json_encode([
                'student_id' => $attendance['student_id'],
                'exam_id' => $attendance['exam_id'],
                'old_status' => $attendance['status'],
                'new_status' => $status,
                'remarks' => $remarks
            ])
        ]);
        
        $db->commit();
        
        // Get updated record
        $updated = $db->fetchOne(
            "SELECT ea.*, u.first_name, u.last_name, e.title as exam_title
             FROM exam_attendance ea
             INNER JOIN users u ON u.id = ea.student_id
             INNER JOIN exams e ON e.id = ea.exam_id
             WHERE ea.id = ?",
            [$attendanceId]
        );
        
        Response::success($updated, 'Attendance record updated successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Export attendance to CSV
 */
function exportToCsv($records) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 support
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($output, [
        'Student ID',
        'Student Name',
        'Email',
        'Course',
        'Exam',
        'Status',
        'Was Late',
        'Minutes Late',
        'Marked At',
        'Exam Start Time',
        'Attempt Start Time',
        'Exam Score',
        'Remarks'
    ]);
    
    // Data
    foreach ($records as $record) {
        fputcsv($output, [
            $record['student_id'],
            $record['student_name'],
            $record['email'],
            $record['course'],
            $record['exam_title'],
            $record['status'],
            $record['was_late'] ? 'Yes' : 'No',
            $record['minutes_late'],
            $record['marked_at'],
            $record['exam_start_time'],
            $record['attempt_start_time'],
            $record['exam_score'],
            $record['remarks']
        ]);
    }
    
    fclose($output);
    exit;
}
