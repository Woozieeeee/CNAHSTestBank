<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
ob_start();

session_name('admin_session');
session_start();

require_once __DIR__ . '/../../../config/database.php';

try {
    $idNumber = isset($_GET['id_number']) ? trim($_GET['id_number']) : '';
    if ($idNumber === '') {
        http_response_code(400);
        ob_clean();
        echo json_encode(['success' => false, 'error' => 'id_number is required']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT status FROM pre_approved_ids WHERE id_number = ? LIMIT 1");
    $stmt->execute([$idNumber]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $exists = (bool)$row;
    $status = $row['status'] ?? null;

    ob_clean();
    echo json_encode([
        'success' => true,
        'exists' => $exists,
        'status' => $status
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
ob_end_flush();
exit();
