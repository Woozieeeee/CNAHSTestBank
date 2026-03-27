<?php
/**
 * API for handling dashboard data for different tabs in the Security Control system
 */

// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
try { AuthMiddleware::requireRole(['admin','super_admin']); } catch (Throwable $e) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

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
// In production, you would add proper permission checks

// Get the dashboard data based on the requested type
switch ($dashboard) {
    case 'authentication-dashboard':
        $response['data'] = getAuthenticationDashboardData();
        $response['success'] = true;
        break;
    case 'access-control-dashboard':
        $response['data'] = getAccessControlDashboardData();
        $response['success'] = true;
        break;
    case 'session-dashboard':
        $response['data'] = getSessionDashboardData();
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
 * Get data for the Authentication Dashboard
 * 
 * @return array Dashboard data for authentication
 */
function getAuthenticationDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'failedLoginsToday' => 15,
        'twoFactorUsers' => 42,
        'lockedAccounts' => 3,
        'passwordResets' => 7,
        'passwordPolicy' => [
            'minLength' => 8,
            'requireUppercase' => true,
            'requireLowercase' => true,
            'requireNumbers' => true,
            'requireSpecialChars' => false,
            'expiryDays' => 90
        ],
        'loginSecurity' => [
            'maxAttempts' => 5,
            'lockoutDuration' => 30,
            'require2FA' => true
        ]
    ];
}

/**
 * Get data for the Access Control Dashboard
 * 
 * @return array Dashboard data for access control
 */
function getAccessControlDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'totalRoles' => 6,
        'totalPermissions' => 24,
        'permissionChanges' => 15,
        'adminUsers' => 8,
        'roles' => ['Super Admin', 'Admin', 'Department Head', 'Faculty'],
        'permissions' => [
            [
                'name' => 'User Management',
                'roleAccess' => [
                    'super admin' => true,
                    'admin' => true,
                    'department head' => false,
                    'faculty' => false
                ],
                'criticalForRole' => ['super admin']
            ],
            [
                'name' => 'System Settings',
                'roleAccess' => [
                    'super admin' => true,
                    'admin' => false,
                    'department head' => false,
                    'faculty' => false
                ],
                'criticalForRole' => ['super admin']
            ],
            [
                'name' => 'Content Management',
                'roleAccess' => [
                    'super admin' => true,
                    'admin' => true,
                    'department head' => true,
                    'faculty' => false
                ]
            ],
            [
                'name' => 'Course Management',
                'roleAccess' => [
                    'super admin' => true,
                    'admin' => true,
                    'department head' => true,
                    'faculty' => true
                ]
            ],
            [
                'name' => 'Student Records',
                'roleAccess' => [
                    'super admin' => true,
                    'admin' => true,
                    'department head' => true,
                    'faculty' => false
                ]
            ]
        ],
        'recentChanges' => [
            [
                'user' => 'John Smith (Admin)',
                'role' => 'Faculty',
                'permission' => 'Course Management',
                'change' => 'Granted Access',
                'date' => '2023-10-20 14:25:33'
            ],
            [
                'user' => 'Jane Doe (Super Admin)',
                'role' => 'Department Head',
                'permission' => 'Student Records',
                'change' => 'Granted Access',
                'date' => '2023-10-18 10:12:45'
            ],
            [
                'user' => 'John Smith (Admin)',
                'role' => 'Admin',
                'permission' => 'System Settings',
                'change' => 'Revoked Access',
                'date' => '2023-10-15 09:33:18'
            ]
        ]
    ];
}

/**
 * Get data for the Session Management Dashboard
 * 
 * @return array Dashboard data for session management
 */
function getSessionDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'activeSessions' => 32,
        'loggedInAdmins' => 4,
        'avgSessionLength' => 45,
        'sessionTimeouts' => 8,
        'sessionSettings' => [
            'timeout' => 30,
            'allowConcurrentSessions' => true,
            'forceLogoutOnPasswordChange' => true
        ],
        'sessions' => [
            [
                'user' => 'John Smith (Admin)',
                'ipAddress' => '192.168.1.45',
                'device' => 'Chrome on Windows',
                'loginTime' => '2023-10-24 09:15:22',
                'lastActivity' => '2023-10-24 10:05:43'
            ],
            [
                'user' => 'Jane Doe (Super Admin)',
                'ipAddress' => '192.168.1.22',
                'device' => 'Firefox on MacOS',
                'loginTime' => '2023-10-24 08:45:12',
                'lastActivity' => '2023-10-24 10:10:33'
            ],
            [
                'user' => 'Robert Johnson (Department Head)',
                'ipAddress' => '192.168.2.33',
                'device' => 'Chrome on Windows',
                'loginTime' => '2023-10-24 09:30:45',
                'lastActivity' => '2023-10-24 09:55:18'
            ],
            [
                'user' => 'Maria Garcia (Faculty)',
                'ipAddress' => '192.168.3.15',
                'device' => 'Safari on iPad',
                'loginTime' => '2023-10-24 09:22:10',
                'lastActivity' => '2023-10-24 10:08:22'
            ],
            [
                'user' => 'David Wilson (Admin)',
                'ipAddress' => '192.168.1.48',
                'device' => 'Edge on Windows',
                'loginTime' => '2023-10-24 10:05:33',
                'lastActivity' => '2023-10-24 10:10:15'
            ]
        ]
    ];
}

/**
 * Get data for the Audit Dashboard
 * 
 * @return array Dashboard data for audit
 */
function getAuditDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'totalEvents' => 534,
        'eventsToday' => 48,
        'errorEvents' => 5,
        'systemChanges' => 12,
        'auditSettings' => [
            'enableAuditLogging' => true,
            'eventsToLog' => ['logins', 'failedLogins', 'dataChanges', 'settingsChanges', 'userManagement'],
            'retentionDays' => 90
        ],
        'auditLogs' => [
            [
                'timestamp' => '2023-10-24 10:15:33',
                'user' => 'John Smith (Admin)',
                'ipAddress' => '192.168.1.45',
                'action' => 'Update',
                'details' => 'Modified course settings for Physics 101'
            ],
            [
                'timestamp' => '2023-10-24 10:10:22',
                'user' => 'Jane Doe (Super Admin)',
                'ipAddress' => '192.168.1.22',
                'action' => 'Create',
                'details' => 'Created new faculty account for David Johnson'
            ],
            [
                'timestamp' => '2023-10-24 10:05:45',
                'user' => 'Robert Johnson (Department Head)',
                'ipAddress' => '192.168.2.33',
                'action' => 'View',
                'details' => 'Viewed student records for Physics Department'
            ],
            [
                'timestamp' => '2023-10-24 10:02:15',
                'user' => 'System',
                'ipAddress' => 'localhost',
                'action' => 'Backup',
                'details' => 'Automated database backup completed'
            ],
            [
                'timestamp' => '2023-10-24 09:58:33',
                'user' => 'Unknown',
                'ipAddress' => '203.45.67.89',
                'action' => 'Login',
                'details' => 'Failed login attempt (username: admin)'
            ],
            [
                'timestamp' => '2023-10-24 09:45:12',
                'user' => 'Maria Garcia (Faculty)',
                'ipAddress' => '192.168.3.15',
                'action' => 'Update',
                'details' => 'Updated assignment due date for Mathematics 202'
            ],
            [
                'timestamp' => '2023-10-24 09:30:48',
                'user' => 'David Wilson (Admin)',
                'ipAddress' => '192.168.1.48',
                'action' => 'Delete',
                'details' => 'Deleted expired announcement from dashboard'
            ],
            [
                'timestamp' => '2023-10-24 09:25:22',
                'user' => 'System',
                'ipAddress' => 'localhost',
                'action' => 'Maintenance',
                'details' => 'Cache cleared and system optimized'
            ],
            [
                'timestamp' => '2023-10-24 09:15:45',
                'user' => 'John Smith (Admin)',
                'ipAddress' => '192.168.1.45',
                'action' => 'Login',
                'details' => 'Successfully logged in to admin dashboard'
            ],
            [
                'timestamp' => '2023-10-24 09:10:33',
                'user' => 'Jane Doe (Super Admin)',
                'ipAddress' => '192.168.1.22',
                'action' => 'Settings',
                'details' => 'Modified system notification settings'
            ]
        ]
    ];
} 
