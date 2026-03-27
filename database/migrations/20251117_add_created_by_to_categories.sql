-- Migration: Add created_by to resource_categories for faculty ownership
-- Date: 2025-11-17
-- Purpose: Enable scoping of categories to the faculty who created them

START TRANSACTION;

-- Add created_by column to resource_categories
ALTER TABLE `resource_categories`
ADD COLUMN `created_by` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `color`,
ADD KEY `idx_resource_categories_created_by` (`created_by`),
ADD CONSTRAINT `fk_resource_categories_created_by`
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
  ON UPDATE CASCADE ON DELETE SET NULL;

-- Backfill created_by for existing categories based on faculty who uploaded resources in that category
UPDATE `resource_categories` rc
SET rc.created_by = (
  SELECT DISTINCT fr.faculty_id
  FROM `faculty_resources` fr
  WHERE fr.category_id = rc.id
  LIMIT 1
)
WHERE rc.created_by IS NULL
  AND EXISTS (
    SELECT 1 FROM `faculty_resources` fr
    WHERE fr.category_id = rc.id
  );

-- Verify the backfill
SELECT 'Categories with created_by assigned:' as status, COUNT(*) as count
FROM `resource_categories`
WHERE created_by IS NOT NULL;

SELECT 'Categories without created_by (shared/system):' as status, COUNT(*) as count
FROM `resource_categories`
WHERE created_by IS NULL;

COMMIT;

SELECT 'Migration complete: created_by column added to resource_categories' AS status_message;
