/**
 * Faculty Dashboard Stats Loader
 * Fetches and displays real-time statistics
 */

(function () {
    'use strict';

    // Configuration
    const CONFIG = {
        statsRefreshInterval: 30000, // 30 seconds
        apiEndpoint: '/NewFolder/faculty/backend/api/faculty_stats.php'
    };

    // State
    let statsCache = null;
    let statsLastFetch = 0;

    /**
     * Initialize Dashboard Stats
     */
    function initDashboardStats() {
        console.log('[DashboardStats] Initializing...');

        // Load stats immediately
        loadStats();

        // Set up auto-refresh
        setInterval(loadStats, CONFIG.statsRefreshInterval);

        // Click to open breakdown modal
        document.addEventListener('click', async (e) => {
            const t = e.target;
            const isTotal =
                t &&
                (t.id === 'total-students' ||
                    t.id === 'sidebar-total-students' ||
                    (t.closest &&
                        (t.closest('#total-students') || t.closest('#sidebar-total-students'))));
            if (!isTotal) return;
            try {
                const res = await fetch(CONFIG.apiEndpoint, {
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                const data = await res.json();
                if (!data.success) return;
                showBreakdownModal(data.breakdown || [], data.stats || {});
            } catch (_) {}
        });
    }

    /**
     * Load Stats from API
     */
    async function loadStats() {
        const now = Date.now();

        // Use cache if recent (within 5 seconds)
        if (statsCache && now - statsLastFetch < 5000) {
            updateStatsUI(statsCache);
            return;
        }

        // Loading indicators
        const totalStudentsEl = document.querySelector('#total-students');
        if (totalStudentsEl) {
            totalStudentsEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }
        const sidebarTotalStudentsEl = document.querySelector('#sidebar-total-students');
        if (sidebarTotalStudentsEl) {
            sidebarTotalStudentsEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        try {
            console.log('[DashboardStats] Fetching stats...');

            // Get section_id from URL
            const urlParams = new URLSearchParams(window.location.search);
            const sectionId = urlParams.get('section_id');

            // Fetch stats from API with cache busting
            const cacheBuster = new Date().getTime();
            let fetchUrl = `${CONFIG.apiEndpoint}?_=${cacheBuster}`;
            if (sectionId) {
                fetchUrl += `&section_id=${sectionId}`;
            }

            const response = await fetch(fetchUrl, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    Pragma: 'no-cache'
                },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            console.log('[DashboardStats] API Response:', data);

            if (data.success) {
                console.log('[DashboardStats] Stats received:', data.stats);
                statsCache = data.stats;
                statsLastFetch = now;
                updateStatsUI(data.stats);
            } else {
                throw new Error(data.message || 'Failed to load stats');
            }
        } catch (error) {
            console.error('[DashboardStats] Error loading stats:', error);
            // Keep existing values on error
            const lastUpdatedEl = document.querySelector('#students-last-updated');
            if (lastUpdatedEl) lastUpdatedEl.textContent = 'Error fetching';
        }
    }

    /**
     * Update Stats UI
     */
    function updateStatsUI(stats) {
        console.log('[DashboardStats] Updating UI with stats:', stats);

        // Update Total Students (Dashboard)
        const totalStudentsEl = document.querySelector('#total-students');
        if (totalStudentsEl) {
            // Fix: 0 is a valid value, don't treat it as falsy
            totalStudentsEl.textContent =
                stats.total_students !== null && stats.total_students !== undefined
                    ? stats.total_students
                    : '--';
            console.log('[DashboardStats] Set Total Students to:', stats.total_students);
        }

        // Update Total Students (Sidebar)
        const sidebarTotalStudentsEl = document.querySelector('#sidebar-total-students');
        if (sidebarTotalStudentsEl) {
            sidebarTotalStudentsEl.textContent =
                stats.total_students !== null && stats.total_students !== undefined
                    ? stats.total_students
                    : '--';
            console.log('[DashboardStats] Set Sidebar Total Students to:', stats.total_students);
        }

        const lastUpdatedEl = document.querySelector('#students-last-updated');
        if (lastUpdatedEl) {
            lastUpdatedEl.textContent = stats.timestamp || '';
        }

        // Update Recent Students
        const recentStudentsEl = document.querySelector('#recent-students');
        if (recentStudentsEl) {
            const recentText =
                stats.recent_students !== null && stats.recent_students !== undefined
                    ? `${stats.recent_students} new this semester`
                    : 'No new students';
            recentStudentsEl.innerHTML = `<i class="fas fa-arrow-up text-success me-1"></i> ${recentText}`;
            console.log('[DashboardStats] Set Recent Students to:', stats.recent_students);
        }

        // Update Active Tests (Dashboard)
        const activeExamsEl = document.querySelector('#active-exams');
        if (activeExamsEl) {
            activeExamsEl.textContent =
                stats.active_exams !== null && stats.active_exams !== undefined
                    ? stats.active_exams
                    : '--';
            console.log('[DashboardStats] Set Active Exams to:', stats.active_exams);
        }

        // Update Active Exams (Sidebar)
        const sidebarActiveExamsEl = document.querySelector('#sidebar-active-exams');
        if (sidebarActiveExamsEl) {
            sidebarActiveExamsEl.textContent =
                stats.active_exams !== null && stats.active_exams !== undefined
                    ? stats.active_exams
                    : '--';
            console.log('[DashboardStats] Set Sidebar Active Exams to:', stats.active_exams);
        }

        // Update Pending Violations (Dashboard)
        const pendingViolationsEl = document.querySelector('#pending-violations');
        if (pendingViolationsEl) {
            pendingViolationsEl.textContent =
                stats.pending_violations !== null && stats.pending_violations !== undefined
                    ? stats.pending_violations
                    : '--';
            console.log('[DashboardStats] Set Pending Violations to:', stats.pending_violations);
        }

        // Update Pending Violations (Sidebar)
        const sidebarPendingViolationsEl = document.querySelector('#sidebar-pending-violations');
        if (sidebarPendingViolationsEl) {
            sidebarPendingViolationsEl.textContent =
                stats.pending_violations !== null && stats.pending_violations !== undefined
                    ? stats.pending_violations
                    : '--';
            console.log(
                '[DashboardStats] Set Sidebar Pending Violations to:',
                stats.pending_violations
            );
        }
    }

    function showBreakdownModal(breakdown, stats) {
        let modal = document.getElementById('studentsBreakdownModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'studentsBreakdownModal';
            modal.className = 'modal fade';
            modal.innerHTML = `
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title"><i class="fas fa-user-graduate me-2"></i>Students by Section</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <div><strong>Total:</strong> <span id="modal-total-students">${stats.total_students ?? '--'}</span></div>
                    <div class="text-muted small"><i class="fas fa-clock me-1"></i><span id="modal-last-updated">${stats.timestamp || ''}</span></div>
                  </div>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead class="table-light">
                        <tr>
                          <th>Section</th>
                          <th class="text-end">Students</th>
                        </tr>
                      </thead>
                      <tbody id="modal-breakdown-body"></tbody>
                    </table>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
              </div>
            </div>`;
            document.body.appendChild(modal);
        }
        const tbody = modal.querySelector('#modal-breakdown-body');
        tbody.innerHTML = '';
        if (!breakdown || breakdown.length === 0) {
            tbody.innerHTML =
                '<tr><td colspan="2" class="text-center text-muted">No enrolled students found</td></tr>';
        } else {
            breakdown.forEach((row) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${row.section_label ?? 'Section ' + row.section_id}</td><td class="text-end">${row.student_count ?? 0}</td>`;
                tbody.appendChild(tr);
            });
        }
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboardStats);
    } else {
        initDashboardStats();
    }

    // Expose for debugging
    window.DashboardStats = {
        loadStats,
        getCache: () => statsCache
    };
})();
