<?php
// Session handled by auth_middleware

// Enforce authentication and role
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'subjects'; // Keep 'subjects' active in sidebar
// Asset helper for cache-busted URLs
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';

$sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;

if ($sectionId <= 0) {
    header('Location: /NewFolder/student/frontend/views/dashboard.php');
    exit;
}

// Load database and fetch current user profile
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Dashboard | Student Portal</title>
    <link href="<?= asset_url('/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset_url('/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('/NewFolder/student/frontend/css/main-content.css') ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="<?= asset_url('/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css') ?>" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="student-dashboard" data-recent-activity="off">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <div class="violation-hero dashboard-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="hero-text">
                    <h1 id="sectionSubject" class="mb-0">Loading...</h1>
                    <div class="lead opacity-75" id="sectionName">Please wait...</div>
                </div>
                <div class="hero-actions">
                    <a href="/NewFolder/student/frontend/views/exams.php?section_id=<?= $sectionId ?>" class="btn btn-outline-primary">
                        <i class="fas fa-play me-2"></i>Practice
                    </a>
                </div>
            </div>
        </div>

        <div class="container-fluid p-0">

            <!-- Modules List -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card module-card shadow-sm">
                        <div class="card-header bg-transparent py-3">
                            <h5 class="mb-0 fw-bold">Subject Modules</h5>
                        </div>
                        <div class="list-group list-group-flush">
                            <a href="/NewFolder/student/frontend/views/resources.php?section_id=<?= $sectionId ?>&type=all" class="module-item d-flex align-items-center text-decoration-none text-body p-3 border-bottom">
                                <div class="module-icon resources flex-shrink-0">
                                    <i class="fas fa-folder-open"></i>
                                </div>
                                <div class="module-content flex-grow-1 ms-3">
                                    <h5 class="module-title mb-1">Resources</h5>
                                    <p class="module-desc text-muted mb-0 small">Access course materials, PDFs, videos, and lecture notes.</p>
                                </div>
                                <i class="fas fa-chevron-right text-muted ms-3"></i>
                            </a>

                            <a href="/NewFolder/student/frontend/views/exams.php?section_id=<?= $sectionId ?>" class="module-item d-flex align-items-center text-decoration-none text-body p-3 border-bottom">
                                <div class="module-icon exams flex-shrink-0">
                                    <i class="fas fa-file-signature"></i>
                                </div>
                                <div class="module-content flex-grow-1 ms-3">
                                    <h5 class="module-title mb-1">Exams</h5>
                                    <p class="module-desc text-muted mb-0 small">Take assigned exams, quizzes, and view upcoming schedules.</p>
                                </div>
                                <i class="fas fa-chevron-right text-muted ms-3"></i>
                            </a>
                            
                            <a href="/NewFolder/student/frontend/views/my_progress.php?section_id=<?= $sectionId ?>" class="module-item d-flex align-items-center text-decoration-none text-body p-3">
                                <div class="module-icon progress flex-shrink-0">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="module-content flex-grow-1 ms-3">
                                    <h5 class="module-title mb-1">My Progress</h5>
                                    <p class="module-desc text-muted mb-0 small">Track your performance, grades, and attendance for this subject.</p>
                                </div>
                                <i class="fas fa-chevron-right text-muted ms-3"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats Sidebar -->
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header bg-white py-3 border-bottom-0">
                            <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-chart-pie me-2"></i>Overview</h5>
                        </div>
                        <div class="card-body pt-0">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom-dashed">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-square bg-primary-subtle text-primary rounded-3 me-3 p-2">
                                            <i class="fas fa-file-contract"></i>
                                        </div>
                                        <div>
                                            <span class="d-block fw-medium">Active Exams</span>
                                            <small class="text-muted">Available now</small>
                                        </div>
                                    </div>
                                    <span class="badge bg-primary rounded-pill fs-6" id="statActiveExams">-</span>
                                </div>

                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom-dashed">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-square bg-success-subtle text-success rounded-3 me-3 p-2">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                        <div>
                                            <span class="d-block fw-medium">Completed</span>
                                            <small class="text-muted">Finished exams</small>
                                        </div>
                                    </div>
                                    <span class="fw-bold text-dark" id="statCompletedExams">-</span>
                                </div>

                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom-dashed">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-square bg-info-subtle text-info rounded-3 me-3 p-2">
                                            <i class="fas fa-folder-open"></i>
                                        </div>
                                        <div>
                                            <span class="d-block fw-medium">Resources</span>
                                            <small class="text-muted">Study materials</small>
                                        </div>
                                    </div>
                                    <span class="fw-bold text-dark" id="statResources">-</span>
                                </div>

                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-square bg-warning-subtle text-warning rounded-3 me-3 p-2">
                                            <i class="fas fa-graduation-cap"></i>
                                        </div>
                                        <div>
                                            <span class="d-block fw-medium">Avg. Grade</span>
                                            <small class="text-muted">Performance</small>
                                        </div>
                                    </div>
                                    <span class="badge bg-warning text-dark rounded-pill fs-6" id="statAvgGrade">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php include $basePath . '/footer.php'; ?>
    <?php 
    $currentPageValue = 'section';
    $currentPageName = 'Subject Details';
    include $basePath . '/chatbot.php'; 
    ?>
    </main>

    <script src="<?= asset_url('/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/student/frontend/js/sidebar-common.js') ?>"></script>
    
    <script>
        const sectionId = <?= $sectionId ?>;
        
        document.addEventListener('DOMContentLoaded', function() {
            loadSectionDetails();
        });

        async function loadSectionDetails() {
            try {
                // Fetch all sections and find the current one
                // This is slightly inefficient but reuses existing API
                const response = await fetch('/NewFolder/student/backend/api/sections.php');
                const data = await response.json();
                
                if (data.success && data.sections) {
                    const section = data.sections.find(s => s.id == sectionId);
                    
                    if (section) {
                        document.getElementById('sectionSubject').textContent = section.subject || section.name;
                        
                        // Update Chatbot Context
                        if (window.chatbotContext) {
                            window.chatbotContext.pageName = section.subject || section.name;
                        }
                        
                        // Display Faculty Name instead of Section Name
                        let facultyText = 'Instructor: TBA';
                        if (section.instructors && section.instructors.length > 0) {
                            // Format: Firstname Lastname
                            facultyText = section.instructors.map(i => `${i.first_name} ${i.last_name}`).join(', ');
                        }
                        document.getElementById('sectionName').textContent = facultyText;
                        
                        // Load Quick Stats
                        loadQuickStats();
                    } else {
                        // Section not found or not accessible
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Section Not Found',
                                text: 'The requested section could not be found or you do not have access.',
                                confirmButtonText: 'Go to Dashboard'
                            }).then(() => {
                                window.location.href = 'dashboard.php';
                            });
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading section details:', error);
            }
        }

        async function loadQuickStats() {
            try {
                const response = await fetch(`/NewFolder/student/backend/api/section_stats.php?section_id=${sectionId}`);
                const data = await response.json();

                if (data.success && data.stats) {
                    document.getElementById('statActiveExams').textContent = data.stats.active_exams;
                    document.getElementById('statCompletedExams').textContent = data.stats.completed_exams;
                    document.getElementById('statResources').textContent = data.stats.resources;
                    document.getElementById('statAvgGrade').textContent = data.stats.average_grade;
                }
            } catch (error) {
                console.error('Error loading section stats:', error);
            }
        }
    </script>
</body>
</html>
