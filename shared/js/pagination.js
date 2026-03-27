/**
 * STANDARD PAGINATION COMPONENT
 * Based on the exact design from admin user management table
 * 
 * USAGE:
 * 1. Include the HTML template with proper IDs
 * 2. Call initStandardPagination() with your parameters
 * 3. The component will handle all pagination logic automatically
 */

/**
 * Initialize standard pagination for any table
 * @param {Object} config - Configuration object
 * @param {string} config.tableBodyId - ID of the table body element
 * @param {string} config.paginationId - ID of the pagination container
 * @param {string} config.infoId - ID of the info display element
 * @param {string} config.navId - ID of the navigation container
 * @param {string} config.pagesId - ID of the pages container
 * @param {string} config.selectId - ID of the items per page select
 * @param {string} [config.ariaLabel='Table pagination'] - ARIA label for accessibility
 * @param {number} [config.defaultItemsPerPage=9] - Default items per page
 * @param {Array} [config.itemsPerPageOptions=[9,18,27,36]] - Items per page options
 * @param {Function} [config.onPageChange] - Callback function when page changes
 * @param {Function} [config.onItemsPerPageChange] - Callback function when items per page changes
 * @returns {Object} Pagination controller with methods
 */
function initStandardPagination(config) {
    // Validate required parameters
    if (!config.tableBodyId || !config.paginationId || !config.infoId || 
        !config.navId || !config.pagesId || !config.selectId) {
        console.error('Standard Pagination: Missing required configuration parameters');
        return null;
    }

    // Get DOM elements
    const tableBody = document.getElementById(config.tableBodyId);
    const paginationContainer = document.getElementById(config.paginationId);
    const infoEl = document.getElementById(config.infoId);
    const navContainer = document.getElementById(config.navId);
    const pagesContainer = document.getElementById(config.pagesId);
    const pageSizeSelect = document.getElementById(config.selectId);

    // Validate elements exist
    if (!tableBody || !paginationContainer || !infoEl || !navContainer || !pagesContainer || !pageSizeSelect) {
        console.error('Standard Pagination: One or more required DOM elements not found');
        return null;
    }

    // Configuration with defaults
    const settings = {
        ariaLabel: config.ariaLabel || 'Table pagination',
        defaultItemsPerPage: config.defaultItemsPerPage || 9,
        itemsPerPageOptions: config.itemsPerPageOptions || [9, 18, 27, 36],
        onPageChange: config.onPageChange || null,
        onItemsPerPageChange: config.onItemsPerPageChange || null
    };

    // State variables
    let currentPage = 1;
    let itemsPerPage = settings.defaultItemsPerPage;
    let totalRows = 0;
    let filteredRows = [];

    /**
     * Get total pages based on filtered rows
     */
    function getTotalPages() {
        return Math.max(1, Math.ceil(filteredRows.length / itemsPerPage));
    }

    /**
     * Update pagination info display
     */
    function renderInfo(totalPages) {
        const total = filteredRows.length;
        if (currentPage > totalPages) currentPage = totalPages;
        const start = total === 0 ? 0 : (currentPage - 1) * itemsPerPage + 1;
        const end = Math.min(total, currentPage * itemsPerPage);
        infoEl.textContent = `${start} - ${end} of ${total}`;
    }

    /**
     * Show/hide rows based on current page
     */
    function renderRows() {
        const startIdx = (currentPage - 1) * itemsPerPage;
        const endIdx = startIdx + itemsPerPage;
        
        filteredRows.forEach((row, idx) => {
            if (idx >= startIdx && idx < endIdx) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    /**
     * Create a page number button
     */
    function createPageButton(page, label = null, disabled = false, extraClass = '') {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `pagination-page ${extraClass}`.trim();
        btn.textContent = label ?? page;
        btn.disabled = disabled;
        btn.setAttribute('aria-label', `Page ${page}`);
        
        if (!disabled && !extraClass.includes('is-ellipsis')) {
            btn.addEventListener('click', () => {
                currentPage = page;
                update();
                if (settings.onPageChange) {
                    settings.onPageChange(currentPage, itemsPerPage);
                }
            });
        }
        return btn;
    }

    /**
     * Render page number buttons
     */
    function renderPages(totalPages) {
        pagesContainer.innerHTML = '';

        const maxButtons = 5;
        let startPage = Math.max(1, currentPage - 2);
        let endPage = Math.min(totalPages, startPage + maxButtons - 1);
        
        if (endPage - startPage < maxButtons - 1) {
            startPage = Math.max(1, endPage - maxButtons + 1);
        }

        // First page and ellipsis
        if (startPage > 1) {
            pagesContainer.appendChild(createPageButton(1));
            if (startPage > 2) {
                pagesContainer.appendChild(createPageButton(currentPage, '…', true, 'is-ellipsis'));
            }
        }

        // Page numbers
        for (let page = startPage; page <= endPage; page++) {
            const btn = createPageButton(page);
            if (page === currentPage) {
                btn.classList.add('is-active');
                btn.disabled = true;
                btn.setAttribute('aria-current', 'page');
            }
            pagesContainer.appendChild(btn);
        }

        // Last page and ellipsis
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                pagesContainer.appendChild(createPageButton(currentPage, '…', true, 'is-ellipsis'));
            }
            pagesContainer.appendChild(createPageButton(totalPages));
        }
    }

    /**
     * Update navigation button states
     */
    function updateNavState(totalPages) {
        const firstBtn = navContainer.querySelector('[data-action="first"]');
        const prevBtn = navContainer.querySelector('[data-action="prev"]');
        const nextBtn = navContainer.querySelector('[data-action="next"]');
        const lastBtn = navContainer.querySelector('[data-action="last"]');

        const disablePrev = currentPage === 1;
        const disableNext = currentPage === totalPages;

        [firstBtn, prevBtn].forEach(btn => btn && (btn.disabled = disablePrev));
        [nextBtn, lastBtn].forEach(btn => btn && (btn.disabled = disableNext));
    }

    /**
     * Main update function
     */
    function update() {
        const totalPages = getTotalPages();
        renderRows();
        renderInfo(totalPages);
        renderPages(totalPages);
        updateNavState(totalPages);
    }

    /**
     * Update filtered rows array
     */
    function updateFilteredRows(rows) {
        filteredRows = rows;
        currentPage = 1; // Reset to first page when filters change
        update();
    }

    /**
     * Initialize navigation event listeners
     */
    function initNavigation() {
        navContainer.addEventListener('click', (event) => {
            const btn = event.target.closest('.pagination-button');
            if (!btn || btn.disabled) return;
            
            const action = btn.dataset.action;
            const totalPages = getTotalPages();
            
            switch (action) {
                case 'first':
                    currentPage = 1;
                    break;
                case 'prev':
                    currentPage = Math.max(1, currentPage - 1);
                    break;
                case 'next':
                    currentPage = Math.min(totalPages, currentPage + 1);
                    break;
                case 'last':
                    currentPage = totalPages;
                    break;
                default:
                    break;
            }
            
            update();
            if (settings.onPageChange) {
                settings.onPageChange(currentPage, itemsPerPage);
            }
        });
    }

    /**
     * Initialize items per page selector
     */
    function initItemsPerPage() {
        // Populate options
        pageSizeSelect.innerHTML = '';
        settings.itemsPerPageOptions.forEach(option => {
            const opt = document.createElement('option');
            opt.value = option;
            opt.textContent = option;
            if (option === settings.defaultItemsPerPage) {
                opt.selected = true;
            }
            pageSizeSelect.appendChild(opt);
        });

        // Add change listener
        pageSizeSelect.addEventListener('change', () => {
            const newSize = parseInt(pageSizeSelect.value, 10);
            if (Number.isInteger(newSize) && newSize > 0) {
                itemsPerPage = newSize;
                currentPage = 1;
                update();
                if (settings.onItemsPerPageChange) {
                    settings.onItemsPerPageChange(currentPage, itemsPerPage);
                }
            }
        });
    }

    /**
     * Initialize the pagination component
     */
    function init() {
        // Get initial rows
        const rows = Array.from(tableBody.querySelectorAll('tr'));
        totalRows = rows.length;
        filteredRows = rows;
        
        // Initialize components
        initNavigation();
        initItemsPerPage();
        
        // Initial render
        update();
        
        console.log(`Standard Pagination initialized: ${config.tableBodyId} with ${totalRows} rows`);
    }

    // Return controller object with public methods
    const controller = {
        update: update,
        updateFilteredRows: updateFilteredRows,
        getCurrentPage: () => currentPage,
        getItemsPerPage: () => itemsPerPage,
        getTotalPages: getTotalPages,
        setPage: (page) => {
            if (page >= 1 && page <= getTotalPages()) {
                currentPage = page;
                update();
            }
        },
        reset: () => {
            currentPage = 1;
            update();
        }
    };

    // Initialize on next tick to ensure DOM is ready
    setTimeout(init, 0);

    return controller;
}

/**
 * Quick initialization function for common use cases
 * @param {string} tableBodyId - ID of the table body element
 * @param {string} baseId - Base ID for pagination elements (will be suffixed)
 * @param {Object} options - Additional options
 * @returns {Object} Pagination controller
 */
function quickInitPagination(tableBodyId, baseId, options = {}) {
    const config = {
        tableBodyId: tableBodyId,
        paginationId: `${baseId}Pagination`,
        infoId: `${baseId}PaginationInfo`,
        navId: `${baseId}PaginationNav`,
        pagesId: `${baseId}PaginationPages`,
        selectId: `${baseId}ItemsPerPageSelect`,
        ariaLabel: options.ariaLabel || 'Table pagination',
        defaultItemsPerPage: options.defaultItemsPerPage || 9,
        itemsPerPageOptions: options.itemsPerPageOptions || [9, 18, 27, 36],
        onPageChange: options.onPageChange || null,
        onItemsPerPageChange: options.onItemsPerPageChange || null
    };
    
    return initStandardPagination(config);
}