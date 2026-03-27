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
            padding: 0.75rem 1.25rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
            width: 100%;
        }
        .pagination-info {
            font-weight: 500;
            color: #374151;
            font-size: 0.875rem;
        }
        .pagination-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 999px;
            padding: 0.25rem 0.75rem;
        }
        .pagination-btn {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: none;
            background: transparent;
            color: #6b7280; /* higher contrast on light backgrounds */
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }
        .pagination-btn:hover:not(:disabled) {
            color: #4b5563;
            background: #f3f4f6;
        }
        .pagination-btn:disabled {
            opacity: 1; /* keep visible even when disabled */
            cursor: not-allowed;
            color: #6b7280; /* readable disabled arrows */
            background: #f3f4f6; /* subtle contrast pill */
            border-radius: 50%;
        }
        .pagination-pages {
            display: none; /* Hidden as per reference image design */
        }
        /* Current page indicator inside controls */
        .page-indicator {
            min-width: 28px;
            height: 28px;
            background: #10b981;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
            margin: 0 0.25rem;
        }
        .pagination-size {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.875rem;
            color: #374151;
        }
        .pagination-size label {
            white-space: nowrap;
            color: #1f2937;
        }
        .pagination-size select {
            padding: 0.375rem 2rem 0.375rem 0.75rem;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            background-color: white;
            font-size: 0.875rem;
            color: #374151;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 60px;
            height: 32px;
            line-height: normal;
        }
        .pagination-size select:hover {
            border-color: #9ca3af;
        }
        .pagination-size select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.1);
        }

        /* Dark mode adjustments */
        html[data-bs-theme='dark'] .pagination-wrapper {
            background: #1f2937;
            border-color: #374151;
        }
        html[data-bs-theme='dark'] .pagination-controls {
            background: #1f2937;
            border-color: #374151;
        }
        html[data-bs-theme='dark'] .pagination-info,
        html[data-bs-theme='dark'] .pagination-size,
        html[data-bs-theme='dark'] .pagination-size label {
            color: #e5e7eb;
        }
        html[data-bs-theme='dark'] .pagination-size select {
            background-color: #1f2937;
            border-color: #374151;
            color: #e5e7eb;
        }
        html[data-bs-theme='dark'] .pagination-btn {
            color: #cbd5e1; /* light slate for visibility */
        }
        html[data-bs-theme='dark'] .pagination-btn:hover:not(:disabled) {
            color: #ffffff;
            background: #374151;
        }
        html[data-bs-theme='dark'] .pagination-btn:disabled {
            opacity: 1;
            color: #e5e7eb;
            background: #374151;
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
        /* Classroom-style section banner cards (same as Resources) */
        #courseCardsHomeExams { }
        .banner-track { display: flex; gap: 16px; overflow-x: auto; padding: 6px 2px 10px 2px; scroll-snap-type: x mandatory; }
        .banner-track::-webkit-scrollbar { height: 8px; }
        .banner-track::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 999px; }
        .banner-card { scroll-snap-align: start; flex: 0 0 380px; max-width: 420px; border-radius: 16px; overflow: hidden; border: 1px solid var(--bs-border-color); background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.06); cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; }
        .banner-card:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,.10); }
        .banner-header { position: relative; min-height: 120px; padding: 1rem 1.125rem; color: #fff; display: flex; align-items: center; justify-content: space-between; background: linear-gradient(135deg, #4f8ef9, #2d6ce5); }
        .banner-header::after { content: ""; position: absolute; right: -40px; top: -40px; width: 160px; height: 160px; background: radial-gradient(closest-side, rgba(255,255,255,.25), transparent 70%); transform: rotate(25deg); }
        .banner-title { font-weight: 700; font-size: 1.15rem; line-height: 1.2; margin: 0; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .banner-sub { font-size: .9rem; opacity: .95; margin-top: .15rem; color: #e5e7eb; }
        .banner-avatar { width: 42px; height: 42px; border-radius: 50%; background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); display: grid; place-items: center; color: #fff; font-weight: 700; }
        .banner-body { min-height: 84px; background: #fff; }
        .banner-footer { padding: .55rem .75rem; display: flex; align-items: center; justify-content: flex-end; gap: .5rem; border-top: 1px solid var(--bs-border-color); }
        .banner-footer .btn { border-radius: 8px; }
        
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

<body class="student-dashboard" data-sidebar-default="collapsed" data-recent-activity="off">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="violation-hero dashboard-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div class="hero-text">
                    <h1>My Exams</h1>
                    <p class="lead">Plan, take, and review every assessment with confidence.</p>
                </div>

            </div>
        </div>

        <div class="content-body pt-4">
            <!-- Back Button Area -->
            <div id="backButtonContainerExams" class="d-none mb-3">
                <button id="backToSectionsBtnExams" class="btn btn-light border shadow-sm d-flex align-items-center gap-2 px-3">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Instructors</span>
                </button>
            </div>
            <!-- Section Instructor Cards (Google Classroom-style) -->
            <div class="mb-3" id="courseCardsHomeExams">
                <div class="row g-3">
                    <div class="col-12">
                        <div id="sectionCourseGridExams" class="banner-track"></div>
                    </div>
                </div>
            </div>
            <div class="tab-container-wrapper mb-3">
                <div class="tab-container">
                    <div class="tab active" data-tab="available">Available Exams</div>
                    <div class="tab" data-tab="upcoming">Upcoming Exams</div>
                    <div class="tab" data-tab="missed">Missed Exams</div>
                    <div class="tab" data-tab="completed">Completed Exams</div>
                    
                </div>
            </div>

            <!-- Tab Content -->
            <div id="available-tab" class="tab-content">
                <!-- Progression Overview Widget -->
                <?php include __DIR__ . '/../components/progression-overview.php'; ?>
                
                <!-- Difficulty Level Filter - Capsule Style -->
                <div class="mb-3 d-none">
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
                <div id="instructorFilterBanner" class="alert alert-success d-none d-flex align-items-center justify-content-between" role="alert">
                    <div>
                        <i class="fas fa-chalkboard-teacher me-2"></i>
                        Showing exams from <strong id="instructorFilterName"></strong>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light" id="clearInstructorFilterBtn"><i class="fas fa-times me-1"></i>Clear</button>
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
                <div class="row mb-4 d-none">
                    <div class="col-md-12">
                        <div class="alert alert-info d-flex align-items-center" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <div>
                                Available exams can be taken now. Make sure you have a stable internet connection before starting an exam.
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row g-3" id="availableCards">
                    <!-- Cards rendered by exams.js -->
                </div>
                <div id="availableList" class="list-group d-none">
                    <!-- List view rendered by exams.js -->
                </div>

                <!-- Original Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-3" id="availablePager">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small">Per page:</span>
                        <select class="form-select form-select-sm" id="perPageSelect" style="width: 70px;">
                            <option value="9">9</option>
                            <option value="18">18</option>
                            <option value="27">27</option>
                        </select>
                        <span class="text-muted small ms-2" id="pageRangeLabel">Showing 0-0 of 0</span>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-secondary" id="firstPageBtn" disabled>
                            <i class="fas fa-angle-double-left"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="prevPageBtn" disabled>
                            <i class="fas fa-angle-left"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="nextPageBtn" disabled>
                            <i class="fas fa-angle-right"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="lastPageBtn" disabled>
                            <i class="fas fa-angle-double-right"></i>
                        </button>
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
                
                <!-- Pagination for Upcoming -->
                <div class="d-flex justify-content-between align-items-center mt-3" id="upcomingPager">
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small" id="upcomingPageRangeLabel">Showing 0-0 of 0</span>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted small">Per page:</span>
                            <select class="form-select form-select-sm" id="upcomingPerPageSelect" style="width: 70px;">
                                <option value="10">10</option>
                                <option value="20">20</option>
                                <option value="30">30</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-outline-secondary" id="upcomingPrevPageBtn" disabled>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <div id="upcomingPaginationPages" class="d-flex gap-1"></div>
                        <button class="btn btn-sm btn-outline-secondary" id="upcomingNextPageBtn" disabled>
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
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

                <!-- Pagination for Missed -->
                <div class="d-flex justify-content-between align-items-center mt-3" id="missedPager">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small">Per page:</span>
                        <select class="form-select form-select-sm" id="missedPerPageSelect" style="width: 70px;">
                            <option value="9">9</option>
                            <option value="18">18</option>
                            <option value="27">27</option>
                        </select>
                        <span class="text-muted small ms-2" id="missedPageRangeLabel">Showing 0-0 of 0</span>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-secondary" id="missedFirstPageBtn" disabled>
                            <i class="fas fa-angle-double-left"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="missedPrevPageBtn" disabled>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="missedNextPageBtn" disabled>
                            <i class="fas fa-angle-right"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="missedLastPageBtn" disabled>
                            <i class="fas fa-angle-double-right"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div id="completed-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Completed Exams</h5>
                                <div class="btn-group" role="group" aria-label="Completed exams range">
                                    <button id="btnCompletedAll" type="button" class="btn btn-sm btn-outline-secondary">All</button>
                                    <button id="btnCompletedCurrent" type="button" class="btn btn-sm btn-outline-secondary active">Current Semester</button>
                                    <button id="btnCompletedLast" type="button" class="btn btn-sm btn-outline-secondary">Last Semester</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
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
                    <!-- New grid UI -->
                    <div class="row g-3 d-none" id="completedCards"><!-- Cards rendered by exams.js --></div>
                </div>
                
                <!-- Pagination for Completed -->
                <div class="d-flex justify-content-between align-items-center mt-3" id="completedPager">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small">Per page:</span>
                        <select class="form-select form-select-sm" id="completedPerPageSelect" style="width: 70px;">
                            <option value="9">9</option>
                            <option value="18">18</option>
                            <option value="27">27</option>
                        </select>
                        <span class="text-muted small ms-2" id="completedPageRangeLabel">Showing 0-0 of 0</span>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-secondary" id="completedFirstPageBtn" disabled>
                            <i class="fas fa-angle-double-left"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="completedPrevPageBtn" disabled>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="completedNextPageBtn" disabled>
                            <i class="fas fa-angle-right"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="completedLastPageBtn" disabled>
                            <i class="fas fa-angle-double-right"></i>
                        </button>
                    </div>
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
            
            
        </div>
    <?php include $basePath . '/footer.php'; ?>
    </main>

    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/student/frontend/js/notification.js"></script>
    <script>
        window.chatbotContext = { page: 'exams', pageName: 'My Exams' };
    </script>

    <script src="/NewFolder/student/frontend/js/exams.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/NewFolder/student/frontend/js/exams.js') ?>"></script>
    <script src="/NewFolder/shared/js/recent_activity.js"></script>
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
