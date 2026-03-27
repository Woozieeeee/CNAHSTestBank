/**
 * Recent Activity Loader - shared across pages
 * Auto-injects a floating button if no container exists
 */
(function () {
    'use strict';
    const API = '/NewFolder/shared/api/recent_activity.php';
    const REFRESH_MS = 30000;
    let timer = null;

    function fmtDate(ts) {
        try {
            const d = new Date(ts);
            return d.toLocaleString();
        } catch (_) {
            return ts;
        }
    }

    function render(list, container) {
        if (!container) return;
        if (!list || list.length === 0) {
            container.innerHTML =
                '<div class="text-center text-muted py-3"><i class="fas fa-history me-2"></i>No recent activity</div>';
            return;
        }
        container.innerHTML = list
            .map(
                (a) => `
      <div class="activity-item d-flex align-items-start gap-3 py-2">
        <div class="activity-icon text-${a.color || 'secondary'}"><i class="fas fa-${a.icon || 'bell'}"></i></div>
        <div class="flex-grow-1">
          <div class="activity-title fw-semibold">${escapeHtml(a.title || 'Activity')}</div>
          <div class="activity-desc small text-muted">${escapeHtml(a.description || '')}</div>
          <div class="activity-time small text-secondary"><i class="fas fa-clock me-1"></i>${fmtDate(a.timestamp)}</div>
        </div>
      </div>`
            )
            .join('');
    }

    async function load(container) {
        if (container)
            container.innerHTML =
                '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i></div>';
        try {
            const res = await fetch(API, { credentials: 'same-origin', cache: 'no-store' });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed');
            render(data.activities, container);
            const tsEl = document.getElementById('recent-activity-last-updated');
            if (tsEl) tsEl.textContent = data.timestamp || '';
        } catch (e) {
            if (container)
                container.innerHTML =
                    '<div class="text-center text-danger small">Failed to load activity</div>';
        }
    }

    function ensureFloating() {
        if (document.getElementById('recentActivityFloating')) return;
        const btn = document.createElement('button');
        btn.id = 'recentActivityFloating';
        btn.className = 'btn btn-primary';
        btn.style.position = 'fixed';
        btn.style.bottom = '20px';
        btn.style.right = '20px';
        btn.style.zIndex = '1040';
        btn.innerHTML = '<i class="fas fa-history me-1"></i>Recent Activity';
        btn.addEventListener('click', openModal);
        document.body.appendChild(btn);
    }

    function openModal() {
        let modal = document.getElementById('recentActivityModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'recentActivityModal';
            modal.className = 'modal fade';
            modal.innerHTML = `
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="fas fa-history me-2"></i>Recent Activity</h5>
            <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div class="small text-muted">Last updated: <span id="recent-activity-last-updated"></span></div>
              <button class="btn btn-sm btn-outline-secondary" id="recent-activity-refresh"><i class="fas fa-sync"></i></button>
            </div>
            <div id="recentActivityTimeline" class="activity-feed"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>`;
            document.body.appendChild(modal);
            document
                .getElementById('recent-activity-refresh')
                .addEventListener('click', function () {
                    load(document.getElementById('recentActivityTimeline'));
                });
        }
        const bs = new bootstrap.Modal(modal);
        bs.show();
        load(document.getElementById('recentActivityTimeline'));
    }

    function init() {
        try {
            if (window.recentActivityDisabled === true) return;
            const bodyAttr =
                document.body &&
                (document.body.getAttribute('data-recent-activity') || '').toLowerCase();
            if (bodyAttr === 'off' || bodyAttr === 'disabled') return;
            const bodyClass = (document.body && document.body.className.toLowerCase()) || '';
            if (bodyClass.includes('faculty')) return;
        } catch (_) {}
        const container = document.querySelector(
            '#recentActivity, #recentActivityTimeline, .activity-feed[data-source="recent"]'
        );
        if (container) load(container);
        else ensureFloating();
        if (timer) clearInterval(timer);
        timer = setInterval(function () {
            const c =
                document.getElementById('recentActivityTimeline') ||
                document.querySelector('#recentActivity');
            if (c) load(c);
        }, REFRESH_MS);
    }

    // helpers
    window.escapeHtml =
        window.escapeHtml ||
        function (str) {
            try {
                return String(str).replace(/[&<>"]+/g, function (s) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[s];
                });
            } catch (_) {
                return str;
            }
        };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
