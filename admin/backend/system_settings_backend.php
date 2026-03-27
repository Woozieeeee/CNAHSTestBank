<?php
// admin/backend/system_settings_backend.php

// Use AuthMiddleware for session and authentication
require_once __DIR__ . '/../../auth/auth_middleware.php';

// Include audit logging function
require_once __DIR__ . '/admin_management_backend.php';
require_once __DIR__ . '/../../notifications/Notifier.php';
require_once __DIR__ . '/../../includes/csrf_helper.php';

try {
    if (!class_exists('Database')) {
        require_once __DIR__ . '/../../config/database.php';
    }
    $database = new Database();
    $pdo      = $database->getConnection();
} catch (Throwable $e) {
    sendJsonError('Database connection failed', 500);
}

/**
 * Emit a JSON success response then terminate.
 * @param array<string,mixed> $extra
 */
function sendJsonSuccess(array $extra = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => true], $extra));
    exit;
}

/**
 * Emit a JSON error response then terminate.
 */
function sendJsonError(string $message, int $status = 400): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

/**
 * Load all system settings as key=>value.
 * @return array<string,string>
 */
function getSystemSettings(PDO $pdo): array {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Update multiple settings.
 * @param array<string,string> $settings
 */
function updateSystemSettings(PDO $pdo, array $settings): void {
    $deleteStmt = $pdo->prepare("DELETE FROM system_settings WHERE setting_key = :key");
    $insertStmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (:key, :value)");
    foreach ($settings as $key => $value) {
        $deleteStmt->execute(['key' => $key]);
        $insertStmt->execute(['key' => $key, 'value' => $value]);
    }
}

// Handle JSON payloads first
$contentType = $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '');
if (
    ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' &&
    $contentType &&
    stripos($contentType, 'application/json') === 0
) {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        sendJsonError('Invalid JSON payload');
    }

    // ensure user is authenticated (support legacy session keys)
    $authUserId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['id'] ?? null));
    $authRole = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? null);
    if (!$authUserId || !in_array((string)$authRole, ['admin','super_admin'], true)) {
        sendJsonError('Unauthenticated', 401);
    }

    $action = $payload['action'] ?? null;

    if (($payload['tab'] ?? '') === 'account' && !$action) {
        $required = ['session_timeout_minutes','session_timeout_admin','session_timeout_faculty','session_timeout_student'];
        $settingsMap = [];
        foreach ($required as $key) {
            $raw = $payload[$key] ?? null;
            if ($raw === null) {
                sendJsonError('Missing required field: ' . $key);
            }
            // Treat empty string or whitespace as 0
            if (trim((string)$raw) === '') {
                $value = 0;
            } else {
                $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1440]]);
            }

            if ($value === false) {
                sendJsonError('Invalid value for ' . $key . ' (must be 0 or 1-1440)');
            }
            $settingsMap[$key] = (string)$value;
        }

        try {
            $oldSettings = getSystemSettings($pdo);
            updateSystemSettings($pdo, $settingsMap);
            $userId = (int)$authUserId;
            foreach ($settingsMap as $key => $value) {
                $old = $oldSettings[$key] ?? '';
                if ((string)$old !== (string)$value) {
                    logAudit($pdo, $userId, 'update_system_settings', 'system_settings', null, "$key changed from '$old' to '$value'");
                    try {
                        $notifier = new Notifier($pdo);
                        $friendlyNames = [
                            'session_timeout_minutes' => 'Global Session Timeout',
                            'session_timeout_admin'   => 'Admin Session Timeout',
                            'session_timeout_faculty' => 'Faculty Session Timeout',
                            'session_timeout_student' => 'Student Session Timeout',
                        ];
                        $displayName = $friendlyNames[$key] ?? ucwords(str_replace('_', ' ', $key));
                        $notifier->notifyAdmins("Setting '$displayName' updated from '$old' to '$value'.", true);
                    } catch (Throwable $t) {
                        // best-effort notification
                    }
                }
            }
        } catch (Throwable $e) {
            error_log("Failed to save account settings: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            sendJsonError('Failed to save settings: ' . $e->getMessage(), 500);
        }

        sendJsonSuccess(['tab' => 'account']);
    }

    if (($payload['tab'] ?? '') === 'global' && !$action) {
        $settingsMap = [];
        // Site identity fields
        if (isset($payload['site_name'])) {
            $settingsMap['site_name'] = trim((string)$payload['site_name']);
        }
        if (isset($payload['organization_name'])) {
            $settingsMap['organization_name'] = trim((string)$payload['organization_name']);
        }
        if (isset($payload['contact_email'])) {
            $emailRaw = trim((string)$payload['contact_email']);
            if ($emailRaw === '') {
                $settingsMap['contact_email'] = '';
            } else {
                $email = filter_var($emailRaw, FILTER_VALIDATE_EMAIL);
                if ($email === false) {
                    sendJsonError('Invalid contact email address');
                }
                $settingsMap['contact_email'] = $email;
            }
        }

        // Enforce Manila timezone only
        $settingsMap['timezone'] = 'Asia/Manila';

        try {
            $oldSettings = getSystemSettings($pdo);
            updateSystemSettings($pdo, $settingsMap);
            $userId = (int)$authUserId;
            if ($userId) {
                foreach ($settingsMap as $key => $value) {
                    $old = $oldSettings[$key] ?? '';
                    if ((string)$old !== (string)$value) {
                        logAudit($pdo, $userId, 'update_system_settings', 'system_settings', null, "$key changed from '$old' to '$value'");
                        try {
                            $notifier = new Notifier($pdo);
                            $notifier->notifyAdmins("Setting '$key' updated from '$old' to '$value'.", true);
                        } catch (Throwable $t) { /* best-effort */ }
                    }
                }
            }
        } catch (Throwable $e) {
            sendJsonError('Failed to save global settings', 500);
        }

        sendJsonSuccess(['tab' => 'global']);
    }

    if (($payload['tab'] ?? '') === 'email' && !$action) {
        $settingsMap = [];
        $host = isset($payload['smtp_host']) ? trim((string)$payload['smtp_host']) : '';
        $port = isset($payload['smtp_port']) ? (int)$payload['smtp_port'] : 0;
        $secure = isset($payload['smtp_secure']) ? trim((string)$payload['smtp_secure']) : '';
        $username = isset($payload['smtp_username']) ? trim((string)$payload['smtp_username']) : '';
        $password = isset($payload['smtp_password']) ? (string)$payload['smtp_password'] : '';
        $auth = isset($payload['smtp_auth']) ? (string)$payload['smtp_auth'] : '1';

        // Minimal validation with sane defaults
        if ($host !== '') { $settingsMap['smtp_host'] = $host; }
        if ($port > 0 && $port <= 65535) { $settingsMap['smtp_port'] = (string)$port; }
        $allowedSecure = ['tls','ssl','none'];
        $settingsMap['smtp_secure'] = in_array($secure, $allowedSecure, true) ? $secure : 'tls';
        if ($username !== '') { $settingsMap['smtp_username'] = $username; }
        // Allow empty password to clear
        $settingsMap['smtp_password'] = $password;
        $settingsMap['smtp_auth'] = ($auth === '0') ? '0' : '1';

        try {
            $oldSettings = getSystemSettings($pdo);
            updateSystemSettings($pdo, $settingsMap);
            $userId = (int)$authUserId;
            if ($userId) {
                foreach ($settingsMap as $key => $value) {
                    $old = $oldSettings[$key] ?? '';
                    if ((string)$old !== (string)$value) {
                        logAudit($pdo, $userId, 'update_system_settings', 'system_settings', null, "$key changed from '$old' to '$value'");
                        try {
                            $notifier = new Notifier($pdo);
                            $notifier->notifyAdmins("Setting '$key' updated from '$old' to '$value'.", true);
                        } catch (Throwable $t) { /* best-effort */ }
                    }
                }
            }
        } catch (Throwable $e) {
            sendJsonError('Failed to save email settings', 500);
        }

        sendJsonSuccess(['tab' => 'email']);
    }

    if (($payload['tab'] ?? '') === 'data' && !$action) {
        $settingsMap = [];
        $settingsMap['enable_auto_backup'] = (isset($payload['enable_auto_backup']) && (string)$payload['enable_auto_backup'] === '0') ? '0' : '1';
        if (!empty($payload['backup_frequency']) && in_array($payload['backup_frequency'], ['daily','weekly','monthly','yearly'], true)) {
            $settingsMap['backup_frequency'] = (string)$payload['backup_frequency'];
        }
        if (isset($payload['backup_retention'])) {
            $ret = (int)$payload['backup_retention'];
            $settingsMap['backup_retention'] = $ret >= 0 ? (string)$ret : '30';
        }
        if (!empty($payload['backup_format']) && in_array($payload['backup_format'], ['sql','csv','json'], true)) {
            $settingsMap['backup_format'] = (string)$payload['backup_format'];
        }
        if (isset($payload['annual_reset_enabled'])) {
            $settingsMap['annual_reset_enabled'] = ((string)$payload['annual_reset_enabled'] === '1') ? '1' : '0';
        }
        if (!empty($payload['annual_reset_date'])) {
            $settingsMap['annual_reset_date'] = trim((string)$payload['annual_reset_date']);
        }

        try {
            $oldSettings = getSystemSettings($pdo);
            updateSystemSettings($pdo, $settingsMap);
            $userId = (int)($_SESSION['user']['id'] ?? 0);
            if ($userId) {
                foreach ($settingsMap as $key => $value) {
                    $old = $oldSettings[$key] ?? '';
                    if ((string)$old !== (string)$value) {
                        logAudit($pdo, $userId, 'update_system_settings', 'system_settings', null, "$key changed from '$old' to '$value'");
                        try {
                            $notifier = new Notifier($pdo);
                            $notifier->notifyAdmins("Setting '$key' updated from '$old' to '$value'.", true);
                        } catch (Throwable $t) { /* best-effort */ }
                    }
                }
            }
        } catch (Throwable $e) {
            sendJsonError('Failed to save data settings', 500);
        }

        sendJsonSuccess(['tab' => 'data']);
    }

    if ($action === 'notify_super_admin_timeout') {
        $currentVal = $payload['current_value'] ?? 'Unknown';
        $suggested = $payload['suggested_minutes'] ?? 'None';
        $reason = trim((string)($payload['reason'] ?? ''));
        
        if (!$reason) {
            sendJsonError('Reason is required');
        }

        $requesterName = $_SESSION['user']['username'] ?? ('User #' . $authUserId);
        $msg = "Admin '$requesterName' requests session timeout change.\n" .
               "Current: $currentVal min\n" .
               "Suggested: $suggested min\n" .
               "Reason: $reason";
        
        try {
            $notifier = new Notifier($pdo);
            $notifier->notifySuperAdmins($msg, 'warning', 'Timeout Change Request');
            sendJsonSuccess(['message' => 'Request sent to Super Admins']);
        } catch (Throwable $e) {
            sendJsonError('Failed to send notification: ' . $e->getMessage(), 500);
        }
    }

    sendJsonError('Unsupported action');
}

// Handle legacy form submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['save_settings'])) {
    $toSave = [];
    if (isset($_POST['site_title']))        { $toSave['site_title'] = trim($_POST['site_title']); }
    if (isset($_POST['site_subtitle']))     { $toSave['site_subtitle'] = trim($_POST['site_subtitle']); }
    if (isset($_POST['navbar_brand']))      { $toSave['navbar_brand'] = trim($_POST['navbar_brand']); }
    if (isset($_POST['sidebar_brand']))     { $toSave['sidebar_brand'] = trim($_POST['sidebar_brand']); }
    if (isset($_POST['admin_email']))       { $toSave['admin_email'] = filter_var($_POST['admin_email'], FILTER_SANITIZE_EMAIL); }
    if (isset($_POST['items_per_page']))    { $toSave['items_per_page'] = max(1, (int)$_POST['items_per_page']); }
    if (isset($_POST['default_locale']))    { $toSave['default_locale'] = trim($_POST['default_locale']); }
    if (isset($_POST['maintenance_mode']))  { $toSave['maintenance_mode'] = '1'; }
    if (isset($_POST['maintenance_message'])) { $toSave['maintenance_message'] = trim($_POST['maintenance_message']); }
    if (isset($_POST['site_logo_url']))     { $toSave['site_logo_url'] = filter_var($_POST['site_logo_url'], FILTER_SANITIZE_URL); }
    if (isset($_POST['favicon_url']))       { $toSave['favicon_url'] = filter_var($_POST['favicon_url'], FILTER_SANITIZE_URL); }
    if (isset($_POST['sidebar_brand_student']))  { $toSave['sidebar_brand_student'] = trim($_POST['sidebar_brand_student']); }
    if (isset($_POST['sidebar_brand_faculty']))  { $toSave['sidebar_brand_faculty'] = trim($_POST['sidebar_brand_faculty']); }
    if (isset($_POST['sidebar_brand_admin']))    { $toSave['sidebar_brand_admin'] = trim($_POST['sidebar_brand_admin']); }
    if (isset($_POST['sidebar_brand_superadmin'])) { $toSave['sidebar_brand_superadmin'] = trim($_POST['sidebar_brand_superadmin']); }
    if (isset($_POST['theme']))             { $toSave['theme'] = trim($_POST['theme']); }
    if (isset($_POST['date_format']))       { $toSave['date_format'] = trim($_POST['date_format']); }
    if (isset($_POST['timezone']))          { $toSave['timezone'] = trim($_POST['timezone']); }
    if (isset($_POST['password_min_length'])) { $toSave['password_min_length'] = max(1, (int)$_POST['password_min_length']); }
    if (isset($_POST['require_uppercase'])) { $toSave['require_uppercase'] = '1'; }
    if (isset($_POST['require_lowercase'])) { $toSave['require_lowercase'] = '1'; }
    if (isset($_POST['require_numbers']))   { $toSave['require_numbers'] = '1'; }
    if (isset($_POST['require_special']))   { $toSave['require_special'] = '1'; }
    if (isset($_POST['password_expiration_days'])) { $toSave['password_expiration_days'] = max(1, (int)$_POST['password_expiration_days']); }
    if (isset($_POST['session_timeout_minutes'])) { $toSave['session_timeout_minutes'] = max(1, (int)$_POST['session_timeout_minutes']); }
    // Per-role session timeouts
    if (isset($_POST['session_timeout_super_admin'])) { $toSave['session_timeout_super_admin'] = max(1, (int)$_POST['session_timeout_super_admin']); }
    if (isset($_POST['session_timeout_admin']))       { $toSave['session_timeout_admin']       = max(1, (int)$_POST['session_timeout_admin']); }
    if (isset($_POST['session_timeout_faculty']))     { $toSave['session_timeout_faculty']     = max(1, (int)$_POST['session_timeout_faculty']); }
    if (isset($_POST['session_timeout_student']))     { $toSave['session_timeout_student']     = max(1, (int)$_POST['session_timeout_student']); }
    if (isset($_POST['account_lockout_duration'])) { $toSave['account_lockout_duration'] = max(1, (int)$_POST['account_lockout_duration']); }
    if (isset($_POST['max_login_attempts'])) { $toSave['max_login_attempts'] = max(0, (int)$_POST['max_login_attempts']); }
    if (isset($_POST['enable_2fa']))        { $toSave['enable_2fa'] = '1'; }
    if (isset($_POST['session_cookie_secure'])) { $toSave['session_cookie_secure'] = '1'; }
    if (isset($_POST['session_cookie_httponly'])) { $toSave['session_cookie_httponly'] = '1'; }
    if (isset($_POST['task_reset_time']))    { $toSave['task_reset_time'] = trim($_POST['task_reset_time']); }
    if (isset($_POST['admin_login_secret'])) { $toSave['admin_login_secret'] = trim($_POST['admin_login_secret']); }
    if (!empty($toSave)) {
        $oldSettings = getSystemSettings($pdo);
        updateSystemSettings($pdo, $toSave);
        $userId = $_SESSION['user']['id'] ?? null;
        if ($userId) {
            foreach ($toSave as $key => $value) {
                $old = $oldSettings[$key] ?? '';
                if ((string)$old !== (string)$value) {
                    // Audit log
                    logAudit($pdo, $userId, 'update_system_settings', 'system_settings', null, "$key changed from '$old' to '$value'");
                    // Notification: org-visible → notify admins and super admins
                    $msg = "Setting '$key' updated from '$old' to '$value'.";
                    try {
                        $notifier = new Notifier($pdo);
                        $notifier->notifyAdmins($msg, true);
                    } catch (Throwable $t) { /* best-effort */ }
                }
            }
        }
    }
    // Redirect back indicating which section was saved
    $section = $_POST['section'] ?? 'general_info';
    $validSections = ['general_info','localization','maintenance','password_policy','session_settings'];
    if (!in_array($section, $validSections, true)) {
        $section = 'general_info';
    }
    header('Location: /NewFolder/admin/frontend/views/system_settings.php?saved='.urlencode($section));
    exit();
}
