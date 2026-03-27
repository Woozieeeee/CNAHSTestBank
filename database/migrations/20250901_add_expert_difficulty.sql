-- Migration: Add 'expert' to difficulty enums for exams and exam_questions
-- Safe to run multiple times; will only modify if 'expert' is not already present.

START TRANSACTION;

-- Add 'expert' to exam_questions.difficulty if missing
SET @col := (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'exam_questions'
               AND COLUMN_NAME = 'difficulty');
SET @needs_q := IF(LOCATE("'expert'", @col) = 0, 1, 0);
SET @sql_q := IF(@needs_q = 1,
  "ALTER TABLE `exam_questions` MODIFY COLUMN `difficulty` ENUM('easy','medium','hard','expert') NOT NULL DEFAULT 'easy'",
  'SELECT "exam_questions.difficulty already includes expert"');
PREPARE stmt_q FROM @sql_q; EXECUTE stmt_q; DEALLOCATE PREPARE stmt_q;

-- Add 'expert' to exams.difficulty_level if missing
SET @col2 := (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'exams'
                AND COLUMN_NAME = 'difficulty_level');
SET @needs_e := IF(LOCATE("'expert'", @col2) = 0, 1, 0);
SET @sql_e := IF(@needs_e = 1,
  "ALTER TABLE `exams` MODIFY COLUMN `difficulty_level` ENUM('easy','medium','hard','expert') DEFAULT 'easy'",
  'SELECT "exams.difficulty_level already includes expert"');
PREPARE stmt_e FROM @sql_e; EXECUTE stmt_e; DEALLOCATE PREPARE stmt_e;

COMMIT;
