/**
 * Faculty Notification System - Remastered
 * Pure JS implementation for maximum reliability
 */
(function () {
    'use strict';

    // --- Configuration ---
    const CONFIG = {
        API_URL: '/NewFolder/faculty/backend/api/notifications.php',
        MARK_READ_URL: '/NewFolder/faculty/backend/api/notifications.php',
        POLL_INTERVAL: 30000 // 30 seconds
    };

    // --- Utilities ---
    const Utils = {
        timeAgo(dateStr) {
            if (!dateStr) return '';
            const date = new Date(dateStr);
            const seconds = Math.floor((new Date() - date) / 1000);

            let interval = seconds / 31536000;
            if (interval > 1) return Math.floor(interval) + ' years ago';
            interval = seconds / 2592000;
            if (interval > 1) return Math.floor(interval) + ' months ago';
            interval = seconds / 86400;
            if (interval > 1) return Math.floor(interval) + ' days ago';
            interval = seconds / 3600;
            if (interval > 1) return Math.floor(interval) + ' hours ago';
            interval = seconds / 60;
            if (interval > 1) return Math.floor(interval) + ' minutes ago';
            return 'just now';
        },

        escapeHtml(text) {
            if (!text) return '';
            return text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    };

    class NotificationSystem {
        constructor() {
            this.notifications = [];
            this.unreadCount = 0;
            this.filter = 'all'; // all, saved, mention
            this.initialized = false;
            this.isMenuOpen = false;

            // Elements
            this.btn = document.getElementById('notificationBtn');
            this.menu = document.getElementById('notificationDropdownMenu');
            this.badge = document.getElementById('notificationCount');
            this.listContainer = document.getElementById('notificationList');
            this.loadingState = document.getElementById('notificationLoading');
            this.emptyState = document.getElementById('notificationEmpty');
            this.errorState = document.getElementById('notificationError');
            this.markAllBtn = document.getElementById('markAllReadBtn');

            // Bind methods
            this.toggleMenu = this.toggleMenu.bind(this);
            this.closeMenu = this.closeMenu.bind(this);
            this.handleDocumentClick = this.handleDocumentClick.bind(this);

            this.init();
        }

        init() {
            if (this.initialized) return;
            this.initialized = true;

            // Event Listeners
            if (this.btn) {
                this.btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.toggleMenu();
                });
            }

            document.addEventListener('click', this.handleDocumentClick);

            // Mark all read
            if (this.markAllBtn) {
                this.markAllBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.markAllRead();
                });
            }

            // Filters
            const filters = document.querySelectorAll('.filter-btn');
            filters.forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.setFilter(btn.dataset.filter);

                    // Update active state
                    filters.forEach((b) => {
                        b.classList.remove('bg-primary', 'text-white');
                        b.classList.add('bg-light', 'text-secondary');
                        // Reset nested badges style
                        const count = b.querySelector('span');
                        if (count) {
                            count.classList.remove('bg-white', 'text-secondary');
                            count.classList.add('bg-secondary', 'text-white');
                        }
                    });

                    btn.classList.remove('bg-light', 'text-secondary');
                    btn.classList.add('bg-primary', 'text-white');

                    const activeCount = btn.querySelector('span');
                    if (activeCount) {
                        activeCount.classList.remove('bg-secondary', 'text-white');
                        activeCount.classList.add('bg-white', 'text-secondary');
                    }
                });
            });

            // Initial Fetch
            this.fetchNotifications();

            // Polling
            setInterval(() => this.fetchNotifications(true), CONFIG.POLL_INTERVAL);
        }

        handleDocumentClick(e) {
            // Use state-based check for reliability
            if (this.isMenuOpen && this.menu) {
                if (!this.menu.contains(e.target) && !this.btn.contains(e.target)) {
                    this.closeMenu();
                }
            }
        }

        toggleMenu() {
            if (!this.menu) return;

            // Sync state with DOM just in case (self-correction)
            const isDomVisible =
                this.menu.classList.contains('show') || this.menu.style.display === 'block';
            if (isDomVisible !== this.isMenuOpen) {
                this.isMenuOpen = isDomVisible;
            }

            if (this.isMenuOpen) {
                this.closeMenu();
            } else {
                this.openMenu();
            }
        }

        openMenu() {
            if (this.menu) {
                this.menu.classList.add('show');
                this.menu.style.display = 'block'; // Force display
                if (this.btn) this.btn.setAttribute('aria-expanded', 'true');
                this.isMenuOpen = true;
            }
        }

        closeMenu() {
            if (this.menu) {
                this.menu.classList.remove('show');
                this.menu.style.display = 'none'; // Force hide
                if (this.btn) this.btn.setAttribute('aria-expanded', 'false');
                this.isMenuOpen = false;
            }
        }

        setFilter(filter) {
            this.filter = filter;
            this.render();
        }

        async fetchNotifications(silent = false) {
            if (!silent && this.notifications.length === 0) {
                this.showState('loading');
            }

            try {
                const response = await fetch(CONFIG.API_URL);
                const data = await response.json();

                // Debug log
                console.log('Notification Data:', data);

                if (data.success) {
                    this.notifications = data.notifications || [];
                    this.unreadCount = data.unread_count || 0;
                    this.updateBadge();
                    this.render();

                    if (this.notifications.length === 0) {
                        this.showState('empty');
                    }
                } else {
                    if (!silent) this.showState('error');
                }
            } catch (e) {
                console.error('Notification fetch failed', e);
                if (!silent) this.showState('error');
            }
        }

        updateBadge() {
            if (!this.badge) return;
            if (this.unreadCount > 0) {
                this.badge.textContent = this.unreadCount > 99 ? '99+' : this.unreadCount;
                this.badge.style.display = 'block';
            } else {
                this.badge.style.display = 'none';
            }

            // Update "View All" count
            const viewAllCount = document.getElementById('viewAllCount');
            if (viewAllCount) {
                viewAllCount.textContent = this.notifications.length;
            }
        }

        render() {
            if (!this.listContainer) return;

            let items = this.notifications;

            // Only show unread notifications (Strictly exclude 1 or '1' or true)
            // This ensures we show everything else (0, '0', null, undefined)
            items = items.filter((n) => n.is_read != 1 && n.is_read !== '1' && n.is_read !== true);

            // Apply filter
            if (this.filter === 'saved') {
                items = items.filter((n) => n.is_starred == 1);
            } else if (this.filter === 'mention') {
                items = items.filter((n) => n.type && n.type.includes('mention'));
            }

            // Sync the "View all" count with what we are actually showing
            const viewAllCount = document.getElementById('viewAllCount');
            if (viewAllCount) {
                viewAllCount.textContent = items.length;
            }

            this.listContainer.innerHTML = '';

            if (items.length === 0) {
                this.showState('empty');
                return;
            }

            // Ensure we show the list if we have items
            this.showState('list');

            // Debug first item to ensure we see why it's showing
            if (items.length > 0) {
                console.log('Rendering item 1 is_read:', items[0].is_read);
            }

            items.forEach((notif) => {
                const el = this.createNotificationElement(notif);
                this.listContainer.appendChild(el);
            });
        }

        createNotificationElement(notif) {
            const div = document.createElement('a');
            div.className = `list-group-item list-group-item-action p-3 border-bottom ${notif.is_read == 0 ? 'bg-light' : ''}`;
            div.href = '#';
            div.onclick = (e) => {
                e.preventDefault();
                this.handleNotificationClick(notif);
            };

            // Determine Icon
            let iconClass = 'fa-bell';
            let iconBg = 'bg-primary-subtle text-primary';

            const lowerType = (notif.type || '').toLowerCase();
            const lowerCat = (notif.category || '').toLowerCase();

            if (lowerType.includes('violation') || lowerCat.includes('violation')) {
                iconClass = 'fa-exclamation-triangle';
                iconBg = 'bg-danger-subtle text-danger';
            } else if (lowerType.includes('exam') || lowerCat.includes('exam')) {
                iconClass = 'fa-file-alt';
                iconBg = 'bg-info-subtle text-info';
            } else if (lowerType.includes('security')) {
                iconClass = 'fa-shield-alt';
                iconBg = 'bg-warning-subtle text-warning';
            }

            const time = Utils.timeAgo(notif.created_at);
            const title = Utils.escapeHtml(notif.title);
            const message = Utils.escapeHtml(notif.message);

            div.innerHTML = `
                <div class="d-flex align-items-start gap-3">
                    <div class="notification-icon rounded-circle p-2 d-flex align-items-center justify-content-center ${iconBg}" style="width: 36px; height: 36px; flex-shrink: 0;">
                        <i class="fas ${iconClass}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="mb-0 small fw-bold text-dark">${title}</h6>
                            <small class="text-muted" style="font-size: 0.75rem">${time}</small>
                        </div>
                        <p class="mb-1 text-secondary small" style="line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">${message}</p>
                    </div>
                    ${notif.is_read == 0 ? '<span class="position-absolute top-50 end-0 translate-middle-y me-2 p-1 bg-primary border border-light rounded-circle"></span>' : ''}
                </div>
            `;
            return div;
        }

        async handleNotificationClick(notif) {
            // Mark as read immediately
            if (notif.is_read == 0) {
                this.markAsRead(notif.id);
            }

            // Determine link
            let link = notif.link;
            const lowerMsg = (notif.message || '').toLowerCase();
            const lowerTitle = (notif.title || '').toLowerCase();

            if (!link || link === '#') {
                if (lowerMsg.includes('violation') || lowerTitle.includes('violation')) {
                    link = '/NewFolder/faculty/frontend/views/violation_reports.php';
                } else if (lowerMsg.includes('exam') || lowerTitle.includes('exam')) {
                    link = '/NewFolder/faculty/frontend/views/exams.php';
                }
            }

            // Populate Modal
            const modalTitle = document.getElementById('notifDetailTitle');
            const modalMessage = document.getElementById('notifDetailMessage');
            const modalTime = document.getElementById('notifDetailTime');
            const modalBadge = document.getElementById('notifDetailBadge');
            const modalAvatar = document.getElementById('notifDetailAvatar');
            const modalLink = document.getElementById('notifDetailLink');
            const modalMeta = document.getElementById('notifDetailMeta');

            if (modalTitle) modalTitle.textContent = notif.title;
            if (modalMessage) modalMessage.textContent = notif.message;
            if (modalTime) modalTime.textContent = Utils.timeAgo(notif.created_at);

            if (modalBadge) {
                // Determine category/badge style
                let badgeClass = 'bg-secondary';
                let badgeText = notif.category || 'Notification';

                const cat = (notif.category || '').toLowerCase();
                if (cat === 'announcement') badgeClass = 'bg-primary';
                else if (cat === 'alert' || cat === 'violation') badgeClass = 'bg-danger';
                else if (cat === 'assignment') badgeClass = 'bg-warning text-dark';
                else if (cat === 'grade') badgeClass = 'bg-success';

                modalBadge.className = `badge rounded-pill px-3 py-2 ${badgeClass}`;
                modalBadge.textContent = badgeText;
            }

            if (modalMeta) {
                modalMeta.textContent = notif.user || 'System';
            }

            if (modalAvatar) {
                modalAvatar.src =
                    notif.avatar ||
                    'https://ui-avatars.com/api/?name=' +
                        encodeURIComponent(notif.user || 'S') +
                        '&background=random';
            }

            if (modalLink) {
                if (link && link !== '#') {
                    modalLink.href = link;
                    modalLink.style.display = 'inline-block';
                } else {
                    modalLink.style.display = 'none';
                }
            }

            // Show Modal
            try {
                const modalEl = document.getElementById('notificationDetailModal');
                if (modalEl) {
                    // Try Bootstrap 5
                    if (window.bootstrap) {
                        const modal = bootstrap.Modal.getOrCreateInstance
                            ? bootstrap.Modal.getOrCreateInstance(modalEl)
                            : new bootstrap.Modal(modalEl);
                        modal.show();
                        this.closeMenu();
                        return; // Success
                    }

                    // Try jQuery (Bootstrap 4 or legacy)
                    if (window.jQuery && window.jQuery(modalEl).modal) {
                        window.jQuery(modalEl).modal('show');
                        this.closeMenu();
                        return; // Success
                    }
                }

                // If we get here, no modal library worked
                console.warn(
                    'Notification Modal: No compatible modal library found (Bootstrap/jQuery)'
                );
                if (link && link !== '#') window.location.href = link;
            } catch (e) {
                console.error('Failed to open modal', e);
                // Fallback only on critical failure
                if (link && link !== '#') window.location.href = link;
            }
        }

        async markAsRead(id) {
            try {
                await fetch(CONFIG.MARK_READ_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'mark_read', id: id })
                });
                // Update local state
                const n = this.notifications.find((i) => i.id == id);
                if (n) n.is_read = 1;
                this.unreadCount = Math.max(0, this.unreadCount - 1);
                this.updateBadge();
                this.render(); // Re-render to remove unread style
            } catch (e) {
                console.error('Mark read failed', e);
            }
        }

        async markAllRead() {
            try {
                await fetch(CONFIG.MARK_READ_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'mark_all_read' })
                });
                this.notifications.forEach((n) => (n.is_read = 1));
                this.unreadCount = 0;
                this.updateBadge();
                this.render();
            } catch (e) {
                console.error('Mark all read failed', e);
            }
        }

        showState(state) {
            // Hide all first
            if (this.loadingState) this.loadingState.style.display = 'none';
            if (this.emptyState) this.emptyState.style.display = 'none';
            if (this.errorState) this.errorState.style.display = 'none';
            if (this.listContainer) this.listContainer.style.display = 'none';

            if (state === 'loading' && this.loadingState) this.loadingState.style.display = 'block';
            else if (state === 'empty' && this.emptyState) this.emptyState.style.display = 'block';
            else if (state === 'error' && this.errorState) this.errorState.style.display = 'block';
            else if (state === 'list' && this.listContainer)
                this.listContainer.style.display = 'block';
        }
    }

    // Initialize
    const initSystem = () => {
        if (!window.FacultyNotifications) {
            window.FacultyNotifications = new NotificationSystem();
            console.log('Faculty Notification System Initialized');
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSystem);
    } else {
        initSystem();
    }
})();
