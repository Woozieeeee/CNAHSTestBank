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

if (file_exists(__DIR__ . '/../../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../../vendor/autoload.php';
    require_once __DIR__ . '/../config/jwt_helper.php';
    define('USE_FIREBASE_JWT', true);
} else {
    require_once __DIR__ . '/../config/simple_jwt.php';
    define('USE_FIREBASE_JWT', false);
}

require_once __DIR__ . '/activation_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    APIResponse::error('Method not allowed', 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['token']) || !isset($input['otp'])) {
    APIResponse::error('Activation token and OTP are required', 400);
}

$token = trim($input['token']);
$otp = trim($input['otp']);

if ($token === '' || $otp === '') {
    APIResponse::error('Activation token and OTP cannot be empty', 400);
}

try {
    $db = new Database();
    $pdo = $db->getConnection();

    $result = verifyActivationOtp($pdo, $token, $otp);
    if (!$result['success']) {
        APIResponse::error($result['message'], 400);
    }

    $userId = $result['user_id'];

    $stmt = $pdo->prepare('SELECT id, id_number, email, role, first_name, last_name, profile_picture, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        APIResponse::error('User not found after activation', 404);
    }

    if (USE_FIREBASE_JWT) {
        $token = JWTHelper::generateToken($user['id'], $user['role'], $user['email']);
        $refreshToken = JWTHelper::generateRefreshToken($user['id']);
    } else {
        $token = SimpleJWT::generateToken($user['id'], $user['role'], $user['email']);
        $refreshToken = SimpleJWT::generateRefreshToken($user['id']);
    }

    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

    APIResponse::success([
        'token' => $token,
        'refreshToken' => $refreshToken,
        'user' => [
            'id' => (int)$user['id'],
            'id_number' => $user['id_number'],
            'email' => $user['email'],
            'role' => $user['role'],
            'firstName' => $user['first_name'] ?? '',
            'lastName' => $user['last_name'] ?? '',
            'fullName' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            'avatar' => $user['profile_picture'] ?? '/NewFolder/resources/img/default-avatar.png',
            'status' => $user['status']
        ]
    ], 'Account activated successfully');

} catch (PDOException $e) {
    error_log('[Activation] Database error: ' . $e->getMessage());
    APIResponse::serverError('Could not verify activation code');
}
