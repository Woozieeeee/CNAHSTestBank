<?php
session_start(); // Start the session first before including any components

// Define the base path for easier file inclusion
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
    
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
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
    </style></head><body class="student-dashboard">    <!-- Navbar -->    <?php include $basePath . '/navbar.php'; ?>    <!-- Sidebar -->    <?php include $basePath . '/sidebar.php'; ?>        <!-- Main Content -->    <main id="mainContent" class="main-content">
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
                            <div class="stat-icon bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-chart-line"></i>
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
                            <div class="stat-icon bg-success-subtle text-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-trophy"></i>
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
                            <div class="stat-icon bg-info-subtle text-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-file-alt"></i>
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
                            <div class="stat-icon bg-warning-subtle text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-medal"></i>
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
                                        <span class="fw-medium"><?php echo $score; ?>%</span>
                                    </div>
                                    <div class="progress skill-progress">
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $score; ?>%;" 
                                             aria-valuenow="<?php echo $score; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Exam Results -->
                <div class="col-lg-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">Recent Exam Results</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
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
                                                <td><?php echo date('M d, Y', strtotime($exam['date'])); ?></td>
                                                <td>
                                                    <span class="fw-medium"><?php echo $exam['score']; ?>%</span>
                                                    <?php if ($exam['score'] >= 85) : ?>
                                                        <i class="fas fa-arrow-up trend-up ms-1"></i>
                                                    <?php elseif ($exam['score'] < 70) : ?>
                                                        <i class="fas fa-arrow-down trend-down ms-1"></i>
                                                    <?php else : ?>
                                                        <i class="fas fa-minus trend-stable ms-1"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $exam['percentile']; ?> %ile</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Improvement Suggestions -->
            <div class="row g-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Personalized Improvement Suggestions</h5>
                            <button type="button" class="btn btn-sm btn-outline-primary">View All</button>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="card border h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <span class="bg-primary-subtle p-2 rounded me-3">
                                                    <i class="fas fa-book text-primary"></i>
                                                </span>
                                                <h6 class="mb-0">Social Studies</h6>
                                            </div>
                                            <p class="card-text text-muted small">Based on your recent performance, we recommend focusing on historical events and their impact on modern society.</p>
                                            <a href="#" class="btn btn-sm btn-link p-0 text-decoration-none">Practice Questions →</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <span class="bg-success-subtle p-2 rounded me-3">
                                                    <i class="fas fa-flask text-success"></i>
                                                </span>
                                                <h6 class="mb-0">Science</h6>
                                            </div>
                                            <p class="card-text text-muted small">Review concepts in physics, especially thermodynamics and energy transfer, to improve your overall science score.</p>
                                            <a href="#" class="btn btn-sm btn-link p-0 text-decoration-none">Recommended Materials →</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <span class="bg-info-subtle p-2 rounded me-3">
                                                    <i class="fas fa-comments text-info"></i>
                                                </span>
                                                <h6 class="mb-0">Communication Skills</h6>
                                            </div>
                                            <p class="card-text text-muted small">Work on structuring your essay responses with clear intros, supporting paragraphs, and conclusions.</p>
                                            <a href="#" class="btn btn-sm btn-link p-0 text-decoration-none">Writing Tips →</a>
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
    <script src="/NewFolder/faculty/frontend/js/notification.js"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
    
    <!-- Performance Charts Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Performance Trend Chart
            const performanceTrendCtx = document.getElementById('performanceTrendChart').getContext('2d');
            new Chart(performanceTrendCtx, {
                type: 'line',
                data: {
                    labels: ['Exam 1', 'Exam 2', 'Exam 3', 'Exam 4', 'Exam 5', 'Exam 6', 'Exam 7', 'Exam 8', 'Exam 9', 'Exam 10'],
                    datasets: [{
                        label: 'Score %',
                        data: <?php echo json_encode($studentPerformanceData['performance_trend']); ?>,
                        fill: {
                            target: 'origin',
                            above: 'rgba(0, 87, 63, 0.1)',
                        },
                        borderColor: '#00573f',
                        tension: 0.3,
                        borderWidth: 2,
                        pointBackgroundColor: '#00573f',
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#00573f',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            displayColors: false,
                            callbacks: {
                                title: function(tooltipItems) {
                                    return 'Exam ' + (tooltipItems[0].dataIndex + 1);
                                },
                                label: function(context) {
                                    return 'Score: ' + context.raw + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            grid: {
                                drawBorder: false,
                            },
                            ticks: {
                                color: '#6c757d'
                            }
                        },
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false
                            },
                            ticks: {
                                color: '#6c757d'
                            }
                        }
                    }
                }
            });
            
            // Subject Performance Chart
            const subjectPerformanceCtx = document.getElementById('subjectPerformanceChart').getContext('2d');
            new Chart(subjectPerformanceCtx, {
                type: 'radar',
                data: {
                    labels: Object.keys(<?php echo json_encode($studentPerformanceData['subject_performance']); ?>),
                    datasets: [{
                        label: 'Subject Performance',
                        data: Object.values(<?php echo json_encode($studentPerformanceData['subject_performance']); ?>),
                        backgroundColor: 'rgba(0, 87, 63, 0.2)',
                        borderColor: '#00573f',
                        borderWidth: 2,
                        pointBackgroundColor: '#00573f',
                        pointRadius: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#00573f',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            displayColors: false
                        }
                    },
                    scales: {
                        r: {
                            min: 0,
                            max: 100,
                            ticks: {
                                stepSize: 20,
                                backdropColor: 'transparent',
                                color: '#6c757d'
                            },
                            pointLabels: {
                                color: '#6c757d',
                                font: {
                                    size: 10
                                }
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            },
                            angleLines: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html> 