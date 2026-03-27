<?php
session_start();

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'violations';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Violation Reports - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/chart.js/dist/Chart.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2/dist/css/select2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
    
    <style>
        .violation-card {
            transition: transform 0.2s;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .violation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .violation-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
        }
        
        .violation-badge.critical {
            background-color: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }
        
        .violation-badge.major {
            background-color: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .violation-badge.minor {
            background-color: rgba(13, 110, 253, 0.15);
            color: #0d6efd;
        }
        
        .timeline {
            position: relative;
            padding-left: 3rem;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 1.5rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -1.5rem;
            top: 0;
            height: 100%;
            width: 2px;
            background-color: #dee2e6;
        }
        
        .timeline-item::after {
            content: '';
            position: absolute;
            left: -1.75rem;
            top: 0.25rem;
            height: 1rem;
            width: 1rem;
            border-radius: 50%;
            background-color: #0d6efd;
            border: 2px solid #fff;
        }
        
        .timeline-item:last-child::before {
            height: 0;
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
        <div class="content-header">
            <h1>Violation Reports</h1>
            <p class="text-muted">Monitor and manage student violations and academic integrity issues</p>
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
                                <option value="nursing101">Nursing 101</option>
                                <option value="anatomy202">Anatomy 202</option>
                                <option value="pharmacology301">Pharmacology 301</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="violationTypeFilter" class="form-label">Violation Type</label>
                            <select class="form-select select2" id="violationTypeFilter">
                                <option value="">All Types</option>
                                <option value="cheating">Cheating</option>
                                <option value="plagiarism">Plagiarism</option>
                                <option value="unauthorized_collaboration">Unauthorized Collaboration</option>
                                <option value="impersonation">Impersonation</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="severityFilter" class="form-label">Severity</label>
                            <select class="form-select select2" id="severityFilter">
                                <option value="">All Severities</option>
                                <option value="critical">Critical</option>
                                <option value="major">Major</option>
                                <option value="minor">Minor</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="studentSearch" class="form-label">Search Student</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="studentSearch" placeholder="Name or ID...">
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Violation Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card violation-card bg-danger-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Total Violations</h6>
                                    <h3 class="mb-0">24</h3>
                                    <small class="text-danger"><i class="fas fa-arrow-up"></i> 3 new this month</small>
                                </div>
                                <div class="stat-icon bg-danger text-white">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card violation-card bg-warning-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Pending Reviews</h6>
                                    <h3 class="mb-0">8</h3>
                                    <small class="text-warning">Requires attention</small>
                                </div>
                                <div class="stat-icon bg-warning text-white">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card violation-card bg-info-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Resolved Cases</h6>
                                    <h3 class="mb-0">16</h3>
                                    <small class="text-info">67% resolution rate</small>
                                </div>
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card violation-card bg-success-subtle h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted mb-1">Average Response Time</h6>
                                    <h3 class="mb-0">48h</h3>
                                    <small class="text-success"><i class="fas fa-arrow-down"></i> 12h improvement</small>
                                </div>
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-stopwatch"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Violations Table -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Violations</h5>
                    <div>
                        <button class="btn btn-sm btn-outline-primary me-2">
                            <i class="fas fa-download me-1"></i> Export Report
                        </button>
                        <button class="btn btn-sm btn-primary">
                            <i class="fas fa-plus me-1"></i> Report Violation
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Violation Type</th>
                                    <th>Date</th>
                                    <th>Severity</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Violation 1 -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://placehold.co/40x40" class="rounded-circle me-2" alt="Student">
                                            <div>
                                                <h6 class="mb-0">John Smith</h6>
                                                <small class="text-muted">ID: S-12345</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Nursing 101</td>
                                    <td>Cheating</td>
                                    <td>2024-02-15</td>
                                    <td><span class="violation-badge critical">Critical</span></td>
                                    <td><span class="badge bg-warning">Under Review</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary me-1" onclick="viewViolationDetails('V-001')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-success" onclick="updateViolationStatus('V-001')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- Violation 2 -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://placehold.co/40x40" class="rounded-circle me-2" alt="Student">
                                            <div>
                                                <h6 class="mb-0">Emily Johnson</h6>
                                                <small class="text-muted">ID: S-12346</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Anatomy 202</td>
                                    <td>Plagiarism</td>
                                    <td>2024-02-14</td>
                                    <td><span class="violation-badge major">Major</span></td>
                                    <td><span class="badge bg-success">Resolved</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewViolationDetails('V-002')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- Violation 3 -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://placehold.co/40x40" class="rounded-circle me-2" alt="Student">
                                            <div>
                                                <h6 class="mb-0">Michael Brown</h6>
                                                <small class="text-muted">ID: S-12347</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Pharmacology 301</td>
                                    <td>Unauthorized Collaboration</td>
                                    <td>2024-02-13</td>
                                    <td><span class="violation-badge minor">Minor</span></td>
                                    <td><span class="badge bg-danger">Pending</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary me-1" onclick="viewViolationDetails('V-003')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-success" onclick="updateViolationStatus('V-003')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination Toolbar -->
                    <div class="d-flex justify-content-between align-items-center mt-4 px-3 pb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-muted small">
                                Showing <span id="showing-start">0</span> to <span id="showing-end">0</span> of <span id="total-records">0</span> records
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select class="form-select form-select-sm" id="items-per-page" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                                    <option value="10">10 / page</option>
                                    <option value="20">20 / page</option>
                                    <option value="30">30 / page</option>
                                    <option value="50">50 / page</option>
                                </select>
                            </div>
                        </div>
                        <div class="pagination-toolbar d-flex align-items-center gap-2" id="pagination-nav">
                            <button class="pagination-button" data-action="first" title="First Page">
                                <i class="fas fa-angle-double-left"></i>
                            </button>
                            <button class="pagination-button" data-action="prev" title="Previous Page">
                                <i class="fas fa-angle-left"></i>
                            </button>
                            <div class="pagination-pages d-flex gap-1 me-2" id="pagination">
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

        </div>
    </main>

    <!-- JavaScript Dependencies -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/Chart.min.js"></script>
    <script src="/NewFolder/node_modules/select2/dist/js/select2.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap-5'
            });
        });
        
        // Function to view violation details
        function viewViolationDetails(violationId) {
            Swal.fire({
                title: 'Violation Details',
                text: `Viewing details for violation ID: ${violationId}`,
                icon: 'info',
                confirmButtonText: 'Close'
            });
        }
        
        // Function to update violation status
        function updateViolationStatus(violationId) {
            Swal.fire({
                title: 'Update Status',
                text: 'Are you sure you want to mark this violation as resolved?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, resolve it',
                cancelButtonText: 'No, cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire(
                        'Resolved!',
                        'The violation has been marked as resolved.',
                        'success'
                    );
                }
            });
        }
    </script>
</body>

</html>