<?php
// Resend OTP endpoint
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');
// Start session with same settings as login/verify
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('user_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../config/smtp_config.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

function otp_log(string $step, array $ctx = []): void {
    $line = date('c') . ' [resend_otp] ' . $step . ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES);
    @file_put_contents(__DIR__ . '/../logs/auth_login.log', $line . PHP_EOL, FILE_APPEND);
}

function is_debug_local(): bool {
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    return (bool)$debug || $isLocal;
}

$user_id = $_SESSION['pending_user_id'] ?? 0;
if (!$user_id) {
    http_response_code(400);
    otp_log('no_pending_session');
    $payload = ['success' => false, 'message' => 'No pending OTP session'];
    if (is_debug_local()) { $payload['details'] = 'missing_pending_user_id'; }
    echo json_encode($payload);
    exit;
}

// Rate limit configuration and session counters
$RESEND_INTERVAL_SEC = 60;   // 60 seconds between sends
$MAX_RESENDS         = 3;    // total resends allowed in a single login flow
$OTP_TTL_SECONDS     = 300;  // OTP validity (5 minutes)

if (!isset($_SESSION['login_resend_count'])) { $_SESSION['login_resend_count'] = 0; }
if (!isset($_SESSION['login_last_sent']))    { $_SESSION['login_last_sent'] = 0; }

try {
    // Create PDO connection via central Database class
    $db  = new Database();
    $pdo = $db->getConnection();
    
    // Determine current expiry to manage counters cleanly
    $now = time();
    $stmt = $pdo->prepare("SELECT otp_expires_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $expires_in = 0;
    if ($row && !empty($row['otp_expires_at'])) {
        $expires_in = max(0, strtotime($row['otp_expires_at']) - $now);
    }
    // If expired, reset resend counters to allow a fresh flow
    if ($expires_in <= 0) {
        $_SESSION['login_resend_count'] = 0;
        $_SESSION['login_last_sent']    = 0;
    }

    // Enforce interval between sends
    if (!empty($_SESSION['login_last_sent']) && ($now - (int)$_SESSION['login_last_sent']) < $RESEND_INTERVAL_SEC) {
        $resendIn = $RESEND_INTERVAL_SEC - ($now - (int)$_SESSION['login_last_sent']);
        otp_log('rate_limited', ['user_id' => $user_id, 'resend_in' => $resendIn]);
        http_response_code(429);
        echo json_encode([
            'success'            => false,
            'message'            => 'Please wait before requesting a new code.',
            'resend_in'          => $resendIn,
            'resends_remaining'  => max(0, $MAX_RESENDS - (int)$_SESSION['login_resend_count']),
            'expires_in'         => $expires_in
        ]);
        exit;
    }

    // Enforce max total resends
    if ((int)$_SESSION['login_resend_count'] >= $MAX_RESENDS) {
        otp_log('max_resends_reached', ['user_id' => $user_id]);
        http_response_code(429);
        echo json_encode([
            'success'            => false,
            'message'            => 'You have reached the maximum number of OTP resends.',
            'resend_in'          => 0,
            'resends_remaining'  => 0,
            'expires_in'         => $expires_in
        ]);
        exit;
    }

    // Generate new OTP and new expiry
    $otp     = random_int(100000, 999999);
    $expires = date('Y-m-d H:i:s', $now + $OTP_TTL_SECONDS);
    // Update user
    $stmt = $pdo->prepare("UPDATE users SET approval_otp = ?, otp_expires_at = ? WHERE id = ?");
    $stmt->execute([$otp, $expires, $user_id]);
    otp_log('otp_updated', ['user_id' => $user_id]);
    // Update counters
    $_SESSION['login_last_sent']   = $now;
    $_SESSION['login_resend_count'] = (int)$_SESSION['login_resend_count'] + 1;

    // Fetch user info (include middle_name for proper formatting)
    $stmt = $pdo->prepare("SELECT first_name, middle_name, last_name, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || empty($user['email'])) {
        http_response_code(422);
        otp_log('no_email', ['user_id' => $user_id]);
        $payload = ['success' => false, 'message' => 'No email on file'];
        if (is_debug_local()) { $payload['details'] = 'missing_email_address'; }
        echo json_encode($payload);
        exit;
    }
    // Format: Last, First Middle (middle optional, spacing cleaned)
    $first  = trim((string)($user['first_name'] ?? ''));
    $middle = trim((string)($user['middle_name'] ?? ''));
    $last   = trim((string)($user['last_name'] ?? ''));
    $right  = trim($first . ($middle !== '' ? ' ' . $middle : ''));
    if ($last !== '' && $right !== '') {
        $name = $last . ', ' . $right;
    } else {
        $name = trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last)));
    }

    // Guard autoload
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        otp_log('mail_autoload_missing', ['path' => $autoload]);
        // Still respond success to avoid exposing internals, but include details in debug
        $payload = [
            'success'            => true,
            'message'            => 'OTP resent',
            'resend_in'          => $RESEND_INTERVAL_SEC,
            'resends_remaining'  => max(0, $MAX_RESENDS - (int)$_SESSION['login_resend_count']),
            'expires_in'         => $OTP_TTL_SECONDS
        ];
        if (is_debug_local()) { $payload['details'] = 'vendor_autoload_missing'; }
        echo json_encode($payload);
        exit;
    }
    require_once $autoload;

    // Send email
    try {
        $config = require __DIR__ . '/../api/v1/config/email_config.php';
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $config['smtp']['host'];
        $mail->SMTPAuth   = (bool)($config['smtp']['auth'] ?? true);
        $mail->Username   = $config['smtp']['username'];
        $mail->Password   = $config['smtp']['password'];
        $mail->SMTPSecure = ($config['smtp']['encryption'] === 'none') ? '' : $config['smtp']['encryption'];
        $mail->Port       = (int)$config['smtp']['port'];
        error_log('[Email] Using SMTP user: ' . (strpos($config['smtp']['username'],'@')!==false ? (substr($config['smtp']['username'],0,2).str_repeat('*', max(strlen($config['smtp']['username'])-3,1)).substr($config['smtp']['username'],-1)) : $config['smtp']['username']));
        $from = $config['smtp']['from_email'] ?? 'noreply@cnahs.edu';
        $fromName = $config['smtp']['from_name'] ?? 'CNAHS Test Bank';
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            otp_log('mail_invalid_addresses', ['from' => $from, 'to' => $user['email']]);
            http_response_code(422);
            $payload = ['success' => false, 'message' => 'Email configuration invalid'];
            if (is_debug_local()) { $payload['details'] = 'invalid_from_or_to_address'; }
            echo json_encode($payload);
            exit;
        }
        $mail->setFrom($from, $fromName);
        $mail->addAddress($user['email'], $name);
        $mail->isHTML(true);
        // Branded subject and HTML body consistent with login OTP email
        $brandName    = $fromName ?: 'CNAHS TestBank';
        $supportEmail = getenv('SUPPORT_EMAIL') ?: $from;
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeOTP  = htmlspecialchars((string)$otp, ENT_QUOTES, 'UTF-8');

        $mail->Subject = '[Login Verification - Resend] ' . $brandName . ' code: ' . $safeOTP;
        $mail->Body = <<<HTML
<div style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color:#111; line-height:1.55;">
  <div style="display:inline-block;background:#065f46;color:#fff;font-weight:700;font-size:12px;letter-spacing:.3px;padding:4px 8px;border-radius:9999px;margin:0 0 10px;">Login Verification (Resend)</div>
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
HTML;
        $mail->AltBody = "[Login Verification - Resend]\n\nHello {$name},\n\nYour {$brandName} verification code is: {$otp}\nThis code expires in 5 minutes. Do not share it with anyone.\nIf you didn't request this, you can ignore this email.\n\n— {$brandName}";
        $mail->send();
        otp_log('mail_sent', ['user_id' => $user_id, 'to' => $user['email']]);
        echo json_encode([
            'success'            => true,
            'message'            => 'OTP resent',
            'resend_in'          => $RESEND_INTERVAL_SEC,
            'resends_remaining'  => max(0, $MAX_RESENDS - (int)$_SESSION['login_resend_count']),
            'expires_in'         => $OTP_TTL_SECONDS
        ]);
    } catch (\Throwable $e) {
        otp_log('mail_send_error', ['error' => $e->getMessage()]);
        http_response_code(500);
        $payload = [
            'success'            => false,
            'message'            => 'Failed to resend OTP',
            'resend_in'          => max(0, $RESEND_INTERVAL_SEC - (time() - (int)$_SESSION['login_last_sent'])),
            'resends_remaining'  => max(0, $MAX_RESENDS - (int)$_SESSION['login_resend_count'])
        ];
        if (is_debug_local()) { $payload['details'] = $e->getMessage(); }
        echo json_encode($payload);
    }
} catch (\Throwable $e) {
    otp_log('exception', ['error' => $e->getMessage()]);
    http_response_code(500);
    $payload = [
        'success'            => false,
        'message'            => 'Failed to resend OTP',
        'resend_in'          => max(0, $RESEND_INTERVAL_SEC - (time() - (int)$_SESSION['login_last_sent'])),
        'resends_remaining'  => max(0, $MAX_RESENDS - (int)$_SESSION['login_resend_count'])
    ];
    if (is_debug_local()) { $payload['details'] = $e->getMessage(); }
    echo json_encode($payload);
}
 
