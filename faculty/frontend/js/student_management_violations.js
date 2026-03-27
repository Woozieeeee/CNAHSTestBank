const violationsPaginationState = {
    page: 1,
    limit: 10,
    total: 0
};

$(document).ready(function () {
    // Initialize the page
    loadViolationsStatistics();
    loadViolationsList();
    loadFacultyCourses();
    loadEnrolledStudentsCount();

    let searchTimeout;
    $('input[name="violation_table_search"]').on('keyup', function () {
        const searchTerm = $(this).val().trim();
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            loadViolationsList(1, searchTerm);
        }, 300);
    });

    const itemsPerPageSelect = $('#v-violations-items-per-page');
    if (itemsPerPageSelect.length) {
        const initialLimit = parseInt(itemsPerPageSelect.val(), 10);
        if (Number.isInteger(initialLimit) && initialLimit > 0) {
            violationsPaginationState.limit = initialLimit;
        }
        itemsPerPageSelect.on('change', function () {
            const newLimit = parseInt($(this).val(), 10);
            if (Number.isInteger(newLimit) && newLimit > 0) {
                violationsPaginationState.limit = newLimit;
                violationsPaginationState.page = 1;
                const searchTerm = $('input[name="violation_table_search"]').val().trim();
                loadViolationsList(1, searchTerm);
            }
        });
    }

    // Setup semester dropdown
    $('#violationTimeRangeDropdown').on('change', function () {
        // Reload all data with new semester
        loadViolationsStatistics();
        loadViolationsList();
        loadEnrolledStudentsCount();
    });

    // Setup course filter
    $('#violationCourseFilter').on('change', function () {
        loadViolationsStatistics();
        loadViolationsList();
    });

    // Setup status filter
    $('#violationStatusFilter').on('change', function () {
        loadViolationsList();
    });

    // Auto-refresh every 1 second
    setInterval(() => {
        // Only refresh if the violations tab is active
        if ($('#violations-tab').hasClass('active') && !document.hidden) {
            const searchTerm = $('input[name="violation_table_search"]').val().trim();
            loadViolationsStatistics();
            loadEnrolledStudentsCount();
            loadViolationsList(1, searchTerm);
        }
    }, 1000);

    // Setup responsive table
    $(window).on('resize', function () {
        adjustTableResponsiveness();
    });
    adjustTableResponsiveness();
});

function adjustTableResponsiveness() {
    const table = $('.table-responsive');
    if ($(window).width() < 768) {
        table.addClass('table-sm');
    } else {
        table.removeClass('table-sm');
    }
}

function themedSwal(options) {
    const baseOptions = {
        buttonsStyling: false,
        customClass: {
            popup: 'swal2-modern-popup',
            title: 'swal2-modern-title',
            htmlContainer: 'swal2-modern-body',
            actions: 'swal2-modern-actions',
            confirmButton: 'btn btn-primary btn-modern',
            cancelButton: 'btn btn-outline-secondary btn-modern'
        }
    };

    const merged = Object.assign({}, baseOptions, options || {});
    const baseClasses = baseOptions.customClass || {};
    const optionClasses = (options && options.customClass) || {};
    merged.customClass = Object.assign({}, baseClasses, optionClasses);

    return Swal.fire(merged);
}

// Load violation statistics
function loadViolationsStatistics() {
    const semester = $('#violationTimeRangeDropdown').val() || 'current';
    const course = $('#violationCourseFilter').val() || '';
    const url = `/NewFolder/faculty/backend/api/violations_statistics.php?semester=${semester}&course=${course}`;

    $.ajax({
        url: url,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                updateStatisticsCards(response.data);
            } else {
                showFallbackStatistics();
            }
        },
        error: function (xhr, status, error) {
            console.error('[VIOLATIONS] AJAX Error:', error);
            showFallbackStatistics();
        }
    });
}

// Update statistics cards with real data
function updateStatisticsCards(data) {
    // Update total violations
    const totalCount = data.total?.count ?? 0;
    $('#v-total-violations').html(totalCount);
    $('#v-total-violations-subtitle').html(`From your courses`);

    // Update pending violations
    const pendingCount = data.pending?.count ?? 0;
    $('#v-pending-review').html(pendingCount);
    $('#v-pending-review-subtitle').html(`Awaiting action`);

    // Update resolved violations (verified + dismissed)
    const verifiedCount = data.verified?.count ?? 0;
    const dismissedCount = data.dismissed?.count ?? 0;
    const resolved = verifiedCount + dismissedCount;
    $('#v-verified-violations').html(resolved);
    $('#v-resolved-violations-subtitle').html(`Completed cases`);
}

// Show fallback statistics if API fails
function showFallbackStatistics() {
    $('#v-total-violations').html('0');
    $('#v-pending-review').html('0');
    $('#v-verified-violations').html('0');
    $('#v-enrolled-students').html('0');
}

function loadViolationsList(page = 1, search = '') {
    const currentSearch = typeof search === 'string' ? search : '';
    const limit = violationsPaginationState.limit || 10;

    violationsPaginationState.page = page;

    const params = new URLSearchParams({
        page: page,
        limit: limit,
        search: currentSearch,
        semester: $('#violationTimeRangeDropdown').val() || 'current',
        course: $('#violationCourseFilter').val() || '',
        status: $('#violationStatusFilter').val() || ''
    });

    const url = `/NewFolder/faculty/backend/api/violations_list.php?${params}`;

    $.ajax({
        url: url,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                const pagination = response.pagination || {};
                violationsPaginationState.total =
                    typeof pagination.total_records === 'number'
                        ? pagination.total_records
                        : Array.isArray(response.data)
                          ? response.data.length
                          : 0;
                violationsPaginationState.page =
                    typeof pagination.current_page === 'number' ? pagination.current_page : page;
                violationsPaginationState.limit =
                    typeof pagination.per_page === 'number' ? pagination.per_page : limit;

                renderViolationsList(response.data);
                updatePagination(pagination);
            } else {
                violationsPaginationState.total = 0;
                renderViolationsList([]);
                updatePagination({
                    current_page: 1,
                    total_pages: 1,
                    total_records: 0,
                    per_page: violationsPaginationState.limit
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('[VIOLATIONS] List AJAX Error:', error);
            renderViolationsList([]);
            violationsPaginationState.total = 0;
            updatePagination({
                current_page: 1,
                total_pages: 1,
                total_records: 0,
                per_page: violationsPaginationState.limit
            });
        }
    });
}

// Get current semester setting
function getCurrentSemester() {
    const dropdown = $('#violationTimeRangeDropdown');
    const text = dropdown.text().trim();
    if (text.includes('Current')) return 'current';
    if (text.includes('Last')) return 'last';
    return 'current';
}

function updatePagination(pagination) {
    const infoEl = document.getElementById('v-violations-pagination-info');
    const pagesContainer = document.getElementById('v-violations-pagination-pages');
    const navContainer = document.getElementById('v-violations-pagination-nav');
    const pageSizeSelect = document.getElementById('v-violations-items-per-page');

    if (!infoEl || !pagesContainer || !navContainer || !pageSizeSelect) {
        return;
    }

    const total =
        typeof pagination?.total_records === 'number'
            ? pagination.total_records
            : violationsPaginationState.total || 0;
    const perPage =
        typeof pagination?.per_page === 'number'
            ? pagination.per_page
            : violationsPaginationState.limit || 10;
    const currentPage =
        typeof pagination?.current_page === 'number'
            ? pagination.current_page
            : violationsPaginationState.page || 1;
    const totalPages =
        typeof pagination?.total_pages === 'number'
            ? pagination.total_pages
            : Math.max(1, Math.ceil(total / perPage));

    violationsPaginationState.total = total;
    violationsPaginationState.limit = perPage;
    violationsPaginationState.page = currentPage;

    if (String(pageSizeSelect.value) !== String(perPage)) {
        pageSizeSelect.value = String(perPage);
    }

    const start = total === 0 ? 0 : (currentPage - 1) * perPage + 1;
    const end = Math.min(currentPage * perPage, total);

    if (total === 0) {
        infoEl.style.display = 'none';
        infoEl.textContent = '0 - 0 of 0';
    } else {
        infoEl.style.display = 'block';
        infoEl.textContent = `${start} - ${end} of ${total}`;
    }

    pagesContainer.innerHTML = '';

    const maxButtons = 5;
    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    if (endPage - startPage < maxButtons - 1) {
        startPage = Math.max(1, endPage - maxButtons + 1);
    }

    const makeChip = (page, label = null, disabled = false, extra = '') => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = `pagination-page ${extra}`.trim();
        b.textContent = label ?? String(page);
        b.disabled = disabled;
        if (!disabled && !extra.includes('is-ellipsis')) {
            b.addEventListener('click', () => {
                const searchTerm = $('input[name="violation_table_search"]').val().trim();
                loadViolationsList(page, searchTerm);
            });
        }
        return b;
    };

    if (startPage > 1) {
        pagesContainer.appendChild(makeChip(1));
        if (startPage > 2) {
            pagesContainer.appendChild(makeChip(currentPage, '…', true, 'is-ellipsis'));
        }
    }

    for (let p = startPage; p <= endPage; p++) {
        const b = makeChip(p);
        if (p === currentPage) {
            b.classList.add('is-active');
            b.disabled = true;
        }
        pagesContainer.appendChild(b);
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            pagesContainer.appendChild(makeChip(currentPage, '…', true, 'is-ellipsis'));
        }
        pagesContainer.appendChild(makeChip(totalPages));
    }

    const firstBtn = navContainer.querySelector('[data-action="first"]');
    const prevBtn = navContainer.querySelector('[data-action="prev"]');
    const nextBtn = navContainer.querySelector('[data-action="next"]');
    const lastBtn = navContainer.querySelector('[data-action="last"]');

    const disablePrev = currentPage === 1 || totalPages === 0;
    const disableNext = currentPage === totalPages || totalPages === 0;

    if (firstBtn) firstBtn.disabled = disablePrev;
    if (prevBtn) prevBtn.disabled = disablePrev;
    if (nextBtn) nextBtn.disabled = disableNext;
    if (lastBtn) lastBtn.disabled = disableNext;

    navContainer.onclick = (event) => {
        const btn = event.target.closest('.pagination-button');
        if (!btn || btn.disabled) return;
        const action = btn.dataset.action;
        let target = currentPage;
        
        if (action === 'first') {
            target = 1;
        } else if (action === 'prev') {
            target = Math.max(1, currentPage - 1);
        } else if (action === 'next') {
            target = Math.min(totalPages, currentPage + 1);
        } else if (action === 'last') {
            target = totalPages;
        }
        
        if (target !== currentPage) {
            const searchTerm = $('input[name="violation_table_search"]').val().trim();
            loadViolationsList(target, searchTerm);
        }
    };
}

// Render violations list
function getViolationTypeRank(type) {
    const t = (type || '').toLowerCase();
    if (t === 'termination' || t === 'terminated') return 0;
    return 1;
}

function renderViolationsList(violations) {
    const tableBody = $('#v-violations-table-body');
    tableBody.empty();

    if (violations.length === 0) {
        tableBody.html(`
            <tr>
                <td colspan="7">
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

    const sorted = [].concat(violations).sort((a, b) => {
        const rankDiff = getViolationTypeRank(a.type) - getViolationTypeRank(b.type);
        if (rankDiff !== 0) return rankDiff;
        const at = (a.type || '').toLowerCase();
        const bt = (b.type || '').toLowerCase();
        if (at < bt) return -1;
        if (at > bt) return 1;
        return 0;
    });

    sorted.forEach((violation) => {
        const statusBadge = getStatusBadge(violation.status);
        const rawStudent = violation.student || '';
        const displayStudent = rawStudent.replace(/^#\d+\s*/, '').trim();
        const row = `
            <tr>
                <td>${displayStudent}</td>
                <td><span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">${violation.section || 'N/A'}</span></td>
                <td>${violation.exam}</td>
                <td><span class="badge bg-light text-dark">${violation.type}</span></td>
                <td><small class="text-muted">${violation.timestamp}</small></td>
                <td>${statusBadge}</td>
                <td class="text-center">
                    <div class="d-flex gap-1 justify-content-center">
                        <button type="button" class="btn btn-sm btn-action-primary btn-sm-action view-evidence" data-id="${violation.id}" title="View Evidence">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-action-secondary btn-sm-action review-violation" data-id="${violation.id}" data-student="${displayStudent}" title="Review">
                            <i class="fas fa-search"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-action-danger btn-sm-action dismiss-violation" data-id="${violation.id}" title="Dismiss">
                            <i class="fas fa-ban"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
        tableBody.append(row);
    });

    // Set up event handlers for buttons
    $('.view-evidence').on('click', function () {
        const violationId = $(this).data('id');
        viewViolationEvidence(violationId);
    });

    $('.review-violation').on('click', function () {
        const violationId = $(this).data('id');
        const studentName = $(this).data('student');
        reviewViolation(violationId, studentName);
    });

    $('.dismiss-violation').on('click', function () {
        const violationId = $(this).data('id');
        dismissViolation(violationId);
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

// View evidence for a violation
function viewViolationEvidence(violationId) {
    // Show loading state first
    themedSwal({
        title: 'Loading Evidence...',
        html: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
        showConfirmButton: false,
        allowOutsideClick: false
    });

    // Fetch details from backend
    $.ajax({
        url: `/NewFolder/faculty/backend/api/violation_details.php?id=${violationId}`,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                renderEvidenceModal(response.data);
            } else {
                themedSwal({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load violation details: ' + response.message
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('[VIOLATIONS] Details AJAX Error:', error);
            console.error('Response:', xhr.responseText);
            let msg = 'Failed to connect to server';
            try {
                const resp = JSON.parse(xhr.responseText);
                if (resp.message) msg = resp.message;
            } catch (e) {}
            themedSwal({
                icon: 'error',
                title: 'Error',
                text: msg
            });
        }
    });
}

function renderEvidenceModal(data) {
    const v = data.violation;
    // const events = data.events; // Event log removed per request
    const screenshots = data.screenshots || []; // Expecting screenshots array

    let screenshotsHtml = '';
    if (screenshots.length > 0) {
        screenshotsHtml = '<div class="row g-2">';
        screenshots.forEach((s) => {
            screenshotsHtml += `
                    <div class="col-6">
                        <div class="border rounded p-1">
                            <img src="${s.url}" class="img-fluid mb-1" alt="Screenshot">
                            <div class="small text-muted text-center">${s.type} - ${s.created_at}</div>
                        </div>
                    </div>`;
        });
        screenshotsHtml += '</div>';
    } else {
        screenshotsHtml = `
                <div class="text-center p-4 bg-light rounded border border-dashed">
                    <i class="fas fa-camera text-muted fa-2x mb-2"></i>
                    <p class="text-muted small mb-0">No screenshots captured for this violation.</p>
                </div>`;
    }

    themedSwal({
        title: 'Violation Evidence',
        html: `
                <div class="text-start">
                    <div class="alert alert-danger d-flex align-items-center mb-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <div>
                            <strong>${v.type}</strong>
                            <div class="small">${v.description || 'No specific description provided.'}</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <p class="mb-1"><strong>Student:</strong> <br>${v.student_name}</p>
                            <p class="mb-1"><strong>Exam:</strong> <br>${v.exam_title}</p>
                        </div>
                        <div class="col-6">
                            <p class="mb-1"><strong>Detected At:</strong> <br>${v.detected_at}</p>
                            <p class="mb-1"><strong>Session ID:</strong> <br>${v.session_id}</p>
                        </div>
                    </div>
                    
                    <div>
                        <h6 class="border-bottom pb-2 mb-3">Evidence Screenshots</h6>
                        ${screenshotsHtml}
                    </div>
                </div>
            `,
        width: '700px',
        showCloseButton: true,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: 'Close',
        buttonsStyling: false,
        customClass: {
            cancelButton: 'btn btn-success text-white px-4'
        }
    });
}

// Review a violation
function reviewViolation(violationId, studentName = '') {
    const title = studentName ? `Review Violation - ${studentName}` : 'Review Violation';
    themedSwal({
        title: title,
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
        customClass: {
            confirmButton: 'btn btn-primary ms-2 btn-modern',
            cancelButton: 'btn btn-outline-secondary btn-modern'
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
                    themedSwal({
                        icon: 'success',
                        title: 'Review Submitted',
                        text: `Violation #${violationId} has been updated.`,
                        confirmButtonText: 'OK'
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

                    themedSwal({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error submitting review. Please try again.',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    });
}

// Dismiss a violation
function dismissViolation(violationId) {
    themedSwal({
        title: 'Dismiss Violation',
        text: `Are you sure you want to dismiss violation #${violationId}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, dismiss it',
        cancelButtonText: 'Cancel',
        customClass: {
            confirmButton: 'btn btn-danger ms-2 btn-modern',
            cancelButton: 'btn btn-outline-secondary btn-modern'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `../../backend/api/violations/${violationId}/dismiss`,
                method: 'POST',
                success: function () {
                    themedSwal({
                        icon: 'success',
                        title: 'Violation Dismissed',
                        text: `Violation #${violationId} has been dismissed.`,
                        confirmButtonText: 'OK'
                    });

                    // Reload the data
                    loadViolationsStatistics();
                    loadViolationsList();
                    loadEnrolledStudentsCount();
                },
                error: function () {
                    themedSwal({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error dismissing violation. Please try again.',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    });
}

// Load faculty courses for filter dropdown
function loadFacultyCourses() {
    $.ajax({
        url: '/NewFolder/faculty/backend/api/faculty_courses.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.courses) {
                const courseFilter = $('#violationCourseFilter');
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
    const semester = $('#violationTimeRangeDropdown').val() || 'current';
    const course = $('#violationCourseFilter').val() || '';

    $.ajax({
        url: `/NewFolder/faculty/backend/api/enrolled_students_count.php?semester=${semester}&course=${course}`,
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                const count = response.count ?? 0;
                $('#v-enrolled-students').html(count);
                $('#v-enrolled-students-subtitle').html(`In your courses`);
            } else {
                $('#v-enrolled-students').html('0');
                $('#v-enrolled-students-subtitle').html(`In your courses`);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching enrolled students count:', error);
            $('#v-enrolled-students').html('0');
            $('#v-enrolled-students-subtitle').html(`In your courses`);
        }
    });
}

// Enhanced refresh button handler
$(document).on('click', '#vRefreshViolationsBtn', function () {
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
$(document).on('click', '#vExportViolationsBtn', function () {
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
    const semester = $('#violationTimeRangeDropdown').val() || 'current';
    const course = $('#violationCourseFilter').val() || '';
    const status = $('#violationStatusFilter').val() || '';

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
