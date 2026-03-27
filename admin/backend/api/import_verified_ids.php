<?php
// admin/backend/api/import_verified_ids.php
// Import pre-approved/verified student IDs from CSV data

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

AuthMiddleware::requireRole(['admin', 'super_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_csrf();

$input = json_decode(file_get_contents('php://input'), true);
if (empty($input['rows']) || !is_array($input['rows'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid data format']);
    exit;
}

$rows = $input['rows'];
$results = [
    'success' => 0,
    'failed' => 0,
    'duplicate' => 0,
    'errors' => []
];

try {
    $pdo->beginTransaction();

    // Prepare statements
    $checkStmt = $pdo->prepare("SELECT 1 FROM pre_approved_ids WHERE id_number = ? LIMIT 1");
    
    // Updated insert statement to include name fields
    $insertStmt = $pdo->prepare("INSERT INTO pre_approved_ids (id_number, first_name, middle_name, last_name, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
    $adminId = $_SESSION['user_id'] ?? null;

    foreach ($rows as $index => $row) {
        // Skip empty rows or header
        if (count($row) < 1) continue;
        
        $idNumber = trim($row[0]);
        
        // Simple header check
        if (stripos($idNumber, 'ID') !== false && stripos($idNumber, 'Number') !== false) {
            continue; 
        }
        
        if (empty($idNumber)) continue;

        // Get Full Name (Required)
        $fullName = isset($row[1]) ? trim($row[1]) : '';
        
        if (empty($fullName)) {
            $results['failed']++;
            $results['errors'][] = "Row " . ($index + 1) . ": Missing full name for ID $idNumber";
            continue;
        }

        // Parse Full Name
        // Check for "Last, First Middle" format (comma separated)
        if (strpos($fullName, ',') !== false) {
            $commaParts = explode(',', $fullName);
            $lastName = trim($commaParts[0]);
            $rest = trim($commaParts[1] ?? '');
            
            // Split rest into First and Middle
            $restParts = preg_split('/\s+/', $rest);
            if (count($restParts) > 0) {
                $firstName = $restParts[0];
                $middleName = implode(' ', array_slice($restParts, 1));
            } else {
                $firstName = $rest;
            }
        } else {
            // Standard "First Middle Last" format (space separated)
            $parts = preg_split('/\s+/', $fullName);
            $firstName = '';
            $middleName = '';
            $lastName = '';

            $count = count($parts);
            if ($count == 1) {
                $firstName = $parts[0];
                $lastName = '.'; // Placeholder to satisfy requirement if strict, or empty
            } elseif ($count == 2) {
                $firstName = $parts[0];
                $lastName = $parts[1];
            } else {
                $firstName = $parts[0];
                $lastName = array_pop($parts);
                // Middle name is everything in between
                $middleName = implode(' ', array_slice($parts, 1));
            }
        }

        // Check duplicate
        $checkStmt->execute([$idNumber]);
        if ($checkStmt->fetch()) {
            $results['duplicate']++;
            continue; // Skip duplicates silently or count them
        }

        // Insert with names
        if ($insertStmt->execute([$idNumber, $firstName, $middleName, $lastName])) {
            $results['success']++;
        } else {
            $results['failed']++;
            $results['errors'][] = "Row " . ($index + 1) . ": Failed to insert $idNumber";
        }
    }

    // Log action
    if ($results['success'] > 0) {
        $detail = "Imported {$results['success']} verified IDs via CSV";
        $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)")->execute([$adminId, 'import_verified_ids', $detail]);
    }

    $pdo->commit();
    
    $msg = "Imported {$results['success']} IDs.";
    if ($results['duplicate'] > 0) {
        $msg .= " Skipped {$results['duplicate']} duplicates.";
    }
    if ($results['failed'] > 0) {
        $msg .= " Failed: {$results['failed']}.";
    }

    echo json_encode([
        'success' => true,
        'message' => $msg,
        'details' => $results
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
