<?php
/**
 * Student Settings Page
 * Manage account preferences and system settings
 */

// CRITICAL: Do NOT start session here - let auth_middleware handle it
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Enforce student role (middleware already started correct session)
AuthMiddleware::requireRole('student');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'settings';
$pageTitle = 'Portal Preferences';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Student Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Main CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
    <!-- Hero Header CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <!-- Settings CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/settings.css?v=<?php echo time(); ?>">
    
    <meta name="color-scheme" content="light dark">
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="student-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="settings-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="hero-text">
                    <h1>Portal Preferences</h1>
                    <p class="lead">Customize notifications, themes, and system settings</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" id="saveAllSettings">
                        <i class="fas fa-save me-2"></i>Save All Changes
                    </button>
                    <button class="btn btn-outline-light" onclick="location.reload()">
                        <i class="fas fa-undo me-2"></i>Reset
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Account Settings Navigation -->
            <div class="account-card-container mb-4">
                <div class="card-body p-4">
                    <h5 class="account-section-title mb-3">
                        <i class="fas fa-user-circle me-2"></i>ACCOUNT
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <a href="/NewFolder/student/frontend/views/profile.php" class="text-decoration-none">
                                <div class="account-link-card">
                                    <div class="flex-shrink-0">
                                        <div class="icon-box">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1 text-dark fw-bold">Profile Settings</h6>
                                        <p class="mb-0 text-muted small">Manage your details</p>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-6">
                            <div class="account-link-card active-card">
                                <div class="flex-shrink-0">
                                    <div class="icon-box">
                                        <i class="fas fa-cog"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-1 text-dark fw-bold">Portal Preferences</h6>
                                    <p class="mb-0 text-muted small">Notifications & themes</p>
                                </div>
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row fade-in" style="animation-delay: 0.2s;">
                <!-- Sidebar Navigation -->
                <div class="col-lg-3 col-md-4 mb-4">
                    <div class="settings-sidebar-card">
                        <div class="settings-sidebar-header">
                            <i class="fas fa-sliders-h"></i>
                            <span>PREFERENCES</span>
                        </div>
                        <nav class="settings-sidebar-nav d-flex flex-column py-2">
                            <a href="#notifications" class="settings-sidebar-link active" data-section="notifications">
                                <i class="fas fa-bell"></i>
                                <span>Notifications</span>
                            </a>
                            <a href="#appearance" class="settings-sidebar-link" data-section="appearance">
                                <i class="fas fa-palette"></i>
                                <span>Appearance</span>
                            </a>
                            <a href="#accessibility" class="settings-sidebar-link" data-section="accessibility">
                                <i class="fas fa-universal-access"></i>
                                <span>Accessibility</span>
                            </a>
                            <a href="#privacy" class="settings-sidebar-link" data-section="privacy">
                                <i class="fas fa-shield-alt"></i>
                                <span>Privacy & Data</span>
                            </a>
                        </nav>
                    </div>
                </div>
                
                <!-- Main Content Area -->
                <div class="col-lg-9 col-md-8">
                    <!-- Mobile Dropdown -->
                    <div class="d-md-none mb-3">
                        <select class="form-select shadow-sm" id="settings-tab-select">
                            <option value="notifications">Notifications</option>
                            <option value="appearance">Appearance</option>
                            <option value="accessibility">Accessibility</option>
                            <option value="privacy">Privacy & Data</option>
                        </select>
                    </div>

                    <!-- Button-Style Tabs (Tablet/Mobile) -->
                    <div class="mb-4 d-none d-md-block d-lg-none">
                        <div class="settings-button-tabs">
                            <button class="settings-button-tab active" data-tab="notifications">
                                <i class="fas fa-bell"></i> Notifications
                            </button>
                            <button class="settings-button-tab" data-tab="appearance">
                                <i class="fas fa-palette"></i> Appearance
                            </button>
                            <button class="settings-button-tab" data-tab="accessibility">
                                <i class="fas fa-universal-access"></i> Accessibility
                            </button>
                            <button class="settings-button-tab" data-tab="privacy">
                                <i class="fas fa-shield-alt"></i> Privacy & Data
                            </button>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div id="notifications" class="settings-card">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-bell"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark">Notification Settings</h5>
                                    <p class="text-muted small mb-0">Manage how and when you receive notifications</p>
                                </div>
                            </div>
                            <button class="btn btn-outline-success shadow-sm" id="saveNotificationSettings">
                                <i class="fas fa-save me-2"></i>Save
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <!-- Email Notifications -->
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark d-flex align-items-center"><i class="fas fa-envelope me-2 text-success"></i>Email Notifications</h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">New Assignments</div>
                                                <small class="text-muted">Get notified when new assignments are posted</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailNewAssignments" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Due Date Reminders</div>
                                                <small class="text-muted">Reminders for upcoming deadlines</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailDueDates" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Grade Updates</div>
                                                <small class="text-muted">Alerts when grades are released</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailGrades" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">System Updates</div>
                                                <small class="text-muted">Important system announcements and updates</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailSystem" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4 text-muted opacity-25">

                                <!-- In-App Notifications -->
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark d-flex align-items-center"><i class="fas fa-desktop me-2 text-success"></i>In-App Notifications</h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Class Announcements</div>
                                                <small class="text-muted">Real-time alerts for class announcements</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="appAnnouncements" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Appearance -->
                    <div id="appearance" class="settings-card" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-palette"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark">Appearance</h5>
                                    <p class="text-muted small mb-0">Customize the look and feel</p>
                                </div>
                            </div>
                            <button class="btn btn-outline-success shadow-sm" id="saveAppearanceSettings">
                                <i class="fas fa-save me-2"></i>Save
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Theme Preference</h6>
                                    <div class="theme-selector">
                                        <label class="theme-option">
                                            <input type="radio" name="themeOption" value="light" class="d-none">
                                            <div class="theme-preview theme-preview-light">
                                                <div class="sidebar"></div>
                                                <div class="header"></div>
                                            </div>
                                            <div class="text-center fw-bold small">Light</div>
                                        </label>
                                        <label class="theme-option">
                                            <input type="radio" name="themeOption" value="dark" class="d-none">
                                            <div class="theme-preview theme-preview-dark">
                                                <div class="sidebar"></div>
                                                <div class="header"></div>
                                            </div>
                                            <div class="text-center fw-bold small">Dark</div>
                                        </label>
                                        <label class="theme-option">
                                            <input type="radio" name="themeOption" value="system" class="d-none">
                                            <div class="theme-preview theme-preview-auto">
                                                <div class="sidebar"></div>
                                                <div class="header"></div>
                                            </div>
                                            <div class="text-center fw-bold small">System</div>
                                        </label>
                                    </div>
                                </div>
                                <hr class="my-4 text-muted opacity-25">
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Interface Options</h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Compact Mode</div>
                                                <small class="text-muted">Reduce padding and font sizes for more density</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="compactMode">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label fw-bold text-dark">Sidebar Position</label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="sidebarPosition" id="sidebarLeft" value="left" checked>
                                                <label class="form-check-label" for="sidebarLeft">Left (Default)</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="sidebarPosition" id="sidebarRight" value="right">
                                                <label class="form-check-label" for="sidebarRight">Right</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Accessibility -->
                    <div id="accessibility" class="settings-card" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-universal-access"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark">Accessibility</h5>
                                    <p class="text-muted small mb-0">Accessibility and ease of use</p>
                                </div>
                            </div>
                            <button class="btn btn-outline-success shadow-sm" id="saveAccessibilitySettings">
                                <i class="fas fa-save me-2"></i>Save
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Display</h6>
                                    <div class="mb-3">
                                        <label for="fontSize" class="form-label fw-bold text-dark">Font Size</label>
                                        <select class="form-select" id="fontSize">
                                            <option value="small">Small</option>
                                            <option value="medium" selected>Medium (Default)</option>
                                            <option value="large">Large</option>
                                            <option value="extra-large">Extra Large</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">High Contrast</div>
                                                <small class="text-muted">Increase contrast for better readability</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="highContrast">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Reduced Motion</div>
                                                <small class="text-muted">Minimize animations and transitions</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="reducedMotion">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Screen Reader Support</div>
                                                <small class="text-muted">Optimize interface for screen readers</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="screenReader">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Privacy -->
                    <div id="privacy" class="settings-card" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark">Privacy & Data</h5>
                                    <p class="text-muted small mb-0">Manage your data and visibility</p>
                                </div>
                            </div>
                            <button class="btn btn-outline-success shadow-sm" id="savePrivacySettings">
                                <i class="fas fa-save me-2"></i>Save
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Visibility</h6>
                                    <div class="mb-3">
                                        <label for="profileVisibility" class="form-label fw-bold text-dark">Profile Visibility</label>
                                        <select class="form-select" id="profileVisibility">
                                            <option value="public">Public</option>
                                            <option value="contacts">Contacts Only</option>
                                            <option value="private">Private</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Show Activity Status</div>
                                                <small class="text-muted">Let others see when you are online</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="showActivity" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Login Alerts</div>
                                                <small class="text-muted">Get notified of new login attempts</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="loginAlerts" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php include $basePath . '/footer.php'; ?>
    </main>

    <!-- Bootstrap Bundle with Popper -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <!-- Settings JS -->
    <script src="/NewFolder/student/frontend/js/settings.js?v=<?php echo time(); ?>"></script>
</body>
</html>
