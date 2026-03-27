-- ============================================
-- Migration: Section Management Foundations
-- Purpose: Establish normalized sections and assignment tables
-- Date: 2025-11-13
-- ============================================

USE `exam_system`;

START TRANSACTION;

-- ------------------------------------------------------------
-- 1. Create sections table (idempotent)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sections` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Human readable section label (e.g. Section 1)',
  `code` varchar(50) DEFAULT NULL COMMENT 'Optional short code (e.g. SEC-1)',
  `course_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Optional link to courses table',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Admin who created the section',
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Admin who last updated the section',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_sections_name` (`name`),
  UNIQUE KEY `ux_sections_code` (`code`),
  KEY `idx_sections_course` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure foreign key to courses when table exists
ALTER TABLE `sections`
  ADD CONSTRAINT `fk_sections_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- 2. Create section_students table (idempotent)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `section_students` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Admin or automation user ID',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','completed','transferred','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_section_student_unique` (`section_id`, `student_id`),
  KEY `idx_section_students_section` (`section_id`),
  KEY `idx_section_students_student` (`student_id`),
  KEY `idx_section_students_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `section_students`
  ADD CONSTRAINT `fk_section_students_section`
    FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_students_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_students_assigned_by`
    FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- 3. Create section_faculty table (idempotent)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `section_faculty` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `primary_contact` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Marks primary faculty for the section',
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_section_faculty_unique` (`section_id`, `faculty_id`),
  KEY `idx_section_faculty_section` (`section_id`),
  KEY `idx_section_faculty_faculty` (`faculty_id`),
  KEY `idx_section_faculty_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `section_faculty`
  ADD CONSTRAINT `fk_section_faculty_section`
    FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_faculty_faculty`
    FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_faculty_assigned_by`
    FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- 4. Extend pre_approved_ids with section reference (idempotent)
-- ------------------------------------------------------------
ALTER TABLE `pre_approved_ids`
  ADD COLUMN IF NOT EXISTS `section_id` bigint(20) UNSIGNED NULL AFTER `type`;

ALTER TABLE `pre_approved_ids`
  ADD KEY `idx_preapproved_section` (`section_id`);

ALTER TABLE `pre_approved_ids`
  ADD CONSTRAINT `fk_preapproved_section`
    FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- 5. Seed default sections from existing distinct student_courses entries
-- ------------------------------------------------------------
INSERT INTO `sections` (`name`, `code`, `created_at`, `updated_at`)
SELECT DISTINCT
    sc.section AS name,
    sc.section AS code,
    NOW(),
    NOW()
FROM `student_courses` sc
LEFT JOIN `sections` s ON s.name = sc.section
WHERE sc.section IS NOT NULL
  AND sc.section <> ''
  AND s.id IS NULL;

COMMIT;

SELECT 'Sections migration complete' AS status_message;
