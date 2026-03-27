<?php
/**
 * Migration: Add exam settings columns
 * Run this once to add missing columns to exams table
 */

header('Content-Type: application/json');

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'"
        ]
    );

    // Check if columns already exist
    $stmt = $pdo->query("SHOW COLUMNS FROM exams LIKE 'instructions'");
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Columns already exist. Migration skipped.'
        ]);
        exit;
    }

    // Add all missing columns
    $migrations = [
        "ALTER TABLE `exams` ADD COLUMN `instructions` longtext DEFAULT NULL AFTER `description`",
        "ALTER TABLE `exams` ADD COLUMN `shuffle_questions` tinyint(1) NOT NULL DEFAULT 0 AFTER `instructions`",
        "ALTER TABLE `exams` ADD COLUMN `shuffle_options` tinyint(1) NOT NULL DEFAULT 0 AFTER `shuffle_questions`",
        "ALTER TABLE `exams` ADD COLUMN `prevent_backtracking` tinyint(1) NOT NULL DEFAULT 0 AFTER `shuffle_options`",
        "ALTER TABLE `exams` ADD COLUMN `show_results_after` tinyint(1) NOT NULL DEFAULT 0 AFTER `prevent_backtracking`",
        "ALTER TABLE `exams` ADD COLUMN `show_correct_answers` tinyint(1) NOT NULL DEFAULT 0 AFTER `show_results_after`",
        "ALTER TABLE `exams` ADD COLUMN `allow_review` tinyint(1) NOT NULL DEFAULT 0 AFTER `show_correct_answers`",
        "ALTER TABLE `exams` ADD COLUMN `require_webcam` tinyint(1) NOT NULL DEFAULT 0 AFTER `allow_review`",
        "ALTER TABLE `exams` ADD COLUMN `face_detection` tinyint(1) NOT NULL DEFAULT 0 AFTER `require_webcam`",
        "ALTER TABLE `exams` ADD COLUMN `disable_copy_paste` tinyint(1) NOT NULL DEFAULT 0 AFTER `face_detection`",
        "ALTER TABLE `exams` ADD COLUMN `fullscreen_mode` tinyint(1) NOT NULL DEFAULT 0 AFTER `disable_copy_paste`",
        "ALTER TABLE `exams` ADD COLUMN `detect_tab_switch` tinyint(1) NOT NULL DEFAULT 0 AFTER `fullscreen_mode`"
    ];

    foreach ($migrations as $sql) {
        $pdo->exec($sql);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Migration completed successfully. 12 columns added to exams table.'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Migration failed: ' . $e->getMessage()
    ]);
}
?>
