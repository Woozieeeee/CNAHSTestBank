<?php
/**
 * Faculty Exam Enrollments API
 * Manages student enrollment to exams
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

// GET - List enrolled students for an exam
if ($method === 'GET') {
    try {
        $examId = $_GET['exam_id'] ?? null;
        
        if (!$examId) {
            throw new Exception('Exam ID required');
        }
        
        $sql = "SELECT 
                    e.id, e.student_id, e.status, e.enrolled_at,
                    u.first_name, u.last_name, u.email,
                    COUNT(a.id) as attempts_count,
                    MAX(a.score) as best_score
                FROM exam_enrollments e
                JOIN users u ON e.student_id = u.id
                LEFT JOIN exam_attempts a ON e.exam_id = a.exam_id AND e.student_id = a.student_id
                WHERE e.exam_id = ?
                GROUP BY e.id
                ORDER BY e.enrolled_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$examId]);
        $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'enrollments' => $enrollments
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// POST - Enroll students to exam
elseif ($method === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $examId = $input['exam_id'] ?? null;
        $studentIds = $input['student_ids'] ?? [];
        
        if (!$examId) {
            throw new Exception('Exam ID required');
        }
        
        if (empty($studentIds)) {
            throw new Exception('At least one student required');
        }
        
        $enrolled = 0;
        $skipped = 0;
        
        foreach ($studentIds as $studentId) {
            try {
                $sql = "INSERT INTO exam_enrollments (exam_id, student_id, enrolled_by)
                        VALUES (?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$examId, $studentId, $facultyId]);
                $enrolled++;
            } catch (PDOException $e) {
                // Skip if already enrolled
                $skipped++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => "$enrolled student(s) enrolled, $skipped already enrolled",
            'enrolled' => $enrolled,
            'skipped' => $skipped
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// DELETE - Remove enrollment
elseif ($method === 'DELETE') {
    try {
        $enrollmentId = $_GET['id'] ?? null;
        
        if (!$enrollmentId) {
            throw new Exception('Enrollment ID required');
        }
        
        $stmt = $pdo->prepare("DELETE FROM exam_enrollments WHERE id = ?");
        $stmt->execute([$enrollmentId]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Student removed from exam'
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
