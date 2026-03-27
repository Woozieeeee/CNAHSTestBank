<?php
// admin/backend/update_theme_backend.php

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

// Ensure user is logged in
AuthMiddleware::requireRole(['admin', 'super_admin']);

// Check CSRF
// We expect the token to be passed in the POST body or headers
// Since this is an AJAX endpoint, we'll look for it in $_POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = $_SESSION['user_id'];
$theme = $_POST['theme'] ?? 'light';

// Validate theme
if (!in_array($theme, ['light', 'dark'])) {
    $theme = 'light';
}

try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $database = new Database();
    $pdo = $database->getConnection();

    // Ensure theme_preference column exists (just in case)
    try {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `theme_preference` VARCHAR(20) DEFAULT 'light' AFTER `profile_picture`");
    } catch (Throwable $e) {
        // ignore if column already exists
    }

    $stmt = $pdo->prepare("UPDATE users SET theme_preference = :theme WHERE id = :id");
    $stmt->execute(['theme' => $theme, 'id' => $userId]);

    // Update session
    $_SESSION['user']['theme_preference'] = $theme;

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
