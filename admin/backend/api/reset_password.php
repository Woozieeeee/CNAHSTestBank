<?php
// API: Reset user password and email a temporary password
ini_set('display_errors', 0);
session_name('admin_session'); session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../config/smtp_config.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// Admin auth
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','super_admin'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'error'=>'Unauthorized']);
    exit();
}

require_csrf();

// Parse input
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$user_id = intval($input['user_id'] ?? 0);
if (!$user_id) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Invalid user ID']);
    exit();
}
try {
    // Fetch user
    $stmt = $pdo->prepare("SELECT email, first_name, last_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) throw new Exception('User not found');
    // Generate temporary password
    $temp = substr(bin2hex(random_bytes(4)), 0, 8);
    $hash = password_hash($temp, PASSWORD_DEFAULT);
    // Update pw
    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$hash, $user_id]);
    // Send email
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = getenv('SMTP_HOST');
    $mail->SMTPAuth   = true;
    $mail->Username   = getenv('SMTP_USERNAME');
    $mail->Password   = getenv('SMTP_PASSWORD');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = intval(getenv('SMTP_PORT'));
    $mail->setFrom(getenv('MAIL_FROM_EMAIL'), getenv('MAIL_FROM_NAME'));
    $mail->addAddress($user['email'], htmlspecialchars($user['first_name'].' '.$user['last_name']));
    $mail->isHTML(true);
    $mail->Subject = 'Your password has been reset';
    $mail->Body    = "<p>Dear {$user['first_name']},</p><p>Your password has been reset by the administrator. Your new temporary password is:<br><strong>{$temp}</strong></p><p>Please log in and change your password immediately.</p>";
    $mail->send();
    // Audit log
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], 'reset_password', "Reset password for user {$user_id}"]);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    error_log('Reset password error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Server error']);
}
