<!-- Enrollment Request Modal -->
<div class="modal fade" id="modal-enrollment-request" tabindex="-1" aria-labelledby="modal-enrollment-request-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modal-enrollment-request-label">
                    <i class="fas fa-user-plus me-2"></i>Request Course Enrollment
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Enrolled Courses Info -->
                <div id="enrolled-courses-info"></div>
                
                <form id="enrollment-request-form">
                    <div class="mb-3">
                        <label for="enrollment-course" class="form-label">
                            <i class="fas fa-book me-1"></i>Course <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="enrollment-course" required>
                            <option value="">Select a course...</option>
                        </select>
                        <small class="form-text text-muted">Choose the course you want to enroll in</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="enrollment-faculty" class="form-label">
                            <i class="fas fa-chalkboard-teacher me-1"></i>Teacher <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="enrollment-faculty" required>
                            <option value="">Select course first...</option>
                        </select>
                        <small class="form-text text-muted">Select your preferred teacher for this course</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="enrollment-section" class="form-label">
                            <i class="fas fa-users me-1"></i>Section <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="enrollment-section" required>
                            <option value="">Select a section...</option>
                        </select>
                        <small class="form-text text-muted">Select your preferred section</small>
                    </div>
                    
                    <input type="hidden" id="enrollment-faculty-id">
                    
                    <div class="mb-3">
                        <label for="enrollment-notes" class="form-label">
                            <i class="fas fa-comment me-1"></i>Additional Notes (Optional)
                        </label>
                        <textarea class="form-control" id="enrollment-notes" rows="3" 
                                  placeholder="Any additional information for your teacher..."></textarea>
                        <small class="form-text text-muted">You can explain why you want to join this course</small>
                    </div>
                    
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>Your teacher will review your request and approve or decline it. You'll be notified once they respond.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-success" id="submit-enrollment-request">
                    <i class="fas fa-paper-plane me-1"></i>Submit Request
                </button>
            </div>
        </div>
    </div>
</div>
