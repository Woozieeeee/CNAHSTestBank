<?php
/**
 * Faculty Exam Weight Management API
 * Allows faculty to set and manage exam weights for grade computation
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
require_once __DIR__ . '/../../../shared/lib/Validator.php';
require_once __DIR__ . '/../../../shared/lib/Permissions.php';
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
            
        case 'POST':
            handlePost($db, $facultyId);
            break;
            
        case 'PUT':
            handlePut($db, $facultyId);
            break;
            
        case 'DELETE':
            handleDelete($db, $facultyId);
            break;
            
        default:
            Response::error('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    error_log("Exam Weights API Error: " . $e->getMessage());
    Response::serverError('An error occurred while processing your request', $e);
}

/**
 * GET: Retrieve exam weights
 * Query params:
 *   - course: Filter by course name
 *   - exam_id: Get weight for specific exam
 *   - summary: Get weight summary by course
 */
function handleGet($db, $facultyId) {
    $course = $_GET['course'] ?? null;
    $examId = $_GET['exam_id'] ?? null;
    $summary = isset($_GET['summary']);
    
    // Get weight summary by course
    if ($summary) {
        $sql = "SELECT 
                    cew.course,
                    COUNT(DISTINCT cew.exam_id) as total_exams,
                    SUM(cew.weight) as total_weight,
                    GROUP_CONCAT(
                        CONCAT(e.title, ':', cew.weight, '%') 
                        ORDER BY cew.category, e.title 
                        SEPARATOR '|'
                    ) as weight_breakdown
                FROM course_exam_weights cew
                INNER JOIN exams e ON e.id = cew.exam_id
                WHERE cew.faculty_id = ?";
        
        $params = [$facultyId];
        
        if ($course) {
            $sql .= " AND cew.course = ?";
            $params[] = $course;
        }
        
        $sql .= " GROUP BY cew.course ORDER BY cew.course";
        
        $summary = $db->fetchAll($sql, $params);
        
        // Format breakdown
        foreach ($summary as &$item) {
            if ($item['weight_breakdown']) {
                $breakdown = [];
                $items = explode('|', $item['weight_breakdown']);
                foreach ($items as $i) {
                    list($title, $weight) = explode(':', $i);
                    $breakdown[] = [
                        'title' => $title,
                        'weight' => floatval($weight)
                    ];
                }
                $item['exams'] = $breakdown;
                unset($item['weight_breakdown']);
            }
            
            $item['total_weight'] = floatval($item['total_weight']);
            $item['is_complete'] = $item['total_weight'] == 100.00;
            $item['remaining'] = 100.00 - $item['total_weight'];
        }
        
        Response::success($summary, 'Weight summary retrieved successfully');
    }
    
    // Get weight for specific exam
    if ($examId) {
        $sql = "SELECT 
                    cew.*,
                    e.title as exam_title,
                    e.course as exam_course,
                    e.status as exam_status
                FROM course_exam_weights cew
                INNER JOIN exams e ON e.id = cew.exam_id
                WHERE cew.faculty_id = ? AND cew.exam_id = ?";
        
        $weight = $db->fetchOne($sql, [$facultyId, $examId]);
        
        if (!$weight) {
            Response::error('Weight not found for this exam', 404);
        }
        
        $weight['weight'] = floatval($weight['weight']);
        
        Response::success($weight, 'Exam weight retrieved successfully');
    }
    
    // Get all weights for a course
    if ($course) {
        $sql = "SELECT 
                    cew.*,
                    e.title as exam_title,
                    e.status as exam_status,
                    e.start_time,
                    e.total_questions
                FROM course_exam_weights cew
                INNER JOIN exams e ON e.id = cew.exam_id
                WHERE cew.faculty_id = ? AND cew.course = ?
                ORDER BY cew.category, e.start_time DESC";
        
        $weights = $db->fetchAll($sql, [$facultyId, $course]);
        
        // Calculate totals
        $totalWeight = 0;
        foreach ($weights as &$w) {
            $w['weight'] = floatval($w['weight']);
            $totalWeight += $w['weight'];
        }
        
        $data = [
            'course' => $course,
            'weights' => $weights,
            'total_weight' => $totalWeight,
            'is_complete' => $totalWeight == 100.00,
            'remaining' => 100.00 - $totalWeight
        ];
        
        Response::success($data, 'Course weights retrieved successfully');
    }
    
    // Get all courses with weights
    $sql = "SELECT DISTINCT course 
            FROM course_exam_weights 
            WHERE faculty_id = ? 
            ORDER BY course";
    
    $courses = $db->fetchAll($sql, [$facultyId]);
    
    Response::success($courses, 'Courses retrieved successfully');
}

/**
 * POST: Set exam weight
 * Body: {exam_id, course, weight, category}
 */
function handlePost($db, $facultyId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate input
    $validator = new Validator($input);
    $validator->required('exam_id', 'Exam ID')
              ->required('course', 'Course')
              ->required('weight', 'Weight')
              ->numeric('weight', 'Weight')
              ->required('category', 'Category')
              ->in('category', ['quiz', 'midterm', 'final', 'project', 'assignment'], 'Category');
    
    if ($validator->fails()) {
        Response::validationError($validator->errors(), 'Validation failed');
    }
    
    $examId = $input['exam_id'];
    $course = $input['course'];
    $weight = floatval($input['weight']);
    $category = $input['category'];
    
    // Validate weight range
    if ($weight < 0 || $weight > 100) {
        Response::error('Weight must be between 0 and 100', 400);
    }
    
    // Verify exam exists and belongs to faculty
    $exam = $db->fetchOne(
        "SELECT id, title, course, created_by_id 
         FROM exams 
         WHERE id = ? AND course = ?",
        [$examId, $course]
    );
    
    if (!$exam) {
        Response::error('Exam not found or does not belong to this course', 404);
    }
    
    // Check if faculty owns the exam (optional - can be relaxed for course coordinators)
    if ($exam['created_by_id'] && $exam['created_by_id'] != $facultyId) {
        // Allow but log warning
        error_log("Faculty {$facultyId} setting weight for exam {$examId} created by {$exam['created_by_id']}");
    }
    
    // Check if weight already exists
    $existing = $db->fetchOne(
        "SELECT id FROM course_exam_weights 
         WHERE faculty_id = ? AND course = ? AND exam_id = ?",
        [$facultyId, $course, $examId]
    );
    
    if ($existing) {
        Response::error('Weight already exists for this exam. Use PUT to update.', 409);
    }
    
    // Calculate current total weight
    $currentTotal = $db->fetchOne(
        "SELECT COALESCE(SUM(weight), 0) as total 
         FROM course_exam_weights 
         WHERE faculty_id = ? AND course = ?",
        [$facultyId, $course]
    );
    
    $newTotal = floatval($currentTotal['total']) + $weight;
    
    if ($newTotal > 100) {
        Response::error(
            "Total weight would exceed 100% (current: {$currentTotal['total']}%, adding: {$weight}%, total: {$newTotal}%)",
            400
        );
    }
    
    // Insert weight
    $db->beginTransaction();
    
    try {
        $weightId = $db->insert('course_exam_weights', [
            'faculty_id' => $facultyId,
            'course' => $course,
            'exam_id' => $examId,
            'weight' => $weight,
            'category' => $category
        ]);
        
        // Log action
        $db->insert('audit_logs', [
            'user_id' => $facultyId,
            'action' => 'set_exam_weight',
            'target_type' => 'exam_weight',
            'target_id' => $weightId,
            'details' => json_encode([
                'exam_id' => $examId,
                'course' => $course,
                'weight' => $weight,
                'category' => $category
            ])
        ]);
        
        $db->commit();
        
        // Get created weight
        $created = $db->fetchOne(
            "SELECT cew.*, e.title as exam_title 
             FROM course_exam_weights cew
             INNER JOIN exams e ON e.id = cew.exam_id
             WHERE cew.id = ?",
            [$weightId]
        );
        
        Response::success($created, 'Exam weight set successfully', 201, [
            'new_total' => $newTotal,
            'remaining' => 100 - $newTotal
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * PUT: Update exam weight
 * Body: {exam_id, course, weight, category}
 */
function handlePut($db, $facultyId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate input
    $validator = new Validator($input);
    $validator->required('exam_id', 'Exam ID')
              ->required('course', 'Course')
              ->required('weight', 'Weight')
              ->numeric('weight', 'Weight')
              ->required('category', 'Category')
              ->in('category', ['quiz', 'midterm', 'final', 'project', 'assignment'], 'Category');
    
    if ($validator->fails()) {
        Response::validationError($validator->errors(), 'Validation failed');
    }
    
    $examId = $input['exam_id'];
    $course = $input['course'];
    $weight = floatval($input['weight']);
    $category = $input['category'];
    
    // Validate weight range
    if ($weight < 0 || $weight > 100) {
        Response::error('Weight must be between 0 and 100', 400);
    }
    
    // Get existing weight
    $existing = $db->fetchOne(
        "SELECT * FROM course_exam_weights 
         WHERE faculty_id = ? AND course = ? AND exam_id = ?",
        [$facultyId, $course, $examId]
    );
    
    if (!$existing) {
        Response::error('Weight not found. Use POST to create.', 404);
    }
    
    $oldWeight = floatval($existing['weight']);
    
    // Calculate new total weight
    $currentTotal = $db->fetchOne(
        "SELECT COALESCE(SUM(weight), 0) as total 
         FROM course_exam_weights 
         WHERE faculty_id = ? AND course = ? AND exam_id != ?",
        [$facultyId, $course, $examId]
    );
    
    $newTotal = floatval($currentTotal['total']) + $weight;
    
    if ($newTotal > 100) {
        Response::error(
            "Total weight would exceed 100% (other exams: {$currentTotal['total']}%, new weight: {$weight}%, total: {$newTotal}%)",
            400
        );
    }
    
    // Update weight
    $db->beginTransaction();
    
    try {
        $db->update(
            'course_exam_weights',
            [
                'weight' => $weight,
                'category' => $category
            ],
            'id = ?',
            [$existing['id']]
        );
        
        // Log action
        $db->insert('audit_logs', [
            'user_id' => $facultyId,
            'action' => 'update_exam_weight',
            'target_type' => 'exam_weight',
            'target_id' => $existing['id'],
            'details' => json_encode([
                'exam_id' => $examId,
                'course' => $course,
                'old_weight' => $oldWeight,
                'new_weight' => $weight,
                'old_category' => $existing['category'],
                'new_category' => $category
            ])
        ]);
        
        // Trigger grade recomputation for all students in this course
        $students = $db->fetchAll(
            "SELECT DISTINCT ea.student_id 
             FROM exam_attempts ea
             INNER JOIN exams e ON e.id = ea.exam_id
             WHERE e.course = ? AND ea.status = 'completed'",
            [$course]
        );
        
        foreach ($students as $student) {
            $db->getConnection()->exec(
                "CALL compute_course_grade({$student['student_id']}, '{$course}', {$facultyId})"
            );
        }
        
        $db->commit();
        
        // Get updated weight
        $updated = $db->fetchOne(
            "SELECT cew.*, e.title as exam_title 
             FROM course_exam_weights cew
             INNER JOIN exams e ON e.id = cew.exam_id
             WHERE cew.id = ?",
            [$existing['id']]
        );
        
        Response::success($updated, 'Exam weight updated successfully', 200, [
            'new_total' => $newTotal,
            'remaining' => 100 - $newTotal,
            'students_recomputed' => count($students)
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * DELETE: Remove exam weight
 * Query params: exam_id, course
 */
function handleDelete($db, $facultyId) {
    $examId = $_GET['exam_id'] ?? null;
    $course = $_GET['course'] ?? null;
    
    if (!$examId || !$course) {
        Response::error('exam_id and course are required', 400);
    }
    
    // Get existing weight
    $existing = $db->fetchOne(
        "SELECT * FROM course_exam_weights 
         WHERE faculty_id = ? AND course = ? AND exam_id = ?",
        [$facultyId, $course, $examId]
    );
    
    if (!$existing) {
        Response::error('Weight not found', 404);
    }
    
    // Delete weight
    $db->beginTransaction();
    
    try {
        $db->delete(
            'course_exam_weights',
            'id = ?',
            [$existing['id']]
        );
        
        // Log action
        $db->insert('audit_logs', [
            'user_id' => $facultyId,
            'action' => 'delete_exam_weight',
            'target_type' => 'exam_weight',
            'target_id' => $existing['id'],
            'details' => json_encode([
                'exam_id' => $examId,
                'course' => $course,
                'weight' => $existing['weight'],
                'category' => $existing['category']
            ])
        ]);
        
        // Trigger grade recomputation for all students in this course
        $students = $db->fetchAll(
            "SELECT DISTINCT ea.student_id 
             FROM exam_attempts ea
             INNER JOIN exams e ON e.id = ea.exam_id
             WHERE e.course = ? AND ea.status = 'completed'",
            [$course]
        );
        
        foreach ($students as $student) {
            $db->getConnection()->exec(
                "CALL compute_course_grade({$student['student_id']}, '{$course}', {$facultyId})"
            );
        }
        
        $db->commit();
        
        // Calculate new total
        $newTotal = $db->fetchOne(
            "SELECT COALESCE(SUM(weight), 0) as total 
             FROM course_exam_weights 
             WHERE faculty_id = ? AND course = ?",
            [$facultyId, $course]
        );
        
        Response::success(null, 'Exam weight deleted successfully', 200, [
            'new_total' => floatval($newTotal['total']),
            'remaining' => 100 - floatval($newTotal['total']),
            'students_recomputed' => count($students)
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}
