-- Migration: Add parent_id to resource_comments for threading
-- Date: 2025-09-11

ALTER TABLE `resource_comments`
  ADD COLUMN `parent_id` BIGINT UNSIGNED NULL AFTER `user_id`;

-- Backfill: ensure parent_id NULL by default (existing rows remain top-level)
UPDATE `resource_comments` SET `parent_id` = NULL WHERE `parent_id` IS NULL;

-- Add index for parent lookups
CREATE INDEX `idx_resource_comments_parent_created` ON `resource_comments` (`parent_id`, `created_at`);

-- Foreign key to enable cascade delete of replies when parent is deleted
ALTER TABLE `resource_comments`
  ADD CONSTRAINT `fk_resource_comments_parent`
  FOREIGN KEY (`parent_id`) REFERENCES `resource_comments`(`id`)
  ON DELETE CASCADE;
