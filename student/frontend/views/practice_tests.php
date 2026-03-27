<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'practice_tests';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Practice Tests - Student Portal</title>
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
        .test-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }
        
        .test-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .test-card .card-body {
            padding: 1.5rem;
        }
        
        .test-card .test-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        
        .test-card .test-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .test-card .test-info {
            font-size: 0.9rem;
            color: var(--bs-gray-600);
        }
        
        .progress-card {
            background: linear-gradient(45deg, var(--bs-primary), var(--bs-info));
            color: white;
        }
        
        .progress-card .progress {
            height: 8px;
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .progress-card .progress-bar {
            background-color: white;
        }
        
        .recent-test {
            border-left: 4px solid var(--bs-primary);
            padding-left: 1rem;
            margin-bottom: 1rem;
        }
        
        .recent-test:last-child {
            margin-bottom: 0;
        }
        
        .test-stats {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .test-stat {
            flex: 1;
            text-align: center;
            padding: 1rem;
            background-color: var(--bs-body-bg);
            border-radius: 8px;
            border: 1px solid var(--bs-border-color);
        }
        
        .test-stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .test-stat-label {
            font-size: 0.875rem;
            color: var(--bs-gray-600);
        }
        
        .category-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            border-radius: 4px;
            margin-right: 0.5rem;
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
            <h1>Practice Tests</h1>
            <p class="text-muted">Prepare for your exams with practice tests</p>
        </div>
        
        <div class="content-body">
            <!-- Progress Overview -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card progress-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="card-title mb-0">Overall Progress</h5>
                                <span class="badge bg-white text-primary">85% Complete</span>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar" role="progressbar" style="width: 85%"></div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="text-white">
                                        <small>Tests Completed</small>
                                        <h4 class="mb-0">17/20</h4>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-white">
                                        <small>Average Score</small>
                                        <h4 class="mb-0">87%</h4>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-white">
                                        <small>Time Spent</small>
                                        <h4 class="mb-0">12.5 hrs</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Quick Actions</h5>
                            <button class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-plus-circle me-2"></i> Start New Test
                            </button>
                            <button class="btn btn-outline-primary w-100">
                                <i class="fas fa-history me-2"></i> View History
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Available Tests -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Available Tests</h5>
                            <div class="d-flex gap-2">
                                <select class="form-select form-select-sm" style="width: auto;">
                                    <option value="">All Subjects</option>
                                    <option value="anatomy">Anatomy</option>
                                    <option value="nursing">Nursing</option>
                                    <option value="ethics">Medical Ethics</option>
                                </select>
                                <select class="form-select form-select-sm" style="width: auto;">
                                    <option value="">All Types</option>
                                    <option value="quiz">Quiz</option>
                                    <option value="exam">Exam</option>
                                    <option value="practice">Practice Test</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <!-- Anatomy Test -->
                                <div class="col-md-4">
                                    <div class="card test-card">
                                        <div class="card-body">
                                            <div class="test-icon bg-primary-subtle text-primary">
                                                <i class="fas fa-brain"></i>
                                            </div>
                                            <div class="test-title">Anatomy 202 - Midterm Practice</div>
                                            <div class="test-info">
                                                <div class="mb-2">
                                                    <span class="category-badge bg-primary-subtle text-primary">Anatomy</span>
                                                    <span class="category-badge bg-info-subtle text-info">Practice Test</span>
                                                </div>
                                                <p class="mb-2">50 questions • 60 minutes</p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-success">
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star-half-alt"></i>
                                                    </span>
                                                    <button class="btn btn-sm btn-primary">Start Test</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Nursing Test -->
                                <div class="col-md-4">
                                    <div class="card test-card">
                                        <div class="card-body">
                                            <div class="test-icon bg-success-subtle text-success">
                                                <i class="fas fa-user-nurse"></i>
                                            </div>
                                            <div class="test-title">Nursing 201 - Patient Care Quiz</div>
                                            <div class="test-info">
                                                <div class="mb-2">
                                                    <span class="category-badge bg-success-subtle text-success">Nursing</span>
                                                    <span class="category-badge bg-warning-subtle text-warning">Quiz</span>
                                                </div>
                                                <p class="mb-2">30 questions • 45 minutes</p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-success">
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="far fa-star"></i>
                                                    </span>
                                                    <button class="btn btn-sm btn-primary">Start Test</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Ethics Test -->
                                <div class="col-md-4">
                                    <div class="card test-card">
                                        <div class="card-body">
                                            <div class="test-icon bg-info-subtle text-info">
                                                <i class="fas fa-balance-scale"></i>
                                            </div>
                                            <div class="test-title">Medical Ethics 101 - Final Review</div>
                                            <div class="test-info">
                                                <div class="mb-2">
                                                    <span class="category-badge bg-info-subtle text-info">Ethics</span>
                                                    <span class="category-badge bg-danger-subtle text-danger">Exam</span>
                                                </div>
                                                <p class="mb-2">40 questions • 90 minutes</p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-success">
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                        <i class="fas fa-star"></i>
                                                    </span>
                                                    <button class="btn btn-sm btn-primary">Start Test</button>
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
            
            <!-- Recent Activity and Stats -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Recent Test Activity</h5>
                        </div>
                        <div class="card-body">
                            <div class="recent-test">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">Anatomy 202 - Midterm Practice</h6>
                                        <p class="text-muted mb-1">Completed 2 hours ago</p>
                                        <div class="test-stats">
                                            <div class="test-stat">
                                                <div class="test-stat-value text-success">92%</div>
                                                <div class="test-stat-label">Score</div>
                                            </div>
                                            <div class="test-stat">
                                                <div class="test-stat-value">45/50</div>
                                                <div class="test-stat-label">Questions</div>
                                            </div>
                                            <div class="test-stat">
                                                <div class="test-stat-value">55m</div>
                                                <div class="test-stat-label">Time</div>
                                            </div>
                                        </div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary">View Details</button>
                                </div>
                            </div>
                            
                            <div class="recent-test">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">Nursing 201 - Patient Care Quiz</h6>
                                        <p class="text-muted mb-1">Completed yesterday</p>
                                        <div class="test-stats">
                                            <div class="test-stat">
                                                <div class="test-stat-value text-warning">85%</div>
                                                <div class="test-stat-label">Score</div>
                                            </div>
                                            <div class="test-stat">
                                                <div class="test-stat-value">25/30</div>
                                                <div class="test-stat-label">Questions</div>
                                            </div>
                                            <div class="test-stat">
                                                <div class="test-stat-value">35m</div>
                                                <div class="test-stat-label">Time</div>
                                            </div>
                                        </div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary">View Details</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Performance by Subject</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="subjectPerformanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize subject performance chart
            const ctx = document.getElementById('subjectPerformanceChart').getContext('2d');
            new Chart(ctx, {
                type: 'radar',
                data: {
                    labels: ['Anatomy', 'Nursing', 'Ethics', 'Patient Care', 'Healthcare Systems'],
                    datasets: [{
                        label: 'Performance (%)',
                        data: [92, 85, 88, 90, 87],
                        backgroundColor: 'rgba(32, 201, 151, 0.2)',
                        borderColor: 'rgba(32, 201, 151, 1)',
                        pointBackgroundColor: 'rgba(32, 201, 151, 1)',
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: 'rgba(32, 201, 151, 1)'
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
                            suggestedMin: 50,
                            suggestedMax: 100
                        }
                    }
                }
            });
            
            // Add click handlers for test cards
            document.querySelectorAll('.test-card').forEach(card => {
                card.addEventListener('click', function() {
                    const testTitle = this.querySelector('.test-title').textContent;
                    Swal.fire({
                        title: 'Start Test',
                        text: `Are you sure you want to start "${testTitle}"?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Start Test',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#20c997'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Redirect to test page or show test interface
                            console.log('Starting test:', testTitle);
                        }
                    });
                });
            });
        });
    </script>
</body>
</html> 