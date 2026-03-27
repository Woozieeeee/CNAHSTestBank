-- Create table: resource_access_logs
CREATE TABLE IF NOT EXISTS `resource_access_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resource_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `action` ENUM('view','stream','download') NOT NULL,
  `ip` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_resource_id` (`resource_id`),
  KEY `idx_logs_user_id` (`user_id`),
  KEY `idx_logs_created_at` (`created_at`),
  CONSTRAINT `fk_logs_resource`
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
