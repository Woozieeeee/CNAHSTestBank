<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Session handled by auth_middleware

// Enforce authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get current student ID
    $studentId = $_SESSION['user_id'] ?? null;
    if (!$studentId) {
        throw new Exception('Student not authenticated');
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Submit new appeal
        $input = json_decode(file_get_contents('php://input'), true);

        $eventId = $input['violation_id'] ?? $input['event_id'] ?? null;
        $reason = $input['reason'] ?? '';
        $evidence = $input['evidence'] ?? '';

        if (!$eventId || empty($reason)) {
            throw new Exception('Event ID and reason are required');
        }

        try {
            // Verify the event belongs to the student
            $verifyQuery = "SELECT id FROM exam_events WHERE id = :event_id AND user_id = :student_id";
            $verifyStmt = $db->prepare($verifyQuery);
            $verifyStmt->bindParam(':event_id', $eventId);
            $verifyStmt->bindParam(':student_id', $studentId);
            $verifyStmt->execute();

            if (!$verifyStmt->fetch()) {
                throw new Exception('Violation event not found or access denied');
            }

            // Check if appeal already exists
            $existingQuery = "SELECT id FROM violation_appeals WHERE event_id = :event_id AND student_id = :student_id";
            $existingStmt = $db->prepare($existingQuery);
            $existingStmt->bindParam(':event_id', $eventId);
            $existingStmt->bindParam(':student_id', $studentId);
            $existingStmt->execute();

            if ($existingStmt->fetch()) {
                throw new Exception('Appeal already submitted for this violation');
            }

            // Insert new appeal
            $insertQuery = "INSERT INTO violation_appeals (event_id, student_id, reason, evidence, status, created_at) 
                           VALUES (:event_id, :student_id, :reason, :evidence, 'pending', NOW())";
            $insertStmt = $db->prepare($insertQuery);
            $insertStmt->bindParam(':event_id', $eventId);
            $insertStmt->bindParam(':student_id', $studentId);
            $insertStmt->bindParam(':reason', $reason);
            $insertStmt->bindParam(':evidence', $evidence);
            $insertStmt->execute();

            $appealId = $db->lastInsertId();

            $response = [
                'success' => true,
                'message' => 'Appeal submitted successfully',
                'appeal_id' => $appealId
            ];
        } catch (PDOException $ex) {
            if ($ex->getCode() === '42S02') {
                // Missing table(s) — respond gracefully with 200 and actionable message
                $response = [
                    'success' => false,
                    'message' => 'Appeal tables are not set up yet. Please contact support or run the migration 20250923_create_violation_appeals_table.sql.'
                ];
            } else {
                throw $ex;
            }
        }
        
    } else {
        // GET request - fetch appeals
        try {
        $appealsQuery = "SELECT 
            va.id,
            va.violation_id,
            va.reason,
            va.evidence,
            va.status,
            va.created_at,
            va.response,
            va.responded_at,
            v.violation_type,
            e.title as exam_title,
            e.id as exam_id
            FROM violation_appeals va
            JOIN violations v ON va.violation_id = v.id
            LEFT JOIN exams e ON v.exam_id = e.id
            WHERE v.student_id = :student_id
            ORDER BY va.created_at DESC";
        
        $appealsStmt = $db->prepare($appealsQuery);
        $appealsStmt->bindParam(':student_id', $studentId);
        $appealsStmt->execute();
        $appeals = $appealsStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '42S02') {
                $appeals = [];
            } else {
                throw $ex;
            }
        }
        
        $response = [
            'success' => true,
            'data' => $appeals
        ];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
