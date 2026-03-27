-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 11, 2025 at 06:07 AM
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

INSERT INTO `users` (`id`, `id_number`, `username`, `first_name`, `last_name`, `email`, `email_verified_at`, `password`, `role`, `is_admin`, `status`, `verification_token`, `verification_expires`, `last_login`, `profile_picture`, `phone`, `remember_token`, `created_at`, `updated_at`, `deleted_at`, `two_factor_secret`, `two_factor_enabled`, `is_locked`) VALUES
(4, NULL, 'mechtitan9', 'Mechtitan', '23', 'mechtitan9@gmail.com', NULL, '$2y$10$RDiDgoo1zK/PhHTkJgGtku4r2ZyO3yVpp3fPjMI6eocQmPD1D9pxK', 'super_admin', 1, 'active', NULL, NULL, '2025-06-11 03:48:11', '/NewFolder/super_admin/frontend/uploads/profile_4_1749516859.jpg', NULL, NULL, '2025-05-28 16:13:43', '2025-05-28 16:13:43', NULL, NULL, 0, 0),
(5, NULL, 'admin', 'Admin', '12', 'mechtitan23@gmail.com', NULL, '$2y$10$fc6dcaLO/ACgcaZi6run9uj6GmASBbkluKUvIna1k44Ljm/BBvZDq', 'admin', 0, 'active', NULL, NULL, '2025-06-11 02:57:18', NULL, NULL, NULL, '2025-05-29 21:40:57', '2025-06-03 16:03:46', NULL, NULL, 0, 0),
(19, NULL, 'admin1', 'mech', 'mech', 'mech1titan23@gmail.com', NULL, '$2y$10$GAIirAhuz53UoyfwXEL6uOKn5EID9.UBPq85/yrZxRv5c.zvTe1CO', 'admin', 0, 'active', NULL, NULL, NULL, NULL, NULL, NULL, '2025-06-01 11:48:52', '2025-06-04 06:03:48', NULL, NULL, 0, 0),
(25, NULL, '22-08363', '', '', 'titanGel@gmail.com', NULL, '$2y$10$f.w8RU0sdF1HeOtHHU0kG.iVUttbQnPUHmZ3mJEguPE.Z2wRV2jIe', 'student', 0, 'active', '7a33fb25d26ec85275b04477cf5585203a9f6375e8eaf3aee5ed211a1d53b89a', '2025-06-06 03:24:14', NULL, NULL, NULL, NULL, NULL, '2025-06-11 04:06:27', NULL, NULL, 0, 0),
(26, NULL, '22-08364', '', '', 'mech2titan23@gmail.com', NULL, '$2y$10$NzHgq.T5i8RpMxo1bTdgKuXSzEH2OzIUyviXGbiSueR1X9WJfNYY6', 'student', 0, 'pending', '32f6864be5a19e44a77974f3ec0a9caefe65adb65e1fa7a4386eac6f9916fe6e', '2025-06-07 01:16:32', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(27, NULL, 'F-10-10001', '', '', 'mech0titan23@gmail.com', NULL, '$2y$10$wgGVG92Nvh.43ELOr3.GMODP9SHxZecxCVLJPGjMWPXKYn2YZhF5q', 'faculty', 0, 'active', 'b263a1cb8443c620d851e833136473539c9d823dd69792bf559dfb271e4ba1fb', '2025-06-12 01:17:57', NULL, NULL, NULL, NULL, NULL, '2025-06-11 04:05:34', NULL, NULL, 0, 0),
(28, NULL, 'F-10-10002', '', '', 'faculty1@gmail.com', NULL, '$2y$10$LEbxjFOFqCKHLZjeSTAn3Ov0gNpNr4r0y1TEMrfsGnbf5W5oFRoya', 'faculty', 0, 'active', 'ee65f0dcaf03fa953d9d864cf3deaa8e0b99a0f50c471885eb671cd2a4653f0f', '2025-06-12 03:23:47', NULL, NULL, NULL, NULL, NULL, '2025-06-11 03:49:25', NULL, NULL, 0, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
