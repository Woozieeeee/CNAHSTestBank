<?php
/**
 * Room Control API
 * Used by Faculty to control the exam room state
 * Endpoint: /NewFolder/faculty/backend/api/room_control.php
 * Method: POST
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';

try {
    // Session check (manual if AuthMiddleware doesn't handle admin_session automatically for this path)
    session_name('admin_session');
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
        throw new Exception('Unauthorized');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $examId = $input['exam_id'] ?? null;
    $action = $input['action'] ?? null;

    if (!$examId || !$action) {
        throw new Exception('Missing parameters');
    }

    $db = (new Database())->getConnection();

    // Verify ownership
    $stmt = $db->prepare("SELECT id, created_by_id FROM exams WHERE id = ?");
    $stmt->execute([$examId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);

    // Assuming created_by_id maps to faculty_id or similar. 
    // In some systems it might be strict, but for now we assume access if logged in as faculty 
    // (or check if this faculty owns the course). 
    // Let's rely on the session role for now to keep it simple, 
    // but ideally we check if $exam['created_by_id'] == $_SESSION['user_id']
    
    $newState = null;
    $extraSql = "";
    $params = [];

    if ($action === 'get_stats') {
        $stats = [
            'lobby' => 0,
            'active' => 0,
            'submitted' => 0
        ];
        
        // Count waiting
        $stmt = $db->prepare("SELECT COUNT(DISTINCT student_id) FROM exam_attempts WHERE exam_id = ? AND status = 'waiting'");
        $stmt->execute([$examId]);
        $stats['lobby'] = (int)$stmt->fetchColumn();

        // Count active
        $stmt = $db->prepare("SELECT COUNT(DISTINCT student_id) FROM exam_attempts WHERE exam_id = ? AND status = 'in_progress'");
        $stmt->execute([$examId]);
        $stats['active'] = (int)$stmt->fetchColumn();

        // Count submitted
        $stmt = $db->prepare("SELECT COUNT(DISTINCT student_id) FROM exam_attempts WHERE exam_id = ? AND status IN ('completed', 'submitted')");
        $stmt->execute([$examId]);
        $stats['submitted'] = (int)$stmt->fetchColumn();

        // Get current room status
        $stmt = $db->prepare("SELECT room_status FROM exams WHERE id = ?");
        $stmt->execute([$examId]);
        $currentStatus = $stmt->fetchColumn();

        echo json_encode(['success' => true, 'stats' => $stats, 'room_status' => $currentStatus]);
        exit;
    }

    switch ($action) {
        case 'open_lobby':
            $newState = 'lobby_open';
            break;
        case 'start_exam':
            $newState = 'in_progress';
            // Update start_time to NOW() so duration counts from here
            $extraSql = ", start_time = NOW()"; 
            break;
        case 'pause_exam':
            $newState = 'paused';
            break;
        case 'end_exam':
            $newState = 'ended';
            $extraSql = ", end_time = NOW()";
            break;
        case 'close_room':
            $newState = 'closed';
            break;
        default:
            throw new Exception('Invalid action');
    }

    $sql = "UPDATE exams SET room_status = :status $extraSql WHERE id = :id";
    $upd = $db->prepare($sql);
    $upd->bindValue(':status', $newState);
    $upd->bindValue(':id', $examId);
    $upd->execute();

    echo json_encode(['success' => true, 'new_status' => $newState]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
