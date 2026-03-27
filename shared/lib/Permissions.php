<?php
/**
 * Unified Permissions System
 * Role-based access control for all portals
 * 
 * @package Shared
 * @version 1.1.0
 * @date 2025-12-09
 */

class Permissions {
    
    // Role constants
    const ROLE_SUPER_ADMIN = 'super_admin'; // Deprecated but kept for backward compatibility
    const ROLE_ADMIN = 'admin';
    const ROLE_FACULTY = 'faculty';
    const ROLE_STUDENT = 'student';
    
    // Permission definitions
    private static $permissions = [
        // Super Admin permissions merged into Admin
        self::ROLE_SUPER_ADMIN => [
            'manage_all_users',
            'manage_admins',
            'manage_faculty',
            'manage_students',
            'view_audit_logs',
            'manage_system_settings',
            'view_system_analytics',
            'manage_security',
            'perform_maintenance',
            'backup_restore',
            'view_all_exams',
            'override_exams',
            'view_all_grades',
            'override_grades',
            'manage_announcements',
            'view_all_violations',
            'manage_violations'
        ],
        
        // Admin now has ALL permissions
        self::ROLE_ADMIN => [
            // Original Admin Permissions
            'manage_faculty',
            'manage_students',
            'manage_exams',
            'manage_question_bank',
            'track_violations',
            'manage_announcements',
            'generate_reports',
            'manage_admin_settings',
            'view_faculty_analytics',
            'view_student_analytics',
            'enroll_students',
            'view_grades',
            
            // Merged Super Admin Permissions
            'manage_all_users',
            'manage_admins',
            'view_audit_logs',
            'manage_system_settings',
            'view_system_analytics',
            'manage_security',
            'perform_maintenance',
            'backup_restore',
            'view_all_exams',
            'override_exams',
            'view_all_grades',
            'override_grades',
            'view_all_violations',
            'manage_violations'
        ],
        
        self::ROLE_FACULTY => [
            'view_own_courses',
            'manage_course_resources',
            'view_course_enrollments',
            'create_exams',
            'edit_exams',
            'delete_exams',
            'view_exam_results',
            'grade_exams',
            'manage_question_bank',
            'view_student_list',
            'view_student_profiles',
            'view_student_results',
            'view_course_analytics',
            'view_student_performance',
            'enroll_students',
            'set_grade_weights',
            'view_attendance',
            'upload_resources',
            'manage_resources',
            'report_violations',
            'view_violations'
        ],
        
        self::ROLE_STUDENT => [
            'view_enrolled_courses',
            'view_course_schedule',
            'access_course_resources',
            'view_available_exams',
            'take_exams',
            'view_practice_tests',
            'view_exam_results',
            'view_own_profile',
            'update_own_profile',
            'view_own_performance',
            'view_own_results',
            'view_own_grades',
            'view_own_attendance',
            'download_resources',
            'view_announcements',
            'view_own_schedule',
            'create_practice_sets',
            'view_own_violations'
        ]
    ];
    
    /**
     * Check if user has permission
     * 
     * @param string $role User role
     * @param string $permission Permission to check
     * @return bool
     */
    public static function has($role, $permission) {
        if (!isset(self::$permissions[$role])) {
            return false;
        }
        
        return in_array($permission, self::$permissions[$role], true);
    }
    
    /**
     * Check if user has any of the permissions
     * 
     * @param string $role User role
     * @param array $permissions Permissions to check
     * @return bool
     */
    public static function hasAny($role, $permissions) {
        foreach ($permissions as $permission) {
            if (self::has($role, $permission)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if user has all permissions
     * 
     * @param string $role User role
     * @param array $permissions Permissions to check
     * @return bool
     */
    public static function hasAll($role, $permissions) {
        foreach ($permissions as $permission) {
            if (!self::has($role, $permission)) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Get all permissions for a role
     * 
     * @param string $role User role
     * @return array
     */
    public static function getPermissions($role) {
        return self::$permissions[$role] ?? [];
    }
    
    /**
     * Check if role can manage another role
     * 
     * @param string $userRole Current user's role
     * @param string $targetRole Target role to manage
     * @return bool
     */
    public static function canManageRole($userRole, $targetRole) {
        // Super admin can manage all roles (legacy check)
        if ($userRole === self::ROLE_SUPER_ADMIN) {
            return true;
        }
        
        // Admin can now manage EVERYONE including other admins
        if ($userRole === self::ROLE_ADMIN) {
            return in_array($targetRole, [self::ROLE_ADMIN, self::ROLE_FACULTY, self::ROLE_STUDENT, self::ROLE_SUPER_ADMIN], true);
        }
        
        // Faculty and students cannot manage other users
        return false;
    }
    
    /**
     * Get role hierarchy level
     * 
     * @param string $role
     * @return int Higher number = more privileges
     */
    public static function getRoleLevel($role) {
        $levels = [
            self::ROLE_STUDENT => 1,
            self::ROLE_FACULTY => 2,
            self::ROLE_ADMIN => 4, // Admin promoted to level 4
            self::ROLE_SUPER_ADMIN => 4 // Same level as admin
        ];
        
        return $levels[$role] ?? 0;
    }
    
    /**
     * Check if role is higher than another
     * 
     * @param string $role1
     * @param string $role2
     * @return bool
     */
    public static function isHigherRole($role1, $role2) {
        return self::getRoleLevel($role1) > self::getRoleLevel($role2);
    }
    
    /**
     * Require permission or die
     * 
     * @param string $role User role
     * @param string $permission Required permission
     * @param string $message Error message
     */
    public static function require($role, $permission, $message = 'Access denied') {
        if (!self::has($role, $permission)) {
            require_once __DIR__ . '/Response.php';
            Response::forbidden($message);
        }
    }
    
    /**
     * Require any permission or die
     * 
     * @param string $role User role
     * @param array $permissions Required permissions
     * @param string $message Error message
     */
    public static function requireAny($role, $permissions, $message = 'Access denied') {
        if (!self::hasAny($role, $permissions)) {
            require_once __DIR__ . '/Response.php';
            Response::forbidden($message);
        }
    }
    
    /**
     * Require role or die
     * 
     * @param string $userRole Current user's role
     * @param array $allowedRoles Allowed roles
     * @param string $message Error message
     */
    public static function requireRole($userRole, $allowedRoles, $message = 'Access denied') {
        if (!in_array($userRole, $allowedRoles, true)) {
            require_once __DIR__ . '/Response.php';
            Response::forbidden($message);
        }
    }
    
    /**
     * Check if user is logged in
     * 
     * @return bool
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Get current user role
     * 
     * @return string|null
     */
    public static function getCurrentRole() {
        return $_SESSION['role'] ?? null;
    }
    
    /**
     * Get current user ID
     * 
     * @return int|null
     */
    public static function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Check if current user has permission
     * 
     * @param string $permission
     * @return bool
     */
    public static function can($permission) {
        $role = self::getCurrentRole();
        return $role ? self::has($role, $permission) : false;
    }
    
    /**
     * Check if current user is super admin
     * 
     * @return bool
     */
    public static function isSuperAdmin() {
        // Treat Admin as Super Admin
        return self::getCurrentRole() === self::ROLE_ADMIN || self::getCurrentRole() === self::ROLE_SUPER_ADMIN;
    }
    
    /**
     * Check if current user is admin
     * 
     * @return bool
     */
    public static function isAdmin() {
        return self::getCurrentRole() === self::ROLE_ADMIN;
    }
    
    /**
     * Check if current user is faculty
     * 
     * @return bool
     */
    public static function isFaculty() {
        return self::getCurrentRole() === self::ROLE_FACULTY;
    }
    
    /**
     * Check if current user is student
     * 
     * @return bool
     */
    public static function isStudent() {
        return self::getCurrentRole() === self::ROLE_STUDENT;
    }
}
