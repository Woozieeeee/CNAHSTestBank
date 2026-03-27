<?php
require_once __DIR__ . '/../../../config/database.php';

if (!isset($pdo)) {
    die("Database connection failed");
}

function describeTable($db, $table) {
    try {
        $stmt = $db->query("DESCRIBE $table");
        echo "Table: $table\n";
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
            echo "{$col['Field']} - {$col['Type']} - Null: {$col['Null']}\n";
        }
        echo "\n";
    } catch (Exception $e) {
        echo "Error describing $table: " . $e->getMessage() . "\n";
    }
}

describeTable($pdo, 'exam_custom_questions');
describeTable($pdo, 'exam_question_assignments');
describeTable($pdo, 'exam_questions');
