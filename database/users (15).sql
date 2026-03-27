-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 28, 2025 at 11:42 AM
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
(36, '22-08364', '22-08364', 'Mark Joseph', 'Manalo', 'Martinez', 'mech2titan23@gmail.com', NULL, '$2y$10$LjFBwnsxkkQ07zZ6KP9Mk.n9sk9vETgLpHVPpvsAbfWopH9jVYR4K', 0, 'student', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(37, '22-08365', '22-08365', '', '', '', 'martinezmarivic90@gmail.com', NULL, '$2y$10$1Nkc2w0QCWlNT319aIT/feJTSup0mXDcJxFiKGUQtr.6c9v1O77CW', 0, 'student', 0, 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

--
-- Indexes for dumped tables
--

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
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
