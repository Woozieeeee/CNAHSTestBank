/**
 * Access Control Dashboard Management
 * This file handles the tab switching and dashboard loading for the access control interface
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize tabs
    initializeTabs();

    // Load default dashboard (first tab)
    loadTabDashboard('permissions');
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
    sessionStorage.setItem('activeAccessControlTab', tabId);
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
        permissions: 'permissions-dashboard',
        roles: 'roles-dashboard',
        resources: 'resources-dashboard',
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
        `/NewFolder/admin/backend/api/access_control_dashboards.php?dashboard=${dashboardId}`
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
        case 'permissions-dashboard':
            renderPermissionsDashboard(contentBody, dashboardData);
            break;
        case 'roles-dashboard':
            renderRolesDashboard(contentBody, dashboardData);
            break;
        case 'resources-dashboard':
            renderResourcesDashboard(contentBody, dashboardData);
            break;
        case 'audit-dashboard':
            renderAuditDashboard(contentBody, dashboardData);
            break;
        default:
            contentBody.innerHTML = '<div class="alert alert-danger">Unknown dashboard type</div>';
    }
}

/**
 * Render the Permissions Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderPermissionsDashboard(container, data) {
    // Permissions dashboard HTML
    let html = `
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Permissions</h6>
                                <h3 class="mb-0">${data.totalPermissions}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-key text-primary"></i>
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
                                <h6 class="text-muted mb-1">Permission Sets</h6>
                                <h3 class="mb-0">${data.permissionSets}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-layer-group text-success"></i>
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
                                <h6 class="text-muted mb-1">Recent Changes</h6>
                                <h3 class="mb-0">${data.recentChanges}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-history text-info"></i>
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
                                <h6 class="text-muted mb-1">Permission Groups</h6>
                                <h3 class="mb-0">${data.permissionGroups}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-object-group text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Permission Matrix -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Permission Matrix</h5>
                <div>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addPermissionModal">
                        <i class="fas fa-plus me-1"></i> Add Permission
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover permission-matrix-table">
                        <thead class="table-light">
                            <tr>
                                <th>Resource</th>
                                ${data.roles.map((role) => `<th>${role}</th>`).join('')}
                                <th>Last Modified</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add rows for each resource
    data.permissionMatrix.forEach((resource) => {
        html += `
            <tr>
                <td>${resource.name}</td>
                ${data.roles
                    .map((role) => {
                        const permission = resource.permissions[role.toLowerCase()];
                        return `<td><span class="permission-badge ${permission.toLowerCase()}">${permission}</span></td>`;
                    })
                    .join('')}
                <td>${resource.lastModified}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></button>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted">Showing ${data.permissionMatrix.length} of ${data.totalPermissions} resources</span>
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item">
                                <a class="page-link" href="#">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    `;

    // Set the HTML content
    container.innerHTML = html;
}

/**
 * Render the Roles Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderRolesDashboard(container, data) {
    // Roles dashboard HTML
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
                                <h6 class="text-muted mb-1">Custom Roles</h6>
                                <h3 class="mb-0">${data.customRoles}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-user-cog text-success"></i>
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
                                <h6 class="text-muted mb-1">Role Assignments</h6>
                                <h3 class="mb-0">${data.roleAssignments}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-user-check text-info"></i>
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
                                <h6 class="text-muted mb-1">Role Hierarchies</h6>
                                <h3 class="mb-0">${data.roleHierarchies}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-sitemap text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Roles List -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">System Roles</h5>
                <div>
                    <button class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i> Add Role
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
    `;

    // Add role cards
    data.roles.forEach((role) => {
        html += `
            <div class="col-md-4 mb-3">
                <div class="card role-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">${role.name}</h5>
                            <span class="badge ${role.isCustom ? 'bg-primary' : 'bg-secondary'}">${role.isCustom ? 'Custom' : 'System'}</span>
                        </div>
                        <p class="card-text text-muted">${role.description}</p>
                        <div class="mb-3">
                            <small class="text-muted">Access Level: ${role.accessLevel}</small>
                            <div class="progress mt-1" style="height: 5px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: ${role.accessLevelPercentage}%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted">Users: ${role.userCount}</small>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-sm btn-outline-primary me-2"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn btn-sm btn-outline-danger" ${role.isSystem ? 'disabled' : ''}><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    html += `
                </div>
            </div>
        </div>

        <!-- Role Hierarchy -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Role Hierarchy</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-center">
                    <div class="role-hierarchy-chart">
                        <!-- Role hierarchy chart would be rendered here using a library like D3.js -->
                        <div class="text-center">
                            <img src="/NewFolder/super_admin/frontend/images/role-hierarchy-placeholder.png" alt="Role Hierarchy" class="img-fluid" style="max-height: 300px;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Set the HTML content
    container.innerHTML = html;
}

/**
 * Render the Resources Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderResourcesDashboard(container, data) {
    // Resources dashboard HTML
    let html = `
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Resources</h6>
                                <h3 class="mb-0">${data.totalResources}</h3>
                            </div>
                            <div class="rounded bg-primary bg-opacity-10 p-3">
                                <i class="fas fa-database text-primary"></i>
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
                                <h6 class="text-muted mb-1">Resource Categories</h6>
                                <h3 class="mb-0">${data.resourceCategories}</h3>
                            </div>
                            <div class="rounded bg-success bg-opacity-10 p-3">
                                <i class="fas fa-folder text-success"></i>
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
                                <h6 class="text-muted mb-1">Access Controlled</h6>
                                <h3 class="mb-0">${data.accessControlledResources}</h3>
                            </div>
                            <div class="rounded bg-info bg-opacity-10 p-3">
                                <i class="fas fa-lock text-info"></i>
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
                                <h6 class="text-muted mb-1">Public Resources</h6>
                                <h3 class="mb-0">${data.publicResources}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-unlock text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resources List -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">System Resources</h5>
                <div>
                    <button class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i> Add Resource
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Resource</th>
                                <th>Category</th>
                                <th>Access Type</th>
                                <th>Roles with Access</th>
                                <th>Last Modified</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add resource rows
    data.resources.forEach((resource) => {
        html += `
            <tr>
                <td>${resource.name}</td>
                <td>${resource.category}</td>
                <td><span class="badge bg-${resource.accessType === 'Public' ? 'success' : 'primary'}">${resource.accessType}</span></td>
                <td>${resource.rolesWithAccess.join(', ')}</td>
                <td>${resource.lastModified}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted">Showing ${data.resources.length} of ${data.totalResources} resources</span>
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item">
                                <a class="page-link" href="#">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Resource Categories -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Resource Categories</h5>
            </div>
            <div class="card-body">
                <div class="row">
    `;

    // Add category cards
    data.categories.forEach((category) => {
        html += `
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">${category.name}</h5>
                        <p class="text-muted">${category.description}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-primary">${category.resourceCount} Resources</span>
                            <button class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    html += `
                </div>
            </div>
        </div>
    `;

    // Set the HTML content
    container.innerHTML = html;
}

/**
 * Render the Audit Dashboard
 *
 * @param {HTMLElement} container - The container to render into
 * @param {Object} data - The data to render
 */
function renderAuditDashboard(container, data) {
    // Audit dashboard HTML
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
                                <h6 class="text-muted mb-1">Permission Changes</h6>
                                <h3 class="mb-0">${data.permissionChanges}</h3>
                            </div>
                            <div class="rounded bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-key text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audit Trail -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Audit Trail</h5>
                <div>
                    <button class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <button class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Resource</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
    `;

    // Add audit trail events
    data.auditEvents.forEach((event) => {
        html += `
            <tr>
                <td>${event.timestamp}</td>
                <td>${event.user}</td>
                <td>${event.action}</td>
                <td>${event.resource}</td>
                <td>${event.details}</td>
                <td>${event.ipAddress}</td>
                <td>
                    <span class="badge bg-${event.status === 'Success' ? 'success' : event.status === 'Warning' ? 'warning' : 'danger'}">
                        ${event.status}
                    </span>
                </td>
            </tr>
        `;
    });

    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted">Showing ${data.auditEvents.length} of ${data.totalEvents} events</span>
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">3</a></li>
                            <li class="page-item">
                                <a class="page-link" href="#">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Activity Chart -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">System Activity</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 300px;">
                    <!-- Chart would be rendered here using Chart.js or similar -->
                    <div class="text-center">
                        <img src="/NewFolder/super_admin/frontend/images/audit-chart-placeholder.png" alt="Activity Chart" class="img-fluid" style="max-height: 280px;">
                    </div>
                </div>
            </div>
        </div>
    `;

    // Set the HTML content
    container.innerHTML = html;
}
