<?php
/**
 * Exam Progression API
 * Provides lock status, pass rates, and progression information
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');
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

// Database connection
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
if (!$studentId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Load progression service
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/backend/services/ExamProgressionService.php';
$progressionService = new ExamProgressionService($pdo);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'overview';

if ($method === 'GET') {
    try {
        switch ($action) {
            case 'overview':
                // Get complete progression overview
                $overview = $progressionService->getProgressionOverview($studentId);
                echo json_encode([
                    'success' => true,
                    'overview' => $overview
                ]);
                break;
                
            case 'check_exam':
                // Check if specific exam is locked
                $examId = $_GET['exam_id'] ?? null;
                if (!$examId) {
                    throw new Exception('Exam ID required');
                }
                
                // Get exam difficulty
                $stmt = $pdo->prepare("SELECT difficulty_level, exam_series_id FROM exams WHERE id = :id");
                $stmt->execute([':id' => $examId]);
                $exam = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$exam) {
                    throw new Exception('Exam not found');
                }
                
                $unlockStatus = $progressionService->isDifficultyUnlocked(
                    $studentId,
                    $exam['difficulty_level'],
                    $exam['exam_series_id']
                );
                
                echo json_encode([
                    'success' => true,
                    'exam_id' => $examId,
                    'unlocked' => $unlockStatus['unlocked'],
                    'reason' => $unlockStatus['reason'],
                    'progress' => $unlockStatus['progress']
                ]);
                break;
                
            case 'level_progress':
                // Get progress for specific difficulty level
                $difficulty = $_GET['difficulty'] ?? null;
                if (!$difficulty) {
                    throw new Exception('Difficulty level required');
                }
                
                $progress = $progressionService->getLevelProgress($studentId, $difficulty);
                echo json_encode([
                    'success' => true,
                    'difficulty' => $difficulty,
                    'progress' => $progress
                ]);
                break;
                
            case 'locked_exams':
                // Get all locked exams
                $lockedExams = $progressionService->getLockedExams($studentId);
                echo json_encode([
                    'success' => true,
                    'locked_exams' => $lockedExams,
                    'count' => count($lockedExams)
                ]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
