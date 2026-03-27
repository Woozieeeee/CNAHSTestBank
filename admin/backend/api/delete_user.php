<?php
/**
 * Delete User API - Completely rewritten
 * Removes a user account and all related data
 */

// Configure session
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('admin_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

header('Content-Type: application/json');

// Verify admin authentication
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// CSRF Protection
require_once __DIR__ . '/../../../includes/csrf_helper.php';
require_csrf();

// Parse user ID from request
$input = json_decode(file_get_contents('php://input'), true);
$userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;

if (!$userId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
    exit;
}

try {
    // Initialize database connection
    require_once __DIR__ . '/../../../config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Verify user exists before deletion
    $verifyStmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $verifyStmt->execute([$userId]);
    if (!$verifyStmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    // Begin transaction for atomic deletion
    $pdo->beginTransaction();
    
    // Disable foreign key checks temporarily
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    
    // Step 1: Remove from section_students table
    try {
        $stmt = $pdo->prepare('DELETE FROM section_students WHERE student_id = ?');
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // Silently continue if table doesn't exist
    }
    
    // Step 2: Remove from section_faculty table
    try {
        $stmt = $pdo->prepare('DELETE FROM section_faculty WHERE faculty_id = ?');
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // Silently continue if table doesn't exist
    }
    
    // Step 3: Clear pre-approved ID association
    try {
        $stmt = $pdo->prepare('UPDATE pre_approved_ids SET user_id = NULL, status = "pending" WHERE user_id = ?');
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // Silently continue if table doesn't exist
    }
    
    // Step 4: Delete pending verifications
    try {
        $stmt = $pdo->prepare('DELETE FROM pending_verifications WHERE user_id = ?');
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // Silently continue if table doesn't exist
    }
    
    // Step 5: Delete enrollment_requests if they exist
    try {
        $stmt = $pdo->prepare('DELETE FROM enrollment_requests WHERE user_id = ?');
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // Silently continue if table doesn't exist
    }
    
    // Step 6: Delete the user record (critical operation)
    $deleteStmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $deleteStmt->execute([$userId]);
    
    // Re-enable foreign key checks
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    
    // Commit all changes
    $pdo->commit();
    
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
    
} catch (Exception $e) {
    // Rollback transaction on any error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    $errorMsg = $e->getMessage();
    error_log('Delete user error: ' . $errorMsg);
    error_log('Delete user trace: ' . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to delete user: ' . $errorMsg]);
}
