<?php
/**
 * Upload Evidence API
 * Handles screenshot uploads for exam violations
 */

header('Content-Type: application/json');
// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Ensure user is authenticated
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check for file upload
if (!isset($_FILES['screenshot']) || $_FILES['screenshot']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No screenshot provided']);
    exit;
}

$file = $_FILES['screenshot'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file type']);
    exit;
}

// Create storage directory if it doesn't exist
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/uploads/evidence/' . date('Y-m-d') . '/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
$filename = uniqid('evid_', true) . '.' . $extension;
$filepath = $uploadDir . $filename;
$publicUrl = '/NewFolder/uploads/evidence/' . date('Y-m-d') . '/' . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode([
        'success' => true, 
        'url' => $publicUrl,
        'path' => $filepath // Internal use only
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
}
