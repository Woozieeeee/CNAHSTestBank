<?php
// Start or resume an adaptive flow for the current student
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/AdaptiveExamService.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    AuthMiddleware::requireRole('student');
    $studentId = (string)AuthMiddleware::getCurrentUserId();

    $input = $_POST + (json_decode(file_get_contents('php://input'), true) ?: []);
    $flowId = isset($input['flowId']) ? (int)$input['flowId'] : 0;
    if ($flowId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'flowId is required']);
        exit;
    }

    $pdo = (new Database())->getConnection();
    $svc = new AdaptiveExamService($pdo);

    // Ensure flow exists
    $stmt = $pdo->prepare('SELECT id, name FROM exam_adaptive_flows WHERE id=? LIMIT 1');
    $stmt->execute([$flowId]);
    $flow = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$flow) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Flow not found']);
        exit;
    }

    $level = $svc->beginOrResume($studentId, $flowId);
    [$ok, $reason] = $svc->canAttemptLevel($studentId, $flowId, $level);

    echo json_encode([
        'success' => true,
        'flow' => [ 'id' => $flow['id'], 'name' => $flow['name'] ],
        'currentLevel' => $level,
        'allowed' => $ok,
        'reason' => $reason,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
