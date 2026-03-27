<?php
// admin/backend/user_management_backend.php
define('USER_MANAGEMENT_BACKEND_LOADED', true);

// Enable logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/user_mgmt_debug.log');

// Start session using centralized middleware to ensure consistency
require_once __DIR__ . '/../../auth/auth_middleware.php';

// Normalize session data
if (isset($_SESSION['user']['id'])) {
    $_SESSION['user_id'] = $_SESSION['user']['id'];
    $_SESSION['role']    = $_SESSION['user']['role'];
}

// Load database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

// Include audit logging function
require_once __DIR__ . '/admin_management_backend.php';

// Ensure users.middle_name exists
try {
    $pdo->exec("ALTER TABLE `users` ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`");
} catch (Throwable $e) {
    // ignore
}

/**
 * Get all users with section information
 */
function getAllUsers(PDO $pdo): array {
    $sql = "
        SELECT u.id, u.username, u.first_name, u.middle_name, u.last_name, u.email,
               u.status, u.role, u.two_factor_enabled, u.is_locked,
               u.profile_picture, u.last_login, u.created_at, u.id_number, u.avatar,
               s.name AS section_name, s.code AS section_code
        FROM users u
        LEFT JOIN section_students ss ON u.id = ss.student_id AND u.role = 'student'
        LEFT JOIN section_faculty sf ON u.id = sf.faculty_id AND u.role = 'faculty'
        LEFT JOIN sections s ON s.id = COALESCE(ss.section_id, sf.section_id)
        WHERE u.role <> 'super_admin' AND u.status != 'approved'
        ORDER BY u.created_at DESC
    ";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Permanently delete a user and related data
 */
function deleteUser(PDO $pdo, int $userId): int {
    try {
        $pdo->beginTransaction();
        
        // Disable FK checks to ensure user deletion even with complex dependencies
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        // 1. Delete from related tables (Best Effort Cleanup)
        $tables = [
            'user_roles' => 'user_id',
            'section_students' => 'student_id',
            'section_faculty' => 'faculty_id',
            'results' => 'student_id',
            'active_sessions' => 'user_id',
            'notifications' => 'user_id',
            'faculty_courses' => 'faculty_id',
            'student_courses' => 'student_id',
            'support_tickets' => 'user_id',
            'resource_comments' => 'user_id',
            'resource_saves' => 'user_id',
            'resource_progress' => 'user_id',
            'resource_views' => 'student_id',
            'practice_sessions' => 'user_id',
            'practice_sets' => 'owner_id',
            'pending_verifications' => 'user_id',
            'user_remember_tokens' => 'user_id',
            'admins' => 'user_id'
        ];

        foreach ($tables as $table => $col) {
            try {
                // Check if table exists first to avoid errors
                $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$col` = ?");
                $stmt->execute([$userId]);
            } catch (Throwable $t) {
                // Ignore table not found or other minor errors
                error_log("Cleanup warning for $table: " . $t->getMessage());
            }
        }
        
        // Nullify or Delete Audit Logs
        try {
            $pdo->prepare("UPDATE audit_logs SET user_id = NULL WHERE user_id = ?")->execute([$userId]);
        } catch (Throwable $t) {}

        // Handle Courses/Exams ownership (Set to NULL to preserve data)
        try {
            $pdo->prepare("UPDATE courses SET created_by = NULL WHERE created_by = ?")->execute([$userId]);
            $pdo->prepare("UPDATE exams SET created_by_id = NULL WHERE created_by_id = ?")->execute([$userId]);
            $pdo->prepare("UPDATE sections SET created_by = NULL WHERE created_by = ?")->execute([$userId]);
        } catch (Throwable $t) {}

        // 2. Delete the user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $count = $stmt->rowCount();
        
        // Re-enable FK checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        $pdo->commit();
        return $count;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            try {
                // Ensure checks are re-enabled even on rollback
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1"); 
                $pdo->rollBack();
            } catch (Throwable $t) {}
        }
        error_log("Delete User Failed: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Create a new user with specified role
 */
function addUser(PDO $pdo, array $data, string $role): int {
    $status = $data['status'] ?? 'active';
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        throw new Exception("Email address '{$data['email']}' is already in use.");
    }
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$data['username']]);
    if ($stmt->fetch()) {
        throw new Exception("Username '{$data['username']}' is already taken.");
    }
    
    $stmt = $pdo->prepare(
        "INSERT INTO users (username, first_name, middle_name, last_name, email, password, role, status, created_at, updated_at)" .
        " VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
    );
    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    
    $stmt->execute([
        $data['username'],
        $data['first_name'],
        $data['middle_name'] ?? null,
        $data['last_name'],
        $data['email'],
        $hash,
        $role,
        $status
    ]);
    
    return (int)$pdo->lastInsertId();
}

/**
 * Update user details
 */
function updateAdmin(PDO $pdo, int $id, array $data): void {
    // Check uniqueness excluding current user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ?");
    $stmt->execute([$data['email'], $data['username'], $id]);
    if ($stmt->fetch()) {
        throw new Exception("Email or Username already taken.");
    }

    $sql = "UPDATE users SET username = ?, first_name = ?, middle_name = ?, last_name = ?, email = ?, updated_at = NOW() WHERE id = ?";
    $params = [
        $data['username'],
        $data['first_name'],
        $data['middle_name'] ?? null,
        $data['last_name'],
        $data['email'],
        $id
    ];
    $pdo->prepare($sql)->execute($params);
    
    if (isset($data['role'])) {
        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$data['role'], $id]);
    }
}

function requestPasswordReset(PDO $pdo, int $id): void {
    // Reset to ChangeMe123!
    $hash = password_hash('ChangeMe123!', PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $id]);
}

function toggleTwoFactor(PDO $pdo, int $id, bool $enable): void {
    $pdo->prepare("UPDATE users SET two_factor_enabled = ? WHERE id = ?")->execute([$enable ? 1 : 0, $id]);
}

function lockAdmin(PDO $pdo, int $id): void {
    $pdo->prepare("UPDATE users SET is_locked = 1 WHERE id = ?")->execute([$id]);
}

function unlockAdmin(PDO $pdo, int $id): void {
    $pdo->prepare("UPDATE users SET is_locked = 0 WHERE id = ?")->execute([$id]);
}

function assignAdminRoles(PDO $pdo, int $id, array $roles): void {
    // Update user_roles table if exists
    try {
        $pdo->prepare("DELETE FROM user_roles WHERE user_id = ?")->execute([$id]);
        $stmt = $pdo->prepare("INSERT INTO user_roles (user_id, role) VALUES (?, ?)");
        foreach ($roles as $role) {
            $stmt->execute([$id, $role]);
        }
    } catch (Throwable $e) {
        // user_roles might not exist or have different schema, ignore for now but log
        error_log("assignAdminRoles failed: " . $e->getMessage());
    }
    
    // Update primary role
    if (!empty($roles)) {
        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$roles[0], $id]);
    }
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_csrf();
    date_default_timezone_set('Asia/Manila');
    $actorId = $_SESSION['user_id'] ?? null;
    
    // Check if user is logged in and has admin privileges
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'message' => 'Authentication required. Please log in as admin.',
            'error_type' => 'authentication_required',
            'login_url' => '/NewFolder/login.php'
        ]);
        exit;
    }
    
    $id = (int)($_POST['id'] ?? 0);
    error_log("User Management Action: " . $_POST['action'] . " ID: " . $id);
    
    switch ($_POST['action']) {
        case 'add':
            try {
                $role = $_POST['role'] ?? 'faculty';
                if (!in_array($role, ['admin', 'faculty'])) {
                    throw new Exception("Invalid role specified. Only admin and faculty roles are allowed.");
                }
                $userId = addUser($pdo, $_POST, $role);
                
                if ($actorId !== null) {
                    logAudit($pdo, $actorId, 'add_user', 'user', $userId, "Added {$role} '{$_POST['username']}'");
                }
                
                header('Location: ../frontend/views/user_management.php?success=add'); exit;
            } catch (Exception $e) {
                $errorMessage = $e->getMessage();
                header('Location: ../frontend/views/user_management.php?error=' . urlencode($errorMessage)); exit;
            }
            
        case 'delete':
            try {
                error_log("Processing delete for ID: " . $id);
                // Ensure ID is valid
                if ($id <= 0) {
                     throw new Exception("Invalid User ID");
                }
                
                $deletedCount = deleteUser($pdo, $id);
                error_log("Deleted rows: " . $deletedCount);
                
                if ($actorId !== null) {
                    logAudit($pdo, $actorId, 'delete_user', 'user', $id, 'Deleted user ID '.$id);
                }
                
                if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
                    if ($deletedCount > 0) {
                        echo json_encode(['success' => true]); 
                    } else {
                        // Return success=false if no rows were deleted (user not found)
                        // This helps frontend know something is wrong
                         echo json_encode(['success' => false, 'error' => 'User could not be deleted (not found or constraint error)']);
                    }
                    exit;
                }
                header('Location: ../frontend/views/user_management.php?success=delete'); exit;
            } catch (Exception $e) {
                if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
                    echo json_encode(['success' => false, 'error' => $e->getMessage()]); exit;
                }
                // Redirect with error if not JSON
                header('Location: ../frontend/views/user_management.php?error=' . urlencode($e->getMessage())); exit;
            }

        case 'edit':
            updateAdmin($pdo, $id, $_POST);
            if ($actorId !== null) {
                logAudit($pdo, $actorId, 'edit_user', 'user', $id, 'Edited user ID '.$id);
            }
            header('Location: ../frontend/views/user_management.php?success=edit'); exit;
            
        /* Suspend and Activate actions removed per user request */

        case 'toggle_2fa':
            $current = ($_POST['enabled'] ?? '0') === '1';
            toggleTwoFactor($pdo, $id, !$current);
            if ($actorId !== null) {
                logAudit($pdo, $actorId, 'toggle_2fa', 'user', $id, 'Toggled 2FA for user ID '.$id);
            }
            header('Location: ../frontend/views/user_management.php?success=toggle_2fa'); exit;
            
        case 'assign_roles':
            $roles = $_POST['roles'] ?? [];
            assignAdminRoles($pdo, $id, $roles);
            if ($actorId !== null) {
                logAudit($pdo, $actorId, 'assign_roles', 'user', $id, 'Assigned roles to user ID '.$id);
            }
            header('Location: ../frontend/views/user_management.php?success=assign_roles'); exit;
            
        case 'grant_access':
            $perms = $_POST['permissions'] ?? [];
            $stmt = $pdo->prepare("UPDATE admins SET permissions = ? WHERE user_id = ?");
            $stmt->execute([json_encode($perms), $id]);
            if ($actorId !== null) {
                logAudit($pdo, $actorId, 'grant_access', 'user', $id, 'Updated permissions for user ID ' . $id);
            }
            header('Location: ../frontend/views/user_management.php?success=grant_access'); exit;
            
        case 'lock':
            lockAdmin($pdo, $id);
            if ($actorId !== null) {
                logAudit($pdo, $actorId, 'lock_user', 'user', $id, 'Locked user ID '.$id);
            }
            header('Location: ../frontend/views/user_management.php?success=lock'); exit;
            
        case 'unlock':
            unlockAdmin($pdo, $id);
            if ($actorId !== null) {
                logAudit($pdo, $actorId, 'unlock_user', 'user', $id, 'Unlocked user ID '.$id);
            }
            header('Location: ../frontend/views/user_management.php?success=unlock'); exit;
            
    }
}
?>