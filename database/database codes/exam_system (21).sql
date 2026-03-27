-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 20, 2025 at 05:00 AM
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
CREATE DEFINER=`root`@`localhost` PROCEDURE `generate_faculty_id` (OUT `new_id` VARCHAR(20))   BEGIN
    DECLARE year_part VARCHAR(4);
    DECLARE last_sequence INT;
    DECLARE new_sequence INT;
    
    
    SET year_part = DATE_FORMAT(CURRENT_DATE, '%Y');
    
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(faculty_id, 9) AS UNSIGNED)), 0)
    INTO last_sequence
    FROM faculty
    WHERE faculty_id LIKE CONCAT('FAC-', year_part, '-%');
    
    
    SET new_sequence = last_sequence + 1;
    
    
    SET new_id = CONCAT('FAC-', year_part, '-', LPAD(new_sequence, 4, '0'));
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `generate_student_id` (OUT `new_id` VARCHAR(20))   BEGIN
    DECLARE year_part VARCHAR(2);
    DECLARE last_sequence INT;
    DECLARE new_sequence INT;
    
    
    SET year_part = DATE_FORMAT(CURRENT_DATE, '%y');
    
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(student_id, 4) AS UNSIGNED)), 0)
    INTO last_sequence
    FROM students
    WHERE student_id LIKE CONCAT(year_part, '-%');
    
    
    SET new_sequence = last_sequence + 1;
    
    
    SET new_id = CONCAT(year_part, '-', LPAD(new_sequence, 5, '0'));
END$$

DELIMITER ;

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
  `type` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(151, 5, 'delete_user', '', NULL, 'Deleted user 30', NULL, NULL, NULL, NULL, '2025-06-18 14:54:31');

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
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `status` enum('active','scheduled','draft','archived') NOT NULL DEFAULT 'draft',
  `start_time` datetime DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `last_updated` datetime DEFAULT NULL,
  `question_count` int(11) DEFAULT NULL,
  `total_questions` int(11) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `enrolled` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_sessions`
--

CREATE TABLE `exam_sessions` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `started_at` datetime DEFAULT NULL,
  `status` enum('in_progress','completed','paused') NOT NULL,
  `online_count` int(11) DEFAULT 0,
  `time_remaining` varchar(50) DEFAULT NULL,
  `time_percent` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(9, '2025_05_28_231406_create_password_resets_table', 5);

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
(75, 4, '', NULL, NULL, 'Reactivated admin ID 19', 0, 0, '2025-06-04 06:03:48');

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
(6, 29, '22-09876', '2508bdc7b98de6158b1ce7e18d58c20dadc9ea4c23d67a637810d2946a8a58b3', 'pending', '2025-06-18 00:05:43', '2025-06-18 00:05:43'),
(8, 31, '22-08364', '42b21aab134037c49775c557d75a411fe5f403e659aa7ab69814c32549ebfadf', 'pending', '2025-06-18 23:28:14', '2025-06-18 23:28:14');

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
-- Table structure for table `pre_approved_ids`
--

CREATE TABLE `pre_approved_ids` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_number` varchar(20) NOT NULL COMMENT 'Student ID (22-08364) or Faculty ID (F-23-101)',
  `email` varchar(100) DEFAULT NULL COMMENT 'Optional: Pre-approved email',
  `type` enum('student','faculty') NOT NULL,
  `status` enum('pending','used') NOT NULL DEFAULT 'pending',
  `user_id` bigint(10) UNSIGNED DEFAULT NULL COMMENT 'Links to users.id after registration',
  `created_by` bigint(10) UNSIGNED DEFAULT NULL COMMENT 'Admin who added this ID',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pre_approved_ids`
--

INSERT INTO `pre_approved_ids` (`id`, `id_number`, `email`, `type`, `status`, `user_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '22-10001', 'student1@example.com', 'student', 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(2, '22-10002', 'student2@example.com', 'student', 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(4, 'F-20002', 'faculty2@example.com', 'faculty', 'pending', NULL, 1, '2025-06-06 22:39:52', '2025-06-06 22:39:52'),
(5, 'F-10-10001', NULL, 'faculty', 'pending', NULL, 5, '2025-06-11 04:05:29', '2025-06-11 04:05:29'),
(7, '22-08364', NULL, 'student', 'pending', NULL, 5, '2025-06-12 16:44:05', '2025-06-18 14:54:31');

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
('session_timeout_minutes', '20', '2025-06-01 15:25:14'),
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
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_number` varchar(20) DEFAULT NULL,
  `username` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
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

INSERT INTO `users` (`id`, `id_number`, `username`, `first_name`, `last_name`, `email`, `email_verified_at`, `password`, `role`, `is_admin`, `status`, `approval_otp`, `otp_expires_at`, `verification_token`, `verification_expires`, `last_login`, `profile_picture`, `phone`, `remember_token`, `created_at`, `updated_at`, `deleted_at`, `two_factor_secret`, `two_factor_enabled`, `is_locked`) VALUES
(4, 'mechtitan9', 'mechtitan9', 'Mechtitan', '23', 'mechtitan9@gmail.com', NULL, '$2y$10$ebOAuJzlviOrJkazdRQ4KOqbxKvEfAIw7gP9dmZcqYd7y0p73iREO', 'super_admin', 1, 'active', NULL, NULL, NULL, NULL, '2025-06-16 01:53:47', '/NewFolder/super_admin/frontend/uploads/profile_4_1749516859.jpg', NULL, NULL, '2025-05-28 16:13:43', '2025-05-28 16:13:43', NULL, NULL, 0, 0),
(5, 'admin', 'admin', 'Admin', '12', 'mechtitan23@gmail.com', NULL, '$2y$10$fc6dcaLO/ACgcaZi6run9uj6GmASBbkluKUvIna1k44Ljm/BBvZDq', 'admin', 0, 'active', NULL, NULL, NULL, NULL, '2025-06-17 23:32:51', NULL, NULL, NULL, '2025-05-29 21:40:57', '2025-06-03 16:03:46', NULL, NULL, 0, 0),
(19, 'admin1', 'admin1', 'mech', 'mech', 'mech1titan23@gmail.com', NULL, '$2y$10$GAIirAhuz53UoyfwXEL6uOKn5EID9.UBPq85/yrZxRv5c.zvTe1CO', 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-06-01 11:48:52', '2025-06-04 06:03:48', NULL, NULL, 0, 0),
(29, '22-09876', '22-09876', '', '', 'mech0titan23@gmail.com', NULL, '$2y$10$swU/85VszuaY88lz4V7rD.g3AkqpH.SxICGuBEXmBA3KNqEIb6pfK', 'student', 0, 'pending', NULL, NULL, '2508bdc7b98de6158b1ce7e18d58c20dadc9ea4c23d67a637810d2946a8a58b3', '2025-06-18 18:05:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(31, '22-08364', '22-08364', '', '', 'mech2titan23@gmail.com', NULL, '$2y$10$CEwbCbVn.FTnOSljfwmc/eAkO8jIme1kZ5EzYYaegWX.0HRDmoO7i', 'student', 0, 'pending', NULL, NULL, '42b21aab134037c49775c557d75a411fe5f403e659aa7ab69814c32549ebfadf', '2025-06-19 17:28:14', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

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
(6, 5, '$2y$10$tyFkzHPQ8b0gXRAi1OZRI.LzRHJ/AL3Dj.I9c5YnRkOMaYxK.KSAa', '2025-07-11 02:38:53', '2025-06-11 00:38:53');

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
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `exam_id` (`exam_id`);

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
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `ix_users_idnumber` (`id_number`);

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
-- Indexes for table `user_tasks`
--
ALTER TABLE `user_tasks`
  ADD PRIMARY KEY (`user_id`,`task_key`),
  ADD KEY `idx_user_id` (`user_id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=152;

--
-- AUTO_INCREMENT for table `backup_history`
--
ALTER TABLE `backup_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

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
-- AUTO_INCREMENT for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `user_remember_tokens`
--
ALTER TABLE `user_remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD CONSTRAINT `exam_sessions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`);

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
-- Constraints for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  ADD CONSTRAINT `fk_preapproval_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_preapproved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
