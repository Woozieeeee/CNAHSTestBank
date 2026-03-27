<?php
// admin/backend/api/assign_section.php
// Assign or reassign a user (student/faculty) to a section

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

/* ------------------------------------------------------------------ */
/* 1. Admin authentication                                            */
/* ------------------------------------------------------------------ */
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

if (!isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['admin','super_admin'], true)) {
    http_response_code(401);
    echo json_encode(['success'=>false,'error'=>'Unauthorized']);
    exit;
}

/* ------------------------------------------------------------------ */
/* 2. Parse JSON / POST                                               */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

require_csrf();

$in         = json_decode(file_get_contents('php://input'), true) ?: $_POST;

// Check for Bulk Assignment
if (!empty($in['is_bulk']) && !empty($in['user_ids']) && is_array($in['user_ids'])) {
    $userIds    = array_map('intval', $in['user_ids']);
    $sectionId  = intval($in['section_id'] ?? 0);
    $userRole   = strtolower(trim($in['user_role'] ?? ''));

    if (!$sectionId || $userRole !== 'student') {
        http_response_code(400);
        echo json_encode(['success'=>false,'error'=>'Invalid bulk parameters. Only student bulk assignment is supported.']);
        exit;
    }

    try {
        $sectionStmt = $pdo->prepare("SELECT id, name FROM sections WHERE id = ?");
        $sectionStmt->execute([$sectionId]);
        $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);
        if (!$section) {
            http_response_code(404);
            echo json_encode(['success'=>false,'error'=>'Section not found']);
            exit;
        }

        $pdo->beginTransaction();
        $count = 0;
        $adminId = $_SESSION['user_id'] ?? null;
        
        $checkStmt = $pdo->prepare('SELECT 1 FROM section_students WHERE section_id = ? AND student_id = ? LIMIT 1');
        $insertStmt = $pdo->prepare("INSERT INTO section_students (section_id, student_id, status, assigned_by, assigned_at) VALUES (?, ?, 'active', ?, NOW())");

        foreach ($userIds as $uid) {
            if (!$uid) continue;
            // Verify user is student
            // (Optional: can optimize by checking all IDs in one query, but loop is acceptable for typical batch sizes)
            $uCheck = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $uCheck->execute([$uid]);
            $u = $uCheck->fetch(PDO::FETCH_ASSOC);
            if (!$u || $u['role'] !== 'student') continue;

            $checkStmt->execute([$sectionId, $uid]);
            if (!$checkStmt->fetch()) {
                $insertStmt->execute([$sectionId, $uid, $adminId]);
                $count++;
            }
        }

        if ($count > 0) {
             // Audit log
            $detail = "Bulk assigned $count students to section {$sectionId} ({$section['name']})";
            $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)")->execute([$adminId, 'bulk_assign_section', $detail]);
        }

        $pdo->commit();
        echo json_encode([
            'success' => true, 
            'message' => "Successfully assigned $count students to '{$section['name']}'"
        ]);
        exit;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('bulk_assign_section error: '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'error'=>'Bulk assignment failed']);
        exit;
    }
}

$userId     = intval($in['user_id'] ?? 0);
$sectionId  = intval($in['section_id'] ?? 0);
$userRole   = strtolower(trim($in['user_role'] ?? ''));

if (!$userId || !$sectionId || !in_array($userRole, ['student','faculty'], true)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Invalid parameters. Provide user_id, section_id, and user_role (student/faculty).']);
    exit;
}

/* ------------------------------------------------------------------ */
/* 3. Verify user and section exist                                   */
/* ------------------------------------------------------------------ */
try {
    $userStmt = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success'=>false,'error'=>'User not found']);
        exit;
    }

    $sectionStmt = $pdo->prepare("SELECT id, name FROM sections WHERE id = ?");
    $sectionStmt->execute([$sectionId]);
    $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$section) {
        http_response_code(404);
        echo json_encode(['success'=>false,'error'=>'Section not found']);
        exit;
    }

    /* ------------------------------------------------------------------ */
    /* 4. Assign to section                                               */
    /* ------------------------------------------------------------------ */
    $pdo->beginTransaction();

    if ($userRole === 'student') {
        // Allow multiple section memberships (GC-style). Avoid duplicates.
        $exists = $pdo->prepare('SELECT 1 FROM section_students WHERE section_id = ? AND student_id = ? LIMIT 1');
        $exists->execute([$sectionId, $userId]);
        if (!$exists->fetch()) {
            $stmt = $pdo->prepare(
                "INSERT INTO section_students (section_id, student_id, status, assigned_by, assigned_at)
                 VALUES (?, ?, 'active', ?, NOW())"
            );
            $stmt->execute([$sectionId, $userId, $_SESSION['user_id'] ?? null]);
        }
        
    } elseif ($userRole === 'faculty') {
        // Enforce ONE adviser per section rule
        $checkAdviser = $pdo->prepare('
            SELECT u.first_name, u.last_name, sf.faculty_id 
            FROM section_faculty sf
            JOIN users u ON u.id = sf.faculty_id
            WHERE sf.section_id = ? AND sf.status = "active"
        ');
        $checkAdviser->execute([$sectionId]);
        $currentAdviser = $checkAdviser->fetch(PDO::FETCH_ASSOC);

        if ($currentAdviser) {
            // If the section already has an adviser
            if ($currentAdviser['faculty_id'] != $userId) {
                // It's a different person
                $adviserName = $currentAdviser['first_name'] . ' ' . $currentAdviser['last_name'];
                http_response_code(400);
                echo json_encode([
                    'success' => false, 
                    'error' => "This section already has an adviser: $adviserName. Only one adviser per section is allowed."
                ]);
                $pdo->rollBack();
                exit;
            }
            // If it's the same person, we just continue (idempotent)
        } else {
            // Check if this faculty is already advising ANOTHER section
            // "advisory should not be the same section" -> Faculty can only have one advisory section
            $checkFaculty = $pdo->prepare('
                SELECT s.name as section_name, sf.section_id
                FROM section_faculty sf
                JOIN sections s ON s.id = sf.section_id
                WHERE sf.faculty_id = ? AND sf.status = "active"
            ');
            $checkFaculty->execute([$userId]);
            $existingSection = $checkFaculty->fetch(PDO::FETCH_ASSOC);

            if ($existingSection && $existingSection['section_id'] != $sectionId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => "This faculty is already an adviser for section '{$existingSection['section_name']}'. A faculty can only advise one section."
                ]);
                $pdo->rollBack();
                exit;
            }

            // No adviser yet, proceed to assign
            $stmt = $pdo->prepare(
                "INSERT INTO section_faculty (section_id, faculty_id, status, assigned_by, assigned_at)
                 VALUES (?, ?, 'active', ?, NOW())"
            );
            $stmt->execute([$sectionId, $userId, $_SESSION['user_id'] ?? null]);
        }
    }

    // Audit log
    $detail = "Assigned {$userRole} ID {$userId} to section {$sectionId} ({$section['name']})";
    $pdo->prepare(
        "INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)"
    )->execute([$_SESSION['user_id'], 'assign_section', $detail]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => ucfirst($userRole) . " assigned to section '{$section['name']}' successfully"
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('assign_section error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Failed to assign section: ' . $e->getMessage()]);
}
