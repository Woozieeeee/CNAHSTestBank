<?php
// student/backend/api/sections.php
// Returns list of sections assigned to the logged-in student

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    require_once __DIR__ . '/../../../auth/auth_middleware.php';
    require_once __DIR__ . '/../../../config/database.php';
    AuthMiddleware::requireRole('student');

    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    session_write_close(); // Optimize concurrency
    if ($userId <= 0) {
        echo json_encode(['success' => true, 'sections' => []]);
        exit;
    }

    $db = new Database();
    $pdo = $db->getConnection();

    // Detect available tables/columns dynamically for compatibility
    $hasSections = false; $hasSectionStudents = false; $usersHasSectionId = false; $hasSectionFaculty = false;
    try { $pdo->query("SHOW TABLES LIKE 'sections'"); $hasSections = (bool)$pdo->query("SHOW TABLES LIKE 'sections'")->fetchColumn(); } catch (Throwable $e) { $hasSections = false; }
    try { $hasSectionStudents = (bool)$pdo->query("SHOW TABLES LIKE 'section_students'")->fetchColumn(); } catch (Throwable $e) { $hasSectionStudents = false; }
    try { $usersHasSectionId = (bool)$pdo->query("SHOW COLUMNS FROM users LIKE 'section_id'")->fetchColumn(); } catch (Throwable $e) { $usersHasSectionId = false; }
    try { $hasSectionFaculty = (bool)$pdo->query("SHOW TABLES LIKE 'section_faculty'")->fetchColumn(); } catch (Throwable $e) { $hasSectionFaculty = false; }

    $sections = [];
    $rawSections = [];

    if ($hasSections && $hasSectionStudents) {
        // Preferred: section_students mapping
        $sql = "SELECT s.id, s.name, s.code, c.course_name as subject
                FROM section_students ss
                JOIN sections s ON s.id = ss.section_id
                LEFT JOIN courses c ON c.id = s.course_id
                WHERE ss.student_id = :uid
                ORDER BY s.code ASC, s.name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $rawSections = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } elseif ($hasSections && $usersHasSectionId) {
        // Fallback: users.section_id
        $sql = "SELECT s.id, s.name, s.code, c.course_name as subject
                FROM users u
                LEFT JOIN sections s ON s.id = u.section_id
                LEFT JOIN courses c ON c.id = s.course_id
                WHERE u.id = :uid AND s.id IS NOT NULL
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) { $rawSections[] = $r; }
    }

    foreach ($rawSections as $row) {
        $sec = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'code' => (string)$row['code'],
            'subject' => (string)($row['subject'] ?? ''),
            'instructors' => []
        ];
        
        if ($hasSectionFaculty) {
            try {
                // Get unique instructors assigned to this section
                $iSql = "SELECT DISTINCT u.id as id, u.first_name, u.last_name, u.profile_picture 
                         FROM section_faculty sf
                         JOIN users u ON u.id = sf.faculty_id
                         WHERE sf.section_id = :sid
                         ORDER BY u.last_name ASC";
                $iStmt = $pdo->prepare($iSql);
                $iStmt->execute(['sid' => $sec['id']]);
                $instructors = $iStmt->fetchAll(PDO::FETCH_ASSOC);
                
                $sec['instructors'] = array_map(function($i) {
                    $avatar = !empty($i['profile_picture']) ? $i['profile_picture'] : '';
                    return [
                        'id' => isset($i['id']) ? (int)$i['id'] : null,
                        'name' => trim($i['last_name'] . ', ' . $i['first_name']),
                        'first_name' => $i['first_name'],
                        'last_name' => $i['last_name'],
                        'avatar' => $avatar
                    ];
                }, $instructors);
            } catch (Throwable $e) {
                // Ignore errors fetching instructors
            }
        }
        
        $sections[] = $sec;
    }

    echo json_encode(['success' => true, 'sections' => $sections]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to load sections']);
}
?>
