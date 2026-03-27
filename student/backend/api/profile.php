<?php
/**
 * Profile API
 * Handles user profile management
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Use auth middleware
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

try {
    AuthMiddleware::requireRole('student');
    
    // Verify CSRF for POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check standard token or header
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verify_csrf_token($token)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'CSRF validation failed. Please refresh the page.'
            ]);
            exit;
        }
    }
} catch (Throwable $e) {
    error_log('[ProfileAPI] Auth error: ' . $e->getMessage());
    http_response_code($e->getCode() ?: 401);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => 'Authentication failed'
    ]);
    exit;
}

$studentId = AuthMiddleware::getCurrentUserId();

// Database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get action
$action = $_GET['action'] ?? null;

// Handle file uploads (multipart/form-data)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
}

// Handle JSON requests
if (!$action && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestBody = file_get_contents('php://input');
    $requestData = json_decode($requestBody, true) ?? [];
    $action = $requestData['action'] ?? null;
} else {
    $requestData = $_POST;
}

// Default action is 'get' if not specified
if (!$action) {
    $action = 'get';
}

try {
    switch ($action) {
        case 'get':
            getProfile($db, $studentId);
            break;
            
        case 'save_personal':
            savePersonalInfo($db, $studentId, $requestData);
            break;
            
        case 'save_academic':
            saveAcademicInfo($db, $studentId, $requestData);
            break;
            
        case 'change_password':
            changePassword($db, $studentId, $requestData);
            break;
            
        case 'upload_profile_picture':
            uploadProfilePicture($db, $studentId);
            break;
            
        case 'remove_profile_picture':
            removeProfilePicture($db, $studentId);
            break;
            
        default:
            throw new Exception('Invalid action: ' . $action);
    }
} catch (Exception $e) {
    error_log('[ProfileAPI] Error: ' . $e->getMessage());
    error_log('[ProfileAPI] Stack trace: ' . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'action' => $action,
        'trace' => $e->getTraceAsString()
    ]);
}

/**
 * Get user profile
 */
function getProfile($db, $studentId) {
    try {
        $query = "SELECT * FROM users WHERE id = ? LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$studentId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$profile) {
            throw new Exception('Profile not found for user ID: ' . $studentId);
        }
        
        // Set default values for optional fields
        $profile['first_name'] = $profile['first_name'] ?? '';
        $profile['middle_name'] = $profile['middle_name'] ?? '';
        $profile['last_name'] = $profile['last_name'] ?? '';
        $profile['phone'] = $profile['phone'] ?? '';
        $profile['birthdate'] = $profile['birthdate'] ?? '';
        $profile['gender'] = $profile['gender'] ?? '';
        $profile['address'] = $profile['address'] ?? '';
        $profile['student_id'] = $profile['student_id'] ?? $profile['id'];
        $profile['program'] = $profile['program'] ?? '';
        $profile['year_level'] = $profile['year_level'] ?? '';
        $profile['section'] = $profile['section'] ?? '';
        $profile['enrollment_status'] = $profile['enrollment_status'] ?? 'active';
        
        // Set default avatar if none exists
        if (empty($profile['profile_picture'])) {
            $profile['profile_picture'] = '/NewFolder/resources/img/default-avatar.png';
        }
        
        echo json_encode([
            'success' => true,
            'profile' => $profile
        ]);
    } catch (PDOException $e) {
        error_log('[ProfileAPI] Database error in getProfile: ' . $e->getMessage());
        throw new Exception('Database error: ' . $e->getMessage());
    }
}

/**
 * Save personal information
 */
function savePersonalInfo($db, $studentId, $data) {
    // Decode JSON if needed
    if (is_string($data)) {
        $data = json_decode($data, true);
    }
    
    // Validate required fields
    if (empty($data['firstName']) || empty($data['lastName']) || empty($data['email'])) {
        throw new Exception('First name, last name, and email are required');
    }
    
    // Check if email is already used by another user
    $emailCheckQuery = "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1";
    $emailCheckStmt = $db->prepare($emailCheckQuery);
    $emailCheckStmt->execute([$data['email'], $studentId]);
    if ($emailCheckStmt->fetch()) {
        throw new Exception('Email is already in use by another account');
    }
    
    // Update profile
    $query = "UPDATE users SET 
        first_name = ?,
        middle_name = ?,
        last_name = ?,
        email = ?,
        phone = ?,
        birthdate = ?,
        gender = ?,
        address = ?,
        updated_at = NOW()
        WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['firstName'],
        $data['middleName'] ?? null,
        $data['lastName'],
        $data['email'],
        $data['phone'] ?? null,
        $data['birthdate'] ?? null,
        $data['gender'] ?? null,
        $data['address'] ?? null,
        $studentId
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Personal information updated successfully'
    ]);
}

/**
 * Save academic information
 */
function saveAcademicInfo($db, $studentId, $data) {
    // Decode JSON if needed
    if (is_string($data)) {
        $data = json_decode($data, true);
    }
    
    $query = "UPDATE users SET 
        program = ?,
        year_level = ?,
        section = ?,
        enrollment_status = ?,
        updated_at = NOW()
        WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['program'] ?? null,
        $data['yearLevel'] ?? null,
        $data['section'] ?? null,
        $data['enrollmentStatus'] ?? 'active',
        $studentId
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Academic information updated successfully'
    ]);
}

/**
 * Change password
 */
function changePassword($db, $studentId, $data) {
    // Decode JSON if needed
    if (is_string($data)) {
        $data = json_decode($data, true);
    }
    
    if (empty($data['currentPassword']) || empty($data['newPassword'])) {
        throw new Exception('Current and new passwords are required');
    }
    
    // Get current password hash
    $query = "SELECT password FROM users WHERE id = ? LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$studentId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Verify current password
    if (!password_verify($data['currentPassword'], $user['password'])) {
        throw new Exception('Current password is incorrect');
    }
    
    // Validate new password strength
    if (strlen($data['newPassword']) < 8) {
        throw new Exception('New password must be at least 8 characters long');
    }
    
    // Hash new password
    $newPasswordHash = password_hash($data['newPassword'], PASSWORD_DEFAULT);
    
    // Update password
    $updateQuery = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([$newPasswordHash, $studentId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Password changed successfully'
    ]);
}

/**
 * Upload avatar
 */
function uploadAvatar($db, $studentId) {
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
    }
    
    $file = $_FILES['avatar'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File size must be less than 5MB');
    }
    
    // Create upload directory if not exists
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $studentId . '_' . time() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    // Delete old avatar if exists
    $oldAvatarQuery = "SELECT profile_picture FROM users WHERE id = ? LIMIT 1";
    $oldAvatarStmt = $db->prepare($oldAvatarQuery);
    $oldAvatarStmt->execute([$studentId]);
    $oldAvatar = $oldAvatarStmt->fetchColumn();
    
    if ($oldAvatar && $oldAvatar !== '/NewFolder/resources/img/default-avatar.png') {
        $oldAvatarPath = $_SERVER['DOCUMENT_ROOT'] . $oldAvatar;
        if (file_exists($oldAvatarPath)) {
            unlink($oldAvatarPath);
        }
    }
    
    // Update database
    $avatarUrl = '/NewFolder/uploads/avatars/' . $filename;
    $updateQuery = "UPDATE users SET profile_picture = ?, updated_at = NOW() WHERE id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([$avatarUrl, $studentId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Avatar uploaded successfully',
        'avatar_url' => $avatarUrl
    ]);
}

/**
 * Remove avatar
 */
function removeAvatar($db, $studentId) {
    // Get current avatar
    $query = "SELECT profile_picture FROM users WHERE id = ? LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$studentId]);
    $avatar = $stmt->fetchColumn();
    
    // Delete file if exists
    if ($avatar && $avatar !== '/NewFolder/resources/img/default-avatar.png') {
        $avatarPath = $_SERVER['DOCUMENT_ROOT'] . $avatar;
        if (file_exists($avatarPath)) {
            unlink($avatarPath);
        }
    }
    
    // Set to default avatar
    $defaultAvatar = '/NewFolder/resources/img/default-avatar.png';
    $updateQuery = "UPDATE users SET profile_picture = ?, updated_at = NOW() WHERE id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([$defaultAvatar, $studentId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Avatar removed successfully'
    ]);
}
?>
