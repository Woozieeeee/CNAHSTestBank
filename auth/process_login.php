<?php
// First step: ID + password  → send OTP

require_once __DIR__.'/../config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/*
 * Reverted connection closing optimization.
 */
// function send_json_and_continue(array $data): void { ... }

/* --- session cookie valid under /NewFolder --- */
session_name('user_session');
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json');
ini_set('display_errors',0);
error_reporting(E_ALL);
set_time_limit(120); // Allow enough time for SMTP, but rely on PHPMailer timeout


// simple structured logger for login
function login_log(string $step, array $ctx = []): void {
    $line = date('c') . ' [process_login] ' . $step . ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES);
    @file_put_contents(__DIR__ . '/../logs/auth_login.log', $line . PHP_EOL, FILE_APPEND);
}

// Enforce student ID format only (NN-NNNNN). Faculty/admin must use username login.
// Removed early check

function is_debug_local(): bool {
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    return (bool)$debug || $isLocal;
}

function sendOtpMailSafe(string $to, string $name, string $otp): bool {
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        login_log('mail_autoload_missing', ['path' => $autoload]);
        return false;
    }
    require_once $autoload;
    try {
        $config = require __DIR__ . '/../api/v1/config/email_config.php';
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Timeout    = 15; // Timeout in seconds
        $mail->Timelimit  = 15; // Timelimit in seconds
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
            login_log('mail_invalid_addresses', ['to' => $to, 'from' => $from]);
            return false;
        }
        $mail->setFrom($from, $fromName);
        $mail->addAddress($to, $name);
        $mail->isHTML(true);

        // Build a clearer, branded OTP email
        $brandName    = $fromName ?: 'CNAHS Test Bank';
        // Load organization + contact email from system settings
        $orgName = 'Your Institute';
        $contactEmail = 'admin@example.com';
        try {
            $pdoTmp = (new Database())->getConnection();
            $st = $pdoTmp->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('organization_name','contact_email')");
            $kv = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            if (!empty($kv['organization_name'])) { $orgName = trim((string)$kv['organization_name']); }
            if (!empty($kv['contact_email'])) { $contactEmail = trim((string)$kv['contact_email']); }
        } catch (\Throwable $e) { /* defaults */ }
        // Fallback to SMTP from email if no valid contact_email saved yet
        if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) { $contactEmail = $from; }
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeOTP  = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $safeOrg  = htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8');
        $safeContact = htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8');

        $mail->Subject = '[Login Verification] ' . $brandName . ' code: ' . $safeOTP;
        $mail->Body = <<<HTML
<!doctype html><html><head><meta charset="UTF-8"></head><body>
<div style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color:#111; line-height:1.55;">
  <div style="display:inline-block;background:#065f46;color:#fff;font-weight:700;font-size:12px;letter-spacing:.3px;padding:4px 8px;border-radius:9999px;margin:0 0 10px;">Login Verification</div>
  <p style="margin:0 0 12px;">Hello {$safeName},</p>
  <p style="margin:0 0 16px;">Use the verification code below to continue signing in to <strong>{$brandName}</strong>. This code expires in <strong>5 minutes</strong>.</p>
  <div style="margin:18px 0;">
    <div style="display:inline-block; padding:14px 18px; border:1px solid #e5e7eb; border-radius:8px; background:#f9fafb; font-size:24px; letter-spacing:3px; font-weight:700;">
      {$safeOTP}
    </div>
  </div>
  <p style="margin:0 0 12px; color:#374151;">For your security, <strong>do not share</strong> this code with anyone.</p>
  <p style="margin:0 0 12px; color:#374151;">Organization: <strong>{$safeOrg}</strong> · Contact: <a href="mailto:{$safeContact}">{$safeContact}</a></p>
  <p style="margin:0 0 16px; color:#374151;">If you didn’t request this code, you can safely ignore this email.</p>
  <hr style="border:none; border-top:1px solid #e5e7eb; margin:16px 0;"/>
  <p style="margin:0; color:#6b7280; font-size:12px;">Sent by {$brandName}</p>
</div>
</body></html>
HTML;
        $mail->AltBody = "[Login Verification]\n\nHello {$name},\n\nYour {$brandName} verification code is: {$otp}\nThis code expires in 5 minutes. Do not share it with anyone.\nIf you didn't request this, you can ignore this email.\n\n— {$brandName}";
        $mail->send();
        return true;
    } catch (\Throwable $e) {
        login_log('mail_send_error', ['error' => $e->getMessage()]);
        return false;
    }
}

/* --- guard method --- */
if ($_SERVER['REQUEST_METHOD']!=='POST') {
    http_response_code(405);
    $msg = 'Method not allowed';
    login_log('bad_method', ['method' => $_SERVER['REQUEST_METHOD'] ?? '']);
    echo json_encode(['success'=>false,'message'=>$msg]);
    exit;
}

/* --- read input --- */
$in  = json_decode(file_get_contents('php://input'),true) ?: $_POST;
$id  = trim($in['id_number'] ?? '');
$pwd = $in['password']      ?? '';

if ($id===''||$pwd==='') {
    http_response_code(400);
    $msg = 'ID number and password required';
    login_log('validation_failed', ['id_number_empty' => $id==='', 'pwd_empty' => $pwd==='']);
    echo json_encode(['success'=>false,'message'=>$msg]);
    exit;
}

// Enforce student ID format only (NN-NNNNN). Faculty/admin must use username login.
if (!preg_match('/^\d{2}-\d{5}$/', $id)) {
    http_response_code(400);
    $msg = 'Invalid ID format. Use Student ID (xx-xxxxx) or sign in with username.';
    login_log('invalid_id_format', ['id_number' => $id]);
    echo json_encode(['success'=>false,'message'=>$msg]);
    exit;
}

try {
    $pdo = (new Database())->getConnection();
    $st  = $pdo->prepare("SELECT * FROM users WHERE id_number=? LIMIT 1");
    $st->execute([$id]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    $reason = null;
    if (!$u) { $reason = 'not_found'; }
    elseif (!in_array(strtolower($u['status'] ?? ''), ['active','pending'], true)) { $reason = 'status_'.$u['status']; }
    elseif (strtolower($u['role'])!=='student') { $reason = 'role_not_student'; }
    elseif (!password_verify($pwd,$u['password'])) { $reason = 'bad_password'; }
    if ($reason !== null) {
        http_response_code($reason==='role_not_student' ? 403 : 401);
        login_log('invalid_credentials', ['id_number' => $id, 'reason' => $reason]);
        $payload = ['success'=>false,'message'=>$reason==='role_not_student' ? 'ID-based login is for students only. Please sign in with your username.' : 'Incorrect ID number or password'];
        if (is_debug_local()) { $payload['details'] = $reason; }
        echo json_encode($payload);
        exit;
    }

    // If account is not yet approved, send a gentle notice email and deny login
    $statusLower = strtolower((string)($u['status'] ?? ''));
    if ($statusLower === 'pending') {
        // Compose time-based greeting
        $hour = (int)date('G');
        $greet = ($hour < 12) ? 'Good morning,' : (($hour < 18) ? 'Good afternoon,' : 'Good evening,');
        // Determine recipient name
        $first  = trim((string)($u['first_name'] ?? ''));
        $middle = trim((string)($u['middle_name'] ?? ''));
        $last   = trim((string)($u['last_name'] ?? ''));
        $right  = trim($first . ($middle !== '' ? ' ' . $middle : ''));
        if ($last !== '' && $right !== '') { $name = $last . ', ' . $right; }
        else { $name = trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last))) ?: ($u['username'] ?? 'User'); }

        // Send a simple "Pending approval" email (no action links)
        (function($toEmail, $toName, $greetText){
            $autoload = __DIR__ . '/../vendor/autoload.php';
            if (!file_exists($autoload)) { login_log('mail_autoload_missing', ['path' => $autoload]); return; }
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
                $fromEmail = $config['smtp']['from_email'] ?? 'noreply@cnahs.edu';
                $fromName  = $config['smtp']['from_name'] ?? 'CNAHS TestBank';
                if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) { return; }
                $mail->setFrom($fromEmail, $fromName);
                $mail->addAddress($toEmail, $toName);
                $mail->isHTML(true);
                $mail->Subject = 'Pending approval — CNAHS TestBank';
                $safeGreet = htmlspecialchars($greetText, ENT_QUOTES, 'UTF-8');
                // Load organization/contact for footer
                $orgName = 'Your Institute';
                $contactEmail = 'admin@example.com';
                try {
                    $pdoTmp = (new Database())->getConnection();
                    $st = $pdoTmp->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('organization_name','contact_email')");
                    $kv = $st->fetchAll(PDO::FETCH_KEY_PAIR);
                    if (!empty($kv['organization_name'])) { $orgName = trim((string)$kv['organization_name']); }
                    if (!empty($kv['contact_email'])) { $contactEmail = trim((string)$kv['contact_email']); }
                } catch (\Throwable $e) {}
                if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) { $contactEmail = $fromEmail; }
                $safeOrg = htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8');
                $safeContact = htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8');
                $body = "<!doctype html><html><body style=\"font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#0f0f0f;color:#ffffff;padding:24px\"><div style=\"max-width:560px;margin:auto\"><p style=\"font-size:18px;font-weight:600\">{$safeGreet}</p><p>We’re sorry for the inconvenience. We will notify you as soon as an administrator approves and verifies your login credentials.</p><p>Thank you.</p><p style=\"margin:12px 0;color:#9ca3af\">Organization: <strong>{$safeOrg}</strong> · Contact: <a style=\"color:#93c5fd\" href=\"mailto:{$safeContact}\">{$safeContact}</a></p></div></body></html>";
                $mail->Body = $body;
                $mail->AltBody = $greetText . "\n\nWe’re sorry for the inconvenience. We will notify you as soon as an administrator approves and verifies your login credentials.\n\nThank you.\n\nOrganization: {$orgName}\nContact: {$contactEmail}";
                $mail->send();
            } catch (\Throwable $e) { /* ignore */ }
        })($to, $name, $greet);

        // Send response after mail
        echo json_encode(['success'=>false,'message'=>'Awaiting admin approval. We will notify you once approved.','pending'=>true]);
        exit;
    }

    /* --- generate OTP & save to DB --- */
    $otp     = random_int(100000,999999);
    $expires = date('Y-m-d H:i:s', time() + 5*60); // avoid DB/PHP timezone mismatch (5 minutes)
    $pdo->prepare(
      "UPDATE users SET approval_otp=?, otp_expires_at=? WHERE id=?"
    )->execute([$otp, $expires, $u['id']]);
    login_log('otp_generated', ['user_id' => $u['id'], 'expires_at' => $expires, 'server_time' => date('c')]);

    /* --- stash user id for second step and initialize resend counters --- */
    $_SESSION['pending_user_id']   = $u['id'];
    $_SESSION['login_last_sent']   = time();
    $_SESSION['login_resend_count'] = 0; // counts resends only (initial send not counted)

    /* --- mail it (standard blocking flow) --- */
    $to   = filter_var($u['email'],FILTER_VALIDATE_EMAIL) ?: '';
    // Format: Last, First Middle (middle optional, spacing cleaned)
    $first  = trim((string)($u['first_name'] ?? ''));
    $middle = trim((string)($u['middle_name'] ?? ''));
    $last   = trim((string)($u['last_name'] ?? ''));
    $right  = trim($first . ($middle !== '' ? ' ' . $middle : ''));
    if ($last !== '' && $right !== '') {
        $name = $last . ', ' . $right;
    } else {
        $name = trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last)));
    }
    $sent = ($to !== '') ? sendOtpMailSafe($to, $name, (string)$otp) : false;
    login_log('otp_mail', ['to' => $to, 'sent' => $sent]);

    /* --- Send response after mail is sent --- */
    echo json_encode([
        'success'            => true,
        'otpRequired'       => true,
        'message'            => 'OTP sent',
        'resend_in'          => 60,
        'expires_in'         => 300,
        'resends_remaining'  => 3
    ]);

} catch (Throwable $e) {
    login_log('exception', ['error' => $e->getMessage()]);
    http_response_code(500);
    $payload = ['success'=>false,'message'=>'Server error'];
    if (is_debug_local()) { $payload['details'] = $e->getMessage(); }
    echo json_encode($payload);
}
