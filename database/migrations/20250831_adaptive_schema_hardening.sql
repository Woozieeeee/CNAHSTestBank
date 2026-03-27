-- Adaptive schema hardening migration (idempotent where possible)
-- 1) Add paused fields to exam_adaptive_stats if missing
ALTER TABLE `exam_adaptive_stats`
  ADD COLUMN IF NOT EXISTS `paused` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `paused_reason` VARCHAR(255) NULL;

-- 2) Add timestamps to exam_adaptive_stats if missing
ALTER TABLE `exam_adaptive_stats`
  ADD COLUMN IF NOT EXISTS `created_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL;

-- 3) Ensure unique key on (flow_id, level_index) only if it doesn't exist
SET @dbname = DATABASE();
SET @tablename = 'exam_adaptive_stats';
SET @indexname = 'uniq_flow_level';
SET @prepstmt = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.statistics 
   WHERE table_schema = @dbname 
   AND table_name = @tablename 
   AND index_name = @indexname) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE `', @tablename, '` ADD UNIQUE KEY `', @indexname, '` (`flow_id`, `level_index`)')
));

PREPARE stmt FROM @prepstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4) Create exam_student_progress table if not exists
CREATE TABLE IF NOT EXISTS `exam_student_progress` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(64) NOT NULL,
  `flow_id` INT NOT NULL,
  `current_level` INT NOT NULL DEFAULT 1,
  `status` ENUM('in_progress','failed','completed','blocked') NOT NULL DEFAULT 'in_progress',
  `last_attempt_at` DATETIME NULL,
  `next_eligible_at` DATETIME NULL,
  UNIQUE KEY `uniq_student_flow` (`student_id`, `flow_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
