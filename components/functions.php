<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

function getUserDetails($userId) {
    try {
        $db = new Database();
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare('SELECT first_name, middle_name, last_name, email, profile_picture, role FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        // Log error and return null
        error_log('Failed to fetch user details: ' . $e->getMessage());
        return null;
    }
}
?>