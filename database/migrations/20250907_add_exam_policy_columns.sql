-- 20250907_add_exam_policy_columns.sql
-- Adds admin-configurable policy flags to exams table. Safe to run multiple times.

START TRANSACTION;

-- require_fullscreen
ALTER TABLE `exams`
  ADD COLUMN IF NOT EXISTS `require_fullscreen` TINYINT(1) NOT NULL DEFAULT 1 AFTER `duration`;

-- max_violations
ALTER TABLE `exams`
  ADD COLUMN IF NOT EXISTS `max_violations` INT NOT NULL DEFAULT 3 AFTER `require_fullscreen`;

-- allow_copy
ALTER TABLE `exams`
  ADD COLUMN IF NOT EXISTS `allow_copy` TINYINT(1) NOT NULL DEFAULT 0 AFTER `max_violations`;

-- auto_submit_on_exit
ALTER TABLE `exams`
  ADD COLUMN IF NOT EXISTS `auto_submit_on_exit` TINYINT(1) NOT NULL DEFAULT 0 AFTER `allow_copy`;

COMMIT;
