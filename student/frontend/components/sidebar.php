<?php
// Get the current page from the including file or default to dashboard
$currentPage = isset($currentPage) ? $currentPage : 'dashboard';

// Safety net: Auto-detect active page based on script name to ensure sidebar highlighting works
$currentScript = basename($_SERVER['PHP_SELF']);
if ($currentScript === 'subject_details.php') {
    $currentPage = 'subjects';
}

// Get the user information from session (prefer consolidated full_name)
$studentNameRaw = isset($_SESSION['student_name']) && $_SESSION['student_name'] !== ''
    ? $_SESSION['student_name']
    : (isset($_SESSION['full_name']) && $_SESSION['full_name'] !== ''
        ? $_SESSION['full_name']
        : (isset($_SESSION['user']['full_name']) && $_SESSION['user']['full_name'] !== ''
            ? $_SESSION['user']['full_name']
            : 'Student User'));
// Re-format as "Last, First Middle" when we can retrieve structured names
$formattedName = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db  = new Database();
        $pdo = $db->getConnection();
        $st  = $pdo->prepare('SELECT first_name, middle_name, last_name FROM users WHERE id = ? LIMIT 1');
        $st->execute([$_SESSION['user_id']]);
        if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $fn = trim($row['first_name'] ?? '');
            $mn = trim($row['middle_name'] ?? '');
            $ln = trim($row['last_name'] ?? '');
            if ($ln !== '' && $fn !== '') {
                $formattedName = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
            } elseif ($ln !== '') {
                $formattedName = $ln;
            } elseif ($fn !== '' || $mn !== '') {
                $formattedName = trim($fn . ($mn !== '' ? ' ' . $mn : ''));
            }
        }
    }
} catch (Throwable $e) {
    // fail silent; fall back to existing session-based name
}
// Choose formatted DB-derived name when available; otherwise, fall back to session-derived
$studentNameFinal = $formattedName !== '' ? $formattedName : $studentNameRaw;
// Keep session in sync with the chosen display but avoid forcing placeholder
if ($studentNameFinal !== '' && $studentNameFinal !== 'Student User') {
    $_SESSION['student_name'] = $studentNameFinal;
}
$studentName = htmlspecialchars($studentNameFinal, ENT_QUOTES, 'UTF-8');
$studentAvatar = isset($_SESSION['student_avatar']) ? $_SESSION['student_avatar'] : '/NewFolder/resources/img/default-avatar.png';

// Generate initials from first and last name
$studentInitials = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare('SELECT first_name, last_name FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $firstName = trim($row['first_name'] ?? '');
            $lastName = trim($row['last_name'] ?? '');
            $studentInitials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
        }
    }
} catch (Throwable $e) {
    // fallback to empty initials
}

// Check if user has uploaded a profile picture
$hasProfilePicture = !empty($_SESSION['student_avatar']) && $_SESSION['student_avatar'] !== '/NewFolder/resources/img/default-avatar.png';

// Determine primary subject from enrolled courses
$studentSubjectRaw = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("SELECT course_name FROM student_courses WHERE student_id = ? AND status = 'active' ORDER BY updated_at DESC, enrolled_at DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        if ($courseRow = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $candidate = trim($courseRow['course_name'] ?? '');
            if ($candidate !== '') {
                $studentSubjectRaw = $candidate;
            }
        }
    }
} catch (Throwable $e) {
    // fallback handled by default label
}
$studentSubject = htmlspecialchars($studentSubjectRaw, ENT_QUOTES, 'UTF-8');

// Determine assigned section for student
$studentSectionCodeRaw = '';
try {
    if (!empty($_SESSION['user_id'])) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare(
            "SELECT s.code FROM sections s
             INNER JOIN section_students ss ON ss.section_id = s.id
             WHERE ss.student_id = ?
             ORDER BY ss.assigned_at DESC, ss.id DESC
             LIMIT 1"
        );
        $stmt->execute([$_SESSION['user_id']]);
        if ($sectionRow = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $studentSectionCodeRaw = trim($sectionRow['code'] ?? '');
        }
    }
} catch (Throwable $e) {
    // leave as empty string on failure
}
$studentSectionCode = $studentSectionCodeRaw !== '' ? htmlspecialchars($studentSectionCodeRaw, ENT_QUOTES, 'UTF-8') : '';
?>

<!-- Enhanced Profile Dropdown Styles -->
<link rel="stylesheet" href="/NewFolder/student/frontend/css/profile-dropdown.css">

<div id="sidebar" class="sidebar">
    <button id="sidebarToggle" class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="true">
        <i class="fas fa-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="sidebar-header">
        <img src="/NewFolder/resources/img/logo.png" class="rounded-2" alt="Logo">
        <div class="brand-info">
            <div class="brand-name">Student Portal</div>
        </div>
    </div>
    <style>
        /* Base */
        a.menu-item { text-decoration: none; }
        /* Use theme variables so sidebar matches navbar/footer palette */
        .sidebar { background: var(--sidebar-bg); color: #e5e7eb; }
        .sidebar-header { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .brand-name { color: #ffffff; font-weight: 700; letter-spacing: .2px; }

        /* Toggle button (standardized across student pages) */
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
            z-index: 1045 !important;
            color: #fff !important;
            font-weight: 700 !important;
            transition: all 0.3s ease !important;
            transform: none !important; /* cancel any vertical centering */
        }
        #sidebar .sidebar-toggle:hover { background-color: var(--sidebar-hover) !important; }
        #sidebar .sidebar-toggle i { transition: transform 0.3s ease !important; }
        #sidebar.collapsed .sidebar-toggle i { transform: rotate(180deg) !important; }

        /* Mobile: position toggle below navbar; expanded = attached to sidebar, collapsed = fixed at viewport edge */
        @media (max-width: 991.98px) {
            /* Expanded: original placement attached to the sidebar edge */
            body:not(.sidebar-collapsed) #sidebar .sidebar-toggle {
                position: absolute !important;
                right: -15px !important;
                left: auto !important;
                top: calc(var(--header-height) + 10px) !important;
                z-index: 1045 !important;
            }
            /* Do not use transform so the toggle remains peeking at the edge */
            body .sidebar { transform: none !important; left: 0 !important; }
            body.sidebar-collapsed .sidebar { left: calc(-1 * var(--sidebar-width)) !important; }
            /* Collapsed: fix the toggle to the viewport edge so it remains visible */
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
        
        /* Menu */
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
            margin: 0 !important;
            width: 100% !important;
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
            outline: none !important;
        }
        .menu-icon { width: 22px; text-align: center; opacity: .95; margin-right: 0 !important; }
        .menu-text { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; }

        /* Profile section improvements for long names */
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

        /* Dark mode (night mode): align with navbar/footer color tokens */
        html[data-bs-theme='dark'] .sidebar { background: var(--navbar-bg); color: #e5e7eb; }
        html[data-bs-theme='dark'] .sidebar-header { border-bottom-color: rgba(255,255,255,0.06); }
        html[data-bs-theme='dark'] .brand-name { color: #ffffff; }
        html[data-bs-theme='dark'] #sidebar .sidebar-toggle { background: var(--navbar-bg) !important; border-color: #1f2937 !important; color: #e5e7eb !important; }
        html[data-bs-theme='dark'] #sidebar .sidebar-toggle:hover { background: var(--sidebar-item-hover) !important; }
        html[data-bs-theme='dark'] #sidebar .menu-item { color: #e5e7eb; }
        html[data-bs-theme='dark'] #sidebar .menu-item:hover { background-color: rgba(255,255,255,0.08) !important; color: #ffffff !important; }
        html[data-bs-theme='dark'] #sidebar .menu-item.active { 
            background-color: rgba(255,255,255,0.16) !important; 
            color: #ffffff !important;
            box-shadow: 0 -2px 0 0 var(--primary-color), 0 2px 0 0 var(--primary-color) !important;
        }
        html[data-bs-theme='dark'] .profile-section { border-top-color: rgba(255,255,255,0.06); }
        html[data-bs-theme='dark'] .profile-button:hover { background-color: rgba(255,255,255,0.08); }
        html[data-bs-theme='dark'] .profile-image { border-color: rgba(255,255,255,0.25); }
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
        if (!empty($sidebarSectionParams) || ($currentPage !== 'dashboard' && $currentPage !== 'profile')) {
            // If in a section, top link goes back to list
            ?>
            <a href="/NewFolder/student/frontend/views/dashboard" class="menu-item">
                <span class="menu-icon"><i class="fas fa-arrow-left"></i></span>
                <span class="menu-text">Back to Sections</span>
            </a>
            <div class="my-2 border-bottom border-secondary opacity-25"></div>
            <?php
        } else {
            // If on dashboard, top link is active
            ?>
            <a href="/NewFolder/student/frontend/views/dashboard" class="menu-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
                <span class="menu-icon"><i class="fas fa-th-large"></i></span>
                <span class="menu-text">My Sections</span>
            </a>
            <?php
        }

        // Only show these items if we are NOT on the main dashboard (selection screen) OR if a section is selected
        if ($currentPage !== 'dashboard' || !empty($sidebarSectionParams)): 
        ?>
        <a href="/NewFolder/student/frontend/views/subject_details<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'subjects') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-home"></i></span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="/NewFolder/student/frontend/views/resources<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'resources') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-folder"></i></span>
            <span class="menu-text">Resources</span>
        </a>
        
        <a href="/NewFolder/student/frontend/views/exams<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'exams') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-edit"></i></span>
            <span class="menu-text">Exams</span>
        </a>
        
        <a href="/NewFolder/student/frontend/views/my_progress<?php echo $sidebarSectionParams; ?>" class="menu-item <?php echo ($currentPage == 'my_progress') ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fas fa-chart-line"></i></span>
            <span class="menu-text">My Progress</span>
        </a>
        <?php endif; ?>
        
    </div>
    
    <div class="profile-section">
        <div id="profileButton" class="profile-button">
            <?php if ($hasProfilePicture): ?>
                <img src="<?php echo $studentAvatar; ?>" class="profile-image" alt="Profile">
            <?php else: ?>
                <div class="profile-image profile-initials" data-initials="<?php echo $studentInitials; ?>"><?php echo $studentInitials; ?></div>
            <?php endif; ?>
            <div class="profile-info">
                <div class="profile-name" title="<?php echo $studentName; ?>"><?php echo $studentName; ?></div>
                <div class="profile-role profile-role-inline" style="gap: 0.35rem; flex-wrap: nowrap; overflow: hidden;">
                    <span class="badge rounded-pill bg-success-subtle text-success role-pill" style="font-size: 0.7rem;">
                        <?php echo htmlspecialchars(ucwords(str_replace(['_', '-'], ' ', $_SESSION['role'] ?? 'student'))); ?>
                    </span>
                    <?php if ($studentSectionCode !== ''): ?>
                        <span class="badge rounded-pill" style="font-size: 0.7rem; background-color: #d1e7dd; color: #0f5132; max-width: 110px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: inline-flex; align-items: center; gap: 4px;">
                            <i class="fas fa-layer-group me-1"></i><?php echo $studentSectionCode; ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($studentSubject !== ''): ?>
                        <span class="badge rounded-pill bg-primary-subtle text-primary subject-pill" style="font-size: 0.7rem; max-width: 120px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: inline-flex; align-items: center; gap: 4px;">
                            <i class="fas fa-book me-1"></i><?php echo $studentSubject; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <span class="profile-arrow"><i class="fas fa-chevron-down"></i></span>
            </div>
        </div>
        <div id="profileDropdown" class="profile-dropdown">
            <!-- Profile Header -->
            <div class="profile-dropdown-header">
                <div class="profile-header-content">
                    <?php if ($hasProfilePicture): ?>
                        <img src="<?php echo $studentAvatar; ?>" class="profile-header-avatar" alt="<?php echo $studentName; ?>">
                    <?php else: ?>
                        <div class="profile-header-avatar profile-initials" data-initials="<?php echo $studentInitials; ?>"><?php echo $studentInitials; ?></div>
                    <?php endif; ?>
                    <div class="profile-header-info">
                        <h6 class="profile-header-name"><?php echo $studentName; ?></h6>
                        <p class="profile-header-email"><?php echo htmlspecialchars($_SESSION['email'] ?? 'student@example.com'); ?></p>
                        <div class="profile-header-tags" style="display: flex; gap: 6px; flex-wrap: nowrap; overflow: hidden;">
                            <span class="profile-header-role" style="white-space: nowrap;"><i class="fas fa-user-graduate"></i><?php echo htmlspecialchars(ucwords(str_replace(['_', '-'], ' ', $_SESSION['role'] ?? 'student'))); ?></span>
                            <?php if ($studentSectionCode !== ''): ?>
                                <span class="profile-header-role" style="background-color: #d1e7dd; color: #0f5132; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 120px; display: inline-flex; align-items: center; gap: 4px;"><i class="fas fa-layer-group"></i><?php echo $studentSectionCode; ?></span>
                            <?php endif; ?>
                            <?php if ($studentSubject !== ''): ?>
                                <span class="profile-header-subject" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px; display: inline-flex; align-items: center; gap: 4px;"><i class="fas fa-book"></i><?php echo $studentSubject; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="profile-quick-stats">
                <!-- Avg Grade -->
                <div class="profile-stat" data-stat="average_grade" onclick="ProfileDropdown && ProfileDropdown.close(); window.location.href='/NewFolder/student/frontend/views/my_progress<?php echo $sidebarSectionParams; ?>';" title="View Performance">
                    <span class="profile-stat-value">--</span>
                    <span class="profile-stat-label">Avg Grade</span>
                </div>
                
                <!-- Completed Exams -->
                <div class="profile-stat" data-stat="completed_exams" onclick="ProfileDropdown && ProfileDropdown.close(); window.location.href='/NewFolder/student/frontend/views/exams?tab=completed<?php echo !empty($sidebarSectionParams) ? '&' . ltrim($sidebarSectionParams, '?') : ''; ?>';" title="View Completed Exams">
                    <span class="profile-stat-value">--</span>
                    <span class="profile-stat-label">Completed</span>
                </div>

                <!-- Active Exams -->
                <div class="profile-stat" data-stat="active_exams" onclick="ProfileDropdown && ProfileDropdown.close(); window.location.href='/NewFolder/student/frontend/views/exams';" title="View Active Exams">
                    <span class="profile-stat-value">--</span>
                    <span class="profile-stat-label">Active</span>
                </div>
            </div>

            <!-- Menu Items -->
            <div class="profile-menu">
                <!-- Account Section -->
                <div class="profile-menu-section">
                    <div class="profile-menu-label">Account</div>
                    
                    <a href="/NewFolder/student/frontend/views/profile" class="profile-menu-item">
                        <div class="profile-menu-icon primary">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Profile Settings</div>
                            <div class="profile-menu-desc">Manage your account details</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>

                    <a href="/NewFolder/student/frontend/views/settings" class="profile-menu-item">
                        <div class="profile-menu-icon info">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Settings & Preferences</div>
                            <div class="profile-menu-desc">Customize your experience</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>

                <div class="profile-menu-divider"></div>

                <!-- Activity Section -->
                <div class="profile-menu-section">
                    <div class="profile-menu-label">Activity</div>
                    
                    <a href="/NewFolder/student/frontend/views/my_progress" class="profile-menu-item">
                        <div class="profile-menu-icon purple">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">My Progress</div>
                            <div class="profile-menu-desc">Track your performance</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>

                    
                </div>

                <div class="profile-menu-divider"></div>

                

                <!-- Logout -->
                <div class="profile-menu-section">
                    <a href="/NewFolder/auth/logout" class="profile-menu-item" onclick="try{const t=localStorage.getItem('theme');localStorage.clear();if(t)localStorage.setItem('theme',t);sessionStorage.clear();}catch(_){}">
                        <div class="profile-menu-icon danger">
                            <i class="fas fa-sign-out-alt"></i>
                        </div>
                        <div class="profile-menu-content">
                            <div class="profile-menu-title">Logout</div>
                            <div class="profile-menu-desc">Sign out of your account</div>
                        </div>
                        <i class="fas fa-chevron-right profile-menu-arrow"></i>
                    </a>
                </div>
            </div>

            <!-- Footer -->
            <div class="profile-dropdown-footer">
                <button class="profile-footer-btn" data-action="settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </button>
                
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Profile Dropdown Script -->
<script src="/NewFolder/student/frontend/js/profile-dropdown.js?v=<?php echo time(); ?>"></script>
<script src="/NewFolder/student/frontend/js/sidebar-optimizer.js?v=<?php echo time(); ?>"></script>
