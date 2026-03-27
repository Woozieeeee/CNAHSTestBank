-- Create table: resource_categories
CREATE TABLE IF NOT EXISTS `resource_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_resource_categories_name` (`name`),
  UNIQUE KEY `uq_resource_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed initial subject-based categories
INSERT INTO `resource_categories` (`name`, `slug`, `is_active`)
VALUES
  ('Anatomy', 'anatomy', 1),
  ('Nursing', 'nursing', 1),
  ('Ethics', 'ethics', 1),
  ('Pharmacology', 'pharmacology', 1)
ON DUPLICATE KEY UPDATE
  `is_active` = VALUES(`is_active`),
  `updated_at` = CURRENT_TIMESTAMP;
