<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'exams';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exams - Student Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css?v=<?= filemtime('/NewFolder/student/frontend/css/main-content.css') ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/exams_cards.css">
    <link rel="stylesheet" href="/NewFolder/shared/css/difficulty-enhancements.css">
    <style>
        .exam-result-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .exam-result-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .exam-result-card .progress-bar {
            transition: width 0.3s ease;
        }
        .exam-result-card .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 1px solid #dee2e6;
        }
        .exam-result-card .badge {
            font-size: 0.75rem;
        }
        .performance-summary .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .performance-summary .card-body {
            padding: 1.5rem;
        }
        .performance-summary h3 {
            font-size: 2rem;
            font-weight: 600;
        }
        .btn-group .btn-sm {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .exam-result-card .btn-outline-danger:hover {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }
        .exam-card .btn-outline-danger:hover {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }

        .exam-section-badge {
            font-size: 0.75rem;
            font-weight: 600;
            background-color: var(--bs-purple-100, #f3e8ff);
            color: var(--bs-purple-800, #5b21b6);
            border: 1px solid rgba(91,33,182,0.2);
            border-radius: 999px;
            text-transform: none;
        }

        .exam-faculty-chip {
            font-size: 0.75rem;
            color: #4b5563;
            background-color: var(--bs-gray-100, #f3f4f6);
            border-radius: 999px;
            padding: 0.2rem 0.65rem;
        }

        /* Modern Pagination - Full Width Design */
        .pagination-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1.25rem 1.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            width: 100%;
        }
        .pagination-info {
            font-weight: 600;
            color: #374151;
            font-size: 0.875rem;
        }
        .pagination-controls {
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        .pagination-btn {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            background: white;
            color: #6b7280;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pagination-btn:hover:not(:disabled) {
            background: #f9fafb;
            border-color: #d1d5db;
        }
        .pagination-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
        .pagination-pages {
            display: flex;
            gap: 0.375rem;
        }
        .page-number {
            min-width: 36px;
            height: 36px;
            padding: 0 0.625rem;
            border-radius: 6px;
            border: 1px solid transparent;
            background: transparent;
            color: #6b7280;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .page-number:hover:not(.active) {
            background: #f9fafb;
        }
        .page-number.active {
            background: #10b981;
            color: white;
            border-color: #10b981;
        }
        .pagination-size {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            font-weight: 600;
            font-size: 0.875rem;
            color: #374151;
        }
        .pagination-size label {
            white-space: nowrap;
        }
        .pagination-size select {
            padding: 0.5rem 2rem 0.5rem 0.75rem;
            border-radius: 6px;
            border: 2px solid #e5e7eb;
            background: white;
            font-weight: 600;
            font-size: 0.875rem;
            color: #111827;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 80px;
            height: 38px;
            line-height: normal;
        }
        .pagination-size select:hover {
            border-color: #10b981;
        }
        .pagination-size select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        .pagination-size select option {
            padding: 0.5rem;
            background: white;
            color: #111827;
        }
        .pagination-size select option:checked {
            background: #10b981;
            color: white;
        }
        html[data-bs-theme='dark'] .pagination-wrapper {
            background: #1f2937;
            border-color: #374151;
        }
        html[data-bs-theme='dark'] .pagination-btn {
            background: #111827;
            border-color: #374151;
            color: #9ca3af;
        }
        html[data-bs-theme='dark'] .pagination-btn:hover:not(:disabled) {
            background: #1f2937;
            border-color: #4b5563;
        }
        html[data-bs-theme='dark'] .page-number {
            color: #9ca3af;
        }
        html[data-bs-theme='dark'] .page-number:hover:not(.active) {
            background: #1f2937;
        }
        html[data-bs-theme='dark'] .page-number.active {
            background: #10b981;
            color: white;
        }
        html[data-bs-theme='dark'] .pagination-info,
        html[data-bs-theme='dark'] .pagination-size {
            color: #e5e7eb;
        }
        html[data-bs-theme='dark'] .pagination-size select {
            background: #111827;
            border-color: #374151;
            color: #e5e7eb;
        }
        html[data-bs-theme='dark'] .pagination-size select:hover {
            border-color: #4b5563;
        }

        /* Capsule Filter Buttons */
        .difficulty-capsules {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            width: 100%;
            padding: 0.5rem 0;
        }
        .filter-capsule {
            flex: 1 1 140px;
            padding: 0.65rem 1rem;
            border-radius: 50px;
            border: 2px solid #e5e7eb;
            background: white;
            color: #6b7280;
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }
        .filter-capsule:hover {
            border-color: #10b981;
            color: #10b981;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.15);
        }
        .filter-capsule.active {
            background: #10b981;
            border-color: #10b981;
            color: white;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }
        .filter-capsule-easy.active {
            background: #10b981;
            border-color: #10b981;
        }
        .filter-capsule-medium.active {
            background: #3b82f6;
            border-color: #3b82f6;
        }
        .filter-capsule-hard.active {
            background: #f59e0b;
            border-color: #f59e0b;
        }
        .filter-capsule-expert.active {
            background: #ef4444;
            border-color: #ef4444;
        }
        
        /* Locked capsule state */
        .filter-capsule.locked {
            opacity: 0.5;
            cursor: not-allowed !important;
            pointer-events: auto;
        }
        .filter-capsule.locked:hover {
            transform: none;
            box-shadow: none;
            border-color: #e5e7eb;
            color: #6b7280;
        }
        
        /* Dark mode capsule styles */
        html[data-bs-theme='dark'] .filter-capsule {
            background: #1f2937;
            border-color: #374151;
            color: #9ca3af;
        }
        html[data-bs-theme='dark'] .filter-capsule:hover {
            border-color: #10b981;
            color: #10b981;
        }
        html[data-bs-theme='dark'] .filter-capsule.active {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }
        html[data-bs-theme='dark'] .filter-capsule-easy.active {
            background: #10b981;
            border-color: #10b981;
        }
        html[data-bs-theme='dark'] .filter-capsule-medium.active {
            background: #3b82f6;
            border-color: #3b82f6;
        }
        html[data-bs-theme='dark'] .filter-capsule-hard.active {
            background: #f59e0b;
            border-color: #f59e0b;
        }
        html[data-bs-theme='dark'] .filter-capsule-expert.active {
            background: #ef4444;
            border-color: #ef4444;
        }
    </style>
    
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="student-dashboard" data-sidebar-default="collapsed">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Google Classroom Style Header -->
        <div class="classroom-header border-bottom bg-white mb-4 px-4 py-3 d-flex align-items-center justify-content-between sticky-top" style="z-index: 99; top: 0;">
            <div class="d-flex align-items-center gap-3">
                <div class="classroom-menu-btn d-lg-none">
                    <i class="fas fa-bars text-secondary fs-5"></i>
                </div>
                <h1 class="h4 mb-0 text-dark fw-normal google-font">My Exams</h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                 <div class="dropdown">
                    <button class="btn btn-link text-decoration-none text-secondary p-1" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-plus"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><a class="dropdown-item" href="#">Join exam</a></li>
                    </ul>
                </div>
                <div class="classroom-apps-btn">
                    <i class="fas fa-th text-secondary fs-5"></i>
                </div>
                <div class="classroom-profile-btn">
                     <!-- Profile circle handled by navbar usually, but placing placeholder here for look -->
                </div>
            </div>
        </div>

        <div class="content-body px-4">
            <div class="tab-container-wrapper mb-3 border-bottom-0">
                <div class="tab-container gap-4">
                    <div class="tab active pb-2 border-bottom border-3 border-primary text-primary fw-medium" data-tab="available">Stream</div>
                    <div class="tab pb-2 text-secondary fw-medium" data-tab="upcoming">Classwork</div>
                    <div class="tab pb-2 text-secondary fw-medium" data-tab="completed">Grades</div>
                    <!-- Hidden mapping for compatibility -->
                    <div class="tab d-none" data-tab="missed">Missed</div>
                    <div class="tab d-none" data-tab="results">Results</div>
                </div>
            </div>

            <!-- Tab Content -->
            <div id="available-tab" class="tab-content">
                <!-- Progression Overview Widget -->
                <?php include __DIR__ . '/../components/progression-overview.php'; ?>
                
                <!-- Difficulty Level Filter - Capsule Style -->
                <div class="mb-3">
                    <div class="difficulty-capsules">
                        <button class="filter-capsule filter-capsule-all active" data-difficulty="" id="diff-all">
                            <span>All Levels</span>
                            <span>(<span id="count-all">0</span>)</span>
                        </button>
                        <button class="filter-capsule filter-capsule-easy" data-difficulty="easy" id="diff-easy">
                            <span>Easy</span>
                            <span>(<span id="count-easy">0</span>)</span>
                        </button>
                        <button class="filter-capsule filter-capsule-medium" data-difficulty="medium" id="diff-medium">
                            <span>Medium</span>
                            <span>(<span id="count-medium">0</span>)</span>
                        </button>
                        <button class="filter-capsule filter-capsule-hard" data-difficulty="hard" id="diff-hard">
                            <span>Hard</span>
                            <span>(<span id="count-hard">0</span>)</span>
                        </button>
                        <button class="filter-capsule filter-capsule-expert" data-difficulty="expert" id="diff-expert">
                            <span>Expert</span>
                            <span>(<span id="count-expert">0</span>)</span>
                        </button>
                    </div>
                    <!-- Lock Status Info -->
                    <div id="lock-status-info" class="mt-2 d-none">
                        <div class="alert alert-warning alert-sm mb-0 d-flex align-items-center">
                            <i class="fas fa-lock me-2"></i>
                            <small><strong>Locked:</strong> Complete lower difficulty levels first to unlock this level.</small>
                        </div>
                    </div>
                </div>
                
                <div class="row align-items-center g-2 mb-3 exams-toolbar">
                    <div class="col-12 col-md-7 col-xl-8">
                        <div class="d-flex flex-column flex-lg-row gap-2">
                            <div class="input-group flex-grow-1">
                                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                <input id="searchInput" type="text" class="form-control" placeholder="Search exams by name or course..." aria-label="Search exams">
                            </div>
                            <select id="sortSelect" class="form-select" aria-label="Sort exams" style="max-width: 220px;">
                                <option value="openSoonest" selected>Opens soonest</option>
                                <option value="nameAsc">Name A→Z</option>
                                <option value="durationAsc">Duration (short→long)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-5 col-xl-4 d-flex justify-content-md-end align-items-center gap-2 mt-2 mt-md-0">
                        <div class="btn-group" role="group" aria-label="View mode">
                            <button id="viewGridBtn" type="button" class="btn btn-light active" title="Grid view" aria-pressed="true"><i class="fas fa-th-large"></i></button>
                            <button id="viewListBtn" type="button" class="btn btn-light" title="List view" aria-pressed="false"><i class="fas fa-list"></i></button>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle" type="button" id="filterMenuBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i> Filter
                            </button>
                            <div class="dropdown-menu dropdown-menu-end p-3" aria-labelledby="filterMenuBtn" style="min-width:260px">
                                <div class="mb-2 text-muted fw-semibold small">Status</div>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" value="open" id="fltStatusOpen" checked>
                                    <label class="form-check-label" for="fltStatusOpen">Open now</label>
                                </div>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" value="upcoming" id="fltStatusUpcoming" checked>
                                    <label class="form-check-label" for="fltStatusUpcoming">Not yet open</label>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="closed" id="fltStatusClosed" checked>
                                    <label class="form-check-label" for="fltStatusClosed">Closed</label>
                                </div>
                                <div class="mb-2 text-muted fw-semibold small">Type</div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="fltTypeGroup" id="fltTypeAll" value="all" checked>
                                    <label class="form-check-label" for="fltTypeAll">All types</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="fltTypeGroup" id="fltTypeAdaptive" value="adaptive">
                                    <label class="form-check-label" for="fltTypeAdaptive">Adaptive only</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="fltTypeGroup" id="fltTypeStandard" value="standard">
                                    <label class="form-check-label" for="fltTypeStandard">Standard only</label>
                                </div>
                                <div class="d-grid">
                                    <button type="button" class="btn btn-success" id="applyFiltersBtn">Apply</button>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted ms-1" id="availableCountHint"></small>
                    </div>
                </div>
                <!-- Removed informational alert to avoid blue bar under tabs -->
                
                <div class="row g-3" id="availableCards">
                    <!-- Cards rendered by exams.js -->
                </div>
                <div id="availableList" class="list-group d-none">
                    <!-- List view rendered by exams.js -->
                </div>

                <!-- Modern Pagination -->
                <div class="pagination-wrapper" id="availablePager">
                    <div class="pagination-info">
                        <span id="pageRangeLabel">Showing 1-9 of 9 exams</span>
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" id="firstPageBtn" disabled>
                            <i class="fas fa-angle-double-left"></i>
                        </button>
                        <button class="pagination-btn" id="prevPageBtn" disabled>
                            <i class="fas fa-angle-left"></i>
                        </button>
                        <div class="pagination-pages" id="paginationPages">
                            <button class="page-number active">1</button>
                            <button class="page-number">2</button>
                            <button class="page-number">3</button>
                        </div>
                        <button class="pagination-btn" id="nextPageBtn">
                            <i class="fas fa-angle-right"></i>
                        </button>
                        <button class="pagination-btn" id="lastPageBtn">
                            <i class="fas fa-angle-double-right"></i>
                        </button>
                    </div>
                    <div class="pagination-size">
                        <label>Items per page:</label>
                        <select id="perPageSelect">
                            <option value="6">6</option>
                            <option value="9" selected>9</option>
                            <option value="12">12</option>
                            <option value="18">18</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div id="upcoming-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Upcoming Exam Schedule</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Exam</th>
                                                <th>Course</th>
                                                <th>Available From</th>
                                                <th>Until</th>
                                                <th>Duration</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody id="upcomingExamsBody">
                                            <!-- Data loaded by exams.js -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- New grid UI -->
                <div class="row g-3 d-none" id="upcomingCards"><!-- Cards rendered by exams.js --></div>
            </div>
            
            <div id="missed-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Missed Exams</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Exam</th>
                                                <th>Course</th>
                                                <th>Available From</th>
                                                <th>Until</th>
                                                <th>Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody id="missedExamsBody">
                                            <!-- Data loaded by exams.js -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- New grid UI -->
                <div class="row g-3 d-none" id="missedCards"><!-- Cards rendered by exams.js --></div>
            </div>
            
            <div id="completed-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Completed Exams</h5>
                                <div class="btn-group" role="group" aria-label="Completed exams range">
                                    <button id="btnCompletedAll" type="button" class="btn btn-sm btn-outline-secondary active">All</button>
<button id="btnCompletedCurrent" type="button" class="btn btn-sm btn-outline-secondary">Current Semester</button>
                                    <button id="btnCompletedLast" type="button" class="btn btn-sm btn-outline-secondary">Last Semester</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Exam</th>
                                                <th>Course</th>
                                                <th>Date Taken</th>
                                                <th>Score</th>
                                                <th>Class Average</th>
                                                <th>Percentile</th>
                                                <th>Results In</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="completedExamsBody">
                                            <!-- Data loaded by exams.js -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <!-- Pagination will be added when backend supports it; removed static controls -->
                        </div>
                    </div>
                    <!-- Completed cards UI removed to avoid duplicate empty message below table -->
                </div>
                
                <!-- Performance Trend removed as requested -->
                <!--
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Performance Trends</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="performanceTrendChart" height="250"></canvas>
                                <div id="performanceStats" class="row row-cols-2 row-cols-sm-3 row-cols-md-5 g-2 mt-3"></div>
                            </div>
                        </div>
                    </div>
                </div>
                -->
            </div>
            
            <div id="results-tab" class="tab-content d-none">
                <!-- Removed informational alert to avoid blue bar under tabs -->
                
                <div class="row g-3" id="resultsCards">
                    <!-- Results cards will be rendered by exams.js -->
                </div>
                
                <!-- Performance Summary Section -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    Performance Summary
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3" id="performanceSummary">
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-primary mb-1" id="overallAverage">--</h3>
                                                <p class="text-muted mb-0">Overall Performance</p>
                                                <small class="text-muted">Average Score</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-success mb-1" id="classRanking">--</h3>
                                                <p class="text-muted mb-0">Class Ranking</p>
                                                <small class="text-muted">Percentile</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-info mb-1" id="improvementTrend">--</h3>
                                                <p class="text-muted mb-0">Improvement Trend</p>
                                                <small class="text-muted">Last 5 Exams</small>
                                            </div>
                                        </div>
                                    </div>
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

    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/student/frontend/js/notification.js"></script>
    <script>
        window.chatbotContext = { page: 'exams', pageName: 'My Exams' };
    </script>
    <script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
    <script src="/NewFolder/student/frontend/js/exams.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/NewFolder/student/frontend/js/exams.js') ?>"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.hero-actions a[href^="#"]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
          var target = document.querySelector(this.getAttribute('href'));
          if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        });
      });
    });
    </script>
    
    <!-- Global AI Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>
</body>
</html>
