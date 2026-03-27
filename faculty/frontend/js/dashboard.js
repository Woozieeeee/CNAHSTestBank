console.log('[Dashboard] Script loaded at:', new Date().toISOString());

const RECENT_ACTIVITY_ENDPOINT = '/NewFolder/faculty/backend/api/dashboard_activity.php';
let currentPage = 1;
let itemsPerPage = 9;
let totalItems = 0;

function setTimelineState(content) {
    const timeline = document.getElementById('recentActivityTimeline');
    if (timeline) {
        timeline.innerHTML = content;
    }
}

function renderTimelinePlaceholder(type, message) {
    const iconMap = {
        loading: 'fas fa-spinner fa-spin text-primary',
        empty: 'fas fa-inbox text-muted',
        error: 'fas fa-exclamation-triangle text-danger'
    };

    const iconClass = iconMap[type] || iconMap.loading;
    setTimelineState(`
        <div class="text-center py-5">
            <i class="${iconClass}" style="font-size:2.5rem;"></i>
            <p class="text-muted mt-3 mb-0">${message}</p>
        </div>
    `);
}

function formatRelativeTime(isoString) {
    if (!isoString) return 'Just now';
    const timestamp = new Date(isoString);
    if (Number.isNaN(timestamp.getTime())) return 'Just now';

    const seconds = Math.floor((Date.now() - timestamp.getTime()) / 1000);
    if (seconds < 60) return 'Just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes} minute${minutes === 1 ? '' : 's'} ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours} hour${hours === 1 ? '' : 's'} ago`;
    const days = Math.floor(hours / 24);
    if (days === 1) return 'Yesterday';
    if (days < 7) return `${days} days ago`;
    return timestamp.toLocaleDateString();
}

function buildActivityBadge(activity) {
    if (!activity.badge) return '';
    return `<span class="activity-badge new">${activity.badge}</span>`;
}

function buildActivityItem(activity) {
    const typeClass = activity.type || 'info';
    const iconClass = activity.icon || 'fa-info-circle';
    const title = activity.title || 'Recent activity';
    const description = activity.description || 'No description available';
    const ago = formatRelativeTime(activity.timestamp);

    return `
        <div class="activity-item">
            <div class="activity-icon ${typeClass}">
                <i class="fas ${iconClass}"></i>
            </div>
            <div class="activity-content">
                <div class="activity-title">
                    ${title}
                    ${buildActivityBadge(activity)}
                </div>
                <div class="activity-description">${description}</div>
                <div class="activity-time">
                    <i class="fas fa-clock"></i>
                    ${ago}
                </div>
            </div>
        </div>
    `;
}

function displayActivities(activities) {
    const timeline = document.getElementById('recentActivityTimeline');
    if (!timeline) {
        console.error('[Dashboard] Timeline element not found in displayActivities!');
        return;
    }

    if (!activities.length) {
        renderTimelinePlaceholder('empty', 'No recent activities yet');
        return;
    }

    timeline.innerHTML = activities.map(buildActivityItem).join('');
}

async function loadRecentActivities() {
    const timeline = document.getElementById('recentActivityTimeline');
    if (!timeline) {
        console.error('[Dashboard] Timeline element not found!');
        return;
    }

    renderTimelinePlaceholder('loading', 'Fetching recent activities...');

    try {
        const response = await fetch(
            `${RECENT_ACTIVITY_ENDPOINT}?limit=${itemsPerPage}&page=${currentPage}`,
            {
                credentials: 'include'
            }
        );

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const payload = await response.json();
        if (!payload.success) {
            throw new Error(payload.message || 'Failed to load activity feed');
        }

        displayActivities(payload.activities || []);

        // Update pagination
        totalItems = payload.total || 0;
        if (payload.page) currentPage = payload.page;
        if (payload.limit) itemsPerPage = payload.limit;
        renderPagination(totalItems, currentPage, itemsPerPage);
    } catch (error) {
        console.error('[Dashboard] Failed to load activities:', error);
        renderTimelinePlaceholder(
            'error',
            'Unable to load recent activities. Please try again later.'
        );
    }
}

function renderPagination(total, page, limit) {
    const totalPages = Math.max(1, Math.ceil(total / Math.max(1, limit)));
    const startItem = total === 0 ? 0 : (page - 1) * limit + 1;
    const endItem = Math.min(page * limit, total);
    const infoEl = document.getElementById('activityCountText');
    if (infoEl)
        infoEl.textContent = total
            ? `${startItem} - ${endItem} of ${total} items`
            : '0 - 0 of 0 items';
    const badge = document.getElementById('activityPageBadge');
    if (badge) badge.textContent = String(page);
    const disFirst = page <= 1;
    const disLast = page >= totalPages || totalPages === 0;
    const first = document.getElementById('activityFirst');
    const prev = document.getElementById('activityPrev');
    const next = document.getElementById('activityNext');
    const last = document.getElementById('activityLast');
    [first, prev].forEach((b) => {
        if (b) b.disabled = disFirst;
    });
    [next, last].forEach((b) => {
        if (b) b.disabled = disLast;
    });
}

function setupPaginationListeners() {
    const per = document.getElementById('activityPerPage');
    if (per) {
        per.addEventListener('change', (e) => {
            itemsPerPage = parseInt(e.target.value, 10) || 9;
            currentPage = 1;
            loadRecentActivities();
        });
    }
    const first = document.getElementById('activityFirst');
    if (first)
        first.addEventListener('click', () => {
            currentPage = 1;
            loadRecentActivities();
        });
    const prev = document.getElementById('activityPrev');
    if (prev)
        prev.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadRecentActivities();
            }
        });
    const next = document.getElementById('activityNext');
    if (next)
        next.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(totalItems / Math.max(1, itemsPerPage)));
            if (currentPage < totalPages) {
                currentPage++;
                loadRecentActivities();
            }
        });
    const last = document.getElementById('activityLast');
    if (last)
        last.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(totalItems / Math.max(1, itemsPerPage)));
            if (totalPages > 0) {
                currentPage = totalPages;
                loadRecentActivities();
            }
        });
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function () {
    console.log('[Dashboard] DOM Content Loaded at:', new Date().toISOString());
    console.log('[Dashboard] Document ready state:', document.readyState);

    setupPaginationListeners();

    // Load recent activities
    console.log('[Dashboard] Calling loadRecentActivities()');
    loadRecentActivities();

    // Create chart with green colors (if chart element exists)
    const chartElement = document.getElementById('classPerformanceChart');
    console.log('[Dashboard] Chart element:', chartElement);
    if (chartElement) {
        const ctx = chartElement.getContext('2d');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [
                    'Nursing 201',
                    'Anatomy 202',
                    'Patient Care 301',
                    'Medical Ethics 101',
                    'Healthcare Systems 201'
                ],
                datasets: [
                    {
                        label: 'Passing Rate (%)',
                        data: [92, 85, 78, 65, 88],
                        backgroundColor: [
                            'rgba(0, 87, 63, 0.7)',
                            'rgba(0, 128, 0, 0.7)',
                            'rgba(40, 167, 69, 0.7)',
                            'rgba(76, 187, 23, 0.7)',
                            'rgba(0, 87, 63, 0.7)'
                        ],
                        borderColor: [
                            'rgba(0, 87, 63, 1)',
                            'rgba(0, 128, 0, 1)',
                            'rgba(40, 167, 69, 1)',
                            'rgba(76, 187, 23, 1)',
                            'rgba(0, 87, 63, 1)'
                        ],
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }
});
