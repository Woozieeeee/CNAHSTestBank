<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'courses';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Student Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    
    <style>
        .course-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .course-card .card-img-top {
            height: 140px;
            object-fit: cover;
        }
        
        .course-instructor {
            display: flex;
            align-items: center;
            margin-top: 15px;
        }
        
        .instructor-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-right: 10px;
        }
        
        .course-progress {
            height: 6px;
            margin-top: 15px;
        }
    </style>
</head>

<body class="student-dashboard">
    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Navbar is now inside main-content, matching super_admin structure -->
        <?php include $basePath . '/navbar.php'; ?>
        
        <div class="content-header">
            <h1>My Courses</h1>
            <p class="text-muted">View and manage your enrolled courses</p>
            
            <div class="tab-container-wrapper">
                <div class="tab-container">
                    <div class="tab active" data-tab="current">Current Courses</div>
                    <div class="tab" data-tab="past">Past Courses</div>
                    <div class="tab" data-tab="catalog">Course Catalog</div>
                </div>
            </div>
        </div>
        
        <div class="content-body">
            <!-- Current Courses Tab Content -->
            <div id="current-tab" class="tab-content">
                <div class="row mb-4">
                    <div class="col-md-9">
                        <!-- Using standardized search bar component -->
                        <div class="standard-search-container">
                            <div class="standard-search-bar input-group">
                                <span class="input-group-text bg-transparent">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" placeholder="Search courses...">
                                <button class="btn btn-outline-secondary" type="button">Search</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select">
                            <option selected>Sort by: Recently Accessed</option>
                            <option>Sort by: Course Name (A-Z)</option>
                            <option>Sort by: Course Name (Z-A)</option>
                            <option>Sort by: Instructor</option>
                        </select>
                    </div>
                </div>
                
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
                    <!-- Nursing 201 -->
                    <div class="col">
                        <div class="card course-card">
                            <img src="https://placehold.co/600x200/00573f/FFFFFF/png?text=Nursing+201" class="card-img-top" alt="Nursing 201">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title">Nursing 201</h5>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                <p class="card-text">Fundamentals of Nursing Care</p>
                                <div class="course-instructor">
                                    <img src="https://placehold.co/64" class="instructor-avatar" alt="Dr. Jane Smith">
                                    <div>
                                        <small class="text-muted">Instructor</small>
                                        <p class="mb-0 small">Dr. Jane Smith</p>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Course Progress</small>
                                        <small>65%</small>
                                    </div>
                                    <div class="progress course-progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 65%" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="#" class="btn btn-outline-primary btn-sm w-100">View Course</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Anatomy 202 -->
                    <div class="col">
                        <div class="card course-card">
                            <img src="https://placehold.co/600x200/3AA6B9/FFFFFF/png?text=Anatomy+202" class="card-img-top" alt="Anatomy 202">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title">Anatomy 202</h5>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                <p class="card-text">Human Anatomy & Physiology II</p>
                                <div class="course-instructor">
                                    <img src="https://placehold.co/64" class="instructor-avatar" alt="Dr. Michael Johnson">
                                    <div>
                                        <small class="text-muted">Instructor</small>
                                        <p class="mb-0 small">Dr. Michael Johnson</p>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Course Progress</small>
                                        <small>58%</small>
                                    </div>
                                    <div class="progress course-progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 58%" aria-valuenow="58" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="#" class="btn btn-outline-primary btn-sm w-100">View Course</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Patient Care 301 -->
                    <div class="col">
                        <div class="card course-card">
                            <img src="https://placehold.co/600x200/FF6969/FFFFFF/png?text=Patient+Care+301" class="card-img-top" alt="Patient Care 301">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title">Patient Care 301</h5>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                <p class="card-text">Advanced Patient Care Techniques</p>
                                <div class="course-instructor">
                                    <img src="https://placehold.co/64" class="instructor-avatar" alt="Dr. Sarah Williams">
                                    <div>
                                        <small class="text-muted">Instructor</small>
                                        <p class="mb-0 small">Dr. Sarah Williams</p>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Course Progress</small>
                                        <small>72%</small>
                                    </div>
                                    <div class="progress course-progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 72%" aria-valuenow="72" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="#" class="btn btn-outline-primary btn-sm w-100">View Course</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Medical Ethics 101 -->
                    <div class="col">
                        <div class="card course-card">
                            <img src="https://placehold.co/600x200/B15EFF/FFFFFF/png?text=Medical+Ethics+101" class="card-img-top" alt="Medical Ethics 101">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title">Medical Ethics 101</h5>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                <p class="card-text">Introduction to Medical Ethics</p>
                                <div class="course-instructor">
                                    <img src="https://placehold.co/64" class="instructor-avatar" alt="Prof. Robert Miller">
                                    <div>
                                        <small class="text-muted">Instructor</small>
                                        <p class="mb-0 small">Prof. Robert Miller</p>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Course Progress</small>
                                        <small>85%</small>
                                    </div>
                                    <div class="progress course-progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 85%" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="#" class="btn btn-outline-primary btn-sm w-100">View Course</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Healthcare Systems 201 -->
                    <div class="col">
                        <div class="card course-card">
                            <img src="https://placehold.co/600x200/FFA732/FFFFFF/png?text=Healthcare+Systems+201" class="card-img-top" alt="Healthcare Systems 201">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title">Healthcare Systems 201</h5>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                <p class="card-text">Healthcare Systems & Policy</p>
                                <div class="course-instructor">
                                    <img src="https://placehold.co/64" class="instructor-avatar" alt="Dr. Emily Davis">
                                    <div>
                                        <small class="text-muted">Instructor</small>
                                        <p class="mb-0 small">Dr. Emily Davis</p>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Course Progress</small>
                                        <small>70%</small>
                                    </div>
                                    <div class="progress course-progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 70%" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="#" class="btn btn-outline-primary btn-sm w-100">View Course</a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Current Semester Schedule</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Course</th>
                                                <th>Schedule</th>
                                                <th>Location</th>
                                                <th>Credits</th>
                                                <th>Instructor</th>
                                                <th>Final Exam</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Nursing 201</td>
                                                <td>Mon/Wed 8:00 - 9:30 AM</td>
                                                <td>Health Sciences 302</td>
                                                <td>3</td>
                                                <td>Dr. Jane Smith</td>
                                                <td>Dec 12, 9:00 AM</td>
                                            </tr>
                                            <tr>
                                                <td>Anatomy 202</td>
                                                <td>Tue/Thu 10:00 - 11:30 AM</td>
                                                <td>Health Sciences 405</td>
                                                <td>4</td>
                                                <td>Dr. Michael Johnson</td>
                                                <td>Dec 14, 10:00 AM</td>
                                            </tr>
                                            <tr>
                                                <td>Patient Care 301</td>
                                                <td>Wed/Fri 1:00 - 2:30 PM</td>
                                                <td>Nursing Building 201</td>
                                                <td>4</td>
                                                <td>Dr. Sarah Williams</td>
                                                <td>Dec 15, 1:00 PM</td>
                                            </tr>
                                            <tr>
                                                <td>Medical Ethics 101</td>
                                                <td>Tue 3:00 - 5:50 PM</td>
                                                <td>Liberal Arts 208</td>
                                                <td>3</td>
                                                <td>Prof. Robert Miller</td>
                                                <td>Dec 13, 3:00 PM</td>
                                            </tr>
                                            <tr>
                                                <td>Healthcare Systems 201</td>
                                                <td>Mon/Fri 11:00 AM - 12:30 PM</td>
                                                <td>Health Sciences 201</td>
                                                <td>3</td>
                                                <td>Dr. Emily Davis</td>
                                                <td>Dec 11, 11:00 AM</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Past Courses Tab Content -->
            <div id="past-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Previous Semesters</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="list-group list-group-flush">
                                    <a href="#" class="list-group-item list-group-item-action active">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Spring 2023</h6>
                                            <small>GPA: 3.7</small>
                                        </div>
                                        <p class="mb-1 small">5 courses completed</p>
                                    </a>
                                    <a href="#" class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Fall 2022</h6>
                                            <small>GPA: 3.5</small>
                                        </div>
                                        <p class="mb-1 small">5 courses completed</p>
                                    </a>
                                    <a href="#" class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Spring 2022</h6>
                                            <small>GPA: 3.4</small>
                                        </div>
                                        <p class="mb-1 small">5 courses completed</p>
                                    </a>
                                    <a href="#" class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Fall 2021</h6>
                                            <small>GPA: 3.3</small>
                                        </div>
                                        <p class="mb-1 small">5 courses completed</p>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Academic Progress</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="gpaChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Spring 2023 Courses</h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="semesterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                        Spring 2023
                                    </button>
                                    <ul class="dropdown-menu" aria-labelledby="semesterDropdown">
                                        <li><a class="dropdown-item active" href="#">Spring 2023</a></li>
                                        <li><a class="dropdown-item" href="#">Fall 2022</a></li>
                                        <li><a class="dropdown-item" href="#">Spring 2022</a></li>
                                        <li><a class="dropdown-item" href="#">Fall 2021</a></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Course</th>
                                                <th>Course Title</th>
                                                <th>Credits</th>
                                                <th>Grade</th>
                                                <th>Instructor</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>NURS 102</td>
                                                <td>Introduction to Nursing Practice</td>
                                                <td>3</td>
                                                <td><span class="badge bg-success">A</span></td>
                                                <td>Dr. Patricia Reynolds</td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>ANAT 101</td>
                                                <td>Human Anatomy & Physiology I</td>
                                                <td>4</td>
                                                <td><span class="badge bg-success">A-</span></td>
                                                <td>Dr. Michael Johnson</td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>MEDT 100</td>
                                                <td>Medical Terminology</td>
                                                <td>2</td>
                                                <td><span class="badge bg-success">B+</span></td>
                                                <td>Prof. James Wilson</td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>CHEM 110</td>
                                                <td>Chemistry for Health Sciences</td>
                                                <td>4</td>
                                                <td><span class="badge bg-success">A</span></td>
                                                <td>Dr. Laura Thompson</td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>PSYC 101</td>
                                                <td>Introduction to Psychology</td>
                                                <td>3</td>
                                                <td><span class="badge bg-success">A-</span></td>
                                                <td>Dr. Mark Anderson</td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">View Details</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Course Catalog Tab Content -->
            <div id="catalog-tab" class="tab-content d-none">
                <div class="row mb-4">
                    <div class="col-md-9">
                        <!-- Using standardized search bar component -->
                        <div class="standard-search-container">
                            <div class="standard-search-bar input-group">
                                <span class="input-group-text bg-transparent">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" placeholder="Search course catalog...">
                                <button class="btn btn-outline-secondary" type="button">Search</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select">
                            <option selected>Filter by: All Departments</option>
                            <option>Nursing</option>
                            <option>Anatomy</option>
                            <option>Patient Care</option>
                            <option>Medical Ethics</option>
                            <option>Healthcare Systems</option>
                        </select>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="alert alert-info d-flex align-items-center" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <div>
                                Registration for Spring 2024 begins November 1, 2023. Please consult with your academic advisor before registering for courses.
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Spring 2024 Course Offerings</h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="termDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                        Spring 2024
                                    </button>
                                    <ul class="dropdown-menu" aria-labelledby="termDropdown">
                                        <li><a class="dropdown-item active" href="#">Spring 2024</a></li>
                                        <li><a class="dropdown-item" href="#">Fall 2023</a></li>
                                        <li><a class="dropdown-item" href="#">Summer 2023</a></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Course</th>
                                                <th>Title</th>
                                                <th>Credits</th>
                                                <th>Schedule</th>
                                                <th>Instructor</th>
                                                <th>Availability</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>NURS 301</td>
                                                <td>Advanced Nursing Practice</td>
                                                <td>4</td>
                                                <td>Mon/Wed 9:00 - 10:30 AM</td>
                                                <td>Dr. Jane Smith</td>
                                                <td><span class="badge bg-success">Open (25/30)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>ANAT 301</td>
                                                <td>Advanced Human Anatomy</td>
                                                <td>4</td>
                                                <td>Tue/Thu 11:00 AM - 12:30 PM</td>
                                                <td>Dr. Michael Johnson</td>
                                                <td><span class="badge bg-warning">Waitlist (30/30)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>PTCR 401</td>
                                                <td>Clinical Patient Care</td>
                                                <td>5</td>
                                                <td>Wed/Fri 2:00 - 3:30 PM</td>
                                                <td>Dr. Sarah Williams</td>
                                                <td><span class="badge bg-success">Open (18/25)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>METH 201</td>
                                                <td>Advanced Medical Ethics</td>
                                                <td>3</td>
                                                <td>Tue 3:00 - 5:50 PM</td>
                                                <td>Prof. Robert Miller</td>
                                                <td><span class="badge bg-success">Open (22/35)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>HCSY 301</td>
                                                <td>Healthcare Economics</td>
                                                <td>3</td>
                                                <td>Mon/Fri 11:00 AM - 12:30 PM</td>
                                                <td>Dr. Emily Davis</td>
                                                <td><span class="badge bg-danger">Closed (35/35)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>NURS 350</td>
                                                <td>Pediatric Nursing</td>
                                                <td>4</td>
                                                <td>Tue/Thu 1:00 - 2:30 PM</td>
                                                <td>Dr. Jessica Lee</td>
                                                <td><span class="badge bg-success">Open (15/25)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>NURS 360</td>
                                                <td>Geriatric Nursing</td>
                                                <td>4</td>
                                                <td>Mon/Wed 2:00 - 3:30 PM</td>
                                                <td>Dr. Thomas Wright</td>
                                                <td><span class="badge bg-success">Open (20/25)</span></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-info">Details</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer">
                                <nav aria-label="Course pagination">
                                    <ul class="pagination justify-content-center mb-0">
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
                    
                    // Initialize charts if needed
                    if (tabId === 'past') {
                        initializeGpaChart();
                    }
                });
            });
            
            // Initialize GPA chart
            function initializeGpaChart() {
                const ctx = document.getElementById('gpaChart').getContext('2d');
                
                if (window.gpaChart instanceof Chart) {
                    window.gpaChart.destroy();
                }
                
                window.gpaChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Fall 2021', 'Spring 2022', 'Fall 2022', 'Spring 2023', 'Fall 2023'],
                        datasets: [{
                            label: 'GPA',
                            data: [3.3, 3.4, 3.5, 3.7, 3.7],
                            borderColor: 'rgba(0, 123, 255, 1)',
                            backgroundColor: 'rgba(0, 123, 255, 0.1)',
                            borderWidth: 2,
                            tension: 0.3,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                min: 2.0,
                                max: 4.0,
                                ticks: {
                                    stepSize: 0.5
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>

</html> 