<?php
/**
 * Overall Grade API (formerly GPA)
 *
 * Endpoint: /NewFolder/student/backend/api/gpa.php
 * Method: GET
 * Returns the student's overall grade derived from the same completed-exam data
 * used by the Performance charts. Also keeps GPA-style numeric (4.0 scale) for
 * backward compatibility with the dashboard JS.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../../../auth/auth_middleware.php';
try { AuthMiddleware::requireRole('student'); }
catch (Throwable $e) {
    http_response_code($e->getCode() ?: 401);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

$studentId = AuthMiddleware::getCurrentUserId();

$currentPercent = null; // 0-100 average from completed exams (last 90 days)
$currentGpa = null;     // 0.0-4.0 derived from percent/25 for backward compat
$delta = null;          // optional (vs last period/semester if available)
$trend = null;          // 'up' | 'down' | 'flat'
$completedCount = 0;    // number of completed exams in window
$missedCount = 0;       // number of missed exams in window
$window = 'last_90_days';

// Letter conversion identical to dashboard client helper
$letterFromPercent = function($p) {
    if ($p === null) return '--';
    if ($p >= 97) return 'A+'; if ($p >= 93) return 'A'; if ($p >= 90) return 'A-';
    if ($p >= 87) return 'B+'; if ($p >= 83) return 'B'; if ($p >= 80) return 'B-';
    if ($p >= 77) return 'C+'; if ($p >= 73) return 'C'; if ($p >= 70) return 'C-';
    if ($p >= 67) return 'D+'; if ($p >= 63) return 'D'; if ($p >= 60) return 'D-';
    return 'F';
};

try {
    require_once __DIR__ . '/../../../config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    if ($pdo && $studentId) {
        // Define window bounds (server local time assumed aligned to Asia/Manila via db_config)
        $windowStart = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->modify('-90 days')->format('Y-m-d H:i:s');
        $nowTs = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s');
        // Detect which table to read completed attempts from
        $hasStates = false; $hasSessions = false;
        try { $hasStates = (bool)$pdo->query("SHOW TABLES LIKE 'exam_session_states'")->fetchColumn(); } catch (Throwable $_) {}
        try { $hasSessions = (bool)$pdo->query("SHOW TABLES LIKE 'exam_sessions'")->fetchColumn(); } catch (Throwable $_) {}

        $scores = [];
        if ($hasStates) {
            // Prefer states if it has score_percent
            $cols = $pdo->query("SHOW COLUMNS FROM exam_session_states")->fetchAll(PDO::FETCH_COLUMN);
            $cols = array_map('strtolower', $cols ?: []);
            $hasScore = in_array('score_percent', $cols, true);
            $hasStatus = in_array('status', $cols, true);
            $hasSubmittedAt = in_array('submitted_at', $cols, true);
            $condCompleted = $hasStatus ? "(status = 'submitted'" . ($hasSubmittedAt ? " OR submitted_at IS NOT NULL)" : ")") : ($hasSubmittedAt ? 'submitted_at IS NOT NULL' : '1=0');
            if ($hasScore) {
                // Filter to last 90 days using submitted_at when available; fallback to updated_at
                $dateCol = $hasSubmittedAt ? 'submitted_at' : ($hasStatus ? 'updated_at' : null);
                if ($dateCol) {
                    $sql = "SELECT score_percent FROM exam_session_states WHERE (student_id = :uid OR user_id = :uid) AND {$condCompleted} AND score_percent IS NOT NULL AND {$dateCol} BETWEEN :ws AND :now";
                    $st = $pdo->prepare($sql); $st->execute([':uid' => $studentId, ':ws' => $windowStart, ':now' => $nowTs]);
                } else {
                    $sql = "SELECT score_percent FROM exam_session_states WHERE (student_id = :uid OR user_id = :uid) AND {$condCompleted} AND score_percent IS NOT NULL";
                    $st = $pdo->prepare($sql); $st->execute([':uid' => $studentId]);
                }
                $scores = array_map('floatval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
                $completedCount = count($scores);
            }
        }
        if (!$scores && $hasSessions) {
            // Fallback to sessions if it has score_percent or score
            $cols = $pdo->query("SHOW COLUMNS FROM exam_sessions")->fetchAll(PDO::FETCH_COLUMN);
            $cols = array_map('strtolower', $cols ?: []);
            $hasScorePercent = in_array('score_percent', $cols, true);
            $hasScore = $hasScorePercent || in_array('score', $cols, true) || in_array('final_score', $cols, true);
            $scoreCol = $hasScorePercent ? 'score_percent' : (in_array('score', $cols, true) ? 'score' : (in_array('final_score', $cols, true) ? 'final_score' : null));
            $hasStatus = in_array('status', $cols, true);
            $hasCompletedAt = in_array('completed_at', $cols, true);
            $condCompleted = $hasStatus ? "(status IN ('completed','submitted','finished'))" : ($hasCompletedAt ? 'completed_at IS NOT NULL' : '1=0');
            if ($hasScore && $scoreCol) {
                $dateCol = $hasCompletedAt ? 'completed_at' : ($hasStatus ? 'updated_at' : null);
                if ($dateCol) {
                    $sql = "SELECT {$scoreCol} FROM exam_sessions WHERE (student_id = :uid OR user_id = :uid) AND {$condCompleted} AND {$scoreCol} IS NOT NULL AND {$dateCol} BETWEEN :ws AND :now";
                    $st = $pdo->prepare($sql); $st->execute([':uid' => $studentId, ':ws' => $windowStart, ':now' => $nowTs]);
                } else {
                    $sql = "SELECT {$scoreCol} FROM exam_sessions WHERE (student_id = :uid OR user_id = :uid) AND {$condCompleted} AND {$scoreCol} IS NOT NULL";
                    $st = $pdo->prepare($sql); $st->execute([':uid' => $studentId]);
                }
                $scores = array_map('floatval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
                $completedCount = count($scores);
            }
        }

        if ($scores && count($scores) > 0) {
            $sum = array_sum($scores); $count = count($scores);
            $currentPercent = $count > 0 ? ($sum / $count) : null;
            if ($currentPercent !== null) { $currentGpa = round($currentPercent / 25, 2); }
        }

        // Missed exams in the same window (exams ended between windowStart and now with no submitted attempt)
        try {
            $hasExams = (bool)$pdo->query("SHOW TABLES LIKE 'exams'")->fetchColumn();
            if ($hasExams) {
                $examCols = $pdo->query("SHOW COLUMNS FROM exams")->fetchAll(PDO::FETCH_COLUMN);
                $examCols = array_map('strtolower', $examCols ?: []);
                $hasEnd = in_array('end_time', $examCols, true) || in_array('available_until', $examCols, true);
                $endCol = in_array('end_time', $examCols, true) ? 'end_time' : (in_array('available_until', $examCols, true) ? 'available_until' : null);
                $idCol = in_array('id', $examCols, true) ? 'id' : (in_array('exam_id', $examCols, true) ? 'exam_id' : null);
                $hasStatusCol = in_array('status', $examCols, true);
                if ($hasEnd && $endCol && $idCol) {
                    // Prefer session_states existence for NOT EXISTS check
                    $condSubmitted = "(s.status = 'submitted'";
                    $stateCols = $pdo->query("SHOW COLUMNS FROM exam_session_states")->fetchAll(PDO::FETCH_COLUMN);
                    $stateCols = array_map('strtolower', $stateCols ?: []);
                    if (in_array('submitted_at', $stateCols, true)) { $condSubmitted .= " OR s.submitted_at IS NOT NULL"; }
                    $condSubmitted .= ")";
                    $sqlMiss = "SELECT COUNT(*) FROM exams e\n                                 WHERE " . ($hasStatusCol ? "COALESCE(e.status,'draft') IN ('active','scheduled') AND " : "") .
                               " e.{$endCol} BETWEEN :ws AND :now\n                                   AND NOT EXISTS (\n                                       SELECT 1 FROM exam_session_states s\n                                       WHERE (s.student_id = :uid OR s.user_id = :uid)\n                                         AND (s.exam_id = e.{$idCol} OR s.exam_id = CAST(e.{$idCol} AS CHAR))\n                                         AND {$condSubmitted}\n                                   )";
                    $stMiss = $pdo->prepare($sqlMiss);
                    $stMiss->execute([':ws' => $windowStart, ':now' => $nowTs, ':uid' => $studentId]);
                    $missedCount = (int)$stMiss->fetchColumn();
                }
            }
        } catch (Throwable $__) { /* ignore missed calc if schema incomplete */ }

        // Optional: compute delta vs previous window (last 90d vs previous 90d)
        // Keep lightweight; if not feasible, leave null so UI hides it.
    }
} catch (Throwable $e) {
    if (is_dir(__DIR__ . '/../../../logs')) {
        error_log('[gpa_api] ' . $e->getMessage(), 3, __DIR__ . '/../../../logs/student_gpa_api.log');
    }
}

echo json_encode([
    'success' => true,
    'studentId' => $studentId,
    // Backward-compat numeric used by dashboard.js (toFixed applied in UI)
    'current_gpa' => $currentGpa,
    'delta_from_last_sem' => $delta,
    'trend' => $trend,
    // Extras for richer UI/consistency with Performance
    'current_percent' => $currentPercent,
    'current_letter' => $letterFromPercent($currentPercent),
    'completed_count' => $completedCount,
    'missed_count' => $missedCount,
    'window' => $window,
]);
?>
