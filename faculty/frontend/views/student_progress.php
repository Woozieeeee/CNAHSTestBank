<?php
// Include auth middleware FIRST before any output
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'student_management';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
    
    <style>
        .progress-card {
            transition: transform 0.2s;
        }
        
        .progress-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .stat-card {
            border-radius: 10px;
            overflow: hidden;
            border: none;
        }
        
        .stat-card .card-body {
            padding: 1.5rem;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 1.5rem;
        }
        
        .progress-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
        }
        
        .progress-badge.excellent {
            background-color: rgba(25, 135, 84, 0.15);
            color: #198754;
        }
        
        .progress-badge.good {
            background-color: rgba(13, 110, 253, 0.15);
            color: #0d6efd;
        }
        
        .progress-badge.average {
            background-color: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .progress-badge.needs-improvement {
            background-color: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }
        
        .avatar-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #786dff 0%, #a88dff 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
        }
    </style>
</head>

<body class="faculty-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="hero-text">
                    <h1>Student Management</h1>
                    <p class="lead">Monitor performance, manage enrollments, and keep your class on track</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" data-action="export">
                        <i class="fas fa-download me-2"></i>Export Data
                    </button>
                    <button class="btn btn-outline-light" id="refresh-data-btn">
                        <i class="fas fa-sync me-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>
        
        <div class="content-body">
            <!-- Filter and Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="courseFilter" class="form-label">Course</label>
                            <select class="form-select select2" id="courseFilter">
                                <option value="">All Courses</option>
                                <!-- Will be populated dynamically -->
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="performanceFilter" class="form-label">Performance</label>
                            <select class="form-select select2" id="performanceFilter">
                                <option value="">All Performance Levels</option>
                                <option value="excellent">Excellent (90-100%)</option>
                                <option value="good">Good (80-89%)</option>
                                <option value="average">Average (70-79%)</option>
                                <option value="needs-improvement">Needs Improvement (<70%)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="studentSearch" class="form-label">Search Student</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="studentSearch" placeholder="Name or ID...">
                                <button class="btn btn-outline-secondary border-start-0" type="button" id="clearSearchBtn" style="display: none;">
                                    <i class="fas fa-times"></i>
                                </button>
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Class Performance Overview -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card bg-primary-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Class Average</h6>
                                    <h3 class="mb-0" id="class-average">--</h3>
                                    <small class="text-muted" id="class-average-detail">Loading...</small>
                                </div>
                                <div class="stat-icon bg-primary text-white">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card bg-success-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Passing Rate</h6>
                                    <h3 class="mb-0" id="passing-rate">--</h3>
                                    <small class="text-muted" id="passing-rate-detail">Loading...</small>
                                </div>
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card bg-warning-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">At-Risk Students</h6>
                                    <h3 class="mb-0" id="at-risk-count">--</h3>
                                    <small class="text-muted" id="at-risk-detail">Loading...</small>
                                </div>
                                <div class="stat-icon bg-warning text-white">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card bg-info-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Total Students</h6>
                                    <h3 class="mb-0" id="total-students">--</h3>
                                    <small class="text-muted" id="total-students-detail">Loading...</small>
                                </div>
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enrollment Management - Modern Design -->
            <div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);">
                <div class="card-body p-4">
                    <!-- Header -->
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h4 class="mb-1 fw-bold" style="color: #667eea;">
                                <i class="fas fa-user-graduate me-2"></i>Enrollment Management
                            </h4>
                            <p class="text-muted mb-0 small">Assign students to courses, manage faculty mappings, and keep enrollment status accurate.</p>
                        </div>
                        <button class="btn btn-primary btn-lg shadow-sm" id="enrollmentSaveBtn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 12px; padding: 12px 28px;">
                            <i class="fas fa-user-plus me-2"></i>Save Enrollment
                        </button>
                    </div>

                    <!-- Enrollment Form -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                                <i class="fas fa-user me-1"></i>Student
                            </label>
                            <select class="form-select shadow-sm" id="enrollmentStudentSelect" style="border-radius: 10px; border: 1px solid #e0e0e0; padding: 10px 14px;">
                                <option value="">Select student...</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                                <i class="fas fa-book me-1"></i>Course
                            </label>
                            <select class="form-select shadow-sm" id="enrollmentCourseSelect" style="border-radius: 10px; border: 1px solid #e0e0e0; padding: 10px 14px;">
                                <option value="">Select course...</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-lg-2">
                            <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                                <i class="fas fa-layer-group me-1"></i>Section
                            </label>
                            <input type="text" class="form-control shadow-sm" id="enrollmentSectionInput" placeholder="e.g. A1" style="border-radius: 10px; border: 1px solid #e0e0e0; padding: 10px 14px;">
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                                <i class="fas fa-chalkboard-teacher me-1"></i>Faculty
                            </label>
                            <select class="form-select shadow-sm" id="enrollmentFacultySelect" style="border-radius: 10px; border: 1px solid #e0e0e0; padding: 10px 14px;">
                                <option value="">Select faculty...</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                                <i class="fas fa-toggle-on me-1"></i>Status
                            </label>
                            <select class="form-select shadow-sm" id="enrollmentStatusSelect" style="border-radius: 10px; border: 1px solid #e0e0e0; padding: 10px 14px;">
                                <option value="active" selected>Active</option>
                                <option value="completed">Completed</option>
                                <option value="dropped">Dropped</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-lg-9">
                            <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                                <i class="fas fa-sticky-note me-1"></i>Notes
                            </label>
                            <input type="text" class="form-control shadow-sm" id="enrollmentNotesInput" placeholder="Optional notes or identifiers" style="border-radius: 10px; border: 1px solid #e0e0e0; padding: 10px 14px;">
                        </div>
                    </div>

                    <!-- Info Banner -->
                    <div class="alert alert-info border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%); border-radius: 12px;">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle fa-2x me-3" style="color: #0c5460;"></i>
                            <div>
                                <strong>Note:</strong> Enrollment records sync with <code>student_courses</code> table. 
                                Changes take effect immediately and will be visible in "By Your Teacher" resource filtering.
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Section -->
                    <div class="row g-3">
                        <!-- Recent Enrollments -->
                        <div class="col-lg-6">
                            <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; background: #ffffff;">
                                <div class="card-body">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <h6 class="mb-0 fw-bold text-uppercase" style="color: #667eea; font-size: 0.85rem; letter-spacing: 0.5px;">
                                            <i class="fas fa-clock me-2"></i>Recent Enrollments
                                        </h6>
                                        <span class="badge bg-primary" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px;">Live</span>
                                    </div>
                                    <div id="recentEnrollments" class="mt-3" style="max-height: 200px; overflow-y: auto;">
                                        <div class="d-flex align-items-center gap-3 text-muted py-3">
                                            <div class="spinner-border spinner-border-sm" role="status" style="color: #667eea;"></div>
                                            <span>Loading recent records...</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Enrollment Actions -->
                        <div class="col-lg-6">
                            <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; background: #ffffff;">
                                <div class="card-body">
                                    <h6 class="mb-3 fw-bold text-uppercase" style="color: #667eea; font-size: 0.85rem; letter-spacing: 0.5px;">
                                        <i class="fas fa-tasks me-2"></i>Enrollment Actions
                                    </h6>
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-outline-primary text-start" id="enrollmentRequestBtn" style="border-radius: 10px; border: 2px solid #667eea; color: #667eea; padding: 12px 16px; font-weight: 500; transition: all 0.3s ease;">
                                            <i class="fas fa-inbox me-2"></i>Review Enrollment Requests
                                            <span class="badge bg-danger float-end" style="border-radius: 8px;">0</span>
                                        </button>
                                        <button class="btn btn-outline-secondary text-start" id="enrollmentHistoryBtn" style="border-radius: 10px; border: 2px solid #6c757d; padding: 12px 16px; font-weight: 500; transition: all 0.3s ease;">
                                            <i class="fas fa-history me-2"></i>View Enrollment History
                                        </button>
                                        <button class="btn btn-outline-danger text-start" id="enrollmentBulkDropBtn" style="border-radius: 10px; border: 2px solid #dc3545; padding: 12px 16px; font-weight: 500; transition: all 0.3s ease;">
                                            <i class="fas fa-user-slash me-2"></i>Bulk Update Status
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <style>
                /* Modern Enrollment Section Styles */
                #enrollmentSaveBtn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4) !important;
                    transition: all 0.3s ease;
                }
                
                #enrollmentStudentSelect:focus,
                #enrollmentCourseSelect:focus,
                #enrollmentSectionInput:focus,
                #enrollmentFacultySelect:focus,
                #enrollmentStatusSelect:focus,
                #enrollmentNotesInput:focus {
                    border-color: #667eea !important;
                    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
                    outline: none;
                }
                
                #enrollmentRequestBtn:hover {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white !important;
                    border-color: #667eea !important;
                }
                
                #enrollmentHistoryBtn:hover {
                    background: #6c757d;
                    color: white !important;
                    border-color: #6c757d !important;
                }
                
                #enrollmentBulkDropBtn:hover {
                    background: #dc3545;
                    color: white !important;
                    border-color: #dc3545 !important;
                }
                
                /* Scrollbar Styling */
                #recentEnrollments::-webkit-scrollbar {
                    width: 6px;
                }
                
                #recentEnrollments::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 10px;
                }
                
                #recentEnrollments::-webkit-scrollbar-thumb {
                    background: #667eea;
                    border-radius: 10px;
                }
                
                #recentEnrollments::-webkit-scrollbar-thumb:hover {
                    background: #764ba2;
                }
            </style>

            <!-- Performance Trend Chart -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Class Performance Trend</h5>
                            <div>
                                <select class="form-select form-select-sm" id="chartTimeRange">
                                    <option value="semester">Current Semester</option>
                                    <option value="year">Academic Year</option>
                                    <option value="all">All Time</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="performanceChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Performance Distribution</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="distributionChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Progress Table -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Student Progress</h5>
                    <div>
                        <button class="btn btn-sm btn-outline-primary me-2" data-action="export">
                            <i class="fas fa-download me-1"></i> Export Data
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="Swal.fire({title: 'Coming Soon', text: 'Progress report emails will be available soon', icon: 'info'})">
                            <i class="fas fa-envelope me-1"></i> Send Progress Reports
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>ID</th>
                                    <th>Course</th>
                                    <th>Average Score</th>
                                    <th>Attendance</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="students-table-body">
                                <!-- Students will be loaded dynamically -->
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="text-muted mt-2">Loading student data...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-muted small">
                                Showing <span id="students-pagination-info" class="fw-semibold">0 - 0 of 0</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select class="form-select form-select-sm" id="students-items-per-page" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                                    <option value="10">10 / page</option>
                                    <option value="20">20 / page</option>
                                    <option value="30">30 / page</option>
                                    <option value="50">50 / page</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="pagination-toolbar d-flex align-items-center gap-2" id="students-pagination-nav">
                            <button class="pagination-button" data-action="first" title="First Page">
                                <i class="fas fa-angle-double-left"></i>
                            </button>
                            <button class="pagination-button" data-action="prev" title="Previous Page">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <div class="pagination-pages d-flex gap-1 me-2" id="students-pagination-pages">
                                <!-- Page chips populated dynamically -->
                            </div>
                            <button class="pagination-button" data-action="next" title="Next Page">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                            <button class="pagination-button" data-action="last" title="Last Page">
                                <i class="fas fa-angle-double-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>

    <?php include $basePath . '/footer.php'; ?>

    <!-- JavaScript Dependencies -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/pagination.js"></script>
    
    <!-- Student Progress Management -->
    <script src="/NewFolder/faculty/frontend/js/student_progress.js"></script>
    <script src="/NewFolder/faculty/frontend/js/enrollment_management.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js"></script>
</body>

</html>