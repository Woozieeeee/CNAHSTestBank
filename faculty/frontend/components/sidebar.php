<?php
// Get the current page from the including file or default to dashboard
$currentPage = isset($currentPage) ? $currentPage : 'dashboard';
// Build display name from session using Last, First Middle format with fallbacks
$facultyName = 'Faculty User';
if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    $fn = trim($_SESSION['user']['first_name'] ?? '');
    $mn = trim($_SESSION['user']['middle_name'] ?? '');
    $ln = trim($_SESSION['user']['last_name'] ?? '');
    if ($ln !== '' && $fn !== '') {
        $facultyName = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
    } elseif ($ln !== '') {
        $facultyName = $ln;
    } elseif ($fn !== '' || $mn !== '') {
        $facultyName = trim($fn . ($mn !== '' ? ' ' . $mn : ''));
    } elseif (!empty($_SESSION['user']['full_name'])) {
        $facultyName = $_SESSION['user']['full_name'];
    }
}
// Additional fallbacks to older session keys
if ($facultyName === 'Faculty User') {
    if (!empty($_SESSION['faculty_name'])) {
        $facultyName = $_SESSION['faculty_name'];
    } elseif (!empty($_SESSION['full_name'])) {
        $facultyName = $_SESSION['full_name'];
    }
}

// Avatar with sensible fallbacks
$facultyAvatar = $_SESSION['faculty_avatar'] ?? ($_SESSION['user']['profile_picture'] ?? '/NewFolder/resources/img/default-avatar.png');
$hasProfilePicture = !empty($facultyAvatar) && $facultyAvatar !== '/NewFolder/resources/img/default-avatar.png';

// Generate initials from last and first name (Last Name, First Name format)
$facultyInitials = '';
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
            $facultyInitials = strtoupper((string)substr($last, 0, 1) . substr($first, 0, 1));
        }
    }
} catch (Throwable $e) {
    // leave initials empty if lookup fails
}

// Determine primary subject assignment (based on actual teaching assignment)
$facultySubjectCodeRaw = '';
$facultySubjectNameRaw = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        // Look at section_faculty instead of faculty_courses to show what they are actually teaching
        $stmt = $pdo->prepare("
            SELECT c.course_name, c.course_code 
            FROM section_faculty sf
            JOIN courses c ON c.id = sf.course_id
            WHERE sf.faculty_id = ? 
            ORDER BY sf.id DESC 
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['user_id']]);
        if ($courseRow = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $facultySubjectNameRaw = trim($courseRow['course_name'] ?? '');
            $facultySubjectCodeRaw = trim($courseRow['course_code'] ?? '');
            
            // Fallback if code is missing
            if ($facultySubjectCodeRaw === '') {
                $facultySubjectCodeRaw = $facultySubjectNameRaw;
            }
        }
    }
} catch (Throwable $e) {
    // Silent fallback to default label
}
$facultySubjectCode = htmlspecialchars($facultySubjectCodeRaw, ENT_QUOTES, 'UTF-8');
$facultySubjectName = htmlspecialchars($facultySubjectNameRaw, ENT_QUOTES, 'UTF-8');

// Determine assigned section for faculty
$facultySectionCodeRaw = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare(
            "SELECT s.code FROM sections s
             INNER JOIN section_faculty sf ON sf.section_id = s.id
             WHERE sf.faculty_id = ?
             ORDER BY sf.assigned_at DESC, sf.id DESC
             LIMIT 1"
        );
        $stmt->execute([$_SESSION['user_id']]);
        if ($sectionRow = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $facultySectionCodeRaw = trim($sectionRow['code'] ?? '');
        }
    }
} catch (Throwable $e) {
    // ignore failures
}
$facultySectionCode = $facultySectionCodeRaw !== '' ? htmlspecialchars($facultySectionCodeRaw, ENT_QUOTES, 'UTF-8') : '';
?>

<!-- Enhanced Profile Dropdown Styles - Faculty Purple Theme -->
<link rel="stylesheet" href="/NewFolder/faculty/frontend/css/profile-dropdown.css?v=<?php echo time(); ?>">

<div id="sidebar" class="sidebar">
    <button id="sidebarToggle" class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="true">
        <i class="fas fa-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="sidebar-header">
        <img src="/NewFolder/resources/img/logo.png" class="rounded-2" alt="Logo">
        <div class="brand-info">
            <div class="brand-name">Faculty Portal</div>
        </div>
    </div>
    <style>
        a.menu-item { text-decoration: none; }
        .sidebar { background: var(--sidebar-bg); color: #e5e7eb; }
        .sidebar-header { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .brand-name { color: #ffffff; font-weight: 700; letter-spacing: .2px; }

        #sidebar .sidebar-toggle {
            position: absolute !important;
            top: 70px !important;
            right: -15px !important;
            width: 30px !important;
            height: 30px !important;
            background: var(--sidebar-bg) !important;
            border: 1px solid var(--sidebar-hover) !important;
            border-radius: 50% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            z-index: 100 !important;
            color: #fff !important;
            font-weight: 700 !important;
            transition: all 0.3s ease !important;
            transform: none !important;
        }
        #sidebar .sidebar-toggle:hover { background-color: var(--sidebar-hover) !important; }
        #sidebar .sidebar-toggle i { transition: transform 0.3s ease !important; }
        #sidebar.collapsed .sidebar-toggle i { transform: rotate(180deg) !important; }

        @media (max-width: 991.98px) {
            body:not(.sidebar-collapsed) #sidebar .sidebar-toggle {
                position: absolute !important;
                right: -15px !important;
                left: auto !important;
                top: calc(var(--header-height) + 10px) !important;
                z-index: 100 !important;
            }
            body .sidebar { transform: none !important; left: 0 !important; }
            body.sidebar-collapsed .sidebar { left: calc(-1 * var(--sidebar-width)) !important; }
            body.sidebar-collapsed #sidebar .sidebar-toggle {
                position: fixed !important;
                left: 0 !important;
                right: auto !important;
                top: calc(var(--header-height) + 10px) !important;
                z-index: 2000 !important;
                display: flex !important;
                visibility: visible !important;
                opacity: 1 !important;
                pointer-events: auto !important;
                box-shadow: 0 2px 8px rgba(0,0,0,0.25) !important;
            }
        }

        #sidebar .menu-container { padding: 8px 0 !important; }
        #sidebar .menu-item {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 10px 12px;
            border-radius: 0 8px 8px 0 !important;
            color: #e5e7eb;
            transition: background-color .15s ease, color .15s ease, box-shadow .15s ease;
            border: 0 !important;
            box-shadow: none !important;
        }
        #sidebar .menu-item:hover { background-color: rgba(255,255,255,0.08) !important; color: #ffffff !important; }
        #sidebar .menu-item.active {
            background-color: rgba(255,255,255,0.10) !important;
            color: #ffffff !important;
            border-radius: 0 8px 8px 0 !important;
            border-left: 0 !important;
            padding-left: 12px !important;
            border: 0 !important;
            box-shadow:
                0 -2px 0 0 var(--primary-color),
                0  2px 0 0 var(--primary-color) !important;
        }
        .menu-icon { width: 20px; text-align: center; opacity: .95; margin-right: 0 !important; }
        .menu-text { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; }

        .profile-section { padding: 10px 12px 16px; border-top: 1px solid rgba(255,255,255,0.08); }
        .profile-button { display: flex; align-items: center; gap: 8px; padding: 8px; border-radius: 10px; cursor: pointer; transition: background-color .15s ease; }
        .profile-button:hover { background-color: rgba(255,255,255,0.08); }
        .profile-image { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 3px solid rgba(255,255,255,0.3) !important; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .profile-image.profile-initials { background: linear-gradient(135deg, #198754 0%, #20c997 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; text-transform: uppercase; }
        .profile-info { display: grid; grid-template-columns: minmax(0, 1fr) 18px; column-gap: 8px; row-gap: 2px; align-items: center; min-width: 0; width: 100%; }
        .profile-name { grid-column: 1 / 2; font-weight: 700; font-size: 0.95rem; line-height: 1.25; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-role { grid-column: 1 / 2; color: #d1d5db; font-size: 0.85rem; }
        .profile-arrow { grid-column: 2 / 3; color: #cbd5e1; justify-self: end; }
        .profile-arrow i { transition: transform 0.3s ease; }
        .profile-button.active .profile-arrow i { transform: rotate(180deg); }

        html[data-bs-theme='dark'] .sidebar { background: var(--navbar-bg); color: #e5e7eb; }
        html[data-bs-theme='dark'] .sidebar-header { border-bottom-color: rgba(255,255,255,0.06); }
        html[data-bs-theme='dark'] .brand-name { color: #ffffff; }
        html[data-bs-theme='dark'] #sidebar .sidebar-toggle { background: var(--navbar-bg) !important; border-color: #1f2937 !important; color: #e5e7eb !important; }
        html[data-bs-theme='dark'] #sidebar .sidebar-toggle:hover { background: var(--sidebar-item-hover) !important; }
        html[data-bs-theme='dark'] #sidebar .menu-item { color: #e5e7eb; }
        html[data-bs-theme='dark'] #sidebar .menu-item:hover { background-color: rgba(255,255,255,0.08) !important; color: #ffffff !important; }
        html[data-bs-theme='dark'] #sidebar .menu-item.active { background-color: rgba(255,255,255,0.16) !important; color: #ffffff !important; }
        html[data-bs-theme='dark'] .profile-section { border-top-color: rgba(255,255,255,0.06); }
        html[data-bs-theme='dark'] .profile-button:hover { background-color: rgba(255,255,255,0.08); }
        /* html[data-bs-theme='dark'] .profile-image { border-color: rgba(255,255,255,0.25); } */
        html[data-bs-theme='dark'] .profile-name { color: #ffffff; }
        html[data-bs-theme='dark'] .profile-role { color: #cbd5e1; }
        html[data-bs-theme='dark'] .profile-arrow { color: #cbd5e1; }
    </style>
    <div class="menu-container">
        <?php 
        $sidebarSectionParams = '';
        if (isset($_GET['section_id'])) {
            $sidebarSectionParams = '?section_id=' . htmlspecialchars($_GET['section_id']);
        }
        
        // Logic for the top link (Back to Sections vs My Sections)
        if (!empty($sidebarSectionParams)) {
            // If in a section, top link goes back to list
            ?>
            <a href="/NewFolder/faculty/frontend/views/dashboard" class="menu-item">
                <span class="menu-icon"><i class="fas fa-arrow-left"></i></span>
                <span class="menu-text">Back to Sections</span>
            </a>
            <div class="my-2 border-bottom border-secondary opacity-25"></div>
            <?php
        } else {
            // If on dashboard, top link is active
            ?>
            <a href="/NewFolder/faculty/frontend/views/dashboard" class="menu-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
                <span class="menu-icon"><i class="fas fa-th-large"></i></span>
                <span class="menu-text">My Sections</span>
            </a>
            <?php
        }
        
        // Only show these items if a section is selected (via params or context)
        // We use $sidebarSectionParams to detect if we are in a section context
        if (!empty($sidebarSectionParams)):
        ?>
        <a href="/NewFolder/faculty/frontend/views/section_dashboard<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'section_dashboard') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-home"></i></span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="/NewFolder/faculty/frontend/views/students_management<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'student_management') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-users"></i></span>
            <span class="menu-text">Student Management</span>
        </a>

        <a href="/NewFolder/faculty/frontend/views/resources<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'resources') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-folder"></i></span>
            <span class="menu-text">Resources</span>
        </a>

        <a href="/NewFolder/faculty/frontend/views/exams<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'exam_management') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-edit"></i></span>
            <span class="menu-text">Exam Management</span>
        </a>
        
        <a href="/NewFolder/faculty/frontend/views/question_bank<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'questions') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-book"></i></span>
            <span class="menu-text">Question Bank</span>
        </a>
        <?php endif; ?>
        
        
    </div>
    
    <div class="profile-section">
        <div id="profileButton" class="profile-button">
            <?php if ($hasProfilePicture): ?>
                <img src="<?php echo $facultyAvatar; ?>" class="profile-image" alt="Profile">
            <?php else: ?>
                <div class="profile-image profile-initials" data-initials="<?php echo htmlspecialchars($facultyInitials !== '' ? $facultyInitials : 'FC', ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($facultyInitials !== '' ? $facultyInitials : 'FC', ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <div class="profile-info">
                <div class="profile-name" title="<?php echo htmlspecialchars($facultyName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($facultyName, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="profile-role d-flex align-items-center gap-1" style="flex-wrap: nowrap; overflow: hidden;">

                    <?php if ($facultySectionCode !== ''): ?>
                        <span class="badge rounded-pill" style="font-size: 0.7rem; background: #d1e7dd; color: #0f5132; font-weight: 600; white-space: nowrap;" title="Advisory Section: <?php echo $facultySectionCode; ?>">
                            <i class="fas fa-layer-group me-1"></i><?php echo $facultySectionCode; ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($facultySubjectCode !== ''): ?>
                        <span class="badge rounded-pill" style="font-size: 0.7rem; background: linear-gradient(135deg, #20c997 0%, #198754 100%); color: #ffffff; font-weight: 600; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo $facultySubjectName; ?>">
                            <i class="fas fa-book me-1"></i><?php echo $facultySubjectCode; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <span class="profile-arrow"><i class="fas fa-chevron-down"></i></span>
            </div>
        </div>
        <div id="profileDropdown" class="profile-dropdown">
            <div class="profile-dropdown-header">
                <div class="profile-header-content">
                    <?php if ($hasProfilePicture): ?>
                        <img src="<?php echo $facultyAvatar; ?>" class="profile-header-avatar" alt="<?php echo htmlspecialchars($facultyName, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                        <div class="profile-header-avatar profile-initials" data-initials="<?php echo htmlspecialchars($facultyInitials !== '' ? $facultyInitials : 'FC', ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($facultyInitials !== '' ? $facultyInitials : 'FC', ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                    <div class="profile-header-info">
                        <h6 class="profile-header-name" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px;" title="<?php echo htmlspecialchars($facultyName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($facultyName, ENT_QUOTES, 'UTF-8'); ?></h6>
                        <p class="profile-header-email" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px;" title="<?php echo htmlspecialchars($_SESSION['email'] ?? 'faculty@example.com', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($_SESSION['email'] ?? 'faculty@example.com', ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="profile-header-tags" style="display: flex; gap: 6px; flex-wrap: nowrap; overflow: hidden;">

                            <?php if ($facultySectionCode !== ''): ?>
                                <span class="profile-header-role" style="background: #d1e7dd; color: #0f5132; font-weight: 600; white-space: nowrap; display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem;" title="Advisory Section: <?php echo $facultySectionCode; ?>"><i class="fas fa-layer-group me-1"></i><?php echo $facultySectionCode; ?></span>
                            <?php endif; ?>
                            <?php if ($facultySubjectCode !== ''): ?>
                                <span class="profile-header-subject" style="background: linear-gradient(135deg, #20c997 0%, #198754 100%); color: #ffffff; font-weight: 600; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem;" title="<?php echo $facultySubjectName; ?>"><i class="fas fa-book"></i> <?php echo $facultySubjectCode; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($sidebarSectionParams)): ?>
            <div class="profile-quick-stats">
                <div class="profile-stat" data-stat="students" onclick="ProfileDropdown && ProfileDropdown.close(); window.location.href='/NewFolder/faculty/frontend/views/student_progress<?php echo $sidebarSectionParams; ?>';" title="Total students in your courses">
                    <span class="profile-stat-value" id="sidebar-total-students">--</span>
                    <span class="profile-stat-label">Students</span>
                </div>
                <div class="profile-stat" data-stat="exams" onclick="ProfileDropdown && ProfileDropdown.close(); window.location.href='/NewFolder/faculty/frontend/views/exams/list<?php echo $sidebarSectionParams; ?>';" title="Currently active exams">
                    <span class="profile-stat-value" id="sidebar-active-exams">--</span>
                    <span class="profile-stat-label">Active Exams</span>
                </div>
                <div class="profile-stat" data-stat="violations" onclick="ProfileDropdown && ProfileDropdown.close(); window.location.href='/NewFolder/faculty/frontend/views/violation_reports<?php echo $sidebarSectionParams; ?>';" title="Pending violations">
                    <span class="profile-stat-value" id="sidebar-pending-violations">--</span>
                    <span class="profile-stat-label">Violations</span>
                </div>
            </div>
            <?php endif; ?>

            <div class="profile-menu">
                <div class="profile-menu-section">
                    <div class="profile-menu-label">Account</div>

                    <a href="/NewFolder/faculty/frontend/views/profile" class="profile-menu-item">
                        <div class="profile-menu-icon primary">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Profile Settings</div>
                            <div class="profile-menu-desc">Manage your details</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>

                    <a href="/NewFolder/faculty/frontend/views/settings" class="profile-menu-item">
                        <div class="profile-menu-icon info">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Portal Preferences</div>
                            <div class="profile-menu-desc">Notifications & themes</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>

                <div class="profile-menu-divider"></div>

                <div class="profile-menu-section">
                    <div class="profile-menu-label">Activity</div>

                    <a href="/NewFolder/faculty/frontend/views/exams" class="profile-menu-item">
                        <div class="profile-menu-icon purple">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Exam Management</div>
                            <div class="profile-menu-desc">Create and monitor exams</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>

                    <a href="/NewFolder/faculty/frontend/views/students_management" class="profile-menu-item">
                        <div class="profile-menu-icon success">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Student Progress</div>
                            <div class="profile-menu-desc">Track class performance</div>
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
                            <div class="profile-menu-desc">Sign out of the faculty portal</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>
            </div>

            <div class="profile-dropdown-footer">
                <button class="profile-footer-btn" data-action="settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </button>
                
            </div>
        </div>
    </div>
</div>

<div class="sidebar-overlay"></div>

<!-- Include sidebar scripts -->
<script src="/NewFolder/faculty/frontend/js/sidebar-common.js?v=<?php echo time(); ?>"></script> 
<script src="/NewFolder/faculty/frontend/js/profile-dropdown.js?v=<?php echo time(); ?>"></script>
<script src="/NewFolder/faculty/frontend/js/sidebar-optimizer.js?v=<?php echo time(); ?>"></script>
