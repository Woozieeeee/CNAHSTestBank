<?php
/**
 * Student Profile Settings
 * Comprehensive profile management for students
 */

// CRITICAL: Do NOT start session here - let auth_middleware handle it
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

// Enforce student role (middleware already started correct session)
AuthMiddleware::requireRole('student');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'profile';
$pageTitle = 'Profile Settings';

// Load database and fetch current user profile
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
$profile = [];
try {
    $database = new Database();
    $pdo = $database->getConnection();
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    error_log('Profile page load failed: ' . $e->getMessage());
}

// Build display name
$displayName = 'Student User';
if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    $fn = trim($_SESSION['user']['first_name'] ?? '');
    $mn = trim($_SESSION['user']['middle_name'] ?? '');
    $ln = trim($_SESSION['user']['last_name'] ?? '');
    if ($ln !== '' && $fn !== '') {
        $displayName = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
    } elseif ($ln !== '') {
        $displayName = $ln;
    } elseif ($fn !== '' || $mn !== '') {
        $displayName = trim($fn . ($mn !== '' ? ' ' . $mn : ''));
    } elseif (!empty($_SESSION['user']['full_name'])) {
        $displayName = $_SESSION['user']['full_name'];
    }
}
$email = $_SESSION['user']['email'] ?? '';
$username = $_SESSION['user']['username'] ?? '';
$idNumber = isset($_SESSION['user']['id_number']) ? trim((string)$_SESSION['user']['id_number']) : '';
$course = $_SESSION['user']['course'] ?? '';
$yearLevel = $_SESSION['user']['year_level'] ?? '';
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Main CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
    <!-- Hero Header CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <!-- Settings CSS (includes button tabs and sidebar) -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/settings.css?v=<?php echo time(); ?>">
    <!-- Profile Settings CSS -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/profile-settings.css?v=<?php echo time(); ?>">
    
    <meta name="color-scheme" content="light dark">
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
        const CSRF_TOKEN = '<?php echo generate_csrf_token(); ?>';
    </script>
    
</head>
<body class="student-portal">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="settings-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="hero-text">
                    <h1>Profile Settings</h1>
                    <p class="lead">Manage your student information and account preferences</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" onclick="document.getElementById('personalInfoForm')?.dispatchEvent(new Event('submit', {cancelable: true, bubbles: true}))">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                    <button class="btn btn-outline-light" onclick="location.reload()">
                        <i class="fas fa-undo me-2"></i>Cancel
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Account Settings Navigation -->
            <div class="account-card-container p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="account-section-title">
                        <i class="fas fa-user-circle me-2"></i>ACCOUNT
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="account-link-card active-card">
                            <div class="icon-box me-3">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <h6 class="mb-1 fw-bold text-dark">Profile Settings</h6>
                                <p class="mb-0 text-muted small">Manage your details</p>
                            </div>
                            <div class="ms-auto">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <a href="/NewFolder/student/frontend/views/settings.php" class="text-decoration-none">
                            <div class="account-link-card">
                                <div class="icon-box me-3">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark">Portal Preferences</h6>
                                    <p class="mb-0 text-muted small">Notifications & themes</p>
                                </div>
                                <div class="ms-auto">
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Settings Layout with Sidebar -->
            <div class="row">
                <!-- Sidebar Navigation -->
                <div class="col-lg-3 col-md-4 mb-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="settings-sidebar-header">
                                <i class="fas fa-user-circle me-2"></i>
                                <span>PROFILE</span>
                            </div>
                            <nav class="settings-sidebar-nav">
                                <a href="#personal" class="settings-sidebar-link active" data-section="personal">
                                    <i class="fas fa-user"></i>
                                    <span>Personal Information</span>
                                </a>
                                <a href="#account" class="settings-sidebar-link" data-section="account">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Account Security</span>
                                </a>
                                <a href="#academic" class="settings-sidebar-link" data-section="academic">
                                    <i class="fas fa-graduation-cap"></i>
                                    <span>Academic Profile</span>
                                </a>
                            </nav>
                        </div>
                    </div>
                </div>

                <!-- Main Content Area -->
                <div class="col-lg-9 col-md-8">
                    <!-- Tab Content -->
                    <div class="profile-content">
                <!-- Personal Information Tab -->
                <div class="tab-panel active" id="personal-tab">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                            <div>
                                <h5 class="mb-1 fw-bold"><i class="fas fa-id-card text-success me-2"></i>Basic Information</h5>
                                <p class="text-muted small mb-0">Manage your personal details and contact information</p>
                            </div>
                            <button type="button" class="btn btn-success" id="savePersonalInfo">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <form id="personalInfoForm">
                                <!-- Profile Picture Section -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Profile Picture</label>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="profile-picture-preview position-relative">
                                            <?php 
                                            // Check if user has a profile picture
                                            $hasProfilePicture = !empty($profile['profile_picture']);
                                            if ($hasProfilePicture): 
                                            ?>
                                                <img src="<?php echo htmlspecialchars($profile['profile_picture']); ?>" alt="Profile Picture" id="profilePicturePreview" class="rounded-circle">
                                            <?php else: 
                                                // Generate initials from name (Last Name, First Name format)
                                                $firstName = $profile['first_name'] ?? '';
                                                $lastName = $profile['last_name'] ?? '';
                                                $initials = '';
                                                if ($lastName) $initials .= strtoupper(substr($lastName, 0, 1));
                                                if ($firstName) $initials .= strtoupper(substr($firstName, 0, 1));
                                                if (empty($initials)) $initials = 'U'; // Default to 'U' for User
                                            ?>
                                                <div id="profilePicturePreview" class="rounded-circle profile-initials">
                                                    <?php echo $initials; ?>
                                                </div>
                                            <?php endif; ?>
                                            <div id="profileInitials" class="rounded-circle d-none profile-initials">
                                                <?php echo $initials ?? 'U'; ?>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex gap-2 align-items-center mb-2">
                                                <input type="file" class="form-control" id="profilePicture" accept="image/*">
                                                <?php if ($hasProfilePicture): ?>
                                                    <button type="button" class="btn btn-outline-danger" id="removeProfilePicture" title="Remove Profile Picture">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">Recommended: Square image, at least 200x200px. Max size: 2MB</small>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <!-- Name Fields -->
                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label for="firstName" class="form-label">First Name *</label>
                                        <input type="text" class="form-control" id="firstName" name="firstName" required value="<?php echo htmlspecialchars($profile['first_name'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="middleName" class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" id="middleName" name="middleName" value="<?php echo htmlspecialchars($profile['middle_name'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="lastName" class="form-label">Last Name *</label>
                                        <input type="text" class="form-control" id="lastName" name="lastName" required value="<?php echo htmlspecialchars($profile['last_name'] ?? ''); ?>">
                                    </div>
                                </div>

                                <!-- Contact Information -->
                                <div class="row g-3 mb-3">
                                    <div class="col-12">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" class="form-control" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Account Security Tab -->
                <div class="tab-panel" id="account-tab">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                            <div>
                                <h5 class="mb-1 fw-bold"><i class="fas fa-shield-alt text-success me-2"></i>Password & Security</h5>
                                <p class="text-muted small mb-0">Manage your password and security settings</p>
                            </div>
                            <button type="button" class="btn btn-success" id="savePasswordBtn">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <form id="passwordForm">
                                <div class="form-group">
                                    <label for="currentPassword">Current Password *</label>
                                    <input type="password" class="form-control" id="currentPassword" required>
                                </div>

                                <div class="form-group">
                                    <label for="newPassword">New Password *</label>
                                    <input type="password" class="form-control" id="newPassword" required>
                                    <div class="password-strength" id="passwordStrength">
                                        <div class="strength-bar"></div>
                                        <span class="strength-text">Password strength: <strong>-</strong></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="confirmPassword">Confirm New Password *</label>
                                    <input type="password" class="form-control" id="confirmPassword" required>
                                </div>

                                <div class="password-requirements">
                                    <h6>Password Requirements:</h6>
                                    <ul>
                                        <li id="req-length"><i class="fas fa-circle"></i> At least 8 characters</li>
                                        <li id="req-uppercase"><i class="fas fa-circle"></i> One uppercase letter</li>
                                        <li id="req-lowercase"><i class="fas fa-circle"></i> One lowercase letter</li>
                                        <li id="req-number"><i class="fas fa-circle"></i> One number</li>
                                        <li id="req-special"><i class="fas fa-circle"></i> One special character</li>
                                    </ul>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Academic Profile Tab -->
                <div class="tab-panel" id="academic-tab">
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark">Academic Information</h5>
                                    <p class="text-muted small mb-0">Your student profile and academic details</p>
                                </div>
                            </div>
                            <!-- Read-only for now, but keeping button for consistency/future use -->
                            <!-- <button type="button" class="btn btn-success" id="saveAcademicBtn">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button> -->
                        </div>
                        <div class="settings-card-body">
                            <form id="academicForm">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="studentId" class="form-label">Student ID</label>
                                        <input type="text" class="form-control bg-light" id="studentId" readonly value="<?php echo htmlspecialchars($idNumber); ?>">
                                        <small class="text-muted">This is your unique student identifier</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="course" class="form-label">Course / Program</label>
                                        <input type="text" class="form-control bg-light" id="course" readonly value="<?php echo htmlspecialchars($course); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="yearLevel" class="form-label">Year Level</label>
                                        <input type="text" class="form-control bg-light" id="yearLevel" readonly value="<?php echo htmlspecialchars($yearLevel); ?>">
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Enrolled Courses -->
                    <div class="settings-card mt-4">
                        <div class="settings-card-header">
                            <div class="d-flex align-items-center">
                                <div class="settings-section-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark">Enrolled Courses</h5>
                                    <p class="text-muted small mb-0">Courses you are currently enrolled in</p>
                                </div>
                            </div>
                        </div>
                        <div class="settings-card-body">
                            <div id="coursesLoading" class="text-center py-4">
                                <div class="spinner-border text-success" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2">Loading courses...</p>
                            </div>
                            <div id="coursesContent" style="display: none;">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Course Code</th>
                                                <th>Course Name</th>
                                                <th>Instructor</th>
                                            </tr>
                                        </thead>
                                        <tbody id="coursesTableBody">
                                            <!-- Populated by JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div id="coursesEmpty" style="display: none;" class="text-center py-4 text-muted">
                                <i class="fas fa-book-open fa-3x mb-3 opacity-50"></i>
                                <p>No courses enrolled yet</p>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </main>

    <?php include $basePath . '/footer.php'; ?>

    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/student/frontend/js/profile-settings.js?v=<?php echo time(); ?>"></script>
</body>
</html>
