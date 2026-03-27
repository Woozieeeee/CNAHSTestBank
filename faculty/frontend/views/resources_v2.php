<?php
/**
 * Faculty Resources Management V2.0
 * Complete Remaster with Modern UI/UX
 * Features: Drag-drop upload, Advanced filters, Preview modals, Analytics
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'resources';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources Hub - Faculty Portal</title>
    
    <!-- Core CSS -->
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main.css">
    
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>

    <style>
        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        :root {
            --primary-gradient: linear-gradient(135deg, #00573f 0%, #004732 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --danger-gradient: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --dark-gradient: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --card-shadow-hover: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Modern Page Header */
        .page-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem 0;
            margin: -1.5rem -1.5rem 2rem -1.5rem;
            border-radius: 0 0 24px 24px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header p {
            opacity: 0.95;
            margin: 0.5rem 0 0 0;
            font-size: 1rem;
        }

        /* Stats Cards - Glassmorphism */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--card-shadow-hover);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: var(--primary-gradient); color: white; }
        .stat-icon.success { background: var(--success-gradient); color: white; }
        .stat-icon.danger { background: var(--danger-gradient); color: white; }
        .stat-icon.warning { background: var(--warning-gradient); color: white; }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 0.5rem;
        }

        /* Action Bar */
        .action-bar {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
        }

        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: var(--transition);
        }

        .search-box input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        .filter-group {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-btn:hover {
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-2px);
        }

        .filter-btn.active {
            background: var(--primary-gradient);
            color: white;
            border-color: transparent;
        }

        .upload-btn {
            background: var(--success-gradient);
            color: white;
            border: none;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 12px rgba(17, 153, 142, 0.3);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(17, 153, 142, 0.4);
        }

        /* View Toggle */
        .view-toggle {
            display: flex;
            background: #f3f4f6;
            border-radius: 12px;
            padding: 0.25rem;
        }

        .view-toggle button {
            padding: 0.5rem 1rem;
            border: none;
            background: transparent;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            color: #6b7280;
        }

        .view-toggle button.active {
            background: white;
            color: #667eea;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        /* Resources Grid */
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        /* Modern Resource Card */
        .resource-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            border: 1px solid #f0f0f0;
            display: flex;
            flex-direction: column;
        }

        .resource-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12), 0 8px 16px rgba(0, 0, 0, 0.08);
            border-color: #e0e0e0;
        }

        /* Card Header with Icon */
        .resource-card-header {
            padding: 1.25rem 1.25rem 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .resource-icon-wrap {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .resource-icon-wrap.pdf {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
        }

        .resource-icon-wrap.video {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #2563eb;
        }

        .resource-icon-wrap i {
            font-size: 1.5rem;
        }

        /* Menu Button */
        .resource-menu-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #9ca3af;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .resource-menu-btn:hover {
            background: #f3f4f6;
            color: #4b5563;
        }

        /* Card Body */
        .resource-body {
            padding: 0 1.25rem 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .resource-title {
            font-size: 1rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 0.375rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .resource-description {
            color: #6b7280;
            font-size: 0.8125rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 0.75rem;
        }

        .resource-description:empty::before {
            content: 'No description available';
            color: #9ca3af;
            font-style: italic;
        }

        /* Card Meta */
        .resource-meta {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-top: auto;
            padding-top: 0.75rem;
            border-top: 1px solid #f3f4f6;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.375rem;
            color: #9ca3af;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .meta-item i {
            font-size: 0.875rem;
        }

        /* Card Footer with Action Button */
        .resource-card-footer {
            padding: 0.75rem 1.25rem 1.25rem;
        }

        .resource-action-btn {
            width: 100%;
            padding: 0.625rem 1rem;
            border-radius: 10px;
            border: none;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }

        .resource-action-btn.pdf {
            background: #dc2626;
            color: white;
        }

        .resource-action-btn.pdf:hover {
            background: #b91c1c;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
        }

        .resource-action-btn.video {
            background: #2563eb;
            color: white;
        }

        .resource-action-btn.video:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        /* Type Badge */
        .resource-type-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.625rem;
            border-radius: 20px;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .resource-type-badge.pdf {
            background: #fee2e2;
            color: #dc2626;
        }

        .resource-type-badge.video {
            background: #dbeafe;
            color: #2563eb;
        }

        /* Legacy styles - keeping for compatibility */
        .resource-thumbnail {
            display: none;
        }

        .resource-actions {
            display: none;
        }

        .action-btn {
            display: none;
        }

        /* Category Sidebar */
        .categories-sidebar {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            position: sticky;
            top: 1rem;
        }

        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .category-header h3 {
            font-size: 1.125rem;
            font-weight: 700;
            margin: 0;
        }

        .add-category-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--success-gradient);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .add-category-btn:hover {
            transform: rotate(90deg) scale(1.1);
        }

        .category-item {
            padding: 0.875rem 1rem;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 2px solid transparent;
        }

        .category-item:hover {
            background: #f9fafb;
            transform: translateX(4px);
        }

        .category-item.active {
            background: var(--primary-gradient);
            color: white;
            border-color: transparent;
        }

        .category-name {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .category-color {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .category-count {
            background: rgba(0, 0, 0, 0.1);
            padding: 0.25rem 0.625rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .category-item.active .category-count {
            background: rgba(255, 255, 255, 0.25);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
        }

        .empty-state-icon {
            font-size: 5rem;
            color: #e5e7eb;
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #6b7280;
            margin-bottom: 2rem;
        }

        /* Loading State */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .loading-spinner {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f4f6;
            border-top-color: #667eea;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 { font-size: 1.5rem; }
            .stats-container { grid-template-columns: 1fr; }
            .resources-grid { grid-template-columns: 1fr; }
            .action-bar { flex-direction: column; }
            .search-box { min-width: 100%; }
        }
    </style>
</head>

<body class="faculty-dashboard">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <main class="main-content">
        <div class="container-fluid p-4">
            <!-- Modern Page Header -->
            <div class="page-header">
                <div class="container-fluid">
                    <h1>
                        <i class="fas fa-folder-open"></i>
                        Resources Hub
                    </h1>
                    <p>Manage and share learning materials with your students</p>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value" id="totalResources">0</div>
                    <div class="stat-label">Total Resources</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div class="stat-value" id="totalPDFs">0</div>
                    <div class="stat-label">PDF Documents</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-video"></i>
                    </div>
                    <div class="stat-value" id="totalVideos">0</div>
                    <div class="stat-label">Video Lectures</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="stat-value" id="totalViews">0</div>
                    <div class="stat-label">Total Views</div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="action-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search resources by title or description...">
                </div>

                <div class="filter-group">
                    <button class="filter-btn active" data-type="all">
                        <i class="fas fa-th"></i> All
                    </button>
                    <button class="filter-btn" data-type="pdf">
                        <i class="fas fa-file-pdf"></i> PDFs
                    </button>
                    <button class="filter-btn" data-type="video">
                        <i class="fas fa-video"></i> Videos
                    </button>
                </div>

                <div class="view-toggle">
                    <button class="active" data-view="grid">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button data-view="list">
                        <i class="fas fa-list"></i>
                    </button>
                </div>

                <button class="upload-btn" onclick="showUploadModal()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    Upload Resource
                </button>
            </div>

            <!-- Main Content Area -->
            <div class="row">
                <!-- Categories Sidebar -->
                <div class="col-lg-3 mb-4">
                    <div class="categories-sidebar">
                        <div class="category-header">
                            <h3>Categories</h3>
                            <button class="add-category-btn" onclick="showAddCategoryModal()">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div id="categoriesList">
                            <div class="category-item active" data-category="all">
                                <div class="category-name">
                                    <span class="category-color" style="background: #667eea;"></span>
                                    All Resources
                                </div>
                                <span class="category-count">0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resources Grid -->
                <div class="col-lg-9">
                    <div id="resourcesContainer">
                        <!-- Empty State -->
                        <div class="empty-state" id="emptyState">
                            <div class="empty-state-icon">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <h3>No Resources Yet</h3>
                            <p>Start building your resource library by uploading your first PDF or video</p>
                            <button class="upload-btn" onclick="showUploadModal()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Upload Your First Resource
                            </button>
                        </div>

                        <!-- Resources will be loaded here -->
                        <div class="resources-grid" id="resourcesGrid" style="display: none;">
                            <!-- Dynamic content -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay" style="display: none;">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p class="mt-3 mb-0">Loading...</p>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/faculty/frontend/js/resources_v2.js?v=2"></script>
</body>
</html>
