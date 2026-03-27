document.addEventListener('DOMContentLoaded', function() {
    const API_URL = '/NewFolder/student/backend/api/progress_data_new.php'; // NEW CLEAN API

    // Chart instances
    let performanceChart, subjectBarChart;
    let subjectRawData = { labels: [], datasets: [] };

    // Register Chart.js plugins if available
    if (window.Chart) {
        try {
            if (window.ChartDataLabels) Chart.register(window.ChartDataLabels);
            if (window['chartjs-plugin-annotation']) Chart.register(window['chartjs-plugin-annotation']);
        } catch (e) { /* no-op */ }
    }

    /**
     * Fetches progress data from the API.
     */
    async function fetchProgressData() {
        try {
            const response = await fetch(API_URL, { credentials: 'include', cache: 'no-store' });
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            if (!data || data.success === false) {
                console.warn('Progress API returned error or empty payload:', data);
                return showErrorState();
            }
            updateUI(data || {});
        } catch (error) {
            console.error('Failed to fetch progress data:', error);
            showErrorState();
        }
    }

    /**
     * Updates the entire UI with the fetched data.
     * @param {object} data - The data object from the API.
     */
    function updateUI(data) {
        updateSummaryCards(data && data.summary ? data.summary : {});
        initializeCharts(
            data && data.performance_trend ? data.performance_trend : { semester:{labels:[],datasets:[]}, year:{labels:[],datasets:[]}, all:{labels:[],datasets:[]} },
            data && data.subject_performance ? data.subject_performance : { labels:[], datasets:[] }
        );
        updateCurrentCourses(Array.isArray(data && data.current_courses) ? data.current_courses : []);
        updateInstructors(Array.isArray(data && data.current_courses) ? data.current_courses : []);
        updateLearningObjectives(Array.isArray(data && data.learning_objectives) ? data.learning_objectives : []);
        updateRecommendations(Array.isArray(data && data.recommendations) ? data.recommendations : []);
    }

    /**
     * Updates the instructors section with unique instructors from courses
     * @param {Array} courses - Array of course objects
     */
    function updateInstructors(courses) {
        const container = document.getElementById('instructorsContainer');
        const countBadge = document.getElementById('instructorCount');
        
        if (!courses || courses.length === 0) {
            container.innerHTML = `
                <div class="col-12 text-center p-5">
                    <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No instructors assigned yet</p>
                </div>
            `;
            countBadge.textContent = '0 Instructors';
            return;
        }

        // Extract unique instructors
        const instructorMap = new Map();
        courses.forEach(course => {
            if (course.instructor && course.instructor !== 'N/A') {
                if (!instructorMap.has(course.instructor)) {
                    instructorMap.set(course.instructor, {
                        name: course.instructor,
                        courses: [],
                        totalStudents: 0
                    });
                }
                instructorMap.get(course.instructor).courses.push({
                    name: course.course_name || course.name || 'Unknown Course',
                    grade: course.current_grade || 0
                });
            }
        });

        const instructors = Array.from(instructorMap.values());
        countBadge.textContent = `${instructors.length} Instructor${instructors.length !== 1 ? 's' : ''}`;

        if (instructors.length === 0) {
            container.innerHTML = `
                <div class="col-12 text-center p-5">
                    <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No instructor information available</p>
                </div>
            `;
            return;
        }

        // Generate instructor cards
        container.innerHTML = instructors.map(instructor => `
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                <i class="fas fa-user-tie fa-2x text-primary"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold">${instructor.name}</h6>
                                <small class="text-muted">${instructor.courses.length} Course${instructor.courses.length !== 1 ? 's' : ''}</small>
                            </div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted d-block mb-1">Courses:</small>
                            ${instructor.courses.map(course => `
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-light text-dark small">${course.name}</span>
                                    <span class="badge ${getGradeBadgeClass(course.grade)} small">${course.grade}%</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">Average Performance:</small>
                            <div class="progress mt-1" style="height: 8px;">
                                <div class="progress-bar ${getProgressBarClass(calculateAverage(instructor.courses))}" 
                                     role="progressbar" 
                                     style="width: ${calculateAverage(instructor.courses)}%"
                                     aria-valuenow="${calculateAverage(instructor.courses)}" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100"></div>
                            </div>
                            <small class="text-muted">${calculateAverage(instructor.courses)}%</small>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    /**
     * Calculate average grade from courses
     */
    function calculateAverage(courses) {
        if (!courses || courses.length === 0) return 0;
        const sum = courses.reduce((acc, course) => acc + (parseFloat(course.grade) || 0), 0);
        return Math.round(sum / courses.length);
    }

    /**
     * Get badge class based on grade
     */
    function getGradeBadgeClass(grade) {
        const g = parseFloat(grade) || 0;
        if (g >= 90) return 'bg-success';
        if (g >= 80) return 'bg-primary';
        if (g >= 70) return 'bg-warning';
        return 'bg-danger';
    }

    /**
     * Get progress bar class based on average
     */
    function getProgressBarClass(avg) {
        if (avg >= 90) return 'bg-success';
        if (avg >= 80) return 'bg-primary';
        if (avg >= 70) return 'bg-warning';
        return 'bg-danger';
    }

    /**
     * Updates the summary stat cards.
     * @param {object} summary - The summary data.
     */
    function updateSummaryCards(summary) {
        const safe = (v, d) => (v === null || v === undefined ? d : v);
        const gpa = summary && summary.gpa ? summary.gpa : { value: null, change: null, change_period: '' };
        const courses = summary && summary.courses_completed ? summary.courses_completed : { completed: 0, required: null };
        const examAvg = summary && summary.exam_average ? summary.exam_average : { value: null, change: null };
        const comp = summary && summary.exam_completion_rate ? summary.exam_completion_rate : { value: null, period: '', improvement_pp: null };

        // Overall GPA
        const gpaVal = safe(gpa.value, 0);
        document.getElementById('gpaValue').textContent = (gpaVal ? Number(gpaVal).toFixed(2) : '—');
        const gpaChange = document.getElementById('gpaChange');
        if (gpa.change === null || gpa.change === undefined) {
            gpaChange.textContent = '';
            gpaChange.className = 'text-muted';
        } else {
            gpaChange.innerHTML = `<i class="fas fa-arrow-${gpa.change >= 0 ? 'up' : 'down'}"></i> ${Math.abs(gpa.change)} from ${gpa.change_period || 'last period'}`;
            gpaChange.className = gpa.change >= 0 ? 'text-success' : 'text-danger';
        }

        // Courses Completed
        document.getElementById('coursesCompleted').textContent = safe(courses.completed, 0);
        document.getElementById('coursesRequired').textContent = courses.required ? `Out of ${courses.required} required` : '';

        // Exam Average
        const examVal = safe(examAvg.value, null);
        document.getElementById('examAverage').textContent = examVal === null ? '—' : `${examVal}%`;
        const examChange = document.getElementById('examAvgChange');
        if (examAvg.change === null || examAvg.change === undefined) {
            examChange.textContent = '';
            examChange.className = 'text-muted';
        } else {
            examChange.innerHTML = `<i class="fas fa-arrow-${examAvg.change >= 0 ? 'up' : 'down'}"></i> ${Math.abs(examAvg.change)}%`;
            examChange.className = examAvg.change >= 0 ? 'text-success' : 'text-danger';
        }

        // Exam Completion Rate
        const crVal = safe(comp.value, null);
        const crNode = document.getElementById('completionRate');
        if (crNode) crNode.textContent = crVal === null ? '—' : `${crVal}%`;
        const crPer = document.getElementById('completionPeriod');
        if (crPer) crPer.textContent = comp.period ? `Last ${comp.period}` : '';
        const crDelta = document.getElementById('completionDelta');
        if (crDelta) {
            if (comp.improvement_pp === null || comp.improvement_pp === undefined) {
                crDelta.textContent = '';
                crDelta.className = 'text-muted';
            } else {
                const sign = comp.improvement_pp >= 0 ? '+' : '−';
                crDelta.innerHTML = `<span class="${comp.improvement_pp >= 0 ? 'text-success' : 'text-danger'}"><i class="fas fa-arrow-${comp.improvement_pp >= 0 ? 'up' : 'down'}"></i> ${sign}${Math.abs(comp.improvement_pp)} pp vs prev 30d</span>`;
            }
        }
    }

    /**
     * Initializes or updates the charts.
     * @param {object} performanceData - Data for the performance line chart.
     * @param {object} subjectData - Data for the Subject Performance chart.
     */
    function initializeCharts(performanceData, subjectData) {
        // Performance Trend Chart with average line and dynamic scale
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        const initial = performanceData.semester || { labels: [], datasets: [] };
        const perfLabels = initial.labels || [];
        const perfSets = initial.datasets || [];
        const avgVal = calcAverage(perfSets[0] && Array.isArray(perfSets[0].data) ? perfSets[0].data : []);
        performanceChart = new Chart(performanceCtx, {
            type: 'line',
            data: {
                labels: perfLabels,
                datasets: perfSets.map((ds, index) => ({
                    ...ds,
                    borderColor: index === 0 ? '#0d6efd' : '#198754',
                    backgroundColor: index === 0 ? 'rgba(13, 110, 253, 0.12)' : 'rgba(25, 135, 84, 0.12)',
                    tension: 0.35,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    fill: true
                }))
            },
            options: withAvgAnnotation(chartOptions.performance, avgVal)
        });

        // Subject Performance (Grouped Bar)
        subjectRawData = {
            labels: Array.isArray(subjectData.labels) ? subjectData.labels.slice() : [],
            datasets: Array.isArray(subjectData.datasets) ? subjectData.datasets.slice() : []
        };
        buildAndRenderSubjectChart();

        // Add event listener for time range change
        document.getElementById('chartTimeRange').addEventListener('change', function() {
            const timeRange = this.value;
            const trendData = performanceData && performanceData[timeRange] ? performanceData[timeRange] : { labels: [], datasets: [] };
            performanceChart.data.labels = trendData.labels || [];
            performanceChart.data.datasets.forEach((dataset, index) => {
                const ds = (trendData.datasets && trendData.datasets[index]) ? trendData.datasets[index] : { data: [] };
                dataset.data = ds.data || [];
            });
            // Recompute average line (fixed 0–100 scale)
            const avg = calcAverage(trendData.datasets && trendData.datasets[0] ? trendData.datasets[0].data || [] : []);
            performanceChart.options = withAvgAnnotation(chartOptions.performance, avg);
            performanceChart.update();
        });

        // Subject sort and Top N toggle
        const sortSelect = document.getElementById('subjectSort');
        const topBtn = document.getElementById('subjectToggleCount');
        if (sortSelect) sortSelect.addEventListener('change', buildAndRenderSubjectChart);
        if (topBtn) topBtn.addEventListener('click', function(){
            const current = parseInt(this.dataset.count || '5', 10);
            const next = current === 5 ? 10 : (current === 10 ? 0 : 5); // 0 = All
            this.dataset.count = String(next);
            this.textContent = next === 0 ? 'All' : `Top ${next}`;
            buildAndRenderSubjectChart();
        });
    }

    function buildAndRenderSubjectChart(){
        const canvas = document.getElementById('subjectBarChart');
        if (!canvas) return;

        const labels = subjectRawData.labels.slice();
        const yourIdx = 0; // assuming datasets[0] = Your Performance
        const classIdx = 1; // datasets[1] = Class Average
        const your = subjectRawData.datasets[yourIdx] && subjectRawData.datasets[yourIdx].data ? subjectRawData.datasets[yourIdx].data.slice() : [];
        const cls = subjectRawData.datasets[classIdx] && subjectRawData.datasets[classIdx].data ? subjectRawData.datasets[classIdx].data.slice() : [];

        // Zip data for sorting
        const rows = labels.map((label, i) => ({ label, your: your[i] ?? null, cls: cls[i] ?? null }));

        const sortSelect = document.getElementById('subjectSort');
        const mode = sortSelect ? sortSelect.value : 'desc';
        rows.sort((a,b)=>{
            const av = a.your ?? -Infinity; const bv = b.your ?? -Infinity;
            if (mode === 'asc') return (av - bv);
            if (mode === 'alpha') return String(a.label).localeCompare(String(b.label));
            return (bv - av); // desc by your score
        });

        // Top N
        const topBtn = document.getElementById('subjectToggleCount');
        const n = topBtn ? parseInt(topBtn.dataset.count || '5',10) : 5;
        const sliced = (n && n > 0) ? rows.slice(0, Math.min(n, rows.length)) : rows;

        const outLabels = sliced.map(r=>r.label);
        const outYour = sliced.map(r=>r.your);
        const outCls = sliced.map(r=>r.cls);

        const data = {
            labels: outLabels,
            datasets: [
                {
                    label: 'You',
                    data: outYour,
                    backgroundColor: 'rgba(13,110,253,0.6)',
                    borderColor: '#0d6efd',
                    borderWidth: 1,
                    maxBarThickness: 28,
                },
                {
                    label: 'Class Avg',
                    data: outCls,
                    backgroundColor: 'rgba(25,135,84,0.6)',
                    borderColor: '#198754',
                    borderWidth: 1,
                    maxBarThickness: 28,
                }
            ]
        };

        const options = {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: { label: (ctx)=> `${ctx.dataset.label}: ${ctx.formattedValue}%` }
                },
                datalabels: {
                    anchor: 'end',
                    align: 'right',
                    color: (ctx)=> getComputedStyle(document.documentElement).getPropertyValue('--bs-body-color') || '#212529',
                    formatter: (v)=> (v === null || v === undefined ? '—' : `${v}%`),
                    clamp: true
                }
            },
            scales: {
                x: { min: 0, max: 100, ticks: { callback: (v)=> v + '%' } },
                y: { ticks: { autoSkip: false } }
            }
        };

        if (subjectBarChart) {
            subjectBarChart.data = data;
            subjectBarChart.options = options;
            subjectBarChart.update();
        } else {
            const ctx = canvas.getContext('2d');
            subjectBarChart = new Chart(ctx, { type: 'bar', data, options });
        }
    }

    /**
     * Populates the current courses table.
     * @param {Array} courses - Array of course objects.
     */
    function updateCurrentCourses(courses) {
        const tbody = document.getElementById('currentCoursesTableBody');
        tbody.innerHTML = ''; // Clear existing rows
        courses.forEach(course => {
            const statusClass = course.status.toLowerCase().replace(' ', '-');
            const row = `
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="course-icon bg-primary-subtle text-primary rounded p-2 me-3">
                                <i class="${course.icon}"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">${course.course_name}</h6>
                                <small class="text-muted">${course.course_description}</small>
                            </div>
                        </div>
                    </td>
                    <td>${course.instructor}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1" style="height: 8px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: ${course.progress}%" aria-valuenow="${course.progress}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <span class="ms-2">${course.progress}%</span>
                        </div>
                    </td>
                    <td>${course.grade} (${course.grade_percent}%)</td>
                    <td><span class="progress-badge ${statusClass}">${course.status}</span></td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
    }

    /**
     * Populates the learning objectives progress bars.
     * @param {Array} objectives - Array of objective objects.
     */
    function updateLearningObjectives(objectives) {
        const container = document.getElementById('learningObjectivesContainer');
        container.innerHTML = ''; // Clear existing content
        objectives.forEach(obj => {
            const objectiveHTML = `
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-1">
                        <h6>${obj.name}</h6>
                        <span>${obj.progress}%</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: ${obj.progress}%" aria-valuenow="${obj.progress}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            `;
            container.innerHTML += objectiveHTML;
        });
    }

    /**
     * Populates the improvement recommendations.
     * @param {Array} recommendations - Array of recommendation objects.
     */
    function updateRecommendations(recommendations) {
        const container = document.getElementById('recommendationsContainer');
        container.innerHTML = ''; // Clear existing content
        recommendations.forEach((rec, index) => {
            const borderClass = index < recommendations.length - 1 ? 'border-bottom' : '';
            const recHTML = `
                <div class="d-flex mb-3 pb-3 ${borderClass}">
                    <div class="flex-shrink-0 me-3">
                        <div class="${rec.icon_bg} ${rec.icon_color} rounded-circle p-2" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="${rec.icon}"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="mb-1">${rec.title}</h6>
                        <p class="mb-1 text-muted">${rec.text}</p>
                        <a href="${rec.action_url}" class="btn btn-sm btn-outline-primary mt-1">${rec.action_text}</a>
                    </div>
                </div>
            `;
            container.innerHTML += recHTML;
        });
    }

    /**
     * Displays an error state in the UI if the API call fails.
     */
    function showErrorState() {
        const mainContent = document.querySelector('.content-body');
        mainContent.innerHTML = `
            <div class="alert alert-danger text-center">
                <h4 class="alert-heading">Could not load progress data</h4>
                <p>There was an issue retrieving your academic progress. Please try refreshing the page or contact support if the problem persists.</p>
            </div>
        `;
    }

    // Chart.js global configurations
    const chartOptions = {
        performance: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                y: { min: 0, max: 100, ticks: { callback: value => value + '%' } },
                x: { ticks: { callback: value => value + '%' } }
            }
        },
        radar: {}
    };

    // Helpers
    function calcAverage(arr){
        const nums = (arr || []).filter(v=> typeof v === 'number' && !isNaN(v));
        if (!nums.length) return null;
        const sum = nums.reduce((a,b)=>a+b,0);
        return Math.round(sum / nums.length);
    }
    function calcExtent(arr){
        const nums = (arr || []).filter(v=> typeof v === 'number' && !isNaN(v));
        if (!nums.length) return { min: 0, max: 100 };
        const min = Math.min(...nums);
        const max = Math.max(...nums);
        const pad = 5;
        return { min: Math.max(0, Math.floor((min - pad) / 5) * 5), max: Math.min(100, Math.ceil((max + pad) / 5) * 5) };
    }
    function withAvgAnnotation(baseOptions, avg){
        const opts = JSON.parse(JSON.stringify(baseOptions));
        // Always fix the Y scale to 0–100
        if (!opts.scales.y) opts.scales.y = {};
        opts.scales.y.min = 0;
        opts.scales.y.max = 100;

        if (avg !== null && typeof avg === 'number' && window['chartjs-plugin-annotation']) {
            opts.plugins = opts.plugins || {};
            const sty = avgColorStyle(avg);
            opts.plugins.annotation = {
                annotations: {
                    avgLine: {
                        type: 'line',
                        scaleID: 'y',
                        value: avg,
                        borderColor: sty.border,
                        borderDash: [6,6],
                        borderWidth: 1,
                        label: {
                            display: true,
                            content: `Avg ${avg}%`,
                            position: 'end',
                            backgroundColor: sty.bg,
                            color: sty.text
                        }
                    }
                }
            };
        } else if (opts.plugins) {
            // Remove annotation if no avg
            delete opts.plugins.annotation;
        }
        return opts;
    }

    function avgColorStyle(avg){
        // Solid backgrounds with good contrast for the Avg capsule
        // ≥90 green, 50–89 orange, 20–49 orange (lighter border), <20 red
        if (avg >= 90) return { border: '#198754', bg: '#198754', text: '#ffffff' };
        if (avg >= 50) return { border: '#fd7e14', bg: '#fd7e14', text: '#ffffff' };
        if (avg >= 20) return { border: '#fd7e14', bg: '#ffb56b', text: '#212529' };
        return { border: '#dc3545', bg: '#dc3545', text: '#ffffff' };
    }

    // Initial data fetch
    fetchProgressData();
});
