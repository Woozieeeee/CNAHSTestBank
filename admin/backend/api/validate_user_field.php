<?php
// API endpoint to validate user fields (email, username) for uniqueness

// Start session with proper configuration - match auth_middleware exactly
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
    $desiredName = (strpos($uri, '/NewFolder/student/') === 0) ? 'user_session' : 'admin_session';
    session_name($desiredName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Normalize session data like auth_middleware does
if (isset($_SESSION['user']['id'])) {
    $_SESSION['user_id'] = $_SESSION['user']['id'];
    $_SESSION['role']    = $_SESSION['user']['role'];
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Load database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

// Enforce authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_csrf();

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['field']) || !isset($input['value'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$field = $input['field'];
$value = trim($input['value']);

// Validate field type
$allowedFields = ['email', 'username'];
if (!in_array($field, $allowedFields)) {
    echo json_encode(['success' => false, 'message' => 'Invalid field type']);
    exit;
}

// Validate value format
if ($field === 'email') {
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'available' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }
} elseif ($field === 'username') {
    if (strlen($value) < 3 || strlen($value) > 20) {
        echo json_encode(['success' => false, 'available' => false, 'message' => 'Username must be between 3 and 20 characters']);
        exit;
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $value)) {
        echo json_encode(['success' => false, 'available' => false, 'message' => 'Username can only contain letters, numbers, and underscores']);
        exit;
    }
}

try {
    // Check if value already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE {$field} = ? LIMIT 1");
    $stmt->execute([$value]);
    
    if ($stmt->fetch()) {
        if ($field === 'email') {
            echo json_encode(['success' => true, 'available' => false, 'message' => 'This email address is already in use']);
        } elseif ($field === 'username') {
            echo json_encode(['success' => true, 'available' => false, 'message' => 'This username is already taken']);
        }
    } else {
        echo json_encode(['success' => true, 'available' => true, 'message' => 'Available']);
    }
    
} catch (PDOException $e) {
    error_log("Validation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}