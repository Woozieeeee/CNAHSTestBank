<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'search-results';

// Get search parameters
$query = isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '';
$searchCourses = isset($_GET['courses']) && $_GET['courses'] == '1';
$searchExams = isset($_GET['exams']) && $_GET['exams'] == '1';
$searchResources = isset($_GET['resources']) && $_GET['resources'] == '1';

// If no specific category is selected, search all
if (!$searchCourses && !$searchExams && !$searchResources) {
    $searchCourses = $searchExams = $searchResources = true;
}

// Mock search results - in a real app, this would come from a database
$courseResults = $searchCourses ? [
    ['title' => 'Nursing 201', 'description' => 'Introduction to Clinical Nursing', 'instructor' => 'Dr. Jane Smith'],
    ['title' => 'Anatomy 202', 'description' => 'Human Anatomy and Physiology II', 'instructor' => 'Dr. Michael Johnson'],
    ['title' => 'Patient Care 301', 'description' => 'Advanced Patient Assessment', 'instructor' => 'Dr. Robert Chen']
] : [];

$examResults = $searchExams ? [
    ['title' => 'Midterm Exam', 'course' => 'Anatomy 202', 'available_until' => 'Oct 20, 11:59 PM'],
    ['title' => 'Weekly Quiz 5', 'course' => 'Medical Ethics 101', 'available_until' => 'Oct 20, 11:59 PM'],
    ['title' => 'Practice Exam', 'course' => 'Patient Care 301', 'available_until' => 'No deadline']
] : [];

$resourceResults = $searchResources ? [
    ['title' => 'Clinical Skills Handbook', 'type' => 'PDF Document', 'size' => '2.4 MB'],
    ['title' => 'Anatomy Atlas', 'type' => 'Interactive Resource', 'size' => 'Online'],
    ['title' => 'Medical Ethics Case Studies', 'type' => 'PDF Collection', 'size' => '5.7 MB']
] : [];

// Filter results based on search query
if (!empty($query)) {
    $courseResults = array_filter($courseResults, function($item) use ($query) {
        return stripos($item['title'], $query) !== false || stripos($item['description'], $query) !== false;
    });
    
    $examResults = array_filter($examResults, function($item) use ($query) {
        return stripos($item['title'], $query) !== false || stripos($item['course'], $query) !== false;
    });
    
    $resourceResults = array_filter($resourceResults, function($item) use ($query) {
        return stripos($item['title'], $query) !== false || stripos($item['type'], $query) !== false;
    });
}

// Count total results
$totalResults = count($courseResults) + count($examResults) + count($resourceResults);

// If no results, send to 404 page
if ($totalResults === 0) {
    
    header('Location: /NewFolder/errors/404.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - Student Portal</title>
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
        .search-result-item {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .search-result-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .search-highlight {
            background-color: rgba(var(--bs-warning-rgb), 0.2);
            padding: 0.1em 0.2em;
            border-radius: 3px;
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
            <h1>Search Results</h1>
            <p class="text-muted">Showing results for: <strong><?php echo $query; ?></strong></p>
            
            <div class="row mb-4">
                <div class="col-md-9">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" placeholder="Search courses, exams, resources..." value="<?php echo $query; ?>">
                        <button class="btn btn-primary" type="button" id="searchBtn">Search</button>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Filter Results
                        </button>
                        <ul class="dropdown-menu p-3" style="width: 300px;">
                            <li>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="filterCourses" <?php echo $searchCourses ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="filterCourses">Courses</label>
                                </div>
                            </li>
                            <li>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="filterExams" <?php echo $searchExams ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="filterExams">Exams</label>
                                </div>
                            </li>
                            <li>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="filterResources" <?php echo $searchResources ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="filterResources">Resources</label>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <button class="btn btn-sm btn-primary w-100" id="applyFilters">Apply Filters</button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="tab-container-wrapper">
                <div class="tab-container">
                    <div class="tab active" data-tab="all">All Results (<?php echo $totalResults; ?>)</div>
                    <?php if ($searchCourses) { ?>
                    <div class="tab" data-tab="courses">Courses (<?php echo count($courseResults); ?>)</div>
                    <?php } ?>
                    <?php if ($searchExams) { ?>
                    <div class="tab" data-tab="exams">Exams (<?php echo count($examResults); ?>)</div>
                    <?php } ?>
                    <?php if ($searchResources) { ?>
                    <div class="tab" data-tab="resources">Resources (<?php echo count($resourceResults); ?>)</div>
                    <?php } ?>
                </div>
            </div>
        </div>
        
        <div class="content-body">
            <!-- All Results Tab -->
            <div id="all-tab" class="tab-content">
                <?php if ($totalResults === 0) { ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No results found for "<?php echo $query; ?>". Please try another search term.
                    </div>
                <?php } else { ?>
                    <?php if (count($courseResults) > 0) { ?>
                        <h5 class="mb-3">Courses</h5>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
                            <?php foreach ($courseResults as $course) { ?>
                                <div class="col">
                                    <div class="card h-100 search-result-item">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo $course['title']; ?></h5>
                                            <p class="card-text text-muted"><?php echo $course['description']; ?></p>
                                            <div class="d-flex align-items-center">
                                                <img src="https://placehold.co/32x32" class="rounded-circle me-2" alt="Instructor">
                                                <span class="small"><?php echo $course['instructor']; ?></span>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <a href="/NewFolder/student/frontend/views/courses.php" class="btn btn-sm btn-outline-primary">View Course</a>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    
                    <?php if (count($examResults) > 0) { ?>
                        <h5 class="mb-3">Exams</h5>
                        <div class="card mb-4">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Exam Name</th>
                                                <th>Course</th>
                                                <th>Available Until</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($examResults as $exam) { ?>
                                                <tr>
                                                    <td><strong><?php echo $exam['title']; ?></strong></td>
                                                    <td><?php echo $exam['course']; ?></td>
                                                    <td><?php echo $exam['available_until']; ?></td>
                                                    <td class="text-end">
                                                        <a href="/NewFolder/student/frontend/views/exams.php" class="btn btn-sm btn-outline-primary">View Details</a>
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                    
                    <?php if (count($resourceResults) > 0) { ?>
                        <h5 class="mb-3">Resources</h5>
                        <div class="card mb-4">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Resource Name</th>
                                                <th>Type</th>
                                                <th>Size</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($resourceResults as $resource) { ?>
                                                <tr>
                                                    <td><strong><?php echo $resource['title']; ?></strong></td>
                                                    <td><?php echo $resource['type']; ?></td>
                                                    <td><?php echo $resource['size']; ?></td>
                                                    <td class="text-end">
                                                        <a href="/NewFolder/student/frontend/views/resources.php" class="btn btn-sm btn-outline-primary">Access</a>
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>
            
            <!-- Courses Tab -->
            <?php if ($searchCourses) { ?>
            <div id="courses-tab" class="tab-content d-none">
                <?php if (count($courseResults) === 0) { ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No course results found for "<?php echo $query; ?>". Please try another search term.
                    </div>
                <?php } else { ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                        <?php foreach ($courseResults as $course) { ?>
                            <div class="col">
                                <div class="card h-100 search-result-item">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $course['title']; ?></h5>
                                        <p class="card-text text-muted"><?php echo $course['description']; ?></p>
                                        <div class="d-flex align-items-center">
                                            <img src="https://placehold.co/32x32" class="rounded-circle me-2" alt="Instructor">
                                            <span class="small"><?php echo $course['instructor']; ?></span>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <a href="/NewFolder/student/frontend/views/courses.php" class="btn btn-sm btn-outline-primary">View Course</a>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
            <?php } ?>
            
            <!-- Exams Tab -->
            <?php if ($searchExams) { ?>
            <div id="exams-tab" class="tab-content d-none">
                <?php if (count($examResults) === 0) { ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No exam results found for "<?php echo $query; ?>". Please try another search term.
                    </div>
                <?php } else { ?>
                    <div class="card">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Exam Name</th>
                                            <th>Course</th>
                                            <th>Available Until</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($examResults as $exam) { ?>
                                            <tr>
                                                <td><strong><?php echo $exam['title']; ?></strong></td>
                                                <td><?php echo $exam['course']; ?></td>
                                                <td><?php echo $exam['available_until']; ?></td>
                                                <td class="text-end">
                                                    <a href="/NewFolder/student/frontend/views/exams.php" class="btn btn-sm btn-outline-primary">View Details</a>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <?php } ?>
            
            <!-- Resources Tab -->
            <?php if ($searchResources) { ?>
            <div id="resources-tab" class="tab-content d-none">
                <?php if (count($resourceResults) === 0) { ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No resource results found for "<?php echo $query; ?>". Please try another search term.
                    </div>
                <?php } else { ?>
                    <div class="card">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Resource Name</th>
                                            <th>Type</th>
                                            <th>Size</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($resourceResults as $resource) { ?>
                                            <tr>
                                                <td><strong><?php echo $resource['title']; ?></strong></td>
                                                <td><?php echo $resource['type']; ?></td>
                                                <td><?php echo $resource['size']; ?></td>
                                                <td class="text-end">
                                                    <a href="/NewFolder/student/frontend/views/resources.php" class="btn btn-sm btn-outline-primary">Access</a>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    </main>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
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
                });
            });
            
            // Search functionality
            const searchInput = document.querySelector('.content-header .input-group input');
            const searchBtn = document.getElementById('searchBtn');
            const filterCoursesCheckbox = document.getElementById('filterCourses');
            const filterExamsCheckbox = document.getElementById('filterExams');
            const filterResourcesCheckbox = document.getElementById('filterResources');
            const applyFiltersBtn = document.getElementById('applyFilters');
            
            // Function to perform search
            function performSearch() {
                const query = searchInput.value.trim();
                if (query === '') return;
                
                const params = new URLSearchParams();
                params.append('q', query);
                
                if (filterCoursesCheckbox.checked) params.append('courses', '1');
                if (filterExamsCheckbox.checked) params.append('exams', '1');
                if (filterResourcesCheckbox.checked) params.append('resources', '1');
                
                window.location.href = `search-results.php?${params.toString()}`;
            }
            
            // Add event listeners
            if (searchBtn) {
                searchBtn.addEventListener('click', performSearch);
            }
            
            if (searchInput) {
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        performSearch();
                    }
                });
            }
            
            if (applyFiltersBtn) {
                applyFiltersBtn.addEventListener('click', performSearch);
            }
        });
    </script>
</body>

</html> 