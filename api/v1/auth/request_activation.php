<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/api_response.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/activation_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    APIResponse::error('Method not allowed', 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['identifier']) || trim($input['identifier']) === '') {
    APIResponse::error('ID number or email is required', 400);
}

$identifier = trim($input['identifier']);
$isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
$isId = preg_match('/^\d{2}-\d{5}$/', $identifier);

if (!$isEmail && !$isId) {
    APIResponse::error('Invalid ID number or email format', 400);
}

try {
    $db = new Database();
    $pdo = $db->getConnection();

    $query = 'SELECT id, email, id_number, status FROM users WHERE ' . ($isEmail ? 'email = ?' : 'id_number = ?') . ' LIMIT 1';
    $stmt = $pdo->prepare($query);
    $stmt->execute([$identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        APIResponse::error('Account not found', 404);
    }

    if ($user['status'] === 'active') {
        APIResponse::error('Account already active. Please login.', 400);
    }

    $activation = resendActivationOtp($pdo, (int)$user['id'], $user['email'], $user['id_number']);

    APIResponse::success([
        'activation' => [
            'token' => $activation['token'],
            'otpExpiresAt' => $activation['expires_at'],
            'otpTtlSeconds' => $activation['ttl'],
            'deliveryChannel' => $activation['channel'],
            'maskedEmail' => $activation['masked_email'],
            'debugOtp' => $activation['otp'] ?? null // Include OTP for debugging
        ],
        'user' => [
            'id' => (int)$user['id'],
            'id_number' => $user['id_number'],
            'email' => $user['email'],
            'status' => $user['status']
        ]
    ], 'New activation code sent');

} catch (PDOException $e) {
    error_log('[Activation] Database error: ' . $e->getMessage());
    APIResponse::serverError('Could not process activation request');
}
