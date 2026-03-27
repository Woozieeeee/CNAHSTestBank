<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Check auth
AuthMiddleware::requireRole(['admin', 'super_admin']);

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'profile'; 
$pageTitle = 'Public Profile';

// DB Connection
$database = new Database();
$pdo = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT first_name, middle_name, last_name, email, role, profile_picture, created_at FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$firstName = htmlspecialchars($user['first_name'] ?? '');
$middleName = htmlspecialchars($user['middle_name'] ?? '');
$lastName = htmlspecialchars($user['last_name'] ?? '');

// Format name as Last Name, First Name Middle Name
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
$adminAvatar = !empty($user['profile_picture']) ? $user['profile_picture'] : '/NewFolder/resources/img/default-avatar.png';
$hasProfilePicture = !empty($adminAvatar) && $adminAvatar !== '/NewFolder/resources/img/default-avatar.png';
$joinedDate = isset($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : 'N/A';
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
    <!-- Main CSS -->
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <style>
        .public-profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding-top: 2rem;
        }
        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .profile-header-bg {
            height: 150px;
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
        }
        .profile-avatar-container {
            margin-top: -75px;
            text-align: center;
        }
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            object-fit: cover;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            filter: grayscale(100%);
        }
        .profile-initials-public {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            font-weight: 700;
            margin: 0 auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .profile-info {
            text-align: center;
            padding: 1.5rem 2rem 3rem;
        }
        .profile-name {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .profile-role {
            display: inline-block;
            padding: 0.25rem 1rem;
            background-color: #e5e7eb;
            color: #374151;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        .profile-details {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 1rem;
        }
        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6b7280;
        }
        [data-bs-theme="dark"] .profile-card {
            background-color: #1f2937;
        }
        [data-bs-theme="dark"] .profile-name {
            color: #f3f4f6;
        }
        [data-bs-theme="dark"] .profile-avatar {
            border-color: #1f2937;
        }
        [data-bs-theme="dark"] .profile-role {
            background-color: #374151;
            color: #d1d5db;
        }
        [data-bs-theme="dark"] .detail-item {
            color: #9ca3af;
        }
    </style>
</head>
<body class="admin-portal d-flex flex-column min-vh-100">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content flex-grow-1" style="padding-top: 70px;">
        <div class="container-fluid">
            <div class="public-profile-container">
                <div class="profile-card">
                    <div class="profile-header-bg"></div>
                    
                    <div class="profile-avatar-container">
                        <?php if ($hasProfilePicture): ?>
                            <img src="<?= $adminAvatar ?>" alt="<?= $adminName ?>" class="profile-avatar">
                        <?php else: ?>
                            <div class="profile-initials-public">
                                <?= $adminInitials ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="profile-info">
                        <h1 class="profile-name"><?= $adminName ?></h1>
                        <span class="profile-role"><?= $adminRole ?></span>
                        
                        <div class="profile-details">
                            <div class="detail-item">
                                <i class="fas fa-envelope"></i>
                                <span><?= $adminEmail ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Joined <?= $joinedDate ?></span>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <a href="profile.php" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>