/**
 * Modern Notification System for Navbar
 * Handles real-time notifications with backend integration
 */

// Prevent duplicate class declarations
if (typeof window.NavbarNotifications !== 'undefined') {
    console.warn('NavbarNotifications already loaded, skipping redeclaration');
} else {
    class NavbarNotifications {
        constructor() {
            this.notifications = [];
            this.unreadCount = 0;
            this.refreshInterval = null;
            this.API_URL = '/NewFolder/student/backend/api/notifications.php';
            this.updateInterval = 30000;
            // Bootstrap modal singleton instance + listener flag
            this._modalInstance = null;
            this._modalHiddenHandlerBound = false;
        }

        init() {
            console.log('Initializing navbar notifications...');

            // Clear any existing content first
            const content = document.getElementById('notificationContent');
            if (content) {
                content.innerHTML =
                    '<div class="notification-loading"><p>Loading notifications...</p></div>';
            }

            // Make sure modal is a direct child of <body> (prevents z-index/stacking issues)
            this.ensureModalInBody();
            // Sanitize any stale state from previous sessions
            this.sanitizeModalState();

            this.bindEvents();
            this.loadNotifications();
            this.startAutoRefresh();

            // Global guards to avoid stale overlays blocking clicks between navigations
            window.addEventListener('pageshow', () => this.sanitizeModalState());
            window.addEventListener('focus', () => this.sanitizeModalState());
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') this.sanitizeModalState();
            });
            window.addEventListener('beforeunload', () => this.sanitizeModalState());
        }

        bindEvents() {
            const bell = document.getElementById('notificationBell');
            const dropdown = document.getElementById('notificationDropdown');

            if (!bell || !dropdown) {
                console.error('Notification elements not found');
                return;
            }

            // Bell click handler
            bell.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleDropdown();
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!dropdown.contains(e.target) && !bell.contains(e.target)) {
                    dropdown.classList.remove('show');
                }
            });

            // Tab functionality
            this.initTabs();

            // Modal close button handlers
            this.initModalHandlers();
        }

        toggleDropdown() {
            const dropdown = document.getElementById('notificationDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
                console.log('Dropdown toggled');
            }
        }

        async loadNotifications() {
            try {
                console.log('Loading notifications from backend...');
                console.log('API URL:', this.API_URL);

                const response = await fetch(this.API_URL, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                console.log('API Response:', data);

                if (data.success) {
                    this.notifications = data.notifications.map((notification) => ({
                        id: notification.id,
                        user: notification.author || 'System',
                        message: notification.title,
                        fullMessage: notification.message || notification.title,
                        link: notification.link || null,
                        time: this.getTimeAgo(notification.created_at),
                        category: notification.category || 'general',
                        avatar: notification.author_avatar
                            ? notification.author_avatar.startsWith('http')
                                ? notification.author_avatar
                                : `/NewFolder/uploads/profile_pictures/${notification.author_avatar}`
                            : this.getAvatarUrl(notification.author || 'System'),
                        isRead: false,
                        isUrgent: notification.is_urgent || false,
                        isStarred: notification.is_starred == 1
                    }));

                    this.unreadCount = data.unread_count;
                    console.log('Unread count:', this.unreadCount);
                    console.log('Notifications:', this.notifications);

                    this.updateBadge();
                    this.renderNotifications();

                    console.log(`Loaded ${this.notifications.length} notifications`);
                } else {
                    console.error('Failed to load notifications:', data.message || data.error);
                    this.showError('Failed to load notifications');
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
                this.showError('Unable to connect to notification service');
            }
        }

        renderNotifications() {
            const content = document.getElementById('notificationContent');
            if (!content) return;

            if (this.notifications.length === 0) {
                content.innerHTML = `
                <div class="notification-empty">
                    <i class="fas fa-bell-slash"></i>
                    <p>No new notifications</p>
                </div>
            `;
                return;
            }

            const html = this.notifications
                .map((notification) => {
                    const initials = this.getInitials(notification.user);
                    return `
            <div class="notification-item ${!notification.isRead ? 'unread' : ''}" data-id="${notification.id}">
                <div class="notification-avatar">
                    <img src="${notification.avatar}" alt="${notification.user}" 
                         class="rounded-circle" width="40" height="40"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                         style="${!notification.avatar ? 'display:none;' : ''}"
                    >
                    <div class="notification-avatar-fallback rounded-circle bg-success text-white d-flex align-items-center justify-content-center" 
                         style="width: 40px; height: 40px; font-weight: bold; font-size: 14px; ${!notification.avatar ? 'display:flex;' : 'display:none;'}"
                    >
                        ${initials}
                    </div>
                </div>
                <div class="notification-body">
                    <div class="notification-user">${notification.user}</div>
                    <div class="notification-message">${notification.message}</div>
                    <div class="notification-time d-flex align-items-center">
                        <span>${notification.time}</span>
                        <span class="notification-category ${notification.category} ms-2">${notification.category}</span>
                        <button class="btn btn-link p-0 ms-auto text-warning star-btn" style="text-decoration: none; z-index: 5;" title="${notification.isStarred ? 'Unsave' : 'Save'}">
                            <i class="${notification.isStarred ? 'fas' : 'far'} fa-star"></i>
                        </button>
                    </div>
                </div>
                ${notification.isUrgent ? '<div class="urgent-indicator"></div>' : ''}
            </div>
        `;
                })
                .join('');

            content.innerHTML = html;

            // Add click handlers for individual notifications
            content.querySelectorAll('.notification-item').forEach((item) => {
                const id = parseInt(item.dataset.id);

                // Star handler
                const starBtn = item.querySelector('.star-btn');
                if (starBtn) {
                    starBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        console.log('Star clicked for ID:', id);
                        this.toggleStar(id);
                    });
                }

                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Notification clicked, ID:', id);
                    this.showNotificationModal(id);
                });
            });
        }

        getInitials(name) {
            if (!name) return 'SYS';
            // Handle "Last, First" -> "LF" (or First Last -> FL, we just take first char of first two parts)
            // But if name is "Quizon, Sherwin", split by comma
            if (name.includes(',')) {
                const parts = name.split(',');
                // Part 0 is Last, Part 1 is First
                const last = parts[0].trim();
                const first = parts[1] ? parts[1].trim() : '';
                return (last.charAt(0) + (first ? first.charAt(0) : '')).toUpperCase();
            }
            // Handle "First Last" -> "FL"
            const parts = name.split(' ');
            if (parts.length >= 2) {
                return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
            }
            return name.substring(0, 2).toUpperCase();
        }

        async toggleStar(id) {
            try {
                // Optimistic update
                const notification = this.notifications.find((n) => n.id === id);
                if (notification) {
                    notification.isStarred = !notification.isStarred;
                    this.renderNotifications();
                }

                await fetch(this.API_URL, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, toggle_star: true })
                });

                // Re-fetch to sync
                this.loadNotifications();
            } catch (error) {
                console.error('Error toggling star:', error);
            }
        }

        showNotificationModal(id) {
            console.log('showNotificationModal called with ID:', id);
            const notification = this.notifications.find((n) => n.id === id);
            if (!notification) {
                console.error('Notification not found for ID:', id);
                return;
            }

            console.log('Found notification:', notification);

            const modal = document.getElementById('notificationModal');
            const modalBody = document.getElementById('notificationModalBody');
            const markAsReadBtn = document.getElementById('markAsReadBtn');

            if (!modal) {
                console.error('Modal not found');
                return;
            }

            // Ensure correct placement and clean state before populating
            this.ensureModalInBody();
            this.sanitizeModalState();

            if (modalBody) {
                modalBody.innerHTML = `
                <div class="d-flex align-items-start mb-3">
                    <img src="${notification.avatar}" alt="${notification.user}" class="rounded-circle me-3" width="50" height="50" onerror="this.style.display='none';">
                    <div class="flex-grow-1">
                        <h6 class="mb-1">${notification.user}</h6>
                        <small class="text-muted">${notification.time} • <span class="badge bg-secondary">${notification.category}</span></small>
                    </div>
                </div>
                <div class="notification-full-message">
                    <h6 class="mb-2">${notification.message}</h6>
                    <p class="mb-0">${notification.fullMessage}</p>
                    ${notification.link ? `<a href="${notification.link}" class="btn btn-primary btn-sm mt-3">View</a>` : ''}
                </div>
            `;
                console.log('Modal body updated');
            }

            // Close dropdown first
            const dropdown = document.getElementById('notificationDropdown');
            if (dropdown) {
                dropdown.classList.remove('show');
            }

            // Fresh singleton instance
            const existingModalInstance = bootstrap.Modal.getInstance(modal);
            if (existingModalInstance) {
                try {
                    existingModalInstance.dispose();
                } catch (_) {}
            }
            this._modalInstance = null;

            // Set up mark as read button
            if (markAsReadBtn) {
                // Remove existing event listeners
                const newMarkAsReadBtn = markAsReadBtn.cloneNode(true);
                markAsReadBtn.parentNode.replaceChild(newMarkAsReadBtn, markAsReadBtn);

                newMarkAsReadBtn.addEventListener('click', () => {
                    console.log('Mark as read clicked for ID:', id);
                    this.markAsRead(id);

                    // Close modal
                    const modalInstance = bootstrap.Modal.getInstance(modal);
                    if (modalInstance) {
                        modalInstance.hide();
                    } else {
                        modal.style.display = 'none';
                        document.body.classList.remove('modal-open');
                        const backdrop = document.querySelector('.modal-backdrop');
                        if (backdrop) backdrop.remove();
                    }
                });
            }

            // Show modal using singleton instance
            setTimeout(() => {
                try {
                    const modalInstance = this.getModalInstance();
                    if (modalInstance) {
                        modalInstance.show();
                        console.log('Modal shown successfully');
                    } else {
                        console.error('Failed to get modal instance');
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'System Error',
                                text: 'Cannot open notification details. Please reload the page.'
                            });
                        }
                    }
                } catch (error) {
                    console.error('Error showing modal:', error);
                    // As last resort, sanitize state so UI never gets stuck
                    this.sanitizeModalState();
                }
            }, 50);
        }

        async markAsRead(id) {
            try {
                console.log('Marking notification as read:', id);
                const response = await fetch(this.API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'mark_read',
                        id: id
                    })
                });

                const data = await response.json();

                if (data.success) {
                    // Remove notification from local array
                    this.notifications = this.notifications.filter((n) => n.id !== id);
                    this.unreadCount = Math.max(0, this.unreadCount - 1);
                    this.updateBadge();
                    this.renderNotifications();
                    console.log(`Notification ${id} marked as read`);
                } else {
                    console.error('Failed to mark notification as read:', data.message);
                }
            } catch (error) {
                console.error('Error marking notification as read:', error);
            }
        }

        async markAllAsRead() {
            try {
                console.log('Marking all notifications as read...');
                const response = await fetch(this.API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'mark_all_read'
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.notifications = [];
                    this.unreadCount = 0;
                    this.updateBadge();
                    this.renderNotifications();
                    console.log('All notifications marked as read');

                    // Close dropdown
                    const dropdown = document.getElementById('notificationDropdown');
                    if (dropdown) {
                        dropdown.classList.remove('show');
                    }
                } else {
                    console.error('Failed to mark all notifications as read:', data.message);
                }
            } catch (error) {
                console.error('Error marking all notifications as read:', error);
            }
        }

        async deleteAll() {
            try {
                console.log('Deleting all notifications...');
                const response = await fetch(this.API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ action: 'delete_all' })
                });
                const data = await response.json();
                if (data.success) {
                    this.notifications = [];
                    this.unreadCount = 0;
                    this.updateBadge();
                    this.renderNotifications();
                    const dropdown = document.getElementById('notificationDropdown');
                    if (dropdown) dropdown.classList.remove('show');
                    console.log('All notifications deleted');
                } else {
                    console.error('Failed to delete notifications:', data.message || data.error);
                }
            } catch (error) {
                console.error('Error deleting notifications:', error);
            }
        }

        updateBadge() {
            const badge = document.getElementById('notificationBadge');

            if (badge) {
                const text = this.unreadCount > 99 ? '99+' : String(this.unreadCount);
                badge.textContent = text;
                badge.style.display = this.unreadCount > 0 ? 'flex' : 'none';
            }

            const tabBadge = document.querySelector('.notification-tab.active .tab-badge');
            if (tabBadge) {
                tabBadge.textContent =
                    this.unreadCount > 0
                        ? this.unreadCount > 99
                            ? '99+'
                            : String(this.unreadCount)
                        : '';
            }

            const bell = document.getElementById('notificationBell');
            if (bell) {
                if (this.unreadCount > 0) {
                    bell.classList.add('has-notifications');
                } else {
                    bell.classList.remove('has-notifications');
                }
            }
        }

        initTabs() {
            const tabs = document.querySelectorAll('.notification-tab');
            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    // Remove active class from all tabs
                    tabs.forEach((t) => t.classList.remove('active'));
                    // Add active class to clicked tab
                    tab.classList.add('active');

                    // Update badge
                    this.updateBadge();
                });
            });
        }

        initModalHandlers() {
            const modal = document.getElementById('notificationModal');
            const closeBtn = document.getElementById('modalCloseBtn');
            const cancelBtn = document.getElementById('modalCancelBtn');

            if (!modal) return;

            // Close button handlers
            [closeBtn, cancelBtn].forEach((btn) => {
                if (btn) {
                    btn.addEventListener('click', () => {
                        this.closeModal();
                    });
                }
            });

            // ESC key handler
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal.classList.contains('show')) {
                    this.closeModal();
                }
            });

            // Backdrop click handler
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeModal();
                }
            });
        }

        // Ensure no stale modal/backdrop state remains in DOM
        sanitizeModalState() {
            try {
                const body = document.body;
                // Remove any stray backdrops
                document.querySelectorAll('.modal-backdrop').forEach((el) => el.remove());
                // If modal element is present and should be hidden, reset it
                const modal = document.getElementById('notificationModal');
                if (modal) {
                    modal.classList.remove('show');
                    modal.setAttribute('aria-hidden', 'true');
                    modal.style.display = 'none';
                }
                // Remove modal-open from body if there are no visible modals
                if (!document.querySelector('.modal.show')) {
                    body.classList.remove('modal-open');
                    body.style.removeProperty('padding-right');
                    body.style.removeProperty('overflow');
                }
            } catch (e) {
                console.warn('sanitizeModalState warning:', e);
            }
        }

        // Lazily create/get a singleton Bootstrap Modal instance
        getModalInstance() {
            const modal = document.getElementById('notificationModal');
            if (!modal) return null;
            if (this._modalInstance) return this._modalInstance;
if (!modal) return null;
            if (this._modalInstance) return this._modalInstance;
            
            if (typeof bootstrap === 'undefined') {
                console.error('Bootstrap is not defined. Cannot create modal.');
                return null;
            }

            this._modalInstance = new bootstrap.Modal(modal, {
                backdrop: true,
                keyboard: true,
                focus: true
            });
            this.bindHiddenHandlerOnce();
            return this._modalInstance;
        }

        // Bind hidden handler once for cleanup and resetting singleton
        bindHiddenHandlerOnce() {
            if (this._modalHiddenHandlerBound) return;
            const modal = document.getElementById('notificationModal');
            if (!modal) return;
            modal.addEventListener('hidden.bs.modal', () => {
                // Cleanup any leftover backdrops and body classes
                this.sanitizeModalState();
                // dispose existing instance to avoid stale references
                if (this._modalInstance) {
                    try {
                        this._modalInstance.dispose?.();
                    } catch (_) {}
                }
                this._modalInstance = null;
            });
            this._modalHiddenHandlerBound = true;
        }

        closeModal() {
            const modal = document.getElementById('notificationModal');
            if (!modal) return;

            console.log('Closing modal...');

            // Get/Create singleton modal instance
            const modalInstance = this.getModalInstance();
            if (modalInstance) {
                try {
                    modalInstance.hide();
                } catch (e) {
                    console.warn('hide() error', e);
                }
            }
            // Always sanitize after a tick to ensure Bootstrap finished transitions
            setTimeout(() => this.sanitizeModalState(), 150);

            console.log('Modal closed');
        }

        getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffInSeconds = Math.floor((now - date) / 1000);

            if (diffInSeconds < 60) return 'Just now';
            if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m ago`;
            if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h ago`;
            return `${Math.floor(diffInSeconds / 86400)}d ago`;
        }

        getAvatarUrl(authorName) {
            // Return null to trigger the initials fallback in renderNotifications
            return null;
        }

        showError(message) {
            const content = document.getElementById('notificationContent');
            if (content) {
                content.innerHTML = `
                <div class="notification-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>${message}</p>
                </div>
            `;
            }
        }

        startAutoRefresh() {
            if (this.refreshInterval) {
                clearInterval(this.refreshInterval);
            }

            this.refreshInterval = setInterval(() => {
                this.loadNotifications();
            }, this.updateInterval);
        }

        destroy() {
            if (this.refreshInterval) {
                clearInterval(this.refreshInterval);
                this.refreshInterval = null;
            }
        }

        // Move the modal under <body> to avoid stacking/context issues
        ensureModalInBody() {
            const modal = document.getElementById('notificationModal');
            if (!modal) return;
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        }
    }

    // Clear any existing notification system first
    if (window.navbarNotifications) {
        window.navbarNotifications.destroy();
    }

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', () => {
        // Force clear any hardcoded content
        const content = document.getElementById('notificationContent');
        if (content) {
            content.innerHTML =
                '<div class="notification-loading"><p>Loading notifications...</p></div>';
        }

        const badge = document.getElementById('notificationBadge');
        if (badge) {
            badge.style.display = 'none';
        }

        window.navbarNotifications = new NavbarNotifications();
        window.navbarNotifications.init();
        // Final sanitize pass on load to ensure no stale modal state
        if (typeof window.navbarNotifications.sanitizeModalState === 'function') {
            window.navbarNotifications.sanitizeModalState();
        }
    });

    // Close the guard clause
    window.NavbarNotifications = NavbarNotifications;
}
