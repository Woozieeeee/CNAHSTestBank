<?php
// Initialize the session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set current page for sidebar active state
$currentPage = 'dashboard';

// In development mode, you might want to bypass authentication
if (!isset($_SESSION['user_id']) && getenv('DEV_MODE') !== 'true') {
    // Redirect to login page
    header("Location: /NewFolder/login.php");
    exit;
}

// Mock student data for the dashboard
$dashboardData = [
    'upcoming_exams' => [
        [
            'exam_id' => 101,
            'exam_name' => 'Mathematics Final',
            'subject' => 'Mathematics',
            'schedule' => '2023-05-20 10:00:00',
            'duration' => 120,
            'status' => 'Upcoming'
        ],
        [
            'exam_id' => 102,
            'exam_name' => 'Physics Mid-Term',
            'subject' => 'Science',
            'schedule' => '2023-05-22 13:00:00',
            'duration' => 90,
            'status' => 'Upcoming'
        ],
        [
            'exam_id' => 103,
            'exam_name' => 'Literature Analysis',
            'subject' => 'Language Arts',
            'schedule' => '2023-05-25 09:00:00',
            'duration' => 60,
            'status' => 'Upcoming'
        ]
    ],
    'recent_results' => [
        [
            'exam_id' => 98,
            'exam_name' => 'Chemistry Quiz',
            'score' => 85,
            'max_score' => 100,
            'date' => '2023-05-05'
        ],
        [
            'exam_id' => 99,
            'exam_name' => 'History Test',
            'score' => 78,
            'max_score' => 100,
            'date' => '2023-05-08'
        ],
        [
            'exam_id' => 100,
            'exam_name' => 'Programming Assignment',
            'score' => 92,
            'max_score' => 100,
            'date' => '2023-05-12'
        ]
    ],
    'overall_statistics' => [
        'exams_taken' => 25,
        'average_score' => 83.4,
        'completion_rate' => 96,
        'rank' => 12
    ]
];

// Get student's full name from session or use a placeholder
$studentName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['user']['full_name']) ? $_SESSION['user']['full_name'] : 'Student');
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Student Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
    
    <style>
        .welcome-banner {
            background-color: var(--primary-color);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            z-index: 0;
        }
        
        .welcome-banner::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: 30%;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            z-index: 0;
        }
        
        .welcome-content {
            position: relative;
            z-index: 1;
        }
        
        .stats-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .exam-item {
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        
        .exam-item:hover {
            transform: translateX(3px);
            border-left-color: var(--primary-color);
        }
        
        .subject-badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 500;
            line-height: 1;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }
        
        .countdown-timer {
            font-size: 0.9rem;
            font-weight: 500;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            display: inline-block;
        }
        
        .chart-container {
            position: relative;
            height: 220px;
            width: 100%;
        }
        
        [data-bs-theme='dark'] .countdown-timer {
            background-color: #2d2d2d;
            border-color: #444;
            color: #e0e0e0;
        }
    </style>
</head>
<body class="student-dashboard" data-recent-activity="off">
    <!-- Include the sidebar component -->
    <?php include('../student/frontend/components/sidebar.php'); ?>
    
    <!-- Include the navbar component -->
    <?php include('../student/frontend/components/navbar.php'); ?>
    
    <!-- Main Content -->
    <div id="mainContent" class="main-content">
        <div class="container-fluid">
            <!-- Welcome Banner -->
            <div class="welcome-banner shadow-sm mb-4">
                <div class="welcome-content">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2">Welcome back, <?php echo $studentName; ?>!</h1>
                            <p class="mb-0">Here's a summary of your academic progress and upcoming exams.</p>
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                            <a href="performance.php" class="btn btn-light">View Performance</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Overview -->
            <div class="row g-4 mb-4">
                <!-- Exams Taken -->
                <div class="col-md-6 col-lg-3">
                    <div class="card stats-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-2 me-3 rounded-circle bg-primary bg-opacity-10">
                                    <i class="fas fa-file-alt text-primary"></i>
                                </div>
                                <h6 class="card-subtitle text-muted mb-0">Exams Taken</h6>
                            </div>
                            <h2 class="card-title mb-0"><?php echo $dashboardData['overall_statistics']['exams_taken']; ?></h2>
                            <div class="text-success small mt-2">
                                <i class="fas fa-check-circle me-1"></i>
                                <span><?php echo $dashboardData['overall_statistics']['completion_rate']; ?>% completion rate</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Average Score -->
                <div class="col-md-6 col-lg-3">
                    <div class="card stats-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-2 me-3 rounded-circle bg-success bg-opacity-10">
                                    <i class="fas fa-chart-line text-success"></i>
                                </div>
                                <h6 class="card-subtitle text-muted mb-0">Average Score</h6>
                            </div>
                            <h2 class="card-title mb-0"><?php echo $dashboardData['overall_statistics']['average_score']; ?>%</h2>
                            <div class="text-success small mt-2">
                                <i class="fas fa-arrow-up me-1"></i>
                                <span>3.2% increase from last month</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Class Rank -->
                <div class="col-md-6 col-lg-3">
                    <div class="card stats-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-2 me-3 rounded-circle bg-info bg-opacity-10">
                                    <i class="fas fa-medal text-info"></i>
                                </div>
                                <h6 class="card-subtitle text-muted mb-0">Class Rank</h6>
                            </div>
                            <h2 class="card-title mb-0">#<?php echo $dashboardData['overall_statistics']['rank']; ?></h2>
                            <div class="text-success small mt-2">
                                <i class="fas fa-arrow-up me-1"></i>
                                <span>Top 15% of the class</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Upcoming Exams -->
                <div class="col-md-6 col-lg-3">
                    <div class="card stats-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-2 me-3 rounded-circle bg-warning bg-opacity-10">
                                    <i class="fas fa-calendar-alt text-warning"></i>
                                </div>
                                <h6 class="card-subtitle text-muted mb-0">Upcoming Exams</h6>
                            </div>
                            <h2 class="card-title mb-0"><?php echo count($dashboardData['upcoming_exams']); ?></h2>
                            <div class="small mt-2">
                                <span>Next: <?php echo date('M d', strtotime($dashboardData['upcoming_exams'][0]['schedule'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Upcoming Exams & Recent Results -->
            <div class="row g-4 mb-4">
                <!-- Upcoming Exams -->
                <div class="col-lg-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Upcoming Exams</h5>
                            <a href="schedule.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush border-bottom">
                                <?php foreach ($dashboardData['upcoming_exams'] as $exam) : ?>
                                    <div class="list-group-item border-0 py-3 px-4 exam-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo $exam['exam_name']; ?></h6>
                                                <div class="d-flex align-items-center">
                                                    <span class="subject-badge bg-primary me-2"><?php echo $exam['subject']; ?></span>
                                                    <span class="text-muted small">
                                                        <i class="far fa-clock me-1"></i>
                                                        <?php echo $exam['duration']; ?> mins
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="countdown-timer mb-1">
                                                    <i class="far fa-calendar-alt me-1"></i>
                                                    <?php echo date('M d, h:i A', strtotime($exam['schedule'])); ?>
                                                </div>
                                                <span class="badge bg-warning text-dark"><?php echo $exam['status']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Results -->
                <div class="col-lg-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Recent Results</h5>
                            <a href="results.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($dashboardData['recent_results'] as $result) : ?>
                                    <div class="list-group-item border-0 py-3 px-4">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center">
                                                <?php 
                                                $scorePercentage = ($result['score'] / $result['max_score']) * 100;
                                                $badgeClass = 'bg-success';
                                                $iconClass = 'fa-check-circle text-success';
                                                if ($scorePercentage < 70) {
                                                    $badgeClass = 'bg-danger';
                                                    $iconClass = 'fa-times-circle text-danger';
                                                } elseif ($scorePercentage < 80) {
                                                    $badgeClass = 'bg-warning text-dark';
                                                    $iconClass = 'fa-exclamation-circle text-warning';
                                                }
                                                ?>
                                                <div class="p-2 rounded-circle me-3 bg-opacity-10 <?php echo str_replace('bg-', 'bg-', $badgeClass); ?>">
                                                    <i class="fas <?php echo $iconClass; ?>"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1"><?php echo $result['exam_name']; ?></h6>
                                                    <div class="text-muted small">
                                                        <i class="far fa-calendar-alt me-1"></i>
                                                        <?php echo date('M d, Y', strtotime($result['date'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <h5 class="mb-0"><?php echo $result['score']; ?> <span class="small text-muted">/ <?php echo $result['max_score']; ?></span></h5>
                                                <span class="badge <?php echo $badgeClass; ?>"><?php echo $scorePercentage; ?>%</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Performance Chart -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">Performance Overview</h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="performanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions Row -->
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="p-3 rounded-circle mx-auto mb-3 d-inline-flex bg-primary bg-opacity-10">
                                <i class="fas fa-book text-primary fa-2x"></i>
                            </div>
                            <h5>Practice Mode</h5>
                            <p class="text-muted small">Access practice questions from previous exams to improve your skills.</p>
                            <a href="practice.php" class="btn btn-primary">Start Practice</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="p-3 rounded-circle mx-auto mb-3 d-inline-flex bg-success bg-opacity-10">
                                <i class="fas fa-chart-bar text-success fa-2x"></i>
                            </div>
                            <h5>Performance Analysis</h5>
                            <p class="text-muted small">Get detailed insights into your academic performance across subjects.</p>
                            <a href="performance.php" class="btn btn-success">View Analysis</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="p-3 rounded-circle mx-auto mb-3 d-inline-flex bg-info bg-opacity-10">
                                <i class="fas fa-calendar-alt text-info fa-2x"></i>
                            </div>
                            <h5>Exam Schedule</h5>
                            <p class="text-muted small">View and manage your upcoming exams and assessments.</p>
                            <a href="schedule.php" class="btn btn-info text-white">Check Schedule</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include footer -->
    <?php include('../student/frontend/components/footer.php'); ?>
    
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Student common sidebar/layout JS -->
    <script src="/NewFolder/student/frontend/js/sidebar-common.js" defer></script>
    
    <!-- Custom Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Performance Chart
            const performanceChartCtx = document.getElementById('performanceChart').getContext('2d');
            new Chart(performanceChartCtx, {
                type: 'bar',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May'],
                    datasets: [
                        {
                            label: 'Average Score',
                            data: [75, 78, 80, 82, 83.4],
                            backgroundColor: 'rgba(0, 87, 63, 0.7)',
                            borderColor: 'rgba(0, 87, 63, 1)',
                            borderWidth: 1
                        },
                        {
                            label: 'Class Average',
                            data: [70, 72, 73, 74, 76],
                            backgroundColor: 'rgba(108, 117, 125, 0.5)',
                            borderColor: 'rgba(108, 117, 125, 1)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            backgroundColor: '#00573f',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.raw + '%';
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
                                callback: function(value) {
                                    return value + '%';
                                },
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
            
            // Theme toggle handler
            const themeToggle = document.querySelector('.theme-toggle');
            if (themeToggle) {
                themeToggle.addEventListener('click', function() {
                    const currentTheme = document.documentElement.getAttribute('data-bs-theme');
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    
                    document.documentElement.setAttribute('data-bs-theme', newTheme);
                    themeToggle.setAttribute('data-theme', newTheme);
                    localStorage.setItem('theme', newTheme);
                });
            }
        });
    </script>
</body>
</html> 
