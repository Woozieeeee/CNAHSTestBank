<?php
/**
 * List Hidden Completed Exams API
 * Endpoint: /NewFolder/student/backend/api/list_hidden_completed.php
 * Method: GET
 * Auth: student
 *
 * Response JSON:
 *  {
 *    "success": true,
 *    "items": [
 *      { exam_id, name, course, date_taken, score_percent, is_submitted }
 *    ]
 *  }
 */

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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

try {
    $db = (new Database())->getConnection();

    // Discover columns in exam_sessions table
    $colsStmt = $db->query('SHOW COLUMNS FROM exam_sessions');
    if (!$colsStmt) {
        throw new Exception('exam_sessions table not found');
    }
    $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
    $hasHidden   = in_array('hidden', $cols, true);
    $hasStudent  = in_array('student_id', $cols, true);
    $hasUser     = in_array('user_id', $cols, true);
    $hasStatus   = in_array('status', $cols, true);
    $hasCompletedAt = in_array('completed_at', $cols, true);
    $scoreCol = in_array('score_percent', $cols, true) ? 'score_percent' : (in_array('score', $cols,true) ? 'score' : null);

    if (!$hasHidden) {
        $emit(['success' => false, 'message' => 'Hidden column not present; run migrations first.'], 400);
    }

    $studentId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($studentId <= 0) {
        $emit(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    // Build dynamic student condition (support schemas with both student_id and user_id)
    $studentCond = '';
    if ($hasStudent && $hasUser) {
        $studentCond = '(s.student_id = :sid OR s.user_id = :sid)';
    } elseif ($hasStudent) {
        $studentCond = 's.student_id = :sid';
    } elseif ($hasUser) {
        $studentCond = 's.user_id = :sid';
    } else {
        $emit(['success' => false, 'message' => 'Cannot detect student column in exam_sessions.'], 500);
    }

    // Remove status filter for broader compatibility
    $statusCond = '';

    // Build SQL
    $idCol = null; $titleCol = null;
    // Detect exams table columns for join
    try {
        $examCols = $db->query('SHOW COLUMNS FROM exams')->fetchAll(PDO::FETCH_COLUMN);
        $idCol = in_array('id', $examCols, true) ? 'id' : (in_array('exam_id', $examCols, true) ? 'exam_id' : null);
        $titleCol = in_array('title', $examCols, true) ? 'title' : (in_array('name', $examCols, true) ? 'name' : null);
    } catch (Throwable $e) {
        $idCol = null; $titleCol = null;
    }

    if ($idCol && $titleCol) {
        $sql = "SELECT s.exam_id AS exam_id, s." . ($hasCompletedAt ? 'completed_at' : 'updated_at') . " AS date_taken, " . ($scoreCol ? "s.{$scoreCol} AS score_percent, " : "NULL AS score_percent, ") . "e.{$titleCol} AS name
                FROM exam_sessions s
                LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                WHERE {$studentCond} AND s.hidden = 1{$statusCond}
                ORDER BY " . ($hasCompletedAt ? 's.completed_at' : 's.updated_at') . " DESC";
    } else {
        $sql = "SELECT s.exam_id AS exam_id, s." . ($hasCompletedAt ? 'completed_at' : 'updated_at') . " AS date_taken, " . ($scoreCol ? "s.{$scoreCol} AS score_percent" : 'NULL AS score_percent') . "
                FROM exam_sessions s
                WHERE {$studentCond} AND s.hidden = 1{$statusCond}
                ORDER BY " . ($hasCompletedAt ? 's.completed_at' : 's.updated_at') . " DESC";
    }

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':sid', (string)$studentId, PDO::PARAM_STR);
    $stmt->execute();

    $items = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $items[] = [
            'exam_id'       => (string)$row['exam_id'],
            'name'          => (string)($row['name'] ?? ''),
            'course'        => null,
            'date_taken'    => isset($row['date_taken']) ? date('c', strtotime($row['date_taken'])) : null,
            'score_percent' => isset($row['score_percent']) ? (int)$row['score_percent'] : null,
            'is_submitted'  => true,
        ];
    }

    // Fallback for legacy schemas: exam_session_states may hold hidden flag
    if (empty($items)) {
        try {
            $stateColsStmt = $db->query('SHOW COLUMNS FROM exam_session_states');
            if ($stateColsStmt) {
                $stateCols = $stateColsStmt->fetchAll(PDO::FETCH_COLUMN);
                if (in_array('hidden', $stateCols, true)) {
                    $stateHasStudent = in_array('student_id', $stateCols, true);
                    $stateHasUser    = in_array('user_id',    $stateCols, true);
                    $stateHasSubmittedAt = in_array('submitted_at', $stateCols, true);
                    // Build dynamic student condition
                    $stateStudentCond = '';
                    if ($stateHasStudent && $stateHasUser) {
                        $stateStudentCond = '(s.student_id = :sid OR s.user_id = :sid)';
                    } elseif ($stateHasStudent) {
                        $stateStudentCond = 's.student_id = :sid';
                    } elseif ($stateHasUser) {
                        $stateStudentCond = 's.user_id = :sid';
                    }
                    if ($stateStudentCond) {
                        $stateScoreCol = in_array('score_percent', $stateCols, true) ? 'score_percent' : (in_array('score', $stateCols, true) ? 'score' : null);
                        if ($idCol && $titleCol) {
                            $sqlState = "SELECT s.exam_id AS exam_id, s." . ($stateHasSubmittedAt ? 'submitted_at' : 'updated_at') . " AS date_taken, " . ($stateScoreCol ? "s.{$stateScoreCol} AS score_percent, " : "NULL AS score_percent, ") . "e.{$titleCol} AS name
                                          FROM exam_session_states s
                                          LEFT JOIN exams e ON e.{$idCol} = s.exam_id
                                          WHERE {$stateStudentCond} AND s.hidden = 1
                                          ORDER BY " . ($stateHasSubmittedAt ? 's.submitted_at' : 's.updated_at') . " DESC";
                        } else {
                            $sqlState = "SELECT s.exam_id AS exam_id, s." . ($stateHasSubmittedAt ? 'submitted_at' : 'updated_at') . " AS date_taken, " . ($stateScoreCol ? "s.{$stateScoreCol} AS score_percent" : 'NULL AS score_percent') . "
                                          FROM exam_session_states s
                                          WHERE {$stateStudentCond} AND s.hidden = 1
                                          ORDER BY " . ($stateHasSubmittedAt ? 's.submitted_at' : 's.updated_at') . " DESC";
                        }
                        $stmtState = $db->prepare($sqlState);
                        $stmtState->bindValue(':sid', (string)$studentId, PDO::PARAM_STR);
                        $stmtState->execute();
                        foreach ($stmtState->fetchAll(PDO::FETCH_ASSOC) as $row) {
                            $items[] = [
                                'exam_id'       => (string)$row['exam_id'],
                                'name'          => (string)($row['name'] ?? ''),
                                'course'        => null,
                                'date_taken'    => isset($row['date_taken']) ? date('c', strtotime($row['date_taken'])) : null,
                                'score_percent' => isset($row['score_percent']) ? (int)$row['score_percent'] : null,
                                'is_submitted'  => true,
                            ];
                        }
                    }
                }
            }
        } catch (Throwable $_) { /* ignore fallback errors */ }
    }

    $emit(['success' => true, 'items' => $items]);
} catch (Throwable $e) {
    $emit(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
