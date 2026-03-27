<?php
/**
 * BRAND NEW REGISTRATION API
 * Simple, clean, bulletproof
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
if (!$data || !isset($data['id_number'], $data['email'], $data['password'], $data['confirm_password'])) {
    ob_end_clean();
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Missing required fields']));
}

$idNumber = trim($data['id_number']);
$email = trim($data['email']);
$password = $data['password'];
$confirmPassword = $data['confirm_password'];

// Validate
if (!preg_match('/^\d{2}-\d{5}$/', $idNumber)) {
    ob_end_clean();
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Invalid ID format (use: 22-08364)']));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    ob_end_clean();
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Invalid email']));
}

if (strlen($password) < 8) {
    ob_end_clean();
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Password must be 8+ characters']));
}

if ($password !== $confirmPassword) {
    ob_end_clean();
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Passwords do not match']));
}

// Database
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=testbank_db;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check duplicates
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ? OR email = ?");
    $stmt->execute([$idNumber, $email]);
    if ($stmt->fetch()) {
        ob_end_clean();
        http_response_code(409);
        die(json_encode(['success' => false, 'message' => 'ID or email already exists']));
    }
    
    // Insert user
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (id_number, email, password, role, status, created_at) 
        VALUES (?, ?, ?, 'student', 'pending', NOW())
    ");
    $stmt->execute([$idNumber, $email, $hashedPassword]);
    $userId = $pdo->lastInsertId();
    
    // Generate simple tokens
    $token = bin2hex(random_bytes(32));
    $refreshToken = bin2hex(random_bytes(32));
    
    // Success response
    ob_end_clean();
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! Please login to continue.',
        'data' => [
            'token' => $token,
            'refreshToken' => $refreshToken,
            'user' => [
                'id' => (int)$userId,
                'id_number' => $idNumber,
                'email' => $email,
                'role' => 'student',
                'status' => 'pending'
            ]
        ]
    ]);
    exit();
    
} catch (PDOException $e) {
    ob_end_clean();
    error_log('[Register] DB Error: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database error']));
} catch (Exception $e) {
    ob_end_clean();
    error_log('[Register] Error: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Server error']));
}
