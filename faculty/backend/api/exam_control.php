<?php
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

header('Content-Type: application/json');

try {
    // 1. Auth Check
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
        throw new Exception('Unauthorized');
    }
    $facultyId = $_SESSION['user_id'];
    
    // 2. Input Validation
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? null;
    $examId = $input['exam_id'] ?? $_GET['exam_id'] ?? null;

    if (!$examId) {
        throw new Exception('Missing exam ID');
    }

    // Verify ownership
    $stmt = $pdo->prepare("SELECT id, mode, room_status FROM exams WHERE id = ? AND created_by_id = ? LIMIT 1");
    $stmt->execute([$examId, $facultyId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$exam) {
        throw new Exception('Exam not found or access denied');
    }

    if ($action === 'get_status') {
        // Just return status and stats
        $stats = getRoomStats($pdo, $examId);
        echo json_encode([
            'success' => true,
            'room_status' => $exam['room_status'],
            'stats' => $stats
        ]);
        exit;
    }

    if ($action === 'update_status') {
        $newStatus = $input['status'] ?? null;
        $validStatuses = ['closed', 'lobby_open', 'in_progress', 'paused', 'ended'];
        
        if (!in_array($newStatus, $validStatuses)) {
            throw new Exception('Invalid status');
        }

        $upd = $pdo->prepare("UPDATE exams SET room_status = ? WHERE id = ?");
        $upd->execute([$newStatus, $examId]);
        
        echo json_encode(['success' => true, 'room_status' => $newStatus]);
        exit;
    }

    throw new Exception('Invalid action');

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function getRoomStats($pdo, $examId) {
    // Count active connections in the last 30 seconds
    $window = date('Y-m-d H:i:s', time() - 30);
    
    // Lobby count: connected but not started (or just connected)
    // We can use exam_sessions.connection_status = 'active' AND last_heartbeat > window
    
    // Active/Taking: status = 'in_progress'
    // Submitted: status = 'completed'
    
    // Let's count
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN connection_status = 'active' AND last_heartbeat > ? THEN 1 END) as online,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as active_taking,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as submitted
        FROM exam_sessions 
        WHERE exam_id = ?
    ");
    $stmt->execute([$window, $examId]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Refine 'Lobby' vs 'Taking'
    // Lobby = Online minus those who are taking (roughly, or just raw online count)
    // Actually, 'online' is anyone sending heartbeats.
    // If exam is in lobby mode, everyone online is in lobby.
    // If exam is in progress, online could be taking.
    
    return [
        'lobby' => $res['online'], // For simplicity, just show online count
        'active' => $res['active_taking'],
        'submitted' => $res['submitted']
    ];
}
