/**
 * Faculty Announcements Management
 * Handles CRUD operations, filtering, and real-time updates
 */

(function () {
    'use strict';

    // Configuration
    const API_BASE = '/NewFolder/faculty/backend/api';
    const ITEMS_PER_PAGE = 10;

    // State
    let currentPage = 1;
    let currentFilters = {
        course: '',
        priority: '',
        status: '',
        search: ''
    };
    let allAnnouncements = [];
    let summernoteInstance = null;

    // Initialize on DOM ready
    document.addEventListener('DOMContentLoaded', function () {
        console.log('[ANNOUNCEMENTS] Initializing...');
        initializeSummernote();
        loadCourses();
        loadAnnouncements();
        attachEventListeners();
    });

    /**
     * Initialize Summernote rich text editor
     */
    function initializeSummernote() {
        if (typeof $.fn.summernote === 'undefined') {
            console.error('[ANNOUNCEMENTS] Summernote not loaded');
            return;
        }

        $('#announcementContent').summernote({
            height: 250,
            placeholder: 'Write your announcement content here...',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ],
            callbacks: {
                onInit: function () {
                    console.log('[ANNOUNCEMENTS] Summernote initialized');
                }
            }
        });
    }

    /**
     * Load courses for dropdowns
     */
    async function loadCourses() {
        try {
            console.log('[ANNOUNCEMENTS] Loading courses...');
            const response = await fetch(`${API_BASE}/faculty_courses.php`);
            const data = await response.json();

            if (data.success && data.courses) {
                populateCourseDropdowns(data.courses);
                console.log('[ANNOUNCEMENTS] Courses loaded:', data.courses.length);
            } else {
                console.warn('[ANNOUNCEMENTS] No courses found');
            }
        } catch (error) {
            console.error('[ANNOUNCEMENTS] Error loading courses:', error);
        }
    }

    /**
     * Populate course dropdowns
     */
    function populateCourseDropdowns(courses) {
        const courseFilter = document.getElementById('courseFilter');
        const announcementCourse = document.getElementById('announcementCourse');

        courses.forEach((course) => {
            const option = document.createElement('option');
            option.value = course.id;
            option.textContent = `${course.course_name} ${course.section ? '(' + course.section + ')' : ''}`;

            courseFilter.appendChild(option.cloneNode(true));
            announcementCourse.appendChild(option);
        });
    }

    /**
     * Load announcements with filters
     */
    async function loadAnnouncements() {
        try {
            console.log('[ANNOUNCEMENTS] Loading announcements...', currentFilters);
            showLoadingState();

            const params = new URLSearchParams({
                page: currentPage,
                limit: ITEMS_PER_PAGE,
                ...currentFilters
            });

            const response = await fetch(`${API_BASE}/announcements_list.php?${params}`);
            const data = await response.json();

            console.log('[ANNOUNCEMENTS] Response:', data);

            if (data.success) {
                allAnnouncements = data.announcements || [];
                updateStatistics(data.statistics || {});
                renderAnnouncementsTable(allAnnouncements);
                renderPagination(data.pagination || {});
            } else {
                throw new Error(data.message || 'Failed to load announcements');
            }
        } catch (error) {
            console.error('[ANNOUNCEMENTS] Error loading announcements:', error);
            showErrorState(error.message);
        }
    }

    /**
     * Update statistics cards
     */
    function updateStatistics(stats) {
        document.getElementById('total-announcements').textContent = stats.total || 0;
        document.getElementById('active-announcements').textContent = stats.active || 0;
        document.getElementById('urgent-announcements').textContent = stats.urgent || 0;
        document.getElementById('scheduled-announcements').textContent = stats.scheduled || 0;

        document.getElementById('total-announcements-subtitle').textContent = 'All time';
        document.getElementById('active-announcements-subtitle').textContent = 'Currently visible';
        document.getElementById('urgent-announcements-subtitle').textContent = 'High priority';
        document.getElementById('scheduled-announcements-subtitle').textContent = 'Upcoming';
    }

    /**
     * Render announcements table
     */
    function renderAnnouncementsTable(announcements) {
        const tbody = document.getElementById('announcements-table-body');

        if (!announcements || announcements.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h6>No announcements found</h6>
                            <p>Create your first announcement to get started</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = announcements
            .map(
                (announcement) => `
            <tr>
                <td>
                    <div class="announcement-title">${escapeHtml(announcement.title)}</div>
                    <div class="announcement-preview">${stripHtml(announcement.content)}</div>
                </td>
                <td>${escapeHtml(announcement.course_name || 'All Courses')}</td>
                <td><span class="priority-badge priority-${announcement.priority}">${announcement.priority}</span></td>
                <td>${formatDate(announcement.published_at || announcement.created_at)}</td>
                <td><span class="status-badge status-${announcement.status}">${announcement.status}</span></td>
                <td>${announcement.views || 0}</td>
                <td class="text-center">
                    <div class="d-flex gap-1 justify-content-center">
                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="window.viewAnnouncement(${announcement.id})" title="View">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning btn-action" onclick="window.editAnnouncement(${announcement.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger btn-action" onclick="window.deleteAnnouncement(${announcement.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `
            )
            .join('');
    }

    /**
     * Render pagination
     */
    function renderPagination(pagination) {
        const pagesContainer = document.getElementById('pagination');
        const navContainer = document.getElementById('announcements-pagination-nav');
        const perSelect = document.getElementById('announcements-items-per-page');
        const { current_page = 1, total_pages = 1, total = 0 } = pagination;

        const start = (current_page - 1) * ITEMS_PER_PAGE + 1;
        const end = Math.min(current_page * ITEMS_PER_PAGE, total);
        document.getElementById('showing-start').textContent = total > 0 ? start : 0;
        document.getElementById('showing-end').textContent = end;
        document.getElementById('total-records').textContent = total;

        // Update per-page select
        if (perSelect) {
            perSelect.value = ITEMS_PER_PAGE;
            // Remove existing listeners to prevent duplicates if any
            const newPerSelect = perSelect.cloneNode(true);
            perSelect.parentNode.replaceChild(newPerSelect, perSelect);

            newPerSelect.onchange = (e) => {
                ITEMS_PER_PAGE = parseInt(e.target.value);
                window.changePage(1);
            };
        }

        // Render page chips
        pagesContainer.innerHTML = '';
        const maxButtons = 5;
        let startPage = Math.max(1, current_page - 2);
        let endPage = Math.min(total_pages, startPage + maxButtons - 1);

        if (endPage - startPage < maxButtons - 1) {
            startPage = Math.max(1, endPage - maxButtons + 1);
        }

        function chip(page, label = null, disabled = false, extra = '') {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `pagination-page ${extra}`.trim();
            b.textContent = label ?? String(page);
            b.disabled = disabled;
            if (!disabled && !extra.includes('is-ellipsis')) {
                b.onclick = () => window.changePage(page);
            }
            return b;
        }

        if (startPage > 1) {
            pagesContainer.appendChild(chip(1));
            if (startPage > 2)
                pagesContainer.appendChild(chip(current_page, '…', true, 'is-ellipsis'));
        }

        for (let p = startPage; p <= endPage; p++) {
            const b = chip(p);
            if (p === current_page) {
                b.classList.add('is-active');
                b.disabled = true;
            }
            pagesContainer.appendChild(b);
        }

        if (endPage < total_pages) {
            if (endPage < total_pages - 1)
                pagesContainer.appendChild(chip(current_page, '…', true, 'is-ellipsis'));
            pagesContainer.appendChild(chip(total_pages));
        }

        // Nav buttons
        const firstBtn = navContainer.querySelector('[data-action="first"]');
        const prevBtn = navContainer.querySelector('[data-action="prev"]');
        const nextBtn = navContainer.querySelector('[data-action="next"]');
        const lastBtn = navContainer.querySelector('[data-action="last"]');

        if (firstBtn) firstBtn.disabled = current_page === 1;
        if (prevBtn) prevBtn.disabled = current_page === 1;
        if (nextBtn) nextBtn.disabled = current_page === total_pages;
        if (lastBtn) lastBtn.disabled = current_page === total_pages;

        // Reset nav container onclick to avoid multiple bindings
        navContainer.onclick = (e) => {
            const btn = e.target.closest('.pagination-button');
            if (!btn || btn.disabled) return;

            const action = btn.dataset.action;
            if (action === 'first') {
                window.changePage(1);
            } else if (action === 'prev') {
                window.changePage(Math.max(1, current_page - 1));
            } else if (action === 'next') {
                window.changePage(Math.min(total_pages, current_page + 1));
            } else if (action === 'last') {
                window.changePage(total_pages);
            }
        };
    }

    /**
     * Attach event listeners
     */
    function attachEventListeners() {
        // Filters
        document.getElementById('courseFilter').addEventListener('change', handleFilterChange);
        document.getElementById('priorityFilter').addEventListener('change', handleFilterChange);
        document.getElementById('statusFilter').addEventListener('change', handleFilterChange);
        document
            .getElementById('searchInput')
            .addEventListener('input', debounce(handleFilterChange, 500));

        // Refresh button
        document
            .getElementById('refreshAnnouncementsBtn')
            .addEventListener('click', loadAnnouncements);

        // Save announcement
        document.getElementById('saveAnnouncementBtn').addEventListener('click', saveAnnouncement);

        // Reset form when modal closes
        $('#createAnnouncementModal').on('hidden.bs.modal', resetForm);
    }

    /**
     * Handle filter changes
     */
    function handleFilterChange() {
        currentFilters = {
            course: document.getElementById('courseFilter').value,
            priority: document.getElementById('priorityFilter').value,
            status: document.getElementById('statusFilter').value,
            search: document.getElementById('searchInput').value
        };
        currentPage = 1;
        loadAnnouncements();
    }

    /**
     * Save announcement (create or update)
     */
    async function saveAnnouncement() {
        try {
            const id = document.getElementById('announcementId').value;
            const title = document.getElementById('announcementTitle').value.trim();
            const content = $('#announcementContent').summernote('code');
            const course = document.getElementById('announcementCourse').value;
            const priority = document.getElementById('announcementPriority').value;
            const publishDate = document.getElementById('publishDate').value;
            const expiryDate = document.getElementById('expiryDate').value;
            const sendNotification = document.getElementById('sendNotification').checked;

            // Validation
            if (!title) {
                Swal.fire('Error', 'Please enter a title', 'error');
                return;
            }
            if (!content || content === '<p><br></p>') {
                Swal.fire('Error', 'Please enter content', 'error');
                return;
            }
            if (!course) {
                Swal.fire('Error', 'Please select a course', 'error');
                return;
            }

            const payload = {
                id,
                title,
                content,
                course_id: course,
                priority,
                publish_date: publishDate,
                expiry_date: expiryDate,
                send_notification: sendNotification
            };

            console.log('[ANNOUNCEMENTS] Saving:', payload);

            const response = await fetch(`${API_BASE}/announcements_save.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (data.success) {
                Swal.fire(
                    'Success!',
                    id ? 'Announcement updated successfully' : 'Announcement created successfully',
                    'success'
                );
                $('#createAnnouncementModal').modal('hide');
                loadAnnouncements();
            } else {
                throw new Error(data.message || 'Failed to save announcement');
            }
        } catch (error) {
            console.error('[ANNOUNCEMENTS] Save error:', error);
            Swal.fire('Error', error.message, 'error');
        }
    }

    /**
     * View announcement details
     */
    window.viewAnnouncement = async function (id) {
        try {
            const response = await fetch(`${API_BASE}/announcements_get.php?id=${id}`);
            const data = await response.json();

            if (data.success && data.announcement) {
                const ann = data.announcement;
                Swal.fire({
                    title: ann.title,
                    html: `
                        <div class="text-start">
                            <div class="mb-3">
                                <span class="priority-badge priority-${ann.priority}">${ann.priority}</span>
                                <span class="status-badge status-${ann.status} ms-2">${ann.status}</span>
                            </div>
                            <div class="mb-3">
                                <strong>Course:</strong> ${ann.course_name || 'All Courses'}<br>
                                <strong>Published:</strong> ${formatDate(ann.published_at || ann.created_at)}<br>
                                <strong>Views:</strong> ${ann.views || 0}
                            </div>
                            <div class="border-top pt-3">
                                ${ann.content}
                            </div>
                        </div>
                    `,
                    width: '800px',
                    showCloseButton: true,
                    confirmButtonText: 'Close'
                });
            }
        } catch (error) {
            console.error('[ANNOUNCEMENTS] View error:', error);
            Swal.fire('Error', 'Failed to load announcement', 'error');
        }
    };

    /**
     * Edit announcement
     */
    window.editAnnouncement = async function (id) {
        try {
            const response = await fetch(`${API_BASE}/announcements_get.php?id=${id}`);
            const data = await response.json();

            if (data.success && data.announcement) {
                const ann = data.announcement;

                document.getElementById('modalTitle').textContent = 'Edit Announcement';
                document.getElementById('announcementId').value = ann.id;
                document.getElementById('announcementTitle').value = ann.title;
                $('#announcementContent').summernote('code', ann.content);
                document.getElementById('announcementCourse').value = ann.course_id;
                document.getElementById('announcementPriority').value = ann.priority;
                document.getElementById('publishDate').value = ann.publish_date || '';
                document.getElementById('expiryDate').value = ann.expiry_date || '';
                document.getElementById('sendNotification').checked = false;

                $('#createAnnouncementModal').modal('show');
            }
        } catch (error) {
            console.error('[ANNOUNCEMENTS] Edit error:', error);
            Swal.fire('Error', 'Failed to load announcement', 'error');
        }
    };

    /**
     * Delete announcement
     */
    window.deleteAnnouncement = function (id) {
        Swal.fire({
            title: 'Delete Announcement?',
            text: 'This action cannot be undone',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const response = await fetch(`${API_BASE}/announcements_delete.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id })
                    });

                    const data = await response.json();

                    if (data.success) {
                        Swal.fire('Deleted!', 'Announcement has been deleted', 'success');
                        loadAnnouncements();
                    } else {
                        throw new Error(data.message || 'Failed to delete');
                    }
                } catch (error) {
                    console.error('[ANNOUNCEMENTS] Delete error:', error);
                    Swal.fire('Error', error.message, 'error');
                }
            }
        });
    };

    /**
     * Change page
     */
    window.changePage = function (page) {
        currentPage = page;
        loadAnnouncements();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    /**
     * Reset form
     */
    function resetForm() {
        document.getElementById('modalTitle').textContent = 'Create New Announcement';
        document.getElementById('announcementId').value = '';
        document.getElementById('announcementTitle').value = '';
        $('#announcementContent').summernote('code', '');
        document.getElementById('announcementCourse').value = '';
        document.getElementById('announcementPriority').value = 'general';
        document.getElementById('publishDate').value = '';
        document.getElementById('expiryDate').value = '';
        document.getElementById('sendNotification').checked = true;
    }

    /**
     * Show loading state
     */
    function showLoadingState() {
        const tbody = document.getElementById('announcements-table-body');
        tbody.innerHTML = `
            <tr>
                <td colspan="7">
                    <div class="empty-state">
                        <i class="fas fa-spinner fa-spin"></i>
                        <h6>Loading announcements...</h6>
                        <p>Please wait</p>
                    </div>
                </td>
            </tr>
        `;
    }

    /**
     * Show error state
     */
    function showErrorState(message) {
        const tbody = document.getElementById('announcements-table-body');
        tbody.innerHTML = `
            <tr>
                <td colspan="7">
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle text-danger"></i>
                        <h6>Error Loading Announcements</h6>
                        <p>${escapeHtml(message)}</p>
                        <button class="btn btn-primary btn-sm mt-2" onclick="location.reload()">
                            <i class="fas fa-sync-alt me-2"></i>Retry
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    /**
     * Utility: Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Utility: Strip HTML tags
     */
    function stripHtml(html) {
        const div = document.createElement('div');
        div.innerHTML = html;
        return div.textContent || div.innerText || '';
    }

    /**
     * Utility: Format date
     */
    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    /**
     * Utility: Debounce function
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
})();
