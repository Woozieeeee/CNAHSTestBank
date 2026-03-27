// Initialize charts when the document is ready
document.addEventListener('DOMContentLoaded', function() {
    initActivityChart();
    initDistributionChart();
    initDateRangePicker();
    initRefreshButton();
    initExportButton();
});

// Initialize the activity trends chart
function initActivityChart() {
    const ctx = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Active Users',
                data: [1200, 1350, 1250, 1420, 1550, 1350, 1247],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Tests Taken',
                data: [750, 820, 890, 925, 880, 810, 856],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        drawBorder: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Initialize the test distribution chart
function initDistributionChart() {
    const ctx = document.getElementById('distributionChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Practice Tests', 'Quizzes', 'Final Exams', 'Mock Tests'],
            datasets: [{
                data: [45, 25, 20, 10],
                backgroundColor: [
                    '#3b82f6',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            cutout: '70%'
        }
    });
}

// Initialize date range picker
function initDateRangePicker() {
    const dateButtons = document.querySelectorAll('.btn-group .btn');
    dateButtons.forEach(button => {
        button.addEventListener('click', function() {
            dateButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            updateDateRange(this.textContent.toLowerCase());
        });
    });
}

// Update analytics based on selected date range
function updateDateRange(range) {
    // This would be implemented to fetch and update data based on the selected range
    console.log('Updating data for range:', range);
    
    // Simulate data update
    const loadingToast = showToast('Loading updated data...', 'info');
    
    setTimeout(() => {
        loadingToast.hide();
        showToast('Data updated successfully', 'success');
    }, 1000);
}

// Initialize refresh button
function initRefreshButton() {
    const refreshBtn = document.querySelector('button i.fa-sync-alt').parentElement;
    refreshBtn.addEventListener('click', function() {
        const icon = this.querySelector('i');
        icon.classList.add('fa-spin');
        this.disabled = true;
        
        // Simulate refresh
        setTimeout(() => {
            icon.classList.remove('fa-spin');
            this.disabled = false;
            showToast('Dashboard refreshed', 'success');
        }, 1500);
    });
}

// Initialize export button
function initExportButton() {
    const exportBtn = document.querySelector('button i.fa-download').parentElement;
    exportBtn.addEventListener('click', function() {
        // This would be implemented to generate and download reports
        showToast('Preparing export...', 'info');
        
        setTimeout(() => {
            showToast('Report exported successfully', 'success');
        }, 1500);
    });
}

// Show toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    const container = document.createElement('div');
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.appendChild(toast);
    document.body.appendChild(container);
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => {
        container.remove();
    });
    
    return bsToast;
}

// Fetch analytics data from the server
function fetchAnalyticsData() {
    // This would be implemented to fetch real data from the backend
    return new Promise((resolve) => {
        setTimeout(() => {
            resolve({
                activeUsers: 1247,
                testsCompleted: 856,
                avgScore: 76,
                systemLoad: 42,
                trends: {
                    users: [1200, 1350, 1250, 1420, 1550, 1350, 1247],
                    tests: [750, 820, 890, 925, 880, 810, 856]
                },
                distribution: [45, 25, 20, 10]
            });
        }, 1000);
    });
}

// Update performance metrics table
function updatePerformanceTable(data) {
    const tbody = document.querySelector('.data-table tbody');
    const rows = tbody.querySelectorAll('tr');
    
    rows.forEach(row => {
        const metric = row.cells[0].textContent;
        const currentValue = parseFloat(row.cells[1].textContent);
        const previousValue = parseFloat(row.cells[2].textContent);
        const change = ((currentValue - previousValue) / previousValue * 100).toFixed(1);
        const isImprovement = metric === 'Response Time' ? change < 0 : change > 0;
        
        row.cells[3].innerHTML = `<span class="text-${isImprovement ? 'success' : 'danger'}">${isImprovement ? '↓' : '↑'} ${Math.abs(change)}%</span>`;
    });
}