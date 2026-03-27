/**
 * Tab Controls for Admin Dashboard
 * Provides consistent tab behavior across all admin pages
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tab switching functionality
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');

    // Function to switch tabs
    function switchToTab(tabId) {
        // Update active tab
        tabs.forEach((tab) => {
            const isActive = tab.getAttribute('data-tab') === tabId;
            tab.classList.toggle('active', isActive);

            // Update accessibility attributes if they exist
            if (tab.getAttribute('role') === 'tab') {
                tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
            }
        });

        // Update content visibility
        tabContents.forEach((content) => {
            const contentId = content.id || content.getAttribute('data-tab-content') || '';
            const isVisible = contentId === tabId || contentId === `${tabId}-tab`;
            content.classList.toggle('active', isVisible);

            if (!content.classList.contains('tab-content')) {
                content.style.display = isVisible ? 'block' : 'none';
            }
        });

        // Update URL hash for direct access without scrolling
        history.replaceState(null, null, `#${tabId}`);
    }

    // Add click events to tabs
    tabs.forEach((tab) => {
        tab.addEventListener('click', function () {
            const tabId = this.getAttribute('data-tab');
            switchToTab(tabId);
        });

        // Add keyboard navigation for accessibility
        tab.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const tabId = this.getAttribute('data-tab');
                switchToTab(tabId);
            }

            // Arrow key navigation
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                const allTabs = Array.from(document.querySelectorAll('.tab'));
                const currentIndex = allTabs.indexOf(this);
                let newIndex;

                if (e.key === 'ArrowRight') {
                    newIndex = currentIndex === allTabs.length - 1 ? 0 : currentIndex + 1;
                } else {
                    newIndex = currentIndex === 0 ? allTabs.length - 1 : currentIndex - 1;
                }

                allTabs[newIndex].focus();
            }
        });
    });

    // Check URL hash on page load
    const hash = window.location.hash.substring(1);
    if (hash) {
        const activeTab = document.querySelector(`.tab[data-tab="${hash}"]`);
        if (activeTab) {
            activeTab.click();
        }
    }

    // Make tabs focusable for accessibility
    tabs.forEach((tab) => {
        if (!tab.hasAttribute('tabindex')) {
            tab.setAttribute('tabindex', '0');
        }
    });
});
