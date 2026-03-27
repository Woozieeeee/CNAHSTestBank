<?php
// Get current adaptive status for the current student and flow
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/AdaptiveExamService.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    AuthMiddleware::requireRole('student');
    $studentId = (string)AuthMiddleware::getCurrentUserId();

    $flowId = isset($_GET['flowId']) ? (int)$_GET['flowId'] : 0;
    if ($flowId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'flowId is required']);
        exit;
    }

    $pdo = (new Database())->getConnection();
    $svc = new AdaptiveExamService($pdo);

    $level = $svc->beginOrResume($studentId, $flowId);
    [$ok, $reason] = $svc->canAttemptLevel($studentId, $flowId, $level);

    // Also include paused flag for the current level
    [$paused, $pausedReason] = $svc->isLevelPaused($flowId, $level);

    echo json_encode([
        'success' => true,
        'currentLevel' => $level,
        'allowed' => $ok && !$paused,
        'blocked_reason' => $ok ? ($paused ? ($pausedReason ?: 'Paused') : null) : $reason,
        'paused' => $paused,
        'paused_reason' => $pausedReason,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
