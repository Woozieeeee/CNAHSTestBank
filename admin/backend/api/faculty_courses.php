<?php
// admin/backend/api/faculty_courses.php
// Manage faculty-course assignments. Admin/Super Admin only.

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';

// ----------------------------------------------------------------------------
// Enhanced Auth & Validation
// ----------------------------------------------------------------------------
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Enhanced role validation with detailed error messages
if (!isset($_SESSION['role'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required. Please log in.']);
    exit;
}

if (!in_array($_SESSION['role'], ['admin', 'super_admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied. Admin or Super Admin role required.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    global $pdo;

    // Enhanced table existence check with detailed error messages
    $requiredTables = ['users', 'courses', 'faculty_courses'];
    foreach ($requiredTables as $tbl) {
        try { 
            $pdo->query("SELECT 1 FROM {$tbl} LIMIT 1"); 
        }
        catch (\Throwable $e) {
            http_response_code(412);
            echo json_encode([
                'success' => false, 
                'error' => "Database configuration error: Missing required table '{$tbl}'. Please run database migrations.",
                'details' => "Contact your system administrator to run the database setup scripts."
            ]);
            exit;
        }
    }

    if ($method === 'GET') {
        $facultyId = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : 0;
        
        // Enhanced faculty ID validation
        if ($facultyId <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid faculty ID',
                'details' => 'faculty_id must be a positive integer greater than 0'
            ]);
            exit;
        }
        
        // Enhanced faculty validation with detailed error messages
        $st = $pdo->prepare('SELECT id, role, username, first_name, last_name FROM users WHERE id = ? LIMIT 1');
        $st->execute([$facultyId]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        
        if (!$u) {
            http_response_code(404);
            echo json_encode([
                'success' => false, 
                'error' => 'Faculty not found',
                'details' => "No user exists with ID {$facultyId}"
            ]);
            exit;
        }
        
        if (strtolower($u['role'] ?? '') !== 'faculty') {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid faculty role',
                'details' => "User {$u['username']} (ID: {$facultyId}) has role '{$u['role']}', not 'faculty'"
            ]);
            exit;
        }

        // Enhanced query with additional course details
        $q = $pdo->prepare('
            SELECT 
                c.id, 
                c.course_code, 
                c.course_name, 
                c.credits,
                fc.status,
                fc.semester,
                fc.academic_year,
                fc.updated_at
            FROM faculty_courses fc 
            JOIN courses c ON c.id = fc.course_id 
            WHERE fc.faculty_id = ? AND fc.status = "active"
            ORDER BY c.course_code ASC, c.course_name ASC
        ');
        $q->execute([$facultyId]);
        $items = $q->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $ids = array_map('intval', array_column($items, 'id'));
        
        echo json_encode([
            'success' => true, 
            'count' => count($items), 
            'faculty_name' => trim($u['first_name'] . ' ' . $u['last_name']),
            'items' => $items, 
            'ids' => $ids
        ]);
        exit;
    }

    // Parse JSON for write methods
    $inRaw = file_get_contents('php://input');
    $in = json_decode($inRaw, true) ?: [];

    if ($method === 'POST') {
        // Enhanced input validation
        $facultyId = (int)($in['faculty_id'] ?? 0);
        $courseIds = $in['course_ids'] ?? [];
        
        // Validate faculty_id
        if ($facultyId <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid faculty ID',
                'details' => 'faculty_id must be a positive integer greater than 0'
            ]);
            exit;
        }
        
        // Validate course_ids array
        if (!is_array($courseIds)) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid course_ids format',
                'details' => 'course_ids must be an array of course IDs'
            ]);
            exit;
        }
        
        // Process and validate course IDs
        $courseIds = array_values(array_unique(array_filter(array_map('intval', $courseIds), function($v){ return $v > 0; })));
        
        // Validate faculty exists and has correct role
        $st = $pdo->prepare('SELECT id, role, username, first_name, last_name FROM users WHERE id = ? LIMIT 1');
        $st->execute([$facultyId]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        
        if (!$u) {
            http_response_code(404);
            echo json_encode([
                'success' => false, 
                'error' => 'Faculty not found',
                'details' => "No user exists with ID {$facultyId}"
            ]);
            exit;
        }
        
        if (strtolower($u['role'] ?? '') !== 'faculty') {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid faculty role',
                'details' => "User {$u['username']} (ID: {$facultyId}) has role '{$u['role']}', not 'faculty'"
            ]);
            exit;
        }

        // Validate courses if any are provided
        if (!empty($courseIds)) {
            $ph = implode(',', array_fill(0, count($courseIds), '?'));
            $chk = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE id IN ($ph)");
            $chk->execute($courseIds);
            $foundCourses = $chk->fetchAll(PDO::FETCH_ASSOC);
            $found = array_map('intval', array_column($foundCourses, 'id'));
            sort($found); $expect = $courseIds; sort($expect);
            
            if ($found !== $expect) {
                $invalidIds = array_diff($expect, $found);
                http_response_code(400);
                echo json_encode([
                    'success' => false, 
                    'error' => 'Invalid course IDs',
                    'details' => 'One or more course IDs do not exist: ' . implode(', ', $invalidIds),
                    'invalid_ids' => array_values($invalidIds)
                ]);
                exit;
            }
        }

        try {
            $pdo->beginTransaction();
            
            // Get current assignments for audit logging
            $currentStmt = $pdo->prepare('SELECT c.course_code, c.course_name FROM faculty_courses fc JOIN courses c ON c.id = fc.course_id WHERE fc.faculty_id = ?');
            $currentStmt->execute([$facultyId]);
            $currentCourses = $currentStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Replace semantics: delete then insert
            $pdo->prepare('DELETE FROM faculty_courses WHERE faculty_id = ?')->execute([$facultyId]);
            
            if (!empty($courseIds)) {
                $ins = $pdo->prepare('INSERT INTO faculty_courses (faculty_id, course_id, status, updated_at) VALUES (?, ?, "active", NOW())');
                foreach ($courseIds as $cid) {
                    $ins->execute([$facultyId, (int)$cid]);
                }
                
                // AUTOMATIC REMOVAL: Remove from sections where faculty is assigned to a subject NOT in the new list
                // Create placeholders for NOT IN clause
                $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
                $cleanupParams = array_merge([$facultyId], $courseIds);
                $cleanupStmt = $pdo->prepare("DELETE FROM section_faculty WHERE faculty_id = ? AND course_id NOT IN ($placeholders)");
                $cleanupStmt->execute($cleanupParams);
            } else {
                // If no courses assigned, remove from ALL sections
                $cleanupStmt = $pdo->prepare("DELETE FROM section_faculty WHERE faculty_id = ?");
                $cleanupStmt->execute([$facultyId]);
            }
            
            $pdo->commit();
            
            // Prepare success response with details
            $response = [
                'success' => true, 
                'message' => 'Assignments updated successfully',
                'faculty_name' => trim($u['first_name'] . ' ' . $u['last_name']),
                'assigned_count' => count($courseIds),
                'previous_count' => count($currentCourses)
            ];
            
            if (!empty($courseIds)) {
                $courseNames = array_map(function($course) {
                    return $course['course_code'] . ' - ' . $course['course_name'];
                }, $foundCourses);
                $response['assigned_courses'] = $courseNames;
            }
            
            echo json_encode($response);
            
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        exit;
    }

    if ($method === 'DELETE') {
        $facultyId = (int)($in['faculty_id'] ?? 0);
        $courseId  = (int)($in['course_id']  ?? 0);
        
        // Enhanced validation for DELETE requests
        if ($facultyId <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid faculty ID',
                'details' => 'faculty_id must be a positive integer greater than 0'
            ]);
            exit;
        }
        
        if ($courseId <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid course ID',
                'details' => 'course_id must be a positive integer greater than 0'
            ]);
            exit;
        }
        
        // Validate that the assignment exists before attempting deletion
        $checkStmt = $pdo->prepare('
            SELECT fc.*, c.course_code, c.course_name, u.username, u.first_name, u.last_name 
            FROM faculty_courses fc
            JOIN courses c ON c.id = fc.course_id
            JOIN users u ON u.id = fc.faculty_id
            WHERE fc.faculty_id = ? AND fc.course_id = ?
        ');
        $checkStmt->execute([$facultyId, $courseId]);
        $assignment = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$assignment) {
            http_response_code(404);
            echo json_encode([
                'success' => false, 
                'error' => 'Assignment not found',
                'details' => 'No assignment exists between faculty ID ' . $facultyId . ' and course ID ' . $courseId
            ]);
            exit;
        }
        
        // Perform the deletion
        $deleteStmt = $pdo->prepare('DELETE FROM faculty_courses WHERE faculty_id = ? AND course_id = ?');
        $deleteStmt->execute([$facultyId, $courseId]);
        
        // AUTOMATIC REMOVAL: Remove from sections for this specific subject
        $cleanupStmt = $pdo->prepare("DELETE FROM section_faculty WHERE faculty_id = ? AND course_id = ?");
        $cleanupStmt->execute([$facultyId, $courseId]);

        // Check if deletion was successful
        if ($deleteStmt->rowCount() > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'Course unassigned successfully',
                'details' => sprintf(
                    'Successfully unassigned %s (%s) from faculty %s %s',
                    $assignment['course_name'],
                    $assignment['course_code'],
                    $assignment['first_name'],
                    $assignment['last_name']
                )
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'error' => 'Deletion failed',
                'details' => 'The assignment could not be removed'
            ]);
        }
        exit;
    }

    http_response_code(405);
    echo json_encode([
        'success' => false, 
        'error' => 'Method not allowed',
        'details' => 'Supported methods: GET, POST, DELETE'
    ]);
} catch (\PDOException $e) {
    // Database-specific errors
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { 
        $pdo->rollBack(); 
    }
    error_log('faculty_courses API database error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Database error occurred',
        'details' => 'Unable to process your request due to a database issue. Please try again later.',
        'type' => 'database_error'
    ]);
} catch (\Throwable $e) {
    // General errors
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { 
        $pdo->rollBack(); 
    }
    error_log('faculty_courses API error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Server error',
        'details' => 'An unexpected error occurred. Please contact support if the issue persists.',
        'type' => 'server_error'
    ]);
}
