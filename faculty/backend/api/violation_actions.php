<?php
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once __DIR__ . '/../../../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    $action = $input['action'] ?? null;
    $violationId = $input['violation_id'] ?? null;
    $violationIds = $input['violation_ids'] ?? [];
    
    if (!$action) {
        throw new Exception('Action is required');
    }
    
    // Get current user ID from session
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        throw new Exception('User not authenticated');
    }
    
    $db->beginTransaction();
    
    switch ($action) {
        case 'verify':
            $status = 'verified';
            $actionTaken = $input['action_taken'] ?? 'warning';
            $notes = $input['notes'] ?? '';
            
            $ids = !empty($violationIds) ? $violationIds : [$violationId];
            
            foreach ($ids as $id) {
                $updateQuery = "UPDATE violations 
                               SET status = :status,
                                   action_taken = :action_taken,
                                   notes = :notes,
                                   reviewed_by = :user_id,
                                   reviewed_at = NOW(),
                                   updated_at = NOW()
                               WHERE id = :id";
                
                $stmt = $db->prepare($updateQuery);
                $stmt->execute([
                    ':status' => $status,
                    ':action_taken' => $actionTaken,
                    ':notes' => $notes,
                    ':user_id' => $userId,
                    ':id' => $id
                ]);
                
                logAction($db, $userId, 'verify', 'violations', $id, [
                    'action_taken' => $actionTaken,
                    'notes' => $notes
                ]);
            }
            
            $message = count($ids) > 1 
                ? count($ids) . ' violations verified successfully' 
                : 'Violation verified successfully';
            break;
            
        case 'dismiss':
            $status = 'dismissed';
            $notes = $input['notes'] ?? '';
            
            // Handle single or bulk
            $ids = !empty($violationIds) ? $violationIds : [$violationId];
            
            foreach ($ids as $id) {
                $updateQuery = "UPDATE violations 
                               SET status = :status,
                                   notes = :notes,
                                   reviewed_by = :user_id,
                                   reviewed_at = NOW(),
                                   updated_at = NOW()
                               WHERE id = :id";
                
                $stmt = $db->prepare($updateQuery);
                $stmt->execute([
                    ':status' => $status,
                    ':notes' => $notes,
                    ':user_id' => $userId,
                    ':id' => $id
                ]);
                
                // Log action
                logAction($db, $userId, 'dismiss', 'violations', $id, [
                    'notes' => $notes
                ]);
            }
            
            $message = count($ids) > 1 
                ? count($ids) . ' violations dismissed successfully' 
                : 'Violation dismissed successfully';
            break;
            
        case 'update_status':
            if (!$violationId) {
                throw new Exception('Violation ID is required');
            }
            
            $status = $input['status'] ?? 'pending';
            
            $updateQuery = "UPDATE violations 
                           SET status = :status,
                               updated_at = NOW()
                           WHERE id = :id";
            
            $stmt = $db->prepare($updateQuery);
            $stmt->execute([
                ':status' => $status,
                ':id' => $violationId
            ]);
            
            // Log action
            logAction($db, $userId, 'update_status', 'violations', $violationId, [
                'new_status' => $status
            ]);
            
            $message = 'Violation status updated successfully';
            break;
            
        case 'add_note':
            if (!$violationId) {
                throw new Exception('Violation ID is required');
            }
            
            $notes = $input['notes'] ?? '';
            
            $updateQuery = "UPDATE violations 
                           SET notes = CONCAT(COALESCE(notes, ''), '\n\n', :notes),
                               updated_at = NOW()
                           WHERE id = :id";
            
            $stmt = $db->prepare($updateQuery);
            $stmt->execute([
                ':notes' => '[' . date('Y-m-d H:i:s') . '] ' . $notes,
                ':id' => $violationId
            ]);
            
            // Log action
            logAction($db, $userId, 'add_note', 'violations', $violationId, [
                'note' => $notes
            ]);
            
            $message = 'Note added successfully';
            break;
            
        case 'update_severity':
            if (!$violationId) {
                throw new Exception('Violation ID is required');
            }
            
            $severity = $input['severity'] ?? 'medium';
            
            $updateQuery = "UPDATE violations 
                           SET severity = :severity,
                               updated_at = NOW()
                           WHERE id = :id";
            
            $stmt = $db->prepare($updateQuery);
            $stmt->execute([
                ':severity' => $severity,
                ':id' => $violationId
            ]);
            
            // Log action
            logAction($db, $userId, 'update_severity', 'violations', $violationId, [
                'new_severity' => $severity
            ]);
            
            $message = 'Violation severity updated successfully';
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function getViolationWithSession($db, $violationId) {
    $sql = "SELECT v.id, v.action_taken, v.exam_session_id 
            FROM violations v 
            WHERE v.id = :id 
            LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $violationId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function applyScorePenaltyForSession($db, $userId, $examSessionId, $violationId) {
    $sql = "SELECT id, score FROM exam_sessions WHERE id = :id LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $examSessionId]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$session) {
        return;
    }
    $originalScore = $session['score'];
    if ($originalScore === null || $originalScore === '') {
        return;
    }
    $originalScore = (float)$originalScore;
    $newScore = max(0, round($originalScore * 0.9, 2));
    if ($newScore === $originalScore) {
        return;
    }
    $update = "UPDATE exam_sessions 
               SET score = :score,
                   updated_at = NOW()
               WHERE id = :id";
    $stmt = $db->prepare($update);
    $stmt->execute([
        ':score' => $newScore,
        ':id' => $examSessionId
    ]);
    logAction($db, $userId, 'apply_penalty', 'exam_sessions', $examSessionId, [
        'violation_id' => $violationId,
        'original_score' => $originalScore,
        'new_score' => $newScore,
        'penalty_percent' => 10
    ]);
}

function markExamFailedForSession($db, $userId, $examSessionId, $violationId) {
    $sql = "SELECT id, score, termination_reason FROM exam_sessions WHERE id = :id LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $examSessionId]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$session) {
        return;
    }
    $originalScore = $session['score'];
    $reason = $session['termination_reason'] ?: 'Marked as failed due to verified violation #' . $violationId;
    $update = "UPDATE exam_sessions 
               SET score = 0,
                   termination_reason = :reason,
                   updated_at = NOW()
               WHERE id = :id";
    $stmt = $db->prepare($update);
    $stmt->execute([
        ':reason' => $reason,
        ':id' => $examSessionId
    ]);
    logAction($db, $userId, 'mark_failed', 'exam_sessions', $examSessionId, [
        'violation_id' => $violationId,
        'original_score' => $originalScore,
        'new_score' => 0,
        'reason' => $reason
    ]);
}

function logAction($db, $userId, $action, $resource, $resourceId, $details = []) {
    try {
        $logQuery = "INSERT INTO audit_logs (user_id, action, resource, resource_id, details, ip_address, user_agent, created_at)
                     VALUES (:user_id, :action, :resource, :resource_id, :details, :ip, :user_agent, NOW())";
        
        $stmt = $db->prepare($logQuery);
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':resource' => $resource,
            ':resource_id' => $resourceId,
            ':details' => json_encode($details),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (Exception $e) {
        // Log error but don't fail the main operation
        error_log('Failed to log action: ' . $e->getMessage());
    }
}
?>
