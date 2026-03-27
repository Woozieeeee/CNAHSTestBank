/**
 * Dashboard - Unified Statistics Implementation
 * Uses centralized StatisticsManager for all data
 * 
 * Features:
 * - Single API endpoint for all statistics
 * - Automatic caching and state management
 * - Real-time updates across tabs
 * - Performance optimized
 * 
 * Date: 2025-10-10
 */

'use strict';
// Ensure helper is globally available to avoid scope errors
window.el = window.el || function(id) { return document.getElementById(id); };
document.addEventListener('DOMContentLoaded', async function() {
    'use strict';

    // Proceed even if StatisticsManager is not loaded (fallback mode)
    const hasStatsManager = !!window.StudentStats;
    if (!hasStatsManager) {
        console.warn('[Dashboard] StatisticsManager not loaded; using fallback');
    }

    // Helper functions
    const el = (id) => document.getElementById(id);
    const setText = (id, text) => { const e = el(id); if (e) e.textContent = text; };
    const setHtml = (id, html) => { const e = el(id); if (e) e.innerHTML = html; };
    const show = (id, visible = true) => { const e = el(id); if (e) e.style.display = visible ? '' : 'none'; };
    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    };

    // Chart instances
    let barChart, gradeChart;

    /**
     * Initialize dashboard with unified statistics
     */
    async function initializeDashboard() {
        try {
            console.log('[Dashboard] Initializing with unified statistics...');
            
            // Show loading states
            showLoadingStates();
            
            // Fetch dashboard data when available
            if (hasStatsManager) {
                const data = await window.StudentStats.fetch('dashboard');
                if (data) {
                    if (data.summary) updateSummaryCards(data.summary);
                    if (data.performance_trend) updatePerformanceChart(data.performance_trend);
                    if (data.subject_performance) updateSubjectChart(data.subject_performance);
                    if (data.recent_courses) updateRecentCourses(data.recent_courses);
                }
            }
            
            // Populate key cards
            await loadUpcomingExams();
            await loadCurrentSection();
            await loadExamProgress();
            await loadTodaySchedule();
            await loadViolationHistory();
            
            console.log('[Dashboard] Initialization complete');
            
        } catch (error) {
            console.error('[Dashboard] Initialization error:', error);
            showErrorState();
        }
    }

    /**
     * Show loading states
     */
    function showLoadingStates() {
        setText('currentGpaValue', '...');
        setText('currentCoursesCount', '...');
        setText('upcomingExamsCount', '...');
    }

    /**
     * Show error state
     */
    function showErrorState() {
        setText('currentGpaValue', '--');
        setText('currentCoursesCount', '--');
        setText('upcomingExamsCount', '--');
    }

    /**
     * Update summary cards
     */
    function updateSummaryCards(summary) {
        if (!summary) return;
        
        // Current Semester label: prefer server-provided fields, fallback to heuristic
        const semEl = el('currentSemLabel');
        if (semEl) {
            const s = summary || {};
            const ayObj = s.academic_year || s.ay || {};
            const termObj = s.current_term || s.term || {};
            const ayStartSrv = ayObj.start ?? ayObj.from ?? ayObj.begin ?? null;
            const ayEndSrv = ayObj.end ?? ayObj.to ?? ayObj.finish ?? null;
            const termNameSrv = termObj.name ?? termObj.label ?? (typeof s.term === 'string' ? s.term : null);

            if (ayStartSrv && ayEndSrv && termNameSrv) {
                semEl.textContent = `AY ${ayStartSrv}-${ayEndSrv} · ${termNameSrv}`;
            } else {
                const manilaNow = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Manila' }));
                const m = manilaNow.getMonth() + 1;
                const y = manilaNow.getFullYear();
                let ayStart, ayEnd, sem;
                if (m >= 8 && m <= 12) { // Aug–Dec
                    ayStart = y; ayEnd = y + 1; sem = 'Sem 1';
                } else if (m >= 1 && m <= 5) { // Jan–May
                    ayStart = y - 1; ayEnd = y; sem = 'Sem 2';
                } else { // Jun–Jul
                    ayStart = y - 1; ayEnd = y; sem = 'Summer';
                }
                semEl.textContent = `AY ${ayStart}-${ayEnd} · ${sem}`;
            }
        }

        // Overall Grade (Exam Average)
        const examAvg = summary.exam_average?.value;
        if (examAvg !== null && examAvg !== undefined) {
            const pill = el('currentGpaValue');
            if (pill) {
                pill.textContent = `${Math.round(examAvg)}%`;
                
                // Color coding
                const color = examAvg >= 90 ? { bg: '#198754', text: '#ffffff' } :
                             examAvg >= 80 ? { bg: '#0d6efd', text: '#ffffff' } :
                             examAvg >= 70 ? { bg: '#fd7e14', text: '#ffffff' } :
                             examAvg >= 60 ? { bg: '#ffc107', text: '#212529' } :
                                           { bg: '#dc3545', text: '#ffffff' };
                
                pill.style.backgroundColor = color.bg;
                pill.style.color = color.text;
                const deltaBadge = el('currentGpaDeltaBadge');
                const change = summary.exam_average?.change;
                if (deltaBadge && change !== null && change !== undefined) {
                    const isUp = Number(change) >= 0;
                    const sign = isUp ? '+' : '';
                    deltaBadge.textContent = `${sign}${Math.abs(Number(change)).toFixed(1)}%`;
                    deltaBadge.className = `badge ${isUp ? 'bg-success-subtle text-success border' : 'bg-danger-subtle text-danger border'} ms-2`;
                } else if (deltaBadge) {
                    deltaBadge.textContent = '';
                    deltaBadge.className = 'badge ms-2';
                }
            }
            
            // No separate trend line; change is shown as badge next to grade
        }
        
        // Current Courses
        const coursesCompleted = summary.courses_completed?.completed;
        if (coursesCompleted !== null && coursesCompleted !== undefined) {
            setText('currentCoursesCount', coursesCompleted);
        }
        
        // GPA Display (if you have a separate GPA element)
        const gpa = summary.gpa?.value;
        if (gpa !== null && gpa !== undefined) {
            const gpaEl = el('studentGPA');
            if (gpaEl) {
                gpaEl.textContent = gpa.toFixed(2);
            }
        }
    }

    // Initialize Bootstrap tooltips on load
    (function initTooltips(){
        try {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function (tooltipTriggerEl) {
                if (window.bootstrap && bootstrap.Tooltip) new bootstrap.Tooltip(tooltipTriggerEl);
            });
        } catch(_) {}
    })();

    /**
     * Update performance trend chart
     */
    function updatePerformanceChart(trendData) {
        const canvas = el('performanceChart');
        if (!canvas || !trendData) return;
        
        const ctx = canvas.getContext('2d');
        
        // Destroy existing chart
        if (barChart) {
            barChart.destroy();
        }
        
        // Get theme colors
        const isDark = (document.documentElement.getAttribute('data-bs-theme') || 'light') === 'dark';
        const gridColor = isDark ? 'rgba(255,255,255,0.12)' : 'rgba(0,0,0,0.1)';
        const textColor = isDark ? 'rgba(255,255,255,0.7)' : 'rgba(0,0,0,0.7)';
        
        barChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: trendData.labels || [],
                datasets: trendData.datasets || []
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: { color: textColor }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: gridColor },
                        ticks: { 
                            color: textColor,
                            callback: (value) => value + '%'
                        }
                    },
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textColor }
                    }
                }
            }
        });
    }

    /**
     * Update subject performance chart
     */
    async function updateSubjectChart(subjectData) {
        const summary = el('performanceSummary');
        if (!subjectData || !summary) return;

        const labels = Array.isArray(subjectData.labels) ? subjectData.labels : [];
        const datasets = Array.isArray(subjectData.datasets) ? subjectData.datasets : [];
        const you = datasets.find(d => String(d.label || '').toLowerCase().includes('you'));
        const cls = datasets.find(d => String(d.label || '').toLowerCase().includes('class')) || { data: [] };
        const yourVals = Array.isArray(you?.data) ? you.data : [];
        const classVals = Array.isArray(cls.data) ? cls.data : [];
        if (labels.length === 0 || yourVals.length === 0) return;

        // Ensure every subject has a readable name
        const sanitizedLabels = labels.map((l, i) => {
            const s = String(l || '').trim();
            return s === '' ? `Subject ${i + 1}` : s;
        });
        // Try to replace placeholder labels with actual course names from student stats
        let labelsUse = sanitizedLabels;
        const hasPlaceholder = sanitizedLabels.some(l => /^Subject \d+$/.test(l));
        if (hasPlaceholder) {
            try {
                const res = await fetch('/NewFolder/student/backend/api/student_stats.php?view=courses', { credentials: 'include', cache: 'no-store' });
                if (res.ok) {
                    const data = await res.json();
                    const arr = Array.isArray(data.courses) ? data.courses : (Array.isArray(data.items) ? data.items : []);
                    const names = arr.map(c => (c.course_name || c.name || '').toString().trim()).filter(n => n !== '');
                    if (names.length) {
                        labelsUse = names.slice(0, sanitizedLabels.length);
                    }
                }
            } catch (_) { /* ignore errors and keep sanitized labels */ }
        }

        // Render comparison chart (You vs Class Avg)
        const canvas = el('subjectComparisonChart');
        if (canvas) {
            if (gradeChart) { try { gradeChart.destroy(); } catch(_) {} }
            const ctx = canvas.getContext('2d');
            const isDark = (document.documentElement.getAttribute('data-bs-theme') || 'light') === 'dark';
            const gridColor = isDark ? 'rgba(255,255,255,0.12)' : 'rgba(0,0,0,0.08)';
            const textColor = isDark ? 'rgba(255,255,255,0.8)' : 'rgba(33,37,41,0.8)';
            gradeChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labelsUse,
                    datasets: [
                        { label: 'You', data: yourVals.map(v => Number(v)||0), backgroundColor: '#0d6efd' },
                        { label: 'Class Avg', data: classVals.map(v => Number(v)||0), backgroundColor: '#198754' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top', labels: { color: textColor } },
                        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${Math.round(ctx.parsed.y)}%` } }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 100,
                            grid: { color: gridColor },
                            ticks: { color: textColor, callback: (v) => v + '%' }
                        },
                        x: { grid: { display: false }, ticks: { color: textColor } }
                    }
                }
            });
        }

        // Build pairs and compute best/weak and average delta
        const pairs = labelsUse.map((label, i) => ({ label, you: Number(yourVals[i] ?? 0), cls: Number(classVals[i] ?? 0) }));
        const best = pairs.reduce((a, b) => (b.you > a.you ? b : a), { label: '—', you: 0, cls: 0 });
        const weak = pairs.reduce((a, b) => (b.you < a.you ? b : a), { label: '—', you: 100, cls: 0 });
        const avgDelta = pairs.reduce((acc, p) => acc + (p.you - p.cls), 0) / Math.max(1, pairs.length);

        // Update UI
        const bestLabel = el('bestSubjectLabel');
        const bestValue = el('bestSubjectValue');
        const bestBar = el('bestSubjectBar');
        const weakLabel = el('weakSubjectLabel');
        const weakValue = el('weakSubjectValue');
        const weakBar = el('weakSubjectBar');
        const standingBadge = el('classStandingBadge');

        if (bestLabel) bestLabel.textContent = best.label || '—';
        if (bestValue) bestValue.textContent = `${Math.round(best.you)}%`;
        if (bestBar) bestBar.style.width = `${Math.max(0, Math.min(100, Math.round(best.you)))}%`;

        if (weakLabel) weakLabel.textContent = weak.label || '—';
        if (weakValue) weakValue.textContent = `${Math.round(weak.you)}%`;
        if (weakBar) weakBar.style.width = `${Math.max(0, Math.min(100, Math.round(weak.you)))}%`;

        if (standingBadge) {
            const diff = Math.round(avgDelta);
            let clsName = 'bg-secondary-subtle text-secondary border';
            let text = `Around class (±${Math.abs(diff)}%)`;
            if (diff >= 5) { clsName = 'bg-success-subtle text-success border'; text = `Above class (+${diff}%)`; }
            else if (diff <= -5) { clsName = 'bg-danger-subtle text-danger border'; text = `Below class (${diff}%)`; }
            standingBadge.className = `badge ${clsName}`;
            standingBadge.textContent = text;
        }

        // Do not override Current Sem Grade here; it is set from summary.exam_average in updateSummaryCards
    }

    /**
     * Update recent courses section
     */
    function updateRecentCourses(courses) {
        const container = el('recentCoursesContainer');
        if (!container || !courses || courses.length === 0) return;
        
        const html = courses.map(course => {
            const gradeClass = course.current_grade >= 90 ? 'success' :
                              course.current_grade >= 80 ? 'primary' :
                              course.current_grade >= 70 ? 'warning' : 'danger';
            
            return `
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="card-title">${escapeHtml(course.course_name)}</h6>
                            <p class="text-muted small mb-2">${escapeHtml(course.instructor)}</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-${gradeClass}">${course.current_grade}%</span>
                                <small class="text-muted">${course.exam_count} exams</small>
                            </div>
                            <div class="progress mt-2" style="height: 5px;">
                                <div class="progress-bar bg-${gradeClass}" 
                                     role="progressbar" 
                                     style="width: ${course.progress}%"
                                     aria-valuenow="${course.progress}" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        
        container.innerHTML = html;
    }

    /**
     * Load recent activity (kept separate as it's not in unified stats yet)
     */
    async function loadRecentActivity() {
        const container = el('recentActivityTimeline');
        if (!container) return;
        
        try {
            const res = await fetch('/NewFolder/student/backend/api/recent_activity.php?limit=10', {
                credentials: 'include',
                cache: 'no-store'
            });
            
            if (!res.ok) throw new Error('Failed to load recent activity');
            
            const data = await res.json();
            const items = Array.isArray(data?.items) ? data.items : [];
            
            if (items.length === 0) {
                container.innerHTML = '<div class="text-muted small">No recent activity</div>';
                return;
            }
            
            const html = items.map(item => {
                const timestamp = item.timestamp ? new Date(item.timestamp) : null;
                const timeStr = timestamp ? formatTimestamp(timestamp) : '';
                const markerClass = `bg-${(item.marker || 'secondary').toLowerCase().replace(/[^a-z]/g, '')}`;
                
                return `
                    <div class="timeline-item">
                        <div class="timeline-marker ${markerClass}"></div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between">
                                <h6 class="mb-1">${escapeHtml(item.title || 'Activity')}</h6>
                                <span class="text-muted small">${timeStr}</span>
                            </div>
                            ${item.details ? `<p class="text-muted mb-0">${escapeHtml(item.details)}</p>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
            
            container.innerHTML = html;
            
        } catch (error) {
            console.error('[Dashboard] Error loading recent activity:', error);
            container.innerHTML = '<div class="text-danger small">Failed to load recent activity</div>';
        }
    }

    /**
     * Load upcoming exams (kept separate for now)
     */
    async function loadUpcomingExams() {
        try {
            const res = await fetch('/NewFolder/student/backend/api/exams.php?type=upcoming', {
                credentials: 'include'
            });
            
            if (!res.ok) throw new Error('Failed to load upcoming exams');
            
            const data = await res.json();
            const items = Array.isArray(data?.items) ? data.items : [];
            
            setText('upcomingExamsCount', items.length);
            
            if (items.length > 0) {
                const sorted = items.sort((a, b) => 
                    new Date(a.available_from || 0) - new Date(b.available_from || 0)
                );
                const next = sorted[0];
                const when = next.available_from ? new Date(next.available_from) : null;
                
                setText('upcomingNextExam', 
                    `Next: ${next.name || 'Exam'}${when ? ' - ' + when.toLocaleString(undefined, { 
                        month: 'short', 
                        day: 'numeric', 
                        hour: 'numeric', 
                        minute: '2-digit' 
                    }) : ''}`
                );
                show('upcomingNextWrap', true);
                
                // Color card by urgency
                const card = el('upcomingExamsCard');
                if (card && when) {
                    card.classList.remove('accent-success', 'accent-warning', 'accent-danger', 'accent-info', 'accent-muted');
                    const diffHrs = (when.getTime() - Date.now()) / 3600000;
                    if (diffHrs <= 24) card.classList.add('accent-danger');
                    else if (diffHrs <= 168) card.classList.add('accent-warning');
                    else card.classList.add('accent-info');
                }
            } else {
                show('upcomingNextWrap', false);
            }
            
        } catch (error) {
            console.error('[Dashboard] Error loading upcoming exams:', error);
            setText('upcomingExamsCount', '--');
        }
    }

    /**
     * Load today's schedule (kept separate for now)
     */
    async function loadTodaySchedule() {
        const tbody = el('todayScheduleTbody');
        if (!tbody) return;
        
        try {
            const start = new Date();
            start.setHours(0, 0, 0, 0);
            const end = new Date();
            end.setHours(23, 59, 59, 999);
            
            const url = `/NewFolder/student/backend/api/events.php?start=${start.toISOString()}&end=${end.toISOString()}`;
            const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
            
            if (!res.ok) throw new Error('Failed to load schedule');
            
            const data = await res.json();
            const events = Array.isArray(data?.events) ? data.events : [];
            
            if (events.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No events scheduled for today</td></tr>';
                return;
            }
            
            const html = events.slice(0, 5).map(event => {
                const startTime = event.start ? new Date(event.start).toLocaleTimeString(undefined, { 
                    hour: 'numeric', 
                    minute: '2-digit' 
                }) : '';
                const endTime = event.end ? new Date(event.end).toLocaleTimeString(undefined, { 
                    hour: 'numeric', 
                    minute: '2-digit' 
                }) : '';
                
                return `
                    <tr>
                        <td>${startTime}${endTime ? ' - ' + endTime : ''}</td>
                        <td>${escapeHtml(event.title || 'Event')}</td>
                        <td><span class="badge bg-${event.type === 'exam' ? 'danger' : 'primary'}">${escapeHtml(event.type || 'event')}</span></td>
                    </tr>
                `;
            }).join('');
            
            tbody.innerHTML = html;
            
        } catch (error) {
            console.error('[Dashboard] Error loading schedule:', error);
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Failed to load schedule</td></tr>';
        }
    }

    /**
     * Load violation history
     */
    async function loadViolationHistory() {
        const container = el('violationHistoryList');
        if (!container) return;
        
        try {
            const res = await fetch('/NewFolder/student/backend/api/violations.php?limit=5', {
                credentials: 'include',
                cache: 'no-store'
            });
            
            if (!res.ok) throw new Error('Failed to load violation history');
            
            const data = await res.json();
            const items = Array.isArray(data?.items) ? data.items : [];
            
            if (items.length === 0) {
                container.innerHTML = '<div class="list-group-item text-muted text-center">No violations recorded</div>';
                return;
            }
            
            const html = items.map(item => {
                const date = item.date ? new Date(item.date) : null;
                const dateStr = date ? date.toLocaleDateString(undefined, { 
                    month: 'short', 
                    day: 'numeric' 
                }) : '';
                
                const severityClass = item.severity === 'major' ? 'danger' : 
                                    item.severity === 'minor' ? 'warning' : 'info';
                
                return `
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">${escapeHtml(item.title || 'Violation')}</h6>
                                <p class="mb-1 small text-muted">${escapeHtml(item.description || '')}</p>
                                <small class="text-muted">${dateStr}</small>
                            </div>
                            <span class="badge bg-${severityClass} rounded-pill">${escapeHtml(item.severity || 'unknown')}</span>
                        </div>
                    </div>
                `;
            }).join('');
            
            container.innerHTML = html;
            
        } catch (error) {
            console.error('[Dashboard] Error loading violation history:', error);
            container.innerHTML = '<div class="list-group-item text-danger text-center">Failed to load violations</div>';
        }
    }

    /**
     * Format timestamp for display
     */
    function formatTimestamp(date) {
        const now = new Date();
        const today = now.toDateString() === date.toDateString();
        const yesterday = new Date(now.setDate(now.getDate() - 1)).toDateString() === date.toDateString();
        
        const time = date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
        
        if (today) return `Today, ${time}`;
        if (yesterday) return `Yesterday, ${time}`;
        return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + `, ${time}`;
    }

    /**
     * Listen for statistics updates
     */
    if (hasStatsManager && window.StudentStats?.on) {
        window.StudentStats.on('updated:dashboard', (data) => {
            console.log('[Dashboard] Statistics updated, refreshing display...');
            if (data.summary) updateSummaryCards(data.summary);
            if (data.performance_trend) updatePerformanceChart(data.performance_trend);
            if (data.subject_performance) updateSubjectChart(data.subject_performance);
            if (data.recent_courses) updateRecentCourses(data.recent_courses);
        });
    }

    /**
     * Listen for exam submissions to refresh data
     */
    window.addEventListener('exam-submitted', async () => {
        console.log('[Dashboard] Exam submitted, refreshing dashboard...');
        try { if (hasStatsManager && window.StudentStats?.invalidate) await window.StudentStats.invalidate(); } catch(_) {}
        await initializeDashboard();
    });

    /**
     * Listen for theme changes to update charts
     */
    document.addEventListener('theme-changed', () => {
        console.log('[Dashboard] Theme changed, updating charts...');
        if (hasStatsManager && window.StudentStats?.getCached) {
            const cached = window.StudentStats.getCached('dashboard');
            if (cached) {
                if (cached.performance_trend) updatePerformanceChart(cached.performance_trend);
                if (cached.subject_performance) updateSubjectChart(cached.subject_performance);
            }
        }
    });

    // Initialize dashboard
    await initializeDashboard();

    // Expose refresh function globally
    window.refreshDashboard = initializeDashboard;
    
    console.log('[Dashboard] Ready');
});
    /**
     * Load current section for the logged-in student
     */
    async function loadCurrentSection() {
        const nameEl = el('currentSectionName');
        const codeEl = el('currentSectionCode');
        if (!nameEl) return;
        try {
            const res = await fetch('/NewFolder/student/backend/api/sections.php', { credentials: 'include', cache: 'no-store' });
            const text = await res.text();
            let data = {};
            try { data = JSON.parse(text); } catch(_) { data = {}; }
            const sections = Array.isArray(data.sections) ? data.sections : [];
            if (sections.length > 0) {
                const s = sections[0];
                nameEl.textContent = s.name || '—';
                if (codeEl) codeEl.textContent = (s.code ? s.code : (s.department ? s.department : '')).toString();
            } else {
                nameEl.textContent = 'No section assigned';
                if (codeEl) codeEl.textContent = '';
            }
        } catch (err) {
            console.error('[Dashboard] Current section error:', err);
            nameEl.textContent = '—';
        }
    }

    /**
     * Load exam score progression (line chart with up/down arrows)
     */
    async function loadExamProgress() {
        const canvas = el('examProgressChart');
        if (!canvas) return;
        try {
            const res = await fetch('/NewFolder/student/backend/api/exams.php?type=results&page=1&per_page=100', {
                credentials: 'include', cache: 'no-store', headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Failed to load exam results');
            const data = await res.json();
            let items = Array.isArray(data.items) ? data.items : [];
            // Fallback to completed endpoint if results are empty
            if (items.length === 0) {
                const res2 = await fetch('/NewFolder/student/backend/api/exams.php?type=completed&page=1&per_page=100', {
                    credentials: 'include', cache: 'no-store', headers: { 'Accept': 'application/json' }
                });
                const data2 = await res2.json().catch(() => ({ items: [] }));
                items = Array.isArray(data2.items) ? data2.items : [];
            }
            if (items.length === 0) {
                const ctx = canvas.getContext('2d');
                ctx.font = '12px system-ui';
                ctx.fillStyle = '#6c757d';
                ctx.fillText('No completed exams yet or network unavailable', 10, 20);
                return;
            }
            // Normalize fields and sort by date ascending
            const normalizeDate = (it) => it.completed_at || it.date_taken || it.submitted_at || it.finished_at || null;
            const sorted = items.slice().sort((a,b) => new Date(normalizeDate(a)||0) - new Date(normalizeDate(b)||0));
            const labels = sorted.map(it => {
                const dtRaw = normalizeDate(it);
                const d = dtRaw ? new Date(dtRaw) : null;
                const title = (it.title || it.name || `Exam ${it.exam_id || it.id}`).toString();
                const dateStr = d ? d.toLocaleDateString(undefined, { month:'short', day:'numeric' }) : '';
                return dateStr ? `${dateStr} • ${title}` : title;
            });
            const scores = sorted.map(it => Number(it.score ?? it.score_percent ?? 0));

            const ctx = canvas.getContext('2d');
            const isDark = (document.documentElement.getAttribute('data-bs-theme') || 'light') === 'dark';
            const gridColor = isDark ? 'rgba(255,255,255,0.12)' : 'rgba(0,0,0,0.08)';
            const textColor = isDark ? 'rgba(255,255,255,0.8)' : 'rgba(33,37,41,0.8)';

            const arrowPlugin = {
                id: 'arrowPlugin',
                afterDatasetsDraw(chart) {
                    const {ctx, chartArea: {left, top, bottom}} = chart;
                    const meta = chart.getDatasetMeta(0);
                    const pts = meta?.data || [];
                    ctx.save();
                    pts.forEach((pt, i) => {
                        if (i === 0) return;
                        const prev = scores[i-1];
                        const curr = scores[i];
                        const up = curr >= prev;
                        ctx.fillStyle = up ? '#198754' : '#dc3545';
                        const x = pt.x;
                        const y = pt.y + (up ? -10 : 10);
                        // Draw simple arrow triangle
                        ctx.beginPath();
                        if (up) { // up arrow ▲
                            ctx.moveTo(x, y);
                            ctx.lineTo(x-6, y+10);
                            ctx.lineTo(x+6, y+10);
                        } else { // down arrow ▼
                            ctx.moveTo(x, y);
                            ctx.lineTo(x-6, y-10);
                            ctx.lineTo(x+6, y-10);
                        }
                        ctx.closePath();
                        ctx.fill();
                    });
                    ctx.restore();
                }
            };

            const chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Your Score (%)',
                        data: scores,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13,110,253,0.1)',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 3,
                        pointBackgroundColor: '#0d6efd'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (ctx) => `Score: ${Math.round(ctx.parsed.y)}%` } }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 100,
                            grid: { color: gridColor },
                            ticks: { color: textColor, callback: (v) => v + '%' }
                        },
                        x: { grid: { display: false }, ticks: { color: textColor } }
                    }
                },
                plugins: [arrowPlugin]
            });

            // Update Current Sem Grade delta based on previous exam
            try {
                const deltaBadge = el('currentGpaDeltaBadge');
                if (deltaBadge && Array.isArray(scores) && scores.length >= 2) {
                    const prev = Number(scores[scores.length - 2] || 0);
                    const curr = Number(scores[scores.length - 1] || 0);
                    const diff = curr - prev;
                    const isUp = diff >= 0;
                    const sign = isUp ? '+' : '';
                    deltaBadge.textContent = `${sign}${Math.abs(diff).toFixed(1)}%`;
                    deltaBadge.className = `badge ${isUp ? 'bg-success-subtle text-success border' : 'bg-danger-subtle text-danger border'} ms-2`;
                    deltaBadge.setAttribute('title', 'vs previous exam');
                }
            } catch(_) {}
        } catch (err) {
            console.error('[Dashboard] Exam progress error:', err);
        }
    }
