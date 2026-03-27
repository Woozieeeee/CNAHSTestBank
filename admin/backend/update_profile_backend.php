<?php
// admin/backend/update_profile_backend.php

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

// This will start the session and verify the role
AuthMiddleware::requireRole(['admin', 'super_admin']);

require_csrf();

$webRoot = '/NewFolder';

require_once __DIR__ . '/../../config/database.php';
$database = new Database();
$pdo = $database->getConnection();

$user_id = $_SESSION['user_id']; // AuthMiddleware ensures this is set

// Ensure middle_name column exists (idempotent)
try {
    $pdo->exec("ALTER TABLE `users` ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`");
} catch (Throwable $e) {
    // ignore if column already exists
}

// Ensure theme_preference column exists
try {
    $pdo->exec("ALTER TABLE `users` ADD COLUMN `theme_preference` VARCHAR(20) DEFAULT 'light' AFTER `profile_picture`");
} catch (Throwable $e) {
    // ignore if column already exists
}

// Ensure high_contrast column exists
try {
    $pdo->exec("ALTER TABLE `users` ADD COLUMN `high_contrast` TINYINT(1) DEFAULT 0 AFTER `theme_preference`");
} catch (Throwable $e) {
    // ignore if column already exists
}

// Ensure notification columns exist
$notificationCols = [
    'notify_new_user' => "TINYINT(1) DEFAULT 1",
    'notify_system_alert' => "TINYINT(1) DEFAULT 1",
    'notify_reports' => "TINYINT(1) DEFAULT 0",
    'notify_user_activity' => "TINYINT(1) DEFAULT 1",
    'notify_system_updates' => "TINYINT(1) DEFAULT 1"
];

foreach ($notificationCols as $col => $def) {
    try {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `$col` $def");
    } catch (Throwable $e) {
        // ignore
    }
}

// Prepare update fields (include optional middle_name, theme_preference, and notifications)
$fields = ['first_name', 'middle_name', 'last_name', 'email', 'theme_preference', 'high_contrast',
           'notify_new_user', 'notify_system_alert', 'notify_reports', 'notify_user_activity', 'notify_system_updates'];
$updateList = [];
$params = ['id' => $user_id];

foreach ($fields as $field) {
    if (isset($_POST[$field])) {
        $updateList[] = "`$field` = :$field";
        $params[$field] = trim($_POST[$field]);
    }
}

// Handle profile picture upload
if (isset($_FILES['profile_picture_file']) && $_FILES['profile_picture_file']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['profile_picture_file']['tmp_name'];
    $ext = pathinfo($_FILES['profile_picture_file']['name'], PATHINFO_EXTENSION);
    $filename = "profile_{$user_id}_" . time() . ".{$ext}";
    $destDir = __DIR__ . '/../frontend/uploads';
    
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    
    $destPath = $destDir . '/' . $filename;
    
    if (move_uploaded_file($tmp, $destPath)) {
        $webPath = "{$webRoot}/admin/frontend/uploads/{$filename}";
        $updateList[] = "`profile_picture` = :profile_picture";
        $params['profile_picture'] = $webPath;
    }
}

// Execute update
if (!empty($updateList)) {
    $sql = "UPDATE users SET " . implode(', ', $updateList) . " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Refresh session user info
    $stmt = $pdo->prepare("SELECT first_name, middle_name, last_name, email, profile_picture, theme_preference FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $updated = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($updated) {
        // Update session variables used by AuthMiddleware/App
        $_SESSION['user']['first_name'] = $updated['first_name'];
        $_SESSION['user']['middle_name'] = $updated['middle_name'];
        $_SESSION['user']['last_name'] = $updated['last_name'];
        $_SESSION['user']['email'] = $updated['email'];
        $_SESSION['user']['theme_preference'] = $updated['theme_preference'] ?? 'light';
        
        $fn = trim($updated['first_name'] ?? '');
        $mn = trim($updated['middle_name'] ?? '');
        $ln = trim($updated['last_name'] ?? '');
        
        // Update full_name
        if ($fn !== '' || $mn !== '' || $ln !== '') {
            $formatted = '';
            if ($ln !== '' && $fn !== '') {
                $formatted = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : '');
            } elseif ($ln !== '') {
                $formatted = $ln;
            } else {
                $formatted = $fn . ($mn !== '' ? ' ' . $mn : '');
            }
            $_SESSION['user']['full_name'] = $formatted;
            // Also update legacy keys if they exist
            if (isset($_SESSION['full_name'])) $_SESSION['full_name'] = $formatted;
        }
        
        if (!empty($updated['profile_picture'])) {
            $_SESSION['user']['profile_picture'] = $updated['profile_picture'];
            $_SESSION['user']['avatar'] = $updated['profile_picture'];
        }
    }
}

// Redirect back to profile page with success status
header("Location: {$webRoot}/admin/frontend/views/profile.php?status=success");
exit();
