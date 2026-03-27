<?php
// force_change_password.php
// Allows a logged-in user flagged with must_change_password to set a new password

// Session config consistent with other auth endpoints
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('user_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require_once __DIR__ . '/../config/database.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

// Redirect helper
function redirect($url) { header("Location: $url"); exit; }

// Require logged in session context
if (empty($_SESSION['user']) || empty($_SESSION['user']['id'])) {
    redirect('/NewFolder/auth/login.php');
}

$db = new Database();
$pdo = $db->getConnection();

// Fetch current must_change_password state safely
$userId = (int)$_SESSION['user']['id'];
$mustChange = 0;
try {
    $stmt = $pdo->prepare('SELECT COALESCE(must_change_password,0) AS m FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $mustChange = (int)($stmt->fetchColumn() ?: 0);
} catch (Throwable $e) {
    $mustChange = 0; // Column may not exist; allow page but treat as not required
}

// If not required, route to dashboard by role
if (!$mustChange) {
    $role = strtolower($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? 'student'));
    switch ($role) {
        case 'superadmin':
        case 'super_admin':
            redirect('/NewFolder/super_admin/frontend/views/dashboard.php');
        case 'admin':
            redirect('/NewFolder/admin/frontend/views/dashboard.php');
        case 'faculty':
            redirect('/NewFolder/faculty/frontend/views/dashboard.php');
        default:
            redirect('/NewFolder/student/frontend/views/dashboard.php');
    }
}

$err = '';
$ok  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pwd  = $_POST['password'] ?? '';
    $pwd2 = $_POST['confirm_password'] ?? '';

    if (strlen($pwd) < 8) {
        $err = 'Password must be at least 8 characters long';
    } elseif ($pwd !== $pwd2) {
        $err = 'Passwords do not match';
    } else {
        try {
            $hash = password_hash($pwd, PASSWORD_DEFAULT);
            // Update password and clear must_change_password if column exists
            try {
                $upd = $pdo->prepare('UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?');
                $upd->execute([$hash, $userId]);
            } catch (Throwable $e) {
                // Column may not exist; just update password
                $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $upd->execute([$hash, $userId]);
            }

            $ok = 'Password updated successfully';
            // Ensure account is activated if it was pending
            try {
                $pdo->prepare("UPDATE users SET status='active' WHERE id = ? AND status='pending'")
                    ->execute([$userId]);
            } catch (Throwable $e) { /* ignore */ }

            // Clear session to force re-login after password change and redirect to login
            try {
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'] ?: '/NewFolder', $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
                }
                session_destroy();
                @session_write_close();
                @session_regenerate_id(true);
            } catch (Throwable $e) { /* ignore */ }

            redirect('/NewFolder/auth/login.php?pw_changed=1');
        } catch (Throwable $e) {
            $err = 'Failed to update password. Please try again.';
            error_log('force_change_password error: '.$e->getMessage());
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Change Your Password</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <h4 class="mb-3">Update Your Password</h4>
            <p class="text-muted mb-4">For security, please set a new password before continuing.</p>

            <?php if ($err): ?>
              <div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div>
            <?php endif; ?>
            <?php if ($ok): ?>
              <div class="alert alert-success"><?php echo htmlspecialchars($ok); ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
              <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password">
                <div class="form-text">At least 8 characters.</div>
              </div>
              <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
              </div>
              <button type="submit" class="btn btn-primary w-100">Update Password</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
