/**
 * Live Exams Dashboard Management
 * This file handles tab switching and dashboard loading for the live exams interface
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize tab functionality
    initTabs();

    // Initialize various interactive elements
    initButtons();

    // Load the initial tab content
    loadTabContent('overview');

    // Set up refresh timer for live data
    setUpRefreshTimer();
});

/**
 * Initialize tab switching functionality
 */
function initTabs() {
    const tabs = document.querySelectorAll('.tab-container .tab');

    tabs.forEach((tab) => {
        tab.addEventListener('click', function () {
            const tabId = this.getAttribute('data-tab');

            // Update active tab styling
            document.querySelectorAll('.tab').forEach((t) => {
                t.classList.toggle('active', t === this);
            });

            // Load the corresponding tab content
            loadTabContent(tabId);
        });
    });
}

/**
 * Initialize button click handlers
 */
function initButtons() {
    // View details buttons
    document.querySelectorAll('.btn-outline-primary').forEach((btn) => {
        btn.addEventListener('click', function () {
            const examName =
                this.closest('.card').querySelector('.card-title')?.textContent ||
                this.closest('tr')?.querySelectorAll('td')[1]?.textContent ||
                'Exam';

            viewExamDetails(examName);
        });
    });

    // Send message buttons
    document.querySelectorAll('.btn-warning').forEach((btn) => {
        btn.addEventListener('click', function () {
            const recipient =
                this.closest('.card')?.querySelector('.card-title')?.textContent || 'all students';

            openSendMessageDialog(recipient);
        });
    });

    // Flag issue buttons
    document.querySelectorAll('.btn-outline-danger').forEach((btn) => {
        btn.addEventListener('click', function () {
            const student = this.closest('tr')?.querySelector('td')?.textContent || 'Student';
            const exam = this.closest('tr')?.querySelectorAll('td')[1]?.textContent || 'Exam';

            openFlagIssueDialog(student, exam);
        });
    });
}

/**
 * Set up automatic refresh timer for live data
 */
function setUpRefreshTimer() {
    // Set up a timer to refresh the data every 30 seconds
    setInterval(() => {
        const activeTab = document.querySelector('.tab.active').getAttribute('data-tab');
        refreshTabData(activeTab);
    }, 30000);

    // Add refresh button functionality
    const refreshBtn = document.getElementById('refreshData');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            const activeTab = document.querySelector('.tab.active').getAttribute('data-tab');
            refreshTabData(activeTab);
        });
    }
}

/**
 * Load content for the specified tab
 *
 * @param {string} tabId - ID of the tab to load
 */
function loadTabContent(tabId) {
    // Get the content area
    const contentBody = document.querySelector('.content-body');

    // Show loading indicator
    contentBody.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3">Loading ${tabId} data...</p>
        </div>
    `;

    // Fetch the content from the API
    fetch(`/NewFolder/admin/backend/api/live_exams.php?tab=${tabId}`, {
        headers: {
            'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
        }
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then((data) => {
            if (data.success) {
                renderTabContent(tabId, data.data);
            } else {
                showError(data.message || 'Unknown error occurred');
            }
        })
        .catch((error) => {
            showError(error.message);
        });
}

/**
 * Refresh data for the current tab
 *
 * @param {string} tabId - ID of the tab to refresh
 */
function refreshTabData(tabId) {
    // Add a small indicator that we're refreshing data
    const refreshIndicator = document.createElement('div');
    refreshIndicator.className = 'refresh-indicator';
    refreshIndicator.innerHTML = `
        <div class="d-flex align-items-center p-2 bg-primary text-white position-fixed top-0 end-0 m-3 rounded" style="z-index: 1050;">
            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
            <small>Refreshing...</small>
        </div>
    `;
    document.body.appendChild(refreshIndicator);

    // Fetch the content from the API
    fetch(`/NewFolder/admin/backend/api/live_exams.php?tab=${tabId}`, {
        headers: {
            'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
        }
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then((data) => {
            // Remove the refresh indicator
            document.body.removeChild(refreshIndicator);

            if (data.success) {
                renderTabContent(tabId, data.data);
            } else {
                showError(data.message || 'Unknown error occurred');
            }
        })
        .catch((error) => {
            // Remove the refresh indicator
            document.body.removeChild(refreshIndicator);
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
 * Render content for the specified tab
 *
 * @param {string} tabId - ID of the tab to render
 * @param {Object} data - Data for the tab content
 */
function renderTabContent(tabId, data) {
    switch (tabId) {
        case 'overview':
            renderOverviewTab(data);
            break;
        case 'student-activity':
            renderStudentActivityTab(data);
            break;
        case 'violations':
            renderViolationsTab(data);
            break;
        case 'history':
            renderHistoryTab(data);
            break;
        default:
            showError('Unknown tab ID');
    }
}

/**
 * Open exam details dialog
 *
 * @param {string} examName - Name of the exam
 */
function viewExamDetails(examName) {
    Swal.fire({
        title: `${examName} Details`,
        html: '<div class="text-center"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Loading exam details...</p></div>',
        showConfirmButton: false,
        allowOutsideClick: false
    });

    // Simulate fetching exam details
    setTimeout(() => {
        Swal.update({
            title: `${examName} Details`,
            html: `
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tbody>
                            <tr>
                                <th>Department</th>
                                <td>Nursing</td>
                            </tr>
                            <tr>
                                <th>Start Time</th>
                                <td>09:30 AM</td>
                            </tr>
                            <tr>
                                <th>End Time</th>
                                <td>11:30 AM</td>
                            </tr>
                            <tr>
                                <th>Duration</th>
                                <td>2 hours</td>
                            </tr>
                            <tr>
                                <th>Questions</th>
                                <td>75</td>
                            </tr>
                            <tr>
                                <th>Students</th>
                                <td>48 / 50 registered</td>
                            </tr>
                            <tr>
                                <th>Completion</th>
                                <td>14 / 48 (29%)</td>
                            </tr>
                            <tr>
                                <th>Avg. Score</th>
                                <td>76.5% (preliminary)</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><span class="badge bg-success">In Progress</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between mt-3">
                    <button id="examReport" class="btn btn-sm btn-outline-primary">View Full Report</button>
                    <button id="sendAnnouncement" class="btn btn-sm btn-warning">Send Announcement</button>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'Close'
        });

        // Add event listeners to buttons in the modal
        document.getElementById('examReport').addEventListener('click', () => {
            Swal.close();
            // Simulate loading a full report
            Swal.fire({
                title: 'Generating Report',
                text: 'Please wait while we generate the full exam report...',
                icon: 'info',
                timer: 2000,
                showConfirmButton: false
            });
        });

        document.getElementById('sendAnnouncement').addEventListener('click', () => {
            Swal.close();
            openSendMessageDialog(examName);
        });
    }, 1500);
}

/**
 * Open send message dialog
 *
 * @param {string} recipient - Name of the recipient(s)
 */
function openSendMessageDialog(recipient) {
    Swal.fire({
        title: `Send Message to ${recipient}`,
        html: `
            <div class="form-group">
                <label for="messageTitle" class="form-label">Message Title</label>
                <input id="messageTitle" class="form-control mb-3" placeholder="Enter message title">
                <label for="messageBody" class="form-label">Message Content</label>
                <textarea id="messageBody" class="form-control" rows="3" placeholder="Enter message content"></textarea>
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" value="" id="urgentMessage">
                    <label class="form-check-label" for="urgentMessage">
                        Mark as urgent
                    </label>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Send',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            // Validate fields
            const title = document.getElementById('messageTitle').value;
            const body = document.getElementById('messageBody').value;

            if (!title.trim() || !body.trim()) {
                Swal.showValidationMessage('Please enter both title and content');
                return false;
            }

            // Simulate sending message
            return new Promise((resolve) => {
                setTimeout(() => {
                    resolve({
                        title,
                        body,
                        urgent: document.getElementById('urgentMessage').checked
                    });
                }, 800);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Message Sent!',
                text: `Your message has been sent to ${recipient}.`,
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            });
        }
    });
}

/**
 * Open flag issue dialog
 *
 * @param {string} student - Name of the student
 * @param {string} exam - Name of the exam
 */
function openFlagIssueDialog(student, exam) {
    Swal.fire({
        title: `Flag Issue: ${student}`,
        html: `
            <div class="form-group">
                <label for="issueType" class="form-label">Issue Type</label>
                <select id="issueType" class="form-select mb-3">
                    <option value="suspicious">Suspicious Activity</option>
                    <option value="cheating">Potential Cheating</option>
                    <option value="technical">Technical Problem</option>
                </select>
                <div class="small text-muted mb-3">
                    This student is currently taking <strong>${exam}</strong>
                </div>
                <label for="issueDetails" class="form-label">Additional Details</label>
                <textarea id="issueDetails" class="form-control" rows="3"></textarea>
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" value="" id="contactProctor">
                    <label class="form-check-label" for="contactProctor">
                        Notify exam proctor immediately
                    </label>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Submit',
        confirmButtonColor: '#dc3545',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            // Validate fields
            const details = document.getElementById('issueDetails').value;
            if (!details.trim()) {
                Swal.showValidationMessage('Please provide details about the issue');
                return false;
            }

            // Simulate flagging issue
            return new Promise((resolve) => {
                setTimeout(() => {
                    resolve({
                        type: document.getElementById('issueType').value,
                        details,
                        notifyProctor: document.getElementById('contactProctor').checked
                    });
                }, 800);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Issue Flagged',
                text: `The issue with ${student} has been flagged for review.`,
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            });
        }
    });
}

/**
 * Render the Overview Tab content
 *
 * @param {Object} data - Data for the overview tab
 */
function renderOverviewTab(data) {
    const contentBody = document.querySelector('.content-body');

    // Create HTML for the dashboard
    let html = `
        <!-- Status Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card live-exam-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Active Exams</h6>
                                <h3 class="mb-0">${data.summary.activeExams}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-clipboard-list text-primary"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="status-indicator status-live"></span> All systems operational
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card live-exam-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Students Taking Exams</h6>
                                <h3 class="mb-0">${data.summary.activeStudents}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-users text-success"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <i class="fas fa-arrow-up text-success me-1"></i> ${data.summary.recentJoins} joined in last hour
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card live-exam-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Potential Issues</h6>
                                <h3 class="mb-0">${data.summary.potentialIssues}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="status-indicator status-ending"></span> Requiring attention
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card live-exam-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Flagged Activities</h6>
                                <h3 class="mb-0">${data.summary.flaggedActivities}</h3>
                            </div>
                            <div class="rounded bg-danger bg-opacity-10 p-3">
                                <i class="fas fa-flag text-danger"></i>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            <span class="status-indicator status-problem"></span> Immediate review needed
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Exams Cards -->
        <div class="row mb-4">
    `;

    // Add active exam cards
    data.activeExams.forEach((exam, index) => {
        if (index % 2 === 0 && index > 0) {
            html += `</div><div class="row mb-4">`;
        }

        html += `
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">${exam.name}</h5>
                        <span class="badge ${exam.status === 'Live' ? 'bg-success' : 'bg-warning'}">${exam.status}</span>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <div>Department: <strong>${exam.department}</strong></div>
                            <div>Students: <strong>${exam.studentsActive}/${exam.studentsTotal}</strong></div>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <div>Start Time: <strong>${exam.startTime}</strong></div>
                            <div>Time Remaining: <strong>${exam.timeRemaining}</strong></div>
                        </div>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Progress</small>
                                <small>${exam.progress}%</small>
                            </div>
                            <div class="progress progress-slim">
                                <div class="progress-bar bg-success" style="width: ${exam.progress}%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Completion Rate</small>
                                <small>${exam.completedCount}/${exam.studentsActive}</small>
                            </div>
                            <div class="progress progress-slim">
                                <div class="progress-bar bg-primary" style="width: ${exam.completionRate}%"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button class="btn btn-sm btn-outline-primary">View Details</button>
                            <button class="btn btn-sm btn-warning">Send Message</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    html += `</div>`;

    // Add Student Monitor Table
    html += `
        <!-- Student Activity Monitor -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Live Student Monitor</h5>
                <div>
                    <button id="refreshData" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                    <button class="btn btn-sm btn-outline-primary me-2">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                    <select class="form-select form-select-sm d-inline-block w-auto">
                        <option>All Exams</option>
                        ${data.activeExams.map((exam) => `<option>${exam.name}</option>`).join('')}
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover student-monitor-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Exam</th>
                                <th>Progress</th>
                                <th>Time Spent</th>
                                <th>Activity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add student activity rows
    data.students.forEach((student) => {
        let activityClass = 'activity-active';
        if (student.activity.includes('Idle')) activityClass = 'activity-idle';
        if (student.activity.includes('Tab') || student.activity.includes('Multiple'))
            activityClass = 'activity-suspicious';

        let statusClass = 'bg-success';
        if (student.status === 'Attention') statusClass = 'bg-warning';
        if (student.status === 'Flagged') statusClass = 'bg-danger';

        html += `
            <tr>
                <td>${student.name}</td>
                <td>${student.exam}</td>
                <td>
                    <div class="progress progress-slim mt-1">
                        <div class="progress-bar bg-success" style="width: ${student.progress}%"></div>
                    </div>
                </td>
                <td>${student.timeSpent}</td>
                <td><span class="student-activity ${activityClass}"></span> ${student.activity}</td>
                <td><span class="badge ${statusClass}">${student.status}</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-warning"><i class="fas fa-comment"></i></button>
                    ${student.status === 'Flagged' ? `<button class="btn btn-sm btn-outline-danger"><i class="fas fa-exclamation-circle"></i></button>` : ''}
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <div class="text-muted">Showing ${data.students.length} of ${data.summary.activeStudents} students</div>
                <nav aria-label="Page navigation">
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
    `;

    // Set the content HTML and initialize interactive elements
    contentBody.innerHTML = html;
    initButtons();
}

/**
 * Render the Student Activity Tab content
 *
 * @param {Object} data - Data for the student activity tab
 */
function renderStudentActivityTab(data) {
    const contentBody = document.querySelector('.content-body');

    let html = `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Student Activity Monitor</h5>
                <div>
                    <button id="refreshData" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-primary active">All</button>
                        <button type="button" class="btn btn-sm btn-outline-success">Active</button>
                        <button type="button" class="btn btn-sm btn-outline-warning">Idle</button>
                        <button type="button" class="btn btn-sm btn-outline-danger">Suspicious</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter controls -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <input type="text" class="form-control" placeholder="Search by student name...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select">
                            <option>All Exams</option>
                            ${data.exams.map((exam) => `<option>${exam}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select">
                            <option>All Departments</option>
                            ${data.departments.map((dept) => `<option>${dept}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>

                <!-- Activity table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Exam</th>
                                <th>Department</th>
                                <th>Current Activity</th>
                                <th>Session Duration</th>
                                <th>Suspicious Events</th>
                                <th>IP Address</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add student activity details
    data.studentActivities.forEach((student) => {
        let activityClass = 'activity-active';
        if (student.currentActivity.includes('Idle')) activityClass = 'activity-idle';
        if (student.suspiciousEvents > 0) activityClass = 'activity-suspicious';

        html += `
            <tr>
                <td>${student.name}</td>
                <td>${student.exam}</td>
                <td>${student.department}</td>
                <td><span class="student-activity ${activityClass}"></span> ${student.currentActivity}</td>
                <td>${student.sessionDuration}</td>
                <td>${student.suspiciousEvents > 0 ? `<span class="text-danger">${student.suspiciousEvents}</span>` : '0'}</td>
                <td>${student.ipAddress}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-history"></i></button>
                    ${student.suspiciousEvents > 0 ? `<button class="btn btn-sm btn-outline-danger"><i class="fas fa-exclamation-circle"></i></button>` : ''}
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <div class="text-muted">Showing ${data.studentActivities.length} of ${data.totalStudents} students</div>
                <nav aria-label="Page navigation">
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

        <!-- Activity Timeline -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Activity Timeline</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    ${data.recentEvents
                        .map(
                            (event) => `
                        <div class="timeline-item">
                            <div class="timeline-item-date">${event.time}</div>
                            <div class="timeline-item-content">
                                <div class="timeline-item-title">${event.type}</div>
                                <div class="timeline-item-text">${event.description}</div>
                                <div class="timeline-item-footer text-muted small">
                                    <span>${event.student}</span> | <span>${event.exam}</span>
                                </div>
                            </div>
                        </div>
                    `
                        )
                        .join('')}
                </div>
            </div>
        </div>
    `;

    // Set the content HTML and initialize interactive elements
    contentBody.innerHTML = html;
    initButtons();

    // Add timeline styles if they don't exist
    if (!document.getElementById('timeline-styles')) {
        const style = document.createElement('style');
        style.id = 'timeline-styles';
        style.textContent = `
            .timeline {
                position: relative;
                padding: 20px 0;
            }
            .timeline:before {
                content: "";
                position: absolute;
                top: 0;
                left: 20px;
                height: 100%;
                width: 2px;
                background: var(--bs-border-color);
            }
            .timeline-item {
                position: relative;
                margin-bottom: 25px;
                padding-left: 50px;
            }
            .timeline-item:before {
                content: "";
                position: absolute;
                left: 16px;
                top: 0;
                width: 10px;
                height: 10px;
                border-radius: 50%;
                background: var(--bs-primary);
            }
            .timeline-item-date {
                font-size: 0.8rem;
                font-weight: 500;
                margin-bottom: 5px;
                color: var(--bs-secondary);
            }
            .timeline-item-title {
                font-weight: 600;
                margin-bottom: 5px;
            }
            .timeline-item-text {
                margin-bottom: 5px;
            }
        `;
        document.head.appendChild(style);
    }
}

/**
 * Render the Violations Tab content
 *
 * @param {Object} data - Data for the violations tab
 */
function renderViolationsTab(data) {
    const contentBody = document.querySelector('.content-body');

    let html = `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Potential Violations</h5>
                <div>
                    <button id="refreshData" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-primary active">All</button>
                        <button type="button" class="btn btn-sm btn-outline-warning">Pending</button>
                        <button type="button" class="btn btn-sm btn-outline-success">Resolved</button>
                        <button type="button" class="btn btn-sm btn-outline-danger">Critical</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Exam</th>
                                <th>Violation Type</th>
                                <th>Time</th>
                                <th>Severity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add violation data
    data.violations.forEach((violation) => {
        let severityClass = 'bg-warning text-dark';
        if (violation.severity === 'High') severityClass = 'bg-danger';
        if (violation.severity === 'Low') severityClass = 'bg-info';

        let statusClass = 'bg-warning';
        if (violation.status === 'Resolved') statusClass = 'bg-success';
        if (violation.status === 'Critical') statusClass = 'bg-danger';

        html += `
            <tr>
                <td>${violation.student}</td>
                <td>${violation.exam}</td>
                <td>${violation.type}</td>
                <td>${violation.time}</td>
                <td><span class="badge ${severityClass}">${violation.severity}</span></td>
                <td><span class="badge ${statusClass}">${violation.status}</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success"><i class="fas fa-check"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></button>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <div class="text-muted">Showing ${data.violations.length} of ${data.totalViolations} violations</div>
                <nav aria-label="Page navigation">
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

        <!-- Violation Statistics -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Violation Types</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="violationTypeChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Violations by Exam</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="violationByExamChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML and initialize interactive elements
    contentBody.innerHTML = html;
    initButtons();

    // Create charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        // Violation Types Chart
        new Chart(document.getElementById('violationTypeChart').getContext('2d'), {
            type: 'pie',
            data: {
                labels: data.violationTypesChart.labels,
                datasets: [
                    {
                        data: data.violationTypesChart.data,
                        backgroundColor: [
                            'rgba(220, 53, 69, 0.7)',
                            'rgba(255, 193, 7, 0.7)',
                            'rgba(23, 162, 184, 0.7)',
                            'rgba(108, 117, 125, 0.7)'
                        ],
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Violations by Exam Chart
        new Chart(document.getElementById('violationByExamChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.violationsByExamChart.labels,
                datasets: [
                    {
                        label: 'Number of Violations',
                        data: data.violationsByExamChart.data,
                        backgroundColor: 'rgba(220, 53, 69, 0.5)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

/**
 * Render the History Tab content
 *
 * @param {Object} data - Data for the history tab
 */
function renderHistoryTab(data) {
    const contentBody = document.querySelector('.content-body');

    let html = `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recently Completed Exams</h5>
                <div>
                    <button class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter controls -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="dateRangeFilter" class="form-label">Date Range</label>
                        <input id="dateRangeFilter" type="text" class="form-control" value="Last 7 days">
                    </div>
                    <div class="col-md-3">
                        <label for="departmentFilter" class="form-label">Department</label>
                        <select id="departmentFilter" class="form-select">
                            <option>All Departments</option>
                            ${data.departments.map((dept) => `<option>${dept}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="statusFilter" class="form-label">Status</label>
                        <select id="statusFilter" class="form-select">
                            <option>All Statuses</option>
                            <option>Completed</option>
                            <option>Incomplete</option>
                            <option>With Issues</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100">Apply</button>
                    </div>
                </div>

                <!-- Completed exams table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Exam Name</th>
                                <th>Department</th>
                                <th>Date</th>
                                <th>Duration</th>
                                <th>Students</th>
                                <th>Avg. Score</th>
                                <th>Pass Rate</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add completed exams data
    data.completedExams.forEach((exam) => {
        let statusClass = 'bg-success';
        if (exam.status === 'With Issues') statusClass = 'bg-warning';
        if (exam.status === 'Incomplete') statusClass = 'bg-danger';

        html += `
            <tr>
                <td>${exam.name}</td>
                <td>${exam.department}</td>
                <td>${exam.date}</td>
                <td>${exam.duration}</td>
                <td>${exam.students}</td>
                <td>${exam.avgScore}</td>
                <td>${exam.passRate}</td>
                <td><span class="badge ${statusClass}">${exam.status}</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-alt"></i></button>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <div class="text-muted">Showing ${data.completedExams.length} of ${data.totalCompleted} exams</div>
                <nav aria-label="Page navigation">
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

        <!-- History Statistics -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Completion Trend</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="completionTrendChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Performance Comparison</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="performanceComparisonChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML and initialize interactive elements
    contentBody.innerHTML = html;
    initButtons();

    // Create charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        // Completion Trend Chart
        new Chart(document.getElementById('completionTrendChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: data.completionTrendChart.labels,
                datasets: [
                    {
                        label: 'Exams Completed',
                        data: data.completionTrendChart.data,
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        borderColor: 'rgba(0, 123, 255, 1)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Performance Comparison Chart
        new Chart(document.getElementById('performanceComparisonChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.performanceComparisonChart.labels,
                datasets: [
                    {
                        label: 'Average Score',
                        data: data.performanceComparisonChart.data,
                        backgroundColor: 'rgba(40, 167, 69, 0.5)',
                        borderColor: 'rgba(40, 167, 69, 1)',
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
                        max: 100
                    }
                }
            }
        });
    }
}
