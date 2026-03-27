<?php
/**
 * Activation Helper
 * Generates and verifies OTP codes for account activation.
 */

if (!function_exists('generateRandomString')) {
    function generateRandomString($length = 40): string
    {
        return bin2hex(random_bytes($length / 2));
    }
}

if (!function_exists('generateOtpCode')) {
    function generateOtpCode(int $digits = 6): string
    {
        $min = (int) pow(10, $digits - 1);
        $max = (int) pow(10, $digits) - 1;
        return (string) random_int($min, $max);
    }
}

function ensureActivationTable(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS user_activation_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(128) NOT NULL,
        otp_hash VARCHAR(255) NOT NULL,
        delivery_channel ENUM('email', 'sms') DEFAULT 'email',
        delivery_address VARCHAR(150) DEFAULT NULL,
        otp_attempts INT DEFAULT 0,
        max_attempts INT DEFAULT 5,
        expires_at TIMESTAMP NOT NULL,
        used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_token (token),
        INDEX idx_user_used (user_id, used),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $pdo->exec($sql);
    $checked = true;
}

function createActivationToken(PDO $pdo, int $userId, string $email, string $idNumber, int $ttlMinutes = 10): array
{
    ensureActivationTable($pdo);

    // Generate unique token and OTP
    $token = generateRandomString(64);
    $otp = generateOtpCode();
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
    
    // Use local timezone instead of UTC
    $expiresAt = (new DateTime('now'))
        ->modify("+{$ttlMinutes} minutes")
        ->format('Y-m-d H:i:s');

    $insert = $pdo->prepare('INSERT INTO user_activation_tokens (
            user_id, token, otp_hash, delivery_channel, delivery_address,
            otp_attempts, max_attempts, expires_at, used
        ) VALUES (?, ?, ?, "email", ?, 0, 5, ?, 0)');
    $insert->execute([$userId, $token, $otpHash, $email, $expiresAt]);

    // Log OTP for debugging (Flutter handles email sending)
    error_log("[Activation] OTP for {$email} ({$idNumber}): {$otp}");
    
    // Backend email sending disabled - Flutter app sends emails
    // Uncomment below if you want backend to send emails instead:
    /*
    if (file_exists(__DIR__ . '/email_sender.php')) {
        require_once __DIR__ . '/email_sender.php';
        $emailSent = sendOtpEmail($email, $idNumber, $otp, $ttlMinutes);
        if (!$emailSent) {
            error_log("[Activation] Email failed. OTP for {$email} ({$idNumber}): {$otp}");
        }
    }
    */

    // Return ISO 8601 format for better timezone handling
    $expiresAtISO = (new DateTime('now'))
        ->modify("+{$ttlMinutes} minutes")
        ->format('c'); // ISO 8601 format with timezone
    
    return [
        'token' => $token,
        'otp' => $otp, // DEBUG ONLY — remove in production when email is reliable
        'expires_at' => $expiresAtISO,
        'ttl' => $ttlMinutes * 60,
        'channel' => 'email',
        'email' => $email,
        'id_number' => $idNumber,
        'masked_email' => formatOtpMask($email),
    ];
}

function verifyActivationOtp(PDO $pdo, string $token, string $otp): array
{
    $stmt = $pdo->prepare('SELECT * FROM user_activation_tokens WHERE token = ? LIMIT 1');
    $stmt->execute([$token]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        return ['success' => false, 'message' => 'Invalid activation request'];
    }

    if ((int)$record['used'] === 1) {
        return ['success' => false, 'message' => 'Activation already completed'];
    }

    if ((int)$record['otp_attempts'] >= (int)$record['max_attempts']) {
        return ['success' => false, 'message' => 'Maximum OTP attempts exceeded'];
    }

    // Use local timezone for comparison
    $now = new DateTime('now');
    $expiresAt = new DateTime($record['expires_at']);
    
    error_log("[OTP Verify] Now: {$now->format('Y-m-d H:i:s')}, Expires: {$expiresAt->format('Y-m-d H:i:s')}");
    
    if ($now > $expiresAt) {
        return ['success' => false, 'message' => 'OTP has expired'];
    }

    // Log for debugging
    error_log("[OTP Verify] Input OTP: {$otp}, Stored Hash: {$record['otp_hash']}");
    error_log("[OTP Verify] Verification result: " . (password_verify($otp, $record['otp_hash']) ? 'MATCH' : 'NO MATCH'));
    
    if (!password_verify($otp, $record['otp_hash'])) {
        $pdo->prepare('UPDATE user_activation_tokens SET otp_attempts = otp_attempts + 1 WHERE id = ?')
            ->execute([$record['id']]);
        $remaining = (int)$record['max_attempts'] - ((int)$record['otp_attempts'] + 1);
        return ['success' => false, 'message' => "Incorrect OTP. {$remaining} attempts remaining."];
    }

    // Mark token as used and increment attempts
    $pdo->prepare('UPDATE user_activation_tokens SET used = 1, otp_attempts = otp_attempts + 1 WHERE id = ?')
        ->execute([$record['id']]);

    // Activate the user
    $pdo->prepare("UPDATE users SET status = 'active', email_verified_at = NOW() WHERE id = ?")
        ->execute([$record['user_id']]);

    return ['success' => true, 'user_id' => (int)$record['user_id']];
}

function resendActivationOtp(PDO $pdo, int $userId, string $email, string $idNumber, int $ttlMinutes = 10): array
{
    ensureActivationTable($pdo);

    // Invalidate any existing pending tokens
    $pdo->prepare('UPDATE user_activation_tokens SET used = 1 WHERE user_id = ? AND used = 0')
        ->execute([$userId]);

    return createActivationToken($pdo, $userId, $email, $idNumber, $ttlMinutes);
}

function formatOtpMask(?string $email): string
{
    if (!$email || strpos($email, '@') === false) {
        return 'your email';
    }
    [$local, $domain] = explode('@', $email);
    $maskedLocal = substr($local, 0, 2) . str_repeat('*', max(strlen($local) - 3, 1)) . substr($local, -1);
    return $maskedLocal . '@' . $domain;
}
