<?php
/**
 * API for handling dashboard data for different tabs in the Academic Year Management
 */

// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include the access control file
require_once __DIR__ . '/../access_control.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => '', 'data' => null];

// Check if request method is GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

// Get the dashboard type from the request
$dashboard = isset($_GET['dashboard']) ? trim($_GET['dashboard']) : '';

// If no dashboard type is provided, return an error
if (empty($dashboard)) {
    $response['message'] = 'Dashboard type is required.';
    echo json_encode($response);
    exit;
}

// Check if the user has permission to access this dashboard
if (!canAccessDashboard($dashboard)) {
    $response['message'] = 'You do not have permission to access this dashboard.';
    http_response_code(403); // Forbidden
    echo json_encode($response);
    exit;
}

// Get the dashboard data based on the requested type
switch ($dashboard) {
    case 'academic-years-dashboard':
        $response['data'] = getAcademicYearsDashboardData();
        $response['success'] = true;
        break;
    case 'semesters-dashboard':
        $response['data'] = getSemestersDashboardData();
        $response['success'] = true;
        break;
    case 'calendar-dashboard':
        $response['data'] = getCalendarDashboardData();
        $response['success'] = true;
        break;
    case 'settings-dashboard':
        $response['data'] = getSettingsDashboardData();
        $response['success'] = true;
        break;
    default:
        $response['message'] = 'Invalid dashboard type.';
        break;
}

echo json_encode($response);
exit;

/**
 * Functions to get dashboard data
 */

/**
 * Get data for the Academic Years Dashboard
 * 
 * @return array Dashboard data for academic years
 */
function getAcademicYearsDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    // Data based on user role
    $userRoleLevel = getUserRoleLevel();
    
    // Basic data that all roles can access
    $data = [
        'current_year' => '2023-2024',
        'start_date' => 'August 1, 2023',
        'end_date' => 'June 30, 2024',
        'status' => 'Active',
        'total_years' => 5,
        'total_students' => 2450,
        'charts' => [
            'enrollment_trend' => [
                'labels' => ['2019-2020', '2020-2021', '2021-2022', '2022-2023', '2023-2024'],
                'data' => [2100, 2178, 2250, 2317, 2450]
            ]
        ]
    ];
    
    // Additional data for higher roles (admins)
    if ($userRoleLevel >= 90) {
        $data['statistics'] = [
            'completion_rate' => '94.2%',
            'graduation_rate' => '89.5%',
            'retention_rate' => '91.3%',
            'budget_utilization' => '87.5%'
        ];
        
        $data['actions_required'] = [
            ['id' => 1, 'title' => 'Review semester grading', 'due' => '2023-11-15', 'priority' => 'high'],
            ['id' => 2, 'title' => 'Prepare for next academic year budget', 'due' => '2023-12-01', 'priority' => 'medium']
        ];
    }
    
    return $data;
}

/**
 * Get data for the Semesters Dashboard
 * 
 * @return array Dashboard data for semesters
 */
function getSemestersDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    $userRoleLevel = getUserRoleLevel();
    
    $data = [
        'current_semester' => 'First Semester',
        'start_date' => 'August 15, 2023',
        'end_date' => 'December 22, 2023',
        'progress' => '45%',
        'total_courses' => 42,
        'total_exams' => 68,
        'days_remaining' => 58,
        'upcoming_semesters' => [
            [
                'name' => 'Second Semester',
                'period' => 'January 15, 2024 - May 30, 2024',
                'status' => 'Upcoming'
            ],
            [
                'name' => 'Summer Session',
                'period' => 'June 15, 2024 - July 30, 2024',
                'status' => 'Upcoming'
            ]
        ],
        'charts' => [
            'course_distribution' => [
                'labels' => ['Core Courses', 'Electives', 'Labs', 'Seminars'],
                'data' => [24, 10, 6, 2]
            ]
        ]
    ];
    
    // Additional data for teachers and higher
    if ($userRoleLevel >= 50) {
        $data['teaching_schedule'] = [
            'courses_teaching' => 3,
            'total_students' => 87,
            'exam_schedule' => [
                ['date' => '2023-12-12', 'course' => 'Mathematics 101', 'room' => 'Hall A'],
                ['date' => '2023-12-14', 'course' => 'Physics 202', 'room' => 'Lab B']
            ]
        ];
    }
    
    // Admin-specific data
    if ($userRoleLevel >= 80) {
        $data['administrative'] = [
            'rooms_utilization' => '85%',
            'faculty_allocation' => '92%',
            'pending_issues' => 3
        ];
    }
    
    return $data;
}

/**
 * Get data for the Calendar Dashboard
 * 
 * @return array Dashboard data for the academic calendar
 */
function getCalendarDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    $userRoleLevel = getUserRoleLevel();
    
    $data = [
        'current_view' => 'First Semester',
        'current_date' => date('Y-m-d'),
        'upcoming_events' => [
            [
                'date' => '2023-11-01',
                'title' => 'Registration for Spring 2024 begins',
                'type' => 'administrative'
            ],
            [
                'date' => '2023-11-24',
                'title' => 'Thanksgiving Break',
                'type' => 'holiday'
            ],
            [
                'date' => '2023-12-12',
                'title' => 'Final Exams Begin',
                'type' => 'exam'
            ]
        ],
        'event_counts' => [
            'holidays' => 6,
            'exams' => 12,
            'administrative' => 8,
            'other' => 4
        ],
        'charts' => [
            'event_distribution' => [
                'labels' => ['Academic', 'Holidays', 'Exams', 'Administrative', 'Other'],
                'data' => [15, 6, 12, 8, 4]
            ]
        ]
    ];
    
    // Department head and admin data
    if ($userRoleLevel >= 80) {
        $data['calendar_management'] = [
            'pending_approvals' => 2,
            'last_modified' => '2023-10-15',
            'modified_by' => 'John Smith',
            'next_sync' => '2023-11-01'
        ];
    }
    
    return $data;
}

/**
 * Get data for the Settings Dashboard
 * 
 * @return array Dashboard data for settings
 */
function getSettingsDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    // Only super_admin should access this
    if (getUserRoleLevel() < 100) {
        return [
            'error' => 'Insufficient privileges'
        ];
    }
    
    return [
        'system_settings' => [
            'default_year_format' => 'With Hyphen (2023-2024)',
            'default_start_month' => 'August',
            'auto_create_semesters' => true,
            'lock_past_semesters' => true
        ],
        'notification_settings' => [
            'notify_semester_start' => true,
            'days_before_start' => 7,
            'notify_exam_week' => true,
            'notify_grade_submission' => true
        ],
        'calendar_settings' => [
            'display_format' => 'Timeline View',
            'ical_export' => true,
            'show_event_details' => true
        ],
        'advanced_settings' => [
            'academic_year_rollover' => 'Manual',
            'data_retention' => '5 years',
            'auto_archive' => false
        ],
        'system_health' => [
            'status' => 'Good',
            'last_backup' => '2023-10-20',
            'database_size' => '124.5 MB',
            'users_online' => 15
        ]
    ];
} 