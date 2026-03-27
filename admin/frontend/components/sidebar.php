<?php
// Get the current page from the including file or default to dashboard
$currentPage = isset($currentPage) ? $currentPage : 'dashboard';

// Build display name from session using Last, First Middle format with fallbacks
$adminName = 'Admin User';
if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    $fn = trim($_SESSION['user']['first_name'] ?? '');
    $mn = trim($_SESSION['user']['middle_name'] ?? '');
    $ln = trim($_SESSION['user']['last_name'] ?? '');
    if ($ln !== '' && $fn !== '') {
        $adminName = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
    } elseif ($ln !== '') {
        $adminName = $ln;
    } elseif ($fn !== '' || $mn !== '') {
        $adminName = trim($fn . ($mn !== '' ? ' ' . $mn : ''));
    } elseif (!empty($_SESSION['user']['full_name'])) {
        $adminName = $_SESSION['user']['full_name'];
    }
}
// Additional fallbacks to older session keys
if ($adminName === 'Admin User') {
    if (!empty($_SESSION['full_name'])) {
        $adminName = $_SESSION['full_name'];
    } elseif (!empty($_SESSION['username'])) {
        $adminName = $_SESSION['username'];
    }
}

// Avatar with sensible fallbacks
$adminAvatar = $_SESSION['user']['profile_picture'] ?? ($_SESSION['user']['avatar'] ?? '/NewFolder/resources/img/default-avatar.png');
$hasProfilePicture = !empty($adminAvatar) && $adminAvatar !== '/NewFolder/resources/img/default-avatar.png';

// Generate initials from last and first name
$adminInitials = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare('SELECT first_name, last_name FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $first = trim($row['first_name'] ?? '');
            $last = trim($row['last_name'] ?? '');
            $adminInitials = strtoupper((string)substr($last, 0, 1) . substr($first, 0, 1));
        }
    }
} catch (Throwable $e) {
    // leave initials empty if lookup fails
}

// Get user role for conditional menu display
$userRole = $_SESSION['role'] ?? 'admin';
$isSuperAdmin = ($userRole === 'super_admin');
$roleDisplay = $isSuperAdmin ? 'Super Administrator' : 'Administrator';
?>

<!-- Enhanced Profile Dropdown Styles - Admin Orange Theme -->
<link rel="stylesheet" href="/NewFolder/admin/frontend/css/profile-dropdown-admin.css">
<link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">

<div id="sidebar" class="sidebar">
    <button id="sidebarToggle" class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="true">
        <i class="fas fa-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="sidebar-header">
        <img src="/NewFolder/resources/img/logo.png" class="rounded-2" alt="Logo">
        <div class="brand-info">
            <div class="brand-name">Admin Portal</div>
        </div>
    </div>
    <style>
        a.menu-item { text-decoration: none; }
        .sidebar { background: var(--sidebar-bg); color: #e5e7eb; }
        .sidebar-header { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .brand-name { color: #ffffff; font-weight: 700; letter-spacing: .2px; }
    </style>
    <div class="menu-container">
        <!-- Common menu items for both admin and super_admin -->
        <a href="/NewFolder/admin/frontend/views/dashboard" class="menu-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
            <i class="fas fa-home menu-icon"></i>
            <span class="menu-text">Dashboard</span>
        </a>
        
        <!-- User Management (both roles) -->
        <a href="/NewFolder/admin/frontend/views/user_management" class="menu-item <?php echo ($currentPage == 'user_management' || $currentPage == 'users_management') ? 'active' : ''; ?>">
            <i class="fas fa-users menu-icon"></i>
            <span class="menu-text">User Management</span>
        </a>

        <!-- Courses & Enrollment -->
        <a href="/NewFolder/admin/frontend/views/course_management" class="menu-item <?php echo ($currentPage == 'course_management') ? 'active' : ''; ?>">
            <i class="fas fa-graduation-cap menu-icon"></i>
            <span class="menu-text">Courses & Enrollment</span>
        </a>
        
        <!-- Exam Management (view-only for admins; full for super admins) -->
        <a href="/NewFolder/admin/frontend/views/exam_management" class="menu-item <?php echo ($currentPage == 'exam_management') ? 'active' : ''; ?>">
            <i class="fas fa-file-alt menu-icon"></i>
            <span class="menu-text">Exam Management</span>
        </a>
        <!-- Admin: Reports (primary analytics hub) -->
        <a href="/NewFolder/admin/frontend/views/reports" class="menu-item <?php echo ($currentPage == 'reports') ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar menu-icon"></i>
            <span class="menu-text">Reports & Analytics</span>
        </a>
        
        
        
        <!-- Announcements removed from sidebar (handled via Reports/Notifications) -->
        
        <!-- System Settings (both roles) -->
        <a href="/NewFolder/admin/frontend/views/system_settings" id="sidebar-system-settings" class="menu-item <?php echo ($currentPage == 'settings' || $currentPage == 'system_settings') ? 'active' : ''; ?>">
            <i class="fas fa-cog menu-icon"></i>
            <span class="menu-text">System Settings</span>
        </a>
        
        <style>
            /* Remove hover animation for ALL sidebar items */
            .menu-item:hover,
            .menu-item:hover .menu-icon,
            .menu-item:hover .menu-text {
                transition: none !important;
                transform: none !important;
                animation: none !important;
            }

            /* Profile Dropdown Dark Mode Border */
            [data-bs-theme="dark"] .profile-dropdown {
                border: 1px solid green !important;
                scrollbar-color: green #374151 !important; /* Firefox */
            }

            /* Profile Dropdown Dark Mode Scrollbar (Webkit/Chrome/Edge) */
            [data-bs-theme="dark"] .profile-dropdown::-webkit-scrollbar {
                width: 6px;
            }
            [data-bs-theme="dark"] .profile-dropdown::-webkit-scrollbar-track {
                background: #374151;
            }
            [data-bs-theme="dark"] .profile-dropdown::-webkit-scrollbar-thumb {
                background-color: green !important;
                border-radius: 10px;
            }
            [data-bs-theme="dark"] .profile-dropdown::-webkit-scrollbar-thumb:hover {
                background-color: #198754 !important;
            }

            /* Profile Dropdown Stats Border Dark Mode */
            [data-bs-theme="dark"] .profile-stat {
                border: 1px solid green !important;
            }

            /* Profile Dropdown Stats Font Color Dark Mode */
            [data-bs-theme="dark"] .profile-stat-value,
            [data-bs-theme="dark"] .profile-stat-label {
                color: green !important;
            }

            /* Active Sidebar Item Styling (Profile Dropdown) */
            .profile-menu-item.active {
                margin: 0 !important; /* Extend full width */
                border-radius: 0 !important;
            }
            
            /* Remove the left stripe (::before) to avoid double border */
            .profile-menu-item.active::before {
                display: none !important;
            }

            /* Active Item Border Colors */
            [data-bs-theme="dark"] .profile-menu-item.active {
                border: 1px solid green !important;
            }
            
            html:not([data-bs-theme="dark"]) .profile-menu-item.active {
                border: 1px solid black !important;
            }

            /* Active Sidebar Item Border (Main Sidebar) */
            [data-bs-theme="dark"] .menu-item.active {
                border-color: green !important;
            }
            html:not([data-bs-theme="dark"]) .menu-item.active {
                border-color: black !important;
            }
        </style>
        
    </div>
    
    <div class="profile-section">
        <style>
            .profile-section { padding: 10px 12px 16px; border-top: 1px solid rgba(255,255,255,0.08); }
            .profile-button { display: flex; align-items: center; gap: 8px; padding: 8px; border-radius: 10px; cursor: pointer; transition: background-color .15s ease; }
            .profile-button:hover { background-color: rgba(255,255,255,0.08); }
            .profile-image { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 3px solid rgba(255,255,255,0.3) !important; box-shadow: 0 2px 4px rgba(0,0,0,0.1); filter: grayscale(100%); }
            .profile-image.profile-initials { background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; text-transform: uppercase; }
            .profile-info { display: grid; grid-template-columns: minmax(0, 1fr) 18px; column-gap: 8px; row-gap: 2px; align-items: center; min-width: 0; width: 100%; }
            .profile-name { grid-column: 1 / 2; font-weight: 700; font-size: 0.95rem; line-height: 1.25; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .profile-role { grid-column: 1 / 2; color: #d1d5db; font-size: 0.85rem; }
            .profile-arrow { grid-column: 2 / 3; color: #cbd5e1; justify-self: end; }
            .profile-arrow i { transition: transform 0.3s ease; }
            .profile-button.active .profile-arrow i { transform: rotate(180deg); }
        </style>
        <div id="profileButton" class="profile-button">
            <?php if ($hasProfilePicture): ?>
                <img src="<?php echo htmlspecialchars($adminAvatar, ENT_QUOTES, 'UTF-8'); ?>" class="profile-image" alt="Profile">
            <?php else: ?>
                <div class="profile-image profile-initials" data-initials="<?php echo htmlspecialchars($adminInitials ?: substr($adminName, 0, 2), ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($adminInitials ?: substr($adminName, 0, 2), ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <div class="profile-info">
                <div class="profile-name" title="<?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="profile-role d-flex align-items-center gap-1" style="flex-wrap: nowrap; overflow: hidden;">
                    <span class="badge rounded-pill" style="font-size: 0.7rem; background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); color: #ffffff; font-weight: 600; white-space: nowrap;" title="<?php echo $roleDisplay; ?>"><?php echo $roleDisplay; ?></span>
                </div>
                <span class="profile-arrow"><i class="fas fa-chevron-down"></i></span>
            </div>
        </div>
        <div id="profileDropdown" class="profile-dropdown">
            <div class="profile-dropdown-header">
                <div class="profile-header-content">
                    <?php if ($hasProfilePicture): ?>
                        <img src="<?php echo htmlspecialchars($adminAvatar, ENT_QUOTES, 'UTF-8'); ?>" class="profile-header-avatar" alt="<?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                        <div class="profile-header-avatar profile-initials" data-initials="<?php echo htmlspecialchars($adminInitials ?: substr($adminName, 0, 2), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($adminInitials ?: substr($adminName, 0, 2), ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                    <div class="profile-header-info">
                        <h6 class="profile-header-name" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px;" title="<?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?></h6>
                        <p class="profile-header-email" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px;" title="<?php echo htmlspecialchars($_SESSION['email'] ?? 'admin@example.com', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($_SESSION['email'] ?? 'admin@example.com', ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="profile-header-tags" style="display: flex; gap: 6px; flex-wrap: nowrap; overflow: hidden;">
                        <span class="profile-header-role" style="background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); color: #ffffff; font-weight: 600; white-space: nowrap; display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem;" title="<?php echo $roleDisplay; ?>"><i class="fas fa-user-shield me-1"></i><?php echo $roleDisplay; ?></span>
                    </div>
                    </div>
                </div>
            </div>

                <div class="profile-quick-stats">
                <div class="profile-stat" data-stat="users" onclick="(window.AdminProfileDropdown && AdminProfileDropdown.close()) || (window.ProfileDropdown && ProfileDropdown.close()); window.location.href='/NewFolder/admin/frontend/views/user_management';" title="Total system users">
                    <span class="profile-stat-value" id="sidebar-total-users">--</span>
                    <span class="profile-stat-label">Users</span>
                </div>
                <div class="profile-stat" data-stat="sections" onclick="(window.AdminProfileDropdown && AdminProfileDropdown.close()) || (window.ProfileDropdown && ProfileDropdown.close()); window.location.href='/NewFolder/admin/frontend/views/course_management';" title="Total sections">
                    <span class="profile-stat-value" id="sidebar-total-sections">--</span>
                    <span class="profile-stat-label">Sections</span>
                </div>
                <div class="profile-stat" data-stat="subjects" onclick="(window.AdminProfileDropdown && AdminProfileDropdown.close()) || (window.ProfileDropdown && ProfileDropdown.close()); window.location.href='/NewFolder/admin/frontend/views/course_management#subjects';" title="Total subjects">
                    <span class="profile-stat-value" id="sidebar-total-subjects">--</span>
                    <span class="profile-stat-label">Subjects</span>
                </div>

                </div>

            <div class="profile-menu">
                <div class="profile-menu-section">
                    <div class="profile-menu-label">Account</div>

                    <a href="/NewFolder/admin/frontend/views/profile" class="profile-menu-item <?php echo ($currentPage == 'profile') ? 'active' : ''; ?>">
                        <div class="profile-menu-icon primary">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Profile Settings</div>
                            <div class="profile-menu-desc">Manage your admin details</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>

                    <a href="/NewFolder/admin/frontend/views/preferences" class="profile-menu-item <?php echo ($currentPage == 'preferences') ? 'active' : ''; ?>">
                        <div class="profile-menu-icon info">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Portal Preferences</div>
                            <div class="profile-menu-desc">Themes & notifications</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>

                <div class="profile-menu-divider"></div>

                <div class="profile-menu-section">
                    <div class="profile-menu-label">Activity</div>

                    <a href="/NewFolder/admin/frontend/views/user_management" class="profile-menu-item <?php echo ($currentPage == 'user_management' || $currentPage == 'users_management') ? 'active' : ''; ?>">
                        <div class="profile-menu-icon purple">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">User Management</div>
                            <div class="profile-menu-desc">Manage system users</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>

                <div class="profile-menu-divider"></div>

                

                <div class="profile-menu-section">
                    <a href="/NewFolder/auth/logout" class="profile-menu-item">
                        <div class="profile-menu-icon danger">
                            <i class="fas fa-sign-out-alt"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Logout</div>
                            <div class="profile-menu-desc">Sign out of the admin portal</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>
            </div>


        </div>
    </div>
</div>

<div class="sidebar-overlay"></div>

<!-- Include sidebar scripts -->
<script src="/NewFolder/admin/frontend/js/sidebar-common.js?v=<?= time() ?>"></script>
<script src="/NewFolder/admin/frontend/js/sidebar-optimizer.js?v=<?= time() ?>"></script>
<script src="/NewFolder/admin/frontend/js/profile-dropdown-admin.js"></script>
<script>
  window.SessionTimeoutConfig = {
    timeoutMinutes: 30,
    warningSeconds: 60,
    pingUrl: '/NewFolder/admin/backend/api/session_ping.php',
    loginUrl: '/NewFolder/auth/login?expired=1'
  };
</script>
<script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
<script src="/NewFolder/student/frontend/js/session-timeout.js?v=<?= time() ?>"></script>
