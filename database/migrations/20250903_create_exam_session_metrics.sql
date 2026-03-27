-- Migration: Create exam_session_metrics (idempotent)
-- Date: 2025-09-03

CREATE TABLE IF NOT EXISTS `exam_session_metrics` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `exam_id` BIGINT UNSIGNED NULL,
  `difficulty` ENUM('easy','medium','hard','expert') NOT NULL,
  `window_index` INT NOT NULL DEFAULT 0,
  `answers_count` INT NOT NULL DEFAULT 0,
  `passed_count` INT NOT NULL DEFAULT 0,
  `pass_rate` DECIMAL(5,2) GENERATED ALWAYS AS (CASE WHEN `answers_count` > 0 THEN (`passed_count` / `answers_count`) * 100 ELSE 0 END) VIRTUAL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_session_difficulty_window` (`session_id`, `difficulty`, `window_index`),
  KEY `idx_session_metrics_session` (`session_id`),
  KEY `idx_session_metrics_exam` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
