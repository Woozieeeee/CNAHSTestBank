<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);
// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'violation_history';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Violation History - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <style>
        .violation-filters {
            background: var(--bs-light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid var(--bs-border-color);
        }
        
        .statistics-card {
            border-radius: 10px;
            transition: all 0.3s;
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .statistics-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .violation-badge {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
            border-radius: 4px;
        }
        
        .violation-badge.low {
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
        }
        
        .violation-badge.medium {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }
        
        .violation-badge.high {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        
        .violation-badge.critical {
            background-color: rgba(108, 117, 125, 0.1);
            color: #dc3545;
            font-weight: bold;
        }
        
        .violation-table th, 
        .violation-table td {
            vertical-align: middle;
        }
        
        .evidence-thumbnail {
            width: 60px;
            height: 40px;
            object-fit: cover;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .timeline-item {
            padding-left: 2rem;
            position: relative;
            padding-bottom: 1.5rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 0.75rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: var(--bs-border-color);
        }
        
        .timeline-item::after {
            content: '';
            position: absolute;
            left: 0.5rem;
            top: 0.25rem;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background-color: #dc3545;
            border: 2px solid #fff;
        }
        
        .timeline-item:last-child {
            padding-bottom: 0;
        }
        
        .timeline-item:last-child::before {
            display: none;
        }
        
        .timeline-date {
            font-size: 0.875rem;
            color: var(--bs-secondary);
            margin-bottom: 0.25rem;
        }
        
        .timeline-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .timeline-description {
            font-size: 0.9rem;
            color: var(--bs-secondary);
        }
        
        [data-bs-theme="dark"] .violation-filters {
            background: var(--bs-dark);
            border-color: var(--bs-dark-border-subtle);
        }
        
        [data-bs-theme="dark"] .timeline-item::after {
            border-color: var(--bs-dark);
        }

        /* Remove redundant tab styles that are now in main-content.css */
    </style>
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="admin-dashboard">
    <!-- Include navbar and sidebar before any HTML output -->
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>
    <!-- Main Content -->
    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="hero-text">
                    <h1>Violation History</h1>
                    <p class="lead">Track and manage exam violations and integrity issues.</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#violationExportModal">
                        <i class="fas fa-download me-2"></i>Export Records
                    </button>
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#violationCreateModal">
                        <i class="fas fa-plus me-2"></i>Add Record
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <div class="tab-container-wrapper mb-3" style="margin-top: -2.25rem;">
                <div class="tab-container" role="tablist" style="background: rgba(55, 65, 81, 0.25); border-radius: 999px; padding: 0.35rem 0.5rem; gap: 0.5rem;">
                    <div class="tab active" data-tab="all">All Violations</div>
                    <div class="tab" data-tab="pending">Pending Review</div>
                    <div class="tab" data-tab="resolved">Resolved</div>
                    <div class="tab" data-tab="reports">Analytics</div>
                </div>
            </div>
            
            <!-- Quick Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card statistics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Total Violations</h6>
                                    <h3 class="mb-0">247</h3>
                                </div>
                                <div class="rounded bg-danger bg-opacity-10 p-3">
                                    <i class="fas fa-exclamation-triangle text-danger"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-calendar me-1"></i> Last 30 days
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card statistics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Pending Review</h6>
                                    <h3 class="mb-0">18</h3>
                                </div>
                                <div class="rounded bg-warning bg-opacity-10 p-3">
                                    <i class="fas fa-clock text-warning"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-arrow-up text-danger me-1"></i> 12% from last month
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card statistics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Resolved Cases</h6>
                                    <h3 class="mb-0">192</h3>
                                </div>
                                <div class="rounded bg-success bg-opacity-10 p-3">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-arrow-up text-success me-1"></i> 8% from last month
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card statistics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Critical Violations</h6>
                                    <h3 class="mb-0">37</h3>
                                </div>
                                <div class="rounded bg-info bg-opacity-10 p-3">
                                    <i class="fas fa-shield-alt text-info"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-arrow-down text-success me-1"></i> 5% from last month
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- All Violations Tab Content -->
            <div id="all-tab" class="tab-content active">
                <!-- Filter Section -->
                <div class="violation-filters mb-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="dateRangeFilter" class="form-label">Date Range</label>
                            <input type="text" class="form-control" id="dateRangeFilter" placeholder="Select date range">
                        </div>
                        <div class="col-md-2">
                            <label for="violationTypeFilter" class="form-label">Violation Type</label>
                            <select class="form-select" id="violationTypeFilter">
                                <option selected>All Types</option>
                                <option>Unauthorized Materials</option>
                                <option>Multiple Persons</option>
                                <option>Screen Sharing</option>
                                <option>Suspicious Behavior</option>
                                <option>Phone Usage</option>
                                <option>Camera Violation</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="severityFilter" class="form-label">Severity</label>
                            <select class="form-select" id="severityFilter">
                                <option selected>All Levels</option>
                                <option>Low</option>
                                <option>Medium</option>
                                <option>High</option>
                                <option>Critical</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select class="form-select" id="statusFilter">
                                <option selected>All Status</option>
                                <option>Pending</option>
                                <option>Under Review</option>
                                <option>Resolved</option>
                                <option>Dismissed</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button class="btn btn-primary me-2 flex-grow-1" id="applyFilters">Apply Filters</button>
                            <button class="btn btn-outline-secondary">Reset</button>
                        </div>
                    </div>
                </div>

                <!-- Violations Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Violation Records</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-primary me-2"><i class="fas fa-download me-1"></i> Export</button>
                            <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover violation-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Student</th>
                                        <th>Exam</th>
                                        <th>Violation Type</th>
                                        <th>Severity</th>
                                        <th>Date/Time</th>
                                        <th>Evidence</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>VIO-10483</td>
                                        <td>John Smith</td>
                                        <td>Advanced Calculus</td>
                                        <td>Unauthorized Materials</td>
                                        <td><span class="violation-badge high">High</span></td>
                                        <td>15 Feb 2023, 10:23 AM</td>
                                        <td>
                                            <img src="https://placehold.co/60x40" class="evidence-thumbnail" alt="Evidence">
                                        </td>
                                        <td><span class="badge bg-warning">Pending</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-secondary"><i class="fas fa-comment"></i></button>
                                                <button class="btn btn-outline-success"><i class="fas fa-check"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>VIO-10482</td>
                                        <td>Emily Johnson</td>
                                        <td>Physics 101</td>
                                        <td>Multiple Persons</td>
                                        <td><span class="violation-badge critical">Critical</span></td>
                                        <td>15 Feb 2023, 09:45 AM</td>
                                        <td>
                                            <img src="https://placehold.co/60x40" class="evidence-thumbnail" alt="Evidence">
                                        </td>
                                        <td><span class="badge bg-warning">Pending</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-secondary"><i class="fas fa-comment"></i></button>
                                                <button class="btn btn-outline-success"><i class="fas fa-check"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>VIO-10481</td>
                                        <td>Michael Williams</td>
                                        <td>Database Systems</td>
                                        <td>Screen Sharing</td>
                                        <td><span class="violation-badge medium">Medium</span></td>
                                        <td>14 Feb 2023, 02:15 PM</td>
                                        <td>
                                            <img src="https://placehold.co/60x40" class="evidence-thumbnail" alt="Evidence">
                                        </td>
                                        <td><span class="badge bg-info">Under Review</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-secondary"><i class="fas fa-comment"></i></button>
                                                <button class="btn btn-outline-success"><i class="fas fa-check"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>VIO-10480</td>
                                        <td>Jessica Brown</td>
                                        <td>Organic Chemistry</td>
                                        <td>Phone Usage</td>
                                        <td><span class="violation-badge high">High</span></td>
                                        <td>14 Feb 2023, 11:30 AM</td>
                                        <td>
                                            <img src="https://placehold.co/60x40" class="evidence-thumbnail" alt="Evidence">
                                        </td>
                                        <td><span class="badge bg-success">Resolved</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-secondary"><i class="fas fa-comment"></i></button>
                                                <button class="btn btn-outline-secondary disabled"><i class="fas fa-check"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>VIO-10479</td>
                                        <td>David Miller</td>
                                        <td>English Literature</td>
                                        <td>Suspicious Behavior</td>
                                        <td><span class="violation-badge low">Low</span></td>
                                        <td>13 Feb 2023, 03:45 PM</td>
                                        <td>
                                            <img src="https://placehold.co/60x40" class="evidence-thumbnail" alt="Evidence">
                                        </td>
                                        <td><span class="badge bg-secondary">Dismissed</span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-secondary"><i class="fas fa-comment"></i></button>
                                                <button class="btn btn-outline-secondary disabled"><i class="fas fa-check"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <nav aria-label="Violation records pagination">
                            <ul class="pagination justify-content-center mt-4">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                                </li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
            
            <!-- Pending Review Tab Content -->
            <div id="pending-tab" class="tab-content">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Pending Violations</h5>
                        <div>
                            <button class="btn btn-sm btn-primary me-2"><i class="fas fa-tasks me-1"></i> Bulk Actions</button>
                            <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover violation-table">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" class="form-check-input"></th>
                                        <th>ID</th>
                                        <th>Student</th>
                                        <th>Violation Type</th>
                                        <th>Severity</th>
                                        <th>Date/Time</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input"></td>
                                        <td>VIO-10483</td>
                                        <td>John Smith</td>
                                        <td>Unauthorized Materials</td>
                                        <td><span class="violation-badge high">High</span></td>
                                        <td>15 Feb 2023, 10:23 AM</td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-success"><i class="fas fa-check"></i></button>
                                                <button class="btn btn-outline-danger"><i class="fas fa-times"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input"></td>
                                        <td>VIO-10482</td>
                                        <td>Emily Johnson</td>
                                        <td>Multiple Persons</td>
                                        <td><span class="violation-badge critical">Critical</span></td>
                                        <td>15 Feb 2023, 09:45 AM</td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-success"><i class="fas fa-check"></i></button>
                                                <button class="btn btn-outline-danger"><i class="fas fa-times"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input"></td>
                                        <td>VIO-10476</td>
                                        <td>Sarah Taylor</td>
                                        <td>Phone Usage</td>
                                        <td><span class="violation-badge medium">Medium</span></td>
                                        <td>12 Feb 2023, 02:10 PM</td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-outline-success"><i class="fas fa-check"></i></button>
                                                <button class="btn btn-outline-danger"><i class="fas fa-times"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Resolved Tab Content -->
            <div id="resolved-tab" class="tab-content">
                <div class="row">
                    <div class="col-md-8">
                        <div class="card mb-4 mb-md-0">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recently Resolved Cases</h5>
                                <div>
                                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-download me-1"></i> Export</button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Student</th>
                                                <th>Violation Type</th>
                                                <th>Resolution</th>
                                                <th>Resolved By</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>VIO-10480</td>
                                                <td>Jessica Brown</td>
                                                <td>Phone Usage</td>
                                                <td><span class="badge bg-warning">Warning Issued</span></td>
                                                <td>Prof. Roberts</td>
                                                <td>14 Feb 2023</td>
                                            </tr>
                                            <tr>
                                                <td>VIO-10479</td>
                                                <td>David Miller</td>
                                                <td>Suspicious Behavior</td>
                                                <td><span class="badge bg-secondary">Dismissed</span></td>
                                                <td>Prof. Williams</td>
                                                <td>13 Feb 2023</td>
                                            </tr>
                                            <tr>
                                                <td>VIO-10475</td>
                                                <td>Thomas Anderson</td>
                                                <td>Unauthorized Materials</td>
                                                <td><span class="badge bg-danger">Zero Score</span></td>
                                                <td>Dr. Johnson</td>
                                                <td>12 Feb 2023</td>
                                            </tr>
                                            <tr>
                                                <td>VIO-10473</td>
                                                <td>Laura Wilson</td>
                                                <td>Screen Sharing</td>
                                                <td><span class="badge bg-warning">Warning Issued</span></td>
                                                <td>Prof. Roberts</td>
                                                <td>11 Feb 2023</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Resolution Timeline</h5>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-date">14 Feb 2023, 12:45 PM</div>
                                        <div class="timeline-title">Phone Usage Violation Resolved</div>
                                        <div class="timeline-description">Jessica Brown received a warning for phone usage during Chemistry exam.</div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-date">13 Feb 2023, 04:20 PM</div>
                                        <div class="timeline-title">Suspicious Behavior Case Dismissed</div>
                                        <div class="timeline-description">David Miller's case was reviewed and dismissed after finding no conclusive evidence.</div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-date">12 Feb 2023, 10:15 AM</div>
                                        <div class="timeline-title">Zero Score Penalty Applied</div>
                                        <div class="timeline-description">Thomas Anderson received zero score for using unauthorized materials.</div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-date">11 Feb 2023, 03:50 PM</div>
                                        <div class="timeline-title">Screen Sharing Violation Resolved</div>
                                        <div class="timeline-description">Laura Wilson received a warning for detected screen sharing during exam.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Reports Tab Content -->
            <div id="reports-tab" class="tab-content">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Violations by Type</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-placeholder" style="height: 300px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                    <p class="text-muted">Chart: Violation Distribution by Type</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Violation Trends</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-placeholder" style="height: 300px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                    <p class="text-muted">Chart: Monthly Violation Trends</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Violations by Course</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-placeholder" style="height: 300px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                    <p class="text-muted">Chart: Course-wise Violation Distribution</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Resolution Analysis</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-placeholder" style="height: 300px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                    <p class="text-muted">Chart: Resolution Type Distribution</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>
    
    <!-- JavaScript -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/admin/frontend/js/tab-controls.js"></script>
    <script src="/NewFolder/admin/frontend/js/sidebar-common.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize date range picker
            flatpickr("#dateRangeFilter", {
                mode: "range",
                dateFormat: "Y-m-d",
                placeholder: "Select date range"
            });
            
            // Evidence thumbnail click handler for modal
            const evidenceThumbnails = document.querySelectorAll('.evidence-thumbnail');
            evidenceThumbnails.forEach(thumbnail => {
                thumbnail.addEventListener('click', () => {
                    Swal.fire({
                        title: 'Violation Evidence',
                        text: 'Recorded at 10:23 AM, Feb 15, 2023',
                        imageUrl: thumbnail.src.replace('60x40', '600x400'),
                        imageWidth: 600,
                        imageHeight: 400,
                        imageAlt: 'Violation Evidence',
                        showCloseButton: true,
                        showConfirmButton: false
                    });
                });
            });
        });
    </script>
</body>

</html> 
