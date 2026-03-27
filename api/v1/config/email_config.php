<?php
/**
 * Email Configuration
 * SMTP settings for sending OTP and notifications
 */

$config = [
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'mechtitan23@gmail.com',
        'password' => 'kjrnuzwkudywbpdh',
        'from_email' => 'noreply@cnahs.edu',
        'from_name' => 'CNAHS Test Bank',
        'auth' => true,
    ],
    'templates' => [
        'otp_subject' => 'Your CNAHS Test Bank Verification Code',
        'otp_body' => '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <h2 style="color: #10b981;">Account Activation</h2>
                <p>Hello,</p>
                <p>Your verification code is:</p>
                <div style="background: #f3f4f6; padding: 20px; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #10b981; margin: 20px 0;">
                    {{OTP}}
                </div>
                <p>This code will expire in <strong>{{MINUTES}} minutes</strong>.</p>
                <p>If you did not request this code, please ignore this email.</p>
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #e5e7eb;">
                <p style="color: #6b7280; font-size: 12px;">
                    CNAHS Test Bank System<br>
                    This is an automated message, please do not reply.
                </p>
            </div>
        ',
    ],
];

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
            $config['smtp'][$k] = $k === 'port' ? (int)$settings[$sk] : $settings[$sk];
        }
    }
    if (isset($settings['smtp_auth'])) {
        $config['smtp']['auth'] = $settings['smtp_auth'] === '1';
    }
    $config['meta'] = ['db_overrides' => true];
} catch (Throwable $e) {
    // keep defaults
    $config['meta'] = ['db_overrides' => false];
}

return $config;
