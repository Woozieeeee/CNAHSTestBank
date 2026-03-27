-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 20, 2025 at 03:26 AM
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

--
-- Indexes for dumped tables
--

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
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pre_approved_ids`
--
ALTER TABLE `pre_approved_ids`
  ADD CONSTRAINT `fk_preapproval_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_preapproved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
