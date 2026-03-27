<?php
// Test script to debug loadAssignedQuestions logic
// Place this in student/backend/api/test_exam_loading.php

require_once __DIR__ . '/../../../config/database.php';

$examId = 23; // Hardcoded for debugging
$sessionId = 'debug_session';

echo "Testing loading for Exam ID: $examId\n";

try {
    $db = (new Database())->getConnection();
    
    // Check tables
    echo "Checking tables...\n";
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $hasExamQ = in_array('exam_questions', $tables);
    $hasBankQ = in_array('bank_questions', $tables);
    echo "exam_questions exists: " . ($hasExamQ ? 'YES' : 'NO') . "\n";
    echo "bank_questions exists: " . ($hasBankQ ? 'YES' : 'NO') . "\n";
    
    $questions = loadAssignedQuestions($db, $examId, $sessionId);
    echo "Loaded " . count($questions) . " questions.\n";
    print_r($questions);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}

function loadAssignedQuestions(PDO $db, int $examId, string $sessionId): array {
    $questions = [];
    $assignments = $db->prepare('SELECT id, bank_question_id, custom_question_id, points, order_index FROM exam_question_assignments WHERE exam_id = :eid ORDER BY order_index');
    $assignments->execute([':eid' => $examId]);
    $rows = $assignments->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Assignments found: " . count($rows) . "\n";
    if (!$rows) {
        return $questions;
    }

    $bankIds = [];
    $customIds = [];
    foreach ($rows as $row) {
        if (!empty($row['bank_question_id'])) {
            $bankIds[] = (int)$row['bank_question_id'];
        }
        if (!empty($row['custom_question_id'])) {
            $customIds[] = (int)$row['custom_question_id'];
        }
    }

    echo "Bank IDs: " . implode(',', $bankIds) . "\n";
    echo "Custom IDs: " . implode(',', $customIds) . "\n";

    $bankQuestions = [];
    $bankOptions = [];
    if ($bankIds) {
        $placeholders = implode(',', array_fill(0, count($bankIds), '?'));
        // NOTE: Using exam_questions as per original code
        $stmt = $db->prepare("SELECT eq.id, eq.question_text, COALESCE(eq.question_type, 'multiple_choice') AS question_type FROM exam_questions eq WHERE eq.id IN ($placeholders)");
        try {
            $stmt->execute($bankIds);
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "Bank Questions fetched: " . count($res) . "\n";
            foreach ($res as $q) {
                $bankQuestions[(int)$q['id']] = $q;
            }
        } catch (PDOException $e) {
            echo "Error fetching bank questions: " . $e->getMessage() . "\n";
            // Try bank_questions table
             echo "Trying bank_questions table...\n";
             $stmt = $db->prepare("SELECT id, question_text, COALESCE(question_type, 'multiple_choice') AS question_type FROM bank_questions WHERE id IN ($placeholders)");
             $stmt->execute($bankIds);
             $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
             echo "Bank Questions fetched (fallback): " . count($res) . "\n";
             foreach ($res as $q) {
                $bankQuestions[(int)$q['id']] = $q;
            }
        }

        $optStmt = $db->prepare("SELECT question_id, answer_text, is_correct FROM exam_question_answers WHERE question_id IN ($placeholders) ORDER BY id");
        try {
            $optStmt->execute($bankIds);
            foreach ($optStmt->fetchAll(PDO::FETCH_ASSOC) as $opt) {
                $qid = (int)$opt['question_id'];
                if (!isset($bankOptions[$qid])) {
                    $bankOptions[$qid] = [];
                }
                $bankOptions[$qid][] = $opt;
            }
        } catch (PDOException $e) {
             echo "Error fetching bank options: " . $e->getMessage() . "\n";
        }
    }

    $customQuestions = [];
    $customOptions = [];
    if ($customIds) {
        $placeholders = implode(',', array_fill(0, count($customIds), '?'));
        $stmt = $db->prepare("SELECT id, question_text, question_type FROM exam_custom_questions WHERE id IN ($placeholders)");
        $stmt->execute($customIds);
        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Custom Questions fetched: " . count($res) . "\n";
        foreach ($res as $q) {
            $customQuestions[(int)$q['id']] = $q;
        }

        $optStmt = $db->prepare("SELECT custom_question_id, option_text, is_correct FROM exam_custom_question_options WHERE custom_question_id IN ($placeholders) ORDER BY id");
        $optStmt->execute($customIds);
        foreach ($optStmt->fetchAll(PDO::FETCH_ASSOC) as $opt) {
            $qid = (int)$opt['custom_question_id'];
            if (!isset($customOptions[$qid])) {
                $customOptions[$qid] = [];
            }
            $customOptions[$qid][] = $opt;
        }
    }

    $alphabet = range('A', 'Z');
    foreach ($rows as $row) {
        $question = null;
        $optionsSrc = [];
        if (!empty($row['bank_question_id']) && isset($bankQuestions[(int)$row['bank_question_id']])) {
            $question = $bankQuestions[(int)$row['bank_question_id']];
            $optionsSrc = $bankOptions[(int)$row['bank_question_id']] ?? [];
        } elseif (!empty($row['custom_question_id']) && isset($customQuestions[(int)$row['custom_question_id']])) {
            $question = $customQuestions[(int)$row['custom_question_id']];
            $optionsSrc = $customOptions[(int)$row['custom_question_id']] ?? [];
        }

        if (!$question) {
            echo "Warning: Question missing for assignment ID " . $row['id'] . "\n";
            continue;
        }

        $options = [];
        $shuffled = $optionsSrc;
        // Skip shuffle for debug
        foreach (array_values($shuffled) as $idx => $opt) {
            $options[] = [
                'key' => $alphabet[$idx] ?? (string)($idx + 1),
                'text' => (string)($opt['answer_text'] ?? $opt['option_text'] ?? ''),
                'is_correct' => !empty($opt['is_correct'])
            ];
        }

        $questions[] = [
            'id' => (string)($row['id']),
            'type' => $question['question_type'] ?? 'multiple_choice',
            'text' => (string)($question['question_text'] ?? ''),
            'points' => isset($row['points']) ? (float)$row['points'] : 1,
            'options' => $options,
        ];
    }

    return $questions;
}
