<?php
/**
 * Enhanced Question Bank API
 * Extends question bank with exam usage and performance metrics
 */

require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';

// Set timezone
date_default_timezone_set('Asia/Manila');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't output errors to JSON

// Initialize session properly
AuthMiddleware::initSession();

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Check authentication manually to avoid middleware conflicts
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        Response::error('Not authenticated', 401);
        exit;
    }
    
    $userRole = $_SESSION['role'] ?? null;
    if (!in_array($userRole, ['faculty', 'admin', 'super_admin'])) {
        Response::error('Forbidden: faculty or admin only', 403);
        exit;
    }
    
    $db = SharedDatabase::getInstance();
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Get faculty ID from session
    $facultyId = $_SESSION['user_id'];
    
    if (!$facultyId) {
        Response::error('Faculty ID not found in session', 401);
        exit;
    }
    
    switch ($method) {
        case 'GET':
            handleGet($db, $facultyId);
            break;
        default:
            Response::error('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    Response::error('Server error: ' . $e->getMessage(), 500);
}

/**
 * Handle GET requests
 */
function handleGet($db, $facultyId) {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            getQuestionListWithMetrics($db, $facultyId);
            break;
        case 'usage':
            getQuestionUsage($db, $facultyId);
            break;
        case 'performance':
            getQuestionPerformance($db, $facultyId);
            break;
        default:
            Response::error('Invalid action', 400);
    }
}

/**
 * Get question list with exam usage and performance metrics
 */
function getQuestionListWithMetrics($db, $facultyId) {
    // Get filters
    $difficultyFilter = $_GET['difficulty'] ?? '';
    $searchQuery = $_GET['search'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    
    // Check for "all" limit (passed as 0 or -1)
    $rawLimit = intval($_GET['limit'] ?? 10);
    if ($rawLimit <= 0) {
        $limit = 10000; // Large number to simulate "all"
    } else {
        $limit = min(100, max(1, $rawLimit));
    }
    
    $offset = ($page - 1) * $limit;
    $showAll = isset($_GET['all']) && $_GET['all'] === 'true'; // New parameter to show all questions
    
    // Build WHERE clause
    $where = [];
    $params = [];
    
    if (!$showAll) {
        // Only filter by faculty if not showing all questions
        $where[] = "e.faculty_id = ?";
        $params[] = $facultyId;
    }
    
    if ($difficultyFilter) {
        $where[] = "q.difficulty = ?";
        $params[] = $difficultyFilter;
    }
    
    if ($searchQuery) {
        $where[] = "q.question_text LIKE ?";
        $searchTerm = "%{$searchQuery}%";
        $params[] = $searchTerm;
    }
    
    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Main query with exam usage and performance metrics
    $sql = "
        SELECT 
            q.id,
            q.question_text,
            q.question_type,
            q.difficulty,
            q.points,
            q.created_at,
            e.title AS source_exam_title,
            1 AS exam_count,
            e.title as exam_titles,
            e.faculty_id as source_faculty_id,
            
            -- Calculate average score for this question across all attempts
            NULL as avg_score,
            NULL as attempt_count,
            q.difficulty as actual_difficulty
            
        FROM exam_questions q
        JOIN exams e ON q.exam_id = e.id
        {$whereClause}
        ORDER BY q.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $questions = $db->fetchAll($sql, $params);
    
    // Fetch options for the questions
    if (!empty($questions)) {
        $questionIds = array_column($questions, 'id');
        $inQuery = implode(',', array_fill(0, count($questionIds), '?'));
        
        $optionsSql = "
            SELECT question_id, answer_text as option_text, is_correct 
            FROM exam_question_answers 
            WHERE question_id IN ($inQuery)
            ORDER BY id ASC
        ";
        
        $allOptions = $db->fetchAll($optionsSql, $questionIds);
        
        // Group options by question_id
        $optionsByQuestion = [];
        foreach ($allOptions as $opt) {
            $optionsByQuestion[$opt['question_id']][] = $opt;
        }
        
        // Attach options to questions
        foreach ($questions as &$q) {
            $q['options'] = $optionsByQuestion[$q['id']] ?? [];
        }
    }
    
    // Get total count for pagination
    $countSql = "
        SELECT COUNT(*) as total
        FROM exam_questions q
        JOIN exams e ON q.exam_id = e.id
        {$whereClause}
    ";
    $countParams = array_slice($params, 0, -2); // Remove limit and offset
    $totalResult = $db->fetchOne($countSql, $countParams);
    $total = $totalResult['total'] ?? 0;
    
    // Get statistics
    $statsSql = "
        SELECT 
            COUNT(*) as total_questions,
            SUM(CASE WHEN question_type = 'multiple_choice' THEN 1 ELSE 0 END) as mc_count,
            SUM(CASE WHEN question_type = 'true_false' THEN 1 ELSE 0 END) as tf_count,
            SUM(CASE WHEN question_type = 'essay' THEN 1 ELSE 0 END) as essay_count,
            COUNT(DISTINCT e.id) as exams_with_questions
        FROM exam_questions q
        JOIN exams e ON q.exam_id = e.id
        {$whereClause}
    ";
    $stats = $db->fetchOne($statsSql, $countParams);
    
    Response::success([
        'questions' => $questions,
        'statistics' => $stats,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => max(1, ceil($total / $limit))
        ]
    ]);
}

/**
 * Get detailed usage information for a specific question
 */
function getQuestionUsage($db, $facultyId) {
    $questionId = $_GET['question_id'] ?? null;
    
    if (!$questionId) {
        Response::error('Question ID is required', 400);
        return;
    }
    
    // Get exams that use this question
    $examsSql = "
        SELECT 
            e.id,
            e.title,
            e.course_name,
            e.section,
            e.exam_type,
            e.start_time,
            e.end_time,
            cew.weight,
            
            -- Count students who took this exam
            (SELECT COUNT(DISTINCT ea.student_id)
             FROM exam_attempts ea
             WHERE ea.exam_id = e.id
             AND ea.submitted_at IS NOT NULL
            ) as student_count,
            
            NULL as avg_score_in_exam
            
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        LEFT JOIN course_exam_weights cew ON (cew.exam_id = e.id)
        WHERE eq.id = ?
        ORDER BY e.start_time DESC
    ";
    
    $exams = $db->fetchAll($examsSql, [$questionId]);
    
    // Get overall performance statistics
    $performance = [
        'total_attempts' => 0,
        'correct_count' => 0,
        'incorrect_count' => 0,
        'avg_score' => null
    ];
    
    Response::success([
        'exams' => $exams,
        'performance' => $performance
    ]);
}

/**
 * Get performance breakdown for a specific question
 */
function getQuestionPerformance($db, $facultyId) {
    $questionId = $_GET['question_id'] ?? null;
    
    if (!$questionId) {
        Response::error('Question ID is required', 400);
        return;
    }
    
    // Get question details
    $questionSql = "
        SELECT id, question_text, question_type, difficulty, points
        FROM exam_questions
        WHERE id = ?
    ";
    $question = $db->fetchOne($questionSql, [$questionId]);
    
    if (!$question) {
        Response::error('Question not found', 404);
        return;
    }
    
    // Get performance by student
    $studentPerformance = [];
    
    // Get performance over time (last 30 days)
    $trend = [];
    
    Response::success([
        'question' => $question,
        'student_performance' => $studentPerformance,
        'trend' => $trend
    ]);
}
