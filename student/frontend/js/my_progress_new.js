/**
 * My Progress - Remastered Controller
 * Consumes unified ProgressService API
 */

(function () {
    'use strict';

    const UI = {
        cards: {
            c1: {
                val: document.getElementById('pendingExamsCount'),
                label: document.getElementById('labelPendingExams'),
                icon: null
            }, // Icon handled dynamically
            c2: {
                val: document.getElementById('examsCompleted'),
                label: document.getElementById('labelExamsCompleted')
            },
            c3: {
                val: document.getElementById('averageScore'),
                label: document.getElementById('labelAverageScore')
            },
            c4: { val: document.getElementById('studyHours') }
        },
        charts: {
            performance: document.getElementById('examProgressChart'),
            noData: document.getElementById('examProgressNoData')
        },
        lists: {
            violations: document.getElementById('violationsList')
        }
    };

    // Find Card 1 Icon container
    if (UI.cards.c1.val) {
        UI.cards.c1.icon = UI.cards.c1.val.closest('.stat-card')?.querySelector('.stat-icon');
    }

    document.addEventListener('DOMContentLoaded', init);

    async function init() {
        try {
            await loadProgressData();
            loadViolations(); // Keep violations separate as it's a distinct domain
        } catch (e) {
            console.error('Initialization error:', e);
        }
    }

    async function loadProgressData() {
        try {
            // Get params
            const params = new URLSearchParams(window.location.search);
            const sectionId = params.get('section_id') || '';

            const response = await fetch(
                `/NewFolder/student/backend/api/progress_summary.php?section_id=${sectionId}`
            );
            if (!response.ok) throw new Error('API Error');

            const json = await response.json();
            if (json.success && json.data) {
                renderOverview(json.data.overview);
                renderCharts(json.data.exams.history);
            }
        } catch (e) {
            console.error('Load Error:', e);
        }
    }

    function renderOverview(overview) {
        if (!overview) return;

        // Card 1
        if (UI.cards.c1.val) UI.cards.c1.val.textContent = overview.card1.value;
        if (UI.cards.c1.label) UI.cards.c1.label.textContent = overview.card1.label;
        if (UI.cards.c1.icon && overview.card1.icon) {
            // Map icon names to FontAwesome
            const icons = {
                tasks: 'fa-tasks',
                trophy: 'fa-trophy',
                'graduation-cap': 'fa-graduation-cap',
                'chart-bar': 'fa-chart-bar'
            };
            const faClass = icons[overview.card1.icon] || 'fa-tasks';
            UI.cards.c1.icon.innerHTML = `<i class="fas ${faClass} text-white"></i>`;
        }

        // Card 2
        if (UI.cards.c2.val) UI.cards.c2.val.textContent = overview.card2.value;
        if (UI.cards.c2.label) UI.cards.c2.label.textContent = overview.card2.label;

        // Card 3
        if (UI.cards.c3.val) UI.cards.c3.val.textContent = overview.card3.value;
        if (UI.cards.c3.label) UI.cards.c3.label.textContent = overview.card3.label;

        // Card 4 (Study Hours - Static for now or calc from backend if passed)
        // The backend didn't explicitly pass card4 in overview, let's fix that or leave as 0
        // We'll leave as is or update if we add it to backend
    }

    function renderCharts(history) {
        if (!UI.charts.performance) return;

        if (!history || history.length === 0) {
            UI.charts.performance.style.display = 'none';
            if (UI.charts.noData) UI.charts.noData.classList.remove('d-none');
            if (UI.charts.noData) UI.charts.noData.classList.add('d-flex');
            return;
        }

        UI.charts.performance.style.display = 'block';
        if (UI.charts.noData) UI.charts.noData.classList.add('d-none');
        if (UI.charts.noData) UI.charts.noData.classList.remove('d-flex');

        // Dynamic width for horizontal scrolling
        const container = document.getElementById('examProgressChartContainer');
        if (container) {
            // Approx 100px per data point to ensure labels don't clump
            const minWidth = history.length * 100;
            container.style.width = `${Math.max(minWidth, 100)}px`;
            // Note: CSS min-width: 100% in parent handles the case where there are few items
        }

        const ctx = UI.charts.performance.getContext('2d');
        const labels = history.map((h) => {
            const date = new Date(h.completed_at).toLocaleDateString();
            return h.title ? `${h.title} (${date})` : date;
        });
        const data = history.map((h) => parseFloat(h.percentage));

        // Gradient
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(16, 185, 129, 0.2)');
        gradient.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Score (%)',
                        data: data,
                        borderColor: '#10b981',
                        backgroundColor: gradient,
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#10b981',
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: (v) => v + '%' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    async function loadViolations() {
        try {
            const res = await fetch(
                '/NewFolder/student/backend/api/student_violations.php?action=timeline&limit=5'
            );
            const json = await res.json();
            const list = UI.lists.violations;
            if (!list) return;

            if (json.success && json.data && json.data.length > 0) {
                list.innerHTML = json.data
                    .map(
                        (v) => `
                    <tr>
                        <td><small class="text-muted">${new Date(v.created_at).toLocaleDateString()}</small></td>
                        <td>${v.exam?.title || 'Exam'}</td>
                        <td><span class="badge bg-light text-dark">${v.type}</span></td>
                        <td>${v.status === 'resolved' ? '<span class="badge bg-success">Resolved</span>' : '<span class="badge bg-warning">Pending</span>'}</td>
                    </tr>
                `
                    )
                    .join('');
            } else {
                list.innerHTML =
                    '<tr><td colspan="4" class="text-center text-muted">No violations found</td></tr>';
            }
        } catch (e) {
            // Silent fail
        }
    }
})();
