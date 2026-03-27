// faculty/frontend/js/notification.js

document.addEventListener('DOMContentLoaded', function () {
    // Initialize notification components
    initNotifications();

    // Add event listener for mark all as read button
    document.getElementById('markAllReadBtn').addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        markAllNotificationsAsRead();
    });
});

// Initialize notification system
function initNotifications() {
    // Get user ID from the hidden element
    const userIdElement = document.getElementById('notificationHandler');
    if (!userIdElement) return;

    const userId = userIdElement.getAttribute('data-user-id');
    if (!userId) return;

    // Fetch notifications immediately
    fetchNotifications(userId);

    // Set up polling to refresh notifications (every 30 seconds)
    setInterval(function () {
        fetchNotifications(userId);
    }, 30000);
}

// Fetch notifications from the server
function fetchNotifications(userId) {
    // In a real implementation, this would call the backend API
    fetch(`/NewFolder/faculty/backend/api/notifications.php?user_id=${userId}`)
        .then((response) => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then((data) => {
            renderNotifications(data);
        })
        .catch((error) => {
            console.error('Error fetching notifications:', error);
            // For demonstration, show mock data if API fails
            renderNotifications(getMockNotifications());
        });
}

// Render notifications in the dropdown
function renderNotifications(notifications) {
    const notificationList = document.querySelector('.notification-list');
    const notificationCount = document.querySelector('.notification-count');

    // Clear the list
    notificationList.innerHTML = '';

    // If no notifications, show empty message
    if (!notifications || notifications.length === 0) {
        notificationList.innerHTML = `
            <div class="notification-empty text-center p-3">
                <p class="mb-0 text-muted">No new notifications</p>
            </div>
        `;
        notificationCount.style.display = 'none';
        return;
    }

    // Count unread notifications
    const unreadCount = notifications.filter((n) => !n.read_status).length;

    // Update the notification badge
    if (unreadCount > 0) {
        notificationCount.textContent = unreadCount;
        notificationCount.style.display = 'inline-block';
    } else {
        notificationCount.style.display = 'none';
    }

    // Add each notification to the list
    notifications.forEach((notification) => {
        const notificationItem = document.createElement('a');
        notificationItem.href = notification.link || '#';
        notificationItem.className = `dropdown-item d-flex p-3 border-bottom notification-item ${notification.read_status ? '' : 'unread-notification'}`;

        // Set up icon based on notification type
        let iconClass = 'fa-bell';
        let bgClass = 'bg-primary';

        switch (notification.type) {
            case 'exam':
                iconClass = 'fa-file-alt';
                bgClass = 'bg-primary';
                break;
            case 'warning':
                iconClass = 'fa-exclamation-triangle';
                bgClass = 'bg-warning';
                break;
            case 'success':
                iconClass = 'fa-clipboard-check';
                bgClass = 'bg-success';
                break;
            case 'system':
                iconClass = 'fa-cog';
                bgClass = 'bg-info';
                break;
        }

        // Create the notification HTML
        notificationItem.innerHTML = `
            <div class="notification-icon ${bgClass} text-white">
                <i class="fas ${iconClass}"></i>
            </div>
            <div class="ms-3">
                <h6 class="mb-1 fw-bold">${notification.title}</h6>
                <p class="mb-0 small">${notification.message}</p>
                <small class="text-muted">${notification.time_ago}</small>
            </div>
        `;

        // Add click event to mark as read
        notificationItem.addEventListener('click', function (e) {
            if (!notification.read_status) {
                markNotificationAsRead(notification.id);
            }
        });

        notificationList.appendChild(notificationItem);
    });
}

// Mark a notification as read
function markNotificationAsRead(notificationId) {
    // In a real implementation, this would call the backend API
    fetch('/NewFolder/faculty/backend/api/notifications.php', {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            notification_id: notificationId,
            action: 'mark_read'
        })
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then((data) => {
            // Refresh notifications
            const userId = document
                .getElementById('notificationHandler')
                .getAttribute('data-user-id');
            fetchNotifications(userId);
        })
        .catch((error) => {
            console.error('Error marking notification as read:', error);
        });
}

// Mark all notifications as read
function markAllNotificationsAsRead() {
    // In a real implementation, this would call the backend API
    const userId = document.getElementById('notificationHandler').getAttribute('data-user-id');

    fetch('/NewFolder/faculty/backend/api/notifications.php', {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            user_id: userId,
            action: 'mark_all_read'
        })
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then((data) => {
            // Refresh notifications
            fetchNotifications(userId);
        })
        .catch((error) => {
            console.error('Error marking all notifications as read:', error);
        });
}

// Generate mock notifications for testing/demonstration
function getMockNotifications() {
    return [
        {
            id: 1,
            type: 'exam',
            title: 'New test submission',
            message: 'John Doe submitted Nursing 201 exam',
            time_ago: '30 minutes ago',
            read_status: false,
            link: '#'
        },
        {
            id: 2,
            type: 'warning',
            title: 'Potential violation detected',
            message: 'In Anatomy 202 Quiz',
            time_ago: '2 hours ago',
            read_status: false,
            link: '#'
        },
        {
            id: 3,
            type: 'success',
            title: 'Grading completed',
            message: 'System auto-graded Multiple Choice Exam',
            time_ago: '1 day ago',
            read_status: true,
            link: '#'
        },
        {
            id: 4,
            type: 'system',
            title: 'System maintenance',
            message: 'Scheduled maintenance on Saturday',
            time_ago: '2 days ago',
            read_status: true,
            link: '#'
        }
    ];
}

// Add CSS styles for notifications
(function () {
    if (document.getElementById('faculty-notification-styles')) return;

    const facultyNotificationStyles = document.createElement('style');
    facultyNotificationStyles.id = 'faculty-notification-styles';
    facultyNotificationStyles.innerHTML = `
    .notification-item {
        transition: background-color 0.3s ease;
    }
    
    .notification-item:hover {
        background-color: rgba(0, 0, 0, 0.05);
    }
    
    .notification-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .unread-notification {
        background-color: rgba(13, 110, 253, 0.05);
    }
    
    .notification-empty {
        color: #6c757d;
    }
`;
    document.head.appendChild(facultyNotificationStyles);
})();