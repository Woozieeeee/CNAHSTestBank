-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 06, 2025 at 06:19 AM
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
) ;

--
-- Dumping data for table `pre_approved_ids`
--

INSERT INTO `pre_approved_ids` (`id`, `id_number`, `email`, `type`, `status`, `user_id`, `created_by`, `created_at`, `updated_at`) VALUES
(5, '22-10001', 'student1@example.com', 'student', 'pending', NULL, 5, '2025-06-03 22:01:52', '2025-06-04 04:28:25'),
(6, 'F-23-101', 'faculty1@example.com', 'faculty', 'pending', NULL, 5, '2025-06-03 22:01:52', '2025-06-04 04:28:08'),
(7, '22-08364', NULL, 'student', 'pending', NULL, 5, '2025-06-03 22:48:45', '2025-06-03 22:48:45'),
(9, '22-08365', NULL, 'student', 'pending', NULL, 5, '2025-06-06 04:17:35', '2025-06-06 04:17:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_id_number` (`id_number`),
  ADD KEY `idx_type_status` (`type`,`status`),
  ADD KEY `fk_user` (`user_id`),
  ADD KEY `fk_created_by` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  ADD CONSTRAINT `fk_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
