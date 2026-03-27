(function () {
    'use strict';

    const API_URL = '/NewFolder/faculty/backend/api/exams.php';
    const modalEl = document.getElementById('modal-edit-exam');
    if (!modalEl) {
        console.error('[EXAM EDIT MODAL] Modal element not found');
        return;
    }

    const formEl = document.getElementById('edit-exam-form');
    const saveBtn = document.getElementById('edit-exam-save-btn');
    const difficultyMenu = document.getElementById('edit-difficulty-menu');
    const difficultyDisplay = document.getElementById('edit-difficulty-display');
    const difficultyInput = document.getElementById('edit-exam-difficulty');
    const difficultyError = document.getElementById('edit-difficulty-error');

    let modalInstance = null;
    let currentExamId = null;
    let isSaving = false;

    function getModalInstance() {
        if (!modalInstance) {
            modalInstance = new bootstrap.Modal(modalEl);
        }
        return modalInstance;
    }

    function setDifficulty(value, label) {
        if (!difficultyInput) return;
        difficultyInput.value = value;
        difficultyInput.dataset.value = value;
        if (difficultyDisplay) difficultyDisplay.textContent = label;
        if (difficultyError) difficultyError.style.display = 'none';
        const btn = document.getElementById('edit-difficulty-btn');
        if (btn) {
            btn.classList.add('is-valid');
            btn.classList.remove('is-invalid');
            btn.style.borderColor = '#28a745';
            btn.style.backgroundColor = '#f0f9f0';
            btn.style.color = '#155724';
        }
    }

    if (difficultyMenu) {
        difficultyMenu.querySelectorAll('.dropdown-item').forEach((item) => {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                const value = this.getAttribute('data-value');
                const label = this.textContent.trim();
                setDifficulty(value, label);
            });
        });
    }

    function formatDateForInput(dateStr) {
        if (!dateStr) return '';
        const dt = new Date(dateStr.replace(' ', 'T'));
        if (Number.isNaN(dt.getTime())) {
            return dateStr.replace(' ', 'T');
        }
        const pad = (n) => String(n).padStart(2, '0');
        return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
    }

    function formatDateForServer(inputValue) {
        if (!inputValue) return '';
        // inputValue is in YYYY-MM-DDTHH:MM format
        return inputValue.replace('T', ' ');
    }

    async function fetchExam(examId) {
        const res = await fetch(`${API_URL}?id=${examId}`, { credentials: 'include' });
        if (!res.ok) {
            throw new Error('Failed to load exam');
        }
        const data = await res.json();
        if (!data.success || !data.exam) {
            throw new Error(data.message || 'Exam not found');
        }
        return data.exam;
    }

    function populateForm(exam) {
        formEl.reset();
        document.getElementById('edit-exam-id').value = exam.id;
        document.getElementById('edit-exam-title').value = exam.title || '';
        document.getElementById('edit-exam-status').value = exam.status || 'draft';
        const examDifficulty = exam.difficulty_level || 'easy';
        const examDefaultPassRate = examDifficulty === 'easy' ? 60 : 70;
        document.getElementById('edit-required-pass-rate').value =
            exam.required_pass_rate || examDefaultPassRate;
        document.getElementById('edit-exam-duration').value = exam.duration || 60;
        document.getElementById('edit-exam-date').value = formatDateForInput(exam.start_time);
        document.getElementById('edit-exam-description').value = exam.description || '';
        document.getElementById('edit-exam-instructions').value = exam.instructions || '';

        const sectionField = document.getElementById('edit-exam-section');
        const sectionIdField = document.getElementById('edit-exam-section-id');
        if (sectionField) {
            const code = exam.section_code ? ` (${exam.section_code})` : '';
            sectionField.value = exam.section_name ? `${exam.section_name}${code}` : 'Not assigned';
        }
        if (sectionIdField) {
            sectionIdField.value = exam.section_id || '';
        }

        const diffMap = { easy: 'Easy', medium: 'Medium', hard: 'Hard', expert: 'Expert' };
        const diffLabel = diffMap[exam.difficulty_level] || 'Select Difficulty';
        setDifficulty(exam.difficulty_level || '', diffLabel);

        // Settings
        document.getElementById('edit-shuffle-questions').checked = !!exam.shuffle_questions;
        document.getElementById('edit-shuffle-options').checked = !!exam.shuffle_options;
        document.getElementById('edit-prevent-backtracking').checked = !!exam.prevent_backtracking;
        document.getElementById('edit-show-results-after').checked = !!exam.show_results_after;
        document.getElementById('edit-show-correct-answers').checked = !!exam.show_correct_answers;
        document.getElementById('edit-allow-review').checked = !!exam.allow_review;

        // Security
        document.getElementById('edit-disable-copy-paste').checked = !!exam.disable_copy_paste;
        document.getElementById('edit-fullscreen-mode').checked = !!exam.fullscreen_mode;
        document.getElementById('edit-detect-tab-switch').checked = !!exam.detect_tab_switch;
    }

    function validateForm() {
        if (!formEl) return false;
        const title = document.getElementById('edit-exam-title').value.trim();
        const passRate = Number(document.getElementById('edit-required-pass-rate').value);
        const duration = Number(document.getElementById('edit-exam-duration').value);
        const dateValue = document.getElementById('edit-exam-date').value;
        const difficulty = difficultyInput.value.trim();

        if (!title || title.length < 3) {
            Swal.fire(
                'Validation Error',
                'Please enter a valid exam title (3-255 characters).',
                'warning'
            );
            return false;
        }
        if (passRate < 0 || passRate > 100 || Number.isNaN(passRate)) {
            Swal.fire('Validation Error', 'Pass rate must be between 0 and 100.', 'warning');
            return false;
        }
        if (duration < 5 || duration > 480 || Number.isNaN(duration)) {
            Swal.fire('Validation Error', 'Duration must be between 5 and 480 minutes.', 'warning');
            return false;
        }
        if (!dateValue) {
            Swal.fire('Validation Error', 'Please select a start date and time.', 'warning');
            return false;
        }
        if (!difficulty) {
            if (difficultyError) difficultyError.style.display = 'block';
            const btn = document.getElementById('edit-difficulty-btn');
            if (btn) {
                btn.classList.add('is-invalid');
                btn.classList.remove('is-valid');
            }
            Swal.fire('Validation Error', 'Please choose a difficulty level.', 'warning');
            return false;
        }
        return true;
    }

    async function saveChanges() {
        if (isSaving) return;
        if (!validateForm()) return;

        isSaving = true;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

        const payload = {
            id: currentExamId,
            title: document.getElementById('edit-exam-title').value.trim(),
            status: document.getElementById('edit-exam-status').value,
            required_pass_rate: Number(document.getElementById('edit-required-pass-rate').value),
            duration: Number(document.getElementById('edit-exam-duration').value),
            start_time: formatDateForServer(document.getElementById('edit-exam-date').value),
            description: document.getElementById('edit-exam-description').value.trim(),
            instructions: document.getElementById('edit-exam-instructions').value.trim(),
            difficulty_level: difficultyInput.value.trim(),
            shuffle_questions: document.getElementById('edit-shuffle-questions').checked,
            shuffle_options: document.getElementById('edit-shuffle-options').checked,
            prevent_backtracking: document.getElementById('edit-prevent-backtracking').checked,
            show_results_after: document.getElementById('edit-show-results-after').checked,
            show_correct_answers: document.getElementById('edit-show-correct-answers').checked,
            allow_review: document.getElementById('edit-allow-review').checked,
            disable_copy_paste: document.getElementById('edit-disable-copy-paste').checked,
            fullscreen_mode: document.getElementById('edit-fullscreen-mode').checked,
            detect_tab_switch: document.getElementById('edit-detect-tab-switch').checked
        };

        try {
            const res = await fetch(API_URL, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Failed to save changes');
            }

            Swal.fire({
                icon: 'success',
                title: 'Exam updated successfully',
                timer: 1500,
                showConfirmButton: false
            });
            getModalInstance().hide();
            document.dispatchEvent(new CustomEvent('exam:updated'));
        } catch (error) {
            console.error('[EXAM EDIT MODAL] Save error:', error);
            Swal.fire('Error', error.message || 'Failed to save exam changes.', 'error');
        } finally {
            isSaving = false;
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save Changes';
        }
    }

    async function openEditModal(examId) {
        try {
            currentExamId = examId;
            const exam = await fetchExam(examId);
            populateForm(exam);
            getModalInstance().show();
        } catch (error) {
            console.error('[EXAM EDIT MODAL] Open error:', error);
            Swal.fire('Error', error.message || 'Unable to load exam.', 'error');
        }
    }

    saveBtn.addEventListener('click', saveChanges);

    modalEl.addEventListener('hidden.bs.modal', () => {
        currentExamId = null;
        formEl.reset();
        setDifficulty('', 'Select Difficulty');
        if (difficultyError) difficultyError.style.display = 'none';
    });

    // Delegate edit action to the enhanced multi-step create modal without recursion
    const originalOpenEdit =
        typeof window.openEditExamModal === 'function' ? window.openEditExamModal : null;

    if (typeof window.setCustomEditModal === 'function') {
        window.setCustomEditModal(function (examId) {
            if (typeof originalOpenEdit === 'function') {
                originalOpenEdit(examId);
            } else {
                openEditModal(examId);
            }
        });
    } else {
        const legacy = originalOpenEdit;
        window.openEditExamModal = function (examId) {
            if (typeof legacy === 'function') return legacy(examId);
            return openEditModal(examId);
        };
    }
})();
