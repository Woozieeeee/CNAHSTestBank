<?php
// admin/backend/api/create_section.php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

try {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $name = trim($payload['name'] ?? '');
    $code = trim($payload['code'] ?? '');
    $department = trim($payload['department'] ?? '');

    if ($name === '') {
        throw new InvalidArgumentException('Section name is required.');
    }
    
    if ($department === '') {
        throw new InvalidArgumentException('Department is required.');
    }

    $db = new Database();
    $pdo = $db->getConnection();

    // Auto-generate code if empty: "Name - Department"
    if ($code === '') {
        $code = $name . ' - ' . $department;
    }

    // Check for duplicates
    $duplicateCheck = $pdo->prepare("SELECT id FROM sections WHERE name = :name OR code = :code LIMIT 1");
    $duplicateCheck->execute([':name' => $name, ':code' => $code]);
    $duplicateFound = (bool)$duplicateCheck->fetch(PDO::FETCH_ASSOC);
    
    if ($duplicateFound) {
        throw new InvalidArgumentException('Section name or code already exists. Please choose a unique value.');
    }

    // Insert with department
    $stmt = $pdo->prepare("INSERT INTO sections (name, code, department) VALUES (:name, :code, :department)");
    $stmt->execute([':name' => $name, ':code' => $code, ':department' => $department]);

    $sectionId = (int)$pdo->lastInsertId();

    $sectionStmt = $pdo->prepare('SELECT * FROM sections WHERE id = ?');
    $sectionStmt->execute([$sectionId]);
    $section = $sectionStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    echo json_encode([
        'success' => true,
        'message' => 'Section created successfully.',
        'data' => $section
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('create_section error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to create section.']);
}
