<?php
// admin/frontend/views/profile.php

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Check auth
AuthMiddleware::requireRole(['admin', 'super_admin']);

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'profile';
$pageTitle = 'Profile Settings';

// DB Connection
$database = new Database();
$pdo = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT first_name, middle_name, last_name, email, role, profile_picture FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$firstName = htmlspecialchars($user['first_name'] ?? '');
$middleName = htmlspecialchars($user['middle_name'] ?? '');
$lastName = htmlspecialchars($user['last_name'] ?? '');

// Format name as Last Name, First Name Middle Name (matching sidebar logic)
$adminName = '';
if ($lastName !== '' && $firstName !== '') {
    $adminName = $lastName . ', ' . $firstName . ($middleName !== '' ? ' ' . $middleName : '');
} else {
    $adminName = trim($firstName . ($middleName !== '' ? ' ' . $middleName . ' ' : ' ') . $lastName);
}

// Generate initials for fallback
$adminInitials = strtoupper(substr($lastName, 0, 1) . substr($firstName, 0, 1));

$adminEmail = htmlspecialchars($user['email'] ?? '');
$adminRole = ucfirst($user['role'] ?? 'Admin');
// Use project default avatar path
$adminAvatar = !empty($user['profile_picture']) ? $user['profile_picture'] : '/NewFolder/resources/img/default-avatar.png';
$hasProfilePicture = !empty($adminAvatar) && $adminAvatar !== '/NewFolder/resources/img/default-avatar.png';
$roleDisplay = $adminRole;

// Check for success message
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Admin Portal</title>
    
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
    
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <style>
        /* Custom styles to match the screenshot specific elements */
        .profile-picture-upload {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 2rem;
        }
        
        .profile-preview-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .file-upload-btn {
            background-color: #374151;
            color: white;
            padding: 8px 16px;
            border-radius: 4px 0 0 4px;
            cursor: pointer;
            border: 1px solid #4b5563;
            font-weight: 500;
        }
        
        .file-name-display {
            background-color: #1f2937;
            color: #9ca3af;
            padding: 8px 16px;
            border-radius: 0 4px 4px 0;
            border: 1px solid #4b5563;
            border-left: none;
            min-width: 200px;
        }
    </style>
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
                    <i class="fas fa-user-cog"></i>
                </div>
                <div class="hero-text">
                    <h1 class="mb-0">Profile Settings</h1>
                    <p class="lead mt-2">Manage your personal details and account security</p>
                </div>
                <div class="hero-actions d-flex align-items-center">
                    <button class="btn btn-secondary rounded-pill px-4 me-2" onclick="document.getElementById('updateProfileForm').submit()">
                        <i class="fas fa-save me-2"></i>Save Changes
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
                        <div class="account-link-card active-card">
                            <div class="flex-shrink-0">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: linear-gradient(135deg, #4b5563 0%, #374151 100%);">
                                    <i class="fas fa-user text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1 account-link-title">Profile Settings</h6>
                                <p class="mb-0 text-muted small">Manage your personal details</p>
                            </div>
                            <i class="fas fa-check-circle text-secondary"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <a href="/NewFolder/admin/frontend/views/preferences" class="text-decoration-none">
                            <div class="account-link-card">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: linear-gradient(135deg, #4b5563 0%, #374151 100%);">
                                        <i class="fas fa-cog text-white"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-1 account-link-title">Portal Preferences</h6>
                                    <p class="mb-0 text-muted small">Notifications & themes</p>
                                </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <?php if ($status === 'success'): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                Profile updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <div class="row fade-in" style="animation-delay: 0.1s;">
                <!-- Sidebar Navigation -->
                <div class="col-lg-3 col-md-4 mb-4">
                    <div class="card settings-card">
                        <div class="card-body text-center py-4">
                            <div class="profile-image-container">
                                <?php if ($hasProfilePicture): ?>
                                    <img src="<?= $adminAvatar ?>" alt="Profile Image" class="profile-image-settings" id="sidebarAvatar">
                                <?php else: ?>
                                    <div class="profile-initials-settings" id="sidebarInitials">
                                        <?= $adminInitials ?>
                                    </div>
                                <?php endif; ?>
                                <div class="profile-image-edit" onclick="document.getElementById('profile_picture_file').click()">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                            <h5 class="mb-1 text-white"><?= $adminName ?></h5>
                            <p class="text-muted mb-3"><?= $roleDisplay ?></p>
                            <a href="public_profile.php" class="btn btn-sm btn-view-profile w-100">View Public Profile</a>
                        </div>
                        <hr class="my-0">
                        <div class="card-body p-0">
                            <div class="text-uppercase text-muted fw-bold px-3 py-2 small">PROFILE</div>
                            <a href="#personal" class="settings-nav-link active" data-section="personal">
                                <i class="fas fa-id-card"></i> Personal Information
                            </a>
                            <a href="#security" class="settings-nav-link" data-section="security">
                                <i class="fas fa-shield-alt"></i> Account Security
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Main Content Area -->
                <div class="col-lg-9 col-md-8">
                    <!-- Mobile Dropdown -->
                    <div class="d-md-none mb-3">
                        <select class="form-select shadow-sm" id="settings-tab-select">
                            <option value="personal">Personal Information</option>
                            <option value="security">Account Security</option>
                        </select>
                    </div>

                    <!-- Button-Style Tabs (Tablet/Mobile) -->
                    <div class="mb-4 d-none d-md-block d-lg-none">
                        <div class="settings-button-tabs">
                            <button class="settings-button-tab active" data-tab="personal">
                                <i class="fas fa-id-card"></i> Personal
                            </button>
                            <button class="settings-button-tab" data-tab="security">
                                <i class="fas fa-shield-alt"></i> Security
                            </button>
                        </div>
                    </div>

                    <!-- Personal Information Tab -->
                    <div id="personal" class="settings-tab-content">
                        <div class="settings-card">
                            <div class="settings-card-header">
                                <div class="d-flex align-items-center">
                                    <div class="settings-section-icon">
                                        <i class="fas fa-id-card"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h5 class="mb-0">Basic Information</h5>
                                        <p class="text-muted mb-0 small">Manage your personal details and contact information</p>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <form id="updateProfileForm" method="POST" action="../../backend/update_profile_backend.php" enctype="multipart/form-data" class="needs-validation" novalidate>
                                    <?= csrf_field() ?>
                                    
                                    <div class="mb-4">
                                        <label class="form-label fw-bold mb-3">Profile Picture</label>
                                        <div class="profile-picture-upload">
                                            <div style="width: 100px; height: 100px; position: relative;">
                                                <?php if ($hasProfilePicture): ?>
                                                    <img src="<?= $adminAvatar ?>" alt="Profile Preview" class="profile-preview-large" id="profileImagePreview">
                                                    <div class="profile-initials-settings d-none" id="profileInitialsPreview" style="font-size: 2.5rem; position: absolute; top: 0; left: 0;">
                                                        <?= $adminInitials ?>
                                                    </div>
                                                <?php else: ?>
                                                    <img src="" alt="Profile Preview" class="profile-preview-large d-none" id="profileImagePreview">
                                                    <div class="profile-initials-settings d-flex" id="profileInitialsPreview" style="font-size: 2.5rem; position: absolute; top: 0; left: 0;">
                                                        <?= $adminInitials ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="file-upload-wrapper">
                                                <label for="profile_picture_file" class="file-upload-btn">Choose File</label>
                                                <span class="file-name-display" id="fileNameDisplay">No file chosen</span>
                                                <input type="file" id="profile_picture_file" name="profile_picture_file" accept="image/*" class="d-none" onchange="previewImage(this); document.getElementById('fileNameDisplay').textContent = this.files[0] ? this.files[0].name : 'No file chosen';">
                                            </div>
                                        </div>
                                        <div class="form-text mt-2">Recommended: Square image, at least 200x200px. Max size: 2MB</div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label text-uppercase text-muted fw-bold small">First Name *</label>
                                            <input type="text" class="form-control form-control-lg" name="first_name" value="<?= $firstName ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-uppercase text-muted fw-bold small">Middle Name</label>
                                            <input type="text" class="form-control form-control-lg" name="middle_name" value="<?= $middleName ?>" placeholder="">
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label text-uppercase text-muted fw-bold small">Last Name *</label>
                                            <input type="text" class="form-control form-control-lg" name="last_name" value="<?= $lastName ?>" required>
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label text-uppercase text-muted fw-bold small">Email Address *</label>
                                            <input type="email" class="form-control form-control-lg" name="email" value="<?= $adminEmail ?>" required>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Security Tab -->
                    <div id="security" class="settings-tab-content" style="display: none;">
                        <div class="settings-card">
                            <div class="settings-card-header">
                                <div class="d-flex align-items-center">
                                    <div class="settings-section-icon">
                                        <i class="fas fa-shield-alt"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h5 class="mb-0">Account Security</h5>
                                        <p class="text-muted mb-0 small">Manage your password and security settings</p>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <form id="changePasswordForm" method="POST" action="../../backend/change_password_backend.php" class="needs-validation" novalidate>
                                    <?= csrf_field() ?>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Current Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" name="current_password" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                                <input type="password" class="form-control" name="new_password" required minlength="8">
                                            </div>
                                            <div class="form-text">Minimum 8 characters</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Confirm New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                                                <input type="password" class="form-control" name="confirm_password" required>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary px-4">
                                                <i class="fas fa-shield-alt me-2"></i>Update Password
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/admin/frontend/js/profile.js"></script>
</body>
</html>
