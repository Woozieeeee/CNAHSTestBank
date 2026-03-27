// Modern Violation History Dashboard JavaScript
class ViolationDashboard {
    constructor() {
        this.currentPage = 1;
        this.currentFilter = 'all';
        this.violationChart = null;
        this.refreshInterval = null;
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadStatistics();
        this.loadTimeline();
        this.loadAppeals();
        this.initChart();
        this.startAutoRefresh();
    }

    bindEvents() {
        // Timeline filter buttons
        document.querySelectorAll('input[name="timelineFilter"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                this.currentFilter = e.target.id.replace('timeline', '').toLowerCase();
                this.currentPage = 1;
                this.loadTimeline();
            });
        });

        // Refresh button
        document.getElementById('refreshTimelineBtn')?.addEventListener('click', () => {
            this.loadTimeline();
            this.showToast('Timeline refreshed', 'success');
        });

        // Hero action buttons
        document.getElementById('exportReportBtn')?.addEventListener('click', () => {
            this.exportReport();
        });

        document.getElementById('preventionTipsBtn')?.addEventListener('click', () => {
            this.showPreventionTips();
        });

        // Quick action buttons
        document.getElementById('submitAppealBtn')?.addEventListener('click', () => {
            this.showAppealModal();
        });

        document.getElementById('viewGuidelinesBtn')?.addEventListener('click', () => {
            this.showGuidelines();
        });

        document.getElementById('scheduleConsultationBtn')?.addEventListener('click', () => {
            this.scheduleConsultation();
        });

        document.getElementById('viewExamHistoryBtn')?.addEventListener('click', () => {
            this.viewExamHistory();
        });

        // New appeal button
        document.getElementById('newAppealBtn')?.addEventListener('click', () => {
            this.showAppealModal();
        });
    }

    async loadStatistics() {
        try {
            const response = await fetch('/NewFolder/student/backend/api/student_violations.php?action=statistics');
            const data = await response.json();

            if (data.success) {
                this.updateStatisticsCards(data.data);
            } else {
                throw new Error(data.message || 'Failed to load statistics');
            }
        } catch (error) {
            console.error('Error loading statistics:', error);
            this.showFallbackStatistics();
        }
    }

    updateStatisticsCards(data) {
        const stats = data.statistics;
        const standing = data.academic_standing;

        // Update total violations
        this.updateStatCard('totalViolations', stats.total_violations, {
            trend: `${stats.recent_violations} in last 30 days`,
            color: stats.total_violations > 0 ? 'danger' : 'success'
        });

        // Update active violations
        this.updateStatCard('activeViolations', stats.pending_violations, {
            trend: `${stats.this_week_violations} this week`,
            color: stats.pending_violations > 0 ? 'warning' : 'success'
        });

        // Update resolved violations
        const resolved = stats.verified_violations + stats.dismissed_violations;
        this.updateStatCard('resolvedViolations', resolved, {
            trend: `${stats.dismissed_violations} dismissed`,
            color: 'info'
        });

        // Update academic standing
        this.updateStatCard('academicStanding', standing.status, {
            description: standing.description,
            color: standing.color
        });

        // Update chart data
        if (data.violation_types && data.violation_types.length > 0) {
            this.updateChart(data.violation_types);
        }
    }

    updateStatCard(elementId, value, options = {}) {
        const element = document.getElementById(elementId);
        if (!element) return;

        // Remove loading spinner
        const spinner = element.querySelector('.loading-spinner');
        if (spinner) {
            spinner.remove();
        }

        // Update value
        element.textContent = value;

        // Update trend or description
        if (options.trend) {
            const trendElement = document.getElementById(elementId.replace('Violations', 'Trend').replace('Standing', 'Description'));
            if (trendElement) {
                trendElement.innerHTML = `<i class="fas fa-info-circle me-1"></i>${options.trend}`;
            }
        }

        if (options.description) {
            const descElement = document.getElementById('standingDescription');
            if (descElement) {
                descElement.textContent = options.description;
            }
        }

        // Add color class to parent card
        if (options.color) {
            const card = element.closest('.stat-card');
            if (card) {
                card.classList.remove('text-success', 'text-warning', 'text-danger', 'text-info');
                card.classList.add(`text-${options.color}`);
            }
        }
    }

    showFallbackStatistics() {
        this.updateStatCard('totalViolations', '–');
        this.updateStatCard('activeViolations', '–');
        this.updateStatCard('resolvedViolations', '–');
        this.updateStatCard('academicStanding', 'Unknown');
    }

    async loadTimeline() {
        const container = document.getElementById('violationTimeline');
        if (!container) return;

        // Show loading
        container.innerHTML = `
            <div class="timeline-loading">
                <div class="d-flex justify-content-center align-items-center py-5">
                    <div class="spinner-border text-primary me-3" role="status"></div>
                    <span>Loading violation timeline...</span>
                </div>
            </div>
        `;

        try {
            const params = new URLSearchParams({
                action: 'timeline',
                page: this.currentPage,
                limit: 10
            });

            const response = await fetch(`/NewFolder/student/backend/api/student_violations.php?${params}`);
            const data = await response.json();

            if (data.success) {
                this.renderTimeline(data.data);
                this.renderPagination(data.pagination);
            } else {
                throw new Error(data.message || 'Failed to load timeline');
            }
        } catch (error) {
            console.error('Error loading timeline:', error);
            container.innerHTML = `
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Unable to load violation timeline. Please try again later.
                </div>
            `;
        }
    }

    renderTimeline(violations) {
        const container = document.getElementById('violationTimeline');
        if (!container) return;

        if (violations.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                    <h4>No Violations Found</h4>
                    <p class="text-muted">You have a clean academic integrity record!</p>
                </div>
            `;
            return;
        }

        const timelineHTML = violations.map(violation => `
            <div class="timeline-item severity-${violation.severity} fade-in" data-violation-id="${violation.id}">
                <div class="timeline-content">
                    <div class="timeline-header">
                        <h5 class="timeline-title">${this.formatViolationType(violation.type)}</h5>
                        <div class="timeline-meta">
                            <span class="timeline-date">
                                <i class="fas fa-clock me-1"></i>
                                ${this.formatDate(violation.created_at)}
                            </span>
                            <span class="severity-badge severity-${violation.severity}">
                                ${violation.severity.toUpperCase()}
                            </span>
                            <span class="badge bg-${this.getStatusColor(violation.status)}">
                                ${violation.status.toUpperCase()}
                            </span>
                        </div>
                    </div>
                    
                    <p class="timeline-description">${violation.description}</p>
                    
                    ${violation.exam.title ? `
                        <div class="timeline-exam-info">
                            <strong><i class="fas fa-file-alt me-1"></i>Exam:</strong> ${violation.exam.title}
                            ${violation.exam.start_time ? `
                                <br><small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    ${this.formatDate(violation.exam.start_time)}
                                </small>
                            ` : ''}
                        </div>
                    ` : ''}
                    
                    <div class="timeline-actions">
                        <button class="btn btn-sm btn-outline-primary" onclick="violationDashboard.viewViolationDetails('${violation.id}')">
                            <i class="fas fa-eye me-1"></i>View Details
                        </button>
                        ${violation.status === 'pending' ? `
                            <button class="btn btn-sm btn-outline-warning" onclick="violationDashboard.appealViolation('${violation.id}')">
                                <i class="fas fa-gavel me-1"></i>Appeal
                            </button>
                        ` : ''}
                        ${violation.has_evidence ? `
                            <button class="btn btn-sm btn-outline-info" onclick="violationDashboard.viewEvidence('${violation.id}')">
                                <i class="fas fa-paperclip me-1"></i>Evidence
                            </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `).join('');

        container.innerHTML = timelineHTML;
    }

    renderPagination(pagination) {
        const container = document.getElementById('timelinePagination');
        if (!container || pagination.total_pages <= 1) {
            container.innerHTML = '';
            return;
        }

        let paginationHTML = '<nav><ul class="pagination justify-content-center">';
        
        // Previous button
        paginationHTML += `
            <li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="violationDashboard.changePage(${pagination.current_page - 1})">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
        `;

        // Page numbers
        for (let i = 1; i <= pagination.total_pages; i++) {
            if (i === pagination.current_page || 
                i === 1 || 
                i === pagination.total_pages || 
                (i >= pagination.current_page - 1 && i <= pagination.current_page + 1)) {
                paginationHTML += `
                    <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="violationDashboard.changePage(${i})">${i}</a>
                    </li>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                paginationHTML += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        // Next button
        paginationHTML += `
            <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="violationDashboard.changePage(${pagination.current_page + 1})">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        `;

        paginationHTML += '</ul></nav>';
        container.innerHTML = paginationHTML;
    }

    changePage(page) {
        this.currentPage = page;
        this.loadTimeline();
    }

    async loadAppeals() {
        const container = document.getElementById('appealsContainer');
        if (!container) return;

        try {
            const response = await fetch('/NewFolder/student/backend/api/violation_appeals.php');
            const data = await response.json();

            if (data.success) {
                this.renderAppeals(data.data);
            } else {
                throw new Error(data.message || 'Failed to load appeals');
            }
        } catch (error) {
            console.error('Error loading appeals:', error);
            container.innerHTML = `
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Unable to load appeals. Please try again later.
                </div>
            `;
        }
    }

    renderAppeals(appeals) {
        const container = document.getElementById('appealsContainer');
        if (!container) return;

        if (appeals.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-balance-scale text-muted fa-2x mb-3"></i>
                    <h5>No Appeals Submitted</h5>
                    <p class="text-muted">You haven't submitted any appeals yet.</p>
                </div>
            `;
            return;
        }

        const appealsHTML = appeals.map(appeal => `
            <div class="appeal-item slide-in-left">
                <div class="appeal-header">
                    <h6 class="appeal-title">Appeal for ${this.formatViolationType(appeal.violation_type)}</h6>
                    <span class="appeal-status ${appeal.status}">${appeal.status.toUpperCase()}</span>
                </div>
                
                <div class="appeal-reason">"${appeal.reason}"</div>
                
                <div class="d-flex justify-content-between align-items-center text-muted small">
                    <span><i class="fas fa-calendar me-1"></i>Submitted: ${this.formatDate(appeal.created_at)}</span>
                    <span><i class="fas fa-file-alt me-1"></i>Exam: ${appeal.exam_title || 'Unknown'}</span>
                </div>
                
                ${appeal.response ? `
                    <div class="appeal-response">
                        <strong>Faculty Response:</strong>
                        <p class="mb-0 mt-1">${appeal.response}</p>
                        <small class="text-muted">Responded: ${this.formatDate(appeal.responded_at)}</small>
                    </div>
                ` : ''}
            </div>
        `).join('');

        container.innerHTML = appealsHTML;
    }

    initChart() {
        const canvas = document.getElementById('violationTypesChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        
        // Initialize with empty data
        this.violationChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [
                        '#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', 
                        '#feca57', '#ff9ff3', '#54a0ff', '#5f27cd'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            boxWidth: 15,
                            padding: 15,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
    }

    updateChart(violationTypes) {
        if (!this.violationChart) return;

        const labels = violationTypes.map(type => this.formatViolationType(type.violation_type));
        const data = violationTypes.map(type => parseInt(type.count));

        this.violationChart.data.labels = labels;
        this.violationChart.data.datasets[0].data = data;
        this.violationChart.update();
    }

    // Action Methods
    async viewViolationDetails(violationId) {
        // Implementation for viewing violation details
        Swal.fire({
            title: 'Violation Details',
            html: `
                <div class="text-start">
                    <p><strong>Violation ID:</strong> ${violationId}</p>
                    <p><strong>Status:</strong> Under Review</p>
                    <p><strong>Description:</strong> Detailed information about the violation...</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This violation is currently being reviewed by faculty.
                    </div>
                </div>
            `,
            width: '600px',
            confirmButtonText: 'Close',
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        });
    }

    async appealViolation(violationId) {
        this.showAppealModal(violationId);
    }

    async viewEvidence(violationId) {
        Swal.fire({
            title: 'Violation Evidence',
            html: `
                <div class="text-start">
                    <p><strong>Evidence Type:</strong> System Log</p>
                    <p><strong>Timestamp:</strong> ${new Date().toLocaleString()}</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Evidence details are available for review by authorized personnel.
                    </div>
                </div>
            `,
            width: '600px',
            confirmButtonText: 'Close',
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        });
    }

    showAppealModal(violationId = null) {
        Swal.fire({
            title: 'Submit Appeal',
            html: `
                <form id="appealForm" class="text-start">
                    ${violationId ? `<input type="hidden" name="violation_id" value="${violationId}">` : `
                        <div class="mb-3">
                            <label for="violationSelect" class="form-label">Select Violation</label>
                            <select class="form-select" id="violationSelect" name="violation_id" required>
                                <option value="">Choose a violation to appeal...</option>
                            </select>
                        </div>
                    `}
                    <div class="mb-3">
                        <label for="appealReason" class="form-label">Reason for Appeal</label>
                        <textarea class="form-control" id="appealReason" name="reason" rows="4" 
                                  placeholder="Please explain why you believe this violation should be reconsidered..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="appealEvidence" class="form-label">Additional Evidence (Optional)</label>
                        <textarea class="form-control" id="appealEvidence" name="evidence" rows="3" 
                                  placeholder="Any additional information or evidence to support your appeal..."></textarea>
                    </div>
                </form>
            `,
            width: '600px',
            showCancelButton: true,
            confirmButtonText: 'Submit Appeal',
            cancelButtonText: 'Cancel',
            customClass: {
                confirmButton: 'btn btn-primary',
                cancelButton: 'btn btn-outline-secondary'
            },
            preConfirm: () => {
                const form = document.getElementById('appealForm');
                const formData = new FormData(form);
                
                if (!formData.get('violation_id') || !formData.get('reason')) {
                    Swal.showValidationMessage('Please fill in all required fields');
                    return false;
                }
                
                return {
                    violation_id: formData.get('violation_id'),
                    reason: formData.get('reason'),
                    evidence: formData.get('evidence')
                };
            }
        }).then(async (result) => {
            if (result.isConfirmed) {
                await this.submitAppeal(result.value);
            }
        });

        // Load violations for selection if no specific violation ID
        if (!violationId) {
            this.loadViolationsForAppeal();
        }
    }

    async loadViolationsForAppeal() {
        try {
            const response = await fetch('/NewFolder/student/backend/api/student_violations.php?action=list');
            const data = await response.json();

            if (data.success) {
                const select = document.getElementById('violationSelect');
                if (select) {
                    select.innerHTML = '<option value="">Choose a violation to appeal...</option>' +
                        data.data.filter(v => v.status === 'pending').map(violation => 
                            `<option value="${violation.id}">
                                ${this.formatViolationType(violation.violation_type)} - ${violation.exam_title || 'Unknown Exam'}
                            </option>`
                        ).join('');
                }
            }
        } catch (error) {
            console.error('Error loading violations for appeal:', error);
        }
    }

    async submitAppeal(appealData) {
        try {
            const response = await fetch('/NewFolder/student/backend/api/violation_appeals.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(appealData)
            });

            const data = await response.json();

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Appeal Submitted',
                    text: 'Your appeal has been submitted successfully and will be reviewed by faculty.',
                    customClass: {
                        confirmButton: 'btn btn-success'
                    }
                });
                this.loadAppeals(); // Refresh appeals list
            } else {
                throw new Error(data.message || 'Failed to submit appeal');
            }
        } catch (error) {
            console.error('Error submitting appeal:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to submit appeal. Please try again later.',
                customClass: {
                    confirmButton: 'btn btn-danger'
                }
            });
        }
    }

    showPreventionTips() {
        Swal.fire({
            title: 'Academic Integrity Prevention Tips',
            html: `
                <div class="text-start">
                    <div class="mb-3">
                        <h6><i class="fas fa-shield-alt text-success me-2"></i>Before Taking Exams:</h6>
                        <ul class="small">
                            <li>Close all unnecessary browser tabs and applications</li>
                            <li>Ensure stable internet connection</li>
                            <li>Use a quiet, private environment</li>
                            <li>Have only authorized materials ready</li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <h6><i class="fas fa-eye text-info me-2"></i>During Exams:</h6>
                        <ul class="small">
                            <li>Stay in fullscreen mode throughout the exam</li>
                            <li>Don't switch tabs or open other applications</li>
                            <li>Keep your face visible to the camera</li>
                            <li>Avoid looking away from the screen frequently</li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <h6><i class="fas fa-exclamation-triangle text-warning me-2"></i>What to Avoid:</h6>
                        <ul class="small">
                            <li>Using unauthorized materials or devices</li>
                            <li>Communicating with others during the exam</li>
                            <li>Copying and pasting from external sources</li>
                            <li>Taking screenshots or photos of exam content</li>
                        </ul>
                    </div>
                </div>
            `,
            width: '600px',
            confirmButtonText: 'Got It!',
            customClass: {
                confirmButton: 'btn btn-success'
            }
        });
    }

    showGuidelines() {
        window.open('/NewFolder/docs/academic-integrity-guidelines.pdf', '_blank');
    }

    scheduleConsultation() {
        Swal.fire({
            title: 'Schedule Consultation',
            html: `
                <div class="text-start">
                    <p>To schedule a consultation with the Academic Integrity Office:</p>
                    <div class="alert alert-info">
                        <h6><i class="fas fa-envelope me-2"></i>Email:</h6>
                        <p class="mb-2">academic.integrity@university.edu</p>
                        
                        <h6><i class="fas fa-phone me-2"></i>Phone:</h6>
                        <p class="mb-2">(555) 123-4567</p>
                        
                        <h6><i class="fas fa-clock me-2"></i>Office Hours:</h6>
                        <p class="mb-0">Monday - Friday: 9:00 AM - 5:00 PM</p>
                    </div>
                </div>
            `,
            width: '500px',
            showCancelButton: true,
            confirmButtonText: 'Send Email',
            cancelButtonText: 'Close',
            customClass: {
                confirmButton: 'btn btn-primary',
                cancelButton: 'btn btn-outline-secondary'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'mailto:academic.integrity@university.edu?subject=Consultation Request';
            }
        });
    }

    viewExamHistory() {
        window.location.href = '/NewFolder/student/frontend/views/exams.php';
    }

    exportReport() {
        // Implementation for exporting violation report
        this.showToast('Report export feature coming soon!', 'info');
    }

    // Utility Methods
    formatViolationType(type) {
        const typeMap = {
            'tab_switching': 'Tab Switching',
            'copy_paste': 'Copy/Paste Attempt',
            'multiple_persons': 'Multiple Persons Detected',
            'unauthorized_materials': 'Unauthorized Materials',
            'fullscreen_exit': 'Fullscreen Exit',
            'beforeunload_attempt': 'Page Leave Attempt',
            'terminated_focus_loss': 'Focus Loss'
        };
        return typeMap[type] || type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    }

    formatDate(dateString) {
        return new Date(dateString).toLocaleString();
    }

    getStatusColor(status) {
        const colorMap = {
            'pending': 'warning',
            'verified': 'danger',
            'dismissed': 'success',
            'under_review': 'info'
        };
        return colorMap[status] || 'secondary';
    }

    showToast(message, type = 'info') {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        Toast.fire({
            icon: type,
            title: message
        });
    }

    startAutoRefresh() {
        // Refresh statistics every 30 seconds
        this.refreshInterval = setInterval(() => {
            this.loadStatistics();
        }, 30000);
    }

    destroy() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
        if (this.violationChart) {
            this.violationChart.destroy();
        }
    }
}

// Initialize dashboard when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.violationDashboard = new ViolationDashboard();
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (window.violationDashboard) {
        window.violationDashboard.destroy();
    }
});
