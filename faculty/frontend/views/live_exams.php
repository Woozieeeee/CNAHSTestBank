<?php
session_start(); // Start the session first before including any components

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'live_exams';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Exams - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2/dist/css/select2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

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
            <h1>Live Exam Monitoring</h1>
            <p class="text-muted">Monitor and manage ongoing examinations in real-time</p>
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <button id="refresh-live-data" class="btn btn-outline-primary me-2">
                        <i class="fas fa-sync-alt me-1"></i> Refresh Data
                    </button>
                    <span class="text-muted" id="last-update">Last updated: Just now</span>
                </div>
                <button class="btn btn-primary" id="start-new-exam-btn" data-bs-toggle="modal" data-bs-target="#modal-start-exam">
                    <i class="fas fa-play me-1"></i> Start New Exam
                </button>
            </div>
        </div>

        <div class="content-body">
            <!-- Live Exams Dashboard -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Active Exams</h6>
                                    <h3 class="mb-0" id="active-exams-count">2</h3>
                                </div>
                                <div class="stat-icon bg-success-subtle text-success">
                                    <i class="fas fa-play-circle"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-arrow-up text-success me-1"></i> Started in the last hour
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Starting Soon</h6>
                                    <h3 class="mb-0" id="upcoming-exams-count">3</h3>
                                </div>
                                <div class="stat-icon bg-warning-subtle text-warning">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-calendar text-warning me-1"></i> Within the next 24 hours
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Active Students</h6>
                                    <h3 class="mb-0" id="active-students-count">42</h3>
                                </div>
                                <div class="stat-icon bg-info-subtle text-info">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-users text-info me-1"></i> Currently taking exams
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Potential Violations</h6>
                                    <h3 class="mb-0" id="violations-count">5</h3>
                                </div>
                                <div class="stat-icon bg-danger-subtle text-danger">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-flag text-danger me-1"></i> Require attention
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live Monitoring Chart -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Real-time Student Activity</h5>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-secondary" id="view-15m">15m</button>
                        <button class="btn btn-sm btn-outline-secondary active" id="view-1h">1h</button>
                        <button class="btn btn-sm btn-outline-secondary" id="view-all">All</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 250px;">
                        <canvas id="liveExamChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Currently Running Exams -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Currently Running Exams</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Exam ID</th>
                                    <th>Title</th>
                                    <th>Subject</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                    <th>Duration</th>
                                    <th>Students</th>
                                    <th>Progress</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="active-exams-table">
                                <!-- Data will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Upcoming Exams -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Upcoming Exams</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Exam ID</th>
                                    <th>Title</th>
                                    <th>Subject</th>
                                    <th>Scheduled Start</th>
                                    <th>Duration</th>
                                    <th>Students</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="upcoming-exams-table">
                                <!-- Data will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Activities</h5>
                </div>
                <div class="card-body">
                    <ul class="timeline list-unstyled" id="live-activity-timeline">
                        <!-- Activities will be loaded dynamically -->
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Start Exam Modal -->
    <div class="modal fade" id="modal-start-exam" tabindex="-1" aria-labelledby="modal-start-exam-label" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-start-exam-label">Start Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="start-exam-form">
                        <div class="mb-3">
                            <label for="select-exam" class="form-label">Select Exam</label>
                            <select class="form-select select2" id="select-exam">
                                <option value="">Select an exam to start...</option>
                                <!-- Options will be loaded dynamically -->
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="additional-time" class="form-label">Additional Time (minutes)</label>
                            <input type="number" class="form-control" id="additional-time" value="0" min="0">
                            <div class="form-text">Extra time to add to the original exam duration</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Start Options</label>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="notify-students" checked>
                                <label class="form-check-label" for="notify-students">Notify students</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="allow-late-submissions">
                                <label class="form-check-label" for="allow-late-submissions">Allow late submissions</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="access-code" class="form-label">Access Code (Optional)</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="access-code" placeholder="Leave blank to auto-generate">
                                <button class="btn btn-outline-secondary" type="button" id="generate-code">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                            <div class="form-text">Students will need this code to access the exam</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="start-exam-btn">Start Exam</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Monitor Exam Modal -->
    <div class="modal fade" id="modal-monitor-exam" tabindex="-1" aria-labelledby="modal-monitor-exam-label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-monitor-exam-label">Exam Monitoring</h5>
                    <div class="ms-auto me-3">
                        <div class="btn-group" role="group" aria-label="View Mode">
                            <button type="button" class="btn btn-outline-secondary active" id="view-mode-list" title="List View">
                                <i class="fas fa-list"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="view-mode-grid" title="Grid View">
                                <i class="fas fa-th-large"></i>
                            </button>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="monitor-exam-content">
                    <!-- List View -->
                    <div id="view-container-list">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th style="width: 25%">Progress</th>
                                        <th>Time Spent</th>
                                        <th>Answers</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="student-progress-table">
                                    <!-- Data loaded dynamically -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Grid View -->
                    <div id="view-container-grid" class="d-none">
                        <div class="row g-3" id="student-progress-grid">
                            <!-- Data loaded dynamically -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-outline-danger" id="end-exam-btn">End Exam</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/select2/dist/js/select2.full.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/moment/min/moment.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/notification.js"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/faculty/frontend/js/live_exams.js"></script>
</body>

</html> 