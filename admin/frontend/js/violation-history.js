/**
 * Violation History Dashboard Management
 * This file handles tab switching and dashboard loading for the violation history interface
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize tab functionality
    initTabs();

    // Load the initial tab content
    loadTabContent('all');

    // Initialize filters and date pickers
    initFilters();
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
 * Initialize filters and date pickers
 */
function initFilters() {
    // Initialize date range picker if flatpickr is available
    if (typeof flatpickr !== 'undefined') {
        flatpickr('#dateRangeFilter', {
            mode: 'range',
            dateFormat: 'Y-m-d',
            defaultDate: [new Date().setDate(new Date().getDate() - 30), new Date()],
            maxDate: 'today'
        });
    }

    // Apply filters button
    const applyFiltersBtn = document.getElementById('applyFilters');
    if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', function () {
            const activeTab = document.querySelector('.tab.active').getAttribute('data-tab');
            loadTabContent(activeTab, true); // Load with filters applied
        });
    }
}

/**
 * Load content for the specified tab
 *
 * @param {string} tabId - ID of the tab to load
 * @param {boolean} withFilters - Whether to apply filters
 */
function loadTabContent(tabId, withFilters = false) {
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

    // Get filter values if needed
    let filters = {};
    if (withFilters) {
        const dateRange = document.getElementById('dateRangeFilter')?.value;
        const type = document.getElementById('violationTypeFilter')?.value;
        const severity = document.getElementById('severityFilter')?.value;
        const status = document.getElementById('statusFilter')?.value;

        filters = {
            dateRange,
            type,
            severity,
            status
        };
    }

    // Prepare request URL and data
    let url = `/NewFolder/admin/backend/api/violation_history.php?tab=${tabId}`;
    let options = {
        method: withFilters ? 'POST' : 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    };

    if (withFilters) {
        options.body = JSON.stringify(filters);
    }

    // Fetch the content from the API
    fetch(url, options)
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
        case 'all':
            renderAllViolationsTab(data);
            break;
        case 'pending':
            renderPendingViolationsTab(data);
            break;
        case 'resolved':
            renderResolvedViolationsTab(data);
            break;
        case 'reports':
            renderReportsTab(data);
            break;
        default:
            showError('Unknown tab ID');
    }
}

/**
 * Render the All Violations tab content
 *
 * @param {Object} data - Data for the all violations tab
 */
function renderAllViolationsTab(data) {
    // We'll implement the detailed rendering for each tab later
    renderViolationsTable(data.violations, data.totalViolations);
}

/**
 * Render the Pending Violations tab content
 *
 * @param {Object} data - Data for the pending violations tab
 */
function renderPendingViolationsTab(data) {
    renderViolationsTable(data.violations, data.totalViolations);
}

/**
 * Render the Resolved Violations tab content
 *
 * @param {Object} data - Data for the resolved violations tab
 */
function renderResolvedViolationsTab(data) {
    renderViolationsTable(data.violations, data.totalViolations);
}

/**
 * Render the Reports tab content
 *
 * @param {Object} data - Data for the reports tab
 */
function renderReportsTab(data) {
    const contentBody = document.querySelector('.content-body');

    let html = `
        <!-- Charts Row 1 -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Violations by Type</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="violationsByTypeChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Violations by Exam</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="violationsByExamChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row 2 -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Violation Trends (2023)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="violationTrendChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Severity Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="severityDistributionChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row 3 -->
        <div class="row mb-4">
            <div class="col-md-5">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Resolution Rate</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="resolutionRateChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Top Departments by Violations</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Violations</th>
                                        <th>Rate</th>
                                        <th>Trend</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.topDepartments
                                        .map(
                                            (dept) => `
                                        <tr>
                                            <td>${dept.name}</td>
                                            <td>${dept.count}</td>
                                            <td>${dept.rate}</td>
                                            <td>
                                                <div class="progress progress-slim" style="width: 100px">
                                                    <div class="progress-bar bg-danger" style="width: ${parseFloat(dept.rate) * 20}%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    `
                                        )
                                        .join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML
    contentBody.innerHTML = html;

    // Initialize charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        // Violations by Type Chart
        new Chart(document.getElementById('violationsByTypeChart').getContext('2d'), {
            type: 'pie',
            data: {
                labels: data.violationsByType.labels,
                datasets: [
                    {
                        data: data.violationsByType.data,
                        backgroundColor: [
                            'rgba(220, 53, 69, 0.7)',
                            'rgba(255, 193, 7, 0.7)',
                            'rgba(23, 162, 184, 0.7)',
                            'rgba(40, 167, 69, 0.7)',
                            'rgba(0, 123, 255, 0.7)',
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
        new Chart(document.getElementById('violationsByExamChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.violationsByExam.labels,
                datasets: [
                    {
                        label: 'Number of Violations',
                        data: data.violationsByExam.data,
                        backgroundColor: 'rgba(0, 123, 255, 0.5)',
                        borderColor: 'rgba(0, 123, 255, 1)',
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

        // Violation Trend Chart
        new Chart(document.getElementById('violationTrendChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: data.violationTrend.labels,
                datasets: [
                    {
                        label: 'Violations',
                        data: data.violationTrend.data,
                        fill: true,
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        tension: 0.4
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

        // Severity Distribution Chart
        new Chart(document.getElementById('severityDistributionChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: data.severityDistribution.labels,
                datasets: [
                    {
                        data: data.severityDistribution.data,
                        backgroundColor: [
                            'rgba(40, 167, 69, 0.7)',
                            'rgba(255, 193, 7, 0.7)',
                            'rgba(220, 53, 69, 0.7)',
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

        // Resolution Rate Chart
        new Chart(document.getElementById('resolutionRateChart').getContext('2d'), {
            type: 'pie',
            data: {
                labels: data.resolutionRate.labels,
                datasets: [
                    {
                        data: data.resolutionRate.data,
                        backgroundColor: [
                            'rgba(220, 53, 69, 0.7)',
                            'rgba(40, 167, 69, 0.7)',
                            'rgba(255, 193, 7, 0.7)'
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
    }
}

/**
 * Render a table of violations
 *
 * @param {Array} violations - Array of violation objects
 * @param {number} totalCount - Total count of violations
 */
function renderViolationsTable(violations, totalCount) {
    const contentBody = document.querySelector('.content-body');

    // Ensure violations is an array
    if (!Array.isArray(violations)) {
        violations = violations ? Object.values(violations) : [];
    }

    // Build the table HTML
    let html = `
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Violation Records</h5>
                <div>
                    <button class="btn btn-sm btn-outline-primary me-2">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                    <button class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-print me-1"></i> Print
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover violation-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Exam</th>
                                <th>Violation Type</th>
                                <th>Severity</th>
                                <th>Date</th>
                                <th>Evidence</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add each violation as a row
    violations.forEach((violation) => {
        let severityClass = 'low';
        if (violation.severity === 'Medium') severityClass = 'medium';
        if (violation.severity === 'High') severityClass = 'high';
        if (violation.severity === 'Critical') severityClass = 'critical';

        let statusClass = 'bg-warning';
        if (violation.status === 'Confirmed') statusClass = 'bg-danger';
        if (violation.status === 'Dismissed') statusClass = 'bg-success';
        if (violation.status === 'Under Review') statusClass = 'bg-info';

        let actionButtons = '';
        if (violation.status === 'Pending' || violation.status === 'Under Review') {
            actionButtons = `
                <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                <button class="btn btn-sm btn-outline-success"><i class="fas fa-check"></i></button>
                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></button>
            `;
        } else {
            actionButtons = `
                <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-history"></i></button>
            `;
        }

        html += `
            <tr>
                <td>#${violation.id}</td>
                <td>${violation.student}</td>
                <td>${violation.exam}</td>
                <td>${violation.type}</td>
                <td><span class="violation-badge ${severityClass}">${violation.severity}</span></td>
                <td>${violation.date}</td>
                <td>
                    <img src="${violation.evidence}" class="evidence-thumbnail" data-evidence="${violation.id}">
                </td>
                <td><span class="badge ${statusClass}">${violation.status}</span></td>
                <td>
                    ${actionButtons}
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
                <div class="text-muted">Showing ${violations.length} of ${totalCount} violations</div>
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

        <!-- Recent Activity Timeline -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Recent Violation Activity</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-date">Today, 10:45 AM</div>
                        <div class="timeline-title">New violation reported</div>
                        <div class="timeline-description">A new violation has been flagged for student Emily Johnson during Pharmacology Final</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">Today, 9:12 AM</div>
                        <div class="timeline-title">Violation #VIO-2304 confirmed</div>
                        <div class="timeline-description">Admin user Mark Thompson has confirmed violation for Sarah Johnson</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">Yesterday, 3:45 PM</div>
                        <div class="timeline-title">Violation #VIO-2303 dismissed</div>
                        <div class="timeline-description">Technical error determined to be the cause, not student misconduct</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">Yesterday, 11:30 AM</div>
                        <div class="timeline-title">New evidence added</div>
                        <div class="timeline-description">Additional screenshot evidence added to violation #VIO-2302</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">Oct 10, 2023, 2:15 PM</div>
                        <div class="timeline-title">Violation appeal received</div>
                        <div class="timeline-description">Student Michael Brown has submitted an appeal for violation #VIO-2303</div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Set the content HTML
    contentBody.innerHTML = html;

    // Initialize event handlers for the table
    initViolationTableHandlers();
}

/**
 * Initialize event handlers for violation table elements
 */
function initViolationTableHandlers() {
    // View evidence thumbnails
    document.querySelectorAll('.evidence-thumbnail').forEach((img) => {
        img.addEventListener('click', function () {
            const evidenceId = this.getAttribute('data-evidence');
            Swal.fire({
                title: 'Violation Evidence',
                text: 'Evidence for violation #' + evidenceId,
                imageUrl: this.src,
                imageWidth: 600,
                imageHeight: 400,
                imageAlt: 'Violation Evidence',
                confirmButtonText: 'Close'
            });
        });
    });

    // View details button
    document.querySelectorAll('.btn-outline-primary').forEach((btn) => {
        btn.addEventListener('click', function () {
            const violationId = this.closest('tr').querySelector('td:first-child').textContent;
            const student = this.closest('tr').querySelector('td:nth-child(2)').textContent;
            const exam = this.closest('tr').querySelector('td:nth-child(3)').textContent;
            const violation = this.closest('tr').querySelector('td:nth-child(4)').textContent;

            Swal.fire({
                title: violationId + ' - Violation Details',
                html: `
                    <div class="text-start">
                        <p><strong>Student:</strong> ${student}</p>
                        <p><strong>Exam:</strong> ${exam}</p>
                        <p><strong>Violation Type:</strong> ${violation}</p>
                        <p><strong>Detection Time:</strong> 10:45 AM</p>
                        <p><strong>Description:</strong> Student was detected accessing multiple browser tabs during the exam session. System logs show 5 tab switches within a 3-minute period.</p>
                        <p><strong>System Notes:</strong> Browser focus lost at 10:42:15, 10:42:47, 10:43:12, 10:44:05, and 10:44:58.</p>
                    </div>
                `,
                width: 600,
                confirmButtonText: 'Close'
            });
        });
    });

    // Approve/confirm violation button
    document.querySelectorAll('.btn-outline-success').forEach((btn) => {
        btn.addEventListener('click', function () {
            const violationId = this.closest('tr').querySelector('td:first-child').textContent;

            Swal.fire({
                title: 'Confirm Violation',
                text: `Are you sure you want to confirm ${violationId} as a valid violation?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, confirm it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire(
                        'Confirmed!',
                        `${violationId} has been marked as confirmed.`,
                        'success'
                    );

                    // Update status badge
                    this.closest('tr').querySelector('.badge').className = 'badge bg-danger';
                    this.closest('tr').querySelector('.badge').textContent = 'Confirmed';

                    // Remove approve/reject buttons, add history button
                    const actionsTd = this.closest('td');
                    actionsTd.innerHTML = `
                        <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                        <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-history"></i></button>
                    `;
                }
            });
        });
    });

    // Dismiss/reject violation button
    document.querySelectorAll('.btn-outline-danger').forEach((btn) => {
        btn.addEventListener('click', function () {
            const violationId = this.closest('tr').querySelector('td:first-child').textContent;

            Swal.fire({
                title: 'Dismiss Violation',
                text: `Are you sure you want to dismiss ${violationId}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, dismiss it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire(
                        'Dismissed!',
                        `${violationId} has been marked as dismissed.`,
                        'success'
                    );

                    // Update status badge
                    this.closest('tr').querySelector('.badge').className = 'badge bg-success';
                    this.closest('tr').querySelector('.badge').textContent = 'Dismissed';

                    // Remove approve/reject buttons, add history button
                    const actionsTd = this.closest('td');
                    actionsTd.innerHTML = `
                        <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                        <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-history"></i></button>
                    `;
                }
            });
        });
    });

    // History button
    document.querySelectorAll('.btn-outline-secondary').forEach((btn) => {
        btn.addEventListener('click', function () {
            const violationId = this.closest('tr').querySelector('td:first-child').textContent;

            Swal.fire({
                title: violationId + ' - Action History',
                html: `
                    <div class="text-start">
                        <div class="mb-3 pb-2 border-bottom">
                            <small class="text-muted">Oct 15, 2023 - 10:45 AM</small>
                            <p class="mb-0"><strong>System</strong>: Violation automatically detected and logged</p>
                        </div>
                        <div class="mb-3 pb-2 border-bottom">
                            <small class="text-muted">Oct 15, 2023 - 11:30 AM</small>
                            <p class="mb-0"><strong>John Admin</strong>: Added additional system logs as evidence</p>
                        </div>
                        <div class="mb-3 pb-2 border-bottom">
                            <small class="text-muted">Oct 15, 2023 - 2:15 PM</small>
                            <p class="mb-0"><strong>Mark Thompson</strong>: Reviewed evidence and confirmed violation</p>
                        </div>
                        <div>
                            <small class="text-muted">Oct 16, 2023 - 9:30 AM</small>
                            <p class="mb-0"><strong>System</strong>: Notification sent to student</p>
                        </div>
                    </div>
                `,
                width: 600,
                confirmButtonText: 'Close'
            });
        });
    });
}
