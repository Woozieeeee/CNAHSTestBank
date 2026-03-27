<!-- frontend/components/NotificationComponent.php -->
<?php
// Ensure asset helper is available when this component is included standalone
if (!function_exists('asset_url')) {
    $assetHelper = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';
    if (is_file($assetHelper)) require_once $assetHelper;
}
?>
<div id="notification-container">
    <div id="notification-bell" onclick="showNotifications()">
        <i class="fas fa-bell"></i>
        <span id="notification-count" class="badge"></span>
    </div>
    
    <!-- Notification List (hidden by default) -->
    <div id="notification-list" class="notification-list" style="display:none;">
        <ul id="notifications"></ul>
    </div>
</div>

<script src="<?= function_exists('asset_url') ? asset_url('/NewFolder/student/frontend/js/notification.js') : '/NewFolder/student/frontend/js/notification.js' ?>"></script>