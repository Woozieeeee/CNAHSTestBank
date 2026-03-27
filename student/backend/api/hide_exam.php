<?php
// Force timezone to Philippine time
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../../../config/db_config.php';
require_once __DIR__ . '/../../../middleware/AuthMiddleware.php';

// Set JSON response headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Response helper
$emit = function($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
};

// Auth (student)
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = method_exists($e, 'getCode') && $e->getCode() ? (int)$e->getCode() : 401;
    $emit(['success' => false, 'message' => $e->getMessage()], $code);
}

$uid = AuthMiddleware::getCurrentUserId();

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $emit(['success' => false, 'message' => 'Invalid JSON input'], 400);
}

$examId = $input['exam_id'] ?? null;
$action = $input['action'] ?? null; // 'hide' or 'restore'

if (!$examId || !in_array($action, ['hide', 'restore'])) {
    $emit(['success' => false, 'message' => 'Missing or invalid parameters'], 400);
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Helper to check if a table has a column
    $colExists = function(PDO $pdo, string $table, string $column): bool {
        try {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    };
    
    // Check which tables exist
    $hasExamSessions = false;
    $hasSessionStates = false;
    
    try {
        $pdo->query("SELECT 1 FROM exam_sessions LIMIT 1");
        $hasExamSessions = true;
    } catch (Throwable $e) {
        $hasExamSessions = false;
    }
    
    try {
        $pdo->query("SELECT 1 FROM exam_session_states LIMIT 1");
        $hasSessionStates = true;
    } catch (Throwable $e) {
        $hasSessionStates = false;
    }
    
    $updated = false;
    $hiddenValue = ($action === 'hide') ? 1 : 0;
    
    // Update exam_sessions table if it exists and has hidden column
    if ($hasExamSessions && $colExists($pdo, 'exam_sessions', 'hidden')) {
        // Determine student column
        $studentCol = $colExists($pdo, 'exam_sessions', 'student_id') ? 'student_id' : 
                     ($colExists($pdo, 'exam_sessions', 'user_id') ? 'user_id' : null);
        
        if ($studentCol) {
            $sql = "UPDATE exam_sessions SET hidden = ? WHERE exam_id = ? AND {$studentCol} = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hiddenValue, $examId, $uid]);
            if ($stmt->rowCount() > 0) {
                $updated = true;
            }
        }
    }
    
    // Update exam_session_states table if it exists and has hidden column
    if ($hasSessionStates && $colExists($pdo, 'exam_session_states', 'hidden')) {
        $sql = "UPDATE exam_session_states SET hidden = ? WHERE exam_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$hiddenValue, $examId, $uid]);
        if ($stmt->rowCount() > 0) {
            $updated = true;
        }
    }
    
    if ($updated) {
        $emit([
            'success' => true,
            'message' => $action === 'hide' ? 'Exam hidden successfully' : 'Exam restored successfully',
            'action' => $action,
            'exam_id' => $examId
        ]);
    } else {
        $emit([
            'success' => false,
            'message' => 'No records found to update or database schema does not support hiding'
        ], 404);
    }
    
} catch (Throwable $e) {
    error_log("Hide exam error: " . $e->getMessage());
    $emit([
        'success' => false,
        'message' => 'Database error occurred'
    ], 500);
}
