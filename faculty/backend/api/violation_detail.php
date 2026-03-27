<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get violation ID from URL
    $violationId = $_GET['id'] ?? null;
    
    if (!$violationId) {
        throw new Exception('Violation ID is required');
    }
    
    // Get detailed violation information
    $query = "SELECT 
                v.id,
                v.violation_type,
                v.status,
                v.severity,
                v.created_at,
                v.updated_at,
                v.evidence_data,
                v.description,
                v.action_taken,
                v.reviewed_by,
                v.reviewed_at,
                v.notes,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                u.id_number as student_number,
                u.id as student_id,
                u.email as student_email,
                e.title as exam_title,
                e.id as exam_id,
                e.duration as exam_duration,
                es.id as exam_session_id,
                es.score as exam_score,
                es.start_time as session_start,
                es.end_time as session_end,
                es.status as session_status,
                CONCAT(reviewer.first_name, ' ', reviewer.last_name) as reviewer_name
              FROM violations v 
              LEFT JOIN exam_sessions es ON v.exam_session_id = es.id
              LEFT JOIN users u ON es.user_id = u.id 
              LEFT JOIN exams e ON es.exam_id = e.id
              LEFT JOIN users reviewer ON v.reviewed_by = reviewer.id
              WHERE v.id = :violation_id AND u.role = 'student'";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':violation_id', $violationId, PDO::PARAM_INT);
    $stmt->execute();
    
    $violation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$violation) {
        throw new Exception('Violation not found');
    }
    
    // Parse evidence data if it's JSON
    $evidenceData = null;
    if (!empty($violation['evidence_data'])) {
        $evidenceData = json_decode($violation['evidence_data'], true);
    }
    
    // Get violation history/audit trail
    $historyQuery = "SELECT 
                        ah.action,
                        ah.details,
                        ah.created_at,
                        CONCAT(u.first_name, ' ', u.last_name) as performed_by
                     FROM audit_logs ah
                     LEFT JOIN users u ON ah.user_id = u.id
                     WHERE ah.resource = 'violations' 
                     AND ah.resource_id = :violation_id
                     ORDER BY ah.created_at DESC";
    
    $historyStmt = $db->prepare($historyQuery);
    $historyStmt->bindValue(':violation_id', $violationId, PDO::PARAM_INT);
    $historyStmt->execute();
    $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get student's other violations
    $otherViolationsQuery = "SELECT 
                                v2.id,
                                v2.violation_type,
                                v2.status,
                                v2.created_at,
                                e2.title as exam_title
                             FROM violations v2
                             LEFT JOIN exam_sessions es2 ON v2.exam_session_id = es2.id
                             LEFT JOIN exams e2 ON es2.exam_id = e2.id
                             WHERE es2.user_id = :student_id 
                             AND v2.id != :violation_id
                             ORDER BY v2.created_at DESC
                             LIMIT 5";
    
    $otherStmt = $db->prepare($otherViolationsQuery);
    $otherStmt->bindValue(':student_id', $violation['student_id'], PDO::PARAM_INT);
    $otherStmt->bindValue(':violation_id', $violationId, PDO::PARAM_INT);
    $otherStmt->execute();
    $otherViolations = $otherStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format response
    $response = [
        'success' => true,
        'data' => [
            'violation' => [
                'id' => $violation['id'],
                'type' => $violation['violation_type'],
                'status' => $violation['status'],
                'severity' => $violation['severity'] ?? 'medium',
                'description' => $violation['description'],
                'action_taken' => $violation['action_taken'],
                'notes' => $violation['notes'],
                'created_at' => $violation['created_at'],
                'updated_at' => $violation['updated_at'],
                'reviewed_by' => $violation['reviewer_name'],
                'reviewed_at' => $violation['reviewed_at']
            ],
            'student' => [
                'id' => $violation['student_id'],
                'name' => $violation['student_name'],
                'id_number' => $violation['student_number'],
                'email' => $violation['student_email']
            ],
            'exam' => [
                'id' => $violation['exam_id'],
                'title' => $violation['exam_title'],
                'duration' => $violation['exam_duration']
            ],
            'session' => [
                'id' => $violation['exam_session_id'],
                'score' => $violation['exam_score'],
                'start_time' => $violation['session_start'],
                'end_time' => $violation['session_end'],
                'status' => $violation['session_status']
            ],
            'evidence' => $evidenceData,
            'history' => $history,
            'other_violations' => array_map(function($v) {
                return [
                    'id' => $v['id'],
                    'type' => $v['violation_type'],
                    'status' => $v['status'],
                    'exam' => $v['exam_title'],
                    'date' => date('M j, Y', strtotime($v['created_at']))
                ];
            }, $otherViolations)
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
