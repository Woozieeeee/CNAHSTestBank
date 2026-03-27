/**
 * Modern Notification System for Navbar
 * Handles real-time notifications with backend integration
 */

class NavbarNotifications {
    constructor() {
        this.notifications = [];
        this.unreadCount = 0;
        this.refreshInterval = null;
        this.API_URL = '/NewFolder/student/backend/api/notifications.php';
        this.updateInterval = 120000; // 2 minutes (reduced from 30s to prevent network spam)
        this.maxRetries = 3;
        this.retryCount = 0;
        this.isLoading = false;
    }

    init() {
        console.log('Initializing navbar notifications...');
        this.bindEvents();
        this.loadNotifications();
        this.startAutoRefresh();
        this.monitorNetworkStatus();
    }

    monitorNetworkStatus() {
        window.addEventListener('online', () => {
            console.log('Network restored, resuming notifications');
            this.retryCount = 0;
            this.startAutoRefresh();
            this.loadNotifications();
        });

        window.addEventListener('offline', () => {
            console.log('Network lost, pausing notifications');
            this.destroy();
        });
    }

    checkNetworkStatus() {
        if (!navigator.onLine) {
            console.warn('No internet connection');
            return false;
        }
        return true;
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
    }

    toggleDropdown() {
        const dropdown = document.getElementById('notificationDropdown');
        if (dropdown) {
            dropdown.classList.toggle('show');
            console.log('Dropdown toggled');
        }
    }

    async loadNotifications() {
        // Prevent concurrent requests
        if (this.isLoading) {
            console.log('Already loading notifications, skipping...');
            return;
        }

        // Stop if max retries reached
        if (this.retryCount >= this.maxRetries) {
            console.warn('Max retries reached, stopping auto-refresh');
            this.destroy();
            return;
        }

        // Check network status
        if (!this.checkNetworkStatus()) {
            return;
        }

        this.isLoading = true;

        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 10000); // 10s timeout

            const response = await fetch(this.API_URL, {
                signal: controller.signal,
                headers: {
                    'Cache-Control': 'no-cache'
                }
            });

            clearTimeout(timeoutId);

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.notifications = data.notifications.map((notification) => ({
                    id: notification.id,
                    user: notification.author,
                    message: notification.title,
                    fullMessage: notification.title,
                    time: this.getTimeAgo(notification.created_at),
                    category: notification.category,
                    avatar: this.getAvatarUrl(notification.author),
                    isRead: false,
                    isUrgent: notification.is_urgent
                }));

                this.unreadCount = data.unread_count;
                this.updateBadge();
                this.renderNotifications();

                console.log(`Loaded ${this.notifications.length} notifications`);
            } else {
                console.error('Failed to load notifications:', data.message);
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
            .map(
                (notification) => `
            <div class="notification-item ${!notification.isRead ? 'unread' : ''}" data-id="${notification.id}">
                <div class="notification-avatar">
                    <img src="${notification.avatar}" alt="${notification.user}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="notification-avatar-fallback" style="display:none;">${notification.user.charAt(0).toUpperCase()}</div>
                </div>
                <div class="notification-body">
                    <div class="notification-user">${notification.user}</div>
                    <div class="notification-message">${notification.message}</div>
                    <div class="notification-time">
                        <span>${notification.time}</span>
                        <span class="notification-category ${notification.category}">${notification.category}</span>
                    </div>
                </div>
                ${notification.isUrgent ? '<div class="urgent-indicator"></div>' : ''}
            </div>
        `
            )
            .join('');

        content.innerHTML = html;

        // Add click handlers for individual notifications
        content.querySelectorAll('.notification-item').forEach((item) => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const id = parseInt(item.dataset.id);
                console.log('Notification clicked, ID:', id);
                this.showNotificationModal(id);
            });
        });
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

        if (modalBody) {
            modalBody.innerHTML = `
                <div class="d-flex align-items-start mb-3">
                    <img src="${notification.avatar}" alt="${notification.user}" class="rounded-circle me-3" width="50" height="50" onerror="this.style.display='none';">
                    <div>
                        <h6 class="mb-1">${notification.user}</h6>
                        <small class="text-muted">${notification.time} • ${notification.category}</small>
                    </div>
                </div>
                <div class="notification-full-message">
                    <p>${notification.fullMessage}</p>
                </div>
            `;
            console.log('Modal body updated');
        }

        if (markAsReadBtn) {
            markAsReadBtn.onclick = () => {
                this.markAsRead(id);
                const modalInstance = bootstrap.Modal.getInstance(modal);
                if (modalInstance) {
                    modalInstance.hide();
                } else {
                    modal.style.display = 'none';
                    document.body.classList.remove('modal-open');
                    const backdrop = document.querySelector('.modal-backdrop');
                    if (backdrop) backdrop.remove();
                }
            };
        }

        // Close dropdown first
        const dropdown = document.getElementById('notificationDropdown');
        if (dropdown) {
            dropdown.classList.remove('show');
        }

        // Show modal
        try {
            const modalInstance = new bootstrap.Modal(modal);
            modalInstance.show();
            console.log('Modal shown');
        } catch (error) {
            console.error('Error showing modal:', error);
        }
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

    updateBadge() {
        const badge = document.getElementById('notificationBadge');

        if (badge) {
            badge.textContent = this.unreadCount;
            badge.style.display = this.unreadCount > 0 ? 'flex' : 'none';
        }

        // Update tab badge
        const tabBadge = document.querySelector('.notification-tab.active .tab-badge');
        if (tabBadge) {
            tabBadge.textContent = this.unreadCount;
        }

        // Update bell animation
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
        // Generate consistent avatar based on name
        const hash = authorName.split('').reduce((a, b) => {
            a = (a << 5) - a + b.charCodeAt(0);
            return a & a;
        }, 0);
        const avatarId = (Math.abs(hash) % 70) + 1;
        return `https://i.pravatar.cc/40?img=${avatarId}`;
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
            if (this.checkNetworkStatus()) {
                this.loadNotifications();
            }
        }, this.updateInterval);

        console.log(`Auto-refresh started (every ${this.updateInterval / 1000}s)`);
    }

    destroy() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.navbarNotifications = new NavbarNotifications();
    window.navbarNotifications.init();
});
