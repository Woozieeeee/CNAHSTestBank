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
    
    // Get request parameters
    $action = $_GET['action'] ?? 'list';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    switch ($action) {
        case 'statistics':
            // Get violation statistics for the student
            try {
            $statsQuery = "SELECT 
                COUNT(*) as total_violations,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_violations,
                COUNT(CASE WHEN status IN ('verified','resolved') THEN 1 END) as verified_violations,
                COUNT(CASE WHEN status = 'dismissed' THEN 1 END) as dismissed_violations,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_violations,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as this_week_violations
                FROM exam_events 
                WHERE user_id = :student_id";
            
            $statsStmt = $db->prepare($statsQuery);
            $statsStmt->bindParam(':student_id', $studentId);
            $statsStmt->execute();
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            
            // Get violation types breakdown
            $typesQuery = "SELECT 
                type as violation_type,
                COUNT(*) as count
                FROM exam_events 
                WHERE user_id = :student_id 
                GROUP BY type 
                ORDER BY count DESC";
            
            $typesStmt = $db->prepare($typesQuery);
            $typesStmt->bindParam(':student_id', $studentId);
            $typesStmt->execute();
            $types = $typesStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $ex) {
                // If table doesn't exist, return zeroed stats and empty breakdown
                if ($ex->getCode() === '42S02') {
                    $stats = [
                        'total_violations' => 0,
                        'pending_violations' => 0,
                        'verified_violations' => 0,
                        'dismissed_violations' => 0,
                        'recent_violations' => 0,
                        'this_week_violations' => 0,
                    ];
                    $types = [];
                } else {
                    throw $ex;
                }
            }
            
            // Calculate academic standing
            $verified = (int)$stats['verified_violations'];
            if ($verified === 0) {
                $standing = ['status' => 'Good Standing', 'color' => 'success', 'description' => 'No verified violations'];
            } elseif ($verified <= 2) {
                $standing = ['status' => 'Warning', 'color' => 'warning', 'description' => 'Minor violations detected'];
            } elseif ($verified <= 5) {
                $standing = ['status' => 'Probation', 'color' => 'danger', 'description' => 'Multiple violations - academic probation'];
            } else {
                $standing = ['status' => 'Critical', 'color' => 'danger', 'description' => 'Serious academic integrity issues'];
            }
            
            $response = [
                'success' => true,
                'data' => [
                    'statistics' => $stats,
                    'violation_types' => $types,
                    'academic_standing' => $standing
                ]
            ];
            break;
            
        case 'timeline':
            // Get violations timeline with exam context
            try {
            $timelineQuery = "SELECT 
                ev.id,
                ev.type as violation_type,
                ev.status,
                ev.created_at,
                ev.updated_at,
                ev.data as evidence_data,
                e.title as exam_title,
                ev.exam_id as exam_id,
                e.start_time as exam_start,
                e.end_time as exam_end,
                ev.severity
                FROM exam_events ev
                LEFT JOIN exams e ON ev.exam_id = e.id
                WHERE ev.user_id = :student_id
                ORDER BY ev.created_at DESC
                LIMIT :limit OFFSET :offset";
            
            $timelineStmt = $db->prepare($timelineQuery);
            $timelineStmt->bindParam(':student_id', $studentId);
            $timelineStmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $timelineStmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $timelineStmt->execute();
            $timeline = $timelineStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total count for pagination
            $countQuery = "SELECT COUNT(*) as total FROM exam_events WHERE user_id = :student_id";
            $countStmt = $db->prepare($countQuery);
            $countStmt->bindParam(':student_id', $studentId);
            $countStmt->execute();
            $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
            $total = $totalResult['total'] ?? 0;
            } catch (PDOException $ex) {
                if ($ex->getCode() === '42S02') {
                    $timeline = [];
                    $total = 0;
                } else {
                    throw $ex;
                }
            }
            
            // Format timeline data
            $formattedTimeline = [];
            foreach ($timeline as $violation) {
                $formattedTimeline[] = [
                    'id' => $violation['id'],
                    'type' => $violation['violation_type'],
                    'status' => $violation['status'],
                    'exam' => [
                        'id' => $violation['exam_id'],
                        'title' => $violation['exam_title'] ?? 'Unknown Exam',
                        'start_time' => $violation['exam_start'],
                        'end_time' => $violation['exam_end']
                    ],
                    'created_at' => $violation['created_at'],
                    'updated_at' => $violation['updated_at'],
                    'has_evidence' => !empty($violation['evidence_data']),
                    'severity' => !empty($violation['severity']) ? strtolower($violation['severity']) : calculateSeverity($violation['violation_type']),
                    'description' => generateDescription($violation['violation_type'])
                ];
            }
            
            $response = [
                'success' => true,
                'data' => $formattedTimeline,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_records' => $total,
                    'per_page' => $limit
                ]
            ];
            break;
            
        case 'appeals':
            // Get appeals for violations
            try {
            $appealsQuery = "SELECT 
                va.id,
                va.event_id,
                va.reason,
                va.status as appeal_status,
                va.created_at as appeal_date,
                va.response,
                va.responded_at,
                ev.type as violation_type,
                e.title as exam_title
                FROM violation_appeals va
                JOIN exam_events ev ON va.event_id = ev.id
                LEFT JOIN exams e ON ev.exam_id = e.id
                WHERE va.student_id = :student_id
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
            break;
            
        default:
            // Default list action
            try {
            $listQuery = "SELECT 
                ev.id,
                ev.type as violation_type,
                ev.status,
                ev.created_at,
                e.title as exam_title,
                ev.exam_id as exam_id
                FROM exam_events ev
                LEFT JOIN exams e ON ev.exam_id = e.id
                WHERE ev.user_id = :student_id
                ORDER BY ev.created_at DESC
                LIMIT :limit OFFSET :offset";
            
            $listStmt = $db->prepare($listQuery);
            $listStmt->bindParam(':student_id', $studentId);
            $listStmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $listStmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $listStmt->execute();
            $violations = $listStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $ex) {
                if ($ex->getCode() === '42S02') {
                    $violations = [];
                } else {
                    throw $ex;
                }
            }
            
            $response = [
                'success' => true,
                'data' => $violations
            ];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching violation data',
        'error' => $e->getMessage()
    ]);
}

// Helper functions
function calculateSeverity($violationType) {
    $severityMap = [
        'tab_switching' => 'medium',
        'copy_paste' => 'high',
        'multiple_persons' => 'critical',
        'unauthorized_materials' => 'high',
        'fullscreen_exit' => 'low',
        'beforeunload_attempt' => 'low',
        'terminated_focus_loss' => 'medium'
    ];
    
    return $severityMap[$violationType] ?? 'medium';
}

function generateDescription($violationType) {
    $descriptions = [
        'tab_switching' => 'Switched to another browser tab during exam',
        'copy_paste' => 'Attempted to copy or paste content',
        'multiple_persons' => 'Multiple persons detected in exam area',
        'unauthorized_materials' => 'Unauthorized materials detected',
        'fullscreen_exit' => 'Exited fullscreen mode during exam',
        'beforeunload_attempt' => 'Attempted to leave exam page',
        'terminated_focus_loss' => 'Lost focus on exam window'
    ];
    
    return $descriptions[$violationType] ?? 'Academic integrity violation detected';
}
?>
