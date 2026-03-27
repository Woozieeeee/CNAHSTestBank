<?php
/**
 * Student Grade Viewing API
 * View own computed grades and grade breakdown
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
    error_log("My Grades API Error: " . $e->getMessage());
    Response::serverError('An error occurred while processing your request', $e);
}

/**
 * GET: Retrieve student's grades
 * Query params:
 *   - course: Filter by course
 *   - faculty_id: Filter by faculty
 *   - breakdown: Include exam breakdown
 */
function handleGet($db, $studentId) {
    $course = $_GET['course'] ?? null;
    $facultyId = $_GET['faculty_id'] ?? null;
    $includeBreakdown = isset($_GET['breakdown']);
    
    // Build query
    $sql = "SELECT 
                ccg.*,
                u.first_name as faculty_first_name,
                u.last_name as faculty_last_name,
                u.email as faculty_email
            FROM computed_course_grades ccg
            INNER JOIN users u ON u.id = ccg.faculty_id
            WHERE ccg.student_id = ?";
    
    $params = [$studentId];
    
    if ($course) {
        $sql .= " AND ccg.course = ?";
        $params[] = $course;
    }
    
    if ($facultyId) {
        $sql .= " AND ccg.faculty_id = ?";
        $params[] = $facultyId;
    }
    
    $sql .= " ORDER BY ccg.course, ccg.last_computed DESC";
    
    $grades = $db->fetchAll($sql, $params);
    
    // Format and add breakdown
    foreach ($grades as &$grade) {
        $grade['weighted_score'] = floatval($grade['weighted_score']);
        $grade['total_weight'] = floatval($grade['total_weight']);
        $grade['final_grade'] = floatval($grade['final_grade']);
        $grade['completion_rate'] = floatval($grade['completion_rate']);
        $grade['last_computed'] = Helpers::toManilaIso($grade['last_computed']);
        $grade['faculty_name'] = trim($grade['faculty_first_name'] . ' ' . $grade['faculty_last_name']);
        
        // Add breakdown if requested
        if ($includeBreakdown) {
            $grade['exam_breakdown'] = getExamBreakdown($db, $studentId, $grade['course'], $grade['faculty_id']);
        }
        
        // Remove individual name fields
        unset($grade['faculty_first_name'], $grade['faculty_last_name']);
    }
    
    Response::success($grades, 'Grades retrieved successfully', 200, [
        'total' => count($grades)
    ]);
}

/**
 * Get exam breakdown for a course
 */
function getExamBreakdown($db, $studentId, $course, $facultyId) {
    $sql = "SELECT 
                e.id as exam_id,
                e.title as exam_title,
                e.total_questions,
                cew.weight,
                cew.category,
                ea.score,
                ea.status as attempt_status,
                ea.completed_at,
                (ea.score / e.total_questions * 100) as percentage_score,
                ((ea.score / e.total_questions * 100) * (cew.weight / 100)) as weighted_contribution
            FROM course_exam_weights cew
            INNER JOIN exams e ON e.id = cew.exam_id
            LEFT JOIN exam_attempts ea ON ea.exam_id = e.id 
                AND ea.student_id = ? 
                AND ea.status = 'completed'
            WHERE cew.faculty_id = ? 
                AND cew.course = ?
            ORDER BY cew.category, e.start_time";
    
    $breakdown = $db->fetchAll($sql, [$studentId, $facultyId, $course]);
    
    foreach ($breakdown as &$item) {
        $item['weight'] = floatval($item['weight']);
        $item['percentage_score'] = $item['score'] ? floatval($item['percentage_score']) : null;
        $item['weighted_contribution'] = $item['score'] ? floatval($item['weighted_contribution']) : null;
        $item['completed_at'] = Helpers::toManilaIso($item['completed_at']);
        $item['is_completed'] = $item['attempt_status'] === 'completed';
    }
    
    return $breakdown;
}
