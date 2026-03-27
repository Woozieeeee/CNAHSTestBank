-- ============================================
-- Migration: Create Faculty Courses Assignment Table
-- Purpose: Track which courses/subjects each faculty teaches
-- Date: 2025-10-06
-- ============================================

USE `exam_system`;

-- ============================================
-- Create faculty_courses table
-- ============================================
CREATE TABLE IF NOT EXISTS `faculty_courses` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_faculty_course` (`faculty_id`, `course_name`, `semester`, `academic_year`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course_name`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_faculty_courses_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Seed with existing courses from exams table
-- ============================================
INSERT IGNORE INTO `faculty_courses` (`faculty_id`, `course_name`, `status`)
SELECT DISTINCT 
    e.created_by_id as faculty_id,
    e.course as course_name,
    'active' as status
FROM exams e
WHERE e.course IS NOT NULL 
  AND e.course != ''
  AND e.created_by_id IS NOT NULL;

-- ============================================
-- Verification
-- ============================================
DESCRIBE faculty_courses;

SELECT 'Faculty courses table created and seeded!' AS Status,
       COUNT(*) AS Courses_Added
FROM faculty_courses;
