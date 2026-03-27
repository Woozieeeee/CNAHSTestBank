<?php
// Endpoint: /auth/manual_verify.php
// Triggered when a user chooses "Verify your account" and submits their email.

require_once __DIR__ . '/../config/database.php';
// Use centralized email configuration
// require_once __DIR__ . '/../config/smtp_config.php';
use PHPMailer\PHPMailer\PHPMailer;

session_name('user_session');
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

function mv_log(string $step, array $ctx = []): void {
    $line = date('c') . ' [manual_verify] ' . $step . ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES);
    @file_put_contents(__DIR__ . '/../logs/auth_login.log', $line . PHP_EOL, FILE_APPEND);
}

function is_debug_local(): bool
{
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    return (bool)$debug || $isLocal;
}

function sendOtpMail(string $to, string $name, string $otp): bool
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        mv_log('mail_autoload_missing', ['path' => $autoload]);
        return false;
    }
    require_once $autoload;

    try {
        $config = require __DIR__ . '/../api/v1/config/email_config.php';
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $config['smtp']['host'];
        $mail->Port       = (int)$config['smtp']['port'];
        $mail->SMTPAuth   = (bool)($config['smtp']['auth'] ?? true);
        $mail->Username   = $config['smtp']['username'];
        $mail->Password   = $config['smtp']['password'];
        $mail->SMTPSecure = ($config['smtp']['encryption'] === 'none') ? '' : $config['smtp']['encryption'];
        $mail->CharSet    = 'UTF-8';
        $mail->Encoding   = 'quoted-printable';
        error_log('[Email] Using SMTP user: ' . (strpos($config['smtp']['username'],'@')!==false ? (substr($config['smtp']['username'],0,2).str_repeat('*', max(strlen($config['smtp']['username'])-3,1)).substr($config['smtp']['username'],-1)) : $config['smtp']['username']));
        $from     = $config['smtp']['from_email'] ?? 'noreply@cnahs.edu';
        $fromName = $config['smtp']['from_name'] ?? 'CNAHS Test Bank';
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            mv_log('mail_invalid_addresses', ['to' => $to, 'from' => $from]);
            return false;
        }
        $mail->setFrom($from, $fromName);
        $mail->addAddress($to, $name);
        $mail->isHTML(true);

        $brandName    = $fromName ?: 'CNAHS Test Bank';
        $supportEmail = $from;
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeOTP  = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

        $mail->Subject = '[Account Verification] ' . $brandName . ' code: ' . $safeOTP;
        $mail->Body = <<<HTML
<!doctype html><html><head><meta charset="UTF-8"></head><body>
<div style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color:#111; line-height:1.55;">
  <div style="display:inline-block;background:#065f46;color:#fff;font-weight:700;font-size:12px;letter-spacing:.3px;padding:4px 8px;border-radius:9999px;margin:0 0 10px;">Account Verification</div>
  <p style="margin:0 0 12px;">Hello {$safeName},</p>
  <p style="margin:0 0 16px;">Use the verification code below to continue signing in to <strong>{$brandName}</strong>. This code expires in <strong>5 minutes</strong>.</p>
  <div style="margin:18px 0;">
    <div style="display:inline-block; padding:14px 18px; border:1px solid #e5e7eb; border-radius:8px; background:#f9fafb; font-size:24px; letter-spacing:3px; font-weight:700;">
      {$safeOTP}
    </div>
  </div>
  <p style="margin:0 0 12px; color:#374151;">For your security, <strong>do not share</strong> this code with anyone.</p>
  <p style="margin:0 0 16px; color:#374151;">If you didn’t request this code, you can safely ignore this email. If you're concerned, contact us at <a href="mailto:{$supportEmail}">{$supportEmail}</a>.</p>
  <hr style="border:none; border-top:1px solid #e5e7eb; margin:16px 0;"/>
  <p style="margin:0; color:#6b7280; font-size:12px;">Sent by {$brandName}</p>
</div>
</body></html>
HTML;
        $mail->AltBody = "[Account Verification]\n\nHello {$name},\n\nYour {$brandName} verification code is: {$otp}\nThis code expires in 5 minutes. Do not share it with anyone.\nIf you didn't request this, you can ignore this email.\n\n— {$brandName}";

        $mail->send();
        return true;
    } catch (\Throwable $e) {
        mv_log('mail_send_error', ['error' => $e->getMessage()]);
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$email   = isset($payload['email']) ? trim($payload['email']) : '';

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

try {
    $pdo = (new Database())->getConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'We could not find an account with that email.']);
        return;
    }

    $status = strtolower($user['status'] ?? '');
    if (!in_array($status, ['pending', 'active'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This account is not eligible for manual verification yet.']);
        return;
    }

    $otpValue   = $user['approval_otp'] ?? null;
    $otpExpires = $user['otp_expires_at'] ?? null;
    $otpMissing = empty($otpValue);
    $otpExpired = $otpExpires === null || strtotime($otpExpires) < time();

    if ($status === 'active' && ($otpMissing || $otpExpired)) {
        echo json_encode([
            'success'           => true,
            'already_verified'  => true,
            'message'           => 'This account is already verified. You can sign in normally.',
            'resend_in'         => 0,
            'expires_in'        => 0,
            'resends_remaining' => 0
        ]);
        return;
    }

    $otp     = random_int(100000, 999999);
    $expires = date('Y-m-d H:i:s', time() + 5 * 60);

    $update = $pdo->prepare('UPDATE users SET approval_otp = ?, otp_expires_at = ? WHERE id = ?');
    $update->execute([$otp, $expires, $user['id']]);
    mv_log('otp_generated', ['user_id' => $user['id'], 'expires_at' => $expires, 'via' => 'manual_verify']);

    $first  = trim((string)($user['first_name'] ?? ''));
    $middle = trim((string)($user['middle_name'] ?? ''));
    $last   = trim((string)($user['last_name'] ?? ''));
    
    $name = trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last)));

    $mailSent = sendOtpMail($user['email'], $name ?: ($user['username'] ?? 'User'), (string)$otp);

    if (!$mailSent) {
        mv_log('mail_failed', ['user_id' => $user['id'], 'email' => $user['email']]);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'We could not send the verification code. Please try again later.']);
        return;
    }

    $_SESSION['pending_user_id']    = $user['id'];
    $_SESSION['login_last_sent']    = time();
    $_SESSION['login_resend_count'] = 0;

    echo json_encode([
        'success'           => true,
        'message'           => 'Verification code sent! Please check your inbox.',
        'resend_in'         => 60,
        'expires_in'        => 300,
        'resends_remaining' => 3
    ]);
} catch (Throwable $e) {
    mv_log('exception', ['error' => $e->getMessage(), 'email' => $email]);
    http_response_code(500);
    $payload = ['success' => false, 'message' => 'A database error occurred. Please try again.'];
    if (is_debug_local()) {
        $payload['details'] = $e->getMessage();
    }
    echo json_encode($payload);
}
