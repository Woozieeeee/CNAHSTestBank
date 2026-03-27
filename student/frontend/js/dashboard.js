document.addEventListener('DOMContentLoaded', function() {
    // Full Schedule modal (iframe) open handlers
    (function setupScheduleModal() {
        const modalEl = document.getElementById('scheduleModal');
        const iframe = document.getElementById('scheduleModalIframe');
        let lastScheduleHref = null;
        if (!modalEl || !iframe) return;

        // Intercept clicks on links that should open the schedule modal
        document.querySelectorAll('a.open-schedule-modal').forEach(a => {
            a.addEventListener('click', function(e) {
                try {
                    e.preventDefault();
                    const href = this.getAttribute('href') || '/NewFolder/student/frontend/views/schedule.php';
                    lastScheduleHref = href;
                    const url = new URL(href, window.location.origin);
                    url.searchParams.set('embedded', '1');
                    url.searchParams.set('v', Date.now().toString());
                    iframe.src = url.toString();
                } catch (err) {
                    // Fallback: navigate normally if something goes wrong
                    window.location.href = this.href;
                }
            });
        });

        // Fallback: if modal opens via data API or other means, ensure iframe has the right src
        modalEl.addEventListener('show.bs.modal', function() {
            try {
                const needsSrc = !iframe.src || iframe.src === 'about:blank' || iframe.src.endsWith('#');
                if (needsSrc) {
                    const href = lastScheduleHref || '/NewFolder/student/frontend/views/schedule.php';
                    const url = new URL(href, window.location.origin);
                    url.searchParams.set('embedded', '1');
                    url.searchParams.set('v', Date.now().toString());
                    iframe.src = url.toString();
                }
            } catch (err) {
                console.error('Failed setting schedule iframe src on show:', err);
            }
        });

        // Clear iframe when modal hidden to free resources
        modalEl.addEventListener('hidden.bs.modal', function() {
            iframe.src = 'about:blank';
        });
    })();
    
    // Listen for child modal open/close events from schedule iframe to lock dashboard scroll
    (function setupChildModalScrollSync() {
        try {
            const iframe = document.getElementById('scheduleModalIframe');
            if (!iframe) return;
            let childModalOpenCount = 0;
            window.addEventListener('message', function(e) {
                try {
                    if (e.origin !== window.location.origin) return;
                    const data = e.data || {};
                    if (data.source !== 'student-schedule') return;
                    if (e.source !== iframe.contentWindow) return;
                    if (data.action === 'modal-open') {
                        childModalOpenCount++;
                        document.body.classList.add('child-modal-open');
                    } else if (data.action === 'modal-closed') {
                        childModalOpenCount = Math.max(0, childModalOpenCount - 1);
                        if (childModalOpenCount === 0) {
                            document.body.classList.remove('child-modal-open');
                        }
                    } else if (data.action === 'schedule-updated') {
                        if (typeof window.loadTodaySchedule === 'function') {
                            window.loadTodaySchedule();
                        }
                    }
                } catch (err) {
                    console.error('Error handling child modal message:', err);
                }
            });
            const modalEl = document.getElementById('scheduleModal');
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', function() {
                    childModalOpenCount = 0;
                    document.body.classList.remove('child-modal-open');
                });
            }
        } catch (err) {
            console.error('Failed to setup child modal scroll sync:', err);
        }
    })();

    // Create Chart.js charts (bar for subjects, doughnut for grade distribution) with dark-mode aware styling
    const barCanvas = document.getElementById('subjectBarChart');
    const doughnutCanvas = document.getElementById('gradeDistributionChart');
    const barCtx = barCanvas ? barCanvas.getContext('2d') : null;
    const doughnutCtx = doughnutCanvas ? doughnutCanvas.getContext('2d') : null;
    let barChart, gradeChart;
    let lastPerf = { labels: [], data: [], gradeLabels: [], gradeData: [] };
    function getThemeColors() {
        const isDark = (document.documentElement.getAttribute('data-bs-theme') || 'light') === 'dark';
        return isDark ? {
            grid: 'rgba(255,255,255,0.12)',
            tick: 'rgba(255,255,255,0.8)',
            label: 'rgba(255,255,255,0.9)',
            primary: 'rgba(0, 184, 212, 0.85)',
            primaryFill: 'rgba(0, 184, 212, 0.25)',
            borders: 'rgba(255,255,255,0.2)'
        } : {
            grid: 'rgba(0,0,0,0.1)',
            tick: '#333',
            label: '#222',
            primary: 'rgba(0, 123, 255, 0.9)',
            primaryFill: 'rgba(0, 123, 255, 0.25)',
            borders: 'rgba(0,0,0,0.1)'
        };
    }
    function letterFromPercentLocal(p){
        if (isNaN(p)) return '--';
        if (p >= 97) return 'A+'; if (p >= 93) return 'A'; if (p >= 90) return 'A-';
        if (p >= 87) return 'B+'; if (p >= 83) return 'B'; if (p >= 80) return 'B-';
        if (p >= 77) return 'C+'; if (p >= 73) return 'C'; if (p >= 70) return 'C-';
        if (p >= 67) return 'D+'; if (p >= 63) return 'D'; if (p >= 60) return 'D-';
        return 'F';
    }
    function buildBarChart() {
        if (!(window.Chart && typeof Chart === 'function' && barCtx)) {
            return { data: { labels: [], datasets: [{ data: [] }] }, update: () => {}, destroy: () => {} };
        }
        const c = getThemeColors();
        return new Chart(barCtx, {
            type: 'bar',
            data: { labels: [], datasets: [{
                label: 'Average % by Subject',
                data: [],
                backgroundColor: c.primaryFill,
                borderColor: c.primary,
                borderWidth: 1.5,
                borderRadius: 6,
                maxBarThickness: 18
            }]},
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.raw.toFixed(0)}% (${letterFromPercentLocal(ctx.raw)})`
                        }
                    }
                },
                scales: {
                    x: {
                        min: 0, max: 100,
                        grid: { color: getThemeColors().grid },
                        ticks: { color: c.tick, callback: v => v + '%' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: c.label }
                    }
                }
            }
        });
    }
    function buildDoughnutChart() {
        if (!(window.Chart && typeof Chart === 'function' && doughnutCtx)) {
            return { data: { labels: [], datasets: [{ data: [] }] }, update: () => {}, destroy: () => {} };
        }
        const c = getThemeColors();
        const segColors = ['#00C49F','#0088FE','#FFBB28','#FF8042','#FF4D4F']; // A,B,C,D,F highlight
        return new Chart(doughnutCtx, {
            type: 'doughnut',
            data: { labels: [], datasets: [{ data: [], backgroundColor: segColors, borderColor: c.borders, borderWidth: 1 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${ctx.raw}` } }
                }
            }
        });
    }
    barChart = buildBarChart();
    gradeChart = buildDoughnutChart();
    // React to theme changes (sidebar/navbar toggle updates data-bs-theme)
    try {
        const obs = new MutationObserver(() => {
            const newBar = buildBarChart();
            const newDonut = buildDoughnutChart();
            try { if (barChart && barChart.destroy) barChart.destroy(); } catch(_){}
            try { if (gradeChart && gradeChart.destroy) gradeChart.destroy(); } catch(_){}
            barChart = newBar; gradeChart = newDonut;
            // Re-apply last known data so toggling theme doesn't blank the charts
            try {
                if (lastPerf.labels.length) {
                    barChart.data.labels = lastPerf.labels;
                    barChart.data.datasets[0].data = lastPerf.data;
                    barChart.update();
                }
                if (lastPerf.gradeLabels.length) {
                    gradeChart.data.labels = lastPerf.gradeLabels;
                    gradeChart.data.datasets[0].data = lastPerf.gradeData;
                    gradeChart.update();
                }
            } catch (_) {}
        });
        obs.observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
    } catch (_) {}

    const el = (id) => document.getElementById(id);
    const setText = (id, text) => { const n = el(id); if (n) n.textContent = text; };
    const show = (id, showIt=true) => { const n = el(id); if (n) n.style.display = showIt ? '' : 'none'; };
    const fmtDate = (d) => d ? d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : '';
    const fmtTime = (d) => d ? d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' }) : '';
    const letterFromPercent = (p) => {
        if (isNaN(p)) return '--';
        if (p >= 97) return 'A+'; if (p >= 93) return 'A'; if (p >= 90) return 'A-';
        if (p >= 87) return 'B+'; if (p >= 83) return 'B'; if (p >= 80) return 'B-';
        if (p >= 77) return 'C+'; if (p >= 73) return 'C'; if (p >= 70) return 'C-';
        if (p >= 67) return 'D+'; if (p >= 63) return 'D'; if (p >= 60) return 'D-';
        return 'F';
    };

    async function loadRecentActivity() {
        const container = document.getElementById('recentActivityTimeline');
        if (!container) return;
        const escapeHtml = (s) => (s || '').toString().replace(/[&<>'"/]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','\'':'&#39;','"':'&quot;','/':'&#x2F;'})[c]);
        const formatWhen = (d) => {
            if (!d) return '';
            const now = new Date();
            const sameDay = d.toDateString() === now.toDateString();
            const yest = new Date(now); yest.setDate(now.getDate()-1);
            const isYest = d.toDateString() === yest.toDateString();
            if (sameDay) return `Today, ${fmtTime(d)}`;
            if (isYest) return `Yesterday, ${fmtTime(d)}`;
            return `${d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}, ${fmtTime(d)}`;
        };
        const markerClass = (m) => `bg-${(m||'').toLowerCase().replace(/[^a-z]/g, '') || 'secondary'}`;
        try {
            const res = await fetch('/NewFolder/student/backend/api/recent_activity.php?limit=10', { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) throw new Error('API request failed');
            const data = await res.json();
            const items = Array.isArray(data?.items) ? data.items : [];
            if (!items.length) {
                container.innerHTML = '<div class="text-muted small">No recent activity</div>';
                return;
            }
            container.innerHTML = items.map(it => {
                const ts = it.timestamp ? new Date(it.timestamp) : null;
                return `
                    <div class="timeline-item">
                        <div class="timeline-marker ${markerClass(it.marker)}"></div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between">
                                <h6 class="mb-1">${escapeHtml(it.title || 'Activity')}</h6>
                                <span class="text-muted small">${ts ? formatWhen(ts) : ''}</span>
                            </div>
                            ${it.details ? `<p class="text-muted mb-0">${escapeHtml(it.details)}</p>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        } catch (e) {
            container.innerHTML = '<div class="text-danger small">Failed to load recent activity.</div>';
        }
    }

    (async function loadCourses() {
        try {
            const res = await fetch('/NewFolder/student/backend/api/courses.php', { credentials: 'same-origin' });
            if (!res.ok) throw new Error('API request failed');
            const data = await res.json();
            setText('currentCoursesCount', data.count ?? '--');
            setText('currentCoursesTerm', data.term_label ?? 'Current Semester');
        } catch (e) {
            setText('currentCoursesCount', '--');
        }
    })();

    (async function loadUpcomingExams() {
        try {
            const res = await fetch('/NewFolder/student/backend/api/exams.php?type=upcoming', { credentials: 'same-origin' });
            if (!res.ok) throw new Error('API request failed');
            const data = await res.json();
            const items = Array.isArray(data?.items) ? data.items.sort((a,b) => new Date(a?.available_from || 0) - new Date(b?.available_from || 0)) : [];
            setText('upcomingExamsCount', (data?.count ?? items.length) ?? '--');
            const card = document.getElementById('upcomingExamsCard');
            if (items.length > 0) {
                const next = items[0];
                const when = next.available_from ? new Date(next.available_from) : null;
                setText('upcomingNextExam', `Next: ${next.name || 'Exam'}${when ? ' - ' + when.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }) : ''}`);
                show('upcomingNextWrap');
                // Color card by urgency
                if (card) {
                    card.classList.remove('accent-success','accent-warning','accent-danger','accent-info','accent-muted','accent-strongorange','accent-amberlight');
                    if (when) {
                        const now = new Date();
                        const diffMs = when.getTime() - now.getTime();
                        const diffHrs = diffMs / 36e5;
                        if (diffHrs <= 24) card.classList.add('accent-danger');
                        else if (diffHrs <= (24*7)) card.classList.add('accent-strongorange');
                        else card.classList.add('accent-info');
                    } else {
                        card.classList.add('accent-info');
                    }
                }
            } else {
                show('upcomingNextWrap', false);
                if (card) {
                    card.classList.remove('accent-success','accent-warning','accent-danger','accent-info','accent-strongorange','accent-amberlight');
                    card.classList.add('accent-muted');
                }
            }
        } catch (e) {
            setText('upcomingExamsCount', '--');
            show('upcomingNextWrap', false);
        }
    })();

    (async function loadGpa() {
        // Compute simple unweighted overall exam average with range selector
        const RANGE_STAT_LS = 'dashboard.overall_grade.stat.range';
        const sel = document.getElementById('overallGradeRangeStat');
        // Restore selection
        try { const saved = localStorage.getItem(RANGE_STAT_LS); if (sel && saved && ['current','last','all'].includes(saved)) sel.value = saved; } catch(_) {}

        function getWindow(range){
            const now = new Date();
            const end = now;
            const currentStart = new Date(now); currentStart.setMonth(currentStart.getMonth() - 6);
            if (range === 'current') return { start: currentStart, end };
            if (range === 'last') { const lastStart = new Date(currentStart); lastStart.setMonth(lastStart.getMonth() - 6); return { start: lastStart, end: currentStart }; }
            return { start: null, end: null }; // all
        }
        const pickTs = (it) => { const cand = it.submitted_at || it.completed_at || it.finished_at || it.updated_at || it.created_at || it.available_from; try { return cand ? new Date(cand) : null; } catch(_) { return null; } };

        async function fetchAllCompleted(){
            const all = []; let page = 1; const per = 100;
            while (true) {
                const url = `/NewFolder/student/backend/api/exams.php?type=completed&page=${page}&per_page=${per}`;
                const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
                if (!res.ok) throw new Error('API request failed');
                const data = await res.json();
                const arr = Array.isArray(data.items) ? data.items : [];
                all.push(...arr);
                const pag = data.pagination || {}; const total = typeof pag.total === 'number' ? pag.total : null;
                if (arr.length < per || (total !== null && all.length >= total)) break;
                page++; if (page > 50) break;
            }
            return all;
        }

        async function recomputeAndRender(){
            try {
                const items = await fetchAllCompleted();
                if (!items.length) { setText('currentGpaValue', '--'); show('gpaDeltaWrap', false); return; }
                const range = (sel && ['current','last','all'].includes(sel.value)) ? sel.value : 'current';
                const win = getWindow(range);
                const filtered = items.filter(it => { if (!win.start || !win.end) return true; const d = pickTs(it); return d && d >= win.start && d <= win.end; });
                const work = filtered.length ? filtered : items;
                let sum=0, count=0; for (const it of work){ const v = Number(it.score_percent); if (!isNaN(v)) { sum+=v; count++; } }
                const overall = count ? (sum/count) : 0;
                // Update pill value and color
                const pill = document.getElementById('currentGpaValue');
                const ogCard = document.getElementById('overallGradeCard');
                if (pill) {
                    pill.textContent = `${overall.toFixed(0)}%`;
                    const sty = (function(v){
                        if (v >= 90) return { bg: '#198754', text: '#ffffff' };
                        if (v >= 50) return { bg: '#fd7e14', text: '#ffffff' };
                        if (v >= 20) return { bg: '#ffb56b', text: '#212529' };
                        return { bg: '#dc3545', text: '#ffffff' };
                    })(overall);
                    pill.style.backgroundColor = sty.bg;
                    pill.style.color = sty.text;
                } else {
                    setText('currentGpaValue', `${overall.toFixed(0)}%`);
                }
                // Update card accent color interactively (match capsule palette)
                if (ogCard) {
                    ogCard.classList.remove('accent-success','accent-warning','accent-danger','accent-info','accent-strongorange','accent-amberlight');
                    if (overall >= 90) ogCard.classList.add('accent-success');
                    else if (overall >= 50) ogCard.classList.add('accent-strongorange');
                    else if (overall >= 20) ogCard.classList.add('accent-amberlight');
                    else ogCard.classList.add('accent-danger');
                }
                // Hide semester delta since this is now exam-average based
                show('gpaDeltaWrap', false);
            } catch(e) {
                setText('currentGpaValue', '--'); show('gpaDeltaWrap', false);
            }
        }

        await recomputeAndRender();
        if (sel) sel.addEventListener('change', () => { try { localStorage.setItem(RANGE_STAT_LS, sel.value); } catch(_) {}; recomputeAndRender(); });
    })();

    (async function loadUpcomingTable() {
        const tbody = el('upcomingTestsTbody');
        if (!tbody) return;
        try {
            const res = await fetch('/NewFolder/student/backend/api/exams.php?type=upcoming', { credentials: 'same-origin' });
            if (!res.ok) throw new Error('API request failed');
            const data = await res.json();
            const items = (Array.isArray(data?.items) ? data.items : []).sort((a,b) => new Date(a?.available_from || 0) - new Date(b?.available_from || 0)).slice(0, 3);
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center">No upcoming assessments</td></tr>';
                return;
            }
            tbody.innerHTML = items.map(it => {
                const start = it.available_from ? new Date(it.available_from) : null;
                const status = (it.status || 'Scheduled').toLowerCase();
                const badge = `bg-${it.status_badge || (status === 'open' ? 'success' : status === 'due soon' ? 'warning text-dark' : 'secondary')}`;
                return `
                    <tr>
                        <td>${it.name || 'Exam'}</td>
                        <td>${it.course || ''}</td>
                        <td>${fmtDate(start)}</td>
                        <td>${fmtTime(start)}</td>
                        <td>${it.duration_minutes ? it.duration_minutes + ' min' : ''}</td>
                        <td><span class="badge ${badge}">${it.status || 'Scheduled'}</span></td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-danger text-center">Failed to load assessments</td></tr>';
        }
    })();

    window.loadTodaySchedule = async function() {
        const tbody = el('todayScheduleTbody');
        const quickList = el('quickScheduleList');
        const typeBadge = (t) => {
            switch ((t || '').toLowerCase()) {
                case 'class': return { label: 'Class', cls: 'badge bg-primary' };
                case 'lab': return { label: 'Lab', cls: 'badge bg-success' };
                case 'exam': return { label: 'Exam', cls: 'badge bg-danger' };
                default: return { label: (t || 'Other'), cls: 'badge bg-secondary' };
            }
        };
        try {
            const start = new Date(); start.setHours(0,0,0,0);
            const end = new Date(); end.setHours(23,59,59,999);
            const url = `/NewFolder/student/backend/api/events.php?start=${start.toISOString()}&end=${end.toISOString()}`;
            const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) throw new Error('API request failed');
            const data = await res.json();
            let items = (Array.isArray(data?.events) ? data.events : []);

            // Fetch announcements and merge today's as all-day entries
            try {
                const aRes = await fetch('/NewFolder/student/backend/api/announcements.php', { credentials: 'same-origin', cache: 'no-store' });
                if (aRes.ok) {
                    const aJson = await aRes.json();
                    const anns = Array.isArray(aJson?.announcements) ? aJson.announcements : [];
                    const todayY = start.getFullYear(), todayM = start.getMonth(), todayD = start.getDate();
                    const todays = anns.filter(a => {
                        const d = a?.created_at ? new Date(a.created_at) : null;
                        if (!d) return false;
                        return d.getFullYear() === todayY && d.getMonth() === todayM && d.getDate() === todayD;
                    }).map(a => ({
                        id: `ann-${a.id}`,
                        title: a.title || 'Announcement',
                        type: 'announcement',
                        start: new Date(start.getFullYear(), start.getMonth(), start.getDate(), 8, 0, 0).toISOString(),
                        end: new Date(end.getFullYear(), end.getMonth(), end.getDate(), 17, 0, 0).toISOString(),
                        location: '',
                        instructor: '',
                    }));
                    items = items.concat(todays);
                }
            } catch (_) { /* ignore announcement merge failures */ }

            items = items.sort((a,b) => new Date(a.start) - new Date(b.start));
            if (tbody) {
                tbody.innerHTML = items.length === 0 ? '<tr><td colspan="5" class="text-muted text-center">No events today</td></tr>' :
                    items.map(ev => {
                        const st = ev.start ? new Date(ev.start) : null;
                        const et = ev.end ? new Date(ev.end) : null;
                        const b = ev.type === 'announcement' ? { label: 'Announcement', cls: 'badge bg-info' } : typeBadge(ev.type);
                        return `
                            <tr>
                                <td>${st && et ? `${fmtTime(st)} - ${fmtTime(et)}` : (st ? fmtTime(st) : '')}</td>
                                <td>${ev.title || 'Event'}</td>
                                <td><span class="${b.cls}">${b.label}</span></td>
                                <td>${ev.location || ''}</td>
                                <td>${ev.instructor || ''}</td>
                            </tr>
                        `;
                    }).join('');
            }
            if (quickList) {
                quickList.innerHTML = items.length === 0 ? '<div class="list-group-item text-muted text-center">No events today</div>' :
                    items.slice(0, 4).map(ev => {
                        const st = ev.start ? new Date(ev.start) : null;
                        return `
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">${ev.title || 'Event'}</h6>
                                    <small class="text-muted">${st ? fmtTime(st) : ''}</small>
                                </div>
                                <p class="mb-1 small text-muted">${ev.location || ''}</p>
                            </div>
                        `;
                    }).join('');
            }
        } catch (e) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-danger text-center">Failed to load schedule</td></tr>';
            if (quickList) quickList.innerHTML = '<div class="list-group-item text-danger text-center">Failed to load schedule</div>';
        }
    };

    (async function loadPerformance() {
        const RANGE_LS_KEY = 'dashboard.overall_grade.range';
        const rangeSel = document.getElementById('overallGradeRange');
        // Restore selection
        try {
            const saved = localStorage.getItem(RANGE_LS_KEY);
            if (rangeSel && saved && ['current','last','all'].includes(saved)) {
                rangeSel.value = saved;
            }
        } catch(_) {}
        function getWindow(range){
            const now = new Date();
            const end = now;
            const startCurrent = new Date(now);
            startCurrent.setMonth(startCurrent.getMonth() - 6); // last 6 months as current
            if (range === 'current') return { start: startCurrent, end };
            if (range === 'last') {
                const lastStart = new Date(startCurrent);
                lastStart.setMonth(lastStart.getMonth() - 6); // 6 months prior
                return { start: lastStart, end: startCurrent };
            }
            return { start: null, end: null }; // all-time
        }
        const pickTs = (it) => {
            const cand = it.submitted_at || it.completed_at || it.finished_at || it.updated_at || it.created_at || it.available_from;
            try { return cand ? new Date(cand) : null; } catch(_) { return null; }
        };
        async function fetchAllCompleted(){
            const all = [];
            let page = 1;
            const per = 100; // large page to minimize requests
            while (true) {
                const url = `/NewFolder/student/backend/api/exams.php?type=completed&page=${page}&per_page=${per}`;
                const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
                if (!res.ok) throw new Error('API request failed');
                const data = await res.json();
                const arr = Array.isArray(data.items) ? data.items : [];
                all.push(...arr);
                const pag = data.pagination || {};
                const total = typeof pag.total === 'number' ? pag.total : null;
                if (arr.length < per || (total !== null && all.length >= total)) break;
                page++;
                if (page > 50) break; // safety guard
            }
            return all;
        }
        try {
            const items = await fetchAllCompleted();
            if (items.length === 0) {
                // hide charts gracefully on error
                show('performanceTableWrap', false);
                show('overallGradeWrap', false);
                return;
            }
            const range = (rangeSel && ['current','last','all'].includes(rangeSel.value)) ? rangeSel.value : 'current';
            const win = getWindow(range);
            const filtered = items.filter(it => {
                if (!win.start || !win.end) return true; // all-time
                const d = pickTs(it);
                return d && d >= win.start && d <= win.end;
            });
            const work = filtered.length ? filtered : items; // fallback to all if range empty
            const byCourse = new Map();
            let sum = 0, count = 0;
            for (const it of work) {
                const score = Number(it.score_percent);
                if (!isNaN(score)) {
                    sum += score; count++;
                    const arr = byCourse.get(it.course || 'Course') || [];
                    arr.push(score);
                    byCourse.set(it.course || 'Course', arr);
                }
            }
            // Compute averages per course
            const labels = Array.from(byCourse.keys());
            const dataPts = labels.map(c => (byCourse.get(c) || []).reduce((a,b)=>a+b,0) / (byCourse.get(c) || []).length);
            // For readability, keep top 8 subjects by average
            const ranked = labels.map((label, idx) => ({ label, avg: Number(dataPts[idx] || 0) }))
                                 .sort((a,b) => b.avg - a.avg);
            const topSet = ranked.slice(0, 8);
            const barLabels = topSet.map(r => r.label);
            const barData = topSet.map(r => r.avg);
            const overall = count ? (sum / count) : 0;
            setText('overallGradeValue', letterFromPercent(overall));
            const rangeLabel = range === 'all' ? 'All-time average' : (range === 'last' ? 'Previous period average' : 'Current period average');
            setText('overallGradeText', `${rangeLabel}: ${overall.toFixed(0)}%`);
            show('overallGradeWrap');
            if (barChart) {
                barChart.data.labels = barLabels;
                barChart.data.datasets[0].data = barData;
                barChart.update();
            }
            // Grade distribution (A, B, C, D, F)
            const buckets = { 'A':0, 'B':0, 'C':0, 'D':0, 'F':0 };
            for (const it of work) {
                const v = Number(it.score_percent);
                if (isNaN(v)) continue;
                const l = letterFromPercentLocal(v);
                const b = l[0]; // map A+/A/A- -> 'A'
                if (buckets[b] !== undefined) buckets[b]++;
            }
            const gLabels = Object.keys(buckets);
            const gData = gLabels.map(k => buckets[k]);
            if (gradeChart) {
                gradeChart.data.labels = gLabels;
                gradeChart.data.datasets[0].data = gData;
                gradeChart.update();
            }
            // persist last data for theme rebuilds
            lastPerf.labels = barLabels; lastPerf.data = barData;
            lastPerf.gradeLabels = gLabels; lastPerf.gradeData = gData;
            const tbody = el('performanceTableBody');
            if (tbody) {
                show('performanceTableWrap');
                tbody.innerHTML = ranked.slice(0, 6)
                    .map(r => `
                        <tr>
                            <td>${r.label}</td>
                            <td class="text-end">${r.avg.toFixed(0)}%</td>
                            <td class="text-end">${letterFromPercent(r.avg)}</td>
                        </tr>
                    `).join('');
            }
        } catch (e) {
            show('subjectPerformanceChart', false);
            show('performanceTableWrap', false);
            show('overallGradeWrap', false);
        }
        // Bind range change
        if (rangeSel) {
            rangeSel.addEventListener('change', () => {
                try { localStorage.setItem(RANGE_LS_KEY, rangeSel.value); } catch(_) {}
                // Re-run performance calculation
                loadPerformance();
            }, { once: true });
        }
    })();

    loadRecentActivity();
    loadTodaySchedule();
    let raTimer = setInterval(() => { if (!document.hidden) loadRecentActivity(); }, 30000);
    window.addEventListener('beforeunload', () => clearInterval(raTimer));

    // Violation History widget (right column)
    (async function loadViolationHistory(){
        const list = document.getElementById('violationHistoryList');
        if (!list) return;
        const li = (html) => { const d = document.createElement('div'); d.className='list-group-item'; d.innerHTML = html; return d; };
        try {
            const res = await fetch('/NewFolder/student/backend/api/exam_events.php?limit=3', { credentials:'same-origin', cache:'no-store' });
            if (!res.ok) throw new Error('bad status');
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            list.innerHTML = '';
            if (!items.length){
                list.appendChild(li('<div class="text-muted text-center">No recent violations</div>'));
                return;
            }
            items.forEach(ev => {
                const ts = ev.ts ? new Date(ev.ts) : null;
                const when = ts ? ts.toLocaleString(undefined, { month:'short', day:'numeric', hour:'numeric', minute:'2-digit' }) : '-';
                const icon = /terminated/i.test(ev.type||'') ? 'fa-ban text-danger' : (/offline|blocked|warning/i.test(ev.type||'') ? 'fa-exclamation-triangle text-warning' : 'fa-info-circle text-primary');
                const meta = ev.meta ? `<code class="small text-muted">${(typeof ev.meta === 'string' ? ev.meta : JSON.stringify(ev.meta)).slice(0,80)}</code>` : '';
                list.appendChild(li(`
                    <div class="d-flex w-100 justify-content-between">
                      <div><i class="fas ${icon} me-2"></i><strong>${(ev.type||'event').replace(/_/g,' ')}</strong></div>
                      <small class="text-muted">${when}</small>
                    </div>
                    <div class="small text-muted">Exam: ${ev.exam_id || ''}</div>
                    ${meta}
                `));
            });
        } catch (e) {
            list.innerHTML = '<div class="list-group-item text-danger text-center">Failed to load violations</div>';
        }
    })();
});
