/**
 * Question Bank Manager
 * Handles question loading, filtering, pagination, and bulk operations
 */

// Global state
window.assignedSubjectName = null;
window.questionBankInitialized = false;
window.qbCache = {}; // Cache for question bank pages
window.allQuestions = []; // Store all questions for client-side pagination

$(document).ready(function () {
    // Prevent duplicate initialization
    if (window.questionBankInitialized) {
        return;
    }
    window.questionBankInitialized = true;

    // Initialize components
    initAssignedSubjectCache();

    // Check if we are on the Question Bank page
    const isQuestionBankPage = $('#questions-table-body').length > 0;

    // Initial load only if on Question Bank page
    if (isQuestionBankPage) {
        loadQuestionsEnhanced();
        loadStatistics();
    }

    // Invalidate cache on filter changes
    function invalidateQbCache() {
        window.qbCache = {};
        // Note: We don't clear window.allQuestions here because we want to reuse data for filtering
    }

    // Function to clear all data (for add/delete/import)
    window.invalidateQbData = function () {
        window.qbCache = {};
        window.allQuestions = [];
    };

    // Difficulty filter chip click handling
    $(document).on('click', '.filter-chip[data-difficulty]', function () {
        // ... (styles) ...
        invalidateQbCache(); // Clear cache on filter change

        // Remove active state from all chips
        $('.filter-chip[data-difficulty]')
            .removeClass('active-tab-card active')
            .css('border', '1px solid #e5e7eb');
        $('.filter-chip[data-difficulty] .status-icon')
            .removeClass('fas fa-check-circle')
            .addClass('fas fa-chevron-right')
            .css('color', '#6b7280');
        $('.filter-chip[data-difficulty] h6').css('color', '#111827'); // Reset text color

        // Add active state to clicked chip
        $(this)
            .addClass('active-tab-card active')
            .css('border', `2px solid ${$(this).data('active-color')}`);
        $(this)
            .find('.status-icon')
            .removeClass('fas fa-chevron-right')
            .addClass('fas fa-check-circle')
            .css('color', $(this).data('active-color'));
        $(this).find('h6').css('color', '#00573f'); // Active text color

        // Get selected difficulty
        const selectedDifficulty = $(this).data('difficulty');

        // Update hidden filter input
        $('#filter-difficulty').val(selectedDifficulty);

        // Load questions with new difficulty filter
        loadQuestionsEnhanced();
    });

    // Search handler with debounce
    let searchTimeout;
    $('#search-questions').on('input', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            invalidateQbCache();
            loadQuestionsEnhanced();
        }, 300);
    });

    // Shared questions toggle
    $('#qb-show-shared').change(function () {
        if ($(this).is(':checked') && !window.assignedSubjectName) {
            toastr.info('No subject assigned/detected to share.');
        }
        window.invalidateQbData();
        loadQuestionsEnhanced();
    });

    // Pagination size change
    $('#qb-items-per-page').change(function () {
        invalidateQbCache();
        loadQuestionsEnhanced();
    });

    // Pagination navigation
    $(document).on('click', '.pagination-button', function () {
        const action = $(this).data('action');
        const currentPage = parseInt($('#qb-pagination-pages .active').text()) || 1;
        const totalPages = $('#qb-pagination-nav').data('total-pages') || 1;

        let newPage = currentPage;
        if (action === 'first') newPage = 1;
        if (action === 'prev') newPage = Math.max(1, currentPage - 1);
        if (action === 'next') newPage = Math.min(totalPages, currentPage + 1);
        if (action === 'last') newPage = totalPages;

        if (newPage !== currentPage) {
            loadQuestionsEnhanced(newPage);
        }
    });

    // Specific page click
    $(document).on('click', '.pagination-page', function () {
        loadQuestionsEnhanced($(this).data('page'));
    });

    // Select All Checkbox
    $('#select-all-questions').change(function () {
        const isChecked = $(this).is(':checked');
        $('.question-checkbox').prop('checked', isChecked);
        updateBulkDeleteButton();
    });

    // Individual Checkbox
    $(document).on('change', '.question-checkbox', function () {
        const allChecked =
            $('.question-checkbox:checked').length === $('.question-checkbox').length;
        $('#select-all-questions').prop('checked', allChecked);
        updateBulkDeleteButton();
    });

    // Bulk Delete Button
    $('#qb-bulk-delete-btn').click(function () {
        const selectedIds = $('.question-checkbox:checked')
            .map(function () {
                return $(this).val();
            })
            .get();

        if (selectedIds.length === 0) return;

        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to delete ${selectedIds.length} question(s). This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete them!'
        }).then((result) => {
            if (result.isConfirmed) {
                bulkDeleteQuestions(selectedIds);
            }
        });
    });

    // Exams Using Questions Card Click
    $('#exams-using-count')
        .closest('.card')
        .on('click', function () {
            const el = document.getElementById('modal-exams-using-questions');
            if (el) {
                const modal = bootstrap.Modal.getOrCreateInstance(el);
                modal.show();
                loadExamsUsingQuestions();
            }
        });

    $('#import-questions-btn').click(function () {
        const el = document.getElementById('modal-import-questions');
        if (!el) return;
        const modal = bootstrap.Modal.getOrCreateInstance(el);
        modal.show();
    });
    $(document).on('shown.bs.modal', '#modal-import-questions', function () {
        populateImportSubjects();
    });
    $('#do-import-btn').click(function () {
        const form = document.getElementById('import-questions-form');
        if (!form) return;
        const fileInput = document.getElementById('import-file');
        const subjectSel = document.getElementById('import-subject');
        const formatSel = document.getElementById('import-format');
        const file = fileInput && fileInput.files && fileInput.files[0];
        const subject = subjectSel ? subjectSel.value : '';
        const format = formatSel ? formatSel.value : 'csv';
        if (!file) {
            toastr.error('Please select a file');
            return;
        }
        if (!subject) {
            toastr.error('Please select a subject');
            return;
        }
        if (format !== 'csv') {
            toastr.warning('Only CSV format is supported');
        }
        const fd = new FormData(form);
        $.ajax({
            url: '/NewFolder/faculty/backend/api/import_questions.php',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (resp) {
                if (resp && resp.success) {
                    toastr.success(resp.message || 'Import successful');
                    const el = document.getElementById('modal-import-questions');
                    if (el) {
                        const instance =
                            bootstrap.Modal.getInstance(el) ||
                            bootstrap.Modal.getOrCreateInstance(el);
                        instance.hide();
                    }
                    window.invalidateQbData();
                    loadQuestionsEnhanced();
                    loadStatistics();
                } else {
                    toastr.error((resp && resp.message) || 'Import failed');
                }
            },
            error: function () {
                toastr.error('Import failed');
            }
        });
    });

    $(document).on('shown.bs.modal', '#modal-add-question', function () {
        // Only init rows if not in edit mode (question-id is empty)
        if (!$('#question-id').val()) {
            initQbOptionRows(true);
        }
        populateCreateSubject();
    });
    $(document).on('hidden.bs.modal', '#modal-add-question', function () {
        resetAddQuestionForm();
    });
    $('#qb-add-option-row').on('click', function () {
        addQbOptionRow('');
    });
    $('#save-question-btn').on('click', function () {
        const questionText = $('#question-text').val().trim();
        const points = parseFloat($('#points').val()) || 1;
        const difficulty = $('#difficulty').val() || 'easy';
        const questionType = $('#question-type').val() || 'multiple_choice';
        const subject = $('#qb-subject').val() || window.assignedSubjectName || '';
        const questionId = $('#question-id').val();
        if (!questionText) {
            toastr.error('Please enter a question stem');
            return;
        }
        const options = collectQbOptions();
        if (options.length < 2) {
            toastr.error('Add at least 2 choices');
            return;
        }
        if (
            !options.some(function (o) {
                return o.is_correct;
            })
        ) {
            toastr.error('Mark one choice as correct');
            return;
        }
        const payload = {
            question_text: questionText,
            question_type: questionType,
            points: points,
            difficulty: difficulty,
            options: options,
            subject_id: subject
        };

        let method = 'POST';
        if (questionId) {
            payload.id = questionId;
            method = 'PUT';
        }

        $.ajax({
            url: '/NewFolder/faculty/backend/api/questions.php',
            method: method,
            data: JSON.stringify(payload),
            contentType: 'application/json',
            success: function (resp) {
                if (resp && resp.success) {
                    toastr.success(
                        resp.message || (questionId ? 'Question updated' : 'Question saved')
                    );
                    const el = document.getElementById('modal-add-question');
                    if (el) {
                        const instance =
                            bootstrap.Modal.getInstance(el) ||
                            bootstrap.Modal.getOrCreateInstance(el);
                        instance.hide();
                    }
                    resetAddQuestionForm();
                    window.invalidateQbData();
                    loadQuestionsEnhanced();
                    loadStatistics();
                } else {
                    toastr.error((resp && resp.message) || 'Failed to save question');
                }
            },
            error: function () {
                toastr.error('Error saving question');
            }
        });
    });
});

// Load Questions Function
function loadQuestionsEnhanced(page = 1) {
    // Client-side processing if data is available
    if (window.allQuestions && window.allQuestions.length > 0) {
        processLocalQuestions(page);
        return;
    }

    const showShared = $('#qb-show-shared').is(':checked');
    const tbody = $('#questions-table-body');

    // Show loading
    if (tbody.children().length === 0) {
        tbody.html(
            '<tr><td colspan="7" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><div class="mt-2">Loading questions...</div></td></tr>'
        );
    } else {
        tbody.css('opacity', '0.5').css('pointer-events', 'none');
    }

    // Fetch ALL questions (limit=0)
    const filters = {
        action: 'list',
        difficulty: '',
        search: '',
        limit: 0,
        page: 1,
        share_subject: showShared ? window.assignedSubjectName || '' : ''
    };

    $.ajax({
        url: '/NewFolder/faculty/backend/api/questions.php',
        method: 'GET',
        data: filters,
        dataType: 'json',
        success: function (response) {
            tbody.css('opacity', '1').css('pointer-events', 'auto');
            if (response.success && response.data) {
                // Store all questions
                window.allQuestions = response.data.questions || [];

                // Update stats if available
                if (response.data.statistics) {
                    updateStatistics(response.data.statistics);
                }

                // Process first page locally
                processLocalQuestions(page);
            } else {
                $('#questions-table-body').html(
                    '<tr><td colspan="7" class="text-center text-danger py-4">Failed to load questions</td></tr>'
                );
            }
        },
        error: function (xhr, status, error) {
            tbody.css('opacity', '1').css('pointer-events', 'auto');
            console.error('Error loading questions:', error);
            $('#questions-table-body').html(
                '<tr><td colspan="7" class="text-center text-danger py-4">Error loading questions. Please try again.</td></tr>'
            );
        }
    });
}

function processLocalQuestions(page = 1) {
    let filtered = window.allQuestions || [];

    // Apply filters
    const search = ($('#search-questions').val() || '').toLowerCase();
    const difficulty = $('#filter-difficulty').val();

    if (search) {
        filtered = filtered.filter(
            (q) =>
                (q.question_text || '').toLowerCase().includes(search) ||
                (q.course_name || '').toLowerCase().includes(search) ||
                (q.exam_title || '').toLowerCase().includes(search)
        );
    }

    if (difficulty) {
        filtered = filtered.filter((q) => q.difficulty === difficulty);
    }

    // Pagination
    const limit = parseInt($('#qb-items-per-page').val()) || 10;
    const total = filtered.length;
    const totalPages = Math.ceil(total / limit) || 1;

    // Ensure page is valid
    if (page > totalPages) page = totalPages;
    if (page < 1) page = 1;

    const start = (page - 1) * limit;
    const end = start + limit;
    const pageData = filtered.slice(start, end);

    renderQuestionsTable(pageData);

    const paginationData = {
        page: page,
        pages: totalPages,
        total: total,
        limit: limit
    };
    renderPagination(paginationData);

    $('#select-all-questions').prop('checked', false);
    updateBulkDeleteButton();
}

// Render Table
function renderQuestionsTable(questions) {
    const tbody = $('#questions-table-body');
    tbody.empty();

    if (questions.length === 0) {
        tbody.html(
            '<tr><td colspan="7" class="text-center py-4 text-muted">No questions found matching your criteria</td></tr>'
        );
        return;
    }

    questions.forEach((q) => {
        // Difficulty Badge
        let badgeClass = 'bg-secondary';
        if (q.difficulty === 'easy') badgeClass = 'bg-success';
        if (q.difficulty === 'medium') badgeClass = 'bg-warning text-dark';
        if (q.difficulty === 'hard') badgeClass = 'bg-danger';
        if (q.difficulty === 'expert') badgeClass = 'bg-dark';

        // Question Text (truncate)
        const shortText =
            q.question_text.length > 80
                ? q.question_text.substring(0, 80) + '...'
                : q.question_text;

        const row = `
            <tr>
                <td class="text-center">
                    <div class="form-check d-flex justify-content-center">
                        <input class="form-check-input question-checkbox" type="checkbox" value="${q.id}">
                    </div>
                </td>
                <td>
                    <div class="fw-medium text-dark">${shortText}</div>
                    <small class="text-muted">${q.question_type.replace('_', ' ').toUpperCase()}</small>
                </td>
                <td><span class="badge ${badgeClass}">${q.difficulty || 'Unspecified'}</span></td>
                <td>${q.exam_title || '-'}</td>
                <td>${q.course_name || '-'}</td>
                <td>${q.uploader_name || '-'}</td>
                <td>
                    ${
                        q.avg_score !== null && q.avg_score !== undefined
                            ? `<div class="d-flex align-items-center">
                        <div class="progress flex-grow-1" style="height: 6px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: ${q.avg_score}%"></div>
                        </div>
                        <span class="ms-2 small fw-bold">${Math.round(q.avg_score)}%</span>
                    </div>`
                            : '<span class="text-muted small">No data</span>'
                    }
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary" onclick="editQuestion(${q.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-outline-danger" onclick="deleteQuestion(${q.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
}

// Render Pagination
function renderPagination(pagination) {
    if (!pagination) return;

    const page = Number(pagination.page) || 1;
    const pages = Number(pagination.pages) || 1;
    const total = Number(pagination.total) || 0;
    const limit = Number(pagination.limit) || 10;

    const start = total === 0 ? 0 : (page - 1) * limit + 1;
    const end = Math.min(page * limit, total);

    // Info text
    $('#qb-pagination-info').text(`${start} - ${end} of ${total}`);

    // Pages
    const pagesContainer = $('#qb-pagination-pages');
    pagesContainer.empty();

    // Store total pages for nav buttons
    $('#qb-pagination-nav').data('total-pages', pages);

    // Simple logic: show current page only
    pagesContainer.append(`
        <button type="button" class="pagination-button pagination-page active" data-page="${page}">
            ${page}
        </button>
    `);
}

// Bulk Delete UI Update
function updateBulkDeleteButton() {
    const checkedCount = $('.question-checkbox:checked').length;
    const btn = $('#qb-bulk-delete-btn');

    if (checkedCount > 0) {
        btn.removeClass('d-none');
        if (checkedCount === 1) {
            btn.html('<i class="fas fa-trash me-1"></i>Delete Question');
        } else {
            btn.html(`<i class="fas fa-trash me-1"></i>Delete ${checkedCount} Questions`);
        }
    } else {
        btn.addClass('d-none');
    }
}

// Bulk Delete Action
function bulkDeleteQuestions(ids) {
    $.ajax({
        url: '/NewFolder/faculty/backend/api/questions.php',
        method: 'POST', // Using POST for bulk delete
        data: JSON.stringify({ ids: ids, action: 'bulk_delete' }),
        contentType: 'application/json',
        success: function (response) {
            if (response.success) {
                toastr.success('Questions deleted successfully');
                window.invalidateQbData();
                loadQuestionsEnhanced();
                loadStatistics();
            } else {
                toastr.error(response.message || 'Failed to delete questions');
            }
        },
        error: function (xhr) {
            toastr.error('Error deleting questions');
        }
    });
}

// Delete Single Question
function deleteQuestion(id) {
    Swal.fire({
        title: 'Delete Question?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/NewFolder/faculty/backend/api/questions.php?id=${id}`,
                method: 'DELETE',
                success: function (response) {
                    if (response.success) {
                        toastr.success('Question deleted');
                        window.invalidateQbData();
                        loadQuestionsEnhanced();
                        loadStatistics();
                    } else {
                        toastr.error(response.message || 'Failed to delete');
                    }
                },  
                error: function () {
                    toastr.error('Error deleting question');
                }
            });
        }
    });
}

function initAssignedSubjectCache() {
    const facultyId = document.getElementById('faculty-context')?.dataset?.facultyId || 'unknown';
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

function updateStatistics(stats) {
    if (!stats) return;
    $('#total-questions-count').text(stats.total_questions || 0);
    $('#exams-using-count').text(stats.exams_with_questions || 0);
}

function loadStatistics() {
    $.ajax({
        url: '/NewFolder/faculty/backend/api/questions.php',
        data: { action: 'statistics' },
        success: function (response) {
            if (response.success && response.data.statistics) {
                const s = response.data.statistics;
                $('#total-questions-count').text(s.total_questions || 0);
                $('#exams-using-count').text(s.exams_with_questions || 0);
            }
        }
    });
}

function populateImportSubjects() {
    const sel = $('#import-subject');
    if (sel.length === 0) return;
    const facultyId = document.getElementById('faculty-context')?.dataset?.facultyId || 'unknown';
    const cacheKey = `faculty_subjects:${facultyId}`;
    try {
        const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
        if (
            cached &&
            Array.isArray(cached.items) &&
            cached.items.length > 0 &&
            Date.now() - (cached.timestamp || 0) < 60 * 60 * 1000
        ) {
            sel.empty();
            sel.append('<option value="">Select Subject</option>');
            cached.items.forEach(function (c) {
                const name = c.course_name || c.course || c.course_code || '';
                if (name) sel.append($('<option>').val(name).text(name));
            });
            if (window.assignedSubjectName) {
                sel.val(window.assignedSubjectName);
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
            sel.empty();
            sel.append('<option value="">Select Subject</option>');
            items.forEach(function (c) {
                const name = c.course_name || c.course || c.course_code || '';
                if (name) {
                    sel.append($('<option>').val(name).text(name));
                }
            });
            if (window.assignedSubjectName) {
                sel.val(window.assignedSubjectName);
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

function populateCreateSubject() {
    const sel = $('#qb-subject');
    if (sel.length === 0) return;
    const facultyId = document.getElementById('faculty-context')?.dataset?.facultyId || 'unknown';
    const cacheKey = `faculty_subjects:${facultyId}`;
    try {
        const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
        if (
            cached &&
            Array.isArray(cached.items) &&
            cached.items.length > 0 &&
            Date.now() - (cached.timestamp || 0) < 60 * 60 * 1000
        ) {
            sel.empty();
            cached.items.forEach(function (c) {
                const name = c.course_name || c.course || c.course_code || '';
                if (name) sel.append($('<option>').val(name).text(name));
            });
            const defaultVal = window.assignedSubjectName || sel.find('option').first().val();
            sel.val(defaultVal);
            sel.prop('disabled', true);
        } else if (window.assignedSubjectName) {
            sel.empty();
            sel.append(
                $('<option>').val(window.assignedSubjectName).text(window.assignedSubjectName)
            );
            sel.val(window.assignedSubjectName);
            sel.prop('disabled', true);
        }
    } catch (_) {}
    $.ajax({
        url: '/NewFolder/faculty/backend/api/my_courses.php',
        method: 'GET',
        dataType: 'json',
        xhrFields: { withCredentials: true },
        success: function (resp) {
            const items = (resp && resp.items) || [];
            sel.empty();
            if (items.length === 0) {
                sel.append('<option value="">No assigned subject</option>');
                return;
            }
            items.forEach(function (c) {
                const name = c.course_name || c.course || c.course_code || '';
                if (name) {
                    sel.append($('<option>').val(name).text(name));
                }
            });
            if (window.assignedSubjectName) {
                sel.val(window.assignedSubjectName);
            } else {
                sel.val(sel.find('option').first().val());
            }
            sel.prop('disabled', true);
            try {
                localStorage.setItem(
                    cacheKey,
                    JSON.stringify({ items: items, timestamp: Date.now() })
                );
            } catch (_) {}
        }
    });
}

function initQbOptionRows(forceReset = false) {
    const container = $('#qb-options-container');
    if (forceReset) container.empty();
    if (container.children('.qb-option-row').length === 0) {
        addQbOptionRow('', true);
        addQbOptionRow('');
    }
}

function addQbOptionRow(value = '', isCorrect = false) {
    const index = $('#qb-options-container .qb-option-row').length + 1;
    const row = $(`
        <div class="qb-option-row input-group">
            <span class="input-group-text">
                <input type="radio" name="qb-correct-option" ${isCorrect ? 'checked' : ''}>
            </span>
            <input type="text" class="form-control qb-option-input" placeholder="Choice ${index}">
            <button class="btn btn-outline-danger qb-option-remove" type="button"><i class="fas fa-times"></i></button>
        </div>
    `);

    // Set value programmatically
    row.find('.qb-option-input').val(value);

    row.find('.qb-option-remove').on('click', function () {
        row.remove();
    });
    $('#qb-options-container').append(row);
}

function collectQbOptions() {
    const options = [];
    $('#qb-options-container .qb-option-row').each(function () {
        const text = $(this).find('.qb-option-input').val().trim();
        const isCorrect = $(this).find('input[type="radio"]').is(':checked');
        if (text) {
            options.push({ text: text, is_correct: isCorrect });
        }
    });
    return options;
}

function resetAddQuestionForm() {
    const form = $('#add-question-form');
    if (form.length) form[0].reset();
    $('#qb-options-container').empty();

    // Reset Edit Mode
    $('#question-id').val('');
    $('#modal-add-question-label').text('Add New Question');
    $('#save-question-btn').text('Save Question');
    $('#modal-add-question .text-primary').html(
        '<i class="fas fa-pen-fancy me-2"></i>Create New Question'
    );
}

window.editQuestion = function (id) {
    const modal = new bootstrap.Modal(document.getElementById('modal-add-question'));
    resetAddQuestionForm();

    $('#modal-add-question-label').text('Edit Question');
    $('#save-question-btn').text('Update Question');
    $('#modal-add-question .text-primary').html('<i class="fas fa-edit me-2"></i>Edit Question');

    $.ajax({
        url: '/NewFolder/faculty/backend/api/questions.php',
        method: 'GET',
        data: { action: 'details', question_id: id },
        success: function (response) {
            if (response.success && response.data.question) {
                const q = response.data.question;
                $('#question-id').val(q.id);
                $('#question-text').val(q.question_text);
                $('#points').val(q.points);
                $('#difficulty').val(q.difficulty);
                $('#question-type').val(q.question_type);
                $('#explanation').val(q.explanation || '');

                $('#qb-options-container').empty();
                if (q.options && q.options.length > 0) {
                    q.options.forEach((opt) => {
                        addQbOptionRow(opt.option_text, opt.is_correct == 1);
                    });
                } else {
                    initQbOptionRows(true);
                }
                modal.show();
            } else {
                toastr.error('Failed to fetch question details');
            }
        },
        error: function () {
            toastr.error('Error fetching question details');
        }
    });
};

function loadExamsUsingQuestions() {
    const tbody = $('#exams-using-questions-list');
    tbody.html(
        '<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>'
    );

    $.ajax({
        url: '/NewFolder/faculty/backend/api/questions.php',
        method: 'GET',
        data: { action: 'exams_using_questions' },
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data && response.data.exams) {
                const exams = response.data.exams;
                tbody.empty();

                if (exams.length === 0) {
                    tbody.html(
                        '<tr><td colspan="5" class="text-center py-4 text-muted">No exams are currently using questions from the bank.</td></tr>'
                    );
                    return;
                }

                exams.forEach((exam) => {
                    let dateStr = '-';
                    if (exam.created_at) {
                        try {
                            const date = new Date(exam.created_at);
                            dateStr = date.toLocaleDateString(undefined, {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric'
                            });
                        } catch (e) {
                            console.error('Date parsing error', e);
                        }
                    }

                    const row = `
                        <tr>
                            <td class="fw-medium">${exam.title || 'Untitled Exam'}</td>
                            <td>${exam.course_name || '-'}</td>
                            <td>${exam.faculty_name || '-'}</td>
                            <td class="text-center">
                                <span class="badge bg-primary rounded-pill">${exam.question_count}</span>
                            </td>
                            <td class="text-end text-muted small">${dateStr}</td>
                        </tr>
                    `;
                    tbody.append(row);
                });
            } else {
                tbody.html(
                    '<tr><td colspan="5" class="text-center text-danger py-4">Failed to load exam data.</td></tr>'
                );
            }
        },
        error: function () {
            tbody.html(
                '<tr><td colspan="5" class="text-center text-danger py-4">Error connecting to server.</td></tr>'
            );
        }
    });
}
