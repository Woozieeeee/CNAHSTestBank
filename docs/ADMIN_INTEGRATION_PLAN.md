# Admin & Super Admin Integration Plan

**Date**: October 16, 2025  
**Status**: Planning Phase  
**Goal**: Merge `admin` and `super_admin` roles into a unified administrative interface with permission-based access control

---

## Executive Summary

Currently, the system maintains two separate administrative portals:
- **`/admin`** - Regular admin portal (9 pages, 24 backend files)
- **`/super_admin`** - Super admin portal (11 pages, 38 backend files)

This creates code duplication, maintenance overhead, and inconsistent user experience. This plan outlines a comprehensive integration strategy.

---

## Current State Analysis

### Admin Portal (`/admin`)
**Frontend Pages:**
- Dashboard
- User Management
- Exam Management
- Question Bank
- Reports & Analytics
- Violation History
- Announcements
- System Settings
- Help & Support

**Key Features:**
- User CRUD operations
- Pre-approved ID management
- Faculty course assignments
- Dashboard statistics
- Notification system
- Recent activities tracking

### Super Admin Portal (`/super_admin`)
**Frontend Pages:**
- Dashboard
- System Overview
- Admin Management (unique)
- User Management
- Live Exams
- Violation Reports
- Announcements
- System Settings (more comprehensive)
- Backup & Restore (unique)
- Profile Settings
- Help & Support

**Key Features:**
- All admin features PLUS:
- Admin user management
- System-wide overview dashboards
- Database backup/restore
- Advanced security settings
- Audit logs
- Role management
- Access control dashboards

---

## Integration Strategy

### Phase 1: Permission System Foundation

#### 1.1 Create Unified Permission Model
```sql
CREATE TABLE IF NOT EXISTS admin_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    permission_key VARCHAR(100) UNIQUE NOT NULL,
    permission_name VARCHAR(255) NOT NULL,
    permission_category ENUM('users', 'exams', 'system', 'security', 'reports', 'content') NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin', 'super_admin') NOT NULL,
    permission_key VARCHAR(100) NOT NULL,
    granted BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (permission_key) REFERENCES admin_permissions(permission_key) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role, permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 1.2 Define Permission Keys
```php
// Permissions hierarchy
$permissions = [
    // User Management
    'users.view' => 'View users',
    'users.create' => 'Create users',
    'users.edit' => 'Edit users',
    'users.delete' => 'Delete users',
    'users.manage_admins' => 'Manage admin users (super_admin only)',
    
    // Exam Management
    'exams.view' => 'View exams',
    'exams.create' => 'Create exams',
    'exams.edit' => 'Edit exams',
    'exams.delete' => 'Delete exams',
    'exams.monitor_live' => 'Monitor live exams',
    
    // System Management
    'system.view_settings' => 'View system settings',
    'system.edit_settings' => 'Edit system settings',
    'system.backup' => 'Backup database (super_admin only)',
    'system.restore' => 'Restore database (super_admin only)',
    'system.view_overview' => 'View system overview',
    'system.manage_roles' => 'Manage roles and permissions (super_admin only)',
    
    // Security
    'security.view_audit_logs' => 'View audit logs',
    'security.manage_access_control' => 'Manage access control',
    'security.view_violations' => 'View violation reports',
    
    // Reports
    'reports.view' => 'View reports',
    'reports.export' => 'Export reports',
    'reports.advanced_analytics' => 'Access advanced analytics',
    
    // Content
    'content.manage_announcements' => 'Manage announcements',
    'content.manage_question_bank' => 'Manage question bank',
];
```

### Phase 2: Unified Directory Structure

#### 2.1 Proposed New Structure
```
/admin_portal/
├── backend/
│   ├── api/
│   │   ├── users/
│   │   │   ├── list.php
│   │   │   ├── create.php
│   │   │   ├── update.php
│   │   │   ├── delete.php
│   │   │   └── manage_admins.php (permission-gated)
│   │   ├── exams/
│   │   ├── system/
│   │   │   ├── settings.php
│   │   │   ├── backup.php (permission-gated)
│   │   │   └── restore.php (permission-gated)
│   │   ├── security/
│   │   └── reports/
│   ├── middleware/
│   │   ├── permission_check.php
│   │   └── role_middleware.php
│   └── config/
├── frontend/
│   ├── components/
│   │   ├── sidebar.php (dynamic based on permissions)
│   │   ├── navbar.php
│   │   └── permission_gate.php
│   ├── views/
│   │   ├── dashboard.php
│   │   ├── users/
│   │   │   ├── index.php
│   │   │   └── admins.php (permission-gated)
│   │   ├── exams/
│   │   ├── system/
│   │   │   ├── settings.php
│   │   │   ├── overview.php (permission-gated)
│   │   │   └── backup.php (permission-gated)
│   │   ├── security/
│   │   └── reports/
│   ├── css/
│   └── js/
└── docs/
```

### Phase 3: Permission Middleware

#### 3.1 Create Permission Check Helper
```php
<?php
// admin_portal/backend/middleware/permission_check.php

function hasPermission(string $permissionKey): bool {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        return false;
    }
    
    $role = $_SESSION['role'];
    
    // Super admin has all permissions by default
    if ($role === 'super_admin') {
        return true;
    }
    
    // Check database for admin permissions
    if ($role === 'admin') {
        require_once __DIR__ . '/../../config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        
        $stmt = $pdo->prepare("
            SELECT granted 
            FROM role_permissions 
            WHERE role = 'admin' AND permission_key = ? 
            LIMIT 1
        ");
        $stmt->execute([$permissionKey]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result && $result['granted'];
    }
    
    return false;
}

function requirePermission(string $permissionKey, string $redirectUrl = '/NewFolder/admin_portal/frontend/views/dashboard.php'): void {
    if (!hasPermission($permissionKey)) {
        $_SESSION['error_message'] = 'You do not have permission to access this resource.';
        header('Location: ' . $redirectUrl);
        exit();
    }
}

function canAny(array $permissionKeys): bool {
    foreach ($permissionKeys as $key) {
        if (hasPermission($key)) {
            return true;
        }
    }
    return false;
}
```

### Phase 4: Dynamic Sidebar

#### 4.1 Permission-Based Menu Items
```php
<?php
// admin_portal/frontend/components/sidebar.php

$menuItems = [
    [
        'label' => 'Dashboard',
        'icon' => '🏠',
        'url' => '/NewFolder/admin_portal/frontend/views/dashboard.php',
        'page' => 'dashboard',
        'permission' => null // Always visible
    ],
    [
        'label' => 'User Management',
        'icon' => '👥',
        'url' => '/NewFolder/admin_portal/frontend/views/users/index.php',
        'page' => 'users',
        'permission' => 'users.view',
        'children' => [
            [
                'label' => 'All Users',
                'url' => '/NewFolder/admin_portal/frontend/views/users/index.php',
                'permission' => 'users.view'
            ],
            [
                'label' => 'Admin Management',
                'url' => '/NewFolder/admin_portal/frontend/views/users/admins.php',
                'permission' => 'users.manage_admins',
                'badge' => 'Super Admin'
            ]
        ]
    ],
    [
        'label' => 'System Overview',
        'icon' => '📊',
        'url' => '/NewFolder/admin_portal/frontend/views/system/overview.php',
        'page' => 'overview',
        'permission' => 'system.view_overview',
        'badge' => 'Super Admin'
    ],
    [
        'label' => 'Backup & Restore',
        'icon' => '💾',
        'url' => '/NewFolder/admin_portal/frontend/views/system/backup.php',
        'page' => 'backup',
        'permission' => 'system.backup',
        'badge' => 'Super Admin'
    ],
    // ... more items
];

// Filter menu based on permissions
$visibleMenu = array_filter($menuItems, function($item) {
    return $item['permission'] === null || hasPermission($item['permission']);
});
?>

<div class="menu-container">
    <?php foreach ($visibleMenu as $item): ?>
        <a href="<?= htmlspecialchars($item['url']) ?>" 
           class="menu-item <?= ($currentPage == $item['page']) ? 'active' : '' ?>">
            <span class="menu-icon"><?= $item['icon'] ?></span>
            <span class="menu-text"><?= htmlspecialchars($item['label']) ?></span>
            <?php if (isset($item['badge'])): ?>
                <span class="badge bg-warning rounded-pill ms-auto"><?= htmlspecialchars($item['badge']) ?></span>
            <?php endif; ?>
        </a>
        
        <?php if (isset($item['children'])): ?>
            <?php foreach ($item['children'] as $child): ?>
                <?php if ($child['permission'] === null || hasPermission($child['permission'])): ?>
                    <a href="<?= htmlspecialchars($child['url']) ?>" 
                       class="menu-item submenu-item">
                        <span class="menu-text"><?= htmlspecialchars($child['label']) ?></span>
                        <?php if (isset($child['badge'])): ?>
                            <span class="badge bg-info rounded-pill ms-auto"><?= htmlspecialchars($child['badge']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
```

### Phase 5: Migration Strategy

#### 5.1 Step-by-Step Migration

**Step 1: Create New Structure (Week 1)**
- Create `/admin_portal` directory
- Set up permission tables
- Seed default permissions
- Create middleware files

**Step 2: Migrate Backend APIs (Week 2-3)**
- Move and merge API endpoints
- Add permission checks to each endpoint
- Update database queries
- Test each API thoroughly

**Step 3: Migrate Frontend Views (Week 3-4)**
- Create unified components (sidebar, navbar)
- Migrate dashboard views
- Merge duplicate pages
- Add permission gates to views

**Step 4: Update Authentication (Week 4)**
- Update login flow to use unified portal
- Modify session handling
- Update redirects in `auth/login.php`

**Step 5: Testing & Validation (Week 5)**
- Test all admin permissions
- Test all super_admin permissions
- Verify access control
- Security audit

**Step 6: Deprecation (Week 6)**
- Add deprecation notices to old portals
- Set up redirects from old URLs
- Update documentation
- Train users

**Step 7: Cleanup (Week 7)**
- Archive old `/admin` and `/super_admin` directories
- Remove deprecated code
- Final testing

---

## Detailed Feature Mapping

### Pages to Merge

| Feature | Admin | Super Admin | Unified Approach |
|---------|-------|-------------|------------------|
| Dashboard | ✓ | ✓ | Single dashboard with role-based widgets |
| User Management | ✓ | ✓ | Same page, admin management section gated |
| Exam Management | ✓ | - | Keep as-is with permission check |
| Question Bank | ✓ | - | Keep as-is with permission check |
| Reports | ✓ | - | Keep as-is, add advanced analytics for super_admin |
| Violation History | ✓ | ✓ | Merge into single view |
| Announcements | ✓ | ✓ | Merge into single view |
| System Settings | ✓ | ✓ | Merge, gate advanced settings |
| Help | ✓ | ✓ | Merge into single view |
| System Overview | - | ✓ | Super admin only |
| Admin Management | - | ✓ | Super admin only |
| Live Exams | - | ✓ | Add to unified portal with permission |
| Backup & Restore | - | ✓ | Super admin only |
| Profile Settings | - | ✓ | Add to unified portal for all |

---

## Backend API Consolidation

### User Management APIs
```
Current:
- /admin/backend/api/get_users.php
- /admin/backend/api/create_user.php
- /admin/backend/api/update_user.php
- /admin/backend/api/delete_user.php
- /super_admin/backend/api/fetch_users.php
- /super_admin/backend/api/add_user.php
- /super_admin/backend/admin_management_backend.php

Unified:
- /admin_portal/backend/api/users/list.php (merged get_users + fetch_users)
- /admin_portal/backend/api/users/create.php (merged create_user + add_user)
- /admin_portal/backend/api/users/update.php
- /admin_portal/backend/api/users/delete.php
- /admin_portal/backend/api/users/admins.php (permission: users.manage_admins)
```

### System Settings APIs
```
Current:
- /admin/backend/system_settings_backend.php
- /super_admin/backend/system_settings_backend.php

Unified:
- /admin_portal/backend/api/system/settings.php
  - GET: Fetch settings (filter by permission)
  - POST: Update settings (validate permission per setting)
```

---

## Permission Matrix

| Permission Key | Admin | Super Admin | Description |
|----------------|-------|-------------|-------------|
| `users.view` | ✓ | ✓ | View regular users |
| `users.create` | ✓ | ✓ | Create regular users |
| `users.edit` | ✓ | ✓ | Edit regular users |
| `users.delete` | ✓ | ✓ | Delete regular users |
| `users.manage_admins` | ✗ | ✓ | Manage admin users |
| `exams.view` | ✓ | ✓ | View exams |
| `exams.create` | ✓ | ✓ | Create exams |
| `exams.edit` | ✓ | ✓ | Edit exams |
| `exams.delete` | ✓ | ✓ | Delete exams |
| `exams.monitor_live` | ✗ | ✓ | Monitor live exams |
| `system.view_settings` | ✓ | ✓ | View system settings |
| `system.edit_settings` | Limited | ✓ | Edit system settings |
| `system.backup` | ✗ | ✓ | Backup database |
| `system.restore` | ✗ | ✓ | Restore database |
| `system.view_overview` | ✗ | ✓ | View system overview |
| `system.manage_roles` | ✗ | ✓ | Manage roles/permissions |
| `security.view_audit_logs` | ✗ | ✓ | View audit logs |
| `security.manage_access_control` | ✗ | ✓ | Manage access control |
| `security.view_violations` | ✓ | ✓ | View violations |
| `reports.view` | ✓ | ✓ | View reports |
| `reports.export` | ✓ | ✓ | Export reports |
| `reports.advanced_analytics` | ✗ | ✓ | Advanced analytics |
| `content.manage_announcements` | ✓ | ✓ | Manage announcements |
| `content.manage_question_bank` | ✓ | ✓ | Manage question bank |

---

## UI/UX Considerations

### Visual Indicators
- **Badge System**: Show "Super Admin Only" badges on restricted menu items
- **Disabled States**: Show but disable features that require higher permissions
- **Tooltips**: Explain why certain features are unavailable
- **Role Display**: Clearly show current role in navbar/profile

### Responsive Design
- Maintain current responsive behavior
- Ensure permission-gated items collapse properly on mobile
- Keep sidebar toggle functionality

### Theme Consistency
- Use unified color scheme
- Maintain current branding system
- Ensure all components match design system

---

## Security Considerations

### Access Control
1. **Server-Side Validation**: Always check permissions on backend
2. **Session Validation**: Verify role hasn't changed mid-session
3. **API Security**: All APIs must check permissions before execution
4. **SQL Injection**: Use prepared statements everywhere
5. **CSRF Protection**: Implement tokens for state-changing operations

### Audit Logging
```php
function logAdminAction(string $action, string $resource, array $details = []): void {
    require_once __DIR__ . '/../../config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, role, action, resource, details, ip_address, user_agent, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $_SESSION['role'] ?? 'unknown',
        $action,
        $resource,
        json_encode($details),
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}
```

---

## Testing Plan

### Unit Tests
- Permission check functions
- Role validation
- API endpoint access control

### Integration Tests
- Login flow for both roles
- Permission-based page access
- API permission enforcement
- Menu rendering based on role

### User Acceptance Testing
- Admin user workflow
- Super admin user workflow
- Permission boundary testing
- UI/UX validation

---

## Rollback Plan

### Backup Strategy
1. **Database Backup**: Full backup before migration
2. **Code Archive**: Archive current `/admin` and `/super_admin`
3. **Configuration Backup**: Save all settings

### Rollback Steps
1. Restore database from backup
2. Revert code to archived version
3. Update redirects to old portals
4. Notify users of rollback

---

## Timeline & Resources

### Estimated Timeline: 7 Weeks

| Phase | Duration | Resources Needed |
|-------|----------|------------------|
| Planning & Design | 1 week | 1 developer, 1 designer |
| Backend Migration | 2 weeks | 2 developers |
| Frontend Migration | 2 weeks | 1 developer, 1 designer |
| Testing | 1 week | 2 developers, 1 QA |
| Deployment & Cleanup | 1 week | 1 developer |

### Milestones
- **Week 1**: Permission system complete
- **Week 3**: All APIs migrated
- **Week 5**: All views migrated
- **Week 6**: Testing complete
- **Week 7**: Production deployment

---

## Success Criteria

1. ✓ Single unified admin portal accessible at `/admin_portal`
2. ✓ Permission-based access control working correctly
3. ✓ All existing features preserved
4. ✓ No security regressions
5. ✓ Performance maintained or improved
6. ✓ User experience improved
7. ✓ Code duplication eliminated
8. ✓ Maintenance overhead reduced by 40%+

---

## Recommendations

### Immediate Actions
1. **Review & Approve Plan**: Stakeholder sign-off
2. **Create Permission Schema**: Set up database tables
3. **Prototype Sidebar**: Build permission-based menu
4. **Test Permission Middleware**: Validate security model

### Best Practices
1. **Incremental Migration**: Don't try to migrate everything at once
2. **Maintain Backward Compatibility**: Keep old portals running during transition
3. **Comprehensive Testing**: Test every permission combination
4. **Documentation**: Update all docs as you go
5. **User Training**: Prepare training materials for new interface

### Future Enhancements
1. **Granular Permissions**: Allow custom permission sets per admin
2. **Permission Groups**: Create permission templates
3. **Activity Dashboard**: Real-time admin activity monitoring
4. **Role Hierarchy**: Support for custom admin roles beyond admin/super_admin
5. **API Rate Limiting**: Prevent abuse of admin APIs

---

## Conclusion

Integrating the admin and super_admin portals will:
- **Reduce code duplication** by ~50%
- **Improve maintainability** through unified codebase
- **Enhance security** with permission-based access control
- **Better user experience** with consistent interface
- **Simplify onboarding** for new administrators
- **Enable future scalability** with flexible permission system

The proposed permission-based approach provides the flexibility to add new admin roles in the future while maintaining clear separation of concerns between regular admins and super admins.

---

**Next Steps**: Review this plan, provide feedback, and approve to proceed with Phase 1 implementation.
