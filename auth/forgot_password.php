<?php
require_once __DIR__ . '/common_functions.php';
require_once __DIR__ . '/../config/smtp_config.php';

// Defer PHPMailer autoload until needed to avoid fatal errors if vendor is missing
// We'll include it inside the send_otp case.

// Start session for OTP flows
session_name('auth_session');
session_start();

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

// Security and rate limiting parameters
$OTP_TTL_SECONDS     = 300;  // 5 minutes
$RESEND_INTERVAL_SEC = 60;   // wait 60s between sends
$MAX_RESENDS         = 3;    // total sends per flow (including the first)
$MAX_VERIFY_ATTEMPTS = 5;    // allowed wrong attempts before lockout
$LOCKOUT_SECONDS     = 600;  // 10 minutes lockout after abuse

// Lookup user by email (any role). If email provided but not found, return 404.
if (!empty($input['email'])) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT role, id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$input['email']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        jsonResponse(['status' => 'error', 'message' => 'Email not found.'], 404);
    }
    $_SESSION['forgot_user_id'] = $user['id'];
}

switch ($action) {
    case 'check_email':
        // Validate that the email exists (any role)
        $email = trim($input['email'] ?? '');
        if (!$email) {
            jsonResponse(['status' => 'error', 'message' => 'Email is required.'], 400);
        }
        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT id, role FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            jsonResponse(['status' => 'error', 'message' => 'Email not found.', 'allowed' => false], 404);
        }
        $role = strtolower($user['role'] ?? '');
        jsonResponse(['status' => 'ok', 'message' => 'Email is eligible for reset.', 'allowed' => true, 'role' => $role]);

    case 'send_otp':
        // Abuse protection: check lockout
        $now = time();
        // If a previous OTP has expired, reset flow-limited counters (preserve lockout)
        if (!empty($_SESSION['forgot_otp_expires_at']) && $now > (int)$_SESSION['forgot_otp_expires_at']) {
            unset(
                $_SESSION['forgot_otp'],
                $_SESSION['forgot_otp_expires_at'],
                $_SESSION['forgot_last_sent'],
                $_SESSION['forgot_resend_count'],
                $_SESSION['forgot_attempts']
            );
            // Also clear any existing lockout once the OTP has expired, so user can start fresh
            unset($_SESSION['forgot_lock_until']);
            $_SESSION['forgot_verified'] = false;
        }
        if (!empty($_SESSION['forgot_lock_until']) && $now < (int)$_SESSION['forgot_lock_until']) {
            $lockedFor = (int)$_SESSION['forgot_lock_until'] - $now;
            jsonResponse(['status' => 'error', 'message' => 'Too many requests. Please wait before trying again.', 'locked_for' => $lockedFor], 429);
        }

        // Enforce minimum interval between sends
        if (!empty($_SESSION['forgot_last_sent']) && ($now - (int)$_SESSION['forgot_last_sent']) < $RESEND_INTERVAL_SEC) {
            $resendIn = $RESEND_INTERVAL_SEC - ($now - (int)$_SESSION['forgot_last_sent']);
            jsonResponse(['status' => 'error', 'message' => 'Please wait before requesting a new code.', 'resend_in' => $resendIn], 429);
        }

        // Enforce max total resends per flow
        $resendCount = (int)($_SESSION['forgot_resend_count'] ?? 0);
        if ($resendCount >= $MAX_RESENDS) {
            // Lock out for a period to prevent abuse
            $_SESSION['forgot_lock_until'] = $now + $LOCKOUT_SECONDS;
            jsonResponse(['status' => 'error', 'message' => 'OTP request limit reached. Try again later.', 'locked_for' => $LOCKOUT_SECONDS], 429);
        }

        // generate 6-digit OTP
        $otp = random_int(100000, 999999);
        $_SESSION['forgot_otp'] = $otp;
        $_SESSION['forgot_verified'] = false;
        $_SESSION['forgot_otp_expires_at'] = $now + $OTP_TTL_SECONDS;
        $_SESSION['forgot_last_sent'] = $now;
        $_SESSION['forgot_attempts'] = 0; // reset attempts on new code
        $_SESSION['forgot_resend_count'] = $resendCount + 1;

        // Prepare recipient info (name formatting: Last, First Middle)
        $emailTo = trim((string)($input['email'] ?? ''));
        if ($emailTo === '' && !empty($_SESSION['forgot_user_id'])) {
            try {
                $pdo = getPDO();
                $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$_SESSION['forgot_user_id']]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['email'])) {
                    $emailTo = trim((string)$row['email']);
                }
            } catch (\Throwable $e) {
                error_log('forgot_password email fallback lookup failed: ' . $e->getMessage());
            }
        }
        if ($emailTo === '' || !filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['status' => 'error', 'message' => 'A valid email is required to send the verification code.'], 400);
        }
        $first = $middle = $last = '';
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("SELECT first_name, middle_name, last_name FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$emailTo]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $first  = trim((string)($row['first_name'] ?? ''));
                $middle = trim((string)($row['middle_name'] ?? ''));
                $last   = trim((string)($row['last_name'] ?? ''));
            }
        } catch (\Throwable $e) {
            error_log('forgot_password name lookup failed: ' . $e->getMessage());
        }
        $right = trim($first . ($middle !== '' ? ' ' . $middle : ''));
        $displayName = trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last)));
        if ($displayName === '') { $displayName = $emailTo; }

        // send email via PHPMailer (match login OTP template)
        try {
            // Load PHPMailer classes
            $autoload = __DIR__ . '/../vendor/autoload.php';
            if (!file_exists($autoload)) {
                $msg = 'Email service not configured (missing vendor/autoload.php).';
                if (getenv('APP_DEBUG')) { $msg .= ' Please run composer install.'; }
                jsonResponse(['status' => 'error', 'message' => $msg], 500);
            }
            require_once $autoload;
            
            // Import namespaces after autoload
            \PHPMailer\PHPMailer\PHPMailer::class; // touch to ensure class exists
            
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            // SMTP config from smtp_config.php
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = getenv('SMTP_USERNAME');
            $mail->Password   = getenv('SMTP_PASSWORD');
            $mail->SMTPSecure = getenv('SMTP_SECURE') ?: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = intval(getenv('SMTP_PORT') ?: 587);
            $mail->SMTPAutoTLS = true;
            $mail->CharSet = 'UTF-8';
            // Debug SMTP if APP_DEBUG is enabled
            if (getenv('APP_DEBUG')) {
                $mail->SMTPDebug = 2; // show client and server messages
                $mail->Debugoutput = function($str, $level) {
                    error_log('[PHPMailer] ' . trim($str));
                };
            }

            // Force From address to match authenticated account for Gmail
            $from     = getenv('MAIL_FROM_EMAIL') ?: getenv('SMTP_USERNAME');
            $fromName = getenv('MAIL_FROM_NAME') ?: 'CNAHS TestBank';
            $supportEmail = getenv('SUPPORT_EMAIL') ?: $from;
            $mail->setFrom($from, $fromName, true);
            $mail->addAddress($emailTo, $displayName);
            $mail->isHTML(true);
            // Build subject/body identical to login OTP template
            $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
            $safeOTP  = htmlspecialchars((string)$otp, ENT_QUOTES, 'UTF-8');
            // Subject prefix changes for resends
            $isResend = ((int)($_SESSION['forgot_resend_count'] ?? 0)) > 1;
            $prefix = $isResend ? '[Password Reset - Resend]' : '[Password Reset]';
            $mail->Subject = $prefix . ' ' . $fromName . ' code: ' . $safeOTP;
            $mail->Body = <<<HTML
<div style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color:#111; line-height:1.55;">
  <div style="display:inline-block;background:#065f46;color:#fff;font-weight:700;font-size:12px;letter-spacing:.3px;padding:4px 8px;border-radius:9999px;margin:0 0 10px;">Password Reset</div>
  <p style="margin:0 0 12px;">Hello {$safeName},</p>
  <p style="margin:0 0 16px;">Use the verification code below to continue resetting your password in <strong>{$fromName}</strong>. This code expires in <strong>5 minutes</strong>.</p>
  <div style="margin:18px 0;">
    <div style="display:inline-block; padding:14px 18px; border:1px solid #e5e7eb; border-radius:8px; background:#f9fafb; font-size:24px; letter-spacing:3px; font-weight:700;">
      {$safeOTP}
    </div>
  </div>
  <p style="margin:0 0 12px; color:#374151;">For your security, <strong>do not share</strong> this code with anyone.</p>
  <p style="margin:0 0 16px; color:#374151;">If you didn’t request this code, you can safely ignore this email. If you're concerned, contact us at <a href="mailto:{$supportEmail}">{$supportEmail}</a>.</p>
  <hr style="border:none; border-top:1px solid #e5e7eb; margin:16px 0;"/>
  <p style="margin:0; color:#6b7280; font-size:12px;">Sent by {$fromName}</p>
</div>
HTML;
            $mail->AltBody = "{$prefix}\n\nHello {$displayName},\n\nYour {$fromName} verification code is: {$otp}\nThis code expires in 5 minutes. Do not share it with anyone.\nIf you didn't request this, you can ignore this email.\n\n— {$fromName}";
            $mail->send();

            $resendsRemaining = max(0, $MAX_RESENDS - (int)$_SESSION['forgot_resend_count']);
            jsonResponse([
                'status' => 'ok',
                'message' => 'We\'ve sent a one-time verification code to your email.',
                'expires_in' => $OTP_TTL_SECONDS,
                'resend_in' => $RESEND_INTERVAL_SEC,
                'resends_remaining' => $resendsRemaining
            ]);
        } catch (\Throwable $e) {
            error_log('forgot_password mail_send_error: ' . $e->getMessage());
            if (isset($mail) && property_exists($mail, 'ErrorInfo') && !empty($mail->ErrorInfo)) {
                error_log('PHPMailer ErrorInfo: ' . $mail->ErrorInfo);
            }
            // In development, allow OTP flow to proceed even if email fails
            if (getenv('APP_DEBUG')) {
                $debugMsg = 'Failed to send OTP. ' . $e->getMessage();
                if (isset($mail) && property_exists($mail, 'ErrorInfo') && !empty($mail->ErrorInfo)) {
                    $debugMsg .= ' PHPMailer: ' . $mail->ErrorInfo;
                }
                $resendsRemaining = max(0, $MAX_RESENDS - (int)$_SESSION['forgot_resend_count']);
                jsonResponse([
                    'status' => 'ok',
                    'message' => 'OTP generated (development mode). Email delivery failed while APP_DEBUG is enabled.',
                    'debug_otp' => $otp,
                    'debug_error' => $debugMsg,
                    'expires_in' => $OTP_TTL_SECONDS,
                    'resend_in' => $RESEND_INTERVAL_SEC,
                    'resends_remaining' => $resendsRemaining
                ]);
            }
            $msg = 'Failed to send OTP.';
            jsonResponse(['status' => 'error', 'message' => $msg], 500);
        }

    case 'verify_otp':
        $otpInput = trim((string)($input['otp'] ?? ''));
        $now = time();
        // Pre-checks
        // If already verified, block re-use (one-time use)
        if (!empty($_SESSION['forgot_verified']) && empty($_SESSION['forgot_otp'])) {
            jsonResponse(['status' => 'error', 'message' => 'This code has already been used. Please proceed to set a new password, or request a new code if needed.', 'already_verified' => true], 400);
        }
        if (empty($_SESSION['forgot_otp']) || empty($_SESSION['forgot_otp_expires_at'])) {
            jsonResponse(['status' => 'error', 'message' => 'No active code was found. Please request a new verification code.'], 400);
        }
        if (!empty($_SESSION['forgot_lock_until']) && $now < (int)$_SESSION['forgot_lock_until']) {
            $lockedFor = (int)$_SESSION['forgot_lock_until'] - $now;
            jsonResponse(['status' => 'error', 'message' => 'Too many attempts. Please wait before trying again.', 'locked_for' => $lockedFor], 429);
        }
        if ($now > (int)$_SESSION['forgot_otp_expires_at']) {
            // Expired code
            unset($_SESSION['forgot_otp']);
            unset($_SESSION['forgot_otp_expires_at']);
            // Reset flow counters to allow a fresh send after expiry
            unset($_SESSION['forgot_last_sent'], $_SESSION['forgot_resend_count']);
            $_SESSION['forgot_attempts'] = 0;
            unset($_SESSION['forgot_lock_until']);
            $_SESSION['forgot_verified'] = false;
            jsonResponse(['status' => 'error', 'message' => 'Your verification code has expired. Please request a new code.', 'expired' => true], 400);
        }

        // Compare
        if (!preg_match('/^\d{6}$/', $otpInput)) {
            jsonResponse(['status' => 'error', 'message' => 'Please enter the 6-digit verification code.'], 400);
        }
        if ((string)$_SESSION['forgot_otp'] === $otpInput) {
            $_SESSION['forgot_verified'] = true;
            // Consume OTP immediately (one-time use)
            unset($_SESSION['forgot_otp'], $_SESSION['forgot_otp_expires_at']);
            $_SESSION['forgot_attempts'] = 0; // Clear attempts on success
            $_SESSION['forgot_otp_consumed_at'] = time();
            jsonResponse(['status' => 'ok', 'message' => 'Verification successful. Your code has been securely validated.']);
        }
        // Wrong code -> increment attempts
        $attempts = (int)($_SESSION['forgot_attempts'] ?? 0) + 1;
        $_SESSION['forgot_attempts'] = $attempts;
        $remaining = max(0, $MAX_VERIFY_ATTEMPTS - $attempts);
        if ($attempts >= $MAX_VERIFY_ATTEMPTS) {
            $_SESSION['forgot_lock_until'] = $now + $LOCKOUT_SECONDS;
            // Invalidate current OTP on lock
            unset($_SESSION['forgot_otp'], $_SESSION['forgot_otp_expires_at']);
            jsonResponse(['status' => 'error', 'message' => 'You have entered an incorrect code too many times. Please try again later.', 'locked_for' => $LOCKOUT_SECONDS], 429);
        }
        jsonResponse(['status' => 'error', 'message' => 'The code you entered is incorrect.', 'attempts_remaining' => $remaining], 400);

    case 'reset_password':
        if (empty($_SESSION['forgot_verified']) || empty($_SESSION['forgot_user_id'])) {
            jsonResponse(['status' => 'error', 'message' => 'OTP not verified or session expired.'], 403);
        }
        $new = $input['new_password'] ?? '';
        $confirm = $input['confirm_password'] ?? '';
        if (!$new || $new !== $confirm) {
            jsonResponse(['status' => 'error', 'message' => 'Passwords do not match.'], 400);
        }
        $hash = password_hash($new, PASSWORD_BCRYPT);
        $stmt = getPDO()->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $_SESSION['forgot_user_id']]);
        // clear forgot session
        unset($_SESSION['forgot_otp'], $_SESSION['forgot_verified'], $_SESSION['forgot_user_id'], $_SESSION['forgot_otp_expires_at'], $_SESSION['forgot_last_sent'], $_SESSION['forgot_attempts'], $_SESSION['forgot_resend_count'], $_SESSION['forgot_lock_until']);
        jsonResponse(['status' => 'ok', 'message' => 'Your password has been reset successfully.']);

    case 'restart_flow':
        // Invalidate any in-flight OTP immediately on page reload to prevent reuse
        // Preserve resend_count/last_sent/lock_until to avoid rate-limit bypass via reload
        unset(
            $_SESSION['forgot_otp'],
            $_SESSION['forgot_otp_expires_at'],
            $_SESSION['forgot_attempts'],
            $_SESSION['forgot_verified'],
            $_SESSION['forgot_otp_consumed_at']
        );
        // Optionally reset limits as requested (use with caution)
        $resetLimits = !empty($input['reset_limits']);
        if ($resetLimits) {
            unset(
                $_SESSION['forgot_last_sent'],
                $_SESSION['forgot_resend_count'],
                $_SESSION['forgot_lock_until']
            );
        }
        jsonResponse(['status' => 'ok', 'message' => 'OTP invalidated.', 'limits_reset' => (bool)$resetLimits]);

    default:
        jsonResponse(['status' => 'error', 'message' => 'Invalid action.'], 400);
}
