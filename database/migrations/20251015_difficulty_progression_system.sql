-- Migration: Difficulty-Based Exam Progression System
-- Date: 2025-10-15
-- Description: Extends schema to support multi-tier exam progression with class-wide pass rates,
--              violation penalties, and automatic lock/unlock of difficulty levels.

-- =====================================================
-- 1. Extend `exams` table
-- =====================================================
-- Add required_pass_rate for each exam (class-wide threshold to unlock next level)
-- Add faculty_id for ownership tracking (already exists in recent schema, ensuring it's present)

-- Add columns if they don't exist
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exams' 
                   AND COLUMN_NAME = 'required_pass_rate');
SET @sql = IF(@col_exists = 0, 
              'ALTER TABLE `exams` ADD COLUMN `required_pass_rate` DECIMAL(5,2) DEFAULT 70.00 COMMENT ''Class-wide pass % required to unlock next level''', 
              'SELECT ''Column required_pass_rate already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exams' 
                   AND COLUMN_NAME = 'exam_series_id');
SET @sql = IF(@col_exists = 0, 
              'ALTER TABLE `exams` ADD COLUMN `exam_series_id` INT(11) DEFAULT NULL COMMENT ''Links to exam_series for grouped difficulty tiers''', 
              'SELECT ''Column exam_series_id already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add indexes if they don't exist
SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exams' 
                   AND INDEX_NAME = 'idx_difficulty_level');
SET @sql = IF(@idx_exists = 0, 
              'ALTER TABLE `exams` ADD INDEX `idx_difficulty_level` (`difficulty_level`)', 
              'SELECT ''Index idx_difficulty_level already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exams' 
                   AND INDEX_NAME = 'idx_exam_series');
SET @sql = IF(@idx_exists = 0, 
              'ALTER TABLE `exams` ADD INDEX `idx_exam_series` (`exam_series_id`)', 
              'SELECT ''Index idx_exam_series already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exams' 
                   AND INDEX_NAME = 'idx_faculty_id');
SET @sql = IF(@idx_exists = 0, 
              'ALTER TABLE `exams` ADD INDEX `idx_faculty_id` (`faculty_id`)', 
              'SELECT ''Index idx_faculty_id already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =====================================================
-- 2. Create `exam_series` table
-- =====================================================
-- Groups exams by difficulty tiers (Easy → Medium → Hard → Expert)
CREATE TABLE IF NOT EXISTS `exam_series` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL COMMENT 'Series name, e.g., "Biology 101 Progression"',
  `course` VARCHAR(100) NOT NULL,
  `faculty_id` BIGINT(20) UNSIGNED NOT NULL,
  `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_faculty_course` (`faculty_id`, `course`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. Create `exam_level_status` table
-- =====================================================
-- Tracks aggregated pass rates and lock status per difficulty level per series
CREATE TABLE IF NOT EXISTS `exam_level_status` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_series_id` INT(11) NOT NULL,
  `difficulty_level` ENUM('easy','medium','hard','expert') NOT NULL,
  `exam_id` INT(11) DEFAULT NULL COMMENT 'Current exam for this level',
  `total_attempts` INT(11) NOT NULL DEFAULT 0,
  `total_passes` INT(11) NOT NULL DEFAULT 0,
  `violation_penalties` INT(11) NOT NULL DEFAULT 0 COMMENT 'Deductions from confirmed violations',
  `adjusted_pass_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Pass rate after penalties',
  `status` ENUM('locked','open','completed','reset') NOT NULL DEFAULT 'locked',
  `unlock_date` DATETIME DEFAULT NULL COMMENT 'When level was unlocked',
  `reset_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'How many times level was reset due to violations',
  `last_computed` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_series_level` (`exam_series_id`, `difficulty_level`),
  INDEX `idx_status` (`status`),
  INDEX `idx_exam_id` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. Extend `exam_attempts` table
-- =====================================================
-- Add penalty_percent for violation deductions

-- Add columns if they don't exist
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exam_attempts' 
                   AND COLUMN_NAME = 'penalty_percent');
SET @sql = IF(@col_exists = 0, 
              'ALTER TABLE `exam_attempts` ADD COLUMN `penalty_percent` DECIMAL(5,2) DEFAULT 0.00 COMMENT ''Penalty applied due to violations''', 
              'SELECT ''Column penalty_percent already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exam_attempts' 
                   AND COLUMN_NAME = 'adjusted_score');
SET @sql = IF(@col_exists = 0, 
              'ALTER TABLE `exam_attempts` ADD COLUMN `adjusted_score` DECIMAL(5,2) DEFAULT NULL COMMENT ''Score after penalties''', 
              'SELECT ''Column adjusted_score already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add index if it doesn't exist
SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'exam_attempts' 
                   AND INDEX_NAME = 'idx_exam_student');
SET @sql = IF(@idx_exists = 0, 
              'ALTER TABLE `exam_attempts` ADD INDEX `idx_exam_student` (`exam_id`, `student_id`)', 
              'SELECT ''Index idx_exam_student already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =====================================================
-- 5. Create `exam_retake_schedule` table
-- =====================================================
-- Tracks scheduled retakes when a level is reset
CREATE TABLE IF NOT EXISTS `exam_retake_schedule` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_series_id` INT(11) NOT NULL,
  `difficulty_level` ENUM('easy','medium','hard','expert') NOT NULL,
  `exam_id` INT(11) NOT NULL,
  `scheduled_start` DATETIME NOT NULL,
  `scheduled_end` DATETIME NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL COMMENT 'Why retake was triggered',
  `notified` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Whether students were notified',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_series_level` (`exam_series_id`, `difficulty_level`),
  INDEX `idx_scheduled_start` (`scheduled_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. Create stored procedure: compute_level_status
-- =====================================================
-- Computes aggregated pass rates with violation penalties for a given series/level
DROP PROCEDURE IF EXISTS `compute_level_status`$$
DELIMITER $$
CREATE PROCEDURE `compute_level_status`(
  IN p_exam_series_id INT,
  IN p_difficulty_level ENUM('easy','medium','hard','expert')
)
BEGIN
  DECLARE v_exam_id INT;
  DECLARE v_required_pass_rate DECIMAL(5,2);
  DECLARE v_total_attempts INT DEFAULT 0;
  DECLARE v_total_passes INT DEFAULT 0;
  DECLARE v_violation_penalties INT DEFAULT 0;
  DECLARE v_adjusted_pass_rate DECIMAL(5,2) DEFAULT 0.00;
  DECLARE v_current_status ENUM('locked','open','completed','reset');
  
  -- Get exam_id for this series/level
  SELECT id, required_pass_rate
  INTO v_exam_id, v_required_pass_rate
  FROM exams
  WHERE exam_series_id = p_exam_series_id
    AND difficulty_level = p_difficulty_level
  LIMIT 1;
  
  IF v_exam_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No exam found for series/level';
  END IF;
  
  -- Count total attempts and passes
  SELECT 
    COUNT(*) AS attempts,
    SUM(CASE WHEN percentage >= v_required_pass_rate THEN 1 ELSE 0 END) AS passes
  INTO v_total_attempts, v_total_passes
  FROM exam_attempts
  WHERE exam_id = v_exam_id
    AND status = 'completed';
  
  -- Count violation penalties (students with violations_count > threshold)
  SELECT COUNT(DISTINCT student_id)
  INTO v_violation_penalties
  FROM exam_attempts
  WHERE exam_id = v_exam_id
    AND violations_count >= 3
    AND status = 'completed';
  
  -- Calculate adjusted pass rate
  IF v_total_attempts > 0 THEN
    SET v_adjusted_pass_rate = ((v_total_passes - v_violation_penalties) / v_total_attempts) * 100;
    IF v_adjusted_pass_rate < 0 THEN
      SET v_adjusted_pass_rate = 0.00;
    END IF;
  ELSE
    SET v_adjusted_pass_rate = 0.00;
  END IF;
  
  -- Determine status
  IF v_adjusted_pass_rate >= v_required_pass_rate THEN
    SET v_current_status = 'completed';
  ELSE
    SET v_current_status = 'open';
  END IF;
  
  -- Insert or update exam_level_status
  INSERT INTO exam_level_status (
    exam_series_id,
    difficulty_level,
    exam_id,
    total_attempts,
    total_passes,
    violation_penalties,
    adjusted_pass_rate,
    status,
    last_computed
  ) VALUES (
    p_exam_series_id,
    p_difficulty_level,
    v_exam_id,
    v_total_attempts,
    v_total_passes,
    v_violation_penalties,
    v_adjusted_pass_rate,
    v_current_status,
    NOW()
  )
  ON DUPLICATE KEY UPDATE
    exam_id = v_exam_id,
    total_attempts = v_total_attempts,
    total_passes = v_total_passes,
    violation_penalties = v_violation_penalties,
    adjusted_pass_rate = v_adjusted_pass_rate,
    status = v_current_status,
    last_computed = NOW(),
    updated_at = NOW();
END$$
DELIMITER ;

-- =====================================================
-- 7. Create trigger: after_exam_attempt_update
-- =====================================================
-- Automatically recompute level status when an attempt is completed
DROP TRIGGER IF EXISTS `after_exam_attempt_complete`$$
DELIMITER $$
CREATE TRIGGER `after_exam_attempt_complete` 
AFTER UPDATE ON `exam_attempts`
FOR EACH ROW
BEGIN
  DECLARE v_series_id INT;
  DECLARE v_difficulty ENUM('easy','medium','hard','expert');
  
  -- Only trigger if status changed to 'completed'
  IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
    -- Get series and difficulty from exam
    SELECT exam_series_id, difficulty_level
    INTO v_series_id, v_difficulty
    FROM exams
    WHERE id = NEW.exam_id
    LIMIT 1;
    
    -- If exam is part of a series, recompute status
    IF v_series_id IS NOT NULL THEN
      CALL compute_level_status(v_series_id, v_difficulty);
    END IF;
  END IF;
END$$
DELIMITER ;

-- =====================================================
-- 8. Seed initial exam series (optional demo data)
-- =====================================================
-- This creates a sample series linking existing demo exams
-- Adjust or remove based on your needs

-- Example: Link existing DEMO exams to a series
-- INSERT INTO exam_series (name, course, faculty_id, description) 
-- VALUES ('Demo Progression Series', 'General', 38, 'Sample 4-level difficulty progression');

-- SET @series_id = LAST_INSERT_ID();

-- UPDATE exams SET exam_series_id = @series_id, required_pass_rate = 70.00 WHERE id = 8;  -- Easy
-- UPDATE exams SET exam_series_id = @series_id, required_pass_rate = 70.00 WHERE id = 9;  -- Medium
-- UPDATE exams SET exam_series_id = @series_id, required_pass_rate = 70.00 WHERE id = 10; -- Hard
-- UPDATE exams SET exam_series_id = @series_id, required_pass_rate = 70.00 WHERE id = 11; -- Expert

-- Initialize level status for each difficulty
-- INSERT INTO exam_level_status (exam_series_id, difficulty_level, exam_id, status)
-- VALUES 
--   (@series_id, 'easy', 8, 'open'),
--   (@series_id, 'medium', 9, 'locked'),
--   (@series_id, 'hard', 10, 'locked'),
--   (@series_id, 'expert', 11, 'locked');

-- =====================================================
-- Migration complete
-- =====================================================
