<?php
/**
 * Violation History API
 * 
 * This file provides mock data for the violation history dashboard interface
 */

// Add CORS headers for development
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Simulate processing delay
usleep(300000); // 300ms delay

// Get the requested tab
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'all';

// Get filter data if this is a POST request
$filters = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestBody = file_get_contents('php://input');
    $filters = json_decode($requestBody, true) ?: [];
}

// Prepare the response
$response = [
    'success' => true,
    'message' => 'Data retrieved successfully',
    'data' => []
];

// Generate mock data based on the requested tab
switch ($tab) {
    case 'all':
        $response['data'] = getAllViolationsData($filters);
        break;
    case 'pending':
        $response['data'] = getPendingViolationsData($filters);
        break;
    case 'resolved':
        $response['data'] = getResolvedViolationsData($filters);
        break;
    case 'reports':
        $response['data'] = getReportsData($filters);
        break;
    default:
        $response['success'] = false;
        $response['message'] = 'Invalid tab specified';
}

// Output the JSON response
echo json_encode($response);
exit;

/**
 * Generate mock data for the All Violations tab
 * 
 * @param array $filters Optional filters to apply
 * @return array
 */
function getAllViolationsData($filters = []) {
    $baseData = getBaseViolationData();
    
    // Apply filters if present
    if (!empty($filters)) {
        $baseData['violations'] = array_values(array_filter($baseData['violations'], function($violation) use ($filters) {
            $match = true;
            
            // Filter by type
            if (!empty($filters['type']) && $filters['type'] !== 'All Types') {
                if ($violation['type'] !== $filters['type']) {
                    $match = false;
                }
            }
            
            // Filter by severity
            if (!empty($filters['severity']) && $filters['severity'] !== 'All Levels') {
                if ($violation['severity'] !== $filters['severity']) {
                    $match = false;
                }
            }

            // Filter by status
            if (!empty($filters['status']) && $filters['status'] !== 'All Statuses') {
                if ($violation['status'] !== $filters['status']) {
                    $match = false;
                }
            }
            
            return $match;
        }));
        
        $baseData['totalViolations'] = count($baseData['violations']);
    }
    
    return $baseData;
}

/**
 * Generate mock data for the Pending Violations tab
 * 
 * @param array $filters Optional filters to apply
 * @return array
 */
function getPendingViolationsData($filters = []) {
    $baseData = getBaseViolationData();
    
    // Filter to only include pending violations
    $baseData['violations'] = array_values(array_filter($baseData['violations'], function($violation) {
        return $violation['status'] === 'Pending' || $violation['status'] === 'Under Review';
    }));
    
    $baseData['totalViolations'] = count($baseData['violations']);
    
    return $baseData;
}

/**
 * Generate mock data for the Resolved Violations tab
 * 
 * @param array $filters Optional filters to apply
 * @return array
 */
function getResolvedViolationsData($filters = []) {
    $baseData = getBaseViolationData();
    
    // Filter to only include resolved violations
    $baseData['violations'] = array_values(array_filter($baseData['violations'], function($violation) {
        return $violation['status'] === 'Confirmed' || $violation['status'] === 'Dismissed';
    }));
    
    $baseData['totalViolations'] = count($baseData['violations']);
    
    return $baseData;
}

/**
 * Generate mock data for the Reports tab
 * 
 * @param array $filters Optional filters to apply
 * @return array
 */
function getReportsData($filters = []) {
    return [
        'summary' => [
            'totalViolations' => 247,
            'pendingReview' => 18,
            'violationRate' => '3.2%',
            'repeatOffenders' => 12
        ],
        'violationsByType' => [
            'labels' => ['Tab Switching', 'Unauthorized Materials', 'Multiple IPs', 'Unauthorized Communication', 'Time Violations', 'Other'],
            'data' => [85, 42, 35, 28, 22, 35]
        ],
        'violationsByExam' => [
            'labels' => ['Anatomy Final', 'Pharmacology Midterm', 'Nursing Ethics', 'Psychology 101', 'Clinical Practice'],
            'data' => [58, 47, 42, 36, 29]
        ],
        'violationTrend' => [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'data' => [18, 24, 30, 25, 32, 28, 15, 22, 27, 26, 0, 0]
        ],
        'severityDistribution' => [
            'labels' => ['Low', 'Medium', 'High', 'Critical'],
            'data' => [56, 98, 72, 21]
        ],
        'resolutionRate' => [
            'labels' => ['Confirmed', 'Dismissed', 'Pending'],
            'data' => [128, 101, 18]
        ],
        'topDepartments' => [
            ['name' => 'Nursing', 'count' => 68, 'rate' => '4.2%'],
            ['name' => 'Medical', 'count' => 52, 'rate' => '3.5%'],
            ['name' => 'Pharmacy', 'count' => 45, 'rate' => '3.8%'],
            ['name' => 'Psychology', 'count' => 38, 'rate' => '2.9%'],
            ['name' => 'Dentistry', 'count' => 24, 'rate' => '2.1%']
        ]
    ];
}

/**
 * Generate base violation data that's used across multiple tabs
 * 
 * @return array
 */
function getBaseViolationData() {
    return [
        'totalViolations' => 247,
        'statistics' => [
            'totalViolations' => 247,
            'pendingReview' => 18,
            'violationRate' => '3.2%',
            'repeatOffenders' => 12
        ],
        'filters' => [
            'severity' => ['All Levels', 'Low', 'Medium', 'High', 'Critical'],
            'exams' => ['All Exams', 'Anatomy Final', 'Pharmacology Midterm', 'Nursing Ethics', 'Psychology 101', 'Clinical Practice'],
            'departments' => ['All Departments', 'Nursing', 'Medical', 'Pharmacy', 'Psychology', 'Dentistry']
        ],
        'violations' => [
            [
                'id' => 'VIO-2306',
                'student' => 'Alex Morgan',
                'exam' => 'Calculus I',
                'type' => 'Camera Violation',
                'severity' => 'High',
                'date' => 'Oct 16, 2023',
                'evidence' => 'https://placehold.co/60x40/dc3545/ffffff?text=CAM',
                'status' => 'Pending'
            ],
            [
                'id' => 'VIO-2305',
                'student' => 'John Smith',
                'exam' => 'Anatomy Final',
                'type' => 'Multiple Browser Tabs',
                'severity' => 'High',
                'date' => 'Oct 15, 2023',
                'evidence' => 'https://placehold.co/60x40/dc3545/ffffff?text=IMG',
                'status' => 'Pending'
            ],
            [
                'id' => 'VIO-2304',
                'student' => 'Sarah Johnson',
                'exam' => 'Pharmacology Midterm',
                'type' => 'Unauthorized Materials',
                'severity' => 'Critical',
                'date' => 'Oct 12, 2023',
                'evidence' => 'https://placehold.co/60x40/dc3545/ffffff?text=IMG',
                'status' => 'Confirmed'
            ],
            [
                'id' => 'VIO-2303',
                'student' => 'Michael Brown',
                'exam' => 'Nursing Ethics',
                'type' => 'Multiple IP Addresses',
                'severity' => 'Medium',
                'date' => 'Oct 10, 2023',
                'evidence' => 'https://placehold.co/60x40/ffc107/ffffff?text=IMG',
                'status' => 'Dismissed'
            ],
            [
                'id' => 'VIO-2302',
                'student' => 'Jennifer Davis',
                'exam' => 'Anatomy Final',
                'type' => 'Unauthorized Communication',
                'severity' => 'High',
                'date' => 'Oct 8, 2023',
                'evidence' => 'https://placehold.co/60x40/dc3545/ffffff?text=IMG',
                'status' => 'Confirmed'
            ],
            [
                'id' => 'VIO-2301',
                'student' => 'Robert Wilson',
                'exam' => 'Pharmacology Midterm',
                'type' => 'Time Violation',
                'severity' => 'Low',
                'date' => 'Oct 5, 2023',
                'evidence' => 'https://placehold.co/60x40/198754/ffffff?text=IMG',
                'status' => 'Dismissed'
            ],
            [
                'id' => 'VIO-2300',
                'student' => 'Emily Martinez',
                'exam' => 'Psychology 101',
                'type' => 'Identity Verification',
                'severity' => 'High',
                'date' => 'Oct 3, 2023',
                'evidence' => 'https://placehold.co/60x40/dc3545/ffffff?text=IMG',
                'status' => 'Under Review'
            ],
            [
                'id' => 'VIO-2299',
                'student' => 'Daniel Taylor',
                'exam' => 'Clinical Practice',
                'type' => 'Unauthorized Software',
                'severity' => 'Medium',
                'date' => 'Oct 2, 2023',
                'evidence' => 'https://placehold.co/60x40/ffc107/ffffff?text=IMG',
                'status' => 'Pending'
            ],
            [
                'id' => 'VIO-2298',
                'student' => 'Sophia Anderson',
                'exam' => 'Nursing Ethics',
                'type' => 'Multiple Windows',
                'severity' => 'Medium',
                'date' => 'Oct 1, 2023',
                'evidence' => 'https://placehold.co/60x40/ffc107/ffffff?text=IMG',
                'status' => 'Confirmed'
            ]
        ],
        'recentActivity' => [
            [
                'time' => 'Today, 10:45 AM',
                'title' => 'New violation reported',
                'description' => 'A new violation has been flagged for student Emily Johnson during Pharmacology Final'
            ],
            [
                'time' => 'Today, 9:12 AM',
                'title' => 'Violation #VIO-2304 confirmed',
                'description' => 'Admin user Mark Thompson has confirmed violation for Sarah Johnson'
            ],
            [
                'time' => 'Yesterday, 3:45 PM',
                'title' => 'Violation #VIO-2303 dismissed',
                'description' => 'Technical error determined to be the cause, not student misconduct'
            ],
            [
                'time' => 'Yesterday, 11:30 AM',
                'title' => 'New evidence added',
                'description' => 'Additional screenshot evidence added to violation #VIO-2302'
            ],
            [
                'time' => 'Oct 10, 2023, 2:15 PM',
                'title' => 'Violation appeal received',
                'description' => 'Student Michael Brown has submitted an appeal for violation #VIO-2303'
            ]
        ]
    ];
} 