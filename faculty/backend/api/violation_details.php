<?php
// faculty/backend/api/violation_details.php

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Log function for debugging
function logDebug($message, $data = null) {
    error_log("[VIOLATION_DETAILS] " . $message . ($data ? " | Data: " . json_encode($data) : ""));
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

logDebug("Request received");

// Start session
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

logDebug("Session started", $_SESSION);

// Enforce authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    logDebug("Unauthorized access");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once __DIR__ . '/../../../config/database.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception('Violation ID is required');
    }

    $violationId = (int)$_GET['id'];
    logDebug("Fetching details for violation ID: $violationId");

    $database = new Database();
    $db = $database->getConnection();

    // 1. Get Violation Details
    $query = "SELECT 
                v.*,
                es.id as session_id,
                es.student_id,
                u.first_name,
                u.last_name,
                ex.title as exam_title
              FROM violations v
              JOIN exam_sessions es ON v.exam_session_id = es.id
              JOIN users u ON es.student_id = u.id
              JOIN exams ex ON es.exam_id = ex.id
              WHERE v.id = :id";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $violationId]);
    $violation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$violation) {
        throw new Exception('Violation not found');
    }

    // 2. Get Event Logs
    // First try to fetch from the modern exam_session_events table using session_id
    $formattedEvents = [];
    $screenshots = [];
    $hasNewEvents = false;
    
    // Check if exam_session_events table exists first to avoid errors
    try {
        $checkTable = $db->query("SHOW TABLES LIKE 'exam_session_events'");
        if ($checkTable->rowCount() > 0) {
            // Note: violations table does not have session_token, so we rely on session_id from exam_sessions
            $logsQuery = "SELECT 
                            type, 
                            meta_json as data, 
                            created_at, 
                            'medium' as severity 
                          FROM exam_session_events 
                          WHERE session_id = :session_id
                          ORDER BY created_at DESC";
            
            $stmtLogs = $db->prepare($logsQuery);
            // exam_session_events.session_id is varchar, so we cast to string
            $stmtLogs->execute([':session_id' => (string)$violation['session_id']]);
            $events = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($events)) {
                $hasNewEvents = true;
                foreach ($events as $event) {
                    $data = json_decode($event['data'] ?? '{}', true);
                    
                    // Collect screenshots
                    if (isset($data['screenshot']) && !empty($data['screenshot'])) {
                        $screenshots[] = [
                            'url' => $data['screenshot'],
                            'type' => ucfirst(str_replace('_', ' ', $event['type'])),
                            'created_at' => date('M d, Y H:i:s', strtotime($event['created_at']))
                        ];
                    }

                    $description = '';
                    
                    // Generate human-readable description based on type and data
                    switch ($event['type']) {
                        case 'tab_switch':
                        case 'focus_loss':
                            $description = 'Tab switched/Focus lost';
                            if (isset($data['to'])) $description .= ' (to ' . $data['to'] . ')';
                            break;
                        case 'fullscreen_exit':
                            $description = 'Exited fullscreen mode';
                            break;
                        case 'browser_resize':
                            $description = 'Browser window resized';
                            break;
                        case 'copy_paste':
                            $description = 'Copy/Paste action detected';
                            break;
                        case 'multiple_faces':
                            $description = 'Multiple faces detected';
                            break;
                        case 'no_face':
                            $description = 'No face detected';
                            break;
                        case 'violation':
                            $description = 'Violation detected';
                            if (isset($data['type'])) $description .= ': ' . $data['type'];
                            break;
                        default:
                            $description = ucfirst(str_replace('_', ' ', $event['type']));
                            if (isset($data['evidence'])) $description .= ': ' . $data['evidence'];
                    }

                    // Determine severity based on type if not present
                    $severity = 'medium';
                    if (in_array($event['type'], ['multiple_faces', 'no_face', 'copy_paste'])) {
                        $severity = 'high';
                    } elseif ($event['type'] === 'fullscreen_exit') {
                        $severity = 'high';
                    }

                    $formattedEvents[] = [
                        'time' => date('H:i:s', strtotime($event['created_at'])),
                        'date' => date('M d, Y', strtotime($event['created_at'])),
                        'description' => $description,
                        'type' => $event['type'],
                        'severity' => $severity
                    ];
                }
            }
        }
    } catch (Exception $e) {
        // Table might not exist or other error, fallback to old table
    }

    // Fallback to old exam_events table if no events found in new table
    if (!$hasNewEvents) {
        $logsQuery = "SELECT 
                        type, 
                        data, 
                        meta, 
                        created_at, 
                        severity
                      FROM exam_events 
                      WHERE session_id = :session_id
                      ORDER BY created_at DESC";
        
        $stmtLogs = $db->prepare($logsQuery);
        $stmtLogs->execute([':session_id' => $violation['session_id']]);
        $events = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

        foreach ($events as $event) {
            $data = json_decode($event['data'] ?? '{}', true);
            $description = '';
            
            // Generate human-readable description based on type and data
            switch ($event['type']) {
                case 'tab_switch':
                case 'focus_loss':
                    $description = 'Tab switched';
                    if (isset($data['to'])) $description .= ' to "' . $data['to'] . '"';
                    break;
                case 'fullscreen_exit':
                    $description = 'Exited fullscreen mode';
                    break;
                case 'browser_resize':
                    $description = 'Browser window resized';
                    break;
                case 'copy_paste':
                    $description = 'Copy/Paste action detected';
                    break;
                case 'multiple_faces':
                    $description = 'Multiple faces detected';
                    break;
                case 'no_face':
                    $description = 'No face detected';
                    break;
                default:
                    $description = ucfirst(str_replace('_', ' ', $event['type']));
                    if (isset($data['evidence'])) $description .= ': ' . $data['evidence'];
            }

            $formattedEvents[] = [
                'time' => date('H:i:s', strtotime($event['created_at'])),
                'date' => date('M d, Y', strtotime($event['created_at'])),
                'description' => $description,
                'type' => $event['type'],
                'severity' => $event['severity']
            ];
        }
    }

    // If no events found in exam_events, try exam_session_events as fallback
    if (empty($formattedEvents)) {
        // Check exam_session_events table (it uses string session_id, we might need to map it)
        // Assuming session_id in violations matches session_id in exam_session_events
        // OR checking if we can join differently.
        // For now, let's just return what we found.
    }

    $response = [
        'success' => true,
        'data' => [
            'violation' => [
                'id' => $violation['id'],
                'type' => ucfirst(str_replace('_', ' ', $violation['type'])),
                'detected_at' => date('F j, Y \a\t g:i A', strtotime($violation['detected_at'])),
                'student_name' => $violation['first_name'] . ' ' . $violation['last_name'],
                'exam_title' => $violation['exam_title'],
                'description' => $violation['description']
            ],
            'events' => $formattedEvents,
            'screenshots' => $screenshots
        ]
    ];

    $json = json_encode($response);
    if ($json === false) {
        throw new Exception("JSON encoding failed: " . json_last_error_msg());
    }
    echo $json;

} catch (Exception $e) {
    logDebug("Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
