<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'student_management';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Management - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css">
    
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>

    <style>
        :root {
            --primary-purple: #667eea;
            --primary-purple-dark: #5a67d8;
            --primary-purple-light: #e8e5ff;
            --success-green: #22c55e;
            --warning-amber: #f59e0b;
            --danger-red: #ef4444;
        }

        /* Classroom-style banner cards */
        .banner-track { display: flex; gap: 16px; overflow-x: auto; padding: 6px 2px 10px 2px; scroll-snap-type: x mandatory; }
        .banner-track::-webkit-scrollbar { height: 8px; }
        .banner-track::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 999px; }
        .banner-card { scroll-snap-align: start; flex: 0 0 380px; max-width: 420px; border-radius: 16px; overflow: hidden; border: 1px solid var(--bs-border-color); background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.06); cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; }
        .banner-card:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,.10); }
        .banner-header { position: relative; min-height: 120px; padding: 1rem 1.125rem; color: #fff; display: flex; align-items: center; justify-content: space-between; background: var(--primary-purple); }
        .banner-header::after { display: none; }
        .banner-title { font-weight: 700; font-size: 1.15rem; line-height: 1.2; margin: 0; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .banner-sub { font-size: .9rem; opacity: .95; margin-top: .15rem; color: #e5e7eb; }
        .banner-avatar { width: 42px; height: 42px; border-radius: 50%; background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); display: grid; place-items: center; color: #fff; font-weight: 700; }
        .banner-body { min-height: 84px; background: #fff; padding: 1rem; color: #6b7280; font-size: 0.9rem; }
        .banner-footer { padding: .55rem .75rem; display: flex; align-items: center; justify-content: flex-end; gap: .5rem; border-top: 1px solid var(--bs-border-color); }
        .banner-footer .btn { border-radius: 8px; }
        .banner-card.is-active { outline: 2px solid #10b981; }
        
        .stat-card {
            border: none;
            border-radius: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            position: relative;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-purple);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .stat-card:hover::before {
            opacity: 1;
        }
        
        .stat-card .card-body {
            padding: 1.75rem;
        }
        
        .stat-card .stat-value {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.5rem;
            color: var(--primary-purple);
        }
        
        .stat-card.stat-pending .stat-value {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-card.stat-resolved .stat-value {
            color: #22c55e;
        }
        
        .stat-card .stat-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 0.75rem;
        }
        
        .stat-card .stat-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        
        .stat-card.stat-total {
            background: rgba(102, 126, 234, 0.05);
        }
        
        .stat-card.stat-pending {
            background: rgba(245, 158, 11, 0.05);
        }
        
        .stat-card.stat-resolved {
            background: rgba(34, 197, 94, 0.05);
        }
        
        .stat-card small {
            font-size: 0.8125rem;
            font-weight: 500;
            color: #9ca3af;
        }
        
        .violations-table-card {
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .table-border-green {
            border: 2px solid #00573f;
        }

        /* Student Avatar Styles */
        .student-avatar-container {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .student-avatar {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .student-avatar-initials {
            color: white;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.5px;
        }

        .badge.rounded-pill {
            padding: 0.4em 0.8em;
            font-weight: 600;
        }
        
        .violations-table-card .card-header {
            background: white;
            border-bottom: 1px solid #e5e7eb;
            padding: 1.25rem 1.5rem;
            border-radius: 12px 12px 0 0;
        }
        
        .table-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .search-box {
            position: relative;
            width: 300px;
        }
        
        .search-box input {
            border-radius: 8px;
            padding-left: 2.5rem;
            border: 1px solid #d1d5db;
        }
        
        .search-box input:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        
        .search-box i {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        
        .badge-status {
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }
        
        .badge-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .badge-verified {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .badge-dismissed {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: 999px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: all 0.2s ease;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.18);
        }
        
        .btn-action-primary {
            background-color: var(--primary-purple);
            border: 1px solid var(--primary-purple);
            color: white;
        }
        
        .btn-action-primary:hover,
        .btn-action-primary:focus {
            background-color: var(--primary-purple-dark);
            border-color: var(--primary-purple-dark);
            color: white;
            box-shadow: 0 12px 24px rgba(90, 103, 216, 0.28);
        }
        
        .btn-action-secondary {
            background-color: rgba(102, 126, 234, 0.12);
            border: 1px solid rgba(102, 126, 234, 0.25);
            color: var(--primary-purple-dark);
        }
        
        .btn-action-secondary:hover,
        .btn-action-secondary:focus {
            background-color: rgba(102, 126, 234, 0.18);
            border-color: rgba(90, 103, 216, 0.4);
            color: var(--primary-purple-dark);
            box-shadow: 0 10px 24px rgba(102, 126, 234, 0.2);
        }
        
        .btn-action-danger {
            background-color: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #dc2626;
        }
        
        .btn-action-danger:hover,
        .btn-action-danger:focus {
            background-color: rgba(239, 68, 68, 0.18);
            border-color: rgba(239, 68, 68, 0.45);
            color: #b91c1c;
            box-shadow: 0 10px 24px rgba(239, 68, 68, 0.18);
        }
        
        .btn-sm-action {
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
        
        html[data-bs-theme='dark'] .stat-card {
            background-color: #1f2937;
            border-color: #374151;
        }
        
        html[data-bs-theme='dark'] .violations-table-card {
            background-color: #1f2937;
        }
        
        html[data-bs-theme='dark'] .violations-table-card .card-header {
            background-color: #111827 !important;
            border-bottom-color: #374151;
        }
        
        html[data-bs-theme='dark'] .violations-table-card thead {
            background-color: #111827;
        }
        
        html[data-bs-theme='dark'] .violations-table-card thead th {
            color: #e5e7eb;
            border-color: #374151;
        }
        
        html[data-bs-theme='dark'] .violations-table-card .card-header h5,
        html[data-bs-theme='dark'] .violations-table-card .card-header p {
            color: #e5e7eb !important;
        }
        
        .section-view-card .section-view-title {
            font-weight: 600;
            color: #000000 !important;
        }
        
        html[data-bs-theme='dark'] .section-view-card .section-view-title {
            color: #0ea163 !important;
        }
        
        html[data-bs-theme='dark'] .section-view-card {
            background-color: #111827 !important;
            border-color: #0ea163 !important;
        }
        
        html[data-bs-theme='dark'] .section-view-card h5 {
            color: #f9fafb !important;
        }
        
        html[data-bs-theme='dark'] .section-view-card .tab-card {
            background-color: #111827 !important;
            border-color: #0ea163;
            color: #f9fafb !important;
        }
        
        html[data-bs-theme='dark'] .section-view-card .tab-card .text-muted {
            color: #ffffff !important;
        }

        html[data-bs-theme='dark'] .table-border-green {
            border-color: #0ea163;
        }

        .swal2-modern-popup {
            border-radius: 24px;
            padding: 1.6rem 2rem 1.6rem;
            box-shadow: 0 24px 64px rgba(15, 23, 42, 0.28);
            border: 1px solid rgba(148, 163, 184, 0.45);
        }

        .swal2-modern-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: 0.01em;
            color: #111827;
        }

        .swal2-modern-body {
            font-size: 1.05rem;
            line-height: 1.6;
            color: #4b5563;
        }

        .swal2-modern-actions {
            gap: 1rem;
            width: 100%;
            justify-content: center;
        }

        .btn-modern {
            border-radius: 999px;
            padding: 0.8rem 2.4rem;
            font-weight: 700;
            font-size: 1rem;
            min-width: 190px;
        }

        html[data-bs-theme='dark'] .swal2-modern-popup {
            background-color: #020617;
            border-color: #0ea163;
            box-shadow: 0 24px 64px rgba(15, 23, 42, 0.9);
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .swal2-modern-title {
            color: #f9fafb;
        }

        html[data-bs-theme='dark'] .swal2-modern-body {
            color: #d1d5db;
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
        <div class="violation-hero dashboard-hero" style="background: #00573f;">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="hero-text">
                    <h1>Student Management</h1>
                    <p class="lead">Create visibility into your roster and act quickly on section-level insights</p>
                </div>
                <div class="hero-actions">
                    <!-- Export and Refresh buttons removed as per request -->
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Course Selection Cards (hidden by default per request) -->
            <div class="mb-4 d-none" id="sectionSelectionContainer">
                <h5 class="mb-3 fw-bold text-secondary">Select a Section to Manage</h5>
                <div id="sectionCardsGrid" class="banner-track"></div>
            </div>

            <!-- Management Content (visible by default per request) -->
            <div id="managementContent">

                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4 d-none" id="managementTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="roster-tab" data-bs-toggle="tab" data-bs-target="#roster" type="button" role="tab" aria-controls="roster" aria-selected="true">
                            <i class="fas fa-users me-2"></i>Class Roster
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="violations-tab" data-bs-toggle="tab" data-bs-target="#violations" type="button" role="tab" aria-controls="violations" aria-selected="false">
                            <i class="fas fa-exclamation-triangle me-2"></i>Violation Reports
                        </button>
                    </li>
                </ul>

                <!-- New Card-Based Tabs (Profile Settings Style) -->
                <div class="card mb-4 section-view-card" style="background: #e8f5e9; border: 2px solid #00573f;">
                    <div class="card-body">
                        <h5 class="mb-3" style="color: #00573f; font-weight: 700;">
                            <i class="fas fa-layer-group me-2"></i>SECTION VIEW
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <!-- Class Roster Card -->
                                <div class="d-flex align-items-center p-3 bg-white rounded-3 shadow-sm tab-card active-tab-card" 
                                     id="roster-card"
                                     style="border: 2px solid #00573f; cursor: pointer; transition: all 0.3s ease;"
                                     onclick="switchTab('roster')">
                                    <div class="flex-shrink-0">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #00573f;">
                                            <i class="fas fa-users text-white"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1 section-view-title">Class Roster</h6>
                                        <p class="mb-0 text-muted small">View student list and performance</p>
                                    </div>
                                    <i class="fas fa-check-circle text-success status-icon"></i>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <!-- Violation Reports Card -->
                                <div class="d-flex align-items-center p-3 bg-white rounded-3 shadow-sm tab-card" 
                                     id="violations-card"
                                     style="border: 1px solid #e5e7eb; cursor: pointer; transition: all 0.3s ease;"
                                     onclick="switchTab('violations')">
                                    <div class="flex-shrink-0">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #00573f;">
                                            <i class="fas fa-exclamation-triangle text-white"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1 section-view-title">Violation Reports</h6>
                                        <p class="mb-0 text-muted small">Monitor academic integrity</p>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted status-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                function switchTab(tabName) {
                    const isDarkMode = document.documentElement.getAttribute('data-bs-theme') === 'dark';

                    const tabTrigger = document.querySelector('#' + tabName + '-tab');
                    const tab = new bootstrap.Tab(tabTrigger);
                    tab.show();
                    
                    // Update Card Styles: borders/icons only; title colors handled by CSS
                    document.querySelectorAll('.tab-card').forEach(card => {
                        card.style.border = isDarkMode ? '1px solid #4b5563' : '1px solid #e5e7eb';
                        const title = card.querySelector('.section-view-title');
                        if (title) {
                            title.style.removeProperty('color');
                        }
                        const icon = card.querySelector('.status-icon');
                        if (icon) {
                            icon.className = 'fas fa-chevron-right text-muted status-icon';
                        }
                        card.classList.remove('active-tab-card');
                    });
                    
                    const activeCard = document.querySelector('#' + tabName + '-card');
                    if (activeCard) {
                        activeCard.style.border = isDarkMode ? '2px solid #0ea163' : '2px solid #00573f';
                        const activeTitle = activeCard.querySelector('.section-view-title');
                        if (activeTitle) {
                            activeTitle.style.removeProperty('color');
                        }
                        const activeIcon = activeCard.querySelector('.status-icon');
                        if (activeIcon) {
                            activeIcon.className = 'fas fa-check-circle text-success status-icon';
                        }
                        activeCard.classList.add('active-tab-card');
                    }

                    try {
                        localStorage.setItem('studentsManagementActiveTab', tabName);
                    } catch (e) {}
                }

                document.addEventListener('DOMContentLoaded', function () {
                    let initialTab = 'roster';
                    try {
                        const stored = localStorage.getItem('studentsManagementActiveTab');
                        if (stored === 'roster' || stored === 'violations') {
                            initialTab = stored;
                        }
                    } catch (e) {}
                    switchTab(initialTab);
                });
                </script>
    
                <div class="tab-content" id="managementTabsContent">
                    <!-- Roster Tab -->
                    <div class="tab-pane fade show active" id="roster" role="tabpanel" aria-labelledby="roster-tab">
                        <!-- Filters -->
                        <div class="card mb-4 table-border-green">
                            <div class="card-body">
                                <div class="row g-3 align-items-end">
                                    <!-- Course Filter Removed (Handled by Cards) -->
                                    <div class="col-md-6">
                                        <label for="studentSearch" class="form-label">Search Students</label>
                                        <div class="position-relative">
                                            <span class="search-icon"><i class="fas fa-search"></i></span>
                                            <input type="text" id="studentSearch" class="form-control search-input ps-5" placeholder="Search by name or email">
                                            <button type="button" id="clearSearchBtn" class="btn btn-outline-secondary d-none rounded-circle p-0" 
                                                style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); z-index: 100; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-times" style="font-size: 12px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Performance</label>
                                        <div class="btn-group w-100" role="group">
                                            <button type="button" class="btn btn-outline-secondary performance-filter active" data-performance="">All</button>
                                            <button type="button" class="btn btn-outline-secondary performance-filter" data-performance="excellent">90+%</button>
                                            <button type="button" class="btn btn-outline-secondary performance-filter" data-performance="good">80-89%</button>
                                            <button type="button" class="btn btn-outline-secondary performance-filter" data-performance="average">70-79%</button>
                                            <button type="button" class="btn btn-outline-secondary performance-filter" data-performance="needs-improvement">&lt; 70%</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <!-- Stats Cards -->
                    <div class="row g-3 mb-4" id="statsCards">
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">Total Students</p>
                                            <h3 class="mb-0" id="statTotal">--</h3>
                                        </div>
                                        <span class="stat-icon bg-primary-subtle text-primary"><i class="fas fa-user-graduate"></i></span>
                                    </div>
                                    <small class="text-muted">Across selected sections</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">Passing Students</p>
                                            <h3 class="mb-0" id="statPassing">--</h3>
                                        </div>
                                        <span class="stat-icon bg-success-subtle text-success"><i class="fas fa-check-circle"></i></span>
                                    </div>
                                    <small class="text-muted">Passing rate: <span id="statPassingRate">--</span>%</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">Class Average</p>
                                            <h3 class="mb-0" id="statAverage">--</h3>
                                        </div>
                                        <span class="stat-icon bg-info-subtle text-info"><i class="fas fa-chart-line"></i></span>
                                    </div>
                                    <small class="text-muted">Average score across assessments</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">At Risk</p>
                                            <h3 class="mb-0 text-warning" id="statRisk">--</h3>
                                        </div>
                                        <span class="stat-icon bg-warning-subtle text-warning"><i class="fas fa-exclamation-triangle"></i></span>
                                    </div>
                                    <small class="text-muted">Students averaging below 70%</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Student Table -->
                    <div class="card table-border-green">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="mb-1">Roster</h5>
                                    <small class="text-muted">Students enrolled in your assigned sections</small>
                                </div>
                                <button class="btn btn-outline-secondary" id="refreshBtn">
                                    <i class="fas fa-sync me-2"></i>Refresh
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle" id="studentsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student</th>
                                            <th>Average Score</th>
                                            <th>Terminated</th>
                                            <th>Failed (0)</th>
                                            <th>Missed</th>
                                            <th>Completion</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="students-table-body">
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted" id="studentsPlaceholder">
                                                <div class="spinner-border text-primary" role="status"></div>
                                                <p class="mt-3 mb-0">Loading roster...</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-3" id="studentsPagination">
                                <div class="pagination-toolbar__info text-muted small" id="students-pagination-info">0 - 0 of 0</div>
                                <div class="pagination-toolbar__nav" id="students-pagination-nav" role="navigation" aria-label="Students pagination">
                                    <button type="button" class="pagination-button" data-action="first" aria-label="First page">
                                        <i class="fas fa-angle-double-left"></i>
                                    </button>
                                    <button type="button" class="pagination-button" data-action="prev" aria-label="Previous page">
                                        <i class="fas fa-angle-left"></i>
                                    </button>
                                    <div class="pagination-pages" id="students-pagination-pages"></div>
                                    <button type="button" class="pagination-button" data-action="next" aria-label="Next page">
                                        <i class="fas fa-angle-right"></i>
                                    </button>
                                    <button type="button" class="pagination-button" data-action="last" aria-label="Last page">
                                        <i class="fas fa-angle-double-right"></i>
                                    </button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <label class="form-label small mb-0 me-2">Items per page:</label>
                                    <select class="form-select form-select-sm border-0" id="students-items-per-page" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                                <option value="10">10</option>
                                <option value="20">20</option>
                                <option value="30">30</option>
                                <option value="50">50</option>
                            </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Violations Tab -->
                <div class="tab-pane fade" id="violations" role="tabpanel" aria-labelledby="violations-tab">
                    <!-- Statistics Cards (match roster style) -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">
                                                Total Violations
                                            </p>
                                            <h3 class="mb-0" id="v-total-violations">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h3>
                                        </div>
                                        <span class="stat-icon bg-primary-subtle text-primary">
                                            <i class="fas fa-shield-alt"></i>
                                        </span>
                                    </div>
                                    <small class="text-muted" id="v-total-violations-subtitle">From your courses</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">
                                                Pending Review
                                            </p>
                                            <h3 class="mb-0" id="v-pending-review">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h3>
                                        </div>
                                        <span class="stat-icon bg-warning-subtle text-warning">
                                            <i class="fas fa-hourglass-half"></i>
                                        </span>
                                    </div>
                                    <small class="text-muted" id="v-pending-review-subtitle">Awaiting action</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">
                                                Resolved
                                            </p>
                                            <h3 class="mb-0" id="v-verified-violations">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h3>
                                        </div>
                                        <span class="stat-icon bg-success-subtle text-success">
                                            <i class="fas fa-check-circle"></i>
                                        </span>
                                    </div>
                                    <small class="text-muted" id="v-resolved-violations-subtitle">Completed cases</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100 shadow-sm table-border-green">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <p class="text-muted text-uppercase fw-semibold mb-1">
                                                Enrolled Students
                                            </p>
                                            <h3 class="mb-0" id="v-enrolled-students">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h3>
                                        </div>
                                        <span class="stat-icon bg-info-subtle text-info">
                                            <i class="fas fa-user-graduate"></i>
                                        </span>
                                    </div>
                                    <small class="text-muted" id="v-enrolled-students-subtitle">In your courses</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Violations Table -->
                    <div class="card violations-table-card shadow-sm table-border-green">
                        <div class="card-header bg-white border-bottom">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div>
                                    <h5 class="mb-1 fw-bold">
                                        <i class="fas fa-list-alt me-2 text-primary"></i>Violation Records
                                    </h5>
                                    <p class="text-muted small mb-0">Monitor violations from your enrolled students</p>
                                </div>
                                <div class="d-flex gap-2 align-items-center">
                                    <div class="search-box position-relative">
                                        <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #9ca3af;"></i>
                                        <input type="text" name="violation_table_search" class="form-control ps-5" placeholder="Search student, exam, or type..." style="min-width: 280px;">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student</th>
                                            <th>Section</th>
                                            <th>Exam</th>
                                            <th>Violation Type</th>
                                            <th style="width: 150px;">Date & Time</th>
                                            <th style="width: 120px;">Status</th>
                                            <th style="width: 200px;" class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="v-violations-table-body">
                                        <tr>
                                            <td colspan="7">
                                                <div class="empty-state">
                                                    <i class="fas fa-spinner fa-spin"></i>
                                                    <h6>Loading violations...</h6>
                                                    <p>Fetching violations from your enrolled students</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-3" id="v-violationsPagination">
                                <div class="pagination-toolbar__info text-muted small" id="v-violations-pagination-info">0 - 0 of 0</div>
                                <div class="pagination-toolbar__nav" id="v-violations-pagination-nav" role="navigation" aria-label="Violations pagination">
                                    <button type="button" class="pagination-button" data-action="first" aria-label="First page">
                                        <i class="fas fa-angle-double-left"></i>
                                    </button>
                                    <button type="button" class="pagination-button" data-action="prev" aria-label="Previous page">
                                        <i class="fas fa-angle-left"></i>
                                    </button>
                                    <div class="pagination-pages" id="v-violations-pagination-pages"></div>
                                    <button type="button" class="pagination-button" data-action="next" aria-label="Next page">
                                        <i class="fas fa-angle-right"></i>
                                    </button>
                                    <button type="button" class="pagination-button" data-action="last" aria-label="Last page">
                                        <i class="fas fa-angle-double-right"></i>
                                    </button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <select class="form-select form-select-sm" id="v-violations-items-per-page" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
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
            </div>
        </div>
    </main>

    <!-- Student Grades Modal (List of Submissions) -->
    <div class="modal fade" id="modal-student-grades" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content table-border-green">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-clipboard-list me-2 text-primary"></i>
                        Grades for <span id="modal-student-name" class="fw-bold"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Exam/Assignment</th>
                                    <th>Subject</th>
                                    <th>Submitted</th>
                                    <th>Score</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="student-submissions-body">
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="pagination-toolbar d-flex justify-content-between align-items-center w-100 px-1" id="modal-gradesPagination">
                        <div class="d-flex align-items-center gap-3">
                            <div class="pagination-toolbar__info text-muted small" id="modal-pagination-info">0 - 0 of 0</div>
                        </div>
                        <div class="pagination-toolbar__nav mx-auto" id="modal-pagination-nav">
                            <button type="button" class="pagination-button btn-sm" data-action="first" aria-label="First page">
                                <i class="fas fa-angle-double-left"></i>
                            </button>
                            <button type="button" class="pagination-button btn-sm" data-action="prev" aria-label="Previous page">
                                <i class="fas fa-angle-left"></i>
                            </button>
                            <div class="pagination-pages mx-2" id="modal-pagination-pages"></div>
                            <button type="button" class="pagination-button btn-sm" data-action="next" aria-label="Next page">
                                <i class="fas fa-angle-right"></i>
                            </button>
                            <button type="button" class="pagination-button btn-sm" data-action="last" aria-label="Last page">
                                <i class="fas fa-angle-double-right"></i>
                            </button>
                        </div>
                        <div class="pagination-toolbar__page-size">
                            <select class="form-select form-select-sm" id="modal-pagination-page-size" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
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
    </div>

    <!-- Individual Grading Modal (The Form) -->
    <div class="modal fade" id="modal-grade-submission" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content table-border-green">
                <div class="modal-header">
                    <h5 class="modal-title">Grade Submission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="submission-details">
                    <!-- Dynamic Content -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-1">Student</h6>
                            <div class="fw-bold fs-5" id="grade-student-name"></div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <h6 class="text-muted mb-1">Exam</h6>
                            <div class="fw-bold fs-5" id="grade-exam-title"></div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded text-center">
                                <small class="text-muted d-block">Submitted</small>
                                <span class="fw-bold" id="grade-submission-date"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded text-center">
                                <small class="text-muted d-block">Time Taken</small>
                                <span class="fw-bold" id="grade-time-taken"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded text-center">
                                <small class="text-muted d-block">Auto Score</small>
                                <span class="fw-bold text-primary" id="grade-auto-score"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded text-center">
                                <small class="text-muted d-block">Total Score</small>
                                <span class="fw-bold text-success" id="grade-total-score"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Essay Questions Container -->
                    <div id="essay-questions-container">
                        <ul class="nav nav-pills mb-3" id="essay-questions-tabs" role="tablist"></ul>
                        <div class="tab-content" id="essay-questions-content"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <div class="form-check form-switch me-3">
                        <input class="form-check-input" type="checkbox" id="flag-submission">
                        <label class="form-check-label" for="flag-submission">Flag for Review</label>
                    </div>
                    <button type="button" class="btn btn-primary" id="save-grades-btn">Save Grades</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Details Modal -->
    <div class="modal fade" id="modal-student-details" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Student Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="student-details-loading" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Loading details...</p>
                    </div>
                    <div id="student-details-content" style="display: none;">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h4 id="detail-student-name" class="mb-1"></h4>
                                <p class="text-muted mb-0" id="detail-student-id"></p>
                                <p class="text-muted" id="detail-student-email"></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h5 id="detail-course-name" class="mb-1"></h5>
                                <span class="badge bg-primary" id="detail-course-code"></span>
                            </div>
                        </div>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="card bg-light border-0 h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2">Average Score</h6>
                                        <h3 class="mb-0" id="detail-avg-score"></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light border-0 h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2">Missed Exams</h6>
                                        <h3 class="mb-0" id="detail-missed-exams"></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light border-0 h-100">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted mb-2">Completion</h6>
                                        <h3 class="mb-0" id="detail-completion"></h3>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h5 class="mb-3">Exam History</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Exam</th>
                                        <th>Score</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody id="detail-exam-history"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>
    
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/pagination.js"></script>
    <script src="/NewFolder/faculty/frontend/js/student_management_violations.js?v=<?php echo time(); ?>"></script>
    <script src="/NewFolder/shared/js/recent_activity.js"></script>
    <script>
        (function() {
            'use strict';

            const API_BASE = '/NewFolder/faculty/backend/api/student_progress.php';
            const state = {
                courseId: '',
                courseName: '',
                courseCode: '',
                performance: '',
                search: '',
                page: 1,
                limit: 10,
                total: 0
            };

            const elements = {
                sectionSelectionContainer: document.getElementById('sectionSelectionContainer'),
                sectionCardsGrid: document.getElementById('sectionCardsGrid'),
                managementContent: document.getElementById('managementContent'),
                backToSectionsBtn: document.getElementById('backToSectionsBtn'),
                currentSectionTitle: document.getElementById('currentSectionTitle'),
                currentSectionSubtitle: document.getElementById('currentSectionSubtitle'),
                
                searchInput: document.getElementById('studentSearch'),
                clearSearchBtn: document.getElementById('clearSearchBtn'),
                performanceFilters: document.querySelectorAll('.performance-filter'),
                statTotal: document.getElementById('statTotal'),
                statPassing: document.getElementById('statPassing'),
                statPassingRate: document.getElementById('statPassingRate'),
                statAverage: document.getElementById('statAverage'),
                statRisk: document.getElementById('statRisk'),
                tableBody: document.querySelector('#studentsTable tbody'),
                paginationInfo: document.getElementById('students-pagination-info'),
                paginationPages: document.getElementById('students-pagination-pages'),
                paginationNav: document.getElementById('students-pagination-nav'),
                perPageSelect: document.getElementById('students-items-per-page'),
                refreshBtn: document.getElementById('refreshBtn'),
                placeholder: document.getElementById('studentsPlaceholder'),
                heroExportBtn: document.getElementById('heroExportBtn'),
                heroRefreshBtn: document.getElementById('heroRefreshBtn')
            };

            document.addEventListener('DOMContentLoaded', init);

            function init() {
                loadCourses().then(() => {
                    handleDeepLinking();
                });
                bindEvents();

                // Auto-refresh every 1 second
                setInterval(() => {
                    // Only refresh if a course is selected and the tab is visible
                    // Also avoid refreshing if a modal is open to prevent UX disruption
                    const isModalOpen = document.querySelector('.modal.show');
                    if (state.courseId && !document.hidden && !isModalOpen) {
                        reloadData(false, true);
                    }
                }, 1000);
            }

            function handleDeepLinking() {
                const urlParams = new URLSearchParams(window.location.search);
                const courseId = urlParams.get('course_id') || urlParams.get('section_id');
                const studentId = urlParams.get('student_id');
                const examId = urlParams.get('exam_id');
                const tab = urlParams.get('tab');
                
                const studentName = urlParams.get('student_name');

                // Handle Tab Switching
                if (tab && ['roster', 'violations'].includes(tab)) {
                    if (typeof switchTab === 'function') {
                        switchTab(tab);
                    }
                    
                    // If switching to violations tab and we have a student name, filter the table
                    if (tab === 'violations' && studentName) {
                        setTimeout(() => {
                            const searchInput = document.querySelector('input[name="violation_table_search"]');
                            if (searchInput) {
                                searchInput.value = decodeURIComponent(studentName);
                                // Trigger search
                                if (typeof loadViolationsList === 'function') {
                                    loadViolationsList(1, decodeURIComponent(studentName));
                                } else {
                                    const event = new Event('keyup');
                                    searchInput.dispatchEvent(event);
                                }
                            }
                        }, 500);
                    }
                }

                if (courseId) {
                    // Try to find the course card to get details
                    const card = document.querySelector(`.banner-card[data-id="${courseId}"]`);
                    if (card) {
                        const courseName = card.dataset.name;
                        const courseCode = card.dataset.code;
                        selectCourse(courseId, courseName, courseCode);

                        // Hide the banner since we are in focused mode
                        if (elements.sectionCardsGrid) elements.sectionCardsGrid.style.display = 'none';
                        
                        // Hide static back button to avoid duplicates
                        if (elements.backToSectionsBtn) elements.backToSectionsBtn.style.display = 'none';
                        
                        // Add specific "Back to Section Dashboard" button
                        const headerArea = document.querySelector('.main-content .container-fluid');
                        if (headerArea) {
                             const backBtn = document.createElement('div');
                             backBtn.className = 'mb-3';
                             backBtn.id = 'deepLinkBackBtn';
                             backBtn.innerHTML = `
                                 <a href="/NewFolder/faculty/frontend/views/section_dashboard.php?section_id=${courseId}" class="text-decoration-none text-secondary">
                                     <i class="fas fa-arrow-left me-2"></i>Back to Section Overview
                                 </a>
                             `;
                             
                             headerArea.insertBefore(backBtn, headerArea.firstChild);
                        }

                        // If student ID is present, open their grades
                        if (studentId) {
                            // Wait for students to load? selectCourse triggers loadStudents
                            // But loadStudents is async. We might need to wait or use a callback/promise.
                            // Since selectCourse just calls loadStudents(), we can hook into it if we modify it, 
                            // or just wait a bit, or make loadStudents return a promise.
                            // Let's assume loadStudents returns a promise (it should).
                            // But selectCourse doesn't return the promise.
                            
                            // Let's manually trigger loadStudents and then open modal
                            // state.page = 1; 
                            // loadStudents().then(...) 
                            
                            // Actually selectCourse calls loadStudents().
                            // We can use a one-time event listener or just poll?
                            // Better: modify selectCourse to return a promise, or just call loadStudents explicitly here.
                            
                            // To be safe, let's wait for the table to populate
                            const checkInterval = setInterval(() => {
                                const btn = document.querySelector(`.btn-view-grades[data-student-id="${studentId}"]`);
                                if (btn) {
                                    clearInterval(checkInterval);
                                    const studentName = btn.dataset.studentName;
                                    openStudentGradesModal(studentId, studentName);
                                    
                                    // If examId is also present, we might want to highlight it or filter
                                    if (examId) {
                                        // Wait for modal to load submissions
                                        const subCheckInterval = setInterval(() => {
                                            const subRow = document.querySelector(`#student-submissions-body tr[data-exam-id="${examId}"]`);
                                            
                                            // Check if modal is still open
                                            if (!document.getElementById('modal-student-grades').classList.contains('show')) {
                                                clearInterval(subCheckInterval);
                                                return;
                                            }

                                            if (subRow) {
                                                clearInterval(subCheckInterval);
                                                // Trigger grade button click
                                                const gradeBtn = subRow.querySelector('.btn-grade-submission');
                                                if (gradeBtn) {
                                                    gradeBtn.click();
                                                }
                                            }
                                        }, 500);

                                        // Timeout to stop checking after 10 seconds
                                        setTimeout(() => clearInterval(subCheckInterval), 10000);
                                    }
                                }
                            }, 500);
                            
                            // Timeout to stop checking
                            setTimeout(() => clearInterval(checkInterval), 10000);
                        }
                    }
                }
            }


            function confirmRetake(submissionId) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Allow Retake?',
                        text: "This will permanently delete the student's submission and answers. They will be able to start the exam again.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Yes, allow retake'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            processRetake(submissionId);
                        }
                    });
                } else {
                    if (confirm('Are you sure you want to allow this student to retake the exam? This will delete their current submission and answers permanently.')) {
                        processRetake(submissionId);
                    }
                }
            }

            async function processRetake(submissionId) {
                try {
                    const response = await fetch('/NewFolder/faculty/backend/api/retake_exam.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ submission_id: submissionId })
                    });
                    
                    const data = await response.json();
                    
                    if (data.status === 'success') {
                        showMessage('Retake allowed successfully');
                        if (currentStudentId) {
                            loadStudentSubmissions(currentStudentId);
                        }
                    } else {
                        showMessage(data.message || 'Error processing request', 'error');
                    }
                } catch (error) {
                    console.error('Retake error:', error);
                    showMessage('Network error occurred', 'error');
                }
            }

            function bindEvents() {
                elements.backToSectionsBtn?.addEventListener('click', showSectionSelection);

                // Debounce utility
                function debounce(func, wait) {
                    let timeout;
                    return function(...args) {
                        const context = this;
                        clearTimeout(timeout);
                        timeout = setTimeout(() => func.apply(context, args), wait);
                    };
                }

                const performSearch = debounce(() => {
                    state.search = elements.searchInput.value.trim();
                    state.page = 1;
                    loadStudents();
                }, 400);

                elements.searchInput?.addEventListener('input', (e) => {
                    // Immediate UI update
                    if (elements.clearSearchBtn) {
                        if (elements.searchInput.value.length > 0) {
                            elements.clearSearchBtn.classList.remove('d-none');
                        } else {
                            elements.clearSearchBtn.classList.add('d-none');
                        }
                    }
                    performSearch();
                });

                elements.clearSearchBtn?.addEventListener('click', () => {
                    if (elements.searchInput) {
                        elements.searchInput.value = '';
                        elements.searchInput.focus();
                    }
                    if (elements.clearSearchBtn) elements.clearSearchBtn.classList.add('d-none');
                    state.search = '';
                    state.page = 1;
                    loadStudents();
                });

                elements.performanceFilters?.forEach(btn => {
                    btn.addEventListener('click', () => {
                        elements.performanceFilters.forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        state.performance = btn.dataset.performance || '';
                        state.page = 1;
                        loadStudents();
                    });
                });

                const refreshHandler = () => reloadData(true);
                elements.refreshBtn?.addEventListener('click', refreshHandler);
                elements.heroRefreshBtn?.addEventListener('click', refreshHandler);
                elements.heroExportBtn?.addEventListener('click', handleExport);

                if (elements.perPageSelect) {
                    state.limit = parseInt(elements.perPageSelect.value, 10) || state.limit;
                    elements.perPageSelect.addEventListener('change', () => {
                        state.limit = parseInt(elements.perPageSelect.value, 10) || state.limit;
                        state.page = 1;
                        loadStudents();
                    });
                }
                
                // Submissions Table Delegation (in Modal)
                document.getElementById('student-submissions-body')?.addEventListener('click', (e) => {
                    const btn = e.target.closest('.btn-grade-submission');
                    if (btn) {
                        e.preventDefault();
                        openGradingModal(btn.dataset.id);
                    }
                });

                // View Grades and Details Button Delegation
                elements.tableBody?.addEventListener('click', (e) => {
                    // Handle Grade Button
                    const gradeBtn = e.target.closest('.btn-view-grades');
                    if (gradeBtn) {
                        e.preventDefault();
                        const studentId = gradeBtn.dataset.studentId;
                        const studentName = gradeBtn.dataset.studentName;
                        openStudentGradesModal(studentId, studentName);
                        return;
                    }
                });

                // Save Grades Button
                document.getElementById('save-grades-btn')?.addEventListener('click', saveGrades);

                // Card click delegation
                elements.sectionCardsGrid?.addEventListener('click', (e) => {
                    const card = e.target.closest('.banner-card');
                    if (!card) return;
                    
                    const courseId = card.dataset.id;
                    const courseName = card.dataset.name;
                    const courseCode = card.dataset.code;
                    
                    selectCourse(courseId, courseName, courseCode);
                });
            }
            
            function showSectionSelection() {
                elements.sectionSelectionContainer.classList.remove('d-none');
                elements.managementContent.classList.add('d-none');
                
                // Restore static back button
                if (elements.backToSectionsBtn) elements.backToSectionsBtn.style.display = '';

                state.courseId = '';
                
                // Dispatch deselect event for sidebar stats
                document.dispatchEvent(new CustomEvent('courseDeselected'));
                
                // Ensure grid is visible (fix for deep linking)
                if (elements.sectionCardsGrid) elements.sectionCardsGrid.style.display = '';

                // Clear active states
                elements.sectionCardsGrid.querySelectorAll('.banner-card').forEach(c => c.classList.remove('is-active'));
            }
            
            function selectCourse(id, name, code) {
                state.courseId = id;
                state.courseName = name;
                state.courseCode = code;
                
                // Update UI
                if (elements.currentSectionTitle) elements.currentSectionTitle.textContent = name;
                if (elements.currentSectionSubtitle) elements.currentSectionSubtitle.textContent = code;
                
                // Mark active card
                elements.sectionCardsGrid.querySelectorAll('.banner-card').forEach(c => {
                    if (c.dataset.id === id) c.classList.add('is-active');
                    else c.classList.remove('is-active');
                });
                
                // Switch views
                elements.sectionSelectionContainer.classList.add('d-none');
                elements.managementContent.classList.remove('d-none');
                
                // Load data
                reloadData();
                
                // Also trigger violation tab update if it relies on course filter
                // We might need to manually trigger an event or call a function from the other script
                // For now, let's assume the other script listens to changes or we can dispatch an event
                const event = new CustomEvent('courseSelected', { detail: { courseId: id, courseName: name } });
                document.dispatchEvent(event);
                
                // Update dropdowns in the other tab if they exist (violation tab)
                const violationFilter = document.getElementById('violationCourseFilter');
                if (violationFilter) {
                    violationFilter.value = id;
                    // Trigger change event
                    violationFilter.dispatchEvent(new Event('change'));
                }
            }

            function reloadData(showToast = false, isAutoRefresh = false) {
                if (!state.courseId) return;
                loadOverview(isAutoRefresh);
                loadStudents(isAutoRefresh).then(() => {
                    if (showToast) {
                        showMessage('Data refreshed');
                    }
                });
            }

            function handleExport() {
                if (!state.courseId) {
                    showMessage('Please select a course first');
                    return;
                }
                const params = new URLSearchParams({ action: 'export' });
                if (state.courseId) params.append('course_id', state.courseId);
                if (state.performance) params.append('performance', state.performance);
                if (state.search) params.append('search', state.search);
                window.open(`${API_BASE}?${params.toString()}`, '_blank');
            }

            async function loadCourses() {
                try {
                    const data = await fetchJson(`${API_BASE}?action=courses`);
                    const container = elements.sectionCardsGrid;
                    
                    if (!data?.success || !Array.isArray(data.courses) || data.courses.length === 0) {
                        container.innerHTML = '<div class="text-center w-100 py-5 text-muted">No assigned sections found.</div>';
                        return;
                    }
                    
                    container.innerHTML = data.courses.map(course => {
                        const name = escapeHtml(course.name || 'Unnamed Course');
                        const code = escapeHtml(course.code || '');
                        const initial = (name.charAt(0) || 'C').toUpperCase();
                        
                        // Generate solid color based on ID (Consistent with resources.js)
                        const str = String(course.id || '');
                        let hash = 0;
                        for (let i = 0; i < str.length; i++) {
                            hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
                        }
                        
                        const colors = [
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
                        
                        const grad = colors[hash % colors.length];
                        
                        return `
                        <div class="banner-card" data-id="${course.id}" data-name="${name}" data-code="${code}">
                            <div class="banner-header" style="background:${grad}">
                                <div class="flex-grow-1 me-2">
                                    <div class="banner-title">${name}</div>
                                    <div class="banner-sub">${code}</div>
                                </div>
                                <div class="banner-avatar">${initial}</div>
                            </div>
                            <div class="banner-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-users me-2"></i> ${course.student_count || 0} Students
                                </div>
                                <div class="d-flex align-items-center text-muted small">
                                    <i class="fas fa-clock me-2"></i> Click to manage
                                </div>
                            </div>
                            <div class="banner-footer">
                                <button type="button" class="btn btn-light btn-sm" title="Open"><i class="fas fa-folder-open"></i> Open</button>
                            </div>
                        </div>`;
                    }).join('');
                    
                } catch (error) {
                    console.error('Failed to load courses', error);
                    elements.sectionCardsGrid.innerHTML = '<div class="text-center w-100 py-5 text-danger">Failed to load sections.</div>';
                }
            }

            async function loadOverview(isAutoRefresh = false) {
                if (!isAutoRefresh) setStatsLoading(true);
                try {
                    const params = new URLSearchParams({ action: 'overview' });
                    if (state.courseId) params.append('course_id', state.courseId);
                    const data = await fetchJson(`${API_BASE}?${params.toString()}`);
                    if (!data?.success) throw new Error('Overview request failed');
                    const stats = data.statistics || {};
                    elements.statTotal.textContent = stats.total_students ?? '--';
                    elements.statPassing.textContent = stats.passing_students ?? '--';
                    elements.statPassingRate.textContent = stats.passing_rate ?? '--';
                    elements.statAverage.textContent = stats.class_average ?? '--';
                    elements.statRisk.textContent = stats.at_risk_count ?? '--';
                } catch (error) {
                    console.error(error);
                    elements.statTotal.textContent = elements.statPassing.textContent = '--';
                    elements.statPassingRate.textContent = elements.statAverage.textContent = '--';
                    elements.statRisk.textContent = '--';
                } finally {
                    if (!isAutoRefresh) setStatsLoading(false);
                }
            }

            async function loadStudents(isAutoRefresh = false) {
                if (!isAutoRefresh) setTableLoading(true);
                try {
                    const params = new URLSearchParams({
                        action: 'list',
                        page: state.page,
                        limit: state.limit
                    });
                    if (state.courseId) params.append('course_id', state.courseId);
                    if (state.performance) params.append('performance', state.performance);
                    if (state.search) params.append('search', state.search);

                    const data = await fetchJson(`${API_BASE}?${params.toString()}`);
                    if (!data?.success) throw new Error('Unable to load students');
                    state.total = data.total || 0;
                    renderStudents(data.students || []);
                    renderPagination();
                } catch (error) {
                    console.error(error);
                    renderErrorRow('Unable to load students. Please try again.');
                } finally {
                    if (!isAutoRefresh) setTableLoading(false);
                }
            }

            function renderStudents(students) {
                const tbody = elements.tableBody;
                if (!tbody) return;

                if (!students.length) {
                    renderErrorRow('No students found for the selected filters.');
                    return;
                }

                tbody.innerHTML = '';
                students.forEach((student, index) => {
                    const row = document.createElement('tr');
                    
                    // Avatar Logic (Last, First Initials if no profile pic or if it's a system logo)
                    const profilePic = student.profile_picture;
                    const lowerPic = (profilePic || '').toLowerCase();
                    const isDefault = !profilePic || 
                                      lowerPic.includes('default') || 
                                      lowerPic.includes('logo') || 
                                      lowerPic.includes('seal') || 
                                      lowerPic.includes('insignia') ||
                                      lowerPic.includes('school');

                    const hasProfilePic = profilePic && !isDefault;
                    
                    let initials = '??';
                    if (student.last_name && student.first_name) {
                        initials = (student.last_name.charAt(0) + student.first_name.charAt(0)).toUpperCase();
                    } else if (student.email) {
                        initials = student.email.charAt(0).toUpperCase();
                    }

                    const avatarHtml = hasProfilePic 
                        ? `<img src="/NewFolder/${profilePic}" class="student-avatar" alt="Avatar" onerror="this.parentElement.innerHTML='<div class=\'student-avatar-initials\'>${initials}</div>'">`
                        : `<div class="student-avatar-initials">${initials}</div>`;

                    row.innerHTML = `
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <div class="student-avatar-container">
                                        ${avatarHtml}
                                    </div>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">${escapeHtml(student.first_name)} ${escapeHtml(student.last_name)}</h6>
                                    <small class="text-muted">${escapeHtml(student.email || 'No email')}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="fw-semibold">${formatPercent(student.average_score)}</span>
                        </td>
                        <td>
                            <span class="badge ${student.terminated_count > 0 ? 'bg-danger' : 'bg-light text-dark'} rounded-pill">
                                ${student.terminated_count || 0}
                            </span>
                        </td>
                        <td>
                            <span class="badge ${student.zero_score_count > 0 ? 'bg-warning text-dark' : 'bg-light text-dark'} rounded-pill">
                                ${student.zero_score_count || 0}
                            </span>
                        </td>
                        <td>
                            <span class="badge ${student.missed_count > 0 ? 'bg-secondary' : 'bg-light text-dark'} rounded-pill">
                                ${student.missed_count || 0}
                            </span>
                        </td>
                        <td class="fw-medium">${formatPercent(student.completion_rate)}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <button class="btn btn-sm btn-primary btn-view-grades" 
                                        data-student-id="${student.id}" 
                                        data-student-name="${escapeHtml(student.first_name)} ${escapeHtml(student.last_name)}">
                                    <i class="fas fa-pen me-1"></i>Grade
                                </button>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }

            function renderPagination() {
                const infoEl = elements.paginationInfo;
                const pagesContainer = elements.paginationPages;
                const navContainer = elements.paginationNav;
                if (!infoEl || !pagesContainer || !navContainer) return;

                const start = state.total === 0 ? 0 : (state.page - 1) * state.limit + 1;
                const end = Math.min(state.page * state.limit, state.total);
                
                if (state.total === 0) {
                    infoEl.style.display = 'none';
                } else {
                    infoEl.style.display = 'block';
                    infoEl.textContent = `${start} - ${end} of ${state.total}`;
                }

                const totalPages = Math.ceil(state.total / state.limit) || 1;
                const maxButtons = 5;
                let startPage = Math.max(1, state.page - 2);
                let endPage = Math.min(totalPages, startPage + maxButtons - 1);
                if (endPage - startPage < maxButtons - 1) startPage = Math.max(1, endPage - maxButtons + 1);

                pagesContainer.innerHTML = '';
                const chip = (page, label = null, disabled = false, extra = '') => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = `pagination-page ${extra}`.trim();
                    b.textContent = label ?? String(page);
                    b.disabled = disabled;
                    if (!disabled && !extra.includes('is-ellipsis')) b.onclick = () => { state.page = page; loadStudents(); };
                    return b;
                };
                if (startPage > 1) {
                    pagesContainer.appendChild(chip(1));
                    if (startPage > 2) pagesContainer.appendChild(chip(state.page, '…', true, 'is-ellipsis'));
                }
                for (let p = startPage; p <= endPage; p++) {
                    const b = chip(p);
                    if (p === state.page) { b.classList.add('is-active'); b.disabled = true; }
                    pagesContainer.appendChild(b);
                }
                if (endPage < totalPages) {
                    if (endPage < totalPages - 1) pagesContainer.appendChild(chip(state.page, '…', true, 'is-ellipsis'));
                    pagesContainer.appendChild(chip(totalPages));
                }

                const prevBtn = navContainer.querySelector('[data-action="prev"]');
                const nextBtn = navContainer.querySelector('[data-action="next"]');
                const firstBtn = navContainer.querySelector('[data-action="first"]');
                const lastBtn = navContainer.querySelector('[data-action="last"]');

                if (prevBtn) prevBtn.disabled = state.page === 1;
                if (nextBtn) nextBtn.disabled = state.page === totalPages;
                if (firstBtn) firstBtn.disabled = state.page === 1;
                if (lastBtn) lastBtn.disabled = state.page === totalPages;

                navContainer.onclick = (e) => {
                    const btn = e.target.closest('.pagination-button');
                    if (!btn || btn.disabled) return;
                    const action = btn.dataset.action;
                    let target = state.page;
                    
                    if (action === 'first') target = 1;
                    if (action === 'prev') target = Math.max(1, state.page - 1);
                    if (action === 'next') target = Math.min(totalPages, state.page + 1);
                    if (action === 'last') target = totalPages;
                    
                    if (target !== state.page) {
                        state.page = target; 
                        loadStudents();
                    }
                };
            }

            /*
            function progressBar(value) {
                const width = Math.min(100, Math.max(0, Number(value) || 0));
                const variant = width >= 80 ? 'bg-success' : width >= 70 ? 'bg-warning' : 'bg-danger';
                return `
                    <div class="progress w-100" style="height: 6px;">
                        <div class="progress-bar ${variant}" role="progressbar" style="width: ${width}%;"></div>
                    </div>
                `;
            }
            */

            function renderErrorRow(message) {
                const tbody = elements.tableBody;
                if (!tbody) return;
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">${escapeHtml(message)}</td>
                    </tr>
                `;
            }

            function setTableLoading(isLoading) {
                if (!elements.placeholder) return;
                elements.placeholder.closest('tr').style.display = isLoading ? '' : 'none';
            }

            function setStatsLoading(isLoading) {
                document.querySelectorAll('#statsCards h3').forEach(el => {
                    if (isLoading) {
                        el.classList.add('placeholder-glow');
                    } else {
                        el.classList.remove('placeholder-glow');
                    }
                });
            }

            async function fetchJson(url) {
                const response = await fetch(url, { credentials: 'include' });
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            }

            function escapeHtml(str = '') {
                return String(str)
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#39;');
            }

            function formatPercent(value) {
                const num = Number(value);
                return Number.isFinite(num) ? `${num.toFixed(1)}%` : '—';
            }

            function debounce(fn, delay) {
                let timeout;
                return (...args) => {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => fn.apply(null, args), delay);
                };
            }

            // --- Grading Modal Logic ---

            const GRADING_API = {
                SUBMISSIONS: '/NewFolder/faculty/backend/api/get_submissions.php',
                DETAILS: '/NewFolder/faculty/backend/api/get_submission_details.php',
                SAVE: '/NewFolder/faculty/backend/api/save_grades.php'
            };

            let currentSubmissionId = null;
            let currentStudentId = null;

            function openStudentGradesModal(studentId, studentName) {
                currentStudentId = studentId;
                document.getElementById('modal-student-name').textContent = studentName;
                const modalEl = document.getElementById('modal-student-grades');
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
                loadStudentSubmissions(studentId, 1);
            }

            function openStudentDetailsModal(studentId, studentName) {
                currentStudentId = studentId;
                const modalEl = document.getElementById('modal-student-details');
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
                
                // Reset and show loading
                document.getElementById('student-details-loading').style.display = 'block';
                document.getElementById('student-details-content').style.display = 'none';
                document.getElementById('detail-student-name').textContent = studentName || 'Student Details';
                
                // Fetch details
                fetch(`${API_BASE}?action=details&student_id=${studentId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const s = data.student;
                            // Populate Info
                            document.getElementById('detail-student-name').textContent = `${s.first_name} ${s.last_name}`;
                            document.getElementById('detail-student-id').textContent = s.student_id || s.id_number || '—';
                            document.getElementById('detail-student-email').textContent = s.email || '—';
                            document.getElementById('detail-course-name').textContent = s.course_name || '—';
                            document.getElementById('detail-course-code').textContent = s.course_code || '—';
                            
                            // Populate Stats
                            document.getElementById('detail-avg-score').textContent = formatPercent(s.average_score);
                            document.getElementById('detail-missed-exams').textContent = s.missed_exams || '0';
                            document.getElementById('detail-completion').textContent = formatPercent(s.completion_rate);
                            
                            // Populate Exam History
                            const historyBody = document.getElementById('detail-exam-history');
                            historyBody.innerHTML = '';
                            if (s.exam_history && s.exam_history.length > 0) {
                                s.exam_history.forEach(exam => {
                                    const row = document.createElement('tr');
                                    row.innerHTML = `
                                        <td>${escapeHtml(exam.exam_title)}</td>
                                        <td>${exam.score}</td>
                                        <td>${formatDate(exam.completed_at)}</td>
                                    `;
                                    historyBody.appendChild(row);
                                });
                            } else {
                                historyBody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No completed exams found.</td></tr>';
                            }
                            
                            // Show content
                            document.getElementById('student-details-loading').style.display = 'none';
                            document.getElementById('student-details-content').style.display = 'block';
                        } else {
                            console.error('Details error:', data.message);
                            document.getElementById('student-details-loading').innerHTML = `<p class="text-danger">Error: ${data.message}</p>`;
                        }
                    })
                    .catch(err => {
                        console.error('Fetch error:', err);
                        document.getElementById('student-details-loading').innerHTML = '<p class="text-danger">Failed to load details.</p>';
                    });
            }

            async function loadStudentSubmissions(studentId, page = 1) {
                const pageSizeSelect = document.getElementById('modal-pagination-page-size');
                const limit = parseInt(pageSizeSelect?.value || '10', 10);
                const tbody = document.getElementById('student-submissions-body');
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 mb-0">Loading submissions...</p></td></tr>';

                try {
                    const url = `${GRADING_API.SUBMISSIONS}?student_id=${studentId}&section_id=${state.courseId}&page=${page}&limit=${limit}`;
                    const data = await fetchJson(url);
                    
                    if (data.status === 'success') {
                        renderStudentSubmissionsTable(data.data);

                        const pagination = data.pagination || {};
                        const infoEl = document.getElementById('modal-pagination-info');
                        const pagesContainer = document.getElementById('modal-pagination-pages');
                        const navContainer = document.getElementById('modal-pagination-nav');

                        if (infoEl && pagesContainer && navContainer) {
                            const totalItems = pagination.total ?? 0;
                            const perPage = pagination.per_page ?? limit;
                            const currentPage = pagination.current_page ?? 1;
                            const totalPages = pagination.total_pages ?? Math.max(1, Math.ceil(totalItems / perPage));

                            const start = totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1;
                            const end = Math.min(currentPage * perPage, totalItems);
                            infoEl.textContent = `${start} - ${end} of ${totalItems}`;

                            pagesContainer.innerHTML = '';
                            const maxButtons = 5;
                            let startPage = Math.max(1, currentPage - 2);
                            let endPage = Math.min(totalPages, startPage + maxButtons - 1);
                            if (endPage - startPage < maxButtons - 1) {
                                startPage = Math.max(1, endPage - maxButtons + 1);
                            }

                            const chip = (page, label, disabled, extra) => {
                                const b = document.createElement('button');
                                b.type = 'button';
                                b.className = `pagination-page ${extra || ''}`.trim();
                                b.textContent = label || String(page);
                                b.disabled = !!disabled;
                                if (!b.disabled && !(extra || '').includes('is-ellipsis')) {
                                    b.addEventListener('click', () => loadStudentSubmissions(studentId, page));
                                }
                                return b;
                            };

                            if (startPage > 1) {
                                pagesContainer.appendChild(chip(1));
                                if (startPage > 2) {
                                    pagesContainer.appendChild(chip(currentPage, '…', true, 'is-ellipsis'));
                                }
                            }

                            for (let p = startPage; p <= endPage; p++) {
                                const b = chip(p);
                                if (p === currentPage) {
                                    b.classList.add('is-active');
                                    b.disabled = true;
                                }
                                pagesContainer.appendChild(b);
                            }

                            if (endPage < totalPages) {
                                if (endPage < totalPages - 1) {
                                    pagesContainer.appendChild(chip(currentPage, '…', true, 'is-ellipsis'));
                                }
                                pagesContainer.appendChild(chip(totalPages));
                            }

                            const firstBtn = navContainer.querySelector('[data-action="first"]');
                            const prevBtn = navContainer.querySelector('[data-action="prev"]');
                            const nextBtn = navContainer.querySelector('[data-action="next"]');
                            const lastBtn = navContainer.querySelector('[data-action="last"]');

                            [firstBtn, prevBtn].forEach(b => b && (b.disabled = currentPage === 1));
                            [nextBtn, lastBtn].forEach(b => b && (b.disabled = currentPage === totalPages));

                            navContainer.onclick = (e) => {
                                const btn = e.target.closest('.pagination-button');
                                if (!btn || btn.disabled) return;
                                const action = btn.dataset.action;
                                const target = action === 'first'
                                    ? 1
                                    : action === 'prev'
                                        ? Math.max(1, currentPage - 1)
                                        : action === 'next'
                                            ? Math.min(totalPages, currentPage + 1)
                                            : totalPages;
                                loadStudentSubmissions(studentId, target);
                            };
                        }

                        if (pageSizeSelect) {
                            pageSizeSelect.onchange = () => loadStudentSubmissions(studentId, 1);
                        }
                    } else {
                        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load submissions.</td></tr>';
                    }
                } catch (error) {
                    console.error(error);
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Error loading submissions.</td></tr>';
                }
            }

            function renderStudentSubmissionsTable(submissions) {
                const tbody = document.getElementById('student-submissions-body');
                tbody.innerHTML = '';

                if (!submissions || submissions.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No submissions found for this student.</td></tr>';
                    return;
                }

                submissions.forEach(sub => {
                    const row = document.createElement('tr');
                    row.dataset.examId = sub.exam_id;
                    
                    let statusBadge = '';
                    if (sub.is_flagged == 1 || sub.status === 'flagged') {
                        statusBadge = '<span class="badge bg-danger">Flagged</span>';
                    } else {
                        switch (sub.status) {
                            case 'pending': statusBadge = '<span class="badge bg-info text-dark">Pending</span>'; break;
                            case 'partially_graded': statusBadge = '<span class="badge bg-warning text-dark">Partially Graded</span>'; break;
                            case 'graded': statusBadge = '<span class="badge bg-success">Graded</span>'; break;
                            case 'terminated': statusBadge = '<span class="badge bg-danger">Terminated</span>'; break;
                            default: statusBadge = `<span class="badge bg-secondary">${sub.status}</span>`;
                        }
                    }

                    row.innerHTML = `
                        <td><span class="fw-medium">${escapeHtml(sub.exam_title)}</span></td>
                        <td>${escapeHtml(sub.subject_name)}</td>
                        <td>${formatDateTime(sub.submission_date)}</td>
                        <td>${sub.total_score || 0} / ${sub.total_possible || 0}</td>
                        <td>${statusBadge}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-primary btn-grade-submission" data-id="${sub.id}">
                                <i class="fas fa-pen-square me-1"></i>Grade
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }

            async function openGradingModal(submissionId) {
                currentSubmissionId = submissionId;
                const modalEl = document.getElementById('modal-grade-submission');
                
                // Show loading state in modal
                document.getElementById('submission-details').style.opacity = '0.5';
                
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();

                try {
                    const url = `${GRADING_API.DETAILS}?submission_id=${submissionId}`;
                    const data = await fetchJson(url);
                    
                    if (data.status === 'success') {
                        populateGradingForm(data.data);
                    } else {
                        throw new Error(data.message || 'Failed to load details');
                    }
                } catch (error) {
                    console.error(error);
                    showMessage('Error loading submission details', 'error');
                    modal.hide();
                } finally {
                    document.getElementById('submission-details').style.opacity = '1';
                }
            }

            function populateGradingForm(data) {
                // Header Info
                document.getElementById('grade-student-name').textContent = data.student_name;
                document.getElementById('grade-exam-title').textContent = data.exam_title;
                document.getElementById('grade-submission-date').textContent = formatDateTime(data.submission_date);
                document.getElementById('grade-time-taken').textContent = data.time_taken || 'N/A';
                document.getElementById('grade-auto-score').textContent = `${data.auto_graded_score} / ${data.auto_graded_total}`;
                document.getElementById('grade-total-score').textContent = `${data.total_score} / ${data.total_possible}`;
                
                document.getElementById('flag-submission').checked = data.status === 'flagged';

                // Essay Questions
                const container = document.getElementById('essay-questions-container');
                const tabsContainer = document.getElementById('essay-questions-tabs');
                const contentContainer = document.getElementById('essay-questions-content');
                tabsContainer.innerHTML = '';
                contentContainer.innerHTML = '';

                if (!data.essay_questions || data.essay_questions.length === 0) {
                    container.style.display = 'none';
                    return;
                }
                
                container.style.display = 'block';

                data.essay_questions.forEach((q, index) => {
                    const isActive = index === 0;
                    const qId = q.id;
                    
                    // Tab
                    const tabBtn = document.createElement('button');
                    tabBtn.className = `nav-link ${isActive ? 'active' : ''}`;
                    tabBtn.id = `tab-${qId}`;
                    tabBtn.dataset.bsToggle = 'pill';
                    tabBtn.dataset.bsTarget = `#content-${qId}`;
                    tabBtn.type = 'button';
                    tabBtn.role = 'tab';
                    tabBtn.textContent = `Question ${index + 1}`;
                    const li = document.createElement('li');
                    li.className = 'nav-item me-1';
                    li.appendChild(tabBtn);
                    tabsContainer.appendChild(li);

                    // Content
                    const pane = document.createElement('div');
                    pane.className = `tab-pane fade ${isActive ? 'show active' : ''}`;
                    pane.id = `content-${qId}`;
                    pane.role = 'tabpanel';
                    
                    pane.innerHTML = `
                        <div class="card mb-3">
                            <div class="card-header bg-light fw-bold">Question</div>
                            <div class="card-body">${q.question_text}</div>
                        </div>
                        <div class="card mb-3 border-primary">
                            <div class="card-header bg-primary text-white fw-bold">Student Answer</div>
                            <div class="card-body">${q.student_answer}</div>
                        </div>
                        ${q.sample_answer ? `
                        <div class="card mb-3">
                            <div class="card-header bg-success-subtle fw-bold">Sample Answer</div>
                            <div class="card-body">${q.sample_answer}</div>
                        </div>` : ''}
                        
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">Score (Max: ${q.max_score})</label>
                                        <input type="number" class="form-control grading-score-input" 
                                               data-question-id="${qId}" 
                                               min="0" max="${q.max_score}" 
                                               value="${q.score || 0}">
                                    </div>
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label fw-bold">Feedback</label>
                                        <textarea class="form-control grading-feedback-input" 
                                                  data-question-id="${qId}" 
                                                  rows="2">${q.feedback || ''}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    contentContainer.appendChild(pane);
                });
            }

            async function saveGrades() {
                if (!currentSubmissionId) return;

                const btn = document.getElementById('save-grades-btn');
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';

                try {
                    const grades = {
                        submission_id: currentSubmissionId,
                        flagged: document.getElementById('flag-submission').checked,
                        question_grades: []
                    };

                    document.querySelectorAll('.grading-score-input').forEach(input => {
                        const qId = input.dataset.questionId;
                        const score = input.value;
                        const feedback = document.querySelector(`.grading-feedback-input[data-question-id="${qId}"]`)?.value || '';
                        grades.question_grades.push({ question_id: qId, score, feedback });
                    });

                    // Use jQuery ajax for POST because fetchJson is GET-centric in this file or needs modifying
                    // But I can use fetch directly
                    const formData = new FormData();
                    // API expects JSON or form data? grading.js uses data object which jQuery serializes.
                    // save_grades.php likely expects POST fields.
                    // Let's use URLSearchParams for simple POST or JSON if the backend supports it.
                    // grading.js sends object. jQuery sends as x-www-form-urlencoded by default.
                    // Arrays in x-www-form-urlencoded are tricky (question_grades[0][question_id]).
                    
                    // To be safe and match jQuery behavior:
                    const params = new URLSearchParams();
                    params.append('submission_id', grades.submission_id);
                    params.append('flagged', grades.flagged);
                    grades.question_grades.forEach((g, i) => {
                        params.append(`question_grades[${i}][question_id]`, g.question_id);
                        params.append(`question_grades[${i}][score]`, g.score);
                        params.append(`question_grades[${i}][feedback]`, g.feedback);
                    });

                    const response = await fetch(GRADING_API.SAVE, {
                        method: 'POST',
                        body: params
                    });
                    
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        showMessage('Grades saved successfully');
                        // Close grading modal
                        const gradingModalEl = document.getElementById('modal-grade-submission');
                        const gradingModal = bootstrap.Modal.getInstance(gradingModalEl);
                        gradingModal.hide();
                        
                        // Refresh submissions list in the first modal
                        // We need to find the studentId again? Or just reload the list if we know which one it was.
                        // We can't easily access the student ID from here unless we stored it.
                        // But loadStudentSubmissions uses state.courseId and the passed studentId.
                        // Let's just refresh the specific row if possible, or reload the whole list if we store studentId.
                        // For now, simple success is enough. The user can reopen to see changes.
                    } else {
                        throw new Error(result.message || 'Failed to save');
                    }
                } catch (error) {
                    console.error(error);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', 'Failed to save grades', 'error');
                    } else {
                        alert('Failed to save grades');
                    }
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            }

            function formatDate(dateStr) {
                if (!dateStr) return '—';
                const d = new Date(dateStr);
                if (isNaN(d.getTime())) return '—';

                // Format: M d, Y (e.g. Oct 24, 2023)
                const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const month = months[d.getMonth()];
                const day = String(d.getDate()).padStart(2, '0');
                const year = d.getFullYear();
                
                return `${month} ${day}, ${year}`;
            }

            function formatDateTime(dateStr) {
                if (!dateStr) return '—';
                const d = new Date(dateStr);
                if (isNaN(d.getTime())) return '—';

                // Format: M d, Y h:i A (e.g. Oct 24, 2023 10:30 AM)
                const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const month = months[d.getMonth()];
                const day = String(d.getDate()).padStart(2, '0');
                const year = d.getFullYear();
                let hour = d.getHours();
                const ampm = hour >= 12 ? 'PM' : 'AM';
                hour = hour % 12;
                hour = hour ? hour : 12;
                const hourStr = String(hour).padStart(2, '0');
                const min = String(d.getMinutes()).padStart(2, '0');

                return `${month} ${day}, ${year} ${hourStr}:${min} ${ampm}`;
            }

            function showMessage(text, icon = 'success') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        position: 'top-end',
                        icon: 'success',
                        title: text,
                        showConfirmButton: false,
                        timer: 1200
                    });
                }
            }
        })();
    </script>
    
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Load Page Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/student_progress.js?v=<?php echo time(); ?>"></script>
    <script src="/NewFolder/faculty/frontend/js/violation_reports.js?v=<?php echo time(); ?>"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js?v=<?php echo time(); ?>"></script>
</body>

</html>
