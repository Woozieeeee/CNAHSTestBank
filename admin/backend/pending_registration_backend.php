<?php
/**
 * Pending Registration Backend Handler
 * Handles approve/reject operations for pending user registrations
 */

// Load database connection first
try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
    $db = new Database();
    $pdo = $db->getConnection();
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Set content type for JSON responses
header('Content-Type: application/json');

/**
 * Approve a pending user registration
 */
function approvePendingUser($pdo, $userId, $adminId) {
    try {
        $pdo->beginTransaction();
        
        // Verify user exists and is in pending status (do not assume is_preapproved column exists)
        $stmt = $pdo->prepare("SELECT id, id_number, username, email, first_name, last_name FROM users WHERE id = ? AND status = 'pending'");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            throw new Exception("User not found or not in pending status");
        }

        // Enforce pre-approval: ID must exist in pre_approved_ids
        $precheckOk = false;
        try {
            $check = $pdo->prepare("SELECT id, status FROM pre_approved_ids WHERE id_number = ? LIMIT 1");
            $check->execute([$user['id_number']]);
            $pre = $check->fetch(PDO::FETCH_ASSOC);
            if ($pre) {
                $precheckOk = true;
                $preApprovedId = $pre['id'];
            }
        } catch (Throwable $e) {
            // Table might not exist or other error
            $precheckOk = false;
        }

        // Strict enforcement: If not in pre-approved list, reject approval
        if (!$precheckOk) {
             if ($pdo->inTransaction()) { $pdo->rollBack(); }
             return [
                 'success' => false,
                 'message' => 'Cannot approve: this ID is not on the Verified ID list. Please add it to the Verified ID list first.'
             ];
        } else {
            // If already in list, mark as used
            try {
                $chk = $pdo->query("SHOW COLUMNS FROM pre_approved_ids LIKE 'status'");
                if ($chk && $chk->fetch()) {
                    $upd = $pdo->prepare("UPDATE pre_approved_ids SET status = 'used' WHERE id = ?");
                    $upd->execute([$preApprovedId]);
                }
            } catch (Throwable $e) {}
        }
        
        // Update user status to approved (not active yet, waiting for verification)
        $stmt = $pdo->prepare("UPDATE users SET status = 'approved', updated_at = NOW() WHERE id = ? AND status = 'pending'");
        $stmt->execute([$userId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("Failed to update user status");
        }
        
        // Log the approval action using computed pre-approval state
        $logDetails = "Approved verified-list user '{$user['username']}' ({$user['email']})";
            
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, target_type, target_id, details, created_at) VALUES (?, 'approve_user', 'user', ?, ?, NOW())");
        $stmt->execute([
            $adminId,
            $userId,
            $logDetails
        ]);
        
        // Notification to User (kept active so they know their status)
        // Note: This does not affect Faculty dashboards.
        $notifTitle = "Registration Approved";
        $notifMessage = "Your account registration has been approved. You can now access the student portal.";
        $notifType = "approval";
        
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$userId, $notifTitle, $notifMessage, $notifType]);
        
        $pdo->commit();
        
        return [
            'success' => true,
            'message' => 'User approved successfully',
            'user' => $user
        ];
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Reject a pending user registration
 */
function rejectPendingUser($pdo, $userId, $adminId) {
    try {
        $pdo->beginTransaction();
        
        // Verify user exists and is in pending status (do not assume is_preapproved column exists)
        $stmt = $pdo->prepare("SELECT id, id_number, username, email, first_name, last_name FROM users WHERE id = ? AND status = 'pending'");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            throw new Exception("User not found or not in pending status");
        }
        
        // Update user status to rejected
        $stmt = $pdo->prepare("UPDATE users SET status = 'rejected', updated_at = NOW() WHERE id = ? AND status = 'pending'");
        $stmt->execute([$userId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("Failed to update user status");
        }
        
        // Log the rejection action with appropriate message using computed pre-approval state
        $isPreapproved = false;
        try {
            $chk = $pdo->prepare("SELECT id FROM pre_approved_ids WHERE id_number = ? LIMIT 1");
            $chk->execute([$user['id_number']]);
            $isPreapproved = (bool)$chk->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $_) { $isPreapproved = false; }
        $details = $isPreapproved
            ? "Rejected verified-list user '{$user['username']}' ({$user['email']})"
            : "Rejected user not on verified list '{$user['username']}' ({$user['email']})";
            
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, target_type, target_id, details, created_at) VALUES (?, 'reject_user', 'user', ?, ?, NOW())");
        $stmt->execute([
            $adminId,
            $userId,
            $details
        ]);
        
        // Notification to User disabled per user request
        /*
        // Create notification for the user
        $notifTitle = "Registration Rejected";
        $notifMessage = "Your account registration has been rejected. Please contact the administrator for more information.";
        $notifType = "rejection";
        
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$userId, $notifTitle, $notifMessage, $notifType]);
        */
        
        $pdo->commit();
        
        return [
            'success' => true,
            'message' => 'User rejected successfully',
            'user' => $user
        ];
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Start session with proper configuration - match auth_middleware exactly
    if (session_status() === PHP_SESSION_NONE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
        $desiredName = (strpos($uri, '/NewFolder/student/') === 0) ? 'user_session' : 'admin_session';
        session_name($desiredName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/NewFolder',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
    
    // Normalize session data like auth_middleware does
    if (isset($_SESSION['user']['id'])) {
        $_SESSION['user_id'] = $_SESSION['user']['id'];
        $_SESSION['role']    = $_SESSION['user']['role'];
    }
    
    // Check if user is logged in and has admin privileges
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false, 
            'message' => 'Authentication required. Please log in as admin.',
            'error_type' => 'authentication_required',
            'login_url' => '/NewFolder/login.php'
        ]);
        exit;
    }
    
    $action = $_POST['action'] ?? '';
    $userId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }
    
    try {
        switch ($action) {
            case 'approve':
                $result = approvePendingUser($pdo, $userId, $_SESSION['user_id']);
                echo json_encode($result);
                break;
                
            case 'reject':
                $result = rejectPendingUser($pdo, $userId, $_SESSION['user_id']);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        // Return structured JSON with success=false instead of 500 to avoid generic browser errors
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
