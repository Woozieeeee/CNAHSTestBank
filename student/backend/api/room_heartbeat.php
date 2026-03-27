<?php
// Session handled by auth_middleware
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

header('Content-Type: application/json');

try {
    // 1. Auth Check
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
        throw new Exception('Unauthorized');
    }
    $studentId = $_SESSION['user_id'];
    $examId = isset($_GET['exam_id']) ? $_GET['exam_id'] : null;

    if (!$examId) {
        throw new Exception('Missing exam ID');
    }

    // 2. Get Room Status
    $stmt = $pdo->prepare("SELECT mode, room_status FROM exams WHERE id = ? LIMIT 1");
    $stmt->execute([$examId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$exam) {
        throw new Exception('Exam not found');
    }

    $roomStatus = $exam['room_status'] ?? 'closed';
    $mode = $exam['mode'] ?? 'async';

    // 3. Update Heartbeat (in exam_sessions table)
    // Check if session exists for this user/exam
    // We use exam_sessions for live tracking
    $sessStmt = $pdo->prepare("SELECT id FROM exam_sessions WHERE exam_id = ? AND student_id = ? LIMIT 1");
    $sessStmt->execute([$examId, $studentId]);
    $sessionId = $sessStmt->fetchColumn();

    if ($sessionId) {
        // Update existing
        // Only transition from 'ready' to 'in_progress' if room is open
        // Do not overwrite 'completed' or 'terminated'
        $statusUpdate = "";
        if ($roomStatus === 'in_progress') {
             $statusUpdate = ", status = IF(status = 'ready', 'in_progress', status)";
        }
        
        $upd = $pdo->prepare("UPDATE exam_sessions SET last_heartbeat = NOW(), connection_status = 'active' $statusUpdate WHERE id = ?");
        $upd->execute([$sessionId]);
    } else {
        // Create new session record for lobby tracking
        // If room is waiting, status is 'ready'. If open, 'in_progress'.
        $initialStatus = ($roomStatus === 'in_progress') ? 'in_progress' : 'ready';
        
        $ins = $pdo->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, connection_status, last_heartbeat, started_at) VALUES (?, ?, ?, 'active', NOW(), NOW())");
        $ins->execute([$examId, $studentId, $initialStatus]);
    }

    echo json_encode([
        'success' => true,
        'room_status' => $roomStatus,
        'mode' => $mode
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
