<?php
// admin/backend/api/update_user.php
// Update user details (first/middle/last name, email, role, status)

session_name('admin_session');
session_start();
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

try {
    AuthMiddleware::requireRole([ROLE_SUPER_ADMIN, ROLE_ADMIN]);
    
    // CSRF Protection
    require_csrf();

    $currentRole = AuthMiddleware::getCurrentUserRole();
    $currentUserId = AuthMiddleware::getCurrentUserId();

    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $userId = (int)($in['user_id'] ?? 0);
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user id']);
        exit;
    }

    $db = new \Database();
    $pdo = $db->getConnection();

    // Load existing user
    $st = $pdo->prepare("SELECT id, role, email FROM users WHERE id = ? LIMIT 1");
    $st->execute([$userId]);
    $existing = $st->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    // Admins cannot modify Super Admin accounts
    if ($currentRole !== ROLE_SUPER_ADMIN && $existing['role'] === 'super_admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Insufficient privileges']);
        exit;
    }

    $firstName  = isset($in['first_name'])  ? trim((string)$in['first_name'])  : null;
    $middleName = isset($in['middle_name']) ? trim((string)$in['middle_name']) : null; // optional
    $lastName   = isset($in['last_name'])   ? trim((string)$in['last_name'])   : null;
    $email      = isset($in['email'])       ? trim((string)$in['email'])       : null;
    $role       = isset($in['role'])        ? strtolower(trim((string)$in['role'])) : null;
    $status     = isset($in['status'])      ? strtolower(trim((string)$in['status'])) : null;

    $fields = [];
    $params = [];

    if ($firstName !== null)  { $fields[] = 'first_name = ?';  $params[] = $firstName; }
    if ($middleName !== null) { $fields[] = 'middle_name = ?'; $params[] = $middleName; }
    if ($lastName !== null)   { $fields[] = 'last_name = ?';   $params[] = $lastName; }
    if ($email !== null) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid email']);
            exit;
        }
        // Email uniqueness (if changed)
        if ($email !== $existing['email']) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $chk->execute([$email, $userId]);
            if ($chk->fetch()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Email already in use']);
                exit;
            }
        }
        $fields[] = 'email = ?';
        $params[] = $email;
    }

    if ($role !== null) {
        $allowedRoles = ['student','faculty','admin','super_admin'];
        if (!in_array($role, $allowedRoles, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid role']);
            exit;
        }
        if ($currentRole !== ROLE_SUPER_ADMIN && $role === 'super_admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Insufficient privileges to assign super_admin']);
            exit;
        }
        $fields[] = 'role = ?';
        $params[] = $role;
    }

    if ($status !== null) {
        // Normalize disabled -> inactive
        if ($status === 'disabled') $status = 'inactive';
        $allowedStatus = ['active','inactive','pending','rejected'];
        if (!in_array($status, $allowedStatus, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid status']);
            exit;
        }
        $fields[] = 'status = ?';
        $params[] = $status;
    }

    // Optional password change
    $newPassword = isset($in['password']) ? (string)$in['password'] : null;
    $confirm     = isset($in['confirm_password']) ? (string)$in['confirm_password'] : null;
    if ($newPassword !== null && $newPassword !== '') {
        if ($confirm === null || $newPassword !== $confirm) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Passwords do not match']);
            exit;
        }
        if (strlen($newPassword) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Password must be at least 8 characters']);
            exit;
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $fields[] = 'password = ?';
        $params[] = $hash;
    }

    if (!$fields) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No fields to update']);
        exit;
    }

    $fields[] = 'updated_at = NOW()';
    $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $params[] = $userId;

    $pdo->beginTransaction();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Audit log
    try {
        $changed = array_keys(array_filter([
            'first_name' => $firstName !== null,
            'middle_name'=> $middleName !== null,
            'last_name'  => $lastName !== null,
            'email'      => $email !== null,
            'role'       => $role !== null,
            'status'     => $status !== null,
            'password'   => $newPassword !== null && $newPassword !== '',
        ]));
        $details = 'Updated user ' . $userId . ' fields: ' . implode(', ', $changed);
        $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, 'update_user', ?)")
            ->execute([$currentUserId, $details]);
    } catch (\Throwable $ignored) {}

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'User updated']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('update_user error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
