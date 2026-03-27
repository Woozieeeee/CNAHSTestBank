-- Migration: Create exam_notifications (idempotent)
-- Date: 2025-09-03

CREATE TABLE IF NOT EXISTS `exam_notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `exam_id` BIGINT UNSIGNED NULL,
  `recipient_role` ENUM('faculty','admin','super_admin') NOT NULL,
  `channel` ENUM('in_app','email') NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `meta_json` JSON NULL,
  `sent_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exam_notifications_session` (`session_id`),
  KEY `idx_exam_notifications_exam` (`exam_id`),
  KEY `idx_exam_notifications_role_channel` (`recipient_role`, `channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
