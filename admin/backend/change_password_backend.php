<?php
header('Content-Type: application/json');
session_name('secure_session');
session_start();

// 1. Authentication check: ensure user is logged in
if (empty($_SESSION['user']['authenticated'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// 2. Load dependencies
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/smtp_config.php';
// Make sure you have PHPMailer installed via Composer:
//    composer require phpmailer/phpmailer
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 3. Database connection
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again']);
    exit;
}

// 4. Read and decode JSON payload
$raw   = file_get_contents('php://input');
$input = json_decode($raw, true) ?: [];
$action = $input['action'] ?? '';

// 5. Helper: get logged-in user info
$userId    = $_SESSION['user']['id'];
$userEmail = $_SESSION['user']['email'] ?? '';

// 6. Handle actions
switch ($action) {
    case 'send_otp':
        $email = trim($input['email'] ?? '');
        if ($email === '' || $email !== $userEmail) {
            echo json_encode(['status' => 'error', 'message' => 'Email does not match']);
            exit;
        }

        // Generate 6-digit OTP
        $otp = random_int(100000, 999999);
        $_SESSION['change_password_otp'] = (string) $otp;
        $_SESSION['change_password_otp_expires'] = time() + 300; // expires in 5 minutes

        // Prepare PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST');
            $mail->SMTPAuth   = true;
            $mail->Username   = getenv('SMTP_USERNAME');
            $mail->Password   = getenv('SMTP_PASSWORD');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = getenv('SMTP_PORT');

            $mail->setFrom(getenv('MAIL_FROM_EMAIL'), getenv('MAIL_FROM_NAME'));
            $mail->addAddress($email);

            $mail->isHTML(false);
            $mail->Subject = 'Your Password-Reset OTP';
            $mail->Body    = "Hello,\n\nYour one-time password (OTP) is: {$otp}\n\nIt will expire in 5 minutes.\nIf you did not request this, please ignore.\n\nRegards,\n" . getenv('MAIL_FROM_NAME');

            $mail->send();
            echo json_encode(['status' => 'ok', 'message' => 'OTP sent']);
        } catch (Exception $e) {
            error_log('Mailer Error: ' . $mail->ErrorInfo);
            echo json_encode(['status' => 'error', 'message' => 'Failed to send OTP email']);
        }
        break;

    case 'verify_otp':
        $otpInput = trim($input['otp'] ?? '');
        $storedOtp = $_SESSION['change_password_otp'] ?? '';
        $expiresAt = $_SESSION['change_password_otp_expires'] ?? 0;

        if ($storedOtp === '' || time() > $expiresAt) {
            echo json_encode(['status' => 'error', 'message' => 'OTP expired']);
            exit;
        }
        if ($otpInput !== $storedOtp) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid OTP']);
            exit;
        }

        $_SESSION['change_password_verified'] = true;
        echo json_encode(['status' => 'ok', 'message' => 'OTP verified']);
        break;

    case 'change_password':
        if (empty($_SESSION['change_password_verified'])) {
            echo json_encode(['status' => 'error', 'message' => 'OTP not verified']);
            exit;
        }
        $new      = trim($input['new_password']     ?? '');
        $confirm  = trim($input['confirm_password'] ?? '');
        if ($new === '' || $new !== $confirm) {
            echo json_encode(['status' => 'error', 'message' => 'Passwords do not match']);
            exit;
        }

        // Validate current password
        $current = trim($input['current_password'] ?? '');
        $stmtCurr = $pdo->prepare('SELECT password FROM users WHERE id = :id');
        $stmtCurr->execute(['id' => $userId]);
        $storedHash = $stmtCurr->fetchColumn() ?: '';
        if ($current === '' || !password_verify($current, $storedHash)) {
            echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect']);
            exit;
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare('UPDATE users SET password = :pwd WHERE id = :id');
            $stmt->execute(['pwd' => $hash, 'id' => $userId]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update password']);
            exit;
        }

        // Clean up OTP data
        unset(
            $_SESSION['change_password_otp'],
            $_SESSION['change_password_otp_expires'],
            $_SESSION['change_password_verified']
        );

        echo json_encode(['status' => 'ok', 'message' => 'Password changed successfully']);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}
