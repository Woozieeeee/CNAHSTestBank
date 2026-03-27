<?php
/**
 * User Registration API
 * Creates new user account and sends activation OTP
 */

// Start output buffering to prevent any accidental output
ob_start();

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// CORS headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Load dependencies
try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/activation_helper.php';
    
    // JWT fallback
    if (file_exists(__DIR__ . '/../../../vendor/autoload.php')) {
        require_once __DIR__ . '/../../../vendor/autoload.php';
        require_once __DIR__ . '/../config/jwt_helper.php';
        define('USE_FIREBASE_JWT', true);
    } else {
        require_once __DIR__ . '/../config/simple_jwt.php';
        define('USE_FIREBASE_JWT', false);
    }
} catch (Exception $e) {
    error_log('[Register] Dependency error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server configuration error']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['id_number', 'email', 'password', 'confirm_password'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => "Missing required field: $field"
        ]);
        exit();
    }
}

$idNumber = trim($input['id_number']);
$email = trim($input['email']);
$password = $input['password'];
$confirmPassword = $input['confirm_password'];

// Validate ID number format (22-08364)
if (!preg_match('/^\d{2}-\d{5}$/', $idNumber)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid ID number format. Use format: 22-08364'
    ]);
    exit();
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid email address'
    ]);
    exit();
}

// Validate password length
if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Password must be at least 8 characters long'
    ]);
    exit();
}

// Check if passwords match
if ($password !== $confirmPassword) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Passwords do not match'
    ]);
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    $normId = preg_replace('/[^a-z0-9]/i', '', strtolower($idNumber));
    $preApproval = null;
    $preStmt = $pdo->prepare("SELECT id, type, section_id FROM pre_approved_ids WHERE REPLACE(LOWER(id_number), '-', '') = ? LIMIT 1");
    $preStmt->execute([$normId]);
    $preApproval = $preStmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$preApproval) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Registration requires prior admin approval. Please contact the administrator to be added first.'
        ]);
        exit();
    }

    if (strtolower((string)$preApproval['type']) !== 'student') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'This ID is reserved for a different role. Please reach out to the administrator.'
        ]);
        exit();
    }

    // Check if ID number already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
    $stmt->execute([$idNumber]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'ID number already registered'
        ]);
        exit();
    }
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Email already registered'
        ]);
        exit();
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user (default role: student, status: pending)
    $stmt = $pdo->prepare("
        INSERT INTO users (
            id_number, 
            email, 
            password, 
            role, 
            status,
            created_at
        ) VALUES (?, ?, ?, 'student', 'pending', NOW())
    ");
    
    $stmt->execute([
        $idNumber,
        $email,
        $hashedPassword
    ]);
    
    $userId = $pdo->lastInsertId();

    if ($preApproval) {
        try {
            $updatePre = $pdo->prepare("UPDATE pre_approved_ids SET user_id = ?, status = CASE WHEN status = 'used' THEN 'used' ELSE 'pending' END, updated_at = NOW() WHERE id = ?");
            $updatePre->execute([(int)$userId, $preApproval['id']]);
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'unknown column') !== false) {
                $fallbackPre = $pdo->prepare("UPDATE pre_approved_ids SET user_id = ? WHERE id = ?");
                $fallbackPre->execute([(int)$userId, $preApproval['id']]);
            } else {
                throw $e;
            }
        }

        $sectionId = isset($preApproval['section_id']) ? (int)$preApproval['section_id'] : 0;
        if ($sectionId > 0) {
            try {
                $assign = $pdo->prepare(
                    "INSERT INTO section_students (section_id, student_id, assigned_by, status)
                     VALUES (?, ?, NULL, 'inactive')
                     ON DUPLICATE KEY UPDATE status = VALUES(status), assigned_at = NOW(), assigned_by = VALUES(assigned_by)"
                );
                $assign->execute([$sectionId, (int)$userId]);
            } catch (PDOException $e) {
                if (stripos($e->getMessage(), 'unknown table') === false) {
                    error_log('[Register] section assignment failed: ' . $e->getMessage());
                }
            }
        }
    }

    // Generate activation token + OTP
    $activation = createActivationToken($pdo, (int)$userId, $email, $idNumber);
    
    // Generate JWT tokens (optional pre-login tokens)
    try {
        if (USE_FIREBASE_JWT) {
            $token = JWTHelper::generateToken($userId, 'student', $email);
            $refreshToken = JWTHelper::generateRefreshToken($userId);
        } else {
            $token = SimpleJWT::generateToken($userId, 'student', $email);
            $refreshToken = SimpleJWT::generateRefreshToken($userId);
        }
    } catch (Exception $e) {
        error_log('JWT generation error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Token generation failed'
        ]);
        exit();
    }
    
    // Success! Clear any buffered output and send clean JSON
    ob_clean();
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! Please verify the 6-digit code sent to your email to activate your account.',
        'data' => [
            'token' => $token,
            'refreshToken' => $refreshToken,
            'user' => [
                'id' => (int)$userId,
                'id_number' => $idNumber,
                'email' => $email,
                'role' => 'student',
                'status' => 'pending'
            ],
            'activation' => [
                'token' => $activation['token'],
                'otpExpiresAt' => $activation['expires_at'],
                'otpTtlSeconds' => $activation['ttl'],
                'deliveryChannel' => $activation['channel'],
                'maskedEmail' => $activation['masked_email'],
                'debugOtp' => $activation['otp']
            ]
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
    
} catch (PDOException $e) {
    ob_clean();
    error_log('[Register] Database error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed. Please try again later.'
    ], JSON_UNESCAPED_SLASHES);
    ob_end_flush();
    exit();
} catch (Exception $e) {
    ob_clean();
    error_log('[Register] Unexpected error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred'
    ], JSON_UNESCAPED_SLASHES);
    ob_end_flush();
    exit();
}
