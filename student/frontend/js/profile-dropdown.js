/**
 * Enhanced Profile Dropdown
 * Modern, feature-rich profile menu with stats and interactions
 */

(function () {
    'use strict';

    // Configuration
    const CONFIG = {
        statsRefreshInterval: 5000, // 5 seconds (reduced for testing)
        animationDuration: 200,
        closeOnOutsideClick: true,
        closeOnEscape: true
    };

    // State - Clear cache on page load
    let statsCache = null;
    let statsLastFetch = 0;
    let refreshTimer = null;

    // Force clear cache on load
    console.log('[ProfileDropdown] Cache cleared on page load');

    /**
     * Initialize Profile Dropdown
     */
    function initProfileDropdown() {
        const profileButton = document.querySelector('.profile-button');
        const profileDropdown = document.querySelector('.profile-dropdown');

        if (!profileButton || !profileDropdown) {
            console.warn('[ProfileDropdown] Required elements not found');
            return;
        }

        // Toggle dropdown on button click
        profileButton.addEventListener('click', function (e) {
            e.stopPropagation();
            toggleDropdown();
        });

        // Close on outside click
        if (CONFIG.closeOnOutsideClick) {
            document.addEventListener('click', function (e) {
                if (!profileDropdown.contains(e.target) && !profileButton.contains(e.target)) {
                    closeDropdown();
                }
            });
        }

        // Close on escape key
        if (CONFIG.closeOnEscape) {
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && profileDropdown.classList.contains('show')) {
                    closeDropdown();
                    profileButton.focus();
                }
            });
        }

        // Prevent dropdown from closing when clicking inside
        profileDropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        // Initialize stats
        loadQuickStats();

        // Setup refresh timer
        startStatsRefresh();

        // Setup menu item interactions
        setupMenuItems();

        // Setup footer buttons
        setupFooterButtons();

        console.log('[ProfileDropdown] Initialized successfully');
    }

    /**
     * Toggle Dropdown
     */
    function toggleDropdown() {
        const profileButton = document.querySelector('.profile-button');
        const profileDropdown = document.querySelector('.profile-dropdown');
        const profileArrow = profileButton.querySelector('.profile-arrow');

        const isOpen = profileDropdown.classList.contains('show');

        if (isOpen) {
            closeDropdown();
        } else {
            openDropdown();
        }
    }

    /**
     * Open Dropdown
     */
    function openDropdown() {
        const profileButton = document.querySelector('.profile-button');
        const profileDropdown = document.querySelector('.profile-dropdown');
        const profileArrow = profileButton.querySelector('.profile-arrow');

        profileDropdown.classList.add('show');
        profileButton.classList.add('active');

        // Refresh stats when opening
        loadQuickStats();

        // Emit event
        document.dispatchEvent(new CustomEvent('profileDropdownOpened'));
    }

    /**
     * Close Dropdown
     */
    function closeDropdown() {
        const profileButton = document.querySelector('.profile-button');
        const profileDropdown = document.querySelector('.profile-dropdown');
        const profileArrow = profileButton.querySelector('.profile-arrow');

        profileDropdown.classList.remove('show');
        profileButton.classList.remove('active');

        // Emit event
        document.dispatchEvent(new CustomEvent('profileDropdownClosed'));
    }

    /**
     * Load Quick Stats
     */
    async function loadQuickStats() {
        const now = Date.now();

        // Use cache if recent
        if (statsCache && now - statsLastFetch < CONFIG.statsRefreshInterval) {
            updateStatsUI(statsCache);
            return;
        }

        try {
            // Show loading state
            setStatsLoading(true);

            // Fetch stats from API (with cache busting)
            const cacheBuster = new Date().getTime();
            const response = await fetch(
                `/NewFolder/student/backend/api/profile_stats_new.php?_=${cacheBuster}`,
                {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'Cache-Control': 'no-cache, no-store, must-revalidate',
                        Pragma: 'no-cache'
                    },
                    credentials: 'same-origin',
                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            console.log('[ProfileDropdown] API Response:', data);

            if (data.success) {
                console.log('[ProfileDropdown] Stats received:', data.stats);
                statsCache = data.stats;
                statsLastFetch = now;
                updateStatsUI(data.stats);
            } else {
                throw new Error(data.message || 'Failed to load stats');
            }
        } catch (error) {
            console.error('[ProfileDropdown] Error loading stats:', error);
            // Show fallback data
            updateStatsUI({
                active_exams: '--',
                completed_exams: '--',
                average_grade: '--'
            });
        } finally {
            setStatsLoading(false);
        }
    }

    /**
     * Update Stats UI
     */
    function updateStatsUI(stats) {
        console.log('[ProfileDropdown] Updating UI with stats:', stats);

        // Map backend keys to DOM elements
        // Backend: active_exams, completed_exams, average_grade
        // Frontend data-stat: active_exams, completed_exams, average_grade

        const elements = {
            active_exams: document.querySelector('[data-stat="active_exams"] .profile-stat-value'),
            completed_exams: document.querySelector(
                '[data-stat="completed_exams"] .profile-stat-value'
            ),
            average_grade: document.querySelector(
                '[data-stat="average_grade"] .profile-stat-value'
            ),
            email: document.querySelector('.profile-header-email')
        };

        console.log('[ProfileDropdown] DOM elements found:', {
            active_exams: !!elements.active_exams,
            completed_exams: !!elements.completed_exams,
            average_grade: !!elements.average_grade
        });

        // Helper to safely set text
        const setText = (el, value) => {
            if (el) el.textContent = value !== null && value !== undefined ? value : '--';
        };

        setText(elements.active_exams, stats.active_exams);
        setText(elements.completed_exams, stats.completed_exams);
        setText(elements.average_grade, stats.average_grade);

        // Update email if provided
        if (elements.email && stats.email) {
            elements.email.textContent = stats.email;
        }
    }

    /**
     * Set Stats Loading State
     */
    function setStatsLoading(loading) {
        const stats = document.querySelectorAll('.profile-stat');
        stats.forEach((stat) => {
            if (loading) {
                stat.classList.add('loading');
            } else {
                stat.classList.remove('loading');
            }
        });
    }

    /**
     * Start Stats Refresh Timer
     */
    function startStatsRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
        }

        refreshTimer = setInterval(() => {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (profileDropdown && profileDropdown.classList.contains('show')) {
                loadQuickStats();
            }
        }, CONFIG.statsRefreshInterval);
    }

    /**
     * Setup Menu Items
     */
    function setupMenuItems() {
        const menuItems = document.querySelectorAll('.profile-menu-item');

        menuItems.forEach((item) => {
            // Add keyboard navigation
            item.setAttribute('tabindex', '0');
            item.setAttribute('role', 'menuitem');

            // Handle keyboard events
            item.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });

            // Add ripple effect on click
            item.addEventListener('click', function (e) {
                createRipple(e, this);
            });
        });
    }

    /**
     * Setup Footer Buttons
     */
    function setupFooterButtons() {
        const settingsBtn = document.querySelector('[data-action="settings"]');
        const helpBtn = document.querySelector('[data-action="help"]');

        if (settingsBtn) {
            settingsBtn.addEventListener('click', function () {
                window.location.href = '/NewFolder/student/frontend/views/settings.php';
            });
        }

        if (helpBtn) {
            helpBtn.addEventListener('click', function () {
                window.location.href = '/NewFolder/student/frontend/views/help.php';
            });
        }
    }

    /**
     * Create Ripple Effect
     */
    function createRipple(event, element) {
        const ripple = document.createElement('span');
        const rect = element.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = event.clientX - rect.left - size / 2;
        const y = event.clientY - rect.top - size / 2;

        ripple.style.cssText = `
            position: absolute;
            width: ${size}px;
            height: ${size}px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.3);
            left: ${x}px;
            top: ${y}px;
            pointer-events: none;
            transform: scale(0);
            animation: ripple 0.6s ease-out;
        `;

        element.style.position = 'relative';
        element.style.overflow = 'hidden';
        element.appendChild(ripple);

        setTimeout(() => {
            ripple.remove();
        }, 600);
    }

    /**
     * Handle Stat Click
     */
    function handleStatClick(statType) {
        closeDropdown();

        switch (statType) {
            case 'gpa':
                window.location.href = '/NewFolder/student/frontend/views/my_progress.php';
                break;
            case 'exams':
                window.location.href = '/NewFolder/student/frontend/views/exams.php';
                break;
            case 'violations':
                window.location.href = '/NewFolder/student/frontend/views/violation_history.php';
                break;
        }
    }

    /**
     * Public API
     */
    window.ProfileDropdown = {
        open: openDropdown,
        close: closeDropdown,
        toggle: toggleDropdown,
        refreshStats: loadQuickStats
    };

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfileDropdown);
    } else {
        // Delay slightly to ensure elements are present
        setTimeout(initProfileDropdown, 100);
    }

    // Export global for debugging
    window.debugProfileStats = function() {
        console.log('Manually triggering stats load...');
        loadQuickStats();
    };

    // Cleanup on page unload
    window.addEventListener('beforeunload', function () {
        if (refreshTimer) {
            clearInterval(refreshTimer);
        }
    });
})();

// Add ripple animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
