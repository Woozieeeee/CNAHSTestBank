<?php
// For development only - remove this in production
if (!isset($_SESSION['student_user_id'])) {
    $_SESSION['student_user_id'] = 'test_student'; // Dummy value for testing
}

$userIdForNotifications = isset($_SESSION['student_user_id']) ? $_SESSION['student_user_id'] : '';

// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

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
<link rel="stylesheet" href="/NewFolder/student/frontend/css/navbar-notifications.css">
<script src="/NewFolder/faculty/frontend/js/offline.js"></script>

<style>
</style>

<nav class="navbar navbar-expand-lg">
    <div class="d-flex align-items-center justify-content-between w-100">
        <div class="d-flex align-items-center">
            <img src="https://placehold.co/32x32" class="rounded-2 me-2" alt="Logo">
            <span id="studentNavbarBrand" class="navbar-brand text-white"><?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <div class="d-flex align-items-center">
            
            
            <!-- Modern Notification System -->
            <div class="notification-container me-3">
                <button class="notification-bell" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationBadge" style="display: none;">0</span>
                    <div class="notification-pulse"></div>
                </button>
                
                <!-- Clean Notification Dropdown -->
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">
                        <div class="notification-header-content">
                            <h6 class="notification-title">Your notifications</h6>
                        </div>
                        
                        <!-- Clean Tabs -->
                        <div class="notification-tabs">
                            <button class="notification-tab active" data-tab="all">
                                View all <span class="tab-badge"></span>
                            </button>
                            <button class="notification-tab" data-tab="verified">
                                Verified
                            </button>
                            <button class="notification-tab" data-tab="mentions">
                                Mentions
                            </button>
                        </div>
                    </div>
                    
                    <div class="notification-content" id="notificationContent">
                        <!-- Notifications will be rendered here -->
                        <div class="notification-loading">
                            <p>Loading notifications...</p>
                        </div>
                    </div>
                    
                    <div class="notification-footer">
                        <button class="notification-footer-btn" onclick="if(window.navbarNotifications) window.navbarNotifications.toggleDropdown()">Close</button>
                        <button class="notification-footer-btn primary" onclick="if(window.navbarNotifications) window.navbarNotifications.markAllAsRead()">Mark all as read</button>
                        <button class="notification-footer-btn" onclick="if(window.navbarNotifications) window.navbarNotifications.deleteAll()">Delete all</button>
                    </div>
                </div>
            </div>

            <!-- Notification Detail Modal -->
            <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="notificationModalLabel">Notification Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="modalCloseBtn"></button>
                        </div>
                        <div class="modal-body" id="notificationModalBody">
                            <!-- Notification details will be loaded here -->
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="modalCancelBtn">Close</button>
                            <button type="button" class="btn btn-primary" id="markAsReadBtn">Mark as Read</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dark Mode Toggle -->
            <div x-data="{ theme: localStorage.getItem('theme') || 'light' }"
                x-init="document.documentElement.setAttribute('data-bs-theme', theme)"
                class="theme-toggle me-3"
                :data-theme="theme"
                @click="theme = theme === 'dark' ? 'light' : 'dark'; 
                     localStorage.setItem('theme', theme);
                     document.documentElement.setAttribute('data-bs-theme', theme);">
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
        alpineScript.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js';
        alpineScript.defer = true;
        document.head.appendChild(alpineScript);
    }

    document.addEventListener('DOMContentLoaded', function() {
        (function(){
            function setBrand(name){
                var el = document.getElementById('studentNavbarBrand');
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
    });
</script>

<!-- SweetAlert2 is expected to be available globally via page assets; if not, session-timeout.js gracefully falls back to native alerts. -->
<?php
// Ensure asset helper and auth helper are available
if (!function_exists('asset_url')) {
    $assetHelper = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';
    if (is_file($assetHelper)) require_once $assetHelper;
}
if (!function_exists('auth_get_session_timeout_minutes')) {
    $authHelper = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
    if (is_file($authHelper)) require_once $authHelper;
}
$__timeoutMinutes = 30;
try { $__timeoutMinutes = (int) auth_get_session_timeout_minutes('student'); } catch (Throwable $e) { $__timeoutMinutes = 30; }
if ($__timeoutMinutes < 1) { $__timeoutMinutes = 30; }
?>
<!-- Ensure SweetAlert2 is loaded for session timeout and notifications -->
<script src="<?= function_exists('asset_url') ? asset_url('/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js') : '/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js' ?>"></script>
<script>
  window.SessionTimeoutConfig = {
    timeoutMinutes: <?= $__timeoutMinutes ?>,
    warningSeconds: 60,
    pingUrl: '/NewFolder/student/backend/api/session_ping.php',
    loginUrl: '/NewFolder/auth/login.php'
  };
  // Back-compat for older inline code (if any)
  window.__sessionTimeoutMs = (<?= $__timeoutMinutes ?>) * 60 * 1000;
  if (!window.Swal) { console.warn('SweetAlert2 not loaded; session timeout alerts will fall back to confirm/alert.'); }
  </script>
<script src="<?= function_exists('asset_url') ? asset_url('/NewFolder/student/frontend/js/session-timeout.js') : '/NewFolder/student/frontend/js/session-timeout.js' ?>"></script>

<!-- Modern Notification System JavaScript -->
<script src="/NewFolder/student/frontend/js/navbar-notifications.js?v=<?= time() ?>"></script>
