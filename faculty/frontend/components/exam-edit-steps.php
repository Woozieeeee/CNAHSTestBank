
<!-- Edit Exam Steps Component -->
<style>
/* Scoped CSS for Edit Modal */
#modal-edit-exam-steps .exam-steps-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

#modal-edit-exam-steps .exam-step {
    position: relative;
    cursor: pointer;
    transition: all 0.3s;
}

#modal-edit-exam-steps .exam-step .step-icon {
    width: 50px;
    height: 50px;
    margin: 0 auto 10px;
    border-radius: 50%;
    background: #dee2e6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: #6c757d;
    transition: all 0.3s;
}

#modal-edit-exam-steps .exam-step.active .step-icon {
    background: linear-gradient(135deg, #ffc107, #ff9800); /* Warning/Edit colors */
    color: white;
    transform: scale(1.1);
}

#modal-edit-exam-steps .exam-step.completed .step-icon {
    background: #ffc107;
    color: white;
}

#modal-edit-exam-steps .exam-step .step-label {
    font-size: 13px;
    font-weight: 500;
    color: #6c757d;
}

#modal-edit-exam-steps .exam-step.active .step-label {
    color: #ff9800;
    font-weight: 600;
}

#modal-edit-exam-steps .exam-step.completed .step-label {
    color: #ff9800;
}

#modal-edit-exam-steps .exam-step-content {
    min-height: 400px;
    /* Active state management */
    display: none;
    opacity: 0;
    transition: opacity 0.3s ease-in-out;
}

#modal-edit-exam-steps .exam-step-content.active {
    display: block;
    opacity: 1;
}

/* Datepicker styles adaptation */
#modal-edit-exam-steps .datetime-card {
    border-radius: 1rem;
    border: 1px solid #e0e5f2;
    background: #fff;
    padding: 1.25rem;
}

#modal-edit-exam-steps .inline-calendar {
    margin-top: 1rem;
    border: 1px solid #eceffd;
    border-radius: 1rem;
    padding: 0.85rem;
    background: #fdfdff;
}

#modal-edit-exam-steps .inline-calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

#modal-edit-exam-steps .inline-calendar-nav {
    background: none;
    border: 1px solid #dfe3f3;
    border-radius: 999px;
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #ff9800;
    transition: all 0.2s ease;
}

#modal-edit-exam-steps .inline-calendar-nav:hover {
    background: #ff9800;
    color: #fff;
}

#modal-edit-exam-steps .inline-calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 0.35rem;
    text-align: center;
}

#modal-edit-exam-steps .inline-calendar-day {
    border: none;
    background: #fff;
    border-radius: 0.75rem;
    padding: 0.35rem 0;
    font-weight: 600;
    color: #ff9800;
    box-shadow: 0 2px 6px rgba(255, 152, 0, 0.08);
}

#modal-edit-exam-steps .inline-calendar-day.is-selected {
    background: linear-gradient(135deg, #ffc107, #ff9800);
    color: #fff;
}

/* Question Bank Scroll */
.qb-scroll-container {
    height: 600px;
    overflow-y: auto;
}
.qb-scroll-container thead th {
    position: sticky;
    top: 0;
    z-index: 10;
    background-color: #f8f9fa;
}

/* Large screen width override */
@media (min-width: 1200px) {
    #modal-edit-exam-steps .modal-dialog {
        max-width: 1680px;
    }
}
</style>

<!-- Edit Exam Modal -->
<div class="modal fade" id="modal-edit-exam-steps" tabindex="-1" aria-labelledby="modal-edit-exam-label" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #ffc107, #ff9800); color: white;">
                <div class="d-flex align-items-center gap-3">
                    <h5 class="modal-title mb-1" id="modal-edit-exam-label">
                        <i class="fas fa-edit me-2"></i><span id="edit-modal-title-text">Edit Exam</span>
                    </h5>
                    <small class="opacity-75" id="edit-modal-subtitle">Modify exam details</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-0">
                <!-- Progress Steps -->
                <div class="exam-steps-header border-bottom">
                    <div class="container-fluid py-3">
                        <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3">
                            <div class="col text-center exam-step active" data-step="1">
                                <div class="step-icon"><i class="fas fa-question-circle"></i></div>
                                <div class="step-label">Questions</div>
                            </div>
                            <div class="col text-center exam-step" data-step="2">
                                <div class="step-icon"><i class="fas fa-cog"></i></div>
                                <div class="step-label">Settings</div>
                            </div>
                            <div class="col text-center exam-step" data-step="3">
                                <div class="step-icon"><i class="fas fa-shield-alt"></i></div>
                                <div class="step-label">Security</div>
                            </div>
                            <div class="col text-center exam-step" data-step="4">
                                <div class="step-icon"><i class="fas fa-info-circle"></i></div>
                                <div class="step-label">Basic Info</div>
                            </div>
                            <div class="col text-center exam-step" data-step="5">
                                <div class="step-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="step-label">Review</div>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="edit-exam-form" class="p-4">
                    <!-- Step 1: Questions -->
                    <div class="exam-step-content active" data-step="1">
                        <div class="mb-3">
                            <h6 class="text-primary mb-0"><i class="fas fa-question-circle me-2"></i>Questions &amp; Answers</h6>
                            <small class="text-muted">Modify questions. Changes here update the exam immediately upon saving.</small>
                        </div>

                        <!-- Faculty Subject Auto-Detection -->
                        <div class="alert alert-info mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Subject:</strong> <span id="edit-faculty-subject-display" class="fw-bold text-primary">Loading...</span>
                        </div>

                        <div class="row g-4">
                            <!-- Selected Questions Column -->
                            <div class="col-lg-7">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><i class="fas fa-list-ol me-2"></i>Selected Questions</strong>
                                        </div>
                                        <span class="badge bg-warning text-dark" id="edit-selected-question-count">0</span>
                                    </div>
                                    <div class="card-body p-2 bg-light">
                                        <div id="edit-selected-questions-list" class="list-group min-vh-50" style="max-height: 600px; overflow-y: auto;">
                                            <div class="text-center text-muted p-4" id="edit-selected-empty-state">
                                                <i class="fas fa-layer-group fa-2x mb-2"></i>
                                                <div>No questions selected yet.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Pagination Toolbar for Selected Questions -->
                                    <div class="card-footer p-2">
                                        <div class="pagination-toolbar d-flex justify-content-between align-items-center" id="edit-selected-pagination-container" style="display: none;">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="d-flex align-items-center gap-2 border-end pe-3">
                                                    <span class="text-muted small">Points:</span>
                                                    <strong id="edit-selected-total-points">0</strong>
                                                </div>
                                                <div class="pagination-toolbar__info text-muted small" id="edit-selected-page-info">0 - 0 of 0</div>
                                            </div>
                                            
                                            <div class="pagination-toolbar__nav" id="edit-selected-pagination-nav">
                                                <button type="button" class="pagination-button btn-sm" id="edit-selected-prev-page">
                                                    <i class="fas fa-angle-left"></i>
                                                </button>
                                                <div class="pagination-pages mx-2" id="edit-selected-pagination-pages"></div>
                                                <button type="button" class="pagination-button btn-sm" id="edit-selected-next-page">
                                                    <i class="fas fa-angle-right"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="pagination-toolbar__page-size">
                                                <select class="form-select form-select-sm" id="edit-selected-items-per-page">
                                                    <option value="10">10 / page</option>
                                                    <option value="20">20 / page</option>
                                                    <option value="30">30 / page</option>
                                                    <option value="50">50 / page</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Question Source Column -->
                            <div class="col-lg-5">
                                <ul class="nav nav-pills" id="edit-question-tab-nav" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="edit-tab-question-bank" data-bs-toggle="pill" data-bs-target="#edit-question-bank-panel" type="button" role="tab">
                                            <i class="fas fa-database me-1"></i> Bank <span class="badge bg-secondary ms-1" id="edit-qb-header-count">0</span>
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="edit-tab-custom-question" data-bs-toggle="pill" data-bs-target="#edit-custom-question-panel" type="button" role="tab">
                                            <i class="fas fa-edit me-1"></i> Custom
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="edit-tab-question-generator" data-bs-toggle="pill" data-bs-target="#edit-question-generator-panel" type="button" role="tab">
                                            <i class="fas fa-magic me-1"></i> AI
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content border rounded-bottom shadow-sm p-3 bg-white" id="edit-question-tab-content">
                                    <!-- Question Bank Panel -->
                                    <div class="tab-pane fade show active" id="edit-question-bank-panel" role="tabpanel">
                                        <div class="d-flex flex-nowrap align-items-center gap-2 mb-2">
                                            <div class="flex-grow-1">
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                    <input type="text" class="form-control" id="edit-question-bank-search" placeholder="Search...">
                                                </div>
                                            </div>
                                            <button class="btn btn-warning btn-sm text-nowrap" id="edit-inline-auto-generate-toggle">
                                                <i class="fas fa-magic me-1"></i>Auto
                                            </button>
                                            <button class="btn btn-outline-secondary btn-sm" id="edit-question-bank-refresh">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </div>

                                        <!-- Inline Auto Gen Panel -->
                                        <div class="collapse" id="edit-inline-auto-generate-panel">
                                            <div class="card card-body bg-light border p-2 mb-3">
                                                <div class="d-flex flex-wrap align-items-center gap-2 justify-content-end">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <select class="form-select form-select-sm" id="edit-inline-auto-difficulty" style="width: 140px;">
                                                            <option value="">Diff: Any</option>
                                                            <option value="easy">Diff: Easy</option>
                                                            <option value="medium">Diff: Medium</option>
                                                            <option value="hard">Diff: Hard</option>
                                                            <option value="expert">Diff: Expert</option>
                                                        </select>
                                                        <div class="input-group input-group-sm" style="width: 110px;">
                                                            <span class="input-group-text">Count</span>
                                                            <input type="number" class="form-control px-1 text-center" id="edit-inline-auto-count" min="1" max="50" value="5">
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn btn-warning btn-sm text-nowrap" id="edit-inline-auto-generate-btn">
                                                        <i class="fas fa-plus me-1"></i>Add
                                                    </button>
                                                </div>
                                                <div id="edit-generator-loading-inline" class="d-none mt-2 small text-muted text-center">
                                                    <i class="fas fa-spinner fa-spin me-2"></i>Generating...
                                                </div>
                                                <div id="edit-generator-error-inline" class="alert alert-danger py-1 px-2 d-none mt-2 small mb-0 text-center"></div>
                                            </div>
                                        </div>

                                        <div class="table-responsive border rounded position-relative qb-scroll-container">
                                            <div class="loading-overlay d-none" id="edit-question-bank-loading">
                                                <div class="spinner-border text-warning" role="status"></div>
                                                <span class="mt-2 fw-semibold">Loading...</span>
                                            </div>
                                            <table class="table align-middle mb-0 table-sm small">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th style="width: 5%"></th>
                                                        <th>Question</th>
                                                        <th style="width: 10%">Diff</th>
                                                        <th style="width: 50px;">Pts</th>
                                                        <th style="width: 120px;">Act</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="edit-question-bank-table-body">
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted py-4">Search to load.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <!-- Question Bank Pagination -->
                                        <div class="d-flex justify-content-between align-items-center mt-2 p-2 bg-light rounded border">
                                            <div class="small text-muted" id="edit-modal-pagination-info">0 - 0 of 0</div>
                                            
                                            <div class="pagination-toolbar__nav" id="edit-modal-pagination-nav">
                                                <button type="button" class="btn btn-sm btn-outline-secondary" data-action="prev" disabled>
                                                    <i class="fas fa-chevron-left"></i>
                                                </button>
                                                <span class="mx-2" id="edit-modal-pagination-pages"></span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" data-action="next" disabled>
                                                    <i class="fas fa-chevron-right"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="d-none">
                                                <select class="form-select form-select-sm" id="edit-modal-items-per-page" style="width: auto;">
                                                    <option value="10">10</option>
                                                    <option value="20">20</option>
                                                    <option value="30">30</option>
                                                    <option value="50">50</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Custom Question Panel -->
                                    <div class="tab-pane fade" id="edit-custom-question-panel" role="tabpanel">
                                        <form id="edit-custom-question-form">
                                            <div class="mb-3">
                                                <label class="form-label">Question Stem <span class="text-danger">*</span></label>
                                                <textarea class="form-control" id="edit-custom-question-text" rows="3" placeholder="Enter question" required></textarea>
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-md-12">
                                                    <label class="form-label">Points</label>
                                                    <input type="number" class="form-control" id="edit-custom-question-points" min="0.5" max="100" step="0.5" value="1">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Explanation</label>
                                                <textarea class="form-control" id="edit-custom-question-explanation" rows="2" placeholder="Rationale (optional)"></textarea>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Choices <span class="text-danger">*</span></label>
                                                <small class="text-muted d-block">Min 2 choices.</small>
                                            </div>
                                            <div id="edit-custom-option-list" class="vstack gap-2">
                                                <!-- Options via JS -->
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 gap-2">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="edit-add-option-row">
                                                    <i class="fas fa-plus me-1"></i>Add Option
                                                </button>
                                                <button type="button" class="btn btn-warning btn-sm" id="edit-add-custom-question-btn">
                                                    <i class="fas fa-check me-1"></i>Add Question
                                                </button>
                                            </div>
                                        </form>
                                    </div>

                                    <!-- AI Generator Panel -->
                                    <div class="tab-pane fade" id="edit-question-generator-panel" role="tabpanel">
                                        <div class="card border-warning">
                                            <div class="card-header bg-warning text-dark">
                                                <h6 class="mb-0"><i class="fas fa-magic me-2"></i>AI Generator</h6>
                                            </div>
                                            <div class="card-body text-center py-5">
                                                <div class="mb-4">
                                                    <i class="fas fa-magic fa-3x text-warning mb-3"></i>
                                                    <h5 class="text-warning">Generate with AI</h5>
                                                    <p class="text-muted">Use AI to generate questions for your exam.</p>
                                                </div>
                                                <button type="button" class="btn btn-warning btn-lg" data-bs-toggle="modal" data-bs-target="#edit-question-generator-modal">
                                                    Open Generator
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Settings -->
                    <div class="exam-step-content" data-step="2">
                        <h6 class="text-warning mb-3"><i class="fas fa-cog me-2"></i>Exam Settings</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light"><strong>Question Behavior</strong></div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="edit-shuffle-questions">
                                            <label class="form-check-label" for="edit-shuffle-questions">Shuffle Questions</label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="edit-shuffle-options">
                                            <label class="form-check-label" for="edit-shuffle-options">Shuffle Options</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="edit-prevent-backtracking">
                                            <label class="form-check-label" for="edit-prevent-backtracking">Prevent Backtracking</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light"><strong>Results & Feedback</strong></div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="edit-show-results-after" checked>
                                            <label class="form-check-label" for="edit-show-results-after">Show Results After</label>
                                            <input type="datetime-local" class="form-control mt-2" id="edit-results-available-at">
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="edit-show-correct-answers">
                                            <label class="form-check-label" for="edit-show-correct-answers">Show Correct Answers</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="edit-allow-review">
                                            <label class="form-check-label" for="edit-allow-review">Allow Review</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Security -->
                    <div class="exam-step-content" data-step="3">
                        <h6 class="text-warning mb-3"><i class="fas fa-shield-alt me-2"></i>Security</h6>
                        <div class="card mb-3">
                            <div class="card-header bg-light"><strong>Anti-Cheating</strong></div>
                            <div class="card-body">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="edit-disable-copy-paste" checked>
                                    <label class="form-check-label" for="edit-disable-copy-paste">Disable Copy/Paste</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="edit-fullscreen-mode" checked>
                                    <label class="form-check-label" for="edit-fullscreen-mode">Fullscreen Mode</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="edit-detect-tab-switch" checked>
                                    <label class="form-check-label" for="edit-detect-tab-switch">Detect Tab Switching</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="edit-require-webcam">
                                    <label class="form-check-label" for="edit-require-webcam">Require Webcam</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Basic Info -->
                    <div class="exam-step-content" data-step="4">
                        <h6 class="text-warning mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="edit-exam-title" class="form-label required">Exam Title</label>
                                <input type="text" class="form-control" id="edit-exam-title" required maxlength="255">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit-exam-code" class="form-label">Exam Code</label>
                                <input type="text" class="form-control" id="edit-exam-code" readonly>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="edit-exam-section" class="form-label required">Section</label>
                                <select class="form-select" id="edit-exam-section" required disabled>
                                    <option value="">Select Section</option>
                                </select>
                                <input type="hidden" id="edit-exam-section-id">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit-exam-difficulty" class="form-label required">Difficulty</label>
                                <select class="form-select" id="edit-exam-difficulty">
                                    <option value="easy">Easy</option>
                                    <option value="medium">Medium</option>
                                    <option value="hard">Hard</option>
                                    <option value="expert">Expert</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit-required-pass-rate" class="form-label required">Pass Rate (%)</label>
                                <input type="number" class="form-control" id="edit-required-pass-rate" min="0" max="100" value="70">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit-exam-description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit-exam-description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit-exam-instructions" class="form-label">Instructions</label>
                            <textarea class="form-control" id="edit-exam-instructions" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="datetime-card">
                                    <h6>Start Date</h6>
                                    <input type="date" class="form-control mb-2" id="edit-exam-date-picker">
                                    <input type="hidden" id="edit-exam-date">
                                    <div class="inline-calendar" id="edit-inline-calendar">
                                        <div class="inline-calendar-header">
                                            <button type="button" class="inline-calendar-nav" id="edit-inline-calendar-prev"><i class="fas fa-chevron-left"></i></button>
                                            <div class="inline-calendar-month" id="edit-inline-calendar-label">Loading...</div>
                                            <button type="button" class="inline-calendar-nav" id="edit-inline-calendar-next"><i class="fas fa-chevron-right"></i></button>
                                        </div>
                                        <div class="inline-calendar-weekdays">
                                            <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                                        </div>
                                        <div class="inline-calendar-grid" id="edit-inline-calendar-grid"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="datetime-card">
                                    <h6>Start Time</h6>
                                    <div class="input-group mb-3">
                                        <input type="time" class="form-control" id="edit-exam-time-picker">
                                    </div>
                                    <h6>Duration (min)</h6>
                                    <input type="number" class="form-control mb-3" id="edit-exam-duration" value="60">
                                    <h6>Timer per Question (sec)</h6>
                                    <input type="number" class="form-control" id="edit-question-timer" value="0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: Review -->
                    <div class="exam-step-content" data-step="5">
                        <h6 class="text-warning mb-3"><i class="fas fa-check-circle me-2"></i>Review &amp; Update</h6>
                        <div class="alert alert-info">Review all details before updating the exam.</div>
                        <div class="card mb-3">
                            <div class="card-header bg-light"><strong>Summary</strong></div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Title:</strong> <span id="edit-review-title">-</span></p>
                                        <p><strong>Questions:</strong> <span id="edit-review-question-total">0</span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Start:</strong> <span id="edit-review-date">-</span></p>
                                        <p><strong>Duration:</strong> <span id="edit-review-duration">-</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer bg-light">
                <div class="me-auto">
                    <button type="button" class="btn btn-outline-secondary" id="edit-btn-save-draft">Save Draft</button>
                </div>
                <button type="button" class="btn btn-outline-secondary" id="edit-btn-prev-step">Previous</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="edit-btn-next-step">Next</button>
                <button type="button" class="btn btn-warning d-none" id="edit-btn-save">Update Exam</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Restore Draft Prompt -->
<div class="modal fade" id="edit-restoreDraftPromptModal" tabindex="-1" aria-labelledby="edit-restoreDraftPromptLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="edit-restoreDraftPromptLabel"><i class="fas fa-history me-2"></i>Unsaved Draft Found</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3">
                     <i class="fas fa-info-circle me-2"></i>We found an unsaved draft from a previous session.
                </div>
                
                <div class="d-flex align-items-center justify-content-between text-muted small mb-2">
                    <span id="edit-restore-summary"></span>
                    <span class="badge bg-secondary" id="editRestoreDraftStepBadge">Step 1</span>
                </div>

                <div class="card mb-3">
                    <div class="card-body bg-light" id="edit-restore-preview">
                        <!-- Filled by JS -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger" id="edit-restorePromptDiscardBtn">
                    <i class="fas fa-trash-alt me-1"></i>Discard & Start Fresh
                </button>
                <button type="button" class="btn btn-primary" id="edit-restorePromptRestoreBtn">
                    <i class="fas fa-undo-alt me-1"></i>Restore Draft
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Question Limit Modal -->
<div class="modal fade" id="edit-modal-question-limit" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Question Limit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="btn-group w-100 mb-3" role="group">
                    <input type="radio" class="btn-check" name="edit-question-limit" id="edit-limit-20" value="20" autocomplete="off">
                    <label class="btn btn-outline-warning" for="edit-limit-20">20</label>
                    <input type="radio" class="btn-check" name="edit-question-limit" id="edit-limit-30" value="30" autocomplete="off" checked>
                    <label class="btn btn-outline-warning" for="edit-limit-30">30</label>
                    <input type="radio" class="btn-check" name="edit-question-limit" id="edit-limit-40" value="40" autocomplete="off">
                    <label class="btn btn-outline-warning" for="edit-limit-40">40</label>
                    <input type="radio" class="btn-check" name="edit-question-limit" id="edit-limit-50" value="50" autocomplete="off">
                    <label class="btn btn-outline-warning" for="edit-limit-50">50</label>
                </div>
                <div class="input-group">
                    <div class="input-group-text">
                        <input class="form-check-input mt-0" type="radio" name="edit-question-limit" id="edit-limit-custom" value="custom">
                    </div>
                    <input type="number" class="form-control" id="edit-custom-limit-input" min="1" max="100" placeholder="Custom" disabled>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="edit-btn-confirm-limit">Continue</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Question Generator Modal -->
<div class="modal fade" id="edit-question-generator-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="fas fa-magic me-2"></i>Generate Questions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Subject</label>
                        <select class="form-select" id="edit-generator-subject">
                            <option value="">Select Subject</option>
                            <option value="nursing">Nursing</option>
                            <!-- Options should be populated dynamically if possible, or keep static common ones -->
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Count</label>
                        <input type="number" class="form-control" id="edit-generator-count" value="5" min="1" max="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Context</label>
                        <input type="text" class="form-control" id="edit-generator-exam-title" placeholder="Context topic">
                    </div>
                </div>
                <div id="edit-generator-loading" class="d-none text-center py-4">
                    <div class="spinner-border text-warning" role="status"></div>
                </div>
                <div id="edit-generator-error" class="alert alert-danger d-none mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="edit-generate-questions-btn">Generate</button>
                <button type="button" class="btn btn-success d-none" id="edit-add-generated-questions-btn">Add to Exam</button>
            </div>
        </div>
    </div>
</div>
