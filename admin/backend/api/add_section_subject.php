<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

header('Content-Type: application/json');

// Check session/auth
if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])) {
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
    $input = json_decode(file_get_contents('php://input'), true);
    $sectionId = (int)($input['section_id'] ?? 0);
    $courseId = (int)($input['course_id'] ?? 0);

    if ($sectionId <= 0 || $courseId <= 0) {
        throw new Exception('Invalid section or subject ID');
    }

    $db = new Database();
    $pdo = $db->getConnection();

    // Ensure table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS section_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        section_id INT NOT NULL,
        course_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (section_id, course_id)
    )");

    // Check if already exists
    $stmt = $pdo->prepare("INSERT IGNORE INTO section_subjects (section_id, course_id) VALUES (?, ?)");
    $stmt->execute([$sectionId, $courseId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Subject assigned to section successfully']);
    } else {
        echo json_encode(['success' => true, 'message' => 'Subject was already assigned to this section']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>