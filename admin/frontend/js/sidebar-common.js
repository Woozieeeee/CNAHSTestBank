/**
 * sidebar-common.js
 * Common functionality for admin sidebar, notifications, and profile dropdown
 * Used across all admin panel pages
 * Adapted from faculty version for admin-specific navigation and features
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize sidebar toggle functionality
    initSidebarToggle();

    // Initialize notification dropdown
    initNotifications();

    // Initialize global shortcuts (e.g., Escape to close overlays)
    if (typeof initGlobalShortcuts === 'function') {
        try {
            initGlobalShortcuts();
        } catch (e) {
            console.warn('initGlobalShortcuts failed:', e);
        }
    }
});

/**
 * Initialize sidebar toggle functionality
 * Handles collapsing/expanding the sidebar and saving state to localStorage
 * Adapted for admin theme and navigation structure
 */
function initSidebarToggle() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggles = document.querySelectorAll('.sidebar-toggle');

    // Helpers
    const isDesktop = () => window.innerWidth >= 992; // match CSS breakpoint

    // Determine initial state
    const stored = localStorage.getItem('sidebarCollapsed');
    const hasStored = stored === 'true' || stored === 'false';
    // Page-specific default via data attribute on <body>
    // Use: <body data-sidebar-default="collapsed"> or "expanded"
    const pageDefault = (document.body && document.body.getAttribute('data-sidebar-default') || '').toLowerCase();
    // If page sets a default, force it on initial load for this page only; otherwise use stored/viewport logic
    let collapsed = (pageDefault === 'collapsed')
        ? true
        : (pageDefault === 'expanded')
            ? false
            // On first visit (no stored preference), start collapsed on mobile for better content focus
            : (hasStored ? stored === 'true' : !isDesktop());

    // Apply layout depending on viewport and state
    function applyLayoutForState() {
        if (!sidebar) return;
        // Toggle class
        sidebar.classList.toggle('collapsed', collapsed);
        document.body.classList.toggle('sidebar-collapsed', collapsed);
        // Apply inline layout only on desktop; let CSS handle mobile
        if (mainContent) {
            if (isDesktop()) {
                // Allow CSS to control width; only adjust margin to create visual offset
                mainContent.style.marginLeft = collapsed ? '70px' : '250px';
                mainContent.style.width = '';
            } else {
                // Clear inline styles on mobile to avoid forcing widths
                mainContent.style.marginLeft = '';
                mainContent.style.width = '';
            }
        }
    }
    // Initial apply
    applyLayoutForState();

    // Keep aria-expanded in sync for accessibility across breakpoints
    // Unified behavior: expanded = sidebar is NOT collapsed (same on mobile and desktop)
    function updateToggleAriaExpanded() {
        const expanded = !(sidebar && sidebar.classList.contains('collapsed'));
        if (sidebarToggles && sidebarToggles.length) {
            sidebarToggles.forEach((btn) => btn.setAttribute('aria-expanded', expanded ? 'true' : 'false'));
        }
    }

    // Toggle focus behavior: identical on all breakpoints (focusable; no mobile-only tabindex)
    function updateToggleTabIndexForViewport() {
        if (sidebarToggles && sidebarToggles.length) {
            sidebarToggles.forEach((btn) => {
                btn.removeAttribute('tabindex');
            });
        }
    }
    // Apply once on load
    updateToggleTabIndexForViewport();
    updateToggleAriaExpanded();

    // Toggle sidebar on click (supports multiple toggle buttons: navbar + sidebar)
    if (sidebarToggles && sidebarToggles.length) {
        sidebarToggles.forEach(function (btn) {
            btn.addEventListener('click', function () {
                // Unified behavior on ALL breakpoints: collapse/expand with persisted state
                collapsed = !collapsed;
                applyLayoutForState();
                localStorage.setItem('sidebarCollapsed', collapsed ? 'true' : 'false');
                updateToggleAriaExpanded();
            });
        });
    }

    // Overlay no-op: mobile mirrors desktop; overlay is hidden

    // Close mobile sidebar after navigating via a menu link
    // Menu item click: no special mobile handling required

    // Esc key: no mobile-only sidebar behavior

    // Handle viewport changes (focus + ARIA only)
    window.addEventListener('resize', function () {
        updateToggleTabIndexForViewport();
        applyLayoutForState();
        updateToggleAriaExpanded();
    });
}

/**
 * Admin-specific utility functions
 * Enhanced utilities for admin portal functionality
 */
// Ensure single global instance without block scoping issues
window.AdminSidebarUtils = window.AdminSidebarUtils || {
    /**
     * Get current admin role from session/data attributes
     */
    getAdminRole: function() {
        return document.body.getAttribute('data-user-role') || 'admin';
    },
    
    /**
     * Check if current user is super admin
     */
    isSuperAdmin: function() {
        return this.getAdminRole() === 'super_admin';
    },
    
    /**
     * Navigate to admin page with proper error handling
     */
    navigateToAdminPage: function(page) {
        try {
            const baseUrl = '/NewFolder/admin/frontend/views/';
            window.location.href = baseUrl + page;
        } catch (error) {
            console.error('[AdminSidebarCommon] Navigation error:', error);
        }
    },
    
    /**
     * Log admin-specific events for analytics/debugging
     */
    logAdminEvent: function(eventType, data) {
        try {
            console.log(`[AdminEvent] ${eventType}:`, data);
            // Could be extended to send to server for analytics
        } catch (error) {
            console.error('[AdminSidebarCommon] Event logging error:', error);
        }
    }
};

/**
 * Initialize notification dropdown functionality
 * Enhanced for admin portal with admin-specific notification handling
 */
function initNotifications() {
    const notificationButton = document.querySelector('.notification-button');
    const notificationDropdown = document.querySelector('.notification-dropdown');
    
    // Get user ID from body attribute (added for dashboard integration)
    const userId = document.body.dataset.userId;

    if (notificationButton && notificationDropdown) {
        // Toggle notification dropdown
        notificationButton.addEventListener('click', function (e) {
            e.stopPropagation();
            notificationDropdown.classList.toggle('show');

            // Mark notifications as read when opened
            if (notificationDropdown.classList.contains('show')) {
                const notificationCount = document.querySelector('.notification-count');
                if (notificationCount) {
                    notificationCount.style.display = 'none';
                }
                
                // Admin-specific: fetch admin notifications
                if (typeof fetchAdminNotifications === 'function') {
                    fetchAdminNotifications();
                }
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function (e) {
            if (
                !notificationButton.contains(e.target) &&
                !notificationDropdown.contains(e.target)
            ) {
                notificationDropdown.classList.remove('show');
            }
        });
    }
    
    return userId;
}

/**
 * Initialize profile dropdown functionality
 * Enhanced for admin portal with admin-specific profile options
 * Now delegates to AdminProfileDropdown for enhanced functionality
 */
function initProfileDropdown() {
    // Check if AdminProfileDropdown is available
    if (window.AdminProfileDropdown) {
        console.log('[AdminSidebarCommon] Using AdminProfileDropdown for enhanced functionality');
        // AdminProfileDropdown will handle all the functionality
        return;
    }
    
    // Fallback to basic functionality if AdminProfileDropdown is not available
    console.log('[AdminSidebarCommon] AdminProfileDropdown not found, using basic functionality');
    
    const profileButton = document.getElementById('profileButton');
    const profileDropdown = document.getElementById('profileDropdown');

    if (!profileButton || !profileDropdown) {
        console.warn('[AdminSidebarCommon] Profile dropdown elements not found');
        return;
    }

    // Toggle profile dropdown
    profileButton.addEventListener('click', function (e) {
        e.stopPropagation();
        
        // Check if dropdown is currently visible
        const isCurrentlyVisible = profileDropdown.style.display === 'block' || 
                                   profileDropdown.classList.contains('show');
        
        if (isCurrentlyVisible) {
            // Hide dropdown
            profileDropdown.style.display = 'none';
            profileDropdown.classList.remove('show');
            profileButton.setAttribute('aria-expanded', 'false');
            profileButton.classList.remove('active');
        } else {
            // Show dropdown
            profileDropdown.style.display = 'block';
            profileDropdown.classList.add('show');
            profileButton.setAttribute('aria-expanded', 'true');
            profileButton.classList.add('active');
            
            // Log admin-specific event
            AdminSidebarUtils.logAdminEvent('profile_dropdown_opened', {
                timestamp: new Date().toISOString()
            });
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function (e) {
        if (
            !profileButton.contains(e.target) &&
            !profileDropdown.contains(e.target) &&
            (profileDropdown.style.display === 'block' || profileDropdown.classList.contains('show'))
        ) {
            profileDropdown.style.display = 'none';
            profileDropdown.classList.remove('show');
            profileButton.setAttribute('aria-expanded', 'false');
            profileButton.classList.remove('active');
        }
    });

    // Handle dropdown menu item clicks
    const dropdownItems = profileDropdown.querySelectorAll('.dropdown-item');
    dropdownItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Don't prevent default for navigation links
            if (this.href && this.href !== '#') {
                return;
            }
            
            // Close dropdown after clicking non-navigation items
            profileDropdown.style.display = 'none';
            profileDropdown.classList.remove('show');
            profileButton.setAttribute('aria-expanded', 'false');
            profileButton.classList.remove('active');
        });
    });

    // Initialize with dropdown hidden
    profileDropdown.style.display = 'none';
    profileButton.setAttribute('aria-expanded', 'false');
    profileButton.classList.remove('active');
    profileButton.style.cursor = 'pointer';
    
    console.log('[AdminSidebarCommon] Profile dropdown initialized successfully');
}

/**
 * Fetch admin-specific notifications
 * Enhanced notification system for admin portal
 */
function fetchAdminNotifications() {
    // Admin-specific notification fetching
    if (typeof fetchAdminNotificationsEnhanced === 'function') {
        // Use enhanced version if available
        fetchAdminNotificationsEnhanced();
    } else {
        // Fallback to basic notification fetching
        console.log('[AdminSidebarCommon] Fetching admin notifications...');
        
        // Simulate admin notification fetching
        setTimeout(() => {
            console.log('[AdminSidebarCommon] Admin notifications loaded');
        }, 500);
    }
}

/**
 * Admin-specific global shortcuts
 * Enhanced keyboard navigation for admin portal
 */
function initGlobalShortcuts() {
    // Enhanced keyboard shortcuts for admin portal
    document.addEventListener('keydown', function(e) {
        // Alt + D: Navigate to dashboard
        if (e.altKey && e.key === 'd') {
            e.preventDefault();
            window.location.href = '/NewFolder/admin/frontend/views/dashboard.php';
        }
        
        // Alt + U: Navigate to user management
        if (e.altKey && e.key === 'u') {
            e.preventDefault();
            window.location.href = '/NewFolder/admin/frontend/views/user_management.php';
        }
        
        // Alt + E: Navigate to exam management (if admin)
        if (e.altKey && e.key === 'e') {
            e.preventDefault();
            const userRole = document.body.getAttribute('data-user-role') || 'admin';
            if (userRole === 'admin') {
                window.location.href = '/NewFolder/admin/frontend/views/exam_management.php';
            }
        }
        
        // Escape: Close any open dropdowns
        if (e.key === 'Escape') {
            const openDropdowns = document.querySelectorAll('.notification-dropdown.show, .profile-dropdown.show');
            openDropdowns.forEach(dropdown => {
                dropdown.classList.remove('show');
            });
        }
    });
    
    console.log('[AdminSidebarCommon] Global shortcuts initialized');
}

// AdminSidebarUtils is already declared earlier in the file (around line 130)
// No need to redeclare it here - just continue with the next functionality

/**
 * Enhanced notification system for admin portal
 * Provides real-time notification updates for admin-specific events
 */
function initAdminNotificationSystem() {
    console.log('[AdminSidebarCommon] Initializing admin notification system...');
    
    // Check for notification API availability
    if (typeof NotificationSystem !== 'undefined') {
        console.log('[AdminSidebarCommon] Using existing NotificationSystem');
        return;
    }
    
    // Create basic notification system
    window.NotificationSystem = {
        notifications: [],
        
        addNotification: function(notification) {
            this.notifications.push(notification);
            this.updateNotificationUI();
        },
        
        updateNotificationUI: function() {
            const notificationCount = document.querySelector('.notification-count');
            if (notificationCount) {
                notificationCount.textContent = this.notifications.length;
                notificationCount.style.display = this.notifications.length > 0 ? 'block' : 'none';
            }
        },
        
        clearNotifications: function() {
            this.notifications = [];
            this.updateNotificationUI();
        }
    };
    
    console.log('[AdminSidebarCommon] Admin notification system initialized');
}

// Initialize enhanced notification system when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    try { initAdminNotificationSystem(); } catch (e) { console.warn('[AdminSidebarCommon] initAdminNotificationSystem failed', e); }
});

// Admin-specific error handling
window.addEventListener('error', function(e) {
    var msg = 'Unknown error';
    try {
        if (e) {
            if (e.message && typeof e.message === 'string') { 
                msg = e.message; 
            } else if (e.error && e.error.message && typeof e.error.message === 'string') { 
                msg = e.error.message; 
            }
        }
    } catch (err) {
        // ignore error parsing errors
    }
    
    try { 
        console.error('[AdminSidebarCommon] Global error:', msg); 
    } catch (err) {
        // ignore console errors
    }
});

// Performance monitoring for admin portal
(function(){
    if (typeof PerformanceObserver === 'undefined') return;
    try {
        const perfObserver = new PerformanceObserver(function(list){
            const entries = list.getEntries();
            for (var i=0; i<entries.length; i++) {
                var entry = entries[i];
                if (entry && entry.name && (entry.name.indexOf('sidebar')!==-1 || entry.name.indexOf('navigation')!==-1)) {
                    console.log('[AdminSidebarCommon] Performance:', entry.name, entry.duration);
                }
            }
        });
        perfObserver.observe({ entryTypes: ['measure', 'navigation'] });
    } catch (e) {
        console.warn('[AdminSidebarCommon] Performance monitoring not available');
    }
})();

try { console.log('[AdminSidebarCommon] Admin sidebar-common.js loaded successfully'); } catch(_) {}
