/**
 * sidebar-common.js
 * Common functionality for sidebar, notifications, and profile dropdown
 * Used across all admin panel pages
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize sidebar toggle functionality
    initSidebarToggle();

    // Initialize notification dropdown
    initNotifications();

    // Initialize profile dropdown
    initProfileDropdown();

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
                if (collapsed) {
                    mainContent.style.marginLeft = '70px';
                    mainContent.style.width = 'calc(100% - 70px)';
                } else {
                    mainContent.style.marginLeft = '250px';
                    mainContent.style.width = 'calc(100% - 250px)';
                }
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
 * Initialize notification dropdown functionality
 */
function initNotifications() {
    const notificationButton = document.querySelector('.notification-button');
    const notificationDropdown = document.querySelector('.notification-dropdown');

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
}

/**
 * Initialize profile dropdown functionality
 * NOTE: Disabled - now handled by profile-dropdown.js
 */
function initProfileDropdown() {
    // Profile dropdown is now handled by the enhanced profile-dropdown.js
    // This function is kept for backward compatibility but does nothing
    console.log('[SidebarCommon] Profile dropdown handled by profile-dropdown.js');
}
