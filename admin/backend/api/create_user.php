<?php
// admin/backend/api/create_user.php
// Admin-only endpoint to create users (faculty, students, admins)

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/smtp_config.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ----------------------------------------------------------------------------
// 1) Admin authentication
// ----------------------------------------------------------------------------
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','super_admin'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_csrf();

// ----------------------------------------------------------------------------
// 2) Parse JSON Input
// ----------------------------------------------------------------------------
$in = json_decode(file_get_contents('php://input'), true) ?: [];

$firstName = trim($in['first_name'] ?? '');
$middleName = trim($in['middle_name'] ?? '');
$lastName  = trim($in['last_name'] ?? '');
$email     = trim($in['email'] ?? '');
$role      = strtolower(trim($in['role'] ?? ''));
$status    = strtolower(trim($in['status'] ?? 'active'));

// For students: id_number should be provided (student number).
// For faculty: we expect username as the faculty ID number.
// If both are provided, id_number takes precedence.
$idNumber  = strtoupper(trim($in['id_number'] ?? ''));
$username  = trim($in['username'] ?? '');

// Optional: course assignments (faculty only)
$courseIds = $in['course_ids'] ?? [];

if ($idNumber === '' && $username !== '') {
    $idNumber = strtoupper($username);
}

if (!in_array($role, ['student','faculty','admin','super_admin'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid role']);
    exit;
}

if ($role === 'super_admin' && $_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Insufficient privileges to create super_admin']);
    exit;
}

if (empty($firstName) || empty($lastName) || empty($email) || empty($role) || empty($status)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email address']);
    exit;
}

// ----------------------------------------------------------------------------
// 3) Validate ID formats
// ----------------------------------------------------------------------------
$roleIdOk = true;
if ($role === 'student') {
    // Expected: NN-NNNNN
    if (!preg_match('/^\d{2}-\d{5}$/', $idNumber)) {
        $roleIdOk = false;
    }
} elseif ($role === 'faculty') {
    // Expected: F-NN-NNNNN
    if (!preg_match('/^F-\d{2}-\d{5}$/', $idNumber)) {
        $roleIdOk = false;
    }
} else {
    // admin/super_admin: allow anything non-empty
    if ($idNumber === '') {
        // fall back to generated username if necessary
        $idNumber = strtoupper(bin2hex(random_bytes(3))); // 6 hex chars
    }
}

if (!$roleIdOk) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid ID number format for the selected role']);
    exit;
}

// Username: if empty, default to id_number
if ($username === '') {
    $username = $idNumber;
}

// Normalize course IDs array
if (!is_array($courseIds)) {
    $courseIds = [];
}
$courseIds = array_values(array_unique(array_filter(array_map('intval', $courseIds), function($v){ return $v > 0; })));
// Enforce rule: only faculty may carry course assignments
if ($role !== 'faculty' && !empty($courseIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Course assignments are only allowed for faculty users']);
    exit;
}

// ----------------------------------------------------------------------------
// 4) Utilities
// ----------------------------------------------------------------------------
function generateStrongPassword(int $length = 12): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()_-+=';
    $max = strlen($chars) - 1;
    $pwd = '';
    for ($i = 0; $i < $length; $i++) {
        $pwd .= $chars[random_int(0, $max)];
    }
    return $pwd;
}

function sendUserMail(string $to, string $name, string $subject, string $htmlBody, string $altBody = ''): array {
    $from      = getenv('MAIL_FROM_EMAIL');
    $fromName  = getenv('MAIL_FROM_NAME') ?: 'CNAHS TestBank';

    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Invalid From/To email addresses'];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $mail->Port       = (int)(getenv('SMTP_PORT') ?: 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = getenv('SMTP_USERNAME');
        $mail->Password   = getenv('SMTP_PASSWORD');
        $mail->SMTPSecure = getenv('SMTP_SECURE') ?: PHPMailer::ENCRYPTION_STARTTLS;
        $mail->setFrom($from, $fromName);
        $mail->addAddress($to, $name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $altBody ?: strip_tags($htmlBody);
        $mail->send();
        return [true, ''];
    } catch (\Throwable $e) {
        error_log('create_user mail error: '.$e->getMessage());
        return [false, $e->getMessage()];
    }
}

// ----------------------------------------------------------------------------
// 5) DB operations
// ----------------------------------------------------------------------------
try {
    global $pdo;

    // Uniqueness checks
    $st = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    if ($st->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Email already exists']);
        exit;
    }

    $st = $pdo->prepare("SELECT id FROM users WHERE id_number = ? LIMIT 1");
    $st->execute([$idNumber]);
    if ($st->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID number already exists']);
        exit;
    }

    $plainPassword  = generateStrongPassword(12);
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    // Insert user
    $ins = $pdo->prepare("INSERT INTO users (username, id_number, first_name, middle_name, last_name, email, password, role, status, verification_token, verification_expires)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL)");
    $ins->execute([
        $username,
        $idNumber,
        $firstName,
        $middleName,
        $lastName,
        $email,
        $hashedPassword,
        $role,
        $status ?: 'active',
    ]);

    $userId = (int)$pdo->lastInsertId();

    // Flag password change if column exists (best-effort)
    try {
        $pdo->prepare("UPDATE users SET must_change_password = 1 WHERE id = ?")
            ->execute([$userId]);
    } catch (\Throwable $ignored) {}

    // Audit log (best-effort)
    try {
        $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, 'create_user', ?)")
            ->execute([$_SESSION['user_id'] ?? null, "Created user {$idNumber} ({$role})"]);
    } catch (\Throwable $ignored) {}

    // ------------------------------------------------------------------------
    // Faculty course assignments (within same transaction)
    // ------------------------------------------------------------------------
    if ($role === 'faculty' && !empty($courseIds)) {
        // Verify required tables exist
        try { $pdo->query("SELECT 1 FROM courses LIMIT 1"); } catch (\Throwable $e) {
            throw new \RuntimeException('Courses table not found. Please run migrations.');
        }
        try { $pdo->query("SELECT 1 FROM faculty_courses LIMIT 1"); } catch (\Throwable $e) {
            throw new \RuntimeException('Faculty-course assignments are not enabled. Please run migrations.');
        }

        // Validate all course IDs actually exist
        $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
        $chk = $pdo->prepare("SELECT id FROM courses WHERE id IN ($placeholders)");
        $chk->execute($courseIds);
        $found = array_map('intval', array_column($chk->fetchAll(PDO::FETCH_ASSOC), 'id'));
        sort($found);
        $expect = $courseIds;
        sort($expect);
        if ($found !== $expect) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'One or more course IDs are invalid']);
            $pdo->rollBack();
            exit;
        }

        // Insert assignments
        $insAssign = $pdo->prepare("INSERT INTO faculty_courses (faculty_id, course_id) VALUES (?, ?)");
        foreach ($courseIds as $cid) {
            $insAssign->execute([$userId, (int)$cid]);
        }
    }

    // Compose app URL
    $appUrl = getenv('APP_URL');
    if ($appUrl) {
        $appUrl = rtrim($appUrl, '/');
    } else {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $appUrl = $scheme . '://' . $host . '/NewFolder';
    }
    $loginUrl = $appUrl . '/auth/login.php';

    // Send credentials email
    $name    = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName) ?: $idNumber;
    $subject = 'Your CNAHS TestBank Account';
    $body    = "<p>Hi {$name},</p>"
             . "<p>Your account has been created by the administrator. Here are your credentials:</p>"
             . "<ul><li><strong>ID Number:</strong> {$idNumber}</li><li><strong>Temporary Password:</strong> {$plainPassword}</li></ul>"
             . "<p>Login here: <a href='{$loginUrl}'>{$loginUrl}</a></p>"
             . "<p>For security, please change your password after logging in.</p>";

    [$sent, $err] = sendUserMail($email, $name, $subject, $body);

    $pdo->commit();

    $resp = [
        'success'    => true,
        'message'    => 'User created successfully',
        'user_id'    => $userId,
        'emailSent'  => $sent,
    ];
    if (!$sent) $resp['emailError'] = $err;

    echo json_encode($resp);
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('create_user error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
