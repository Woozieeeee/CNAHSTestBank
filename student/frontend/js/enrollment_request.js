/**
 * Student Enrollment Request Manager
 * Handles course enrollment requests from student dashboard
 */

(function() {
    'use strict';
    
    const API = {
        requests: '/NewFolder/student/backend/api/enrollment_requests.php',
        courses: '/NewFolder/student/backend/api/available_courses.php'
    };
    
    let availableCourses = [];
    let availableSections = [];
    
    // Initialize
    $(document).ready(function() {
        setupEventListeners();
        loadEnrollmentRequests();
    });
    
    function setupEventListeners() {
        // Open enrollment modal
        $(document).on('click', '#btn-request-enrollment', openEnrollmentModal);
        
        // Submit enrollment request
        $(document).on('click', '#submit-enrollment-request', submitEnrollmentRequest);
        
        // Cancel request
        $(document).on('click', '.btn-cancel-request', cancelEnrollmentRequest);
        
        // Course selection change - load faculty
        $(document).on('change', '#enrollment-course', handleCourseChange);
        
        // Faculty selection change
        $(document).on('change', '#enrollment-faculty', handleFacultyChange);
    }
    
    async function openEnrollmentModal() {
        try {
            // Load available courses
            const response = await fetch(API.courses);
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to load courses');
            }
            
            availableCourses = data.courses || [];
            availableSections = data.sections || [];
            const enrolledCourses = data.enrolled || [];
            
            // Populate course dropdown
            const courseSelect = $('#enrollment-course');
            courseSelect.html('<option value="">Select a course...</option>');
            
            availableCourses.forEach(course => {
                const isEnrolled = enrolledCourses.some(e => e.course_name === course.course_name);
                const disabled = isEnrolled ? 'disabled' : '';
                const label = isEnrolled ? ' (Already Enrolled)' : '';
                
                courseSelect.append(`
                    <option value="${course.course_name}" ${disabled}>
                        ${course.course_name} (${course.faculty_count} teachers, ${course.exam_count} exams)${label}
                    </option>
                `);
            });
            
            // Populate section dropdown
            const sectionSelect = $('#enrollment-section');
            sectionSelect.html('<option value="">Select a section...</option>');
            
            availableSections.forEach(section => {
                sectionSelect.append(`<option value="${section}">${section}</option>`);
            });
            
            // Clear faculty dropdown initially
            $('#enrollment-faculty').html('<option value="">Select course first...</option>');
            $('#enrollment-faculty-id').val('');
            
            // Show enrolled courses info
            if (enrolledCourses.length > 0) {
                const enrolledInfo = enrolledCourses.map(e => 
                    `${e.course_name} (${e.section}) - ${e.faculty_name}`
                ).join('<br>');
                
                $('#enrolled-courses-info').html(`
                    <div class="alert alert-info mb-3">
                        <strong>Your Enrolled Courses:</strong><br>
                        ${enrolledInfo}<br>
                        <small class="text-muted">To change courses, please submit a change request.</small>
                    </div>
                `);
            } else {
                $('#enrolled-courses-info').html('');
            }
            
            // Show modal
            $('#modal-enrollment-request').modal('show');
            
        } catch (error) {
            console.error('[Enrollment] Error loading courses:', error);
            showError('Failed to load available courses. Please try again.');
        }
    }
    
    async function handleCourseChange() {
        const selectedCourse = $('#enrollment-course').val();
        
        if (!selectedCourse) {
            $('#enrollment-faculty').html('<option value="">Select course first...</option>');
            $('#enrollment-faculty-id').val('');
            return;
        }
        
        try {
            // Load faculty for selected course
            const response = await fetch(`${API.courses}?course=${encodeURIComponent(selectedCourse)}`);
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to load faculty');
            }
            
            const faculty = data.faculty || [];
            const facultySelect = $('#enrollment-faculty');
            
            if (faculty.length === 0) {
                facultySelect.html('<option value="">No teachers available for this course</option>');
                return;
            }
            
            facultySelect.html('<option value="">Select a teacher...</option>');
            
            faculty.forEach(f => {
                facultySelect.append(`
                    <option value="${f.faculty_id}">
                        ${f.faculty_name} (${f.exam_count} exams)
                    </option>
                `);
            });
            
        } catch (error) {
            console.error('[Enrollment] Error loading faculty:', error);
            showError('Failed to load teachers. Please try again.');
        }
    }
    
    function handleFacultyChange() {
        const facultyId = $('#enrollment-faculty').val();
        $('#enrollment-faculty-id').val(facultyId || '');
    }
    
    async function submitEnrollmentRequest() {
        const courseName = $('#enrollment-course').val();
        const section = $('#enrollment-section').val();
        const facultyId = $('#enrollment-faculty').val();
        const notes = $('#enrollment-notes').val().trim();
        
        // Validation
        if (!courseName) {
            showError('Please select a course');
            return;
        }
        
        if (!facultyId) {
            showError('Please select a teacher');
            return;
        }
        
        if (!section) {
            showError('Please select a section');
            return;
        }
        
        try {
            const response = await fetch(API.requests, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    course_name: courseName,
                    section: section,
                    faculty_id: facultyId,
                    notes: notes
                })
            });
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to submit request');
            }
            
            showSuccess('Enrollment request submitted successfully! Your teacher will review it soon.');
            $('#modal-enrollment-request').modal('hide');
            
            // Reset form
            $('#enrollment-request-form')[0].reset();
            
            // Reload requests
            loadEnrollmentRequests();
            
        } catch (error) {
            console.error('[Enrollment] Submit error:', error);
            showError(error.message);
        }
    }
    
    async function loadEnrollmentRequests() {
        try {
            const response = await fetch(API.requests);
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to load requests');
            }
            
            renderEnrollmentRequests(data.requests || []);
            
        } catch (error) {
            console.error('[Enrollment] Load error:', error);
            // Show friendly message instead of error
            const container = $('#enrollment-requests-list');
            if (container.length) {
                container.html(`
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No enrollment requests yet. Click "Request Enrollment" to get started!
                    </div>
                `);
            }
        }
    }
    
    function renderEnrollmentRequests(requests) {
        const container = $('#enrollment-requests-list');
        
        if (!container.length) return;
        
        if (requests.length === 0) {
            container.html(`
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No enrollment requests yet. Click "Request Enrollment" to get started!
                </div>
            `);
            return;
        }
        
        const html = requests.map(request => {
            const statusBadge = getStatusBadge(request.status);
            const actionButtons = request.status === 'pending' ? `
                <button class="btn btn-sm btn-outline-danger btn-cancel-request" data-id="${request.id}">
                    <i class="fas fa-times me-1"></i>Cancel
                </button>
            ` : '';
            
            return `
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">${escapeHtml(request.course_name)} - ${escapeHtml(request.section)}</h6>
                                <p class="text-muted mb-2 small">
                                    <i class="fas fa-user me-1"></i>${escapeHtml(request.faculty_name || 'Unknown')}
                                    ${request.faculty_email ? `<br><i class="fas fa-envelope me-1"></i>${escapeHtml(request.faculty_email)}` : ''}
                                </p>
                                ${request.notes ? `<p class="small mb-2"><strong>Your note:</strong> ${escapeHtml(request.notes)}</p>` : ''}
                                ${request.rejection_reason ? `<p class="small text-danger mb-2"><strong>Rejection reason:</strong> ${escapeHtml(request.rejection_reason)}</p>` : ''}
                                <small class="text-muted">
                                    Requested: ${request.requested_at}
                                    ${request.processed_at ? ` | Processed: ${request.processed_at}` : ''}
                                </small>
                            </div>
                            <div class="text-end">
                                ${statusBadge}
                                <div class="mt-2">
                                    ${actionButtons}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        
        container.html(html);
    }
    
    async function cancelEnrollmentRequest(e) {
        const requestId = $(e.currentTarget).data('id');
        
        const result = await Swal.fire({
            title: 'Cancel Request?',
            text: 'Are you sure you want to cancel this enrollment request?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, cancel it',
            cancelButtonText: 'No, keep it'
        });
        
        if (!result.isConfirmed) return;
        
        try {
            const response = await fetch(`${API.requests}?id=${requestId}`, {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to cancel request');
            }
            
            showSuccess('Enrollment request cancelled');
            loadEnrollmentRequests();
            
        } catch (error) {
            console.error('[Enrollment] Cancel error:', error);
            showError(error.message);
        }
    }
    
    function getStatusBadge(status) {
        const badges = {
            'pending': '<span class="badge bg-warning">Pending</span>',
            'approved': '<span class="badge bg-success">Approved</span>',
            'rejected': '<span class="badge bg-danger">Rejected</span>',
            'cancelled': '<span class="badge bg-secondary">Cancelled</span>'
        };
        return badges[status] || '<span class="badge bg-secondary">Unknown</span>';
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function showSuccess(message) {
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: message,
            timer: 3000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });
    }
    
    function showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message,
            confirmButtonColor: '#5a4fcf'
        });
    }
    
    // Expose for external use
    window.EnrollmentRequestManager = {
        load: loadEnrollmentRequests,
        open: openEnrollmentModal
    };
    
})();
