<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
ob_start();

session_name('admin_session');
session_start();

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../vendor/autoload.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'], true)) {
    http_response_code(401);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

require_csrf();

$mode = strtolower(trim($_POST['mode'] ?? 'preview'));
if (!in_array($mode, ['preview', 'import'], true)) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Invalid mode. Expected preview or import.']);
    exit();
}

if (empty($_FILES['file']) || !isset($_FILES['file']['tmp_name'])) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'No file uploaded.']);
    exit();
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'File upload failed.']);
    exit();
}

$maxBytes = 2 * 1024 * 1024; // 2 MB
if ($file['size'] > $maxBytes) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'File exceeds 2 MB limit.']);
    exit();
}

$originalName = $file['name'] ?? 'upload';
$tmpPath = $file['tmp_name'];
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$allowedExtensions = ['csv', 'xlsx', 'xls'];

if (!in_array($extension, $allowedExtensions, true)) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Unsupported file type. Please upload a CSV or Excel file.']);
    exit();
}

if (in_array($extension, ['xlsx', 'xls'], true) && !class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
    http_response_code(400);
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Excel parsing requires PhpSpreadsheet. Install it via Composer (composer require phpoffice/phpspreadsheet) or upload a CSV file using the provided template.'
    ]);
    exit();
}

try {
    global $pdo;
    $rows = parseUploadedFile($tmpPath, $extension);

    $evaluation = evaluateRows($rows, $pdo);
    $processedRows = $evaluation['rows'];
    $summary = $evaluation['summary'];

    if ($mode === 'import') {
        $importResult = importRows($processedRows, $pdo, $originalName);
        $processedRows = $importResult['rows'];
        $summary['inserted'] = $importResult['inserted'];
        $summary['skipped'] = $importResult['skipped'];
    }

    if (!isset($summary['inserted'])) {
        $summary['inserted'] = 0;
    }
    if (!isset($summary['skipped'])) {
        $summary['skipped'] = 0;
    }

    ob_clean();
    echo json_encode([
        'success' => true,
        'mode' => $mode,
        'summary' => $summary,
        'rows' => array_map(static function ($row) {
            $publicRow = $row;
            unset($publicRow['_section_id']);
            return $publicRow;
        }, $processedRows),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage() ?: 'Bulk import failed unexpectedly.'
    ]);
}

ob_end_flush();
exit();

function parseUploadedFile(string $path, string $extension): array
{
    if ($extension === 'csv') {
        return parseCsvFile($path);
    }

    return parseSpreadsheetFile($path);
}

function parseCsvFile(string $path): array
{
    $rows = [];
    $handle = fopen($path, 'rb');
    if (!$handle) {
        throw new RuntimeException('Unable to read uploaded file.');
    }

    $headerMap = [];
    $lineNumber = 0;

    while (($data = fgetcsv($handle)) !== false) {
        $lineNumber++;
        if ($lineNumber === 1) {
            $headerMap = buildHeaderMap($data);
            validateRequiredHeaders($headerMap);
            continue;
        }

        $assoc = mapRowData($data, $headerMap);
        if (isRowEmpty($assoc)) {
            continue;
        }
        $assoc['_row_number'] = $lineNumber;
        $rows[] = $assoc;
    }

    fclose($handle);
    return $rows;
}

function parseSpreadsheetFile(string $path): array
{
    $rows = [];
    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
    } catch (Throwable $e) {
        throw new RuntimeException('Unable to read Excel file: ' . $e->getMessage());
    }

    $sheet = $spreadsheet->getActiveSheet();
    $headerMap = [];
    $lineNumber = 0;

    foreach ($sheet->toArray(null, true, true, true) as $rowIndex => $rowData) {
        $lineNumber++;
        $rowValues = array_values($rowData);
        if ($lineNumber === 1) {
            $headerMap = buildHeaderMap($rowValues);
            validateRequiredHeaders($headerMap);
            continue;
        }

        $assoc = mapRowData($rowValues, $headerMap);
        if (isRowEmpty($assoc)) {
            continue;
        }
        $assoc['_row_number'] = $rowIndex;
        $rows[] = $assoc;
    }

    return $rows;
}

function buildHeaderMap(array $headers): array
{
    $map = [];
    $dictionary = [
        'id number' => 'id_number',
        'id' => 'id_number',
        'id_number' => 'id_number',
        'user type' => 'user_type',
        'type' => 'user_type',
        'user_type' => 'user_type',
        'section code' => 'section_code',
        'section' => 'section_code',
        'section_code' => 'section_code',
        'first name' => 'first_name',
        'firstname' => 'first_name',
        'first' => 'first_name',
        'first_name' => 'first_name',
        'middle name' => 'middle_name',
        'middlename' => 'middle_name',
        'middle' => 'middle_name',
        'middle_name' => 'middle_name',
        'last name' => 'last_name',
        'lastname' => 'last_name',
        'last' => 'last_name',
        'last_name' => 'last_name',
        'email' => 'email',
        'email address' => 'email',
        'email_address' => 'email',
    ];

    foreach ($headers as $index => $header) {
        $normalized = normalizeHeader($header);
        if ($normalized === '') {
            continue;
        }
        if (isset($dictionary[$normalized])) {
            $map[$index] = $dictionary[$normalized];
        }
    }

    return $map;
}

function normalizeHeader(?string $value): string
{
    $value = $value ?? '';
    $value = trim(strtolower($value));
    $value = preg_replace('/\s+/', ' ', $value);
    return $value;
}

function validateRequiredHeaders(array $headerMap): void
{
    $required = ['id_number', 'user_type', 'section_code'];
    $found = array_values(array_unique($headerMap));
    foreach ($required as $requiredKey) {
        if (!in_array($requiredKey, $found, true)) {
            throw new RuntimeException('Missing required column: ' . $requiredKey);
        }
    }
}

function mapRowData(array $rowValues, array $headerMap): array
{
    $assoc = [
        'id_number' => '',
        'user_type' => '',
        'section_code' => '',
        'first_name' => '',
        'middle_name' => '',
        'last_name' => '',
        'email' => '',
    ];

    foreach ($headerMap as $index => $key) {
        if (!array_key_exists($index, $rowValues)) {
            continue;
        }
        $assoc[$key] = trim((string)$rowValues[$index]);
    }

    return $assoc;
}

function isRowEmpty(array $row): bool
{
    foreach ($row as $key => $value) {
        if ($key === '_row_number') {
            continue;
        }
        if ($value !== '' && $value !== null) {
            return false;
        }
    }
    return true;
}

function evaluateRows(array $rows, PDO $pdo): array
{
    $summary = [
        'total' => 0,
        'valid' => 0,
        'invalid' => 0,
    ];
    $results = [];

    $sections = loadSections($pdo);
    $seen = [];
    $checkStmt = $pdo->prepare('SELECT id_number FROM pre_approved_ids WHERE id_number = ? LIMIT 1');

    foreach ($rows as $row) {
        $summary['total']++;
        $errors = [];

        $idNumberRaw = $row['id_number'] ?? '';
        $idNumber = normalizeIdNumber($idNumberRaw);
        $userTypeRaw = $row['user_type'] ?? '';
        $userType = strtolower(trim($userTypeRaw));
        $sectionCodeRaw = $row['section_code'] ?? '';
        $sectionCode = trim($sectionCodeRaw);

        if ($idNumber === '') {
            $errors[] = 'ID Number is required';
        }

        // Only student type is allowed
        if ($userType === '') {
            $errors[] = 'User Type is required';
        } elseif ($userType !== 'student') {
            $errors[] = 'Only Student type is allowed';
        }

        if ($sectionCode === '') {
            $errors[] = 'Section Code is required';
        }

        if (!$errors) {
            if ($userType === 'student') {
                if (!preg_match('/^\d{2}-\d{5}$/', $idNumber)) {
                    $errors[] = 'Student ID must follow NN-NNNNN format';
                }
            }
        }

        $sectionMeta = null;
        if (!$errors) {
            $sectionKey = strtolower($sectionCode);
            if (isset($sections[$sectionKey])) {
                $sectionMeta = $sections[$sectionKey];
            } else {
                $errors[] = 'Section does not exist';
            }
        }

        if (!$errors) {
            $idKey = strtolower($idNumber);
            if (isset($seen[$idKey])) {
                $errors[] = 'Duplicate ID number in upload (row ' . $seen[$idKey] . ')';
            } else {
                $seen[$idKey] = $row['_row_number'] ?? null;
            }
        }

        if (!$errors) {
            $checkStmt->execute([$idNumber]);
            if ($checkStmt->fetchColumn()) {
                $errors[] = 'ID already exists in pre-approvals';
            }
        }

        if ($errors) {
            $summary['invalid']++;
        } else {
            $summary['valid']++;
        }

        $results[] = [
            'row_number' => $row['_row_number'] ?? null,
            'id_number' => $idNumber,
            'user_type' => 'student',
            'section_code' => $sectionCode,
            'first_name' => $row['first_name'] ?? '',
            'middle_name' => $row['middle_name'] ?? '',
            'last_name' => $row['last_name'] ?? '',
            'email' => $row['email'] ?? '',
            '_section_id' => $sectionMeta['id'] ?? null,
            'section_name' => $sectionMeta['name'] ?? null,
            'status' => $errors ? 'invalid' : 'valid',
            'message' => $errors ? implode('; ', $errors) : 'Ready to import',
        ];
    }

    return [
        'summary' => $summary,
        'rows' => $results,
    ];
}

function loadSections(PDO $pdo): array
{
    $sections = [];
    try {
        $stmt = $pdo->query('SELECT id, code, name FROM sections');
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $key = strtolower(trim((string)$row['code']));
            if ($key === '') {
                continue;
            }
            $sections[$key] = $row;
        }
    } catch (PDOException $e) {
        throw new RuntimeException('Sections table not available. Please run the latest migrations.');
    }

    return $sections;
}

function importRows(array $rows, PDO $pdo, string $originalName): array
{
    $inserted = 0;
    $skipped = 0;
    ensurePreApprovedColumns($pdo);

    foreach ($rows as &$row) {
        if ($row['status'] !== 'valid') {
            $skipped++;
            continue;
        }

        try {
            $inserted += insertPreApprovedRow($pdo, $row) ? 1 : 0;
            $row['status'] = 'imported';
            $row['message'] = 'Imported';
        } catch (PDOException $e) {
            $skipped++;
            if ((int)$e->getCode() === 23000 || stripos($e->getMessage(), 'duplicate') !== false) {
                $row['status'] = 'skipped';
                $row['message'] = 'Duplicate detected during import';
            } else {
                $row['status'] = 'error';
                $row['message'] = 'Database error during import';
            }
        } catch (Exception $e) {
            $skipped++;
            $row['status'] = 'error';
            $row['message'] = $e->getMessage();
        }
    }
    unset($row);

    logImportSummary($pdo, $originalName, $inserted, $skipped);

    return [
        'rows' => $rows,
        'inserted' => $inserted,
        'skipped' => $skipped,
    ];
}

function ensurePreApprovedColumns(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $columns = [
        'section_id' => 'BIGINT(20) UNSIGNED NULL AFTER `type`',
        'first_name' => 'VARCHAR(100) NULL AFTER `section_id`',
        'middle_name' => 'VARCHAR(100) NULL AFTER `first_name`',
        'last_name' => 'VARCHAR(100) NULL AFTER `middle_name`',
        'email' => 'VARCHAR(255) NULL AFTER `last_name`',
    ];

    foreach ($columns as $column => $definition) {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
            $stmt->execute(['pre_approved_ids', $column]);
            $exists = (int)$stmt->fetchColumn() > 0;
            if (!$exists) {
                $pdo->exec("ALTER TABLE pre_approved_ids ADD COLUMN `{$column}` {$definition}");
            }
        } catch (Exception $e) {
            // ignore schema adjustments failures
        }
    }

    $ensured = true;
}

function insertPreApprovedRow(PDO $pdo, array $row): bool
{
    $createdBy = AuthMiddleware::getCurrentUserId();

    $insertSql = 'INSERT INTO pre_approved_ids (id_number, type, section_id, first_name, middle_name, last_name, email, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    try {
        $stmt = $pdo->prepare($insertSql);
        return $stmt->execute([
            $row['id_number'],
            'student',
            $row['_section_id'] ?: null,
            $row['first_name'] ?: null,
            $row['middle_name'] ?: null,
            $row['last_name'] ?: null,
            $row['email'] ?: null,
            $createdBy,
        ]);
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'unknown column') !== false) {
            $fallbackSql = 'INSERT INTO pre_approved_ids (id_number, type, section_id, created_by) VALUES (?, ?, ?, ?)';
            $stmt = $pdo->prepare($fallbackSql);
            return $stmt->execute([
                $row['id_number'],
                'student',
                $row['_section_id'] ?: null,
                $createdBy,
            ]);
        }
        throw $e;
    }
}

function logImportSummary(PDO $pdo, string $fileName, int $inserted, int $skipped): void
{
    if ($inserted === 0 && $skipped === 0) {
        return;
    }

    $description = sprintf(
        'Bulk import "%s": inserted %d, skipped %d',
        $fileName,
        $inserted,
        $skipped
    );

    try {
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, description) VALUES (?, ?, ?)');
        $stmt->execute([
            AuthMiddleware::getCurrentUserId(),
            'bulk_pre_approved_import',
            $description,
        ]);
    } catch (Exception $e) {
        // ignore logging issues
    }
}

function normalizeIdNumber(string $value): string
{
    return trim($value);
}
