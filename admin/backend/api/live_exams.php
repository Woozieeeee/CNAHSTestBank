<?php
/**
 * Live Exams API
 * 
 * This file provides mock data for the live exams dashboard interface
 */

// Admin authentication
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','super_admin'], true)) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'Unauthorized']);
    exit;
}

// CSRF Protection
require_once '../../../includes/csrf_helper.php';
require_csrf();

header('Content-Type: application/json');

// Simulate processing delay
usleep(300000); // 300ms delay

// Get the requested tab
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'overview';

// Prepare the response
$response = [
    'success' => true,
    'message' => 'Data retrieved successfully',
    'data' => []
];

// Generate mock data based on the requested tab
switch ($tab) {
    case 'overview':
        $response['data'] = getOverviewData();
        break;
    case 'student-activity':
        $response['data'] = getStudentActivityData();
        break;
    case 'violations':
        $response['data'] = getViolationsData();
        break;
    case 'history':
        $response['data'] = getHistoryData();
        break;
    default:
        $response['success'] = false;
        $response['message'] = 'Invalid tab specified';
}

// Output the JSON response
echo json_encode($response);
exit;

/**
 * Generate mock data for the Overview tab
 * 
 * @return array
 */
function getOverviewData() {
    return [
        'summary' => [
            'activeExams' => 5,
            'activeStudents' => 172,
            'potentialIssues' => 7,
            'flaggedActivities' => 3,
            'recentJoins' => 14
        ],
        'activeExams' => [
            [
                'name' => 'Medical Ethics Final',
                'status' => 'Live',
                'department' => 'Medical',
                'studentsActive' => 48,
                'studentsTotal' => 50,
                'startTime' => '09:30 AM',
                'timeRemaining' => '1h 12m',
                'progress' => 65,
                'completionRate' => 29,
                'completedCount' => 14
            ],
            [
                'name' => 'Nursing Fundamentals',
                'status' => 'Live',
                'department' => 'Nursing',
                'studentsActive' => 35,
                'studentsTotal' => 38,
                'startTime' => '10:00 AM',
                'timeRemaining' => '45m',
                'progress' => 78,
                'completionRate' => 40,
                'completedCount' => 14
            ],
            [
                'name' => 'Clinical Psychology Midterm',
                'status' => 'Starting Soon',
                'department' => 'Psychology',
                'studentsActive' => 42,
                'studentsTotal' => 45,
                'startTime' => '11:15 AM',
                'timeRemaining' => '2h 00m',
                'progress' => 5,
                'completionRate' => 0,
                'completedCount' => 0
            ],
            [
                'name' => 'Pharmacology 201',
                'status' => 'Live',
                'department' => 'Pharmacy',
                'studentsActive' => 47,
                'studentsTotal' => 50,
                'startTime' => '09:00 AM',
                'timeRemaining' => '30m',
                'progress' => 85,
                'completionRate' => 60,
                'completedCount' => 28
            ]
        ],
        'students' => [
            [
                'name' => 'John Smith',
                'exam' => 'Medical Ethics Final',
                'progress' => 70,
                'timeSpent' => '42m',
                'activity' => 'Answering Q24',
                'status' => 'Active'
            ],
            [
                'name' => 'Emily Johnson',
                'exam' => 'Nursing Fundamentals',
                'progress' => 85,
                'timeSpent' => '38m',
                'activity' => 'Reviewing Q15',
                'status' => 'Active'
            ],
            [
                'name' => 'Michael Brown',
                'exam' => 'Medical Ethics Final',
                'progress' => 45,
                'timeSpent' => '36m',
                'activity' => 'Idle for 5m',
                'status' => 'Attention'
            ],
            [
                'name' => 'Sarah Davis',
                'exam' => 'Pharmacology 201',
                'progress' => 90,
                'timeSpent' => '55m',
                'activity' => 'Submitting Exam',
                'status' => 'Active'
            ],
            [
                'name' => 'David Wilson',
                'exam' => 'Medical Ethics Final',
                'progress' => 60,
                'timeSpent' => '40m',
                'activity' => 'Tab Switching',
                'status' => 'Flagged'
            ],
            [
                'name' => 'Jennifer Lee',
                'exam' => 'Nursing Fundamentals',
                'progress' => 75,
                'timeSpent' => '35m',
                'activity' => 'Answering Q28',
                'status' => 'Active'
            ],
            [
                'name' => 'Robert Taylor',
                'exam' => 'Pharmacology 201',
                'progress' => 95,
                'timeSpent' => '58m',
                'activity' => 'Review Completed',
                'status' => 'Active'
            ],
            [
                'name' => 'Amanda Martin',
                'exam' => 'Clinical Psychology Midterm',
                'progress' => 10,
                'timeSpent' => '8m',
                'activity' => 'Multiple Windows',
                'status' => 'Flagged'
            ]
        ]
    ];
}

/**
 * Generate mock data for the Student Activity tab
 * 
 * @return array
 */
function getStudentActivityData() {
    return [
        'totalStudents' => 172,
        'exams' => ['Medical Ethics Final', 'Nursing Fundamentals', 'Clinical Psychology Midterm', 'Pharmacology 201'],
        'departments' => ['Medical', 'Nursing', 'Psychology', 'Pharmacy'],
        'studentActivities' => [
            [
                'name' => 'John Smith',
                'exam' => 'Medical Ethics Final',
                'department' => 'Medical',
                'currentActivity' => 'Answering Q24',
                'sessionDuration' => '42m',
                'suspiciousEvents' => 0,
                'ipAddress' => '192.168.1.45'
            ],
            [
                'name' => 'Emily Johnson',
                'exam' => 'Nursing Fundamentals',
                'department' => 'Nursing',
                'currentActivity' => 'Reviewing Q15',
                'sessionDuration' => '38m',
                'suspiciousEvents' => 0,
                'ipAddress' => '192.168.1.67'
            ],
            [
                'name' => 'Michael Brown',
                'exam' => 'Medical Ethics Final',
                'department' => 'Medical',
                'currentActivity' => 'Idle for 5m',
                'sessionDuration' => '36m',
                'suspiciousEvents' => 1,
                'ipAddress' => '192.168.1.32'
            ],
            [
                'name' => 'Sarah Davis',
                'exam' => 'Pharmacology 201',
                'department' => 'Pharmacy',
                'currentActivity' => 'Submitting Exam',
                'sessionDuration' => '55m',
                'suspiciousEvents' => 0,
                'ipAddress' => '192.168.1.89'
            ],
            [
                'name' => 'David Wilson',
                'exam' => 'Medical Ethics Final',
                'department' => 'Medical',
                'currentActivity' => 'Tab Switching',
                'sessionDuration' => '40m',
                'suspiciousEvents' => 3,
                'ipAddress' => '192.168.1.54'
            ],
            [
                'name' => 'Jennifer Lee',
                'exam' => 'Nursing Fundamentals',
                'department' => 'Nursing',
                'currentActivity' => 'Answering Q28',
                'sessionDuration' => '35m',
                'suspiciousEvents' => 0,
                'ipAddress' => '192.168.1.78'
            ],
            [
                'name' => 'Robert Taylor',
                'exam' => 'Pharmacology 201',
                'department' => 'Pharmacy',
                'currentActivity' => 'Review Completed',
                'sessionDuration' => '58m',
                'suspiciousEvents' => 0,
                'ipAddress' => '192.168.1.91'
            ],
            [
                'name' => 'Amanda Martin',
                'exam' => 'Clinical Psychology Midterm',
                'department' => 'Psychology',
                'currentActivity' => 'Multiple Windows',
                'sessionDuration' => '8m',
                'suspiciousEvents' => 2,
                'ipAddress' => '192.168.1.25'
            ]
        ],
        'recentEvents' => [
            [
                'time' => '11:42 AM',
                'type' => 'Suspicious Activity',
                'description' => 'Multiple browser tabs detected',
                'student' => 'David Wilson',
                'exam' => 'Medical Ethics Final'
            ],
            [
                'time' => '11:38 AM',
                'type' => 'Session Start',
                'description' => 'Student began the exam',
                'student' => 'Amanda Martin',
                'exam' => 'Clinical Psychology Midterm'
            ],
            [
                'time' => '11:35 AM',
                'type' => 'Exam Submitted',
                'description' => 'Student completed and submitted exam',
                'student' => 'Jessica Brown',
                'exam' => 'Pharmacology 201'
            ],
            [
                'time' => '11:32 AM',
                'type' => 'Extended Inactivity',
                'description' => 'No activity detected for 5 minutes',
                'student' => 'Michael Brown',
                'exam' => 'Medical Ethics Final'
            ],
            [
                'time' => '11:28 AM',
                'type' => 'Suspicious Activity',
                'description' => 'Multiple devices detected on network',
                'student' => 'Amanda Martin',
                'exam' => 'Clinical Psychology Midterm'
            ],
            [
                'time' => '11:25 AM',
                'type' => 'Session Resumption',
                'description' => 'Student resumed after brief disconnection',
                'student' => 'Jennifer Lee',
                'exam' => 'Nursing Fundamentals'
            ]
        ]
    ];
}

/**
 * Generate mock data for the Violations tab
 * 
 * @return array
 */
function getViolationsData() {
    return [
        'totalViolations' => 15,
        'violations' => [
            [
                'student' => 'David Wilson',
                'exam' => 'Medical Ethics Final',
                'type' => 'Tab Switching',
                'time' => '11:42 AM',
                'severity' => 'Medium',
                'status' => 'Pending'
            ],
            [
                'student' => 'Amanda Martin',
                'exam' => 'Clinical Psychology Midterm',
                'type' => 'Multiple Windows',
                'time' => '11:28 AM',
                'severity' => 'High',
                'status' => 'Critical'
            ],
            [
                'student' => 'Michael Brown',
                'exam' => 'Medical Ethics Final',
                'type' => 'Extended Inactivity',
                'time' => '11:32 AM',
                'severity' => 'Low',
                'status' => 'Pending'
            ],
            [
                'student' => 'James Wilson',
                'exam' => 'Pharmacology 201',
                'type' => 'Unauthorized Software',
                'time' => '11:15 AM',
                'severity' => 'High',
                'status' => 'Resolved'
            ],
            [
                'student' => 'Sophia Rodriguez',
                'exam' => 'Nursing Fundamentals',
                'type' => 'Camera Disabled',
                'time' => '11:05 AM',
                'severity' => 'Medium',
                'status' => 'Pending'
            ],
            [
                'student' => 'William Chen',
                'exam' => 'Medical Ethics Final',
                'type' => 'Multiple Devices',
                'time' => '10:55 AM',
                'severity' => 'High',
                'status' => 'Critical'
            ]
        ],
        'violationTypesChart' => [
            'labels' => ['Tab Switching', 'Multiple Windows', 'Extended Inactivity', 'Unauthorized Software', 'Camera Issues'],
            'data' => [5, 3, 4, 2, 1]
        ],
        'violationsByExamChart' => [
            'labels' => ['Medical Ethics Final', 'Nursing Fundamentals', 'Clinical Psychology Midterm', 'Pharmacology 201'],
            'data' => [7, 3, 2, 3]
        ]
    ];
}

/**
 * Generate mock data for the History tab
 * 
 * @return array
 */
function getHistoryData() {
    return [
        'totalCompleted' => 18,
        'departments' => ['Medical', 'Nursing', 'Psychology', 'Pharmacy', 'All Departments'],
        'completedExams' => [
            [
                'name' => 'Anatomy 101 Final',
                'department' => 'Medical',
                'date' => 'May 15, 2023',
                'duration' => '2h 30m',
                'students' => '48/50',
                'avgScore' => '76.4%',
                'passRate' => '92%',
                'status' => 'Completed'
            ],
            [
                'name' => 'Clinical Procedures Midterm',
                'department' => 'Nursing',
                'date' => 'May 14, 2023',
                'duration' => '1h 45m',
                'students' => '37/40',
                'avgScore' => '82.7%',
                'passRate' => '95%',
                'status' => 'Completed'
            ],
            [
                'name' => 'Psychological Assessment',
                'department' => 'Psychology',
                'date' => 'May 14, 2023',
                'duration' => '2h 00m',
                'students' => '42/45',
                'avgScore' => '79.5%',
                'passRate' => '90%',
                'status' => 'With Issues'
            ],
            [
                'name' => 'Biochemistry 202',
                'department' => 'Pharmacy',
                'date' => 'May 13, 2023',
                'duration' => '3h 00m',
                'students' => '44/50',
                'avgScore' => '74.2%',
                'passRate' => '86%',
                'status' => 'Completed'
            ],
            [
                'name' => 'Pediatric Nursing Exam',
                'department' => 'Nursing',
                'date' => 'May 12, 2023',
                'duration' => '2h 15m',
                'students' => '35/38',
                'avgScore' => '81.3%',
                'passRate' => '94%',
                'status' => 'Completed'
            ],
            [
                'name' => 'Medical Terminology Quiz',
                'department' => 'Medical',
                'date' => 'May 12, 2023',
                'duration' => '1h 00m',
                'students' => '46/50',
                'avgScore' => '88.9%',
                'passRate' => '98%',
                'status' => 'Completed'
            ],
            [
                'name' => 'Research Methods',
                'department' => 'Psychology',
                'date' => 'May 11, 2023',
                'duration' => '2h 30m',
                'students' => '38/45',
                'avgScore' => '72.5%',
                'passRate' => '84%',
                'status' => 'Incomplete'
            ]
        ],
        'completionTrendChart' => [
            'labels' => ['May 9', 'May 10', 'May 11', 'May 12', 'May 13', 'May 14', 'May 15'],
            'data' => [2, 3, 2, 4, 2, 3, 2]
        ],
        'performanceComparisonChart' => [
            'labels' => ['Medical', 'Nursing', 'Psychology', 'Pharmacy'],
            'data' => [81.5, 84.2, 76.8, 74.9]
        ]
    ];
}