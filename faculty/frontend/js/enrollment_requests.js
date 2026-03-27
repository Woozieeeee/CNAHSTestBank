/**
 * Faculty Enrollment Requests Manager
 * Handles listing, approving, and rejecting student enrollment requests
 */

(function() {
    'use strict';

    const API = {
        requests: '/NewFolder/faculty/backend/api/enrollment_approvals.php'
    };

    const SELECTORS = {
        tabs: '#enrollmentRequestsTabs button[data-status]'
    };

    let currentStatus = 'pending';
    let rejectModal;

    $(document).ready(function() {
        rejectModal = new bootstrap.Modal('#rejectRequestModal');

        setupEventListeners();
        loadRequests('pending');
    });

    function setupEventListeners() {
        $(document).on('click', SELECTORS.tabs, function() {
            const status = $(this).data('status');
            if (status) {
                currentStatus = status;
                loadRequests(status);
            }
        });

        $(document).on('click', '.btn-approve-request', function() {
            const requestId = $(this).data('id');
            confirmApprove(requestId);
        });

        $(document).on('click', '.btn-reject-request', function() {
            const requestId = $(this).data('id');
            $('#reject-request-id').val(requestId);
            $('#reject-reason-input').val('');
            rejectModal.show();
        });

        $('#confirm-reject-request').on('click', submitRejection);
    }

    async function loadRequests(status = 'pending') {
        try {
            const params = new URLSearchParams();
            if (status) params.append('status', status);

            const response = await fetch(`${API.requests}?${params.toString()}`);
            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Failed to load requests');
            }

            updateCounts(data.counts || {});
            renderRequests(status, data.requests || []);
        } catch (error) {
            console.error('[Faculty Requests] Load error:', error);
            showError('Failed to load enrollment requests. Please try again.');
        }
    }

    function renderRequests(status, requests) {
        const containerMap = {
            pending: '#pending-requests-list',
            approved: '#approved-requests-list',
            rejected: '#rejected-requests-list'
        };

        const container = $(containerMap[status] || '#pending-requests-list');

        if (!requests || requests.length === 0) {
            container.html(`
                <div class="text-center text-muted py-4">
                    <i class="fas fa-info-circle me-2"></i>
                    ${status === 'pending' ? 'No pending requests' : `No ${status} requests`}
                </div>
            `);
            return;
        }

        const cards = requests.map(request => {
            const studentName = escapeHtml(request.student_name || 'Student');
            const courseName = escapeHtml(request.course_name);
            const section = escapeHtml(request.section || 'N/A');
            const requestedAt = escapeHtml(request.requested_at || '');
            const notes = escapeHtml(request.notes || 'No notes provided');
            const rejectionReason = escapeHtml(request.rejection_reason || '');
            const email = escapeHtml(request.student_email || '');
            const idNumber = escapeHtml(request.student_id_number || '');

            const actionButtons = status === 'pending' ? `
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-success btn-approve-request" data-id="${request.id}">
                        <i class="fas fa-check me-1"></i>Approve
                    </button>
                    <button class="btn btn-sm btn-outline-danger btn-reject-request" data-id="${request.id}">
                        <i class="fas fa-times me-1"></i>Reject
                    </button>
                </div>
            ` : '';

            const statusBadge = getStatusBadge(status, rejectionReason);

            return `
                <div class="card request-card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div class="pe-3">
                                <h6 class="mb-1">${studentName}</h6>
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-id-card me-1"></i>${idNumber || 'N/A'}
                                    ${email ? `<br><i class="fas fa-envelope me-1"></i>${email}` : ''}
                                </p>
                                <div class="d-flex flex-wrap gap-3 mb-2">
                                    <span class="badge bg-primary-subtle text-primary">
                                        <i class="fas fa-book me-1"></i>${courseName}
                                    </span>
                                    <span class="badge bg-info-subtle text-info">
                                        <i class="fas fa-users me-1"></i>Section ${section}
                                    </span>
                                </div>
                                <p class="mb-2">
                                    <strong>Student Note:</strong><br>
                                    <span class="text-muted">${notes}</span>
                                </p>
                                ${rejectionReason ? `
                                    <p class="mb-2 text-danger">
                                        <strong>Rejection Reason:</strong><br>
                                        ${rejectionReason}
                                    </p>
                                ` : ''}
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>Requested: ${requestedAt || 'N/A'}
                                </small>
                            </div>
                            <div class="text-end">
                                ${statusBadge}
                                ${actionButtons}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        container.html(cards);
    }

    function updateCounts(counts) {
        $('#pending-requests-count').text(counts.pending_count ?? 0);
        $('#approved-requests-count').text(counts.approved_count ?? 0);
        $('#rejected-requests-count').text(counts.rejected_count ?? 0);

        const total = (counts.pending_count ?? 0) + (counts.approved_count ?? 0) + (counts.rejected_count ?? 0);
        $('#total-requests-count').text(`${total} total`);
    }

    function getStatusBadge(status, rejectionReason = '') {
        const badges = {
            pending: '<span class="badge bg-warning text-dark mb-2">Pending Review</span>',
            approved: '<span class="badge bg-success mb-2">Approved</span>',
            rejected: `<span class="badge bg-danger mb-2">Rejected${rejectionReason ? '' : ''}</span>`
        };
        return badges[status] || '';
    }

    function confirmApprove(requestId) {
        Swal.fire({
            title: 'Approve this request?',
            text: 'The student will be enrolled in your course and notified.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, approve',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#16a34a'
        }).then((result) => {
            if (result.isConfirmed) {
                processApproval(requestId);
            }
        });
    }

    async function processApproval(requestId) {
        try {
            const response = await fetch(API.requests, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ request_id: requestId, action: 'approve' })
            });

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Failed to approve request');
            }

            Swal.fire({
                icon: 'success',
                title: 'Enrollment Approved',
                text: `${data.student_name} has been enrolled successfully!`,
                timer: 2500,
                showConfirmButton: false
            });

            loadRequests(currentStatus);
        } catch (error) {
            console.error('[Faculty Requests] Approve error:', error);
            showError(error.message);
        }
    }

    async function submitRejection() {
        const requestId = $('#reject-request-id').val();
        const reason = $('#reject-reason-input').val().trim();

        if (!reason) {
            $('#reject-reason-input').addClass('is-invalid');
            return;
        }

        $('#reject-reason-input').removeClass('is-invalid');

        try {
            const response = await fetch(API.requests, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    request_id: Number(requestId),
                    action: 'reject',
                    rejection_reason: reason
                })
            });

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Failed to reject request');
            }

            Swal.fire({
                icon: 'info',
                title: 'Request Rejected',
                text: `Student notified: ${data.student_name}`,
                timer: 2500,
                showConfirmButton: false
            });

            rejectModal.hide();
            loadRequests(currentStatus);
        } catch (error) {
            console.error('[Faculty Requests] Reject error:', error);
            showError(error.message);
        }
    }

    function showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message,
            confirmButtonColor: '#d33'
        });
    }

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return $('<div>').text(text).html();
    }

})();
