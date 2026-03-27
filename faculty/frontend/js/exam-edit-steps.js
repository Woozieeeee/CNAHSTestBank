/**
 * Dedicated Edit Exam Steps Controller
 */
(function () {
    'use strict';

    const API = '/NewFolder/faculty/backend/api/exams.php';
    const API_QUESTIONS = '/NewFolder/faculty/backend/api/questions.php';
    let modalEl = null;

    // Helper
    const getEl = (id) => document.getElementById(id);

    // Defer initialization to ensure DOM is ready
    function init() {
        console.log('[EDIT STEPS] Initializing...');
        modalEl = document.getElementById('modal-edit-exam-steps');
        if (!modalEl) {
            console.error(
                '[EDIT STEPS] CRITICAL: Modal element #modal-edit-exam-steps NOT found! Retrying in 500ms...'
            );
            setTimeout(init, 500); // Retry once just in case
            return;
        }
        console.log('[EDIT STEPS] Modal element found:', modalEl);

        // Ensure global function is available immediately
        if (!window.openEditExamModal || window.openEditExamModal.isPlaceholder) {
            window.openEditExamModal = function (id) {
                console.log('[EDIT STEPS] Placeholder called for ID:', id);
                if (typeof openEdit === 'function') {
                    console.log('[EDIT STEPS] Delegating to real openEdit');
                    openEdit(id);
                } else {
                    console.warn('[EDIT STEPS] openEdit not ready yet. Retrying in 100ms...');
                    setTimeout(() => window.openEditExamModal(id), 100);
                }
            };
            window.openEditExamModal.isPlaceholder = true;
        }

        initializeController();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        // If already loaded, run immediately
        setTimeout(init, 0);
    }

    let steps, contents, prevBtn, nextBtn, saveBtn, saveDraftBtn;
    let selectedList, selectedEmpty, selectedCount, selectedTotal;
    let addOptionBtn, addCustomBtn, cancelCustomEditBtn, optionList;
    let editingQuestionIndex = null;
    let btnRestore, btnDiscard, draftTimeEl;

    // Global exposure placeholder
    // This is now handled in init() but we keep a very early placeholder just in case
    if (!window.openEditExamModal) {
        window.openEditExamModal = function (id) {
            console.warn('[EDIT STEPS] Early placeholder called. Waiting for init...');
            setTimeout(() => {
                if (
                    typeof window.openEditExamModal === 'function' &&
                    !window.openEditExamModal.isEarlyPlaceholder
                ) {
                    window.openEditExamModal(id);
                } else {
                    alert('Edit controller loading...');
                }
            }, 500);
        };
        window.openEditExamModal.isEarlyPlaceholder = true;
    }

    function initEditDateTime() {
        if (window.editDateTimeController) return;
        if (typeof DateTimeController === 'undefined') {
            console.error('[EDIT STEPS] DateTimeController not found');
            return;
        }
        window.editDateTimeController = new DateTimeController({
            dateInputId: 'edit-exam-date-picker',
            timeInputId: 'edit-exam-time-picker',
            hiddenInputId: 'edit-exam-date',
            clockId: 'edit-clock-face',
            periodToggleId: 'edit-time-period',
            presetsSelector: '.time-preset-badge',
            calendarContainerId: 'edit-inline-calendar',
            calendarGridId: 'edit-inline-calendar-grid',
            calendarLabelId: 'edit-inline-calendar-label',
            calendarPrevBtnId: 'edit-inline-calendar-prev',
            calendarNextBtnId: 'edit-inline-calendar-next'
        });
    }

    function initEditSelectedPaginationListeners() {
        const nav = document.getElementById('edit-selected-pagination-nav');
        if (nav) {
            nav.addEventListener('click', (e) => {
                const btn = e.target.closest('button');
                if (!btn) return;
                const action = btn.dataset.action;
                if (action === 'prev') {
                    selectedPagination.page--;
                    renderSelected();
                } else if (action === 'next') {
                    selectedPagination.page++;
                    renderSelected();
                }
            });
        }

        const pageSize = document.getElementById('edit-selected-items-per-page');
        if (pageSize) {
            pageSize.addEventListener('change', () => {
                selectedPagination.limit = parseInt(pageSize.value);
                selectedPagination.page = 1;
                renderSelected();
            });
        }
    }

    function setupRestoreHandlers() {
        const inputsToWatch = [
            'edit-exam-title',
            'edit-required-pass-rate',
            'edit-exam-duration',
            'edit-exam-date',
            'edit-exam-description',
            'edit-exam-instructions',
            'edit-exam-difficulty',
            'edit-shuffle-questions',
            'edit-shuffle-options',
            'edit-prevent-backtracking',
            'edit-show-results-after',
            'edit-results-available-at',
            'edit-show-correct-answers',
            'edit-allow-review',
            'edit-disable-copy-paste',
            'edit-fullscreen-mode',
            'edit-detect-tab-switch'
        ];
        inputsToWatch.forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', saveDraft);
                el.addEventListener('input', saveDraft);
            }
        });

        if (btnRestore) {
            btnRestore.addEventListener('click', () => {
                const draft = loadDraft();
                if (draft) {
                    applyDraft(draft);
                    const rm = getRestoreModal();
                    if (rm) rm.hide();
                }
            });
        }

        if (btnDiscard) {
            btnDiscard.addEventListener('click', () => {
                clearDraft();
                const rm = getRestoreModal();
                if (rm) rm.hide();
                if (serverExamData) {
                    populateExam(serverExamData);
                    isPopulating = false;
                    saveDraft();
                }
            });
        }
    }

    function attachEditCharCounter(inputId, counterId) {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', () => updateEditCharCounter(inputId, counterId));
        }
    }

    function updateEditCharCounter(inputId, counterId) {
        const input = document.getElementById(inputId);
        const counter = document.getElementById(counterId);
        if (input && counter) {
            counter.textContent = input.value.length;
        }
    }

    function updateDuplicateBannerFromTitle(title) {
        const banner = getEl('edit-duplicate-banner');
        if (!banner) return;
        let isDuplicate = /\(\s*Copy\s*\)\s*$/i.test(title || '');
        if (!isDuplicate && currentExamId) {
            try {
                const key = `exam-duplicate-of:${currentExamId}`;
                const originalId = localStorage.getItem(key);
                if (originalId) {
                    isDuplicate = true;
                }
            } catch (_) {}
        }
        banner.classList.toggle('d-none', !isDuplicate);
    }

    function applyDraft(draft) {
        if (!draft) return;
        isPopulating = true;

        getEl('edit-exam-title').value = draft.title || '';
        updateDuplicateBannerFromTitle(draft.title || '');
        getEl('edit-exam-section').value = draft.section || '';
        getEl('edit-exam-section-id').value = draft.sectionId || '';
        const draftDifficulty = draft.difficulty || 'easy';
        setEditDifficulty(draftDifficulty);
        const draftDefaultPassRate = draftDifficulty === 'easy' ? 60 : 70;
        getEl('edit-required-pass-rate').value = draft.passRate || draftDefaultPassRate;
        getEl('edit-exam-duration').value = draft.duration || 60;

        const dateVal = draft.date || '';
        getEl('edit-exam-date').value = dateVal;

        if (dateVal && dateVal.includes('T')) {
            const [d, t] = dateVal.split('T');
            if (window.editDateTimeController) {
                window.editDateTimeController.controls.dateInput.value = d;
                window.editDateTimeController.controls.timeInput.value = t;
                window.editDateTimeController.syncAll();
            } else {
                const dp = getEl('edit-exam-date-picker');
                const tp = getEl('edit-exam-time-picker');
                if (dp) dp.value = d;
                if (tp) tp.value = t;
            }
        }

        getEl('edit-exam-description').value = draft.description || '';
        getEl('edit-exam-instructions').value = draft.instructions || '';

        if (draft.settings) {
            getEl('edit-shuffle-questions').checked = !!draft.settings.shuffleQuestions;
            getEl('edit-shuffle-options').checked = !!draft.settings.shuffleOptions;
            getEl('edit-prevent-backtracking').checked = !!draft.settings.preventBacktracking;
            getEl('edit-show-results-after').checked = !!draft.settings.showResultsAfter;
            getEl('edit-results-available-at').value = draft.settings.resultsAvailableAt || '';
            getEl('edit-show-correct-answers').checked = !!draft.settings.showCorrectAnswers;
            getEl('edit-allow-review').checked = !!draft.settings.allowReview;
        }

        if (draft.security) {
            getEl('edit-disable-copy-paste').checked = !!draft.security.disableCopyPaste;
            getEl('edit-fullscreen-mode').checked = !!draft.security.fullscreenMode;
            getEl('edit-detect-tab-switch').checked = !!draft.security.detectTabSwitch;
        }

        if (draft.mode) {
            const modeEl = getEl('edit-exam-mode');
            if (modeEl) modeEl.value = draft.mode;
        }

        selectedQuestions = draft.questions || [];
        renderSelected();

        isPopulating = false;
    }

    function initializeController() {
        steps = Array.from(modalEl.querySelectorAll('.exam-step'));
        contents = Array.from(modalEl.querySelectorAll('.exam-step-content'));
        prevBtn = document.getElementById('edit-btn-prev-step');
        nextBtn = document.getElementById('edit-btn-next-step');
        saveBtn = document.getElementById('edit-btn-save');
        saveDraftBtn = document.getElementById('edit-btn-save-draft');

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                if (currentStep === 1 && (!selectedQuestions || selectedQuestions.length === 0)) {
                    alert('Please add at least one question before continuing.');
                    return;
                }
                if (currentStep < 5) showStep(currentStep + 1);
            });
        }
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (currentStep > 1) showStep(currentStep - 1);
            });
        }
        if (saveDraftBtn) {
            saveDraftBtn.addEventListener('click', () => {
                saveDraftAndPersist();
            });
        }

        selectedList = document.getElementById('edit-selected-questions-list');
        selectedEmpty = document.getElementById('edit-selected-empty-state');
        selectedCount = document.getElementById('edit-selected-question-count');
        selectedTotal = document.getElementById('edit-selected-total-points');

        addOptionBtn = document.getElementById('edit-add-option-row');
        addCustomBtn = document.getElementById('edit-add-custom-question-btn');
        cancelCustomEditBtn = document.getElementById('edit-cancel-custom-edit');
        optionList = document.getElementById('edit-custom-option-list');

        btnRestore = document.getElementById('edit-restorePromptRestoreBtn');
        btnDiscard = document.getElementById('edit-restorePromptDiscardBtn');
        draftTimeEl = document.getElementById('edit-draft-time');

        // Re-expose the real function
        window.openEditExamModal = openEdit;
        if (window.setCustomEditModal) {
            window.setCustomEditModal(openEdit);
        }

        console.log('[EDIT STEPS] Controller initialized and openEdit exposed');

        // Initialize controls
        if (document.getElementById('edit-exam-date-picker')) {
            initEditDateTime();
            loadEditFacultySubject();
            initEditBankListeners();
            // Initial load of question bank so users see data immediately
            fetchEditQuestionBank({ page: 1 });
            initEditSelectedPaginationListeners();

            // Difficulty Dropdown Logic
            const difficultyOptions = modalEl.querySelectorAll('.edit-difficulty-option');
            difficultyOptions.forEach(opt => {
                opt.addEventListener('click', function(e) {
                    e.preventDefault();
                    const value = this.dataset.value;
                    setEditDifficulty(value);
                    saveDraft();
                });
            });

            // Standard Select Logic
            const difficultySelect = document.getElementById('edit-exam-difficulty');
            if (difficultySelect) {
                difficultySelect.addEventListener('change', () => {
                    saveDraft();
                });
            }
        }

        attachEditCharCounter('edit-exam-title', 'edit-title-counter');
        attachEditCharCounter('edit-exam-description', 'edit-description-counter');
        attachEditCharCounter('edit-exam-instructions', 'edit-instructions-counter');

        const titleInput = document.getElementById('edit-exam-title');
        if (titleInput) {
            titleInput.addEventListener('input', () => {
                updateDuplicateBannerFromTitle(titleInput.value);
            });
        }

        attachEditCharCounter('edit-exam-title', 'edit-title-counter');
        attachEditCharCounter('edit-exam-description', 'edit-description-counter');
        attachEditCharCounter('edit-exam-instructions', 'edit-instructions-counter');

        // Setup restore modal handlers
        setupRestoreHandlers();

        if (modalEl && modalEl.dataset.autoSaveOnClose !== 'true') {
            modalEl.addEventListener('hidden.bs.modal', () => {
                try {
                    saveDraft();
                } catch (_) {}
            });
            modalEl.dataset.autoSaveOnClose = 'true';
        }
    }

    // ... rest of the file ...

    // --- Edit Difficulty Logic ---
    function setEditDifficulty(value, label) {
        const hidden = getEl('edit-exam-difficulty');
        const display = getEl('edit-difficulty-display');
        const btn = getEl('edit-exam-difficulty-btn');

        if (hidden) {
            hidden.value = value;
            hidden.classList.remove('is-invalid');
            if (value) {
                hidden.classList.add('is-valid');
            } else {
                hidden.classList.remove('is-valid');
            }
        }

        if (display) {
            if (!label) {
                switch (value) {
                    case 'easy':
                        label = 'Easy';
                        break;
                    case 'medium':
                        label = 'Medium';
                        break;
                    case 'hard':
                        label = 'Hard';
                        break;
                    case 'expert':
                        label = 'Expert';
                        break;
                    default:
                        label = value
                            ? value.charAt(0).toUpperCase() + value.slice(1)
                            : 'Select Difficulty';
                }
            }
            display.textContent = label;

            if (btn) {
                btn.classList.remove('is-invalid');
                if (value) {
                    btn.classList.add('is-valid');
                    btn.style.borderColor = '#28a745';
                    btn.style.backgroundColor = '#f0f9f0';
                    btn.style.color = '#155724';
                } else {
                    btn.classList.remove('is-valid');
                    btn.style.borderColor = '';
                    btn.style.backgroundColor = '';
                    btn.style.color = '';
                }
            }
        }
    }

    // --- Subject Detection Logic ---
    async function loadEditFacultySubject() {
        const displayEl = document.getElementById('edit-faculty-subject-display');
        if (!displayEl) return;

        try {
            // Check session first
            const cachedSubject = sessionStorage.getItem('faculty-subject');
            if (cachedSubject) {
                displayEl.textContent = cachedSubject;
                return;
            }

            // Fallback to API calls
            const response = await fetch('/NewFolder/faculty/backend/api/faculty_profile.php', {
                credentials: 'include'
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data && data.data.subject) {
                    displayEl.textContent = data.data.subject;
                    sessionStorage.setItem('faculty-subject', data.data.subject);
                    return;
                }
            }

            // Try courses if profile fails
            const coursesResponse = await fetch('/NewFolder/faculty/backend/api/my_courses.php', {
                credentials: 'include'
            });
            if (coursesResponse.ok) {
                const coursesData = await coursesResponse.json();
                if (coursesData.success && coursesData.items && coursesData.items.length > 0) {
                    const subject =
                        coursesData.items[0].subject || coursesData.items[0].course_name;
                    displayEl.textContent = subject;
                    sessionStorage.setItem('faculty-subject', subject);
                    return;
                }
            }

            displayEl.textContent = 'General Science'; // Default fallback
        } catch (error) {
            console.error('[EDIT STEPS] Error loading subject:', error);
            displayEl.textContent = 'Error loading subject';
        }
    }

    function initEditBankListeners() {
        // Search
        const bankSearchInput = getEl('edit-question-bank-search');
        if (bankSearchInput) {
            let debounceTimer;
            bankSearchInput.addEventListener('input', (e) => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    questionPool.pagination.page = 1;
                    fetchEditQuestionBank({ page: 1 });
                }, 300);
            });
        }

        // Refresh
        const bankRefreshBtn = getEl('edit-question-bank-refresh');
        if (bankRefreshBtn) {
            bankRefreshBtn.addEventListener('click', () => {
                fetchEditQuestionBank({ page: 1 });
            });
        }

        // Pagination
        const paginationNav = getEl('edit-modal-pagination-nav');
        if (paginationNav) {
            paginationNav.addEventListener('click', (e) => {
                const btn = e.target.closest('button');
                if (!btn) return;

                const action = btn.dataset.action;
                if (action === 'prev' && questionPool.pagination.page > 1) {
                    fetchEditQuestionBank({ page: questionPool.pagination.page - 1 });
                } else if (
                    action === 'next' &&
                    questionPool.pagination.page < questionPool.pagination.pages
                ) {
                    fetchEditQuestionBank({ page: questionPool.pagination.page + 1 });
                }
            });
        }

        // Page size selector for question bank (if present)
        const pageSizeSelect = getEl('edit-modal-items-per-page');
        if (pageSizeSelect) {
            pageSizeSelect.addEventListener('change', () => {
                const newLimit =
                    parseInt(pageSizeSelect.value) || questionPool.pagination.limit || 10;
                questionPool.pagination.limit = newLimit;
                fetchEditQuestionBank({ page: 1, limit: newLimit });
            });
        }

        // Auto Generate Toggle
        const autoGenToggle = getEl('edit-inline-auto-generate-toggle');
        if (autoGenToggle) {
            autoGenToggle.addEventListener('click', () => {
                const panel = document.getElementById('edit-inline-auto-generate-panel');
                if (panel && window.bootstrap) {
                    const bsCollapse = bootstrap.Collapse.getInstance(panel) || new bootstrap.Collapse(panel);
                    bsCollapse.toggle();
                }
            });
        }

        // Auto Generate (Inline)
        const autoGenBtn = getEl('edit-inline-auto-generate-btn');
        if (autoGenBtn) {
            autoGenBtn.addEventListener('click', autoGenerateEditQuestions);
        }

        // Auto Generate (Modal)
        const modalGenBtn = getEl('edit-generate-questions-btn');
        if (modalGenBtn) {
            modalGenBtn.addEventListener('click', handleModalQuestionGeneration);
        }

        const modalAddGenBtn = getEl('edit-add-generated-questions-btn');
        if (modalAddGenBtn) {
            modalAddGenBtn.addEventListener('click', addGeneratedQuestionsToExam);
        }

        // Bank Tab Activation
        const bankTab = getEl('edit-tab-question-bank');
        if (bankTab) {
            bankTab.addEventListener('shown.bs.tab', () => {
                if (questionPool.cache.length === 0 && !questionPool.loading) {
                    fetchEditQuestionBank();
                }
            });
        }

        // Add Custom Question
        const addCustomBtn = getEl('edit-add-custom-question-btn');
        if (addCustomBtn) {
            addCustomBtn.addEventListener('click', addEditCustomQuestion);
        }

        // Add Option Row
        const addOptionBtn = getEl('edit-add-option-row');
        if (addOptionBtn) {
            addOptionBtn.addEventListener('click', () => {
                addOptionRow();
                saveDraft();
            });
        }
    }

    async function autoGenerateEditQuestions() {
        const difficultySelect = getEl('edit-inline-auto-difficulty');
        const countInput = getEl('edit-inline-auto-count');
        const btn = getEl('edit-inline-auto-generate-btn');

        if (!countInput || !btn) return;

        const difficulty = difficultySelect ? difficultySelect.value : '';
        const count = parseInt(countInput.value) || 5;

        const excludeIds = selectedQuestions
            .filter((q) => q.type === 'bank' && (q.bank_question_id || q.question_id))
            .map((q) => q.bank_question_id || q.question_id);

        const originalBtnText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...';
        btn.disabled = true;

        try {
            let needed = count;
            let added = 0;
            let localExclude = excludeIds.slice();

            // Display helpers
            const loadingEl = getEl('edit-generator-loading-inline');
            const errorEl = getEl('edit-generator-error-inline');
            if (loadingEl) loadingEl.classList.remove('d-none');
            if (errorEl) errorEl.classList.add('d-none');

            const addBatch = (items) => {
                // Shuffle items for randomness
                items.sort(() => Math.random() - 0.5);
                
                items.forEach((q) => {
                    const exists = selectedQuestions.some(
                        (sq) =>
                            sq.type === 'bank' &&
                            String(sq.bank_question_id || sq.question_id) === String(q.id)
                    );
                    if (exists || added >= needed) return;
                    
                    const options = Array.isArray(q.options)
                        ? q.options.map((opt) => ({
                              text: opt.option_text || opt.text || '',
                              is_correct: !!(
                                  opt.is_correct === 1 ||
                                  opt.is_correct === true ||
                                  opt.correct
                              )
                          }))
                        : [];
                        
                    selectedQuestions.push({
                        type: 'bank',
                        bank_question_id: q.id,
                        points: q.default_points || q.points || 1,
                        meta: {
                            text: q.question_text,
                            difficulty: q.difficulty || q.difficulty_level
                        },
                        options: options
                    });
                    added++;
                    localExclude.push(q.id);
                });
            };

            // Fetch questions using list action (more reliable)
            const listParams = new URLSearchParams();
            listParams.append('action', 'list');
            if (difficulty) listParams.append('difficulty', difficulty);
            listParams.append('page', '1');
            listParams.append('limit', '100'); // Fetch a large batch to randomize from
            
            // If we have a subject from session, use it
            const subject = sessionStorage.getItem('faculty-subject');
            if (subject) listParams.append('search', subject);

            const res = await fetch(`${API_QUESTIONS}?${listParams.toString()}`, {
                credentials: 'include'
            });
            const data = await res.json();
            
            const items = (data.data && data.data.questions) || data.questions || [];
            
            if (items.length > 0) {
                addBatch(items);
            }

            // Fallback: Try without difficulty if we didn't get enough
            if (added < needed && difficulty) {
                 const listParams2 = new URLSearchParams();
                listParams2.append('action', 'list');
                listParams2.append('page', '1');
                listParams2.append('limit', '50');
                if (subject) listParams2.append('search', subject);
                
                const res2 = await fetch(`${API_QUESTIONS}?${listParams2.toString()}`, {
                    credentials: 'include'
                });
                const data2 = await res2.json();
                const items2 = (data2.data && data2.data.questions) || data2.questions || [];
                if (items2.length > 0) addBatch(items2);
            }

            if (added > 0) {
                renderSelected();
                updateEditHeaderCounts();
                saveDraft();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Generated',
                        text: `Added ${added} questions.`,
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } else {
                 throw new Error('No matching questions found.');
            }

        } catch (e) {
            console.error('[EDIT STEPS] Auto-gen error', e);
            const errorEl = getEl('edit-generator-error-inline');
            if (errorEl) {
                errorEl.textContent = 'Failed to generate questions. Please try again.';
                errorEl.classList.remove('d-none');
            } else {
                alert('Failed to auto-generate questions');
            }
        } finally {
            btn.innerHTML = originalBtnText;
            btn.disabled = false;
            const loadingEl = getEl('edit-generator-loading-inline');
            if (loadingEl) loadingEl.classList.add('d-none');
             
            // Hide panel (using correct ID if possible, or fallback)
            const collapseEl = document.getElementById('edit-inline-auto-generate-panel');
            if (collapseEl && window.bootstrap) {
                const bsCollapse = bootstrap.Collapse.getInstance(collapseEl) || new bootstrap.Collapse(collapseEl);
                bsCollapse.hide();
            }
        }
    }

    // Modal Generator Logic (AI / Smart Search)
    let generatedPreviewQuestions = [];

    async function handleModalQuestionGeneration() {
        const subjectInput = getEl('edit-generator-subject');
        const countInput = getEl('edit-generator-count');
        const btn = getEl('edit-generate-questions-btn');
        const previewContainer = getEl('edit-generator-preview');
        const loadingEl = getEl('edit-generator-loading');
        const errorEl = getEl('edit-generator-error');
        const addBtn = getEl('edit-add-generated-questions-btn');

        if (!subjectInput || !countInput || !btn) return;

        const subject = subjectInput.value.trim();
        const count = parseInt(countInput.value) || 5;
        
        // Use difficulty from exam settings or modal display if available
        const diffDisplay = getEl('edit-generator-difficulty-display');
        const difficulty = diffDisplay ? (diffDisplay.textContent || diffDisplay.value || '').toLowerCase() : '';

        btn.disabled = true;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Searching...';
        
        if (loadingEl) loadingEl.classList.remove('d-none');
        if (errorEl) errorEl.classList.add('d-none');
        if (previewContainer) {
            previewContainer.classList.add('d-none');
            previewContainer.innerHTML = '';
        }
        if (addBtn) addBtn.classList.add('d-none');

        try {
            // Simulate AI generation by searching the question bank intelligently
            const params = new URLSearchParams();
            params.append('action', 'list');
            params.append('search', subject);
            if (difficulty && difficulty !== 'mixed') params.append('difficulty', difficulty);
            params.append('limit', '50'); // Fetch more to randomize

            const res = await fetch(`${API_QUESTIONS}?${params.toString()}`, { credentials: 'include' });
            const data = await res.json();
            
            let items = (data.data && data.data.questions) || data.questions || [];
            
            if (items.length === 0) {
                throw new Error('No questions found matching your topic. Try a broader term.');
            }

            // Shuffle and slice
            items.sort(() => Math.random() - 0.5);
            generatedPreviewQuestions = items.slice(0, count);

            // Render Preview
            if (previewContainer) {
                previewContainer.innerHTML = generatedPreviewQuestions.map((q, idx) => `
                    <div class="card mb-2 border-primary">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <span class="badge bg-primary mb-2">Q${idx + 1}</span>
                                <span class="badge bg-secondary">${q.difficulty || 'General'}</span>
                            </div>
                            <p class="mb-2 fw-medium">${q.question_text}</p>
                            <div class="small text-muted">${(q.options || []).length} options available</div>
                        </div>
                    </div>
                `).join('');
                previewContainer.classList.remove('d-none');
            }

            if (addBtn) addBtn.classList.remove('d-none');

        } catch (e) {
            console.error('[EDIT STEPS] Modal Gen Error:', e);
            if (errorEl) {
                errorEl.textContent = e.message;
                errorEl.classList.remove('d-none');
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (loadingEl) loadingEl.classList.add('d-none');
        }
    }

    function addGeneratedQuestionsToExam() {
        if (!generatedPreviewQuestions || generatedPreviewQuestions.length === 0) return;

        let added = 0;
        generatedPreviewQuestions.forEach(q => {
             const exists = selectedQuestions.some(
                (sq) => String(sq.bank_question_id || sq.question_id) === String(q.id)
             );
             if (exists) return;

             const options = Array.isArray(q.options)
                ? q.options.map((opt) => ({
                      text: opt.option_text || opt.text || '',
                      is_correct: !!(opt.is_correct === 1 || opt.is_correct === true)
                  }))
                : [];

             selectedQuestions.push({
                type: 'bank',
                bank_question_id: q.id,
                points: q.default_points || 1,
                meta: {
                    text: q.question_text,
                    difficulty: q.difficulty
                },
                options: options
             });
             added++;
        });

        renderSelected();
        saveDraft();
        
        // Close modal
        const modalEl = document.getElementById('edit-question-generator-modal');
        if (modalEl) {
             const bsModal = bootstrap.Modal.getInstance(modalEl);
             if (bsModal) bsModal.hide();
             // Also manually hide backdrops if needed
             document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
             document.body.classList.remove('modal-open');
             document.body.style.overflow = '';
             document.body.style.paddingRight = '';
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Added',
                text: `Added ${added} questions to your exam.`,
                timer: 1500,
                showConfirmButton: false
            });
        }
        
        // Reset
        generatedPreviewQuestions = [];
        const previewContainer = getEl('edit-generator-preview');
        if (previewContainer) {
            previewContainer.innerHTML = '';
            previewContainer.classList.add('d-none');
        }
        const addBtn = getEl('edit-add-generated-questions-btn');
        if (addBtn) addBtn.classList.add('d-none');
    }

    function addEditCustomQuestion() {
        const text = getEl('edit-custom-question-text').value.trim();
        if (!text) {
            alert('Question text is required');
            return;
        }

        const options = [];
        const optionRows = document.querySelectorAll('#edit-custom-option-list .custom-option-row');
        let hasCorrect = false;

        optionRows.forEach((row) => {
            const val = row.querySelector('input[type="text"]').value.trim();
            const isCorrect = row.querySelector('input[type="radio"]').checked;
            if (val) {
                options.push({ text: val, is_correct: isCorrect });
                if (isCorrect) hasCorrect = true;
            }
        });

        if (options.length < 2) {
            alert('At least 2 options are required');
            return;
        }
        if (!hasCorrect) {
            alert('Please select a correct answer');
            return;
        }

        const difficulty = getEl('edit-custom-question-difficulty').value || 'easy';
        const points = parseFloat(getEl('edit-custom-question-points').value) || 1;
        const explanation = getEl('edit-custom-question-explanation').value;

        if (
            editingQuestionIndex !== null &&
            editingQuestionIndex >= 0 &&
            editingQuestionIndex < selectedQuestions.length
        ) {
            selectedQuestions[editingQuestionIndex] = {
                ...selectedQuestions[editingQuestionIndex],
                type: 'custom',
                question_text: text,
                difficulty: difficulty,
                points: points,
                explanation: explanation,
                options: options
            };
        } else {
            selectedQuestions.push({
                type: 'custom',
                question_text: text,
                difficulty: difficulty,
                points: points,
                explanation: explanation,
                options: options
            });
        }

        renderSelected();
        saveDraft();

        const form = getEl('edit-custom-question-form');
        if (form) {
            form.reset();
            delete form.dataset.editingIndex;
        }
        const optionContainer = getEl('edit-custom-option-list');
        if (optionContainer) {
            optionContainer.innerHTML = '';
        }
        addOptionRow('', true);
        addOptionRow('');
        editingQuestionIndex = null;
        if (cancelCustomEditBtn) {
            cancelCustomEditBtn.classList.add('d-none');
        }
        const addBtn = getEl('edit-add-custom-question-btn');
        if (addBtn) {
            addBtn.innerHTML = '<i class="fas fa-check me-1"></i>Add';
        }
    }

    // Initialize difficulty listeners
    const editDifficultyItems = document.querySelectorAll('.edit-difficulty-option');
    editDifficultyItems.forEach((item) => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            const value = this.getAttribute('data-value');
            const label = this.textContent.trim();
            setEditDifficulty(value, label);
            saveDraft();
        });
    });

    // --- Question Bank Logic ---
    const questionPool = {
        cache: [],
        loading: false,
        pagination: { page: 1, pages: 1, limit: 10, total: 0 }
    };

    async function fetchEditQuestionBank(options = {}) {
        if (questionPool.loading) return;

        const page = options.page || questionPool.pagination.page;
        const limit = options.limit || questionPool.pagination.limit;
        const difficulty = options.difficulty || '';

        const searchValue =
            options.search !== undefined
                ? options.search
                : getEl('edit-question-bank-search')?.value || '';

        const tbody = getEl('edit-question-bank-table-body');

        const loadingEl = getEl('edit-question-bank-loading');

        try {
            questionPool.loading = true;
            updateEditBankLoadingState(true);

            if (tbody && tbody.children.length === 0) {
                tbody.innerHTML =
                    '<tr><td colspan="4" class="text-center text-muted py-4">Fetching questions...</td></tr>';
            }

            const baseParams = new URLSearchParams({
                action: 'list',
                page: page,
                limit: limit,
                all: 'true'
            });
            if (searchValue) baseParams.append('search', searchValue);
            if (difficulty) baseParams.append('difficulty', difficulty);

            let list = [];
            let pagination = null;

            // Primary: enhanced question bank API (same as create exam modal)
            try {
                const enhancedRes = await fetch(
                    `/NewFolder/faculty/backend/api/question_bank_enhanced.php?${baseParams.toString()}`,
                    { credentials: 'include' }
                );

                if (enhancedRes.ok) {
                    const enhancedData = await enhancedRes.json();

                    if (
                        enhancedData &&
                        enhancedData.success &&
                        Array.isArray(
                            enhancedData.data?.questions
                                ? enhancedData.data.questions
                                : enhancedData.questions
                        )
                    ) {
                        list = enhancedData.data?.questions || enhancedData.questions || [];
                        pagination = enhancedData.data?.pagination ||
                            enhancedData.pagination || {
                                page: page,
                                pages: 1,
                                limit: limit,
                                total: list.length
                            };
                    }
                }
            } catch (e) {
                console.warn(
                    '[EDIT STEPS] Enhanced question bank API failed, will try fallback.',
                    e
                );
            }

            // Fallback: questions.php list endpoint (same as Question Bank page)
            if (!list || list.length === 0) {
                const fbParams = new URLSearchParams({
                    action: 'list',
                    page: page,
                    limit: limit
                });
                if (searchValue) fbParams.append('search', searchValue);
                if (difficulty) fbParams.append('difficulty', difficulty);

                const fbRes = await fetch(`${API_QUESTIONS}?${fbParams.toString()}`, {
                    credentials: 'include'
                });

                if (!fbRes.ok) {
                    throw new Error(`HTTP error! status: ${fbRes.status}`);
                }

                const fbData = await fbRes.json();

                if (!fbData.success) {
                    throw new Error(fbData.message || 'Failed to load questions');
                }

                list =
                    (fbData.data && Array.isArray(fbData.data.questions)
                        ? fbData.data.questions
                        : Array.isArray(fbData.questions)
                          ? fbData.questions
                          : []) || [];

                pagination = (fbData.data && fbData.data.pagination) ||
                    fbData.pagination || {
                        page: page,
                        pages: 1,
                        limit: limit,
                        total: list.length
                    };
            }

            questionPool.cache = list;

            const pagRaw = pagination || questionPool.pagination;
            
            // Helper to parse potential string numbers
            const parseNum = (val, fallback) => {
                const n = Number(val);
                return !isNaN(n) ? n : fallback;
            };

            questionPool.pagination = {
                page: parseNum(pagRaw.page, page),
                pages: parseNum(pagRaw.pages, 1),
                limit: parseNum(pagRaw.limit, limit),
                total: parseNum(pagRaw.total, list.length || questionPool.pagination.total)
            };

            renderEditQuestionBank();
            updateEditBankPagination();
        } catch (error) {
            console.error('[EDIT STEPS] Question bank error:', error);
            if (tbody) {
                let errorMessage = error.message || 'Unable to load questions. Please try again.';
                if (errorMessage.includes('Not authenticated')) {
                    errorMessage =
                        'Please log in to access questions. <a href="/NewFolder/faculty/login.php" class="text-primary">Click here to login</a>';
                }
                tbody.innerHTML = `<tr><td colspan="5" class="text-danger text-center py-4">${errorMessage}</td></tr>`;
            }
        } finally {
            questionPool.loading = false;
            updateEditBankLoadingState(false);
            if (loadingEl) loadingEl.classList.add('d-none');
        }
    }

    function updateEditBankLoadingState(isLoading) {
        const loader = getEl('edit-question-bank-loading');
        if (loader) {
            if (isLoading) loader.classList.remove('d-none');
            else loader.classList.add('d-none');
        }
    }

    function updateSelectedLoadingState(isLoading) {
        const loader = getEl('edit-selected-loading');
        if (loader) {
            if (isLoading) loader.classList.remove('d-none');
            else loader.classList.add('d-none');
        }
    }

    function updateEditExamLoadingState(isLoading) {}

    function renderEditQuestionBank() {
        const tbody = getEl('edit-question-bank-table-body');
        if (!tbody) return;

        if (questionPool.cache.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4"><i class="fas fa-database fa-2x mb-2"></i><div>No questions found.</div></td></tr>`;
            return;
        }

        const rows = questionPool.cache
            .filter((q) => {
                const t = String(q.question_text || '')
                    .trim()
                    .toLowerCase();
                return t !== 'question';
            })
            .map((q) => {
                const alreadyAdded = selectedQuestions.some(
                    (sq) =>
                        sq.type === 'bank' &&
                        String(sq.bank_question_id || sq.question_id) === String(q.id)
                );
                const difficultyRaw = (q.difficulty || q.difficulty_level || '').toString();
                const difficultyValue = (difficultyRaw || 'easy').toLowerCase();
                const difficultyBadge = `<span class="badge bg-${getDifficultyColor(
                    difficultyValue
                )} text-capitalize">${difficultyRaw || 'n/a'}</span>`;
                const subjectLabel = q.subject || q.topic || 'General';
                const usage =
                    typeof q.usage_count === 'number'
                        ? q.usage_count
                        : typeof q.exam_count === 'number'
                          ? q.exam_count
                          : 0;
                const pointsValue = q.points || q.default_points || 1;
                const addBtnClass = alreadyAdded ? 'btn-success' : 'btn-outline-primary';
                const addBtnLabel = alreadyAdded
                    ? '<i class="fas fa-check me-1"></i>Added'
                    : '<i class="fas fa-plus me-1"></i>Add';

                return `
            <tr class="${alreadyAdded ? 'table-success edit-qb-row-selected' : ''}">
                <td class="text-center align-middle" style="width: 60px;">
                    <button class="btn btn-sm ${addBtnClass} edit-add-question-btn" data-question-id="${
                        q.id
                    }" ${alreadyAdded ? 'disabled' : ''}>
                        ${addBtnLabel}
                    </button>
                </td>
                <td class="align-middle">
                    <div class="fw-semibold text-wrap text-break">${escapeHtml(
                        q.question_text || 'Untitled question'
                    )}</div>
                    <div class="small text-muted">${subjectLabel} • Used in ${usage} exams</div>
                </td>
                <td class="align-middle text-center" style="width: 100px;">
                    ${difficultyBadge}
                </td>
                <td class="align-middle" style="width: 80px;">
                    <input type="number"
                           class="form-control form-control-sm edit-bank-question-points"
                           data-question-id="${q.id}"
                           min="0.5"
                           max="100"
                           step="0.5"
                           value="${pointsValue}">
                </td>
                <td class="text-center align-middle" style="width: 50px;">
                    <button class="btn btn-sm btn-outline-secondary edit-view-question-btn" data-question-id="${q.id}">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            </tr>`;
            })
            .join('');

        tbody.innerHTML = rows;

        tbody.querySelectorAll('.edit-add-question-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-question-id');
                const pointsInput = tbody.querySelector(
                    `.edit-bank-question-points[data-question-id="${id}"]`
                );
                const points = pointsInput ? parseFloat(pointsInput.value) || 1 : 1;
                addQuestionFromBank(id, points);
            });
        });

        tbody.querySelectorAll('.edit-view-question-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-question-id');
                if (window.previewQuestion) {
                    window.previewQuestion(id);
                } else {
                    const question = questionPool.cache.find((q) => String(q.id) === String(id));
                    if (question) {
                        alert(
                            `Preview:\n\n${question.question_text}\n\nDifficulty: ${
                                question.difficulty || question.difficulty_level || 'n/a'
                            }\nPoints: ${question.points || question.default_points || 1}`
                        );
                    }
                }
            });
        });
    }

    function getDifficultyColor(diff) {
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

    function updateEditBankPagination() {
        const infoEl = getEl('edit-modal-pagination-info');
        const navContainer = getEl('edit-modal-pagination-nav');
        const pagesContainer = getEl('edit-modal-pagination-pages');
        const pageSizeSelect = getEl('edit-modal-items-per-page');

        if (!infoEl || !navContainer || !pagesContainer || !pageSizeSelect) return;

        const current = Number(questionPool.pagination.page || 1);
        const totalPages = Number(questionPool.pagination.pages || 1);
        const perPage = Number(questionPool.pagination.limit || Number(pageSizeSelect.value || 10));
        const total = Number(questionPool.pagination.total || 0);

        const start = total === 0 ? 0 : (current - 1) * perPage + 1;
        const end = Math.min(current * perPage, total);
        infoEl.textContent = `${start} - ${end} of ${total}`;
        infoEl.classList.remove('d-none');
        pageSizeSelect.parentElement.classList.remove('d-none');

        pagesContainer.innerHTML = '';

        const makePageBtn = (p, active = false, disabled = false, isEllipsis = false) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className =
                'pagination-page' +
                (active ? ' is-active' : '') +
                (isEllipsis ? ' is-ellipsis' : '');
            b.textContent = isEllipsis ? '…' : p;
            b.disabled = disabled || isEllipsis;
            if (active) b.setAttribute('aria-current', 'page');
            if (!isEllipsis && !active && !disabled) {
                b.addEventListener('click', () => {
                    fetchEditQuestionBank({ page: p, limit: perPage });
                });
            }
            pagesContainer.appendChild(b);
        };

        const windowSize = 5;
        const startPage = Math.max(1, current - Math.floor(windowSize / 2));
        const endPage = Math.min(totalPages, startPage + windowSize - 1);
        const adjustedStart = Math.max(1, endPage - windowSize + 1);

        if (adjustedStart > 1) {
            makePageBtn(1, false, false, false);
            if (adjustedStart > 2) makePageBtn(null, false, true, true);
        }

        for (let p = adjustedStart; p <= endPage; p++) {
            makePageBtn(p, p === current, false, false);
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) makePageBtn(null, false, true, true);
            makePageBtn(totalPages, false, false, false);
        }

        const prevBtn = navContainer.querySelector('[data-action="prev"]');
        const nextBtn = navContainer.querySelector('[data-action="next"]');

        if (prevBtn) prevBtn.disabled = current <= 1;
        if (nextBtn) nextBtn.disabled = current >= totalPages;
    }

    function addQuestionFromBank(id, overridePoints) {
        const question = questionPool.cache.find((q) => String(q.id) === String(id));
        if (!question) return;

        // Check if already selected
        if (
            selectedQuestions.some(
                (q) => String(q.bank_question_id || q.question_id) === String(id)
            )
        ) {
            return;
        }

        const points =
            typeof overridePoints === 'number' && !isNaN(overridePoints)
                ? overridePoints
                : question.default_points || question.points || 1;

        const normalizeOptions = (opts) =>
            Array.isArray(opts)
                ? opts.map((opt) => ({
                      text: opt.option_text || opt.text || '',
                      is_correct: !!(opt.is_correct === 1 || opt.is_correct === true || opt.correct)
                  }))
                : [];

        const newItem = {
            type: 'bank',
            bank_question_id: question.id,
            points: points,
            meta: {
                text: question.question_text,
                difficulty: question.difficulty || question.difficulty_level || 'easy'
            },
            options: normalizeOptions(question.options)
        };

        selectedQuestions.push(newItem);
        renderSelected();
        renderEditQuestionBank(); // Update UI to show "Added"
        updateEditHeaderCounts();
        saveDraft();

        // If options are not present in the list payload (fallback API), fetch full details to populate options
        if (!newItem.options || newItem.options.length === 0) {
            fetch(
                `/NewFolder/faculty/backend/api/questions.php?action=details&question_id=${question.id}`,
                {
                    credentials: 'include'
                }
            )
                .then((r) => r.json())
                .then((data) => {
                    const details =
                        data && data.success && data.data && data.data.question
                            ? data.data.question
                            : null;
                    if (details && Array.isArray(details.options)) {
                        newItem.options = normalizeOptions(details.options || []);
                        saveDraft();
                    }
                })
                .catch(() => {});
        }
    }

    function updateEditHeaderCounts() {
        // Already handled in renderSelected for selected count
        // Can add source count if needed
        const qbCount = getEl('edit-qb-header-count');
        if (qbCount) qbCount.textContent = questionPool.pagination.total;
    }

    let bsModal = null;
    let currentExamId = null;
    let currentStep = 1;
    let selectedQuestions = [];
    let selectedPagination = {
        page: 1,
        limit: 10,
        total: 0,
        pages: 1
    };
    var serverExamData = null;
    var isPopulating = false;
    const EDIT_DRAFT_KEY_PREFIX = 'exam-edit-steps-draft:';
    let currentServerDraft = null;
    let saveDraftDebounceTimer = null;

    function getEditDraftKey(examId) {
        return `${EDIT_DRAFT_KEY_PREFIX}${examId}`;
    }

    console.log('Exam Edit Steps Controller Loaded');

    // Restore Draft Modal Elements
    let restoreModal = null;

    function getRestoreModal() {
        if (!restoreModal) {
            const el = document.getElementById('edit-restoreDraftPromptModal');
            if (el) restoreModal = new bootstrap.Modal(el, { backdrop: 'static', keyboard: false });
        }
        return restoreModal;
    }

    function fmtDateForInput(s) {
        if (!s) return '';
        const d = new Date(String(s).replace(' ', 'T'));
        if (isNaN(d)) return String(s).replace(' ', 'T');
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
    }

    function updateReviewStep() {
        // Basic Info
        const title = getEl('edit-exam-title').value || '-';
        const section = getEl('edit-exam-section').value || '-';
        const date = getEl('edit-exam-date').value || '-';
        const duration = getEl('edit-exam-duration').value || '60';
        
        const reviewTitle = getEl('edit-review-title');
        if (reviewTitle) reviewTitle.textContent = title;
        
        const reviewSection = getEl('edit-review-section');
        if (reviewSection) reviewSection.textContent = section;
        
        const reviewDate = getEl('edit-review-date');
        if (reviewDate) {
             if (date && date.includes('T')) {
                 const d = new Date(date);
                 reviewDate.textContent = d.toLocaleString();
             } else {
                 reviewDate.textContent = date;
             }
        }
        
        const reviewDuration = getEl('edit-review-duration');
        if (reviewDuration) reviewDuration.textContent = duration + ' mins';
        
        const reviewQTotal = getEl('edit-review-question-total');
        if (reviewQTotal) reviewQTotal.textContent = selectedQuestions.length;

        // Features
        const features = [];
        if (getEl('edit-shuffle-questions')?.checked) features.push('Shuffle Questions');
        if (getEl('edit-shuffle-options')?.checked) features.push('Shuffle Options');
        if (getEl('edit-prevent-backtracking')?.checked) features.push('No Backtracking');
        if (getEl('edit-show-results-after')?.checked) features.push('Show Results');
        if (getEl('edit-show-correct-answers')?.checked) features.push('Show Correct Answers');
        if (getEl('edit-allow-review')?.checked) features.push('Allow Review');
        if (getEl('edit-disable-copy-paste')?.checked) features.push('No Copy/Paste');
        if (getEl('edit-fullscreen-mode')?.checked) features.push('Fullscreen');
        if (getEl('edit-detect-tab-switch')?.checked) features.push('Detect Tab Switch');

        const reviewFeatures = getEl('edit-review-features');
        if (reviewFeatures) {
            if (features.length === 0) {
                reviewFeatures.innerHTML = '<span class="text-muted">No special features enabled</span>';
            } else {
                reviewFeatures.innerHTML = features.map(f => `<span class="badge bg-info text-dark me-1 mb-1">${f}</span>`).join('');
            }
        }
    }

    function showStep(n) {
        currentStep = n;
        // Hide all
        contents.forEach((c) => {
            c.classList.remove('active');
            c.classList.add('d-none'); // Keep d-none for safety/compatibility
        });
        
        // Show current
        const cur = modalEl.querySelector(`.exam-step-content[data-step="${n}"]`);
        if (cur) {
            cur.classList.remove('d-none');
            cur.classList.add('active');
        } else {
            console.error(`[EDIT STEPS] Target step content not found for step ${n}`);
        }

        // Update indicators
        steps.forEach((s) => {
            const x = parseInt(s.getAttribute('data-step'));
            s.classList.remove('active', 'completed');
            
            // Visual feedback for completed steps
            let numberEl = s.querySelector('.bs-stepper-circle') || s.querySelector('.step-icon') || s.querySelector('.step-number');
            if (!numberEl && s.children.length > 0) {
                 for(let i=0; i<s.children.length; i++) {
                     const txt = s.children[i].textContent.trim();
                     if(txt == x || txt === '✓') {
                         numberEl = s.children[i];
                         break;
                     }
                 }
            }

            if (x === n) {
                s.classList.add('active');
                if (numberEl) {
                    numberEl.innerHTML = x;
                    numberEl.style.backgroundColor = '#0d6efd';
                    numberEl.style.color = '#fff';
                    numberEl.style.borderColor = '#0d6efd';
                }
            } else if (x < n) {
                s.classList.add('completed');
                if (numberEl) {
                    numberEl.innerHTML = '&#10003;'; // Checkmark
                    numberEl.style.backgroundColor = '#198754';
                    numberEl.style.color = '#fff';
                    numberEl.style.borderColor = '#198754';
                }
            } else {
                if (numberEl) {
                    numberEl.innerHTML = x;
                    numberEl.style.backgroundColor = '';
                    numberEl.style.color = '';
                    numberEl.style.borderColor = '';
                }
            }
        });
        
        if (n === 5) {
            updateReviewStep();
        }
        const subtitleEl = getEl('edit-modal-subtitle') || getEl('edit-steps-subtitle');
        if (subtitleEl) {
            subtitleEl.textContent =
                n === 1
                    ? 'Step 1 of 5 - Questions'
                    : n === 2
                      ? 'Step 2 of 5 - Settings'
                      : n === 3
                        ? 'Step 3 of 5 - Security'
                        : n === 4
                          ? 'Step 4 of 5 - Basic Information'
                          : 'Step 5 of 5 - Review';
        }
        if (prevBtn) prevBtn.disabled = n === 1;
        if (nextBtn) nextBtn.classList.toggle('d-none', n === 5);
        if (saveBtn) saveBtn.classList.toggle('d-none', n !== 5);
        if (!isPopulating && currentExamId) {
            saveDraft();
        }
    }

    function addOptionRow(val = '', isCorrect = false) {
        const row = document.createElement('div');
        row.className = 'custom-option-row input-group';
        row.innerHTML = `<span class="input-group-text"><input type="radio" name="edit-custom-correct" ${isCorrect ? 'checked' : ''}></span><input type="text" class="form-control" placeholder="Choice" value="${val}"><button class="btn btn-outline-danger" type="button"><i class="fas fa-times"></i></button>`;
        row.querySelector('button').addEventListener('click', () => row.remove());
        optionList.appendChild(row);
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

    function showEditToast(message, type = 'info') {
        const toast = document.createElement('div');
        const variant =
            type === 'success'
                ? 'success'
                : type === 'error'
                  ? 'danger'
                  : type === 'warning'
                    ? 'warning'
                    : 'info';
        toast.className = `alert alert-${variant} alert-dismissible fade show position-fixed`;
        toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 280px;';
        toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 3000);
        const closeBtn = toast.querySelector('.btn-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            });
        }
    }

    function renderSelected() {
        if (!selectedList || !selectedEmpty) return;

        if (!selectedQuestions.length) {
            selectedEmpty.classList.remove('d-none');
            selectedList.innerHTML = selectedEmpty.outerHTML;
            renderEditSelectedPagination();
        } else {
            selectedEmpty.classList.add('d-none');

            const total = selectedQuestions.length;
            selectedPagination.total = total;
            selectedPagination.limit = parseInt(getEl('edit-selected-items-per-page')?.value || 10);
            selectedPagination.pages = Math.ceil(total / selectedPagination.limit) || 1;

            if (selectedPagination.page > selectedPagination.pages) {
                selectedPagination.page = selectedPagination.pages;
            }
            if (selectedPagination.page < 1) selectedPagination.page = 1;

            const startIndex = (selectedPagination.page - 1) * selectedPagination.limit;
            const endIndex = startIndex + selectedPagination.limit;
            const questionsToShow = selectedQuestions.slice(startIndex, endIndex);

            selectedList.innerHTML = questionsToShow
                .map((q, idx) => {
                    const globalIndex = startIndex + idx;
                    return `
                <div class="list-group-item d-flex justify-content-between align-items-start mb-2 border rounded shadow-sm" data-index="${globalIndex}">
                    <div class="me-2 flex-grow-1 toggle-question-details cursor-pointer" style="min-width: 0; cursor: pointer;">
                        <div class="d-flex align-items-center mb-1">
                             <span class="badge bg-light text-dark me-2 border">${globalIndex + 1}</span>
                             <i class="fas fa-chevron-right me-2 text-muted transition-transform" style="transition: transform 0.2s;"></i>
                             <div class="fw-semibold text-wrap text-break">${q.type === 'bank' ? escapeHtml(q.meta?.text || 'Question') : escapeHtml(q.question_text || 'Question')}</div>
                        </div>
                        <div class="small text-muted text-capitalize ms-4">${q.type} • ${q.points || 1} pts</div>
                        ${
                            Array.isArray(q.options) && q.options.length
                                ? `
                        <div class="mt-2 small ms-4 d-none question-options-container">
                            ${q.options
                                .map(
                                    (opt, i) => `
                                <div class="${
                                    opt &&
                                    (opt.is_correct === true || opt.is_correct === 1 || opt.correct)
                                        ? 'text-success fw-semibold'
                                        : ''
                                }">
                                    ${String.fromCharCode(65 + i)}. ${escapeHtml(
                                        opt.text || opt.option_text || ''
                                    )}
                                </div>
                            `
                                )
                                .join('')}
                        </div>
                        `
                                : ''
                        }
                    </div>
                    <div class="btn-group btn-group-sm flex-shrink-0">
                        <button class="btn btn-outline-secondary move-up" ${globalIndex === 0 ? 'disabled' : ''}><i class="fas fa-arrow-up"></i></button>
                        <button class="btn btn-outline-secondary move-down" ${globalIndex === total - 1 ? 'disabled' : ''}><i class="fas fa-arrow-down"></i></button>
                        <button class="btn btn-outline-secondary edit"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-outline-danger remove"><i class="fas fa-trash"></i></button>
                    </div>
                </div>`;
                })
                .join('');

            renderEditSelectedPagination();
        }

        recalcDifficultyAndPassRateFromQuestions();

        // Add event listeners for toggling details (with lazy options fetch for bank questions)
        selectedList.querySelectorAll('.toggle-question-details').forEach((el) => {
            el.addEventListener('click', (e) => {
                const container = e.currentTarget;
                const itemEl = container.closest('.list-group-item');
                const index =
                    itemEl && typeof itemEl.dataset.index !== 'undefined'
                        ? parseInt(itemEl.dataset.index, 10)
                        : null;
                const question =
                    index !== null && !Number.isNaN(index) ? selectedQuestions[index] : null;

                if (
                    question &&
                    question.type === 'bank' &&
                    (!Array.isArray(question.options) || question.options.length === 0)
                ) {
                    const id = question.bank_question_id || question.question_id;
                    if (!id) return;

                    fetch(`${API_QUESTIONS}?action=details&question_id=${encodeURIComponent(id)}`, {
                        credentials: 'include'
                    })
                        .then((r) => r.json())
                        .then((data) => {
                            if (data && data.success && data.data && data.data.question) {
                                const details = data.data.question;
                                const opts = Array.isArray(details.options)
                                    ? details.options.map((opt) => ({
                                          text: opt.option_text || opt.text || '',
                                          is_correct: !!(
                                              opt.is_correct === 1 ||
                                              opt.is_correct === true ||
                                              opt.correct
                                          )
                                      }))
                                    : [];

                                if (opts.length) {
                                    selectedQuestions[index] = {
                                        ...selectedQuestions[index],
                                        options: opts
                                    };
                                    renderSelected();
                                }
                            }
                        })
                        .catch(() => {});

                    return;
                }

                const optionsDiv = container.querySelector('.question-options-container');
                const chevron = container.querySelector('.fa-chevron-right');

                if (optionsDiv) {
                    optionsDiv.classList.toggle('d-none');
                    if (chevron) {
                        chevron.style.transform = optionsDiv.classList.contains('d-none')
                            ? 'rotate(0deg)'
                            : 'rotate(90deg)';
                    }
                }
            });
        });

        selectedCount.textContent = String(selectedQuestions.length);
        const totalPoints = selectedQuestions.reduce((s, q) => s + (parseFloat(q.points) || 0), 0);
        selectedTotal.textContent = String(totalPoints);

        selectedList.querySelectorAll('.move-up').forEach((btn) =>
            btn.addEventListener('click', (e) => {
                const i = parseInt(e.currentTarget.closest('.list-group-item').dataset.index, 10);
                if (i > 0) {
                    const [x] = selectedQuestions.splice(i, 1);
                    selectedQuestions.splice(i - 1, 0, x);
                    renderSelected();
                }
            })
        );
        selectedList.querySelectorAll('.move-down').forEach((btn) =>
            btn.addEventListener('click', (e) => {
                const i = parseInt(e.currentTarget.closest('.list-group-item').dataset.index, 10);
                if (i < selectedQuestions.length - 1) {
                    const [x] = selectedQuestions.splice(i, 1);
                    selectedQuestions.splice(i + 1, 0, x);
                    renderSelected();
                }
            })
        );
        selectedList.querySelectorAll('.remove').forEach((btn) =>
            btn.addEventListener('click', (e) => {
                const i = parseInt(e.currentTarget.closest('.list-group-item').dataset.index, 10);
                selectedQuestions.splice(i, 1);
                renderSelected();
                renderEditQuestionBank();
            })
        );
        selectedList.querySelectorAll('.edit').forEach((btn) =>
            btn.addEventListener('click', (e) => {
                const i = parseInt(e.currentTarget.closest('.list-group-item').dataset.index, 10);
                const q = selectedQuestions[i];
                const form = getEl('edit-custom-question-form');
                const addBtn = getEl('edit-add-custom-question-btn');

                if (q.type === 'bank') {
                    const id = q.bank_question_id || q.question_id;
                    if (!id) return;

                    showEditToast('Loading question details...', 'info');

                    fetch(`${API_QUESTIONS}?action=details&question_id=${encodeURIComponent(id)}`, {
                        credentials: 'include'
                    })
                        .then((r) => r.json())
                        .then((data) => {
                            if (data && data.success && data.data && data.data.question) {
                                const details = data.data.question;

                                getEl('edit-custom-question-text').value =
                                    details.question_text || '';
                                getEl('edit-custom-question-points').value =
                                    q.points || details.points || 1;
                                getEl('edit-custom-question-explanation').value =
                                    details.explanation || '';

                                const diffEl = getEl('edit-custom-question-difficulty');
                                if (diffEl) {
                                    diffEl.value = (details.difficulty || 'easy')
                                        .toString()
                                        .toLowerCase();
                                }

                                optionList.innerHTML = '';
                                if (Array.isArray(details.options) && details.options.length) {
                                    details.options.forEach((opt) => {
                                        addOptionRow(
                                            opt.option_text || opt.text || '',
                                            opt.is_correct === 1 || opt.is_correct === true
                                        );
                                    });
                                } else {
                                    addOptionRow('', true);
                                    addOptionRow('');
                                }

                                editingQuestionIndex = i;
                                if (form) {
                                    form.dataset.editingIndex = i;
                                }

                                if (cancelCustomEditBtn) {
                                    cancelCustomEditBtn.classList.remove('d-none');
                                    cancelCustomEditBtn.onclick = () => {
                                        cancelCustomEditBtn.classList.add('d-none');
                                        optionList.innerHTML = '';
                                        addOptionRow('', true);
                                        addOptionRow('');
                                        editingQuestionIndex = null;
                                        if (form) {
                                            delete form.dataset.editingIndex;
                                        }
                                        if (addBtn) {
                                            addBtn.innerHTML =
                                                '<i class="fas fa-check me-1"></i>Add';
                                        }
                                    };
                                }

                                const customTabBtn = getEl('edit-tab-custom-question');
                                if (customTabBtn) {
                                    const tab = new bootstrap.Tab(customTabBtn);
                                    tab.show();
                                }

                                if (addBtn) {
                                    addBtn.innerHTML = '<i class="fas fa-save me-1"></i> Update';
                                }

                                showEditToast(
                                    'Editing this question will convert it to a custom question for this exam.',
                                    'info'
                                );
                            } else {
                                showEditToast('Failed to load question details.', 'danger');
                            }
                        })
                        .catch(() => {
                            showEditToast('Error loading question. Please try again.', 'danger');
                        });

                    return;
                }

                getEl('edit-custom-question-text').value = q.question_text || '';
                getEl('edit-custom-question-difficulty').value = q.difficulty || 'easy';
                getEl('edit-custom-question-points').value = q.points || 1;
                getEl('edit-custom-question-explanation').value = q.explanation || '';
                optionList.innerHTML = '';
                (q.options || []).forEach((opt) =>
                    addOptionRow(opt.text || opt.option_text || '', !!opt.is_correct)
                );

                editingQuestionIndex = i;
                if (form) {
                    form.dataset.editingIndex = i;
                }

                if (cancelCustomEditBtn) {
                    cancelCustomEditBtn.classList.remove('d-none');
                    cancelCustomEditBtn.onclick = () => {
                        cancelCustomEditBtn.classList.add('d-none');
                        optionList.innerHTML = '';
                        addOptionRow('', true);
                        addOptionRow('');
                        editingQuestionIndex = null;
                        if (form) {
                            delete form.dataset.editingIndex;
                        }
                        if (addBtn) {
                            addBtn.innerHTML = '<i class="fas fa-check me-1"></i>Add';
                        }
                    };
                }

                const customTabBtn = getEl('edit-tab-custom-question');
                if (customTabBtn) {
                    const tab = new bootstrap.Tab(customTabBtn);
                    tab.show();
                }

                if (addBtn) {
                    addBtn.innerHTML = '<i class="fas fa-save me-1"></i> Update';
                }
            })
        );

        function recalcDifficultyAndPassRateFromQuestions() {
            if (!Array.isArray(selectedQuestions) || !selectedQuestions.length) {
                return;
            }

            const difficultyOrder = ['easy', 'medium', 'hard', 'expert'];
            let highestIndex = 0;

            selectedQuestions.forEach((q) => {
                let d = 'easy';
                if (q.type === 'bank' && q.meta && q.meta.difficulty) {
                    d = String(q.meta.difficulty).toLowerCase();
                } else if (q.difficulty || q.difficulty_level) {
                    d = String(q.difficulty || q.difficulty_level).toLowerCase();
                }
                const idx = difficultyOrder.indexOf(d);
                if (idx > highestIndex) highestIndex = idx;
            });

            const finalDifficulty = difficultyOrder[highestIndex] || 'easy';
            setEditDifficulty(finalDifficulty);

            const passInput = getEl('edit-required-pass-rate');
            const passValue = finalDifficulty === 'easy' ? 60 : 70;
            if (passInput) {
                passInput.value = passValue;
                passInput.readOnly = true;
            }
        }

        // Also call bank render to update checks
        renderEditQuestionBank();
        updateEditHeaderCounts();
        enforceDifficultyLockIfEasy();
        saveDraft();
    }

    function renderEditSelectedPagination() {
        const infoEl = getEl('edit-selected-page-info');
        const pagesContainer = getEl('edit-selected-pagination-pages');
        const navContainer = getEl('edit-selected-pagination-nav');
        const pageSizeSelect = getEl('edit-selected-items-per-page');

        if (!infoEl || !pagesContainer || !navContainer || !pageSizeSelect) return;

        const { page, limit, total, pages } = selectedPagination;

        const start = total === 0 ? 0 : (page - 1) * limit + 1;
        const end = Math.min(page * limit, total);
        infoEl.textContent = `${start} - ${end} of ${total}`;
        infoEl.classList.remove('d-none');
        pageSizeSelect.parentElement.classList.remove('d-none');

        pagesContainer.innerHTML = '';

        const pageBtn = document.createElement('button');
        pageBtn.type = 'button';
        pageBtn.className = 'pagination-page is-active';
        pageBtn.textContent = page;
        pageBtn.disabled = true;
        pagesContainer.appendChild(pageBtn);

        // Update Prev/Next buttons
        const prevBtn = getEl('edit-selected-prev-page');
        const nextBtn = getEl('edit-selected-next-page');

        if (prevBtn) prevBtn.disabled = page <= 1;
        if (nextBtn) nextBtn.disabled = page >= pages;
    }

    function enforceDifficultyLockIfEasy() {
        const hasEasy = selectedQuestions.some((q) => {
            if (q.type === 'bank') {
                const d = String((q.meta && q.meta.difficulty) || '').toLowerCase();
                return d === 'easy';
            }
            const d = String(q.difficulty || q.difficulty_level || '').toLowerCase();
            return d === 'easy';
        });
        const autoSel = getEl('edit-auto-difficulty');
        const bankSel = getEl('edit-question-bank-difficulty');
        [autoSel, bankSel].forEach((sel) => {
            if (sel) {
                Array.from(sel.options).forEach((opt) => {
                    const val = String(opt.value || '').toLowerCase();
                    opt.disabled = hasEasy && val !== 'easy';
                });
                if (hasEasy) sel.value = 'easy';
            }
        });
    }

    function serialize() {
        return selectedQuestions.map((q, idx) => {
            if (q.type === 'bank') {
                return {
                    source: 'bank',
                    question_id: q.bank_question_id,
                    bank_question_id: q.bank_question_id,
                    points: q.points || 1,
                    // Include options for validation on backend (correct answer check)
                    options: Array.isArray(q.options)
                        ? q.options.map((o) => ({
                              text: o.text || o.option_text || '',
                              is_correct: !!o.is_correct
                          }))
                        : [],
                    order_index: idx + 1
                };
            }
            return {
                source: 'custom',
                question_text: q.question_text,
                difficulty: q.difficulty,
                explanation: q.explanation,
                points: q.points || 1,
                options: q.options,
                order_index: idx + 1
            };
        });
    }

    function populateExam(exam) {
        serverExamData = exam; // Keep a reference

        // Basic info
        getEl('edit-exam-title').value = exam.title || '';
        updateDuplicateBannerFromTitle(exam.title || '');
        getEl('edit-exam-section').value = exam.section_name
            ? `${exam.section_name}${exam.section_code ? ` (${exam.section_code})` : ''}`
            : 'Not assigned';
        getEl('edit-exam-section-id').value = exam.section_id || '';
        const examDifficulty = exam.difficulty_level || 'easy';
        setEditDifficulty(examDifficulty);
        const examDefaultPassRate = examDifficulty === 'easy' ? 60 : 70;
        getEl('edit-required-pass-rate').value = exam.required_pass_rate || examDefaultPassRate;
        getEl('edit-exam-duration').value = exam.duration || 60;

        const dateVal = fmtDateForInput(exam.start_time);
        getEl('edit-exam-date').value = dateVal;

        // Ensure controller is initialized
        initEditDateTime();

        if (dateVal && dateVal.includes('T')) {
            const [d, t] = dateVal.split('T');
            if (window.editDateTimeController) {
                window.editDateTimeController.controls.dateInput.value = d;
                window.editDateTimeController.controls.timeInput.value = t;
                window.editDateTimeController.controls.calendar.cursor = new Date(d);
                window.editDateTimeController.syncAll();
            } else {
                getEl('edit-exam-date-picker').value = d;
                getEl('edit-exam-time-picker').value = t;
            }
        } else {
            if (window.editDateTimeController) {
                window.editDateTimeController.controls.dateInput.value = '';
                window.editDateTimeController.controls.timeInput.value = '';
                window.editDateTimeController.syncAll();
            } else {
                getEl('edit-exam-date-picker').value = '';
                getEl('edit-exam-time-picker').value = '';
            }
        }

        getEl('edit-exam-description').value = exam.description || '';
        getEl('edit-exam-instructions').value = exam.instructions || '';
        // Settings
        getEl('edit-shuffle-questions').checked = !!exam.shuffle_questions;
        getEl('edit-shuffle-options').checked = !!exam.shuffle_options;
        getEl('edit-prevent-backtracking').checked = !!exam.prevent_backtracking;
        getEl('edit-show-results-after').checked = !!exam.show_results_after;
        getEl('edit-results-available-at').value = fmtDateForInput(exam.results_available_at);
        getEl('edit-show-correct-answers').checked = !!exam.show_correct_answers;
        getEl('edit-allow-review').checked = !!exam.allow_review;
        // Security
        getEl('edit-disable-copy-paste').checked = !!exam.disable_copy_paste;
        getEl('edit-fullscreen-mode').checked = !!exam.fullscreen_mode;
        getEl('edit-detect-tab-switch').checked = !!exam.detect_tab_switch;

        // Questions
        selectedQuestions = (exam.questions || []).map((q) => {
            const isBank = q.type === 'bank' || !!q.question_id || !!q.bank_question_id;
            if (isBank) {
                return {
                    type: 'bank',
                    bank_question_id: q.bank_question_id || q.question_id,
                    points: q.points || 1,
                    meta: { text: q.question_text, difficulty: q.difficulty },
                    options: (q.options || []).map((o) => ({
                        text: o.option_text || o.text,
                        is_correct: !!o.is_correct
                    }))
                };
            }
            return {
                type: 'custom',
                question_text: q.question_text,
                difficulty: q.difficulty || 'easy',
                points: q.points || 1,
                explanation: q.explanation || '',
                options: (q.options || []).map((o) => ({
                    text: o.option_text || o.text,
                    is_correct: !!o.is_correct
                }))
            };
        });
        renderSelected();
        // Do NOT call saveDraft here, rely on isPopulating flag or explicit saveDraft call if needed.
        // renderSelected calls saveDraft, so we must ensure isPopulating is true when calling populateExam
    }

    function formatEditRestorePreview(draft) {
        const summaryEl = document.getElementById('edit-restore-summary');
        const previewEl = document.getElementById('edit-restore-preview');
        const stepBadgeEl = document.getElementById('editRestoreDraftStepBadge');

        if (summaryEl) {
            summaryEl.textContent = `Saved: ${new Date(draft.timestamp).toLocaleString()}`;
        }

        if (stepBadgeEl) {
            const totalSteps = steps && steps.length ? steps.length : 5;
            const rawStep = typeof draft.currentStep === 'number' ? draft.currentStep : 1;
            const currentStep = Math.min(Math.max(rawStep, 1), totalSteps);
            const stepName =
                currentStep === 1
                    ? 'Questions'
                    : currentStep === 2
                      ? 'Settings'
                      : currentStep === 3
                        ? 'Security'
                        : currentStep === 4
                          ? 'Basic Information'
                          : 'Review';
            stepBadgeEl.textContent = `Step ${currentStep} of ${totalSteps} — ${stepName}`;
        }

        if (!previewEl) return;

        const dateStr = draft.date
            ? new Date(draft.date.replace('T', ' ') || draft.date).toLocaleString()
            : 'Not scheduled';
        const durationStr = draft.duration ? `${draft.duration} mins` : '60 mins';
        const questionCount = (draft.questions || []).length;

        const enabledSettings = [];
        if (draft.settings) {
            if (draft.settings.shuffleQuestions) enabledSettings.push('Shuffle Questions');
            if (draft.settings.shuffleOptions) enabledSettings.push('Shuffle Options');
            if (draft.settings.preventBacktracking) enabledSettings.push('No Backtracking');
            if (draft.settings.showResultsAfter) enabledSettings.push('Show Results');
            if (draft.settings.showCorrectAnswers) enabledSettings.push('Show Answers');
            if (draft.settings.allowReview) enabledSettings.push('Allow Review');
        }

        const enabledSecurity = [];
        if (draft.security) {
            if (draft.security.disableCopyPaste) enabledSecurity.push('No Copy/Paste');
            if (draft.security.fullscreenMode) enabledSecurity.push('Fullscreen');
            if (draft.security.detectTabSwitch) enabledSecurity.push('Tab Detection');
        }

        let badgesHtml = '';
        if (enabledSettings.length > 0) {
            badgesHtml += `<div class="mb-2"><small class="text-muted d-block mb-1">Settings:</small> ${enabledSettings
                .map((s) => `<span class="badge bg-info text-dark me-1">${s}</span>`)
                .join('')}</div>`;
        }
        if (enabledSecurity.length > 0) {
            badgesHtml += `<div class="mb-2"><small class="text-muted d-block mb-1">Security:</small> ${enabledSecurity
                .map((s) => `<span class="badge bg-warning text-dark me-1">${s}</span>`)
                .join('')}</div>`;
        }

        const difficultyLabel = draft.difficulty || 'Not set';
        const difficultyValue = String(draft.difficulty || '').toLowerCase();
        const passRateLabel = difficultyValue === 'easy' ? '60' : '70';

        previewEl.innerHTML = `
            <div class="container-fluid p-0">
                <div class="row g-2 mb-3">
                    <div class="col-12">
                        <h6 class="mb-1 text-primary">${escapeHtml(
                            draft.title && draft.title !== 'Title: not set'
                                ? draft.title
                                : 'Untitled Exam'
                        )}</h6>
                        <div class="small text-muted">${escapeHtml(
                            draft.description || 'No description'
                        )}</div>
                    </div>
                </div>
                <div class="row g-2 mb-3 small">
                    <div class="col-6">
                        <strong>Difficulty:</strong> ${escapeHtml(difficultyLabel)}
                    </div>
                    <div class="col-6">
                        <strong>Pass Rate:</strong> ${escapeHtml(String(passRateLabel))}%
                    </div>
                    <div class="col-6">
                        <strong>Start:</strong> ${escapeHtml(dateStr)}
                    </div>
                    <div class="col-6">
                        <strong>Duration:</strong> ${escapeHtml(durationStr)}
                    </div>
                    <div class="col-6">
                        <strong>Questions:</strong> <span class="badge bg-secondary">${questionCount}</span>
                    </div>
                </div>
                ${badgesHtml}
            </div>
        `;
    }

    function setupRestoreMode() {
        // Hide step indicators
        if (steps) steps.forEach(s => s.classList.add('d-none'));

        // Update subtitle
        const subtitle = getEl('edit-steps-subtitle');
        if (subtitle) subtitle.textContent = 'Unarchive Exam - Schedule Setup';

        // Hide navigation buttons
        if (prevBtn) prevBtn.classList.add('d-none');
        if (nextBtn) nextBtn.classList.add('d-none');

        // Configure Save button
        if (saveBtn) {
            saveBtn.classList.remove('d-none');
            saveBtn.innerHTML = '<i class="fas fa-trash-restore me-1"></i> Unarchive & Save';
            saveBtn.classList.remove('btn-primary');
            saveBtn.classList.add('btn-success');
        }

        // Hide Save Draft
        if (saveDraftBtn) saveDraftBtn.classList.add('d-none');
    }

    let currentEditOptions = {};

    function loadFreshExamData(examId) {
        isPopulating = true;
        console.log('[EDIT STEPS] Fetching fresh exam data...');
        bsModal.show();
        showStep(1);
        updateEditExamLoadingState(true);
        selectedQuestions = [];
        renderSelected();
        updateSelectedLoadingState(true);
        
        fetch(`${API}?id=${examId}&_=${Date.now()}`, {
            credentials: 'include',
            cache: 'no-store'
        })
            .then((r) => r.json())
            .then((data) => {
                if (String(examId) !== String(currentExamId)) return;
                if (!data.success || !data.exam)
                    throw new Error(data.message || 'Exam not found');
                serverExamData = data.exam;
                populateExam(data.exam);

                if (currentEditOptions.targetStep) {
                    showStep(currentEditOptions.targetStep);
                }
                if (currentEditOptions.mode === 'restore') {
                    setupRestoreMode();
                }

                isPopulating = false;
                updateEditExamLoadingState(false);
                updateSelectedLoadingState(false);
            })
            .catch((err) => {
                console.error('[EDIT STEPS] load error', err);
                alert('Failed to load exam');
                isPopulating = false;
                updateEditExamLoadingState(false);
                updateSelectedLoadingState(false);
                try {
                    bsModal.hide();
                } catch (_) {}
            });
    }

    function restoreDraftDirectly(draft) {
        isPopulating = true;
        bsModal.show();
        showStep(typeof draft.currentStep === 'number' && draft.currentStep >= 1 ? draft.currentStep : 1);
        applyDraft(draft);
        isPopulating = false;
    }

    function checkAndRestoreDraft(draft) {
        if (!currentEditOptions.mode && draft && String(draft.examId) === String(currentExamId)) {
            console.log('[EDIT STEPS] Draft found, showing restore prompt before edit modal');
            const rm = getRestoreModal();
            if (rm) {
                formatEditRestorePreview(draft);
                const promptEl = document.getElementById('edit-restoreDraftPromptModal');
                const restoreBtn = document.getElementById('edit-restorePromptRestoreBtn');
                const discardBtn = document.getElementById('edit-restorePromptDiscardBtn');

                if (!promptEl || !restoreBtn || !discardBtn) {
                     if (confirm('Unsaved changes found from a previous session. Restore them?')) {
                        restoreDraftDirectly(draft);
                     } else {
                        clearDraft();
                        loadFreshExamData(currentExamId);
                     }
                } else {
                    let handled = false;
                    const onRestore = () => {
                        handled = true;
                        cleanup();
                        restoreDraftDirectly(draft);
                    };
                    const onDiscard = () => {
                        handled = true;
                        cleanup();
                        clearDraft();
                        loadFreshExamData(currentExamId);
                    };
                    const onHidden = () => {
                        cleanup();
                        if (!handled) {
                            restoreDraftDirectly(draft);
                        }
                    };
                    const cleanup = () => {
                        promptEl.removeEventListener('hidden.bs.modal', onHidden);
                        restoreBtn.removeEventListener('click', onRestore);
                        discardBtn.removeEventListener('click', onDiscard);
                    };
                    
                    promptEl.addEventListener('hidden.bs.modal', onHidden);
                    restoreBtn.addEventListener('click', onRestore);
                    discardBtn.addEventListener('click', onDiscard);
                    rm.show();
                }
            } else {
                 if (confirm('Unsaved changes found from a previous session. Restore them?')) {
                    restoreDraftDirectly(draft);
                 } else {
                    clearDraft();
                    loadFreshExamData(currentExamId);
                 }
            }
        } else {
            loadFreshExamData(currentExamId);
        }
    }

    // --- Core Logic ---
    function openEdit(examId, options = {}) {
        console.log('[EDIT STEPS] openEdit called for ID:', examId);
        currentExamId = examId;
        currentEditOptions = options;
        
        try {
            if (!modalEl) {
                console.warn('[EDIT STEPS] modalEl is null, trying to find it...');
                modalEl = document.getElementById('modal-edit-exam-steps');
                if (!modalEl) {
                    console.error('[EDIT STEPS] Modal element still missing!');
                    alert('System Error: Edit modal component is missing from the page.');
                    return;
                }
            }

            // Ensure controller is initialized
            if (!steps || !prevBtn) {
                console.log('[EDIT STEPS] Controller not fully initialized, initializing now...');
                initializeController();
            }

            // Ensure Bootstrap modal instance exists
            if (!bsModal) {
                console.log('[EDIT STEPS] Creating new Bootstrap modal instance');
                bsModal = new bootstrap.Modal(modalEl, {
                    backdrop: 'static',
                    keyboard: false
                });
            }

            // Show modal immediately to provide feedback
            bsModal.show();
            
            // Reset state
            
            // Check for existing draft first
            let draft = !options.forceFresh ? loadDraft(examId) : null;
            if (!draft && !options.forceFresh) {
                const legacyKey = `edit_exam_draft_${examId}`;
                const legacy = localStorage.getItem(legacyKey);
                if (legacy) {
                    try {
                        draft = JSON.parse(legacy);
                        localStorage.setItem(getEditDraftKey(examId), JSON.stringify(draft));
                        localStorage.removeItem(legacyKey);
                    } catch (e) {
                        localStorage.removeItem(legacyKey);
                    }
                }
            }
            if (draft && !options.forceFresh) {
                try {
                    const ts = typeof draft.timestamp === 'number' ? draft.timestamp : Date.now();
                    const draftDate = new Date(ts);
                    const now = new Date();
                    const diffHours = (now - draftDate) / (1000 * 60 * 60);
                    if (diffHours < 24) {
                        console.log('[EDIT STEPS] Found valid draft, prompting restore...');
                        checkAndRestoreDraft(draft);
                        return;
                    }
                    console.log('[EDIT STEPS] Draft expired, clearing...');
                    clearDraft();
                } catch (_) {
                    clearDraft();
                }
            }

            // If no draft or force fresh, load from server
            loadFreshExamData(examId);

        } catch (e) {
            console.error('[EDIT STEPS] Error opening modal:', e);
            alert('Error opening edit modal: ' + e.message);
        }
    }

    // Question count pre-selection modal for edit
    (function initializeEditQuestionCountModal() {
        const modalEl = document.getElementById('edit-modal-question-limit');
        if (!modalEl) return;

        // Handle radio button changes for Custom input enabling/disabling
        const radios = modalEl.querySelectorAll('input[name="edit-question-limit"]');
        const customInput = document.getElementById('edit-custom-limit-input');

        if (radios && customInput) {
            radios.forEach(radio => {
                radio.addEventListener('change', (e) => {
                    customInput.disabled = (e.target.value !== 'custom');
                    if (e.target.value === 'custom') {
                        customInput.focus();
                    }
                });
            });
        }

        const continueBtn = document.getElementById('edit-btn-confirm-limit');
        if (continueBtn) {
            continueBtn.addEventListener('click', () => {
                let val = 0;
                const selectedRadio = modalEl.querySelector('input[name="edit-question-limit"]:checked');
                
                if (selectedRadio) {
                    if (selectedRadio.value === 'custom') {
                         val = parseInt(customInput ? customInput.value : 0, 10);
                    } else {
                         val = parseInt(selectedRadio.value, 10);
                    }
                }
                
                if (!val || isNaN(val) || val < 1) {
                    alert('Please select or enter a valid quantity');
                    return;
                }
                if (val > 200) val = 200;

                // Store on the draft object so it shows in restore preview
                try {
                    const existing = loadDraft(currentExamId) || {};
                    existing.examId = existing.examId || currentExamId;
                    existing.questionGoal = val;
                    localStorage.setItem(getEditDraftKey(currentExamId), JSON.stringify(existing));
                } catch (e) {
                    console.warn('[EDIT STEPS] Failed to store question goal in draft', e);
                }

                const bsInstance =
                    bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                bsInstance.hide();
            });
        }
    })();

    // Save
    if (saveBtn)
        saveBtn.addEventListener('click', () => {
            const difficulty = getEl('edit-exam-difficulty').value || 'easy';
            let requiredPassRate = Number(getEl('edit-required-pass-rate').value);
            if (Number.isNaN(requiredPassRate) || requiredPassRate <= 0) {
                requiredPassRate = difficulty === 'easy' ? 60 : 70;
            }

            const modeEl = getEl('edit-exam-mode');
            const payload = {
                id: currentExamId,
                title: getEl('edit-exam-title').value.trim(),
                status: 'active',
                required_pass_rate: requiredPassRate,
                duration: Number(getEl('edit-exam-duration').value) || 60,
                start_time: String(getEl('edit-exam-date').value).replace('T', ' '),
                description: getEl('edit-exam-description').value.trim(),
                instructions: getEl('edit-exam-instructions').value.trim(),
                difficulty_level: difficulty,
                mode: (modeEl && modeEl.value) || 'async',
                shuffle_questions: getEl('edit-shuffle-questions').checked,
                shuffle_options: getEl('edit-shuffle-options').checked,
                prevent_backtracking: getEl('edit-prevent-backtracking').checked,
                show_results_after: getEl('edit-show-results-after').checked,
                results_available_at: String(getEl('edit-results-available-at').value).replace(
                    'T',
                    ' '
                ),
                show_correct_answers: getEl('edit-show-correct-answers').checked,
                allow_review: getEl('edit-allow-review').checked,
                disable_copy_paste: getEl('edit-disable-copy-paste').checked,
                fullscreen_mode: getEl('edit-fullscreen-mode').checked,
                detect_tab_switch: getEl('edit-detect-tab-switch').checked,
                questions: serialize()
            };

            // Validate results_available_at
            if (payload.results_available_at) {
                const examStart = new Date(payload.start_time);
                const durationMinutes = payload.duration;
                const examEnd = new Date(examStart.getTime() + durationMinutes * 60000);
                const resultsAvailable = new Date(payload.results_available_at);

                if (resultsAvailable < examEnd) {
                    alert('Results available date must be after the exam end time.');
                    return;
                }
            }

            fetch(API, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
                .then((r) => r.json())
                .then((data) => {
                    if (!data.success) throw new Error(data.message || 'Save failed');
                    
                    if (currentEditOptions.mode === 'restore') {
                        return fetch(API, {
                            method: 'PATCH',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                id: currentExamId,
                                action: 'restore'
                            })
                        })
                        .then(r => r.json())
                        .then(restoreData => {
                             if (!restoreData.success) throw new Error(restoreData.message || 'Restore failed');
                             return { ...data, message: 'Exam unarchived and updated successfully' };
                        });
                    }
                    return data;
                })
                .then((data) => {
                    alert(data.message || 'Exam updated successfully');
                    bsModal.hide();
                    document.dispatchEvent(
                        new CustomEvent('exam:updated', {
                            detail: { examId: currentExamId }
                        })
                    );
                    if (typeof clearDraft === 'function') clearDraft();
                })
                .catch((err) => {
                    console.error('[EDIT STEPS] save error', err);
                    alert('Failed to save exam: ' + (err.message || ''));
                });
        });

    function saveDraft() {
        if (isPopulating || !currentExamId) return;

        let previousDraft = null;
        try {
            previousDraft = loadDraft(currentExamId);
        } catch (e) {
            previousDraft = null;
        }

        const slimSelectedQuestions = (selectedQuestions || []).map((q) => {
            if (q && q.type === 'bank') {
                return {
                    type: 'bank',
                    bank_question_id: q.bank_question_id || q.question_id || q.id,
                    points: q.points || 1,
                    order_index: q.order_index,
                    meta: q.meta
                        ? { text: q.meta.text || '', difficulty: q.meta.difficulty || '' }
                        : { text: q.question_text || '', difficulty: q.difficulty || q.difficulty_level || '' }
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
            examId: currentExamId,
            timestamp: Date.now(),
            title: getEl('edit-exam-title').value,
            section: getEl('edit-exam-section').value,
            sectionId: getEl('edit-exam-section-id').value,
            difficulty: getEl('edit-exam-difficulty').value,
            passRate: getEl('edit-required-pass-rate').value,
            duration: getEl('edit-exam-duration').value,
            date: getEl('edit-exam-date').value,
            description: getEl('edit-exam-description').value,
            instructions: getEl('edit-exam-instructions').value,
            mode: (getEl('edit-exam-mode') && getEl('edit-exam-mode').value) || 'async',
            settings: {
                shuffleQuestions: getEl('edit-shuffle-questions').checked,
                shuffleOptions: getEl('edit-shuffle-options').checked,
                preventBacktracking: getEl('edit-prevent-backtracking').checked,
                showResultsAfter: getEl('edit-show-results-after').checked,
                resultsAvailableAt: getEl('edit-results-available-at').value,
                showCorrectAnswers: getEl('edit-show-correct-answers').checked,
                allowReview: getEl('edit-allow-review').checked
            },
            security: {
                disableCopyPaste: getEl('edit-disable-copy-paste').checked,
                fullscreenMode: getEl('edit-fullscreen-mode').checked,
                detectTabSwitch: getEl('edit-detect-tab-switch').checked
            },
            questions: slimSelectedQuestions,
            currentStep: currentStep,
            questionGoal:
                previousDraft && typeof previousDraft.questionGoal !== 'undefined'
                    ? previousDraft.questionGoal
                    : undefined
        };

        // Update in-memory draft immediately
        currentServerDraft = draft;

        try {
            localStorage.setItem(getEditDraftKey(currentExamId), JSON.stringify(draft));
            document.dispatchEvent(new CustomEvent('exam-draft-changed'));
        } catch (e) {
            console.warn('Failed to save draft', e);
        }

        // Debounced server save
        if (saveDraftDebounceTimer) clearTimeout(saveDraftDebounceTimer);
        saveDraftDebounceTimer = setTimeout(() => {
             fetch(API, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    id: currentExamId,
                    action: 'save_draft',
                    draft_data: draft
                })
            }).then(r => r.json())
              .then(d => {
                  if(!d.success) console.warn('[EDIT STEPS] Server draft save failed', d.message);
              })
              .catch(e => console.warn('[EDIT STEPS] Server draft save error', e));
        }, 1000);
    }

    function saveDraftAndPersist() {
        if (isPopulating || !currentExamId) return;

        saveDraft();

        const difficulty = getEl('edit-exam-difficulty').value || 'easy';
        let requiredPassRate = Number(getEl('edit-required-pass-rate').value);
        if (Number.isNaN(requiredPassRate) || requiredPassRate <= 0) {
            requiredPassRate = difficulty === 'easy' ? 60 : 70;
        }

        const modeEl = getEl('edit-exam-mode');
        const payload = {
            id: currentExamId,
            title: getEl('edit-exam-title').value.trim(),
            subject: (serverExamData && (serverExamData.subject || serverExamData.course)) || '',
            status: 'draft',
            required_pass_rate: requiredPassRate,
            duration: Number(getEl('edit-exam-duration').value) || 60,
            start_time: String(getEl('edit-exam-date').value).replace('T', ' '),
            description: getEl('edit-exam-description').value.trim(),
            instructions: getEl('edit-exam-instructions').value.trim(),
            difficulty_level: difficulty,
            mode: (modeEl && modeEl.value) || 'async',
            shuffle_questions: getEl('edit-shuffle-questions').checked,
            shuffle_options: getEl('edit-shuffle-options').checked,
            prevent_backtracking: getEl('edit-prevent-backtracking').checked,
            show_results_after: getEl('edit-show-results-after').checked,
            results_available_at: String(getEl('edit-results-available-at').value).replace(
                'T',
                ' '
            ),
            show_correct_answers: getEl('edit-show-correct-answers').checked,
            allow_review: getEl('edit-allow-review').checked,
            disable_copy_paste: getEl('edit-disable-copy-paste').checked,
            fullscreen_mode: getEl('edit-fullscreen-mode').checked,
            detect_tab_switch: getEl('edit-detect-tab-switch').checked,
            questions: serialize()
        };

        fetch(API, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(payload)
        })
            .then((r) => r.json())
            .then((data) => {
                if (!data.success) throw new Error(data.message || 'Save failed');
                serverExamData = Object.assign({}, serverExamData || {}, payload);
                document.dispatchEvent(
                    new CustomEvent('exam:updated', { detail: { examId: currentExamId } })
                );
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Draft Saved',
                        text: 'Your changes are saved and set as the current version.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            })
            .catch((err) => {
                console.error('[EDIT STEPS] save draft error', err);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Save Failed',
                        text: err.message || 'Unable to save draft'
                    });
                } else {
                    alert('Unable to save draft: ' + (err.message || ''));
                }
            });
    }

    function loadDraft(examId) {
        const id = examId || currentExamId;
        if (!id) return null;
        
        // Prefer in-memory/server draft if it matches the requested ID
        if (currentServerDraft && String(currentServerDraft.examId) === String(id)) {
            return currentServerDraft;
        }

        try {
            const s = localStorage.getItem(getEditDraftKey(id));
            return s ? JSON.parse(s) : null;
        } catch (e) {
            return null;
        }
    }

    function clearDraft(examId) {
        const id = examId || currentExamId;
        if (!id) return;
        localStorage.removeItem(getEditDraftKey(id));
        document.dispatchEvent(new CustomEvent('exam-draft-changed'));
    }

    function applyDraft(d) {
        if (!d) return;
        isPopulating = true;

        getEl('edit-exam-title').value = d.title || '';
        getEl('edit-exam-section').value = d.section || '';
        getEl('edit-exam-section-id').value = d.sectionId || '';
        setEditDifficulty(d.difficulty || 'easy');
        getEl('edit-required-pass-rate').value = d.passRate || 70;
        getEl('edit-exam-duration').value = d.duration || 60;
        getEl('edit-exam-date').value = d.date || '';
        // Ensure controller is initialized
        initEditDateTime();

        if (d.date && d.date.includes('T')) {
            const [dt, tm] = d.date.split('T');
            if (editDateTimeController) {
                editDateTimeController.controls.dateInput.value = dt;
                editDateTimeController.controls.timeInput.value = tm;
                editDateTimeController.controls.calendar.cursor = new Date(dt);
                editDateTimeController.syncAll();
            } else {
                getEl('edit-exam-date-picker').value = dt;
                getEl('edit-exam-time-picker').value = tm;
            }
        } else {
            if (editDateTimeController) {
                editDateTimeController.controls.dateInput.value = '';
                editDateTimeController.controls.timeInput.value = '';
                editDateTimeController.syncAll();
            } else {
                getEl('edit-exam-date-picker').value = '';
                getEl('edit-exam-time-picker').value = '';
            }
        }
        getEl('edit-exam-description').value = d.description || '';
        getEl('edit-exam-instructions').value = d.instructions || '';

        if (d.settings) {
            getEl('edit-shuffle-questions').checked = !!d.settings.shuffleQuestions;
            getEl('edit-shuffle-options').checked = !!d.settings.shuffleOptions;
            getEl('edit-prevent-backtracking').checked = !!d.settings.preventBacktracking;
            getEl('edit-show-results-after').checked = !!d.settings.showResultsAfter;
            getEl('edit-results-available-at').value = d.settings.resultsAvailableAt || '';
            getEl('edit-show-correct-answers').checked = !!d.settings.showCorrectAnswers;
            getEl('edit-allow-review').checked = !!d.settings.allowReview;
        }

        if (d.security) {
            getEl('edit-disable-copy-paste').checked = !!d.security.disableCopyPaste;
            getEl('edit-fullscreen-mode').checked = !!d.security.fullscreenMode;
            getEl('edit-detect-tab-switch').checked = !!d.security.detectTabSwitch;
        }

        if (d.mode) {
            const modeEl = getEl('edit-exam-mode');
            if (modeEl) modeEl.value = d.mode;
        }

        selectedQuestions = d.questions || [];
        renderSelected();

        if (typeof d.currentStep === 'number' && d.currentStep >= 1 && d.currentStep <= 5) {
            showStep(d.currentStep);
        } else {
            showStep(1);
        }

        isPopulating = false;
    }

    function formatEditRestorePreview(draft) {
        const container = document.getElementById('restore-edit-draft-preview-content');
        if (!container) return;
        
        let html = '<ul class="list-unstyled mb-0">';
        if (draft.title) html += `<li><strong>Title:</strong> ${window.escapeHtml(draft.title)}</li>`;
        if (draft.step) html += `<li><strong>Last Step:</strong> Step ${draft.step}</li>`;
        if (draft.questions && draft.questions.length) html += `<li><strong>Questions:</strong> ${draft.questions.length} selected</li>`;
        html += `<li class="text-muted small mt-2">Saved: ${draft.timestamp ? new Date(draft.timestamp).toLocaleString() : 'Unknown'}</li>`;
        html += '</ul>';
        container.innerHTML = html;
    }


    function attachEditCharCounter(inputId, counterId) {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', () => updateEditCharCounter(inputId, counterId));
        }
    }

    function updateEditCharCounter(inputId, counterId) {
        const input = document.getElementById(inputId);
        const counter = document.getElementById(counterId);
        if (input && counter) {
            counter.textContent = input.value.length;
        }
    }

    // Hook global
    window.openEditExamModal = openEdit;
    window.escapeHtml =
        window.escapeHtml ||
        function (str) {
            try {
                return String(str).replace(
                    /[&<>"]/g,
                    (s) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[s]
                );
            } catch (_) {
                return str;
            }
        };

    // --- Enhanced Date/Time Logic for Edit Modal ---
    // (Removed duplicate definitions)

    // Expose the openEdit function
    window.openEditExamModal = openEdit; // Force global exposure
    if (window.setCustomEditModal) {
        window.setCustomEditModal(openEdit);
    }

    console.log('[EDIT STEPS] Module loaded, openEdit exposed');

    // --- AI Question Generator Logic for Edit Modal ---
    let editGeneratedQuestionsCache = [];

    function initEditGenerator() {
        const modal = document.getElementById('edit-question-generator-modal');
        if (!modal) return;

        // Pre-fill difficulty when modal opens
        modal.addEventListener('show.bs.modal', function () {
            const examDiff = getEl('edit-exam-difficulty');
            const displayDiff = getEl('edit-generator-difficulty-display');
            if (examDiff && displayDiff) {
                const diff = examDiff.value || 'easy';
                displayDiff.value = diff.charAt(0).toUpperCase() + diff.slice(1);
            }
        });

        const generateBtn = getEl('edit-generate-questions-btn');
        if (generateBtn) {
            generateBtn.removeEventListener('click', handleEditGenerateQuestions);
            generateBtn.addEventListener('click', handleEditGenerateQuestions);
        }

        const addToExamBtn = getEl('edit-add-generated-questions-btn');
        if (addToExamBtn) {
            addToExamBtn.removeEventListener('click', addEditGeneratedQuestionsToExam);
            addToExamBtn.addEventListener('click', addEditGeneratedQuestionsToExam);
        }
    }

    async function handleEditGenerateQuestions() {
        const subject = getEl('edit-generator-subject')?.value;
        const count = getEl('edit-generator-count')?.value;
        const context = getEl('edit-generator-exam-title')?.value || '';
        const difficulty = getEl('edit-exam-difficulty')?.value || 'easy';

        if (!subject) {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', 'Please select a subject', 'error');
            } else {
                alert('Please select a subject.');
            }
            return;
        }

        const loadingEl = getEl('edit-generator-loading');
        const previewEl = getEl('edit-generator-preview');
        const errorEl = getEl('edit-generator-error');
        const generateBtn = getEl('edit-generate-questions-btn');
        const addBtn = getEl('edit-add-generated-questions-btn');

        if (loadingEl) loadingEl.classList.remove('d-none');
        if (previewEl) previewEl.classList.add('d-none');
        if (errorEl) errorEl.classList.add('d-none');
        if (generateBtn) generateBtn.disabled = true;
        if (addBtn) addBtn.classList.add('d-none');

        try {
            const formData = new FormData();
            formData.append('subject', subject);
            formData.append('count', count);
            formData.append('difficulty', difficulty);
            formData.append('exam_title', context);
            formData.append('mode', 'topic');

            const response = await fetch('/NewFolder/faculty/backend/api/question_generator.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success && data.questions && data.questions.questions) {
                editGeneratedQuestionsCache = data.questions.questions;
                renderEditGeneratedPreview(editGeneratedQuestionsCache);
                if (previewEl) previewEl.classList.remove('d-none');
                if (addBtn) {
                    addBtn.classList.remove('d-none');
                    addBtn.innerHTML = `<i class="fas fa-plus me-2"></i>Add ${editGeneratedQuestionsCache.length} Questions to Exam`;
                }
            } else {
                throw new Error(data.message || 'Failed to generate questions');
            }
        } catch (error) {
            console.error('Generation error:', error);
            if (errorEl) {
                errorEl.textContent = error.message;
                errorEl.classList.remove('d-none');
            }
        } finally {
            if (loadingEl) loadingEl.classList.add('d-none');
            if (generateBtn) generateBtn.disabled = false;
        }
    }

    function renderEditGeneratedPreview(questions) {
        const previewEl = getEl('edit-generator-preview');
        if (!previewEl) return;

        if (!questions.length) {
            previewEl.innerHTML = '<div class="text-center text-muted">No questions generated.</div>';
            return;
        }

        const html = questions.map((q, i) => `
            <div class="card mb-2 border-light shadow-sm">
                <div class="card-body py-2">
                    <h6 class="card-title mb-1"><span class="badge bg-primary me-2">${i + 1}</span>${escapeHtml(q.question_text)}</h6>
                    <div class="small text-muted ms-4">
                        ${(q.options || []).map(opt => 
                            `<span class="me-3 ${opt.correct ? 'text-success fw-bold' : ''}">
                                ${opt.correct ? '<i class="fas fa-check-circle me-1"></i>' : '<i class="far fa-circle me-1"></i>'}${escapeHtml(opt.text)}
                            </span>`
                        ).join('')}
                    </div>
                </div>
            </div>
        `).join('');

        previewEl.innerHTML = html;
    }

    function addEditGeneratedQuestionsToExam() {
        if (!editGeneratedQuestionsCache.length) return;

        editGeneratedQuestionsCache.forEach(q => {
            selectedQuestions.push({
                type: 'custom',
                question_text: q.question_text,
                difficulty: q.difficulty || 'easy',
                points: parseFloat(q.points) || 1,
                explanation: q.explanation || '',
                options: q.options.map(opt => ({
                    text: opt.text,
                    is_correct: opt.correct
                })),
                order_index: selectedQuestions.length + 1
            });
        });

        renderSelected();
        if (typeof saveDraft === 'function') saveDraft();
        
        // Close modal
        const modalEl = document.getElementById('edit-question-generator-modal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Questions Added',
                text: `${editGeneratedQuestionsCache.length} questions have been added to the exam.`,
                timer: 1500,
                showConfirmButton: false
            });
        } else {
            alert(`${editGeneratedQuestionsCache.length} questions added successfully!`);
        }
        
        // Reset generator cache
        editGeneratedQuestionsCache = [];
        const addBtn = getEl('edit-add-generated-questions-btn');
        if (addBtn) addBtn.classList.add('d-none');
        const previewEl = getEl('edit-generator-preview');
        if (previewEl) previewEl.innerHTML = `
            <div class="text-center text-muted">
                <i class="fas fa-question-circle fa-2x mb-2"></i>
                <div>Questions will appear here after generation</div>
            </div>
        `;
    }

    // Call init logic
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEditGenerator);
    } else {
        initEditGenerator();
    }

})();
