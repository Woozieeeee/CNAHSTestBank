<?php
/**
 * BRAND NEW LOGIN API
 * Simple, clean, no OTP
 */

// Prevent ANY output before JSON
ob_start();

// Strict error handling
error_reporting(0);
ini_set('display_errors', 0);

// Clean headers - MUST be before any output
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json; charset=utf-8');

// Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200);
    exit();
}

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    http_response_code(405);
    die(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

// Get input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input
if (!$data || !isset($data['email'], $data['password'])) {
    ob_end_clean();
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Email and password required']));
}

$identifier = trim($data['email']);
$password = $data['password'];

// Database
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=testbank_db;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Find user by ID number or email
    $stmt = $pdo->prepare("
        SELECT id, id_number, email, password, role, status, first_name, last_name, profile_picture 
        FROM users 
        WHERE id_number = ? OR email = ? 
        LIMIT 1
    ");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        ob_end_clean();
        http_response_code(401);
        die(json_encode(['success' => false, 'message' => 'Invalid credentials']));
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        ob_end_clean();
        http_response_code(401);
        die(json_encode(['success' => false, 'message' => 'Invalid credentials']));
    }
    
    // Check if account is active
    if ($user['status'] !== 'active') {
        ob_end_clean();
        http_response_code(403);
        die(json_encode([
            'success' => false, 
            'message' => 'Account not active. Please contact administrator.'
        ]));
    }
    
    // Update last login
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Generate simple tokens
    $token = bin2hex(random_bytes(32));
    $refreshToken = bin2hex(random_bytes(32));
    
    // Success response
    ob_end_clean();
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'data' => [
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
        ]
    ]);
    exit();
    
} catch (PDOException $e) {
    ob_end_clean();
    error_log('[Login] DB Error: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database error']));
} catch (Exception $e) {
    ob_end_clean();
    error_log('[Login] Error: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Server error']));
}
