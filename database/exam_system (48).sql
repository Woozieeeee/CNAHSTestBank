-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2025 at 05:04 PM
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
('0gg053vff7354afsfhcuofjd1b', 5, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 12:30:41', '2025-11-29 12:30:41', '2025-11-29 12:30:41'),
('3jng54i214meeb3agib3sjeor7', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 09:13:42', '2025-11-28 21:11:31', '2025-11-29 09:13:42'),
('51c0rjfj1mglsp6f8t5hnm1uuc', 5, 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 00:02:24', '2025-12-01 00:02:18', '2025-12-01 00:02:24'),
('5e5icu2a0kk7020q5b5dghap85', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 22:43:10', '2025-11-29 18:41:10', '2025-11-29 22:43:10'),
('669g2b805ju0k16psh6of814dk', 5, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 12:22:28', '2025-11-29 12:22:28', '2025-11-29 12:22:28'),
('6f6st62so4jd3oamrabpfo4vd1', 5, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 12:31:03', '2025-11-29 12:31:03', '2025-11-29 12:31:03'),
('6il1118fv0bl76jsrum68ocp64', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 14:12:19', '2025-11-29 14:12:15', '2025-11-29 14:12:19'),
('7eplkrf2k64kuu2mukif1mmqbh', 5, 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 14:00:04', '2025-11-29 13:59:55', '2025-11-29 14:00:04'),
('976ldgojcsojp24r771ihg3vll', 5, 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:49:55', '2025-11-30 23:47:53', '2025-11-30 23:49:55'),
('aobcg1lkddobldrc6g384r80lq', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 14:42:30', '2025-11-29 14:41:59', '2025-11-29 14:42:30'),
('c202urag3236fceeb35qmrh3c9', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 19:33:46', '2025-11-30 08:45:55', '2025-11-30 19:33:46'),
('cucse8qjtid4cjga8m93nn0r1k', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 02:33:39', '2025-11-29 23:52:59', '2025-11-30 02:33:39'),
('d4kt58u90v5g64brk88ucjglvb', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 08:15:28', '2025-11-30 03:01:18', '2025-11-30 08:15:28'),
('eiqk9o68eimeffjhpculq7d5rl', 38, 'faculty', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 21:46:00', '2025-11-30 19:51:51', '2025-11-30 21:46:00'),
('k2e3cbkp187hbefcntdcdftdf7', 5, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 12:17:13', '2025-11-29 12:17:13', '2025-11-29 12:17:13'),
('md47nl59slfpsrb8t8aesjnseg', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 14:39:41', '2025-11-29 14:14:38', '2025-11-29 14:39:41'),
('nbmp2fh4a9ceh67q8qt19rvuvt', 5, 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:41:25', '2025-11-30 23:31:59', '2025-11-30 23:41:25'),
('ngl6e088ru7vtm3tkovjjemn5p', 5, 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:57:31', '2025-11-30 23:57:25', '2025-11-30 23:57:31'),
('npk9qqddmtoff8t77aceo6145n', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 15:45:25', '2025-11-29 15:45:21', '2025-11-29 15:45:25'),
('pkn37uthhmk6v2357gsqgv3k91', 5, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 12:21:57', '2025-11-29 12:21:57', '2025-11-29 12:21:57'),
('psudmdnf9ela1autlv50bebiaj', 5, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 12:34:53', '2025-11-29 12:34:53', '2025-11-29 12:34:53'),
('ra49qe0adbfli1hojukamgpr70', 5, 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:30', '2025-11-30 21:46:06', '2025-11-30 23:30:30'),
('v2ieo36akgnbi76mrsiergo637', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 14:43:30', '2025-11-29 14:43:16', '2025-11-29 14:43:30'),
('vk46v9h2csu2pvn205s46he1g7', 36, 'student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-29 15:43:10', '2025-11-29 15:43:09', '2025-11-29 15:43:10');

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
(9, 19, '[]', '2025-06-01 11:48:52', '2025-06-04 04:52:42'),
(10, 52, '[]', '2025-11-27 04:24:05', '2025-11-27 04:24:05'),
(11, 53, '[]', '2025-11-27 04:25:31', '2025-11-27 04:25:31');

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
(168, NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-10-05 10:12:28'),
(169, NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'20\' to \'2\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-15 14:25:23'),
(170, NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'2\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-15 14:25:42'),
(171, NULL, 'update', '', NULL, 'session_timeout_student changed from \'720\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-15 14:48:32'),
(172, NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-16 02:20:53'),
(173, NULL, 'update', '', NULL, 'session_timeout_student changed from \'1\' to \'722\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-18 00:05:08'),
(174, 5, 'user_approve', '', NULL, 'Approve user ID 37', NULL, NULL, NULL, NULL, '2025-11-05 12:05:40'),
(175, 5, 'user_approve', '', NULL, 'Approve user ID 37', NULL, NULL, NULL, NULL, '2025-11-05 12:05:45'),
(176, 5, 'user_approve', '', NULL, 'Approve user ID 40', NULL, NULL, NULL, NULL, '2025-11-05 12:12:12'),
(177, 5, 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'20\' to \'726\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 06:06:40'),
(178, 5, 'user_approve', '', NULL, 'Approve user ID 29', NULL, NULL, NULL, NULL, '2025-11-11 00:00:21'),
(179, 5, 'delete_user', '', NULL, 'Deleted user 40', NULL, NULL, NULL, NULL, '2025-11-13 03:37:46'),
(180, 5, 'assign_section', '', NULL, 'Assigned student ID 29 to section 7 (Section 4A)', NULL, NULL, NULL, NULL, '2025-11-15 16:25:14'),
(181, 5, 'assign_section', '', NULL, 'Assigned faculty ID 38 to section 7 (Section 4A)', NULL, NULL, NULL, NULL, '2025-11-15 16:25:41'),
(182, 5, 'assign_section', '', NULL, 'Assigned student ID 36 to section 4 (4C)', NULL, NULL, NULL, NULL, '2025-11-16 01:33:00'),
(183, 5, 'assign_section', '', NULL, 'Assigned student ID 36 to section 4 (4C)', NULL, NULL, NULL, NULL, '2025-11-16 01:40:13'),
(186, 5, 'user_disable', '', NULL, 'Disable user ID 4', NULL, NULL, NULL, NULL, '2025-11-16 04:45:27'),
(187, 5, 'user_enable', '', NULL, 'Enable user ID 4', NULL, NULL, NULL, NULL, '2025-11-16 04:45:31'),
(194, 5, 'assign_section', '', NULL, 'Assigned student ID 36 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-11-16 14:33:41'),
(195, 5, 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'20\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 00:38:22'),
(196, 5, 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 00:46:07'),
(197, 5, 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'20\' to \'720\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:16:46'),
(198, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:45:53'),
(199, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:46:05'),
(200, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:47:05'),
(201, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:47:16'),
(202, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:48:12'),
(203, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:48:12'),
(204, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:48:12'),
(205, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:48:13'),
(206, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:48:13'),
(207, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:48:13'),
(208, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:49:01'),
(209, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:49:01'),
(210, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:49:01'),
(211, 5, 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 08:49:01'),
(212, 5, 'assign_section', '', NULL, 'Assigned faculty ID 39 to section 10 (3A)', NULL, NULL, NULL, NULL, '2025-11-26 10:09:26'),
(213, 5, 'assign_section', '', NULL, 'Assigned student ID 37 to section 10 (3A)', NULL, NULL, NULL, NULL, '2025-11-26 10:09:55'),
(214, 5, 'user_approve', '', NULL, 'Approve user ID 44', NULL, NULL, NULL, NULL, '2025-11-26 10:22:32'),
(215, 5, 'assign_section', '', NULL, 'Assigned student ID 45 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-11-26 10:30:57'),
(216, 5, 'assign_section', '', NULL, 'Assigned faculty ID 38 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-11-26 10:31:49'),
(217, NULL, 'add_admin', '', NULL, 'Added admin \'earl\' (ID 10)', 'admin', 10, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 04:24:05'),
(218, NULL, 'add_admin', '', NULL, 'Added admin \'kra\' (ID 11)', 'admin', 11, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 04:25:31'),
(219, 5, 'approve_user', 'user', 43, 'Approved user \'22-07704\' (earl.banayo@gmail.com)', NULL, NULL, NULL, NULL, '2025-11-27 09:31:57'),
(220, 5, 'approve_user', 'user', 55, 'Approved user \'22-09090\' (earljohn.banayo@gmail.com)', NULL, NULL, NULL, NULL, '2025-11-27 09:32:10'),
(221, 5, 'add_user', '', NULL, 'Added faculty \'earlj\'', 'user', 56, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-27 10:43:12'),
(222, 5, 'add_user', '', NULL, 'Added faculty \'hhhhhhhhhhhhhhh\'', 'user', 57, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:31:59'),
(223, 5, 'add_user', '', NULL, 'Added faculty \'dhsdas\'', 'user', 58, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 15:46:00'),
(224, 5, 'update_system_settings', '', NULL, 'session_timeout_student changed from \'722\' to \'720\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-27 16:16:39'),
(225, 5, 'update_system_settings', '', NULL, 'smtp_host changed from \'\' to \'smtp.gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 15:30:19'),
(226, 5, 'update_system_settings', '', NULL, 'smtp_port changed from \'\' to \'587\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 15:30:20'),
(227, 5, 'update_system_settings', '', NULL, 'smtp_secure changed from \'\' to \'tls\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 15:30:20'),
(228, 5, 'update_system_settings', '', NULL, 'smtp_username changed from \'\' to \'cnahstestbank@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 15:30:20'),
(229, 5, 'update_system_settings', '', NULL, 'smtp_password changed from \'\' to \'ovuzhhrkztjxvuf\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 15:30:20'),
(230, 5, 'update_system_settings', '', NULL, 'smtp_auth changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 15:30:20');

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

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `course_code`, `course_name`, `description`, `credits`, `created_by`, `created_at`, `updated_at`) VALUES
(6, 'CS101', 'Introduction to Computer Science', NULL, 3, NULL, '2025-11-22 01:07:55', '2025-11-22 01:07:55'),
(7, 'MATH101', 'College Algebra', NULL, 3, NULL, '2025-11-22 01:07:55', '2025-11-22 01:07:55'),
(8, 'ENG101', 'English Composition', NULL, 3, NULL, '2025-11-22 01:07:55', '2025-11-22 01:07:55'),
(9, 'NURS101', 'Fundamentals of Nursing', NULL, 4, NULL, '2025-11-22 01:07:55', '2025-11-22 01:07:55'),
(10, 'BUS101', 'Business Administration', NULL, 3, NULL, '2025-11-22 01:07:55', '2025-11-22 01:07:55'),
(12, 'Sci1', 'Science', NULL, 0, 5, '2025-11-22 12:01:44', '2025-11-22 12:01:44'),
(14, 'SC1', 'Science', NULL, 0, 5, '2025-11-22 14:16:35', '2025-11-22 14:16:35');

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
-- Error reading structure for table exam_system.enrollment_requests: #1932 - Table &#039;exam_system.enrollment_requests&#039; doesn&#039;t exist in engine
-- Error reading data for table exam_system.enrollment_requests: #1064 - You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near &#039;FROM `exam_system`.`enrollment_requests`&#039; at line 1

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `course_id` bigint(20) UNSIGNED DEFAULT NULL,
  `faculty_id` bigint(20) UNSIGNED DEFAULT NULL,
  `section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` longtext DEFAULT NULL,
  `shuffle_questions` tinyint(1) NOT NULL DEFAULT 0,
  `shuffle_options` tinyint(1) NOT NULL DEFAULT 0,
  `prevent_backtracking` tinyint(1) NOT NULL DEFAULT 0,
  `show_results_after` tinyint(1) NOT NULL DEFAULT 0,
  `show_correct_answers` tinyint(1) NOT NULL DEFAULT 0,
  `allow_review` tinyint(1) NOT NULL DEFAULT 0,
  `require_webcam` tinyint(1) NOT NULL DEFAULT 0,
  `face_detection` tinyint(1) NOT NULL DEFAULT 0,
  `disable_copy_paste` tinyint(1) NOT NULL DEFAULT 0,
  `fullscreen_mode` tinyint(1) NOT NULL DEFAULT 0,
  `detect_tab_switch` tinyint(1) NOT NULL DEFAULT 0,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `required_pass_rate` decimal(5,2) DEFAULT 70.00 COMMENT 'Class-wide pass % required to unlock next level',
  `exam_series_id` int(11) DEFAULT NULL COMMENT 'Links to exam_series for grouped difficulty tiers'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `course_id`, `faculty_id`, `section_id`, `title`, `description`, `instructions`, `shuffle_questions`, `shuffle_options`, `prevent_backtracking`, `show_results_after`, `show_correct_answers`, `allow_review`, `require_webcam`, `face_detection`, `disable_copy_paste`, `fullscreen_mode`, `detect_tab_switch`, `course`, `status`, `difficulty_level`, `start_time`, `end_time`, `duration`, `require_fullscreen`, `max_violations`, `allow_copy`, `auto_submit_on_exit`, `passing_score`, `max_attempts`, `last_updated`, `question_count`, `total_questions`, `created_by`, `created_by_id`, `enrolled`, `is_practice`, `created_at`, `updated_at`, `required_pass_rate`, `exam_series_id`) VALUES
(4, NULL, 39, 1, 'EXAM 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, NULL, 'archived', 'easy', '2025-11-15 04:52:26', '2025-11-22 04:52:26', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-11-15 03:52:26', '2025-11-25 05:03:51', 70.00, NULL),
(5, NULL, 39, 4, 'Exam 2', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, NULL, 'archived', 'easy', '2025-11-15 05:36:52', '2025-11-22 05:36:52', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-11-15 04:36:52', '2025-11-25 05:03:51', 70.00, NULL),
(7, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', 'archived', 'easy', '2025-11-17 21:49:38', '2025-11-17 22:54:38', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 13:12:10', '2025-11-25 05:03:51', 70.00, NULL),
(9, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', 'archived', 'easy', '2025-11-17 22:00:00', '2025-11-17 23:00:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 13:58:08', '2025-11-25 05:03:51', 70.00, NULL),
(10, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 14:32:58', '2025-11-25 05:03:51', 70.00, NULL),
(11, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 14:36:33', '2025-11-25 05:03:51', 70.00, NULL),
(12, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 15:10:58', '2025-11-25 05:03:51', 70.00, NULL),
(13, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 15:16:47', '2025-11-25 05:03:51', 70.00, NULL),
(16, NULL, 38, 7, 'Test Exam - Difficulty Check', 'Testing difficulty level recording', 'Complete all questions', 1, 1, 0, 1, 0, 1, 0, 0, 1, 1, 0, NULL, 'archived', 'hard', '2025-11-17 23:57:00', '2025-11-18 00:57:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 22:57:18', '2025-11-25 05:03:51', 75.00, NULL),
(17, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 23:09:29', '2025-11-25 05:03:51', 70.00, NULL),
(18, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 23:15:25', '2025-11-25 05:03:51', 70.00, NULL),
(19, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 23:15:47', '2025-11-25 05:03:51', 70.00, NULL),
(20, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 21:15:00', '2025-11-19 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 23:16:09', '2025-11-25 05:03:51', 70.00, NULL),
(21, NULL, 38, 7, 'Test Exam - Full Integration', 'Testing all fields', 'Complete all questions carefully', 1, 1, 0, 1, 0, 1, 0, 0, 1, 1, 0, NULL, 'archived', 'hard', '2025-11-18 00:30:29', '2025-11-18 01:30:29', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 23:30:29', '2025-11-25 05:03:51', 75.00, NULL),
(22, NULL, 38, 7, 'Test Exam - Full Integration', 'Testing all fields', 'Complete all questions carefully', 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'hard', '2025-11-18 00:30:00', '2025-11-18 01:30:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, 38, 0, 0, '2025-11-17 23:32:56', '2025-11-25 05:03:51', 70.00, NULL),
(24, NULL, 38, 7, 'exam2', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-18 17:15:00', '2025-11-18 18:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-18 08:16:14', '2025-11-25 05:03:51', 70.00, NULL),
(25, NULL, 38, 7, 'exam2', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 16:30:00', '2025-11-19 17:30:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-18 13:42:39', '2025-11-25 05:03:51', 70.00, NULL),
(26, NULL, 38, 7, 'exam2', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', '', 'easy', '2025-11-26 11:45:00', '2025-11-26 12:45:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-18 13:44:43', '2025-11-26 05:20:10', 70.00, NULL),
(27, NULL, 38, 7, 'exam 3', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 01:15:00', '2025-11-19 02:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-18 17:16:06', '2025-11-25 05:03:51', 70.00, NULL),
(28, NULL, 38, 7, 'exam 4', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 08:00:00', '2025-11-19 09:00:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-18 23:58:35', '2025-11-25 05:03:51', 70.00, NULL),
(29, NULL, 38, 7, 'exam 5', NULL, NULL, 1, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 11:30:00', '2025-11-19 12:30:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-19 03:25:18', '2025-11-25 05:03:51', 70.00, NULL),
(30, NULL, 38, 7, 'exam 7', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 12:15:00', '2025-11-19 13:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-19 04:10:13', '2025-11-25 05:03:51', 70.00, NULL),
(31, NULL, 38, 7, 'exam 9', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 12:15:00', '2025-11-19 13:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-19 04:12:21', '2025-11-25 05:03:51', 70.00, NULL),
(32, NULL, 38, 7, 'exam 5', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 12:45:00', '2025-11-19 13:45:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-19 04:27:57', '2025-11-25 05:03:51', 70.00, NULL),
(33, NULL, 38, 7, 'exam 5', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 12:30:00', '2025-11-19 13:30:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-19 04:33:21', '2025-11-25 05:03:51', 70.00, NULL),
(34, NULL, 38, 7, 'Exam 10', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 15:40:00', '2025-11-19 16:40:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-19 07:37:10', '2025-11-25 05:03:51', 70.00, NULL),
(35, NULL, 38, 7, 'exam 10', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 16:15:00', '2025-11-19 17:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-19 08:14:33', '2025-11-25 05:03:51', 70.00, NULL),
(36, NULL, 38, 7, 'exam 11', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-19 16:25:00', '2025-11-19 17:25:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-19 08:25:26', '2025-11-25 05:03:51', 70.00, NULL),
(37, NULL, 38, 7, 'NERSING', 'mas masarap mang apak ng tao', NULL, 0, 0, 1, 1, 0, 0, 0, 0, 1, 1, 1, '', 'archived', 'easy', '2025-11-20 11:35:00', '2025-11-20 12:35:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 3, NULL, 38, 0, 0, '2025-11-20 03:39:15', '2025-11-25 05:03:51', 100.00, NULL),
(38, NULL, NULL, NULL, 'Question Bank', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, NULL, 'draft', 'easy', NULL, NULL, NULL, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, NULL, NULL, 0, 0, '2025-11-20 18:21:11', '2025-11-20 18:21:11', 70.00, NULL),
(39, NULL, 38, NULL, 'Question Bank', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'Question Bank', 'draft', 'easy', NULL, NULL, NULL, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, 'faculty', 38, 0, 0, '2025-11-21 02:09:11', '2025-11-21 02:09:11', 70.00, NULL),
(40, NULL, 38, NULL, 'Question Bank', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, '4A', 'draft', 'easy', NULL, NULL, NULL, 1, 3, 0, 0, 70.00, 1, NULL, NULL, NULL, 'faculty', 38, 0, 0, '2025-11-23 17:59:00', '2025-11-23 17:59:00', 70.00, NULL),
(49, NULL, 38, 7, 'exam 3', NULL, NULL, 1, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 11:37:00', '2025-11-26 12:37:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 3, NULL, 38, 0, 0, '2025-11-26 03:59:13', '2025-11-26 04:38:46', 70.00, NULL),
(51, NULL, 38, 7, 'Math', NULL, NULL, 0, 0, 0, 1, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-25 19:00:00', '2025-11-25 20:00:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 3, NULL, 38, 0, 0, '2025-11-26 04:41:52', '2025-11-26 04:41:52', 70.00, NULL),
(53, NULL, 38, 7, 'Math 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 13:29:00', '2025-11-26 14:29:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-26 05:21:40', '2025-11-26 07:26:22', 70.00, NULL),
(54, NULL, 38, 7, 'Math', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 13:23:00', '2025-11-26 14:23:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-26 05:41:28', '2025-11-26 07:26:22', 70.00, NULL),
(55, NULL, 38, 7, 'sad', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 13:09:00', '2025-11-26 14:09:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-26 05:46:34', '2025-11-26 07:26:22', 70.00, NULL),
(56, NULL, 38, 7, 'Science', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 16:30:00', '2025-11-26 17:30:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-26 07:28:02', '2025-11-26 10:04:03', 70.00, NULL),
(57, NULL, 38, 7, 'Math', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 15:24:00', '2025-11-26 16:24:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-26 07:29:56', '2025-11-26 08:28:41', 70.00, NULL),
(58, NULL, 38, 7, 'mathhhhh', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 15:50:00', '2025-11-26 16:50:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-26 07:48:32', '2025-11-26 08:58:41', 70.00, NULL),
(59, NULL, 38, 7, 'quiz 1', NULL, NULL, 1, 1, 1, 1, 1, 1, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-26 18:31:00', '2025-11-26 19:31:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-26 10:34:08', '2025-11-26 17:53:29', 70.00, NULL),
(60, NULL, 38, 7, 'quiz 2', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-27 07:16:00', '2025-11-27 09:16:00', 120, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-26 23:13:40', '2025-11-27 04:34:03', 70.00, NULL),
(63, NULL, 38, 7, 'Midterm', NULL, NULL, 0, 0, 0, 1, 1, 1, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-27 15:45:00', '2025-11-27 16:45:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-27 06:44:15', '2025-11-27 13:11:15', 70.00, NULL),
(64, NULL, 38, 7, 'Quiz 3', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-27 16:15:00', '2025-11-27 17:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-27 08:12:30', '2025-11-27 13:11:15', 70.00, NULL),
(65, NULL, 38, 7, 'exam 1', NULL, NULL, 1, 1, 1, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-27 21:15:00', '2025-11-27 22:15:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 3, NULL, 38, 0, 0, '2025-11-27 13:15:54', '2025-11-27 14:45:57', 70.00, NULL),
(66, NULL, 38, 7, 'quiz 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-27 21:17:00', '2025-11-27 22:17:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 1, NULL, 38, 0, 0, '2025-11-27 13:18:50', '2025-11-27 14:45:57', 70.00, NULL),
(67, NULL, 38, 7, 'Exam 2', NULL, NULL, 1, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, '', '', 'easy', '2025-11-27 23:41:00', '2025-11-28 00:41:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-27 15:41:46', '2025-11-28 01:32:09', 70.00, NULL),
(68, NULL, 38, 7, 'exam 1', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 'Science', '', 'easy', '2025-11-28 00:09:00', '2025-11-28 01:09:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-27 16:08:01', '2025-11-28 01:32:09', 70.00, NULL),
(69, NULL, 38, 7, 'Quiz 5', NULL, NULL, 1, 1, 1, 1, 1, 1, 0, 0, 1, 1, 1, 'Science', 'active', 'easy', '2025-11-28 16:04:00', '2025-11-28 17:04:00', 60, 1, 3, 0, 0, 70.00, 1, NULL, NULL, 2, NULL, 38, 0, 0, '2025-11-28 08:08:34', '2025-11-28 08:08:34', 70.00, NULL);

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `penalty_percent` decimal(5,2) DEFAULT 0.00 COMMENT 'Penalty applied due to violations',
  `adjusted_score` decimal(5,2) DEFAULT NULL COMMENT 'Score after penalties'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `exam_attempts`
--
DELIMITER $$
CREATE TRIGGER `after_exam_attempt_complete` AFTER UPDATE ON `exam_attempts` FOR EACH ROW BEGIN
  DECLARE v_series_id INT;
  DECLARE v_difficulty ENUM('easy','medium','hard','expert');
  
  -- Only trigger if status changed to 'completed'
  IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
    -- Get series and difficulty from exam
    SELECT exam_series_id, difficulty_level
    INTO v_series_id, v_difficulty
    FROM exams
    WHERE id = NEW.exam_id
    LIMIT 1;
    
    -- If exam is part of a series, recompute status
    IF v_series_id IS NOT NULL THEN
      CALL compute_level_status(v_series_id, v_difficulty);
    END IF;
  END IF;
END
$$
DELIMITER ;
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
-- Table structure for table `exam_custom_questions`
--

CREATE TABLE `exam_custom_questions` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','short_answer','essay') NOT NULL DEFAULT 'multiple_choice',
  `difficulty` enum('easy','medium','hard','expert') NOT NULL DEFAULT 'easy',
  `explanation` text DEFAULT NULL,
  `points` decimal(5,2) NOT NULL DEFAULT 1.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_custom_questions`
--

INSERT INTO `exam_custom_questions` (`id`, `exam_id`, `question_text`, `question_type`, `difficulty`, `explanation`, `points`, `created_at`, `updated_at`) VALUES
(1, 24, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-18 08:16:14', '2025-11-18 08:16:14'),
(2, 25, '2+2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-18 13:42:39', '2025-11-18 13:42:39'),
(3, 25, '2+4', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-18 13:42:39', '2025-11-18 13:42:39'),
(4, 26, '1+1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-18 13:44:44', '2025-11-18 13:44:44'),
(5, 27, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-18 17:16:06', '2025-11-18 17:16:06'),
(6, 28, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-18 23:58:35', '2025-11-18 23:58:35'),
(7, 29, '2 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 03:25:18', '2025-11-19 03:25:18'),
(8, 29, '2 - 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 03:25:18', '2025-11-19 03:25:18'),
(9, 30, '4 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 04:10:13', '2025-11-19 04:10:13'),
(10, 30, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 04:10:13', '2025-11-19 04:10:13'),
(11, 31, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 04:12:21', '2025-11-19 04:12:21'),
(12, 32, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 04:27:57', '2025-11-19 04:27:57'),
(13, 33, '2 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 04:33:21', '2025-11-19 04:33:21'),
(14, 34, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 07:37:10', '2025-11-19 07:37:10'),
(15, 34, '2 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 07:37:10', '2025-11-19 07:37:10'),
(16, 35, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 08:14:33', '2025-11-19 08:14:33'),
(17, 35, '2 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 08:14:34', '2025-11-19 08:14:34'),
(18, 36, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 08:25:26', '2025-11-19 08:25:26'),
(19, 36, '3 + 3', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-19 08:25:26', '2025-11-19 08:25:26'),
(20, 37, 'san mo lalagay', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(21, 37, '1+1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(22, 37, 'ano ang tawag sa aso?', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(24, 49, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(25, 49, '2 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(26, 49, '1 x 5', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(27, 51, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(28, 51, '3 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(29, 51, '2 x 5', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(31, 53, '2 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 05:21:40', '2025-11-26 05:21:40'),
(32, 53, '5 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 05:21:40', '2025-11-26 05:21:40'),
(33, 54, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 05:41:28', '2025-11-26 05:41:28'),
(34, 55, 'assadasd', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 05:46:34', '2025-11-26 05:46:34'),
(35, 56, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 07:28:02', '2025-11-26 07:28:02'),
(36, 57, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 07:29:56', '2025-11-26 07:29:56'),
(37, 58, '2 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 07:48:32', '2025-11-26 07:48:32'),
(38, 59, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(39, 59, '2 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(40, 60, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-26 23:13:40', '2025-11-26 23:13:40'),
(41, 63, '1+1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 06:44:15', '2025-11-27 06:44:15'),
(42, 63, '2+2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 06:44:15', '2025-11-27 06:44:15'),
(43, 64, '1 + 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(44, 64, '2 x 3', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(45, 65, '2 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(46, 65, '5 + 5', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(47, 65, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(48, 66, 'sdasdas', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 13:18:50', '2025-11-27 13:18:50'),
(49, 67, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(50, 67, '2 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(51, 68, '1 x 1', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(52, 68, '2 + 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(53, 69, '2 x 2', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-28 08:08:34', '2025-11-28 08:08:34'),
(54, 69, '2 x 3', 'multiple_choice', 'easy', NULL, 1.00, '2025-11-28 08:08:34', '2025-11-28 08:08:34');

-- --------------------------------------------------------

--
-- Table structure for table `exam_custom_question_options`
--

CREATE TABLE `exam_custom_question_options` (
  `id` int(11) NOT NULL,
  `custom_question_id` int(11) NOT NULL,
  `option_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_custom_question_options`
--

INSERT INTO `exam_custom_question_options` (`id`, `custom_question_id`, `option_text`, `is_correct`, `created_at`) VALUES
(1, 1, '2', 1, '2025-11-18 08:16:14'),
(2, 1, '1', 0, '2025-11-18 08:16:14'),
(3, 2, '4', 1, '2025-11-18 13:42:39'),
(4, 2, '1', 0, '2025-11-18 13:42:39'),
(5, 3, '6', 1, '2025-11-18 13:42:39'),
(6, 3, '2', 0, '2025-11-18 13:42:39'),
(7, 4, '1', 0, '2025-11-18 13:44:44'),
(8, 4, '2', 1, '2025-11-18 13:44:44'),
(9, 5, '2', 1, '2025-11-18 17:16:06'),
(10, 5, '3', 0, '2025-11-18 17:16:06'),
(11, 6, '2', 1, '2025-11-18 23:58:35'),
(12, 6, '3', 0, '2025-11-18 23:58:35'),
(13, 7, '2', 0, '2025-11-19 03:25:18'),
(14, 7, '4', 1, '2025-11-19 03:25:18'),
(15, 8, '1', 1, '2025-11-19 03:25:18'),
(16, 8, '2', 0, '2025-11-19 03:25:18'),
(17, 9, '2', 0, '2025-11-19 04:10:13'),
(18, 9, '6', 1, '2025-11-19 04:10:13'),
(19, 10, '2', 1, '2025-11-19 04:10:13'),
(20, 10, '3', 0, '2025-11-19 04:10:13'),
(21, 11, '2', 1, '2025-11-19 04:12:21'),
(22, 11, '4', 0, '2025-11-19 04:12:21'),
(23, 12, '2', 1, '2025-11-19 04:27:57'),
(24, 12, '3', 0, '2025-11-19 04:27:57'),
(25, 13, '4', 1, '2025-11-19 04:33:21'),
(26, 13, '2', 0, '2025-11-19 04:33:21'),
(27, 14, '2', 1, '2025-11-19 07:37:10'),
(28, 14, '3', 0, '2025-11-19 07:37:10'),
(29, 15, '3', 0, '2025-11-19 07:37:10'),
(30, 15, '4', 1, '2025-11-19 07:37:10'),
(31, 16, '2', 1, '2025-11-19 08:14:33'),
(32, 16, '3', 0, '2025-11-19 08:14:33'),
(33, 17, '4', 1, '2025-11-19 08:14:34'),
(34, 17, '5', 0, '2025-11-19 08:14:34'),
(35, 18, '2', 1, '2025-11-19 08:25:26'),
(36, 18, '3', 0, '2025-11-19 08:25:26'),
(37, 19, '4', 1, '2025-11-19 08:25:26'),
(38, 19, '6', 0, '2025-11-19 08:25:26'),
(39, 20, 'pitsel', 1, '2025-11-20 03:39:15'),
(40, 20, 'tabo', 0, '2025-11-20 03:39:15'),
(41, 21, '4', 1, '2025-11-20 03:39:15'),
(42, 21, '3', 0, '2025-11-20 03:39:15'),
(43, 22, 'allowed', 0, '2025-11-20 03:39:15'),
(44, 22, 'dog', 1, '2025-11-20 03:39:15'),
(47, 24, '1', 1, '2025-11-26 03:59:13'),
(48, 24, '2', 0, '2025-11-26 03:59:13'),
(49, 25, '4', 1, '2025-11-26 03:59:13'),
(50, 25, '2', 0, '2025-11-26 03:59:13'),
(51, 26, '5', 1, '2025-11-26 03:59:13'),
(52, 26, '1', 0, '2025-11-26 03:59:13'),
(53, 27, '1', 1, '2025-11-26 04:41:52'),
(54, 27, '2', 0, '2025-11-26 04:41:52'),
(55, 28, '6', 1, '2025-11-26 04:41:52'),
(56, 28, '2', 0, '2025-11-26 04:41:52'),
(57, 29, '10', 1, '2025-11-26 04:41:52'),
(58, 29, '5', 0, '2025-11-26 04:41:52'),
(61, 31, '4', 1, '2025-11-26 05:21:40'),
(62, 31, '2', 0, '2025-11-26 05:21:40'),
(63, 32, '5', 1, '2025-11-26 05:21:40'),
(64, 32, '2', 0, '2025-11-26 05:21:40'),
(65, 33, '2', 0, '2025-11-26 05:41:28'),
(66, 33, '1', 1, '2025-11-26 05:41:28'),
(67, 34, 'asdsadaas', 1, '2025-11-26 05:46:34'),
(68, 34, 'asdasdas', 0, '2025-11-26 05:46:34'),
(69, 35, '1', 1, '2025-11-26 07:28:02'),
(70, 35, '2', 0, '2025-11-26 07:28:02'),
(71, 36, '2', 0, '2025-11-26 07:29:56'),
(72, 36, '1', 1, '2025-11-26 07:29:56'),
(73, 37, '4', 1, '2025-11-26 07:48:32'),
(74, 37, '2', 0, '2025-11-26 07:48:32'),
(75, 38, '1', 1, '2025-11-26 10:34:08'),
(76, 38, '2', 0, '2025-11-26 10:34:08'),
(77, 38, '3', 0, '2025-11-26 10:34:08'),
(78, 39, '5', 0, '2025-11-26 10:34:08'),
(79, 39, '4', 1, '2025-11-26 10:34:08'),
(80, 39, '3', 0, '2025-11-26 10:34:08'),
(81, 40, '1', 1, '2025-11-26 23:13:40'),
(82, 40, '2', 0, '2025-11-26 23:13:40'),
(83, 41, '2', 1, '2025-11-27 06:44:15'),
(84, 41, '3', 0, '2025-11-27 06:44:15'),
(85, 42, '4', 1, '2025-11-27 06:44:15'),
(86, 42, '6', 0, '2025-11-27 06:44:15'),
(87, 43, '2', 1, '2025-11-27 08:12:30'),
(88, 43, '3', 0, '2025-11-27 08:12:30'),
(89, 44, '6', 1, '2025-11-27 08:12:30'),
(90, 44, '2', 0, '2025-11-27 08:12:30'),
(91, 45, '4', 1, '2025-11-27 13:15:54'),
(92, 45, '2', 0, '2025-11-27 13:15:54'),
(93, 46, '10', 1, '2025-11-27 13:15:54'),
(94, 46, '20', 0, '2025-11-27 13:15:54'),
(95, 47, '1', 1, '2025-11-27 13:15:54'),
(96, 47, '2', 0, '2025-11-27 13:15:54'),
(97, 48, 'sadsad', 1, '2025-11-27 13:18:50'),
(98, 48, 'asdasd', 0, '2025-11-27 13:18:50'),
(99, 49, '1', 1, '2025-11-27 15:41:46'),
(100, 49, '2', 0, '2025-11-27 15:41:46'),
(101, 50, '4', 1, '2025-11-27 15:41:46'),
(102, 50, '2', 0, '2025-11-27 15:41:46'),
(103, 51, '2', 0, '2025-11-27 16:08:01'),
(104, 51, '1', 1, '2025-11-27 16:08:01'),
(105, 52, '4', 1, '2025-11-27 16:08:01'),
(106, 52, '3', 0, '2025-11-27 16:08:01'),
(107, 53, '4', 1, '2025-11-28 08:08:34'),
(108, 53, '2', 0, '2025-11-28 08:08:34'),
(109, 54, '6', 1, '2025-11-28 08:08:34'),
(110, 54, '2', 0, '2025-11-28 08:08:34');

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
-- Table structure for table `exam_level_status`
--

CREATE TABLE `exam_level_status` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `exam_series_id` int(11) NOT NULL,
  `difficulty_level` enum('easy','medium','hard','expert') NOT NULL,
  `exam_id` int(11) DEFAULT NULL COMMENT 'Current exam for this level',
  `total_attempts` int(11) NOT NULL DEFAULT 0,
  `total_passes` int(11) NOT NULL DEFAULT 0,
  `violation_penalties` int(11) NOT NULL DEFAULT 0 COMMENT 'Deductions from confirmed violations',
  `adjusted_pass_rate` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Pass rate after penalties',
  `status` enum('locked','open','completed','reset') NOT NULL DEFAULT 'locked',
  `unlock_date` datetime DEFAULT NULL COMMENT 'When level was unlocked',
  `reset_count` int(11) NOT NULL DEFAULT 0 COMMENT 'How many times level was reset due to violations',
  `last_computed` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- Table structure for table `exam_participants`
--

CREATE TABLE `exam_participants` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `section_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('pending','in_progress','completed','absent') NOT NULL DEFAULT 'pending',
  `invited_at` timestamp NULL DEFAULT current_timestamp(),
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_participants`
--

INSERT INTO `exam_participants` (`id`, `exam_id`, `student_id`, `section_id`, `status`, `invited_at`, `started_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 7, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(2, 9, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(3, 10, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(4, 11, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(5, 12, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(6, 13, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(7, 16, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(8, 17, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(9, 18, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(10, 19, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(11, 20, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(12, 21, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(13, 22, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(14, 24, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(15, 25, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(16, 26, 29, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(17, 7, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(18, 9, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(19, 10, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(20, 11, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(21, 12, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(22, 13, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(23, 16, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(24, 17, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(25, 18, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(26, 19, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(27, 20, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(28, 21, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(29, 22, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(30, 24, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(31, 25, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(32, 26, 36, 7, 'pending', '2025-11-18 14:40:41', NULL, NULL, '2025-11-18 14:40:41', '2025-11-18 14:40:41'),
(64, 27, 29, 7, 'pending', '2025-11-18 17:16:06', NULL, NULL, '2025-11-18 17:16:06', '2025-11-18 17:16:06'),
(65, 27, 36, 7, 'pending', '2025-11-18 17:16:06', NULL, NULL, '2025-11-18 17:16:06', '2025-11-18 17:16:06'),
(66, 28, 29, 7, 'pending', '2025-11-18 23:58:35', NULL, NULL, '2025-11-18 23:58:35', '2025-11-18 23:58:35'),
(67, 28, 36, 7, 'pending', '2025-11-18 23:58:35', NULL, NULL, '2025-11-18 23:58:35', '2025-11-18 23:58:35'),
(70, 29, 29, 7, 'pending', '2025-11-19 03:25:18', NULL, NULL, '2025-11-19 03:25:18', '2025-11-19 03:25:18'),
(71, 29, 36, 7, 'pending', '2025-11-19 03:25:18', NULL, NULL, '2025-11-19 03:25:18', '2025-11-19 03:25:18'),
(72, 30, 29, 7, 'pending', '2025-11-19 04:10:13', NULL, NULL, '2025-11-19 04:10:13', '2025-11-19 04:10:13'),
(73, 30, 36, 7, 'pending', '2025-11-19 04:10:13', NULL, NULL, '2025-11-19 04:10:13', '2025-11-19 04:10:13'),
(74, 31, 29, 7, 'pending', '2025-11-19 04:12:21', NULL, NULL, '2025-11-19 04:12:21', '2025-11-19 04:12:21'),
(75, 31, 36, 7, 'pending', '2025-11-19 04:12:21', NULL, NULL, '2025-11-19 04:12:21', '2025-11-19 04:12:21'),
(76, 32, 29, 7, 'pending', '2025-11-19 04:27:57', NULL, NULL, '2025-11-19 04:27:57', '2025-11-19 04:27:57'),
(77, 32, 36, 7, 'pending', '2025-11-19 04:27:57', NULL, NULL, '2025-11-19 04:27:57', '2025-11-19 04:27:57'),
(78, 33, 29, 7, 'pending', '2025-11-19 04:33:21', NULL, NULL, '2025-11-19 04:33:21', '2025-11-19 04:33:21'),
(79, 33, 36, 7, 'pending', '2025-11-19 04:33:21', NULL, NULL, '2025-11-19 04:33:21', '2025-11-19 04:33:21'),
(80, 34, 29, 7, 'pending', '2025-11-19 07:37:10', NULL, NULL, '2025-11-19 07:37:10', '2025-11-19 07:37:10'),
(81, 34, 36, 7, 'pending', '2025-11-19 07:37:10', NULL, NULL, '2025-11-19 07:37:10', '2025-11-19 07:37:10'),
(82, 35, 29, 7, 'pending', '2025-11-19 08:14:34', NULL, NULL, '2025-11-19 08:14:34', '2025-11-19 08:14:34'),
(83, 35, 36, 7, 'pending', '2025-11-19 08:14:34', NULL, NULL, '2025-11-19 08:14:34', '2025-11-19 08:14:34'),
(84, 36, 29, 7, 'pending', '2025-11-19 08:25:26', NULL, NULL, '2025-11-19 08:25:26', '2025-11-19 08:25:26'),
(85, 36, 36, 7, 'pending', '2025-11-19 08:25:26', NULL, NULL, '2025-11-19 08:25:26', '2025-11-19 08:25:26'),
(86, 37, 29, 7, 'pending', '2025-11-20 03:39:15', NULL, NULL, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(87, 37, 36, 7, 'pending', '2025-11-20 03:39:15', NULL, NULL, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(92, 49, 29, 7, 'pending', '2025-11-26 03:59:13', NULL, NULL, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(93, 49, 36, 7, 'pending', '2025-11-26 03:59:13', NULL, NULL, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(94, 51, 29, 7, 'pending', '2025-11-26 04:41:52', NULL, NULL, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(95, 51, 36, 7, 'pending', '2025-11-26 04:41:52', NULL, NULL, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(98, 53, 29, 7, 'pending', '2025-11-26 05:21:40', NULL, NULL, '2025-11-26 05:21:40', '2025-11-26 05:21:40'),
(99, 53, 36, 7, 'pending', '2025-11-26 05:21:40', NULL, NULL, '2025-11-26 05:21:40', '2025-11-26 05:21:40'),
(100, 54, 29, 7, 'pending', '2025-11-26 05:41:28', NULL, NULL, '2025-11-26 05:41:28', '2025-11-26 05:41:28'),
(101, 54, 36, 7, 'pending', '2025-11-26 05:41:28', NULL, NULL, '2025-11-26 05:41:28', '2025-11-26 05:41:28'),
(102, 55, 29, 7, 'pending', '2025-11-26 05:46:34', NULL, NULL, '2025-11-26 05:46:34', '2025-11-26 05:46:34'),
(103, 55, 36, 7, 'pending', '2025-11-26 05:46:34', NULL, NULL, '2025-11-26 05:46:34', '2025-11-26 05:46:34'),
(104, 56, 29, 7, 'pending', '2025-11-26 07:28:02', NULL, NULL, '2025-11-26 07:28:02', '2025-11-26 07:28:02'),
(105, 56, 36, 7, 'pending', '2025-11-26 07:28:02', NULL, NULL, '2025-11-26 07:28:02', '2025-11-26 07:28:02'),
(106, 57, 29, 7, 'pending', '2025-11-26 07:29:56', NULL, NULL, '2025-11-26 07:29:56', '2025-11-26 07:29:56'),
(107, 57, 36, 7, 'pending', '2025-11-26 07:29:56', NULL, NULL, '2025-11-26 07:29:56', '2025-11-26 07:29:56'),
(108, 58, 29, 7, 'pending', '2025-11-26 07:48:32', NULL, NULL, '2025-11-26 07:48:32', '2025-11-26 07:48:32'),
(109, 58, 36, 7, 'pending', '2025-11-26 07:48:32', NULL, NULL, '2025-11-26 07:48:32', '2025-11-26 07:48:32'),
(110, 59, 29, 7, 'pending', '2025-11-26 10:34:08', NULL, NULL, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(111, 59, 36, 7, 'pending', '2025-11-26 10:34:08', NULL, NULL, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(112, 59, 45, 7, 'pending', '2025-11-26 10:34:08', NULL, NULL, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(113, 60, 29, 7, 'pending', '2025-11-26 23:13:41', NULL, NULL, '2025-11-26 23:13:41', '2025-11-26 23:13:41'),
(114, 60, 36, 7, 'pending', '2025-11-26 23:13:41', NULL, NULL, '2025-11-26 23:13:41', '2025-11-26 23:13:41'),
(115, 60, 45, 7, 'pending', '2025-11-26 23:13:41', NULL, NULL, '2025-11-26 23:13:41', '2025-11-26 23:13:41'),
(116, 63, 29, 7, 'pending', '2025-11-27 06:44:16', NULL, NULL, '2025-11-27 06:44:16', '2025-11-27 06:44:16'),
(117, 63, 36, 7, 'pending', '2025-11-27 06:44:16', NULL, NULL, '2025-11-27 06:44:16', '2025-11-27 06:44:16'),
(118, 63, 45, 7, 'pending', '2025-11-27 06:44:16', NULL, NULL, '2025-11-27 06:44:16', '2025-11-27 06:44:16'),
(119, 64, 29, 7, 'pending', '2025-11-27 08:12:30', NULL, NULL, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(120, 64, 36, 7, 'pending', '2025-11-27 08:12:30', NULL, NULL, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(121, 64, 45, 7, 'pending', '2025-11-27 08:12:30', NULL, NULL, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(122, 65, 29, 7, 'pending', '2025-11-27 13:15:54', NULL, NULL, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(123, 65, 36, 7, 'pending', '2025-11-27 13:15:54', NULL, NULL, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(124, 65, 45, 7, 'pending', '2025-11-27 13:15:54', NULL, NULL, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(125, 66, 29, 7, 'pending', '2025-11-27 13:18:50', NULL, NULL, '2025-11-27 13:18:50', '2025-11-27 13:18:50'),
(126, 66, 36, 7, 'pending', '2025-11-27 13:18:50', NULL, NULL, '2025-11-27 13:18:50', '2025-11-27 13:18:50'),
(127, 66, 45, 7, 'pending', '2025-11-27 13:18:50', NULL, NULL, '2025-11-27 13:18:50', '2025-11-27 13:18:50'),
(128, 67, 29, 7, 'pending', '2025-11-27 15:41:46', NULL, NULL, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(129, 67, 36, 7, 'pending', '2025-11-27 15:41:46', NULL, NULL, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(130, 67, 45, 7, 'pending', '2025-11-27 15:41:46', NULL, NULL, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(134, 68, 29, 7, 'pending', '2025-11-27 16:08:01', NULL, NULL, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(135, 68, 36, 7, 'pending', '2025-11-27 16:08:01', NULL, NULL, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(136, 68, 45, 7, 'pending', '2025-11-27 16:08:01', NULL, NULL, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(137, 69, 36, 7, 'pending', '2025-11-28 08:08:34', NULL, NULL, '2025-11-28 08:08:34', '2025-11-28 08:08:34'),
(138, 69, 45, 7, 'pending', '2025-11-28 08:08:34', NULL, NULL, '2025-11-28 08:08:34', '2025-11-28 08:08:34');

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
(111, 15, 'Integral of 1/x dx?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(112, 15, 'Heisenberg principle relates?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(113, 15, 'CRISPR is used for?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(114, 15, 'HTTP status 201 means?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(115, 15, 'Sorting average O(n log n)?', 'multiple_choice', 1.00, 60, 'easy', '2025-09-03 20:42:01', '2025-09-03 20:42:01'),
(156, 38, '1 + 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-20 18:21:11', '2025-11-20 18:21:11'),
(157, 38, '1 + 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-20 18:21:20', '2025-11-20 18:21:20'),
(158, 38, '1 + 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-20 18:21:28', '2025-11-20 18:21:28'),
(159, 38, '1 + 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-20 18:28:48', '2025-11-20 18:28:48'),
(160, 38, '1 + 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-21 00:45:18', '2025-11-21 00:45:18'),
(161, 38, 'sadahsdsagdas', 'multiple_choice', 1.00, 60, 'easy', '2025-11-21 00:45:41', '2025-11-21 00:45:41'),
(163, 39, '1 + 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:08:29', '2025-11-23 17:08:29'),
(164, 39, '2 + 2', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:26:41', '2025-11-23 17:26:41'),
(165, 39, '3 + 3', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:29:15', '2025-11-23 17:29:15'),
(166, 39, '2+ 2', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:31:47', '2025-11-23 17:31:47'),
(167, 39, 'hasdas', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:37:09', '2025-11-23 17:37:09'),
(168, 39, '1 x 1 ', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:41:30', '2025-11-23 17:41:30'),
(169, 39, '1 x 3', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:44:31', '2025-11-23 17:44:31'),
(170, 39, '1 x 5', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:49:13', '2025-11-23 17:49:13'),
(171, 40, '1 x 1', 'multiple_choice', 1.00, 60, 'easy', '2025-11-23 17:59:01', '2025-11-23 17:59:01'),
(172, 40, '2x2', 'multiple_choice', 1.00, 60, 'medium', '2025-11-23 17:59:33', '2025-11-23 17:59:33'),
(173, 39, 'How do scientists share their findings?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:26', '2025-11-26 01:30:26'),
(174, 39, 'What process do scientists share their findings?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:26', '2025-11-26 01:30:26'),
(175, 39, 'How do scientists share their findings for educational purposes?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:26', '2025-11-26 01:30:26'),
(176, 39, 'Why do some objects sink while others float?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:26', '2025-11-26 01:30:26'),
(177, 39, 'What is the purpose of a control group?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:27', '2025-11-26 01:30:27'),
(178, 39, 'What is the difference between heat and temperature?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:49', '2025-11-26 01:30:49'),
(179, 39, 'How do you measure liquid volume?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:49', '2025-11-26 01:30:49'),
(180, 39, 'What is the difference between heat and temperature for educational purposes?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:49', '2025-11-26 01:30:49'),
(181, 39, 'What makes an experiment fair?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:49', '2025-11-26 01:30:49'),
(182, 39, 'Why do some objects sink while others float?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-26 01:30:49', '2025-11-26 01:30:49'),
(183, 39, 'How do you measure liquid volume?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:13:37', '2025-11-27 08:13:37'),
(184, 39, 'What makes an experiment fair?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:13:37', '2025-11-27 08:13:37'),
(185, 39, 'Why do we have seasons?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:13:38', '2025-11-27 08:13:38'),
(186, 39, 'Why do some objects sink while others float?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:13:38', '2025-11-27 08:13:38'),
(187, 39, 'What tool is used to measure mass?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:13:38', '2025-11-27 08:13:38'),
(188, 39, 'Why do we have seasons?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:14:16', '2025-11-27 08:14:16'),
(189, 39, 'What is the difference between a physical and chemical change?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:14:17', '2025-11-27 08:14:17'),
(190, 39, 'What is the difference between heat and temperature?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:14:17', '2025-11-27 08:14:17'),
(191, 39, 'What are the three basic states of matter?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:14:17', '2025-11-27 08:14:17'),
(192, 39, 'Why do some objects sink while others float?', 'multiple_choice', 1.00, 60, 'easy', '2025-11-27 08:14:18', '2025-11-27 08:14:18');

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
(621, 159, '2', 1, '2025-11-20 18:28:48'),
(622, 159, '3', 0, '2025-11-20 18:28:48'),
(623, 160, '2', 1, '2025-11-21 00:45:18'),
(624, 160, '3', 0, '2025-11-21 00:45:18'),
(625, 161, 'sadsadasdas', 1, '2025-11-21 00:45:41'),
(626, 161, 'asdasdsadasa', 0, '2025-11-21 00:45:41'),
(629, 163, '2 ', 1, '2025-11-23 17:08:29'),
(630, 163, '3', 0, '2025-11-23 17:08:29'),
(631, 164, '5', 0, '2025-11-23 17:26:41'),
(632, 164, '4', 1, '2025-11-23 17:26:41'),
(633, 165, '6', 1, '2025-11-23 17:29:15'),
(634, 165, '3', 0, '2025-11-23 17:29:15'),
(635, 166, '4', 1, '2025-11-23 17:31:47'),
(636, 166, '5', 0, '2025-11-23 17:31:47'),
(637, 167, 'asdasd', 1, '2025-11-23 17:37:09'),
(638, 167, 'asdsa', 0, '2025-11-23 17:37:09'),
(639, 168, '1', 1, '2025-11-23 17:41:30'),
(640, 168, '2', 0, '2025-11-23 17:41:30'),
(641, 169, '3', 1, '2025-11-23 17:44:31'),
(642, 169, '4', 0, '2025-11-23 17:44:31'),
(643, 170, '5', 1, '2025-11-23 17:49:13'),
(644, 170, '1', 0, '2025-11-23 17:49:13'),
(645, 171, '1', 1, '2025-11-23 17:59:01'),
(646, 171, '2', 0, '2025-11-23 17:59:01'),
(647, 172, '4', 1, '2025-11-23 17:59:33'),
(648, 172, '5', 0, '2025-11-23 17:59:33'),
(649, 173, '', 0, '2025-11-26 01:30:26'),
(650, 173, '', 0, '2025-11-26 01:30:26'),
(651, 173, '', 0, '2025-11-26 01:30:26'),
(652, 173, '', 0, '2025-11-26 01:30:26'),
(653, 174, '', 0, '2025-11-26 01:30:26'),
(654, 174, '', 0, '2025-11-26 01:30:26'),
(655, 174, '', 0, '2025-11-26 01:30:26'),
(656, 174, '', 0, '2025-11-26 01:30:26'),
(657, 175, '', 0, '2025-11-26 01:30:26'),
(658, 175, '', 0, '2025-11-26 01:30:26'),
(659, 175, '', 0, '2025-11-26 01:30:26'),
(660, 175, '', 0, '2025-11-26 01:30:26'),
(661, 176, '', 0, '2025-11-26 01:30:26'),
(662, 176, '', 0, '2025-11-26 01:30:26'),
(663, 176, '', 0, '2025-11-26 01:30:26'),
(664, 176, '', 0, '2025-11-26 01:30:26'),
(665, 177, '', 0, '2025-11-26 01:30:27'),
(666, 177, '', 0, '2025-11-26 01:30:27'),
(667, 177, '', 0, '2025-11-26 01:30:27'),
(668, 177, '', 0, '2025-11-26 01:30:27'),
(669, 178, '', 0, '2025-11-26 01:30:49'),
(670, 178, '', 0, '2025-11-26 01:30:49'),
(671, 178, '', 0, '2025-11-26 01:30:49'),
(672, 178, '', 0, '2025-11-26 01:30:49'),
(673, 179, '', 0, '2025-11-26 01:30:49'),
(674, 179, '', 0, '2025-11-26 01:30:49'),
(675, 179, '', 0, '2025-11-26 01:30:49'),
(676, 179, '', 0, '2025-11-26 01:30:49'),
(677, 180, '', 0, '2025-11-26 01:30:49'),
(678, 180, '', 0, '2025-11-26 01:30:49'),
(679, 180, '', 0, '2025-11-26 01:30:49'),
(680, 180, '', 0, '2025-11-26 01:30:49'),
(681, 181, '', 0, '2025-11-26 01:30:49'),
(682, 181, '', 0, '2025-11-26 01:30:49'),
(683, 181, '', 0, '2025-11-26 01:30:49'),
(684, 181, '', 0, '2025-11-26 01:30:49'),
(685, 182, '', 0, '2025-11-26 01:30:49'),
(686, 182, '', 0, '2025-11-26 01:30:49'),
(687, 182, '', 0, '2025-11-26 01:30:49'),
(688, 182, '', 0, '2025-11-26 01:30:49'),
(689, 183, '', 0, '2025-11-27 08:13:37'),
(690, 183, '', 0, '2025-11-27 08:13:37'),
(691, 183, '', 0, '2025-11-27 08:13:37'),
(692, 183, '', 0, '2025-11-27 08:13:37'),
(693, 184, '', 0, '2025-11-27 08:13:37'),
(694, 184, '', 0, '2025-11-27 08:13:37'),
(695, 184, '', 0, '2025-11-27 08:13:37'),
(696, 184, '', 0, '2025-11-27 08:13:37'),
(697, 185, '', 0, '2025-11-27 08:13:38'),
(698, 185, '', 0, '2025-11-27 08:13:38'),
(699, 185, '', 0, '2025-11-27 08:13:38'),
(700, 185, '', 0, '2025-11-27 08:13:38'),
(701, 186, '', 0, '2025-11-27 08:13:38'),
(702, 186, '', 0, '2025-11-27 08:13:38'),
(703, 186, '', 0, '2025-11-27 08:13:38'),
(704, 186, '', 0, '2025-11-27 08:13:38'),
(705, 187, '', 0, '2025-11-27 08:13:38'),
(706, 187, '', 0, '2025-11-27 08:13:38'),
(707, 187, '', 0, '2025-11-27 08:13:38'),
(708, 187, '', 0, '2025-11-27 08:13:38'),
(709, 188, '', 0, '2025-11-27 08:14:16'),
(710, 188, '', 0, '2025-11-27 08:14:16'),
(711, 188, '', 0, '2025-11-27 08:14:16'),
(712, 188, '', 0, '2025-11-27 08:14:16'),
(713, 189, '', 0, '2025-11-27 08:14:17'),
(714, 189, '', 0, '2025-11-27 08:14:17'),
(715, 189, '', 0, '2025-11-27 08:14:17'),
(716, 189, '', 0, '2025-11-27 08:14:17'),
(717, 190, '', 0, '2025-11-27 08:14:17'),
(718, 190, '', 0, '2025-11-27 08:14:17'),
(719, 190, '', 0, '2025-11-27 08:14:17'),
(720, 190, '', 0, '2025-11-27 08:14:17'),
(721, 191, '', 0, '2025-11-27 08:14:17'),
(722, 191, '', 0, '2025-11-27 08:14:17'),
(723, 191, '', 0, '2025-11-27 08:14:17'),
(724, 191, '', 0, '2025-11-27 08:14:17'),
(725, 192, '', 0, '2025-11-27 08:14:18'),
(726, 192, '', 0, '2025-11-27 08:14:18'),
(727, 192, '', 0, '2025-11-27 08:14:18'),
(728, 192, '', 0, '2025-11-27 08:14:18');

-- --------------------------------------------------------

--
-- Table structure for table `exam_question_assignments`
--

CREATE TABLE `exam_question_assignments` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `bank_question_id` int(11) DEFAULT NULL,
  `custom_question_id` int(11) DEFAULT NULL,
  `points` decimal(5,2) NOT NULL DEFAULT 1.00,
  `order_index` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `exam_question_assignments`
--

INSERT INTO `exam_question_assignments` (`id`, `exam_id`, `bank_question_id`, `custom_question_id`, `points`, `order_index`, `created_at`, `updated_at`) VALUES
(1, 5, 1, NULL, 1.00, 1, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(2, 5, 2, NULL, 1.00, 2, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(3, 5, 3, NULL, 1.00, 3, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(4, 5, 4, NULL, 1.00, 4, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(5, 5, 5, NULL, 1.00, 5, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(6, 5, 6, NULL, 1.00, 6, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(7, 5, 7, NULL, 1.00, 7, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(8, 5, 8, NULL, 1.00, 8, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(9, 5, 9, NULL, 1.00, 9, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(10, 5, 10, NULL, 1.00, 10, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(11, 5, 11, NULL, 1.00, 11, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(12, 5, 12, NULL, 1.00, 12, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(13, 5, 13, NULL, 1.00, 13, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(14, 5, 14, NULL, 1.00, 14, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(15, 5, 15, NULL, 1.00, 15, '2025-11-18 02:17:16', '2025-11-18 02:17:16'),
(128, 24, NULL, 1, 1.00, 1, '2025-11-18 08:16:14', '2025-11-18 08:16:14'),
(129, 25, NULL, 2, 1.00, 1, '2025-11-18 13:42:39', '2025-11-18 13:42:39'),
(130, 25, NULL, 3, 1.00, 2, '2025-11-18 13:42:39', '2025-11-18 13:42:39'),
(131, 26, NULL, 4, 1.00, 1, '2025-11-18 13:44:44', '2025-11-18 13:44:44'),
(132, 27, NULL, 5, 1.00, 1, '2025-11-18 17:16:06', '2025-11-18 17:16:06'),
(133, 28, NULL, 6, 1.00, 1, '2025-11-18 23:58:35', '2025-11-18 23:58:35'),
(134, 29, NULL, 7, 1.00, 1, '2025-11-19 03:25:18', '2025-11-19 03:25:18'),
(135, 29, NULL, 8, 1.00, 2, '2025-11-19 03:25:18', '2025-11-19 03:25:18'),
(136, 30, NULL, 9, 1.00, 1, '2025-11-19 04:10:13', '2025-11-19 04:10:13'),
(137, 30, NULL, 10, 1.00, 2, '2025-11-19 04:10:13', '2025-11-19 04:10:13'),
(138, 31, NULL, 11, 1.00, 1, '2025-11-19 04:12:21', '2025-11-19 04:12:21'),
(139, 32, NULL, 12, 1.00, 1, '2025-11-19 04:27:57', '2025-11-19 04:27:57'),
(140, 33, NULL, 13, 1.00, 1, '2025-11-19 04:33:21', '2025-11-19 04:33:21'),
(141, 34, NULL, 14, 1.00, 1, '2025-11-19 07:37:10', '2025-11-19 07:37:10'),
(142, 34, NULL, 15, 1.00, 2, '2025-11-19 07:37:10', '2025-11-19 07:37:10'),
(143, 35, NULL, 16, 1.00, 1, '2025-11-19 08:14:33', '2025-11-19 08:14:33'),
(144, 35, NULL, 17, 1.00, 2, '2025-11-19 08:14:34', '2025-11-19 08:14:34'),
(145, 36, NULL, 18, 1.00, 1, '2025-11-19 08:25:26', '2025-11-19 08:25:26'),
(146, 36, NULL, 19, 1.00, 2, '2025-11-19 08:25:26', '2025-11-19 08:25:26'),
(147, 37, NULL, 20, 1.00, 1, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(148, 37, NULL, 21, 1.00, 2, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(149, 37, NULL, 22, 1.00, 3, '2025-11-20 03:39:15', '2025-11-20 03:39:15'),
(151, 49, NULL, 24, 1.00, 1, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(152, 49, NULL, 25, 1.00, 2, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(153, 49, NULL, 26, 1.00, 3, '2025-11-26 03:59:13', '2025-11-26 03:59:13'),
(154, 51, NULL, 27, 1.00, 1, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(155, 51, NULL, 28, 1.00, 2, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(156, 51, NULL, 29, 1.00, 3, '2025-11-26 04:41:52', '2025-11-26 04:41:52'),
(158, 53, NULL, 31, 1.00, 1, '2025-11-26 05:21:40', '2025-11-26 05:21:40'),
(159, 53, NULL, 32, 1.00, 2, '2025-11-26 05:21:40', '2025-11-26 05:21:40'),
(160, 54, NULL, 33, 1.00, 1, '2025-11-26 05:41:28', '2025-11-26 05:41:28'),
(161, 55, NULL, 34, 1.00, 1, '2025-11-26 05:46:34', '2025-11-26 05:46:34'),
(162, 56, NULL, 35, 1.00, 1, '2025-11-26 07:28:02', '2025-11-26 07:28:02'),
(163, 57, NULL, 36, 1.00, 1, '2025-11-26 07:29:56', '2025-11-26 07:29:56'),
(164, 58, NULL, 37, 1.00, 1, '2025-11-26 07:48:32', '2025-11-26 07:48:32'),
(165, 59, NULL, 38, 1.00, 1, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(166, 59, NULL, 39, 1.00, 2, '2025-11-26 10:34:08', '2025-11-26 10:34:08'),
(167, 60, NULL, 40, 1.00, 1, '2025-11-26 23:13:41', '2025-11-26 23:13:41'),
(168, 63, NULL, 41, 1.00, 1, '2025-11-27 06:44:15', '2025-11-27 06:44:15'),
(169, 63, NULL, 42, 1.00, 2, '2025-11-27 06:44:15', '2025-11-27 06:44:15'),
(170, 64, NULL, 43, 1.00, 1, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(171, 64, NULL, 44, 1.00, 2, '2025-11-27 08:12:30', '2025-11-27 08:12:30'),
(172, 65, NULL, 45, 1.00, 1, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(173, 65, NULL, 46, 1.00, 2, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(174, 65, NULL, 47, 1.00, 3, '2025-11-27 13:15:54', '2025-11-27 13:15:54'),
(175, 66, NULL, 48, 1.00, 1, '2025-11-27 13:18:50', '2025-11-27 13:18:50'),
(176, 67, NULL, 49, 1.00, 1, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(177, 67, NULL, 50, 1.00, 2, '2025-11-27 15:41:46', '2025-11-27 15:41:46'),
(178, 68, NULL, 51, 1.00, 1, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(179, 68, NULL, 52, 1.00, 2, '2025-11-27 16:08:01', '2025-11-27 16:08:01'),
(180, 69, NULL, 53, 1.00, 1, '2025-11-28 08:08:34', '2025-11-28 08:08:34'),
(181, 69, NULL, 54, 1.00, 2, '2025-11-28 08:08:34', '2025-11-28 08:08:34');

-- --------------------------------------------------------

--
-- Table structure for table `exam_retake_schedule`
--

CREATE TABLE `exam_retake_schedule` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `exam_series_id` int(11) NOT NULL,
  `difficulty_level` enum('easy','medium','hard','expert') NOT NULL,
  `exam_id` int(11) NOT NULL,
  `scheduled_start` datetime NOT NULL,
  `scheduled_end` datetime NOT NULL,
  `reason` varchar(255) DEFAULT NULL COMMENT 'Why retake was triggered',
  `notified` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether students were notified',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_series`
--

CREATE TABLE `exam_series` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Series name, e.g., "Biology 101 Progression"',
  `course` varchar(100) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(54, '36', 'demo', 'p4tqj6jl6l59hokm1gb98qbpos', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 18:20:26'),
(55, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:15:20'),
(56, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:15:52'),
(57, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:16:08'),
(58, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:20:40'),
(59, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:22:47'),
(60, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:09'),
(61, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:15'),
(62, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:25'),
(63, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:41'),
(64, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:44:45'),
(65, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:44:53'),
(66, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:45:00'),
(67, '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:45:02'),
(68, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:44:57'),
(69, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:44:59'),
(70, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:45:01'),
(71, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:45:04'),
(72, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:08:05'),
(73, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:08:07'),
(74, '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:08:16'),
(75, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:29:08'),
(76, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:29:12'),
(77, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:29:16'),
(78, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:03'),
(79, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:07'),
(80, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:22'),
(81, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:30'),
(82, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:11:05'),
(83, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:11:09'),
(84, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:32:30'),
(85, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:32:33'),
(86, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:36:41'),
(87, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:36:43'),
(88, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:36:48'),
(89, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:37:02'),
(90, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:37:03'),
(91, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:05'),
(92, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:08'),
(93, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:15'),
(94, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:17'),
(95, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:01:16'),
(96, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:01:36'),
(97, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:04:14'),
(98, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:04:17'),
(99, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:04:19'),
(100, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:53:16'),
(101, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:53:17'),
(102, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:20'),
(103, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:24'),
(104, '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:26'),
(105, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:36'),
(106, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:37'),
(107, '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:43'),
(108, '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:37:52'),
(109, '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:37:55'),
(110, '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:38:04'),
(111, '36', '34', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:40:38'),
(112, '36', '34', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:40:40'),
(113, '36', '35', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:10'),
(114, '36', '35', '6oa5i34jghi5gt63igtqare58q', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:13'),
(115, '36', '35', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:24'),
(116, '36', '35', '6oa5i34jghi5gt63igtqare58q', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:31'),
(117, '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:23:04'),
(118, '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:23:09'),
(119, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:40:42'),
(120, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:40:51'),
(121, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:41:06'),
(122, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:41:34'),
(123, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:41:45'),
(124, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:01'),
(125, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:12'),
(126, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:29'),
(127, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:59'),
(128, '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:43:15'),
(129, '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:33'),
(130, '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:37'),
(131, '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:44'),
(132, '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:58'),
(133, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:00:21'),
(134, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:06:16'),
(135, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:11:08'),
(136, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:11:09'),
(137, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:11:35'),
(138, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:12:30'),
(139, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:25:50'),
(140, '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:27:54'),
(141, '36', '52', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:44:37'),
(142, '36', '52', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:04:06'),
(143, '36', '52', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:04:24'),
(144, '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:32:19'),
(145, '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:32:56'),
(146, '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:33:19'),
(147, '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:40:05'),
(148, '36', '53', 'sess_80e3145545b99dbc', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:40:09'),
(149, '36', '54', 'sess_e9fa1a3179a83b51', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:41:49'),
(150, '36', '54', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:41:51'),
(151, '36', '55', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:47:02'),
(152, '36', '55', 'sess_e7a6fcd089252947', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:47:18'),
(153, '36', '55', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:47:21'),
(154, '36', '57', 'sess_c9ec25631f859e36', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 15:30:16'),
(155, '36', '57', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 15:30:18'),
(156, '36', '58', 'ji2ni4ove1e5qir7uitr2bc38l', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:51:06'),
(157, '36', '58', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:51:34'),
(158, '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:52:11'),
(159, '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:52:50'),
(160, '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'shortcut_blocked', '{\"key\":\"f11\",\"ctrl\":false,\"shift\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:52:54'),
(161, '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:53:23'),
(162, '36', '56', 'sess_79d477333a518ce5', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:53:35'),
(163, '36', '59', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 18:34:37'),
(164, '36', '59', 'sess_5181bc26328a6955', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 18:34:40'),
(165, '36', '64', 'sess_9a67cdcc007d1e08', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 16:21:17'),
(166, '36', '64', 'm3v7a0f8lb5f6cvla554vn6m11', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 16:21:20'),
(167, '36', '65', 'sess_56994a776aedaecf', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:17:14'),
(168, '36', '66', 'm2pnuo2qsslsd1fovk2b1jncfc', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:19:29'),
(169, '36', '66', 'sess_57b267fd58f1d117', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:19:33'),
(170, '36', '67', 'jrkkvcafgo5lna5erhfri2ldq3', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 23:44:02'),
(171, '36', '67', 'sess_69d1c9386a27d495', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 23:44:07'),
(172, '36', '68', '20as9rm7bdih0spj20okgdaq3s', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 00:12:19'),
(173, '36', '69', '5ofjg88g7b7r7q8q66miq0526q', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 16:13:13'),
(174, '36', '69', '5ofjg88g7b7r7q8q66miq0526q', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 16:14:14'),
(175, '36', '69', 'sess_cb9c916524e026fa', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 16:14:20');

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
(17, 36, '20', 'sess_fe95851e13d6c546', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 11:05:04', '2025-09-20 11:05:02', '2025-09-20 11:05:34', 0),
(18, 36, 'demo_easy', 'sess_1a87de5cc8575f81', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 09:22:49', '2025-11-13 04:15:14', '2025-11-19 09:23:19', 0),
(19, 36, '27', 'sess_de7308a9e4c10f77', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 19:07:55', '2025-11-18 18:44:52', '2025-11-18 19:08:25', 0),
(20, 36, '28', 'sess_c7d5e1ac0d809b84', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:59:33', '2025-11-19 01:03:41', '2025-11-19 02:00:03', 0),
(21, 36, '34', 'sess_ea16a2d7e0205ee2', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:40:36', '2025-11-19 08:40:13', '2025-11-19 08:41:06', 0),
(22, 36, '35', 'sess_d6df33c4e2c057aa', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 09:22:33', '2025-11-19 09:16:51', '2025-11-19 09:23:03', 0),
(23, 36, '37', 'sess_852c3e5a6e891af4', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 04:43:07', '2025-11-20 04:40:32', '2025-11-20 04:43:37', 0),
(24, 36, '26', 'sess_de03efdf3d04b23f', '1bd99f6f-bdaf-4e98-94ff-cdfbf23cd3d3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 04:51:16', '2025-11-26 04:48:28', '2025-11-26 04:51:46', 0),
(25, 36, '49', 'sess_c79652471e5f60c8', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 05:27:44', '2025-11-26 05:00:10', '2025-11-26 05:28:14', 0),
(26, 36, '52', 'sess_54c9aa4bedce23b4', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:18:38', '2025-11-26 05:44:25', '2025-11-26 06:19:08', 0),
(27, 36, '53', 'sess_80e3145545b99dbc', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:39:53', '2025-11-26 06:32:10', '2025-11-26 06:40:23', 0),
(28, 36, '54', 'sess_e9fa1a3179a83b51', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:41:42', '2025-11-26 06:41:40', '2025-11-26 06:42:12', 0),
(29, 36, '55', 'sess_e7a6fcd089252947', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:47:10', '2025-11-26 06:46:49', '2025-11-26 06:47:40', 0),
(30, 36, '57', 'sess_c9ec25631f859e36', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:30:09', '2025-11-26 08:30:08', '2025-11-26 08:30:39', 0),
(31, 36, '58', 'sess_1b30355ab5ccde6b', '2aef0dc8-55cd-42a2-9466-8a3b4740186e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:51:35', '2025-11-26 09:50:12', '2025-11-26 09:52:05', 0),
(32, 36, '56', 'sess_79d477333a518ce5', '2aef0dc8-55cd-42a2-9466-8a3b4740186e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:53:29', '2025-11-26 09:52:00', '2025-11-26 09:53:59', 0),
(33, 36, '59', 'sess_5181bc26328a6955', '2aef0dc8-55cd-42a2-9466-8a3b4740186e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 11:34:25', '2025-11-26 11:34:24', '2025-11-26 11:34:55', 0),
(34, 36, '60', 'sess_d3a653a02f3618d4', 'd7cdba41-aa88-4043-b5df-9e5414b2fc91', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 01:07:27', '2025-11-27 01:07:02', '2025-11-27 01:07:57', 0),
(35, 36, '63', 'sess_4ab5dbe4139534cb', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 09:03:59', '2025-11-27 09:03:37', '2025-11-27 09:04:29', 0),
(36, 36, '64', 'sess_9a67cdcc007d1e08', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 09:21:09', '2025-11-27 09:20:26', '2025-11-27 09:21:39', 0),
(37, 36, '65', 'sess_56994a776aedaecf', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 14:17:00', '2025-11-27 14:16:18', '2025-11-27 14:17:30', 0),
(38, 36, '66', 'sess_57b267fd58f1d117', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 14:19:22', '2025-11-27 14:19:18', '2025-11-27 14:19:52', 0),
(39, 36, '67', 'sess_69d1c9386a27d495', 'f85d0a07-688b-479b-945b-d46e0d74295b', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 16:43:54', '2025-11-27 16:43:33', '2025-11-27 16:44:24', 0),
(40, 36, '68', 'sess_942d46ba0c0f7689', 'f85d0a07-688b-479b-945b-d46e0d74295b', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 17:12:15', '2025-11-27 17:11:54', '2025-11-27 17:12:45', 1),
(41, 36, '69', 'sess_cb9c916524e026fa', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 09:14:07', '2025-11-28 09:12:36', '2025-11-28 09:14:37', 0);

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
(1, 36, 'demo_easy', 'sess_1a87de5cc8575f81', '[]', NULL, NULL, NULL, NULL, '2025-11-19 09:52:47', 'submitted', 0, '2025-11-19 16:23:03', '2025-11-13 04:15:13', '2025-11-19 16:23:03'),
(2, 36, '27', 'sess_de7308a9e4c10f77', '{\"132\":{\"answer\":[\"B\"],\"timeSpent\":3,\"answeredAt\":\"2025-11-18T18:07:59.409Z\"}}', 100, NULL, NULL, NULL, '2025-11-18 19:44:52', 'submitted', 0, '2025-11-19 02:08:03', '2025-11-18 18:44:52', '2025-11-19 02:08:03'),
(4, 36, '28', 'sess_c7d5e1ac0d809b84', NULL, NULL, NULL, NULL, NULL, '2025-11-19 02:03:39', NULL, 0, NULL, '2025-11-19 01:03:39', '2025-11-19 01:59:31'),
(5, 36, '34', 'sess_ea16a2d7e0205ee2', '{\"141\":{\"answer\":[\"B\"],\"timeSpent\":4,\"answeredAt\":\"2025-11-19T07:40:30.910Z\"},\"142\":{\"answer\":[\"B\"],\"timeSpent\":3,\"answeredAt\":\"2025-11-19T07:40:19.856Z\"}}', 0, NULL, NULL, NULL, '2025-11-19 09:40:13', 'submitted', 0, '2025-11-19 15:40:36', '2025-11-19 08:40:13', '2025-11-19 15:40:36'),
(7, 36, '35', 'sess_d6df33c4e2c057aa', '{\"143\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-19T08:17:13.275Z\"},\"144\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-19T08:17:03.266Z\"}}', 0, NULL, NULL, NULL, '2025-11-19 10:16:51', 'submitted', 0, '2025-11-19 16:22:33', '2025-11-19 09:16:51', '2025-11-19 16:22:33'),
(10, 36, '37', 'sess_852c3e5a6e891af4', NULL, NULL, NULL, NULL, NULL, '2025-11-20 05:40:32', NULL, 0, NULL, '2025-11-20 04:40:32', '2025-11-20 04:42:45'),
(11, 36, '26', 'sess_de03efdf3d04b23f', '{\"131\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-26T03:49:06.496Z\"}}', 0, NULL, NULL, NULL, '2025-11-26 05:48:28', 'submitted', 0, '2025-11-26 11:51:20', '2025-11-26 04:48:28', '2025-11-26 11:51:20'),
(13, 36, '49', 'sess_c79652471e5f60c8', NULL, NULL, NULL, NULL, NULL, '2025-11-26 06:00:10', NULL, 0, NULL, '2025-11-26 05:00:10', '2025-11-26 05:27:42'),
(14, 36, '52', 'sess_54c9aa4bedce23b4', NULL, NULL, NULL, NULL, NULL, '2025-11-26 06:44:25', NULL, 0, NULL, '2025-11-26 05:44:25', '2025-11-26 06:04:14'),
(15, 36, '53', 'sess_80e3145545b99dbc', '{\"158\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-26T05:40:03.578Z\"}}', 0, NULL, NULL, NULL, '2025-11-26 07:32:10', 'submitted', 0, '2025-11-26 13:40:09', '2025-11-26 06:32:10', '2025-11-26 13:40:09'),
(17, 36, '54', 'sess_e9fa1a3179a83b51', '[]', 0, NULL, NULL, NULL, '2025-11-26 07:41:40', 'submitted', 0, '2025-11-26 13:41:49', '2025-11-26 06:41:40', '2025-11-26 13:41:49'),
(19, 36, '55', 'sess_e7a6fcd089252947', '[]', 0, NULL, NULL, NULL, '2025-11-26 07:46:48', 'submitted', 0, '2025-11-26 13:47:18', '2025-11-26 06:46:48', '2025-11-26 13:47:18'),
(21, 36, '57', 'sess_c9ec25631f859e36', '[]', 0, NULL, NULL, NULL, '2025-11-26 09:30:07', 'submitted', 0, '2025-11-26 15:30:16', '2025-11-26 08:30:07', '2025-11-26 15:30:16'),
(23, 36, '58', 'sess_1b30355ab5ccde6b', NULL, NULL, NULL, NULL, NULL, '2025-11-26 10:50:12', NULL, 0, NULL, '2025-11-26 09:50:12', '2025-11-26 09:50:12'),
(24, 36, '56', 'sess_79d477333a518ce5', '{\"162\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-26T08:52:59.433Z\"}}', 0, NULL, NULL, NULL, '2025-11-26 10:52:00', 'submitted', 0, '2025-11-26 16:53:35', '2025-11-26 09:52:00', '2025-11-26 16:53:35'),
(26, 36, '59', 'sess_5181bc26328a6955', '{\"165\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-26T10:34:35.803Z\"}}', 0, NULL, NULL, NULL, '2025-11-26 12:34:24', 'submitted', 0, '2025-11-26 18:34:40', '2025-11-26 11:34:24', '2025-11-26 18:34:40'),
(28, 36, '60', 'sess_d3a653a02f3618d4', '{\"167\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T00:07:16.934Z\"}}', 0, NULL, NULL, NULL, '2025-11-27 03:07:02', 'submitted', 0, '2025-11-27 08:07:40', '2025-11-27 01:07:02', '2025-11-27 08:07:40'),
(30, 36, '63', 'sess_4ab5dbe4139534cb', '{\"168\":{\"answer\":[\"B\"],\"timeSpent\":4,\"answeredAt\":\"2025-11-27T08:03:53.427Z\"},\"169\":{\"answer\":[\"A\"],\"timeSpent\":5,\"answeredAt\":\"2025-11-27T08:03:44.467Z\"}}', 50, NULL, NULL, NULL, '2025-11-27 10:03:36', 'submitted', 0, '2025-11-27 16:03:59', '2025-11-27 09:03:36', '2025-11-27 16:03:59'),
(32, 36, '64', 'sess_9a67cdcc007d1e08', '{\"170\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T08:20:48.828Z\"},\"171\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T08:20:38.821Z\"}}', 0, NULL, NULL, NULL, '2025-11-27 10:20:25', 'submitted', 0, '2025-11-27 16:21:17', '2025-11-27 09:20:25', '2025-11-27 16:21:17'),
(34, 36, '65', 'sess_56994a776aedaecf', '{\"172\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T13:16:50.652Z\"},\"173\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T13:16:30.645Z\"},\"174\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T13:16:40.648Z\"}}', 0, NULL, NULL, NULL, '2025-11-27 15:16:18', 'submitted', 0, '2025-11-27 21:17:14', '2025-11-27 14:16:18', '2025-11-27 21:17:14'),
(36, 36, '66', 'sess_57b267fd58f1d117', '{\"175\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T13:19:32.202Z\"}}', 0, NULL, NULL, NULL, '2025-11-27 15:19:18', 'submitted', 0, '2025-11-27 21:19:33', '2025-11-27 14:19:18', '2025-11-27 21:19:33'),
(38, 36, '67', 'sess_69d1c9386a27d495', '{\"176\":{\"answer\":[\"A\"],\"timeSpent\":8,\"answeredAt\":\"2025-11-27T15:43:42.825Z\"},\"177\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-27T15:43:54.533Z\"}}', 0, NULL, NULL, NULL, '2025-11-27 17:43:32', 'submitted', 0, '2025-11-27 23:44:07', '2025-11-27 16:43:32', '2025-11-27 23:44:07'),
(40, 36, '68', 'sess_942d46ba0c0f7689', NULL, NULL, NULL, NULL, NULL, '2025-11-27 18:11:53', NULL, 0, NULL, '2025-11-27 17:11:53', '2025-11-27 17:13:27'),
(41, 36, '69', 'sess_cb9c916524e026fa', '{\"180\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-28T08:13:47.371Z\"},\"181\":{\"answer\":[],\"timeSpent\":10,\"answeredAt\":\"2025-11-28T08:13:37.362Z\"}}', 0, NULL, NULL, NULL, '2025-11-28 10:12:36', 'submitted', 0, '2025-11-28 16:14:20', '2025-11-28 09:12:36', '2025-11-28 16:14:20');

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
  `course_id` bigint(20) UNSIGNED DEFAULT NULL,
  `course_name` varchar(100) NOT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty_courses`
--

INSERT INTO `faculty_courses` (`id`, `faculty_id`, `course_id`, `course_name`, `course_code`, `description`, `semester`, `academic_year`, `status`, `created_at`, `updated_at`) VALUES
(2, 38, 14, 'Science', 'SC1', NULL, 'First Semester', '2025-2026', 'active', '2025-11-22 14:16:35', '2025-11-22 14:16:35');

-- --------------------------------------------------------

--
-- Table structure for table `faculty_resources`
--

CREATE TABLE `faculty_resources` (
  `id` int(11) NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('pdf','video') NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `duration` int(11) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `downloads` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1 COMMENT 'Resource is active and visible to students',
  `visibility` enum('published','draft','archived') DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty_resources`
--

INSERT INTO `faculty_resources` (`id`, `faculty_id`, `section_id`, `category_id`, `title`, `description`, `type`, `file_path`, `file_name`, `file_size`, `mime_type`, `duration`, `views`, `downloads`, `is_active`, `visibility`, `created_at`, `updated_at`) VALUES
(4, 39, 1, NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 03:56:10', '2025-11-15 03:56:10'),
(5, 39, 1, NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 04:02:04', '2025-11-15 04:02:04'),
(6, 39, 1, NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 04:20:50', '2025-11-15 04:20:50'),
(7, 39, 1, NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 04:28:51', '2025-11-15 04:28:51'),
(8, 39, 1, NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 04:28:57', '2025-11-15 04:28:57'),
(9, 39, 1, NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 04:36:08', '2025-11-15 04:36:08'),
(10, 39, 4, NULL, 'resources 2', 'Test resource', 'pdf', '/simulated/pdf/resources-2.pdf', 'resources-2.pdf', 512000, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-15 04:37:19', '2025-11-15 04:37:19'),
(11, 38, 7, 9, 'pdf1', '', 'pdf', 'uploads/resources/pdf/resource_pdf_691a6c9a421cc.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', 4231040, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-17 00:30:18', '2025-11-17 00:30:18'),
(12, 38, 7, 9, 'pdf2', '', 'pdf', 'uploads/resources/pdf/resource_pdf_691a6d8bc8ace.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', 4231040, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-17 00:34:19', '2025-11-17 00:34:19'),
(13, 38, 7, 9, 'pdf3', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a7b08317d8.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', 4231040, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-17 01:31:52', '2025-11-17 01:31:52'),
(14, 38, 7, 9, 'pdf4', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a7bc3d6494.pdf', 'Chapter-2 (1).pdf', 295659, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-17 01:35:00', '2025-11-17 01:35:00'),
(15, 38, 7, 9, 'pdf5', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a8190d974f.pdf', 'CHAPTER-3.pdf', 192109, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-17 01:59:44', '2025-11-17 01:59:44'),
(16, 38, 7, 10, 'video1', '', 'video', '/NewFolder/uploads/resources/video/resource_video_691a82da93933.mp4', 'Sample-BBB-MP4.mp4', 158008374, 'video/mp4', NULL, 0, 0, 1, 'published', '2025-11-17 02:05:14', '2025-11-21 17:04:31'),
(17, 38, 7, 9, 'pdf1', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_69209276aebe0.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', 4231040, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-21 16:25:26', '2025-11-21 16:25:26'),
(18, 38, 7, 9, 'pdf 8', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6929026562979.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', 4231040, 'application/pdf', NULL, 0, 0, 1, 'published', '2025-11-28 02:01:09', '2025-11-28 02:01:09');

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
(82, 19, '', NULL, NULL, 'New student registration submitted: 22-08365 — pending email verification/review', 0, 0, '2025-08-15 14:23:15'),
(83, 5, '', NULL, NULL, 'Account approved and activated: 22-08365 (student)', 0, 0, '2025-11-05 12:05:45'),
(84, 19, '', NULL, NULL, 'Account approved and activated: 22-08365 (student)', 0, 0, '2025-11-05 12:05:45'),
(85, 5, '', NULL, NULL, 'Account approved and activated: 22-08365 (student)', 0, 0, '2025-11-05 12:05:45'),
(86, 19, '', NULL, NULL, 'Account approved and activated: 22-08365 (student)', 0, 0, '2025-11-05 12:05:45'),
(87, 5, '', NULL, NULL, 'New student registration submitted: 22-01111 — pending email verification/review', 0, 0, '2025-11-05 12:11:28'),
(88, 19, '', NULL, NULL, 'New student registration submitted: 22-01111 — pending email verification/review', 0, 0, '2025-11-05 12:11:28'),
(89, 5, '', NULL, NULL, 'Account approved and activated: 22-01111 (student)', 0, 0, '2025-11-05 12:12:17'),
(90, 19, '', NULL, NULL, 'Account approved and activated: 22-01111 (student)', 0, 0, '2025-11-05 12:12:17'),
(91, 5, '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'20\' to \'726\'.', 0, 0, '2025-11-09 06:06:40'),
(92, 19, '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'20\' to \'726\'.', 0, 0, '2025-11-09 06:06:40'),
(93, 5, '', NULL, NULL, 'Account approved and activated: 22-09876 (student)', 0, 0, '2025-11-11 00:00:26'),
(94, 19, '', NULL, NULL, 'Account approved and activated: 22-09876 (student)', 0, 0, '2025-11-11 00:00:26'),
(95, 5, '', NULL, NULL, 'New student registration (pre-approved): 22-11111 — pending first login + password change', 0, 0, '2025-11-13 03:38:46'),
(96, 19, '', NULL, NULL, 'New student registration (pre-approved): 22-11111 — pending first login + password change', 0, 0, '2025-11-13 03:38:46'),
(97, 5, '', NULL, NULL, 'Account enabled (reactivated): mechtitan9 (super_admin)', 0, 0, '2025-11-16 04:45:31'),
(98, 19, '', NULL, NULL, 'Account enabled (reactivated): mechtitan9 (super_admin)', 0, 0, '2025-11-16 04:45:31'),
(99, 5, '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'20\' to \'1\'.', 0, 0, '2025-11-18 00:38:22'),
(100, 19, '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'20\' to \'1\'.', 0, 0, '2025-11-18 00:38:23'),
(101, 5, '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'1\' to \'20\'.', 0, 0, '2025-11-18 00:46:07'),
(102, 19, '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'1\' to \'20\'.', 0, 0, '2025-11-18 00:46:07'),
(103, 5, '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'20\' to \'720\'.', 0, 0, '2025-11-19 01:16:46'),
(104, 19, '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'20\' to \'720\'.', 0, 0, '2025-11-19 01:16:46'),
(105, 5, '', NULL, NULL, 'New student registration (pre-approved): 22-07704 — pending first login + password change', 0, 0, '2025-11-26 08:44:00'),
(106, 19, '', NULL, NULL, 'New student registration (pre-approved): 22-07704 — pending first login + password change', 0, 0, '2025-11-26 08:44:00'),
(107, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:46:05'),
(108, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:46:05'),
(109, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:47:05'),
(110, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:47:05'),
(111, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:47:16'),
(112, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:47:16'),
(113, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(114, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(115, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(116, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(117, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(118, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(119, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(120, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:12'),
(121, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:13'),
(122, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:13'),
(123, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:13'),
(124, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:48:13'),
(125, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(126, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(127, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(128, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(129, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(130, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(131, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(132, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:01'),
(133, 5, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:02'),
(134, 19, '', NULL, NULL, 'Account approved and activated: 22-11111 (student)', 0, 0, '2025-11-26 08:49:02'),
(135, 5, '', NULL, NULL, 'New student registration (pre-approved): 22-07704 — pending first login + password change', 0, 0, '2025-11-26 10:19:16'),
(136, 19, '', NULL, NULL, 'New student registration (pre-approved): 22-07704 — pending first login + password change', 0, 0, '2025-11-26 10:19:16'),
(137, 5, '', NULL, NULL, 'New student registration submitted: 22-09757 — pending email verification/review', 0, 0, '2025-11-26 10:20:25'),
(138, 19, '', NULL, NULL, 'New student registration submitted: 22-09757 — pending email verification/review', 0, 0, '2025-11-26 10:20:25'),
(139, 5, '', NULL, NULL, 'Account approved and activated: 22-09757 (student)', 0, 0, '2025-11-26 10:22:33'),
(140, 19, '', NULL, NULL, 'Account approved and activated: 22-09757 (student)', 0, 0, '2025-11-26 10:22:33'),
(141, 5, '', NULL, NULL, 'New student registration (pre-approved): 22-45223 — pending first login + password change', 0, 0, '2025-11-26 10:24:05'),
(142, 19, '', NULL, NULL, 'New student registration (pre-approved): 22-45223 — pending first login + password change', 0, 0, '2025-11-26 10:24:05'),
(143, 5, '', NULL, NULL, 'New student registration submitted: 22-09090 — pending email verification/review', 0, 0, '2025-11-27 04:44:41'),
(144, 19, '', NULL, NULL, 'New student registration submitted: 22-09090 — pending email verification/review', 0, 0, '2025-11-27 04:44:41'),
(145, 52, '', NULL, NULL, 'New student registration submitted: 22-09090 — pending email verification/review', 0, 0, '2025-11-27 04:44:41'),
(146, 53, '', NULL, NULL, 'New student registration submitted: 22-09090 — pending email verification/review', 0, 0, '2025-11-27 04:44:41'),
(147, 5, '', NULL, NULL, 'Setting \'session_timeout_student\' updated from \'722\' to \'720\'.', 0, 0, '2025-11-27 16:16:40'),
(148, 19, '', NULL, NULL, 'Setting \'session_timeout_student\' updated from \'722\' to \'720\'.', 0, 0, '2025-11-27 16:16:40'),
(149, 52, '', NULL, NULL, 'Setting \'session_timeout_student\' updated from \'722\' to \'720\'.', 0, 0, '2025-11-27 16:16:40'),
(150, 53, '', NULL, NULL, 'Setting \'session_timeout_student\' updated from \'722\' to \'720\'.', 0, 0, '2025-11-27 16:16:40'),
(151, 5, '', NULL, NULL, 'New student registration (pre-approved): 22-64521 — pending first login + password change', 0, 0, '2025-11-28 02:28:18'),
(152, 19, '', NULL, NULL, 'New student registration (pre-approved): 22-64521 — pending first login + password change', 0, 0, '2025-11-28 02:28:18'),
(153, 52, '', NULL, NULL, 'New student registration (pre-approved): 22-64521 — pending first login + password change', 0, 0, '2025-11-28 02:28:18'),
(154, 53, '', NULL, NULL, 'New student registration (pre-approved): 22-64521 — pending first login + password change', 0, 0, '2025-11-28 02:28:18'),
(155, 5, '', NULL, NULL, 'New student registration submitted: 22-08374 — pending email verification/review', 0, 0, '2025-11-28 07:20:39'),
(156, 19, '', NULL, NULL, 'New student registration submitted: 22-08374 — pending email verification/review', 0, 0, '2025-11-28 07:20:39'),
(157, 52, '', NULL, NULL, 'New student registration submitted: 22-08374 — pending email verification/review', 0, 0, '2025-11-28 07:20:39'),
(158, 53, '', NULL, NULL, 'New student registration submitted: 22-08374 — pending email verification/review', 0, 0, '2025-11-28 07:20:39'),
(159, 5, '', NULL, NULL, 'New student registration submitted: 22-64938 — pending email verification/review', 0, 0, '2025-11-28 07:29:57'),
(160, 19, '', NULL, NULL, 'New student registration submitted: 22-64938 — pending email verification/review', 0, 0, '2025-11-28 07:29:57'),
(161, 52, '', NULL, NULL, 'New student registration submitted: 22-64938 — pending email verification/review', 0, 0, '2025-11-28 07:29:57'),
(162, 53, '', NULL, NULL, 'New student registration submitted: 22-64938 — pending email verification/review', 0, 0, '2025-11-28 07:29:57'),
(163, 5, '', NULL, NULL, 'Setting \'smtp_host\' updated from \'\' to \'smtp.gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(164, 19, '', NULL, NULL, 'Setting \'smtp_host\' updated from \'\' to \'smtp.gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(165, 52, '', NULL, NULL, 'Setting \'smtp_host\' updated from \'\' to \'smtp.gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(166, 53, '', NULL, NULL, 'Setting \'smtp_host\' updated from \'\' to \'smtp.gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(167, 5, '', NULL, NULL, 'Setting \'smtp_port\' updated from \'\' to \'587\'.', 0, 0, '2025-11-30 15:30:20'),
(168, 19, '', NULL, NULL, 'Setting \'smtp_port\' updated from \'\' to \'587\'.', 0, 0, '2025-11-30 15:30:20'),
(169, 52, '', NULL, NULL, 'Setting \'smtp_port\' updated from \'\' to \'587\'.', 0, 0, '2025-11-30 15:30:20'),
(170, 53, '', NULL, NULL, 'Setting \'smtp_port\' updated from \'\' to \'587\'.', 0, 0, '2025-11-30 15:30:20'),
(171, 5, '', NULL, NULL, 'Setting \'smtp_secure\' updated from \'\' to \'tls\'.', 0, 0, '2025-11-30 15:30:20'),
(172, 19, '', NULL, NULL, 'Setting \'smtp_secure\' updated from \'\' to \'tls\'.', 0, 0, '2025-11-30 15:30:20'),
(173, 52, '', NULL, NULL, 'Setting \'smtp_secure\' updated from \'\' to \'tls\'.', 0, 0, '2025-11-30 15:30:20'),
(174, 53, '', NULL, NULL, 'Setting \'smtp_secure\' updated from \'\' to \'tls\'.', 0, 0, '2025-11-30 15:30:20'),
(175, 5, '', NULL, NULL, 'Setting \'smtp_username\' updated from \'\' to \'cnahstestbank@gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(176, 19, '', NULL, NULL, 'Setting \'smtp_username\' updated from \'\' to \'cnahstestbank@gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(177, 52, '', NULL, NULL, 'Setting \'smtp_username\' updated from \'\' to \'cnahstestbank@gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(178, 53, '', NULL, NULL, 'Setting \'smtp_username\' updated from \'\' to \'cnahstestbank@gmail.com\'.', 0, 0, '2025-11-30 15:30:20'),
(179, 5, '', NULL, NULL, 'Setting \'smtp_password\' updated from \'\' to \'ovuzhhrkztjxvuf\'.', 0, 0, '2025-11-30 15:30:20'),
(180, 19, '', NULL, NULL, 'Setting \'smtp_password\' updated from \'\' to \'ovuzhhrkztjxvuf\'.', 0, 0, '2025-11-30 15:30:20'),
(181, 52, '', NULL, NULL, 'Setting \'smtp_password\' updated from \'\' to \'ovuzhhrkztjxvuf\'.', 0, 0, '2025-11-30 15:30:20'),
(182, 53, '', NULL, NULL, 'Setting \'smtp_password\' updated from \'\' to \'ovuzhhrkztjxvuf\'.', 0, 0, '2025-11-30 15:30:20'),
(183, 5, '', NULL, NULL, 'Setting \'smtp_auth\' updated from \'\' to \'1\'.', 0, 0, '2025-11-30 15:30:20'),
(184, 19, '', NULL, NULL, 'Setting \'smtp_auth\' updated from \'\' to \'1\'.', 0, 0, '2025-11-30 15:30:20'),
(185, 52, '', NULL, NULL, 'Setting \'smtp_auth\' updated from \'\' to \'1\'.', 0, 0, '2025-11-30 15:30:20'),
(186, 53, '', NULL, NULL, 'Setting \'smtp_auth\' updated from \'\' to \'1\'.', 0, 0, '2025-11-30 15:30:20');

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
(12, 44, '22-09757', '7d14097f32eecab9355398367ed03c3169b66e0beb8ee1d0ec1d0bd91fb9a635', 'approved', '2025-11-26 18:20:09', '2025-11-26 18:22:32'),
(13, 55, '22-09090', 'de823dc2f95f415f8bb316cd3d6e696e97daab4866b89bfb67241c151b9a231b', 'pending', '2025-11-27 12:44:37', '2025-11-27 12:44:37'),
(15, 61, '22-64938', '50e83747eb2558842e48d34748518158e64e6b924cfe4ebbdb70fdac6fd9e09b', 'pending', '2025-11-28 15:29:48', '2025-11-28 15:29:48');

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
-- Table structure for table `practice_categories`
--

CREATE TABLE `practice_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#6c757d',
  `icon` varchar(50) DEFAULT 'folder',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `practice_categories`
--

INSERT INTO `practice_categories` (`id`, `name`, `description`, `color`, `icon`, `created_by`, `created_at`, `updated_at`, `is_active`) VALUES
(1, 'Science', 'Science related practice sets', '#28a745', 'flask', NULL, '2025-11-29 16:49:38', '2025-11-29 16:49:38', 1),
(2, 'Mathematics', 'Math and calculation practice', '#007bff', 'calculator', NULL, '2025-11-29 16:49:38', '2025-11-29 16:49:38', 1),
(3, 'English', 'Language and literature practice', '#ffc107', 'book', NULL, '2025-11-29 16:49:38', '2025-11-29 16:49:38', 1),
(4, 'History', 'Historical facts and events', '#6f42c1', 'landmark', NULL, '2025-11-29 16:49:38', '2025-11-29 16:49:38', 1),
(5, 'Geography', 'Maps, locations, and earth science', '#17a2b8', 'globe', NULL, '2025-11-29 16:49:38', '2025-11-29 16:49:38', 1),
(6, 'Uncategorized', 'Default category for uncategorized items', '#6c757d', 'folder', NULL, '2025-11-29 16:49:38', '2025-11-29 16:49:38', 1),
(13, 'My Custom Category', 'A custom category for testing', '#ff6b6b', 'star', 1, '2025-11-29 17:51:02', '2025-11-29 17:51:02', 1);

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
(18, 36, 8, 'flashcards', NULL, '2025-09-21 11:35:44', NULL),
(20, 36, 10, 'flashcards', '{\"type\":\"mc\",\"count\":10,\"shuffle\":true}', '2025-09-25 12:19:45', NULL),
(23, 36, 10, 'flashcards', NULL, '2025-11-30 01:50:32', NULL);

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
(8, 36, 'Math', NULL, NULL, 'private', 'flashcards', NULL, 0, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, '2025-09-20 23:58:19', NULL, '2025-09-21 11:34:51', NULL),
(10, 36, 'Math 2', NULL, NULL, 'private', 'true_false', NULL, 0, 0, 1, 1, 1, 1, 0, 0, 0, 0, 0, '2025-09-21 00:54:49', NULL, '2025-09-21 17:12:39', NULL),
(12, 36, 'Quiz Practice', NULL, '[]', 'private', '', NULL, 0, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, '2025-11-30 01:53:12', '2025-11-30 01:53:12', NULL, 'Biology'),
(13, 36, 'Quiz', NULL, '[]', 'private', 'true_false', NULL, 0, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, '2025-11-30 02:27:51', '2025-11-30 02:52:46', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `practice_set_categories`
--

CREATE TABLE `practice_set_categories` (
  `id` int(11) NOT NULL,
  `practice_set_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `practice_set_categories`
--

INSERT INTO `practice_set_categories` (`id`, `practice_set_id`, `category_id`, `created_at`) VALUES
(1, 7, 1, '2025-11-29 17:28:40'),
(2, 8, 2, '2025-11-29 17:28:40'),
(3, 9, 3, '2025-11-29 17:28:40'),
(4, 10, 1, '2025-11-29 17:28:40');

-- --------------------------------------------------------

--
-- Table structure for table `practice_terms`
--

CREATE TABLE `practice_terms` (
  `id` int(10) UNSIGNED NOT NULL,
  `set_id` int(10) UNSIGNED NOT NULL,
  `term` varchar(1000) NOT NULL,
  `definition` text NOT NULL,
  `explanation` text DEFAULT NULL,
  `image_url` varchar(1024) DEFAULT NULL,
  `extra` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `practice_terms`
--

INSERT INTO `practice_terms` (`id`, `set_id`, `term`, `definition`, `explanation`, `image_url`, `extra`, `created_at`, `updated_at`) VALUES
(7, 8, '3x3 is 9', 'True', NULL, NULL, NULL, '2025-09-20 23:58:19', NULL),
(8, 8, '2x5 is 11', 'False', NULL, NULL, NULL, '2025-09-20 23:58:19', NULL),
(11, 10, '1+1 is 3', 'False', NULL, NULL, NULL, '2025-09-21 03:25:23', NULL),
(12, 10, '2x2 is 4', 'True', NULL, NULL, NULL, '2025-09-21 03:25:23', NULL),
(13, 10, '1 + 100 = 100', 'False', NULL, NULL, NULL, '2025-09-21 03:25:23', NULL),
(20, 12, '1 + 1', '2', NULL, NULL, NULL, '2025-11-30 01:53:12', NULL),
(21, 12, '2 + 2', '4', NULL, NULL, NULL, '2025-11-30 01:53:12', NULL),
(28, 13, '1 + 1 is 2', 'True', 'because 1 + 1 is 2', NULL, '{\"tfCorrect\":true,\"explanation\":\"because 1 + 1 is 2\"}', '2025-11-30 02:52:46', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pre_approved_ids`
--

CREATE TABLE `pre_approved_ids` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_number` varchar(20) NOT NULL COMMENT 'Student ID (22-08364) or Faculty ID (F-23-101)',
  `email` varchar(100) DEFAULT NULL COMMENT 'Optional: Pre-approved email',
  `type` enum('student','faculty') NOT NULL,
  `section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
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

INSERT INTO `pre_approved_ids` (`id`, `id_number`, `email`, `type`, `section_id`, `subject_id`, `first_name`, `middle_name`, `last_name`, `status`, `user_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '22-10001', 'student1@example.com', 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(2, '22-10002', 'student2@example.com', 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(4, 'F-20002', 'faculty2@example.com', 'faculty', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(5, 'F-10-10001', NULL, 'faculty', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 5, '2025-06-11 04:05:29', '2025-06-11 04:05:29'),
(8, '22-08364', NULL, 'student', NULL, NULL, 'Mark Joseph', 'Manalo', 'Martinez', 'used', NULL, 5, '2025-08-14 08:42:35', '2025-08-14 08:43:23'),
(9, '22-08365', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', 37, 5, '2025-11-05 12:05:31', '2025-11-05 12:05:45'),
(10, '22-01111', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 5, '2025-11-05 12:12:09', '2025-11-13 03:37:46'),
(11, '22-09876', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, 5, '2025-11-11 00:00:12', '2025-11-11 00:00:21'),
(12, '22-08756', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 5, '2025-11-13 03:37:28', '2025-11-13 03:37:28'),
(13, '22-11111', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', 41, 5, '2025-11-13 03:38:14', '2025-11-26 08:49:01'),
(14, '22-07704', NULL, 'student', 7, NULL, NULL, NULL, NULL, 'used', NULL, 5, '2025-11-26 08:43:11', '2025-11-26 10:19:10'),
(15, '22-09757', NULL, 'student', 10, NULL, NULL, NULL, NULL, 'used', 44, 5, '2025-11-26 10:21:16', '2025-11-26 10:22:32'),
(16, '22-45223', NULL, 'student', 10, NULL, NULL, NULL, NULL, 'used', NULL, 5, '2025-11-26 10:23:32', '2025-11-26 10:24:05'),
(17, '22-07684', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2025-11-27 23:11:51', '2025-11-27 23:11:51'),
(18, '22-64521', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-11-28 02:27:11', '2025-11-28 02:28:14'),
(19, '22-08374', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2025-11-28 07:28:25', '2025-11-28 07:28:25');

-- --------------------------------------------------------

--
-- Stand-in structure for view `resources`
-- (See below for the actual view)
--
CREATE TABLE `resources` (
`id` int(11)
,`faculty_id` bigint(20) unsigned
,`category_id` int(11)
,`title` varchar(255)
,`description` text
,`type` enum('pdf','video')
,`mime_type` varchar(100)
,`file_path` varchar(500)
,`file_name` varchar(255)
,`size_bytes` bigint(20)
,`duration` int(11)
,`views` int(11)
,`downloads` int(11)
,`allow_download` int(1)
,`published` tinyint(1)
,`deleted_at` binary(0)
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `resource_categories`
--

CREATE TABLE `resource_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(7) DEFAULT '#667eea',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_categories`
--

INSERT INTO `resource_categories` (`id`, `name`, `color`, `created_by`, `created_at`, `updated_at`) VALUES
(9, 'Health', '#198754', 38, '2025-11-16 23:07:19', '2025-11-16 23:07:19'),
(10, 'Mathematics', '#192E86', 38, '2025-11-17 02:45:20', '2025-11-17 02:45:20'),
(11, 'Nursing', '#631986', 38, '2025-11-28 01:37:56', '2025-11-28 01:37:56');

-- --------------------------------------------------------

--
-- Table structure for table `resource_comments`
--

CREATE TABLE `resource_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `comment` text NOT NULL,
  `is_edited` tinyint(1) DEFAULT 0,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_comment_reactions`
--

CREATE TABLE `resource_comment_reactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `comment_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `reaction_type` enum('like','love','helpful','insightful') NOT NULL DEFAULT 'like',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_notes`
--

CREATE TABLE `resource_notes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `note_text` text NOT NULL,
  `timestamp_seconds` int(11) DEFAULT NULL,
  `is_private` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_progress`
--

CREATE TABLE `resource_progress` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `progress_percent` decimal(5,2) DEFAULT 0.00,
  `last_position` int(11) DEFAULT 0,
  `completed` tinyint(1) DEFAULT 0,
  `last_accessed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_saves`
--

CREATE TABLE `resource_saves` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `resource_id` int(11) NOT NULL,
  `position` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- Table structure for table `resource_views`
--

CREATE TABLE `resource_views` (
  `id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `student_id` bigint(20) UNSIGNED DEFAULT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'Human readable section label (e.g. Section 1)',
  `code` varchar(50) DEFAULT NULL COMMENT 'Optional short code (e.g. SEC-1)',
  `course_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Optional link to courses table',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Admin who created the section',
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Admin who last updated the section',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `department` varchar(100) DEFAULT NULL COMMENT 'Department or program name',
  `description` text DEFAULT NULL COMMENT 'Optional section description',
  `capacity` int(10) UNSIGNED DEFAULT NULL COMMENT 'Maximum student capacity',
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active' COMMENT 'Section status'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `name`, `code`, `course_id`, `created_by`, `updated_by`, `created_at`, `updated_at`, `department`, `description`, `capacity`, `status`) VALUES
(3, '4B', '4B - BSIT', NULL, NULL, NULL, '2025-11-15 02:21:27', '2025-11-16 00:10:20', 'BSIT', NULL, NULL, 'active'),
(4, '4C', '4C - BSIT', NULL, NULL, NULL, '2025-11-15 02:51:13', '2025-11-16 00:10:07', 'BSIT', NULL, NULL, 'active'),
(7, '4A', '4A - BSIT', NULL, NULL, NULL, '2025-11-15 16:24:46', '2025-11-16 01:24:21', 'BSIT', NULL, NULL, 'active'),
(8, '4D', '4D - BSIT', NULL, NULL, NULL, '2025-11-26 08:57:10', '2025-11-26 08:57:10', 'BSIT', NULL, NULL, 'active'),
(10, '3A', '3A - Nursing', NULL, NULL, NULL, '2025-11-26 10:09:02', '2025-11-26 10:09:02', 'Nursing', NULL, NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `section_faculty`
--

CREATE TABLE `section_faculty` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `section_id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `primary_contact` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Marks primary faculty for the section',
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `section_faculty`
--

INSERT INTO `section_faculty` (`id`, `section_id`, `faculty_id`, `primary_contact`, `assigned_by`, `assigned_at`, `status`) VALUES
(8, 10, 39, 0, 5, '2025-11-26 10:09:26', 'active'),
(9, 7, 38, 0, 5, '2025-11-26 10:31:49', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `section_students`
--

CREATE TABLE `section_students` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `section_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Admin or automation user ID',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','completed','transferred','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `section_students`
--

INSERT INTO `section_students` (`id`, `section_id`, `student_id`, `assigned_by`, `assigned_at`, `status`) VALUES
(8, 7, 36, 5, '2025-11-16 14:33:41', 'active'),
(9, 10, 37, 5, '2025-11-26 10:09:55', 'active'),
(10, 10, 44, 5, '2025-11-26 10:22:32', 'active'),
(11, 7, 45, 5, '2025-11-26 10:30:57', 'active');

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

--
-- Dumping data for table `student_courses`
--

INSERT INTO `student_courses` (`id`, `student_id`, `course_name`, `section`, `faculty_id`, `enrolled_at`, `status`) VALUES
(1, 37, 'Math 201', '4A', 39, '2025-10-19 10:30:13', 'active');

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
('session_timeout_admin', '726', '2025-11-09 06:06:40'),
('session_timeout_faculty', '720', '2025-11-19 01:16:46'),
('session_timeout_minutes', '20', '2025-06-01 15:25:14'),
('session_timeout_student', '720', '2025-11-27 16:16:39'),
('sidebar_brand', 'Super Admin Portal', '2025-06-01 15:24:46'),
('sidebar_brand_admin', 'Admin Portal', '2025-06-02 03:51:43'),
('sidebar_brand_faculty', '', '2025-06-02 03:40:42'),
('sidebar_brand_student', '', '2025-06-02 03:40:42'),
('sidebar_brand_superadmin', 'Super Admin Portal', '2025-06-02 03:54:46'),
('site_logo_url', '', '2025-05-31 12:33:45'),
('site_subtitle', 'CNAHS TestBank', '2025-06-01 15:24:46'),
('site_title', 'CNAHS TestBank', '2025-06-01 15:24:46'),
('smtp_auth', '1', '2025-11-30 15:30:19'),
('smtp_host', 'smtp.gmail.com', '2025-11-30 15:30:19'),
('smtp_password', 'ovuzhhrkztjxvuf', '2025-11-30 15:30:19'),
('smtp_port', '587', '2025-11-30 15:30:19'),
('smtp_secure', 'tls', '2025-11-30 15:30:19'),
('smtp_username', 'cnahstestbank@gmail.com', '2025-11-30 15:30:19'),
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
(5, 'admin', 'admin', 'Admin', NULL, '12', 'mechtitan23@gmail.com', NULL, '$2y$10$fc6dcaLO/ACgcaZi6run9uj6GmASBbkluKUvIna1k44Ljm/BBvZDq', 0, 'admin', 0, 'active', NULL, NULL, NULL, NULL, '2025-06-17 23:32:51', NULL, NULL, NULL, '2025-05-29 21:40:57', '2025-06-03 16:03:46', NULL, NULL, 0, 0),
(19, 'admin1', 'admin1', 'mech', NULL, 'mech', 'mech1titan23@gmail.com', NULL, '$2y$10$GAIirAhuz53UoyfwXEL6uOKn5EID9.UBPq85/yrZxRv5c.zvTe1CO', 0, 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-06-01 11:48:52', '2025-06-04 06:03:48', NULL, NULL, 0, 0),
(36, '22-08364', '22-08364', 'Mark Joseph', 'Manalo', 'Martinez', 'mech2titan23@gmail.com', NULL, '$2y$10$LnacpFfSrmcVK.FRRVzC7OeYKIlYIzhRAJB1VRJd9ASwX7e.IZjvi', 0, 'student', 0, 'active', '268090', '2025-11-30 17:07:40', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-02 01:36:28', NULL, NULL, 0, 0),
(37, '22-08365', '22-08365', '', '', '', 'martinezmarivic90@gmail.com', NULL, '$2y$10$1Nkc2w0QCWlNT319aIT/feJTSup0mXDcJxFiKGUQtr.6c9v1O77CW', 0, 'student', 0, 'active', '149183', '2025-11-05 20:15:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-05 12:05:45', NULL, NULL, 0, 0),
(38, NULL, 'faculty_test', 'Sherwin', '', 'Quizon', '', NULL, '$2y$10$VUkCkDdZ6LeF3RZteAyYW..HGrkvOGCFeMwmPNc1CyyGSORMqRAXm', 0, 'faculty', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, '', NULL, '2025-10-04 23:52:54', '2025-11-26 10:29:13', NULL, NULL, 0, 0),
(39, 'F-12-12122', 'F-12-12122', 'faculty', '', 'faculty', 'faculty12345@gmail.com', NULL, '$2y$10$igTcESL5Ywj465BVC5q1ue3qIfp.y7Stc7uTLb3LdO12jQX1cQJp.', 0, 'faculty', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(41, '22-11111', '22-11111', '', '', '', 'mech3titan23@gmail.com', NULL, '$2y$10$zcP7scaOrRvhDpe5xSFST.DJSONFO4JZQcKBt0KfOC086xX24MOYy', 1, 'student', 0, 'active', '898302', '2025-11-26 16:59:01', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-26 08:49:01', NULL, NULL, 0, 0),
(43, '22-07704', '22-07704', '', '', '', 'earl.banayo@gmail.com', NULL, '$2y$10$Mt3B07H1867Ut.orud9UvuQXKgxZ6lUMucXdcGDqF4w.7ADI94jn6', 1, 'student', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 09:31:57', NULL, NULL, 0, 0),
(44, '22-09757', '22-09757', '', '', '', 'ramos31408@gmail.com', NULL, '$2y$10$7LwO0ajSnj/xzRJCShL1g.I8ZUEGDaRAZumkPTOf4KAClEIKPLJ9m', 0, 'student', 0, 'active', '206996', '2025-11-26 18:32:32', '7d14097f32eecab9355398367ed03c3169b66e0beb8ee1d0ec1d0bd91fb9a635', '2025-11-27 11:20:09', NULL, NULL, NULL, NULL, NULL, '2025-11-26 10:22:32', NULL, NULL, 0, 0),
(45, '22-45223', '22-45223', '', '', '', 'ramosdrei1408@gmail.com', NULL, '$2y$10$K12G0UqgpI0ZvURXs7xPmutF4BhYLMJHZuOhE85LhKzXA5bWcM9Ku', 0, 'student', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(51, NULL, 'testuser_1764216385', 'Test', NULL, 'User', 'test_1764216385@example.com', NULL, '$2y$10$kVhd/4SolzvyStGJwmWhI.16zd8adEFmb3hJkhB/IgABOCOTfGaHu', 0, 'student', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 04:06:25', '2025-11-27 04:06:25', NULL, NULL, 0, 0),
(52, NULL, 'earl', 'earl', 'regullano', 'banayo', 'lightningfisr@gmail.com', NULL, '$2y$10$MYjIz1lOrtSjLMJuXbHMAun8VjS332IYFhUz4CKvMF9o4kwo/vyc.', 0, 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 04:24:05', '2025-11-27 04:24:05', NULL, NULL, 0, 0),
(53, NULL, 'kra', 'Mark', 'sdas', 'Joseph Martinez', 'lightningfist02@gmail.com', NULL, '$2y$10$gJzmBzmd1JJb5XvHWeC1gOXmHyqKoo0joti2oQJr52d.LsFvYBqBO', 0, 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 04:25:31', '2025-11-27 04:25:31', NULL, NULL, 0, 0),
(54, NULL, 'testuser_1764217928', 'Test', NULL, 'User', 'test_1764217928@example.com', NULL, '$2y$10$/1kaaAcVAfc6W/sb6ktKmOIzAEXWj5HVFw/OYweQ04iP3aVhozKfS', 0, 'student', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 04:32:08', '2025-11-27 04:32:08', NULL, NULL, 0, 0),
(55, '22-09090', '22-09090', '', '', '', 'earljohn.banayo@gmail.com', NULL, '$2y$10$at/Oqe0UwdqE8WGDW404tunLze5p/93RXAvIj.pimc4Epdi21d/eu', 0, 'student', 0, 'active', NULL, NULL, 'de823dc2f95f415f8bb316cd3d6e696e97daab4866b89bfb67241c151b9a231b', '2025-11-28 05:44:37', NULL, NULL, NULL, NULL, NULL, '2025-11-27 09:32:10', NULL, NULL, 0, 0),
(56, NULL, 'earlj', 'Dean Earl', 'Regullano', 'Banayo', 'earl@gmail.com', NULL, '$2y$10$/NAz1XM2E/PvamD/PoVSE.AX5xDRWVDtHPYxz.ulBS5P6RoHQrdnS', 0, 'faculty', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 10:43:12', '2025-11-27 10:43:12', NULL, NULL, 0, 0),
(58, NULL, 'dhsdas', 'hdsadjas', '', 'asdashda', 'dsahdsa@gmail.com', NULL, '$2y$10$w.w0ss4ycfQ82km7rZNiIubuUucwuVzIwwqmHg3Kb.hB/68EPXZEm', 0, 'faculty', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-27 15:46:00', '2025-11-27 15:46:00', NULL, NULL, 0, 0),
(60, '22-08374', '22-08374', '', '', '', 'mech0titan23@gmail.com', NULL, '$2y$10$pCMIUdGiq2iRWklpZxGdAeyo/rRhH.4ukO9Vi.6FmxETgX63W2D8G', 0, 'student', 0, 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(61, '22-64938', '22-64938', '', '', '', 'sdasda@gmail.com', NULL, '$2y$10$RW30CBlJxXujv.0mOsaFx.PnrDON1bR85RSv4ThL0ZJB3V/qnA2Ie', 0, 'student', 0, 'pending', NULL, NULL, '50e83747eb2558842e48d34748518158e64e6b924cfe4ebbdb70fdac6fd9e09b', '2025-11-29 08:29:48', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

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
-- Table structure for table `user_practice_categories`
--

CREATE TABLE `user_practice_categories` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `is_favorite` tinyint(1) DEFAULT 0,
  `custom_name` varchar(100) DEFAULT NULL,
  `custom_color` varchar(7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_practice_categories`
--

INSERT INTO `user_practice_categories` (`id`, `user_id`, `category_id`, `is_favorite`, `custom_name`, `custom_color`, `created_at`, `updated_at`) VALUES
(1, 1, 13, 0, NULL, NULL, '2025-11-29 17:51:02', '2025-11-29 17:51:02');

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
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `setting_type` varchar(50) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`id`, `user_id`, `setting_type`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 38, 'accessibility', 'fontSize', 'small', '2025-10-18 06:16:17', '2025-10-18 06:16:30'),
(2, 38, 'accessibility', 'lineHeight', 'normal', '2025-10-18 06:16:17', '2025-10-18 06:16:30'),
(3, 38, 'accessibility', 'highContrast', '0', '2025-10-18 06:16:17', '2025-10-18 06:16:30'),
(4, 38, 'accessibility', 'reduceMotion', '0', '2025-10-18 06:16:17', '2025-10-18 06:16:30'),
(5, 38, 'accessibility', 'focusIndicators', '1', '2025-10-18 06:16:17', '2025-10-18 06:16:30'),
(6, 38, 'accessibility', 'screenReaderSupport', '0', '2025-10-18 06:16:17', '2025-10-18 06:16:30'),
(79, 38, 'notifications', 'test_setting_1', '1', '2025-10-18 06:25:54', '2025-10-18 07:06:19'),
(80, 38, 'notifications', 'test_setting_2', 'test_value', '2025-10-18 06:25:54', '2025-10-18 07:06:19'),
(81, 38, 'notifications', 'test_setting_3', '0', '2025-10-18 06:25:54', '2025-10-18 07:06:19'),
(100, 38, 'notifications', 'emailNewSubmissions', '0', '2025-10-18 07:09:19', '2025-10-18 08:29:50'),
(101, 38, 'notifications', 'emailTestReminders', '0', '2025-10-18 07:09:19', '2025-10-18 08:29:50'),
(102, 38, 'notifications', 'emailViolations', '1', '2025-10-18 07:09:19', '2025-10-18 08:29:50'),
(106, 38, 'notifications', 'emailSystem', '1', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(107, 38, 'notifications', 'appStudentActivity', '1', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(108, 38, 'notifications', 'appExamCompletion', '1', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(109, 38, 'notifications', 'appQuestionBank', '0', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(110, 38, 'notifications', 'notificationFrequency', 'daily', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(111, 38, 'notifications', 'quietHours', 'night', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(112, 38, 'notifications', 'soundNotifications', '1', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(113, 38, 'notifications', 'browserPushNotifications', '1', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(114, 38, 'notifications', 'desktopNotifications', '0', '2025-10-18 07:09:55', '2025-10-18 08:29:50'),
(115, 38, 'appearance', 'theme', 'light', '2025-10-18 07:10:08', '2025-10-18 07:10:08'),
(116, 38, 'appearance', 'compactMode', '0', '2025-10-18 07:10:08', '2025-10-18 07:10:08'),
(117, 38, 'appearance', 'sidebarExpanded', '0', '2025-10-18 07:10:08', '2025-10-18 07:10:08'),
(118, 38, 'appearance', 'smoothAnimations', '1', '2025-10-18 07:10:08', '2025-10-18 07:10:08');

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
(4, '51o18vmharfovnss4ljen1cafl', '2025-11-05 20:04:25'),
(5, '51c0rjfj1mglsp6f8t5hnm1uuc', '2025-12-01 00:02:18'),
(29, 'r8qt53dovqghoev71g7mbn8om3', '2025-11-11 10:10:30'),
(36, 'c202urag3236fceeb35qmrh3c9', '2025-11-30 16:10:13'),
(38, 'eiqk9o68eimeffjhpculq7d5rl', '2025-11-30 19:51:51'),
(45, 'csknv6ifpj4tqdf6v1daioq9vr', '2025-11-26 18:27:34'),
(59, '9r635vkvrum9jkq7b1v9ke1k04', '2025-11-28 10:31:13');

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

-- --------------------------------------------------------

--
-- Structure for view `resources`
--
DROP TABLE IF EXISTS `resources`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `resources`  AS SELECT `faculty_resources`.`id` AS `id`, `faculty_resources`.`faculty_id` AS `faculty_id`, `faculty_resources`.`category_id` AS `category_id`, `faculty_resources`.`title` AS `title`, `faculty_resources`.`description` AS `description`, `faculty_resources`.`type` AS `type`, `faculty_resources`.`mime_type` AS `mime_type`, `faculty_resources`.`file_path` AS `file_path`, `faculty_resources`.`file_name` AS `file_name`, `faculty_resources`.`file_size` AS `size_bytes`, `faculty_resources`.`duration` AS `duration`, `faculty_resources`.`views` AS `views`, `faculty_resources`.`downloads` AS `downloads`, 1 AS `allow_download`, `faculty_resources`.`is_active` AS `published`, NULL AS `deleted_at`, `faculty_resources`.`created_at` AS `created_at`, `faculty_resources`.`updated_at` AS `updated_at` FROM `faculty_resources` ;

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
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_exams_created_by` (`created_by_id`),
  ADD KEY `idx_exam_status` (`status`,`start_time`),
  ADD KEY `idx_exams_course` (`course`),
  ADD KEY `idx_exams_course_id` (`course_id`),
  ADD KEY `idx_exams_faculty` (`faculty_id`),
  ADD KEY `idx_difficulty_level` (`difficulty_level`),
  ADD KEY `idx_exam_series` (`exam_series_id`),
  ADD KEY `idx_faculty_id` (`faculty_id`),
  ADD KEY `idx_exams_section_id` (`section_id`),
  ADD KEY `idx_exams_section_status` (`section_id`,`status`,`start_time`);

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
-- Indexes for table `exam_custom_questions`
--
ALTER TABLE `exam_custom_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_custom_exam` (`exam_id`);

--
-- Indexes for table `exam_custom_question_options`
--
ALTER TABLE `exam_custom_question_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_custom_question_id` (`custom_question_id`);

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
-- Indexes for table `exam_level_status`
--
ALTER TABLE `exam_level_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_series_level` (`exam_series_id`,`difficulty_level`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_exam_id` (`exam_id`);

--
-- Indexes for table `exam_notifications`
--
ALTER TABLE `exam_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_notifications_session` (`session_id`),
  ADD KEY `idx_exam_notifications_exam` (`exam_id`),
  ADD KEY `idx_exam_notifications_role_channel` (`recipient_role`,`channel`);

--
-- Indexes for table `exam_participants`
--
ALTER TABLE `exam_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_exam_student` (`exam_id`,`student_id`),
  ADD KEY `idx_exam_participants_section` (`section_id`),
  ADD KEY `idx_exam_participants_status` (`status`);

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
-- Indexes for table `exam_question_assignments`
--
ALTER TABLE `exam_question_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_assignment_exam` (`exam_id`),
  ADD KEY `idx_assignment_bank` (`bank_question_id`),
  ADD KEY `idx_assignment_custom` (`custom_question_id`);

--
-- Indexes for table `exam_retake_schedule`
--
ALTER TABLE `exam_retake_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_series_level` (`exam_series_id`,`difficulty_level`),
  ADD KEY `idx_scheduled_start` (`scheduled_start`);

--
-- Indexes for table `exam_series`
--
ALTER TABLE `exam_series`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_faculty_course` (`faculty_id`,`course`);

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
  ADD UNIQUE KEY `uniq_faculty_course_pair` (`faculty_id`,`course_id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_course` (`course_name`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_faculty_courses_faculty` (`faculty_id`),
  ADD KEY `fk_faculty_courses_course` (`course_id`);

--
-- Indexes for table `faculty_resources`
--
ALTER TABLE `faculty_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_faculty_resources_section_id` (`section_id`),
  ADD KEY `idx_faculty_resources_section_active` (`section_id`,`is_active`,`created_at`);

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
-- Indexes for table `practice_categories`
--
ALTER TABLE `practice_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `idx_is_active` (`is_active`);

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
-- Indexes for table `practice_set_categories`
--
ALTER TABLE `practice_set_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_set_category` (`practice_set_id`,`category_id`),
  ADD KEY `idx_practice_set_id` (`practice_set_id`),
  ADD KEY `idx_category_id` (`category_id`);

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
  ADD KEY `ix_preapproved_status` (`status`),
  ADD KEY `idx_preapproved_section` (`section_id`),
  ADD KEY `idx_subject_id` (`subject_id`);

--
-- Indexes for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_category_name` (`name`),
  ADD KEY `idx_resource_categories_created_by` (`created_by`);

--
-- Indexes for table `resource_comments`
--
ALTER TABLE `resource_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resource_id` (`resource_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_parent_id` (`parent_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `resource_comment_reactions`
--
ALTER TABLE `resource_comment_reactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_comment_reaction` (`user_id`,`comment_id`),
  ADD KEY `idx_comment_id` (`comment_id`);

--
-- Indexes for table `resource_notes`
--
ALTER TABLE `resource_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resource_user` (`resource_id`,`user_id`),
  ADD KEY `idx_timestamp` (`timestamp_seconds`),
  ADD KEY `fk_resource_notes_user` (`user_id`);

--
-- Indexes for table `resource_progress`
--
ALTER TABLE `resource_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_resource_progress` (`user_id`,`resource_id`),
  ADD KEY `idx_completed` (`completed`),
  ADD KEY `idx_last_accessed` (`last_accessed_at`),
  ADD KEY `fk_resource_progress_resource` (`resource_id`);

--
-- Indexes for table `resource_saves`
--
ALTER TABLE `resource_saves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_resource` (`user_id`,`resource_id`),
  ADD KEY `idx_user_position` (`user_id`,`position`),
  ADD KEY `idx_resource_id` (`resource_id`);

--
-- Indexes for table `resource_user_categories`
--
ALTER TABLE `resource_user_categories`
  ADD PRIMARY KEY (`user_id`,`resource_id`);

--
-- Indexes for table `resource_views`
--
ALTER TABLE `resource_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resource` (`resource_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_viewed` (`viewed_at`);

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
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_sections_name` (`name`),
  ADD UNIQUE KEY `ux_sections_code` (`code`),
  ADD KEY `idx_sections_course` (`course_id`),
  ADD KEY `fk_sections_created_by` (`created_by`),
  ADD KEY `fk_sections_updated_by` (`updated_by`);

--
-- Indexes for table `section_faculty`
--
ALTER TABLE `section_faculty`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_section_faculty_unique` (`section_id`,`faculty_id`),
  ADD KEY `idx_section_faculty_section` (`section_id`),
  ADD KEY `idx_section_faculty_faculty` (`faculty_id`),
  ADD KEY `idx_section_faculty_status` (`status`),
  ADD KEY `fk_section_faculty_assigned_by` (`assigned_by`);

--
-- Indexes for table `section_students`
--
ALTER TABLE `section_students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_section_student_unique` (`section_id`,`student_id`),
  ADD KEY `idx_section_students_section` (`section_id`),
  ADD KEY `idx_section_students_student` (`student_id`),
  ADD KEY `idx_section_students_status` (`status`),
  ADD KEY `fk_section_students_assigned_by` (`assigned_by`);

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
-- Indexes for table `user_practice_categories`
--
ALTER TABLE `user_practice_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_category` (`user_id`,`category_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_category_id` (`category_id`);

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
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_setting` (`user_id`,`setting_type`,`setting_key`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_setting_type` (`setting_type`);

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=231;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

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
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT for table `exam_custom_questions`
--
ALTER TABLE `exam_custom_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `exam_custom_question_options`
--
ALTER TABLE `exam_custom_question_options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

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
-- AUTO_INCREMENT for table `exam_level_status`
--
ALTER TABLE `exam_level_status`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_notifications`
--
ALTER TABLE `exam_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_participants`
--
ALTER TABLE `exam_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=139;

--
-- AUTO_INCREMENT for table `exam_questions`
--
ALTER TABLE `exam_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=193;

--
-- AUTO_INCREMENT for table `exam_question_answers`
--
ALTER TABLE `exam_question_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=729;

--
-- AUTO_INCREMENT for table `exam_question_assignments`
--
ALTER TABLE `exam_question_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_retake_schedule`
--
ALTER TABLE `exam_retake_schedule`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_series`
--
ALTER TABLE `exam_series`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_session_events`
--
ALTER TABLE `exam_session_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=176;

--
-- AUTO_INCREMENT for table `exam_session_locks`
--
ALTER TABLE `exam_session_locks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `exam_session_metrics`
--
ALTER TABLE `exam_session_metrics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_session_states`
--
ALTER TABLE `exam_session_states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `faculty_resources`
--
ALTER TABLE `faculty_resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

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
-- AUTO_INCREMENT for table `practice_categories`
--
ALTER TABLE `practice_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `practice_sets`
--
ALTER TABLE `practice_sets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `practice_set_categories`
--
ALTER TABLE `practice_set_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `practice_terms`
--
ALTER TABLE `practice_terms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `resource_categories`
--
ALTER TABLE `resource_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `resource_comments`
--
ALTER TABLE `resource_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resource_comment_reactions`
--
ALTER TABLE `resource_comment_reactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resource_notes`
--
ALTER TABLE `resource_notes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resource_progress`
--
ALTER TABLE `resource_progress`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resource_saves`
--
ALTER TABLE `resource_saves`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `resource_views`
--
ALTER TABLE `resource_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `section_faculty`
--
ALTER TABLE `section_faculty`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `section_students`
--
ALTER TABLE `section_students`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `session_settings`
--
ALTER TABLE `session_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_courses`
--
ALTER TABLE `student_courses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `two_factor_settings`
--
ALTER TABLE `two_factor_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `user_notification_preferences`
--
ALTER TABLE `user_notification_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_practice_categories`
--
ALTER TABLE `user_practice_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user_remember_tokens`
--
ALTER TABLE `user_remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;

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
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `fk_exams_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_exams_created_by` FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_exams_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_exams_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON UPDATE CASCADE;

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
  ADD CONSTRAINT `fk_answer_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`id`);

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
-- Constraints for table `exam_custom_questions`
--
ALTER TABLE `exam_custom_questions`
  ADD CONSTRAINT `fk_custom_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_custom_question_options`
--
ALTER TABLE `exam_custom_question_options`
  ADD CONSTRAINT `fk_custom_option_question` FOREIGN KEY (`custom_question_id`) REFERENCES `exam_custom_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_enrollments`
--
ALTER TABLE `exam_enrollments`
  ADD CONSTRAINT `fk_enrollment_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_participants`
--
ALTER TABLE `exam_participants`
  ADD CONSTRAINT `fk_exam_participants_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_participants_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `exam_question_assignments`
--
ALTER TABLE `exam_question_assignments`
  ADD CONSTRAINT `fk_assignment_bank_question` FOREIGN KEY (`bank_question_id`) REFERENCES `exam_questions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignment_custom_question` FOREIGN KEY (`custom_question_id`) REFERENCES `exam_custom_questions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignment_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD CONSTRAINT `exam_sessions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  ADD CONSTRAINT `fk_exam_sessions_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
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
  ADD CONSTRAINT `fk_faculty_courses_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_faculty_courses_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `faculty_resources`
--
ALTER TABLE `faculty_resources`
  ADD CONSTRAINT `faculty_resources_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `faculty_resources_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `resource_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_faculty_resources_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON UPDATE CASCADE;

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
-- Constraints for table `practice_set_categories`
--
ALTER TABLE `practice_set_categories`
  ADD CONSTRAINT `practice_set_categories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `practice_categories` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `fk_preapproved_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_preapproved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD CONSTRAINT `fk_resource_categories_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `resource_comments`
--
ALTER TABLE `resource_comments`
  ADD CONSTRAINT `fk_resource_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resource_comments_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resource_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_comment_reactions`
--
ALTER TABLE `resource_comment_reactions`
  ADD CONSTRAINT `fk_comment_reactions_comment` FOREIGN KEY (`comment_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_comment_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_notes`
--
ALTER TABLE `resource_notes`
  ADD CONSTRAINT `fk_resource_notes_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resource_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_progress`
--
ALTER TABLE `resource_progress`
  ADD CONSTRAINT `fk_resource_progress_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resource_progress_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_saves`
--
ALTER TABLE `resource_saves`
  ADD CONSTRAINT `fk_resource_saves_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resource_saves_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resource_views`
--
ALTER TABLE `resource_views`
  ADD CONSTRAINT `resource_views_ibfk_1` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resource_views_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `fk_sections_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sections_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sections_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `section_faculty`
--
ALTER TABLE `section_faculty`
  ADD CONSTRAINT `fk_section_faculty_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_faculty_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_faculty_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `section_students`
--
ALTER TABLE `section_students`
  ADD CONSTRAINT `fk_section_students_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_students_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_section_students_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD CONSTRAINT `fk_student_course_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_course_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_practice_categories`
--
ALTER TABLE `user_practice_categories`
  ADD CONSTRAINT `user_practice_categories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `practice_categories` (`id`) ON DELETE CASCADE;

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
