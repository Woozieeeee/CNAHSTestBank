-- Create table: resource_progress
CREATE TABLE IF NOT EXISTS `resource_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resource_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `last_position_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_progress_resource_user` (`resource_id`, `user_id`),
  KEY `idx_progress_user_id` (`user_id`),
  CONSTRAINT `fk_progress_resource`
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
