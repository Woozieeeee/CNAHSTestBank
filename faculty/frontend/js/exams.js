/**
 * Faculty Exams Management - Complete Functional Version
 * Full CRUD operations with enhanced modal integration
 */

(function () {
    'use strict';

    // Prevent duplicate initialization
    if (window.examsInitialized) {
        console.log('[Exams] Already initialized, skipping...');
        return;
    }

    const EDITED_EXAMS_KEY = 'exam-edited-ids';
    const DUPLICATE_OF_KEY_PREFIX = 'exam-duplicate-of:';

    function getEditedExamIds() {
        try {
            const raw = localStorage.getItem(EDITED_EXAMS_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) {
            return [];
        }
    }

    function markExamEdited(examId) {
        if (!examId) return;
        try {
            const list = getEditedExamIds();
            const idStr = String(examId);
            if (list.indexOf(idStr) === -1) {
                list.push(idStr);
                localStorage.setItem(EDITED_EXAMS_KEY, JSON.stringify(list));
            }
        } catch (_) {}
    }

    function getEditDraftSummary() {
        const prefix = 'exam-edit-steps-draft:';
        const index = {};
        let count = 0;

        try {
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (!key || key.indexOf(prefix) !== 0) continue;
                const raw = localStorage.getItem(key);
                if (!raw) continue;
                try {
                    const draft = JSON.parse(raw);
                    const idStr =
                        draft && draft.examId !== undefined && draft.examId !== null
                            ? String(draft.examId)
                            : key.substring(prefix.length);
                    if (idStr) {
                        if (!index[idStr]) {
                            index[idStr] = true;
                            count++;
                        }
                    }
                } catch (_) {}
            }

            const legacyRaw = localStorage.getItem('exam-edit-steps-draft');
            if (legacyRaw) {
                try {
                    const legacyDraft = JSON.parse(legacyRaw);
                    if (
                        legacyDraft &&
                        legacyDraft.examId !== undefined &&
                        legacyDraft.examId !== null
                    ) {
                        const idStr = String(legacyDraft.examId);
                        if (!index[idStr]) {
                            index[idStr] = true;
                            count++;
                        }
                    }
                } catch (_) {}
            }
        } catch (_) {}

        return { index, count };
    }

    function getLocalEditDrafts() {
        const prefix = 'exam-edit-steps-draft:';
        const drafts = [];
        const processedIds = {};

        try {
            // 1. Prefix-based drafts
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (!key || key.indexOf(prefix) !== 0) continue;
                
                const raw = localStorage.getItem(key);
                if (!raw) continue;
                
                try {
                    const draft = JSON.parse(raw);
                    // Determine ID
                    let idStr = null;
                    if (draft && draft.examId !== undefined && draft.examId !== null) {
                        idStr = String(draft.examId);
                    } else {
                        idStr = key.substring(prefix.length);
                    }

                    if (idStr && !processedIds[idStr]) {
                        processedIds[idStr] = true;
                        
                        const title = (draft.step1 && draft.step1.title) || 'Untitled Draft';
                        const lastUpdated = draft.lastUpdated || new Date().toISOString();
                        
                        drafts.push({
                            id: idStr,
                            title: title,
                            lastUpdated: lastUpdated,
                            originalKey: key
                        });
                    }
                } catch (e) {
                    console.error('Error parsing draft:', key, e);
                }
            }
            
            // 2. Legacy draft
            const legacyRaw = localStorage.getItem('exam-edit-steps-draft');
            if (legacyRaw) {
                 try {
                    const legacyDraft = JSON.parse(legacyRaw);
                    const idStr = legacyDraft && legacyDraft.examId ? String(legacyDraft.examId) : null;
                    
                    if (idStr && !processedIds[idStr]) {
                        processedIds[idStr] = true;
                         drafts.push({
                            id: idStr,
                            title: (legacyDraft.step1 && legacyDraft.step1.title) || 'Untitled Draft',
                            lastUpdated: legacyDraft.lastUpdated || new Date().toISOString(),
                            originalKey: 'exam-edit-steps-draft'
                        });
                    }
                 } catch(e) {
                     console.error('Error parsing legacy draft:', e);
                 }
            }
        } catch (e) {
            console.error('Error in getLocalEditDrafts:', e);
        }
        
        // Sort by last updated desc
        return drafts.sort((a, b) => {
            const dateA = new Date(a.lastUpdated);
            const dateB = new Date(b.lastUpdated);
            return dateB - dateA;
        });
    }

    // Date parsing helper
    function parseDate(dateStr) {
        if (!dateStr) return null;
        // Handle "0000-00-00 00:00:00" explicitly
        if (String(dateStr).startsWith('0000-00-00')) return null;

        try {
            // Replace space with T for ISO format compatibility (Safari fix)
            const safeDateStr = String(dateStr).replace(' ', 'T');
            const d = new Date(safeDateStr);
            if (isNaN(d.getTime())) return null;
            if (d.getFullYear() <= 1970) return null; // Treat epoch as invalid/null
            return d;
        } catch (_) {
            return null;
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function capitalizeFirstLetter(string) {
        if (!string) return '';
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    // Check if exam is expired
    function isExamExpired(exam) {
        if (!exam) return false;
        const now = new Date();

        // Try end_time first
        const et = parseDate(exam.end_time);
        if (et) {
            return et < now;
        }

        // Fallback to start_time + duration
        if (exam.start_time && exam.duration) {
            const st = parseDate(exam.start_time);
            if (st) {
                const duration = Number(exam.duration || 0);
                if (duration > 0) {
                    const calculatedEnd = new Date(st.getTime() + duration * 60000);
                    return calculatedEnd < now;
                }
            }
        }

        return false;
    }

    // Archive all expired exams
    async function archiveExpiredExams() {
        const expiredExams = CONFIG.examsData
            ? CONFIG.examsData.filter((exam) => {
                  const status = String(exam.status || '').toLowerCase();
                  return status === 'completed' && isExamExpired(exam);
              })
            : [];

        if (expiredExams.length === 0) {
            Swal.fire('Info', 'No expired exams found to archive.', 'info');
            return;
        }

        const result = await Swal.fire({
            title: 'Archive Expired Exams?',
            text: `This will archive ${expiredExams.length} expired exam(s). This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: `Yes, archive ${expiredExams.length} expired exam(s)`,
            cancelButtonText: 'Cancel'
        });

        if (result.isConfirmed) {
            try {
                let archivedCount = 0;
                let errors = [];

                // Archive each expired exam
                for (const exam of expiredExams) {
                    try {
                        const response = await fetch(CONFIG.apiEndpoint, {
                            method: 'PATCH',
                            credentials: 'include',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json'
                            },
                            body: JSON.stringify({ id: exam.id, action: 'archive' }),
                            cache: 'no-store'
                        });

                        let data = null;
                        const ct = (response.headers.get('content-type') || '').toLowerCase();
                        if (ct.includes('application/json')) {
                            try {
                                data = await response.json();
                            } catch (_) {
                                data = null;
                            }
                        } else {
                            const text = await response.text();
                            try {
                                data = JSON.parse(text);
                            } catch (_) {
                                data = null;
                            }
                        }

                        if (
                            response.ok &&
                            data &&
                            (data.success === undefined ? true : !!data.success)
                        ) {
                            archivedCount++;
                        } else {
                            errors.push(
                                `${exam.title}: ${(data && (data.message || data.error)) || 'Unknown error'}`
                            );
                        }
                    } catch (error) {
                        errors.push(`${exam.title}: ${error.message}`);
                    }
                }

                if (errors.length > 0) {
                    Swal.fire(
                        'Partial Success',
                        `Archived ${archivedCount} of ${expiredExams.length} expired exams.\n\nErrors:\n${errors.join('\n')}`,
                        'warning'
                    );
                } else {
                    Swal.fire(
                        'Success!',
                        `Successfully archived ${archivedCount} expired exam(s).`,
                        'success'
                    );
                }

                loadExams(); // Reload exams
                loadStats(); // Reload stats
            } catch (error) {
                Swal.fire('Error', 'Error archiving expired exams: ' + error.message, 'error');
            }
        }
    }


    window.examsInitialized = true;

    const CONFIG = {
        apiEndpoint: '/NewFolder/faculty/backend/api/exams.php',
        currentPage: 1,
        perPage: 10,
        totalPages: 1,
        currentExamId: null,
        currentDifficulty: '', // Track current difficulty tab - empty string means 'all'
        filters: {
            status: 'active', // Show only active exams by default
            exclude_status: '',
            search: '',
            sort: 'date-desc',
            difficulty: '', // Add difficulty filter
            exam_type: 'multiple_choice' // Default to multiple choice
        }
    };

    let examTypes = [];
    let silentRefreshMode = false;
    let isLoadingExams = false;
    let isLoadingStats = false;
    let silentRefreshIntervalId = null;
    let sessionExpired = false;

    function handleUnauthorized(message) {
        if (sessionExpired) return;
        sessionExpired = true;
        try {
            if (silentRefreshIntervalId) {
                clearInterval(silentRefreshIntervalId);
                silentRefreshIntervalId = null;
            }
        } catch (_) {}

        try {
            if (
                window.FacultySessionTimeout &&
                typeof window.FacultySessionTimeout.forceTimeout === 'function'
            ) {
                window.FacultySessionTimeout.forceTimeout();
                return;
            }
        } catch (_) {}

        Swal.fire({
            icon: 'warning',
            title: 'Session timed out',
            text:
                message ||
                'Your session has expired due to inactivity. Please log in again to continue.',
            confirmButtonText: 'Login again'
        }).then(() => {
            window.location.href = '/NewFolder/auth/login.php?expired=1';
        });
    }

    // Initialize assigned subject cache for shared exams
    function initAssignedSubjectCache() {
        const facultyId =
            document.getElementById('faculty-context')?.dataset?.facultyId || 'unknown';
        const cacheKey = `faculty_subjects:${facultyId}`;
        try {
            const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
            if (
                cached &&
                Array.isArray(cached.items) &&
                cached.items.length > 0 &&
                Date.now() - (cached.timestamp || 0) < 60 * 60 * 1000
            ) {
                if (cached.items.length === 1) {
                    const c = cached.items[0];
                    window.assignedSubjectName = c.course_name || c.course_code || '';
                }
            }
        } catch (_) {}
        $.ajax({
            url: '/NewFolder/faculty/backend/api/my_courses.php',
            method: 'GET',
            dataType: 'json',
            xhrFields: { withCredentials: true },
            success: function (resp) {
                const items = (resp && resp.items) || [];
                if (items.length === 1) {
                    window.assignedSubjectName = items[0].course_name || items[0].course_code || '';
                }
                try {
                    localStorage.setItem(
                        cacheKey,
                        JSON.stringify({ items: items, timestamp: Date.now() })
                    );
                } catch (_) {}
            }
        });
    }

    function refreshExamsSilently() {
        if (silentRefreshMode) return;
        if (document.querySelector('.modal.show')) return;
        silentRefreshMode = true;
        Promise.all([loadExams(), loadStats()]).finally(function () {
            silentRefreshMode = false;
        });
    }

    $(document).ready(function () {
        console.log('[Exams] Document ready, initializing...');

        initAssignedSubjectCache();

        // Check for section_id deep link
        const urlParams = new URLSearchParams(window.location.search);
        const sectionId = urlParams.get('section_id');
        if (sectionId) {
            CONFIG.filters.section_id = sectionId;
        }

        initComponents();

        // Load data in sequence to prevent session race conditions
        async function loadInitialData() {
            await loadExamTypes();
            await Promise.all([
                loadExams(),
                loadStats()
            ]);
        }
        loadInitialData();

        setupEventListeners();

        document.addEventListener('exam:updated', function (e) {
            if (e && e.detail && e.detail.examId) {
                markExamEdited(e.detail.examId);
            }
            loadExams();
            loadStats();
        });

        document.addEventListener('exam-draft-changed', function () {
            refreshExamsSilently();
        });

        silentRefreshIntervalId = setInterval(function () {
            if (document.hidden) return;
            refreshExamsSilently();
        }, 15000);
    });

    function initComponents() {
        // Initialize Select2 - prevent duplicate initialization
        if ($.fn && $.fn.select2) {
            $('.select2').each(function () {
                if (!$(this).data('select2')) {
                    $(this).select2({
                        theme: 'bootstrap-5',
                        width: '100%'
                    });
                }
            });
        }

        // Initialize Date Range Picker
        $('#filter-date-range').daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear',
                format: 'YYYY-MM-DD'
            }
        });

        $('#filter-date-range').on('apply.daterangepicker', function (ev, picker) {
            $(this).val(
                picker.startDate.format('YYYY-MM-DD') + ' to ' + picker.endDate.format('YYYY-MM-DD')
            );
        });

        $('#filter-date-range').on('cancel.daterangepicker', function () {
            $(this).val('');
        });

        // Initialize Exam Date Picker
        $('#exam-date').daterangepicker({
            singleDatePicker: true,
            timePicker: true,
            timePicker24Hour: true,
            timePickerIncrement: 15,
            locale: {
                format: 'YYYY-MM-DD HH:mm'
            },
            minDate: moment()
        });
    }

    function setupEventListeners() {
        // Difficulty tabs
        $('#difficultyTabs [data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            const difficulty = $(e.target).data('difficulty');
            const previousDifficulty = CONFIG.currentDifficulty;
            CONFIG.currentDifficulty = difficulty;
            CONFIG.filters.difficulty = difficulty;

            const wasArchived = previousDifficulty === 'archived';
            const isArchived = difficulty === 'archived';

            // Set status filter for archived tab
            if (isArchived) {
                CONFIG.filters.status = 'archived'; // fetch archived + expired from backend
                CONFIG.filters.exclude_status = '';

                // Enable shared subject view for archived tab
                if (window.assignedSubjectName) {
                    CONFIG.filters.share_subject = window.assignedSubjectName;
                }
            } else if (difficulty === 'draft') {
                CONFIG.filters.status = 'draft';
                CONFIG.filters.exclude_status = '';
                CONFIG.filters.share_subject = '';
            } else {
                // For other tabs, show only active exams as requested
                CONFIG.filters.status = 'active';
                CONFIG.filters.exclude_status = '';

                // Disable shared subject view for other tabs
                CONFIG.filters.share_subject = '';
            }

            // Optimization: If switching between difficulty levels within the same status group (Active),
            // we can just re-render client-side if data is already loaded.
            // If switching between Active/Archived/Draft, we must fetch new data.
            const previousStatus = wasArchived
                ? 'archived'
                : previousDifficulty === 'draft'
                  ? 'draft'
                  : 'active';
            const currentStatus = CONFIG.filters.status;

            if (previousStatus !== currentStatus || !CONFIG.examsData) {
                CONFIG.currentPage = 1;
                loadExams(true);
            } else {
                // Client-side filtering for instant tab switch
                renderExams(CONFIG.examsData);
            }
        });

        // Search
        let searchTimeout;
        $('#search-exams').on('keyup', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                CONFIG.filters.search = $(this).val();
                CONFIG.currentPage = 1;
                loadExams();
            }, 500);
        });

        // Filters
        $('#filter-status, #filter-sort').on('change', function () {
            CONFIG.filters.status = $('#filter-status').val();
            CONFIG.filters.sort = $('#filter-sort').val();
            CONFIG.currentPage = 1;
            loadExams();
        });

        $('#filter-exam-type').on('change', function () {
            CONFIG.filters.exam_type = $(this).val();
            CONFIG.currentPage = 1;
            loadExams();
        });

        // Clear filters
        $('#clear-filters').on('click', function () {
            $('#filter-status, #filter-sort').val('').trigger('change');
            $('#filter-date-range').val('');
            $('#search-exams').val('');
            // Reset filters but maintain status based on current tab
            CONFIG.filters = {
                status: CONFIG.currentDifficulty === 'archived' ? 'archived' : 'active', // fetch archived+expired for archived tab
                search: '',
                sort: 'date-desc',
                difficulty: CONFIG.currentDifficulty,
                exam_type: 'multiple_choice' // Keep exam type locked to multiple choice
            };
            CONFIG.currentPage = 1;
            loadExams();
        });

        // Modal reset
        $('#modal-create-exam').on('hidden.bs.modal', function () {
            $('#create-exam-form')[0].reset();
            $('#create-exam-form').removeData('exam-id');
        });

        // Global event delegation for action buttons
        $(document).on('click', '.edit-exam', function (e) {
            e.preventDefault();
            e.stopPropagation(); // Stop propagation
            const examId = $(this).data('id');
            console.log('[Exams] Edit click detected for ID:', examId);
            editExam(examId);
        });

        $(document).on('click', '.view-exam', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const examId = $(this).data('id');
            viewExam(examId);
        });
    }

    async function loadExams(forceSpinner = false) {
        if (isLoadingExams) return;
        isLoadingExams = true;
        try {
            console.log('[Exams] Loading exams with filters:', CONFIG.filters);
            console.log('[Exams] Current difficulty:', CONFIG.currentDifficulty);

            // Show loading state immediately in the active tab
            const difficulty = CONFIG.currentDifficulty;
            const tbodyId = difficulty ? `${difficulty}-exams-table-body` : 'all-exams-table-body';
            const tbody = $(`#${tbodyId}`);
            const showDifficultyColumn = !difficulty || difficulty === 'archived';
            const colspan = showDifficultyColumn ? '8' : '7';

            if ((forceSpinner || !silentRefreshMode) && tbody.length) {
                tbody.html(`
                    <tr>
                        <td colspan="${colspan}" class="text-center py-5">
                            <div class="spinner-border text-primary mb-2" role="status" style="width: 3rem; height: 3rem;">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted fw-medium">Loading exams...</p>
                        </td>
                    </tr>
                `);
            }

            // Create params excluding difficulty so we fetch all difficulties for client-side filtering
            const fetchFilters = { ...CONFIG.filters };
            // delete fetchFilters.difficulty; // Allow difficulty to be passed to backend

            // If viewing drafts, remove difficulty filter as drafts might not have difficulty set
            if (CONFIG.currentDifficulty === 'draft') {
                delete fetchFilters.difficulty;
            }

            const params = new URLSearchParams({
                page: CONFIG.currentPage,
                ...fetchFilters,
                per_page: CONFIG.perPage || undefined,
                mode: 'list'
            });

            const response = await fetch(`${CONFIG.apiEndpoint}?${params}`, {
                credentials: 'include',
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            let data = null;
            const ct = (response.headers.get('content-type') || '').toLowerCase();
            if (ct.includes('application/json')) {
                try {
                    data = await response.json();
                } catch (_) {
                    data = null;
                }
            } else {
                const text = await response.text();
                try {
                    data = JSON.parse(text);
                } catch (_) {
                    data = null;
                }
            }

            if (response.ok && data && (data.success === undefined ? true : !!data.success)) {
                // Pre-process exams to determine expiration status
                const now = new Date();
                const processedExams = (data.exams || []).map((exam) => {
                    let isExpired = false;
                    try {
                        let validEndTime = false;
                        if (exam.end_time) {
                            const et = new Date(exam.end_time);
                            // Check for valid date and not epoch start (handle 0000-00-00 cases)
                            if (!isNaN(et.getTime()) && et.getFullYear() > 1970) {
                                if (et < now) isExpired = true;
                                validEndTime = true;
                            }
                        }

                        // Fallback to duration if end_time is missing or invalid
                        if (!validEndTime && exam.start_time && exam.duration) {
                            const st = new Date(exam.start_time);
                            if (!isNaN(st.getTime())) {
                                const et = new Date(
                                    st.getTime() + Number(exam.duration || 0) * 60000
                                );
                                if (!isNaN(et.getTime()) && et < now) isExpired = true;
                            }
                        }
                    } catch (_) {}
                    return { ...exam, expired: isExpired };
                });

                CONFIG.examsData = processedExams;
                renderExams(processedExams);
                renderToolbarPagination(data.pagination);
            } else {
                const msg = (data && (data.message || data.error)) || 'Failed to load exams';
                if (response.status === 401 || /unauthorized/i.test(String(msg))) {
                    handleUnauthorized(msg);
                } else {
                    showError(msg);
                }
            }
        } catch (error) {
            console.error('[Exams] Load error:', error);
            showError('Error loading exams');
        } finally {
            isLoadingExams = false;
        }
    }

    async function loadExamTypes() {
        const $examTypeSelect = $('#filter-exam-type');
        const $helpText = $('#filter-exam-type-help');

        if ($examTypeSelect.length === 0) return;

        // Define exam types
        examTypes = [
            {
                id: 'multiple_choice',
                name: 'Multiple Choice',
                description: 'Standard multiple choice questions'
            },
            { id: 'essay', name: 'Essay', description: 'Open-ended essay questions' },
            { id: 'mixed', name: 'Mixed', description: 'Combination of question types' },
            { id: 'true_false', name: 'True/False', description: 'True or false questions' },
            { id: 'fill_blank', name: 'Fill in the Blank', description: 'Completion questions' }
        ];

        try {
            console.log('[Exams] Loading exam types...');

            // Lock to multiple choice by default
            const defaultType = examTypes.find((type) => type.id === 'multiple_choice');

            if (defaultType) {
                $examTypeSelect.html(
                    `<option value="${defaultType.id}" selected>${defaultType.name}</option>`
                );
                $examTypeSelect.val(defaultType.id);
                $examTypeSelect.prop('disabled', true);

                console.log('[Exams] Exam type locked to:', defaultType);

                if ($helpText.length) {
                    $helpText.text('Exam format locked to Multiple Choice.');
                }

                CONFIG.filters.exam_type = defaultType.id;
            }

            CONFIG.currentPage = 1;
        } catch (error) {
            console.error('[Exams] Failed to load exam types:', error);
            $examTypeSelect.html(
                '<option value="multiple_choice" selected>Multiple Choice</option>'
            );
            if ($helpText.length) {
                $helpText.text('Exam format locked to Multiple Choice.');
            }
            CONFIG.filters.exam_type = 'multiple_choice';
        }
    }

    async function loadStats() {
        if (isLoadingStats) return;
        isLoadingStats = true;
        try {
            const response = await fetch(`${CONFIG.apiEndpoint}?mode=stats`, {
                credentials: 'include',
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            let data = null;
            const ct = (response.headers.get('content-type') || '').toLowerCase();
            if (ct.includes('application/json')) {
                try {
                    data = await response.json();
                } catch (_) {
                    data = null;
                }
            } else {
                const text = await response.text();
                try {
                    data = JSON.parse(text);
                } catch (_) {
                    data = null;
                }
            }

            if (response.status === 401) {
                const msg =
                    (data && (data.message || data.error)) ||
                    'Your session has expired. Please log in again.';
                handleUnauthorized(msg);
            } else if (response.ok && data && data.stats) {
                console.log('[Exams] Stats received:', data.stats);
                const archived = data.stats.archived || 0;
                const completed = data.stats.completed || 0;
                const active = data.stats.active || 0;
                const draftFromServer = data.stats.draft || 0;
                const expired = data.stats.expired || 0;
                const total = data.stats.total || 0;

                let localDraftCount = 0;
                try {
                    const modalDraft = localStorage.getItem('exam-modal-draft');
                    if (modalDraft) {
                        localDraftCount++;
                    }
                    
                    const editSummary = getEditDraftSummary();
                    const serverDraftIds = (data.stats.draft_ids || []).map(String);
                    
                    // Deduplicate: only count local edit drafts if they are NOT already counted by the server
                    Object.keys(editSummary.index).forEach(id => {
                        if (!serverDraftIds.includes(String(id))) {
                            localDraftCount++;
                        }
                    });
                } catch (_) {}

                const totalDraftCount = draftFromServer + localDraftCount;

                $('#active-exams-count').text(active);
                $('#draft-exams-count').text(totalDraftCount);
                $('#completed-exams-count').text(completed); // Show all completed, including expired
                $('#total-exams-count').text(total);

                // Update tab badges with real counts from DB
                $('#all-count').text(active); // All active exams
                $('#easy-count').text(data.stats.easy || 0);
                $('#medium-count').text(data.stats.medium || 0);
                $('#hard-count').text(data.stats.hard || 0);
                $('#expert-count').text(data.stats.expert || 0);
                $('#draft-count').text(totalDraftCount); // Drafts count
                $('#archived-count').text(archived); // Archived count

                $('#active-exams-detail').html(
                    `<i class="fas fa-check-circle text-success me-1"></i>${active} currently running`
                );
                $('#draft-exams-detail').html(
                    `<i class="fas fa-edit text-warning me-1"></i>${totalDraftCount} in progress`
                );
                $('#completed-exams-detail').html(
                    `<i class="fas fa-calendar-check text-info me-1"></i>${completed} finished (${expired} expired)`
                );
                $('#total-exams-detail').html(
                    `<i class="fas fa-file-alt text-primary me-1"></i>${total} total`
                );
            }
        } catch (error) {
            console.error('[Exams] Stats error:', error);
        } finally {
            isLoadingStats = false;
        }
    }

    function renderExams(exams) {
        console.log('[Exams] Rendering exams:', exams?.length || 0, 'total exams');
        console.log('[Exams] Current difficulty filter:', CONFIG.currentDifficulty);

        // Filter exams by exam type and archived status
        let filteredExams = exams;
        if (CONFIG.filters.exam_type && exams) {
            filteredExams = exams.filter((exam) => {
                // For now, assume all exams are multiple choice since that's what the filter is locked to
                // In the future, this should check exam.exam_type when that field is available
                return CONFIG.filters.exam_type === 'multiple_choice';
            });
        }

        // Deduplicate: If in Drafts tab, exclude server exams that have local edit drafts
        // (These will be rendered as "Unsaved Edit Draft" rows at the top)
        if (CONFIG.currentDifficulty === 'draft' && filteredExams) {
            try {
                const editDrafts = getLocalEditDrafts();
                const editDraftIds = editDrafts.map(d => String(d.id));
                filteredExams = filteredExams.filter(e => !editDraftIds.includes(String(e.id)));
            } catch (e) {
                console.error('Error deduplicating drafts:', e);
            }
        }

        // Calculate counts before filtering for display (robust for missing fields)
        const currentTime = new Date();
        const hasStatus =
            Array.isArray(exams) && exams.some((e) => e && typeof e.status !== 'undefined');
        const hasDifficulty =
            Array.isArray(exams) &&
            exams.some((e) => e && typeof e.difficulty_level !== 'undefined');
        const NON_ARCHIVED_STATUSES = ['active', 'running', 'scheduled', 'draft', 'completed', ''];
        const isNonArchived = (e) =>
            (!hasStatus || NON_ARCHIVED_STATUSES.includes((e.status || '').toLowerCase())) &&
            !e.expired;
        const counts = {
            all: exams ? exams.filter(isNonArchived).length : 0,
            easy: hasDifficulty
                ? exams.filter((e) => e.difficulty_level === 'easy' && isNonArchived(e)).length
                : 0,
            medium: hasDifficulty
                ? exams.filter((e) => e.difficulty_level === 'medium' && isNonArchived(e)).length
                : 0,
            hard: hasDifficulty
                ? exams.filter((e) => e.difficulty_level === 'hard' && isNonArchived(e)).length
                : 0,
            expert: hasDifficulty
                ? exams.filter((e) => e.difficulty_level === 'expert' && isNonArchived(e)).length
                : 0,
            draft: hasStatus
                ? exams.filter((e) => (e.status || '').toLowerCase() === 'draft').length
                : 0,
            archived: hasStatus
                ? exams.filter((e) => (e.status || '').toLowerCase() === 'archived').length
                : 0,
            expired: hasStatus ? exams.filter((e) => e.expired).length : 0
        };

        console.log('[Exams] Counts calculated:', counts);
        console.log('[Exams] Total exams:', exams?.length || 0);
        console.log('[Exams] Archived exams:', counts.archived);

        // Handle archived tab - show archived and expired (completed past end time)
        if (CONFIG.currentDifficulty === 'archived') {
            const now = new Date();
            filteredExams = filteredExams.filter((exam) => {
                const status = String(exam.status || '').toLowerCase();
                if (status === 'draft') return false; // Don't treat draft as archived
                if (status === 'archived') return true;
                // If it's expired, it belongs in archived regardless of status (unless explicitly active and valid)
                // But typically archived tab catches everything "old"
                if (exam.expired) return true;

                // Also show completed exams that are expired (redundant check but safe)
                if (status === 'completed') {
                    let endT = null;
                    if (exam.end_time) {
                        const dt = new Date(exam.end_time);
                        if (!isNaN(dt.getTime())) endT = dt;
                    }
                    if (!endT && exam.start_time && exam.duration) {
                        const st = new Date(exam.start_time);
                        if (!isNaN(st.getTime())) {
                            const dt = new Date(st.getTime() + Number(exam.duration || 0) * 60000);
                            if (!isNaN(dt.getTime())) endT = dt;
                        }
                    }
                    if (endT && endT < now) return true;
                }
                return false;
            });
            console.log('[Exams] Archived tab - filtered exams:', filteredExams.length);
        } else if (CONFIG.currentDifficulty === 'draft') {
            // Drafts tab: Show all unfinished exams (draft, scheduled, etc.)
            const UNFINISHED_STATUSES = ['draft', 'scheduled', 'running', 'paused'];
            filteredExams = filteredExams.filter((exam) => {
                const status = String(exam.status || '').toLowerCase();
                return UNFINISHED_STATUSES.includes(status) && !exam.expired;
            });
            console.log('[Exams] Drafts tab - filtered exams:', filteredExams.length);
        } else if (CONFIG.currentDifficulty) {
            // For difficulty tabs, show non-archived exams with that difficulty (if difficulty exists)
            filteredExams = hasDifficulty
                ? filteredExams.filter(
                      (exam) =>
                          isNonArchived(exam) && exam.difficulty_level === CONFIG.currentDifficulty
                  )
                : filteredExams.filter(isNonArchived);
            console.log(
                '[Exams] Difficulty tab',
                CONFIG.currentDifficulty,
                '- filtered exams (non-archived):',
                filteredExams.length
            );
        } else {
            // For 'all' tab, show all non-archived exams (or all exams if status missing)
            filteredExams = filteredExams.filter(isNonArchived);
            console.log('[Exams] All tab - filtered exams (non-archived):', filteredExams.length);
        }

        // Determine which table to populate based on current difficulty
        const difficulty = CONFIG.currentDifficulty;
        const showDifficultyColumn = false;
        const tbodyId = difficulty ? `${difficulty}-exams-table-body` : 'all-exams-table-body';
        const tbody = $(`#${tbodyId}`);
        const colspan = '6';

        // Check for local creation draft
        let localDraftRow = '';
        if (difficulty === 'draft') {
            const localDraft = localStorage.getItem('exam-modal-draft');
            if (localDraft) {
                try {
                    const draftData = JSON.parse(localDraft);
                    const lastModified = draftData.lastUpdated && typeof moment !== 'undefined'
                        ? moment(draftData.lastUpdated).format('MMM D, YYYY h:mm A')
                        : (draftData.lastUpdated || 'Recently');
                    const title =
                        draftData.step1 && draftData.step1.title
                            ? draftData.step1.title
                            : 'Untitled Exam';

                    localDraftRow += `
                        <tr>
                            <td>
                                <strong>${escapeHtml(title)}</strong>
                                <div class="small text-muted mt-1"><i class="fas fa-pencil-alt me-1"></i>Unsaved Local Creation</div>
                            </td>
                            <td><span class="badge bg-secondary">--</span></td>
                            <td><span class="text-muted small">${lastModified}</span></td>
                            <td>--</td>
                            <td><span class="badge bg-warning text-dark">Draft</span></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary resume-local-draft-btn" title="Resume Draft">
                                        <i class="fas fa-play"></i>
                                    </button>
                                    <button class="btn btn-outline-danger discard-local-draft-btn" title="Discard Draft">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                } catch (e) {
                    console.error('Error parsing local draft:', e);
                }
            }

            // Edit Drafts
            const editDrafts = getLocalEditDrafts();
            console.log('[renderExams] Found local edit drafts:', editDrafts.length);

            editDrafts.forEach(draft => {
                 let lastModified = 'Recently';
                 try {
                      lastModified = draft.lastUpdated && typeof moment !== 'undefined'
                         ? moment(draft.lastUpdated).format('MMM D, YYYY h:mm A')
                         : (draft.lastUpdated || 'Recently');
                 } catch(e) {
                     console.error('Error formatting date:', e);
                 }
                
                 localDraftRow += `
                        <tr class="local-edit-draft-row" data-draft-key="${escapeHtml(draft.originalKey)}">
                            <td>
                                <strong>${escapeHtml(draft.title)}</strong>
                                <div class="small text-muted mt-1"><i class="fas fa-edit me-1"></i>Unsaved Edit Draft</div>
                            </td>
                            <td><span class="badge bg-secondary">--</span></td>
                            <td><span class="text-muted small">${lastModified}</span></td>
                            <td>--</td>
                            <td><span class="badge bg-info text-dark">Editing</span></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary resume-edit-draft-btn" data-exam-id="${draft.id}" title="Resume Editing">
                                        <i class="fas fa-play"></i>
                                    </button>
                                    <button class="btn btn-outline-danger discard-edit-draft-btn" data-draft-key="${escapeHtml(draft.originalKey)}" title="Discard Edits">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                `;
            });
        }

        if ((!exams || exams.length === 0) && !localDraftRow) {
            tbody.html(`
                <tr>
                    <td colspan="${colspan}" class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No exams found</p>
                    </td>
                </tr>
            `);
            return;
        }

        // If filters produce zero rows while data exists, fall back to rendering all exams
        // Fix: Don't fallback if we actually have filters applied that result in 0 matches
        if ((!filteredExams || filteredExams.length === 0) && !localDraftRow) {
            // Only check fallback if we have exams but filtered list is empty
            // And honestly, if I filtered and got 0, I should show 0.
            // The original code fallback seems to be for "initial load" safety?
            // But if I have exams and filteredExams is 0, it means filters excluded everything.
            // Let's keep the logic for now but respect localDraftRow presence
            if (Array.isArray(exams) && exams.length > 0) {
                // Actually, if we have localDraftRow, we can just show that and the "No matches" message for server exams?
                // Or just show localDraftRow.
                // If we have strict filters (like search), we should probably show "No matches".
                // But let's assume the fallback was intentional for some reason and leave it alone for now,
                // just wrapped in !localDraftRow check above.
            } else {
                tbody.html(`
                    <tr>
                        <td colspan="${colspan}" class="text-center py-4">
                            <i class="fas fa-filter text-muted me-2"></i>
                            <span class="text-muted">No exams match the current view</span>
                        </td>
                    </tr>
                `);
                return;
            }
        }

        // Pre-fetch draft info to avoid parsing in loop
        const editDraftSummary = getEditDraftSummary();

        let editedExamIds = [];
        try {
            const rawEdited = localStorage.getItem(EDITED_EXAMS_KEY);
            if (rawEdited) {
                const parsed = JSON.parse(rawEdited);
                if (Array.isArray(parsed)) {
                    editedExamIds = parsed;
                }
            }
        } catch (e) {}

        // Pagination
        const totalItems = filteredExams.length;
        const totalPages = Math.ceil(totalItems / CONFIG.perPage) || 1;

        if (CONFIG.currentPage > totalPages) CONFIG.currentPage = totalPages;
        if (CONFIG.currentPage < 1) CONFIG.currentPage = 1;

        const startIndex = (CONFIG.currentPage - 1) * CONFIG.perPage;
        const endIndex = startIndex + CONFIG.perPage;
        const paginatedExams = filteredExams.slice(startIndex, endIndex);

        const rows = paginatedExams
            .map((exam) => {
                const difficultyBadge = hasDifficulty
                    ? getDifficultyBadge(exam.difficulty_level)
                    : '<span class="badge bg-secondary">—</span>';

                let passRate = exam.required_pass_rate;
                if (String(exam.difficulty_level || '').toLowerCase() === 'easy') {
                    passRate = 60;
                } else if (passRate === null || passRate === undefined || passRate === '') {
                    passRate = 70;
                }
                // Determine suffix: Priority is Draft > Edited
                let suffix = '';

                if (
                    CONFIG.currentDifficulty === 'archived' &&
                    editedExamIds.indexOf(String(exam.id)) !== -1
                ) {
                    suffix =
                        '<span class="text-muted fst-italic ms-1" style="font-size:0.85em">(edited)</span>';
                }

                // Show Edit/Delete buttons only in Archived or Draft tabs
                const isActionableTab = CONFIG.currentDifficulty === 'archived' || CONFIG.currentDifficulty === 'draft';

                const editBtn = isActionableTab
                    ? `<button class="btn btn-outline-primary" onclick="editExam(${exam.id})" title="Edit Exam">
                        <i class="fas fa-edit"></i>
                    </button>`
                    : '';

                const deleteBtn = isActionableTab
                    ? `<button class="btn btn-outline-danger" onclick="deleteExam(${exam.id})" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>`
                    : '';

                const isSync = ['sync_room', 'synchronous', 'sync'].includes(String(exam.mode || '').toLowerCase());

                const liveControlBtn =
                    isSync
                        ? `<button class="btn btn-outline-danger" onclick="examManager.openRoom(${exam.id})" title="Live Room Control"><i class="fas fa-satellite-dish"></i></button>`
                        : '';

                const archiveBtn =
                    CONFIG.currentDifficulty !== 'archived' && exam.status === 'completed'
                        ? `<button class="btn btn-outline-secondary" onclick="archiveExam(${exam.id})" title="Move to Archived"><i class="fas fa-archive"></i></button>`
                        : '';

                const restoreBtn =
                    CONFIG.currentDifficulty === 'archived' && (String(exam.status || '').toLowerCase() === 'archived' || String(exam.status || '').toLowerCase() === 'completed' || !!exam.expired)
                        ? `<button class="btn btn-outline-success" onclick="restoreExam(${exam.id})" title="Restore Exam"><i class="fas fa-undo"></i></button>`
                        : '';

                // Fix: Display "Untitled Exam" for drafts with "Question Bank" title or empty title
                let displayTitle = exam.title;
                if ((!displayTitle || displayTitle === 'Question Bank') && String(exam.status || '').toLowerCase() === 'draft') {
                    displayTitle = 'Untitled Exam';
                }

                return `
                <tr data-exam-id="${exam.id}">
                    <td>
                        <strong>${escapeHtml(displayTitle)}</strong>${suffix}
                        ${exam.mode === 'sync_room' ? '<i class="fas fa-eye text-primary ms-2" title="Synchronous Mode" data-bs-toggle="tooltip"></i>' : ''}
                        ${exam.owner_name ? `<div class="small text-muted mt-1"><i class="fas fa-user-circle me-1"></i>${escapeHtml(exam.owner_name)}</div>` : ''}
                    </td>
                    ${showDifficultyColumn ? `<td>${difficultyBadge}</td>` : ''}
                    <td><span class="badge bg-secondary">${passRate}%</span></td>
                    <td>${exam.start_time || '-'}</td>
                    <td>${exam.duration ? `${exam.duration} min` : '-'}</td>
                    <td><span class="badge bg-${getStatusColor(exam.status)}">${exam.status ? capitalizeFirstLetter(exam.status) : '—'}</span></td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            ${editBtn}
                            <button class="btn btn-outline-success" onclick="reuseExam(${exam.id})" title="Duplicate Exam">
                                <i class="fas fa-copy"></i>
                            </button>
                            ${liveControlBtn}
                            ${archiveBtn}
                            ${restoreBtn}
                            ${deleteBtn}
                        </div>
                    </td>
                </tr>
            `;
            })
            .join('');

        tbody.html(rows);

        if (localDraftRow && CONFIG.currentPage === 1) {
            tbody.prepend(localDraftRow);

            // Attach listeners for local draft buttons
            tbody.find('.resume-local-draft-btn').on('click', function () {
                $('#btn-create-new-exam').click();
            });

            tbody.find('.discard-local-draft-btn').on('click', function () {
                const detailHtml = `
                    <div class="text-center">
                        <div class="bg-danger text-white px-4 py-3 text-start">
                            <div class="d-flex align-items-center">
                                <div class="me-2 d-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-10" style="width:32px;height:32px;">
                                    <i class="fas fa-trash-alt"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold">Discard Draft</div>
                                    <div class="small text-white-50">Unsaved Local Creation</div>
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="mb-3">
                                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width:72px;height:72px;">
                                    <i class="fas fa-triangle-exclamation text-warning fs-2"></i>
                                </div>
                            </div>
                            <p class="mb-1">This draft will be permanently discarded.</p>
                            <p class="text-muted mb-2">You will lose all unsaved progress.</p>
                            <p class="text-danger small mb-0">This action cannot be undone.</p>
                        </div>
                    </div>
                `;

                Swal.fire({
                    title: '',
                    html: detailHtml,
                    showCancelButton: true,
                    confirmButtonText: 'Yes, discard it',
                    cancelButtonText: 'Cancel',
                    width: 520,
                    padding: 0,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-4 overflow-hidden shadow-lg border-0',
                        htmlContainer: 'p-0',
                        actions: 'px-4 pb-4 gap-2 justify-content-center',
                        confirmButton: 'btn btn-danger px-4',
                        cancelButton: 'btn btn-outline-secondary px-4'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        localStorage.removeItem('exam-modal-draft');
                        localStorage.setItem('exam-modal-draft-discarded', 'true');
                        loadExams();
                        loadStats();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Discarded!',
                            text: 'Your draft has been discarded.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            });

            // Edit draft listeners
            tbody.find('.resume-edit-draft-btn').on('click', function () {
                const id = $(this).data('exam-id');
                if (window.openEditExamModal) {
                    window.openEditExamModal(id);
                } else if (window.editExam) {
                    window.editExam(id);
                } else if (typeof editExam === 'function') {
                    editExam(id);
                } else {
                     console.error('Edit function not found');
                     alert('Unable to open edit modal. Please reload the page.');
                }
            });

            tbody.find('.discard-edit-draft-btn').on('click', function () {
                const key = $(this).data('draft-key');
                // Try to get title from row if possible, or generic
                const row = $(this).closest('tr');
                const titleEl = row.find('strong');
                const title = titleEl.length ? titleEl.text() : 'Untitled Draft';

                const detailHtml = `
                    <div class="text-center">
                        <div class="bg-danger text-white px-4 py-3 text-start">
                            <div class="d-flex align-items-center">
                                <div class="me-2 d-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-10" style="width:32px;height:32px;">
                                    <i class="fas fa-trash-alt"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold">Discard Changes</div>
                                    <div class="small text-white-50">${escapeHtml(title)}</div>
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="mb-3">
                                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width:72px;height:72px;">
                                    <i class="fas fa-triangle-exclamation text-warning fs-2"></i>
                                </div>
                            </div>
                            <p class="mb-1">All unsaved changes will be discarded.</p>
                            <p class="text-muted mb-2">The original exam will remain unchanged.</p>
                            <p class="text-danger small mb-0">This action cannot be undone.</p>
                        </div>
                    </div>
                `;

                Swal.fire({
                    title: '',
                    html: detailHtml,
                    showCancelButton: true,
                    confirmButtonText: 'Yes, discard changes',
                    cancelButtonText: 'Cancel',
                    width: 520,
                    padding: 0,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-4 overflow-hidden shadow-lg border-0',
                        htmlContainer: 'p-0',
                        actions: 'px-4 pb-4 gap-2 justify-content-center',
                        confirmButton: 'btn btn-danger px-4',
                        cancelButton: 'btn btn-outline-secondary px-4'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        localStorage.removeItem(key);
                        loadExams();
                        loadStats();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Discarded!',
                            text: 'Your unsaved edits have been discarded.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            });
        }

        renderToolbarPagination(CONFIG.currentPage, totalPages);
    }

    function getDifficultyBadge(difficulty) {
        const badges = {
            easy: '<span class="badge bg-success"><i class="fas fa-smile me-1"></i>Easy</span>',
            medium: '<span class="badge bg-info"><i class="fas fa-meh me-1"></i>Medium</span>',
            hard: '<span class="badge bg-warning"><i class="fas fa-frown me-1"></i>Hard</span>',
            expert: '<span class="badge bg-danger"><i class="fas fa-fire me-1"></i>Expert</span>'
        };
        return badges[difficulty] || '<span class="badge bg-secondary">N/A</span>';
    }

    function getExamTypeBadge(exam) {
        // Map exam types to user-friendly names and icons
        const examTypeMap = {
            multiple_choice: { name: 'Multiple Choice', icon: 'fa-list-check', color: 'primary' },
            essay: { name: 'Essay', icon: 'fa-pen-to-square', color: 'info' },
            mixed: { name: 'Mixed', icon: 'fa-layer-group', color: 'warning' },
            true_false: { name: 'True/False', icon: 'fa-check-double', color: 'success' },
            fill_blank: { name: 'Fill Blank', icon: 'fa-fill-drip', color: 'secondary' }
        };

        // Default to multiple choice if no exam type is set
        const examType = exam.exam_type || 'multiple_choice';
        const typeInfo = examTypeMap[examType] || examTypeMap['multiple_choice'];

        return `<span class="badge bg-${typeInfo.color}-subtle text-${typeInfo.color}">
            <i class="fas ${typeInfo.icon} me-1"></i>${typeInfo.name}
        </span>`;
    }

    function renderToolbarPagination(pagination) {
        const infoEl = document.getElementById('paginationInfo');
        const pagesContainer = document.getElementById('paginationPages');
        const navContainer = document.getElementById('paginationNav');
        const pageSizeSelect = document.getElementById('itemsPerPageSelect');

        // Allow rendering even if pagination is missing (use defaults)
        if (!infoEl || !pagesContainer || !navContainer || !pageSizeSelect) return;

        const current = Number(pagination?.current_page || CONFIG.currentPage || 1);
        const totalPages = Number(pagination?.total_pages || CONFIG.totalPages || 1);
        const total = Number(pagination?.total_exams || 0);
        let perPage = Number(pagination?.per_page || CONFIG.perPage || 10);
        
        const validOptions = [10, 20, 30, 50];
        if (!validOptions.includes(perPage)) {
            perPage = 10;
        }
        
        // Only update select if value is different to avoid cursor jumping
        if (pageSizeSelect.value !== String(perPage)) {
            pageSizeSelect.value = String(perPage);
        }
        CONFIG.perPage = perPage;

        const start = total === 0 ? 0 : (current - 1) * perPage + 1;
        const end = Math.min(current * perPage, total);
        infoEl.textContent = `${start} - ${end} of ${total}`;

        // Render page chips - ONLY current page
        pagesContainer.innerHTML = '';
        
        function createPageButton(page, label = null, disabled = false, extraClass = '') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `pagination-page ${extraClass}`.trim();
            btn.textContent = label ?? String(page);
            btn.disabled = disabled;
            // No click listener here needed for current page display
            return btn;
        }

        // Only render current page number
        const currentBtn = createPageButton(current);
        currentBtn.classList.add('is-active');
        currentBtn.disabled = true;
        pagesContainer.appendChild(currentBtn);

        // Nav buttons state
        const prevBtn = navContainer.querySelector('[data-action="prev"]');
        const nextBtn = navContainer.querySelector('[data-action="next"]');
        const firstBtn = navContainer.querySelector('[data-action="first"]');
        const lastBtn = navContainer.querySelector('[data-action="last"]');
        
        const isFirst = current === 1;
        const isLast = current === totalPages;
        
        if (prevBtn) prevBtn.disabled = isFirst;
        if (nextBtn) nextBtn.disabled = isLast;
        if (firstBtn) firstBtn.disabled = isFirst;
        if (lastBtn) lastBtn.disabled = isLast;
    }

    // Initialize Pagination Listeners Once
    function initPaginationListeners() {
        const navContainer = document.getElementById('paginationNav');
        const pageSizeSelect = document.getElementById('itemsPerPageSelect');

        if (navContainer) {
            navContainer.addEventListener('click', (event) => {
                const btn = event.target.closest('.pagination-button');
                if (!btn || btn.disabled) return;
                
                const action = btn.dataset.action;
                const current = CONFIG.currentPage;
                const totalPages = CONFIG.totalPages;

                switch (action) {
                    case 'first':
                        CONFIG.currentPage = 1;
                        break;
                    case 'prev':
                        CONFIG.currentPage = Math.max(1, current - 1);
                        break;
                    case 'next':
                        CONFIG.currentPage = Math.min(totalPages, current + 1);
                        break;
                    case 'last':
                        CONFIG.currentPage = totalPages;
                        break;
                }
                loadExams();
            });
        }

        if (pageSizeSelect) {
            pageSizeSelect.addEventListener('change', () => {
                const newSize = parseInt(pageSizeSelect.value, 10);
                if (Number.isInteger(newSize) && newSize > 0) {
                    CONFIG.perPage = newSize;
                    CONFIG.currentPage = 1;
                    loadExams();
                }
            });
        }
    }

    function updateSubjects(subjects) {
        if (!subjects || subjects.length === 0) return;

        const options = subjects
            .map((s) => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`)
            .join('');
        $('#filter-subject').append(options);
        $('#subject').append(options);
    }

    async function saveExam(status) {
        const form = $('#create-exam-form');
        const examId = form.data('exam-id');

        const difficulty = $('#exam-difficulty').val() || 'easy';
        let requiredPassRate = parseFloat($('#required-pass-rate').val());
        if (Number.isNaN(requiredPassRate) || requiredPassRate <= 0) {
            requiredPassRate = difficulty === 'easy' ? 60.0 : 70.0;
        }

        const data = {
            title: $('#exam-title').val().trim(),
            subject: $('#subject').val(),
            difficulty_level: difficulty,
            required_pass_rate: requiredPassRate,
            start_time: $('#exam-date').val(),
            duration: parseInt($('#exam-duration').val()) || 60,
            instructions: $('#exam-instructions').val().trim(),
            status: status
        };

        // Validation
        if (!data.title) {
            showError('Exam title is required');
            return;
        }

        if (!data.start_time) {
            showError('Exam date is required');
            return;
        }

        try {
            const method = examId ? 'PUT' : 'POST';
            if (examId) data.id = examId;

            const response = await fetch(CONFIG.apiEndpoint, {
                method: method,
                credentials: 'include',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(data),
                cache: 'no-store'
            });
            let result = null;
            const ct = (response.headers.get('content-type') || '').toLowerCase();
            if (ct.includes('application/json')) {
                try {
                    result = await response.json();
                } catch (_) {
                    result = null;
                }
            } else {
                const text = await response.text();
                try {
                    result = JSON.parse(text);
                } catch (_) {
                    result = null;
                }
            }

            if (response.ok && result && (result.success === undefined ? true : !!result.success)) {
                showSuccess(result.message);
                $('#modal-create-exam').modal('hide');
                loadExams();
                loadStats();
            } else {
                showError((result && (result.message || result.error)) || 'Failed to save exam');
            }
        } catch (error) {
            console.error('[Exams] Save error:', error);
            showError('Error saving exam');
        }
    }

    async function archiveExam(examId) {
        const result = await Swal.fire({
            title: 'Archive Exam?',
            text: 'This will move the exam to the archive section. You can restore it later.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#6c757d',
            confirmButtonText: 'Yes, archive it',
            cancelButtonText: 'Cancel'
        });

        if (!result.isConfirmed) return;

        try {
            const response = await fetch(CONFIG.apiEndpoint, {
                method: 'PATCH',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json'
                },
                body: JSON.stringify({
                    id: examId,
                    action: 'archive'
                }),
                cache: 'no-store'
            });
            let data = null;
            const ct = (response.headers.get('content-type') || '').toLowerCase();
            if (ct.includes('application/json')) {
                try {
                    data = await response.json();
                } catch (_) {
                    data = null;
                }
            } else {
                const text = await response.text();
                try {
                    data = JSON.parse(text);
                } catch (_) {
                    data = null;
                }
            }

            if (response.ok && data && (data.success === undefined ? true : !!data.success)) {
                showSuccess('Exam archived successfully');
                loadExams();
                loadStats();
            } else {
                showError((data && (data.message || data.error)) || 'Failed to archive exam');
            }
        } catch (error) {
            console.error('[Exams] Archive error:', error);
            showError('Error archiving exam');
        }
    }

    let restoreModalInitialized = false;

    async function restoreExam(examId) {
        // Initialize listener once
        if (!restoreModalInitialized) {
            const confirmBtn = document.getElementById('btn-confirm-restore');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', async () => {
                    const id = document.getElementById('restore-exam-id').value;
                    const startTime = document.getElementById('restore-start-time').value;
                    const duration = document.getElementById('restore-duration').value;
                    const questionTimer = document.getElementById('restore-question-timer').value;
                    
                    if (!startTime || !duration) {
                        Swal.fire('Error', 'Please fill in all required fields', 'error');
                        return;
                    }
                    
                    // Validate start time is in the future
                    const start = new Date(startTime);
                    const now = new Date();
                    if (start <= now) {
                        Swal.fire('Error', 'Start time must be in the future', 'error');
                        return;
                    }
                    
                    const btn = confirmBtn;
                    const originalText = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Restoring...';
                    
                    try {
                        const response = await fetch(CONFIG.apiEndpoint, {
                            method: 'PATCH',
                            credentials: 'include',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json'
                            },
                            body: JSON.stringify({
                                id: Number(id),
                                action: 'restore',
                                start_time: startTime,
                                duration: duration,
                                question_timer: questionTimer
                            }),
                            cache: 'no-store'
                        });
                        
                        let data = null;
                        const ct = (response.headers.get('content-type') || '').toLowerCase();
                        if (ct.includes('application/json')) {
                            data = await response.json().catch(() => null);
                        } else {
                            const text = await response.text();
                            try { data = JSON.parse(text); } catch (_) { data = null; }
                        }

                        if (response.status === 401) {
                            handleUnauthorized((data && (data.message || data.error)) || 'Session expired');
                            return;
                        }
                        
                        if (response.ok && data && (data.success === undefined ? true : !!data.success)) {
                            const modalEl = document.getElementById('modal-restore-exam');
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                            
                            Swal.fire({
                                icon: 'success',
                                title: 'Restored!',
                                text: (data && (data.message || data.status)) ? (data.message || 'Exam restored') : 'Exam has been restored successfully.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            
                            loadExams();
                            loadStats();
                        } else {
                            throw new Error((data && (data.message || data.error)) || 'Failed to restore exam');
                        }
                    } catch (error) {
                        console.error(error);
                        Swal.fire('Error', error.message, 'error');
                    } finally {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                });
            }
            restoreModalInitialized = true;
        }

        // Fetch current exam details to populate duration
        try {
             // We might already have exam data in CONFIG.examsData
             const exam = (CONFIG.examsData || []).find(e => String(e.id) === String(examId));
             let duration = 60;
             if (exam && exam.duration) duration = exam.duration;
             
             document.getElementById('restore-exam-id').value = examId;
             document.getElementById('restore-duration').value = duration;
             document.getElementById('restore-question-timer').value = exam && exam.question_timer ? exam.question_timer : 0;

             const prevStartEl = document.getElementById('restore-prev-start');
             const prevEndEl = document.getElementById('restore-prev-end');
             if (prevStartEl) {
                 prevStartEl.textContent = exam && exam.start_time ? (typeof moment !== 'undefined' ? moment(exam.start_time).format('MMM D, YYYY h:mm A') : exam.start_time) : '-';
             }
             if (prevEndEl) {
                 prevEndEl.textContent = exam && exam.end_time ? (typeof moment !== 'undefined' ? moment(exam.end_time).format('MMM D, YYYY h:mm A') : exam.end_time) : '-';
             }
             
             // Set default start time to now + 1 hour, rounded to nearest 15 mins
             const now = new Date();
             now.setHours(now.getHours() + 1);
             now.setMinutes(Math.ceil(now.getMinutes() / 15) * 15);
             now.setSeconds(0);
             now.setMilliseconds(0);
             
             // Format for datetime-local: YYYY-MM-DDTHH:mm
             const year = now.getFullYear();
             const month = String(now.getMonth() + 1).padStart(2, '0');
             const day = String(now.getDate()).padStart(2, '0');
             const hours = String(now.getHours()).padStart(2, '0');
             const minutes = String(now.getMinutes()).padStart(2, '0');
             const formatted = `${year}-${month}-${day}T${hours}:${minutes}`;
             
             document.getElementById('restore-start-time').value = formatted;
             
             const modalEl = document.getElementById('modal-restore-exam');
             if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
             } else {
                 console.error('Restore modal element not found');
                 Swal.fire('Error', 'Restore modal not found', 'error');
             }
             
        } catch (e) {
            console.error(e);
            Swal.fire('Error', 'Failed to open restore dialog', 'error');
        }
    }

    async function deleteExamInternal(examId) {
        const idNumber = Number(examId);
        const exams = Array.isArray(CONFIG.examsData) ? CONFIG.examsData : [];
        const exam = exams.find((e) => Number(e.id) === idNumber);

        const titleText = exam
            ? `Delete “${escapeHtml(exam.title || 'Untitled exam')}”?`
            : 'Delete Exam';

        const detailHtml = `
            <div class="text-center">
                <div class="bg-danger text-white px-4 py-3 text-start">
                    <div class="d-flex align-items-center">
                        <div class="me-2 d-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-10" style="width:32px;height:32px;">
                            <i class="fas fa-trash-alt"></i>
                        </div>
                        <div>
                            <div class="fw-semibold">Delete exam</div>
                            <div class="small text-white-50">${titleText}</div>
                        </div>
                    </div>
                </div>
                <div class="p-4">
                    <div class="mb-3">
                        <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width:72px;height:72px;">
                            <i class="fas fa-triangle-exclamation text-warning fs-2"></i>
                        </div>
                    </div>
                    <p class="mb-1">This exam will be permanently removed from your list.</p>
                    <p class="text-muted mb-2">You will no longer see this exam in your list.</p>
                    <p class="text-danger small mb-0">This action cannot be undone.</p>
                </div>
            </div>
        `;

        const result = await Swal.fire({
            title: '',
            html: detailHtml,
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            width: 520,
            padding: 0,
            buttonsStyling: false,
            customClass: {
                popup: 'rounded-4 overflow-hidden shadow-lg border-0',
                htmlContainer: 'p-0',
                actions: 'px-4 pb-4 gap-2 justify-content-center',
                confirmButton: 'btn btn-danger px-4',
                cancelButton: 'btn btn-outline-secondary px-4'
            }
        });

        if (!result.isConfirmed) return;

        try {
            const response = await fetch(`${CONFIG.apiEndpoint}?id=${encodeURIComponent(examId)}`, {
                method: 'DELETE',
                credentials: 'include',
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            let data = null;
            const ct = (response.headers.get('content-type') || '').toLowerCase();
            if (ct.includes('application/json')) {
                try {
                    data = await response.json();
                } catch (_) {
                    data = null;
                }
            } else {
                const text = await response.text();
                try {
                    data = JSON.parse(text);
                } catch (_) {
                    data = null;
                }
            }

            if (response.ok && data && (data.success === undefined ? true : !!data.success)) {
                showSuccess(data.message || 'Exam deleted successfully');
                loadExams();
                loadStats();
            } else {
                showError((data && (data.message || data.error)) || 'Failed to delete exam');
            }
        } catch (error) {
            console.error('[Exams] Delete error:', error);
            showError(error.message || 'Error deleting exam');
        }
    }

    async function deleteExam(examId) {
        return deleteExamInternal(examId);
    }

    function editExam(examId) {
        console.log('[EXAMS] Edit exam requested for ID:', examId);

        if (!examId) {
            console.error('[EXAMS] No exam ID provided for edit!');
            return;
        }
    
        // Check for openEditExamModal
        if (typeof window.openEditExamModal === 'function') {
            console.log('[EXAMS] Calling window.openEditExamModal...');
            try {
                window.openEditExamModal(examId);
            } catch (err) {
                console.error('[EXAMS] Error calling openEditExamModal:', err);
                Swal.fire('Error', 'Failed to open edit modal: ' + err.message, 'error');
            }
        } 
        // Fallback: Check for global openEdit directly (sometimes exposed by legacy scripts)
        else if (typeof window.openEdit === 'function') {
            console.warn('[EXAMS] window.openEditExamModal not found, falling back to window.openEdit');
            try {
                window.openEdit(examId);
            } catch (err) {
                 console.error('[EXAMS] Error calling openEdit:', err);
                 Swal.fire('Error', 'Failed to open edit modal (fallback): ' + err.message, 'error');
            }
        }
        else {
            console.error('[EXAMS] Edit modal function not found!');
            console.log('[EXAMS] window.openEditExamModal type:', typeof window.openEditExamModal);
            
            // Last resort: Check if the modal element exists, if so, maybe we can try to find the controller
            const modalEl = document.getElementById('modal-edit-exam-steps');
            if (modalEl) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Loading...',
                    text: 'Edit controller is initializing. Please try again in a moment.',
                    timer: 2000
                });
            } else {
                showError('Edit modal component not loaded. Please refresh the page.');
            }
        }
    }

    function viewExam(examId) {
        window.location.href = `/NewFolder/faculty/frontend/views/exams/view.php?id=${examId}`;
    }

    function getStatusColor(status) {
        if (!status) return 'secondary'; // Default color if status is empty
        const colors = {
            active: 'success',
            draft: 'warning',
            scheduled: 'info',
            completed: 'secondary',
            archived: 'dark'
        };
        // Normalize status to lowercase for matching
        const normalizedStatus = String(status).toLowerCase();
        return colors[normalizedStatus] || 'secondary';
    }

    function capitalizeFirstLetter(string) {
        if (!string) return '';
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function showSuccess(message) {
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: message,
            timer: 2000,
            showConfirmButton: false
        });
    }

    function showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message
        });
    }

    // Reuse exam (create copy)
    async function reuseExam(examId) {
        const idNumber = Number(examId);
        const exams = Array.isArray(CONFIG.examsData) ? CONFIG.examsData : [];
        const examMeta = exams.find((e) => Number(e.id) === idNumber);

        const titleText = examMeta
            ? `Duplicate “${escapeHtml(examMeta.title || 'Untitled exam')}”?`
            : 'Duplicate exam?';

        const confirmResult = await Swal.fire({
            title: titleText,
            text: 'A copy of this exam will be created as a draft with all its questions.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, duplicate',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0d6efd'
        });

        if (!confirmResult.isConfirmed) return;

        try {
            const response = await fetch(`${CONFIG.apiEndpoint}?id=${examId}&shared=true`);
            const data = await response.json();

            if (!data.success || !data.exam) {
                throw new Error(data.message || 'Failed to fetch exam details');
            }

            const exam = data.exam;

            const payload = {
                title: `${exam.title} (Copy)`,
                description: exam.description,
                instructions: exam.instructions,
                subject: exam.subject,
                section_id: exam.section_id,
                duration: exam.duration,
                start_time: new Date().toISOString().slice(0, 16).replace('T', ' '),
                difficulty_level: exam.difficulty_level,
                required_pass_rate: exam.required_pass_rate,
                status: 'draft',
                shuffle_questions: exam.shuffle_questions,
                shuffle_options: exam.shuffle_options,
                prevent_backtracking: exam.prevent_backtracking,
                show_results_after: exam.show_results_after,
                show_correct_answers: exam.show_correct_answers,
                allow_review: exam.allow_review,
                disable_copy_paste: exam.disable_copy_paste,
                fullscreen_mode: exam.fullscreen_mode,
                detect_tab_switch: exam.detect_tab_switch,
                require_webcam: exam.require_webcam,
                face_detection: exam.face_detection,
                requires_approval: exam.requires_approval,

                questions: (exam.questions || []).map((q, index) => {
                    const isBank = q.type === 'bank' || !!q.bank_question_id;
                    if (isBank) {
                        return {
                            type: 'bank',
                            bank_question_id: q.bank_question_id || q.question_id,
                            points: q.points,
                            order_index: index + 1
                        };
                    }
                    return {
                        type: 'custom',
                        question_text: q.question_text,
                        question_type: q.question_type,
                        difficulty: q.difficulty,
                        points: q.points,
                        explanation: q.explanation,
                        options: (q.options || []).map((o) => ({
                            option_text: o.option_text || o.text,
                            is_correct: o.is_correct
                        })),
                        order_index: index + 1
                    };
                })
            };

            const createResponse = await fetch(CONFIG.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const createResult = await createResponse.json();

            if (createResult.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: 'Exam duplicated successfully. Opening editor...',
                    timer: 1500,
                    showConfirmButton: false
                });

                if (createResult.exam_id) {
                    try {
                        localStorage.setItem(
                            `${DUPLICATE_OF_KEY_PREFIX}${createResult.exam_id}`,
                            String(examId)
                        );
                    } catch (_) {}
                    markExamEdited(createResult.exam_id);
                }

                loadExams();
                loadStats();

                if (createResult.exam_id) {
                    setTimeout(() => {
                        editExam(createResult.exam_id);
                    }, 500);
                }
            } else {
                throw new Error(createResult.message || 'Failed to create copy');
            }
        } catch (error) {
            console.error('[Exams] Reuse error:', error);
            Swal.fire('Error', 'Failed to reuse exam: ' + error.message, 'error');
        }
    }

    // Expose action functions globally for onclick handlers
    window.editExam = editExam;
    window.viewExam = viewExam;
    window.archiveExam = archiveExam;
    window.restoreExam = restoreExam;
    window.reuseExam = reuseExam;
    window.examsDeleteHandler = deleteExamInternal;
    window.deleteExam = function (examId) {
        if (typeof window.examsDeleteHandler === 'function') {
            return window.examsDeleteHandler(examId);
        }
        console.error('deleteExam handler is not available', examId);
    };

    // Initialize Select2 dropdowns
    function initSelectMenus() {
        if ($.fn && $.fn.select2) {
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }

        // Load subjects for dropdown
        $.ajax({
            url: '/NewFolder/faculty/backend/api/my_courses.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                // Mock subjects for demonstration
                const subjects = [
                    { id: 1, name: 'Mathematics' },
                    { id: 2, name: 'Biology' },
                    { id: 3, name: 'Chemistry' },
                    { id: 4, name: 'Physics' },
                    { id: 5, name: 'Computer Science' },
                    { id: 6, name: 'English Literature' }
                ];

                let subjectOptions = '<option value="">All Subjects</option>';
                subjects.forEach((subject) => {
                    subjectOptions += `<option value="${subject.id}">${subject.name}</option>`;
                });

                $('#filter-subject').html(subjectOptions);
                $('#subject').html('<option value="">Select Subject</option>' + subjectOptions);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching subjects:', error);
                // Handle error or use mock data
            }
        });
    }

    // Initialize date pickers
    function initDatePickers() {
        // Date range picker for filters
        $('#filter-date-range').daterangepicker({
            opens: 'left',
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear',
                format: 'YYYY-MM-DD'
            }
        });

        $('#filter-date-range').on('apply.daterangepicker', function (ev, picker) {
            $(this).val(
                picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD')
            );
            // Trigger filtering based on selected date range
            filterExams();
        });

        $('#filter-date-range').on('cancel.daterangepicker', function (ev, picker) {
            $(this).val('');
            // Reset date filter
            filterExams();
        });

        // Date and time picker for exam date
        $('#exam-date').daterangepicker({
            singleDatePicker: true,
            timePicker: true,
            timePicker24Hour: false,
            timePickerIncrement: 15,
            locale: {
                format: 'YYYY-MM-DD hh:mm A'
            }
        });
    }

    // Initialize event listeners
    function initEventListeners() {
        // Filter change events
        $('#filter-status, #filter-subject, #filter-sort').on('change', function () {
            filterExams();
        });

        // Clear filters button
        $('#clear-filters').on('click', function () {
            // Reset all filters
            $('#filter-status, #filter-subject').val('').trigger('change');
            $('#filter-date-range').val('');
            $('#filter-sort').val('date-desc').trigger('change');
        });

        // Save draft button
        // Removed event listener for save draft button

        // Save and publish button
        // Removed event listener for save and publish button
    }

    // Load exam data
    function loadExamData() {
        // Load exam statistics
        loadExamStatistics();

        // Load exams for table
        $.ajax({
            url: '/NewFolder/faculty/backend/api/exams_list.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                renderExamsTable(getMockExamData());
            },
            error: function (xhr, status, error) {
                console.error('Error fetching exams list:', error);
                renderExamsTable(getMockExamData());
            }
        });
    }

    // Load exam statistics
    function loadExamStatistics() {
        // This would typically fetch data from an API
        // Using mock data for demonstration
        $.ajax({
            url: '/NewFolder/faculty/backend/api/faculty_stats.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                // Stats are pre-populated in the HTML
                console.log('Exam statistics loaded');
            },
            error: function (xhr, status, error) {
                console.error('Error fetching exam statistics:', error);
                // Stats are already pre-populated in the HTML
            }
        });
    }

    // Render exams table
    function renderExamsTable(exams) {
        const tableBody = $('#exams-table-body');
        tableBody.empty();

        exams.forEach((exam) => {
            const statusBadge = getStatusBadge(exam.status);
            const row = `
            <tr>
                <td>${exam.id}</td>
                <td>${exam.title}</td>
                <td>${exam.date}</td>
                <td>${exam.duration} min</td>
                <td>${statusBadge}</td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-primary view-exam" data-id="${exam.id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-info edit-exam" data-id="${exam.id}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary duplicate-exam" data-id="${exam.id}" title="Duplicate Exam">
                            <i class="fas fa-copy"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-success open-room" data-id="${exam.id}" title="Open Virtual Room">
                            <i class="fas fa-play"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger delete-exam" data-id="${exam.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
            tableBody.append(row);
        });

        // Set up event handlers for buttons
        // Handlers are now set up globally in setupEventListeners via delegation


        $('.duplicate-exam').on('click', function () {
            const examId = $(this).data('id');
            reuseExam(examId);
        });

        $('.open-room').on('click', function () {
            const examId = $(this).data('id');
            examManager.openRoom(examId);
        });

        $('.delete-exam').on('click', function () {
            const examId = $(this).data('id');
            deleteExam(examId);
        });
    }

    // Get status badge HTML based on status
    function getStatusBadge(status) {
        switch (status.toLowerCase()) {
            case 'active':
                return '<span class="badge bg-success">Active</span>';
            case 'draft':
                return '<span class="badge bg-warning">Draft</span>';
            case 'scheduled':
                return '<span class="badge bg-info">Scheduled</span>';
            case 'completed':
                return '<span class="badge bg-secondary">Completed</span>';
            case 'archived':
                return '<span class="badge bg-dark">Archived</span>';
            default:
                return '<span class="badge bg-light text-dark">Unknown</span>';
        }
    }

    // Filter exams based on selected criteria
    function filterExams() {
        // In a real application, this would send the filters to the server
        // For now, we'll just simulate filtering on the client
        console.log('Filtering exams with the following criteria:');
        console.log('Status:', $('#filter-status').val());
        console.log('Subject:', $('#filter-subject').val());
        console.log('Date Range:', $('#filter-date-range').val());
        console.log('Sort:', $('#filter-sort').val());

        // Reload with mock data
        renderExamsTable(getMockExamData());
    }

    // Save exam (draft or published)
    function saveExam(saveType) {
        // Validate form
        const title = $('#exam-title').val();
        const subject = $('#subject').val();
        const date = $('#exam-date').val();
        const duration = $('#exam-duration').val();

        if (!title || !subject || !date || !duration) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please fill in all required fields.',
                confirmButtonText: 'OK',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-primary'
                }
            });
            return;
        }

        // Get exam settings
        const examSettings = {
            shuffleQuestions: $('#shuffle-questions').is(':checked'),
            preventBacktracking: $('#prevent-backtracking').is(':checked'),
            showResultsAfter: $('#show-results-after').is(':checked')
        };

        // Create exam data object
        const examData = {
            title: title,
            subject: subject,
            date: date,
            duration: duration,
            instructions: $('#exam-instructions').val(),
            settings: examSettings,
            status: saveType
        };

        // Send to server (mocked)
        console.log('Saving exam data:', examData);

        // Show success message
        Swal.fire({
            icon: 'success',
            title: saveType === 'draft' ? 'Draft Saved' : 'Exam Published',
            text:
                saveType === 'draft'
                    ? 'Your exam draft has been saved successfully.'
                    : 'Your exam has been published successfully.',
            confirmButtonText: 'OK',
            buttonsStyling: false,
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        }).then(() => {
            // Close modal
            $('#modal-create-exam').modal('hide');

            // Reload exam data
            loadExamData();

            // Reset form
            $('#create-exam-form')[0].reset();
        });
    }

    // View exam details
    function viewExam(examId) {
        // This would typically fetch the exam details from the server
        // Using mock data for demonstration
        const exam = getMockExamData().find((e) => e.id === examId);

        if (!exam) {
            Swal.fire({
                icon: 'error',
                title: 'Exam Not Found',
                text: 'The requested exam could not be found.',
                confirmButtonText: 'OK',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-primary'
                }
            });
            return;
        }

        Swal.fire({
            title: exam.title,
            html: `
            <div class="text-start">
                <p><strong>ID:</strong> ${exam.id}</p>
                <p><strong>Subject:</strong> ${exam.subject}</p>
                <p><strong>Date:</strong> ${exam.date}</p>
                <p><strong>Duration:</strong> ${exam.duration} minutes</p>
                <p><strong>Status:</strong> ${exam.status}</p>
                <p><strong>Questions:</strong> ${exam.questionCount}</p>
                <p><strong>Total Points:</strong> ${exam.totalPoints}</p>
                <hr>
                <p><strong>Instructions:</strong></p>
                <p>${exam.instructions || 'No instructions provided.'}</p>
            </div>
        `,
            width: '600px',
            confirmButtonText: 'Close',
            buttonsStyling: false,
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        });
    }

    // Preview exam
    function previewExam(examId) {
        // Redirect to the exam preview page
        // window.location.href = `preview_exam.php?id=${examId}`;

        // For demonstration, we'll just show a message
        Swal.fire({
            icon: 'info',
            title: 'Preview Exam',
            text: `You would be redirected to preview exam #${examId}`,
            confirmButtonText: 'OK',
            buttonsStyling: false,
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        });
    }

    // Legacy delete exam implementation removed; all delete actions use async deleteExam above

    // Mock data for exams
    function getMockExamData() {
        return [
            {
                id: '1001',
                title: 'Midterm Exam - Calculus I',
                subject: 'Mathematics',
                date: '2023-06-25 10:00 AM',
                duration: 120,
                status: 'Scheduled',
                questionCount: 25,
                totalPoints: 100,
                instructions:
                    'This exam covers differentiation and integration techniques. No calculators allowed.'
            },
            {
                id: '1002',
                title: 'Final Exam - Introduction to Biology',
                subject: 'Biology',
                date: '2023-06-15 09:00 AM',
                duration: 180,
                status: 'Active',
                questionCount: 50,
                totalPoints: 150,
                instructions: 'This exam covers all material from chapters 1-12 in the textbook.'
            },
            {
                id: '1003',
                title: 'Quiz 3 - Chemical Bonding',
                subject: 'Chemistry',
                date: '2023-06-10 02:30 PM',
                duration: 45,
                status: 'Draft',
                questionCount: 15,
                totalPoints: 30,
                instructions: 'This quiz focuses on covalent and ionic bonding concepts.'
            },
            {
                id: '1004',
                title: 'Midterm Exam - Object-Oriented Programming',
                subject: 'Computer Science',
                date: '2023-06-05 01:00 PM',
                duration: 90,
                status: 'Completed',
                questionCount: 20,
                totalPoints: 80,
                instructions:
                    'This exam covers OOP principles, inheritance, polymorphism, and encapsulation.'
            },
            {
                id: '1005',
                title: 'Final Exam - Modern Physics',
                subject: 'Physics',
                date: '2023-05-28 11:00 AM',
                duration: 150,
                status: 'Completed',
                questionCount: 30,
                totalPoints: 120,
                instructions: 'This exam covers relativity, quantum mechanics, and nuclear physics.'
            }
        ];
    }

    // Expose functions to global scope
    window.editExam = editExam;
    window.deleteExam = deleteExam;
    window.reuseExam = reuseExam;

    // Provide hook for the new edit modal controller once it registers
    window.setCustomEditModal = function (handler) {
        window.openEditExamModal = handler;
    };

    // Virtual Room Manager for Sync Exams
    window.examManager = {
        currentExamId: null,
        pollInterval: null,
        modal: null,

        init: function () {
            const modalEl = document.getElementById('virtualRoomModal');
            if (modalEl && !this.modal) {
                this.modal = new bootstrap.Modal(modalEl);
                modalEl.addEventListener('hidden.bs.modal', () => this.stopPolling());
            }
        },

        openRoom: function (examId) {
            this.currentExamId = examId;
            this.init();
            if (this.modal) {
                this.modal.show();
                this.refreshRoomStats();
                this.startPolling();
            } else {
                console.error('Virtual Room Modal not found');
            }
        },

        refreshList: function () {
            if (typeof loadExams === 'function') {
                loadExams();
            }
            if (typeof loadStats === 'function') {
                loadStats();
            }
        },

        startPolling: function () {
            this.stopPolling();
            this.pollInterval = setInterval(() => this.refreshRoomStats(), 3000);
        },

        stopPolling: function () {
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }
        },

        refreshRoomStats: async function () {
            if (!this.currentExamId) return;

            try {
                const response = await fetch(`/NewFolder/faculty/backend/api/exams.php?action=room_heartbeat&exam_id=${this.currentExamId}`);
                
                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    return;
                }

                if (data.success) {
                    const lobbyEl = document.getElementById('vr-stat-lobby');
                    const activeEl = document.getElementById('vr-stat-active');
                    const submittedEl = document.getElementById('vr-stat-submitted');
                    const statusEl = document.getElementById('vr-room-status');

                    if (activeEl) activeEl.textContent = data.active_participants;
                    
                    if (statusEl) {
                        const statusMap = {
                            waiting: 'Lobby Open',
                            open: 'In Progress',
                            paused: 'Paused',
                            finished: 'Ended'
                        };
                        const statusText = statusMap[data.room_status] || data.room_status;
                        statusEl.textContent = 'Status: ' + statusText;

                        statusEl.className = 'mb-3 ' +
                            (data.room_status === 'open'
                                ? 'text-success'
                                : data.room_status === 'waiting'
                                  ? 'text-primary'
                                  : data.room_status === 'paused'
                                    ? 'text-warning'
                                    : data.room_status === 'finished'
                                      ? 'text-danger'
                                      : 'text-muted');
                    }
                }
            } catch (error) {
                console.error('Error fetching room stats:', error);
            }
        },

        updateRoomStatus: async function (status) {
            if (!this.currentExamId) return;

            let subAction = '';
            if (status === 'lobby_open' || status === 'waiting') subAction = 'reset';
            else if (status === 'in_progress' || status === 'open') subAction = 'open';
            else if (status === 'paused') subAction = 'pause';
            else if (status === 'ended' || status === 'finished') subAction = 'close';
            else subAction = status;

            if (
                (status === 'ended' || status === 'finished') &&
                !confirm(
                    'Are you sure you want to END this exam? This will force submit all active attempts.'
                )
            ) {
                return;
            }

            try {
                const response = await fetch('/NewFolder/faculty/backend/api/exams.php', {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'room_control',
                        sub_action: subAction,
                        id: this.currentExamId
                    })
                });

                const data = await response.json();
                if (data.success) {
                    this.refreshRoomStats();
                    if (typeof loadExams === 'function') {
                        loadExams();
                    }

                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                    Toast.fire({
                        icon: 'success',
                        title: `Room status updated`
                    });
                } else {
                    Swal.fire('Error', data.message || 'Failed to update status', 'error');
                }
            } catch (error) {
                console.error('Error updating room status:', error);
                Swal.fire('Error', 'Network error updating room status', 'error');
            }
        }
    };
})(); // Close IIFE
