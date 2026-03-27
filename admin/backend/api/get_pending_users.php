<?php
// Return pending user registrations
ini_set('display_errors', 0);
session_name('admin_session');
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config/database.php';
// require auth middleware if needed
try {
    // Fetch pending user registrations
    $sql = "SELECT id, COALESCE(NULLIF(id_number, ''), username) AS id_number, username, email, first_name, middle_name, last_name, role, COALESCE(created_at, updated_at, NOW()) AS created_at "
         . "FROM users WHERE status = 'pending' ORDER BY COALESCE(created_at, updated_at) DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $users]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
exit();
