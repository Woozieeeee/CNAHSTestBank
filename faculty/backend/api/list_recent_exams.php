<?php
require_once __DIR__ . '/../../../config/database.php';

try {
    $stmt = $pdo->query("SELECT id, title, created_at FROM exams ORDER BY id DESC LIMIT 5");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($exams);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
