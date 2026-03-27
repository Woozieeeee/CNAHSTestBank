<?php
/**
 * Faculty Exams Management
 * Requires: Faculty role authentication
 * Session: admin_session
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'exam_management';

// Get faculty info
$facultyId = $_SESSION['user_id'] ?? 'N/A';
$facultyName = $_SESSION['full_name'] ?? 'Faculty Member';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exams Management - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2/dist/css/select2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/shared/css/difficulty-enhancements.css">
    <style>
        .filters-card .card-header {
            background: linear-gradient(135deg, #073f33 0%, #0b5c47 100%);
            color: #ffffff;
            border-radius: 0.75rem 0.75rem 0 0;
        }
        .filters-card .card-title { color: #ffffff; }
        .filters-card #clear-filters {
            border-color: rgba(255,255,255,0.6);
            color: #ffffff;
        }
        .filters-card #clear-filters:hover {
            background: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.9);
        }
        .filters-card .form-label { color: #111827; font-weight: 600; }
        .filters-card small { color: #374151 !important; font-size: 0.875rem; }
        .filters-card .form-select, .filters-card .form-control {
            border-color: #cbd5e1;
            color: #111827;
        }
        .filters-card .form-select::placeholder, .filters-card .form-control::placeholder { color: #64748b; }

        .difficulty-card-header {
            background: linear-gradient(135deg, #073f33 0%, #0b5c47 100%);
            color: #fff;
            border-bottom: none;
            border-radius: 1rem 1rem 0 0;
            padding: 1.25rem 1.5rem;
        }
        .difficulty-card-header .card-title,
        .difficulty-card-header p {
            color: #fff;
            margin-bottom: 0;
        }
        
        /* Current items counter styling */
        .pagination-toolbar__current-items {
            font-size: 0.875rem;
            color: #0ea163 !important;
            font-weight: 600 !important;
            margin-left: 1rem !important;
        }
        .difficulty-tab-bar {
            background: #f5f5f8;
            border-bottom: 1px solid #e3e6ef;
            padding: 0.75rem 1.25rem;
        }
        .difficulty-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .difficulty-pill {
            border: none;
            background: #fff;
            border-radius: 999px;
            padding: 0.45rem 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 600;
            color: #5f6387;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            transition: all 0.2s ease;
        }
        
        /* New Filter Card Styles */
        .filter-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .filter-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .filter-card.active {
            border: 2px solid #00573f;
            background-color: #f8fffb;
        }

        .filter-card-title {
            color: #111827;
            font-weight: 600;
            font-size: 1rem;
        }

        .filter-card-desc {
            color: #6c757d;
            font-size: 0.875rem;
        }

        .filter-icon-container {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .status-icon {
            font-size: 1.2rem;
            color: #cbd5e1;
        }

        .status-icon-active {
            color: #00573f;
            display: none;
        }

        .filter-card.active .status-icon-active {
            display: block;
        }
        
        .filter-card.active .status-icon {
            display: none;
        }

        /* Dark mode support */
        [data-bs-theme="dark"] .filter-card {
            background: #2d3748;
            border-color: #4a5568;
        }

        [data-bs-theme="dark"] .filter-card.active {
            border-color: #0d6efd;
            background: #1e293b;
        }

        [data-bs-theme="dark"] .filter-card-title {
            color: #f8f9fa;
        }

        [data-bs-theme="dark"] .filter-card-desc {
            color: #a0aec0;
        }
        
        [data-bs-theme="dark"] .status-icon-active {
            color: #0d6efd;
        }
        .difficulty-pill:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(11, 92, 71, 0.2);
        }
        .difficulty-pill .pill-icon {
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .difficulty-pill .count-badge {
            font-size: 0.75rem;
            font-weight: 600;
            background: #edf1f7;
            color: #5f6387;
            padding: 0.1rem 0.55rem;
            border-radius: 999px;
        }
        .difficulty-pill.active {
            border: 1px solid #0b5c47;
            color: #073f33;
            box-shadow: 0 6px 18px rgba(11, 92, 71, 0.25);
        }
        .difficulty-pill.active .count-badge {
            background: #e8f3ef;
            color: #0b5c47;
        }
        .difficulty-pill[data-difficulty="archived"].active {
            border: 1px solid #6c757d;
            color: #495057;
            box-shadow: 0 6px 18px rgba(108, 117, 125, 0.25);
        }
        .difficulty-pill[data-difficulty="archived"].active .count-badge {
            background: #f8f9fa;
            color: #495057;
        }
        .difficulty-pill[data-difficulty="archived"]:hover {
            background: #f8f9fa;
            color: #495057;
        }
        /* Archived exam row styling */
        #archived-exams-table-body tr {
            opacity: 0.8;
        }
        #archived-exams-table-body tr:hover {
            opacity: 1;
        }
        .difficulty-pill.all .pill-icon { background: #ebe5ff; color: #5b34da; }
        .difficulty-pill.easy .pill-icon { background: #d9f5e7; color: #198754; }
        .difficulty-pill.medium .pill-icon { background: #dff2ff; color: #0d6efd; }
        .difficulty-pill.hard .pill-icon { background: #fff4d6; color: #d97706; }
        .difficulty-pill.expert .pill-icon { background: #fde2e1; color: #dc3545; }
        .difficulty-pill[data-difficulty="archived"] .pill-icon { background: #e2e3e5; color: #6c757d; }
        .difficulty-tabs .nav-link.active,
        .difficulty-tabs .nav-link {
            background: transparent;
            border: none;
        }
        @media (max-width: 768px) {
            .difficulty-tab-bar {
                padding: 0.5rem 0.75rem;
            }
            .difficulty-pill {
                flex: 1 1 calc(50% - 0.5rem);
                justify-content: center;
            }
        }
        
        /* Current items counter styling */
        .pagination-toolbar__current-items {
            font-size: 0.875rem;
            font-weight: 600;
            color: #0d6efd;
            background-color: #e7f3ff;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            border: 1px solid #b3d9ff;
        }
    </style>

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
</head>

<body class="faculty-dashboard">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #00573f 0%, #004732 100%);">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="hero-text">
                    <h1>Exam Management</h1>
                    <p class="lead">Create, schedule, and manage your examinations</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" id="btn-create-exam">
                        <i class="fas fa-plus-circle me-2"></i>Create New Exam
                    </button>
                    <a href="#exams-list" class="btn btn-outline-light">
                        <i class="fas fa-list me-2"></i>View All Exams
                    </a>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Exam Categories -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Active Exams</h6>
                                    <h3 class="mb-0" id="active-exams-count">--</h3>
                                </div>
                                <div class="stat-icon bg-success-subtle text-success">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0" id="active-exams-detail">
                                <i class="fas fa-spinner fa-spin text-muted me-1"></i>Loading...
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Drafts</h6>
                                    <h3 class="mb-0" id="draft-exams-count">--</h3>
                                </div>
                                <div class="stat-icon bg-warning-subtle text-warning">
                                    <i class="fas fa-edit"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0" id="draft-exams-detail">
                                <i class="fas fa-spinner fa-spin text-muted me-1"></i>Loading...
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Completed</h6>
                                    <h3 class="mb-0" id="completed-exams-count">--</h3>
                                </div>
                                <div class="stat-icon bg-info-subtle text-info">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0" id="completed-exams-detail">
                                <i class="fas fa-spinner fa-spin text-muted me-1"></i>Loading...
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1">Total Exams</h6>
                                    <h3 class="mb-0" id="total-exams-count">--</h3>
                                </div>
                                <div class="stat-icon bg-primary-subtle text-primary">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0" id="total-exams-detail">
                                <i class="fas fa-spinner fa-spin text-muted me-1"></i>Loading...
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            

            <!-- Enrollment requests feature removed (sections assigned centrally) -->

            <!-- Exams Table with Difficulty Tabs - Updated Layout v2 -->
            <div class="card section-card" id="exams-list">
                <div class="difficulty-card-header">
                    <h5 class="card-title mb-1">My Exams</h5>
                    <p class="small mb-0">Organized by difficulty level for progression tracking</p>
                </div>
                <div class="p-3 bg-light">
                    <div class="d-flex flex-nowrap gap-3 overflow-auto pb-2" id="difficultyTabs" role="tablist">
                        <!-- All Levels -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card active" 
                                 id="all-tab" data-bs-toggle="tab" data-bs-target="#all-exams" role="tab" aria-controls="all-exams" aria-selected="true" data-difficulty="">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-primary text-white">
                                        <i class="fas fa-list"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">All Levels</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="all-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Easy -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card" 
                                 id="easy-tab" data-bs-toggle="tab" data-bs-target="#easy-exams" role="tab" aria-controls="easy-exams" aria-selected="false" data-difficulty="easy">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-success text-white">
                                        <i class="fas fa-smile"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">Easy</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="easy-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Medium -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card" 
                                 id="medium-tab" data-bs-toggle="tab" data-bs-target="#medium-exams" role="tab" aria-controls="medium-exams" aria-selected="false" data-difficulty="medium">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-info text-white">
                                        <i class="fas fa-meh"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">Medium</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="medium-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Hard -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card" 
                                 id="hard-tab" data-bs-toggle="tab" data-bs-target="#hard-exams" role="tab" aria-controls="hard-exams" aria-selected="false" data-difficulty="hard">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-warning text-dark">
                                        <i class="fas fa-fire-alt"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">Hard</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="hard-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Expert -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card" 
                                 id="expert-tab" data-bs-toggle="tab" data-bs-target="#expert-exams" role="tab" aria-controls="expert-exams" aria-selected="false" data-difficulty="expert">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-danger text-white">
                                        <i class="fas fa-bolt"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">Expert</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="expert-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Drafts -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card" 
                                 id="draft-tab" data-bs-toggle="tab" data-bs-target="#draft-exams" role="tab" aria-controls="draft-exams" aria-selected="false" data-difficulty="draft">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-warning text-dark">
                                        <i class="fas fa-pencil-alt"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">Drafts</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="draft-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Archived -->
                        <div class="flex-shrink-0" style="min-width: 170px; flex-grow: 1;">
                            <div class="d-flex align-items-center p-3 rounded-3 shadow-sm filter-card" 
                                 id="archived-tab" data-bs-toggle="tab" data-bs-target="#archived-exams" role="tab" aria-controls="archived-exams" aria-selected="false" data-difficulty="archived">
                                <div class="flex-shrink-0">
                                    <div class="filter-icon-container bg-secondary text-white">
                                        <i class="fas fa-archive"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 filter-card-title">Archived</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                     <span class="badge bg-secondary rounded-pill me-2" id="archived-count">0</span>
                                     <i class="fas fa-check-circle status-icon-active"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Tab Content -->
                    <div class="tab-content" id="difficultyTabContent">
                        <!-- All Levels Tab -->
                        <div class="tab-pane fade show active" id="all-exams" role="tabpanel" aria-labelledby="all-tab">
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                           
                                            <th>Exam Title</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="all-exams-table-body">
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <div class="spinner-border text-primary" role="status">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                                <p class="text-muted mt-2">Loading exams...</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Easy Tab -->
                        <div class="tab-pane fade" id="easy-exams" role="tabpanel" aria-labelledby="easy-tab">
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                            
                                            <th>Exam Title</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="easy-exams-table-body">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No easy exams yet</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Medium Tab -->
                        <div class="tab-pane fade" id="medium-exams" role="tabpanel" aria-labelledby="medium-tab">
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                            
                                            <th>Exam Title</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="medium-exams-table-body">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No medium exams yet</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Hard Tab -->
                        <div class="tab-pane fade" id="hard-exams" role="tabpanel" aria-labelledby="hard-tab">
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                            
                                            <th>Exam Title</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="hard-exams-table-body">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No hard exams yet</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Expert Tab -->
                        <div class="tab-pane fade" id="expert-exams" role="tabpanel" aria-labelledby="expert-tab">
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                            
                                            <th>Exam Title</th>
                                            <th>Subject</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="expert-exams-table-body">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No expert exams yet</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Drafts Tab -->
                        <div class="tab-pane fade" id="draft-exams" role="tabpanel" aria-labelledby="draft-tab">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Showing unfinished exams
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Exam Title</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="draft-exams-table-body">
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No draft exams</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Archived Tab -->
                        <div class="tab-pane fade" id="archived-exams" role="tabpanel" aria-labelledby="archived-tab">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Showing expired exams (completed exams with past end dates)
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover m-0">
                                    <thead class="table-light">
                                        <tr>
                                            
                                            <th>Exam Title</th>
                                            <th>Pass Rate Req.</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="archived-exams-table-body">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No archived exams</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                        <div class="pagination-toolbar d-flex justify-content-between align-items-center" id="allUsersPagination">
                            <div class="d-flex align-items-center gap-3">
                                <div class="pagination-toolbar__info text-muted small" id="paginationInfo">0 - 0 of 0</div>
                            </div>
                            
                            <div class="pagination-toolbar__nav" id="paginationNav">
                                <button type="button" class="pagination-button btn-sm" data-action="first" id="paginationFirst" title="First Page">
                                    <i class="fas fa-angle-double-left"></i>
                                </button>
                                <button type="button" class="pagination-button btn-sm" data-action="prev" id="paginationPrev" title="Previous Page">
                                    <i class="fas fa-angle-left"></i>
                                </button>
                                <div class="pagination-pages mx-2" id="paginationPages"></div>
                                <button type="button" class="pagination-button btn-sm" data-action="next" id="paginationNext" title="Next Page">
                                    <i class="fas fa-angle-right"></i>
                                </button>
                                <button type="button" class="pagination-button btn-sm" data-action="last" id="paginationLast" title="Last Page">
                                    <i class="fas fa-angle-double-right"></i>
                                </button>
                            </div>
                            
                            <div class="pagination-toolbar__page-size">
                                <select class="form-select form-select-sm" id="itemsPerPageSelect" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                                    <option value="10">10 / page</option>
                                    <option value="20">20 / page</option>
                                    <option value="30">30 / page</option>
                                    <option value="50">50 / page</option>
                                </select>
                            </div>
                        </div>
                    </div>
            </div>
        </div>
    </main>

    <!-- Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Create Exam Modal -->
    <!-- Updated for enhanced modal width and difficulty column -->
    <?php include $basePath . '/exam-modal-enhanced.php'; ?>

    <!-- Edit Exam Steps Modal -->
    <?php include $basePath . '/exam-edit-steps.php'; ?>

    <!-- Reject Request Modal -->
    <div class="modal fade" id="rejectRequestModal" tabindex="-1" aria-labelledby="rejectRequestModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="rejectRequestModalLabel">
                        <i class="fas fa-times-circle me-2"></i>Reject Enrollment Request
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="reject-request-id">
                    <div class="mb-3">
                        <label for="reject-reason-input" class="form-label">Reason for rejection <span class="text-danger">*</span></label>
                        <textarea id="reject-reason-input" class="form-control" rows="4" placeholder="Provide a clear reason for declining this request" required></textarea>
                        <small class="text-muted">The student will see this message in their notification.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirm-reject-request">
                        <i class="fas fa-paper-plane me-1"></i>Submit Rejection
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Question Modal (Shared with Question Bank) -->
    <div class="modal fade" id="modal-add-question" tabindex="-1" aria-labelledby="modal-add-question-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-add-question-label">Add New Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <h6 class="text-primary mb-0"><i class="fas fa-pen-fancy me-2"></i>Create New Question</h6>
                        <small class="text-muted">Fill out the form below to add a new multiple-choice question to your bank.</small>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="p-3 border rounded bg-light-subtle">
                                <form id="add-question-form">
                                    <input type="hidden" id="question-id" name="id" value="">
                                    <input type="hidden" id="question-type" name="type" value="multiple_choice">

                                    <div class="mb-3">
                                        <label for="question-text" class="form-label">Question Stem <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="question-text" name="question_text" rows="3" placeholder="Enter the question prompt" required></textarea>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label for="qb-subject" class="form-label">Subject</label>
                                            <select class="form-select" id="qb-subject" disabled>
                                                <option value="">Loading assigned subject...</option>
                                            </select>
                                            <small class="text-muted">Locked to your assigned subject(s)</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="difficulty" class="form-label">Difficulty</label>
                                            <select class="form-select" id="difficulty" name="difficulty">
                                                <option value="easy" selected>Easy</option>
                                                <option value="medium">Medium</option>
                                                <option value="hard">Hard</option>
                                                <option value="expert">Expert</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="points" class="form-label">Points</label>
                                            <input type="number" class="form-control" id="points" name="points" min="0.5" max="100" step="0.5" value="1">
                                        </div>
                                    </div>

                                    <div class="alert alert-secondary mb-3">
                                        <i class="fas fa-info-circle me-2"></i>
                                        This question will be saved to your personal Question Bank.
                                    </div>

                                    <div class="mb-3">
                                        <label for="explanation" class="form-label">Explanation <small class="text-muted">(optional)</small></label>
                                        <textarea class="form-control" id="explanation" name="explanation" rows="2" placeholder="Provide rationale shown after grading (optional)"></textarea>
                                    </div>

                                    <div class="mb-2">
                                        <label class="form-label">Answer Choices <span class="text-danger">*</span></label>
                                        <small class="text-muted d-block">Enter at least 2 choices and mark the correct answer.</small>
                                    </div>
                                    <div id="multiple-choice-options">
                                        <div id="qb-options-container" class="vstack gap-2">
                                            <!-- Option rows injected via JS to match exam modal builder -->
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 gap-2">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="qb-add-option-row">
                                                <i class="fas fa-plus me-1"></i>Add Choice
                                            </button>
                                            <small class="text-muted">Minimum of 2 choices required</small>
                                        </div>
                                    </div>

                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="is-public" name="is_public" checked>
                                        <label class="form-check-label" for="is-public">Make this question available to other faculty</label>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-header bg-light">
                                    <strong><i class="fas fa-lightbulb me-2"></i>Builder Tips</strong>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled small mb-0">
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Mark at least one option as the correct answer before saving.</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Fill in the explanation field to provide feedback to students.</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Questions are automatically linked to your assigned subject.</li>
                                    </ul>
                                    <div class="alert alert-info mt-3 mb-0">
                                        <i class="fas fa-info-circle me-2"></i>Saved questions immediately appear in your main Question Bank list.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="save-question-btn">Save Question</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>


    <!-- Restore Exam Modal -->
    <div class="modal fade" id="modal-restore-exam" tabindex="-1" aria-labelledby="modal-restore-exam-label" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modal-restore-exam-label">
                        <i class="fas fa-trash-restore me-2"></i>Restore Exam
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-4">Set a new schedule for this exam to restore it.</p>
                    
                    <!-- Previous Schedule Info -->
                    <div class="alert alert-light border mb-4">
                        <h6 class="text-muted mb-2 small text-uppercase fw-bold"><i class="fas fa-history me-1"></i> Previous Schedule</h6>
                        <div class="d-flex justify-content-between text-secondary small">
                            <span>Start: <strong id="restore-prev-start" class="text-dark">-</strong></span>
                            <span>End: <strong id="restore-prev-end" class="text-dark">-</strong></span>
                        </div>
                    </div>
                    
                    <form id="restore-exam-form">
                        <input type="hidden" id="restore-exam-id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="restore-start-time" class="form-label">Start Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" id="restore-start-time" name="start_time" required>
                            </div>
                            <div class="col-md-6">
                                <label for="restore-duration" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="restore-duration" name="duration" min="5" max="480" value="60" required>
                            </div>
                            <div class="col-12">
                                <label for="restore-question-timer" class="form-label">Timer per Question (seconds)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-stopwatch"></i></span>
                                    <input type="number" class="form-control" id="restore-question-timer" name="question_timer" min="0" max="3600" value="0">
                                </div>
                                <div class="form-text">Set to 0 for no time limit per question.</div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info py-2 mt-3 mb-0">
                            <small><i class="fas fa-info-circle me-1"></i> End time will be calculated automatically based on duration.</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="btn-confirm-restore">
                        <i class="fas fa-check-circle me-1"></i>Restore Exam
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/select2/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>

    <!-- Load Edit Steps first to ensure global functions are available -->
    <script src="<?= asset_url('/NewFolder/faculty/frontend/js/datetime-picker.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/faculty/frontend/js/exam-edit-steps.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/faculty/frontend/js/exams.js') ?>"></script>
    <script>
        window.examManager = {
            editExam: function(examId) {
                if (typeof window.openEditExamModal === 'function') {
                    window.openEditExamModal(examId);
                } else {
                    console.error('Edit modal function not available');
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Edit modal functionality is not loaded. Please refresh the page.'
                    });
                }
            },
            viewExam: function(examId) {
                console.log('View exam', examId);
            },
            deleteExam: function(examId) {
                console.log('Delete exam', examId);
            }
        };
    </script>
    <script src="<?= asset_url('/NewFolder/faculty/frontend/js/notification.js') ?>"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/faculty/frontend/js/session-timeout.js"></script>
    
    <!-- Exam Modal Script - Must load last -->
    <script src="<?= asset_url('/NewFolder/faculty/frontend/js/question_bank.js') ?>"></script>
    <script src="<?= asset_url('/NewFolder/faculty/frontend/js/exam-modal.js') ?>"></script>
    <script src="/NewFolder/shared/js/recent_activity.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js"></script>
</body>
</html>
<!-- Updated at 2026-01-30 23:45:00 for Edit Exam Design -->
