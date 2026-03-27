$(document).ready(function () {
    // Global variable for pagination
    window.ITEMS_PER_PAGE = 10;

    // Initialize select2 elements
    $('.select2').select2({
        theme: 'bootstrap4'
    });

    // Initialize date range picker
    $('#date-range').daterangepicker({
        locale: {
            format: 'YYYY-MM-DD'
        }
    });

    // Load initial data
    loadGradingOverview();
    loadExamsAndSubjects();
    loadSubmissions();

    // Setup event listeners
    $('#apply-filters').click(function () {
        loadSubmissions();
    });

    $('#clear-filters').click(function () {
        $('#filter-exam').val('').trigger('change');
        $('#filter-subject').val('').trigger('change');
        $('#filter-status').val('').trigger('change');
        $('#date-range').val('');
        loadSubmissions();
    });

    $('#search-btn').click(function () {
        loadSubmissions();
    });

    $('#search-submissions').keypress(function (e) {
        if (e.which == 13) {
            loadSubmissions();
            return false;
        }
    });

    // Batch action buttons
    $('#batch-grade-btn').click(function () {
        showBatchGradeModal();
    });

    $('#batch-publish').click(function () {
        batchPublishGrades();
    });

    $('#batch-export').click(function () {
        exportGradingResults();
    });

    $('#batch-flag').click(function () {
        batchFlagSubmissions();
    });

    // Flag button toggle
    $('#flag-submission-btn').click(function () {
        const checkbox = $('#flag-submission');
        checkbox.prop('checked', !checkbox.prop('checked'));
        updateFlagButtonState();
    });

    // Grade submission modal save button
    $('#save-grades-btn').click(function () {
        saveGrades();
    });

    // Batch grade modal confirm button
    $('#apply-batch-grades').click(function () {
        applyBatchGrades();
    });
});

// Load grading overview statistics
function loadGradingOverview() {
    $.ajax({
        url: '../../backend/api/get_grading_overview.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                $('#pending-grading-count').text(response.data.pending || 0);
                $('#graded-count').text(response.data.graded || 0);
                $('#partial-graded-count').text(response.data.partially_graded || 0);
                $('#flagged-count').text(response.data.flagged || 0);
            } else {
                toastr.error('Failed to load grading overview');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading grading overview: ' + error);
        }
    });
}

// Load exams and subjects for filters
function loadExamsAndSubjects() {
    // Load exams
    $.ajax({
        url: '../../backend/api/get_completed_exams.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                const examSelect = $('#filter-exam');
                examSelect.find('option:not(:first)').remove();

                response.data.forEach(function (exam) {
                    examSelect.append(`<option value="${exam.id}">${exam.title}</option>`);
                });
            } else {
                toastr.error('Failed to load exams');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading exams: ' + error);
        }
    });

    // Load subjects
    $.ajax({
        url: '../../backend/api/get_subjects.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                const subjectSelect = $('#filter-subject');
                subjectSelect.find('option:not(:first)').remove();

                response.data.forEach(function (subject) {
                    subjectSelect.append(`<option value="${subject.id}">${subject.name}</option>`);
                });
            } else {
                toastr.error('Failed to load subjects');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading subjects: ' + error);
        }
    });
}

// Load submissions based on filters
function loadSubmissions(page = 1) {
    // Get filter values
    const filters = {
        exam_id: $('#filter-exam').val(),
        subject_id: $('#filter-subject').val(),
        status: $('#filter-status').val(),
        date_range: $('#date-range').val(),
        search: $('#search-submissions').val(),
        page: page
    };

    // URL param filters (student/course)
    const urlParams = new URLSearchParams(window.location.search);
    const studentId = urlParams.get('student_id');
    const courseId = urlParams.get('course_id');
    if (studentId) filters.student_id = studentId;
    if (courseId) filters.course_id = courseId;

    // Show loading indicator
    $('#submissions-table-body').html(
        '<tr><td colspan="9" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading submissions...</td></tr>'
    );

    // Load submissions
    $.ajax({
        url: '../../backend/api/get_submissions.php',
        method: 'GET',
        data: filters,
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                renderSubmissionsTable(response.data);
                renderPagination(response.pagination);
            } else {
                toastr.error('Failed to load submissions');
                $('#submissions-table-body').html(
                    '<tr><td colspan="9" class="text-center">Failed to load submissions</td></tr>'
                );
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading submissions: ' + error);
            $('#submissions-table-body').html(
                '<tr><td colspan="9" class="text-center">Error loading submissions</td></tr>'
            );
        }
    });
}

// Render submissions table
function renderSubmissionsTable(submissions) {
    const tableBody = $('#submissions-table-body');
    tableBody.empty();

    if (submissions.length === 0) {
        tableBody.append('<tr><td colspan="9" class="text-center">No submissions found</td></tr>');
        return;
    }

    submissions.forEach(function (submission) {
        // Format status as a badge
        let statusBadge = '';
        switch (submission.status) {
            case 'pending':
                statusBadge = '<span class="badge badge-info">Pending</span>';
                break;
            case 'partially_graded':
                statusBadge = '<span class="badge badge-warning">Partially Graded</span>';
                break;
            case 'graded':
                statusBadge = '<span class="badge badge-success">Graded</span>';
                break;
            case 'flagged':
                statusBadge = '<span class="badge badge-danger">Flagged</span>';
                break;
            case 'terminated':
                statusBadge = '<span class="badge badge-danger">Terminated</span>';
                break;
            default:
                statusBadge = `<span class="badge badge-secondary">${submission.status}</span>`;
        }

        const row = `
            <tr>
                <td>
                    <div class="custom-control custom-checkbox">
                        <input class="custom-control-input submission-checkbox" type="checkbox" id="submission-${submission.id}" data-id="${submission.id}">
                        <label for="submission-${submission.id}" class="custom-control-label">${submission.id}</label>
                    </div>
                </td>
                <td>${submission.student_name}</td>
                <td>${submission.exam_title}</td>
                <td>${submission.subject_name}</td>
                <td>${formatDateTime(submission.submission_date)}</td>
                <td>${submission.auto_graded_score} / ${submission.auto_graded_total}</td>
                <td>${submission.essay_count} questions</td>
                <td>${statusBadge}</td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-primary grade-submission" data-id="${submission.id}" title="Grade">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-success publish-grade" data-id="${submission.id}" title="Publish" ${submission.status !== 'graded' ? 'disabled' : ''}>
                            <i class="fas fa-globe"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;

        tableBody.append(row);
    });

    // Add event listeners for action buttons
    $('.grade-submission').click(function () {
        gradeSubmission($(this).data('id'));
    });

    $('.publish-grade').click(function () {
        if (!$(this).prop('disabled')) {
            publishGrade($(this).data('id'));
        }
    });

    // Select all checkbox
    $('#select-all-submissions').change(function () {
        $('.submission-checkbox').prop('checked', this.checked);
    });
}

// Render pagination
function renderPagination(pagination) {
    const infoEl = document.getElementById('grading-pagination-info');
    const pagesContainer = document.getElementById('grading-pagination-pages');
    const navContainer = document.getElementById('grading-pagination-nav');
    const pageSizeSelect = document.getElementById('grading-items-per-page');
    if (!infoEl || !pagesContainer || !navContainer || !pageSizeSelect || !pagination) return;

    const current = Number(pagination.current_page || 1);
    const totalPages = Number(pagination.total_pages || 1);
    const perPage = Number(pagination.per_page || pageSizeSelect.value || 10);
    const total = Number(pagination.total || 0);

    const start = total === 0 ? 0 : (current - 1) * perPage + 1;
    const end = Math.min(current * perPage, total);
    infoEl.textContent = `${start} - ${end} of ${total}`;

    // Render page chips
    pagesContainer.innerHTML = '';
    const maxButtons = 5;
    let startPage = Math.max(1, current - 2);
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    if (endPage - startPage < maxButtons - 1) {
        startPage = Math.max(1, endPage - maxButtons + 1);
    }

    function createPageButton(page, label = null, disabled = false, extraClass = '') {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `pagination-page ${extraClass}`.trim();
        btn.textContent = label ?? String(page);
        btn.disabled = disabled;
        if (!disabled && !extraClass.includes('is-ellipsis')) {
            btn.addEventListener('click', () => {
                loadSubmissions(page);
            });
        }
        return btn;
    }

    if (startPage > 1) {
        pagesContainer.appendChild(createPageButton(1));
        if (startPage > 2) {
            pagesContainer.appendChild(createPageButton(current, '…', true, 'is-ellipsis'));
        }
    }
    for (let p = startPage; p <= endPage; p++) {
        const btn = createPageButton(p);
        if (p === current) {
            btn.classList.add('is-active');
            btn.disabled = true;
        }
        pagesContainer.appendChild(btn);
    }
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            pagesContainer.appendChild(createPageButton(current, '…', true, 'is-ellipsis'));
        }
        pagesContainer.appendChild(createPageButton(totalPages));
    }

    // Nav state
    const firstBtn = navContainer.querySelector('[data-action="first"]');
    const prevBtn = navContainer.querySelector('[data-action="prev"]');
    const nextBtn = navContainer.querySelector('[data-action="next"]');
    const lastBtn = navContainer.querySelector('[data-action="last"]');
    const isFirst = current === 1;
    const isLast = current === totalPages;
    [firstBtn, prevBtn].forEach((b) => b && (b.disabled = isFirst));
    [nextBtn, lastBtn].forEach((b) => b && (b.disabled = isLast));

    navContainer.addEventListener(
        'click',
        (event) => {
            const btn = event.target.closest('.pagination-button');
            if (!btn || btn.disabled) return;
            const action = btn.dataset.action;
            const target =
                action === 'first'
                    ? 1
                    : action === 'prev'
                      ? Math.max(1, current - 1)
                      : action === 'next'
                        ? Math.min(totalPages, current + 1)
                        : totalPages;
            loadSubmissions(target);
        },
        { once: true }
    );

    pageSizeSelect.addEventListener(
        'change',
        () => {
            loadSubmissions(1);
        },
        { once: true }
    );
}

// Grade submission
function gradeSubmission(submissionId) {
    // Load submission details for grading
    $.ajax({
        url: '../../backend/api/get_submission_details.php',
        method: 'GET',
        data: { submission_id: submissionId },
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                populateGradingModal(response.data);
                $('#modal-grade-submission').modal('show');
            } else {
                toastr.error('Failed to load submission details');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading submission details: ' + error);
        }
    });
}

// View submission (read-only mode)
function viewSubmission(submissionId) {
    // Similar to grade submission but set form fields to readonly
    $.ajax({
        url: '../../backend/api/get_submission_details.php',
        method: 'GET',
        data: { submission_id: submissionId },
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                populateGradingModal(response.data, true); // true for readonly
                $('#modal-grade-submission').modal('show');
            } else {
                toastr.error('Failed to load submission details');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading submission details: ' + error);
        }
    });
}

// Populate grading modal with submission data
function populateGradingModal(submission, readonly = false) {
    // Set submission info
    $('#student-name').text(submission.student_name);
    $('#exam-title').text(submission.exam_title);
    $('#submission-date').text(formatDateTime(submission.submission_date));
    $('#time-taken').text(formatDuration(submission.time_taken));

    // Set scores
    $('#auto-graded-score').text(
        `${submission.auto_graded_score} / ${submission.auto_graded_total}`
    );
    $('#manual-grading-score').text(
        `${submission.manual_graded_score} / ${submission.manual_graded_total}`
    );
    $('#total-score').text(`${submission.total_score} / ${submission.total_possible}`);

    // Set flag checkbox
    $('#flag-submission').prop('checked', submission.status === 'flagged');

    // Disable elements if in readonly mode
    if (readonly) {
        $('#flag-submission').prop('disabled', true);
        $('#save-grades').hide();
    } else {
        $('#flag-submission').prop('disabled', false);
        $('#save-grades').show();
    }

    // Store submission ID for saving
    $('#save-grades').data('id', submission.id);

    // Clear and rebuild tabs and content
    const tabsContainer = $('#essay-questions-tabs');
    const tabContent = $('#essay-questions-content');

    tabsContainer.empty();
    tabContent.empty();

    // Add tabs and content for each essay question
    submission.essay_questions.forEach(function (question, index) {
        const isActive = index === 0;
        const questionId = `question-${question.id}`;

        // Add tab
        tabsContainer.append(`
            <li class="nav-item">
                <a class="nav-link ${isActive ? 'active' : ''}" id="tab-${questionId}" data-toggle="pill" 
                   href="#content-${questionId}" role="tab" aria-controls="content-${questionId}" 
                   aria-selected="${isActive ? 'true' : 'false'}">
                    Question ${index + 1}
                </a>
            </li>
        `);

        // Add tab content
        tabContent.append(`
            <div class="tab-pane fade ${isActive ? 'show active' : ''}" id="content-${questionId}" 
                 role="tabpanel" aria-labelledby="tab-${questionId}">
                 
                <div class="question-box mb-3">
                    <h5>Question:</h5>
                    <div class="p-3 bg-light rounded">${question.question_text}</div>
                </div>
                
                <div class="answer-box mb-3">
                    <h5>Student Answer:</h5>
                    <div class="p-3 bg-light rounded">${question.student_answer}</div>
                </div>
                
                ${
                    question.sample_answer
                        ? `
                <div class="sample-answer-box mb-3">
                    <h5>Sample Answer:</h5>
                    <div class="p-3 bg-light rounded">${question.sample_answer}</div>
                </div>`
                        : ''
                }
                
                <div class="grading-box">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="score-${questionId}">Score:</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="score-${questionId}" 
                                           name="scores[${question.id}]" min="0" max="${question.max_score}" 
                                           value="${question.score || 0}" ${readonly ? 'readonly' : ''}>
                                    <div class="input-group-append">
                                        <span class="input-group-text">/ ${question.max_score}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="feedback-${questionId}">Feedback:</label>
                        <textarea class="form-control" id="feedback-${questionId}" name="feedback[${question.id}]" 
                                  rows="3" ${readonly ? 'readonly' : ''}>${question.feedback || ''}</textarea>
                    </div>
                </div>
            </div>
        `);
    });
}

// Save grades
function saveGrades() {
    const submissionId = $('#save-grades').data('id');
    const isFlagged = $('#flag-submission').prop('checked');

    // Collect scores and feedback
    const grades = {
        submission_id: submissionId,
        flagged: isFlagged,
        question_grades: []
    };

    // Get all score inputs
    $('input[name^="scores["]').each(function () {
        const questionId = $(this)
            .attr('name')
            .match(/\[(\d+)\]/)[1];
        const score = $(this).val();
        const feedback = $(`textarea[name="feedback[${questionId}]"]`).val();

        grades.question_grades.push({
            question_id: questionId,
            score: score,
            feedback: feedback
        });
    });

    // Save grades
    $.ajax({
        url: '../../backend/api/save_grades.php',
        method: 'POST',
        dataType: 'json',
        data: grades,
        success: function (response) {
            if (response.status === 'success') {
                toastr.success('Grades saved successfully');
                $('#modal-grade-submission').modal('hide');

                // Reload grading overview and submissions
                loadGradingOverview();
                loadSubmissions();
            } else {
                toastr.error(response.message || 'Failed to save grades');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error saving grades: ' + error);
        }
    });
}

// Show batch grade modal
function showBatchGradeModal() {
    // Get selected submissions
    const selectedSubmissions = getSelectedSubmissions();

    if (selectedSubmissions.length === 0) {
        toastr.warning('Please select at least one submission to grade');
        return;
    }

    // Set count in modal
    $('#batch-grade-count').text(selectedSubmissions.length);

    // Get common essay questions for selected submissions
    $.ajax({
        url: '../../backend/api/get_common_essay_questions.php',
        method: 'POST',
        dataType: 'json',
        data: { submission_ids: selectedSubmissions },
        success: function (response) {
            if (response.status === 'success') {
                const questionSelect = $('#batch-question-select');
                questionSelect.empty();

                if (response.data.length === 0) {
                    questionSelect.append(
                        '<option value="">No common essay questions found</option>'
                    );
                    $('#batch-score').prop('disabled', true);
                    $('#batch-feedback').prop('disabled', true);
                    $('#confirm-batch-grade').prop('disabled', true);
                } else {
                    response.data.forEach(function (question) {
                        questionSelect.append(
                            `<option value="${question.id}" data-max="${question.max_score}">Question: ${question.question_text.substring(0, 50)}...</option>`
                        );
                    });
                    $('#batch-score').prop('disabled', false);
                    $('#batch-feedback').prop('disabled', false);
                    $('#confirm-batch-grade').prop('disabled', false);

                    // Update max score when question is selected
                    updateBatchMaxScore();
                }

                $('#modal-batch-grade').modal('show');
            } else {
                toastr.error('Failed to load common essay questions');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading common essay questions: ' + error);
        }
    });

    // Update max score when question selection changes
    $('#batch-question-select').change(function () {
        updateBatchMaxScore();
    });
}

// Update max score for batch grading
function updateBatchMaxScore() {
    const selectedOption = $('#batch-question-select option:selected');
    const maxScore = selectedOption.data('max') || 0;

    $('#batch-max-score').text(maxScore);
    $('#batch-score').attr('max', maxScore);
}

// Apply batch grades
function applyBatchGrades() {
    const selectedSubmissions = getSelectedSubmissions();
    const questionId = $('#batch-question-select').val();
    const score = $('#batch-score').val();
    const feedback = $('#batch-feedback').val();

    if (!questionId) {
        toastr.warning('Please select a question');
        return;
    }

    if (!score) {
        toastr.warning('Please enter a score');
        return;
    }

    // Apply batch grades
    $.ajax({
        url: '../../backend/api/apply_batch_grades.php',
        method: 'POST',
        dataType: 'json',
        data: {
            submission_ids: selectedSubmissions,
            question_id: questionId,
            score: score,
            feedback: feedback
        },
        success: function (response) {
            if (response.status === 'success') {
                toastr.success(`Grades applied to ${response.data.updated_count} submissions`);
                $('#modal-batch-grade').modal('hide');

                // Reset form
                $('#batch-score').val('');
                $('#batch-feedback').val('');

                // Reload grading overview and submissions
                loadGradingOverview();
                loadSubmissions();
            } else {
                toastr.error(response.message || 'Failed to apply batch grades');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error applying batch grades: ' + error);
        }
    });
}

// Publish a single grade
function publishGrade(submissionId) {
    if (confirm('Are you sure you want to publish this grade? The student will be notified.')) {
        $.ajax({
            url: '../../backend/api/publish_grades.php',
            method: 'POST',
            dataType: 'json',
            data: { submission_ids: [submissionId] },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success('Grade published successfully');
                    loadSubmissions();
                } else {
                    toastr.error(response.message || 'Failed to publish grade');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error publishing grade: ' + error);
            }
        });
    }
}

// Batch publish grades
function batchPublishGrades() {
    const selectedSubmissions = getSelectedSubmissions();

    if (selectedSubmissions.length === 0) {
        toastr.warning('Please select at least one submission to publish');
        return;
    }

    if (
        confirm(
            `Are you sure you want to publish grades for ${selectedSubmissions.length} submissions? The students will be notified.`
        )
    ) {
        $.ajax({
            url: '../../backend/api/publish_grades.php',
            method: 'POST',
            dataType: 'json',
            data: { submission_ids: selectedSubmissions },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success(
                        `Grades published for ${response.data.published_count} submissions`
                    );
                    loadSubmissions();
                } else {
                    toastr.error(response.message || 'Failed to publish grades');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error publishing grades: ' + error);
            }
        });
    }
}

// Batch flag submissions
function batchFlagSubmissions() {
    const selectedSubmissions = getSelectedSubmissions();

    if (selectedSubmissions.length === 0) {
        toastr.warning('Please select at least one submission to flag');
        return;
    }

    if (
        confirm(
            `Are you sure you want to flag ${selectedSubmissions.length} submissions for review?`
        )
    ) {
        $.ajax({
            url: '../../backend/api/flag_submissions.php',
            method: 'POST',
            dataType: 'json',
            data: { submission_ids: selectedSubmissions },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success(`${response.data.flagged_count} submissions flagged for review`);
                    loadGradingOverview();
                    loadSubmissions();
                } else {
                    toastr.error(response.message || 'Failed to flag submissions');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error flagging submissions: ' + error);
            }
        });
    }
}

// Export grading results
function exportGradingResults() {
    const selectedSubmissions = getSelectedSubmissions();

    if (selectedSubmissions.length === 0) {
        // Get current filter values for export without selection
        const filters = {
            exam_id: $('#filter-exam').val(),
            subject_id: $('#filter-subject').val(),
            status: $('#filter-status').val(),
            date_range: $('#date-range').val(),
            search: $('input[name="table_search"]').val()
        };

        // Open export URL in new tab
        const queryParams = $.param(filters);
        window.open(`../../backend/api/export_grades.php?${queryParams}`, '_blank');
    } else {
        // Export only selected submissions
        const form = $('<form>', {
            method: 'POST',
            action: '../../backend/api/export_grades.php',
            target: '_blank'
        }).appendTo('body');

        // Add submission IDs as hidden fields
        selectedSubmissions.forEach(function (id) {
            $('<input>')
                .attr({
                    type: 'hidden',
                    name: 'submission_ids[]',
                    value: id
                })
                .appendTo(form);
        });

        // Submit form
        form.submit().remove();
    }
}

// Get selected submission IDs
function getSelectedSubmissions() {
    const selectedIds = [];

    $('.submission-checkbox:checked').each(function () {
        selectedIds.push($(this).data('id'));
    });

    return selectedIds;
}

// Format date and time
function formatDateTime(dateTimeString) {
    const date = new Date(dateTimeString);
    return (
        date.toLocaleDateString() +
        ' ' +
        date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    );
}

// Format duration in minutes to hours and minutes
function formatDuration(minutes) {
    if (minutes < 60) {
        return minutes + ' min';
    }

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;

    return hours + ' hr ' + (remainingMinutes > 0 ? remainingMinutes + ' min' : '');
}
