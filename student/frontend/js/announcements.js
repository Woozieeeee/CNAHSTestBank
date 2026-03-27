/**
 * Ultra-Modern Announcements Management System
 * Features: Multiple views, Advanced filtering, Pin/Archive, Real-time updates
 */

(function() {
    'use strict';
    
    // Configuration
    const CONFIG = {
        API_URL: '/NewFolder/student/backend/api/test_announcements.php',
        AUTO_REFRESH_INTERVAL: 300000, // 5 minutes
        DEBOUNCE_DELAY: 500,
        ANIMATION_DURATION: 300
    };
    
    // State Management
    const state = {
        currentPage: 1,
        pageSize: parseInt(localStorage.getItem('announcements_pageSize')) || 12,
        totalItems: 0,
        totalPages: 0,
        announcements: [],
        viewMode: localStorage.getItem('announcements_viewMode') || 'grid',
        quickFilter: 'all',
        filters: {
            category: '',
            dateRange: 'all',
            sort: 'newest',
            search: ''
        },
        isLoading: false
    };
    
    // Initialize
    $(document).ready(function() {
        init();
    });
    
    function init() {
        setupEventListeners();
        restoreState();
        loadAnnouncements();
        startAutoRefresh();
    }
    
    // Event Listeners
    function setupEventListeners() {
        // View switcher
        $('.view-btn').on('click', handleViewChange);
        
        // Quick filters
        $('.filter-chip').on('click', handleQuickFilter);
        
        // Advanced filters
        $('#categoryFilter, #dateFilter, #sortFilter').on('change', handleAdvancedFilter);
        
        // Search
        $('#searchInput').on('input', debounce(handleSearch, CONFIG.DEBOUNCE_DELAY));
        $('#clearSearch').on('click', clearSearch);
        
        // Actions
        $('#refreshBtn').on('click', handleRefresh);
        $('#markAllReadBtn').on('click', handleMarkAllRead);
        $('#resetFilters').on('click', resetFilters);
        
        // Pagination
        $('#firstPageBtn').on('click', () => goToPage(1));
        $('#prevPageBtn').on('click', () => goToPage(state.currentPage - 1));
        $('#nextPageBtn').on('click', () => goToPage(state.currentPage + 1));
        $('#lastPageBtn').on('click', () => goToPage(state.totalPages));
        $('#pageSizeSelect').on('change', handlePageSizeChange);
        
        // Card actions (delegated)
        $(document).on('click', '.announcement-card', handleCardClick);
        $(document).on('click', '.btn-view', handleView);
        $(document).on('click', '.btn-mark-read', handleMarkRead);
        $(document).on('click', '.btn-pin', handlePin);
        $(document).on('click', '.btn-archive', handleArchive);
    }
    
    // View Management
    function handleViewChange(e) {
        const view = $(this).data('view');
        state.viewMode = view;
        localStorage.setItem('announcements_viewMode', view);
        
        $('.view-btn').removeClass('active');
        $(this).addClass('active');
        
        renderAnnouncements();
    }
    
    // Filter Management
    function handleQuickFilter(e) {
        state.quickFilter = $(this).data('filter');
        state.currentPage = 1;
        
        $('.filter-chip').removeClass('active');
        $(this).addClass('active');
        
        loadAnnouncements();
    }
    
    function handleAdvancedFilter() {
        state.filters.category = $('#categoryFilter').val();
        state.filters.dateRange = $('#dateFilter').val();
        state.filters.sort = $('#sortFilter').val();
        state.currentPage = 1;
        
        loadAnnouncements();
    }
    
    function handleSearch() {
        const searchValue = $('#searchInput').val().trim();
        state.filters.search = searchValue;
        state.currentPage = 1;
        
        $('#clearSearch').toggle(searchValue.length > 0);
        loadAnnouncements();
    }
    
    function clearSearch() {
        $('#searchInput').val('');
        state.filters.search = '';
        $('#clearSearch').hide();
        loadAnnouncements();
    }
    
    function resetFilters() {
        state.quickFilter = 'all';
        state.filters = {
            category: '',
            dateRange: 'all',
            sort: 'newest',
            search: ''
        };
        state.currentPage = 1;
        
        $('.filter-chip').removeClass('active');
        $('.filter-chip[data-filter="all"]').addClass('active');
        $('#categoryFilter').val('');
        $('#dateFilter').val('all');
        $('#sortFilter').val('newest');
        $('#searchInput').val('');
        $('#clearSearch').hide();
        
        loadAnnouncements();
    }
    
    // Data Loading
    function loadAnnouncements(showLoading = true) {
        if (state.isLoading) return;
        
        state.isLoading = true;
        
        if (showLoading) {
            showLoadingState();
        }
        
        const params = buildRequestParams();
        
        $.ajax({
            url: CONFIG.API_URL,
            method: 'GET',
            data: params,
            success: handleLoadSuccess,
            error: handleLoadError,
            complete: () => {
                state.isLoading = false;
            }
        });
    }
    
    function buildRequestParams() {
        const params = {
            page: state.currentPage,
            limit: state.pageSize,
            category: state.filters.category,
            date_range: state.filters.dateRange,
            sort: state.filters.sort,
            search: state.filters.search
        };
        
        // Apply quick filter
        switch (state.quickFilter) {
            case 'unread':
                params.read_status = 'unread';
                break;
            case 'important':
                params.category = 'important';
                break;
            case 'pinned':
                params.pinned = true;
                break;
            case 'archived':
                params.archived = true;
                break;
        }
        
        return params;
    }
    
    function handleLoadSuccess(response) {
        if (response.success) {
            state.announcements = response.announcements || [];
            state.totalItems = response.pagination?.total_count || 0;
            state.totalPages = Math.ceil(state.totalItems / state.pageSize);
            
            renderAnnouncements();
            updateStatistics();
            updatePagination();
            updateBadges();
        }
    }
    
    function handleLoadError() {
        showToast('Failed to load announcements', 'error');
        hideLoadingState();
    }
    
    // Rendering
    function renderAnnouncements() {
        const grid = $('#announcementsGrid');
        const empty = $('#emptyState');
        
        if (state.announcements.length === 0) {
            grid.hide();
            empty.show();
            return;
        }
        
        empty.hide();
        grid.show();
        
        const html = state.announcements.map(announcement => {
            switch (state.viewMode) {
                case 'grid':
                    return renderGridCard(announcement);
                case 'list':
                    return renderListItem(announcement);
                case 'compact':
                    return renderCompactItem(announcement);
                default:
                    return renderGridCard(announcement);
            }
        }).join('');
        
        grid.html(html);
        
        // Update grid class
        grid.removeClass('grid-view list-view compact-view')
            .addClass(`${state.viewMode}-view`);
    }
    
    function renderGridCard(item) {
        const {
            id, title, content, category, author, created_at,
            is_read, pinned, archived, priority
        } = item;
        
        const readClass = is_read ? 'read' : 'unread';
        const pinnedClass = pinned ? 'pinned' : '';
        const categoryClass = `category-${category}`;
        const timeAgo = getTimeAgo(created_at);
        const snippet = getSnippet(content, 150);
        const initials = getInitials(author);
        
        return `
            <div class="announcement-card ${readClass} ${pinnedClass}" data-id="${id}">
                ${pinned ? '<div class="pin-indicator"><i class="fas fa-thumbtack"></i></div>' : ''}
                ${!is_read ? '<div class="unread-indicator"></div>' : ''}
                
                <div class="card-header">
                    <div class="card-meta">
                        <span class="badge badge-${category}">
                            ${getCategoryIcon(category)}
                            <span>${category}</span>
                        </span>
                        <span class="card-time">${timeAgo}</span>
                    </div>
                </div>
                
                <div class="card-body">
                    <h3 class="card-title">${escapeHtml(title)}</h3>
                    <p class="card-content">${snippet}</p>
                </div>
                
                <div class="card-footer">
                    <div class="card-author">
                        <div class="author-avatar">${initials}</div>
                        <div class="author-info">
                            <div class="author-name">${escapeHtml(author)}</div>
                            <div class="author-role">Author</div>
                        </div>
                    </div>
                    
                    <div class="card-actions">
                        <button class="btn-card btn-view" data-id="${id}" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${!is_read ? `
                            <button class="btn-card btn-mark-read" data-id="${id}" title="Mark as Read">
                                <i class="fas fa-check"></i>
                            </button>
                        ` : ''}
                        <button class="btn-card btn-pin" data-id="${id}" title="${pinned ? 'Unpin' : 'Pin'}">
                            <i class="fas fa-thumbtack"></i>
                        </button>
                        <button class="btn-card btn-archive" data-id="${id}" title="Archive">
                            <i class="fas fa-archive"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
    
    function renderListItem(item) {
        // Similar structure but optimized for list view
        return renderGridCard(item); // Simplified for now
    }
    
    function renderCompactItem(item) {
        // Similar structure but optimized for compact view
        return renderGridCard(item); // Simplified for now
    }
    
    // Statistics
    function updateStatistics() {
        const unread = state.announcements.filter(a => !a.is_read).length;
        const important = state.announcements.filter(a => a.category === 'important').length;
        const pinned = state.announcements.filter(a => a.pinned).length;
        
        animateValue('unreadCount', unread);
        animateValue('importantCount', important);
        animateValue('pinnedCount', pinned);
        animateValue('totalCount', state.totalItems);
        
        // Update page title
        updatePageTitle(unread);
    }
    
    function updateBadges() {
        $('#badgeAll').text(state.totalItems);
        $('#badgeUnread').text(state.announcements.filter(a => !a.is_read).length);
        $('#badgeImportant').text(state.announcements.filter(a => a.category === 'important').length);
        $('#badgePinned').text(state.announcements.filter(a => a.pinned).length);
        $('#badgeArchived').text(state.announcements.filter(a => a.archived).length);
    }
    
    // Pagination
    function updatePagination() {
        const wrapper = $('#paginationWrapper');
        
        if (state.totalItems === 0) {
            wrapper.hide();
            return;
        }
        
        wrapper.show();
        
        const startItem = (state.currentPage - 1) * state.pageSize + 1;
        const endItem = Math.min(state.currentPage * state.pageSize, state.totalItems);
        
        $('#paginationText').text(`Showing ${startItem}-${endItem} of ${state.totalItems} announcements`);
        
        // Update buttons
        $('#firstPageBtn').prop('disabled', state.currentPage === 1);
        $('#prevPageBtn').prop('disabled', state.currentPage === 1);
        $('#nextPageBtn').prop('disabled', state.currentPage === state.totalPages);
        $('#lastPageBtn').prop('disabled', state.currentPage === state.totalPages);
        
        // Render page numbers
        renderPageNumbers();
    }
    
    function renderPageNumbers() {
        const container = $('#paginationPages');
        const maxVisible = 5;
        let pages = [];
        
        if (state.totalPages <= maxVisible) {
            pages = Array.from({length: state.totalPages}, (_, i) => i + 1);
        } else {
            const start = Math.max(1, state.currentPage - 2);
            const end = Math.min(state.totalPages, start + maxVisible - 1);
            pages = Array.from({length: end - start + 1}, (_, i) => start + i);
        }
        
        const html = pages.map(page => `
            <button class="page-number ${page === state.currentPage ? 'active' : ''}" data-page="${page}">
                ${page}
            </button>
        `).join('');
        
        container.html(html);
        
        $('.page-number').on('click', function() {
            goToPage(parseInt($(this).data('page')));
        });
    }
    
    function goToPage(page) {
        if (page < 1 || page > state.totalPages || page === state.currentPage) return;
        
        state.currentPage = page;
        loadAnnouncements();
        
        // Smooth scroll to top
        $('html, body').animate({ scrollTop: 0 }, CONFIG.ANIMATION_DURATION);
    }
    
    function handlePageSizeChange() {
        state.pageSize = parseInt($(this).val());
        state.currentPage = 1;
        localStorage.setItem('announcements_pageSize', state.pageSize);
        loadAnnouncements();
    }
    
    // Actions
    function handleCardClick(e) {
        if ($(e.target).closest('button').length) return;
        
        const id = $(this).data('id');
        viewAnnouncement(id);
    }
    
    function handleView(e) {
        e.stopPropagation();
        const id = $(this).data('id');
        viewAnnouncement(id);
    }
    
    function viewAnnouncement(id) {
        const announcement = state.announcements.find(a => a.id == id);
        if (!announcement) return;
        
        const formattedDate = new Date(announcement.created_at).toLocaleString();
        
        Swal.fire({
            title: announcement.title,
            html: `
                <div class="announcement-modal">
                    <div class="modal-meta">
                        <span class="badge badge-${announcement.category}">
                            ${getCategoryIcon(announcement.category)}
                            <span>${announcement.category}</span>
                        </span>
                        <span class="modal-date">${formattedDate}</span>
                    </div>
                    
                    <div class="modal-author">
                        <div class="author-avatar">${getInitials(announcement.author)}</div>
                        <div class="author-info">
                            <div class="author-name">${escapeHtml(announcement.author)}</div>
                            <div class="author-role">Author</div>
                        </div>
                    </div>
                    
                    <div class="modal-content">
                        ${announcement.content.replace(/\n/g, '<br>')}
                    </div>
                    
                    <div class="modal-footer">
                        <i class="fas fa-info-circle"></i>
                        <span>Posted on ${formattedDate}</span>
                    </div>
                </div>
            `,
            width: '800px',
            showConfirmButton: true,
            confirmButtonText: 'Close',
            customClass: {
                popup: 'announcement-modal-popup',
                confirmButton: 'btn-modal-confirm'
            }
        });
        
        // Auto mark as read
        if (!announcement.is_read) {
            setTimeout(() => markAsRead(id), 2000);
        }
    }
    
    function handleMarkRead(e) {
        e.stopPropagation();
        const id = $(this).data('id');
        markAsRead(id);
    }
    
    function markAsRead(id) {
        $.ajax({
            url: CONFIG.API_URL,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'mark_read', announcement_id: id }),
            success: () => {
                loadAnnouncements(false);
                showToast('Marked as read', 'success');
            },
            error: () => showToast('Failed to mark as read', 'error')
        });
    }
    
    function handleMarkAllRead() {
        Swal.fire({
            title: 'Mark All as Read?',
            text: 'This will mark all announcements as read.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, mark all',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: CONFIG.API_URL,
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ action: 'mark_all_read' }),
                    success: () => {
                        loadAnnouncements();
                        showToast('All announcements marked as read', 'success');
                    },
                    error: () => showToast('Failed to mark all as read', 'error')
                });
            }
        });
    }
    
    function handlePin(e) {
        e.stopPropagation();
        const id = $(this).data('id');
        const announcement = state.announcements.find(a => a.id == id);
        const isPinned = announcement?.pinned || false;
        
        $.ajax({
            url: CONFIG.API_URL,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ 
                action: isPinned ? 'unpin' : 'pin', 
                announcement_id: id 
            }),
            success: () => {
                loadAnnouncements(false);
                showToast(isPinned ? 'Unpinned' : 'Pinned', 'success');
            },
            error: () => showToast('Failed to update pin status', 'error')
        });
    }
    
    function handleArchive(e) {
        e.stopPropagation();
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Archive Announcement?',
            text: 'You can find archived items in the Archived filter.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Archive',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: CONFIG.API_URL,
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ action: 'archive', announcement_id: id }),
                    success: () => {
                        loadAnnouncements();
                        showToast('Archived successfully', 'success');
                    },
                    error: () => showToast('Failed to archive', 'error')
                });
            }
        });
    }
    
    function handleRefresh() {
        const btn = $('#refreshBtn i');
        btn.addClass('fa-spin');
        
        loadAnnouncements();
        
        setTimeout(() => {
            btn.removeClass('fa-spin');
            showToast('Refreshed successfully', 'success');
        }, 1000);
    }
    
    // Utility Functions
    function showLoadingState() {
        $('#announcementsGrid').html(`
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>
        `);
    }
    
    function hideLoadingState() {
        // Handled by renderAnnouncements
    }
    
    function getCategoryIcon(category) {
        const icons = {
            'important': '<i class="fas fa-exclamation-triangle"></i>',
            'general': '<i class="fas fa-info-circle"></i>',
            'event': '<i class="fas fa-calendar-alt"></i>',
            'course': '<i class="fas fa-graduation-cap"></i>'
        };
        return icons[category] || icons['general'];
    }
    
    function getTimeAgo(dateString) {
        const now = new Date();
        const date = new Date(dateString);
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) return 'Just now';
        if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m ago`;
        if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h ago`;
        if (diffInSeconds < 604800) return `${Math.floor(diffInSeconds / 86400)}d ago`;
        
        return date.toLocaleDateString();
    }
    
    function getSnippet(content, maxLength) {
        if (!content) return '';
        if (content.length <= maxLength) return content;
        return content.substring(0, maxLength) + '...';
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function getInitials(name) {
        if (!name) return '?';
        const parts = name.trim().split(' ');
        if (parts.length === 1) {
            return parts[0].charAt(0).toUpperCase();
        }
        return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
    }
    
    function animateValue(elementId, endValue) {
        const element = $(`#${elementId}`);
        const startValue = parseInt(element.text()) || 0;
        const duration = 500;
        const stepTime = 20;
        const steps = duration / stepTime;
        const increment = (endValue - startValue) / steps;
        
        let current = startValue;
        const timer = setInterval(() => {
            current += increment;
            if ((increment > 0 && current >= endValue) || (increment < 0 && current <= endValue)) {
                element.text(endValue);
                clearInterval(timer);
            } else {
                element.text(Math.round(current));
            }
        }, stepTime);
    }
    
    function updatePageTitle(unreadCount) {
        const baseTitle = 'Announcements - Student Portal';
        document.title = unreadCount > 0 ? `(${unreadCount}) ${baseTitle}` : baseTitle;
    }
    
    function showToast(message, type = 'success') {
        const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';
        const bgColor = type === 'success' ? '#10b981' : '#ef4444';
        
        const toast = $(`
            <div class="toast-notification" style="background: ${bgColor};">
                <i class="fas fa-${icon}"></i>
                <span>${message}</span>
            </div>
        `);
        
        $('body').append(toast);
        
        setTimeout(() => toast.addClass('show'), 100);
        setTimeout(() => {
            toast.removeClass('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
    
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
    
    function restoreState() {
        // Restore view mode
        $(`.view-btn[data-view="${state.viewMode}"]`).addClass('active');
        
        // Restore page size
        $('#pageSizeSelect').val(state.pageSize);
    }
    
    function startAutoRefresh() {
        setInterval(() => {
            loadAnnouncements(false);
        }, CONFIG.AUTO_REFRESH_INTERVAL);
    }
    
})();
