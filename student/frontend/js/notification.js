// frontend/js/notification.js

// Function to fetch notifications
function fetchNotifications() {
    return fetch('/NewFolder/student/backend/api/notifications.php', {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then((response) => response.json())
        .then((data) => {
            displayNotifications(data);
            return data;
        })
        .catch((error) => {
            console.error('Error fetching notifications:', error);
        });
}

// Function to display notifications in the frontend
function displayNotifications(notifications) {
    const listEl = document.getElementById('notifications'); // component UL if present
    const compBadge = document.getElementById('notification-count'); // component badge if present
    const navBadge = document.querySelector('.notification-count'); // navbar bell badge if present
    const navListWrap = document.querySelector('.notification-dropdown .notification-list');

    let unreadCount = 0;

    if (Array.isArray(notifications)) {
        // Component list rendering (if exists)
        if (listEl) listEl.innerHTML = '';
        notifications.forEach((notification) => {
            const isUnread = !notification.read_status;
            if (isUnread) unreadCount++;
            if (listEl) {
                const li = document.createElement('li');
                li.textContent = notification.message || '';
                if (isUnread) {
                    li.classList.add('unread');
                    li.onclick = function () {
                        markNotificationAsRead(notification.id);
                    };
                }
                listEl.appendChild(li);
            }
        });

        // Navbar dropdown list rendering (simple)
        if (navListWrap) {
            if (notifications.length === 0) {
                navListWrap.innerHTML =
                    '<div class="notification-empty text-center p-3"><p class="mb-0 text-muted">No notifications</p></div>';
            } else {
                const items = notifications
                    .slice(0, 10)
                    .map((n) => {
                        const unreadCls = !n.read_status ? 'fw-bold' : '';
                        const text = (n.message || '').toString().replace(
                            /[&<>"']/g,
                            (c) =>
                                ({
                                    '&': '&amp;',
                                    '<': '&lt;',
                                    '>': '&gt;',
                                    '"': '&quot;',
                                    "'": '&#39;'
                                })[c]
                        );
                        return `<div class="p-2 border-bottom ${unreadCls}">${text}</div>`;
                    })
                    .join('');
                navListWrap.innerHTML = items;
            }
        }
    }

    // Update badges
    if (compBadge) {
        compBadge.textContent = unreadCount;
        compBadge.style.display = unreadCount > 0 ? 'inline' : 'none';
    }
    if (navBadge) {
        navBadge.textContent = unreadCount;
        navBadge.style.display = unreadCount > 0 ? '' : 'none';
    }

    // Hook up Mark All Read if present
    const markAllBtn = document.getElementById('markAllReadBtn');
    if (markAllBtn && !markAllBtn.__bound) {
        markAllBtn.__bound = true;
        markAllBtn.addEventListener('click', function () {
            fetch('/NewFolder/student/backend/api/notifications.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all_read' })
            }).then(() => fetchNotifications());
        });
    }
}

// Function to mark a notification as read
function markNotificationAsRead(notificationId) {
    fetch('/NewFolder/student/backend/api/notifications.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ action: 'mark_read', id: notificationId })
    })
        .then((response) => response.text())
        .then(() => {
            // Update the notification list after marking as read
            fetchNotifications();
        });
}

// Function to show the notifications list
function showNotifications() {
    const notificationList = document.getElementById('notification-list');
    notificationList.style.display = notificationList.style.display === 'none' ? 'block' : 'none';

    // Fetch notifications if not already done
    if (notificationList.style.display === 'block') {
        fetchNotifications();
    }
}

// Call fetchNotifications on page load
document.addEventListener('DOMContentLoaded', function () {
    fetchNotifications();
    // Poll every 30 seconds when tab is visible
    let timer = setInterval(() => {
        if (!document.hidden) fetchNotifications();
    }, 30000);
    // Clean up if needed
    window.addEventListener('beforeunload', function () {
        try {
            clearInterval(timer);
        } catch (e) {}
    });
});
