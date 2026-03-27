<?php
/**
 * Email Sender using PHPMailer
 * Sends OTP codes and notifications via SMTP
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function getEffectiveEmailConfig(): array {
    $cfg = require __DIR__ . '/../config/email_config.php';
    try {
        require_once __DIR__ . '/../../../config/database.php';
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $map = [
            'host' => 'smtp_host',
            'port' => 'smtp_port',
            'encryption' => 'smtp_secure',
            'username' => 'smtp_username',
            'password' => 'smtp_password',
        ];
        foreach ($map as $k => $sk) {
            if (isset($settings[$sk]) && $settings[$sk] !== '') {
                $cfg['smtp'][$k] = $k === 'port' ? (int)$settings[$sk] : $settings[$sk];
            }
        }
        if (isset($settings['smtp_auth'])) {
            $cfg['smtp']['auth'] = $settings['smtp_auth'] === '1';
        }
    } catch (Throwable $e) {}
    return $cfg;
}

function sendOtpEmail(string $toEmail, string $toName, string $otp, int $ttlMinutes = 10): bool
{
    $config = getEffectiveEmailConfig();
    
    // Check if PHPMailer is available
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        error_log('[Email] PHPMailer not installed. OTP: ' . $otp . ' for ' . $toEmail);
        return false;
    }
    
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $config['smtp']['host'];
        $mail->SMTPAuth = isset($config['smtp']['auth']) ? (bool)$config['smtp']['auth'] : true;
        $mail->Username = $config['smtp']['username'];
        $mail->Password = $config['smtp']['password'];
        $enc = $config['smtp']['encryption'];
        $mail->SMTPSecure = ($enc === 'none') ? '' : $enc;
        $mail->Port = $config['smtp']['port'];
        error_log('[Email] Using SMTP user: ' . maskEmail($config['smtp']['username']) . ' (db_overrides=' . ((isset($config['meta']['db_overrides']) && $config['meta']['db_overrides']) ? 'true' : 'false') . ')');
        
        // Recipients
        $mail->setFrom($config['smtp']['from_email'], $config['smtp']['from_name']);
        $mail->addAddress($toEmail, $toName);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $config['templates']['otp_subject'];
        
        $body = str_replace(
            ['{{OTP}}', '{{MINUTES}}'],
            [$otp, $ttlMinutes],
            $config['templates']['otp_body']
        );
        $mail->Body = $body;
        $mail->AltBody = "Your verification code is: $otp\n\nThis code will expire in $ttlMinutes minutes.";
        
        $mail->send();
        error_log('[Email] OTP sent successfully to ' . $toEmail);
        return true;
        
    } catch (Exception $e) {
        error_log('[Email] Failed to send OTP to ' . $toEmail . ': ' . $mail->ErrorInfo);
        return false;
    }
}

function sendActivationSuccessEmail(string $toEmail, string $toName): bool
{
    $config = getEffectiveEmailConfig();
    
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        error_log('[Email] PHPMailer not installed. Skipping activation email for ' . $toEmail);
        return false;
    }
    
    try {
        $mail = new PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = $config['smtp']['host'];
        $mail->SMTPAuth = isset($config['smtp']['auth']) ? (bool)$config['smtp']['auth'] : true;
        $mail->Username = $config['smtp']['username'];
        $mail->Password = $config['smtp']['password'];
        $enc = $config['smtp']['encryption'];
        $mail->SMTPSecure = ($enc === 'none') ? '' : $enc;
        $mail->Port = $config['smtp']['port'];
        error_log('[Email] Using SMTP user: ' . maskEmail($config['smtp']['username']) . ' (db_overrides=' . ((isset($config['meta']['db_overrides']) && $config['meta']['db_overrides']) ? 'true' : 'false') . ')');
        
        $mail->setFrom($config['smtp']['from_email'], $config['smtp']['from_name']);
        $mail->addAddress($toEmail, $toName);
        
        $mail->isHTML(true);
        $mail->Subject = 'Account Activated - CNAHS Test Bank';
        $mail->Body = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <h2 style="color: #10b981;">Account Activated!</h2>
                <p>Hello ' . htmlspecialchars($toName) . ',</p>
                <p>Your CNAHS Test Bank account has been successfully activated.</p>
                <p>You can now log in and access the system.</p>
                <p style="margin-top: 30px;">
                    <a href="http://localhost/NewFolder/auth/login.php" style="background: #10b981; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;">
                        Login Now
                    </a>
                </p>
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #e5e7eb;">
                <p style="color: #6b7280; font-size: 12px;">
                    CNAHS Test Bank System
                </p>
            </div>
        ';
        $mail->AltBody = "Hello $toName,\n\nYour CNAHS Test Bank account has been successfully activated.\nYou can now log in and access the system.";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log('[Email] Failed to send activation email to ' . $toEmail . ': ' . $mail->ErrorInfo);
        return false;
    }
}
function maskEmail(string $email): string {
    if (strpos($email, '@') === false) return $email;
    [$local, $domain] = explode('@', $email, 2);
    $maskedLocal = substr($local, 0, 2) . str_repeat('*', max(strlen($local) - 3, 1)) . substr($local, -1);
    return $maskedLocal . '@' . $domain;
}
