<?php
// Get the user information from session
$userIdForNotifications = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : '');

// Load site identity from system_settings
$brandName = 'CNAHS Test Bank';
try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    if ($pdo) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('site_name')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!empty($settings['site_name'])) {
            $brandName = $settings['site_name'];
        }
    }
} catch (Throwable $e) {}
?>

<!-- Modern Notification System CSS -->
<link rel="stylesheet" href="/NewFolder/faculty/frontend/css/navbar-notifications.css">
<script src="/NewFolder/faculty/frontend/js/offline.js"></script>

<nav class="navbar navbar-expand-lg">
    <div class="d-flex align-items-center justify-content-between w-100">
        <div class="d-flex align-items-center">
             <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%23f0f0f0'/%3E%3Ctext x='50%25' y='50%25' text-anchor='middle' dy='.3em' font-family='Arial, sans-serif' font-size='10' fill='%23666'%3ECNAHS%3C/text%3E%3C/svg%3E" class="rounded-2 me-2" alt="Logo">
            <span id="facultyNavbarBrand" class="navbar-brand text-white"><?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <div class="d-flex align-items-center">
            <!-- Modern Notification Dropdown -->
            <div class="dropdown me-3 position-relative" id="notificationDropdownContainer">
                <!-- Use the ID expected by notification.js -->
                <button class="position-relative border-0 bg-transparent text-white p-1" type="button" id="notificationBtn" aria-expanded="false">
                    <i class="fas fa-bell"></i>
                    <span id="notificationCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-count" style="display: none;">0<span class="visually-hidden">unread notifications</span></span>
                </button>

                <!-- Notification List (hidden by default) -->
                <div class="dropdown-menu dropdown-menu-end notification-dropdown p-0 border-0 shadow-lg" id="notificationDropdownMenu" style="width: 400px; max-height: 600px; overflow: hidden; border-radius: 12px; display: none;">
                    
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
                        <button type="button" class="btn btn-sm text-secondary text-decoration-none fw-normal" onclick="event.stopPropagation(); if(window.FacultyNotifications) { window.FacultyNotifications.closeMenu(); } else { const m=this.closest('.dropdown-menu'); m.classList.remove('show'); m.style.display='none'; }">Close</button>
                        <button class="btn btn-sm btn-secondary px-3 rounded-pill fw-bold shadow-sm" id="markAllReadBtn">Mark all as read</button>
                    </div>
                </div>
            </div>
            
            <!-- Dark Mode Toggle -->
            <div x-data="{ theme: localStorage.getItem('theme') || 'light' }"
                x-init="document.documentElement.setAttribute('data-bs-theme', theme)"
                @theme-changed.window="theme = $event.detail.theme"
                class="theme-toggle me-3"
                :data-theme="theme"
                @click="theme = theme === 'dark' ? 'light' : 'dark'; 
                     localStorage.setItem('theme', theme);
                     document.documentElement.setAttribute('data-bs-theme', theme);
                     window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: theme } }));">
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

<script>
    // Only load Alpine.js if not already loaded
    if (typeof Alpine === 'undefined') {
        const alpineScript = document.createElement('script');
        alpineScript.src = '/NewFolder/node_modules/alpinejs/dist/cdn.min.js';
        alpineScript.defer = true;
        document.head.appendChild(alpineScript);
    }
</script>

<script>
// Live brand updates across tabs/pages
(function(){
    function setBrand(name){
        var el = document.getElementById('facultyNavbarBrand');
        if (el && name) el.textContent = name;
    }
    try {
        var stored = localStorage.getItem('site_name');
        if (stored) setBrand(stored);
    } catch(e) {}
    window.addEventListener('storage', function(ev){
        if (ev.key === 'site_name') setBrand(ev.newValue);
    });
    try {
        var bc = new BroadcastChannel('siteBrand');
        bc.onmessage = function(msg){ if (msg && msg.data && msg.data.site_name) setBrand(msg.data.site_name); };
    } catch(e) {}
    window.addEventListener('siteNameUpdated', function(e){ if (e && e.detail && e.detail.site_name) setBrand(e.detail.site_name); });
})();
</script>

<?php
// Ensure helpers are available before configuring timeout script
if (!function_exists('asset_url')) {
    $assetHelper = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';
    if (is_file($assetHelper)) require_once $assetHelper;
}
if (!function_exists('auth_get_session_timeout_minutes')) {
    $authHelper = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
    if (is_file($authHelper)) require_once $authHelper;
}
$__facultyTimeoutMinutes = 30;
try {
    $__facultyTimeoutMinutes = (int) auth_get_session_timeout_minutes('faculty');
    if ($__facultyTimeoutMinutes < 1) { $__facultyTimeoutMinutes = 30; }
} catch (Throwable $e) {
    $__facultyTimeoutMinutes = 30;
}
?>
<script>
  window.SessionTimeoutConfig = Object.assign({}, window.SessionTimeoutConfig || {}, {
    timeoutMinutes: <?= $__facultyTimeoutMinutes ?>,
    warningSeconds: 60,
    pingUrl: '/NewFolder/faculty/backend/api/session_ping.php',
    loginUrl: '/NewFolder/auth/login.php'
  });
  if (!window.Swal) {
    console.warn('SweetAlert2 not loaded; session timeout alerts will use built-in dialogs.');
  }
</script>
<script src="/NewFolder/faculty/frontend/js/session-timeout.js"></script>
<script src="/NewFolder/faculty/frontend/js/navbar-notifications.js?v=<?= time() ?>"></script>

<!-- Notification Detail Modal -->
<div class="modal fade" id="notificationDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <span id="notifDetailBadge" class="badge rounded-pill px-3 py-2"></span>
                    <small id="notifDetailTime" class="text-muted"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3 pb-4">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <img id="notifDetailAvatar" src="" class="rounded-circle shadow-sm" width="50" height="50" alt="Avatar">
                    <div>
                        <h5 id="notifDetailTitle" class="mb-1 fw-bold"></h5>
                        <p id="notifDetailMeta" class="text-muted small mb-0"></p>
                    </div>
                </div>
                <div class="p-3 bg-light rounded-3 mb-3">
                    <p id="notifDetailMessage" class="mb-0 text-dark"></p>
                </div>
                <div class="d-flex justify-content-end">
                    <a id="notifDetailLink" href="#" class="btn btn-primary rounded-pill px-4 shadow-sm">View Details</a>
                </div>
            </div>
        </div>
    </div>
</div>
