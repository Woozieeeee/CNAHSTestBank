-- Migration: Add Section Scoping to Resources and Exams
-- Date: 2025-11-13
-- Purpose: Enable section-based visibility for faculty resources and exams

-- Add section_id to faculty_resources (must match sections.id type: bigint unsigned)
ALTER TABLE `faculty_resources`
ADD COLUMN `section_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `faculty_id`,
ADD KEY `idx_faculty_resources_section_id` (`section_id`),
ADD CONSTRAINT `fk_faculty_resources_section`
  FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

-- Add section_id to exams (must match sections.id type: bigint unsigned)
ALTER TABLE `exams`
ADD COLUMN `section_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `faculty_id`,
ADD KEY `idx_exams_section_id` (`section_id`),
ADD CONSTRAINT `fk_exams_section`
  FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

-- Add visibility column to resources for explicit control
ALTER TABLE `faculty_resources`
MODIFY COLUMN `is_active` TINYINT(1) DEFAULT 1 COMMENT 'Resource is active and visible to students';

-- Add audit columns if not present
ALTER TABLE `faculty_resources`
ADD COLUMN `visibility` ENUM('published', 'draft', 'archived') DEFAULT 'published' AFTER `is_active`;

-- Create index for efficient student queries   
CREATE INDEX `idx_faculty_resources_section_active` ON `faculty_resources`(`section_id`, `is_active`, `created_at`);
CREATE INDEX `idx_exams_section_status` ON `exams`(`section_id`, `status`, `start_time`);

-- Optional: Seed existing resources/exams with default section (COMMENTED OUT)
-- Only run this if you want to preserve existing data by assigning to first section
-- WARNING: This will assign ALL existing resources/exams to the faculty's FIRST section

-- UPDATE faculty_resources fr
-- JOIN (
--     SELECT faculty_id, MIN(section_id) as first_section_id
--     FROM section_faculty
--     GROUP BY faculty_id
-- ) sf ON fr.faculty_id = sf.faculty_id
-- SET fr.section_id = sf.first_section_id
-- WHERE fr.section_id IS NULL;

-- UPDATE exams e
-- JOIN (
--     SELECT faculty_id, MIN(section_id) as first_section_id
--     FROM section_faculty
--     GROUP BY faculty_id
-- ) sf ON e.faculty_id = sf.faculty_id
-- SET e.section_id = sf.first_section_id
-- WHERE e.section_id IS NULL;

-- Verification queries (run after migration)
-- SELECT COUNT(*) as resources_without_section FROM faculty_resources WHERE section_id IS NULL;
-- SELECT COUNT(*) as exams_without_section FROM exams WHERE section_id IS NULL;
-- SELECT COUNT(*) as resources_with_section FROM faculty_resources WHERE section_id IS NOT NULL;
-- SELECT COUNT(*) as exams_with_section FROM exams WHERE section_id IS NOT NULL;
