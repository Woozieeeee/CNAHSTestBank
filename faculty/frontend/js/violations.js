$(document).ready(function () {
    // Initialize the page
    loadViolationsStatistics();
    loadViolationsList();
    loadFacultyCourses();
    loadEnrolledStudentsCount();
    // Removed: loadRecentActivity();
    // Removed: initViolationTypesChart();

    // Setup search functionality with debounce
    let searchTimeout;
    $('input[name="table_search"]').on('keyup', function () {
        const searchTerm = $(this).val().trim();
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            loadViolationsList(1, searchTerm);
        }, 300);
    });

    // Setup semester dropdown
    $('#timeRangeDropdown')
        .next('.dropdown-menu')
        .on('click', 'a', function (e) {
            e.preventDefault();
            const selectedText = $(this).text();
            $('#timeRangeDropdown').html(
                `<i class="fas fa-calendar-alt me-1"></i> ${selectedText}`
            );

            // Reload all data with new semester
            loadViolationsStatistics();
            loadViolationsList();
            loadEnrolledStudentsCount();
            // Removed: loadRecentActivity();

            // Removed: Reload chart data
        });

    // Auto-refresh every 30 seconds
    setInterval(() => {
        loadViolationsStatistics();
        loadEnrolledStudentsCount();
    }, 30000);

    // Setup responsive table
    $(window).on('resize', function () {
        adjustTableResponsiveness();
    });
    adjustTableResponsiveness();
});

// Adjust table responsiveness
function adjustTableResponsiveness() {
    const table = $('.table-responsive');
    if ($(window).width() < 768) {
        table.addClass('table-sm');
    } else {
        table.removeClass('table-sm');
    }
}

// Load violation statistics
function loadViolationsStatistics() {
    const semester = $('#timeRangeDropdown').val() || 'current';
    const url = `/NewFolder/faculty/backend/api/violations_statistics.php?semester=${semester}`;

    console.log('[VIOLATIONS] Loading statistics...', {
        semester: semester,
        url: url,
        timestamp: new Date().toISOString()
    });

    $.ajax({
        url: url,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            console.log('[VIOLATIONS] Statistics response received:', response);

            if (response.success) {
                console.log('[VIOLATIONS] Statistics data:', response.data);
                updateStatisticsCards(response.data);
            } else {
                console.error('[VIOLATIONS] Statistics error:', response.message, response);
                showFallbackStatistics();
            }
        },
        error: function (xhr, status, error) {
            console.error('[VIOLATIONS] AJAX Error:', {
                status: status,
                error: error,
                statusCode: xhr.status,
                statusText: xhr.statusText,
                responseText: xhr.responseText,
                url: url
            });

            try {
                const errorResponse = JSON.parse(xhr.responseText);
                console.error('[VIOLATIONS] Server error details:', errorResponse);
            } catch (e) {
                console.error('[VIOLATIONS] Could not parse error response');
            }

            showFallbackStatistics();
        }
    });
}

// Update statistics cards with real data
function updateStatisticsCards(data) {
    // Update total violations
    const totalCount = data.total?.count ?? 0;
    $('#total-violations').html(totalCount);
    $('#total-violations-subtitle').html(`From your courses`);

    // Update pending violations
    const pendingCount = data.pending?.count ?? 0;
    $('#pending-review').html(pendingCount);
    $('#pending-review-subtitle').html(`Awaiting action`);

    // Update resolved violations (verified + dismissed)
    const verifiedCount = data.verified?.count ?? 0;
    const dismissedCount = data.dismissed?.count ?? 0;
    const resolved = verifiedCount + dismissedCount;
    $('#verified-violations').html(resolved);
    $('#resolved-violations-subtitle').html(`Completed cases`);
}

// Calculate academic standing based on violations
function calculateAcademicStanding(total, verified) {
    if (verified === 0) {
        return {
            label: 'Good',
            icon: 'check-circle',
            color: 'success',
            description: 'No verified violations'
        };
    } else if (verified <= 2) {
        return {
            label: 'Warning',
            icon: 'exclamation-triangle',
            color: 'warning',
            description: 'Minor violations detected'
        };
    } else if (verified <= 5) {
        return {
            label: 'Probation',
            icon: 'times-circle',
            color: 'danger',
            description: 'Multiple violations'
        };
    } else {
        return {
            label: 'Critical',
            icon: 'ban',
            color: 'danger',
            description: 'Serious academic integrity issues'
        };
    }
}

// Update trend indicators
function updateTrendIndicator(selector, change, trend) {
    const card = $(selector).closest('.card-body');
    const trendElement = card.find('.small');
    const icon = trend === 'up' ? 'arrow-up' : 'arrow-down';
    const color = trend === 'up' ? 'danger' : 'success';
    const text =
        Math.abs(change) + '% ' + (trend === 'up' ? 'higher' : 'lower') + ' than last semester';

    trendElement.html(`<i class="fas fa-${icon} text-${color} me-1"></i> ${text}`);
}

// Show fallback statistics if API fails
function showFallbackStatistics() {
    $('#total-violations').html('0');
    $('#pending-review').html('0');
    $('#verified-violations').html('0');
    $('#enrolled-students').html('0');
}

// Load violations list
function loadViolationsList(page = 1, search = '') {
    // Get search term if not provided
    if (!search) {
        search = $('input[name="table_search"]').val()?.trim() || '';
    }

    const params = new URLSearchParams({
        page: page,
        limit: ITEMS_PER_PAGE,
        search: search,
        semester: getCurrentSemester()
    });

    const url = `/NewFolder/faculty/backend/api/violations_list.php?${params}`;

    console.log('[VIOLATIONS] Loading violations list...', {
        page: page,
        limit: ITEMS_PER_PAGE,
        search: search,
        semester: getCurrentSemester(),
        url: url,
        timestamp: new Date().toISOString()
    });

    $.ajax({
        url: url,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            console.log('[VIOLATIONS] List response received:', response);

            if (response.success) {
                console.log('[VIOLATIONS] Violations data:', response.data);
                renderViolationsList(response.data);
                updatePagination(response.pagination);
            } else {
                console.error('[VIOLATIONS] List error:', response.message, response);
                renderViolationsList([]);
                updatePagination({
                    current_page: 1,
                    total_pages: 1,
                    total: 0
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('[VIOLATIONS] List AJAX Error:', {
                status: status,
                error: error,
                statusCode: xhr.status,
                statusText: xhr.statusText,
                responseText: xhr.responseText,
                url: url
            });

            try {
                const errorResponse = JSON.parse(xhr.responseText);
                console.error('[VIOLATIONS] List server error details:', errorResponse);
            } catch (e) {
                console.error('[VIOLATIONS] Could not parse list error response');
            }

            renderViolationsList([]);
            updatePagination({
                current_page: 1,
                total_pages: 1,
                total: 0
            });
        }
    });
}

// Get current semester setting
function getCurrentSemester() {
    const dropdown = $('#timeRangeDropdown');
    const text = dropdown.text().trim();
    if (text.includes('Current')) return 'current';
    if (text.includes('Last')) return 'last';
    return 'current';
}

// Update pagination controls
function updatePagination(pagination) {
    const { current_page, total_pages, total } = pagination;
    const page = parseInt(current_page) || 1;
    const totalPages = parseInt(total_pages) || 1;
    const totalRecords = parseInt(total) || 0;

    // Update counts
    const start = totalRecords === 0 ? 0 : (page - 1) * ITEMS_PER_PAGE + 1;
    const end = Math.min(page * ITEMS_PER_PAGE, totalRecords);
    
    $('#showing-start').text(start);
    $('#showing-end').text(end);
    $('#total-records').text(totalRecords);

    // Update per-page select
    const perSelect = document.getElementById('items-per-page');
    if (perSelect) {
        perSelect.value = ITEMS_PER_PAGE;
        // Remove old listeners by cloning
        const newPerSelect = perSelect.cloneNode(true);
        perSelect.parentNode.replaceChild(newPerSelect, perSelect);
        
        newPerSelect.addEventListener('change', function(e) {
            ITEMS_PER_PAGE = parseInt(e.target.value);
            loadViolationsList(1);
        });
    }

    // Render page chips
    const paginationContainer = document.getElementById('pagination');
    if (paginationContainer) {
        let html = '';
        
        // Helper to create chip
        const createChip = (pageNum, isActive = false) => `
            <button class="pagination-chip ${isActive ? 'active' : ''}" 
                onclick="loadViolationsList(${pageNum})"
                ${isActive ? 'disabled' : ''}>
                ${pageNum}
            </button>
        `;

        // Logic to show limited pages with ellipsis
        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) {
                html += createChip(i, i === page);
            }
        } else {
            // Always show first page
            html += createChip(1, 1 === page);
            
            if (page > 3) {
                html += `<span class="pagination-ellipsis">...</span>`;
            }
            
            // Show pages around current
            const startPage = Math.max(2, page - 1);
            const endPage = Math.min(totalPages - 1, page + 1);
            
            for (let i = startPage; i <= endPage; i++) {
                html += createChip(i, i === page);
            }
            
            if (page < totalPages - 2) {
                html += `<span class="pagination-ellipsis">...</span>`;
            }
            
            // Always show last page
            html += createChip(totalPages, totalPages === page);
        }
        
        paginationContainer.innerHTML = html;
    }

    // Update Prev/Next buttons
    const prevBtn = document.querySelector('button[data-action="prev"]');
    const nextBtn = document.querySelector('button[data-action="next"]');

    if (prevBtn) {
        prevBtn.disabled = page === 1;
        prevBtn.onclick = () => {
            if (page > 1) loadViolationsList(page - 1);
        };
    }

    if (nextBtn) {
        nextBtn.disabled = page === totalPages;
        nextBtn.onclick = () => {
            if (page < totalPages) loadViolationsList(page + 1);
        };
    }
}

// Render violations list
function renderViolationsList(violations) {
    const tableBody = $('#violations-table-body');
    tableBody.empty();

    if (violations.length === 0) {
        tableBody.html(`
            <tr>
                <td colspan="6">
                    <div class="empty-state">
                        <i class="fas fa-check-circle text-success"></i>
                        <h6>No violations found</h6>
                        <p>Great! There are no violations from your enrolled students</p>
                    </div>
                </td>
            </tr>
        `);
        return;
    }

    violations.forEach((violation) => {
        const statusBadge = getStatusBadge(violation.status);
        const canAllowRetake = violation.is_terminated && violation.exam_session_id;
        const allowRetakeButton = canAllowRetake
            ? `
                        <button type="button" class="btn btn-sm btn-outline-warning btn-sm-action allow-retake" 
                            data-session-id="${violation.exam_session_id}"
                            data-student="${violation.student}"
                            data-exam="${violation.exam}"
                            title="Allow this student to retake the exam">
                            <i class="fas fa-redo"></i>
                        </button>`
            : '';
        const row = `
            <tr>
                <td>${violation.student}</td>
                <td>${violation.exam}</td>
                <td><span class="badge bg-light text-dark">${violation.type}</span></td>
                <td><small class="text-muted">${violation.timestamp}</small></td>
                <td>${statusBadge}</td>
                <td class="text-center">
                    <div class="d-flex gap-1 justify-content-center">
                        <button type="button" class="btn btn-sm btn-action-primary btn-sm-action view-evidence" 
                            data-id="${violation.id}" 
                            data-evidence-url="${violation.evidence_url || ''}"
                            data-evidence-desc="${(violation.evidence_desc || '').replace(/"/g, '&quot;')}"
                            data-student="${violation.student}"
                            data-type="${violation.type}"
                            data-timestamp="${violation.timestamp}"
                            title="View Evidence">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-action-secondary btn-sm-action review-violation" data-id="${violation.id}" title="Review">
                            <i class="fas fa-search"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-action-danger btn-sm-action dismiss-violation" data-id="${violation.id}" title="Dismiss">
                            <i class="fas fa-ban"></i>
                        </button>
                        ${allowRetakeButton}
                    </div>
                </td>
            </tr>
        `;
        tableBody.append(row);
    });

    // Set up event handlers for buttons
    $('.view-evidence').on('click', function () {
        const btn = $(this);
        const data = {
            id: btn.data('id'),
            evidenceUrl: btn.data('evidence-url'),
            evidenceDesc: btn.data('evidence-desc'),
            student: btn.data('student'),
            type: btn.data('type'),
            timestamp: btn.data('timestamp')
        };
        viewViolationEvidence(data);
    });

    $('.review-violation').on('click', function () {
        const violationId = $(this).data('id');
        reviewViolation(violationId);
    });

    $('.allow-retake').on('click', function () {
        const btn = $(this);
        const sessionId = btn.data('session-id');
        const student = btn.data('student');
        const exam = btn.data('exam');
        confirmViolationRetake(sessionId, student, exam);
    });

    $('.dismiss-violation').on('click', function () {
        const violationId = $(this).data('id');
        dismissViolation(violationId);
    });
}

function confirmViolationRetake(sessionId, studentName, examTitle) {
    const title = 'Allow Retake?';
    const text = `This will permanently delete ${studentName ? studentName + "'s " : "the student's "}submission for "${examTitle}". They will be able to start the exam again.`;

    Swal.fire({
        title: title,
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, allow retake',
        cancelButtonText: 'Cancel',
        buttonsStyling: false,
        customClass: {
            confirmButton: 'btn btn-danger ms-2',
            cancelButton: 'btn btn-outline-secondary'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            processViolationRetake(sessionId, studentName, examTitle);
        }
    });
}

function processViolationRetake(sessionId, studentName, examTitle) {
    $.ajax({
        url: '/NewFolder/faculty/backend/api/retake_exam.php',
        method: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        data: JSON.stringify({ submission_id: sessionId }),
        success: function (response) {
            const ok = response && (response.success === true || response.status === 'success');
            if (ok) {
                Swal.fire({
                    icon: 'success',
                    title: 'Retake Allowed',
                    text: `${studentName || 'The student'} can now retake "${examTitle}".`,
                    confirmButtonText: 'OK',
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'btn btn-primary'
                    }
                });
                loadViolationsStatistics();
                loadViolationsList();
                loadEnrolledStudentsCount();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text:
                        response && response.message
                            ? response.message
                            : 'Error allowing retake. Please try again.',
                    confirmButtonText: 'OK',
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'btn btn-primary'
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('[VIOLATIONS] Retake error:', {
                status: status,
                error: error,
                statusCode: xhr.status,
                statusText: xhr.statusText,
                responseText: xhr.responseText
            });
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error allowing retake. Please try again.',
                confirmButtonText: 'OK',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-primary'
                }
            });
        }
    });
}

// Get status badge HTML based on status
function getStatusBadge(status) {
    switch (status.toLowerCase()) {
        case 'pending':
            return '<span class="badge-status badge-pending">Pending</span>';
        case 'verified':
            return '<span class="badge-status badge-verified">Verified</span>';
        case 'dismissed':
            return '<span class="badge-status badge-dismissed">Dismissed</span>';
        default:
            return '<span class="badge-status" style="background-color: #e5e7eb; color: #6b7280;">Unknown</span>';
    }
}

// Initialize violation types chart
function initViolationTypesChart() {
    const canvas = document.getElementById('violationTypesChart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');

    // Load real chart data
    loadChartData(ctx);
}

// Load chart data from API
function loadChartData(ctx) {
    const semester = getCurrentSemester();

    $.ajax({
        url: `/NewFolder/faculty/backend/api/violations_chart_data.php?semester=${semester}`,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                createChart(ctx, response.data);
            } else {
                console.error('Error in chart data response:', response.message);
                createChart(ctx, getFallbackChartData());
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching chart data:', error);
            createChart(ctx, getFallbackChartData());
        }
    });
}

// Create the actual chart
function createChart(ctx, data) {
    // Destroy existing chart if it exists
    if (window.violationChart) {
        window.violationChart.destroy();
    }

    window.violationChart = new Chart(ctx, {
        type: 'doughnut',
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 15,
                        padding: 15,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '60%'
        }
    });
}

// Get fallback chart data
function getFallbackChartData() {
    return {
        labels: [
            'Tab Switching',
            'Copy/Paste',
            'Multiple Persons',
            'Unauthorized Materials',
            'Other'
        ],
        datasets: [
            {
                data: [32, 24, 18, 15, 11],
                backgroundColor: ['#dc3545', '#ffc107', '#28a745', '#17a2b8', '#6c757d'],
                borderWidth: 1,
                borderColor: '#fff'
            }
        ]
    };
}

// Load recent activity
function loadRecentActivity() {
    $.ajax({
        url: '/NewFolder/faculty/backend/api/violations_recent_activity.php?limit=10',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                renderRecentActivity(response.data);
            } else {
                console.error('Error in recent activity response:', response.message);
                renderRecentActivity(getMockActivityData());
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching recent activity:', error);
            renderRecentActivity(getMockActivityData());
        }
    });
}

// Render recent activity list
function renderRecentActivity(activities) {
    const activityList = $('#recent-activity');
    activityList.empty();

    if (activities.length === 0) {
        activityList.append(`
            <li class="list-group-item text-center text-muted py-4">
                <i class="fas fa-history fa-2x mb-2 d-block"></i>
                No recent activity
            </li>
        `);
        return;
    }

    activities.forEach((activity) => {
        const icon = getActivityIcon(activity.type);
        const item = `
            <li class="list-group-item">
                <div class="d-flex">
                    <div class="activity-icon me-3">${icon}</div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between">
                            <strong>${activity.user}</strong>
                            <small class="text-muted">${formatTimeAgo(activity.timestamp)}</small>
                        </div>
                        <div>${activity.action}</div>
                    </div>
                </div>
            </li>
        `;
        activityList.append(item);
    });
}

// Get mock activity data for fallback
function getMockActivityData() {
    return [
        {
            timestamp: new Date(Date.now() - 2 * 60 * 60 * 1000).toISOString(),
            user: 'Dr. Smith',
            action: 'verified violation #1089',
            type: 'verify'
        },
        {
            timestamp: new Date(Date.now() - 3 * 60 * 60 * 1000).toISOString(),
            user: 'Prof. Johnson',
            action: 'dismissed violation #1076',
            type: 'dismiss'
        },
        {
            timestamp: new Date(Date.now() - 5 * 60 * 60 * 1000).toISOString(),
            user: 'System',
            action: 'detected new violation #1092',
            type: 'new'
        }
    ];
}

// Format timestamp to time ago format
function formatTimeAgo(timestamp) {
    const now = new Date();
    const activityDate = new Date(timestamp);
    const diffSeconds = Math.floor((now - activityDate) / 1000);

    if (diffSeconds < 60) {
        return 'Just now';
    } else if (diffSeconds < 3600) {
        const minutes = Math.floor(diffSeconds / 60);
        return `${minutes} min ago`;
    } else if (diffSeconds < 86400) {
        const hours = Math.floor(diffSeconds / 3600);
        return `${hours} hr ago`;
    } else {
        const days = Math.floor(diffSeconds / 86400);
        return `${days} day${days > 1 ? 's' : ''} ago`;
    }
}

// Get appropriate icon for activity type
function getActivityIcon(type) {
    switch (type) {
        case 'verify':
            return '<div class="rounded-circle bg-success-subtle p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px"><i class="fas fa-check-circle text-success"></i></div>';
        case 'dismiss':
            return '<div class="rounded-circle bg-danger-subtle p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px"><i class="fas fa-times-circle text-danger"></i></div>';
        case 'new':
            return '<div class="rounded-circle bg-warning-subtle p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px"><i class="fas fa-exclamation-triangle text-warning"></i></div>';
        case 'review':
            return '<div class="rounded-circle bg-info-subtle p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px"><i class="fas fa-search text-info"></i></div>';
        case 'comment':
            return '<div class="rounded-circle bg-primary-subtle p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px"><i class="fas fa-comment text-primary"></i></div>';
        default:
            return '<div class="rounded-circle bg-secondary-subtle p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px"><i class="fas fa-circle text-secondary"></i></div>';
    }
}

// View evidence for a violation
function viewViolationEvidence(data) {
    // If only ID is passed (legacy call), handle it gracefully
    const id = typeof data === 'object' ? data.id : data;
    const evidenceUrl = data.evidenceUrl && data.evidenceUrl !== 'null' ? data.evidenceUrl : null;
    const evidenceDesc = data.evidenceDesc || 'No additional details recorded.';
    const type = data.type || 'Unknown';
    const timestamp = data.timestamp || 'Unknown';

    let evidenceHtml = '';

    if (evidenceUrl) {
        evidenceHtml = `
            <div>
                <p><strong>Evidence Screenshot:</strong></p>
                <div class="text-center">
                    <img src="${evidenceUrl}" class="img-fluid border mb-2" alt="Evidence Screenshot" style="max-height: 400px;">
                    <br>
                    <a href="${evidenceUrl}" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                        <i class="fas fa-external-link-alt me-1"></i> Open Full Size
                    </a>
                </div>
            </div>
        `;
    } else {
        evidenceHtml = `
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                No screenshot evidence available for this violation.
            </div>
        `;
    }

    Swal.fire({
        title: 'Violation Evidence',
        html: `
            <div class="text-start">
                <p><strong>Violation ID:</strong> ${id}</p>
                <p><strong>Detected:</strong> ${timestamp}</p>
                <p><strong>Type:</strong> ${type}</p>
                
                <div class="card mb-3">
                    <div class="card-body bg-light">
                        <p class="mb-1"><strong>Details:</strong></p>
                        <p class="mb-0 small">${evidenceDesc}</p>
                    </div>
                </div>

                ${evidenceHtml}
            </div>
        `,
        width: '600px',
        confirmButtonText: 'Close',
        showCancelButton: false,
        buttonsStyling: false,
        customClass: {
            confirmButton: 'btn btn-success text-white',
            cancelButton: 'btn btn-outline-secondary'
        }
    });
}

// Review a violation
function reviewViolation(violationId) {
    Swal.fire({
        title: 'Review Violation',
        html: `
            <form id="violation-review-form">
                <div class="mb-3 text-start">
                    <label for="violation-status" class="form-label">Status Determination</label>
                    <select class="form-select" id="violation-status">
                        <option value="verified">Verify as Violation</option>
                        <option value="pending">Keep as Pending</option>
                    </select>
                </div>
                <div class="mb-3 text-start" id="action-container">
                    <label for="violation-action" class="form-label">Action to Take</label>
                    <select class="form-select" id="violation-action">
                        <option value="none">No Action</option>
                        <option value="warning">Issue Warning</option>
                        <option value="penalty">Apply Score Penalty (-10%)</option>
                        <option value="fail">Mark as Failed</option>
                        <option value="report">Report to Academic Committee</option>
                    </select>
                </div>
                <div class="mb-3 text-start">
                    <label for="violation-comments" class="form-label">Comments</label>
                    <textarea class="form-control" id="violation-comments" rows="3" placeholder="Add your review comments here..."></textarea>
                </div>
            </form>
        `,
        width: '600px',
        showCancelButton: true,
        confirmButtonText: 'Submit Review',
        cancelButtonText: 'Cancel',
        buttonsStyling: false,
        customClass: {
            confirmButton: 'btn btn-primary ms-2',
            cancelButton: 'btn btn-outline-secondary'
        },
        didOpen: () => {
            const popup = Swal.getPopup();
            const statusSelect = popup.querySelector('#violation-status');
            const actionContainer = popup.querySelector('#action-container');

            if (statusSelect && actionContainer) {
                const updateActionVisibility = () => {
                    if (statusSelect.value === 'verified') {
                        actionContainer.style.display = 'block';
                    } else {
                        actionContainer.style.display = 'none';
                    }
                };

                statusSelect.addEventListener('change', updateActionVisibility);
                // Initial check
                updateActionVisibility();
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const status = $('#violation-status').val();
            const actionTaken = $('#violation-action').val();
            const comments = $('#violation-comments').val().trim();

            let payload = {
                violation_id: violationId
            };

            if (status === 'verified') {
                payload.action = 'verify';
                payload.action_taken = actionTaken;
                payload.notes = comments;
            } else if (status === 'dismissed') {
                payload.action = 'dismiss';
                payload.notes = comments;
            } else {
                payload.action = 'update_status';
                payload.status = 'pending';
            }

            $.ajax({
                url: '/NewFolder/faculty/backend/api/violation_actions.php',
                method: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                data: JSON.stringify(payload),
                success: function () {
                    Swal.fire({
                        icon: 'success',
                        title: 'Review Submitted',
                        text: `Violation #${violationId} has been updated.`,
                        confirmButtonText: 'OK',
                        buttonsStyling: false,
                        customClass: {
                            confirmButton: 'btn btn-primary'
                        }
                    });

                    loadViolationsStatistics();
                    loadViolationsList();
                    loadEnrolledStudentsCount();
                },
                error: function (xhr, status, error) {
                    console.error('[VIOLATIONS] Review error:', {
                        status: status,
                        error: error,
                        statusCode: xhr.status,
                        statusText: xhr.statusText,
                        responseText: xhr.responseText
                    });

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error submitting review. Please try again.',
                        confirmButtonText: 'OK',
                        buttonsStyling: false,
                        customClass: {
                            confirmButton: 'btn btn-primary'
                        }
                    });
                }
            });
        }
    });
}

// Dismiss a violation
function dismissViolation(violationId) {
    Swal.fire({
        title: 'Dismiss Violation',
        text: `Are you sure you want to dismiss violation #${violationId}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, dismiss it',
        cancelButtonText: 'Cancel',
        buttonsStyling: false,
        customClass: {
            confirmButton: 'btn btn-danger ms-2',
            cancelButton: 'btn btn-outline-secondary'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Make API call to dismiss
            $.ajax({
                url: `../../backend/api/violations/${violationId}/dismiss`,
                method: 'POST',
                success: function () {
                    Swal.fire({
                        icon: 'success',
                        title: 'Violation Dismissed',
                        text: `Violation #${violationId} has been dismissed.`,
                        confirmButtonText: 'OK',
                        buttonsStyling: false,
                        customClass: {
                            confirmButton: 'btn btn-primary'
                        }
                    });

                    // Reload the data
                    loadViolationsStatistics();
                    loadViolationsList();
                    loadEnrolledStudentsCount();
                },
                error: function () {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error dismissing violation. Please try again.',
                        confirmButtonText: 'OK',
                        buttonsStyling: false,
                        customClass: {
                            confirmButton: 'btn btn-primary'
                        }
                    });
                }
            });
        }
    });
}

// Mock data removed - now using real data from faculty's enrolled students only

// Load faculty courses for filter dropdown
function loadFacultyCourses() {
    $.ajax({
        url: '/NewFolder/faculty/backend/api/faculty_courses.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.courses) {
                const courseFilter = $('#courseFilter');
                courseFilter.find('option:not(:first)').remove();

                response.courses.forEach((course) => {
                    courseFilter.append(`
                        <option value="${course.id}">
                            ${course.course_code} - ${course.course_name} (${course.student_count} students)
                        </option>
                    `);
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching faculty courses:', error);
        }
    });
}

// Load enrolled students count
function loadEnrolledStudentsCount() {
    const semester = $('#timeRangeDropdown').val() || 'current';

    $.ajax({
        url: `/NewFolder/faculty/backend/api/enrolled_students_count.php?semester=${semester}`,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                const count = response.count ?? 0;
                $('#enrolled-students').html(count);
                $('#enrolled-students-subtitle').html(`In your courses`);
            } else {
                $('#enrolled-students').html('0');
                $('#enrolled-students-subtitle').html(`In your courses`);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching enrolled students count:', error);
            $('#enrolled-students').html('0');
            $('#enrolled-students-subtitle').html(`In your courses`);
        }
    });
}

// Enhanced refresh button handler
$(document).on('click', '#refreshViolationsBtn', function () {
    const btn = $(this);
    const icon = btn.find('i');

    // Add spinning animation
    icon.addClass('fa-spin');
    btn.prop('disabled', true);

    // Reload all data
    loadViolationsStatistics();
    loadViolationsList();
    loadEnrolledStudentsCount();

    // Remove animation after 1 second
    setTimeout(() => {
        icon.removeClass('fa-spin');
        btn.prop('disabled', false);
    }, 1000);
});

// Enhanced export button handler
$(document).on('click', '#exportViolationsBtn', function () {
    Swal.fire({
        title: 'Export Violations Report',
        text: 'Choose export format for your violations data',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-file-excel me-2"></i>Export as Excel',
        cancelButtonText: '<i class="fas fa-file-pdf me-2"></i>Export as PDF',
        showDenyButton: true,
        denyButtonText: '<i class="fas fa-file-csv me-2"></i>Export as CSV',
        customClass: {
            confirmButton: 'btn btn-success',
            cancelButton: 'btn btn-danger',
            denyButton: 'btn btn-primary'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            exportViolations('excel');
        } else if (result.isDenied) {
            exportViolations('csv');
        } else if (result.isDismissed && result.dismiss !== Swal.DismissReason.cancel) {
            exportViolations('pdf');
        }
    });
});

// Export violations function
function exportViolations(format) {
    const semester = $('#timeRangeDropdown').val() || 'current';
    const course = $('#courseFilter').val() || '';
    const status = $('#statusFilter').val() || '';

    const params = new URLSearchParams({
        format: format,
        semester: semester,
        course: course,
        status: status
    });

    window.location.href = `/NewFolder/faculty/backend/api/export_violations.php?${params}`;

    Swal.fire({
        title: 'Export Started',
        text: 'Your violations report is being generated...',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    });
}
