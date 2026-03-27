/**
 * Practice Categories Database Integration
 * Replaces localStorage-based categories with database-backed persistence
 */

/**
 * Practice Categories Database Integration
 * Replaces localStorage-based categories with database-backed persistence
 */

(function () {
    'use strict';

    console.log('Practice Categories DB script loading...');

    // Cache for categories to reduce API calls
    let categoriesCache = null;
    let cacheTimestamp = 0;
    const CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

    /**
     * Fetch categories from database API
     * @returns {Promise<Array>} Array of category objects
     */
    async function fetchPracticeCategories() {
        try {
            const now = Date.now();

            // Use cache if still valid
            if (categoriesCache && now - cacheTimestamp < CACHE_DURATION) {
                return categoriesCache;
            }

            console.log('Fetching categories from API...');

            // Try public API first (for unauthenticated users)
            let response = await fetch('/NewFolder/api/categories-public.php', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            // If public API fails, try the regular API
            if (!response.ok && response.status === 404) {
                console.log('Public API not found, trying regular API...');
                response = await fetch('/NewFolder/api/categories.php', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    credentials: 'same-origin'
                });
            }

            console.log('API response status:', response.status);

            if (!response.ok) {
                if (response.status === 401) {
                    console.warn('User not authenticated, using fallback categories');
                    return null; // Will trigger fallback to localStorage
                }
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            console.log('API response data:', data);

            if (data.success && Array.isArray(data.categories)) {
                categoriesCache = data.categories;
                cacheTimestamp = now;
                console.log(
                    'Categories fetched successfully:',
                    data.categories.length,
                    'authenticated:',
                    data.authenticated
                );
                return data.categories;
            } else {
                console.error('Invalid response format:', data);
                throw new Error(data.error || 'Invalid response format');
            }
        } catch (error) {
            console.error('Failed to fetch categories from database:', error);
            return null;
        }
    }

    /**
     * Read practice categories with database fallback
     * @returns {Promise<Array>} Array of category names
     */
    async function readPracticeCategories() {
        try {
            // Prefer locally added categories (from Add Category button) to match sidebar
            const rawV1 = localStorage.getItem('practice.categories.v1');
            const rawV0 = localStorage.getItem('practice.categories');
            let localArr = [];
            if (rawV1) localArr = JSON.parse(rawV1) || [];
            else if (rawV0) localArr = JSON.parse(rawV0) || [];
            if (!Array.isArray(localArr)) localArr = [];
            localArr = localArr
                .map((x) => (typeof x === 'string' ? x.trim() : ''))
                .filter((x) => x);

            // If locals exist, return them directly (keeps modal identical to sidebar)
            if (localArr.length > 0) {
                const uniq = Array.from(new Set(localArr));
                return uniq.sort((a, b) => a.localeCompare(b));
            }

            // Else try to read current sidebar DOM selections
            try {
                const nodes = document.querySelectorAll(
                    '#practiceCategoriesList .list-group-item, #practiceCategoriesList a'
                );
                const names = Array.from(nodes)
                    .map((el) => (el.textContent || '').trim())
                    .filter(Boolean);
                const domArr = names.filter(
                    (n) => n.toLowerCase() !== 'all' && n.toLowerCase() !== 'uncategorized'
                );
                if (domArr.length > 0) {
                    const uniqDom = Array.from(new Set(domArr));
                    return uniqDom.sort((a, b) => a.localeCompare(b));
                }
            } catch (_) {}

            // Finally, use database-backed categories
            const dbCategories = await fetchPracticeCategories();
            if (dbCategories && dbCategories.length > 0) {
                return dbCategories.map((cat) => cat.display_name || cat.name);
            }

            // Ultimate fallback: only 'Uncategorized' when no user categories exist
            return ['Uncategorized'];
        } catch (error) {
            console.error('Error reading categories:', error);
            return ['Uncategorized'];
        }
    }

    /**
     * Create a new category in the database
     * @param {string} name Category name
     * @param {Object} options Optional parameters (description, color, icon)
     * @returns {Promise<Object>} Created category data
     */
    async function createPracticeCategory(name, options = {}) {
        try {
            const response = await fetch('/NewFolder/api/categories.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    name: name,
                    description: options.description || '',
                    color: options.color || '#6c757d',
                    icon: options.icon || 'folder'
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Clear cache to force refresh and notify listeners
                categoriesCache = null;
                try {
                    window.dispatchEvent(new Event('practice-categories-changed'));
                } catch (_) {}
                return data;
            } else {
                throw new Error(data.error || 'Failed to create category');
            }
        } catch (error) {
            console.error('Failed to create category:', error);
            throw error;
        }
    }

    /**
     * Update an existing category
     * @param {number} categoryId Category ID
     * @param {Object} updates Category updates
     * @returns {Promise<Object>} Result data
     */
    async function updatePracticeCategory(categoryId, updates) {
        try {
            const response = await fetch('/NewFolder/api/categories.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    id: categoryId,
                    ...updates
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Clear cache to force refresh and notify listeners
                categoriesCache = null;
                try {
                    window.dispatchEvent(new Event('practice-categories-changed'));
                } catch (_) {}
                return data;
            } else {
                throw new Error(data.error || 'Failed to update category');
            }
        } catch (error) {
            console.error('Failed to update category:', error);
            throw error;
        }
    }

    /**
     * Delete a category (soft delete)
     * @param {number} categoryId Category ID
     * @returns {Promise<Object>} Result data
     */
    async function deletePracticeCategory(categoryId) {
        try {
            const response = await fetch('/NewFolder/api/categories.php', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    id: categoryId
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Clear cache to force refresh and notify listeners
                categoriesCache = null;
                try {
                    window.dispatchEvent(new Event('practice-categories-changed'));
                } catch (_) {}
                return data;
            } else {
                throw new Error(data.error || 'Failed to delete category');
            }
        } catch (error) {
            console.error('Failed to delete category:', error);
            throw error;
        }
    }

    /**
     * Toggle favorite status for a category
     * @param {number} categoryId Category ID
     * @returns {Promise<Object>} Result data
     */
    async function toggleCategoryFavorite(categoryId) {
        try {
            const response = await fetch('/NewFolder/api/categories.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'toggle_favorite',
                    category_id: categoryId
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Clear cache to force refresh and notify listeners
                categoriesCache = null;
                try {
                    window.dispatchEvent(new Event('practice-categories-changed'));
                } catch (_) {}
                return data;
            } else {
                throw new Error(data.error || 'Failed to toggle favorite');
            }
        } catch (error) {
            console.error('Failed to toggle favorite:', error);
            throw error;
        }
    }

    /**
     * Clear categories cache
     */
    function clearCategoriesCache() {
        categoriesCache = null;
        cacheTimestamp = 0;
        try {
            window.dispatchEvent(new Event('practice-categories-changed'));
        } catch (_) {}
    }

    /**
     * Ensure category select options (updated for async)
     * @param {HTMLElement} select Select element
     * @param {Array} categories Array of category names
     * @param {string} current Current selected value
     */
    function ensureOptions(select, categories, current) {
        if (!select) return;

        // Reset options
        while (select.firstChild) select.removeChild(select.firstChild);

        const optPlaceholder = document.createElement('option');
        optPlaceholder.value = '';
        optPlaceholder.textContent = 'Select a category...';
        select.appendChild(optPlaceholder);

        const seen = new Set();
        const ordered = [];
        const pushIfNew = (name) => {
            const t = (name || '').trim();
            if (!t) return;
            const k = t.toLowerCase();
            if (k === 'all') return;
            if (seen.has(k)) return;
            seen.add(k);
            ordered.push(t);
        };
        const hasUncat =
            Array.isArray(categories) &&
            categories.some((c) => String(c).trim().toLowerCase() === 'uncategorized');
        if (!hasUncat) pushIfNew('Uncategorized');
        (Array.isArray(categories) ? categories : []).forEach(pushIfNew);
        ordered.forEach((name) => {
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

    /**
     * Get active practice category name from DOM
     * @returns {string} Active category name
     */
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

    /**
     * Initialize category selects (async version)
     */
    async function initCategorySelects() {
        try {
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
        } catch (error) {
            console.error('Failed to initialize category selects:', error);
        }
    }

    // Export functions to global scope
    window.PracticeCategories = {
        readPracticeCategories,
        createPracticeCategory,
        updatePracticeCategory,
        deletePracticeCategory,
        toggleCategoryFavorite,
        clearCategoriesCache,
        initCategorySelects,
        ensureOptions,
        getActivePracticeCategoryName,
        version: '1.0.0'
    };

    console.log('PracticeCategories object created:', window.PracticeCategories);

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initCategorySelects());
    } else {
        initCategorySelects();
    }

    // Set up event listeners
    try {
        // Refresh categories when the create/edit modal opens
        const modalEl = document.getElementById('practiceSetModalV2');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', () => initCategorySelects());
        }

        // Listen for custom events from other parts of the app
        window.addEventListener('practice-categories-changed', () => initCategorySelects());
    } catch (_) {}
})();
