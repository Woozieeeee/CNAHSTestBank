<?php
/**
 * Faculty Enrollment Approval API
 * Allows faculty to approve/reject student enrollment requests
 */

header('Content-Type: application/json');
date_default_timezone_set('Asia/Manila');

// Session
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

try {
    AuthMiddleware::requireRole('faculty');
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

$facultyId = $_SESSION['user_id'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

// GET - List enrollment requests for this faculty
if ($method === 'GET') {
    try {
        $status = $_GET['status'] ?? null;
        
        $sql = "SELECT 
                    er.id,
                    er.student_id,
                    er.course_name,
                    er.section,
                    er.status,
                    er.notes,
                    er.requested_at,
                    er.processed_at,
                    CONCAT(u.first_name, ' ', u.last_name) as student_name,
                    u.email as student_email,
                    u.id_number as student_id_number
                FROM enrollment_requests er
                JOIN users u ON er.student_id = u.id
                WHERE er.faculty_id = ?";
        
        $params = [$facultyId];
        
        if ($status) {
            $sql .= " AND er.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY 
                  CASE er.status 
                    WHEN 'pending' THEN 1 
                    WHEN 'approved' THEN 2 
                    WHEN 'rejected' THEN 3 
                    ELSE 4 
                  END,
                  er.requested_at DESC";
        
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
        
        // Get counts by status
        $countSql = "SELECT 
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count
                     FROM enrollment_requests 
                     WHERE faculty_id = ?";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute([$facultyId]);
        $counts = $countStmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'requests' => $requests,
            'counts' => $counts
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// POST - Approve or reject enrollment request
elseif ($method === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $requestId = $input['request_id'] ?? null;
        $action = $input['action'] ?? ''; // 'approve' or 'reject'
        $rejectionReason = trim($input['rejection_reason'] ?? '');
        
        if (!$requestId) {
            throw new Exception('Request ID is required');
        }
        
        if (!in_array($action, ['approve', 'reject'])) {
            throw new Exception('Invalid action. Must be "approve" or "reject"');
        }
        
        // Verify request belongs to this faculty and is pending
        $checkSql = "SELECT er.*, u.first_name, u.last_name, u.email 
                     FROM enrollment_requests er
                     JOIN users u ON er.student_id = u.id
                     WHERE er.id = ? AND er.faculty_id = ?";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([$requestId, $facultyId]);
        $request = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$request) {
            throw new Exception('Request not found or you do not have permission');
        }
        
        if ($request['status'] !== 'pending') {
            throw new Exception('This request has already been processed');
        }
        
        $pdo->beginTransaction();
        
        if ($action === 'approve') {
            // Update request status
            $updateSql = "UPDATE enrollment_requests 
                         SET status = 'approved', 
                             processed_at = NOW(), 
                             processed_by = ?
                         WHERE id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$facultyId, $requestId]);
            
            // Add to student_courses
            $insertCourseSql = "INSERT INTO student_courses 
                               (student_id, course_name, section, faculty_id, status, enrolled_at)
                               VALUES (?, ?, ?, ?, 'active', NOW())
                               ON DUPLICATE KEY UPDATE 
                               status = 'active', 
                               faculty_id = VALUES(faculty_id)";
            $insertCourseStmt = $pdo->prepare($insertCourseSql);
            $insertCourseStmt->execute([
                $request['student_id'],
                $request['course_name'],
                $request['section'],
                $facultyId
            ]);
            
            // Create notification for student
            $notifSql = "INSERT INTO notifications (user_id, type, title, message, created_at)
                        VALUES (?, 'enrollment_approved', 'Enrollment Approved', ?, NOW())";
            $notifStmt = $pdo->prepare($notifSql);
            $message = "Your enrollment request for {$request['course_name']} ({$request['section']}) has been approved!";
            $notifStmt->execute([$request['student_id'], $message]);
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Enrollment request approved successfully',
                'student_name' => $request['first_name'] . ' ' . $request['last_name']
            ]);
            
        } else { // reject
            if (empty($rejectionReason)) {
                throw new Exception('Rejection reason is required');
            }
            
            // Update request status
            $updateSql = "UPDATE enrollment_requests 
                         SET status = 'rejected', 
                             rejection_reason = ?,
                             processed_at = NOW(), 
                             processed_by = ?
                         WHERE id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$rejectionReason, $facultyId, $requestId]);
            
            // Create notification for student
            $notifSql = "INSERT INTO notifications (user_id, type, title, message, created_at)
                        VALUES (?, 'enrollment_rejected', 'Enrollment Request Declined', ?, NOW())";
            $notifStmt = $pdo->prepare($notifSql);
            $message = "Your enrollment request for {$request['course_name']} ({$request['section']}) was declined. Reason: {$rejectionReason}";
            $notifStmt->execute([$request['student_id'], $message]);
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Enrollment request rejected',
                'student_name' => $request['first_name'] . ' ' . $request['last_name']
            ]);
        }
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
