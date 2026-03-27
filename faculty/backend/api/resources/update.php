<?php
/**
 * Update Resource API
 * Updates resource metadata
 */

// Ensure clean output - prevent any warnings/notices from breaking JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON header early to ensure all output is treated as JSON
header('Content-Type: application/json');

// Buffer output to catch any unexpected output
ob_start();

try {
    // Start session with proper name for faculty
    session_name('admin_session');
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    
    // Verify faculty authentication
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    
    // Check if user is logged in and has faculty role
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        throw new Exception('Authentication required - please log in again');
    }
    
    if (strtolower($_SESSION['role']) !== 'faculty') {
        throw new Exception('Access denied - faculty role required');
    }
    
    // Use AuthMiddleware for additional validation
    AuthMiddleware::requireRole('faculty');
    
    $faculty_id = $_SESSION['user_id'];
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Get JSON input
    $raw_input = file_get_contents('php://input');
    
    if (empty($raw_input)) {
        throw new Exception('No input data received');
    }
    
    $input = json_decode($raw_input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON input: ' . json_last_error_msg());
    }
    
    if (!isset($input['id'])) {
        throw new Exception('Resource ID is required');
    }
    
    $resource_id = intval($input['id']);
    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    $category_id = !empty($input['category_id']) ? intval($input['category_id']) : null;
    
    if (empty($title)) {
        throw new Exception('Title is required');
    }
    
    // Verify ownership
    $checkSql = "SELECT id FROM faculty_resources WHERE id = ? AND faculty_id = ? AND is_active = 1";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$resource_id, $faculty_id]);
    
    if ($checkStmt->rowCount() === 0) {
        throw new Exception('Resource not found or access denied');
    }
    
    // Update resource
    $allow = isset($input['allow_download']) ? (int)($input['allow_download'] ? 1 : 0) : null;
    $sql = "UPDATE faculty_resources 
            SET title = ?, description = ?, category_id = ?, 
                visibility = COALESCE(IF(?=1, 'published', 'draft'), visibility),
                updated_at = NOW()
            WHERE id = ? AND faculty_id = ?";
    
    $stmt = $pdo->prepare($sql);
    
    if (!$stmt->execute([$title, $description, $category_id, $allow, $resource_id, $faculty_id])) {
        throw new Exception("Failed to update resource");
    }
    
    // Clear any output buffer
    ob_end_clean();
    
    echo json_encode([
        'success' => true,
        'message' => 'Resource updated successfully'
    ]);
    
} catch (Exception $e) {
    // Clear any output buffer
    if (ob_get_length() > 0) {
        $unexpected_output = ob_get_clean();
        error_log("Unexpected output in update.php: " . $unexpected_output);
    } else {
        ob_end_clean();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug' => [
            'error_type' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
