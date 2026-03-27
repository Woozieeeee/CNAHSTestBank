-- ============================================
-- Migration: Create Enrollment Requests Table
-- Purpose: Track student enrollment requests requiring faculty approval
-- Date: 2025-10-06
-- ============================================

USE `exam_system`;

-- ============================================
-- Create enrollment_requests table
-- ============================================
CREATE TABLE IF NOT EXISTS `enrollment_requests` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(50) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL COMMENT 'Requested faculty/teacher',
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL COMMENT 'Student notes/reason for enrollment',
  `rejection_reason` text DEFAULT NULL COMMENT 'Faculty reason for rejection',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL COMMENT 'When approved/rejected',
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Faculty who processed',
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_status` (`status`),
  KEY `idx_requested` (`requested_at`),
  KEY `idx_student_status` (`student_id`, `status`),
  KEY `idx_faculty_status` (`faculty_id`, `status`),
  CONSTRAINT `fk_enroll_req_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enroll_req_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Verification
-- ============================================
DESCRIBE enrollment_requests;

SELECT 'Enrollment requests table created successfully!' AS Status;
