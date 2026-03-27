<?php   
// Enforce authentication and role with centralized middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'announcements';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/summernote/dist/summernote-bs5.min.css" rel="stylesheet">
    
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
    
    <style>
        :root {
            --primary-purple: #667eea;
            --primary-purple-dark: #5a67d8;
            --primary-purple-light: #e8e5ff;
            --success-green: #22c55e;
            --warning-amber: #f59e0b;
            --danger-red: #ef4444;
        }
        
        /* Statistics Cards */
        .stat-card {
            border: none;
            border-radius: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            position: relative;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-purple) 0%, var(--primary-purple-dark) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .stat-card:hover::before {
            opacity: 1;
        }
        
        .stat-card .card-body {
            padding: 1.75rem;
        }
        
        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--primary-purple) 0%, var(--primary-purple-dark) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-card.stat-urgent .stat-value {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-card.stat-active .stat-value {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-card.stat-scheduled .stat-value {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }
        
        .stat-subtitle {
            font-size: 0.875rem;
            color: #9ca3af;
        }
        
        .stat-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
        }
        
        .stat-icon.icon-purple {
            background: linear-gradient(135deg, var(--primary-purple-light) 0%, #ddd6fe 100%);
            color: var(--primary-purple);
        }
        
        .stat-icon.icon-red {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #ef4444;
        }
        
        .stat-icon.icon-green {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #22c55e;
        }
        
        .stat-icon.icon-amber {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #f59e0b;
        }
        
        /* Priority Badges */
        .priority-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .priority-urgent {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }
        
        .priority-important {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        
        .priority-general {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-active {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }
        
        .status-scheduled {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
        }
        
        .status-expired {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            color: #374151;
        }
        
        /* Table Enhancements */
        .table-modern {
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }
        
        .table-modern thead th {
            background: transparent;
            border: none;
            color: #6b7280;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.75rem 1rem;
        }
        
        .table-modern tbody tr {
            background: var(--bs-card-bg);
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            transition: all 0.2s ease;
        }
        
        .table-modern tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .table-modern tbody td {
            border: none;
            padding: 1.25rem 1rem;
            vertical-align: middle;
        }
        
        .table-modern tbody td:first-child {
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }
        
        .table-modern tbody td:last-child {
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
        }
        
        .announcement-title {
            font-weight: 600;
            color: var(--bs-body-color);
            margin-bottom: 0.25rem;
        }
        
        .announcement-preview {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 0;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-clamp: 2;
            overflow: hidden;
        }
        
        /* Action Buttons */
        .btn-action {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
        }
        
        /* Filters Card */
        .filters-card {
            background: var(--bs-card-bg);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
        
        .empty-state h5 {
            color: #6b7280;
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: #9ca3af;
            margin-bottom: 0;
        }
    </style>
</head>

<body class="faculty-portal">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content">
        <!-- Hero Header -->
        <div class="hero-header mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="hero-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div>
                            <h1 class="hero-title mb-0">Announcements</h1>
                            <p class="hero-subtitle mb-0">Manage and broadcast important updates to your students</p>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" id="refreshAnnouncementsBtn">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal">
                        <i class="fas fa-plus me-2"></i>New Announcement
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="stat-label">Total Announcements</div>
                                <div class="stat-value" id="total-announcements">0</div>
                                <div class="stat-subtitle" id="total-announcements-subtitle">All time</div>
                            </div>
                            <div class="stat-icon icon-purple">
                                <i class="fas fa-bullhorn"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card stat-active">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="stat-label">Active</div>
                                <div class="stat-value" id="active-announcements">0</div>
                                <div class="stat-subtitle" id="active-announcements-subtitle">Currently visible</div>
                            </div>
                            <div class="stat-icon icon-green">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card stat-urgent">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="stat-label">Urgent</div>
                                <div class="stat-value" id="urgent-announcements">0</div>
                                <div class="stat-subtitle" id="urgent-announcements-subtitle">High priority</div>
                            </div>
                            <div class="stat-icon icon-red">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card stat-scheduled">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="stat-label">Scheduled</div>
                                <div class="stat-value" id="scheduled-announcements">0</div>
                                <div class="stat-subtitle" id="scheduled-announcements-subtitle">Upcoming</div>
                            </div>
                            <div class="stat-icon icon-amber">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-card">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Course</label>
                    <select class="form-select" id="courseFilter">
                        <option value="">All Courses</option>
                        <!-- Populated dynamically -->
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Priority</label>
                    <select class="form-select" id="priorityFilter">
                        <option value="">All Priorities</option>
                        <option value="urgent">Urgent</option>
                        <option value="important">Important</option>
                        <option value="general">General</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select class="form-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="expired">Expired</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Search</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="searchInput" placeholder="Search announcements...">
                        <button class="btn btn-outline-secondary" type="button">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Announcements Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40%;">ANNOUNCEMENT</th>
                                <th>COURSE</th>
                                <th>PRIORITY</th>
                                <th>PUBLISHED</th>
                                <th>STATUS</th>
                                <th>VIEWS</th>
                                <th class="text-center">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="announcements-table-body">
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-spinner fa-spin"></i>
                                        <h6>Loading announcements...</h6>
                                        <p>Fetching your announcements</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-between align-items-center mt-4 px-3 pb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="text-muted small">
                    Showing <span id="showing-start">0</span> to <span id="showing-end">0</span> of <span id="total-records">0</span> announcements
                </div>
                <div class="d-flex align-items-center gap-2">
                    <select class="form-select form-select-sm" id="announcements-items-per-page" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none !important; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                        <option value="10">10 / page</option>
                        <option value="20">20 / page</option>
                        <option value="30">30 / page</option>
                        <option value="50">50 / page</option>
                    </select>
                </div>
            </div>
            <div class="pagination-toolbar d-flex align-items-center gap-2" id="announcements-pagination-nav">
                                <button class="pagination-button" data-action="first" title="First Page">
                                    <i class="fas fa-angle-double-left"></i>
                                </button>
                                <button class="pagination-button" data-action="prev" title="Previous Page">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-pages d-flex gap-1 me-2" id="pagination">
                                    <!-- Page chips populated dynamically -->
                                </div>
                                <button class="pagination-button" data-action="next" title="Next Page">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                                <button class="pagination-button" data-action="last" title="Last Page">
                                    <i class="fas fa-angle-double-right"></i>
                                </button>
                            </div>
        </div>
    </main>

    <?php include $basePath . '/footer.php'; ?>

    <!-- Create/Edit Announcement Modal -->
    <div class="modal fade" id="createAnnouncementModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalTitle">Create New Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="announcementForm">
                        <input type="hidden" id="announcementId">
                        
                        <div class="mb-3">
                            <label for="announcementTitle" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="announcementTitle" required placeholder="Enter announcement title">
                        </div>

                        <div class="mb-3">
                            <label for="announcementContent" class="form-label fw-semibold">Content <span class="text-danger">*</span></label>
                            <div id="announcementContent"></div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="announcementCourse" class="form-label fw-semibold">Course <span class="text-danger">*</span></label>
                                <select class="form-select" id="announcementCourse" required>
                                    <option value="">Select Course</option>
                                    <!-- Populated dynamically -->
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="announcementPriority" class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                                <select class="form-select" id="announcementPriority" required>
                                    <option value="general">General</option>
                                    <option value="important">Important</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="publishDate" class="form-label fw-semibold">Publish Date</label>
                                <input type="datetime-local" class="form-control" id="publishDate">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="expiryDate" class="form-label fw-semibold">Expiry Date</label>
                                <input type="datetime-local" class="form-control" id="expiryDate">
                            </div>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="sendNotification" checked>
                            <label class="form-check-label" for="sendNotification">
                                Send email notification to students
                            </label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveAnnouncementBtn">
                        <i class="fas fa-save me-2"></i>Save Announcement
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/node_modules/summernote/dist/summernote-bs5.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/announcements.js?v=<?php echo time(); ?>"></script>
</body>
</html>
