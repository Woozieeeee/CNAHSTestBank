/**
 * Faculty Exams Management - Complete Functional Version
 * Integrates with enhanced modal and backend API
 */

(function () {
    'use strict';

    const CONFIG = {
        apiEndpoint: '/NewFolder/faculty/backend/api/exams.php',
        currentPage: 1,
        currentExamId: null,
        filters: {
            status: '',
            subject: '',
            search: '',
            sort: 'date-desc',
            difficulty: ''
        }
    };

    let silentRefreshMode = false;
    let silentRefreshIntervalId = null;

    $(document).ready(function () {
        initComponents();
        loadExams();
        loadStats();
        setupEventListeners();

        document.addEventListener('exam:updated', function () {
            refreshExamsSilently();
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
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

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

        if ($('#exam-date').length) {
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
    }

    function setupEventListeners() {
        let searchTimeout;
        $('#search-exams').on('keyup', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                CONFIG.filters.search = $(this).val();
                CONFIG.currentPage = 1;
                loadExams();
            }, 500);
        });

        $('#filter-status, #filter-subject, #filter-sort').on('change', function () {
            CONFIG.filters.status = $('#filter-status').val();
            CONFIG.filters.subject = $('#filter-subject').val();
            CONFIG.filters.sort = $('#filter-sort').val();
            CONFIG.currentPage = 1;
            loadExams();
        });

        // Difficulty Tab Listener
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            const difficulty = $(e.target).data('difficulty');
            CONFIG.filters.difficulty = difficulty || '';
            CONFIG.currentPage = 1;
            loadExams();
        });

        $('#clear-filters').on('click', function () {
            $('#filter-status, #filter-subject, #filter-sort').val('').trigger('change');
            $('#filter-date-range').val('');
            $('#search-exams').val('');
            // Reset tabs to All
            $('#all-tab').tab('show');
            CONFIG.filters = { status: '', subject: '', search: '', sort: 'date-desc', difficulty: '' };
            CONFIG.currentPage = 1;
            loadExams();
        });

        $('#modal-create-exam').on('show.bs.modal', function () {
            if (!CONFIG.currentExamId) {
                $('#modal-create-exam-label').html(
                    '<i class="fas fa-plus-circle me-2"></i>Create New Exam'
                );
                const hasLocalDraft = !!localStorage.getItem('exam-modal-draft');
                if (!hasLocalDraft && $('#create-exam-form')[0]) {
                    $('#create-exam-form')[0].reset();
                }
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

    async function loadExams() {
        try {
            const params = new URLSearchParams({
                page: CONFIG.currentPage,
                ...CONFIG.filters
            });

            const response = await fetch(`${CONFIG.apiEndpoint}?${params}`);
            const data = await response.json();

            if (data.success) {
                renderExams(data.exams);
                renderPagination(data.pagination);
                updateSubjects(data.subjects);
            } else {
                showError('Failed to load exams: ' + (data.message || 'Unknown error'));
            }
        } catch (error) {
            console.error('[Exams] Load error:', error);
            showError('Error loading exams. Please refresh the page.');
        }
    }

    async function loadStats() {
        try {
            const response = await fetch(CONFIG.apiEndpoint);
            const data = await response.json();

            if (data.success && data.stats) {
                $('#active-exams-count').text(data.stats.active);

                // Update Difficulty Counts in Tabs
                $('#all-count').text(data.stats.total || 0);
                $('#easy-count').text(data.stats.easy || 0);
                $('#medium-count').text(data.stats.medium || 0);
                $('#hard-count').text(data.stats.hard || 0);
                $('#expert-count').text(data.stats.expert || 0);
                $('#archived-count').text(data.stats.archived || 0);

                // Handle Drafts + Local Autosave
                let draftCount = parseInt(data.stats.draft) || 0;
                let draftDetailHtml = `<i class="fas fa-edit text-warning me-1"></i>${data.stats.draft} in progress`;
                const localDraft = localStorage.getItem('exam-modal-draft');

                if (localDraft) {
                    try {
                        // Basic validation that draft is not empty
                        const d = JSON.parse(localDraft);
                        if (d) {
                            // If user requested "1 and 0 only", they likely want to see the local draft count clearly
                            // We add 1 to the DB count to reflect the total available drafts (server + local)
                            draftCount += 1;
                            draftDetailHtml = `<i class="fas fa-edit text-warning me-1"></i>${data.stats.draft} saved + 1 unsaved`;

                            // Make card clickable to restore
                            const draftCard = $('#draft-exams-count').closest('.card');
                            if (draftCard.length) {
                                draftCard.css({ cursor: 'pointer', border: '1px solid #ffc107' });
                                draftCard.attr('title', 'Click to restore unsaved work');
                                draftCard.off('click').on('click', function () {
                                    $('#modal-create-exam').modal('show');
                                });

                                // Optional: Add a visual badge if not present
                                if (
                                    draftCard.find('.card-title').length &&
                                    !draftCard.find('.badge-unsaved').length
                                ) {
                                    draftCard
                                        .find('.card-title')
                                        .append(
                                            '<span class="badge bg-warning text-dark ms-2 badge-unsaved" style="font-size: 0.6em;">Unsaved</span>'
                                        );
                                }
                            }
                        }
                    } catch (e) {
                        console.error('Error parsing local draft', e);
                    }
                } else {
                    // Clean up if no local draft
                    const draftCard = $('#draft-exams-count').closest('.card');
                    if (draftCard.length) {
                        draftCard.css({ cursor: 'default', border: 'none' });
                        draftCard.removeAttr('title');
                        draftCard.off('click');
                        draftCard.find('.badge-unsaved').remove();
                    }
                }

                $('#draft-exams-count').text(draftCount);
                $('#draft-exams-detail').html(draftDetailHtml);

                $('#completed-exams-count').text(data.stats.completed);
                $('#total-exams-count').text(data.stats.total);

                $('#active-exams-detail').html(
                    `<i class="fas fa-check-circle text-success me-1"></i>${data.stats.active} currently running`
                );
                // Draft detail handled above
                $('#completed-exams-detail').html(
                    `<i class="fas fa-calendar-check text-info me-1"></i>${data.stats.completed} finished`
                );
                $('#total-exams-detail').html(
                    `<i class="fas fa-file-alt text-primary me-1"></i>${data.stats.total} total`
                );
            }
        } catch (error) {
            console.error('[Exams] Stats error:', error);
        }
    }

    function renderExams(exams) {
        // Determine which tbody to populate based on active tab or difficulty filter
        let targetId = 'all-exams-table-body';
        const difficulty = CONFIG.filters.difficulty;
        
        if (difficulty) {
            targetId = `${difficulty}-exams-table-body`;
        } else {
            // Check active tab just in case filter logic missed it (fallback)
            const activeTab = $('button[data-bs-toggle="tab"].active');
            if (activeTab.length) {
                const tabDiff = activeTab.data('difficulty');
                if (tabDiff) {
                     targetId = `${tabDiff}-exams-table-body`;
                }
            }
        }
        
        const tbody = $(`#${targetId}`);
        if (!tbody.length) {
            console.error('Target tbody not found:', targetId);
            return; // Safety check
        }

        if (!exams || exams.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No exams found</p>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-create-exam">
                            <i class="fas fa-plus me-2"></i>Create Your First Exam
                        </button>
                    </td>
                </tr>
            `);
            return;
        }

        const rows = exams
            .map(
                (exam) => `
            <tr>
                <td><strong>${escapeHtml(exam.title)}</strong></td>
                <td>${escapeHtml(exam.subject || 'N/A')}</td>
                <td><span class="badge bg-light text-dark border">${escapeHtml(exam.difficulty_level || 'N/A')}</span></td>
                <td>${exam.required_pass_rate ? exam.required_pass_rate + '%' : 'N/A'}</td>
                <td>${exam.start_time || 'Not scheduled'}</td>
                <td>${exam.duration} min</td>
                <td><span class="badge bg-${getStatusColor(exam.status)}">${exam.status}</span></td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary" onclick="window.examManager.editExam(${exam.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-outline-info" onclick="window.examManager.viewExam(${exam.id})" title="View">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-outline-danger" onclick="window.examManager.deleteExam(${exam.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `
            )
            .join('');

        tbody.html(rows);
    }

    function renderPagination(pagination) {
        if (!pagination || pagination.total_pages <= 1) {
            $('.pagination').parent().hide();
            return;
        }

        $('.pagination').parent().show();
        const { current_page, total_pages } = pagination;
        const totalExams = pagination.total_exams || 0;
        const perPage = pagination.per_page || 9;
        
        // Update pagination info text
        const start = (current_page - 1) * perPage + 1;
        const end = Math.min(start + perPage - 1, totalExams);
        $('#paginationInfo').text(`${start} - ${end} of ${totalExams}`);

        let html = '';

        html += `<li class="page-item ${current_page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${current_page - 1}">Previous</a>
        </li>`;

        for (let i = 1; i <= total_pages; i++) {
            if (i === 1 || i === total_pages || (i >= current_page - 2 && i <= current_page + 2)) {
                html += `<li class="page-item ${i === current_page ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>`;
            } else if (i === current_page - 3 || i === current_page + 3) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        html += `<li class="page-item ${current_page === total_pages ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${current_page + 1}">Next</a>
        </li>`;

        $('.pagination').html(html);

        $('.pagination a').on('click', function (e) {
            e.preventDefault();
            const page = parseInt($(this).data('page'));
            if (page && page !== CONFIG.currentPage) {
                CONFIG.currentPage = page;
                loadExams();
            }
        });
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
        const examId = CONFIG.currentExamId;

        const data = {
            title: $('#exam-title').val().trim(),
            subject: $('#subject').val(),
            category: $('#exam-category').val(),
            description: $('#exam-description').val().trim(),
            start_time: $('#exam-date').val(),
            duration: parseInt($('#exam-duration').val()) || 60,
            instructions: $('#exam-instructions').val().trim(),
            shuffle_questions: $('#shuffle-questions').is(':checked'),
            shuffle_options: $('#shuffle-options').is(':checked'),
            prevent_backtracking: $('#prevent-backtracking').is(':checked'),
            show_results_after: $('#show-results-after').is(':checked'),
            show_correct_answers: $('#show-correct-answers').is(':checked'),
            allow_review: $('#allow-review').is(':checked'),
            disable_copy_paste: $('#disable-copy-paste').is(':checked'),
            fullscreen_mode: $('#fullscreen-mode').is(':checked'),
            detect_tab_switch: $('#detect-tab-switch').is(':checked'),
            status: status
        };

        // Validation
        if (!data.title || data.title.length < 3) {
            showError('Exam title must be at least 3 characters');
            return;
        }

        if (!data.subject) {
            showError('Please select a subject');
            return;
        }

        if (!data.start_time) {
            showError('Please select a start date and time');
            return;
        }

        try {
            const method = examId ? 'PUT' : 'POST';
            if (examId) data.id = examId;

            const response = await fetch(CONFIG.apiEndpoint, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                showSuccess(result.message);
                $('#modal-create-exam').modal('hide');
                CONFIG.currentExamId = null;

                // Clear local draft on successful save
                localStorage.removeItem('exam-modal-draft');

                loadExams();
                loadStats();
            } else {
                showError(result.message);
            }
        } catch (error) {
            console.error('[Exams] Save error:', error);
            showError('Error saving exam. Please try again.');
        }
    }

    async function editExam(examId) {
        try {
            const response = await fetch(`${CONFIG.apiEndpoint}?id=${examId}`);
            const data = await response.json();

            if (data.success && data.exam) {
                const exam = data.exam;
                CONFIG.currentExamId = examId;

                // Populate form
                $('#exam-title').val(exam.title);
                $('#subject').val(exam.subject).trigger('change');
                $('#exam-category').val(exam.category);
                $('#exam-description').val(exam.description);
                $('#exam-date').val(exam.start_time);
                $('#exam-duration').val(exam.duration);
                $('#exam-instructions').val(exam.instructions);

                // Update modal title
                $('#modal-create-exam-label').html('<i class="fas fa-edit me-2"></i>Edit Exam');

                // Show modal
                $('#modal-create-exam').modal('show');
            } else {
                showError('Failed to load exam details');
            }
        } catch (error) {
            console.error('[Exams] Edit error:', error);
            showError('Error loading exam. Please try again.');
        }
    }

    function viewExam(examId) {
        window.location.href = `/NewFolder/faculty/frontend/views/exams/view.php?id=${examId}`;
    }

    async function deleteExam(examId) {
        const result = await Swal.fire({
            title: 'Delete Exam?',
            text: 'This action cannot be undone. All associated data will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel'
        });

        if (!result.isConfirmed) return;

        try {
            const response = await fetch(`${CONFIG.apiEndpoint}?id=${examId}`, {
                method: 'DELETE'
            });

            const data = await response.json();

            if (data.success) {
                showSuccess('Exam deleted successfully');
                loadExams();
                loadStats();
            } else {
                showError(data.message);
            }
        } catch (error) {
            console.error('[Exams] Delete error:', error);
            showError('Error deleting exam. Please try again.');
        }
    }

    function getStatusColor(status) {
        const colors = {
            active: 'success',
            draft: 'warning',
            scheduled: 'info',
            archived: 'secondary'
        };
        return colors[status] || 'secondary';
    }

    function escapeHtml(text) {
        if (!text) return '';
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
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });
    }

    function showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message,
            confirmButtonColor: '#5a4fcf'
        });
    }

    // Expose functions globally
    window.examManager = {
        editExam,
        viewExam,
        deleteExam,
        saveExam
    };

    // Connect modal save buttons
    $(document).on('click', '#save-draft-btn', () => saveExam('draft'));
    $(document).on('click', '#save-publish-btn', () => saveExam('active'));
})();
