<?php
header('Content-Type: application/json');

// Simulate database connection
// In a real application, this would connect to your database
function connectDB() {
    // Database connection code would go here
    return true;
}

// Function to get all schedule events for a student
function getStudentSchedule($studentId) {
    // In a real application, this would query the database
    // Sample data for demonstration
    return [
        // Classes - Nursing 201
        [
            'id' => 1,
            'title' => 'Nursing 201',
            'start' => '2023-10-16T09:00:00',
            'end' => '2023-10-16T10:30:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 305, Health Sciences Building',
            'instructor' => 'Dr. Jane Smith'
        ],
        [
            'id' => 2,
            'title' => 'Nursing 201',
            'start' => '2023-10-18T09:00:00',
            'end' => '2023-10-18T10:30:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 305, Health Sciences Building',
            'instructor' => 'Dr. Jane Smith'
        ],
        [
            'id' => 3,
            'title' => 'Nursing 201',
            'start' => '2023-10-20T09:00:00',
            'end' => '2023-10-20T10:30:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 305, Health Sciences Building',
            'instructor' => 'Dr. Jane Smith'
        ],
        
        // Classes - Medical Ethics 101
        [
            'id' => 4,
            'title' => 'Medical Ethics 101',
            'start' => '2023-10-17T08:00:00',
            'end' => '2023-10-17T09:00:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 201, Liberal Arts Building',
            'instructor' => 'Dr. Robert Brown'
        ],
        [
            'id' => 5,
            'title' => 'Medical Ethics 101',
            'start' => '2023-10-19T08:00:00',
            'end' => '2023-10-19T09:00:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 201, Liberal Arts Building',
            'instructor' => 'Dr. Robert Brown'
        ],
        
        // Classes - Patient Care 301
        [
            'id' => 6,
            'title' => 'Patient Care 301',
            'start' => '2023-10-17T14:30:00',
            'end' => '2023-10-17T16:00:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 405, Health Sciences Building',
            'instructor' => 'Dr. Sarah Williams'
        ],
        [
            'id' => 7,
            'title' => 'Patient Care 301',
            'start' => '2023-10-19T14:30:00',
            'end' => '2023-10-19T16:00:00',
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'type' => 'class',
            'location' => 'Room 405, Health Sciences Building',
            'instructor' => 'Dr. Sarah Williams'
        ],
        
        // Labs - Anatomy 202
        [
            'id' => 8,
            'title' => 'Anatomy 202 Lab',
            'start' => '2023-10-16T13:00:00',
            'end' => '2023-10-16T14:30:00',
            'backgroundColor' => '#20c997',
            'borderColor' => '#20c997',
            'type' => 'lab',
            'location' => 'Lab 112, Medical Building',
            'instructor' => 'Dr. Michael Johnson'
        ],
        [
            'id' => 9,
            'title' => 'Anatomy 202 Lab',
            'start' => '2023-10-18T13:00:00',
            'end' => '2023-10-18T14:30:00',
            'backgroundColor' => '#20c997',
            'borderColor' => '#20c997',
            'type' => 'lab',
            'location' => 'Lab 112, Medical Building',
            'instructor' => 'Dr. Michael Johnson'
        ],
        
        // Office Hours
        [
            'id' => 10,
            'title' => 'Office Hours - Dr. Johnson',
            'start' => '2023-10-19T10:30:00',
            'end' => '2023-10-19T12:00:00',
            'backgroundColor' => '#f39c12',
            'borderColor' => '#f39c12',
            'type' => 'office_hours',
            'location' => 'Office 212, Medical Building',
            'instructor' => 'Dr. Michael Johnson'
        ],
        
        // Study Group
        [
            'id' => 11,
            'title' => 'Study Group - Anatomy',
            'start' => '2023-10-18T16:00:00',
            'end' => '2023-10-18T17:30:00',
            'backgroundColor' => '#6f42c1',
            'borderColor' => '#6f42c1',
            'type' => 'study',
            'location' => 'Library, Study Room 4',
            'instructor' => null
        ],
        
        // Exams
        [
            'id' => 12,
            'title' => 'Anatomy 202 Midterm',
            'start' => '2023-10-16T15:00:00',
            'end' => '2023-10-16T16:00:00',
            'backgroundColor' => '#ff6b6b',
            'borderColor' => '#ff6b6b',
            'type' => 'exam',
            'location' => 'Lecture Hall 3, Medical Building',
            'instructor' => 'Dr. Michael Johnson'
        ],
        [
            'id' => 13,
            'title' => 'Medical Ethics Quiz',
            'start' => '2023-10-20T10:30:00',
            'end' => '2023-10-20T11:00:00',
            'backgroundColor' => '#ff6b6b',
            'borderColor' => '#ff6b6b',
            'type' => 'exam',
            'location' => 'Room 201, Liberal Arts Building',
            'instructor' => 'Dr. Robert Brown'
        ]
    ];
}

// Function to get today's events for a student
function getTodayEvents($studentId) {
    $allEvents = getStudentSchedule($studentId);
    $today = date('Y-m-d');
    
    $todayEvents = [];
    foreach ($allEvents as $event) {
        $eventDate = substr($event['start'], 0, 10);
        if ($eventDate === $today) {
            $todayEvents[] = $event;
        }
    }
    
    // Sort by start time
    usort($todayEvents, function($a, $b) {
        return strtotime($a['start']) - strtotime($b['start']);
    });
    
    return $todayEvents;
}

// Function to add a new event
function addEvent($eventData) {
    // In a real application, this would insert into the database
    // For now, just return success
    return [
        'success' => true,
        'message' => 'Event added successfully',
        'event_id' => rand(100, 999)
    ];
}

// Function to update an event
function updateEvent($eventId, $eventData) {
    // In a real application, this would update the database
    // For now, just return success
    return [
        'success' => true,
        'message' => 'Event updated successfully'
    ];
}

// Function to delete an event
function deleteEvent($eventId) {
    // In a real application, this would delete from the database
    // For now, just return success
    return [
        'success' => true,
        'message' => 'Event deleted successfully'
    ];
}

// Process API requests
$action = isset($_GET['action']) ? $_GET['action'] : '';
$studentId = isset($_GET['student_id']) ? $_GET['student_id'] : 'S-205789'; // Default student ID

// Connect to database (simulated)
connectDB();

$response = [];

switch ($action) {
    case 'get_schedule':
        $response = getStudentSchedule($studentId);
        break;
        
    case 'get_today':
        $response = getTodayEvents($studentId);
        break;
        
    case 'add_event':
        // Get POST data
        $eventData = json_decode(file_get_contents('php://input'), true);
        $response = addEvent($eventData);
        break;
        
    case 'update_event':
        // Get POST data and event ID
        $eventData = json_decode(file_get_contents('php://input'), true);
        $eventId = isset($_GET['event_id']) ? $_GET['event_id'] : 0;
        $response = updateEvent($eventId, $eventData);
        break;
        
    case 'delete_event':
        $eventId = isset($_GET['event_id']) ? $_GET['event_id'] : 0;
        $response = deleteEvent($eventId);
        break;
        
    default:
        $response = [
            'error' => true,
            'message' => 'Invalid action specified'
        ];
}

// Return JSON response
echo json_encode($response); 