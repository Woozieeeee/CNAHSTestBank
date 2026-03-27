-- ============================================
-- Clean Migration: Enrollment System
-- Handles existing constraints gracefully
-- Date: 2025-10-05
-- ============================================

USE `exam_system`;

-- ============================================
-- Drop existing tables if they exist (clean slate)
-- ============================================
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `exam_answers`;
DROP TABLE IF EXISTS `exam_attempts`;
DROP TABLE IF EXISTS `exam_enrollments`;
DROP TABLE IF EXISTS `student_courses`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- Create exam_enrollments table
-- ============================================
CREATE TABLE `exam_enrollments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `enrolled_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Faculty who enrolled the student',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('enrolled','started','completed','cancelled') NOT NULL DEFAULT 'enrolled',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_enrollment` (`exam_id`, `student_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_status` (`status`),
  KEY `idx_enrollment_status` (`status`, `exam_id`),
  CONSTRAINT `fk_enrollment_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Create exam_attempts table
-- ============================================
CREATE TABLE `exam_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_number` int(11) NOT NULL DEFAULT 1,
  `started_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `time_taken` int(11) DEFAULT NULL COMMENT 'Time taken in seconds',
  `score` decimal(5,2) DEFAULT NULL,
  `max_score` decimal(5,2) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `status` enum('in_progress','submitted','graded','abandoned') NOT NULL DEFAULT 'in_progress',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `violations_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_exam_student` (`exam_id`, `student_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_status` (`status`),
  KEY `idx_submitted` (`submitted_at`),
  KEY `idx_score` (`score`),
  CONSTRAINT `fk_attempt_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempt_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Create exam_answers table
-- ============================================
CREATE TABLE `exam_answers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_text` text DEFAULT NULL,
  `selected_option` varchar(10) DEFAULT NULL COMMENT 'For MC: A, B, C, D',
  `is_correct` tinyint(1) DEFAULT NULL,
  `points_earned` decimal(5,2) DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT NULL,
  `time_spent` int(11) DEFAULT NULL COMMENT 'Time spent on question in seconds',
  PRIMARY KEY (`id`),
  KEY `idx_attempt` (`attempt_id`),
  KEY `idx_question` (`question_id`),
  CONSTRAINT `fk_answer_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Create student_courses table
-- ============================================
CREATE TABLE `student_courses` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(50) DEFAULT NULL,
  `faculty_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Assigned faculty/instructor',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','completed','dropped') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course_name`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_student_course_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_course_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insert sample enrollments (optional - for testing)
-- ============================================
-- Enroll student ID 36 to demo exams
INSERT IGNORE INTO `exam_enrollments` (`exam_id`, `student_id`, `enrolled_by`, `status`) VALUES
(1, 36, 5, 'enrolled'),
(2, 36, 5, 'enrolled'),
(8, 36, 5, 'enrolled'),
(9, 36, 5, 'enrolled'),
(10, 36, 5, 'enrolled');

-- Simple verification without information_schema (requires USE exam_system)
SHOW TABLES LIKE 'exam_%';

DESCRIBE exam_enrollments;
DESCRIBE exam_attempts;
DESCRIBE exam_answers;
DESCRIBE student_courses;
