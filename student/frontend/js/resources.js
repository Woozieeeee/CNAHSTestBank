// Insert a newly created reply under its parent in the DOM
function insertUnderParent(liNew, parentId) {
    try {
        if (!listEl || !liNew || !parentId) return;
        const parentEl = listEl.querySelector(`.list-group-item[data-id="${String(parentId)}"]`);
        if (!parentEl) return;
        // Find last descendant of parent to insert after
        let anchor = parentEl;
        let cursor = parentEl.nextElementSibling;
        while (cursor && cursor.classList && cursor.classList.contains('list-group-item')) {
            const isDesc = isDescendantOf(cursor, parentId);
            if (!isDesc) break;
            anchor = cursor;
            cursor = cursor.nextElementSibling;
        }
        if (anchor.nextElementSibling !== liNew)
            listEl.insertBefore(liNew, anchor.nextElementSibling);
        // Ensure indent reflects depth
        applyDepthIndent(liNew);
        // Update toggle on parent
        updateToggleForParent(parentEl);
    } catch (_) {}
}
/* Student Resources JS
 * Handles toolbar search/sort/view toggle, resource card interactions,
 * and integrates API-driven fetching/pagination and viewers.
 */
(function () {
    if (window.__resourcesJSInit) return;
    window.__resourcesJSInit = true;

    // Debug helper
    window.debugLog = function (message, context = {}) {
        console.log('[Resources Debug]', message, context);
        try {
            fetch('/NewFolder/student/backend/api/debug_log.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message, context })
            }).catch(() => {});
        } catch (_) {}
    };

    if (typeof window.__resourcesScope === 'undefined') {
        window.__resourcesScope = 'all';
    }
    if (typeof window.refreshGlobalResourceTypeTotals !== 'function') {
        window.refreshGlobalResourceTypeTotals = () =>
            Promise.resolve(window.__resourcesTypeCounts || {});
    }

    // Fallback for missing function
    if (typeof window.updateCategoryCountsForCurrentTab !== 'function') {
        window.updateCategoryCountsForCurrentTab = function () {};
    }

    function getPracticeHeaderConfig(type) {
        if (type === 'practice') {
            return {
                title: 'Practice Sets',
                subtitle: 'Master your subjects with interactive flashcards and quizzes.',
                badge: '<span class="badge bg-warning-subtle text-warning border border-warning-subtle">Study Mode</span>'
            };
        }
        return { title: '', subtitle: '' };
    }

    const ResourcesTabs = (function () {
        let currentType = 'all';
        let practiceCache = { sets: [], category: 'All' };
        let loadResourcesFn = null;
        const listeners = new Map();

        function emit(event, payload) {
            const list = listeners.get(event);
            if (!list) return;
            list.slice().forEach((fn) => {
                try {
                    fn(payload);
                } catch (err) {
                    console.error('[ResourcesTabs]', event, err);
                }
            });
        }

        function on(event, handler) {
            if (!listeners.has(event)) listeners.set(event, []);
            listeners.get(event).push(handler);
        }

        function off(event, handler) {
            const list = listeners.get(event);
            if (!list) return;
            const idx = list.indexOf(handler);
            if (idx >= 0) list.splice(idx, 1);
        }

        function setPracticeCategory(cat) {
            practiceCache.category = cat || 'All';
            if (currentType === 'practice') renderPracticeSection();
        }

        function setLoadResources(fn) {
            loadResourcesFn = typeof fn === 'function' ? fn : null;
        }

        function renderPracticeSection() {
            const mount = document.getElementById('practiceCategoryResultsMain');
            const toolbar = document.getElementById('resourcesToolbar');
            const resourceControls = document.getElementById('resourceControlsWrap');
            const practiceControls = document.getElementById('practiceToolbarControls');
            const createSetBtn = document.getElementById('createNewSetBtn');
            const allFilterChips = document.querySelectorAll('.filter-chips');
            const toggleChips = (show) => {
                allFilterChips.forEach((el) => el.classList.toggle('d-none', !show));
            };

            if (!mount) return;
            const currentScope = window.__resourcesScope || 'all';
            if (currentScope !== 'all') {
                mount.classList.add('d-none');
                mount.innerHTML = '';
                if (toolbar) toolbar.classList.remove('d-none');
                if (resourceControls) resourceControls.classList.remove('d-none');
                if (practiceControls) practiceControls.classList.add('d-none');
                if (createSetBtn) createSetBtn.classList.add('d-none');
                toggleChips(true);
                return;
            }
            if (currentType !== 'practice') {
                mount.classList.add('d-none');
                mount.innerHTML = '';
                if (toolbar) toolbar.classList.remove('d-none');
                if (resourceControls) resourceControls.classList.remove('d-none');
                if (practiceControls) practiceControls.classList.add('d-none');
                if (createSetBtn) createSetBtn.classList.add('d-none');
                toggleChips(true);
                return;
            }

            // In practice mode, the main practiceContainer (handled by togglePractice) shows the content.
            // We ensure this secondary mount is hidden to avoid duplicate rendering.
            mount.classList.add('d-none');
            mount.innerHTML = '';

            if (toolbar) toolbar.classList.remove('d-none');
            if (resourceControls) resourceControls.classList.add('d-none');
            if (practiceControls) practiceControls.classList.remove('d-none');
            if (createSetBtn) createSetBtn.classList.remove('d-none');
            toggleChips(false);
            const toolbarTitle = document.getElementById('practiceToolbarTitle');
            if (toolbarTitle) {
                const cfg = getPracticeHeaderConfig('practice');
                toolbarTitle.innerHTML = `
          <div class="d-flex flex-column gap-1">
            <div class="d-flex align-items-center gap-2">
              <h5 class="mb-0">${cfg.title}</h5>
              ${cfg.badge || ''}
            </div>
            <p class="text-muted mb-0">${cfg.subtitle}</p>
          </div>
        `;
            }
            const toolbarSearch = document.getElementById('practiceToolbarSearch');
            if (toolbarSearch && window.practiceState) {
                toolbarSearch.value = window.practiceState.searchQuery || '';
                if (!toolbarSearch.__practiceBound) {
                    toolbarSearch.addEventListener(
                        'input',
                        debounce(() => {
                            if (!window.practiceState) return;
                            window.practiceState.searchQuery = toolbarSearch.value.trim();
                            if (typeof window.loadPracticeSets === 'function') {
                                window.loadPracticeSets(1);
                            } else if (typeof window.renderPracticeSets === 'function') {
                                window.renderPracticeSets();
                            }
                        }, 300)
                    );
                    toolbarSearch.__practiceBound = true;
                }
            }
            const toolbarSort = document.getElementById('practiceSortSelect');
            if (toolbarSort && window.practiceState) {
                toolbarSort.value = window.practiceState.sortBy || 'recent';
                if (!toolbarSort.__practiceBound) {
                    toolbarSort.addEventListener('change', (e) => {
                        if (!window.practiceState) return;
                        window.practiceState.sortBy = e.target.value;
                        if (typeof window.loadPracticeSets === 'function') {
                            window.loadPracticeSets(1);
                        } else if (typeof window.renderPracticeSets === 'function') {
                            window.renderPracticeSets();
                        }
                    });
                    toolbarSort.__practiceBound = true;
                }
            }
            const toolbarGridBtn = document.getElementById('practiceGridBtn');
            const toolbarListBtn = document.getElementById('practiceListBtn');
            if (toolbarGridBtn && toolbarListBtn && window.practiceState) {
                const syncViewButtons = (mode) => {
                    const isList = mode === 'list';
                    toolbarGridBtn.classList.toggle('active', !isList);
                    toolbarGridBtn.setAttribute('aria-pressed', !isList ? 'true' : 'false');
                    toolbarListBtn.classList.toggle('active', isList);
                    toolbarListBtn.setAttribute('aria-pressed', isList ? 'true' : 'false');
                };
                const setView = (mode) => {
                    if (!window.practiceState) return;
                    if (window.practiceState.viewMode === mode) return;
                    window.practiceState.viewMode = mode;
                    syncViewButtons(mode);
                    if (typeof window.renderPracticeSets === 'function') {
                        window.renderPracticeSets();
                    }
                };
                if (!toolbarGridBtn.__practiceBound) {
                    toolbarGridBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        setView('card');
                    });
                    toolbarGridBtn.__practiceBound = true;
                }
                if (!toolbarListBtn.__practiceBound) {
                    toolbarListBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        setView('list');
                    });
                    toolbarListBtn.__practiceBound = true;
                }
                syncViewButtons(window.practiceState.viewMode || 'card');
            }
        }

        async function refresh(type, opts = {}) {
            currentType = (type || 'all').toLowerCase();
            // Sync global state with tab selection
            if (['all', 'pdf', 'video'].includes(currentType)) {
                if (typeof state !== 'undefined') {
                    state.type = currentType === 'all' ? '' : currentType;
                    state.page = 1;
                    try {
                        saveLS(LS_KEYS.type, state.type);
                    } catch (_) {}
                }
            }
            const toolbar = document.getElementById('resourcesToolbar');
            const resourceControls = document.getElementById('resourceControlsWrap');
            const practiceControls = document.getElementById('practiceToolbarControls');
            const createSetBtn = document.getElementById('createNewSetBtn');
            const currentScope = window.__resourcesScope || 'all';
            if (currentType !== 'practice') {
                const categoriesList = document.getElementById('categoriesList');
                try {
                    localStorage.setItem('practice.category.active', '');
                } catch (_) {}
                if (categoriesList) {
                    const items = Array.from(categoriesList.querySelectorAll('.list-group-item'));
                    items.forEach((el) => el.classList.remove('active'));
                    const allEl = items.find(
                        (el) =>
                            (el.getAttribute('data-name') || el.textContent || '')
                                .trim()
                                .toLowerCase() === 'all'
                    );
                    if (allEl) allEl.classList.add('active');
                }
            }
            if (currentScope === 'all' && currentType === 'practice') {
                toolbar?.classList.remove('d-none');
                resourceControls?.classList.add('d-none');
                practiceControls?.classList.remove('d-none');
                createSetBtn?.classList.remove('d-none');
            } else {
                toolbar?.classList.remove('d-none');
                resourceControls?.classList.remove('d-none');
                practiceControls?.classList.add('d-none');
                createSetBtn?.classList.add('d-none');
            }
            const header = document
                .querySelector('#resourcesContainer')
                ?.closest('.card')
                ?.querySelector('.card-header');
            let spn = header?.querySelector('[data-mini-refresh]');
            if (!spn && header) {
                spn = document.createElement('span');
                spn.setAttribute('data-mini-refresh', '');
                spn.className = 'ms-2';
                spn.innerHTML =
                    '<span class="spinner-border spinner-border-sm text-success align-middle" role="status" aria-hidden="true"></span>';
                header.appendChild(spn);
            }
            const grid = document.getElementById('resourcesGrid');
            grid?.classList.add('opacity-50');

            try {
                const refreshTotals =
                    typeof window.refreshGlobalResourceTypeTotals === 'function'
                        ? window.refreshGlobalResourceTypeTotals
                        : () => Promise.resolve(window.__resourcesTypeCounts || {});
                if (currentType === 'practice') {
                    if (typeof window.loadPracticeSets === 'function') {
                        await window.loadPracticeSets(1, opts);
                    }
                    await refreshTotals({ force: false });
                    setTimeout(() => {
                        try {
                            if (typeof updateCategoryCountsForCurrentTab === 'function') {
                                updateCategoryCountsForCurrentTab([]);
                            }
                            updateFilterChipCounts();
                        } catch (_) {}
                    }, 100);
                    emit('practice:shown');
                } else {
                    const tasks = [];
                    if (opts.forcePracticeReload && typeof window.loadPracticeSets === 'function') {
                        tasks.push(window.loadPracticeSets(1, opts));
                    }
                    if (typeof loadResourcesFn === 'function') {
                        tasks.push(loadResourcesFn());
                    }
                    await Promise.all(tasks);
                    await refreshTotals({ force: currentType === 'all' });
                    emit('resources:shown', currentType);
                }
            } finally {
                if (spn) spn.remove();
                grid?.classList.remove('opacity-50');
            }

            renderPracticeSection();

            try {
                if (typeof updateCategoryCountsForCurrentTab === 'function') {
                    const currentResources = window.lastResourceItems || [];
                    updateCategoryCountsForCurrentTab(currentResources);
                }
                const scopeOverrides = {};
                if (state.scope === 'all') {
                    const practiceDisplayed = 0; // Exclude practice from All scope count
                    scopeOverrides.all = items.length + practiceDisplayed;
                } else if (state.scope === 'teachers') {
                    scopeOverrides.teachers = items.length;
                } else if (state.scope === 'saved') {
                    scopeOverrides.saved = items.length;
                }
                updateScopeCountBadges(scopeOverrides);
                updateFilterChipCounts();
            } catch (_) {}
        }

        function notifyPracticeUpdated(data) {
            practiceCache = data || practiceCache;
            const currentScope = window.__resourcesScope || 'all';
            if (currentType === 'all' && currentScope === 'all') {
                renderPracticeSection();
            }
            try {
                const practiceTotal = Array.isArray(window.practiceState?.sets)
                    ? window.practiceState.sets.length
                    : Array.isArray(window.__resourcesLast?.practice)
                      ? window.__resourcesLast.practice.length
                      : 0;
                if (state.scope === 'all') {
                    const resourceTotal = Array.isArray(window.__resourcesLast?.resources)
                        ? window.__resourcesLast.resources.length
                        : Array.isArray(window.lastResourceItems)
                          ? window.lastResourceItems.length
                          : 0;
                    updateScopeCountBadges({ all: resourceTotal + practiceTotal });
                } else {
                    updateScopeCountBadges();
                }
                updateFilterChipCounts();
            } catch (_) {}
        }

        return {
            refresh,
            notifyPracticeUpdated,
            setLoadResources,
            on,
            off
        };
    })();
    window.ResourcesTabs = ResourcesTabs;

    // Refactored to handle SPA navigation/readyState
    function initResourcesPage() {
        try {
            console.debug('[Resources] Page init start (initResourcesPage called)');
            if (window.debugLog)
                window.debugLog('Page init start (initResourcesPage called)', {
                    readyState: document.readyState
                });
        } catch (_) {}
        const grid = document.getElementById('resourcesGrid');
        if (window.debugLog)
            window.debugLog('grid element found', { found: !!grid, id: grid ? grid.id : null });
        const container = document.getElementById('resourcesContainer');
        const emptyState = document.getElementById('emptyState');
        const searchInput = document.getElementById('searchInput');
        const sortSelect = document.getElementById('sortSelect');
        const gridViewBtn = document.getElementById('gridViewBtn');
        const listViewBtn = document.getElementById('listViewBtn');
        const filterChips = document.querySelector('.resource-view-section');
        const practiceFilterChip = filterChips
            ? filterChips.querySelector('[data-type="practice"]')
            : null;
        const pagination = null; // replaced by custom pager bar
        const categoriesList = document.getElementById('categoriesList');
        const categoryTitleEl = document.getElementById('categoryTitle');
        const resourcesSectionHeaderEl = document.getElementById('resourcesSectionHeader');
        const resourcesSectionTitleEl = document.getElementById('resourcesSectionTitle');
        const resourcesSectionSubtitleEl = document.getElementById('resourcesSectionSubtitle');
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        const scopeTabs = document.getElementById('scopeTabs');
        const savedOrderHelp = document.getElementById('savedOrderHelp');
        const sectionFilter = document.getElementById('sectionFilter');
        const sectionFilterHelp = document.getElementById('sectionFilterHelp');
        const heroActions = document.querySelector('.hero-actions');
        const heroBrowseBtn = heroActions
            ? heroActions.querySelector('.btn.btn-outline-primary') ||
              heroActions.querySelector('.btn.btn-light')
            : null;
        let lastResourceItems = [];
        let lastPracticeItems = [];
        window.__resourcesLast = window.__resourcesLast || { resources: [], practice: [] };

        // Create animated ink bar element for scope tabs (green underline)
        const scopeInkbar = (() => {
            try {
                if (!scopeTabs) return null;
                let el = scopeTabs.querySelector('.scope-inkbar');
                if (!el) {
                    el = document.createElement('div');
                    el.className = 'scope-inkbar';
                    scopeTabs.appendChild(el);
                }
                return el;
            } catch (_) {
                return null;
            }
        })();

        // Replace Browse Library with Saved and bind behavior
        try {
            if (heroBrowseBtn) {
                heroBrowseBtn.id = 'heroSavedBtn';
                heroBrowseBtn.innerHTML = '<i class="fas fa-bookmark me-2"></i>Saved';
                heroBrowseBtn.setAttribute('href', '#resourcesGrid');
                heroBrowseBtn.addEventListener('click', async (e) => {
                    try {
                        e.preventDefault();
                    } catch (_) {}
                    state.page = 1;
                    state.scope = 'saved';
                    // Reset type to 'all' to ensure title matches content (and we see all saved items)
                    state.type = 'all';
                    window.__resourcesScope = 'saved';
                    saveLS(LS_KEYS.scope, 'saved');
                    saveLS(LS_KEYS.type, 'all');
                    setChipActiveByType('all');
                    updatePracticeChipAvailability();
                    const left = document.querySelector('.content-body .row.mb-4 > .col-md-3');
                    const right = document.querySelector('.content-body .row.mb-4 > .col-md-9');
                    const courseHome = document.getElementById('courseCardsHome');
                    if (courseHome) courseHome.classList.add('d-none');
                    if (left) left.classList.remove('d-none');
                    if (right) right.classList.remove('d-none');
                    document.getElementById('resourcesGrid')?.classList.remove('d-none');
                    document.getElementById('resourcesPagerBar')?.classList.remove('d-none');
                    document.getElementById('emptyState')?.classList.add('d-none');
                    try {
                        await loadResources();
                    } catch (_) {}
                });
            }
        } catch (_) {}

        // Hide scope tabs per request
        try {
            if (scopeTabs) scopeTabs.classList.add('d-none');
        } catch (_) {}

        // Delegated click: Download icon — let browser handle default download/navigation
        // but stop propagation so the card-level opener doesn't trigger.
        grid?.addEventListener('click', (e) => {
            const a = e.target.closest('[data-download-card]');
            if (!a) return;
            try {
                e.stopPropagation();
            } catch (_) {}
            // Do NOT call preventDefault; allow native download behavior
        });

        // Position ink bar under the current active tab
        function positionScopeInkbar() {
            try {
                if (!scopeTabs || !scopeInkbar) return;
                const activeBtn =
                    scopeTabs.querySelector('button.nav-link.active') ||
                    scopeTabs.querySelector('button.nav-link');
                if (!activeBtn) {
                    scopeInkbar.style.width = '0px';
                    return;
                }
                const cr = scopeTabs.getBoundingClientRect();
                const br = activeBtn.getBoundingClientRect();
                const left = Math.max(0, br.left - cr.left + scopeTabs.scrollLeft);
                const width = Math.max(0, br.width);
                scopeInkbar.style.left = left + 'px';
                scopeInkbar.style.width = width + 'px';
            } catch (_) {}
        }

        // Recent Activity & Stats elements (optional; only used if present in DOM)
        const raContainer = document.getElementById('recentActivityContainer');
        const raList = raContainer ? raContainer.querySelector('[data-ra-list]') : null;
        const raEmpty = raContainer ? raContainer.querySelector('[data-ra-empty]') : null;
        const raPagination = raContainer ? raContainer.querySelector('ul.pagination') : null;
        const raActionFilter = document.getElementById('raActionFilter');
        const raCategoryFilter = document.getElementById('raCategoryFilter');
        const raRefreshBtn = document.getElementById('raRefreshBtn');

        const statsTypeCanvas =
            document.getElementById('resourceStatsTypeChart') ||
            document.getElementById('resourceStatsChart');
        const statsCategoryCanvas = document.getElementById('resourceStatsCategoryChart');
        const statsActionCanvas = document.getElementById('resourceStatsActionChart');
        let resourceTypeChart = null;
        let resourceCategoryChart = null;
        let resourceActionChart = null;
        const AUTO_REFRESH_MS = 30000; // 30 seconds
        let autoRefreshTimer = null;
        // Stats empty-state handling
        const statsContainer =
            statsTypeCanvas || statsCategoryCanvas
                ? (statsTypeCanvas || statsCategoryCanvas).closest('.card-body')
                : null;
        let statsEmptyEl = null;
        function showStatsMessage(text) {
            try {
                if (!statsContainer) return;
                if (statsTypeCanvas) statsTypeCanvas.style.display = 'none';
                if (statsActionCanvas) statsActionCanvas.style.display = 'none';
                if (statsCategoryCanvas) statsCategoryCanvas.style.display = 'none';
                if (!statsEmptyEl) {
                    statsEmptyEl = document.createElement('div');
                    statsEmptyEl.className = 'text-center text-muted py-3';
                    statsContainer.appendChild(statsEmptyEl);
                }
                statsEmptyEl.textContent = text || 'No statistics to display';
                statsEmptyEl.classList.remove('d-none');
            } catch (_) {}
        }
        function hideStatsMessage() {
            try {
                if (statsTypeCanvas) statsTypeCanvas.style.display = '';
                if (statsActionCanvas) statsActionCanvas.style.display = '';
                if (statsCategoryCanvas) statsCategoryCanvas.style.display = '';
                if (statsEmptyEl) statsEmptyEl.classList.add('d-none');
            } catch (_) {}
        }

        // Ensure scoped thin green scrollbar styles are present (once)
        ensureResourcesScrollbarStyles();

        function updateClearBtnVisibility() {
            if (!clearSearchBtn || !searchInput) return;
            const hasText = !!(searchInput.value && searchInput.value.trim().length);
            clearSearchBtn.classList.toggle('d-none', !hasText);
        }

        // --- Persistence keys ---
        const LS_KEYS = {
            perPage: 'resources.per_page',
            sort: 'resources.sort',
            view: 'resources.view',
            q: 'resources.q',
            type: 'resources.type',
            scope: 'resources.scope',
            categoryId: 'resources.category_id',
            sectionId: 'resources.section_id',
            raPage: 'resources.ra.page',
            raPerPage: 'resources.ra.per_page'
        };
        const initialPerPage = (() => {
            try {
                const v = parseInt(localStorage.getItem(LS_KEYS.perPage) || '0', 10);
                return !isNaN(v) && v > 0 ? v : 12;
            } catch (_) {
                return 12;
            }
        })();
        const state = {
            q: '',
            type: '', // 'pdf' | 'video' | '' (all)
            sort: 'newest', // maps to API: newest|oldest|title|size|duration
            page: 1,
            perPage: initialPerPage,
            categoryId: 0,
            categoryName: 'Resources',
            scope: 'all', // 'all' | 'teachers' | 'saved'
            sectionId: 0,
            // Recent activity state (used only if RA UI is present)
            recent: { action: '', categoryId: 0, page: 1, perPage: 10 }
        };

        // Check URL for section_id override
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const urlSectionId = urlParams.get('section_id');
            if (urlSectionId) {
                const sid = parseInt(urlSectionId, 10);
                if (!isNaN(sid) && sid > 0) {
                    state.sectionId = sid;
                    // Also update LS so it persists for this session context if needed
                    saveLS(LS_KEYS.sectionId, sid);
                }
            }

            // Check URL for type override
            const urlType = urlParams.get('type');
            if (urlType && ['all', 'pdf', 'video', 'practice'].includes(urlType.toLowerCase())) {
                state.type = urlType.toLowerCase();
                saveLS(LS_KEYS.type, state.type);
            }
        } catch (_) {}

        const SECTION_HELP_DEFAULT = 'Only your enrolled sections will appear here.';
        const sectionCache = { loading: false, loaded: false, items: [], error: '' };

        function formatSectionLabel(name, code) {
            const safeName = (name || '').trim();
            const safeCode = (code || '').trim();
            if (safeName && safeCode) return `${safeName} (${safeCode})`;
            return safeName || safeCode || '';
        }

        function setSectionFilterHelp(message) {
            if (!sectionFilterHelp) return;
            sectionFilterHelp.textContent = message || SECTION_HELP_DEFAULT;
        }

        function populateSectionFilterOptions() {
            if (!sectionFilter) return;
            const locked = !!sectionCache.locked;
            const options = [];
            if (!locked) {
                options.push('<option value="0">All Sections</option>');
            }
            sectionCache.items.forEach((sec) => {
                const label = formatSectionLabel(sec.name, sec.code) || `Section ${sec.id}`;
                options.push(
                    `<option value="${Number(sec.id) || 0}">${escapeHtml(label)}</option>`
                );
            });
            sectionFilter.innerHTML = options.join('');
            let selected = Number(state.sectionId) || 0;
            const exists = sectionCache.items.some((sec) => Number(sec.id) === selected);
            if (!exists) {
                selected = sectionCache.items.length ? Number(sectionCache.items[0].id) || 0 : 0;
                state.sectionId = selected;
                saveLS(LS_KEYS.sectionId, selected);
            }
            try {
                sectionFilter.value = String(selected);
            } catch (_) {
                sectionFilter.selectedIndex = 0;
            }
        }

        function updateSectionFilterAvailability() {
            if (!sectionFilter) return;
            let disabled = false;
            let message = SECTION_HELP_DEFAULT;

            if (state.scope === 'saved') {
                disabled = true;
                message = 'Section filter unavailable for Saved resources.';
            } else if (sectionCache.loading) {
                disabled = true;
                message = 'Loading sections…';
            } else if (!sectionCache.loaded) {
                disabled = true;
                message = sectionCache.error || 'Section list unavailable.';
            } else if (!sectionCache.items.length) {
                disabled = true;
                message = 'No sections assigned yet.';
            }

            // Lock to student section when available
            if (sectionCache.loaded && sectionCache.items.length) {
                sectionCache.locked = true;
                disabled = true;
                const current =
                    sectionCache.items.find((sec) => Number(sec.id) === Number(state.sectionId)) ||
                    sectionCache.items[0];
                const label = current
                    ? formatSectionLabel(current.name, current.code)
                    : 'Your Section';
                message = `Your section: ${label}`;
            }

            sectionFilter.disabled = disabled;
            setSectionFilterHelp(message);
            if (sectionCache.loaded) {
                try {
                    sectionFilter.value = String(state.sectionId || 0);
                } catch (_) {}
            }
        }

        async function loadStudentSections() {
            if (!sectionFilter) return;
            try {
                sectionCache.loading = true;
                sectionCache.error = '';
                updateSectionFilterAvailability();
                const res = await fetch('/NewFolder/student/backend/api/sections.php', {
                    credentials: 'include',
                    cache: 'no-store'
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data || data.success === false) {
                    throw new Error(
                        (data && data.message) || `Failed to load sections (${res.status})`
                    );
                }
                sectionCache.items = Array.isArray(data.sections)
                    ? data.sections.map((sec) => ({
                          id: Number(sec.id) || 0,
                          name: sec.name || '',
                          code: sec.code || '',
                          subject: sec.subject || '',
                          instructors: Array.isArray(sec.instructors) ? sec.instructors : []
                      }))
                    : [];
                sectionCache.loaded = true;
                if (sectionCache.items.length) {
                    const firstId = Number(sectionCache.items[0].id) || 0;
                    if (!state.sectionId || state.sectionId === 0) {
                        state.sectionId = firstId;
                        saveLS(LS_KEYS.sectionId, firstId);
                    }
                    sectionCache.locked = true;
                }
                populateSectionFilterOptions();

                // Always show UI and load resources (fallback to all enrolled sections if none selected)
                const left = document.querySelector('.content-body .row.mb-4 > .col-md-3');
                const right = document.querySelector('.content-body .row.mb-4 > .col-md-9');
                const courseHome = document.getElementById('courseCardsHome');

                if (courseHome) courseHome.classList.add('d-none');
                if (left) left.classList.remove('d-none');
                if (right) right.classList.remove('d-none');

                // Ensure practice container is hidden
                const practiceContainer = document.getElementById('practiceContainer');
                if (practiceContainer) practiceContainer.classList.add('d-none');

                const resourceControls = document.getElementById('resourceControlsWrap');
                if (resourceControls) resourceControls.classList.remove('d-none');

                document.getElementById('resourcesGrid')?.classList.remove('d-none');

                loadResources();
                // renderSectionCourseGrid();
            } catch (err) {
                sectionCache.loaded = false;
                sectionCache.items = [];
                sectionCache.error = String(
                    err && err.message ? err.message : err || 'Failed to load sections'
                );
                try {
                    console.error('[Resources] loadStudentSections error:', err);
                } catch (_) {}
            } finally {
                sectionCache.loading = false;
                updateSectionFilterAvailability();
            }
        }

        function renderSectionCourseGrid() {
            // Disabled as per request to skip dashboard cards
            const row = document.getElementById('sectionCourseGrid');
            if (row) row.innerHTML = '';
            return;
        }

        async function buildFacultyBanner() {
            const row = document.getElementById('facultyBannerRow');
            if (!row) return;
            try {
                const res = await fetch('/NewFolder/student/backend/api/faculties.php', {
                    credentials: 'include',
                    cache: 'no-store'
                });
                const data = await res.json().catch(() => null);
                const list = res.ok && data && Array.isArray(data.items) ? data.items : [];
                if (!list.length) {
                    row.innerHTML = '';
                    return;
                }
                row.innerHTML = list
                    .map(
                        (f) =>
                            `<button type="button" class="btn btn-light border d-flex align-items-center gap-2" data-faculty-id="${Number(f.id) || 0}" data-faculty-name="${escapeHtml(f.name || '')}"><i class="fas fa-user-tie text-success"></i><span>${escapeHtml(f.name || '')}</span></button>`
                    )
                    .join('');
                row.querySelectorAll('button[data-faculty-id]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        state.page = 1;
                        state.facultyId = Number(btn.getAttribute('data-faculty-id') || 0);
                        state.facultyName = btn.getAttribute('data-faculty-name') || '';
                        // Lock section filter label to this faculty
                        try {
                            setSectionFilterHelp(`Faculty: ${escapeHtml(state.facultyName)}`);
                        } catch (_) {}
                        state.scope = 'teachers';
                        window.__resourcesScope = 'teachers';
                        saveLS(LS_KEYS.scope, 'teachers');
                        updatePracticeChipAvailability();
                        updateCategoryTitle();
                        const left = document.querySelector('.content-body .row.mb-4 > .col-md-3');
                        const right = document.querySelector('.content-body .row.mb-4 > .col-md-9');
                        const courseHome = document.getElementById('courseCardsHome');
                        if (courseHome) courseHome.classList.add('d-none');
                        if (left) left.classList.remove('d-none');
                        if (right) right.classList.remove('d-none');
                        await loadResources();
                    });
                });
            } catch (_) {
                row.innerHTML = '';
            }
        }

        // Helpers: persistence
        const saveLS = (k, v) => {
            try {
                localStorage.setItem(k, String(v));
            } catch (_) {}
        };
        const loadLS = (k, d = '') => {
            try {
                const v = localStorage.getItem(k);
                return v === null || v === undefined ? d : v;
            } catch (_) {
                return d;
            }
        };

        // Apply persisted UI state before first render
        (function restorePersisted() {
            try {
                const q = loadLS(LS_KEYS.q, '');
                if (q && document.getElementById('searchInput')) {
                    document.getElementById('searchInput').value = q;
                    state.q = q;
                }
                const sort = loadLS(LS_KEYS.sort, 'newest');
                state.sort = sort;
                if (sortSelect) {
                    try {
                        sortSelect.value = sort === 'title' ? 'az' : sort;
                    } catch (_) {}
                }
                const view = loadLS(LS_KEYS.view, 'grid');
                setView(view === 'list' ? 'list' : 'grid');
                const type = loadLS(LS_KEYS.type, 'all');
                state.type =
                    type === 'pdf' || type === 'video' || type === 'practice' ? type : 'all';
                setChipActiveByType(state.type);
                const scope = loadLS(LS_KEYS.scope, 'all');
                state.scope = ['all', 'teachers', 'saved'].includes(scope) ? scope : 'all';
                window.__resourcesScope = state.scope;
                // Mark scope tab active visually now; final binding adds events below
                const activeBtn = scopeTabs?.querySelector(`[data-scope="${state.scope}"]`);
                if (activeBtn) {
                    scopeTabs
                        .querySelectorAll('button.nav-link')
                        .forEach((b) => b.classList.remove('active'));
                    activeBtn.classList.add('active');
                }
                const catId = parseInt(loadLS(LS_KEYS.categoryId, '0'), 10);
                state.categoryId = isNaN(catId) ? 0 : catId;
                // On initial load, default category to All for non-Practice types
                if ((state.type || 'all').toLowerCase() !== 'practice') {
                    state.categoryId = 0;
                    state.categoryName = 'Resources';
                    saveLS(LS_KEYS.categoryId, '0');
                    const list = document.getElementById('categoriesList');
                    if (list) {
                        const items = Array.from(list.querySelectorAll('.list-group-item'));
                        items.forEach((el) => el.classList.remove('active'));
                        const allEl = items.find(
                            (el) =>
                                (el.getAttribute('data-name') || el.textContent || '')
                                    .trim()
                                    .toLowerCase() === 'all'
                        );
                        if (allEl) allEl.classList.add('active');
                    }
                }

                // Recent Activity pagination
                const raPage = parseInt(loadLS(LS_KEYS.raPage, String(state.recent.page)), 10);
                if (!isNaN(raPage) && raPage > 0) state.recent.page = raPage;
                const raPP = parseInt(loadLS(LS_KEYS.raPerPage, String(state.recent.perPage)), 10);
                if (!isNaN(raPP) && raPP > 0) state.recent.perPage = raPP;
                const savedSectionId = parseInt(loadLS(LS_KEYS.sectionId, '0'), 10);
                state.sectionId = isNaN(savedSectionId) ? 0 : savedSectionId;
            } catch (_) {}
        })();
        updatePracticeChipAvailability();

        // Client-side persisted progress (fallback if API doesn't return latest)
        const LS_PROGRESS_KEY = 'resources.progress.map.v1';
        const loadProgressMap = () => {
            try {
                const raw = localStorage.getItem(LS_PROGRESS_KEY);
                return raw ? JSON.parse(raw) : {};
            } catch (_) {
                return {};
            }
        };
        const saveProgressMap = (m) => {
            try {
                localStorage.setItem(LS_PROGRESS_KEY, JSON.stringify(m || {}));
            } catch (_) {}
        };
        const getLocalProgress = (rid) => {
            try {
                const m = loadProgressMap();
                const k = String(rid);
                return m && m[k] && typeof m[k].percent === 'number'
                    ? m[k]
                    : { percent: 0, seconds: 0 };
            } catch (_) {
                return { percent: 0, seconds: 0 };
            }
        };
        const setLocalProgress = (rid, percent, seconds) => {
            try {
                const k = String(rid);
                const m = loadProgressMap();
                const prev = m[k] || { percent: 0, seconds: 0 };
                const pct = Math.max(prev.percent || 0, Math.min(100, Number(percent) || 0));
                const sec = Math.max(prev.seconds || 0, Math.floor(Number(seconds) || 0));
                m[k] = { percent: pct, seconds: sec };
                saveProgressMap(m);
            } catch (_) {}
        };

        function getItems() {
            return Array.from(grid?.querySelectorAll('.resource-item') || []);
        }

        // Client-side filter for static fallback (kept for safety); API mode uses loadResources()
        function applyFilters() {
            const q = (searchInput?.value || '').trim().toLowerCase();
            let visibleCount = 0;
            getItems().forEach((col) => {
                const title = (col.dataset.title || '').toLowerCase();
                const match = !q || title.includes(q);
                col.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });
            if (emptyState) emptyState.classList.toggle('d-none', visibleCount !== 0);
        }

        function sortAZ() {
            const cols = getItems();
            cols.sort((a, b) => (a.dataset.title || '').localeCompare(b.dataset.title || ''));
            cols.forEach((col) => grid.appendChild(col));
        }

        function setView(mode) {
            const list = mode === 'list';
            container?.classList.toggle('list-view', list);
            if (gridViewBtn && listViewBtn) {
                // Normalize classes to light buttons and use 'active' to indicate state
                const on = (btn, active) => {
                    btn.classList.add('btn-light');
                    btn.classList.toggle('active', !!active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                };
                on(listViewBtn, list);
                on(gridViewBtn, !list);
            }
            if (typeof renderResources === 'function' && window.lastResourceItems) {
                renderResources(window.lastResourceItems);
            }
        }
        ResourcesTabs.setLoadResources(loadResources);

        // ----- Recent Activity UI -----
        function renderRecentActivity(items) {
            if (!raList || !raContainer) return;
            const arr = Array.isArray(items) ? items : [];
            if (!arr.length) {
                raList.innerHTML = '';
                if (raEmpty) raEmpty.classList.remove('d-none');
                return;
            }
            if (raEmpty) raEmpty.classList.add('d-none');

            const html = arr
                .map((item) => {
                    const timeAgo = getTimeAgo(item.created_at);
                    const iconClass = getActivityIcon(item.action);
                    const categoryName = item.category_name || 'General';
                    const actionType = getActionType(item.action);
                    const actionText = getActionText(item.action);

                    return `
          <div class="activity-item" data-type="${actionType}">
            <div class="activity-icon ${actionType}">
              <i class="${iconClass}"></i>
            </div>
            <div class="activity-content">
              <div class="activity-title">${escapeHtml(item.resource_title)}</div>
              <div class="activity-description">${actionText}</div>
              <div class="activity-meta">
                <div class="activity-time">
                  <i class="fas fa-clock"></i>
                  ${timeAgo}
                </div>
                <div class="activity-category">
                  <i class="fas fa-folder"></i>
                  ${categoryName}
                </div>
                ${item.score ? `<div class="activity-score"><i class="fas fa-star"></i>${item.score}%</div>` : ''}
              </div>
            </div>
          </div>
        `;
                })
                .join('');

            raList.innerHTML = html;

            // Update activity count
            updateActivityCount(arr.length);
        }

        function getActionType(action) {
            const typeMap = {
                view: 'view',
                download: 'download',
                stream: 'stream',
                practice_open: 'practice',
                practice_submit: 'practice',
                practice_create: 'practice',
                practice_edit: 'practice',
                practice_view: 'practice',
                practice_delete: 'practice'
            };
            return typeMap[action] || 'system';
        }

        function updateActivityCount(count) {
            const activityCountEl = document.getElementById('activityCount');
            if (activityCountEl) {
                activityCountEl.textContent = count;
            }
        }

        function getTimeAgo(dateString) {
            const now = new Date();
            const date = new Date(dateString);
            const diffInSeconds = Math.floor((now - date) / 1000);

            if (diffInSeconds < 60) return 'Just now';
            if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m ago`;
            if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h ago`;
            if (diffInSeconds < 604800) return `${Math.floor(diffInSeconds / 86400)}d ago`;

            return date.toLocaleDateString();
        }

        function getActivityIcon(action) {
            const icons = {
                view: 'fas fa-eye',
                download: 'fas fa-download',
                stream: 'fas fa-play',
                practice_open: 'fas fa-play-circle',
                practice_submit: 'fas fa-check-circle',
                practice_create: 'fas fa-plus-circle',
                practice_edit: 'fas fa-edit',
                practice_view: 'fas fa-eye',
                practice_delete: 'fas fa-trash'
            };
            return icons[action] || 'fas fa-file';
        }

        function getActionText(action) {
            const texts = {
                view: 'Viewed resource',
                download: 'Downloaded file',
                stream: 'Streamed video',
                practice_open: 'Opened practice set',
                practice_submit: 'Submitted practice',
                practice_create: 'Created practice set',
                practice_edit: 'Edited practice set',
                practice_view: 'Viewed practice details',
                practice_delete: 'Deleted practice set'
            };
            return texts[action] || 'Performed action';
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text || '';
            return div.innerHTML;
        }

        // Initialize progress rings
        function initializeProgressRings() {
            const progressRings = document.querySelectorAll('.progress-ring[data-progress]');
            progressRings.forEach((ring) => {
                const progress = parseInt(ring.dataset.progress);
                const circle = ring.querySelector('.progress-ring-circle');
                if (circle) {
                    const circumference = 2 * Math.PI * 30; // radius is 30
                    const offset = circumference - (progress / 100) * circumference;
                    circle.style.strokeDashoffset = offset;
                }
            });
        }

        function bindRecentPagination(total, page, perPage, totalPages) {
            if (!raPagination) return;
            setupPaginationInto(raPagination, total, page, perPage, totalPages);
            raPagination.querySelectorAll('a.page-link[data-page]')?.forEach((a) => {
                a.addEventListener('click', (ev) => {
                    ev.preventDefault();
                    const p = parseInt(a.getAttribute('data-page') || '1', 10);
                    if (!isNaN(p) && p !== state.recent.page) {
                        state.recent.page = p;
                        try {
                            localStorage.setItem(LS_KEYS.raPage, String(p));
                        } catch (_) {}
                        loadRecentActivity();
                    }
                });
            });
        }

        async function loadRecentActivity() {
            if (!raContainer) return;
            try {
                if (raList)
                    raList.innerHTML =
                        '<div class="text-center text-muted py-3 w-100">Loading…</div>';
                const params = {
                    page: state.recent.page,
                    per_page: state.recent.perPage
                };
                if (state.recent.action) params.action = state.recent.action;
                if (state.recent.categoryId && state.recent.categoryId > 0)
                    params.category_id = state.recent.categoryId;

                // Fetch regular activities
                const data = await fetchRecentActivity(params);
                let items = Array.isArray(data.items) ? data.items : [];

                // Get practice activities and merge them
                const practiceActivities = getPracticeActivitiesForRA();

                // Filter practice activities based on current filters
                let filteredPracticeActivities = practiceActivities;
                if (state.recent.action) {
                    filteredPracticeActivities = practiceActivities.filter(
                        (activity) => activity.action === state.recent.action
                    );
                }

                // Merge and sort by date
                const allItems = [...items, ...filteredPracticeActivities].sort(
                    (a, b) => new Date(b.created_at) - new Date(a.created_at)
                );

                // Apply pagination to merged results
                const startIndex = (state.recent.page - 1) * state.recent.perPage;
                const endIndex = startIndex + state.recent.perPage;
                const paginatedItems = allItems.slice(startIndex, endIndex);

                renderRecentActivity(paginatedItems);

                // Update pagination with total count including practice activities
                const totalItems = items.length + filteredPracticeActivities.length;
                const totalPages = Math.ceil(totalItems / state.recent.perPage);
                bindRecentPagination(
                    totalItems,
                    state.recent.page,
                    state.recent.perPage,
                    totalPages
                );
            } catch (e) {
                if (window.Swal)
                    Swal.fire({
                        icon: 'error',
                        title: 'Failed to load activity',
                        text: String((e && e.message) || e)
                    });
            }
        }

        function initRecentActivityUI() {
            if (!raContainer) return;
            // Bind filters
            raActionFilter?.addEventListener('change', () => {
                state.recent.action = (raActionFilter.value || '').trim();
                state.recent.page = 1;
                try {
                    localStorage.setItem(LS_KEYS.raPage, '1');
                } catch (_) {}
                loadRecentActivity();
            });
            raCategoryFilter?.addEventListener('change', () => {
                const v = parseInt(raCategoryFilter.value || '0', 10);
                state.recent.categoryId = isNaN(v) ? 0 : v;
                state.recent.page = 1;
                try {
                    localStorage.setItem(LS_KEYS.raPage, '1');
                } catch (_) {}
                loadRecentActivity();
            });
            raRefreshBtn?.addEventListener('click', () => {
                // Keep current page; just persist it for consistency
                try {
                    localStorage.setItem(LS_KEYS.raPage, String(state.recent.page));
                } catch (_) {}
                loadRecentActivity();
            });

            // Populate category filter if present
            if (raCategoryFilter && raCategoryFilter.tagName === 'SELECT') {
                fetchCategories()
                    .then((items) => {
                        const opts = ['<option value="0">All Categories</option>']
                            .concat(
                                (items || []).map(
                                    (c) => `<option value="${c.id}">${c.name}</option>`
                                )
                            )
                            .join('');
                        raCategoryFilter.innerHTML = opts;
                        try {
                            raCategoryFilter.value = String(state.recent.categoryId || 0);
                        } catch (_) {}
                    })
                    .catch(() => {});
            }
        }

        // ----- Stats UI -----
        async function ensureChartJs() {
            if (window.Chart) return true;
            try {
                await new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js';
                    s.async = true;
                    s.onload = resolve;
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
                return !!window.Chart;
            } catch (_) {
                return false;
            }
        }

        function buildTypeDataset(byType) {
            const pdf = (byType && (byType.pdf || 0)) || 0;
            const video = (byType && (byType.video || 0)) || 0;
            const practice = (window.practiceState && window.practiceState.totalSets) || 0;

            return {
                labels: ['PDF', 'Video', 'Practice'],
                datasets: [
                    {
                        data: [pdf, video, practice],
                        backgroundColor: ['#0d6efd', '#dc3545', '#ffc107']
                    }
                ]
            };
        }

        function buildActionDataset(byAction) {
            const view = (byAction && (byAction.view || 0)) || 0;
            const download = (byAction && (byAction.download || 0)) || 0;
            const stream = (byAction && (byAction.stream || 0)) || 0;
            const practice =
                window.practiceState && window.practiceState.recentActivity
                    ? window.practiceState.recentActivity.length
                    : 0;

            return {
                labels: ['View', 'Download', 'Stream', 'Practice'],
                datasets: [
                    {
                        data: [view, download, stream, practice],
                        backgroundColor: ['#28a745', '#17a2b8', '#fd7e14', '#6f42c1']
                    }
                ]
            };
        }

        async function loadStats() {
            if (!statsTypeCanvas && !statsCategoryCanvas) return;
            try {
                const ok = await ensureChartJs();
                if (!ok) return;
                const data = await fetchStats();
                const stats = data && data.stats ? data.stats : {};
                const byType = stats.by_type || {};
                const byCat = stats.by_category || [];
                const byAction = stats.by_action || {};

                // If no data at all, show friendly empty state
                const totalType =
                    (byType && byType.pdf ? byType.pdf : 0) +
                    (byType && byType.video ? byType.video : 0);
                const totalAction =
                    (byAction && byAction.view ? byAction.view : 0) +
                    (byAction && byAction.download ? byAction.download : 0) +
                    (byAction && byAction.stream ? byAction.stream : 0);
                const hasCategories = Array.isArray(byCat) && byCat.length > 0;
                if (totalType === 0 && !hasCategories && totalAction === 0) {
                    showStatsMessage('No statistics yet');
                    return;
                } else {
                    hideStatsMessage();
                }

                if (statsTypeCanvas) {
                    const ds = buildTypeDataset(byType);
                    if (resourceTypeChart) {
                        resourceTypeChart.data = ds;
                        resourceTypeChart.update();
                    } else {
                        resourceTypeChart = new Chart(statsTypeCanvas.getContext('2d'), {
                            type: 'doughnut',
                            data: ds,
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: {
                                            padding: 10,
                                            usePointStyle: true,
                                            font: {
                                                size: 11
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                }
                if (statsActionCanvas) {
                    const dsA = buildActionDataset(byAction);
                    if (resourceActionChart) {
                        resourceActionChart.data = dsA;
                        resourceActionChart.update();
                    } else {
                        resourceActionChart = new Chart(statsActionCanvas.getContext('2d'), {
                            type: 'bar',
                            data: dsA,
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        precision: 0,
                                        ticks: {
                                            font: {
                                                size: 10
                                            }
                                        }
                                    },
                                    x: {
                                        ticks: {
                                            font: {
                                                size: 10
                                            },
                                            maxRotation: 45
                                        }
                                    }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        titleFont: {
                                            size: 12
                                        },
                                        bodyFont: {
                                            size: 11
                                        }
                                    }
                                }
                            }
                        });
                    }
                }

                // Video-scoped: Refresh the 'Replying to @Parent …' line for all direct children of a given parent li
                function refreshVideoChildMentions(parentEl) {
                    try {
                        if (!parentEl || !listEl) return;
                        const pid = parseInt(parentEl.dataset.id || '0', 10) || 0;
                        if (!pid) return;
                        const parentName = (
                            parentEl.querySelector('.fw-semibold')?.textContent || ''
                        ).trim();
                        let parentExcerpt = '';
                        try {
                            const pBody = parentEl.querySelector('[data-comment-body]');
                            if (pBody) {
                                const mention = pBody.querySelector('[data-mention-line]');
                                if (mention) {
                                    let n = mention.nextSibling;
                                    let msg = '';
                                    while (n) {
                                        const t = (n.textContent || '').replace(/\s+/g, ' ').trim();
                                        if (t) {
                                            msg = t;
                                            break;
                                        }
                                        n = n.nextSibling;
                                    }
                                    if (!msg && mention.nextElementSibling)
                                        msg = mention.nextElementSibling.textContent || '';
                                    if (msg) msg = msg.replace(/^\s*Replying to\b[^\n]*/i, '');
                                    parentExcerpt = (msg || '')
                                        .replace(/\s+/g, ' ')
                                        .trim()
                                        .slice(0, 120);
                                } else {
                                    let raw = (pBody.textContent || '').replace(/\r/g, '');
                                    raw = raw.replace(/^\s*Replying to\b[^\n]*/i, '');
                                    parentExcerpt = raw.replace(/\s+/g, ' ').trim().slice(0, 120);
                                }
                            }
                        } catch (_) {}
                        // Backfill missing parentId on replies that reference this parent by @mention (legacy items)
                        try {
                            const norm = (s) =>
                                String(s || '')
                                    .toLowerCase()
                                    .replace(/[@#]+/g, '')
                                    .replace(/[^a-z0-9]+/g, ' ')
                                    .trim();
                            const pNorm = norm(parentName);
                            Array.from(listEl.querySelectorAll('.list-group-item')).forEach(
                                (el) => {
                                    if (
                                        el.dataset.isReply === '1' &&
                                        (!el.dataset.parentId || el.dataset.parentId === '0')
                                    ) {
                                        const m = (el.dataset.mentions || '').trim();
                                        if (
                                            m &&
                                            pNorm &&
                                            norm(m) &&
                                            (pNorm.includes(norm(m)) || norm(m).includes(pNorm))
                                        ) {
                                            el.dataset.parentId = String(pid);
                                        }
                                    }
                                }
                            );
                        } catch (_) {}
                        // Build children set: by parentId and by legacy @mention name match
                        const allReplies = Array.from(
                            listEl.querySelectorAll('.list-group-item')
                        ).filter((el) => el.dataset.isReply === '1');
                        const byParentId = allReplies.filter(
                            (el) => parseInt(el.dataset.parentId || '0', 10) === pid
                        );
                        const namesMatch = (a, b) => {
                            const norm = (s) =>
                                String(s || '')
                                    .toLowerCase()
                                    .replace(/[@#]+/g, '')
                                    .replace(/[^a-z0-9]+/g, ' ')
                                    .trim();
                            const A = norm(a),
                                B = norm(b);
                            if (!A || !B) return false;
                            return (
                                A === B ||
                                A.startsWith(B) ||
                                B.startsWith(A) ||
                                A.includes(B) ||
                                B.includes(A)
                            );
                        };
                        const byMention = allReplies.filter((el) =>
                            namesMatch(el.dataset.mentions || '', parentName)
                        );
                        const map = new Map();
                        [...byParentId, ...byMention].forEach((el) => {
                            map.set(el, true);
                        });
                        const children = Array.from(map.keys());
                        children.forEach((ch) => {
                            const body = ch.querySelector('[data-comment-body]');
                            if (!body) return;
                            // Find all existing candidates that look like a mention line and remove extras
                            const candidates = Array.from(body.children).filter((n) =>
                                /replying to/i.test((n.textContent || '').trim())
                            );
                            let mentionEl =
                                ch.querySelector('[data-mention-line]') ||
                                candidates.shift() ||
                                null;
                            // Remove duplicate legacy lines
                            try {
                                candidates.forEach((n) => n.remove());
                            } catch (_) {}
                            if (!mentionEl) {
                                mentionEl = document.createElement('div');
                                mentionEl.className = 'text-muted small mb-1';
                                mentionEl.setAttribute('data-mention-line', '1');
                                body.prepend(mentionEl);
                            } else {
                                mentionEl.setAttribute('data-mention-line', '1');
                            }
                            // Rebuild the content of the single mention line (name only)
                            mentionEl.innerHTML = '';
                            const pre = document.createTextNode('Replying to ');
                            const tag = document.createElement('span');
                            tag.className = 'mention-highlight';
                            tag.textContent = '@' + parentName;
                            mentionEl.appendChild(pre);
                            mentionEl.appendChild(tag);
                            if (parentExcerpt) {
                                const ex = document.createElement('span');
                                ex.className = 'ms-1 fst-italic';
                                ex.textContent = parentExcerpt;
                                mentionEl.appendChild(ex);
                            }

                            // Ensure the next line contains only the message (no author name)
                            let msgLine = mentionEl.nextElementSibling;
                            if (!msgLine || msgLine.hasAttribute('data-mention-line')) {
                                msgLine = document.createElement('div');
                                mentionEl.insertAdjacentElement('afterend', msgLine);
                            }
                            // Remove any author highlight spans left from legacy renders
                            try {
                                msgLine
                                    .querySelectorAll('.mention-highlight')
                                    .forEach((n) => n.remove());
                            } catch (_) {}
                            const childAuthor = (
                                ch.querySelector('.fw-semibold')?.textContent || ''
                            )
                                .replace(/\s+/g, ' ')
                                .trim();
                            let msgText = (msgLine.textContent || '').replace(/\s+/g, ' ').trim();
                            if (childAuthor) {
                                const escaped = childAuthor.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                                const re = new RegExp('^' + escaped + '\\s*[:,\-]?\\s*', 'i');
                                msgText = msgText.replace(re, '').trim();
                            }
                            msgLine.innerHTML = '';
                            const txtSpan = document.createElement('span');
                            txtSpan.textContent = msgText;
                            msgLine.appendChild(txtSpan);
                        });
                        // Recurse: ensure child's children (and deeper) also update based on their own direct parents
                        try {
                            children.forEach((childEl) => {
                                try {
                                    refreshVideoChildMentions(childEl);
                                } catch (_) {}
                            });
                        } catch (_) {}
                        try {
                            console.debug &&
                                console.debug('[Resources][Video] Refreshed child mention lines', {
                                    parentId: pid,
                                    children: children.length
                                });
                        } catch (_) {}
                    } catch (_) {}
                }

                // Refresh the 'Replying to @Parent …' line for all direct children of a given parent li
                function refreshDirectChildrenMentionLines(parentEl) {
                    try {
                        if (!parentEl || !listEl) return;
                        const pid = parseInt(parentEl.dataset.id || '0', 10) || 0;
                        if (!pid) return;
                        const parentName = (
                            parentEl.querySelector('.fw-semibold')?.textContent || ''
                        ).trim();
                        let parentExcerpt = '';
                        try {
                            const pBody = parentEl.querySelector('[data-comment-body]');
                            if (pBody) {
                                const mention = pBody.querySelector('[data-mention-line]');
                                if (mention && mention.nextElementSibling) {
                                    const msg = mention.nextElementSibling.textContent || '';
                                    parentExcerpt = msg.replace(/\s+/g, ' ').trim().slice(0, 120);
                                } else {
                                    let raw = (pBody.textContent || '').replace(/\r/g, '');
                                    let parts = raw
                                        .split('\n')
                                        .map((s) => s.trim())
                                        .filter(Boolean);
                                    if (parts.length && /^replying to/i.test(parts[0]))
                                        parts.shift();
                                    parentExcerpt = parts
                                        .join(' ')
                                        .replace(/\s+/g, ' ')
                                        .trim()
                                        .slice(0, 120);
                                }
                            }
                        } catch (_) {}
                        const children = Array.from(
                            listEl.querySelectorAll('.list-group-item')
                        ).filter(
                            (el) =>
                                el.dataset.isReply === '1' &&
                                parseInt(el.dataset.parentId || '0', 10) === pid
                        );
                        children.forEach((ch) => {
                            const body = ch.querySelector('[data-comment-body]');
                            if (!body) return;
                            // Dedupe legacy mention lines
                            const candidates = Array.from(body.children).filter((n) =>
                                /replying to/i.test((n.textContent || '').trim())
                            );
                            let mentionEl =
                                ch.querySelector('[data-mention-line]') ||
                                candidates.shift() ||
                                null;
                            try {
                                candidates.forEach((n) => n.remove());
                            } catch (_) {}
                            if (!mentionEl) {
                                mentionEl = document.createElement('div');
                                mentionEl.className = 'text-muted small mb-1';
                                mentionEl.setAttribute('data-mention-line', '1');
                                body.prepend(mentionEl);
                            } else {
                                mentionEl.setAttribute('data-mention-line', '1');
                            }
                            // Rebuild: "Replying to @ParentName" (no excerpt)
                            mentionEl.innerHTML = '';
                            const pre = document.createTextNode('Replying to ');
                            const tag = document.createElement('span');
                            tag.className = 'mention-highlight';
                            tag.textContent = '@' + parentName;
                            mentionEl.appendChild(pre);
                            mentionEl.appendChild(tag);
                        });
                    } catch (_) {}
                }
                if (statsCategoryCanvas) {
                    const ds2 = buildCategoryDataset(byCat);
                    if (resourceCategoryChart) {
                        resourceCategoryChart.data = ds2;
                        resourceCategoryChart.update();
                    } else {
                        resourceCategoryChart = new Chart(statsCategoryCanvas.getContext('2d'), {
                            type: 'bar',
                            data: ds2,
                            options: {
                                responsive: true,
                                scales: {
                                    x: {
                                        ticks: { autoSkip: false, maxRotation: 60, minRotation: 0 }
                                    },
                                    y: { beginAtZero: true, precision: 0 }
                                },
                                plugins: { legend: { display: false } }
                            }
                        });
                    }
                }
            } catch (e) {
                try {
                    console.error('[Resources] loadStats error:', e);
                } catch (_) {}
                // Show visible feedback instead of a blank card
                showStatsMessage(
                    'Failed to load statistics' + (e && e.message ? ': ' + e.message : '')
                );
            }
        }

        function initStatsUI() {
            // Placeholder for future interactive filters; currently nothing to bind
        }

        // Periodic auto-refresh for Recent Activity and Stats (when visible)
        function startAutoRefresh() {
            try {
                if (autoRefreshTimer) clearInterval(autoRefreshTimer);
            } catch (_) {}
            autoRefreshTimer = setInterval(() => {
                try {
                    if (document.hidden || document.querySelector('.modal.show')) return;
                    if (typeof loadRecentActivity === 'function' && raContainer)
                        loadRecentActivity();
                    if (typeof loadStats === 'function' && statsContainer) loadStats();
                } catch (_) {}
            }, 60000); // every 60s
        }

        // Refresh once when tab becomes visible again
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                try {
                    if (typeof loadRecentActivity === 'function' && raContainer)
                        loadRecentActivity();
                    if (
                        typeof loadStats === 'function' &&
                        (statsTypeCanvas || statsCategoryCanvas || statsActionCanvas)
                    )
                        loadStats();
                } catch (_) {}
            }
        });

        // Cleanup on unload
        window.addEventListener('beforeunload', () => {
            try {
                if (autoRefreshTimer) clearInterval(autoRefreshTimer);
            } catch (_) {}
        });

        // Custom scrollbar styling (moved to a more appropriate location)
        function ensureResourcesScrollbarStyles() {
            const styleId = 'resources-scrollbar-styles';
            if (document.getElementById(styleId)) return;
            const style = document.createElement('style');
            style.id = styleId;
            style.textContent = `
        /* Scoped thin green scrollbar for Student Resources */
        /* Firefox */
        #resourcesContainer, #resourcesContainer * {
          scrollbar-width: thin;
          scrollbar-color: #198754 rgba(25, 135, 84, 0.15);
        }

        /* WebKit */
        #resourcesContainer::-webkit-scrollbar,
        #resourcesContainer *::-webkit-scrollbar {
          width: 8px;
          height: 8px;
        }
        #resourcesContainer::-webkit-scrollbar-track,
        #resourcesContainer *::-webkit-scrollbar-track {
          background: rgba(25, 135, 84, 0.08);
          border-radius: 8px;
        }
        #resourcesContainer::-webkit-scrollbar-thumb,
        #resourcesContainer *::-webkit-scrollbar-thumb {
          background-color: #198754; /* Bootstrap success */
          border-radius: 8px;
          border: 2px solid rgba(0, 0, 0, 0); /* space around thumb */
        }
        #resourcesContainer::-webkit-scrollbar-thumb:hover,
        #resourcesContainer *::-webkit-scrollbar-thumb:hover {
          background-color: #157347; /* darker success */
        }

        @media (prefers-color-scheme: dark) {
          #resourcesContainer, #resourcesContainer * {
            scrollbar-color: #198754 rgba(255, 255, 255, 0.06);
          }
          #resourcesContainer::-webkit-scrollbar-track,
          #resourcesContainer *::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.06);
          }
        }
      `;
            // Transcript panel and secondary toolbar removed (UI simplified)
            document.head.appendChild(style);
        }

        // Delegated click for dynamically-rendered cards
        grid?.addEventListener('click', function (e) {
            // Ignore clicks on inner buttons/links so they can handle their own actions
            if (e.target && (e.target.closest('button') || e.target.closest('a'))) return;
            const card = e.target.closest('.resource-card') || e.target.closest('.exam-card');
            if (!card) return;
            const item = card.closest('.resource-item');
            if (!item) return;
            const resourceTitle = (
                card.querySelector('.resource-title')?.textContent || 'Resource'
            ).trim();
            const type = item.dataset?.type || '';
            const id = parseInt(item.dataset?.id || '0', 10);
            if (!id) return;
            openResource(id, type, resourceTitle);
        });

        // Explicit handler for "Open" button clicks inside cards
        grid?.addEventListener('click', function (e) {
            const btn = e.target.closest('.open-btn');
            if (!btn) return;
            const card = btn.closest('.resource-card') || btn.closest('.exam-card');
            if (!card) return;
            const item = card.closest('.resource-item');
            if (!item) return;
            const resourceTitle = (
                card.querySelector('.resource-title')?.textContent || 'Resource'
            ).trim();
            const type = item.dataset?.type || '';
            const id = parseInt(item.dataset?.id || '0', 10);
            if (!id) return;
            e.preventDefault();
            openResource(id, type, resourceTitle);
        });

        // Toolbar events
        const debounce = (fn, ms = 300) => {
            let t;
            return (...args) => {
                clearTimeout(t);
                t = setTimeout(() => fn.apply(null, args), ms);
            };
        };
        // Instant UI feedback for clear button visibility
        searchInput?.addEventListener('input', () => {
            updateClearBtnVisibility();
        });
        // Debounced fetch on input
        searchInput?.addEventListener(
            'input',
            debounce(() => {
                state.q = (searchInput.value || '').trim();
                saveLS(LS_KEYS.q, state.q);
                state.page = 1;
                loadResources();
            }, 300)
        );
        sortSelect?.addEventListener('change', () => {
            const v = (sortSelect.value || 'newest').toLowerCase();
            // Map UI values to API sort
            state.sort = v === 'az' ? 'title' : v === 'oldest' ? 'oldest' : 'newest';
            saveLS(LS_KEYS.sort, state.sort);
            state.page = 1;
            loadResources();
        });

        sectionFilter?.addEventListener('change', () => {
            const val = parseInt(sectionFilter.value || '0', 10) || 0;
            if (state.sectionId === val) return;
            state.sectionId = val;
            saveLS(LS_KEYS.sectionId, val);
            state.page = 1;
            if (state.scope !== 'saved') {
                loadResources();
            }
        });
        gridViewBtn?.addEventListener('click', () => {
            setView('grid');
            saveLS(LS_KEYS.view, 'grid');
        });
        listViewBtn?.addEventListener('click', () => {
            setView('list');
            saveLS(LS_KEYS.view, 'list');
        });

        // Clear search handler
        clearSearchBtn?.addEventListener('click', () => {
            if (!searchInput) return;
            if (searchInput.value === '') {
                searchInput.focus();
                return;
            }
            searchInput.value = '';
            updateClearBtnVisibility();
            if (state.q !== '') {
                state.q = '';
                state.page = 1;
                loadResources();
            }
            searchInput.focus();
        });

        // Initialize clear button visibility on load
        updateClearBtnVisibility();

        const TYPE_COUNT_SUMMARY_TTL_MS = 60000;
        let pendingTypeSummaryPromise = null;

        function ensureTypeCountCache() {
            const existing =
                window.__resourcesTypeCounts && typeof window.__resourcesTypeCounts === 'object'
                    ? window.__resourcesTypeCounts
                    : {};
            const counts = {
                allResources: Number.isFinite(existing.allResources) ? existing.allResources : 0,
                pdf: Number.isFinite(existing.pdf) ? existing.pdf : 0,
                video: Number.isFinite(existing.video) ? existing.video : 0,
                practice: Number.isFinite(existing.practice) ? existing.practice : 0,
                all: Number.isFinite(existing.all) ? existing.all : 0,
                summaryFetchedAt: Number.isFinite(existing.summaryFetchedAt)
                    ? existing.summaryFetchedAt
                    : 0
            };
            window.__resourcesTypeCounts = counts;
            return counts;
        }

        async function refreshPracticeCountCache(practiceItems) {
            const counts = ensureTypeCountCache();
            const list = Array.isArray(practiceItems)
                ? practiceItems
                : await getPracticeItemsForGrid();
            counts.practice = Array.isArray(list) ? list.length : 0;
            const base =
                Number.isFinite(counts.allResources) && counts.allResources > 0
                    ? counts.allResources
                    : counts.pdf + counts.video;
            counts.all = base; // Exclude practice from All count
            window.__resourcesTypeCounts = counts;
            return counts;
        }

        function parseSummaryCount(val, fallback = 0) {
            const num = Number(val);
            return Number.isFinite(num) && num >= 0 ? num : fallback;
        }

        async function fetchAndStoreTypeSummary() {
            const counts = ensureTypeCountCache();
            try {
                const res = await fetch('/NewFolder/student/backend/api/resources.php?summary=1', {
                    credentials: 'include',
                    cache: 'no-store'
                });
                const data = await res.json().catch(() => null);
                if (res.ok && data && data.summary) {
                    const scopeTotals = data.summary.totals_by_scope || {};
                    window.__resourcesScopeCounts = {
                        all: parseSummaryCount(
                            scopeTotals.all,
                            window.__resourcesScopeCounts?.all || 0
                        ),
                        teachers: parseSummaryCount(
                            scopeTotals.teachers,
                            window.__resourcesScopeCounts?.teachers || 0
                        ),
                        saved: parseSummaryCount(
                            scopeTotals.saved,
                            window.__resourcesScopeCounts?.saved || 0
                        )
                    };
                    const totals = data.summary.totals_by_type;
                    counts.pdf = parseSummaryCount(totals.pdf, counts.pdf);
                    counts.video = parseSummaryCount(totals.video, counts.video);
                    counts.allResources = counts.pdf + counts.video;
                    counts.summaryFetchedAt = Date.now();
                    window.__resourcesTypeCounts = counts;
                    updateScopeCountBadges(window.__resourcesScopeCounts);
                }
            } catch (err) {
                try {
                    console.warn('[Resources] Failed to refresh resource type totals', err);
                } catch (_) {}
            }
            return ensureTypeCountCache();
        }

        async function refreshGlobalResourceTypeTotals(options = {}) {
            const force = options.force === true;
            const counts = ensureTypeCountCache();
            const now = Date.now();
            const ttl =
                typeof options.ttl === 'number' && options.ttl > 0
                    ? options.ttl
                    : TYPE_COUNT_SUMMARY_TTL_MS;
            const lastFetched = Number.isFinite(counts.summaryFetchedAt)
                ? counts.summaryFetchedAt
                : 0;
            if (
                !force &&
                lastFetched &&
                now - lastFetched < ttl &&
                (counts.pdf > 0 || counts.video > 0)
            ) {
                return counts;
            }
            if (!pendingTypeSummaryPromise) {
                pendingTypeSummaryPromise = fetchAndStoreTypeSummary().finally(() => {
                    pendingTypeSummaryPromise = null;
                });
            }
            try {
                return await pendingTypeSummaryPromise;
            } catch (_) {
                return ensureTypeCountCache();
            }
        }

        window.refreshGlobalResourceTypeTotals = refreshGlobalResourceTypeTotals;

        function updateScopeCountBadges(overrides = {}) {
            const scopeCounts = Object.assign(
                {
                    all: 0,
                    teachers: 0,
                    saved: 0
                },
                window.__resourcesScopeCounts || {},
                overrides || {}
            );
            window.__resourcesScopeCounts = scopeCounts;
            if (!scopeTabs) return scopeCounts;
            scopeTabs.querySelectorAll('button[data-scope]').forEach((btn) => {
                const key = btn.getAttribute('data-scope');
                if (!key) return;
                const badge = btn.querySelector('[data-scope-count]');
                if (!badge) return;
                const value = Number.isFinite(scopeCounts[key]) ? scopeCounts[key] : 0;
                badge.textContent = value.toLocaleString('en-US');
                badge.classList.toggle('d-none', value === 0);
            });
            return scopeCounts;
        }

        function applyFilterChipCounts() {
            if (!filterChips) return;
            const chips = Array.from(filterChips.querySelectorAll('.resource-filter-card'));
            if (!chips.length) return;

            const counts = refreshPracticeCountCache();
            const baseResources =
                Number.isFinite(counts.allResources) && counts.allResources > 0
                    ? counts.allResources
                    : counts.pdf + counts.video;
            const totals = {
                all: baseResources, // Exclude practice from All chip
                pdf: counts.pdf,
                video: counts.video,
                practice: counts.practice
            };

            const scope = window.__resourcesScope || state.scope || 'all';
            const activeCounts = window.__resourcesActiveTypeCounts || null;
            const activeFresh =
                activeCounts &&
                Number.isFinite(activeCounts.recordedAt) &&
                Date.now() - activeCounts.recordedAt < 120000;
            const activeMatchesScope = activeFresh && activeCounts.scope === scope;

            if (activeMatchesScope) {
                if (Number.isFinite(activeCounts.all)) totals.all = activeCounts.all;
                if (Number.isFinite(activeCounts.pdf)) totals.pdf = activeCounts.pdf;
                if (Number.isFinite(activeCounts.video)) totals.video = activeCounts.video;
                const practiceTotal = Number.isFinite(activeCounts.practice)
                    ? activeCounts.practice
                    : totals.practice;
                totals.practice = scope === 'all' ? practiceTotal : 0;
            } else if (scope !== 'all') {
                totals.practice = 0;
            }

            chips.forEach((chip) => {
                const titleEl = chip.querySelector('.filter-title');
                if (!titleEl) return;

                const rawLabel =
                    chip.dataset.originalLabel || chip.dataset.label || titleEl.textContent.trim();
                chip.dataset.originalLabel = rawLabel;
                chip.dataset.label = rawLabel;
                const chipType = (chip.getAttribute('data-type') || 'all').toLowerCase();
                const count = Object.prototype.hasOwnProperty.call(totals, chipType)
                    ? totals[chipType]
                    : 0;
                titleEl.textContent = count > 0 ? `${rawLabel} (${count})` : rawLabel;
            });
        }

        function updateFilterChipCounts(options = {}) {
            refreshGlobalResourceTypeTotals(options)
                .catch(() => ensureTypeCountCache())
                .finally(() => {
                    try {
                        applyFilterChipCounts();
                    } catch (_) {}
                });
        }

        // Helper: set active visual state for type chips and aria-pressed
        function setChipActiveByType(type) {
            const chips = Array.from(filterChips?.querySelectorAll('.filter-chip') || []);
            const normalized = typeof type === 'string' && type ? type.toLowerCase() : 'all';
            chips.forEach((el) => {
                const elType = (el.getAttribute('data-type') || 'all').toLowerCase();
                const isActive = elType === normalized;
                el.classList.toggle('active', isActive);
                el.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            updateFilterChipCounts();
        }

        function updatePracticeChipAvailability() {
            if (!practiceFilterChip) return;
            const blocked = window.__resourcesScope !== 'all';
            practiceFilterChip.classList.toggle('d-none', blocked);
            practiceFilterChip.classList.toggle('disabled', blocked);
            practiceFilterChip.setAttribute('aria-disabled', blocked ? 'true' : 'false');
            practiceFilterChip.setAttribute('tabindex', blocked ? '-1' : '0');
            if (blocked && state.type === 'practice') {
                state.type = 'all';
                saveLS(LS_KEYS.type, state.type);
                setChipActiveByType(state.type);
                updateCategoryTitle();
                ResourcesTabs.refresh(state.type, { forcePracticeReload: true }).catch(() => {});
            }
        }

        // Initial chip state
        setChipActiveByType(state.type || '');
        updatePracticeChipAvailability();

        // Type filter chips (All/PDF/Video)
        filterChips?.addEventListener('click', async (e) => {
            const chip = e.target.closest('[data-type]');
            if (!chip) return;
            e.preventDefault();
            const typeAttr = (chip.getAttribute('data-type') || '').toLowerCase();
            if (typeAttr === 'practice' && window.__resourcesScope !== 'all') {
                return;
            }
            let type = 'all';
            if (typeAttr === 'pdf' || typeAttr === 'video' || typeAttr === 'practice')
                type = typeAttr;
            state.type = type;
            saveLS(LS_KEYS.type, state.type);
            state.page = 1;
            setChipActiveByType(state.type);

            // Guard: explicitly reload resources so All/PDF/Video appear immediately
            try {
                if (typeof loadResources === 'function') await loadResources();
            } catch (_) {}
            ResourcesTabs.refresh(type, { forcePracticeReload: true });
            // Ensure practice-only mount is hidden when not on Practice tab
            const practiceMount = document.getElementById('practiceCategoryResultsMain');
            const toolbar = document.getElementById('resourcesToolbar');
            const resourceControls = document.getElementById('resourceControlsWrap');
            const practiceControls = document.getElementById('practiceToolbarControls');
            const createSetBtn = document.getElementById('createNewSetBtn');
            if (practiceMount && type !== 'practice') {
                practiceMount.classList.add('d-none');
                practiceMount.innerHTML = '';
            }
            if (toolbar) toolbar.classList.remove('d-none');
            if (resourceControls) resourceControls.classList.remove('d-none');
            if (practiceControls) practiceControls.classList.add('d-none');
            if (createSetBtn) createSetBtn.classList.add('d-none');
        });

        // Keyboard accessibility for chips: Enter/Space triggers selection
        filterChips?.addEventListener('keydown', (e) => {
            const chip = e.target.closest('[data-type]');
            if (!chip) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                chip.click();
            }
        });

        // Initial load
        (async () => {
            let persistedType = state.type || 'all';
            if (state.type === 'pdf' || state.type === 'video' || state.type === 'practice') {
                persistedType = state.type;
            }
            setChipActiveByType(persistedType);
            const practiceMount = document.getElementById('practiceCategoryResultsMain');
            const toolbar = document.getElementById('resourcesToolbar');
            const resourceControls = document.getElementById('resourceControlsWrap');
            const practiceControls = document.getElementById('practiceToolbarControls');
            const createSetBtn = document.getElementById('createNewSetBtn');
            const scope = window.__resourcesScope || state.scope || 'all';

            if (persistedType === 'practice' && scope === 'all') {
                // Show Practice tab on refresh
                if (practiceMount) practiceMount.classList.remove('d-none');
                if (toolbar) toolbar.classList.remove('d-none');
                if (resourceControls) resourceControls.classList.add('d-none');
                if (practiceControls) practiceControls.classList.remove('d-none');
                if (createSetBtn) createSetBtn.classList.remove('d-none');
                try {
                    await ResourcesTabs.refresh('practice', { forcePracticeReload: true });
                } catch (_) {}
            } else {
                if (practiceMount) practiceMount.classList.add('d-none');
                if (resourceControls) resourceControls.classList.remove('d-none');
                if (practiceControls) practiceControls.classList.add('d-none');
                if (createSetBtn && scope !== 'all') createSetBtn.classList.add('d-none');
                try {
                    await loadStudentSections();
                } catch (_) {}
                renderSectionCourseGrid();
                // Hide resources until a course is picked, unless already selected
                // Fallback: Ensure UI is visible even if sectionId wasn't set
                if (!state.sectionId) {
                    const left = document.querySelector('.content-body .row.mb-4 > .col-md-3');
                    const right = document.querySelector('.content-body .row.mb-4 > .col-md-9');
                    const gridEl = document.getElementById('resourcesGrid');
                    const courseHome = document.getElementById('courseCardsHome');

                    if (courseHome) courseHome.classList.add('d-none');
                    if (left) left.classList.remove('d-none');
                    if (right) right.classList.remove('d-none');
                    if (gridEl) gridEl.classList.remove('d-none');

                    // Try loading resources anyway (backend handles enrollment check)
                    loadResources();
                }
            }
            // Initialize optional Recent Activity & Stats sections if present
            initRecentActivityUI();
            initStatsUI();
            if (raContainer) loadRecentActivity();
            if (statsTypeCanvas || statsCategoryCanvas) loadStats();
            // Start periodic refresh so latest activity appears automatically
            startAutoRefresh();
            updateClearBtnVisibility();
            updateFilterChipCounts();
        })();

        // Ensure custom scrollbar styles are applied
        ensureResourcesScrollbarStyles();

        // Bind scope tab clicks (All/Teachers/Saved) and persist
        if (scopeTabs) {
            // Reposition inkbar on load and resize
            positionScopeInkbar();
            window.addEventListener('resize', debounce(positionScopeInkbar, 100));
        }

        // ---- API integration ----
        async function fetchResources(params = {}) {
            const query = new URLSearchParams(params);
            const url = `/NewFolder/student/backend/api/resources.php?${query.toString()}`;
            const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
            const text = await res.text();
            let data = null;
            try {
                data = JSON.parse(text);
            } catch (_) {
                data = null;
            }
            if (!res.ok || !data || data.success === false) {
                const snippet = (text || '').slice(0, 200).trim();
                const msg =
                    data && data.message
                        ? data.message
                        : snippet
                          ? `Failed to fetch resources (${res.status}): ${snippet}`
                          : `Failed to fetch resources (${res.status})`;
                console.error('[Resources] Fetch failed:', msg);
                throw new Error(msg);
            }
            if (window.debugLog)
                window.debugLog('Fetch success', {
                    total: data.total,
                    items: data.items ? data.items.length : 0
                });
            return data;
        }

        async function fetchSavedResources(params = {}) {
            const query = new URLSearchParams(params);
            const url = `/NewFolder/student/backend/api/resource_saves.php?${query.toString()}`;
            const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
            const text = await res.text();
            let data = null;
            try {
                data = JSON.parse(text);
            } catch (_) {
                data = null;
            }
            if (!res.ok || !data || data.success === false) {
                const snippet = (text || '').slice(0, 200).trim();
                const msg =
                    data && data.message
                        ? data.message
                        : snippet
                          ? `Failed to fetch saved resources (${res.status}): ${snippet}`
                          : `Failed to fetch saved resources (${res.status})`;
                throw new Error(msg);
            }
            return data;
        }

        // Recent Activity: fetch API
        async function fetchRecentActivity(params = {}) {
            const qp = new URLSearchParams({ recent_activity: '1', ...params });
            const url = `/NewFolder/student/backend/api/resources.php?${qp.toString()}`;
            const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || data.success === false) {
                const msg =
                    data && data.message
                        ? data.message
                        : `Failed to fetch recent activity (${res.status})`;
                throw new Error(msg);
            }
            return data;
        }

        // Stats: fetch API
        async function fetchStats() {
            const url = `/NewFolder/student/backend/api/resources.php?mode=stats`;
            const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || data.success === false) {
                const msg =
                    data && data.message ? data.message : `Failed to fetch stats (${res.status})`;
                throw new Error(msg);
            }
            return data;
        }

        function resolveTypeTitle(scope, type) {
            const typeMap = {
                all: 'Resources',
                pdf: 'PDF Resources',
                video: 'Video Resources',
                practice: 'Practice Sets'
            };
            const baseTitle = typeMap[type] || typeMap.all;

            // For Saved scope, user wants exact titles: "Resources", "PDF Resources", "Video Resources"
            if (scope === 'saved') {
                return baseTitle;
            }

            if (scope === 'teachers') {
                if (type === 'all') return 'Teacher Resources';
                return `Teacher ${baseTitle}`;
            }
            return baseTitle;
        }

        const RESOURCE_HEADER_COPY = {
            all: {
                title: 'Resources',
                subtitle:
                    'Browse every resource shared with you, including notes, videos, and practice sets.'
            },
            pdf: {
                title: 'PDF Resources',
                subtitle: 'Download study guides, worksheets, and course handouts in PDF format.'
            },
            video: {
                title: 'Video Resources',
                subtitle: 'Stream recorded lessons, walkthroughs, and review sessions.'
            },
            practice: {
                title: 'Practice Sets',
                subtitle: 'Preview and study practice sets shared across resources.'
            }
        };

        function updateCategoryTitle() {
            if (!categoryTitleEl) return;
            const scope = state.scope || 'all';
            const type = state.type || 'all';
            const categoryLabel =
                state.categoryName &&
                state.categoryName !== 'Resources' &&
                state.categoryName !== 'All Resources'
                    ? state.categoryName
                    : '';
            let title = resolveTypeTitle(scope, type);
            if (categoryLabel) {
                title = `${categoryLabel} · ${title}`;
            }
            categoryTitleEl.textContent = title;

            const headerType =
                type === 'pdf' || type === 'video' || type === 'practice' ? type : 'all';
            const headerCopy = RESOURCE_HEADER_COPY[headerType] || RESOURCE_HEADER_COPY.all;
            if (resourcesSectionTitleEl) {
                resourcesSectionTitleEl.textContent = headerCopy.title;
            }
            if (resourcesSectionSubtitleEl) {
                resourcesSectionSubtitleEl.textContent = headerCopy.subtitle;
                if (resourcesSectionHeaderEl) {
                    resourcesSectionHeaderEl.classList.toggle('d-none', !headerCopy.subtitle);
                }
            }
        }

        function humanFileSize(bytes) {
            if (!bytes || bytes <= 0) return '';
            const units = ['B', 'KB', 'MB', 'GB'];
            let i = 0;
            let num = bytes;
            while (num >= 1024 && i < units.length - 1) {
                num /= 1024;
                i++;
            }
            return `${num.toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
        }

        function humanDuration(sec) {
            if (!sec || sec <= 0) return '';
            const m = Math.floor(sec / 60);
            const s = Math.floor(sec % 60);
            return `${m}:${String(s).padStart(2, '0')}`;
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

        // Localized date+time (e.g., Aug 20, 2025, 9:30 PM)
        function formatDateTime(d) {
            try {
                return d.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
            } catch (_) {
                // Fallback for older browsers
                return `${d.toLocaleDateString()} ${d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
            }
        }

        // Localized date and time separately
        function formatDate(d) {
            try {
                return d.toLocaleDateString(undefined, { dateStyle: 'medium' });
            } catch (_) {
                return d.toLocaleDateString();
            }
        }
        function formatTime(d) {
            try {
                return d.toLocaleTimeString(undefined, { timeStyle: 'short' });
            } catch (_) {
                return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
        }

        // Cache for database categories
        let cachedDbCategories = null;
        let categoryCacheTimestamp = 0;
        const CATEGORY_CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

        // Validate and normalize practice sets against database categories
        async function validateAndNormalizePracticeSets(practiceSets) {
            if (!Array.isArray(practiceSets)) return [];

            // Ensure we have database categories
            const dbCategories = await fetchAndCacheDatabaseCategories();

            return practiceSets.map((set) => ({
                ...set,
                category: validatePracticeSetCategory(set.category)
            }));
        }

        // Validate practice set category against cached database categories
        function validatePracticeSetCategory(category) {
            if (!category || category === 'Uncategorized') return 'Uncategorized';

            // If we have cached categories, validate against them
            if (cachedDbCategories && Array.isArray(cachedDbCategories)) {
                const foundCategory = cachedDbCategories.find(
                    (cat) => cat.name?.toLowerCase() === category.toLowerCase()
                );

                if (foundCategory) {
                    return foundCategory.name; // Return the proper case from database
                }
            }

            return 'Uncategorized';
        }

        // Fetch and cache database categories
        async function fetchAndCacheDatabaseCategories() {
            const now = Date.now();

            // Use cache if still valid
            if (cachedDbCategories && now - categoryCacheTimestamp < CATEGORY_CACHE_DURATION) {
                return cachedDbCategories;
            }

            try {
                const response = await fetch('/NewFolder/api/categories-public.php', {
                    method: 'GET',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin'
                });

                if (response.ok) {
                    const data = await response.json();
                    if (data.success && Array.isArray(data.categories)) {
                        cachedDbCategories = data.categories;
                        categoryCacheTimestamp = now;
                        return data.categories;
                    }
                }
            } catch (error) {
                console.warn('Failed to fetch database categories:', error);
            }

            return cachedDbCategories || [];
        }

        // Get practice sets formatted for the main grid
        async function getPracticeItemsForGrid() {
            if (!window.practiceState || !window.practiceState.sets) return [];

            const query = (window.practiceState.searchQuery || '').toLowerCase().trim();
            const sortBy = window.practiceState.sortBy || 'recent';

            // Validate and normalize practice sets against database categories
            const validatedSets = await validateAndNormalizePracticeSets(window.practiceState.sets);

            const filtered = validatedSets.filter((set) => {
                if (!query) return true;
                const title = (set.title || '').toLowerCase();
                const desc = (set.description || '').toLowerCase();
                return title.includes(query) || desc.includes(query);
            });

            const sorted = filtered.slice().sort((a, b) => {
                switch (sortBy) {
                    case 'created':
                        return new Date(b.created_at || 0) - new Date(a.created_at || 0);
                    case 'name':
                        return (a.title || '').localeCompare(b.title || '');
                    case 'terms':
                        return (
                            (b.term_count || (b.terms ? b.terms.length : 0)) -
                            (a.term_count || (a.terms ? a.terms.length : 0))
                        );
                    case 'recent':
                    default:
                        return (
                            new Date(b.updated_at || b.created_at || 0) -
                            new Date(a.updated_at || a.created_at || 0)
                        );
                }
            });

            return sorted.map((set) => ({
                id: `practice_${set.id}`,
                type: 'practice',
                title: set.title,
                category: set.category, // Already validated above
                created_at: set.created_at,
                updated_at: set.updated_at,
                terms_count: set.term_count || (set.terms ? set.terms.length : 0),
                studied_count: set.studied_count || 0,
                mastery_percent:
                    typeof set.mastery_percent === 'number' ? set.mastery_percent : null,
                practice_set_id: set.id,
                visibility: set.visibility || 'private'
            }));
        }

        // Get practice activities for recent activity
        function getPracticeActivitiesForRA() {
            if (!window.practiceState || !window.practiceState.recentActivity) return [];

            return window.practiceState.recentActivity.map((activity) => ({
                id: activity.id,
                action: activity.action,
                resource_title: activity.description,
                created_at: activity.timestamp,
                type: 'practice',
                category_name: 'Practice',
                icon: getPracticeActivityIcon(activity.action)
            }));
        }

        // Get icon for practice activity
        function getPracticeActivityIcon(action) {
            const icons = {
                practice_open: 'fas fa-play',
                practice_submit: 'fas fa-check-circle',
                practice_create: 'fas fa-plus-circle',
                practice_edit: 'fas fa-edit',
                practice_view: 'fas fa-eye',
                practice_delete: 'fas fa-trash'
            };
            return icons[action] || 'fas fa-clone';
        }

        // Render a practice card in the main grid
        function renderPracticeCard(item) {
            const termCount = Number(item.terms_count || 0);
            const studiedCount = Number(item.studied_count || 0);
            const masteryPercent =
                typeof item.mastery_percent === 'number'
                    ? Math.round(item.mastery_percent)
                    : termCount > 0
                      ? Math.round((studiedCount / termCount) * 100)
                      : 0;
            const categoryName = (item.category || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');

            function formatRelativeTime(dateString) {
                if (!dateString) return 'Never';
                const date = new Date(dateString);
                const now = new Date();
                const diffInSeconds = Math.floor((now - date) / 1000);

                if (Number.isNaN(diffInSeconds)) return 'Never';
                if (diffInSeconds < 60)
                    return diffInSeconds <= 1 ? '1s ago' : `${diffInSeconds}s ago`;
                const diffInMinutes = Math.floor(diffInSeconds / 60);
                if (diffInMinutes < 60)
                    return diffInMinutes === 1 ? '1m ago' : `${diffInMinutes}m ago`;
                const diffInHours = Math.floor(diffInMinutes / 60);
                if (diffInHours < 24) return diffInHours === 1 ? '1h ago' : `${diffInHours}h ago`;
                const diffInDays = Math.floor(diffInHours / 24);
                if (diffInDays < 7) return diffInDays === 1 ? 'Yesterday' : `${diffInDays}d ago`;
                const diffInWeeks = Math.floor(diffInDays / 7);
                if (diffInWeeks < 4) return diffInWeeks === 1 ? '1w ago' : `${diffInWeeks}w ago`;
                const diffInMonths = Math.floor(diffInDays / 30);
                if (diffInMonths < 12)
                    return diffInMonths === 1 ? '1mo ago' : `${diffInMonths}mo ago`;
                const diffInYears = Math.floor(diffInDays / 365);
                return diffInYears === 1 ? '1y ago' : `${diffInYears}y ago`;
            }

            const createdText = formatRelativeTime(item.created_at);
            const updatedText = formatRelativeTime(item.updated_at);
            const titleEsc = (item.title || 'Untitled').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const isPrivate = (item.visibility || '').toLowerCase() !== 'public';

            return `
    <div class="col-md-4 resource-item" data-id="${item.id}" data-title="${titleEsc.replace(/"/g, '&quot;')}" data-type="practice">
      <div class="exam-card resource-card">
        <div class="exam-card__header d-flex justify-content-between align-items-center" style="background-color:#fbbf24;color:#1f2937;">
          <div class="d-flex align-items-center gap-2">
            <div class="rounded d-flex align-items-center justify-content-center" style="width:36px;height:36px;background-color:#f59e0b;color:white;">
              <i class="fas fa-clone"></i>
            </div>
            <div class="exam-card__title resource-title">${titleEsc}</div>
          </div>
          <div class="d-flex align-items-center gap-2 ms-3" style="font-size:0.75rem;">
            <div class="text-center">
              <div class="fw-bold text-primary">${termCount}</div>
              <small class="text-muted">TERMS</small>
            </div>
            <div class="text-center">
              <div class="fw-bold text-info">${studiedCount}</div>
              <small class="text-muted">STUDIED</small>
            </div>
            <div class="text-center">
              <div class="fw-bold text-success">${masteryPercent}%</div>
              <small class="text-muted">MASTERED</small>
            </div>
          </div>
        </div>
        <div class="exam-card__body rc-body">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            ${categoryName ? `<span class="badge bg-secondary-subtle border text-secondary"><i class="fas fa-tag me-1"></i>${categoryName}</span>` : ''}
            <span class="badge bg-warning-subtle border text-warning text-uppercase small">Practice</span>
          </div>
          <div class="d-flex align-items-center gap-3 mb-2 small text-muted">
            <span><i class="fas fa-calendar-alt me-1"></i>Created ${createdText}</span>
            <span><i class="fas fa-edit me-1"></i>Modified ${updatedText}</span>
          </div>
          <div class="d-flex align-items-center justify-content-center mb-3">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 w-100 text-center">
              <i class="fas fa-lock me-1"></i> ${isPrivate ? 'PRIVATE' : 'PUBLIC'}
            </span>
          </div>
          <div class="d-flex align-items-center gap-2 rc-footer">
            <button type="button" class="btn resource-action-primary resource-main-action" onclick="startPracticeImmediately('${item.practice_set_id}')">
              <i class="fas fa-play" aria-hidden="true"></i><span>Study</span>
            </button>
            <div class="resource-quick-actions">
              <button class="btn resource-action-icon btn-outline-secondary" onclick="editSet('${item.practice_set_id}')" title="Edit" aria-label="Edit practice set">
                <i class="fas fa-edit" aria-hidden="true"></i>
              </button>
              <button class="btn resource-action-icon btn-outline-secondary" onclick="showSetDetails('${item.practice_set_id}')" title="Details" aria-label="View practice set details">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
              </button>
              <button class="btn resource-action-icon btn-danger" onclick="deleteSet('${item.practice_set_id}')" title="Delete" aria-label="Delete practice set">
                <i class="fas fa-trash" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>`;
        }

        function getPracticeHeaderConfig(type) {
            const base = {
                title: 'Practice Sets',
                subtitle: 'Preview and study practice sets shared across resources.'
            };
            if (type === 'pdf') {
                return {
                    title: 'Practice Sets for PDFs',
                    subtitle: 'Pair your downloadable notes with matching practice drills.',
                    badge: '<span class="badge bg-primary-subtle text-primary text-uppercase small">PDF Companion</span>',
                    showSort: true
                };
            }
            if (type === 'video') {
                return {
                    title: 'Practice Sets for Videos',
                    subtitle: 'Reinforce streaming lessons with quick flashcard reviews.',
                    badge: '<span class="badge bg-danger-subtle text-danger text-uppercase small">Video Companion</span>',
                    showSort: true
                };
            }
            return Object.assign({}, base, { badge: '', showSort: true });
        }

        function getPracticeHeaderMarkup(type) {
            const key = type || 'all';
            if (!getPracticeHeaderMarkup._cache) getPracticeHeaderMarkup._cache = {};
            if (getPracticeHeaderMarkup._cache[key]) return getPracticeHeaderMarkup._cache[key];
            const cfg = getPracticeHeaderConfig(type);
            const normalizedType = key.replace(/[^a-z0-9_-]/gi, '');
            const searchId = `practiceGridSearch_${normalizedType}`;
            const sortId = `practiceGridSort_${normalizedType}`;
            const markup = `
    <div class="practice-readonly-header mb-3">
      <div class="d-flex flex-wrap align-items-center gap-3 justify-content-between">
        <div>
          <div class="d-flex align-items-center gap-2 mb-1">
            <h5 class="mb-0">${cfg.title}</h5>
            ${cfg.badge || ''}
          </div>
          <p class="text-muted mb-0">${cfg.subtitle}</p>
        </div>
      </div>
    </div>`;
            getPracticeHeaderMarkup._cache[key] = markup;
            return markup;
        }

        async function renderResources(items) {
            console.log('[Resources Debug] renderResources called', {
                itemsCount: items ? items.length : 0,
                grid: grid
            });
            if (!grid) {
                console.error('[Resources Debug] grid is missing in renderResources!');
                return;
            }
            if (!Array.isArray(items)) items = [];
            lastResourceItems = items;
            window.lastResourceItems = items;
            window.__resourcesLast.resources = Array.isArray(items) ? items.slice() : [];

            const isListMode = document
                .getElementById('resourcesContainer')
                ?.classList.contains('list-view');

            const typeCounts = ensureTypeCountCache();

            let currentType = (state?.type || '').toLowerCase();
            if (!currentType) {
                try {
                    currentType = (localStorage.getItem('resources.type') || 'all').toLowerCase();
                } catch (_) {}
            }

            const currentScope = window.__resourcesScope || 'all';
            const includePractice = currentScope === 'all' && currentType === 'practice';
            const practiceItems = includePractice ? await getPracticeItemsForGrid() : [];
            lastPracticeItems = includePractice ? practiceItems : [];
            window.__resourcesLast.practice = includePractice
                ? Array.isArray(practiceItems)
                    ? practiceItems.slice()
                    : []
                : [];

            const countByType = items.reduce(
                (acc, res) => {
                    const type = (res?.type || '').toLowerCase();
                    if (type === 'pdf') acc.pdf += 1;
                    else if (type === 'video') acc.video += 1;
                    return acc;
                },
                { pdf: 0, video: 0 }
            );
            const practiceCountForTab = includePractice
                ? Array.isArray(practiceItems)
                    ? practiceItems.length
                    : 0
                : 0;
            const activeAllCount = (() => {
                if (currentType === 'pdf') return countByType.pdf;
                if (currentType === 'video') return countByType.video;
                if (currentType === 'practice') return practiceCountForTab;
                return items.length || 0;
            })();

            window.__resourcesActiveTypeCounts = {
                all: activeAllCount,
                pdf: countByType.pdf,
                video: countByType.video,
                practice: practiceCountForTab,
                scope: currentScope,
                recordedAt: Date.now()
            };

            window.__resourcesTypeCounts = typeCounts;

            let allItems = items;
            if (includePractice && currentType === 'practice') {
                allItems = practiceItems;
            }

            // Enforce type order in All tab (PDF first, then VIDEO); practice items are hidden in 'All'
            if (
                (currentType || 'all') === 'all' &&
                Array.isArray(allItems) &&
                allItems.length > 1
            ) {
                const order = { pdf: 0, video: 1 };
                allItems = allItems.slice().sort((a, b) => {
                    const ta = String(a?.type || '').toLowerCase();
                    const tb = String(b?.type || '').toLowerCase();
                    const oa = order.hasOwnProperty(ta) ? order[ta] : 99;
                    const ob = order.hasOwnProperty(tb) ? order[tb] : 99;
                    if (oa !== ob) return oa - ob;
                    const da = a?.created_at ? new Date(a.created_at).getTime() : 0;
                    const db = b?.created_at ? new Date(b.created_at).getTime() : 0;
                    return db - da;
                });
            }

            if (allItems.length === 0) {
                grid.innerHTML = '';

                let shouldShowEmpty = true;
                if (currentType === 'practice') {
                    shouldShowEmpty = false;
                } else {
                    // Check if practice results are visible in the secondary container (for 'All' tab)
                    const practiceResultsMain = document.getElementById(
                        'practiceCategoryResultsMain'
                    );
                    // Check for content in practiceResultsMain (children or innerHTML content)
                    const hasPracticeContent =
                        practiceResultsMain &&
                        !practiceResultsMain.classList.contains('d-none') &&
                        (practiceResultsMain.children.length > 0 ||
                            practiceResultsMain.textContent.trim().length > 0);

                    if (hasPracticeContent) {
                        shouldShowEmpty = false;
                    }
                }

                if (emptyState) {
                    if (shouldShowEmpty) {
                        emptyState.classList.remove('d-none');
                    } else {
                        emptyState.classList.add('d-none');
                    }
                }
                return;
            }
            if (emptyState) emptyState.classList.add('d-none');

            try {
                console.debug(
                    '[Resources] Rendering items:',
                    allItems.length,
                    '(',
                    items.length,
                    'resources +',
                    practiceItems.length,
                    'practice sets; type=',
                    currentType,
                    ')'
                );
            } catch (_) {}

            let html = '';
            const practiceHeaderRequired = false;
            if (practiceHeaderRequired) {
                html += getPracticeHeaderMarkup(currentType);
            }

            const resourceCategoryMap = window.__resourceCategoryMap || {};

            const createResourceCard = (it) => {
                if (it.type === 'practice') {
                    if (typeof window.renderPracticeSetCard === 'function') {
                        return window.renderPracticeSetCard(it);
                    }
                    return '';
                }

                const id = it.id;
                const type = it.type;
                const icon =
                    type === 'pdf' ? 'fa-file-pdf' : type === 'video' ? 'fa-video' : 'fa-file';
                const color =
                    type === 'pdf' ? 'primary' : type === 'video' ? 'danger' : 'secondary';
                const size = humanFileSize(parseInt(it.size_bytes || 0, 10));
                const dur = humanDuration(parseInt(it.duration_seconds || 0, 10));
                const created = parseDate(it.created_at);
                const updatedText = created
                    ? `${formatDate(created)} • ${formatTime(created)}`
                    : '';
                const typeBadgeHtml = (() => {
                    const cls = 'badge bg-warning-subtle border text-warning text-uppercase small';
                    const label = (type || 'resource').toString().toUpperCase();
                    return `<span class="${cls}">${label}</span>`;
                })();
                const durOrSize = type === 'video' ? (dur ? `${dur}` : '') : size ? `${size}` : '';
                const titleEsc = (it.title || '').replace(/"/g, '&quot;');
                const thumb = it.thumbnail_path ? String(it.thumbnail_path) : '';
                const hasThumb = !!(thumb && thumb.trim());
                const visualChip = `<div class="rounded bg-${color}-subtle text-${color} d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="fas ${icon}"></i></div>`;
                const thumbHtml = hasThumb
                    ? `<div class="resource-thumb mb-2"><img src="${thumb}" alt="Thumbnail for ${titleEsc}" loading="lazy"/></div>`
                    : '';
                const categoryName = (it.category_name || it.category || '').toString();
                const categoryLabel = categoryName.trim() ? categoryName : 'Uncategorized';
                const categoryBadgeHtml =
                    categoryLabel === 'Uncategorized'
                        ? ''
                        : `<span class="badge bg-secondary-subtle border text-secondary"><i class="fas fa-tag me-1"></i>${categoryLabel}</span>`;
                const fileName = (it.file_name || it.filename || '').toString();
                const fileExt = (
                    it.file_ext || (fileName.includes('.') ? fileName.split('.').pop() : '')
                )
                    .toString()
                    .toUpperCase();
                const views = parseInt(it.views || it.view_count || 0, 10);
                const downloads = parseInt(it.downloads || it.download_count || 0, 10);
                const streams = parseInt(it.streams || it.stream_count || 0, 10);
                const ownerName = (it.owner_name || it.teacher_name || it.author || '').toString();
                const course = (it.course_name || it.course || it.course_code || '').toString();
                const isSaved = !!(it.saved || it.is_saved || it.bookmarked);
                const srvProgress = Number(it.progress) || 0;
                const progress = Math.max(0, Math.min(100, srvProgress));
                const lastWatchedText = it.last_watched
                    ? new Date(it.last_watched).toLocaleDateString()
                    : '';

                let progressCircleHtml = '';
                if (type === 'video') {
                    const r = 14;
                    const c = 2 * Math.PI * r;
                    const offset = c - (progress / 100) * c;
                    progressCircleHtml = `
                        <div class="progress-circle video ms-auto" style="width:36px;height:36px;" title="${Math.round(progress)}% watched">
                            <svg width="36" height="36" viewBox="0 0 36 36">
                                <circle class="bg" cx="18" cy="18" r="${r}"></circle>
                                <circle class="progress" cx="18" cy="18" r="${r}" style="stroke-dasharray: ${c}; stroke-dashoffset: ${offset};"></circle>
                            </svg>
                            <div class="text">${Math.round(progress)}%</div>
                        </div>`;
                }
                const primaryIcon = type === 'video' ? 'fa-play' : 'fa-book-open';
                const primaryLabel = type === 'video' ? 'Watch' : 'Open';

                const sectionLabel = (function () {
                    const directSubject = it.subject || it.course_name || it.course;
                    if (directSubject && directSubject.trim()) return directSubject;
                    const direct = formatSectionLabel(it.section_name, it.section_code);
                    if (direct && direct.trim()) return direct;
                    try {
                        const sec =
                            sectionCache &&
                            Array.isArray(sectionCache.items) &&
                            sectionCache.items.length
                                ? sectionCache.items[0]
                                : null;
                        if (sec) {
                            if (sec.subject && sec.subject.trim()) return sec.subject;
                            const lbl = formatSectionLabel(sec.name, sec.code);
                            if (lbl && lbl.trim()) return lbl;
                        }
                    } catch (_) {}
                    return '';
                })();
                const sectionBadgeHtml = sectionLabel
                    ? `<span class="badge bg-light text-dark border resource-section-badge"><i class="fas fa-users me-1"></i>${escapeHtml(sectionLabel)}</span>`
                    : '';
                const facultyName = (function () {
                    const f = (
                        it.faculty_name ||
                        ownerName ||
                        it.uploader_name ||
                        it.created_by_name ||
                        ''
                    )
                        .toString()
                        .trim();
                    if (f) return f;
                    try {
                        const prof =
                            window.__studentProfile && window.__studentProfile.adviser_name
                                ? window.__studentProfile.adviser_name
                                : '';
                        return prof || '—';
                    } catch (_) {
                        return '—';
                    }
                })();
                const getDownloadBtn = (isList) => {
                    const allowDownload =
                        it.allow_download !== undefined
                            ? it.allow_download == 1 ||
                              it.allow_download === '1' ||
                              it.allow_download === true
                            : true;
                    const listClasses =
                        'btn btn-primary btn-sm border-start border-white border-opacity-25 d-flex align-items-center justify-content-center';
                    const listDisabledClasses =
                        'btn btn-secondary btn-sm disabled border-start border-white border-opacity-25 d-flex align-items-center justify-content-center';
                    const gridClasses =
                        'btn btn-primary btn-sm border-start border-white border-opacity-25 d-flex align-items-center justify-content-center';
                    const gridDisabledClasses =
                        'btn btn-secondary btn-sm disabled border-start border-white border-opacity-25 d-flex align-items-center justify-content-center';
                    const activeClass = isList ? listClasses : gridClasses;
                    const disabledClass = isList ? listDisabledClasses : gridDisabledClasses;

                    if (!allowDownload) {
                        return `<button type="button" class="${disabledClass}" disabled aria-label="Download" aria-disabled="true" data-bs-toggle="tooltip" title="Download disabled by faculty"><i class="fas fa-download" aria-hidden="true"></i></button>`;
                    }
                    if (type === 'pdf' || type === 'video') {
                        return `<a href="/NewFolder/student/backend/api/stream.php?id=${id}&download=1" class="${activeClass}" rel="noopener" download data-download-card title="Download" aria-label="Download"><i class="fas fa-download" aria-hidden="true"></i></a>`;
                    }
                    if (it && it.download_url) {
                        return `<a href="${it.download_url}" class="${activeClass}" rel="noopener" download data-download-card title="Download" aria-label="Download"><i class="fas fa-download" aria-hidden="true"></i></a>`;
                    }
                    return `<button type="button" class="${disabledClass}" disabled aria-label="Download" aria-disabled="true" data-bs-toggle="tooltip" title="Download not permitted"><i class="fas fa-download" aria-hidden="true"></i></button>`;
                };
                const downloadButtonHtml = getDownloadBtn(false);
                const downloadButtonListHtml = getDownloadBtn(true);

                if (isListMode) {
                    return `
        <div class="col-12 resource-item" data-id="${id}" data-title="${(it.title || '').replace(/"/g, '&quot;')}" data-type="${type}" data-faculty="${escapeHtml(facultyName || '')}" data-section="${escapeHtml(sectionLabel || '')}" data-category="${escapeHtml(categoryLabel || '')}">
          <div class="card mb-2 shadow-sm resource-card">
            <div class="card-body d-flex align-items-center gap-3 p-3">
              <div class="flex-shrink-0">
                ${hasThumb ? `<img src="${thumb}" alt="Thumbnail" class="rounded border" style="width:64px;height:64px;object-fit:cover;">` : visualChip}
              </div>
              <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <div class="fw-bold text-truncate resource-title" style="font-size:1.1rem;">${it.title || 'Untitled'}</div>
                  ${typeBadgeHtml}
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 small text-muted mb-1">
                  <span class="text-truncate"><i class="fas fa-user-tie me-1"></i>${escapeHtml(facultyName)}</span>
                  <span class="text-truncate"><i class="fas fa-graduation-cap me-1"></i>${escapeHtml(sectionLabel) || 'No Subject'}</span>
                  ${durOrSize ? `<span class="badge bg-light text-dark border">${durOrSize}</span>` : ''}
                </div>
                <div class="d-flex flex-wrap gap-1">
                  ${categoryBadgeHtml}
                  ${sectionBadgeHtml}
                  ${progressCircleHtml}
                </div>
              </div>
              <div class="d-flex align-items-center flex-shrink-0">
                <div class="btn-group" role="group">
                  <button type="button" class="btn btn-primary btn-sm resource-main-action open-btn">
                    <i class="fas ${primaryIcon} me-1"></i>${primaryLabel}
                  </button>
                  ${downloadButtonListHtml || ''}
                  <button class="btn btn-primary btn-sm border-start border-white border-opacity-25" type="button" data-show-details="${id}" title="Details"><i class="fas fa-info-circle"></i></button>
                </div>
              </div>
            </div>
          </div>
        </div>`;
                }

                const headerClass =
                    type === 'pdf'
                        ? 'bg-primary text-white'
                        : type === 'video'
                          ? 'bg-danger text-white'
                          : 'bg-secondary text-white';

                return `
      <div class="col-md-3 col-sm-6 resource-item" data-id="${id}" data-title="${(it.title || '').replace(/"/g, '&quot;')}" data-type="${type}" data-faculty="${escapeHtml(facultyName || '')}" data-section="${escapeHtml(sectionLabel || '')}" data-category="${escapeHtml(categoryLabel || '')}">
        <div class="exam-card resource-card h-100 shadow-sm border-0">
          <div class="exam-card__header d-flex justify-content-center align-items-center px-3 py-2 ${headerClass} position-relative" style="border-top-left-radius:0.5rem;border-top-right-radius:0.5rem;">
            <div class="d-flex align-items-center justify-content-center gap-2 overflow-hidden w-100">
              <div class="rounded-circle bg-white bg-opacity-25 d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;">
                <i class="fas ${icon} text-white"></i>
              </div>
              <div class="exam-card__title resource-title text-white text-truncate fw-semibold" title="${(it.title || 'Untitled').replace(/"/g, '&quot;')}">${it.title || 'Untitled'}</div>
            </div>
          </div>
          <div class="exam-card__body rc-body card-body d-flex flex-column p-3">
            ${hasThumb ? `<div class="resource-thumb mb-3 rounded overflow-hidden border" style="height:140px;">${thumbHtml.replace('resource-thumb mb-2', '').replace('</div>', '')}<div class="thumb-progress"><span style="width:${progress}%;"></span></div></div>` : ''}
            
            <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
              ${typeBadgeHtml}
              ${categoryBadgeHtml}
              ${durOrSize ? `<span class="badge bg-light text-dark border">${durOrSize}</span>` : ''}
              ${progressCircleHtml}
            </div>

            <div class="mb-3 small text-muted flex-grow-1">
               <div class="d-flex align-items-center gap-2 mb-1"><i class="fas fa-user-tie fa-fw text-secondary"></i> <span class="text-truncate">${escapeHtml(facultyName)}</span></div>
               <div class="d-flex align-items-center gap-2 mb-1"><i class="fas fa-graduation-cap fa-fw text-secondary"></i> <span class="text-truncate">${escapeHtml(sectionLabel) || 'No Subject'}</span></div>
               <div class="d-flex align-items-center gap-2 mb-1"><i class="far fa-clock fa-fw text-secondary"></i> <span>${updatedText || '—'}</span></div>
               ${type === 'video' && progress > 0 ? `<div class="d-flex flex-column gap-1 mt-2 p-2 bg-primary-subtle rounded border border-primary-subtle"><div class="d-flex align-items-center gap-2 text-primary fw-medium small"><i class="fas fa-chart-pie fa-fw"></i> <span>${Math.round(progress)}% complete</span></div>${lastWatchedText ? `<div class="d-flex align-items-center gap-2 text-primary small" title="Last watched on ${lastWatchedText}"><i class="fas fa-history fa-fw"></i> <span class="text-truncate">Last watched: ${lastWatchedText}</span></div>` : ''}</div>` : ''}
            </div>

            <div class="d-flex align-items-center gap-2 rc-footer mt-auto pt-3 border-top">
              <div class="btn-group w-100" role="group">
                <button type="button" class="btn btn-primary resource-main-action open-btn flex-grow-1"><i class="fas ${primaryIcon} me-1"></i><span>${primaryLabel}</span></button>
                ${downloadButtonHtml || ''}
                <button type="button" class="btn btn-primary btn-sm border-start border-white border-opacity-25" data-show-details="${id}" title="Details"><i class="fas fa-info-circle"></i></button>
              </div>
            </div>
          </div>
        </div>
      </div>`;
            };

            if ((currentType === 'all' || !currentType) && !isListMode && allItems.length > 0) {
                const pdfs = allItems.filter((r) => (r.type || '').toLowerCase() === 'pdf');
                const videos = allItems.filter((r) => (r.type || '').toLowerCase() === 'video');
                const others = allItems.filter((r) => {
                    const t = (r.type || '').toLowerCase();
                    return t !== 'pdf' && t !== 'video' && t !== 'practice';
                });

                if (pdfs.length > 0) {
                    html += `<div class="col-12"><h6 class="text-secondary fw-bold border-bottom pb-2 mb-2 mt-3"><i class="fas fa-file-pdf me-2 text-primary"></i>PDF Documents</h6></div>`;
                    html += pdfs.map(createResourceCard).join('');
                }
                if (videos.length > 0) {
                    html += `<div class="col-12"><h6 class="text-secondary fw-bold border-bottom pb-2 mb-2 mt-4"><i class="fas fa-video me-2 text-danger"></i>Video Lectures</h6></div>`;
                    html += videos.map(createResourceCard).join('');
                }
                if (others.length > 0) {
                    html += others.map(createResourceCard).join('');
                }
                if (pdfs.length === 0 && videos.length === 0 && others.length === 0) {
                    html += allItems.map(createResourceCard).join('');
                }
            } else {
                html += allItems.map(createResourceCard).join('');
            }

            grid.innerHTML = html;

            if (practiceHeaderRequired) {
                const normalizedType = currentType.replace(/[^a-z0-9_-]/gi, '');
                const searchEl = grid.querySelector(`#practiceGridSearch_${normalizedType}`);
                const sortEl = grid.querySelector(`#practiceGridSort_${normalizedType}`);
                if (searchEl) {
                    searchEl.value = window.practiceState?.searchQuery || '';
                    searchEl.addEventListener(
                        'input',
                        debounce(() => {
                            if (!window.practiceState) return;
                            window.practiceState.searchQuery = searchEl.value;
                            loadResources();
                        }, 300)
                    );
                }
                if (sortEl) {
                    sortEl.value = window.practiceState?.sortBy || 'recent';
                    sortEl.addEventListener('change', () => {
                        if (!window.practiceState) return;
                        window.practiceState.sortBy = sortEl.value;
                        loadResources();
                    });
                }
            }

            try {
                if (window.bootstrap && bootstrap.Tooltip) {
                    grid.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                        try {
                            bootstrap.Tooltip.getOrCreateInstance(el);
                        } catch (_) {}
                    });
                }
            } catch (_) {}

            try {
                updateFilterChipCounts();
            } catch (_) {}
        }

        grid?.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-saved-toggle-card]');
            if (!btn) return;
            e.preventDefault();
            const rid = parseInt(btn.getAttribute('data-id') || '0', 10);
            if (!rid) return;
            const pressed = btn.getAttribute('aria-pressed') === 'true';
            btn.disabled = true;
            try {
                if (!pressed) {
                    const res = await fetch('/NewFolder/student/backend/api/resource_saves.php', {
                        method: 'POST',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ resource_id: rid })
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || data.success === false)
                        throw new Error((data && data.message) || `Failed to save (${res.status})`);
                } else {
                    const res = await fetch(
                        `/NewFolder/student/backend/api/resource_saves.php?resource_id=${encodeURIComponent(rid)}`,
                        { method: 'DELETE', credentials: 'include' }
                    );
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || data.success === false)
                        throw new Error(
                            (data && data.message) || `Failed to unsave (${res.status})`
                        );
                }
                // Refresh list to update badges and counts
                await loadResources();
            } catch (err) {
                if (window.Swal)
                    Swal.fire({
                        icon: 'error',
                        title: 'Save failed',
                        text: String((err && err.message) || err)
                    });
            } finally {
                btn.disabled = false;
            }
        });

        // Handle details button clicks
        grid?.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-show-details]');
            if (!btn) return;
            e.preventDefault();
            const rid = parseInt(btn.getAttribute('data-show-details') || '0', 10);
            if (!rid) return;
            try {
                let details = null;
                try {
                    const res = await fetch(
                        `/NewFolder/student/backend/api/resource.php?id=${encodeURIComponent(rid)}`,
                        { credentials: 'include', cache: 'no-store' }
                    );
                    const data = await res.json().catch(() => null);
                    if (res.ok && data && data.success && data.item) details = data.item;
                } catch (_) {}
                const all = Array.isArray(window.__lastResourceItems)
                    ? window.__lastResourceItems
                    : [];
                const item = details || all.find((it) => Number(it.id) === rid) || {};
                const type = (item.type || '').toString().toUpperCase();
                const mime = (item.mime_type || '').toString();
                const sizeBytes = Number(item.size_bytes || item.file_size || 0);
                const sizeHuman =
                    sizeBytes > 0
                        ? sizeBytes >= 1048576
                            ? `${(sizeBytes / 1048576).toFixed(1)} MB`
                            : `${(sizeBytes / 1024).toFixed(1)} KB`
                        : item.size || '—';
                const catMap = window.__resourceCategoryMap || {};
                const catName =
                    catMap[String(rid)] || item.category_name || item.category || 'Uncategorized';
                const faculty = (function () {
                    const f =
                        item.faculty_name ||
                        item.owner_name ||
                        item.author ||
                        item.uploader_name ||
                        item.created_by_name;
                    if (f) return f;
                    const ds = btn.closest('.resource-item')?.dataset.faculty || '';
                    if (ds) return ds;
                    try {
                        return window.__studentProfile && window.__studentProfile.adviser_name
                            ? window.__studentProfile.adviser_name
                            : '—';
                    } catch (_) {
                        return '—';
                    }
                })();
                const section = (function () {
                    if (item.section_name && item.section_code)
                        return `${item.section_name} (${item.section_code})`;
                    const alt = item.section_name || item.section_code;
                    if (alt) return alt;
                    const ds = btn.closest('.resource-item')?.dataset.section || '';
                    if (ds) return ds;
                    try {
                        const sec =
                            sectionCache &&
                            Array.isArray(sectionCache.items) &&
                            sectionCache.items.length
                                ? sectionCache.items[0]
                                : null;
                        if (sec) return formatSectionLabel(sec.name, sec.code) || '—';
                    } catch (_) {}
                    return '—';
                })();
                const created = item.created_at || item.updated_at || '';
                const title =
                    item.title ||
                    btn.closest('.resource-item')?.dataset.title ||
                    'Resource Details';
                // Download button logic
                const allowDownload =
                    item.allow_download !== undefined
                        ? item.allow_download == 1 ||
                          item.allow_download === '1' ||
                          item.allow_download === true
                        : true;

                let downloadBtn = '';
                const typeLower = type.toLowerCase();

                if (!allowDownload) {
                    downloadBtn = `<button class="btn btn-secondary disabled" disabled><i class="fas fa-download me-1"></i> Download Disabled</button>`;
                } else if (typeLower === 'pdf' || typeLower === 'video') {
                    downloadBtn = `<a href="/NewFolder/student/backend/api/stream.php?id=${rid}&download=1" class="btn btn-primary" download><i class="fas fa-download me-1"></i> Download</a>`;
                } else if (item.download_url) {
                    downloadBtn = `<a href="${item.download_url}" class="btn btn-primary" download><i class="fas fa-download me-1"></i> Download</a>`;
                } else {
                    downloadBtn = `<button class="btn btn-secondary disabled" disabled><i class="fas fa-download me-1"></i> Download Unavailable</button>`;
                }

                const html = `
        <div class="text-start">
          <div class="mb-2"><strong>Title:</strong> ${escapeHtml(title)}</div>
          <div class="mb-2"><strong>Faculty:</strong> ${escapeHtml(faculty)}</div>
          <div class="mb-2"><strong>Section:</strong> ${escapeHtml(section)}</div>
          <div class="mb-2"><strong>Type:</strong> ${escapeHtml(type)}${mime ? ` <span class="text-muted">(${escapeHtml(mime)})</span>` : ''}</div>
          <div class="mb-2"><strong>Size:</strong> ${escapeHtml(sizeHuman)}</div>
          ${created ? `<div class="mb-2"><strong>Uploaded:</strong> ${escapeHtml(created)}</div>` : ''}
          <div class="mt-4 d-flex justify-content-center gap-2">
            ${downloadBtn}
            <button type="button" class="btn btn-success" onclick="Swal.close()">OK</button>
          </div>
        </div>`;
                if (window.Swal)
                    await Swal.fire({
                        title: 'Resource Details',
                        html,
                        showConfirmButton: false,
                        confirmButtonColor: '#198754'
                    });
            } catch (err) {
                if (window.Swal)
                    Swal.fire({
                        icon: 'error',
                        title: 'Unable to show details',
                        text: String((err && err.message) || err)
                    });
            }
        });

        function setupPaginationInto(pagerEl, total, page, perPage, totalPages) {
            if (!pagerEl) return;
            const li = [];
            const add = (disabled, active, label, targetPage) => {
                const cls = ['page-item', disabled ? 'disabled' : '', active ? 'active' : '']
                    .filter(Boolean)
                    .join(' ');
                const href = disabled ? '#' : `#page-${targetPage}`;
                li.push(
                    `<li class="${cls}"><a class="page-link" href="${href}" data-page="${targetPage}">${label}</a></li>`
                );
            };
            add(page <= 1, false, 'Prev', Math.max(1, page - 1));
            const maxBtns = 7;
            totalPages = Math.max(1, parseInt(totalPages || 1, 10));
            if (totalPages <= maxBtns) {
                for (let p = 1; p <= totalPages; p++) add(false, p === page, String(p), p);
            } else {
                const pages = new Set([1, 2, page - 1, page, page + 1, totalPages - 1, totalPages]);
                const sorted = Array.from(pages)
                    .filter((p) => p >= 1 && p <= totalPages)
                    .sort((a, b) => a - b);
                let prev = 0;
                sorted.forEach((p) => {
                    if (prev && p - prev > 1)
                        li.push(
                            '<li class="page-item disabled"><span class="page-link">…</span></li>'
                        );
                    add(false, p === page, String(p), p);
                    prev = p;
                });
            }
            add(page >= totalPages, false, 'Next', Math.min(totalPages, page + 1));
            pagerEl.innerHTML = li.join('');
        }

        function renderPaginationPages(containerId, totalPages, currentPage, isPractice = false) {
            const container = document.getElementById(containerId);
            if (!container) return;
            container.innerHTML = '';

            // Only show current page number as requested
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pagination-page active';
            btn.textContent = currentPage;
            container.appendChild(btn);
        }

        function setupPagination(total, page, perPage, totalPages) {
            const firstBtn = document.getElementById('resourcesFirstBtn');
            const prevBtn = document.getElementById('resourcesPrevBtn');
            const nextBtn = document.getElementById('resourcesNextBtn');
            const lastBtn = document.getElementById('resourcesLastBtn');
            const rangeEl = document.getElementById('resourcesRangeLabel');
            const perSel = document.getElementById('perPageSelect');

            if (perSel) {
                try {
                    perSel.value = String(perPage);
                } catch (_) {}
                perSel.onchange = () => {
                    const v = parseInt(perSel.value || '12', 10);
                    if (!isNaN(v) && v !== state.perPage) {
                        state.perPage = v;
                        state.page = 1;
                        try {
                            localStorage.setItem(LS_KEYS.perPage, String(v));
                        } catch (_) {}
                        loadResources();
                    }
                };
            }

            totalPages = Math.max(1, parseInt(totalPages || 1, 10));
            const safePage = Math.min(Math.max(1, page), totalPages);
            const start = total === 0 ? 0 : (safePage - 1) * perPage + 1;
            const end = Math.min(total, safePage * perPage);

            if (rangeEl) rangeEl.textContent = `${start} - ${end} of ${total}`;

            const updateBtn = (btn, isDisabled, onClick) => {
                if (btn) {
                    btn.disabled = isDisabled;
                    btn.onclick = onClick;
                }
            };

            updateBtn(firstBtn, safePage <= 1, () => {
                if (state.page > 1) {
                    state.page = 1;
                    loadResources();
                }
            });
            updateBtn(prevBtn, safePage <= 1, () => {
                if (state.page > 1) {
                    state.page -= 1;
                    loadResources();
                }
            });
            updateBtn(nextBtn, safePage >= totalPages, () => {
                if (state.page < totalPages) {
                    state.page += 1;
                    loadResources();
                }
            });
            updateBtn(lastBtn, safePage >= totalPages, () => {
                if (state.page < totalPages) {
                    state.page = totalPages;
                    loadResources();
                }
            });

            renderPaginationPages('resourcesPaginationPages', totalPages, safePage, false);
        }

        function setupPracticePagination(total, page, perPage, totalPages) {
            const firstBtn = document.getElementById('practiceFirstBtn');
            const prevBtn = document.getElementById('practicePrevBtn');
            const nextBtn = document.getElementById('practiceNextBtn');
            const lastBtn = document.getElementById('practiceLastBtn');
            const rangeEl = document.getElementById('practicePageInfo');
            const perSel = document.getElementById('practicePerPageSelect');

            if (perSel) {
                // Bind change event only once if possible, or re-bind safely
                perSel.value = String(perPage);
                perSel.onchange = () => {
                    const v = parseInt(perSel.value || '12', 10);
                    if (window.practiceState && v !== window.practiceState.itemsPerPage) {
                        window.practiceState.itemsPerPage = v;
                        if (typeof window.loadPracticeSets === 'function') {
                            window.loadPracticeSets(1);
                        }
                    }
                };
            }

            totalPages = Math.max(1, parseInt(totalPages || 1, 10));
            const safePage = Math.min(Math.max(1, page), totalPages);
            const start = total === 0 ? 0 : (safePage - 1) * perPage + 1;
            const end = Math.min(total, safePage * perPage);

            if (rangeEl) rangeEl.textContent = `${start} - ${end} of ${total}`;

            const updateBtn = (btn, isDisabled, onClick) => {
                if (btn) {
                    btn.disabled = isDisabled;
                    btn.onclick = onClick;
                }
            };

            const goPage = (p) => {
                if (typeof window.loadPracticeSets === 'function') {
                    window.loadPracticeSets(p);
                }
            };

            updateBtn(firstBtn, safePage <= 1, () => goPage(1));
            updateBtn(prevBtn, safePage <= 1, () => goPage(safePage - 1));
            updateBtn(nextBtn, safePage >= totalPages, () => goPage(safePage + 1));
            updateBtn(lastBtn, safePage >= totalPages, () => goPage(totalPages));

            renderPaginationPages('practicePaginationPages', totalPages, safePage, true);
        }
        // Expose for external use (e.g. by practice logic)
        window.setupPracticePagination = setupPracticePagination;

        async function loadResources() {
            window.debugLog('loadResources called', { state });
            try {
                // Fetch per-user category overrides map
                try {
                    const resCatMapRes = await fetch(
                        '/NewFolder/student/backend/api/resources.php?map=resource_categories',
                        { credentials: 'include', cache: 'no-store' }
                    );
                    const resCatMapData = await resCatMapRes.json().catch(() => null);
                    if (resCatMapRes.ok && resCatMapData && resCatMapData.success) {
                        window.__resourceCategoryMap = resCatMapData.map || {};
                        if (typeof window.saveResMap === 'function') {
                            try {
                                window.saveResMap(window.__resourceCategoryMap);
                            } catch (_) {}
                        } else {
                            try {
                                localStorage.setItem(
                                    'resource.category.map.v1',
                                    JSON.stringify(window.__resourceCategoryMap)
                                );
                            } catch (_) {}
                        }
                        if (typeof window.updateUserCategoryBadges === 'function') {
                            try {
                                window.updateUserCategoryBadges();
                            } catch (_) {}
                        }
                    }
                } catch (_) {}

                // Pre-fetch database categories for practice set validation
                try {
                    await fetchAndCacheDatabaseCategories();
                } catch (_) {}
                // Map sort already normalized in state
                // Ensure DOM-selected category 'All' does not accidentally filter
                try {
                    const listEl = document.getElementById('categoriesList');
                    const activeEl = listEl
                        ? listEl.querySelector('.list-group-item.active')
                        : null;
                    const activeName = activeEl
                        ? (activeEl.getAttribute('data-name') || activeEl.textContent || '')
                              .trim()
                              .toLowerCase()
                        : '';
                    if (activeName === 'all') {
                        state.categoryId = 0;
                        state.categoryName = 'All Resources';
                        saveLS(LS_KEYS.categoryId, '0');
                    }
                } catch (_) {}

                const params = {
                    q: state.q || '',
                    page: state.page,
                    per_page: state.perPage,
                    sort: state.sort
                };
                // Apply type only for supported values
                if (state.type === 'pdf' || state.type === 'video') params.type = state.type;

                if (grid)
                    grid.innerHTML =
                        '<div class="text-center text-muted py-4 w-100">Loading…</div>';

                // Hide empty state immediately when loading starts to avoid "Loading..." + "No resources found"
                const emptyState = document.getElementById('emptyState');
                if (emptyState) emptyState.classList.add('d-none');

                // Toggle Saved help visibility
                if (savedOrderHelp)
                    savedOrderHelp.classList.toggle('d-none', state.scope !== 'saved');
                // Include scope for non-saved queries
                let data;
                try {
                    console.debug('[Resources] Scope:', state.scope);
                } catch (_) {}
                if (state.scope === 'saved') {
                    // Saved list comes from a separate API
                    const savedParams = { page: state.page, per_page: state.perPage };
                    data = await fetchSavedResources(savedParams);
                } else {
                    params.scope = state.scope || 'all';
                    if (state.sectionId > 0) {
                        params.section_id = state.sectionId;
                    }
                    window.debugLog('fetching with params', params);
                    data = await fetchResources(params);
                }
                try {
                    console.debug(
                        '[Resources] Fetch success. Total items:',
                        (data && data.total) || 0
                    );
                } catch (_) {}
                let items = Array.isArray(data.items) ? data.items.slice() : [];

                // Filter out practice sets if we are in 'all' (Modules) view
                // The user wants 'Modules' view to show ONLY PDF/Video resources.
                if (!state.type || state.type === 'all') {
                    items = items.filter((item) => item.type !== 'practice');
                }

                if (
                    !window.__resourceCategoryMap ||
                    typeof window.__resourceCategoryMap !== 'object'
                ) {
                    window.__resourceCategoryMap = {};
                }
                const mergedMap = { ...window.__resourceCategoryMap };
                const normalizeCategoryName = (val) => {
                    const str = val == null ? '' : String(val).trim();
                    return str === '' ? 'Uncategorized' : str;
                };
                const normalizeKey = (val) => normalizeCategoryName(val).toLowerCase();
                const validNames = (() => {
                    const set = new Set();
                    if (window.__resourcesValidCategories instanceof Set) {
                        window.__resourcesValidCategories.forEach((name) =>
                            set.add(String(name).toLowerCase())
                        );
                    }
                    try {
                        const rawCats = localStorage.getItem('practice.categories.v1');
                        if (rawCats) {
                            const parsed = JSON.parse(rawCats);
                            if (Array.isArray(parsed)) {
                                parsed.forEach((name) => {
                                    const key = normalizeKey(name);
                                    if (key && key !== 'all') set.add(key);
                                });
                            }
                        }
                    } catch (_) {}
                    set.add('uncategorized');
                    return set;
                })();
                const invalidFixes = new Set();

                items.forEach((item) => {
                    if (!item || item.type === 'practice') return;
                    const rid = item.id != null ? String(item.id) : '';
                    if (!rid) return;
                    if (!mergedMap[rid] || mergedMap[rid].trim() === '') {
                        const fromServer =
                            item.category_override || item.category_name || item.category;
                        mergedMap[rid] = normalizeCategoryName(fromServer);
                    }
                    const currentKey = normalizeKey(mergedMap[rid]);
                    if (!validNames.has(currentKey)) {
                        mergedMap[rid] = 'Uncategorized';
                        invalidFixes.add(rid);
                    }
                });

                window.__resourceCategoryMap = mergedMap;
                if (typeof window.saveResMap === 'function') {
                    try {
                        window.saveResMap(window.__resourceCategoryMap);
                    } catch (_) {}
                } else {
                    try {
                        localStorage.setItem(
                            'resource.category.map.v1',
                            JSON.stringify(window.__resourceCategoryMap)
                        );
                    } catch (_) {}
                }

                if (invalidFixes.size) {
                    try {
                        await Promise.allSettled(
                            Array.from(invalidFixes).map((rid) => {
                                return fetch(
                                    '/NewFolder/student/backend/api/resources.php?map=resource_categories',
                                    {
                                        method: 'POST',
                                        credentials: 'include',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({
                                            resource_id: Number(rid),
                                            category: 'Uncategorized'
                                        })
                                    }
                                );
                            })
                        );
                    } catch (_) {}
                }

                // Apply client-side category filter for resources tab
                const selectedNameKey = (() => {
                    const name = (state.categoryName || '').trim();
                    const n = name.toLowerCase();
                    if (!name || n === 'all' || n === 'all resources' || n === 'resources')
                        return '';
                    return normalizeKey(name);
                })();
                if (selectedNameKey) {
                    console.log('[Resources Debug] applying category filter:', selectedNameKey);
                    items = items.filter((item) => {
                        if (!item || item.type === 'practice') return false;
                        const rid = item.id != null ? String(item.id) : '';
                        const mapped =
                            mergedMap[rid] ||
                            item.category_override ||
                            item.category_name ||
                            item.category ||
                            '';
                        return normalizeKey(mapped) === selectedNameKey;
                    });
                }
                window.__lastResourceItems = items.slice();
                try {
                    window.__lastResourceItems = items.slice();
                } catch (_) {
                    window.__lastResourceItems = items;
                }
                await renderResources(items);

                // Update category counts based on current tab filter
                if (typeof updateCategoryCountsForCurrentTab === 'function') {
                    updateCategoryCountsForCurrentTab(items);
                }

                // Adjust total count to include practice sets for 'all' filter
                let adjustedTotal = data.total || 0;
                const currentType = (localStorage.getItem('resources.type') || 'all').toLowerCase();
                // Practice sets excluded from All count
                if (currentType === 'all' && window.practiceState && window.practiceState.sets) {
                    // adjustedTotal += window.practiceState.sets.length;
                }

                setupPagination(
                    adjustedTotal,
                    data.page || 1,
                    data.per_page || state.perPage,
                    data.total_pages || 1
                );

                if (typeof window.updateUserCategoryBadges === 'function') {
                    try {
                        window.updateUserCategoryBadges();
                    } catch (_) {}
                }
            } catch (err) {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Failed to load resources',
                        text: String((err && err.message) || err)
                    });
                }
                try {
                    console.error('[Resources] loadResources error:', err);
                } catch (_) {}
                applyFilters();
            }
        }

        // Register loadResources with ResourcesTabs so it can be called during tab switches
        if (window.ResourcesTabs && typeof window.ResourcesTabs.setLoadResources === 'function') {
            window.ResourcesTabs.setLoadResources(loadResources);
        }

        // Scope tabs handling (All / From Your Teachers / Saved)
        function setActiveScopeTab(scope) {
            if (!scopeTabs) return;
            const buttons = scopeTabs.querySelectorAll('button[data-scope]');
            buttons.forEach((btn) => {
                const sc = btn.getAttribute('data-scope');
                const isActive = sc === scope;
                btn.classList.toggle('active', isActive);
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            // Saved help visibility
            if (savedOrderHelp) savedOrderHelp.classList.toggle('d-none', scope !== 'saved');
            // Reposition ink bar under the active tab
            try {
                positionScopeInkbar();
            } catch (_) {}
        }

        scopeTabs?.addEventListener('click', async (e) => {
            const btn = e.target.closest('button[data-scope]');
            if (!btn) return;
            const sc = btn.getAttribute('data-scope');
            if (!sc || sc === state.scope) return;
            e.preventDefault();

            state.scope = sc;
            state.page = 1;
            window.__resourcesScope = sc;
            saveLS(LS_KEYS.scope, sc);
            try {
                localStorage.setItem('resources.lastScopeReload', String(Date.now()));
            } catch (_) {}

            // Default category to All on scope change and refresh current type
            state.categoryId = 0;
            state.categoryName = 'All Resources';
            saveLS(LS_KEYS.categoryId, '0');
            try {
                localStorage.setItem('practice.category.active', '');
            } catch (_) {}
            if (categoriesList) {
                const items = Array.from(categoriesList.querySelectorAll('.list-group-item'));
                items.forEach((el) => el.classList.remove('active'));
                const allEl = items.find(
                    (el) =>
                        (el.getAttribute('data-name') || el.textContent || '')
                            .trim()
                            .toLowerCase() === 'all'
                );
                if (allEl) allEl.classList.add('active');
            }
            setActiveScopeTab(sc);
            updateCategoryTitle();
            try {
                await ResourcesTabs.refresh(state.type || 'all', { forcePracticeReload: true });
            } catch (_) {}
            try {
                if (typeof loadResources === 'function') await loadResources();
            } catch (_) {}
        });

        scopeTabs?.addEventListener('keydown', (e) => {
            const btn = e.target.closest('button[data-scope]');
            if (!btn) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                btn.click();
            }
        });

        // React to tab-driven resource refreshes so the header tracks the active type
        ResourcesTabs.on('resources:shown', () => updateCategoryTitle());
        ResourcesTabs.on('practice:shown', () => updateCategoryTitle());

        // Initialize active state and ink bar for scope tabs on load
        setActiveScopeTab(state.scope);
        updateCategoryTitle();
        updateScopeCountBadges();
        try {
            positionScopeInkbar();
        } catch (_) {}

        // Debounced resize handler to reposition ink bar responsively
        let _inkbarResizeTimer = null;
        window.addEventListener('resize', () => {
            try {
                if (_inkbarResizeTimer) clearTimeout(_inkbarResizeTimer);
            } catch (_) {}
            _inkbarResizeTimer = setTimeout(() => {
                try {
                    positionScopeInkbar();
                } catch (_) {}
            }, 100);
        });

        // Category click handling
        categoriesList?.addEventListener('click', async (e) => {
            const a = e.target.closest('a.list-group-item');
            if (!a) return;
            e.preventDefault();
            const id = parseInt(a.getAttribute('data-id') || '0', 10);
            const name = a.getAttribute('data-name') || 'All';
            const currentType = (state.type || 'all').toLowerCase();
            // set active visual
            categoriesList
                .querySelectorAll('a.list-group-item')
                .forEach((el) => el.classList.remove('active'));
            a.classList.add('active');
            updateCategoryTitle();
            state.page = 1;
            if (currentType === 'practice') {
                // Practice tab: update practice-only category
                try {
                    localStorage.setItem('practice.category.active', name || '');
                } catch (_) {}
                ResourcesTabs.setPracticeCategory(name);
                try {
                    await ResourcesTabs.refresh('practice', { forcePracticeReload: true });
                } catch (_) {}
            } else {
                // Resources tabs: apply resource category filter
                state.categoryId = isNaN(id) ? 0 : id;
                state.categoryName = name || state.categoryName;
                saveLS(LS_KEYS.categoryId, String(state.categoryId));
                try {
                    if (typeof loadResources === 'function') await loadResources();
                } catch (_) {}
            }
        });

        // Helper: Initials generator for student
        function getStudentInitials(name) {
            if (!name) return '?';
            name = String(name).trim();
            if (name.includes(',')) {
                const parts = name.split(',');
                const last = parts[0].trim();
                const first = parts[1].trim();
                return (last.charAt(0) + (first.charAt(0) || '')).toUpperCase();
            }
            const parts = name.split(/\s+/);
            if (parts.length > 1) {
                return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
            }
            return name.charAt(0).toUpperCase();
        }

        // Viewer integration
        async function openResource(id, type, title) {
            try {
                try {
                    console.debug('[Resources] openResource', { id, type, title });
                } catch (_) {}
                const url = `/NewFolder/student/backend/api/resource.php?id=${encodeURIComponent(id)}`;
                const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data || data.success === false)
                    throw new Error(
                        (data && data.message) || `Failed to load resource (${res.status})`
                    );
                const item = data.item || {};
                try {
                    console.debug('[Resources] openResource fetched item', {
                        id: item.id,
                        type: item.type,
                        hasStreamUrl: !!item.stream_url
                    });
                } catch (_) {}
                if (item.type === 'pdf') {
                    openPdfModal(title, item);
                } else if (item.type === 'video') {
                    openVideoModal(title, item);
                } else {
                    if (window.Swal)
                        Swal.fire({
                            title: title || 'Resource',
                            text: 'Unsupported resource type.',
                            icon: 'info'
                        });
                }
            } catch (e) {
                if (window.Swal)
                    Swal.fire({
                        icon: 'error',
                        title: 'Unable to open',
                        text: String((e && e.message) || e)
                    });
                try {
                    console.error('[Resources] openResource error:', e);
                } catch (_) {}
            }
        }

        function openPdfModal(title, item) {
            const modalEl = document.getElementById('pdfViewerModal');
            if (!modalEl || !window.bootstrap) return;
            const t = modalEl.querySelector('.modal-title');
            if (t) t.textContent = title || 'PDF Viewer';

            // Inject scoped styles and layout once
            (function ensurePdfStyles() {
                if (modalEl._pdfStyles) return;
                const style = document.createElement('style');
                style.textContent = `
          /* PDF Modal immersive layout */
          /* Modal width modes */
          #pdfViewerModal .modal-dialog { width: auto; }
          #pdfViewerModal .modal-dialog.is-modal-normal { max-width: 70vw; }
          #pdfViewerModal .modal-dialog.is-modal-wide { max-width: 98vw; }
          #pdfViewerModal .modal-dialog.is-modal-full { margin: 0 !important; max-width: 100% !important; width: 100% !important; }
          /* Height: 90vh for windowed, 100vh for fullscreen */
          #pdfViewerModal .modal-dialog:not(.is-modal-full) .modal-content { height: 90vh; }
          #pdfViewerModal .modal-dialog.is-modal-full .modal-content { height: 100vh; }
          #pdfViewerModal .modal-content { display:flex; flex-direction:column; }
          #pdfViewerModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; background: #f3f5f7; display:flex; }
          /* Space between title and Saved area in the native modal header */
          #pdfViewerModal .modal-header { display:flex; align-items:center; gap:.75rem; }
          #pdfViewerModal .modal-header [data-modal-submenu] { margin-left:auto; display:flex; gap:.5rem; }
          #pdfViewerModal [data-pdf-header] { position: sticky; top: 0; z-index: 2; background: #fff; border-bottom: 1px solid rgba(0,0,0,.08); padding: .5rem .75rem; display:flex; align-items:center; justify-content:space-between; }
          #pdfViewerModal [data-pdf-controls] { display:flex; gap:.25rem; align-items:center; }
          #pdfViewerModal [data-pdf-controls] .btn { padding: .25rem .5rem; }
          /* Single-column shell: viewer fills modal body */
          #pdfViewerModal [data-pdf-shell] { display:flex; height:100%; width:100%; }
          #pdfViewerModal .modal-body > [data-pdf-shell] { flex: 1 1 auto; }
          #pdfViewerModal [data-pdf-left] { min-width:0; flex:1 1 auto; display:flex; }
          #pdfViewerModal [data-pdf-wrapper] { width:100%; }
          #pdfViewerModal [data-pdf-wrapper] { position: relative; display:block; height: 100%; }
          /* Fixed viewport-relative height for the PDF frame so it gets its own scrollbar */
          #pdfViewerModal [data-pdf-inner] { margin: 0 auto; width:100%; height: 100%; min-height: 0; display:block; }
          #pdfViewerModal [data-pdf-inner].is-width-normal { max-width: 960px; }
          #pdfViewerModal [data-pdf-inner].is-width-wide { max-width: 1280px; }
          #pdfViewerModal [data-pdf-inner].is-width-full { max-width: none; }
          #pdfViewerModal [data-pdf-iframe] { border:0; width:100%; height:100%; background:#e9ecef; display:block; }
          #pdfViewerModal [data-progress-ribbon] { position:absolute; right:.5rem; bottom:.5rem; background: rgba(25,135,84,.95); color:#fff; border-radius: 999px; padding:.15rem .5rem; font-weight:600; font-size:.85rem; box-shadow:0 2px 6px rgba(0,0,0,.15); }
          #pdfViewerModal [data-quick-nav] { position:absolute; right:.5rem; top:50%; transform:translateY(-50%); display:flex; flex-direction:column; gap:.5rem; }
          #pdfViewerModal [data-quick-nav] .btn { border-radius:999px; width:36px; height:36px; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,.15); }
          /* Comments panel below the viewer; it will be part of the modal-body scroll */
          #pdfViewerModal [data-comments] { background:#fff; }
          #pdfViewerModal [data-comments-header] { display:flex; align-items:center; justify-content:space-between; padding:.5rem .75rem; border-bottom:1px solid rgba(0,0,0,.06); position:sticky; top:0; background:#fff; z-index:1; }
          #pdfViewerModal [data-comment-form] { background:#fff; padding:.5rem; border-top:1px solid rgba(0,0,0,.06); }
          #pdfViewerModal [data-editor] { border:1px solid rgba(0,0,0,.12); border-radius:.375rem; min-height:120px; max-height:40vh; overflow:auto; }
          /* Mention highlight style inside PDF modal */
          #pdfViewerModal .mention-highlight { background-color: rgba(25,135,84,0.12); color: #0f5132; font-weight: 600; padding: 0 2px; border-radius: 3px; }
          #pdfViewerModal .replies-connector span { vertical-align: middle; }
          #pdfViewerModal .list-group .list-group-item { padding: .5rem .75rem; }
          @media (max-width: 640px) {
            #pdfViewerModal [data-pdf-inner] { height: 100%; }
          }
        `;
                modalEl.querySelector('.modal-content')?.appendChild(style);
                modalEl._pdfStyles = true;
            })();

            // Submenu: Saved toggle
            try {
                const rid = parseInt(item?.id || 0, 10);
                const submenu = modalEl.querySelector('[data-modal-submenu]');
                // Per request: do not render "Saved" button inside the PDF modal header
                if (submenu) {
                    submenu.innerHTML = '';
                }
            } catch (_) {}

            const body = modalEl.querySelector('.modal-body');
            if (body) {
                const COMMENTS_API = '/NewFolder/student/backend/api/resource_comments.php';
                const viewUrl = item.view_url || '';
                const viewerUrl = viewUrl
                    ? `${viewUrl}${viewUrl.includes('#') ? '&' : '#'}toolbar=0&navpanes=0&scrollbar=0&zoom=page-fit`
                    : viewUrl;
                const downloadUrl = item.download_url || '';
                const REACTIONS_API =
                    '/NewFolder/student/backend/api/resource_comment_reactions.php';

                // Rebuild layout if it's not already the PDF layout
                if (!body.querySelector('[data-pdf-shell]')) {
                    body.innerHTML = '';
                    const shell = document.createElement('div');
                    shell.setAttribute('data-pdf-shell', '');

                    const left = document.createElement('div');
                    left.setAttribute('data-pdf-left', '');
                    left.style.flex = '1';
                    left.style.position = 'relative';

                    const wrapper = document.createElement('div');
                    wrapper.setAttribute('data-pdf-wrapper', '');

                    const inner = document.createElement('div');
                    inner.setAttribute('data-pdf-inner', '');
                    inner.className = 'is-width-normal'; // Default width

                    const iframe = document.createElement('iframe');
                    iframe.setAttribute('data-pdf-iframe', '');
                    iframe.src = viewerUrl;

                    inner.appendChild(iframe);
                    wrapper.appendChild(inner);
                    left.appendChild(wrapper);
                    shell.appendChild(left);

                    const right = document.createElement('div');
                    right.setAttribute('data-pdf-right', '');
                    right.style.width = '350px';
                    right.style.borderLeft = '1px solid #dee2e6';
                    right.style.background = '#fff';
                    right.style.display = 'flex';
                    right.style.flexDirection = 'column';
                    right.setAttribute('data-comments', '');

                    const cheader = document.createElement('div');
                    cheader.setAttribute('data-comments-header', '');
                    cheader.innerHTML = `
                      <h6 class="mb-0 fw-bold d-flex align-items-center gap-2">
                        Comments <span class="badge bg-secondary rounded-pill" data-comments-count>0</span>
                      </h6>
                      <button type="button" class="btn-close" aria-label="Close comments" onclick="this.closest('[data-pdf-right]').style.display='none'"></button>
                   `;
                    right.appendChild(cheader);

                    const clist = document.createElement('div');
                    clist.style.flex = '1';
                    clist.style.overflowY = 'auto';
                    clist.style.padding = '1rem';
                    clist.setAttribute('data-comments-list', '');
                    const loadMore = document.createElement('button');
                    loadMore.className = 'btn btn-sm btn-outline-primary w-100 mt-2 d-none';
                    loadMore.setAttribute('data-load-more', '');
                    loadMore.textContent = 'Load previous comments';
                    clist.appendChild(loadMore);
                    right.appendChild(clist);

                    const cform = document.createElement('form');
                    cform.setAttribute('data-comment-form', '');
                    cform.innerHTML = `
                      <div class="d-flex flex-column gap-2">
                        <textarea class="form-control form-control-sm" rows="2" placeholder="Write a comment..." style="resize:none"></textarea>
                        <div class="d-flex justify-content-end">
                           <button type="submit" class="btn btn-sm btn-primary">Post</button>
                        </div>
                      </div>
                   `;
                    right.appendChild(cform);

                    shell.appendChild(right);
                    body.appendChild(shell);
                }
                function initCommentsPanel(modalEl, rid) {
                    const panel = modalEl.querySelector('[data-comments]');
                    if (!panel) return;
                    const listEl = panel.querySelector('[data-comments-list]');
                    // In PDF layout, count and form are siblings of the [data-comments] panel; query from modalEl
                    const countEl = modalEl.querySelector('[data-comments-count]');
                    const loadMoreBtn = modalEl.querySelector('[data-load-more]');
                    const form = modalEl.querySelector('[data-comment-form]');
                    const textarea = form ? form.querySelector('textarea') : null;
                    // Track reply context
                    let replyTargetAuthor = '';
                    let replyParentId = 0;
                    let page = 1,
                        totalPages = 1,
                        loading = false,
                        total = 0;

                    // Poll interval for auto-refresh
                    let pollInterval = null;
                    try {
                        // Clear previous interval if any
                        if (panel._pollInterval) clearInterval(panel._pollInterval);
                        panel._pollInterval = setInterval(() => {
                            // Skip refresh if user is editing or typing in main box
                            if (
                                document.activeElement &&
                                (document.activeElement === textarea ||
                                    panel.querySelector('.edit-form'))
                            )
                                return;
                            if (loading) return;
                            // Silent refresh of current view
                            loadComments(1, false, true);
                        }, 3000);
                        pollInterval = panel._pollInterval;
                        // Clean up on modal hide
                        modalEl.addEventListener(
                            'hide.bs.modal',
                            () => {
                                if (pollInterval) clearInterval(pollInterval);
                            },
                            { once: true }
                        );
                    } catch (_) {}

                    const fmtDate = (iso) => {
                        try {
                            const d = parseDate(iso);
                            return d ? formatDateTime(d) : '';
                        } catch (_) {
                            return '';
                        }
                    };

                    // Heuristic nesting helpers: place replies under mentioned author's latest top-level comment
                    const normalizeName = (s) =>
                        String(s || '')
                            .toLowerCase()
                            .replace(/[@#]+/g, '')
                            .replace(/[^a-z0-9]+/g, ' ')
                            .trim();
                    const namesMatch = (a, b) => {
                        const na = normalizeName(a);
                        const nb = normalizeName(b);
                        if (!na || !nb) return false;
                        return (
                            na === nb ||
                            na.startsWith(nb) ||
                            nb.startsWith(na) ||
                            na.includes(nb) ||
                            nb.includes(na)
                        );
                    };
                    const findDisplayName = (mention) => {
                        try {
                            const items = Array.from(
                                listEl ? listEl.querySelectorAll('.list-group-item') : []
                            ).filter((el) => el.dataset.isReply !== '1');
                            for (const el of items) {
                                const nm = (
                                    el.querySelector('.fw-semibold')?.textContent || ''
                                ).trim();
                                if (namesMatch(nm, mention)) return nm;
                            }
                        } catch (_) {}
                        return mention;
                    };
                    const formatAuthorName = (full) => {
                        try {
                            const s = String(full || '').trim();
                            if (!s) return '';
                            // Expecting 'Last, First Middle' -> 'Last, First M'
                            const parts = s.split(',');
                            if (parts.length >= 2) {
                                const last = parts[0].trim();
                                const rest = parts.slice(1).join(',').trim();
                                const nameTokens = rest.split(/\s+/);
                                const first = nameTokens[0] || '';
                                const middle = nameTokens.slice(1).join(' ').trim();
                                const mi = middle ? middle[0].toUpperCase() + '.' : '';
                                return `${last}, ${first}${mi ? ' ' + mi : ''}`;
                            }
                            return s;
                        } catch {
                            return String(full || '');
                        }
                    };
                    const extractMention = (text) => {
                        try {
                            const s = String(text || '');
                            const m = /^\s*@([^\s].*)/.exec(s);
                            if (!m) return '';
                            const after = m[1];
                            const tokens = after.split(/\s+/);
                            // Gather candidate author names from current list (top-level only)
                            const authors = Array.from(
                                listEl ? listEl.querySelectorAll('.list-group-item') : []
                            )
                                .filter((el) => el.dataset.isReply !== '1')
                                .map((el) =>
                                    (el.querySelector('.fw-semibold')?.textContent || '').trim()
                                )
                                .filter(Boolean);
                            let best = '';
                            let acc = '';
                            for (let i = 0; i < tokens.length; i++) {
                                const tok = tokens[i];
                                if (!tok) break;
                                acc = acc ? acc + ' ' + tok : tok;
                                if (authors.some((name) => namesMatch(name, acc))) {
                                    best = acc; // keep extending while it still matches an author
                                } else if (best) {
                                    break; // stop once we pass the longest matching prefix
                                }
                            }
                            if (best) return best.trim();
                            // Fallback: collect up to 4 name-like tokens (letters/digits and ,.'-)
                            const nameTokens = [];
                            for (let i = 0; i < tokens.length; i++) {
                                const t = tokens[i];
                                if (!t) break;
                                if (/^[A-Za-z0-9][A-Za-z0-9.,'\-]*$/.test(t)) {
                                    nameTokens.push(t);
                                    if (nameTokens.length >= 4) break;
                                } else break;
                            }
                            return nameTokens.join(' ').trim();
                        } catch {
                            return '';
                        }
                    };
                    const placeReply = (li) => {
                        if (!li || !listEl) return;
                        const targetName = (li.dataset.mentions || '').trim();
                        if (!targetName) return;
                        const items = Array.from(listEl.querySelectorAll('.list-group-item'));
                        const idx = items.indexOf(li);
                        let parent = null;
                        // Prefer finding the parent below (older) in a newest-first list — YouTube-like behavior
                        for (let i = idx + 1; i < items.length; i++) {
                            const el = items[i];
                            const nm = el.querySelector('.fw-semibold');
                            const nameTxt = nm ? (nm.textContent || '').trim() : '';
                            if (namesMatch(nameTxt, targetName)) {
                                parent = el;
                                break;
                            }
                        }
                        // Fallback: search upward if nothing below
                        if (!parent) {
                            for (let i = idx - 1; i >= 0; i--) {
                                const el = items[i];
                                const nm = el.querySelector('.fw-semibold');
                                const nameTxt = nm ? (nm.textContent || '').trim() : '';
                                if (namesMatch(nameTxt, targetName)) {
                                    parent = el;
                                    break;
                                }
                            }
                        }
                        if (!parent) return;
                        let anchor = parent;
                        while (
                            anchor.nextElementSibling &&
                            anchor.nextElementSibling.dataset &&
                            anchor.nextElementSibling.dataset.isReply === '1' &&
                            namesMatch(anchor.nextElementSibling.dataset.mentions || '', targetName)
                        ) {
                            anchor = anchor.nextElementSibling;
                        }
                        if (anchor.nextElementSibling === li) return;
                        listEl.insertBefore(li, anchor.nextElementSibling);
                        // Indentation handled by applyDepthIndent; do not add Bootstrap ms-3 (would override inline margin)
                        // Set parentId so descendant logic (toggle/count) works even if backend parent_id was missing/incorrect
                        try {
                            li.dataset.parentId = String(parent.dataset.id || '');
                        } catch (_) {}
                        // Apply depth-based margin so the reply lines up with other children
                        try {
                            applyDepthIndent(li);
                        } catch (_) {}
                        try {
                            console.debug &&
                                console.debug('[Resources] Fallback placed reply under parent', {
                                    replyId: li.dataset.id,
                                    parentId: parent.dataset.id
                                });
                        } catch (_) {}
                        // Honor collapse state
                        const collapsed = parent.dataset.repliesCollapsed === '1';
                        li.classList.toggle('d-none', collapsed);
                        updateToggleForParent(parent);
                    };
                    const placeRepliesUnder = (authorName) => {
                        if (!authorName) return;
                        const replies = Array.from(
                            listEl.querySelectorAll('.list-group-item')
                        ).filter(
                            (el) =>
                                el.dataset.isReply === '1' &&
                                namesMatch(el.dataset.mentions || '', authorName)
                        );
                        replies.forEach(placeReply);
                        // Also ensure toggle exists/updated on the parent found on screen
                        const parent = Array.from(listEl.querySelectorAll('.list-group-item')).find(
                            (el) =>
                                el.dataset.isReply !== '1' &&
                                namesMatch(
                                    (el.querySelector('.fw-semibold')?.textContent || '').trim(),
                                    authorName
                                )
                        );
                        if (parent) updateToggleForParent(parent);
                    };

                    // Determine if a comment element is a descendant (at any depth) of a given parent id using parent_id chain
                    function isDescendantOf(el, ancestorId) {
                        try {
                            if (!el || !ancestorId) return false;
                            const guard = new Set();
                            let cur = parseInt(el.dataset.parentId || '0', 10) || 0;
                            while (cur && !guard.has(cur)) {
                                if (cur === ancestorId) return true;
                                guard.add(cur);
                                const parentEl = listEl.querySelector(
                                    `.list-group-item[data-id="${String(cur)}"]`
                                );
                                if (!parentEl) break;
                                cur = parseInt(parentEl.dataset.parentId || '0', 10) || 0;
                            }
                        } catch (_) {}
                        return false;
                    }

                    // Compute current depth by following parentId chain; depth 0 for roots, 1 for direct children, etc.
                    function computeDepth(el) {
                        try {
                            let depth = 0;
                            const guard = new Set();
                            let cur = parseInt(el.dataset.parentId || '0', 10) || 0;
                            while (cur && !guard.has(cur)) {
                                depth++;
                                guard.add(cur);
                                const parentEl = listEl.querySelector(
                                    `.list-group-item[data-id="${String(cur)}"]`
                                );
                                if (!parentEl) break;
                                cur = parseInt(parentEl.dataset.parentId || '0', 10) || 0;
                            }
                            return depth;
                        } catch (_) {
                            return 0;
                        }
                    }

                    function applyDepthIndent(el) {
                        try {
                            const d = Math.max(0, computeDepth(el));
                            const pl = d > 0 ? 40 + (d - 1) * 28 : 0;
                            // Use padding-left so content (avatar+text) shifts reliably regardless of surrounding layout
                            el.style.paddingLeft = d > 0 ? pl + 'px' : '';
                        } catch (_) {}
                    }

                    function countRepliesForParent(parent) {
                        const parentId = parseInt(parent.dataset.id || '0', 10);
                        if (!parentId) return 0;
                        return Array.from(listEl.querySelectorAll('.list-group-item')).filter(
                            (el) => el.dataset.isReply === '1' && isDescendantOf(el, parentId)
                        ).length;
                    }

                    // Deterministic placement using parent_id when available (PDF)
                    function placeByParentId(liReply) {
                        try {
                            if (!liReply || !listEl) return false;
                            const pid = parseInt(liReply.dataset.parentId || '0', 10);
                            if (!pid) return false;
                            const parent = listEl.querySelector(
                                `.list-group-item[data-id="${String(pid)}"]`
                            );
                            if (!parent) return false;
                            // Scan forward from the parent to the end of its entire subtree
                            let anchor = parent;
                            let cur = parent.nextElementSibling;
                            while (
                                cur &&
                                cur.classList &&
                                cur.classList.contains('list-group-item') &&
                                cur.dataset.isReply === '1' &&
                                isDescendantOf(cur, pid)
                            ) {
                                anchor = cur;
                                cur = cur.nextElementSibling;
                            }
                            if (anchor.nextElementSibling === liReply) return true;
                            listEl.insertBefore(liReply, anchor.nextElementSibling);
                            // Ensure indent and visibility follow parent state
                            applyDepthIndent(liReply);
                            const collapsed = parent.dataset.repliesCollapsed === '1';
                            liReply.classList.toggle('d-none', collapsed);
                            updateToggleForParent(parent);
                            return true;
                        } catch (_) {
                            return false;
                        }
                    }

                    function updateToggleForParent(parent) {
                        if (!parent) return;
                        const authorName = (
                            parent.querySelector('.fw-semibold')?.textContent || ''
                        ).trim();
                        const reacts = parent.querySelector('.comment-actions');
                        if (!reacts) return;
                        const count = countRepliesForParent(parent);
                        let btn = reacts.querySelector('button[data-action="toggle-replies"]');
                        if (count <= 0) {
                            if (btn) btn.remove();
                            return;
                        }
                        const collapsed = parent.dataset.repliesCollapsed === '1';
                        const label = collapsed
                            ? count === 1
                                ? 'View reply'
                                : `View ${count} replies`
                            : count === 1
                              ? 'Hide reply'
                              : `Hide ${count} replies`;
                        if (!btn) {
                            btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'btn btn-link btn-sm p-0 text-success';
                            btn.setAttribute('data-action', 'toggle-replies');
                            btn.setAttribute('aria-expanded', String(!collapsed));
                            reacts.appendChild(btn);
                        }
                        // Simpler label; remove any previously added connectors/avatars
                        btn.textContent = label;
                        try {
                            reacts
                                .querySelectorAll('.replies-connector')
                                .forEach((el) => el.remove());
                        } catch (_) {}
                        btn.setAttribute('aria-expanded', String(!collapsed));
                        // Apply collapse/expand to all descendants of this parent
                        const parentId = parseInt(parent.dataset.id || '0', 10);
                        Array.from(listEl.querySelectorAll('.list-group-item')).forEach((el) => {
                            if (el.dataset.isReply === '1' && isDescendantOf(el, parentId)) {
                                el.classList.toggle('d-none', collapsed);
                                // Do not force Bootstrap ms-3; indentation is controlled by applyDepthIndent
                            }
                        });
                    }

                    // Helper: Map comments to nested structure
                    function buildTree(items) {
                        const map = {};
                        const roots = [];
                        items.forEach((c) => {
                            c.children = [];
                            c.clean_body = c.body;
                            if (c.parent_id && c.parent_author_full_name) {
                                const m = `@${c.parent_author_full_name}`;
                                if (c.body.startsWith(m)) {
                                    c.clean_body = c.body.substring(m.length).trim();
                                }
                            }
                            map[c.id] = c;
                        });
                        items.forEach((c) => {
                            if (c.parent_id && map[c.parent_id]) {
                                map[c.parent_id].children.push(c);
                                c.parent_body = map[c.parent_id].clean_body;
                            } else {
                                roots.push(c);
                            }
                        });
                        Object.values(map).forEach((c) => {
                            c.children.sort(
                                (a, b) => new Date(a.created_at) - new Date(b.created_at)
                            );
                        });
                        return roots;
                    }

                    function renderItem(it, toStart = false) {
                        const li = document.createElement('div');
                        li.className = 'list-group-item border-0 p-0 mb-3';
                        li.dataset.id = String(it.id);
                        if (it.parent_id) li.dataset.parentId = String(it.parent_id);

                        const wrapperDiv = document.createElement('div');
                        wrapperDiv.className = 'd-flex align-items-start gap-2';

                        // Avatar
                        if (it.author_profile_picture) {
                            const avatar = document.createElement('img');
                            avatar.src = it.author_profile_picture;
                            avatar.alt = '';
                            avatar.width = 32;
                            avatar.height = 32;
                            avatar.className = 'rounded-circle flex-shrink-0';
                            wrapperDiv.appendChild(avatar);
                        } else {
                            const fullName = (
                                it.author_full_name ||
                                it.author_username ||
                                ''
                            ).trim();
                            const initials = getStudentInitials(fullName);
                            const ini = document.createElement('div');
                            ini.className =
                                'flex-shrink-0 d-inline-flex align-items-center justify-content-center rounded-circle';
                            ini.style.cssText =
                                'width:32px;height:32px;background:#198754;color:#fff;font-weight:700;font-size:12px;line-height:1;letter-spacing:0.5px;';
                            ini.textContent = initials;
                            wrapperDiv.appendChild(ini);
                        }

                        const contentDiv = document.createElement('div');
                        contentDiv.className = 'flex-grow-1';

                        // Head
                        const head = document.createElement('div');
                        head.className = 'd-flex align-items-center flex-wrap gap-2';

                        const name = document.createElement('span');
                        name.className = 'fw-bold text-dark';
                        name.style.fontSize = '0.95rem';
                        name.textContent = (it.author_full_name || it.author_username || '').trim();
                        head.appendChild(name);

                        const dateSpan = document.createElement('span');
                        dateSpan.className = 'text-muted small';
                        dateSpan.textContent = fmtDate(it.created_at);
                        head.appendChild(dateSpan);

                        if (it.updated_at && it.updated_at !== it.created_at) {
                            const ed = document.createElement('span');
                            ed.className = 'text-muted fst-italic ms-1';
                            ed.style.fontSize = '0.85em';
                            ed.textContent = '(edited)';
                            head.appendChild(ed);
                        }

                        // Actions (Edit/Delete)
                        if (
                            String(it.is_owner) === '1' ||
                            it.is_owner === 1 ||
                            it.is_owner === true
                        ) {
                            const actions = document.createElement('div');
                            actions.className = 'ms-auto d-flex gap-2';
                            actions.innerHTML = `<button type="button" class="btn btn-link btn-sm text-success p-0 edit-comment-btn" data-action="edit" title="Edit"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-link btn-sm text-danger p-0 delete-comment-btn" data-action="delete" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                            head.appendChild(actions);
                        } else {
                            const spacer = document.createElement('div');
                            spacer.className = 'ms-auto';
                            head.appendChild(spacer);
                        }
                        contentDiv.appendChild(head);

                        // Body
                        const bodyWrap = document.createElement('div');
                        bodyWrap.className = 'mt-1 text-break';
                        bodyWrap.style.fontSize = '0.95rem';
                        bodyWrap.style.color = '#212529';
                        bodyWrap.dataset.commentBody = '1';

                        const rawBody = it.clean_body || it.body || '';
                        // Reply header logic
                        if (it.parent_id && it.parent_author_full_name) {
                            const pBody = it.parent_body || '';
                            const snippet =
                                pBody.length > 60 ? pBody.substring(0, 60) + '...' : pBody;
                            const replyHeader = document.createElement('div');
                            replyHeader.className = 'small text-muted mb-1';
                            replyHeader.innerHTML = `replying to <span class="fw-bold text-success">@${it.parent_author_full_name}</span> "${snippet}"`;
                            bodyWrap.appendChild(replyHeader);
                        }
                        const txt = document.createElement('div');
                        txt.textContent = rawBody;
                        bodyWrap.appendChild(txt);

                        contentDiv.appendChild(bodyWrap);

                        // Reactions Row
                        const actionsRow = document.createElement('div');
                        actionsRow.className = 'd-flex align-items-center gap-3 mt-1';
                        actionsRow.innerHTML = `
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="like">
                    <i class="far fa-thumbs-up"></i> <span data-like-count class="small">0</span>
                </button>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="dislike">
                    <i class="far fa-thumbs-down"></i> <span data-dislike-count class="small">0</span>
                </button>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-success fw-semibold" style="font-size:0.85rem" data-action="reply">
                    Reply
                </button>
            `;
                        contentDiv.appendChild(actionsRow);

                        wrapperDiv.appendChild(contentDiv);
                        li.appendChild(wrapperDiv);

                        // Children
                        if (it.children && it.children.length > 0) {
                            const childContainer = document.createElement('div');
                            childContainer.className = 'ms-5 mt-2 border-start ps-3';
                            childContainer.style.borderColor = '#e9ecef';
                            it.children.forEach((child) => {
                                const childEl = renderItem(child);
                                if (childEl) childContainer.appendChild(childEl);
                            });
                            li.appendChild(childContainer);
                        }

                        // Initialize tooltips
                        try {
                            if (window.bootstrap && window.bootstrap.Tooltip) {
                                li.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                                    try {
                                        window.bootstrap.Tooltip.getOrCreateInstance(el);
                                    } catch (_) {
                                        try {
                                            new bootstrap.Tooltip(el);
                                        } catch (__) {}
                                    }
                                });
                            }
                        } catch (_) {}

                        return li;
                    }

                    function updateReactionUI(li, state) {
                        if (!li || !state) return;
                        const likeBtn = li.querySelector('button[data-action="like"]');
                        const dislikeBtn = li.querySelector('button[data-action="dislike"]');
                        const likeCnt = li.querySelector('[data-like-count]');
                        const dislikeCnt = li.querySelector('[data-dislike-count]');
                        if (likeCnt) likeCnt.textContent = String(state.likes ?? 0);
                        if (dislikeCnt) dislikeCnt.textContent = String(state.dislikes ?? 0);
                        const mine = state.my_reaction || '';
                        li.dataset.myReaction = mine;
                        if (likeBtn) {
                            likeBtn.setAttribute('aria-pressed', String(mine === 'like'));
                            likeBtn.classList.toggle('text-success', mine === 'like');
                        }
                        if (dislikeBtn) {
                            dislikeBtn.setAttribute('aria-pressed', String(mine === 'dislike'));
                            dislikeBtn.classList.toggle('text-danger', mine === 'dislike');
                        }
                    }

                    async function fetchAndApplyReactions(commentIds = []) {
                        if (!commentIds.length) return;
                        const url = `${REACTIONS_API}?comment_ids=${encodeURIComponent(commentIds.join(','))}`;
                        const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
                        const data = await res.json().catch(() => null);
                        if (!res.ok || !data || data.success === false) return;
                        const items = data.items || {};
                        commentIds.forEach((cid) => {
                            const li = listEl.querySelector(
                                `.list-group-item[data-id="${String(cid)}"]`
                            );
                            const st = (items && (items[String(cid)] || items[cid])) || null;
                            if (li && st) updateReactionUI(li, st);
                        });
                    }

                    // Mini-refresh: update mention lines for all direct children of a parent (PDF)
                    function refreshPdfDirectChildrenMentionLines(parentEl) {
                        try {
                            if (!parentEl || !listEl) return;
                            const pid = parseInt(parentEl.dataset.id || '0', 10) || 0;
                            if (!pid) return;
                            const pBody = parentEl.querySelector('[data-comment-body]');
                            const pName = (
                                parentEl.querySelector('.fw-semibold')?.textContent || ''
                            ).trim();
                            let parentExcerpt = '';
                            if (pBody) {
                                const mention = pBody.querySelector('[data-mention-line]');
                                if (mention) {
                                    let n = mention.nextSibling,
                                        msg = '';
                                    while (n) {
                                        const t = (n.textContent || '').replace(/\s+/g, ' ').trim();
                                        if (t) {
                                            msg = t;
                                            break;
                                        }
                                        n = n.nextSibling;
                                    }
                                    if (!msg && mention.nextElementSibling)
                                        msg = mention.nextElementSibling.textContent || '';
                                    if (msg)
                                        parentExcerpt = msg
                                            .replace(/^\s*Replying to\b[^\n]*/i, '')
                                            .replace(/\s+/g, ' ')
                                            .trim()
                                            .slice(0, 120);
                                } else {
                                    let raw = (pBody.textContent || '').replace(/\r/g, '');
                                    raw = raw.replace(/^\s*Replying to\b[^\n]*/i, '');
                                    parentExcerpt = raw.replace(/\s+/g, ' ').trim().slice(0, 120);
                                }
                            }
                            const children = Array.from(
                                listEl.querySelectorAll('.list-group-item')
                            ).filter(
                                (el) =>
                                    el !== parentEl &&
                                    el.dataset.isReply === '1' &&
                                    parseInt(el.dataset.parentId || '0', 10) === pid
                            );
                            children.forEach((ch) => {
                                const body = ch.querySelector('[data-comment-body]');
                                if (!body) return;
                                // Find or create the mention header
                                let m = body.querySelector('[data-mention-line]');
                                if (!m) {
                                    m = document.createElement('div');
                                    m.className = 'text-muted small mb-1';
                                    m.setAttribute('data-mention-line', '1');
                                    m.textContent = 'Replying to ';
                                    body.prepend(m);
                                } else {
                                    // Reset content to avoid duplicates
                                    m.innerHTML = '';
                                    m.textContent = 'Replying to ';
                                }
                                const span = document.createElement('span');
                                span.className = 'mention-highlight';
                                span.textContent = '@' + pName;
                                m.appendChild(span);
                                if (parentExcerpt) {
                                    const ex = document.createElement('span');
                                    ex.className = 'ms-1 fst-italic';
                                    ex.textContent = parentExcerpt;
                                    m.appendChild(ex);
                                }
                            });
                        } catch (_) {}
                    }

                    async function loadComments(nextPage = 1, append = false, silent = false) {
                        if (loading) return;
                        loading = true;
                        try {
                            // For PDF threading correctness, fetch many items at once and order oldest-first
                            const url = `${COMMENTS_API}?resource_id=${encodeURIComponent(rid)}&page=${encodeURIComponent(nextPage)}&per_page=500&sort=oldest`;
                            const res = await fetch(url, {
                                credentials: 'include',
                                cache: 'no-store'
                            });
                            const data = await res.json().catch(() => null);
                            if (!res.ok || !data || data.success === false)
                                throw new Error(
                                    (data && data.message) ||
                                        `Failed to load comments (${res.status})`
                                );

                            // If silent refresh and no changes in total count or data hash (simple check), maybe skip render?
                            // For now, just re-render to catch edits/replies.

                            total = parseInt(data.total || 0, 10) || 0;
                            totalPages = parseInt(data.total_pages || 1, 10) || 1;
                            page = parseInt(data.page || nextPage, 10) || nextPage;

                            if (!append) listEl.innerHTML = '';
                            const flat = Array.isArray(data.items) ? data.items.slice() : [];

                            const roots = buildTree(flat);
                            roots.forEach((root) => {
                                const el = renderItem(root);
                                if (el) listEl.appendChild(el);
                            });

                            if (countEl)
                                countEl.textContent = total
                                    ? `${total} comment${total === 1 ? '' : 's'}`
                                    : '';
                            if (loadMoreBtn) {
                                loadMoreBtn.classList.toggle('d-none', !(page < totalPages));
                                loadMoreBtn.disabled = !(page < totalPages);
                            }
                            // Fetch reactions for all rendered items
                            const ids = Array.from(listEl.querySelectorAll('.list-group-item'))
                                .map((el) => parseInt(el.dataset.id || '0', 10))
                                .filter((n) => n > 0);
                            if (ids.length) {
                                await fetchAndApplyReactions(ids);
                            }
                        } catch (e) {
                            if (!silent)
                                try {
                                    console.error('[Resources] comments load error:', e);
                                } catch (_) {}
                        } finally {
                            loading = false;
                        }
                    }

                    if (form && textarea) {
                        // Initialize rich-text editor (TinyMCE) for Video comments
                        try {
                            const editorId = 'video-comment-editor-' + String(rid);
                            textarea.id = editorId;
                            const initTinymce = () => {
                                try {
                                    if (!window.tinymce) return;
                                    try {
                                        window.tinymce.remove('#' + editorId);
                                    } catch (_) {}
                                    window.tinymce.init({
                                        selector: '#' + editorId,
                                        menubar: false,
                                        statusbar: false,
                                        height: 140,
                                        plugins: 'link lists',
                                        toolbar:
                                            'bold italic underline | bullist numlist | link | removeformat',
                                        branding: false,
                                        convert_urls: false
                                    });
                                } catch (_) {}
                            };
                            if (!window.tinymce) {
                                const s = document.createElement('script');
                                s.src = '/NewFolder/node_modules/tinymce/tinymce.min.js';
                                s.referrerPolicy = 'origin';
                                s.onload = () => initTinymce();
                                document.head.appendChild(s);
                            } else {
                                initTinymce();
                            }
                            try {
                                modalEl.addEventListener(
                                    'hide.bs.modal',
                                    () => {
                                        try {
                                            if (window.tinymce) {
                                                const ed = tinymce.get(editorId);
                                                if (ed) ed.remove();
                                            }
                                        } catch (_) {}
                                    },
                                    { once: true }
                                );
                            } catch (_) {}
                        } catch (_) {}
                        // Initialize rich-text editor (TinyMCE) for PDF comments
                        try {
                            const editorId = 'pdf-comment-editor-' + String(rid);
                            textarea.id = editorId;
                            const initTinymce = () => {
                                try {
                                    if (!window.tinymce) return;
                                    // Remove any stale editor for this id then init
                                    try {
                                        window.tinymce.remove('#' + editorId);
                                    } catch (_) {}
                                    window.tinymce.init({
                                        selector: '#' + editorId,
                                        menubar: false,
                                        statusbar: false,
                                        height: 140,
                                        plugins: 'link lists',
                                        toolbar:
                                            'bold italic underline | bullist numlist | link | removeformat',
                                        branding: false,
                                        convert_urls: false
                                    });
                                } catch (_) {}
                            };
                            if (!window.tinymce) {
                                const s = document.createElement('script');
                                s.src = '/NewFolder/node_modules/tinymce/tinymce.min.js';
                                s.referrerPolicy = 'origin';
                                s.onload = () => initTinymce();
                                document.head.appendChild(s);
                            } else {
                                initTinymce();
                            }
                            // Destroy editor when modal hides
                            try {
                                modalEl.addEventListener(
                                    'hide.bs.modal',
                                    () => {
                                        try {
                                            if (window.tinymce) {
                                                const ed = tinymce.get(editorId);
                                                if (ed) ed.remove();
                                            }
                                        } catch (_) {}
                                    },
                                    { once: true }
                                );
                            } catch (_) {}
                        } catch (_) {}
                        // Submit via form submit event (PDF)
                        form.addEventListener('submit', async (e) => {
                            e.preventDefault();
                            let html = '';
                            try {
                                html =
                                    window.tinymce && tinymce.get(textarea.id)
                                        ? tinymce.get(textarea.id).getContent()
                                        : textarea.value || '';
                            } catch (_) {
                                html = textarea.value || '';
                            }
                            const plain = String(html || '')
                                .replace(/<[^>]*>/g, ' ')
                                .replace(/&nbsp;/g, ' ')
                                .replace(/&amp;/g, '&')
                                .replace(/\s+/g, ' ')
                                .trim();
                            if (!plain) return;
                            if (plain.length > 5000) {
                                if (window.Swal)
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Too long',
                                        text: 'Max 5000 characters.'
                                    });
                                return;
                            }
                            try {
                                const res = await fetch(COMMENTS_API, {
                                    method: 'POST',
                                    credentials: 'include',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({
                                        resource_id: rid,
                                        body: html,
                                        parent_id: (function () {
                                            // Prefer explicit parent set by clicking Reply
                                            if (replyParentId) return replyParentId;
                                            // If user typed @ manually, try to infer the latest matching top-level parent
                                            if (/^\s*@/.test(plain)) {
                                                const mention = extractMention(plain);
                                                if (mention && listEl) {
                                                    const items = Array.from(
                                                        listEl.querySelectorAll('.list-group-item')
                                                    ).filter((el) => el.dataset.isReply !== '1');
                                                    for (const el of items) {
                                                        const nm = (
                                                            el.querySelector('.fw-semibold')
                                                                ?.textContent || ''
                                                        ).trim();
                                                        if (namesMatch(nm, mention)) {
                                                            const pid = parseInt(
                                                                el.dataset.id || '0',
                                                                10
                                                            );
                                                            if (pid) return pid;
                                                        }
                                                    }
                                                }
                                            }
                                            return undefined;
                                        })()
                                    })
                                });
                                const data = await res.json().catch(() => null);
                                if (!res.ok || !data || data.success === false)
                                    throw new Error(
                                        (data && data.message) ||
                                            `Failed to post comment (${res.status})`
                                    );
                                const it = data.item;
                                if (it) {
                                    // Render immediately like Video and place correctly
                                    renderItem(it, true);
                                    // Find the new node
                                    const liNew = listEl.querySelector(
                                        `.list-group-item[data-id="${String(it.id)}"]`
                                    );
                                    if (liNew) {
                                        // Mark reply state
                                        const wasReply = !!it.parent_id || /^\s*@/.test(plain);
                                        if (wasReply) liNew.dataset.isReply = '1';
                                        if (it.parent_id)
                                            liNew.dataset.parentId = String(it.parent_id);
                                        if (!it.parent_id && replyTargetAuthor) {
                                            liNew.dataset.mentions = replyTargetAuthor;
                                            try {
                                                placeReply(liNew);
                                            } catch (_) {}
                                        } else if (it.parent_id) {
                                            // Deterministic nested placement under parent and after its entire subtree
                                            try {
                                                liNew.dataset.parentId = String(it.parent_id);
                                            } catch (_) {}
                                            placeByParentId(liNew);
                                        }
                                        // Update counts and fetch reactions for the new item
                                        total += 1;
                                        if (countEl)
                                            countEl.textContent = `${total} comment${total === 1 ? '' : 's'}`;
                                        try {
                                            await fetchAndApplyReactions([it.id]);
                                        } catch (_) {}
                                    }
                                    // Clear editor
                                    try {
                                        if (window.tinymce && tinymce.get(textarea.id)) {
                                            tinymce.get(textarea.id).setContent('');
                                        } else {
                                            textarea.value = '';
                                        }
                                    } catch (_) {
                                        textarea.value = '';
                                    }
                                    replyTargetAuthor = '';
                                    replyParentId = 0;
                                }
                            } catch (err) {
                                if (window.Swal)
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Unable to post',
                                        text: String((err && err.message) || err)
                                    });
                            }
                        });
                        // Ensure clicking the Post button triggers the same submit logic (no page refresh)
                        try {
                            const postBtn = form.querySelector('[data-post-comment]');
                            if (postBtn) {
                                postBtn.addEventListener('click', (ev) => {
                                    ev.preventDefault();
                                    try {
                                        console.debug &&
                                            console.debug('[Resources] PDF comments: Post clicked');
                                    } catch (_) {}
                                    if (typeof form.requestSubmit === 'function')
                                        form.requestSubmit();
                                    else
                                        form.dispatchEvent(
                                            new Event('submit', { bubbles: true, cancelable: true })
                                        );
                                });
                            }
                        } catch (_) {}
                        // Support Ctrl+Enter to submit from textarea
                        try {
                            textarea.addEventListener('keydown', (ev) => {
                                if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') {
                                    ev.preventDefault();
                                    if (typeof form.requestSubmit === 'function')
                                        form.requestSubmit();
                                    else
                                        form.dispatchEvent(
                                            new Event('submit', { bubbles: true, cancelable: true })
                                        );
                                }
                            });
                        } catch (_) {}
                    }

                    if (loadMoreBtn) {
                        loadMoreBtn.addEventListener('click', () => {
                            if (page < totalPages) loadComments(page + 1, true);
                        });
                    }

                    if (listEl) {
                        listEl.addEventListener('click', async (e) => {
                            const btn = e.target.closest('button[data-action]');
                            if (!btn) return;
                            const li = btn.closest('.list-group-item');
                            if (!li) return;
                            const cid = parseInt(li.dataset.id || '0', 10);
                            if (!cid) return;
                            const action = btn.getAttribute('data-action');
                            if (action === 'edit') {
                                const currentBodyEl = li.querySelector('[data-comment-body]');
                                const authorName = (
                                    li.querySelector('.fw-semibold')?.textContent || ''
                                )
                                    .replace(/\s+/g, ' ')
                                    .trim();
                                const computePrefill = () => {
                                    if (!currentBodyEl) return '';
                                    const normalize = (s) =>
                                        String(s || '')
                                            .replace(/\u00A0/g, ' ')
                                            .replace(/\s+/g, ' ')
                                            .trim();
                                    let mention =
                                        currentBodyEl.querySelector('[data-mention-line]');
                                    if (!mention)
                                        mention =
                                            Array.from(currentBodyEl.children).find((n) =>
                                                /^\s*replying to\b/i.test(n.textContent || '')
                                            ) || null;
                                    if (mention && mention.nextElementSibling) {
                                        const line = mention.nextElementSibling;
                                        const spanMsg = line.querySelector(
                                            'span:not(.mention-highlight):last-child'
                                        );
                                        if (spanMsg && spanMsg.textContent)
                                            return normalize(spanMsg.textContent);
                                        let txt = normalize(line.textContent);
                                        txt = txt.replace(/^Replying to\b.*$/i, '').trim();
                                        if (authorName) {
                                            const escaped = authorName.replace(
                                                /[.*+?^${}()|[\]\\]/g,
                                                '\\$&'
                                            );
                                            const re = new RegExp(
                                                '^' + escaped + '\\s*[:,\-]?\\s*',
                                                'i'
                                            );
                                            txt = txt.replace(re, '').trim();
                                        }
                                        return txt;
                                    }
                                    // Fallback: remove header line and author-only line
                                    const raw = (currentBodyEl.textContent || '')
                                        .replace(/\r/g, '')
                                        .replace(/\u00A0/g, ' ');
                                    let parts = raw
                                        .split('\n')
                                        .map((s) => s.trim())
                                        .filter(Boolean);
                                    if (parts.length && /^replying to/i.test(parts[0]))
                                        parts.shift();
                                    if (authorName && parts.length) {
                                        const escaped = authorName.replace(
                                            /[.*+?^${}()|[\]\\]/g,
                                            '\\$&'
                                        );
                                        if (new RegExp('^' + escaped + '$', 'i').test(parts[0]))
                                            parts.shift();
                                    }
                                    let guess = normalize(parts.join(' '));
                                    guess = guess.replace(/^Replying to\b.*$/i, '').trim();
                                    if (authorName) {
                                        const escaped = authorName.replace(
                                            /[.*+?^${}()|[\]\\]/g,
                                            '\\$&'
                                        );
                                        const re = new RegExp(
                                            '^' + escaped + '\\s*[:,\-]?\\s*',
                                            'i'
                                        );
                                        guess = guess.replace(re, '').trim();
                                    }
                                    return guess;
                                };
                                const prefill = computePrefill();

                                // Inline Edit Logic
                                currentBodyEl.classList.add('d-none');

                                const editForm = document.createElement('div');
                                editForm.className = 'edit-form mt-2';
                                editForm.innerHTML = `
                    <textarea class="form-control mb-2" rows="3" maxlength="5000"></textarea>
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-sm btn-secondary" data-action="cancel-edit">Cancel</button>
                        <button type="button" class="btn btn-sm btn-success" data-action="save-edit">Save</button>
                    </div>
                `;
                                const ta = editForm.querySelector('textarea');
                                ta.value = prefill;
                                currentBodyEl.parentNode.insertBefore(
                                    editForm,
                                    currentBodyEl.nextSibling
                                );
                                ta.focus();
                                try {
                                    ta.setSelectionRange(ta.value.length, ta.value.length);
                                } catch (_) {}

                                editForm.addEventListener('click', async (ev) => {
                                    const b = ev.target.closest('button');
                                    if (!b) return;
                                    ev.stopPropagation();

                                    if (b.dataset.action === 'cancel-edit') {
                                        currentBodyEl.classList.remove('d-none');
                                        editForm.remove();
                                    } else if (b.dataset.action === 'save-edit') {
                                        const newText = ta.value.trim();
                                        if (!newText) return;
                                        if (newText.length > 5000) {
                                            if (window.Swal)
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Too long',
                                                    text: 'Max 5000 characters.'
                                                });
                                            return;
                                        }

                                        b.textContent = 'Saving...';
                                        b.disabled = true;

                                        try {
                                            const wasReply = li.dataset.isReply === '1';
                                            const findMentionName = () => {
                                                const pid =
                                                    parseInt(li.dataset.parentId || '0', 10) || 0;
                                                if (pid && listEl) {
                                                    const pel = listEl.querySelector(
                                                        `.list-group-item[data-id="${String(pid)}"]`
                                                    );
                                                    if (pel)
                                                        return (
                                                            pel.querySelector('.fw-semibold')
                                                                ?.textContent || ''
                                                        ).trim();
                                                }
                                                const ds = (li.dataset.mentions || '').trim();
                                                if (ds) return ds;
                                                const mh = currentBodyEl?.querySelector(
                                                    '[data-mention-line] span.mention-highlight'
                                                );
                                                if (mh)
                                                    return (mh.textContent || '')
                                                        .replace(/^@/, '')
                                                        .trim();
                                                return '';
                                            };
                                            const mentionName = wasReply ? findMentionName() : '';
                                            const bodyToSave =
                                                wasReply && mentionName
                                                    ? `@${mentionName} ${newText}`.trim()
                                                    : newText;

                                            const res = await fetch(COMMENTS_API, {
                                                method: 'PUT',
                                                credentials: 'include',
                                                headers: { 'Content-Type': 'application/json' },
                                                body: JSON.stringify({ id: cid, body: bodyToSave })
                                            });
                                            const data = await res.json().catch(() => null);
                                            if (!res.ok || !data || data.success === false)
                                                throw new Error(
                                                    (data && data.message) ||
                                                        `Failed to update (${res.status})`
                                                );

                                            if (currentBodyEl) {
                                                const newBody =
                                                    (data.item && data.item.body) || bodyToSave;
                                                currentBodyEl.innerHTML = '';
                                                if (/^\s*@/.test(newBody)) {
                                                    const rawMention =
                                                        extractMention(newBody) || '';
                                                    const escaped = rawMention.replace(
                                                        /[.*+?^${}()|[\]\\]/g,
                                                        '\\$&'
                                                    );
                                                    const re = new RegExp(
                                                        '^\\s*@' + escaped + '\\s*'
                                                    );
                                                    const replyText = newBody.replace(re, '');
                                                    let parentNameForHeader = rawMention;
                                                    let parentExcerpt = '';
                                                    try {
                                                        const pid =
                                                            parseInt(
                                                                li.dataset.parentId || '0',
                                                                10
                                                            ) || 0;
                                                        if (pid && listEl) {
                                                            const pel = listEl.querySelector(
                                                                `.list-group-item[data-id="${String(pid)}"]`
                                                            );
                                                            if (pel) {
                                                                parentNameForHeader = (
                                                                    pel.querySelector(
                                                                        '.fw-semibold'
                                                                    )?.textContent ||
                                                                    parentNameForHeader
                                                                ).trim();
                                                                const pBody =
                                                                    pel.querySelector(
                                                                        '[data-comment-body]'
                                                                    );
                                                                if (pBody) {
                                                                    const mention =
                                                                        pBody.querySelector(
                                                                            '[data-mention-line]'
                                                                        );
                                                                    if (mention) {
                                                                        let n = mention.nextSibling,
                                                                            msg = '';
                                                                        while (n) {
                                                                            const t = (
                                                                                n.textContent || ''
                                                                            )
                                                                                .replace(
                                                                                    /\s+/g,
                                                                                    ' '
                                                                                )
                                                                                .trim();
                                                                            if (t) {
                                                                                msg = t;
                                                                                break;
                                                                            }
                                                                            n = n.nextSibling;
                                                                        }
                                                                        if (
                                                                            !msg &&
                                                                            mention.nextElementSibling
                                                                        )
                                                                            msg =
                                                                                mention
                                                                                    .nextElementSibling
                                                                                    .textContent ||
                                                                                '';
                                                                        if (msg)
                                                                            parentExcerpt = msg
                                                                                .replace(
                                                                                    /^\s*Replying to\b[^\n]*/i,
                                                                                    ''
                                                                                )
                                                                                .replace(
                                                                                    /\s+/g,
                                                                                    ' '
                                                                                )
                                                                                .trim()
                                                                                .slice(0, 120);
                                                                    } else {
                                                                        let raw = (
                                                                            pBody.textContent || ''
                                                                        ).replace(/\r/g, '');
                                                                        raw = raw.replace(
                                                                            /^\s*Replying to\b[^\n]*/i,
                                                                            ''
                                                                        );
                                                                        parentExcerpt = raw
                                                                            .replace(/\s+/g, ' ')
                                                                            .trim()
                                                                            .slice(0, 120);
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    } catch (_) {}
                                                    const mentionEl = document.createElement('div');
                                                    mentionEl.className = 'text-muted small mb-1';
                                                    mentionEl.setAttribute(
                                                        'data-mention-line',
                                                        '1'
                                                    );
                                                    mentionEl.textContent = 'Replying to ';
                                                    const span = document.createElement('span');
                                                    span.className = 'mention-highlight';
                                                    span.textContent = '@' + parentNameForHeader;
                                                    mentionEl.appendChild(span);
                                                    if (parentExcerpt) {
                                                        const ex = document.createElement('span');
                                                        ex.className = 'ms-1 fst-italic';
                                                        ex.textContent = parentExcerpt;
                                                        mentionEl.appendChild(ex);
                                                    }
                                                    const textEl = document.createElement('div');
                                                    textEl.className = '';
                                                    let msgOnly = String(
                                                        replyText || newBody || ''
                                                    ).trim();
                                                    try {
                                                        const disp = String(
                                                            parentNameForHeader || ''
                                                        ).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                                                        if (disp) {
                                                            const reExact = new RegExp(
                                                                '^@\s*' + disp + '\\s*',
                                                                'i'
                                                            );
                                                            msgOnly = msgOnly
                                                                .replace(reExact, '')
                                                                .trim();
                                                        }
                                                    } catch (_) {}
                                                    msgOnly = msgOnly
                                                        .replace(/^@[^\s]+\s*/i, '')
                                                        .trim();
                                                    const txtSpan = document.createElement('span');
                                                    txtSpan.textContent = msgOnly;
                                                    textEl.appendChild(txtSpan);
                                                    currentBodyEl.appendChild(mentionEl);
                                                    currentBodyEl.appendChild(textEl);
                                                    const liRoot =
                                                        currentBodyEl.closest('.list-group-item');
                                                    if (liRoot) {
                                                        liRoot.dataset.isReply = '1';
                                                        liRoot.dataset.mentions = rawMention || '';
                                                        try {
                                                            applyDepthIndent(liRoot);
                                                        } catch (_) {}
                                                        try {
                                                            const metaEl =
                                                                liRoot.querySelector('[data-meta]');
                                                            if (
                                                                metaEl &&
                                                                !metaEl.querySelector(
                                                                    '[data-edited]'
                                                                )
                                                            ) {
                                                                const ed =
                                                                    document.createElement('span');
                                                                ed.className =
                                                                    'ms-1 fst-italic text-muted';
                                                                ed.setAttribute('data-edited', '1');
                                                                ed.textContent = '(edited)';
                                                                metaEl.appendChild(ed);
                                                            }
                                                        } catch (_) {}
                                                        try {
                                                            refreshPdfDirectChildrenMentionLines(
                                                                liRoot
                                                            );
                                                        } catch (_) {}
                                                    }
                                                } else {
                                                    currentBodyEl.textContent = newBody;
                                                    const liRoot =
                                                        currentBodyEl.closest('.list-group-item');
                                                    if (liRoot) {
                                                        liRoot.dataset.isReply = '0';
                                                        liRoot.dataset.mentions = '';
                                                        const auth = (
                                                            li.querySelector('.fw-semibold')
                                                                ?.textContent || ''
                                                        ).trim();
                                                        placeRepliesUnder(auth);
                                                        try {
                                                            const metaEl =
                                                                liRoot.querySelector('[data-meta]');
                                                            if (
                                                                metaEl &&
                                                                !metaEl.querySelector(
                                                                    '[data-edited]'
                                                                )
                                                            ) {
                                                                const ed =
                                                                    document.createElement('span');
                                                                ed.className =
                                                                    'ms-1 fst-italic text-muted';
                                                                ed.setAttribute('data-edited', '1');
                                                                ed.textContent = '(edited)';
                                                                metaEl.appendChild(ed);
                                                            }
                                                            refreshPdfDirectChildrenMentionLines(
                                                                liRoot
                                                            );
                                                        } catch (_) {}
                                                    }
                                                }
                                            }

                                            currentBodyEl.classList.remove('d-none');
                                            editForm.remove();
                                        } catch (err) {
                                            if (window.Swal)
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Update failed',
                                                    text: String((err && err.message) || err)
                                                });
                                            b.textContent = 'Save';
                                            b.disabled = false;
                                        }
                                    }
                                });
                            } else if (action === 'delete') {
                                let ok = true;
                                if (window.Swal && Swal.fire) {
                                    const ret = await Swal.fire({
                                        title: 'Delete comment?',
                                        text: 'This cannot be undone.',
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonColor: '#dc3545',
                                        confirmButtonText: 'Delete'
                                    });
                                    ok = !!ret.isConfirmed;
                                } else {
                                    console.error('SweetAlert2 not loaded');
                                    ok = false;
                                }
                                if (!ok) return;
                                try {
                                    const res = await fetch(COMMENTS_API, {
                                        method: 'DELETE',
                                        credentials: 'include',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({ id: cid })
                                    });
                                    const data = await res.json().catch(() => null);
                                    if (!res.ok || !data || data.success === false)
                                        throw new Error(
                                            (data && data.message) ||
                                                `Failed to delete (${res.status})`
                                        );
                                    // Remove this comment and ALL of its descendants.
                                    // Primary: use parent_id ancestry via isDescendantOf().
                                    // Fallback: also remove contiguous replies whose visual indent is deeper than the deleted item's indent.
                                    const selfId = parseInt(li.dataset.id || '0', 10) || 0;
                                    let removed = 1;
                                    try {
                                        const basePad =
                                            parseInt(
                                                (li.style.paddingLeft || '0').replace('px', ''),
                                                10
                                            ) || 0;
                                        // Pass 1: remove by ancestry anywhere in the list (covers non-contiguous cases)
                                        if (selfId) {
                                            Array.from(
                                                listEl.querySelectorAll('.list-group-item')
                                            ).forEach((el) => {
                                                if (
                                                    el !== li &&
                                                    el.dataset.isReply === '1' &&
                                                    isDescendantOf(el, selfId)
                                                ) {
                                                    el.remove();
                                                    removed++;
                                                }
                                            });
                                        }
                                        // Pass 2: forward-scan to remove any remaining visually nested descendants (legacy replies without parentId)
                                        let cursor = li.nextElementSibling;
                                        while (
                                            cursor &&
                                            cursor.classList &&
                                            cursor.classList.contains('list-group-item')
                                        ) {
                                            if (cursor.dataset.isReply === '1') {
                                                const pad =
                                                    parseInt(
                                                        (cursor.style.paddingLeft || '0').replace(
                                                            'px',
                                                            ''
                                                        ),
                                                        10
                                                    ) || 0;
                                                if (
                                                    (selfId && isDescendantOf(cursor, selfId)) ||
                                                    pad > basePad
                                                ) {
                                                    const next = cursor.nextElementSibling;
                                                    cursor.remove();
                                                    removed++;
                                                    cursor = next;
                                                    continue;
                                                }
                                            }
                                            break;
                                        }
                                    } catch (_) {}
                                    // Remove the selected item
                                    // Keep reference to its parent element to update toggle afterwards
                                    let ancestorParent = null;
                                    try {
                                        const pid = parseInt(li.dataset.parentId || '0', 10) || 0;
                                        if (pid)
                                            ancestorParent = listEl.querySelector(
                                                `.list-group-item[data-id="${String(pid)}"]`
                                            );
                                    } catch (_) {}
                                    li.remove();
                                    total = Math.max(0, total - removed);
                                    if (countEl)
                                        countEl.textContent = total
                                            ? `${total} comment${total === 1 ? '' : 's'}`
                                            : '';
                                    // Update toggle on ancestor parent if present
                                    if (ancestorParent) {
                                        try {
                                            updateToggleForParent(ancestorParent);
                                        } catch (_) {}
                                    }
                                } catch (err) {
                                    if (window.Swal)
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Delete failed',
                                            text: String((err && err.message) || err)
                                        });
                                }
                            } else if (action === 'reply') {
                                if (textarea) {
                                    const authorEl = li.querySelector('.fw-semibold');
                                    const author = authorEl
                                        ? (authorEl.textContent || '').trim()
                                        : '';
                                    const mention = author ? `@${author} ` : '';
                                    const cur = textarea.value || '';
                                    textarea.value = cur ? cur + '\n' + mention : mention;
                                    // Remember the explicit reply target for precise placement once submitted
                                    replyTargetAuthor = author;
                                    // Threading: reply directly to the clicked comment (supports multi-level nesting)
                                    replyParentId = parseInt(li.dataset.id || '0', 10) || 0;
                                    textarea.focus();
                                }
                            }
                        });
                    }

                    loadComments(1, false);
                }

                body.innerHTML = `
          <div data-pdf-shell>
            <div data-pdf-left>
              <div data-pdf-wrapper>
                <div data-pdf-inner class="is-width-full">
                  <iframe data-pdf-iframe src="${viewerUrl}" title="PDF" loading="lazy"></iframe>
                </div>
              </div>
            </div>
          </div>`;
                // Comments and extra sidebar controls removed per request
                // Trigger live refresh after PDF iframe finishes loading (view action)
                try {
                    const iframe = modalEl.querySelector('iframe');
                    if (iframe) {
                        iframe.addEventListener(
                            'load',
                            () => {
                                setTimeout(() => {
                                    try {
                                        if (typeof loadRecentActivity === 'function')
                                            loadRecentActivity();
                                        if (typeof loadStats === 'function') loadStats();
                                    } catch (_) {}
                                }, 1500);
                            },
                            { once: true }
                        );
                    }
                } catch (_) {}
                // Duplicate download warning (PDF)
                try {
                    const rid = parseInt(item?.id || 0, 10);
                    const btn = modalEl.querySelector('[data-download-btn]');
                    if (rid > 0 && btn) {
                        const readCookie = (name) => {
                            try {
                                return (
                                    document.cookie
                                        .split('; ')
                                        .find((row) => row.startsWith(name + '='))
                                        ?.split('=')[1] || ''
                                );
                            } catch (_) {
                                return '';
                            }
                        };
                        const sessionId = readCookie('PHPSESSID') || 'default';
                        const storeKey = `resources.downloaded.${sessionId}`;
                        const getSet = () => {
                            try {
                                return new Set(
                                    JSON.parse(localStorage.getItem(storeKey) || '[]').map(String)
                                );
                            } catch (_) {
                                return new Set();
                            }
                        };
                        const saveSet = (set) => {
                            try {
                                localStorage.setItem(storeKey, JSON.stringify(Array.from(set)));
                            } catch (_) {}
                        };
                        const triggerDownload = () => {
                            const href = btn.getAttribute('href');
                            if (!href) return;
                            // PDF uses target _blank; preserve behavior
                            const target = btn.getAttribute('target');
                            if (target === '_blank') {
                                try {
                                    window.open(href, '_blank', 'noopener');
                                } catch (_) {
                                    window.open(href, '_blank');
                                }
                            } else {
                                // fallback: create a temp link
                                const a = document.createElement('a');
                                a.href = href;
                                a.target = target || '';
                                try {
                                    a.rel = 'noopener';
                                } catch (_) {}
                                document.body.appendChild(a);
                                a.click();
                                a.remove();
                            }
                        };
                        btn.addEventListener(
                            'click',
                            async (e) => {
                                e.preventDefault();
                                const set = getSet();
                                const key = String(rid);
                                const already = set.has(key);
                                const proceed = async () => {
                                    set.add(key);
                                    saveSet(set);
                                    triggerDownload();
                                };
                                if (!already) {
                                    await proceed();
                                    return;
                                }
                                let ok = true;
                                if (window.Swal && Swal.fire) {
                                    const ret = await Swal.fire({
                                        title: 'Download again?',
                                        text: 'You already downloaded this resource in this session.',
                                        icon: 'question',
                                        showCancelButton: true,
                                        confirmButtonText: 'Download again',
                                        cancelButtonText: 'Cancel'
                                    });
                                    ok = !!ret.isConfirmed;
                                } else {
                                    console.error('SweetAlert2 not loaded');
                                    ok = false;
                                }
                                if (ok) {
                                    await proceed();
                                }
                            },
                            { once: false }
                        );
                    }
                } catch (_) {}
            }
            const modal = new bootstrap.Modal(modalEl);
            // Normalize dialog position and body sizing
            try {
                const dlg = modalEl.querySelector('.modal-dialog');
                if (dlg) {
                    if (!dlg.classList.contains('modal-dialog-centered'))
                        dlg.classList.add('modal-dialog-centered');
                    // Use normal width for PDF modal
                    dlg.classList.add('is-modal-normal');
                }
                const mb = modalEl.querySelector('.modal-body');
                if (mb) {
                    mb.style.minHeight = '';
                }
            } catch (_) {}
            modal.show();
            modalEl.addEventListener(
                'hidden.bs.modal',
                () => {
                    const body = modalEl.querySelector('.modal-body');
                    if (body)
                        body.innerHTML =
                            '<div class="text-center text-muted">PDF viewer will appear here.</div>';
                },
                { once: true }
            );
        }

        let videoProgressTimer = null;
        let plyrPlayer = null;
        function openVideoModal(title, item) {
            const modalEl = document.getElementById('videoPlayerModal');
            if (!modalEl) {
                try {
                    console.error('[Resources] videoPlayerModal not found');
                } catch (_) {}
                return;
            }
            if (!window.bootstrap) {
                try {
                    console.error('[Resources] Bootstrap not loaded; modal cannot be shown');
                } catch (_) {}
                return;
            }
            const t = modalEl.querySelector('.modal-title');
            if (t) t.textContent = title || 'Video Player';
            // Saved toggle injection moved below (into metadata actions) to place it beside the title/description

            const body = modalEl.querySelector('.modal-body');
            if (!body) return;
            // Determine preferred skip step (seconds)
            const allowedSkipSteps = [5, 10, 15, 30];
            let skipStepSec = parseInt(localStorage.getItem('resources.skipStepSec') || '10', 10);
            if (!allowedSkipSteps.includes(skipStepSec)) skipStepSec = 10;

            // Inject lightweight CSS for overlay animations once
            function ensureSkipAnimStyles() {
                let style = document.getElementById('resources-overlay-anim-styles');
                if (!style) {
                    style = document.createElement('style');
                    style.id = 'resources-overlay-anim-styles';
                    document.head.appendChild(style);
                }
                style.textContent = `
          /* Base fade for overlays */
          .skip-overlay { transition: opacity 180ms ease; }
          /* Netflix-like plate: pop + arrow sweep */
          @keyframes plate-pop { 0% { transform: scale(0.92); } 60% { transform: scale(1.08); } 100% { transform: scale(1); } }
          /* Right side: rotate clockwise */
          @keyframes arrow-sweep-right { 0% { transform: rotate(0deg); opacity: 0.75; } 100% { transform: rotate(26deg); opacity: 1; } }
          /* Left side: preserve flip and rotate counter-clockwise so the sweep starts at the left */
          @keyframes arrow-sweep-left { 0% { transform: scaleX(-1) rotate(0deg); opacity: 0.75; } 100% { transform: scaleX(-1) rotate(-26deg); opacity: 1; } }
          .skip-plate .plate.anim-pop { animation: plate-pop 180ms ease-out; }
          /* Default (right) */
          .skip-plate .arrow.anim-sweep { animation: arrow-sweep-right 180ms ease-out; transform-origin: 50% 50%; }
          /* Override for left */
          .skip-plate.dir-left .arrow.anim-sweep { animation: arrow-sweep-left 180ms ease-out; transform-origin: 50% 50%; }
          /* Subtle side wash pulse on skip (non-obstructive) */
          @keyframes side-wash-pulse { 0% { opacity: 0; } 30% { opacity: 0.45; } 60% { opacity: 0.32; } 100% { opacity: 0; } }
          .skip-wash.anim-wash { animation: side-wash-pulse 210ms ease-out; }
          /* Edge strobe flash on each skip */
          @keyframes edge-strobe { 0% { opacity: 0; } 20% { opacity: 0.55; } 60% { opacity: 0.18; } 100% { opacity: 0; } }
          .skip-strobe.anim-strobe { animation: edge-strobe 220ms ease-out; }
          @media (prefers-reduced-motion: reduce) {
            .skip-plate .plate.anim-pop, .skip-plate .arrow.anim-sweep, .skip-wash.anim-wash, .skip-strobe.anim-strobe { animation: none !important; }
          }
        `;
            }
            ensureSkipAnimStyles();

            // Inject theme + sizing styles (scoped to the video wrapper) once
            function ensureVideoThemeStyles() {
                let style = document.getElementById('resources-video-theme-styles');
                const css = `
          /* Sizing + theme variables scoped to the video area */
          .video-wrapper {
            /* Viewport + safe-area aware sizing */
            --safe-top: env(safe-area-inset-top, 0px);
            --safe-right: env(safe-area-inset-right, 0px);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
            --safe-left: env(safe-area-inset-left, 0px);
            /* Player max bounds */
            --player-max-w: min(96vw, 1280px);
            --player-max-h: calc(100svh - var(--safe-top) - var(--safe-bottom) - 12px);
            --player-aspect: 16/9;

            --skip-bubble-size: clamp(100px, 15vmin, 200px);
            /* Dark theme defaults */
            --skip-plate-bg: rgba(0,0,0,0.35);
            --skip-plate-ring: rgba(255,255,255,0.22);
            --skip-plate-num: #198754;
            --skip-plate-icon: #198754;
            --skip-accent: #198754; /* Bootstrap success */
            --plyr-accent: var(--skip-accent);
            display: inline-block; /* shrink-wrap to player height */
          }
          /* Video modal layout adjustments */
          #videoPlayerModal .modal-dialog {
            margin-left: auto !important;
            margin-right: auto !important;
            max-width: min(
              calc(100vw - (24px + env(safe-area-inset-right, 0px) + env(safe-area-inset-left, 0px))),
              1280px
            ) !important;
          }
          /* Ensure no gap in fullscreen */
          #videoPlayerModal .modal-dialog.modal-fullscreen { margin: 0 !important; max-width: 100% !important; width: 100% !important; }
          #videoPlayerModal .modal-body { padding: 0; flex: 0 0 auto; }
          #videoPlayerModal .modal-body [data-download-bar] { display: none; }
          /* Green header across all sizes */
          #videoPlayerModal .modal-header { background: var(--bs-success) !important; color: #fff !important; border-bottom: 0; }
          #videoPlayerModal .modal-header .modal-title { color: inherit; }
          #videoPlayerModal .modal-header .btn-close { filter: invert(1) grayscale(1); opacity: .9; }
          #videoPlayerModal .modal-header .btn-close:hover { opacity: 1; }
          /* Baseline (all sizes): enforce consistent container aspect ratio and size */
          .video-wrapper {
            width: 100%;
            max-width: var(--player-max-w);
            max-height: var(--player-max-h);
            aspect-ratio: var(--player-aspect);
            margin-inline: auto;
            background: #000;
            border-radius: clamp(4px, 1.6vmin, 12px);
          }
          .video-wrapper .plyr,
          .video-wrapper .plyr__video-wrapper,
          .video-wrapper video {
            display: block;
            width: 100%;
            height: 100%;
            background: #000;
            border-radius: inherit;
          }
          .video-wrapper video { object-fit: contain; }
          /* Skip overlay plate design (green ring + curved arrow + centered number) */
          .video-wrapper .skip-overlay { pointer-events: none; }
          .video-wrapper .skip-plate { width: var(--skip-bubble-size); height: var(--skip-bubble-size); }
          .video-wrapper .skip-plate .plate {
            position: relative;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: var(--skip-plate-bg);
            border: 3px solid var(--skip-plate-ring);
            box-shadow: 0 8px 24px rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
          }
          .video-wrapper .skip-plate .value {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: var(--skip-accent);
            line-height: 0; /* remove extra leading from inline line box */
            text-shadow: 0 2px 6px rgba(0,0,0,0.4);
            z-index: 2;
            pointer-events: none; /* ensure overlays never intercept clicks */
            width: auto; height: auto;
          }
          .video-wrapper .skip-plate .value .num {
            font-size: calc(var(--skip-bubble-size) * 0.24);
            line-height: 1;
            transform: translateY(4%);
          }
          /* Slightly reduce size when showing two-digit amounts (e.g., 10, 15, 30) */
          .video-wrapper .skip-plate .value .num.two-digit {
            font-size: calc(var(--skip-bubble-size) * 0.14);
            letter-spacing: -0.01em;
          }
          /* When two-digit, append 's' directly to the number and hide the separate unit for tighter spacing */
          .video-wrapper .skip-plate .value .num.two-digit::after {
            content: 's';
            display: inline-block;
            margin-left: 0.075em;
            color: var(--skip-accent);
            /* Keep the unit same size as the digits in two-digit mode */
            font-size: 1em;
            line-height: 1;
          }
          .video-wrapper .skip-plate .value .num.two-digit + .unit { display: none !important; }
          .video-wrapper .skip-plate .value .unit {
            font-size: calc(var(--skip-bubble-size) * 0.16);
            margin-left: 0.075em;
            color: var(--skip-accent);
            opacity: 1;
            line-height: 1;
          }
          .video-wrapper .skip-plate .arrow {
            position: absolute;
            inset: 0;
            padding: 8%;
            opacity: 0.95;
            filter: drop-shadow(0 2px 2px rgba(0,0,0,0.35));
            z-index: 1;
          }
          .video-wrapper .skip-plate .arrow path { stroke: var(--skip-accent); }
          .video-wrapper .skip-plate.dir-left .arrow { transform: scaleX(-1); }
          /* Side wash + edge strobe base layers */
          .video-wrapper .skip-wash,
          .video-wrapper .skip-strobe {
            position: absolute;
            top: 0; bottom: 0;
            pointer-events: none;
            opacity: 0;
          }
          /* Side wash: angled translucent gradient to reinforce direction */
          .video-wrapper .skip-wash { width: 40%; mix-blend-mode: screen; }
          .video-wrapper .skip-wash-left { left: 0; transform: skewX(-8deg); background: linear-gradient(90deg, rgba(25,135,84,0.00) 0%, rgba(25,135,84,0.18) 60%, rgba(25,135,84,0.00) 100%); }
          .video-wrapper .skip-wash-right { right: 0; transform: skewX(8deg); background: linear-gradient(270deg, rgba(25,135,84,0.00) 0%, rgba(25,135,84,0.18) 60%, rgba(25,135,84,0.00) 100%); }
          /* Edge strobe: quick thin flash at edges */
          .video-wrapper .skip-strobe { width: 2px; background: var(--skip-accent); mix-blend-mode: screen; }
          .video-wrapper .skip-strobe-left { left: 0; }
          .video-wrapper .skip-strobe-right { right: 0; }
          /* Collapse Plyr's ratio wrapper to the actual container height to avoid extra black area */
          .video-wrapper .plyr__video-wrapper { padding-bottom: 0 !important; position: static !important; }

          /* Playback panel: Speed slider green accent styling */
          .video-wrapper [data-playback-panel] #pbSpeed { accent-color: var(--plyr-accent); }
          .video-wrapper [data-playback-panel] #pbSpeed:focus-visible {
            outline: 2px solid var(--plyr-accent);
            outline-offset: 2px;
          }
          /* WebKit thumb + track */
          .video-wrapper [data-playback-panel] #pbSpeed::-webkit-slider-thumb {
            background-color: var(--plyr-accent);
            border: 2px solid var(--plyr-accent);
          }
          .video-wrapper [data-playback-panel] #pbSpeed:focus::-webkit-slider-thumb {
            box-shadow: 0 0 0 .25rem rgba(25, 135, 84, 0.25);
          }
          .video-wrapper [data-playback-panel] #pbSpeed::-webkit-slider-runnable-track {
            background-color: rgba(25, 135, 84, 0.22);
          }
          /* Firefox thumb + track */
          .video-wrapper [data-playback-panel] #pbSpeed::-moz-range-thumb {
            background-color: var(--plyr-accent);
            border: 2px solid var(--plyr-accent);
          }
          .video-wrapper [data-playback-panel] #pbSpeed:focus::-moz-range-thumb {
            box-shadow: 0 0 0 .25rem rgba(25, 135, 84, 0.25);
          }
          .video-wrapper [data-playback-panel] #pbSpeed::-moz-range-track {
            background-color: rgba(25, 135, 84, 0.22);
          }

          /* Phone sizes only (portrait width <=640px OR short height <=560px) */
          @media (max-width: 640px), (max-height: 560px) {
            .video-wrapper {
              max-width: var(--player-max-w);
              max-height: var(--player-max-h);
              aspect-ratio: var(--player-aspect);
              margin-inline: auto;
            }
            .video-wrapper .plyr,
            .video-wrapper .plyr__video-wrapper,
            .video-wrapper video { height: 100%; }

            /* Eliminate white gap on small screens: zero modal padding and use full safe-area height */
            #videoPlayerModal .modal-content { background: #000; }
            #videoPlayerModal .modal-body { padding: 0; background: #000; flex: 0 0 auto; }
            #videoPlayerModal .modal-dialog {
              /* Center with safe-area aware width */
              margin-left: auto !important;
              margin-right: auto !important;
              max-width: calc(100vw - (24px + env(safe-area-inset-right, 0px) + env(safe-area-inset-left, 0px))) !important;
            }
            .video-wrapper { --player-max-h: calc(100svh - var(--safe-top) - var(--safe-bottom)); }

            /* Immersive: allow full viewport usage while respecting safe areas */
            .video-wrapper.is-immersive {
              width: calc(100vw - (var(--safe-left) + var(--safe-right)));
              height: calc(100svh - var(--safe-top) - var(--safe-bottom));
              max-width: none;
              max-height: none;
              aspect-ratio: auto; /* container sets explicit height in immersive */
            }
            .video-wrapper.is-immersive .plyr,
            .video-wrapper.is-immersive .plyr__video-wrapper,
            .video-wrapper.is-immersive video {
              width: 100%;
              height: 100%;
            }
          }

          /* Video metadata panel (YouTube-like details) */
          .video-metadata-panel {
            max-width: var(--player-max-w);
            margin-inline: auto;
            background-color: var(--bs-body-bg);
            border: 1px solid var(--bs-border-color);
            border-radius: .375rem;
            box-shadow: var(--bs-card-box-shadow, 0 2px 10px rgba(0,0,0,0.05));
            color: var(--bs-body-color);
          }
          .video-metadata-panel h5 {
            margin-bottom: .5rem;
            font-weight: 600;
          }
          .video-metadata-panel p {
            margin-bottom: 1rem;
          }
          .video-metadata-panel ul {
            margin-bottom: 0;
          }
          .video-metadata-panel .meta-label { color: var(--bs-secondary-color, #6c757d); }
          .video-metadata-panel .meta-actions { display:flex; gap:.5rem; flex-wrap:wrap; }
          @media (max-width: 640px) {
            .video-metadata-panel { padding: 1rem; font-size: .9rem; }
          }
        `;
                if (!style) {
                    style = document.createElement('style');
                    style.id = 'resources-video-theme-styles';
                    document.head.appendChild(style);
                }
                style.textContent = css;
            }
            ensureVideoThemeStyles();

            body.innerHTML = `
        <div class="video-wrapper position-relative">
          <div class="video-spinner d-flex align-items-center justify-content-center position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75" style="z-index:10">
            <div class="spinner-border text-light" role="status"><span class="visually-hidden">Loading…</span></div>
          </div>
          <video id="resourceVideo" controls playsinline poster="${item.thumbnail_path || ''}" tabindex="0">
            Your browser does not support the video tag.
          </video>
          <!-- Subtle, angled side-wash layers for skip feedback -->
          <div class="skip-wash skip-wash-left d-none"></div>
          <div class="skip-wash skip-wash-right d-none"></div>
          <!-- Edge strobe flash per skip -->
          <div class="skip-strobe skip-strobe-left d-none"></div>
          <div class="skip-strobe skip-strobe-right d-none"></div>
          <!-- Netflix-like skip overlays: translucent plate with curved arrow + per-step number -->
          <div class="skip-overlay skip-overlay-left position-absolute d-none" data-base-transform="translate(-50%, -50%)" style="z-index:20; pointer-events:none; display:flex; align-items:center; justify-content:center; top:50%; left:15%; transform: translate(-50%, -50%); opacity:0;">
            <div class="skip-plate dir-left">
              <div class="plate">
                <svg class="arrow" viewBox="0 0 100 100" width="100%" height="100%" aria-hidden="true">
                  <path d="M72 50a22 22 0 1 1-8.5-17.3" fill="none" stroke-width="6" stroke-linecap="round"/>
                  <path d="M65 30l12 2l-8 9" fill="none" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <div class="value"><span class="num">${skipStepSec}</span><span class="unit">s</span></div>
              </div>
            </div>
          </div>
          <div class="skip-overlay skip-overlay-right position-absolute d-none" data-base-transform="translate(50%, -50%)" style="z-index:20; pointer-events:none; display:flex; align-items:center; justify-content:center; top:50%; right:15%; transform: translate(50%, -50%); opacity:0;">
            <div class="skip-plate">
              <div class="plate">
                <svg class="arrow" viewBox="0 0 100 100" width="100%" height="100%" aria-hidden="true">
                  <path d="M72 50a22 22 0 1 1-8.5-17.3" fill="none" stroke-width="6" stroke-linecap="round"/>
                  <path d="M65 30l12 2l-8 9" fill="none" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <div class="value"><span class="num">${skipStepSec}</span><span class="unit">s</span></div>
              </div>
            </div>
          </div>
          <!-- Screen reader live region for skip announcements -->
          <div class="visually-hidden" aria-live="polite" data-sr-skip></div>
          <!-- Screen reader live region (reserved) -->
          <div class="visually-hidden" aria-live="polite" data-sr-qa></div>
        </div>
        <div class="video-metadata-panel card mt-3 p-3" role="region" aria-label="Video details">
          <div class="d-flex align-items-start justify-content-between gap-2 flex-wrap">
            <div class="flex-grow-1">
              <h5 class="mb-1">${(item.title || '').toString()}</h5>
              ${item.description ? `<p class="mb-2">${String(item.description)}</p>` : ''}
            </div>
            <div class="meta-actions d-flex align-items-center justify-content-end flex-wrap gap-2">
              <!-- Controls removed per request: no Download or Save in modal header -->
              <div data-modal-submenu></div>
            </div>
          </div>
          <ul class="list-unstyled small text-muted mb-0 mt-2">
            ${(() => {
                const d = parseInt(item.duration_seconds || 0, 10);
                return d
                    ? `<li><span class="meta-label">Duration:</span> ${humanDuration(d)}</li>`
                    : '';
            })()}
            ${(() => {
                const sz = parseInt(item.size_bytes || 0, 10);
                return sz
                    ? `<li><span class="meta-label">Size:</span> ${humanFileSize(sz)}</li>`
                    : '';
            })()}
            ${(() => {
                const cd = parseDate(item.created_at);
                return cd
                    ? `<li><span class="meta-label">Created:</span> ${formatDate(cd)}</li>`
                    : '';
            })()}
          </ul>
        </div>
        <div class="card mt-3 p-3 comments-panel" data-comments data-resource-id="${String(item.id)}">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="mb-0">Comments</h6>
            <small class="text-muted" data-comments-count></small>
          </div>
          <div class="list-group small mb-3" data-comments-list></div>
          <div class="d-grid mb-2"><button type="button" class="btn btn-outline-secondary btn-sm d-none" data-load-more>Load more</button></div>
          <form data-comment-form class="d-flex gap-2 align-items-start">
            <textarea class="form-control" rows="2" maxlength="5000" placeholder="Add a comment..."></textarea>
            <button type="submit" class="btn btn-success">Post</button>
          </form>
        </div>
      `;
            // Per request: do not inject Saved toggle into the Video modal header
            try {
                const actionsContainer = body.querySelector(
                    '.video-metadata-panel .meta-actions [data-modal-submenu]'
                );
                if (actionsContainer) actionsContainer.innerHTML = '';
            } catch (_) {}
            // Initialize tooltips for Download controls
            try {
                if (window.bootstrap && bootstrap.Tooltip) {
                    const tooltipEls = modalEl.querySelectorAll('[data-bs-toggle="tooltip"]');
                    const tooltipInstances = Array.from(tooltipEls).map(
                        (el) => new bootstrap.Tooltip(el)
                    );
                    modalEl.addEventListener(
                        'hide.bs.modal',
                        () => {
                            try {
                                tooltipInstances.forEach((inst) => {
                                    try {
                                        inst.dispose();
                                    } catch (_) {}
                                });
                            } catch (_) {}
                        },
                        { once: true }
                    );
                }
            } catch (_) {}
            // Duplicate download warning (Video)
            try {
                const rid = parseInt(item?.id || 0, 10);
                const btn = modalEl.querySelector('[data-download-btn]');
                if (rid > 0 && btn) {
                    const readCookie = (name) => {
                        try {
                            return (
                                document.cookie
                                    .split('; ')
                                    .find((row) => row.startsWith(name + '='))
                                    ?.split('=')[1] || ''
                            );
                        } catch (_) {
                            return '';
                        }
                    };
                    const sessionId = readCookie('PHPSESSID') || 'default';
                    const storeKey = `resources.downloaded.${sessionId}`;
                    const getSet = () => {
                        try {
                            return new Set(
                                JSON.parse(localStorage.getItem(storeKey) || '[]').map(String)
                            );
                        } catch (_) {
                            return new Set();
                        }
                    };
                    const saveSet = (set) => {
                        try {
                            localStorage.setItem(storeKey, JSON.stringify(Array.from(set)));
                        } catch (_) {}
                    };
                    const triggerDownload = () => {
                        const href = btn.getAttribute('href');
                        if (!href) return;
                        const a = document.createElement('a');
                        a.href = href;
                        // preserve download attribute for filename hints
                        const dl = btn.getAttribute('download');
                        if (dl != null) a.setAttribute('download', dl);
                        try {
                            a.rel = 'noopener';
                        } catch (_) {}
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                    };
                    btn.addEventListener(
                        'click',
                        async (e) => {
                            e.preventDefault();
                            const set = getSet();
                            const key = String(rid);
                            const already = set.has(key);
                            const proceed = async () => {
                                set.add(key);
                                saveSet(set);
                                triggerDownload();
                                try {
                                    if (typeof loadRecentActivity === 'function')
                                        loadRecentActivity();
                                    if (typeof loadStats === 'function') loadStats();
                                } catch (_) {}
                            };
                            if (!already) {
                                await proceed();
                                return;
                            }
                            let ok = true;
                            if (window.Swal && Swal.fire) {
                                const ret = await Swal.fire({
                                    title: 'Download again?',
                                    text: 'You already downloaded this resource in this session.',
                                    icon: 'question',
                                    showCancelButton: true,
                                    confirmButtonText: 'Download again',
                                    cancelButtonText: 'Cancel'
                                });
                                ok = !!ret.isConfirmed;
                            } else {
                                console.error('SweetAlert2 not loaded');
                                ok = false;
                            }
                            if (ok) {
                                await proceed();
                            }
                        },
                        { once: false }
                    );
                }
            } catch (_) {}
            // Comments: loader + actions
            (function initCommentsInVideo() {
                const COMMENTS_API = '/NewFolder/student/backend/api/resource_comments.php';
                const REACTIONS_API =
                    '/NewFolder/student/backend/api/resource_comment_reactions.php';
                const panel = modalEl.querySelector('[data-comments]');
                if (!panel) return;
                const ridAttr = panel.getAttribute('data-resource-id');
                const rid = parseInt(ridAttr || item.id || 0, 10);
                if (!rid) return;
                const listEl = panel.querySelector('[data-comments-list]');
                const countEl = panel.querySelector('[data-comments-count]');
                const loadMoreBtn = panel.querySelector('[data-load-more]');
                const form = panel.querySelector('[data-comment-form]');
                const textarea = form ? form.querySelector('textarea') : null;
                // Track explicit reply target for precise placement after submit
                let replyTargetAuthor = '';
                let replyParentId = 0;
                let page = 1,
                    totalPages = 1,
                    loading = false,
                    total = 0;

                // Poll interval for auto-refresh
                let pollInterval = null;
                try {
                    // Clear previous interval if any
                    if (panel._pollInterval) clearInterval(panel._pollInterval);
                    panel._pollInterval = setInterval(() => {
                        // Skip refresh if user is editing or typing in main box
                        if (
                            document.activeElement &&
                            (document.activeElement === textarea ||
                                panel.querySelector('.edit-form'))
                        )
                            return;
                        if (loading) return;
                        // Silent refresh of current view
                        loadComments(1, false, true);
                    }, 3000);
                    pollInterval = panel._pollInterval;
                    // Clean up on modal hide
                    modalEl.addEventListener(
                        'hide.bs.modal',
                        () => {
                            if (pollInterval) clearInterval(pollInterval);
                        },
                        { once: true }
                    );
                } catch (_) {}

                // Helper: Initials generator for student (Already defined globally)
                // const getStudentInitials = ...;

                const fmtDate = (iso) => {
                    try {
                        const d = parseDate(iso);
                        return d ? formatDateTime(d) : '';
                    } catch (_) {
                        return '';
                    }
                };

                const normalizeName = (s) =>
                    String(s || '')
                        .toLowerCase()
                        .replace(/[@#]+/g, '')
                        .replace(/[^a-z0-9]+/g, ' ')
                        .trim();

                const escapeRegExp = (str) => String(str).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const namesMatch = (a, b) => {
                    const na = normalizeName(a);
                    const nb = normalizeName(b);
                    if (!na || !nb) return false;
                    return (
                        na === nb ||
                        na.startsWith(nb) ||
                        nb.startsWith(na) ||
                        na.includes(nb) ||
                        nb.includes(na)
                    );
                };

                function refreshVideoChildMentions(parentEl) {
                    try {
                        if (!parentEl || !listEl) return;
                        const pid = parseInt(parentEl.dataset.id || '0', 10) || 0;
                        if (!pid) return;
                        const pBody = parentEl.querySelector('[data-comment-body]');
                        const pName = (
                            parentEl.querySelector('.fw-semibold')?.textContent || ''
                        ).trim();
                        let parentExcerpt = '';
                        if (pBody) {
                            const mention = pBody.querySelector('[data-mention-line]');
                            if (mention) {
                                let n = mention.nextSibling,
                                    msg = '';
                                while (n) {
                                    const t = (n.textContent || '').replace(/\s+/g, ' ').trim();
                                    if (t) {
                                        msg = t;
                                        break;
                                    }
                                    n = n.nextSibling;
                                }
                                if (!msg && mention.nextElementSibling)
                                    msg = mention.nextElementSibling.textContent || '';
                                if (msg)
                                    parentExcerpt = msg
                                        .replace(/^\s*Replying to\b[^\n]*/i, '')
                                        .replace(/\s+/g, ' ')
                                        .trim()
                                        .slice(0, 120);
                            } else {
                                let raw = (pBody.textContent || '').replace(/\r/g, '');
                                raw = raw.replace(/^\s*Replying to\b[^\n]*/i, '');
                                parentExcerpt = raw.replace(/\s+/g, ' ').trim().slice(0, 120);
                            }
                        }
                        const children = Array.from(
                            listEl.querySelectorAll('.list-group-item')
                        ).filter(
                            (el) =>
                                el !== parentEl &&
                                el.dataset.isReply === '1' &&
                                parseInt(el.dataset.parentId || '0', 10) === pid
                        );

                        children.forEach((ch) => {
                            const body = ch.querySelector('[data-comment-body]');
                            if (!body) return;
                            let m = body.querySelector('[data-mention-line]');
                            if (!m) {
                                m = document.createElement('div');
                                m.className = 'text-muted small mb-1';
                                m.setAttribute('data-mention-line', '1');
                                m.textContent = 'Replying to ';
                                body.prepend(m);
                            } else {
                                m.innerHTML = '';
                                m.textContent = 'Replying to ';
                            }
                            const span = document.createElement('span');
                            span.className = 'mention-highlight';
                            span.textContent = '@' + pName;
                            m.appendChild(span);
                            if (parentExcerpt) {
                                const ex = document.createElement('span');
                                ex.className = 'ms-1 fst-italic';
                                ex.textContent = parentExcerpt;
                                m.appendChild(ex);
                            }
                        });
                    } catch (_) {}
                }

                // Depth-based indentation for nested replies (replies of replies, etc.)
                const baseIndent = 40; // px aligned with author name column
                const stepIndent = 28; // px per additional depth level
                function buildParentMap() {
                    const map = new Map();
                    try {
                        Array.from(listEl.querySelectorAll('.list-group-item')).forEach((el) => {
                            const id = parseInt(el.dataset.id || '0', 10);
                            const pid = parseInt(el.dataset.parentId || '0', 10) || 0;
                            if (id) map.set(id, pid);
                        });
                    } catch (_) {}
                    return map;
                }
                function getRootParentEl(el) {
                    try {
                        if (!el || !listEl) return el;
                        let current = el;
                        let pid = parseInt(current.dataset.parentId || '0', 10) || 0;
                        const guard = new Set();
                        while (pid) {
                            if (guard.has(pid)) break;
                            guard.add(pid);
                            const parentEl = listEl.querySelector(
                                `.list-group-item[data-id="${String(pid)}"]`
                            );
                            if (!parentEl) break;
                            current = parentEl;
                            pid = parseInt(current.dataset.parentId || '0', 10) || 0;
                        }
                        return current;
                    } catch (_) {
                        return el;
                    }
                }

                function getThreadOverlay() {
                    try {
                        if (!listEl) return null;
                        // Ensure the list container can host absolutely positioned children
                        if (getComputedStyle(listEl).position === 'static')
                            listEl.style.position = 'relative';
                        let overlay = listEl.querySelector('[data-thread-overlay]');
                        if (!overlay) {
                            overlay = document.createElement('div');
                            overlay.setAttribute('data-thread-overlay', '');
                            overlay.style.position = 'absolute';
                            overlay.style.left = '0';
                            overlay.style.top = '0';
                            overlay.style.width = '100%';
                            overlay.style.pointerEvents = 'none';
                            overlay.style.zIndex = '1';
                            listEl.appendChild(overlay);
                        }
                        // Stretch overlay to content height
                        overlay.style.height = listEl.scrollHeight + 'px';
                        return overlay;
                    } catch (_) {
                        return null;
                    }
                }
                function computeDepthFor(el) {
                    try {
                        const id = parseInt(el.dataset.id || '0', 10);
                        if (!id) return 0;
                        const map = buildParentMap();
                        let d = 0;
                        let cur = id;
                        const guard = new Set();
                        while (true) {
                            const p = map.get(cur) || 0;
                            if (!p || guard.has(p)) break;
                            guard.add(p);
                            d += 1;
                            cur = p;
                        }
                        return d; // 0 for top-level, 1 for direct reply, etc.
                    } catch (_) {
                        return 0;
                    }
                }
                function isDescendantOf(el, ancestorId) {
                    try {
                        if (!el || !ancestorId) return false;
                        const map = buildParentMap();
                        let cur = parseInt(el.dataset.id || '0', 10);
                        const guard = new Set([cur]);
                        while (true) {
                            const p = map.get(cur) || 0;
                            if (!p) return false;
                            if (p === ancestorId) return true;
                            if (guard.has(p)) return false;
                            guard.add(p);
                            cur = p;
                        }
                    } catch (_) {
                        return false;
                    }
                }
                function applyReplyIndent(li) {
                    try {
                        if (!li) return;
                        // Compute depth from parent chain if possible
                        let depth = computeDepthFor(li);
                        depth = Math.max(1, depth); // replies start at depth 1
                        const ml = baseIndent + stepIndent * (depth - 1);
                        li.classList.add('reply-align');
                        // Shift the header line (author name + timestamp) for replies
                        if (li.dataset.isReply === '1') {
                            const header = li.querySelector('.d-flex.align-items-start');
                            if (header) header.style.marginLeft = ml + 'px';
                        }
                        const body = li.querySelector('[data-comment-body]');
                        const acts = li.querySelector('.comment-actions');
                        if (body) body.style.marginLeft = ml + 'px';
                        if (acts) acts.style.marginLeft = ml + 'px';
                    } catch (_) {}
                }
                const extractMention = (text) => {
                    try {
                        const s = String(text || '');
                        const m = /^\s*@([^\s].*)/.exec(s);
                        if (!m) return '';
                        const after = m[1];
                        const tokens = after.split(/\s+/);
                        const authors = Array.from(
                            listEl ? listEl.querySelectorAll('.list-group-item') : []
                        )
                            .filter((el) => el.dataset.isReply !== '1')
                            .map((el) =>
                                (el.querySelector('.fw-semibold')?.textContent || '').trim()
                            )
                            .filter(Boolean);
                        let best = '';
                        let acc = '';
                        for (let i = 0; i < tokens.length; i++) {
                            const tok = tokens[i];
                            if (!tok) break;
                            acc = acc ? acc + ' ' + tok : tok;
                            // Stricter: accumulated tokens must be a PREFIX of an existing author
                            if (
                                authors.some((name) => {
                                    const A = normalizeName(name);
                                    const B = normalizeName(acc);
                                    return A === B || A.startsWith(B);
                                })
                            ) {
                                best = acc;
                            } else if (best) {
                                break;
                            }
                        }
                        if (best) return best.trim();
                        // Heuristic: collect name-like tokens only (capitalized or with comma/period/hyphen)
                        const nameTokens = [];
                        for (let i = 0; i < tokens.length; i++) {
                            const t = tokens[i];
                            if (!t) break;
                            const isNameLike = /[A-Z]/.test(t) || /[.,'-]/.test(t) || /,/.test(t);
                            if (isNameLike && /^[A-Za-z0-9][A-Za-z0-9.,'\-]*$/.test(t)) {
                                nameTokens.push(t);
                                if (nameTokens.length >= 4) break;
                            } else {
                                break;
                            }
                        }
                        return nameTokens.join(' ').trim();
                    } catch {
                        return '';
                    }
                };
                const placeReply = (li) => {
                    if (!li || !listEl) return;
                    const targetName = (li.dataset.mentions || '').trim();
                    if (!targetName) return;
                    const replyTs = parseInt(li.dataset.ts || '0', 10) || 0;
                    const items = Array.from(listEl.querySelectorAll('.list-group-item'));
                    const topLevel = items.filter((el) => el.dataset.isReply !== '1');
                    // Pick nearest older top-level comment by the mentioned author
                    let parent = null;
                    let bestTs = -Infinity;
                    topLevel.forEach((el) => {
                        const nm = el.querySelector('.fw-semibold');
                        const nameTxt = nm ? (nm.textContent || '').trim() : '';
                        if (!namesMatch(nameTxt, targetName)) return;
                        const ts = parseInt(el.dataset.ts || '0', 10) || 0;
                        if (ts <= replyTs && ts > bestTs) {
                            bestTs = ts;
                            parent = el;
                        }
                    });
                    // Fallback: if none older, choose the newest matching top-level
                    if (!parent) {
                        let newestTs = -Infinity;
                        topLevel.forEach((el) => {
                            const nm = el.querySelector('.fw-semibold');
                            const nameTxt = nm ? (nm.textContent || '').trim() : '';
                            if (!namesMatch(nameTxt, targetName)) return;
                            const ts = parseInt(el.dataset.ts || '0', 10) || 0;
                            if (ts > newestTs) {
                                newestTs = ts;
                                parent = el;
                            }
                        });
                    }
                    if (!parent) return;
                    let anchor = parent;
                    const authorName = (
                        parent.querySelector('.fw-semibold')?.textContent || ''
                    ).trim();
                    while (
                        anchor.nextElementSibling &&
                        anchor.nextElementSibling.dataset &&
                        anchor.nextElementSibling.dataset.isReply === '1' &&
                        namesMatch(anchor.nextElementSibling.dataset.mentions || '', authorName)
                    ) {
                        anchor = anchor.nextElementSibling;
                    }
                    if (anchor.nextElementSibling === liReply) return;
                    listEl.insertBefore(liReply, anchor.nextElementSibling);
                    // Visual nested hint: align reply under parent's name with depth-aware indent
                    try {
                        const parentDepth = Math.max(
                            0,
                            parseInt(parent.dataset.replyDepth || '0', 10)
                        );
                        liReply.dataset.replyDepth = String(parentDepth + 1);
                    } catch (_) {
                        liReply.dataset.replyDepth = '1';
                    }
                    applyReplyIndent(liReply);
                    // Honor collapse state of the parent
                    const collapsed = parent.dataset.repliesCollapsed === '1';
                    liReply.classList.toggle('d-none', collapsed);
                    // Ensure toggle exists/updated on the parent
                    updateToggleForParent(parent);
                    return true;
                };
                // Deterministic placement using parent_id when available
                function placeByParentId(liReply) {
                    if (!liReply || !listEl) return false;
                    const pid = parseInt(liReply.dataset.parentId || '0', 10);
                    if (!pid) return false;
                    const parent = listEl.querySelector(
                        `.list-group-item[data-id="${String(pid)}"]`
                    );
                    if (!parent) return false;
                    // Find last direct child (sibling) of this parent in DOM order
                    let siblings = Array.from(listEl.querySelectorAll('.list-group-item')).filter(
                        (el) =>
                            el.dataset &&
                            el.dataset.isReply === '1' &&
                            parseInt(el.dataset.parentId || '0', 10) === pid
                    );
                    // Keep DOM order
                    siblings = siblings.filter(Boolean);
                    let anchor = parent;
                    if (siblings.length > 0) {
                        let lastSibling = siblings[siblings.length - 1];
                        anchor = lastSibling;
                        // Advance anchor to the end of lastSibling's subtree only
                        let cur = lastSibling.nextElementSibling;
                        while (
                            cur &&
                            cur.classList &&
                            cur.classList.contains('list-group-item') &&
                            cur.dataset.isReply === '1' &&
                            isDescendantOf(cur, parseInt(lastSibling.dataset.id || '0', 10))
                        ) {
                            anchor = cur;
                            cur = cur.nextElementSibling;
                        }
                    }
                    if (anchor.nextElementSibling === liReply) return true;
                    listEl.insertBefore(liReply, anchor.nextElementSibling);
                    // Safety: if reply ended up before parent, re-insert right after parent
                    try {
                        const PRECEDING = Node.DOCUMENT_POSITION_PRECEDING;
                        if ((parent.compareDocumentPosition(liReply) & PRECEDING) !== 0) {
                            listEl.insertBefore(liReply, parent.nextElementSibling);
                        }
                    } catch (_) {}
                    // Visual nested hint: align reply under parent's name with depth-aware indent
                    applyReplyIndent(liReply);
                    // Honor collapse state of the parent
                    const collapsed = parent.dataset.repliesCollapsed === '1';
                    liReply.classList.toggle('d-none', collapsed);
                    updateToggleForParent(parent);
                    return true;
                }
                // Legacy placement using @mention parent author name
                function placeReplyLegacy(liReply) {
                    try {
                        if (!liReply || !listEl) return false;
                        const mention = (liReply.dataset.mentions || '').trim();
                        if (!mention) return false;
                        const parent = Array.from(listEl.querySelectorAll('.list-group-item')).find(
                            (el) =>
                                el.dataset.isReply !== '1' &&
                                namesMatch(
                                    (el.querySelector('.fw-semibold')?.textContent || '').trim(),
                                    mention
                                )
                        );
                        if (!parent) return false;
                        if (!liReply.dataset.parentId)
                            liReply.dataset.parentId = String(parent.dataset.id || '');
                        return placeByParentId(liReply);
                    } catch (_) {
                        return false;
                    }
                }
                const placeRepliesUnder = (authorName) => {
                    if (!authorName) return;
                    const replies = Array.from(listEl.querySelectorAll('.list-group-item')).filter(
                        (el) =>
                            el.dataset.isReply === '1' &&
                            namesMatch(el.dataset.mentions || '', authorName)
                    );
                    replies.forEach(placeReplyLegacy);
                    // Also ensure toggle exists/updated on the parent found on screen
                    const parent = Array.from(listEl.querySelectorAll('.list-group-item')).find(
                        (el) =>
                            el.dataset.isReply !== '1' &&
                            namesMatch(
                                (el.querySelector('.fw-semibold')?.textContent || '').trim(),
                                authorName
                            )
                    );
                    if (parent) updateToggleForParent(parent);
                };

                function countRepliesForParent(parent) {
                    const parentId = parseInt(parent.dataset.id || '0', 10);
                    if (parentId > 0) {
                        // Count ALL descendants (nested too) using isDescendantOf
                        return Array.from(listEl.querySelectorAll('.list-group-item')).filter(
                            (el) => el.dataset.isReply === '1' && isDescendantOf(el, parentId)
                        ).length;
                    }
                    // Fallback by author name if id is missing (legacy)
                    const authorName = (
                        parent.querySelector('.fw-semibold')?.textContent || ''
                    ).trim();
                    return Array.from(listEl.querySelectorAll('.list-group-item')).filter(
                        (el) =>
                            el.dataset.isReply === '1' &&
                            namesMatch(el.dataset.mentions || '', authorName)
                    ).length;
                }

                function ensureConnectorForParent(parent) {
                    // Deprecated: we now render a single under-avatar curve (see ensureUnderAvatarCurve)
                    return;
                }

                function ensureUnderAvatarCurve(parent) {
                    try {
                        if (!parent) return;
                        const target = getRootParentEl(parent) || parent;
                        const overlay = getThreadOverlay();
                        if (!overlay) return;
                        // Locate avatar or initials circle to position curve under it
                        const leftBox = target.querySelector('.d-flex.align-items-start');
                        const avatar = leftBox
                            ? leftBox.querySelector('img.rounded-circle') ||
                              leftBox.querySelector('span.rounded-circle')
                            : null;
                        const reacts = target.querySelector('.comment-actions');
                        const curve = document.createElement('span');
                        curve.className = 'thread-curve-under-avatar';
                        // Position: start under avatar, end at the toggle baseline
                        const baseLeft = 16; // fallback
                        let leftPx = baseLeft;
                        let topPx = 8; // just below avatar
                        let heightPx = 26; // will adjust to reach toggle
                        try {
                            if (avatar) {
                                const rect = avatar.getBoundingClientRect();
                                const baseRect = listEl.getBoundingClientRect();
                                leftPx = Math.max(
                                    8,
                                    Math.round(rect.left - baseRect.left + rect.width / 2 - 9)
                                );
                                topPx = Math.round(rect.top - baseRect.top + rect.height - 2);
                            }
                            if (reacts) {
                                const rRect = reacts.getBoundingClientRect();
                                const baseRect = listEl.getBoundingClientRect();
                                const bottomY = Math.round(rRect.top - baseRect.top + 10); // near text baseline of toggle
                                heightPx = Math.max(20, bottomY - topPx);
                            }
                        } catch (_) {}
                        curve.style.cssText = [
                            'position:absolute',
                            `left:${leftPx}px`,
                            `top:${topPx}px`,
                            'width:18px',
                            `height:${heightPx}px`,
                            'border-left:3px solid #198754',
                            'border-bottom:3px solid #198754',
                            'border-bottom-left-radius:12px',
                            'pointer-events:none'
                        ].join(';');
                        overlay.appendChild(curve);
                    } catch (_) {}
                }

                function ensureStackedRails(parent) {
                    try {
                        if (!parent || !listEl) return;
                        const target = getRootParentEl(parent) || parent;
                        const overlay = getThreadOverlay();
                        if (!overlay) return;
                        const rootId = parseInt(target.dataset.id || '0', 10);
                        const replies = Array.from(
                            listEl.querySelectorAll('.list-group-item')
                        ).filter(
                            (el) =>
                                el.dataset.isReply === '1' &&
                                isDescendantOf(el, rootId) &&
                                !el.classList.contains('d-none')
                        );
                        if (!replies.length) return;
                        // Position left aligned to avatar center of the parent
                        const leftBox = target.querySelector('.d-flex.align-items-start');
                        const avatar = leftBox
                            ? leftBox.querySelector('img.rounded-circle') ||
                              leftBox.querySelector('span.rounded-circle')
                            : null;
                        const baseRect = listEl.getBoundingClientRect();
                        let leftPx = 16;
                        let topPx = 8;
                        try {
                            if (avatar) {
                                const aRect = avatar.getBoundingClientRect();
                                leftPx = Math.max(
                                    8,
                                    Math.round(aRect.left - baseRect.left + aRect.width / 2 - 1)
                                );
                                topPx = Math.round(aRect.top - baseRect.top + aRect.height - 2);
                            }
                        } catch (_) {}
                        // Bottom: last visible reply bottom relative to parent
                        let lastBottom = topPx + 24;
                        try {
                            const last = replies[replies.length - 1];
                            const rRect = last.getBoundingClientRect();
                            lastBottom = Math.round(rRect.bottom - baseRect.top) + 6; // extend slightly for rounded cap
                        } catch (_) {}
                        // Determine max depth among visible descendants
                        const maxDepth = replies.reduce(
                            (m, el) => Math.max(m, computeDepthFor(el)),
                            1
                        );
                        const totalHeight = Math.max(20, lastBottom - topPx);
                        // Draw one vertical rail per depth column
                        for (let d = 1; d <= maxDepth; d++) {
                            const rail = document.createElement('span');
                            rail.className = 'thread-rail';
                            const x = leftPx + (d - 1) * stepIndent; // shift per depth
                            rail.style.cssText = [
                                'position:absolute',
                                `left:${x}px`,
                                `top:${topPx}px`,
                                'width:0',
                                `height:${totalHeight}px`,
                                'border-left:2px solid #198754',
                                'opacity:1',
                                'pointer-events:none',
                                'border-bottom-left-radius:6px',
                                'border-bottom-right-radius:6px'
                            ].join(';');
                            overlay.appendChild(rail);
                        }

                        // Add connector nodes for each visible reply at its depth column
                        replies.forEach((el) => {
                            try {
                                const d = Math.max(1, computeDepthFor(el));
                                const x = leftPx + (d - 1) * stepIndent - 3; // center node on rail
                                const h = el.querySelector('.d-flex.align-items-start') || el;
                                const hRect = h.getBoundingClientRect();
                                const y = Math.round(hRect.top - baseRect.top + 14); // near header baseline
                                const node = document.createElement('span');
                                node.className = 'thread-node';
                                node.style.cssText = [
                                    'position:absolute',
                                    `left:${x - 4}px`,
                                    `top:${y - 4}px`,
                                    'width:8px',
                                    'height:8px',
                                    'border-radius:50%',
                                    'background:#fff',
                                    'border:2px solid #198754',
                                    'box-shadow:0 0 0 2px rgba(25,135,84,0.1)',
                                    'animation:threadNodePulse 2.5s ease-in-out infinite',
                                    'pointer-events:none'
                                ].join(';');
                                overlay.appendChild(node);
                            } catch (_) {}
                        });
                    } catch (_) {}
                }

                // Debounced connector renderer that draws all threads at once
                let connectorRaf = 0;
                function renderConnectors() {
                    if (!listEl) return;
                    if (connectorRaf) cancelAnimationFrame(connectorRaf);
                    connectorRaf = requestAnimationFrame(() => {
                        const overlay = getThreadOverlay();
                        if (!overlay) return;
                        // Clear previous
                        overlay.innerHTML = '';
                        // Draw for each visible root parent that is expanded and has replies
                        const roots = Array.from(
                            listEl.querySelectorAll('.list-group-item')
                        ).filter((el) => el.dataset.isReply !== '1');
                        roots.forEach((root) => {
                            const has = countRepliesForParent(root) > 0;
                            const collapsed = root.dataset.repliesCollapsed === '1';
                            if (has && !collapsed) {
                                ensureUnderAvatarCurve(root);
                                ensureStackedRails(root);
                            }
                        });
                    });
                }

                // Keyframes for optional node pulse (safe to add once)
                (function ensureConnectorStyles() {
                    try {
                        if (document.getElementById('thread-connector-styles')) return;
                        const st = document.createElement('style');
                        st.id = 'thread-connector-styles';
                        st.textContent = `@keyframes threadNodePulse { 0%{ box-shadow:0 0 0 2px rgba(25,135,84,0.10);} 50%{ box-shadow:0 0 0 4px rgba(25,135,84,0.16);} 100%{ box-shadow:0 0 0 2px rgba(25,135,84,0.10);} }`;
                        document.head.appendChild(st);
                    } catch (_) {}
                })();

                function updateToggleForParent(parent) {
                    if (!parent) return;
                    const authorName = (
                        parent.querySelector('.fw-semibold')?.textContent || ''
                    ).trim();
                    // Use the common actions container used in Video renderer
                    const reacts = parent.querySelector('.comment-actions');
                    if (!reacts) return;
                    const count = countRepliesForParent(parent);
                    let btn = reacts.querySelector('button[data-action="toggle-replies"]');
                    if (count <= 0) {
                        if (btn) btn.remove();
                        return;
                    }
                    const collapsed = parent.dataset.repliesCollapsed === '1';
                    const label = collapsed
                        ? count === 1
                            ? 'View reply'
                            : `View ${count} replies`
                        : count === 1
                          ? 'Hide reply'
                          : `Hide ${count} replies`;
                    if (!btn) {
                        btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-link btn-sm p-0 text-success';
                        btn.setAttribute('data-action', 'toggle-replies');
                        btn.setAttribute('aria-expanded', String(!collapsed));
                        reacts.appendChild(btn);
                    }
                    btn.textContent = label;
                    // Remove any previously drawn rails/nodes/elbows (we're disabling thread lines for now)
                    try {
                        const overlay = listEl.querySelector('[data-thread-overlay]');
                        if (overlay) overlay.remove();
                    } catch (_) {}
                    btn.setAttribute('aria-expanded', String(!collapsed));
                    // Apply collapse/expand to current replies block
                    let cursor = parent.nextElementSibling;
                    while (
                        cursor &&
                        cursor.classList &&
                        cursor.classList.contains('list-group-item') &&
                        cursor.dataset.isReply === '1' &&
                        isDescendantOf(cursor, parseInt(parent.dataset.id || '0', 10))
                    ) {
                        cursor.classList.toggle('d-none', collapsed);
                        applyReplyIndent(cursor);
                        cursor = cursor.nextElementSibling;
                    }
                }

                function renderItem(it, toStart = false) {
                    const li = document.createElement('div');
                    li.className = 'list-group-item border-0 p-0 mb-3';
                    li.dataset.id = String(it.id);
                    if (it.parent_id) li.dataset.parentId = String(it.parent_id);

                    const wrapperDiv = document.createElement('div');
                    wrapperDiv.className = 'd-flex align-items-start gap-2';

                    // Avatar
                    if (it.author_profile_picture) {
                        const avatar = document.createElement('img');
                        avatar.src = it.author_profile_picture;
                        avatar.alt = '';
                        avatar.width = 32;
                        avatar.height = 32;
                        avatar.className = 'rounded-circle flex-shrink-0';
                        wrapperDiv.appendChild(avatar);
                    } else {
                        const fullName = (it.author_full_name || it.author_username || '').trim();
                        const initials = getStudentInitials(fullName);
                        const ini = document.createElement('div');
                        ini.className =
                            'flex-shrink-0 d-inline-flex align-items-center justify-content-center rounded-circle';
                        ini.style.cssText =
                            'width:32px;height:32px;background:#198754;color:#fff;font-weight:700;font-size:12px;line-height:1;letter-spacing:0.5px;';
                        ini.textContent = initials;
                        wrapperDiv.appendChild(ini);
                    }

                    const contentDiv = document.createElement('div');
                    contentDiv.className = 'flex-grow-1';

                    // Head
                    const head = document.createElement('div');
                    head.className = 'd-flex align-items-center flex-wrap gap-2';

                    const name = document.createElement('span');
                    name.className = 'fw-bold text-dark';
                    name.style.fontSize = '0.95rem';
                    name.textContent = (it.author_full_name || it.author_username || '').trim();
                    head.appendChild(name);

                    const dateSpan = document.createElement('span');
                    dateSpan.className = 'text-muted small';
                    dateSpan.textContent = fmtDate(it.created_at);
                    head.appendChild(dateSpan);

                    if (it.updated_at && it.updated_at !== it.created_at) {
                        const ed = document.createElement('span');
                        ed.className = 'text-muted fst-italic ms-1';
                        ed.style.fontSize = '0.85em';
                        ed.textContent = '(edited)';
                        head.appendChild(ed);
                    }

                    // Actions
                    if (String(it.is_owner) === '1' || it.is_owner === 1 || it.is_owner === true) {
                        const actions = document.createElement('div');
                        actions.className = 'ms-auto d-flex gap-2';
                        actions.innerHTML = `<button type="button" class="btn btn-link btn-sm text-success p-0 edit-comment-btn" data-action="edit" title="Edit"><i class="fas fa-edit"></i></button>
                                  <button type="button" class="btn btn-link btn-sm text-danger p-0 delete-comment-btn" data-action="delete" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                        head.appendChild(actions);
                    } else {
                        const spacer = document.createElement('div');
                        spacer.className = 'ms-auto';
                        head.appendChild(spacer);
                    }
                    contentDiv.appendChild(head);

                    // Body
                    const bodyWrap = document.createElement('div');
                    bodyWrap.className = 'mt-1 text-break';
                    bodyWrap.style.fontSize = '0.95rem';
                    bodyWrap.style.color = '#212529';
                    bodyWrap.dataset.commentBody = '1';

                    const rawBody = it.clean_body || it.body || '';
                    if (it.parent_id && it.parent_author_full_name) {
                        const pBody = it.parent_body || '';
                        const snippet = pBody.length > 60 ? pBody.substring(0, 60) + '...' : pBody;
                        const replyHeader = document.createElement('div');
                        replyHeader.className = 'small text-muted mb-1';
                        replyHeader.innerHTML = `replying to <span class="fw-bold text-success">@${it.parent_author_full_name}</span> "${snippet}"`;
                        bodyWrap.appendChild(replyHeader);
                    }
                    const txt = document.createElement('div');
                    txt.textContent = rawBody;
                    bodyWrap.appendChild(txt);

                    contentDiv.appendChild(bodyWrap);

                    // Reactions
                    const actionsRow = document.createElement('div');
                    actionsRow.className = 'd-flex align-items-center gap-3 mt-1';
                    actionsRow.innerHTML = `
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="like">
                  <i class="far fa-thumbs-up"></i> <span data-like-count class="small">0</span>
              </button>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="dislike">
                  <i class="far fa-thumbs-down"></i> <span data-dislike-count class="small">0</span>
              </button>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-success fw-semibold" style="font-size:0.85rem" data-action="reply">
                  Reply
              </button>
          `;
                    contentDiv.appendChild(actionsRow);

                    wrapperDiv.appendChild(contentDiv);
                    li.appendChild(wrapperDiv);

                    // Initialize tooltips
                    try {
                        if (window.bootstrap && window.bootstrap.Tooltip) {
                            li.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                                try {
                                    window.bootstrap.Tooltip.getOrCreateInstance(el);
                                } catch (_) {
                                    try {
                                        new bootstrap.Tooltip(el);
                                    } catch (__) {}
                                }
                            });
                        }
                    } catch (_) {}

                    // Children
                    if (it.children && it.children.length > 0) {
                        const childContainer = document.createElement('div');
                        childContainer.className = 'ms-5 mt-2 border-start ps-3';
                        childContainer.style.borderColor = '#e9ecef';
                        it.children.forEach((child) => {
                            const childEl = renderItem(child);
                            if (childEl) childContainer.appendChild(childEl);
                        });
                        li.appendChild(childContainer);
                    }
                    return li;
                }

                function updateReactionUI(li, state) {
                    if (!li || !state) return;
                    const likeBtn = li.querySelector('button[data-action="like"]');
                    const dislikeBtn = li.querySelector('button[data-action="dislike"]');
                    const likeCnt = li.querySelector('[data-like-count]');
                    const dislikeCnt = li.querySelector('[data-dislike-count]');
                    if (likeCnt) likeCnt.textContent = String(state.likes ?? 0);
                    if (dislikeCnt) dislikeCnt.textContent = String(state.dislikes ?? 0);
                    const mine = state.my_reaction || '';
                    li.dataset.myReaction = mine;
                    if (likeBtn) {
                        likeBtn.setAttribute('aria-pressed', String(mine === 'like'));
                        // Always green for Like; rely on pressed state only for semantics
                        likeBtn.classList.add('text-success');
                        try {
                            likeBtn.classList.remove('text-danger');
                        } catch (_) {}
                    }
                    if (dislikeBtn) {
                        dislikeBtn.setAttribute('aria-pressed', String(mine === 'dislike'));
                        // Green by default; turn red only when actively disliked
                        dislikeBtn.classList.toggle('text-danger', mine === 'dislike');
                        dislikeBtn.classList.toggle('text-success', mine !== 'dislike');
                    }
                }

                async function fetchAndApplyReactions(commentIds = []) {
                    if (!commentIds.length) return;
                    const url = `${REACTIONS_API}?comment_ids=${encodeURIComponent(commentIds.join(','))}`;
                    const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || data.success === false) return;
                    const items = data.items || {};
                    commentIds.forEach((cid) => {
                        const li = listEl.querySelector(
                            `.list-group-item[data-id="${String(cid)}"]`
                        );
                        const st = (items && (items[String(cid)] || items[cid])) || null;
                        if (li && st) updateReactionUI(li, st);
                    });
                }

                async function loadComments(nextPage = 1, append = false, silent = false) {
                    if (loading) return;
                    loading = true;
                    try {
                        const url = `${COMMENTS_API}?resource_id=${encodeURIComponent(rid)}&page=${encodeURIComponent(nextPage)}&per_page=10&sort=newest`;
                        const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
                        const data = await res.json().catch(() => null);
                        if (!res.ok || !data || data.success === false)
                            throw new Error(
                                (data && data.message) || `Failed to load comments (${res.status})`
                            );
                        total = parseInt(data.total || 0, 10) || 0;
                        totalPages = parseInt(data.total_pages || 1, 10) || 1;
                        page = parseInt(data.page || nextPage, 10) || nextPage;
                        if (!append) listEl.innerHTML = '';
                        const flat = Array.isArray(data.items) ? data.items.slice() : [];
                        // Build map: id -> node, parent_id -> children
                        const byId = new Map();
                        const children = new Map();
                        flat.forEach((it) => {
                            byId.set(it.id, it);
                        });
                        flat.forEach((it) => {
                            const pid = it.parent_id ? Number(it.parent_id) : 0;
                            if (!children.has(pid)) children.set(pid, []);
                            children.get(pid).push(it);
                        });
                        // Sort children arrays by created_at ascending so threads look natural
                        const toTime = (s) => {
                            try {
                                return new Date(s).getTime() || 0;
                            } catch (_) {
                                return 0;
                            }
                        };

                        // Helper: Map comments to nested structure (Same logic as outside)
                        function buildTree(items) {
                            const map = {};
                            const roots = [];
                            items.forEach((c) => {
                                c.children = [];
                                c.clean_body = c.body;
                                if (c.parent_id && c.parent_author_full_name) {
                                    const m = `@${c.parent_author_full_name}`;
                                    if (c.body.startsWith(m)) {
                                        c.clean_body = c.body.substring(m.length).trim();
                                    }
                                }
                                map[c.id] = c;
                            });
                            items.forEach((c) => {
                                if (c.parent_id && map[c.parent_id]) {
                                    map[c.parent_id].children.push(c);
                                    c.parent_body = map[c.parent_id].clean_body;
                                } else {
                                    roots.push(c);
                                }
                            });
                            Object.values(map).forEach((c) => {
                                c.children.sort(
                                    (a, b) => new Date(a.created_at) - new Date(b.created_at)
                                );
                            });
                            return roots;
                        }

                        // Render
                        const roots = buildTree(flat);
                        roots.forEach((root) => {
                            const el = renderItem(root);
                            if (el) listEl.appendChild(el);
                        });
                        if (countEl)
                            countEl.textContent = total
                                ? `${total} comment${total === 1 ? '' : 's'}`
                                : '';
                        if (loadMoreBtn) {
                            loadMoreBtn.classList.toggle('d-none', !(page < totalPages));
                            loadMoreBtn.disabled = !(page < totalPages);
                        }
                        // Fetch reactions for all rendered items
                        const ids = Array.from(listEl.querySelectorAll('.list-group-item'))
                            .map((el) => parseInt(el.dataset.id || '0', 10))
                            .filter((n) => n > 0);
                        if (ids.length) {
                            await fetchAndApplyReactions(ids);
                        }
                    } catch (e) {
                        if (!silent)
                            try {
                                console.error('[Resources] comments load error:', e);
                            } catch (_) {}
                    } finally {
                        loading = false;
                    }
                }

                if (form && textarea) {
                    form.addEventListener('submit', async (e) => {
                        e.preventDefault();
                        let html = '';
                        try {
                            html =
                                window.tinymce && tinymce.get(textarea.id)
                                    ? tinymce.get(textarea.id).getContent()
                                    : textarea.value || '';
                        } catch (_) {
                            html = textarea.value || '';
                        }
                        const plain = String(html || '')
                            .replace(/<[^>]*>/g, ' ')
                            .replace(/&nbsp;/g, ' ')
                            .replace(/&amp;/g, '&')
                            .replace(/\s+/g, ' ')
                            .trim();
                        if (!plain) return;
                        if (plain.length > 5000) {
                            if (window.Swal)
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Too long',
                                    text: 'Max 5000 characters.'
                                });
                            return;
                        }
                        try {
                            const inferParentId = () => {
                                if (replyParentId) return replyParentId;
                                // Fallback inference if user manually typed @Name
                                if (/^\s*@/.test(plain)) {
                                    const mention = extractMention(plain);
                                    if (mention && listEl) {
                                        const items = Array.from(
                                            listEl.querySelectorAll('.list-group-item')
                                        ).filter((el) => el.dataset.isReply !== '1');
                                        for (const el of items) {
                                            const nm = (
                                                el.querySelector('.fw-semibold')?.textContent || ''
                                            ).trim();
                                            if (namesMatch(nm, mention)) {
                                                const pid = parseInt(el.dataset.id || '0', 10);
                                                if (pid) return pid;
                                            }
                                        }
                                    }
                                }
                                return undefined;
                            };
                            const res = await fetch(COMMENTS_API, {
                                method: 'POST',
                                credentials: 'include',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    resource_id: rid,
                                    body: html,
                                    parent_id: inferParentId()
                                })
                            });
                            const data = await res.json().catch(() => null);
                            if (!res.ok || !data || data.success === false)
                                throw new Error(
                                    (data && data.message) ||
                                        `Failed to post comment (${res.status})`
                                );
                            const it = data.item;
                            if (it) {
                                // Reload comments to ensure correct threading and placement
                                softReloadComments();
                                total += 1;
                                if (countEl)
                                    countEl.textContent = `${total} comment${total === 1 ? '' : 's'}`;
                            }
                            // Clear editor
                            try {
                                if (window.tinymce && tinymce.get(textarea.id)) {
                                    tinymce.get(textarea.id).setContent('');
                                } else {
                                    textarea.value = '';
                                }
                            } catch (_) {
                                textarea.value = '';
                            }
                            replyTargetAuthor = '';
                            replyParentId = 0;
                        } catch (err) {
                            if (window.Swal)
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Unable to post',
                                    text: String((err && err.message) || err)
                                });
                        }
                    });
                    // For Video: also support an explicit Post button if present
                    try {
                        const postBtn = form.querySelector('[data-post-comment]');
                        if (postBtn) {
                            postBtn.addEventListener('click', (ev) => {
                                ev.preventDefault();
                                if (typeof form.requestSubmit === 'function') form.requestSubmit();
                                else
                                    form.dispatchEvent(
                                        new Event('submit', { bubbles: true, cancelable: true })
                                    );
                            });
                        }
                    } catch (_) {}
                }

                if (loadMoreBtn) {
                    loadMoreBtn.addEventListener('click', () => {
                        if (page < totalPages) loadComments(page + 1, true);
                    });
                }

                if (listEl) {
                    // Observe body text changes to trigger automatic child mention refresh (extra safety)
                    try {
                        let raf = 0;
                        const schedule = (li) => {
                            if (raf) cancelAnimationFrame(raf);
                            raf = requestAnimationFrame(() => {
                                try {
                                    refreshVideoChildMentions(li);
                                } catch (_) {}
                            });
                        };
                        const observer = new MutationObserver((mutations) => {
                            for (const m of mutations) {
                                const body = (
                                    m.target &&
                                    (m.target.nodeType === 3 ? m.target.parentElement : m.target)
                                ).closest?.('[data-comment-body]');
                                if (!body) continue;
                                const li = body.closest('.list-group-item');
                                if (!li) continue;
                                // Only trigger for top-level parents
                                if (li.dataset.isReply !== '1') {
                                    schedule(li);
                                    break;
                                }
                            }
                        });
                        observer.observe(listEl, {
                            subtree: true,
                            characterData: true,
                            childList: true
                        });
                        // Fallback: poll the top-level parent's text; if it changes, refresh children
                        let parentTextPoll = null;
                        try {
                            const readParentText = () => {
                                const p = listEl.querySelector(
                                    '.list-group-item[data-is-reply="0"]'
                                );
                                if (!p) return '';
                                return (p.querySelector('[data-comment-body]')?.textContent || '')
                                    .replace(/\s+/g, ' ')
                                    .trim();
                            };
                            let lastTxt = readParentText();
                            parentTextPoll = setInterval(() => {
                                try {
                                    const cur = readParentText();
                                    if (cur && cur !== lastTxt) {
                                        lastTxt = cur;
                                        try {
                                            const p = listEl.querySelector(
                                                '.list-group-item[data-is-reply="0"]'
                                            );
                                            if (p) refreshVideoChildMentions(p);
                                        } catch (_) {}
                                    }
                                } catch (_) {}
                            }, 300);
                        } catch (_) {}
                        // Clean up when modal is hidden
                        try {
                            modalEl.addEventListener(
                                'hide.bs.modal',
                                () => {
                                    try {
                                        observer.disconnect();
                                    } catch (_) {}
                                    try {
                                        if (parentTextPoll) clearInterval(parentTextPoll);
                                    } catch (_) {}
                                },
                                { once: true }
                            );
                        } catch (_) {}
                    } catch (_) {}
                    // Expose a safe manual refresh hook for debugging and fallback
                    try {
                        window._resources = window._resources || {};
                        window._resources.refreshVideoThread = (parentId) => {
                            try {
                                const target = parentId
                                    ? listEl.querySelector(
                                          `.list-group-item[data-id="${String(parentId)}"]`
                                      )
                                    : listEl.querySelector('.list-group-item[data-is-reply="0"]');
                                if (target) refreshVideoChildMentions(target);
                            } catch (_) {}
                        };
                    } catch (_) {}
                    // Soft reload: clear current list and fetch first page again (keeps modal open)
                    function softReloadComments() {
                        try {
                            if (!listEl) return;
                            try {
                                listEl.innerHTML = '';
                            } catch (_) {}
                            try {
                                if (typeof page !== 'undefined') page = 1;
                            } catch (_) {}
                            try {
                                loadComments(1, false);
                            } catch (_) {
                                try {
                                    loadComments(1);
                                } catch (_) {}
                            }
                        } catch (_) {}
                    }
                    // Fallback: intercept successful PUT to resource_comments.php and refresh
                    try {
                        const originalFetch = window.fetch;
                        const wrapFetch = async (...args) => {
                            const res = await originalFetch(...args);
                            try {
                                let url = '';
                                let method = 'GET';
                                const [input, init] = args;
                                if (typeof input === 'string') {
                                    url = input;
                                    method = (init && init.method) || 'GET';
                                } else if (input && input.url) {
                                    url = input.url;
                                    method = input.method || (init && init.method) || 'GET';
                                }
                                if (
                                    /resource_comments\.php/i.test(url) &&
                                    String(method).toUpperCase() === 'PUT'
                                ) {
                                    res.clone()
                                        .json()
                                        .then((data) => {
                                            try {
                                                if (
                                                    data &&
                                                    data.success &&
                                                    data.item &&
                                                    data.item.id
                                                ) {
                                                    const el = listEl.querySelector(
                                                        `.list-group-item[data-id="${String(data.item.id)}"]`
                                                    );
                                                    const parentEl =
                                                        el &&
                                                        (el.dataset.isReply === '1'
                                                            ? getRootParentEl(el) || el
                                                            : el);
                                                    if (parentEl) {
                                                        // Run multiple passes to avoid races
                                                        try {
                                                            refreshVideoChildMentions(parentEl);
                                                        } catch (_) {}
                                                        requestAnimationFrame(() => {
                                                            try {
                                                                refreshVideoChildMentions(parentEl);
                                                            } catch (_) {}
                                                        });
                                                        setTimeout(() => {
                                                            try {
                                                                refreshVideoChildMentions(parentEl);
                                                            } catch (_) {}
                                                        }, 300);
                                                        setTimeout(() => {
                                                            try {
                                                                refreshVideoChildMentions(parentEl);
                                                            } catch (_) {}
                                                        }, 800);
                                                        // Also perform a soft reload to fully sync DOM with server
                                                        setTimeout(() => {
                                                            try {
                                                                softReloadComments();
                                                            } catch (_) {}
                                                        }, 100);
                                                    }
                                                }
                                            } catch (_) {}
                                        })
                                        .catch(() => {});
                                }
                            } catch (_) {}
                            return res;
                        };
                        window.fetch = wrapFetch;
                        try {
                            modalEl.addEventListener(
                                'hide.bs.modal',
                                () => {
                                    try {
                                        window.fetch = originalFetch;
                                    } catch (_) {}
                                },
                                { once: true }
                            );
                        } catch (_) {}
                    } catch (_) {}
                    listEl.addEventListener('click', async (e) => {
                        const btn = e.target.closest('button[data-action]');
                        if (!btn) return;
                        const li = btn.closest('.list-group-item');
                        if (!li) return;
                        const cid = parseInt(li.dataset.id || '0', 10);
                        if (!cid) return;
                        const action = btn.getAttribute('data-action');
                        if (action === 'edit') {
                            const currentBodyEl = li.querySelector('[data-comment-body]');
                            const authorName = (li.querySelector('.fw-semibold')?.textContent || '')
                                .replace(/\s+/g, ' ')
                                .trim();
                            const computePrefill = () => {
                                if (!currentBodyEl) return '';
                                const normalize = (s) =>
                                    String(s || '')
                                        .replace(/\u00A0/g, ' ')
                                        .replace(/\s+/g, ' ')
                                        .trim();
                                let mention = currentBodyEl.querySelector('[data-mention-line]');
                                if (!mention)
                                    mention =
                                        Array.from(currentBodyEl.children).find((n) =>
                                            /^\s*replying to\b/i.test(n.textContent || '')
                                        ) || null;
                                if (mention && mention.nextElementSibling) {
                                    const line = mention.nextElementSibling;
                                    const spanMsg = line.querySelector(
                                        'span:not(.mention-highlight):last-child'
                                    );
                                    if (spanMsg && spanMsg.textContent)
                                        return normalize(spanMsg.textContent);
                                    let txt = normalize(line.textContent);
                                    txt = txt.replace(/^Replying to\b.*$/i, '').trim();
                                    if (authorName) {
                                        const escaped = authorName.replace(
                                            /[.*+?^${}()|[\]\\]/g,
                                            '\\$&'
                                        );
                                        const re = new RegExp(
                                            '^' + escaped + '\\s*[:,\-]?\\s*',
                                            'i'
                                        );
                                        txt = txt.replace(re, '').trim();
                                    }
                                    return txt;
                                }
                                const raw = (currentBodyEl.textContent || '')
                                    .replace(/\r/g, '')
                                    .replace(/\u00A0/g, ' ');
                                let parts = raw
                                    .split('\n')
                                    .map((s) => s.trim())
                                    .filter(Boolean);
                                if (parts.length && /^replying to/i.test(parts[0])) parts.shift();
                                if (authorName && parts.length) {
                                    const escaped = authorName.replace(
                                        /[.*+?^${}()|[\]\\]/g,
                                        '\\$&'
                                    );
                                    if (new RegExp('^' + escaped + '$', 'i').test(parts[0]))
                                        parts.shift();
                                }
                                let guess = normalize(parts.join(' '));
                                guess = guess.replace(/^Replying to\b.*$/i, '').trim();
                                if (authorName) {
                                    const escaped = authorName.replace(
                                        /[.*+?^${}()|[\]\\]/g,
                                        '\\$&'
                                    );
                                    const re = new RegExp('^' + escaped + '\\s*[:,\-]?\\s*', 'i');
                                    guess = guess.replace(re, '').trim();
                                }
                                return guess;
                            };
                            const prefill = computePrefill();

                            currentBodyEl.classList.add('d-none');

                            const editForm = document.createElement('div');
                            editForm.className = 'edit-form mt-2';
                            editForm.innerHTML = `
                  <textarea class="form-control mb-2" rows="3" maxlength="5000"></textarea>
                  <div class="d-flex gap-2 justify-content-end">
                      <button type="button" class="btn btn-sm btn-secondary" data-action="cancel-edit">Cancel</button>
                      <button type="button" class="btn btn-sm btn-success" data-action="save-edit">Save</button>
                  </div>
              `;
                            const ta = editForm.querySelector('textarea');
                            ta.value = prefill;
                            currentBodyEl.parentNode.insertBefore(
                                editForm,
                                currentBodyEl.nextSibling
                            );
                            ta.focus();
                            try {
                                ta.setSelectionRange(ta.value.length, ta.value.length);
                            } catch (_) {}

                            editForm.addEventListener('click', async (ev) => {
                                const b = ev.target.closest('button');
                                if (!b) return;
                                ev.stopPropagation();

                                if (b.dataset.action === 'cancel-edit') {
                                    currentBodyEl.classList.remove('d-none');
                                    editForm.remove();
                                } else if (b.dataset.action === 'save-edit') {
                                    const newText = ta.value.trim();
                                    if (!newText) return;
                                    if (newText.length > 5000) {
                                        if (window.Swal)
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Too long',
                                                text: 'Max 5000 characters.'
                                            });
                                        return;
                                    }

                                    b.textContent = 'Saving...';
                                    b.disabled = true;

                                    try {
                                        const wasReply = li.dataset.isReply === '1';
                                        const findMentionName = () => {
                                            const pid =
                                                parseInt(li.dataset.parentId || '0', 10) || 0;
                                            if (pid && listEl) {
                                                const pel = listEl.querySelector(
                                                    `.list-group-item[data-id="${String(pid)}"]`
                                                );
                                                if (pel)
                                                    return (
                                                        pel.querySelector('.fw-semibold')
                                                            ?.textContent || ''
                                                    ).trim();
                                            }
                                            const ds = (li.dataset.mentions || '').trim();
                                            if (ds) return ds;
                                            const mh = currentBodyEl?.querySelector(
                                                '[data-mention-line] span.mention-highlight'
                                            );
                                            if (mh)
                                                return (mh.textContent || '')
                                                    .replace(/^@/, '')
                                                    .trim();
                                            return '';
                                        };
                                        const mentionName = wasReply ? findMentionName() : '';
                                        const bodyToSave =
                                            wasReply && mentionName
                                                ? `@${mentionName} ${newText}`.trim()
                                                : newText;

                                        const res = await fetch(COMMENTS_API, {
                                            method: 'PUT',
                                            credentials: 'include',
                                            headers: { 'Content-Type': 'application/json' },
                                            body: JSON.stringify({ id: cid, body: bodyToSave })
                                        });
                                        const data = await res.json().catch(() => null);
                                        if (!res.ok || !data || data.success === false)
                                            throw new Error(
                                                (data && data.message) ||
                                                    `Failed to update (${res.status})`
                                            );

                                        if (currentBodyEl) {
                                            const newBody =
                                                (data.item && data.item.body) || bodyToSave;
                                            currentBodyEl.innerHTML = '';
                                            if (/^\s*@/.test(newBody)) {
                                                const rawMention = extractMention(newBody) || '';
                                                const escaped = rawMention.replace(
                                                    /[.*+?^${}()|[\]\\]/g,
                                                    '\\$&'
                                                );
                                                const re = new RegExp('^\\s*@' + escaped + '\\s*');
                                                const replyText = newBody.replace(re, '');
                                                let parentNameForHeader = rawMention;
                                                let parentExcerpt = '';
                                                try {
                                                    const pid =
                                                        parseInt(li.dataset.parentId || '0', 10) ||
                                                        0;
                                                    if (pid && listEl) {
                                                        const pel = listEl.querySelector(
                                                            `.list-group-item[data-id="${String(pid)}"]`
                                                        );
                                                        if (pel) {
                                                            parentNameForHeader = (
                                                                pel.querySelector('.fw-semibold')
                                                                    ?.textContent ||
                                                                parentNameForHeader
                                                            ).trim();
                                                            const pBody =
                                                                pel.querySelector(
                                                                    '[data-comment-body]'
                                                                );
                                                            if (pBody) {
                                                                const mention =
                                                                    pBody.querySelector(
                                                                        '[data-mention-line]'
                                                                    );
                                                                if (mention) {
                                                                    let n = mention.nextSibling,
                                                                        msg = '';
                                                                    while (n) {
                                                                        const t = (
                                                                            n.textContent || ''
                                                                        )
                                                                            .replace(/\s+/g, ' ')
                                                                            .trim();
                                                                        if (t) {
                                                                            msg = t;
                                                                            break;
                                                                        }
                                                                        n = n.nextSibling;
                                                                    }
                                                                    if (
                                                                        !msg &&
                                                                        mention.nextElementSibling
                                                                    )
                                                                        msg =
                                                                            mention
                                                                                .nextElementSibling
                                                                                .textContent || '';
                                                                    if (msg)
                                                                        parentExcerpt = msg
                                                                            .replace(
                                                                                /^\s*Replying to\b[^\n]*/i,
                                                                                ''
                                                                            )
                                                                            .replace(/\s+/g, ' ')
                                                                            .trim()
                                                                            .slice(0, 120);
                                                                } else {
                                                                    let raw = (
                                                                        pBody.textContent || ''
                                                                    ).replace(/\r/g, '');
                                                                    raw = raw.replace(
                                                                        /^\s*Replying to\b[^\n]*/i,
                                                                        ''
                                                                    );
                                                                    parentExcerpt = raw
                                                                        .replace(/\s+/g, ' ')
                                                                        .trim()
                                                                        .slice(0, 120);
                                                                }
                                                            }
                                                        }
                                                    }
                                                } catch (_) {}
                                                const mentionEl = document.createElement('div');
                                                mentionEl.className = 'text-muted small mb-1';
                                                mentionEl.setAttribute('data-mention-line', '1');
                                                mentionEl.textContent = 'Replying to ';
                                                const span = document.createElement('span');
                                                span.className = 'mention-highlight';
                                                span.textContent = '@' + parentNameForHeader;
                                                mentionEl.appendChild(span);
                                                if (parentExcerpt) {
                                                    const ex = document.createElement('span');
                                                    ex.className = 'ms-1 fst-italic';
                                                    ex.textContent = parentExcerpt;
                                                    mentionEl.appendChild(ex);
                                                }
                                                const textEl = document.createElement('div');
                                                textEl.className = '';
                                                let msgOnly = String(
                                                    replyText || newBody || ''
                                                ).trim();
                                                try {
                                                    const disp = String(
                                                        parentNameForHeader || ''
                                                    ).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                                                    if (disp) {
                                                        const reExact = new RegExp(
                                                            '^@\s*' + disp + '\\s*',
                                                            'i'
                                                        );
                                                        msgOnly = msgOnly
                                                            .replace(reExact, '')
                                                            .trim();
                                                    }
                                                } catch (_) {}
                                                msgOnly = msgOnly
                                                    .replace(/^@[^\s]+\s*/i, '')
                                                    .trim();
                                                const txtSpan = document.createElement('span');
                                                txtSpan.textContent = msgOnly;
                                                textEl.appendChild(txtSpan);
                                                currentBodyEl.appendChild(mentionEl);
                                                currentBodyEl.appendChild(textEl);
                                                const liRoot =
                                                    currentBodyEl.closest('.list-group-item');
                                                if (liRoot) {
                                                    liRoot.dataset.isReply = '1';
                                                    liRoot.dataset.mentions = rawMention || '';
                                                    try {
                                                        applyReplyIndent(liRoot);
                                                    } catch (_) {}
                                                    try {
                                                        const head = liRoot.querySelector(
                                                            '.d-flex.align-items-center.flex-wrap.gap-2'
                                                        );
                                                        if (
                                                            head &&
                                                            !head.querySelector('span.fst-italic')
                                                        ) {
                                                            const ed =
                                                                document.createElement('span');
                                                            ed.className =
                                                                'text-muted fst-italic ms-1';
                                                            ed.style.fontSize = '0.85em';
                                                            ed.textContent = '(edited)';
                                                            head.appendChild(ed);
                                                        }
                                                    } catch (_) {}
                                                    try {
                                                        refreshVideoChildMentions(liRoot);
                                                    } catch (_) {}
                                                }
                                            } else {
                                                currentBodyEl.textContent = newBody;
                                                const liRoot =
                                                    currentBodyEl.closest('.list-group-item');
                                                if (liRoot) {
                                                    liRoot.dataset.isReply = '0';
                                                    liRoot.dataset.mentions = '';
                                                    const auth = (
                                                        li.querySelector('.fw-semibold')
                                                            ?.textContent || ''
                                                    ).trim();
                                                    placeRepliesUnder(auth);
                                                    try {
                                                        const head = liRoot.querySelector(
                                                            '.d-flex.align-items-center.flex-wrap.gap-2'
                                                        );
                                                        if (
                                                            head &&
                                                            !head.querySelector('span.fst-italic')
                                                        ) {
                                                            const ed =
                                                                document.createElement('span');
                                                            ed.className =
                                                                'text-muted fst-italic ms-1';
                                                            ed.style.fontSize = '0.85em';
                                                            ed.textContent = '(edited)';
                                                            head.appendChild(ed);
                                                        }
                                                        refreshVideoChildMentions(liRoot);
                                                    } catch (_) {}
                                                }
                                            }
                                        }

                                        currentBodyEl.classList.remove('d-none');
                                        editForm.remove();
                                    } catch (err) {
                                        if (window.Swal)
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Update failed',
                                                text: String((err && err.message) || err)
                                            });
                                        b.textContent = 'Save';
                                        b.disabled = false;
                                    }
                                }
                            });
                        } else if (action === 'delete') {
                            let ok = true;
                            if (window.Swal && Swal.fire) {
                                const ret = await Swal.fire({
                                    title: 'Delete comment?',
                                    text: 'This cannot be undone.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonColor: '#dc3545',
                                    confirmButtonText: 'Delete'
                                });
                                ok = ret.isConfirmed;
                            } else {
                                console.error('SweetAlert2 not loaded');
                                ok = false;
                            }
                            if (!ok) return;
                            try {
                                const res = await fetch(COMMENTS_API, {
                                    method: 'DELETE',
                                    credentials: 'include',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ id: cid })
                                });
                                const data = await res.json().catch(() => null);
                                if (!res.ok || !data || data.success === false)
                                    throw new Error(
                                        (data && data.message) || `Failed to delete (${res.status})`
                                    );
                                // Immediate UI update: remove this item and ALL of its nested descendants
                                const deletedId = parseInt(li.dataset.id || String(cid) || '0', 10);
                                const descendants = Array.from(
                                    listEl.querySelectorAll('.list-group-item')
                                ).filter(
                                    (el) =>
                                        el !== li &&
                                        el.dataset.isReply === '1' &&
                                        isDescendantOf(el, deletedId)
                                );
                                const removedCount = 1 + descendants.length;
                                descendants.forEach((el) => el.remove());
                                // Track ancestor chain to refresh their toggles after removal
                                const ancestorIds = [];
                                try {
                                    let p = parseInt(li.dataset.parentId || '0', 10) || 0;
                                    const guard = new Set();
                                    while (p && !guard.has(p)) {
                                        guard.add(p);
                                        ancestorIds.push(p);
                                        const pel = listEl.querySelector(
                                            `.list-group-item[data-id="${String(p)}"]`
                                        );
                                        if (!pel) break;
                                        p = parseInt(pel.dataset.parentId || '0', 10) || 0;
                                    }
                                } catch (_) {}
                                li.remove();
                                total = Math.max(0, total - removedCount);
                                if (countEl)
                                    countEl.textContent = total
                                        ? `${total} comment${total === 1 ? '' : 's'}`
                                        : '';
                                // Refresh toggles for ancestors (nearest first up to root)
                                ancestorIds.forEach((pid) => {
                                    const pel = listEl.querySelector(
                                        `.list-group-item[data-id="${String(pid)}"]`
                                    );
                                    if (pel) updateToggleForParent(pel);
                                });
                            } catch (err) {
                                if (window.Swal)
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Delete failed',
                                        text: String((err && err.message) || err)
                                    });
                            }
                        } else if (action === 'like' || action === 'dislike') {
                            const desired = action;
                            const mine = li.dataset.myReaction || '';
                            try {
                                let res, data;
                                if (mine === desired) {
                                    res = await fetch(
                                        REACTIONS_API + `?comment_id=${encodeURIComponent(cid)}`,
                                        {
                                            method: 'DELETE',
                                            credentials: 'include',
                                            headers: { 'Content-Type': 'application/json' }
                                        }
                                    );
                                    data = await res.json().catch(() => null);
                                } else {
                                    res = await fetch(REACTIONS_API, {
                                        method: 'POST',
                                        credentials: 'include',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({ comment_id: cid, reaction: desired })
                                    });
                                    data = await res.json().catch(() => null);
                                }
                                if (!res.ok || !data || data.success === false)
                                    throw new Error(
                                        (data && data.message) || `Failed to react (${res.status})`
                                    );
                                if (data.item) updateReactionUI(li, data.item);
                            } catch (err) {
                                if (window.Swal)
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Reaction failed',
                                        text: String((err && err.message) || err)
                                    });
                            }
                        } else if (action === 'reply') {
                            if (textarea) {
                                const authorEl = li.querySelector('.fw-semibold');
                                const author = authorEl ? (authorEl.textContent || '').trim() : '';
                                replyTargetAuthor = author;
                                replyParentId = parseInt(li.dataset.id || '0', 10) || 0;
                                // Do not insert @Name; keep message clean, rely on parent_id
                                textarea.focus();
                            }
                        } else if (action === 'toggle-replies') {
                            const collapsed = li.dataset.repliesCollapsed === '1';
                            li.dataset.repliesCollapsed = collapsed ? '0' : '1';
                            updateToggleForParent(li);
                        }
                    });
                }

                loadComments(1, false);
            })();
            const video = body.querySelector('#resourceVideo');
            const wrapper = body.querySelector('.video-wrapper');
            const skipLeft = body.querySelector('.skip-overlay-left');
            const skipRight = body.querySelector('.skip-overlay-right');
            const washLeft = body.querySelector('.skip-wash-left');
            const washRight = body.querySelector('.skip-wash-right');
            const strobeLeft = body.querySelector('.skip-strobe-left');
            const strobeRight = body.querySelector('.skip-strobe-right');
            const rid = item.id;
            const modal = new bootstrap.Modal(modalEl);
            // Apply green theme to the Video modal and set Plyr primary color
            try {
                modalEl.classList.add('theme-green');
                if (!document.getElementById('resources-green-theme')) {
                    const st = document.createElement('style');
                    st.id = 'resources-green-theme';
                    st.textContent = `
            .theme-green { --plyr-color-main: #198754; }
            .theme-green .btn-link { color: #198754; }
            .theme-green .btn-link:hover, .theme-green .btn-link:focus { color: #146c43; }
            .theme-green .mention-highlight { background-color: rgba(25,135,84,0.12); color: #0f5132; font-weight: 600; padding: 0 2px; border-radius: 3px; }
            .theme-green .btn-primary { background-color: #198754; border-color: #198754; }
            .theme-green .btn-primary:hover, .theme-green .btn-primary:focus { background-color: #157347; border-color: #146c43; }
            .theme-green .btn-outline-primary { color: #198754; border-color: #198754; }
            .theme-green .btn-outline-primary:hover, .theme-green .btn-outline-primary:focus { background-color: #198754; border-color: #198754; color: #fff; }
            /* Replies align under author's name */
            #videoPlayerModal .reply-align { margin-left: 40px; }
            /* Remove message item borders inside the video modal only */
            #videoPlayerModal .list-group-item { border: 0 !important; }
            /* Parent message and actions align under author's name to leave rail space */
            #videoPlayerModal .list-group-item[data-is-reply="0"] [data-comment-body] { margin-left: 40px; }
            #videoPlayerModal .list-group-item[data-is-reply="0"] .comment-actions { margin-left: 40px; }
            /* Replies: align message and actions under reply author's name as well */
            #videoPlayerModal .list-group-item.reply-align [data-comment-body] { margin-left: 40px; }
            #videoPlayerModal .list-group-item.reply-align .comment-actions { margin-left: 40px; }
          `;
                    document.head.appendChild(st);
                }
                // Ensure mention-highlight exists globally in case theme CSS is overridden
                if (!document.getElementById('mention-highlight-global')) {
                    const st2 = document.createElement('style');
                    st2.id = 'mention-highlight-global';
                    st2.textContent = `.mention-highlight{background-color:rgba(25,135,84,0.12);color:#0f5132;font-weight:600;padding:0 2px;border-radius:3px}`;
                    document.head.appendChild(st2);
                }
            } catch (_) {}
            // A11y: track previously focused element and ensure modal is not inert when shown
            const lastFocused = document.activeElement;
            try {
                modalEl.removeAttribute('inert');
            } catch (_) {}
            modal.show();
            // Ensure player receives focus soon after modal opens so keyboard shortcuts (F/M) work
            try {
                setTimeout(() => {
                    if (video && typeof video.focus === 'function') video.focus();
                }, 150);
            } catch (_) {}
            // Set video source programmatically to avoid strict type mismatches on <source>
            try {
                if (video) {
                    video.preload = 'metadata';
                    video.src = item.stream_url || '';
                    // Inject caption tracks if provided by API
                    try {
                        if (Array.isArray(item.captions) && item.captions.length > 0) {
                            item.captions.forEach((cap) => {
                                try {
                                    const tr = document.createElement('track');
                                    tr.kind = cap.kind || 'subtitles';
                                    // Normalize language code: prefer two-letter BCP-47 code
                                    const rawLang = String(cap.lang || '').toLowerCase();
                                    const normLang = rawLang === 'eng' ? 'en' : rawLang || 'en';
                                    // Label fallback: human-friendly name or uppercase code
                                    const label = cap.label
                                        ? String(cap.label)
                                        : normLang === 'en'
                                          ? 'English'
                                          : normLang.toUpperCase();
                                    tr.label = label;
                                    tr.srclang = normLang; // HTML spec: srclang is required for subtitles in many browsers
                                    if (cap.url) tr.src = String(cap.url);
                                    if (cap.default) tr.default = true;
                                    video.appendChild(tr);
                                } catch (_) {}
                            });
                        }
                    } catch (_) {}
                }
                console.debug('[Resources] Video modal opened', {
                    rid,
                    stream_url: item.stream_url,
                    mime: item.mime_type
                });
            } catch (_) {}

            // Initialize modern Plyr UI if available
            try {
                if (window.Plyr && video) {
                    // Determine preferred captions language from created <track> elements
                    const captionTracks = (() => {
                        try {
                            return Array.from(
                                video.querySelectorAll(
                                    'track[kind="subtitles"],track[kind="captions"]'
                                )
                            );
                        } catch (_) {
                            return [];
                        }
                    })();
                    const preferredCaptionLang = (() => {
                        try {
                            const en = captionTracks.find((tr) =>
                                (tr.srclang || '').toLowerCase().startsWith('en')
                            );
                            return en ? 'en' : captionTracks[0]?.srclang || 'auto';
                        } catch (_) {
                            return 'auto';
                        }
                    })();

                    plyrPlayer = new Plyr(video, {
                        controls: [
                            'play-large',
                            'rewind',
                            'play',
                            'fast-forward',
                            'progress',
                            'current-time',
                            'duration',
                            'mute',
                            'volume',
                            'captions',
                            'pip',
                            'airplay',
                            'fullscreen'
                        ],
                        speed: { selected: 1, options: [0.5, 0.75, 1, 1.25, 1.5, 2] },
                        tooltips: { controls: true, seek: true },
                        // Allow keyboard shortcuts when player is focused or globally while the modal is open
                        keyboard: { focused: true, global: true },
                        // Configure skip time for rewind/fast-forward and arrow keys
                        seekTime: skipStepSec,
                        // Explicitly enable captions UI and prefer a sensible language
                        captions: {
                            active: captionTracks.length > 0,
                            language: preferredCaptionLang || 'auto',
                            update: true
                        },
                        fullscreen: { enabled: true, fallback: true, iosNative: true }
                    });

                    // Restore saved playback speed preference from localStorage (if any)
                    try {
                        const raw = localStorage.getItem('resources.playbackSpeed');
                        if (raw != null && raw !== '') {
                            let sv = parseFloat(raw);
                            if (!Number.isNaN(sv)) {
                                // Clamp to supported slider range
                                sv = Math.max(0.5, Math.min(2, sv));
                                try {
                                    plyrPlayer.speed = sv;
                                } catch (_) {}
                            }
                        }
                    } catch (_) {}

                    // Ensure proper sizing in fullscreen
                    const dialog = modalEl.querySelector('.modal-dialog');
                    const applyEnter = () => {
                        try {
                            if (dialog) dialog.classList.add('modal-fullscreen');
                            if (wrapper) wrapper.classList.add('is-immersive');
                            if (video) {
                                video.style.maxHeight = '';
                                video.style.height = '';
                                video.style.width = '';
                            }
                            // Best-effort: on small devices, try to auto-rotate to landscape in fullscreen
                            try {
                                const smallDevice = !!(
                                    window.matchMedia &&
                                    window.matchMedia('(max-width: 768px)').matches
                                );
                                if (
                                    smallDevice &&
                                    window.screen &&
                                    screen.orientation &&
                                    typeof screen.orientation.lock === 'function'
                                ) {
                                    screen.orientation.lock('landscape').catch(() => {});
                                }
                            } catch (_) {}
                            // Ensure playback panel remains visible/clickable in true fullscreen by
                            // reparenting it inside the Plyr root (only fullscreen subtree is rendered)
                            try {
                                const st = modalEl._playbackState;
                                const plyrRoot = modalEl.querySelector('.plyr');
                                if (st && st.panel && plyrRoot && !plyrRoot.contains(st.panel)) {
                                    plyrRoot.appendChild(st.panel);
                                }
                                // Also reparent skip overlays and lock FAB into the Plyr root so they remain visible in fullscreen
                                try {
                                    if (plyrRoot && wrapper) {
                                        const moveList = Array.from(
                                            wrapper.querySelectorAll(
                                                '.skip-overlay, [data-lock-fab]'
                                            )
                                        );
                                        moveList.forEach((el) => {
                                            if (!plyrRoot.contains(el)) plyrRoot.appendChild(el);
                                        });
                                    }
                                } catch (_) {}
                            } catch (_) {}
                        } catch (_) {}
                    };

                    const applyExit = () => {
                        try {
                            if (dialog) dialog.classList.remove('modal-fullscreen');
                            if (wrapper) wrapper.classList.remove('is-immersive');
                            if (video) {
                                video.style.maxHeight = '';
                                video.style.height = '';
                                video.style.width = '';
                            }
                            // Unlock orientation if we attempted to lock
                            try {
                                if (
                                    window.screen &&
                                    screen.orientation &&
                                    typeof screen.orientation.unlock === 'function'
                                )
                                    screen.orientation.unlock();
                            } catch (_) {}
                            // Hide playback panel if open
                            try {
                                const st = modalEl._playbackState;
                                if (st && typeof st.hidePanel === 'function') st.hidePanel();
                            } catch (_) {}
                            // Move playback panel back to the wrapper when leaving fullscreen
                            try {
                                const st = modalEl._playbackState;
                                if (st && st.panel && wrapper && !wrapper.contains(st.panel)) {
                                    wrapper.appendChild(st.panel);
                                }
                                // Move overlays and FAB back into the wrapper
                                try {
                                    if (wrapper) {
                                        const plyrRoot = modalEl.querySelector('.plyr');
                                        const moveList = Array.from(
                                            (plyrRoot || document).querySelectorAll(
                                                '.skip-overlay, [data-lock-fab]'
                                            )
                                        ).filter((el) => el.closest('#videoPlayerModal'));
                                        moveList.forEach((el) => {
                                            if (!wrapper.contains(el)) wrapper.appendChild(el);
                                        });
                                    }
                                } catch (_) {}
                            } catch (_) {}
                        } catch (_) {}
                    };

                    // Failsafes and event wiring for fullscreen
                    try {
                        if (plyrPlayer && typeof plyrPlayer.on === 'function') {
                            plyrPlayer.on('enterfullscreen', applyEnter);
                            plyrPlayer.on('exitfullscreen', applyExit);
                        }
                    } catch (_) {}
                    try {
                        modalEl.addEventListener('hide.bs.modal', applyExit, { once: true });
                    } catch (_) {}
                    try {
                        const fsHandler = () => {
                            try {
                                const inFs = !!(
                                    document.fullscreenElement ||
                                    document.webkitFullscreenElement ||
                                    document.msFullscreenElement
                                );
                                if (inFs) applyEnter();
                                else applyExit();
                            } catch (_) {}
                        };
                        document.addEventListener('fullscreenchange', fsHandler);
                        document.addEventListener('webkitfullscreenchange', fsHandler);
                        document.addEventListener('msfullscreenchange', fsHandler);
                        // store for cleanup
                        modalEl._resourcesFsHandler = fsHandler;
                    } catch (_) {}

                    // Unified Playback panel (replaces Plyr settings/Speed/Skip UIs)
                    const renderPlaybackPanel = () => {
                        const wrapper = body.querySelector('.video-wrapper');
                        if (!wrapper) return null;
                        let panel = body.querySelector('[data-playback-panel]');
                        if (panel) return panel;
                        panel = document.createElement('div');
                        panel.setAttribute('data-playback-panel', '');
                        panel.setAttribute('role', 'dialog');
                        panel.setAttribute('aria-modal', 'false');
                        panel.setAttribute('aria-labelledby', 'playbackPanelTitle');
                        panel.className = 'card shadow border-0';
                        panel.style.position = 'absolute';
                        panel.style.right = '0.75rem';
                        panel.style.bottom = '3.25rem';
                        panel.style.minWidth = '260px';
                        // Ensure panel is above Plyr controls in fullscreen (controls z-index ~10010)
                        panel.style.zIndex = '10120';
                        panel.hidden = true;
                        panel.tabIndex = -1;

                        const currentSpeed = () => {
                            try {
                                return Math.max(
                                    0.25,
                                    Math.min(2, parseFloat(plyrPlayer?.speed || 1))
                                );
                            } catch (_) {
                                return 1;
                            }
                        };
                        const setSpeed = (v) => {
                            try {
                                if (plyrPlayer) plyrPlayer.speed = v;
                            } catch (_) {}
                            try {
                                localStorage.setItem('resources.playbackSpeed', String(v));
                            } catch (_) {}
                        };
                        const setSkip = (v) => {
                            try {
                                skipStepSec = parseInt(v, 10);
                            } catch (_) {
                                skipStepSec = 10;
                            }
                            try {
                                localStorage.setItem('resources.skipStepSec', String(skipStepSec));
                            } catch (_) {}
                            try {
                                if (plyrPlayer && plyrPlayer.config)
                                    plyrPlayer.config.seekTime = skipStepSec;
                            } catch (_) {}
                            try {
                                const isTwo = skipStepSec >= 10 && skipStepSec < 100;
                                const nums = body.querySelectorAll('.skip-overlay .num');
                                nums.forEach((n) => {
                                    n.textContent = String(skipStepSec);
                                    n.classList.toggle('two-digit', isTwo);
                                });
                            } catch (_) {}
                        };

                        const speedVal = currentSpeed();
                        const skipVal = skipStepSec;

                        panel.innerHTML = `
              <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                  <i class="fas fa-cog" aria-hidden="true"></i>
                  <strong id="playbackPanelTitle">Playback</strong>
                </div>
                <button type="button" class="btn btn-sm btn-outline-light" data-close-panel aria-label="Close">✕</button>
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <label for="pbSpeed" class="form-label">Speed: <span data-speed-label>${speedVal.toFixed(2).replace(/\.00$/, '')}×</span></label>
                  <input type="range" class="form-range" id="pbSpeed" min="0.5" max="2" step="0.25" value="${speedVal}">
                </div>
                <div class="mb-2">
                  <div class="form-label">Skip time</div>
                  <div class="d-flex flex-wrap gap-2" role="radiogroup" aria-label="Skip time">
                    ${[5, 10, 15, 30]
                        .map(
                            (v) => `
                      <label class="btn btn-sm ${v === skipVal ? 'btn-success' : 'btn-outline-success'}" data-skip-opt>
                        <input type="radio" name="pbSkip" value="${v}" ${v === skipVal ? 'checked' : ''} class="visually-hidden">
                        ${v}s
                      </label>
                    `
                        )
                        .join('')}
                  </div>
                </div>
                <div class="d-grid mb-3">
                  <button type="button" class="btn btn-outline-secondary" data-reset-playback>Reset defaults (1×, 10s)</button>
                </div>
                <div class="mt-2 d-flex flex-wrap gap-2 align-items-center" aria-label="More playback controls">
                  <button type="button" class="btn btn-sm btn-outline-success" data-loop-toggle aria-pressed="false">
                    <i class="fas fa-sync me-1" aria-hidden="true"></i> Loop video
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-success" data-copy-timestamp title="Copy URL with current timestamp">
                    <i class="fas fa-link me-1" aria-hidden="true"></i> Copy timestamp URL
                  </button>
                </div>
              </div>
            `;

                        // Wire close button
                        try {
                            panel
                                .querySelector('[data-close-panel]')
                                ?.addEventListener('click', () => {
                                    panel.hidden = true;
                                    const btn = modalEl.querySelector('[data-playback-toggle]');
                                    if (btn) btn.setAttribute('aria-expanded', 'false');
                                });
                        } catch (_) {}

                        // Wire speed slider
                        try {
                            const speedInput = panel.querySelector('#pbSpeed');
                            const speedLabel = panel.querySelector('[data-speed-label]');
                            const updateSpeedUI = (val) => {
                                try {
                                    speedLabel.textContent = `${parseFloat(val).toFixed(2).replace(/\.00$/, '')}×`;
                                } catch (_) {}
                            };
                            speedInput.addEventListener('input', () => {
                                setSpeed(parseFloat(speedInput.value));
                                updateSpeedUI(speedInput.value);
                            });
                        } catch (_) {}

                        // Wire skip radios
                        try {
                            panel.querySelectorAll('[data-skip-opt]').forEach((lbl) => {
                                lbl.addEventListener('click', (e) => {
                                    const input = lbl.querySelector('input[type="radio"]');
                                    if (!input) return;
                                    setSkip(parseInt(input.value, 10));
                                    // update button styles
                                    panel
                                        .querySelectorAll('[data-skip-opt]')
                                        .forEach((x) => x.classList.remove('btn-success'));
                                    panel
                                        .querySelectorAll('[data-skip-opt]')
                                        .forEach((x) => x.classList.add('btn-outline-success'));
                                    lbl.classList.add('btn-success');
                                    lbl.classList.remove('btn-outline-success');
                                });
                            });
                        } catch (_) {}

                        // Reset defaults
                        try {
                            panel
                                .querySelector('[data-reset-playback]')
                                ?.addEventListener('click', () => {
                                    setSpeed(1);
                                    setSkip(10);
                                    const speedInput = panel.querySelector('#pbSpeed');
                                    const speedLabel = panel.querySelector('[data-speed-label]');
                                    if (speedInput) speedInput.value = '1';
                                    if (speedLabel) speedLabel.textContent = '1×';
                                    panel
                                        .querySelectorAll('[data-skip-opt] input[type="radio"]')
                                        .forEach((inp) => {
                                            inp.checked = parseInt(inp.value, 10) === 10;
                                        });
                                    panel.querySelectorAll('[data-skip-opt]').forEach((lbl) => {
                                        const v = parseInt(
                                            lbl.querySelector('input')?.value || '0',
                                            10
                                        );
                                        lbl.classList.toggle('btn-success', v === 10);
                                        lbl.classList.toggle('btn-outline-success', v !== 10);
                                    });
                                });
                        } catch (_) {}

                        // Additional controls inside panel: Loop and Copy Timestamp URL
                        try {
                            // Toast helper (Swal -> Bootstrap Toast -> console)
                            const toastInfo = (msg) => {
                                try {
                                    if (window.Swal) {
                                        Swal.fire({
                                            toast: true,
                                            position: 'bottom',
                                            timer: 1600,
                                            showConfirmButton: false,
                                            icon: 'info',
                                            title: msg
                                        });
                                        return;
                                    }
                                } catch (_) {}
                                try {
                                    if (window.bootstrap && bootstrap.Toast) {
                                        const holder = document.createElement('div');
                                        holder.innerHTML = `
                      <div class="toast align-items-center text-bg-dark border-0" role="status" aria-live="polite" aria-atomic="true" style="position:fixed; left:50%; transform:translateX(-50%); bottom: 1rem; z-index: 10120">
                        <div class="d-flex">
                          <div class="toast-body">${msg}</div>
                          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                      </div>`;
                                        const toastEl = holder.firstElementChild;
                                        modalEl.appendChild(toastEl);
                                        const t = new bootstrap.Toast(toastEl, { delay: 1600 });
                                        toastEl.addEventListener(
                                            'hidden.bs.toast',
                                            () => {
                                                try {
                                                    toastEl.remove();
                                                } catch (_) {}
                                            },
                                            { once: true }
                                        );
                                        t.show();
                                        return;
                                    }
                                } catch (_) {}
                                try {
                                    console.info(msg);
                                } catch (_) {}
                            };

                            // Loop toggle
                            const loopBtn = panel.querySelector('[data-loop-toggle]');
                            const setLoopUI = (on) => {
                                try {
                                    loopBtn?.setAttribute('aria-pressed', on ? 'true' : 'false');
                                    loopBtn?.classList.toggle('btn-success', !!on);
                                    loopBtn?.classList.toggle('btn-outline-success', !on);
                                } catch (_) {}
                            };
                            loopBtn?.addEventListener('click', () => {
                                try {
                                    if (!video) return;
                                    video.loop = !video.loop;
                                    setLoopUI(!!video.loop);
                                    toastInfo(video.loop ? 'Loop enabled' : 'Loop disabled');
                                } catch (_) {}
                            });
                            try {
                                setLoopUI(!!(video && video.loop));
                            } catch (_) {}

                            // Copy timestamp URL
                            const copyBtn = panel.querySelector('[data-copy-timestamp]');
                            const fmtTime = (s) => {
                                try {
                                    s = Math.max(0, Math.floor(Number(s) || 0));
                                    const m = Math.floor(s / 60);
                                    const ss = String(s % 60).padStart(2, '0');
                                    return `${m}:${ss}`;
                                } catch (_) {
                                    return '0:00';
                                }
                            };
                            copyBtn?.addEventListener('click', async () => {
                                try {
                                    const cur = video
                                        ? Math.floor(Number(video.currentTime) || 0)
                                        : 0;
                                    const url = new URL(window.location.href);
                                    url.searchParams.set('t', String(cur));
                                    await navigator.clipboard.writeText(url.toString());
                                    toastInfo(`Copied timestamp URL (${fmtTime(cur)})`);
                                } catch (_) {}
                            });
                        } catch (_) {}

                        // Quick actions submenu removed
                        wrapper.appendChild(panel);
                        return panel;
                    };

                    const installPlaybackButton = () => {
                        try {
                            const root = modalEl.querySelector('.plyr');
                            const controls = root ? root.querySelector('.plyr__controls') : null;
                            if (!controls) return false;
                            if (controls.querySelector('[data-playback-toggle]')) return true;
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'plyr__control';
                            btn.setAttribute('data-playback-toggle', '');
                            btn.setAttribute('aria-haspopup', 'dialog');
                            btn.setAttribute('aria-expanded', 'false');
                            btn.setAttribute('aria-controls', '');
                            btn.setAttribute('aria-label', 'Settings');
                            btn.innerHTML =
                                '<i class="fas fa-cog" aria-hidden="true"></i><span class="visually-hidden">Settings</span>';
                            const before = controls.querySelector('[data-plyr="fullscreen"]');
                            if (before && before.parentNode === controls)
                                controls.insertBefore(btn, before);
                            else controls.appendChild(btn);

                            const panel = renderPlaybackPanel();
                            if (panel && !panel.id)
                                panel.id = `playback-panel-${Math.random().toString(36).slice(2, 8)}`;
                            if (panel) btn.setAttribute('aria-controls', panel.id);

                            const hidePanel = () => {
                                if (!panel) return;
                                panel.hidden = true;
                                btn.setAttribute('aria-expanded', 'false');
                            };
                            const showPanel = () => {
                                if (!panel) return;
                                panel.hidden = false;
                                btn.setAttribute('aria-expanded', 'true');
                            };
                            btn.addEventListener('click', () => {
                                if (!panel) return;
                                if (panel.hidden) showPanel();
                                else hidePanel();
                            });
                            // Click-outside to close (store handler for cleanup)
                            const handleDocClick = (ev) => {
                                if (!panel || panel.hidden) return;
                                const within = panel.contains(ev.target) || btn.contains(ev.target);
                                if (!within) hidePanel();
                            };
                            document.addEventListener('click', handleDocClick);
                            // Expose for cleanup on modal close
                            try {
                                modalEl._playbackState = { btn, panel, hidePanel, showPanel };
                                modalEl._playbackDocClick = handleDocClick;
                                modalEl._detachPlaybackPanel = () => {
                                    try {
                                        if (modalEl._playbackDocClick) {
                                            document.removeEventListener(
                                                'click',
                                                modalEl._playbackDocClick
                                            );
                                            delete modalEl._playbackDocClick;
                                        }
                                    } catch (_) {}
                                    try {
                                        if (
                                            modalEl._playbackState &&
                                            typeof modalEl._playbackState.hidePanel === 'function'
                                        )
                                            modalEl._playbackState.hidePanel();
                                    } catch (_) {}
                                    try {
                                        delete modalEl._playbackState;
                                    } catch (_) {}
                                };
                            } catch (_) {}
                            return true;
                        } catch (_) {
                            return false;
                        }
                    };

                    const ensurePlaybackButtonAppears = () => {
                        let tries = 0;
                        const attempt = () => {
                            if (installPlaybackButton() || tries++ > 20) return;
                            setTimeout(attempt, 200);
                        };
                        attempt();
                    };

                    // Add tips (i) button into Plyr controls on the right
                    const installTipsButton = () => {
                        try {
                            const root = modalEl.querySelector('.plyr');
                            const controls = root ? root.querySelector('.plyr__controls') : null;
                            if (!controls) return false;
                            if (controls.querySelector('[data-info-tips]')) return true;
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'plyr__control';
                            btn.setAttribute('data-info-tips', '');
                            btn.setAttribute('aria-label', 'Video tips');
                            btn.setAttribute('data-bs-toggle', 'tooltip');
                            btn.setAttribute('data-bs-placement', 'top');
                            btn.setAttribute(
                                'data-bs-title',
                                'Shortcuts: ←/→ skip, F fullscreen, M mute'
                            );
                            btn.innerHTML =
                                '<span aria-hidden="true" style="font-weight:700">i</span>';
                            const before = controls.querySelector('[data-plyr="fullscreen"]');
                            if (before && before.parentNode === controls)
                                controls.insertBefore(btn, before);
                            else controls.appendChild(btn);
                            try {
                                if (window.bootstrap && bootstrap.Tooltip)
                                    new bootstrap.Tooltip(btn);
                            } catch (_) {}
                            return true;
                        } catch (_) {
                            return false;
                        }
                    };

                    // Add Lock toggle button into Plyr controls
                    const installLockButton = () => {
                        try {
                            const wrapper = (() => {
                                try {
                                    return body.querySelector('.video-wrapper');
                                } catch (_) {
                                    return null;
                                }
                            })();
                            if (!wrapper) return false;
                            // Prevent duplicates if already present anywhere within modal
                            if (modalEl.querySelector('[data-lock-toggle]')) return true;
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'plyr__control';
                            btn.setAttribute('data-lock-toggle', '');
                            btn.setAttribute('aria-pressed', 'false');
                            btn.setAttribute('aria-label', 'Lock controls');
                            btn.setAttribute('title', 'Lock controls (disables shortcuts)');
                            btn.innerHTML =
                                '<i class="fas fa-lock-open" aria-hidden="true"></i><span class="visually-hidden">Lock controls</span>';
                            // Append as floating overlay inside wrapper (positioned by CSS)
                            wrapper.appendChild(btn);

                            // Control lock state holder and helpers
                            const srQa = (() => {
                                try {
                                    return body.querySelector('[data-sr-qa]');
                                } catch (_) {
                                    return null;
                                }
                            })();
                            // wrapper already defined above

                            const updateUIForLock = (locked) => {
                                try {
                                    if (wrapper) wrapper.classList.toggle('is-locked', !!locked);
                                } catch (_) {}
                                try {
                                    modalEl.classList.toggle('is-locked', !!locked);
                                } catch (_) {}
                                try {
                                    const plyrRoot = modalEl.querySelector('.plyr');
                                    if (plyrRoot) plyrRoot.classList.toggle('is-locked', !!locked);
                                } catch (_) {}
                                // Quick Actions tray removed; nothing to disable there
                                try {
                                    if (srQa)
                                        srQa.textContent = locked
                                            ? 'Controls locked'
                                            : 'Controls unlocked';
                                } catch (_) {}
                                try {
                                    // Update button visuals
                                    btn.setAttribute('aria-pressed', locked ? 'true' : 'false');
                                    btn.setAttribute(
                                        'aria-label',
                                        locked ? 'Unlock controls' : 'Lock controls'
                                    );
                                    btn.innerHTML = locked
                                        ? '<i class="fas fa-lock" aria-hidden="true"></i><span class="visually-hidden">Unlock controls</span>'
                                        : '<i class="fas fa-lock-open" aria-hidden="true"></i><span class="visually-hidden">Lock controls</span>';
                                } catch (_) {}
                            };

                            const lockKeyCapture = (ev) => {
                                try {
                                    // Only while modal is visible and target is inside the modal
                                    if (!modalEl.classList.contains('show')) return;
                                    if (!modalEl.contains(ev.target)) return;
                                    // Allow typing in inputs and contenteditable
                                    const t = ev.target;
                                    if (
                                        t &&
                                        (t.tagName === 'INPUT' ||
                                            t.tagName === 'TEXTAREA' ||
                                            t.isContentEditable)
                                    )
                                        return;
                                    // Let Escape bubble to allow closing panels/modals
                                    if (ev.key === 'Escape') return;
                                    // Allow focus navigation so users can reach the Lock toggle
                                    if (ev.key === 'Tab') return;
                                    // Allow events on the Lock toggle itself so it can be activated via keyboard
                                    try {
                                        const lockBtn = modalEl.querySelector('[data-lock-toggle]');
                                        if (lockBtn && lockBtn.contains(ev.target)) return;
                                    } catch (_) {}
                                    // While locked, do not trigger any player visuals or actions
                                    ev.preventDefault();
                                    ev.stopPropagation();
                                    if (ev.stopImmediatePropagation) ev.stopImmediatePropagation();
                                } catch (_) {}
                            };

                            // Also capture Arrow keys globally while locked so overlays don't trigger from global handlers
                            const lockArrowGlobalCapture = (ev) => {
                                try {
                                    if (!modalEl.classList.contains('show')) return;
                                    const k = ev.key;
                                    if (k === 'ArrowLeft' || k === 'ArrowRight') {
                                        ev.preventDefault();
                                        ev.stopPropagation();
                                        if (ev.stopImmediatePropagation)
                                            ev.stopImmediatePropagation();
                                    }
                                } catch (_) {}
                            };

                            const setLocked = (locked) => {
                                try {
                                    modalEl._controlLock = modalEl._controlLock || {
                                        locked: false
                                    };
                                    modalEl._controlLock.locked = !!locked;
                                    updateUIForLock(!!locked);
                                    // If locking, ensure any playback/settings panel is closed
                                    try {
                                        if (
                                            locked &&
                                            modalEl._playbackState &&
                                            typeof modalEl._playbackState.hidePanel === 'function'
                                        ) {
                                            modalEl._playbackState.hidePanel();
                                        }
                                    } catch (_) {}
                                    // Attach or remove capture-level blocker to preempt Plyr/global shortcuts
                                    try {
                                        if (locked) {
                                            if (!modalEl._lockKeyCapture) {
                                                document.addEventListener(
                                                    'keydown',
                                                    lockKeyCapture,
                                                    true
                                                );
                                                modalEl._lockKeyCapture = lockKeyCapture;
                                            }
                                            if (!modalEl._lockArrowGlobalCapture) {
                                                document.addEventListener(
                                                    'keydown',
                                                    lockArrowGlobalCapture,
                                                    true
                                                );
                                                modalEl._lockArrowGlobalCapture =
                                                    lockArrowGlobalCapture;
                                            }
                                        } else {
                                            if (modalEl._lockKeyCapture) {
                                                document.removeEventListener(
                                                    'keydown',
                                                    modalEl._lockKeyCapture,
                                                    true
                                                );
                                                delete modalEl._lockKeyCapture;
                                            }
                                            if (modalEl._lockArrowGlobalCapture) {
                                                document.removeEventListener(
                                                    'keydown',
                                                    modalEl._lockArrowGlobalCapture,
                                                    true
                                                );
                                                delete modalEl._lockArrowGlobalCapture;
                                            }
                                        }
                                    } catch (_) {}
                                } catch (_) {}
                            };

                            // Initialize state object if missing
                            try {
                                if (!modalEl._controlLock) modalEl._controlLock = { locked: false };
                            } catch (_) {}

                            btn.addEventListener('click', () => {
                                try {
                                    const cur = !!(
                                        modalEl._controlLock && modalEl._controlLock.locked
                                    );
                                    setLocked(!cur);
                                } catch (_) {}
                            });

                            // Expose control helpers for debugging/automation
                            try {
                                modalEl._setControlsLocked = setLocked;
                            } catch (_) {}

                            return true;
                        } catch (_) {
                            return false;
                        }
                    };

                    // Retry ensure the (i) button appears similar to skip setting
                    const ensureTipsButtonAppears = () => {
                        let tries = 0;
                        const attempt = () => {
                            if (installTipsButton() || tries++ > 20) return;
                            setTimeout(attempt, 200);
                        };
                        attempt();
                    };

                    // Floating Lock FAB (mid-left), Netflix-style
                    const ensureLockFab = () => {
                        try {
                            const wrapper =
                                body.querySelector('.video-wrapper') ||
                                modalEl.querySelector('.plyr');
                            if (!wrapper) return false;
                            let fab = wrapper.querySelector('[data-lock-fab]');
                            if (!fab) {
                                fab = document.createElement('button');
                                fab.type = 'button';
                                fab.setAttribute('data-lock-fab', '');
                                fab.setAttribute('aria-label', 'Lock controls');
                                fab.innerHTML = '<i class="fas fa-lock-open"></i>';
                                wrapper.appendChild(fab);
                                fab.addEventListener('click', () => {
                                    try {
                                        const cur = !!(
                                            modalEl._controlLock && modalEl._controlLock.locked
                                        );
                                        if (typeof modalEl._setControlsLocked === 'function') {
                                            modalEl._setControlsLocked(!cur);
                                        }
                                        const now = !!(
                                            modalEl._controlLock && modalEl._controlLock.locked
                                        );
                                        fab.innerHTML = now
                                            ? '<i class="fas fa-lock"></i>'
                                            : '<i class="fas fa-lock-open"></i>';
                                    } catch (_) {}
                                });
                            }
                            const now = !!(modalEl._controlLock && modalEl._controlLock.locked);
                            fab.innerHTML = now
                                ? '<i class="fas fa-lock"></i>'
                                : '<i class="fas fa-lock-open"></i>';
                            return true;
                        } catch (_) {
                            return false;
                        }
                    };

                    // Absolute fallback: fixed-position FAB inside modal content
                    const ensureGlobalFab = () => {
                        try {
                            const host = modalEl.querySelector('.modal-content') || modalEl;
                            if (!host) return false;
                            let fab = host.querySelector('[data-lock-fab-global]');
                            if (!fab) {
                                fab = document.createElement('button');
                                fab.type = 'button';
                                fab.setAttribute('data-lock-fab-global', '');
                                fab.setAttribute('aria-label', 'Lock controls');
                                fab.innerHTML = '<i class="fas fa-lock-open"></i>';
                                host.appendChild(fab);
                                fab.addEventListener('click', () => {
                                    try {
                                        const cur = !!(
                                            modalEl._controlLock && modalEl._controlLock.locked
                                        );
                                        if (typeof modalEl._setControlsLocked === 'function') {
                                            modalEl._setControlsLocked(!cur);
                                        }
                                        const now = !!(
                                            modalEl._controlLock && modalEl._controlLock.locked
                                        );
                                        fab.innerHTML = now
                                            ? '<i class="fas fa-lock"></i>'
                                            : '<i class="fas fa-lock-open"></i>';
                                    } catch (_) {}
                                });
                            }
                            const now = !!(modalEl._controlLock && modalEl._controlLock.locked);
                            fab.innerHTML = now
                                ? '<i class="fas fa-lock"></i>'
                                : '<i class="fas fa-lock-open"></i>';
                            return true;
                        } catch (_) {
                            return false;
                        }
                    };

                    // Ensure Lock button appears (retry as Plyr builds controls)
                    const ensureLockButtonAppears = () => {
                        let tries = 0;
                        const attempt = () => {
                            if (installLockButton() || tries++ > 20) return;
                            setTimeout(attempt, 200);
                        };
                        attempt();
                    };

                    // Ensure floating Lock FAB appears (wrapper may attach slightly later)
                    const ensureLockFabAppears = () => {
                        let tries = 0;
                        let ok = false;
                        const attempt = () => {
                            if (ensureLockFab()) {
                                ok = true;
                                return;
                            }
                            if (tries++ > 20) {
                                if (!ok) ensureGlobalFab();
                                return;
                            }
                            setTimeout(attempt, 200);
                        };
                        attempt();
                    };

                    try {
                        plyrPlayer.on('ready', () => {
                            // Defer to ensure DOM is fully built
                            setTimeout(() => {
                                ensurePlaybackButtonAppears();
                                ensureTipsButtonAppears();
                                ensureLockButtonAppears();
                                ensureLockFabAppears();
                                // Live progress ring updates bound to the actual video element (if present)
                                try {
                                    const rid = parseInt(item?.id || 0, 10);
                                    const videoEl = modalEl.querySelector('video');
                                    if (rid && videoEl) {
                                        const applyRing = () => {
                                            try {
                                                const pct =
                                                    videoEl.duration && videoEl.duration > 0
                                                        ? Math.min(
                                                              100,
                                                              (videoEl.currentTime /
                                                                  videoEl.duration) *
                                                                  100
                                                          )
                                                        : 0;
                                                const ring = document.querySelector(
                                                    `.resource-item[data-id="${rid}"] .progress-ring`
                                                );
                                                if (ring) {
                                                    const val = Math.round(pct);
                                                    ring.style.setProperty('--p', String(val));
                                                    ring.setAttribute('data-label', `${val}%`);
                                                }
                                                // Persist locally so list restores after refresh
                                                try {
                                                    setLocalProgress(
                                                        rid,
                                                        Math.round(pct),
                                                        Math.floor(videoEl.currentTime || 0)
                                                    );
                                                } catch (_) {}
                                            } catch (_) {}
                                        };
                                        videoEl.addEventListener('timeupdate', applyRing);
                                        videoEl.addEventListener('loadedmetadata', applyRing, {
                                            once: true
                                        });
                                        // Store cleanup on modal close
                                        modalEl.addEventListener(
                                            'hidden.bs.modal',
                                            () => {
                                                try {
                                                    videoEl.removeEventListener(
                                                        'timeupdate',
                                                        applyRing
                                                    );
                                                } catch (_) {}
                                            },
                                            { once: true }
                                        );
                                        applyRing();
                                    }
                                } catch (_) {}
                            }, 0);
                        });
                    } catch (_) {
                        // Fallback if events fail
                        setTimeout(() => {
                            ensurePlaybackButtonAppears();
                            ensureTipsButtonAppears();
                            ensureLockButtonAppears();
                            ensureLockFabAppears();
                        }, 300);
                    }
                }
            } catch (e) {
                try {
                    console.warn('[Resources] Plyr init failed', e);
                } catch (_) {}
            }

            // (i) tooltip now lives inside Plyr controls; no separate footer icon

            // Visual feedback for skip actions (plate with per-step number; no multiplier)
            const showOverlay = (side /* 'left'|'right' */, amountSec) => {
                const el = side === 'right' ? skipRight : skipLeft;
                if (!el) return;
                try {
                    const amt = Math.max(1, parseInt(amountSec || skipStepSec, 10));
                    const plate = el.querySelector('.plate');
                    const numEl = el.querySelector('.num');
                    const arrow = el.querySelector('.arrow');
                    const prefersReduce = !!(
                        window.matchMedia &&
                        window.matchMedia('(prefers-reduced-motion: reduce)').matches
                    );

                    // Trigger subtle angled side-wash pulse to reinforce direction
                    const washEl = side === 'right' ? washRight : washLeft;
                    if (!prefersReduce && washEl) {
                        try {
                            washEl.classList.remove('d-none');
                            // retrigger animation
                            washEl.classList.remove('anim-wash');
                            void washEl.offsetWidth;
                            washEl.classList.add('anim-wash');
                            const onWashEnd = () => {
                                washEl.classList.remove('anim-wash');
                                washEl.classList.add('d-none');
                                washEl.removeEventListener('animationend', onWashEnd);
                            };
                            washEl.addEventListener('animationend', onWashEnd);
                        } catch (_) {}
                    }

                    // Trigger edge strobe flash per skip (quick, transparent flash)
                    const strobeEl = side === 'right' ? strobeRight : strobeLeft;
                    if (!prefersReduce && strobeEl) {
                        try {
                            strobeEl.classList.remove('d-none');
                            strobeEl.classList.remove('anim-strobe');
                            void strobeEl.offsetWidth;
                            strobeEl.classList.add('anim-strobe');
                            const onStrobeEnd = () => {
                                strobeEl.classList.remove('anim-strobe');
                                strobeEl.classList.add('d-none');
                                strobeEl.removeEventListener('animationend', onStrobeEnd);
                            };
                            strobeEl.addEventListener('animationend', onStrobeEnd);
                        } catch (_) {}
                    }

                    // Update per-step number (no aggregation displayed)
                    if (numEl) {
                        numEl.textContent = String(amt);
                        try {
                            numEl.classList.toggle('two-digit', amt >= 10 && amt < 100);
                        } catch (_) {}
                    }

                    // Announce cumulative amount to screen readers politely
                    try {
                        const sr = body.querySelector('[data-sr-skip]');
                        if (sr)
                            sr.textContent =
                                side === 'right'
                                    ? `Skipped forward ${amt} seconds`
                                    : `Rewound ${amt} seconds`;
                    } catch (_) {}

                    // Show + pop animation on plate + arrow sweep
                    el.classList.remove('d-none');
                    el.style.opacity = '1';
                    if (!prefersReduce && plate) {
                        plate.classList.remove('anim-pop');
                        void plate.offsetWidth;
                        plate.classList.add('anim-pop');
                        const onEnd = () => {
                            plate.classList.remove('anim-pop');
                            plate.removeEventListener('animationend', onEnd);
                        };
                        plate.addEventListener('animationend', onEnd);
                    }
                    if (!prefersReduce && arrow) {
                        arrow.classList.remove('anim-sweep');
                        void arrow.offsetWidth;
                        arrow.classList.add('anim-sweep');
                        const onEndA = () => {
                            arrow.classList.remove('anim-sweep');
                            arrow.removeEventListener('animationend', onEndA);
                        };
                        arrow.addEventListener('animationend', onEndA);
                    }

                    // Reset hide timer so rapid presses extend visibility
                    clearTimeout(el._hideTimer);
                    const aggWindow = prefersReduce ? 200 : 360; // ms
                    const fadeDur = prefersReduce ? 120 : 180; // ms
                    el._hideTimer = setTimeout(() => {
                        el.style.opacity = '0';
                        setTimeout(() => {
                            el.classList.add('d-none');
                        }, fadeDur);
                    }, aggWindow);
                } catch (_) {}
            };

            // Key-based skip overlay (left/right arrows)
            const keyHandler = (ev) => {
                try {
                    // If Playback panel is open, Esc closes it (and prevents modal from closing)
                    if (ev.key === 'Escape') {
                        try {
                            const panel = modalEl.querySelector('[data-playback-panel]');
                            const btn = modalEl.querySelector('[data-playback-toggle]');
                            if (panel && !panel.hidden) {
                                ev.preventDefault();
                                ev.stopPropagation();
                                if (ev.stopImmediatePropagation) ev.stopImmediatePropagation();
                                panel.hidden = true;
                                if (btn) btn.setAttribute('aria-expanded', 'false');
                                return;
                            }
                        } catch (_) {}
                    }
                    // Control Lock: ignore all shortcuts when locked (typing in inputs still allowed)
                    try {
                        const lock = modalEl._controlLock;
                        if (lock && lock.locked) {
                            // Allow default behavior for inputs/contenteditable; otherwise swallow
                            const t = ev.target;
                            if (
                                !(
                                    t &&
                                    (t.tagName === 'INPUT' ||
                                        t.tagName === 'TEXTAREA' ||
                                        t.isContentEditable)
                                )
                            ) {
                                return;
                            }
                        }
                    } catch (_) {}
                    // Ignore Quick Actions and Arrow shortcuts when typing in inputs/textareas/contenteditable
                    const t = ev.target;
                    if (
                        t &&
                        (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)
                    ) {
                        return;
                    }
                    if (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft') {
                        // prevent Plyr's global handler from also skipping (double-skip)
                        try {
                            ev.preventDefault();
                            ev.stopPropagation();
                            if (ev.stopImmediatePropagation) ev.stopImmediatePropagation();
                        } catch (_) {}
                        const amt = Math.abs(skipStepSec);
                        if (ev.key === 'ArrowRight') {
                            try {
                                if (plyrPlayer && typeof plyrPlayer.forward === 'function')
                                    plyrPlayer.forward(amt);
                                else if (video)
                                    video.currentTime = Math.min(
                                        video.duration || Infinity,
                                        (video.currentTime || 0) + amt
                                    );
                            } catch (_) {}
                            showOverlay('right', amt);
                        } else {
                            try {
                                if (plyrPlayer && typeof plyrPlayer.rewind === 'function')
                                    plyrPlayer.rewind(amt);
                                else if (video)
                                    video.currentTime = Math.max(0, (video.currentTime || 0) - amt);
                            } catch (_) {}
                            showOverlay('left', amt);
                        }
                    }
                } catch (_) {}
            };
            modalEl.addEventListener('keydown', keyHandler);

            // Global capture handler so Arrow keys show bubble even on first press (when focus is outside modal)
            const docKeyHandler = (ev) => {
                try {
                    if (!(ev && (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight'))) return;
                    // Ignore if typing in inputs/textareas/contenteditable
                    const t = ev.target;
                    if (
                        t &&
                        (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)
                    )
                        return;
                    // Control Lock: block global arrow handling when locked
                    try {
                        const lock = modalEl._controlLock;
                        if (lock && lock.locked) return;
                    } catch (_) {}
                    // Only act if modal is present/visible
                    const isShown = !!(modalEl && modalEl.classList.contains('show'));
                    if (!isShown) return;
                    // Preempt other handlers (including Plyr's global)
                    try {
                        ev.preventDefault();
                        ev.stopPropagation();
                        if (ev.stopImmediatePropagation) ev.stopImmediatePropagation();
                    } catch (_) {}
                    const amt = Math.abs(skipStepSec);
                    if (ev.key === 'ArrowRight') {
                        try {
                            if (plyrPlayer && typeof plyrPlayer.forward === 'function')
                                plyrPlayer.forward(amt);
                            else if (video)
                                video.currentTime = Math.min(
                                    video.duration || Infinity,
                                    (video.currentTime || 0) + amt
                                );
                        } catch (_) {}
                        showOverlay('right', amt);
                    } else {
                        try {
                            if (plyrPlayer && typeof plyrPlayer.rewind === 'function')
                                plyrPlayer.rewind(amt);
                            else if (video)
                                video.currentTime = Math.max(0, (video.currentTime || 0) - amt);
                        } catch (_) {}
                        showOverlay('left', amt);
                    }
                } catch (_) {}
            };
            document.addEventListener('keydown', docKeyHandler, true);

            // Click-based skip overlay for Plyr buttons
            const clickHandler = (ev) => {
                const btn = ev.target.closest('[data-plyr]');
                if (!btn) return;
                const action = btn.getAttribute('data-plyr');
                if (action === 'fast-forward') showOverlay('right', skipStepSec);
                if (action === 'rewind') showOverlay('left', skipStepSec);
            };
            modalEl.addEventListener('click', clickHandler);

            // Live update: on first playback start, refresh Recent Activity and Stats after a short delay
            try {
                const onFirstPlay = () => {
                    try {
                        setTimeout(() => {
                            try {
                                if (typeof loadRecentActivity === 'function') loadRecentActivity();
                                if (typeof loadStats === 'function') loadStats();
                            } catch (_) {}
                        }, 1500);
                    } catch (_) {}
                    try {
                        video?.removeEventListener('play', onFirstPlay);
                    } catch (_) {}
                };
                video?.addEventListener('play', onFirstPlay, { once: true });
            } catch (_) {}

            // Ensure we remove handlers and timers on cleanup
            const detachInteractions = () => {
                try {
                    modalEl.removeEventListener('keydown', keyHandler);
                } catch (_) {}
                try {
                    document.removeEventListener('keydown', docKeyHandler, true);
                } catch (_) {}
                try {
                    modalEl.removeEventListener('click', clickHandler);
                } catch (_) {}
                try {
                    if (typeof modalEl._detachPlaybackPanel === 'function') {
                        modalEl._detachPlaybackPanel();
                        delete modalEl._detachPlaybackPanel;
                    }
                } catch (_) {}
                // Transcript & secondary toolbar cleanup
                try {
                    if (typeof modalEl._detachTranscript === 'function') {
                        modalEl._detachTranscript();
                        delete modalEl._detachTranscript;
                    }
                } catch (_) {}
                // Control lock cleanup
                try {
                    if (modalEl._lockKeyCapture) {
                        document.removeEventListener('keydown', modalEl._lockKeyCapture, true);
                        delete modalEl._lockKeyCapture;
                    }
                } catch (_) {}
                try {
                    if (modalEl._controlLock) {
                        delete modalEl._controlLock;
                    }
                } catch (_) {}

                if (skipLeft) {
                    clearTimeout(skipLeft._hideTimer);
                    clearTimeout(skipLeft._t1);
                    if (skipLeft._countRaf) {
                        try {
                            cancelAnimationFrame(skipLeft._countRaf);
                        } catch (_) {}
                        skipLeft._countRaf = null;
                    }
                    skipLeft.classList.add('d-none');
                    skipLeft.style.opacity = '0';
                    skipLeft._accAmount = 0;
                    skipLeft._accCount = 0;
                    skipLeft._lastCount = 0;
                    skipLeft._displayedAmount = 0;
                }
                if (skipRight) {
                    clearTimeout(skipRight._hideTimer);
                    clearTimeout(skipRight._t1);
                    if (skipRight._countRaf) {
                        try {
                            cancelAnimationFrame(skipRight._countRaf);
                        } catch (_) {}
                        skipRight._countRaf = null;
                    }
                    skipRight.classList.add('d-none');
                    skipRight.style.opacity = '0';
                    skipRight._accAmount = 0;
                    skipRight._accCount = 0;
                    skipRight._lastCount = 0;
                    skipRight._displayedAmount = 0;
                }
                // Hide and reset side-wash layers
                try {
                    if (washLeft) {
                        washLeft.classList.remove('anim-wash');
                        washLeft.classList.add('d-none');
                    }
                    if (washRight) {
                        washRight.classList.remove('anim-wash');
                        washRight.classList.add('d-none');
                    }
                    if (strobeLeft) {
                        strobeLeft.classList.remove('anim-strobe');
                        strobeLeft.classList.add('d-none');
                    }
                    if (strobeRight) {
                        strobeRight.classList.remove('anim-strobe');
                        strobeRight.classList.add('d-none');
                    }
                } catch (_) {}
                try {
                    const sr = body.querySelector('[data-sr-skip]');
                    if (sr) sr.textContent = '';
                } catch (_) {}
            };
            // Attach to hidden cleanup below by assigning to closure
            modalEl._resourcesDetach = detachInteractions;

            // Restore progress with prompt (Resume or Start over) and near-end auto-reset
            fetch(
                `/NewFolder/student/backend/api/resource_progress.php?resource_id=${encodeURIComponent(rid)}`,
                { credentials: 'include', cache: 'no-store' }
            )
                .then((r) => r.json())
                .then((j) => {
                    if (!video) return;
                    const pos =
                        j && j.progress && j.progress.last_position_seconds
                            ? parseInt(j.progress.last_position_seconds, 10)
                            : 0;
                    const pctFromDbRaw =
                        j && j.progress && j.progress.percent != null ? j.progress.percent : 0;
                    const pctFromDb = (() => {
                        const n = Number(pctFromDbRaw);
                        return isFinite(n) ? n : 0;
                    })();

                    const formatTime = (s) => {
                        try {
                            s = Math.max(0, Math.floor(Number(s) || 0));
                            const mm = Math.floor(s / 60);
                            const ss = s % 60;
                            return `${mm}:${String(ss).padStart(2, '0')}`;
                        } catch (_) {
                            return '0:00';
                        }
                    };

                    const postResetToApi = () => {
                        try {
                            fetch('/NewFolder/student/backend/api/resource_progress.php', {
                                method: 'POST',
                                credentials: 'include',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    resource_id: rid,
                                    last_position_seconds: 0,
                                    percent: 0
                                })
                            }).catch(() => {});
                        } catch (_) {}
                    };

                    const startOver = () => {
                        const apply0 = () => {
                            try {
                                video.currentTime = 0;
                            } catch (_) {}
                        };
                        if (isFinite(video.duration) && video.duration > 0) apply0();
                        else video.addEventListener('loadedmetadata', apply0, { once: true });
                        postResetToApi();
                    };

                    const resumeAt = (p) => {
                        const target = Math.max(0, Math.floor(Number(p) || 0));
                        const apply = () => {
                            try {
                                video.currentTime = Math.min(target, video.duration || target);
                            } catch (_) {}
                        };
                        if (isFinite(video.duration) && video.duration > 0) apply();
                        else video.addEventListener('loadedmetadata', apply, { once: true });
                    };

                    const isNearEnd = () => {
                        try {
                            if (pctFromDb >= 90) return true;
                            if (isFinite(video.duration) && video.duration > 0 && pos > 0) {
                                const pct = (pos / video.duration) * 100;
                                return pct >= 90;
                            }
                        } catch (_) {}
                        return false;
                    };

                    if (!isNaN(pos) && pos > 0) {
                        // If near-end, auto-reset to start and update API
                        if (isNearEnd()) {
                            startOver();
                            return;
                        }

                        // Offer Resume or Start over
                        const resumeLabel = `Resume from ${formatTime(pos)}`;
                        const startLabel = 'Start over';

                        // Prefer SweetAlert2 when available
                        try {
                            if (window.Swal && typeof Swal.fire === 'function') {
                                Swal.fire({
                                    title: 'Resume playback?',
                                    text: `You have a saved position for this video.`,
                                    icon: 'question',
                                    showCancelButton: true,
                                    confirmButtonText: resumeLabel,
                                    cancelButtonText: startLabel,
                                    reverseButtons: true,
                                    allowOutsideClick: true
                                }).then((res) => {
                                    try {
                                        if (res && res.isConfirmed) {
                                            resumeAt(pos);
                                        } else {
                                            startOver();
                                        }
                                    } catch (_) {}
                                });
                                return;
                            }
                        } catch (_) {}

                        // Fallback: inline overlay prompt inside the modal
                        try {
                            const wrapper = body.querySelector('.video-wrapper') || modalEl;
                            const overlay = document.createElement('div');
                            overlay.setAttribute('role', 'dialog');
                            overlay.setAttribute('aria-label', 'Resume playback');
                            overlay.style.position = 'absolute';
                            overlay.style.inset = '0';
                            overlay.style.zIndex = '10130';
                            overlay.style.display = 'flex';
                            overlay.style.alignItems = 'center';
                            overlay.style.justifyContent = 'center';
                            overlay.style.background = 'rgba(0,0,0,0.55)';
                            overlay.innerHTML = `
                <div class="card shadow" style="min-width: min(90vw, 420px); max-width: 92vw;">
                  <div class="card-body">
                    <h5 class="card-title mb-2">Resume playback?</h5>
                    <p class="card-text text-muted mb-3">You have a saved position for this video.</p>
                    <div class="d-flex gap-2 justify-content-end">
                      <button type="button" class="btn btn-outline-secondary" data-act="start">${startLabel}</button>
                      <button type="button" class="btn btn-success" data-act="resume">${resumeLabel}</button>
                    </div>
                  </div>
                </div>`;
                            wrapper.style.position = wrapper.style.position || 'relative';
                            wrapper.appendChild(overlay);
                            const onClick = (e) => {
                                const b = e.target.closest('button[data-act]');
                                if (!b) return;
                                const act = b.getAttribute('data-act');
                                try {
                                    overlay.removeEventListener('click', onClick);
                                    overlay.remove();
                                } catch (_) {}
                                if (act === 'resume') resumeAt(pos);
                                else startOver();
                            };
                            overlay.addEventListener('click', onClick);
                            // Focus the primary action shortly for accessibility
                            setTimeout(() => {
                                try {
                                    overlay.querySelector('button[data-act="resume"]').focus();
                                } catch (_) {}
                            }, 30);
                        } catch (_) {
                            // Last resort: native confirm or Swal
                            try {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        title: 'Resume playback?',
                                        text: `Resume from ${formatTime(pos)}?`,
                                        icon: 'question',
                                        showCancelButton: true,
                                        confirmButtonText: 'Resume',
                                        cancelButtonText: 'Start over'
                                    }).then((result) => {
                                        if (result.isConfirmed) resumeAt(pos);
                                        else startOver();
                                    });
                                } else {
                                    // Fallback if Swal is missing
                                    console.warn('SweetAlert2 not loaded');
                                    startOver();
                                }
                            } catch (_) {}
                        }
                    }
                })
                .catch(() => {});

            // Save progress periodically
            const saveProgress = (force = false) => {
                if (!video) return;
                if (!force && (video.paused || video.ended)) return;
                const last = Math.floor(video.currentTime || 0);
                const pct =
                    video.duration && video.duration > 0
                        ? Math.min(100, (last / video.duration) * 100)
                        : 0;
                fetch('/NewFolder/student/backend/api/resource_progress.php', {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        resource_id: rid,
                        last_position_seconds: last,
                        percent: Math.round(pct)
                    })
                }).catch(() => {});
            };
            videoProgressTimer = setInterval(saveProgress, 10000); // every 10s
            // Also save on key user actions to avoid losing progress when pausing or seeking
            try {
                video?.addEventListener('pause', () => saveProgress(true));
            } catch (_) {}
            try {
                video?.addEventListener('seeked', () => saveProgress(true));
            } catch (_) {}
            try {
                video?.addEventListener('ended', () => saveProgress(true));
            } catch (_) {}

            // Hide spinner when ready or error
            const spinner = modalEl.querySelector('.video-spinner');
            if (spinner) {
                const hide = () => spinner.classList.add('d-none');
                ['canplay', 'playing', 'loadeddata'].forEach((ev) =>
                    video?.addEventListener(ev, hide, { once: true })
                );
                video?.addEventListener('error', hide, { once: true });
                // fallback: hide after 8s even if events not fired
                setTimeout(hide, 8000);
            }

            // Diagnostics for playback
            try {
                video?.addEventListener(
                    'loadedmetadata',
                    () =>
                        console.debug('[Resources] Video loadedmetadata', {
                            duration: video.duration
                        }),
                    { once: true }
                );
                video?.addEventListener(
                    'canplay',
                    () => console.debug('[Resources] Video canplay'),
                    { once: true }
                );
                video?.addEventListener('stalled', () => console.warn('[Resources] Video stalled'));
                video?.addEventListener('error', (e) =>
                    console.error('[Resources] Video error', video?.error, e)
                );
                console.debug('[Resources] Video src set', {
                    src: video?.currentSrc || video?.src,
                    canPlayMp4: video?.canPlayType && video.canPlayType('video/mp4')
                });
            } catch (_) {}

            const cleanup = () => {
                if (videoProgressTimer) {
                    clearInterval(videoProgressTimer);
                    videoProgressTimer = null;
                }
                // Final save on close
                try {
                    saveProgress(true);
                } catch (_) {}
                // Destroy Plyr instance if created
                try {
                    if (plyrPlayer && typeof plyrPlayer.destroy === 'function') {
                        plyrPlayer.destroy();
                    }
                } catch (_) {}
                plyrPlayer = null;
                // Detach interactions if any
                try {
                    if (typeof modalEl._resourcesDetach === 'function') {
                        modalEl._resourcesDetach();
                        delete modalEl._resourcesDetach;
                    }
                } catch (_) {}
                // Remove fullscreenchange failsafe listener
                try {
                    const h = modalEl._resourcesFsHandler;
                    if (h) {
                        document.removeEventListener('fullscreenchange', h);
                        document.removeEventListener('webkitfullscreenchange', h);
                        document.removeEventListener('msfullscreenchange', h);
                        delete modalEl._resourcesFsHandler;
                    }
                } catch (_) {}
                if (body)
                    body.innerHTML =
                        '<div class="text-center text-muted">Video player will appear here.</div>';
            };
            // A11y: blur any focused element inside the modal before it becomes aria-hidden
            modalEl.addEventListener(
                'hide.bs.modal',
                () => {
                    try {
                        const af = document.activeElement;
                        if (af && modalEl.contains(af) && typeof af.blur === 'function') {
                            af.blur();
                        }
                    } catch (_) {}
                },
                { once: true }
            );

            // On fully hidden, mark as inert, restore focus, and cleanup
            modalEl.addEventListener(
                'hidden.bs.modal',
                () => {
                    try {
                        modalEl.setAttribute('inert', '');
                    } catch (_) {}
                    try {
                        if (
                            lastFocused &&
                            typeof lastFocused.focus === 'function' &&
                            !modalEl.contains(lastFocused)
                        ) {
                            lastFocused.focus();
                        }
                    } catch (_) {}
                    // Ensure exit logic (including orientation unlock) runs even if Plyr didn't emit exit event
                    try {
                        if (typeof applyExit === 'function') applyExit();
                    } catch (_) {}
                    // Remove any leftover scrollbar compensation from Bootstrap on the body
                    try {
                        document.body.style.paddingRight = '';
                        document.body.classList.remove('modal-open');
                    } catch (_) {}
                    cleanup();
                },
                { once: true }
            );
        }

        // Initialize progress rings for modern stats
        setTimeout(() => {
            initializeProgressRings();
        }, 100);

        // Initial load of resources
        setTimeout(() => {
            if (typeof loadResources === 'function') {
                console.debug('[Resources] Triggering initial loadResources');
                loadResources();
            }
        }, 50);

        // Expose for debugging
        window.ResourcesPage = {
            applyFilters,
            sortAZ,
            setView,
            fetchResources,
            renderResources,
            setupPagination,
            loadResources
        };
    }

    // Manual initialization check for SPA/async load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initResourcesPage);
    } else {
        // Document already ready (SPA navigation)
        initResourcesPage();
    }
})();
// ---- Practice category selects (edit/create forms) ----
(() => {
    // Cache for categories to reduce API calls
    let categoriesCache = null;
    let cacheTimestamp = 0;
    const CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

    async function fetchPracticeCategories() {
        try {
            const now = Date.now();

            // Use cache if still valid
            if (categoriesCache && now - cacheTimestamp < CACHE_DURATION) {
                return categoriesCache;
            }

            // Try authenticated endpoint first
            const response = await fetch('/NewFolder/api/categories', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'include'
            });

            if (!response.ok) {
                // If authentication fails, try public endpoint
                if (response.status === 401) {
                    const publicResponse = await fetch('/NewFolder/api/categories-public', {
                        method: 'GET',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        credentials: 'same-origin'
                    });

                    if (publicResponse.ok) {
                        const publicData = await publicResponse.json();
                        if (publicData.success && Array.isArray(publicData.categories)) {
                            categoriesCache = publicData.categories;
                            cacheTimestamp = now;
                            return publicData.categories;
                        }
                    }
                }
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success && Array.isArray(data.categories)) {
                categoriesCache = data.categories;
                cacheTimestamp = now;
                return data.categories;
            } else {
                throw new Error('Invalid response format');
            }
        } catch (error) {
            console.warn('Failed to fetch categories from database:', error);
            return null;
        }
    }

    async function readPracticeCategories() {
        try {
            // Try to fetch from database first
            const dbCategories = await fetchPracticeCategories();

            if (dbCategories && dbCategories.length > 0) {
                // Return database categories as simple names array
                return dbCategories.map((cat) => cat.display_name || cat.name);
            }

            // Fallback to localStorage if database fails
            const rawV1 = localStorage.getItem('practice.categories.v1');
            const rawV0 = localStorage.getItem('practice.categories');
            let arr = [];
            if (rawV1) arr = JSON.parse(rawV1) || [];
            else if (rawV0) arr = JSON.parse(rawV0) || [];
            if (!Array.isArray(arr)) arr = [];
            arr = arr.map((x) => (typeof x === 'string' ? x.trim() : '')).filter((x) => x);

            // Fallback: read from sidebar DOM if localStorage empty
            if (!arr.length) {
                try {
                    const nodes = document.querySelectorAll(
                        '#practiceCategoriesList .list-group-item, #practiceCategoriesList a'
                    );
                    const names = Array.from(nodes)
                        .map((el) => (el.textContent || '').trim())
                        .filter(Boolean);
                    arr = names.filter(
                        (n) => n.toLowerCase() !== 'all' && n.toLowerCase() !== 'uncategorized'
                    );
                } catch (_) {}
            }

            // De-duplicate and sort
            const set = new Set(arr);
            return Array.from(set).sort((a, b) => a.localeCompare(b));
        } catch (_) {
            return [];
        }
    }

    function ensureOptions(select, categories, current) {
        if (!select) return;
        // Reset options
        while (select.firstChild) select.removeChild(select.firstChild);
        const optPlaceholder = document.createElement('option');
        optPlaceholder.value = '';
        optPlaceholder.textContent = 'Select a category...';
        select.appendChild(optPlaceholder);

        const optUncat = document.createElement('option');
        optUncat.value = 'Uncategorized';
        optUncat.textContent = 'Uncategorized';
        select.appendChild(optUncat);

        categories.forEach((name) => {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            select.appendChild(opt);
        });

        // Set current value if provided
        if (typeof current === 'string' && current.trim()) {
            try {
                select.value = current;
            } catch (_) {}
        }
    }

    function getActivePracticeCategoryName() {
        try {
            const activeEl = document.querySelector('#practiceCategoriesList .active');
            const t = activeEl && activeEl.textContent ? activeEl.textContent.trim() : '';
            if (t) return t;
        } catch (_) {}
        try {
            const fromLS = localStorage.getItem('practice.category.active') || '';
            if (fromLS && typeof fromLS === 'string') return fromLS.trim();
        } catch (_) {}
        return '';
    }

    async function initCategorySelects() {
        const categories = await readPracticeCategories();
        const selects = document.querySelectorAll(
            'select[data-practice-categories], select#practiceCategorySelect, select#setCategoryV2'
        );
        selects.forEach((sel) => {
            const current =
                sel.getAttribute('data-current') ||
                sel.dataset.currentCategory ||
                getActivePracticeCategoryName();
            ensureOptions(sel, categories, current);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initCategorySelects());
    } else {
        initCategorySelects();
    }

    // Reconnect selects when the Practice categories list changes or active category updates
    try {
        const listEl = document.getElementById('practiceCategoriesList');
        if (listEl) {
            const mo = new MutationObserver(() => initCategorySelects());
            mo.observe(listEl, { childList: true, subtree: true, attributes: true });
            listEl.addEventListener('click', () => {
                // persist active name for reuse
                const name = getActivePracticeCategoryName();
                try {
                    localStorage.setItem('practice.category.active', name || '');
                } catch (_) {}
                initCategorySelects();
            });
        }
        // Refresh categories when the create/edit modal opens
        const modalEl = document.getElementById('practiceSetModalV2');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', () => initCategorySelects());
        }
        // Listen for custom events from other parts of the app
        window.addEventListener('practice-categories-changed', () => initCategorySelects());
    } catch (_) {}
})();

// Function to render user categories in the left sidebar
function renderUserCategories(categories) {
    try {
        const categoriesList =
            document.getElementById('categoriesList') ||
            document.getElementById('practiceCategoriesList') ||
            document.querySelector('.categories-list');

        if (!categoriesList) return;

        // If categories array is provided, use it; otherwise fetch from database or localStorage
        let cats = categories;
        if (!Array.isArray(cats)) {
            // Try to load from localStorage first
            try {
                const raw = localStorage.getItem('practice.categories') || '[]';
                cats = JSON.parse(raw);
                if (!Array.isArray(cats)) cats = [];
            } catch (_) {
                cats = [];
            }
        }

        // Filter out empty strings and trim
        cats = cats.filter((x) => typeof x === 'string' && x.trim().length).map((x) => x.trim());

        // Always include "All" category
        const allCategories = ['All', ...cats];

        // Build HTML for categories list
        let html = '';
        allCategories.forEach((cat, index) => {
            const isActive = index === 0; // "All" is active by default
            const icon = index === 0 ? 'fas fa-th-list' : 'fas fa-folder';
            const className = isActive ? 'active' : '';

            html += `
        <div class="category-item ${className}" data-category="${escapeHtml(cat)}" data-index="${index}">
          <i class="${icon} me-2"></i>
          <span>${escapeHtml(cat)}</span>
          <button class="btn btn-sm btn-link text-danger ms-auto" onclick="deleteUserCategory(${index})" title="Delete category">
            <i class="fas fa-times"></i>
          </button>
        </div>
      `;
        });

        categoriesList.innerHTML = html;

        // Add click handlers
        categoriesList.querySelectorAll('.category-item').forEach((item) => {
            item.addEventListener('click', function (e) {
                if (e.target.closest('button')) return; // Don't activate if clicking delete button

                // Remove active class from all items
                categoriesList
                    .querySelectorAll('.category-item')
                    .forEach((i) => i.classList.remove('active'));
                // Add active class to clicked item
                this.classList.add('active');

                const category = this.getAttribute('data-category');
                filterByCategory(category);
            });
        });
    } catch (error) {
        console.error('Error in renderUserCategories:', error);
    }
}

// Function to filter resources by category
function filterByCategory(category) {
    try {
        if (category === 'All') {
            // Show all resources
            loadResources();
        } else {
            // Filter by specific category
            // This would need to be implemented based on your filtering logic
            console.log('Filtering by category:', category);
        }
    } catch (error) {
        console.error('Error filtering by category:', error);
    }
}

// Function to delete a user category
async function deleteUserCategory(index) {
    try {
        let cats = [];
        try {
            const raw = localStorage.getItem('practice.categories') || '[]';
            cats = JSON.parse(raw);
            if (!Array.isArray(cats)) cats = [];
        } catch (_) {
            cats = [];
        }

        if (index > 0 && index < cats.length + 1) {
            // Don't delete "All" category (index 0)
            const categoryName = cats[index - 1]; // Subtract 1 because "All" is at index 0

            // Confirm deletion
            let confirmed = false;
            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: 'Delete category?',
                    text: `Are you sure you want to delete the category "${categoryName}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it'
                });
                confirmed = result.isConfirmed;
            } else {
                console.error('SweetAlert2 not loaded');
                confirmed = false;
            }

            if (confirmed) {
                cats.splice(index - 1, 1); // Remove from array
                localStorage.setItem('practice.categories', JSON.stringify(cats));
                renderUserCategories(cats);
                placeAddCategoryTab();
            }
        }
    } catch (error) {
        console.error('Error deleting user category:', error);
    }
}

// Function to handle placement of the "Add Category" tab/button
function placeAddCategoryTab() {
    try {
        // Find the add category button or tab
        const addCatBtn =
            document.getElementById('addCategoryBtn') ||
            document.querySelector('[data-add-category]') ||
            document.querySelector('#addCategoryTab');

        if (!addCatBtn) return;

        // Ensure the button is properly positioned and visible
        // This function is called after category operations to ensure UI consistency
        const practiceTab =
            document.querySelector('[data-type="practice"]') ||
            document.querySelector('#practiceTab');

        if (practiceTab && practiceTab.classList.contains('active')) {
            // If practice tab is active, ensure add category button is visible
            addCatBtn.style.display = 'block';
        } else {
            // Otherwise, hide it
            addCatBtn.style.display = 'none';
        }

        // Update any category-related UI elements
        renderUserCategories();
    } catch (error) {
        console.error('Error in placeAddCategoryTab:', error);
    }
}
