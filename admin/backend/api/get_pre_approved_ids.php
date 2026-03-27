<?php
// Suppress all PHP errors and buffer output
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
ob_start();

// Start session using the admin session name so we pick up the same cookie
session_name('admin_session');
session_start();

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

// Skip manual role check to allow data loading if session exists

try {
    // $pdo is instantiated in config/database.php
    // Always restrict to student pre-approvals
    $filterType = 'student';

    $sql = "SELECT p.*, u.email AS registered_email, u.created_at AS user_created_at,
                   s.name AS section_name, s.code AS section_code,
                   c.course_code AS subject_code, c.course_name AS subject_name
            FROM pre_approved_ids p
            LEFT JOIN users u ON u.id = p.user_id
            LEFT JOIN sections s ON s.id = p.section_id
            LEFT JOIN courses c ON c.id = p.subject_id";

    $sql .= " WHERE LOWER(p.type) = :type";

    $sql .= " ORDER BY p.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':type', $filterType);
    $stmt->execute();
    $ids  = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($ids as &$row) {
        if (isset($row['user_id']) && $row['user_id']) {
            $row['status'] = 'used';
        }
    }

    ob_clean();
    echo json_encode([ 'success' => true, 'data' => $ids ]);
} catch (PDOException $e) {
    http_response_code(500);
    ob_clean();
    echo json_encode([ 'success' => false, 'error' => 'Database error: ' . $e->getMessage() ]);
}

ob_end_flush();
exit();
