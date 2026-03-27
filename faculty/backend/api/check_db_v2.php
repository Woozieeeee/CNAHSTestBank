<?php
require_once 'c:/xampp/htdocs/NewFolder/config/database.php';

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Tables found:\n";
    foreach ($tables as $t) {
        if (strpos($t, 'exam') !== false || strpos($t, 'bank') !== false || strpos($t, 'question') !== false) {
            echo "- $t\n";
        }
    }
    
    // Check columns for exam_questions or bank_questions
    if (in_array('bank_questions', $tables)) {
        echo "\nColumns in bank_questions:\n";
        $stmt = $pdo->query("DESCRIBE bank_questions");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
            echo "  " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    }

    if (in_array('exam_questions', $tables)) {
        echo "\nColumns in exam_questions:\n";
        $stmt = $pdo->query("DESCRIBE exam_questions");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
            echo "  " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    }
    
    // Check exam_question_assignments count for exam 23
    echo "\nAssignments for Exam 23:\n";
    $stmt = $pdo->prepare("SELECT * FROM exam_question_assignments WHERE exam_id = 23");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
