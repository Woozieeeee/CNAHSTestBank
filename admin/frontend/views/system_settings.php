<?php
// Use AuthMiddleware to handle session and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

try { AuthMiddleware::requireRole(['admin','super_admin']); } catch (Throwable $e) { header('Location: /NewFolder/login'); exit; }

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'settings';

try {
    require_once __DIR__ . '/../../../config/database.php';
    $database = new Database();
    $pdo      = $database->getConnection();
    $stmt     = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {
    $settings = [];
}

$emailConfig = [];
try {
    $candidates = [
        $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/api/v1/config/email_config.php',
        __DIR__ . '/../../../api/v1/config/email_config.php'
    ];
    foreach ($candidates as $p) {
        if (is_string($p) && file_exists($p)) { $emailConfig = require $p; break; }
    }
} catch (Throwable $e) { $emailConfig = []; }
if (is_array($emailConfig) && isset($emailConfig['smtp']) && is_array($emailConfig['smtp'])) {
    $smtp = $emailConfig['smtp'];
    if ((!isset($settings['smtp_host']) || $settings['smtp_host'] === '') && isset($smtp['host'])) $settings['smtp_host'] = $smtp['host'];
    if ((!isset($settings['smtp_port']) || $settings['smtp_port'] === '') && isset($smtp['port'])) $settings['smtp_port'] = (string)$smtp['port'];
    if ((!isset($settings['smtp_secure']) || $settings['smtp_secure'] === '') && isset($smtp['encryption'])) $settings['smtp_secure'] = $smtp['encryption'];
    if ((!isset($settings['smtp_username']) || $settings['smtp_username'] === '') && isset($smtp['username'])) $settings['smtp_username'] = $smtp['username'];
    if ((!isset($settings['smtp_password']) || $settings['smtp_password'] === '') && isset($smtp['password'])) $settings['smtp_password'] = $smtp['password'];
    if (!isset($settings['smtp_auth']) || $settings['smtp_auth'] === '') $settings['smtp_auth'] = '1';
    if ((!isset($settings['contact_email']) || $settings['contact_email'] === '') && isset($smtp['from_email'])) $settings['contact_email'] = $smtp['from_email'];
}
$adminAvatar = $_SESSION['user']['profile_picture'] ?? ($_SESSION['user']['avatar'] ?? '/NewFolder/resources/img/default-avatar.png');
// Derive admin display name and role same as sidebar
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
if ($adminName === 'Admin User') {
    if (!empty($_SESSION['full_name'])) {
        $adminName = $_SESSION['full_name'];
    } elseif (!empty($_SESSION['username'])) {
        $adminName = $_SESSION['username'];
    }
}
$userRole = $_SESSION['role'] ?? 'admin';
$roleDisplay = ($userRole === 'super_admin') ? 'Super Administrator' : 'Administrator';

// Initials generation for profile card
$hasProfilePicture = !empty($adminAvatar) && $adminAvatar !== '/NewFolder/resources/img/default-avatar.png';
$adminInitials = 'AU';
if (!empty($_SESSION['user'])) {
    $first = trim($_SESSION['user']['first_name'] ?? '');
    $last = trim($_SESSION['user']['last_name'] ?? '');
    $adminInitials = strtoupper(substr($last, 0, 1) . substr($first, 0, 1));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script>const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <!-- Settings Page CSS -->
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/settings.css?v=<?= time() ?>">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <style>
        :root {
            --settings-accent: var(--primary-color, #6b7280);
            --settings-accent-hover: var(--primary-dark, #4b5563);
            --settings-accent-light: rgba(107, 114, 128, 0.12);
        }

        .settings-card {
            /* transition: transform 0.2s ease-in-out; */
            height: auto;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-radius: 0 !important;
            overflow: hidden;
        }
        .settings-card:hover {
            /* transform: translateY(-5px); */
        }
        /* View Public Profile Button - Base Styles (Light Mode) */
        .btn-view-profile {
            transition: all 0.2s;
            font-weight: 500;
            background-color: #ffffff !important;
            color: #000000 !important;
            border: 1px solid #000000 !important;
        }
        .btn-view-profile:hover {
            background-color: #000000 !important;
            color: #ffffff !important;
        }

        /* Dark Mode Overrides */
        [data-bs-theme='dark'] .btn-view-profile {
            background-color: #2d2d2d !important;
            color: #1cc88a !important;
            border: 1px solid #1cc88a !important;
        }
        [data-bs-theme='dark'] .btn-view-profile:hover {
            background-color: #1cc88a !important;
            color: #ffffff !important;
        }
        .card-header {
            background-color: transparent;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            padding: 1.25rem 1.5rem;
        }
        .card-body {
            padding: 1.5rem;
        }
        .nav-tabs {
            padding: 0.5rem 1rem 0;
            border-bottom: none;
            gap: 1rem;
        }
        .nav-tabs .nav-link {
            color: var(--secondary-color);
            border: none;
            padding: 0.75rem 1rem;
            font-weight: 500;
            position: relative;
            background: transparent;
        }
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: transparent;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--primary-color);
            border-radius: 2px;
        }
        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            border: none;
        }

        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: var(--body-color);
        }
        .form-control, .form-select {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 1px solid #000000;
        }
        .form-control:focus {
            border-color: var(--settings-accent);
            box-shadow: 0 0 0 2px rgba(107,114,128,0.15);
        }
        .form-control:disabled, .form-select:disabled {
            border-color: transparent !important;
            background-color: rgba(0,0,0,0.05); /* Slight background to indicate it exists but is disabled */
            cursor: not-allowed !important;
            opacity: 0.7;
        }
        [data-bs-theme='dark'] .form-control:disabled, 
        [data-bs-theme='dark'] .form-select:disabled {
            background-color: rgba(255,255,255,0.05) !important;
            border-color: transparent !important;
        }
        .form-control:disabled, .form-select:disabled {
            border-color: transparent !important;
            background-color: rgba(0,0,0,0.05); /* Slight background to indicate it exists but is disabled */
            cursor: not-allowed !important;
            opacity: 0.7;
        }
        [data-bs-theme='dark'] .form-control:disabled, 
        [data-bs-theme='dark'] .form-select:disabled {
            background-color: rgba(255,255,255,0.05) !important;
            border-color: transparent !important;
        }
        .form-check {
            margin-bottom: 1rem;
        }
        .form-check-label {
            color: var(--body-color);
            font-weight: 500;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            border-radius: 8px;
        }
        .btn-primary {
            background-color: var(--settings-accent);
            border-color: var(--settings-accent);
        }
        .btn-primary:hover {
            background-color: var(--settings-accent-hover);
            border-color: var(--settings-accent-hover);
        }
        .btn-outline-primary {
            color: var(--settings-accent);
            border-color: var(--settings-accent);
        }
        .btn-outline-primary:hover {
            background-color: var(--settings-accent);
            border-color: var(--settings-accent);
        }
        .text-primary {
            color: var(--settings-accent) !important;
        }
        .bg-primary {
            background-color: var(--settings-accent) !important;
        }
        .bg-primary.bg-opacity-10 {
            background-color: var(--settings-accent-light) !important;
        }
        .hero-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: nowrap;
        }

        /* Dark Mode Overrides */
        [data-bs-theme='dark'] body {
            background-color: #121212 !important;
            color: #e0e0e0 !important;
        }
        [data-bs-theme='dark'] .settings-card {
            background-color: #2d2d2d !important;
            border-color: #1cc88a !important;
        }
        [data-bs-theme='dark'] .card-header {
            border-bottom-color: #2d2d2d !important;
        }
        [data-bs-theme='dark'] .card-title {
            color: #e0e0e0 !important;
        }
        [data-bs-theme='dark'] .settings-nav-link {
            color: #b0b0b0 !important;
        }
        [data-bs-theme='dark'] .settings-nav-link.active {
            background-color: var(--sidebar-active-bg) !important;
            color: var(--sidebar-active-color) !important;
            border-top: 3px solid #1cc88a !important;
            border-bottom: 3px solid #1cc88a !important;
        }
        [data-bs-theme='dark'] .settings-nav-link:hover:not(.active) {
            background-color: rgba(255, 255, 255, 0.05) !important;
            color: #e0e0e0 !important;
            border-top: none !important;
            border-bottom: none !important;
        }
        .btn-hacker-green {
            background-color: #000000 !important;
            color: #28a745 !important;
            border: 1px solid #28a745 !important;
        }
        .btn-hacker-green:hover {
            background-color: #28a745 !important;
            color: #000000 !important;
        }
        [data-bs-theme='dark'] .form-control,
        [data-bs-theme='dark'] .form-select {
            background-color: #2d2d2d !important;
            border: 1px solid #1cc88a !important;
            color: #e0e0e0 !important;
        }
        [data-bs-theme='dark'] .form-control:focus,
        [data-bs-theme='dark'] .form-select:focus {
            background-color: #333 !important;
            color: #fff !important;
            border-color: var(--settings-accent) !important;
        }
        [data-bs-theme='dark'] .form-label,
        [data-bs-theme='dark'] .form-check-label {
            color: #e0e0e0 !important;
        }
        [data-bs-theme='dark'] .btn-primary {
            background-color: #2d2d2d !important;
            border: 1px solid #1cc88a !important;
            color: #1cc88a !important;
        }
        [data-bs-theme='dark'] .btn-primary:hover {
            background-color: #1cc88a !important;
            color: #ffffff !important;
        }
        [data-bs-theme='dark'] .text-muted {
            color: #a0a0a0 !important;
        }
        [data-bs-theme='dark'] .input-group-text {
            background-color: #2d2d2d !important;
            border-color: #444 !important;
            color: #e0e0e0 !important;
        }

        /* Profile Image Styles */
        .profile-image-container {
            position: relative;
            display: inline-block;
        }
        .profile-image-settings {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--settings-accent, #6b7280);
            filter: grayscale(100%);
        }
        .profile-image-edit {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            background: var(--settings-accent, #6b7280);
            color: #fff;
            border-radius: 50%;
            padding: 6px;
            cursor: pointer;
            border: 2px solid #fff;
        }
        .profile-image-edit i {
            font-size: 1.1rem;
        }
    </style>
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="admin-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        <div class="violation-hero dashboard-hero gray-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon">
                    <i class="fas fa-cogs"></i>
                </div>
                <div class="hero-text">
                    <h1>Settings</h1>
                    <p class="lead">Manage your account configuration, platform preferences, and access controls.</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-outline-light" id="btnRestoreDefaults">
                        <i class="fas fa-undo me-2"></i>Restore Defaults
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <div class="row">
                <!-- Settings Navigation -->
                <div class="col-md-3 mb-4 mb-md-0">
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
                                <div class="profile-image-edit" onclick="window.location.href='profile.php'">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                            <h5 class="mb-1"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="text-muted mb-3"><?= htmlspecialchars($roleDisplay, ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="public_profile.php" class="btn btn-sm btn-view-profile w-100">View Public Profile</a>
                        </div>
                        <hr class="my-0">
                        <div class="card-body p-0">
                            <a href="#global" class="settings-nav-link active">
                                <i class="fas fa-globe"></i> Global Settings
                            </a>
                            <a href="#auth-session" class="settings-nav-link">
                                <i class="fas fa-shield-alt"></i> Authentication & Session
                            </a>
                            <a href="#email-smtp" class="settings-nav-link">
                                <i class="fas fa-envelope"></i> Email / SMTP
                            </a>
                            <a href="#data-backup" class="settings-nav-link">
                                <i class="fas fa-database"></i> Data & Backup
                            </a>
                            
                        </div>
                    </div>
                </div>
                
                <!-- Settings Content -->
                <div class="col-md-9">
                    <select class="form-select d-md-none mb-3" id="settings-tab-select">
                        <option value="global" selected>Global Settings</option>
                        <option value="auth-session">Authentication & Session</option>
                        <option value="email-smtp">Email / SMTP</option>
                        <option value="data-backup">Data & Backup</option>
                    </select>

                    <!-- Global Settings -->
                    <div id="global" class="card settings-card settings-tab-content mb-4" style="display: block;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title mb-1">Global Settings</h5>
                                <p class="text-muted mb-0 small">System-wide identity and defaults</p>
                            </div>
                            <button class="btn btn-primary" id="saveGlobalSettings">Save Changes</button>
                        </div>
                        <div class="card-body">
                            <form>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label" for="site_name">Site Name</label>
                                        <input type="text" class="form-control" id="site_name" value="<?= htmlspecialchars($settings['site_name'] ?? 'Campus Portal') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label" for="organization_name">Organization Name</label>
                                        <input type="text" class="form-control" id="organization_name" value="<?= htmlspecialchars($settings['organization_name'] ?? 'Your Institute') ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label" for="contact_email">Contact Email</label>
                                        <input type="email" class="form-control" id="contact_email" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label" for="timezone">Default Timezone</label>
                                        <select class="form-select" id="timezone">
                                            <option value="Asia/Manila" selected>Asia/Manila (Philippines)</option>
                                        </select>
                                        <small class="text-muted">Timezone is fixed to Manila, Philippines.</small>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Authentication & Session -->
                    <div id="auth-session" class="card settings-card settings-tab-content mb-4" style="display: none;">
                        <form id="sessionSettingsForm" class="card mb-0">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="card-title mb-1">Authentication & Session</h5>
                                    <p class="text-muted mb-0 small">Role-based session timeouts</p>
                                </div>
                                <button type="submit" class="btn btn-primary" id="saveAccountSecurity">Save Changes</button>
                            </div>
                            <div class="card-body">
                                <h6 class="mb-3">Session Settings</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="session_timeout_minutes" class="form-label">Global Session Timeout (minutes)</label>
                                        <input type="number" min="1" max="1440" step="1" class="form-control" id="session_timeout_minutes" value="<?= htmlspecialchars($settings['session_timeout_minutes'] ?? '30') ?>">
                                        <small class="text-muted">Applies when a role-specific timeout is not set.</small>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="session_timeout_admin" class="form-label">Admin Timeout (minutes)</label>
                                        <input type="number" min="1" max="1440" step="1" class="form-control" id="session_timeout_admin" value="<?= htmlspecialchars($settings['session_timeout_admin'] ?? ($settings['session_timeout_minutes'] ?? '30')) ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="session_timeout_faculty" class="form-label">Faculty Timeout (minutes)</label>
                                        <input type="number" min="1" max="1440" step="1" class="form-control" id="session_timeout_faculty" value="<?= htmlspecialchars($settings['session_timeout_faculty'] ?? ($settings['session_timeout_minutes'] ?? '30')) ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="session_timeout_student" class="form-label">Student Timeout (minutes)</label>
                                        <input type="number" min="1" max="1440" step="1" class="form-control" id="session_timeout_student" value="<?= htmlspecialchars($settings['session_timeout_student'] ?? ($settings['session_timeout_minutes'] ?? '30')) ?>">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Email / SMTP -->
                    <div id="email-smtp" class="card settings-card settings-tab-content mb-4" style="display: none;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title mb-1">Email / SMTP</h5>
                                <p class="text-muted mb-0 small">Outbound email configuration</p>
                            </div>
                            <button class="btn btn-primary" id="saveEmailSettings">Save Changes</button>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="smtp_host">SMTP Host</label>
                                    <input type="text" class="form-control" id="smtp_host" value="<?= htmlspecialchars($settings['smtp_host'] ?? ($emailConfig['smtp']['host'] ?? '')) ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="smtp_port">Port</label>
                                    <input type="number" class="form-control" id="smtp_port" value="<?= htmlspecialchars($settings['smtp_port'] ?? ($emailConfig['smtp']['port'] ?? '587')) ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="smtp_secure">Secure</label>
                                    <select class="form-select" id="smtp_secure">
                                        <option value="tls" <?= ((isset($settings['smtp_secure']) && $settings['smtp_secure'] === 'tls') || (!isset($settings['smtp_secure']) && (($emailConfig['smtp']['encryption'] ?? '') === 'tls'))) ? 'selected' : '' ?>>TLS</option>
                                        <option value="ssl" <?= ((isset($settings['smtp_secure']) && $settings['smtp_secure'] === 'ssl') || (!isset($settings['smtp_secure']) && (($emailConfig['smtp']['encryption'] ?? '') === 'ssl'))) ? 'selected' : '' ?>>SSL</option>
                                        <option value="none" <?= ((isset($settings['smtp_secure']) && $settings['smtp_secure'] === 'none') || (!isset($settings['smtp_secure']) && (($emailConfig['smtp']['encryption'] ?? '') === 'none'))) ? 'selected' : '' ?>>None</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="smtp_username">Username</label>
                                    <input type="text" class="form-control" id="smtp_username" value="<?= htmlspecialchars($settings['smtp_username'] ?? ($emailConfig['smtp']['username'] ?? '')) ?>">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="smtp_auth" <?= (!isset($settings['smtp_auth']) || $settings['smtp_auth'] === '1') ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="smtp_auth">Use SMTP Authentication</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="smtp_password">Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="smtp_password" value="<?= htmlspecialchars($settings['smtp_password'] ?? '') ?>" placeholder="Stored securely and not displayed." autocomplete="new-password" disabled>
                                        <button class="btn btn-outline-secondary d-none" type="button" id="toggleSmtpPassword" aria-label="View password"><i class="fas fa-eye"></i></button>
                                    </div>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="smtp_password_toggle">
                                        <label class="form-check-label" for="smtp_password_toggle">Change Password</label>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                    </div>

                    <!-- Data & Backup -->
                    <div id="data-backup" class="card settings-card settings-tab-content mb-4" style="display: none;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title mb-1">Data & Backup</h5>
                                <p class="text-muted mb-0 small">Backup scheduling and export options</p>
                            </div>
                            <button class="btn btn-hacker-green" id="btnRunManualBackup" type="button">
                                <i class="fas fa-file-export me-1"></i> Backup Now
                            </button>
                        </div>
                        <div class="card-body">
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="enable_auto_backup" <?= (!isset($settings['enable_auto_backup']) || $settings['enable_auto_backup'] === '1') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="enable_auto_backup">Enable automatic backups</label>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="backup_frequency">Backup Frequency</label>
                                    <select class="form-select" id="backup_frequency">
                                        <option value="daily" <?= (isset($settings['backup_frequency']) && $settings['backup_frequency'] === 'daily') ? 'selected' : '' ?>>Daily</option>
                                        <option value="weekly" <?= (isset($settings['backup_frequency']) && $settings['backup_frequency'] === 'weekly') ? 'selected' : '' ?>>Weekly</option>
                                        <option value="monthly" <?= (isset($settings['backup_frequency']) && $settings['backup_frequency'] === 'monthly') ? 'selected' : '' ?>>Monthly</option>
                                        <option value="yearly" <?= (isset($settings['backup_frequency']) && $settings['backup_frequency'] === 'yearly') ? 'selected' : '' ?>>Yearly</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="backup_format">Export Format</label>
                                    <select class="form-select" id="backup_format">
                                        <option value="sql" <?= (isset($settings['backup_format']) && $settings['backup_format'] === 'sql') ? 'selected' : '' ?>>SQL</option>
                                        <option value="csv" <?= (isset($settings['backup_format']) && $settings['backup_format'] === 'csv') ? 'selected' : '' ?>>CSV</option>
                                        <option value="json" <?= (isset($settings['backup_format']) && $settings['backup_format'] === 'json') ? 'selected' : '' ?>>JSON</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="backup_retention">Retention Period (Days)</label>
                                    <input type="number" class="form-control" id="backup_retention" min="0" value="<?= htmlspecialchars($settings['backup_retention'] ?? '30') ?>">
                                    <small class="text-muted">Set to 0 to keep forever</small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="annual_reset_date">Reset on (month & day)</label>
                                    <?php
                                        $defaultResetDate = '2026-01-01';
                                        $savedResetDate = $settings['annual_reset_date'] ?? $defaultResetDate;
                                    ?>
                                    <input type="date" class="form-control" id="annual_reset_date" value="<?= htmlspecialchars($savedResetDate) ?>">
                                    <small class="text-muted">Default: January 1 every year</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Last reset</label>
                                    <input type="text" class="form-control" id="annual_last_reset_at" value="<?= htmlspecialchars($settings['annual_last_reset_at'] ?? 'Never') ?>" readonly>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="annual_reset_enabled">Enable yearly data reset</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="annual_reset_enabled" <?= (isset($settings['annual_reset_enabled']) && $settings['annual_reset_enabled'] === '1') ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="annual_reset_enabled">Archive and reset data annually to free space</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3 d-flex align-items-start justify-content-end gap-2">
                                    <button class="btn btn-primary" id="btnSaveDataSettings" type="button">
                                        <i class="fas fa-save me-1"></i> Save Changes
                                    </button>
                                    <button class="btn btn-danger" id="runAnnualReset" type="button"><i class="fas fa-exclamation-triangle me-1"></i>Run Annual Reset Now</button>
                                </div>
                            </div>
                            
                            <!-- Existing Backups Section -->
                            <hr class="my-4">
                            <h6 class="mb-3"><i class="fas fa-history me-2"></i>Existing Backups</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" id="backupTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Filename</th>
                                            <th>Date</th>
                                            <th>Size</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="backupListBody">
                                        <tr><td colspan="4" class="text-center text-muted">Loading backups...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    

                    

                    

                    

                    

                    

                    

                    

                    
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
         <?php include $basePath . '/footer.php'; ?>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="/NewFolder/admin/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/admin/frontend/js/system_settings.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);
            if (params.get('saved') === '1') {
                Swal.fire({
                    icon: 'success',
                    title: 'Settings Saved',
                    text: 'Your settings have been updated.',
                    confirmButtonText: 'OK'
                });
                history.replaceState(null, '', window.location.pathname);
            }
        });
    </script>
    <script>
      window.SessionTimeoutConfig = {
        timeoutMinutes: <?php echo (int)($settings['session_timeout_admin'] ?? ($settings['session_timeout_minutes'] ?? 30)); ?>,
        warningSeconds: 60,
        pingUrl: '/NewFolder/admin/backend/api/session_ping.php',
        loginUrl: '/NewFolder/login?expired=1'
      };
      try { if (window.SessionTimeoutUpdate) { window.SessionTimeoutUpdate(window.SessionTimeoutConfig.timeoutMinutes); } } catch (e) {}
    </script>
  </body>

</html>
