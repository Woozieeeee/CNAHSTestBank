<?php
/**
 * Login API Endpoint
 * Authenticates users and returns JWT token
 */

// CORS headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/activation_helper.php';
// Try to use firebase/php-jwt if available, otherwise use simple JWT
if (file_exists(__DIR__ . '/../../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../../vendor/autoload.php';
    require_once __DIR__ . '/../config/jwt_helper.php';
    define('USE_FIREBASE_JWT', true);
} else {
    require_once __DIR__ . '/../config/simple_jwt.php';
    define('USE_FIREBASE_JWT', false);
}
require_once __DIR__ . '/../config/api_response.php';

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate input
    if (!isset($input['email']) || !isset($input['password'])) {
        APIResponse::error('ID number or email and password are required', 400);
    }
    
    $identifier = trim($input['email']);
    $password = $input['password'];
    
    if ($identifier === '') {
        APIResponse::error('ID number or email is required', 400);
    }
    
    $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
    $isIdNumber = preg_match('/^\d{2}-\d{5}$/', $identifier);
    
    if (!$isEmail && !$isIdNumber) {
        APIResponse::error('Invalid ID number or email format', 400);
    }
    
    // Validate password not empty
    if (empty($password)) {
        APIResponse::error('Password is required', 400);
    }
    
    // Connect to database
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    // Find user by identifier
    $query = "SELECT 
        id,
        id_number,
        email,
        password,
        role,
        first_name,
        last_name,
        profile_picture,
        status
    FROM users 
    WHERE " . ($isEmail ? 'email = ?' : 'id_number = ?') . " 
    LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if user exists
    if (!$user) {
        // Log failed attempt
        error_log('[Login API] Failed login attempt for identifier: ' . $identifier);
        APIResponse::error('Invalid ID number/email or password', 401);
    }
    
    // Verify account status
    if (isset($user['status']) && $user['status'] !== 'active') {
        $activation = resendActivationOtp($db, (int)$user['id'], $user['email'], $user['id_number']);
        APIResponse::error(
            'Account not active. Please enter the verification code sent to your email.',
            403,
            null,
            [
                'activation' => [
                    'token' => $activation['token'],
                    'otpExpiresAt' => $activation['expires_at'],
                    'otpTtlSeconds' => $activation['ttl'],
                    'deliveryChannel' => $activation['channel'],
                    'maskedEmail' => $activation['masked_email'],
                    'debugOtp' => $activation['otp']
                ],
                'user' => [
                    'id' => (int)$user['id'],
                    'id_number' => $user['id_number'],
                    'email' => $user['email'],
                    'status' => $user['status']
                ]
            ]
        );
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        // Log failed attempt
        error_log('[Login API] Invalid password for identifier: ' . $identifier);
        APIResponse::error('Invalid ID number/email or password', 401);
    }
    
    // Generate JWT token (use appropriate helper)
    if (USE_FIREBASE_JWT) {
        $token = JWTHelper::generateToken(
            $user['id'],
            $user['role'],
            $user['email']
        );
        $refreshToken = JWTHelper::generateRefreshToken($user['id']);
    } else {
        $token = SimpleJWT::generateToken(
            $user['id'],
            $user['role'],
            $user['email']
        );
        $refreshToken = SimpleJWT::generateRefreshToken($user['id']);
    }
    
    // Prepare user data (remove sensitive info)
    $userData = [
        'id' => $user['id'],
        'idNumber' => $user['id_number'] ?? null,
        'email' => $user['email'],
        'role' => $user['role'],
        'firstName' => $user['first_name'] ?? '',
        'lastName' => $user['last_name'] ?? '',
        'fullName' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
        'avatar' => $user['profile_picture'] ?? '/NewFolder/resources/img/default-avatar.png'
    ];
    
    // Log successful login
    error_log('[Login API] Successful login for user: ' . $user['email'] . ' (ID: ' . $user['id'] . ')');
    
    // Update last login timestamp (optional)
    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([$user['id']]);
    
    // Return success response with token and user data
    APIResponse::success([
        'token' => $token,
        'refreshToken' => $refreshToken,
        'user' => $userData,
        'expiresIn' => 3600 // 1 hour in seconds
    ], 'Login successful');
    
} catch (PDOException $e) {
    error_log('[Login API] Database error: ' . $e->getMessage());
    APIResponse::serverError('Database error occurred');
} catch (Exception $e) {
    error_log('[Login API] Error: ' . $e->getMessage());
    APIResponse::serverError('An error occurred during login');
}
?>
