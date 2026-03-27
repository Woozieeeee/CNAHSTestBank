// frontend/js/notification.js

/**
 * Notification System
 * Handles fetching, validation, and display of user notifications.
 * Updated to match Student UI Design.
 */

(() => {
    // --- Configuration ---
    const CONFIG = {
        POLL_INTERVAL: 2000, // 2 seconds (Real-time updates)
        API_URL: '/NewFolder/admin/backend/api/get_navbar_notifications.php',
        MARK_READ_URL: '/NewFolder/admin/backend/api/notifications.php',
        MAX_RETRIES: 3,
        RETRY_DELAY: 2000 // 2 seconds
    };

    // --- Schema Validation (Simplified Zod-like) ---
    const Schema = {
        string: (val) => typeof val === 'string',
        number: (val) => typeof val === 'number',
        boolean: (val) => typeof val === 'boolean',
        optional: (validator) => (val) => val === undefined || val === null || validator(val),

        // Validate a single notification item
        validateNotification: (item) => {
            if (!item || typeof item !== 'object') return false;

            // Required fields
            // ID can be string or number
            const hasId = item.id !== undefined && item.id !== null;

            // Allow message to be string (required)
            const hasMessage = item.message && typeof item.message === 'string';

            return hasId && hasMessage;
        }
    };

    // --- UI State Management ---
    const UI = {
        elements: {
            badge: document.getElementById('notificationCount'),
            viewAllCount: document.getElementById('viewAllCount'),
            list: document.getElementById('notificationList'),
            loading: document.getElementById('notificationLoading'),
            error: document.getElementById('notificationError'),
            empty: document.getElementById('notificationEmpty'),
            statusIcon: document.getElementById('notificationStatusIcon'),
            retryBtn: document.getElementById('notificationRetryBtn'),
            markAllReadBtn: document.getElementById('markAllReadBtn'),
            handler: document.getElementById('notificationHandler'),
            filters: document.getElementById('notificationFilters')
        },

        setState(state) {
            const { list, loading, error, empty } = this.elements;

            // Hide all first
            if (list) list.style.display = 'none';
            if (loading) loading.style.display = 'none';
            if (error) error.style.display = 'none';
            if (empty) empty.style.display = 'none';

            // Show active state
            switch (state) {
                case 'loading':
                    if (loading) loading.style.display = 'block';
                    break;
                case 'error':
                    if (error) error.style.display = 'block';
                    break;
                case 'empty':
                    if (empty) empty.style.display = 'block';
                    break;
                case 'data':
                    if (list) list.style.display = 'block';
                    break;
            }
        },

        updateBadge(count) {
            const { badge, viewAllCount } = this.elements;

            // Update main bell badge
            if (badge) {
                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }

            // Update "View all" count inside dropdown
            if (viewAllCount) {
                viewAllCount.textContent = count > 99 ? '99+' : count;
            }
        },

        updateStatus(status) {
            const { statusIcon } = this.elements;
            if (!statusIcon) return;

            if (status === 'connected') {
                statusIcon.style.display = 'inline-block';
                statusIcon.className = 'fas fa-check-circle text-success ms-2 small';
                statusIcon.title = 'Connected';
            } else if (status === 'error') {
                statusIcon.style.display = 'inline-block';
                statusIcon.className = 'fas fa-exclamation-circle text-danger ms-2 small';
                statusIcon.title = 'Connection Issue';
            } else {
                statusIcon.style.display = 'none';
            }
        },

        updateFilterUI(activeFilter) {
            const { filters } = this.elements;
            if (!filters) return;

            const btns = filters.querySelectorAll('.filter-btn');
            btns.forEach((btn) => {
                const filter = btn.dataset.filter;
                if (filter === activeFilter) {
                    // Active state
                    if (filter === 'all') {
                        btn.classList.remove('bg-light', 'text-secondary', 'border');
                        btn.classList.add('bg-secondary', 'text-white');
                        const count = btn.querySelector('#viewAllCount');
                        if (count) {
                            count.classList.remove('bg-secondary', 'text-white');
                            count.classList.add('bg-white', 'text-secondary');
                        }
                    } else {
                        btn.classList.remove('bg-light', 'text-secondary');
                        btn.classList.add('bg-secondary', 'text-white', 'border-secondary');
                    }
                } else {
                    // Inactive state
                    if (filter === 'all') {
                        btn.classList.add('bg-light', 'text-secondary', 'border');
                        btn.classList.remove('bg-secondary', 'text-white');
                        const count = btn.querySelector('#viewAllCount');
                        if (count) {
                            count.classList.add('bg-secondary', 'text-white');
                            count.classList.remove('bg-white', 'text-secondary');
                        }
                    } else {
                        btn.classList.add('bg-light', 'text-secondary');
                        btn.classList.remove('bg-secondary', 'text-white', 'border-secondary');
                    }
                }
            });
        },

        renderItem(notif) {
            const item = document.createElement('div');
            item.className = `list-group-item list-group-item-action p-3 border-bottom ${notif.is_read == 0 ? 'notification-unread' : ''}`;
            item.style.cursor = 'pointer';
            item.style.transition = 'background-color 0.2s';

            // Use UI Avatars for placeholder based on Title/Sender
            const senderName = notif.title || 'System';
            const avatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(senderName)}&background=6b7280&color=fff&size=64`;

            // Category Badge
            let category = notif.category || notif.type || 'system';

            // Map common keys to clean specific names
            const categoryMap = {
                violation: 'Important',
                terminated: 'Important',
                termination: 'Important',
                settings: 'System',
                general: 'System',
                account: 'Account',
                security: 'Security',
                danger: 'Alert',
                warning: 'Warning',
                info: 'Info'
            };

            // Style map for badges
            const styleMap = {
                Important: 'bg-danger-subtle text-danger border-danger',
                Alert: 'bg-danger-subtle text-danger',
                Warning: 'bg-warning-subtle text-warning',
                Security: 'bg-info-subtle text-info',
                System: 'bg-secondary-subtle text-secondary'
            };

            // Intelligent Category Detection
            // If category is generic 'system' or 'general', try to detect from title/message
            let lowerCat = category.toLowerCase();

            if (lowerCat === 'system' || lowerCat === 'general') {
                const textContent = (
                    (notif.title || '') +
                    ' ' +
                    (notif.message || '')
                ).toLowerCase();
                if (
                    textContent.includes('violation') ||
                    textContent.includes('terminated') ||
                    textContent.includes('termination') ||
                    textContent.includes('cheat')
                ) {
                    lowerCat = 'violation';
                }
            }

            // Normalize category key for lookup
            let categoryLabel = categoryMap[lowerCat] || category;

            // Clean up if it wasn't in the map (remove underscores, capitalize)
            if (!categoryMap[lowerCat]) {
                categoryLabel = categoryLabel
                    .replace(/[_-]/g, ' ')
                    .replace(/\b\w/g, (l) => l.toUpperCase());
            }

            // Determine badge style
            const badgeClass = styleMap[categoryLabel] || 'bg-secondary-subtle text-secondary';

            // Clean up message (remove underscores, capitalize)
            let cleanMessage = notif.message || '';
            cleanMessage = cleanMessage
                .replace(/[_-]/g, ' ')
                .replace(/\b\w/g, (l) => l.toUpperCase());

            // Star icon class
            const starClass = notif.is_starred == 1 ? 'fas fa-star' : 'far fa-star';
            const starTitle = notif.is_starred == 1 ? 'Unsave' : 'Save';

            item.innerHTML = `
                <div class="d-flex align-items-start w-100">
                    <div class="me-3 flex-shrink-0">
                        <img src="${avatarUrl}" class="rounded-circle shadow-sm" width="48" height="48" alt="Avatar">
                    </div>
                    <div class="flex-grow-1 min-width-0">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h6 class="mb-0 fw-bold text-body text-truncate pe-2" style="max-width: 220px; font-size: 0.95rem;">
                                ${escapeHtml(senderName)}
                            </h6>
                            ${notif.is_read == 0 ? '<span class="rounded-circle bg-danger" style="width: 8px; height: 8px; flex-shrink: 0; margin-top: 6px;"></span>' : ''}
                        </div>
                        <p class="mb-1 text-body text-break" style="font-size: 0.9rem; line-height: 1.4;">
                            ${escapeHtml(cleanMessage)}
                        </p>
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <small class="text-muted" style="font-size: 0.75rem;">${timeAgo(notif.created_at)}</small>
                            <span class="badge ${badgeClass} border rounded-pill px-2 py-0 fw-normal" style="font-size: 0.7rem;">${escapeHtml(categoryLabel)}</span>
                            <button class="btn btn-link p-0 ms-auto text-warning star-btn" style="font-size: 1rem; text-decoration: none; z-index: 5;" title="${starTitle}">
                                <i class="${starClass}"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;

            // Click handler for item
            item.addEventListener('click', (e) => {
                // If clicked on star button, do nothing here (handled below)
                if (e.target.closest('.star-btn')) return;

                // Open Modal with details
                NotificationManager.openDetailModal(
                    notif,
                    senderName,
                    avatarUrl,
                    categoryLabel,
                    badgeClass,
                    cleanMessage
                );

                if (notif.is_read == 0) {
                    NotificationManager.markAsRead(notif.id);
                    // Remove unread dot immediately
                    const dot = item.querySelector('.bg-danger');
                    if (dot) dot.remove();
                    item.classList.remove('notification-unread');

                    // Disappear effect: remove from list if current view is not 'saved'
                    // We animate opacity then remove
                    if (NotificationManager.currentFilter !== 'saved') {
                        // Delay removal slightly so user sees the click effect, but since modal opens, maybe keep it?
                        // Original behavior: remove it.
                        // Let's keep the removal behavior for consistency, but maybe delay it until modal closes?
                        // For now, keep original behavior.
                        item.style.transition = 'opacity 0.3s, height 0.3s';
                        item.style.opacity = '0';
                        setTimeout(() => {
                            item.remove();
                            // Check if empty
                            if (UI.elements.list && UI.elements.list.children.length === 0) {
                                UI.setState('empty');
                            }
                        }, 300);
                    }
                }
            });

            // Star Button Handler
            const starBtn = item.querySelector('.star-btn');
            if (starBtn) {
                starBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    e.preventDefault();
                    NotificationManager.toggleStar(notif.id);
                });
            }

            return item;
        }
    };

    // --- Helper Functions ---
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function timeAgo(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        const seconds = Math.floor((new Date() - date) / 1000);

        let interval = seconds / 31536000;
        if (interval > 1) return Math.floor(interval) + 'y ago';
        interval = seconds / 2592000;
        if (interval > 1) return Math.floor(interval) + 'mo ago';
        interval = seconds / 86400;
        if (interval > 1) return Math.floor(interval) + 'd ago';
        interval = seconds / 3600;
        if (interval > 1) return Math.floor(interval) + 'h ago';
        interval = seconds / 60;
        if (interval > 1) return Math.floor(interval) + 'm ago';
        return 'Just now';
    }

    // --- Logic Manager ---
    const NotificationManager = {
        userId: null,
        retryCount: 0,
        isPolling: false,
        allItems: [], // Store all fetched items
        currentFilter: 'all',

        init() {
            // Get user ID
            const handler = UI.elements.handler;
            if (handler && handler.dataset.userId) {
                this.userId = handler.dataset.userId;
            }

            // Event Listeners
            if (UI.elements.retryBtn) {
                UI.elements.retryBtn.addEventListener('click', () => this.fetchNotifications());
            }

            if (UI.elements.markAllReadBtn) {
                UI.elements.markAllReadBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.markAllAsRead();
                });
            }

            // Filter Listeners
            if (UI.elements.filters) {
                const btns = UI.elements.filters.querySelectorAll('.filter-btn');
                btns.forEach((btn) => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation(); // Prevent dropdown from closing
                        this.setFilter(btn.dataset.filter);
                    });
                });
            }

            // Initial fetch
            this.fetchNotifications();

            // Start polling
            setInterval(() => {
                // Poll even if hidden to support background notifications (optional, can restore !document.hidden check if load is high)
                this.fetchNotifications(true); // true = silent poll
            }, CONFIG.POLL_INTERVAL);
        },

        setFilter(filter) {
            this.currentFilter = filter;
            UI.updateFilterUI(filter);
            this.renderList();
        },

        renderList() {
            const listContainer = UI.elements.list;
            if (!listContainer) return;

            listContainer.innerHTML = '';

            // Filter items
            const filteredItems = this.allItems.filter((item) => {
                // Saved Filter: Show only starred items (read or unread)
                if (this.currentFilter === 'saved') {
                    return item.is_starred == 1;
                }

                // All other filters (including 'all'): Show UNREAD items only (disappear when read)
                // Unless the user explicitly wants to see read items?
                // Based on "disappear when read", default view should only show unread.
                if (item.is_read == 1) return false;

                if (this.currentFilter === 'all') return true;

                // Category filters
                const cat = item.category || 'general';
                return cat.toLowerCase() === this.currentFilter.toLowerCase();
            });

            if (filteredItems.length === 0) {
                // Check if it's empty because of filter or because of no data
                if (this.allItems.length > 0) {
                    // Empty because of filter (e.g. all read)
                    const emptyMsg = document.createElement('div');
                    emptyMsg.className = 'text-center p-4 text-muted small';

                    if (this.currentFilter === 'saved') {
                        emptyMsg.textContent = 'No saved notifications';
                    } else if (this.currentFilter === 'all') {
                        emptyMsg.textContent = 'No new notifications';
                    } else {
                        emptyMsg.textContent = `No new ${this.currentFilter} notifications`;
                    }

                    listContainer.appendChild(emptyMsg);
                    UI.setState('data'); // Show list container with message
                } else {
                    UI.setState('empty');
                }
            } else {
                filteredItems.forEach((item) => {
                    listContainer.appendChild(UI.renderItem(item));
                });
                UI.setState('data');
            }
        },

        async toggleStar(id) {
            try {
                // Optimistic UI update
                const itemIndex = this.allItems.findIndex((i) => i.id == id);
                if (itemIndex > -1) {
                    // Toggle locally
                    this.allItems[itemIndex].is_starred =
                        this.allItems[itemIndex].is_starred == 1 ? 0 : 1;
                    this.renderList(); // Re-render to reflect changes (e.g. add/remove from saved list)
                }

                await fetch(CONFIG.MARK_READ_URL, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, toggle_star: true })
                });

                // Fetch to sync
                this.fetchNotifications(true);
            } catch (error) {
                console.error('Error toggling star:', error);
                // Revert on error? For now, fetch will correct it.
            }
        },

        async fetchNotifications(isSilent = false) {
            if (!isSilent && this.allItems.length === 0) UI.setState('loading');

            try {
                const response = await fetch(`${CONFIG.API_URL}?t=${Date.now()}`, {
                    headers: { Accept: 'application/json' }
                });

                if (!response.ok) {
                    throw new Error(`HTTP Error ${response.status}`);
                }

                const data = await response.json();

                if (!data || typeof data !== 'object') {
                    throw new Error('Invalid response format');
                }

                if (!data.success) {
                    throw new Error(data.message || 'Server reported error');
                }

                // Process Notifications
                const validItems = (data.notifications || []).filter(Schema.validateNotification);

                // Check for new high-severity notifications (toast trigger)
                // We only do this if it's a silent update (polling) or if we have previous items
                if (this.allItems.length > 0) {
                    const newHighSeverity = validItems.filter((newItem) => {
                        // Check if it's new (not in old list)
                        const isNew = !this.allItems.some((oldItem) => oldItem.id === newItem.id);
                        // Check if it's unread
                        const isUnread = newItem.is_read == 0;
                        // Check if it's high severity (danger/warning) or has specific type
                        const isImportant = ['danger', 'warning'].includes(newItem.type);

                        return isNew && isUnread && isImportant;
                    });

                    newHighSeverity.forEach((item) => {
                        if (typeof showNotification === 'function') {
                            // Use system_settings.js helper if available
                            showNotification(
                                item.type === 'danger' ? 'error' : 'warning',
                                item.message
                            );
                        } else if (typeof Swal !== 'undefined') {
                            // Direct SweetAlert2 fallback
                            Swal.fire({
                                icon: item.type === 'danger' ? 'error' : 'warning',
                                title: item.title || 'Alert',
                                text: item.message,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 5000,
                                timerProgressBar: true,
                                didOpen: (toast) => {
                                    toast.addEventListener('mouseenter', Swal.stopTimer);
                                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                                    toast.addEventListener('click', () => {
                                        if (item.link) window.location.href = item.link;
                                    });
                                }
                            });
                        }
                    });
                }

                this.allItems = validItems;

                // Update UI
                UI.updateBadge(data.unreadCount || 0);
                UI.updateStatus('connected');

                // Render List based on current filter
                this.renderList();

                this.retryCount = 0; // Reset retry on success
            } catch (error) {
                console.error('Notification fetch error:', error);
                UI.updateStatus('error');

                if (!isSilent) {
                    UI.setState('error');
                    const errorMsg = UI.elements.error.querySelector('p');
                    if (errorMsg)
                        errorMsg.textContent =
                            error.message === 'Not logged in'
                                ? 'Please log in to view notifications'
                                : 'Unable to load notifications';
                }
            }
        },

        async markAsRead(id) {
            try {
                await fetch(CONFIG.MARK_READ_URL, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                // We update UI optimistically in click handler, but re-fetch to sync
                this.fetchNotifications(true);
            } catch (error) {
                console.error('Error marking as read:', error);
            }
        },

        async markAllAsRead() {
            try {
                // Optimistic UI Update: Immediately mark everything as read locally
                this.allItems.forEach((item) => (item.is_read = 1));

                // Update Badge immediately
                UI.updateBadge(0);

                // Re-render list immediately to show "read" state (remove dots, etc.)
                this.renderList();

                // Perform API call in background
                await fetch(CONFIG.MARK_READ_URL, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        mark_all_read: true,
                        user_id: this.userId
                    })
                });

                // Optional: Re-fetch to confirm sync, but keep silent to avoid UI flicker
                this.fetchNotifications(true);
            } catch (error) {
                console.error('Error marking all as read:', error);
                // Revert UI on error (fetch fresh state)
                this.fetchNotifications(true);
            }
        },

        openDetailModal(notif, senderName, avatarUrl, categoryLabel, badgeClass, cleanMessage) {
            const modalEl = document.getElementById('notificationDetailModal');
            if (!modalEl) return;

            // Populate Modal Elements
            const titleEl = document.getElementById('notifDetailTitle');
            const metaEl = document.getElementById('notifDetailMeta');
            const messageEl = document.getElementById('notifDetailMessage');
            const timeEl = document.getElementById('notifDetailTime');
            const badgeEl = document.getElementById('notifDetailBadge');
            const avatarEl = document.getElementById('notifDetailAvatar');
            const linkBtn = document.getElementById('notifDetailLink');

            if (titleEl) titleEl.textContent = senderName;

            // Format time with full date
            const date = new Date(notif.created_at);
            const fullDate = date.toLocaleDateString(undefined, {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            const fullTime = date.toLocaleTimeString(undefined, {
                hour: '2-digit',
                minute: '2-digit'
            });

            if (metaEl) metaEl.textContent = `${categoryLabel} • ${fullDate} at ${fullTime}`;
            if (timeEl) timeEl.textContent = timeAgo(notif.created_at);

            if (messageEl) messageEl.textContent = cleanMessage;

            if (badgeEl) {
                badgeEl.textContent = categoryLabel;
                badgeEl.className = `badge rounded-pill px-3 py-2 ${badgeClass}`;
            }

            if (avatarEl) {
                avatarEl.src = avatarUrl;
            }

            if (linkBtn) {
                // Determine link destination based on category/content
                let destLink = notif.link;
                const lowerCat = categoryLabel ? categoryLabel.toLowerCase() : '';
                const lowerMsg = cleanMessage ? cleanMessage.toLowerCase() : '';

                // Only override if no specific link is provided
                if (!destLink || destLink === '#') {
                    if (
                        lowerCat.includes('violation') ||
                        lowerCat.includes('terminated') ||
                        lowerMsg.includes('violation') ||
                        lowerMsg.includes('terminated')
                    ) {
                        destLink = '/NewFolder/admin/frontend/views/reports.php?tab=violations';
                    }
                }

                if (destLink && destLink !== '#') {
                    linkBtn.style.display = 'inline-block';
                    linkBtn.href = destLink;
                } else {
                    linkBtn.style.display = 'none';
                }
            }

            // Show Modal using Bootstrap API
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    // Initialize on load
    document.addEventListener('DOMContentLoaded', () => {
        NotificationManager.init();
    });

    // Expose NotificationManager globally
    window.NotificationManager = NotificationManager;
})();
