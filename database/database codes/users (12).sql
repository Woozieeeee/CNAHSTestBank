-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 18, 2025 at 04:59 AM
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
(4, 'mechtitan9', 'mechtitan9', 'Mechtitan', '23', 'mechtitan9@gmail.com', NULL, '$2y$10$RDiDgoo1zK/PhHTkJgGtku4r2ZyO3yVpp3fPjMI6eocQmPD1D9pxK', 'super_admin', 1, 'active', NULL, NULL, NULL, NULL, '2025-06-16 01:53:47', '/NewFolder/super_admin/frontend/uploads/profile_4_1749516859.jpg', NULL, NULL, '2025-05-28 16:13:43', '2025-05-28 16:13:43', NULL, NULL, 0, 0),
(5, 'admin', 'admin', 'Admin', '12', 'mechtitan23@gmail.com', NULL, '$2y$10$fc6dcaLO/ACgcaZi6run9uj6GmASBbkluKUvIna1k44Ljm/BBvZDq', 'admin', 0, 'active', NULL, NULL, NULL, NULL, '2025-06-17 23:32:51', NULL, NULL, NULL, '2025-05-29 21:40:57', '2025-06-03 16:03:46', NULL, NULL, 0, 0),
(19, 'admin1', 'admin1', 'mech', 'mech', 'mech1titan23@gmail.com', NULL, '$2y$10$GAIirAhuz53UoyfwXEL6uOKn5EID9.UBPq85/yrZxRv5c.zvTe1CO', 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-06-01 11:48:52', '2025-06-04 06:03:48', NULL, NULL, 0, 0),
(29, '22-09876', '22-09876', '', '', 'mech0titan23@gmail.com', NULL, '$2y$10$swU/85VszuaY88lz4V7rD.g3AkqpH.SxICGuBEXmBA3KNqEIb6pfK', 'student', 0, 'pending', NULL, NULL, '2508bdc7b98de6158b1ce7e18d58c20dadc9ea4c23d67a637810d2946a8a58b3', '2025-06-18 18:05:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(30, '22-08364', '22-08364', '', '', 'mech2titan23@gmail.com', NULL, '$2y$10$yOYkZH8GjbAgFGBx0nPQK.FL4yF/oh5DXiKKsyMlqnSQasBwU0dAG', 'student', 0, 'active', NULL, NULL, 'f5cb83f079f6a9a96f28c0bbca9881a5ffe6c84b41b94af3ac4c552a66a942b4', '2025-06-19 02:11:13', '2025-06-18 00:37:38', NULL, NULL, NULL, NULL, '2025-06-18 00:12:10', NULL, NULL, 0, 0);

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
  ADD KEY `ix_users_idnumber` (`id_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
