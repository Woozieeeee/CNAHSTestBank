<?php
// Get the user information from session
$userIdForNotifications = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : '';

// Ensure CSRF helper is loaded for theme syncing
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';
$navbarCsrfToken = generate_csrf_token();

// Load site identity from system_settings
$brandName = 'CNAHS Test Bank';
try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    if ($pdo) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('site_name','organization_name')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!empty($settings['site_name'])) {
            $brandName = $settings['site_name'];
        }
    }
} catch (Throwable $e) {
    // keep default brand
}
?>

<!-- CSRF Token for theme syncing -->
<script src="/NewFolder/faculty/frontend/js/offline.js"></script>

<nav class="navbar navbar-expand-lg">
    <div class="d-flex align-items-center justify-content-between w-100">
        <div class="d-flex align-items-center">
            <img src="/NewFolder/resources/img/logo.png" class="rounded-2 me-2" alt="Logo" style="width: 40px; height: 40px; object-fit: contain;">
            <span id="adminNavbarBrand" class="navbar-brand text-white"><?php echo htmlspecialchars($brandName . ' - Admin', ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="d-flex align-items-center">
            <div class="dropdown me-3">
                <!-- Use the ID expected by notification.js -->
                <button class="position-relative border-0 bg-transparent text-white p-1" type="button" id="notificationBtn" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-bell"></i>
                    <span id="notificationCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-count" style="display: none;">0<span class="visually-hidden">unread notifications</span></span>
                </button>

                <!-- Notification List (hidden by default) -->
                <div class="dropdown-menu dropdown-menu-end notification-dropdown p-0 border-0 shadow-lg" aria-labelledby="notificationBtn" style="width: 400px; max-height: 600px; overflow: hidden; border-radius: 12px;">
                    
                    <!-- Header -->
                    <div class="notification-header p-3 border-bottom bg-white">
                        <h6 class="m-0 fw-bold text-dark" style="font-size: 1.1rem;">Your notifications</h6>
                    </div>
                    
                    <div id="notificationListContainer" style="max-height: 450px; overflow-y: auto;">
                        <!-- Filters (Sticky within scrollable area) -->
                        <div class="p-2 border-bottom d-flex gap-2 bg-white sticky-top top-0" id="notificationFilters" style="z-index: 10;">
                            <span id="filterAll" class="badge bg-secondary rounded-pill px-3 py-2 cursor-pointer d-flex align-items-center filter-btn" data-filter="all">
                                View all <span id="viewAllCount" class="bg-white text-secondary rounded-circle px-1 ms-2 d-flex align-items-center justify-content-center" style="font-size:0.75em; width: 18px; height: 18px;">0</span>
                            </span>
                            <span id="filterSaved" class="badge bg-light text-secondary rounded-pill px-3 py-2 cursor-pointer border filter-btn" data-filter="saved">Saved</span>
                            <span id="filterMentions" class="badge bg-light text-secondary rounded-pill px-3 py-2 cursor-pointer border filter-btn" data-filter="mention">Mentions</span>
                        </div>

                        <!-- Loading State -->
                        <div id="notificationLoading" class="text-center p-5">
                            <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                            <p class="mt-2 mb-0 text-muted small">Loading...</p>
                        </div>

                        <!-- Error State -->
                        <div id="notificationError" class="text-center p-5" style="display: none;">
                            <i class="fas fa-exclamation-circle text-danger mb-2" style="font-size: 24px;"></i>
                            <p class="mb-2 text-danger small fw-bold">Unable to load notifications</p>
                            <button id="notificationRetryBtn" class="btn btn-sm btn-outline-danger rounded-pill px-3">Retry</button>
                        </div>

                        <!-- Empty State -->
                        <div id="notificationEmpty" class="text-center p-5" style="display: none;">
                            <i class="far fa-bell text-muted mb-3" style="font-size: 32px; opacity: 0.5;"></i>
                            <p class="mb-0 text-muted small">You have no new notifications</p>
                        </div>

                        <!-- Notification Items -->
                        <div id="notificationList" class="list-group list-group-flush"></div>
                    </div>

                    <!-- Footer -->
                    <div class="d-flex justify-content-between align-items-center p-3 border-top bg-white">
                        <button type="button" class="btn btn-sm text-secondary text-decoration-none fw-normal" onclick="event.stopPropagation(); this.closest('.dropdown-menu').classList.remove('show');">Close</button>
                        <button class="btn btn-sm btn-secondary px-3 rounded-pill fw-bold shadow-sm" id="markAllReadBtn">Mark all as read</button>
                    </div>
                </div>
            </div>
            
            <!-- Dark Mode Toggle -->
            <div x-data="{ theme: localStorage.getItem('theme') || 'light' }"
                x-init="$watch('theme', val => { 
                    localStorage.setItem('theme', val); 
                    document.documentElement.setAttribute('data-bs-theme', val);
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: val } }));
                    
                    // Sync theme with backend
                    const formData = new FormData();
                    formData.append('csrf_token', '<?php echo $navbarCsrfToken; ?>');
                    formData.append('theme', val);
                    
                    fetch('/NewFolder/admin/backend/update_theme_backend.php', {
                        method: 'POST',
                        body: formData
                    }).catch(err => console.error('Failed to sync theme:', err));
                })"
                @theme-changed.window="if ($event.detail.theme !== theme) theme = $event.detail.theme"
                class="theme-toggle me-3"
                :data-theme="theme"
                @click="theme = theme === 'dark' ? 'light' : 'dark'">
                <style>
                    .theme-toggle {
                        position: relative;
                        width: 50px;
                        height: 24px;
                        background-color: rgba(255, 255, 255, 0.2);
                        border-radius: 12px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        padding: 0 6px;
                        transition: background-color 0.3s ease;
                        overflow: visible;
                    }

                    .theme-toggle-ball {
                        position: absolute;
                        left: 2px;
                        top: 1.3px;
                        width: 20px;
                        height: 20px;
                        background-color: rgba(0, 0, 0, 0.2);
                        border-radius: 50%;
                        transition: transform 0.3s ease;
                        z-index: 10;
                        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
                    }

                    .theme-toggle[data-theme="dark"] .theme-toggle-ball {
                        transform: translateX(26px);
                    }

                    .theme-toggle i {
                        font-size: 12px;
                        z-index: 5;
                        position: relative;
                        pointer-events: none;
                    }

                    .theme-toggle .fa-moon {
                        margin-right: auto;
                        color: #f8f9fa;
                    }

                    .theme-toggle .fa-sun {
                        margin-left: auto;
                        color: #ffc107;
                    }
                    
                    /* Notification Item Styles */
                    .cursor-pointer {
                        cursor: pointer;
                    }
                    .filter-btn {
                        user-select: none; /* Prevent text selection */
                        transition: all 0.2s ease;
                    }
                    .filter-btn:hover {
                        opacity: 0.9;
                        transform: translateY(-1px);
                    }
                    .filter-btn:active {
                        transform: translateY(0);
                    }
                    .notification-item {
                        transition: background-color 0.2s;
                        border-left: 3px solid transparent;
                    }
                    .notification-item:hover {
                        background-color: rgba(0,0,0,0.02);
                    }
                    .notification-item.unread {
                        background-color: rgba(var(--bs-primary-rgb), 0.05);
                        border-left-color: var(--bs-primary);
                    }
                    .notification-item .icon-circle {
                        width: 32px;
                        height: 32px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        border-radius: 50%;
                        flex-shrink: 0;
                    }
                </style>
                <i class="fas fa-moon"></i>
                <div class="theme-toggle-ball"></div>
                <i class="fas fa-sun"></i>
            </div>
            
            <!-- Hidden element to store user ID for notifications -->
            <span id="notificationHandler" data-user-id="<?php echo htmlspecialchars($userIdForNotifications); ?>" style="display: none;"></span>
        </div>
    </div>
</nav>

<!-- Search Modal -->
<div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="searchModalLabel">Search</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-transparent border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" class="form-control border-start-0" placeholder="Search courses, exams, resources..." aria-label="Search" autofocus>
                </div>
                <div class="search-options">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="searchCourses" value="courses" checked>
                        <label class="form-check-label" for="searchCourses">Courses</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="searchExams" value="exams" checked>
                        <label class="form-check-label" for="searchExams">Exams</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="searchResources" value="resources" checked>
                        <label class="form-check-label" for="searchResources">Resources</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary">Search</button>
            </div>
        </div>
    </div>
</div>

<!-- Notification Detail Modal -->
<div class="modal fade" id="notificationDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <span id="notifDetailBadge" class="badge rounded-pill px-3 py-2"></span>
                    <small id="notifDetailTime" class="text-muted"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3 pb-4">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <img id="notifDetailAvatar" src="" class="rounded-circle shadow-sm" width="56" height="56" alt="Avatar">
                    <div>
                        <h5 id="notifDetailTitle" class="fw-bold mb-1"></h5>
                        <div id="notifDetailMeta" class="small text-muted"></div>
                    </div>
                </div>
                
                <div class="p-3 rounded-3 bg-light border border-light-subtle" id="notifMessageContainer">
                    <p id="notifDetailMessage" class="mb-0" style="font-size: 1rem; line-height: 1.6; white-space: pre-wrap;"></p>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                <a id="notifDetailLink" href="#" class="btn btn-primary rounded-pill px-4" style="display: none;">
                    View Details <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </div>
    <style>
        /* Force styles for Notification Detail Modal to bypass caching issues */
        #notificationDetailModal .modal-content {
            border: 1px solid black !important;
        }

        /* Default Badge Styling (Light Mode) */
        #notifDetailBadge {
            border: 1px solid black !important;
            color: black !important;
            background-color: transparent !important; /* Ensure it's not overridden by bg classes */
        }
        
        /* Default Footer Close Button Styling (Light Mode) */
        #notificationDetailModal .modal-footer .btn-light {
            border: 1px solid black !important;
        }

        /* Dark Mode Styles */
        [data-bs-theme="dark"] #notificationDetailModal .modal-content {
            border: 1px solid green !important;
            background-color: #212529 !important;
            color: white !important;
        }
        
        [data-bs-theme="dark"] #notificationDetailModal h5,
        [data-bs-theme="dark"] #notificationDetailModal p,
        [data-bs-theme="dark"] #notificationDetailModal .text-dark {
            color: white !important;
        }
        
        [data-bs-theme="dark"] #notificationDetailModal .text-muted {
            color: #ced4da !important;
        }
        
        /* Message container in dark mode */
        [data-bs-theme="dark"] #notificationDetailModal #notifMessageContainer {
            background-color: #2c3034 !important;
            border-color: #495057 !important;
        }
        
        [data-bs-theme="dark"] #notificationDetailModal .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        /* Dark Mode Badge Styling */
        [data-bs-theme="dark"] #notifDetailBadge {
            border: 1px solid green !important;
            color: green !important;
            background-color: transparent !important;
        }

        /* Dark Mode Footer Close Button Styling */
        [data-bs-theme="dark"] #notificationDetailModal .modal-footer .btn-light {
            border: 1px solid green !important;
            color: green !important;
            background-color: #343a40 !important; /* Light black background */
        }
        
        [data-bs-theme="dark"] #notificationDetailModal .modal-footer .btn-light:hover {
            background-color: #2c3034 !important;
        }
    </style>
</div>

<script>
    // Apply saved font size immediately
    (function() {
        const savedSize = localStorage.getItem('fontSize') || 'medium';
        const fontSizes = {
            'small': '14px',
            'medium': '16px',
            'large': '18px',
            'xlarge': '20px'
        };
        document.documentElement.style.fontSize = fontSizes[savedSize] || '16px';
    })();

    // Only load Alpine.js if not already loaded
    if (typeof Alpine === 'undefined') {
        const alpineScript = document.createElement('script');
        alpineScript.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js';
        alpineScript.defer = true;
        document.head.appendChild(alpineScript);
    }

    // Search functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Modal search button and input
        const modalSearchBtn = document.querySelector('#searchModal .modal-footer .btn-primary');
        const modalSearchInput = document.querySelector('#searchModal .modal-body input');
        if (modalSearchBtn && modalSearchInput) {
            modalSearchBtn.addEventListener('click', function() {
                const options = {
                    courses: document.getElementById('searchCourses').checked,
                    exams: document.getElementById('searchExams').checked,
                    resources: document.getElementById('searchResources').checked
                };
                handleSearch(modalSearchInput.value, options);
            });
            
            modalSearchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const options = {
                        courses: document.getElementById('searchCourses').checked,
                        exams: document.getElementById('searchExams').checked,
                        resources: document.getElementById('searchResources').checked
                    };
                    handleSearch(this.value, options);
                }
            });
        }
        
        // Function to handle search
        function handleSearch(query, options = {}) {
            if (!query || query.trim() === '') return;
            
            // Get search options
            const searchCourses = options.courses !== undefined ? options.courses : true;
            const searchExams = options.exams !== undefined ? options.exams : true;
            const searchResources = options.resources !== undefined ? options.resources : true;
            
            // Build query string
            const params = new URLSearchParams();
            params.append('q', query.trim());
            if (searchCourses) params.append('courses', '1');
            if (searchExams) params.append('exams', '1');
            if (searchResources) params.append('resources', '1');
            
            // Redirect to search results page
            window.location.href = `/NewFolder/student/frontend/views/search-results.php?${params.toString()}`;
        }
    });
</script>

<!-- Add this in your head section -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
