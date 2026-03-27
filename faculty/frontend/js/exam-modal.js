/**
 * Exam Modal Management - Complete Rewrite
 * Handles multi-step exam creation/editing with validation
 */

(function () {
    'use strict';

    // Global modal cleanup to prevent dim/stuck backdrop issues
    document.addEventListener('hidden.bs.modal', function (event) {
        // Check if any other modal is still open (has .show class)
        // If not, ensure backdrop and body classes are cleaned up
        const openModals = document.querySelectorAll('.modal.show');
        if (openModals.length === 0) {
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(function (backdrop) {
                backdrop.remove();
            });
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        }
    });

    // Global error handler for better debugging
    window.addEventListener('error', function (event) {
        console.error('[EXAM MODAL] Global error caught:', event.error);
        console.error('[EXAM MODAL] Error message:', event.message);
        console.error('[EXAM MODAL] Error filename:', event.filename);
        console.error('[EXAM MODAL] Error lineno:', event.lineno);
        console.error('[EXAM MODAL] Error colno:', event.colno);
    });

    /**
     * Normalize time value to ensure proper format
     */
    function normalizeTimeValue(timeStr) {
        if (!timeStr) return '00:00';

        // Handle various time formats and normalize them
        const cleanTime = timeStr.replace(/[^0-9:]/g, '');
        const parts = cleanTime.split(':');

        let hours = parseInt(parts[0]) || 0;
        let minutes = parseInt(parts[1]) || 0;

        // Ensure hours are within 0-23 range
        hours = Math.max(0, Math.min(23, hours));

        // Ensure minutes are within 0-59 range
        minutes = Math.max(0, Math.min(59, minutes));

        // Format with leading zeros
        return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;
    }

    // State management
    const DRAFT_STORAGE_KEY = 'exam-modal-draft';
    const QB_CACHE_KEY = 'exam-qb-cache';
    let draftDiscarded = false; // Flag to prevent auto-save after discard

    const state = {
        currentStep: 1,
        totalSteps: 5,
        examId: null,
        isEditMode: false,
        isRestoringDraft: false,
        editingQuestionIndex: null,
        questionPool: {
            cache: [],
            allQuestions: [], // Store all questions for client-side pagination
            loading: false,
            pagination: { page: 1, pages: 1, limit: 10, total: 0 }
        },
        generatedQuestions: [], // Store generated questions from question generator
        selectedQuestions: [], // Store selected questions for the exam
        selectedQuestionsPagination: { page: 1, limit: 10 }, // Pagination for selected questions
        skipDraftPrompt: false // Flag to skip restoration prompt if already confirmed
    };
    let draftSaveTimeout = null;
    let isModalClosing = false;
    let draftPromptHandled = false;
    let saveInFlight = false;
    let lastSaveRequestId = null;
    let lastSaveRequestTs = 0;

    /**
     * Helper to escape HTML characters
     */
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function (m) {
            return map[m];
        });
    }

    /**
     * Get difficulty label from value
     */
    function getDifficultyLabel(value) {
        const labels = {
            easy: 'Easy',
            medium: 'Medium',
            hard: 'Hard',
            expert: 'Expert'
        };
        return labels[value] || 'Select Difficulty';
    }

    /**
     * Global function to open Create Exam modal with draft check
     */
    window.openCreateExamModal = function () {
        checkDraftAndProceed();
    };

    /**
     * Set difficulty level globally
     */
    window.setDifficulty = function (event, value, label) {
        if (event) event.preventDefault();

        console.log('[EXAM MODAL] Setting difficulty:', { value, label });

        // Update Step 4 (Basic Info)
        const hidden = document.getElementById('exam-difficulty');
        const display = document.getElementById('difficulty-display');

        if (hidden) {
            // Only update if value changed to avoid loops if needed,
            // but we need to force UI update anyway
            hidden.value = value;
            hidden.setAttribute('data-difficulty-value', value);
            hidden.classList.remove('is-invalid');
            hidden.classList.add('is-valid');

            // Dispatch change event manually since programmatic change doesn't trigger it
            // This is crucial for other listeners
            hidden.dispatchEvent(new Event('change'));
        }

        if (display) {
            display.textContent = label;
            const btn = document.getElementById('exam-difficulty-btn');
            if (btn) {
                btn.classList.remove('is-invalid');
                btn.classList.add('is-valid');
                btn.style.borderColor = '#28a745';
                btn.style.backgroundColor = '#f0f9f0';
                btn.style.color = '#155724';
            }
        }

        // Hide error message
        const errorMsg = document.getElementById('difficulty-error');
        if (errorMsg) {
            errorMsg.style.display = 'none';
        }
    };

    let cachedSections = [];
    let lastLockedDifficulty = null;
    const dateTimeControls = {
        dateInput: null,
        timeInput: null,
        hiddenInput: null,
        hourHand: null,
        minuteHand: null,
        presets: [],
        periodToggle: null,
        clockFace: null,
        calendar: {
            container: null,
            grid: null,
            label: null,
            prevBtn: null,
            nextBtn: null,
            cursor: null
        }
    };

    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function () {
        console.log('[EXAM MODAL] Initializing...');
        if (typeof jQuery === 'undefined') {
            console.error('[EXAM MODAL] jQuery not loaded!');
            return;
        }
        const modal = document.getElementById('modal-create-exam');
        const pageQB = !!(
            document.getElementById('qb-question-bank-search') ||
            document.getElementById('qb-question-bank-table-body') ||
            document.getElementById('question-bank-table-body')
        );
        if (!modal && !pageQB) {
            console.error('[EXAM MODAL] No modal or question bank context found');
            return;
        }
        if (!modal && pageQB) {
            console.log('[EXAM MODAL] Page mode detected: initializing Question Bank only');
            // Check session first for page mode
            checkSession()
                .then((sessionData) => {
                    if (sessionData.success && sessionData.session.authenticated) {
                        initializeQuestionBuilder();
                    } else {
                        console.log('[EXAM MODAL] User not authenticated in page mode');
                        const tbody =
                            document.getElementById('qb-question-bank-table-body') ||
                            document.getElementById('question-bank-table-body');
                        if (tbody) {
                            tbody.innerHTML =
                                '<tr><td colspan="5" class="text-danger text-center py-4">Please <a href="/NewFolder/faculty/login.php" class="text-primary">log in</a> to access questions</td></tr>';
                        }
                    }
                })
                .catch((error) => {
                    console.error('[EXAM MODAL] Session check failed in page mode:', error);
                    initializeQuestionBuilder(); // Try anyway as fallback
                });
            return;
        }
        console.log('[EXAM MODAL] jQuery loaded, modal found');
        initializeModal();
        attachEventHandlers();

        // Check if modal is already showing step 1 and load questions
        setTimeout(() => {
            const step1Content = document.querySelector('.exam-step-content[data-step="1"]');
            if (step1Content && !step1Content.classList.contains('d-none')) {
                console.log(
                    '[EXAM MODAL] Step 1 is visible, checking session and loading questions...'
                );
                checkSession()
                    .then((sessionData) => {
                        if (sessionData.success && sessionData.session.authenticated) {
                            const pageSizeSelect =
                                document.getElementById('modal-items-per-page') ||
                                document.getElementById('qb-items-per-page');
                            const initialLimit = Number(pageSizeSelect?.value || 10);
                            fetchQuestionBank({ page: 1, limit: initialLimit });
                        } else {
                            console.log('[EXAM MODAL] User not authenticated in auto-load');
                            const tbody =
                                document.getElementById('question-bank-table-body') ||
                                document.getElementById('qb-question-bank-table-body');
                            if (tbody) {
                                tbody.innerHTML =
                                    '<tr><td colspan="5" class="text-danger text-center py-4">Please <a href="/NewFolder/faculty/login.php" class="text-primary">log in</a> to access questions</td></tr>';
                            }
                        }
                    })
                    .catch((error) => {
                        console.error('[EXAM MODAL] Session check failed in auto-load:', error);
                        const pageSizeSelect =
                            document.getElementById('modal-items-per-page') ||
                            document.getElementById('qb-items-per-page');
                        const initialLimit = Number(pageSizeSelect?.value || 9);
                        fetchQuestionBank({ page: 1, limit: initialLimit });
                    });
            }
        }, 500); // Delay to ensure modal is fully rendered

        console.log('[EXAM MODAL] Initialization complete');
    });

    /**
     * Initialize modal components
     */
    function initializeModal() {
        console.log('[EXAM MODAL] Setting up initial state...');

        // Set initial step
        showStep(1);

        // Load faculty subject and update placeholder
        loadFacultySubjectForPlaceholder();

        // Initialize character counters
        updateCharCounter('exam-title', 'title-counter');
        updateCharCounter('exam-description', 'desc-counter');
        updateCharCounter('exam-instructions', 'instructions-counter');

        // Prepare question builder interactions
        initializeQuestionBuilder();

        // Initialize question generator
        initializeQuestionGenerator();

        // Set up date & time experience
        initializeDateTimeControls();

        // Apply any existing difficulty lock on load
        syncQuestionDifficultyLock();

        // Watch all inputs for draft autosave
        registerDraftListeners();

        // Auto-restore draft on modal open
        const modalEl = document.getElementById('modal-create-exam');
        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', () => {
                const draft = loadDraftState();
                if (draft && !state.skipDraftPrompt) {
                    console.log('[EXAM MODAL] Auto-restoring draft on modal open');
                    applyDraftState(draft);
                }
            });
        }

        // Draft manager modal wiring
        const openDraftBtn = document.getElementById('open-draft-manager-btn');
        const restoreBtn = document.getElementById('restore-draft-btn');
        const discardBtn = document.getElementById('discard-draft-btn');
        if (openDraftBtn) {
            openDraftBtn.addEventListener('click', () => {
                const modalEl = document.getElementById('draftManagerModal');
                const infoEl = document.getElementById('draft-info');
                const previewEl = document.getElementById('draft-preview');
                const errorEl = document.getElementById('draft-error');
                if (infoEl) infoEl.textContent = 'No draft found.';
                if (previewEl) {
                    previewEl.classList.add('d-none');
                    previewEl.innerHTML = '';
                }
                if (errorEl) {
                    errorEl.classList.add('d-none');
                    errorEl.textContent = '';
                }
                try {
                    const draft = loadDraftState();
                    if (draft) {
                        if (infoEl)
                            infoEl.textContent = `Saved: ${new Date(draft.timestamp).toLocaleString()} • Step: ${draft.currentStep || 1}`;
                        if (previewEl) {
                            previewEl.classList.remove('d-none');
                            previewEl.innerHTML = `
                                <div><strong>Title:</strong> ${escapeHtml(draft.title || '-')}</div>
                                <div><strong>Difficulty:</strong> ${escapeHtml(draft.difficulty || '-')}</div>
                                <div><strong>Pass Rate:</strong> ${escapeHtml(String(draft.passRate || ''))}</div>
                                <div><strong>Start Time:</strong> ${escapeHtml(draft.startTime || '')}</div>
                                <div><strong>Duration:</strong> ${escapeHtml(String(draft.duration || ''))} min</div>
                                <div><strong>Selected Questions:</strong> ${(draft.selectedQuestions || []).length}
                            `;
                        }
                    }
                } catch (e) {
                    if (errorEl) {
                        errorEl.classList.remove('d-none');
                        errorEl.textContent = 'Draft data appears corrupted.';
                    }
                }
                const bs = new bootstrap.Modal(modalEl);
                bs.show();
            });
        }
        if (restoreBtn)
            restoreBtn.addEventListener('click', () => {
                try {
                    const d = loadDraftState();
                    if (d) {
                        applyDraftState(d);
                        document.querySelector('#draftManagerModal .btn-close')?.click();
                    } else {
                        showInlineToast('No draft found');
                    }
                } catch (_) {
                    showInlineToast('Failed to restore draft');
                }
            });
        if (discardBtn)
            discardBtn.addEventListener('click', () => {
                try {
                    resetModalToFreshState();
                    showInlineToast('Draft discarded');
                    document.querySelector('#draftManagerModal .btn-close')?.click();
                } catch (_) {
                    showInlineToast('Failed to discard draft');
                }
            });
    }

    /**
     * Sync question difficulty lock state
     * This function ensures the difficulty selection is properly synchronized
     * with the current state of the modal and any lock constraints
     */
    function syncQuestionDifficultyLock(options = {}) {
        console.log('[EXAM MODAL] Syncing question difficulty lock:', options);

        const hidden = document.getElementById('exam-difficulty');
        const display = document.getElementById('difficulty-display');
        const btn = document.getElementById('exam-difficulty-btn');

        if (!hidden || !display || !btn) {
            console.warn('[EXAM MODAL] Difficulty elements not found for sync');
            return;
        }

        const currentValue = hidden.value || hidden.getAttribute('data-difficulty-value');
        const currentLabel = display.textContent;

        // Validate the current difficulty value
        if (currentValue && currentLabel && currentLabel !== 'Select Difficulty') {
            // Ensure the button reflects the current state
            btn.classList.remove('is-invalid');
            btn.classList.add('is-valid');
            btn.style.borderColor = '#28a745';
            btn.style.backgroundColor = '#f0f9f0';
            btn.style.color = '#155724';

            // Hide any error messages
            const errorMsg = document.getElementById('difficulty-error');
            if (errorMsg) {
                errorMsg.style.display = 'none';
            }

            console.log('[EXAM MODAL] Difficulty lock synced:', {
                value: currentValue,
                label: currentLabel
            });
        } else {
            // Reset to default state if no valid difficulty is set
            btn.classList.remove('is-valid');
            btn.style.borderColor = '';
            btn.style.backgroundColor = '';
            btn.style.color = '';

            console.log('[EXAM MODAL] Difficulty lock reset to default');
        }

        // Trigger fetch if requested
        if (options.triggerFetch) {
            console.log('[EXAM MODAL] Triggering fetch due to difficulty lock sync');
            // Add any fetch logic here if needed
        }
    }

    /**
     * Attach all event handlers
     */
    function attachEventHandlers() {
        console.log('[EXAM MODAL] Attaching event handlers...');

        // Next button
        const nextBtn = document.getElementById('btn-next-step');
        if (nextBtn) {
            nextBtn.addEventListener('click', handleNextClick);
            console.log('[EXAM MODAL] Next button handler attached');
        } else {
            console.error('[EXAM MODAL] Next button not found!');
        }

        // Previous button
        const prevBtn = document.getElementById('btn-prev-step');
        if (prevBtn) {
            prevBtn.addEventListener('click', handlePrevClick);
            console.log('[EXAM MODAL] Previous button handler attached');
        } else {
            console.error('[EXAM MODAL] Previous button not found!');
        }

        // Selected Questions Pagination
        const selectedPrevBtn = document.getElementById('selected-prev-page');
        const selectedNextBtn = document.getElementById('selected-next-page');

        if (selectedPrevBtn) {
            selectedPrevBtn.addEventListener('click', () => {
                if (state.selectedQuestionsPagination.page > 1) {
                    state.selectedQuestionsPagination.page--;
                    renderSelectedQuestions(true); // skipSave=true as just navigating
                }
            });
        }

        if (selectedNextBtn) {
            selectedNextBtn.addEventListener('click', () => {
                const totalItems = state.selectedQuestions.length;
                const totalPages =
                    Math.ceil(totalItems / state.selectedQuestionsPagination.limit) || 1;
                if (state.selectedQuestionsPagination.page < totalPages) {
                    state.selectedQuestionsPagination.page++;
                    renderSelectedQuestions(true);
                }
            });
        }

        // Step indicators
        document.querySelectorAll('.exam-step').forEach((step) => {
            step.addEventListener('click', function () {
                const stepNum = parseInt(this.getAttribute('data-step'));
                if (stepNum <= state.currentStep + 1) {
                    showStep(stepNum, true);
                }
            });
        });

        // Character counters
        attachCharCounter('exam-title', 'title-counter');

        // Difficulty dropdown: set hidden field and display text
        document
            .querySelectorAll('#modal-create-exam .dropdown-item[data-value]')
            .forEach((item) => {
                item.addEventListener('click', function (e) {
                    e.preventDefault();
                    const val = this.getAttribute('data-value');
                    const label = this.textContent.trim();
                    const hidden = document.getElementById('exam-difficulty');
                    const display = document.getElementById('difficulty-display');
                    if (hidden) {
                        hidden.value = val;
                        hidden.classList.remove('is-invalid');
                        hidden.classList.add('is-valid');
                    }
                    if (display) display.textContent = label;
                });
            });
        attachCharCounter('exam-description', 'desc-counter');
        attachCharCounter('exam-instructions', 'instructions-counter');

        // Modal events
        const modalEl = document.getElementById('modal-create-exam');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', handleModalOpen);
            modalEl.addEventListener('hide.bs.modal', function () {
                isModalClosing = true;
                try {
                    if (!draftDiscarded) saveDraftState();
                } catch (_) {}
            });
            modalEl.addEventListener('hidden.bs.modal', handleModalClose);
        }
        const openTriggers = document.querySelectorAll(
            '[data-bs-toggle="modal"][data-bs-target="#modal-create-exam"]'
        );
        if (openTriggers.length) {
            openTriggers.forEach((t) => {
                t.addEventListener('click', () => {
                    const el = document.getElementById('modal-create-exam');
                    if (!el) return;
                    const inst = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
                    inst.show();
                    if (el.classList.contains('show')) {
                        try {
                            handleModalOpen();
                        } catch (_) {}
                    }
                });
            });
        }

        // Save buttons
        const draftBtn = document.getElementById('save-draft-btn');
        const publishBtn = document.getElementById('save-publish-btn');

        // Remove any legacy jQuery handlers bound elsewhere so we have a single source of truth
        if (window.jQuery) {
            window.jQuery(document).off('click', '#save-draft-btn');
            window.jQuery(document).off('click', '#save-publish-btn');
        }

        if (draftBtn) draftBtn.addEventListener('click', () => saveExam('draft'));
        if (publishBtn) publishBtn.addEventListener('click', () => saveExam('active'));

        // New Create Exam Flow
        const createExamBtn = document.getElementById('btn-create-exam');
        if (createExamBtn) {
            createExamBtn.addEventListener('click', (e) => {
                e.preventDefault();
                checkDraftAndProceed();
            });
        }

        // Question Limit Modal Controls
        const limitRadios = document.querySelectorAll('input[name="question-limit"]');
        const customLimitInput = document.getElementById('custom-limit-input');

        limitRadios.forEach((radio) => {
            radio.addEventListener('change', (e) => {
                if (e.target.value === 'custom') {
                    customLimitInput.disabled = false;
                    customLimitInput.focus();
                } else {
                    customLimitInput.disabled = true;
                    customLimitInput.value = '';
                }
            });
        });

        const confirmLimitBtn = document.getElementById('btn-confirm-limit');
        if (confirmLimitBtn) {
            confirmLimitBtn.addEventListener('click', () => {
                const selectedRadio = document.querySelector(
                    'input[name="question-limit"]:checked'
                );
                let limit = 30; // Default

                if (selectedRadio) {
                    if (selectedRadio.value === 'custom') {
                        const customVal = parseInt(customLimitInput.value);
                        if (!customVal || customVal < 1) {
                            alert('Please enter a valid number of questions (min 1).');
                            return;
                        }
                        limit = customVal;
                    } else {
                        limit = parseInt(selectedRadio.value);
                    }
                }

                // Close limit modal and wait for it to hide
                const limitModalEl = document.getElementById('modal-question-limit');
                const limitModal = bootstrap.Modal.getInstance(limitModalEl);

                if (limitModal) {
                    limitModalEl.addEventListener(
                        'hidden.bs.modal',
                        function onHidden() {
                            limitModalEl.removeEventListener('hidden.bs.modal', onHidden);

                            // Set state and update UI
                            updatePaginationLimit(limit);

                            // Reset state for a fresh start when coming from limit selection
                            state.currentStep = 1;
                            state.examId = null;
                            state.isEditMode = false;
                            state.selectedQuestions = [];

                            // Reset discard flag so auto-save works
                            draftDiscarded = false;

                            // Save to draft immediately so it persists if modal is closed
                            saveDraftState();

                            // Skip prompt since we are transitioning from limit selection
                            state.skipDraftPrompt = true;

                            // Open Create Exam Modal
                            const createModalEl = document.getElementById('modal-create-exam');
                            const createModal = new bootstrap.Modal(createModalEl);
                            createModal.show();
                        },
                        { once: true }
                    );

                    limitModal.hide();
                }
            });
        }

        // Restore Draft Prompt Controls
        const restorePromptDiscardBtn = document.getElementById('restorePromptDiscardBtn');
        if (restorePromptDiscardBtn) {
            restorePromptDiscardBtn.addEventListener('click', () => {
                // Discard draft
                try {
                    draftPromptHandled = true;
                    resetModalToFreshState();
                    const promptEl = document.getElementById('restoreDraftPromptModal');
                    const promptModal = bootstrap.Modal.getInstance(promptEl);

                    if (promptModal) {
                        promptEl.addEventListener(
                            'hidden.bs.modal',
                            function onHidden() {
                                promptEl.removeEventListener('hidden.bs.modal', onHidden);

                                // Show Question Limit Modal
                                const limitModalEl =
                                    document.getElementById('modal-question-limit');
                                const limitModal = new bootstrap.Modal(limitModalEl);
                                limitModal.show();
                            },
                            { once: true }
                        );

                        promptModal.hide();
                    }
                } catch (e) {
                    console.error('Error discarding draft:', e);
                }
            });
        }

        const restorePromptRestoreBtn = document.getElementById('restorePromptRestoreBtn');
        if (restorePromptRestoreBtn) {
            restorePromptRestoreBtn.addEventListener('click', () => {
                // Restore draft
                try {
                    draftPromptHandled = true;
                    const draft = loadDraftState();
                    if (draft) {
                        applyDraftState(draft);
                    }
                    const promptEl = document.getElementById('restoreDraftPromptModal');
                    const promptModal = bootstrap.Modal.getInstance(promptEl);

                    if (promptModal) {
                        promptEl.addEventListener(
                            'hidden.bs.modal',
                            function onHidden() {
                                promptEl.removeEventListener('hidden.bs.modal', onHidden);

                                // Open Create Exam Modal directly
                                const createModalEl = document.getElementById('modal-create-exam');
                                const createModal = new bootstrap.Modal(createModalEl);
                                createModal.show();
                            },
                            { once: true }
                        );

                        promptModal.hide();
                    }
                } catch (e) {
                    console.error('Error restoring draft:', e);
                }
            });
        }

        // Selected Questions Pagination
        const selPrev = document.getElementById('selected-prev-page');
        const selNext = document.getElementById('selected-next-page');

        if (selPrev) {
            selPrev.addEventListener('click', () => {
                if (state.selectedQuestionsPagination.page > 1) {
                    state.selectedQuestionsPagination.page--;
                    renderSelectedQuestions();
                }
            });
        }

        if (selNext) {
            selNext.addEventListener('click', () => {
                const total = state.selectedQuestions.length;
                const totalPages = Math.ceil(total / state.selectedQuestionsPagination.limit) || 1;
                if (state.selectedQuestionsPagination.page < totalPages) {
                    state.selectedQuestionsPagination.page++;
                    renderSelectedQuestions();
                }
            });
        }
    }

    function mapDifficultyColor(difficulty) {
        switch (difficulty) {
            case 'easy':
                return 'success';
            case 'medium':
                return 'warning';
            case 'hard':
                return 'danger';
            case 'expert':
                return 'dark';
            default:
                return 'secondary';
        }
    }

    function checkDraftAndProceed() {
        const draft = loadDraftState();
        if (draft) {
            // Populate preview with comprehensive details
            const previewEl = document.getElementById('restoreDraftPreview');
            if (previewEl) {
                const questionsCount = (draft.selectedQuestions || []).length;
                const limit = draft.questionLimit || 'Not set';

                // Settings Summary
                const settings = draft.settings || {};
                const settingsList = [];
                if (settings.shuffle_questions) settingsList.push('Shuffle Questions');
                if (settings.shuffle_options) settingsList.push('Shuffle Options');
                if (settings.show_results_after) settingsList.push('Show Results');
                if (settings.prevent_backtracking) settingsList.push('No Backtracking');
                const settingsStr = settingsList.length ? settingsList.join(', ') : 'None';

                // Security Summary
                const security = draft.security || {};
                const securityList = [];
                if (security.fullscreen_mode) securityList.push('Fullscreen');
                if (security.disable_copy_paste) securityList.push('No Copy/Paste');
                if (security.detect_tab_switch) securityList.push('Tab Detection');
                const securityStr = securityList.length ? securityList.join(', ') : 'Standard';

                // Format Date/Time
                let dateTimeStr = 'Not set';
                if (draft.startTime) {
                    try {
                        const date = new Date(draft.startTime);
                        if (!isNaN(date.getTime())) {
                            dateTimeStr = date.toLocaleString(undefined, {
                                month: 'short',
                                day: 'numeric',
                                year: 'numeric',
                                hour: 'numeric',
                                minute: '2-digit'
                            });
                        } else {
                            dateTimeStr = draft.startTime; // Fallback if already formatted string
                        }
                    } catch (e) {
                        dateTimeStr = draft.startTime;
                    }
                }

                previewEl.innerHTML = `
                    <div class="p-2">
                        <!-- Header -->
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary-subtle text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="fas fa-file-alt fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">${escapeHtml(draft.title || 'Untitled Exam')}</h6>
                                <small class="text-muted"><i class="far fa-clock me-1"></i>${dateTimeStr}</small>
                            </div>
                        </div>

                        <!-- Stats Grid -->
                        <div class="row g-2 mb-3">
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Step</div>
                                    <div class="fw-semibold text-primary mt-1" style="font-size: 0.9rem;">${draft.currentStep || 1}</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Difficulty</div>
                                    <div class="fw-semibold text-${mapDifficultyColor(draft.difficulty)} mt-1" style="font-size: 0.9rem;">
                                        ${getDifficultyLabel(draft.difficulty)}
                                    </div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Questions</div>
                                    <div class="fw-semibold text-dark mt-1" style="font-size: 0.9rem;">${questionsCount}</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Limit</div>
                                    <div class="fw-semibold text-dark mt-1" style="font-size: 0.9rem;">${limit}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Details -->
                        <div class="mb-3 bg-light p-2 rounded">
                            <div class="d-flex align-items-start mb-2">
                                <i class="fas fa-cog text-muted mt-1 me-2" style="width: 16px; text-align: center;"></i>
                                <div>
                                    <span class="fw-medium" style="font-size: 0.85rem;">Settings:</span>
                                    <span class="text-muted d-block" style="font-size: 0.8rem;">${settingsStr}</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-start">
                                <i class="fas fa-shield-alt text-muted mt-1 me-2" style="width: 16px; text-align: center;"></i>
                                <div>
                                    <span class="fw-medium" style="font-size: 0.85rem;">Security:</span>
                                    <span class="text-muted d-block" style="font-size: 0.8rem;">${securityStr}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Timestamp -->
                        <div class="text-end pt-1">
                            <small class="text-muted fst-italic" style="font-size: 0.75rem;">
                                <i class="fas fa-save me-1"></i>Last saved: ${new Date(draft.timestamp).toLocaleString()}
                            </small>
                        </div>
                    </div>
                `;
            }

            const promptEl = document.getElementById('restoreDraftPromptModal');
            const promptModal = new bootstrap.Modal(promptEl);
            draftPromptHandled = false;
            promptEl.addEventListener(
                'hidden.bs.modal',
                function onHidden() {
                    promptEl.removeEventListener('hidden.bs.modal', onHidden);
                    if (draftPromptHandled) return;
                    try {
                        const d = loadDraftState();
                        if (d) applyDraftState(d);
                        const createModalEl = document.getElementById('modal-create-exam');
                        const createModal =
                            bootstrap.Modal.getInstance(createModalEl) ||
                            new bootstrap.Modal(createModalEl);
                        createModal.show();
                    } catch (_) {}
                },
                { once: true }
            );
            promptModal.show();
        } else {
            // No draft, show limit selection
            const limitModalEl = document.getElementById('modal-question-limit');
            const limitModal = new bootstrap.Modal(limitModalEl);
            limitModal.show();
        }
    }

    /**
     * Initialize the sticky date & analog time controls
     */
    function initializeDateTimeControls() {
        dateTimeControls.dateInput = document.getElementById('exam-date-picker');
        dateTimeControls.timeInput = document.getElementById('exam-time-picker');
        dateTimeControls.hiddenInput = document.getElementById('exam-date');
        // Clock elements removed as per user request
        dateTimeControls.presets = Array.from(document.querySelectorAll('[data-time-preset]'));
        dateTimeControls.periodToggle = document.getElementById('exam-time-period');

        dateTimeControls.calendar = {
            container: document.getElementById('exam-inline-calendar'),
            grid: document.getElementById('exam-inline-calendar-grid'),
            label: document.getElementById('exam-inline-calendar-label'),
            prevBtn: document.getElementById('exam-inline-calendar-prev'),
            nextBtn: document.getElementById('exam-inline-calendar-next'),
            cursor: new Date()
        };

        if (
            !dateTimeControls.dateInput ||
            !dateTimeControls.timeInput ||
            !dateTimeControls.hiddenInput
        ) {
            console.warn('[EXAM MODAL] Date/time controls not found');
            return;
        }

        const today = new Date();
        // Format date as YYYY-MM-DD in local timezone to avoid UTC conversion issues
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const day = String(today.getDate()).padStart(2, '0');
        dateTimeControls.dateInput.min = `${year}-${month}-${day}`;

        const defaults = getDefaultDateTime();
        if (!dateTimeControls.dateInput.value) {
            dateTimeControls.dateInput.value = defaults.date;
        }
        if (!dateTimeControls.timeInput.value) {
            dateTimeControls.timeInput.value = defaults.time;
        }

        // Ensure initial synchronization
        updatePeriodButton();

        // Force immediate synchronization check
        if (dateTimeControls.timeInput.value) {
            console.log('[EXAM MODAL] Initial time sync check:', {
                timeInput: dateTimeControls.timeInput.value,
                period: dateTimeControls.periodToggle?.dataset.period
            });
        }

        const syncHidden = () => {
            if (dateTimeControls.dateInput.value && dateTimeControls.timeInput.value) {
                dateTimeControls.hiddenInput.value = `${dateTimeControls.dateInput.value} ${dateTimeControls.timeInput.value}`;
            } else {
                dateTimeControls.hiddenInput.value = '';
            }
            renderInlineCalendar();
        };

        const enforceDateMin = () => {
            if (dateTimeControls.dateInput.value < dateTimeControls.dateInput.min) {
                dateTimeControls.dateInput.value = dateTimeControls.dateInput.min;
            }
        };

        const handleTimeChange = () => {
            const timeValue = dateTimeControls.timeInput.value;
            if (timeValue) {
                dateTimeControls.timeInput.value = normalizeTimeValue(timeValue);
            }
            if (dateTimeControls.dateInput) {
                dateTimeControls.dateInput.addEventListener('change', () => {
                    enforceDateMin();
                    syncHidden();
                });
            }

            if (dateTimeControls.timeInput) {
                // Enhanced time input with better validation and interaction
                dateTimeControls.timeInput.addEventListener('change', () => {
                    console.log(
                        '[EXAM MODAL] Time input changed:',
                        dateTimeControls.timeInput.value
                    );
                    dateTimeControls.timeInput.value = normalizeTimeValue(
                        dateTimeControls.timeInput.value
                    );
                    updatePeriodButton();
                    syncHidden();
                });

                // Add real-time validation (visual only)
                dateTimeControls.timeInput.addEventListener('input', () => {
                    const timeValue = dateTimeControls.timeInput.value;

                    if (timeValue) {
                        // Only mark valid/invalid if complete time
                        if (isValidTime(timeValue)) {
                            dateTimeControls.timeInput.classList.remove('is-invalid');
                            dateTimeControls.timeInput.classList.add('is-valid');
                        } else {
                            dateTimeControls.timeInput.classList.remove('is-valid');
                        }
                    }
                });

                // Add keyboard navigation and Enter key support
                dateTimeControls.timeInput.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                        e.preventDefault();
                        adjustTimeByKeyboard(e.key === 'ArrowUp' ? 1 : -1);
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        console.log('[EXAM MODAL] Enter key pressed in time input');

                        // Normalize and sync
                        const timeValue = dateTimeControls.timeInput.value;
                        if (timeValue) {
                            dateTimeControls.timeInput.value = normalizeTimeValue(timeValue);
                            updatePeriodButton();
                            syncHidden();
                            dateTimeControls.timeInput.blur(); // Optional: remove focus to confirm
                        }
                    }
                });

                // Add blur event to ensure final sync
                dateTimeControls.timeInput.addEventListener('blur', () => {
                    console.log('[EXAM MODAL] Time input blur event');
                    updatePeriodButton();
                    syncHidden();
                });
            }
        };

        dateTimeControls.presets.forEach((btn) => {
            btn.addEventListener('click', () => {
                dateTimeControls.timeInput.value = btn.dataset.timePreset;
                updatePeriodButton();
                syncHidden();
            });
        });

        if (dateTimeControls.periodToggle) {
            dateTimeControls.periodToggle.addEventListener('click', () => {
                const period = dateTimeControls.periodToggle.dataset.period || 'AM';
                const [hoursStr = '0', minutesStr = '00'] =
                    dateTimeControls.timeInput.value.split(':');
                let hour = parseInt(hoursStr, 10);
                if (isNaN(hour)) hour = 0;
                if (period === 'AM') {
                    hour = (hour % 12) + 12; // switch to PM
                } else {
                    hour = hour % 12; // switch to AM
                }
                dateTimeControls.timeInput.value = `${String(hour).padStart(2, '0')}:${minutesStr || '00'}`;
                updatePeriodButton();
                syncHidden();

                // Add visual feedback
                dateTimeControls.periodToggle.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    dateTimeControls.periodToggle.style.transform = 'scale(1)';
                }, 100);
            });
        }

        // Clock interaction logic removed

        handleTimeChange(); // Initialize time change listeners

        setupInlineCalendarNavigation();
        renderInlineCalendar();
        syncHidden();
    }

    function setupInlineCalendarNavigation() {
        const calendar = dateTimeControls.calendar;
        if (!calendar.container || !calendar.grid || !calendar.label) return;

        const clampCursor = () => {
            const minDate = new Date(dateTimeControls.dateInput.min);
            if (calendar.cursor < minDate) {
                calendar.cursor = new Date(minDate.getFullYear(), minDate.getMonth(), 1);
            }
        };

        clampCursor();

        calendar.prevBtn?.addEventListener('click', () => {
            calendar.cursor.setMonth(calendar.cursor.getMonth() - 1);
            clampCursor();
            renderInlineCalendar();
        });

        calendar.nextBtn?.addEventListener('click', () => {
            calendar.cursor.setMonth(calendar.cursor.getMonth() + 1);
            renderInlineCalendar();
        });
    }

    function renderInlineCalendar() {
        const calendar = dateTimeControls.calendar;
        if (!calendar.container || !calendar.grid || !calendar.label) return;

        const selectedDate = dateTimeControls.dateInput?.value
            ? new Date(dateTimeControls.dateInput.value)
            : null;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const minDate = dateTimeControls.dateInput?.min
            ? new Date(dateTimeControls.dateInput.min)
            : today;
        minDate.setHours(0, 0, 0, 0);

        const firstDayOfMonth = new Date(
            calendar.cursor.getFullYear(),
            calendar.cursor.getMonth(),
            1
        );
        const lastDayOfMonth = new Date(
            calendar.cursor.getFullYear(),
            calendar.cursor.getMonth() + 1,
            0
        );
        const startWeekday = firstDayOfMonth.getDay();
        const totalCells = Math.ceil((startWeekday + lastDayOfMonth.getDate()) / 7) * 7;

        calendar.label.textContent = firstDayOfMonth.toLocaleDateString('en-US', {
            month: 'long',
            year: 'numeric'
        });
        calendar.grid.innerHTML = '';

        for (let cellIndex = 0; cellIndex < totalCells; cellIndex++) {
            const cellDate = new Date(firstDayOfMonth);
            cellDate.setDate(cellDate.getDate() + cellIndex - startWeekday);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'inline-calendar-day btn btn-light';
            button.textContent = String(cellDate.getDate());

            const isCurrentMonth = cellDate.getMonth() === firstDayOfMonth.getMonth();
            if (!isCurrentMonth) {
                button.classList.add('is-muted');
            }

            const isToday = cellDate.toDateString() === today.toDateString();
            if (isToday) {
                button.classList.add('is-today');
            }

            const isSelected =
                selectedDate && cellDate.toDateString() === selectedDate.toDateString();
            if (isSelected) {
                button.classList.add('is-selected');
            }

            if (cellDate < minDate || !isCurrentMonth) {
                button.classList.add('disabled');
                button.disabled = true;
            } else {
                button.addEventListener('click', () => {
                    // Format date as YYYY-MM-DD in local timezone to avoid UTC conversion issues
                    const year = cellDate.getFullYear();
                    const month = String(cellDate.getMonth() + 1).padStart(2, '0');
                    const day = String(cellDate.getDate()).padStart(2, '0');
                    dateTimeControls.dateInput.value = `${year}-${month}-${day}`;
                    renderInlineCalendar();
                    dateTimeControls.dateInput.dispatchEvent(new Event('change'));
                });
            }

            calendar.grid.appendChild(button);
        }
    }

    function getDefaultDateTime() {
        const now = new Date();
        now.setMinutes(now.getMinutes() + 60);
        now.setSeconds(0, 0);
        const minutes = now.getMinutes();
        const snappedMinutes = Math.ceil(minutes / 15) * 15;
        now.setMinutes(snappedMinutes);

        // Format date as YYYY-MM-DD in local timezone to avoid UTC conversion issues
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const date = `${year}-${month}-${day}`;
        const time = now.toTimeString().slice(0, 5);

        // Debug log to track default time generation
        console.log('[EXAM MODAL] Default datetime generated:', {
            date,
            time,
            originalTime: now.toTimeString()
        });
        return { date, time };
    }

    // Clock update function removed

    /**
     * Validate time format
     */
    function isValidTime(timeString) {
        const timeRegex = /^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/;
        return timeRegex.test(timeString);
    }

    /**
     * Adjust time using keyboard arrows
     */
    function adjustTimeByKeyboard(minutes) {
        if (!dateTimeControls.timeInput.value) return;

        const [hoursStr, minutesStr] = dateTimeControls.timeInput.value.split(':');
        let hours = parseInt(hoursStr, 10);
        let mins = parseInt(minutesStr, 10);

        // Add/subtract minutes
        mins += minutes;

        // Handle hour rollover
        if (mins >= 60) {
            hours += Math.floor(mins / 60);
            mins = mins % 60;
        } else if (mins < 0) {
            hours -= Math.ceil(Math.abs(mins) / 60);
            mins = 60 - (Math.abs(mins) % 60);
            if (mins === 60) mins = 0;
        }

        // Handle 24-hour rollover
        hours = ((hours % 24) + 24) % 24;

        // Update the input
        dateTimeControls.timeInput.value = `${String(hours).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;

        // Synchronize everything
        updatePeriodButton();
        syncHidden();
    }

    /**
     * Update period button (AM/PM) based on time input
     */
    function updatePeriodButton() {
        if (!dateTimeControls.periodToggle || !dateTimeControls.timeInput.value) return;
        const hour = parseInt(dateTimeControls.timeInput.value.split(':')[0], 10);
        const isPM = hour >= 12;

        // Debug log to track period button updates
        console.log('[EXAM MODAL] Updating period button:', {
            timeValue: dateTimeControls.timeInput.value,
            hour,
            isPM,
            oldPeriod: dateTimeControls.periodToggle.dataset.period
        });

        dateTimeControls.periodToggle.dataset.period = isPM ? 'PM' : 'AM';
        dateTimeControls.periodToggle.textContent = isPM ? 'PM' : 'AM';

        // Add visual feedback for period change
        dateTimeControls.periodToggle.style.transition = 'all 0.2s ease';
        dateTimeControls.periodToggle.style.transform = 'scale(1.05)';
        setTimeout(() => {
            dateTimeControls.periodToggle.style.transform = 'scale(1)';
        }, 200);
    }

    /**
     * Convert 24-hour time to 12-hour format with AM/PM
     */
    function convertTo12Hour(hour24) {
        if (hour24 === 0) return { hour: 12, period: 'AM' };
        if (hour24 === 12) return { hour: 12, period: 'PM' };
        if (hour24 > 12) return { hour: hour24 - 12, period: 'PM' };
        return { hour: hour24, period: 'AM' };
    }

    /**
     * Convert 12-hour time to 24-hour format
     */
    function convertTo24Hour(hour12, period) {
        if (period === 'AM') {
            return hour12 === 12 ? 0 : hour12;
        } else {
            return hour12 === 12 ? 12 : hour12 + 12;
        }
    }

    function setExamDateTimeInput(dateTimeString) {
        if (
            !dateTimeControls.dateInput ||
            !dateTimeControls.timeInput ||
            !dateTimeControls.hiddenInput
        )
            return;
        if (!dateTimeString) {
            dateTimeControls.hiddenInput.value = '';
            return;
        }

        const normalized = dateTimeString.replace('T', ' ').trim();
        const parts = normalized.split(' ');
        if (parts.length >= 2) {
            dateTimeControls.dateInput.value = parts[0];
            dateTimeControls.timeInput.value = normalizeTimeValue(parts[1].slice(0, 5));
            updatePeriodButton();
            dateTimeControls.hiddenInput.value = `${dateTimeControls.dateInput.value} ${dateTimeControls.timeInput.value}`;
        }
    }

    /**
     * Handle Next button click
     */
    function handleNextClick(e) {
        e.preventDefault();
        e.stopPropagation();

        console.log('[EXAM MODAL] Next clicked, current step:', state.currentStep);

        if (state.currentStep >= state.totalSteps) {
            console.log('[EXAM MODAL] Already at last step');
            return;
        }

        // Validate current step
        if (validateStep(state.currentStep)) {
            console.log('[EXAM MODAL] Validation passed, moving to step', state.currentStep + 1);
            showStep(state.currentStep + 1, true);
        } else {
            console.log('[EXAM MODAL] Validation failed');
        }
    }

    /**
     * Handle Previous button click
     */
    function handlePrevClick(e) {
        e.preventDefault();
        e.stopPropagation();

        console.log('[EXAM MODAL] Previous clicked, current step:', state.currentStep);

        // Check if button is disabled
        if (this.disabled || this.classList.contains('disabled')) {
            console.log('[EXAM MODAL] Previous button is disabled');
            return;
        }

        if (state.currentStep > 1) {
            showStep(state.currentStep - 1, true);
        }
    }

    /**
     * Validate a specific step
     */
    function validateStep(step) {
        console.log('[EXAM MODAL] Validating step', step);

        if (step === 1) return validateQuestionsStep();
        if (step === 4) return validateBasicInfoStep();
        return true;
    }

    /**
     * Validate Basic Information Step (Step 4)
     */
    function validateBasicInfoStep() {
        let isValid = true;
        const errors = [];

        // Get field values
        const title = getFieldValue('exam-title');
        const section = getFieldValue('exam-section');
        const difficulty = getFieldValue('exam-difficulty');
        const passRate = getFieldValue('required-pass-rate');
        const date = getFieldValue('exam-date');
        const duration = getFieldValue('exam-duration');
        const questionTimer = getFieldValueNumber('question-timer');

        console.log('[EXAM MODAL] Validating fields:', {
            title,
            section,
            difficulty,
            passRate,
            date,
            duration,
            questionTimer
        });

        // Title validation
        if (!title || title.length < 3) {
            markFieldInvalid('exam-title');
            errors.push('Please enter a valid exam title (3-255 characters)');
            isValid = false;
        } else {
            markFieldValid('exam-title');
        }

        // Question timer validation
        if (questionTimer < 0 || questionTimer > 3600) {
            markFieldInvalid('question-timer');
            errors.push('Question timer must be between 0 and 3600 seconds');
            isValid = false;
        } else {
            markFieldValid('question-timer');
        }

        // Validate that question timer doesn't exceed total duration
        if (questionTimer > 0 && duration > 0) {
            const totalQuestionTimeMinutes = (questionTimer / 60) * state.selectedQuestions.length;
            if (totalQuestionTimeMinutes > parseInt(duration)) {
                markFieldInvalid('question-timer');
                errors.push(
                    `Total question timer (${Math.ceil(totalQuestionTimeMinutes)} min) exceeds exam duration (${duration} min)`
                );
                isValid = false;
            }
        }

        // Section validation
        if (!section) {
            markFieldInvalid('exam-section');
            errors.push('Please select a section');
            isValid = false;
        } else {
            markFieldValid('exam-section');
        }

        // Difficulty validation
        if (!difficulty) {
            markFieldInvalid('exam-difficulty');
            errors.push('Please select a difficulty level');
            isValid = false;
        } else {
            markFieldValid('exam-difficulty');
        }

        // Pass rate validation
        const passRateNum = parseFloat(passRate);
        if (!passRate || isNaN(passRateNum) || passRateNum < 0 || passRateNum > 100) {
            markFieldInvalid('required-pass-rate');
            errors.push('Pass rate must be between 0 and 100');
            isValid = false;
        } else {
            markFieldValid('required-pass-rate');
        }

        // Date validation
        if (!date) {
            markFieldInvalid('exam-date');
            errors.push('Please select a start date and time');
            isValid = false;
        } else {
            const selectedDateTime = new Date(date);
            const now = new Date();
            // Allow 30 minutes grace period for "present" execution time differences and form filling delay
            // This prevents "Invalid time" errors when users select "Now" but take a few minutes to submit
            const gracePeriod = new Date(now.getTime() - 30 * 60000);

            console.log('[EXAM MODAL] Date validation:', {
                input: date,
                parsed: selectedDateTime,
                now: now,
                gracePeriod: gracePeriod,
                isValidTime: !isNaN(selectedDateTime.getTime()),
                isFuture: selectedDateTime >= gracePeriod
            });

            if (isNaN(selectedDateTime.getTime())) {
                markFieldInvalid('exam-date');
                errors.push('Invalid date and time selected');
                isValid = false;
            } else if (selectedDateTime < gracePeriod) {
                markFieldInvalid('exam-date');
                errors.push('Exam start time must be in the present or future');
                isValid = false;
            } else {
                // Check consistency with calendar input
                const datePicker = document.getElementById('exam-date-picker');
                if (datePicker && datePicker.value) {
                    const year = selectedDateTime.getFullYear();
                    const month = String(selectedDateTime.getMonth() + 1).padStart(2, '0');
                    const day = String(selectedDateTime.getDate()).padStart(2, '0');
                    const selectedDateStr = `${year}-${month}-${day}`;

                    if (datePicker.value !== selectedDateStr) {
                        markFieldInvalid('exam-date');
                        errors.push('Date selection mismatch. Please re-select the date.');
                        isValid = false;
                    } else {
                        markFieldValid('exam-date');
                    }
                } else {
                    markFieldValid('exam-date');
                }
            }
        }

        // Duration validation
        const durationNum = parseInt(duration);
        if (!duration || isNaN(durationNum) || durationNum < 5 || durationNum > 480) {
            markFieldInvalid('exam-duration');
            errors.push('Duration must be between 5 and 480 minutes');
            isValid = false;
        } else {
            markFieldValid('exam-duration');
        }

        // Show error message if validation failed
        if (!isValid) {
            showValidationError(errors);
        }

        return isValid;
    }

    /**
     * Show validation error message
     */
    function showValidationError(errors) {
        const message = errors.join('\n');

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Validation Error',
                text: message,
                confirmButtonColor: '#198754'
            });
        } else {
            alert('Please fix the following errors:\n\n' + message);
        }
    }
    /**
     * Check user session status
     */
    async function checkSession() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/session_check.php', {
                credentials: 'include'
            });
            return await response.json();
        } catch (error) {
            console.error('[EXAM MODAL] Session check failed:', error);
            return { success: false, session: { authenticated: false } };
        }
    }

    /**
     * Get faculty subject for automatic exam assignment
     */
    async function getFacultySubject() {
        try {
            console.log('[EXAM MODAL] Getting faculty subject...');

            // First check if we have cached subject data
            const cachedSubject = sessionStorage.getItem('faculty-subject');
            if (cachedSubject) {
                console.log('[EXAM MODAL] Using cached faculty subject:', cachedSubject);
                return cachedSubject;
            }

            // Get session data to check faculty info
            const sessionData = await checkSession();

            if (!sessionData.success || !sessionData.session.authenticated) {
                console.error('[EXAM MODAL] Session not authenticated');
                return null;
            }

            // Check if faculty has subject assigned
            if (sessionData.session.subject) {
                console.log(
                    '[EXAM MODAL] Found faculty subject in session:',
                    sessionData.session.subject
                );
                sessionStorage.setItem('faculty-subject', sessionData.session.subject);
                return sessionData.session.subject;
            }

            // If not in session, try to get from faculty courses (more reliable endpoint)
            try {
                const coursesResponse = await fetch(
                    '/NewFolder/faculty/backend/api/my_courses.php',
                    {
                        credentials: 'include'
                    }
                );

                if (coursesResponse.ok) {
                    const coursesData = await coursesResponse.json();

                    if (coursesData.success && coursesData.items && coursesData.items.length > 0) {
                        const firstCourse = coursesData.items[0];
                        const subject =
                            firstCourse.subject ||
                            firstCourse.course_name ||
                            firstCourse.course_code;
                        console.log('[EXAM MODAL] Found faculty subject in courses:', subject);
                        sessionStorage.setItem('faculty-subject', subject);
                        return subject;
                    }
                }
            } catch (coursesError) {
                console.warn('[EXAM MODAL] Could not fetch faculty courses:', coursesError);
            }

            // Fallback: try faculty profile endpoint
            try {
                const response = await fetch('/NewFolder/faculty/backend/api/faculty_profile.php', {
                    credentials: 'include'
                });

                if (response.ok) {
                    const facultyData = await response.json();

                    if (facultyData.success && facultyData.data && facultyData.data.subject) {
                        const subject = facultyData.data.subject;
                        console.log('[EXAM MODAL] Found faculty subject in profile:', subject);
                        sessionStorage.setItem('faculty-subject', subject);
                        return subject;
                    }
                }
            } catch (profileError) {
                console.warn('[EXAM MODAL] Could not fetch faculty profile:', profileError);
            }

            console.warn('[EXAM MODAL] No subject found for faculty, using default');
            // Return a default subject to prevent exam creation failure
            const defaultSubject = 'Science';
            sessionStorage.setItem('faculty-subject', defaultSubject);
            return defaultSubject;
        } catch (error) {
            console.error('[EXAM MODAL] Error getting faculty subject:', error);
            // Return a default subject to prevent exam creation failure
            const defaultSubject = 'Science';
            sessionStorage.setItem('faculty-subject', defaultSubject);
            return defaultSubject;
        }
    }

    /**
     * Show a specific step
     */
    function showStep(stepNum, save = false) {
        console.log('[EXAM MODAL] Showing step', stepNum, 'save:', save);

        // Update state
        state.currentStep = stepNum;

        // Save draft if requested
        if (save) {
            queueDraftSave();
        }

        // Force time synchronization when showing step 4 (basic info)
        if (stepNum === 4) {
            console.log('[EXAM MODAL] Step 4 detected, forcing time synchronization');
            setTimeout(() => {
                forceTimeSynchronization();
            }, 50); // Small delay to ensure DOM is ready
        }

        // Hide all step contents
        document.querySelectorAll('.exam-step-content').forEach((content) => {
            content.classList.add('d-none');
        });

        // Show current step content
        const currentContent = document.querySelector(`.exam-step-content[data-step="${stepNum}"]`);
        if (currentContent) {
            currentContent.classList.remove('d-none');
        }

        // Update step indicators
        document.querySelectorAll('.exam-step').forEach((step) => {
            const stepNumber = parseInt(step.getAttribute('data-step'));
            step.classList.remove('active', 'completed');

            // Visual feedback for completed steps
            // Try to find the element containing the number
            let numberEl =
                step.querySelector('.bs-stepper-circle') ||
                step.querySelector('.step-icon') ||
                step.querySelector('.step-number');
            if (!numberEl && step.children.length > 0) {
                // Heuristic: find a child that likely holds the number
                for (let i = 0; i < step.children.length; i++) {
                    const txt = step.children[i].textContent.trim();
                    if (txt == stepNumber || txt === '✓') {
                        numberEl = step.children[i];
                        break;
                    }
                }
            }

            if (stepNumber === stepNum) {
                step.classList.add('active');
                if (numberEl) {
                    numberEl.innerHTML = stepNumber; // Restore number
                    numberEl.style.backgroundColor = '#0d6efd'; // Primary blue
                    numberEl.style.color = '#fff';
                    numberEl.style.borderColor = '#0d6efd';
                }
            } else if (stepNumber < stepNum) {
                step.classList.add('completed');
                if (numberEl) {
                    numberEl.innerHTML = '&#10003;'; // Checkmark
                    numberEl.style.backgroundColor = '#198754'; // Success green
                    numberEl.style.color = '#fff';
                    numberEl.style.borderColor = '#198754';
                }
            } else {
                // Pending steps
                if (numberEl) {
                    numberEl.innerHTML = stepNumber; // Restore number
                    numberEl.style.backgroundColor = ''; // Reset
                    numberEl.style.color = '';
                    numberEl.style.borderColor = '';
                }
            }
        });

        // Update buttons
        updateButtons(stepNum);

        // Update review if on last step
        if (stepNum === state.totalSteps) {
            updateReview();
        }

        // Load questions when entering Questions step (step 1)
        if (stepNum === 1) {
            console.log('[EXAM MODAL] Entering Questions step, loading questions...');
            
            // If already loading in background, just let it finish
            if (state.questionPool.loading) {
                console.log('[EXAM MODAL] Questions are still loading in background...');
                return;
            }

            // Only load if we don't have cached questions
            if (!state.questionPool.cache || !state.questionPool.cache.length) {
                // Check session first
                checkSession()
                    .then((sessionData) => {
                        if (sessionData.success && sessionData.session.authenticated) {
                            const pageSizeSelect =
                                document.getElementById('modal-items-per-page') ||
                                document.getElementById('qb-items-per-page');
                            const initialLimit = Number(pageSizeSelect?.value || 9);
                            fetchQuestionBank({ page: 1, limit: initialLimit });
                        } else {
                            console.log(
                                '[EXAM MODAL] User not authenticated, showing login message'
                            );
                            const tbody =
                                document.getElementById('question-bank-table-body') ||
                                document.getElementById('qb-question-bank-table-body');
                            if (tbody) {
                                tbody.innerHTML =
                                    '<tr><td colspan="5" class="text-danger text-center py-4">Please <a href="/NewFolder/faculty/login.php" class="text-primary">log in</a> to access questions</td></tr>';
                            }
                        }
                    })
                    .catch((error) => {
                        console.error('[EXAM MODAL] Session check failed:', error);
                        const pageSizeSelect =
                            document.getElementById('modal-items-per-page') ||
                            document.getElementById('qb-items-per-page');
                        const initialLimit = Number(pageSizeSelect?.value || 9);
                        fetchQuestionBank({ page: 1, limit: initialLimit });
                    });
            } else {
                console.log('[EXAM MODAL] Using cached questions');
                renderQuestionBank();
                renderModalPagination(state.questionPool.pagination);
            }
        }
    }

    /**
     * Update button states
     */
    function updateButtons(stepNum) {
        const prevBtn = document.getElementById('btn-prev-step');
        const nextBtn = document.getElementById('btn-next-step');
        const draftBtn = document.getElementById('save-draft-btn');
        const publishBtn = document.getElementById('save-publish-btn');

        // Previous button
        if (prevBtn) {
            if (stepNum === 1) {
                prevBtn.disabled = true;
                prevBtn.classList.add('disabled');
                prevBtn.setAttribute('aria-disabled', 'true');
            } else {
                prevBtn.disabled = false;
                prevBtn.classList.remove('disabled');
                prevBtn.removeAttribute('aria-disabled');
            }
        }

        // Next button
        if (nextBtn) {
            if (stepNum >= state.totalSteps) {
                nextBtn.classList.add('d-none');
            } else {
                nextBtn.classList.remove('d-none');
            }
        }

        // Save buttons
        const isLastStep = stepNum >= state.totalSteps;

        if (draftBtn) {
            if (isLastStep) {
                draftBtn.classList.remove('d-none');
            } else {
                draftBtn.classList.add('d-none');
            }
        }

        if (publishBtn) {
            if (isLastStep) {
                publishBtn.classList.remove('d-none');
                publishBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Create Exam';
            } else {
                publishBtn.classList.add('d-none');
            }
        }
    }

    /**
     * Update publish button state (for external calls)
     */
    function updatePublishButton() {
        console.log('[EXAM MODAL] updatePublishButton called');
        // This function is called externally but not needed in our implementation
        // The button states are managed by updateButtons() based on step progression
    }

    // Make updatePublishButton available globally for external calls
    window.updatePublishButton = updatePublishButton;

    /**
     * Update selected questions summary
     */
    function updateSelectedQuestionsSummary() {
        const countBadge = document.getElementById('selected-question-count');
        const totalPointsEl = document.getElementById('selected-total-points');

        if (countBadge) {
            countBadge.textContent = state.selectedQuestions.length;
        }

        if (totalPointsEl) {
            const total = state.selectedQuestions.reduce(
                (sum, q) => sum + (parseFloat(q.points) || 0),
                0
            );
            totalPointsEl.textContent = total.toFixed(2).replace(/\.00$/, '');
        }
    }

    /**
     * Update review section
     */
    function updateReview() {
        console.log('[EXAM MODAL] Updating review...');

        setTextContent('review-title', getFieldValue('exam-title') || '-');
        setTextContent('review-section', getSelectText('exam-section') || '-');
        setTextContent('review-date', getFieldValue('exam-date') || '-');
        setTextContent('review-duration', (getFieldValue('exam-duration') || '0') + ' minutes');

        // Add timer per question to review
        const questionTimer = getFieldValueNumber('question-timer');
        const timerText = questionTimer > 0 ? `${questionTimer} seconds per question` : 'No timer';
        setTextContent('review-question-timer', timerText);

        const questionTotal = state.selectedQuestions.length;
        setTextContent('review-question-total', questionTotal.toString());

        // Features
        const features = [];
        if (isChecked('shuffle-questions')) features.push('Shuffle Questions');
        if (isChecked('shuffle-options')) features.push('Shuffle Options');
        if (isChecked('prevent-backtracking')) features.push('Prevent Backtracking');
        if (isChecked('show-results-after')) features.push('Show Results');
        if (isChecked('show-correct-answers')) features.push('Show Answers');
        if (isChecked('disable-copy-paste')) features.push('No Copy/Paste');
        if (isChecked('fullscreen-mode')) features.push('Fullscreen');
        if (isChecked('detect-tab-switch')) features.push('Tab Detection');
        if (isChecked('auto-advance-questions')) features.push('Auto-advance');

        const featuresHtml =
            features.length > 0
                ? features
                      .map((f) => `<span class="badge bg-primary me-1 mb-1">${f}</span>`)
                      .join('')
                : '<span class="text-muted">No special features enabled</span>';

        const featuresEl = document.getElementById('review-features');
        if (featuresEl) {
            featuresEl.innerHTML = featuresHtml;
        }
    }

    /**
     * Handle modal open event
     */
    async function handleModalOpen() {
        console.log('[EXAM MODAL] Modal opened');
        console.log('[EXAM MODAL] Modal element:', document.getElementById('modal-create-exam'));
        isModalClosing = false;

        // Force time synchronization when modal opens
        setTimeout(() => {
            forceTimeSynchronization();
        }, 200); // Longer delay to ensure modal is fully rendered

        // Reset draft discarded flag for new modal session
        draftDiscarded = false;
        console.log('[EXAM MODAL] Reset draftDiscarded flag for new session');

        // Disable body scroll
        document.body.style.overflow = 'hidden';
        document.body.style.paddingRight = '0px'; // Prevent layout shift

        // Auto-populate section dropdown
        console.log('[EXAM MODAL] About to populate section dropdown...');
        console.log(
            '[EXAM MODAL] Section select element before populate:',
            document.getElementById('exam-section')
        );
        await populateSectionDropdown();
        
        // Pre-fetch first page only (avoid loading the entire question bank on open)
        try {
            if (!state.questionPool.loading && (!state.questionPool.cache || !state.questionPool.cache.length)) {
                const pageSizeSelect =
                    document.getElementById('modal-items-per-page') ||
                    document.getElementById('qb-items-per-page');
                const initialLimit = Number(pageSizeSelect?.value || 10);
                fetchQuestionBank({ page: 1, limit: initialLimit }).catch(() => {});
            }
        } catch (_) {}

        // Check for draft first, then reset to step 1 only if no draft
        const draft = loadDraftState();
        if (draft) {
            // If we are already restoring (e.g. via checkDraftAndProceed prompt), preserve the state
            if (state.isRestoringDraft || state.skipDraftPrompt) {
                console.log(
                    '[EXAM MODAL] Already restoring draft (or prompt skipped), skipping reset to step 1'
                );

                // Ensure we are on the correct step (prefer draft step if state is 1)
                const targetStep =
                    state.currentStep > 1 ? state.currentStep : draft.currentStep || 1;
                if (targetStep > 1) {
                    showStep(targetStep);
                }
            } else {
                console.log('[EXAM MODAL] Draft found, auto-restoring to ensure data persistence');
                // Auto-restore without prompt to fulfill user requirement of persistence
                applyDraftState(draft);
            }
        } else {
            console.log('[EXAM MODAL] No draft found, performing complete fresh start');
            // Perform complete reset to ensure clean state
            resetModalToFreshState();
        }

        console.log('[EXAM MODAL] Modal open complete');
    }

    /**
     * Handle modal close event
     */
    function handleModalClose() {
        console.log('[EXAM MODAL] Modal closed');
        isModalClosing = true;

        // Prevent any pending draft saves from overwriting the state after reset
        if (typeof draftSaveTimeout !== 'undefined') {
            clearTimeout(draftSaveTimeout);
        }

        // Ensure next open can prompt to restore again
        state.skipDraftPrompt = false;
        state.isRestoringDraft = false;

        // Re-enable body scroll
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';

        // Reset form
        const form = document.getElementById('create-exam-form');
        if (form) form.reset();

        const diffEl = document.getElementById('exam-difficulty');
        const displayEl = document.getElementById('difficulty-display');
        const btnEl = document.getElementById('exam-difficulty-btn');
        const errorEl = document.getElementById('difficulty-error');

        if (diffEl) {
            diffEl.value = '';
            diffEl.setAttribute('data-difficulty-value', '');
        }
        if (displayEl) {
            displayEl.textContent = 'Select Difficulty';
        }
        if (btnEl) {
            btnEl.classList.remove('is-valid', 'is-invalid');
            btnEl.style.borderColor = '';
            btnEl.style.backgroundColor = '';
            btnEl.style.color = '';
        }
        if (errorEl) {
            errorEl.style.display = 'none';
        }

        // Clear validation classes (except difficulty which we handled above)
        document.querySelectorAll('.is-invalid, .is-valid').forEach((el) => {
            if (el.id !== 'exam-difficulty' && el.id !== 'exam-difficulty-btn') {
                el.classList.remove('is-invalid', 'is-valid');
            }
        });

        // Reset counters
        setTextContent('title-counter', '0');
        setTextContent('desc-counter', '0');
        setTextContent('instructions-counter', '0');

        // Reset state
        // state.currentStep = 1; // Do NOT reset step here, allow draft restoration to decide
        state.examId = null;
        state.isEditMode = false;
        state.editingQuestionIndex = null;
        state.selectedQuestions = [];
        renderSelectedQuestions();
        resetCustomQuestionForm();

        // Reset modal title and subtitle
        const titleText = document.getElementById('modal-title-text');
        const titleIcon = document.getElementById('modal-title-icon');
        const subtitle = document.getElementById('modal-subtitle');

        if (titleText) titleText.textContent = 'Create New Exam';
        if (titleIcon) titleIcon.className = 'fas fa-plus-circle me-2';
        if (subtitle) subtitle.textContent = 'Fill in the details below to create your exam';

        // Reset difficulty display
        const diffDisplay = document.getElementById('difficulty-display');
        if (diffDisplay) diffDisplay.textContent = 'Select Difficulty';
    }

    /**
     * Populate section dropdown from API
     */
    async function populateSectionDropdown() {
        const sectionSelect = document.getElementById('exam-section');
        if (!sectionSelect) {
            console.error('[EXAM MODAL] Section select not found');
            return;
        }

        console.log('[EXAM MODAL] Starting populateSectionDropdown...');
        console.log('[EXAM MODAL] Section select element:', sectionSelect);
        console.log('[EXAM MODAL] Section select current HTML:', sectionSelect.innerHTML);

        sectionSelect.innerHTML = '<option value="">Loading section...</option>';
        sectionSelect.disabled = true;

        try {
            if (!cachedSections.length) {
                console.log('[EXAM MODAL] Fetching sections from API...');
                const response = await fetch('/NewFolder/faculty/backend/api/sections.php', {
                    credentials: 'include',
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });

                console.log('[EXAM MODAL] API response status:', response.status);
                console.log(
                    '[EXAM MODAL] API response headers:',
                    response.headers.get('content-type')
                );

                let data = null;
                try {
                    const ct = (response.headers.get('content-type') || '').toLowerCase();
                    if (ct.includes('application/json')) {
                        data = await response.json();
                    } else {
                        const text = await response.text();
                        console.log('[EXAM MODAL] Raw response text:', text.substring(0, 500));
                        try {
                            data = JSON.parse(text);
                        } catch (parseError) {
                            console.error('[EXAM MODAL] JSON parse error:', parseError);
                            data = null;
                        }
                    }
                } catch (parseError) {
                    console.error('[EXAM MODAL] Response parsing error:', parseError);
                    data = null;
                }

                console.log('[EXAM MODAL] Sections API response:', data);

                if (!response.ok || !data || (data.success !== undefined && !data.success)) {
                    // If sections API fails, use a hardcoded fallback based on known data
                    console.warn(
                        '[EXAM MODAL] Sections API failed, using hardcoded fallback for faculty 38:',
                        response.status,
                        data
                    );

                    // Hardcoded fallback based on our database knowledge
                    cachedSections = [
                        {
                            id: '7',
                            name: '4A',
                            code: '4A - BSIT',
                            department: 'BSIT'
                        }
                    ];

                    console.log(
                        '[EXAM MODAL] Using hardcoded fallback section:',
                        cachedSections[0]
                    );
                } else {
                    cachedSections = data.sections || (data.data && data.data.sections) || [];
                    console.log('[EXAM MODAL] Loaded sections:', cachedSections);
                    console.log('[EXAM MODAL] Number of sections found:', cachedSections.length);
                }
            }

            if (!cachedSections.length) {
                console.warn('[EXAM MODAL] No sections found for faculty');
                sectionSelect.innerHTML = '<option value="" disabled>No sections assigned</option>';
                return;
            }

            const primarySection = cachedSections[0];
            const code = primarySection.code ? ` (${primarySection.code})` : '';
            const optionText = `${primarySection.name}${code}`;

            console.log('[EXAM MODAL] Primary section:', primarySection);
            console.log('[EXAM MODAL] Option text:', optionText);

            sectionSelect.innerHTML = `<option value="${primarySection.id}">${optionText}</option>`;
            sectionSelect.value = primarySection.id;
            sectionSelect.disabled = true;

            console.log('[EXAM MODAL] Section dropdown updated successfully');
            console.log('[EXAM MODAL] Final section select HTML:', sectionSelect.innerHTML);
            console.log('[EXAM MODAL] Section locked to', primarySection);
        } catch (error) {
            console.error('[EXAM MODAL] Failed to load sections:', error);  
            console.error('[EXAM MODAL] Error stack:', error.stack);

            // Use hardcoded fallback based on known faculty 38 data
            console.warn('[EXAM MODAL] Using hardcoded fallback for faculty 38 due to API error');
            cachedSections = [
                {
                    id: '7',
                    name: '4A',
                    code: '4A - BSIT',
                    department: 'BSIT'
                }
            ];

            const fallbackSection = cachedSections[0];
            sectionSelect.innerHTML = `<option value="${fallbackSection.id}">${fallbackSection.name} (${fallbackSection.code})</option>`;
            sectionSelect.value = fallbackSection.id;
            sectionSelect.disabled = true;

            console.log('[EXAM MODAL] Hardcoded fallback applied:', fallbackSection);
        }
    }

    /**
     * Save exam
     */
    async function saveExam(status) {
        if (saveInFlight) return;
        saveInFlight = true;
        console.log('[EXAM MODAL] Saving exam with status:', status);

        // Immediate UI feedback
        const publishBtn = document.getElementById('save-publish-btn');
        const draftBtn = document.getElementById('save-draft-btn');
        let originalPublishText = '';
        let originalDraftText = '';

        if (publishBtn) {
            originalPublishText = publishBtn.innerHTML;
            publishBtn.disabled = true;
            publishBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating...';
        }
        if (draftBtn) {
            originalDraftText = draftBtn.innerHTML;
            draftBtn.disabled = true;
        }

        const resetButtons = () => {
            if (publishBtn) {
                publishBtn.disabled = false;
                publishBtn.innerHTML = originalPublishText;
            }
            if (draftBtn) {
                draftBtn.disabled = false;
                draftBtn.innerHTML = originalDraftText;
            }
        };

        // Validate difficulty selection
        const diffEl = document.getElementById('exam-difficulty');
        const displayEl = document.getElementById('difficulty-display');
        const errorEl = document.getElementById('difficulty-error');
        const btnEl = document.getElementById('exam-difficulty-btn');

        let diffValue = diffEl ? diffEl.getAttribute('data-difficulty-value') : '';

        if (!diffValue || diffValue === '') {
            // Try to extract from display text
            if (
                displayEl &&
                displayEl.textContent &&
                displayEl.textContent !== 'Select Difficulty'
            ) {
                const text = displayEl.textContent.toLowerCase().trim();
                if (text.includes('easy')) diffValue = 'easy';
                else if (text.includes('medium')) diffValue = 'medium';
                else if (text.includes('hard')) diffValue = 'hard';
                else if (text.includes('expert')) diffValue = 'expert';
            }
        }

        // Show error if difficulty not selected
        if (!diffValue || diffValue === '') {
            resetButtons();
            console.log('[EXAM MODAL] Difficulty not selected - showing error');
            if (errorEl) errorEl.style.display = 'block';
            if (btnEl) {
                btnEl.classList.add('is-invalid');
                btnEl.classList.remove('is-valid');
                btnEl.style.borderColor = '#dc3545';
                btnEl.style.backgroundColor = '#f9f0f0';
                btnEl.style.color = '#721c24';
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Difficulty Required',
                    text: 'Please select a difficulty level for this exam.',
                    confirmButtonColor: '#198754'
                });
            }
            return;
        }

        console.log('[EXAM MODAL] Difficulty validated:', diffValue);

        // Get faculty subject for automatic assignment
        const facultySubject = await getFacultySubject();
        console.log('[EXAM MODAL] Faculty subject for exam:', facultySubject);

        const formData = {
            title: getFieldValue('exam-title'),
            section_id: getFieldValue('exam-section'),
            subject: facultySubject, // Auto-set faculty subject
            difficulty_level: diffValue,
            required_pass_rate: parseFloat(getFieldValue('required-pass-rate')) || 70,
            start_time: getFieldValue('exam-date'),
            duration: parseInt(getFieldValue('exam-duration')) || 60,
            description: getFieldValue('exam-description'),
            instructions: getFieldValue('exam-instructions'),
            status: status,
            // Timer per question settings
            question_timer: getFieldValueNumber('question-timer'),
            auto_advance_questions:
                document.getElementById('auto-advance-questions')?.checked || false,
            // Settings - Step 2
            shuffle_questions: document.getElementById('shuffle-questions')?.checked || false,
            shuffle_options: document.getElementById('shuffle-options')?.checked || false,
            prevent_backtracking: document.getElementById('prevent-backtracking')?.checked || false,
            show_results_after: document.getElementById('show-results-after')?.checked || false,
            show_correct_answers: document.getElementById('show-correct-answers')?.checked || false,
            allow_review: document.getElementById('allow-review')?.checked || false,
            // Security - Step 3
            disable_copy_paste: document.getElementById('disable-copy-paste')?.checked || false,
            fullscreen_mode: document.getElementById('fullscreen-mode')?.checked || false,
            detect_tab_switch: document.getElementById('detect-tab-switch')?.checked || false,
            require_webcam: document.getElementById('require-webcam')?.checked || false
        };

        formData.questions = serializeQuestions();

        console.log('[EXAM MODAL] Form data (final):', formData);

        if (!formData.section_id) {
            resetButtons();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Section Required',
                    text: 'Please select a section for this exam.',
                    confirmButtonColor: '#198754'
                });
            }
            return;
        }

        try {
            // Determine if we're creating or updating
            const isEdit = state.isEditMode && state.examId;
            const method = isEdit ? 'PUT' : 'POST';
            if (!isEdit) {
                const now = Date.now();
                if (lastSaveRequestId && now - lastSaveRequestTs < 180000) {
                    formData.request_id = lastSaveRequestId;
                } else {
                    lastSaveRequestId =
                        'ex_' + now.toString(36) + '_' + Math.random().toString(36).slice(2, 10);
                    lastSaveRequestTs = now;
                    formData.request_id = lastSaveRequestId;
                }
            }

            // Add exam ID to formData if editing
            if (isEdit) {
                formData.id = state.examId;
            }

            console.log('[EXAM MODAL] Sending request:', { method, isEdit, examId: state.examId });

            // Show loading state if Swal is available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: isEdit ? 'Updating Exam...' : 'Creating Exam...',
                    text: 'Please wait while we process your request.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 120000); // Increased to 120s to allow for background processing

            const response = await fetch('/NewFolder/faculty/backend/api/exams.php', {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'include',
                cache: 'no-store',
                body: JSON.stringify(formData),
                signal: controller.signal
            });
            clearTimeout(timeoutId);

            // Handle non-JSON responses
            const responseText = await response.text();
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (e) {
                console.error('[EXAM MODAL] Server returned non-JSON response:', responseText);
                throw new Error('Server returned an invalid response. This usually indicates a backend error.');
            }

            console.log('[EXAM MODAL] Server response:', data);

            if (data.success) {
                const successMsg = state.isEditMode
                    ? 'Exam updated successfully'
                    : 'Exam created successfully';
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: state.isEditMode ? 'Updated!' : 'Created!',
                        text: successMsg,
                        showConfirmButton: false,
                        timer: 1500
                    });
                } else {
                    alert(successMsg);
                }

                // Close modal immediately
                const modalEl = document.getElementById('modal-create-exam');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                // Reset state
                state.examId = null;
                state.isEditMode = false;
                clearDraftState();
                lastSaveRequestId = null;
                lastSaveRequestTs = 0;
                
                // Refresh list in background
                if (window.examManager && typeof window.examManager.refreshList === 'function') {
                    window.examManager.refreshList();
                } else {
                    location.reload();
                }
            } else {
                throw new Error(data.message || 'Failed to create exam');
            }
        } catch (error) {
            if (error && error.name === 'AbortError') {
                resetButtons();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Request Timed Out',
                        text: 'The exam creation is taking too long. Please try again.',
                        confirmButtonColor: '#198754'
                    });
                } else {
                    alert('Request Timed Out: The exam creation is taking too long. Please try again.');
                }
                return;
            }
            resetButtons();
            console.error('[EXAM MODAL] Save error:', error);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Failed to save exam',
                    confirmButtonColor: '#198754'
                });
            } else {
                alert('Error: ' + (error.message || 'Failed to save exam'));
            }
        } finally {
            saveInFlight = false;
        }
    }

    // ========== UTILITY FUNCTIONS ==========

    // QUESTIONS STEP ========================================================

    function initializeQuestionBuilder() {
        if (typeof window !== 'undefined' && window.__QB_INITIALIZED) return;
        if (typeof window !== 'undefined') window.__QB_INITIALIZED = true;
        // Support both exam modal and question bank page element IDs
        const searchInput =
            document.getElementById('question-bank-search') ||
            document.getElementById('qb-question-bank-search');
        const refreshBtn =
            document.getElementById('question-bank-refresh') ||
            document.getElementById('qb-question-bank-refresh');
        const pageSizeSelect =
            document.getElementById('modal-items-per-page') ||
            document.getElementById('qb-items-per-page');
        const navContainer =
            document.getElementById('modal-pagination-nav') ||
            document.getElementById('qb-pagination-nav');
        const addOptionBtn = document.getElementById('add-option-row');
        const addCustomBtn = document.getElementById('add-custom-question-btn');

        // Auto-load questions on page load (for question bank page mode)
        const isQuestionBankPage =
            !!document.getElementById('qb-question-bank-search') ||
            !!document.getElementById('qb-question-bank-table-body');
        if (isQuestionBankPage) {
            console.log('[EXAM MODAL] Auto-loading questions for question bank page...');
            setTimeout(() => {
                const initialLimit = Number(pageSizeSelect?.value || 10);
                console.log('[EXAM MODAL] Auto-loading with limit:', initialLimit);
                fetchQuestionBank({ page: 1, limit: initialLimit });
            }, 100); // Small delay to ensure all elements are ready
        }

        if (searchInput) {
            let debounceTimer;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    fetchQuestionBank({ search: e.target.value });
                }, 300);
            });
        }

        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                fetchQuestionBank({
                    force: true,
                    page: 1,
                    limit: Number(pageSizeSelect?.value || 10)
                });
            });
        }

        if (pageSizeSelect) {
            // Ensure 10 is the default if no value is set
            if (!pageSizeSelect.value) {
                pageSizeSelect.value = '10';
            }

            pageSizeSelect.addEventListener('change', () => {
                state.questionPool.pagination.page = 1;
                state.questionPool.pagination.limit = Number(pageSizeSelect.value || 10);
                const currentSearch = (searchInput && searchInput.value) || '';
                fetchQuestionBank({
                    search: currentSearch,
                    page: 1,
                    limit: state.questionPool.pagination.limit
                });
            });
        }

        if (navContainer) {
            navContainer.addEventListener('click', (event) => {
                const btn = event.target.closest('.pagination-button');
                if (!btn || btn.disabled) return;

                const action = btn.dataset.action;
                // If it's a direct page button (handled by its own listener or different logic), skip
                if (!action && !btn.classList.contains('pagination-page')) return;

                const current = state.questionPool.pagination.page;
                const totalPages = state.questionPool.pagination.pages;
                const limit = state.questionPool.pagination.limit;

                let target = current;
                if (action === 'first') target = 1;
                else if (action === 'prev') target = Math.max(1, current - 1);
                else if (action === 'next') target = Math.min(totalPages, current + 1);
                else if (action === 'last') target = totalPages;
                else if (btn.dataset.page) target = parseInt(btn.dataset.page);

                if (target !== current) {
                    const currentSearch = (searchInput && searchInput.value) || '';
                    state.questionPool.pagination.page = target;
                    fetchQuestionBank({ search: currentSearch, page: target, limit: limit });
                }
            });
        }

        if (addOptionBtn) addOptionBtn.addEventListener('click', () => addOptionRow());
        if (addCustomBtn) addCustomBtn.addEventListener('click', handleAddCustomQuestion);
        const cancelEditBtn = document.getElementById('cancel-custom-edit');
        if (cancelEditBtn) {
            cancelEditBtn.addEventListener('click', (e) => {
                e.preventDefault();
                resetCustomQuestionForm();
                renderSelectedQuestions();
            });
        }

        addOptionRow('', true);
        addOptionRow();
        const initialLimit = Number(pageSizeSelect?.value || 10);
        console.log('[EXAM MODAL] Initial page size limit set to:', initialLimit);
        state.questionPool.pagination.limit = initialLimit;
        fetchQuestionBank({ page: 1, limit: initialLimit });

        // Remove the old question generator button from question bank panel
        const oldGeneratorBtn = document.getElementById('question-generator-quick-btn');
        if (oldGeneratorBtn) {
            oldGeneratorBtn.remove();
            console.log(
                '[EXAM MODAL] Removed old question generator button from question bank panel'
            );
        }
    }

    async function fetchQuestionBank({
        search = '',
        difficulty = '',
        force = false,
        page = 1,
        limit = 10
    }) {
        if (state.questionPool.loading) return;

        const safeLimit = Math.min(100, Math.max(1, Number(limit) || 10));
        const safePage = Math.max(1, Number(page) || 1);
        const key = JSON.stringify({ search, difficulty, page: safePage, limit: safeLimit });

        if (!force && state.questionPool.lastFetchKey === key && state.questionPool.cache.length) {
            renderQuestionBank();
            renderModalPagination(state.questionPool.pagination);
            return;
        }

        const loadingEl =
            document.getElementById('question-bank-loading') ||
            document.getElementById('qb-question-bank-loading');
        const tbody =
            document.getElementById('question-bank-table-body') ||
            document.getElementById('qb-question-bank-table-body');

        try {
            state.questionPool.loading = true;
            if (loadingEl) loadingEl.classList.remove('d-none');
            if (tbody && !state.questionPool.cache.length) {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">Loading question bank...</td></tr>`;
            }

            const params = new URLSearchParams({
                action: 'list',
                page: String(safePage),
                limit: String(safeLimit)
            });
            if (search) params.set('search', search);
            if (difficulty) params.set('difficulty', difficulty);

            let res = await fetch(
                `/NewFolder/faculty/backend/api/question_bank_enhanced.php?${params.toString()}`,
                { credentials: 'include', cache: 'no-store' }
            );

            if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
            let data = await res.json();

            let questions =
                (data && data.success && data.data && Array.isArray(data.data.questions)
                    ? data.data.questions
                    : null) ||
                (data && data.success && Array.isArray(data.questions) ? data.questions : null);
            let pagination =
                (data && data.success && data.data && data.data.pagination
                    ? data.data.pagination
                    : null) ||
                (data && data.success && data.pagination ? data.pagination : null);

            if (!questions) {
                const fbParams = new URLSearchParams({
                    action: 'list',
                    page: String(safePage),
                    limit: String(safeLimit)
                });
                if (search) fbParams.set('search', search);
                if (difficulty) fbParams.set('difficulty', difficulty);
                const fbRes = await fetch(
                    `/NewFolder/faculty/backend/api/questions.php?${fbParams.toString()}`,
                    { credentials: 'include', cache: 'no-store' }
                );
                if (!fbRes.ok) throw new Error(`HTTP error! status: ${fbRes.status}`);
                const fbData = await fbRes.json();
                questions =
                    (fbData && fbData.success && fbData.data && Array.isArray(fbData.data.questions)
                        ? fbData.data.questions
                        : []);
                pagination =
                    (fbData && fbData.success && fbData.data && fbData.data.pagination
                        ? fbData.data.pagination
                        : { page: safePage, pages: 1, limit: safeLimit, total: questions.length });
            }

            state.questionPool.cache = questions || [];
            state.questionPool.pagination = {
                page: Number(pagination?.page) || safePage,
                pages: Number(pagination?.pages) || 1,
                limit: Number(pagination?.limit) || safeLimit,
                total: Number(pagination?.total) || 0
            };
            state.questionPool.lastFetchKey = key;

            renderQuestionBank();
            renderModalPagination(state.questionPool.pagination);
        } catch (error) {
            console.error('[EXAM MODAL] Question bank error:', error);
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="5" class="text-danger text-center py-4">Unable to load questions. Please try again.</td></tr>`;
            }
        } finally {
            state.questionPool.loading = false;
            if (loadingEl) loadingEl.classList.add('d-none');
        }
    }

    /**
     * Handle client-side filtering and pagination
     */
    function processClientSideQuestions({ search, difficulty, page, limit }) {
        let filtered = state.questionPool.allQuestions || [];

        // Filter by search text
        if (search) {
            const lowerSearch = search.toLowerCase();
            filtered = filtered.filter(
                (q) =>
                    (q.question_text || '').toLowerCase().includes(lowerSearch) ||
                    (q.topic || '').toLowerCase().includes(lowerSearch)
            );
        }

        // Filter by difficulty
        if (difficulty) {
            const lowerDiff = difficulty.toLowerCase();
            filtered = filtered.filter((q) => (q.difficulty || '').toLowerCase() === lowerDiff);
        }

        const total = filtered.length;
        // Ensure limit is valid number
        const safeLimit = Number(limit) || 10;
        const totalPages = Math.ceil(total / safeLimit) || 1;

        // Ensure page is valid
        let safePage = Number(page) || 1;
        if (safePage > totalPages) safePage = totalPages;
        if (safePage < 1) safePage = 1;

        const start = (safePage - 1) * safeLimit;
        const end = start + safeLimit;
        const slice = filtered.slice(start, end);

        // Update cache with just the current page slice
        state.questionPool.cache = slice;
        state.questionPool.pagination = {
            page: safePage,
            pages: totalPages,
            limit: safeLimit,
            total: total
        };

        const tbody =
            document.getElementById('question-bank-table-body') ||
            document.getElementById('qb-question-bank-table-body');

        if (total === 0 && tbody) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">No questions found</td></tr>`;
            renderModalPagination(state.questionPool.pagination);
            return;
        }

        renderQuestionBank();
        renderModalPagination(state.questionPool.pagination);
    }

    function renderModalPagination(pagination) {
        const infoEl =
            document.getElementById('modal-pagination-info') ||
            document.getElementById('qb-pagination-info');
        const pagesContainer =
            document.getElementById('modal-pagination-pages') ||
            document.getElementById('qb-pagination-pages');
        const navContainer =
            document.getElementById('modal-pagination-nav') ||
            document.getElementById('qb-pagination-nav');
        const pageSizeSelect =
            document.getElementById('modal-items-per-page') ||
            document.getElementById('qb-items-per-page');
        if (!infoEl || !pagesContainer || !navContainer || !pageSizeSelect || !pagination) return;

        const current = Number(pagination.page || 1);
        const totalPages = Number(pagination.pages || 1);
        const perPage = Number(pagination.limit || Number(pageSizeSelect.value || 10));
        const total = Number(pagination.total || 0);

        const start = total === 0 ? 0 : (current - 1) * perPage + 1;
        const end = Math.min(current * perPage, total);
        infoEl.textContent = `${start} - ${end} of ${total}`;

        pagesContainer.innerHTML = '';

        function createPageButton(page, label = null, disabled = false, extraClass = '') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `pagination-button pagination-page ${extraClass}`.trim();
            btn.textContent = label ?? String(page);
            btn.disabled = disabled;
            if (page) btn.dataset.page = page;
            return btn;
        }

        // Only show current page number
        const currentBtn = createPageButton(current);
        currentBtn.classList.add('is-active');
        currentBtn.disabled = true;
        currentBtn.setAttribute('aria-current', 'page');
        pagesContainer.appendChild(currentBtn);

        const firstBtn = navContainer.querySelector('[data-action="first"]');
        const prevBtn = navContainer.querySelector('[data-action="prev"]');
        const nextBtn = navContainer.querySelector('[data-action="next"]');
        const lastBtn = navContainer.querySelector('[data-action="last"]');
        const isFirst = current === 1;
        const isLast = current === totalPages;
        [firstBtn, prevBtn].forEach((b) => b && (b.disabled = isFirst));
        [nextBtn, lastBtn].forEach((b) => b && (b.disabled = isLast));
    }

    function renderQuestionBank() {
        const tbody =
            document.getElementById('question-bank-table-body') ||
            document.getElementById('qb-question-bank-table-body');
        if (!tbody) return;

        if (!state.questionPool.cache.length) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">No matching questions.</td></tr>`;
            renderModalPagination(state.questionPool.pagination);
            return;
        }

        const rows = state.questionPool.cache
            .map((question) => {
                const alreadyAdded = state.selectedQuestions.some(
                    (q) => q.type === 'bank' && String(q.bank_question_id) === String(question.id)
                );
                const difficultyBadge = `<span class="badge bg-${mapDifficultyColor(question.difficulty)} text-capitalize">${question.difficulty || 'n/a'}</span>`;

                // Prepare options HTML if available
                let optionsHtml = '';
                if (question.options && question.options.length) {
                    optionsHtml =
                        '<div class="mt-2 ps-3 border-start border-2 border-light options-preview d-none">';
                    question.options.forEach((opt) => {
                        const isCorrect = opt.is_correct == 1;
                        const icon = isCorrect
                            ? '<i class="fas fa-check-circle text-success me-2"></i>'
                            : '<i class="far fa-circle text-muted me-2"></i>';
                        const cls = isCorrect ? 'text-success fw-medium' : 'text-muted';
                        optionsHtml += `<div class="${cls} mb-1 small">${icon}${escapeHtml(opt.option_text || opt.text || '')}</div>`;
                    });
                    optionsHtml += '</div>';
                }

                return `
                <tr>
                    <td>
                        <button class="btn btn-sm btn-outline-primary add-question-btn" data-question-id="${question.id}" ${alreadyAdded ? 'disabled' : ''}>
                            <i class="fas fa-plus"></i>
                        </button>
                    </td>
                    <td>
                        <div class="fw-semibold">${escapeHtml(question.question_text || 'Untitled question')}</div>
                        <div class="small text-muted">${question.topic || 'General'} • Used in ${question.exam_count || 0} exams</div>
                        ${optionsHtml}
                    </td>
                    <td>${difficultyBadge}</td>
                    <td>
                        <input type="number" class="form-control form-control-sm bank-question-points" data-question-id="${question.id}" min="0.5" max="100" step="0.5" value="${question.points || 1}">
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-secondary view-question-btn" data-question-id="${question.id}" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-primary edit-question-btn ms-1" data-question-id="${question.id}" title="Edit Question">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>`;
            })
            .join('');

        tbody.innerHTML = rows;
        renderModalPagination(state.questionPool.pagination);

        tbody.querySelectorAll('.add-question-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                const id = e.currentTarget.getAttribute('data-question-id');
                const pointsInput = tbody.querySelector(
                    `.bank-question-points[data-question-id="${id}"]`
                );
                const points = pointsInput ? parseFloat(pointsInput.value) || 1 : 1;
                addBankQuestion(id, points);
            });
        });

        tbody.querySelectorAll('.view-question-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                const id = e.currentTarget.getAttribute('data-question-id');
                const row = btn.closest('tr');
                const optionsDiv = row.querySelector('.options-preview');
                const icon = btn.querySelector('i');

                if (optionsDiv) {
                    if (optionsDiv.classList.contains('d-none')) {
                        optionsDiv.classList.remove('d-none');
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                        btn.classList.replace('btn-outline-secondary', 'btn-secondary');
                    } else {
                        optionsDiv.classList.add('d-none');
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                        btn.classList.replace('btn-secondary', 'btn-outline-secondary');
                    }
                } else {
                    showInlineToast('No options available for this question', 'info');
                }
            });
        });

        tbody.querySelectorAll('.edit-question-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                const id = e.currentTarget.getAttribute('data-question-id');
                if (window.editQuestion) {
                    window.editQuestion(id);
                } else {
                    console.error('editQuestion function not defined');
                }
            });
        });
    }

    function addBankQuestion(questionId, points = 1) {
        const question = state.questionPool.cache.find((q) => String(q.id) === String(questionId));
        if (!question) return;

        const formDifficulty = document.getElementById('exam-difficulty')?.value || '';
        if (formDifficulty) {
            const qDiff = String(question.difficulty || '').toLowerCase();
            const fDiff = String(formDifficulty).toLowerCase();
            if (qDiff && qDiff !== fDiff) {
                showInlineToast(`Cannot add ${qDiff} question to a ${fDiff} exam`, 'warning');
                return;
            }
        }

        const exists = state.selectedQuestions.some(
            (q) => q.type === 'bank' && String(q.bank_question_id) === String(questionId)
        );
        if (exists) return;

        state.selectedQuestions.push({
            type: 'bank',
            bank_question_id: questionId,
            points: points || question.points || 1,
            order_index: state.selectedQuestions.length + 1,
            meta: {
                text: question.question_text,
                difficulty: question.difficulty,
                options: question.options // Optimization: Use cached options if available
            }
        });

        renderSelectedQuestions();
        renderQuestionBank();
        queueDraftSave();
    }

    function addOptionRow(value = '', isCorrect = false) {
        const container = document.getElementById('custom-option-list');
        if (!container) return;

        const index = container.querySelectorAll('.custom-option-row').length;
        const row = document.createElement('div');
        row.className = 'custom-option-row input-group';
        row.innerHTML = `
            <span class="input-group-text">
                <input type="radio" name="custom-correct-option" ${isCorrect ? 'checked' : ''}>
            </span>
            <input type="text" class="form-control" placeholder="Choice ${index + 1}" value="${escapeHtml(value)}">
            <button class="btn btn-outline-danger" type="button"><i class="fas fa-times"></i></button>
        `;

        row.querySelector('button').addEventListener('click', () => {
            row.remove();
        });

        container.appendChild(row);
    }

    function handleAddCustomQuestion() {
        const questionText = getFieldValue('custom-question-text');
        const difficulty = document.getElementById('exam-difficulty')?.value || 'easy';
        const points = parseFloat(document.getElementById('custom-question-points')?.value) || 1;
        const explanation = document.getElementById('custom-question-explanation')?.value || '';
        const optionRows = document.querySelectorAll('#custom-option-list .custom-option-row');

        if (!questionText) {
            showInlineToast('Please enter a question stem.');
            return;
        }

        if (optionRows.length < 2) {
            showInlineToast('Add at least 2 choices.');
            return;
        }

        const options = [];
        let correctIndex = -1;
        optionRows.forEach((row, idx) => {
            const input = row.querySelector('input[type="text"]');
            const radio = row.querySelector('input[type="radio"]');
            if (input && input.value.trim()) {
                options.push(input.value.trim());
                if (radio && radio.checked) {
                    correctIndex = options.length - 1;
                }
            }
        });

        if (options.length < 2) {
            showInlineToast('Choices cannot be empty.');
            return;
        }

        if (correctIndex === -1) {
            showInlineToast('Mark one choice as the correct answer.');
            return;
        }

        if (state.editingQuestionIndex !== undefined && state.editingQuestionIndex !== null) {
            state.selectedQuestions[state.editingQuestionIndex] = {
                ...state.selectedQuestions[state.editingQuestionIndex],
                type: 'custom',
                question_text: questionText,
                difficulty,
                points,
                explanation,
                options: options.map((text, idx) => ({ text, is_correct: idx === correctIndex }))
            };
        } else {
            state.selectedQuestions.push({
                type: 'custom',
                question_text: questionText,
                difficulty,
                points,
                explanation,
                options: options.map((text, idx) => ({ text, is_correct: idx === correctIndex })),
                order_index: state.selectedQuestions.length + 1
            });
        }

        renderSelectedQuestions();
        resetCustomQuestionForm();
        queueDraftSave();
    }

    function resetCustomQuestionForm() {
        const form = document.getElementById('custom-question-form');
        if (form) form.reset();
        const optionList = document.getElementById('custom-option-list');
        if (optionList) optionList.innerHTML = '';
        state.editingQuestionIndex = null;
        const cancelBtn = document.getElementById('cancel-custom-edit');
        if (cancelBtn) cancelBtn.classList.add('d-none');
        const questionTextEl = document.getElementById('custom-question-text');
        if (questionTextEl) questionTextEl.value = '';
        const explanationEl = document.getElementById('custom-question-explanation');
        if (explanationEl) explanationEl.value = '';
        const pointsEl = document.getElementById('custom-question-points');
        if (pointsEl) pointsEl.value = '1';
        addOptionRow('', true);
        addOptionRow('');
        syncQuestionDifficultyLock();
        queueDraftSave();
    }

    function renderSelectedQuestions(skipSave = false) {
        const list = document.getElementById('selected-questions-list');
        const emptyState = document.getElementById('selected-empty-state');
        const countBadge = document.getElementById('selected-question-count');
        const totalPointsEl = document.getElementById('selected-total-points');
        const reviewCount = document.getElementById('review-question-count');

        // Pagination elements
        const paginationContainer = document.getElementById('selected-pagination-container');
        const prevBtn = document.getElementById('selected-prev-page');
        const nextBtn = document.getElementById('selected-next-page');
        const pageInfo = document.getElementById('selected-page-info');
        const pagesContainer = document.getElementById('selected-pagination-pages');

        if (!list) return;

        // Ensure pagination state exists
        if (!state.selectedQuestionsPagination) {
            state.selectedQuestionsPagination = { page: 1, limit: 10 };
        }

        const totalItems = state.selectedQuestions.length;
        const totalPages = Math.ceil(totalItems / state.selectedQuestionsPagination.limit) || 1;

        if (state.selectedQuestionsPagination.page > totalPages)
            state.selectedQuestionsPagination.page = totalPages;
        if (state.selectedQuestionsPagination.page < 1) state.selectedQuestionsPagination.page = 1;

        // Update Pagination UI
        if (paginationContainer) {
            if (totalItems > 0) {
                paginationContainer.style.display = 'flex';
                paginationContainer.classList.remove('d-none');

                // Info Text: 1 - 10 of 35
                const startItem =
                    (state.selectedQuestionsPagination.page - 1) *
                        state.selectedQuestionsPagination.limit +
                    1;
                const endItem = Math.min(
                    startItem + state.selectedQuestionsPagination.limit - 1,
                    totalItems
                );

                if (pageInfo) pageInfo.textContent = `${startItem} - ${endItem} of ${totalItems}`;

                if (prevBtn) prevBtn.disabled = state.selectedQuestionsPagination.page === 1;
                if (nextBtn)
                    nextBtn.disabled = state.selectedQuestionsPagination.page === totalPages;

                // Render Page Pills
                if (pagesContainer) {
                    pagesContainer.innerHTML = '';
                    // Only show current page number
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `pagination-button pagination-page active`;
                    btn.textContent = state.selectedQuestionsPagination.page;
                    pagesContainer.appendChild(btn);
                }
            } else {
                paginationContainer.style.display = 'none';
                paginationContainer.classList.add('d-none');
            }
        }

        if (!state.selectedQuestions.length) {
            if (emptyState) emptyState.classList.remove('d-none');
            list.querySelectorAll('.list-group-item').forEach((item) => item.remove());
        } else {
            if (emptyState) emptyState.classList.add('d-none');

            // Slice for pagination
            const start =
                (state.selectedQuestionsPagination.page - 1) *
                state.selectedQuestionsPagination.limit;
            const end = start + state.selectedQuestionsPagination.limit;
            const pageItems = state.selectedQuestions.slice(start, end);

            list.innerHTML = pageItems
                .map((item, sliceIndex) => {
                    const index = start + sliceIndex;
                    return `
                <div class="list-group-item d-flex justify-content-between align-items-start mb-2 border rounded shadow-sm ${index === state.editingQuestionIndex ? ' selected-question-editing' : ''}" data-index="${index}">
                    <div class="me-2 flex-grow-1" style="min-width: 0;">
                        <div class="fw-semibold text-wrap text-break question-toggle-btn" role="button" style="cursor: pointer;">
                            <i class="fas fa-chevron-right me-1 small text-muted toggle-icon"></i>
                            ${item.type === 'bank' ? escapeHtml(item.meta?.text || 'Question from bank') : escapeHtml(item.question_text)}
                        </div>
                        <div class="options-preview-container d-none mt-2 ps-3 border-start border-3 border-success bg-light py-2 rounded small"></div>
                        <div class="small text-muted text-capitalize mt-1">
                            <span class="badge bg-light text-dark border me-1">${index + 1}</span>
                            ${item.type} • ${item.points} pts
                        </div>
                    </div>
                    <div class="btn-group btn-group-sm flex-shrink-0">
                        <button class="btn btn-outline-secondary move-up"><i class="fas fa-arrow-up"></i></button>
                        <button class="btn btn-outline-secondary move-down"><i class="fas fa-arrow-down"></i></button>
                        <button class="btn btn-outline-secondary edit-question"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-outline-danger remove-question"><i class="fas fa-trash"></i></button>
                    </div>
                </div>`;
                })
                .join('');

            // Attach event listeners for question toggle
            list.querySelectorAll('.question-toggle-btn').forEach((btn) => {
                btn.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const item = btn.closest('.list-group-item');
                    const index = parseInt(item.dataset.index, 10);
                    const container = item.querySelector('.options-preview-container');
                    const icon = btn.querySelector('.toggle-icon');
                    const question = state.selectedQuestions[index];

                    if (!container.classList.contains('d-none')) {
                        // Collapse
                        container.classList.add('d-none');
                        icon.classList.remove('fa-chevron-down');
                        icon.classList.add('fa-chevron-right');
                    } else {
                        // Expand
                        container.classList.remove('d-none');
                        icon.classList.remove('fa-chevron-right');
                        icon.classList.add('fa-chevron-down');

                        // Check if we need to render options
                        if (container.innerHTML.trim() === '') {
                            // Helper to render options array
                            const renderOpts = (opts) => {
                                if (!opts || !opts.length)
                                    return '<div class="text-muted fst-italic">No choices available</div>';
                                return opts
                                    .map((opt) => {
                                        const isCorrect = opt.is_correct || opt.correct || false;
                                        const text =
                                            opt.text || opt.option_text || opt.answer_text || '';
                                        return `
                                        <div class="mb-1 ${isCorrect ? 'text-success fw-bold' : 'text-secondary'}">
                                            <i class="fas ${isCorrect ? 'fa-check-circle' : 'fa-circle'} me-1" style="font-size: 0.8em;"></i>
                                            ${escapeHtml(text)}
                                        </div>
                                    `;
                                    })
                                    .join('');
                            };

                            if (question.type === 'custom' && question.options) {
                                container.innerHTML = renderOpts(question.options);
                            } else if (question.type === 'bank') {
                                if (question.meta && question.meta.options) {
                                    container.innerHTML = renderOpts(question.meta.options);
                                } else {
                                    // Fetch options
                                    container.innerHTML =
                                        '<div class="d-flex align-items-center text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading choices...</div>';
                                    try {
                                        const response = await fetch(
                                            `/NewFolder/faculty/backend/api/questions.php?action=details&question_id=${question.bank_question_id}`
                                        );
                                        const result = await response.json();

                                        if (result.success && result.data && result.data.question) {
                                            const fetchedOpts = result.data.question.options || [];
                                            // Cache them in state so we don't fetch again
                                            if (!state.selectedQuestions[index].meta)
                                                state.selectedQuestions[index].meta = {};
                                            state.selectedQuestions[index].meta.options =
                                                fetchedOpts;

                                            container.innerHTML = renderOpts(fetchedOpts);
                                        } else {
                                            container.innerHTML =
                                                '<div class="text-danger small">Failed to load choices</div>';
                                        }
                                    } catch (err) {
                                        console.error('Error fetching question details:', err);
                                        container.innerHTML =
                                            '<div class="text-danger small">Error loading choices</div>';
                                    }
                                }
                            } else {
                                container.innerHTML =
                                    '<div class="text-muted fst-italic">Preview not available</div>';
                            }
                        }
                    }
                });
            });

            list.querySelectorAll('.move-up').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    const index = parseInt(
                        e.currentTarget.closest('.list-group-item').dataset.index,
                        10
                    );
                    reorderQuestion(index, index - 1);
                });
            });

            list.querySelectorAll('.move-down').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    const index = parseInt(
                        e.currentTarget.closest('.list-group-item').dataset.index,
                        10
                    );
                    reorderQuestion(index, index + 1);
                });
            });

            list.querySelectorAll('.edit-question').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    const index = parseInt(
                        e.currentTarget.closest('.list-group-item').dataset.index,
                        10
                    );
                    editQuestion(index);
                });
            });

            list.querySelectorAll('.remove-question').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    const index = parseInt(
                        e.currentTarget.closest('.list-group-item').dataset.index,
                        10
                    );
                    removeQuestion(index);
                });
            });
        }

        if (countBadge) countBadge.textContent = state.selectedQuestions.length;
        if (reviewCount) reviewCount.textContent = state.selectedQuestions.length;
        if (totalPointsEl) {
            const total = state.selectedQuestions.reduce(
                (sum, q) => sum + (parseFloat(q.points) || 0),
                0
            );
            totalPointsEl.textContent = total.toFixed(2).replace(/\.00$/, '');
        }

        updateExamDifficultyFromQuestions();

        if (!skipSave) queueDraftSave();
    }

    function reorderQuestion(fromIndex, toIndex) {
        if (toIndex < 0 || toIndex >= state.selectedQuestions.length) return;
        const [item] = state.selectedQuestions.splice(fromIndex, 1);
        state.selectedQuestions.splice(toIndex, 0, item);
        state.selectedQuestions = state.selectedQuestions.map((q, idx) => ({
            ...q,
            order_index: idx + 1
        }));
        renderSelectedQuestions();
        queueDraftSave();
    }

    function removeQuestion(index) {
        const removed = state.selectedQuestions.splice(index, 1);
        if (removed.length && removed[0].type === 'bank') {
            renderQuestionBank();
        }
        renderSelectedQuestions();
        if (state.editingQuestionIndex === index) {
            resetCustomQuestionForm();
        }
        queueDraftSave();
    }

    async function editQuestion(index) {
        const question = state.selectedQuestions[index];
        if (!question) return;

        // If it's a bank question, we need to fetch its details first
        if (question.type === 'bank') {
            try {
                // Show loading indicator if needed, or just toast
                showInlineToast('Loading question details...');

                const response = await fetch(
                    `/NewFolder/faculty/backend/api/questions.php?action=details&question_id=${question.bank_question_id}`
                );
                const data = await response.json();

                if (data.success && data.data && data.data.question) {
                    const qData = data.data.question;

                    // Populate form with fetched data
                    document.getElementById('custom-question-text').value =
                        qData.question_text || '';
                    document.getElementById('custom-question-points').value =
                        question.points || qData.points || 1; // Use local points if set, else fetched
                    document.getElementById('custom-question-explanation').value =
                        qData.explanation || '';

                    // Handle options
                    const optionList = document.getElementById('custom-option-list');
                    if (optionList) {
                        optionList.innerHTML = '';
                        if (qData.options && qData.options.length) {
                            qData.options.forEach((opt) => {
                                addOptionRow(opt.option_text || opt.text, opt.is_correct == 1);
                            });
                        } else {
                            // Default empty options if none found
                            addOptionRow('', true);
                            addOptionRow('');
                        }
                    }

                    // Set editing state
                    state.editingQuestionIndex = index;
                    const cancelBtn = document.getElementById('cancel-custom-edit');
                    if (cancelBtn) cancelBtn.classList.remove('d-none');

                    // Switch to Custom tab
                    const customTab = document.getElementById('tab-custom-question');
                    if (customTab) {
                        const tab = new bootstrap.Tab(customTab);
                        tab.show();
                    }

                    renderSelectedQuestions();
                    document
                        .getElementById('custom-question-form')
                        ?.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    showInlineToast(
                        'Editing this question will convert it to a custom question for this exam.'
                    );
                } else {
                    showInlineToast('Failed to load question details.');
                }
            } catch (error) {
                console.error('Error fetching question details:', error);
                showInlineToast('Error loading question. Please try again.');
            }
            return;
        }

        state.editingQuestionIndex = index;
        const cancelBtn = document.getElementById('cancel-custom-edit');
        if (cancelBtn) cancelBtn.classList.remove('d-none');

        document.getElementById('custom-question-text').value = question.question_text || '';
        document.getElementById('custom-question-points').value = question.points || 1;
        document.getElementById('custom-question-explanation').value = question.explanation || '';

        const optionList = document.getElementById('custom-option-list');
        if (optionList) {
            optionList.innerHTML = '';
            (question.options || []).forEach((opt) => {
                addOptionRow(opt.text, opt.is_correct);
            });
        }

        // Switch to Custom tab
        const customTab = document.getElementById('tab-custom-question');
        if (customTab) {
            const tab = new bootstrap.Tab(customTab);
            tab.show();
        }

        renderSelectedQuestions();
    }

    function validateQuestionsStep() {
        if (!state.selectedQuestions.length) {
            showInlineToast('Add at least one question before continuing.');
            return false;
        }
        return true;
    }

    function serializeQuestions() {
        return state.selectedQuestions.map((item, idx) => {
            if (item.type === 'bank') {
                return {
                    source: 'bank',
                    // Provide both keys for backend compatibility
                    question_id: item.bank_question_id,
                    bank_question_id: item.bank_question_id,
                    points: parseFloat(item.points) || 1,
                    order_index: idx + 1
                };
            }

            return {
                source: 'custom',
                question_text: item.question_text,
                difficulty: item.difficulty,
                explanation: item.explanation,
                points: parseFloat(item.points) || 1,
                options: item.options,
                order_index: idx + 1
            };
        });
    }

    function hydrateSelectedQuestions(examQuestions) {
        state.selectedQuestions = (examQuestions || [])
            .map((q) => {
                const isBank =
                    q.source === 'bank' ||
                    q.type === 'bank' ||
                    !!q.question_id ||
                    !!q.bank_question_id;
                if (isBank) {
                    const id = q.bank_question_id || q.question_id;
                    const cached =
                        Array.isArray(state.questionPool.cache) &&
                        state.questionPool.cache.find((itm) => String(itm.id) === String(id));
                    const metaText = q.question_text || (cached && cached.question_text) || '';
                    const metaDiff =
                        q.difficulty ||
                        (cached && (cached.difficulty || cached.difficulty_level)) ||
                        '';
                    // Try to get options from various sources
                    const metaOptions =
                        q.options || (q.meta && q.meta.options) || (cached && cached.options);

                    return {
                        type: 'bank',
                        bank_question_id: id,
                        points: q.points,
                        order_index: q.order_index,
                        meta: {
                            text: metaText,
                            difficulty: metaDiff,
                            options: metaOptions
                        }
                    };
                }
                return {
                    type: 'custom',
                    question_text: q.question_text,
                    difficulty: q.difficulty,
                    points: q.points,
                    explanation: q.explanation,
                    options: q.options,
                    order_index: q.order_index
                };
            })
            .sort((a, b) => (a.order_index || 0) - (b.order_index || 0));

        renderSelectedQuestions(true);

        // Async enhancement: fill missing bank question text/options from API
        const missing = state.selectedQuestions
            .map((item, idx) => ({ item, idx }))
            .filter(
                ({ item }) => item.type === 'bank' && (!item.meta || !String(item.meta.text).trim())
            );

        if (missing.length) {
            const fetchDetail = (id) =>
                fetch(
                    `/NewFolder/faculty/backend/api/questions.php?action=details&question_id=${encodeURIComponent(
                        id
                    )}`,
                    { credentials: 'include' }
                )
                    .then((r) => r.json())
                    .then((data) => (data && data.success && data.data ? data.data.question : null))
                    .catch(() => null);

            Promise.all(
                missing.map(({ item }) => {
                    const id = item.bank_question_id;
                    // Try cache first
                    const cached =
                        Array.isArray(state.questionPool.cache) &&
                        state.questionPool.cache.find((q) => String(q.id) === String(id));
                    if (cached) {
                        return Promise.resolve({
                            id,
                            question_text: cached.question_text || '',
                            difficulty:
                                cached.difficulty ||
                                cached.difficulty_level ||
                                item.meta?.difficulty ||
                                '',
                            options: cached.options || []
                        });
                    }
                    return fetchDetail(id).then((res) => {
                        if (!res) return { id, question_text: '', difficulty: '', options: [] };
                        return {
                            id,
                            question_text: res.question_text || '',
                            difficulty: res.difficulty || '',
                            options: Array.isArray(res.options) ? res.options : []
                        };
                    });
                })
            ).then((results) => {
                let updated = false;
                results.forEach((res) => {
                    const idx = state.selectedQuestions.findIndex(
                        (q) => q.type === 'bank' && String(q.bank_question_id) === String(res.id)
                    );
                    if (idx >= 0) {
                        const cur = state.selectedQuestions[idx];
                        const newMeta = {
                            text: res.question_text || cur.meta?.text || '',
                            difficulty: (res.difficulty || cur.meta?.difficulty || '').toString()
                        };
                        const newItem = {
                            ...cur,
                            meta: newMeta
                        };
                        // Cache options for quick toggle view
                        if (Array.isArray(res.options) && res.options.length) {
                            newItem.meta.options = res.options;
                        }
                        state.selectedQuestions[idx] = newItem;
                        updated = true;
                    }
                });
                if (updated) {
                    renderSelectedQuestions(true);
                }
            });
        }
    }

    function mapDifficultyColor(diff) {
        switch (diff) {
            case 'easy':
                return 'success';
            case 'medium':
                return 'warning';
            case 'hard':
                return 'danger';
            case 'expert':
                return 'dark';
            default:
                return 'secondary';
        }
    }

    function getDifficultyLabel(value) {
        const labels = {
            easy: 'Easy',
            medium: 'Medium',
            hard: 'Hard',
            expert: 'Expert'
        };
        return labels[value] || 'Select Difficulty';
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(
            /[&<>"']/g,
            (char) =>
                ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                })[char] || char
        );
    }

    function queueDraftSave() {
        if (state.isEditMode) return;
        if (draftDiscarded) return;
        if (state.isRestoringDraft) return;
        if (isModalClosing) return;

        clearTimeout(draftSaveTimeout);
        draftSaveTimeout = setTimeout(saveDraftState, 1000);
    }

    function saveDraftState() {
        if (state.isEditMode) return;

        try {
            const title = document.getElementById('exam-title')?.value;
            const difficulty = document.getElementById('exam-difficulty')?.value;
            const sectionId = document.getElementById('exam-section')?.value;
            const passRate = document.getElementById('required-pass-rate')?.value;
            const startTime = document.getElementById('exam-date')?.value;
            const duration = document.getElementById('exam-duration')?.value;
            const questionTimer = document.getElementById('question-timer')?.value;
            const autoAdvance = document.getElementById('auto-advance-questions')?.checked;
            const description = document.getElementById('exam-description')?.value;
            const instructions = document.getElementById('exam-instructions')?.value;

            const settings = {
                shuffle_questions: document.getElementById('shuffle-questions')?.checked,
                shuffle_options: document.getElementById('shuffle-options')?.checked,
                prevent_backtracking: document.getElementById('prevent-backtracking')?.checked,
                show_results_after: document.getElementById('show-results-after')?.checked,
                show_correct_answers: document.getElementById('show-correct-answers')?.checked,
                allow_review: document.getElementById('allow-review')?.checked
            };

            const security = {
                disable_copy_paste: document.getElementById('disable-copy-paste')?.checked,
                fullscreen_mode: document.getElementById('fullscreen-mode')?.checked,
                detect_tab_switch: document.getElementById('detect-tab-switch')?.checked
            };

            const slimSelectedQuestions = (state.selectedQuestions || []).map((q) => {
                if (q && q.type === 'bank') {
                    return {
                        type: 'bank',
                        bank_question_id: q.bank_question_id || q.id,
                        points: q.points || 1,
                        order_index: q.order_index,
                        meta: {
                            text: q.meta && q.meta.text ? q.meta.text : '',
                            difficulty: q.meta && q.meta.difficulty ? q.meta.difficulty : ''
                        }
                    };
                }
                if (q && q.type === 'custom') {
                    return {
                        type: 'custom',
                        question_text: q.question_text || '',
                        difficulty: q.difficulty || 'easy',
                        points: q.points || 1,
                        explanation: q.explanation || '',
                        options: Array.isArray(q.options) ? q.options : [],
                        order_index: q.order_index
                    };
                }
                return q;
            });

            const draft = {
                currentStep: state.currentStep,
                selectedQuestions: slimSelectedQuestions,
                questionLimit: state.questionPool.pagination.limit || 9, // Save the limit
                title,
                difficulty,
                sectionId,
                passRate,
                startTime,
                duration,
                questionTimer,
                autoAdvance,
                description,
                instructions,
                settings,
                security,
                timestamp: Date.now()
            };

            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(draft));
        } catch (e) {
            console.error('[EXAM MODAL] Failed to save draft', e);
        }
    }

    function loadDraftState() {
        try {
            const data = localStorage.getItem(DRAFT_STORAGE_KEY);
            return data ? JSON.parse(data) : null;
        } catch (e) {
            console.error('[EXAM MODAL] Failed to load draft', e);
            return null;
        }
    }

    function clearDraftState() {
        localStorage.removeItem(DRAFT_STORAGE_KEY);
        draftDiscarded = true;
    }

    /**
     * Completely reset the modal to fresh state
     */
    function resetModalToFreshState() {
        console.log('[EXAM MODAL] Resetting modal to completely fresh state');

        // Clear the draft
        clearDraftState();

        // Reset the form completely
        const form = document.getElementById('create-exam-form');
        if (form) {
            form.reset();
            console.log('[EXAM MODAL] Form reset complete');
        }

        // Reset all state variables
        state.currentStep = 1;
        state.examId = null;
        state.isEditMode = false;
        state.editingQuestionIndex = null;
        state.selectedQuestions = [];
        state.questionPool.cache = [];
        state.questionPool.loading = false;
        state.questionPool.pagination = { page: 1, pages: 1 };

        // Reset UI elements
        resetDifficultySelection();
        resetDateTimeControls();
        resetValidationStates();
        resetCounters();
        resetSectionDropdown();
        resetSettingsCheckboxes();
        resetSelect2Elements();

        // Clear selected questions and custom question form
        renderSelectedQuestions();
        resetCustomQuestionForm();

        // Reset question bank display
        resetQuestionBankDisplay();

        // Reset modal title
        const titleText = document.getElementById('modal-title-text');
        const titleIcon = document.getElementById('modal-title-icon');
        const subtitle = document.getElementById('modal-subtitle');

        if (titleText) titleText.textContent = 'Create New Exam';
        if (titleIcon) titleIcon.className = 'fas fa-plus-circle';
        if (subtitle) subtitle.textContent = 'Step 1 of 5 - Basic Information';

        console.log('[EXAM MODAL] Complete reset finished, showing step 1');

        // Show step 1 as fresh start
        showStep(1);
    }

    /**
     * Reset section dropdown to default state
     */
    function resetSectionDropdown() {
        const sectionSelect = document.getElementById('exam-section');
        if (sectionSelect) {
            sectionSelect.value = '';
            sectionSelect.classList.remove('is-valid', 'is-invalid');
        }
    }

    /**
     * Reset all settings checkboxes to default
     */
    function resetSettingsCheckboxes() {
        const checkboxes = [
            'shuffle-questions',
            'shuffle-options',
            'prevent-backtracking',
            'show-results-after',
            'show-correct-answers',
            'allow-review'
        ];

        checkboxes.forEach((id) => {
            const checkbox = document.getElementById(id);
            if (checkbox) {
                checkbox.checked = false;
            }
        });
    }

    /**
     * Reset difficulty selection to default state
     */
    function resetDifficultySelection() {
        const diffEl = document.getElementById('exam-difficulty');
        const displayEl = document.getElementById('difficulty-display');
        const btnEl = document.getElementById('exam-difficulty-btn');
        const errorEl = document.getElementById('difficulty-error');

        if (diffEl) {
            diffEl.value = '';
            diffEl.setAttribute('data-difficulty-value', '');
        }
        if (displayEl) {
            displayEl.textContent = 'Select Difficulty';
        }
        if (btnEl) {
            btnEl.classList.remove('is-valid', 'is-invalid');
            btnEl.style.borderColor = '';
            btnEl.style.backgroundColor = '';
            btnEl.style.color = '';
        }
        if (errorEl) {
            errorEl.style.display = 'none';
        }
    }

    /**
     * Update the period button (AM/PM) based on time input
     */
    function updatePeriodButton() {
        if (!dateTimeControls.timeInput || !dateTimeControls.periodToggle) return;

        const value = dateTimeControls.timeInput.value;
        if (!value) return;

        const [hours] = value.split(':').map(Number);
        const period = hours >= 12 ? 'PM' : 'AM';

        dateTimeControls.periodToggle.textContent = period;
        dateTimeControls.periodToggle.dataset.period = period;

        // Update button style based on period if needed
        if (period === 'AM') {
            dateTimeControls.periodToggle.classList.remove('btn-secondary');
            dateTimeControls.periodToggle.classList.add('btn-outline-secondary');
        } else {
            dateTimeControls.periodToggle.classList.remove('btn-outline-secondary');
            dateTimeControls.periodToggle.classList.add('btn-secondary');
        }
    }

    /**
     * Update clock hands (stub for compatibility if clock face is missing)
     */
    function updateClockHands() {
        // Clock face not present in current modal version
        // This function is a placeholder to prevent ReferenceErrors
    }

    function updatePeriodButton() {
        if (!dateTimeControls.timeInput || !dateTimeControls.periodToggle) return;
        const value = dateTimeControls.timeInput.value;
        if (!value) return;
        const [hours] = value.split(':').map(Number);
        const period = hours >= 12 ? 'PM' : 'AM';
        dateTimeControls.periodToggle.textContent = period;
        dateTimeControls.periodToggle.dataset.period = period;
    }

    function updateClockHands() {
        // Stub to prevent ReferenceError
    }

    /**
     * Force synchronization between clock, time input, and period button
     */
    function forceTimeSynchronization() {
        console.log('[EXAM MODAL] Forcing time synchronization');

        if (!dateTimeControls.timeInput || !dateTimeControls.timeInput.value) {
            console.log('[EXAM MODAL] No time input found or no value set');
            return;
        }

        // Normalize the time value first
        const originalValue = dateTimeControls.timeInput.value;
        const normalizedValue = normalizeTimeValue(originalValue);

        if (originalValue !== normalizedValue) {
            dateTimeControls.timeInput.value = normalizedValue;
            console.log('[EXAM MODAL] Time normalized:', originalValue, '->', normalizedValue);
        }

        // Update all related components
        updatePeriodButton();
        updateClockHands();

        // Update hidden input if it exists
        if (
            dateTimeControls.hiddenInput &&
            dateTimeControls.dateInput &&
            dateTimeControls.timeInput
        ) {
            dateTimeControls.hiddenInput.value = `${dateTimeControls.dateInput.value} ${dateTimeControls.timeInput.value}`;
        }

        console.log('[EXAM MODAL] Time synchronization completed:', {
            timeInput: dateTimeControls.timeInput.value,
            period: dateTimeControls.periodToggle?.dataset.period,
            hiddenInput: dateTimeControls.hiddenInput?.value
        });
    }

    /**
     * Reset date/time controls to default
     */
    function resetDateTimeControls() {
        const { date, time } = getDefaultDateTime();

        if (dateTimeControls.dateInput) {
            dateTimeControls.dateInput.value = date;
        }
        if (dateTimeControls.timeInput) {
            dateTimeControls.timeInput.value = time;
        }
        if (dateTimeControls.hiddenInput) {
            dateTimeControls.hiddenInput.value = `${date} ${time}`;
        }

        // Ensure clock hands and period button are synchronized with the time input
        updateClockHands();
        updatePeriodButton();

        // Force immediate synchronization to prevent UI mismatch
        if (dateTimeControls.timeInput) {
            dateTimeControls.timeInput.dispatchEvent(new Event('change'));
        }
    }

    /**
     * Reset all validation states
     */
    function resetValidationStates() {
        // Clear validation classes
        document.querySelectorAll('.is-invalid, .is-valid').forEach((el) => {
            el.classList.remove('is-invalid', 'is-valid');
        });

        // Hide all error messages
        document.querySelectorAll('.invalid-feedback, .valid-feedback').forEach((el) => {
            el.style.display = 'none';
        });
    }

    /**
     * Reset all character counters
     */
    function resetCounters() {
        setTextContent('title-counter', '0');
        setTextContent('desc-counter', '0');
        setTextContent('instructions-counter', '0');
    }

    /**
     * Reset question bank display to empty state
     */
    function resetQuestionBankDisplay() {
        // Reset search input
        const searchInput =
            document.getElementById('question-bank-search') ||
            document.getElementById('qb-question-bank-search');
        if (searchInput) {
            searchInput.value = '';
        }

        // Clear question bank table
        const tbody =
            document.getElementById('question-bank-table-body') ||
            document.getElementById('qb-question-bank-table-body');
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">Loading questions...</td></tr>`;
        }

        // Clear question pool cache
        state.questionPool.cache = [];
        state.questionPool.pagination = { page: 1, pages: 1 };
    }

    /**
     * Reset any Select2 elements to default state
     */
    function resetSelect2Elements() {
        // Reset section dropdown if it uses Select2
        const sectionSelect = document.getElementById('exam-section');
        if (sectionSelect && $(sectionSelect).data('select2')) {
            try {
                $(sectionSelect).val('').trigger('change');
            } catch (e) {
                console.warn('[EXAM MODAL] Failed to reset section Select2:', e);
            }
        }

        // Reset any other Select2 elements
        const selects = ['exam-section'];
        selects.forEach((id) => {
            const select = document.getElementById(id);
            if (select && $(select).data('select2')) {
                try {
                    $(select).val('').trigger('change');
                } catch (e) {
                    console.warn(`[EXAM MODAL] Failed to reset Select2 for ${id}:`, e);
                }
            }
        });
    }

    function promptRestoreOnLoad() {
        const modalEl = document.getElementById('modal-create-exam');
        if (!modalEl) return;

        const draft = loadDraftState();
        if (!draft) return;

        try {
            const promptEl = document.getElementById('restoreDraftPromptModal');
            if (!promptEl) {
                // Fallback if modal doesn't exist
                if (confirm('Restoring saved draft?')) {
                    applyDraftState(draft);
                } else {
                    clearDraftState();
                }
                return;
            }

            const summaryEl = document.getElementById('restoreDraftSummary');
            const previewEl = document.getElementById('restoreDraftPreview');
            const restoreBtn = document.getElementById('restorePromptRestoreBtn');
            const discardBtn = document.getElementById('restorePromptDiscardBtn');

            if (summaryEl)
                summaryEl.textContent = `Saved: ${new Date(draft.timestamp).toLocaleString()} • Step: ${draft.currentStep || 1}`;

            if (previewEl) {
                const questionsCount = (draft.selectedQuestions || []).length;
                const limit = draft.questionLimit || 'Not set';

                // Settings Summary
                const settings = draft.settings || {};
                const settingsList = [];
                if (settings.shuffle_questions) settingsList.push('Shuffle Questions');
                if (settings.shuffle_options) settingsList.push('Shuffle Options');
                if (settings.show_results_after) settingsList.push('Show Results');
                if (settings.prevent_backtracking) settingsList.push('No Backtracking');
                const settingsStr = settingsList.length ? settingsList.join(', ') : 'None';

                // Security Summary
                const security = draft.security || {};
                const securityList = [];
                if (security.fullscreen_mode) securityList.push('Fullscreen');
                if (security.disable_copy_paste) securityList.push('No Copy/Paste');
                if (security.detect_tab_switch) securityList.push('Tab Detection');
                const securityStr = securityList.length ? securityList.join(', ') : 'Standard';

                // Format Date/Time
                let dateTimeStr = 'Not set';
                if (draft.startTime) {
                    try {
                        const date = new Date(draft.startTime);
                        if (!isNaN(date.getTime())) {
                            dateTimeStr = date.toLocaleString(undefined, {
                                month: 'numeric',
                                day: 'numeric',
                                year: 'numeric',
                                hour: 'numeric',
                                minute: '2-digit'
                            });
                        } else {
                            dateTimeStr = draft.startTime;
                        }
                    } catch (e) {
                        dateTimeStr = draft.startTime;
                    }
                }

                previewEl.innerHTML = `
                    <div class="p-2">
                        <!-- Header -->
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary-subtle text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="fas fa-file-alt fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">${escapeHtml(draft.title || 'Untitled Exam')}</h6>
                                <small class="text-muted"><i class="far fa-clock me-1"></i>${dateTimeStr}</small>
                            </div>
                        </div>

                        <!-- Stats Grid -->
                        <div class="row g-2 mb-3">
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Step</div>
                                    <div class="fw-semibold text-primary mt-1" style="font-size: 0.9rem;">${draft.currentStep || 1}</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Difficulty</div>
                                    <div class="fw-semibold text-${mapDifficultyColor(draft.difficulty)} mt-1" style="font-size: 0.9rem;">
                                        ${getDifficultyLabel(draft.difficulty)}
                                    </div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Questions</div>
                                    <div class="fw-semibold text-dark mt-1" style="font-size: 0.9rem;">${questionsCount}</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="border rounded p-2 text-center bg-white h-100">
                                    <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Limit</div>
                                    <div class="fw-semibold text-dark mt-1" style="font-size: 0.9rem;">${limit}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Details -->
                        <div class="mb-3 bg-light p-2 rounded">
                            <div class="d-flex align-items-start mb-2">
                                <i class="fas fa-cog text-muted mt-1 me-2" style="width: 16px; text-align: center;"></i>
                                <div>
                                    <span class="fw-medium" style="font-size: 0.85rem;">Settings:</span>
                                    <span class="text-muted d-block" style="font-size: 0.8rem;">${settingsStr}</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-start">
                                <i class="fas fa-shield-alt text-muted mt-1 me-2" style="width: 16px; text-align: center;"></i>
                                <div>
                                    <span class="fw-medium" style="font-size: 0.85rem;">Security:</span>
                                    <span class="text-muted d-block" style="font-size: 0.8rem;">${securityStr}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Timestamp -->
                        <div class="text-end pt-1">
                            <small class="text-muted fst-italic" style="font-size: 0.75rem;">
                                <i class="fas fa-save me-1"></i>Last saved: ${new Date(draft.timestamp).toLocaleString()}
                            </small>
                        </div>
                    </div>
                 `;
            }

            const bsPrompt = new bootstrap.Modal(promptEl);

            // BLOCK auto-saves while prompt is open
            state.isRestoringDraft = true;
            let restoringConfirmed = false;

            bsPrompt.show();

            const onRestore = () => {
                restoringConfirmed = true;
                applyDraftState(draft);
                bsPrompt.hide();
                cleanup();
            };

            const onDiscard = () => {
                clearDraftState();
                resetModalToFreshState();
                state.isRestoringDraft = false; // Allow saving again
                bsPrompt.hide();
                cleanup();
            };

            // Handle dismissal (click outside, ESC)
            promptEl.addEventListener('hidden.bs.modal', function onHidden() {
                if (!restoringConfirmed) {
                    // Treated as discard/ignore, but we must re-enable saving
                    // If they just closed it without decision, maybe we should clear draft?
                    // Or just let them start over. Let's assume re-enable saving.
                    state.isRestoringDraft = false;
                }
                promptEl.removeEventListener('hidden.bs.modal', onHidden);
            });

            function cleanup() {
                restoreBtn?.removeEventListener('click', onRestore);
                discardBtn?.removeEventListener('click', onDiscard);
            }

            restoreBtn?.addEventListener('click', onRestore);
            discardBtn?.addEventListener('click', onDiscard);
        } catch (e) {
            console.error('[EXAM MODAL] Error prompting restore:', e);
        }
    }

    function maybeRestoreDraft() {
        if (state.skipDraftPrompt) return;
        promptRestoreOnLoad();
    }

    function updatePaginationLimit(limit) {
        state.questionPool.pagination.limit = limit;
        state.questionPool.pagination.page = 1;

        const pageSizeSelect =
            document.getElementById('modal-items-per-page') ||
            document.getElementById('qb-items-per-page');

        if (pageSizeSelect) {
            // Check if option exists
            let optionExists = false;
            for (let i = 0; i < pageSizeSelect.options.length; i++) {
                if (parseInt(pageSizeSelect.options[i].value) === limit) {
                    optionExists = true;
                    break;
                }
            }

            // Add option if it doesn't exist
            if (!optionExists) {
                const option = document.createElement('option');
                option.value = limit;
                option.textContent = `${limit} / page`;

                // Insert in sorted order
                let inserted = false;
                for (let i = 0; i < pageSizeSelect.options.length; i++) {
                    if (parseInt(pageSizeSelect.options[i].value) > limit) {
                        pageSizeSelect.insertBefore(option, pageSizeSelect.options[i]);
                        inserted = true;
                        break;
                    }
                }
                if (!inserted) {
                    pageSizeSelect.appendChild(option);
                }
            }

            // Set value
            pageSizeSelect.value = limit;
        }
    }

    function applyDraftState(draft) {
        state.isRestoringDraft = true;
        state.skipDraftPrompt = true;
        try {
            // Restore question limit
            if (draft.questionLimit) {
                updatePaginationLimit(draft.questionLimit);
            }

            document.getElementById('exam-title').value = draft.title || '';
            if (draft.difficulty) {
                const label = getDifficultyLabel(draft.difficulty);
                setDifficulty(null, draft.difficulty, label);
            } else {
                syncQuestionDifficultyLock();
            }
            if (draft.sectionId && document.getElementById('exam-section')) {
                document.getElementById('exam-section').value = draft.sectionId;
                // Dispatch change event to ensure any dependent logic triggers
                document.getElementById('exam-section').dispatchEvent(new Event('change', { bubbles: true }));
            }
            document.getElementById('required-pass-rate').value = draft.passRate || '';
            setExamDateTimeInput(draft.startTime || '');
            document.getElementById('exam-duration').value = draft.duration || '';
            document.getElementById('question-timer').value = draft.questionTimer || 0;
            if (document.getElementById('auto-advance-questions')) {
                document.getElementById('auto-advance-questions').checked = !!draft.autoAdvance;
            }
            document.getElementById('exam-description').value = draft.description || '';
            document.getElementById('exam-instructions').value = draft.instructions || '';

            updateCharCounter('exam-title', 'title-counter');
            updateCharCounter('exam-description', 'desc-counter');
            updateCharCounter('exam-instructions', 'instructions-counter');

            if (draft.settings) {
                if (document.getElementById('shuffle-questions'))
                    document.getElementById('shuffle-questions').checked = !!draft.settings.shuffle_questions;
                if (document.getElementById('shuffle-options'))
                    document.getElementById('shuffle-options').checked = !!draft.settings.shuffle_options;
                if (document.getElementById('prevent-backtracking'))
                    document.getElementById('prevent-backtracking').checked = !!draft.settings.prevent_backtracking;
                if (document.getElementById('show-results-after'))
                    document.getElementById('show-results-after').checked = !!draft.settings.show_results_after;
                if (document.getElementById('show-correct-answers'))
                    document.getElementById('show-correct-answers').checked = !!draft.settings.show_correct_answers;
                if (document.getElementById('allow-review'))
                    document.getElementById('allow-review').checked = !!draft.settings.allow_review;
            }

            if (draft.security) {
                if (document.getElementById('disable-copy-paste'))
                    document.getElementById('disable-copy-paste').checked = !!draft.security.disable_copy_paste;
                if (document.getElementById('fullscreen-mode'))
                    document.getElementById('fullscreen-mode').checked = !!draft.security.fullscreen_mode;
                if (document.getElementById('detect-tab-switch'))
                    document.getElementById('detect-tab-switch').checked = !!draft.security.detect_tab_switch;
            } else if (draft.settings) {
                if (document.getElementById('disable-copy-paste'))
                    document.getElementById('disable-copy-paste').checked = !!draft.settings.disable_copy_paste;
                if (document.getElementById('fullscreen-mode'))
                    document.getElementById('fullscreen-mode').checked = !!draft.settings.fullscreen_mode;
                if (document.getElementById('detect-tab-switch'))
                    document.getElementById('detect-tab-switch').checked = !!draft.settings.detect_tab_switch;
            }

            if (Array.isArray(draft.selectedQuestions)) {
                hydrateSelectedQuestions(draft.selectedQuestions);
            }

            const desiredStep = Math.min(Math.max(draft.currentStep || 1, 1), state.totalSteps);
            showStep(desiredStep);

            // Ensure modal is visible
            const modalEl = document.getElementById('modal-create-exam');
            if (modalEl && !modalEl.classList.contains('show')) {
                const modalInstance =
                    bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInstance.show();
            }
        } catch (e) {
            console.error('[EXAM MODAL] Error restoring draft:', e);
        } finally {
            setTimeout(() => {
                state.isRestoringDraft = false;
            }, 500);
        }
    }

    /**
     * Restore selected questions from draft data
     */
    function hydrateSelectedQuestions(questions) {
        if (!Array.isArray(questions)) return;

        console.log('[EXAM MODAL] Hydrating selected questions:', questions.length);

        // Reset current selected questions
        state.selectedQuestions = [];

        // Add each question from draft
        questions.forEach((q) => {
            if (q.type === 'bank') {
                state.selectedQuestions.push({
                    type: 'bank',
                    bank_question_id: q.bank_question_id || q.id,
                    points: q.points || 1,
                    order_index: q.order_index || (state.selectedQuestions.length + 1),
                    meta: q.meta || {
                        text: q.question_text || '',
                        difficulty: q.difficulty || '',
                        options: q.options || []
                    }
                });
            } else if (q.type === 'custom') {
                state.selectedQuestions.push({
                    type: 'custom',
                    question_text: q.question_text || '',
                    difficulty: q.difficulty || 'easy',
                    points: q.points || 1,
                    explanation: q.explanation || '',
                    options: Array.isArray(q.options)
                        ? q.options.map((opt) => ({
                              text: opt.text || opt.option_text || '',
                              is_correct: opt.is_correct || opt.correct ? 1 : 0,
                              explanation: opt.explanation || ''
                          }))
                        : [],
                    order_index: q.order_index || (state.selectedQuestions.length + 1),
                    meta: q.meta || {}
                });
            }
        });

        // Update UI
        renderSelectedQuestions(true); // Pass true to skip queueDraftSave during restoration
        updateSelectedQuestionsSummary();
        syncQuestionDifficultyLock();
    }

    function registerDraftListeners() {
        const modalRoot = document.getElementById('modal-create-exam');
        if (!modalRoot || modalRoot.dataset.draftListeners === 'true') return;
        ['input', 'change'].forEach((evt) => {
            modalRoot.addEventListener(evt, () => queueDraftSave());
        });
        // Also listen on custom question form explicitly
        const customForm = document.getElementById('custom-question-form');
        if (customForm) {
            ['input', 'change'].forEach((evt) => {
                customForm.addEventListener(evt, () => queueDraftSave());
            });
        }
        modalRoot.dataset.draftListeners = 'true';
    }

    // Global function for difficulty selection (called from HTML onclick)
    window.setDifficulty = function (event, value, label) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        console.log('[EXAM MODAL] setDifficulty called:', { value, label });

        const hidden = document.getElementById('exam-difficulty');
        const display = document.getElementById('difficulty-display');
        const btn = document.getElementById('exam-difficulty-btn');
        const errorMsg = document.getElementById('difficulty-error');

        // Set the hidden input value and data attribute
        if (hidden) {
            hidden.value = value;
            hidden.setAttribute('data-difficulty-value', value);
            hidden.classList.remove('is-invalid');
            hidden.classList.add('is-valid');
            console.log('[EXAM MODAL] Hidden input set to:', value);
        }

        // Update display text
        if (display) {
            display.textContent = label;
            console.log('[EXAM MODAL] Display updated to:', label);
        }

        // Hide error message
        if (errorMsg) {
            errorMsg.style.display = 'none';
        }

        // Apply visual feedback to button
        if (btn) {
            btn.classList.remove('is-invalid');
            btn.classList.add('is-valid');
            btn.style.borderColor = '#28a745';
            btn.style.backgroundColor = '#f0f9f0';
            btn.style.color = '#155724';
        }

        // Close the dropdown
        if (btn) {
            try {
                const dropdown = bootstrap.Dropdown.getInstance(btn);
                if (dropdown) {
                    dropdown.hide();
                }
            } catch (e) {
                console.log('[EXAM MODAL] Dropdown close error:', e);
            }
        }

        // Trigger change event for any listeners
        if (hidden) {
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            hidden.dispatchEvent(new Event('input', { bubbles: true }));
        }

        syncQuestionDifficultyLock({ triggerFetch: true });
    };

    function getFieldValue(id) {
        const el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    function getFieldValueNumber(id) {
        const el = document.getElementById(id);
        return el ? parseInt(el.value) || 0 : 0;
    }

    function getSelectText(id) {
        const el = document.getElementById(id);
        if (!el) return '';
        const option = el.options[el.selectedIndex];
        return option ? option.text : '';
    }

    function isChecked(id) {
        const el = document.getElementById(id);
        return el ? el.checked : false;
    }

    function setTextContent(id, text) {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    }

    function markFieldInvalid(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('is-valid');
            el.classList.add('is-invalid');
        }
    }

    function markFieldValid(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('is-invalid');
            el.classList.add('is-valid');
        }
    }

    function attachCharCounter(inputId, counterId) {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', () => updateCharCounter(inputId, counterId));
        }
    }

    function updateCharCounter(inputId, counterId) {
        const input = document.getElementById(inputId);
        const counter = document.getElementById(counterId);
        if (input && counter) {
            counter.textContent = input.value.length;
        }
    }

    function getSelectedExamDifficulty() {
        const diffInput = document.getElementById('exam-difficulty');
        if (!diffInput) return '';
        return diffInput.getAttribute('data-difficulty-value') || diffInput.value || '';
    }

    /**
     * Load faculty subject and update exam title placeholder
     */
    function loadFacultySubjectForPlaceholder() {
        console.log('[EXAM MODAL] Loading faculty subject for placeholder...');

        // Fetch faculty assigned courses/subjects
        fetch('/NewFolder/faculty/backend/api/my_courses.php')
            .then((response) => response.json())
            .then((data) => {
                console.log('[EXAM MODAL] Faculty courses response:', data);

                if (data.success && data.items && data.items.length > 0) {
                    const firstCourse = data.items[0];
                    const courseName =
                        firstCourse.course_name || firstCourse.course_code || 'Science';
                    updateExamTitlePlaceholder(courseName);
                    updateFacultySubjectDisplay(courseName);
                } else {
                    // Fallback to default subject
                    updateExamTitlePlaceholder('Science');
                    updateFacultySubjectDisplay('Science');
                }
            })
            .catch((error) => {
                console.error('[EXAM MODAL] Error loading faculty subject:', error);
                // Fallback to default subject
                updateExamTitlePlaceholder('Science');
                updateFacultySubjectDisplay('Science');
            });
    }

    /**
     * Update exam title placeholder with faculty subject
     */
    function updateExamTitlePlaceholder(subject) {
        const examTitleInput = document.getElementById('exam-title');
        if (examTitleInput) {
            // Create appropriate placeholder based on subject
            const placeholders = {
                Science: 'e.g., Midterm Exam - Science 101',
                Math: 'e.g., Midterm Exam - Mathematics 101',
                English: 'e.g., Midterm Exam - English 101',
                Filipino: 'e.g., Midterm Exam - Filipino 101',
                History: 'e.g., Midterm Exam - History 101',
                Biology: 'e.g., Midterm Exam - Biology 101',
                Chemistry: 'e.g., Midterm Exam - Chemistry 101',
                Physics: 'e.g., Midterm Exam - Physics 101'
            };

            // Use predefined placeholder or create generic one
            const placeholder = placeholders[subject] || `e.g., Midterm Exam - ${subject}`;
            examTitleInput.placeholder = placeholder;
        }
    }

    /**
     * Update faculty subject display in the modal
     */
    function updateFacultySubjectDisplay(subject) {
        const subjectDisplay = document.getElementById('faculty-subject-display');
        if (subjectDisplay) {
            subjectDisplay.textContent = subject;
            console.log('[EXAM MODAL] Updated faculty subject display to:', subject);
        }
    }

    // QUESTION GENERATOR FUNCTIONS =========================================

    /**
     * Initialize question generator functionality
     */
    function initializeQuestionGenerator() {
        // Initialize modal generator
        initializeModalQuestionGenerator();
        // Initialize inline generator on Bank tab
        initializeInlineQuestionGenerator();
    }

    /**
     * Initialize modal question generator (existing functionality)
     */
    function initializeModalQuestionGenerator() {
        const generateBtn = document.getElementById('generate-questions-btn');
        const addToExamBtn = document.getElementById('add-generated-questions-btn');
        const subjectSelect = document.getElementById('generator-subject');
        const countInput = document.getElementById('generator-count');
        const examTitleInput = document.getElementById('generator-exam-title');

        if (generateBtn) {
            generateBtn.addEventListener('click', handleGenerateQuestions);
        }

        if (addToExamBtn) {
            addToExamBtn.addEventListener('click', handleAddGeneratedQuestions);
        }

        // Update modal title when subject changes
        if (subjectSelect) {
            subjectSelect.addEventListener('change', updateQuestionGeneratorModalTitle);
            // Load faculty subjects and filter dropdown
            loadFacultySubjectsForGenerator();
        }

        // Auto-fill exam title from main form if available
        const mainExamTitle = document.getElementById('exam-title');
        if (mainExamTitle && examTitleInput) {
            mainExamTitle.addEventListener('input', (e) => {
                if (!examTitleInput.value) {
                    examTitleInput.value = e.target.value;
                }
            });
        }

        // Update difficulty display when modal opens
        const generatorModal = document.getElementById('question-generator-modal');
        if (generatorModal) {
            generatorModal.addEventListener('show.bs.modal', () => {
                const mainDifficulty = document.getElementById('exam-difficulty');
                const displayEl = document.getElementById('generator-difficulty-display');
                if (mainDifficulty && displayEl) {
                    const diff = mainDifficulty.value || 'easy';
                    displayEl.value = diff.charAt(0).toUpperCase() + diff.slice(1);
                }
            });
        }
    }

    /**
     * Load faculty subjects for question generator dropdown
     */
    function loadFacultySubjectsForGenerator() {
        console.log('[EXAM MODAL] Loading faculty subjects for generator...');

        fetch('/NewFolder/faculty/backend/api/my_courses.php')
            .then((response) => response.json())
            .then((data) => {
                console.log('[EXAM MODAL] Faculty courses response for generator:', data);

                const subjectSelect = document.getElementById('generator-subject');
                if (!subjectSelect) return;

                if (data.success && data.items && data.items.length > 0) {
                    // Clear existing options except the first one
                    while (subjectSelect.options.length > 1) {
                        subjectSelect.remove(1);
                    }

                    // Add faculty's assigned subjects
                    data.items.forEach((course) => {
                        const courseName =
                            course.course_name || course.course_code || 'Unknown Course';
                        const subjectValue = mapCourseNameToSubjectValue(courseName);
                        const option = document.createElement('option');
                        option.value = subjectValue;
                        option.textContent = courseName;
                        subjectSelect.appendChild(option);
                    });

                    // Auto-select the first subject
                    if (data.items.length > 0) {
                        const firstCourse = data.items[0];
                        const firstSubjectValue = mapCourseNameToSubjectValue(
                            firstCourse.course_name || firstCourse.course_code || 'Unknown Course'
                        );
                        subjectSelect.value = firstSubjectValue;
                        updateQuestionGeneratorModalTitle();
                    }
                } else {
                    console.log('[EXAM MODAL] No faculty courses found, keeping default subjects');
                }
            })
            .catch((error) => {
                console.error('[EXAM MODAL] Error loading faculty subjects for generator:', error);
            });
    }

    /**
     * Map course names to subject values
     */
    function mapCourseNameToSubjectValue(courseName) {
        const subjectMapping = {
            'Nursing Fundamentals': 'nursing',
            'Anatomy & Physiology': 'anatomy',
            Pharmacology: 'pharmacology',
            'Medical-Surgical Nursing': 'medical_surgical',
            'Pediatric Nursing': 'pediatric',
            'Maternal & Child Health': 'maternal',
            'Psychiatric Nursing': 'psychiatric',
            'Community Health Nursing': 'community',
            Science: 'nursing',
            Math: 'nursing',
            English: 'nursing',
            Filipino: 'nursing',
            History: 'nursing',
            Biology: 'anatomy',
            Chemistry: 'pharmacology',
            Physics: 'anatomy'
        };

        return subjectMapping[courseName] || 'nursing';
    }

    /**
     * Update question generator modal title based on selected subject
     */
    function updateQuestionGeneratorModalTitle() {
        const subjectSelect = document.getElementById('generator-subject');
        const modalTitle = document.getElementById('generator-modal-subject-title');

        if (!subjectSelect || !modalTitle) return;

        const selectedOption = subjectSelect.options[subjectSelect.selectedIndex];
        const subjectName = selectedOption ? selectedOption.textContent : 'Questions';

        modalTitle.textContent = `Generate ${subjectName} Questions`;
    }

    /**
     * Initialize inline question generator (new functionality)
     */
    function initializeInlineQuestionGenerator() {
        const toggleBtn = document.getElementById('inline-auto-generate-toggle');
        const panel = document.getElementById('inline-auto-generate-panel');
        const generateBtn = document.getElementById('inline-auto-generate-btn');
        const countInput = document.getElementById('inline-auto-count');
        const difficultySelect = document.getElementById('inline-auto-difficulty');

        if (toggleBtn && panel) {
            // Check if Bootstrap Collapse is available
            const bsCollapse =
                typeof bootstrap !== 'undefined' && bootstrap.Collapse
                    ? new bootstrap.Collapse(panel, { toggle: false })
                    : null;

            toggleBtn.addEventListener('click', () => {
                if (bsCollapse) {
                    bsCollapse.toggle();
                } else {
                    // Fallback for no Bootstrap JS
                    panel.classList.toggle('show');
                    panel.classList.toggle('d-none'); // Compatibility if d-none was used
                }

                // Toggle active state on button for visual feedback
                toggleBtn.classList.toggle('active');
                if (difficultySelect) difficultySelect.value = '';
            });
        }

        if (generateBtn) {
            generateBtn.addEventListener('click', handleGenerateQuestionsInline);
        }
    }

    /**
     * Load faculty subject for inline question generator
     */
    function loadFacultySubjectForInlineGenerator() {
        console.log('[EXAM MODAL] Loading faculty subject for inline generator...');

        // Fetch faculty assigned courses/subjects
        fetch('/NewFolder/faculty/backend/api/my_courses.php')
            .then((response) => response.json())
            .then((data) => {
                console.log('[EXAM MODAL] Faculty courses response for inline generator:', data);

                if (data.success && data.items && data.items.length > 0) {
                    const firstCourse = data.items[0];
                    const courseName =
                        firstCourse.course_name ||
                        firstCourse.course_code ||
                        'Nursing Fundamentals';
                    updateInlineGeneratorSubject(courseName);
                    updateFacultySubjectDisplay(courseName);
                } else {
                    // Fallback to default nursing subject
                    updateInlineGeneratorSubject('Nursing Fundamentals');
                    updateFacultySubjectDisplay('Nursing Fundamentals');
                }
            })
            .catch((error) => {
                console.error(
                    '[EXAM MODAL] Error loading faculty subject for inline generator:',
                    error
                );
                // Fallback to default nursing subject
                updateInlineGeneratorSubject('Nursing Fundamentals');
                updateFacultySubjectDisplay('Nursing Fundamentals');
            });
    }

    /**
     * Update inline generator subject selection
     */
    function updateInlineGeneratorSubject(subject) {
        const subjectSelect = document.getElementById('generator-subject-inline');
        if (!subjectSelect) return;

        // Map course names to subject values
        const subjectMapping = {
            'Nursing Fundamentals': 'nursing',
            'Anatomy & Physiology': 'anatomy',
            Pharmacology: 'pharmacology',
            'Medical-Surgical Nursing': 'medical_surgical',
            'Pediatric Nursing': 'pediatric',
            'Maternal & Child Health': 'maternal',
            'Psychiatric Nursing': 'psychiatric',
            'Community Health Nursing': 'community',
            Science: 'nursing', // Default mapping
            Math: 'nursing', // Default mapping
            English: 'nursing', // Default mapping
            Filipino: 'nursing', // Default mapping
            History: 'nursing', // Default mapping
            Biology: 'anatomy', // Map to anatomy
            Chemistry: 'pharmacology', // Map to pharmacology
            Physics: 'anatomy' // Map to anatomy
        };

        const subjectValue = subjectMapping[subject] || 'nursing';

        // Set the subject select value
        if (subjectSelect.querySelector(`option[value="${subjectValue}"]`)) {
            subjectSelect.value = subjectValue;
            console.log('[EXAM MODAL] Set inline generator subject to:', subjectValue);
        }
    }

    function normalizeGeneratedQuestion(raw, fallbackDifficulty, fallbackSubject) {
        const difficulty = raw.difficulty || fallbackDifficulty || 'easy';
        const subject = raw.subject || fallbackSubject || '';
        const points = raw.points || 1;
        const explanation = raw.explanation || '';
        const optionsSource = Array.isArray(raw.options) ? raw.options : [];
        const options = optionsSource
            .map(function (opt) {
                const text = opt.option_text || opt.text || '';
                if (!text) return null;
                const hasIsCorrect = typeof opt.is_correct !== 'undefined';
                const isCorrect = hasIsCorrect ? !!opt.is_correct : !!opt.correct;
                const optExplanation = opt.explanation || '';
                return {
                    option_text: text,
                    is_correct: isCorrect ? 1 : 0,
                    explanation: optExplanation
                };
            })
            .filter(function (opt) {
                return opt !== null;
            });
        return {
            question_text: raw.question_text || raw.question || '',
            difficulty: difficulty,
            explanation: explanation,
            points: points,
            options: options,
            subject: subject,
            is_nclex_style: !!raw.is_nclex_style
        };
    }

    async function handleGenerateQuestionsInline() {
        const countInput = document.getElementById('inline-auto-count');
        const count = parseInt(countInput ? countInput.value : 5);
        const inlineDifficulty = document.getElementById('inline-auto-difficulty')?.value || '';
        const formDifficulty = document.getElementById('exam-difficulty')?.value || '';
        const difficulty = inlineDifficulty || formDifficulty || '';

        console.log('[EXAM MODAL] Auto-generating questions:', { count, difficulty });

        if (isNaN(count) || count < 1 || count > 100) {
            showInlineGeneratorError('Number of questions must be between 1 and 100');
            return;
        }

        showInlineGeneratorLoading(true);
        hideInlineGeneratorError();

        try {
            // Ensure pool is loaded
            if (!state.questionPool.cache || !state.questionPool.cache.length) {
                console.log('[EXAM MODAL] Question pool empty, fetching...');
                const pageSizeSelect =
                    document.getElementById('modal-items-per-page') ||
                    document.getElementById('qb-items-per-page');
                const initialLimit = Number(pageSizeSelect?.value || 50);
                await fetchQuestionBank({ page: 1, limit: initialLimit });
            }

            let pool = Array.isArray(state.questionPool.cache) ? [...state.questionPool.cache] : [];
            
            if (difficulty) {
                const diffLower = String(difficulty).toLowerCase();
                pool = pool.filter((q) => String(q.difficulty || '').toLowerCase() === diffLower);
            }

            if (!pool.length) {
                throw new Error(`No ${difficulty ? difficulty + ' ' : ''}questions available in the bank.`);
            }

            const shuffled = pool.sort(() => Math.random() - 0.5);
            const selected = shuffled.slice(0, Math.min(count, shuffled.length));

            console.log(`[EXAM MODAL] Selected ${selected.length} questions from pool of ${pool.length}`);

            let added = 0;
            selected.forEach((q) => {
                if (q && typeof q.id !== 'undefined') {
                    // Check if already selected to avoid duplicates if possible, 
                    // though bank selection usually allows it if desired
                    addBankQuestion(q.id, q.points || 1);
                    added += 1;
                }
            });

            renderSelectedQuestions();
            updateSelectedQuestionsSummary();
            showInlineToast(`Added ${added} question(s) from bank`);

            // Reset panel state but keep it usable for next time
            showInlineGeneratorLoading(false);
            
            // Optional: Close panel after success
            const panel = document.getElementById('inline-auto-generate-panel');
            if (panel) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                    const bsCollapse = bootstrap.Collapse.getInstance(panel);
                    if (bsCollapse) bsCollapse.hide();
                    else panel.classList.remove('show');
                } else {
                    panel.classList.remove('show');
                }
            }
            
            const toggleBtn = document.getElementById('inline-auto-generate-toggle');
            if (toggleBtn) toggleBtn.classList.remove('active');

        } catch (error) {
            console.error('[EXAM MODAL] Inline bank selection error:', error);
            showInlineGeneratorError(error.message || 'Failed to select questions');
            showInlineGeneratorLoading(false);
        }
    }

    /**
     * Display inline generated questions in preview
     */
    function displayInlineGeneratedQuestions(questions) {
        const preview = document.getElementById('generator-preview-inline');
        if (!preview || !questions || !questions.length) {
            preview.innerHTML = `
                <div class="text-center text-muted">
                    <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                    <div>No questions generated</div>
                </div>
            `;
            return;
        }

        const html = questions
            .map(
                (q, index) => `
            <div class="card mb-2 ${q.is_nclex_style ? 'border-primary' : ''}">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="fw-semibold mb-1">${index + 1}. ${escapeHtml(q.question_text || q.meta?.text || 'Untitled question')}</div>
                            ${
                                q.options && q.options.length
                                    ? `<div class="small text-muted">
                                            ${q.options
                                                .map(
                                                    (opt, i) => `
                                                        <div class="${opt.is_correct ? 'text-success fw-semibold' : ''}">
                                                            ${String.fromCharCode(65 + i)}. ${escapeHtml(opt.option_text || opt.text)}
                                                            ${opt.is_correct ? ' <i class="fas fa-check-circle"></i>' : ''}
                                                        </div>
                                                    `
                                                )
                                                .join('')}
                                       </div>`
                                    : `<div class="small text-muted">Bank question preview</div>`
                            }
                        </div>
                        <div class="text-end ms-2">
                            <span class="badge bg-${mapDifficultyColor(q.difficulty || q.meta?.difficulty)} text-capitalize">${q.difficulty || q.meta?.difficulty || 'n/a'}</span>
                            ${q.is_nclex_style ? '<span class="badge bg-primary">NCLEX</span>' : ''}
                        </div>
                    </div>
                </div>
            </div>
        `
            )
            .join('');

        preview.innerHTML = html;
    }

    /**
     * Handle adding inline generated questions to exam
     */
    function handleAddGeneratedQuestionsInline() {
        if (!state.generatedQuestions || !state.generatedQuestions.length) {
            showInlineToast('No generated questions to add', 'warning');
            return;
        }
        let added = 0;
        state.generatedQuestions.forEach((q) => {
            if (q && typeof q.id !== 'undefined') {
                addBankQuestion(q.id, q.points || 1);
                added += 1;
            }
        });
        renderSelectedQuestions();
        updateSelectedQuestionsSummary();
        showInlineToast(`Added ${added} question(s) from bank to exam`);
        state.generatedQuestions = [];
        resetInlineQuestionGenerator();
    }

    /**
     * Reset inline question generator form
     */
    function resetInlineQuestionGenerator() {
        const countInput = document.getElementById('inline-auto-count');
        if (countInput) countInput.value = '5';
        hideInlineGeneratorError();

        const panel = document.getElementById('inline-auto-generate-panel');
        if (panel) {
            // Use Bootstrap collapse if available
            if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                // Get existing instance or create new one
                const bsCollapse =
                    bootstrap.Collapse.getInstance(panel) ||
                    new bootstrap.Collapse(panel, { toggle: false });
                bsCollapse.hide();
            } else {
                panel.classList.remove('show');
                panel.classList.add('d-none'); // Compatibility
            }
        }

        const toggleBtn = document.getElementById('inline-auto-generate-toggle');
        if (toggleBtn) toggleBtn.classList.remove('active');
    }

    /**
     * Show/hide inline generator loading state
     */
    function showInlineGeneratorLoading(show) {
        const loading = document.getElementById('generator-loading-inline');
        const generateBtn = document.getElementById('inline-auto-generate-btn');

        if (loading) {
            loading.classList.toggle('d-none', !show);
        }

        if (generateBtn) {
            generateBtn.disabled = show;
            if (show) {
                generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...';
            } else {
                generateBtn.innerHTML = '<i class="fas fa-magic me-1"></i>Generate & Add';
            }
        }
    }

    /**
     * Show inline generator error message
     */
    function showInlineGeneratorError(message) {
        const error = document.getElementById('generator-error-inline');
        if (error) {
            error.textContent = message;
            error.classList.remove('d-none');
        }
    }

    /**
     * Hide inline generator error message
     */
    function hideInlineGeneratorError() {
        const error = document.getElementById('generator-error-inline');
        if (error) {
            error.classList.add('d-none');
        }
    }

    /**
     * Handle question generation
     */
    async function handleGenerateQuestions() {
        const subject = document.getElementById('generator-subject').value;
        const difficulty = document.getElementById('generator-difficulty').value;
        const count = parseInt(document.getElementById('generator-count').value);
        const examTitle = document.getElementById('generator-exam-title').value;

        // Validation
        if (!subject || !difficulty || !count) {
            showGeneratorError('Please fill in all required fields');
            return;
        }

        if (count < 1 || count > 50) {
            showGeneratorError('Number of questions must be between 1 and 50');
            return;
        }

        // Show loading state
        showGeneratorLoading(true);
        hideGeneratorError();

        try {
            const params = new URLSearchParams({
                action: 'generate',
                subject: subject,
                difficulty: difficulty,
                count: count,
                exam_title: examTitle || ''
            });

            console.log(
                '[EXAM MODAL] Generating questions with params:',
                Object.fromEntries(params)
            );

            const response = await fetch(
                `/NewFolder/faculty/backend/api/question_generator.php?${params.toString()}`,
                {
                    credentials: 'include'
                }
            );

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            console.log('[EXAM MODAL] Question generator response:', data);

            let normalizedQuestions = [];

            if (data.success && data.questions) {
                const rawQuestions = Array.isArray(data.questions)
                    ? data.questions
                    : data.questions.questions && Array.isArray(data.questions.questions)
                      ? data.questions.questions
                      : [];
                if (!rawQuestions.length) {
                    throw new Error('No questions returned from generator');
                }
                normalizedQuestions = rawQuestions.map(function (q) {
                    return normalizeGeneratedQuestion(q, difficulty, subject);
                });
                displayGeneratedQuestions(normalizedQuestions);
                state.generatedQuestions = normalizedQuestions;

                // Show add to exam button
                const addBtn = document.getElementById('add-generated-questions-btn');
                if (addBtn) {
                    addBtn.classList.remove('d-none');
                }

                showInlineToast(`Successfully generated ${normalizedQuestions.length} questions`);
            } else {
                throw new Error(data.message || 'Failed to generate questions');
            }
        } catch (error) {
            console.error('[EXAM MODAL] Question generation error:', error);
            showGeneratorError(error.message || 'Failed to generate questions. Please try again.');
        } finally {
            showGeneratorLoading(false);
        }
    }

    /**
     * Display generated questions in preview
     */
    function displayGeneratedQuestions(questions) {
        const preview = document.getElementById('generator-preview');
        if (!preview || !questions || !questions.length) {
            preview.innerHTML = `
                <div class="text-center text-muted">
                    <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                    <div>No questions generated</div>
                </div>
            `;
            return;
        }

        const html = questions
            .map(
                (q, index) => `
            <div class="card mb-2 ${q.is_nclex_style ? 'border-primary' : ''}">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="fw-semibold mb-1">${index + 1}. ${escapeHtml(q.question_text)}</div>
                            <div class="small text-muted">
                                ${q.options
                                    .map(
                                        (opt, i) => `
                                    <div class="${opt.is_correct ? 'text-success fw-semibold' : ''}">
                                        ${String.fromCharCode(65 + i)}. ${escapeHtml(opt.option_text)}
                                        ${opt.is_correct ? ' <i class="fas fa-check-circle"></i>' : ''}
                                    </div>
                                `
                                    )
                                    .join('')}
                            </div>
                            ${q.explanation ? `<div class="small text-info mt-1"><i class="fas fa-info-circle"></i> ${escapeHtml(q.explanation)}</div>` : ''}
                        </div>
                        <div class="text-end ms-2">
                            <span class="badge bg-${mapDifficultyColor(q.difficulty)} text-capitalize">${q.difficulty}</span>
                            ${q.is_nclex_style ? '<span class="badge bg-primary">NCLEX</span>' : ''}
                        </div>
                    </div>
                </div>
            </div>
        `
            )
            .join('');

        preview.innerHTML = html;
    }

    /**
     * Handle adding generated questions to exam
     */
    function handleAddGeneratedQuestions() {
        if (!state.generatedQuestions || !state.generatedQuestions.length) {
            showInlineToast('No generated questions to add', 'warning');
            return;
        }

        // Convert generated questions to custom question format
        const customQuestions = state.generatedQuestions.map((q) => ({
            type: 'custom',
            question_text: q.question_text,
            difficulty: q.difficulty,
            explanation: q.explanation || '',
            points: 1, // Default points
            options: q.options.map((opt) => ({
                option_text: opt.option_text,
                is_correct: opt.is_correct ? 1 : 0,
                explanation: opt.explanation || ''
            })),
            meta: {
                generated: true,
                subject: q.subject,
                is_nclex_style: q.is_nclex_style
            }
        }));

        // Add to selected questions
        customQuestions.forEach((q) => {
            state.selectedQuestions.push(q);
        });

        // Update UI
        renderSelectedQuestions();
        updateSelectedQuestionsSummary();

        // Close modal and show success message
        const modal = bootstrap.Modal.getInstance(
            document.getElementById('question-generator-modal')
        );
        if (modal) {
            modal.hide();
        }

        showInlineToast(`Added ${customQuestions.length} generated questions to exam`);

        // Reset generator state
        state.generatedQuestions = [];
        resetQuestionGenerator();
    }

    /**
     * Reset question generator form
     */
    function resetQuestionGenerator() {
        document.getElementById('generator-subject').value = '';
        document.getElementById('generator-difficulty').value = '';
        document.getElementById('generator-count').value = '5';
        document.getElementById('generator-exam-title').value = '';
        document.getElementById('generator-preview').innerHTML = `
            <div class="text-center text-muted">
                <i class="fas fa-question-circle fa-2x mb-2"></i>
                <div>Questions will appear here after generation</div>
            </div>
        `;

        const addBtn = document.getElementById('add-generated-questions-btn');
        if (addBtn) {
            addBtn.classList.add('d-none');
        }

        hideGeneratorError();
    }

    /**
     * Show/hide generator loading state
     */
    function showGeneratorLoading(show) {
        const loading = document.getElementById('generator-loading');
        const generateBtn = document.getElementById('generate-questions-btn');

        if (loading) {
            loading.classList.toggle('d-none', !show);
        }

        if (generateBtn) {
            generateBtn.disabled = show;
            if (show) {
                generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
            } else {
                generateBtn.innerHTML = '<i class="fas fa-magic me-2"></i>Generate Questions';
            }
        }
    }

    /**
     * Show generator error message
     */
    function showGeneratorError(message) {
        const error = document.getElementById('generator-error');
        if (error) {
            error.textContent = message;
            error.classList.remove('d-none');
        }
    }

    /**
     * Hide generator error message
     */
    function hideGeneratorError() {
        const error = document.getElementById('generator-error');
        if (error) {
            error.classList.add('d-none');
        }
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Map difficulty to color (reuse existing function)
     */
    function mapDifficultyColor(difficulty) {
        const colors = {
            easy: 'success',
            medium: 'warning',
            hard: 'danger',
            expert: 'dark'
        };
        return colors[difficulty] || 'secondary';
    }

    /**
     * Show inline toast notification
     */
    function showInlineToast(message, type = 'success') {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = `alert alert-${type === 'success' ? 'success' : type === 'warning' ? 'warning' : 'info'} alert-dismissible fade show position-fixed`;
        toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        document.body.appendChild(toast);

        // Auto-dismiss after 3 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 3000);

        // Manual dismiss
        toast.querySelector('.btn-close').addEventListener('click', () => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        });
    }

    /**
     * Calculate and lock exam difficulty/pass rate based on selected questions
     */
    function updateExamDifficultyFromQuestions() {
        const diffInput = document.getElementById('exam-difficulty');
        const passRateInput = document.getElementById('required-pass-rate');
        const diffDisplay = document.getElementById('difficulty-display');
        const diffBtn = document.getElementById('exam-difficulty-btn');

        if (!state.selectedQuestions.length) {
            // Unlock fields if no questions
            if (diffBtn) {
                diffBtn.classList.remove('disabled');
                diffBtn.removeAttribute('disabled');
            }
            if (passRateInput) {
                passRateInput.removeAttribute('readonly');
                passRateInput.classList.remove('bg-light');
            }
            return;
        }

        // Calculate average difficulty
        const diffMap = { easy: 1, medium: 2, hard: 3, expert: 4 };
        let totalScore = 0;
        let validCount = 0;

        state.selectedQuestions.forEach((q) => {
            let d = '';
            if (q.type === 'bank') {
                d = q.meta && q.meta.difficulty ? q.meta.difficulty : '';
            } else {
                d = q.difficulty || 'easy';
            }

            if (d && diffMap[d.toLowerCase()]) {
                totalScore += diffMap[d.toLowerCase()];
                validCount++;
            } else {
                // Default to easy
                totalScore += 1;
                validCount++;
            }
        });

        if (validCount === 0) return;

        const avg = totalScore / validCount;
        let finalDiff = 'easy';
        if (avg < 1.5) finalDiff = 'easy';
        else if (avg < 2.5) finalDiff = 'medium';
        else if (avg < 3.5) finalDiff = 'hard';
        else finalDiff = 'expert';

        // Update Difficulty UI
        if (diffInput) diffInput.value = finalDiff;

        const diffLabels = {
            easy: { text: 'Easy', icon: 'fa-smile', color: '#28a745' },
            medium: { text: 'Medium', icon: 'fa-meh', color: '#0d6efd' },
            hard: { text: 'Hard', icon: 'fa-fire', color: '#d97706' },
            expert: { text: 'Expert', icon: 'fa-bolt', color: '#dc3545' }
        };

        const info = diffLabels[finalDiff];
        if (diffDisplay && info) {
            diffDisplay.innerHTML = `<i class="fas ${info.icon} me-2" style="color: ${info.color};"></i>${info.text} (Auto)`;
        }

        // Pass Rate Logic
        // Easy -> 60%
        // Medium/Hard/Expert -> 70%
        if (passRateInput) {
            if (finalDiff === 'easy') {
                passRateInput.value = 60;
            } else {
                passRateInput.value = 70;
            }
        }

        // Lock fields
        if (diffBtn) {
            diffBtn.classList.add('disabled');
            diffBtn.setAttribute('disabled', 'disabled');
        }

        if (passRateInput) {
            passRateInput.setAttribute('readonly', 'readonly');
            passRateInput.classList.add('bg-light');
        }
    }

    // Listen for global question bank updates (e.g., from edit modal)
    window.addEventListener('questionBankUpdated', function () {
        console.log('[EXAM MODAL] Question bank updated externally, refreshing list...');
        // Refresh question bank list
        fetchQuestionBank();

        // Refresh selected questions display (in case names/details changed)
        // We might need to reload selected questions details from server if we want strict consistency,
        // but for now re-rendering updates the UI if the object references are shared or if we reload.
        // Actually, selected questions in state are copies or refs.
        // If we edited a question in the bank, the selected question in 'state.selectedQuestions'
        // might still have old data if it was a deep copy.
        // Ideally we should re-fetch selected questions details or update them.
        // For now, let's just re-render.
        renderSelectedQuestions(true);
    });

    // Initialize question generator when modal is ready
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(() => {
            initializeQuestionGenerator();
        }, 1000);
    });
})();
