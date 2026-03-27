<?php
// admin/backend/api/update_section.php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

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

    $sectionId = (int)($payload['id'] ?? 0);
    $name = trim($payload['name'] ?? '');
    $department = trim($payload['department'] ?? '');
    $status = strtolower(trim($payload['status'] ?? ''));

    if ($sectionId <= 0) {
        throw new InvalidArgumentException('Valid section ID is required.');
    }

    if ($name === '') {
        throw new InvalidArgumentException('Section name is required.');
    }

    if ($department === '') {
        throw new InvalidArgumentException('Department is required.');
    }

    $db = new Database();
    $pdo = $db->getConnection();

    // Check if section exists
    $checkStmt = $pdo->prepare("SELECT id, name, department FROM sections WHERE id = ?");
    $checkStmt->execute([$sectionId]);
    $section = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$section) {
        throw new InvalidArgumentException('Section not found.');
    }

    // Code from payload or fallback to Name - Department
    $code = trim($payload['code'] ?? "{$name} - {$department}");

    // Check for duplicate name or code (excluding current section)
    $duplicateCheck = $pdo->prepare(
        "SELECT id FROM sections WHERE (name = :name OR code = :code) AND id != :id LIMIT 1"
    );
    $duplicateCheck->execute([
        ':name' => $name,
        ':code' => $code,
        ':id' => $sectionId
    ]);
    $duplicateFound = $duplicateCheck->fetch(PDO::FETCH_ASSOC);
    
    if ($duplicateFound) {
        throw new InvalidArgumentException('Section name or code already exists. Please choose a unique value.');
    }

    // Build dynamic update in case status column exists
    $columnsStmt = $pdo->query('SHOW COLUMNS FROM sections');
    $availableColumns = [];
    foreach ($columnsStmt as $col) { $availableColumns[] = strtolower($col['Field']); }
    $sql = "UPDATE sections SET name = :name, department = :department, code = :code";
    $params = [ ':name' => $name, ':department' => $department, ':code' => $code, ':id' => $sectionId ];
    if (in_array('status', $availableColumns) && ($status === 'active' || $status === 'inactive')) {
        $sql .= ", status = :status";
        $params[':status'] = $status;
    }
    
    $sql .= " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Fetch updated section
    $fetchStmt = $pdo->prepare('SELECT * FROM sections WHERE id = ?');
    $fetchStmt->execute([$sectionId]);
    $updatedSection = $fetchStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    echo json_encode([
        'success' => true,
        'message' => 'Section updated successfully.',
        'data' => $updatedSection
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('update_section error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to update section.']);
}
?>
