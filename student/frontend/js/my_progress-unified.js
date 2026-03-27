/**
 * My Progress - Unified Statistics Implementation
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

document.addEventListener('DOMContentLoaded', async function() {
    'use strict';

    // Ensure StatisticsManager is loaded
    if (!window.StudentStats) {
        console.error('[MyProgress] StatisticsManager not loaded!');
        return;
    }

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
     * Initialize My Progress page
     */
    async function initializeProgress() {
        try {
            console.log('[MyProgress] Initializing with unified statistics...');
            
            // Show loading states
            showLoadingStates();
            
            // Fetch progress data (cached automatically)
            const data = await window.StudentStats.fetch('progress');
            
            // Update all sections
            updateUI(data);
            
            console.log('[MyProgress] Initialization complete');
            
        } catch (error) {
            console.error('[MyProgress] Initialization error:', error);
            showErrorState();
        }
    }

    /**
     * Show loading states
     */
    function showLoadingStates() {
        const loadingHtml = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';
        document.getElementById('gpaValue').innerHTML = loadingHtml;
        document.getElementById('coursesCompleted').innerHTML = loadingHtml;
        document.getElementById('examAverage').innerHTML = loadingHtml;
        document.getElementById('completionRate').innerHTML = loadingHtml;
    }

    /**
     * Show error state
     */
    function showErrorState() {
        document.getElementById('gpaValue').textContent = '--';
        document.getElementById('coursesCompleted').textContent = '--';
        document.getElementById('examAverage').textContent = '--';
        document.getElementById('completionRate').textContent = '--';
    }

    /**
     * Update entire UI with fetched data
     */
    function updateUI(data) {
        updateSummaryCards(data.summary || {});
        initializeCharts(
            data.performance_trend || { semester: {labels:[], datasets:[]}, year: {labels:[], datasets:[]}, all: {labels:[], datasets:[]} },
            data.subject_performance || { labels: [], datasets: [] }
        );
        updateCurrentCourses(Array.isArray(data.current_courses) ? data.current_courses : []);
        updateInstructors(Array.isArray(data.current_courses) ? data.current_courses : []);
        updateLearningObjectives(Array.isArray(data.learning_objectives) ? data.learning_objectives : []);
        updateRecommendations(Array.isArray(data.recommendations) ? data.recommendations : []);
    }

    /**
     * Update summary stat cards
     */
    function updateSummaryCards(summary) {
        const safe = (v, d) => (v === null || v === undefined ? d : v);
        const gpa = summary.gpa || { value: null, change: null, change_period: '' };
        const courses = summary.courses_completed || { completed: 0, required: null };
        const examAvg = summary.exam_average || { value: null, change: null };
        const comp = summary.exam_completion_rate || { value: null, period: '', improvement_pp: null };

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
     * Initialize or update charts
     */
    function initializeCharts(performanceData, subjectData) {
        // Performance Trend Chart
        const performanceCtx = document.getElementById('performanceChart');
        if (performanceCtx) {
            const initial = performanceData.semester || { labels: [], datasets: [] };
            const perfLabels = initial.labels || [];
            const perfSets = initial.datasets || [];
            
            if (performanceChart) {
                performanceChart.destroy();
            }
            
            performanceChart = new Chart(performanceCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: perfLabels,
                    datasets: perfSets.map((ds, index) => ({
                        ...ds,
                        borderColor: index === 0 ? '#0d6efd' : '#198754',
                        backgroundColor: index === 0 ? 'rgba(13, 110, 253, 0.1)' : 'rgba(25, 135, 84, 0.1)',
                        tension: 0.4,
                        fill: true
                    }))
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: true },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { callback: (value) => value + '%' }
                        }
                    }
                }
            });
            
            // Setup time range selector
            const rangeSelect = document.getElementById('chartTimeRange');
            if (rangeSelect) {
                rangeSelect.addEventListener('change', function() {
                    const range = this.value;
                    const data = performanceData[range] || performanceData.semester;
                    performanceChart.data.labels = data.labels || [];
                    performanceChart.data.datasets = (data.datasets || []).map((ds, index) => ({
                        ...ds,
                        borderColor: index === 0 ? '#0d6efd' : '#198754',
                        backgroundColor: index === 0 ? 'rgba(13, 110, 253, 0.1)' : 'rgba(25, 135, 84, 0.1)',
                        tension: 0.4,
                        fill: true
                    }));
                    performanceChart.update();
                });
            }
        }

        // Subject Performance Chart
        const subjectCtx = document.getElementById('subjectBarChart');
        if (subjectCtx) {
            subjectRawData = subjectData;
            
            if (subjectBarChart) {
                subjectBarChart.destroy();
            }
            
            subjectBarChart = new Chart(subjectCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: subjectData.labels || [],
                    datasets: subjectData.datasets || []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: true }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { callback: (value) => value + '%' }
                        }
                    }
                }
            });
            
            // Setup subject controls
            setupSubjectControls();
        }
    }

    /**
     * Setup subject chart controls
     */
    function setupSubjectControls() {
        const sortSelect = document.getElementById('subjectSort');
        const toggleBtn = document.getElementById('subjectToggleCount');
        
        if (sortSelect) {
            sortSelect.addEventListener('change', function() {
                updateSubjectChart(this.value, toggleBtn ? parseInt(toggleBtn.dataset.count) : 5);
            });
        }
        
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                const counts = [5, 10, 'all'];
                const currentIndex = counts.indexOf(this.dataset.count === 'all' ? 'all' : parseInt(this.dataset.count));
                const nextIndex = (currentIndex + 1) % counts.length;
                const nextCount = counts[nextIndex];
                
                this.dataset.count = nextCount;
                this.textContent = nextCount === 'all' ? 'All' : `Top ${nextCount}`;
                
                updateSubjectChart(sortSelect ? sortSelect.value : 'desc', nextCount);
            });
        }
    }

    /**
     * Update subject chart with sorting and filtering
     */
    function updateSubjectChart(sortOrder, count) {
        if (!subjectBarChart || !subjectRawData) return;
        
        let labels = [...(subjectRawData.labels || [])];
        let datasets = (subjectRawData.datasets || []).map(ds => ({
            ...ds,
            data: [...(ds.data || [])]
        }));
        
        // Create index array for sorting
        const indices = labels.map((_, i) => i);
        
        // Sort based on first dataset (student scores)
        if (sortOrder === 'asc' || sortOrder === 'desc') {
            const studentData = datasets[0]?.data || [];
            indices.sort((a, b) => {
                const diff = studentData[a] - studentData[b];
                return sortOrder === 'asc' ? diff : -diff;
            });
        } else if (sortOrder === 'alpha') {
            indices.sort((a, b) => labels[a].localeCompare(labels[b]));
        }
        
        // Apply sorting
        labels = indices.map(i => labels[i]);
        datasets = datasets.map(ds => ({
            ...ds,
            data: indices.map(i => ds.data[i])
        }));
        
        // Apply count limit
        if (count !== 'all') {
            const limit = parseInt(count);
            labels = labels.slice(0, limit);
            datasets = datasets.map(ds => ({
                ...ds,
                data: ds.data.slice(0, limit)
            }));
        }
        
        subjectBarChart.data.labels = labels;
        subjectBarChart.data.datasets = datasets;
        subjectBarChart.update();
    }

    /**
     * Update current courses table
     */
    function updateCurrentCourses(courses) {
        const tbody = document.getElementById('currentCoursesTableBody');
        if (!tbody) return;
        
        if (courses.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center p-5">No active courses</td></tr>';
            return;
        }
        
        const html = courses.map(course => {
            const progressClass = course.progress >= 80 ? 'bg-success' :
                                 course.progress >= 60 ? 'bg-primary' :
                                 course.progress >= 40 ? 'bg-warning' : 'bg-danger';
            
            const gradeClass = course.current_grade >= 90 ? 'success' :
                              course.current_grade >= 80 ? 'primary' :
                              course.current_grade >= 70 ? 'warning' : 'danger';
            
            return `
                <tr>
                    <td>${escapeHtml(course.course_name)}</td>
                    <td>${escapeHtml(course.instructor)}</td>
                    <td>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar ${progressClass}" 
                                 role="progressbar" 
                                 style="width: ${course.progress}%"
                                 aria-valuenow="${course.progress}" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">${course.progress}%</div>
                        </div>
                    </td>
                    <td><span class="badge bg-${gradeClass}">${course.current_grade}%</span></td>
                    <td><span class="badge bg-secondary">${escapeHtml(course.status)}</span></td>
                </tr>
            `;
        }).join('');
        
        tbody.innerHTML = html;
    }

    /**
     * Update instructors section
     */
    function updateInstructors(courses) {
        const container = document.getElementById('instructorsContainer');
        const countBadge = document.getElementById('instructorCount');
        
        if (!container) return;
        
        if (!courses || courses.length === 0) {
            container.innerHTML = `
                <div class="col-12 text-center p-5">
                    <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No instructors assigned yet</p>
                </div>
            `;
            if (countBadge) countBadge.textContent = '0 Instructors';
            return;
        }

        // Extract unique instructors
        const instructorMap = new Map();
        courses.forEach(course => {
            if (course.instructor && course.instructor !== 'N/A' && course.instructor !== 'Not Assigned') {
                if (!instructorMap.has(course.instructor)) {
                    instructorMap.set(course.instructor, {
                        name: course.instructor,
                        email: course.instructor_email,
                        faculty_id: course.faculty_id,
                        courses: []
                    });
                }
                instructorMap.get(course.instructor).courses.push({
                    name: course.course_name || course.name || 'Unknown Course',
                    grade: course.current_grade || 0
                });
            }
        });

        const instructors = Array.from(instructorMap.values());
        if (countBadge) {
            countBadge.textContent = `${instructors.length} Instructor${instructors.length !== 1 ? 's' : ''}`;
        }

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
        container.innerHTML = instructors.map(instructor => {
            const avgGrade = calculateAverage(instructor.courses);
            const progressBarClass = getProgressBarClass(avgGrade);
            
            return `
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                    <i class="fas fa-user-tie fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold">${escapeHtml(instructor.name)}</h6>
                                    <small class="text-muted">${instructor.courses.length} Course${instructor.courses.length !== 1 ? 's' : ''}</small>
                                </div>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block mb-1">Courses:</small>
                                ${instructor.courses.map(course => `
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-light text-dark small">${escapeHtml(course.name)}</span>
                                        <span class="badge ${getGradeBadgeClass(course.grade)} small">${course.grade}%</span>
                                    </div>
                                `).join('')}
                            </div>
                            <div class="mt-3">
                                <small class="text-muted">Average Performance:</small>
                                <div class="progress mt-1" style="height: 8px;">
                                    <div class="progress-bar ${progressBarClass}" 
                                         role="progressbar" 
                                         style="width: ${avgGrade}%"
                                         aria-valuenow="${avgGrade}" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted">${avgGrade}%</small>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    /**
     * Update learning objectives
     */
    function updateLearningObjectives(objectives) {
        const container = document.getElementById('learningObjectivesContainer');
        if (!container) return;
        
        if (objectives.length === 0) {
            container.innerHTML = '<p class="text-muted">No learning objectives available</p>';
            return;
        }
        
        const html = objectives.map(obj => {
            const statusClass = obj.status === 'on_track' ? 'success' : 'warning';
            const icon = obj.status === 'on_track' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            return `
                <div class="mb-3 p-3 border rounded">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0">${escapeHtml(obj.title)}</h6>
                        <i class="fas ${icon} text-${statusClass}"></i>
                    </div>
                    <p class="text-muted small mb-2">${escapeHtml(obj.description)}</p>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-${statusClass}" 
                             role="progressbar" 
                             style="width: ${obj.progress}%"
                             aria-valuenow="${obj.progress}" 
                             aria-valuemin="0" 
                             aria-valuemax="100"></div>
                    </div>
                    <small class="text-muted">${obj.progress}% complete</small>
                </div>
            `;
        }).join('');
        
        container.innerHTML = html;
    }

    /**
     * Update recommendations
     */
    function updateRecommendations(recommendations) {
        const container = document.getElementById('recommendationsContainer');
        if (!container) return;
        
        if (recommendations.length === 0) {
            container.innerHTML = '<p class="text-muted">No recommendations at this time</p>';
            return;
        }
        
        const html = recommendations.map(rec => {
            const colorClass = rec.priority === 'high' ? 'danger' :
                              rec.priority === 'medium' ? 'warning' : 'info';
            
            return `
                <div class="alert alert-${colorClass} d-flex align-items-start mb-2">
                    <i class="fas ${rec.icon || 'fa-info-circle'} me-2 mt-1"></i>
                    <div>
                        <strong>${escapeHtml(rec.title)}</strong>
                        <p class="mb-0 small">${escapeHtml(rec.description)}</p>
                    </div>
                </div>
            `;
        }).join('');
        
        container.innerHTML = html;
    }

    /**
     * Helper functions
     */
    function calculateAverage(courses) {
        if (!courses || courses.length === 0) return 0;
        const sum = courses.reduce((acc, course) => acc + (parseFloat(course.grade) || 0), 0);
        return Math.round(sum / courses.length);
    }

    function getGradeBadgeClass(grade) {
        const g = parseFloat(grade) || 0;
        if (g >= 90) return 'bg-success';
        if (g >= 80) return 'bg-primary';
        if (g >= 70) return 'bg-warning';
        return 'bg-danger';
    }

    function getProgressBarClass(avg) {
        if (avg >= 90) return 'bg-success';
        if (avg >= 80) return 'bg-primary';
        if (avg >= 70) return 'bg-warning';
        return 'bg-danger';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    /**
     * Listen for statistics updates
     */
    window.StudentStats.on('updated:progress', (data) => {
        console.log('[MyProgress] Statistics updated, refreshing display...');
        updateUI(data);
    });

    /**
     * Listen for exam submissions to refresh data
     */
    window.addEventListener('exam-submitted', async () => {
        console.log('[MyProgress] Exam submitted, invalidating cache...');
        await window.StudentStats.invalidate();
        await initializeProgress();
    });

    // Initialize
    await initializeProgress();

    // Expose refresh function globally
    window.refreshProgress = initializeProgress;
    
    console.log('[MyProgress] Ready');
});
