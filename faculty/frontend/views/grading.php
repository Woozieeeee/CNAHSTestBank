<?php
session_start(); // Start the session first before including any components

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'grading';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grading - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2/dist/css/select2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/daterangepicker/daterangepicker.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
</head>

<body class="faculty-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="content-header">
            <h1>Grading</h1>
            <p class="text-muted">Review and grade student exam submissions</p>
            <div class="d-flex justify-content-between align-items-center">
                <div class="input-group" style="max-width: 400px;">
                    <input type="text" id="search-submissions" class="form-control" placeholder="Search student or exam...">
                    <button id="search-btn" class="btn btn-outline-secondary">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <button class="btn btn-primary" id="batch-grade-btn">
                    <i class="fas fa-tasks me-1"></i> Batch Grading
                </button>
            </div>
        </div>

        <div class="content-body">
            <!-- Grading Overview -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Pending Grading</h6>
                                    <h3 class="mb-0" id="pending-grading-count">8</h3>
                                </div>
                                <div class="stat-icon bg-info-subtle text-info">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-clock text-info me-1"></i> Awaiting review
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Graded</h6>
                                    <h3 class="mb-0" id="graded-count">15</h3>
                                </div>
                                <div class="stat-icon bg-success-subtle text-success">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-check text-success me-1"></i> Completed
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Partially Graded</h6>
                                    <h3 class="mb-0" id="partial-graded-count">6</h3>
                                </div>
                                <div class="stat-icon bg-warning-subtle text-warning">
                                    <i class="fas fa-tasks"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-spinner text-warning me-1"></i> In progress
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Flagged</h6>
                                    <h3 class="mb-0" id="flagged-count">3</h3>
                                </div>
                                <div class="stat-icon bg-danger-subtle text-danger">
                                    <i class="fas fa-flag"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-exclamation-circle text-danger me-1"></i> Needs attention
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Filters</h5>
                    <button class="btn btn-sm btn-outline-secondary" id="clear-filters">
                        <i class="fas fa-times me-1"></i> Clear Filters
                    </button>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="filter-exam" class="form-label">Exam</label>
                            <select id="filter-exam" class="form-select select2">
                                <option value="">All Exams</option>
                                <!-- Will be populated dynamically -->
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="filter-subject" class="form-label">Subject</label>
                            <select id="filter-subject" class="form-select select2">
                                <option value="">All Subjects</option>
                                <!-- Will be populated dynamically -->
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="filter-status" class="form-label">Grading Status</label>
                            <select id="filter-status" class="form-select select2">
                                <option value="">All Statuses</option>
                                <option value="pending">Pending Grading</option>
                                <option value="partially_graded">Partially Graded</option>
                                <option value="graded">Graded</option>
                                <option value="flagged">Flagged</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="date-range" class="form-label">Date Range</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                                <input type="text" class="form-control" id="date-range" placeholder="Select date range">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="button" class="btn btn-primary" id="apply-filters">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submissions Table -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Student Submissions</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="select-all-submissions">
                                        </div>
                                    </th>
                                    <th>ID</th>
                                    <th>Student</th>
                                    <th>Exam</th>
                                    <th>Subject</th>
                                    <th>Submitted</th>
                                    <th>Auto-Graded</th>
                                    <th>Essay Questions</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="submissions-table-body">
                                <!-- Submissions will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-4 px-3 pb-3" id="grading-pagination-container">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-muted small">
                                Showing <span id="grading-showing-start">0</span> to <span id="grading-showing-end">0</span> of <span id="grading-total-records">0</span> records
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select class="form-select form-select-sm" id="grading-items-per-page" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                                    <option value="10">10 / page</option>
                                    <option value="20">20 / page</option>
                                    <option value="30">30 / page</option>
                                    <option value="50">50 / page</option>
                                </select>
                            </div>
                        </div>
                        <div class="pagination-toolbar d-flex align-items-center gap-2" id="grading-pagination-nav">
                            <button class="pagination-button" data-action="first" title="First Page">
                                <i class="fas fa-angle-double-left"></i>
                            </button>
                            <button class="pagination-button" data-action="prev" title="Previous Page">
                                <i class="fas fa-angle-left"></i>
                            </button>
                            <div class="pagination-pages d-flex gap-1 me-2" id="grading-pagination-pages">
                                <!-- Page chips populated dynamically -->
                            </div>
                            <button class="pagination-button" data-action="next" title="Next Page">
                                <i class="fas fa-angle-right"></i>
                            </button>
                            <button class="pagination-button" data-action="last" title="Last Page">
                                <i class="fas fa-angle-double-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Batch Actions -->
            <div class="card" id="batch-actions" style="display: none;">
                <div class="card-header">
                    <h5 class="card-title mb-0">Batch Actions</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <div class="d-flex align-items-center">
                            <div class="me-3"><i class="fas fa-info-circle fa-2x"></i></div>
                            <div>
                                <h5 class="alert-heading mb-1">Selected Items: <span id="selected-count">0</span></h5>
                                <p class="mb-0">Apply actions to all selected submissions at once.</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <button class="btn btn-success w-100" id="batch-grade-selected">
                                <i class="fas fa-check-circle me-1"></i> Grade Selected
                            </button>
                        </div>
                        <div class="col-md-4 mb-3">
                            <button class="btn btn-warning w-100" id="batch-flag-selected">
                                <i class="fas fa-flag me-1"></i> Flag Selected
                            </button>
                        </div>
                        <div class="col-md-4 mb-3">
                            <button class="btn btn-danger w-100" id="batch-export-selected">
                                <i class="fas fa-file-export me-1"></i> Export Selected
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Grade Submission Modal -->
    <div class="modal fade" id="modal-grade-submission" tabindex="-1" aria-labelledby="modal-grade-submission-label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-grade-submission-label">Grade Submission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="submission-details">
                    <!-- Submission details and grading form will be loaded dynamically -->
                </div>
                <div class="modal-footer justify-content-between">
                    <div class="d-flex align-items-center">
                        <input type="checkbox" id="flag-submission" class="d-none">
                        <button type="button" class="btn btn-outline-warning" id="flag-submission-btn">
                            <i class="fas fa-flag me-1"></i> Flag for Review
                        </button>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="save-grades-btn">Save Grades</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Batch Grade Modal -->
    <div class="modal fade" id="modal-batch-grade" tabindex="-1" aria-labelledby="modal-batch-grade-label" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-batch-grade-label">Batch Grading</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Warning:</strong> Batch grading will apply the same scores to all selected submissions for essay questions.
                    </div>
                    <form id="batch-grade-form">
                        <div id="batch-questions-container">
                            <!-- Questions will be loaded dynamically -->
                        </div>
                        <div class="mb-3">
                            <label for="batch-comments" class="form-label">General Comments</label>
                            <textarea class="form-control" id="batch-comments" rows="3" placeholder="Enter general comments for all submissions"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="apply-batch-grades">Apply Grades</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/node_modules/moment/min/moment.min.js"></script>
    <script src="/NewFolder/node_modules/daterangepicker/daterangepicker.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/faculty/frontend/js/notification.js"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/faculty/frontend/js/pagination.js"></script>
    <script src="/NewFolder/faculty/frontend/js/grading.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js"></script>
</body>

</html>