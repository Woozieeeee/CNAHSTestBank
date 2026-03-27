-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 14, 2025 at 04:41 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `exam_system`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `compute_course_grade` (IN `p_student_id` BIGINT(20) UNSIGNED, IN `p_course` VARCHAR(100), IN `p_faculty_id` BIGINT(20) UNSIGNED)   BEGIN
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

-- --------------------------------------------------------

--
-- Table structure for table `active_sessions`
--

CREATE TABLE `active_sessions` (
  `session_id` varchar(128) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `role` enum('super_admin','admin','faculty','student') DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `active_sessions`
--

INSERT INTO `active_sessions` (`session_id`, `user_id`, `role`, `ip_address`, `user_agent`, `last_activity`, `created_at`, `updated_at`) VALUES
('0ol7bea18mq1jhcafltjvpm7u8', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 19:48:49', '2025-10-13 19:38:13', '2025-10-13 19:48:49'),
('1li139bi9j6gshoob7hagcq8i4', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-14 01:45:10', '2025-10-14 01:45:06', '2025-10-14 01:45:10'),
('3kpotb49af34m59s96fhiloddd', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 13:03:00', '2025-10-13 12:53:00', '2025-10-13 13:03:00'),
('495h9rq9esu110se2am9ec00i0', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 21:57:28', '2025-10-13 21:44:11', '2025-10-13 21:57:28'),
('4pb9eh119ms7a8mf8q22fr6201', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-12 12:50:03', '2025-10-12 12:27:09', '2025-10-12 12:50:03'),
('cmofd0j99j9ffnr65lnhd03cgl', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-14 20:08:36', '2025-10-14 20:08:31', '2025-10-14 20:08:36'),
('elg3oohg7lo49desoomjhn5rh1', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 10:14:53', '2025-10-13 09:55:40', '2025-10-13 10:14:53'),
('gp0l8h1nfol9t5m5q0c74k9724', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-14 22:27:58', '2025-10-14 22:26:52', '2025-10-14 22:27:58'),
('gt4oosne8g3u3nohf91bhd38ge', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 20:58:18', '2025-10-13 20:43:14', '2025-10-13 20:58:18'),
('i6pridps91vsh9vnm7ub36h53u', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-14 00:32:37', '2025-10-14 00:08:54', '2025-10-14 00:32:37'),
('ibf8ve0362ip718kspsu7nmsq7', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 09:09:14', '2025-10-13 08:29:29', '2025-10-13 09:09:14'),
('ivpu2fifsdg10h1apoan1k33hn', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 12:34:49', '2025-10-13 10:37:52', '2025-10-13 12:34:49'),
('te8d59sdboav10endnjo0gdaf8', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 16:38:58', '2025-10-13 14:16:15', '2025-10-13 16:38:58');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '[]' CHECK (json_valid(`permissions`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `user_id`, `permissions`, `created_at`, `updated_at`) VALUES
(1, 5, '[\"manage_faculty_students\",\"manage_exams\",\"manage_question_bank\",\"track_violations\",\"manage_announcements\",\"manage_academic_calendar\",\"generate_reports\",\"manage_admin_settings\"]', '2025-05-29 21:40:57', '2025-06-03 16:09:25'),
(9, 19, '[]', '2025-06-01 11:48:52', '2025-06-04 04:52:42');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `category` enum('important','general','event','course') NOT NULL DEFAULT 'general',
  `priority` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1=low, 2=medium, 3=high, 4=urgent',
  `author_name` varchar(100) NOT NULL DEFAULT 'System',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `author_id` int(11) DEFAULT NULL COMMENT 'Reference to admin/teacher who created it',
  `type` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `category`, `priority`, `author_name`, `is_active`, `author_id`, `type`, `created_at`, `updated_at`) VALUES
(1, '­ƒÄô Final Exam Schedule Released', '<p>The final examination schedule for the current semester has been released. Please review your exam dates and times carefully.</p>\n  <h6>Key Information:</h6>\n  <ul>\n    <li>Exams will be held from <strong>December 5 to December 15, 2024</strong></li>\n    <li>All students must present their university ID to enter the examination room</li>\n    <li>Students with approved accommodations should contact the Office of Disability Services at least two weeks before their exam date</li>\n    <li>The full exam schedule is available on the university website and in your student portal</li>\n  </ul>\n  <div class=\"alert alert-info mt-3\">\n    <strong>Note:</strong> If you have three or more exams scheduled on the same day, you may be eligible for an exam rescheduling. Please contact the Registrar\'s Office immediately.\n  </div>', 'important', 4, 'Registrar\'s Office', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(2, '­ƒöº System Maintenance Notice', '<p>The student portal will be unavailable due to scheduled maintenance on <strong>Sunday, December 3, from 2:00 AM to 6:00 AM EST</strong>. Please plan accordingly and complete any time-sensitive tasks before this maintenance window.</p>\n  <h6>Affected Systems:</h6>\n  <ul>\n    <li>Student Portal</li>\n    <li>Learning Management System</li>\n    <li>Email Services</li>\n    <li>Library Database Access</li>\n  </ul>\n  <p>This maintenance is necessary to implement critical security updates and performance improvements. We apologize for any inconvenience this may cause.</p>\n  <p>For urgent matters during maintenance, please contact the IT Help Desk at <a href=\"mailto:helpdesk@university.edu\">helpdesk@university.edu</a> or call (555) 123-4567.</p>', 'important', 3, 'IT Department', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(3, '­ƒôÜ Library Hours Extended for Finals', '<p>The university library will extend its hours during the final exam period to better support your studies.</p>\n  <h6>Extended Hours:</h6>\n  <ul>\n    <li><strong>Starting December 1:</strong> Library will be open 24/7</li>\n    <li><strong>Duration:</strong> Until the end of the exam period on December 15</li>\n    <li><strong>Study Rooms:</strong> Available for reservation online</li>\n    <li><strong>Quiet Zones:</strong> Designated areas for silent study</li>\n  </ul>\n  <p>Additional resources including laptops, chargers, and study materials will be available at the circulation desk.</p>', 'general', 2, 'University Library', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(4, '­ƒÅÑ Nursing Career Fair 2024', '<p>Join us for the annual Nursing Career Fair featuring over 30 healthcare organizations from across the region!</p>\n  <h6>Event Details:</h6>\n  <ul>\n    <li><strong>Date:</strong> November 15, 2024</li>\n    <li><strong>Time:</strong> 10:00 AM - 3:00 PM</li>\n    <li><strong>Location:</strong> Student Union Building, Main Hall</li>\n    <li><strong>Dress Code:</strong> Professional attire recommended</li>\n  </ul>\n  <h6>Participating Organizations:</h6>\n  <p>Major hospitals, clinics, home health agencies, and specialty care facilities will be present to discuss:</p>\n  <ul>\n    <li>Full-time and part-time opportunities</li>\n    <li>Internship and residency programs</li>\n    <li>Continuing education support</li>\n    <li>Benefits and compensation packages</li>\n  </ul>\n  <p>Bring multiple copies of your resume and be prepared for on-the-spot interviews!</p>', 'event', 2, 'Career Services', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(5, '­ƒôï Nursing 301: Assignment Update', '<p>Important update regarding the Case Study Analysis assignment for Nursing 301.</p>\n  <h6>Changes:</h6>\n  <ul>\n    <li><strong>New Deadline:</strong> November 25, 2024 (extended from November 20)</li>\n    <li><strong>Updated Rubric:</strong> Available on the course page</li>\n    <li><strong>Additional Resources:</strong> Sample case studies added to course materials</li>\n  </ul>\n  <h6>Requirements Reminder:</h6>\n  <ul>\n    <li>Minimum 1,500 words</li>\n    <li>APA format required</li>\n    <li>At least 5 peer-reviewed sources</li>\n    <li>Include nursing diagnosis and care plan</li>\n  </ul>\n  <p>Office hours are available Monday and Wednesday 2-4 PM for questions. Please email to schedule an appointment if these times don\'t work for you.</p>', 'course', 2, 'Dr. Sarah Johnson', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(6, '­ƒÄë Student Success Workshop Series', '<p>Join our comprehensive workshop series designed to enhance your academic and professional success!</p>\n  <h6>Upcoming Workshops:</h6>\n  <ul>\n    <li><strong>Time Management Mastery</strong> - November 10, 2:00 PM</li>\n    <li><strong>Effective Study Strategies</strong> - November 17, 2:00 PM</li>\n    <li><strong>Resume Writing Workshop</strong> - November 24, 2:00 PM</li>\n    <li><strong>Interview Skills Training</strong> - December 1, 2:00 PM</li>\n  </ul>\n  <p>All workshops are held in the Academic Success Center, Room 205. Light refreshments will be provided.</p>\n  <p><strong>Registration:</strong> Sign up at the Student Services desk or email <a href=\"mailto:success@university.edu\">success@university.edu</a></p>', 'event', 1, 'Academic Success Center', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(7, '­ƒÆ╗ New Online Learning Platform', '<p>We\'re excited to announce the launch of our new online learning platform with enhanced features for a better educational experience.</p>\n  <h6>New Features:</h6>\n  <ul>\n    <li>Interactive video lectures with timestamps</li>\n    <li>Real-time collaboration tools</li>\n    <li>Advanced progress tracking</li>\n    <li>Mobile-responsive design</li>\n    <li>Offline content access</li>\n  </ul>\n  <h6>Migration Timeline:</h6>\n  <ul>\n    <li><strong>Phase 1:</strong> Core courses (Starting November 15)</li>\n    <li><strong>Phase 2:</strong> Elective courses (Starting December 1)</li>\n    <li><strong>Phase 3:</strong> Complete migration (January 15, 2025)</li>\n  </ul>\n  <p>Training sessions will be available throughout the transition period. Check your email for your personalized training schedule.</p>', 'general', 2, 'Educational Technology Team', 1, NULL, '', '2025-09-22 08:34:11', '2025-09-22 00:34:11'),
(8, ' Final Exam Schedule Released', '<p>The final examination schedule for the current semester has been released. Please review your exam dates and times carefully.</p>', 'important', 4, 'Registrar Office', 1, NULL, '', '2025-09-22 08:34:52', '2025-09-22 00:34:52'),
(9, ' System Maintenance Notice', '<p>The student portal will be unavailable due to scheduled maintenance on Sunday, December 3, from 2:00 AM to 6:00 AM EST.</p>', 'important', 3, 'IT Department', 1, NULL, '', '2025-09-22 08:35:13', '2025-09-22 00:35:13'),
(10, ' Library Hours Extended', '<p>The university library will extend its hours during the final exam period to better support your studies.</p>', 'general', 2, 'University Library', 1, NULL, '', '2025-09-22 08:35:26', '2025-09-22 00:35:26'),
(11, ' Nursing Career Fair 2024', '<p>Join us for the annual Nursing Career Fair featuring over 30 healthcare organizations!</p>', 'event', 2, 'Career Services', 1, NULL, '', '2025-09-22 08:36:14', '2025-09-22 00:36:14'),
(12, ' Nursing 301: Assignment Update', '<p>Important update regarding the Case Study Analysis assignment for Nursing 301.</p>', 'course', 2, 'Dr. Sarah Johnson', 1, NULL, '', '2025-09-22 08:36:25', '2025-09-22 00:36:25'),
(23, 'New Assignment Available: Mathematics Quiz', 'A new mathematics quiz has been assigned. Please complete it before the deadline.', '', 3, 'Prof. Johnson', 1, NULL, '', '2025-09-22 12:45:19', '2025-09-22 12:45:19'),
(24, 'Grade Released: Physics Exam', 'Your grade for the Physics Exam has been released. Check your results.', '', 2, 'Prof. Smith', 1, NULL, '', '2025-09-22 10:45:19', '2025-09-22 12:45:19'),
(25, 'Important: Schedule Change', 'There has been a change in the exam schedule. Please check the updated timetable.', '', 4, 'Admin', 1, NULL, '', '2025-09-22 13:45:19', '2025-09-22 12:45:19'),
(26, 'New Study Materials Uploaded', 'New study materials for Chemistry have been uploaded to the resources section.', '', 1, 'Prof. Davis', 1, NULL, '', '2025-09-22 08:45:19', '2025-09-22 12:45:19'),
(27, 'Assignment Deadline Reminder', 'Reminder: Your English essay assignment is due in 2 days.', '', 2, 'Prof. Wilson', 1, NULL, '', '2025-09-22 14:15:19', '2025-09-22 12:45:19');

-- --------------------------------------------------------

--
-- Table structure for table `announcement_reads`
--

CREATE TABLE `announcement_reads` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcement_reads`
--

INSERT INTO `announcement_reads` (`id`, `user_id`, `announcement_id`, `read_at`, `deleted_at`) VALUES
(1, 1, 1, '2025-09-22 12:05:41', NULL),
(3, 1, 2, '2025-09-22 12:51:58', NULL),
(4, 1, 3, '2025-09-22 12:52:08', NULL),
(58, 1, 8, '2025-09-30 10:03:09', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `lecture_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('present','absent','late') DEFAULT 'present',
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `target_type` varchar(255) NOT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `model_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target_type`, `target_id`, `details`, `model`, `model_id`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 4, 'edit_admin', '', NULL, '{\"action\":\"edit\",\"id\":\"5\",\"username\":\"admin\",\"first_name\":\"anonymous\",\"last_name\":\"1001\",\"email\":\"mechtitan23@gmail.com\"}', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 00:42:35'),
(2, 4, 'edit_admin', '', NULL, 'Last_name changed from \'1001\' to \'10011\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 00:53:49'),
(3, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 00:54:47'),
(4, 4, 'activate_admin', '', NULL, 'Activated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 01:00:34'),
(5, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 01:00:43'),
(6, 4, 'activate_admin', '', NULL, 'Activated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 01:08:23'),
(7, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 01:08:28'),
(8, 4, 'activate_admin', '', NULL, 'Activated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 01:08:35'),
(9, 4, 'assign_roles', '', NULL, 'Assigned roles [] to admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 01:28:50'),
(10, 4, 'edit_admin', '', NULL, 'Last_name changed from \'10011\' to \'100\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 02:39:26'),
(11, 4, 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 02:39:42'),
(12, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 07:07:28'),
(13, 4, 'edit_admin', '', NULL, 'Last_name changed from \'100\' to \'1001\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 08:00:22'),
(14, 4, 'add_admin', '', NULL, 'Added admin \'mech1titan23\' (ID 2)', 'admin', 2, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:20:08'),
(15, 4, 'delete_admin', '', NULL, 'Deleted admin ID 11', 'admin', 11, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:24:31'),
(16, 4, 'delete_admin', '', NULL, 'Deleted admin ID 11', 'admin', 11, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:24:56'),
(17, 4, 'add_admin', '', NULL, 'Added admin \'mech1titan23\' (ID 3)', 'admin', 3, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:26:58'),
(18, 4, 'delete_admin', '', NULL, 'Deleted admin ID 12', 'admin', 12, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:27:06'),
(19, 4, 'add_admin', '', NULL, 'Added admin \'\' (ID 4)', 'admin', 4, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:27:31'),
(20, 4, 'delete_admin', '', NULL, 'Deleted admin ID 13', 'admin', 13, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 18:27:38'),
(21, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:06:01'),
(22, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:09:54'),
(23, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:11:59'),
(24, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:12:06'),
(25, 4, 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:12:47'),
(26, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:17:33'),
(27, 4, 'reset_password', '', NULL, 'Requested password reset for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:18:02'),
(28, 4, 'toggle_2fa', '', NULL, 'Disabled 2FA for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:18:08'),
(29, 4, 'edit_admin', '', NULL, 'Last_name changed from \'1001\' to \'10011\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:18:27'),
(30, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:20:06'),
(31, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:20:40'),
(32, 4, 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:24:04'),
(33, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:40:41'),
(34, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 10:49:10'),
(35, 4, 'update', '', NULL, 'password_min_length changed from \'\' to \'8\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 11:53:32'),
(36, 4, 'update', '', NULL, 'require_uppercase changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 11:53:32'),
(37, 4, 'update', '', NULL, 'require_numbers changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 11:53:32'),
(38, 4, 'update', '', NULL, 'require_special changed from \'\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 11:53:32'),
(39, 4, 'update', '', NULL, 'max_login_attempts changed from \'\' to \'5\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 11:53:32'),
(40, 4, 'update', '', NULL, 'enable_2fa changed from \'\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 11:53:32'),
(41, 4, 'update_system_settings', '', NULL, 'require_special changed from \'0\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 12:15:29'),
(42, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:17:07'),
(43, 4, 'update_system_settings', '', NULL, 'theme changed from \'light\' to \'\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:17:07'),
(44, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:20:46'),
(45, 4, 'update_system_settings', '', NULL, 'sidebar_brand changed from \'\' to \'Super Admin\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:20:46'),
(46, 4, 'update_system_settings', '', NULL, 'theme changed from \'light\' to \'\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:20:46'),
(47, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'My Application\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:23:26'),
(48, 4, 'update_system_settings', '', NULL, 'sidebar_brand changed from \'Admin Portal\' to \'Super Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:23:26'),
(49, 4, 'update_system_settings', '', NULL, 'theme changed from \'light\' to \'\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:23:26'),
(50, 4, 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:42:58'),
(51, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:45:09'),
(52, 4, 'add_admin', '', NULL, 'Added admin \'mechmech\' (ID 5)', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:45:51'),
(53, 4, 'delete_admin', '', NULL, 'Deleted admin ID 14', 'admin', 14, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:56:50'),
(54, 4, 'add_admin', '', NULL, 'Added admin \'mechmech\' (ID 6)', 'admin', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 13:57:16'),
(55, 4, 'delete_admin', '', NULL, 'Deleted admin ID 15', 'admin', 15, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 14:27:24'),
(56, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 16:32:31'),
(57, 4, 'edit_admin', '', NULL, 'Last_name changed from \'10011\' to \'100\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 16:32:46'),
(58, 4, 'add_admin', '', NULL, 'Added admin \'dsadasd\' (ID 7)', 'admin', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 16:33:14'),
(59, 4, 'delete_admin', '', NULL, 'Deleted admin ID 16', 'admin', 16, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 16:40:04'),
(60, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 16:42:15'),
(61, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 16:48:57'),
(62, 4, 'edit_admin', '', NULL, 'Last_name changed from \'100\' to \'1001\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 11:39:42'),
(63, 4, 'edit_admin', '', NULL, 'Last_name changed from \'101\' to \'1011\'', 'admin', 17, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 11:39:55'),
(64, 4, 'delete_admin', '', NULL, 'Deleted admin ID 17', 'admin', 17, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 11:48:20'),
(65, 4, 'add_admin', '', NULL, 'Added admin \'admin1\' (ID 9)', 'admin', 9, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 11:48:52'),
(66, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 11:54:09'),
(67, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 11:56:55'),
(69, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:06:51'),
(70, 4, 'update_system_settings', '', NULL, 'site_title changed from \'\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:24:46'),
(71, 4, 'update_system_settings', '', NULL, 'site_subtitle changed from \'\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:24:46'),
(72, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:24:46'),
(73, 4, 'update_system_settings', '', NULL, 'sidebar_brand changed from \'\' to \'Super Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:24:46'),
(74, 4, 'update_system_settings', '', NULL, 'admin_email changed from \'\' to \'admin@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:24:46'),
(75, 4, 'update_system_settings', '', NULL, 'session_timeout_minutes changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:25:14'),
(76, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 15:32:35'),
(77, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 16:32:03'),
(78, 4, 'update_system_settings', '', NULL, 'admin_login_secret changed from \'vitals123\' to \'vitality123\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 16:33:28'),
(79, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 16:44:12'),
(80, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 16:58:37'),
(81, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 17:05:44'),
(82, 4, 'update_system_settings', '', NULL, 'default_locale changed from \'\' to \'en\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 17:06:33'),
(83, 4, 'update_system_settings', '', NULL, 'timezone changed from \'\' to \'Africa/Abidjan\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 17:06:33'),
(84, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 17:08:30'),
(85, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 17:11:43'),
(86, 4, 'update_system_settings', '', NULL, 'navbar_brand changed from \'CNAHS TestBank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 17:13:52'),
(87, 4, 'update_system_settings', '', NULL, 'admin_login_secret changed from \'vitality123\' to \'vitals123\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 20:35:27'),
(88, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 02:20:37'),
(89, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 02:20:45'),
(90, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 02:35:30'),
(91, 5, 'update_system_settings', '', NULL, 'sidebar_brand_admin changed from \'\' to \'Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 03:51:43'),
(92, 5, 'update_system_settings', '', NULL, 'sidebar_brand_superadmin changed from \'\' to \'Super Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 03:54:46'),
(93, 4, 'edit_admin', '', NULL, 'No changes made', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 05:29:59'),
(94, 4, 'edit_admin', '', NULL, 'Last_name changed from \'1001\' to \'100\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 05:30:16'),
(95, 4, 'edit_admin', '', NULL, 'Last_name changed from \'100\' to \'1001\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 05:35:25'),
(96, 4, 'edit_admin', '', NULL, 'First_name changed from \'anonymous\' to \'Admin\'; Last_name changed from \'1001\' to \'1\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 05:41:30'),
(97, 4, 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:28:26'),
(98, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:39:31'),
(99, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:39:44'),
(100, 4, 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:45:21'),
(101, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:46:03'),
(102, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:53:04'),
(103, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:59:24'),
(104, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 22:59:38'),
(105, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 12:49:04'),
(106, 4, 'grant_access', '', NULL, 'Granted permissions [] to admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 14:34:22'),
(107, 4, 'grant_access', '', NULL, 'Granted permissions [] to admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 14:34:29'),
(108, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 0', 'admin', 0, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 14:55:27'),
(109, 4, 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 0', 'admin', 0, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 14:56:07'),
(110, 4, 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:28:01'),
(111, 4, 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:39:20'),
(112, 4, 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:39:38'),
(113, 4, 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:47:34'),
(114, 4, 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:47:49'),
(115, 4, 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:49:45'),
(116, 4, 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 15:50:14'),
(117, 4, 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 16:00:46'),
(118, 4, 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 16:00:55'),
(119, 4, 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 16:03:22'),
(120, 4, 'edit_admin', '', NULL, 'Last_name changed from \'1\' to \'12\'', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 16:03:46'),
(121, 4, 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 16:09:25'),
(122, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 04:46:26'),
(123, 4, 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 04:46:34'),
(124, 4, 'grant_access', '', NULL, 'Grant access for admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 04:46:44'),
(125, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 04:46:56'),
(126, 4, 'revoke_access', '', NULL, 'Revoke access for admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 04:52:42'),
(127, 4, 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 04:52:47'),
(128, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 05:08:14'),
(129, 4, 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 05:11:39'),
(130, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 05:16:00'),
(131, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 05:22:16'),
(132, 4, 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 05:26:03'),
(133, 4, 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 05:59:28'),
(134, 4, 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 06:03:28'),
(135, 4, 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', 19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 06:03:48'),
(136, NULL, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: 22-08365 (student)', NULL, NULL, NULL, NULL, '2025-06-06 01:14:03'),
(137, NULL, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: 22-08365 (student)', NULL, NULL, NULL, NULL, '2025-06-06 04:35:47'),
(138, 5, 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-11 03:03:11'),
(139, 5, 'user_approve', '', NULL, 'Approve user registration ID 28', NULL, NULL, NULL, NULL, '2025-06-11 03:49:25'),
(140, 5, 'user_approve', '', NULL, 'Approve user registration ID 27', NULL, NULL, NULL, NULL, '2025-06-11 04:05:03'),
(141, 5, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: F-20001 (faculty)', NULL, NULL, NULL, NULL, '2025-06-11 04:05:14'),
(142, 5, 'user_approve', '', NULL, 'Approve user registration ID 27', NULL, NULL, NULL, NULL, '2025-06-11 04:05:34'),
(143, 5, 'user_approve', '', NULL, 'Approve user registration ID 25', NULL, NULL, NULL, NULL, '2025-06-11 04:06:27'),
(144, 5, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: 22-08364 (student)', NULL, NULL, NULL, NULL, '2025-06-12 16:43:16'),
(145, 5, 'delete_user', '', NULL, 'Deleted user 25', NULL, NULL, NULL, NULL, '2025-06-12 17:34:40'),
(146, 5, 'delete_user', '', NULL, 'Deleted user 27', NULL, NULL, NULL, NULL, '2025-06-12 17:34:53'),
(147, 5, 'delete_user', '', NULL, 'Deleted user 28', NULL, NULL, NULL, NULL, '2025-06-12 17:35:12'),
(148, 5, 'user_approve', '', NULL, 'Approve user ID 26', NULL, NULL, NULL, NULL, '2025-06-17 23:54:13'),
(149, 5, 'delete_user', '', NULL, 'Deleted user 26', NULL, NULL, NULL, NULL, '2025-06-18 00:08:21'),
(150, 5, 'user_approve', '', NULL, 'Approve user ID 30', NULL, NULL, NULL, NULL, '2025-06-18 00:12:10'),
(151, 5, 'delete_user', '', NULL, 'Deleted user 30', NULL, NULL, NULL, NULL, '2025-06-18 14:54:31'),
(152, 5, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID 22-08364 (student)', NULL, NULL, NULL, NULL, '2025-08-13 18:07:46'),
(154, NULL, 'update', '', NULL, 'session_timeout_student changed from \'2\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-15 19:11:50'),
(155, NULL, 'test-invalid', '', NULL, NULL, NULL, NULL, NULL, NULL, '2025-08-16 01:02:32'),
(156, NULL, 'test-valid', '', NULL, NULL, NULL, NULL, NULL, NULL, '2025-08-16 01:03:00'),
(158, NULL, 'update', '', NULL, 'session_timeout_student changed from \'5\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-17 02:12:06'),
(159, NULL, 'update', '', NULL, 'session_timeout_student changed from \'20\' to \'10\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-18 01:59:47'),
(160, NULL, 'update', '', NULL, 'session_timeout_student changed from \'10\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-18 01:59:55'),
(161, NULL, 'update', '', NULL, 'session_timeout_student changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-18 02:03:48'),
(162, NULL, 'update', '', NULL, 'session_timeout_student changed from \'20\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-20 14:22:01'),
(163, NULL, 'update', '', NULL, 'session_timeout_student changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-20 19:07:12'),
(164, NULL, 'update', '', NULL, 'session_timeout_student changed from \'20\' to \'60\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:35:17'),
(165, NULL, 'update', '', NULL, 'session_timeout_student changed from \'60\' to \'720\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 00:30:53'),
(166, 5, 'create_user', '', NULL, 'Created user F-12-12122 (faculty)', NULL, NULL, NULL, NULL, '2025-10-04 23:59:14'),
(167, NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'20\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-10-05 09:53:52'),
(168, NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-10-05 10:12:28');

--
-- Triggers `audit_logs`
--
DELIMITER $$
CREATE TRIGGER `audit_logs_bi` BEFORE INSERT ON `audit_logs` FOR EACH ROW SET NEW.`user_id` = CASE
    WHEN NEW.`user_id` IS NULL OR NEW.`user_id` = 0
         OR NOT EXISTS (SELECT 1 FROM `users` WHERE `id` = NEW.`user_id`)
    THEN NULL
    ELSE NEW.`user_id`
  END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `audit_logs_bu` BEFORE UPDATE ON `audit_logs` FOR EACH ROW SET NEW.`user_id` = CASE
    WHEN NEW.`user_id` IS NULL OR NEW.`user_id` = 0
         OR NOT EXISTS (SELECT 1 FROM `users` WHERE `id` = NEW.`user_id`)
    THEN NULL
    ELSE NEW.`user_id`
  END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `backup_history`
--

CREATE TABLE `backup_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `computed_course_grades`
--

CREATE TABLE `computed_course_grades` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `course` varchar(100) NOT NULL,
  `weighted_score` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of (exam_score * weight)',
  `total_weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of weights used',
  `final_grade` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Normalized to 100',
  `letter_grade` varchar(5) DEFAULT NULL COMMENT 'A, B+, B, C+, etc.',
  `exams_taken` int(11) DEFAULT 0,
  `exams_total` int(11) DEFAULT 0,
  `completion_rate` decimal(5,2) DEFAULT 0.00,
  `status` enum('in_progress','completed','failed','withdrawn') DEFAULT 'in_progress',
  `last_computed` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `credits` int(11) NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_exam_weights`
--

CREATE TABLE `course_exam_weights` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `course` varchar(100) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Percentage weight (0-100)',
  `category` enum('quiz','midterm','final','project','assignment') DEFAULT 'quiz',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `course_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('active','completed','dropped') DEFAULT 'active',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `enrollment_requests`
--

CREATE TABLE `enrollment_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(50) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL COMMENT 'Requested faculty/teacher',
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL COMMENT 'Student notes/reason for enrollment',
  `rejection_reason` text DEFAULT NULL COMMENT 'Faculty reason for rejection',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL COMMENT 'When approved/rejected',
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Faculty who processed'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `status` enum('active','scheduled','draft','archived') NOT NULL DEFAULT 'draft',
  `difficulty_level` enum('easy','medium','hard','expert') DEFAULT 'easy',
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `require_fullscreen` tinyint(1) NOT NULL DEFAULT 1,
  `max_violations` int(11) NOT NULL DEFAULT 3,
  `allow_copy` tinyint(1) NOT NULL DEFAULT 0,
  `auto_submit_on_exit` tinyint(1) NOT NULL DEFAULT 0,
  `passing_score` decimal(5,2) DEFAULT 70.00,
  `max_attempts` int(11) DEFAULT 1,
  `last_updated` datetime DEFAULT NULL,
  `question_count` int(11) DEFAULT NULL,
  `total_questions` int(11) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_by_id` bigint(20) UNSIGNED DEFAULT NULL,
  `enrolled` int(11) DEFAULT 0,
  `is_practice` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `title`, `description`, `course`, `status`, `difficulty_level`, `start_time`, `end_time`, `duration`, `require_fullscreen`, `max_violations`, `allow_copy`, `auto_submit_on_exit`, `passing_score`, `max_attempts`, `last_updated`, `question_count`, `total_questions`, `created_by`, `created_by_id`, `enrolled`, `is_practice`, `created_at`, `updated_at`) VALUES
(1, 'Science 101 - Level 1 (Easy)', NULL, 'Science', 'active', 'easy', '2025-08-29 12:44:04', NULL, 30, 1, 3, 0, 0, 70.00, 1, NULL, 10, 10, 'admin', NULL, 0, 0, '2025-08-30 04:44:04', '2025-08-30 04:44:04'),
(2, 'Science 101 - Level 2 (Medium)', NULL, 'Science', 'active', 'easy', '2025-08-29 12:44:04', NULL, 30, 1, 3, 0, 0, 70.00, 1, NULL, 10, 10, 'admin', NULL, 0, 0, '2025-08-30 04:44:04', '2025-08-30 04:44:04'),
(3, 'Science 101 - Level 3 (Hard)', NULL, 'Science', 'active', 'easy', '2025-08-29 12:44:04', NULL, 30, 1, 3, 0, 0, 70.00, 1, NULL, 10, 10, 'admin', NULL, 0, 0, '2025-08-30 04:44:04', '2025-08-30 04:44:04'),
(4, 'Science 101 - Final Level', NULL, 'Science', 'active', 'easy', '2025-08-29 12:44:04', NULL, 30, 1, 3, 0, 0, 70.00, 1, NULL, 10, 10, 'admin', NULL, 0, 0, '2025-08-30 04:44:04', '2025-08-30 04:44:04'),
(5, 'Difficulty Test - All Levels', NULL, 'Testing', 'active', 'easy', '2025-09-01 12:09:03', NULL, 30, 1, 3, 0, 0, 70.00, 1, '2025-09-01 12:14:04', 15, 15, 'seed', NULL, 0, 0, '2025-09-01 04:14:03', '2025-09-01 04:14:04'),
(6, '4-Level Difficulty Test', NULL, 'Science', 'active', 'easy', '2025-09-01 10:58:44', '2025-09-08 10:58:44', 30, 1, 3, 0, 0, 70.00, 1, '2025-09-01 14:14:51', 20, 20, 'seed', NULL, 0, 0, '2025-09-01 05:00:48', '2025-09-01 08:58:44'),
(7, 'Difficulty Test Exam', NULL, 'General', 'active', 'easy', '2025-08-31 13:05:52', NULL, 30, 1, 3, 0, 0, 70.00, 1, '2025-09-01 13:05:52', 20, 20, 'seed', NULL, 0, 0, '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(8, 'DEMO: Easy (5Q)', NULL, 'General', 'active', 'easy', '2025-09-03 02:58:10', '2025-10-03 02:58:10', 10, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-02 18:58:10', '2025-09-02 18:58:10'),
(9, 'DEMO: Medium (5Q)', NULL, 'General', 'active', 'easy', '2025-09-03 02:58:10', '2025-10-03 02:58:10', 12, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-02 18:58:12', '2025-09-02 18:58:12'),
(10, 'DEMO: Hard (5Q)', NULL, 'General', 'active', 'easy', '2025-09-03 02:58:10', '2025-10-03 02:58:10', 15, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(11, 'DEMO: Expert (5Q)', NULL, 'General', 'active', 'easy', '2025-09-03 02:58:10', '2025-10-03 02:58:10', 18, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(12, 'DEMO: Easy Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 04:42:00', '2025-10-04 04:42:00', 10, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(13, 'DEMO: Medium Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 04:42:00', '2025-10-04 04:42:00', 12, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(14, 'DEMO: Hard Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 04:42:00', '2025-10-04 04:42:00', 15, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(15, 'DEMO: Expert Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 04:42:00', '2025-10-04 04:42:00', 18, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(16, 'DEMO: Easy Set 3 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 07:40:01', '2025-10-04 07:40:01', 10, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(17, 'DEMO: Medium Set 3 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 07:40:01', '2025-10-04 07:40:01', 12, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(18, 'DEMO: Hard Set 3 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 07:40:01', '2025-10-04 07:40:01', 15, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(19, 'DEMO: Expert Set 3 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 07:40:01', '2025-10-04 07:40:01', 18, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(20, 'DEMO2: Easy Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 13:43:42', '2025-10-04 13:43:42', 10, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-04 05:43:42', '2025-09-04 05:43:42'),
(21, 'DEMO2: Medium Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 13:43:42', '2025-10-04 13:43:42', 12, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-04 05:43:43', '2025-09-04 05:43:43'),
(22, 'DEMO2: Hard Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 13:43:42', '2025-10-04 13:43:42', 15, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(23, 'DEMO2: Expert Set 2 (5Q)', NULL, 'General', 'active', 'easy', '2025-09-04 13:43:42', '2025-10-04 13:43:42', 18, 1, 3, 0, 0, 70.00, 2, NULL, 5, 5, NULL, NULL, 0, 0, '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(999, 'Demo Upcoming Exam', 'Seeded to verify Upcoming → Available behaviour', 'General', 'active', 'easy', '2025-09-05 10:40:00', '2025-09-05 11:40:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, 'seed', NULL, 0, 0, '2025-09-05 02:29:01', '2025-09-05 02:29:01'),
(1000, 'Demo Upcoming Exam', 'Test exam for upcoming tab verification', 'General', 'active', 'easy', '2025-09-05 10:40:00', '2025-09-05 11:40:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, 'system', NULL, 0, 0, '2025-09-05 02:37:14', '2025-09-05 02:37:14'),
(1006, 'Quick Test', NULL, NULL, 'active', 'easy', '2025-09-05 11:12:45', '2025-09-05 12:12:45', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-09-05 03:07:45', '2025-09-05 03:07:45'),
(1008, 'PHT Test', NULL, NULL, 'active', 'easy', '2025-09-05 11:51:07', '2025-09-05 12:51:07', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-09-05 03:46:07', '2025-09-05 03:46:07'),
(1009, 'Demo Upcoming 13:15', NULL, NULL, 'active', 'easy', '2025-09-05 13:15:00', '2025-09-05 14:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-09-05 05:06:44', '2025-09-05 05:06:44'),
(1010, 'Demo Upcoming 13:40', NULL, NULL, 'active', 'easy', '2025-09-05 13:40:00', '2025-09-05 14:40:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-09-05 05:39:12', '2025-09-05 05:39:12');

-- --------------------------------------------------------

--
-- Table structure for table `exam_access_logs`
--

CREATE TABLE `exam_access_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` int(11) NOT NULL,
  `action` enum('view','start','submit','early_access','locked') NOT NULL,
  `status` enum('success','denied','error') NOT NULL,
  `reason` varchar(255) DEFAULT NULL COMMENT 'Denial/error reason',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_adaptive_flows`
--

CREATE TABLE `exam_adaptive_flows` (
  `id` int(11) NOT NULL,
  `base_exam_id` varchar(64) DEFAULT NULL,
  `name` varchar(128) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_adaptive_flows`
--

INSERT INTO `exam_adaptive_flows` (`id`, `base_exam_id`, `name`, `created_at`) VALUES
(1, 'sci101', 'Science 101 Adaptive', '2025-08-30 11:28:03'),
(2, '1', 'Science 101 Adaptive Path', '2025-08-30 12:44:05');

-- --------------------------------------------------------

--
-- Table structure for table `exam_adaptive_levels`
--

CREATE TABLE `exam_adaptive_levels` (
  `id` int(11) NOT NULL,
  `flow_id` int(11) NOT NULL,
  `level_index` int(11) NOT NULL,
  `exam_id` varchar(64) NOT NULL,
  `pass_threshold_percent` int(11) NOT NULL,
  `is_final` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_adaptive_levels`
--

INSERT INTO `exam_adaptive_levels` (`id`, `flow_id`, `level_index`, `exam_id`, `pass_threshold_percent`, `is_final`) VALUES
(29, 1, 1, 'sci101_easy', 70, 0),
(30, 1, 2, 'sci101_medium', 50, 0),
(31, 1, 3, 'sci101_hard', 30, 0),
(32, 1, 4, 'sci101_final', 20, 1),
(33, 2, 1, '1', 70, 0),
(34, 2, 2, '2', 50, 0),
(35, 2, 3, '3', 30, 0),
(36, 2, 4, '4', 20, 1);

-- --------------------------------------------------------

--
-- Table structure for table `exam_adaptive_stats`
--

CREATE TABLE `exam_adaptive_stats` (
  `id` int(11) NOT NULL,
  `flow_id` int(11) NOT NULL,
  `level_index` int(11) NOT NULL,
  `attempts_count` int(11) NOT NULL DEFAULT 0,
  `passed_count` int(11) NOT NULL DEFAULT 0,
  `paused` tinyint(1) NOT NULL DEFAULT 0,
  `paused_reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_adaptive_stats`
--

INSERT INTO `exam_adaptive_stats` (`id`, `flow_id`, `level_index`, `attempts_count`, `passed_count`, `paused`, `paused_reason`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 120, 94, 0, NULL, NULL, '2025-08-31 11:30:14'),
(3, 1, 4, 82, 82, 1, 'Suspiciously high pass rate 100.00% vs threshold 20%', NULL, '2025-08-31 11:30:14'),
(5, 2, 1, 0, 0, 0, NULL, NULL, '2025-08-31 11:12:27'),
(13, 1, 3, 83, 82, 1, 'Suspiciously high pass rate 98.80% vs threshold 30%', NULL, '2025-08-31 11:30:14'),
(163, 1, 2, 94, 83, 1, 'Suspiciously high pass rate 88.30% vs threshold 50%', NULL, '2025-08-31 11:30:14');

-- --------------------------------------------------------

--
-- Table structure for table `exam_answers`
--

CREATE TABLE `exam_answers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_text` text DEFAULT NULL,
  `selected_option` varchar(10) DEFAULT NULL COMMENT 'For MC: A, B, C, D',
  `is_correct` tinyint(1) DEFAULT NULL,
  `points_earned` decimal(5,2) DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT NULL,
  `time_spent` int(11) DEFAULT NULL COMMENT 'Time spent on question in seconds'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_attempts`
--

CREATE TABLE `exam_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `exam_attempts`
--
DELIMITER $$
CREATE TRIGGER `after_exam_submit` AFTER INSERT ON `exam_attempts` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance`
--

CREATE TABLE `exam_attendance` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` int(11) NOT NULL,
  `course` varchar(100) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'From exam creator',
  `attempt_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Links to exam_attempts',
  `status` enum('present','absent','late','excused') NOT NULL DEFAULT 'present',
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `remarks` varchar(255) DEFAULT NULL,
  `was_late` tinyint(1) DEFAULT 0 COMMENT 'Started after scheduled time',
  `minutes_late` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_cheating_incidents`
--

CREATE TABLE `exam_cheating_incidents` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `incident_type` enum('tab_switch','unusual_pattern','high_accuracy','other') NOT NULL,
  `description` text DEFAULT NULL,
  `evidence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence`)),
  `resolved` tinyint(1) DEFAULT 0,
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_completed_hidden`
--

CREATE TABLE `exam_completed_hidden` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` bigint(20) UNSIGNED DEFAULT NULL,
  `session_id` varchar(64) DEFAULT NULL,
  `hidden_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_enrollments`
--

CREATE TABLE `exam_enrollments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `enrolled_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Faculty who enrolled the student',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('enrolled','started','completed','cancelled') NOT NULL DEFAULT 'enrolled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_enrollments`
--

INSERT INTO `exam_enrollments` (`id`, `exam_id`, `student_id`, `enrolled_by`, `enrolled_at`, `status`) VALUES
(1, 1, 36, 5, '2025-10-06 00:22:52', 'enrolled'),
(2, 2, 36, 5, '2025-10-06 00:22:52', 'enrolled'),
(3, 8, 36, 5, '2025-10-06 00:22:52', 'enrolled'),
(4, 9, 36, 5, '2025-10-06 00:22:52', 'enrolled'),
(5, 10, 36, 5, '2025-10-06 00:22:52', 'enrolled');

-- --------------------------------------------------------

--
-- Table structure for table `exam_events`
--

CREATE TABLE `exam_events` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `exam_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `severity` enum('low','medium','high') DEFAULT 'medium',
  `status` enum('pending','resolved','dismissed','verified') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_events`
--

INSERT INTO `exam_events` (`id`, `session_id`, `exam_id`, `user_id`, `type`, `data`, `meta`, `severity`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 4, 'terminated_focus_loss', '{\"duration\":15,\"timestamp\":\"2025-09-23 03:57:38\",\"evidence\":\"Tab switching detected during exam session\"}', '{\"browser\":\"Chrome 118.0.0.0\",\"os\":\"Windows 10\",\"ip_address\":\"192.168.1.100\"}', 'high', 'pending', '2025-09-07 19:57:38', NULL),
(2, 1, NULL, 4, 'beforeunload_attempt', '{\"blocked\":true,\"timestamp\":\"2025-09-23 03:57:38\",\"evidence\":\"Attempt to leave exam page detected and blocked\"}', '{\"browser\":\"Chrome 118.0.0.0\",\"os\":\"Windows 10\",\"ip_address\":\"192.168.1.100\"}', 'medium', 'resolved', '2025-09-17 19:57:38', NULL),
(3, 1, NULL, 4, 'fullscreen_exit', '{\"duration\":3,\"timestamp\":\"2025-09-23 03:57:38\",\"evidence\":\"Fullscreen mode exited briefly\"}', '{\"browser\":\"Firefox 119.0\",\"os\":\"macOS 14.0\",\"ip_address\":\"192.168.1.101\"}', 'low', 'dismissed', '2025-09-19 19:57:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_notifications`
--

CREATE TABLE `exam_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recipient_role` enum('faculty','admin','super_admin') NOT NULL,
  `channel` enum('in_app','email') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_questions`
--

CREATE TABLE `exam_questions` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','essay') NOT NULL,
  `points` decimal(5,2) DEFAULT 1.00,
  `time_limit_seconds` int(11) DEFAULT 60,
  `difficulty` enum('easy','medium','hard','expert') DEFAULT 'easy',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_questions`
--

INSERT INTO `exam_questions` (`id`, `exam_id`, `question_text`, `question_type`, `points`, `time_limit_seconds`, `difficulty`, `created_at`, `updated_at`) VALUES
(1, 5, '[Easy Q1] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(2, 5, '[Easy Q2] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(3, 5, '[Easy Q3] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(4, 5, '[Easy Q4] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(5, 5, '[Easy Q5] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(6, 5, '[Medium Q1] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(7, 5, '[Medium Q2] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(8, 5, '[Medium Q3] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(9, 5, '[Medium Q4] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(10, 5, '[Medium Q5] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(11, 5, '[Hard Q1] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(12, 5, '[Hard Q2] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(13, 5, '[Hard Q3] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(14, 5, '[Hard Q4] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(15, 5, '[Hard Q5] What is the placeholder answer?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 04:14:04', '2025-09-01 04:14:04'),
(36, 7, '[SEED DIFF] Easy Q1: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(37, 7, '[SEED DIFF] Easy Q2: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(38, 7, '[SEED DIFF] Easy Q3: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(39, 7, '[SEED DIFF] Easy Q4: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(40, 7, '[SEED DIFF] Easy Q5: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(41, 7, '[SEED DIFF] Medium Q1: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(42, 7, '[SEED DIFF] Medium Q2: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(43, 7, '[SEED DIFF] Medium Q3: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(44, 7, '[SEED DIFF] Medium Q4: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(45, 7, '[SEED DIFF] Medium Q5: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(46, 7, '[SEED DIFF] Hard Q1: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(47, 7, '[SEED DIFF] Hard Q2: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(48, 7, '[SEED DIFF] Hard Q3: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(49, 7, '[SEED DIFF] Hard Q4: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(50, 7, '[SEED DIFF] Hard Q5: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(51, 7, '[SEED DIFF] Expert Q1: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(52, 7, '[SEED DIFF] Expert Q2: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(53, 7, '[SEED DIFF] Expert Q3: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(54, 7, '[SEED DIFF] Expert Q4: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(55, 7, '[SEED DIFF] Expert Q5: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 05:05:52', '2025-09-01 05:05:52'),
(56, 6, '[SEED DIFF] Easy Q1: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(57, 6, '[SEED DIFF] Easy Q2: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(58, 6, '[SEED DIFF] Easy Q3: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(59, 6, '[SEED DIFF] Easy Q4: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(60, 6, '[SEED DIFF] Easy Q5: Which option is correct for easy difficulty?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(61, 6, '[SEED DIFF] Medium Q1: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(62, 6, '[SEED DIFF] Medium Q2: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(63, 6, '[SEED DIFF] Medium Q3: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(64, 6, '[SEED DIFF] Medium Q4: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(65, 6, '[SEED DIFF] Medium Q5: Which option is correct for medium difficulty?', 'multiple_choice', 1.00, 60, 'medium', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(66, 6, '[SEED DIFF] Hard Q1: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(67, 6, '[SEED DIFF] Hard Q2: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(68, 6, '[SEED DIFF] Hard Q3: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(69, 6, '[SEED DIFF] Hard Q4: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(70, 6, '[SEED DIFF] Hard Q5: Which option is correct for hard difficulty?', 'multiple_choice', 1.00, 60, 'hard', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(71, 6, '[SEED DIFF] Expert Q1: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(72, 6, '[SEED DIFF] Expert Q2: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(73, 6, '[SEED DIFF] Expert Q3: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(74, 6, '[SEED DIFF] Expert Q4: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(75, 6, '[SEED DIFF] Expert Q5: Which option is correct for expert difficulty?', 'multiple_choice', 1.00, 60, 'expert', '2025-09-01 06:14:51', '2025-09-01 06:14:51'),
(76, 8, 'What is 2 + 2?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:11', '2025-09-02 18:58:11'),
(77, 8, 'Which is a mammal?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:11', '2025-09-02 18:58:11'),
(78, 8, 'What color are bananas when ripe?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:11', '2025-09-02 18:58:11'),
(79, 8, 'Which planet is known as the Red Planet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:11', '2025-09-02 18:58:11'),
(80, 8, 'How many days are in a week?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:12', '2025-09-02 18:58:12'),
(81, 9, 'Solve: 12 / 3 × 2', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:12', '2025-09-02 18:58:12'),
(82, 9, 'What gas do plants primarily absorb?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:12', '2025-09-02 18:58:12'),
(83, 9, 'H2O is the chemical formula for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:12', '2025-09-02 18:58:12'),
(84, 9, 'Who wrote Romeo and Juliet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(85, 9, 'Prime number among these?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(86, 10, 'Derivative of x^2 is?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(87, 10, 'DNA stands for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(88, 10, 'Speed of light approx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(89, 10, 'Area of circle (r)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:13', '2025-09-02 18:58:13'),
(90, 10, 'Largest organ in human body?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(91, 11, 'Integral of 1/x dx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(92, 11, 'Heisenberg principle relates?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(93, 11, 'CRISPR is used for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(94, 11, 'HTTP status 201 means?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(95, 11, 'Sorting average O(n log n)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-02 18:58:14', '2025-09-02 18:58:14'),
(96, 12, 'What is 2 + 2?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(97, 12, 'Which is a mammal?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(98, 12, 'What color are bananas when ripe?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(99, 12, 'Which planet is known as the Red Planet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(100, 12, 'How many days are in a week?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(101, 13, 'Solve: 12 / 3 × 2', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(102, 13, 'What gas do plants primarily absorb?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(103, 13, 'H2O is the chemical formula for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(104, 13, 'Who wrote Romeo and Juliet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(105, 13, 'Prime number among these?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:00', '2025-09-03 20:42:00'),
(106, 14, 'Derivative of x^2 is?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(107, 14, 'DNA stands for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(108, 14, 'Speed of light approx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(109, 14, 'Area of circle (r)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(110, 14, 'Largest organ in human body?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(111, 15, 'Integral of 1/x dx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(112, 15, 'Heisenberg principle relates?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(113, 15, 'CRISPR is used for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(114, 15, 'HTTP status 201 means?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(115, 15, 'Sorting average O(n log n)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(116, 16, 'What is 2 + 2?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(117, 16, 'Which is a mammal?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(118, 16, 'What color are bananas when ripe?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(119, 16, 'Which planet is known as the Red Planet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(120, 16, 'How many days are in a week?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(121, 17, 'Solve: 12 / 3 × 2', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(122, 17, 'What gas do plants primarily absorb?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:01', '2025-09-03 23:40:01'),
(123, 17, 'H2O is the chemical formula for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(124, 17, 'Who wrote Romeo and Juliet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(125, 17, 'Prime number among these?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(126, 18, 'Derivative of x^2 is?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(127, 18, 'DNA stands for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(128, 18, 'Speed of light approx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(129, 18, 'Area of circle (r)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(130, 18, 'Largest organ in human body?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(131, 19, 'Integral of 1/x dx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:02', '2025-09-03 23:40:02'),
(132, 19, 'Heisenberg principle relates?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:03', '2025-09-03 23:40:03'),
(133, 19, 'CRISPR is used for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:03', '2025-09-03 23:40:03'),
(134, 19, 'HTTP status 201 means?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:03', '2025-09-03 23:40:03'),
(135, 19, 'Sorting average O(n log n)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 23:40:03', '2025-09-03 23:40:03'),
(136, 20, 'What is 2 + 2?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:43', '2025-09-04 05:43:43'),
(137, 20, 'Which is a mammal?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:43', '2025-09-04 05:43:43'),
(138, 20, 'What color are bananas when ripe?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:43', '2025-09-04 05:43:43'),
(139, 20, 'Which planet is known as the Red Planet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:43', '2025-09-04 05:43:43'),
(140, 20, 'How many days are in a week?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:43', '2025-09-04 05:43:43'),
(141, 21, 'Solve: 12 / 3 × 2', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(142, 21, 'What gas do plants primarily absorb?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(143, 21, 'H2O is the chemical formula for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(144, 21, 'Who wrote Romeo and Juliet?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(145, 21, 'Prime number among these?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(146, 22, 'Derivative of x^2 is?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:44', '2025-09-04 05:43:44'),
(147, 22, 'DNA stands for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(148, 22, 'Speed of light approx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(149, 22, 'Area of circle (r)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(150, 22, 'Largest organ in human body?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(151, 23, 'Integral of 1/x dx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(152, 23, 'Heisenberg principle relates?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(153, 23, 'CRISPR is used for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:45', '2025-09-04 05:43:45'),
(154, 23, 'HTTP status 201 means?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:46', '2025-09-04 05:43:46'),
(155, 23, 'Sorting average O(n log n)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-04 05:43:46', '2025-09-04 05:43:46');

-- --------------------------------------------------------

--
-- Table structure for table `exam_question_answers`
--

CREATE TABLE `exam_question_answers` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_text` text NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_question_answers`
--

INSERT INTO `exam_question_answers` (`id`, `question_id`, `answer_text`, `is_correct`, `created_at`) VALUES
(1, 1, 'Option A', 0, '2025-09-01 04:14:04'),
(2, 1, 'Option B', 1, '2025-09-01 04:14:04'),
(3, 1, 'Option C', 0, '2025-09-01 04:14:04'),
(4, 1, 'Option D', 0, '2025-09-01 04:14:04'),
(5, 2, 'Option A', 0, '2025-09-01 04:14:04'),
(6, 2, 'Option B', 0, '2025-09-01 04:14:04'),
(7, 2, 'Option C', 1, '2025-09-01 04:14:04'),
(8, 2, 'Option D', 0, '2025-09-01 04:14:04'),
(9, 3, 'Option A', 0, '2025-09-01 04:14:04'),
(10, 3, 'Option B', 0, '2025-09-01 04:14:04'),
(11, 3, 'Option C', 0, '2025-09-01 04:14:04'),
(12, 3, 'Option D', 1, '2025-09-01 04:14:04'),
(13, 4, 'Option A', 1, '2025-09-01 04:14:04'),
(14, 4, 'Option B', 0, '2025-09-01 04:14:04'),
(15, 4, 'Option C', 0, '2025-09-01 04:14:04'),
(16, 4, 'Option D', 0, '2025-09-01 04:14:04'),
(17, 5, 'Option A', 0, '2025-09-01 04:14:04'),
(18, 5, 'Option B', 1, '2025-09-01 04:14:04'),
(19, 5, 'Option C', 0, '2025-09-01 04:14:04'),
(20, 5, 'Option D', 0, '2025-09-01 04:14:04'),
(21, 6, 'Option A', 0, '2025-09-01 04:14:04'),
(22, 6, 'Option B', 1, '2025-09-01 04:14:04'),
(23, 6, 'Option C', 0, '2025-09-01 04:14:04'),
(24, 6, 'Option D', 0, '2025-09-01 04:14:04'),
(25, 7, 'Option A', 0, '2025-09-01 04:14:04'),
(26, 7, 'Option B', 0, '2025-09-01 04:14:04'),
(27, 7, 'Option C', 1, '2025-09-01 04:14:04'),
(28, 7, 'Option D', 0, '2025-09-01 04:14:04'),
(29, 8, 'Option A', 0, '2025-09-01 04:14:04'),
(30, 8, 'Option B', 0, '2025-09-01 04:14:04'),
(31, 8, 'Option C', 0, '2025-09-01 04:14:04'),
(32, 8, 'Option D', 1, '2025-09-01 04:14:04'),
(33, 9, 'Option A', 1, '2025-09-01 04:14:04'),
(34, 9, 'Option B', 0, '2025-09-01 04:14:04'),
(35, 9, 'Option C', 0, '2025-09-01 04:14:04'),
(36, 9, 'Option D', 0, '2025-09-01 04:14:04'),
(37, 10, 'Option A', 0, '2025-09-01 04:14:04'),
(38, 10, 'Option B', 1, '2025-09-01 04:14:04'),
(39, 10, 'Option C', 0, '2025-09-01 04:14:04'),
(40, 10, 'Option D', 0, '2025-09-01 04:14:04'),
(41, 11, 'Option A', 0, '2025-09-01 04:14:04'),
(42, 11, 'Option B', 1, '2025-09-01 04:14:04'),
(43, 11, 'Option C', 0, '2025-09-01 04:14:04'),
(44, 11, 'Option D', 0, '2025-09-01 04:14:04'),
(45, 12, 'Option A', 0, '2025-09-01 04:14:04'),
(46, 12, 'Option B', 0, '2025-09-01 04:14:04'),
(47, 12, 'Option C', 1, '2025-09-01 04:14:04'),
(48, 12, 'Option D', 0, '2025-09-01 04:14:04'),
(49, 13, 'Option A', 0, '2025-09-01 04:14:04'),
(50, 13, 'Option B', 0, '2025-09-01 04:14:04'),
(51, 13, 'Option C', 0, '2025-09-01 04:14:04'),
(52, 13, 'Option D', 1, '2025-09-01 04:14:04'),
(53, 14, 'Option A', 1, '2025-09-01 04:14:04'),
(54, 14, 'Option B', 0, '2025-09-01 04:14:04'),
(55, 14, 'Option C', 0, '2025-09-01 04:14:04'),
(56, 14, 'Option D', 0, '2025-09-01 04:14:04'),
(57, 15, 'Option A', 0, '2025-09-01 04:14:04'),
(58, 15, 'Option B', 1, '2025-09-01 04:14:04'),
(59, 15, 'Option C', 0, '2025-09-01 04:14:04'),
(60, 15, 'Option D', 0, '2025-09-01 04:14:04'),
(141, 36, 'Choice A (easy 1)', 0, '2025-09-01 05:05:52'),
(142, 36, 'Choice B (easy 1)', 1, '2025-09-01 05:05:52'),
(143, 36, 'Choice C (easy 1)', 0, '2025-09-01 05:05:52'),
(144, 36, 'Choice D (easy 1)', 0, '2025-09-01 05:05:52'),
(145, 37, 'Choice A (easy 2)', 0, '2025-09-01 05:05:52'),
(146, 37, 'Choice B (easy 2)', 0, '2025-09-01 05:05:52'),
(147, 37, 'Choice C (easy 2)', 1, '2025-09-01 05:05:52'),
(148, 37, 'Choice D (easy 2)', 0, '2025-09-01 05:05:52'),
(149, 38, 'Choice A (easy 3)', 0, '2025-09-01 05:05:52'),
(150, 38, 'Choice B (easy 3)', 0, '2025-09-01 05:05:52'),
(151, 38, 'Choice C (easy 3)', 0, '2025-09-01 05:05:52'),
(152, 38, 'Choice D (easy 3)', 1, '2025-09-01 05:05:52'),
(153, 39, 'Choice A (easy 4)', 1, '2025-09-01 05:05:52'),
(154, 39, 'Choice B (easy 4)', 0, '2025-09-01 05:05:52'),
(155, 39, 'Choice C (easy 4)', 0, '2025-09-01 05:05:52'),
(156, 39, 'Choice D (easy 4)', 0, '2025-09-01 05:05:52'),
(157, 40, 'Choice A (easy 5)', 0, '2025-09-01 05:05:52'),
(158, 40, 'Choice B (easy 5)', 1, '2025-09-01 05:05:52'),
(159, 40, 'Choice C (easy 5)', 0, '2025-09-01 05:05:52'),
(160, 40, 'Choice D (easy 5)', 0, '2025-09-01 05:05:52'),
(161, 41, 'Choice A (medium 1)', 0, '2025-09-01 05:05:52'),
(162, 41, 'Choice B (medium 1)', 1, '2025-09-01 05:05:52'),
(163, 41, 'Choice C (medium 1)', 0, '2025-09-01 05:05:52'),
(164, 41, 'Choice D (medium 1)', 0, '2025-09-01 05:05:52'),
(165, 42, 'Choice A (medium 2)', 0, '2025-09-01 05:05:52'),
(166, 42, 'Choice B (medium 2)', 0, '2025-09-01 05:05:52'),
(167, 42, 'Choice C (medium 2)', 1, '2025-09-01 05:05:52'),
(168, 42, 'Choice D (medium 2)', 0, '2025-09-01 05:05:52'),
(169, 43, 'Choice A (medium 3)', 0, '2025-09-01 05:05:52'),
(170, 43, 'Choice B (medium 3)', 0, '2025-09-01 05:05:52'),
(171, 43, 'Choice C (medium 3)', 0, '2025-09-01 05:05:52'),
(172, 43, 'Choice D (medium 3)', 1, '2025-09-01 05:05:52'),
(173, 44, 'Choice A (medium 4)', 1, '2025-09-01 05:05:52'),
(174, 44, 'Choice B (medium 4)', 0, '2025-09-01 05:05:52'),
(175, 44, 'Choice C (medium 4)', 0, '2025-09-01 05:05:52'),
(176, 44, 'Choice D (medium 4)', 0, '2025-09-01 05:05:52'),
(177, 45, 'Choice A (medium 5)', 0, '2025-09-01 05:05:52'),
(178, 45, 'Choice B (medium 5)', 1, '2025-09-01 05:05:52'),
(179, 45, 'Choice C (medium 5)', 0, '2025-09-01 05:05:52'),
(180, 45, 'Choice D (medium 5)', 0, '2025-09-01 05:05:52'),
(181, 46, 'Choice A (hard 1)', 0, '2025-09-01 05:05:52'),
(182, 46, 'Choice B (hard 1)', 1, '2025-09-01 05:05:52'),
(183, 46, 'Choice C (hard 1)', 0, '2025-09-01 05:05:52'),
(184, 46, 'Choice D (hard 1)', 0, '2025-09-01 05:05:52'),
(185, 47, 'Choice A (hard 2)', 0, '2025-09-01 05:05:52'),
(186, 47, 'Choice B (hard 2)', 0, '2025-09-01 05:05:52'),
(187, 47, 'Choice C (hard 2)', 1, '2025-09-01 05:05:52'),
(188, 47, 'Choice D (hard 2)', 0, '2025-09-01 05:05:52'),
(189, 48, 'Choice A (hard 3)', 0, '2025-09-01 05:05:52'),
(190, 48, 'Choice B (hard 3)', 0, '2025-09-01 05:05:52'),
(191, 48, 'Choice C (hard 3)', 0, '2025-09-01 05:05:52'),
(192, 48, 'Choice D (hard 3)', 1, '2025-09-01 05:05:52'),
(193, 49, 'Choice A (hard 4)', 1, '2025-09-01 05:05:52'),
(194, 49, 'Choice B (hard 4)', 0, '2025-09-01 05:05:52'),
(195, 49, 'Choice C (hard 4)', 0, '2025-09-01 05:05:52'),
(196, 49, 'Choice D (hard 4)', 0, '2025-09-01 05:05:52'),
(197, 50, 'Choice A (hard 5)', 0, '2025-09-01 05:05:52'),
(198, 50, 'Choice B (hard 5)', 1, '2025-09-01 05:05:52'),
(199, 50, 'Choice C (hard 5)', 0, '2025-09-01 05:05:52'),
(200, 50, 'Choice D (hard 5)', 0, '2025-09-01 05:05:52'),
(201, 51, 'Choice A (expert 1)', 0, '2025-09-01 05:05:52'),
(202, 51, 'Choice B (expert 1)', 1, '2025-09-01 05:05:52'),
(203, 51, 'Choice C (expert 1)', 0, '2025-09-01 05:05:52'),
(204, 51, 'Choice D (expert 1)', 0, '2025-09-01 05:05:52'),
(205, 52, 'Choice A (expert 2)', 0, '2025-09-01 05:05:52'),
(206, 52, 'Choice B (expert 2)', 0, '2025-09-01 05:05:52'),
(207, 52, 'Choice C (expert 2)', 1, '2025-09-01 05:05:52'),
(208, 52, 'Choice D (expert 2)', 0, '2025-09-01 05:05:52'),
(209, 53, 'Choice A (expert 3)', 0, '2025-09-01 05:05:52'),
(210, 53, 'Choice B (expert 3)', 0, '2025-09-01 05:05:52'),
(211, 53, 'Choice C (expert 3)', 0, '2025-09-01 05:05:52'),
(212, 53, 'Choice D (expert 3)', 1, '2025-09-01 05:05:52'),
(213, 54, 'Choice A (expert 4)', 1, '2025-09-01 05:05:52'),
(214, 54, 'Choice B (expert 4)', 0, '2025-09-01 05:05:52'),
(215, 54, 'Choice C (expert 4)', 0, '2025-09-01 05:05:52'),
(216, 54, 'Choice D (expert 4)', 0, '2025-09-01 05:05:52'),
(217, 55, 'Choice A (expert 5)', 0, '2025-09-01 05:05:52'),
(218, 55, 'Choice B (expert 5)', 1, '2025-09-01 05:05:52'),
(219, 55, 'Choice C (expert 5)', 0, '2025-09-01 05:05:52'),
(220, 55, 'Choice D (expert 5)', 0, '2025-09-01 05:05:52'),
(221, 56, 'Choice A (easy 1)', 0, '2025-09-01 06:14:51'),
(222, 56, 'Choice B (easy 1)', 1, '2025-09-01 06:14:51'),
(223, 56, 'Choice C (easy 1)', 0, '2025-09-01 06:14:51'),
(224, 56, 'Choice D (easy 1)', 0, '2025-09-01 06:14:51'),
(225, 57, 'Choice A (easy 2)', 0, '2025-09-01 06:14:51'),
(226, 57, 'Choice B (easy 2)', 0, '2025-09-01 06:14:51'),
(227, 57, 'Choice C (easy 2)', 1, '2025-09-01 06:14:51'),
(228, 57, 'Choice D (easy 2)', 0, '2025-09-01 06:14:51'),
(229, 58, 'Choice A (easy 3)', 0, '2025-09-01 06:14:51'),
(230, 58, 'Choice B (easy 3)', 0, '2025-09-01 06:14:51'),
(231, 58, 'Choice C (easy 3)', 0, '2025-09-01 06:14:51'),
(232, 58, 'Choice D (easy 3)', 1, '2025-09-01 06:14:51'),
(233, 59, 'Choice A (easy 4)', 1, '2025-09-01 06:14:51'),
(234, 59, 'Choice B (easy 4)', 0, '2025-09-01 06:14:51'),
(235, 59, 'Choice C (easy 4)', 0, '2025-09-01 06:14:51'),
(236, 59, 'Choice D (easy 4)', 0, '2025-09-01 06:14:51'),
(237, 60, 'Choice A (easy 5)', 0, '2025-09-01 06:14:51'),
(238, 60, 'Choice B (easy 5)', 1, '2025-09-01 06:14:51'),
(239, 60, 'Choice C (easy 5)', 0, '2025-09-01 06:14:51'),
(240, 60, 'Choice D (easy 5)', 0, '2025-09-01 06:14:51'),
(241, 61, 'Choice A (medium 1)', 0, '2025-09-01 06:14:51'),
(242, 61, 'Choice B (medium 1)', 1, '2025-09-01 06:14:51'),
(243, 61, 'Choice C (medium 1)', 0, '2025-09-01 06:14:51'),
(244, 61, 'Choice D (medium 1)', 0, '2025-09-01 06:14:51'),
(245, 62, 'Choice A (medium 2)', 0, '2025-09-01 06:14:51'),
(246, 62, 'Choice B (medium 2)', 0, '2025-09-01 06:14:51'),
(247, 62, 'Choice C (medium 2)', 1, '2025-09-01 06:14:51'),
(248, 62, 'Choice D (medium 2)', 0, '2025-09-01 06:14:51'),
(249, 63, 'Choice A (medium 3)', 0, '2025-09-01 06:14:51'),
(250, 63, 'Choice B (medium 3)', 0, '2025-09-01 06:14:51'),
(251, 63, 'Choice C (medium 3)', 0, '2025-09-01 06:14:51'),
(252, 63, 'Choice D (medium 3)', 1, '2025-09-01 06:14:51'),
(253, 64, 'Choice A (medium 4)', 1, '2025-09-01 06:14:51'),
(254, 64, 'Choice B (medium 4)', 0, '2025-09-01 06:14:51'),
(255, 64, 'Choice C (medium 4)', 0, '2025-09-01 06:14:51'),
(256, 64, 'Choice D (medium 4)', 0, '2025-09-01 06:14:51'),
(257, 65, 'Choice A (medium 5)', 0, '2025-09-01 06:14:51'),
(258, 65, 'Choice B (medium 5)', 1, '2025-09-01 06:14:51'),
(259, 65, 'Choice C (medium 5)', 0, '2025-09-01 06:14:51'),
(260, 65, 'Choice D (medium 5)', 0, '2025-09-01 06:14:51'),
(261, 66, 'Choice A (hard 1)', 0, '2025-09-01 06:14:51'),
(262, 66, 'Choice B (hard 1)', 1, '2025-09-01 06:14:51'),
(263, 66, 'Choice C (hard 1)', 0, '2025-09-01 06:14:51'),
(264, 66, 'Choice D (hard 1)', 0, '2025-09-01 06:14:51'),
(265, 67, 'Choice A (hard 2)', 0, '2025-09-01 06:14:51'),
(266, 67, 'Choice B (hard 2)', 0, '2025-09-01 06:14:51'),
(267, 67, 'Choice C (hard 2)', 1, '2025-09-01 06:14:51'),
(268, 67, 'Choice D (hard 2)', 0, '2025-09-01 06:14:51'),
(269, 68, 'Choice A (hard 3)', 0, '2025-09-01 06:14:51'),
(270, 68, 'Choice B (hard 3)', 0, '2025-09-01 06:14:51'),
(271, 68, 'Choice C (hard 3)', 0, '2025-09-01 06:14:51'),
(272, 68, 'Choice D (hard 3)', 1, '2025-09-01 06:14:51'),
(273, 69, 'Choice A (hard 4)', 1, '2025-09-01 06:14:51'),
(274, 69, 'Choice B (hard 4)', 0, '2025-09-01 06:14:51'),
(275, 69, 'Choice C (hard 4)', 0, '2025-09-01 06:14:51'),
(276, 69, 'Choice D (hard 4)', 0, '2025-09-01 06:14:51'),
(277, 70, 'Choice A (hard 5)', 0, '2025-09-01 06:14:51'),
(278, 70, 'Choice B (hard 5)', 1, '2025-09-01 06:14:51'),
(279, 70, 'Choice C (hard 5)', 0, '2025-09-01 06:14:51'),
(280, 70, 'Choice D (hard 5)', 0, '2025-09-01 06:14:51'),
(281, 71, 'Choice A (expert 1)', 0, '2025-09-01 06:14:51'),
(282, 71, 'Choice B (expert 1)', 1, '2025-09-01 06:14:51'),
(283, 71, 'Choice C (expert 1)', 0, '2025-09-01 06:14:51'),
(284, 71, 'Choice D (expert 1)', 0, '2025-09-01 06:14:51'),
(285, 72, 'Choice A (expert 2)', 0, '2025-09-01 06:14:51'),
(286, 72, 'Choice B (expert 2)', 0, '2025-09-01 06:14:51'),
(287, 72, 'Choice C (expert 2)', 1, '2025-09-01 06:14:51'),
(288, 72, 'Choice D (expert 2)', 0, '2025-09-01 06:14:51'),
(289, 73, 'Choice A (expert 3)', 0, '2025-09-01 06:14:51'),
(290, 73, 'Choice B (expert 3)', 0, '2025-09-01 06:14:51'),
(291, 73, 'Choice C (expert 3)', 0, '2025-09-01 06:14:51'),
(292, 73, 'Choice D (expert 3)', 1, '2025-09-01 06:14:51'),
(293, 74, 'Choice A (expert 4)', 1, '2025-09-01 06:14:51'),
(294, 74, 'Choice B (expert 4)', 0, '2025-09-01 06:14:51'),
(295, 74, 'Choice C (expert 4)', 0, '2025-09-01 06:14:51'),
(296, 74, 'Choice D (expert 4)', 0, '2025-09-01 06:14:51'),
(297, 75, 'Choice A (expert 5)', 0, '2025-09-01 06:14:51'),
(298, 75, 'Choice B (expert 5)', 1, '2025-09-01 06:14:51'),
(299, 75, 'Choice C (expert 5)', 0, '2025-09-01 06:14:51'),
(300, 75, 'Choice D (expert 5)', 0, '2025-09-01 06:14:51'),
(301, 76, '3', 0, '2025-09-02 18:58:11'),
(302, 76, '4', 1, '2025-09-02 18:58:11'),
(303, 76, '5', 0, '2025-09-02 18:58:11'),
(304, 76, '6', 0, '2025-09-02 18:58:11'),
(305, 77, 'Shark', 0, '2025-09-02 18:58:11'),
(306, 77, 'Frog', 0, '2025-09-02 18:58:11'),
(307, 77, 'Eagle', 0, '2025-09-02 18:58:11'),
(308, 77, 'Dolphin', 1, '2025-09-02 18:58:11'),
(309, 78, 'Blue', 0, '2025-09-02 18:58:11'),
(310, 78, 'Yellow', 1, '2025-09-02 18:58:11'),
(311, 78, 'Red', 0, '2025-09-02 18:58:11'),
(312, 78, 'Purple', 0, '2025-09-02 18:58:11'),
(313, 79, 'Venus', 0, '2025-09-02 18:58:11'),
(314, 79, 'Mars', 1, '2025-09-02 18:58:11'),
(315, 79, 'Jupiter', 0, '2025-09-02 18:58:11'),
(316, 79, 'Mercury', 0, '2025-09-02 18:58:11'),
(317, 80, '5', 0, '2025-09-02 18:58:12'),
(318, 80, '6', 0, '2025-09-02 18:58:12'),
(319, 80, '7', 1, '2025-09-02 18:58:12'),
(320, 80, '8', 0, '2025-09-02 18:58:12'),
(321, 81, '2', 0, '2025-09-02 18:58:12'),
(322, 81, '4', 0, '2025-09-02 18:58:12'),
(323, 81, '6', 1, '2025-09-02 18:58:12'),
(324, 81, '8', 0, '2025-09-02 18:58:12'),
(325, 82, 'Oxygen', 0, '2025-09-02 18:58:12'),
(326, 82, 'Nitrogen', 0, '2025-09-02 18:58:12'),
(327, 82, 'Carbon Dioxide', 1, '2025-09-02 18:58:12'),
(328, 82, 'Hydrogen', 0, '2025-09-02 18:58:12'),
(329, 83, 'Salt', 0, '2025-09-02 18:58:12'),
(330, 83, 'Water', 1, '2025-09-02 18:58:12'),
(331, 83, 'Ammonia', 0, '2025-09-02 18:58:12'),
(332, 83, 'Methane', 0, '2025-09-02 18:58:12'),
(333, 84, 'Shakespeare', 1, '2025-09-02 18:58:13'),
(334, 84, 'Homer', 0, '2025-09-02 18:58:13'),
(335, 84, 'Dante', 0, '2025-09-02 18:58:13'),
(336, 84, 'Chaucer', 0, '2025-09-02 18:58:13'),
(337, 85, '15', 0, '2025-09-02 18:58:13'),
(338, 85, '21', 0, '2025-09-02 18:58:13'),
(339, 85, '29', 1, '2025-09-02 18:58:13'),
(340, 85, '49', 0, '2025-09-02 18:58:13'),
(341, 86, 'x', 0, '2025-09-02 18:58:13'),
(342, 86, '2x', 1, '2025-09-02 18:58:13'),
(343, 86, 'x^2', 0, '2025-09-02 18:58:13'),
(344, 86, '2', 0, '2025-09-02 18:58:13'),
(345, 87, 'Deoxyribo Nucleic Acid', 0, '2025-09-02 18:58:13'),
(346, 87, 'Deoxyribonucleic Acid', 1, '2025-09-02 18:58:13'),
(347, 87, 'Dioxyribonucleic Acid', 0, '2025-09-02 18:58:13'),
(348, 87, 'Deoxyribose Nucleic Acid', 0, '2025-09-02 18:58:13'),
(349, 88, '3e6 m/s', 0, '2025-09-02 18:58:13'),
(350, 88, '3e8 m/s', 1, '2025-09-02 18:58:13'),
(351, 88, '3e10 m/s', 0, '2025-09-02 18:58:13'),
(352, 88, '3e12 m/s', 0, '2025-09-02 18:58:13'),
(353, 89, '2πr', 0, '2025-09-02 18:58:13'),
(354, 89, 'πr^2', 1, '2025-09-02 18:58:13'),
(355, 89, 'πd', 0, '2025-09-02 18:58:13'),
(356, 89, 'r^2/2', 0, '2025-09-02 18:58:13'),
(357, 90, 'Liver', 0, '2025-09-02 18:58:14'),
(358, 90, 'Skin', 1, '2025-09-02 18:58:14'),
(359, 90, 'Brain', 0, '2025-09-02 18:58:14'),
(360, 90, 'Lungs', 0, '2025-09-02 18:58:14'),
(361, 91, 'x', 0, '2025-09-02 18:58:14'),
(362, 91, 'ln|x| + C', 1, '2025-09-02 18:58:14'),
(363, 91, 'e^x + C', 0, '2025-09-02 18:58:14'),
(364, 91, '1/(x^2) + C', 0, '2025-09-02 18:58:14'),
(365, 92, 'Energy-Time', 0, '2025-09-02 18:58:14'),
(366, 92, 'Mass-Energy', 0, '2025-09-02 18:58:14'),
(367, 92, 'Position-Momentum', 1, '2025-09-02 18:58:14'),
(368, 92, 'Charge-Spin', 0, '2025-09-02 18:58:14'),
(369, 93, 'Gene editing', 1, '2025-09-02 18:58:14'),
(370, 93, 'Protein folding', 0, '2025-09-02 18:58:14'),
(371, 93, 'Cell division', 0, '2025-09-02 18:58:14'),
(372, 93, 'Photosynthesis', 0, '2025-09-02 18:58:14'),
(373, 94, 'OK', 0, '2025-09-02 18:58:14'),
(374, 94, 'Created', 1, '2025-09-02 18:58:14'),
(375, 94, 'No Content', 0, '2025-09-02 18:58:14'),
(376, 94, 'Accepted', 0, '2025-09-02 18:58:14'),
(377, 95, 'Bubble', 0, '2025-09-02 18:58:14'),
(378, 95, 'Insertion', 0, '2025-09-02 18:58:14'),
(379, 95, 'Merge', 1, '2025-09-02 18:58:14'),
(380, 95, 'Selection', 0, '2025-09-02 18:58:14'),
(381, 96, '3', 0, '2025-09-03 20:42:00'),
(382, 96, '4', 1, '2025-09-03 20:42:00'),
(383, 96, '5', 0, '2025-09-03 20:42:00'),
(384, 96, '6', 0, '2025-09-03 20:42:00'),
(385, 97, 'Shark', 0, '2025-09-03 20:42:00'),
(386, 97, 'Frog', 0, '2025-09-03 20:42:00'),
(387, 97, 'Eagle', 0, '2025-09-03 20:42:00'),
(388, 97, 'Dolphin', 1, '2025-09-03 20:42:00'),
(389, 98, 'Blue', 0, '2025-09-03 20:42:00'),
(390, 98, 'Yellow', 1, '2025-09-03 20:42:00'),
(391, 98, 'Red', 0, '2025-09-03 20:42:00'),
(392, 98, 'Purple', 0, '2025-09-03 20:42:00'),
(393, 99, 'Venus', 0, '2025-09-03 20:42:00'),
(394, 99, 'Mars', 1, '2025-09-03 20:42:00'),
(395, 99, 'Jupiter', 0, '2025-09-03 20:42:00'),
(396, 99, 'Mercury', 0, '2025-09-03 20:42:00'),
(397, 100, '5', 0, '2025-09-03 20:42:00'),
(398, 100, '6', 0, '2025-09-03 20:42:00'),
(399, 100, '7', 1, '2025-09-03 20:42:00'),
(400, 100, '8', 0, '2025-09-03 20:42:00'),
(401, 101, '2', 0, '2025-09-03 20:42:00'),
(402, 101, '4', 0, '2025-09-03 20:42:00'),
(403, 101, '6', 1, '2025-09-03 20:42:00'),
(404, 101, '8', 0, '2025-09-03 20:42:00'),
(405, 102, 'Oxygen', 0, '2025-09-03 20:42:00'),
(406, 102, 'Nitrogen', 0, '2025-09-03 20:42:00'),
(407, 102, 'Carbon Dioxide', 1, '2025-09-03 20:42:00'),
(408, 102, 'Hydrogen', 0, '2025-09-03 20:42:00'),
(409, 103, 'Salt', 0, '2025-09-03 20:42:00'),
(410, 103, 'Water', 1, '2025-09-03 20:42:00'),
(411, 103, 'Ammonia', 0, '2025-09-03 20:42:00'),
(412, 103, 'Methane', 0, '2025-09-03 20:42:00'),
(413, 104, 'Shakespeare', 1, '2025-09-03 20:42:00'),
(414, 104, 'Homer', 0, '2025-09-03 20:42:00'),
(415, 104, 'Dante', 0, '2025-09-03 20:42:00'),
(416, 104, 'Chaucer', 0, '2025-09-03 20:42:00'),
(417, 105, '15', 0, '2025-09-03 20:42:00'),
(418, 105, '21', 0, '2025-09-03 20:42:00'),
(419, 105, '29', 1, '2025-09-03 20:42:00'),
(420, 105, '49', 0, '2025-09-03 20:42:00'),
(421, 106, 'x', 0, '2025-09-03 20:42:01'),
(422, 106, '2x', 1, '2025-09-03 20:42:01'),
(423, 106, 'x^2', 0, '2025-09-03 20:42:01'),
(424, 106, '2', 0, '2025-09-03 20:42:01'),
(425, 107, 'Deoxyribo Nucleic Acid', 0, '2025-09-03 20:42:01'),
(426, 107, 'Deoxyribonucleic Acid', 1, '2025-09-03 20:42:01'),
(427, 107, 'Dioxyribonucleic Acid', 0, '2025-09-03 20:42:01'),
(428, 107, 'Deoxyribose Nucleic Acid', 0, '2025-09-03 20:42:01'),
(429, 108, '3e6 m/s', 0, '2025-09-03 20:42:01'),
(430, 108, '3e8 m/s', 1, '2025-09-03 20:42:01'),
(431, 108, '3e10 m/s', 0, '2025-09-03 20:42:01'),
(432, 108, '3e12 m/s', 0, '2025-09-03 20:42:01'),
(433, 109, '2πr', 0, '2025-09-03 20:42:01'),
(434, 109, 'πr^2', 1, '2025-09-03 20:42:01'),
(435, 109, 'πd', 0, '2025-09-03 20:42:01'),
(436, 109, 'r^2/2', 0, '2025-09-03 20:42:01'),
(437, 110, 'Liver', 0, '2025-09-03 20:42:01'),
(438, 110, 'Skin', 1, '2025-09-03 20:42:01'),
(439, 110, 'Brain', 0, '2025-09-03 20:42:01'),
(440, 110, 'Lungs', 0, '2025-09-03 20:42:01'),
(441, 111, 'x', 0, '2025-09-03 20:42:01'),
(442, 111, 'ln|x| + C', 1, '2025-09-03 20:42:01'),
(443, 111, 'e^x + C', 0, '2025-09-03 20:42:01'),
(444, 111, '1/(x^2) + C', 0, '2025-09-03 20:42:01'),
(445, 112, 'Energy-Time', 0, '2025-09-03 20:42:01'),
(446, 112, 'Mass-Energy', 0, '2025-09-03 20:42:01'),
(447, 112, 'Position-Momentum', 1, '2025-09-03 20:42:01'),
(448, 112, 'Charge-Spin', 0, '2025-09-03 20:42:01'),
(449, 113, 'Gene editing', 1, '2025-09-03 20:42:01'),
(450, 113, 'Protein folding', 0, '2025-09-03 20:42:01'),
(451, 113, 'Cell division', 0, '2025-09-03 20:42:01'),
(452, 113, 'Photosynthesis', 0, '2025-09-03 20:42:01'),
(453, 114, 'OK', 0, '2025-09-03 20:42:01'),
(454, 114, 'Created', 1, '2025-09-03 20:42:01'),
(455, 114, 'No Content', 0, '2025-09-03 20:42:01'),
(456, 114, 'Accepted', 0, '2025-09-03 20:42:01'),
(457, 115, 'Bubble', 0, '2025-09-03 20:42:01'),
(458, 115, 'Insertion', 0, '2025-09-03 20:42:01'),
(459, 115, 'Merge', 1, '2025-09-03 20:42:01'),
(460, 115, 'Selection', 0, '2025-09-03 20:42:01'),
(461, 116, '3', 0, '2025-09-03 23:40:01'),
(462, 116, '4', 1, '2025-09-03 23:40:01'),
(463, 116, '5', 0, '2025-09-03 23:40:01'),
(464, 116, '6', 0, '2025-09-03 23:40:01'),
(465, 117, 'Shark', 0, '2025-09-03 23:40:01'),
(466, 117, 'Frog', 0, '2025-09-03 23:40:01'),
(467, 117, 'Eagle', 0, '2025-09-03 23:40:01'),
(468, 117, 'Dolphin', 1, '2025-09-03 23:40:01'),
(469, 118, 'Blue', 0, '2025-09-03 23:40:01'),
(470, 118, 'Yellow', 1, '2025-09-03 23:40:01'),
(471, 118, 'Red', 0, '2025-09-03 23:40:01'),
(472, 118, 'Purple', 0, '2025-09-03 23:40:01'),
(473, 119, 'Venus', 0, '2025-09-03 23:40:01'),
(474, 119, 'Mars', 1, '2025-09-03 23:40:01'),
(475, 119, 'Jupiter', 0, '2025-09-03 23:40:01'),
(476, 119, 'Mercury', 0, '2025-09-03 23:40:01'),
(477, 120, '5', 0, '2025-09-03 23:40:01'),
(478, 120, '6', 0, '2025-09-03 23:40:01'),
(479, 120, '7', 1, '2025-09-03 23:40:01'),
(480, 120, '8', 0, '2025-09-03 23:40:01'),
(481, 121, '2', 0, '2025-09-03 23:40:01'),
(482, 121, '4', 0, '2025-09-03 23:40:01'),
(483, 121, '6', 1, '2025-09-03 23:40:01'),
(484, 121, '8', 0, '2025-09-03 23:40:01'),
(485, 122, 'Oxygen', 0, '2025-09-03 23:40:01'),
(486, 122, 'Nitrogen', 0, '2025-09-03 23:40:01'),
(487, 122, 'Carbon Dioxide', 1, '2025-09-03 23:40:01'),
(488, 122, 'Hydrogen', 0, '2025-09-03 23:40:01'),
(489, 123, 'Salt', 0, '2025-09-03 23:40:02'),
(490, 123, 'Water', 1, '2025-09-03 23:40:02'),
(491, 123, 'Ammonia', 0, '2025-09-03 23:40:02'),
(492, 123, 'Methane', 0, '2025-09-03 23:40:02'),
(493, 124, 'Shakespeare', 1, '2025-09-03 23:40:02'),
(494, 124, 'Homer', 0, '2025-09-03 23:40:02'),
(495, 124, 'Dante', 0, '2025-09-03 23:40:02'),
(496, 124, 'Chaucer', 0, '2025-09-03 23:40:02'),
(497, 125, '15', 0, '2025-09-03 23:40:02'),
(498, 125, '21', 0, '2025-09-03 23:40:02'),
(499, 125, '29', 1, '2025-09-03 23:40:02'),
(500, 125, '49', 0, '2025-09-03 23:40:02'),
(501, 126, 'x', 0, '2025-09-03 23:40:02'),
(502, 126, '2x', 1, '2025-09-03 23:40:02'),
(503, 126, 'x^2', 0, '2025-09-03 23:40:02'),
(504, 126, '2', 0, '2025-09-03 23:40:02'),
(505, 127, 'Deoxyribo Nucleic Acid', 0, '2025-09-03 23:40:02'),
(506, 127, 'Deoxyribonucleic Acid', 1, '2025-09-03 23:40:02'),
(507, 127, 'Dioxyribonucleic Acid', 0, '2025-09-03 23:40:02'),
(508, 127, 'Deoxyribose Nucleic Acid', 0, '2025-09-03 23:40:02'),
(509, 128, '3e6 m/s', 0, '2025-09-03 23:40:02'),
(510, 128, '3e8 m/s', 1, '2025-09-03 23:40:02'),
(511, 128, '3e10 m/s', 0, '2025-09-03 23:40:02'),
(512, 128, '3e12 m/s', 0, '2025-09-03 23:40:02'),
(513, 129, '2πr', 0, '2025-09-03 23:40:02'),
(514, 129, 'πr^2', 1, '2025-09-03 23:40:02'),
(515, 129, 'πd', 0, '2025-09-03 23:40:02'),
(516, 129, 'r^2/2', 0, '2025-09-03 23:40:02'),
(517, 130, 'Liver', 0, '2025-09-03 23:40:02'),
(518, 130, 'Skin', 1, '2025-09-03 23:40:02'),
(519, 130, 'Brain', 0, '2025-09-03 23:40:02'),
(520, 130, 'Lungs', 0, '2025-09-03 23:40:02'),
(521, 131, 'x', 0, '2025-09-03 23:40:02'),
(522, 131, 'ln|x| + C', 1, '2025-09-03 23:40:02'),
(523, 131, 'e^x + C', 0, '2025-09-03 23:40:02'),
(524, 131, '1/(x^2) + C', 0, '2025-09-03 23:40:02'),
(525, 132, 'Energy-Time', 0, '2025-09-03 23:40:03'),
(526, 132, 'Mass-Energy', 0, '2025-09-03 23:40:03'),
(527, 132, 'Position-Momentum', 1, '2025-09-03 23:40:03'),
(528, 132, 'Charge-Spin', 0, '2025-09-03 23:40:03'),
(529, 133, 'Gene editing', 1, '2025-09-03 23:40:03'),
(530, 133, 'Protein folding', 0, '2025-09-03 23:40:03'),
(531, 133, 'Cell division', 0, '2025-09-03 23:40:03'),
(532, 133, 'Photosynthesis', 0, '2025-09-03 23:40:03'),
(533, 134, 'OK', 0, '2025-09-03 23:40:03'),
(534, 134, 'Created', 1, '2025-09-03 23:40:03'),
(535, 134, 'No Content', 0, '2025-09-03 23:40:03'),
(536, 134, 'Accepted', 0, '2025-09-03 23:40:03'),
(537, 135, 'Bubble', 0, '2025-09-03 23:40:03'),
(538, 135, 'Insertion', 0, '2025-09-03 23:40:03'),
(539, 135, 'Merge', 1, '2025-09-03 23:40:03'),
(540, 135, 'Selection', 0, '2025-09-03 23:40:03'),
(541, 136, '3', 0, '2025-09-04 05:43:43'),
(542, 136, '4', 1, '2025-09-04 05:43:43'),
(543, 136, '5', 0, '2025-09-04 05:43:43'),
(544, 136, '6', 0, '2025-09-04 05:43:43'),
(545, 137, 'Shark', 0, '2025-09-04 05:43:43'),
(546, 137, 'Frog', 0, '2025-09-04 05:43:43'),
(547, 137, 'Eagle', 0, '2025-09-04 05:43:43'),
(548, 137, 'Dolphin', 1, '2025-09-04 05:43:43'),
(549, 138, 'Blue', 0, '2025-09-04 05:43:43'),
(550, 138, 'Yellow', 1, '2025-09-04 05:43:43'),
(551, 138, 'Red', 0, '2025-09-04 05:43:43'),
(552, 138, 'Purple', 0, '2025-09-04 05:43:43'),
(553, 139, 'Venus', 0, '2025-09-04 05:43:43'),
(554, 139, 'Mars', 1, '2025-09-04 05:43:43'),
(555, 139, 'Jupiter', 0, '2025-09-04 05:43:43'),
(556, 139, 'Mercury', 0, '2025-09-04 05:43:43'),
(557, 140, '5', 0, '2025-09-04 05:43:43'),
(558, 140, '6', 0, '2025-09-04 05:43:43'),
(559, 140, '7', 1, '2025-09-04 05:43:43'),
(560, 140, '8', 0, '2025-09-04 05:43:43'),
(561, 141, '2', 0, '2025-09-04 05:43:44'),
(562, 141, '4', 0, '2025-09-04 05:43:44'),
(563, 141, '6', 1, '2025-09-04 05:43:44'),
(564, 141, '8', 0, '2025-09-04 05:43:44'),
(565, 142, 'Oxygen', 0, '2025-09-04 05:43:44'),
(566, 142, 'Nitrogen', 0, '2025-09-04 05:43:44'),
(567, 142, 'Carbon Dioxide', 1, '2025-09-04 05:43:44'),
(568, 142, 'Hydrogen', 0, '2025-09-04 05:43:44'),
(569, 143, 'Salt', 0, '2025-09-04 05:43:44'),
(570, 143, 'Water', 1, '2025-09-04 05:43:44'),
(571, 143, 'Ammonia', 0, '2025-09-04 05:43:44'),
(572, 143, 'Methane', 0, '2025-09-04 05:43:44'),
(573, 144, 'Shakespeare', 1, '2025-09-04 05:43:44'),
(574, 144, 'Homer', 0, '2025-09-04 05:43:44'),
(575, 144, 'Dante', 0, '2025-09-04 05:43:44'),
(576, 144, 'Chaucer', 0, '2025-09-04 05:43:44'),
(577, 145, '15', 0, '2025-09-04 05:43:44'),
(578, 145, '21', 0, '2025-09-04 05:43:44'),
(579, 145, '29', 1, '2025-09-04 05:43:44'),
(580, 145, '49', 0, '2025-09-04 05:43:44'),
(581, 146, 'x', 0, '2025-09-04 05:43:44'),
(582, 146, '2x', 1, '2025-09-04 05:43:44'),
(583, 146, 'x^2', 0, '2025-09-04 05:43:44'),
(584, 146, '2', 0, '2025-09-04 05:43:44'),
(585, 147, 'Deoxyribo Nucleic Acid', 0, '2025-09-04 05:43:45'),
(586, 147, 'Deoxyribonucleic Acid', 1, '2025-09-04 05:43:45'),
(587, 147, 'Dioxyribonucleic Acid', 0, '2025-09-04 05:43:45'),
(588, 147, 'Deoxyribose Nucleic Acid', 0, '2025-09-04 05:43:45'),
(589, 148, '3e6 m/s', 0, '2025-09-04 05:43:45'),
(590, 148, '3e8 m/s', 1, '2025-09-04 05:43:45'),
(591, 148, '3e10 m/s', 0, '2025-09-04 05:43:45'),
(592, 148, '3e12 m/s', 0, '2025-09-04 05:43:45'),
(593, 149, '2πr', 0, '2025-09-04 05:43:45'),
(594, 149, 'πr^2', 1, '2025-09-04 05:43:45'),
(595, 149, 'πd', 0, '2025-09-04 05:43:45'),
(596, 149, 'r^2/2', 0, '2025-09-04 05:43:45'),
(597, 150, 'Liver', 0, '2025-09-04 05:43:45'),
(598, 150, 'Skin', 1, '2025-09-04 05:43:45'),
(599, 150, 'Brain', 0, '2025-09-04 05:43:45'),
(600, 150, 'Lungs', 0, '2025-09-04 05:43:45'),
(601, 151, 'x', 0, '2025-09-04 05:43:45'),
(602, 151, 'ln|x| + C', 1, '2025-09-04 05:43:45'),
(603, 151, 'e^x + C', 0, '2025-09-04 05:43:45'),
(604, 151, '1/(x^2) + C', 0, '2025-09-04 05:43:45'),
(605, 152, 'Energy-Time', 0, '2025-09-04 05:43:45'),
(606, 152, 'Mass-Energy', 0, '2025-09-04 05:43:45'),
(607, 152, 'Position-Momentum', 1, '2025-09-04 05:43:45'),
(608, 152, 'Charge-Spin', 0, '2025-09-04 05:43:45'),
(609, 153, 'Gene editing', 1, '2025-09-04 05:43:45'),
(610, 153, 'Protein folding', 0, '2025-09-04 05:43:45'),
(611, 153, 'Cell division', 0, '2025-09-04 05:43:45'),
(612, 153, 'Photosynthesis', 0, '2025-09-04 05:43:45'),
(613, 154, 'OK', 0, '2025-09-04 05:43:46'),
(614, 154, 'Created', 1, '2025-09-04 05:43:46'),
(615, 154, 'No Content', 0, '2025-09-04 05:43:46'),
(616, 154, 'Accepted', 0, '2025-09-04 05:43:46'),
(617, 155, 'Bubble', 0, '2025-09-04 05:43:46'),
(618, 155, 'Insertion', 0, '2025-09-04 05:43:46'),
(619, 155, 'Merge', 1, '2025-09-04 05:43:46'),
(620, 155, 'Selection', 0, '2025-09-04 05:43:46');

-- --------------------------------------------------------

--
-- Table structure for table `exam_sessions`
--

CREATE TABLE `exam_sessions` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `current_question_id` int(11) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `status` enum('in_progress','completed','paused') NOT NULL,
  `hidden` tinyint(1) DEFAULT 0,
  `auto_stopped` tinyint(1) NOT NULL DEFAULT 0,
  `auto_stop_reason` varchar(64) DEFAULT NULL,
  `auto_stopped_at` datetime DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `online_count` int(11) DEFAULT 0,
  `time_remaining` varchar(50) DEFAULT NULL,
  `time_percent` int(11) DEFAULT NULL,
  `submitted_answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`submitted_answers`)),
  `cheating_flags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cheating_flags`)),
  `finalized` tinyint(1) DEFAULT 0,
  `time_spent_per_question` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`time_spent_per_question`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_sessions`
--

INSERT INTO `exam_sessions` (`id`, `exam_id`, `student_id`, `current_question_id`, `started_at`, `completed_at`, `status`, `hidden`, `auto_stopped`, `auto_stop_reason`, `auto_stopped_at`, `score`, `online_count`, `time_remaining`, `time_percent`, `submitted_answers`, `cheating_flags`, `finalized`, `time_spent_per_question`) VALUES
(1, 1, 4, NULL, '2025-09-23 09:57:38', NULL, 'completed', 0, 0, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_session_events`
--

CREATE TABLE `exam_session_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` varchar(64) NOT NULL,
  `exam_id` varchar(64) DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `type` varchar(64) NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_session_events`
--

INSERT INTO `exam_session_events` (`id`, `user_id`, `exam_id`, `session_id`, `type`, `meta_json`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:45:35'),
(2, '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:45:49'),
(3, '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:48:22'),
(4, '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:49:19'),
(5, '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:49:25'),
(6, '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:49:26'),
(7, '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:51:18'),
(8, '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:56:38'),
(9, '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:48:55'),
(10, '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:49:52'),
(11, '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:49:55'),
(12, '36', '17', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:50:18'),
(13, '36', '17', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:50:20'),
(14, '36', '17', 'cugfe6f3ivnrgsdeon7qjhborn', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:20:08'),
(15, '36', '17', 'cugfe6f3ivnrgsdeon7qjhborn', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:00'),
(16, '36', '17', 'cugfe6f3ivnrgsdeon7qjhborn', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:00'),
(17, '36', '18', 'cugfe6f3ivnrgsdeon7qjhborn', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:04'),
(18, '36', '18', 'cugfe6f3ivnrgsdeon7qjhborn', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:07'),
(19, '36', '18', 'cugfe6f3ivnrgsdeon7qjhborn', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:11'),
(20, '36', '18', 'l1ngf35k57k758f5hauficnp17', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:22:21'),
(21, '36', '18', 'l1ngf35k57k758f5hauficnp17', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:22:23'),
(22, '36', '18', 'l1ngf35k57k758f5hauficnp17', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:24:46'),
(23, '36', '18', 'l1ngf35k57k758f5hauficnp17', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:24:56'),
(24, '36', '18', 'l1ngf35k57k758f5hauficnp17', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:25:00'),
(25, '36', '18', 'l1ngf35k57k758f5hauficnp17', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:25:02'),
(26, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-17 21:34:34'),
(27, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-17 21:44:19'),
(28, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-17 21:44:19'),
(29, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 00:56:48'),
(30, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 00:56:55'),
(31, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 00:56:58'),
(32, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:08'),
(33, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:13'),
(34, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:14'),
(35, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:51'),
(36, '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:10:30'),
(37, '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:10:32'),
(38, '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:11:44'),
(39, '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:11:47'),
(40, '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:12'),
(41, '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:15'),
(42, '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:18'),
(43, '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:21'),
(44, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 09:05:05'),
(45, '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 09:05:08'),
(46, '36', '18', 'aofga1ce0bnasa89r2fnfqqohd', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 11:29:54'),
(47, '36', '18', 'aofga1ce0bnasa89r2fnfqqohd', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 11:30:02'),
(48, '36', '18', 'aofga1ce0bnasa89r2fnfqqohd', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 11:30:05'),
(49, '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:53:59'),
(50, '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:54:55'),
(51, '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:54:59'),
(52, '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:55:02'),
(53, '36', 'demo', 'p4tqj6jl6l59hokm1gb98qbpos', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 18:20:24'),
(54, '36', 'demo', 'p4tqj6jl6l59hokm1gb98qbpos', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 18:20:26');

-- --------------------------------------------------------

--
-- Table structure for table `exam_session_locks`
--

CREATE TABLE `exam_session_locks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exam_id` varchar(64) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `device_id` varchar(128) NOT NULL,
  `ip` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_seen` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_session_locks`
--

INSERT INTO `exam_session_locks` (`id`, `user_id`, `exam_id`, `session_id`, `device_id`, `ip`, `user_agent`, `last_seen`, `created_at`, `expires_at`, `is_active`) VALUES
(1, 36, 'mock-1', 'sess_149c77fc1e345a6b', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-30 02:14:17', '2025-08-29 08:41:37', '2025-08-30 02:14:47', 0),
(2, 36, 'demo', 'sess_e09df4b4d4bf6521', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 12:20:18', '2025-08-30 04:19:32', '2025-10-07 12:20:48', 0),
(3, 36, 'mock-11', 'sess_915d74ca2ba8f9fd', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-31 07:07:27', '2025-08-31 07:07:25', '2025-08-31 07:07:57', 0),
(4, 36, '8', 'sess_75af3740f7e95be1', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 03:25:10', '2025-09-03 03:14:25', '2025-09-03 03:25:40', 0),
(5, 36, '6', 'sess_90ac32e2c158a8e6', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 13:56:26', '2025-09-03 03:25:31', '2025-09-07 13:56:56', 0),
(6, 36, '9', 'sess_f3a1777444d2d476', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 03:33:03', '2025-09-03 03:25:42', '2025-09-03 03:33:33', 0),
(7, 36, '10', 'sess_d70578d4d9157d00', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 04:16:31', '2025-09-03 04:15:49', '2025-09-03 04:17:01', 0),
(8, 36, '11', 'sess_49b6a95dfec0d1cb', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 16:55:46', '2025-09-03 16:55:04', '2025-09-03 16:56:16', 0),
(9, 36, '12', 'sess_2ea2c9723d2b2a99', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-04 04:48:27', '2025-09-04 04:47:45', '2025-09-04 04:48:57', 0),
(10, 36, '14', 'sess_69bf931e7b43b3e7', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-04 05:10:16', '2025-09-04 05:09:14', '2025-09-04 05:10:46', 0),
(11, 36, '13', 'sess_e03767d0e368fbe9', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 03:04:22', '2025-09-07 03:03:40', '2025-09-07 03:04:52', 0),
(12, 36, '15', 'sess_555ab84c9bd90c56', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 05:06:48', '2025-09-07 05:05:47', '2025-09-07 05:07:18', 0),
(13, 36, '16', 'sess_bded121dbaeeae84', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 05:48:39', '2025-09-07 08:28:02', '2025-09-08 05:49:09', 0),
(14, 36, '17', 'sess_b5489ad2221ebc62', '737e0121-edfb-4655-a2a7-8e0bae59f7a4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 06:19:58', '2025-09-08 05:49:55', '2025-09-10 06:20:28', 0),
(15, 36, '18', 'sess_ca9c5e7d7bcba2b7', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 05:29:43', '2025-09-10 06:21:00', '2025-09-23 05:30:13', 0),
(16, 36, '19', 'sess_ce7ef0b7a087a826', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 03:10:15', '2025-09-19 03:09:33', '2025-09-19 03:10:45', 0),
(17, 36, '20', 'sess_fe95851e13d6c546', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 11:05:04', '2025-09-20 11:05:02', '2025-09-20 11:05:34', 0);

-- --------------------------------------------------------

--
-- Table structure for table `exam_session_metrics`
--

CREATE TABLE `exam_session_metrics` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `exam_id` bigint(20) UNSIGNED DEFAULT NULL,
  `difficulty` enum('easy','medium','hard','expert') NOT NULL,
  `window_index` int(11) NOT NULL DEFAULT 0,
  `answers_count` int(11) NOT NULL DEFAULT 0,
  `passed_count` int(11) NOT NULL DEFAULT 0,
  `pass_rate` decimal(5,2) GENERATED ALWAYS AS (case when `answers_count` > 0 then `passed_count` / `answers_count` * 100 else 0 end) VIRTUAL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_session_states`
--

CREATE TABLE `exam_session_states` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exam_id` varchar(64) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `answers_json` longtext DEFAULT NULL,
  `score_percent` int(11) DEFAULT NULL,
  `flow_id` int(11) DEFAULT NULL,
  `level_index` int(11) DEFAULT NULL,
  `current_index` int(11) DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `status` varchar(32) DEFAULT NULL,
  `hidden` tinyint(1) DEFAULT 0,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_session_states`
--

INSERT INTO `exam_session_states` (`id`, `user_id`, `exam_id`, `session_id`, `answers_json`, `score_percent`, `flow_id`, `level_index`, `current_index`, `ends_at`, `status`, `hidden`, `submitted_at`, `created_at`, `updated_at`) VALUES
(1, 36, 'mock-1', 'sess_149c77fc1e345a6b', '{\"q2\":{\"answer\":[\"T\"],\"timeSpent\":3,\"answeredAt\":\"2025-08-29T23:51:54.508Z\"},\"q1\":{\"answer\":[\"B\"],\"timeSpent\":3,\"answeredAt\":\"2025-08-29T23:53:24.950Z\"},\"q3\":{\"answer\":[\"B\"],\"timeSpent\":9,\"answeredAt\":\"2025-08-29T23:55:00.788Z\"}}', NULL, NULL, NULL, NULL, '2025-08-30 02:21:48', 'submitted', 1, '2025-08-30 08:14:21', '2025-08-29 16:59:59', '2025-08-30 08:14:21'),
(4, 36, 'demo', 'sess_e09df4b4d4bf6521', NULL, NULL, NULL, NULL, NULL, '2025-10-07 12:50:17', NULL, 0, NULL, '2025-08-30 02:33:15', '2025-10-07 12:20:17'),
(209, 9085, 'sci101', '', NULL, 85, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:42:30', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(210, 7214, 'sci101', '', NULL, 65, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:42:30', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(211, 1557, 'sci101', '', NULL, 25, 1, 4, NULL, NULL, 'submitted', 0, '2025-08-31 07:42:30', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(212, 9379, 'sci101', '', NULL, 80, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:44:50', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(213, 1948, '1', '', NULL, 80, 2, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:44:50', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(214, 4839, 'sci101', '', NULL, 85, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:52:53', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(215, 2641, 'sci101', '', NULL, 65, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:52:53', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(216, 1001, 'sci101', '', NULL, 80, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:54:47', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(218, 1002, 'sci101', '', NULL, 80, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:54:47', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(220, 1003, 'sci101', '', NULL, 80, 1, 1, NULL, NULL, 'submitted', 0, '2025-08-31 07:54:47', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(395, 36, 'mock-11', 'sess_915d74ca2ba8f9fd', NULL, NULL, NULL, NULL, NULL, '2025-08-31 10:59:46', NULL, 0, NULL, '2025-08-31 07:07:25', '2025-08-31 10:29:48'),
(396, 36, '8', 'sess_75af3740f7e95be1', '{\"76\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:14:50.421Z\"},\"77\":{\"answer\":[\"A\"],\"timeSpent\":8,\"answeredAt\":\"2025-09-03T01:14:36.225Z\"},\"78\":{\"answer\":[\"A\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:15:10.294Z\"},\"79\":{\"answer\":[],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:14:41.070Z\"},\"80\":{\"answer\":[\"C\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:15:00.533Z\"}}', 0, NULL, NULL, NULL, '2025-09-03 03:24:25', 'submitted', 1, '2025-09-03 09:25:10', '2025-09-03 03:14:25', '2025-09-03 09:25:10'),
(398, 36, '6', 'sess_90ac32e2c158a8e6', NULL, NULL, NULL, NULL, NULL, '2025-09-07 14:01:40', NULL, 0, NULL, '2025-09-03 03:25:31', '2025-09-07 13:56:24'),
(399, 36, '9', 'sess_f3a1777444d2d476', '{\"81\":{\"answer\":[\"B\"],\"timeSpent\":1,\"answeredAt\":\"2025-09-03T01:33:04.921Z\"},\"82\":{\"answer\":[\"C\"],\"timeSpent\":1,\"answeredAt\":\"2025-09-03T01:32:54.495Z\"},\"83\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:32:45.627Z\"},\"84\":{\"answer\":[\"A\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:32:25.306Z\"},\"85\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T01:32:35.245Z\"}}', 0, NULL, NULL, NULL, '2025-09-03 03:37:42', 'submitted', 0, '2025-09-03 09:33:08', '2025-09-03 03:25:42', '2025-09-03 09:33:08'),
(401, 36, '10', 'sess_d70578d4d9157d00', '{\"86\":{\"answer\":[\"C\"],\"timeSpent\":4,\"answeredAt\":\"2025-09-03T02:16:06.013Z\"},\"87\":{\"answer\":[\"B\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-03T02:15:55.238Z\"},\"88\":{\"answer\":[\"C\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-03T02:16:14.931Z\"},\"89\":{\"answer\":[\"D\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-03T02:16:24.664Z\"},\"90\":{\"answer\":[\"D\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-03T02:16:34.791Z\"}}', 0, NULL, NULL, NULL, '2025-09-03 04:30:49', 'submitted', 0, '2025-09-03 10:16:39', '2025-09-03 04:15:49', '2025-09-03 10:16:39'),
(403, 36, '11', 'sess_49b6a95dfec0d1cb', '{\"91\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-03T14:55:10.042Z\"},\"92\":{\"answer\":[\"B\"],\"timeSpent\":1,\"answeredAt\":\"2025-09-03T14:55:18.593Z\"},\"93\":{\"answer\":[\"C\"],\"timeSpent\":4,\"answeredAt\":\"2025-09-03T14:55:31.222Z\"},\"94\":{\"answer\":[\"A\"],\"timeSpent\":6,\"answeredAt\":\"2025-09-03T14:55:43.368Z\"},\"95\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-03T14:55:49.018Z\"}}', 0, NULL, NULL, NULL, '2025-09-03 17:13:04', 'submitted', 0, '2025-09-03 22:55:52', '2025-09-03 16:55:04', '2025-09-03 22:55:52'),
(405, 36, '12', 'sess_2ea2c9723d2b2a99', '{\"96\":{\"answer\":[\"B\"],\"timeSpent\":9,\"answeredAt\":\"2025-09-04T02:47:56.854Z\"},\"97\":{\"answer\":[\"B\"],\"timeSpent\":8,\"answeredAt\":\"2025-09-04T02:48:05.934Z\"},\"98\":{\"answer\":[\"D\"],\"timeSpent\":5,\"answeredAt\":\"2025-09-04T02:48:32.186Z\"},\"99\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-04T02:48:20.877Z\"},\"100\":{\"answer\":[\"A\"],\"timeSpent\":5,\"answeredAt\":\"2025-09-04T02:48:12.491Z\"}}', 80, NULL, NULL, NULL, '2025-09-04 04:57:45', 'submitted', 0, '2025-09-04 10:48:39', '2025-09-04 04:47:45', '2025-09-04 10:48:39'),
(407, 36, '14', 'sess_69bf931e7b43b3e7', '{\"106\":{\"answer\":[\"A\"],\"timeSpent\":8,\"answeredAt\":\"2025-09-04T03:09:25.364Z\"},\"107\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-04T03:10:06.942Z\"},\"108\":{\"answer\":[\"C\"],\"timeSpent\":5,\"answeredAt\":\"2025-09-04T03:09:42.117Z\"},\"109\":{\"answer\":[\"A\"],\"timeSpent\":4,\"answeredAt\":\"2025-09-04T03:09:51.819Z\"},\"110\":{\"answer\":[\"C\"],\"timeSpent\":5,\"answeredAt\":\"2025-09-04T03:09:32.606Z\"}}', 40, NULL, NULL, NULL, '2025-09-04 05:24:14', 'submitted', 1, '2025-09-04 11:10:15', '2025-09-04 05:09:14', '2025-09-04 11:10:15'),
(409, 36, '13', 'sess_e03767d0e368fbe9', '{\"101\":{\"answer\":[\"D\"],\"timeSpent\":5,\"answeredAt\":\"2025-09-07T01:04:17.433Z\"},\"102\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-07T01:03:45.970Z\"},\"103\":{\"answer\":[\"D\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-07T01:03:55.954Z\"},\"104\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-07T01:04:04.752Z\"},\"105\":{\"answer\":[\"A\"],\"timeSpent\":9,\"answeredAt\":\"2025-09-07T01:04:31.514Z\"}}', 60, NULL, NULL, NULL, '2025-09-07 03:15:40', 'submitted', 0, '2025-09-07 09:04:36', '2025-09-07 03:03:40', '2025-09-07 09:04:36'),
(411, 36, '15', 'sess_555ab84c9bd90c56', '{\"111\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-07T03:06:08.575Z\"},\"112\":{\"answer\":[\"B\"],\"timeSpent\":1,\"answeredAt\":\"2025-09-07T03:05:50.002Z\"},\"113\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-07T03:06:18.585Z\"},\"114\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-07T03:06:28.586Z\"},\"115\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-07T03:06:38.589Z\"}}', 20, NULL, NULL, NULL, '2025-09-07 05:23:47', 'submitted', 0, '2025-09-07 11:07:04', '2025-09-07 05:05:47', '2025-09-07 11:07:04'),
(413, 36, '16', 'sess_bded121dbaeeae84', '{\"116\":{\"answer\":[\"C\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-08T03:48:12.520Z\"},\"117\":{\"answer\":[\"B\"],\"timeSpent\":9,\"answeredAt\":\"2025-09-08T03:48:39.242Z\"},\"118\":{\"answer\":[\"C\"],\"timeSpent\":6,\"answeredAt\":\"2025-09-08T03:48:46.012Z\"},\"119\":{\"answer\":[\"B\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-08T03:48:03.758Z\"},\"120\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-08T03:48:23.504Z\"}}', 100, NULL, NULL, NULL, '2025-09-08 05:57:58', 'submitted', 0, '2025-09-08 11:48:51', '2025-09-07 08:28:01', '2025-09-08 11:48:51'),
(415, 36, '17', 'sess_b5489ad2221ebc62', '{\"121\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-10T04:20:01.032Z\"},\"122\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-10T04:19:50.325Z\"},\"123\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2025-09-10T04:19:30.997Z\"},\"124\":{\"answer\":[\"B\"],\"timeSpent\":4,\"answeredAt\":\"2025-09-10T04:19:22.109Z\"},\"125\":{\"answer\":[\"B\"],\"timeSpent\":2,\"answeredAt\":\"2025-09-10T04:19:40.675Z\"}}', 40, NULL, NULL, NULL, '2025-09-10 06:31:16', 'submitted', 0, '2025-09-10 12:20:06', '2025-09-08 05:49:55', '2025-09-10 12:20:06'),
(417, 36, '18', 'sess_ca9c5e7d7bcba2b7', NULL, NULL, NULL, NULL, NULL, '2025-09-23 05:44:41', NULL, 0, NULL, '2025-09-10 06:21:00', '2025-09-23 05:29:41'),
(418, 36, '19', 'sess_ce7ef0b7a087a826', '{\"131\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-19T01:09:45.751Z\"},\"132\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-19T01:09:55.753Z\"},\"133\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-09-19T01:10:05.755Z\"},\"134\":{\"answer\":[\"A\"],\"timeSpent\":7,\"answeredAt\":\"2025-09-19T01:10:13.246Z\"},\"135\":{\"answer\":[\"B\"],\"timeSpent\":8,\"answeredAt\":\"2025-09-19T01:10:24.251Z\"}}', 20, NULL, NULL, NULL, '2025-09-19 03:27:33', 'submitted', 0, '2025-09-19 09:10:28', '2025-09-19 03:09:33', '2025-09-19 09:10:28'),
(420, 36, '20', 'sess_fe95851e13d6c546', NULL, NULL, NULL, NULL, NULL, '2025-09-20 11:15:02', NULL, 0, NULL, '2025-09-20 11:05:02', '2025-09-20 11:05:02');

-- --------------------------------------------------------

--
-- Table structure for table `exam_student_progress`
--

CREATE TABLE `exam_student_progress` (
  `id` int(11) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `flow_id` int(11) NOT NULL,
  `current_level` int(11) NOT NULL DEFAULT 1,
  `status` enum('in_progress','failed','completed','blocked') NOT NULL DEFAULT 'in_progress',
  `last_attempt_at` datetime DEFAULT NULL,
  `next_eligible_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_student_progress`
--

INSERT INTO `exam_student_progress` (`id`, `student_id`, `flow_id`, `current_level`, `status`, `last_attempt_at`, `next_eligible_at`) VALUES
(1, 'S039694', 1, 1, 'blocked', '2025-08-31 06:09:00', '2025-09-07 05:30:05'),
(3, 'S756743', 1, 4, 'completed', '2025-08-31 07:33:49', NULL),
(8, 'S770479', 1, 1, 'blocked', '2025-08-31 07:27:30', '2025-09-07 05:30:05'),
(10, 'S318400', 1, 1, 'blocked', '2025-08-31 07:32:00', '2025-09-07 05:30:05'),
(12, 'S690781', 1, 4, 'completed', '2025-08-31 07:58:26', NULL),
(17, 'S312583', 1, 4, 'completed', '2025-08-31 08:34:36', NULL),
(22, 'S144478', 1, 1, 'blocked', '2025-08-31 06:26:57', '2025-09-07 05:30:05'),
(24, 'S582387', 1, 1, 'blocked', '2025-08-31 06:42:26', '2025-09-07 05:30:05'),
(26, 'S933286', 1, 1, 'blocked', '2025-08-31 06:24:01', '2025-09-07 05:30:05'),
(28, 'S621975', 1, 1, 'blocked', '2025-08-31 08:32:40', '2025-09-07 05:30:05'),
(30, 'S780771', 1, 4, 'completed', '2025-08-31 08:21:32', NULL),
(35, 'S185168', 1, 4, 'completed', '2025-08-31 07:51:18', NULL),
(40, 'S876474', 1, 4, 'completed', '2025-08-31 08:01:50', NULL),
(45, 'S028969', 1, 4, 'completed', '2025-08-31 07:46:58', NULL),
(50, 'S653690', 1, 2, 'blocked', '2025-08-31 06:56:50', '2025-09-07 05:30:05'),
(53, 'S452072', 1, 4, 'completed', '2025-08-31 09:09:53', NULL),
(58, 'S960292', 1, 4, 'completed', '2025-08-31 08:43:10', NULL),
(63, 'S500244', 1, 4, 'completed', '2025-08-31 09:18:33', NULL),
(68, 'S541737', 1, 4, 'completed', '2025-08-31 09:14:55', NULL),
(73, 'S400424', 1, 4, 'completed', '2025-08-31 09:09:42', NULL),
(78, 'S137367', 1, 1, 'blocked', '2025-08-31 06:05:46', '2025-09-07 05:30:05'),
(80, 'S351139', 1, 2, 'blocked', '2025-08-31 06:15:25', '2025-09-07 05:30:05'),
(83, 'S101009', 1, 4, 'completed', '2025-08-31 06:37:25', NULL),
(88, 'S456673', 1, 4, 'completed', '2025-08-31 08:59:15', NULL),
(93, 'S253276', 1, 4, 'completed', '2025-08-31 08:18:38', NULL),
(98, 'S600085', 1, 1, 'blocked', '2025-08-31 05:50:06', '2025-09-07 05:30:05'),
(100, 'S020966', 1, 4, 'completed', '2025-08-31 08:56:05', NULL),
(105, 'S115416', 1, 1, 'blocked', '2025-08-31 08:17:27', '2025-09-07 05:30:05'),
(107, 'S851004', 1, 4, 'completed', '2025-08-31 07:35:31', NULL),
(112, 'S477878', 1, 4, 'completed', '2025-08-31 07:06:36', NULL),
(117, 'S920054', 1, 1, 'blocked', '2025-08-31 08:01:26', '2025-09-07 05:30:05'),
(119, 'S789513', 1, 4, 'completed', '2025-08-31 07:20:39', NULL),
(124, 'S029502', 1, 3, 'blocked', '2025-08-31 07:04:33', '2025-09-07 05:30:05'),
(128, 'S217541', 1, 4, 'completed', '2025-08-31 07:54:57', NULL),
(133, 'S848585', 1, 1, 'blocked', '2025-08-31 07:47:59', '2025-09-07 05:30:05'),
(135, 'S369129', 1, 4, 'completed', '2025-08-31 07:33:34', NULL),
(140, 'S226690', 1, 1, 'blocked', '2025-08-31 08:04:51', '2025-09-07 05:30:05'),
(142, 'S790495', 1, 4, 'completed', '2025-08-31 07:09:46', NULL),
(147, 'S592748', 1, 4, 'completed', '2025-08-31 06:46:56', NULL),
(152, 'S276878', 1, 4, 'completed', '2025-08-31 06:55:38', NULL),
(157, 'S327114', 1, 4, 'completed', '2025-08-31 09:09:12', NULL),
(162, 'S727649', 1, 4, 'completed', '2025-08-31 06:48:28', NULL),
(167, 'S353981', 1, 4, 'completed', '2025-08-31 07:23:14', NULL),
(172, 'S918015', 1, 2, 'blocked', '2025-08-31 07:05:30', '2025-09-07 05:30:05'),
(175, 'S395332', 1, 2, 'blocked', '2025-08-31 06:08:45', '2025-09-07 05:30:05'),
(178, 'S471461', 1, 2, 'blocked', '2025-08-31 07:36:02', '2025-09-07 05:30:05'),
(181, 'S613694', 1, 1, 'blocked', '2025-08-31 08:41:13', '2025-09-07 05:30:05'),
(183, 'S420829', 1, 4, 'completed', '2025-08-31 07:54:46', NULL),
(188, 'S605510', 1, 4, 'completed', '2025-08-31 08:01:40', NULL),
(193, 'S547043', 1, 4, 'completed', '2025-08-31 08:01:33', NULL),
(198, 'S781832', 1, 4, 'completed', '2025-08-31 07:55:53', NULL),
(203, 'S316441', 1, 4, 'completed', '2025-08-31 07:06:26', NULL),
(208, 'S405857', 1, 1, 'blocked', '2025-08-31 08:25:36', '2025-09-07 05:30:14'),
(210, 'S065283', 1, 4, 'completed', '2025-08-31 08:45:40', NULL),
(215, 'S823154', 1, 4, 'completed', '2025-08-31 06:38:54', NULL),
(220, 'S427099', 1, 4, 'completed', '2025-08-31 06:41:47', NULL),
(225, 'S839690', 1, 4, 'completed', '2025-08-31 07:20:35', NULL),
(230, 'S764503', 1, 4, 'completed', '2025-08-31 08:02:05', NULL),
(235, 'S758383', 1, 4, 'completed', '2025-08-31 08:11:22', NULL),
(240, 'S621818', 1, 2, 'blocked', '2025-08-31 08:01:19', '2025-09-07 05:30:14'),
(243, 'S021550', 1, 4, 'completed', '2025-08-31 06:40:10', NULL),
(248, 'S133134', 1, 4, 'completed', '2025-08-31 07:36:46', NULL),
(253, 'S481192', 1, 2, 'blocked', '2025-08-31 07:18:30', '2025-09-07 05:30:14'),
(256, 'S800439', 1, 4, 'completed', '2025-08-31 07:50:30', NULL),
(261, 'S638601', 1, 1, 'blocked', '2025-08-31 08:22:47', '2025-09-07 05:30:14'),
(263, 'S350952', 1, 4, 'completed', '2025-08-31 07:46:31', NULL),
(268, 'S054769', 1, 4, 'completed', '2025-08-31 07:40:09', NULL),
(273, 'S383179', 1, 1, 'blocked', '2025-08-31 06:13:22', '2025-09-07 05:30:14'),
(275, 'S264637', 1, 4, 'completed', '2025-08-31 08:47:36', NULL),
(280, 'S304915', 1, 2, 'blocked', '2025-08-31 07:27:35', '2025-09-07 05:30:14'),
(283, 'S343342', 1, 4, 'completed', '2025-08-31 07:18:29', NULL),
(288, 'S815020', 1, 4, 'completed', '2025-08-31 07:38:43', NULL),
(293, 'S963786', 1, 4, 'completed', '2025-08-31 07:21:50', NULL),
(298, 'S282396', 1, 4, 'completed', '2025-08-31 08:26:37', NULL),
(303, 'S893893', 1, 1, 'blocked', '2025-08-31 07:53:28', '2025-09-07 05:30:14'),
(305, 'S693119', 1, 2, 'blocked', '2025-08-31 06:50:02', '2025-09-07 05:30:14'),
(308, 'S083147', 1, 1, 'blocked', '2025-08-31 08:09:34', '2025-09-07 05:30:14'),
(310, 'S558532', 1, 1, 'blocked', '2025-08-31 07:43:36', '2025-09-07 05:30:14'),
(312, 'S777295', 1, 2, 'blocked', '2025-08-31 08:46:14', '2025-09-07 05:30:14'),
(315, 'S851975', 1, 1, 'blocked', '2025-08-31 07:19:35', '2025-09-07 05:30:14'),
(317, 'S229837', 1, 4, 'completed', '2025-08-31 08:27:36', NULL),
(322, 'S315582', 1, 1, 'blocked', '2025-08-31 08:27:25', '2025-09-07 05:30:14'),
(324, 'S075525', 1, 4, 'completed', '2025-08-31 09:22:47', NULL),
(329, 'S765054', 1, 1, 'blocked', '2025-08-31 08:21:54', '2025-09-07 05:30:14'),
(331, 'S856591', 1, 4, 'completed', '2025-08-31 07:02:37', NULL),
(336, 'S201690', 1, 1, 'blocked', '2025-08-31 06:04:11', '2025-09-07 05:30:14'),
(338, 'S794559', 1, 4, 'completed', '2025-08-31 08:26:58', NULL),
(343, 'S702408', 1, 4, 'completed', '2025-08-31 07:25:55', NULL),
(348, 'S736008', 1, 4, 'completed', '2025-08-31 08:15:57', NULL),
(353, 'S755651', 1, 1, 'blocked', '2025-08-31 06:10:27', '2025-09-07 05:30:14'),
(355, 'S405714', 1, 1, 'blocked', '2025-08-31 06:10:04', '2025-09-07 05:30:14'),
(357, 'S353552', 1, 4, 'completed', '2025-08-31 07:30:55', NULL),
(362, 'S818464', 1, 4, 'completed', '2025-08-31 07:53:45', NULL),
(367, 'S111258', 1, 4, 'completed', '2025-08-31 08:34:52', NULL),
(372, 'S629197', 1, 4, 'completed', '2025-08-31 06:51:52', NULL),
(377, 'S216001', 1, 4, 'completed', '2025-08-31 08:44:55', NULL),
(382, 'S415428', 1, 4, 'completed', '2025-08-31 08:47:34', NULL),
(387, 'S391346', 1, 2, 'blocked', '2025-08-31 06:32:43', '2025-09-07 05:30:14'),
(390, 'S538009', 1, 4, 'completed', '2025-08-31 07:51:03', NULL),
(395, 'S225205', 1, 4, 'completed', '2025-08-31 09:26:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_student_responses`
--

CREATE TABLE `exam_student_responses` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_id` int(11) DEFAULT NULL,
  `response_text` text DEFAULT NULL,
  `points_earned` decimal(5,2) DEFAULT 0.00,
  `time_spent_seconds` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faculty_courses`
--

CREATE TABLE `faculty_courses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lectures`
--

CREATE TABLE `lectures` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `course_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_security`
--

CREATE TABLE `login_security` (
  `id` int(11) NOT NULL,
  `captcha_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `ip_whitelist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ip_whitelist`)),
  `ip_blacklist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ip_blacklist`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2023_05_27_000000_create_super_admins_table', 1),
(5, '2025_05_27_225711_add_role_to_users_table', 2),
(6, '2025_05_28_002106_add_last_login_to_users_table', 3),
(7, '2025_05_28_014219_add_otp_fields_to_users_table', 4),
(8, '2025_05_28_014354_skip_existing_super_admins_table', 4),
(9, '2025_05_28_231406_create_password_resets_table', 5),
(10, '20250816_fix_audit_logs_user_fk.sql', 6);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(255) NOT NULL,
  `target_type` varchar(100) DEFAULT NULL,
  `target_id` bigint(20) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_starred` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `action`, `target_type`, `target_id`, `message`, `is_read`, `is_starred`, `created_at`) VALUES
(9, 4, '', NULL, NULL, 'Last_name changed from \'100\' to \'1001\'', 0, 0, '2025-06-01 11:39:42'),
(10, 4, '', NULL, NULL, 'Last_name changed from \'101\' to \'1011\'', 0, 0, '2025-06-01 11:39:55'),
(11, 4, '', NULL, NULL, 'Deleted admin ID 17', 0, 0, '2025-06-01 11:48:20'),
(12, 4, '', NULL, NULL, 'Added admin \'admin1\' (ID 9)', 0, 0, '2025-06-01 11:48:52'),
(13, 4, '', NULL, NULL, 'Deactivated admin ID 19', 0, 0, '2025-06-01 11:54:09'),
(14, 4, '', NULL, NULL, 'Reactivated admin ID 19', 0, 0, '2025-06-01 11:56:55'),
(15, 4, '', NULL, NULL, 'Deactivated admin ID 19', 0, 0, '2025-06-01 15:06:51'),
(16, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'Test Bank\' to \'TestBank\'.', 0, 0, '2025-06-01 15:32:35'),
(17, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'TestBank\' to \'Test Bank\'.', 0, 0, '2025-06-01 16:32:03'),
(18, 4, '', NULL, NULL, 'Setting \'admin_login_secret\' updated from \'vitals123\' to \'vitality123\'.', 0, 0, '2025-06-01 16:33:28'),
(19, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'Test Bank\' to \'TestBank\'.', 0, 0, '2025-06-01 16:44:12'),
(20, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'TestBank\' to \'Test Bank\'.', 0, 0, '2025-06-01 16:58:37'),
(21, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'Test Bank\' to \'TestBank\'.', 0, 0, '2025-06-01 17:05:44'),
(22, 4, '', NULL, NULL, 'Setting \'default_locale\' updated from \'\' to \'en\'.', 0, 0, '2025-06-01 17:06:33'),
(23, 4, '', NULL, NULL, 'Setting \'timezone\' updated from \'\' to \'Africa/Abidjan\'.', 0, 0, '2025-06-01 17:06:33'),
(24, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'TestBank\' to \'Test Bank\'.', 0, 0, '2025-06-01 17:08:30'),
(25, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'Test Bank\' to \'CNAHS TestBank\'.', 0, 0, '2025-06-01 17:11:43'),
(26, 4, '', NULL, NULL, 'Setting \'navbar_brand\' updated from \'CNAHS TestBank\' to \'TestBank\'.', 0, 0, '2025-06-01 17:13:52'),
(27, 4, '', NULL, NULL, 'Setting \'admin_login_secret\' updated from \'vitality123\' to \'vitals123\'.', 0, 0, '2025-06-01 20:35:27'),
(28, 4, '', NULL, NULL, 'Reactivated admin ID 19', 0, 0, '2025-06-02 02:20:37'),
(29, 4, '', NULL, NULL, 'Reactivated admin ID 5', 0, 0, '2025-06-02 02:20:45'),
(30, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 0, 0, '2025-06-02 02:35:30'),
(33, 4, '', NULL, NULL, 'No changes made', 0, 0, '2025-06-02 05:29:59'),
(34, 4, '', NULL, NULL, 'Last_name changed from \'1001\' to \'100\'', 0, 0, '2025-06-02 05:30:16'),
(35, 4, '', NULL, NULL, 'Last_name changed from \'100\' to \'1001\'', 0, 0, '2025-06-02 05:35:25'),
(36, 4, '', NULL, NULL, 'First_name changed from \'anonymous\' to \'Admin\'; Last_name changed from \'1001\' to \'1\'', 0, 0, '2025-06-02 05:41:30'),
(37, 4, '', NULL, NULL, 'Locked admin ID 19', 0, 0, '2025-06-02 22:28:26'),
(38, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-02 22:39:31'),
(39, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-02 22:39:44'),
(40, 4, '', NULL, NULL, 'Locked admin ID 19', 0, 0, '2025-06-02 22:45:21'),
(41, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-02 22:46:03'),
(42, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 0, 0, '2025-06-02 22:53:04'),
(43, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 19', 0, 0, '2025-06-02 22:59:24'),
(44, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 19', 0, 0, '2025-06-02 22:59:38'),
(45, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 0, 0, '2025-06-03 12:49:04'),
(46, 4, '', NULL, NULL, 'Granted permissions [] to admin ID 19', 0, 0, '2025-06-03 14:34:22'),
(47, 4, '', NULL, NULL, 'Granted permissions [] to admin ID 5', 0, 0, '2025-06-03 14:34:29'),
(48, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 0', 0, 0, '2025-06-03 14:55:27'),
(49, 4, '', NULL, NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 0', 0, 0, '2025-06-03 14:56:07'),
(50, 4, '', NULL, NULL, 'Grant access for admin ID 5', 0, 0, '2025-06-03 15:28:01'),
(51, 4, '', NULL, NULL, 'Revoke access for admin ID 5', 0, 0, '2025-06-03 15:39:20'),
(52, 4, '', NULL, NULL, 'Grant access for admin ID 5', 0, 0, '2025-06-03 15:39:38'),
(53, 4, '', NULL, NULL, 'Revoke access for admin ID 5', 0, 0, '2025-06-03 15:47:34'),
(54, 4, '', NULL, NULL, 'Grant access for admin ID 5', 0, 0, '2025-06-03 15:47:49'),
(55, 4, '', NULL, NULL, 'Revoke access for admin ID 5', 0, 0, '2025-06-03 15:49:45'),
(56, 4, '', NULL, NULL, 'Grant access for admin ID 5', 0, 0, '2025-06-03 15:50:14'),
(57, 4, '', NULL, NULL, 'Revoke access for admin ID 5', 0, 0, '2025-06-03 16:00:46'),
(58, 4, '', NULL, NULL, 'Grant access for admin ID 5', 0, 0, '2025-06-03 16:00:55'),
(59, 4, '', NULL, NULL, 'Revoke access for admin ID 5', 0, 0, '2025-06-03 16:03:22'),
(60, 4, '', NULL, NULL, 'Last_name changed from \'1\' to \'12\'', 0, 0, '2025-06-03 16:03:46'),
(61, 4, '', NULL, NULL, 'Grant access for admin ID 5', 0, 0, '2025-06-03 16:09:25'),
(62, 4, '', NULL, NULL, 'Deactivated admin ID 19', 0, 0, '2025-06-04 04:46:26'),
(63, 4, '', NULL, NULL, 'Locked admin ID 19', 0, 0, '2025-06-04 04:46:34'),
(64, 4, '', NULL, NULL, 'Grant access for admin ID 19', 0, 0, '2025-06-04 04:46:44'),
(65, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-04 04:46:56'),
(66, 4, '', NULL, NULL, 'Revoke access for admin ID 19', 0, 0, '2025-06-04 04:52:42'),
(67, 4, '', NULL, NULL, 'Locked admin ID 19', 0, 0, '2025-06-04 04:52:47'),
(68, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-04 05:08:14'),
(69, 4, '', NULL, NULL, 'Locked admin ID 19', 0, 0, '2025-06-04 05:11:39'),
(70, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-04 05:16:00'),
(71, 4, '', NULL, NULL, 'Reactivated admin ID 19', 0, 0, '2025-06-04 05:22:16'),
(72, 4, '', NULL, NULL, 'Locked admin ID 19', 0, 0, '2025-06-04 05:26:03'),
(73, 4, '', NULL, NULL, 'Unlocked admin ID 19', 0, 0, '2025-06-04 05:59:28'),
(74, 4, '', NULL, NULL, 'Deactivated admin ID 19', 0, 0, '2025-06-04 06:03:28'),
(75, 4, '', NULL, NULL, 'Reactivated admin ID 19', 0, 0, '2025-06-04 06:03:48'),
(77, 5, '', NULL, NULL, 'New student registration submitted: 22-08364 — pending email verification/review', 0, 0, '2025-08-14 07:49:43'),
(78, 19, '', NULL, NULL, 'New student registration submitted: 22-08364 — pending email verification/review', 0, 0, '2025-08-14 07:49:43'),
(79, 5, '', NULL, NULL, 'New student registration (pre-approved): 22-08364 — pending first login + password change', 0, 0, '2025-08-14 08:43:27'),
(80, 19, '', NULL, NULL, 'New student registration (pre-approved): 22-08364 — pending first login + password change', 0, 0, '2025-08-14 08:43:27'),
(81, 5, '', NULL, NULL, 'New student registration submitted: 22-08365 — pending email verification/review', 0, 0, '2025-08-15 14:23:15'),
(82, 19, '', NULL, NULL, 'New student registration submitted: 22-08365 — pending email verification/review', 0, 0, '2025-08-15 14:23:15');

-- --------------------------------------------------------

--
-- Table structure for table `password_otps`
--

CREATE TABLE `password_otps` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp` varchar(6) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `otp` varchar(6) DEFAULT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `otp`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'mechtitan23@gmail.com', '11b821e1b501bc73240f2f79982921e1f5c5becc3534e94c4d6a4ad7d4ae2e28', NULL, '2025-05-30 00:24:01', '2025-05-30 00:24:01', NULL),
(2, 'mechtitan23@gmail.com', '16d0d393193666e763c045ad000391634138f49fec8c343c0657686517a07864', NULL, '2025-05-30 00:24:08', '2025-05-30 00:24:08', NULL),
(3, 'mechtitan23@gmail.com', '81b349ac2eb6052b3e7cbb5a9bbb30b6119219df2946c7fc1c98c443f650818a', NULL, '2025-05-31 10:18:00', '2025-05-31 10:18:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pending_verifications`
--

CREATE TABLE `pending_verifications` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `id_number` varchar(20) NOT NULL,
  `verification_token` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pending_verifications`
--

INSERT INTO `pending_verifications` (`id`, `user_id`, `id_number`, `verification_token`, `status`, `created_at`, `updated_at`) VALUES
(6, 29, '22-09876', '2508bdc7b98de6158b1ce7e18d58c20dadc9ea4c23d67a637810d2946a8a58b3', 'pending', '2025-06-18 00:05:43', '2025-06-18 00:05:43');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permission_requests`
--

CREATE TABLE `permission_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','denied') NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `comment` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `practice_answers`
--

CREATE TABLE `practice_answers` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_id` int(10) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `item_type` enum('mc','tf','sa') NOT NULL,
  `user_answer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`user_answer`)),
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `time_ms` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `practice_sessions`
--

CREATE TABLE `practice_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `set_id` int(10) UNSIGNED NOT NULL,
  `mode` enum('flashcards','learn','test') NOT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `practice_sessions`
--

INSERT INTO `practice_sessions` (`id`, `user_id`, `set_id`, `mode`, `settings`, `started_at`, `completed_at`) VALUES
(12, 36, 8, 'flashcards', NULL, '2025-09-21 01:49:04', NULL),
(13, 36, 8, 'flashcards', NULL, '2025-09-21 01:50:12', NULL),
(14, 36, 9, 'flashcards', NULL, '2025-09-21 01:50:27', NULL),
(15, 36, 9, 'flashcards', NULL, '2025-09-21 01:55:18', NULL),
(16, 36, 9, 'flashcards', NULL, '2025-09-21 01:56:20', NULL),
(17, 36, 9, 'flashcards', NULL, '2025-09-21 11:33:05', NULL),
(18, 36, 8, 'flashcards', NULL, '2025-09-21 11:35:44', NULL),
(19, 36, 9, 'flashcards', NULL, '2025-09-21 23:00:26', NULL),
(20, 36, 10, 'flashcards', '{\"type\":\"mc\",\"count\":10,\"shuffle\":true}', '2025-09-25 12:19:45', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `practice_sets`
--

CREATE TABLE `practice_sets` (
  `id` int(10) UNSIGNED NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tags`)),
  `visibility` enum('private') NOT NULL DEFAULT 'private',
  `quiz_mode` enum('flashcards','mcq','true_false','short_answer','mixed') NOT NULL DEFAULT 'flashcards',
  `quiz_settings` text DEFAULT NULL,
  `time_limit` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Total time limit in seconds, 0 = no limit',
  `time_per_question` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Time per question in seconds, 0 = no limit',
  `shuffle_questions` tinyint(1) NOT NULL DEFAULT 0,
  `shuffle_choices` tinyint(1) NOT NULL DEFAULT 0,
  `back_tracking` tinyint(1) NOT NULL DEFAULT 1,
  `instant_check` tinyint(1) NOT NULL DEFAULT 0,
  `focus_mode` tinyint(1) NOT NULL DEFAULT 0,
  `show_hints` tinyint(1) NOT NULL DEFAULT 1,
  `case_sensitive` tinyint(1) NOT NULL DEFAULT 0,
  `auto_advance` tinyint(1) NOT NULL DEFAULT 0,
  `show_timer` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_studied_at` timestamp NULL DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `practice_sets`
--

INSERT INTO `practice_sets` (`id`, `owner_id`, `title`, `description`, `tags`, `visibility`, `quiz_mode`, `quiz_settings`, `time_limit`, `time_per_question`, `shuffle_questions`, `shuffle_choices`, `back_tracking`, `instant_check`, `focus_mode`, `show_hints`, `case_sensitive`, `auto_advance`, `show_timer`, `created_at`, `updated_at`, `last_studied_at`, `category`) VALUES
(7, 36, 'nursing', NULL, NULL, 'private', 'flashcards', NULL, 0, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, '2025-09-20 06:20:09', NULL, '2025-09-21 00:11:05', NULL),
(8, 36, 'Math', NULL, NULL, 'private', 'flashcards', NULL, 0, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, '2025-09-20 23:58:19', NULL, '2025-09-21 11:34:51', NULL),
(9, 36, 'English', NULL, '[]', 'private', 'flashcards', NULL, 0, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, '2025-09-21 00:10:55', '2025-09-27 03:40:18', '2025-09-21 17:14:06', NULL),
(10, 36, 'Math 2', NULL, NULL, 'private', 'true_false', NULL, 0, 0, 1, 1, 1, 1, 0, 0, 0, 0, 0, '2025-09-21 00:54:49', NULL, '2025-09-21 17:12:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `practice_terms`
--

CREATE TABLE `practice_terms` (
  `id` int(10) UNSIGNED NOT NULL,
  `set_id` int(10) UNSIGNED NOT NULL,
  `term` varchar(1000) NOT NULL,
  `definition` text NOT NULL,
  `image_url` varchar(1024) DEFAULT NULL,
  `extra` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `practice_terms`
--

INSERT INTO `practice_terms` (`id`, `set_id`, `term`, `definition`, `image_url`, `extra`, `created_at`, `updated_at`) VALUES
(6, 7, '1 plus 1 is 2', 'True', NULL, NULL, '2025-09-20 06:20:09', NULL),
(7, 8, '3x3 is 9', 'True', NULL, NULL, '2025-09-20 23:58:19', NULL),
(8, 8, '2x5 is 11', 'False', NULL, NULL, '2025-09-20 23:58:19', NULL),
(11, 10, '1+1 is 3', 'False', NULL, NULL, '2025-09-21 03:25:23', NULL),
(12, 10, '2x2 is 4', 'True', NULL, NULL, '2025-09-21 03:25:23', NULL),
(13, 10, '1 + 100 = 100', 'False', NULL, NULL, '2025-09-21 03:25:23', NULL),
(16, 9, 'what is the english word of \"upuan\"', 'the english of \"upuan\" is \"chair\"', NULL, NULL, '2025-09-27 03:40:18', NULL),
(17, 9, 'what is the english of \"ako\"', 'the english of \"ako\" is \"me\"', NULL, NULL, '2025-09-27 03:40:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pre_approved_ids`
--

CREATE TABLE `pre_approved_ids` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_number` varchar(20) NOT NULL COMMENT 'Student ID (22-08364) or Faculty ID (F-23-101)',
  `email` varchar(100) DEFAULT NULL COMMENT 'Optional: Pre-approved email',
  `type` enum('student','faculty') NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `status` enum('pending','used') NOT NULL DEFAULT 'pending',
  `user_id` bigint(10) UNSIGNED DEFAULT NULL COMMENT 'Links to users.id after registration',
  `created_by` bigint(10) UNSIGNED DEFAULT NULL COMMENT 'Admin who added this ID',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pre_approved_ids`
--

INSERT INTO `pre_approved_ids` (`id`, `id_number`, `email`, `type`, `first_name`, `middle_name`, `last_name`, `status`, `user_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '22-10001', 'student1@example.com', 'student', NULL, NULL, NULL, 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(2, '22-10002', 'student2@example.com', 'student', NULL, NULL, NULL, 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(4, 'F-20002', 'faculty2@example.com', 'faculty', NULL, NULL, NULL, 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(5, 'F-10-10001', NULL, 'faculty', NULL, NULL, NULL, 'pending', NULL, 5, '2025-06-11 04:05:29', '2025-06-11 04:05:29'),
(8, '22-08364', NULL, 'student', 'Mark Joseph', 'Manalo', 'Martinez', 'used', NULL, 5, '2025-08-14 08:42:35', '2025-08-14 08:43:23');

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('pdf','video') NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint(20) UNSIGNED NOT NULL,
  `duration_seconds` int(10) UNSIGNED DEFAULT NULL,
  `allow_download` tinyint(1) NOT NULL DEFAULT 0,
  `thumbnail_path` varchar(500) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `category_id`, `title`, `description`, `type`, `file_path`, `mime_type`, `size_bytes`, `duration_seconds`, `allow_download`, `thumbnail_path`, `published`, `uploaded_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(4, 8, 'Sample Dev Video', 'Dev seed video for streaming test', 'video', 'test-video.mp4', 'video/mp4', 1128375, NULL, 0, NULL, 1, 36, '2025-08-20 07:05:48', '2025-09-07 22:49:20', NULL),
(5, 8, 'Sample Dev PDF', 'Dev seed PDF for inline/download test', 'pdf', 'test.pdf', 'application/pdf', 113329, NULL, 0, NULL, 1, 36, '2025-08-20 08:27:17', '2025-09-07 22:49:29', NULL),
(6, 9, 'My New Video', 'Optional description', 'video', 'testVideo1.mp4', 'video/mp4', 11758196, NULL, 0, NULL, 1, 36, '2025-08-21 00:41:04', '2025-08-21 00:41:04', NULL),
(7, 1, 'Sample BBB MP4', NULL, 'video', 'sample-bbb.mp4', 'video/mp4', 0, NULL, 1, NULL, 1, 36, '2025-08-21 03:29:58', '2025-09-07 22:49:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `resource_access_logs`
--

CREATE TABLE `resource_access_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` enum('view','download','stream') NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_access_logs`
--

INSERT INTO `resource_access_logs` (`id`, `resource_id`, `user_id`, `action`, `ip`, `user_agent`, `created_at`) VALUES
(4, 4, 1001, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:00:28'),
(5, 4, 1001, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:00:29'),
(6, 4, 1001, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:04:39'),
(7, 4, 1001, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:04:39'),
(8, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:30:12'),
(9, 5, 1001, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:30:41'),
(10, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:31:15'),
(11, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:32:08'),
(12, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:32:35'),
(13, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:33:18'),
(14, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:33:19'),
(15, 4, 1001, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:33:21'),
(16, 4, 1001, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:33:21'),
(17, 5, 1001, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 08:33:23'),
(18, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:25:45'),
(19, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:25:45'),
(20, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:25:50'),
(21, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:25:50'),
(22, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:25:56'),
(23, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:25:56'),
(24, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:33:23'),
(25, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:33:24'),
(26, 5, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:33:32'),
(27, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:35:53'),
(28, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:35:53'),
(29, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:40:19'),
(30, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:40:19'),
(31, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:40:27'),
(32, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:40:27'),
(33, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:41:49'),
(34, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:41:49'),
(35, 5, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:41:52'),
(36, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:42:00'),
(37, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:42:00'),
(38, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:42:16'),
(39, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 13:42:17'),
(40, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 19:03:10'),
(41, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 19:03:10'),
(42, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 19:24:38'),
(43, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-20 19:24:38'),
(44, 4, 36, 'stream', '::1', 'StreamSmokeTest/1.0', '2025-08-20 23:26:32'),
(45, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 00:19:19'),
(46, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 00:19:19'),
(47, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 00:41:31'),
(48, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 00:41:35'),
(49, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 00:45:44'),
(50, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 00:46:29'),
(51, 6, 36, 'stream', '::1', 'StreamSmokeTest/1.0', '2025-08-21 00:47:11'),
(52, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:17:57'),
(53, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:21:36'),
(54, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:21:36'),
(55, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:34:33'),
(56, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:39:31'),
(57, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:41:53'),
(58, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:43:04'),
(59, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:43:09'),
(60, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:55:37'),
(61, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 01:55:52'),
(62, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 02:21:51'),
(63, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:23:13'),
(64, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:31:03'),
(65, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:31:14'),
(66, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:31:43'),
(67, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:38:55'),
(68, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:39:10'),
(69, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:39:14'),
(70, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:39:18'),
(71, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:39:20'),
(72, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-08-21 03:39:30'),
(73, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:20'),
(74, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:35'),
(75, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:36'),
(76, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:37'),
(77, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:38'),
(78, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:40'),
(79, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:42'),
(80, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:42'),
(81, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:43'),
(82, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:44'),
(83, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:44'),
(84, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:48'),
(85, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:48'),
(86, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:51'),
(87, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:40:53'),
(88, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:52:32'),
(89, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:53:11'),
(90, 6, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:54:38'),
(91, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:56:19'),
(92, 6, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:56:21'),
(93, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 03:57:50'),
(94, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:05:28'),
(95, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:22:30'),
(96, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:22:40'),
(97, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:22:41'),
(98, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:22:44'),
(99, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:22:45'),
(100, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:22:45'),
(101, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:36:06'),
(102, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:36:37'),
(103, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 04:37:01'),
(104, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 05:54:48'),
(105, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 05:57:41'),
(106, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 06:07:17'),
(107, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 06:20:31'),
(108, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 06:52:49'),
(109, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 10:13:46'),
(110, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 10:15:29'),
(111, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 10:23:06'),
(112, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 10:51:52'),
(113, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:11:30'),
(114, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:29:49'),
(115, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:33:52'),
(116, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:36:24'),
(117, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:42:35'),
(118, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:42:36'),
(119, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:53:23'),
(120, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:53:23'),
(121, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:11:20'),
(122, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:11:21'),
(123, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:11:25'),
(124, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:11:25'),
(125, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:30:16'),
(126, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:30:17'),
(127, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:30:31'),
(128, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:30:35'),
(129, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:30:35'),
(130, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:46:58'),
(131, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:46:58'),
(132, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:01:59'),
(133, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:02:00'),
(134, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:19:38'),
(135, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:19:38'),
(136, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 14:21:01'),
(137, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 14:21:01'),
(138, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:41:04'),
(139, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:42:21'),
(140, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:42:22'),
(141, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 15:04:19'),
(142, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 15:04:19'),
(143, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 15:44:27'),
(144, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 15:44:27'),
(145, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 16:08:14'),
(146, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 16:08:15'),
(147, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 16:46:13'),
(148, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 16:46:13'),
(149, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 16:46:18'),
(150, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 16:46:19'),
(151, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 16:51:45'),
(152, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 16:51:45'),
(153, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:01:47'),
(154, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:01:47'),
(155, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:36:11'),
(156, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:36:11'),
(157, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:46:54'),
(158, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:46:55'),
(159, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:47:10'),
(160, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:47:10'),
(161, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:47:10'),
(162, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:57:08'),
(163, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:57:09'),
(164, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:57:13'),
(165, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:57:14'),
(166, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:57:15'),
(167, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:57:15'),
(168, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 17:59:31'),
(169, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:28:43'),
(170, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:28:43'),
(171, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:28:45'),
(172, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:28:45'),
(173, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:28:45'),
(174, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:28:46'),
(175, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:29:57'),
(176, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:35:30'),
(177, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:35:31'),
(178, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:50:22'),
(179, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:50:23'),
(180, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:53:13'),
(181, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:53:13'),
(182, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:53:13'),
(183, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 18:53:14'),
(184, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:27:23'),
(185, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:27:24'),
(186, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:27:25'),
(187, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:27:26'),
(188, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:27:27'),
(189, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:27:27'),
(190, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 19:35:12'),
(191, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 00:31:16'),
(192, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 00:31:16'),
(193, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 00:31:21'),
(194, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 00:43:52'),
(195, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 01:42:51'),
(196, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 01:43:43'),
(197, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 01:44:44'),
(198, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 01:56:49'),
(199, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 02:21:36'),
(200, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 02:29:27'),
(201, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 04:52:54'),
(202, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 04:59:04'),
(203, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 05:02:57'),
(204, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 05:07:18'),
(205, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 05:14:24'),
(206, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 05:24:31'),
(207, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 05:33:46'),
(208, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 05:40:52'),
(209, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 09:30:38'),
(210, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 09:30:54'),
(211, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 09:42:05'),
(212, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 09:45:48'),
(213, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 09:50:19'),
(214, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 09:50:25'),
(215, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 09:50:55'),
(216, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 10:14:05'),
(217, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 10:14:23'),
(218, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 10:14:39'),
(219, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:17:25'),
(220, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:19:37'),
(221, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:19:43'),
(222, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:19:50'),
(223, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:30:09'),
(224, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:30:12'),
(225, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:30:15'),
(226, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:30:45'),
(227, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 11:45:02'),
(228, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 12:15:08'),
(229, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 12:15:15'),
(230, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 12:31:41'),
(231, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 12:43:47'),
(232, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 14:19:27'),
(233, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 14:19:33'),
(234, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 15:26:46'),
(235, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 16:17:58'),
(236, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-22 16:19:55'),
(237, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 18:07:12'),
(238, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 18:07:12'),
(239, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 18:08:00'),
(240, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 18:08:08'),
(241, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 18:08:08'),
(242, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:15:14'),
(243, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:15:14'),
(244, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:15:34'),
(245, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:15:35'),
(246, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-23 02:15:53'),
(247, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-23 02:15:53'),
(248, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:25:38'),
(249, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:25:39'),
(250, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:26:00'),
(251, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 02:26:00'),
(252, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:28:06'),
(253, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:28:06'),
(254, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:44:16'),
(255, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:44:17'),
(256, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:44:18'),
(257, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:58:16'),
(258, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:58:17'),
(259, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 02:59:11'),
(260, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:30:46'),
(261, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:30:47'),
(262, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:30:51'),
(263, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:43:36'),
(264, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:43:37'),
(265, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:51:57'),
(266, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 03:51:58'),
(267, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 04:05:33'),
(268, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 04:05:34'),
(269, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 04:05:43'),
(270, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 04:05:44'),
(271, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 08:40:10'),
(272, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 08:40:11'),
(273, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 08:50:56'),
(274, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:16:38'),
(275, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:20:33'),
(276, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:20:33'),
(277, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:18'),
(278, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:25'),
(279, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:25'),
(280, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:25'),
(281, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:29'),
(282, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:29'),
(283, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:29'),
(284, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:23:36'),
(285, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:03'),
(286, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:04'),
(287, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:04'),
(288, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:44'),
(289, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:47'),
(290, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:47'),
(291, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:47'),
(292, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:24:50'),
(293, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:25:04'),
(294, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:25:04'),
(295, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:27:14'),
(296, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:27:15'),
(297, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:27:15');
INSERT INTO `resource_access_logs` (`id`, `resource_id`, `user_id`, `action`, `ip`, `user_agent`, `created_at`) VALUES
(298, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:20'),
(299, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:21'),
(300, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:21'),
(301, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:23'),
(302, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:26'),
(303, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:26'),
(304, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:32:26'),
(305, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:36:39'),
(306, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:36:45'),
(307, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:36:45'),
(308, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 09:36:45'),
(309, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 10:48:38'),
(310, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 10:48:39'),
(311, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 10:48:40'),
(312, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 10:49:53'),
(313, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 10:49:53'),
(314, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 10:49:53'),
(315, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 11:08:03'),
(316, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 11:08:03'),
(317, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 11:08:03'),
(318, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:28:43'),
(319, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:28:44'),
(320, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:28:44'),
(321, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:47:16'),
(322, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:47:17'),
(323, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:47:17'),
(324, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:49:35'),
(325, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:49:36'),
(326, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:49:36'),
(327, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 11:51:56'),
(328, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:00:05'),
(329, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:00:06'),
(330, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:00:06'),
(331, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:00:06'),
(332, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:13:27'),
(333, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:13:27'),
(334, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:13:27'),
(335, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:40:53'),
(336, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:40:54'),
(337, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:40:54'),
(338, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:48:30'),
(339, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:48:32'),
(340, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:48:32'),
(341, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:52:33'),
(342, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:52:35'),
(343, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 12:52:35'),
(344, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 13:18:46'),
(345, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 13:18:47'),
(346, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 13:18:47'),
(347, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 13:18:50'),
(348, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 13:18:50'),
(349, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 13:18:50'),
(350, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 15:16:19'),
(351, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 15:16:20'),
(352, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-23 15:16:20'),
(353, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 11:56:45'),
(354, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 11:56:45'),
(355, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 11:56:45'),
(356, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:16:52'),
(357, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:16:53'),
(358, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:16:53'),
(359, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:22:12'),
(360, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:22:13'),
(361, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:22:13'),
(362, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:23:51'),
(363, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:23:51'),
(364, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:23:51'),
(365, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:31:52'),
(366, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:53:25'),
(367, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:53:26'),
(368, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:53:26'),
(369, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:53:26'),
(370, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 12:53:26'),
(371, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:33:32'),
(372, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:33:33'),
(373, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:33:33'),
(374, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:40:16'),
(375, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:40:16'),
(376, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:40:17'),
(377, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:51:27'),
(378, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:51:28'),
(379, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:51:28'),
(380, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:59:38'),
(381, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:59:38'),
(382, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 13:59:38'),
(383, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:09:08'),
(384, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:09:09'),
(385, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:09:09'),
(386, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:11:00'),
(387, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:11:01'),
(388, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:11:01'),
(389, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:11:20'),
(390, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:11:20'),
(391, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:11:20'),
(392, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:12:09'),
(393, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:12:09'),
(394, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:12:09'),
(395, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:15:39'),
(396, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:15:39'),
(397, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-24 14:15:39'),
(398, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:20:58'),
(399, 7, 36, '', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:20:58'),
(400, 7, 36, '', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:20:58'),
(401, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:39:49'),
(402, 7, 36, '', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:39:50'),
(403, 7, 36, '', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:39:50'),
(404, 7, 36, 'view', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:40:02'),
(405, 7, 36, '', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:40:02'),
(406, 7, 36, '', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-24 14:40:02'),
(407, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 04:39:23'),
(408, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 04:39:24'),
(409, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 04:39:24'),
(410, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:47:58'),
(411, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:47:58'),
(412, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:47:58'),
(413, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 13:10:55'),
(414, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 13:10:56'),
(415, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 13:10:56'),
(416, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 14:37:52'),
(417, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 14:37:54'),
(418, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 14:37:54'),
(419, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:52:56'),
(420, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:52:57'),
(421, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:52:57'),
(422, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 23:58:52'),
(423, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 23:58:53'),
(424, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 23:58:53'),
(425, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:23:58'),
(426, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:23:59'),
(427, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:23:59'),
(428, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:51:12'),
(429, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:51:12'),
(430, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:51:12'),
(431, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:25:17'),
(432, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:25:18'),
(433, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:25:18'),
(434, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 03:24:18'),
(435, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 03:24:19'),
(436, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 03:24:19'),
(437, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:25:47'),
(438, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:25:48'),
(439, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:25:48'),
(440, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:26:24'),
(441, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:26:24'),
(442, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:26:37'),
(443, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:26:38'),
(444, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 11:26:38'),
(445, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:17:13'),
(446, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:17:14'),
(447, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:17:14'),
(448, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:17:33'),
(449, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:17:34'),
(450, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:17:34'),
(451, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:18:01'),
(452, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:18:02'),
(453, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:18:02'),
(454, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:30:54'),
(455, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:30:54'),
(456, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:30:55'),
(457, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:39:22'),
(458, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:39:23'),
(459, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:39:23'),
(460, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:39:29'),
(461, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:48:02'),
(462, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:48:03'),
(463, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:48:03'),
(464, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:48:07'),
(465, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 12:48:11'),
(466, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:29:47'),
(467, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:29:47'),
(468, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:29:47'),
(469, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:39:45'),
(470, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:39:46'),
(471, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:39:46'),
(472, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:39:50'),
(473, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 13:39:53'),
(474, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:10:53'),
(475, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:10:54'),
(476, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:10:54'),
(477, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:10:58'),
(478, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:11:39'),
(479, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:11:40'),
(480, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:11:40'),
(481, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:11:58'),
(482, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:25:14'),
(483, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:25:15'),
(484, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:25:15'),
(485, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:35:08'),
(486, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:35:09'),
(487, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:35:09'),
(488, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:36:00'),
(489, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:36:00'),
(490, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 14:36:00'),
(491, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:34:49'),
(492, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:34:50'),
(493, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:34:50'),
(494, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:35:04'),
(495, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:35:04'),
(496, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:35:04'),
(497, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:56:24'),
(498, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:56:25'),
(499, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 15:56:25'),
(500, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:03:50'),
(501, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:03:51'),
(502, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:03:51'),
(503, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:25:43'),
(504, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:25:44'),
(505, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:25:44'),
(506, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:38:22'),
(507, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:38:23'),
(508, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:38:23'),
(509, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:38:58'),
(510, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:38:59'),
(511, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 16:38:59'),
(512, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:05:39'),
(513, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:05:39'),
(514, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:05:39'),
(515, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:06:00'),
(516, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:06:00'),
(517, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:06:01'),
(518, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:22:28'),
(519, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:22:28'),
(520, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:22:28'),
(521, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:41:27'),
(522, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:41:28'),
(523, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:41:28'),
(524, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:54:15'),
(525, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:54:15'),
(526, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 17:54:15'),
(527, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 18:23:59'),
(528, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 18:24:00'),
(529, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 18:24:00'),
(530, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:34:35'),
(531, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:34:37'),
(532, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:34:37'),
(533, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:45'),
(534, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:46'),
(535, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:46'),
(536, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:56'),
(537, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:57'),
(538, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:57'),
(539, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:58:09'),
(540, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:58:10'),
(541, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:58:10'),
(542, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:58:27'),
(543, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:58:28'),
(544, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:58:28'),
(545, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:13:19'),
(546, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:13:20'),
(547, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:13:20'),
(548, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:43:11'),
(549, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:43:12'),
(550, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:43:12'),
(551, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:43:46'),
(552, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:43:46'),
(553, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:43:46'),
(554, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:44:08'),
(555, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:44:08'),
(556, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:44:08'),
(557, 7, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 01:44:16'),
(558, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:00:13'),
(559, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:00:13'),
(560, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:00:14'),
(561, 4, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:34:33'),
(562, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:34:33'),
(563, 4, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:34:33'),
(564, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:34:47'),
(565, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:34:48'),
(566, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:34:48'),
(567, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:51:40'),
(568, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:51:40'),
(569, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:51:40'),
(570, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:59:12'),
(571, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:59:12'),
(572, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 02:59:12'),
(573, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:00:48'),
(574, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:01:01'),
(575, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:01:01'),
(576, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:01:01'),
(577, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:09:38'),
(578, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:09:38'),
(579, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:09:38'),
(580, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:14:36');
INSERT INTO `resource_access_logs` (`id`, `resource_id`, `user_id`, `action`, `ip`, `user_agent`, `created_at`) VALUES
(581, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:14:37'),
(582, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 03:14:37'),
(583, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 07:20:09'),
(584, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 07:20:10'),
(585, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 07:20:10'),
(586, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:29:58'),
(587, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:29:59'),
(588, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:29:59'),
(589, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:39:17'),
(590, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:39:18'),
(591, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:39:18'),
(592, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:39:40'),
(593, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:54:54'),
(594, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:54:55'),
(595, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 00:54:56'),
(596, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:12:58'),
(597, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:12:59'),
(598, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:12:59'),
(599, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:19:49'),
(600, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:19:49'),
(601, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:19:49'),
(602, 7, 36, 'stream', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 01:20:00'),
(603, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 02:52:07'),
(604, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 02:52:07'),
(605, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 02:52:07'),
(606, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:41:28'),
(607, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:41:28'),
(608, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:41:29'),
(609, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:54:31'),
(610, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:54:31'),
(611, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:54:32'),
(612, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:59:39'),
(613, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 03:59:40'),
(614, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:36'),
(615, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:36'),
(616, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:37'),
(617, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:39'),
(618, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:39'),
(619, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:43'),
(620, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:43'),
(621, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:43'),
(622, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:55'),
(623, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-01 04:01:56'),
(624, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:09:32'),
(625, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:09:33'),
(626, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:09:33'),
(627, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:10:23'),
(628, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:10:24'),
(629, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:10:24'),
(630, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:13:30'),
(631, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:13:31'),
(632, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:13:31'),
(633, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:13:55'),
(634, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:13:56'),
(635, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:13:56'),
(636, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:26:55'),
(637, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:26:56'),
(638, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:26:56'),
(639, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:27:12'),
(640, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:36:24'),
(641, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:36:25'),
(642, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:36:25'),
(643, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:37:05'),
(644, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:37:06'),
(645, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:37:06'),
(646, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:37:10'),
(647, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:37:11'),
(648, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:37:11'),
(649, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:42:10'),
(650, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:42:11'),
(651, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:42:11'),
(652, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:50:06'),
(653, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:50:07'),
(654, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:50:07'),
(655, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:53:55'),
(656, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:53:55'),
(657, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:53:56'),
(658, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:59:09'),
(659, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:59:09'),
(660, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:59:09'),
(661, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:08:45'),
(662, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:08:46'),
(663, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:08:46'),
(664, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:16:51'),
(665, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:16:52'),
(666, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:16:52'),
(667, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:17:24'),
(668, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:17:24'),
(669, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:17:25'),
(670, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:22:29'),
(671, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:22:30'),
(672, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:22:30'),
(673, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:22:44'),
(674, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:22:44'),
(675, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:22:45'),
(676, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:26:48'),
(677, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:26:49'),
(678, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:26:49'),
(679, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:27:18'),
(680, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:27:19'),
(681, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:27:19'),
(682, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:11'),
(683, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:12'),
(684, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:12'),
(685, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:25'),
(686, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:26'),
(687, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:26'),
(688, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:33'),
(689, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:33'),
(690, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:33'),
(691, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:42'),
(692, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:42'),
(693, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:42'),
(694, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:47'),
(695, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:47'),
(696, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:47'),
(697, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:56'),
(698, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:56'),
(699, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:36:56'),
(700, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:37:29'),
(701, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:37:30'),
(702, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:37:30'),
(703, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:40:23'),
(704, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:40:23'),
(705, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 00:40:23'),
(706, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 03:50:56'),
(707, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 03:50:56'),
(708, 5, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 03:51:08'),
(709, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 03:51:30'),
(710, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 03:51:31'),
(711, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 03:51:31'),
(712, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 05:13:57'),
(713, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 05:13:57'),
(714, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:10:04'),
(715, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:10:05'),
(716, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:10:05'),
(717, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:04'),
(718, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:04'),
(719, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:04'),
(720, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:13'),
(721, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:13'),
(722, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:24'),
(723, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:32'),
(724, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:33'),
(725, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 04:17:33'),
(726, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:50:40'),
(727, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:50:40'),
(728, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:03:46'),
(729, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:03:46'),
(730, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:10:44'),
(731, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:10:44'),
(732, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:14:31'),
(733, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:14:31'),
(734, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:18:25'),
(735, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:18:25'),
(736, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:38:09'),
(737, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:38:09'),
(738, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:40:08'),
(739, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:40:08'),
(740, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:57:43'),
(741, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 13:57:44'),
(742, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:17:23'),
(743, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:17:23'),
(744, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:24:17'),
(745, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:24:17'),
(746, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:29:49'),
(747, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:29:49'),
(748, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:30:37'),
(749, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:30:38'),
(750, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:30:38'),
(751, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:37:44'),
(752, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:37:44'),
(753, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:37:44'),
(754, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:43:39'),
(755, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:43:40'),
(756, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:43:40'),
(757, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:49:09'),
(758, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:49:10'),
(759, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 23:49:10'),
(760, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:02:29'),
(761, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:02:29'),
(762, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:02:29'),
(763, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:02:38'),
(764, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:02:38'),
(765, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:02:39'),
(766, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:03:39'),
(767, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:03:39'),
(768, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:03:40'),
(769, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:25:14'),
(770, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:25:15'),
(771, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:25:15'),
(772, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:25:31'),
(773, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:25:31'),
(774, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:25:32'),
(775, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:47:15'),
(776, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:47:16'),
(777, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:47:16'),
(778, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:56:29'),
(779, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:56:30'),
(780, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 00:56:30'),
(781, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 01:00:16'),
(782, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 01:00:16'),
(783, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 01:00:16'),
(784, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 01:15:17'),
(785, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 01:15:17'),
(786, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 01:15:17'),
(787, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 02:16:04'),
(788, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 02:16:05'),
(789, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 02:16:05'),
(790, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:43:02'),
(791, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:43:03'),
(792, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:43:03'),
(793, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:47:40'),
(794, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:47:40'),
(795, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:47:40'),
(796, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:52:02'),
(797, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:52:03'),
(798, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:52:03'),
(799, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:55:08'),
(800, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:55:09'),
(801, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:55:09'),
(802, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:58:04'),
(803, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:58:05'),
(804, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 04:58:05'),
(805, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:02:04'),
(806, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:02:05'),
(807, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:02:05'),
(808, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:03:21'),
(809, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:03:22'),
(810, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:03:22'),
(811, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:07:34'),
(812, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:07:34'),
(813, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:07:34'),
(814, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:16:42'),
(815, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:16:43'),
(816, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:16:43'),
(817, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:28:01'),
(818, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:28:02'),
(819, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:28:02'),
(820, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:48:03'),
(821, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:48:03'),
(822, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 05:48:03'),
(823, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:21:09'),
(824, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:21:09'),
(825, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:21:10'),
(826, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:25:28'),
(827, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:25:28'),
(828, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:25:29'),
(829, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:29:00'),
(830, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:29:00'),
(831, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:29:01'),
(832, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:29:21'),
(833, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:29:21'),
(834, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:29:22'),
(835, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:31:55'),
(836, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:31:56'),
(837, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:31:56'),
(838, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:39:24'),
(839, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:39:25'),
(840, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:39:25'),
(841, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:42:46'),
(842, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:42:47'),
(843, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:42:47'),
(844, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:48:26'),
(845, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:48:27'),
(846, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:48:27'),
(847, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:55:16'),
(848, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:55:17'),
(849, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 06:55:17'),
(850, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 07:12:49'),
(851, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 07:12:50'),
(852, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 07:12:50'),
(853, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 16:01:55'),
(854, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 16:01:55'),
(855, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 16:01:55'),
(856, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 16:27:28'),
(857, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 16:27:29'),
(858, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 16:27:29'),
(859, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 17:31:57'),
(860, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 17:31:58'),
(861, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 17:31:58'),
(862, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:06:15'),
(863, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:06:16'),
(864, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:06:16'),
(865, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:10:04'),
(866, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:10:05'),
(867, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:10:05'),
(868, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:13:57'),
(869, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:13:58'),
(870, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:13:58'),
(871, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:17:30'),
(872, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:17:32'),
(873, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 18:17:32'),
(874, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 23:00:24'),
(875, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 23:00:24'),
(876, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-11 23:00:25'),
(877, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:37:51'),
(878, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:37:52'),
(879, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:37:52'),
(880, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:37:55'),
(881, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:37:56'),
(882, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:37:56');
INSERT INTO `resource_access_logs` (`id`, `resource_id`, `user_id`, `action`, `ip`, `user_agent`, `created_at`) VALUES
(883, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:46:54'),
(884, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:46:54'),
(885, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:46:55'),
(886, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:51:04'),
(887, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:51:05'),
(888, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:51:05'),
(889, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:54:24'),
(890, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:54:25'),
(891, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 00:54:25'),
(892, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:02:15'),
(893, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:02:16'),
(894, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:02:16'),
(895, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:09:24'),
(896, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:09:25'),
(897, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:09:25'),
(898, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:15:09'),
(899, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:15:10'),
(900, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:15:10'),
(901, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:16:00'),
(902, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:16:01'),
(903, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:16:01'),
(904, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:19:10'),
(905, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:19:11'),
(906, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 01:19:11'),
(907, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:33:39'),
(908, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:33:40'),
(909, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:33:40'),
(910, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:38:03'),
(911, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:38:04'),
(912, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:38:04'),
(913, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:42:58'),
(914, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:42:58'),
(915, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:42:58'),
(916, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:45:50'),
(917, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:45:51'),
(918, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:45:51'),
(919, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:49:35'),
(920, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:49:36'),
(921, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:49:36'),
(922, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:50:54'),
(923, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:50:55'),
(924, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:50:55'),
(925, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:54:08'),
(926, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:54:09'),
(927, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:54:09'),
(928, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:56:26'),
(929, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:56:27'),
(930, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:56:27'),
(931, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:59:15'),
(932, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:59:16'),
(933, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 02:59:16'),
(934, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:03:45'),
(935, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:03:46'),
(936, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:03:46'),
(937, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:04:18'),
(938, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:04:18'),
(939, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:04:18'),
(940, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:09:57'),
(941, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:09:57'),
(942, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:09:58'),
(943, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:13:46'),
(944, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:13:46'),
(945, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:13:46'),
(946, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:17:53'),
(947, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:17:53'),
(948, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:17:53'),
(949, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:18:40'),
(950, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:18:41'),
(951, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:18:41'),
(952, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:23:45'),
(953, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:23:46'),
(954, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:23:46'),
(955, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:35:50'),
(956, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:35:51'),
(957, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:35:51'),
(958, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:38:45'),
(959, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:38:46'),
(960, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:38:46'),
(961, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:42:32'),
(962, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:42:33'),
(963, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:42:33'),
(964, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:47:36'),
(965, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:47:37'),
(966, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:47:37'),
(967, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:48:40'),
(968, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:48:40'),
(969, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:48:40'),
(970, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:50:57'),
(971, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:50:57'),
(972, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:50:57'),
(973, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:57:55'),
(974, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:57:56'),
(975, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 03:57:56'),
(976, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 15:39:13'),
(977, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 15:39:13'),
(978, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 15:39:14'),
(979, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 15:52:01'),
(980, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 15:52:01'),
(981, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 15:52:01'),
(982, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 16:07:40'),
(983, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 16:07:40'),
(984, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:21:42'),
(985, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:21:42'),
(986, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:21:53'),
(987, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:21:53'),
(988, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:22:50'),
(989, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:22:50'),
(990, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:23:03'),
(991, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 17:23:03'),
(992, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:23:35'),
(993, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:23:35'),
(994, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:24:07'),
(995, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:24:08'),
(996, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:24:08'),
(997, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:24:18'),
(998, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:24:18'),
(999, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:39:12'),
(1000, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:39:12'),
(1001, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:45:42'),
(1002, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 22:45:42'),
(1003, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 23:01:29'),
(1004, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-12 23:01:29'),
(1005, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:13:46'),
(1006, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:13:46'),
(1007, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:22:49'),
(1008, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:22:50'),
(1009, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:42:42'),
(1010, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:42:42'),
(1011, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:49:00'),
(1012, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-12 23:49:00'),
(1013, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:54:22'),
(1014, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:54:22'),
(1015, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:57:43'),
(1016, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:57:45'),
(1017, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:57:46'),
(1018, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:57:52'),
(1019, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:58:00'),
(1020, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:58:00'),
(1021, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 02:59:12'),
(1022, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:00:08'),
(1023, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:00:08'),
(1024, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:00:52'),
(1025, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:00:52'),
(1026, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:05:24'),
(1027, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:05:24'),
(1028, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:06:13'),
(1029, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:06:13'),
(1030, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:06:13'),
(1031, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:08:50'),
(1032, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:08:51'),
(1033, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:09:06'),
(1034, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:09:06'),
(1035, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:12:20'),
(1036, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:12:20'),
(1037, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:17:53'),
(1038, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:17:54'),
(1039, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:53:08'),
(1040, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:53:08'),
(1041, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:54:13'),
(1042, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:54:14'),
(1043, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:54:14'),
(1044, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:54:29'),
(1045, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:54:30'),
(1046, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:14:48'),
(1047, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:14:48'),
(1048, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:15:36'),
(1049, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:15:36'),
(1050, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:37:20'),
(1051, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:37:21'),
(1052, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:37:21'),
(1053, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:56:46'),
(1054, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 14:59:54'),
(1055, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:00:12'),
(1056, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:01:49'),
(1057, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:33:32'),
(1058, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:42:32'),
(1059, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:42:32'),
(1060, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:42:39'),
(1061, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 15:47:27'),
(1062, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 16:23:18'),
(1063, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 16:34:29'),
(1064, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 16:38:00'),
(1065, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 16:53:06'),
(1066, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 00:34:58'),
(1067, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:02:06'),
(1068, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:18:04'),
(1069, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:18:05'),
(1070, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:18:05'),
(1071, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:18:41'),
(1072, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:52:47'),
(1073, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:53:06'),
(1074, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:53:16'),
(1075, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 01:53:29'),
(1076, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 03:10:50'),
(1077, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 03:19:33'),
(1078, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 04:34:17'),
(1079, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 04:40:39'),
(1080, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 04:50:56'),
(1081, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 05:06:08'),
(1082, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 05:28:43'),
(1083, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 05:36:17'),
(1084, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 06:05:25'),
(1085, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:12:16'),
(1086, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:12:18'),
(1087, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:12:18'),
(1088, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:12:27'),
(1089, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:43:07'),
(1090, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:43:47'),
(1091, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:43:55'),
(1092, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 08:47:42'),
(1093, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:15:55'),
(1094, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:42'),
(1095, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:42'),
(1096, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:45'),
(1097, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:46'),
(1098, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:49'),
(1099, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:49'),
(1100, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:16:49'),
(1101, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:25:03'),
(1102, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:25:07'),
(1103, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:25:10'),
(1104, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:25:11'),
(1105, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:25:15'),
(1106, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:45'),
(1107, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:48'),
(1108, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:50'),
(1109, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:52'),
(1110, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:54'),
(1111, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:55'),
(1112, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:55'),
(1113, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:57'),
(1114, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:26:57'),
(1115, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:27:00'),
(1116, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:27:00'),
(1117, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:33:48'),
(1118, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:33:48'),
(1119, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:38:52'),
(1120, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:38:52'),
(1121, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:47:03'),
(1122, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:47:03'),
(1123, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:58:37'),
(1124, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 09:58:38'),
(1125, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:10:55'),
(1126, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:04'),
(1127, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:04'),
(1128, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:04'),
(1129, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:09'),
(1130, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:12'),
(1131, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:12'),
(1132, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:19'),
(1133, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:19'),
(1134, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:20'),
(1135, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:21'),
(1136, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:22'),
(1137, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:26'),
(1138, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:42'),
(1139, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:18:42'),
(1140, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:30:26'),
(1141, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 10:30:27'),
(1142, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 11:19:03'),
(1143, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 11:19:07'),
(1144, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 11:19:07'),
(1145, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:00:47'),
(1146, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:00:50'),
(1147, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:00:51'),
(1148, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:07:00'),
(1149, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:07:01'),
(1150, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:19:34'),
(1151, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:19:34'),
(1152, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:27:30'),
(1153, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:27:31'),
(1154, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:39:11'),
(1155, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 12:39:11'),
(1156, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:11:33'),
(1157, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:11:33'),
(1158, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:12:53'),
(1159, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:13:11'),
(1160, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:13:11'),
(1161, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:13:14');
INSERT INTO `resource_access_logs` (`id`, `resource_id`, `user_id`, `action`, `ip`, `user_agent`, `created_at`) VALUES
(1162, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:13:15'),
(1163, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:13:16'),
(1164, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:30:12'),
(1165, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:30:13'),
(1166, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 13:30:46'),
(1167, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 14:29:34'),
(1168, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:05'),
(1169, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:06'),
(1170, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:06'),
(1171, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:13'),
(1172, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:13'),
(1173, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:13'),
(1174, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:18'),
(1175, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:19'),
(1176, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:19'),
(1177, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:22'),
(1178, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:22'),
(1179, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:20:23'),
(1180, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:41:04'),
(1181, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-14 23:58:46'),
(1182, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:18:26'),
(1183, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:18:28'),
(1184, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:18:29'),
(1185, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:18:29'),
(1186, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:19:14'),
(1187, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:19:14'),
(1188, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:22:51'),
(1189, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:22:51'),
(1190, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:22:54'),
(1191, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:22:55'),
(1192, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 00:22:57'),
(1193, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 01:00:00'),
(1194, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 01:16:05'),
(1195, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 01:16:06'),
(1196, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:05:13'),
(1197, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:05:13'),
(1198, 5, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:05:16'),
(1199, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:05:57'),
(1200, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:05:58'),
(1201, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:05:58'),
(1202, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:21:12'),
(1203, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 02:21:13'),
(1204, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 11:40:20'),
(1205, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 11:40:21'),
(1206, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 11:40:24'),
(1207, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 11:40:54'),
(1208, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 11:40:54'),
(1209, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 12:02:54'),
(1210, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 12:09:53'),
(1211, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 12:09:54'),
(1212, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 16:56:55'),
(1213, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:05:53'),
(1214, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:05:54'),
(1215, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:05:54'),
(1216, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:24:47'),
(1217, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:24:47'),
(1218, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:24:53'),
(1219, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 04:24:53'),
(1220, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 12:21:12'),
(1221, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 23:33:06'),
(1222, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 23:33:06'),
(1223, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 23:33:07'),
(1224, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-21 00:57:08'),
(1225, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-21 00:57:09'),
(1226, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-21 00:57:09'),
(1227, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-24 12:54:30'),
(1228, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-24 12:54:31'),
(1229, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-24 12:54:31'),
(1230, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-24 15:35:48'),
(1231, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-24 15:35:49'),
(1232, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-24 15:35:49'),
(1233, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 00:17:36'),
(1234, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 00:17:36'),
(1235, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 00:17:37'),
(1236, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:16:03'),
(1237, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:16:04'),
(1238, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:16:04'),
(1239, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:36:45'),
(1240, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:36:47'),
(1241, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:36:47'),
(1242, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:57:01'),
(1243, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:57:01'),
(1244, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-25 03:57:01'),
(1245, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-28 11:43:58'),
(1246, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-28 11:43:58'),
(1247, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 04:57:05'),
(1248, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 04:57:07'),
(1249, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 04:57:07'),
(1250, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 05:07:03'),
(1251, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 05:07:11'),
(1252, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 05:07:11'),
(1253, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 12:37:53'),
(1254, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 12:37:54'),
(1255, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 12:37:54'),
(1256, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 12:48:09'),
(1257, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 12:48:11'),
(1258, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 12:48:11'),
(1259, 7, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 13:15:44'),
(1260, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 13:15:46'),
(1261, 7, 36, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-29 13:15:46'),
(1262, 6, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 05:23:03'),
(1263, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 05:23:49'),
(1264, 5, 36, 'view', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 05:23:49'),
(1265, 5, 36, 'download', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 05:24:05');

-- --------------------------------------------------------

--
-- Table structure for table `resource_categories`
--

CREATE TABLE `resource_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_categories`
--

INSERT INTO `resource_categories` (`id`, `name`, `slug`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Anatomy', 'anatomy', 1, '2025-08-18 16:55:56', '2025-08-18 16:55:56'),
(2, 'Nursing', 'nursing', 1, '2025-08-18 16:55:56', '2025-08-18 16:55:56'),
(3, 'Ethics', 'ethics', 1, '2025-08-18 16:55:56', '2025-08-18 16:55:56'),
(4, 'Pharmacology', 'pharmacology', 1, '2025-08-18 16:55:56', '2025-08-18 16:55:56'),
(8, 'Testing', 'testing', 1, '2025-08-20 07:05:48', '2025-08-20 07:05:48'),
(9, 'General', 'general', 1, '2025-08-21 00:32:26', '2025-08-21 00:32:26');

-- --------------------------------------------------------

--
-- Table structure for table `resource_comments`
--

CREATE TABLE `resource_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_comments`
--

INSERT INTO `resource_comments` (`id`, `resource_id`, `user_id`, `parent_id`, `body`, `created_at`, `updated_at`) VALUES
(103, 7, 36, NULL, 'a', '2025-09-12 03:51:02', NULL),
(104, 7, 36, 103, 'b', '2025-09-12 03:51:07', NULL),
(105, 7, 36, 104, 'c', '2025-09-12 03:51:16', NULL),
(110, 7, 36, NULL, 'b', '2025-09-12 22:24:12', NULL),
(134, 5, 36, NULL, 'bab', '2025-09-13 03:12:26', '2025-09-14 12:07:09'),
(154, 5, 36, NULL, 'a', '2025-09-15 11:40:59', NULL),
(155, 6, 36, NULL, 'a', '2025-09-15 12:03:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `resource_comment_reactions`
--

CREATE TABLE `resource_comment_reactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `comment_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `reaction` enum('like','dislike') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_progress`
--

CREATE TABLE `resource_progress` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `last_position_seconds` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_progress`
--

INSERT INTO `resource_progress` (`id`, `resource_id`, `user_id`, `last_position_seconds`, `percent`, `updated_at`) VALUES
(1, 4, 1001, 37, 12.50, '2025-08-20 08:12:47'),
(2, 4, 36, 0, 0.00, '2025-08-28 02:34:46'),
(3, 7, 36, 1, 0.00, '2025-09-29 13:15:50'),
(7, 6, 36, 8, 4.00, '2025-10-06 05:23:48');

-- --------------------------------------------------------

--
-- Table structure for table `resource_saves`
--

CREATE TABLE `resource_saves` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` bigint(20) UNSIGNED NOT NULL,
  `position` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_saves`
--

INSERT INTO `resource_saves` (`id`, `user_id`, `resource_id`, `position`, `created_at`) VALUES
(3, 36, 5, 1, '2025-09-01 04:01:57'),
(14, 36, 6, 2, '2025-09-14 09:26:47');

-- --------------------------------------------------------

--
-- Table structure for table `resource_user_categories`
--

CREATE TABLE `resource_user_categories` (
  `user_id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `category_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resource_user_categories`
--

INSERT INTO `resource_user_categories` (`user_id`, `resource_id`, `category_name`, `created_at`, `updated_at`) VALUES
(36, 5, 'English', '2025-10-06 05:24:17', '2025-10-06 05:24:17'),
(36, 6, 'English', '2025-09-27 01:34:31', '2025-09-27 01:34:31'),
(36, 7, 'English', '2025-09-25 00:47:23', '2025-09-26 11:07:17');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `permission_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `security_settings`
--

CREATE TABLE `security_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `security_settings`
--

INSERT INTO `security_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('enable_2fa', '0', '2025-05-29 16:51:51'),
('max_login_attempts', '5', '2025-05-29 16:51:51'),
('password_min_length', '8', '2025-05-29 16:51:51'),
('require_numbers', '1', '2025-05-29 16:51:51'),
('require_special', '0', '2025-05-29 16:51:51'),
('require_uppercase', '1', '2025-05-29 16:51:51'),
('session_timeout_minutes', '30', '2025-05-29 16:51:51');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `session_settings`
--

CREATE TABLE `session_settings` (
  `id` int(11) NOT NULL,
  `timeout_minutes` int(5) NOT NULL DEFAULT 30,
  `regenerate_id` tinyint(1) NOT NULL DEFAULT 1,
  `http_only` tinyint(1) NOT NULL DEFAULT 1,
  `secure_cookie` tinyint(1) NOT NULL DEFAULT 1,
  `same_site` enum('Lax','Strict','None') NOT NULL DEFAULT 'Lax',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_courses`
--

CREATE TABLE `student_courses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(50) DEFAULT NULL,
  `faculty_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Assigned faculty/instructor',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','completed','dropped') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('account_lockout_duration', '1', '2025-06-01 14:49:13'),
('admin_email', 'admin@gmail.com', '2025-06-01 15:24:46'),
('admin_login_secret', 'vitals123', '2025-06-01 20:35:27'),
('date_format', '', '2025-06-01 14:49:13'),
('default_locale', 'en', '2025-06-01 17:06:33'),
('enable_2fa', '0', '2025-05-31 11:53:32'),
('favicon_url', '', '2025-05-31 12:33:45'),
('items_per_page', '1', '2025-06-01 14:49:13'),
('maintenance_message', '', '2025-05-31 12:33:45'),
('maintenance_mode', '0', '2025-05-29 17:05:58'),
('max_login_attempts', '0', '2025-06-01 14:49:13'),
('navbar_brand', 'CNAHS TestBank', '2025-06-11 03:03:11'),
('password_expiration_days', '90', '2025-05-31 12:33:45'),
('password_min_length', '8', '2025-05-31 11:53:32'),
('require_lowercase', '1', '2025-05-31 12:33:45'),
('require_numbers', '1', '2025-05-31 11:53:32'),
('require_special', '1', '2025-06-01 14:49:13'),
('require_uppercase', '1', '2025-05-31 11:53:32'),
('session_cookie_httponly', '0', '2025-06-01 14:49:13'),
('session_cookie_secure', '0', '2025-06-01 14:49:13'),
('session_timeout_admin', '20', '2025-08-15 18:03:15'),
('session_timeout_faculty', '20', '2025-10-05 10:12:28'),
('session_timeout_minutes', '20', '2025-06-01 15:25:14'),
('session_timeout_student', '720', '2025-08-22 00:30:53'),
('sidebar_brand', 'Super Admin Portal', '2025-06-01 15:24:46'),
('sidebar_brand_admin', 'Admin Portal', '2025-06-02 03:51:43'),
('sidebar_brand_faculty', '', '2025-06-02 03:40:42'),
('sidebar_brand_student', '', '2025-06-02 03:40:42'),
('sidebar_brand_superadmin', 'Super Admin Portal', '2025-06-02 03:54:46'),
('site_logo_url', '', '2025-05-31 12:33:45'),
('site_subtitle', 'CNAHS TestBank', '2025-06-01 15:24:46'),
('site_title', 'CNAHS TestBank', '2025-06-01 15:24:46'),
('task_reset_time', '', '2025-06-01 14:49:13'),
('theme', '', '2025-05-31 13:23:26'),
('timezone', 'Africa/Abidjan', '2025-06-01 17:06:33');

-- --------------------------------------------------------

--
-- Table structure for table `two_factor_settings`
--

CREATE TABLE `two_factor_settings` (
  `id` int(11) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `methods` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`methods`)),
  `required_for_admin` tinyint(1) NOT NULL DEFAULT 1,
  `required_for_all` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_number` varchar(20) DEFAULT NULL,
  `username` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `role` enum('super_admin','admin','user','student','faculty') NOT NULL DEFAULT 'user',
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','pending','inactive','suspended') NOT NULL DEFAULT 'pending',
  `approval_otp` varchar(6) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `verification_token` varchar(255) DEFAULT NULL,
  `verification_expires` datetime DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `two_factor_secret` varchar(64) DEFAULT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `id_number`, `username`, `first_name`, `middle_name`, `last_name`, `email`, `email_verified_at`, `password`, `must_change_password`, `role`, `is_admin`, `status`, `approval_otp`, `otp_expires_at`, `verification_token`, `verification_expires`, `last_login`, `profile_picture`, `phone`, `remember_token`, `created_at`, `updated_at`, `deleted_at`, `two_factor_secret`, `two_factor_enabled`, `is_locked`) VALUES
(4, 'mechtitan9', 'mechtitan9', 'Mechtitan', NULL, '23', 'mechtitan9@gmail.com', NULL, '$2y$10$ebOAuJzlviOrJkazdRQ4KOqbxKvEfAIw7gP9dmZcqYd7y0p73iREO', 0, 'super_admin', 1, 'active', NULL, NULL, NULL, NULL, '2025-06-16 01:53:47', '/NewFolder/super_admin/frontend/uploads/profile_4_1749516859.jpg', NULL, NULL, '2025-05-28 16:13:43', '2025-05-28 16:13:43', NULL, NULL, 0, 0),
(5, 'admin', 'admin', 'Admin', NULL, '12', 'mechtitan23@gmail.com', NULL, '$2y$10$fc6dcaLO/ACgcaZi6run9uj6GmASBbkluKUvIna1k44Ljm/BBvZDq', 0, 'admin', 0, 'active', NULL, NULL, NULL, NULL, '2025-06-17 23:32:51', NULL, NULL, NULL, '2025-05-29 21:40:57', '2025-06-03 16:03:46', NULL, NULL, 0, 0),
(19, 'admin1', 'admin1', 'mech', NULL, 'mech', 'mech1titan23@gmail.com', NULL, '$2y$10$GAIirAhuz53UoyfwXEL6uOKn5EID9.UBPq85/yrZxRv5c.zvTe1CO', 0, 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-06-01 11:48:52', '2025-06-04 06:03:48', NULL, NULL, 0, 0),
(29, '22-09876', '22-09876', '', NULL, '', 'mech0titan23@gmail.com', NULL, '$2y$10$swU/85VszuaY88lz4V7rD.g3AkqpH.SxICGuBEXmBA3KNqEIb6pfK', 1, 'student', 0, 'pending', NULL, NULL, '2508bdc7b98de6158b1ce7e18d58c20dadc9ea4c23d67a637810d2946a8a58b3', '2025-06-18 18:05:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(36, '22-08364', '22-08364', 'Mark Joseph', 'Manalo', 'Martinez', 'mech2titan23@gmail.com', NULL, '$2y$10$LnacpFfSrmcVK.FRRVzC7OeYKIlYIzhRAJB1VRJd9ASwX7e.IZjvi', 0, 'student', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-02 01:36:28', NULL, NULL, 0, 0),
(37, '22-08365', '22-08365', '', '', '', 'martinezmarivic90@gmail.com', NULL, '$2y$10$1Nkc2w0QCWlNT319aIT/feJTSup0mXDcJxFiKGUQtr.6c9v1O77CW', 0, 'student', 0, 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(38, NULL, 'faculty_test', 'Test', NULL, 'Faculty', 'faculty@test.com', NULL, '$2y$10$VUkCkDdZ6LeF3RZteAyYW..HGrkvOGCFeMwmPNc1CyyGSORMqRAXm', 0, 'faculty', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-04 23:52:54', NULL, NULL, NULL, 0, 0),
(39, 'F-12-12122', 'F-12-12122', 'faculty', '', 'faculty', 'faculty12345@gmail.com', NULL, '$2y$10$igTcESL5Ywj465BVC5q1ue3qIfp.y7Stc7uTLb3LdO12jQX1cQJp.', 0, 'faculty', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_notification_preferences`
--

CREATE TABLE `user_notification_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `preference_key` varchar(50) NOT NULL,
  `preference_value` varchar(10) NOT NULL DEFAULT '1',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_notification_preferences`
--

INSERT INTO `user_notification_preferences` (`id`, `user_id`, `preference_key`, `preference_value`, `updated_at`) VALUES
(1, 29, 'emailImportant', '1', '2025-09-22 00:17:46'),
(2, 36, 'emailImportant', '1', '2025-09-22 00:17:46'),
(3, 37, 'emailImportant', '1', '2025-09-22 00:17:46'),
(4, 29, 'emailGeneral', '0', '2025-09-22 00:17:46'),
(5, 36, 'emailGeneral', '0', '2025-09-22 00:17:46'),
(6, 37, 'emailGeneral', '0', '2025-09-22 00:17:46'),
(7, 29, 'emailEvent', '1', '2025-09-22 00:17:46'),
(8, 36, 'emailEvent', '1', '2025-09-22 00:17:46'),
(9, 37, 'emailEvent', '1', '2025-09-22 00:17:46'),
(10, 29, 'emailCourse', '1', '2025-09-22 00:17:46'),
(11, 36, 'emailCourse', '1', '2025-09-22 00:17:46'),
(12, 37, 'emailCourse', '1', '2025-09-22 00:17:46'),
(13, 29, 'pushImportant', '1', '2025-09-22 00:17:46'),
(14, 36, 'pushImportant', '1', '2025-09-22 00:17:46'),
(15, 37, 'pushImportant', '1', '2025-09-22 00:17:46'),
(16, 29, 'pushGeneral', '0', '2025-09-22 00:17:46'),
(17, 36, 'pushGeneral', '0', '2025-09-22 00:17:46'),
(18, 37, 'pushGeneral', '0', '2025-09-22 00:17:46'),
(19, 29, 'pushEvent', '0', '2025-09-22 00:17:46'),
(20, 36, 'pushEvent', '0', '2025-09-22 00:17:46'),
(21, 37, 'pushEvent', '0', '2025-09-22 00:17:46'),
(22, 29, 'pushCourse', '1', '2025-09-22 00:17:46'),
(23, 36, 'pushCourse', '1', '2025-09-22 00:17:46'),
(24, 37, 'pushCourse', '1', '2025-09-22 00:17:46');

-- --------------------------------------------------------

--
-- Table structure for table `user_remember_tokens`
--

CREATE TABLE `user_remember_tokens` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_remember_tokens`
--

INSERT INTO `user_remember_tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 4, '$2y$10$.VrIg/CfKdK3dkvXX4/7E.4eRRBzt0Sf0CmLacFLIxfKqAWo0MC1K', '2025-07-01 05:04:22', '2025-06-01 03:04:22'),
(2, 4, '$2y$10$zOANMUmlZr254QuqeH89meCbgkS1yiRJRncO9ug1CAIeWh4LKQXG2', '2025-07-01 05:18:25', '2025-06-01 03:18:25'),
(3, 5, '$2y$10$n6in7DJbrG8hxZCAvxNwDede0RIiP60s4GWB9V1nyVPXAcdNfcZt6', '2025-07-11 01:45:00', '2025-06-10 23:45:00'),
(4, 5, '$2y$10$jfJDVOk74P64Yy/T1HGxpeczXay3DXYcmDRdRI9evGsggkeDdPoBK', '2025-07-11 01:49:49', '2025-06-10 23:49:49'),
(5, 5, '$2y$10$8rziPqwvhL//h3RdhcZ.F.XLUy5pKbNjBBVv6LAvTzf9AeIdGcGT.', '2025-07-11 01:52:53', '2025-06-10 23:52:53'),
(6, 5, '$2y$10$tyFkzHPQ8b0gXRAi1OZRI.LzRHJ/AL3Dj.I9c5YnRkOMaYxK.KSAa', '2025-07-11 02:38:53', '2025-06-11 00:38:53'),
(7, 5, '$2y$10$QygxMdQkx8y4J5pbNKpW6ewL7vyaI3QrgPgVonNMdLM6UkZQIoiw.', '2025-09-08 11:13:21', '2025-08-09 09:13:21');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` varchar(50) NOT NULL,
  `theme` varchar(20) DEFAULT 'light',
  `language` varchar(10) DEFAULT 'en',
  `timezone` varchar(50) DEFAULT 'Asia/Manila',
  `date_format` varchar(20) DEFAULT 'MM/DD/YYYY',
  `time_format` varchar(10) DEFAULT '12',
  `font_size` varchar(20) DEFAULT 'medium',
  `compact_mode` tinyint(1) DEFAULT 0,
  `sidebar_position` varchar(10) DEFAULT 'left',
  `notif_exam_email` tinyint(1) DEFAULT 1,
  `notif_grade_email` tinyint(1) DEFAULT 1,
  `notif_announcement_email` tinyint(1) DEFAULT 1,
  `notif_violation_email` tinyint(1) DEFAULT 1,
  `notif_desktop` tinyint(1) DEFAULT 0,
  `notif_sound` tinyint(1) DEFAULT 1,
  `quiet_hours` tinyint(1) DEFAULT 0,
  `quiet_start` time DEFAULT '22:00:00',
  `quiet_end` time DEFAULT '08:00:00',
  `profile_visibility` varchar(20) DEFAULT 'public',
  `show_activity` tinyint(1) DEFAULT 1,
  `show_progress` tinyint(1) DEFAULT 1,
  `indexing` tinyint(1) DEFAULT 0,
  `login_alerts` tinyint(1) DEFAULT 1,
  `unusual_activity` tinyint(1) DEFAULT 1,
  `high_contrast` tinyint(1) DEFAULT 0,
  `reduced_motion` tinyint(1) DEFAULT 0,
  `focus_indicator` tinyint(1) DEFAULT 0,
  `screen_reader` tinyint(1) DEFAULT 0,
  `skip_links` tinyint(1) DEFAULT 0,
  `enable_shortcuts` tinyint(1) DEFAULT 1,
  `auto_download` tinyint(1) DEFAULT 1,
  `wifi_only` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `theme`, `language`, `timezone`, `date_format`, `time_format`, `font_size`, `compact_mode`, `sidebar_position`, `notif_exam_email`, `notif_grade_email`, `notif_announcement_email`, `notif_violation_email`, `notif_desktop`, `notif_sound`, `quiet_hours`, `quiet_start`, `quiet_end`, `profile_visibility`, `show_activity`, `show_progress`, `indexing`, `login_alerts`, `unusual_activity`, `high_contrast`, `reduced_motion`, `focus_indicator`, `screen_reader`, `skip_links`, `enable_shortcuts`, `auto_download`, `wifi_only`, `created_at`, `updated_at`) VALUES
('36', 'light', 'en', 'Asia/Manila', 'MM/DD/YYYY', '12', 'medium', 0, 'left', 1, 1, 1, 1, 0, 1, 0, '22:00:00', '08:00:00', 'public', 1, 1, 0, 1, 1, 0, 0, 0, 0, 0, 1, 1, 1, '2025-10-02 01:53:05', '2025-10-02 01:53:17');

-- --------------------------------------------------------

--
-- Table structure for table `user_single_sessions`
--

CREATE TABLE `user_single_sessions` (
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_single_sessions`
--

INSERT INTO `user_single_sessions` (`user_id`, `session_id`, `updated_at`) VALUES
(36, 'ehtgcu764lujq5e5hs8l6pamn4', '2025-10-10 23:13:34'),
(38, 'gp0l8h1nfol9t5m5q0c74k9724', '2025-10-14 22:27:58');

-- --------------------------------------------------------

--
-- Table structure for table `user_tasks`
--

CREATE TABLE `user_tasks` (
  `user_id` int(11) NOT NULL,
  `task_key` varchar(255) NOT NULL,
  `label` varchar(255) NOT NULL,
  `completed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_tasks`
--

INSERT INTO `user_tasks` (`user_id`, `task_key`, `label`, `completed`) VALUES
(4, 'approve_pending_users', 'Approve pending users', 0),
(4, 'backup_database', 'Backup database', 0),
(4, 'review_system_logs', 'Review system logs', 0),
(4, 'review_violations', 'Review violations', 0),
(5, 'approve_pending_users', 'Approve pending users', 0),
(5, 'backup_database', 'Backup database', 0),
(5, 'review_system_logs', 'Review system logs', 0),
(19, 'approve_pending_users', 'Approve pending users', 0),
(19, 'backup_database', 'Backup database', 0),
(19, 'review_system_logs', 'Review system logs', 0);

-- --------------------------------------------------------

--
-- Table structure for table `violations`
--

CREATE TABLE `violations` (
  `id` int(10) UNSIGNED NOT NULL,
  `exam_session_id` int(11) NOT NULL,
  `type` varchar(100) NOT NULL,
  `severity` enum('low','medium','high','critical') DEFAULT 'medium',
  `status` enum('pending','reviewed','dismissed') DEFAULT 'pending',
  `description` text DEFAULT NULL,
  `detected_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `violation_appeals`
--

CREATE TABLE `violation_appeals` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `evidence` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `violation_reports`
--

CREATE TABLE `violation_reports` (
  `id` int(11) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `course` varchar(100) NOT NULL,
  `violation_type` varchar(100) NOT NULL,
  `severity` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `reported_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD PRIMARY KEY (`session_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `ix_admins_user` (`user_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_priority` (`priority`),
  ADD KEY `idx_active_created` (`is_active`,`created_at`);
ALTER TABLE `announcements` ADD FULLTEXT KEY `idx_search` (`title`,`content`);

--
-- Indexes for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_announcement` (`user_id`,`announcement_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_announcement_id` (`announcement_id`),
  ADD KEY `idx_read_at` (`read_at`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_attendance_student` (`student_id`),
  ADD KEY `fk_attendance_lecture` (`lecture_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `ix_audit_user` (`user_id`);

--
-- Indexes for table `backup_history`
--
ALTER TABLE `backup_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `computed_course_grades`
--
ALTER TABLE `computed_course_grades`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_course` (`student_id`,`faculty_id`,`course`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_course` (`course`),
  ADD KEY `idx_final_grade` (`final_grade`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_code` (`course_code`),
  ADD KEY `fk_courses_created_by` (`created_by`);

--
-- Indexes for table `course_exam_weights`
--
ALTER TABLE `course_exam_weights`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_exam_weight` (`faculty_id`,`course`,`exam_id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_course` (`course`),
  ADD KEY `idx_exam` (`exam_id`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_student_course` (`student_id`,`course_id`),
  ADD KEY `fk_enrollments_course` (`course_id`);

--
-- Indexes for table `enrollment_requests`
--
ALTER TABLE `enrollment_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_requested` (`requested_at`),
  ADD KEY `idx_student_status` (`student_id`,`status`),
  ADD KEY `idx_faculty_status` (`faculty_id`,`status`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_exams_created_by` (`created_by_id`),
  ADD KEY `idx_exam_status` (`status`,`start_time`),
  ADD KEY `idx_exams_course` (`course`);

--
-- Indexes for table `exam_access_logs`
--
ALTER TABLE `exam_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_exam` (`exam_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `exam_adaptive_flows`
--
ALTER TABLE `exam_adaptive_flows`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_adaptive_levels`
--
ALTER TABLE `exam_adaptive_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_flow_level` (`flow_id`,`level_index`),
  ADD KEY `idx_exam` (`exam_id`);

--
-- Indexes for table `exam_adaptive_stats`
--
ALTER TABLE `exam_adaptive_stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_stats` (`flow_id`,`level_index`),
  ADD UNIQUE KEY `uniq_flow_level` (`flow_id`,`level_index`);

--
-- Indexes for table `exam_answers`
--
ALTER TABLE `exam_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attempt` (`attempt_id`),
  ADD KEY `idx_question` (`question_id`);

--
-- Indexes for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_student` (`exam_id`,`student_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_submitted` (`submitted_at`),
  ADD KEY `idx_score` (`score`);

--
-- Indexes for table `exam_attendance`
--
ALTER TABLE `exam_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`exam_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_exam` (`exam_id`),
  ADD KEY `idx_course` (`course`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_attempt` (`attempt_id`),
  ADD KEY `idx_marked` (`marked_at`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `exam_cheating_incidents`
--
ALTER TABLE `exam_cheating_incidents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_incident_session` (`session_id`),
  ADD KEY `fk_incident_resolved_by` (`resolved_by`);

--
-- Indexes for table `exam_completed_hidden`
--
ALTER TABLE `exam_completed_hidden`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_exam_session` (`user_id`,`exam_id`,`session_id`),
  ADD KEY `idx_user_session` (`user_id`,`session_id`),
  ADD KEY `idx_user_exam` (`user_id`,`exam_id`);

--
-- Indexes for table `exam_enrollments`
--
ALTER TABLE `exam_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`exam_id`,`student_id`),
  ADD KEY `idx_exam` (`exam_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_enrollment_status` (`status`,`exam_id`);

--
-- Indexes for table `exam_events`
--
ALTER TABLE `exam_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `type` (`type`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `exam_notifications`
--
ALTER TABLE `exam_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_notifications_session` (`session_id`),
  ADD KEY `idx_exam_notifications_exam` (`exam_id`),
  ADD KEY `idx_exam_notifications_role_channel` (`recipient_role`,`channel`);

--
-- Indexes for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_questions_exam` (`exam_id`);

--
-- Indexes for table `exam_question_answers`
--
ALTER TABLE `exam_question_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `fk_exam_sessions_question` (`current_question_id`),
  ADD KEY `idx_exam_sessions_student` (`student_id`,`exam_id`),
  ADD KEY `idx_exam_sessions_auto_stopped` (`auto_stopped`,`exam_id`);

--
-- Indexes for table `exam_session_events`
--
ALTER TABLE `exam_session_events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_session_locks`
--
ALTER TABLE `exam_session_locks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_exam` (`user_id`,`exam_id`);

--
-- Indexes for table `exam_session_metrics`
--
ALTER TABLE `exam_session_metrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_session_difficulty_window` (`session_id`,`difficulty`,`window_index`),
  ADD KEY `idx_session_metrics_session` (`session_id`),
  ADD KEY `idx_session_metrics_exam` (`exam_id`);

--
-- Indexes for table `exam_session_states`
--
ALTER TABLE `exam_session_states`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_exam` (`user_id`,`exam_id`),
  ADD KEY `fk_session_flow` (`flow_id`);

--
-- Indexes for table `exam_student_progress`
--
ALTER TABLE `exam_student_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_student_flow` (`student_id`,`flow_id`);

--
-- Indexes for table `exam_student_responses`
--
ALTER TABLE `exam_student_responses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_session_question` (`session_id`,`question_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `question_id` (`question_id`),
  ADD KEY `answer_id` (`answer_id`);

--
-- Indexes for table `faculty_courses`
--
ALTER TABLE `faculty_courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_faculty_course` (`faculty_id`,`course_name`,`semester`,`academic_year`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_course` (`course_name`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lectures`
--
ALTER TABLE `lectures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_lectures_course` (`course_id`);

--
-- Indexes for table `login_security`
--
ALTER TABLE `login_security`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `password_otps`
--
ALTER TABLE `password_otps`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `password_otps_token_unique` (`token`),
  ADD KEY `password_otps_email_index` (`email`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `password_resets_email_index` (`email`);

--
-- Indexes for table `pending_verifications`
--
ALTER TABLE `pending_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_pv_user` (`user_id`),
  ADD KEY `ix_pv_status` (`status`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `permission_requests`
--
ALTER TABLE `permission_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `practice_answers`
--
ALTER TABLE `practice_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_practice_answers_term` (`term_id`),
  ADD KEY `idx_practice_answers_session` (`session_id`);

--
-- Indexes for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_practice_sessions_user` (`user_id`),
  ADD KEY `fk_practice_sessions_set` (`set_id`);

--
-- Indexes for table `practice_sets`
--
ALTER TABLE `practice_sets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_practice_sets_owner` (`owner_id`),
  ADD KEY `idx_practice_sets_category` (`category`),
  ADD KEY `idx_practice_sets_quiz_mode` (`quiz_mode`),
  ADD KEY `idx_practice_sets_last_studied` (`last_studied_at`);

--
-- Indexes for table `practice_terms`
--
ALTER TABLE `practice_terms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_practice_terms_set` (`set_id`);

--
-- Indexes for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_id_number` (`id_number`),
  ADD UNIQUE KEY `ux_preapproval_idnumber` (`id_number`),
  ADD KEY `idx_type_status` (`type`,`status`),
  ADD KEY `fk_user` (`user_id`),
  ADD KEY `fk_created_by` (`created_by`),
  ADD KEY `ix_preapproved_status` (`status`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resources_category_id` (`category_id`),
  ADD KEY `idx_resources_type` (`type`),
  ADD KEY `idx_resources_created_at` (`created_at`),
  ADD KEY `idx_resources_title_prefix` (`title`(100));

--
-- Indexes for table `resource_access_logs`
--
ALTER TABLE `resource_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_resource_id` (`resource_id`),
  ADD KEY `idx_logs_user_id` (`user_id`),
  ADD KEY `idx_logs_created_at` (`created_at`),
  ADD KEY `idx_logs_action` (`action`),
  ADD KEY `idx_logs_user` (`user_id`),
  ADD KEY `idx_logs_resource` (`resource_id`);

--
-- Indexes for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_resource_categories_name` (`name`),
  ADD UNIQUE KEY `uq_resource_categories_slug` (`slug`);

--
-- Indexes for table `resource_comments`
--
ALTER TABLE `resource_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resource_created` (`resource_id`,`created_at`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_resource_comments_parent_created` (`parent_id`,`created_at`);

--
-- Indexes for table `resource_comment_reactions`
--
ALTER TABLE `resource_comment_reactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_comment_user` (`comment_id`,`user_id`),
  ADD KEY `idx_comment_id` (`comment_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_comment_reaction` (`comment_id`,`reaction`);

--
-- Indexes for table `resource_progress`
--
ALTER TABLE `resource_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_progress_resource_user` (`resource_id`,`user_id`),
  ADD KEY `idx_progress_user_id` (`user_id`);

--
-- Indexes for table `resource_saves`
--
ALTER TABLE `resource_saves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_resource` (`user_id`,`resource_id`),
  ADD KEY `idx_user_position` (`user_id`,`position`),
  ADD KEY `fk_resource_saves_resource` (`resource_id`);

--
-- Indexes for table `resource_user_categories`
--
ALTER TABLE `resource_user_categories`
  ADD PRIMARY KEY (`user_id`,`resource_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `security_settings`
--
ALTER TABLE `security_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `session_settings`
--
ALTER TABLE `session_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_course` (`student_id`,`course_name`,`section`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_course` (`course_name`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `two_factor_settings`
--
ALTER TABLE `two_factor_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `ix_users_idnumber` (`id_number`),
  ADD KEY `idx_users_username` (`username`),
  ADD KEY `idx_users_id_number` (`id_number`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- Indexes for table `user_notification_preferences`
--
ALTER TABLE `user_notification_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_preference` (`user_id`,`preference_key`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `user_remember_tokens`
--
ALTER TABLE `user_remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_remember_tokens_user` (`user_id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_single_sessions`
--
ALTER TABLE `user_single_sessions`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_tasks`
--
ALTER TABLE `user_tasks`
  ADD PRIMARY KEY (`user_id`,`task_key`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `violations`
--
ALTER TABLE `violations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_violations_session` (`exam_session_id`);

--
-- Indexes for table `violation_appeals`
--
ALTER TABLE `violation_appeals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `violation_reports`
--
ALTER TABLE `violation_reports`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=169;

--
-- AUTO_INCREMENT for table `backup_history`
--
ALTER TABLE `backup_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `computed_course_grades`
--
ALTER TABLE `computed_course_grades`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `course_exam_weights`
--
ALTER TABLE `course_exam_weights`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `enrollment_requests`
--
ALTER TABLE `enrollment_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1012;

--
-- AUTO_INCREMENT for table `exam_access_logs`
--
ALTER TABLE `exam_access_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_adaptive_flows`
--
ALTER TABLE `exam_adaptive_flows`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_adaptive_levels`
--
ALTER TABLE `exam_adaptive_levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `exam_adaptive_stats`
--
ALTER TABLE `exam_adaptive_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=765;

--
-- AUTO_INCREMENT for table `exam_answers`
--
ALTER TABLE `exam_answers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exam_attendance`
--
ALTER TABLE `exam_attendance`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exam_cheating_incidents`
--
ALTER TABLE `exam_cheating_incidents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_completed_hidden`
--
ALTER TABLE `exam_completed_hidden`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_enrollments`
--
ALTER TABLE `exam_enrollments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `exam_events`
--
ALTER TABLE `exam_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `exam_notifications`
--
ALTER TABLE `exam_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_questions`
--
ALTER TABLE `exam_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT for table `exam_question_answers`
--
ALTER TABLE `exam_question_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=621;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exam_session_events`
--
ALTER TABLE `exam_session_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `exam_session_locks`
--
ALTER TABLE `exam_session_locks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `exam_session_metrics`
--
ALTER TABLE `exam_session_metrics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_session_states`
--
ALTER TABLE `exam_session_states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=421;

--
-- AUTO_INCREMENT for table `exam_student_progress`
--
ALTER TABLE `exam_student_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=400;

--
-- AUTO_INCREMENT for table `exam_student_responses`
--
ALTER TABLE `exam_student_responses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `faculty_courses`
--
ALTER TABLE `faculty_courses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lectures`
--
ALTER TABLE `lectures`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_security`
--
ALTER TABLE `login_security`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `password_otps`
--
ALTER TABLE `password_otps`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pending_verifications`
--
ALTER TABLE `pending_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permission_requests`
--
ALTER TABLE `permission_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `practice_answers`
--
ALTER TABLE `practice_answers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `practice_sets`
--
ALTER TABLE `practice_sets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `practice_terms`
--
ALTER TABLE `practice_terms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `resource_access_logs`
--
ALTER TABLE `resource_access_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1266;

--
-- AUTO_INCREMENT for table `resource_categories`
--
ALTER TABLE `resource_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `resource_comments`
--
ALTER TABLE `resource_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT for table `resource_comment_reactions`
--
ALTER TABLE `resource_comment_reactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `resource_progress`
--
ALTER TABLE `resource_progress`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2216;

--
-- AUTO_INCREMENT for table `resource_saves`
--
ALTER TABLE `resource_saves`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `session_settings`
--
ALTER TABLE `session_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_courses`
--
ALTER TABLE `student_courses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `two_factor_settings`
--
ALTER TABLE `two_factor_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `user_notification_preferences`
--
ALTER TABLE `user_notification_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_remember_tokens`
--
ALTER TABLE `user_remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `violations`
--
ALTER TABLE `violations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `violation_appeals`
--
ALTER TABLE `violation_appeals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `violation_reports`
--
ALTER TABLE `violation_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admins`
--
ALTER TABLE `admins`
  ADD CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_admins_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD CONSTRAINT `announcement_reads_ibfk_1` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_lecture` FOREIGN KEY (`lecture_id`) REFERENCES `lectures` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `computed_course_grades`
--
ALTER TABLE `computed_course_grades`
  ADD CONSTRAINT `fk_grade_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_grade_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `fk_courses_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `course_exam_weights`
--
ALTER TABLE `course_exam_weights`
  ADD CONSTRAINT `fk_weight_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_weight_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `fk_enrollments_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `enrollment_requests`
--
ALTER TABLE `enrollment_requests`
  ADD CONSTRAINT `fk_enroll_req_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_enroll_req_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `fk_exams_created_by` FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `exam_access_logs`
--
ALTER TABLE `exam_access_logs`
  ADD CONSTRAINT `fk_log_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_log_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_adaptive_levels`
--
ALTER TABLE `exam_adaptive_levels`
  ADD CONSTRAINT `fk_levels_flow` FOREIGN KEY (`flow_id`) REFERENCES `exam_adaptive_flows` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_adaptive_stats`
--
ALTER TABLE `exam_adaptive_stats`
  ADD CONSTRAINT `fk_stats_flow` FOREIGN KEY (`flow_id`) REFERENCES `exam_adaptive_flows` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_answers`
--
ALTER TABLE `exam_answers`
  ADD CONSTRAINT `fk_answer_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  ADD CONSTRAINT `fk_attempt_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attempt_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_attendance`
--
ALTER TABLE `exam_attendance`
  ADD CONSTRAINT `fk_att_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_cheating_incidents`
--
ALTER TABLE `exam_cheating_incidents`
  ADD CONSTRAINT `fk_incident_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incident_session` FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `exam_enrollments`
--
ALTER TABLE `exam_enrollments`
  ADD CONSTRAINT `fk_enrollment_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_question_answers`
--
ALTER TABLE `exam_question_answers`
  ADD CONSTRAINT `exam_question_answers_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD CONSTRAINT `exam_sessions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  ADD CONSTRAINT `fk_exam_sessions_question` FOREIGN KEY (`current_question_id`) REFERENCES `exam_questions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_exam_sessions_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `exam_session_states`
--
ALTER TABLE `exam_session_states`
  ADD CONSTRAINT `fk_session_flow` FOREIGN KEY (`flow_id`) REFERENCES `exam_adaptive_flows` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_student_responses`
--
ALTER TABLE `exam_student_responses`
  ADD CONSTRAINT `exam_student_responses_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_student_responses_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`),
  ADD CONSTRAINT `exam_student_responses_ibfk_3` FOREIGN KEY (`answer_id`) REFERENCES `exam_question_answers` (`id`);

--
-- Constraints for table `faculty_courses`
--
ALTER TABLE `faculty_courses`
  ADD CONSTRAINT `fk_faculty_courses_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lectures`
--
ALTER TABLE `lectures`
  ADD CONSTRAINT `fk_lectures_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pending_verifications`
--
ALTER TABLE `pending_verifications`
  ADD CONSTRAINT `fk_pv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `pending_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `practice_answers`
--
ALTER TABLE `practice_answers`
  ADD CONSTRAINT `fk_practice_answers_session` FOREIGN KEY (`session_id`) REFERENCES `practice_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_practice_answers_term` FOREIGN KEY (`term_id`) REFERENCES `practice_terms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  ADD CONSTRAINT `fk_practice_sessions_set` FOREIGN KEY (`set_id`) REFERENCES `practice_sets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_practice_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `practice_sets`
--
ALTER TABLE `practice_sets`
  ADD CONSTRAINT `fk_practice_sets_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `practice_terms`
--
ALTER TABLE `practice_terms`
  ADD CONSTRAINT `fk_practice_terms_set` FOREIGN KEY (`set_id`) REFERENCES `practice_sets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  ADD CONSTRAINT `fk_preapproval_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_preapproved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `resources`
--
ALTER TABLE `resources`
  ADD CONSTRAINT `fk_resources_category` FOREIGN KEY (`category_id`) REFERENCES `resource_categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `resource_access_logs`
--
ALTER TABLE `resource_access_logs`
  ADD CONSTRAINT `fk_logs_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_comments`
--
ALTER TABLE `resource_comments`
  ADD CONSTRAINT `fk_rc_parent_self_clean` FOREIGN KEY (`parent_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rc_parent_self_clean2` FOREIGN KEY (`parent_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_resource_comments_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_resource_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resource_comment_reactions`
--
ALTER TABLE `resource_comment_reactions`
  ADD CONSTRAINT `fk_rcr_comment` FOREIGN KEY (`comment_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rcr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_progress`
--
ALTER TABLE `resource_progress`
  ADD CONSTRAINT `fk_progress_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_saves`
--
ALTER TABLE `resource_saves`
  ADD CONSTRAINT `fk_resource_saves_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_resource_saves_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD CONSTRAINT `fk_student_course_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_course_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_remember_tokens`
--
ALTER TABLE `user_remember_tokens`
  ADD CONSTRAINT `fk_user_remember_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `violations`
--
ALTER TABLE `violations`
  ADD CONSTRAINT `fk_violations_session` FOREIGN KEY (`exam_session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
