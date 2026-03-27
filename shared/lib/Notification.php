<?php
// shared/lib/Notification.php

require_once __DIR__ . '/Database.php';

class Notification {
    
    // Notification Types
    const TYPE_INFO = 'info';
    const TYPE_SUCCESS = 'success';
    const TYPE_WARNING = 'warning';
    const TYPE_DANGER = 'danger';

    // Notification Categories
    const CAT_GENERAL = 'general';
    const CAT_VERIFIED = 'verified';
    const CAT_MENTION = 'mention';

    /**
     * Send a notification to a specific user
     */
    public static function send($userId, $title, $message, $type = self::TYPE_INFO, $link = null, $category = self::CAT_GENERAL) {
        try {
            $pdo = SharedDatabase::getInstance()->getConnection();
            
            // Auto-create columns if they don't exist (Self-healing schema)
            self::ensureSchema($pdo);

            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, link, category, created_at, is_read) 
                VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)
            ");
            
            return $stmt->execute([$userId, $title, $message, $type, $link, $category]);
        } catch (Exception $e) {
            error_log("Notification Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Broadcast notification to all users of a specific role
     */
    public static function broadcast($role, $title, $message, $type = self::TYPE_INFO, $link = null, $category = self::CAT_GENERAL) {
        try {
            $pdo = SharedDatabase::getInstance()->getConnection();
            self::ensureSchema($pdo);

            // Get all users with this role
            // Using LIKE because role might be 'admin,faculty' or similar
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role LIKE ? AND status = 'active'");
            $stmt->execute(['%' . $role . '%']);
            $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($users)) return 0;

            // Bulk insert for performance
            $values = [];
            $placeholders = [];
            
            foreach ($users as $uid) {
                $placeholders[] = "(?, ?, ?, ?, ?, ?, NOW(), 0)";
                array_push($values, $uid, $title, $message, $type, $link, $category);
            }

            $sql = "INSERT INTO notifications (user_id, title, message, type, link, category, created_at, is_read) VALUES " . implode(', ', $placeholders);
            $insert = $pdo->prepare($sql);
            $insert->execute($values);

            return count($users);
        } catch (Exception $e) {
            error_log("Broadcast Error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Notify faculty of an exam availability
     */
    public static function notifyExamFaculty($examId, $examTitle) {
        try {
            $pdo = SharedDatabase::getInstance()->getConnection();
            self::ensureSchema($pdo);

            // Find the faculty who created the exam
            $stmt = $pdo->prepare("SELECT created_by_id, faculty_id FROM exams WHERE id = ?");
            $stmt->execute([$examId]);
            $exam = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$exam) return false;

            $facultyId = $exam['faculty_id'] ?: $exam['created_by_id'];
            if (!$facultyId) return false;

            // Check if notification already exists
            $check = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id = ? AND type = 'exam_available' AND target_id = ? LIMIT 1");
            $check->execute([$facultyId, $examId]);
            if ($check->fetchColumn()) return true;

            $message = "The exam '$examTitle' is now active and available to students.";
            $link = "/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=" . $examId;

            $sql = "INSERT INTO notifications (user_id, title, message, type, link, category, target_type, target_id, created_at, is_read) 
                    VALUES (?, ?, ?, 'exam_available', ?, 'exam', 'exam', ?, NOW(), 0)";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([$facultyId, "Exam Active: $examTitle", $message, $link, $examId]);

        } catch (Exception $e) {
            error_log("Exam Faculty Notification Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Notify faculty of an exam submission
     */
    public static function notifyExamSubmission($examId, $studentId) {
        try {
            $pdo = SharedDatabase::getInstance()->getConnection();
            self::ensureSchema($pdo);

            // Get exam and student details
            $stmt = $pdo->prepare("
                SELECT e.title, e.created_by_id, e.faculty_id, u.first_name, u.last_name 
                FROM exams e 
                JOIN users u ON u.id = ? 
                WHERE e.id = ?
            ");
            $stmt->execute([$studentId, $examId]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$info) return false;

            $facultyId = $info['faculty_id'] ?: $info['created_by_id'];
            if (!$facultyId) return false;

            $studentName = $info['first_name'] . ' ' . $info['last_name'];
            $examTitle = $info['title'];

            $message = "$studentName has submitted the exam '$examTitle'.";
            $link = "/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=" . $examId;

            // Check duplicate submission notification? Usually we want to know every time, or maybe once per attempt.
            // But let's allow it for now as submissions are unique events usually.
            
            $sql = "INSERT INTO notifications (user_id, title, message, type, link, category, target_type, target_id, created_at, is_read) 
                    VALUES (?, ?, ?, 'info', ?, 'exam', 'submission', ?, NOW(), 0)";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([$facultyId, "Exam Submitted: $studentName", $message, $link, $examId]);

        } catch (Exception $e) {
            error_log("Exam Submission Notification Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Notify all participants of an exam
     */
    public static function notifyExamParticipants($examId, $examTitle) {
        try {
            $pdo = SharedDatabase::getInstance()->getConnection();
            self::ensureSchema($pdo);

            $message = "The exam '$examTitle' is now available to take.";
            $link = "/NewFolder/student/frontend/pages/exams/take.php?id=" . $examId;
            $title = "Exam Available: $examTitle";

            // Optimized query: Single INSERT INTO ... SELECT with JOIN to avoid duplicates
            // This handles direct participants, section students, and faculty section students in one go
            $sql = "
                INSERT INTO notifications (user_id, title, message, type, link, category, target_type, target_id, created_at, is_read)
                SELECT DISTINCT s.student_id, :title, :message, 'exam_available', :link, 'important', 'exam', :exam_id, NOW(), 0
                FROM (
                    SELECT student_id FROM exam_participants WHERE exam_id = :eid1
                    UNION
                    SELECT ss.student_id FROM section_students ss 
                    JOIN exams e ON e.section_id = ss.section_id 
                    WHERE e.id = :eid2
                    UNION
                    SELECT ss.student_id 
                    FROM section_students ss
                    JOIN section_faculty sf ON ss.section_id = sf.section_id
                    JOIN exams e ON (e.created_by_id = sf.faculty_id OR e.faculty_id = sf.faculty_id)
                    WHERE e.id = :eid3 AND (e.section_id IS NULL OR e.section_id = 0)
                ) AS s
                LEFT JOIN notifications n ON n.user_id = s.student_id 
                    AND n.type = 'exam_available' 
                    AND n.target_id = :eid4
                WHERE n.id IS NULL
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':message' => $message,
                ':link' => $link,
                ':exam_id' => $examId,
                ':eid1' => $examId,
                ':eid2' => $examId,
                ':eid3' => $examId,
                ':eid4' => $examId
            ]);

            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Exam Notification Error: " . $e->getMessage());
            return 0;
        }
    }

    private static $schemaChecked = false;

    /**
     * Ensure the notifications table has the correct schema
     */
    public static function ensureSchema($pdo) {
        if (self::$schemaChecked) return;
        
        // Check columns
        $columns = [];
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM notifications");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $columns[] = strtolower($row['Field']);
            }
        } catch (Exception $e) {
            // Table might not exist
            $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                title VARCHAR(255) NULL,
                message TEXT NOT NULL,
                type VARCHAR(50) DEFAULT 'info',
                link VARCHAR(500) NULL,
                category VARCHAR(50) DEFAULT 'general',
                is_read TINYINT(1) DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX (user_id),
                INDEX (is_read),
                INDEX (category)
            )");
            return;
        }

        // Add missing columns
        if (!in_array('author', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN author VARCHAR(100) NULL AFTER user_id");
        }
        if (!in_array('sender_id', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN sender_id BIGINT UNSIGNED NULL AFTER user_id");
        }
        if (!in_array('title', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN title VARCHAR(255) NULL AFTER user_id");
        }
        if (!in_array('type', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN type VARCHAR(50) DEFAULT 'info' AFTER message");
        }
        if (!in_array('link', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN link VARCHAR(500) NULL AFTER type");
        }
        if (!in_array('category', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN category VARCHAR(50) DEFAULT 'general' AFTER link");
        }
        if (!in_array('target_type', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN target_type VARCHAR(50) NULL AFTER category");
        }
        if (!in_array('target_id', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN target_id BIGINT UNSIGNED NULL AFTER target_type");
        }
        if (!in_array('is_starred', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN is_starred TINYINT(1) DEFAULT 0 AFTER is_read");
        }
        if (!in_array('is_urgent', $columns)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN is_urgent TINYINT(1) DEFAULT 0 AFTER is_starred");
        }

        self::$schemaChecked = true;
    }
}
