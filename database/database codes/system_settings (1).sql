-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 31, 2025 at 02:41 PM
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
('account_lockout_duration', '15', '2025-05-31 12:33:45'),
('admin_email', 'admin@example.com', '2025-05-29 17:05:58'),
('date_format', 'Y-m-d', '2025-05-31 12:33:45'),
('default_locale', 'en', '2025-05-30 07:01:15'),
('enable_2fa', '0', '2025-05-31 11:53:32'),
('favicon_url', '', '2025-05-31 12:33:45'),
('items_per_page', '20', '2025-05-29 17:05:58'),
('maintenance_message', '', '2025-05-31 12:33:45'),
('maintenance_mode', '0', '2025-05-29 17:05:58'),
('max_login_attempts', '5', '2025-05-31 11:53:32'),
('password_expiration_days', '90', '2025-05-31 12:33:45'),
('password_min_length', '8', '2025-05-31 11:53:32'),
('require_lowercase', '1', '2025-05-31 12:33:45'),
('require_numbers', '1', '2025-05-31 11:53:32'),
('require_special', '0', '2025-05-31 12:37:19'),
('require_uppercase', '1', '2025-05-31 11:53:32'),
('session_cookie_httponly', '1', '2025-05-31 12:33:45'),
('session_cookie_secure', '1', '2025-05-31 12:33:45'),
('session_timeout_minutes', '30', '2025-05-31 11:18:40'),
('site_logo_url', '', '2025-05-31 12:33:45'),
('site_subtitle', 'Admin Portal', '2025-05-29 17:05:58'),
('site_title', 'My Application', '2025-05-31 12:37:19'),
('theme', 'light', '2025-05-31 12:33:45'),
('timezone', 'Asia/Manila', '2025-05-31 12:33:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
