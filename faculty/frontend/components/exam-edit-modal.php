<!-- Dedicated Exam Edit Modal -->
<div class="modal fade" id="modal-edit-exam" tabindex="-1" aria-labelledby="modal-edit-exam-label" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title" id="modal-edit-exam-label">
                        <i class="fas fa-edit me-2"></i>Edit Exam
                    </h5>
                    <small class="opacity-75">Update the exam details and settings below</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <form id="edit-exam-form">
                    <input type="hidden" id="edit-exam-id">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="edit-exam-title" class="form-label required">Exam Title</label>
                            <input type="text" class="form-control" id="edit-exam-title" placeholder="Enter exam title" maxlength="255" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit-exam-status" class="form-label required">Status</label>
                            <select id="edit-exam-status" class="form-select" required>
                                <option value="draft">Draft</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="edit-required-pass-rate" class="form-label required">Pass Rate (%)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="edit-required-pass-rate" min="0" max="100" step="1" required>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="edit-exam-duration" class="form-label required">Duration (minutes)</label>
                            <input type="number" class="form-control" id="edit-exam-duration" min="5" max="480" step="5" required>
                        </div>

                        <div class="col-md-6">
                            <label for="edit-exam-section" class="form-label">Section</label>
                            <input type="text" class="form-control" id="edit-exam-section" placeholder="Section" readonly>
                            <input type="hidden" id="edit-exam-section-id">
                        </div>

                        <div class="col-md-6">
                            <label for="edit-exam-date" class="form-label required">Start Date &amp; Time</label>
                            <input type="datetime-local" class="form-control" id="edit-exam-date" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">Difficulty</label>
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary w-100 text-start" type="button" id="edit-difficulty-btn" data-bs-toggle="dropdown" aria-expanded="false">
                                    <span id="edit-difficulty-display">Select Difficulty</span>
                                    <i class="fas fa-chevron-down float-end"></i>
                                </button>
                                <ul class="dropdown-menu w-100" aria-labelledby="edit-difficulty-btn" id="edit-difficulty-menu">
                                    <li><a class="dropdown-item" href="#" data-value="easy"><i class="fas fa-seedling me-2 text-success"></i>Easy</a></li>
                                    <li><a class="dropdown-item" href="#" data-value="medium"><i class="fas fa-wave-square me-2 text-primary"></i>Medium</a></li>
                                    <li><a class="dropdown-item" href="#" data-value="hard"><i class="fas fa-mountain me-2 text-warning"></i>Hard</a></li>
                                    <li><a class="dropdown-item" href="#" data-value="expert"><i class="fas fa-bolt me-2 text-danger"></i>Expert</a></li>
                                </ul>
                            </div>
                            <input type="hidden" id="edit-exam-difficulty" required>
                            <div class="invalid-feedback" id="edit-difficulty-error">Please select a difficulty.</div>
                        </div>

                        <div class="col-12">
                            <label for="edit-exam-description" class="form-label">Description</label>
                            <textarea id="edit-exam-description" class="form-control" rows="2" maxlength="1000" placeholder="Short summary shown to students"></textarea>
                        </div>

                        <div class="col-12">
                            <label for="edit-exam-instructions" class="form-label">Instructions</label>
                            <textarea id="edit-exam-instructions" class="form-control" rows="3" maxlength="5000" placeholder="Detailed instructions shown before the exam"></textarea>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="row gy-3">
                        <div class="col-12">
                            <h6 class="text-primary mb-2"><i class="fas fa-sliders-h me-2"></i>Exam Settings</h6>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit-shuffle-questions">
                                <label class="form-check-label" for="edit-shuffle-questions">Shuffle Questions</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit-shuffle-options">
                                <label class="form-check-label" for="edit-shuffle-options">Shuffle Choices</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit-prevent-backtracking">
                                <label class="form-check-label" for="edit-prevent-backtracking">Prevent Backtracking</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit-show-results-after">
                                <label class="form-check-label" for="edit-show-results-after">Show Results After Submission</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit-show-correct-answers">
                                <label class="form-check-label" for="edit-show-correct-answers">Show Correct Answers</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit-allow-review">
                                <label class="form-check-label" for="edit-allow-review">Allow Review Screen</label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="row gy-3">
                        <div class="col-12">
                            <h6 class="text-primary mb-3"><i class="fas fa-shield-alt me-2"></i>Security</h6>
                        </div>
                        <div class="col-md-12">
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <strong><i class="fas fa-exclamation-triangle me-2"></i>Anti-Cheating</strong>
                                </div>
                                <div class="card-body">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="edit-disable-copy-paste">
                                        <label class="form-check-label" for="edit-disable-copy-paste">
                                            <strong>Disable Copy/Paste</strong>
                                        </label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="edit-fullscreen-mode">
                                        <label class="form-check-label" for="edit-fullscreen-mode">
                                            <strong>Fullscreen Mode</strong>
                                        </label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="edit-detect-tab-switch">
                                        <label class="form-check-label" for="edit-detect-tab-switch">
                                            <strong>Detect Tab Switching</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="edit-exam-save-btn">
                    <i class="fas fa-save me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
