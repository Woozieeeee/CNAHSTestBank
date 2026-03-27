<?php
// Define user roles and their permissions
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_FACULTY', 'faculty');
define('ROLE_STUDENT', 'student');

// Define permissions
$PERMISSIONS = [
    // Super Admin Permissions
    ROLE_SUPER_ADMIN => [
        'manage_all_users',
        'manage_academic_years',
        'view_audit_logs',
        'manage_system_settings',
        'view_system_analytics',
        'manage_security',
        'perform_maintenance',
        'view_all_reports'
    ],
    
    // Admin Permissions (Merged with Super Admin)
    ROLE_ADMIN => [
        // Original Admin Permissions
        'manage_faculty_students',
        'manage_exams',
        'manage_question_bank',
        'track_violations',
        'manage_announcements',
        'manage_academic_calendar',
        'generate_reports',
        'manage_admin_settings',
        
        // Merged Super Admin Permissions
        'manage_all_users',
        'manage_academic_years',
        'view_audit_logs',
        'manage_system_settings',
        'view_system_analytics',
        'manage_security',
        'perform_maintenance',
        'view_all_reports'
    ],
    
    // Faculty Permissions
    ROLE_FACULTY => [
        // Course Management
        'view_own_courses',
        'manage_course_resources',
        'view_course_enrollments',
        
        // Exam Management
        'create_exams',
        'edit_exams',
        'delete_exams',
        'view_exam_results',
        'grade_exams',
        'manage_question_bank',
        
        // Student Management
        'view_student_list',
        'view_student_profiles',
        'view_student_results',
        
        // Analytics
        'view_course_analytics',
        'view_student_performance',
        
        // Schedule
        'view_schedule',
        'manage_schedule',
        
        // Resources
        'upload_resources',
        'manage_resources',
        
        // Violations
        'report_violations',
        'view_violations'
    ],
    
    // Student Permissions
    ROLE_STUDENT => [
        // Course Access
        'view_enrolled_courses',
        'view_course_schedule',
        'access_course_resources',
        
        // Exam Access
        'view_available_exams',
        'take_exams',
        'view_practice_tests',
        'view_exam_results',
        
        // Profile
        'view_own_profile',
        'update_own_profile',
        
        // Performance
        'view_own_performance',
        'view_own_results',
        
        // Resources
        'download_resources',
        'view_announcements',
        
        // Schedule
        'view_own_schedule'
    ]
];

// Function to check if a user has a specific permission
function hasPermission($userRole, $permission) {
    global $PERMISSIONS;
    return isset($PERMISSIONS[$userRole]) && in_array($permission, $PERMISSIONS[$userRole]);
}

// Function to get all permissions for a role
function getRolePermissions($userRole) {
    global $PERMISSIONS;
    return $PERMISSIONS[$userRole] ?? [];
}
