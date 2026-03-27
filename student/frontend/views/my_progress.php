<?php
/**
 * My Progress - Student Learning Analytics
 * Shows comprehensive progress tracking including:
 * - Resource completion
 * - Exam performance
 * - Learning streaks
 * - Course progress
 */

// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'my_progress';

// Get student info
$studentName = $_SESSION['full_name'] ?? 'Student';
$studentId = $_SESSION['user_id'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress - Student Portal</title>
    
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/css/main-content.css') ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --info-gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            height: 100%;
            transition: all 0.3s ease;
            border: 1px solid var(--bs-border-color);
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--bs-secondary);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .progress-section {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--bs-border-color);
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: #10b981;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .progress-item {
            padding: 1rem;
            border-radius: 12px;
            background: var(--bs-light);
            margin-bottom: 1rem;
            transition: all 0.2s ease;
        }
        
        .progress-item:hover {
            background: var(--bs-secondary-bg);
            transform: translateX(4px);
        }
        
        .progress-bar-custom {
            height: 10px;
            border-radius: 10px;
            background: var(--bs-light);
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 10px;
            transition: width 0.6s ease;
        }
        
        .streak-badge {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
        
        .achievement-badge {
            background: white;
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .achievement-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.3);
        }
        
        .achievement-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 1rem;
        }
        
        .activity-timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 1.5rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -1.5rem;
            top: 0.5rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #10b981;
        }
        
        .timeline-item::after {
            content: '';
            position: absolute;
            left: -1.44rem;
            top: 1.2rem;
            width: 2px;
            height: calc(100% - 1rem);
            background: var(--bs-border-color);
        }
        
        .timeline-item:last-child::after {
            display: none;
        }
        
        .grade-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .grade-a { background: #d4edda; color: #155724; }
        .grade-b { background: #d1ecf1; color: #0c5460; }
        .grade-c { background: #fff3cd; color: #856404; }
        .grade-d { background: #f8d7da; color: #721c24; }
    </style>
</head>

<body class="student-dashboard" data-sidebar-default="collapsed">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="hero-text">
                    <h1>My Progress</h1>
                    <p class="lead">Track your learning journey and achievements</p>
                </div>
                <div class="hero-actions d-none">
                    <div class="streak-badge">
                        <i class="fas fa-fire"></i>
                        <span id="learningStreak">0</span> Day Streak
                    </div>
                    <div class="text-white-50 small mt-2">Last active: <span id="lastActive">Today</span></div>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Filter Section Removed -->
            
            <!-- Quick Stats -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <i class="fas fa-tasks text-white"></i>
                        </div>
                        <div class="stat-value" id="pendingExamsCount">0</div>
                        <div class="stat-label" id="labelPendingExams">Total Subjects</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                            <i class="fas fa-graduation-cap text-white"></i>
                        </div>
                        <div class="stat-value" id="examsCompleted">0</div>
                        <div class="stat-label" id="labelExamsCompleted">Graded Subjects</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                            <i class="fas fa-chart-bar text-white"></i>
                        </div>
                        <div class="stat-value" id="averageScore">0%</div>
                        <div class="stat-label" id="labelAverageScore">Average Grade</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                            <i class="fas fa-clock text-white"></i>
                        </div>
                        <div class="stat-value" id="studyHours">0h</div>
                        <div class="stat-label">Study Hours</div>
                    </div>
                </div>
            </div>

            <!-- My Performance (moved from Dashboard) -->
            <div class="progress-section mb-4" id="myPerformanceSection">
                <h3 class="section-title">
                    <i class="fas fa-chart-line"></i>
                    My Performance
                </h3>
                <div class="row">
                <div class="col-lg-12">
                    <div style="width: 100%; overflow-x: auto;">
                        <div id="examProgressChartContainer" style="height:260px; position: relative; min-width: 100%;">
                            <canvas id="examProgressChart" style="height:100%; width:100%; display:block;"></canvas>
                            <div id="examProgressNoData" class="d-none flex-column align-items-center justify-content-center h-100 text-muted">
                                <i class="fas fa-chart-line fa-3x mb-3 opacity-50"></i>
                                <p class="mb-0">No completed exams yet.</p>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted">Shows your score for each completed exam over time.</small>
                </div>
                </div>
            </div>

            <!-- Course Progress -->
            <div class="progress-section d-none">
                <h3 class="section-title">
                    <i class="fas fa-graduation-cap"></i>
                    Course Progress
                </h3>
                <div id="courseProgressList">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Chart & Recent Activity -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8 d-none">
                    <div class="progress-section">
                        <h3 class="section-title">
                            <i class="fas fa-chart-line"></i>
                            Performance Trend
                        </h3>
                        <div class="chart-container">
                            <canvas id="performanceChart"></canvas>
                        </div>
                    </div>
                </div>
                
                
            </div>
        </div>

        <!-- Violations -->
        <div class="progress-section d-none" id="violationsSection">
            <h3 class="section-title">
                <i class="fas fa-shield-alt"></i>
                Violations
            </h3>
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                            <i class="fas fa-exclamation-triangle text-white"></i>
                        </div>
                        <div class="stat-value" id="myViolationsTotal">0</div>
                        <div class="stat-label">Total</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                            <i class="fas fa-clock text-white"></i>
                        </div>
                        <div class="stat-value" id="myViolationsPending">0</div>
                        <div class="stat-label">Pending Review</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <i class="fas fa-check-circle text-white"></i>
                        </div>
                        <div class="stat-value" id="myViolationsVerified">0</div>
                        <div class="stat-label">Verified</div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Date</th>
                            <th>Exam</th>
                            <th>Type</th>
                            <th style="width: 120px;">Status</th>
                        </tr>
                    </thead>
                    <tbody id="violationsList">
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="fas fa-clipboard-list"></i>
                                    <h6>Loading violations...</h6>
                                    <p>Fetching latest events</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Resource Progress -->
        <div class="progress-section d-none">
            <h3 class="section-title">
                <i class="fas fa-book"></i>
                Resource Completion
                </h3>
                <div id="resourceProgressList">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>

            <!-- Achievements -->
            <div class="progress-section d-none">
                <h3 class="section-title">
                    <i class="fas fa-trophy"></i>
                    Achievements & Badges
                </h3>
                <div class="row g-3" id="achievementsList">
                    <div class="col-md-3">
                        <div class="achievement-badge">
                            <div class="achievement-icon">🏆</div>
                            <div class="fw-bold">First Exam</div>
                            <small class="text-muted">Complete your first exam</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="achievement-badge">
                            <div class="achievement-icon">📚</div>
                            <div class="fw-bold">Bookworm</div>
                            <small class="text-muted">Complete 10 resources</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="achievement-badge">
                            <div class="achievement-icon">🔥</div>
                            <div class="fw-bold">7-Day Streak</div>
                            <small class="text-muted">Study for 7 days straight</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="achievement-badge">
                            <div class="achievement-icon">⭐</div>
                            <div class="fw-bold">Top Performer</div>
                            <small class="text-muted">Score 90%+ on 5 exams</small>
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
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/student/frontend/js/notification.js"></script>

    <script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
    <script src="/NewFolder/student/frontend/js/my_progress_new.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/NewFolder/student/frontend/js/my_progress_new.js') ?>"></script>
    
    <!-- Global AI Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>
</body>
</html>
