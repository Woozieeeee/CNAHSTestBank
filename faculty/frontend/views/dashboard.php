<?php
/**
 * Faculty Dashboard - Course Cards View
 * Requires: Faculty role authentication
 * Session: admin_session
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'dashboard';

// User Info
$facultyName = $_SESSION['full_name'] ?? 'Faculty Member';
if (empty($facultyName) && !empty($_SESSION['user'])) {
    $fn = $_SESSION['user']['first_name'] ?? '';
    $ln = $_SESSION['user']['last_name'] ?? '';
    $facultyName = trim("$fn $ln");
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Sections - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css?v=<?php echo time(); ?>">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>

    <style>
        /* Card Grid Styles */
        .section-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            padding: 1rem 0;
        }

        .course-card {
            border: 2px solid #0ea163;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            background: var(--bs-body-bg);
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        [data-bs-theme='dark'] .faculty-dashboard .course-card,
        [data-bs-theme='dark'] .faculty-dashboard .course-card * {
            color: #ffffff !important;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .course-header {
            padding: 1.5rem;
            color: white;
            position: relative;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .course-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .course-code {
            font-size: 0.9rem;
            opacity: 0.9;
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            display: inline-block;
            width: fit-content;
        }

        .course-body {
            padding: 1.5rem;
            flex-grow: 1;
        }

        .course-stat {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }

        .course-stat i {
            width: 24px;
            text-align: center;
            margin-right: 0.75rem;
        }

        .course-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--bs-border-color);
            background: var(--bs-tertiary-bg);
            display: flex;
            justify-content: flex-end;
        }

        /* Loading State */
        .loading-skeleton {
            background-color: #e0e0e0;
            animation: pulse 1.5s infinite ease-in-out;
            border-radius: 4px;
        }

        @keyframes pulse {
            0% { opacity: 0.6; }
            50% { opacity: 1; }
            100% { opacity: 0.6; }
        }
    </style>
</head>

<body class="faculty-dashboard">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <div class="container-fluid">
            <!-- Hero Section -->
            <div class="violation-hero dashboard-hero mb-4" style="background-color: #6f42c1;">
                <div class="hero-content">
                    <div class="hero-icon">
                        <i class="fas fa-th-large"></i>
                    </div>
                    <div class="hero-text">
                        <h1 class="mb-1 fw-bold">Section Dashboard</h1>
                        <p class="lead mb-0">Select a section to manage students, resources, questions, and exams</p>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div id="sectionsContainer" class="section-grid">
                <!-- Loading State -->
                <div class="course-card">
                    <div class="course-header bg-secondary" style="opacity: 0.1"></div>
                    <div class="course-body">
                        <div class="loading-skeleton mb-3" style="height: 20px; width: 80%"></div>
                        <div class="loading-skeleton" style="height: 16px; width: 60%"></div>
                    </div>
                </div>
            </div>

            <!-- Empty State (Hidden by default) -->
            <div id="emptyState" class="text-center py-5 d-none">
                <div class="mb-3">
                    <i class="fas fa-chalkboard fa-4x text-muted opacity-25"></i>
                </div>
                <h4 class="text-muted">No Sections Assigned</h4>
                <p class="text-muted">You haven't been assigned to any sections yet.</p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>
    <?php include $basePath . '/chatbot.php'; ?>

    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js?v=<?php echo time(); ?>"></script>

    <script>
        document.addEventListener('DOMContentLoaded', loadSections);

        const solidColors = [
            '#4e73df', // Blue
            '#1cc88a', // Green
            '#36b9cc', // Cyan
            '#f6c23e', // Yellow
            '#e74a3b', // Red
            '#6f42c1', // Purple
            '#fd7e14', // Orange
            '#20c9a6', // Teal
            '#5a5c69', // Gray
            '#00573f', // Dark Green
            '#d63384', // Pink
            '#0d6efd'  // Bootstrap Blue
        ];

        function getColorForSection(id) {
            const str = String(id || '');
            let hash = 0;
            for (let i = 0; i < str.length; i++) {
                hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
            }
            return solidColors[hash % solidColors.length];
        }

        async function loadSections() {
            const container = document.getElementById('sectionsContainer');
            const emptyState = document.getElementById('emptyState');
            
            try {
                const response = await fetch(`/NewFolder/faculty/backend/api/sections.php?v=${new Date().getTime()}`);
                const data = await response.json();

                if (data.success && data.sections && data.sections.length > 0) {
                    container.innerHTML = data.sections.map(section => {
                        const color = getColorForSection(section.id);
                        return `
                            <div class="course-card" onclick="window.location.href='/NewFolder/faculty/frontend/views/section_dashboard.php?section_id=${section.id}'">
                                <div class="course-header" style="background-color: ${color}">
                                    <div class="course-code">${section.code || 'No Code'}</div>
                                    <div class="course-title">${section.name}</div>
                                </div>
                                <div class="course-body">
                                    <div class="course-stat">
                                        <i class="fas fa-users"></i>
                                        <span>${section.student_count || 0} Students</span>
                                    </div>
                                    <div class="course-stat">
                                        <i class="fas fa-folder"></i>
                                        <span>${section.resource_count || 0} Resources</span>
                                    </div>
                                    <div class="course-stat">
                                        <i class="fas fa-question-circle"></i>
                                        <span>${section.question_count || 0} Questions</span>
                                    </div>
                                    <div class="course-stat">
                                        <i class="fas fa-clock"></i>
                                        <span>Active Exams: ${section.active_exams || 0}</span>
                                    </div>
                                </div>
                                <div class="course-footer">
                                    <button class="btn btn-sm btn-outline-primary w-100">
                                        Manage Section <i class="fas fa-arrow-right ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    container.classList.add('d-none');
                    emptyState.classList.remove('d-none');
                }
            } catch (error) {
                console.error('Error loading sections:', error);
                container.innerHTML = '<div class="alert alert-danger">Failed to load sections. Please try again.</div>';
            }
        }
    </script>
</body>
</html>
