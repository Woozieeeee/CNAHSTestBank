<?php
// Submit adaptive level result for the current student
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/AdaptiveExamService.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    AuthMiddleware::requireRole('student');
    $studentId = (string)AuthMiddleware::getCurrentUserId();

    $input = $_POST + (json_decode(file_get_contents('php://input'), true) ?: []);
    $flowId = isset($input['flowId']) ? (int)$input['flowId'] : 0;
    $levelIndex = isset($input['levelIndex']) ? (int)$input['levelIndex'] : 0;
    $passed = isset($input['passed']) ? (bool)$input['passed'] : null;

    if ($flowId <= 0 || $levelIndex <= 0 || $passed === null) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'flowId, levelIndex, and passed are required']);
        exit;
    }

    $pdo = (new Database())->getConnection();
    $svc = new AdaptiveExamService($pdo);

    // Sequence and paused checks
    [$ok, $reason] = $svc->canAttemptLevel($studentId, $flowId, $levelIndex);
    if (!$ok) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => $reason ?: 'Not allowed']);
        exit;
    }
    [$paused, $pausedReason] = $svc->isLevelPaused($flowId, $levelIndex);
    if ($paused) {
        http_response_code(423); // Locked
        echo json_encode(['success' => false, 'message' => $pausedReason ?: 'Level is paused']);
        exit;
    }

    // Submit and advance/block
    $result = $svc->submitResult($studentId, $flowId, $levelIndex, $passed);

    // Anomaly detection and auto-pause
    // Rule: if pass rate > 1.5 * threshold and > 50%, pause
    try {
        $pdo->beginTransaction();
        $thrStmt = $pdo->prepare('SELECT pass_threshold FROM exam_adaptive_levels WHERE flow_id=? AND level_index=?');
        $thrStmt->execute([$flowId, $levelIndex]);
        $thr = $thrStmt->fetch(PDO::FETCH_ASSOC);
        if ($thr && isset($thr['pass_threshold'])) {
            $threshold = (float)$thr['pass_threshold'];
            $st = $pdo->prepare('SELECT attempts_count, passed_count FROM exam_adaptive_stats WHERE flow_id=? AND level_index=?');
            $st->execute([$flowId, $levelIndex]);
            $s = $st->fetch(PDO::FETCH_ASSOC);
            if ($s && (int)$s['attempts_count'] > 0) {
                $passRate = ((int)$s['passed_count'] / (int)$s['attempts_count']) * 100.0;
                if ($passRate > max(50.0, 1.5 * $threshold)) {
                    // Ensure paused columns exist before update
                    $cols = $pdo->query('DESCRIBE exam_adaptive_stats')->fetchAll(PDO::FETCH_COLUMN);
                    if (in_array('paused', $cols, true)) {
                        $msg = 'Auto-paused due to anomaly: pass rate ' . round($passRate,1) . '% vs threshold ' . $threshold . '%';
                        if (in_array('paused_reason', $cols, true)) {
                            $pdo->prepare('UPDATE exam_adaptive_stats SET paused=1, paused_reason=? WHERE flow_id=? AND level_index=?')->execute([$msg, $flowId, $levelIndex]);
                        } else {
                            $pdo->prepare('UPDATE exam_adaptive_stats SET paused=1 WHERE flow_id=? AND level_index=?')->execute([$flowId, $levelIndex]);
                        }
                        $result['auto_paused'] = true;
                        $result['auto_paused_reason'] = $msg;
                    }
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $ie) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // non-fatal: include info for logs only
    }

    echo json_encode(['success' => true] + $result);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
