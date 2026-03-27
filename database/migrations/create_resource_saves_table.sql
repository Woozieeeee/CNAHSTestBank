-- ============================================
-- Migration: Create resource_saves table
-- Handles student saved/bookmarked resources
-- Date: 2025-10-20
-- ============================================

USE `exam_system`;

-- Check if table exists, create if not
CREATE TABLE IF NOT EXISTS `resource_saves` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` bigint(20) UNSIGNED NOT NULL,
  `position` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_resource` (`user_id`,`resource_id`),
  KEY `idx_user_position` (`user_id`,`position`),
  KEY `fk_resource_saves_resource` (`resource_id`),
  CONSTRAINT `fk_resource_saves_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resource_saves_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify table creation
SELECT 'resource_saves table created successfully' as status;
