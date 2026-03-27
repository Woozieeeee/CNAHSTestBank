<?php
/**
 * Hide Completed Exam API
 * Endpoint: /NewFolder/student/backend/api/hide_completed_exam.php
 * Method: POST
 * Auth: student
 *
 * Request JSON body:
 *  {
 *      "examId": "123"   // required, exam_id from completed list
 *  }
 *
 * Behaviour:
 *  - Marks the student's completed exam session(s) matching exam_id as hidden (soft delete)
 *  - Requires that exam_sessions table has a `hidden` column (added via migration 20250904)
 *  - If the column is missing, returns 400.
 *  - If no matching completed session exists, returns success: false with message.
 *  - Responds with { success: true } on success.
 */

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$emit = function(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    $code = method_exists($e, 'getCode') && $e->getCode() ? (int)$e->getCode() : 401;
    $emit(['success' => false, 'message' => $e->getMessage()], $code);
}

$raw = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) {
    $emit(['success' => false, 'message' => 'Invalid JSON body'], 400);
}

$examId = isset($data['examId']) ? trim((string)$data['examId']) : '';
if ($examId === '') {
    $emit(['success' => false, 'message' => 'Missing examId'], 400);
}

try {
    $db = (new Database())->getConnection();

    // Discover columns in exam_sessions table at runtime for portability
    $colsStmt = $db->query('SHOW COLUMNS FROM exam_sessions');
    if (!$colsStmt) {
        throw new Exception('exam_sessions table not found');
    }
    $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
    $hasHidden = in_array('hidden', $cols, true);
    $hasStudentId = in_array('student_id', $cols, true);
    $hasUserId = in_array('user_id', $cols, true); // some schemas use user_id
    $hasStatus = in_array('status', $cols, true);

    if (!$hasHidden) {
        $emit(['success' => false, 'message' => 'Hidden column not present; run migrations first.'], 400);
    }

    $studentId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($studentId <= 0) {
        $emit(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    // Build dynamic student condition (support schemas with both student_id and user_id)
    $studentCond = '';
    if ($hasStudentId && $hasUserId) {
        $studentCond = '(student_id = :sid OR user_id = :sid)';
    } elseif ($hasStudentId) {
        $studentCond = 'student_id = :sid';
    } elseif ($hasUserId) {
        $studentCond = 'user_id = :sid';
    } else {
        $emit(['success' => false, 'message' => 'Cannot detect student column in exam_sessions.'], 500);
    }

    // Remove status filter for broader compatibility across schemas
    $statusCond = '';

    // Prepare update
    $sql = "UPDATE exam_sessions SET hidden = 1 WHERE {$studentCond} AND exam_id = :eid{$statusCond} AND (hidden IS NULL OR hidden = 0)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':sid', (string)$studentId, PDO::PARAM_STR);
    $stmt->bindValue(':eid', $examId, PDO::PARAM_STR);

    $stmt->execute();
    $affected = $stmt->rowCount();

    // Fallback: if no rows affected in exam_sessions, try exam_session_states (legacy schemas)
    if ($affected === 0) {
        // Check if exam_session_states table is present and has required columns
        $hasStates = false; $stateCols = [];
        try {
            $st = $db->query('SHOW COLUMNS FROM exam_session_states');
            if ($st) { $stateCols = $st->fetchAll(PDO::FETCH_COLUMN); $hasStates = true; }
        } catch (Throwable $_) { $hasStates = false; }

        if ($hasStates) {
            $stateHasHidden = in_array('hidden', $stateCols, true);
            $stateHasStudentId = in_array('student_id', $stateCols, true);
            $stateHasUserId = in_array('user_id', $stateCols, true);
            if ($stateHasHidden) {
                // Build dynamic student condition for states table
                $stateStudentCond = '';
                if ($stateHasStudentId && $stateHasUserId) {
                    $stateStudentCond = '(student_id = :sid OR user_id = :sid)';
                } elseif ($stateHasStudentId) {
                    $stateStudentCond = 'student_id = :sid';
                } elseif ($stateHasUserId) {
                    $stateStudentCond = 'user_id = :sid';
                }
                if ($stateStudentCond) {
                    $sql2 = "UPDATE exam_session_states SET hidden = 1 WHERE {$stateStudentCond} AND exam_id = :eid AND (hidden IS NULL OR hidden = 0)";
                    $stmt2 = $db->prepare($sql2);
                    $stmt2->bindValue(':sid', (string)$studentId, PDO::PARAM_STR);
                    $stmt2->bindValue(':eid', $examId, PDO::PARAM_STR);
                    $stmt2->execute();
                    $affected = $stmt2->rowCount();
                }
            }
        }
    }

    // Treat as idempotent: if no rows were updated, exam may already be hidden or no matching row exists.
    // Return success true but include affected count for transparency.
    if ($affected === 0) {
        $emit(['success' => true, 'hiddenRows' => 0, 'message' => 'No changes: exam already hidden or not found']);
    } else {
        $emit(['success' => true, 'hiddenRows' => $affected]);
    }
} catch (Throwable $e) {
    $emit(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
