<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);
// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'reports';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";</script>
    <title>Reports Dashboard - Admin Dashboard</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <style>
        :root {
            --reports-accent: var(--primary-color, #6b7280);
            --reports-accent-hover: var(--primary-dark, #4b5563);
            --reports-accent-light: rgba(107, 114, 128, 0.12);
            --card-border-radius: 12px;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            --header-font-weight: 600;
        }

        body {
            background-color: #f3f4f6; /* Lighter background */
        }

        /* Modern Stat Card Design */
        .modern-stat-card {
            background: #fff;
            border: 1px solid #000;
            border-radius: 12px;
            padding: 1.5rem;
            color: #1f2937;
            position: relative !important;
            overflow: hidden;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: var(--card-shadow);
        }
        
        .modern-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .modern-stat-card .card-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            color: #6b7280;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
            display: block;
            position: relative;
            z-index: 2;
            width: 50% !important;
        }

        .modern-stat-card .card-value {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            color: #111827;
            position: relative;
            z-index: 2;
            width: 50% !important;
        }

        .modern-stat-card .card-icon-box {
            position: absolute !important;
            top: 0 !important;
            right: 0 !important;
            width: 50% !important;
            height: 100% !important;
            background: transparent !important;
            border-radius: 0 12px 12px 0;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 3.5rem !important;
            box-shadow: none;
            z-index: 1;
        }

        .modern-stat-card .card-footer-text {
            font-size: 0.85rem;
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            z-index: 2;
            width: 50% !important;
        }

        /* Dark Mode Overrides for Modern Cards */
        [data-bs-theme='dark'] .modern-stat-card {
            background: #1a1a1a;
            border: 1px solid #198754;
            color: #fff;
            box-shadow: none;
        }
        
        [data-bs-theme='dark'] .modern-stat-card:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
        }

        [data-bs-theme='dark'] .modern-stat-card .card-label {
            color: #9ca3af;
        }

        [data-bs-theme='dark'] .modern-stat-card .card-value {
            color: #fff;
        }

        [data-bs-theme='dark'] .modern-stat-card .card-icon-box {
            background: transparent !important;
            box-shadow: none;
        }

        [data-bs-theme='dark'] .modern-stat-card .card-footer-text {
            color: #9ca3af;
        }

        /* Specific Colors - Theme Independent where possible, or specific overrides */
        .modern-stat-card.purple-theme .card-value { color: #7c3aed; } /* Darker purple for light mode */
        [data-bs-theme='dark'] .modern-stat-card.purple-theme .card-value { color: #a78bfa; }
        .modern-stat-card.purple-theme .card-icon-box { color: #7c3aed; }
        [data-bs-theme='dark'] .modern-stat-card.purple-theme .card-icon-box { color: #a78bfa; }

        .modern-stat-card.blue-theme .card-value { color: #2563eb; } /* Darker blue */
        [data-bs-theme='dark'] .modern-stat-card.blue-theme .card-value { color: #60a5fa; }
        .modern-stat-card.blue-theme .card-icon-box { color: #2563eb; }
        [data-bs-theme='dark'] .modern-stat-card.blue-theme .card-icon-box { color: #60a5fa; }

        .modern-stat-card.red-theme .card-value { color: #dc2626; }
        [data-bs-theme='dark'] .modern-stat-card.red-theme .card-value { color: #f87171; }
        .modern-stat-card.red-theme .card-icon-box { color: #dc2626; }
        [data-bs-theme='dark'] .modern-stat-card.red-theme .card-icon-box { color: #f87171; }

        .modern-stat-card.green-theme .card-value { color: #059669; }
        [data-bs-theme='dark'] .modern-stat-card.green-theme .card-value { color: #34d399; }
        .modern-stat-card.green-theme .card-icon-box { color: #059669; }
        [data-bs-theme='dark'] .modern-stat-card.green-theme .card-icon-box { color: #34d399; }

        .modern-stat-card.yellow-theme .card-value { color: #d97706; }
        [data-bs-theme='dark'] .modern-stat-card.yellow-theme .card-value { color: #fbbf24; }
        .modern-stat-card.yellow-theme .card-icon-box { color: #d97706; }
        [data-bs-theme='dark'] .modern-stat-card.yellow-theme .card-icon-box { color: #fbbf24; }
        
        .modern-stat-card.teal-theme .card-value { color: #0d9488; }
        [data-bs-theme='dark'] .modern-stat-card.teal-theme .card-value { color: #2dd4bf; }
        .modern-stat-card.teal-theme .card-icon-box { color: #0d9488; }
        [data-bs-theme='dark'] .modern-stat-card.teal-theme .card-icon-box { color: #2dd4bf; }

        /* Modernized Cards */
        .card {
            border: 1px solid #000;
            border-radius: var(--card-border-radius);
            box-shadow: var(--card-shadow);
            background: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        [data-bs-theme='dark'] .card {
            background-color: #1a1a1a;
            border: 1px solid #198754;
        }
        .card-header {
            background-color: transparent;
            border-bottom: 1px solid rgba(229, 231, 235, 0.5);
            padding: 1.25rem 1.5rem;
        }
        .card-title {
            font-weight: var(--header-font-weight);
            color: #1f2937;
            font-size: 1.1rem;
        }
        .card-body {
            padding: 1.5rem;
        }

        /* Chart Containers - Improved spacing */
        .chart-container {
            position: relative;
            height: 320px; /* Slightly taller */
            width: 100%;
        }

        /* Nav Tabs - Modern Rectangular Style (Green/Black Theme) */
        .nav-tabs {
            border-bottom: none;
            gap: 0;
            background-color: #000; /* Black container */
            padding: 4px;
            border-radius: 8px; /* Rectangular */
            display: flex !important;
            width: 100% !important;
            flex-wrap: nowrap !important;
            border: 1px solid #198754; /* Green border */
        }
        .nav-tabs .nav-item {
            flex: 1;
            text-align: center;
            display: flex; /* Ensure li fills height */
        }
        .nav-tabs .nav-link {
            border: 1px solid transparent;
            border-radius: 6px; /* Rectangular pill */
            color: #9ca3af;
            font-weight: 500;
            padding: 0.5rem 1.5rem;
            background-color: transparent;
            margin-bottom: 0;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .nav-tabs .nav-link:hover {
            background-color: rgba(25, 135, 84, 0.1);
            color: #fff;
        }
        .nav-tabs .nav-link.active {
            background-color: #000;
            color: #fff;
            border: 1px solid #198754; /* Green border */
            box-shadow: 0 0 8px rgba(25, 135, 84, 0.2);
        }

        /* Dark Mode for Tabs (Same as Light Mode for this specific element) */
        [data-bs-theme='dark'] .nav-tabs {
            background-color: #000;
            border-color: #198754;
        }
        [data-bs-theme='dark'] .nav-tabs .nav-link {
            color: #9ca3af;
        }
        [data-bs-theme='dark'] .nav-tabs .nav-link:hover {
            background-color: rgba(25, 135, 84, 0.1);
            color: #fff;
        }
        [data-bs-theme='dark'] .nav-tabs .nav-link.active {
            background-color: #000;
            color: #fff;
            border: 1px solid #198754;
        }

        /* Stat Cards - Refined */
        .stat-card {
            border: 1px solid rgba(0,0,0,0.04);
            border-top: none; /* Remove colored top border for cleaner look */
            background: #fff;
        }

        /* Performance Card Styles */
        .performance-card {
            border: 1px solid #000 !important; /* Black for light mode */
        }
        
        [data-bs-theme='dark'] .performance-card {
            border: 1px solid #198754 !important; /* Green for dark mode */
        }

        .stat-card .card-body {
            padding: 1.5rem;
        }
        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px; /* Softer radius */
            font-size: 1.25rem;
        }
        
        /* Grid Styles for Sections */
        .banner-track {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px; /* Increased gap */
            padding: 4px; /* Prevent shadow clip */
            overflow-x: visible;
            scroll-snap-type: none;
            margin-bottom: 2rem;
        }
        
        .banner-card {
            scroll-snap-align: unset;
            flex: none;
            max-width: none;
            width: 100%;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #000;
            background: #fff;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        [data-bs-theme='dark'] .banner-card {
            background: #1a1a1a;
            border: 2px solid #00573f;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        }

        [data-bs-theme='dark'] .banner-body {
            background: #1a1a1a;
            color: #e0e0e0;
        }

        [data-bs-theme='dark'] .banner-info-row {
            color: #fff !important;
        }

        [data-bs-theme='dark'] .banner-body .text-muted {
            color: #9ca3af !important;
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .banner-track {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 576px) {
            .banner-track {
                grid-template-columns: 1fr;
            }
        }

        .banner-card:hover { 
            transform: translateY(-4px); 
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            border-color: #d1d5db;
        }
        .banner-header { 
            position: relative; 
            min-height: 110px; 
            padding: 1.25rem; 
            color: #fff; 
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            background: linear-gradient(145deg, #374151, #1f2937); /* Darker, more professional gradient */
        }
        .banner-title { font-weight: 700; font-size: 1.2rem; line-height: 1.3; margin: 0; color: #fff; }
        .banner-sub { font-size: 0.95rem; opacity: 0.9; margin-top: 0.25rem; color: #f3f4f6; }
        .banner-avatar { 
            width: 48px; 
            height: 48px; 
            border-radius: 12px; 
            background: rgba(255,255,255,0.15); 
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255,255,255,0.2); 
            display: grid; 
            place-items: center; 
            color: #fff; 
            font-weight: 700; 
            font-size: 1.2rem;
        }
        .banner-body { min-height: 70px; background: #fff; padding-top: 0.5rem; }
        .banner-card.is-active { 
            outline: 2px solid #10b981; 
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15); 
        }

        .report-card {
            transition: transform 0.2s ease-in-out;
            height: 100%;
        }
        .report-card:hover {
            transform: translateY(-2px); /* Subtle lift */
        }

        .filter-dropdown, .date-range-picker {
            border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(229, 231, 235, 1);
        }

        /* Table Styling */
        .table thead th {
            background-color: #f9fafb;
            color: #4b5563;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 0.75rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        .table tbody td {
            padding: 1rem 1.5rem;
            vertical-align: middle;
            color: #374151;
            border-bottom: 1px solid #f3f4f6;
        }
        .table-hover tbody tr:hover {
            background-color: #f9fafb;
        }

        /* Dark Mode Table Overrides */
        [data-bs-theme='dark'] .table thead th {
            background-color: #1a1a1a;
            color: #ffffff;
            border-bottom-color: #374151;
        }
        [data-bs-theme='dark'] .table tbody td {
            color: #e0e0e0;
            border-bottom-color: #374151;
        }
        [data-bs-theme='dark'] .table tbody td .text-muted {
            color: #adb5bd !important;
        }
        [data-bs-theme='dark'] .table-hover tbody tr:hover {
            background-color: #2d2d2d;
        }

        /* Dark Mode Card Title Override */
        [data-bs-theme='dark'] .card-title {
            color: #ffffff !important;
        }

    </style>
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="admin-dashboard">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="hero-text">
                    <h1 class="mb-0" id="reportTitle">Reports Dashboard</h1>
                    <p class="lead mt-2">View and analyze system performance and statistics.</p>
                </div>
                <div class="hero-actions d-flex align-items-center">
                    <button class="btn btn-secondary rounded-pill px-4 me-2" id="refreshReportsBtn">
                        <i class="fas fa-sync-alt me-2"></i> Refresh
                    </button>
                    <button class="btn btn-light rounded-pill px-4 fw-bold d-none" id="backToSections">
                        <i class="fas fa-arrow-left me-2"></i> Back to Sections
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Section Selection Banner -->
            <div id="sectionCardsHome" class="mb-4">
                <div class="row g-3">
                    <div class="col-12">
                        <div id="sectionBannerGrid" class="banner-track">
                            <div class="text-muted p-3">Loading sections...</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Global/Section Stats (Hidden initially) -->
            <div id="reportsContent" class="d-none">
                <!-- Header moved to Hero -->

                <div class="row mb-4">
                <div class="col-md-3">
                    <div class="modern-stat-card blue-theme">
                        <span class="card-label">Active Exams</span>
                        <div class="card-value" id="stat-total-exams">--</div>
                        <div class="card-icon-box">
                            <i class="fas fa-file-alt"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="modern-stat-card green-theme">
                        <span class="card-label">Active Students</span>
                        <div class="card-value" id="stat-active-students">--</div>
                        <div class="card-icon-box">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="modern-stat-card yellow-theme">
                        <span class="card-label">Average Score</span>
                        <div class="card-value" id="stat-avg-score">--%</div>
                        <div class="card-icon-box">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="modern-stat-card teal-theme">
                        <span class="card-label">Pass Rate</span>
                        <div class="card-value" id="stat-pass-rate">--%</div>
                        <div class="card-icon-box">
                            <i class="fas fa-trophy"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters (Removed as requested) -->
            <!-- 
            <div class="row mb-4">
                ...
            </div>
            -->

            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs mb-4 w-100" id="reportTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="performance-tab" data-bs-toggle="tab" data-bs-target="#performance" type="button" role="tab">Performance</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="violations-tab" data-bs-toggle="tab" data-bs-target="#violations-tab-pane" type="button" role="tab">Violations</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="top-performing-tab" data-bs-toggle="tab" data-bs-target="#top-performing" type="button" role="tab">Top Performing</button>
                </li>
            </ul>

            <div class="tab-content" id="reportTabsContent">
                <!-- Performance Tab -->
                <div class="tab-pane fade show active" id="performance" role="tabpanel">
                    <div class="card performance-card shadow-sm">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">Performance Analytics</h5>
                            <div class="d-flex gap-2">
                                <button class="btn btn-light btn-sm border shadow-sm" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v text-muted"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-download me-2"></i>Download Report</a></li>
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-expand me-2"></i>Fullscreen</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-8 mb-4 mb-lg-0">
                                    <h6 class="text-muted mb-3 text-uppercase small fw-bold">Monthly Average Scores & Pass Rates</h6>
                                    <div class="chart-container" style="height: 300px;">
                                        <canvas id="performanceChart"></canvas>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <h6 class="text-muted mb-3 text-uppercase small fw-bold">Score Distribution</h6>
                                    <div class="chart-container" style="height: 300px;">
                                        <canvas id="scoreDistributionChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Optional Footer if needed -->
                        <!-- <div class="card-footer bg-white py-3 border-top"></div> -->
                    </div>
                </div>

                <!-- Violations Tab -->
                <div class="tab-pane fade" id="violations-tab-pane" role="tabpanel">
                    <div class="row" id="violations">
                        <div class="col-12 mb-3">
                            <h4 class="d-flex align-items-center gap-2">
                                <i class="fas fa-exclamation-triangle text-danger"></i>
                                Violations Analytics
                                <span class="badge bg-secondary ms-2" id="vio-total-badge">--</span>
                            </h4>
                            <p class="text-muted mb-0">Integrated from Violation History into the Reports dashboard.</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-danger bg-opacity-10">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Pending Review</h6>
                                            <h3 class="mb-0" id="vio-pending">--</h3>
                                        </div>
                                        <div class="stat-icon bg-danger bg-opacity-10">
                                            <i class="fas fa-hourglass-half text-danger"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-warning bg-opacity-10">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Violation Rate</h6>
                                            <h3 class="mb-0" id="vio-rate">--</h3>
                                        </div>
                                        <div class="stat-icon bg-warning bg-opacity-10">
                                            <i class="fas fa-percentage text-warning"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-primary bg-opacity-10">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Repeat Offenders</h6>
                                            <h3 class="mb-0" id="vio-repeat">--</h3>
                                        </div>
                                        <div class="stat-icon bg-primary bg-opacity-10">
                                            <i class="fas fa-user-times text-primary"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-info bg-opacity-10">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Total Violations</h6>
                                            <h3 class="mb-0" id="vio-total">--</h3>
                                        </div>
                                        <div class="stat-icon bg-info bg-opacity-10">
                                            <i class="fas fa-list-alt text-info"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8 mb-3">
                            <div class="card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Monthly Violation Reports</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="vioTrendChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Violation History</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                                        <table class="table table-hover mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Exam</th>
                                                    <th>Type</th>
                                                    <th>Time</th>
                                                </tr>
                                            </thead>
                                            <tbody id="vioHistoryBody">
                                                <tr><td colspan="4" class="text-center text-muted py-3">Loading...</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Performing Tab -->
                <div class="tab-pane fade" id="top-performing" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card report-card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Top Performing Subjects</h5>
                                    <span class="badge bg-success">Updated</span>
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush" id="top-subjects-list">
                                        <div class="text-center py-3 text-muted">Loading...</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Top Departments (Violations)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Department</th>
                                                    <th>Violations</th>
                                                    <th>Rate</th>
                                                </tr>
                                            </thead>
                                            <tbody id="vioTopDepartments"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div><!-- End Reports Content -->
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <?php include $basePath . '/footer.php'; ?>
    </footer>

    <!-- Export Report Modal -->
    <div class="modal fade" id="exportReportModal" tabindex="-1" aria-labelledby="exportReportModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exportReportModalLabel">Export Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="exportReportForm">
                        <div class="mb-3">
                            <label for="exportFormat" class="form-label">Format</label>
                            <select class="form-select" id="exportFormat" required>
                                <option value="pdf">PDF</option>
                                <option value="excel">Excel</option>
                                <option value="csv">CSV</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="exportRange" class="form-label">Date Range</label>
                            <select class="form-select" id="exportRange" required>
                                <option value="7">Last 7 days</option>
                                <option value="30">Last 30 days</option>
                                <option value="90">Last 90 days</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>
                        <div id="customRangeContainer" class="mb-3 d-none">
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="startDate" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="startDate">
                                </div>
                                <div class="col-md-6">
                                    <label for="endDate" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="endDate">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Export</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule Report Modal -->
    <div class="modal fade" id="scheduleReportModal" tabindex="-1" aria-labelledby="scheduleReportModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scheduleReportModalLabel">Schedule Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="scheduleReportForm">
                        <div class="mb-3">
                            <label for="reportType" class="form-label">Report Type</label>
                            <select class="form-select" id="reportType" required>
                                <option value="performance">Performance Report</option>
                                <option value="activity">Activity Report</option>
                                <option value="system">System Health Report</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="scheduleFrequency" class="form-label">Frequency</label>
                            <select class="form-select" id="scheduleFrequency" required>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="emailRecipients" class="form-label">Email Recipients</label>
                            <input type="text" class="form-control" id="emailRecipients" placeholder="Enter email addresses (comma-separated)">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Save Report Modal -->
    <div class="modal fade" id="saveReportModal" tabindex="-1" aria-labelledby="saveReportModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="saveReportModalLabel">Save Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="saveReportForm">
                        <div class="mb-3">
                            <label for="reportName" class="form-label">Report Name</label>
                            <input type="text" class="form-control" id="reportName" required>
                        </div>
                        <div class="mb-3">
                            <label for="reportDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="reportDescription" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="saveFilters">
                                <label class="form-check-label" for="saveFilters">
                                    Save current filters
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Save</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Required Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="/NewFolder/admin/frontend/js/sidebar-common.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async function() {
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Handle Export Range
            const exportRange = document.getElementById('exportRange');
            const customRangeContainer = document.getElementById('customRangeContainer');
            if (exportRange) {
                exportRange.addEventListener('change', function() {
                    if (this.value === 'custom') {
                        customRangeContainer.classList.remove('d-none');
                    } else {
                        customRangeContainer.classList.add('d-none');
                    }
                });
            }

            let selectedSectionId = null;

            // Initialize
            const sectionCardsHome = document.getElementById('sectionCardsHome');
            const reportsContent = document.getElementById('reportsContent');
            const reportTitle = document.getElementById('reportTitle');
            const backBtn = document.getElementById('backToSections');

            // Back button
            if (backBtn) {
                backBtn.addEventListener('click', () => {
                    reportsContent.classList.add('d-none');
                    sectionCardsHome.classList.remove('d-none');
                    selectedSectionId = null;
                    if (reportTitle) reportTitle.textContent = 'Reports Dashboard';
                    backBtn.classList.add('d-none');
                });
            }

            // Load Sections Banner
            async function loadSectionBanner() {
                const bannerGrid = document.getElementById('sectionBannerGrid');
                if (!bannerGrid) return;

                try {
                    const response = await fetch('/NewFolder/admin/backend/api/sections_list.php', {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'include'
                    });
                    const json = await response.json();
                    
                    if (json.success && json.data && json.data.length > 0) {
                        bannerGrid.innerHTML = json.data.map(sec => {
                            // Use up to 3 chars for the avatar to distinguish 4A, 4B etc.
                            const name = sec.name || '?';
                            const initial = name.length <= 3 ? name : name.substring(0, 2).toUpperCase();
                            return `
                                <div class="banner-card" data-section-id="${sec.id}" data-section-name="${sec.name}">
                                    <div class="banner-header">
                                        <div class="flex-grow-1 me-2">
                                            <div class="banner-title">${sec.name}</div>
                                            <div class="banner-sub">${sec.department || 'General'}</div>
                                        </div>
                                        <div class="banner-avatar">${initial}</div>
                                    </div>
                                    <div class="banner-body">
                                        <div class="d-flex align-items-center justify-content-between px-3 py-2 banner-info-row" style="font-weight:600;">
                                            <span>Students: ${sec.student_count || 0}</span>
                                        </div>
                                        <div class="px-3 pb-2 small text-muted">
                                            Click to view section reports
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('');

                        // Add click listeners
                        bannerGrid.querySelectorAll('.banner-card').forEach(card => {
                            card.addEventListener('click', function() {
                                selectedSectionId = this.getAttribute('data-section-id');
                                const sectionName = this.getAttribute('data-section-name');
                                
                                // Show reports, hide banner
                                sectionCardsHome.classList.add('d-none');
                                reportsContent.classList.remove('d-none');
                                reportTitle.textContent = `${sectionName} Reports`;
                                if (backBtn) backBtn.classList.remove('d-none');
                                
                                loadReports(selectedSectionId);

                                // Check for tab parameter and switch if needed
                                const urlParams = new URLSearchParams(window.location.search);
                                if (urlParams.get('tab') === 'violations') {
                                    const violationTabTrigger = document.querySelector('#violations-tab');
                                    if (violationTabTrigger) {
                                        const tab = new bootstrap.Tab(violationTabTrigger);
                                        tab.show();
                                    }
                                }
                            });
                        });
                        
                        // Check for auto-open tab (violations)
                        const urlParams = new URLSearchParams(window.location.search);
                        if (urlParams.get('tab') === 'violations') {
                            const firstCard = bannerGrid.querySelector('.banner-card');
                            if (firstCard) {
                                firstCard.click();
                            }
                        }
                    } else {
                        bannerGrid.innerHTML = '<div class="text-muted p-3">No active sections found.</div>';
                    }
                } catch (e) {
                    bannerGrid.innerHTML = '<div class="text-danger p-3">Failed to load sections.</div>';
                    console.error(e);
                }
            }

            // Fetch Report Data
            async function loadReports(sectionId = null, isSilent = false) {
                try {
                    let url = '/NewFolder/admin/backend/api/reports_analytics.php';
                    if (sectionId) {
                        url += `?section_id=${sectionId}`;
                    }

                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'include' // Ensure session cookies are sent
                    });
                    
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const json = await response.json();
                    
                    if (!json.success) {
                        console.error('API Error:', json.message);
                        return;
                    }
                    
                    if (json.data) {
                        updateDashboardUI(json.data, isSilent);
                    }
                } catch (error) {
                    console.error('Error loading reports:', error);
                }
            }

            function getThemeColors() {
                const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
                return {
                    gridColor: isDark ? '#198754' : '#000000',
                    textColor: isDark ? '#e0e0e0' : '#212529'
                };
            }

            // Listen for theme changes to update charts instantly
            window.addEventListener('theme-changed', () => {
                const themeColors = getThemeColors();
                
                // Performance Chart
                if (window.perfChartInstance) {
                    if (window.perfChartInstance.options.scales.x) {
                        window.perfChartInstance.options.scales.x.grid.color = themeColors.gridColor;
                        window.perfChartInstance.options.scales.x.ticks.color = themeColors.textColor;
                    }
                    if (window.perfChartInstance.options.scales.y) {
                        window.perfChartInstance.options.scales.y.grid.color = themeColors.gridColor;
                        window.perfChartInstance.options.scales.y.ticks.color = themeColors.textColor;
                    }
                    if (window.perfChartInstance.options.plugins.legend) {
                        window.perfChartInstance.options.plugins.legend.labels.color = themeColors.textColor;
                    }
                    window.perfChartInstance.update('none');
                }

                // Distribution Chart
                if (window.distChartInstance) {
                    if (window.distChartInstance.data.datasets[0]) {
                        window.distChartInstance.data.datasets[0].borderColor = themeColors.gridColor;
                    }
                    if (window.distChartInstance.options.plugins.legend) {
                        window.distChartInstance.options.plugins.legend.labels.color = themeColors.textColor;
                    }
                    window.distChartInstance.update('none');
                }

                // Violation Trend Chart
                if (window.vioTrendChartInstance) {
                    if (window.vioTrendChartInstance.options.scales.x) {
                        window.vioTrendChartInstance.options.scales.x.grid.color = themeColors.gridColor;
                        window.vioTrendChartInstance.options.scales.x.ticks.color = themeColors.textColor;
                    }
                    if (window.vioTrendChartInstance.options.scales.y) {
                        window.vioTrendChartInstance.options.scales.y.grid.color = themeColors.gridColor;
                        window.vioTrendChartInstance.options.scales.y.ticks.color = themeColors.textColor;
                    }
                    if (window.vioTrendChartInstance.options.plugins.legend) {
                         window.vioTrendChartInstance.options.plugins.legend.labels.color = themeColors.textColor;
                    }
                    window.vioTrendChartInstance.update('none');
                }
            });

            function updateDashboardUI(data, isSilent = false) {
                const themeColors = getThemeColors();

                // 1. Update Key Stats
                if (data.stats) {
                    document.getElementById('stat-total-exams').textContent = (data.stats.totalExams !== undefined && data.stats.totalExams !== null) ? data.stats.totalExams : 0;
                    document.getElementById('stat-active-students').textContent = (data.stats.activeStudents !== undefined && data.stats.activeStudents !== null) ? data.stats.activeStudents : 0;
                    document.getElementById('stat-avg-score').textContent = (data.stats.avgScore !== undefined && data.stats.avgScore !== null ? data.stats.avgScore : 0) + '%';
                    document.getElementById('stat-pass-rate').textContent = (data.stats.passRate !== undefined && data.stats.passRate !== null ? data.stats.passRate : 0) + '%';
                }

                // 2. Performance Chart
                const trends = data.trends || { labels: [], avgScores: [], passRates: [] };
                const pCtx = document.getElementById('performanceChart');
                if (pCtx) {
                    if (window.perfChartInstance) window.perfChartInstance.destroy();
                    
                    window.perfChartInstance = new Chart(pCtx.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: trends.labels,
                            datasets: [{
                                label: 'Average Score',
                                data: trends.avgScores,
                                borderColor: '#00573f',
                                tension: 0.4
                            }, {
                                label: 'Pass Rate',
                                data: trends.passRates,
                                borderColor: '#28a745',
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { 
                                legend: { 
                                    position: 'top',
                                    labels: { color: themeColors.textColor }
                                } 
                            },
                            scales: { 
                                y: { 
                                    beginAtZero: false, 
                                    min: 0, 
                                    max: 100,
                                    grid: { color: themeColors.gridColor },
                                    ticks: { color: themeColors.textColor }
                                },
                                x: {
                                    grid: { color: themeColors.gridColor },
                                    ticks: { color: themeColors.textColor }
                                }
                            }
                        }
                    });
                }

                // 3. Score Distribution Chart
                const distData = data.distribution || [0, 0, 0, 0, 0];
                const dCtx = document.getElementById('scoreDistributionChart');
                if (dCtx) {
                    if (window.distChartInstance) window.distChartInstance.destroy();

                    window.distChartInstance = new Chart(dCtx.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: ['90-100%', '80-89%', '70-79%', '60-69%', 'Below 60%'],
                            datasets: [{
                                data: distData,
                                backgroundColor: ['#28a745', '#00573f', '#ffc107', '#fd7e14', '#dc3545'],
                                borderColor: themeColors.gridColor,
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { 
                                legend: { 
                                    position: 'bottom',
                                    labels: { color: themeColors.textColor }
                                } 
                            }
                        }
                    });
                }

                // 4. Top Subjects
                const topSubjectsList = document.getElementById('top-subjects-list');
                if (data.topSubjects && data.topSubjects.length > 0) {
                    topSubjectsList.innerHTML = data.topSubjects.map(sub => `
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">${sub.name}</h6>
                                <small class="text-muted">${sub.attempts} attempts</small>
                            </div>
                            <span class="badge bg-success">${Math.round(sub.avg_score)}%</span>
                        </div>
                    `).join('');
                } else {
                    topSubjectsList.innerHTML = '<div class="text-center py-3 text-muted">No data available</div>';
                }

                // 5. Recent Activity
                const recentList = document.getElementById('recent-activity-list');
                if (recentList) {
                    if (data.recentActivity && data.recentActivity.length > 0) {
                        recentList.innerHTML = data.recentActivity.map(act => {
                            let icon = 'fa-info-circle';
                            let color = 'text-primary';
                            let title = 'Activity';
                            
                            if (act.type === 'exam_created') { icon = 'fa-file-alt'; color = 'text-info'; title = 'New Exam Created'; }
                            else if (act.type === 'attempt_submitted') { icon = 'fa-check-circle'; color = 'text-success'; title = 'Exam Completed'; }
                            else if (act.type === 'violation_reported') { icon = 'fa-exclamation-triangle'; color = 'text-danger'; title = 'Violation Reported'; }
                            
                            const timeAgo = new Date(act.time).toLocaleString(); // Simplified
                            
                            return `
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><i class="fas ${icon} ${color} me-2"></i>${title}</h6>
                                        <small class="text-muted" style="font-size: 0.75em">${timeAgo}</small>
                                    </div>
                                    <p class="mb-1 small">${act.description}</p>
                                </div>
                            `;
                        }).join('');
                    } else {
                        recentList.innerHTML = '<div class="text-center py-3 text-muted">No recent activity</div>';
                    }
                }

                // 6. Violations Analytics
                const vio = data.violations || {};
                document.getElementById('vio-total').textContent = (vio.total !== undefined && vio.total !== null) ? vio.total : 0;
                document.getElementById('vio-total-badge').textContent = (vio.total !== undefined && vio.total !== null) ? vio.total : 0;
                document.getElementById('vio-pending').textContent = (vio.pending !== undefined && vio.pending !== null) ? vio.pending : 0;
                
                // Calculate rates if not provided
                // Use totalAttempts (completed exams) as denominator for more accurate rate
                const totalAttemptsVal = (data.stats && data.stats.totalAttempts) ? data.stats.totalAttempts : 0;
                // Rate should be (Attempts with Violations / Total Attempts)
                const attemptsWithVio = (vio.attemptsWithViolations !== undefined) ? vio.attemptsWithViolations : 0;
                const vioRateVal = totalAttemptsVal > 0 ? ((attemptsWithVio / totalAttemptsVal) * 100).toFixed(1) : 0;
                document.getElementById('vio-rate').textContent = vioRateVal + '%';
                
                document.getElementById('vio-repeat').textContent = (vio.repeat !== undefined && vio.repeat !== null) ? vio.repeat : 0;

                // Violation Trend Chart
                const vioTrend = data.violationTrend || { labels: [], data: [] };
                const vtCtx = document.getElementById('vioTrendChart');
                
                // Only create/destroy if it doesn't exist or if not silent update (to avoid flickering)
                // Actually, for chart updates, we should update data directly if instance exists
                if (window.vioTrendChartInstance) {
                    window.vioTrendChartInstance.data.labels = vioTrend.labels;
                    window.vioTrendChartInstance.data.datasets[0].data = vioTrend.data;
                    
                    // Update theme colors dynamically
                    if (window.vioTrendChartInstance.options.scales.x) {
                        window.vioTrendChartInstance.options.scales.x.grid.color = themeColors.gridColor;
                        window.vioTrendChartInstance.options.scales.x.ticks.color = themeColors.textColor;
                    }
                    if (window.vioTrendChartInstance.options.scales.y) {
                        window.vioTrendChartInstance.options.scales.y.grid.color = themeColors.gridColor;
                        window.vioTrendChartInstance.options.scales.y.ticks.color = themeColors.textColor;
                    }
                    if (window.vioTrendChartInstance.options.plugins.legend) {
                         window.vioTrendChartInstance.options.plugins.legend.labels.color = themeColors.textColor;
                    }

                    window.vioTrendChartInstance.update('none'); // 'none' mode prevents animation restart
                } else {
                    window.vioTrendChartInstance = new Chart(vtCtx.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: vioTrend.labels,
                            datasets: [{
                                label: 'Violations',
                                data: vioTrend.data,
                                borderColor: '#dc3545',
                                tension: 0.3,
                                fill: true,
                                backgroundColor: 'rgba(220, 53, 69, 0.1)'
                            }]
                        },
                        options: { 
                            responsive: true, 
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    labels: { color: themeColors.textColor }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0, // integers only
                                        color: themeColors.textColor
                                    },
                                    grid: { color: themeColors.gridColor }
                                },
                                x: {
                                    ticks: { color: themeColors.textColor },
                                    grid: { color: themeColors.gridColor }
                                }
                            }
                        }
                    });
                }

                // Violation Type Chart (Severity) - REPLACED by Violation History
                // We reuse the recentActivity data if available, or fetch violation specific history
                const vioHistoryBody = document.getElementById('vioHistoryBody');
                if (data.violationHistory && data.violationHistory.length > 0) {
                    vioHistoryBody.innerHTML = data.violationHistory.map(v => `
                        <tr style="cursor: pointer;" onclick="window.location.href='/NewFolder/admin/frontend/views/violation_reports?exam_id=${v.exam_id}&student_id=${v.user_id}'">
                            <td>
                                <div class="fw-bold">${v.student_name}</div>
                                <small class="text-muted">ID: ${v.student_id}</small>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 120px;" title="${v.exam_title}">${v.exam_title}</div>
                            </td>
                            <td><span class="badge bg-danger bg-opacity-10 text-danger">${v.type}</span></td>
                            <td><small class="text-muted">${new Date(v.detected_at).toLocaleDateString()}</small></td>
                        </tr>
                    `).join('');
                } else {
                    vioHistoryBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">No violations found</td></tr>';
                }
                
                // Top Departments (Placeholder)
                document.getElementById('vioTopDepartments').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Data aggregation in progress</td></tr>';
            }

            // Initial load
            loadSectionBanner();
            
            // Real-time updates (poll every 2 seconds if a section is selected)
            setInterval(() => {
                if (selectedSectionId && !reportsContent.classList.contains('d-none')) {
                    // Silent update (pass true or handle separately to avoid UI flicker/loading states)
                    loadReports(selectedSectionId, true);
                }
            }, 2000);
        });
    </script>
</body>
</html> 
