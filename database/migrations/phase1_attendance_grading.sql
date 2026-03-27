-- ============================================================================
-- Phase 1: Exam-Based Attendance & Automatic Grading Migration
-- ============================================================================
-- Date: 2025-10-12
-- Purpose: Add tables and logic for automatic attendance and grade computation
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00";

-- ============================================================================
-- Table: exam_attendance
-- Purpose: Track student attendance based on exam submissions
-- ============================================================================

CREATE TABLE IF NOT EXISTS `exam_attendance` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` int(11) NOT NULL,
  `course` varchar(100) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'From exam creator',
  `attempt_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Links to exam_attempts',
  
  -- Attendance Details
  `status` enum('present','absent','late','excused') NOT NULL DEFAULT 'present',
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `remarks` varchar(255) DEFAULT NULL,
  
  -- Auto-computed fields
  `was_late` tinyint(1) DEFAULT 0 COMMENT 'Started after scheduled time',
  `minutes_late` int(11) DEFAULT 0,
  
  -- Metadata
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance` (`student_id`, `exam_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_course` (`course`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_attempt` (`attempt_id`),
  KEY `idx_marked` (`marked_at`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Table: course_exam_weights
-- Purpose: Faculty-defined weights for exams in grade computation
-- ============================================================================

CREATE TABLE IF NOT EXISTS `course_exam_weights` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `course` varchar(100) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Percentage weight (0-100)',
  `category` enum('quiz','midterm','final','project','assignment') DEFAULT 'quiz',
  
  -- Metadata
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_exam_weight` (`faculty_id`, `course`, `exam_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Table: computed_course_grades
-- Purpose: Store automatically computed student grades per course
-- ============================================================================

CREATE TABLE IF NOT EXISTS `computed_course_grades` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `course` varchar(100) NOT NULL,
  
  -- Grade Components
  `weighted_score` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of (exam_score * weight)',
  `total_weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of weights used',
  `final_grade` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Normalized to 100',
  `letter_grade` varchar(5) DEFAULT NULL COMMENT 'A, B+, B, C+, etc.',
  
  -- Statistics
  `exams_taken` int(11) DEFAULT 0,
  `exams_total` int(11) DEFAULT 0,
  `completion_rate` decimal(5,2) DEFAULT 0.00,
  
  -- Status
  `status` enum('in_progress','completed','failed','withdrawn') DEFAULT 'in_progress',
  `last_computed` timestamp NOT NULL DEFAULT current_timestamp(),
  
  -- Metadata
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_course` (`student_id`, `faculty_id`, `course`),
  KEY `idx_student` (`student_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course`),
  KEY `idx_final_grade` (`final_grade`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Table: exam_access_logs
-- Purpose: Audit trail for exam access attempts and violations
-- ============================================================================

CREATE TABLE IF NOT EXISTS `exam_access_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` int(11) NOT NULL,
  `action` enum('view','start','submit','early_access','locked') NOT NULL,
  `status` enum('success','denied','error') NOT NULL,
  `reason` varchar(255) DEFAULT NULL COMMENT 'Denial/error reason',
  
  -- Context
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  
  -- Metadata
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_action` (`action`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Trigger: after_exam_submit
-- Purpose: Automatically mark attendance when student submits exam
-- ============================================================================

DELIMITER $$

DROP TRIGGER IF EXISTS `after_exam_submit`$$

CREATE TRIGGER `after_exam_submit`
AFTER INSERT ON `exam_attempts`
FOR EACH ROW
BEGIN
    DECLARE exam_course VARCHAR(100);
    DECLARE exam_creator BIGINT(20) UNSIGNED;
    DECLARE exam_start DATETIME;
    DECLARE attempt_start DATETIME;
    DECLARE late_minutes INT;
    DECLARE is_late TINYINT(1);
    
    -- Get exam details
    SELECT course, created_by_id, start_time
    INTO exam_course, exam_creator, exam_start
    FROM exams
    WHERE id = NEW.exam_id
    LIMIT 1;
    
    -- Get attempt start time
    SET attempt_start = NEW.started_at;
    
    -- Calculate if late
    IF exam_start IS NOT NULL AND attempt_start > exam_start THEN
        SET is_late = 1;
        SET late_minutes = TIMESTAMPDIFF(MINUTE, exam_start, attempt_start);
    ELSE
        SET is_late = 0;
        SET late_minutes = 0;
    END IF;
    
    -- Insert or update attendance record
    INSERT INTO exam_attendance (
        student_id,
        exam_id,
        course,
        faculty_id,
        attempt_id,
        status,
        was_late,
        minutes_late,
        marked_at
    ) VALUES (
        NEW.student_id,
        NEW.exam_id,
        exam_course,
        exam_creator,
        NEW.id,
        IF(is_late = 1, 'late', 'present'),
        is_late,
        late_minutes,
        NOW()
    )
    ON DUPLICATE KEY UPDATE
        attempt_id = NEW.id,
        status = IF(is_late = 1, 'late', 'present'),
        was_late = is_late,
        minutes_late = late_minutes,
        marked_at = NOW(),
        updated_at = NOW();
        
    -- Trigger grade computation
    CALL compute_course_grade(NEW.student_id, exam_course, exam_creator);
END$$

DELIMITER ;

-- ============================================================================
-- Stored Procedure: compute_course_grade
-- Purpose: Calculate student's weighted grade for a course
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `compute_course_grade`$$

CREATE PROCEDURE `compute_course_grade`(
    IN p_student_id BIGINT(20) UNSIGNED,
    IN p_course VARCHAR(100),
    IN p_faculty_id BIGINT(20) UNSIGNED
)
BEGIN
    DECLARE v_weighted_score DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_total_weight DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_final_grade DECIMAL(5,2) DEFAULT 0.00;
    DECLARE v_exams_taken INT DEFAULT 0;
    DECLARE v_exams_total INT DEFAULT 0;
    DECLARE v_completion_rate DECIMAL(5,2) DEFAULT 0.00;
    DECLARE v_letter_grade VARCHAR(5);
    
    -- Calculate weighted score
    SELECT 
        COALESCE(SUM(
            (ea.score / e.total_questions * 100) * (cew.weight / 100)
        ), 0),
        COALESCE(SUM(cew.weight), 0),
        COUNT(DISTINCT ea.exam_id)
    INTO 
        v_weighted_score,
        v_total_weight,
        v_exams_taken
    FROM exam_attempts ea
    INNER JOIN exams e ON ea.exam_id = e.id
    INNER JOIN course_exam_weights cew ON cew.exam_id = e.id 
        AND cew.faculty_id = p_faculty_id 
        AND cew.course = p_course
    WHERE ea.student_id = p_student_id
        AND e.course = p_course
        AND ea.status = 'completed'
    GROUP BY ea.student_id;
    
    -- Get total exams for course
    SELECT COUNT(DISTINCT e.id)
    INTO v_exams_total
    FROM exams e
    INNER JOIN course_exam_weights cew ON cew.exam_id = e.id
    WHERE cew.faculty_id = p_faculty_id
        AND cew.course = p_course;
    
    -- Calculate final grade (normalize if weights don't sum to 100)
    IF v_total_weight > 0 THEN
        SET v_final_grade = (v_weighted_score / v_total_weight) * 100;
    ELSE
        SET v_final_grade = 0.00;
    END IF;
    
    -- Calculate completion rate
    IF v_exams_total > 0 THEN
        SET v_completion_rate = (v_exams_taken / v_exams_total) * 100;
    ELSE
        SET v_completion_rate = 0.00;
    END IF;
    
    -- Determine letter grade
    SET v_letter_grade = CASE
        WHEN v_final_grade >= 97 THEN 'A+'
        WHEN v_final_grade >= 93 THEN 'A'
        WHEN v_final_grade >= 90 THEN 'A-'
        WHEN v_final_grade >= 87 THEN 'B+'
        WHEN v_final_grade >= 83 THEN 'B'
        WHEN v_final_grade >= 80 THEN 'B-'
        WHEN v_final_grade >= 77 THEN 'C+'
        WHEN v_final_grade >= 73 THEN 'C'
        WHEN v_final_grade >= 70 THEN 'C-'
        WHEN v_final_grade >= 67 THEN 'D+'
        WHEN v_final_grade >= 63 THEN 'D'
        WHEN v_final_grade >= 60 THEN 'D-'
        ELSE 'F'
    END;
    
    -- Insert or update computed grade
    INSERT INTO computed_course_grades (
        student_id,
        faculty_id,
        course,
        weighted_score,
        total_weight,
        final_grade,
        letter_grade,
        exams_taken,
        exams_total,
        completion_rate,
        status,
        last_computed
    ) VALUES (
        p_student_id,
        p_faculty_id,
        p_course,
        v_weighted_score,
        v_total_weight,
        v_final_grade,
        v_letter_grade,
        v_exams_taken,
        v_exams_total,
        v_completion_rate,
        IF(v_completion_rate >= 100, 'completed', 'in_progress'),
        NOW()
    )
    ON DUPLICATE KEY UPDATE
        weighted_score = v_weighted_score,
        total_weight = v_total_weight,
        final_grade = v_final_grade,
        letter_grade = v_letter_grade,
        exams_taken = v_exams_taken,
        exams_total = v_exams_total,
        completion_rate = v_completion_rate,
        status = IF(v_completion_rate >= 100, 'completed', 'in_progress'),
        last_computed = NOW(),
        updated_at = NOW();
END$$

DELIMITER ;

-- ============================================================================
-- Add Foreign Keys (if not exists)
-- ============================================================================

-- exam_attendance foreign keys
ALTER TABLE `exam_attendance`
  ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

-- course_exam_weights foreign keys
ALTER TABLE `course_exam_weights`
  ADD CONSTRAINT `fk_weight_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_weight_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

-- computed_course_grades foreign keys
ALTER TABLE `computed_course_grades`
  ADD CONSTRAINT `fk_grade_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_grade_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- exam_access_logs foreign keys
ALTER TABLE `exam_access_logs`
  ADD CONSTRAINT `fk_log_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_log_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

-- ============================================================================
-- Migration Complete
-- ============================================================================

SELECT 'Phase 1 migration completed successfully!' AS status;
