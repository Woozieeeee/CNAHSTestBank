<?php
/**
 * Strict Exam Violation Monitoring System
 * Automatically terminates exams and assigns 0 score for violations
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Include database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Violation severity levels and termination thresholds
define('VIOLATION_SEVERITY_LOW', 'low');
define('VIOLATION_SEVERITY_MEDIUM', 'medium');
define('VIOLATION_SEVERITY_HIGH', 'high');
define('VIOLATION_SEVERITY_CRITICAL', 'critical');

// Termination thresholds
define('TERMINATION_THRESHOLD_IMMEDIATE', 1); // Immediate termination for critical violations
define('TERMINATION_THRESHOLD_ACCUMULATED', 2); // Termination after 2 violations (CHANGED FROM 3)
define('TERMINATION_TIME_WINDOW', 300); // 5 minutes window for accumulated violations
define('WARNING_THRESHOLD', 1); // Warning after 1 violation

/**
 * Log violation with strict monitoring - NEW STRICT POLICY: 2 VIOLATIONS = IMMEDIATE TERMINATION
 */
function logViolation($db, $examSessionId, $studentId, $violationType, $severity, $evidence, $immediateTerminate = false) {
    try {
        $db->beginTransaction();
        
        // Insert violation record
        $violationQuery = "INSERT INTO violations (exam_session_id, student_id, type, severity, description, status, detected_at, created_at, updated_at) 
                          VALUES (:exam_session_id, :student_id, :type, :severity, :description, 'active', NOW(), NOW(), NOW())";
        
        $stmt = $db->prepare($violationQuery);
        $stmt->execute([
            ':exam_session_id' => $examSessionId,
            ':student_id' => $studentId,
            ':type' => $violationType,
            ':severity' => $severity,
            ':description' => json_encode($evidence)
        ]);
        
        $violationId = $db->lastInsertId();
        
        // Check if immediate termination is required
        $shouldTerminate = false;
        $shouldWarn = false;
        $terminationReason = '';
        $warningReason = '';
        
        if ($immediateTerminate || $severity === VIOLATION_SEVERITY_CRITICAL) {
            $shouldTerminate = true;
            $terminationReason = "Critical violation: {$violationType}";
        } else {
            // Check accumulated violations for NEW STRICT 2-VIOLATION POLICY
            $accumulatedViolations = checkAccumulatedViolations($db, $examSessionId, $studentId);
            
            if ($accumulatedViolations == WARNING_THRESHOLD) {
                // FIRST VIOLATION: Issue immediate warning
                $shouldWarn = true;
                $warningReason = "WARNING: First violation detected - {$violationType}. One more violation will result in immediate exam termination.";
                
                // Send warning notification
                sendViolationWarning($db, $examSessionId, $studentId, $warningReason);
                
            } elseif ($accumulatedViolations >= TERMINATION_THRESHOLD_ACCUMULATED) {
                // SECOND VIOLATION: Immediate termination
                $shouldTerminate = true;
                $terminationReason = "STRICT POLICY VIOLATION: Second violation detected ({$violationType}) - Immediate termination required";
                
                // Send termination notification
                sendViolationTerminationNotice($db, $examSessionId, $studentId, $terminationReason);
            }
        }
        
        if ($shouldWarn) {
            // Log warning in exam session for real-time display to student
            logExamWarning($db, $examSessionId, $studentId, $warningReason);
        }
        
        if ($shouldTerminate) {
            terminateExam($db, $examSessionId, $studentId, $terminationReason, $violationId);
        }
        
        $db->commit();
        
        return [
            'success' => true,
            'violation_id' => $violationId,
            'warned' => $shouldWarn,
            'warning_reason' => $warningReason,
            'terminated' => $shouldTerminate,
            'termination_reason' => $terminationReason
        ];
        
    } catch (Exception $e) {
        $db->rollBack();
        throw new Exception("Failed to log violation: " . $e->getMessage());
    }
}

/**
 * Check accumulated violations within time window
 */
function checkAccumulatedViolations($db, $examSessionId, $studentId) {
    $query = "SELECT COUNT(*) as count 
              FROM violations 
              WHERE exam_session_id = :exam_session_id 
              AND student_id = :student_id 
              AND status = 'active' 
              AND severity IN ('medium', 'high', 'critical')
              AND detected_at >= DATE_SUB(NOW(), INTERVAL " . TERMINATION_TIME_WINDOW . " SECOND)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':exam_session_id' => $examSessionId,
        ':student_id' => $studentId
    ]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)$result['count'];
}

/**
 * Terminate exam with 0 score and mark as failed
 */
function terminateExam($db, $examSessionId, $studentId, $reason, $triggeringViolationId) {
    try {
        // Get exam session details
        $examQuery = "SELECT es.*, ex.title as exam_title, ex.course_id 
                     FROM exam_sessions es 
                     JOIN exams ex ON es.exam_id = ex.id 
                     WHERE es.id = :exam_session_id AND es.student_id = :student_id";
        
        $stmt = $db->prepare($examQuery);
        $stmt->execute([
            ':exam_session_id' => $examSessionId,
            ':student_id' => $studentId
        ]);
        
        $examSession = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$examSession) {
            throw new Exception("Exam session not found");
        }
        
        // Update exam session - terminate with 0 score
        $updateQuery = "UPDATE exam_sessions 
                               SET status = 'terminated', 
                                   score = 0, 
                                   ended_at = NOW(),
                                   termination_reason = :termination_reason,
                                   updated_at = NOW()
                               WHERE id = :exam_session_id";
        
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([
            ':termination_reason' => $reason,
            ':exam_session_id' => $examSessionId
        ]);
        
        // Insert termination record
        $terminationQuery = "INSERT INTO exam_terminations (exam_session_id, student_id, reason, triggering_violation_id, terminated_at, created_at) 
                            VALUES (:exam_session_id, :student_id, :reason, :triggering_violation_id, NOW(), NOW())";
        
        $stmt = $db->prepare($terminationQuery);
        $stmt->execute([
            ':exam_session_id' => $examSessionId,
            ':student_id' => $studentId,
            ':reason' => $reason,
            ':triggering_violation_id' => $triggeringViolationId
        ]);
        
        // Mark all other violations for this session as contributing to termination
        $updateViolationsQuery = "UPDATE violations 
                                 SET status = 'contributed_to_termination', 
                                     updated_at = NOW()
                                 WHERE exam_session_id = :exam_session_id 
                                 AND status = 'active'";
        
        $stmt = $db->prepare($updateViolationsQuery);
        $stmt->execute([':exam_session_id' => $examSessionId]);
        
        // Log the termination action
        logAction($db, $studentId, 'exam_terminated', 'exam_sessions', $examSessionId, [
            'reason' => $reason,
            'score' => 0,
            'triggering_violation_id' => $triggeringViolationId
        ]);
        
    } catch (Exception $e) {
        throw new Exception("Failed to terminate exam: " . $e->getMessage());
    }
}

/**
 * Log action for audit trail
 */
function logAction($db, $userId, $action, $table, $recordId, $details = []) {
    $query = "INSERT INTO audit_logs (user_id, action, table_name, record_id, details, created_at) 
              VALUES (:user_id, :action, :table_name, :record_id, :details, NOW())";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':user_id' => $userId,
        ':action' => $action,
        ':table_name' => $table,
        ':record_id' => $recordId,
        ':details' => json_encode($details)
    ]);
}

/**
 * Send violation warning notification to student
 */
function sendViolationWarning($db, $examSessionId, $studentId, $warningReason) {
    try {
        // Insert warning notification
        $notificationQuery = "INSERT INTO notifications (user_id, type, title, message, status, created_at) 
                              VALUES (:user_id, 'exam_warning', 'Exam Violation Warning', :message, 'unread', NOW())";
        
        $stmt = $db->prepare($notificationQuery);
        $stmt->execute([
            ':user_id' => $studentId,
            ':message' => $warningReason
        ]);
        
        // Log the warning action
        logAction($db, $studentId, 'exam_warning_sent', 'exam_sessions', $examSessionId, [
            'warning_reason' => $warningReason,
            'violation_count' => 1
        ]);
        
        // Send real-time warning through exam session
        logExamWarning($db, $examSessionId, $studentId, $warningReason);
        
    } catch (Exception $e) {
        error_log("Failed to send violation warning: " . $e->getMessage());
    }
}

/**
 * Send violation termination notice to student
 */
function sendViolationTerminationNotice($db, $examSessionId, $studentId, $terminationReason) {
    try {
        // Insert termination notification
        $notificationQuery = "INSERT INTO notifications (user_id, type, title, message, status, created_at) 
                              VALUES (:user_id, 'exam_terminated', 'Exam Terminated', :message, 'unread', NOW())";
        
        $stmt = $db->prepare($notificationQuery);
        $stmt->execute([
            ':user_id' => $studentId,
            ':message' => $terminationReason
        ]);
        
        // Log the termination action
        logAction($db, $studentId, 'exam_terminated_notice_sent', 'exam_sessions', $examSessionId, [
            'termination_reason' => $terminationReason,
            'violation_count' => 2
        ]);
        
    } catch (Exception $e) {
        error_log("Failed to send termination notice: " . $e->getMessage());
    }
}

/**
 * Log exam warning in session for real-time display
 */
function logExamWarning($db, $examSessionId, $studentId, $warningReason) {
    try {
        // Insert exam session warning record
        $warningQuery = "INSERT INTO exam_session_warnings (exam_session_id, student_id, warning_message, warning_type, created_at) 
                         VALUES (:exam_session_id, :student_id, :warning_message, 'violation_warning', NOW())";
        
        $stmt = $db->prepare($warningQuery);
        $stmt->execute([
            ':exam_session_id' => $examSessionId,
            ':student_id' => $studentId,
            ':warning_message' => $warningReason
        ]);
        
    } catch (Exception $e) {
        error_log("Failed to log exam warning: " . $e->getMessage());
    }
}

// Main request handling
try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $examSessionId = $input['exam_session_id'] ?? null;
        $studentId = $input['student_id'] ?? null;
        $violationType = $input['violation_type'] ?? null;
        $severity = $input['severity'] ?? VIOLATION_SEVERITY_MEDIUM;
        $evidence = $input['evidence'] ?? [];
        $immediateTerminate = $input['immediate_terminate'] ?? false;
        
        if (!$examSessionId || !$studentId || !$violationType) {
            throw new Exception('Missing required parameters: exam_session_id, student_id, violation_type');
        }
        
        $result = logViolation($db, $examSessionId, $studentId, $violationType, $severity, $evidence, $immediateTerminate);
        
        echo json_encode($result);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get violation statistics for monitoring
        $examSessionId = $_GET['exam_session_id'] ?? null;
        $studentId = $_GET['student_id'] ?? null;
        
        if (!$examSessionId || !$studentId) {
            throw new Exception('Missing exam_session_id or student_id');
        }
        
        // Get current violation count and status
        $query = "SELECT COUNT(*) as violation_count,
                         MAX(severity) as max_severity,
                         GROUP_CONCAT(DISTINCT type) as violation_types
                  FROM violations 
                  WHERE exam_session_id = :exam_session_id 
                  AND student_id = :student_id 
                  AND status = 'active'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':exam_session_id' => $examSessionId,
            ':student_id' => $studentId
        ]);
        
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'violation_count' => (int)$stats['violation_count'],
            'max_severity' => $stats['max_severity'],
            'violation_types' => $stats['violation_types'] ? explode(',', $stats['violation_types']) : [],
            'termination_threshold' => TERMINATION_THRESHOLD_ACCUMULATED,
            'time_window' => TERMINATION_TIME_WINDOW
        ]);
    }
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}