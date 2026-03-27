<?php
// Suppress errors to keep JSON clean
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get input (supports JSON or form-data)
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$user_id = intval($input['user_id'] ?? 0);
$action  = $input['action'] ?? '';

if (!$user_id || !in_array($action, ['approve','reject'], true)) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

// Determine statuses
$user_status   = ($action === 'approve') ? 'active'   : 'inactive';
$pv_status     = ($action === 'approve') ? 'approved' : 'rejected';

try {
    global $pdo;
    $pdo->beginTransaction();

    // Update users table
    $stmt = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$user_status, $user_id]);

    // Update pending_verifications table
    $stmt = $pdo->prepare("UPDATE pending_verifications SET status = ?, updated_at = NOW() WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$pv_status, $user_id]);

    // If approved, send simple approval notice (no links/buttons)
    if ($action === 'approve') {
        $stmt = $pdo->prepare("SELECT email, first_name, middle_name, last_name, username FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && !empty($user['email'])) {
            $first  = trim((string)($user['first_name'] ?? ''));
            $middle = trim((string)($user['middle_name'] ?? ''));
            $last   = trim((string)($user['last_name'] ?? ''));
            $right  = trim($first . ($middle !== '' ? ' ' . $middle : ''));
            $name   = ($last !== '' && $right !== '') ? ($last . ', ' . $right) : (trim(preg_replace('/\s+/', ' ', trim($first . ' ' . $middle . ' ' . $last))) ?: ($user['username'] ?? 'User'));
            $hour = (int)date('G');
            $greet = ($hour < 12) ? 'Good morning,' : (($hour < 18) ? 'Good afternoon,' : 'Good evening,');

            // Use PHPMailer configuration
            $autoload = __DIR__ . '/../vendor/autoload.php';
            if (file_exists($autoload)) {
                require_once $autoload;
                try {
                    $config = require __DIR__ . '/../api/v1/config/email_config.php';
                    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = $config['smtp']['host'];
                    $mail->Port       = (int)$config['smtp']['port'];
                    $mail->SMTPAuth   = (bool)($config['smtp']['auth'] ?? true);
                    $mail->Username   = $config['smtp']['username'];
                    $mail->Password   = $config['smtp']['password'];
                    $mail->SMTPSecure = ($config['smtp']['encryption'] === 'none') ? '' : $config['smtp']['encryption'];
                    $mail->CharSet    = 'UTF-8';
                    $mail->Encoding   = 'quoted-printable';
                    $fromEmail = $config['smtp']['from_email'] ?? 'noreply@cnahs.edu';
                    $fromName  = $config['smtp']['from_name'] ?? 'CNAHS TestBank';
                    if (filter_var($user['email'], FILTER_VALIDATE_EMAIL) && filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                        $mail->setFrom($fromEmail, $fromName);
                        $mail->addAddress($user['email'], $name);
                        $mail->isHTML(true);
                        $mail->Subject = 'Approved — CNAHS TestBank';
                        $safeGreet = htmlspecialchars($greet, ENT_QUOTES, 'UTF-8');
                        $mail->Body = "<!doctype html><html><head><meta charset=\"UTF-8\"></head><body style=\"font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#0f0f0f;color:#ffffff;padding:24px\"><div style=\"max-width:560px;margin:auto\"><p style=\"font-size:18px;font-weight:600\">{$safeGreet}</p><p>Your account has been approved and verified. You can now sign in to CNAHS TestBank.</p><p>Thank you.</p></div></body></html>";
                        $mail->AltBody = $greet . "\n\nYour account has been approved and verified. You can now sign in to CNAHS TestBank.\n\nThank you.";
                        $mail->send();
                    }
                } catch (\Throwable $e) { /* ignore */ }
            } else {
                error_log('PHPMailer autoload not found; approval email not sent.');
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Approve registration error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
