/**
 * Performance Analysis Dashboard Management
 * This file handles tab switching and dashboard loading for the performance analysis interface
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize tab functionality
    initTabs();

    // Set up filters
    initFilters();

    // Initialize charts for the active tab
    loadTabDashboard('overview');
});

/**
 * Initialize tab functionality
 */
function initTabs() {
    const tabs = document.querySelectorAll('.tab-container .tab');

    tabs.forEach((tab) => {
        tab.addEventListener('click', function () {
            const tabId = this.getAttribute('data-tab');

            // Update active tab
            document.querySelectorAll('.tab').forEach((t) => {
                t.classList.toggle('active', t === this);
            });

            // Load the correct dashboard
            loadTabDashboard(tabId);
        });
    });
}

/**
 * Initialize filter components
 */
function initFilters() {
    // Initialize date range picker if available
    if (typeof flatpickr !== 'undefined' && document.getElementById('dateRange')) {
        flatpickr('#dateRange', {
            mode: 'range',
            dateFormat: 'Y-m-d',
            defaultDate: [new Date().setDate(new Date().getDate() - 30), new Date()],
            maxDate: 'today'
        });
    }

    // Set up filter button
    const filterBtn = document.getElementById('applyFilters');
    if (filterBtn) {
        filterBtn.addEventListener('click', function () {
            // Show loading indicator
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Applying Filters',
                    text: 'Updating performance metrics...',
                    icon: 'info',
                    timer: 1500,
                    showConfirmButton: false
                });
            }

            // Get the active tab
            const activeTab = document.querySelector('.tab.active');
            if (activeTab) {
                loadTabDashboard(activeTab.getAttribute('data-tab'));
            }
        });
    }
}

/**
 * Load dashboard content for the specified tab
 *
 * @param {string} tabId - ID of the tab to load
 */
function loadTabDashboard(tabId) {
    // Hide all tab content
    document.querySelectorAll('.tab-content').forEach((content) => {
        content.style.display = 'none';
    });

    // Show content for the selected tab
    const tabContent = document.getElementById(tabId + '-tab');
    if (tabContent) {
        tabContent.style.display = 'block';
    } else {
        // If tab content doesn't exist, load it via API
        fetchDashboardData(tabId);
    }
}

/**
 * Fetch dashboard data from API
 *
 * @param {string} tabId - ID of the dashboard to fetch
 */
function fetchDashboardData(tabId) {
    // Show loading indicator in content area
    const contentBody = document.querySelector('.content-body');
    contentBody.innerHTML =
        '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-3">Loading dashboard...</p></div>';

    // Fetch dashboard data from API
    fetch(`/NewFolder/admin/backend/api/performance_dashboards.php?dashboard=${tabId}`)
        .then((response) => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then((data) => {
            if (data.success) {
                renderDashboard(tabId, data.data);
            } else {
                showError(data.message || 'Unknown error occurred');
            }
        })
        .catch((error) => {
            showError(error.message);
        });
}

/**
 * Show error message
 *
 * @param {string} message - Error message to display
 */
function showError(message) {
    const contentBody = document.querySelector('.content-body');
    contentBody.innerHTML = `
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>
            <strong>Error:</strong> ${message}
        </div>
    `;
}

/**
 * Render dashboard content
 *
 * @param {string} tabId - ID of the dashboard to render
 * @param {Object} data - Dashboard data from API
 */
function renderDashboard(tabId, data) {
    // Render appropriate dashboard based on tab ID
    switch (tabId) {
        case 'overview':
            renderOverviewDashboard(data);
            break;
        case 'students':
            renderStudentsDashboard(data);
            break;
        case 'exams':
            renderExamsDashboard(data);
            break;
        case 'subjects':
            renderSubjectsDashboard(data);
            break;
        default:
            showError('Unknown dashboard type');
    }
}

/**
 * Render the Overview Dashboard
 *
 * @param {Object} data - Dashboard data from API
 */
function renderOverviewDashboard(data) {
    const contentBody = document.querySelector('.content-body');

    // Create HTML for the dashboard
    let html = `
        <div class="performance-filters mb-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <input type="text" class="form-control" id="dateRange" placeholder="Select date range">
                </div>
                <div class="col-md-3">
                    <label for="departmentFilter" class="form-label">Department</label>
                    <select class="form-select" id="departmentFilter">
                        <option value="">All Departments</option>
                        <option value="nursing">Nursing</option>
                        <option value="pharmacy">Pharmacy</option>
                        <option value="medicine">Medicine</option>
                        <option value="dentistry">Dentistry</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="examTypeFilter" class="form-label">Exam Type</label>
                    <select class="form-select" id="examTypeFilter">
                        <option value="">All Types</option>
                        <option value="final">Final Exams</option>
                        <option value="midterm">Midterm Exams</option>
                        <option value="quiz">Quizzes</option>
                        <option value="practice">Practice Tests</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button id="applyFilters" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </div>

        <!-- Key Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Avg. Score</h6>
                                <h3 class="mb-0">${data.stats.avgScore}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-chart-line text-primary"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="trend-indicator ${parseFloat(data.stats.avgScoreTrend) >= 0 ? 'trend-up' : 'trend-down'}">
                                <i class="fas fa-arrow-${parseFloat(data.stats.avgScoreTrend) >= 0 ? 'up' : 'down'} me-1"></i> 
                                ${data.stats.avgScoreTrend.replace('-', '')}
                            </span>
                            vs previous period
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Pass Rate</h6>
                                <h3 class="mb-0">${data.stats.passRate}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="trend-indicator ${parseFloat(data.stats.passRateTrend) >= 0 ? 'trend-up' : 'trend-down'}">
                                <i class="fas fa-arrow-${parseFloat(data.stats.passRateTrend) >= 0 ? 'up' : 'down'} me-1"></i> 
                                ${data.stats.passRateTrend.replace('-', '')}
                            </span>
                            vs previous period
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Completion Rate</h6>
                                <h3 class="mb-0">${data.stats.completionRate}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-tasks text-info"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="trend-indicator ${parseFloat(data.stats.completionRateTrend) >= 0 ? 'trend-up' : 'trend-down'}">
                                <i class="fas fa-arrow-${parseFloat(data.stats.completionRateTrend) >= 0 ? 'up' : 'down'} me-1"></i> 
                                ${data.stats.completionRateTrend.replace('-', '')}
                            </span>
                            vs previous period
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Avg. Time</h6>
                                <h3 class="mb-0">${data.stats.avgTime}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-clock text-warning"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="trend-indicator ${parseFloat(data.stats.avgTimeTrend) >= 0 ? 'trend-up' : 'trend-down'}">
                                <i class="fas fa-arrow-${parseFloat(data.stats.avgTimeTrend) >= 0 ? 'up' : 'down'} me-1"></i> 
                                ${data.stats.avgTimeTrend.replace('-', '')}
                            </span>
                            vs previous period
                        </p>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Add chart containers and tables
    html += `
        <!-- Performance Charts -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Score Distribution</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="scoreDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Performance by Subject</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="subjectPerformanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Performance Trends</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="performanceTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Question Type Performance</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="questionTypeChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Add Top Performers Table
    html += `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Top Performers</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Department</th>
                                <th>Exams Taken</th>
                                <th>Avg. Score</th>
                                <th>Completion Time</th>
                                <th>Trend</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add top performers to the table
    data.topPerformers.forEach((student) => {
        html += `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-circle me-2">
                            <div class="avatar-initials">${student.initials}</div>
                        </div>
                        <div>${student.name}</div>
                    </div>
                </td>
                <td>${student.department}</td>
                <td>${student.examsTaken}</td>
                <td>${student.avgScore}</td>
                <td>${student.completionTime}</td>
                <td>
                    <span class="trend-indicator ${parseFloat(student.trend) >= 0 ? 'trend-up' : 'trend-down'}">
                        <i class="fas fa-arrow-${parseFloat(student.trend) >= 0 ? 'up' : 'down'} me-1"></i> 
                        ${student.trend.replace('-', '')}
                    </span>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Add Areas for Improvement Table
    html += `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Areas for Improvement</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export Report
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Avg. Score</th>
                                <th>Success Rate</th>
                                <th>Attempts</th>
                                <th>Recommended Action</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add improvement areas to the table
    data.areasForImprovement.forEach((area) => {
        html += `
            <tr>
                <td>${area.subject}</td>
                <td>${area.category}</td>
                <td>${area.avgScore}</td>
                <td>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar" role="progressbar" style="width: ${area.successRate}%;" 
                            aria-valuenow="${area.successRate}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <small class="mt-1 d-block">${area.successRate}%</small>
                </td>
                <td>${area.attempts}</td>
                <td>
                    <span class="badge ${area.recommendedAction === 'Curriculum Review' ? 'bg-warning text-dark' : 'bg-info'}">${area.recommendedAction}</span>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML
    contentBody.innerHTML = html;

    // Create and render charts
    createScoreDistributionChart(data.scoreDistribution);
    createSubjectPerformanceChart(data.subjectPerformance);
    createPerformanceTrendChart(data.performanceTrend);
    createQuestionTypeChart(data.questionType);

    // Initialize filters
    initFilters();
}

/**
 * Render the Students Dashboard
 *
 * @param {Object} data - Dashboard data from API
 */
function renderStudentsDashboard(data) {
    const contentBody = document.querySelector('.content-body');

    // Create HTML for the dashboard
    let html = `
        <div class="performance-filters mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <input type="text" class="form-control" id="dateRange" placeholder="Select date range">
                </div>
                <div class="col-md-3">
                    <label for="departmentFilter" class="form-label">Department</label>
                    <select class="form-select" id="departmentFilter">
                        <option value="">All Departments</option>
                        <option value="nursing">Nursing</option>
                        <option value="pharmacy">Pharmacy</option>
                        <option value="medicine">Medicine</option>
                        <option value="dentistry">Dentistry</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="academicYearFilter" class="form-label">Academic Year</label>
                    <select class="form-select" id="academicYearFilter">
                        <option value="">All Years</option>
                        <option value="1">Year 1</option>
                        <option value="2">Year 2</option>
                        <option value="3">Year 3</option>
                        <option value="4">Year 4</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button id="applyFilters" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </div>

        <!-- Key Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Students</h6>
                                <h3 class="mb-0">${data.stats.totalStudents}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-users text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Active Students</h6>
                                <h3 class="mb-0">${data.stats.activeStudents}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-user-check text-success"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            ${Math.round((data.stats.activeStudents / data.stats.totalStudents) * 100)}% activity rate
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Avg. Exams Taken</h6>
                                <h3 class="mb-0">${data.stats.avgExamsTaken}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-file-alt text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Avg. GPA</h6>
                                <h3 class="mb-0">${data.stats.avgGPA}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-graduation-cap text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Distribution Charts -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Students by Department</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="departmentChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Students by Academic Year</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="academicYearChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance by Year and Student Activity Charts -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Performance by Academic Year</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="performanceByYearChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Student Activity by Day</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="studentActivityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Add Top Improvements Table
    html += `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Top Improvements</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Department</th>
                                <th>Improvement</th>
                                <th>Avg. Score</th>
                                <th>Study Hours</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add top improvements to the table
    data.topImprovements.forEach((student) => {
        html += `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-circle me-2">
                            <div class="avatar-initials">${student.initials}</div>
                        </div>
                        <div>${student.name}</div>
                    </div>
                </td>
                <td>${student.department}</td>
                <td>
                    <span class="trend-indicator trend-up">
                        <i class="fas fa-arrow-up me-1"></i> ${student.improvement}
                    </span>
                </td>
                <td>${student.avgScore}</td>
                <td>${student.studyHours} hrs</td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML
    contentBody.innerHTML = html;

    // Create and render charts
    createDepartmentChart(data.studentDistribution.departments);
    createAcademicYearChart(data.studentDistribution.academicYear);
    createPerformanceByYearChart(data.performanceByYear);
    createStudentActivityChart(data.studentActivity);

    // Initialize filters
    initFilters();
}

/**
 * Render the Exams Dashboard
 *
 * @param {Object} data - Dashboard data from API
 */
function renderExamsDashboard(data) {
    const contentBody = document.querySelector('.content-body');

    // Create HTML for the dashboard
    let html = `
        <div class="performance-filters mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <input type="text" class="form-control" id="dateRange" placeholder="Select date range">
                </div>
                <div class="col-md-3">
                    <label for="examTypeFilter" class="form-label">Exam Type</label>
                    <select class="form-select" id="examTypeFilter">
                        <option value="">All Types</option>
                        <option value="final">Final Exams</option>
                        <option value="midterm">Midterm Exams</option>
                        <option value="quiz">Quizzes</option>
                        <option value="practice">Practice Tests</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="subjectFilter" class="form-label">Subject</label>
                    <select class="form-select" id="subjectFilter">
                        <option value="">All Subjects</option>
                        <option value="anatomy">Anatomy</option>
                        <option value="physiology">Physiology</option>
                        <option value="pharmacology">Pharmacology</option>
                        <option value="pathology">Pathology</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button id="applyFilters" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </div>

        <!-- Key Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Exams</h6>
                                <h3 class="mb-0">${data.stats.totalExams}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-file-alt text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Avg. Completion Time</h6>
                                <h3 class="mb-0">${data.stats.avgCompletionTime}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-clock text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Completion Rate</h6>
                                <h3 class="mb-0">${data.stats.completionRate}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-tasks text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card statistics-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Exams Taken</h6>
                                <h3 class="mb-0">${data.stats.examsTaken}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-pencil-alt text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exam Analysis Charts -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Exam Activity by Week</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="examActivityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Exam Types Distribution</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="examTypesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Difficulty Distribution</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="difficultyDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Exam Type Breakdown</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="examTypeBreakdownChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Add Top Performing Exams Table
    html += `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Top Performing Exams</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Exam Name</th>
                                <th>Type</th>
                                <th>Department</th>
                                <th>Completions</th>
                                <th>Avg. Score</th>
                                <th>Pass Rate</th>
                                <th>Difficulty</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add top exams data to the table
    data.topExams.forEach((exam) => {
        html += `
            <tr>
                <td>${exam.title}</td>
                <td>${exam.type}</td>
                <td>${exam.department}</td>
                <td>${exam.completions}</td>
                <td>${exam.avgScore}</td>
                <td>${exam.passRate}</td>
                <td>
                    <span class="badge ${getDifficultyBadgeClass(exam.difficulty)}">${exam.difficulty}</span>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Add Challenging Exams Table
    html += `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Challenging Exams</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Exam Name</th>
                                <th>Type</th>
                                <th>Department</th>
                                <th>Completions</th>
                                <th>Avg. Score</th>
                                <th>Pass Rate</th>
                                <th>Difficulty</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add challenging exams data to the table
    data.challengingExams.forEach((exam) => {
        html += `
            <tr>
                <td>${exam.title}</td>
                <td>${exam.type}</td>
                <td>${exam.department}</td>
                <td>${exam.completions}</td>
                <td>${exam.avgScore}</td>
                <td>${exam.passRate}</td>
                <td>
                    <span class="badge ${getDifficultyBadgeClass(exam.difficulty)}">${exam.difficulty}</span>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML
    contentBody.innerHTML = html;

    // Create and render charts
    createExamActivityChart(data.examActivity);
    createExamTypesChart(data.examTypes);
    createDifficultyDistributionChart(data.difficultyDistribution);
    createExamTypeBreakdownChart(data.examTypes);

    // Initialize filters
    initFilters();
}

/**
 * Render the Subjects Dashboard
 *
 * @param {Object} data - Dashboard data from API
 */
function renderSubjectsDashboard(data) {
    const contentBody = document.querySelector('.content-body');

    // Create HTML for the dashboard
    let html = `
        <div class="performance-filters mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <input type="text" class="form-control" id="dateRange" placeholder="Select date range">
                </div>
                <div class="col-md-3">
                    <label for="departmentFilter" class="form-label">Department</label>
                    <select class="form-select" id="departmentFilter">
                        <option value="">All Departments</option>
                        <option value="nursing">Nursing</option>
                        <option value="pharmacy">Pharmacy</option>
                        <option value="medicine">Medicine</option>
                        <option value="dentistry">Dentistry</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="academicYearFilter" class="form-label">Academic Year</label>
                    <select class="form-select" id="academicYearFilter">
                        <option value="">All Years</option>
                        <option value="1">Year 1</option>
                        <option value="2">Year 2</option>
                        <option value="3">Year 3</option>
                        <option value="4">Year 4</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button id="applyFilters" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </div>

        <!-- Subject Performance Overview -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Subject Performance Overview</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <canvas id="subjectOverviewChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <h6 class="mb-3">Performance Summary</h6>
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Highest Performing
                                <span class="badge bg-success rounded-pill">${findHighestPerformingSubject(data)}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Lowest Performing
                                <span class="badge bg-danger rounded-pill">${findLowestPerformingSubject(data)}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Most Popular
                                <span class="badge bg-info rounded-pill">${data.stats.mostPopularSubject}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Total Subjects
                                <span class="badge bg-warning text-dark rounded-pill">${data.stats.totalSubjects}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance by Topic and Trend -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Performance by Subject</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="performanceBySubjectChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Difficulty by Subject</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="difficultyBySubjectChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Add Top Subjects Table
    html += `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Top Performing Subjects</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Department</th>
                                <th>Total Exams</th>
                                <th>Avg. Score</th>
                                <th>Pass Rate</th>
                                <th>Popularity</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add top subjects data to the table
    data.topSubjects.forEach((subject) => {
        html += `
            <tr>
                <td>
                    <div class="fw-medium">${subject.name}</div>
                </td>
                <td>${subject.department}</td>
                <td>${subject.totalExams}</td>
                <td>${subject.avgScore}</td>
                <td>${subject.passRate}</td>
                <td>${subject.popularity}</td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Add Challenging Topics Table
    html += `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Challenging Topics</h5>
                <button class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover performance-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Topic</th>
                                <th>Avg. Score</th>
                                <th>Pass Rate</th>
                                <th>Common Errors</th>
                                <th>Recommended Action</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add challenging topics data to the table
    data.challengingTopics.forEach((topic) => {
        html += `
            <tr>
                <td>${topic.subject}</td>
                <td>${topic.topic}</td>
                <td>${topic.avgScore}</td>
                <td>${topic.passRate}</td>
                <td>${topic.commonErrors}</td>
                <td>
                    <span class="badge bg-info">${topic.recommendedAction}</span>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML
    contentBody.innerHTML = html;

    // Create and render charts
    createSubjectOverviewChart(data.subjectsOverview);
    createPerformanceBySubjectChart(data.performanceBySubject);
    createDifficultyBySubjectChart(data.difficultyBySubject);

    // Initialize filters
    initFilters();
}

/**
 * Find the highest performing subject from performance data
 *
 * @param {Object} data - The subject dashboard data
 * @return {string} The name of the highest performing subject
 */
function findHighestPerformingSubject(data) {
    if (
        !data.performanceBySubject ||
        !data.performanceBySubject.labels ||
        !data.performanceBySubject.avgScore
    ) {
        return 'N/A';
    }

    let highestScore = 0;
    let highestIndex = 0;

    data.performanceBySubject.avgScore.forEach((score, index) => {
        if (score > highestScore) {
            highestScore = score;
            highestIndex = index;
        }
    });

    return data.performanceBySubject.labels[highestIndex];
}

/**
 * Find the lowest performing subject from performance data
 *
 * @param {Object} data - The subject dashboard data
 * @return {string} The name of the lowest performing subject
 */
function findLowestPerformingSubject(data) {
    if (
        !data.performanceBySubject ||
        !data.performanceBySubject.labels ||
        !data.performanceBySubject.avgScore
    ) {
        return 'N/A';
    }

    let lowestScore = 100;
    let lowestIndex = 0;

    data.performanceBySubject.avgScore.forEach((score, index) => {
        if (score < lowestScore) {
            lowestScore = score;
            lowestIndex = index;
        }
    });

    return data.performanceBySubject.labels[lowestIndex];
}

/**
 * Get appropriate badge class for difficulty level
 *
 * @param {string} difficulty - Difficulty level (Easy, Medium, Hard, Expert)
 * @return {string} Bootstrap badge class
 */
function getDifficultyBadgeClass(difficulty) {
    switch (difficulty) {
        case 'Easy':
            return 'bg-success';
        case 'Medium':
            return 'bg-warning text-dark';
        case 'Hard':
            return 'bg-danger';
        case 'Expert':
            return 'bg-dark';
        default:
            return 'bg-secondary';
    }
}

// Chart creation functions

/**
 * Create Score Distribution Chart
 *
 * @param {Object} data - Chart data
 */
function createScoreDistributionChart(data) {
    const ctx = document.getElementById('scoreDistributionChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Number of Students',
                    data: data.data,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Students'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Score Range'
                    }
                }
            }
        }
    });
}

/**
 * Create Subject Performance Chart
 *
 * @param {Object} data - Chart data
 */
function createSubjectPerformanceChart(data) {
    const ctx = document.getElementById('subjectPerformanceChart').getContext('2d');

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Average Score (%)',
                    data: data.data,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(75, 192, 192, 1)'
                }
            ]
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
}

/**
 * Create Performance Trend Chart
 *
 * @param {Object} data - Chart data
 */
function createPerformanceTrendChart(data) {
    const ctx = document.getElementById('performanceTrendChart').getContext('2d');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Average Score (%)',
                    data: data.avgScore,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    tension: 0.3
                },
                {
                    label: 'Pass Rate (%)',
                    data: data.passRate,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 2,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: false,
                    min: 50,
                    title: {
                        display: true,
                        text: 'Percentage (%)'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Month'
                    }
                }
            }
        }
    });
}

/**
 * Create Question Type Chart
 *
 * @param {Object} data - Chart data
 */
function createQuestionTypeChart(data) {
    const ctx = document.getElementById('questionTypeChart').getContext('2d');

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [
                {
                    data: data.data,
                    backgroundColor: [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(255, 205, 86, 0.7)',
                        'rgba(255, 99, 132, 0.7)'
                    ],
                    borderColor: [
                        'rgba(54, 162, 235, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(255, 205, 86, 1)',
                        'rgba(255, 99, 132, 1)'
                    ],
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
}

/**
 * Create Department Chart
 *
 * @param {Object} data - Chart data
 */
function createDepartmentChart(data) {
    const ctx = document.getElementById('departmentChart').getContext('2d');

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: data.labels,
            datasets: [
                {
                    data: data.data,
                    backgroundColor: [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(255, 205, 86, 0.7)',
                        'rgba(153, 102, 255, 0.7)'
                    ],
                    borderColor: [
                        'rgba(54, 162, 235, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(255, 205, 86, 1)',
                        'rgba(153, 102, 255, 1)'
                    ],
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
}

/**
 * Create Academic Year Chart
 *
 * @param {Object} data - Chart data
 */
function createAcademicYearChart(data) {
    const ctx = document.getElementById('academicYearChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Number of Students',
                    data: data.data,
                    backgroundColor: 'rgba(75, 192, 192, 0.6)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Students'
                    }
                }
            }
        }
    });
}

/**
 * Create Performance By Year Chart
 *
 * @param {Object} data - Chart data
 */
function createPerformanceByYearChart(data) {
    const ctx = document.getElementById('performanceByYearChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Average Score (%)',
                    data: data.avgScore,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    order: 2
                },
                {
                    label: 'Pass Rate (%)',
                    data: data.passRate,
                    backgroundColor: 'rgba(0, 0, 0, 0)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 2,
                    type: 'line',
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: false,
                    min: 50,
                    title: {
                        display: true,
                        text: 'Percentage (%)'
                    }
                }
            }
        }
    });
}

/**
 * Create Student Activity Chart
 *
 * @param {Object} data - Chart data
 */
function createStudentActivityChart(data) {
    const ctx = document.getElementById('studentActivityChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Exams Taken',
                    data: data.examsTaken,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Study Hours',
                    data: data.studyHours,
                    backgroundColor: 'rgba(255, 99, 132, 0.6)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Exams Taken'
                    },
                    position: 'left'
                },
                y1: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Study Hours'
                    },
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
}

/**
 * Create Exam Activity Chart
 *
 * @param {Object} data - Chart data
 */
function createExamActivityChart(data) {
    const ctx = document.getElementById('examActivityChart').getContext('2d');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Number of Attempts',
                    data: data.attempts,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Attempts'
                    }
                }
            }
        }
    });
}

/**
 * Create Exam Types Chart
 *
 * @param {Object} data - Chart data
 */
function createExamTypesChart(data) {
    const ctx = document.getElementById('examTypesChart').getContext('2d');

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: data.labels,
            datasets: [
                {
                    data: data.data,
                    backgroundColor: [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(255, 205, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)'
                    ],
                    borderColor: [
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(255, 205, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)'
                    ],
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
}

/**
 * Create Exam Type Breakdown Chart
 *
 * @param {Object} data - Chart data
 */
function createExamTypeBreakdownChart(data) {
    const ctx = document.getElementById('examTypeBreakdownChart').getContext('2d');

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [
                {
                    data: data.data,
                    backgroundColor: [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(255, 205, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)'
                    ],
                    borderColor: [
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(255, 205, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)'
                    ],
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
}

/**
 * Create Difficulty Distribution Chart
 *
 * @param {Object} data - Chart data
 */
function createDifficultyDistributionChart(data) {
    const ctx = document.getElementById('difficultyDistributionChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Average Score (%)',
                    data: data.avgScore,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    order: 2
                },
                {
                    label: 'Pass Rate (%)',
                    data: data.passRate,
                    backgroundColor: 'rgba(0, 0, 0, 0)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 2,
                    type: 'line',
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Percentage (%)'
                    }
                }
            }
        }
    });
}

/**
 * Create Performance By Subject Chart
 *
 * @param {Object} data - Chart data
 */
function createPerformanceBySubjectChart(data) {
    const ctx = document.getElementById('performanceBySubjectChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Average Score (%)',
                    data: data.avgScore,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Pass Rate (%)',
                    data: data.passRate,
                    backgroundColor: 'rgba(75, 192, 192, 0.6)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Percentage (%)'
                    }
                }
            }
        }
    });
}

/**
 * Create Difficulty By Subject Chart
 *
 * @param {Object} data - Chart data
 */
function createDifficultyBySubjectChart(data) {
    const ctx = document.getElementById('difficultyBySubjectChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Difficulty Level',
                    data: data.difficulty,
                    backgroundColor: data.difficulty.map((value) => {
                        if (value < 40) return 'rgba(40, 167, 69, 0.6)'; // Easy
                        if (value < 60) return 'rgba(23, 162, 184, 0.6)'; // Medium
                        if (value < 80) return 'rgba(255, 193, 7, 0.6)'; // Hard
                        return 'rgba(220, 53, 69, 0.6)'; // Very Hard
                    }),
                    borderColor: data.difficulty.map((value) => {
                        if (value < 40) return 'rgba(40, 167, 69, 1)';
                        if (value < 60) return 'rgba(23, 162, 184, 1)';
                        if (value < 80) return 'rgba(255, 193, 7, 1)';
                        return 'rgba(220, 53, 69, 1)';
                    }),
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Difficulty Level (0-100)'
                    }
                }
            }
        }
    });
}

/**
 * Create Subject Overview Chart
 *
 * @param {Object} data - Chart data
 */
function createSubjectOverviewChart(data) {
    const ctx = document.getElementById('subjectOverviewChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Number of Exams',
                    data: data.exams,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Number of Students',
                    data: data.students,
                    backgroundColor: 'rgba(0, 0, 0, 0)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 2,
                    type: 'line',
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Exams'
                    },
                    position: 'left'
                },
                y1: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Students'
                    },
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
}
