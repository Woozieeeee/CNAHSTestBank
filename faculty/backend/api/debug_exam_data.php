<?php
require_once __DIR__ . '/../../../config/database.php';

$examId = 0;
if (isset($_GET['id'])) {
    $examId = $_GET['id'];
} elseif (isset($argv[1])) {
    $examId = $argv[1];
}

if (!$examId) die("Provide id via GET or CLI arg 1");

echo "Debug Data for Exam ID: $examId\n\n";

// Check assignments
echo "1. Assignments (exam_question_assignments):\n";
$stmt = $pdo->prepare("SELECT * FROM exam_question_assignments WHERE exam_id = ?");
$stmt->execute([$examId]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($assignments);

// Check bank questions
echo "\n2. Bank Questions Linked:\n";
foreach ($assignments as $a) {
    if ($a['bank_question_id']) {
        $bq = $pdo->prepare("SELECT id, question_text FROM bank_questions WHERE id = ?");
        $bq->execute([$a['bank_question_id']]);
        print_r($bq->fetch(PDO::FETCH_ASSOC));
    }
}

// Check custom questions
echo "\n3. Custom Questions Linked:\n";
foreach ($assignments as $a) {
    if ($a['custom_question_id']) {
        $cq = $pdo->prepare("SELECT id, question_text FROM exam_custom_questions WHERE id = ?");
        $cq->execute([$a['custom_question_id']]);
        print_r($cq->fetch(PDO::FETCH_ASSOC));
    }
}
