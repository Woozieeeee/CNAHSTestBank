<?php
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

// Load database connection
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';

// Check if user is logged in and has admin privileges
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Authentication required. Please log in as admin.',
        'error_type' => 'authentication_required',
        'login_url' => '/NewFolder/login.php'
    ]);
    exit;
}

// Set timezone
date_default_timezone_set('Asia/Manila');

/**
 * Add a new pre-approved ID
 */
function addPreApprovedId(PDO $pdo, array $data): int {
    // Validate required fields
    if (empty($data['id_number'])) {
        throw new Exception('ID Number is required.');
    }
    
    // Validate user type
    $allowedTypes = ['student', 'faculty'];
    $userType = strtolower(trim($data['user_type'] ?? 'student'));
    if (!in_array($userType, $allowedTypes)) {
        $userType = 'student';
    }
    
    // Validate ID format if student
    if ($userType === 'student') {
        if (!preg_match('/^\d{2}-\d{5}$/', $data['id_number'])) {
            throw new Exception('Student ID must be in format: XX-XXXXX');
        }
    }
    
    // Validate Names
    if (empty($data['first_name'])) throw new Exception('First Name is required.');
    if (empty($data['last_name'])) throw new Exception('Last Name is required.');
    if (empty($data['middle_name'])) throw new Exception('Middle Name is required.');

    // Check if ID number already exists
    $stmt = $pdo->prepare("SELECT id FROM pre_approved_ids WHERE id_number = ? LIMIT 1");
    $stmt->execute([$data['id_number']]);
    if ($stmt->fetch()) {
        throw new Exception('ID Number already exists in pre-approved list.');
    }
    
    // Dynamically build insert based on available columns
    $checkCol = function(string $col) use ($pdo): bool {
        $safeCol = preg_replace('/[^a-zA-Z0-9_]/', '', $col);
        $stmt = $pdo->query("SHOW COLUMNS FROM pre_approved_ids LIKE '" . $safeCol . "'");
        return $stmt && ($stmt->fetch() !== false);
    };

    $columns = ['id_number'];
    $values  = [ $data['id_number'] ];

    if ($checkCol('user_type')) {
        $columns[] = 'user_type';
        $values[]  = $userType;
    } elseif ($checkCol('role')) {
        $columns[] = 'role';
        $values[]  = $userType;
    }

    foreach (['section_id','email','subject','first_name','middle_name','last_name'] as $opt) {
        if ($checkCol($opt)) {
            $columns[] = $opt;
            $values[]  = $data[$opt] ?? null;
        }
    }

    if ($checkCol('status')) {
        $columns[] = 'status';
        $values[]  = 'pending';
    }
    $hasCreatedAt = $checkCol('created_at');

    $colsSql = implode(', ', $columns) . ($hasCreatedAt ? ', created_at' : '');
    $placeholders = implode(', ', array_fill(0, count($columns), '?')) . ($hasCreatedAt ? ', NOW()' : '');
    $sql = "INSERT INTO pre_approved_ids ($colsSql) VALUES ($placeholders)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);
    
    return (int)$pdo->lastInsertId();
}

function getPreApprovedById(PDO $pdo, int $id): array {
    $stmt = $pdo->prepare('SELECT * FROM pre_approved_ids WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function updatePreApprovedId(PDO $pdo, array $data): void {
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) throw new Exception('Valid ID is required.');
    $idNumber = trim($data['id_number'] ?? '');
    
    // Allow user_type to be passed, default to student if not provided or invalid
    $allowedTypes = ['student', 'faculty'];
    $userType = strtolower(trim($data['user_type'] ?? 'student'));
    if (!in_array($userType, $allowedTypes)) {
        $userType = 'student';
    }

    if ($idNumber === '') throw new Exception('ID Number is required.');
    
    // Only validate format if it's a student
    if ($userType === 'student') {
        if (!preg_match('/^\d{2}-\d{5}$/', $idNumber)) throw new Exception('Student ID must be in format: XX-XXXXX');
    }

    $checkCol = function(string $col) use ($pdo): bool {
        $safe = preg_replace('/[^a-zA-Z0-9_]/','',$col);
        $res = $pdo->query("SHOW COLUMNS FROM pre_approved_ids LIKE '".$safe."'");
        return $res && ($res->fetch() !== false);
    };
    
    $sets = ['id_number = :id_number'];
    $params = [':id_number' => $idNumber, ':id' => $id];
    
    // Add optional fields update logic
    foreach (['first_name', 'middle_name', 'last_name'] as $field) {
        if ($checkCol($field)) {
            $sets[] = "$field = :$field";
            $params[":$field"] = $data[$field] ?? null;
        }
    }
    
    if ($checkCol('user_type')) { 
        $sets[] = 'user_type = :user_type'; 
        $params[':user_type'] = $userType; 
    } elseif ($checkCol('role')) { 
        $sets[] = 'role = :user_type'; 
        $params[':user_type'] = $userType; 
    }
    
    $sql = 'UPDATE pre_approved_ids SET '.implode(', ', $sets).' WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

/**
 * Delete a pre-approved ID
 */
function deletePreApprovedId(PDO $pdo, int $id): bool {
    // Confirm exists
    $check = $pdo->prepare('SELECT id FROM pre_approved_ids WHERE id = ?');
    $check->execute([$id]);
    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        return false;
    }
    $stmt = $pdo->prepare("DELETE FROM pre_approved_ids WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/**
 * Mark pre-approved ID as used
 */
function markPreApprovedAsUsed(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("UPDATE pre_approved_ids SET status = 'used' WHERE id = ?");
    $stmt->execute([$id]);
}

/**
 * Revert pre-approved ID to pending
 */
function revertPreApprovedToPending(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("UPDATE pre_approved_ids SET status = 'pending' WHERE id = ?");
    $stmt->execute([$id]);
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $actorId = $_SESSION['user_id'];
    
    try {
        switch ($action) {
            case 'add':
                $preApprovedId = addPreApprovedId($pdo, $_POST);
                echo json_encode([
                    'success' => true,
                    'message' => 'Pre-approved ID added successfully!',
                    'id' => $preApprovedId
                ]);
                break;
            case 'get':
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception('Invalid ID');
                $record = getPreApprovedById($pdo, $id);
                if (!$record) throw new Exception('Record not found');
                echo json_encode(['success' => true, 'data' => $record]);
                break;
            case 'update':
                updatePreApprovedId($pdo, $_POST);
                echo json_encode(['success' => true, 'message' => 'Pre-approved ID updated successfully']);
                break;
                
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    throw new Exception('Invalid ID');
                }
                $deleted = deletePreApprovedId($pdo, $id);
                if (!$deleted) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Record not found or already deleted',
                        'id' => $id
                    ]);
                } else {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Pre-approved ID deleted successfully!',
                        'id' => $id,
                        'deleted' => true
                    ]);
                }
                break;
                
            case 'mark_used':
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    throw new Exception('Invalid ID');
                }
                markPreApprovedAsUsed($pdo, $id);
                echo json_encode([
                    'success' => true,
                    'message' => 'Pre-approved ID marked as claimed!'
                ]);
                break;
                
            case 'revert_pending':
                $id = (int)($_POST['id'] ?? 0);
                $force = isset($_POST['force']) && $_POST['force'] === 'true';

                if ($id <= 0) {
                    throw new Exception('Invalid ID');
                }

                // Check for active user logic
                if (!$force) {
                    // Get ID Number
                    $stmt = $pdo->prepare("SELECT id_number FROM pre_approved_ids WHERE id = ?");
                    $stmt->execute([$id]);
                    $preId = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($preId) {
                        $idNumber = $preId['id_number'];
                        // Check users table
                        $uStmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE id_number = ? LIMIT 1");
                        $uStmt->execute([$idNumber]);
                        $activeUser = $uStmt->fetch(PDO::FETCH_ASSOC);

                        if ($activeUser) {
                            $fullName = htmlspecialchars($activeUser['first_name'] . ' ' . $activeUser['last_name']);
                            echo json_encode([
                                'success' => false,
                                'error_code' => 'ACTIVE_USER_EXISTS',
                                'message' => "User account '{$fullName}' is currently using this ID.",
                                'details' => "Reverting will allow a new registration, but the existing user account will remain active."
                            ]);
                            exit;
                        }
                    }
                }

                revertPreApprovedToPending($pdo, $id);
                echo json_encode([
                    'success' => true,
                    'message' => 'Pre-approved ID reverted to pending!'
                ]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    // Handle non-AJAX requests (form submissions)
    if (isset($_POST['action'])) {
        try {
            $action = $_POST['action'];
            
            switch ($action) {
                case 'add':
                    $preApprovedId = addPreApprovedId($pdo, $_POST);
                    header('Location: ../frontend/views/user_management.php?tab=preapproved&success=add');
                    break;
                case 'update':
                    updatePreApprovedId($pdo, $_POST);
                    header('Location: ../frontend/views/user_management.php?tab=preapproved&success=edit');
                    break;
                
                case 'delete':
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id > 0 && deletePreApprovedId($pdo, $id)) {
                        header('Location: ../frontend/views/user_management.php?tab=preapproved&success=delete');
                    } else {
                        header('Location: ../frontend/views/user_management.php?tab=preapproved&error=Delete failed');
                    }
                    break;
                    
                case 'mark_used':
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id > 0) {
                        markPreApprovedAsUsed($pdo, $id);
                    }
                    header('Location: ../frontend/views/user_management.php?tab=preapproved&success=mark_used');
                    break;
                    
                case 'revert_pending':
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id > 0) {
                        revertPreApprovedToPending($pdo, $id);
                    }
                    header('Location: ../frontend/views/user_management.php?tab=preapproved&success=revert_pending');
                    break;
                    
                default:
                    throw new Exception('Invalid action');
            }
        } catch (Exception $e) {
            $errorMessage = urlencode($e->getMessage());
            header('Location: ../frontend/views/user_management.php?tab=preapproved&error=' . $errorMessage);
        }
        exit;
    }
}
