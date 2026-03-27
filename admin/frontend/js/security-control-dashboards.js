/**
 * Security Control Dashboard Management
 * This file handles the tab switching and dashboard loading for the security control interface
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize tabs
    initializeTabs();

    // Load default dashboard (first tab)
    loadTabDashboard('authentication');
});

/**
 * Initialize tab functionality
 */
function initializeTabs() {
    // Get all tab elements
    const tabs = document.querySelectorAll('.tab-container .tab');

    // Add click handler to each tab
    tabs.forEach((tab) => {
        tab.addEventListener('click', function () {
            const tabId = this.getAttribute('data-tab');
            switchTab(tabId);
            loadTabDashboard(tabId);
        });
    });
}

/**
 * Switch the active tab
 *
 * @param {string} tabId - The ID of the tab to activate
 */
function switchTab(tabId) {
    // Update active tab styling
    document.querySelectorAll('.tab').forEach((tab) => {
        tab.classList.toggle('active', tab.getAttribute('data-tab') === tabId);
    });

    // Store active tab in session storage
    sessionStorage.setItem('activeSecurityControlTab', tabId);

    // Hide all tab content
    document.querySelectorAll('.tab-content').forEach((content) => {
        content.style.display = 'none';
    });
}

/**
 * Load dashboard content for the specified tab
 *
 * @param {string} tabId - The ID of the tab to load dashboard for
 */
function loadTabDashboard(tabId) {
    // Show loading indicator in the content body
    const contentBody = document.querySelector('.content-body');
    contentBody.innerHTML =
        '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-3">Loading dashboard...</p></div>';

    // Define the dashboard mappings
    const dashboardMappings = {
        authentication: 'authentication-dashboard',
        'access-control': 'access-control-dashboard',
        session: 'session-dashboard',
        audit: 'audit-dashboard'
    };

    // Get the dashboard ID for the current tab
    const dashboardId = dashboardMappings[tabId];

    // If we have a valid mapping, fetch the dashboard data
    if (dashboardId) {
        fetchDashboardData(dashboardId);
    } else {
        contentBody.innerHTML = '<div class="alert alert-danger">Invalid tab selected</div>';
    }
}

/**
 * Fetch dashboard data from the API
 *
 * @param {string} dashboardId - The ID of the dashboard to fetch
 */
function fetchDashboardData(dashboardId) {
    fetch(
        `/NewFolder/admin/backend/api/security_control_dashboards.php?dashboard=${dashboardId}`
    )
        .then((response) => {
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            return response.json();
        })
        .then((data) => {
            if (data.success) {
                renderDashboard(dashboardId, data.data);
            } else {
                handleApiError(data.message || 'Unknown error occurred');
            }
        })
        .catch((error) => {
            handleApiError(error.message);
        });
}

/**
 * Handle API error
 *
 * @param {string} errorMessage - The error message to display
 */
function handleApiError(errorMessage) {
    const contentBody = document.querySelector('.content-body');

    if (errorMessage.includes('403') || errorMessage.includes('permission')) {
        // Permission error
        contentBody.innerHTML = `
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Access Denied:</strong> You don't have permission to view this dashboard.
            </div>
            <div class="text-center py-4">
                <i class="fas fa-lock fa-5x text-muted mb-3"></i>
                <h4>Restricted Access</h4>
                <p class="text-muted">Please contact an administrator if you need access to this section.</p>
            </div>
        `;
    } else {
        // Generic error
        contentBody.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Error:</strong> ${errorMessage}
            </div>
            <div class="text-center py-4">
                <button class="btn btn-outline-primary" onclick="location.reload()">
                    <i class="fas fa-sync-alt me-2"></i> Retry
                </button>
            </div>
        `;
    }
}

/**
 * Render dashboard content based on the dashboard ID and data
 *
 * @param {string} dashboardId - The ID of the dashboard to render
 * @param {Object} dashboardData - The data to render in the dashboard
 */
function renderDashboard(dashboardId, dashboardData) {
    const contentBody = document.querySelector('.content-body');

    switch (dashboardId) {
        case 'authentication-dashboard':
            renderAuthenticationDashboard(contentBody, dashboardData);
            break;
        case 'access-control-dashboard':
            renderAccessControlDashboard(contentBody, dashboardData);
            break;
        case 'session-dashboard':
            renderSessionDashboard(contentBody, dashboardData);
            break;
        case 'audit-dashboard':
            renderAuditDashboard(contentBody, dashboardData);
            break;
        default:
            contentBody.innerHTML = '<div class="alert alert-danger">Unknown dashboard type</div>';
    }
}

/**
 * Render the Authentication Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderAuthenticationDashboard(container, data) {
    let html = `
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Failed Logins Today</h6>
                                <h3 class="mb-0">${data.failedLoginsToday}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">2FA Enabled Users</h6>
                                <h3 class="mb-0">${data.twoFactorUsers}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-shield-alt text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Locked Accounts</h6>
                                <h3 class="mb-0">${data.lockedAccounts}</h3>
                            </div>
                            <div class="rounded bg-danger bg-opacity-10 p-3">
                                <i class="fas fa-user-lock text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Password Resets</h6>
                                <h3 class="mb-0">${data.passwordResets}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-key text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Password Policy Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Password Policy</h5>
            </div>
            <div class="card-body">
                <form id="passwordPolicyForm">
                    <div class="mb-3">
                        <label for="minPasswordLength" class="form-label">Minimum Password Length</label>
                        <input type="number" class="form-control" id="minPasswordLength" value="${data.passwordPolicy.minLength}" min="6" max="20">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Requirements</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="requireUppercase" ${data.passwordPolicy.requireUppercase ? 'checked' : ''}>
                            <label class="form-check-label" for="requireUppercase">Require at least one uppercase letter</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="requireLowercase" ${data.passwordPolicy.requireLowercase ? 'checked' : ''}>
                            <label class="form-check-label" for="requireLowercase">Require at least one lowercase letter</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="requireNumbers" ${data.passwordPolicy.requireNumbers ? 'checked' : ''}>
                            <label class="form-check-label" for="requireNumbers">Require at least one number</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="requireSpecialChars" ${data.passwordPolicy.requireSpecialChars ? 'checked' : ''}>
                            <label class="form-check-label" for="requireSpecialChars">Require at least one special character</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="passwordExpiry" class="form-label">Password Expiry (days)</label>
                        <input type="number" class="form-control" id="passwordExpiry" value="${data.passwordPolicy.expiryDays}" min="0" max="365">
                        <div class="form-text">Set to 0 for no expiration.</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Password Policy</button>
                </form>
            </div>
        </div>
        
        <!-- Login Security Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Login Security</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="maxLoginAttempts" class="form-label">Maximum Login Attempts</label>
                    <input type="number" class="form-control" id="maxLoginAttempts" value="${data.loginSecurity.maxAttempts}" min="1" max="10">
                    <div class="form-text">Number of failed attempts before account is temporarily locked.</div>
                </div>
                <div class="mb-3">
                    <label for="lockoutDuration" class="form-label">Account Lockout Duration (minutes)</label>
                    <input type="number" class="form-control" id="lockoutDuration" value="${data.loginSecurity.lockoutDuration}" min="5" max="1440">
                </div>
                <div class="mb-3">
                    <label class="form-label">Two-Factor Authentication</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="require2FA" ${data.loginSecurity.require2FA ? 'checked' : ''}>
                        <label class="form-check-label" for="require2FA">Require 2FA for all administrators</label>
                    </div>
                </div>
                <button type="button" class="btn btn-primary">Save Login Security Settings</button>
            </div>
        </div>
    `;

    container.innerHTML = html;
}

/**
 * Render the Access Control Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderAccessControlDashboard(container, data) {
    let html = `
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Roles</h6>
                                <h3 class="mb-0">${data.totalRoles}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-user-tag text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Permissions</h6>
                                <h3 class="mb-0">${data.totalPermissions}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-key text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Permission Changes</h6>
                                <h3 class="mb-0">${data.permissionChanges}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-exchange-alt text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Admin Users</h6>
                                <h3 class="mb-0">${data.adminUsers}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-user-shield text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Role Permissions Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Role Permissions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Permission</th>
                                ${data.roles.map((role) => `<th>${role}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add rows for each permission
    data.permissions.forEach((permission) => {
        html += `
            <tr>
                <td>${permission.name}</td>
                ${data.roles
                    .map((role) => {
                        const hasPermission = permission.roleAccess[role.toLowerCase()];
                        const isDisabled =
                            permission.criticalForRole &&
                            permission.criticalForRole.includes(role.toLowerCase());
                        return `<td><input type="checkbox" class="form-check-input" ${hasPermission ? 'checked' : ''} ${isDisabled ? 'disabled' : ''}></td>`;
                    })
                    .join('')}
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-primary mt-3">Save Permission Settings</button>
            </div>
        </div>
        
        <!-- Recent Permission Changes -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Recent Permission Changes</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="table-light">
                            <tr>
                                <th>Changed By</th>
                                <th>Role</th>
                                <th>Permission</th>
                                <th>Change</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add rows for each change
    data.recentChanges.forEach((change) => {
        html += `
            <tr>
                <td>${change.user}</td>
                <td>${change.role}</td>
                <td>${change.permission}</td>
                <td>${change.change}</td>
                <td>${change.date}</td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    container.innerHTML = html;
}

/**
 * Render the Session Management Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderSessionDashboard(container, data) {
    let html = `
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Active Sessions</h6>
                                <h3 class="mb-0">${data.activeSessions}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-users text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Logged In Admins</h6>
                                <h3 class="mb-0">${data.loggedInAdmins}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-user-shield text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Avg. Session Length</h6>
                                <h3 class="mb-0">${data.avgSessionLength} mins</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-clock text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Session Timeouts</h6>
                                <h3 class="mb-0">${data.sessionTimeouts}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-hourglass-end text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Session Settings Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Session Settings</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="sessionTimeout" class="form-label">Session Timeout (minutes)</label>
                    <input type="number" class="form-control" id="sessionTimeout" value="${data.sessionSettings.timeout}" min="5" max="240">
                    <div class="form-text">Users will be automatically logged out after this period of inactivity.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Concurrent Sessions</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="allowConcurrentSessions" ${data.sessionSettings.allowConcurrentSessions ? 'checked' : ''}>
                        <label class="form-check-label" for="allowConcurrentSessions">Allow users to be logged in from multiple devices</label>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Force Logout</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="forceLogoutOnPasswordChange" ${data.sessionSettings.forceLogoutOnPasswordChange ? 'checked' : ''}>
                        <label class="form-check-label" for="forceLogoutOnPasswordChange">Force logout on password change</label>
                    </div>
                </div>
                <button type="button" class="btn btn-primary">Save Session Settings</button>
            </div>
        </div>
        
        <!-- Active Sessions Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Active Sessions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>IP Address</th>
                                <th>Device</th>
                                <th>Login Time</th>
                                <th>Last Activity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add rows for each session
    data.sessions.forEach((session) => {
        html += `
            <tr>
                <td>${session.user}</td>
                <td>${session.ipAddress}</td>
                <td>${session.device}</td>
                <td>${session.loginTime}</td>
                <td>${session.lastActivity}</td>
                <td><button class="btn btn-sm btn-danger">Terminate</button></td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-danger mt-3">Terminate All Sessions</button>
            </div>
        </div>
    `;

    container.innerHTML = html;
}

/**
 * Render the Audit Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderAuditDashboard(container, data) {
    let html = `
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Events</h6>
                                <h3 class="mb-0">${data.totalEvents}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-clipboard-list text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Events Today</h6>
                                <h3 class="mb-0">${data.eventsToday}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-calendar-day text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Error Events</h6>
                                <h3 class="mb-0">${data.errorEvents}</h3>
                            </div>
                            <div class="rounded bg-danger bg-opacity-10 p-3">
                                <i class="fas fa-exclamation-triangle text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">System Changes</h6>
                                <h3 class="mb-0">${data.systemChanges}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-cogs text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audit Settings Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Audit Settings</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Audit Logging</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="enableAuditLogging" ${data.auditSettings.enableAuditLogging ? 'checked' : ''}>
                        <label class="form-check-label" for="enableAuditLogging">Enable audit logging</label>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Events to Log</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="logLogins" ${data.auditSettings.eventsToLog.includes('logins') ? 'checked' : ''}>
                        <label class="form-check-label" for="logLogins">User logins and logouts</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="logFailedLogins" ${data.auditSettings.eventsToLog.includes('failedLogins') ? 'checked' : ''}>
                        <label class="form-check-label" for="logFailedLogins">Failed login attempts</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="logDataChanges" ${data.auditSettings.eventsToLog.includes('dataChanges') ? 'checked' : ''}>
                        <label class="form-check-label" for="logDataChanges">Data changes (create, update, delete)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="logSettingsChanges" ${data.auditSettings.eventsToLog.includes('settingsChanges') ? 'checked' : ''}>
                        <label class="form-check-label" for="logSettingsChanges">System settings changes</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="logUserManagement" ${data.auditSettings.eventsToLog.includes('userManagement') ? 'checked' : ''}>
                        <label class="form-check-label" for="logUserManagement">User management actions</label>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="logRetention" class="form-label">Log Retention Period (days)</label>
                    <input type="number" class="form-control" id="logRetention" value="${data.auditSettings.retentionDays}" min="30" max="365">
                </div>
                <button type="button" class="btn btn-primary">Save Audit Settings</button>
            </div>
        </div>
        
        <!-- Recent Audit Logs Card -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Audit Logs</h5>
                <div>
                    <button class="btn btn-sm btn-outline-secondary me-2">Export Logs</button>
                    <button class="btn btn-sm btn-outline-secondary">Filter</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>IP Address</th>
                                <th>Action</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add rows for each audit log
    data.auditLogs.forEach((log) => {
        html += `
            <tr>
                <td>${log.timestamp}</td>
                <td>${log.user}</td>
                <td>${log.ipAddress}</td>
                <td>${log.action}</td>
                <td>${log.details}</td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div>Showing 1-${data.auditLogs.length} of ${data.totalEvents} entries</div>
                    <nav>
                        <ul class="pagination mb-0">
                            <li class="page-item disabled"><a class="page-link" href="#">Previous</a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">3</a></li>
                            <li class="page-item"><a class="page-link" href="#">Next</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    `;

    container.innerHTML = html;
}
