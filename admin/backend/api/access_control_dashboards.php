<?php
/**
 * API for handling dashboard data for different tabs in the Access Control system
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

// For now, skip permission check for development purposes
// In production, you would uncomment this:
/*
if (!canAccessDashboard($dashboard)) {
    $response['message'] = 'You do not have permission to access this dashboard.';
    http_response_code(403); // Forbidden
    echo json_encode($response);
    exit;
}
*/

// Get the dashboard data based on the requested type
switch ($dashboard) {
    case 'permissions-dashboard':
        $response['data'] = getPermissionsDashboardData();
        $response['success'] = true;
        break;
    case 'roles-dashboard':
        $response['data'] = getRolesDashboardData();
        $response['success'] = true;
        break;
    case 'resources-dashboard':
        $response['data'] = getResourcesDashboardData();
        $response['success'] = true;
        break;
    case 'audit-dashboard':
        $response['data'] = getAuditDashboardData();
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
 * Get data for the Permissions Dashboard
 * 
 * @return array Dashboard data for permissions
 */
function getPermissionsDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'totalPermissions' => 24,
        'permissionSets' => 8,
        'recentChanges' => 5,
        'permissionGroups' => 4,
        'roles' => ['Administrator', 'Faculty', 'Student', 'Guest'],
        'permissionMatrix' => [
            [
                'name' => 'User Management',
                'permissions' => [
                    'administrator' => 'Full',
                    'faculty' => 'Read',
                    'student' => 'None',
                    'guest' => 'None'
                ],
                'lastModified' => 'Jun 15, 2023'
            ],
            [
                'name' => 'Question Bank',
                'permissions' => [
                    'administrator' => 'Full',
                    'faculty' => 'Write',
                    'student' => 'Read',
                    'guest' => 'None'
                ],
                'lastModified' => 'Jun 18, 2023'
            ],
            [
                'name' => 'Exam Creation',
                'permissions' => [
                    'administrator' => 'Full',
                    'faculty' => 'Write',
                    'student' => 'None',
                    'guest' => 'None'
                ],
                'lastModified' => 'Jun 20, 2023'
            ],
            [
                'name' => 'System Settings',
                'permissions' => [
                    'administrator' => 'Full',
                    'faculty' => 'None',
                    'student' => 'None',
                    'guest' => 'None'
                ],
                'lastModified' => 'Jun 10, 2023'
            ],
            [
                'name' => 'Reports',
                'permissions' => [
                    'administrator' => 'Full',
                    'faculty' => 'Read',
                    'student' => 'Read',
                    'guest' => 'None'
                ],
                'lastModified' => 'Jun 22, 2023'
            ],
            [
                'name' => 'Exam Taking',
                'permissions' => [
                    'administrator' => 'Full',
                    'faculty' => 'Write',
                    'student' => 'Write',
                    'guest' => 'None'
                ],
                'lastModified' => 'Jun 25, 2023'
            ]
        ]
    ];
}

/**
 * Get data for the Roles Dashboard
 * 
 * @return array Dashboard data for roles
 */
function getRolesDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'totalRoles' => 6,
        'customRoles' => 2,
        'roleAssignments' => 145,
        'roleHierarchies' => 1,
        'roles' => [
            [
                'name' => 'Super Admin',
                'description' => 'Full system access with all privileges',
                'accessLevel' => 'Level 100',
                'accessLevelPercentage' => 100,
                'userCount' => 3,
                'isCustom' => false,
                'isSystem' => true
            ],
            [
                'name' => 'Administrator',
                'description' => 'Administrative access to most system features',
                'accessLevel' => 'Level 90',
                'accessLevelPercentage' => 90,
                'userCount' => 8,
                'isCustom' => false,
                'isSystem' => true
            ],
            [
                'name' => 'Department Head',
                'description' => 'Departmental oversight with limited administrative capabilities',
                'accessLevel' => 'Level 80',
                'accessLevelPercentage' => 80,
                'userCount' => 15,
                'isCustom' => true,
                'isSystem' => false
            ],
            [
                'name' => 'Faculty',
                'description' => 'Access to teaching resources and student management',
                'accessLevel' => 'Level 50',
                'accessLevelPercentage' => 50,
                'userCount' => 42,
                'isCustom' => false,
                'isSystem' => true
            ],
            [
                'name' => 'Teaching Assistant',
                'description' => 'Limited access to assist faculty with teaching duties',
                'accessLevel' => 'Level 30',
                'accessLevelPercentage' => 30,
                'userCount' => 22,
                'isCustom' => true,
                'isSystem' => false
            ],
            [
                'name' => 'Student',
                'description' => 'Basic access to learning materials and assessments',
                'accessLevel' => 'Level 10',
                'accessLevelPercentage' => 10,
                'userCount' => 2450,
                'isCustom' => false,
                'isSystem' => true
            ]
        ]
    ];
}

/**
 * Get data for the Resources Dashboard
 * 
 * @return array Dashboard data for resources
 */
function getResourcesDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'totalResources' => 12,
        'resourceCategories' => 4,
        'accessControlledResources' => 10,
        'publicResources' => 2,
        'resources' => [
            [
                'name' => 'User Management',
                'category' => 'Administrative',
                'accessType' => 'Restricted',
                'rolesWithAccess' => ['Administrator', 'Super Admin'],
                'lastModified' => 'Jun 15, 2023'
            ],
            [
                'name' => 'Question Bank',
                'category' => 'Academic',
                'accessType' => 'Restricted',
                'rolesWithAccess' => ['Administrator', 'Faculty', 'Department Head'],
                'lastModified' => 'Jun 18, 2023'
            ],
            [
                'name' => 'Exam Creation',
                'category' => 'Academic',
                'accessType' => 'Restricted',
                'rolesWithAccess' => ['Administrator', 'Faculty'],
                'lastModified' => 'Jun 20, 2023'
            ],
            [
                'name' => 'System Settings',
                'category' => 'System',
                'accessType' => 'Restricted',
                'rolesWithAccess' => ['Administrator', 'Super Admin'],
                'lastModified' => 'Jun 10, 2023'
            ],
            [
                'name' => 'Reports',
                'category' => 'Analytics',
                'accessType' => 'Restricted',
                'rolesWithAccess' => ['Administrator', 'Faculty', 'Department Head'],
                'lastModified' => 'Jun 22, 2023'
            ],
            [
                'name' => 'Exam Taking',
                'category' => 'Academic',
                'accessType' => 'Restricted',
                'rolesWithAccess' => ['Student', 'Faculty', 'Administrator'],
                'lastModified' => 'Jun 25, 2023'
            ],
            [
                'name' => 'Help Documentation',
                'category' => 'Support',
                'accessType' => 'Public',
                'rolesWithAccess' => ['All Users'],
                'lastModified' => 'Jun 5, 2023'
            ],
            [
                'name' => 'Public Website',
                'category' => 'Marketing',
                'accessType' => 'Public',
                'rolesWithAccess' => ['All Users'],
                'lastModified' => 'Jun 1, 2023'
            ]
        ],
        'categories' => [
            [
                'name' => 'Administrative',
                'description' => 'Resources for managing the system and users',
                'resourceCount' => 2
            ],
            [
                'name' => 'Academic',
                'description' => 'Resources related to teaching and learning',
                'resourceCount' => 3
            ],
            [
                'name' => 'System',
                'description' => 'Core system functionality and configuration',
                'resourceCount' => 2
            ],
            [
                'name' => 'Analytics',
                'description' => 'Reporting and data analysis tools',
                'resourceCount' => 3
            ],
            [
                'name' => 'Support',
                'description' => 'Help and documentation resources',
                'resourceCount' => 1
            ],
            [
                'name' => 'Marketing',
                'description' => 'Public-facing promotional resources',
                'resourceCount' => 1
            ]
        ]
    ];
}

/**
 * Get data for the Audit Dashboard
 * 
 * @return array Dashboard data for audit trail
 */
function getAuditDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'totalEvents' => 245,
        'eventsToday' => 32,
        'errorEvents' => 3,
        'permissionChanges' => 8,
        'auditEvents' => [
            [
                'timestamp' => '2023-10-24 15:32:45',
                'user' => 'John Smith (Admin)',
                'action' => 'Update',
                'resource' => 'User Permissions',
                'details' => 'Changed faculty access to Question Bank from Read to Write',
                'ipAddress' => '192.168.1.45',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-24 14:18:22',
                'user' => 'Jane Doe (Faculty)',
                'action' => 'Create',
                'resource' => 'Exam',
                'details' => 'Created new exam: Midterm Physics 101',
                'ipAddress' => '192.168.2.32',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-24 13:45:10',
                'user' => 'Mike Johnson (Department Head)',
                'action' => 'View',
                'resource' => 'Department Reports',
                'details' => 'Viewed student performance report for Physics Department',
                'ipAddress' => '192.168.3.21',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-24 12:30:15',
                'user' => 'Sarah Lee (Student)',
                'action' => 'Login',
                'resource' => 'Student Portal',
                'details' => 'Successfully logged in',
                'ipAddress' => '192.168.4.87',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-24 11:22:36',
                'user' => 'Unknown',
                'action' => 'Login',
                'resource' => 'Admin Portal',
                'details' => 'Failed login attempt (3rd consecutive failure)',
                'ipAddress' => '203.45.67.89',
                'status' => 'Failure'
            ],
            [
                'timestamp' => '2023-10-24 10:15:42',
                'user' => 'System',
                'action' => 'Backup',
                'resource' => 'Database',
                'details' => 'Scheduled daily backup completed',
                'ipAddress' => 'localhost',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-24 09:47:18',
                'user' => 'Robert Thompson (Admin)',
                'action' => 'Update',
                'resource' => 'System Settings',
                'details' => 'Changed mail server configuration',
                'ipAddress' => '192.168.1.48',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-24 08:32:55',
                'user' => 'Lisa Chen (Faculty)',
                'action' => 'Access',
                'resource' => 'Student Records',
                'details' => 'Attempted to access unauthorized student data',
                'ipAddress' => '192.168.2.54',
                'status' => 'Warning'
            ],
            [
                'timestamp' => '2023-10-24 07:25:33',
                'user' => 'System',
                'action' => 'Clean',
                'resource' => 'Temporary Files',
                'details' => 'Cleaned temporary files older than 30 days',
                'ipAddress' => 'localhost',
                'status' => 'Success'
            ],
            [
                'timestamp' => '2023-10-23 23:18:45',
                'user' => 'John Smith (Admin)',
                'action' => 'Create',
                'resource' => 'User Account',
                'details' => 'Created new faculty account for David Wilson',
                'ipAddress' => '192.168.1.45',
                'status' => 'Success'
            ]
        ]
    ];
} 