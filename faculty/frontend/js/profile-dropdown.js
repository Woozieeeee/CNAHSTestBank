/**
 * Faculty Profile Dropdown
 * Modern, feature-rich profile menu with stats and interactions
 */

(function () {
    'use strict';

    // Configuration
    const CONFIG = {
        statsRefreshInterval: 30000, // 30 seconds
        animationDuration: 200,
        closeOnOutsideClick: true,
        closeOnEscape: true
    };

    // State
    let statsCache = null;
    let statsLastFetch = 0;
    let refreshTimer = null;

    console.log('[ProfileDropdown] Faculty profile dropdown initialized');

    /**
     * Initialize Profile Dropdown
     */
    function initProfileDropdown() {
        console.log('[ProfileDropdown] ========== INITIALIZATION START ==========');
        console.log('[ProfileDropdown] Timestamp:', new Date().toISOString());

        const profileButton = document.getElementById('profileButton');
        const profileDropdown = document.getElementById('profileDropdown');

        console.log('[ProfileDropdown] profileButton:', profileButton ? 'FOUND' : 'NOT FOUND');
        console.log('[ProfileDropdown] profileDropdown:', profileDropdown ? 'FOUND' : 'NOT FOUND');

        if (!profileButton || !profileDropdown) {
            console.error('[ProfileDropdown] ❌ Required elements not found - ABORTING');
            return;
        }

        // Check for stat elements
        const statElements = document.querySelectorAll('.profile-stat');
        console.log('[ProfileDropdown] Found', statElements.length, 'stat elements');

        statElements.forEach((el, i) => {
            const dataStat = el.getAttribute('data-stat');
            console.log(`[ProfileDropdown] Stat ${i}: data-stat="${dataStat}"`);
        });

        // Toggle dropdown on button click
        profileButton.addEventListener('click', function (e) {
            e.stopPropagation();
            console.log('[ProfileDropdown] Button clicked - toggling dropdown');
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
        console.log('[ProfileDropdown] Calling loadQuickStats()...');

        // Check URL params for initial section
        const urlParams = new URLSearchParams(window.location.search);
        let sectionId = null;
        if (typeof currentSectionId !== 'undefined') {
             sectionId = currentSectionId;
        }
        
        if (urlParams.has('section_id')) sectionId = urlParams.get('section_id');
        else if (urlParams.has('course_id')) sectionId = urlParams.get('course_id');

        if (sectionId) {
            console.log('[ProfileDropdown] Initial section from URL/Global:', sectionId);
        }

        loadQuickStats(sectionId);

        // Setup refresh timer
        console.log('[ProfileDropdown] Starting stats refresh timer...');
        startStatsRefresh();

        // Setup menu items
        setupMenuItems();

        // Setup footer buttons
        setupFooterButtons();

        console.log('[ProfileDropdown] ✅ Initialized successfully');
        console.log('[ProfileDropdown] ========== INITIALIZATION COMPLETE ==========');
    }

    /**
     * Toggle Dropdown
     */
    function toggleDropdown() {
        const profileButton = document.getElementById('profileButton');
        const profileDropdown = document.getElementById('profileDropdown');
        const profileArrow = profileButton.querySelector('.profile-arrow i');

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
        const profileButton = document.getElementById('profileButton');
        const profileDropdown = document.getElementById('profileDropdown');
        const profileArrow = profileButton.querySelector('.profile-arrow i');

        profileDropdown.classList.add('show');
        profileButton.classList.add('active');

        // Force rotation via JS as a fallback
        if (profileArrow) {
            profileArrow.style.transform = 'rotate(180deg)';
        }

        // Refresh stats when opening
        loadQuickStats();

        // Emit event
        document.dispatchEvent(new CustomEvent('profileDropdownOpened'));
    }

    /**
     * Close Dropdown
     */
    function closeDropdown() {
        const profileButton = document.getElementById('profileButton');
        const profileDropdown = document.getElementById('profileDropdown');
        const profileArrow = profileButton.querySelector('.profile-arrow i');

        profileDropdown.classList.remove('show');
        profileButton.classList.remove('active');

        // Reset rotation via JS as a fallback
        if (profileArrow) {
            profileArrow.style.transform = '';
        }

        // Emit event
        document.dispatchEvent(new CustomEvent('profileDropdownClosed'));
    }

    /**
     * Load Quick Stats
     */
    async function loadQuickStats() {
        console.log('[ProfileDropdown] ========== LOADING QUICK STATS ==========');
        const now = Date.now();

        // Use cache if recent
        if (statsCache && now - statsLastFetch < CONFIG.statsRefreshInterval) {
            console.log('[ProfileDropdown] Using cached stats:', statsCache);
            updateStatsUI(statsCache);
            return;
        }

        try {
            // Show loading state
            setStatsLoading(true);
            console.log('[ProfileDropdown] Loading state set to TRUE');

            // Fetch stats from API (use same endpoint as dashboard)
            const cacheBuster = new Date().getTime();
            const apiUrl = `/NewFolder/faculty/backend/api/faculty_stats.php?_=${cacheBuster}`;
            console.log('[ProfileDropdown] Fetching from:', apiUrl);

            const response = await fetch(apiUrl, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    Pragma: 'no-cache'
                },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            console.log('[ProfileDropdown] Response status:', response.status);
            console.log('[ProfileDropdown] Response ok:', response.ok);

            if (!response.ok) {
                const errorText = await response.text();
                console.error('[ProfileDropdown] Error response body:', errorText);
                throw new Error(`HTTP ${response.status}: ${errorText}`);
            }

            const data = await response.json();

            console.log('[ProfileDropdown] ========== API RESPONSE ==========');
            console.log('[ProfileDropdown] Full response:', JSON.stringify(data, null, 2));
            console.log('[ProfileDropdown] Success:', data.success);
            console.log('[ProfileDropdown] Stats:', data.stats);

            if (data.success) {
                console.log('[ProfileDropdown] ✅ Stats received successfully');
                console.log('[ProfileDropdown] - total_students:', data.stats.total_students);
                console.log('[ProfileDropdown] - active_exams:', data.stats.active_exams);
                console.log(
                    '[ProfileDropdown] - pending_violations:',
                    data.stats.pending_violations
                );

                statsCache = data.stats;
                statsLastFetch = now;
                updateStatsUI(data.stats);
            } else {
                console.error('[ProfileDropdown] ❌ API returned success=false');
                console.error('[ProfileDropdown] Message:', data.message);
                throw new Error(data.message || 'Failed to load stats');
            }
        } catch (error) {
            console.error('[ProfileDropdown] ========== ERROR ==========');
            console.error('[ProfileDropdown] Error type:', error.name);
            console.error('[ProfileDropdown] Error message:', error.message);
            console.error('[ProfileDropdown] Error stack:', error.stack);

            // Show fallback data with zeros
            console.log('[ProfileDropdown] Using fallback data (zeros)');
            updateStatsUI({
                total_students: 0,
                active_exams: 0,
                pending_violations: 0
            });
        } finally {
            setStatsLoading(false);
            console.log('[ProfileDropdown] Loading state set to FALSE');
            console.log('[ProfileDropdown] ========== END LOADING ==========');
        }
    }

    /**
     * Update Stats UI
     */
    function updateStatsUI(stats) {
        // Find elements
        const studentsValue = document.querySelector('[data-stat="students"] .profile-stat-value');
        const examsValue = document.querySelector('[data-stat="exams"] .profile-stat-value');
        const violationsValue = document.querySelector(
            '[data-stat="violations"] .profile-stat-value'
        );

        // Update Students
        if (studentsValue) {
            const value =
                stats.total_students !== null && stats.total_students !== undefined
                    ? stats.total_students
                    : 0;
            studentsValue.textContent = value;
        }

        // Update Exams
        if (examsValue) {
            const value =
                stats.active_exams !== null && stats.active_exams !== undefined
                    ? stats.active_exams
                    : 0;
            examsValue.textContent = value;
        }

        // Update Violations
        if (violationsValue) {
            const value =
                stats.pending_violations !== null && stats.pending_violations !== undefined
                    ? stats.pending_violations
                    : 0;
            violationsValue.textContent = value;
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
            const profileDropdown = document.getElementById('profileDropdown');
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

            // Handle hover animation
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(4px)';
            });
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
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
                window.location.href = '/NewFolder/faculty/frontend/views/settings.php';
            });
        }

        if (helpBtn) {
            helpBtn.addEventListener('click', function () {
                window.location.href = '/NewFolder/faculty/frontend/views/help.php';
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
            background: rgba(25, 135, 84, 0.3);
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
        initProfileDropdown();
    }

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
