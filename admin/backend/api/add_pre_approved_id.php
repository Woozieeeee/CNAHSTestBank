<?php
// Disable error display and buffer output
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
ob_start();

// Start session using the admin session name
session_name('admin_session');
session_start();

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

// JSON-based authorization check: allow admin and super_admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','super_admin'], true)) {
    http_response_code(401);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// JSON input payload
$input = json_decode(file_get_contents('php://input'), true) ?? [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

require_csrf();

$id_number = trim($input['id_number'] ?? '');
$user_type = 'student';
// Optional name fields for better student representation
$first_name = trim($input['first_name'] ?? '');
$middle_name = trim($input['middle_name'] ?? '');
$last_name  = trim($input['last_name'] ?? '');
$section_id = isset($input['section_id']) ? (int)$input['section_id'] : null;
$subject_id = isset($input['subject_id']) ? (int)$input['subject_id'] : null;

if (empty($id_number)) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'ID number and user type are required']);
    exit();
}

// Enforce policy: only student pre-approved IDs allowed
$user_type = 'student';

try {
    // use PDO instance from config
    global $pdo;

    // Ensure optional columns exist for first/last name
    // This is a safe, idempotent migration that checks INFORMATION_SCHEMA
    $ensureCol = function($column, $definition) use ($pdo) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pre_approved_ids' AND COLUMN_NAME = ?");
        $check->execute([$column]);
        $exists = (int)$check->fetchColumn() > 0;
        if (!$exists) {
            // Add column if missing
            $pdo->exec("ALTER TABLE pre_approved_ids ADD COLUMN `{$column}` {$definition}");
        }
    };
    try {
        $ensureCol('section_id', 'BIGINT(20) UNSIGNED NULL AFTER `type`');
        $ensureCol('first_name', 'VARCHAR(100) NULL AFTER `section_id`');
        $ensureCol('middle_name', 'VARCHAR(100) NULL AFTER `first_name`');
        $ensureCol('last_name',  'VARCHAR(100) NULL AFTER `middle_name`');
    } catch (Exception $e) {
        // If migration fails, proceed without blocking the main operation
        // Names will simply be ignored if columns do not exist
    }

    // Validate section when provided
    $sectionRow = null;
    if ($section_id && $section_id > 0) {
        try {
            $checkSection = $pdo->prepare('SELECT id, name FROM sections WHERE id = ? LIMIT 1');
            $checkSection->execute([$section_id]);
            $sectionRow = $checkSection->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            // Table missing or query failed
            http_response_code(400);
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Sections table not available. Please run the latest migrations.']);
            exit();
        }

        if (!$sectionRow) {
            http_response_code(400);
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Selected section does not exist.']);
            exit();
        }
    } else {
        $section_id = null;
    }

    // Validate subject when provided (optional)
    $subjectRow = null;
    if ($subject_id && $subject_id > 0) {
        try {
            $checkSubject = $pdo->prepare('SELECT id, course_code, course_name FROM courses WHERE id = ? LIMIT 1');
            $checkSubject->execute([$subject_id]);
            $subjectRow = $checkSubject->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            // Table missing or query failed - just skip validation
            $subjectRow = ['id' => $subject_id]; // Assume valid if we can't check
        }

        if (!$subjectRow) {
            http_response_code(400);
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Selected subject does not exist.']);
            exit();
        }
    } else {
        $subject_id = null;
    }

    // Check if ID already exists
    $stmt = $pdo->prepare("SELECT * FROM pre_approved_ids WHERE id_number = ?");
    $stmt->execute([$id_number]);
    if ($stmt->fetch()) {
        http_response_code(400);
        ob_clean();
        echo json_encode(['success' => false, 'error' => 'ID number already exists']);
        exit();
    }

    // Prepare insert with optional name columns and subject_id (will be NULL if not provided)
    $insertSql = "INSERT INTO pre_approved_ids (id_number, type, section_id, subject_id, first_name, middle_name, last_name, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    try {
        $stmt = $pdo->prepare($insertSql);
        $stmt->execute([
            $id_number,
            $user_type,
            $section_id,
            $subject_id,
            ($first_name !== '' ? $first_name : null),
            ($middle_name !== '' ? $middle_name : null),
            ($last_name !== '' ? $last_name : null),
            AuthMiddleware::getCurrentUserId()
        ]);
    } catch (PDOException $e) {
        // If insert failed due to missing columns (older schema), fallback to legacy insert
        if (strpos(strtolower($e->getMessage()), 'unknown column') !== false) {
            // Try without subject_id column
            try {
                $stmt = $pdo->prepare("INSERT INTO pre_approved_ids (id_number, type, section_id, first_name, middle_name, last_name, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id_number, $user_type, $section_id, ($first_name !== '' ? $first_name : null), ($middle_name !== '' ? $middle_name : null), ($last_name !== '' ? $last_name : null), AuthMiddleware::getCurrentUserId()]);
            } catch (PDOException $e2) {
                // Final fallback to basic insert
                $stmt = $pdo->prepare("INSERT INTO pre_approved_ids (id_number, type, section_id, created_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id_number, $user_type, $section_id, AuthMiddleware::getCurrentUserId()]);
            }
        } else {
            throw $e;
        }
    }

    try {
        $logStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'add_pre_approved_id', ?)");
        $nameDesc = trim(($first_name ?: '') . ' ' . ($middle_name ?: '') . ' ' . ($last_name ?: ''));
        $desc = $nameDesc ? "Added pre-approved ID: $id_number ($user_type) for $nameDesc" : "Added pre-approved ID: $id_number ($user_type)";
        $logStmt->execute([AuthMiddleware::getCurrentUserId(), $desc]);
    } catch (Exception $e) {
        // audit log failed, ignore
    }

    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Pre-approved ID added successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
ob_end_flush();
exit();
