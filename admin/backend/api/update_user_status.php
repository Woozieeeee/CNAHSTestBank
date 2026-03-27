<?php
// API endpoint to update user status
require_once __DIR__ . '/../../../auth/includes/db_connect.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

// Set headers
header('Content-Type: application/json');

// Check authentication
if (!AuthMiddleware::check(false)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// CSRF Protection
require_csrf();

// Check admin role
if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['user_id']) || !isset($data['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$userId = (int)$data['user_id'];
$status = $data['status'];
$allowedStatuses = ['active', 'inactive', 'pending', 'suspended', 'deactivated'];

if (!in_array($status, $allowedStatuses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

// Prevent modifying own status
if ($userId === (int)$_SESSION['user_id']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cannot change your own status']);
    exit;
}

try {
    // Update user status
    $stmt = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    $result = $stmt->execute([$status, $userId]);
    
    if ($result) {
        // Log the action (if logging exists)
        // ...
        
        echo json_encode(['success' => true, 'message' => 'User status updated successfully']);
    } else {
        throw new Exception('Failed to update status');
    }
} catch (Exception $e) {
    error_log("Error updating user status: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
