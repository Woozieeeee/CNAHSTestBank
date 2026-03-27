<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'results';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - Student Portal</title>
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
</head>

<body class="student-dashboard">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="content-header">
            <h1>My Results</h1>
            <p class="text-muted">View your academic performance and test results</p>
            
            <div class="tab-container-wrapper">
                <div class="tab-container">
                    <div class="tab active" data-tab="summary">Performance Summary</div>
                    <div class="tab" data-tab="recent">Recent Tests</div>
                    <div class="tab" data-tab="all">All Results</div>
                </div>
            </div>
        </div>
        
        <div class="content-body">
            <!-- Performance Summary Tab Content -->
            <div id="summary-tab" class="tab-content">
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-muted mb-3">Current GPA</h5>
                                <div class="display-1 fw-bold mb-0">3.7</div>
                                <p class="text-muted">Current semester</p>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="d-block fw-bold">3.5</span>
                                        <small class="text-muted">Previous</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold text-success">+0.2</span>
                                        <small class="text-muted">Change</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold">3.8</span>
                                        <small class="text-muted">Goal</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-muted mb-3">Test Average</h5>
                                <div class="display-1 fw-bold mb-0">86<small class="fs-4">%</small></div>
                                <p class="text-muted">Across all courses</p>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="d-block fw-bold">92%</span>
                                        <small class="text-muted">Highest</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold">76%</span>
                                        <small class="text-muted">Lowest</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold">78%</span>
                                        <small class="text-muted">Class Avg</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-muted mb-3">Tests Completed</h5>
                                <div class="display-1 fw-bold mb-0">12</div>
                                <p class="text-muted">Current semester</p>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="d-block fw-bold">18</span>
                                        <small class="text-muted">Total</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold">3</span>
                                        <small class="text-muted">Upcoming</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold">0</span>
                                        <small class="text-muted">Missed</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-muted mb-3">Class Standing</h5>
                                <div class="display-1 fw-bold mb-0">8<small class="fs-4">th</small></div>
                                <p class="text-muted">Out of 45 students</p>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="d-block fw-bold">92nd</span>
                                        <small class="text-muted">Percentile</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold text-success">↑ 4</span>
                                        <small class="text-muted">From last</small>
                                    </div>
                                    <div>
                                        <span class="d-block fw-bold">Top 10%</span>
                                        <small class="text-muted">Goal</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Performance Trend</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="performanceTrendChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Performance by Subject</h5>
                            </div>
                            <div class="card-body">
                                <div class="subject-performance">
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Nursing 201</span>
                                            <span class="fw-medium">92%</span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: 92%;" aria-valuenow="92" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Anatomy 202</span>
                                            <span class="fw-medium">78%</span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: 78%;" aria-valuenow="78" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Patient Care 301</span>
                                            <span class="fw-medium">85%</span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: 85%;" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Medical Ethics 101</span>
                                            <span class="fw-medium">90%</span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: 90%;" aria-valuenow="90" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Healthcare Systems 201</span>
                                            <span class="fw-medium">91%</span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: 91%;" aria-valuenow="91" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Strengths & Weaknesses</h5>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary active">Topics</button>
                                    <button type="button" class="btn btn-outline-secondary">Question Types</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Topic</th>
                                                <th>Score</th>
                                                <th>Class Avg</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Cardiovascular System</td>
                                                <td>95%</td>
                                                <td>76%</td>
                                                <td><span class="badge bg-success">Strength</span></td>
                                            </tr>
                                            <tr>
                                                <td>Respiratory Disorders</td>
                                                <td>92%</td>
                                                <td>75%</td>
                                                <td><span class="badge bg-success">Strength</span></td>
                                            </tr>
                                            <tr>
                                                <td>Patient Assessment</td>
                                                <td>88%</td>
                                                <td>82%</td>
                                                <td><span class="badge bg-primary">Proficient</span></td>
                                            </tr>
                                            <tr>
                                                <td>Ethical Decision Making</td>
                                                <td>75%</td>
                                                <td>73%</td>
                                                <td><span class="badge bg-primary">Proficient</span></td>
                                            </tr>
                                            <tr>
                                                <td>Pharmacology</td>
                                                <td>68%</td>
                                                <td>75%</td>
                                                <td><span class="badge bg-warning">Needs Improvement</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Recommended Study Areas</h5>
                            </div>
                            <div class="card-body">
                                <div class="recommendation-item mb-3 p-3 border rounded">
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-warning me-2">Priority</span>
                                        <h6 class="mb-0">Pharmacology</h6>
                                    </div>
                                    <p class="small mb-2">Your score is 7% below class average. Focus on drug classifications and interactions.</p>
                                    <a href="/NewFolder/student/frontend/views/resources.php?tab=practice" class="btn btn-sm btn-outline-primary">Practice Tests</a>
                                </div>
                                
                                <div class="recommendation-item mb-3 p-3 border rounded">
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-info me-2">Suggested</span>
                                        <h6 class="mb-0">Healthcare Economics</h6>
                                    </div>
                                    <p class="small mb-2">Improve your understanding of healthcare systems and insurance policies.</p>
                                    <a href="/NewFolder/student/frontend/views/resources.php?tab=practice" class="btn btn-sm btn-outline-primary">Practice Tests</a>
                                </div>
                                
                                <div class="recommendation-item p-3 border rounded">
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-info me-2">Suggested</span>
                                        <h6 class="mb-0">Case Studies</h6>
                                    </div>
                                    <p class="small mb-2">Work through additional case studies to strengthen your clinical reasoning skills.</p>
                                    <a href="/NewFolder/student/frontend/views/resources.php" class="btn btn-sm btn-outline-primary">View Resources</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Tests Tab Content -->
            <div id="recent-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Recent Test Results</h5>
                                <div class="input-group" style="width: 300px;">
                                    <input type="text" class="form-control form-control-sm" placeholder="Search tests...">
                                    <button class="btn btn-sm btn-outline-secondary" type="button">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Test Name</th>
                                                <th>Course</th>
                                                <th>Date</th>
                                                <th>Score</th>
                                                <th>Class Average</th>
                                                <th>Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium">Quiz 4</span>
                                                </td>
                                                <td>Medical Ethics 101</td>
                                                <td>Today, 9:45 AM</td>
                                                <td class="fw-medium text-success">18/20 (90%)</td>
                                                <td>78%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium">Practice Test</span>
                                                </td>
                                                <td>Anatomy 202</td>
                                                <td>Oct 15, 10:15 AM</td>
                                                <td class="fw-medium text-success">42/50 (84%)</td>
                                                <td>72%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium">Midterm Exam</span>
                                                </td>
                                                <td>Healthcare Systems 201</td>
                                                <td>Oct 12, 4:25 PM</td>
                                                <td class="fw-medium text-success">91/100 (91%)</td>
                                                <td>75%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium">Quiz 2</span>
                                                </td>
                                                <td>Medical Ethics 101</td>
                                                <td>Oct 5, 2023</td>
                                                <td class="fw-medium text-primary">16/20 (80%)</td>
                                                <td>77%</td>
                                                <td><span class="badge bg-primary">Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium">Quiz 2</span>
                                                </td>
                                                <td>Anatomy 202</td>
                                                <td>Oct 1, 2023</td>
                                                <td class="fw-medium text-warning">38/50 (76%)</td>
                                                <td>70%</td>
                                                <td><span class="badge bg-primary">Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Showing 5 of 18 results</span>
                                <nav aria-label="Test result pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item disabled">
                                            <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                                        </li>
                                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                                        <li class="page-item">
                                            <a class="page-link" href="#">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Test Result Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info" role="alert">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Select a test from the table above to view detailed results.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- All Results Tab Content -->
            <div id="all-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" placeholder="Search by test name, course, date...">
                            <button class="btn btn-outline-secondary" type="button">Search</button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <select class="form-select">
                                <option selected>All Courses</option>
                                <option>Nursing 201</option>
                                <option>Anatomy 202</option>
                                <option>Patient Care 301</option>
                                <option>Medical Ethics 101</option>
                                <option>Healthcare Systems 201</option>
                            </select>
                            <select class="form-select">
                                <option selected>Current Semester</option>
                                <option>Last Semester</option>
                                <option>All Time</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <ul class="nav nav-tabs card-header-tabs">
                                    <li class="nav-item">
                                        <a class="nav-link active" href="#">All Results</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="#">Quizzes</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="#">Midterms</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="#">Finals</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="#">Practice Tests</a>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>
                                                    <div class="d-flex align-items-center">
                                                        Test Name
                                                        <button class="btn btn-sm ms-1 py-0">
                                                            <i class="fas fa-sort"></i>
                                                        </button>
                                                    </div>
                                                </th>
                                                <th>
                                                    <div class="d-flex align-items-center">
                                                        Course
                                                        <button class="btn btn-sm ms-1 py-0">
                                                            <i class="fas fa-sort"></i>
                                                        </button>
                                                    </div>
                                                </th>
                                                <th>
                                                    <div class="d-flex align-items-center">
                                                        Date
                                                        <button class="btn btn-sm ms-1 py-0">
                                                            <i class="fas fa-sort-down"></i>
                                                        </button>
                                                    </div>
                                                </th>
                                                <th>
                                                    <div class="d-flex align-items-center">
                                                        Score
                                                        <button class="btn btn-sm ms-1 py-0">
                                                            <i class="fas fa-sort"></i>
                                                        </button>
                                                    </div>
                                                </th>
                                                <th>Class Average</th>
                                                <th>Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="fw-medium">Quiz 4</span></td>
                                                <td>Medical Ethics 101</td>
                                                <td>Today, 9:45 AM</td>
                                                <td class="fw-medium text-success">18/20 (90%)</td>
                                                <td>78%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Practice Test</span></td>
                                                <td>Anatomy 202</td>
                                                <td>Oct 15, 10:15 AM</td>
                                                <td class="fw-medium text-success">42/50 (84%)</td>
                                                <td>72%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Midterm Exam</span></td>
                                                <td>Healthcare Systems 201</td>
                                                <td>Oct 12, 4:25 PM</td>
                                                <td class="fw-medium text-success">91/100 (91%)</td>
                                                <td>75%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Quiz 2</span></td>
                                                <td>Medical Ethics 101</td>
                                                <td>Oct 5, 2023</td>
                                                <td class="fw-medium text-primary">16/20 (80%)</td>
                                                <td>77%</td>
                                                <td><span class="badge bg-primary">Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Quiz 2</span></td>
                                                <td>Anatomy 202</td>
                                                <td>Oct 1, 2023</td>
                                                <td class="fw-medium text-warning">38/50 (76%)</td>
                                                <td>70%</td>
                                                <td><span class="badge bg-primary">Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Quiz 1</span></td>
                                                <td>Patient Care 301</td>
                                                <td>Sep 28, 2023</td>
                                                <td class="fw-medium text-success">27/30 (90%)</td>
                                                <td>81%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Quiz 1</span></td>
                                                <td>Nursing 201</td>
                                                <td>Sep 20, 2023</td>
                                                <td class="fw-medium text-success">24/25 (96%)</td>
                                                <td>82%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="fw-medium">Quiz 1</span></td>
                                                <td>Medical Ethics 101</td>
                                                <td>Sep 18, 2023</td>
                                                <td class="fw-medium text-success">18/20 (90%)</td>
                                                <td>79%</td>
                                                <td><span class="badge bg-success">Above Average</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Showing 8 of 18 results</span>
                                <nav aria-label="Test result pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item disabled">
                                            <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                                        </li>
                                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                                        <li class="page-item">
                                            <a class="page-link" href="#">Next</a>
                                        </li>
                                    </ul>
                                </nav>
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
    <script src="/NewFolder/student/frontend/js/notification.js"></script>
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
    <script>
        window.chatbotContext = { page: 'results', pageName: 'My Results' };
    </script>
    <script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tab switching functionality
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Remove active class from all tabs
                    tabs.forEach(t => t.classList.remove('active'));
                    
                    // Add active class to current tab
                    this.classList.add('active');
                    
                    // Hide all tab contents
                    tabContents.forEach(content => {
                        content.classList.add('d-none');
                    });
                    
                    // Show current tab content
                    document.getElementById(`${tabId}-tab`).classList.remove('d-none');
                    
                    // Re-initialize charts if needed
                    if (tabId === 'summary') {
                        initializePerformanceChart();
                    }
                });
            });
            
            // Initialize performance trend chart
            function initializePerformanceChart() {
                const ctx = document.getElementById('performanceTrendChart').getContext('2d');
                
                if (window.performanceChart instanceof Chart) {
                    window.performanceChart.destroy();
                }
                
                window.performanceChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Sep 10', 'Sep 18', 'Sep 20', 'Sep 28', 'Oct 1', 'Oct 5', 'Oct 12', 'Oct 15', 'Today'],
                        datasets: [
                            {
                                label: 'Your Scores',
                                data: [88, 90, 96, 90, 76, 80, 91, 84, 90],
                                borderColor: 'rgba(0, 123, 255, 1)',
                                backgroundColor: 'rgba(0, 123, 255, 0.05)',
                                tension: 0.3,
                                fill: true
                            },
                            {
                                label: 'Class Average',
                                data: [78, 79, 82, 81, 70, 77, 75, 72, 78],
                                borderColor: 'rgba(108, 117, 125, 0.8)',
                                borderDash: [5, 5],
                                tension: 0.3,
                                fill: false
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
                                mode: 'index',
                                intersect: false,
                            }
                        },
                        scales: {
                            y: {
                                min: 50,
                                max: 100,
                                ticks: {
                                    stepSize: 10
                                }
                            }
                        }
                    }
                });
            }
            
            // Initialize charts on page load
            initializePerformanceChart();
        });
    </script>
</body>

</html> 