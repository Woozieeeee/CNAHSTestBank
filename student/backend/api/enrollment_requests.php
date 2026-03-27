<?php
/**
 * Student Enrollment Request API
 * Allows students to request enrollment in courses/sections
 * Faculty must approve before enrollment is finalized
 */

header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

try {
    AuthMiddleware::requireRole('student');
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Database
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'"
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$studentId = $_SESSION['user_id'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

// GET - List student's enrollment requests
if ($method === 'GET') {
    try {
        $status = $_GET['status'] ?? null;
        
        $sql = "SELECT 
                    er.id,
                    er.course_name,
                    er.section,
                    er.faculty_id,
                    er.status,
                    er.requested_at,
                    er.processed_at,
                    er.notes,
                    CONCAT(u.first_name, ' ', u.last_name) as faculty_name,
                    u.email as faculty_email
                FROM enrollment_requests er
                LEFT JOIN users u ON er.faculty_id = u.id
                WHERE er.student_id = ?";
        
        $params = [$studentId];
        
        if ($status) {
            $sql .= " AND er.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY er.requested_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format dates
        foreach ($requests as &$request) {
            $request['requested_at'] = date('Y-m-d H:i', strtotime($request['requested_at']));
            if ($request['processed_at']) {
                $request['processed_at'] = date('Y-m-d H:i', strtotime($request['processed_at']));
            }
        }
        unset($request);
        
        echo json_encode([
            'success' => true,
            'requests' => $requests
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// POST - Create new enrollment request
elseif ($method === 'POST') {
    try {
        // Enrollment is managed by Admin only
        throw new Exception('Self-enrollment is disabled. Please contact your administrator for course assignment.');

    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// DELETE - Cancel enrollment request (only if pending)
elseif ($method === 'DELETE') {
    try {
        $requestId = $_GET['id'] ?? null;
        
        if (!$requestId) {
            throw new Exception('Request ID is required');
        }
        
        // Verify ownership and status
        $checkSql = "SELECT status FROM enrollment_requests WHERE id = ? AND student_id = ?";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([$requestId, $studentId]);
        $request = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$request) {
            throw new Exception('Request not found');
        }
        
        if ($request['status'] !== 'pending') {
            throw new Exception('Only pending requests can be cancelled');
        }
        
        $sql = "UPDATE enrollment_requests SET status = 'cancelled' WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$requestId]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Enrollment request cancelled'
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
