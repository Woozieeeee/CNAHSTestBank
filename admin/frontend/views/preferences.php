<?php
// admin/frontend/views/preferences.php

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'preferences';
$pageTitle = 'Portal Preferences';

// Default Notification Preferences
$notifyNewUser = 1;
$notifySystemAlert = 1;
$notifyReports = 0;
$notifyUserActivity = 1;
$notifySystemUpdates = 1;

// Fetch user data for theme preference and profile card
try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Check if notification columns exist to avoid SQL errors before migration
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'notify_%'")->fetchAll(PDO::FETCH_COLUMN);
    $hasNotifyCols = count($columns) > 0;

    // Check for high_contrast column
    $hcColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'high_contrast'")->fetchAll(PDO::FETCH_COLUMN);
    $hasHcCol = count($hcColumn) > 0;

    $themeColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'theme_preference'")->fetchAll(PDO::FETCH_COLUMN);
    $hasThemeCol = count($themeColumn) > 0;

    $query = "SELECT first_name, last_name, profile_picture";
    if ($hasThemeCol) {
        $query .= ", theme_preference";
    }
    if ($hasNotifyCols) {
        $query .= ", notify_new_user, notify_system_alert, notify_reports, notify_user_activity, notify_system_updates";
    }
    if ($hasHcCol) {
        $query .= ", high_contrast";
    }
    $query .= " FROM users WHERE id = :id";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !is_array($user)) {
        $user = [];
    }
    
    $themePreference = htmlspecialchars($hasThemeCol ? ($user['theme_preference'] ?? 'light') : 'light');
    $highContrast = ($hasHcCol && isset($user['high_contrast'])) ? (int)$user['high_contrast'] : 0;
    
    if ($hasNotifyCols && !empty($user)) {
        $notifyNewUser = $user['notify_new_user'] ?? 1;
        $notifySystemAlert = $user['notify_system_alert'] ?? 1;
        $notifyReports = $user['notify_reports'] ?? 0;
        $notifyUserActivity = $user['notify_user_activity'] ?? 1;
        $notifySystemUpdates = $user['notify_system_updates'] ?? 1;
    }

    $firstName = htmlspecialchars($user['first_name'] ?? 'Admin');
    $lastName = htmlspecialchars($user['last_name'] ?? 'User');
    $profilePicture = !empty($user['profile_picture']) ? $user['profile_picture'] : '/NewFolder/resources/img/default-avatar.png';
    
    $adminName = trim($firstName . ' ' . $lastName);
    $adminAvatar = $profilePicture;
    $hasProfilePicture = !empty($adminAvatar) && $adminAvatar !== '/NewFolder/resources/img/default-avatar.png';
    
    // Generate initials for fallback
    $adminInitials = strtoupper(substr($lastName, 0, 1) . substr($firstName, 0, 1));
    
    $userRole = $_SESSION['role'] ?? 'admin';
    $roleDisplay = ($userRole === 'super_admin') ? 'Super Administrator' : 'Administrator';

} catch (Throwable $e) {
    $themePreference = 'light';
    $adminName = 'Admin User';
    $adminAvatar = '/NewFolder/resources/img/default-avatar.png';
    $hasProfilePicture = false;
    $adminInitials = 'AU';
    $roleDisplay = 'Administrator';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Main CSS -->
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <!-- Settings Page CSS -->
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/settings.css?v=<?= time() ?>">
    
    <meta name="color-scheme" content="light dark">
    <script>const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";</script>
    <script>
        const dbTheme = '<?= $themePreference ?>';
        const dbHighContrast = <?= $highContrast ?>;
        
        // Apply saved preferences immediately to prevent flash
        if (dbTheme) {
            document.documentElement.setAttribute('data-bs-theme', dbTheme);
            localStorage.setItem('theme', dbTheme);
        }
        
        if (dbHighContrast) {
            if (document.body) {
                document.body.classList.add('high-contrast');
            } else {
                document.addEventListener('DOMContentLoaded', function () {
                    document.body.classList.add('high-contrast');
                });
            }
            localStorage.setItem('highContrast', 'true');
        } else {
            if (document.body) {
                document.body.classList.remove('high-contrast');
            } else {
                document.addEventListener('DOMContentLoaded', function () {
                    document.body.classList.remove('high-contrast');
                });
            }
            localStorage.removeItem('highContrast');
        }
    </script>
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <script src="/NewFolder/admin/frontend/js/preferences.js?v=<?= time() ?>" defer></script>
</head>

<body class="admin-portal d-flex flex-column min-vh-100">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content flex-grow-1" style="padding-top: 70px;">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="hero-text">
                    <h1 class="mb-0">Portal Preferences</h1>
                    <p class="lead mt-2">Customize notifications, themes, and system settings</p>
                </div>
                <div class="hero-actions d-flex align-items-center">
                    <button class="btn btn-secondary rounded-pill px-4 me-2" id="saveAllSettings">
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
                        <a href="/NewFolder/admin/frontend/views/profile" class="text-decoration-none">
                            <div class="account-link-card">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: linear-gradient(135deg, #4b5563 0%, #374151 100%);">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1 account-link-title">Profile Settings</h6>
                                <p class="mb-0 text-muted small">Manage your personal details</p>
                            </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <div class="account-link-card active-card">
                            <div class="flex-shrink-0">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: linear-gradient(135deg, #4b5563 0%, #374151 100%);">
                                    <i class="fas fa-cog text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1 account-link-title">Portal Preferences</h6>
                                <p class="mb-0 text-muted small">Notifications & themes</p>
                            </div>
                            <i class="fas fa-check-circle text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row fade-in" style="animation-delay: 0.1s;">
                <!-- Sidebar Navigation -->
                <div class="col-lg-3 col-md-4 mb-4">
                    <div class="card settings-card">
                        <div class="card-body text-center py-4">
                            <div class="profile-image-container">
                                <?php if ($hasProfilePicture): ?>
                                    <img src="<?= htmlspecialchars($adminAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="Profile Image" class="profile-image-settings">
                                <?php else: ?>
                                    <div class="profile-initials-settings">
                                        <?= $adminInitials ?>
                                    </div>
                                <?php endif; ?>
                                <div class="profile-image-edit" onclick="window.location.href='/NewFolder/admin/frontend/views/profile'">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                            <h5 class="mb-1"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="text-muted mb-3"><?= htmlspecialchars($roleDisplay, ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="/NewFolder/admin/frontend/views/public_profile" class="btn btn-sm btn-view-profile w-100">View Public Profile</a>
                        </div>
                        <hr class="my-0">
                        <div class="card-body p-0">
                            <a href="#notifications" class="settings-nav-link active" data-section="notifications">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                            <a href="#display" class="settings-nav-link" data-section="display">
                                <i class="fas fa-desktop"></i> Display & Interface
                            </a>
                            <a href="#availability" class="settings-nav-link" data-section="availability">
                                <i class="fas fa-user-clock"></i> Availability & Privacy
                            </a>
                        </div>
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
                    <div id="notifications" class="settings-card settings-tab-content">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-bell"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">Notification Settings</h5>
                                    <p class="text-muted small mb-0">Manage how and when you receive notifications</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <form id="notificationForm">
                                <!-- Email Notifications -->
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 d-flex align-items-center">
                                        <i class="fas fa-envelope me-2 text-orange"></i>Email Notifications
                                    </h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">New User Registrations</div>
                                                <small class="text-muted">Get notified when new users register</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" name="notify_new_user" id="emailNewUsers" <?= $notifyNewUser ? 'checked' : '' ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">System Alerts</div>
                                                <small class="text-muted">Important system health and security alerts</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" name="notify_system_alert" id="emailSystemAlerts" <?= $notifySystemAlert ? 'checked' : '' ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">Report Generation</div>
                                                <small class="text-muted">Notify when scheduled reports are ready</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" name="notify_reports" id="emailReports" <?= $notifyReports ? 'checked' : '' ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4 text-muted opacity-25">

                                <!-- In-App Notifications -->
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3 d-flex align-items-center">
                                        <i class="fas fa-desktop me-2 text-orange"></i>In-App Notifications
                                    </h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">User Activity</div>
                                                <small class="text-muted">Real-time alerts for user activities</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" name="notify_user_activity" id="appUserActivity" <?= $notifyUserActivity ? 'checked' : '' ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">System Updates</div>
                                                <small class="text-muted">Notifications about system updates</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" name="notify_system_updates" id="appSystemUpdates" <?= $notifySystemUpdates ? 'checked' : '' ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Display & Interface Settings -->
                    <div id="display" class="settings-card settings-tab-content" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-palette"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">Display & Interface Settings</h5>
                                    <p class="text-muted small mb-0">Customize your viewing experience</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <form id="themeForm" action="/NewFolder/admin/backend/update_profile_backend.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="update_profile">
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3">Theme Preference</h6>
                                    <div class="theme-selector-container">
                                        <label class="theme-card">
                                            <input type="radio" name="theme_preference" value="light" class="theme-card-input" <?= $themePreference === 'light' ? 'checked' : '' ?>>
                                            <div class="theme-card-content">
                                                <div class="theme-check-mark"><i class="fas fa-check"></i></div>
                                                <div class="theme-card-icon">
                                                    <i class="fas fa-sun"></i>
                                                </div>
                                                <div class="theme-card-label">Light Mode</div>
                                            </div>
                                        </label>
                                        <label class="theme-card">
                                            <input type="radio" name="theme_preference" value="dark" class="theme-card-input" <?= $themePreference === 'dark' ? 'checked' : '' ?>>
                                            <div class="theme-card-content">
                                                <div class="theme-check-mark"><i class="fas fa-check"></i></div>
                                                <div class="theme-card-icon">
                                                    <i class="fas fa-moon"></i>
                                                </div>
                                                <div class="theme-card-label">Dark Mode</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <hr class="my-4 text-muted opacity-25">
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3">Accessibility</h6>
                                    
                                    <!-- Font Size -->
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">Font Size</div>
                                                <small class="text-muted">Adjust text size for better readability</small>
                                            </div>
                                            <div style="width: 200px;">
                                                <select class="form-select" id="fontSize">
                                                    <option value="small">Small</option>
                                                    <option value="medium" selected>Medium</option>
                                                    <option value="large">Large</option>
                                                    <option value="xlarge">Extra Large</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- High Contrast -->
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">High Contrast Mode</div>
                                                <small class="text-muted">Increase contrast for better visibility</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch mb-0">
                                                <input class="form-check-input" type="checkbox" name="high_contrast" id="highContrast" <?= $highContrast ? 'checked' : '' ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Availability & Privacy Settings -->
                    <div id="availability" class="settings-card settings-tab-content" style="display: none;">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">Availability & Privacy Settings</h5>
                                    <p class="text-muted small mb-0">Manage your visibility and privacy</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <form>
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-3">Profile Visibility</h6>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">Profile Visible to Others</div>
                                                <small class="text-muted">Allow other admins to view your profile details</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="profileVisible" checked>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="notification-item">
                                        <div class="notification-content">
                                            <div>
                                                <div class="fw-bold">Show Email Address</div>
                                                <small class="text-muted">Display your email address on your public profile</small>
                                            </div>
                                            <div class="form-check form-switch form-check-switch">
                                                <input class="form-check-input" type="checkbox" id="showEmail" checked>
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

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <div class="sidebar-overlay"></div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/admin/frontend/js/sidebar-common.js"></script>
    
    <script>
        // Theme Preview Logic
            document.querySelectorAll('input[name="theme_preference"]').forEach(input => {
                input.addEventListener('change', function() {
                    const theme = this.value;
                    document.documentElement.setAttribute('data-bs-theme', theme);
                    localStorage.setItem('theme', theme);
                    
                    // Auto-save theme preference
                    const form = document.getElementById('themeForm');
                    if (!form) return;
                    const formData = new FormData(form);
                    
                    fetch(form.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        // Optional: Show toast notification
                    })
                    .catch(error => console.error('Error saving theme:', error));
                });
            });
    </script>
</body>
</html>