# Unified Admin Portal - Quick Start Guide

## Overview
The admin and super_admin portals have been merged into a single unified admin system with role-based access control.

## Access

### Login URL
```
http://localhost/NewFolder/login.php
```

### Admin Dashboard
```
http://localhost/NewFolder/admin/frontend/views/dashboard.php
```

## User Roles

### Super Admin
**Full system access including:**
- ✅ System Overview & Analytics
- ✅ Admin Management (create/edit/delete admins)
- ✅ User Management (faculty & students)
- ✅ Live Exam Monitoring
- ✅ Violation Reports
- ✅ System Settings
- ✅ Backup & Restore
- ✅ Announcements
- ✅ Security Settings
- ✅ Audit Logs

### Admin
**Standard admin access including:**
- ✅ Dashboard
- ✅ User Management (faculty & students)
- ✅ Exam Management
- ✅ Question Bank
- ✅ Reports & Analytics
- ✅ Violation History (view only)
- ✅ Announcements
- ✅ System Settings (limited)

## Key Features

### Dynamic Sidebar
The sidebar automatically shows menu items based on your role:
- Super admins see all advanced features
- Regular admins see standard management tools
- Both roles share common features like user management and announcements

### Single Login
- One login page for all admin users
- Automatic redirect to unified dashboard
- Role-based content display

### Unified Session
- Single session management
- Consistent timeout settings
- Secure cookie handling

## File Structure

```
/admin/
├── backend/
│   ├── api/                    # All API endpoints
│   ├── handle_login.php        # Unified login handler
│   ├── system_settings_backend.php
│   ├── admin_management_backend.php  # Super admin only
│   └── [other backend files]
└── frontend/
    ├── components/
    │   ├── navbar.php          # Unified navbar
    │   └── sidebar.php         # Role-based sidebar
    ├── css/                    # Merged styles
    ├── js/                     # Merged scripts
    └── views/
        ├── dashboard.php       # Main dashboard (both roles)
        ├── admin_management.php    # Super admin only
        ├── system_overview.php     # Super admin only
        ├── live_exams.php          # Super admin only
        ├── backup_restore.php      # Super admin only
        ├── user_management.php     # Both roles
        ├── exam_management.php     # Admin only
        ├── question_bank.php       # Admin only
        └── [other views]
```

## For Developers

### Checking User Role
```php
// Get current role
$userRole = $_SESSION['role']; // 'admin' or 'super_admin'

// Check if super admin
$isSuperAdmin = ($userRole === 'super_admin');

// In views
<?php if ($isSuperAdmin): ?>
    <!-- Super admin content -->
<?php else: ?>
    <!-- Regular admin content -->
<?php endif; ?>
```

### Requiring Authentication
```php
// Both roles allowed
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

// Super admin only
AuthMiddleware::requireRole('super_admin');
```

### Using Permissions
```php
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/shared/lib/Permissions.php';

// Check permission
if (Permissions::has($userRole, 'manage_admins')) {
    // Allow action
}

// Require permission
Permissions::require($userRole, 'manage_system_settings');
```

## Common Tasks

### Creating a New Admin User
1. Log in as super admin
2. Navigate to **Admin Management**
3. Click **Add Admin**
4. Fill in user details
5. Assign permissions
6. Save

### Managing System Settings
1. Navigate to **System Settings**
2. Update desired settings
3. Click **Save Changes**
4. Settings apply immediately

### Viewing Live Exams (Super Admin)
1. Navigate to **Live Exams**
2. See all active exams in real-time
3. Monitor student activity
4. View violation alerts

### Creating Exams (Admin)
1. Navigate to **Exam Management**
2. Click **Create New Exam**
3. Configure exam settings
4. Add questions from question bank
5. Publish exam

## Troubleshooting

### Cannot Access Page
- **Error**: "Access denied" or "Forbidden"
- **Solution**: Check your role. Some pages are restricted to super admins only.

### Session Expired
- **Error**: "Session expired. Please log in again."
- **Solution**: Log in again. Sessions expire after 30 minutes of inactivity by default.

### Menu Items Missing
- **Issue**: Expected menu items not showing
- **Solution**: This is normal. Menu items are role-based. Super admins see more options than regular admins.

### Old Bookmarks Not Working
- **Issue**: Bookmarked `/super_admin/` URLs return 404
- **Solution**: Update bookmarks to use `/admin/` instead. All functionality is now under `/admin/`.

## Security Notes

1. **Session Security**: Sessions use secure cookies with HttpOnly and SameSite flags
2. **Role Validation**: Every page validates user role before displaying content
3. **Permission Checks**: Backend APIs verify permissions before executing actions
4. **Audit Logging**: Super admin actions are logged for security auditing

## Migration from Old System

### What Changed
- ❌ `/super_admin/` folder deleted
- ✅ All functionality moved to `/admin/`
- ✅ Single login for all admin users
- ✅ Role-based menu and content

### What Stayed the Same
- ✅ Database schema unchanged
- ✅ User accounts unchanged
- ✅ Permissions system unchanged
- ✅ All features preserved

### Action Required
1. Update any bookmarks from `/super_admin/` to `/admin/`
2. No other changes needed - existing sessions continue to work

## Support

For issues or questions:
- Check `/docs/ADMIN_INTEGRATION_COMPLETE.md` for detailed documentation
- Review `/shared/lib/Permissions.php` for permission definitions
- See `/auth/auth_middleware.php` for authentication logic

---

**Last Updated**: November 7, 2025
**Version**: 1.0
