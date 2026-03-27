<?php
// Suppress error display for JSON output purity
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/../notifications/Notifier.php';
// PHPMailer + SMTP config (reuse login flow pattern)
require_once __DIR__ . '/../config/smtp_config.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get form data (server will generate password)
$id_number = strtoupper(trim($_POST['id_number'] ?? ''));
$email     = trim($_POST['email'] ?? '');
$first_name = trim($_POST['first_name'] ?? '');
$middle_name = trim($_POST['middle_name'] ?? '');
$last_name   = trim($_POST['last_name'] ?? '');

// Determine user type by ID pattern or fallback to posted value
$id_upper = strtoupper($id_number);
if (preg_match('/^F-\d{2}-\d{5}$/', $id_upper)) {
    $user_type = 'faculty';
} elseif (preg_match('/^\d{2}-\d{5}$/', $id_upper)) {
    $user_type = 'student';
} else {
    $allowedTypes = ['student','faculty'];
    $user_type = in_array($_POST['user_type'] ?? '', $allowedTypes) ? $_POST['user_type'] : 'student';
}
// Normalize ID number
$id_number = $id_upper;

// Enforce policy: faculty accounts are admin-provisioned only
if ($user_type === 'faculty') {
    echo json_encode(['success' => false, 'error' => 'Faculty accounts are created by administrators. Please contact your administrator.']);
    exit;
}

// Validate inputs (password not required here)
if (empty($id_number) || empty($email) || empty($first_name) || empty($last_name)) {
    echo json_encode(['success' => false, 'error' => 'ID number, email, and full name are required']);
    exit;
}

// Validate ID format based on type
if ($user_type === 'student') {
    if (!preg_match('/^\d{2}-\d{5}$/', $id_number)) {
        echo json_encode(['success' => false, 'error' => 'Invalid student ID format. Use format: 22-12345']);
        exit;
    }
} elseif ($user_type === 'faculty') {
    // Expect format F-YY-##### (e.g. F-23-10001)
    if (!preg_match('/^F-\d{2}-\d{5}$/', $id_number)) {
        echo json_encode(['success' => false, 'error' => 'Invalid faculty ID format. Use format: F-YY-12345']);
        exit;
    }
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Please enter a valid email address']);
    exit;
}

// Helper: generate strong random password
function generateStrongPassword(int $length = 12): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()_-+=';
    $max = strlen($chars) - 1;
    $pwd = '';
    for ($i=0; $i<$length; $i++) {
        $pwd .= $chars[random_int(0, $max)];
    }
    return $pwd;
}

// Helper: send email via PHPMailer using env from smtp_config.php
function sendMail(string $to, string $toName, string $subject, string $htmlBody, string $altBody = ''): bool {
    // Load PHPMailer autoload only when needed and guard missing vendor
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        error_log('Registration mail error: Missing vendor autoload at ' . $autoload);
        return false;
    }
    require_once $autoload;
    $config = require __DIR__ . '/../api/v1/config/email_config.php';
    $from      = $config['smtp']['from_email'] ?? 'noreply@cnahs.edu';
    $fromName  = $config['smtp']['from_name'] ?? 'CNAHS Test Bank';
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        error_log('sendMail invalid addresses.');
        return false;
    }
    try {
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
        $mail->setFrom($from, $fromName);
        $mail->addAddress($to, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject; // PHPMailer will encode UTF-8 subjects
        $mail->Body    = "<!doctype html><html><head><meta charset='UTF-8'></head><body>" . $htmlBody . "</body></html>";
        $mail->AltBody = $altBody ?: strip_tags($htmlBody);
        $mail->send();
        return true;
    } catch (\Throwable $e) {
        error_log('Registration mail error: '.$e->getMessage());
        return false;
    }
}

try {
    global $pdo;

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'This email is already registered']);
        exit;
    }

    // Check if ID number is already registered (also checks username since they're the same)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
    $stmt->execute([$id_number]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'This ID number is already registered']);
        exit;
    }

    // Start transaction
    // Check if a transaction is already active to prevent nested transaction errors
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }

    try {
        // Check pre-approved list (include optional names)
        $pre = $pdo->prepare("SELECT id_number, `type` AS user_type, status, first_name, middle_name, last_name FROM pre_approved_ids WHERE id_number = ? LIMIT 1");
        $pre->execute([$id_number]);
        $preApproved = $pre->fetch();

        // Enforce STRICT Policy: ID must be in pre_approved_ids
        if (!$preApproved) {
            echo json_encode(['success' => false, 'error' => 'Your ID number is not in the allowed list. Please contact the administrator.']);
            exit;
        }

        // Validate Name against Pre-Approved Data if it exists
        if ($preApproved) {
            $dbFirst  = trim(strtoupper($preApproved['first_name'] ?? ''));
            $dbMiddle = trim(strtoupper($preApproved['middle_name'] ?? ''));
            $dbLast   = trim(strtoupper($preApproved['last_name'] ?? ''));

            $userFirst  = trim(strtoupper($first_name));
            $userMiddle = trim(strtoupper($middle_name));
            $userLast   = trim(strtoupper($last_name));

            // Flexible Name Matching: Compare normalized full strings instead of individual components
            // This handles cases where multi-word names are parsed differently than stored (e.g., "Mark Joseph" vs "Mark" + "Joseph")
            $dbFull   = preg_replace('/[^A-Z0-9]/', '', $dbFirst . $dbMiddle . $dbLast);
            $userFull = preg_replace('/[^A-Z0-9]/', '', $userFirst . $userMiddle . $userLast);

            if ($dbFull !== $userFull) {
                 echo json_encode(['success' => false, 'error' => 'The provided name does not match our records for this ID number. Please ensure you entered your full name correctly.']);
                 exit;
            }
        }

        // Align user type to pre-approved if present
        if ($preApproved && !empty($preApproved['user_type'])) {
            $user_type = $preApproved['user_type'];
        }

        // Enforce policy after pre-approval alignment: faculty must be admin-provisioned
        if ($user_type === 'faculty') {
            // Roll back the transaction and inform the user clearly
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Faculty accounts are created by administrators. Please contact your administrator.']);
            exit;
        }

        // Base app URL for links in emails. Prefer APP_URL env if provided.
        $appUrl = getenv('APP_URL');
        if ($appUrl) {
            $appUrl = rtrim($appUrl, '/');
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host   = $_SERVER['HTTP_HOST'] ?? 'localhost'; // includes :port if non-standard
            $appUrl = $scheme . '://' . $host;
        }
        $loginUrl = $appUrl . '/auth/login.php';

        // Load organization name and contact email from system settings for formal email footer
        $orgName = 'Your Institute';
        $contactEmailSetting = 'admin@example.com';
        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('organization_name','contact_email')");
            $kv = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            if (isset($kv['organization_name']) && $kv['organization_name'] !== '') {
                $orgName = trim((string)$kv['organization_name']);
            }
            if (isset($kv['contact_email']) && $kv['contact_email'] !== '') {
                $contactEmailSetting = trim((string)$kv['contact_email']);
            }
        } catch (\Throwable $e) { /* defaults used */ }
        // Fallback to SMTP from email if global contact is not yet set
        try {
            $cfg = require __DIR__ . '/../api/v1/config/email_config.php';
            $smtpFrom = $cfg['smtp']['from_email'] ?? null;
            if (!filter_var($contactEmailSetting, FILTER_VALIDATE_EMAIL) && filter_var($smtpFrom, FILTER_VALIDATE_EMAIL)) {
                $contactEmailSetting = $smtpFrom;
            }
        } catch (\Throwable $e) { /* noop */ }

        // Always generate a strong password server-side
        $plain_password  = generateStrongPassword(12);
        $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

        $isAutoActive = (bool)$preApproved; // previously used to activate immediately if pre-approved exists

        if ($isAutoActive) {
            // Insert as active immediately since they are pre-approved and verified.
            // User is still forced to change password on first login via must_change_password flag.
            $stmt = $pdo->prepare("\n                INSERT INTO users (username, id_number, first_name, middle_name, last_name, email, password, role, status, verification_token, verification_expires)\n                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NULL, NULL)\n            ");
            $stmt->execute([
                $id_number,
                $id_number,
                (string)($preApproved['first_name']  ?? ''),
                (string)($preApproved['middle_name'] ?? ''),
                (string)($preApproved['last_name']   ?? ''),
                $email,
                $hashed_password,
                $user_type
            ]);

            // Optionally mark pre-approved status as approved (handle schema without updated_at)
            try {
                $pdo->prepare("UPDATE pre_approved_ids SET status='used', updated_at=NOW() WHERE id_number=?")
                    ->execute([$id_number]);
            } catch (\Throwable $e) {
                $pdo->prepare("UPDATE pre_approved_ids SET status='used' WHERE id_number=?")
                    ->execute([$id_number]);
            }

            // Flag user to change password on first login (column may not exist)
            try {
                $pdo->prepare("UPDATE users SET must_change_password = 1 WHERE id_number = ?")
                    ->execute([$id_number]);
            } catch (\Throwable $ignored) { /* column may not exist yet */ }

            // Prepare display name (Last, First Middle) and brand
            $first  = trim((string)(!empty($preApproved['first_name']) ? $preApproved['first_name'] : $first_name));
            $middle = trim((string)(!empty($preApproved['middle_name']) ? $preApproved['middle_name'] : $middle_name));
            $last   = trim((string)(!empty($preApproved['last_name']) ? $preApproved['last_name'] : $last_name));
            $right  = trim($first . ($middle !== '' ? ' ' . $middle : ''));
            if ($last !== '' && $right !== '') { $displayName = $last . ', ' . $right; }
            else { $displayName = trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last))); }
            if ($displayName === '') { $displayName = $id_number; }
            $brandName = getenv('MAIL_FROM_NAME') ?: 'CNAHS TestBank';

            // Send credentials email (styled to match login OTP template)
            $subject = "[Registration] Welcome to {$brandName} — Your account credentials";
            $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
            $safeID   = htmlspecialchars($id_number, ENT_QUOTES, 'UTF-8');
            $safePwd  = htmlspecialchars($plain_password, ENT_QUOTES, 'UTF-8');
            $safeLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
            $safeOrg   = htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8');
            $safeContact = htmlspecialchars($contactEmailSetting, ENT_QUOTES, 'UTF-8');
            $body = <<<HTML
<div style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color:#111; line-height:1.55;">
  <div style="display:inline-block;background:#065f46;color:#fff;font-weight:700;font-size:12px;letter-spacing:.3px;padding:4px 8px;border-radius:9999px;margin:0 0 10px;">Registration</div>
  <p style="margin:0 0 12px;">Hello {$safeName},</p>
  <p style="margin:0 0 16px;">Your account has been created in <strong>{$brandName}</strong>. Here are your credentials:</p>
  <ul style="margin:0 0 16px; padding-left:20px;">
    <li><strong>ID Number:</strong> {$safeID}</li>
    <li><strong>Temporary Password:</strong> {$safePwd}</li>
  </ul>
  <p style="margin:0 0 16px;">Sign in here: <a href="{$safeLoginUrl}">{$safeLoginUrl}</a></p>
  <p style="margin:0 0 12px; color:#374151;">For your security, please change your password after logging in.</p>
  <p style="margin:0 0 12px; color:#374151;">Organization: <strong>{$safeOrg}</strong> · Contact: <a href="mailto:{$safeContact}">{$safeContact}</a></p>
  <hr style="border:none; border-top:1px solid #e5e7eb; margin:16px 0;"/>
  <p style="margin:0; color:#6b7280; font-size:12px;">Sent by {$brandName}</p>
</div>
HTML;
            $alt = "[Registration]\n\nHello {$displayName},\n\nYour account has been created in {$brandName}.\nID Number: {$id_number}\nTemporary Password: {$plain_password}\nLogin: {$loginUrl}\n\nPlease change your password after logging in.";
            $mailSent = sendMail($email, $displayName, $subject, $body, $alt);

            if ($pdo->inTransaction()) {
                $pdo->commit();
            }

            // Notify Admins and Super Admins about successful pre-approved registration
            try {
                // Re-instantiate Notifier safely outside transaction
                $notifier = new Notifier($pdo);
                $msg = "New student registration (pre-approved): {$id_number} — Active";
                $notifier->notifyAdmins($msg, true);
            } catch (\Throwable $e) {
                error_log('Notifier error (pre-approved registration): ' . $e->getMessage());
            }

            echo json_encode([
                'success'   => true,
                'message'   => $mailSent
                    ? 'Registration successful! Your account credentials have been emailed.'
                    : 'Registration successful! However, we could not send the credentials email at this time.',
                'mail_sent' => $mailSent
            ]);
            exit;
        }

        // Not pre-approved: keep pending with verification token
        $verification_token   = bin2hex(random_bytes(32));
        $verification_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $stmt = $pdo->prepare("
            INSERT INTO users (username, id_number, first_name, middle_name, last_name, email, password, role, status, verification_token, verification_expires)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)
        ");
        $stmt->execute([
            $id_number,
            $id_number,
            $first_name,
            $middle_name,
            $last_name,
            $email,
            $hashed_password,
            $user_type,
            $verification_token,
            $verification_expires
        ]);

        $user_id = $pdo->lastInsertId();

        // Create verification record
        $stmt = $pdo->prepare("
            INSERT INTO pending_verifications (user_id, id_number, verification_token)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $id_number, $verification_token]);

        // Send verification email (styled to match login OTP template)
        $verification_link = $appUrl . "/auth/verify.php?token=$verification_token";
        $brandName = getenv('MAIL_FROM_NAME') ?: 'CNAHS TestBank';
        
        $displayName = trim(preg_replace('/\s+/', ' ', trim($first_name . ' ' . $middle_name . ' ' . $last_name)));
        if ($displayName === '') { $displayName = $id_number; }

        $hour = (int)date('G');
        $greet = ($hour < 12) ? 'Good morning,' : (($hour < 18) ? 'Good afternoon,' : 'Good evening,');
        $subject = "[Registration Verification] Status Update — {$brandName}";
        $safeGreet = htmlspecialchars($greet, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $safeOrg   = htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8');
        $safeContact = htmlspecialchars($contactEmailSetting, ENT_QUOTES, 'UTF-8');
        $body = <<<HTML
<!doctype html>
<html>
  <body style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; background:#0f0f0f; color:#ffffff; padding:24px;">
    <div style="max-width:560px; margin:auto;">
      <div style="display:inline-block;background:#065f46;color:#fff;font-weight:700;font-size:12px;letter-spacing:.3px;padding:4px 8px;border-radius:9999px;margin:0 0 10px;">Registration Verification</div>
      <p style="font-size:18px;font-weight:600;margin:0 0 8px;">{$safeGreet}</p>
      <p style="margin:0 0 12px;">Hello {$safeName},</p>
      <p style="margin:0 0 12px;">Thank you for registering with <strong>{$brandName}</strong>. Your submission is currently under review.</p>
      <p style="margin:0 0 12px;">We apologize for any inconvenience. We will notify you as soon as an administrator approves and verifies your login credentials.</p>
      <p style="margin:0 0 12px;">Thank you for your patience and understanding.</p>
      <p style="margin:0 0 12px; color:#9ca3af;">Organization: <strong>{$safeOrg}</strong> · Contact: <a style="color:#93c5fd" href="mailto:{$safeContact}">{$safeContact}</a></p>
      <hr style="border:none;border-top:1px solid #374151;margin:16px 0;"/>
      <p style="margin:0;color:#9ca3af;font-size:12px;">Sent by {$brandName}</p>
    </div>
  </body>
  </html>
HTML;
        $alt = $greet . "\n\nHello {$displayName},\n\nThank you for registering with {$brandName}. Your submission is currently under review. We will notify you as soon as an administrator approves and verifies your login credentials.\n\nThank you for your patience and understanding.";
        $mailSent = sendMail($email, $displayName, $subject, $body, $alt);

        if ($pdo->inTransaction()) {
            $pdo->commit();
        }

        // Notify Admins and Super Admins about new pending registration
        try {
            // Re-instantiate Notifier safely outside transaction
            $notifier = new Notifier($pdo);
            $msg = "New student registration submitted: {$id_number} — pending email verification/review";
            $notifier->notifyAdmins($msg, true);
        } catch (\Throwable $e) {
            error_log('Notifier error (pending registration): ' . $e->getMessage());
        }

        echo json_encode([
            'success'   => true,
            'message'   => $mailSent
                ? 'Registration submitted! Please check your email to verify your address.'
                : 'Registration submitted! However, we could not send the verification email at this time.',
            'mail_sent' => $mailSent
        ]);

    } catch (\Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

} catch (\PDOException $e) {
    error_log("Registration error: " . $e->getMessage());
    http_response_code(500);
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $errorMsg = ($debug || $isLocal) ? ('Server error: ' . $e->getMessage()) : 'Server error';
    echo json_encode([
        'success' => false,
        'error' => $errorMsg,
        'details' => ($debug || $isLocal) ? $e->getMessage() : null
    ]);
} catch (\Exception $e) {
    error_log("Registration error: " . $e->getMessage());
    http_response_code(500);
    $debug = getenv('APP_DEBUG');
    $host  = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $errorMsg = ($debug || $isLocal) ? ('Server error: ' . $e->getMessage()) : 'Server error';
    echo json_encode([
        'success' => false,
        'error' => $errorMsg,
        'details' => ($debug || $isLocal) ? $e->getMessage() : null
    ]);
}
