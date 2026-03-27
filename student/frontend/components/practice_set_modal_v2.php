<!-- Enhanced Practice Set Creation/Edit Modal V2 -->
<div class="modal fade" id="practiceSetModalV2" tabindex="-1" aria-labelledby="practiceSetModalV2Label" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen-lg-down modal-xl">
        <div class="modal-content border-0 shadow-lg">
            <!-- Modal Header -->
            <div class="modal-header bg-gradient-success text-white border-0">
                <div class="d-flex align-items-center">
                    <div class="modal-icon me-3">
                        <i class="fas fa-layer-group fa-2x"></i>
                    </div>
                    <div>
                        <h4 class="modal-title mb-1" id="practiceSetModalV2Label">Create New Practice Set</h4>
                        <p class="mb-0 opacity-75 small">Build your personalized study collection</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-0">
                <!-- Progress Indicator -->
                <div class="progress-container bg-light border-bottom">
                    <div class="container-fluid py-2">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <small class="text-muted fw-medium">Progress:</small>
                            </div>
                            <div class="col">
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" id="modalProgressBar" role="progressbar" style="width: 20%"></div>
                                </div>
                            </div>
                            <div class="col-auto">
                                <small class="text-muted" id="modalProgressText">Step 1 of 3</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Container -->
                <div class="container-fluid py-4">
                    <!-- Step 1: Basic Information -->
                    <div class="step-container" id="step1Container">
                        <div class="row">
                            <div class="col-lg-8 mx-auto">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white border-bottom">
                                        <div class="d-flex align-items-center">
                                            <div class="step-number me-3">
                                                <span class="badge bg-success rounded-circle p-2">1</span>
                                            </div>
                                            <div>
                                                <h5 class="mb-1">Basic Information</h5>
                                                <p class="text-muted mb-0 small">Set up your practice set details</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body p-4">
                                        <div class="row g-4">
                                            <div class="col-12">
                                                <label for="setTitleV2" class="form-label fw-semibold">
                                                    <i class="fas fa-heading me-2 text-success"></i>Title *
                                                </label>
                                                <input type="text" class="form-control form-control-lg" id="setTitleV2" 
                                                       placeholder="Enter a descriptive title for your practice set..." 
                                                       maxlength="255" required>
                                                <div class="form-text">
                                                    <small class="text-muted">Choose a clear, memorable title</small>
                                                    <small class="text-end text-muted float-end" id="titleCounter">0/255</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label for="setDescriptionV2" class="form-label fw-semibold">
                                                    <i class="fas fa-align-left me-2 text-success"></i>Description
                                                </label>
                                                <textarea class="form-control" id="setDescriptionV2" rows="3" 
                                                          placeholder="Describe what this practice set covers..." 
                                                          maxlength="5000"></textarea>
                                                <div class="form-text">
                                                    <small class="text-muted">Optional: Add context about your study material</small>
                                                    <small class="text-end text-muted float-end" id="descCounter">0/5000</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="setCategoryV2" class="form-label fw-semibold">
                                                    <i class="fas fa-folder me-2 text-success"></i>Category
                                                </label>
                                                <div class="dropdown w-100" id="categoryDropdownV2">
                                                    <button class="btn btn-outline-success w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <span id="categoryDropdownLabel">Select a category...</span>
                                                        <i class="fas fa-chevron-down"></i>
                                                    </button>
                                                    <div class="dropdown-menu p-2 w-100" style="max-height:300px; overflow:auto;">
                                                        <div class="list-group list-group-flush" id="modalCategoryListV2" style="--bs-list-group-active-bg: var(--bs-success); --bs-list-group-active-border-color: var(--bs-success);"></div>
                                                    </div>
                                                </div>
                                                <select class="form-select d-none" id="setCategoryV2">
                                                    <option value="">Select a category...</option>
                                                </select>
                                                <div class="form-text">
                                                    <small class="text-muted">Organize your sets by subject</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="quizModeV2" class="form-label fw-semibold">
                                                    <i class="fas fa-gamepad me-2 text-success"></i>Quiz Mode
                                                </label>
                                                <select class="form-select" id="quizModeV2">
                                                    <option value="flashcards">Flashcards</option>
                                                    <option value="multiple_choice">Multiple Choice</option>
                                                    <option value="true_false">True/False</option>
                                                    <option value="short_answer">Short Answer</option>
                                                </select>
                                                <div class="form-text">
                                                    <small class="text-muted">Choose your preferred study method</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label for="setTagsV2" class="form-label fw-semibold">
                                                    <i class="fas fa-tags me-2 text-success"></i>Tags
                                                </label>
                                                <input type="text" class="form-control" id="setTagsV2" 
                                                       placeholder="Enter tags separated by commas (e.g., math, algebra, equations)">
                                                <div class="form-text">
                                                    <small class="text-muted">Add keywords to help find this set later</small>
                                                </div>
                                                <div class="mt-2" id="tagsPreview"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Add Terms -->
                    <div class="step-container d-none" id="step2Container">
                        <div class="row">
                            <div class="col-12">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white border-bottom">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center">
                                                <div class="step-number me-3">
                                                    <span class="badge bg-success rounded-circle p-2">2</span>
                                                </div>
                                                <div>
                                                    <h5 class="mb-1">Add Terms & Definitions</h5>
                                                    <p class="text-muted mb-0 small">Build your study content</p>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-outline-success btn-sm" id="importTermsBtn">
                                                    <i class="fas fa-file-import me-1"></i>Import
                                                </button>
                                                <button type="button" class="btn btn-success btn-sm" id="addTermBtnV2">
                                                    <i class="fas fa-plus me-1"></i>Add Term
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body p-0">
                                        <!-- Terms Container -->
                                        <div class="terms-container" id="termsContainerV2">
                                            <!-- Empty State -->
                                            <div class="empty-terms-state text-center py-5" id="emptyTermsStateV2">
                                                <div class="mb-3">
                                                    <i class="fas fa-layer-group fa-3x text-muted opacity-50"></i>
                                                </div>
                                                <h5 class="text-muted">No terms added yet</h5>
                                                <p class="text-muted mb-3">Start building your practice set by adding your first term</p>
                                                <button type="button" class="btn btn-success" onclick="document.getElementById('addTermBtnV2').click()">
                                                    <i class="fas fa-plus me-2"></i>Add Your First Term
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Timing & Options -->
                    <div class="step-container d-none" id="step3Container">
                        <div class="row">
                            <div class="col-lg-8 mx-auto">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white border-bottom">
                                        <div class="d-flex align-items-center">
                                            <div class="step-number me-3">
                                                <span class="badge bg-success rounded-circle p-2">3</span>
                                            </div>
                                            <div>
                                                <h5 class="mb-1">Timing & Quiz Options</h5>
                                                <p class="text-muted mb-0 small">Configure timers and study preferences</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body p-4">
                                        <div class="row g-4">
                                            <div class="col-12">
                                                <label class="form-label fw-semibold d-flex align-items-center gap-2" data-bs-toggle="tooltip" data-bs-placement="top" title="Configure how long learners have to complete the practice session.">
                                                    <i class="fas fa-stopwatch text-success"></i>
                                                    Time Limits
                                                </label>
                                                <div class="row g-3" id="timeLimitInputsV2">
                                                    <div class="col-md-6">
                                                        <div class="card border rounded-3 h-100">
                                                            <div class="card-body">
                                                                <div class="form-check form-switch mb-3" data-bs-toggle="tooltip" data-bs-placement="top" title="Turn on to enforce a timer for the overall session length.">
                                                                    <input class="form-check-input" type="checkbox" id="totalTimeEnabledV2" checked>
                                                                    <label class="form-check-label fw-semibold" for="totalTimeEnabledV2">
                                                                        Total Time Limit
                                                                    </label>
                                                                </div>
                                                                <div class="row g-3 align-items-end" id="totalTimeControlsV2">
                                                                    <div class="col-sm-6">
                                                                        <label for="totalTimeValueV2" class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Enter how long the entire practice session should last.">Time Value</label>
                                                                        <input type="number" class="form-control" id="totalTimeValueV2" min="1" max="3600" value="10" data-bs-toggle="tooltip" data-bs-placement="top" title="Set the total session duration between 1 and 3600 units.">
                                                                    </div>
                                                                    <div class="col-sm-6">
                                                                        <label for="totalTimeUnitV2" class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Choose whether the total time is counted in seconds or minutes.">Units</label>
                                                                        <select class="form-select" id="totalTimeUnitV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Switch between seconds and minutes for the overall timer.">
                                                                            <option value="seconds">Seconds</option>
                                                                            <option value="minutes" selected>Minutes</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="card border rounded-3 h-100">
                                                            <div class="card-body">
                                                                <div class="form-check form-switch mb-3" data-bs-toggle="tooltip" data-bs-placement="top" title="Enable to give each question its own countdown.">
                                                                    <input class="form-check-input" type="checkbox" id="perQuestionEnabledV2">
                                                                    <label class="form-check-label fw-semibold" for="perQuestionEnabledV2">
                                                                        Per Question Limit
                                                                    </label>
                                                                </div>
                                                                <div class="row g-3 align-items-end" id="perQuestionControlsV2">
                                                                    <div class="col-sm-6">
                                                                        <label for="perQuestionValueV2" class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Enter how long each question should stay available before auto-advancing.">Time Value</label>
                                                                        <input type="number" class="form-control" id="perQuestionValueV2" min="1" max="3600" value="60" disabled data-bs-toggle="tooltip" data-bs-placement="top" title="Set a per-question limit between 1 and 3600 units.">
                                                                    </div>
                                                                    <div class="col-sm-6">
                                                                        <label for="perQuestionUnitV2" class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Choose the unit for the per-question timer.">Units</label>
                                                                        <select class="form-select" id="perQuestionUnitV2" disabled data-bs-toggle="tooltip" data-bs-placement="top" title="Switch between seconds and minutes for each question.">
                                                                            <option value="seconds" selected>Seconds</option>
                                                                            <option value="minutes">Minutes</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 d-flex align-items-center">
                                                        <div class="form-check mt-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Display the countdown timer to learners during practice.">
                                                            <input class="form-check-input" type="checkbox" id="showTimerV2">
                                                            <label class="form-check-label" for="showTimerV2">
                                                                Show timer during practice
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold d-flex align-items-center gap-2" data-bs-toggle="tooltip" data-bs-placement="top" title="Fine-tune study behaviour with optional quiz enhancements.">
                                                    <i class="fas fa-sliders-h text-success"></i>
                                                    Quiz Options
                                                </label>
                                                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3" id="quizOptionsV2">
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="shuffleQuestionsV2" checked>
                                                        <label class="btn btn-outline-success w-100 quiz-option-btn" for="shuffleQuestionsV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Randomize the order of questions each run.">
                                                            <i class="fas fa-random me-2"></i><span class="small">Shuffle questions</span>
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="shuffleChoicesV2" checked>
                                                        <label class="btn btn-outline-success w-100 quiz-option-btn" for="shuffleChoicesV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Shuffle the order of multiple-choice answers.">
                                                            <i class="fas fa-shuffle me-2"></i>Shuffle choices
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="enableBacktrackingV2">
                                                        <label class="btn btn-outline-primary w-100 quiz-option-btn" for="enableBacktrackingV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Allow learners to revisit previous questions.">
                                                            <i class="fas fa-arrow-left me-2"></i>Backtracking
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="instantCheckV2" checked>
                                                        <label class="btn btn-outline-warning w-100 quiz-option-btn" for="instantCheckV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Show correctness immediately after answering.">
                                                            <i class="fas fa-bolt me-2"></i>Instant check
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="focusModeV2">
                                                        <label class="btn btn-outline-info w-100 quiz-option-btn" for="focusModeV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Hide extra UI chrome to reduce distractions.">
                                                            <i class="fas fa-eye me-2"></i>Focus mode
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="showHintsV2">
                                                        <label class="btn btn-outline-secondary w-100 quiz-option-btn" for="showHintsV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Reveal hints when they are available.">
                                                            <i class="fas fa-lightbulb me-2"></i>Show hints
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="caseSensitiveV2">
                                                        <label class="btn btn-outline-danger w-100 quiz-option-btn" for="caseSensitiveV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Require exact uppercase/lowercase matches in typed answers.">
                                                            <i class="fas fa-font me-2"></i>Case sensitive
                                                        </label>
                                                    </div>
                                                    <div class="col">
                                                        <input type="checkbox" class="btn-check" id="autoAdvanceV2">
                                                        <label class="btn btn-outline-success w-100 quiz-option-btn" for="autoAdvanceV2" data-bs-toggle="tooltip" data-bs-placement="top" title="Move to the next card automatically once answered.">
                                                            <i class="fas fa-forward me-2"></i>Auto advance
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Review & Save -->
                    <div class="step-container d-none" id="step4Container">
                        <div class="row">
                            <div class="col-lg-8 mx-auto">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white border-bottom">
                                        <div class="d-flex align-items-center">
                                            <div class="step-number me-3">
                                                <span class="badge bg-success rounded-circle p-2">4</span>
                                            </div>
                                            <div>
                                                <h5 class="mb-1">Review & Save</h5>
                                                <p class="text-muted mb-0 small">Confirm your practice set details</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body p-4">
                                        <div class="review-summary" id="reviewSummary">
                                            <!-- Summary will be populated by JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-light border-top">
                <div class="d-flex justify-content-between w-100">
                    <div>
                        <button type="button" class="btn btn-outline-secondary" id="prevStepBtn" disabled>
                            <i class="fas fa-arrow-left me-2"></i>Previous
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="button" class="btn btn-success" id="nextStepBtn">
                            Next<i class="fas fa-arrow-right ms-2"></i>
                        </button>
                        <button type="button" class="btn btn-success d-none" id="saveSetBtnV2">
                            <i class="fas fa-save me-2"></i>Save Practice Set
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Terms Modal -->
<div class="modal fade" id="importTermsModalV2" tabindex="-1" aria-labelledby="importTermsModalV2Label" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importTermsModalV2Label">
                    <i class="fas fa-file-import me-2"></i>Import Terms
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Import Format:</strong> Enter one term per line in the format "Term: Definition" or paste from a spreadsheet.
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="importTextAreaV2" class="form-label fw-semibold">Paste your terms here:</label>
                        <textarea class="form-control" id="importTextAreaV2" rows="10" 
                                  placeholder="Example:&#10;Photosynthesis: The process by which plants make food from sunlight&#10;Mitosis: Cell division that produces two identical cells&#10;DNA: Deoxyribonucleic acid, carries genetic information"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="importSeparatorV2" class="form-label">Separator:</label>
                                <select class="form-select" id="importSeparatorV2">
                                    <option value=":">Colon (:)</option>
                                    <option value="|">Pipe (|)</option>
                                    <option value="-">Dash (-)</option>
                                    <option value="tab">Tab</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Preview:</label>
                                <div class="border rounded p-2 bg-light">
                                    <small class="text-muted" id="importPreviewV2">Enter text above to see preview</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmImportBtnV2">
                    <i class="fas fa-check me-2"></i>Import Terms
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Enhanced Modal Styles */
.bg-gradient-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
}

.step-container {
    min-height: 400px;
}

.step-number .badge {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    font-weight: 600;
}

.terms-container {
    max-height: 500px;
    overflow-y: auto;
}

.term-card-v2 {
    border: 1px solid #e9ecef;
    border-radius: 0.5rem;
    margin-bottom: 1rem;
    background: #fff;
    transition: all 0.2s ease;
}

.term-card-v2:hover {
    border-color: #28a745;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.1);
}

.term-card-v2 .card-header {
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    padding: 0.75rem 1rem;
}

.term-number-v2 {
    background: #28a745;
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
}

.drag-handle-v2 {
    cursor: grab;
    color: #6c757d;
}

.drag-handle-v2:active {
    cursor: grabbing;
}

.form-control:focus, .form-select:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.tag-badge {
    background: #28a745;
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 1rem;
    font-size: 0.75rem;
    margin: 0.125rem;
    display: inline-block;
}

.progress-container {
    position: sticky;
    top: 0;
    z-index: 1020;
}

.review-item {
    border-left: 4px solid #28a745;
    background: #f8f9fa;
    padding: 1rem;
    margin-bottom: 1rem;
    border-radius: 0.5rem;
}

.validation-error {
    border-color: #dc3545 !important;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
}

.validation-success {
    border-color: #198754 !important;
    box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25) !important;
}

@media (max-width: 768px) {
    .modal-dialog {
        margin: 0;
        height: 100vh;
    }
    
    .modal-content {
        height: 100vh;
        border-radius: 0;
    }
    
    .terms-container {
        max-height: 300px;
    }
}
</style>
<style>
#modalCategoryListV2 .list-group-item{border:none;border-radius:8px;transition:all .15s ease;padding:.5rem .75rem}
#modalCategoryListV2 .list-group-item:hover{background:#f1f5f9;transform:translateX(4px)}
#modalCategoryListV2 .list-group-item.active{background:linear-gradient(135deg,#10b981,#059669)!important;border-color:transparent!important;color:#fff}
#modalCategoryListV2 .list-group-item .icon{width:24px;height:24px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;margin-right:.5rem}
#modalCategoryListV2 .list-group-item .icon.bg-success{background:#10b981;color:#fff}
#modalCategoryListV2 .list-group-item .icon.bg-muted{background:#e9ecef;color:#6c757d}
</style>
