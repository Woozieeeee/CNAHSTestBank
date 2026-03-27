<?php
/**
 * Import Questions API
 * Handles bulk import of questions from CSV files
 * Simplified for Multiple Choice Only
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
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    // Check if user is authenticated
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        Response::error('Not authenticated', 401);
        exit;
    }
    
    // Check role
    $userRole = $_SESSION['role'] ?? null;
    if (!in_array($userRole, ['faculty', 'admin'])) {
        Response::error('Forbidden: faculty or admin only', 403);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        Response::error('Method not allowed', 405);
        exit;
    }

    $db = Database::getInstance();
    $facultyId = $_SESSION['user_id'];
    
    // Validate input
    if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
        Response::error('No file uploaded or upload error', 400);
        exit;
    }

    $subject = $_POST['subject_id'] ?? null; // This is the course name
    if (empty($subject)) {
        Response::error('Subject is required', 400);
        exit;
    }

    $defaultDifficulty = $_POST['default_difficulty'] ?? 'easy';

    $fileTmpPath = $_FILES['import_file']['tmp_name'];
    $fileName = $_FILES['import_file']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if ($fileExtension !== 'csv') {
        Response::error('Only CSV files are allowed', 400);
        exit;
    }

    // Helper to find or create "Question Bank" exam for the course
    $resolveBankExamId = function($requestedCourse) use ($db, $facultyId) {
        // Reliable column existence check
        $columnExists = function($table, $column) use ($db) {
            try {
                $row = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                    [$table, $column]
                );
                return ($row && intval($row['cnt']) > 0);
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

        // Try to find existing bank exam
        $where = ['title = ?'];
        $params = ['Question Bank'];
        if ($hasFacultyId) { $where[] = 'faculty_id = ?'; $params[] = $facultyId; }
        else if ($hasCreatedById) { $where[] = 'created_by_id = ?'; $params[] = $facultyId; }
        
        // Use any existing Question Bank exam regardless of course to prevent duplicates
        // if ($requestedCourse) {
        //    if ($hasCourseName) { $where[] = 'course_name = ?'; $params[] = $requestedCourse; }
        //    else if ($hasCourse) { $where[] = 'course = ?'; $params[] = $requestedCourse; }
        // }
        
        $sql = "SELECT id FROM exams WHERE " . implode(' AND ', $where) . " LIMIT 1";
        try {
            $existing = $db->fetchOne($sql, $params);
            if ($existing && !empty($existing['id'])) {
                return (int)$existing['id'];
            }
        } catch (Exception $_) {
            // ignore
        }

        // Create new bank exam
        $insert = [ 'title' => 'Question Bank' ];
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

    // Detect time column for questions
    $detectTimeCol = function() use ($db) {
        try {
            $cols = ['created_at','created_on','date_created'];
            foreach ($cols as $c) {
                $row = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                    ['exam_questions', $c]
                );
                if ($row && intval($row['cnt']) > 0) return $c;
            }
        } catch (Exception $_) { }
        return null;
    };
    $eqTimeCol = $detectTimeCol();
    
    // Check if topic_id column exists
    $hasTopicId = false;
    try {
        $row = $db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
            ['exam_questions', 'topic_id']
        );
        $hasTopicId = ($row && intval($row['cnt']) > 0);
    } catch (Exception $_) { }

    // Get target exam ID
    $targetExamId = $resolveBankExamId($subject);

    // Parse CSV
    $handle = fopen($fileTmpPath, 'r');
    if ($handle === false) {
        Response::error('Could not open file', 500);
        exit;
    }

    $header = fgetcsv($handle);
    if (!$header) {
        Response::error('Empty CSV file', 400);
        exit;
    }

    // Normalize header
    $headerMap = [];
    foreach ($header as $index => $col) {
        $col = strtolower(trim($col));
        // Simple mapping
        if (strpos($col, 'question') !== false) $headerMap['question'] = $index;
        else if ($col === 'a') $headerMap['a'] = $index;
        else if ($col === 'b') $headerMap['b'] = $index;
        else if ($col === 'c') $headerMap['c'] = $index;
        else if ($col === 'd') $headerMap['d'] = $index;
        else if (strpos($col, 'answer') !== false || strpos($col, 'correct') !== false) $headerMap['answer'] = $index;
        else if (strpos($col, 'point') !== false) $headerMap['points'] = $index;
        else if (strpos($col, 'diff') !== false) $headerMap['difficulty'] = $index;
    }

    // Check required columns
    $requiredCols = ['question', 'a', 'b', 'answer'];
    foreach ($requiredCols as $req) {
        if (!isset($headerMap[$req])) {
            fclose($handle);
            Response::error("Missing required column: " . strtoupper($req), 400);
            exit;
        }
    }

    $successCount = 0;
    $pdo = $db->getConnection();
    
    try {
        $pdo->beginTransaction();

        while (($row = fgetcsv($handle)) !== false) {
            // Skip empty rows
            if (empty(implode('', $row))) continue;

            $qText = $row[$headerMap['question']] ?? '';
            $optA = trim($row[$headerMap['a']] ?? '');
            $optB = trim($row[$headerMap['b']] ?? '');
            $optC = isset($headerMap['c']) ? trim($row[$headerMap['c']] ?? '') : '';
            $optD = isset($headerMap['d']) ? trim($row[$headerMap['d']] ?? '') : '';
            
            $rawAnswer = trim($row[$headerMap['answer']] ?? '');
            $qPoints = isset($headerMap['points']) ? floatval($row[$headerMap['points']] ?? 1.0) : 1.0;
            $qDifficulty = isset($headerMap['difficulty']) ? strtolower($row[$headerMap['difficulty']] ?? 'easy') : 'easy';

            if (empty($qText)) continue;
            if (empty($optA) || empty($optB)) continue; // Must have at least 2 options
            if (empty($rawAnswer)) continue; // Must have an answer

            // Check for duplicate question (same text) for this faculty member
            // We optimize by checking against the faculty's entire bank, not just the target exam
            // This prevents duplicates across different exams if they are in the same bank
            $dupSql = "SELECT 1 FROM exam_questions eq 
                       JOIN exams e ON eq.exam_id = e.id 
                       WHERE e.faculty_id = ? AND eq.question_text = ? LIMIT 1";
            $isDuplicate = $db->fetchOne($dupSql, [$facultyId, $qText]);
            
            if ($isDuplicate) {
                // Skip duplicate question
                continue;
            }

            // Insert question
            $questionData = [
                'exam_id' => $targetExamId,
                'question_text' => $qText,
                'question_type' => 'multiple_choice',
                'points' => $qPoints,
                'difficulty' => $qDifficulty,
                'time_limit_seconds' => 60
            ];

            if ($eqTimeCol) {
                $questionData[$eqTimeCol] = date('Y-m-d H:i:s');
            }

            $questionId = $db->insert('exam_questions', $questionData);

            // Prepare options
            $options = [];
            $options['a'] = $optA;
            $options['b'] = $optB;
            if (!empty($optC)) $options['c'] = $optC;
            if (!empty($optD)) $options['d'] = $optD;

            // Determine correct answer
            $correctKey = strtolower($rawAnswer);
            // If the answer is full text instead of key, try to match
            if (!isset($options[$correctKey])) {
                foreach ($options as $key => $val) {
                    if (strcasecmp($val, $rawAnswer) === 0) {
                        $correctKey = $key;
                        break;
                    }
                }
            }

            // Insert options
            foreach ($options as $key => $val) {
                $isCorrect = ($key === $correctKey);
                $db->insert('exam_question_answers', [
                    'question_id' => (int)$questionId,
                    'answer_text' => $val,
                    'is_correct' => $isCorrect ? 1 : 0
                ]);
            }

            $successCount++;
        }

        $pdo->commit();
        fclose($handle);
        Response::success(['imported' => $successCount], "Successfully imported {$successCount} questions");

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fclose($handle);
        Response::error('Import failed: ' . $e->getMessage(), 500);
    }

} catch (Exception $e) {
    Response::error('Server error: ' . $e->getMessage(), 500);
}
