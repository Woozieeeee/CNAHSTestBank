<?php
// Enforce authentication and role (handles session start)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'dashboard';
// Asset helper for cache-busted URLs
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';

// Load database and fetch current user profile for accurate dashboard info
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
$profile = [];
try {
    $database = new Database();
    $pdo = $database->getConnection();
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch() ?: [];
    }
} catch (Throwable $e) {
    error_log('Student dashboard profile load failed: ' . $e->getMessage());
}

// Build display name
$sessionName = trim($_SESSION['full_name'] ?? ($_SESSION['user']['full_name'] ?? ($_SESSION['student_name'] ?? '')));
$fn = trim($profile['first_name'] ?? '');
$mn = trim($profile['middle_name'] ?? '');
$ln = trim($profile['last_name'] ?? '');
$computedFromProfile = '';
if ($ln !== '' && $fn !== '') {
    $computedFromProfile = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
} elseif ($ln !== '') {
    $computedFromProfile = $ln;
} elseif ($fn !== '' || $mn !== '') {
    $computedFromProfile = trim($fn . ($mn !== '' ? ' ' . $mn : ''));
} else {
    $computedFromProfile = trim($profile['full_name'] ?? '');
}
$displayName = $sessionName !== '' ? $sessionName : ($computedFromProfile !== '' ? $computedFromProfile : (trim($profile['username'] ?? '') !== '' ? trim($profile['username']) : 'Student User'));

// Keep sidebar/navbar in sync
if ($displayName !== '' && $displayName !== 'Student User') {
    $_SESSION['student_name'] = $displayName;
    $_SESSION['full_name'] = $displayName;
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Subjects</title>
    <link href="<?= asset_url('/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset_url('/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css?v=<?= filemtime('/NewFolder/student/frontend/css/main-content.css') ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    <style>
        .subject-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            overflow: hidden;
            height: 100%;
        }
        .subject-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        }
        .subject-header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 1.5rem;
            position: relative;
        }
        .subject-code {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 4px;
        }
        .subject-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.2;
        }
        .subject-body {
            padding: 1.5rem;
            background: var(--bs-body-bg);
            flex-grow: 1;
        }
        .subject-stat {
            display: flex;
            align-items: center;
            margin-bottom: 0.8rem;
            color: var(--bs-secondary-color);
        }
        .subject-stat i {
            width: 24px;
            text-align: center;
            margin-right: 10px;
            color: #10b981;
        }
        .subject-footer {
            padding: 1rem 1.5rem;
            background: var(--bs-body-bg);
            border-top: 1px solid var(--bs-border-color);
        }
        .instructor-avatar-card {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-left: 1rem;
            flex-shrink: 0;
            background-color: #f3f4f6;
        }
        .instructor-initials-card {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-left: 1rem;
            flex-shrink: 0;
            font-size: 1.1rem;
        }
    </style>
</head>

<body class="student-dashboard" data-recent-activity="off">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <div class="violation-hero dashboard-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="hero-text">
                    <h1>Subject Dashboard</h1>
                    <p class="lead">Welcome back, <?= htmlspecialchars($displayName) ?> — select a subject to view resources and exams</p>
                </div>
                <!-- Optional button for main dashboard, or remove if not needed -->
                <!-- <div class="hero-actions">
                    <a href="#" class="btn btn-outline-primary"><i class="fas fa-play me-2"></i>Practice</a>
                </div> -->
            </div>
        </div>

        <div class="content-body">
            <div id="loadingSubjects" class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Loading your subjects...</p>
            </div>
            
            <div id="subjectsGrid" class="row g-4 d-none">
                <!-- Subjects will be injected here -->
            </div>
            
            <div id="noSubjects" class="text-center py-5 d-none">
                <div class="mb-3">
                    <i class="fas fa-book-open fa-3x text-muted opacity-50"></i>
                </div>
                <h3>No Subjects Found</h3>
                <p class="text-muted">You are not currently enrolled in any subjects.</p>
            </div>
        </div>
    <?php include $basePath . '/footer.php'; ?>
    <?php include $basePath . '/chatbot.php'; ?>
    </main>

    <script src="<?= asset_url('/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/student/frontend/js/sidebar-common.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/student/frontend/js/notification.js') ?>"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadSubjects();
        });

        function getInitials(instructor) {
            if (!instructor) return '';
            // Follow system consistency: Last Name initial then First Name initial
            if (instructor.last_name && instructor.first_name) {
                return (instructor.last_name.charAt(0) + instructor.first_name.charAt(0)).toUpperCase();
            }
            // Fallback if separate fields aren't available
            if (instructor.name) {
                // Assumption: name is "First Last" or "First Middle Last"
                // But if we want Last First, we need to guess.
                // Let's stick to the reliable fields first.
                return instructor.name.substring(0, 2).toUpperCase();
            }
            return '??';
        }

        async function loadSubjects() {
            try {
                const response = await fetch('/NewFolder/student/backend/api/sections.php');
                const data = await response.json();
                
                const loading = document.getElementById('loadingSubjects');
                const grid = document.getElementById('subjectsGrid');
                const empty = document.getElementById('noSubjects');
                
                loading.classList.add('d-none');
                
                if (data.success && data.sections && data.sections.length > 0) {
                    grid.innerHTML = data.sections.map(section => {
                        let instructorHtml = '';
                        if (section.instructors && section.instructors.length > 0) {
                            const inst = section.instructors[0];
                            if (inst.avatar) {
                                instructorHtml = `<img src="${escapeHtml(inst.avatar)}" class="instructor-avatar-card" alt="Instructor" onerror="this.src='/NewFolder/resources/img/default-avatar.png'">`;
                            } else {
                                instructorHtml = `<div class="instructor-initials-card" title="${escapeHtml(inst.name)}">${getInitials(inst)}</div>`;
                            }
                        }

                        return `
                        <div class="col-md-6 col-lg-4">
                            <div class="card subject-card shadow-sm">
                                <div class="subject-header">
                                    <div class="subject-code">${escapeHtml(section.code)}</div>
                                    <h3 class="subject-title">${escapeHtml(section.subject || section.name)}</h3>
                                </div>
                                <div class="subject-body d-flex align-items-center justify-content-between">
                                    <div class="flex-grow-1">
                                        <div class="subject-stat">
                                            <i class="fas fa-users"></i>
                                            <span>Section: ${escapeHtml(section.name)}</span>
                                        </div>
                                        <div class="subject-stat">
                                            <i class="fas fa-chalkboard-teacher"></i>
                                            <span>${section.instructors && section.instructors.length ? section.instructors.map(i => i.name).join('; ') : 'No Instructor Assigned'}</span>
                                        </div>
                                    </div>
                                    ${instructorHtml}
                                </div>
                                <div class="subject-footer">
                                    <a href="/NewFolder/student/frontend/views/subject_details.php?section_id=${section.id}" class="btn btn-outline-success w-100 fw-bold">
                                        Open Subject <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    `}).join('');
                    grid.classList.remove('d-none');
                } else {
                    empty.classList.remove('d-none');
                }
            } catch (error) {
                console.error('Error loading subjects:', error);
                document.getElementById('loadingSubjects').innerHTML = '<p class="text-danger">Failed to load subjects. Please try again.</p>';
            }
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
