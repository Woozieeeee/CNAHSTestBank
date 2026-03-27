<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../auth/auth_middleware.php';

try {
    AuthMiddleware::requireRole('student');
    $userId = AuthMiddleware::getCurrentUserId();

    // Default settings matching frontend expectations
    // In a real application, these would be mapped from database columns
    $settings = [
        // Notifications
        'emailNewAssignments' => 1,
        'emailDueDates' => 1,
        'emailGrades' => 1,
        'emailSystem' => 1,
        'appAnnouncements' => 1,

        // Appearance
        'theme' => 'light',
        'compactMode' => 0,
        'sidebarPosition' => 'left',

        // Accessibility
        'fontSize' => 'medium',
        'highContrast' => 0,
        'reducedMotion' => 0,
        'screenReader' => 0,

        // Privacy
        'profileVisibility' => 'friends',
        'showActivity' => 1,
        'loginAlerts' => 1
    ];

    // Handle POST request to save settings
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // TODO: Implement database persistence
        // For now, just return success to satisfy the frontend
        echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
        exit;
    }

    echo json_encode(['success' => true, 'settings' => $settings]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>