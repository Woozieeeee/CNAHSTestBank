-- Reworked pre_approved_ids table with sample data
-- Use this script to recreate the table and insert test values

DROP TABLE IF EXISTS `pre_approved_ids`;
CREATE TABLE `pre_approved_ids` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_number` VARCHAR(20) NOT NULL COMMENT 'Student ID (22-08364) or Faculty ID (F-23-101)',
  `email` VARCHAR(100) DEFAULT NULL COMMENT 'Optional: Pre-approved email',
  `type` ENUM('student','faculty') NOT NULL,
  `status` ENUM('pending','used') NOT NULL DEFAULT 'pending',
  `user_id` BIGINT(10) UNSIGNED DEFAULT NULL COMMENT 'Links to users.id after registration',
  `created_by` BIGINT(10) UNSIGNED DEFAULT NULL COMMENT 'Admin who added this ID',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_id_number` (`id_number`),
  KEY `idx_type_status` (`type`,`status`),
  KEY `fk_user` (`user_id`),
  KEY `fk_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample records for testing
INSERT INTO `pre_approved_ids` (`id_number`, `email`, `type`, `status`, `created_by`) VALUES
  ('22-10001', 'student1@example.com', 'student', 'pending', 1),
  ('22-10002', 'student2@example.com', 'student', 'pending', 1),
  ('F-20001', 'faculty1@example.com', 'faculty', 'pending', 1),
  ('F-20002', 'faculty2@example.com', 'faculty', 'pending', 1);
