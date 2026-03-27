<?php
/**
 * Questions API
 * Manages question bank operations with proper database integration
 */

require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';

// Set timezone
date_default_timezone_set('Asia/Manila');

// Disable error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

// Initialize session properly first
AuthMiddleware::initSession();

// Set JSON header and handle CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    
    // Debug session info
    $logMsg = date('Y-m-d H:i:s') . " - Session data: " . print_r($_SESSION, true) . "\n";
    file_put_contents(__DIR__ . '/../../../debug_log.txt', $logMsg, FILE_APPEND);
    
    // Check if user is authenticated
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        error_log('questions.php: No authenticated user found. Session keys: ' . implode(', ', array_keys($_SESSION)));
        Response::error('Not authenticated', 401);
        exit;
    }
    
    // Check role
    $userRole = $_SESSION['role'] ?? null;
    if (!in_array($userRole, ['faculty', 'admin'])) {
        error_log('questions.php: User role ' . $userRole . ' not authorized');
        Response::error('Forbidden: faculty or admin only', 403);
        exit;
    }
    
    $db = SharedDatabase::getInstance();
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Get faculty ID from session
    $facultyId = $_SESSION['user_id'];
    error_log('questions.php: Faculty ID from session: ' . $facultyId);
    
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
        case 'PATCH':
            handlePatch($db, $facultyId);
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
            getQuestionsList($db, $facultyId);
            break;
        case 'details':
            getQuestionDetails($db, $facultyId);
            break;
        case 'statistics':
            getStatistics($db, $facultyId);
            break;
        case 'random':
            getRandomQuestions($db, $facultyId);
            break;
        case 'exams_using_questions':
            getExamsUsingQuestions($db, $facultyId);
            break;
        default:
            Response::error('Invalid action', 400);
    }
}

/**
 * Get questions list with filters and metrics
 */
function getQuestionsList($db, $facultyId) {
    // Helper to detect column existence (caches result per request)
    static $columnCache = [];
    $columnExists = function($table, $column) use ($db, &$columnCache) {
        $cacheKey = $table . '.' . $column;
        if (array_key_exists($cacheKey, $columnCache)) {
            return $columnCache[$cacheKey];
        }
        try {
            $res = $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]);
            $columnCache[$cacheKey] = $res ? true : false;
        } catch (Exception $_) {
            // If SHOW COLUMNS fails, assume column does not exist
            $columnCache[$cacheKey] = false;
        }
        return $columnCache[$cacheKey];
    };

    // Helper to detect table existence
    $tableExists = function($table) use ($db) {
        try {
            $res = $db->fetchOne("SHOW TABLES LIKE '{$table}'");
            return $res ? true : false;
        } catch (Exception $_) {
            return false;
        }
    };

    $hasCourseName = $columnExists('exams', 'course_name');
    $hasCourseCol  = $columnExists('exams', 'course');
    $hasSection    = $columnExists('exams', 'section');
    $hasCoursesTable = $tableExists('courses');

    // Get filters
    $examFilter = $_GET['exam_id'] ?? '';
    $typeFilter = $_GET['type'] ?? '';
    $difficultyFilter = $_GET['difficulty'] ?? '';
    $performanceFilter = $_GET['performance'] ?? '';
    $searchQuery = $_GET['search'] ?? '';
    $courseFilter = $_GET['course_name'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    
    // Check for "all" limit (passed as 0 or -1)
    $rawLimit = intval($_GET['limit'] ?? 10);
    if ($rawLimit <= 0) {
        $limit = 10000; // Large number to simulate "all"
    } else {
        $limit = min(100, max(1, $rawLimit));
    }
    
    $offset = ($page - 1) * $limit;
    
    // Build SELECT clause dynamically
    $select = [
        'eq.id',
        'eq.exam_id',
        'eq.question_text',
        'eq.question_type',
        'eq.points',
        'eq.difficulty',
        'eq.created_at',
        'e.title as exam_title',
        "CONCAT(u.first_name, ' ', u.last_name) as uploader_name"
    ];
    if ($hasCoursesTable) {
        $parts = ["c.course_name"];
        if ($hasCourseCol) $parts[] = "e.course";
        if ($hasCourseName) $parts[] = "e.course_name";
        $parts[] = "''"; // Fallback to empty string
        
        $coalesce = "COALESCE(" . implode(", ", $parts) . ")";
        $select[] = "{$coalesce} as course_name";
    } else if ($hasCourseName && $hasCourseCol) {
        $select[] = "COALESCE(NULLIF(e.course_name,''), NULLIF(e.course,'')) AS course_name";
    } else if ($hasCourseName) {
        $select[] = 'e.course_name';
    } else if ($hasCourseCol) {
        $select[] = 'e.course AS course_name';
    } else {
        $select[] = "'' AS course_name";
    }
    if ($hasSection) {
        $select[] = 'e.section';
    }

    // Build metrics subqueries safely based on available tables/columns
    $hasResponsesTable = $tableExists('exam_student_responses');
    $hasAnswersTable   = $tableExists('exam_question_answers');
    $hasExamAnswers    = $tableExists('exam_answers');
    
    $respHasQuestionId = $hasResponsesTable && $columnExists('exam_student_responses', 'question_id');
    $respHasIsCorrect  = $hasResponsesTable && $columnExists('exam_student_responses', 'is_correct');
    $respHasAnswerId   = $hasResponsesTable && $columnExists('exam_student_responses', 'answer_id');
    $ansHasIsCorrect   = $hasAnswersTable && $columnExists('exam_question_answers', 'is_correct');
    
    $eaHasQuestionId   = $hasExamAnswers && $columnExists('exam_answers', 'question_id');
    $eaHasIsCorrect    = $hasExamAnswers && $columnExists('exam_answers', 'is_correct');

    $attemptExpr = '0';
    $avgExpr     = 'NULL';
    $correctExpr = '0';

    if ($eaHasQuestionId && $eaHasIsCorrect) {
        // Priority: exam_answers table (newer schema)
        $attemptExpr = "(SELECT COUNT(*) FROM exam_answers ea WHERE ea.question_id = eq.id)";
        $avgExpr     = "(SELECT AVG(CASE WHEN ea.is_correct = 1 THEN 100 ELSE 0 END) FROM exam_answers ea WHERE ea.question_id = eq.id AND ea.is_correct IS NOT NULL)";
        $correctExpr = "(SELECT COUNT(*) FROM exam_answers ea WHERE ea.question_id = eq.id AND ea.is_correct = 1)";
    } else if ($respHasIsCorrect) {
        // Compute correctness directly from responses if is_correct exists
        $attemptExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id)";
        $avgExpr     = "(SELECT AVG(CASE WHEN r.is_correct = 1 THEN 100 ELSE 0 END) FROM exam_student_responses r WHERE r.question_id = eq.id AND r.is_correct IS NOT NULL)";
        $correctExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id AND r.is_correct = 1)";
    } else if ($respHasAnswerId && $ansHasIsCorrect) {
        // Fallback: join answers to derive correctness
        $attemptExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id)";
        $avgExpr     = "(SELECT AVG(CASE WHEN a.is_correct = 1 THEN 100 ELSE 0 END) FROM exam_student_responses r JOIN exam_question_answers a ON a.id = r.answer_id WHERE r.question_id = eq.id AND a.is_correct IS NOT NULL)";
        $correctExpr = "(SELECT COUNT(*) FROM exam_student_responses r JOIN exam_question_answers a ON a.id = r.answer_id WHERE r.question_id = eq.id AND a.is_correct = 1)";
    } else if ($respHasQuestionId) {
        // Basic attempt count only
        $attemptExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id)";
    }

    // Append metrics to select
    $select[] = "$attemptExpr AS attempt_count";
    $select[] = "$avgExpr AS avg_score";
    $select[] = "$correctExpr AS correct_count";

    $selectString = implode(",\n            ", $select);
    // Build WHERE clause
    $where = ["1=1"];
    $params = [];
    
    // Scope logic
    $isAdmin = in_array($_SESSION['role'] ?? null, ['admin','super_admin']);
    $scopeAll = isset($_GET['scope']) && $_GET['scope'] === 'all';
    $filterFacultyId = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : null;
    $shareSubject = $_GET['share_subject'] ?? null;

    if ($isAdmin && $scopeAll) {
        if ($filterFacultyId > 0) { $where[] = "e.faculty_id = ?"; $params[] = $filterFacultyId; }
        // else no faculty filter (all)
    } elseif ($shareSubject) {
        // Subject-based sharing (allows seeing other faculty's questions for the same subject)
        $subjectClauses = [];
        $subjectParams = [];
        
        if ($hasCourseName) {
            $subjectClauses[] = "e.course_name = ?";
            $subjectParams[] = $shareSubject;
        }
        if ($hasCourseCol) {
            $subjectClauses[] = "e.course = ?";
            $subjectParams[] = $shareSubject;
        }
        
        if (!empty($subjectClauses)) {
            $where[] = "(" . implode(" OR ", $subjectClauses) . ")";
            foreach ($subjectParams as $p) {
                $params[] = $p;
            }
        } else {
             // Fallback if no course columns found
             $where[] = "e.faculty_id = ?";
             $params[] = $facultyId;
        }
    } else {
        $where[] = "e.faculty_id = ?";
        $params[] = $facultyId;
    }
    
    if ($examFilter) {
        $where[] = "eq.exam_id = ?";
        $params[] = $examFilter;
    }
    
    if ($typeFilter) {
        $where[] = "eq.question_type = ?";
        $params[] = $typeFilter;
    }
    
    if ($difficultyFilter) {
        $where[] = "eq.difficulty = ?";
        $params[] = $difficultyFilter;
    }

    if ($courseFilter) {
        if ($hasCourseName && $hasCourseCol) {
            $where[] = "(e.course_name = ? OR e.course = ?)";
            $params[] = $courseFilter;
            $params[] = $courseFilter;
        } else if ($hasCourseName) { 
            $where[] = "e.course_name = ?"; 
            $params[] = $courseFilter; 
        } else if ($hasCourseCol) { 
            $where[] = "e.course = ?"; 
            $params[] = $courseFilter; 
        }
    }
    
    // Performance filter based on average score
    if ($performanceFilter) {
        switch ($performanceFilter) {
            case 'high':
                $where[] = "($avgExpr) > 70";
                break;
            case 'medium':
                $where[] = "($avgExpr) BETWEEN 40 AND 70";
                break;
            case 'low':
                $where[] = "($avgExpr) < 40";
                break;
            case 'untested':
                $where[] = "($attemptExpr) = 0";
                break;
        }
    }
    
    if ($searchQuery) {
        $searchParts = ["eq.question_text LIKE ?", "e.title LIKE ?"];
        $searchTerm = "%{$searchQuery}%";
        $params = array_merge($params, [$searchTerm, $searchTerm]);

        if ($hasCourseName) {
            $searchParts[] = "e.course_name LIKE ?";
            $params[] = $searchTerm;
        } else if ($hasCourseCol) {
            $searchParts[] = "e.course LIKE ?";
            $params[] = $searchTerm;
        }
        if ($hasSection) {
            $searchParts[] = "e.section LIKE ?";
            $params[] = $searchTerm;
        }

        $where[] = '(' . implode(' OR ', $searchParts) . ')';
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Main query with metrics
    $sql = "
        SELECT 
            {$selectString}
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        LEFT JOIN users u ON e.faculty_id = u.id
        " . ($hasCoursesTable ? "LEFT JOIN courses c ON e.course_id = c.id" : "") . "
        WHERE {$whereClause}
        ORDER BY eq.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;

    // Debug logging
    $debugMsg = date('Y-m-d H:i:s') . " - Question List Query:\n";
    $debugMsg .= "GET: " . print_r($_GET, true) . "\n";
    $debugMsg .= "SQL: " . $sql . "\n";
    $debugMsg .= "Params: " . print_r($params, true) . "\n";
    file_put_contents(__DIR__ . '/../../../debug_questions.txt', $debugMsg, FILE_APPEND);
    
    $questions = $db->fetchAll($sql, $params);
    
    // Get total count
    $countSql = "
        SELECT COUNT(*) as total
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE {$whereClause}
    ";
    $countParams = array_slice($params, 0, -2);
    $totalResult = $db->fetchOne($countSql, $countParams);
    $total = $totalResult['total'] ?? 0;
    
    Response::success([
        'questions' => $questions,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * Get detailed information for a specific question
 */
function getQuestionDetails($db, $facultyId) {
    // Helper to detect column existence (no cache needed here)
    $columnExists = function($table, $column) use ($db) {
        try {
            return $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]) ? true : false;
        } catch (Exception $_) {
            return false;
        }
    };

    $hasCourseName = $columnExists('exams', 'course_name');
    $hasCourseCol  = $columnExists('exams', 'course');
    $hasSection    = $columnExists('exams', 'section');
    $questionId = $_GET['question_id'] ?? null;
    
    if (!$questionId) {
        Response::error('Question ID is required', 400);
        return;
    }
    
    // Build SELECT list dynamically
    $select = [
        'eq.*',
        'e.title as exam_title',
        'e.faculty_id'
    ];
    if ($hasCourseName && $hasCourseCol) { 
        $select[] = "COALESCE(NULLIF(e.course_name,''), NULLIF(e.course,'')) AS course_name"; 
    } else if ($hasCourseName) { 
        $select[] = 'e.course_name'; 
    } else if ($hasCourseCol) {
        $select[] = 'e.course AS course_name';
    }
    if ($hasSection)   { $select[] = 'e.section'; }

    // Get question with exam info
    $sql = "SELECT " . implode(', ', $select) . "
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE eq.id = ?";
    
    $question = $db->fetchOne($sql, [$questionId]);
    
    if (!$question) {
        Response::error('Question not found', 404);
        return;
    }
    
    // Verify faculty owns this question's exam
    if ($question['faculty_id'] != $facultyId) {
        Response::error('Access denied', 403);
        return;
    }
    
    // Get question options (use existing schema exam_question_answers)
    $optionsSql = "
        SELECT id, answer_text AS option_text, is_correct
        FROM exam_question_answers
        WHERE question_id = ?
        ORDER BY id
    ";
    $question['options'] = $db->fetchAll($optionsSql, [$questionId]);
    
    // Get performance metrics safely using student responses (fallback to zeros)
    $tableExists = function($table) use ($db) {
        try { return $db->fetchOne("SHOW TABLES LIKE '{$table}'") ? true : false; } catch (Exception $_) { return false; }
    };
    $columnExists = function($table, $column) use ($db) {
        try { return $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]) ? true : false; } catch (Exception $_) { return false; }
    };

    $hasResponsesTable = $tableExists('exam_student_responses');
    $hasAnswersTable   = $tableExists('exam_question_answers');
    $hasExamAnswers    = $tableExists('exam_answers');
    
    $respHasIsCorrect  = $hasResponsesTable && $columnExists('exam_student_responses', 'is_correct');
    $respHasQuestionId = $hasResponsesTable && $columnExists('exam_student_responses', 'question_id');
    $respHasAnswerId   = $hasResponsesTable && $columnExists('exam_student_responses', 'answer_id');
    $ansHasIsCorrect   = $hasAnswersTable && $columnExists('exam_question_answers', 'is_correct');
    
    $eaHasQuestionId   = $hasExamAnswers && $columnExists('exam_answers', 'question_id');
    $eaHasIsCorrect    = $hasExamAnswers && $columnExists('exam_answers', 'is_correct');

    $performance = [ 'total_attempts' => 0, 'correct_count' => 0, 'avg_score' => null ];

    if ($eaHasQuestionId && $eaHasIsCorrect) {
        $perfSql = "SELECT COUNT(*) as total_attempts, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_count, AVG(CASE WHEN is_correct = 1 THEN 100 ELSE 0 END) as avg_score FROM exam_answers WHERE question_id = ? AND is_correct IS NOT NULL";
        $row = $db->fetchOne($perfSql, [$questionId]);
        if ($row) { $performance = $row; }
    } else if ($respHasQuestionId) {
        if ($respHasIsCorrect) {
            $perfSql = "SELECT COUNT(*) as total_attempts, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_count, AVG(CASE WHEN is_correct = 1 THEN 100 ELSE 0 END) as avg_score FROM exam_student_responses WHERE question_id = ? AND is_correct IS NOT NULL";
            $row = $db->fetchOne($perfSql, [$questionId]);
            if ($row) { $performance = $row; }
        } else if ($respHasAnswerId && $ansHasIsCorrect) {
            $perfSql = "SELECT COUNT(*) as total_attempts, SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) as correct_count, AVG(CASE WHEN a.is_correct = 1 THEN 100 ELSE 0 END) as avg_score FROM exam_student_responses r JOIN exam_question_answers a ON a.id = r.answer_id WHERE r.question_id = ? AND a.is_correct IS NOT NULL";
            $row = $db->fetchOne($perfSql, [$questionId]);
            if ($row) { $performance = $row; }
        }
    }

    $question['performance'] = $performance;
    
    Response::success(['question' => $question]);
}

/**
 * Get statistics for question bank
 */
function getStatistics($db, $facultyId) {
    // Accept optional filters
    $examFilter = $_GET['exam_id'] ?? '';
    $typeFilter = $_GET['type'] ?? '';
    $difficultyFilter = $_GET['difficulty'] ?? '';
    $performanceFilter = $_GET['performance'] ?? '';
    $searchQuery = $_GET['search'] ?? '';

    $columnExists = function($table, $column) use ($db) {
        try { return $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]) ? true : false; } catch (Exception $_) { return false; }
    };
    $tableExists = function($table) use ($db) {
        try { return $db->fetchOne("SHOW TABLES LIKE '{$table}'") ? true : false; } catch (Exception $_) { return false; }
    };

    $hasCourseName = $columnExists('exams', 'course_name');
    $hasSection    = $columnExists('exams', 'section');
    $hasEqCreated  = $columnExists('exam_questions', 'created_at');
    $eqTimeCol = null;
    foreach (['created_at','created_on','date_created'] as $colOpt) {
        if ($columnExists('exam_questions', $colOpt)) { $eqTimeCol = $colOpt; break; }
    }
    $hasResponsesTable = $tableExists('exam_student_responses');
    $hasAnswersTable   = $tableExists('exam_question_answers');
    $respHasQuestionId = $hasResponsesTable && $columnExists('exam_student_responses', 'question_id');
    $respHasIsCorrect  = $hasResponsesTable && $columnExists('exam_student_responses', 'is_correct');
    $respHasAnswerId   = $hasResponsesTable && $columnExists('exam_student_responses', 'answer_id');
    $ansHasIsCorrect   = $hasAnswersTable && $columnExists('exam_question_answers', 'is_correct');
    
    $hasExamAnswers    = $tableExists('exam_answers');
    $eaHasQuestionId   = $hasExamAnswers && $columnExists('exam_answers', 'question_id');
    $eaHasIsCorrect    = $hasExamAnswers && $columnExists('exam_answers', 'is_correct');

    $where = ["1=1"];
    $params = [];
    
    $where[] = "e.faculty_id = ?";
    $params[] = $facultyId;
    
    if ($examFilter) { $where[] = "eq.exam_id = ?"; $params[] = $examFilter; }
    if ($typeFilter) { $where[] = "eq.question_type = ?"; $params[] = $typeFilter; }
    if ($difficultyFilter) { $where[] = "eq.difficulty = ?"; $params[] = $difficultyFilter; }
    
    $attemptExpr = '0';
    $avgExpr = 'NULL';
    
    if ($eaHasQuestionId && $eaHasIsCorrect) {
        $attemptExpr = "(SELECT COUNT(*) FROM exam_answers ea WHERE ea.question_id = eq.id)";
        $avgExpr = "(SELECT AVG(CASE WHEN ea.is_correct = 1 THEN 100 ELSE 0 END) FROM exam_answers ea WHERE ea.question_id = eq.id AND ea.is_correct IS NOT NULL)";
    } else if ($respHasQuestionId && $respHasIsCorrect) {
        $attemptExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id)";
        $avgExpr = "(SELECT AVG(CASE WHEN r.is_correct = 1 THEN 100 ELSE 0 END) FROM exam_student_responses r WHERE r.question_id = eq.id AND r.is_correct IS NOT NULL)";
    } else if ($respHasQuestionId && $respHasAnswerId && $ansHasIsCorrect) {
        $attemptExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id)";
        $avgExpr = "(SELECT AVG(CASE WHEN a.is_correct = 1 THEN 100 ELSE 0 END) FROM exam_student_responses r JOIN exam_question_answers a ON a.id = r.answer_id WHERE r.question_id = eq.id AND a.is_correct IS NOT NULL)";
    } else if ($respHasQuestionId) {
        $attemptExpr = "(SELECT COUNT(*) FROM exam_student_responses r WHERE r.question_id = eq.id)";
    }

    if ($performanceFilter) {
        switch ($performanceFilter) {
            case 'high': $where[] = "($avgExpr) > 70"; break;
            case 'medium': $where[] = "($avgExpr) BETWEEN 40 AND 70"; break;
            case 'low': $where[] = "($avgExpr) < 40"; break;
            case 'untested': $where[] = "($attemptExpr) = 0"; break;
        }
    }
    
    if ($searchQuery) {
        $searchParts = ["eq.question_text LIKE ?", "e.title LIKE ?"];
        $searchTerm = "%{$searchQuery}%";
        $params = array_merge($params, [$searchTerm, $searchTerm]);
        if ($hasCourseName) { $searchParts[] = "e.course_name LIKE ?"; $params[] = $searchTerm; }
        if ($hasSection) { $searchParts[] = "e.section LIKE ?"; $params[] = $searchTerm; }
        $where[] = '(' . implode(' OR ', $searchParts) . ')';
    }
    
    $whereClause = implode(' AND ', $where);
    
    $lastWeekAvgExpr = "NULL";
    $prevWeekAvgExpr = "NULL";
    
    // Time-based stats only if we have created_at for responses/answers (assuming they do, or skip)
    // Simplified for now: just return total counts
    
    $statsSql = "
        SELECT 
            COUNT(*) as total_questions,
            SUM(CASE WHEN eq.question_type = 'multiple_choice' THEN 1 ELSE 0 END) as mc_count,
            SUM(CASE WHEN eq.question_type = 'true_false' THEN 1 ELSE 0 END) as tf_count,
            SUM(CASE WHEN eq.question_type = 'essay' THEN 1 ELSE 0 END) as essay_count,
            COUNT(DISTINCT e.id) as exams_with_questions,
            SUM(CASE WHEN eq.difficulty = 'easy' THEN 1 ELSE 0 END) as easy_count,
            SUM(CASE WHEN eq.difficulty = 'medium' THEN 1 ELSE 0 END) as medium_count,
            SUM(CASE WHEN eq.difficulty = 'hard' THEN 1 ELSE 0 END) as hard_count,
            SUM(CASE WHEN eq.difficulty = 'expert' THEN 1 ELSE 0 END) as expert_count,
            SUM($attemptExpr) as total_attempts,
            AVG($avgExpr) as avg_score,
            AVG($lastWeekAvgExpr) as avg_score_last_week,
            AVG($prevWeekAvgExpr) as avg_score_prev_week
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE {$whereClause}
    ";
    
    $stats = $db->fetchOne($statsSql, $params);

    // Fix: "Exams Using Questions" should only count exams that are using questions FROM THE BANK
    // distinct from the bank itself, and only if they share questions
    try {
        $bankIdSql = "SELECT id FROM exams WHERE faculty_id = ? AND title = 'Question Bank' LIMIT 1";
        $bankExamRow = $db->fetchOne($bankIdSql, [$facultyId]);
        $bankExamId = $bankExamRow['id'] ?? 0;

        if ($bankExamId) {
            $usageSql = "
                SELECT COUNT(DISTINCT e.id) as count
                FROM exams e
                JOIN exam_questions eq ON e.id = eq.exam_id
                JOIN exam_questions bq ON bq.exam_id = ? AND bq.question_text = eq.question_text
                WHERE e.faculty_id = ? AND e.id != ?
            ";
            $usageResult = $db->fetchOne($usageSql, [$bankExamId, $facultyId, $bankExamId]);
            $stats['exams_with_questions'] = $usageResult['count'] ?? 0;
        } else {
            $stats['exams_with_questions'] = 0;
        }
    } catch (Exception $e) {
        // Fallback to existing count if something goes wrong, or set to 0
        // $stats['exams_with_questions'] = 0; 
        // Keep original if error, though original is likely wrong (counts the bank itself)
    }
    
    Response::success(['statistics' => $stats]);
}

/**
 * Handle POST requests
 */
function handlePost($db, $facultyId) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if it's a bulk delete request
    if (isset($data['action']) && $data['action'] === 'bulk_delete') {
        handleBulkDelete($db, $facultyId, $data['ids'] ?? []);
        return;
    }
    
    // Helper to resolve or create a bank exam
    $resolveBankExamId = function($subjectId) use ($db, $facultyId) {
        $columnExists = function($table, $column) use ($db) {
            try {
                return $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]) ? true : false;
            } catch (Exception $_) {
                return false;
            }
        };
        $hasFacultyId   = $columnExists('exams', 'faculty_id');
        $hasCreatedById = $columnExists('exams', 'created_by_id');
        $hasCreatedBy   = $columnExists('exams', 'created_by');
        $hasCourse      = $columnExists('exams', 'course');
        $hasCourseName  = $columnExists('exams', 'course_name');
        $hasStatus      = $columnExists('exams', 'status');
        $hasDifficulty  = $columnExists('exams', 'difficulty_level');

        $where = ['title = ?'];
        $params = ['Question Bank'];
        if ($hasFacultyId) { $where[] = 'faculty_id = ?'; $params[] = $facultyId; }
        else if ($hasCreatedById) { $where[] = 'created_by_id = ?'; $params[] = $facultyId; }
        
        // Use any existing Question Bank exam regardless of course to prevent duplicates
        // if (!empty($requestedCourse)) {
        //    if ($hasCourseName) { $where[] = 'course_name = ?'; $params[] = $requestedCourse; }
        //    else if ($hasCourse) { $where[] = 'course = ?'; $params[] = $requestedCourse; }
        // }
        
        $sql = "SELECT id FROM exams WHERE " . implode(' AND ', $where) . " LIMIT 1";
        try {
            $existing = $db->fetchOne($sql, $params);
            if ($existing && !empty($existing['id'])) {
                return (int)$existing['id'];
            }
        } catch (Exception $_) { }
        $insert = ['title' => 'Question Bank'];
        if ($hasCourse)     { $insert['course'] = 'Question Bank'; }
        if ($hasCourseName) { $insert['course_name'] = 'Question Bank'; }
        if ($hasStatus)     { $insert['status'] = 'draft'; }
        if ($hasDifficulty) { $insert['difficulty_level'] = 'easy'; }
        if ($hasFacultyId)  { $insert['faculty_id'] = $facultyId; }
        if ($hasCreatedById) { $insert['created_by_id'] = $facultyId; }
        if ($hasCreatedBy)  { $insert['created_by'] = 'faculty'; }
        try {
            $newId = (int)$db->insert('exams', $insert);
            if ($hasFacultyId) {
                $db->update('exams', ['faculty_id' => $facultyId], 'id = ?', [$newId]);
            }
            return $newId;
        } catch (Exception $e) {
            throw new Exception('Unable to create Question Bank exam: ' . $e->getMessage());
        }
    };
    $requestedCourse = $data['subject_id'] ?? null;
    $examId = $data['exam_id'] ?? null;
    if (!$examId) {
        try {
            $examId = $resolveBankExamId($requestedCourse);
        } catch (Exception $_) {
            $examId = $db->fetchOne("SELECT id FROM exams WHERE faculty_id = ? ORDER BY id DESC LIMIT 1", [$facultyId])['id'] ?? null;
        }
        if (!$examId) {
            Response::error('No exam context available to add question', 400);
            return;
        }
    }

    // Check for duplicate question (same text) for this faculty member
    // We check against all exams owned by the faculty member
    $duplicateSql = "
        SELECT COUNT(*) as count 
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE e.faculty_id = ? AND eq.question_text = ?
    ";
    $duplicateCheck = $db->fetchOne($duplicateSql, [$facultyId, $data['question_text']]);
    
    if ($duplicateCheck && $duplicateCheck['count'] > 0) {
        Response::error('Duplicate question: A question with this exact text already exists in your bank.', 409);
        return;
    }

    // Detect timestamp column for questions
    $detectTimeCol = function() use ($db) {
        foreach (['created_at','created_on','date_created'] as $colOpt) {
            try {
                if ($db->fetchOne("SHOW COLUMNS FROM exam_questions LIKE ?", [$colOpt])) {
                    return $colOpt;
                }
            } catch (Exception $_) { }
        }
        return null;
    };
    $eqTimeCol = $detectTimeCol();

    try {
        $qData = [
            'exam_id' => $examId,
            'question_text' => $data['question_text'],
            'question_type' => $data['question_type'],
            'points' => $data['points'] ?? 1,
            'difficulty' => $data['difficulty'] ?? 'easy',
        ];
        if ($eqTimeCol) {
            $qData[$eqTimeCol] = date('Y-m-d H:i:s');
        }
        $db->insert('exam_questions', $qData);
        $questionId = $db->lastInsertId();
        
        // Handle options
        if (isset($data['options']) && is_array($data['options'])) {
            foreach ($data['options'] as $opt) {
                $db->insert('exam_question_answers', [
                    'question_id' => $questionId,
                    'answer_text' => $opt['text'] ?? $opt['option_text'],
                    'is_correct' => $opt['is_correct'] ? 1 : 0
                ]);
            }
        }
        
        Response::success(['id' => $questionId], 'Question created successfully');
    } catch (Exception $e) {
        Response::error('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * Handle PUT requests
 */
function handlePut($db, $facultyId) {
    $data = json_decode(file_get_contents('php://input'), true);
    $questionId = $data['id'] ?? null;
    
    if (!$questionId) {
        Response::error('Question ID is required', 400);
        return;
    }
    
    // Verify ownership
    $check = $db->fetchOne("SELECT e.faculty_id FROM exam_questions eq JOIN exams e ON eq.exam_id = e.id WHERE eq.id = ?", [$questionId]);
    if (!$check || $check['faculty_id'] != $facultyId) {
        Response::error('Access denied', 403);
        return;
    }
    
    try {
        $updateData = [];
        if (isset($data['question_text'])) $updateData['question_text'] = $data['question_text'];
        if (isset($data['question_type'])) $updateData['question_type'] = $data['question_type'];
        if (isset($data['points'])) $updateData['points'] = $data['points'];
        if (isset($data['difficulty'])) {
            $validDifficulties = ['easy', 'medium', 'hard', 'expert'];
            if (!in_array(strtolower($data['difficulty']), $validDifficulties)) {
                Response::error('Invalid difficulty. Allowed values: easy, medium, hard, expert', 400);
                return;
            }
            $updateData['difficulty'] = strtolower($data['difficulty']);
        }
        $updateData['updated_at'] = date('Y-m-d H:i:s');
        
        if (!empty($updateData)) {
            $db->update('exam_questions', $updateData, 'id = ?', [$questionId]);
        }
        
        // Update options if provided
        if (isset($data['options']) && is_array($data['options'])) {
            $db->delete('exam_question_answers', 'question_id = ?', [$questionId]);
            foreach ($data['options'] as $opt) {
                $db->insert('exam_question_answers', [
                    'question_id' => $questionId,
                    'answer_text' => $opt['text'] ?? $opt['option_text'],
                    'is_correct' => $opt['is_correct'] ? 1 : 0
                ]);
            }
        }
        
        Response::success(null, 'Question updated successfully');
    } catch (Exception $e) {
        Response::error('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * Handle DELETE requests
 */
function handleDelete($db, $facultyId) {
    // Check for bulk delete (ids in body or query)
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? ($_GET['ids'] ? explode(',', $_GET['ids']) : null);
    $singleId = $_GET['id'] ?? null;

    if ($ids && is_array($ids)) {
        handleBulkDelete($db, $facultyId, $ids);
        return;
    }

    $questionId = $singleId;
    
    if (!$questionId) {
        Response::error('Question ID is required', 400);
        return;
    }
    
    // Verify faculty owns this question
    $checkSql = "
        SELECT e.faculty_id
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE eq.id = ?
    ";
    $check = $db->fetchOne($checkSql, [$questionId]);
    
    if (!$check || $check['faculty_id'] != $facultyId) {
        Response::error('Access denied', 403);
        return;
    }
    
    // Delete question options first (use exam_question_answers schema)
    $db->delete('exam_question_answers', 'question_id = ?', [$questionId]);
    
    // Delete question
    $db->delete('exam_questions', 'id = ?', [$questionId]);
    
    Response::success(null, 'Question deleted successfully');
}

function handleBulkDelete($db, $facultyId, $ids) {
    if (empty($ids)) {
        Response::error('No IDs provided', 400);
        return;
    }

    $successCount = 0;
    $errors = 0;

    foreach ($ids as $id) {
        // Verify ownership
        $checkSql = "
            SELECT e.faculty_id
            FROM exam_questions eq
            JOIN exams e ON eq.exam_id = e.id
            WHERE eq.id = ?
        ";
        $check = $db->fetchOne($checkSql, [$id]);

        if ($check && $check['faculty_id'] == $facultyId) {
            // Delete options
            $db->delete('exam_question_answers', 'question_id = ?', [$id]);
            // Delete question
            $db->delete('exam_questions', 'id = ?', [$id]);
            $successCount++;
        } else {
            $errors++;
        }
    }

    Response::success([
        'deleted' => $successCount,
        'errors' => $errors
    ], "$successCount questions deleted successfully");
}

/**
 * Handle PATCH requests for archiving/restoring questions
 */
function handlePatch($db, $facultyId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $questionId = $input['id'] ?? 0;
    $action = $input['action'] ?? '';
    
    if (!in_array($action, ['archive', 'restore'])) {
        Response::error('Invalid action. Use "archive" or "restore"', 400);
        return;
    }
    
    // Verify faculty owns this question
    $checkSql = "
        SELECT e.faculty_id, eq.status
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE eq.id = ?
    ";
    $check = $db->fetchOne($checkSql, [$questionId]);
    
    if (!$check || $check['faculty_id'] != $facultyId) {
        Response::error('Access denied', 403);
        return;
    }
    
    // Validate state transitions
    $currentStatus = $check['status'] ?? 'active';
    if ($action === 'archive' && $currentStatus === 'archived') {
        Response::error('Question is already archived', 400);
        return;
    }
    if ($action === 'restore' && $currentStatus !== 'archived') {
        Response::error('Question is not archived', 400);
        return;
    }
    
    // Update status
    $newStatus = ($action === 'archive') ? 'archived' : 'active';
    $db->update('exam_questions', 
        ['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')], 
        'id = ?', 
        [$questionId]
    );
    
    $message = ($action === 'archive') ? 'Question archived successfully' : 'Question restored successfully';
    Response::success(['status' => $newStatus], $message);
}

/**
 * Get random questions from the bank
 */
function getRandomQuestions($db, $facultyId) {
    // Log entry
    $logMsg = date('Y-m-d H:i:s') . " - getRandomQuestions called for Faculty $facultyId\n";
    $logMsg .= "Params: " . print_r($_GET, true) . "\n";
    file_put_contents(__DIR__ . '/../../../debug_log.txt', $logMsg, FILE_APPEND);

    $difficulty = $_GET['difficulty'] ?? '';
    $limit = min(50, max(1, intval($_GET['limit'] ?? 5)));
    $exclude = $_GET['exclude'] ?? '';
    
    // Validate difficulty (allow case-insensitive)
    $validDifficulties = ['easy', 'medium', 'hard', 'expert'];
    if (!in_array(strtolower($difficulty), $validDifficulties)) {
        Response::error('Invalid difficulty level', 400);
        return;
    }
    
    // Build query - FETCH ALL CANDIDATES FIRST to avoid SQL string matching issues
    $sql = "
        SELECT 
            eq.id, 
            eq.question_text, 
            eq.question_type, 
            eq.points, 
            eq.difficulty,
            e.title as exam_title
        FROM exam_questions eq
        JOIN exams e ON eq.exam_id = e.id
        WHERE e.faculty_id = ?
    ";
    
    try {
        $allQuestions = $db->fetchAll($sql, [$facultyId]);
        
        // Filter in PHP to be absolutely sure about string matching
        $questions = [];
        $targetDiff = strtolower(trim($difficulty));
        $excludeIds = [];
        if ($exclude) {
            $excludeIds = array_map('intval', explode(',', $exclude));
        }
        
        $matchesBeforeExclude = 0;
        $excludedCount = 0;

        foreach ($allQuestions as $q) {
            // Check difficulty (case-insensitive, trimmed)
            $qDiff = strtolower(trim($q['difficulty']));
            if ($qDiff === $targetDiff) {
                $matchesBeforeExclude++;
                // Check exclusion
                if (in_array((int)$q['id'], $excludeIds)) {
                    $excludedCount++;
                    continue;
                }
                $questions[] = $q;
            }
        }
        
        // Shuffle and limit
        shuffle($questions);
        $questions = array_slice($questions, 0, $limit);
        
        $meta = [];
        $meta['total_fetched_from_db'] = count($allQuestions);
        $meta['matches_difficulty'] = $matchesBeforeExclude;
        $meta['excluded_count'] = $excludedCount;
        $meta['available_after_filter'] = count($questions);

        if (empty($questions)) {
            // Diagnostic: Check if user has any questions at all
            $meta['total_questions_in_bank'] = count($allQuestions);
            
            // Global debug info
            $globalCount = $db->fetchOne("SELECT COUNT(*) as cnt FROM exam_questions eq");
            
            // Debug info
            $meta['debug'] = [
                'session_user_id' => $_SESSION['user_id'] ?? 'null',
                'faculty_id_used' => $facultyId,
                'difficulty_requested' => $targetDiff,
                'total_fetched_from_db' => count($allQuestions),
                'matches_found_in_php' => $matchesBeforeExclude,
                'excluded_count' => $excludedCount,
                'global_questions_count' => $globalCount ? (int)$globalCount['cnt'] : 0,
                'raw_difficulties_found' => array_count_values(array_map(function($q) { return strtolower(trim($q['difficulty'])); }, $allQuestions))
            ];
            
            file_put_contents(__DIR__ . '/../../../debug_log.txt', "Random Debug: " . print_r($meta['debug'], true) . "\n", FILE_APPEND);
        }
        
        // Fetch options for these questions if they are multiple choice
        foreach ($questions as &$q) {
            if ($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false') {
                $optsSql = "SELECT id, answer_text as option_text, is_correct FROM exam_question_answers WHERE question_id = ?";
                $q['options'] = $db->fetchAll($optsSql, [$q['id']]);
            } else {
                $q['options'] = [];
            }
        }
        
        Response::success(['questions' => $questions, 'meta' => $meta]);
    } catch (Exception $e) {
        Response::error('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * Get exams that are using questions from the bank
 */
function getExamsUsingQuestions($db, $facultyId) {
    // Helper to detect column existence
    $columnExists = function($table, $column) use ($db) {
        try { return $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]) ? true : false; } catch (Exception $_) { return false; }
    };
    // Helper to detect table existence
    $tableExists = function($table) use ($db) {
        try { return $db->fetchOne("SHOW TABLES LIKE '{$table}'") ? true : false; } catch (Exception $_) { return false; }
    };

    $hasCourseName = $columnExists('exams', 'course_name');
    $hasCourseCol  = $columnExists('exams', 'course');
    $hasSection    = $columnExists('exams', 'section');
    $hasCoursesTable = $tableExists('courses');

    // Get Question Bank Exam ID for this faculty to check for usage
    $bankExamId = 0;
    try {
        $bankExam = $db->fetchOne("SELECT id FROM exams WHERE title = 'Question Bank' AND faculty_id = ?", [$facultyId]);
        if ($bankExam) {
            $bankExamId = (int)$bankExam['id'];
        }
    } catch (Exception $_) {}

    $select = [
        'e.id', 
        'e.title', 
        // Count only questions that also exist in the Question Bank (via text match)
        // If bankExamId is 0 (no bank), count will be 0
        "COUNT(bq.id) as question_count",
        'MAX(e.created_at) as created_at',
        "CONCAT(u.first_name, ' ', u.last_name) as faculty_name"
    ];
    
    // Dynamic course column - Prioritize courses table if available
    if ($hasCoursesTable) {
        $parts = ["c.course_name"];
        if ($hasCourseCol) $parts[] = "e.course";
        if ($hasCourseName) $parts[] = "e.course_name";
        $parts[] = "''"; // Fallback
        
        $coalesce = "COALESCE(" . implode(", ", $parts) . ")";
        $select[] = "{$coalesce} as course_name";
    } else if ($hasCourseName && $hasCourseCol) {
        $select[] = "COALESCE(NULLIF(e.course_name,''), NULLIF(e.course,'')) AS course_name";
    } else if ($hasCourseName) {
        $select[] = 'e.course_name';
    } else if ($hasCourseCol) {
        $select[] = 'e.course AS course_name';
    } else {
        $select[] = "'' AS course_name";
    }

    if ($hasSection) {
        $select[] = 'e.section';
    } else {
        $select[] = "'' AS section";
    }

    $selectString = implode(', ', $select);

    // Join with Question Bank questions to find matches
    $sql = "
        SELECT {$selectString}
        FROM exams e
        JOIN exam_questions eq ON e.id = eq.exam_id
        LEFT JOIN exam_questions bq ON bq.exam_id = {$bankExamId} AND bq.question_text = eq.question_text
        LEFT JOIN users u ON e.faculty_id = u.id
        " . ($hasCoursesTable ? "LEFT JOIN courses c ON e.course_id = c.id" : "") . "
        WHERE e.faculty_id = ? AND e.id != {$bankExamId}
        GROUP BY e.id
        HAVING question_count > 0
        ORDER BY question_count DESC, e.created_at DESC
    ";

    try {
        $exams = $db->fetchAll($sql, [$facultyId]);
        Response::success(['exams' => $exams]);
    } catch (Exception $e) {
        Response::error('Database error: ' . $e->getMessage(), 500);
    }
}
