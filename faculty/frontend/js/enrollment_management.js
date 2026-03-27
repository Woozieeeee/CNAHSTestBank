/**
 * Enrollment Management Module
 * Handles enrollment creation, viewing, and management
 */

const EnrollmentManagement = {
    /**
     * Initialize the enrollment management module
     */
    init() {
        console.log('Initializing Enrollment Management module...');
        this.loadStudents();
        this.loadCourses();
        this.loadFaculty();
        this.loadRecentEnrollments();
        this.loadRequestsCount();
        this.initializeEventListeners();
    },

    /**
     * Initialize event listeners
     */
    initializeEventListeners() {
        // Save enrollment button
        $('#enrollmentSaveBtn').on('click', () => {
            this.saveEnrollment();
        });

        // Enrollment action buttons
        $('#enrollmentRequestBtn').on('click', () => {
            this.showEnrollmentRequests();
        });

        $('#enrollmentHistoryBtn').on('click', () => {
            this.showEnrollmentHistory();
        });

        $('#enrollmentBulkDropBtn').on('click', () => {
            this.showBulkUpdateModal();
        });
    },

    /**
     * Load students for dropdown
     */
    async loadStudents() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/enrollment_management.php?action=students', {
                credentials: 'include'
            });
            const data = await response.json();

            if (data.success) {
                const $select = $('#enrollmentStudentSelect');
                $select.empty();
                $select.append('<option value="">Select student...</option>');
                
                data.students.forEach(student => {
                    $select.append(`
                        <option value="${student.id}">
                            ${student.name} ${student.id_number ? '(' + student.id_number + ')' : ''}
                        </option>
                    `);
                });
            }
        } catch (error) {
            console.error('Error loading students:', error);
        }
    },

    /**
     * Load courses for dropdown
     */
    async loadCourses() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/enrollment_management.php?action=courses', {
                credentials: 'include'
            });
            const data = await response.json();

            if (data.success) {
                const $select = $('#enrollmentCourseSelect');
                $select.empty();
                $select.append('<option value="">Select course...</option>');
                
                data.courses.forEach(course => {
                    $select.append(`<option value="${course.name}">${course.name}</option>`);
                });
            }
        } catch (error) {
            console.error('Error loading courses:', error);
        }
    },

    /**
     * Load faculty for dropdown
     */
    async loadFaculty() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/enrollment_management.php?action=faculty', {
                credentials: 'include'
            });
            const data = await response.json();

            if (data.success) {
                const $select = $('#enrollmentFacultySelect');
                $select.empty();
                $select.append('<option value="">Select faculty...</option>');
                
                data.faculty.forEach(faculty => {
                    $select.append(`<option value="${faculty.id}">${faculty.name}</option>`);
                });
            }
        } catch (error) {
            console.error('Error loading faculty:', error);
        }
    },

    /**
     * Load recent enrollments
     */
    async loadRecentEnrollments() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/enrollment_management.php?action=recent', {
                credentials: 'include'
            });
            const data = await response.json();

            if (data.success) {
                this.renderRecentEnrollments(data.enrollments);
            }
        } catch (error) {
            console.error('Error loading recent enrollments:', error);
            $('#recentEnrollments').html(`
                <div class="text-center text-danger py-3">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Failed to load recent enrollments
                </div>
            `);
        }
    },

    /**
     * Render recent enrollments
     */
    renderRecentEnrollments(enrollments) {
        const $container = $('#recentEnrollments');
        $container.empty();

        if (!enrollments || enrollments.length === 0) {
            $container.html(`
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2"></i>
                    <p class="mb-0">No recent enrollments</p>
                </div>
            `);
            return;
        }

        enrollments.forEach(enrollment => {
            const statusColors = {
                'active': 'success',
                'completed': 'info',
                'dropped': 'danger'
            };
            const statusColor = statusColors[enrollment.status] || 'secondary';

            $container.append(`
                <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">${enrollment.student_name}</div>
                        <small class="text-muted">
                            ${enrollment.course_name} ${enrollment.section ? '(' + enrollment.section + ')' : ''}
                        </small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-${statusColor} mb-1">${enrollment.status}</span>
                        <div class="text-muted small">${enrollment.enrolled_at}</div>
                    </div>
                </div>
            `);
        });
    },

    /**
     * Load enrollment requests count
     */
    async loadRequestsCount() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/enrollment_management.php?action=requests_count', {
                credentials: 'include'
            });
            const data = await response.json();

            if (data.success) {
                const count = data.count || 0;
                const $badge = $('#enrollmentRequestBtn .badge');
                $badge.text(count);
                if (count === 0) {
                    $badge.removeClass('bg-danger').addClass('bg-secondary');
                }
            }
        } catch (error) {
            console.error('Error loading requests count:', error);
        }
    },

    /**
     * Save enrollment
     */
    async saveEnrollment() {
        const studentId = $('#enrollmentStudentSelect').val();
        const courseName = $('#enrollmentCourseSelect').val();
        const section = $('#enrollmentSectionInput').val().trim();
        const facultyId = $('#enrollmentFacultySelect').val();
        const status = $('#enrollmentStatusSelect').val();
        const notes = $('#enrollmentNotesInput').val().trim();

        // Validation
        if (!studentId) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please select a student'
            });
            return;
        }

        if (!courseName) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please select a course'
            });
            return;
        }

        if (!facultyId) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please select a faculty member'
            });
            return;
        }

        // Show loading
        const $btn = $('#enrollmentSaveBtn');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');

        try {
            const response = await fetch('/NewFolder/faculty/backend/api/enrollment_management.php?action=create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'include',
                body: JSON.stringify({
                    student_id: studentId,
                    course_name: courseName,
                    section: section,
                    faculty_id: facultyId,
                    status: status,
                    notes: notes
                })
            });

            const data = await response.json();

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                });

                // Clear form
                $('#enrollmentStudentSelect').val('');
                $('#enrollmentCourseSelect').val('');
                $('#enrollmentSectionInput').val('');
                $('#enrollmentFacultySelect').val('');
                $('#enrollmentStatusSelect').val('active');
                $('#enrollmentNotesInput').val('');

                // Reload recent enrollments
                this.loadRecentEnrollments();
            } else {
                throw new Error(data.message || 'Failed to save enrollment');
            }
        } catch (error) {
            console.error('Error saving enrollment:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Failed to save enrollment'
            });
        } finally {
            $btn.prop('disabled', false).html(originalHtml);
        }
    },

    /**
     * Show enrollment requests modal
     */
    showEnrollmentRequests() {
        Swal.fire({
            title: 'Enrollment Requests',
            html: '<p class="text-muted">Loading enrollment requests...</p>',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: async () => {
                try {
                    const response = await fetch('/NewFolder/faculty/backend/api/enrollment_approvals.php', {
                        credentials: 'include'
                    });
                    const data = await response.json();

                    if (data.success && data.requests.length > 0) {
                        let html = '<div class="table-responsive"><table class="table table-sm">';
                        html += '<thead><tr><th>Student</th><th>Course</th><th>Section</th><th>Date</th><th>Action</th></tr></thead><tbody>';
                        
                        data.requests.forEach(req => {
                            if (req.status === 'pending') {
                                html += `
                                    <tr>
                                        <td>${req.student_name}</td>
                                        <td>${req.course_name}</td>
                                        <td>${req.section || 'N/A'}</td>
                                        <td>${req.requested_at}</td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="EnrollmentManagement.approveRequest(${req.id})">Approve</button>
                                            <button class="btn btn-sm btn-danger" onclick="EnrollmentManagement.rejectRequest(${req.id})">Reject</button>
                                        </td>
                                    </tr>
                                `;
                            }
                        });
                        
                        html += '</tbody></table></div>';
                        Swal.update({ html: html, showConfirmButton: true, confirmButtonText: 'Close' });
                    } else {
                        Swal.update({
                            html: '<p class="text-muted">No pending enrollment requests</p>',
                            showConfirmButton: true,
                            confirmButtonText: 'Close'
                        });
                    }
                } catch (error) {
                    Swal.update({
                        html: '<p class="text-danger">Failed to load requests</p>',
                        showConfirmButton: true,
                        confirmButtonText: 'Close'
                    });
                }
            }
        });
    },

    /**
     * Show enrollment history
     */
    showEnrollmentHistory() {
        Swal.fire({
            title: 'Enrollment History',
            text: 'This feature will show all historical enrollments',
            icon: 'info'
        });
    },

    /**
     * Show bulk update modal
     */
    showBulkUpdateModal() {
        Swal.fire({
            title: 'Bulk Update Status',
            text: 'This feature will allow bulk status updates for multiple students',
            icon: 'info'
        });
    }
};

// Initialize when DOM is ready
$(document).ready(() => {
    if ($('#enrollmentSaveBtn').length > 0) {
        EnrollmentManagement.init();
    }
});
