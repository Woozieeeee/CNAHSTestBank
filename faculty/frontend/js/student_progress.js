/**
 * Student Progress Management
 * Handles student progress tracking, performance analytics, and data visualization
 */

const StudentProgress = {
    currentPage: 1,
    itemsPerPage: 10,
    totalItems: 0,
    filters: {
        course: '',
        performance: '',
        search: ''
    },
    charts: {
        performance: null,
        distribution: null
    },

    /**
     * Initialize the student progress module
     */
    init() {
        console.log('Initializing Student Progress module...');
        this.initializeEventListeners();
        this.initializeSelect2();
        this.loadCourses();
        this.loadOverview();
        this.loadStudents();
    },

    /**
     * Initialize event listeners
     */
    initializeEventListeners() {
        // Refresh button
        $('#refresh-data-btn').on('click', () => {
            this.refreshData();
        });

        // Filter changes
        $('#courseFilter').on('change', (e) => {
            this.filters.course = $(e.target).val();
            this.currentPage = 1;
            this.loadStudents();
            this.loadOverview();
        });

        $('#performanceFilter').on('change', (e) => {
            this.filters.performance = $(e.target).val();
            this.currentPage = 1;
            this.loadStudents();
        });

        // Search
        let searchTimeout;
        const $searchInput = $('#studentSearch');
        const $clearBtn = $('#clearSearchBtn');

        $searchInput.on('input', (e) => {
            // Show/hide clear button
            if ($(e.target).val().length > 0) {
                $clearBtn.show();
            } else {
                $clearBtn.hide();
            }

            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.filters.search = $(e.target).val();
                this.currentPage = 1;
                this.loadStudents();
            }, 500);
        });

        // Clear search
        $clearBtn.on('click', () => {
            $searchInput.val('');
            $clearBtn.hide();
            this.filters.search = '';
            this.currentPage = 1;
            this.loadStudents();
        });

        // Export buttons
        $('[data-action="export"]').on('click', () => {
            this.exportData();
        });

        // Chart time range
        $('#chartTimeRange').on('change', () => {
            this.loadOverview();
        });
    },

    /**
     * Initialize Select2 dropdowns
     */
    initializeSelect2() {
        if ($.fn && $.fn.select2) {
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }
    },

    /**
     * Load courses for filter dropdown
     */
    async loadCourses() {
        try {
            const response = await fetch(
                '/NewFolder/faculty/backend/api/student_progress.php?action=courses',
                {
                    credentials: 'include'
                }
            );
            const data = await response.json();

            if (data.success) {
                const $courseFilter = $('#courseFilter');
                $courseFilter.find('option:not(:first)').remove();

                data.courses.forEach((course) => {
                    $courseFilter.append(`
                        <option value="${course.id}">${course.code} - ${course.name}</option>
                    `);
                });
            }
        } catch (error) {
            console.error('Error loading courses:', error);
        }
    },

    /**
     * Load overview statistics and charts
     */
    async loadOverview() {
        try {
            const params = new URLSearchParams({
                action: 'overview',
                course_id: this.filters.course || ''
            });

            const response = await fetch(
                `/NewFolder/faculty/backend/api/student_progress.php?${params}`,
                {
                    credentials: 'include'
                }
            );
            const data = await response.json();

            if (data.success) {
                this.updateStatistics(data.statistics);
                this.updateCharts(data.charts);
            } else {
                console.error('Error loading overview:', data.message);
                this.showError(data.message);
            }
        } catch (error) {
            console.error('Error loading overview:', error);
            this.showError('Failed to load overview data');
        }
    },

    /**
     * Update statistics cards
     */
    updateStatistics(stats) {
        // Class Average
        $('#class-average').text(stats.class_average ? `${stats.class_average}%` : '--');
        $('#class-average-detail').text(
            stats.total_students > 0 ? `${stats.total_students} students` : 'No data'
        );

        // Passing Rate
        $('#passing-rate').text(stats.passing_rate ? `${stats.passing_rate}%` : '--');
        $('#passing-rate-detail').text(
            stats.passing_students ? `${stats.passing_students} passing` : 'No data'
        );

        // At-Risk Students
        $('#at-risk-count').text(stats.at_risk_count || '0');
        $('#at-risk-detail').text(stats.at_risk_count > 0 ? 'Need attention' : 'All on track');

        // Total Students
        $('#total-students').text(stats.total_students || '0');
        $('#total-students-detail').text('Enrolled students');
    },

    /**
     * Update charts
     */
    updateCharts(chartData) {
        this.updatePerformanceChart(chartData.performance_trend);
        this.updateDistributionChart(chartData.distribution);
    },

    /**
     * Update performance trend chart
     */
    updatePerformanceChart(data) {
        const ctx = document.getElementById('performanceChart');
        if (!ctx) return;

        // Destroy existing chart
        if (this.charts.performance) {
            this.charts.performance.destroy();
        }

        this.charts.performance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels || [],
                datasets: [
                    {
                        label: 'Average Score',
                        data: data.values || [],
                        borderColor: '#786dff',
                        backgroundColor: 'rgba(120, 109, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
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
                        ticks: {
                            callback: function (value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
    },

    /**
     * Update distribution chart
     */
    updateDistributionChart(data) {
        const ctx = document.getElementById('distributionChart');
        if (!ctx) return;

        // Destroy existing chart
        if (this.charts.distribution) {
            this.charts.distribution.destroy();
        }

        this.charts.distribution = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Excellent', 'Good', 'Average', 'Needs Improvement'],
                datasets: [
                    {
                        data: [
                            data.excellent || 0,
                            data.good || 0,
                            data.average || 0,
                            data.needs_improvement || 0
                        ],
                        backgroundColor: ['#198754', '#0d6efd', '#ffc107', '#dc3545']
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    },

    /**
     * Load students list
     */
    async loadStudents() {
        try {
            const params = new URLSearchParams({
                action: 'list',
                page: this.currentPage,
                limit: this.itemsPerPage,
                course_id: this.filters.course || '',
                performance: this.filters.performance || '',
                search: this.filters.search || ''
            });

            const response = await fetch(
                `/NewFolder/faculty/backend/api/student_progress.php?${params}`,
                {
                    credentials: 'include'
                }
            );
            const data = await response.json();

            if (data.success) {
                this.totalItems = data.total;
                this.renderStudents(data.students);
                this.renderPagination();
            } else {
                console.error('Error loading students:', data.message);
                this.showError(data.message);
            }
        } catch (error) {
            console.error('Error loading students:', error);
            this.showError('Failed to load student data');
        }
    },

    /**
     * Render students table
     */
    renderStudents(students) {
        const $tbody = $('#students-table-body');
        $tbody.empty();

        if (!students || students.length === 0) {
            $tbody.html(`
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No students found</p>
                    </td>
                </tr>
            `);
            return;
        }

        students.forEach((student) => {
            const performanceClass = this.getPerformanceClass(student.average_score);
            const performanceLabel = this.getPerformanceLabel(student.average_score);

            // Avatar Logic
            let avatarHtml;
            const profilePic = student.profile_picture;

            // Robust check for default/system avatars
            const lowerPic = (profilePic || '').toLowerCase();
            const isDefault =
                !profilePic ||
                lowerPic.includes('default') ||
                lowerPic.includes('logo') ||
                lowerPic.includes('seal') ||
                lowerPic.includes('insignia') ||
                lowerPic.includes('school');

            const hasProfilePic = profilePic && !isDefault;

            // Initials format: Last Name First Letter + First Name First Letter
            // If name is missing, try to derive from email or use '??'
            let initials = '??';
            if (student.last_name && student.first_name) {
                initials = (
                    student.last_name.charAt(0) + student.first_name.charAt(0)
                ).toUpperCase();
            } else if (student.email) {
                initials = student.email.charAt(0).toUpperCase();
            }

            if (hasProfilePic) {
                avatarHtml = `<img src="${profilePic}" class="rounded-circle me-2" alt="${student.first_name}" style="width: 40px; height: 40px; object-fit: cover; border: 1px solid rgba(0,0,0,0.1);">`;
            } else {
                // Style mimicking the student sidebar profile-initials
                avatarHtml = `
                    <div class="rounded-circle me-2 d-flex align-items-center justify-content-center text-white fw-bold" 
                         style="width: 40px; height: 40px; background: linear-gradient(135deg, #198754 0%, #20c997 100%); font-size: 14px; border: 1px solid rgba(255,255,255,0.1);">
                        ${initials}
                    </div>`;
            }

            $tbody.append(`
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            ${avatarHtml}
                            <div>
                                <div class="fw-semibold">${student.first_name && student.last_name ? student.first_name + ' ' + student.last_name : ''}</div>
                                <small class="${student.first_name && student.last_name ? 'text-muted' : 'fw-medium'}">${student.email}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong>${student.average_score ? student.average_score + '%' : 'N/A'}</strong>
                    </td>
                    <td>
                        <span class="badge ${student.terminated_count > 0 ? 'bg-danger' : 'bg-light text-dark'}">
                            ${student.terminated_count || 0}
                        </span>
                    </td>
                    <td>
                        <span class="badge ${student.zero_score_count > 0 ? 'bg-warning text-dark' : 'bg-light text-dark'}">
                            ${student.zero_score_count || 0}
                        </span>
                    </td>
                    <td>
                        <span class="badge ${student.missed_count > 0 ? 'bg-secondary' : 'bg-light text-dark'}">
                            ${student.missed_count || 0}
                        </span>
                    </td>
                    <td>
                        <small>${student.completion_rate || 0}%</small>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="StudentProgress.viewDetails(${student.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `);
        });
    },

    /**
     * Render pagination
     */
    renderPagination() {
        const totalPages = Math.ceil(this.totalItems / this.itemsPerPage) || 1;
        const infoEl = document.getElementById('students-pagination-info');
        const pagesContainer = document.getElementById('students-pagination-pages');
        const navContainer = document.getElementById('students-pagination-nav');
        const perSelect = document.getElementById('students-items-per-page');
        if (!infoEl || !pagesContainer || !navContainer || !perSelect) return;

        const start = this.totalItems === 0 ? 0 : (this.currentPage - 1) * this.itemsPerPage + 1;
        const end = Math.min(this.currentPage * this.itemsPerPage, this.totalItems);
        infoEl.textContent = `${start} - ${end} of ${this.totalItems}`;

        pagesContainer.innerHTML = '';
        const maxButtons = 5;
        let startPage = Math.max(1, this.currentPage - 2);
        let endPage = Math.min(totalPages, startPage + maxButtons - 1);
        if (endPage - startPage < maxButtons - 1) startPage = Math.max(1, endPage - maxButtons + 1);
        const chip = (page, label = null, disabled = false, extra = '') => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `pagination-page ${extra}`.trim();
            b.textContent = label ?? String(page);
            b.disabled = disabled;
            if (!disabled && !extra.includes('is-ellipsis'))
                b.onclick = () => {
                    this.currentPage = page;
                    this.loadStudents();
                };
            return b;
        };
        if (startPage > 1) {
            pagesContainer.appendChild(chip(1));
            if (startPage > 2)
                pagesContainer.appendChild(chip(this.currentPage, '…', true, 'is-ellipsis'));
        }
        for (let p = startPage; p <= endPage; p++) {
            const b = chip(p);
            if (p === this.currentPage) {
                b.classList.add('is-active');
                b.disabled = true;
            }
            pagesContainer.appendChild(b);
        }
        if (endPage < totalPages) {
            if (endPage < totalPages - 1)
                pagesContainer.appendChild(chip(this.currentPage, '…', true, 'is-ellipsis'));
            pagesContainer.appendChild(chip(totalPages));
        }

        const firstBtn = navContainer.querySelector('[data-action="first"]');
        const prevBtn = navContainer.querySelector('[data-action="prev"]');
        const nextBtn = navContainer.querySelector('[data-action="next"]');
        const lastBtn = navContainer.querySelector('[data-action="last"]');
        [firstBtn, prevBtn].forEach((b) => b && (b.disabled = this.currentPage === 1));
        [nextBtn, lastBtn].forEach((b) => b && (b.disabled = this.currentPage === totalPages));
        navContainer.onclick = (e) => {
            const btn = e.target.closest('.pagination-button');
            if (!btn || btn.disabled) return;
            const action = btn.dataset.action;
            const target =
                action === 'first'
                    ? 1
                    : action === 'prev'
                      ? Math.max(1, this.currentPage - 1)
                      : action === 'next'
                        ? Math.min(totalPages, this.currentPage + 1)
                        : totalPages;
            this.currentPage = target;
            this.loadStudents();
        };

        perSelect.onchange = (e) => {
            this.itemsPerPage = parseInt(e.target.value, 10) || 10;
            this.currentPage = 1;
            this.loadStudents();
        };
    },

    /**
     * Get performance class
     */
    getPerformanceClass(score) {
        if (!score) return 'needs-improvement';
        if (score >= 90) return 'excellent';
        if (score >= 80) return 'good';
        if (score >= 70) return 'average';
        return 'needs-improvement';
    },

    /**
     * Get performance label
     */
    getPerformanceLabel(score) {
        if (!score) return 'No Data';
        if (score >= 90) return 'Excellent';
        if (score >= 80) return 'Good';
        if (score >= 70) return 'Average';
        return 'Needs Improvement';
    },

    /**
     * View student details
     */
    async viewDetails(studentId) {
        try {
            const response = await fetch(
                `/NewFolder/faculty/backend/api/student_progress.php?action=details&student_id=${studentId}`,
                {
                    credentials: 'include'
                }
            );
            const data = await response.json();

            if (data.success) {
                this.showDetailsModal(data.student);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            console.error('Error loading student details:', error);
            this.showError('Failed to load student details');
        }
    },

    /**
     * Show student details modal
     */
    showDetailsModal(student) {
        let examHistoryHtml = '';
        if (student.exam_history && student.exam_history.length > 0) {
            examHistoryHtml = student.exam_history
                .map(
                    (exam) => `
                <tr>
                    <td>${exam.exam_title}</td>
                    <td>${exam.score}%</td>
                    <td>${exam.completed_at}</td>
                    <td><span class="badge bg-${exam.score >= 75 ? 'success' : 'danger'}">${exam.score >= 75 ? 'Passed' : 'Failed'}</span></td>
                </tr>
            `
                )
                .join('');
        } else {
            examHistoryHtml = '<tr><td colspan="4" class="text-center">No exam history</td></tr>';
        }

        Swal.fire({
            title: `${student.first_name} ${student.last_name}`,
            html: `
                <div class="text-start">
                    <h6>Student Information</h6>
                    <p><strong>ID:</strong> ${student.student_id}</p>
                    <p><strong>Email:</strong> ${student.email}</p>
                    <p><strong>Course:</strong> ${student.course_code} - ${student.course_name}</p>
                    
                    <h6 class="mt-4">Performance Metrics</h6>
                    <p><strong>Average Score:</strong> ${student.average_score || 'N/A'}%</p>
                    <p><strong>Attendance Rate:</strong> ${student.attendance_rate || 0}%</p>
                    <p><strong>Completion Rate:</strong> ${student.completion_rate || 0}%</p>
                    
                    <h6 class="mt-4">Exam History</h6>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Exam</th>
                                <th>Score</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${examHistoryHtml}
                        </tbody>
                    </table>
                </div>
            `,
            width: '600px',
            showCloseButton: true,
            confirmButtonText: 'Close'
        });
    },

    /**
     * Export data to CSV
     */
    async exportData() {
        try {
            const params = new URLSearchParams({
                action: 'export',
                course_id: this.filters.course || '',
                performance: this.filters.performance || '',
                search: this.filters.search || ''
            });

            window.location.href = `/NewFolder/faculty/backend/api/student_progress.php?${params}`;
        } catch (error) {
            console.error('Error exporting data:', error);
            this.showError('Failed to export data');
        }
    },

    /**
     * Refresh all data
     */
    refreshData() {
        this.loadCourses();
        this.loadOverview();
        this.loadStudents();

        Swal.fire({
            icon: 'success',
            title: 'Refreshed',
            text: 'Data has been refreshed',
            timer: 1500,
            showConfirmButton: false
        });
    },

    /**
     * Show error message
     */
    showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message
        });
    }
};

// Initialize when DOM is ready
$(document).ready(() => {
    StudentProgress.init();
});
