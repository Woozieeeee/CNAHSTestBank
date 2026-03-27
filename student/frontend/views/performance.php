<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Set current page for sidebar active state
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'performance';

// Mock student data for the performance dashboard
$studentPerformanceData = [
    'average_score' => 78.5,
    'top_score' => 95,
    'total_exams' => 12,
    'completed_exams' => 10,
    'pending_exams' => 2,
    'performance_trend' => [65, 72, 68, 74, 79, 82, 78, 85, 80, 78],
    'subject_performance' => [
        'Mathematics' => 82,
        'Science' => 76,
        'Language' => 85,
        'Social Studies' => 73,
        'Computer Science' => 89
    ],
    'skill_assessment' => [
        'Critical Thinking' => 80,
        'Problem Solving' => 85,
        'Communication' => 75,
        'Research' => 70,
        'Analytical Skills' => 82
    ],
    'recent_exams' => [
        ['exam_name' => 'Final Mathematics Exam', 'date' => '2023-05-10', 'score' => 85, 'percentile' => 78],
        ['exam_name' => 'Science Mid-Term', 'date' => '2023-04-25', 'score' => 76, 'percentile' => 65],
        ['exam_name' => 'Programming Basics', 'date' => '2023-04-15', 'score' => 92, 'percentile' => 88],
        ['exam_name' => 'Literature Assessment', 'date' => '2023-03-30', 'score' => 78, 'percentile' => 70],
        ['exam_name' => 'History Quiz', 'date' => '2023-03-15', 'score' => 72, 'percentile' => 60]
    ]
];

// Get student's full name from session or use a placeholder
$studentName = isset($_SESSION['student_name']) ? $_SESSION['student_name'] : 'Student';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Dashboard | Student Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    
    <style>
        .performance-card {
            height: 100%;
            transition: transform 0.3s;
        }
        
        .performance-card:hover {
            transform: translateY(-5px);
        }
        
        .progress {
            height: 12px;
            border-radius: 6px;
        }
        
        .skill-progress {
            height: 8px;
            margin-top: 5px;
        }
        
        .trend-up {
            color: #198754;
        }
        
        .trend-down {
            color: #dc3545;
        }
        
        .trend-stable {
            color: #6c757d;
        }
        
        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 600;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--bs-secondary);
        }
    </style>
</head>
<body class="student-dashboard">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="content-header">
            <h1>Performance Dashboard</h1>
            <p class="text-muted">Track your academic progress and performance metrics.</p>
        </div>
        
        <div class="content-body">
            <!-- Performance Overview Section -->
            <div class="row g-4 mb-4">
                <!-- Average Score Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card performance-card shadow-sm">
                        <div class="card-body text-center">
                            <div class="stat-icon bg-primary-subtle rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-chart-line text-primary"></i>
                            </div>
                            <h5 class="card-title">Average Score</h5>
                            <p class="stat-value mb-0"><?php echo $studentPerformanceData['average_score']; ?><span class="fs-6">%</span></p>
                            <p class="stat-label mb-0">
                                <i class="fas fa-arrow-up trend-up me-1"></i>
                                <span>2.5% vs. last semester</span>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Top Score Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card performance-card shadow-sm">
                        <div class="card-body text-center">
                            <div class="stat-icon bg-success-subtle rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-trophy text-success"></i>
                            </div>
                            <h5 class="card-title">Top Score</h5>
                            <p class="stat-value mb-0"><?php echo $studentPerformanceData['top_score']; ?><span class="fs-6">%</span></p>
                            <p class="stat-label mb-0">
                                <span>Programming Basics</span>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Total Exams Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card performance-card shadow-sm">
                        <div class="card-body text-center">
                            <div class="stat-icon bg-info-subtle rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-file-alt text-info"></i>
                            </div>
                            <h5 class="card-title">Exams Taken</h5>
                            <p class="stat-value mb-0"><?php echo $studentPerformanceData['completed_exams']; ?><span class="fs-6">/ <?php echo $studentPerformanceData['total_exams']; ?></span></p>
                            <p class="stat-label mb-0">
                                <span><?php echo $studentPerformanceData['pending_exams']; ?> pending exams</span>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Class Rank -->
                <div class="col-md-6 col-lg-3">
                    <div class="card performance-card shadow-sm">
                        <div class="card-body text-center">
                            <div class="stat-icon bg-warning-subtle rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-medal text-warning"></i>
                            </div>
                            <h5 class="card-title">Class Rank</h5>
                            <p class="stat-value mb-0">15<span class="fs-6">/ 75</span></p>
                            <p class="stat-label mb-0">
                                <i class="fas fa-arrow-up trend-up me-1"></i>
                                <span>Top 20%</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Performance Charts Section -->
            <div class="row g-4 mb-4">
                <!-- Performance Trend Chart -->
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">Performance Trend</h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="performanceTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Subject Performance -->
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">Subject Performance</h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="subjectPerformanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Detailed Performance Metrics -->
            <div class="row g-4 mb-4">
                <!-- Skills Assessment -->
                <div class="col-lg-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">Skills Assessment</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($studentPerformanceData['skill_assessment'] as $skill => $score) : ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span><?php echo $skill; ?></span>
                                        <span class="badge bg-primary"><?php echo $score; ?>%</span>
                                    </div>
                                    <div class="progress skill-progress">
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $score; ?>%" aria-valuenow="<?php echo $score; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Exam Results -->
                <div class="col-lg-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Recent Exam Results</h5>
                            <a href="/NewFolder/student/frontend/views/results.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Exam</th>
                                            <th>Date</th>
                                            <th>Score</th>
                                            <th>Percentile</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($studentPerformanceData['recent_exams'] as $exam) : ?>
                                            <tr>
                                                <td><?php echo $exam['exam_name']; ?></td>
                                                <td><?php echo $exam['date']; ?></td>
                                                <td>
                                                    <span class="badge <?php echo $exam['score'] >= 80 ? 'bg-success' : ($exam['score'] >= 70 ? 'bg-warning' : 'bg-danger'); ?>">
                                                        <?php echo $exam['score']; ?>%
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $exam['percentile']; ?>%" aria-valuenow="<?php echo $exam['percentile']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                        </div>
                                                        <span class="small"><?php echo $exam['percentile']; ?>%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Suggestions for Improvement -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">Suggestions for Improvement</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 mb-3 mb-md-0">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle bg-success-subtle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="fas fa-book text-success"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6>Focus on Social Studies</h6>
                                            <p class="text-muted mb-0">Your lowest score is in Social Studies. Consider dedicating more study time to this subject.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3 mb-md-0">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle bg-info-subtle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="fas fa-users text-info"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6>Join Study Groups</h6>
                                            <p class="text-muted mb-0">Collaborative learning can help improve your understanding and retention.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle bg-warning-subtle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="fas fa-tasks text-warning"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6>Practice More Tests</h6>
                                            <p class="text-muted mb-0">Regular practice tests can help you become more familiar with exam formats.</p>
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

    <!-- Toast Notification Container -->
    <?php include $basePath . '/notificationComponent.php'; ?>
    
    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>
    
    <!-- Core JavaScript -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    
    <!-- Custom Scripts -->
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>    <script src="/NewFolder/student/frontend/js/notification.js"></script>
    
    <script>
        // Performance Trend Chart
        const performanceTrendCtx = document.getElementById('performanceTrendChart').getContext('2d');
        const performanceTrendChart = new Chart(performanceTrendCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'],
                datasets: [{
                    label: 'Exam Score',
                    data: <?php echo json_encode($studentPerformanceData['performance_trend']); ?>,
                    backgroundColor: 'rgba(0, 87, 63, 0.1)',
                    borderColor: '#00573f',
                    borderWidth: 2,
                    tension: 0.3,
                    pointBackgroundColor: '#00573f',
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            stepSize: 20
                        }
                    }
                }
            }
        });
        
        // Subject Performance Chart
        const subjectPerformanceCtx = document.getElementById('subjectPerformanceChart').getContext('2d');
        const subjectPerformanceChart = new Chart(subjectPerformanceCtx, {
            type: 'radar',
            data: {
                labels: Object.keys(<?php echo json_encode($studentPerformanceData['subject_performance']); ?>),
                datasets: [{
                    label: 'Score',
                    data: Object.values(<?php echo json_encode($studentPerformanceData['subject_performance']); ?>),
                    backgroundColor: 'rgba(0, 87, 63, 0.2)',
                    borderColor: '#00573f',
                    borderWidth: 2,
                    pointBackgroundColor: '#00573f'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: {
                            display: true
                        },
                        suggestedMin: 0,
                        suggestedMax: 100
                    }
                }
            }
        });

        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>