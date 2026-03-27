<?php
// admin/backend/api/section_overview.php
// Remastered: Simplified, Schema-Aware, Robust

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

session_name('admin_session');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

try {
    AuthMiddleware::requireRole(['admin','super_admin']);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->getConnection();

    $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
    
    // 1. Fetch Sections
    // Schema: sections(id, name, code, department, description, capacity, status)
    $sql = "SELECT id, name, code, department, description, capacity, status FROM sections";
    $params = [];
    if ($sectionId > 0) {
        $sql .= " WHERE id = ?";
        $params[] = $sectionId;
    } else {
        $sql .= " ORDER BY name ASC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$sections) {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }

    $payload = [];

    // 2. For each section, fetch members using known schema
    foreach ($sections as $section) {
        $sid = (int)$section['id'];

        // Fetch Faculty
        // Schema: section_faculty(section_id, faculty_id) -> users(id, first_name, last_name, username, email, id_number)
        $facSql = "
            SELECT u.id, u.first_name, u.last_name, u.username, u.email, u.id_number, u.status
            FROM section_faculty sf
            JOIN users u ON sf.faculty_id = u.id
            WHERE sf.section_id = ?
            ORDER BY u.last_name ASC, u.first_name ASC
        ";
        $facStmt = $pdo->prepare($facSql);
        $facStmt->execute([$sid]);
        $facultyRaw = $facStmt->fetchAll(PDO::FETCH_ASSOC);

        $faculty = array_map(function($row) {
            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            if (empty($name)) $name = $row['username'] ?? 'Unknown';
            
            return [
                'id' => (int)$row['id'],
                'name' => $name,
                'email' => $row['email'] ?? '',
                'id_number' => $row['id_number'] ?? ($row['username'] ?? ''),
                'username' => $row['username'] ?? '',
                'status' => $row['status'] ?? 'active'
            ];
        }, $facultyRaw);

        // Fetch Students
        // Schema: section_students(section_id, student_id) -> users(id, ...)
        $stuSql = "
            SELECT u.id, u.first_name, u.last_name, u.username, u.email, u.id_number, u.status
            FROM section_students ss
            JOIN users u ON ss.student_id = u.id
            WHERE ss.section_id = ?
            ORDER BY u.last_name ASC, u.first_name ASC
        ";
        $stuStmt = $pdo->prepare($stuSql);
        $stuStmt->execute([$sid]);
        $studentsRaw = $stuStmt->fetchAll(PDO::FETCH_ASSOC);

        $students = array_map(function($row) {
            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            if (empty($name)) $name = $row['username'] ?? 'Unknown';

            return [
                'id' => (int)$row['id'],
                'name' => $name,
                'email' => $row['email'] ?? '',
                'id_number' => $row['id_number'] ?? ($row['username'] ?? ''),
                'username' => $row['username'] ?? '',
                'status' => $row['status'] ?? 'active'
            ];
        }, $studentsRaw);

        $sectionData = [
            'id' => $sid,
            'name' => $section['name'],
            'code' => $section['code'] ?? '',
            'department' => $section['department'] ?? '',
            'status' => $section['status'] ?? 'active',
            'faculty' => $faculty,
            'students' => $students,
            'faculty_count' => count($faculty),
            'student_count' => count($students)
        ];
        $payload[] = $sectionData;
    }

    echo json_encode(['success' => true, 'data' => $payload]);

} catch (Throwable $e) {
    error_log('section_overview error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to load data: ' . $e->getMessage()]);
}
?>