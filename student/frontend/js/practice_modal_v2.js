'use strict';

/**
 * Enhanced Practice Set Modal V2
 * Complete rewrite with modern design and improved UX
 */
(function (global) {
    const DEBUG_PREFIX = '[PracticeModalV2]';

    const QUIZ_OPTION_DEFAULTS = {
        shuffleQuestionsV2: true,
        shuffleChoicesV2: true,
        enableBacktrackingV2: false,
        instantCheckV2: true,
        focusModeV2: false,
        showHintsV2: false,
        caseSensitiveV2: false,
        autoAdvanceV2: false
    };

    const QUIZ_OPTION_LABELS = {
        shuffleQuestionsV2: 'Shuffle questions',
        shuffleChoicesV2: 'Shuffle choices',
        enableBacktrackingV2: 'Backtracking',
        instantCheckV2: 'Instant check',
        focusModeV2: 'Focus mode',
        showHintsV2: 'Show hints',
        caseSensitiveV2: 'Case sensitive',
        autoAdvanceV2: 'Auto advance'
    };

    const QUIZ_OPTION_FIELD_MAP = {
        shuffleQuestionsV2: 'shuffle_questions',
        shuffleChoicesV2: 'shuffle_choices',
        enableBacktrackingV2: 'back_tracking',
        instantCheckV2: 'instant_check',
        focusModeV2: 'focus_mode',
        showHintsV2: 'show_hints',
        caseSensitiveV2: 'case_sensitive',
        autoAdvanceV2: 'auto_advance'
    };

    const TIME_LIMIT_DEFAULTS = {
        total: { enabled: true, value: 10, unit: 'minutes' },
        perQuestion: { enabled: false, value: 60, unit: 'seconds' },
        min: 1,
        max: 3600
    };

    function createDefaultSettings() {
        return {
            total: { ...TIME_LIMIT_DEFAULTS.total },
            perQuestion: { ...TIME_LIMIT_DEFAULTS.perQuestion },
            showTimer: false,
            quizOptions: { ...QUIZ_OPTION_DEFAULTS }
        };
    }

    // State management
    let tooltipInstances = [];

    const modalState = {
        currentStep: 1,
        totalSteps: 4,
        isEditing: false,
        editingSetId: null,
        terms: [],
        termCounter: 0,
        validation: {
            step1: false,
            step2: false,
            step3: false,
            step4: false
        },
        settings: createDefaultSettings()
    };

    function setValidationState(element, isValid) {
        if (!element) return;
        element.classList.toggle('validation-error', !isValid);
        element.classList.toggle('validation-success', isValid);
    }

    function refreshReviewIfVisible() {
        if (modalState.currentStep === modalState.totalSteps) {
            generateReviewSummary();
        }
    }

    function refreshTooltips(context) {
        if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) {
            return;
        }

        tooltipInstances.forEach((instance) => {
            if (instance && typeof instance.dispose === 'function') {
                instance.dispose();
            }
        });
        tooltipInstances = [];

        const scope = context || document;
        scope.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
            tooltipInstances.push(new bootstrap.Tooltip(element));
        });
    }

    function disposeTooltips() {
        tooltipInstances.forEach((instance) => {
            if (instance && typeof instance.dispose === 'function') {
                instance.dispose();
            }
        });
        tooltipInstances = [];
    }

    function clampTimeValue(value) {
        const numeric = parseInt(value, 10);
        if (!Number.isFinite(numeric)) {
            return '';
        }
        return Math.min(Math.max(numeric, 1), 3600);
    }

    function convertToSeconds(value, unit) {
        const numeric = parseInt(value, 10);
        if (!Number.isFinite(numeric) || numeric <= 0) {
            return 0;
        }
        return unit === 'minutes' ? numeric * 60 : numeric;
    }

    function deriveValueUnitFromSeconds(seconds) {
        const numeric = Math.max(0, parseInt(seconds, 10) || 0);
        if (numeric === 0) {
            return { value: TIME_LIMIT_DEFAULTS.total.value, unit: TIME_LIMIT_DEFAULTS.total.unit };
        }

        if (numeric % 60 === 0) {
            let minutes = numeric / 60;
            if (minutes > 3600) minutes = 3600;
            if (minutes >= 1) {
                return { value: minutes, unit: 'minutes' };
            }
        }

        const clampedSeconds = Math.min(Math.max(numeric, 1), 3600);
        return { value: clampedSeconds, unit: 'seconds' };
    }

    function formatTimeValue(value, unit) {
        const numeric = parseInt(value, 10);
        if (!Number.isFinite(numeric) || numeric <= 0) {
            return '';
        }
        const label =
            unit === 'minutes'
                ? numeric === 1
                    ? 'minute'
                    : 'minutes'
                : numeric === 1
                  ? 'second'
                  : 'seconds';
        return `${numeric} ${label}`;
    }

    function formatTimeSummary(settings) {
        const { timeLimitType } = settings;
        if (timeLimitType === 'per_question') {
            return {
                type: 'Per question',
                duration: formatTimeValue(settings.timeValue, settings.timeUnit)
            };
        }
        if (timeLimitType === 'total') {
            return {
                type: 'Total time',
                duration: formatTimeValue(settings.timeValue, settings.timeUnit)
            };
        }
        return {
            type: 'No limit',
            duration: null
        };
    }

    function getEnabledQuizOptionLabels(options) {
        return Object.entries(options)
            .filter(([, enabled]) => Boolean(enabled))
            .map(([id]) => QUIZ_OPTION_LABELS[id] || id);
    }

    function applySettingsToUI() {
        const settings = modalState.settings;

        const timeLimitRadios = els('input[name="timeLimitTypeV2"]');
        timeLimitRadios.forEach((radio) => {
            radio.checked = radio.value === settings.timeLimitType;
        });

        const timeInputsContainer = el('#timeLimitInputsV2');
        const timeValueInput = el('#timeValueV2');
        const timeUnitSelect = el('#timeUnitV2');

        if (timeInputsContainer) {
            if (settings.timeLimitType === 'none') {
                timeInputsContainer.classList.add('d-none');
                if (timeValueInput) {
                    const defaultValue =
                        typeof settings.timeValue === 'number'
                            ? settings.timeValue
                            : TIME_LIMIT_DEFAULTS.total.value;
                    timeValueInput.value = defaultValue;
                }
                if (timeUnitSelect) {
                    timeUnitSelect.value = settings.timeUnit || TIME_LIMIT_DEFAULTS.total.unit;
                }
            } else {
                timeInputsContainer.classList.remove('d-none');
                if (timeValueInput) {
                    const value = settings.timeValue === '' ? '' : settings.timeValue;
                    timeValueInput.value = value;
                }
                if (timeUnitSelect) {
                    timeUnitSelect.value = settings.timeUnit || 'minutes';
                }
            }
        }

        const showTimerInput = el('#showTimerV2');
        if (showTimerInput) {
            showTimerInput.checked = Boolean(settings.showTimer);
        }

        Object.entries(settings.quizOptions).forEach(([id, enabled]) => {
            const checkbox = el(`#${id}`);
            if (checkbox) {
                checkbox.checked = Boolean(enabled);
            }
        });
    }

    function syncSettingsFromUI() {
        const settings = modalState.settings;
        const selectedRadio = el('input[name="timeLimitTypeV2"]:checked');
        const selectedType = selectedRadio ? selectedRadio.value : settings.timeLimitType;
        settings.timeLimitType = selectedType || 'none';

        if (settings.timeLimitType !== 'none') {
            const timeValueInput = el('#timeValueV2');
            const timeUnitSelect = el('#timeUnitV2');

            if (timeUnitSelect) {
                settings.timeUnit = timeUnitSelect.value === 'seconds' ? 'seconds' : 'minutes';
            }

            if (timeValueInput) {
                const raw = timeValueInput.value.trim();
                if (raw === '') {
                    settings.timeValue = '';
                } else {
                    const clamped = clampTimeValue(raw);
                    settings.timeValue = clamped;
                    if (String(clamped) !== raw) {
                        timeValueInput.value = clamped;
                    }
                }
            }

            if (typeof settings.timeValue === 'number') {
                settings.timePresets[settings.timeLimitType] = {
                    value: settings.timeValue,
                    unit: settings.timeUnit
                };
            }
        }

        const showTimerInput = el('#showTimerV2');
        if (showTimerInput) {
            settings.showTimer = Boolean(showTimerInput.checked);
        }

        Object.keys(settings.quizOptions).forEach((id) => {
            const checkbox = el(`#${id}`);
            if (checkbox) {
                settings.quizOptions[id] = Boolean(checkbox.checked);
            }
        });
    }

    function setTimeLimitType(type) {
        const settings = modalState.settings;
        const previousType = settings.timeLimitType;

        if (previousType && previousType !== 'none' && typeof settings.timeValue === 'number') {
            settings.timePresets[previousType] = {
                value: settings.timeValue,
                unit: settings.timeUnit
            };
        }

        settings.timeLimitType = type;

        if (type !== 'none') {
            const preset = settings.timePresets[type] || TIME_LIMIT_DEFAULTS[type];
            settings.timeValue = preset.value;
            settings.timeUnit = preset.unit;
        }

        applySettingsToUI();
        validateStep3();
        refreshReviewIfVisible();
    }

    function handleTimeLimitTypeInput(event) {
        setTimeLimitType(event.target.value);
    }

    function handleTimeValueInput(event) {
        if (modalState.settings.timeLimitType === 'none') {
            return;
        }
        syncSettingsFromUI();
        validateStep3();
        refreshReviewIfVisible();
    }

    function handleTimeUnitChange() {
        if (modalState.settings.timeLimitType === 'none') {
            return;
        }
        syncSettingsFromUI();
        validateStep3();
        refreshReviewIfVisible();
    }

    function handleShowTimerChange() {
        syncSettingsFromUI();
        refreshReviewIfVisible();
    }

    function handleQuizOptionToggle() {
        syncSettingsFromUI();
        refreshReviewIfVisible();
    }

    function hydrateSettingsFromSetData(setData) {
        const settings = createDefaultSettings();

        const perQuestionSeconds =
            parseInt(setData.time_per_question ?? setData.time_per_question_seconds ?? 0, 10) || 0;
        const totalSeconds =
            parseInt(setData.time_limit ?? setData.time_limit_seconds ?? 0, 10) || 0;
        const explicitType =
            typeof setData.time_limit_type === 'string'
                ? setData.time_limit_type.toLowerCase()
                : null;

        if (explicitType === 'per_question' || perQuestionSeconds > 0) {
            const sourceSeconds =
                explicitType === 'per_question'
                    ? perQuestionSeconds || totalSeconds
                    : perQuestionSeconds;
            const preset = deriveValueUnitFromSeconds(sourceSeconds);
            settings.timeLimitType = 'per_question';
            settings.timeValue = preset.value;
            settings.timeUnit = preset.unit;
            settings.timePresets.per_question = { ...preset };
        } else if (explicitType === 'total' || totalSeconds > 0) {
            const sourceSeconds =
                explicitType === 'total' ? totalSeconds || perQuestionSeconds : totalSeconds;
            const preset = deriveValueUnitFromSeconds(sourceSeconds);
            settings.timeLimitType = 'total';
            settings.timeValue = preset.value;
            settings.timeUnit = preset.unit;
            settings.timePresets.total = { ...preset };
        }

        if (Object.prototype.hasOwnProperty.call(setData, 'show_timer')) {
            settings.showTimer = Boolean(setData.show_timer);
        } else if (Object.prototype.hasOwnProperty.call(setData, 'showTimer')) {
            settings.showTimer = Boolean(setData.showTimer);
        }

        Object.entries(QUIZ_OPTION_FIELD_MAP).forEach(([id, field]) => {
            if (Object.prototype.hasOwnProperty.call(setData, field)) {
                settings.quizOptions[id] = Boolean(setData[field]);
            } else {
                settings.quizOptions[id] = QUIZ_OPTION_DEFAULTS[id];
            }
        });

        modalState.settings = settings;
        applySettingsToUI();
        validateStep3();
    }

    // Utility functions
    function debugLog(message, data) {
        if (data !== undefined && data !== null) {
            console.debug(DEBUG_PREFIX, message, data);
        } else {
            console.debug(DEBUG_PREFIX, message);
        }
    }

    function el(selector) {
        return document.querySelector(selector);
    }

    function els(selector) {
        return document.querySelectorAll(selector);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    function showToast(options) {
        if (typeof window.toast === 'function') {
            window.toast(options);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: options.title,
                text: options.text,
                icon: options.icon,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        }
    }

    // Modal management functions
    async function openModal(mode = 'create', setData = null) {
        debugLog('Opening modal', { mode, setData });

        modalState.isEditing = mode === 'edit';
        modalState.editingSetId = setData ? setData.id : null;
        modalState.currentStep = 1;

        resetModalState();
        updateModalTitle();
        await populateCategories();

        if (modalState.isEditing && setData) {
            populateFormData(setData);
        }

        showStep(1);
        updateProgress();

        const modalElement = el('#practiceSetModalV2');
        if (!modalElement) {
            return;
        }

        const modal = new bootstrap.Modal(modalElement, {
            backdrop: 'static',
            keyboard: false
        });
        modal.show();
        refreshTooltips(el('#practiceSetModalV2'));
    }

    function closeModal() {
        const modalElement = el('#practiceSetModalV2');
        const modal = modalElement ? bootstrap.Modal.getInstance(modalElement) : null;
        if (modal) {
            modal.hide();
        }
    }

    function cleanupBodyScroll() {
        if (document.querySelector('.modal.show')) {
            return;
        }
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('padding-right');
        document.body.style.removeProperty('overflow');
    }

    function handleModalShown() {
        document.body.classList.add('modal-open');
    }

    function handleModalHidden() {
        cleanupBodyScroll();
        document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
            try {
                backdrop.remove();
            } catch (_) {}
        });
        disposeTooltips();
        resetModalState();
    }

    function resetModalState() {
        modalState.currentStep = 1;
        modalState.terms = [];
        modalState.termCounter = 0;
        modalState.validation = { step1: false, step2: false, step3: false, step4: false };
        modalState.settings = createDefaultSettings();

        // Clear form fields
        const fields = ['#setTitleV2', '#setDescriptionV2', '#setCategoryV2', '#setTagsV2'];
        fields.forEach((field) => {
            const element = el(field);
            if (element) element.value = '';
        });

        // Reset quiz mode
        const quizMode = el('#quizModeV2');
        if (quizMode) {
            quizMode.value = 'flashcards';
            quizMode.disabled = false;
        }

        applySettingsToUI();

        refreshTooltips(el('#practiceSetModalV2'));

        // Clear terms container
        const container = el('#termsContainerV2');
        if (container) {
            container.innerHTML =
                '<div class="empty-terms-state text-center py-5" id="emptyTermsStateV2"><div class="mb-3"><i class="fas fa-layer-group fa-3x text-muted opacity-50"></i></div><h5 class="text-muted">No terms added yet</h5><p class="text-muted mb-3">Start building your practice set by adding your first term</p><button type="button" class="btn btn-primary" onclick="document.getElementById(\'addTermBtnV2\').click()"><i class="fas fa-plus me-2"></i>Add Your First Term</button></div>';
        }

        // Clear tags preview
        const tagsPreview = el('#tagsPreview');
        if (tagsPreview) tagsPreview.innerHTML = '';

        // Reset counters
        updateCharacterCounters();
    }

    function updateModalTitle() {
        const title = el('#practiceSetModalV2Label');
        if (title) {
            title.textContent = modalState.isEditing
                ? 'Edit Practice Set'
                : 'Create New Practice Set';
        }
    }

    function populateFormData(setData) {
        debugLog('Populating form with data', setData);

        const titleField = el('#setTitleV2');
        const descField = el('#setDescriptionV2');
        const categoryField = el('#setCategoryV2');
        const quizModeField = el('#quizModeV2');
        const tagsField = el('#setTagsV2');

        if (titleField) titleField.value = setData.title || '';
        if (descField) descField.value = setData.description || '';
        if (categoryField) categoryField.value = setData.category || '';
        const labelEl = el('#categoryDropdownLabel');
        if (labelEl)
            labelEl.textContent = (setData.category || '').trim() || 'Select a category...';
        if (quizModeField) {
            quizModeField.value = setData.quiz_mode || 'flashcards';
            quizModeField.disabled = true;
        }

        if (tagsField && Array.isArray(setData.tags)) {
            tagsField.value = setData.tags.join(', ');
            updateTagsPreview();
        }

        // Populate terms
        if (Array.isArray(setData.terms)) {
            const mode = setData.quiz_mode || 'flashcards';
            modalState.terms = setData.terms.map((term, index) => {
                let extra = null;
                try {
                    extra = term.extra
                        ? typeof term.extra === 'string'
                            ? JSON.parse(term.extra)
                            : term.extra
                        : null;
                } catch (_) {
                    extra = null;
                }
                const base = {
                    id: index + 1,
                    term: term.term || '',
                    definition: term.definition || ''
                };
                if (mode === 'multiple_choice') {
                    base.choices =
                        extra && Array.isArray(extra.choices) ? extra.choices : ['', '', '', ''];
                    base.correctIndex =
                        extra && Number.isInteger(extra.correctIndex) ? extra.correctIndex : 0;
                } else if (mode === 'true_false') {
                    const tfCorrect =
                        extra && typeof extra.tfCorrect === 'boolean'
                            ? extra.tfCorrect
                            : String(term.definition).toLowerCase() === 'true';
                    let explanation =
                        typeof term.explanation === 'string'
                            ? term.explanation
                            : extra && typeof extra.explanation === 'string'
                              ? extra.explanation
                              : '';
                    if (
                        !explanation &&
                        (String(term.definition).toLowerCase() === 'true' ||
                            String(term.definition).toLowerCase() === 'false')
                    ) {
                        explanation = '';
                    }
                    base.tfCorrect = tfCorrect;
                    base.definition = explanation; // UI shows explanation in the right pane
                }
                return base;
            });
            modalState.termCounter = setData.terms.length;
            renderTerms();
        }

        updateCharacterCounters();
        validateCurrentStep();
    }

    // Step navigation
    function showStep(stepNumber) {
        debugLog('Showing step', stepNumber);

        // Hide all steps
        for (let i = 1; i <= modalState.totalSteps; i++) {
            const container = el(`#step${i}Container`);
            if (container) {
                container.classList.add('d-none');
            }
        }

        // Show current step
        const currentContainer = el(`#step${stepNumber}Container`);
        if (currentContainer) {
            currentContainer.classList.remove('d-none');
        }

        modalState.currentStep = stepNumber;
        updateNavigationButtons();
        updateProgress();
        if (stepNumber === 2) {
            try {
                renderTerms();
            } catch (_) {}
        }

        // Focus first input in step
        setTimeout(() => {
            const firstInput = currentContainer.querySelector('input, textarea, select');
            if (firstInput) firstInput.focus();
        }, 100);
    }

    function nextStep() {
        if (!validateCurrentStep()) {
            showToast({
                title: 'Validation Error',
                text: 'Please complete all required fields before continuing',
                icon: 'warning'
            });
            return;
        }

        if (modalState.currentStep < modalState.totalSteps) {
            if (modalState.currentStep === 2) {
                generateReviewSummary();
            }
            showStep(modalState.currentStep + 1);
        }
    }

    function prevStep() {
        if (modalState.currentStep > 1) {
            showStep(modalState.currentStep - 1);
        }
    }

    function updateNavigationButtons() {
        const prevBtn = el('#prevStepBtn');
        const nextBtn = el('#nextStepBtn');
        const saveBtn = el('#saveSetBtnV2');

        if (prevBtn) {
            prevBtn.disabled = modalState.currentStep === 1;
        }

        if (nextBtn && saveBtn) {
            if (modalState.currentStep === modalState.totalSteps) {
                nextBtn.classList.add('d-none');
                saveBtn.classList.remove('d-none');
            } else {
                nextBtn.classList.remove('d-none');
                saveBtn.classList.add('d-none');
            }
        }
    }

    function updateProgress() {
        const progressBar = el('#modalProgressBar');
        const progressText = el('#modalProgressText');

        const percentage = (modalState.currentStep / modalState.totalSteps) * 100;

        if (progressBar) {
            progressBar.style.width = percentage + '%';
        }

        if (progressText) {
            progressText.textContent = `Step ${modalState.currentStep} of ${modalState.totalSteps}`;
        }
    }

    // Validation functions
    function validateCurrentStep() {
        switch (modalState.currentStep) {
            case 1:
                return validateStep1();
            case 2:
                return validateStep2();
            case 3:
                return validateStep3();
            case 4:
                return validateStep4();
            default:
                return false;
        }
    }

    function validateStep1() {
        const title = el('#setTitleV2');
        const isValid = title && title.value.trim().length > 0;

        modalState.validation.step1 = isValid;

        // Visual feedback
        if (title) {
            title.classList.toggle('validation-error', !isValid);
            title.classList.toggle('validation-success', isValid);
        }

        return isValid;
    }

    function validateStep2() {
        const isValid = modalState.terms.length > 0;
        modalState.validation.step2 = isValid;
        return isValid;
    }

    function validateStep3() {
        syncSettingsFromUI();

        const settings = modalState.settings;
        let isValid = true;

        if (settings.timeLimitType !== 'none') {
            const timeValueInput = el('#timeValueV2');
            const timeUnitSelect = el('#timeUnitV2');

            const hasValue =
                settings.timeValue !== '' && Number.isFinite(parseInt(settings.timeValue, 10));

            if (!hasValue) {
                isValid = false;
            }

            setValidationState(timeValueInput, hasValue);
            setValidationState(timeUnitSelect, Boolean(timeUnitSelect && timeUnitSelect.value));
        } else {
            const timeValueInput = el('#timeValueV2');
            const timeUnitSelect = el('#timeUnitV2');
            setValidationState(timeValueInput, true);
            setValidationState(timeUnitSelect, true);
        }

        modalState.validation.step3 = isValid;
        return isValid;
    }

    function validateStep4() {
        const isValid =
            modalState.validation.step1 &&
            modalState.validation.step2 &&
            modalState.validation.step3;
        modalState.validation.step4 = isValid;
        return isValid;
    }

    // Category management
    async function populateCategories() {
        const categorySelect = el('#setCategoryV2');
        const listEl = el('#modalCategoryListV2');
        const labelEl = el('#categoryDropdownLabel');
        if (!categorySelect) return;

        let categoryNames = new Set();

        // 1. Use categories from practiceState but include ONLY user-created
        if (window.practiceState && Array.isArray(window.practiceState.categories)) {
            window.practiceState.categories
                .filter((c) => c && c.name && c.created_by)
                .forEach((c) => categoryNames.add(String(c.name).trim()));
        } else if (
            typeof window.PracticeCategories !== 'undefined' &&
            typeof window.PracticeCategories.readPracticeCategories === 'function'
        ) {
            // 2. Fallback to helper; server now returns user categories only
            try {
                const cats = await window.PracticeCategories.readPracticeCategories();
                if (Array.isArray(cats)) {
                    cats.forEach((name) => {
                        const t = String(name || '').trim();
                        if (t) categoryNames.add(t);
                    });
                }
            } catch (error) {
                console.error('Failed to load categories from helper:', error);
            }
        }

        // Do NOT merge categories from sets or default local storage

        // Convert to sorted array
        let categories = Array.from(categoryNames).sort((a, b) =>
            a.localeCompare(b, undefined, { sensitivity: 'base' })
        );

        // Filter out 'Uncategorized' and 'All' from the main list (handled separately)
        categories = categories.filter((c) => {
            const lower = c.toLowerCase();
            return lower !== 'uncategorized' && lower !== 'all';
        });

        // Clear and Rebuild Select
        while (categorySelect.firstChild) categorySelect.removeChild(categorySelect.firstChild);

        const optPlaceholder = document.createElement('option');
        optPlaceholder.value = '';
        optPlaceholder.textContent = 'Select a category...';
        categorySelect.appendChild(optPlaceholder);

        const optUncat = document.createElement('option');
        optUncat.value = 'Uncategorized';
        optUncat.textContent = 'Uncategorized';
        categorySelect.appendChild(optUncat);

        categories.forEach((name) => {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            categorySelect.appendChild(opt);
        });

        // Get current value to preserve selection if refreshing
        const current = categorySelect.getAttribute('data-current') || categorySelect.value || '';

        if (listEl) renderModalCategoryList(categories, current);

        // Update label
        if (labelEl) {
            labelEl.textContent = current && current !== '' ? current : 'Select a category...';
        }

        // Ensure select value matches
        if (current) categorySelect.value = current;
    }

    function renderModalCategoryList(categories, current) {
        const listEl = el('#modalCategoryListV2');
        const selectEl = el('#setCategoryV2');
        const labelEl = el('#categoryDropdownLabel');
        if (!listEl || !selectEl) return;
        const names = Array.isArray(categories) ? categories.slice() : [];
        const normalized = new Set();
        const uniq = [];
        names.forEach((n) => {
            const t = (n || '').trim();
            if (!t) return;
            const k = t.toLowerCase();
            if (k === 'all') return;
            if (normalized.has(k)) return;
            normalized.add(k);
            uniq.push(t);
        });
        const includeUncat = !uniq.some((x) => x.toLowerCase() === 'uncategorized');
        const list = (includeUncat ? ['Uncategorized'] : []).concat(uniq);
        const itemsHtml = list
            .map((name) => {
                const isActive = current && current.toLowerCase() === name.toLowerCase();
                const icon =
                    name.toLowerCase() === 'all'
                        ? '<i class="fas fa-layer-group"></i>'
                        : '<i class="far fa-file"></i>';
                const iconClass =
                    name.toLowerCase() === 'all' ? 'icon bg-success' : 'icon bg-muted';
                return `<a href="#" class="list-group-item list-group-item-action d-flex align-items-center ${isActive ? 'active' : ''}" data-name="${name}">
                        <span class="${iconClass}">${icon}</span>
                        <span>${escapeHtml(name)}</span>
                    </a>`;
            })
            .join('');
        listEl.innerHTML = itemsHtml;
        listEl.querySelectorAll('.list-group-item').forEach((item) => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const name = item.getAttribute('data-name') || '';
                selectEl.value = name;
                listEl
                    .querySelectorAll('.list-group-item')
                    .forEach((el) => el.classList.remove('active'));
                item.classList.add('active');
                if (labelEl) labelEl.textContent = name || 'Select a category...';
                validateCurrentStep();
                refreshReviewIfVisible();
            });
        });
    }

    function getPracticeCategories() {
        const custom =
            typeof window.getPracticeCategories === 'function'
                ? window.getPracticeCategories()
                : null;

        if (Array.isArray(custom) && custom.length > 0) {
            return normalizeCategoryList(custom);
        }

        try {
            const stored = localStorage.getItem('practice.categories.v1');
            if (stored) {
                const parsed = JSON.parse(stored);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    return normalizeCategoryList(parsed);
                }
            }
        } catch (err) {
            debugLog('Failed to read practice categories from storage', err);
        }

        if (window.practiceState && Array.isArray(window.practiceState.sets)) {
            const categories = Array.from(
                new Set(
                    window.practiceState.sets
                        .map((set) => (typeof set.category === 'string' ? set.category.trim() : ''))
                        .filter((name) => name && name.toLowerCase() !== 'all')
                )
            );
            if (categories.length > 0) {
                return normalizeCategoryList(categories);
            }
        }

        return ['Uncategorized'];
    }

    function normalizeCategoryList(list) {
        const seen = new Set();
        const results = [];
        list.forEach((name) => {
            if (!name || typeof name !== 'string') return;
            const trimmed = name.trim();
            if (trimmed.length === 0) return;
            const normalized = trimmed.toLowerCase();
            if (normalized === 'all') return;
            if (seen.has(normalized)) return;
            seen.add(normalized);
            results.push(trimmed);
        });
        return results.sort((a, b) => a.localeCompare(b, undefined, { sensitivity: 'base' }));
    }

    // Terms management
    function addNewTerm(term = '', definition = '') {
        modalState.termCounter++;
        const isMCQ = (el('#quizModeV2')?.value || 'flashcards') === 'multiple_choice';
        const newTerm = {
            id: modalState.termCounter,
            term: term,
            definition: definition,
            choices: isMCQ ? ['', '', '', ''] : undefined,
            correctIndex: isMCQ ? 0 : undefined
        };

        modalState.terms.push(newTerm);
        renderTerms();

        // Focus on the new term input
        setTimeout(() => {
            const newTermInput = el(`#term-${modalState.termCounter}-term`);
            if (newTermInput) newTermInput.focus();
        }, 100);

        validateCurrentStep();
    }

    function removeTerm(termId) {
        modalState.terms = modalState.terms.filter((term) => term.id !== termId);
        renderTerms();
        validateCurrentStep();
    }

    function duplicateTerm(termId) {
        const term = modalState.terms.find((t) => t.id === termId);
        if (term) {
            addNewTerm(term.term, term.definition);
        }
    }

    function renderTerms() {
        const container = el('#termsContainerV2');
        const emptyState = el('#emptyTermsStateV2');

        if (!container) return;

        if (modalState.terms.length === 0) {
            if (emptyState) {
                emptyState.classList.remove('d-none');
            }
            return;
        }

        if (emptyState) {
            emptyState.classList.add('d-none');
        }

        const termsHtml = modalState.terms.map((term) => createTermCardHtml(term)).join('');
        container.innerHTML = termsHtml;

        // Add event listeners to new term cards
        modalState.terms.forEach((term) => {
            const termInput = el(`#term-${term.id}-term`);
            const defInput = el(`#term-${term.id}-definition`);

            if (termInput) {
                termInput.addEventListener('input', (e) => {
                    updateTermData(term.id, 'term', e.target.value);
                });
            }

            if (defInput) {
                defInput.addEventListener('input', (e) => {
                    updateTermData(term.id, 'definition', e.target.value);
                });
            }
            const isMCQ = (el('#quizModeV2')?.value || 'flashcards') === 'multiple_choice';
            if (isMCQ) {
                for (let i = 0; i < 4; i++) {
                    const choiceInput = el(`#choice-${term.id}-${i}`);
                    if (choiceInput) {
                        choiceInput.addEventListener('input', (e) => {
                            if (!Array.isArray(term.choices)) term.choices = ['', '', '', ''];
                            term.choices[i] = e.target.value;
                        });
                    }
                }
                const radios = document.querySelectorAll(`input[name="correct-${term.id}"]`);
                radios.forEach((r, idx) => {
                    r.addEventListener('change', () => {
                        term.correctIndex = idx;
                    });
                });
            } else {
                // True/False: bind fixed choice selection
                const tfRadios = document.querySelectorAll(`input[name="tf-${term.id}"]`);
                tfRadios.forEach((r) => {
                    r.addEventListener('change', () => {
                        term.tfCorrect = r.id.endsWith('-true');
                    });
                });
            }
        });
    }

    function createTermCardHtml(term) {
        const mode = el('#quizModeV2')?.value || 'flashcards';
        const isMCQ = mode === 'multiple_choice';
        const isTF = mode === 'true_false';
        const choicesHtml = isMCQ
            ? `
            <div class="row g-3 mt-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Option A</label>
                    <div class="input-group">
                        <div class="input-group-text"><input type="radio" name="correct-${term.id}" ${term.correctIndex === 0 ? 'checked' : ''} id="correct-${term.id}-0"></div>
                        <input type="text" class="form-control" id="choice-${term.id}-0" value="${escapeHtml((term.choices || [])[0] || '')}" placeholder="Enter option A...">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Option B</label>
                    <div class="input-group">
                        <div class="input-group-text"><input type="radio" name="correct-${term.id}" ${term.correctIndex === 1 ? 'checked' : ''} id="correct-${term.id}-1"></div>
                        <input type="text" class="form-control" id="choice-${term.id}-1" value="${escapeHtml((term.choices || [])[1] || '')}" placeholder="Enter option B...">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Option C</label>
                    <div class="input-group">
                        <div class="input-group-text"><input type="radio" name="correct-${term.id}" ${term.correctIndex === 2 ? 'checked' : ''} id="correct-${term.id}-2"></div>
                        <input type="text" class="form-control" id="choice-${term.id}-2" value="${escapeHtml((term.choices || [])[2] || '')}" placeholder="Enter option C...">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Option D</label>
                    <div class="input-group">
                        <div class="input-group-text"><input type="radio" name="correct-${term.id}" ${term.correctIndex === 3 ? 'checked' : ''} id="correct-${term.id}-3"></div>
                        <input type="text" class="form-control" id="choice-${term.id}-3" value="${escapeHtml((term.choices || [])[3] || '')}" placeholder="Enter option D...">
                    </div>
                </div>
            </div>`
            : isTF
              ? `
            <div class="row g-3 mt-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Correct Answer</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="tf-${term.id}" id="tf-${term.id}-true" ${term.tfCorrect !== false ? 'checked' : ''}>
                        <label class="btn btn-outline-success" for="tf-${term.id}-true">True</label>
                        <input type="radio" class="btn-check" name="tf-${term.id}" id="tf-${term.id}-false" ${term.tfCorrect === false ? 'checked' : ''}>
                        <label class="btn btn-outline-danger" for="tf-${term.id}-false">False</label>
                    </div>
                </div>
            </div>`
              : '';
        return `
            <div class="term-card-v2" data-term-id="${term.id}">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="drag-handle-v2 me-2">
                            <i class="fas fa-grip-vertical"></i>
                        </div>
                        <div class="term-number-v2">${modalState.terms.findIndex((t) => t.id === term.id) + 1}</div>
                        <span class="ms-2 fw-semibold">Term ${modalState.terms.findIndex((t) => t.id === term.id) + 1}</span>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.PracticeModalV2.duplicateTerm(${term.id})" title="Duplicate">
                            <i class="fas fa-copy"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="window.PracticeModalV2.removeTerm(${term.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">${isMCQ || isTF ? 'Question' : 'Term'}</label>
                            <input type="text" class="form-control" id="term-${term.id}-term" 
                                   value="${escapeHtml(term.term)}" placeholder="${isMCQ || isTF ? 'Enter the question...' : 'Enter the term...'}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">${isMCQ ? 'Correct Answer' : isTF ? 'Explanation (optional)' : 'Definition'}</label>
                            <textarea class="form-control" id="term-${term.id}-definition" rows="2" 
                                      placeholder="${isMCQ ? 'Enter the correct answer...' : isTF ? 'Explain why true/false (optional)...' : 'Enter the definition...'}">${escapeHtml(term.definition)}</textarea>
                        </div>
                    </div>
                    ${choicesHtml}
                </div>
            </div>
        `;
    }

    function updateTermData(termId, field, value) {
        const term = modalState.terms.find((t) => t.id === termId);
        if (term) {
            term[field] = value;
            validateCurrentStep();
        }
    }

    // Character counters and tags
    function updateCharacterCounters() {
        const titleInput = el('#setTitleV2');
        const descInput = el('#setDescriptionV2');
        const titleCounter = el('#titleCounter');
        const descCounter = el('#descCounter');

        if (titleInput && titleCounter) {
            titleCounter.textContent = `${titleInput.value.length}/255`;
        }

        if (descInput && descCounter) {
            descCounter.textContent = `${descInput.value.length}/5000`;
        }
    }

    function updateTagsPreview() {
        const tagsInput = el('#setTagsV2');
        const tagsPreview = el('#tagsPreview');

        if (!tagsInput || !tagsPreview) return;

        const tags = tagsInput.value
            .split(',')
            .map((tag) => tag.trim())
            .filter((tag) => tag.length > 0);

        if (tags.length === 0) {
            tagsPreview.innerHTML = '';
            return;
        }

        const tagsHtml = tags
            .map((tag) => `<span class="tag-badge">${escapeHtml(tag)}</span>`)
            .join('');
        tagsPreview.innerHTML = tagsHtml;
    }

    // Review summary
    function generateReviewSummary() {
        const summaryContainer = el('#reviewSummary');
        if (!summaryContainer) return;

        const title = el('#setTitleV2')?.value || '';
        const description = el('#setDescriptionV2')?.value || '';
        const category = el('#setCategoryV2')?.value || 'Uncategorized';
        const quizMode = el('#quizModeV2')?.value || 'flashcards';
        const tags =
            el('#setTagsV2')
                ?.value.split(',')
                .map((tag) => tag.trim())
                .filter(Boolean) || [];

        const summaryHtml = `
            <div class="review-item">
                <h6 class="fw-bold mb-2"><i class="fas fa-heading me-2"></i>Title</h6>
                <p class="mb-0">${escapeHtml(title)}</p>
            </div>
            ${
                description
                    ? `
            <div class="review-item">
                <h6 class="fw-bold mb-2"><i class="fas fa-align-left me-2"></i>Description</h6>
                <p class="mb-0">${escapeHtml(description)}</p>
            </div>
            `
                    : ''
            }
            <div class="review-item">
                <h6 class="fw-bold mb-2"><i class="fas fa-folder me-2"></i>Category</h6>
                <p class="mb-0">${escapeHtml(category)}</p>
            </div>
            <div class="review-item">
                <h6 class="fw-bold mb-2"><i class="fas fa-gamepad me-2"></i>Quiz Mode</h6>
                <p class="mb-0">${escapeHtml(quizMode.replace('_', ' ').toUpperCase())}</p>
            </div>
            ${
                tags.length > 0
                    ? `
            <div class="review-item">
                <h6 class="fw-bold mb-2"><i class="fas fa-tags me-2"></i>Tags</h6>
                <div>${tags.map((tag) => `<span class="tag-badge">${escapeHtml(tag)}</span>`).join('')}</div>
            </div>
            `
                    : ''
            }
            <div class="review-item">
                <h6 class="fw-bold mb-2"><i class="fas fa-layer-group me-2"></i>Terms</h6>
                <p class="mb-2">${modalState.terms.length} terms added</p>
                <div class="small text-muted">
                    ${modalState.terms
                        .slice(0, 3)
                        .map(
                            (term) =>
                                `<div><strong>${escapeHtml(term.term)}</strong>: ${escapeHtml(term.definition.substring(0, 50))}${term.definition.length > 50 ? '...' : ''}</div>`
                        )
                        .join('')}
                    ${modalState.terms.length > 3 ? `<div class="mt-1"><em>...and ${modalState.terms.length - 3} more terms</em></div>` : ''}
                </div>
            </div>
        `;

        summaryContainer.innerHTML = summaryHtml;
    }

    // Import functionality
    function openImportModal() {
        const importModal = new bootstrap.Modal(el('#importTermsModalV2'));
        importModal.show();
    }

    function processImport() {
        const textarea = el('#importTextAreaV2');
        const separator = el('#importSeparatorV2')?.value || ':';

        if (!textarea || !textarea.value.trim()) {
            showToast({
                title: 'Error',
                text: 'Please enter some text to import',
                icon: 'error'
            });
            return;
        }

        const lines = textarea.value.trim().split('\n');
        const importedTerms = [];

        lines.forEach((line, index) => {
            const trimmedLine = line.trim();
            if (!trimmedLine) return;

            let term, definition;

            if (separator === 'tab') {
                const parts = trimmedLine.split('\t');
                term = parts[0]?.trim() || '';
                definition = parts.slice(1).join('\t').trim() || '';
            } else {
                const separatorIndex = trimmedLine.indexOf(separator);
                if (separatorIndex === -1) {
                    // No separator found, treat as term with empty definition
                    term = trimmedLine;
                    definition = '';
                } else {
                    term = trimmedLine.substring(0, separatorIndex).trim();
                    definition = trimmedLine.substring(separatorIndex + 1).trim();
                }
            }

            if (term) {
                importedTerms.push({ term, definition });
            }
        });

        if (importedTerms.length === 0) {
            showToast({
                title: 'Error',
                text: 'No valid terms found to import',
                icon: 'error'
            });
            return;
        }

        // Add imported terms
        importedTerms.forEach((termData) => {
            addNewTerm(termData.term, termData.definition);
        });

        // Close import modal
        const importModal = bootstrap.Modal.getInstance(el('#importTermsModalV2'));
        if (importModal) {
            importModal.hide();
        }

        // Clear import textarea
        textarea.value = '';

        showToast({
            title: 'Success',
            text: `Imported ${importedTerms.length} terms`,
            icon: 'success'
        });
    }

    // Save functionality
    async function savePracticeSet() {
        debugLog('Saving practice set');

        if (!validateStep3()) {
            showToast({
                title: 'Validation Error',
                text: 'Please complete all required fields',
                icon: 'error'
            });
            return;
        }

        const saveBtn = el('#saveSetBtnV2');
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
        }

        try {
            const setData = {
                title: el('#setTitleV2')?.value?.trim() || '',
                description: el('#setDescriptionV2')?.value?.trim() || '',
                category: el('#setCategoryV2')?.value?.trim() || '',
                quiz_mode: el('#quizModeV2')?.value || 'flashcards',
                tags:
                    el('#setTagsV2')
                        ?.value.split(',')
                        .map((tag) => tag.trim())
                        .filter(Boolean) || [],
                terms: modalState.terms
                    .map((t) => {
                        const mode = el('#quizModeV2')?.value || 'flashcards';
                        const isMCQ = mode === 'multiple_choice';
                        const isTF = mode === 'true_false';
                        const clean = { ...t };
                        if (isMCQ) {
                            const idx = Number.isInteger(clean.correctIndex)
                                ? clean.correctIndex
                                : 0;
                            const choices = Array.isArray(clean.choices)
                                ? clean.choices.map((c) => (c || '').trim())
                                : ['', '', '', ''];
                            const correct = (choices[idx] || clean.definition || '').trim();
                            clean.definition = correct;
                            clean.extra = { choices, correctIndex: idx };
                        } else if (isTF) {
                            const val = clean.tfCorrect === false ? false : true;
                            const explanation = (clean.definition || '').trim();
                            clean.definition = val ? 'True' : 'False';
                            clean.explanation = explanation;
                            clean.extra = { tfCorrect: val, explanation };
                        }
                        return clean;
                    })
                    .filter((term) => term.term.trim() && term.definition.trim())
            };

            if (modalState.isEditing && modalState.editingSetId) {
                setData.id = modalState.editingSetId;
            }

            debugLog('Prepared set data', setData);

            // Use the enhanced API
            const api = window.PracticeSetsSaveAPI;
            if (!api) {
                throw new Error('Practice Sets Save API not available');
            }

            const result = modalState.isEditing
                ? await api.update(setData)
                : await api.create(setData);

            debugLog('Save result', result);

            showToast({
                title: 'Success!',
                text: `Practice set ${modalState.isEditing ? 'updated' : 'created'} successfully`,
                icon: 'success'
            });

            // Refresh practice sets if function is available
            if (typeof window.loadPracticeSets === 'function') {
                await window.loadPracticeSets();
            }

            closeModal();
        } catch (error) {
            debugLog('Save error', error);
            showToast({
                title: 'Save Failed',
                text: error.message || 'An unexpected error occurred',
                icon: 'error'
            });
        } finally {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-2"></i>Save Practice Set';
            }
        }
    }

    // Event listeners setup
    function setupEventListeners() {
        debugLog('Setting up event listeners');

        // Step navigation
        const nextBtn = el('#nextStepBtn');
        const prevBtn = el('#prevStepBtn');
        const saveBtn = el('#saveSetBtnV2');

        if (nextBtn) {
            nextBtn.addEventListener('click', nextStep);
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', prevStep);
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', savePracticeSet);
        }

        // Add term button
        const addTermBtn = el('#addTermBtnV2');
        if (addTermBtn) {
            addTermBtn.addEventListener('click', () => addNewTerm());
        }

        // Import terms button
        const importBtn = el('#importTermsBtn');
        if (importBtn) {
            importBtn.addEventListener('click', openImportModal);
        }

        // Confirm import button
        const confirmImportBtn = el('#confirmImportBtnV2');
        if (confirmImportBtn) {
            confirmImportBtn.addEventListener('click', processImport);
        }

        const modalElement = el('#practiceSetModalV2');
        if (modalElement) {
            modalElement.addEventListener('shown.bs.modal', handleModalShown);
            modalElement.addEventListener('hidden.bs.modal', handleModalHidden);
            modalElement.addEventListener('shown.bs.modal', async () => {
                await populateCategories();
            });
        }

        // Form field listeners
        const titleInput = el('#setTitleV2');
        const descInput = el('#setDescriptionV2');
        const tagsInput = el('#setTagsV2');
        if (titleInput) {
            titleInput.addEventListener('input', () => {
                updateCharacterCounters();
                validateCurrentStep();
            });
        }

        if (descInput) {
            descInput.addEventListener('input', updateCharacterCounters);
        }

        if (tagsInput) {
            tagsInput.addEventListener('input', updateTagsPreview);
        }

        try {
            window.addEventListener('practice-categories-changed', async () => {
                await populateCategories();
            });
        } catch (_) {}

        // Time limit controls
        const timeLimitRadios = els('input[name="timeLimitTypeV2"]');
        timeLimitRadios.forEach((radio) => {
            radio.addEventListener('change', handleTimeLimitTypeInput);
        });

        const timeValueInput = el('#timeValueV2');
        if (timeValueInput) {
            timeValueInput.addEventListener('input', handleTimeValueInput);
        }

        const timeUnitSelect = el('#timeUnitV2');
        if (timeUnitSelect) {
            timeUnitSelect.addEventListener('change', handleTimeUnitChange);
        }

        const showTimerInput = el('#showTimerV2');
        if (showTimerInput) {
            showTimerInput.addEventListener('change', handleShowTimerChange);
        }

        // Quiz option buttons
        Object.keys(QUIZ_OPTION_DEFAULTS).forEach((id) => {
            const checkbox = el(`#${id}`);
            if (checkbox) {
                checkbox.addEventListener('change', handleQuizOptionToggle);
            }
        });

        // Import preview
        const importTextArea = el('#importTextAreaV2');
        const importSeparator = el('#importSeparatorV2');

        if (importTextArea) {
            importTextArea.addEventListener('input', updateImportPreview);
        }

        if (importSeparator) {
            importSeparator.addEventListener('change', updateImportPreview);
        }
    }

    function updateImportPreview() {
        const textarea = el('#importTextAreaV2');
        const separator = el('#importSeparatorV2')?.value || ':';
        const preview = el('#importPreviewV2');

        if (!textarea || !preview) return;

        const text = textarea.value.trim();
        if (!text) {
            preview.innerHTML = '<small class="text-muted">Enter text above to see preview</small>';
            return;
        }

        const lines = text.split('\n').slice(0, 3); // Show first 3 lines
        const previewHtml = lines
            .map((line) => {
                const trimmedLine = line.trim();
                if (!trimmedLine) return '';

                let term, definition;

                if (separator === 'tab') {
                    const parts = trimmedLine.split('\t');
                    term = parts[0]?.trim() || '';
                    definition = parts.slice(1).join('\t').trim() || '';
                } else {
                    const separatorIndex = trimmedLine.indexOf(separator);
                    if (separatorIndex === -1) {
                        term = trimmedLine;
                        definition = '';
                    } else {
                        term = trimmedLine.substring(0, separatorIndex).trim();
                        definition = trimmedLine.substring(separatorIndex + 1).trim();
                    }
                }

                return `<div class="small"><strong>${escapeHtml(term)}</strong>${definition ? ': ' + escapeHtml(definition.substring(0, 30)) + (definition.length > 30 ? '...' : '') : ''}</div>`;
            })
            .filter(Boolean)
            .join('');

        preview.innerHTML = previewHtml || '<small class="text-muted">No valid terms found</small>';
    }

    // Public API
    const PracticeModalV2 = {
        open: openModal,
        close: closeModal,
        addTerm: addNewTerm,
        removeTerm: removeTerm,
        duplicateTerm: duplicateTerm,
        _debug: {
            state: modalState,
            debugLog: debugLog
        }
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupEventListeners);
    } else {
        setupEventListeners();
    }

    // Export to global scope
    global.PracticeModalV2 = PracticeModalV2;

    debugLog('Practice Modal V2 initialized');
})(typeof window !== 'undefined' ? window : globalThis);
