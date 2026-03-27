<?php
/**
 * Migration: Align legacy faculty tables with normalized schema
 */

require_once __DIR__ . '/../../config/database.php';

date_default_timezone_set('Asia/Manila');

$database = new Database();
$db = $database->getConnection();

function columnExists(PDO $db, string $table, string $column): bool {
    $stmt = $db->prepare("SHOW COLUMNS FROM `$table` LIKE :column");
    $stmt->execute([':column' => $column]);
    return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
}

function logMessage(string $message): void {
    echo $message . "\n";
}

logMessage("=== Aligning faculty schema (idempotent) ===");

// 1. Ensure courses table matches expected structure
$db->exec("CREATE TABLE IF NOT EXISTS courses (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    credits INT NOT NULL DEFAULT 3,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_courses_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
logMessage("[courses] ensured");

// 2. Align faculty_courses columns
if (!columnExists($db, 'faculty_courses', 'course_id')) {
    $db->exec("ALTER TABLE faculty_courses ADD COLUMN course_id BIGINT UNSIGNED NULL AFTER faculty_id");
    logMessage("[faculty_courses] added course_id column");
}

if (!columnExists($db, 'faculty_courses', 'status')) {
    $db->exec("ALTER TABLE faculty_courses ADD COLUMN status ENUM('active','inactive') DEFAULT 'active' AFTER academic_year");
    logMessage("[faculty_courses] added status column");
}

// Drop duplicate composite indexes that use course_name
$indexes = $db->query("SHOW INDEX FROM faculty_courses WHERE Key_name = 'uniq_faculty_course'")->fetchAll(PDO::FETCH_ASSOC);
if ($indexes) {
    $db->exec("ALTER TABLE faculty_courses DROP INDEX uniq_faculty_course");
    logMessage("[faculty_courses] dropped old uniq_faculty_course index");
}

$db->exec("ALTER TABLE faculty_courses ADD UNIQUE KEY IF NOT EXISTS uniq_faculty_course_id (faculty_id, course_id)");
logMessage("[faculty_courses] ensured uniq_faculty_course_id index");

// 3. Ensure enrollments has FK-compatible columns
if (!columnExists($db, 'enrollments', 'status')) {
    $db->exec("ALTER TABLE enrollments ADD COLUMN status ENUM('active','completed','dropped') DEFAULT 'active' AFTER course_id");
    logMessage("[enrollments] added status column");
}

// 4. Add missing columns to exams
if (!columnExists($db, 'exams', 'course_id')) {
    $db->exec("ALTER TABLE exams ADD COLUMN course_id BIGINT UNSIGNED NULL AFTER id");
    logMessage("[exams] added course_id column");
}

if (!columnExists($db, 'exams', 'faculty_id')) {
    $db->exec("ALTER TABLE exams ADD COLUMN faculty_id BIGINT UNSIGNED NULL AFTER course_id");
    logMessage("[exams] added faculty_id column");
}

logMessage("=== Alignment script complete (manual FK review may still be needed) ===");
