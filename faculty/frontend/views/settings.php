<?php
/**
 * Faculty Settings Page
 * Manage account preferences and system settings
 */

// CRITICAL: Do NOT start session here - let auth_middleware handle it
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Enforce faculty role (middleware already started correct session)
AuthMiddleware::requireRole('faculty');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'settings';
$pageTitle = 'Portal Preferences';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Faculty Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Main CSS -->
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <!-- Hero Header CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <!-- Settings CSS -->
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/settings.css?v=<?php echo time(); ?>">
    
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
</head>

<body class="faculty-portal d-flex flex-column min-vh-100">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content flex-grow-1">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #00573f 0%, #004732 100%);">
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
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Account Settings Navigation -->
            <div class="account-card-container p-4 mb-4">
                <div class="account-section-title mb-3">
                    <i class="fas fa-user-circle me-2"></i>ACCOUNT SETTINGS
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <a href="/NewFolder/faculty/frontend/views/profile.php" class="text-decoration-none">
                            <div class="account-link-card">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: linear-gradient(135deg, #00573f 0%, #004732 100%);">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-1" style="color: #111827; font-weight: 600;">Profile Settings</h6>
                                    <p class="mb-0 text-muted small">Manage your personal details</p>
                                </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <div class="account-link-card active-card">
                            <div class="flex-shrink-0">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: linear-gradient(135deg, #00573f 0%, #004732 100%);">
                                    <i class="fas fa-cog text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1" style="color: #00573f; font-weight: 600;">Portal Preferences</h6>
                                <p class="mb-0 text-muted small">Notifications & themes</p>
                            </div>
                            <i class="fas fa-check-circle text-success"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row fade-in" style="animation-delay: 0.1s;">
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
                            <a href="#display" class="settings-sidebar-link" data-section="display">
                                <i class="fas fa-desktop"></i>
                                <span>Display & Interface</span>
                            </a>
                            <a href="#availability" class="settings-sidebar-link" data-section="availability">
                                <i class="fas fa-user-clock"></i>
                                <span>Availability & Privacy</span>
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
                            <option value="display">Display & Interface</option>
                            <option value="availability">Availability & Privacy</option>
                        </select>
                    </div>

                    <!-- Button-Style Tabs (Tablet/Mobile) -->
                    <div class="mb-4 d-none d-md-block d-lg-none">
                        <div class="settings-button-tabs">
                            <button class="settings-button-tab active" data-tab="notifications">
                                <i class="fas fa-bell"></i> Notifications
                            </button>
                            <button class="settings-button-tab" data-tab="display">
                                <i class="fas fa-desktop"></i> Display
                            </button>
                            <button class="settings-button-tab" data-tab="availability">
                                <i class="fas fa-user-clock"></i> Availability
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
                                    <h5 class="mb-1 fw-bold">Notification Settings</h5>
                                    <p class="text-white-50 small mb-0">Manage how and when you receive notifications</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <!-- Email Notifications -->
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark d-flex align-items-center">
                                        <i class="fas fa-envelope me-2 text-success"></i>Email Notifications
                                    </h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">New Test Submissions</div>
                                                <small class="text-muted">Get notified when students submit their exams</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailNewSubmissions" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Test Scheduling Reminders</div>
                                                <small class="text-muted">Reminders for upcoming scheduled exams</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailTestReminders" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Violation Reports</div>
                                                <small class="text-muted">Alerts for academic integrity violations</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="emailViolations" checked>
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
                                    <h6 class="fw-bold mb-3 text-dark d-flex align-items-center">
                                        <i class="fas fa-desktop me-2 text-success"></i>In-App Notifications
                                    </h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Student Activity Alerts</div>
                                                <small class="text-muted">Real-time alerts for student exam activities</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="appStudentActivity" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Exam Completion</div>
                                                <small class="text-muted">Notifications when exams are completed</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="appExamCompletion" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Question Bank Updates</div>
                                                <small class="text-muted">Changes to your question bank</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="appQuestionBank">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Display & Interface Settings -->
                    <div id="display" class="settings-card" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-palette"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold">Display & Interface Settings</h5>
                                    <p class="text-white-50 small mb-0">Customize your viewing experience</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Theme Preference</h6>
                                    <div class="theme-selector-container">
                                        <label class="theme-card">
                                            <input type="radio" name="themeOption" value="light" class="theme-card-input" checked>
                                            <div class="theme-card-content">
                                                <div class="theme-check-mark"><i class="fas fa-check"></i></div>
                                                <div class="theme-card-icon">
                                                    <i class="fas fa-sun"></i>
                                                </div>
                                                <div class="theme-card-label">Light Mode</div>
                                            </div>
                                        </label>
                                        <label class="theme-card">
                                            <input type="radio" name="themeOption" value="dark" class="theme-card-input">
                                            <div class="theme-card-content">
                                                <div class="theme-check-mark"><i class="fas fa-check"></i></div>
                                                <div class="theme-card-icon">
                                                    <i class="fas fa-moon"></i>
                                                </div>
                                                <div class="theme-card-label">Dark Mode</div>
                                            </div>
                                        </label>
                                        <label class="theme-card">
                                            <input type="radio" name="themeOption" value="system" class="theme-card-input">
                                            <div class="theme-card-content">
                                                <div class="theme-check-mark"><i class="fas fa-check"></i></div>
                                                <div class="theme-card-icon">
                                                    <i class="fas fa-laptop-code"></i>
                                                </div>
                                                <div class="theme-card-label">System</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <hr class="my-4 text-muted opacity-25">
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Accessibility</h6>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="fontSize" class="form-label fw-bold text-muted small text-uppercase">Font Size</label>
                                            <select class="form-select" id="fontSize">
                                                <option value="small">Small</option>
                                                <option value="medium" selected>Medium</option>
                                                <option value="large">Large</option>
                                                <option value="xlarge">Extra Large</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch form-check-switch">
                                        <input class="form-check-input" type="checkbox" id="highContrast">
                                        <label class="form-check-label fw-bold text-dark" for="highContrast">High Contrast Mode</label>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Availability & Privacy Settings -->
                    <div id="availability" class="settings-card" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold">Availability & Privacy Settings</h5>
                                    <p class="text-white-50 small mb-0">Manage your visibility and privacy</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Profile Visibility</h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Profile Visible to Students</div>
                                                <small class="text-muted">Allow students to view your profile details</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="profileVisibleToStudents">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Show Email Address</div>
                                                <small class="text-muted">Display your email address on your public profile</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="showEmail">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold text-dark">Show Office Hours</div>
                                                <small class="text-muted">Display your scheduled office hours</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="showOfficeHours">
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
    </main>

    <?php include '../components/footer.php'; ?>

    <!-- Bootstrap Bundle with Popper -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <!-- Settings JS -->
    <script src="/NewFolder/faculty/frontend/js/settings.js?v=<?php echo time(); ?>"></script>
</body>
</html>
