/**
 * Faculty Resources Management
 * Handles resource upload, display, edit, and delete operations
 */

(function () {
    'use strict';

    // State
    const state = {
        pagination: {
            page: 1,
            perPage: 10,
            total: 0
        },
        currentType: 'all',
        currentSort: 'newest',
        currentSection: 'all',
        currentView: 'grid',
        searchQuery: '',
        allResources: [],
        sections: []
    };

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function () {
        initializeEventListeners();
        // loadCategories removed
        loadSections();

        // Check for deep link
        const urlParams = new URLSearchParams(window.location.search);
        const sectionId = urlParams.get('section_id');

        if (sectionId) {
            state.currentSection = sectionId;
            // Hide cards, show content
            const statsRow = document.getElementById('facultyStatsRow');
            const searchCard = document.getElementById('facultySearchCard');
            const mainRow = document.getElementById('facultyMainRow');
            statsRow && statsRow.classList.remove('d-none');
            searchCard && searchCard.classList.remove('d-none');
            mainRow && mainRow.classList.remove('d-none');
            document.getElementById('facultyCourseCardsHome')?.classList.add('d-none');

            // Load resources
            loadResources();
        } else {
            // Show only course cards initially
            const statsRow = document.getElementById('facultyStatsRow');
            const searchCard = document.getElementById('facultySearchCard');
            const mainRow = document.getElementById('facultyMainRow');
            statsRow && statsRow.classList.add('d-none');
            searchCard && searchCard.classList.add('d-none');
            mainRow && mainRow.classList.add('d-none');
        }

        // Auto-refresh logic (every 1 second)
        setInterval(() => {
            const isModalOpen = document.querySelector('.modal.show');
            const mainRow = document.getElementById('facultyMainRow');
            const isVisible = mainRow && !mainRow.classList.contains('d-none');

            // Only refresh if resources view is visible, tab is active, and no modal is blocking
            if (isVisible && !document.hidden && !isModalOpen) {
                loadResources(true);
            }
        }, 1000);
    });

    /**
     * Initialize Event Listeners
     */
    function initializeEventListeners() {
        // Back to sections
        document.getElementById('backToSectionsBtn')?.addEventListener('click', () => {
            document.getElementById('facultyCourseCardsHome')?.classList.remove('d-none');
            const statsRow = document.getElementById('facultyStatsRow');
            const searchCard = document.getElementById('facultySearchCard');
            const mainRow = document.getElementById('facultyMainRow');
            const backBtnContainer = document.getElementById('backToSectionsContainer');

            statsRow && statsRow.classList.add('d-none');
            searchCard && searchCard.classList.add('d-none');
            mainRow && mainRow.classList.add('d-none');
            backBtnContainer && backBtnContainer.classList.add('d-none');

            state.currentSection = 'all';
            // Deactivate cards
            document
                .querySelectorAll('.banner-card')
                .forEach((c) => c.classList.remove('is-active'));
        });

        // Search
        document
            .getElementById('searchInput')
            ?.addEventListener('input', debounce(handleSearch, 300));

        // Sort
        document.getElementById('sortSelect')?.addEventListener('change', handleSort);

        // View toggle
        document.getElementById('gridViewBtn')?.addEventListener('click', () => setView('grid'));
        document.getElementById('listViewBtn')?.addEventListener('click', () => setView('list'));

        // Filter chips
        document.querySelectorAll('.filter-card').forEach((chip) => {
            chip.addEventListener('click', handleFilterClick);
        });

        // Category filter removed

        // Pagination Toolbar - Page Size
        document.getElementById('itemsPerPageSelect')?.addEventListener('change', (e) => {
            const newSize = parseInt(e.target.value, 10);
            if (Number.isInteger(newSize) && newSize > 0) {
                state.pagination.perPage = newSize;
                state.pagination.page = 1;
                applyResourcesPaginationAndRender();
            }
        });

        // Pagination Toolbar - Navigation (Prev/Next)
        document.getElementById('paginationNav')?.addEventListener('click', (e) => {
            const btn = e.target.closest('.pagination-button');
            if (!btn || btn.disabled) return;
            const action = btn.dataset.action;
            const totalPages = Math.ceil(state.pagination.total / state.pagination.perPage) || 1;
            
            if (action === 'prev') {
                state.pagination.page = Math.max(1, state.pagination.page - 1);
                applyResourcesPaginationAndRender();
            } else if (action === 'next') {
                state.pagination.page = Math.min(totalPages, state.pagination.page + 1);
                applyResourcesPaginationAndRender();
            } else if (action === 'first') {
                state.pagination.page = 1;
                applyResourcesPaginationAndRender();
            } else if (action === 'last') {
                state.pagination.page = totalPages;
                applyResourcesPaginationAndRender();
            }
        });

        // Section filter
        document.getElementById('sectionFilter')?.addEventListener('change', handleSectionFilter);

        // Page Comments Actions
        document.getElementById('commentsList')?.addEventListener('click', handleCommentActions);
    }

    /**
     * Load Sections assigned to faculty
     */
    async function loadSections() {
        const select = document.getElementById('sectionFilter');
        const help = document.getElementById('sectionFilterHelp');

        if (!select) return;

        try {
            select.disabled = true;
            const response = await fetch('/NewFolder/faculty/backend/api/sections.php', {
                credentials: 'include',
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                data = null;
            }

            if (data && (data.success === undefined ? true : !!data.success)) {
                state.sections = data.sections || [];
                populateSectionFilter();
                await renderSectionBanner();

                // Check for deep linking
                const urlParams = new URLSearchParams(window.location.search);
                const deepLinkSectionId = urlParams.get('section_id');
                const targetSection = deepLinkSectionId
                    ? state.sections.find((s) => s.id == deepLinkSectionId)
                    : null;

                if (targetSection) {
                    state.currentSection = targetSection.id;
                    // Auto-select and load
                    const card = document.querySelector(
                        `.banner-card[data-id="${state.currentSection}"]`
                    );
                    if (card) {
                        // Simulate click to trigger UI updates
                        card.click();

                        // Hide the default back button container to prevent duplicates/URL persistence
                        const defaultBackContainer =
                            document.getElementById('backToSectionsContainer');
                        if (defaultBackContainer) defaultBackContainer.classList.add('d-none');

                        // Hide the banner since we are in focused mode
                        const bannerContainer = document.getElementById('facultySectionCourseGrid');
                        if (bannerContainer) bannerContainer.style.display = 'none';

                        // Add specific "Back to Section Dashboard" button
                        const headerArea = document.querySelector('.main-content .container-fluid');
                        if (headerArea) {
                            const backBtn = document.createElement('div');
                            backBtn.className = 'mb-3';
                            backBtn.id = 'deepLinkBackBtn';
                            backBtn.innerHTML = `
                                <a href="/NewFolder/faculty/frontend/views/section_dashboard.php?section_id=${state.currentSection}" class="text-decoration-none text-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Section Dashboard
                                </a>
                            `;

                            headerArea.insertBefore(backBtn, headerArea.firstChild);
                        }
                    }
                } else if (state.sections.length > 0) {
                    state.currentSection = state.sections[0].id;
                } else {
                    state.currentSection = 'all';
                }
                select.disabled = true;
                if (state.sections.length === 0 && help) {
                    help.textContent = 'No assigned sections found. Ask your admin to assign one.';
                }
            } else {
                throw new Error(
                    (data && (data.message || data.error)) || 'Failed to load sections'
                );
            }
        } catch (error) {
            console.error('Error loading sections:', error);
            select.innerHTML = '<option value="">Failed to load sections</option>';
            select.disabled = true;
            if (help) {
                help.textContent = 'Unable to load sections. Please refresh the page.';
            }
        }
    }

    function populateSectionFilter() {
        const select = document.getElementById('sectionFilter');
        if (!select) return;

        const hasSections = state.sections.length > 0;
        if (hasSections) {
            // Keep dropdown disabled as banner becomes primary control
            const firstSection = state.sections[0];
            select.innerHTML = `<option value="${firstSection.id}">${escapeHtml(firstSection.name)}${firstSection.code ? ` (${escapeHtml(firstSection.code)})` : ''}</option>`;
            select.value = firstSection.id;
            select.disabled = true;
            const help = document.getElementById('sectionFilterHelp');
            if (help) {
                help.textContent = 'Use the section cards above to switch';
            }
        } else {
            select.innerHTML = '<option value="">No sections assigned</option>';
            select.disabled = true;
            const help = document.getElementById('sectionFilterHelp');
            if (help) {
                help.textContent = 'No assigned sections found. Ask your admin to assign one.';
            }
        }
    }

    /**
     * Render Sections Banner (Google Classroom-style)
     */
    async function renderSectionBanner() {
        const container = document.getElementById('facultySectionCourseGrid');
        if (!container) return;

        const getColorFor = (seed) => {
            const str = String(seed || '');
            let hash = 0;
            for (let i = 0; i < str.length; i++) {
                hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
            }

            const colors = [
                '#4e73df', // Blue
                '#1cc88a', // Green
                '#36b9cc', // Cyan
                '#f6c23e', // Yellow
                '#e74a3b', // Red
                '#6f42c1', // Purple
                '#fd7e14', // Orange
                '#20c9a6', // Teal
                '#5a5c69', // Gray
                '#00573f', // Dark Green
                '#d63384', // Pink
                '#0d6efd' // Bootstrap Blue
            ];

            return colors[hash % colors.length];
        };

        if (!Array.isArray(state.sections) || state.sections.length === 0) {
            container.innerHTML = `
            <div class="banner-card" data-id="all" title="All Resources">
                <div class="banner-header" style="background: ${getColorFor('All Resources')}; color:#fff;">
                    <div class="flex-grow-1 me-2">
                        <div class="banner-title">All Resources</div>
                        <div class="banner-sub">No assigned sections</div>
                    </div>
                    <div class="banner-avatar">AR</div>
                </div>
                <div class="banner-body p-3">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-layer-group me-2"></i> <span data-count-for="all">Loading...</span>
                    </div>
                    <div class="d-flex align-items-center text-muted small">
                        <i class="fas fa-mouse-pointer me-2"></i> Click to browse
                    </div>
                </div>
                <div class="banner-footer">
                    <button type="button" class="btn btn-light btn-sm w-100" title="Open">
                        <i class="fas fa-folder-open me-2"></i> Open Resources
                    </button>
                </div>
            </div>`;
            // Wire click to open default view
            container.addEventListener('click', (e) => {
                const card = e.target.closest('.banner-card');
                if (!card) return;
                state.currentSection = 'all';
                document.getElementById('facultyCourseCardsHome')?.classList.add('d-none');
                document.getElementById('facultyStatsRow')?.classList.remove('d-none');
                document.getElementById('facultySearchCard')?.classList.remove('d-none');
                document.getElementById('facultyMainRow')?.classList.remove('d-none');
                document.getElementById('backToSectionsContainer')?.classList.remove('d-none');
                loadResources();
            });
            // Update count for fallback
            const cntEl = container.querySelector('[data-count-for="all"]');
            if (cntEl) {
                try {
                    const resp = await fetch(
                        '/NewFolder/faculty/backend/api/resources/get_resources.php?page=1&per_page=1&sort=newest'
                    );
                    const data = await resp.json().catch(() => null);
                    const statsTotal = Number(data?.statistics?.total || 0);
                    cntEl.textContent = `${statsTotal} Resources`;
                } catch (_) {
                    cntEl.textContent = '0 Resources';
                }
            }
            return;
        }

        container.innerHTML = state.sections
            .map((s) => {
                // Generate solid color based on ID (Consistent with students_management.php)
                const colors = [
                    '#4e73df',
                    '#1cc88a',
                    '#36b9cc',
                    '#f6c23e',
                    '#e74a3b',
                    '#6f42c1',
                    '#fd7e14',
                    '#20c9a6',
                    '#5a5c69',
                    '#00573f',
                    '#d63384',
                    '#0d6efd'
                ];
                const str = String(s.id || '');
                let hash = 0;
                for (let i = 0; i < str.length; i++) {
                    hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
                }
                const grad = colors[hash % colors.length];
                const initial = escapeHtml(
                    (s.code || s.name || '').toString().slice(0, 1).toUpperCase()
                );
                return `
            <div class="banner-card${String(state.currentSection) === String(s.id) ? ' is-active' : ''}" data-id="${s.id}" title="${escapeHtml(s.name)}">
                <div class="banner-header" style="background:${grad}">
                    <div class="flex-grow-1 me-2">
                        <div class="banner-title">${escapeHtml(s.name)}</div>
                        <div class="banner-sub">${escapeHtml(s.code || '')}</div>
                    </div>
                    <div class="banner-avatar">${initial}</div>
                </div>
                <div class="banner-body p-3">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-file-alt me-2"></i> <span data-count-for="${s.id}">Loading...</span>
                    </div>
                    <div class="d-flex align-items-center text-muted small">
                        <i class="fas fa-mouse-pointer me-2"></i> Click to manage
                    </div>
                </div>
                <div class="banner-footer">
                    <button type="button" class="btn btn-light btn-sm w-100" title="Open">
                        <i class="fas fa-folder-open me-2"></i> Open Resources
                    </button>
                </div>
            </div>`;
            })
            .join('');

        container.addEventListener('click', (e) => {
            const card = e.target.closest('.banner-card');
            if (!card) return;
            const id = card.dataset.id;
            if (!id) return;
            state.currentSection = id;
            // Active state
            container
                .querySelectorAll('.banner-card')
                .forEach((c) => c.classList.remove('is-active'));
            card.classList.add('is-active');
            state.pagination.page = 1;
            // Reveal UI and load resources
            document.getElementById('facultyCourseCardsHome')?.classList.add('d-none');
            const statsRow = document.getElementById('facultyStatsRow');
            const searchCard = document.getElementById('facultySearchCard');
            const mainRow = document.getElementById('facultyMainRow');
            const backBtnContainer = document.getElementById('backToSectionsContainer');

            statsRow && statsRow.classList.remove('d-none');
            searchCard && searchCard.classList.remove('d-none');
            mainRow && mainRow.classList.remove('d-none');
            backBtnContainer && backBtnContainer.classList.remove('d-none');

            loadResources();
        });

        // Asynchronously update the resource count
        state.sections.forEach(async (s) => {
            try {
                const resp = await fetch(
                    `/NewFolder/faculty/backend/api/resources/get_resources.php?section_id=${encodeURIComponent(s.id)}&page=1&per_page=1&sort=newest`
                );
                const data = await resp.json().catch(() => null);
                const cnt = Array.isArray(data?.resources) ? data.resources.length : 0;
                const statsTotal = Number(data?.statistics?.total || cnt || 0);
                const el = container.querySelector(`[data-count-for="${s.id}"]`);
                if (el) el.textContent = `${statsTotal} Resources`;
            } catch (_) {
                const el = container.querySelector(`[data-count-for="${s.id}"]`);
                if (el) el.textContent = `0 Resources`;
            }
        });
    }

    // loadCategories removed

    // renderCategories removed

    /**
     * Apply Pagination and Render
     */
    /**
     * Update Statistics Cards
     */
    function updateStatistics(stats) {
        if (!stats) return;
        
        const safeSet = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        safeSet('totalResources', stats.total || 0);
        safeSet('totalPDFs', stats.pdf_count || 0);
        safeSet('totalVideos', stats.video_count || 0);
        safeSet('totalViews', stats.total_views || 0);
    }

    function applyResourcesPaginationAndRender() {
        let filtered = state.allResources;

        state.pagination.total = filtered.length;
        const totalPages = Math.ceil(state.pagination.total / state.pagination.perPage) || 1;

        // Ensure page is valid
        if (state.pagination.page > totalPages) state.pagination.page = totalPages;
        if (state.pagination.page < 1) state.pagination.page = 1;

        const start = (state.pagination.page - 1) * state.pagination.perPage;
        const end = start + state.pagination.perPage;
        const paginatedItems = filtered.slice(start, end);

        renderResources(paginatedItems);
        renderToolbarPagination();
    }

    /**
     * Load Resources
     */
    async function loadResources(isAutoRefresh = false) {
        if (!isAutoRefresh) showLoading(true);

        try {
            const params = new URLSearchParams({
                type: state.currentType,
                sort: state.currentSort,
                search: state.searchQuery
            });

            if (state.currentSection !== 'all') {
                params.append('section_id', state.currentSection);
            }

            const response = await fetch(
                `/NewFolder/faculty/backend/api/resources/get_resources.php?${params}`
            );
            const data = await response.json();

            if (data.success) {
                const newResources = data.resources;

                // If auto-refreshing and data hasn't changed, skip re-rendering to avoid UI flicker
                if (
                    isAutoRefresh &&
                    JSON.stringify(newResources) === JSON.stringify(state.allResources)
                ) {
                    updateStatistics(data.statistics);
                    return;
                }

                state.allResources = newResources;
                updateStatistics(data.statistics);
                applyResourcesPaginationAndRender();
            } else {
                if (!isAutoRefresh) throw new Error(data.message || 'Failed to load resources');
            }
        } catch (error) {
            console.error('Error loading resources:', error);
            if (!isAutoRefresh) showToast('Failed to load resources', 'error');
        } finally {
            if (!isAutoRefresh) showLoading(false);
        }
    }

    /**
     * Helper: Escape HTML
     */
    function escapeHtml(unsafe) {
        if (unsafe == null) return '';
        return String(unsafe)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Create Resource Card
     */
    function createResourceCard(resource) {
        const isPdf = (resource.type || '').toLowerCase() === 'pdf';
        const createdDate = formatDateTime(resource.created_at);
        
        return `
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 shadow-sm resource-card enhanced-card">
                    <div class="card-body resource-body">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div class="resource-icon ${isPdf ? 'text-primary' : 'text-danger'}" style="background: ${isPdf ? 'rgba(13, 110, 253, 0.1)' : 'rgba(220, 53, 69, 0.1)'}">
                                <i class="fas ${isPdf ? 'fa-file-pdf' : 'fa-video'} fa-lg"></i>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#" onclick="editResource(${resource.id})"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                    <li><a class="dropdown-item text-danger" href="#" onclick="deleteResource(${resource.id})"><i class="fas fa-trash-alt me-2"></i>Delete</a></li>
                                </ul>
                            </div>
                        </div>
                        <h5 class="card-title text-truncate resource-title text-dark mb-2" title="${escapeHtml(resource.title)}">${escapeHtml(resource.title)}</h5>
                        <p class="card-text text-muted small resource-description">
                            ${escapeHtml(resource.description || 'No description')}
                        </p>
                        <div class="resource-meta mt-auto">
                            <span title="Date Created"><i class="far fa-clock"></i> ${createdDate}</span>
                            ${resource.views ? `<span title="Views"><i class="far fa-eye"></i> ${resource.views}</span>` : ''}
                        </div>
                    </div>
                    <div class="card-footer resource-footer">
                        <button class="btn btn-open ${isPdf ? '' : 'video-open'}" onclick="previewResource(${resource.id})">
                            <i class="fas ${isPdf ? 'fa-book-open' : 'fa-play'} me-2"></i>${isPdf ? 'Read PDF' : 'Watch Video'}
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Create Resource List Item
     */
    function createResourceListItem(resource) {
        const isPdf = (resource.type || '').toLowerCase() === 'pdf';
        const createdDate = formatDateTime(resource.created_at);

        return `
            <div class="col-12">
                <div class="resource-list-item p-3 d-flex align-items-center gap-3">
                    <div class="resource-icon-small ${isPdf ? 'pdf-bg' : 'video-bg'}">
                        <i class="fas ${isPdf ? 'fa-file-pdf' : 'fa-video'}"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <h6 class="mb-0 text-truncate fw-bold" title="${escapeHtml(resource.title)}">${escapeHtml(resource.title)}</h6>
                            <small class="text-muted d-none d-md-block">${createdDate}</small>
                        </div>
                        <p class="mb-0 text-muted small text-truncate" style="max-width: 80%;">${escapeHtml(resource.description || 'No description')}</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-outline-primary" onclick="previewResource(${resource.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" onclick="editResource(${resource.id})"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="deleteResource(${resource.id})"><i class="fas fa-trash-alt me-2"></i>Delete</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Render Resources
     */
    function renderResources(items) {
        const container = document.getElementById('resourcesGrid');
        const emptyState = document.getElementById('emptyState');

        if (!container) return;

        // Show/hide empty state
        if (!items || items.length === 0) {
            container.classList.add('d-none');
            emptyState?.classList.remove('d-none');
            return;
        } else {
            container.classList.remove('d-none');
            emptyState?.classList.add('d-none');
        }

        // Render content based on view mode
        if (state.currentView === 'grid') {
            container.className = 'row g-4';

            // Enhanced Organization: Group by type if showing "All"
            if (state.currentType === 'all') {
                const pdfs = items.filter(
                    (r) => (r.type || '').toLowerCase().trim() === 'pdf'
                );
                const videos = items.filter(
                    (r) => (r.type || '').toLowerCase().trim() !== 'pdf'
                );

                let html = '';

                if (pdfs.length > 0) {
                    html += `<div class="col-12"><h6 class="text-secondary fw-bold border-bottom pb-2 mb-2 mt-3"><i class="fas fa-file-pdf me-2 text-primary"></i>PDF Documents</h6></div>`;
                    html += pdfs.map((r) => createResourceCard(r)).join('');
                }

                if (videos.length > 0) {
                    html += `<div class="col-12"><h6 class="text-secondary fw-bold border-bottom pb-2 mb-2 mt-4"><i class="fas fa-video me-2 text-danger"></i>Video Lectures</h6></div>`;
                    html += videos.map((r) => createResourceCard(r)).join('');
                }

                container.innerHTML = html;
            } else {
                container.innerHTML = items
                    .map((resource) => createResourceCard(resource))
                    .join('');
            }
        } else {
            container.className = 'd-flex flex-column gap-3';
            container.innerHTML = items
                .map((resource) => createResourceListItem(resource))
                .join('');
        }
    }

    /**
     * Render Toolbar Pagination (Exams Style)
     */
    function renderToolbarPagination() {
        const infoEl = document.getElementById('paginationInfo');
        const pagesContainer = document.getElementById('paginationPages');
        const navContainer = document.getElementById('paginationNav');
        const pageSizeSelect = document.getElementById('itemsPerPageSelect');

        if (!infoEl || !pagesContainer || !navContainer || !pageSizeSelect) return;

        const current = state.pagination.page;
        const total = state.pagination.total;
        const perPage = state.pagination.perPage;
        const totalPages = Math.ceil(total / perPage) || 1;

        // Sync select value
        if (pageSizeSelect.value != perPage) {
            pageSizeSelect.value = String(perPage);
        }

        const start = total === 0 ? 0 : (current - 1) * perPage + 1;
        const end = Math.min(current * perPage, total);
        infoEl.textContent = `${start} - ${end} of ${total}`;

        // Render page chips
        pagesContainer.innerHTML = '';
        
        function createPageButton(page, label = null, disabled = false, extraClass = '') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `pagination-page ${extraClass}`.trim();
            btn.textContent = label ?? String(page);
            btn.disabled = disabled;
            
            if (!disabled && !extraClass.includes('is-ellipsis')) {
                btn.addEventListener('click', () => {
                    state.pagination.page = page;
                    applyResourcesPaginationAndRender();
                });
            }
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
        
        if (prevBtn) prevBtn.disabled = current === 1;
        if (nextBtn) nextBtn.disabled = current === totalPages;
        if (firstBtn) firstBtn.disabled = current === 1;
        if (lastBtn) lastBtn.disabled = current === totalPages;
        
        // Show/hide entire toolbar if no items
        const toolbar = document.getElementById('allUsersPagination');
        if (toolbar) {
             toolbar.style.display = total > 0 ? '' : 'none';
        }
    }

    /**
     * Event Handlers
     */
    function handleSearch(e) {
        state.searchQuery = e.target.value;
        state.pagination.page = 1;
        loadResources();
    }

    function handleSectionFilter(e) {
        state.currentSection = e.target.value;
        state.pagination.page = 1;
        loadResources();
    }

    function handleSort(e) {
        state.currentSort = e.target.value;
        loadResources();
    }

    function handleFilterClick(e) {
        const target = e.currentTarget;

        // Remove active class from all chips
        document.querySelectorAll('.filter-card').forEach((c) => {
            c.classList.remove('active');

            // Handle card style reset if it's a card
            if (c.classList.contains('tab-card')) {
                c.style.border = '1px solid #e5e7eb';
                const title = c.querySelector('h6');
                if (title) title.style.color = '';
                const icon = c.querySelector('.status-icon');
                if (icon) {
                    icon.className = 'fas fa-chevron-right text-muted status-icon';
                    icon.style.color = ''; // Reset inline color
                }
                c.classList.remove('active-tab-card');
            }
        });

        // Add active class to clicked chip
        target.classList.add('active');

        // Handle card style activation if it's a card
        if (target.classList.contains('tab-card')) {
            const activeColor = target.dataset.activeColor || '#0d6efd';
            target.style.border = `2px solid ${activeColor}`;

            const title = target.querySelector('h6');
            if (title) title.style.color = activeColor;

            const icon = target.querySelector('.status-icon');
            if (icon) {
                icon.className = 'fas fa-check-circle status-icon';
                icon.style.color = activeColor;
            }

            target.classList.add('active-tab-card');
        }

        state.currentType = target.dataset.type;
        state.pagination.page = 1;
        loadResources();
    }

    async function handleCommentActions(e) {
        const btn = e.target.closest('button');
        if (!btn) return;

        const action = btn.classList.contains('edit-comment-btn')
            ? 'edit'
            : btn.classList.contains('delete-comment-btn')
              ? 'delete'
              : btn.dataset.action;

        if (!action) return;

        const li = btn.closest('.list-group-item');
        if (!li) return;
        const cid = li.dataset.id;
        const list = document.getElementById('commentsList');
        const rid = list?.dataset.resourceId;

        if (action === 'delete') {
            if (typeof deleteComment === 'function') {
                deleteComment(cid, rid);
            }
        } else if (action === 'edit') {
            const bodyDiv = li.querySelector('.text-break');
            if (!bodyDiv) return;

            if (li.querySelector('.edit-form')) return;

            const hiddenContent = li.querySelector('[data-full-body-content]');
            const currentText = hiddenContent
                ? hiddenContent.textContent
                : bodyDiv.innerText.trim();

            bodyDiv.classList.add('d-none');

            const editForm = document.createElement('div');
            editForm.className = 'edit-form mt-2';
            editForm.innerHTML = `
                <textarea class="form-control mb-2" rows="3">${escapeHtml(currentText)}</textarea>
                <div class="d-flex gap-2 justify-content-end">
                    <button type="button" class="btn btn-sm btn-secondary" data-action="cancel-edit">Cancel</button>
                    <button type="button" class="btn btn-sm btn-purple" data-action="save-edit">Save</button>
                </div>
            `;

            bodyDiv.parentNode.insertBefore(editForm, bodyDiv.nextSibling);
            const ta = editForm.querySelector('textarea');
            ta.focus();
            ta.setSelectionRange(ta.value.length, ta.value.length);
        } else if (action === 'cancel-edit') {
            const form = btn.closest('.edit-form');
            const li = form.closest('.list-group-item');
            const bodyDiv = li.querySelector('.text-break');
            bodyDiv.classList.remove('d-none');
            form.remove();
        } else if (action === 'save-edit') {
            const form = btn.closest('.edit-form');
            const li = form.closest('.list-group-item');
            const textarea = form.querySelector('textarea');
            const newText = textarea.value.trim();

            if (!newText) return;

            const saveBtn = btn;
            const originalBtnText = saveBtn.textContent;
            saveBtn.textContent = 'Saving...';
            saveBtn.disabled = true;

            try {
                const res = await fetch('/NewFolder/faculty/backend/api/resources/comments.php', {
                    method: 'PUT',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: cid, body: newText })
                });

                const data = await res.json();
                if (data.success) {
                    loadComments(rid);
                } else {
                    showToast(data.message || 'Failed to update', 'error');
                    saveBtn.textContent = originalBtnText;
                    saveBtn.disabled = false;
                }
            } catch (e) {
                showToast('Error updating comment', 'error');
                saveBtn.textContent = originalBtnText;
                saveBtn.disabled = false;
            }
        }
    }

    // Obsolete pagination functions removed


    function setView(view) {
        state.currentView = view;
        document.getElementById('gridViewBtn').classList.toggle('active', view === 'grid');
        document.getElementById('listViewBtn').classList.toggle('active', view === 'list');
        applyResourcesPaginationAndRender();
    }

    /**
     * Upload Modal
     */
    window.showUploadModal = async function (type) {
        if (!state.sections.length) {
            showToast('You must be assigned to a section before uploading resources.', 'warning');
            return;
        }

        // Ensure a section is selected (from dashboard context)
        if (!state.currentSection || state.currentSection === 'all') {
            showToast('Please select a specific section dashboard to upload resources.', 'info');
            return;
        }

        const { value: formData } = await Swal.fire({
            title: `Upload ${type === 'pdf' ? 'PDF Document' : 'Video'}`,
            html: `
                <div class="text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Title *</label>
                        <input id="upload-title" class="form-control" placeholder="Enter title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <textarea id="upload-description" class="form-control" rows="3" placeholder="Enter description"></textarea>
                    </div>
                    <div class="form-check mb-3 d-flex align-items-center">
                        <input class="form-check-input" type="checkbox" id="upload-allow-download" checked>
                        <label class="form-check-label ms-2" for="upload-allow-download">Allow students to download</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">File *</label>
                        <input id="upload-file" type="file" class="form-control" 
                            accept="${type === 'pdf' ? '.pdf' : 'video/*'}">
                        <small class="text-muted">Max size: ${type === 'pdf' ? '10MB' : '500MB'}</small>
                    </div>
                </div>
            `,
            width: '600px',
            showCancelButton: true,
            confirmButtonText: 'Upload',
            confirmButtonColor: '#6f42c1',
            preConfirm: () => {
                const title = document.getElementById('upload-title').value;
                const file = document.getElementById('upload-file').files[0];

                const sectionId = state.currentSection;
                const allowEl = document.getElementById('upload-allow-download');
                const allowDownload = allowEl ? allowEl.checked : true;

                if (!title || !file || !sectionId) {
                    Swal.showValidationMessage('Please fill in all required fields');
                    return false;
                }

                return {
                    title,
                    description: document.getElementById('upload-description').value,
                    section_id: sectionId,
                    file,
                    allow_download: allowDownload
                };
            }
        });

        if (formData) {
            await uploadResource(type, formData);
        }
    };

    /**
     * Upload Resource
     */
    async function uploadResource(type, formData) {
        const data = new FormData();
        data.append('type', type);
        data.append('title', formData.title);
        data.append('description', formData.description);
        data.append('section_id', formData.section_id);
        data.append('file', formData.file);
        data.append('allow_download', formData.allow_download ? 1 : 0);

        showLoading(true);

        try {
            const response = await fetch('/NewFolder/faculty/backend/api/resources/upload.php', {
                method: 'POST',
                body: data,
                credentials: 'include'
            });

            const result = await response.json();

            if (result.success) {
                showToast('Resource uploaded successfully!', 'success');
                loadResources();
            } else {
                throw new Error(result.message || 'Upload failed');
            }
        } catch (error) {
            console.error('Upload error:', error);
            showToast(error.message || 'Failed to upload resource', 'error');
        } finally {
            showLoading(false);
        }
    }

    /**
     * Edit Resource
     */
    window.editResource = async function (id) {
        const resource = state.allResources.find((r) => r.id === id);
        if (!resource) return;

        const { value: formData } = await Swal.fire({
            title: 'Edit Resource',
            html: `
                <div class="text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Title</label>
                        <input id="edit-title" class="form-control" value="${escapeHtml(resource.title)}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <textarea id="edit-description" class="form-control" rows="3">${escapeHtml(resource.description || '')}</textarea>
                    </div>
                </div>
                <div class="form-check mb-3 d-flex align-items-center">
                    <input class="form-check-input" type="checkbox" id="edit-allow-download" ${resource.allow_download ? 'checked' : ''}>
                    <label class="form-check-label" for="edit-allow-download">Allow students to download</label>
                </div>
            `,
            width: '600px',
            showCancelButton: true,
            confirmButtonText: 'Save Changes',
            confirmButtonColor: '#ffc107',
            preConfirm: () => ({
                title: document.getElementById('edit-title').value,
                description: document.getElementById('edit-description').value,
                allow_download: document.getElementById('edit-allow-download').checked
            })
        });

        if (formData) {
            await updateResource(id, formData);
        }
    };

    /**
     * Check Session Status
     */
    async function checkSessionStatus() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/session_check.php', {
                method: 'GET',
                credentials: 'include'
            });

            if (!response.ok) {
                console.warn('[SessionCheck] Session check failed:', response.status);
                return false;
            }

            const result = await response.json();
            console.log('[SessionCheck] Session status:', result);
            return result.authenticated;
        } catch (error) {
            console.error('[SessionCheck] Error checking session:', error);
            return false;
        }
    }

    /**
     * Update Resource
     */
    async function updateResource(id, formData) {
        showLoading(true);

        try {
            console.log('[UpdateResource] Sending update request with data:', { id, ...formData });
            console.log(
                '[UpdateResource] Session info - user_id:',
                window.currentUser?.id,
                'role:',
                window.currentUser?.role
            );

            const response = await fetch('/NewFolder/faculty/backend/api/resources/update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, ...formData }),
                credentials: 'include' // Ensure cookies are sent
            });

            console.log('[UpdateResource] Response status:', response.status);
            console.log(
                '[UpdateResource] Response headers:',
                Object.fromEntries(response.headers.entries())
            );

            // Check if response is ok
            if (!response.ok) {
                console.error(
                    '[UpdateResource] HTTP error! status:',
                    response.status,
                    'statusText:',
                    response.statusText
                );
                console.error(
                    '[UpdateResource] Response headers:',
                    Object.fromEntries(response.headers.entries())
                );
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            // Get response text first to debug
            const responseText = await response.text();
            console.log('[UpdateResource] Raw response text:', responseText);

            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error('[UpdateResource] Failed to parse JSON. Raw response:', responseText);
                console.error('[UpdateResource] Parse error:', parseError);

                // Check if it's a login redirect
                if (responseText.includes('login.php') || responseText.includes('Authentication')) {
                    throw new Error('Session expired - please log in again');
                }

                throw new Error(`Invalid server response: ${responseText.substring(0, 200)}...`);
            }

            if (result.success) {
                showToast('Resource updated successfully!', 'success');
                loadResources();
            } else {
                throw new Error(result.message || 'Update failed');
            }
        } catch (error) {
            console.error('Update error:', error);
            showToast(error.message || 'Failed to update resource', 'error');
        } finally {
            showLoading(false);
        }
    }

    /**
     * Delete Resource
     */
    window.deleteResource = async function (id) {
        const result = await Swal.fire({
            title: 'Delete Resource?',
            text: 'This action cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        });

        if (result.isConfirmed) {
            showLoading(true);

            try {
                const response = await fetch(
                    '/NewFolder/faculty/backend/api/resources/delete.php',
                    {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id })
                    }
                );

                const data = await response.json();

                if (data.success) {
                    showToast('Resource deleted successfully!', 'success');
                    loadResources();
                } else {
                    throw new Error(data.message || 'Delete failed');
                }
            } catch (error) {
                console.error('Delete error:', error);
                showToast(error.message || 'Failed to delete resource', 'error');
            } finally {
                showLoading(false);
            }
        }
    };

    /**
     * Preview Resource
     */
    window.previewResource = function (id) {
        const resource = state.allResources.find((r) => r.id === id);
        if (!resource) return;

        if (resource.type === 'pdf') {
            openPdfModal(resource.title, resource);
        } else if (resource.type === 'video') {
            openVideoModal(resource.title, resource);
        } else {
            // Fallback
            const url = getResourceUrl(resource);
            window.open(url, '_blank');
        }
    };

    function getResourceUrl(resource) {
        const path = String(resource.file_path || '');
        if (/^https?:\/\//i.test(path)) return path;
        if (path.startsWith('/')) return path;
        return `/NewFolder/${path}`;
    }

    function openPdfModal(title, item) {
        const modalEl = document.getElementById('pdfViewerModal');
        if (!modalEl || !window.bootstrap) return;

        const t = modalEl.querySelector('.modal-title');
        if (t) t.textContent = title || 'PDF Viewer';

        const body = modalEl.querySelector('.modal-body');
        const url = getResourceUrl(item);

        body.innerHTML = `
            <iframe src="${url}" style="width:100%; height:100%; border:none;" allowfullscreen></iframe>
        `;

        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        // Cleanup on close
        modalEl.addEventListener(
            'hidden.bs.modal',
            () => {
                body.innerHTML = '';
            },
            { once: true }
        );
    }

    // Helper functions for Video Player
    function humanDuration(seconds) {
        if (!seconds) return '0s';
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = Math.floor(seconds % 60);
        if (h > 0) return `${h}h ${m}m ${s}s`;
        if (m > 0) return `${m}m ${s}s`;
        return `${s}s`;
    }

    function humanFileSize(bytes) {
        return formatBytes(bytes);
    }

    function parseDate(d) {
        if (!d) return null;
        const date = new Date(d);
        return isNaN(date.getTime()) ? null : date;
    }

    function formatDateTime(d) {
        if (!d) return '';
        return new Date(d).toLocaleString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: 'numeric'
        });
    }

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
            --skip-plate-num: #6f42c1;
            --skip-plate-icon: #6f42c1;
            --skip-accent: #6f42c1; /* Purple */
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
          #videoPlayerModal .modal-header { background: #6f42c1 !important; color: #fff !important; border-bottom: 0; }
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
          .video-wrapper .skip-wash-left { left: 0; transform: skewX(-8deg); background: linear-gradient(90deg, rgba(111,66,193,0.00) 0%, rgba(111,66,193,0.18) 60%, rgba(111,66,193,0.00) 100%); }
          .video-wrapper .skip-wash-right { right: 0; transform: skewX(8deg); background: linear-gradient(270deg, rgba(111,66,193,0.00) 0%, rgba(111,66,193,0.18) 60%, rgba(111,66,193,0.00) 100%); }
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
            box-shadow: 0 0 0 .25rem rgba(111, 66, 193, 0.25);
          }
          .video-wrapper [data-playback-panel] #pbSpeed::-webkit-slider-runnable-track {
            background-color: rgba(111, 66, 193, 0.22);
          }
          /* Firefox thumb + track */
          .video-wrapper [data-playback-panel] #pbSpeed::-moz-range-thumb {
            background-color: var(--plyr-accent);
            border: 2px solid var(--plyr-accent);
          }
          .video-wrapper [data-playback-panel] #pbSpeed:focus::-moz-range-thumb {
            box-shadow: 0 0 0 .25rem rgba(111, 66, 193, 0.25);
          }
          .video-wrapper [data-playback-panel] #pbSpeed::-moz-range-track {
            background-color: rgba(111, 66, 193, 0.22);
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
            <div class="spinner-border text-light" role="status"><span class="visually-hidden">Loading...</span></div>
          </div>
          <video id="resourceVideo" controls playsinline poster="${item.thumbnail_path || ''}" tabindex="0">
            <source src="${getResourceUrl(item)}" type="video/mp4" />
            Your browser does not support the video tag.
          </video>
          <div class="video-error-message position-absolute top-50 start-50 translate-middle text-center d-none">
            <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
            <p class="text-white">Video failed to load.</p>
          </div>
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
              <div data-modal-submenu></div>
            </div>
          </div>
          <ul class="list-unstyled small text-muted mb-0 mt-2">
            ${(() => {
                const d = parseInt(item.duration_seconds || item.duration || 0, 10);
                return d
                    ? `<li><span class="meta-label">Duration:</span> ${humanDuration(d)}</li>`
                    : '';
            })()}
            ${(() => {
                const sz = parseInt(item.size_bytes || item.file_size || 0, 10);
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
            <textarea class="form-control" rows="2" maxlength="5000" placeholder="Reply"></textarea>
            <button type="submit" class="btn btn-purple">Post</button>
          </form>
        </div>
      `;

        // Comments: loader + actions
        (function initCommentsInVideo() {
            const COMMENTS_API = '/NewFolder/faculty/backend/api/resources/comments.php';
            const REACTIONS_API = '/NewFolder/faculty/backend/api/resources/reactions.php';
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
                        (document.activeElement === textarea || panel.querySelector('.edit-form'))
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

            function renderItem(it, isChild = false) {
                const li = document.createElement('div');
                li.className = 'list-group-item border-0 p-0 mb-3';
                li.dataset.id = String(it.id);
                li.dataset.fullBody = it.body; // Store full body for editing

                const initial = getInitials(it.author_full_name || it.author_username || '?');
                const avatarHtml = it.author_profile_picture
                    ? `<img src="${it.author_profile_picture}" alt="" class="rounded-circle flex-shrink-0" width="32" height="32">`
                    : `<div class="flex-shrink-0 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:32px;height:32px;background:#6f42c1;color:#fff;font-weight:700;font-size:12px;line-height:1;letter-spacing:0.5px;">${initial}</div>`;

                // Actions
                const isOwner = it.is_owner == 1 || it.is_owner === true;
                const actionBtns = isOwner
                    ? `<div class="ms-auto d-flex gap-2">
                     <button type="button" class="btn btn-link btn-sm text-muted p-0" data-action="edit" title="Edit"><i class="fas fa-edit"></i></button>
                     <button type="button" class="btn btn-link btn-sm text-danger p-0" data-action="delete" title="Delete"><i class="fas fa-trash-alt"></i></button>
                   </div>`
                    : '<div class="ms-auto"></div>';

                const edited =
                    it.updated_at !== it.created_at
                        ? '<span class="text-muted fst-italic ms-1" style="font-size:0.85em">(edited)</span>'
                        : '';

                // Reply context header
                let replyHeader = '';
                let bodyHtml = escapeHtml(it.clean_body || it.body);
                if (isChild && it.parent_author_full_name) {
                    const pBody = it.parent_body || '';
                    const snippet = pBody.length > 60 ? pBody.substring(0, 60) + '...' : pBody;
                    replyHeader = `<div class="small text-muted mb-1">replying to <span class="fw-bold text-purple">@${escapeHtml(it.parent_author_full_name)}</span> "${escapeHtml(snippet)}"</div>`;
                }

                // Reactions Row
                const actionsRow = `
                <div class="d-flex align-items-center gap-3 mt-1">
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="like">
                        <i class="far fa-thumbs-up"></i> <span data-like-count class="small">0</span>
                    </button>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="dislike">
                        <i class="far fa-thumbs-down"></i> <span data-dislike-count class="small">0</span>
                    </button>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-purple fw-semibold" style="font-size:0.85rem" data-action="reply">
                        Reply
                    </button>
                </div>
            `;

                li.innerHTML = `
                <div class="d-flex align-items-start gap-2">
                    ${avatarHtml}
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="fw-bold text-dark" style="font-size:0.95rem">${escapeHtml(it.author_full_name || it.author_username)}</span>
                            <span class="text-muted small">${fmtDate(it.created_at)}</span>
                            ${edited}
                            ${actionBtns}
                        </div>
                        <div class="mt-1 text-break" style="font-size:0.95rem; color:#212529;">
                            ${replyHeader}${bodyHtml}
                        </div>
                        ${actionsRow}
                    </div>
                </div>
            `;

                // Render children container if any
                if (it.children && it.children.length > 0) {
                    const childContainer = document.createElement('div');
                    childContainer.className = 'ms-5 mt-2 border-start ps-3';
                    childContainer.style.borderColor = '#e9ecef';
                    it.children.forEach((child) => {
                        childContainer.appendChild(renderItem(child, true));
                    });
                    li.appendChild(childContainer);
                }

                // Return element (don't append to listEl yet, caller does that)
                return li;
            }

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
                    c.children.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
                });
                return roots;
            }

            async function fetchAndApplyReactions(ids) {
                if (!ids.length) return;
                try {
                    const res = await fetch(`${REACTIONS_API}?ids=${ids.join(',')}`, {
                        credentials: 'include'
                    });
                    const data = await res.json();
                    if (data.success && data.reactions) {
                        Object.entries(data.reactions).forEach(([id, stats]) => {
                            const el = listEl.querySelector(`.list-group-item[data-id="${id}"]`);
                            if (el) updateReactionUI(el, stats);
                        });
                    }
                } catch (e) {
                    console.error('Failed to fetch reactions', e);
                }
            }

            function updateReactionUI(li, stats) {
                if (!li || !stats) return;
                const likeBtn = li.querySelector('[data-action="like"]');
                const dislikeBtn = li.querySelector('[data-action="dislike"]');

                if (likeBtn) {
                    likeBtn.querySelector('span').textContent = stats.likes || 0;
                    if (stats.user_reaction === 'like') {
                        likeBtn.classList.remove('text-muted');
                        likeBtn.classList.add('text-purple', 'fw-bold');
                    } else {
                        likeBtn.classList.add('text-muted');
                        likeBtn.classList.remove('text-purple', 'fw-bold');
                    }
                }

                if (dislikeBtn) {
                    dislikeBtn.querySelector('span').textContent = stats.dislikes || 0;
                    if (stats.user_reaction === 'dislike') {
                        dislikeBtn.classList.remove('text-muted');
                        dislikeBtn.classList.add('text-purple', 'fw-bold');
                    } else {
                        dislikeBtn.classList.add('text-muted');
                        dislikeBtn.classList.remove('text-purple', 'fw-bold');
                    }
                }
            }

            async function loadComments(nextPage = 1, append = false, silent = false) {
                if (loading) return;
                loading = true;
                try {
                    const url = `${COMMENTS_API}?resource_id=${encodeURIComponent(rid)}&page=${encodeURIComponent(nextPage)}&per_page=100&sort=newest`; // Increased limit to fetch threads
                    const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || data.success === false)
                        throw new Error((data && data.message) || `Failed to load comments`);

                    total = parseInt(data.total || 0, 10) || 0;
                    // totalPages = parseInt(data.total_pages || 1, 10) || 1; // Simplify pagination for threading

                    if (!append) listEl.innerHTML = '';
                    const items = Array.isArray(data.items) ? data.items : [];

                    // Build tree
                    const roots = buildTree(items);
                    roots.forEach((root) => listEl.appendChild(renderItem(root)));

                    // Fetch reactions for all items
                    const ids = items.map((it) => it.id);
                    if (ids.length) {
                        await fetchAndApplyReactions(ids);
                    }

                    if (countEl)
                        countEl.textContent = total
                            ? `${total} comment${total === 1 ? '' : 's'}`
                            : '';
                    // Disable load more for now as threading complicates pagination
                    if (loadMoreBtn) loadMoreBtn.classList.add('d-none');
                } catch (e) {
                    if (!silent) console.error('[Resources] comments load error:', e);
                } finally {
                    loading = false;
                }
            }

            if (form && textarea) {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const text = textarea.value.trim();
                    if (!text) return;
                    const parentId = form.getAttribute('data-parent-id') || null;
                    try {
                        const payload = { resource_id: rid, body: text };
                        if (parentId) payload.parent_id = parentId;

                        const res = await fetch(COMMENTS_API, {
                            method: 'POST',
                            credentials: 'include',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (data.success) {
                            textarea.value = '';
                            form.removeAttribute('data-parent-id');
                            const replyBadge = form.querySelector('.reply-badge');
                            if (replyBadge) replyBadge.remove();
                            loadComments(1, false);
                        } else {
                            showToast(data.message || 'Failed to post', 'error');
                        }
                    } catch (err) {
                        showToast('Error posting comment', 'error');
                    }
                });
            }

            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', () => {
                    if (page < totalPages) loadComments(page + 1, true);
                });
            }

            // Event delegation
            listEl.addEventListener('click', async (e) => {
                const btn = e.target.closest('button[data-action]');
                if (!btn) return;
                const li = btn.closest('.list-group-item');
                const cid = li.dataset.id;
                const action = btn.dataset.action;

                if (action === 'edit') {
                    const li = btn.closest('.list-group-item');
                    const bodyDiv = li.querySelector('.text-break');
                    if (!bodyDiv) return;

                    if (li.querySelector('.edit-form')) return;

                    const currentText = li.dataset.fullBody || bodyDiv.innerText.trim();

                    bodyDiv.classList.add('d-none');

                    const editForm = document.createElement('div');
                    editForm.className = 'edit-form mt-2';
                    editForm.innerHTML = `
                    <textarea class="form-control mb-2" rows="3">${escapeHtml(currentText)}</textarea>
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-sm btn-secondary" data-action="cancel-edit">Cancel</button>
                        <button type="button" class="btn btn-sm btn-purple" data-action="save-edit">Save</button>
                    </div>
                `;

                    bodyDiv.parentNode.insertBefore(editForm, bodyDiv.nextSibling);
                    const ta = editForm.querySelector('textarea');
                    ta.focus();
                    ta.setSelectionRange(ta.value.length, ta.value.length);
                } else if (action === 'cancel-edit') {
                    const form = btn.closest('.edit-form');
                    const li = form.closest('.list-group-item');
                    const bodyDiv = li.querySelector('.text-break');
                    bodyDiv.classList.remove('d-none');
                    form.remove();
                } else if (action === 'save-edit') {
                    const form = btn.closest('.edit-form');
                    const li = form.closest('.list-group-item');
                    const textarea = form.querySelector('textarea');
                    const newText = textarea.value.trim();

                    if (!newText) return;

                    const saveBtn = btn;
                    const originalBtnText = saveBtn.textContent;
                    saveBtn.textContent = 'Saving...';
                    saveBtn.disabled = true;

                    try {
                        const res = await fetch(COMMENTS_API, {
                            method: 'PUT',
                            credentials: 'include',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: li.dataset.id, body: newText })
                        });

                        const data = await res.json();
                        if (data.success) {
                            loadComments(1, false);
                        } else {
                            showToast(data.message || 'Failed to update', 'error');
                            saveBtn.textContent = originalBtnText;
                            saveBtn.disabled = false;
                        }
                    } catch (e) {
                        showToast('Error updating comment', 'error');
                        saveBtn.textContent = originalBtnText;
                        saveBtn.disabled = false;
                    }
                } else if (action === 'delete') {
                    const result = await Swal.fire({
                        title: 'Delete comment?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Delete',
                        confirmButtonColor: '#dc3545'
                    });
                    if (!result.isConfirmed) return;

                    try {
                        const res = await fetch(COMMENTS_API, {
                            method: 'DELETE',
                            credentials: 'include',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: cid })
                        });
                        const data = await res.json();
                        if (data.success) {
                            loadComments(1, false);
                        } else {
                            showToast(data.message || 'Failed to delete', 'error');
                        }
                    } catch (e) {
                        showToast('Error deleting comment', 'error');
                    }
                } else if (action === 'like' || action === 'dislike') {
                    try {
                        const res = await fetch(REACTIONS_API, {
                            method: 'POST',
                            credentials: 'include',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ comment_id: cid, reaction: action })
                        });
                        const data = await res.json();
                        if (data.success && data.item) {
                            updateReactionUI(li, data.item);
                        }
                    } catch (e) {
                        console.error(e);
                    }
                } else if (action === 'reply') {
                    const author = li.querySelector('.fw-bold').textContent;
                    textarea.focus();
                    textarea.value = '';
                    form.setAttribute('data-parent-id', cid);

                    // Show reply indicator
                    let badge = form.querySelector('.reply-badge');
                    if (!badge) {
                        badge = document.createElement('div');
                        badge.className =
                            'reply-badge badge bg-light text-dark mb-2 border d-inline-flex align-items-center';
                        badge.style.width = 'fit-content';
                        badge.style.borderRadius = '16px';
                        badge.style.padding = '0.5em 0.8em';
                        form.parentNode.insertBefore(badge, form);
                    }
                    badge.innerHTML = `Replying to ${author} <i class="fas fa-times ms-2" style="cursor:pointer"></i>`;
                    badge.querySelector('i').onclick = () => {
                        badge.remove();
                        form.removeAttribute('data-parent-id');
                        textarea.value = '';
                    };
                }
            });

            loadComments(1, false);
        })();

        const video = body.querySelector('#resourceVideo');
        const spinner = body.querySelector('.video-spinner');
        const errorMsg = body.querySelector('.video-error-message');

        if (video && spinner) {
            video.addEventListener('canplay', () => {
                spinner.classList.add('d-none');
            });
            video.addEventListener('waiting', () => {
                spinner.classList.remove('d-none');
            });
            video.addEventListener('playing', () => {
                spinner.classList.add('d-none');
            });
            video.addEventListener(
                'error',
                (e) => {
                    console.error('Video error:', e);
                    spinner.classList.add('d-none');
                    if (errorMsg) errorMsg.classList.remove('d-none');
                },
                true
            );
        }

        const modal = new bootstrap.Modal(modalEl);

        // Apply purple theme
        try {
            modalEl.classList.add('theme-purple');
            if (!document.getElementById('resources-purple-theme')) {
                const st = document.createElement('style');
                st.id = 'resources-purple-theme';
                st.textContent = `
            .theme-purple { --plyr-color-main: #6f42c1; }
            .theme-purple .btn-link { color: #6f42c1; }
            .theme-purple .btn-primary { background-color: #6f42c1; border-color: #6f42c1; }
            .text-purple { color: #6f42c1 !important; }
            .bg-purple { background-color: #6f42c1 !important; }
            .btn-purple { background-color: #6f42c1; border-color: #6f42c1; color: #fff; }
            .btn-purple:hover { background-color: #59359a; border-color: #59359a; color: #fff; }
            #videoPlayerModal .modal-header { background: #6f42c1 !important; color: #fff !important; border-bottom: 0; }
          `;
                document.head.appendChild(st);
            }
        } catch (_) {}

        modal.show();

        // Initialize Plyr
        let plyrPlayer = null;
        if (window.Plyr && video) {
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
                keyboard: { focused: true, global: true },
                seekTime: skipStepSec
            });
        }

        // Add Lock Toggle
        const installLockButton = () => {
            try {
                const wrapper = body.querySelector('.video-wrapper');
                if (!wrapper) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'plyr__control';
                btn.innerHTML = '<i class="fas fa-lock-open"></i>';
                btn.style.position = 'absolute';
                btn.style.top = '50%';
                btn.style.left = '20px';
                btn.style.transform = 'translateY(-50%)';
                btn.style.zIndex = '20';
                btn.style.background = 'rgba(0,0,0,0.6)';
                btn.style.border = 'none';
                btn.style.borderRadius = '50%';
                btn.style.width = '40px';
                btn.style.height = '40px';
                btn.style.color = 'white';

                let locked = false;
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    locked = !locked;
                    btn.innerHTML = locked
                        ? '<i class="fas fa-lock"></i>'
                        : '<i class="fas fa-lock-open"></i>';
                    btn.style.background = locked ? 'rgba(220, 53, 69, 0.9)' : 'rgba(0,0,0,0.6)';

                    // Expose lock state for handlers
                    modalEl._controlLock = { locked };

                    if (locked) {
                        wrapper.classList.add('is-locked');
                        // Disable plyr controls
                        if (plyrPlayer) plyrPlayer.toggleControls(false);
                    } else {
                        wrapper.classList.remove('is-locked');
                        if (plyrPlayer) plyrPlayer.toggleControls(true);
                    }
                });

                wrapper.appendChild(btn);
            } catch (e) {
                console.error(e);
            }
        };

        setTimeout(installLockButton, 500); // Wait for Plyr to init

        // Skip Bubble Logic
        const skipLeft = body.querySelector('.skip-overlay-left');
        const skipRight = body.querySelector('.skip-overlay-right');
        const washLeft = body.querySelector('.skip-wash-left');
        const washRight = body.querySelector('.skip-wash-right');
        const strobeLeft = body.querySelector('.skip-strobe-left');
        const strobeRight = body.querySelector('.skip-strobe-right');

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

                // Trigger subtle angled side-wash pulse
                const washEl = side === 'right' ? washRight : washLeft;
                if (!prefersReduce && washEl) {
                    try {
                        washEl.classList.remove('d-none');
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

                // Trigger edge strobe flash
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

                // Update number
                if (numEl) {
                    numEl.textContent = String(amt);
                    try {
                        numEl.classList.toggle('two-digit', amt >= 10 && amt < 100);
                    } catch (_) {}
                }

                // Show + pop animation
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

                // Reset hide timer
                clearTimeout(el._hideTimer);
                const aggWindow = prefersReduce ? 200 : 360;
                const fadeDur = prefersReduce ? 120 : 180;
                el._hideTimer = setTimeout(() => {
                    el.style.opacity = '0';
                    setTimeout(() => {
                        el.classList.add('d-none');
                    }, fadeDur);
                }, aggWindow);
            } catch (_) {}
        };

        // Key Handler
        const keyHandler = (ev) => {
            try {
                if (ev.key === 'Escape') return; // Let bootstrap handle
                const t = ev.target;
                if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable))
                    return;

                // Check lock
                if (modalEl._controlLock && modalEl._controlLock.locked) return;

                if (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft') {
                    try {
                        ev.preventDefault();
                        ev.stopPropagation();
                    } catch (_) {}
                    const amt = Math.abs(skipStepSec);
                    if (ev.key === 'ArrowRight') {
                        if (plyrPlayer && typeof plyrPlayer.forward === 'function')
                            plyrPlayer.forward(amt);
                        else if (video)
                            video.currentTime = Math.min(
                                video.duration || Infinity,
                                (video.currentTime || 0) + amt
                            );
                        showOverlay('right', amt);
                    } else {
                        if (plyrPlayer && typeof plyrPlayer.rewind === 'function')
                            plyrPlayer.rewind(amt);
                        else if (video)
                            video.currentTime = Math.max(0, (video.currentTime || 0) - amt);
                        showOverlay('left', amt);
                    }
                }
            } catch (_) {}
        };
        modalEl.addEventListener('keydown', keyHandler);

        // Global Key Handler
        const docKeyHandler = (ev) => {
            try {
                if (!(ev && (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight'))) return;
                const t = ev.target;
                if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable))
                    return;

                // Check lock
                if (modalEl._controlLock && modalEl._controlLock.locked) return;

                const isShown = !!(modalEl && modalEl.classList.contains('show'));
                if (!isShown) return;

                try {
                    ev.preventDefault();
                    ev.stopPropagation();
                } catch (_) {}
                const amt = Math.abs(skipStepSec);
                if (ev.key === 'ArrowRight') {
                    if (plyrPlayer && typeof plyrPlayer.forward === 'function')
                        plyrPlayer.forward(amt);
                    else if (video)
                        video.currentTime = Math.min(
                            video.duration || Infinity,
                            (video.currentTime || 0) + amt
                        );
                    showOverlay('right', amt);
                } else {
                    if (plyrPlayer && typeof plyrPlayer.rewind === 'function')
                        plyrPlayer.rewind(amt);
                    else if (video) video.currentTime = Math.max(0, (video.currentTime || 0) - amt);
                    showOverlay('left', amt);
                }
            } catch (_) {}
        };
        document.addEventListener('keydown', docKeyHandler, true);

        // Click Handler for Plyr buttons
        const clickHandler = (ev) => {
            const btn = ev.target.closest('[data-plyr]');
            if (!btn) return;
            const action = btn.getAttribute('data-plyr');
            if (action === 'fast-forward') showOverlay('right', skipStepSec);
            if (action === 'rewind') showOverlay('left', skipStepSec);
        };
        modalEl.addEventListener('click', clickHandler);

        // Cleanup
        modalEl.addEventListener(
            'hidden.bs.modal',
            () => {
                if (plyrPlayer) plyrPlayer.destroy();
                body.innerHTML = '';

                // Remove global listeners
                modalEl.removeEventListener('keydown', keyHandler);
                document.removeEventListener('keydown', docKeyHandler, true);
                modalEl.removeEventListener('click', clickHandler);

                if (skipLeft) clearTimeout(skipLeft._hideTimer);
                if (skipRight) clearTimeout(skipRight._hideTimer);
            },
            { once: true }
        );
    }

    function formatBytes(bytes, decimals = 2) {
        if (!+bytes) return '0 Bytes';
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return `${parseFloat((bytes / Math.pow(k, i)).toFixed(dm))} ${sizes[i]}`;
    }

    /**
     * Comment Functions
     */
    async function loadComments(resourceId, silent = false) {
        const list = document.getElementById('commentsList');
        const countBadge = document.getElementById('commentCount');
        if (!list) return;

        list.dataset.resourceId = resourceId;

        // Prevent re-entry if already loading (optional, but good practice)
        if (list.dataset.loading === 'true') return;
        list.dataset.loading = 'true';

        try {
            const response = await fetch(
                `/NewFolder/faculty/backend/api/resources/comments.php?resource_id=${resourceId}&sort=newest`,
                {
                    credentials: 'include'
                }
            );
            const data = await response.json();

            if (data.success) {
                const items = data.items || [];
                if (countBadge) countBadge.textContent = data.total || items.length;

                if (items.length === 0) {
                    list.innerHTML = `
                        <div class="text-center text-muted py-5">
                            <i class="far fa-comment-dots fa-2x mb-2 opacity-50"></i>
                            <p class="small mb-0">No comments yet.</p>
                        </div>
                    `;
                } else {
                    const roots = buildCommentTree(items);
                    list.innerHTML = roots.map((c) => renderCommentItem(c)).join('');

                    // Fetch reactions for all items (roots + descendants)
                    const allIds = items.map((x) => x.id);
                    if (allIds.length > 0) {
                        // We need a fetchAndApplyReactions accessible here.
                        // The one in initCommentsInVideo is private.
                        // We can duplicate the logic or move it to a shared scope.
                        // For now, I'll inline a simple version or skip if too complex to refactor now.
                        // But wait, the previous code had a comment saying "We need to implement fetchAndApplyReactions...".
                        // So it wasn't implemented before?
                        // Line 2211 in the original file: "// Fetch reactions for all items (roots + descendants)"
                        // Line 2212: "const allIds = items.map(x => x.id);"
                        // But no call to fetch reactions!
                        // So I won't add it now to avoid changing behavior too much, unless requested.
                        // I will stick to just enabling auto-refresh.
                    }
                }
            } else {
                if (!silent)
                    list.innerHTML =
                        '<div class="text-danger text-center p-3">Failed to load comments</div>';
            }
        } catch (e) {
            if (!silent) {
                console.error('Load comments error:', e);
                list.innerHTML =
                    '<div class="text-danger text-center p-3">Error loading comments</div>';
            }
        } finally {
            list.dataset.loading = 'false';
        }
    }

    // Auto-refresh for page comments
    setInterval(() => {
        const list = document.getElementById('commentsList');
        if (!list) return;

        // Check if user is typing
        if (
            document.activeElement &&
            (document.activeElement.tagName === 'TEXTAREA' ||
                document.activeElement.closest('.edit-form'))
        )
            return;

        const rid = list.dataset.resourceId;
        if (rid) {
            loadComments(rid, true);
        }
    }, 3000);

    // Helper: Map comments to nested structure
    function buildCommentTree(items) {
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
        // Sort children by date asc
        Object.values(map).forEach((c) => {
            c.children.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
        });
        return roots;
    }

    function renderCommentItem(c, isChild = false) {
        const initial = getInitials(c.author_full_name || c.author_username || '?');
        const avatarHtml = c.author_profile_picture
            ? `<img src="${c.author_profile_picture}" alt="" class="rounded-circle flex-shrink-0" width="32" height="32">`
            : `<div class="flex-shrink-0 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:32px;height:32px;background:#6f42c1;color:#fff;font-weight:700;font-size:12px;line-height:1;letter-spacing:0.5px;">${initial}</div>`;

        // Actions
        const isOwner = c.is_owner == 1 || c.is_owner === true;
        const actionBtns = isOwner
            ? `<div class="ms-auto d-flex gap-2">
                 <button type="button" class="btn btn-link btn-sm text-muted p-0 edit-comment-btn" data-id="${c.id}" title="Edit"><i class="fas fa-edit"></i></button>
                 <button type="button" class="btn btn-link btn-sm text-danger p-0 delete-comment-btn" data-id="${c.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>
               </div>`
            : '<div class="ms-auto"></div>';

        // Edited status (mock logic or if field exists)
        const edited =
            c.updated_at !== c.created_at
                ? '<span class="text-muted fst-italic ms-1" style="font-size:0.85em">(edited)</span>'
                : '';

        // Mentions logic for children
        let bodyHtml = escapeHtml(c.clean_body || c.body);
        let replyHeader = '';
        if (isChild && c.parent_author_full_name) {
            const pBody = c.parent_body || '';
            const snippet = pBody.length > 60 ? pBody.substring(0, 60) + '...' : pBody;
            replyHeader = `<div class="small text-muted mb-1">replying to <span class="fw-bold text-purple">@${escapeHtml(c.parent_author_full_name)}</span> "${escapeHtml(snippet)}"</div>`;
        }

        // Child rendering
        let childrenHtml = '';
        if (c.children && c.children.length > 0) {
            childrenHtml = `<div class="ms-5 mt-2 border-start ps-3" style="border-color:#e9ecef!important;">
                ${c.children.map((child) => renderCommentItem(child, true)).join('')}
            </div>`;
        }

        return `
            <div class="list-group-item border-0 p-0 mb-3" data-id="${c.id}">
                <div class="d-none" data-full-body-content>${escapeHtml(c.body)}</div>
                <div class="d-flex align-items-start gap-2">
                    ${avatarHtml}
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="fw-bold text-dark" style="font-size:0.95rem">${escapeHtml(c.author_full_name || c.author_username)}</span>
                            <span class="text-muted small">${formatCommentDate(c.created_at)}</span>
                            ${edited}
                            ${actionBtns}
                        </div>
                        <div class="mt-1 text-break" style="font-size:0.95rem; color:#212529;">
                            ${replyHeader}${bodyHtml}
                        </div>
                        
                        <!-- Actions Row -->
                        <div class="d-flex align-items-center gap-3 mt-1">
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="like">
                                <i class="far fa-thumbs-up"></i> <span data-like-count class="small">0</span>
                            </button>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted d-flex align-items-center gap-1" data-action="dislike">
                                <i class="far fa-thumbs-down"></i> <span data-dislike-count class="small">0</span>
                            </button>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-purple fw-semibold" style="font-size:0.85rem" data-action="reply">
                                Reply
                            </button>
                        </div>
                    </div>
                </div>
                ${childrenHtml}
            </div>
        `;
    }

    async function postComment(resourceId, text) {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/resources/comments.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ resource_id: resourceId, body: text })
            });
            const data = await response.json();

            if (data.success) {
                loadComments(resourceId); // Refresh list
                return true;
            } else {
                showToast(data.message || 'Failed to post comment', 'error');
                return false;
            }
        } catch (e) {
            console.error('Post comment error:', e);
            showToast('Error posting comment', 'error');
            return false;
        }
    }

    async function deleteComment(commentId, resourceId) {
        const result = await Swal.fire({
            title: 'Delete comment?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#dc3545',
            width: '300px'
        });

        if (!result.isConfirmed) return;

        try {
            const response = await fetch('/NewFolder/faculty/backend/api/resources/comments.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ id: commentId })
            });
            const data = await response.json();

            if (data.success) {
                loadComments(resourceId);
            } else {
                showToast(data.message || 'Failed to delete comment', 'error');
            }
        } catch (e) {
            console.error('Delete comment error:', e);
            showToast('Error deleting comment', 'error');
        }
    }

    function formatCommentDate(dateStr) {
        const d = new Date(dateStr);
        const now = new Date();
        const diff = Math.floor((now - d) / 1000); // seconds

        if (diff < 60) return 'Just now';
        if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
        if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
        if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;
        return d.toLocaleDateString();
    }

    /**
     * Add Category Modal
     */
    window.showAddCategoryModal = async function () {
        const { value: formData } = await Swal.fire({
            title: 'Add Category',
            html: `
                <div class="text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category Name</label>
                        <input id="cat-name" class="form-control" placeholder="e.g., Mathematics">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Color</label>
                        <input id="cat-color" type="color" class="form-control" value="#6f42c1">
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Add Category',
            preConfirm: () => ({
                name: document.getElementById('cat-name').value,
                color: document.getElementById('cat-color').value
            })
        });

        if (formData && formData.name) {
            await addCategory(formData);
        }
    };

    /**
     * Add Category
     */
    async function addCategory(formData) {
        try {
            const response = await fetch(
                '/NewFolder/faculty/backend/api/resources/add_category.php',
                {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                }
            );

            const text = await response.text();
            let result;
            try {
                result = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text);
                throw new Error('Server returned invalid response: ' + text.substring(0, 100));
            }

            if (result.success) {
                showToast('Category added successfully!', 'success');
                loadCategories();
            } else {
                throw new Error(result.message || 'Failed to add category');
            }
        } catch (error) {
            console.error('Add category error:', error);
            showToast(error.message || 'Failed to add category', 'error');
        }
    }

    /**
     * Delete Category
     */
    async function deleteCategory(categoryId, categoryName) {
        const result = await Swal.fire({
            title: 'Delete Category?',
            text: `Are you sure you want to delete "${categoryName}"? Resources in this category will not be deleted.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel'
        });

        if (!result.isConfirmed) return;

        try {
            const response = await fetch(
                '/NewFolder/faculty/backend/api/resources/delete_category.php',
                {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ category_id: categoryId })
                }
            );

            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text);
                throw new Error('Server returned invalid response');
            }

            if (data.success) {
                showToast('Category deleted successfully!', 'success');
                loadCategories();
                loadResources();
            } else {
                throw new Error(data.message || 'Failed to delete category');
            }
        } catch (error) {
            console.error('Delete category error:', error);
            showToast(error.message || 'Failed to delete category', 'error');
        }
    }

    /**
     * Utility Functions
     */
    function showLoading() {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) overlay.remove();
        // Loading modal disabled: immediate render without blocking overlay
    }

    function showToast(message, type = 'success') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type,
            title: message,
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    function formatDuration(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return `${mins}:${secs.toString().padStart(2, '0')}`;
    }

    function getInitials(name) {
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

    function debounce(func, wait) {
        let timeout;
        return function (...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }
})();
