(function () {
    'use strict';

    // Modern Practice Quiz System - Quizlet-inspired
    const API = {
        sets: '/NewFolder/student/backend/api/practice_sets.php',
        terms: '/NewFolder/student/backend/api/practice_terms.php',
        sessions: '/NewFolder/student/backend/api/practice_sessions.php',
        answers: '/NewFolder/student/backend/api/practice_answers.php'
    };

    // Global state
    const practiceState = {
        sets: [],
        categories: [], // Store categories from API
        currentSet: null,
        editingSetId: null,
        viewMode: 'card', // 'card' or 'list'
        searchQuery: '',
        sortBy: 'recent', // 'recent', 'created', 'name', 'terms'
        selectedCategory: '', // for filtering by category
        currentPage: 1,
        itemsPerPage: 12,
        totalSets: 0,
        totalPages: 0,
        recentActivity: [],
        idsNeedingCategoryPatch: new Set()
    };

    // Utility functions
    function el(selector) {
        return document.querySelector(selector);
    }

    function els(selector) {
        return document.querySelectorAll(selector);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString();
    }

    // Robust date parsing for MySQL timestamps (YYYY-MM-DD HH:MM:SS)
    function parseDate(value) {
        if (!value) return null;
        const str = String(value);
        // Prefer ISO if already provided; otherwise normalize space to 'T'
        const normalized = str.includes('T') || /z$/i.test(str) ? str : str.replace(' ', 'T');
        const d = new Date(normalized);
        return isNaN(d.getTime()) ? null : d;
    }

    function formatRelativeTime(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) {
            return diffInSeconds <= 1 ? '1s ago' : `${diffInSeconds}s ago`;
        }

        const diffInMinutes = Math.floor(diffInSeconds / 60);
        if (diffInMinutes < 60) {
            return diffInMinutes === 1 ? '1m ago' : `${diffInMinutes}m ago`;
        }

        const diffInHours = Math.floor(diffInMinutes / 60);
        if (diffInHours < 24) {
            return diffInHours === 1 ? '1h ago' : `${diffInHours}h ago`;
        }

        const diffInDays = Math.floor(diffInHours / 24);
        if (diffInDays < 7) {
            return diffInDays === 1 ? 'Yesterday' : `${diffInDays}d ago`;
        }

        const diffInWeeks = Math.floor(diffInDays / 7);
        if (diffInWeeks < 4) {
            return diffInWeeks === 1 ? '1w ago' : `${diffInWeeks}w ago`;
        }

        const diffInMonths = Math.floor(diffInDays / 30);
        if (diffInMonths < 12) {
            return diffInMonths === 1 ? '1mo ago' : `${diffInMonths}mo ago`;
        }

        const diffInYears = Math.floor(diffInDays / 365);
        return diffInYears === 1 ? '1y ago' : `${diffInYears}y ago`;
    }

    function toast(opts) {
        if (window.Swal && Swal.fire) {
            Swal.fire(
                Object.assign(
                    {
                        toast: true,
                        position: 'top-end',
                        timer: 2000,
                        showConfirmButton: false,
                        icon: 'success',
                        title: ''
                    },
                    opts || {}
                )
            );
        }
    }

    function formatDate(dateStr) {
        if (!dateStr) return 'Never';
        const date = new Date(dateStr);
        const now = new Date();
        const diffTime = Math.abs(now - date);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

        if (diffDays === 1) return 'Yesterday';
        if (diffDays < 7) return `${diffDays} days ago`;
        if (diffDays < 30) return `${Math.ceil(diffDays / 7)} weeks ago`;
        return date.toLocaleDateString();
    }

    // Initialize practice module
    function initPractice() {
        console.log('[Practice] Initializing practice module...');

        // Load recent activity from localStorage
        loadRecentActivity();

        // Bind events
        bindPracticeEvents();

        // Load initial data
        loadPracticeSets().catch((err) => {
            console.error('[Practice] Initial load failed:', err);
        });

        // Set up periodic refresh
        setInterval(() => schedulePracticeCategoryRefresh(), 30000); // Refresh every 30 seconds
    }

    // Render practice set card using exact exam-card structure
    function renderPracticeSetCard(set) {
        const termCount = set.term_count || 0;
        const studiedCount = set.studied_count || 0;
        const masteryPercent = termCount > 0 ? Math.round((studiedCount / termCount) * 100) : 0;
        const categoryName = set.category || 'Uncategorized';
        const created = parseDate(set.created_at);
        const updated = parseDate(set.updated_at);
        const createdText = created ? formatRelativeTime(set.created_at) : 'Never';
        const updatedText = updated ? formatRelativeTime(set.updated_at) : 'Never';
        return `
      <div class="col-md-4 resource-item" data-id="practice_${set.id}" data-title="${escapeHtml(set.title)}" data-type="practice">
        <div class="exam-card resource-card">
          <div class="exam-card__header d-flex align-items-center" style="background-color:#fbbf24;color:#1f2937;">
            <div class="d-flex align-items-center gap-2 overflow-hidden w-100">
              <div class="rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px;height:36px;background-color:#f59e0b;color:white;">
                <i class="fas fa-clone"></i>
              </div>
              <div class="exam-card__title resource-title text-truncate fw-semibold">${escapeHtml(set.title)}</div>
            </div>
          </div>
          <div class="exam-card__body rc-body">
            <div class="d-flex justify-content-around align-items-center py-2 mb-3 border-bottom">
              <div class="text-center">
                <div class="fw-bold text-primary">${termCount}</div>
                <small class="text-muted" style="font-size:0.7rem;">TERMS</small>
              </div>
              <div class="text-center">
                <div class="fw-bold text-info">${studiedCount}</div>
                <small class="text-muted" style="font-size:0.7rem;">STUDIED</small>
              </div>
              <div class="text-center">
                <div class="fw-bold text-success">${masteryPercent}%</div>
                <small class="text-muted" style="font-size:0.7rem;">MASTERED</small>
              </div>
            </div>
            
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <span class="badge bg-secondary-subtle border text-secondary"><i class="fas fa-tag me-1"></i>${categoryName}</span>
              <span class="badge bg-warning-subtle border text-warning text-uppercase small">PRACTICE</span>
            </div>
            <div class="d-flex align-items-center gap-3 mb-2 small text-muted">
              <span><i class="fas fa-calendar-alt me-1"></i>Created ${createdText}</span>
              <span><i class="fas fa-edit me-1"></i>Modified ${updatedText}</span>
            </div>
            <div class="d-flex align-items-center justify-content-center mb-3">
              <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 w-100 text-center">
                <i class="fas fa-lock me-1"></i> PRIVATE
              </span>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2 rc-footer">
              <button type="button" class="btn btn-success btn-sm flex-fill" onclick="startPracticeSet('${set.id}')">
                <i class="fas fa-play me-1"></i>Study
              </button>
              <div class="d-flex align-items-center gap-1">
                <button class="btn btn-outline-secondary btn-sm" onclick="editPracticeSet('${set.id}')" title="Edit">
                  <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm" onclick="viewPracticeSetDetails('${set.id}')" title="Details">
                  <i class="fas fa-info-circle"></i>
                </button>
                <button class="btn btn-outline-danger btn-sm" onclick="deletePracticeSet('${set.id}')" title="Delete">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    `;
    }

    async function collectValidPracticeCategoryKeys() {
        const names = new Set();

        try {
            const stored = await loadCategories();
            if (Array.isArray(stored)) {
                stored.forEach((cat) => {
                    const key = typeof cat === 'string' ? cat.trim().toLowerCase() : '';
                    if (key) names.add(key);
                });
            }
        } catch (_) {}

        names.add('uncategorized');
        return names;
    }

    function normalizePracticeCategory(rawCategory, validKeys) {
        const trimmed = typeof rawCategory === 'string' ? rawCategory.trim() : '';
        if (!trimmed) return 'Uncategorized';
        const key = trimmed.toLowerCase();
        if (validKeys && typeof validKeys.has === 'function' && validKeys.has(key)) {
            return trimmed;
        }
        return 'Uncategorized';
    }

    async function normalizePracticeSets(rawSets, { trackInvalid = true } = {}) {
        const validKeys = await collectValidPracticeCategoryKeys();
        const idsNeedingPatch = new Set();

        const normalizedSets = (Array.isArray(rawSets) ? rawSets : []).map((set) => {
            if (!set) return set;
            const cloned = { ...set };
            cloned.id = set?.id != null ? String(set.id) : cloned.id;

            const rawCategory = typeof cloned.category === 'string' ? cloned.category : '';
            const trimmed = rawCategory.trim();
            const safeCategory = normalizePracticeCategory(trimmed, validKeys);

            if (
                trackInvalid &&
                safeCategory === 'Uncategorized' &&
                trimmed &&
                trimmed.toLowerCase() !== 'uncategorized'
            ) {
                const numericId = Number(cloned.id);
                if (Number.isInteger(numericId) && numericId > 0) {
                    idsNeedingPatch.add(numericId);
                }
            }

            cloned.category = safeCategory;
            return cloned;
        });

        return { normalizedSets, idsNeedingPatch };
    }

    async function syncPracticeSetCategories({ trackInvalid = true } = {}) {
        const { normalizedSets, idsNeedingPatch } = await normalizePracticeSets(
            practiceState.sets,
            { trackInvalid }
        );
        practiceState.sets = normalizedSets;
        if (trackInvalid) {
            practiceState.idsNeedingCategoryPatch = idsNeedingPatch;
            if (idsNeedingPatch.size) {
                persistPendingCategoryCleanup();
            }
        }
        return normalizedSets;
    }

    function persistPendingCategoryCleanup() {
        const pending = practiceState.idsNeedingCategoryPatch;
        if (!(pending instanceof Set) || pending.size === 0) {
            return;
        }

        const ids = Array.from(pending).filter((value, index, arr) => arr.indexOf(value) === index);
        practiceState.idsNeedingCategoryPatch = new Set();
        if (!ids.length) return;

        try {
            const requests = ids.map((setId) =>
                fetch('/NewFolder/student/backend/api/practice_sets.php', {
                    method: 'PATCH',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: setId, action: 'set_category', category: '' })
                })
            );
            Promise.allSettled(requests).catch(() => {});
        } catch (_) {
            ids.forEach((id) => practiceState.idsNeedingCategoryPatch.add(id));
        }
    }

    let practiceCategoryRefreshTimer = null;
    function schedulePracticeCategoryRefresh(delay = 200) {
        if (practiceCategoryRefreshTimer) {
            clearTimeout(practiceCategoryRefreshTimer);
        }

        practiceCategoryRefreshTimer = setTimeout(
            async () => {
                practiceCategoryRefreshTimer = null;
                try {
                    await loadPracticeSets(practiceState.currentPage || 1, {
                        trackActivity: false,
                        notifyTabs: true
                    });

                    if (typeof populateCategoryDropdown === 'function') {
                        await populateCategoryDropdown();
                    }
                    if (typeof updateCategoryCounts === 'function') {
                        await updateCategoryCounts();
                    }
                    if (typeof updateUserCategoryBadges === 'function') {
                        updateUserCategoryBadges();
                    }
                } catch (err) {
                    console.error('[Practice] Scheduled refresh failed:', err);
                }
            },
            Math.max(0, Number(delay) || 0)
        );
    }

    // Render pagination
    function renderPracticePagination() {
        const container = el('#practicePagination ul');
        if (!container || practiceState.totalPages <= 1) {
            if (container) container.parentElement.style.display = 'none';
            return;
        }

        container.parentElement.style.display = 'block';

        let html = '';

        // Previous button
        if (practiceState.currentPage > 1) {
            html += `
        <li class="page-item">
          <a class="page-link" href="#" onclick="loadPracticeSets(${practiceState.currentPage - 1}); return false;">
            <i class="fas fa-chevron-left"></i>
          </a>
        </li>
      `;
        }

        // Page numbers
        const startPage = Math.max(1, practiceState.currentPage - 2);
        const endPage = Math.min(practiceState.totalPages, practiceState.currentPage + 2);

        if (startPage > 1) {
            html += `<li class="page-item"><a class="page-link" href="#" onclick="loadPracticeSets(1); return false;">1</a></li>`;
            if (startPage > 2) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const active = i === practiceState.currentPage ? 'active' : '';
            html += `
        <li class="page-item ${active}">
          <a class="page-link" href="#" onclick="loadPracticeSets(${i}); return false;">${i}</a>
        </li>
      `;
        }

        if (endPage < practiceState.totalPages) {
            if (endPage < practiceState.totalPages - 1) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
            html += `<li class="page-item"><a class="page-link" href="#" onclick="loadPracticeSets(${practiceState.totalPages}); return false;">${practiceState.totalPages}</a></li>`;
        }

        // Next button
        if (practiceState.currentPage < practiceState.totalPages) {
            html += `
        <li class="page-item">
          <a class="page-link" href="#" onclick="loadPracticeSets(${practiceState.currentPage + 1}); return false;">
            <i class="fas fa-chevron-right"></i>
          </a>
        </li>
      `;
        }

        container.innerHTML = html;
    }

    // Update pagination controls
    function updatePaginationControls() {
        const pageInfo = el('#practicePageInfo');
        const prevBtn = el('#practicePrevBtn');
        const nextBtn = el('#practiceNextBtn');
        const perPageSelect = el('#practicePerPageSelect');

        if (pageInfo) {
            const start = (practiceState.currentPage - 1) * practiceState.itemsPerPage + 1;
            const end = Math.min(
                practiceState.currentPage * practiceState.itemsPerPage,
                practiceState.totalSets
            );
            pageInfo.textContent = `${start} - ${end} of ${practiceState.totalSets}`;
        }

        if (prevBtn) {
            prevBtn.disabled = practiceState.currentPage <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled = practiceState.currentPage >= practiceState.totalPages;
        }

        if (perPageSelect) {
            perPageSelect.value = practiceState.itemsPerPage.toString();
        }
    }

    // Activity tracking
    function trackActivity(action, setId, description) {
        const activity = {
            id: Date.now(),
            action: action,
            set_id: setId,
            description: description,
            timestamp: new Date().toISOString(),
            type: 'practice'
        };

        practiceState.recentActivity.unshift(activity);

        // Keep only last 50 activities
        if (practiceState.recentActivity.length > 50) {
            practiceState.recentActivity = practiceState.recentActivity.slice(0, 50);
        }

        // Save to localStorage
        try {
            localStorage.setItem(
                'practice.recentActivity',
                JSON.stringify(practiceState.recentActivity)
            );
        } catch (e) {
            console.warn('Failed to save activity to localStorage:', e);
        }

        // Update recent activity display if visible
        if (typeof updateRecentActivity === 'function') {
            updateRecentActivity();
        }
    }

    // Update resource statistics
    function updateResourceStatistics() {
        const practiceSetCount = practiceState.totalSets || practiceState.sets.length;
        const totalTerms = practiceState.sets.reduce((sum, set) => sum + (set.term_count || 0), 0);
        const studiedSets = practiceState.sets.filter((set) => (set.studied_count || 0) > 0).length;

        // Update summary cards
        const practiceSetCountEl = el('#practiceSetCount');
        const totalTermsCountEl = el('#totalTermsCount');
        const studiedSetsCountEl = el('#studiedSetsCount');

        if (practiceSetCountEl) practiceSetCountEl.textContent = practiceSetCount;
        if (totalTermsCountEl) totalTermsCountEl.textContent = totalTerms;
        if (studiedSetsCountEl) studiedSetsCountEl.textContent = studiedSets;

        // Update charts if they exist
        updateResourceCharts();
    }

    // Update resource charts
    function updateResourceCharts() {
        const typeChart = window.resourceStatsTypeChart;
        if (
            typeChart &&
            typeChart.data &&
            Array.isArray(typeChart.data.datasets) &&
            typeChart.data.datasets[0]
        ) {
            const dataset = typeChart.data.datasets[0];
            if (Array.isArray(dataset.data) && Array.isArray(typeChart.data.labels)) {
                const practiceCount = practiceState.totalSets || practiceState.sets.length;
                const labels = typeChart.data.labels;
                const data = dataset.data;
                const colors = Array.isArray(dataset.backgroundColor)
                    ? dataset.backgroundColor
                    : (dataset.backgroundColor = []);

                const practiceIndex = labels.indexOf('Practice');
                if (practiceIndex >= 0) {
                    data[practiceIndex] = practiceCount;
                } else {
                    labels.push('Practice');
                    data.push(practiceCount);
                    colors.push('#ffc107');
                }

                try {
                    typeChart.update();
                } catch (err) {
                    console.error('[Practice] Failed to update resourceStatsTypeChart:', err);
                }
            }
        }

        const actionChart = window.resourceStatsActionChart;
        if (
            actionChart &&
            actionChart.data &&
            Array.isArray(actionChart.data.datasets) &&
            actionChart.data.datasets[0]
        ) {
            const dataset = actionChart.data.datasets[0];
            if (Array.isArray(dataset.data) && Array.isArray(actionChart.data.labels)) {
                const practiceActivities = practiceState.recentActivity.length;
                const labels = actionChart.data.labels;
                const data = dataset.data;
                const colors = Array.isArray(dataset.backgroundColor)
                    ? dataset.backgroundColor
                    : (dataset.backgroundColor = []);

                const practiceIndex = labels.indexOf('Practice');
                if (practiceIndex >= 0) {
                    data[practiceIndex] = practiceActivities;
                } else {
                    labels.push('Practice');
                    data.push(practiceActivities);
                    colors.push('#28a745');
                }

                try {
                    actionChart.update();
                } catch (err) {
                    console.error('[Practice] Failed to update resourceStatsActionChart:', err);
                }
            }
        }
    }

    // Practice set actions
    function startPracticeSet(setId) {
        trackActivity('practice_open', setId, `Started studying practice set`);

        const set = practiceState.sets.find((s) => String(s.id) === String(setId));
        const mode = set && set.quiz_mode ? String(set.quiz_mode) : 'flashcards';
        const base =
            window.PRACTICE_RUN_URL || '/NewFolder/student/frontend/views/practice_quiz.php';
        const url = `${base}?set_id=${encodeURIComponent(setId)}&mode=${encodeURIComponent(mode)}`;
        window.location.href = url;
    }

    async function editPracticeSet(setId) {
        trackActivity('practice_edit', setId, `Opened practice set for editing`);

        try {
            const response = await apiCall(`${API.sets}?id=${setId}`);
            if (!response.success || !response.set) {
                throw new Error(response.message || 'Failed to load practice set');
            }

            await populateEditModal(response.set);
        } catch (error) {
            console.error('[Practice] Failed to open set for editing', error);
            toast({
                title: 'Error',
                text: error.message || 'Failed to load practice set',
                icon: 'error'
            });
        }
    }

    async function populateEditModal(setData) {
        // Use new V2 modal if available, fallback to legacy
        if (window.PracticeModalV2) {
            window.PracticeModalV2.open('edit', setData);
            return;
        }

        // Legacy modal code (kept for compatibility)
        practiceState.editingSetId = String(setData.id);

        const titleInput = el('#setTitle');
        const descInput = el('#setDescription');
        const categorySelect = el('#setCategory');
        const quizModeSelect = el('#quizMode');

        if (titleInput) titleInput.value = setData.title || '';
        if (descInput) descInput.value = setData.description || '';

        if (categorySelect) {
            await populateCategoryDropdown();
            categorySelect.value = setData.category || '';
        }

        if (quizModeSelect) {
            quizModeSelect.value = setData.quiz_mode || 'flashcards';
            quizModeSelect.disabled = true;
        }

        resetQuizOptions();

        const tagsInput = el('#setTags');
        if (tagsInput) {
            tagsInput.value = Array.isArray(setData.tags) ? setData.tags.join(', ') : '';
        }

        const termsContainer = el('#termsContainer');
        const emptyState = el('#emptyTermsState');

        if (termsContainer) termsContainer.innerHTML = '';
        if (emptyState) emptyState.classList.add('d-none');

        termCounter = 0;

        const terms = Array.isArray(setData.terms) ? setData.terms : [];
        if (terms.length === 0) {
            if (emptyState) emptyState.classList.remove('d-none');
        }

        for (const term of terms) {
            termCounter++;
            const termCard = createTermCard(termCounter, term.term, term.definition);
            termsContainer.insertAdjacentHTML('beforeend', termCard);

            const newCard = termsContainer.lastElementChild;
            const termInput = newCard.querySelector('.term-input');
            const definitionInput = newCard.querySelector('.definition-input');

            if (termInput && definitionInput) {
                const validateInputs = debounce(() => {
                    const quizMode = quizModeSelect ? quizModeSelect.value : 'flashcards';
                    const validation = validateTermDefinitionPair(
                        termInput.value,
                        definitionInput.value,
                        quizMode
                    );
                    showValidationWarning(newCard, validation);
                }, 500);

                termInput.addEventListener('input', validateInputs);
                definitionInput.addEventListener('input', validateInputs);
            }
        }

        updateTermCount();

        const modalTitle = el('#practiceSetModalLabel');
        if (modalTitle) modalTitle.textContent = 'Edit Practice Set';

        const modal = new bootstrap.Modal(el('#practiceSetModal'));
        modal.show();
    }

    function viewPracticeSetDetails(setId) {
        const set = practiceState.sets.find((s) => s.id == setId);
        if (!set) return;

        trackActivity('practice_view', setId, `Viewed practice set details`);

        // Show details modal
        Swal.fire({
            title: set.title,
            html: `
        <div class="text-start">
          <div class="row g-3 mb-3">
            <div class="col-6">
              <div class="text-center p-3 bg-primary-subtle rounded">
                <div class="h4 mb-0 text-primary">${set.term_count || 0}</div>
                <small class="text-muted">Terms</small>
              </div>
            </div>
            <div class="col-6">
              <div class="text-center p-3 bg-success-subtle rounded">
                <div class="h4 mb-0 text-success">${set.studied_count || 0}</div>
                <small class="text-muted">Studied</small>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <strong>Created:</strong> ${formatDate(set.created_at)}<br>
            <strong>Last Modified:</strong> ${formatDate(set.updated_at)}<br>
            <strong>Category:</strong> ${set.category || 'Uncategorized'}
          </div>
          ${set.description ? `<div class="mb-3"><strong>Description:</strong><br>${escapeHtml(set.description)}</div>` : ''}
        </div>
      `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-play me-1"></i>Study Now',
            cancelButtonText: 'Close',
            confirmButtonColor: '#0d6efd'
        }).then((result) => {
            if (result.isConfirmed) {
                startPracticeSet(setId);
            }
        });
    }

    function deletePracticeSet(setId) {
        const set = practiceState.sets.find((s) => s.id == setId);
        if (!set) return;

        Swal.fire({
            title: 'Delete Practice Set?',
            text: `Are you sure you want to delete "${set.title}"? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const response = await fetch(`${API.sets}/${setId}`, {
                        method: 'DELETE'
                    });

                    const data = await response.json();

                    if (data.success) {
                        trackActivity(
                            'practice_delete',
                            setId,
                            `Deleted practice set "${set.title}"`
                        );
                        Swal.fire({
                            title: 'Deleted!',
                            text: 'Practice set has been deleted.',
                            icon: 'success',
                            confirmButtonColor: '#198754'
                        });
                        loadPracticeSets(practiceState.currentPage);
                    } else {
                        Swal.fire(
                            'Error!',
                            data.message || 'Failed to delete practice set.',
                            'error'
                        );
                    }
                } catch (error) {
                    console.error('Error deleting practice set:', error);
                    Swal.fire('Error!', 'Failed to delete practice set.', 'error');
                }
            }
        });
    }

    // Bind practice events
    function bindPracticeEvents() {
        // Hero Practice Button
        const heroBtn = el('#heroPracticeBtn');
        if (heroBtn && !heroBtn.__practiceBound) {
            heroBtn.addEventListener('click', (e) => {
                // We let the default action happen (scroll/hash change)
                // But we force load in Personal mode
                loadPracticeSets(1, { ignoreSection: true });
            });
            heroBtn.__practiceBound = true;
        }

        // Create New Set button (guard against double-binding)
        const createBtn = el('#createNewSetBtn');
        if (createBtn && !createBtn.__practiceBound) {
            createBtn.addEventListener(
                'click',
                async (e) => {
                    e.preventDefault();
                    try {
                        window.navbarNotifications?.sanitizeModalState?.();
                    } catch (_) {}
                    await openCreateSetModal();
                },
                { passive: true }
            );
            createBtn.__practiceBound = true;
        }

        // Add Category Button
        const addCatBtn = el('#practiceAddCategoryBtn');
        if (addCatBtn && !addCatBtn.__practiceBound) {
            addCatBtn.addEventListener('click', (e) => {
                e.preventDefault();
                window.addNewPracticeCategory();
            });
            addCatBtn.__practiceBound = true;
        }

        const searchInput = el('#practiceToolbarSearch');
        if (searchInput && !searchInput.__practiceBound) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    practiceState.searchQuery = e.target.value.trim();
                    loadPracticeSets(1);
                }, 300);
            });
            searchInput.__practiceBound = true;
        }

        const sortSelect = el('#practiceSortSelect');
        if (sortSelect && !sortSelect.__practiceBound) {
            sortSelect.addEventListener('change', (e) => {
                practiceState.sortBy = e.target.value;
                loadPracticeSets(1);
            });
            sortSelect.__practiceBound = true;
        }

        const gridBtn = el('#practiceGridBtn');
        const listBtn = el('#practiceListBtn');
        const updateButtons = (mode) => {
            const isList = mode === 'list';
            if (gridBtn) {
                gridBtn.classList.toggle('active', !isList);
                gridBtn.setAttribute('aria-pressed', !isList ? 'true' : 'false');
            }
            if (listBtn) {
                listBtn.classList.toggle('active', isList);
                listBtn.setAttribute('aria-pressed', isList ? 'true' : 'false');
            }
        };
        const setViewMode = (mode) => {
            if (practiceState.viewMode === mode) return;
            practiceState.viewMode = mode;
            updateButtons(mode);
            renderPracticeSets();
        };
        if (gridBtn && !gridBtn.__practiceBound) {
            gridBtn.addEventListener('click', (e) => {
                e.preventDefault();
                setViewMode('card');
            });
            gridBtn.__practiceBound = true;
        }
        if (listBtn && !listBtn.__practiceBound) {
            listBtn.addEventListener('click', (e) => {
                e.preventDefault();
                setViewMode('list');
            });
            listBtn.__practiceBound = true;
        }
        updateButtons(practiceState.viewMode || 'card');
        const prevBtn = el('#practicePrevBtn');
        if (prevBtn && !prevBtn.__practiceBound) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (practiceState.currentPage > 1) {
                    loadPracticeSets(practiceState.currentPage - 1);
                }
            });
            prevBtn.__practiceBound = true;
        }
        const nextBtn = el('#practiceNextBtn');
        if (nextBtn && !nextBtn.__practiceBound) {
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (practiceState.currentPage < practiceState.totalPages) {
                    loadPracticeSets(practiceState.currentPage + 1);
                }
            });
            nextBtn.__practiceBound = true;
        }
    }

    function showSuccess(message) {
        if (typeof Swal !== 'undefined') {
        Swal.fire('Success', message, 'success');
    }
}

    // Load recent activity from localStorage
    function loadRecentActivity() {
        try {
            const saved = localStorage.getItem('practice.recentActivity');
            if (saved) {
                practiceState.recentActivity = JSON.parse(saved);
            }
        } catch (e) {
            console.warn('Failed to load recent activity:', e);
            practiceState.recentActivity = [];
        }
    }

    // Category management functions
    async function loadCategories() {
        try {
            // Get section_id from URL
            const urlParams = new URLSearchParams(window.location.search);
            const sectionId = urlParams.get('section_id');

            let endpoint = '/NewFolder/student/backend/api/practice_categories.php';
            if (sectionId) {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('section_id', sectionId);
                endpoint = url.toString();
            }

            const response = await apiCall(endpoint);
            if (response.success && Array.isArray(response.categories)) {
                practiceState.categories = response.categories;
                console.log('Loaded categories from API:', practiceState.categories);
                return practiceState.categories.map((c) => c.name); // Return names for compatibility
            }
            return [];
        } catch (e) {
            console.error('Error loading categories:', e);
            return [];
        }
    }

    async function populateCategoryDropdown() {
        const categorySelect = el('#setCategory');
        if (!categorySelect) return;

        // Ensure we have categories
        if (!practiceState.categories.length) {
            await loadCategories();
        }

        // Get unique categories and sort them
        const categories = Array.from(new Set(practiceState.categories.map((c) => c.name))).sort();

        // Preserve current selection if any
        const currentValue = categorySelect.value;

        categorySelect.innerHTML = '<option value="">Select a category...</option>';

        categories.forEach((category) => {
            const option = document.createElement('option');
            option.value = category;
            option.textContent = category;
            if (category === currentValue) {
                option.selected = true;
            }
            categorySelect.appendChild(option);
        });
    }

    // Add new category
    window.addNewPracticeCategory = async function () {
        const { value: categoryName } = await Swal.fire({
            title: 'New Category',
            input: 'text',
            inputLabel: 'Category Name',
            inputPlaceholder: 'Enter category name...',
            showCancelButton: true,
            confirmButtonColor: '#198754', // Green
            cancelButtonColor: '#6c757d',
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to write something!';
                }
            }
        });

        if (categoryName) {
            try {
                // Get section_id from URL
                const urlParams = new URLSearchParams(window.location.search);
                const sectionId = urlParams.get('section_id');

                const payload = { name: categoryName };
                if (sectionId) {
                    payload.section_id = sectionId;
                }

                const response = await apiCall(
                    '/NewFolder/student/backend/api/practice_categories.php',
                    {
                        method: 'POST',
                        body: JSON.stringify(payload)
                    }
                );

                if (response.success) {
                    toast({ title: 'Success', text: 'Category added!', icon: 'success' });
                    await loadCategories();
                    renderPracticeCategories();
                    await populateCategoryDropdown(); // Update dropdown if open/available
                } else {
                    toast({
                        title: 'Error',
                        text: response.message || 'Failed to add category',
                        icon: 'error'
                    });
                }
            } catch (e) {
                console.error('Error adding category:', e);
                toast({ title: 'Error', text: 'Failed to add category', icon: 'error' });
            }
        }
    };

    // Delete category
    window.deletePracticeCategory = async function (id, name) {
        // Prevent event bubbling if called from inline onclick
        if (window.event) window.event.stopPropagation();

        const result = await Swal.fire({
            title: 'Delete Category?',
            text: `Are you sure you want to delete "${name}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Yes, delete it!'
        });

        if (result.isConfirmed) {
            try {
                const response = await apiCall(
                    `/NewFolder/student/backend/api/practice_categories.php?id=${id}`,
                    {
                        method: 'DELETE'
                    }
                );

                if (response.success) {
                    toast({
                        title: 'Deleted!',
                        text: 'Category has been deleted.',
                        icon: 'success'
                    });
                    await loadCategories();
                    renderPracticeCategories();
                    await populateCategoryDropdown();
                } else {
                    toast({
                        title: 'Error',
                        text: response.message || 'Failed to delete category',
                        icon: 'error'
                    });
                }
            } catch (e) {
                console.error('Error deleting category:', e);
                toast({ title: 'Error', text: 'Failed to delete category', icon: 'error' });
            }
        }
    };

    // Make functions globally available
    window.populateCategoryDropdown = populateCategoryDropdown;

    async function initializeCategories() {
        await populateCategoryDropdown();
        await updateCategoryCounts();
    }

    // Make this function globally available for the resources.php to call
    window.initializePracticeCategories = function () {
        const categoriesList = document.getElementById('categoriesList');
        if (!categoriesList) return;

        // Only bind behavior for Practice view. If not in Practice, resources.php handles clicks.
        const practiceContainer = document.getElementById('practiceContainer');
        if (!(practiceContainer && !practiceContainer.classList.contains('d-none'))) return;

        // Guard to prevent double-binding
        if (categoriesList.__practiceBound) return;
        categoriesList.__practiceBound = true;

        categoriesList.addEventListener('click', (e) => {
            // Ignore clicks on delete buttons
            if (e.target.closest('button')) return;

            const item = e.target.closest('.list-group-item.list-group-item-action');
            if (!item) return;
            if (item.id === 'practiceAddCategoryTab') return;

            e.preventDefault();

            // Extract category name (ignore trailing count)
            const labelEl = item.querySelector('span');
            const rawText = (labelEl ? labelEl.textContent : item.textContent) || '';
            const categoryName = rawText.replace(/\s+\d+\s*$/, '').trim();
            if (!categoryName) return;

            // Toggle selection
            practiceState.selectedCategory =
                practiceState.selectedCategory === categoryName ? '' : categoryName;

            // Update active state visually within the list (only within Practice)
            const items = categoriesList.querySelectorAll(
                '.list-group-item.list-group-item-action'
            );
            items.forEach((ci) => ci.classList.remove('active'));
            if (practiceState.selectedCategory) item.classList.add('active');

            // Re-render practice sets with the new filter
            renderPracticeSets();
        });
    };

    async function updateCategoryCounts() {
        // Update the category badges with practice set counts
        const categories = await loadCategories();
        const categoryCounts = {};

        // Count sets per category
        practiceState.sets.forEach((set) => {
            const category = set.category || 'Uncategorized';
            categoryCounts[category] = (categoryCounts[category] || 0) + 1;
        });

        // Update the UI badges for user-added categories
        categories.forEach((category, index) => {
            const badge = document
                .querySelector(`[data-del-practice-cat="${index}"]`)
                ?.parentElement?.querySelector('.badge');
            if (badge) {
                badge.textContent = categoryCounts[category] || 0;
            }
        });

        // Also update core categories if the function exists
        if (window.applyDeleteToCoreCategories) {
            window.applyDeleteToCoreCategories();
        }
    }

    // Make functions globally available
    window.updateCategoryCounts = updateCategoryCounts;
    window.renderPracticeSets = renderPracticeSets;
    window.practiceState = practiceState;

    // Render practice sets inside the All-tab card section (filtered by category when provided)
    window.renderPracticeSetsForCategory = function (categoryName, targetContainerId) {
        const container = document.getElementById(targetContainerId);
        if (!container) return;

        const sets = Array.isArray(practiceState.sets) ? practiceState.sets : [];
        const normalizedCategory =
            categoryName && categoryName !== 'All' ? String(categoryName).toLowerCase() : null;

        const filtered = sets.filter((set) => {
            if (!normalizedCategory) return true;
            const cat = (set.category || 'Uncategorized').toLowerCase();
            return cat === normalizedCategory;
        });

        if (!filtered.length) {
            container.innerHTML =
                '<div class="text-muted small px-2 py-3">No practice sets available for this selection yet.</div>';
            container.classList.remove('d-none');
            return;
        }

        const cardsMarkup = filtered.map(renderPracticeSetCard).join('');
        container.innerHTML = `<div class="row g-3">${cardsMarkup}</div>`;
        container.classList.remove('d-none');
    };

    // Function to switch to Practice tab
    window.switchToPracticeTab = function () {
        // Trigger the Practice chip click
        const practiceChip = document.querySelector('.filter-chip[data-type="practice"]');
        if (practiceChip) {
            practiceChip.click();
        }
    };

    function initializeTooltips() {
        // Dispose of existing tooltips first
        const existingTooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        existingTooltips.forEach((el) => {
            const tooltip = bootstrap.Tooltip.getInstance(el);
            if (tooltip) {
                tooltip.dispose();
            }
        });

        // Initialize new tooltips with better configuration
        const tooltipTriggerList = [].slice.call(
            document.querySelectorAll('[data-bs-toggle="tooltip"]')
        );
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl, {
                trigger: 'hover focus',
                delay: { show: 300, hide: 100 },
                placement: 'top'
            });
        });
    }

    function setupEventListeners() {
        // Create new set button
        const createBtn = el('#createNewSetBtn');
        if (createBtn) {
            createBtn.addEventListener('click', openCreateSetModal);
        }

        // Search input
        const searchInput = el('#practiceToolbarSearch');
        if (searchInput && !searchInput.__practiceBoundLegacy) {
            searchInput.addEventListener('input', debounce(renderPracticeSets, 300));
            searchInput.__practiceBoundLegacy = true;
        }

        // Sort dropdown
        const sortSelect = el('#practiceSortSelect');
        if (sortSelect && !sortSelect.__practiceBoundLegacy) {
            sortSelect.addEventListener('change', (e) => {
                practiceState.sortBy = e.target.value;
                renderPracticeSets();
            });
            sortSelect.__practiceBoundLegacy = true;
        }

        // View mode toggle
        const gridBtn = el('#practiceGridBtn');
        const listBtn = el('#practiceListBtn');
        const updateButtonsLegacy = (mode) => {
            const isList = mode === 'list';
            if (gridBtn) {
                gridBtn.classList.toggle('active', !isList);
                gridBtn.setAttribute('aria-pressed', !isList ? 'true' : 'false');
            }
            if (listBtn) {
                listBtn.classList.toggle('active', isList);
                listBtn.setAttribute('aria-pressed', isList ? 'true' : 'false');
            }
        };
        const setModeLegacy = (mode) => {
            if (practiceState.viewMode === mode) return;
            practiceState.viewMode = mode;
            updateButtonsLegacy(mode);
            renderPracticeSets();
        };
        if (gridBtn && !gridBtn.__practiceBoundLegacy) {
            gridBtn.addEventListener('click', (e) => {
                e.preventDefault();
                setModeLegacy('card');
            });
            gridBtn.__practiceBoundLegacy = true;
        }
        if (listBtn && !listBtn.__practiceBoundLegacy) {
            listBtn.addEventListener('click', (e) => {
                e.preventDefault();
                setModeLegacy('list');
            });
            listBtn.__practiceBoundLegacy = true;
        }
        updateButtonsLegacy(practiceState.viewMode || 'card');

        // Modal event listeners
        setupModalListeners();
    }

    function setupModalListeners() {
        console.groupCollapsed('[Practice][Setup] Modal listeners wiring');

        const addTermBtn = el('#addTermBtn');
        if (addTermBtn) {
            addTermBtn.addEventListener('click', addNewTerm);
            console.debug('[Practice][Setup] wired #addTermBtn');
        } else {
            console.warn('[Practice][Setup] missing #addTermBtn');
        }

        const saveSetBtn = el('#saveSetBtn');
        if (saveSetBtn) {
            saveSetBtn.removeEventListener('click', onSaveSetBtnClick);
            saveSetBtn.addEventListener('click', onSaveSetBtnClick, { passive: false });
            console.debug(
                '[Practice][Setup] wired #saveSetBtn (disabled: ' + saveSetBtn.disabled + ')'
            );
        } else {
            console.error('[Practice][Setup] missing #saveSetBtn during wiring');
        }

        const importTextBtn = el('#importTextBtn');
        if (importTextBtn) {
            importTextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const modal = new bootstrap.Modal(el('#importTermsModal'));
                modal.show();
            });
            console.debug('[Practice][Setup] wired #importTextBtn');
        } else {
            console.warn('[Practice][Setup] missing #importTextBtn');
        }

        const importFileBtn = el('#importFileBtn');
        if (importFileBtn) {
            importFileBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const modal = new bootstrap.Modal(el('#fileImportModal'));
                modal.show();
            });
            console.debug('[Practice][Setup] wired #importFileBtn');
        } else {
            console.warn('[Practice][Setup] missing #importFileBtn');
        }

        const processFileBtn = el('#processFileBtn');
        if (processFileBtn) {
            processFileBtn.addEventListener('click', processFile);
            console.debug('[Practice][Setup] wired #processFileBtn');
        }

        const confirmFileBtn = el('#confirmFileImportBtn');
        if (confirmFileBtn) {
            confirmFileBtn.addEventListener('click', () => {
                if (window.extractedTerms) {
                    importTermsFromFile(window.extractedTerms);
                    const modal = bootstrap.Modal.getInstance(el('#fileImportModal'));
                    if (modal) modal.hide();
                }
            });
            console.debug('[Practice][Setup] wired #confirmFileImportBtn');
        }

        console.groupEnd();
    }

    // Processing method change handler
    const processingMethodInputs = els('input[name="processingMethod"]');
    processingMethodInputs.forEach((input) => {
        input.addEventListener('change', (e) => {
            const separatorOptions = el('#separatorOptions');
            if (e.target.value === 'structured') {
                separatorOptions.classList.remove('d-none');
            } else {
                separatorOptions.classList.add('d-none');
            }
        });
    });

    // View mode toggle handlers
    const cardViewBtn = el('#toolbarCardView');
    const listViewBtn = el('#toolbarListView');

    if (cardViewBtn) {
        cardViewBtn.addEventListener('change', () => {
            if (cardViewBtn.checked) {
                practiceState.viewMode = 'card';
                renderPracticeSets();
            }
        });
    }

    if (listViewBtn) {
        listViewBtn.addEventListener('change', () => {
            if (listViewBtn.checked) {
                practiceState.viewMode = 'list';
                renderPracticeSets();
            }
        });
    }

    // Search functionality
    const searchInput = el('#setsSearch');
    if (searchInput) {
        searchInput.addEventListener(
            'input',
            debounce(() => {
                practiceState.searchQuery = searchInput.value.toLowerCase();
                renderPracticeSets();
            }, 300)
        );
    }

    // Sort functionality
    const sortSelect = el('#sortSets');
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            practiceState.sortBy = sortSelect.value;
            renderPracticeSets();
        });
    }

    // Time limit type handlers for both modals
    const timeLimitTypeInputs = els('input[name="timeLimitType"]');
    timeLimitTypeInputs.forEach((input) => {
        input.addEventListener('change', (e) => {
            // Handle both Create and Settings modals
            const isCreateModal = e.target.id.includes('Create');
            const timeLimitValue = el(isCreateModal ? '#timeLimitValueCreate' : '#timeLimitValue');

            if (e.target.value === 'none') {
                if (timeLimitValue) timeLimitValue.style.display = 'none';
            } else {
                if (timeLimitValue) timeLimitValue.style.display = 'block';

                // Set appropriate defaults based on type
                const timeValue = el(isCreateModal ? '#timeValueCreate' : '#timeValue');
                const timeUnit = el(isCreateModal ? '#timeUnitCreate' : '#timeUnit');

                if (e.target.value === 'per_question') {
                    if (timeValue) timeValue.value = 60;
                    if (timeUnit) timeUnit.value = 'seconds';
                } else if (e.target.value === 'total') {
                    if (timeValue) timeValue.value = 10;
                    if (timeUnit) timeUnit.value = 'minutes';
                }
            }
        });
    });

    // Clear all terms button
    const clearBtn = el('#clearAllTermsBtn');
    if (clearBtn) {
        clearBtn.addEventListener('click', clearAllTerms);
    }

    // Quiz mode change listener - revalidate all terms
    const quizModeSelect = el('#quizMode');
    if (quizModeSelect) {
        quizModeSelect.addEventListener('change', () => {
            // Revalidate all existing terms when quiz mode changes
            const termCards = els('.term-card');
            termCards.forEach((card) => {
                const termInput = card.querySelector('.term-input');
                const definitionInput = card.querySelector('.definition-input');

                if (termInput && definitionInput) {
                    const term = termInput.value;
                    const definition = definitionInput.value;
                    const quizMode = quizModeSelect.value;
                    const validation = validateTermDefinitionPair(term, definition, quizMode);
                    showValidationWarning(card, validation);
                }
            });
        });
    }

    // Utility function for debouncing
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // HTML escape utility
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Smart validation functions
    function validateTermDefinitionPair(term, definition, quizMode = null) {
        const result = { errors: [], warnings: [] };

        const trimmedTerm = term.trim();
        const trimmedDefinition = definition.trim();

        if (!trimmedTerm) {
            result.errors.push('Term cannot be empty');
        }
        if (!trimmedDefinition) {
            result.errors.push('Definition cannot be empty');
        }

        if (trimmedTerm && trimmedDefinition) {
            if (!quizMode) {
                const quizModeSelect = el('#quizMode');
                quizMode = quizModeSelect ? quizModeSelect.value : 'flashcards';
            }

            if (quizMode === 'true_false') {
                const validAnswers = ['true', 'false', 't', 'f', 'yes', 'no', 'y', 'n', '1', '0'];
                const defLower = trimmedDefinition.toLowerCase();
                if (!validAnswers.includes(defLower)) {
                    result.errors.push('True/False answers must be true/false style values');
                }
            } else if (quizMode === 'multiple_choice') {
                if (
                    !trimmedDefinition.includes('|') &&
                    !trimmedDefinition.includes(';') &&
                    !trimmedDefinition.includes('\n')
                ) {
                    result.errors.push(
                        'Multiple choice definitions should include options separated by | or ;'
                    );
                }
            }

            if (trimmedTerm.toLowerCase() === trimmedDefinition.toLowerCase()) {
                result.errors.push('Term and definition should not be identical');
            }

            if (trimmedTerm.length < 2) {
                result.errors.push('Term should be at least 2 characters long');
            }

            if (quizMode === 'flashcards' && trimmedDefinition.length < 3) {
                result.errors.push(
                    'Definition should be at least 3 characters long for flashcards'
                );
            }

            if (quizMode !== 'true_false') {
                if (/^[a-zA-Z]$/.test(trimmedTerm)) {
                    result.warnings.push('Single-letter terms may be difficult to study');
                }

                if (trimmedDefinition.length < 10 && !trimmedDefinition.includes(' ')) {
                    result.warnings.push(
                        'Definition looks very short — consider adding more detail'
                    );
                }
            }

            if (trimmedTerm.includes('?')) {
                result.warnings.push('Terms usually should not contain question marks');
            }
        }

        return result;
    }

    function showValidationWarning(termCard, validation) {
        // Remove existing warnings
        const existingWarning = termCard.querySelector('.validation-warning');
        if (existingWarning) {
            existingWarning.remove();
        }

        const hasErrors = Array.isArray(validation?.errors) && validation.errors.length > 0;
        const hasWarnings = Array.isArray(validation?.warnings) && validation.warnings.length > 0;

        if (hasErrors || hasWarnings) {
            const warningDiv = document.createElement('div');
            warningDiv.className = `validation-warning alert alert-sm mt-2 ${hasErrors ? 'alert-warning' : 'alert-info'}`;

            const messages = [];
            if (hasErrors) {
                validation.errors.forEach((message) => {
                    messages.push(`<span class="text-danger fw-semibold">${message}</span>`);
                });
            }
            if (hasWarnings) {
                validation.warnings.forEach((message) => {
                    messages.push(`<span class="text-muted">${message}</span>`);
                });
            }

            const iconClass = hasErrors
                ? 'fa-exclamation-triangle text-warning'
                : 'fa-info-circle text-info';
            warningDiv.innerHTML = `
        <i class="fas ${iconClass} me-2"></i>
        <small>${messages.join('<br>')}</small>
      `;

            termCard.appendChild(warningDiv);
            return !hasErrors;
        }

        return true;
    }

    // API Functions
    async function apiCall(endpoint, options = {}) {
        try {
            const response = await fetch(endpoint, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    ...options.headers
                },
                credentials: options.credentials || 'include',
                ...options
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const responseText = await response.text();
            console.debug('[API] Raw response:', responseText.substring(0, 200));

            try {
                return JSON.parse(responseText);
            } catch (parseError) {
                console.error('[API] JSON parse failed. Response was:', responseText);
                throw new Error(`Invalid JSON response: ${parseError.message}`);
            }
        } catch (error) {
            console.error('API call failed:', error);
            throw error;
        }
    }

    // Helper to manage the Practice Mode toggle button (Personal vs Instructor)
    function updatePracticeModeButton(isPersonal) {
        const toolbar = el('#practiceToolbarControls');
        if (!toolbar) return;

        let modeBtn = el('#practiceModeBtn');
        if (!modeBtn) {
            modeBtn = document.createElement('button');
            modeBtn.id = 'practiceModeBtn';
            modeBtn.className = 'btn btn-outline-primary btn-sm d-flex align-items-center gap-2';
            // Insert as first item
            toolbar.insertBefore(modeBtn, toolbar.firstChild);

            modeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const currentMode = modeBtn.getAttribute('data-mode');
                // If currently personal, switch to instructor (ignoreSection = false)
                // If currently instructor, switch to personal (ignoreSection = true)
                const newIgnoreSection = currentMode !== 'personal';
                loadPracticeSets(1, { ignoreSection: newIgnoreSection });
            });
        }

        modeBtn.style.display = ''; // Ensure visible

        if (isPersonal) {
            // We are in Personal mode, show button to switch to Instructor
            modeBtn.innerHTML =
                '<i class="fas fa-chalkboard-teacher"></i> <span>Instructor Resources</span>';
            modeBtn.setAttribute('data-mode', 'personal');
            modeBtn.classList.replace('btn-outline-primary', 'btn-primary');
            modeBtn.classList.remove('text-primary');
            modeBtn.classList.add('text-white');
            modeBtn.title = 'View instructor provided resources';
        } else {
            // We are in Instructor mode, show button to switch to Personal
            modeBtn.innerHTML = '<i class="fas fa-user"></i> <span>Personal Practice</span>';
            modeBtn.setAttribute('data-mode', 'instructor');
            modeBtn.classList.replace('btn-primary', 'btn-outline-primary');
            modeBtn.classList.remove('text-white');
            modeBtn.classList.add('text-primary');
            modeBtn.title = 'View your personal practice sets';
        }
    }

    // Load practice sets from API
    async function loadPracticeSets(page = 1, options = {}) {
        const { trackActivity = false, notifyTabs = true, ignoreSection = false } = options || {};

        try {
            practiceState.currentPage = page || 1;

            // Get section_id from URL
            const urlParams = new URLSearchParams(window.location.search);
            const sectionId = urlParams.get('section_id');

            let endpoint = API.sets;
            if (sectionId && !ignoreSection) {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('section_id', sectionId);
                endpoint = url.toString();
            }

            // Update mode button if section context exists
            if (sectionId) {
                updatePracticeModeButton(ignoreSection);
            } else {
                const btn = el('#practiceModeBtn');
                if (btn) btn.style.display = 'none';
            }

            console.debug('[Practice] Loading practice sets from:', endpoint);
            const response = await apiCall(endpoint);

            if (!response?.success || !Array.isArray(response.sets)) {
                console.error('[Practice] API response error:', response);
                throw new Error(response?.message || 'Failed to load practice sets');
            }

            // Ensure IDs are strings for consistent comparison
            practiceState.sets = response.sets.map((set) => ({
                ...set,
                id: set?.id != null ? String(set.id) : set.id
            }));

            // Normalize categories and persist any invalid ones
            await syncPracticeSetCategories({ trackInvalid: true });

            // Calculate total sets and pages
            practiceState.totalSets = practiceState.sets.length;
            practiceState.itemsPerPage = parseInt(
                el('#practicePerPageSelect')?.value || practiceState.itemsPerPage || 12
            );
            practiceState.totalPages =
                Math.ceil(practiceState.totalSets / practiceState.itemsPerPage) || 1;

            // Update pagination immediately with total count
            if (typeof window.setupPracticePagination === 'function') {
                window.setupPracticePagination(
                    practiceState.totalSets,
                    practiceState.currentPage,
                    practiceState.itemsPerPage,
                    practiceState.totalPages
                );
            }

            renderPracticeSets();
            renderPracticeCategories();
            await updateCategoryCounts();

            if (typeof updateResourceStatistics === 'function') {
                updateResourceStatistics();
            }

            if (trackActivity) {
                trackActivity(
                    'practice_load',
                    null,
                    `Loaded ${practiceState.sets.length} practice sets`
                );
            }

            if (notifyTabs) {
                try {
                    window.ResourcesTabs?.notifyPracticeUpdated({
                        sets: Array.isArray(practiceState.sets) ? [...practiceState.sets] : [],
                        category: window.getSelectedCategory?.() || 'All'
                    });
                } catch (err) {
                    console.error(
                        '[Practice] Failed to notify ResourcesTabs of practice update:',
                        err
                    );
                }
            }

            return practiceState.sets;
        } catch (error) {
            console.error('[Practice] Error loading practice sets:', error);
            practiceState.sets = [];
            practiceState.totalPages = 1;
            practiceState.currentPage = 1;

            // Check if it's an authentication error
            if (error.message.includes('Not authenticated') || error.message.includes('401')) {
                console.warn('[Practice] Authentication required - user may need to log in');
                const container = el('#practiceContainer');
                if (container) {
                    container.innerHTML = `
            <div class="alert alert-warning">
              <i class="fas fa-sign-in-alt me-2"></i>
              Please log in to view your practice sets.
            </div>
          `;
                }
                return;
            }

            // Show error state for other errors
            showEmptyState();
            const container = el('#practiceContainer');
            if (container) {
                const existingAlert = container.querySelector('.alert');
                if (existingAlert) {
                    existingAlert.innerHTML = `
            <i class="fas fa-exclamation-triangle me-2"></i>
            Failed to load practice sets. Please try again.
            <br><small class="text-muted">${error.message}</small>
          `;
                }
            }

            throw error;
        }
    }

    // Render Practice Categories
    function renderPracticeCategories() {
        const container = el('#practiceCategoriesList');
        if (!container) return;

        const sets = practiceState.sets || [];
        const counts = {};

        // Count sets per category
        sets.forEach((set) => {
            const cat = (set.category || 'Uncategorized').trim();
            counts[cat] = (counts[cat] || 0) + 1;
        });

        // Use categories from API, ensuring 'Uncategorized' and others are handled
        const apiCategories = practiceState.categories || [];
        const categoryMap = new Map();

        // Add 'Uncategorized' explicitly if it has items
        if (counts['Uncategorized']) {
            categoryMap.set('Uncategorized', {
                name: 'Uncategorized',
                count: counts['Uncategorized'],
                isSystem: true
            });
        }

        // Add API categories
        apiCategories.forEach((cat) => {
            categoryMap.set(cat.name, {
                id: cat.id,
                name: cat.name,
                count: counts[cat.name] || 0,
                isSystem: !cat.created_by, // created_by is null for system cats
                createdBy: cat.created_by
            });
        });

        // Add any other categories found in sets that aren't in API (legacy support)
        Object.keys(counts).forEach((catName) => {
            if (catName !== 'Uncategorized' && !categoryMap.has(catName)) {
                categoryMap.set(catName, { name: catName, count: counts[catName], isSystem: true });
            }
        });

        const sortedCategories = Array.from(categoryMap.values()).sort((a, b) =>
            a.name.localeCompare(b.name)
        );
        const current = practiceState.selectedCategory;

        let html = '';

        // Show only user-added categories (non-system)
        sortedCategories
            .filter((cat) => !cat.isSystem)
            .forEach((cat) => {
                const isActive = current === cat.name;
                const deleteBtn = !cat.isSystem
                    ? `<button class="btn btn-link btn-sm text-danger p-0 ms-2" onclick="deletePracticeCategory(${cat.id}, '${escapeHtml(cat.name)}');" title="Delete Category"><i class="fas fa-trash-alt"></i></button>`
                    : '';

                html += `
            <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center ${isActive ? 'active' : ''}" onclick="filterPracticeByCategory('${escapeHtml(cat.name)}'); return false;">
              <span class="d-flex align-items-center">
                <i class="fas fa-folder me-2"></i>${escapeHtml(cat.name)}
              </span>
              <div class="d-flex align-items-center">
                <span class="badge bg-secondary rounded-pill">${cat.count}</span>
                ${deleteBtn}
              </div>
            </a>
          `;
            });

        container.innerHTML = html;
    }

    window.renderPracticeCategories = renderPracticeCategories;

    // Filter by category
    window.filterPracticeByCategory = function (category) {
        // Toggle selection if clicking the same category
        if (practiceState.selectedCategory === category) {
            practiceState.selectedCategory = '';
        } else {
            practiceState.selectedCategory = category;
        }
        practiceState.currentPage = 1;
        renderPracticeCategories(); // Re-render to update active state
        renderPracticeSets();
    };

    // Legacy duplicate loader kept for backward compat; delegate to main paginated loader
    async function loadPracticeSetsLegacy() {
        return loadPracticeSets(practiceState.currentPage || 1);
    }

    // Render practice sets (main implementation)
    async function renderPracticeSets() {
        const container = el('#practiceCards');
        const emptyState = el('#practiceEmptyState');
        if (!container) return;

        if (!Array.isArray(practiceState.sets) || practiceState.sets.length === 0) {
            container.innerHTML = '';
            if (emptyState) emptyState.classList.remove('d-none');

            // Update pagination even if empty
            if (typeof window.setupPracticePagination === 'function') {
                window.setupPracticePagination(0, 1, practiceState.itemsPerPage || 12, 1);
            }
            return;
        }

        const normalizedSets = await syncPracticeSetCategories({ trackInvalid: false });
        const selected = String(practiceState.selectedCategory || '')
            .trim()
            .toLowerCase();
        const filtered =
            selected && selected !== 'all'
                ? normalizedSets.filter(
                      (s) =>
                          String(s.category || 'Uncategorized')
                              .trim()
                              .toLowerCase() === selected
                  )
                : normalizedSets;

        // Calculate pagination
        practiceState.totalSets = filtered.length;
        practiceState.itemsPerPage = parseInt(
            el('#practicePerPageSelect')?.value || practiceState.itemsPerPage || 12
        );
        practiceState.totalPages =
            Math.ceil(practiceState.totalSets / practiceState.itemsPerPage) || 1;

        // Validate current page
        if (practiceState.currentPage > practiceState.totalPages) {
            practiceState.currentPage = practiceState.totalPages;
        }
        if (practiceState.currentPage < 1) {
            practiceState.currentPage = 1;
        }

        // Slice for current page
        const startIndex = (practiceState.currentPage - 1) * practiceState.itemsPerPage;
        const endIndex = startIndex + practiceState.itemsPerPage;
        const paginatedSets = filtered.slice(startIndex, endIndex);

        if (paginatedSets.length === 0 && practiceState.totalSets > 0) {
            // Should not happen if logic is correct, unless totalSets is 0
            container.innerHTML = '';
            if (emptyState) emptyState.classList.remove('d-none');
        } else if (paginatedSets.length === 0) {
            container.innerHTML = '';
            if (emptyState) emptyState.classList.remove('d-none');
        } else {
            if (emptyState) emptyState.classList.add('d-none');
            const html = paginatedSets.map((set) => renderPracticeSetCard(set)).join('');
            container.innerHTML = html;
        }

        // Call the global pagination setup from resources.js
        if (typeof window.setupPracticePagination === 'function') {
            window.setupPracticePagination(
                practiceState.totalSets,
                practiceState.currentPage,
                practiceState.itemsPerPage,
                practiceState.totalPages
            );
        }
    }

    // Legacy duplicate renderer kept for backward compat; delegate to main implementation
    function renderPracticeSetsLegacy() {
        return renderPracticeSets();
    }

    function renderCardView(sets) {
        const container = el('#practiceCards');
        container.innerHTML = sets.map((set) => createSetCard(set)).join('');
    }

    function renderListView(sets) {
        const container = el('#practiceCards');
        container.innerHTML = `<div class="col-12">${sets.map((set) => createSetListItem(set)).join('')}</div>`;
    }

    function createSetListItem(set) {
        const termCount = set.term_count || 0;
        const sessions = set.study_sessions || 0;
        const avgScore = set.avg_score || 0;
        const lastStudied = formatDate(set.last_studied_at);
        const created = formatDate(set.created_at);

        return `
      <div class="practice-list-item mb-3" data-set-id="${set.id}">
        <div class="practice-list-content">
          <div class="practice-list-info">
            <h6 class="mb-1">${escapeHtml(set.title)}</h6>
            <div class="practice-list-meta">
              <span class="me-3"><i class="fas fa-clone me-1"></i>${termCount} terms</span>
              <span class="me-3"><i class="fas fa-calendar-plus me-1"></i>Created ${created}</span>
              <span><i class="fas fa-clock me-1"></i>Last studied ${lastStudied}</span>
            </div>
          </div>
          
          <div class="practice-list-stats">
            <div class="practice-list-stat me-3">
              <span class="fw-bold text-primary">${sessions}</span>
              <small class="text-muted d-block">Sessions</small>
            </div>
            <div class="practice-list-stat me-3">
              <span class="fw-bold text-success">${avgScore}%</span>
              <small class="text-muted d-block">Avg Score</small>
            </div>
          </div>
          
          <div class="practice-list-actions">
            <button class="btn btn-success btn-sm me-2" onclick="window.location.href='/NewFolder/student/frontend/views/practice_quiz.php?set_id=${set.id}'">
              <i class="fas fa-play me-1"></i>Study
            </button>
            <div class="btn-group">
              <button class="btn btn-outline-secondary btn-sm" onclick="editSet('${set.id}')" title="Edit">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-outline-secondary btn-sm" onclick="showSetDetails('${set.id}')" title="Details">
                <i class="fas fa-info-circle"></i>
              </button>
              <button class="btn btn-outline-danger btn-sm" onclick="deleteSet('${set.id}')" title="Delete">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
    }

    function createSetCard(set) {
        const termCount = set.term_count || 0;
        const studiedCount = set.studied_count || 0;
        const masteryPercent = termCount > 0 ? Math.round((studiedCount / termCount) * 100) : 0;
        const categoryName = set.category || 'Uncategorized';
        const created = parseDate(set.created_at);
        const updated = parseDate(set.updated_at);
        const createdText = created ? formatRelativeTime(set.created_at) : 'Never';
        const updatedText = updated ? formatRelativeTime(set.updated_at) : 'Never';

        return `
      <div class="col-md-4 resource-item" data-id="practice_${set.id}" data-title="${escapeHtml(set.title)}" data-type="practice">
        <div class="exam-card resource-card">
          <div class="exam-card__header d-flex justify-content-between align-items-center" style="background-color:#fbbf24;color:#1f2937;">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded d-flex align-items-center justify-content-center" style="width:36px;height:36px;background-color:#f59e0b;color:white;">
                <i class="fas fa-clone"></i>
              </div>
              <div class="exam-card__title resource-title">${escapeHtml(set.title)}</div>
            </div>
            <div class="d-flex align-items-center gap-2 ms-3">
              <div class="d-flex gap-2 text-center" style="font-size: 0.75rem;">
                <div>
                  <div class="fw-bold text-primary">${termCount}</div>
                  <small class="text-muted">TERMS</small>
                </div>
                <div>
                  <div class="fw-bold text-info">${studiedCount}</div>
                  <small class="text-muted">STUDIED</small>
                </div>
                <div>
                  <div class="fw-bold text-success">${masteryPercent}%</div>
                  <small class="text-muted">MASTERED</small>
                </div>
              </div>
            </div>
          </div>
          <div class="exam-card__body rc-body">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <span class="badge bg-secondary-subtle border text-secondary"><i class="fas fa-tag me-1"></i>${categoryName}</span>
              <span class="badge bg-warning-subtle border text-warning text-uppercase small">PRACTICE</span>
            </div>
            <div class="d-flex align-items-center gap-3 mb-2 small text-muted">
              <span><i class="fas fa-calendar-alt me-1"></i>Created ${createdText}</span>
              <span><i class="fas fa-edit me-1"></i>Modified ${updatedText}</span>
            </div>
            <div class="d-flex align-items-center justify-content-center mb-3">
              <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 w-100 text-center">
                <i class="fas fa-lock me-1"></i> PRIVATE
              </span>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2 rc-footer">
              <button type="button" class="btn btn-success btn-sm flex-fill" onclick="startPractice('${set.id}')">
                <i class="fas fa-play me-1"></i>Study
              </button>
              <div class="d-flex align-items-center gap-1">
                <button class="btn btn-outline-secondary btn-sm" onclick="editSet('${set.id}')" title="Edit">
                  <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm" onclick="showSetDetails('${set.id}')" title="Details">
                  <i class="fas fa-info-circle"></i>
                </button>
                <button class="btn btn-outline-danger btn-sm" onclick="deleteSet('${set.id}')" title="Delete">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    `;
    }

    function createSetListItem(set) {
        const termCount = set.term_count || 0;
        const lastStudied = formatDate(set.last_studied_at);

        return `
      <div class="card practice-list-item" data-set-id="${set.id}">
        <div class="practice-list-content">
          <div class="practice-list-info">
            <h6>${escapeHtml(set.title)}</h6>
            <div class="practice-list-meta">
              ${termCount} terms • Last studied ${lastStudied}
            </div>
          </div>
          
          <div class="practice-list-stats">
            <div class="practice-list-stat">
              <div class="practice-stat-number">${set.study_sessions || 0}</div>
              <div class="practice-stat-label">Sessions</div>
            </div>
            <div class="practice-list-stat">
              <div class="practice-stat-number">${set.avg_score || 0}%</div>
              <div class="practice-stat-label">Score</div>
            </div>
          </div>
          
          <div class="practice-list-actions">
            <button class="btn btn-success btn-sm" onclick="window.location.href='/NewFolder/student/frontend/views/practice_quiz.php?set_id=${set.id}'">
              <i class="fas fa-play me-1"></i> Study
            </button>
            <button class="btn btn-outline-secondary btn-sm" onclick="editSet('${set.id}')">
              <i class="fas fa-edit"></i>
            </button>
            <button class="btn btn-outline-secondary btn-sm" onclick="showSetDetails('${set.id}')">
              <i class="fas fa-info-circle"></i>
            </button>
          </div>
        </div>
      </div>
    `;
    }

    // Utility functions
    function sortSets(sets, sortBy) {
        switch (sortBy) {
            case 'recent':
                return sets.sort(
                    (a, b) =>
                        new Date(b.updated_at || b.created_at) -
                        new Date(a.updated_at || a.created_at)
                );
            case 'created':
                return sets.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            case 'name':
                return sets.sort((a, b) => a.title.localeCompare(b.title));
            case 'terms':
                return sets.sort((a, b) => (b.term_count || 0) - (a.term_count || 0));
            default:
                return sets;
        }
    }

    function showEmptyState() {
        const container = el('#practiceCards');
        const emptyState = el('#practiceEmptyState');

        if (container) container.innerHTML = '';
        if (emptyState) emptyState.classList.remove('d-none');
    }

    // Modal management
    function ensureModalInBody(selector) {
        try {
            const node = el(selector);
            if (node && node.parentElement !== document.body) {
                document.body.appendChild(node);
            }
        } catch (_) {}
    }

    async function openCreateSetModal() {
        // Use new V2 modal if available, fallback to legacy
        if (window.PracticeModalV2) {
            window.PracticeModalV2.open('create');
            return;
        }

        // Legacy modal code (kept for compatibility)
        try {
            document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('padding-right');
            document.body.style.removeProperty('overflow');
        } catch (_) {}

        ensureModalInBody('#practiceSetModal');

        const target = el('#practiceSetModal');
        if (!target) return;

        const modal = new bootstrap.Modal(target, { backdrop: true, keyboard: true, focus: true });
        await resetSetForm();
        const titleEl = el('#practiceSetModalLabel');
        if (titleEl) titleEl.textContent = 'Create New Practice Set';
        modal.show();

        initializeTooltips();
    }

    async function resetSetForm() {
        const titleInput = el('#setTitle');
        const descInput = el('#setDescription');
        const categorySelect = el('#setCategory');
        const quizModeSelect = el('#quizMode');
        const modalTitle = el('#practiceSetModalLabel');

        if (titleInput) titleInput.value = '';
        if (descInput) descInput.value = '';
        if (categorySelect) categorySelect.value = '';
        if (quizModeSelect) {
            quizModeSelect.value = 'flashcards';
            quizModeSelect.disabled = false; // Enable for new sets
        }
        if (modalTitle) modalTitle.textContent = 'Create New Practice Set';

        // Reset quiz options to defaults
        resetQuizOptions();

        // Refresh category dropdown
        await populateCategoryDropdown();

        const termsContainer = el('#termsContainer');
        const emptyState = el('#emptyTermsState');

        if (termsContainer) termsContainer.innerHTML = '';
        if (emptyState) emptyState.classList.remove('d-none');

        practiceState.editingSetId = null;
        termCounter = 0;
        updateTermCount();
    }

    function resetQuizOptions() {
        const optionDefaults = {
            shuffleQuestionsCreate: true,
            shuffleChoicesCreate: true,
            enableBacktrackingCreate: false,
            instantCheckCreate: true,
            focusModeCreate: false,
            showHintsCreate: false,
            caseSensitiveCreate: false,
            autoAdvanceCreate: false
        };

        Object.entries(optionDefaults).forEach(([id, defaultValue]) => {
            const checkbox = el(`#${id}`);
            if (checkbox) checkbox.checked = defaultValue;
        });
    }

    // Term management
    let termCounter = 0;

    function addNewTerm() {
        const container = el('#termsContainer');
        const emptyState = el('#emptyTermsState');

        if (!container) return;

        termCounter++;
        const termCard = createTermCard(termCounter, '', '');
        container.insertAdjacentHTML('beforeend', termCard);

        if (emptyState) emptyState.classList.add('d-none');

        const newCard = container.lastElementChild;
        const termInput = newCard.querySelector('.term-input');
        const definitionInput = newCard.querySelector('.definition-input');

        // Add validation event listeners
        if (termInput && definitionInput) {
            const validateInputs = debounce(() => {
                const term = termInput.value;
                const definition = definitionInput.value;
                const quizModeSelect = el('#quizMode');
                const quizMode = quizModeSelect ? quizModeSelect.value : 'flashcards';
                const validation = validateTermDefinitionPair(term, definition, quizMode);
                showValidationWarning(newCard, validation);
            }, 500);

            termInput.addEventListener('input', validateInputs);
            definitionInput.addEventListener('input', validateInputs);
            termInput.focus();
        }

        updateTermCount();
    }

    // Make addNewTerm globally available
    window.addNewTerm = addNewTerm;

    function createTermCard(number, term = '', definition = '') {
        return `
      <div class="term-card" data-term-number="${number}">
        <div class="term-card-header">
          <div class="d-flex align-items-center">
            <div class="drag-handle me-2">
              <i class="fas fa-grip-vertical"></i>
            </div>
            <div class="term-number">${number}</div>
          </div>
          <div class="term-actions">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="duplicateTerm(this)" title="Duplicate">
              <i class="fas fa-copy"></i>
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteTerm(this)" title="Delete">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </div>
        <div class="term-card-body">
          <div class="term-input-group">
            <label>Term</label>
            <input type="text" class="form-control term-input" value="${escapeHtml(term)}" placeholder="Enter the term...">
          </div>
          <div class="term-input-group">
            <label>Definition</label>
            <textarea class="form-control definition-input term-textarea" placeholder="Enter the definition...">${escapeHtml(definition)}</textarea>
          </div>
        </div>
      </div>
    `;
    }

    function updateTermCount() {
        const countEl = el('#termCount');
        const termCards = els('.term-card');
        if (countEl) countEl.textContent = termCards.length;
    }

    window.clearAllTerms = async function() {
        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Clear all terms?',
                text: "This cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, clear all'
            });
            
            if (result.isConfirmed) {
                const container = el('#termsContainer');
                const emptyState = el('#emptyTermsState');

                if (container) container.innerHTML = '';
                if (emptyState) emptyState.classList.remove('d-none');

                termCounter = 0;
                updateTermCount();
            }
        } else {
             console.error('SweetAlert2 is not loaded.');
        }
    };

    // Global functions for onclick handlers
    // Start practice with settings modal
    window.startPractice = async function (setId) {
        console.log(
            'Starting practice for set ID:',
            setId,
            'Available sets:',
            practiceState.sets.map((s) => s.id)
        );
        const set = practiceState.sets.find((s) => s.id === String(setId));
        if (!set) {
            toast({
                title: 'Error',
                text: 'Practice set not found. Please refresh the page.',
                icon: 'error'
            });
            loadPracticeSets(); // Refresh the sets
            return;
        }

        try {
            // Update last_studied_at
            await apiCall(API.sets, {
                method: 'PATCH',
                body: JSON.stringify({ id: parseInt(setId), action: 'start_practice' })
            });

            // Update local state
            set.last_studied_at = new Date().toISOString();

            // Refresh the display to show updated time
            renderPracticeSets();
        } catch (error) {
            console.error('Error updating last studied time:', error);
            // Continue anyway, don't block the user
        }

        practiceState.currentSet = set;
        const modal = new bootstrap.Modal(el('#practiceSettingsModal'));
        modal.show();
    };

    // Start practice immediately with default flashcard mode
    window.startPracticeImmediately = async function (setId) {
        console.log('Starting practice immediately for set ID:', setId);
        const set = practiceState.sets.find((s) => s.id === String(setId));
        if (!set) {
            toast({
                title: 'Error',
                text: 'Practice set not found. Please refresh the page.',
                icon: 'error'
            });
            loadPracticeSets(); // Refresh the sets
            return;
        }

        try {
            // Update last_studied_at
            await apiCall(API.sets, {
                method: 'PATCH',
                body: JSON.stringify({ id: parseInt(setId), action: 'start_practice' })
            });

            // Update local state
            set.last_studied_at = new Date().toISOString();

            // Refresh the display to show updated time
            renderPracticeSets();
            if (window.loadResources) {
                window.loadResources();
            }
        } catch (error) {
            console.error('Error updating last studied time:', error);
            // Continue anyway, don't block the user
        }

        // Set current set and start flashcards immediately
        practiceState.currentSet = set;

        // Start flashcards mode directly (redirect)
        if (window.startFlashcardsMode) {
            window.startFlashcardsMode(set);
        } else {
            // Fallback: redirect to practice runner
            const mode = set.quiz_mode || 'flashcards';
            const base =
                window.PRACTICE_RUN_URL || '/NewFolder/student/frontend/views/practice_quiz.php';
            const url = `${base}?set_id=${encodeURIComponent(set.id)}&mode=${encodeURIComponent(mode)}`;
            window.location.href = url;
        }
    };

    // Configurable practice runner URL. If you use a different path, override window.PRACTICE_RUN_URL before calling start.
    window.PRACTICE_RUN_URL =
        window.PRACTICE_RUN_URL || '/NewFolder/student/frontend/views/practice_quiz.php';

    // Default launcher: redirect to a dedicated quiz/practice page with set_id and mode
    window.startFlashcardsMode = function (set) {
        try {
            const mode = set.quiz_mode || 'flashcards';
            const base =
                window.PRACTICE_RUN_URL || '/NewFolder/student/frontend/views/practice_quiz.php';
            const url = `${base}?set_id=${encodeURIComponent(set.id)}&mode=${encodeURIComponent(mode)}`;
            window.location.href = url;
        } catch (e) {
            console.error('Failed to launch practice runner:', e);
            toast({ title: 'Error', text: 'Could not open practice runner.', icon: 'error' });
        }
    };

    window.editSet = async function (setId) {
        try {
            // Load set details with terms from API
            const response = await apiCall(`${API.sets}?id=${setId}`);
            if (!response.success || !response.set) {
                throw new Error(response.message || 'Failed to load set details');
            }

            const setData = response.set;

            // Populate the modal with existing data
            practiceState.editingSetId = setId;
            const titleInput = el('#setTitle');
            const descInput = el('#setDescription');
            const categorySelect = el('#setCategory');
            const quizModeSelect = el('#quizMode');

            if (titleInput) titleInput.value = setData.title || '';
            if (descInput) descInput.value = setData.description || '';
            if (categorySelect) {
                await populateCategoryDropdown();
                categorySelect.value = setData.category || '';
            }
            if (quizModeSelect) {
                quizModeSelect.value = setData.quiz_mode || 'flashcards';
                // Make quiz mode readonly when editing
                quizModeSelect.disabled = true;
            }

            // Reset all quiz options to defaults first
            resetQuizOptions();

            // Clear and populate terms
            const termsContainer = el('#termsContainer');
            const emptyState = el('#emptyTermsState');

            if (termsContainer) termsContainer.innerHTML = '';
            if (emptyState) emptyState.classList.add('d-none');

            termCounter = 0;

            if (setData.terms && setData.terms.length > 0) {
                setData.terms.forEach((term) => {
                    termCounter++;
                    const termCard = createTermCard(termCounter, term.term, term.definition);
                    termsContainer.insertAdjacentHTML('beforeend', termCard);

                    // Add validation listeners to existing terms
                    const newCard = termsContainer.lastElementChild;
                    const termInput = newCard.querySelector('.term-input');
                    const definitionInput = newCard.querySelector('.definition-input');

                    if (termInput && definitionInput) {
                        const validateInputs = debounce(() => {
                            const termValue = termInput.value;
                            const definitionValue = definitionInput.value;
                            const quizMode = quizModeSelect ? quizModeSelect.value : 'flashcards';
                            const validation = validateTermDefinitionPair(
                                termValue,
                                definitionValue,
                                quizMode
                            );
                            showValidationWarning(newCard, validation);
                        }, 500);

                        termInput.addEventListener('input', validateInputs);
                        definitionInput.addEventListener('input', validateInputs);
                    }
                });
            } else {
                if (emptyState) emptyState.classList.remove('d-none');
            }

            updateTermCount();

            // Update modal title
            const modalTitle = el('#practiceSetModalLabel');
            if (modalTitle) modalTitle.textContent = 'Edit Practice Set';

            // Show modal
            const modal = new bootstrap.Modal(el('#practiceSetModal'));
            modal.show();
        } catch (error) {
            console.error('Error editing set:', error);
            toast({ title: 'Error', text: 'Failed to load set for editing', icon: 'error' });
        }
    };

    window.showSetDetails = async function (setId) {
        const set = practiceState.sets.find((s) => s.id === String(setId));
        if (!set) {
            toast({
                title: 'Error',
                text: 'Practice set not found. Please refresh the page.',
                icon: 'error'
            });
            loadPracticeSets(); // Refresh the sets
            return;
        }

        // Fetch detailed statistics
        let detailedStats = null;
        try {
            const response = await apiCall(`${API.sessions}?set_id=${setId}&stats=true`);
            if (response.success) {
                detailedStats = response.stats;
            }
        } catch (error) {
            console.warn('Could not fetch detailed statistics:', error);
        }

        const termCount = set.term_count || 0;
        const sessions = set.study_sessions || 0;
        const avgScore = set.avg_score || 0;
        const created = formatDate(set.created_at);
        const lastStudied = formatDate(set.last_studied_at);

        // Calculate performance metrics
        const masteryRate = detailedStats
            ? Math.round((detailedStats.mastered_terms / Math.max(termCount, 1)) * 100)
            : 0;
        const totalTimeSpent = detailedStats ? Math.round(detailedStats.total_time_spent / 60) : 0; // Convert to minutes
        const averageSessionTime =
            sessions > 0 && detailedStats
                ? Math.round(detailedStats.total_time_spent / sessions / 60)
                : 0;

        const detailsHtml = `
      <div class="modern-set-details">
        <!-- Header Section -->
        <div class="details-header">
          <div class="header-content">
            <div class="set-info">
              <div class="set-avatar">
                <i class="fas fa-layer-group"></i>
              </div>
              <div class="set-meta">
                <h4 class="set-title">${escapeHtml(set.title)}</h4>
                <div class="set-badges">
                  <span class="mode-badge ${set.quiz_mode || 'flashcards'}">${(set.quiz_mode?.replace('_', ' ') || 'flashcards').toUpperCase()}</span>
                  <span class="terms-count">${termCount} terms</span>
                </div>
              </div>
            </div>
            <div class="quick-actions">
              <button class="action-btn primary" onclick="window.location.href='/NewFolder/student/frontend/views/practice_quiz.php?set_id=${setId}'" title="Start Practice">
                <i class="fas fa-play"></i>
                <span>Practice</span>
              </button>
              <button class="action-btn secondary" onclick="editSet('${setId}')" title="Edit Set">
                <i class="fas fa-edit"></i>
              </button>
              <button class="action-btn tertiary" onclick="exportSetData('${setId}')" title="Export">
                <i class="fas fa-download"></i>
              </button>
            </div>
          </div>
          ${set.description ? `<p class="set-description">${escapeHtml(set.description)}</p>` : ''}
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
          <div class="stat-item primary">
            <div class="stat-icon"><i class="fas fa-book-open"></i></div>
            <div class="stat-content">
              <div class="stat-value">${termCount}</div>
              <div class="stat-label">Total Terms</div>
            </div>
          </div>
          <div class="stat-item success">
            <div class="stat-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="stat-content">
              <div class="stat-value">${sessions}</div>
              <div class="stat-label">Study Sessions</div>
            </div>
          </div>
          <div class="stat-item info">
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            <div class="stat-content">
              <div class="stat-value">${avgScore}%</div>
              <div class="stat-label">Avg Score</div>
            </div>
          </div>
          <div class="stat-item warning">
            <div class="stat-icon"><i class="fas fa-trophy"></i></div>
            <div class="stat-content">
              <div class="stat-value">${masteryRate}%</div>
              <div class="stat-label">Mastery Rate</div>
            </div>
          </div>
        </div>

        <!-- Progress Section -->
        <div class="progress-section">
          <h6 class="section-title">Learning Progress</h6>
          <div class="progress-item">
            <div class="progress-header">
              <span class="progress-label">Overall Mastery</span>
              <span class="progress-value">${masteryRate}%</span>
            </div>
            <div class="modern-progress">
              <div class="progress-track">
                <div class="progress-fill mastery" style="width: ${masteryRate}%"></div>
              </div>
            </div>
          </div>
          ${
              avgScore > 0
                  ? `
          <div class="progress-item">
            <div class="progress-header">
              <span class="progress-label">Quiz Performance</span>
              <span class="progress-value">${avgScore}%</span>
            </div>
            <div class="modern-progress">
              <div class="progress-track">
                <div class="progress-fill ${avgScore >= 80 ? 'excellent' : avgScore >= 60 ? 'good' : 'needs-work'}" style="width: ${avgScore}%"></div>
              </div>
            </div>
          </div>
          `
                  : ''
          }
        </div>

        <!-- Time Analytics -->
        ${
            detailedStats
                ? `
        <div class="time-section">
          <h6 class="section-title">Time Analytics</h6>
          <div class="time-stats">
            <div class="time-item">
              <div class="time-icon primary"><i class="fas fa-clock"></i></div>
              <div class="time-content">
                <div class="time-value">${totalTimeSpent} min</div>
                <div class="time-label">Total Study Time</div>
              </div>
            </div>
            <div class="time-item">
              <div class="time-icon success"><i class="fas fa-stopwatch"></i></div>
              <div class="time-content">
                <div class="time-value">${averageSessionTime} min</div>
                <div class="time-label">Avg Session</div>
              </div>
            </div>
          </div>
        </div>
        `
                : ''
        }

        <!-- Metadata Footer -->
        <div class="metadata-footer">
          <div class="metadata-grid">
            <div class="metadata-item">
              <div class="metadata-label">Created</div>
              <div class="metadata-value">${created}</div>
            </div>
            <div class="metadata-item">
              <div class="metadata-label">Last Studied</div>
              <div class="metadata-value">${lastStudied || 'Never'}</div>
            </div>
            <div class="metadata-item">
              <div class="metadata-label">Category</div>
              <div class="metadata-value">${set.category || 'Uncategorized'}</div>
            </div>
            <div class="metadata-item">
              <div class="metadata-label">Visibility</div>
              <div class="metadata-value"><span class="visibility-badge">Private</span></div>
            </div>
          </div>
        </div>
      </div>
    `;

        Swal.fire({
            title: '',
            html: detailsHtml,
            showConfirmButton: true,
            confirmButtonText: 'Close',
            width: '95%',
            customClass: {
                popup: 'swal-enhanced-details',
                htmlContainer: 'p-0'
            },
            didOpen: () => {
                // Add custom styles for the enhanced modal
                const style = document.createElement('style');
                style.textContent = `
          .swal2-popup.swal-enhanced-details {
            border-radius: 1.5rem !important;
            z-index: 9999 !important;
            max-width: 1000px !important;
            overflow: visible !important;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.15) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
          }
          
          .modal#practiceSetModal {
            z-index: 10050 !important;
          }
          
          .modal-backdrop {
            z-index: 10040 !important;
          }
          
          .modern-set-details {
            padding: 0;
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
            border-radius: 1.5rem;
            overflow: hidden;
          }
          
          /* Header Section */
          .details-header {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
          }
          
          .details-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(50%, -50%);
          }
          
          .header-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            z-index: 2;
          }
          
          .set-info {
            display: flex;
            align-items: center;
            gap: 1rem;
          }
          
          .set-avatar {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
          }
          
          .set-title {
            margin: 0 0 0.5rem 0;
            font-size: 1.75rem;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
          }
          
          .set-badges {
            display: flex;
            gap: 0.75rem;
            align-items: center;
          }
          
          .mode-badge {
            background: rgba(255, 255, 255, 0.25);
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
          }
          
          .terms-count {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 500;
          }
          
          .quick-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
          }
          
          .action-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.75rem;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            cursor: pointer;
          }
          
          .action-btn.primary {
            background: rgba(255, 255, 255, 0.25);
            padding: 0.75rem 1.25rem;
          }
          
          .action-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
          }
          
          .set-description {
            margin: 1.5rem 0 0 0;
            opacity: 0.9;
            font-size: 1rem;
            line-height: 1.5;
          }
          
          /* Stats Grid */
          .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            padding: 2rem;
            background: white;
          }
          
          .stat-item {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
          }
          
          .stat-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--stat-color);
          }
          
          .stat-item.primary { --stat-color: #3b82f6; }
          .stat-item.success { --stat-color: #10b981; }
          .stat-item.info { --stat-color: #06b6d4; }
          .stat-item.warning { --stat-color: #f59e0b; }
          
          .stat-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
          }
          
          .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: white;
          }
          
          .stat-icon.primary { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
          .stat-icon.success { background: linear-gradient(135deg, #10b981, #059669); }
          .stat-icon.info { background: linear-gradient(135deg, #06b6d4, #0891b2); }
          .stat-icon.warning { background: linear-gradient(135deg, #f59e0b, #d97706); }
          
          .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
          }
          
          .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
          }
          
          /* Progress Section */
          .progress-section, .time-section {
            padding: 2rem;
            background: #f9fafb;
          }
          
          .section-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1.5rem;
          }
          
          .progress-item {
            margin-bottom: 1.5rem;
          }
          
          .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
          }
          
          .progress-label {
            font-weight: 600;
            color: #374151;
          }
          
          .progress-value {
            font-weight: 700;
            color: #1f2937;
          }
          
          .modern-progress {
            position: relative;
          }
          
          .progress-track {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
          }
          
          .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.6s ease;
          }
          
          .progress-fill.mastery { background: linear-gradient(90deg, #10b981, #059669); }
          .progress-fill.excellent { background: linear-gradient(90deg, #10b981, #059669); }
          .progress-fill.good { background: linear-gradient(90deg, #f59e0b, #d97706); }
          .progress-fill.needs-work { background: linear-gradient(90deg, #ef4444, #dc2626); }
          
          /* Time Stats */
          .time-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
          }
          
          .time-item {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
          }
          
          .time-icon {
            width: 40px;
            height: 40px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
          }
          
          .time-icon.primary { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
          .time-icon.success { background: linear-gradient(135deg, #10b981, #059669); }
          
          .time-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
          }
          
          .time-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
          }
          
          /* Metadata Footer */
          .metadata-footer {
            padding: 2rem;
            background: white;
            border-top: 1px solid #e5e7eb;
          }
          
          .metadata-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
          }
          
          .metadata-item {
            text-align: center;
          }
          
          .metadata-label {
            font-size: 0.75rem;
            color: #6b7280;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
          }
          
          .metadata-value {
            font-size: 0.875rem;
            color: #1f2937;
            font-weight: 600;
          }
          
          .visibility-badge {
            background: #e5e7eb;
            color: #374151;
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
          }
        `;
                document.head.appendChild(style);
            }
        });
    };

    // Export set data function
    window.exportSetData = async function (setId) {
        const set = practiceState.sets.find((s) => s.id === String(setId));
        if (!set) {
            toast({ title: 'Error', text: 'Practice set not found.', icon: 'error' });
            return;
        }

        // Show export options
        const { value: exportFormat } = await Swal.fire({
            title: 'Export Format',
            text: 'Choose how you want to export your practice set:',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'PDF Document',
            cancelButtonText: 'Word Document',
            reverseButtons: true,
            customClass: {
                confirmButton: 'btn btn-danger',
                cancelButton: 'btn btn-primary'
            }
        });

        if (exportFormat === undefined) return; // User cancelled

        const isPDF = exportFormat === true;

        if (!set.terms || set.terms.length === 0) {
            toast({ title: 'Warning', text: 'No terms to export in this set.', icon: 'warning' });
            return;
        }

        if (isPDF) {
            // Create PDF using jsPDF (we'll need to load it dynamically)
            if (!window.jsPDF) {
                // Load jsPDF library dynamically
                const script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
                script.onload = () => createPDF(set);
                document.head.appendChild(script);
            } else {
                createPDF(set);
            }
        } else {
            // Create Word document
            createWordDoc(set);
        }
    };

    function createPDF(set) {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        // Set title
        doc.setFontSize(20);
        doc.setFont(undefined, 'bold');
        doc.text(set.title, 20, 30);

        // Add description if exists
        let yPos = 50;
        if (set.description) {
            doc.setFontSize(12);
            doc.setFont(undefined, 'normal');
            doc.text(`Description: ${set.description}`, 20, yPos);
            yPos += 20;
        }

        // Add terms
        doc.setFontSize(14);
        doc.setFont(undefined, 'bold');
        doc.text('Terms and Definitions', 20, yPos);
        yPos += 15;

        set.terms.forEach((term, index) => {
            if (yPos > 270) {
                // Start new page if needed
                doc.addPage();
                yPos = 30;
            }

            doc.setFontSize(12);
            doc.setFont(undefined, 'bold');
            doc.text(`${index + 1}. ${term.term}`, 20, yPos);
            yPos += 10;

            doc.setFont(undefined, 'normal');
            const lines = doc.splitTextToSize(term.definition, 170);
            doc.text(lines, 25, yPos);
            yPos += lines.length * 7 + 10;
        });

        // Save the PDF
        doc.save(`${set.title.replace(/[^a-z0-9]/gi, '_').toLowerCase()}_terms.pdf`);
        toast({ title: 'Success', text: 'PDF exported successfully!', icon: 'success' });
    }

    function createWordDoc(set) {
        // Create HTML content for Word document
        let htmlContent = `
      <html>
        <head>
          <meta charset="utf-8">
          <title>${set.title}</title>
          <style>
            body { font-family: Arial, sans-serif; margin: 40px; }
            h1 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
            .term { margin: 20px 0; padding: 15px; border-left: 4px solid #3498db; background: #f8f9fa; }
            .term-title { font-weight: bold; font-size: 16px; color: #2c3e50; margin-bottom: 8px; }
            .term-definition { font-size: 14px; line-height: 1.5; color: #34495e; }
            .description { font-style: italic; color: #7f8c8d; margin-bottom: 30px; }
          </style>
        </head>
        <body>
          <h1>${set.title}</h1>
          ${set.description ? `<p class="description">${set.description}</p>` : ''}
          <div class="terms">
    `;

        set.terms.forEach((term, index) => {
            htmlContent += `
        <div class="term">
          <div class="term-title">${index + 1}. ${term.term}</div>
          <div class="term-definition">${term.definition}</div>
        </div>
      `;
        });

        htmlContent += `
          </div>
        </body>
      </html>
    `;

        // Create and download Word document
        const blob = new Blob([htmlContent], { type: 'application/msword' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute(
            'download',
            `${set.title.replace(/[^a-z0-9]/gi, '_').toLowerCase()}_terms.doc`
        );
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        toast({ title: 'Success', text: 'Word document exported successfully!', icon: 'success' });
    }

    window.deleteSet = async function (setId) {
        const set = practiceState.sets.find((s) => s.id === String(setId));
        if (!set) {
            toast({
                title: 'Error',
                text: 'Practice set not found. Please refresh the page.',
                icon: 'error'
            });
            loadPracticeSets(); // Refresh the sets
            return;
        }

        const result = await Swal.fire({
            title: 'Delete Practice Set',
            html: `Are you sure you want to delete <strong>"${escapeHtml(set.title)}"</strong>?<br><small class="text-muted">This action cannot be undone.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        });

        if (result.isConfirmed) {
            try {
                const response = await apiCall(API.sets, {
                    method: 'DELETE',
                    body: JSON.stringify({ id: parseInt(setId) })
                });

                if (response.success) {
                    toast({
                        title: 'Deleted!',
                        text: 'Practice set has been deleted',
                        icon: 'success'
                    });
                    loadPracticeSets(); // Reload the sets
                } else {
                    throw new Error(response.message || 'Failed to delete set');
                }
            } catch (error) {
                console.error('Error deleting set:', error);
                toast({ title: 'Error', text: 'Failed to delete the set', icon: 'error' });
            }
        }
    };

    window.deleteTerm = function (button) {
        const termCard = button.closest('.term-card');
        if (!termCard) return;

        termCard.remove();
        renumberTerms();
        updateTermCount();

        const container = el('#termsContainer');
        const emptyState = el('#emptyTermsState');
        const remainingTerms = container.querySelectorAll('.term-card');

        if (remainingTerms.length === 0 && emptyState) {
            emptyState.classList.remove('d-none');
        }
    };

    window.duplicateTerm = function (button) {
        const termCard = button.closest('.term-card');
        if (!termCard) return;

        const termInput = termCard.querySelector('.term-input');
        const definitionInput = termCard.querySelector('.definition-input');

        const term = termInput ? termInput.value : '';
        const definition = definitionInput ? definitionInput.value : '';

        termCounter++;
        const newTermCard = createTermCard(termCounter, term, definition);
        termCard.insertAdjacentHTML('afterend', newTermCard);

        updateTermCount();
    };

    function renumberTerms() {
        const termCards = els('.term-card');
        termCards.forEach((card, index) => {
            const number = index + 1;
            card.dataset.termNumber = number;
            const numberEl = card.querySelector('.term-number');
            if (numberEl) numberEl.textContent = number;
        });
        termCounter = termCards.length;
    }

    function onSaveSetBtnClick(event) {
        console.debug('[Practice][SaveSetBtn] Click captured', {
            timestamp: new Date().toISOString(),
            type: event?.type,
            defaultPrevented: event?.defaultPrevented,
            target: event?.target?.id || null,
            currentTarget: event?.currentTarget?.id || null
        });

        try {
            if (!practiceState) {
                console.warn('[Practice][SaveSetBtn] practiceState is undefined at click time');
            }
        } catch (err) {
            console.warn('[Practice][SaveSetBtn] Failed to inspect practiceState', err);
        }

        saveSet(event);
    }

    async function saveSet() {
        console.groupCollapsed('[Practice][SaveSet] Trace');

        const debug = {
            startedAt: new Date().toISOString(),
            editingId: practiceState?.editingSetId ?? null,
            validation: {
                termCardsFound: 0,
                blockingErrors: [],
                acceptedTerms: 0,
                skippedEmptyCards: 0
            },
            payload: null,
            api: {
                method: null,
                request: null,
                response: null,
                durationMs: null,
                error: null
            }
        };

        try {
            console.debug(
                '[Practice][SaveSet] Initial practiceState snapshot:',
                JSON.parse(JSON.stringify(practiceState))
            );
        } catch (_) {
            console.debug('[Practice][SaveSet] Initial practiceState snapshot not serializable');
        }

        // Basic validation
        const titleInput = el('#setTitle');
        if (!titleInput || !titleInput.value.trim()) {
            debug.validation.blockingErrors.push('Missing set title');
            console.warn(
                '[Practice][SaveSet] Blocking validation error: missing title',
                debug.validation
            );
            console.groupEnd();
            toast({ title: 'Error', text: 'Please enter a title for your set', icon: 'error' });
            return;
        }

        // Collect terms with improved validation
        const terms = [];
        const termCards = els('.term-card');
        let hasBlockingErrors = false;

        debug.validation.termCardsFound = termCards.length;
        console.debug('[Practice][SaveSet] Term cards located:', termCards.length);

        for (const card of termCards) {
            const termInput = card.querySelector('.term-input');
            const definitionInput = card.querySelector('.definition-input');

            const term = termInput ? termInput.value.trim() : '';
            const definition = definitionInput ? definitionInput.value.trim() : '';

            if (term || definition) {
                // Only validate if both fields have content
                if (term && definition) {
                    const quizMode = el('#quizMode')?.value || 'flashcards';
                    const validation = validateTermDefinitionPair(term, definition, quizMode);

                    // Show validation feedback
                    const hasErrors = validation.errors && validation.errors.length > 0;
                    showValidationWarning(card, validation);

                    if (hasErrors) {
                        hasBlockingErrors = true;
                        debug.validation.blockingErrors.push({
                            reason: 'validation_failed',
                            term,
                            definition,
                            validation
                        });
                    } else {
                        terms.push({ term, definition });
                        debug.validation.acceptedTerms++;
                    }
                } else {
                    // Missing term or definition
                    hasBlockingErrors = true;
                    const validation = {
                        errors: ['Both term and definition are required'],
                        warnings: []
                    };
                    showValidationWarning(card, validation);
                    debug.validation.blockingErrors.push({
                        reason: 'missing_term_or_definition',
                        term,
                        definition
                    });
                }
            } else {
                debug.validation.skippedEmptyCards++;
            }
        }

        if (hasBlockingErrors) {
            console.warn('[Practice][SaveSet] Validation prevented save:', debug.validation);
            console.groupEnd();
            toast({
                title: 'Validation Errors',
                text: 'Please fix the highlighted issues before saving',
                icon: 'warning'
            });
            return;
        }

        if (terms.length === 0) {
            debug.validation.blockingErrors.push('No valid terms collected');
            console.warn('[Practice][SaveSet] No valid terms collected', debug.validation);
            console.groupEnd();
            toast({
                title: 'Error',
                text: 'Please add at least one valid term and definition',
                icon: 'error'
            });
            return;
        }

        console.debug(
            '[Practice][SaveSet] Terms accepted:',
            debug.validation.acceptedTerms,
            'Skipped empty cards:',
            debug.validation.skippedEmptyCards
        );

        // Prepare data payload
        const tagsInput = el('#setTags');
        const tags = tagsInput
            ? tagsInput.value
                  .split(',')
                  .map((tag) => tag.trim())
                  .filter(Boolean)
            : [];
        const setData = {
            title: titleInput.value.trim(),
            description: el('#setDescription')?.value?.trim() || '',
            category: el('#setCategory')?.value || '',
            quiz_mode: el('#quizMode')?.value || 'flashcards',
            tags: tags,
            terms: terms
        };

        // Add ID for editing
        const isEditing = practiceState.editingSetId;
        if (isEditing) {
            setData.id = parseInt(practiceState.editingSetId, 10);
        }

        debug.payload = {
            title: setData.title,
            descriptionLength: setData.description.length,
            category: setData.category,
            quizMode: setData.quiz_mode,
            tagCount: tags.length,
            termCount: terms.length,
            hasId: Boolean(setData.id)
        };

        console.group('[Practice][SaveSet] Clicked save button');
        console.debug('[Practice][SaveSet] Current mode:', isEditing ? 'edit' : 'create');
        console.debug('[Practice][SaveSet] Payload diagnostics:', debug.payload);
        console.debug('[Practice][SaveSet] Tags array:', setData.tags);

        try {
            const api = window.PracticeSetsSaveAPI;
            const saveFn = isEditing ? api?.update : api?.create;

            if (typeof saveFn !== 'function') {
                debug.api.error = 'PracticeSetsSaveAPI missing on window';
                throw new Error('Save API not available. Please reload the page and try again.');
            }

            const methodName = isEditing ? 'update' : 'create';
            debug.api.method = methodName;
            debug.api.request = JSON.parse(JSON.stringify(setData));
            debug.api.startedAt = performance.now();
            console.debug(
                `[Practice][SaveSet] Invoking PracticeSetsSaveAPI.${methodName}`,
                debug.api.request
            );

            const result = await saveFn(setData).catch((err) => {
                debug.api.error = err;
                throw err;
            });

            debug.api.durationMs = performance.now() - debug.api.startedAt;
            debug.api.response = result;
            console.debug(
                '[Practice][SaveSet] Raw API response:',
                result,
                'Duration(ms):',
                debug.api.durationMs
            );

            if (!result || result.success !== true) {
                debug.api.error = result;
                throw new Error(
                    result?.message || `Failed to ${isEditing ? 'update' : 'create'} practice set`
                );
            }

            const savedSet = result.set || null;
            const action = result.created ? 'created' : result.updated ? 'updated' : 'saved';
            console.debug('[Practice][SaveSet] Success state:', { action, savedSet });
            toast({
                title: 'Success!',
                text: `Practice set ${action} successfully`,
                icon: 'success'
            });

            if (savedSet) {
                const savedId = String(savedSet.id);
                practiceState.sets = practiceState.sets.filter((set) => String(set.id) !== savedId);
                practiceState.sets.unshift(savedSet);
                console.debug('[Practice][SaveSet] practiceState.sets refreshed with saved set');
            }

            const modal = bootstrap.Modal.getInstance(el('#practiceSetModal'));
            if (modal) {
                modal.hide();
                console.debug('[Practice][SaveSet] Modal closed');
            }

            await resetSetForm();
            console.debug('[Practice][SaveSet] Form reset complete');
            await loadPracticeSets();
            console.debug('[Practice][SaveSet] Practice sets reloaded');
        } catch (error) {
            debug.api.error = debug.api.error || error;
            console.error('[Practice][SaveSet] Failure context:', debug);
            console.groupEnd();
            console.groupEnd();
            console.error('[SaveSet] Error:', error);
            toast({
                title: 'Save Failed',
                text: error.message || 'An unexpected error occurred. Please try again.',
                icon: 'error'
            });
            setSaveButtonState(false);
            return;
        }

        setSaveButtonState(false);
        console.info('[Practice][SaveSet] Practice set saved successfully');
        console.debug('[Practice][SaveSet] Success context:', debug);
        console.groupEnd();
        console.groupEnd();
    }

    function importTermsFromFile(terms) {
        const container = el('#termsContainer');
        const emptyState = el('#emptyTermsState');

        if (!container) return;

        // Hide empty state
        if (emptyState) emptyState.classList.add('d-none');
        // Add each term
        terms.forEach((termData) => {
            termCounter++;
            const termCard = createTermCard(termCounter, termData.term, termData.definition);
            container.insertAdjacentHTML('beforeend', termCard);
        });

        updateTermCount();
        toast({
            title: 'Success!',
            text: `Imported ${terms.length} terms from file`,
            icon: 'success'
        });
    }

    // File Processing Function
    async function processFile() {
        const fileInput = el('#fileInput');
        const progressDiv = el('#fileUploadProgress');
        const previewDiv = el('#filePreview');
        const processFileBtn = el('#processFileBtn');
        const confirmFileBtn = el('#confirmFileImportBtn');
        const processingMethod =
            document.querySelector('input[name="processingMethod"]:checked')?.value || 'auto';
        const separator = el('#fileSeparator')?.value || 'tab';

        if (!fileInput || !fileInput.files[0]) {
            toast({ title: 'Error', text: 'Please select a file', icon: 'error' });
            return;
        }

        const file = fileInput.files[0];
        const fileExtension = file.name.split('.').pop().toLowerCase();

        // Validate file type
        const allowedTypes = ['txt', 'csv', 'tsv', 'pdf', 'doc', 'docx', 'rtf', 'md'];
        if (!allowedTypes.includes(fileExtension)) {
            toast({
                title: 'Error',
                text: 'Unsupported file type. Please use TXT, CSV, TSV, PDF, DOC, DOCX, RTF, or MD files.',
                icon: 'error'
            });
            return;
        }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('processing_method', processingMethod);
        formData.append('separator', separator);
        formData.append('file_type', fileExtension);

        // Show progress
        progressDiv.classList.remove('d-none');
        processFileBtn.disabled = true;

        try {
            const response = await fetch(
                '/NewFolder/student/backend/api/upload_file_to_practice.php',
                {
                    method: 'POST',
                    body: formData
                }
            );

            const result = await response.json();

            if (result.success && result.terms) {
                // Show preview
                const previewContent = el('#filePreviewContent');
                const previewCount = el('#filePreviewCount');

                previewContent.innerHTML = result.terms
                    .map(
                        (term, index) =>
                            `<div class="mb-2 p-2 border rounded">
            <strong>${index + 1}. ${escapeHtml(term.term)}</strong><br>
            <small class="text-muted">${escapeHtml(term.definition)}</small>
          </div>`
                    )
                    .join('');

                previewCount.textContent = result.terms.length;
                previewDiv.classList.remove('d-none');
                confirmFileBtn.classList.remove('d-none');

                // Store terms for import
                window.extractedTerms = result.terms;

                toast({
                    title: 'Success!',
                    text: `Extracted ${result.terms.length} terms from ${fileExtension.toUpperCase()} file`,
                    icon: 'success'
                });
            } else {
                throw new Error(result.message || 'Failed to process file');
            }
        } catch (error) {
            console.error('File processing error:', error);
            toast({
                title: 'Error',
                text: 'Failed to process file. Please try again.',
                icon: 'error'
            });
        } finally {
            progressDiv.classList.add('d-none');
            processFileBtn.disabled = false;
        }
    }

    // Global exports
    window.practiceState = practiceState;
    window.loadPracticeSets = loadPracticeSets;
    window.startPracticeSet = startPracticeSet;
    window.editPracticeSet = editPracticeSet;
    window.viewPracticeSetDetails = viewPracticeSetDetails;
    window.deletePracticeSet = deletePracticeSet;
    window.updateResourceStatistics = updateResourceStatistics;
    window.schedulePracticeCategoryRefresh = schedulePracticeCategoryRefresh;
    window.persistPendingCategoryCleanup = persistPendingCategoryCleanup;

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', async () => {
            initPractice();
            await initializeCategories();
            initializeTooltips();
        });
    } else {
        initPractice();
        (async () => {
            await initializeCategories();
            initializeTooltips();
        })();
    }
})();
