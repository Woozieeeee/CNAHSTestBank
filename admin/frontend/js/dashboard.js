// Global variables
let notifications = [];
let currentPage = 1; // For user table pagination
const itemsPerPage = 10; // For user table pagination

// --- Utility Functions ---

function escapeHtml(unsafe) {
    if (typeof unsafe !== 'string') {
        if (unsafe === null || typeof unsafe === 'undefined') {
            return '';
        }
        try {
            unsafe = String(unsafe);
        } catch (e) {
            console.error('Could not convert value to string for HTML escaping:', unsafe);
            return '';
        }
    }
    return unsafe
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// --- Initialization ---

document.addEventListener('DOMContentLoaded', function () {
    // Only initialize dashboard-specific functionality if we're on the dashboard page
    if (document.getElementById('userTableBody') || document.getElementById('saveUserBtn')) {
        initUserManagement();
        loadUsers();
    }

    // Initialize common functionality
    initSidebar();
    initProfileDropdown();
    const notificationUserId = initNotifications();

    if (notificationUserId) {
        fetchNotifications(notificationUserId);
    } else {
        // Handle case where user ID wasn't found during init
        console.warn('Notifications cannot be fetched on page load: User ID not available.');
        // Optionally update the badge/dropdown to show an error or disabled state immediately
        updateNotificationBadge(0); // Ensure badge is hidden
        showNotificationError('User ID not found. Cannot load notifications.');
    }

    // Overview counts
    try {
        fetch('/NewFolder/admin/backend/api/dashboard_stats.php', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success) return;
                const d = data.data || {};
                const setText = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = String(val ?? '--');
                };
                setText('overviewUsers', d.totalUsers ?? '--');
                setText('overviewSections', d.sectionsCount ?? '--');
                setText('overviewSubjects', d.subjectsCount ?? '--');
                setText('sidebar-total-users', d.totalUsers ?? '--');
                setText('sidebar-total-sections', d.sectionsCount ?? '--');
                setText('sidebar-total-subjects', d.subjectsCount ?? '--');
            })
            .catch(() => {});
    } catch (e) {}
});

// --- Role Change Handler (Global Scope) ---
function handleRoleChange() {
    // 'this' refers to the roleElement when called by event listener or .call()
    const roleElement = this;
    const studentNumberField = document.getElementById('studentNumberField');
    const studentNumberInput = document.getElementById('studentNumber');

    if (!roleElement || !studentNumberField || !studentNumberInput) {
        console.error('Role change handler elements not found.');
        return;
    }

    if (roleElement.value === 'student') {
        studentNumberField.style.display = 'block';
        studentNumberInput.required = true;
    } else {
        studentNumberField.style.display = 'none';
        studentNumberInput.required = false;
        studentNumberInput.value = ''; // Clear student number field if role is not student
    }
}

// --- User Management ---

function initUserManagement() {
    const saveUserBtn = document.getElementById('saveUserBtn');
    const roleElement = document.getElementById('role');

    // If required elements don't exist, we're not on the dashboard page
    if (!saveUserBtn || !roleElement) {
        console.log('[Dashboard] User management elements not found - skipping initialization');
        return;
    }

    // Add event listeners for search and filter if they exist
    const searchInput = document.getElementById('userSearchInput'); // Assuming you have a search input
    const roleFilterSelect = document.getElementById('userRoleFilter'); // Assuming you have a role filter dropdown

    // Ensure button click triggers user save
    saveUserBtn.addEventListener('click', handleUserSave);
    // Initialize role change behavior in the modal
    roleElement.addEventListener('change', handleRoleChange);
    // Check the role when the modal is opened or page loads (if modal is always in DOM)
    handleRoleChange.call(roleElement);

    // Add listeners for table filtering/searching
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            // Use debounce if needed for performance
            loadUsers(searchInput.value, roleFilterSelect ? roleFilterSelect.value : 'all');
        });
    }
    if (roleFilterSelect) {
        roleFilterSelect.addEventListener('change', () => {
            loadUsers(searchInput ? searchInput.value : '', roleFilterSelect.value);
        });
    }
}

function updateUserTable(user) {
    const tableBody = document.querySelector('#userTableBody'); // Use the specific ID
    if (!tableBody) {
        console.error('Table body element (#userTableBody) not found for updating user table.');
        return;
    }
    // Check if a row for this user already exists (e.g., after an edit)
    let existingRow = tableBody.querySelector(`tr[data-user-id="${user.id}"]`);
    if (existingRow) {
        // Update existing row
        existingRow.innerHTML = `
            <td>${escapeHtml(user.full_name || '')}</td>
            <td>${escapeHtml(user.role || '')}</td>
            <td>${escapeHtml(user.department || '')}</td>
            <td>${escapeHtml(user.status || 'N/A')}</td>
            <td>${escapeHtml(user.last_login ? new Date(user.last_login).toLocaleString() : 'N/A')}</td>
            <td class="text-end">
                <button class="btn btn-sm btn-outline-primary me-1" onclick="editUser(${user.id})">Edit</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id})">Delete</button>
            </td>
        `;
    } else {
        // Add new row
        const newRow = tableBody.insertRow(); // Use insertRow for better performance
        newRow.setAttribute('data-user-id', user.id); // Add user ID for potential updates/deletes
        newRow.innerHTML = `
            <td>${escapeHtml(user.full_name || '')}</td>
            <td>${escapeHtml(user.role || '')}</td>
            <td>${escapeHtml(user.department || '')}</td>
            <td>${escapeHtml(user.status || 'N/A')}</td>
            <td>${escapeHtml(user.last_login ? new Date(user.last_login).toLocaleString() : 'N/A')}</td>
            <td class="text-end">
                <button class="btn btn-sm btn-outline-primary me-1" onclick="editUser(${user.id})">Edit</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id})">Delete</button>
            </td>
        `;
    }
}

function handleUserSave() {
    const roleElement = document.getElementById('role');
    const studentNumberInput = document.getElementById('studentNumber');
    const addUserForm = document.getElementById('addUserForm');

    if (!roleElement || !studentNumberInput || !addUserForm) {
        console.error('Add user form elements not found.');
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Form elements missing. Cannot save user.'
        });
        return;
    }

    const role = roleElement.value;
    const studentNumber = studentNumberInput.value;

    // Validate if student number is required for student role
    if (role === 'student' && !studentNumber) {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'Student number is required for students'
        });
        studentNumberInput.focus(); // Focus the field
        return; // Stop execution if validation fails
    }

    // Check overall form validity using HTML5 validation
    if (addUserForm.checkValidity()) {
        const formData = new FormData(addUserForm); // More concise way to get form data

        // Sending form data to the server
        fetch('/NewFolder/admin/backend/api/add_user.php', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: formData
        })
            .then((response) => {
                if (!response.ok) {
                    // Try to get error message from response body if possible
                    return response
                        .json()
                        .then((errData) => {
                            throw new Error(
                                errData.message || `HTTP error! status: ${response.status}`
                            );
                        })
                        .catch(() => {
                            // Fallback if response is not JSON or empty
                            throw new Error(`HTTP error! status: ${response.status}`);
                        });
                }
                return response.json(); // Parse JSON body
            })
            .then((data) => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'User added successfully', // Use message from response
                        timer: 2000,
                        showConfirmButton: false // Hide OK button for auto-close
                    });

                    // Close the modal *before* resetting form and reloading table
                    const modalElement = document.getElementById('addUserModal');
                    if (modalElement) {
                        const modal = bootstrap.Modal.getInstance(modalElement);
                        if (modal) {
                            modal.hide();
                        }
                    }

                    // Reset the form
                    addUserForm.reset();

                    // Manually trigger role change handler to reset student number field visibility
                    if (roleElement) {
                        handleRoleChange.call(roleElement); // Use .call to set 'this' correctly
                    }

                    // Reload the user table to show the new user
                    loadUsers(); // Reload with current filters/page if needed

                    // --- Refresh notifications ---
                    const notificationHandler = document.getElementById('notificationHandler');
                    const currentUserId = notificationHandler?.dataset.userId;
                    if (currentUserId) {
                        console.log('User added, fetching notifications for user:', currentUserId);
                        fetchNotifications(currentUserId); // Re-fetch notifications
                    } else {
                        console.warn(
                            'Could not find user ID (from #notificationHandler data-user-id) to fetch notifications after adding user.'
                        );
                    }
                    // --- End of refresh notifications ---
                } else {
                    // Throw error if success is false in the response JSON
                    throw new Error(
                        data.message || 'Failed to add user (API returned success: false)'
                    );
                }
            })
            .catch((error) => {
                console.error('Error during user save fetch or processing:', error); // Log the actual error
                Swal.fire({
                    icon: 'error',
                    title: 'Error Saving User',
                    text: error.message || 'An unexpected error occurred while saving the user.'
                });
            });
    } else {
        // Trigger browser's built-in validation UI and show a general message
        addUserForm.reportValidity();
        Swal.fire({
            icon: 'warning',
            title: 'Validation Error',
            text: 'Please fill out all required fields correctly.'
        });
    }
}

function loadUsers(searchTerm = '', roleFilter = 'all', page = 1) {
    console.log(`Loading users: search='${searchTerm}', role='${roleFilter}', page=${page}`);
    const tableBody = document.querySelector('#userTableBody');
    const loadingRow = document.getElementById('loadingRow'); // Optional loading indicator row
    const noUsersRow = document.getElementById('noUsersRow'); // Optional "no users" message row

    if (!tableBody) {
        console.error('User table body (#userTableBody) not found.');
        return;
    }

    // Show loading indicator and hide "no users" message
    if (loadingRow) loadingRow.style.display = 'table-row';
    if (noUsersRow) noUsersRow.style.display = 'none';
    tableBody.innerHTML = ''; // Clear existing user rows only
    if (loadingRow) tableBody.appendChild(loadingRow); // Re-append loading row if clearing all

    currentPage = page; // Update global current page

    // Construct the URL with query parameters
    const url = new URL('/NewFolder/admin/backend/api/fetch_users.php', window.location.origin);
    url.searchParams.append('page', page);
    url.searchParams.append('limit', itemsPerPage);
    if (searchTerm) {
        url.searchParams.append('search', searchTerm);
    }
    if (roleFilter && roleFilter !== 'all') {
        url.searchParams.append('role', roleFilter);
    }
    // Add cache-busting parameter if necessary
    // url.searchParams.append('_', new Date().getTime());

    fetch(url.toString())
        .then((response) => {
            if (!response.ok) {
                // Try to get error message from response body
                return response
                    .json()
                    .then((errData) => {
                        throw new Error(
                            errData.message || `HTTP error! status: ${response.status}`
                        );
                    })
                    .catch(() => {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    });
            }
            return response.json();
        })
        .then((data) => {
            if (loadingRow) loadingRow.style.display = 'none'; // Hide loading indicator

            if (data.success && Array.isArray(data.users)) {
                tableBody.innerHTML = ''; // Clear table body now that data is ready

                if (data.users.length === 0) {
                    // Display a "no users found" message
                    if (noUsersRow) {
                        noUsersRow.style.display = 'table-row';
                        tableBody.appendChild(noUsersRow);
                    } else {
                        const tempNoUsersRow = tableBody.insertRow();
                        tempNoUsersRow.id = 'noUsersRow'; // Assign ID if creating dynamically
                        const cell = tempNoUsersRow.insertCell();
                        cell.colSpan = 6; // Adjust colspan
                        cell.textContent = 'No users found matching your criteria.';
                        cell.style.textAlign = 'center';
                    }
                } else {
                    data.users.forEach((user) => {
                        // Use updateUserTable to add/update rows consistently
                        updateUserTable(user);
                    });
                }
                // Update pagination controls
                updatePagination(data.page, data.total, data.limit);
            } else {
                throw new Error(
                    data.message || 'Failed to load users: Invalid data format received.'
                );
            }
        })
        .catch((error) => {
            console.error('Error loading users:', error);
            if (loadingRow) loadingRow.style.display = 'none';
            tableBody.innerHTML = ''; // Clear table
            const errorRow = tableBody.insertRow();
            const cell = errorRow.insertCell();
            cell.colSpan = 6; // Adjust colspan
            cell.textContent = `Error loading users: ${error.message}`;
            cell.style.color = 'red';
            cell.style.textAlign = 'center';
            // Clear pagination on error
            updatePagination(1, 0, itemsPerPage);
        });
}

// --- Placeholder functions for Edit/Delete/Pagination ---
function editUser(userId) {
    console.log('Edit user clicked:', userId);
    // TODO: Implement edit functionality
    // 1. Fetch user details by ID from backend
    // 2. Populate the 'addUserModal' (or a dedicated 'editUserModal') with the data
    // 3. Change modal title/button text to "Edit User" / "Update User"
    // 4. Show the modal
    // 5. Modify handleUserSave or create handleUserUpdate to send data to an update_user.php endpoint
    alert('Edit functionality not yet implemented for user ID: ' + userId);
}

function deleteUser(userId) {
    console.log('Delete user clicked:', userId);
    // TODO: Implement delete confirmation and API call
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            // Send DELETE request to backend API
            fetch('/NewFolder/admin/backend/api/delete_user.php', {
                // Assuming this endpoint exists
                method: 'POST', // Or DELETE, depending on backend setup
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ id: userId })
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        Swal.fire('Deleted!', 'The user has been deleted.', 'success');
                        loadUsers(
                            // Reload current page
                            document.getElementById('userSearchInput')?.value || '',
                            document.getElementById('userRoleFilter')?.value || 'all',
                            currentPage
                        );
                    } else {
                        Swal.fire('Error!', data.message || 'Could not delete user.', 'error');
                    }
                })
                .catch((error) => {
                    console.error('Error deleting user:', error);
                    Swal.fire('Error!', 'An error occurred while deleting the user.', 'error');
                });
        }
    });
}

function updatePagination(page, totalItems, limit) {
    const paginationContainer = document.getElementById('userPagination'); // Assuming you have a container with this ID
    if (!paginationContainer) return;

    const totalPages = Math.ceil(totalItems / limit);
    currentPage = page; // Ensure global currentPage is synced

    paginationContainer.innerHTML = ''; // Clear existing pagination

    if (totalPages <= 1) {
        return; // No pagination needed for 0 or 1 page
    }

    const createPageItem = (pageNum, text = pageNum, isActive = false, isDisabled = false) => {
        const li = document.createElement('li');
        li.className = `page-item ${isActive ? 'active' : ''} ${isDisabled ? 'disabled' : ''}`;
        const a = document.createElement('a');
        a.className = 'page-link';
        a.href = '#';
        a.textContent = text;
        if (!isDisabled) {
            a.onclick = (e) => {
                e.preventDefault();
                loadUsers(
                    document.getElementById('userSearchInput')?.value || '',
                    document.getElementById('userRoleFilter')?.value || 'all',
                    pageNum
                );
            };
        }
        li.appendChild(a);
        return li;
    };

    // Previous Button
    paginationContainer.appendChild(
        createPageItem(currentPage - 1, 'Previous', false, currentPage === 1)
    );

    // Page Number Buttons (simplified example, could add ellipsis for many pages)
    for (let i = 1; i <= totalPages; i++) {
        paginationContainer.appendChild(createPageItem(i, i, i === currentPage));
    }

    // Next Button
    paginationContainer.appendChild(
        createPageItem(currentPage + 1, 'Next', false, currentPage === totalPages)
    );
}

// --- Sidebar ---

function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (!sidebar || !sidebarToggle) {
        console.error('Sidebar elements not found.');
        return;
    }

    sidebarToggle.addEventListener('click', function () {
        sidebar.classList.toggle('collapsed');
    });
}

// --- Profile Dropdown ---

function initProfileDropdown() {
    const profileButton = document.getElementById('profileButton');
    const profileDropdown = document.getElementById('profileDropdown');

    if (!profileButton || !profileDropdown) {
        console.error('Profile dropdown elements not found.');
        return;
    }

    profileButton.addEventListener('click', function (e) {
        e.stopPropagation(); // Prevent document click listener from closing it immediately
        const isActive = profileButton.classList.toggle('active');
        profileDropdown.style.display = isActive ? 'block' : 'none';
    });

    // Close dropdown if clicking outside
    document.addEventListener('click', function (e) {
        if (
            profileDropdown.style.display === 'block' &&
            !profileButton.contains(e.target) &&
            !profileDropdown.contains(e.target)
        ) {
            profileButton.classList.remove('active');
            profileDropdown.style.display = 'none';
        }
    });
}

// --- Notifications ---

// ... initProfileDropdown function ...

// --- Notifications ---

function initNotifications() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.querySelector('.notification-dropdown');
    const notificationHandler = document.getElementById('notificationHandler'); // Get handler element
    const markAllReadBtn = document.getElementById('markAllReadBtn');

    // --- Check for core elements ---
    if (!notificationBtn || !notificationDropdown) {
        console.error(
            'CRITICAL: Notification button (#notificationBtn) or dropdown (.notification-dropdown) element not found. Notifications disabled.'
        );
        return null; // Return null indicating failure/no user ID
    }

    // --- Check for User ID ---
    // Get userId *once* at the start from the handler element
    const userId = notificationHandler?.dataset.userId;
    if (!userId) {
        console.warn(
            'WARNING: User ID not found in #notificationHandler data-user-id attribute. Notifications will not be fetched initially.'
        );
        // Show a visual indicator that notifications are unavailable
        notificationBtn.title = 'Notifications unavailable (User ID missing)';
        return null; // Return null indicating failure/no user ID
    }

    // --- Event Listeners for dropdown events ---
    notificationDropdown.addEventListener('show.bs.dropdown', function () {
        console.log('Notification dropdown is being shown, refreshing notifications');
        // Refresh notifications when dropdown is opened
        if (userId) fetchNotifications(userId);
    });

    // --- Mark All Read button ---
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function (e) {
            e.stopPropagation(); // Prevent dropdown from closing
            markAllNotificationsRead(userId);
        });
    } else {
        console.warn('Mark all read button (#markAllReadBtn) not found');
    }

    // Return the found user ID so the DOMContentLoaded listener can use it immediately
    return userId;
}

function fetchNotifications(userId) {
    if (!userId) {
        console.error('No user ID provided for fetching notifications');
        showNotificationError('User ID missing.');
        return Promise.reject('User ID missing.'); // Return a rejected promise
    }

    const timestamp = new Date().getTime(); // Cache busting
    const url = `/NewFolder/admin/backend/api/notifications.php?user_id=${encodeURIComponent(userId)}&_=${timestamp}`;

    // Indicate loading state in the dropdown
    const notificationList = document.querySelector('.notification-list');
    if (notificationList) {
        if (!notificationList.querySelector('.notification-loading')) {
            notificationList.innerHTML =
                '<div class="notification-item notification-loading"><p>Loading...</p></div>';
        }
    } else {
        // Log info if the list isn't found - this is normal on non-dashboard pages
        console.log(
            '[Dashboard] Notification list element (.notification-list) not found during fetch.'
        );
        // Cannot show loading state if list doesn't exist.
    }

    return fetch(url)
        .then((response) => {
            if (!response.ok) {
                // Try to get error message from response body
                return response
                    .json()
                    .then((errData) => {
                        throw new Error(
                            errData.message || `HTTP error! status: ${response.status}`
                        );
                    })
                    .catch(() => {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    });
            }
            return response.json();
        })
        .then((data) => {
            if (!data.success) {
                throw new Error(data.message || 'API returned success:false');
            }

            notifications = data.notifications || []; // Update global notifications array
            renderNotifications(notifications); // Render the fetched notifications

            const unreadCount = notifications.filter((n) => !n.is_read).length;
            updateNotificationBadge(unreadCount); // Update the badge count

            // Cache notifications (optional)
            try {
                localStorage.setItem('cachedNotifications', JSON.stringify(notifications));
                localStorage.setItem('lastNotificationFetch', new Date().toISOString());
            } catch (e) {
                console.warn('Could not cache notifications in localStorage:', e);
            }

            return data; // Return data for potential chaining
        })
        .catch((error) => {
            console.error('Notification fetch error:', error);
            // Attempt to load from cache on error
            const cachedNotifications = localStorage.getItem('cachedNotifications');
            if (cachedNotifications) {
                try {
                    notifications = JSON.parse(cachedNotifications);
                    renderNotifications(notifications); // Render cached notifications
                    updateNotificationBadge(notifications.filter((n) => !n.is_read).length);
                    // Optionally indicate that these are cached/potentially stale
                    const list = document.querySelector('.notification-list');
                    if (list && list.firstChild) {
                        const staleIndicator = document.createElement('p');
                        staleIndicator.textContent = '(Cached data - may be outdated)';
                        staleIndicator.style.fontSize = '0.8em';
                        staleIndicator.style.textAlign = 'center';
                        staleIndicator.style.color = 'grey';
                        list.insertAdjacentElement('afterbegin', staleIndicator);
                    }
                } catch (e) {
                    console.error('Error parsing cached notifications:', e);
                    showNotificationError(error.message); // Show fetch error if cache fails
                }
            } else {
                showNotificationError(error.message); // Show fetch error if no cache
            }
            // Re-throw or handle error as needed
            return Promise.reject(error);
        });
}

function renderNotifications(notificationsToRender) {
    // Fix: Use ID selector instead of class selector to match navbar.php
    const notificationList = document.getElementById('notificationList');
    if (!notificationList) {
        // It's possible we are on a page without the notification list in the DOM yet,
        // or the dashboard structure is different. Log warning instead of error.
        console.warn('Notification list element (#notificationList) not found in DOM');
        return;
    }

    if (!Array.isArray(notificationsToRender) || notificationsToRender.length === 0) {
        notificationList.innerHTML = `
            <div class="notification-empty">
                <i class="fas fa-bell-slash mb-2"></i>
                <p>No notifications</p>
            </div>
        `;
        return;
    }

    // Sort notifications (e.g., unread first, then by date) - Optional
    notificationsToRender.sort((a, b) => {
        if (a.is_read !== b.is_read) {
            return a.is_read ? 1 : -1; // Unread first
        }
        // Then sort by date descending (newest first)
        return new Date(b.created_at) - new Date(a.created_at);
    });

    notificationList.innerHTML = notificationsToRender
        .map((notification) => {
            const isUnreadClass = !notification.is_read ? 'unread' : '';
            const formattedDate = notification.created_at
                ? new Date(notification.created_at).toLocaleString()
                : 'No date';
            // Add mark as read button if unread
            const actionButton = !notification.is_read
                ? `<button title="Mark as Read" class="btn btn-sm btn-outline-secondary me-1" onclick="markNotificationRead(${notification.id}, event)">✓</button>`
                : '';

            // Create a preview of the message (first 50 characters)
            const messagePreview =
                (notification.message || 'No message content.').length > 50
                    ? (notification.message || 'No message content.').substring(0, 50) + '...'
                    : notification.message || 'No message content.';

            // Add link if available
            const linkElement = notification.link
                ? `<a href="${escapeHtml(notification.link)}" class="notification-link" target="_blank"><i class="fas fa-external-link-alt ms-1"></i></a>`
                : '';

            return `
                <div class="notification-item ${isUnreadClass}" data-notification-id="${notification.id}">
                    <div class="notification-header" onclick="toggleNotificationExpand(${notification.id}, event)">
                        <p class="notification-preview">${escapeHtml(messagePreview)}</p>
                        <small class="notification-date text-muted">${escapeHtml(formattedDate)}</small>
                        <i class="fas fa-chevron-down notification-expand-icon"></i>
                    </div>
                    <div class="notification-content" style="display: none;">
                        <p class="notification-message">${escapeHtml(notification.message || 'No message content.')} ${linkElement}</p>
                        <div class="notification-actions text-end mt-1">
                            ${actionButton}
                            <button title="Delete" class="btn btn-sm btn-outline-danger" onclick="deleteNotification(${notification.id}, event)">×</button>
                        </div>
                    </div>
                </div>
            `;
        })
        .join('');

    // Add event listeners for notification clicks
    document
        .querySelectorAll('.notification-item.unread .notification-header')
        .forEach((header) => {
            header.addEventListener('click', function (event) {
                const notificationId = this.parentElement.dataset.notificationId;
                // Mark as read when expanded (if unread)
                if (this.parentElement.classList.contains('unread')) {
                    markNotificationRead(notificationId, event);
                }
            });
        });
}

function updateNotificationBadge(unreadCount) {
    const badge = document.querySelector('#notificationBtn .notification-count'); // Target badge within button
    if (badge) {
        const count = Number(unreadCount) || 0;
        badge.textContent = count;

        // Make sure badge is visible when there are notifications
        if (count > 0) {
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    } else {
        console.log('[Dashboard] Notification badge element not found - skipping badge update');
    }
}

// Function to toggle notification expansion
function toggleNotificationExpand(id, event) {
    event.stopPropagation(); // Prevent dropdown from closing

    const notificationItem = document.querySelector(
        `.notification-item[data-notification-id="${id}"]`
    );
    if (!notificationItem) return;

    const content = notificationItem.querySelector('.notification-content');
    const expandIcon = notificationItem.querySelector('.notification-expand-icon');

    if (content.style.display === 'none') {
        content.style.display = 'block';
        expandIcon.classList.remove('fa-chevron-down');
        expandIcon.classList.add('fa-chevron-up');
    } else {
        content.style.display = 'none';
        expandIcon.classList.remove('fa-chevron-up');
        expandIcon.classList.add('fa-chevron-down');
    }
}

function markNotificationRead(id, event) {
    if (event) event.stopPropagation(); // Prevent dropdown from closing if clicked inside
    console.log(`Marking notification ${id} as read.`);

    // Find the notification in the global array
    const notification = notifications.find((n) => n.id === id);
    if (!notification || notification.is_read) {
        return; // Already read or not found
    }

    // Send request to backend to mark as read
    fetch('/NewFolder/admin/backend/api/notifications.php', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                // Update local state
                notification.is_read = true;
                // Re-render the specific item or the whole list
                renderNotifications(notifications);
                // Update badge count
                updateNotificationBadge(notifications.filter((n) => !n.is_read).length);
            } else {
                console.error('Failed to mark notification as read:', data.message);
                // Optionally show an error to the user
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not mark notification as read.'
                });
            }
        })
        .catch((error) => {
            console.error('Error marking notification as read:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while marking the notification as read.'
            });
        });
}

function markAllNotificationsRead(userId) {
    if (!userId) {
        console.error('No user ID provided for marking all notifications as read');
        return;
    }

    // Find all unread notifications
    const unreadNotifications = notifications.filter((n) => !n.is_read);
    if (unreadNotifications.length === 0) {
        // No unread notifications to mark
        Swal.fire({
            icon: 'info',
            title: 'No Unread Notifications',
            text: 'You have no unread notifications.',
            timer: 2000,
            showConfirmButton: false
        });
        return;
    }

    // Show loading state
    const markAllReadBtn = document.getElementById('markAllReadBtn');
    if (markAllReadBtn) {
        markAllReadBtn.disabled = true;
        markAllReadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }

    // Send request to backend to mark all as read
    fetch('/NewFolder/admin/backend/api/notifications.php', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: userId, mark_all_read: true })
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                // Update local state - mark all notifications as read
                notifications.forEach((notification) => {
                    notification.is_read = true;
                });

                // Re-render notifications
                renderNotifications(notifications);

                // Update badge count (should be 0)
                updateNotificationBadge(0);

                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: 'All notifications marked as read',
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                throw new Error(data.message || 'Failed to mark all notifications as read');
            }
        })
        .catch((error) => {
            console.error('Error marking all notifications as read:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'An error occurred while marking all notifications as read'
            });
        })
        .finally(() => {
            // Reset button state
            if (markAllReadBtn) {
                markAllReadBtn.disabled = false;
                markAllReadBtn.innerHTML = '<i class="fas fa-check-double"></i>';
            }
        });
}

function deleteNotification(id, event) {
    event.stopPropagation(); // Prevent dropdown from closing
    console.log(`Attempting to delete notification ${id}`);

    // Optional: Immediate visual removal (optimistic update)
    const itemToRemove = document.querySelector(`.notification-item[data-notification-id="${id}"]`);
    // if (itemToRemove) itemToRemove.style.opacity = '0.5'; // Indicate pending deletion

    Swal.fire({
        title: 'Delete Notification',
        text: 'Are you sure you want to delete this notification?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#d33',
        // Prevent clicks outside from dismissing
        allowOutsideClick: false,
        allowEscapeKey: false
    }).then((result) => {
        if (result.isConfirmed) {
            // Send DELETE request
            fetch(`/NewFolder/admin/backend/api/notifications.php`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            })
                .then((response) => {
                    if (!response.ok) {
                        // Try to get error message from response body
                        return response
                            .json()
                            .then((errData) => {
                                throw new Error(
                                    errData.message || `HTTP error! status: ${response.status}`
                                );
                            })
                            .catch(() => {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            });
                    }
                    return response.json();
                })
                .then((data) => {
                    if (data.success) {
                        console.log(`Notification ${id} deleted successfully.`);
                        // Remove from global array
                        const notificationIndex = notifications.findIndex((n) => n.id === id);
                        if (notificationIndex > -1) {
                            notifications.splice(notificationIndex, 1);
                        }
                        // Re-render the list and update badge
                        renderNotifications(notifications);
                        updateNotificationBadge(notifications.filter((n) => !n.is_read).length);
                        // No need for Swal success here, visual removal is enough
                    } else {
                        throw new Error(data.message || 'API returned success:false');
                    }
                })
                .catch((error) => {
                    console.error(`Error deleting notification ${id}:`, error);
                    Swal.fire('Error!', error.message || 'Could not delete notification.', 'error');
                    // Optional: Restore opacity if using optimistic update
                    // if (itemToRemove) itemToRemove.style.opacity = '1';
                });
        } else {
            // Optional: Restore opacity if using optimistic update and cancelled
            // if (itemToRemove) itemToRemove.style.opacity = '1';
        }
    });
}

function showNotificationError(message) {
    const notificationList = document.querySelector('.notification-list');
    if (notificationList) {
        notificationList.innerHTML = `
            <div class="notification-item notification-error">
                <div class="text-center">
                    <i class="fas fa-exclamation-circle text-danger mb-2"></i>
                    <p class="notification-message text-danger">${escapeHtml(message || 'An error occurred')}</p>
                </div>
            </div>
        `;
    } else {
        console.warn('Could not show notification error: notification list element not found. Message:', message);
        return;
    }

    // Update badge to show error state (optional)
    const badge = document.querySelector('#notificationBtn .notification-count');
    if (badge) {
        badge.textContent = '!';
        badge.style.display = 'inline-block';
        badge.style.backgroundColor = 'var(--danger-color, #dc3545)';
    }
    console.error('Notification Error:', message);
}
