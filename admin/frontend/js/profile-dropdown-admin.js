/**
 * Admin Profile Dropdown
 * Modern, feature-rich profile menu with stats and interactions for admin portal
 * Based on faculty profile dropdown but adapted for admin functionality
 */

(function() {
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
    
    console.log('[AdminProfileDropdown] Admin profile dropdown initialized');

    /**
     * Initialize Profile Dropdown
     */
    function initProfileDropdown() {
        console.log('[AdminProfileDropdown] ========== INITIALIZATION START ==========');
        console.log('[AdminProfileDropdown] Timestamp:', new Date().toISOString());
        
        const profileButton = document.getElementById('profileButton');
        const profileDropdown = document.getElementById('profileDropdown');

        console.log('[AdminProfileDropdown] profileButton:', profileButton ? 'FOUND' : 'NOT FOUND');
        console.log('[AdminProfileDropdown] profileDropdown:', profileDropdown ? 'FOUND' : 'NOT FOUND');

        if (!profileButton || !profileDropdown) {
            console.error('[AdminProfileDropdown] ❌ Required elements not found - ABORTING');
            return;
        }

        // Check for stat elements
        const statElements = document.querySelectorAll('.profile-stat');
        console.log('[AdminProfileDropdown] Found', statElements.length, 'stat elements');
        
        statElements.forEach((el, i) => {
            const dataStat = el.getAttribute('data-stat');
            console.log(`[AdminProfileDropdown] Stat ${i}: data-stat="${dataStat}"`);
        });

        // Setup event listeners
        setupEventListeners(profileButton, profileDropdown);
        
        // Load initial stats
        loadAdminStats();
        
        // Start stats refresh timer
        startStatsRefreshTimer();
        
        console.log('[AdminProfileDropdown] ✅ Profile dropdown initialization complete');
    }

    /**
     * Setup Event Listeners
     */
    function setupEventListeners(profileButton, profileDropdown) {
        // Profile button click
        profileButton.addEventListener('click', function(e) {
            e.stopPropagation();
            console.log('[AdminProfileDropdown] Profile button clicked');
            toggleDropdown(profileDropdown);
        });

        // Close dropdown when clicking outside
        if (CONFIG.closeOnOutsideClick) {
            document.addEventListener('click', function(e) {
                if (!profileDropdown.contains(e.target) && !profileButton.contains(e.target)) {
                    if (profileDropdown.classList.contains('show')) {
                        console.log('[AdminProfileDropdown] Closing dropdown (outside click)');
                        closeDropdown(profileDropdown);
                    }
                }
            });
        }

        // Close dropdown on Escape key
        if (CONFIG.closeOnEscape) {
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && profileDropdown.classList.contains('show')) {
                    console.log('[AdminProfileDropdown] Closing dropdown (Escape key)');
                    closeDropdown(profileDropdown);
                }
            });
        }

        // Stat click handlers
        setupStatClickHandlers();
        
        // Menu item click handlers
        setupMenuItemHandlers();
        
        // Footer button handlers
        setupFooterButtonHandlers();
    }

    /**
     * Toggle Dropdown
     */
    function toggleDropdown(dropdown) {
        if (dropdown.classList.contains('show')) {
            closeDropdown(dropdown);
        } else {
            openDropdown(dropdown);
        }
    }

    /**
     * Open Dropdown
     */
    function openDropdown(dropdown) {
        console.log('[AdminProfileDropdown] Opening dropdown');
        
        // Add show class
        dropdown.classList.add('show');
        
        // Update ARIA
        const profileButton = document.getElementById('profileButton');
        if (profileButton) {
            profileButton.setAttribute('aria-expanded', 'true');
            profileButton.classList.add('active');
        }
        
        // Load fresh stats
        loadAdminStats();
        
        // Log admin event
        if (window.AdminSidebarUtils) {
            window.AdminSidebarUtils.logAdminEvent('profile_dropdown_opened', {
                timestamp: new Date().toISOString()
            });
        }
    }

    /**
     * Close Dropdown
     */
    function closeDropdown(dropdown) {
        console.log('[AdminProfileDropdown] Closing dropdown');
        
        // Remove show class
        dropdown.classList.remove('show');
        
        // Update ARIA
        const profileButton = document.getElementById('profileButton');
        if (profileButton) {
            profileButton.setAttribute('aria-expanded', 'false');
            profileButton.classList.remove('active');
        }
    }

    /**
     * Setup Stat Click Handlers
     */
    function setupStatClickHandlers() {
        const statElements = document.querySelectorAll('.profile-stat');
        
        statElements.forEach(stat => {
            stat.addEventListener('click', function(e) {
                e.stopPropagation();
                console.log('[AdminProfileDropdown] Stat clicked:', this.getAttribute('data-stat'));
                
                // Close dropdown
                closeDropdown(document.getElementById('profileDropdown'));
                
                // Log admin event
                if (window.AdminSidebarUtils) {
                    window.AdminSidebarUtils.logAdminEvent('profile_stat_clicked', {
                        stat: this.getAttribute('data-stat'),
                        timestamp: new Date().toISOString()
                    });
                }
            });
        });
    }

    /**
     * Setup Menu Item Handlers
     */
    function setupMenuItemHandlers() {
        const menuItems = document.querySelectorAll('.profile-menu-item');
        
        menuItems.forEach(item => {
            // Add keyboard navigation
            item.setAttribute('tabindex', '0');
            item.setAttribute('role', 'menuitem');

            // Handle keyboard events
            item.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });

            // Handle click
            item.addEventListener('click', function(e) {
                console.log('[AdminProfileDropdown] Menu item clicked:', this.textContent.trim());
                
                // Close dropdown
                closeDropdown(document.getElementById('profileDropdown'));
                
                // Log admin event
                if (window.AdminSidebarUtils) {
                    window.AdminSidebarUtils.logAdminEvent('profile_menu_item_clicked', {
                        title: this.querySelector('.profile-menu-title')?.textContent || 'Unknown',
                        timestamp: new Date().toISOString()
                    });
                }
            });

            // Add hover effects
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(4px)';
            });

            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
            });
        });
    }

    /**
     * Setup Footer Button Handlers
     */
    function setupFooterButtonHandlers() {
        const footerButtons = document.querySelectorAll('.profile-footer-btn');
        
        footerButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation();
                console.log('[AdminProfileDropdown] Footer button clicked:', this.getAttribute('data-action'));
                
                // Close dropdown
                closeDropdown(document.getElementById('profileDropdown'));
                
                // Log admin event
                if (window.AdminSidebarUtils) {
                    window.AdminSidebarUtils.logAdminEvent('profile_footer_button_clicked', {
                        action: this.getAttribute('data-action'),
                        timestamp: new Date().toISOString()
                    });
                }
            });
        });
    }

    /**
     * Load Admin Stats
     */
    function loadAdminStats() {
        const now = Date.now();
        const shouldRefresh = !statsCache || (now - statsLastFetch) > CONFIG.statsRefreshInterval;
        
        if (shouldRefresh) {
            console.log('[AdminProfileDropdown] Loading fresh admin stats');
            fetchAdminStats();
        } else {
            console.log('[AdminProfileDropdown] Using cached admin stats');
            updateStatsDisplay(statsCache);
        }
    }

    /**
     * Fetch Admin Stats from API
     */
    function fetchAdminStats() {
        console.log('[AdminProfileDropdown] Fetching admin stats from API');
        
        // Show loading state
        showStatsLoading();
        
        // Fetch real stats from API
        fetchAdminStatsFromApi()
            .then(stats => {
                statsCache = stats;
                statsLastFetch = Date.now();
                updateStatsDisplay(stats);
                console.log('[AdminProfileDropdown] Admin stats loaded:', stats);
            })
            .catch(error => {
                console.warn('[AdminProfileDropdown] Failed to load stats:', error);
                // Fallback to cached or default values
                const fallbackStats = statsCache || { users: 0, exams: 0, violations: 0 };
                updateStatsDisplay(fallbackStats);
            });
    }

    /**
     * Show Stats Loading State
     */
    function showStatsLoading() {
        const statElements = document.querySelectorAll('.profile-stat-value');
        statElements.forEach(el => {
            el.textContent = '--';
            el.classList.add('loading');
        });
    }

    /**
     * Update Stats Display
     */
    function updateStatsDisplay(stats) {
        const statElements = document.querySelectorAll('.profile-stat-value');
        
        statElements.forEach(el => {
            el.classList.remove('loading');
            const statType = el.closest('.profile-stat').getAttribute('data-stat');
            
            if (stats[statType] !== undefined) {
                el.textContent = stats[statType];
                
                // Add animation
                el.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    el.style.transform = 'scale(1)';
                }, 200);
            }
        });
    }

    /**
     * Fetch Admin Stats from API
     */
    function fetchAdminStatsFromApi() {
        console.log('[AdminProfileDropdown] Fetching admin stats from API');
        const url = '/NewFolder/admin/backend/api/dashboard_stats.php';
        return fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(async (response) => {
                const contentType = response.headers.get('content-type') || '';
                if (!response.ok) {
                    if (contentType.includes('application/json')) {
                        const errJson = await response.json().catch(() => null);
                        throw new Error(errJson && errJson.message ? errJson.message : `HTTP ${response.status}`);
                    }
                    const text = await response.text();
                    if (text.trim().startsWith('<!DOCTYPE')) {
                        return { success: true, data: { totalUsers: 0, activeExams: 0, todayViolations: 0 } };
                    }
                    throw new Error(`HTTP ${response.status}`);
                }
                if (contentType.includes('application/json')) {
                    return response.json();
                }
                const text = await response.text();
                if (text.trim().startsWith('<!DOCTYPE')) {
                    return { success: true, data: { totalUsers: 0, activeExams: 0, todayViolations: 0 } };
                }
                throw new Error('Unexpected content type');
            })
            .then((data) => {
                if (data && data.success) {
                    return {
                        users: (data.data && data.data.totalUsers) || 0,
                        exams: (data.data && data.data.activeExams) || 0,
                        violations: (data.data && data.data.todayViolations) || 0,
                        sections: (data.data && data.data.sectionsCount) || 0,
                        subjects: (data.data && data.data.subjectsCount) || 0
                    };
                }
                return { users: 0, exams: 0, violations: 0 };
            })
            .catch((error) => {
                console.warn('[AdminProfileDropdown] Error fetching stats:', error);
                const sessionStats = sessionStorage.getItem('adminDropdownStats');
                if (sessionStats) {
                    try { return JSON.parse(sessionStats); } catch {}
                }
                return { users: 0, exams: 0, violations: 0 };
            });
    }

    /**
     * Start Stats Refresh Timer
     */
    function startStatsRefreshTimer() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
        }
        
        refreshTimer = setInterval(() => {
            console.log('[AdminProfileDropdown] Auto-refreshing admin stats');
            fetchAdminStatsFromApi()
                .then(stats => {
                    statsCache = stats;
                    statsLastFetch = Date.now();
                    updateStatsDisplay(stats);
                    // Store in session for fallback
                    sessionStorage.setItem('adminDropdownStats', JSON.stringify(stats));
                })
                .catch(error => {
                    console.warn('[AdminProfileDropdown] Auto-refresh failed:', error);
                });
        }, CONFIG.statsRefreshInterval);
    }

    /**
     * Public API
     */
    window.AdminProfileDropdown = {
        open: function() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                openDropdown(dropdown);
            }
        },
        close: function() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                closeDropdown(dropdown);
            }
        },
        toggle: function() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                toggleDropdown(dropdown);
            }
        },
        refreshStats: function() {
            fetchAdminStatsFromApi();
        },
        destroy: function() {
            if (refreshTimer) {
                clearInterval(refreshTimer);
                refreshTimer = null;
            }
            console.log('[AdminProfileDropdown] Admin profile dropdown destroyed');
        }
    };

    // Compatibility alias for legacy handlers
    window.ProfileDropdown = window.AdminProfileDropdown;

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfileDropdown);
    } else {
        initProfileDropdown();
    }

    // Cleanup on page unload
    window.addEventListener('beforeunload', function() {
        if (window.AdminProfileDropdown) {
            window.AdminProfileDropdown.destroy();
        }
    });

})();
