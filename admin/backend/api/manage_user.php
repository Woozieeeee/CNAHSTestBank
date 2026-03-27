<?php
// admin/backend/api/manage_user.php
// Handles approve | reject | disable | enable for users

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../config/smtp_config.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';
require_once __DIR__ . '/../../../notifications/Notifier.php';
require_once __DIR__ . '/../../../shared/lib/Notification.php'; // New rich notification system

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

/* ------------------------------------------------------------------ */
/* 1. Admin authentication                                            */
/* ------------------------------------------------------------------ */
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

/* ------------------------------------------------------------------ */
/* 2. Parse JSON / POST                                               */
/* ------------------------------------------------------------------ */
require_csrf();

$in       = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$user_id  = intval($in['user_id'] ?? 0);
$action   = $in['action']        ?? '';

$allowed  = ['approve','reject','disable','enable'];
if (!$user_id || !in_array($action, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Invalid parameters']);
    exit;
}

/* ------------------------------------------------------------------ */
/* 3. Fetch user record                                               */
/* ------------------------------------------------------------------ */
$stmt = $pdo->prepare(
  "SELECT id_number, username, email, first_name, last_name, role, status
     FROM users
    WHERE id = ?"
);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode(['success'=>false,'error'=>'User not found']);
    exit;
}

/* Helper to normalise ID numbers */
$norm = fn($s) => preg_replace('/[^a-z0-9]/', '', strtolower(trim($s)));
$idNumber = $norm($user['id_number'] ?: $user['username']);

/* ------------------------------------------------------------------ */
/* 4. Begin DB transaction                                            */
/* ------------------------------------------------------------------ */
try {
    $pdo->beginTransaction();

    /* --- approve / reject need pre-approved lookup ----------------- */
    if (in_array($action, ['approve','reject'], true)) {
        $st = $pdo->prepare(
          "SELECT id, type, section_id FROM pre_approved_ids
            WHERE REPLACE(LOWER(id_number),'-','') = ?
            LIMIT 1"
        );
        $st->execute([$idNumber]);
        $pre = $st->fetch(PDO::FETCH_ASSOC);

        if (!$pre) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
              'success'=>false,
              'error'  =>"Cannot $action: ID not pre-approved",
              'searchedId'=>$idNumber
            ]);
            exit;
        }

        /* mark pre-approval used */
        $pdo->prepare(
          "UPDATE pre_approved_ids
              SET user_id = ?, status = 'used', updated_at = NOW()
            WHERE id = ?"
        )->execute([$user_id, $pre['id']]);

        if ($action === 'approve') {
            $sectionId = isset($pre['section_id']) ? (int)$pre['section_id'] : 0;
            $preType   = strtolower((string)($pre['type'] ?? ''));

            if ($sectionId > 0 && in_array($preType, ['student', 'faculty'], true)) {
                try {
                    $pdo->query('SELECT 1 FROM sections LIMIT 1');
                    if ($preType === 'student') {
                        $pdo->query('SELECT 1 FROM section_students LIMIT 1');
                        // Ensure single active section per student
                        $pdo->prepare('DELETE FROM section_students WHERE student_id = ?')->execute([$user_id]);
                        $assign = $pdo->prepare(
                            "INSERT INTO section_students (section_id, student_id, assigned_by)
                             VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE status='active', assigned_at=NOW(), assigned_by=VALUES(assigned_by)"
                        );
                        $assign->execute([$sectionId, $user_id, $_SESSION['user_id'] ?? null]);
                    } elseif ($preType === 'faculty') {
                        $pdo->query('SELECT 1 FROM section_faculty LIMIT 1');
                        // Ensure single active section per faculty
                        $pdo->prepare('DELETE FROM section_faculty WHERE faculty_id = ?')->execute([$user_id]);
                        $assign = $pdo->prepare(
                            "INSERT INTO section_faculty (section_id, faculty_id, primary_contact, assigned_by)
                             VALUES (?, ?, 1, ?)"
                        );
                        $assign->execute([$sectionId, $user_id, $_SESSION['user_id'] ?? null]);
                    }
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    error_log('manage_user section assignment error: '.$e->getMessage());
                    http_response_code(500);
                    echo json_encode(['success'=>false,'error'=>'Section assignment failed. Please verify section tables exist.']);
                    exit;
                }
            }
        }
    }

    /* --- update user status --------------------------------------- */
    switch ($action) {
        case 'approve': $newStatus = 'active';   break;
        case 'disable': $newStatus = 'inactive'; break;
        case 'enable':  $newStatus = 'active';   break;
        case 'reject':  $newStatus = 'rejected'; break; // or 'inactive'
    }
    $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$newStatus, $user_id]);

    /* --- pending_verifications (only approve/reject) -------------- */
    if (in_array($action, ['approve','reject'], true)) {
        $pv = ($action==='approve') ? 'approved' : 'rejected';
        $pdo->prepare(
          "UPDATE pending_verifications
              SET status = ?, updated_at = NOW()
            WHERE user_id = ? AND status = 'pending'"
        )->execute([$pv, $user_id]);
    }

    /* --- audit log ------------------------------------------------- */
    $detail = ucfirst($action)." user ID {$user_id}";
    $pdo->prepare(
      "INSERT INTO audit_logs (user_id, action, details)
        VALUES (?, ?, ?)"
    )->execute([$_SESSION['user_id'], "user_$action", $detail]);

    /* --- Send In-App Notification (Rich System) -------------------- */
    if ($action === 'approve') {
        Notification::send(
            $user_id,
            'Account Verified',
            'Your account has been approved and verified. You can now access all features.',
            Notification::TYPE_SUCCESS,
            null,
            Notification::CAT_VERIFIED
        );
    } elseif ($action === 'reject') {
        Notification::send(
            $user_id,
            'Registration Rejected',
            'Your registration request has been declined.',
            Notification::TYPE_DANGER,
            null,
            Notification::CAT_GENERAL
        );
    }

    /* ------------------------------------------------------------------
     * 5. Handle OTP + e-mail for approve / reject
     * ---------------------------------------------------------------- */
    $emailSent  = null;   // null = no mail attempted (disable/enable)
    $emailError = '';

    if (in_array($action, ['approve','reject'], true)) {
        $recipient = filter_var($user['email'], FILTER_VALIDATE_EMAIL);
        $name      = trim($user['first_name'].' '.$user['last_name']);

        $subject = $body = '';
        if ($action === 'approve') {
            /* OTP */
            $otp = random_int(100000, 999999);
            $pdo->prepare(
              "UPDATE users SET approval_otp=?, otp_expires_at=DATE_ADD(NOW(), INTERVAL 10 MINUTE)
                WHERE id=?"
            )->execute([$otp, $user_id]);

            $subject = 'Your account has been approved';
            $body = "<p>Dear {$name},</p>
                     <p>Your registration has been approved. Use the OTP below to sign in
                     (valid for 10&nbsp;minutes):</p>
                     <h2 style=\"font-family:monospace;\">{$otp}</h2>
                     <p>Regards,<br>Support Team</p>";
        } else { // reject
            $subject = 'Registration request declined';
            $body = "<p>Dear {$name},</p>
                     <p>We’re sorry, but your registration request was declined.</p>
                     <p>If you believe this is an error, please contact support.</p>
                     <p>Regards,<br>Support Team</p>";
        }

        /* prepare From / SMTP */
        $fromAddr = getenv('MAIL_FROM_EMAIL');
        $fromName = getenv('MAIL_FROM_NAME') ?: 'Support';

        if ($recipient && filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = getenv('SMTP_HOST');
                $mail->Port       = getenv('SMTP_PORT');
                $mail->SMTPAuth   = true;
                $mail->Username   = getenv('SMTP_USERNAME');
                $mail->Password   = getenv('SMTP_PASSWORD');
                $mail->SMTPSecure = getenv('SMTP_SECURE') ?: PHPMailer::ENCRYPTION_STARTTLS;

                $mail->setFrom($fromAddr, $fromName);
                $mail->addAddress($recipient, $name);

                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = "<html><body>{$body}</body></html>";
                $mail->AltBody = strip_tags($body);

                $mail->send();
                $emailSent = true;
            } catch (Exception $e) {
                $emailSent  = false;
                $emailError = $mail->ErrorInfo;
                error_log('PHPMailer: '.$e->getMessage());
            }
        } else {
            $emailSent  = false;
            $emailError = 'Missing or invalid From/To address';
            error_log('Mail skipped: '.$emailError);
        }
    }

    $pdo->commit();

    /* Notify Admins and Super Admins when user becomes active (approve/enable) */
    try {
        if (in_array($action, ['approve','enable'], true) && isset($newStatus) && $newStatus === 'active') {
            $notifier = new Notifier($pdo);
            $idn  = $user['id_number'] ?: $user['username'];
            $role = $user['role'] ?? 'user';
            $msg = ($action === 'approve')
                ? "Account approved and activated: {$idn} ({$role})"
                : "Account enabled (reactivated): {$idn} ({$role})";
            $notifier->notifyAdmins($msg, true);
        }
    } catch (\Throwable $e) {
        error_log('Notifier error (activation): ' . $e->getMessage());
    }

    /* 6. Final JSON response */
    $resp = ['success'=>true];
    if ($emailSent !== null) {
        $resp['emailSent']  = $emailSent;
        if (!$emailSent) $resp['emailError'] = $emailError;
    }
    echo json_encode($resp);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('manage_user error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Server error']);
}
