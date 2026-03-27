document.addEventListener('DOMContentLoaded', function() {
    initializeDatePicker();
    initializeFilters();
    loadAuditLogs();
    setupEventListeners();
});

function initializeDatePicker() {
    flatpickr('#dateRange', {
        mode: 'range',
        dateFormat: 'Y-m-d',
        defaultDate: [new Date().setDate(new Date().getDate() - 7), new Date()],
        maxDate: 'today'
    });
}

function initializeFilters() {
    const filters = ['logLevel', 'userFilter', 'actionFilter'];
    filters.forEach(filter => {
        document.getElementById(filter).addEventListener('change', loadAuditLogs);
    });
}

function setupEventListeners() {
    document.getElementById('refreshLogs').addEventListener('click', loadAuditLogs);
    document.getElementById('exportLogs').addEventListener('click', exportLogs);
    document.getElementById('dateRange').addEventListener('change', loadAuditLogs);
}

function loadAuditLogs() {
    const dateRange = document.getElementById('dateRange').value;
    const logLevel = document.getElementById('logLevel').value;
    const userFilter = document.getElementById('userFilter').value;
    const actionFilter = document.getElementById('actionFilter').value;

    // Simulate API call with mock data for demonstration
    const mockLogs = generateMockLogs();
    displayLogs(filterLogs(mockLogs, { dateRange, logLevel, userFilter, actionFilter }));
}

function generateMockLogs() {
    const actions = ['Login', 'Logout', 'Create Question', 'Edit Question', 'Delete Question', 'View Report'];
    const users = ['admin@example.com', 'teacher1@school.edu', 'moderator@test.com'];
    const levels = ['info', 'warning', 'error', 'success'];

    return Array.from({ length: 20 }, (_, i) => ({
        id: i + 1,
        timestamp: new Date(Date.now() - Math.random() * 7 * 24 * 60 * 60 * 1000).toISOString(),
        user: users[Math.floor(Math.random() * users.length)],
        action: actions[Math.floor(Math.random() * actions.length)],
        level: levels[Math.floor(Math.random() * levels.length)],
        details: 'Operation completed successfully'
    }));
}

function filterLogs(logs, filters) {
    return logs.filter(log => {
        if (filters.logLevel !== 'all' && log.level !== filters.logLevel) return false;
        if (filters.userFilter && !log.user.toLowerCase().includes(filters.userFilter.toLowerCase())) return false;
        if (filters.actionFilter && !log.action.toLowerCase().includes(filters.actionFilter.toLowerCase())) return false;
        return true;
    });
}

function displayLogs(logs) {
    const logEntries = document.getElementById('logEntries');
    const totalEntries = document.getElementById('totalEntries');
    
    logEntries.innerHTML = logs.map(log => `
        <div class="log-entry ${log.level}">
            <div class="d-flex justify-content-between">
                <span class="log-timestamp">${formatDate(log.timestamp)}</span>
                <span class="badge bg-${getBadgeColor(log.level)}">${log.level.toUpperCase()}</span>
            </div>
            <div class="mt-2">
                <span class="log-user">${log.user}</span>
                <span class="log-action"> - ${log.action}</span>
            </div>
            <div class="text-muted small mt-1">${log.details}</div>
        </div>
    `).join('');

    totalEntries.textContent = `Showing ${logs.length} entries`;
}

function getBadgeColor(level) {
    const colors = {
        info: 'primary',
        warning: 'warning',
        error: 'danger',
        success: 'success'
    };
    return colors[level] || 'secondary';
}

function formatDate(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric', 
        hour: '2-digit', 
        minute: '2-digit',
        second: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

function exportLogs() {
    const dateRange = document.getElementById('dateRange').value;
    const logLevel = document.getElementById('logLevel').value;
    const userFilter = document.getElementById('userFilter').value;
    const actionFilter = document.getElementById('actionFilter').value;

    // Simulate export functionality
    const mockLogs = generateMockLogs();
    const filteredLogs = filterLogs(mockLogs, { dateRange, logLevel, userFilter, actionFilter });
    
    // Convert logs to CSV format
    const csvContent = 'data:text/csv;charset=utf-8,' + 
        'Timestamp,User,Action,Level,Details\n' +
        filteredLogs.map(log => {
            return `${log.timestamp},${log.user},${log.action},${log.level},${log.details}`;
        }).join('\n');

    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `audit_logs_${new Date().toISOString().split('T')[0]}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}