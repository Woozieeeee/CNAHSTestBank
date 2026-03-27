<?php
/**
 * Faculty Section Dashboard
 * Requires: Faculty role authentication
 * Session: admin_session
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'section_dashboard';

// Get Section ID
$sectionId = $_GET['section_id'] ?? null;

if (!$sectionId) {
    header('Location: /NewFolder/faculty/frontend/views/dashboard.php');
    exit;
}

// Fetch Section Details (We'll do this client-side for simplicity/consistency, or could do server-side)
// For now, let's use the layout and fetch via JS.
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Section Dashboard - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css?v=<?php echo time(); ?>">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>

    <style>
        /* Unused legacy styles removed */
        .action-card {
            border: 1px solid var(--bs-border-color);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.2s ease;
            height: 100%;
            cursor: pointer;
            background: var(--bs-body-bg);
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
            border-color: var(--bs-primary);
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .bg-soft-primary { background-color: rgba(13, 110, 253, 0.1); color: #0d6efd; }
        .bg-soft-success { background-color: rgba(25, 135, 84, 0.1); color: #198754; }
        .bg-soft-info { background-color: rgba(13, 202, 240, 0.1); color: #0dcaf0; }
        .bg-soft-warning { background-color: rgba(255, 193, 7, 0.1); color: #ffc107; }

        .back-link {
            text-decoration: none;
            color: var(--bs-secondary);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        .back-link:hover {
            color: var(--bs-primary);
        }
    </style>
</head>

<body class="faculty-dashboard">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <div class="container-fluid">
            
            <!-- Loading State -->
            <div id="loadingState" class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>

            <!-- Main Content -->
            <div id="sectionContent" class="d-none">
                <!-- Header -->
                <div class="violation-hero dashboard-hero mb-4" id="sectionHeader">
                    <div class="hero-content">
                        <div class="hero-icon">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div class="hero-text">
                            <h1 class="fw-bold mb-1" id="sectionName">Loading...</h1>
                            <div class="lead d-flex align-items-center gap-2">
                                <span class="badge bg-white text-dark bg-opacity-25 backdrop-blur" id="sectionCode">...</span>
                                <span id="sectionStudentCount" class="fs-6 opacity-75"><i class="fas fa-users me-1"></i> ... Students</span>
                            </div>
                        </div>
                        <div class="hero-actions ms-auto">
                            <!-- Back button removed as it is now in the sidebar -->
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Left Column: Quick Actions -->
                    <div class="col-lg-9">
                        <div class="card shadow-sm h-100 section-modules-card">
                            <div class="card-header bg-transparent border-0 pt-4 pb-2">
                                <h5 class="fw-bold mb-0">Section Modules</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="ps-4 py-3" style="width: 250px;">Module</th>
                                                <th class="py-3">Description</th>
                                                <th class="text-end pe-4 py-3" style="width: 100px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Students -->
                                            <tr style="cursor: pointer;" onclick="navigateTo('students_management.php')">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="action-icon-small bg-soft-success rounded p-2">
                                                            <i class="fas fa-users text-success"></i>
                                                        </div>
                                                        <span class="fw-bold">Students</span>
                                                    </div>
                                                </td>
                                                <td class="text-muted py-3">Manage enrolled students, view progress, and track attendance.</td>
                                                <td class="text-end pe-4 py-3">
                                                    <i class="fas fa-chevron-right text-muted"></i>
                                                </td>
                                            </tr>

                                            <!-- Resources -->
                                            <tr style="cursor: pointer;" onclick="navigateTo('resources.php')">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="action-icon-small bg-soft-primary rounded p-2">
                                                            <i class="fas fa-folder-open text-primary"></i>
                                                        </div>
                                                        <span class="fw-bold">Resources</span>
                                                    </div>
                                                </td>
                                                <td class="text-muted py-3">Upload and manage course materials, PDFs, and videos.</td>
                                                <td class="text-end pe-4 py-3">
                                                    <i class="fas fa-chevron-right text-muted"></i>
                                                </td>
                                            </tr>

                                            <!-- Exams -->
                                            <tr style="cursor: pointer;" onclick="navigateTo('exams.php')">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="action-icon-small bg-soft-info rounded p-2">
                                                            <i class="fas fa-edit text-info"></i>
                                                        </div>
                                                        <span class="fw-bold">Exams</span>
                                                    </div>
                                                </td>
                                                <td class="text-muted py-3">Create, schedule, and grade exams for this section.</td>
                                                <td class="text-end pe-4 py-3">
                                                    <i class="fas fa-chevron-right text-muted"></i>
                                                </td>
                                            </tr>

                                            <!-- Questions -->
                                            <tr style="cursor: pointer;" onclick="navigateTo('question_bank.php')">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="action-icon-small bg-soft-warning rounded p-2">
                                                            <i class="fas fa-question-circle text-warning"></i>
                                                        </div>
                                                        <span class="fw-bold">Questions</span>
                                                    </div>
                                                </td>
                                                <td class="text-muted py-3">Manage question bank and bank categorization for this section.</td>
                                                <td class="text-end pe-4 py-3">
                                                    <i class="fas fa-chevron-right text-muted"></i>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Quick Stats -->
                    <div class="col-lg-3">
                        <div class="card shadow-sm h-100 quick-stats-card">
                            <div class="card-header bg-transparent border-0 pt-4 pb-2">
                                <h5 class="fw-bold mb-0">Quick Stats</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-borderless align-middle mb-0">
                                        <tbody>
                                            <tr>
                                                <td class="text-muted ps-0 py-3">Active Students</td>
                                                <td class="text-end fw-bold fs-5 py-3" id="statStudents">--</td>
                                            </tr>
                                            <tr class="border-top border-light">
                                                <td class="text-muted ps-0 py-3">Resources</td>
                                                <td class="text-end fw-bold fs-5 py-3" id="statResources">--</td>
                                            </tr>
                                            <tr class="border-top border-light">
                                                <td class="text-muted ps-0 py-3">Questions</td>
                                                <td class="text-end fw-bold fs-5 py-3" id="statQuestions">--</td>
                                            </tr>
                                            <tr class="border-top border-light">
                                                <td class="text-muted ps-0 py-3">Active Exams</td>
                                                <td class="text-end fw-bold fs-5 py-3" id="statExams">--</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include $basePath . '/footer.php'; ?>
    <?php include $basePath . '/chatbot.php'; ?>

    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js?v=<?php echo time(); ?>"></script>
    <script>
        const SECTION_ID = '<?php echo $sectionId; ?>';
        
        document.addEventListener('DOMContentLoaded', loadSectionDetails);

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

        async function loadSectionDetails() {
            try {
                // Reuse the all sections API and filter client side for now (simplest given current API)
                // Ideally, backend should have get_section_details.php?id=...
                const response = await fetch(`/NewFolder/faculty/backend/api/sections.php?v=${new Date().getTime()}`);
                const data = await response.json();

                if (data.success && data.sections) {
                    const section = data.sections.find(s => s.id == SECTION_ID);
                    
                    if (section) {
                        renderSection(section);
                    } else {
                        alert('Section not found');
                        window.location.href = 'dashboard.php';
                    }
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function renderSection(section) {
            document.getElementById('loadingState').classList.add('d-none');
            document.getElementById('sectionContent').classList.remove('d-none');

            // Apply Header Color
            const color = getColorForSection(section.id);
            document.getElementById('sectionHeader').style.backgroundColor = color;

            // Text
            document.getElementById('sectionName').textContent = section.name;
            document.getElementById('sectionCode').textContent = section.code || '';
            document.getElementById('sectionStudentCount').innerHTML = `<i class="fas fa-users me-1"></i> ${section.student_count || 0} Students`;
            
            // Stats
            document.getElementById('statStudents').textContent = section.student_count || 0;
            document.getElementById('statResources').textContent = section.resource_count || 0;
            document.getElementById('statQuestions').textContent = section.question_count || 0;
            document.getElementById('statExams').textContent = section.active_exams || 0;
        }

        function navigateTo(page) {
            window.location.href = `/NewFolder/faculty/frontend/views/${page}?section_id=${SECTION_ID}`;
        }
    </script>
</body>
</html>
