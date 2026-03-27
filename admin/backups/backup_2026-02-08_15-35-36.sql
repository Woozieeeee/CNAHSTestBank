-- Database Backup: 2026-02-08 15:35:36
SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";


-- Table structure for table `active_sessions`
DROP TABLE IF EXISTS `active_sessions`;
CREATE TABLE `active_sessions` (
  `session_id` varchar(128) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `role` enum('super_admin','admin','faculty','student') DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `active_sessions`
INSERT INTO `active_sessions` VALUES ('d69cd8mftk358h851qhgbk6ln7', '1', 'admin', NULL, NULL, '2026-02-07 10:01:39', '2026-02-07 10:01:39', '2026-02-07 10:01:39');
INSERT INTO `active_sessions` VALUES ('ietl8hff0uttm9keaqslui00sv', '1', 'admin', NULL, NULL, '2026-02-07 10:09:18', '2026-02-07 10:09:18', '2026-02-07 10:09:18');
INSERT INTO `active_sessions` VALUES ('kstj2gddspfjgvg9ogbnha87lo', '1', 'admin', NULL, NULL, '2026-02-07 10:09:43', '2026-02-07 10:09:43', '2026-02-07 10:09:43');
INSERT INTO `active_sessions` VALUES ('r4n8gtc0etmaqldtmrh5kcoa7r', '5', 'admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 22:35:36', '2026-02-08 19:21:31', '2026-02-08 22:35:36');
INSERT INTO `active_sessions` VALUES ('v8809pshs1df3l8h9avi2e0fbq', '1', 'admin', NULL, NULL, '2026-02-07 10:01:12', '2026-02-07 10:01:12', '2026-02-07 10:01:12');


-- Table structure for table `admins`
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '[]' CHECK (json_valid(`permissions`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `ix_admins_user` (`user_id`),
  CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admins_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `admins`
INSERT INTO `admins` VALUES ('1', '5', '[\"manage_faculty_students\",\"manage_exams\",\"manage_question_bank\",\"track_violations\",\"manage_announcements\",\"manage_academic_calendar\",\"generate_reports\",\"manage_admin_settings\"]', '2025-05-30 05:40:57', '2025-06-04 00:09:25');
INSERT INTO `admins` VALUES ('10', '52', '[]', '2025-11-27 12:24:05', '2025-11-27 12:24:05');
INSERT INTO `admins` VALUES ('11', '53', '[]', '2025-11-27 12:25:31', '2025-11-27 12:25:31');


-- Table structure for table `announcement_reads`
DROP TABLE IF EXISTS `announcement_reads`;
CREATE TABLE `announcement_reads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_announcement` (`user_id`,`announcement_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_announcement_id` (`announcement_id`),
  KEY `idx_read_at` (`read_at`),
  CONSTRAINT `announcement_reads_ibfk_1` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `announcement_reads`


-- Table structure for table `announcements`
DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `category` enum('important','general','event','course') NOT NULL DEFAULT 'general',
  `priority` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1=low, 2=medium, 3=high, 4=urgent',
  `author_name` varchar(100) NOT NULL DEFAULT 'System',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `author_id` int(11) DEFAULT NULL COMMENT 'Reference to admin/teacher who created it',
  `type` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`),
  KEY `idx_priority` (`priority`),
  KEY `idx_active_created` (`is_active`,`created_at`),
  FULLTEXT KEY `idx_search` (`title`,`content`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `announcements`


-- Table structure for table `attendance`
DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `lecture_id` bigint(20) unsigned NOT NULL,
  `status` enum('present','absent','late') DEFAULT 'present',
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_attendance_student` (`student_id`),
  KEY `fk_attendance_lecture` (`lecture_id`),
  CONSTRAINT `fk_attendance_lecture` FOREIGN KEY (`lecture_id`) REFERENCES `lectures` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `attendance`


-- Table structure for table `audit_logs`
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `target_type` varchar(255) NOT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `model_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  KEY `ix_audit_user` (`user_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=321 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `audit_logs`
INSERT INTO `audit_logs` VALUES ('1', '4', 'edit_admin', '', NULL, '{\"action\":\"edit\",\"id\":\"5\",\"username\":\"admin\",\"first_name\":\"anonymous\",\"last_name\":\"1001\",\"email\":\"mechtitan23@gmail.com\"}', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 08:42:35');
INSERT INTO `audit_logs` VALUES ('2', '4', 'edit_admin', '', NULL, 'Last_name changed from \'1001\' to \'10011\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 08:53:49');
INSERT INTO `audit_logs` VALUES ('3', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 08:54:47');
INSERT INTO `audit_logs` VALUES ('4', '4', 'activate_admin', '', NULL, 'Activated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 09:00:34');
INSERT INTO `audit_logs` VALUES ('5', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 09:00:43');
INSERT INTO `audit_logs` VALUES ('6', '4', 'activate_admin', '', NULL, 'Activated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 09:08:23');
INSERT INTO `audit_logs` VALUES ('7', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 09:08:28');
INSERT INTO `audit_logs` VALUES ('8', '4', 'activate_admin', '', NULL, 'Activated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 09:08:35');
INSERT INTO `audit_logs` VALUES ('9', '4', 'assign_roles', '', NULL, 'Assigned roles [] to admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 09:28:50');
INSERT INTO `audit_logs` VALUES ('10', '4', 'edit_admin', '', NULL, 'Last_name changed from \'10011\' to \'100\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 10:39:26');
INSERT INTO `audit_logs` VALUES ('11', '4', 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 10:39:42');
INSERT INTO `audit_logs` VALUES ('12', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 15:07:28');
INSERT INTO `audit_logs` VALUES ('13', '4', 'edit_admin', '', NULL, 'Last_name changed from \'100\' to \'1001\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-30 16:00:22');
INSERT INTO `audit_logs` VALUES ('14', '4', 'add_admin', '', NULL, 'Added admin \'mech1titan23\' (ID 2)', 'admin', '2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:20:08');
INSERT INTO `audit_logs` VALUES ('15', '4', 'delete_admin', '', NULL, 'Deleted admin ID 11', 'admin', '11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:24:31');
INSERT INTO `audit_logs` VALUES ('16', '4', 'delete_admin', '', NULL, 'Deleted admin ID 11', 'admin', '11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:24:56');
INSERT INTO `audit_logs` VALUES ('17', '4', 'add_admin', '', NULL, 'Added admin \'mech1titan23\' (ID 3)', 'admin', '3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:26:58');
INSERT INTO `audit_logs` VALUES ('18', '4', 'delete_admin', '', NULL, 'Deleted admin ID 12', 'admin', '12', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:27:06');
INSERT INTO `audit_logs` VALUES ('19', '4', 'add_admin', '', NULL, 'Added admin \'\' (ID 4)', 'admin', '4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:27:31');
INSERT INTO `audit_logs` VALUES ('20', '4', 'delete_admin', '', NULL, 'Deleted admin ID 13', 'admin', '13', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 02:27:38');
INSERT INTO `audit_logs` VALUES ('21', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:06:01');
INSERT INTO `audit_logs` VALUES ('22', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:09:54');
INSERT INTO `audit_logs` VALUES ('23', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:11:59');
INSERT INTO `audit_logs` VALUES ('24', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:12:06');
INSERT INTO `audit_logs` VALUES ('25', '4', 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:12:47');
INSERT INTO `audit_logs` VALUES ('26', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:17:33');
INSERT INTO `audit_logs` VALUES ('27', '4', 'reset_password', '', NULL, 'Requested password reset for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:18:02');
INSERT INTO `audit_logs` VALUES ('28', '4', 'toggle_2fa', '', NULL, 'Disabled 2FA for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:18:08');
INSERT INTO `audit_logs` VALUES ('29', '4', 'edit_admin', '', NULL, 'Last_name changed from \'1001\' to \'10011\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:18:27');
INSERT INTO `audit_logs` VALUES ('30', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:20:06');
INSERT INTO `audit_logs` VALUES ('31', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:20:40');
INSERT INTO `audit_logs` VALUES ('32', '4', 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:24:04');
INSERT INTO `audit_logs` VALUES ('33', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:40:41');
INSERT INTO `audit_logs` VALUES ('34', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 18:49:10');
INSERT INTO `audit_logs` VALUES ('35', '4', 'update', '', NULL, 'password_min_length changed from \'\' to \'8\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 19:53:32');
INSERT INTO `audit_logs` VALUES ('36', '4', 'update', '', NULL, 'require_uppercase changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 19:53:32');
INSERT INTO `audit_logs` VALUES ('37', '4', 'update', '', NULL, 'require_numbers changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 19:53:32');
INSERT INTO `audit_logs` VALUES ('38', '4', 'update', '', NULL, 'require_special changed from \'\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 19:53:32');
INSERT INTO `audit_logs` VALUES ('39', '4', 'update', '', NULL, 'max_login_attempts changed from \'\' to \'5\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 19:53:32');
INSERT INTO `audit_logs` VALUES ('40', '4', 'update', '', NULL, 'enable_2fa changed from \'\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 19:53:32');
INSERT INTO `audit_logs` VALUES ('41', '4', 'update_system_settings', '', NULL, 'require_special changed from \'0\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 20:15:29');
INSERT INTO `audit_logs` VALUES ('42', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:17:07');
INSERT INTO `audit_logs` VALUES ('43', '4', 'update_system_settings', '', NULL, 'theme changed from \'light\' to \'\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:17:07');
INSERT INTO `audit_logs` VALUES ('44', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:20:46');
INSERT INTO `audit_logs` VALUES ('45', '4', 'update_system_settings', '', NULL, 'sidebar_brand changed from \'\' to \'Super Admin\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:20:46');
INSERT INTO `audit_logs` VALUES ('46', '4', 'update_system_settings', '', NULL, 'theme changed from \'light\' to \'\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:20:46');
INSERT INTO `audit_logs` VALUES ('47', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'My Application\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:23:26');
INSERT INTO `audit_logs` VALUES ('48', '4', 'update_system_settings', '', NULL, 'sidebar_brand changed from \'Admin Portal\' to \'Super Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:23:26');
INSERT INTO `audit_logs` VALUES ('49', '4', 'update_system_settings', '', NULL, 'theme changed from \'light\' to \'\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:23:26');
INSERT INTO `audit_logs` VALUES ('50', '4', 'lock_admin', '', NULL, 'Locked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:42:58');
INSERT INTO `audit_logs` VALUES ('51', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:45:09');
INSERT INTO `audit_logs` VALUES ('52', '4', 'add_admin', '', NULL, 'Added admin \'mechmech\' (ID 5)', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:45:51');
INSERT INTO `audit_logs` VALUES ('53', '4', 'delete_admin', '', NULL, 'Deleted admin ID 14', 'admin', '14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:56:50');
INSERT INTO `audit_logs` VALUES ('54', '4', 'add_admin', '', NULL, 'Added admin \'mechmech\' (ID 6)', 'admin', '6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 21:57:16');
INSERT INTO `audit_logs` VALUES ('55', '4', 'delete_admin', '', NULL, 'Deleted admin ID 15', 'admin', '15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-05-31 22:27:24');
INSERT INTO `audit_logs` VALUES ('56', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 00:32:31');
INSERT INTO `audit_logs` VALUES ('57', '4', 'edit_admin', '', NULL, 'Last_name changed from \'10011\' to \'100\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 00:32:46');
INSERT INTO `audit_logs` VALUES ('58', '4', 'add_admin', '', NULL, 'Added admin \'dsadasd\' (ID 7)', 'admin', '7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 00:33:14');
INSERT INTO `audit_logs` VALUES ('59', '4', 'delete_admin', '', NULL, 'Deleted admin ID 16', 'admin', '16', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 00:40:04');
INSERT INTO `audit_logs` VALUES ('60', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 00:42:15');
INSERT INTO `audit_logs` VALUES ('61', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 00:48:57');
INSERT INTO `audit_logs` VALUES ('62', '4', 'edit_admin', '', NULL, 'Last_name changed from \'100\' to \'1001\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 19:39:42');
INSERT INTO `audit_logs` VALUES ('63', '4', 'edit_admin', '', NULL, 'Last_name changed from \'101\' to \'1011\'', 'admin', '17', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 19:39:55');
INSERT INTO `audit_logs` VALUES ('64', '4', 'delete_admin', '', NULL, 'Deleted admin ID 17', 'admin', '17', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 19:48:20');
INSERT INTO `audit_logs` VALUES ('65', '4', 'add_admin', '', NULL, 'Added admin \'admin1\' (ID 9)', 'admin', '9', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 19:48:52');
INSERT INTO `audit_logs` VALUES ('66', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 19:54:09');
INSERT INTO `audit_logs` VALUES ('67', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 19:56:55');
INSERT INTO `audit_logs` VALUES ('69', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:06:51');
INSERT INTO `audit_logs` VALUES ('70', '4', 'update_system_settings', '', NULL, 'site_title changed from \'\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:24:46');
INSERT INTO `audit_logs` VALUES ('71', '4', 'update_system_settings', '', NULL, 'site_subtitle changed from \'\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:24:46');
INSERT INTO `audit_logs` VALUES ('72', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:24:46');
INSERT INTO `audit_logs` VALUES ('73', '4', 'update_system_settings', '', NULL, 'sidebar_brand changed from \'\' to \'Super Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:24:46');
INSERT INTO `audit_logs` VALUES ('74', '4', 'update_system_settings', '', NULL, 'admin_email changed from \'\' to \'admin@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:24:46');
INSERT INTO `audit_logs` VALUES ('75', '4', 'update_system_settings', '', NULL, 'session_timeout_minutes changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:25:14');
INSERT INTO `audit_logs` VALUES ('76', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-01 23:32:35');
INSERT INTO `audit_logs` VALUES ('77', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 00:32:03');
INSERT INTO `audit_logs` VALUES ('78', '4', 'update_system_settings', '', NULL, 'admin_login_secret changed from \'vitals123\' to \'vitality123\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 00:33:28');
INSERT INTO `audit_logs` VALUES ('79', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 00:44:12');
INSERT INTO `audit_logs` VALUES ('80', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 00:58:37');
INSERT INTO `audit_logs` VALUES ('81', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 01:05:44');
INSERT INTO `audit_logs` VALUES ('82', '4', 'update_system_settings', '', NULL, 'default_locale changed from \'\' to \'en\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 01:06:33');
INSERT INTO `audit_logs` VALUES ('83', '4', 'update_system_settings', '', NULL, 'timezone changed from \'\' to \'Africa/Abidjan\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 01:06:33');
INSERT INTO `audit_logs` VALUES ('84', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 01:08:30');
INSERT INTO `audit_logs` VALUES ('85', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'Test Bank\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 01:11:43');
INSERT INTO `audit_logs` VALUES ('86', '4', 'update_system_settings', '', NULL, 'navbar_brand changed from \'CNAHS TestBank\' to \'TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 01:13:52');
INSERT INTO `audit_logs` VALUES ('87', '4', 'update_system_settings', '', NULL, 'admin_login_secret changed from \'vitality123\' to \'vitals123\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 04:35:27');
INSERT INTO `audit_logs` VALUES ('88', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 10:20:37');
INSERT INTO `audit_logs` VALUES ('89', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 10:20:45');
INSERT INTO `audit_logs` VALUES ('90', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 10:35:30');
INSERT INTO `audit_logs` VALUES ('91', '5', 'update_system_settings', '', NULL, 'sidebar_brand_admin changed from \'\' to \'Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 11:51:43');
INSERT INTO `audit_logs` VALUES ('92', '5', 'update_system_settings', '', NULL, 'sidebar_brand_superadmin changed from \'\' to \'Super Admin Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 11:54:46');
INSERT INTO `audit_logs` VALUES ('93', '4', 'edit_admin', '', NULL, 'No changes made', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 13:29:59');
INSERT INTO `audit_logs` VALUES ('94', '4', 'edit_admin', '', NULL, 'Last_name changed from \'1001\' to \'100\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 13:30:16');
INSERT INTO `audit_logs` VALUES ('95', '4', 'edit_admin', '', NULL, 'Last_name changed from \'100\' to \'1001\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 13:35:25');
INSERT INTO `audit_logs` VALUES ('96', '4', 'edit_admin', '', NULL, 'First_name changed from \'anonymous\' to \'Admin\'; Last_name changed from \'1001\' to \'1\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-02 13:41:30');
INSERT INTO `audit_logs` VALUES ('97', '4', 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:28:26');
INSERT INTO `audit_logs` VALUES ('98', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:39:31');
INSERT INTO `audit_logs` VALUES ('99', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:39:44');
INSERT INTO `audit_logs` VALUES ('100', '4', 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:45:21');
INSERT INTO `audit_logs` VALUES ('101', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:46:03');
INSERT INTO `audit_logs` VALUES ('102', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:53:04');
INSERT INTO `audit_logs` VALUES ('103', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:59:24');
INSERT INTO `audit_logs` VALUES ('104', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 06:59:38');
INSERT INTO `audit_logs` VALUES ('105', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 20:49:04');
INSERT INTO `audit_logs` VALUES ('106', '4', 'grant_access', '', NULL, 'Granted permissions [] to admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 22:34:22');
INSERT INTO `audit_logs` VALUES ('107', '4', 'grant_access', '', NULL, 'Granted permissions [] to admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 22:34:29');
INSERT INTO `audit_logs` VALUES ('108', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 0', 'admin', '0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 22:55:27');
INSERT INTO `audit_logs` VALUES ('109', '4', 'grant_access', '', NULL, 'Granted permissions [manage_faculty_students, manage_exams, manage_question_bank, track_violations, manage_announcements, manage_academic_calendar, generate_reports, manage_admin_settings] to admin ID 0', 'admin', '0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 22:56:07');
INSERT INTO `audit_logs` VALUES ('110', '4', 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:28:01');
INSERT INTO `audit_logs` VALUES ('111', '4', 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:39:20');
INSERT INTO `audit_logs` VALUES ('112', '4', 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:39:38');
INSERT INTO `audit_logs` VALUES ('113', '4', 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:47:34');
INSERT INTO `audit_logs` VALUES ('114', '4', 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:47:49');
INSERT INTO `audit_logs` VALUES ('115', '4', 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:49:45');
INSERT INTO `audit_logs` VALUES ('116', '4', 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-03 23:50:14');
INSERT INTO `audit_logs` VALUES ('117', '4', 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 00:00:46');
INSERT INTO `audit_logs` VALUES ('118', '4', 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 00:00:55');
INSERT INTO `audit_logs` VALUES ('119', '4', 'revoke_access', '', NULL, 'Revoke access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 00:03:22');
INSERT INTO `audit_logs` VALUES ('120', '4', 'edit_admin', '', NULL, 'Last_name changed from \'1\' to \'12\'', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 00:03:46');
INSERT INTO `audit_logs` VALUES ('121', '4', 'grant_access', '', NULL, 'Grant access for admin ID 5', 'admin', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 00:09:25');
INSERT INTO `audit_logs` VALUES ('122', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 12:46:26');
INSERT INTO `audit_logs` VALUES ('123', '4', 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 12:46:34');
INSERT INTO `audit_logs` VALUES ('124', '4', 'grant_access', '', NULL, 'Grant access for admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 12:46:44');
INSERT INTO `audit_logs` VALUES ('125', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 12:46:56');
INSERT INTO `audit_logs` VALUES ('126', '4', 'revoke_access', '', NULL, 'Revoke access for admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 12:52:42');
INSERT INTO `audit_logs` VALUES ('127', '4', 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 12:52:47');
INSERT INTO `audit_logs` VALUES ('128', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 13:08:14');
INSERT INTO `audit_logs` VALUES ('129', '4', 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 13:11:39');
INSERT INTO `audit_logs` VALUES ('130', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 13:16:00');
INSERT INTO `audit_logs` VALUES ('131', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 13:22:16');
INSERT INTO `audit_logs` VALUES ('132', '4', 'lock_admin', '', NULL, 'Locked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 13:26:03');
INSERT INTO `audit_logs` VALUES ('133', '4', 'unlock_admin', '', NULL, 'Unlocked admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 13:59:28');
INSERT INTO `audit_logs` VALUES ('134', '4', 'deactivate_admin', '', NULL, 'Deactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 14:03:28');
INSERT INTO `audit_logs` VALUES ('135', '4', 'activate_admin', '', NULL, 'Reactivated admin ID 19', 'admin', '19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-04 14:03:48');
INSERT INTO `audit_logs` VALUES ('136', NULL, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: 22-08365 (student)', NULL, NULL, NULL, NULL, '2025-06-06 09:14:03');
INSERT INTO `audit_logs` VALUES ('137', NULL, 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: 22-08365 (student)', NULL, NULL, NULL, NULL, '2025-06-06 12:35:47');
INSERT INTO `audit_logs` VALUES ('138', '5', 'update_system_settings', '', NULL, 'navbar_brand changed from \'TestBank\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36 OPR/118.0.0.0', '2025-06-11 11:03:11');
INSERT INTO `audit_logs` VALUES ('139', '5', 'user_approve', '', NULL, 'Approve user registration ID 28', NULL, NULL, NULL, NULL, '2025-06-11 11:49:25');
INSERT INTO `audit_logs` VALUES ('140', '5', 'user_approve', '', NULL, 'Approve user registration ID 27', NULL, NULL, NULL, NULL, '2025-06-11 12:05:03');
INSERT INTO `audit_logs` VALUES ('141', '5', 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: F-20001 (faculty)', NULL, NULL, NULL, NULL, '2025-06-11 12:05:14');
INSERT INTO `audit_logs` VALUES ('142', '5', 'user_approve', '', NULL, 'Approve user registration ID 27', NULL, NULL, NULL, NULL, '2025-06-11 12:05:34');
INSERT INTO `audit_logs` VALUES ('143', '5', 'user_approve', '', NULL, 'Approve user registration ID 25', NULL, NULL, NULL, NULL, '2025-06-11 12:06:27');
INSERT INTO `audit_logs` VALUES ('144', '5', 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID: 22-08364 (student)', NULL, NULL, NULL, NULL, '2025-06-13 00:43:16');
INSERT INTO `audit_logs` VALUES ('145', '5', 'delete_user', '', NULL, 'Deleted user 25', NULL, NULL, NULL, NULL, '2025-06-13 01:34:40');
INSERT INTO `audit_logs` VALUES ('146', '5', 'delete_user', '', NULL, 'Deleted user 27', NULL, NULL, NULL, NULL, '2025-06-13 01:34:53');
INSERT INTO `audit_logs` VALUES ('147', '5', 'delete_user', '', NULL, 'Deleted user 28', NULL, NULL, NULL, NULL, '2025-06-13 01:35:12');
INSERT INTO `audit_logs` VALUES ('148', '5', 'user_approve', '', NULL, 'Approve user ID 26', NULL, NULL, NULL, NULL, '2025-06-18 07:54:13');
INSERT INTO `audit_logs` VALUES ('149', '5', 'delete_user', '', NULL, 'Deleted user 26', NULL, NULL, NULL, NULL, '2025-06-18 08:08:21');
INSERT INTO `audit_logs` VALUES ('150', '5', 'user_approve', '', NULL, 'Approve user ID 30', NULL, NULL, NULL, NULL, '2025-06-18 08:12:10');
INSERT INTO `audit_logs` VALUES ('151', '5', 'delete_user', '', NULL, 'Deleted user 30', NULL, NULL, NULL, NULL, '2025-06-18 22:54:31');
INSERT INTO `audit_logs` VALUES ('152', '5', 'delete_pre_approved_id', '', NULL, 'Deleted pre-approved ID 22-08364 (student)', NULL, NULL, NULL, NULL, '2025-08-14 02:07:46');
INSERT INTO `audit_logs` VALUES ('154', NULL, 'update', '', NULL, 'session_timeout_student changed from \'2\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-16 03:11:50');
INSERT INTO `audit_logs` VALUES ('155', NULL, 'test-invalid', '', NULL, NULL, NULL, NULL, NULL, NULL, '2025-08-16 09:02:32');
INSERT INTO `audit_logs` VALUES ('156', NULL, 'test-valid', '', NULL, NULL, NULL, NULL, NULL, NULL, '2025-08-16 09:03:00');
INSERT INTO `audit_logs` VALUES ('158', NULL, 'update', '', NULL, 'session_timeout_student changed from \'5\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-17 10:12:06');
INSERT INTO `audit_logs` VALUES ('159', NULL, 'update', '', NULL, 'session_timeout_student changed from \'20\' to \'10\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-18 09:59:47');
INSERT INTO `audit_logs` VALUES ('160', NULL, 'update', '', NULL, 'session_timeout_student changed from \'10\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-18 09:59:55');
INSERT INTO `audit_logs` VALUES ('161', NULL, 'update', '', NULL, 'session_timeout_student changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-18 10:03:48');
INSERT INTO `audit_logs` VALUES ('162', NULL, 'update', '', NULL, 'session_timeout_student changed from \'20\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-20 22:22:01');
INSERT INTO `audit_logs` VALUES ('163', NULL, 'update', '', NULL, 'session_timeout_student changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-21 03:07:12');
INSERT INTO `audit_logs` VALUES ('164', NULL, 'update', '', NULL, 'session_timeout_student changed from \'20\' to \'60\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 01:35:17');
INSERT INTO `audit_logs` VALUES ('165', NULL, 'update', '', NULL, 'session_timeout_student changed from \'60\' to \'720\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-22 08:30:53');
INSERT INTO `audit_logs` VALUES ('166', '5', 'create_user', '', NULL, 'Created user F-12-12122 (faculty)', NULL, NULL, NULL, NULL, '2025-10-05 07:59:14');
INSERT INTO `audit_logs` VALUES ('167', NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'20\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-10-05 17:53:52');
INSERT INTO `audit_logs` VALUES ('168', NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-10-05 18:12:28');
INSERT INTO `audit_logs` VALUES ('169', NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'20\' to \'2\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-15 22:25:23');
INSERT INTO `audit_logs` VALUES ('170', NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'2\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-15 22:25:42');
INSERT INTO `audit_logs` VALUES ('171', NULL, 'update', '', NULL, 'session_timeout_student changed from \'720\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-15 22:48:32');
INSERT INTO `audit_logs` VALUES ('172', NULL, 'update', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-16 10:20:53');
INSERT INTO `audit_logs` VALUES ('173', NULL, 'update', '', NULL, 'session_timeout_student changed from \'1\' to \'722\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-18 08:05:08');
INSERT INTO `audit_logs` VALUES ('174', '5', 'user_approve', '', NULL, 'Approve user ID 37', NULL, NULL, NULL, NULL, '2025-11-05 20:05:40');
INSERT INTO `audit_logs` VALUES ('175', '5', 'user_approve', '', NULL, 'Approve user ID 37', NULL, NULL, NULL, NULL, '2025-11-05 20:05:45');
INSERT INTO `audit_logs` VALUES ('176', '5', 'user_approve', '', NULL, 'Approve user ID 40', NULL, NULL, NULL, NULL, '2025-11-05 20:12:12');
INSERT INTO `audit_logs` VALUES ('177', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'20\' to \'726\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 14:06:40');
INSERT INTO `audit_logs` VALUES ('178', '5', 'user_approve', '', NULL, 'Approve user ID 29', NULL, NULL, NULL, NULL, '2025-11-11 08:00:21');
INSERT INTO `audit_logs` VALUES ('179', '5', 'delete_user', '', NULL, 'Deleted user 40', NULL, NULL, NULL, NULL, '2025-11-13 11:37:46');
INSERT INTO `audit_logs` VALUES ('180', '5', 'assign_section', '', NULL, 'Assigned student ID 29 to section 7 (Section 4A)', NULL, NULL, NULL, NULL, '2025-11-16 00:25:14');
INSERT INTO `audit_logs` VALUES ('181', '5', 'assign_section', '', NULL, 'Assigned faculty ID 38 to section 7 (Section 4A)', NULL, NULL, NULL, NULL, '2025-11-16 00:25:41');
INSERT INTO `audit_logs` VALUES ('182', '5', 'assign_section', '', NULL, 'Assigned student ID 36 to section 4 (4C)', NULL, NULL, NULL, NULL, '2025-11-16 09:33:00');
INSERT INTO `audit_logs` VALUES ('183', '5', 'assign_section', '', NULL, 'Assigned student ID 36 to section 4 (4C)', NULL, NULL, NULL, NULL, '2025-11-16 09:40:13');
INSERT INTO `audit_logs` VALUES ('186', '5', 'user_disable', '', NULL, 'Disable user ID 4', NULL, NULL, NULL, NULL, '2025-11-16 12:45:27');
INSERT INTO `audit_logs` VALUES ('187', '5', 'user_enable', '', NULL, 'Enable user ID 4', NULL, NULL, NULL, NULL, '2025-11-16 12:45:31');
INSERT INTO `audit_logs` VALUES ('194', '5', 'assign_section', '', NULL, 'Assigned student ID 36 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-11-16 22:33:41');
INSERT INTO `audit_logs` VALUES ('195', '5', 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'20\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 08:38:22');
INSERT INTO `audit_logs` VALUES ('196', '5', 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'1\' to \'20\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 08:46:07');
INSERT INTO `audit_logs` VALUES ('197', '5', 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'20\' to \'720\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 09:16:46');
INSERT INTO `audit_logs` VALUES ('198', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:45:53');
INSERT INTO `audit_logs` VALUES ('199', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:46:05');
INSERT INTO `audit_logs` VALUES ('200', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:47:05');
INSERT INTO `audit_logs` VALUES ('201', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:47:16');
INSERT INTO `audit_logs` VALUES ('202', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:48:12');
INSERT INTO `audit_logs` VALUES ('203', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:48:12');
INSERT INTO `audit_logs` VALUES ('204', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:48:12');
INSERT INTO `audit_logs` VALUES ('205', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:48:13');
INSERT INTO `audit_logs` VALUES ('206', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:48:13');
INSERT INTO `audit_logs` VALUES ('207', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:48:13');
INSERT INTO `audit_logs` VALUES ('208', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:49:01');
INSERT INTO `audit_logs` VALUES ('209', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:49:01');
INSERT INTO `audit_logs` VALUES ('210', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:49:01');
INSERT INTO `audit_logs` VALUES ('211', '5', 'user_approve', '', NULL, 'Approve user ID 41', NULL, NULL, NULL, NULL, '2025-11-26 16:49:01');
INSERT INTO `audit_logs` VALUES ('212', '5', 'assign_section', '', NULL, 'Assigned faculty ID 39 to section 10 (3A)', NULL, NULL, NULL, NULL, '2025-11-26 18:09:26');
INSERT INTO `audit_logs` VALUES ('213', '5', 'assign_section', '', NULL, 'Assigned student ID 37 to section 10 (3A)', NULL, NULL, NULL, NULL, '2025-11-26 18:09:55');
INSERT INTO `audit_logs` VALUES ('214', '5', 'user_approve', '', NULL, 'Approve user ID 44', NULL, NULL, NULL, NULL, '2025-11-26 18:22:32');
INSERT INTO `audit_logs` VALUES ('215', '5', 'assign_section', '', NULL, 'Assigned student ID 45 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-11-26 18:30:57');
INSERT INTO `audit_logs` VALUES ('216', '5', 'assign_section', '', NULL, 'Assigned faculty ID 38 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-11-26 18:31:49');
INSERT INTO `audit_logs` VALUES ('217', NULL, 'add_admin', '', NULL, 'Added admin \'earl\' (ID 10)', 'admin', '10', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 12:24:05');
INSERT INTO `audit_logs` VALUES ('218', NULL, 'add_admin', '', NULL, 'Added admin \'kra\' (ID 11)', 'admin', '11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 12:25:31');
INSERT INTO `audit_logs` VALUES ('219', '5', 'approve_user', 'user', '43', 'Approved user \'22-07704\' (earl.banayo@gmail.com)', NULL, NULL, NULL, NULL, '2025-11-27 17:31:57');
INSERT INTO `audit_logs` VALUES ('220', '5', 'approve_user', 'user', '55', 'Approved user \'22-09090\' (earljohn.banayo@gmail.com)', NULL, NULL, NULL, NULL, '2025-11-27 17:32:10');
INSERT INTO `audit_logs` VALUES ('221', '5', 'add_user', '', NULL, 'Added faculty \'earlj\'', 'user', '56', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-27 18:43:12');
INSERT INTO `audit_logs` VALUES ('222', '5', 'add_user', '', NULL, 'Added faculty \'hhhhhhhhhhhhhhh\'', 'user', '57', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:31:59');
INSERT INTO `audit_logs` VALUES ('223', '5', 'add_user', '', NULL, 'Added faculty \'dhsdas\'', 'user', '58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 23:46:00');
INSERT INTO `audit_logs` VALUES ('224', '5', 'update_system_settings', '', NULL, 'session_timeout_student changed from \'722\' to \'720\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-28 00:16:39');
INSERT INTO `audit_logs` VALUES ('225', '5', 'update_system_settings', '', NULL, 'smtp_host changed from \'\' to \'smtp.gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:19');
INSERT INTO `audit_logs` VALUES ('226', '5', 'update_system_settings', '', NULL, 'smtp_port changed from \'\' to \'587\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:20');
INSERT INTO `audit_logs` VALUES ('227', '5', 'update_system_settings', '', NULL, 'smtp_secure changed from \'\' to \'tls\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:20');
INSERT INTO `audit_logs` VALUES ('228', '5', 'update_system_settings', '', NULL, 'smtp_username changed from \'\' to \'cnahstestbank@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:20');
INSERT INTO `audit_logs` VALUES ('229', '5', 'update_system_settings', '', NULL, 'smtp_password changed from \'\' to \'ovuzhhrkztjxvuf\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:20');
INSERT INTO `audit_logs` VALUES ('230', '5', 'update_system_settings', '', NULL, 'smtp_auth changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-30 23:30:20');
INSERT INTO `audit_logs` VALUES ('231', '5', 'update_system_settings', '', NULL, 'smtp_host changed from \'\' to \'smtp.gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:08:54');
INSERT INTO `audit_logs` VALUES ('232', '5', 'update_system_settings', '', NULL, 'smtp_port changed from \'\' to \'587\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:08:54');
INSERT INTO `audit_logs` VALUES ('233', '5', 'update_system_settings', '', NULL, 'smtp_secure changed from \'\' to \'tls\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:08:54');
INSERT INTO `audit_logs` VALUES ('234', '5', 'update_system_settings', '', NULL, 'smtp_username changed from \'\' to \'mechtitan23@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:08:54');
INSERT INTO `audit_logs` VALUES ('235', '5', 'update_system_settings', '', NULL, 'smtp_password changed from \'\' to \'kjrnuzwkudywbpdh\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:08:54');
INSERT INTO `audit_logs` VALUES ('236', '5', 'update_system_settings', '', NULL, 'smtp_auth changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:08:54');
INSERT INTO `audit_logs` VALUES ('237', '5', 'update_system_settings', '', NULL, 'smtp_username changed from \'mechtitan23@gmail.com\' to \'cnahstestbank@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:23:21');
INSERT INTO `audit_logs` VALUES ('238', '5', 'update_system_settings', '', NULL, 'smtp_password changed from \'kjrnuzwkudywbpdh\' to \'znreegfpoxcczhgv\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 01:23:21');
INSERT INTO `audit_logs` VALUES ('239', '5', 'update_system_settings', '', NULL, 'site_name changed from \'\' to \'Campus Portal\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 02:47:17');
INSERT INTO `audit_logs` VALUES ('240', '5', 'update_system_settings', '', NULL, 'organization_name changed from \'\' to \'Your Institute\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 02:47:17');
INSERT INTO `audit_logs` VALUES ('241', '5', 'update_system_settings', '', NULL, 'contact_email changed from \'\' to \'admin@example.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 02:47:17');
INSERT INTO `audit_logs` VALUES ('242', '5', 'update_system_settings', '', NULL, 'timezone changed from \'\' to \'Asia/Manila\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 02:47:18');
INSERT INTO `audit_logs` VALUES ('243', '5', 'update_system_settings', '', NULL, 'site_name changed from \'Campus Portal\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 02:47:49');
INSERT INTO `audit_logs` VALUES ('244', '5', 'update_system_settings', '', NULL, 'site_name changed from \'CNAHS TestBank\' to \'CNAHS Test Bank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-01 02:49:40');
INSERT INTO `audit_logs` VALUES ('245', '5', 'update_system_settings', '', NULL, 'site_name changed from \'CNAHS Test Bank\' to \'CNAHS TestBank\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 14:24:55');
INSERT INTO `audit_logs` VALUES ('246', '5', 'update_system_settings', '', NULL, 'session_timeout_minutes changed from \'\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:40:54');
INSERT INTO `audit_logs` VALUES ('247', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:40:54');
INSERT INTO `audit_logs` VALUES ('248', '5', 'update_system_settings', '', NULL, 'session_timeout_faculty changed from \'\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:40:54');
INSERT INTO `audit_logs` VALUES ('249', '5', 'update_system_settings', '', NULL, 'session_timeout_student changed from \'\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:40:54');
INSERT INTO `audit_logs` VALUES ('250', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:48:26');
INSERT INTO `audit_logs` VALUES ('251', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:54:25');
INSERT INTO `audit_logs` VALUES ('252', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:56:18');
INSERT INTO `audit_logs` VALUES ('253', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:57:03');
INSERT INTO `audit_logs` VALUES ('254', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 15:58:12');
INSERT INTO `audit_logs` VALUES ('255', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:02:29');
INSERT INTO `audit_logs` VALUES ('256', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:07:03');
INSERT INTO `audit_logs` VALUES ('257', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:07:39');
INSERT INTO `audit_logs` VALUES ('258', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:09:09');
INSERT INTO `audit_logs` VALUES ('259', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:10:01');
INSERT INTO `audit_logs` VALUES ('260', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'40\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:10:58');
INSERT INTO `audit_logs` VALUES ('261', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'40\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:13:41');
INSERT INTO `audit_logs` VALUES ('262', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'40\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:13:53');
INSERT INTO `audit_logs` VALUES ('263', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'40\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:32:06');
INSERT INTO `audit_logs` VALUES ('264', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'40\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 16:32:13');
INSERT INTO `audit_logs` VALUES ('265', '5', 'update_system_settings', '', NULL, 'enable_auto_backup changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:33:15');
INSERT INTO `audit_logs` VALUES ('266', '5', 'update_system_settings', '', NULL, 'backup_frequency changed from \'\' to \'weekly\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:33:15');
INSERT INTO `audit_logs` VALUES ('267', '5', 'update_system_settings', '', NULL, 'backup_format changed from \'\' to \'sql\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:33:16');
INSERT INTO `audit_logs` VALUES ('268', '5', 'update_system_settings', '', NULL, 'annual_reset_enabled changed from \'\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:33:16');
INSERT INTO `audit_logs` VALUES ('269', '5', 'update_system_settings', '', NULL, 'annual_reset_date changed from \'\' to \'2025-01-01\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:33:16');
INSERT INTO `audit_logs` VALUES ('270', '5', 'update_system_settings', '', NULL, 'annual_reset_enabled changed from \'1\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:39:32');
INSERT INTO `audit_logs` VALUES ('271', '5', 'update_system_settings', '', NULL, 'backup_frequency changed from \'weekly\' to \'monthly\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:44:30');
INSERT INTO `audit_logs` VALUES ('272', '5', 'update_system_settings', '', NULL, 'backup_frequency changed from \'monthly\' to \'daily\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 19:57:14');
INSERT INTO `audit_logs` VALUES ('273', '5', 'update_system_settings', '', NULL, 'organization_name changed from \'Your Institute\' to \'Pamantasan ng Lungsod ng San Pablo\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 20:32:09');
INSERT INTO `audit_logs` VALUES ('274', '5', 'update_system_settings', '', NULL, 'contact_email changed from \'admin@example.com\' to \'cnahstestbank@gmail.com\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 20:32:09');
INSERT INTO `audit_logs` VALUES ('275', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'40\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 23:33:40');
INSERT INTO `audit_logs` VALUES ('276', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-04 23:46:26');
INSERT INTO `audit_logs` VALUES ('277', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-05 00:44:21');
INSERT INTO `audit_logs` VALUES ('278', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-05 01:34:35');
INSERT INTO `audit_logs` VALUES ('279', '5', 'assign_section', '', NULL, 'Assigned student ID 55 to section 7 (4A)', NULL, NULL, NULL, NULL, '2025-12-06 19:31:13');
INSERT INTO `audit_logs` VALUES ('280', '5', 'update_system_settings', '', NULL, 'session_timeout_admin changed from \'30\' to \'60\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-07 23:56:48');
INSERT INTO `audit_logs` VALUES ('281', '5', 'assign_section', '', NULL, 'Assigned faculty ID 58 to section 3 (4B)', NULL, NULL, NULL, NULL, '2025-12-08 00:59:11');
INSERT INTO `audit_logs` VALUES ('282', '5', 'import_verified_ids', '', NULL, 'Imported 5 verified IDs via CSV', NULL, NULL, NULL, NULL, '2025-12-09 00:34:10');
INSERT INTO `audit_logs` VALUES ('283', '5', 'approve_user', 'user', '71', 'Approved verified-list user \'23-99764\' (sasdd@gmail.com)', NULL, NULL, NULL, NULL, '2025-12-09 08:40:17');
INSERT INTO `audit_logs` VALUES ('284', '5', 'approve_user', 'user', '70', 'Approved verified-list user \'22-03974\' (passsds@gmail.com)', NULL, NULL, NULL, NULL, '2025-12-09 08:46:13');
INSERT INTO `audit_logs` VALUES ('285', '5', 'approve_user', 'user', '69', 'Approved verified-list user \'32-27263\' (losdas@gmail.com)', NULL, NULL, NULL, NULL, '2025-12-09 08:52:31');
INSERT INTO `audit_logs` VALUES ('286', '5', 'approve_user', 'user', '64', 'Approved user \'22-21343\' (mech0titan23@gmail.com) and added to Verified ID list', NULL, NULL, NULL, NULL, '2025-12-09 09:25:27');
INSERT INTO `audit_logs` VALUES ('287', NULL, 'test_action', 'test_model', '123', 'test details', 'test_model', '123', NULL, NULL, '2025-12-25 17:31:40');
INSERT INTO `audit_logs` VALUES ('288', NULL, 'update_system_settings', 'system_settings', NULL, 'Test update', 'system_settings', NULL, NULL, NULL, '2025-12-25 17:42:39');
INSERT INTO `audit_logs` VALUES ('289', NULL, 'update_system_settings', 'system_settings', NULL, 'Test update', 'system_settings', NULL, NULL, NULL, '2025-12-25 17:46:38');
INSERT INTO `audit_logs` VALUES ('290', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'45\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-25 18:01:51');
INSERT INTO `audit_logs` VALUES ('291', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'1\' to \'45\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-25 18:58:30');
INSERT INTO `audit_logs` VALUES ('292', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'45\' to \'5\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-25 19:12:07');
INSERT INTO `audit_logs` VALUES ('293', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'5\' to \'45\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-26 16:54:45');
INSERT INTO `audit_logs` VALUES ('294', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'45\' to \'5\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-09 23:09:52');
INSERT INTO `audit_logs` VALUES ('295', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'5\' to \'10\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-12 22:15:21');
INSERT INTO `audit_logs` VALUES ('296', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'10\' to \'60\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-13 18:50:56');
INSERT INTO `audit_logs` VALUES ('297', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'60\' to \'5\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-16 08:59:32');
INSERT INTO `audit_logs` VALUES ('298', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'5\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-16 09:55:48');
INSERT INTO `audit_logs` VALUES ('299', '5', 'approve_user', 'user', '83', 'Approved verified-list user \'22-36871\' (kennethbantugan02@gmail.com)', NULL, NULL, NULL, NULL, '2026-01-21 13:52:10');
INSERT INTO `audit_logs` VALUES ('300', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'45\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-21 14:12:10');
INSERT INTO `audit_logs` VALUES ('301', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_admin changed from \'45\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-21 14:12:11');
INSERT INTO `audit_logs` VALUES ('302', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_student changed from \'45\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-21 14:12:11');
INSERT INTO `audit_logs` VALUES ('303', '5', 'delete_user', 'user', '81', 'Deleted user ID 81', 'user', '81', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-06 09:54:01');
INSERT INTO `audit_logs` VALUES ('304', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_admin changed from \'30\' to \'60\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 07:37:58');
INSERT INTO `audit_logs` VALUES ('305', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_admin changed from \'60\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 07:50:01');
INSERT INTO `audit_logs` VALUES ('306', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_admin changed from \'30\' to \'60\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 09:09:05');
INSERT INTO `audit_logs` VALUES ('307', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'30\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:36:50');
INSERT INTO `audit_logs` VALUES ('308', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'0\' to \'10\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:40:53');
INSERT INTO `audit_logs` VALUES ('309', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_admin changed from \'60\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:40:53');
INSERT INTO `audit_logs` VALUES ('310', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_faculty changed from \'30\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:40:53');
INSERT INTO `audit_logs` VALUES ('311', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_student changed from \'30\' to \'0\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:40:53');
INSERT INTO `audit_logs` VALUES ('312', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'10\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:43:05');
INSERT INTO `audit_logs` VALUES ('313', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'30\' to \'31\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 10:57:39');
INSERT INTO `audit_logs` VALUES ('314', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'31\' to \'32\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:04:17');
INSERT INTO `audit_logs` VALUES ('315', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'32\' to \'33\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:07:32');
INSERT INTO `audit_logs` VALUES ('316', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'33\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:19:22');
INSERT INTO `audit_logs` VALUES ('317', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'30\' to \'31\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:19:38');
INSERT INTO `audit_logs` VALUES ('318', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'31\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:21:06');
INSERT INTO `audit_logs` VALUES ('319', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'30\' to \'1\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:21:21');
INSERT INTO `audit_logs` VALUES ('320', '5', 'update_system_settings', 'system_settings', NULL, 'session_timeout_minutes changed from \'1\' to \'30\'', 'system_settings', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.107.1 Chrome/142.0.7444.235 Electron/39.2.7 Safari/537.36', '2026-02-08 11:21:28');


-- Table structure for table `backup_history`
DROP TABLE IF EXISTS `backup_history`;
CREATE TABLE `backup_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `backup_history`


-- Table structure for table `cache`
DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `cache`


-- Table structure for table `cache_locks`
DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `cache_locks`


-- Table structure for table `computed_course_grades`
DROP TABLE IF EXISTS `computed_course_grades`;
CREATE TABLE `computed_course_grades` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `faculty_id` bigint(20) unsigned NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_course` (`student_id`,`faculty_id`,`course`),
  KEY `idx_student` (`student_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course`),
  KEY `idx_final_grade` (`final_grade`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_grade_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_grade_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `computed_course_grades`


-- Table structure for table `course_exam_weights`
DROP TABLE IF EXISTS `course_exam_weights`;
CREATE TABLE `course_exam_weights` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `course` varchar(100) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Percentage weight (0-100)',
  `category` enum('quiz','midterm','final','project','assignment') DEFAULT 'quiz',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_exam_weight` (`faculty_id`,`course`,`exam_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_category` (`category`),
  CONSTRAINT `fk_weight_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_weight_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `course_exam_weights`


-- Table structure for table `courses`
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `credits` int(11) NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_code` (`course_code`),
  KEY `fk_courses_created_by` (`created_by`),
  KEY `idx_courses_name` (`course_name`),
  KEY `idx_courses_code` (`course_code`),
  CONSTRAINT `fk_courses_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `courses`
INSERT INTO `courses` VALUES ('29', 'SCI101', 'Science', 'General Science', '0', NULL, '2025-12-08 20:05:36', '2025-12-08 20:05:36');
INSERT INTO `courses` VALUES ('30', 'MATH101', 'Mathematics', 'Basic Mathematics', '0', NULL, '2025-12-08 20:05:36', '2025-12-08 20:05:36');
INSERT INTO `courses` VALUES ('31', 'ENG101', 'English', 'Communication Skills', '0', NULL, '2025-12-08 20:05:36', '2025-12-08 20:05:36');
INSERT INTO `courses` VALUES ('32', 'PROG101', 'Programming 1', 'Introduction to Programming', '0', NULL, '2025-12-08 20:05:36', '2025-12-08 20:05:36');
INSERT INTO `courses` VALUES ('33', 'IAS', 'Information Assurance and Security', NULL, '0', '5', '2025-12-08 20:18:51', '2025-12-08 20:18:51');

-- WARNING: Failed to dump table `enrollment_requests`. Error: SQLSTATE[42S02]: Base table or view not found: 1932 Table 'exam_system.enrollment_requests' doesn't exist in engine


-- Table structure for table `enrollments`
DROP TABLE IF EXISTS `enrollments`;
CREATE TABLE `enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `status` enum('active','completed','dropped') DEFAULT 'active',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_student_course` (`student_id`,`course_id`),
  KEY `idx_enroll_course_id` (`course_id`),
  CONSTRAINT `fk_enrollments_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `enrollments`


-- Table structure for table `exam_access_logs`
DROP TABLE IF EXISTS `exam_access_logs`;
CREATE TABLE `exam_access_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `exam_id` int(11) NOT NULL,
  `action` enum('view','start','submit','early_access','locked') NOT NULL,
  `status` enum('success','denied','error') NOT NULL,
  `reason` varchar(255) DEFAULT NULL COMMENT 'Denial/error reason',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_action` (`action`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_log_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_log_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_access_logs`


-- Table structure for table `exam_adaptive_flows`
DROP TABLE IF EXISTS `exam_adaptive_flows`;
CREATE TABLE `exam_adaptive_flows` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `base_exam_id` varchar(64) DEFAULT NULL,
  `name` varchar(128) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_adaptive_flows`
INSERT INTO `exam_adaptive_flows` VALUES ('1', 'sci101', 'Science 101 Adaptive', '2025-08-30 11:28:03');
INSERT INTO `exam_adaptive_flows` VALUES ('2', '1', 'Science 101 Adaptive Path', '2025-08-30 12:44:05');


-- Table structure for table `exam_adaptive_levels`
DROP TABLE IF EXISTS `exam_adaptive_levels`;
CREATE TABLE `exam_adaptive_levels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `flow_id` int(11) NOT NULL,
  `level_index` int(11) NOT NULL,
  `exam_id` varchar(64) NOT NULL,
  `pass_threshold_percent` int(11) NOT NULL,
  `is_final` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_flow_level` (`flow_id`,`level_index`),
  KEY `idx_exam` (`exam_id`),
  CONSTRAINT `fk_levels_flow` FOREIGN KEY (`flow_id`) REFERENCES `exam_adaptive_flows` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_adaptive_levels`
INSERT INTO `exam_adaptive_levels` VALUES ('29', '1', '1', 'sci101_easy', '70', '0');
INSERT INTO `exam_adaptive_levels` VALUES ('30', '1', '2', 'sci101_medium', '50', '0');
INSERT INTO `exam_adaptive_levels` VALUES ('31', '1', '3', 'sci101_hard', '30', '0');
INSERT INTO `exam_adaptive_levels` VALUES ('32', '1', '4', 'sci101_final', '20', '1');
INSERT INTO `exam_adaptive_levels` VALUES ('33', '2', '1', '1', '70', '0');
INSERT INTO `exam_adaptive_levels` VALUES ('34', '2', '2', '2', '50', '0');
INSERT INTO `exam_adaptive_levels` VALUES ('35', '2', '3', '3', '30', '0');
INSERT INTO `exam_adaptive_levels` VALUES ('36', '2', '4', '4', '20', '1');


-- Table structure for table `exam_adaptive_stats`
DROP TABLE IF EXISTS `exam_adaptive_stats`;
CREATE TABLE `exam_adaptive_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `flow_id` int(11) NOT NULL,
  `level_index` int(11) NOT NULL,
  `attempts_count` int(11) NOT NULL DEFAULT 0,
  `passed_count` int(11) NOT NULL DEFAULT 0,
  `paused` tinyint(1) NOT NULL DEFAULT 0,
  `paused_reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_stats` (`flow_id`,`level_index`),
  UNIQUE KEY `uniq_flow_level` (`flow_id`,`level_index`),
  CONSTRAINT `fk_stats_flow` FOREIGN KEY (`flow_id`) REFERENCES `exam_adaptive_flows` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=766 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_adaptive_stats`
INSERT INTO `exam_adaptive_stats` VALUES ('1', '1', '1', '120', '94', '0', NULL, NULL, '2025-08-31 11:30:14');
INSERT INTO `exam_adaptive_stats` VALUES ('3', '1', '4', '82', '82', '1', 'Suspiciously high pass rate 100.00% vs threshold 20%', NULL, '2025-08-31 11:30:14');
INSERT INTO `exam_adaptive_stats` VALUES ('5', '2', '1', '0', '0', '0', NULL, NULL, '2025-08-31 11:12:27');
INSERT INTO `exam_adaptive_stats` VALUES ('13', '1', '3', '83', '82', '1', 'Suspiciously high pass rate 98.80% vs threshold 30%', NULL, '2025-08-31 11:30:14');
INSERT INTO `exam_adaptive_stats` VALUES ('163', '1', '2', '94', '83', '1', 'Suspiciously high pass rate 88.30% vs threshold 50%', NULL, '2025-08-31 11:30:14');
INSERT INTO `exam_adaptive_stats` VALUES ('765', '2', '3', '1', '0', '0', NULL, NULL, '2025-12-17 19:18:18');


-- Table structure for table `exam_answers`
DROP TABLE IF EXISTS `exam_answers`;
CREATE TABLE `exam_answers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` bigint(20) unsigned NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_text` text DEFAULT NULL,
  `selected_option` varchar(10) DEFAULT NULL COMMENT 'For MC: A, B, C, D',
  `is_correct` tinyint(1) DEFAULT NULL,
  `points_earned` decimal(5,2) DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT NULL,
  `time_spent` int(11) DEFAULT NULL COMMENT 'Time spent on question in seconds',
  PRIMARY KEY (`id`),
  KEY `idx_attempt` (`attempt_id`),
  KEY `idx_question` (`question_id`),
  CONSTRAINT `fk_answer_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_answers`
INSERT INTO `exam_answers` VALUES ('2', '7', '32', 'Hypertension', '120', '1', '1.00', '2026-01-29 18:10:11', '0');
INSERT INTO `exam_answers` VALUES ('3', '7', '33', '15:2', '123', '0', '0.00', '2026-01-29 18:10:13', '0');
INSERT INTO `exam_answers` VALUES ('4', '8', '32', 'Hypertension', '120', '1', '1.00', '2026-01-29 18:25:53', '0');


-- Table structure for table `exam_attempts`
DROP TABLE IF EXISTS `exam_attempts`;
CREATE TABLE `exam_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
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
  `adjusted_score` decimal(5,2) DEFAULT NULL COMMENT 'Score after penalties',
  PRIMARY KEY (`id`),
  KEY `idx_exam_student` (`exam_id`,`student_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_status` (`status`),
  KEY `idx_submitted` (`submitted_at`),
  KEY `idx_score` (`score`),
  CONSTRAINT `fk_attempt_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempt_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_attempts`
INSERT INTO `exam_attempts` VALUES ('1', '3', '36', '1', '2025-12-17 19:18:09', NULL, NULL, NULL, NULL, NULL, 'in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '0', '2025-12-17 19:18:09', '2025-12-17 19:18:09', '0.00', NULL);
INSERT INTO `exam_attempts` VALUES ('2', '13', '36', '1', '2026-01-06 16:00:17', NULL, NULL, NULL, NULL, NULL, 'in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '0', '2026-01-06 16:00:17', '2026-01-06 16:00:17', '0.00', NULL);
INSERT INTO `exam_attempts` VALUES ('3', '21', '36', '1', '2026-01-21 14:31:09', NULL, NULL, NULL, NULL, NULL, 'in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '0', '2026-01-21 14:31:09', '2026-01-21 14:31:09', '0.00', NULL);
INSERT INTO `exam_attempts` VALUES ('4', '23', '36', '1', '2026-01-22 00:58:18', NULL, NULL, NULL, NULL, NULL, 'in_progress', NULL, NULL, '0', '2026-01-22 00:58:18', '2026-01-22 00:58:18', '0.00', NULL);
INSERT INTO `exam_attempts` VALUES ('7', '27', '36', '1', '2026-01-29 18:10:06', NULL, NULL, NULL, NULL, NULL, 'in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '0', '2026-01-29 18:10:06', '2026-01-29 18:10:06', '0.00', NULL);
INSERT INTO `exam_attempts` VALUES ('8', '28', '36', '1', '2026-01-29 18:25:41', NULL, NULL, NULL, NULL, NULL, 'in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '0', '2026-01-29 18:25:41', '2026-01-29 18:25:41', '0.00', NULL);


-- Table structure for table `exam_attendance`
DROP TABLE IF EXISTS `exam_attendance`;
CREATE TABLE `exam_attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `exam_id` int(11) NOT NULL,
  `course` varchar(100) NOT NULL,
  `faculty_id` bigint(20) unsigned DEFAULT NULL COMMENT 'From exam creator',
  `attempt_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Links to exam_attempts',
  `status` enum('present','absent','late','excused') NOT NULL DEFAULT 'present',
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `remarks` varchar(255) DEFAULT NULL,
  `was_late` tinyint(1) DEFAULT 0 COMMENT 'Started after scheduled time',
  `minutes_late` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance` (`student_id`,`exam_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_course` (`course`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_attempt` (`attempt_id`),
  KEY `idx_marked` (`marked_at`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_att_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_attendance`
INSERT INTO `exam_attendance` VALUES ('2', '36', '73', 'Science', '38', '1', 'late', '2025-12-09 20:20:56', NULL, '1', '20', '2025-12-09 20:20:56', '2025-12-09 20:20:56');
INSERT INTO `exam_attendance` VALUES ('3', '36', '74', 'Science', '38', '2', 'late', '2025-12-09 20:27:49', NULL, '1', '27', '2025-12-09 20:27:49', '2025-12-09 20:27:49');
INSERT INTO `exam_attendance` VALUES ('4', '36', '75', 'Science', '38', '3', 'late', '2025-12-09 20:49:39', NULL, '1', '7', '2025-12-09 20:49:39', '2025-12-09 20:49:39');
INSERT INTO `exam_attendance` VALUES ('5', '36', '78', 'Science', '38', '4', 'late', '2025-12-10 15:28:49', NULL, '1', '28', '2025-12-10 15:28:49', '2025-12-10 15:28:49');
INSERT INTO `exam_attendance` VALUES ('6', '36', '86', 'Science', '38', '5', 'late', '2025-12-12 10:58:13', NULL, '1', '2098', '2025-12-12 10:58:13', '2025-12-12 10:58:13');
INSERT INTO `exam_attendance` VALUES ('7', '36', '3', '', '38', '1', 'late', '2025-12-17 19:18:09', NULL, '1', '3', '2025-12-17 19:18:09', '2025-12-17 19:18:09');
INSERT INTO `exam_attendance` VALUES ('8', '36', '13', 'Information Assurance and Security', '38', '2', 'late', '2026-01-06 16:00:17', NULL, '1', '0', '2026-01-06 16:00:17', '2026-01-06 16:00:17');
INSERT INTO `exam_attendance` VALUES ('9', '36', '21', 'Information Assurance and Security', '38', '3', 'late', '2026-01-21 14:31:09', NULL, '1', '1', '2026-01-21 14:31:09', '2026-01-21 14:31:09');
INSERT INTO `exam_attendance` VALUES ('10', '36', '23', 'Testing', '38', '4', 'late', '2026-01-22 00:58:18', NULL, '1', '13', '2026-01-22 00:58:18', '2026-01-22 00:58:18');
INSERT INTO `exam_attendance` VALUES ('12', '36', '27', 'Information Assurance and Security', '38', '7', 'late', '2026-01-29 18:10:06', NULL, '1', '0', '2026-01-29 18:10:06', '2026-01-29 18:10:06');
INSERT INTO `exam_attendance` VALUES ('13', '36', '28', 'Information Assurance and Security', '38', '8', 'late', '2026-01-29 18:25:41', NULL, '1', '10', '2026-01-29 18:25:41', '2026-01-29 18:25:41');


-- Table structure for table `exam_cheating_incidents`
DROP TABLE IF EXISTS `exam_cheating_incidents`;
CREATE TABLE `exam_cheating_incidents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `incident_type` enum('tab_switch','unusual_pattern','high_accuracy','other') NOT NULL,
  `description` text DEFAULT NULL,
  `evidence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence`)),
  `resolved` tinyint(1) DEFAULT 0,
  `resolved_by` bigint(20) unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_incident_session` (`session_id`),
  KEY `fk_incident_resolved_by` (`resolved_by`),
  CONSTRAINT `fk_incident_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_incident_session` FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_cheating_incidents`


-- Table structure for table `exam_completed_hidden`
DROP TABLE IF EXISTS `exam_completed_hidden`;
CREATE TABLE `exam_completed_hidden` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned DEFAULT NULL,
  `session_id` varchar(64) DEFAULT NULL,
  `hidden_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_exam_session` (`user_id`,`exam_id`,`session_id`),
  KEY `idx_user_session` (`user_id`,`session_id`),
  KEY `idx_user_exam` (`user_id`,`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_completed_hidden`


-- Table structure for table `exam_custom_question_options`
DROP TABLE IF EXISTS `exam_custom_question_options`;
CREATE TABLE `exam_custom_question_options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `custom_question_id` int(11) NOT NULL,
  `option_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_custom_question_id` (`custom_question_id`),
  CONSTRAINT `fk_custom_option_question` FOREIGN KEY (`custom_question_id`) REFERENCES `exam_custom_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=217 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_custom_question_options`
INSERT INTO `exam_custom_question_options` VALUES ('47', '24', '1', '1', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_question_options` VALUES ('48', '24', '2', '0', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_question_options` VALUES ('49', '25', '4', '1', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_question_options` VALUES ('50', '25', '2', '0', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_question_options` VALUES ('51', '26', '5', '1', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_question_options` VALUES ('52', '26', '1', '0', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_question_options` VALUES ('53', '27', '1', '1', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_question_options` VALUES ('54', '27', '2', '0', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_question_options` VALUES ('55', '28', '6', '1', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_question_options` VALUES ('56', '28', '2', '0', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_question_options` VALUES ('57', '29', '10', '1', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_question_options` VALUES ('58', '29', '5', '0', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_question_options` VALUES ('61', '31', '4', '1', '2025-11-26 13:21:40');
INSERT INTO `exam_custom_question_options` VALUES ('62', '31', '2', '0', '2025-11-26 13:21:40');
INSERT INTO `exam_custom_question_options` VALUES ('63', '32', '5', '1', '2025-11-26 13:21:40');
INSERT INTO `exam_custom_question_options` VALUES ('64', '32', '2', '0', '2025-11-26 13:21:40');
INSERT INTO `exam_custom_question_options` VALUES ('65', '33', '2', '0', '2025-11-26 13:41:28');
INSERT INTO `exam_custom_question_options` VALUES ('66', '33', '1', '1', '2025-11-26 13:41:28');
INSERT INTO `exam_custom_question_options` VALUES ('67', '34', 'asdsadaas', '1', '2025-11-26 13:46:34');
INSERT INTO `exam_custom_question_options` VALUES ('68', '34', 'asdasdas', '0', '2025-11-26 13:46:34');
INSERT INTO `exam_custom_question_options` VALUES ('69', '35', '1', '1', '2025-11-26 15:28:02');
INSERT INTO `exam_custom_question_options` VALUES ('70', '35', '2', '0', '2025-11-26 15:28:02');
INSERT INTO `exam_custom_question_options` VALUES ('71', '36', '2', '0', '2025-11-26 15:29:56');
INSERT INTO `exam_custom_question_options` VALUES ('72', '36', '1', '1', '2025-11-26 15:29:56');
INSERT INTO `exam_custom_question_options` VALUES ('73', '37', '4', '1', '2025-11-26 15:48:32');
INSERT INTO `exam_custom_question_options` VALUES ('74', '37', '2', '0', '2025-11-26 15:48:32');
INSERT INTO `exam_custom_question_options` VALUES ('75', '38', '1', '1', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_question_options` VALUES ('76', '38', '2', '0', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_question_options` VALUES ('77', '38', '3', '0', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_question_options` VALUES ('78', '39', '5', '0', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_question_options` VALUES ('79', '39', '4', '1', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_question_options` VALUES ('80', '39', '3', '0', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_question_options` VALUES ('81', '40', '1', '1', '2025-11-27 07:13:40');
INSERT INTO `exam_custom_question_options` VALUES ('82', '40', '2', '0', '2025-11-27 07:13:40');
INSERT INTO `exam_custom_question_options` VALUES ('83', '41', '2', '1', '2025-11-27 14:44:15');
INSERT INTO `exam_custom_question_options` VALUES ('84', '41', '3', '0', '2025-11-27 14:44:15');
INSERT INTO `exam_custom_question_options` VALUES ('85', '42', '4', '1', '2025-11-27 14:44:15');
INSERT INTO `exam_custom_question_options` VALUES ('86', '42', '6', '0', '2025-11-27 14:44:15');
INSERT INTO `exam_custom_question_options` VALUES ('87', '43', '2', '1', '2025-11-27 16:12:30');
INSERT INTO `exam_custom_question_options` VALUES ('88', '43', '3', '0', '2025-11-27 16:12:30');
INSERT INTO `exam_custom_question_options` VALUES ('89', '44', '6', '1', '2025-11-27 16:12:30');
INSERT INTO `exam_custom_question_options` VALUES ('90', '44', '2', '0', '2025-11-27 16:12:30');
INSERT INTO `exam_custom_question_options` VALUES ('91', '45', '4', '1', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_question_options` VALUES ('92', '45', '2', '0', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_question_options` VALUES ('93', '46', '10', '1', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_question_options` VALUES ('94', '46', '20', '0', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_question_options` VALUES ('95', '47', '1', '1', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_question_options` VALUES ('96', '47', '2', '0', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_question_options` VALUES ('97', '48', 'sadsad', '1', '2025-11-27 21:18:50');
INSERT INTO `exam_custom_question_options` VALUES ('98', '48', 'asdasd', '0', '2025-11-27 21:18:50');
INSERT INTO `exam_custom_question_options` VALUES ('99', '49', '1', '1', '2025-11-27 23:41:46');
INSERT INTO `exam_custom_question_options` VALUES ('100', '49', '2', '0', '2025-11-27 23:41:46');
INSERT INTO `exam_custom_question_options` VALUES ('101', '50', '4', '1', '2025-11-27 23:41:46');
INSERT INTO `exam_custom_question_options` VALUES ('102', '50', '2', '0', '2025-11-27 23:41:46');
INSERT INTO `exam_custom_question_options` VALUES ('103', '51', '2', '0', '2025-11-28 00:08:01');
INSERT INTO `exam_custom_question_options` VALUES ('104', '51', '1', '1', '2025-11-28 00:08:01');
INSERT INTO `exam_custom_question_options` VALUES ('105', '52', '4', '1', '2025-11-28 00:08:01');
INSERT INTO `exam_custom_question_options` VALUES ('106', '52', '3', '0', '2025-11-28 00:08:01');
INSERT INTO `exam_custom_question_options` VALUES ('107', '53', '4', '1', '2025-11-28 16:08:34');
INSERT INTO `exam_custom_question_options` VALUES ('108', '53', '2', '0', '2025-11-28 16:08:34');
INSERT INTO `exam_custom_question_options` VALUES ('109', '54', '6', '1', '2025-11-28 16:08:34');
INSERT INTO `exam_custom_question_options` VALUES ('110', '54', '2', '0', '2025-11-28 16:08:34');
INSERT INTO `exam_custom_question_options` VALUES ('111', '55', '2', '1', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_question_options` VALUES ('112', '55', '1', '0', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_question_options` VALUES ('113', '55', '2', '0', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_question_options` VALUES ('114', '56', '6', '0', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_question_options` VALUES ('115', '56', '5', '0', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_question_options` VALUES ('116', '56', '4', '1', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_question_options` VALUES ('117', '57', '2', '0', '2025-12-09 20:01:44');
INSERT INTO `exam_custom_question_options` VALUES ('118', '57', '4', '1', '2025-12-09 20:01:44');
INSERT INTO `exam_custom_question_options` VALUES ('119', '58', '4', '1', '2025-12-09 20:05:35');
INSERT INTO `exam_custom_question_options` VALUES ('120', '58', '2', '0', '2025-12-09 20:05:35');
INSERT INTO `exam_custom_question_options` VALUES ('121', '59', '4', '1', '2025-12-09 20:20:33');
INSERT INTO `exam_custom_question_options` VALUES ('122', '59', '2', '0', '2025-12-09 20:20:33');
INSERT INTO `exam_custom_question_options` VALUES ('123', '60', '4', '1', '2025-12-09 20:27:29');
INSERT INTO `exam_custom_question_options` VALUES ('124', '60', '3', '0', '2025-12-09 20:27:29');
INSERT INTO `exam_custom_question_options` VALUES ('125', '61', '4', '1', '2025-12-09 20:44:59');
INSERT INTO `exam_custom_question_options` VALUES ('126', '61', '2', '0', '2025-12-09 20:44:59');
INSERT INTO `exam_custom_question_options` VALUES ('127', '62', '1', '1', '2025-12-10 15:27:19');
INSERT INTO `exam_custom_question_options` VALUES ('128', '62', '2', '0', '2025-12-10 15:27:19');
INSERT INTO `exam_custom_question_options` VALUES ('129', '63', '2', '1', '2025-12-11 18:53:22');
INSERT INTO `exam_custom_question_options` VALUES ('130', '63', '3', '0', '2025-12-11 18:53:22');
INSERT INTO `exam_custom_question_options` VALUES ('131', '64', '2', '0', '2025-12-11 19:53:15');
INSERT INTO `exam_custom_question_options` VALUES ('132', '64', '1', '1', '2025-12-11 19:53:15');
INSERT INTO `exam_custom_question_options` VALUES ('133', '65', '2', '0', '2025-12-11 19:53:16');
INSERT INTO `exam_custom_question_options` VALUES ('134', '65', '1', '1', '2025-12-11 19:53:16');
INSERT INTO `exam_custom_question_options` VALUES ('135', '66', '2', '0', '2025-12-11 19:53:17');
INSERT INTO `exam_custom_question_options` VALUES ('136', '66', '1', '1', '2025-12-11 19:53:17');
INSERT INTO `exam_custom_question_options` VALUES ('137', '67', '1', '1', '2025-12-11 20:14:53');
INSERT INTO `exam_custom_question_options` VALUES ('138', '67', '2', '0', '2025-12-11 20:14:53');
INSERT INTO `exam_custom_question_options` VALUES ('139', '68', '1', '1', '2025-12-11 20:14:54');
INSERT INTO `exam_custom_question_options` VALUES ('140', '68', '2', '0', '2025-12-11 20:14:54');
INSERT INTO `exam_custom_question_options` VALUES ('141', '69', '3', '1', '2025-12-11 20:42:31');
INSERT INTO `exam_custom_question_options` VALUES ('142', '69', '2', '0', '2025-12-11 20:42:31');
INSERT INTO `exam_custom_question_options` VALUES ('143', '70', '1', '1', '2025-12-11 23:56:06');
INSERT INTO `exam_custom_question_options` VALUES ('144', '70', '2', '0', '2025-12-11 23:56:06');
INSERT INTO `exam_custom_question_options` VALUES ('145', '71', '4', '1', '2025-12-12 07:11:53');
INSERT INTO `exam_custom_question_options` VALUES ('146', '71', '2', '0', '2025-12-12 07:11:53');
INSERT INTO `exam_custom_question_options` VALUES ('147', '72', '1', '1', '2025-12-12 08:08:12');
INSERT INTO `exam_custom_question_options` VALUES ('148', '72', '2', '0', '2025-12-12 08:08:12');
INSERT INTO `exam_custom_question_options` VALUES ('149', '73', '2', '1', '2025-12-12 10:24:58');
INSERT INTO `exam_custom_question_options` VALUES ('150', '73', '3', '0', '2025-12-12 10:24:58');
INSERT INTO `exam_custom_question_options` VALUES ('151', '74', '2', '1', '2025-12-12 23:09:20');
INSERT INTO `exam_custom_question_options` VALUES ('152', '74', '3', '0', '2025-12-12 23:09:20');
INSERT INTO `exam_custom_question_options` VALUES ('153', '75', '2', '1', '2025-12-12 23:09:21');
INSERT INTO `exam_custom_question_options` VALUES ('154', '75', '3', '0', '2025-12-12 23:09:21');
INSERT INTO `exam_custom_question_options` VALUES ('155', '76', '2', '1', '2025-12-12 23:39:23');
INSERT INTO `exam_custom_question_options` VALUES ('156', '76', '3', '0', '2025-12-12 23:39:23');
INSERT INTO `exam_custom_question_options` VALUES ('157', '77', '2', '1', '2025-12-12 23:43:13');
INSERT INTO `exam_custom_question_options` VALUES ('158', '77', '3', '0', '2025-12-12 23:43:13');
INSERT INTO `exam_custom_question_options` VALUES ('159', '78', '1', '1', '2025-12-13 00:13:35');
INSERT INTO `exam_custom_question_options` VALUES ('160', '78', '2', '0', '2025-12-13 00:13:35');
INSERT INTO `exam_custom_question_options` VALUES ('161', '79', '2', '0', '2025-12-13 00:22:32');
INSERT INTO `exam_custom_question_options` VALUES ('162', '79', '1', '1', '2025-12-13 00:22:32');
INSERT INTO `exam_custom_question_options` VALUES ('163', '80', 'ghf', '1', '2025-12-13 02:33:41');
INSERT INTO `exam_custom_question_options` VALUES ('164', '80', 'jhg', '0', '2025-12-13 02:33:41');
INSERT INTO `exam_custom_question_options` VALUES ('173', '85', '1', '1', '2025-12-18 01:37:22');
INSERT INTO `exam_custom_question_options` VALUES ('174', '85', '2', '0', '2025-12-18 01:37:22');
INSERT INTO `exam_custom_question_options` VALUES ('175', '86', '2', '0', '2025-12-18 02:45:05');
INSERT INTO `exam_custom_question_options` VALUES ('176', '86', '1', '1', '2025-12-18 02:45:05');
INSERT INTO `exam_custom_question_options` VALUES ('177', '87', '2', '1', '2025-12-18 06:05:10');
INSERT INTO `exam_custom_question_options` VALUES ('178', '87', '1', '0', '2025-12-18 06:05:10');
INSERT INTO `exam_custom_question_options` VALUES ('201', '97', '1', '1', '2026-01-16 22:48:25');
INSERT INTO `exam_custom_question_options` VALUES ('202', '97', '2', '0', '2026-01-16 22:48:25');
INSERT INTO `exam_custom_question_options` VALUES ('203', '98', '1', '1', '2026-01-16 22:49:04');
INSERT INTO `exam_custom_question_options` VALUES ('204', '98', '2', '0', '2026-01-16 22:49:04');
INSERT INTO `exam_custom_question_options` VALUES ('205', '99', 'Hypotension', '0', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('206', '99', 'Hypertension', '1', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('207', '99', 'Tachycardia', '0', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('208', '99', 'Bradycardia', '0', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('209', '100', '15:2', '0', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('210', '100', '30:2', '1', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('211', '100', '5:1', '0', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('212', '100', '10:1', '0', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_question_options` VALUES ('213', '101', 'Option A', '1', '2026-01-22 00:37:42');
INSERT INTO `exam_custom_question_options` VALUES ('214', '101', 'Option B', '0', '2026-01-22 00:37:42');
INSERT INTO `exam_custom_question_options` VALUES ('215', '102', 'Option A', '1', '2026-01-22 00:45:31');
INSERT INTO `exam_custom_question_options` VALUES ('216', '102', 'Option B', '0', '2026-01-22 00:45:31');


-- Table structure for table `exam_custom_questions`
DROP TABLE IF EXISTS `exam_custom_questions`;
CREATE TABLE `exam_custom_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','short_answer','essay') NOT NULL DEFAULT 'multiple_choice',
  `difficulty` enum('easy','medium','hard','expert') NOT NULL DEFAULT 'easy',
  `explanation` text DEFAULT NULL,
  `points` decimal(5,2) NOT NULL DEFAULT 1.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_custom_exam` (`exam_id`),
  CONSTRAINT `fk_custom_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_custom_questions`
INSERT INTO `exam_custom_questions` VALUES ('24', '49', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 11:59:13', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_questions` VALUES ('25', '49', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 11:59:13', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_questions` VALUES ('26', '49', '1 x 5', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 11:59:13', '2025-11-26 11:59:13');
INSERT INTO `exam_custom_questions` VALUES ('27', '51', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 12:41:52', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_questions` VALUES ('28', '51', '3 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 12:41:52', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_questions` VALUES ('29', '51', '2 x 5', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 12:41:52', '2025-11-26 12:41:52');
INSERT INTO `exam_custom_questions` VALUES ('31', '53', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 13:21:40', '2025-11-26 13:21:40');
INSERT INTO `exam_custom_questions` VALUES ('32', '53', '5 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 13:21:40', '2025-11-26 13:21:40');
INSERT INTO `exam_custom_questions` VALUES ('33', '54', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 13:41:28', '2025-11-26 13:41:28');
INSERT INTO `exam_custom_questions` VALUES ('34', '55', 'assadasd', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 13:46:34', '2025-11-26 13:46:34');
INSERT INTO `exam_custom_questions` VALUES ('35', '56', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 15:28:02', '2025-11-26 15:28:02');
INSERT INTO `exam_custom_questions` VALUES ('36', '57', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 15:29:56', '2025-11-26 15:29:56');
INSERT INTO `exam_custom_questions` VALUES ('37', '58', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 15:48:32', '2025-11-26 15:48:32');
INSERT INTO `exam_custom_questions` VALUES ('38', '59', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 18:34:08', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_questions` VALUES ('39', '59', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-26 18:34:08', '2025-11-26 18:34:08');
INSERT INTO `exam_custom_questions` VALUES ('40', '60', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 07:13:40', '2025-11-27 07:13:40');
INSERT INTO `exam_custom_questions` VALUES ('41', '63', '1+1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 14:44:15', '2025-11-27 14:44:15');
INSERT INTO `exam_custom_questions` VALUES ('42', '63', '2+2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 14:44:15', '2025-11-27 14:44:15');
INSERT INTO `exam_custom_questions` VALUES ('43', '64', '1 + 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 16:12:30', '2025-11-27 16:12:30');
INSERT INTO `exam_custom_questions` VALUES ('44', '64', '2 x 3', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 16:12:30', '2025-11-27 16:12:30');
INSERT INTO `exam_custom_questions` VALUES ('45', '65', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 21:15:54', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_questions` VALUES ('46', '65', '5 + 5', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 21:15:54', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_questions` VALUES ('47', '65', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 21:15:54', '2025-11-27 21:15:54');
INSERT INTO `exam_custom_questions` VALUES ('48', '66', 'sdasdas', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 21:18:50', '2025-11-27 21:18:50');
INSERT INTO `exam_custom_questions` VALUES ('49', '67', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 23:41:46', '2025-11-27 23:41:46');
INSERT INTO `exam_custom_questions` VALUES ('50', '67', '2 + 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-27 23:41:46', '2025-11-27 23:41:46');
INSERT INTO `exam_custom_questions` VALUES ('51', '68', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-28 00:08:01', '2025-11-28 00:08:01');
INSERT INTO `exam_custom_questions` VALUES ('52', '68', '2 + 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-28 00:08:01', '2025-11-28 00:08:01');
INSERT INTO `exam_custom_questions` VALUES ('53', '69', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-28 16:08:34', '2025-11-28 16:08:34');
INSERT INTO `exam_custom_questions` VALUES ('54', '69', '2 x 3', 'multiple_choice', 'easy', NULL, '1.00', '2025-11-28 16:08:34', '2025-11-28 16:08:34');
INSERT INTO `exam_custom_questions` VALUES ('55', '70', '1 + 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-01 14:15:33', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_questions` VALUES ('56', '70', '2 + 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-01 14:15:33', '2025-12-01 14:15:33');
INSERT INTO `exam_custom_questions` VALUES ('57', '71', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-09 20:01:44', '2025-12-09 20:01:44');
INSERT INTO `exam_custom_questions` VALUES ('58', '72', '2 + 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-09 20:05:35', '2025-12-09 20:05:35');
INSERT INTO `exam_custom_questions` VALUES ('59', '73', '2 + 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-09 20:20:33', '2025-12-09 20:20:33');
INSERT INTO `exam_custom_questions` VALUES ('60', '74', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-09 20:27:29', '2025-12-09 20:27:29');
INSERT INTO `exam_custom_questions` VALUES ('61', '75', '2 + 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-09 20:44:59', '2025-12-09 20:44:59');
INSERT INTO `exam_custom_questions` VALUES ('62', '78', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-10 15:27:19', '2025-12-10 15:27:19');
INSERT INTO `exam_custom_questions` VALUES ('63', '79', '1 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 18:53:22', '2025-12-11 18:53:22');
INSERT INTO `exam_custom_questions` VALUES ('64', '80', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 19:53:15', '2025-12-11 19:53:15');
INSERT INTO `exam_custom_questions` VALUES ('65', '81', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 19:53:16', '2025-12-11 19:53:16');
INSERT INTO `exam_custom_questions` VALUES ('66', '82', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 19:53:17', '2025-12-11 19:53:17');
INSERT INTO `exam_custom_questions` VALUES ('67', '83', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 20:14:53', '2025-12-11 20:14:53');
INSERT INTO `exam_custom_questions` VALUES ('68', '84', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 20:14:54', '2025-12-11 20:14:54');
INSERT INTO `exam_custom_questions` VALUES ('69', '85', '1 x 3', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 20:42:31', '2025-12-11 20:42:31');
INSERT INTO `exam_custom_questions` VALUES ('70', '86', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-11 23:56:06', '2025-12-11 23:56:06');
INSERT INTO `exam_custom_questions` VALUES ('71', '87', '2 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 07:11:53', '2025-12-12 07:11:53');
INSERT INTO `exam_custom_questions` VALUES ('72', '88', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 08:08:12', '2025-12-12 08:08:12');
INSERT INTO `exam_custom_questions` VALUES ('73', '89', '1 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 10:24:58', '2025-12-12 10:24:58');
INSERT INTO `exam_custom_questions` VALUES ('74', '90', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 23:09:20', '2025-12-12 23:09:20');
INSERT INTO `exam_custom_questions` VALUES ('75', '91', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 23:09:21', '2025-12-12 23:09:21');
INSERT INTO `exam_custom_questions` VALUES ('76', '92', '1 x 2', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 23:39:23', '2025-12-12 23:39:23');
INSERT INTO `exam_custom_questions` VALUES ('77', '93', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-12 23:43:13', '2025-12-12 23:43:13');
INSERT INTO `exam_custom_questions` VALUES ('78', '94', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-13 00:13:35', '2025-12-13 00:13:35');
INSERT INTO `exam_custom_questions` VALUES ('79', '95', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-13 00:22:32', '2025-12-13 00:22:32');
INSERT INTO `exam_custom_questions` VALUES ('80', '96', '1 hfgdfgh', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-13 02:33:41', '2025-12-13 02:33:41');
INSERT INTO `exam_custom_questions` VALUES ('85', '4', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-18 01:37:22', '2025-12-18 01:37:22');
INSERT INTO `exam_custom_questions` VALUES ('86', '5', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2025-12-18 02:45:05', '2025-12-18 02:45:05');
INSERT INTO `exam_custom_questions` VALUES ('87', '6', '1  x 1', 'multiple_choice', 'easy', '23', '1.00', '2025-12-18 06:05:10', '2025-12-18 06:05:10');
INSERT INTO `exam_custom_questions` VALUES ('97', '20', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2026-01-16 22:48:25', '2026-01-16 22:48:25');
INSERT INTO `exam_custom_questions` VALUES ('98', '3', '1 x 1', 'multiple_choice', 'easy', NULL, '1.00', '2026-01-16 22:49:04', '2026-01-16 22:49:04');
INSERT INTO `exam_custom_questions` VALUES ('99', '13', 'What is the medical term for high blood pressure?', 'multiple_choice', 'easy', NULL, '1.00', '2026-01-16 22:49:25', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_questions` VALUES ('100', '13', 'What is the correct ratio of chest compressions to rescue breaths in adult CPR?', 'multiple_choice', 'easy', NULL, '1.00', '2026-01-16 22:49:25', '2026-01-16 22:49:25');
INSERT INTO `exam_custom_questions` VALUES ('101', '22', 'Test Question 1', 'multiple_choice', 'easy', NULL, '2.00', '2026-01-22 00:37:42', '2026-01-22 00:37:42');
INSERT INTO `exam_custom_questions` VALUES ('102', '23', 'Test Question 1', 'multiple_choice', 'easy', NULL, '2.00', '2026-01-22 00:45:31', '2026-01-22 00:45:31');


-- Table structure for table `exam_enrollments`
DROP TABLE IF EXISTS `exam_enrollments`;
CREATE TABLE `exam_enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `enrolled_by` bigint(20) unsigned DEFAULT NULL COMMENT 'Faculty who enrolled the student',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('enrolled','started','completed','cancelled') NOT NULL DEFAULT 'enrolled',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_enrollment` (`exam_id`,`student_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_status` (`status`),
  KEY `idx_enrollment_status` (`status`,`exam_id`),
  CONSTRAINT `fk_enrollment_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_enrollments`


-- Table structure for table `exam_events`
DROP TABLE IF EXISTS `exam_events`;
CREATE TABLE `exam_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `exam_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `severity` enum('low','medium','high') DEFAULT 'medium',
  `status` enum('pending','resolved','dismissed','verified') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `session_id` (`session_id`),
  KEY `exam_id` (`exam_id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_events`
INSERT INTO `exam_events` VALUES ('1', '1', NULL, '4', 'terminated_focus_loss', '{\"duration\":15,\"timestamp\":\"2025-09-23 03:57:38\",\"evidence\":\"Tab switching detected during exam session\"}', '{\"browser\":\"Chrome 118.0.0.0\",\"os\":\"Windows 10\",\"ip_address\":\"192.168.1.100\"}', 'high', 'pending', '2025-09-08 03:57:38', NULL);
INSERT INTO `exam_events` VALUES ('2', '1', NULL, '4', 'beforeunload_attempt', '{\"blocked\":true,\"timestamp\":\"2025-09-23 03:57:38\",\"evidence\":\"Attempt to leave exam page detected and blocked\"}', '{\"browser\":\"Chrome 118.0.0.0\",\"os\":\"Windows 10\",\"ip_address\":\"192.168.1.100\"}', 'medium', 'resolved', '2025-09-18 03:57:38', NULL);
INSERT INTO `exam_events` VALUES ('3', '1', NULL, '4', 'fullscreen_exit', '{\"duration\":3,\"timestamp\":\"2025-09-23 03:57:38\",\"evidence\":\"Fullscreen mode exited briefly\"}', '{\"browser\":\"Firefox 119.0\",\"os\":\"macOS 14.0\",\"ip_address\":\"192.168.1.101\"}', 'low', 'dismissed', '2025-09-20 03:57:38', NULL);


-- Table structure for table `exam_level_status`
DROP TABLE IF EXISTS `exam_level_status`;
CREATE TABLE `exam_level_status` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_series_level` (`exam_series_id`,`difficulty_level`),
  KEY `idx_status` (`status`),
  KEY `idx_exam_id` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_level_status`


-- Table structure for table `exam_notifications`
DROP TABLE IF EXISTS `exam_notifications`;
CREATE TABLE `exam_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` bigint(20) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned DEFAULT NULL,
  `recipient_role` enum('faculty','admin','super_admin') NOT NULL,
  `channel` enum('in_app','email') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_exam_notifications_session` (`session_id`),
  KEY `idx_exam_notifications_exam` (`exam_id`),
  KEY `idx_exam_notifications_role_channel` (`recipient_role`,`channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_notifications`


-- Table structure for table `exam_participants`
DROP TABLE IF EXISTS `exam_participants`;
CREATE TABLE `exam_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `section_id` bigint(20) unsigned NOT NULL,
  `status` enum('pending','in_progress','completed','absent') NOT NULL DEFAULT 'pending',
  `invited_at` timestamp NULL DEFAULT current_timestamp(),
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_active` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_exam_student` (`exam_id`,`student_id`),
  KEY `idx_exam_participants_section` (`section_id`),
  KEY `idx_exam_participants_status` (`status`),
  KEY `idx_last_active` (`last_active`),
  CONSTRAINT `fk_exam_participants_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exam_participants_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=109 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_participants`
INSERT INTO `exam_participants` VALUES ('9', '3', '36', '7', 'pending', '2025-12-17 19:14:20', NULL, NULL, '2025-12-17 19:14:20', '2025-12-17 19:14:20', NULL);
INSERT INTO `exam_participants` VALUES ('10', '3', '37', '7', 'pending', '2025-12-17 19:14:20', NULL, NULL, '2025-12-17 19:14:20', '2025-12-17 19:14:20', NULL);
INSERT INTO `exam_participants` VALUES ('11', '3', '45', '7', 'pending', '2025-12-17 19:14:20', NULL, NULL, '2025-12-17 19:14:20', '2025-12-17 19:14:20', NULL);
INSERT INTO `exam_participants` VALUES ('12', '3', '55', '7', 'pending', '2025-12-17 19:14:20', NULL, NULL, '2025-12-17 19:14:20', '2025-12-17 19:14:20', NULL);
INSERT INTO `exam_participants` VALUES ('13', '4', '36', '7', 'pending', '2025-12-18 01:37:22', NULL, NULL, '2025-12-18 01:37:22', '2025-12-18 01:37:22', NULL);
INSERT INTO `exam_participants` VALUES ('14', '4', '37', '7', 'pending', '2025-12-18 01:37:22', NULL, NULL, '2025-12-18 01:37:22', '2025-12-18 01:37:22', NULL);
INSERT INTO `exam_participants` VALUES ('15', '4', '45', '7', 'pending', '2025-12-18 01:37:22', NULL, NULL, '2025-12-18 01:37:22', '2025-12-18 01:37:22', NULL);
INSERT INTO `exam_participants` VALUES ('16', '4', '55', '7', 'pending', '2025-12-18 01:37:22', NULL, NULL, '2025-12-18 01:37:22', '2025-12-18 01:37:22', NULL);
INSERT INTO `exam_participants` VALUES ('17', '5', '36', '7', 'pending', '2025-12-18 02:45:05', NULL, NULL, '2025-12-18 02:45:05', '2025-12-18 02:45:05', NULL);
INSERT INTO `exam_participants` VALUES ('18', '5', '37', '7', 'pending', '2025-12-18 02:45:05', NULL, NULL, '2025-12-18 02:45:05', '2025-12-18 02:45:05', NULL);
INSERT INTO `exam_participants` VALUES ('19', '5', '45', '7', 'pending', '2025-12-18 02:45:05', NULL, NULL, '2025-12-18 02:45:05', '2025-12-18 02:45:05', NULL);
INSERT INTO `exam_participants` VALUES ('20', '5', '55', '7', 'pending', '2025-12-18 02:45:05', NULL, NULL, '2025-12-18 02:45:05', '2025-12-18 02:45:05', NULL);
INSERT INTO `exam_participants` VALUES ('21', '6', '36', '7', 'pending', '2025-12-18 06:05:10', NULL, NULL, '2025-12-18 06:05:10', '2025-12-18 06:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('22', '6', '37', '7', 'pending', '2025-12-18 06:05:10', NULL, NULL, '2025-12-18 06:05:10', '2025-12-18 06:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('23', '6', '45', '7', 'pending', '2025-12-18 06:05:10', NULL, NULL, '2025-12-18 06:05:10', '2025-12-18 06:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('24', '6', '55', '7', 'pending', '2025-12-18 06:05:10', NULL, NULL, '2025-12-18 06:05:10', '2025-12-18 06:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('26', '13', '36', '7', 'pending', '2026-01-06 15:57:56', NULL, NULL, '2026-01-06 15:57:56', '2026-01-06 15:57:56', NULL);
INSERT INTO `exam_participants` VALUES ('27', '13', '37', '7', 'pending', '2026-01-06 15:57:56', NULL, NULL, '2026-01-06 15:57:56', '2026-01-06 15:57:56', NULL);
INSERT INTO `exam_participants` VALUES ('28', '13', '45', '7', 'pending', '2026-01-06 15:57:56', NULL, NULL, '2026-01-06 15:57:56', '2026-01-06 15:57:56', NULL);
INSERT INTO `exam_participants` VALUES ('29', '13', '55', '7', 'pending', '2026-01-06 15:57:56', NULL, NULL, '2026-01-06 15:57:56', '2026-01-06 15:57:56', NULL);
INSERT INTO `exam_participants` VALUES ('37', '20', '36', '7', 'pending', '2026-01-15 22:39:57', NULL, NULL, '2026-01-15 22:39:57', '2026-01-15 22:39:57', NULL);
INSERT INTO `exam_participants` VALUES ('38', '20', '37', '7', 'pending', '2026-01-15 22:39:57', NULL, NULL, '2026-01-15 22:39:57', '2026-01-15 22:39:57', NULL);
INSERT INTO `exam_participants` VALUES ('39', '20', '45', '7', 'pending', '2026-01-15 22:39:57', NULL, NULL, '2026-01-15 22:39:57', '2026-01-15 22:39:57', NULL);
INSERT INTO `exam_participants` VALUES ('40', '20', '55', '7', 'pending', '2026-01-15 22:39:57', NULL, NULL, '2026-01-15 22:39:57', '2026-01-15 22:39:57', NULL);
INSERT INTO `exam_participants` VALUES ('65', '21', '36', '7', 'pending', '2026-01-21 14:29:22', NULL, NULL, '2026-01-21 14:29:22', '2026-01-21 14:29:22', NULL);
INSERT INTO `exam_participants` VALUES ('66', '21', '37', '7', 'pending', '2026-01-21 14:29:22', NULL, NULL, '2026-01-21 14:29:22', '2026-01-21 14:29:22', NULL);
INSERT INTO `exam_participants` VALUES ('67', '21', '45', '7', 'pending', '2026-01-21 14:29:22', NULL, NULL, '2026-01-21 14:29:22', '2026-01-21 14:29:22', NULL);
INSERT INTO `exam_participants` VALUES ('68', '21', '55', '7', 'pending', '2026-01-21 14:29:22', NULL, NULL, '2026-01-21 14:29:22', '2026-01-21 14:29:22', NULL);
INSERT INTO `exam_participants` VALUES ('69', '22', '36', '7', 'pending', '2026-01-22 00:37:42', NULL, NULL, '2026-01-22 00:37:42', '2026-01-22 00:37:42', NULL);
INSERT INTO `exam_participants` VALUES ('70', '22', '37', '7', 'pending', '2026-01-22 00:37:42', NULL, NULL, '2026-01-22 00:37:42', '2026-01-22 00:37:42', NULL);
INSERT INTO `exam_participants` VALUES ('71', '22', '45', '7', 'pending', '2026-01-22 00:37:42', NULL, NULL, '2026-01-22 00:37:42', '2026-01-22 00:37:42', NULL);
INSERT INTO `exam_participants` VALUES ('72', '22', '55', '7', 'pending', '2026-01-22 00:37:42', NULL, NULL, '2026-01-22 00:37:42', '2026-01-22 00:37:42', NULL);
INSERT INTO `exam_participants` VALUES ('73', '23', '36', '7', 'pending', '2026-01-22 00:45:31', NULL, NULL, '2026-01-22 00:45:31', '2026-01-22 00:45:31', NULL);
INSERT INTO `exam_participants` VALUES ('74', '23', '37', '7', 'pending', '2026-01-22 00:45:31', NULL, NULL, '2026-01-22 00:45:31', '2026-01-22 00:45:31', NULL);
INSERT INTO `exam_participants` VALUES ('75', '23', '45', '7', 'pending', '2026-01-22 00:45:31', NULL, NULL, '2026-01-22 00:45:31', '2026-01-22 00:45:31', NULL);
INSERT INTO `exam_participants` VALUES ('76', '23', '55', '7', 'pending', '2026-01-22 00:45:31', NULL, NULL, '2026-01-22 00:45:31', '2026-01-22 00:45:31', NULL);
INSERT INTO `exam_participants` VALUES ('81', '25', '36', '7', 'pending', '2026-01-29 18:05:10', NULL, NULL, '2026-01-29 18:05:10', '2026-01-29 18:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('82', '25', '37', '7', 'pending', '2026-01-29 18:05:10', NULL, NULL, '2026-01-29 18:05:10', '2026-01-29 18:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('83', '25', '45', '7', 'pending', '2026-01-29 18:05:10', NULL, NULL, '2026-01-29 18:05:10', '2026-01-29 18:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('84', '25', '55', '7', 'pending', '2026-01-29 18:05:10', NULL, NULL, '2026-01-29 18:05:10', '2026-01-29 18:05:10', NULL);
INSERT INTO `exam_participants` VALUES ('85', '26', '36', '7', 'pending', '2026-01-29 18:05:11', NULL, NULL, '2026-01-29 18:05:11', '2026-01-29 18:05:11', NULL);
INSERT INTO `exam_participants` VALUES ('86', '26', '37', '7', 'pending', '2026-01-29 18:05:11', NULL, NULL, '2026-01-29 18:05:11', '2026-01-29 18:05:11', NULL);
INSERT INTO `exam_participants` VALUES ('87', '26', '45', '7', 'pending', '2026-01-29 18:05:11', NULL, NULL, '2026-01-29 18:05:11', '2026-01-29 18:05:11', NULL);
INSERT INTO `exam_participants` VALUES ('88', '26', '55', '7', 'pending', '2026-01-29 18:05:11', NULL, NULL, '2026-01-29 18:05:11', '2026-01-29 18:05:11', NULL);
INSERT INTO `exam_participants` VALUES ('89', '27', '36', '7', 'pending', '2026-01-29 18:08:26', NULL, NULL, '2026-01-29 18:08:26', '2026-01-29 18:08:26', NULL);
INSERT INTO `exam_participants` VALUES ('90', '27', '37', '7', 'pending', '2026-01-29 18:08:26', NULL, NULL, '2026-01-29 18:08:26', '2026-01-29 18:08:26', NULL);
INSERT INTO `exam_participants` VALUES ('91', '27', '45', '7', 'pending', '2026-01-29 18:08:26', NULL, NULL, '2026-01-29 18:08:26', '2026-01-29 18:08:26', NULL);
INSERT INTO `exam_participants` VALUES ('92', '27', '55', '7', 'pending', '2026-01-29 18:08:26', NULL, NULL, '2026-01-29 18:08:26', '2026-01-29 18:08:26', NULL);
INSERT INTO `exam_participants` VALUES ('93', '28', '36', '7', 'pending', '2026-01-29 18:14:53', NULL, NULL, '2026-01-29 18:14:53', '2026-01-29 18:14:53', NULL);
INSERT INTO `exam_participants` VALUES ('94', '28', '37', '7', 'pending', '2026-01-29 18:14:54', NULL, NULL, '2026-01-29 18:14:54', '2026-01-29 18:14:54', NULL);
INSERT INTO `exam_participants` VALUES ('95', '28', '45', '7', 'pending', '2026-01-29 18:14:54', NULL, NULL, '2026-01-29 18:14:54', '2026-01-29 18:14:54', NULL);
INSERT INTO `exam_participants` VALUES ('96', '28', '55', '7', 'pending', '2026-01-29 18:14:54', NULL, NULL, '2026-01-29 18:14:54', '2026-01-29 18:14:54', NULL);
INSERT INTO `exam_participants` VALUES ('101', '30', '36', '7', 'pending', '2026-01-29 18:24:19', NULL, NULL, '2026-01-29 18:24:19', '2026-01-29 18:24:19', NULL);
INSERT INTO `exam_participants` VALUES ('102', '30', '37', '7', 'pending', '2026-01-29 18:24:19', NULL, NULL, '2026-01-29 18:24:19', '2026-01-29 18:24:19', NULL);
INSERT INTO `exam_participants` VALUES ('103', '30', '45', '7', 'pending', '2026-01-29 18:24:19', NULL, NULL, '2026-01-29 18:24:19', '2026-01-29 18:24:19', NULL);
INSERT INTO `exam_participants` VALUES ('104', '30', '55', '7', 'pending', '2026-01-29 18:24:19', NULL, NULL, '2026-01-29 18:24:19', '2026-01-29 18:24:19', NULL);
INSERT INTO `exam_participants` VALUES ('105', '31', '36', '7', 'pending', '2026-01-30 23:16:29', NULL, NULL, '2026-01-30 23:16:29', '2026-01-30 23:16:29', NULL);
INSERT INTO `exam_participants` VALUES ('106', '31', '37', '7', 'pending', '2026-01-30 23:16:29', NULL, NULL, '2026-01-30 23:16:29', '2026-01-30 23:16:29', NULL);
INSERT INTO `exam_participants` VALUES ('107', '31', '45', '7', 'pending', '2026-01-30 23:16:29', NULL, NULL, '2026-01-30 23:16:29', '2026-01-30 23:16:29', NULL);
INSERT INTO `exam_participants` VALUES ('108', '31', '55', '7', 'pending', '2026-01-30 23:16:29', NULL, NULL, '2026-01-30 23:16:29', '2026-01-30 23:16:29', NULL);


-- Table structure for table `exam_question_answers`
DROP TABLE IF EXISTS `exam_question_answers`;
CREATE TABLE `exam_question_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `answer_text` text NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`),
  CONSTRAINT `exam_question_answers_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1003 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_question_answers`
INSERT INTO `exam_question_answers` VALUES ('603', '151', '2', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('604', '151', '3', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('605', '151', '1', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('606', '151', '4', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('607', '152', '3', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('608', '152', '4', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('609', '152', '2', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('610', '152', '5', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('611', '153', '4', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('612', '153', '5', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('613', '153', '3', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('614', '153', '6', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('615', '154', '5', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('616', '154', '6', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('617', '154', '4', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('618', '154', '7', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('619', '155', '6', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('620', '155', '7', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('621', '155', '5', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('622', '155', '8', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('623', '156', '7', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('624', '156', '8', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('625', '156', '6', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('626', '156', '9', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('627', '157', '8', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('628', '157', '9', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('629', '157', '7', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('630', '157', '10', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('631', '158', '9', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('632', '158', '10', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('633', '158', '8', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('634', '158', '11', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('635', '159', '10', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('636', '159', '11', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('637', '159', '9', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('638', '159', '12', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('639', '160', '11', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('640', '160', '12', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('641', '160', '10', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('642', '160', '13', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('643', '161', '12', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('644', '161', '13', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('645', '161', '11', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('646', '161', '14', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('647', '162', '13', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('648', '162', '14', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('649', '162', '12', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('650', '162', '15', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('651', '163', '14', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('652', '163', '15', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('653', '163', '13', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('654', '163', '16', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('655', '164', '15', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('656', '164', '16', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('657', '164', '14', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('658', '164', '17', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('659', '165', '16', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('660', '165', '17', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('661', '165', '15', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('662', '165', '18', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('663', '166', '17', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('664', '166', '18', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('665', '166', '16', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('666', '166', '19', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('667', '167', '18', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('668', '167', '19', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('669', '167', '17', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('670', '167', '20', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('671', '168', '19', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('672', '168', '20', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('673', '168', '18', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('674', '168', '21', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('675', '169', '20', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('676', '169', '21', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('677', '169', '19', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('678', '169', '22', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('679', '170', '21', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('680', '170', '22', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('681', '170', '20', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('682', '170', '23', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('683', '171', '22', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('684', '171', '23', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('685', '171', '21', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('686', '171', '24', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('687', '172', '23', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('688', '172', '24', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('689', '172', '22', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('690', '172', '25', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('691', '173', '24', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('692', '173', '25', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('693', '173', '23', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('694', '173', '26', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('695', '174', '25', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('696', '174', '26', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('697', '174', '24', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('698', '174', '27', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('699', '175', '26', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('700', '175', '27', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('701', '175', '25', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('702', '175', '28', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('703', '176', '27', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('704', '176', '28', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('705', '176', '26', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('706', '176', '29', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('707', '177', '28', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('708', '177', '29', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('709', '177', '27', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('710', '177', '30', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('711', '178', '29', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('712', '178', '30', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('713', '178', '28', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('714', '178', '31', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('715', '179', '30', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('716', '179', '31', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('717', '179', '29', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('718', '179', '32', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('719', '180', '31', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('720', '180', '32', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('721', '180', '30', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('722', '180', '33', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('723', '181', '32', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('724', '181', '33', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('725', '181', '31', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('726', '181', '34', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('727', '182', '33', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('728', '182', '34', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('729', '182', '32', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('730', '182', '35', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('731', '183', '34', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('732', '183', '35', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('733', '183', '33', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('734', '183', '36', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('735', '184', '35', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('736', '184', '36', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('737', '184', '34', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('738', '184', '37', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('739', '185', '36', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('740', '185', '37', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('741', '185', '35', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('742', '185', '38', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('743', '186', '37', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('744', '186', '38', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('745', '186', '36', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('746', '186', '39', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('747', '187', '38', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('748', '187', '39', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('749', '187', '37', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('750', '187', '40', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('751', '188', '39', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('752', '188', '40', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('753', '188', '38', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('754', '188', '41', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('755', '189', '40', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('756', '189', '41', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('757', '189', '39', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('758', '189', '42', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('759', '190', '41', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('760', '190', '42', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('761', '190', '40', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('762', '190', '43', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('763', '191', '42', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('764', '191', '43', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('765', '191', '41', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('766', '191', '44', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('767', '192', '43', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('768', '192', '44', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('769', '192', '42', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('770', '192', '45', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('771', '193', '44', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('772', '193', '45', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('773', '193', '43', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('774', '193', '46', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('775', '194', '45', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('776', '194', '46', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('777', '194', '44', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('778', '194', '47', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('779', '195', '46', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('780', '195', '47', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('781', '195', '45', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('782', '195', '48', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('783', '196', '47', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('784', '196', '48', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('785', '196', '46', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('786', '196', '49', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('787', '197', '48', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('788', '197', '49', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('789', '197', '47', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('790', '197', '50', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('791', '198', '49', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('792', '198', '50', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('793', '198', '48', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('794', '198', '51', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('795', '199', '50', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('796', '199', '51', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('797', '199', '49', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('798', '199', '52', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('799', '200', '51', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('800', '200', '52', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('801', '200', '50', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('802', '200', '53', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('803', '201', '52', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('804', '201', '53', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('805', '201', '51', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('806', '201', '54', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('807', '202', '53', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('808', '202', '54', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('809', '202', '52', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('810', '202', '55', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('811', '203', '54', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('812', '203', '55', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('813', '203', '53', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('814', '203', '56', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('815', '204', '55', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('816', '204', '56', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('817', '204', '54', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('818', '204', '57', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('819', '205', '56', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('820', '205', '57', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('821', '205', '55', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('822', '205', '58', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('823', '206', '57', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('824', '206', '58', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('825', '206', '56', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('826', '206', '59', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('827', '207', '58', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('828', '207', '59', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('829', '207', '57', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('830', '207', '60', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('831', '208', '59', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('832', '208', '60', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('833', '208', '58', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('834', '208', '61', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('835', '209', '60', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('836', '209', '61', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('837', '209', '59', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('838', '209', '62', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('839', '210', '61', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('840', '210', '62', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('841', '210', '60', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('842', '210', '63', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('843', '211', '62', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('844', '211', '63', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('845', '211', '61', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('846', '211', '64', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('847', '212', '63', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('848', '212', '64', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('849', '212', '62', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('850', '212', '65', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('851', '213', '64', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('852', '213', '65', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('853', '213', '63', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('854', '213', '66', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('855', '214', '65', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('856', '214', '66', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('857', '214', '64', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('858', '214', '67', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('859', '215', '66', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('860', '215', '67', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('861', '215', '65', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('862', '215', '68', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('863', '216', '67', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('864', '216', '68', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('865', '216', '66', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('866', '216', '69', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('867', '217', '68', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('868', '217', '69', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('869', '217', '67', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('870', '217', '70', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('871', '218', '69', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('872', '218', '70', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('873', '218', '68', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('874', '218', '71', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('875', '219', '70', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('876', '219', '71', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('877', '219', '69', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('878', '219', '72', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('879', '220', '71', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('880', '220', '72', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('881', '220', '70', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('882', '220', '73', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('883', '221', '72', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('884', '221', '73', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('885', '221', '71', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('886', '221', '74', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('887', '222', '73', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('888', '222', '74', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('889', '222', '72', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('890', '222', '75', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('891', '223', '74', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('892', '223', '75', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('893', '223', '73', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('894', '223', '76', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('895', '224', '75', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('896', '224', '76', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('897', '224', '74', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('898', '224', '77', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('899', '225', '76', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('900', '225', '77', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('901', '225', '75', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('902', '225', '78', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('903', '226', '77', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('904', '226', '78', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('905', '226', '76', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('906', '226', '79', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('907', '227', '78', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('908', '227', '79', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('909', '227', '77', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('910', '227', '80', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('911', '228', '79', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('912', '228', '80', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('913', '228', '78', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('914', '228', '81', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('915', '229', '80', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('916', '229', '81', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('917', '229', '79', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('918', '229', '82', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('919', '230', '81', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('920', '230', '82', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('921', '230', '80', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('922', '230', '83', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('923', '231', '82', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('924', '231', '83', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('925', '231', '81', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('926', '231', '84', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('927', '232', '83', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('928', '232', '84', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('929', '232', '82', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('930', '232', '85', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('931', '233', '84', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('932', '233', '85', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('933', '233', '83', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('934', '233', '86', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('935', '234', '85', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('936', '234', '86', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('937', '234', '84', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('938', '234', '87', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('939', '235', '86', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('940', '235', '87', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('941', '235', '85', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('942', '235', '88', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('943', '236', '87', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('944', '236', '88', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('945', '236', '86', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('946', '236', '89', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('947', '237', '88', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('948', '237', '89', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('949', '237', '87', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('950', '237', '90', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('951', '238', '89', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('952', '238', '90', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('953', '238', '88', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('954', '238', '91', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('955', '239', '90', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('956', '239', '91', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('957', '239', '89', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('958', '239', '92', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('959', '240', '91', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('960', '240', '92', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('961', '240', '90', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('962', '240', '93', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('963', '241', '92', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('964', '241', '93', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('965', '241', '91', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('966', '241', '94', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('967', '242', '93', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('968', '242', '94', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('969', '242', '92', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('970', '242', '95', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('971', '243', '94', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('972', '243', '95', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('973', '243', '93', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('974', '243', '96', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('975', '244', '95', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('976', '244', '96', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('977', '244', '94', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('978', '244', '97', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('979', '245', '96', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('980', '245', '97', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('981', '245', '95', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('982', '245', '98', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('983', '246', '97', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('984', '246', '98', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('985', '246', '96', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('986', '246', '99', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('987', '247', '98', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('988', '247', '99', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('989', '247', '97', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('990', '247', '100', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('991', '248', '99', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('992', '248', '100', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('993', '248', '98', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('994', '248', '101', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('995', '249', '100', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('996', '249', '101', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('997', '249', '99', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('998', '249', '102', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('999', '250', '101', '1', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('1000', '250', '102', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('1001', '250', '100', '0', '2026-02-03 00:33:02');
INSERT INTO `exam_question_answers` VALUES ('1002', '250', '103', '0', '2026-02-03 00:33:02');


-- Table structure for table `exam_question_assignments`
DROP TABLE IF EXISTS `exam_question_assignments`;
CREATE TABLE `exam_question_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `bank_question_id` int(11) DEFAULT NULL,
  `custom_question_id` int(11) DEFAULT NULL,
  `points` decimal(5,2) NOT NULL DEFAULT 1.00,
  `order_index` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_assignment_exam` (`exam_id`),
  KEY `idx_assignment_bank` (`bank_question_id`),
  KEY `idx_assignment_custom` (`custom_question_id`),
  CONSTRAINT `fk_assignment_bank_question` FOREIGN KEY (`bank_question_id`) REFERENCES `exam_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignment_custom_question` FOREIGN KEY (`custom_question_id`) REFERENCES `exam_custom_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignment_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_assignment_source` CHECK (`bank_question_id` is not null and `custom_question_id` is null or `bank_question_id` is null and `custom_question_id` is not null)
) ENGINE=InnoDB AUTO_INCREMENT=255 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_question_assignments`
INSERT INTO `exam_question_assignments` VALUES ('151', '49', NULL, '24', '1.00', '1', '2025-11-26 11:59:13', '2025-11-26 11:59:13');
INSERT INTO `exam_question_assignments` VALUES ('152', '49', NULL, '25', '1.00', '2', '2025-11-26 11:59:13', '2025-11-26 11:59:13');
INSERT INTO `exam_question_assignments` VALUES ('153', '49', NULL, '26', '1.00', '3', '2025-11-26 11:59:13', '2025-11-26 11:59:13');
INSERT INTO `exam_question_assignments` VALUES ('154', '51', NULL, '27', '1.00', '1', '2025-11-26 12:41:52', '2025-11-26 12:41:52');
INSERT INTO `exam_question_assignments` VALUES ('155', '51', NULL, '28', '1.00', '2', '2025-11-26 12:41:52', '2025-11-26 12:41:52');
INSERT INTO `exam_question_assignments` VALUES ('156', '51', NULL, '29', '1.00', '3', '2025-11-26 12:41:52', '2025-11-26 12:41:52');
INSERT INTO `exam_question_assignments` VALUES ('158', '53', NULL, '31', '1.00', '1', '2025-11-26 13:21:40', '2025-11-26 13:21:40');
INSERT INTO `exam_question_assignments` VALUES ('159', '53', NULL, '32', '1.00', '2', '2025-11-26 13:21:40', '2025-11-26 13:21:40');
INSERT INTO `exam_question_assignments` VALUES ('160', '54', NULL, '33', '1.00', '1', '2025-11-26 13:41:28', '2025-11-26 13:41:28');
INSERT INTO `exam_question_assignments` VALUES ('161', '55', NULL, '34', '1.00', '1', '2025-11-26 13:46:34', '2025-11-26 13:46:34');
INSERT INTO `exam_question_assignments` VALUES ('162', '56', NULL, '35', '1.00', '1', '2025-11-26 15:28:02', '2025-11-26 15:28:02');
INSERT INTO `exam_question_assignments` VALUES ('163', '57', NULL, '36', '1.00', '1', '2025-11-26 15:29:56', '2025-11-26 15:29:56');
INSERT INTO `exam_question_assignments` VALUES ('164', '58', NULL, '37', '1.00', '1', '2025-11-26 15:48:32', '2025-11-26 15:48:32');
INSERT INTO `exam_question_assignments` VALUES ('165', '59', NULL, '38', '1.00', '1', '2025-11-26 18:34:08', '2025-11-26 18:34:08');
INSERT INTO `exam_question_assignments` VALUES ('166', '59', NULL, '39', '1.00', '2', '2025-11-26 18:34:08', '2025-11-26 18:34:08');
INSERT INTO `exam_question_assignments` VALUES ('167', '60', NULL, '40', '1.00', '1', '2025-11-27 07:13:41', '2025-11-27 07:13:41');
INSERT INTO `exam_question_assignments` VALUES ('168', '63', NULL, '41', '1.00', '1', '2025-11-27 14:44:15', '2025-11-27 14:44:15');
INSERT INTO `exam_question_assignments` VALUES ('169', '63', NULL, '42', '1.00', '2', '2025-11-27 14:44:15', '2025-11-27 14:44:15');
INSERT INTO `exam_question_assignments` VALUES ('170', '64', NULL, '43', '1.00', '1', '2025-11-27 16:12:30', '2025-11-27 16:12:30');
INSERT INTO `exam_question_assignments` VALUES ('171', '64', NULL, '44', '1.00', '2', '2025-11-27 16:12:30', '2025-11-27 16:12:30');
INSERT INTO `exam_question_assignments` VALUES ('172', '65', NULL, '45', '1.00', '1', '2025-11-27 21:15:54', '2025-11-27 21:15:54');
INSERT INTO `exam_question_assignments` VALUES ('173', '65', NULL, '46', '1.00', '2', '2025-11-27 21:15:54', '2025-11-27 21:15:54');
INSERT INTO `exam_question_assignments` VALUES ('174', '65', NULL, '47', '1.00', '3', '2025-11-27 21:15:54', '2025-11-27 21:15:54');
INSERT INTO `exam_question_assignments` VALUES ('175', '66', NULL, '48', '1.00', '1', '2025-11-27 21:18:50', '2025-11-27 21:18:50');
INSERT INTO `exam_question_assignments` VALUES ('176', '67', NULL, '49', '1.00', '1', '2025-11-27 23:41:46', '2025-11-27 23:41:46');
INSERT INTO `exam_question_assignments` VALUES ('177', '67', NULL, '50', '1.00', '2', '2025-11-27 23:41:46', '2025-11-27 23:41:46');
INSERT INTO `exam_question_assignments` VALUES ('178', '68', NULL, '51', '1.00', '1', '2025-11-28 00:08:01', '2025-11-28 00:08:01');
INSERT INTO `exam_question_assignments` VALUES ('179', '68', NULL, '52', '1.00', '2', '2025-11-28 00:08:01', '2025-11-28 00:08:01');
INSERT INTO `exam_question_assignments` VALUES ('180', '69', NULL, '53', '1.00', '1', '2025-11-28 16:08:34', '2025-11-28 16:08:34');
INSERT INTO `exam_question_assignments` VALUES ('181', '69', NULL, '54', '1.00', '2', '2025-11-28 16:08:34', '2025-11-28 16:08:34');
INSERT INTO `exam_question_assignments` VALUES ('182', '70', NULL, '55', '1.00', '1', '2025-12-01 14:15:33', '2025-12-01 14:15:33');
INSERT INTO `exam_question_assignments` VALUES ('183', '70', NULL, '56', '1.00', '2', '2025-12-01 14:15:33', '2025-12-01 14:15:33');
INSERT INTO `exam_question_assignments` VALUES ('184', '71', NULL, '57', '1.00', '1', '2025-12-09 20:01:44', '2025-12-09 20:01:44');
INSERT INTO `exam_question_assignments` VALUES ('185', '72', NULL, '58', '1.00', '1', '2025-12-09 20:05:35', '2025-12-09 20:05:35');
INSERT INTO `exam_question_assignments` VALUES ('186', '73', NULL, '59', '1.00', '1', '2025-12-09 20:20:33', '2025-12-09 20:20:33');
INSERT INTO `exam_question_assignments` VALUES ('187', '74', NULL, '60', '1.00', '1', '2025-12-09 20:27:29', '2025-12-09 20:27:29');
INSERT INTO `exam_question_assignments` VALUES ('188', '75', NULL, '61', '1.00', '1', '2025-12-09 20:44:59', '2025-12-09 20:44:59');
INSERT INTO `exam_question_assignments` VALUES ('189', '78', NULL, '62', '1.00', '1', '2025-12-10 15:27:19', '2025-12-10 15:27:19');
INSERT INTO `exam_question_assignments` VALUES ('190', '79', NULL, '63', '1.00', '1', '2025-12-11 18:53:22', '2025-12-11 18:53:22');
INSERT INTO `exam_question_assignments` VALUES ('191', '80', NULL, '64', '1.00', '1', '2025-12-11 19:53:15', '2025-12-11 19:53:15');
INSERT INTO `exam_question_assignments` VALUES ('192', '81', NULL, '65', '1.00', '1', '2025-12-11 19:53:16', '2025-12-11 19:53:16');
INSERT INTO `exam_question_assignments` VALUES ('193', '82', NULL, '66', '1.00', '1', '2025-12-11 19:53:17', '2025-12-11 19:53:17');
INSERT INTO `exam_question_assignments` VALUES ('194', '83', NULL, '67', '1.00', '1', '2025-12-11 20:14:53', '2025-12-11 20:14:53');
INSERT INTO `exam_question_assignments` VALUES ('195', '84', NULL, '68', '1.00', '1', '2025-12-11 20:14:54', '2025-12-11 20:14:54');
INSERT INTO `exam_question_assignments` VALUES ('196', '85', NULL, '69', '1.00', '1', '2025-12-11 20:42:31', '2025-12-11 20:42:31');
INSERT INTO `exam_question_assignments` VALUES ('197', '86', NULL, '70', '1.00', '1', '2025-12-11 23:56:06', '2025-12-11 23:56:06');
INSERT INTO `exam_question_assignments` VALUES ('198', '87', NULL, '71', '1.00', '1', '2025-12-12 07:11:53', '2025-12-12 07:11:53');
INSERT INTO `exam_question_assignments` VALUES ('199', '88', NULL, '72', '1.00', '1', '2025-12-12 08:08:12', '2025-12-12 08:08:12');
INSERT INTO `exam_question_assignments` VALUES ('200', '89', NULL, '73', '1.00', '1', '2025-12-12 10:24:58', '2025-12-12 10:24:58');
INSERT INTO `exam_question_assignments` VALUES ('201', '90', NULL, '74', '1.00', '1', '2025-12-12 23:09:20', '2025-12-12 23:09:20');
INSERT INTO `exam_question_assignments` VALUES ('202', '91', NULL, '75', '1.00', '1', '2025-12-12 23:09:21', '2025-12-12 23:09:21');
INSERT INTO `exam_question_assignments` VALUES ('203', '92', NULL, '76', '1.00', '1', '2025-12-12 23:39:23', '2025-12-12 23:39:23');
INSERT INTO `exam_question_assignments` VALUES ('204', '93', NULL, '77', '1.00', '1', '2025-12-12 23:43:13', '2025-12-12 23:43:13');
INSERT INTO `exam_question_assignments` VALUES ('205', '94', NULL, '78', '1.00', '1', '2025-12-13 00:13:35', '2025-12-13 00:13:35');
INSERT INTO `exam_question_assignments` VALUES ('206', '95', NULL, '79', '1.00', '1', '2025-12-13 00:22:32', '2025-12-13 00:22:32');
INSERT INTO `exam_question_assignments` VALUES ('207', '96', NULL, '80', '1.00', '1', '2025-12-13 02:33:41', '2025-12-13 02:33:41');
INSERT INTO `exam_question_assignments` VALUES ('212', '4', NULL, '85', '1.00', '1', '2025-12-18 01:37:22', '2025-12-18 01:37:22');
INSERT INTO `exam_question_assignments` VALUES ('213', '5', NULL, '86', '1.00', '1', '2025-12-18 02:45:05', '2025-12-18 02:45:05');
INSERT INTO `exam_question_assignments` VALUES ('214', '6', NULL, '87', '1.00', '1', '2025-12-18 06:05:10', '2025-12-18 06:05:10');
INSERT INTO `exam_question_assignments` VALUES ('229', '20', NULL, '97', '1.00', '1', '2026-01-16 22:48:25', '2026-01-16 22:48:25');
INSERT INTO `exam_question_assignments` VALUES ('233', '3', NULL, '98', '1.00', '1', '2026-01-16 22:49:04', '2026-01-16 22:49:04');
INSERT INTO `exam_question_assignments` VALUES ('235', '13', NULL, '99', '1.00', '1', '2026-01-16 22:49:25', '2026-01-16 22:49:25');
INSERT INTO `exam_question_assignments` VALUES ('236', '13', NULL, '100', '1.00', '2', '2026-01-16 22:49:25', '2026-01-16 22:49:25');
INSERT INTO `exam_question_assignments` VALUES ('241', '22', NULL, '101', '2.00', '1', '2026-01-22 00:37:42', '2026-01-22 00:37:42');
INSERT INTO `exam_question_assignments` VALUES ('242', '23', NULL, '102', '2.00', '1', '2026-01-22 00:45:31', '2026-01-22 00:45:31');


-- Table structure for table `exam_questions`
DROP TABLE IF EXISTS `exam_questions`;
CREATE TABLE `exam_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','essay') NOT NULL,
  `points` decimal(5,2) DEFAULT 1.00,
  `time_limit_seconds` int(11) DEFAULT 60,
  `difficulty` enum('easy','medium','hard','expert') DEFAULT 'easy',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_exam_questions_exam` (`exam_id`),
  KEY `idx_eq_created_at` (`created_at`),
  KEY `idx_eq_exam_created` (`exam_id`,`created_at`),
  KEY `idx_eq_type` (`question_type`),
  KEY `idx_eq_difficulty` (`difficulty`),
  FULLTEXT KEY `idx_eq_text_search` (`question_text`),
  CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=251 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_questions`
INSERT INTO `exam_questions` VALUES ('151', '36', 'What is 1 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('152', '36', 'What is 2 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('153', '36', 'What is 3 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('154', '36', 'What is 4 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('155', '36', 'What is 5 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('156', '36', 'What is 6 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('157', '36', 'What is 7 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('158', '36', 'What is 8 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('159', '36', 'What is 9 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('160', '36', 'What is 10 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('161', '36', 'What is 11 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('162', '36', 'What is 12 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('163', '36', 'What is 13 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('164', '36', 'What is 14 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('165', '36', 'What is 15 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('166', '36', 'What is 16 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('167', '36', 'What is 17 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('168', '36', 'What is 18 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('169', '36', 'What is 19 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('170', '36', 'What is 20 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('171', '36', 'What is 21 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('172', '36', 'What is 22 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('173', '36', 'What is 23 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('174', '36', 'What is 24 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('175', '36', 'What is 25 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('176', '36', 'What is 26 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('177', '36', 'What is 27 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('178', '36', 'What is 28 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('179', '36', 'What is 29 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('180', '36', 'What is 30 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('181', '36', 'What is 31 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('182', '36', 'What is 32 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('183', '36', 'What is 33 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('184', '36', 'What is 34 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('185', '36', 'What is 35 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('186', '36', 'What is 36 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('187', '36', 'What is 37 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('188', '36', 'What is 38 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('189', '36', 'What is 39 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('190', '36', 'What is 40 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('191', '36', 'What is 41 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('192', '36', 'What is 42 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('193', '36', 'What is 43 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('194', '36', 'What is 44 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('195', '36', 'What is 45 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('196', '36', 'What is 46 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('197', '36', 'What is 47 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('198', '36', 'What is 48 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('199', '36', 'What is 49 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('200', '36', 'What is 50 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('201', '36', 'What is 51 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('202', '36', 'What is 52 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('203', '36', 'What is 53 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('204', '36', 'What is 54 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('205', '36', 'What is 55 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('206', '36', 'What is 56 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('207', '36', 'What is 57 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('208', '36', 'What is 58 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('209', '36', 'What is 59 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('210', '36', 'What is 60 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('211', '36', 'What is 61 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('212', '36', 'What is 62 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('213', '36', 'What is 63 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('214', '36', 'What is 64 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('215', '36', 'What is 65 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('216', '36', 'What is 66 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('217', '36', 'What is 67 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('218', '36', 'What is 68 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('219', '36', 'What is 69 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('220', '36', 'What is 70 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('221', '36', 'What is 71 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('222', '36', 'What is 72 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('223', '36', 'What is 73 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('224', '36', 'What is 74 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('225', '36', 'What is 75 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('226', '36', 'What is 76 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('227', '36', 'What is 77 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('228', '36', 'What is 78 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('229', '36', 'What is 79 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('230', '36', 'What is 80 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('231', '36', 'What is 81 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('232', '36', 'What is 82 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('233', '36', 'What is 83 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('234', '36', 'What is 84 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('235', '36', 'What is 85 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('236', '36', 'What is 86 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('237', '36', 'What is 87 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('238', '36', 'What is 88 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('239', '36', 'What is 89 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('240', '36', 'What is 90 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('241', '36', 'What is 91 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('242', '36', 'What is 92 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('243', '36', 'What is 93 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('244', '36', 'What is 94 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('245', '36', 'What is 95 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('246', '36', 'What is 96 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('247', '36', 'What is 97 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('248', '36', 'What is 98 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('249', '36', 'What is 99 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');
INSERT INTO `exam_questions` VALUES ('250', '36', 'What is 100 + 1?', 'multiple_choice', '1.00', '60', 'easy', '2026-02-03 00:33:02', '2026-02-03 00:33:02');


-- Table structure for table `exam_retake_schedule`
DROP TABLE IF EXISTS `exam_retake_schedule`;
CREATE TABLE `exam_retake_schedule` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_series_id` int(11) NOT NULL,
  `difficulty_level` enum('easy','medium','hard','expert') NOT NULL,
  `exam_id` int(11) NOT NULL,
  `scheduled_start` datetime NOT NULL,
  `scheduled_end` datetime NOT NULL,
  `reason` varchar(255) DEFAULT NULL COMMENT 'Why retake was triggered',
  `notified` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether students were notified',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_series_level` (`exam_series_id`,`difficulty_level`),
  KEY `idx_scheduled_start` (`scheduled_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_retake_schedule`


-- Table structure for table `exam_series`
DROP TABLE IF EXISTS `exam_series`;
CREATE TABLE `exam_series` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Series name, e.g., "Biology 101 Progression"',
  `course` varchar(100) NOT NULL,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_faculty_course` (`faculty_id`,`course`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_series`


-- Table structure for table `exam_session_events`
DROP TABLE IF EXISTS `exam_session_events`;
CREATE TABLE `exam_session_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` varchar(64) NOT NULL,
  `exam_id` varchar(64) DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `type` varchar(64) NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=241 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_session_events`
INSERT INTO `exam_session_events` VALUES ('1', '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:45:35');
INSERT INTO `exam_session_events` VALUES ('2', '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:45:49');
INSERT INTO `exam_session_events` VALUES ('3', '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:48:22');
INSERT INTO `exam_session_events` VALUES ('4', '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:49:19');
INSERT INTO `exam_session_events` VALUES ('5', '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:49:25');
INSERT INTO `exam_session_events` VALUES ('6', '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:49:26');
INSERT INTO `exam_session_events` VALUES ('7', '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:51:18');
INSERT INTO `exam_session_events` VALUES ('8', '36', '6', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 19:56:38');
INSERT INTO `exam_session_events` VALUES ('9', '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:48:55');
INSERT INTO `exam_session_events` VALUES ('10', '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:49:52');
INSERT INTO `exam_session_events` VALUES ('11', '36', '16', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:49:55');
INSERT INTO `exam_session_events` VALUES ('12', '36', '17', 'vm1osdm47b9uv90ddje8on3k1f', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:50:18');
INSERT INTO `exam_session_events` VALUES ('13', '36', '17', 'vm1osdm47b9uv90ddje8on3k1f', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 11:50:20');
INSERT INTO `exam_session_events` VALUES ('14', '36', '17', 'cugfe6f3ivnrgsdeon7qjhborn', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:20:08');
INSERT INTO `exam_session_events` VALUES ('15', '36', '17', 'cugfe6f3ivnrgsdeon7qjhborn', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:00');
INSERT INTO `exam_session_events` VALUES ('16', '36', '17', 'cugfe6f3ivnrgsdeon7qjhborn', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:00');
INSERT INTO `exam_session_events` VALUES ('17', '36', '18', 'cugfe6f3ivnrgsdeon7qjhborn', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:04');
INSERT INTO `exam_session_events` VALUES ('18', '36', '18', 'cugfe6f3ivnrgsdeon7qjhborn', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:07');
INSERT INTO `exam_session_events` VALUES ('19', '36', '18', 'cugfe6f3ivnrgsdeon7qjhborn', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 12:21:11');
INSERT INTO `exam_session_events` VALUES ('20', '36', '18', 'l1ngf35k57k758f5hauficnp17', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:22:21');
INSERT INTO `exam_session_events` VALUES ('21', '36', '18', 'l1ngf35k57k758f5hauficnp17', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:22:23');
INSERT INTO `exam_session_events` VALUES ('22', '36', '18', 'l1ngf35k57k758f5hauficnp17', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:24:46');
INSERT INTO `exam_session_events` VALUES ('23', '36', '18', 'l1ngf35k57k758f5hauficnp17', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:24:56');
INSERT INTO `exam_session_events` VALUES ('24', '36', '18', 'l1ngf35k57k758f5hauficnp17', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:25:00');
INSERT INTO `exam_session_events` VALUES ('25', '36', '18', 'l1ngf35k57k758f5hauficnp17', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-10 12:25:02');
INSERT INTO `exam_session_events` VALUES ('26', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-17 21:34:34');
INSERT INTO `exam_session_events` VALUES ('27', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-17 21:44:19');
INSERT INTO `exam_session_events` VALUES ('28', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-17 21:44:19');
INSERT INTO `exam_session_events` VALUES ('29', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 00:56:48');
INSERT INTO `exam_session_events` VALUES ('30', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 00:56:55');
INSERT INTO `exam_session_events` VALUES ('31', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 00:56:58');
INSERT INTO `exam_session_events` VALUES ('32', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:08');
INSERT INTO `exam_session_events` VALUES ('33', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:13');
INSERT INTO `exam_session_events` VALUES ('34', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:14');
INSERT INTO `exam_session_events` VALUES ('35', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-18 01:53:51');
INSERT INTO `exam_session_events` VALUES ('36', '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:10:30');
INSERT INTO `exam_session_events` VALUES ('37', '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:10:32');
INSERT INTO `exam_session_events` VALUES ('38', '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:11:44');
INSERT INTO `exam_session_events` VALUES ('39', '36', '19', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 09:11:47');
INSERT INTO `exam_session_events` VALUES ('40', '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:12');
INSERT INTO `exam_session_events` VALUES ('41', '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:15');
INSERT INTO `exam_session_events` VALUES ('42', '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:18');
INSERT INTO `exam_session_events` VALUES ('43', '36', '20', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 17:05:21');
INSERT INTO `exam_session_events` VALUES ('44', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 09:05:05');
INSERT INTO `exam_session_events` VALUES ('45', '36', '18', 'fsn8bmedm9god8ugu8im2n51um', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 09:05:08');
INSERT INTO `exam_session_events` VALUES ('46', '36', '18', 'aofga1ce0bnasa89r2fnfqqohd', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 11:29:54');
INSERT INTO `exam_session_events` VALUES ('47', '36', '18', 'aofga1ce0bnasa89r2fnfqqohd', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 11:30:02');
INSERT INTO `exam_session_events` VALUES ('48', '36', '18', 'aofga1ce0bnasa89r2fnfqqohd', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 11:30:05');
INSERT INTO `exam_session_events` VALUES ('49', '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:53:59');
INSERT INTO `exam_session_events` VALUES ('50', '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:54:55');
INSERT INTO `exam_session_events` VALUES ('51', '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:54:59');
INSERT INTO `exam_session_events` VALUES ('52', '36', 'demo', 'kjhe6k2ema5qur95u34iq162d3', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-06 13:55:02');
INSERT INTO `exam_session_events` VALUES ('53', '36', 'demo', 'p4tqj6jl6l59hokm1gb98qbpos', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 18:20:24');
INSERT INTO `exam_session_events` VALUES ('54', '36', 'demo', 'p4tqj6jl6l59hokm1gb98qbpos', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 18:20:26');
INSERT INTO `exam_session_events` VALUES ('55', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:15:20');
INSERT INTO `exam_session_events` VALUES ('56', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:15:52');
INSERT INTO `exam_session_events` VALUES ('57', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:16:08');
INSERT INTO `exam_session_events` VALUES ('58', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:20:40');
INSERT INTO `exam_session_events` VALUES ('59', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:22:47');
INSERT INTO `exam_session_events` VALUES ('60', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:09');
INSERT INTO `exam_session_events` VALUES ('61', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:15');
INSERT INTO `exam_session_events` VALUES ('62', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:25');
INSERT INTO `exam_session_events` VALUES ('63', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:30:41');
INSERT INTO `exam_session_events` VALUES ('64', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:44:45');
INSERT INTO `exam_session_events` VALUES ('65', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:44:53');
INSERT INTO `exam_session_events` VALUES ('66', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:45:00');
INSERT INTO `exam_session_events` VALUES ('67', '36', 'demo_easy', '9vaaoid3lqv16hrrtiqe1gcaj5', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 11:45:02');
INSERT INTO `exam_session_events` VALUES ('68', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:44:57');
INSERT INTO `exam_session_events` VALUES ('69', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:44:59');
INSERT INTO `exam_session_events` VALUES ('70', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:45:01');
INSERT INTO `exam_session_events` VALUES ('71', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 01:45:04');
INSERT INTO `exam_session_events` VALUES ('72', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:08:05');
INSERT INTO `exam_session_events` VALUES ('73', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:08:07');
INSERT INTO `exam_session_events` VALUES ('74', '36', '27', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:08:16');
INSERT INTO `exam_session_events` VALUES ('75', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:29:08');
INSERT INTO `exam_session_events` VALUES ('76', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:29:12');
INSERT INTO `exam_session_events` VALUES ('77', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:29:16');
INSERT INTO `exam_session_events` VALUES ('78', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:03');
INSERT INTO `exam_session_events` VALUES ('79', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:07');
INSERT INTO `exam_session_events` VALUES ('80', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:22');
INSERT INTO `exam_session_events` VALUES ('81', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 02:50:30');
INSERT INTO `exam_session_events` VALUES ('82', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:11:05');
INSERT INTO `exam_session_events` VALUES ('83', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:11:09');
INSERT INTO `exam_session_events` VALUES ('84', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:32:30');
INSERT INTO `exam_session_events` VALUES ('85', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:32:33');
INSERT INTO `exam_session_events` VALUES ('86', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:36:41');
INSERT INTO `exam_session_events` VALUES ('87', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:36:43');
INSERT INTO `exam_session_events` VALUES ('88', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:36:48');
INSERT INTO `exam_session_events` VALUES ('89', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:37:02');
INSERT INTO `exam_session_events` VALUES ('90', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 03:37:03');
INSERT INTO `exam_session_events` VALUES ('91', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:05');
INSERT INTO `exam_session_events` VALUES ('92', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:08');
INSERT INTO `exam_session_events` VALUES ('93', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:15');
INSERT INTO `exam_session_events` VALUES ('94', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 07:47:17');
INSERT INTO `exam_session_events` VALUES ('95', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:01:16');
INSERT INTO `exam_session_events` VALUES ('96', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:01:36');
INSERT INTO `exam_session_events` VALUES ('97', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:04:14');
INSERT INTO `exam_session_events` VALUES ('98', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:04:17');
INSERT INTO `exam_session_events` VALUES ('99', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:04:19');
INSERT INTO `exam_session_events` VALUES ('100', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:53:16');
INSERT INTO `exam_session_events` VALUES ('101', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:53:17');
INSERT INTO `exam_session_events` VALUES ('102', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:20');
INSERT INTO `exam_session_events` VALUES ('103', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:24');
INSERT INTO `exam_session_events` VALUES ('104', '36', 'demo_easy', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:26');
INSERT INTO `exam_session_events` VALUES ('105', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:36');
INSERT INTO `exam_session_events` VALUES ('106', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:37');
INSERT INTO `exam_session_events` VALUES ('107', '36', '28', '9cdv3aq74uubo0t4g48447pcbf', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:59:43');
INSERT INTO `exam_session_events` VALUES ('108', '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:37:52');
INSERT INTO `exam_session_events` VALUES ('109', '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:37:55');
INSERT INTO `exam_session_events` VALUES ('110', '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:38:04');
INSERT INTO `exam_session_events` VALUES ('111', '36', '34', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:40:38');
INSERT INTO `exam_session_events` VALUES ('112', '36', '34', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:40:40');
INSERT INTO `exam_session_events` VALUES ('113', '36', '35', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:10');
INSERT INTO `exam_session_events` VALUES ('114', '36', '35', '6oa5i34jghi5gt63igtqare58q', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:13');
INSERT INTO `exam_session_events` VALUES ('115', '36', '35', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:24');
INSERT INTO `exam_session_events` VALUES ('116', '36', '35', '6oa5i34jghi5gt63igtqare58q', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:31');
INSERT INTO `exam_session_events` VALUES ('117', '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'beforeunload_attempt', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:23:04');
INSERT INTO `exam_session_events` VALUES ('118', '36', 'demo_easy', '6oa5i34jghi5gt63igtqare58q', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:23:09');
INSERT INTO `exam_session_events` VALUES ('119', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:40:42');
INSERT INTO `exam_session_events` VALUES ('120', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:40:51');
INSERT INTO `exam_session_events` VALUES ('121', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:41:06');
INSERT INTO `exam_session_events` VALUES ('122', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:41:34');
INSERT INTO `exam_session_events` VALUES ('123', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:41:45');
INSERT INTO `exam_session_events` VALUES ('124', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:01');
INSERT INTO `exam_session_events` VALUES ('125', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:12');
INSERT INTO `exam_session_events` VALUES ('126', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:29');
INSERT INTO `exam_session_events` VALUES ('127', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:42:59');
INSERT INTO `exam_session_events` VALUES ('128', '36', '37', 'uo24bluhij1550g5a1q76a3pir', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:43:15');
INSERT INTO `exam_session_events` VALUES ('129', '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:33');
INSERT INTO `exam_session_events` VALUES ('130', '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'shortcut_blocked', '{\"key\":\"escape\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:37');
INSERT INTO `exam_session_events` VALUES ('131', '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:44');
INSERT INTO `exam_session_events` VALUES ('132', '36', '26', 'plrqsn4s6ejf4lam4vemgheehe', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 11:48:58');
INSERT INTO `exam_session_events` VALUES ('133', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:00:21');
INSERT INTO `exam_session_events` VALUES ('134', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:06:16');
INSERT INTO `exam_session_events` VALUES ('135', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:11:08');
INSERT INTO `exam_session_events` VALUES ('136', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:11:09');
INSERT INTO `exam_session_events` VALUES ('137', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:11:35');
INSERT INTO `exam_session_events` VALUES ('138', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:12:30');
INSERT INTO `exam_session_events` VALUES ('139', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:25:50');
INSERT INTO `exam_session_events` VALUES ('140', '36', '49', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:27:54');
INSERT INTO `exam_session_events` VALUES ('141', '36', '52', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 12:44:37');
INSERT INTO `exam_session_events` VALUES ('142', '36', '52', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:04:06');
INSERT INTO `exam_session_events` VALUES ('143', '36', '52', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:04:24');
INSERT INTO `exam_session_events` VALUES ('144', '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:32:19');
INSERT INTO `exam_session_events` VALUES ('145', '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:32:56');
INSERT INTO `exam_session_events` VALUES ('146', '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:33:19');
INSERT INTO `exam_session_events` VALUES ('147', '36', '53', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:40:05');
INSERT INTO `exam_session_events` VALUES ('148', '36', '53', 'sess_80e3145545b99dbc', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:40:09');
INSERT INTO `exam_session_events` VALUES ('149', '36', '54', 'sess_e9fa1a3179a83b51', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:41:49');
INSERT INTO `exam_session_events` VALUES ('150', '36', '54', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:41:51');
INSERT INTO `exam_session_events` VALUES ('151', '36', '55', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:47:02');
INSERT INTO `exam_session_events` VALUES ('152', '36', '55', 'sess_e7a6fcd089252947', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:47:18');
INSERT INTO `exam_session_events` VALUES ('153', '36', '55', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 13:47:21');
INSERT INTO `exam_session_events` VALUES ('154', '36', '57', 'sess_c9ec25631f859e36', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 15:30:16');
INSERT INTO `exam_session_events` VALUES ('155', '36', '57', 'imfk938mm1ict8pq2lva9t8l7l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 15:30:18');
INSERT INTO `exam_session_events` VALUES ('156', '36', '58', 'ji2ni4ove1e5qir7uitr2bc38l', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:51:06');
INSERT INTO `exam_session_events` VALUES ('157', '36', '58', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:51:34');
INSERT INTO `exam_session_events` VALUES ('158', '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:52:11');
INSERT INTO `exam_session_events` VALUES ('159', '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'fullscreen_exit', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:52:50');
INSERT INTO `exam_session_events` VALUES ('160', '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'shortcut_blocked', '{\"key\":\"f11\",\"ctrl\":false,\"shift\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:52:54');
INSERT INTO `exam_session_events` VALUES ('161', '36', '56', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:53:23');
INSERT INTO `exam_session_events` VALUES ('162', '36', '56', 'sess_79d477333a518ce5', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 16:53:35');
INSERT INTO `exam_session_events` VALUES ('163', '36', '59', 'ji2ni4ove1e5qir7uitr2bc38l', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 18:34:37');
INSERT INTO `exam_session_events` VALUES ('164', '36', '59', 'sess_5181bc26328a6955', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 18:34:40');
INSERT INTO `exam_session_events` VALUES ('165', '36', '64', 'sess_9a67cdcc007d1e08', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 16:21:17');
INSERT INTO `exam_session_events` VALUES ('166', '36', '64', 'm3v7a0f8lb5f6cvla554vn6m11', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 16:21:20');
INSERT INTO `exam_session_events` VALUES ('167', '36', '65', 'sess_56994a776aedaecf', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:17:14');
INSERT INTO `exam_session_events` VALUES ('168', '36', '66', 'm2pnuo2qsslsd1fovk2b1jncfc', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:19:29');
INSERT INTO `exam_session_events` VALUES ('169', '36', '66', 'sess_57b267fd58f1d117', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 21:19:33');
INSERT INTO `exam_session_events` VALUES ('170', '36', '67', 'jrkkvcafgo5lna5erhfri2ldq3', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 23:44:02');
INSERT INTO `exam_session_events` VALUES ('171', '36', '67', 'sess_69d1c9386a27d495', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 23:44:07');
INSERT INTO `exam_session_events` VALUES ('172', '36', '68', '20as9rm7bdih0spj20okgdaq3s', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 00:12:19');
INSERT INTO `exam_session_events` VALUES ('173', '36', '69', '5ofjg88g7b7r7q8q66miq0526q', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 16:13:13');
INSERT INTO `exam_session_events` VALUES ('174', '36', '69', '5ofjg88g7b7r7q8q66miq0526q', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 16:14:14');
INSERT INTO `exam_session_events` VALUES ('175', '36', '69', 'sess_cb9c916524e026fa', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 16:14:20');
INSERT INTO `exam_session_events` VALUES ('176', '36', '70', 'sess_400247b57123053a', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 14:17:28');
INSERT INTO `exam_session_events` VALUES ('177', '36', '71', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:02:28');
INSERT INTO `exam_session_events` VALUES ('178', '36', '71', 'sess_1686d38c39a935ef', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:02:35');
INSERT INTO `exam_session_events` VALUES ('179', '36', '71', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"visibility\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:02:37');
INSERT INTO `exam_session_events` VALUES ('180', '36', '72', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:05:57');
INSERT INTO `exam_session_events` VALUES ('181', '36', '72', 'sess_c68786d02f3b94f2', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:06:01');
INSERT INTO `exam_session_events` VALUES ('182', '36', '72', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"visibility\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:06:03');
INSERT INTO `exam_session_events` VALUES ('183', '36', '73', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:21:01');
INSERT INTO `exam_session_events` VALUES ('184', '36', '73', '1', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:21:01');
INSERT INTO `exam_session_events` VALUES ('185', '36', '73', '1', 'terminated_focus_loss', '{\"reason\":\"window lost focus\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:21:03');
INSERT INTO `exam_session_events` VALUES ('186', '36', '73', '1', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:21:05');
INSERT INTO `exam_session_events` VALUES ('187', '36', '73', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"visibility\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:21:06');
INSERT INTO `exam_session_events` VALUES ('188', '36', '74', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:27:52');
INSERT INTO `exam_session_events` VALUES ('189', '36', '74', '2', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:27:52');
INSERT INTO `exam_session_events` VALUES ('190', '36', '74', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:27:56');
INSERT INTO `exam_session_events` VALUES ('191', '36', '74', '2', 'terminated_focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:27:56');
INSERT INTO `exam_session_events` VALUES ('192', '36', '74', '2', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:29:04');
INSERT INTO `exam_session_events` VALUES ('193', '36', '74', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":3,\"type\":\"focus_loss\",\"source\":\"visibility\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:29:06');
INSERT INTO `exam_session_events` VALUES ('194', '36', '74', '2hdi0treum122rjqnv546u6m0g', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:29:06');
INSERT INTO `exam_session_events` VALUES ('195', '36', '75', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:49:43');
INSERT INTO `exam_session_events` VALUES ('196', '36', '75', '3', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:49:43');
INSERT INTO `exam_session_events` VALUES ('197', '36', '75', '3', 'terminated_focus_loss', '{\"reason\":\"window lost focus\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:49:46');
INSERT INTO `exam_session_events` VALUES ('198', '36', '75', '3', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:49:58');
INSERT INTO `exam_session_events` VALUES ('199', '36', '75', '2hdi0treum122rjqnv546u6m0g', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"visibility\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 20:49:59');
INSERT INTO `exam_session_events` VALUES ('200', '36', '78', '1j2h8vbpdr2cs4n7u09vsdhj4o', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:28:52');
INSERT INTO `exam_session_events` VALUES ('201', '36', '78', '4', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:28:52');
INSERT INTO `exam_session_events` VALUES ('202', '36', '78', '4', 'terminated_focus_loss', '{\"reason\":\"window lost focus\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:28:54');
INSERT INTO `exam_session_events` VALUES ('203', '36', '78', '1j2h8vbpdr2cs4n7u09vsdhj4o', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:28:57');
INSERT INTO `exam_session_events` VALUES ('204', '36', '78', '1j2h8vbpdr2cs4n7u09vsdhj4o', 'violation', '{\"count\":3,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:29:01');
INSERT INTO `exam_session_events` VALUES ('205', '36', '78', '1j2h8vbpdr2cs4n7u09vsdhj4o', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:29:01');
INSERT INTO `exam_session_events` VALUES ('206', '36', '78', '4', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 15:29:04');
INSERT INTO `exam_session_events` VALUES ('207', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 10:58:16');
INSERT INTO `exam_session_events` VALUES ('208', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 10:58:19');
INSERT INTO `exam_session_events` VALUES ('209', '36', '86', '5', 'focus_loss', '{\"reason\":\"window lost focus\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 10:58:21');
INSERT INTO `exam_session_events` VALUES ('210', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 10:58:32');
INSERT INTO `exam_session_events` VALUES ('211', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'violation', '{\"count\":3,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 10:58:32');
INSERT INTO `exam_session_events` VALUES ('212', '36', '86', '5', 'terminated_focus_loss', '{\"reason\":\"window lost focus\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 10:58:34');
INSERT INTO `exam_session_events` VALUES ('213', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 11:00:44');
INSERT INTO `exam_session_events` VALUES ('214', '36', '86', '5', 'focus_loss', '{\"reason\":\"window lost focus\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 11:00:46');
INSERT INTO `exam_session_events` VALUES ('215', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 11:00:49');
INSERT INTO `exam_session_events` VALUES ('216', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 11:00:52');
INSERT INTO `exam_session_events` VALUES ('217', '36', '86', 'qer4jqp8l17bca8djp3me6d454', 'violation', '{\"count\":3,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 11:00:52');
INSERT INTO `exam_session_events` VALUES ('218', '36', '86', '5', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 11:00:54');
INSERT INTO `exam_session_events` VALUES ('219', '36', '1', '831d8an7imo9ivn61bvsgr8an0', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:44:33');
INSERT INTO `exam_session_events` VALUES ('220', '36', '1', '', 'focus_loss', '{\"reason\":\"window lost focus\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:44:35');
INSERT INTO `exam_session_events` VALUES ('221', '36', '1', '831d8an7imo9ivn61bvsgr8an0', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:44:40');
INSERT INTO `exam_session_events` VALUES ('222', '36', '1', '', 'terminated_focus_loss', '{\"reason\":\"window lost focus\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:44:43');
INSERT INTO `exam_session_events` VALUES ('223', '36', '1', '831d8an7imo9ivn61bvsgr8an0', 'terminated_focus_loss', '[]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:44:53');
INSERT INTO `exam_session_events` VALUES ('224', '36', '1', '831d8an7imo9ivn61bvsgr8an0', 'violation', '{\"count\":3,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:44:53');
INSERT INTO `exam_session_events` VALUES ('225', '36', '1', '831d8an7imo9ivn61bvsgr8an0', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:50:43');
INSERT INTO `exam_session_events` VALUES ('226', '36', '1', '', 'focus_loss', '{\"reason\":\"window lost focus\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:50:45');
INSERT INTO `exam_session_events` VALUES ('227', '36', '1', '831d8an7imo9ivn61bvsgr8an0', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-16 01:50:58');
INSERT INTO `exam_session_events` VALUES ('228', '36', '3', '9cqlgj8u6bnqp0228rud7bsodi', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"blur\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-17 19:18:14');
INSERT INTO `exam_session_events` VALUES ('229', '36', '3', '1', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-17 19:18:14');
INSERT INTO `exam_session_events` VALUES ('230', '36', '3', '1', 'terminated_focus_loss', '{\"reason\":\"window lost focus\",\"count\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-17 19:18:16');
INSERT INTO `exam_session_events` VALUES ('231', '36', '3', '1', 'auto_submit_termination', '{\"reason\":\"policy_violation_termination\",\"termination\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-17 19:18:18');
INSERT INTO `exam_session_events` VALUES ('232', '36', '3', '9cqlgj8u6bnqp0228rud7bsodi', 'violation', '{\"count\":2,\"type\":\"focus_loss\",\"source\":\"visibility\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-17 19:18:20');
INSERT INTO `exam_session_events` VALUES ('233', '36', '13', '2', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-06 16:00:40');
INSERT INTO `exam_session_events` VALUES ('234', '36', '13', 'ipils20ndds7mduf9hfhq398ou', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"visibility\",\"screenshot\":null}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-06 16:00:40');
INSERT INTO `exam_session_events` VALUES ('235', '36', '24', 'nvq58e45a7f3bml43t6t6u495o', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"visibility\",\"screenshot\":null}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 07:37:46');
INSERT INTO `exam_session_events` VALUES ('236', '36', '24', '6', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 07:37:46');
INSERT INTO `exam_session_events` VALUES ('237', '36', '27', '7', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 18:10:16');
INSERT INTO `exam_session_events` VALUES ('238', '36', '27', 'l8ulruiksg51ois5vnp59hhrci', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"visibility\",\"screenshot\":null}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 18:10:17');
INSERT INTO `exam_session_events` VALUES ('239', '36', '28', '8', 'focus_loss', '{\"reason\":\"tab switch \\/ window hidden\",\"count\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 18:25:58');
INSERT INTO `exam_session_events` VALUES ('240', '36', '28', 'nkct5c90ll99uo4joa105lv7gt', 'violation', '{\"count\":1,\"type\":\"focus_loss\",\"source\":\"visibility\",\"screenshot\":null}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 18:25:58');


-- Table structure for table `exam_session_locks`
DROP TABLE IF EXISTS `exam_session_locks`;
CREATE TABLE `exam_session_locks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `exam_id` varchar(64) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `device_id` varchar(128) NOT NULL,
  `ip` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_seen` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_exam` (`user_id`,`exam_id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_session_locks`
INSERT INTO `exam_session_locks` VALUES ('1', '36', 'mock-1', 'sess_149c77fc1e345a6b', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-30 02:14:17', '2025-08-29 08:41:37', '2025-08-30 02:14:47', '0');
INSERT INTO `exam_session_locks` VALUES ('2', '36', 'demo', 'sess_e09df4b4d4bf6521', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-10-07 12:20:18', '2025-08-30 04:19:32', '2025-10-07 12:20:48', '0');
INSERT INTO `exam_session_locks` VALUES ('3', '36', 'mock-11', 'sess_915d74ca2ba8f9fd', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-31 07:07:27', '2025-08-31 07:07:25', '2025-08-31 07:07:57', '0');
INSERT INTO `exam_session_locks` VALUES ('4', '36', '8', 'sess_75af3740f7e95be1', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 03:25:10', '2025-09-03 03:14:25', '2025-09-03 03:25:40', '0');
INSERT INTO `exam_session_locks` VALUES ('5', '36', '6', 'sess_90ac32e2c158a8e6', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 13:56:26', '2025-09-03 03:25:31', '2025-09-07 13:56:56', '0');
INSERT INTO `exam_session_locks` VALUES ('6', '36', '9', 'sess_f3a1777444d2d476', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 03:33:03', '2025-09-03 03:25:42', '2025-09-03 03:33:33', '0');
INSERT INTO `exam_session_locks` VALUES ('7', '36', '10', 'sess_d70578d4d9157d00', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 04:16:31', '2025-09-03 04:15:49', '2025-09-03 04:17:01', '0');
INSERT INTO `exam_session_locks` VALUES ('8', '36', '11', 'sess_49b6a95dfec0d1cb', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-03 16:55:46', '2025-09-03 16:55:04', '2025-09-03 16:56:16', '0');
INSERT INTO `exam_session_locks` VALUES ('9', '36', '12', 'sess_2ea2c9723d2b2a99', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-04 04:48:27', '2025-09-04 04:47:45', '2025-09-04 04:48:57', '0');
INSERT INTO `exam_session_locks` VALUES ('10', '36', '14', 'sess_69bf931e7b43b3e7', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-04 05:10:16', '2025-09-04 05:09:14', '2025-09-04 05:10:46', '0');
INSERT INTO `exam_session_locks` VALUES ('11', '36', '13', '2', 'efe3147a-32ed-4d16-8203-0ca5febe780e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-06 09:00:39', '2025-09-07 03:03:40', '2026-01-06 09:01:09', '0');
INSERT INTO `exam_session_locks` VALUES ('12', '36', '15', 'sess_555ab84c9bd90c56', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 05:06:48', '2025-09-07 05:05:47', '2025-09-07 05:07:18', '0');
INSERT INTO `exam_session_locks` VALUES ('13', '36', '16', 'sess_bded121dbaeeae84', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 05:48:39', '2025-09-07 08:28:02', '2025-09-08 05:49:09', '0');
INSERT INTO `exam_session_locks` VALUES ('14', '36', '17', 'sess_b5489ad2221ebc62', '737e0121-edfb-4655-a2a7-8e0bae59f7a4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36', '2025-09-10 06:19:58', '2025-09-08 05:49:55', '2025-09-10 06:20:28', '0');
INSERT INTO `exam_session_locks` VALUES ('15', '36', '18', 'sess_ca9c5e7d7bcba2b7', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', '2025-09-23 05:29:43', '2025-09-10 06:21:00', '2025-09-23 05:30:13', '0');
INSERT INTO `exam_session_locks` VALUES ('16', '36', '19', 'sess_ce7ef0b7a087a826', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-19 03:10:15', '2025-09-19 03:09:33', '2025-09-19 03:10:45', '0');
INSERT INTO `exam_session_locks` VALUES ('17', '36', '20', 'sess_fe95851e13d6c546', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-20 11:05:04', '2025-09-20 11:05:02', '2025-09-20 11:05:34', '0');
INSERT INTO `exam_session_locks` VALUES ('18', '36', 'demo_easy', 'sess_1a87de5cc8575f81', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 09:22:49', '2025-11-13 04:15:14', '2025-11-19 09:23:19', '0');
INSERT INTO `exam_session_locks` VALUES ('19', '36', '27', '7', '6dcf307b-0fe1-44e6-bd44-76eb9e4dac45', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 11:10:08', '2025-11-18 18:44:52', '2026-01-29 11:10:38', '0');
INSERT INTO `exam_session_locks` VALUES ('20', '36', '28', '8', 'ed06c7d4-c8b4-4852-a538-7eca3331769f', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 11:25:47', '2025-11-19 01:03:41', '2026-01-29 11:26:17', '0');
INSERT INTO `exam_session_locks` VALUES ('21', '36', '34', 'sess_ea16a2d7e0205ee2', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 08:40:36', '2025-11-19 08:40:13', '2025-11-19 08:41:06', '0');
INSERT INTO `exam_session_locks` VALUES ('22', '36', '35', 'sess_d6df33c4e2c057aa', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 09:22:33', '2025-11-19 09:16:51', '2025-11-19 09:23:03', '0');
INSERT INTO `exam_session_locks` VALUES ('23', '36', '37', 'sess_852c3e5a6e891af4', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 04:43:07', '2025-11-20 04:40:32', '2025-11-20 04:43:37', '0');
INSERT INTO `exam_session_locks` VALUES ('24', '36', '26', 'sess_de03efdf3d04b23f', '1bd99f6f-bdaf-4e98-94ff-cdfbf23cd3d3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-11-26 04:51:16', '2025-11-26 04:48:28', '2025-11-26 04:51:46', '0');
INSERT INTO `exam_session_locks` VALUES ('25', '36', '49', 'sess_c79652471e5f60c8', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 05:27:44', '2025-11-26 05:00:10', '2025-11-26 05:28:14', '0');
INSERT INTO `exam_session_locks` VALUES ('26', '36', '52', 'sess_54c9aa4bedce23b4', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:18:38', '2025-11-26 05:44:25', '2025-11-26 06:19:08', '0');
INSERT INTO `exam_session_locks` VALUES ('27', '36', '53', 'sess_80e3145545b99dbc', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:39:53', '2025-11-26 06:32:10', '2025-11-26 06:40:23', '0');
INSERT INTO `exam_session_locks` VALUES ('28', '36', '54', 'sess_e9fa1a3179a83b51', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:41:42', '2025-11-26 06:41:40', '2025-11-26 06:42:12', '0');
INSERT INTO `exam_session_locks` VALUES ('29', '36', '55', 'sess_e7a6fcd089252947', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 06:47:10', '2025-11-26 06:46:49', '2025-11-26 06:47:40', '0');
INSERT INTO `exam_session_locks` VALUES ('30', '36', '57', 'sess_c9ec25631f859e36', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:30:09', '2025-11-26 08:30:08', '2025-11-26 08:30:39', '0');
INSERT INTO `exam_session_locks` VALUES ('31', '36', '58', 'sess_1b30355ab5ccde6b', '2aef0dc8-55cd-42a2-9466-8a3b4740186e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:51:35', '2025-11-26 09:50:12', '2025-11-26 09:52:05', '0');
INSERT INTO `exam_session_locks` VALUES ('32', '36', '56', 'sess_79d477333a518ce5', '2aef0dc8-55cd-42a2-9466-8a3b4740186e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:53:29', '2025-11-26 09:52:00', '2025-11-26 09:53:59', '0');
INSERT INTO `exam_session_locks` VALUES ('33', '36', '59', 'sess_5181bc26328a6955', '2aef0dc8-55cd-42a2-9466-8a3b4740186e', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 11:34:25', '2025-11-26 11:34:24', '2025-11-26 11:34:55', '0');
INSERT INTO `exam_session_locks` VALUES ('34', '36', '60', 'sess_d3a653a02f3618d4', 'd7cdba41-aa88-4043-b5df-9e5414b2fc91', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 01:07:27', '2025-11-27 01:07:02', '2025-11-27 01:07:57', '0');
INSERT INTO `exam_session_locks` VALUES ('35', '36', '63', 'sess_4ab5dbe4139534cb', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 09:03:59', '2025-11-27 09:03:37', '2025-11-27 09:04:29', '0');
INSERT INTO `exam_session_locks` VALUES ('36', '36', '64', 'sess_9a67cdcc007d1e08', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 09:21:09', '2025-11-27 09:20:26', '2025-11-27 09:21:39', '0');
INSERT INTO `exam_session_locks` VALUES ('37', '36', '65', 'sess_56994a776aedaecf', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 14:17:00', '2025-11-27 14:16:18', '2025-11-27 14:17:30', '0');
INSERT INTO `exam_session_locks` VALUES ('38', '36', '66', 'sess_57b267fd58f1d117', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 14:19:22', '2025-11-27 14:19:18', '2025-11-27 14:19:52', '0');
INSERT INTO `exam_session_locks` VALUES ('39', '36', '67', 'sess_69d1c9386a27d495', 'f85d0a07-688b-479b-945b-d46e0d74295b', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 16:43:54', '2025-11-27 16:43:33', '2025-11-27 16:44:24', '0');
INSERT INTO `exam_session_locks` VALUES ('40', '36', '68', 'sess_942d46ba0c0f7689', 'f85d0a07-688b-479b-945b-d46e0d74295b', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 17:12:15', '2025-11-27 17:11:54', '2025-11-27 17:12:45', '1');
INSERT INTO `exam_session_locks` VALUES ('41', '36', '69', 'sess_cb9c916524e026fa', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 09:14:07', '2025-11-28 09:12:36', '2025-11-28 09:14:37', '0');
INSERT INTO `exam_session_locks` VALUES ('42', '36', '70', 'sess_400247b57123053a', '71ccf2c3-906c-4206-b039-e60eab94b21c', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 07:17:24', '2025-12-01 07:17:01', '2025-12-01 07:17:54', '0');
INSERT INTO `exam_session_locks` VALUES ('43', '36', '71', 'sess_1686d38c39a935ef', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 13:02:27', '2025-12-09 13:02:26', '2025-12-09 13:02:57', '0');
INSERT INTO `exam_session_locks` VALUES ('44', '36', '72', 'sess_c68786d02f3b94f2', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 13:05:56', '2025-12-09 13:05:55', '2025-12-09 13:06:26', '0');
INSERT INTO `exam_session_locks` VALUES ('45', '36', '73', '1', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 13:20:59', '2025-12-09 13:20:56', '2025-12-09 13:21:29', '0');
INSERT INTO `exam_session_locks` VALUES ('46', '36', '74', '2', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 13:28:51', '2025-12-09 13:27:49', '2025-12-09 13:29:21', '0');
INSERT INTO `exam_session_locks` VALUES ('47', '36', '75', '3', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-09 13:49:41', '2025-12-09 13:49:40', '2025-12-09 13:50:11', '0');
INSERT INTO `exam_session_locks` VALUES ('48', '36', '78', '4', '5da2dbdf-8265-45fc-b7e9-1d0385b48e9a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0', '2025-12-10 08:28:50', '2025-12-10 08:28:49', '2025-12-10 08:29:20', '0');
INSERT INTO `exam_session_locks` VALUES ('49', '36', '86', '5', '1bd99f6f-bdaf-4e98-94ff-cdfbf23cd3d3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Trae/1.104.3 Chrome/138.0.7204.251 Electron/37.6.1 Safari/537.36', '2025-12-12 04:00:41', '2025-12-12 03:58:13', '2025-12-12 04:01:11', '0');
INSERT INTO `exam_session_locks` VALUES ('50', '36', '3', '1', '86c124aa-1549-4cc2-8fbb-587e20ba8af7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-17 12:18:11', '2025-12-17 12:18:09', '2025-12-17 12:18:41', '0');
INSERT INTO `exam_session_locks` VALUES ('51', '36', '21', '3', '8313af11-654d-4f95-b720-533dbbeec4e0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-21 07:31:12', '2026-01-21 07:31:10', '2026-01-21 07:31:42', '1');
INSERT INTO `exam_session_locks` VALUES ('52', '36', '24', '6', '48e52e93-8fd1-448a-aca1-1b8bce9cb873', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-29 00:37:33', '2026-01-29 00:37:31', '2026-01-29 00:38:03', '0');


-- Table structure for table `exam_session_metrics`
DROP TABLE IF EXISTS `exam_session_metrics`;
CREATE TABLE `exam_session_metrics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` bigint(20) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned DEFAULT NULL,
  `difficulty` enum('easy','medium','hard','expert') NOT NULL,
  `window_index` int(11) NOT NULL DEFAULT 0,
  `answers_count` int(11) NOT NULL DEFAULT 0,
  `passed_count` int(11) NOT NULL DEFAULT 0,
  `pass_rate` decimal(5,2) GENERATED ALWAYS AS (case when `answers_count` > 0 then `passed_count` / `answers_count` * 100 else 0 end) VIRTUAL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_session_difficulty_window` (`session_id`,`difficulty`,`window_index`),
  KEY `idx_session_metrics_session` (`session_id`),
  KEY `idx_session_metrics_exam` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_session_metrics`


-- Table structure for table `exam_session_states`
DROP TABLE IF EXISTS `exam_session_states`;
CREATE TABLE `exam_session_states` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_exam` (`user_id`,`exam_id`),
  KEY `fk_session_flow` (`flow_id`),
  KEY `idx_ess_user_stats_v2` (`user_id`,`status`,`score_percent`),
  CONSTRAINT `fk_session_flow` FOREIGN KEY (`flow_id`) REFERENCES `exam_adaptive_flows` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_session_states`
INSERT INTO `exam_session_states` VALUES ('1', '36', '3', '1', '[]', '0', NULL, NULL, NULL, '2025-12-17 13:18:08', 'submitted', '0', '2025-12-17 19:18:18', '2025-12-17 12:18:08', '2025-12-17 19:18:18');
INSERT INTO `exam_session_states` VALUES ('3', '36', '13', '2', '{\"215\":{\"answer\":[\"A\"],\"timeSpent\":3,\"answeredAt\":\"2026-01-06T08:00:33.049Z\"},\"216\":{\"answer\":[\"B\"],\"timeSpent\":9,\"answeredAt\":\"2026-01-06T08:00:28.566Z\"}}', '0', NULL, NULL, NULL, '2026-01-06 10:00:17', 'submitted', '0', '2026-01-06 16:00:38', '2026-01-06 09:00:17', '2026-01-06 16:00:38');
INSERT INTO `exam_session_states` VALUES ('5', '36', '21', '3', NULL, NULL, NULL, NULL, NULL, '2026-01-21 18:17:32', NULL, '0', NULL, '2026-01-21 07:31:09', '2026-01-21 17:55:38');
INSERT INTO `exam_session_states` VALUES ('6', '36', '23', '4', NULL, NULL, NULL, NULL, NULL, '2026-01-22 01:54:41', NULL, '0', NULL, '2026-01-21 17:58:18', '2026-01-22 00:54:41');
INSERT INTO `exam_session_states` VALUES ('7', '36', '24', '6', '{\"243\":{\"answer\":[\"C\"],\"timeSpent\":4,\"answeredAt\":\"2026-01-28T23:37:37.931Z\"}}', '0', NULL, NULL, NULL, '2026-01-29 01:37:30', 'submitted', '0', '2026-01-29 07:37:44', '2026-01-29 00:37:30', '2026-01-29 07:37:44');
INSERT INTO `exam_session_states` VALUES ('9', '36', '27', '7', '{\"246\":{\"answer\":[\"B\"],\"timeSpent\":0,\"answeredAt\":\"2026-01-29T10:10:11.013Z\"},\"247\":{\"answer\":[\"A\"],\"timeSpent\":0,\"answeredAt\":\"2026-01-29T10:10:13.321Z\"}}', '50', NULL, NULL, NULL, '2026-01-29 12:10:06', 'submitted', '0', '2026-01-29 18:10:15', '2026-01-29 11:10:06', '2026-01-29 18:10:15');
INSERT INTO `exam_session_states` VALUES ('11', '36', '28', '8', '{\"248\":{\"answer\":[\"B\"],\"timeSpent\":0,\"answeredAt\":\"2026-01-29T10:25:53.338Z\"}}', '0', NULL, NULL, NULL, '2026-01-29 12:25:41', 'submitted', '0', '2026-01-29 18:25:56', '2026-01-29 11:25:41', '2026-01-29 18:25:56');


-- Table structure for table `exam_sessions`
DROP TABLE IF EXISTS `exam_sessions`;
CREATE TABLE `exam_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `current_question_id` int(11) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `status` enum('in_progress','completed','paused','terminated') NOT NULL,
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
  `time_spent_per_question` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`time_spent_per_question`)),
  `termination_reason` text DEFAULT NULL,
  `is_flagged` tinyint(1) DEFAULT 0,
  `connection_status` enum('offline','waiting','active','disconnected') DEFAULT 'offline',
  `last_heartbeat` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exam_id` (`exam_id`),
  KEY `fk_exam_sessions_question` (`current_question_id`),
  KEY `idx_exam_sessions_student` (`student_id`,`exam_id`),
  KEY `idx_exam_sessions_auto_stopped` (`auto_stopped`,`exam_id`),
  CONSTRAINT `exam_sessions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `fk_exam_sessions_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_exam_sessions_question` FOREIGN KEY (`current_question_id`) REFERENCES `exam_questions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_exam_sessions_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_sessions`


-- Table structure for table `exam_student_progress`
DROP TABLE IF EXISTS `exam_student_progress`;
CREATE TABLE `exam_student_progress` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(64) NOT NULL,
  `flow_id` int(11) NOT NULL,
  `current_level` int(11) NOT NULL DEFAULT 1,
  `status` enum('in_progress','failed','completed','blocked') NOT NULL DEFAULT 'in_progress',
  `last_attempt_at` datetime DEFAULT NULL,
  `next_eligible_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_student_flow` (`student_id`,`flow_id`)
) ENGINE=InnoDB AUTO_INCREMENT=400 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exam_student_progress`
INSERT INTO `exam_student_progress` VALUES ('1', 'S039694', '1', '1', 'blocked', '2025-08-31 06:09:00', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('3', 'S756743', '1', '4', 'completed', '2025-08-31 07:33:49', NULL);
INSERT INTO `exam_student_progress` VALUES ('8', 'S770479', '1', '1', 'blocked', '2025-08-31 07:27:30', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('10', 'S318400', '1', '1', 'blocked', '2025-08-31 07:32:00', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('12', 'S690781', '1', '4', 'completed', '2025-08-31 07:58:26', NULL);
INSERT INTO `exam_student_progress` VALUES ('17', 'S312583', '1', '4', 'completed', '2025-08-31 08:34:36', NULL);
INSERT INTO `exam_student_progress` VALUES ('22', 'S144478', '1', '1', 'blocked', '2025-08-31 06:26:57', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('24', 'S582387', '1', '1', 'blocked', '2025-08-31 06:42:26', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('26', 'S933286', '1', '1', 'blocked', '2025-08-31 06:24:01', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('28', 'S621975', '1', '1', 'blocked', '2025-08-31 08:32:40', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('30', 'S780771', '1', '4', 'completed', '2025-08-31 08:21:32', NULL);
INSERT INTO `exam_student_progress` VALUES ('35', 'S185168', '1', '4', 'completed', '2025-08-31 07:51:18', NULL);
INSERT INTO `exam_student_progress` VALUES ('40', 'S876474', '1', '4', 'completed', '2025-08-31 08:01:50', NULL);
INSERT INTO `exam_student_progress` VALUES ('45', 'S028969', '1', '4', 'completed', '2025-08-31 07:46:58', NULL);
INSERT INTO `exam_student_progress` VALUES ('50', 'S653690', '1', '2', 'blocked', '2025-08-31 06:56:50', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('53', 'S452072', '1', '4', 'completed', '2025-08-31 09:09:53', NULL);
INSERT INTO `exam_student_progress` VALUES ('58', 'S960292', '1', '4', 'completed', '2025-08-31 08:43:10', NULL);
INSERT INTO `exam_student_progress` VALUES ('63', 'S500244', '1', '4', 'completed', '2025-08-31 09:18:33', NULL);
INSERT INTO `exam_student_progress` VALUES ('68', 'S541737', '1', '4', 'completed', '2025-08-31 09:14:55', NULL);
INSERT INTO `exam_student_progress` VALUES ('73', 'S400424', '1', '4', 'completed', '2025-08-31 09:09:42', NULL);
INSERT INTO `exam_student_progress` VALUES ('78', 'S137367', '1', '1', 'blocked', '2025-08-31 06:05:46', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('80', 'S351139', '1', '2', 'blocked', '2025-08-31 06:15:25', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('83', 'S101009', '1', '4', 'completed', '2025-08-31 06:37:25', NULL);
INSERT INTO `exam_student_progress` VALUES ('88', 'S456673', '1', '4', 'completed', '2025-08-31 08:59:15', NULL);
INSERT INTO `exam_student_progress` VALUES ('93', 'S253276', '1', '4', 'completed', '2025-08-31 08:18:38', NULL);
INSERT INTO `exam_student_progress` VALUES ('98', 'S600085', '1', '1', 'blocked', '2025-08-31 05:50:06', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('100', 'S020966', '1', '4', 'completed', '2025-08-31 08:56:05', NULL);
INSERT INTO `exam_student_progress` VALUES ('105', 'S115416', '1', '1', 'blocked', '2025-08-31 08:17:27', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('107', 'S851004', '1', '4', 'completed', '2025-08-31 07:35:31', NULL);
INSERT INTO `exam_student_progress` VALUES ('112', 'S477878', '1', '4', 'completed', '2025-08-31 07:06:36', NULL);
INSERT INTO `exam_student_progress` VALUES ('117', 'S920054', '1', '1', 'blocked', '2025-08-31 08:01:26', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('119', 'S789513', '1', '4', 'completed', '2025-08-31 07:20:39', NULL);
INSERT INTO `exam_student_progress` VALUES ('124', 'S029502', '1', '3', 'blocked', '2025-08-31 07:04:33', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('128', 'S217541', '1', '4', 'completed', '2025-08-31 07:54:57', NULL);
INSERT INTO `exam_student_progress` VALUES ('133', 'S848585', '1', '1', 'blocked', '2025-08-31 07:47:59', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('135', 'S369129', '1', '4', 'completed', '2025-08-31 07:33:34', NULL);
INSERT INTO `exam_student_progress` VALUES ('140', 'S226690', '1', '1', 'blocked', '2025-08-31 08:04:51', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('142', 'S790495', '1', '4', 'completed', '2025-08-31 07:09:46', NULL);
INSERT INTO `exam_student_progress` VALUES ('147', 'S592748', '1', '4', 'completed', '2025-08-31 06:46:56', NULL);
INSERT INTO `exam_student_progress` VALUES ('152', 'S276878', '1', '4', 'completed', '2025-08-31 06:55:38', NULL);
INSERT INTO `exam_student_progress` VALUES ('157', 'S327114', '1', '4', 'completed', '2025-08-31 09:09:12', NULL);
INSERT INTO `exam_student_progress` VALUES ('162', 'S727649', '1', '4', 'completed', '2025-08-31 06:48:28', NULL);
INSERT INTO `exam_student_progress` VALUES ('167', 'S353981', '1', '4', 'completed', '2025-08-31 07:23:14', NULL);
INSERT INTO `exam_student_progress` VALUES ('172', 'S918015', '1', '2', 'blocked', '2025-08-31 07:05:30', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('175', 'S395332', '1', '2', 'blocked', '2025-08-31 06:08:45', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('178', 'S471461', '1', '2', 'blocked', '2025-08-31 07:36:02', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('181', 'S613694', '1', '1', 'blocked', '2025-08-31 08:41:13', '2025-09-07 05:30:05');
INSERT INTO `exam_student_progress` VALUES ('183', 'S420829', '1', '4', 'completed', '2025-08-31 07:54:46', NULL);
INSERT INTO `exam_student_progress` VALUES ('188', 'S605510', '1', '4', 'completed', '2025-08-31 08:01:40', NULL);
INSERT INTO `exam_student_progress` VALUES ('193', 'S547043', '1', '4', 'completed', '2025-08-31 08:01:33', NULL);
INSERT INTO `exam_student_progress` VALUES ('198', 'S781832', '1', '4', 'completed', '2025-08-31 07:55:53', NULL);
INSERT INTO `exam_student_progress` VALUES ('203', 'S316441', '1', '4', 'completed', '2025-08-31 07:06:26', NULL);
INSERT INTO `exam_student_progress` VALUES ('208', 'S405857', '1', '1', 'blocked', '2025-08-31 08:25:36', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('210', 'S065283', '1', '4', 'completed', '2025-08-31 08:45:40', NULL);
INSERT INTO `exam_student_progress` VALUES ('215', 'S823154', '1', '4', 'completed', '2025-08-31 06:38:54', NULL);
INSERT INTO `exam_student_progress` VALUES ('220', 'S427099', '1', '4', 'completed', '2025-08-31 06:41:47', NULL);
INSERT INTO `exam_student_progress` VALUES ('225', 'S839690', '1', '4', 'completed', '2025-08-31 07:20:35', NULL);
INSERT INTO `exam_student_progress` VALUES ('230', 'S764503', '1', '4', 'completed', '2025-08-31 08:02:05', NULL);
INSERT INTO `exam_student_progress` VALUES ('235', 'S758383', '1', '4', 'completed', '2025-08-31 08:11:22', NULL);
INSERT INTO `exam_student_progress` VALUES ('240', 'S621818', '1', '2', 'blocked', '2025-08-31 08:01:19', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('243', 'S021550', '1', '4', 'completed', '2025-08-31 06:40:10', NULL);
INSERT INTO `exam_student_progress` VALUES ('248', 'S133134', '1', '4', 'completed', '2025-08-31 07:36:46', NULL);
INSERT INTO `exam_student_progress` VALUES ('253', 'S481192', '1', '2', 'blocked', '2025-08-31 07:18:30', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('256', 'S800439', '1', '4', 'completed', '2025-08-31 07:50:30', NULL);
INSERT INTO `exam_student_progress` VALUES ('261', 'S638601', '1', '1', 'blocked', '2025-08-31 08:22:47', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('263', 'S350952', '1', '4', 'completed', '2025-08-31 07:46:31', NULL);
INSERT INTO `exam_student_progress` VALUES ('268', 'S054769', '1', '4', 'completed', '2025-08-31 07:40:09', NULL);
INSERT INTO `exam_student_progress` VALUES ('273', 'S383179', '1', '1', 'blocked', '2025-08-31 06:13:22', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('275', 'S264637', '1', '4', 'completed', '2025-08-31 08:47:36', NULL);
INSERT INTO `exam_student_progress` VALUES ('280', 'S304915', '1', '2', 'blocked', '2025-08-31 07:27:35', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('283', 'S343342', '1', '4', 'completed', '2025-08-31 07:18:29', NULL);
INSERT INTO `exam_student_progress` VALUES ('288', 'S815020', '1', '4', 'completed', '2025-08-31 07:38:43', NULL);
INSERT INTO `exam_student_progress` VALUES ('293', 'S963786', '1', '4', 'completed', '2025-08-31 07:21:50', NULL);
INSERT INTO `exam_student_progress` VALUES ('298', 'S282396', '1', '4', 'completed', '2025-08-31 08:26:37', NULL);
INSERT INTO `exam_student_progress` VALUES ('303', 'S893893', '1', '1', 'blocked', '2025-08-31 07:53:28', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('305', 'S693119', '1', '2', 'blocked', '2025-08-31 06:50:02', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('308', 'S083147', '1', '1', 'blocked', '2025-08-31 08:09:34', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('310', 'S558532', '1', '1', 'blocked', '2025-08-31 07:43:36', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('312', 'S777295', '1', '2', 'blocked', '2025-08-31 08:46:14', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('315', 'S851975', '1', '1', 'blocked', '2025-08-31 07:19:35', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('317', 'S229837', '1', '4', 'completed', '2025-08-31 08:27:36', NULL);
INSERT INTO `exam_student_progress` VALUES ('322', 'S315582', '1', '1', 'blocked', '2025-08-31 08:27:25', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('324', 'S075525', '1', '4', 'completed', '2025-08-31 09:22:47', NULL);
INSERT INTO `exam_student_progress` VALUES ('329', 'S765054', '1', '1', 'blocked', '2025-08-31 08:21:54', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('331', 'S856591', '1', '4', 'completed', '2025-08-31 07:02:37', NULL);
INSERT INTO `exam_student_progress` VALUES ('336', 'S201690', '1', '1', 'blocked', '2025-08-31 06:04:11', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('338', 'S794559', '1', '4', 'completed', '2025-08-31 08:26:58', NULL);
INSERT INTO `exam_student_progress` VALUES ('343', 'S702408', '1', '4', 'completed', '2025-08-31 07:25:55', NULL);
INSERT INTO `exam_student_progress` VALUES ('348', 'S736008', '1', '4', 'completed', '2025-08-31 08:15:57', NULL);
INSERT INTO `exam_student_progress` VALUES ('353', 'S755651', '1', '1', 'blocked', '2025-08-31 06:10:27', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('355', 'S405714', '1', '1', 'blocked', '2025-08-31 06:10:04', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('357', 'S353552', '1', '4', 'completed', '2025-08-31 07:30:55', NULL);
INSERT INTO `exam_student_progress` VALUES ('362', 'S818464', '1', '4', 'completed', '2025-08-31 07:53:45', NULL);
INSERT INTO `exam_student_progress` VALUES ('367', 'S111258', '1', '4', 'completed', '2025-08-31 08:34:52', NULL);
INSERT INTO `exam_student_progress` VALUES ('372', 'S629197', '1', '4', 'completed', '2025-08-31 06:51:52', NULL);
INSERT INTO `exam_student_progress` VALUES ('377', 'S216001', '1', '4', 'completed', '2025-08-31 08:44:55', NULL);
INSERT INTO `exam_student_progress` VALUES ('382', 'S415428', '1', '4', 'completed', '2025-08-31 08:47:34', NULL);
INSERT INTO `exam_student_progress` VALUES ('387', 'S391346', '1', '2', 'blocked', '2025-08-31 06:32:43', '2025-09-07 05:30:14');
INSERT INTO `exam_student_progress` VALUES ('390', 'S538009', '1', '4', 'completed', '2025-08-31 07:51:03', NULL);
INSERT INTO `exam_student_progress` VALUES ('395', 'S225205', '1', '4', 'completed', '2025-08-31 09:26:57', NULL);


-- Table structure for table `exam_student_responses`
DROP TABLE IF EXISTS `exam_student_responses`;
CREATE TABLE `exam_student_responses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_id` int(11) DEFAULT NULL,
  `response_text` text DEFAULT NULL,
  `points_earned` decimal(5,2) DEFAULT 0.00,
  `feedback` text DEFAULT NULL,
  `time_spent_seconds` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_session_question` (`session_id`,`question_id`),
  KEY `session_id` (`session_id`),
  KEY `question_id` (`question_id`),
  KEY `answer_id` (`answer_id`),
  CONSTRAINT `exam_student_responses_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exam_student_responses_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`),
  CONSTRAINT `exam_student_responses_ibfk_3` FOREIGN KEY (`answer_id`) REFERENCES `exam_question_answers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_student_responses`


-- Table structure for table `exam_terminations`
DROP TABLE IF EXISTS `exam_terminations`;
CREATE TABLE `exam_terminations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_session_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `triggering_violation_id` int(11) DEFAULT NULL,
  `terminated_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exam_terminations`
INSERT INTO `exam_terminations` VALUES ('1', '1', '36', 'Policy Violation (Test)', NULL, '2025-12-21 23:51:45', '2025-12-21 23:51:45', '2025-12-21 23:51:45');


-- Table structure for table `exams`
DROP TABLE IF EXISTS `exams`;
CREATE TABLE `exams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned DEFAULT NULL,
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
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
  `draft_data` longtext DEFAULT NULL,
  `difficulty_level` enum('easy','medium','hard','expert') DEFAULT 'easy',
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `results_available_at` datetime DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `question_timer` int(11) DEFAULT 0,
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
  `created_by_id` bigint(20) unsigned DEFAULT NULL,
  `enrolled` int(11) DEFAULT 0,
  `is_practice` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `required_pass_rate` decimal(5,2) DEFAULT 70.00 COMMENT 'Class-wide pass % required to unlock next level',
  `exam_series_id` int(11) DEFAULT NULL COMMENT 'Links to exam_series for grouped difficulty tiers',
  `mode` enum('async','sync_room') DEFAULT 'async',
  `room_status` enum('closed','lobby_open','in_progress','paused','ended') DEFAULT 'closed',
  `room_key` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_exams_created_by` (`created_by_id`),
  KEY `idx_exam_status` (`status`,`start_time`),
  KEY `idx_exams_course` (`course`),
  KEY `idx_exams_course_id` (`course_id`),
  KEY `idx_exams_faculty` (`faculty_id`),
  KEY `idx_difficulty_level` (`difficulty_level`),
  KEY `idx_exam_series` (`exam_series_id`),
  KEY `idx_faculty_id` (`faculty_id`),
  KEY `idx_exams_section_id` (`section_id`),
  KEY `idx_exams_section_status` (`section_id`,`status`,`start_time`),
  KEY `idx_exams_created_by` (`created_by_id`),
  KEY `idx_exams_status` (`status`),
  KEY `idx_exams_end_time` (`end_time`),
  KEY `idx_exams_section` (`section_id`),
  KEY `idx_exams_created_status` (`created_by_id`,`status`),
  KEY `idx_exams_faculty_status` (`faculty_id`,`status`),
  KEY `idx_exams_owner_status_start` (`created_by_id`,`status`,`start_time`),
  KEY `idx_exams_owner_status_diff` (`created_by_id`,`status`,`difficulty_level`),
  KEY `idx_exams_owner_status_end` (`created_by_id`,`status`,`end_time`),
  KEY `idx_exams_timing_v2` (`section_id`,`start_time`,`end_time`),
  CONSTRAINT `fk_exams_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_exams_created_by` FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_exams_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_exams_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `exams`
INSERT INTO `exams` VALUES ('3', NULL, '38', '7', 'Exam 2', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '1', '1', '1', '', 'archived', NULL, 'easy', '2025-12-17 19:15:00', '2025-12-17 20:15:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '2', NULL, '38', '0', '0', '2025-12-17 19:14:20', '2026-01-16 22:49:04', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('4', NULL, '38', '7', 'exam 2', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '1', '1', '1', '', 'archived', NULL, 'easy', '2025-12-18 01:38:00', '2025-12-18 02:38:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2025-12-18 01:37:22', '2025-12-19 23:34:32', '70.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('5', NULL, '38', '7', 'Exam 3', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '1', '1', '1', 'null', 'archived', NULL, 'easy', '2025-12-18 02:45:00', '2025-12-18 04:45:00', NULL, '120', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2025-12-18 02:45:04', '2025-12-19 23:34:32', '70.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('6', NULL, '38', '7', 'sdas1', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '1', '1', '1', '', 'archived', NULL, 'easy', '2025-12-18 07:15:00', '2025-12-18 08:15:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2025-12-18 06:05:10', '2025-12-19 23:34:32', '70.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('13', NULL, '38', '7', 'quiz 1', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-06 16:00:00', '2026-01-06 17:00:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '4', NULL, '38', '0', '0', '2026-01-06 15:57:56', '2026-01-16 22:49:26', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('20', NULL, '38', '7', 'Exam 2 (Copy)', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '1', '1', '1', '', 'archived', NULL, 'easy', '2026-01-16 22:48:25', '2026-01-16 23:48:25', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '4', NULL, '38', '0', '0', '2026-01-15 22:39:57', '2026-01-16 23:58:09', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('21', NULL, '38', '7', 'exam 1', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-21 14:30:00', '2026-01-21 15:30:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '2', NULL, '38', '0', '0', '2026-01-21 14:29:22', '2026-01-27 07:07:19', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('22', NULL, '38', '7', 'Test Exam 1769013462', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', 'Testing', 'archived', NULL, 'easy', '2026-01-22 00:37:00', '2026-01-22 01:37:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2026-01-22 00:37:42', '2026-01-27 07:07:19', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('23', NULL, '38', '7', 'Test Exam 1769013931', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', 'Testing', 'archived', NULL, 'easy', '2026-01-22 00:45:00', '2026-01-22 01:45:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2026-01-22 00:45:31', '2026-01-27 07:07:19', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('25', NULL, '38', '7', 'quiz1', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-30 21:00:00', '2026-01-30 22:00:00', NULL, '60', '30', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2026-01-29 18:05:09', '2026-01-30 22:34:18', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('26', NULL, '38', '7', 'quiz1', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-30 18:00:00', '2026-01-30 18:30:00', NULL, '30', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2026-01-29 18:05:10', '2026-01-30 18:48:32', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('27', NULL, '38', '7', 'quiz2', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-29 18:10:00', '2026-01-29 19:10:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '2', NULL, '38', '0', '0', '2026-01-29 18:08:26', '2026-01-29 22:41:09', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('28', NULL, '38', '7', 'quiz3', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-29 18:15:00', '2026-01-29 19:15:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2026-01-29 18:14:53', '2026-01-29 22:41:09', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('30', NULL, '38', '7', 'quiz123', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-29 18:25:00', '2026-01-29 19:25:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '4', NULL, '38', '0', '0', '2026-01-29 18:24:19', '2026-01-29 22:41:09', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('31', NULL, '38', '7', 'quiz 1', NULL, NULL, '0', '0', '0', '1', '0', '0', '0', '0', '1', '1', '1', 'Information Assurance and Security', 'archived', NULL, 'easy', '2026-01-30 23:20:00', '2026-01-31 00:20:00', NULL, '60', '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, '1', NULL, '38', '0', '0', '2026-01-30 23:16:29', '2026-01-31 01:13:12', '60.00', NULL, 'async', 'closed', NULL);
INSERT INTO `exams` VALUES ('36', NULL, '38', NULL, 'Question Bank', NULL, NULL, '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', 'Question Bank', 'draft', NULL, 'easy', NULL, NULL, NULL, NULL, '0', '1', '3', '0', '0', '70.00', '1', NULL, NULL, NULL, 'faculty', '38', '0', '0', '2026-02-03 00:33:02', '2026-02-03 00:33:02', '70.00', NULL, 'async', 'closed', NULL);


-- Table structure for table `faculty_courses`
DROP TABLE IF EXISTS `faculty_courses`;
CREATE TABLE `faculty_courses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned DEFAULT NULL,
  `course_name` varchar(100) NOT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_faculty_course` (`faculty_id`,`course_name`,`semester`,`academic_year`),
  UNIQUE KEY `uniq_faculty_course_pair` (`faculty_id`,`course_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course_name`),
  KEY `idx_status` (`status`),
  KEY `idx_faculty_courses_faculty` (`faculty_id`),
  KEY `idx_fc_faculty_id` (`faculty_id`),
  KEY `idx_fc_course_id` (`course_id`),
  KEY `idx_fc_status` (`status`),
  CONSTRAINT `fk_faculty_courses_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_faculty_courses_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `faculty_courses`
INSERT INTO `faculty_courses` VALUES ('34', '38', '33', '', NULL, NULL, NULL, NULL, 'active', '2025-12-08 20:19:13', '2025-12-08 20:19:13');


-- Table structure for table `faculty_resource_comments`
DROP TABLE IF EXISTS `faculty_resource_comments`;
CREATE TABLE `faculty_resource_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `resource_id` (`resource_id`),
  KEY `user_id` (`user_id`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `faculty_resource_comments_ibfk_1` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE,
  CONSTRAINT `faculty_resource_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `faculty_resource_comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `faculty_resource_comments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `faculty_resource_comments`
INSERT INTO `faculty_resource_comments` VALUES ('1', '16', '36', NULL, 'hello', '2025-12-10 01:26:43', '2025-12-10 03:54:21');
INSERT INTO `faculty_resource_comments` VALUES ('2', '16', '38', '1', '@Martinez, Mark Joseph Manalo hellop', '2025-12-10 01:47:41', '2025-12-10 03:53:58');
INSERT INTO `faculty_resource_comments` VALUES ('3', '16', '38', '2', '@hello', '2025-12-10 02:05:46', '2025-12-10 02:05:46');
INSERT INTO `faculty_resource_comments` VALUES ('4', '16', '38', '3', 'hello', '2025-12-10 02:29:43', '2025-12-10 02:29:43');
INSERT INTO `faculty_resource_comments` VALUES ('5', '16', '38', '2', 'he', '2025-12-10 03:04:14', '2025-12-10 03:04:14');


-- Table structure for table `faculty_resources`
DROP TABLE IF EXISTS `faculty_resources`;
CREATE TABLE `faculty_resources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `allow_download` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_type` (`type`),
  KEY `idx_active` (`is_active`),
  KEY `idx_created` (`created_at`),
  KEY `idx_faculty_resources_section_id` (`section_id`),
  KEY `idx_faculty_resources_section_active` (`section_id`,`is_active`,`created_at`),
  KEY `idx_fr_section_active_created` (`section_id`,`is_active`,`created_at`),
  KEY `idx_fr_type_active_created` (`type`,`is_active`,`created_at`),
  KEY `idx_fr_faculty_active` (`faculty_id`,`is_active`),
  KEY `idx_fr_category_active` (`category_id`,`is_active`),
  KEY `idx_fr_active_created` (`is_active`,`created_at`),
  KEY `idx_fr_active_title` (`is_active`,`title`),
  KEY `idx_fr_active_size` (`is_active`,`file_size`),
  CONSTRAINT `faculty_resources_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `faculty_resources_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `resource_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_faculty_resources_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `faculty_resources`
INSERT INTO `faculty_resources` VALUES ('4', '39', '1', NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 11:56:10', '2025-11-15 11:56:10', '1');
INSERT INTO `faculty_resources` VALUES ('5', '39', '1', NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 12:02:04', '2025-11-15 12:02:04', '1');
INSERT INTO `faculty_resources` VALUES ('6', '39', '1', NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 12:20:50', '2025-11-15 12:20:50', '1');
INSERT INTO `faculty_resources` VALUES ('7', '39', '1', NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 12:28:51', '2025-11-15 12:28:51', '1');
INSERT INTO `faculty_resources` VALUES ('8', '39', '1', NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 12:28:57', '2025-11-15 12:28:57', '1');
INSERT INTO `faculty_resources` VALUES ('9', '39', '1', NULL, 'RESOURCE 1', 'Test resource', 'pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 12:36:08', '2025-11-15 12:36:08', '1');
INSERT INTO `faculty_resources` VALUES ('10', '39', '4', NULL, 'resources 2', 'Test resource', 'pdf', '/simulated/pdf/resources-2.pdf', 'resources-2.pdf', '512000', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-15 12:37:19', '2025-11-15 12:37:19', '1');
INSERT INTO `faculty_resources` VALUES ('11', '38', '7', '9', 'pdf1', '', 'pdf', 'uploads/resources/pdf/resource_pdf_691a6c9a421cc.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-17 08:30:18', '2025-11-17 08:30:18', '1');
INSERT INTO `faculty_resources` VALUES ('12', '38', '7', '9', 'pdf2', '', 'pdf', 'uploads/resources/pdf/resource_pdf_691a6d8bc8ace.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-17 08:34:19', '2025-11-17 08:34:19', '1');
INSERT INTO `faculty_resources` VALUES ('13', '38', '7', '9', 'pdf3', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a7b08317d8.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-17 09:31:52', '2025-11-17 09:31:52', '1');
INSERT INTO `faculty_resources` VALUES ('14', '38', '7', '9', 'pdf4', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a7bc3d6494.pdf', 'Chapter-2 (1).pdf', '295659', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-17 09:35:00', '2025-11-17 09:35:00', '1');
INSERT INTO `faculty_resources` VALUES ('15', '38', '7', '9', 'pdf5', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a8190d974f.pdf', 'CHAPTER-3.pdf', '192109', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-17 09:59:44', '2025-11-17 09:59:44', '1');
INSERT INTO `faculty_resources` VALUES ('16', '38', '7', '10', 'video1', '', 'video', '/NewFolder/uploads/resources/video/resource_video_691a82da93933.mp4', 'Sample-BBB-MP4.mp4', '158008374', 'video/mp4', NULL, '0', '0', '1', 'published', '2025-11-17 10:05:14', '2025-11-22 01:04:31', '1');
INSERT INTO `faculty_resources` VALUES ('17', '38', '7', '9', 'pdf1', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_69209276aebe0.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-22 00:25:26', '2025-11-22 00:25:26', '1');
INSERT INTO `faculty_resources` VALUES ('18', '38', '7', '9', 'pdf 8', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6929026562979.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-11-28 10:01:09', '2025-12-09 22:34:44', '1');
INSERT INTO `faculty_resources` VALUES ('19', '38', '7', '9', 'Module 1', 'hello', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6944999eef512.pdf', 'Chapter-5-Part1.1-2.pdf', '244841', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-12-19 08:17:35', '2025-12-19 08:17:35', '1');
INSERT INTO `faculty_resources` VALUES ('20', '38', '7', '9', 'pdf 10', 'hi ', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_694573f22b60f.pdf', 'Finals-Requirement-Presentation-Schedule-and-Requirements.pdf', '70035', 'application/pdf', NULL, '0', '0', '1', 'published', '2025-12-19 23:49:06', '2025-12-19 23:49:06', '1');
INSERT INTO `faculty_resources` VALUES ('21', '38', '7', NULL, 'video 2', '', 'video', '/NewFolder/uploads/resources/video/resource_video_6945798094487.mp4', 'Sample-BBB-MP4 (1).mp4', '158008374', 'video/mp4', NULL, '0', '0', '1', 'published', '2025-12-20 00:12:48', '2025-12-20 00:12:48', '1');
INSERT INTO `faculty_resources` VALUES ('22', '38', '7', NULL, 'pdf5', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_697068068d06b.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2026-01-21 13:45:42', '2026-01-21 13:45:42', '1');
INSERT INTO `faculty_resources` VALUES ('23', '38', '7', NULL, 'pdf 10', '', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_69706cfde7e2c.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', 'application/pdf', NULL, '0', '0', '1', 'published', '2026-01-21 14:06:53', '2026-01-21 14:06:53', '1');
INSERT INTO `faculty_resources` VALUES ('24', '38', '7', NULL, 'pdf2', 'hi', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6971ee36ced08.pdf', 'Blue Simple Professional CV Resume.pdf', '139554', 'application/pdf', NULL, '0', '0', '1', 'published', '2026-01-22 17:30:30', '2026-01-22 17:30:30', '1');
INSERT INTO `faculty_resources` VALUES ('25', '38', '7', NULL, 'dasdasd', 'asd', 'pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_697200fb41727.pdf', 'Blue Simple Professional CV Resume.pdf', '139554', 'application/pdf', NULL, '0', '0', '1', 'published', '2026-01-22 18:50:35', '2026-01-22 18:50:35', '1');


-- Table structure for table `failed_jobs`
DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `failed_jobs`


-- Table structure for table `job_batches`
DROP TABLE IF EXISTS `job_batches`;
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
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `job_batches`


-- Table structure for table `jobs`
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `jobs`


-- Table structure for table `lectures`
DROP TABLE IF EXISTS `lectures`;
CREATE TABLE `lectures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_lectures_course` (`course_id`),
  CONSTRAINT `fk_lectures_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `lectures`


-- Table structure for table `login_security`
DROP TABLE IF EXISTS `login_security`;
CREATE TABLE `login_security` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `captcha_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `ip_whitelist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ip_whitelist`)),
  `ip_blacklist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ip_blacklist`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `login_security`


-- Table structure for table `migrations`
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `migrations`
INSERT INTO `migrations` VALUES ('1', '0001_01_01_000000_create_users_table', '1');
INSERT INTO `migrations` VALUES ('2', '0001_01_01_000001_create_cache_table', '1');
INSERT INTO `migrations` VALUES ('3', '0001_01_01_000002_create_jobs_table', '1');
INSERT INTO `migrations` VALUES ('4', '2023_05_27_000000_create_super_admins_table', '1');
INSERT INTO `migrations` VALUES ('5', '2025_05_27_225711_add_role_to_users_table', '2');
INSERT INTO `migrations` VALUES ('6', '2025_05_28_002106_add_last_login_to_users_table', '3');
INSERT INTO `migrations` VALUES ('7', '2025_05_28_014219_add_otp_fields_to_users_table', '4');
INSERT INTO `migrations` VALUES ('8', '2025_05_28_014354_skip_existing_super_admins_table', '4');
INSERT INTO `migrations` VALUES ('9', '2025_05_28_231406_create_password_resets_table', '5');
INSERT INTO `migrations` VALUES ('10', '20250816_fix_audit_logs_user_fk.sql', '6');


-- Table structure for table `notifications`
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `target_type` varchar(100) DEFAULT NULL,
  `target_id` bigint(20) DEFAULT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `category` varchar(50) DEFAULT 'general',
  `link` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_starred` tinyint(1) NOT NULL DEFAULT 0,
  `is_urgent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`,`is_read`),
  KEY `idx_dedupe` (`user_id`,`type`,`target_type`,`target_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=277 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `notifications`
INSERT INTO `notifications` VALUES ('1', '36', NULL, NULL, 'Exam Available: jdsad', '', 'exam', '86', 'The exam \'jdsad\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=86', '0', '0', '0', '2025-12-12 07:08:29');
INSERT INTO `notifications` VALUES ('12', '99999', NULL, NULL, 'Health', 'notify', NULL, NULL, 'Check', 'info', 'general', NULL, '0', '0', '0', '2025-12-12 10:45:09');
INSERT INTO `notifications` VALUES ('13', '10001', NULL, NULL, 'Exam Available', 'notify', 'exam', '0', 'An exam is available', 'info', 'general', '/exams/EX-123', '0', '0', '0', '2025-12-12 10:49:16');
INSERT INTO `notifications` VALUES ('14', '99999', NULL, NULL, 'Health', 'notify', NULL, NULL, 'Check', 'info', 'general', NULL, '0', '0', '0', '2025-12-12 10:49:26');
INSERT INTO `notifications` VALUES ('15', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation #1 detected: Mark Joseph Martinez in \'jdsad\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '1', '0', '0', '2025-12-12 11:00:45');
INSERT INTO `notifications` VALUES ('17', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation #1 detected: Mark Joseph Martinez in \'jdsad\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '0', '0', '0', '2025-12-12 11:00:45');
INSERT INTO `notifications` VALUES ('18', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'jdsad\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '1', '0', '0', '2025-12-12 11:00:47');
INSERT INTO `notifications` VALUES ('20', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'jdsad\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '0', '0', '0', '2025-12-12 11:00:47');
INSERT INTO `notifications` VALUES ('21', '5', NULL, NULL, 'Termination Triggered', '', NULL, NULL, 'Violation #2 detected: Mark Joseph Martinez in \'jdsad\'. Threshold reached - System terminating exam.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '1', '0', '0', '2025-12-12 11:00:50');
INSERT INTO `notifications` VALUES ('23', '52', NULL, NULL, 'Termination Triggered', '', NULL, NULL, 'Violation #2 detected: Mark Joseph Martinez in \'jdsad\'. Threshold reached - System terminating exam.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '0', '0', '0', '2025-12-12 11:00:50');
INSERT INTO `notifications` VALUES ('24', '5', NULL, NULL, 'Exam Terminated', '', NULL, NULL, 'SYSTEM ACTION: Mark Joseph Martinez was terminated from \'jdsad\' due to multiple violations.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '1', '0', '0', '2025-12-12 11:00:52');
INSERT INTO `notifications` VALUES ('26', '52', NULL, NULL, 'Exam Terminated', '', NULL, NULL, 'SYSTEM ACTION: Mark Joseph Martinez was terminated from \'jdsad\' due to multiple violations.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '0', '0', '0', '2025-12-12 11:00:52');
INSERT INTO `notifications` VALUES ('27', '5', NULL, NULL, 'Termination Triggered', '', NULL, NULL, 'Violation #3 detected: Mark Joseph Martinez in \'jdsad\'. Threshold reached - System terminating exam.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '1', '0', '0', '2025-12-12 11:00:53');
INSERT INTO `notifications` VALUES ('29', '52', NULL, NULL, 'Termination Triggered', '', NULL, NULL, 'Violation #3 detected: Mark Joseph Martinez in \'jdsad\'. Threshold reached - System terminating exam.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=86', '0', '0', '0', '2025-12-12 11:00:53');
INSERT INTO `notifications` VALUES ('30', '36', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '90', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=90', '0', '0', '0', '2025-12-12 23:09:21');
INSERT INTO `notifications` VALUES ('31', '37', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '90', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=90', '0', '0', '0', '2025-12-12 23:09:21');
INSERT INTO `notifications` VALUES ('32', '45', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '90', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=90', '0', '0', '0', '2025-12-12 23:09:21');
INSERT INTO `notifications` VALUES ('33', '55', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '90', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=90', '0', '0', '0', '2025-12-12 23:09:21');
INSERT INTO `notifications` VALUES ('34', '36', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '91', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=91', '0', '0', '0', '2025-12-12 23:09:22');
INSERT INTO `notifications` VALUES ('35', '37', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '91', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=91', '0', '0', '0', '2025-12-12 23:09:22');
INSERT INTO `notifications` VALUES ('36', '45', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '91', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=91', '0', '0', '0', '2025-12-12 23:09:22');
INSERT INTO `notifications` VALUES ('37', '55', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '91', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=91', '0', '0', '0', '2025-12-12 23:09:22');
INSERT INTO `notifications` VALUES ('38', '36', NULL, NULL, 'Exam Available: qwddas', '', 'exam', '92', 'The exam \'qwddas\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=92', '0', '0', '0', '2025-12-12 23:39:23');
INSERT INTO `notifications` VALUES ('39', '37', NULL, NULL, 'Exam Available: qwddas', '', 'exam', '92', 'The exam \'qwddas\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=92', '0', '0', '0', '2025-12-12 23:39:23');
INSERT INTO `notifications` VALUES ('40', '45', NULL, NULL, 'Exam Available: qwddas', '', 'exam', '92', 'The exam \'qwddas\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=92', '0', '0', '0', '2025-12-12 23:39:23');
INSERT INTO `notifications` VALUES ('41', '55', NULL, NULL, 'Exam Available: qwddas', '', 'exam', '92', 'The exam \'qwddas\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=92', '0', '0', '0', '2025-12-12 23:39:23');
INSERT INTO `notifications` VALUES ('42', '36', NULL, NULL, 'Exam Available: asdsa', '', 'exam', '93', 'The exam \'asdsa\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=93', '0', '0', '0', '2025-12-12 23:43:13');
INSERT INTO `notifications` VALUES ('43', '37', NULL, NULL, 'Exam Available: asdsa', '', 'exam', '93', 'The exam \'asdsa\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=93', '0', '0', '0', '2025-12-12 23:43:13');
INSERT INTO `notifications` VALUES ('44', '45', NULL, NULL, 'Exam Available: asdsa', '', 'exam', '93', 'The exam \'asdsa\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=93', '0', '0', '0', '2025-12-12 23:43:13');
INSERT INTO `notifications` VALUES ('45', '55', NULL, NULL, 'Exam Available: asdsa', '', 'exam', '93', 'The exam \'asdsa\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=93', '0', '0', '0', '2025-12-12 23:43:13');
INSERT INTO `notifications` VALUES ('46', '36', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '94', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=94', '0', '0', '0', '2025-12-13 00:13:36');
INSERT INTO `notifications` VALUES ('47', '37', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '94', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=94', '0', '0', '0', '2025-12-13 00:13:36');
INSERT INTO `notifications` VALUES ('48', '45', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '94', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=94', '0', '0', '0', '2025-12-13 00:13:36');
INSERT INTO `notifications` VALUES ('49', '55', NULL, NULL, 'Exam Available: Quiz 1', '', 'exam', '94', 'The exam \'Quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=94', '0', '0', '0', '2025-12-13 00:13:36');
INSERT INTO `notifications` VALUES ('50', '36', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '95', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=95', '0', '0', '0', '2025-12-13 00:22:32');
INSERT INTO `notifications` VALUES ('51', '37', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '95', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=95', '0', '0', '0', '2025-12-13 00:22:32');
INSERT INTO `notifications` VALUES ('52', '45', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '95', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=95', '0', '0', '0', '2025-12-13 00:22:32');
INSERT INTO `notifications` VALUES ('53', '55', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '95', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=95', '0', '0', '0', '2025-12-13 00:22:32');
INSERT INTO `notifications` VALUES ('54', '36', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '96', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=96', '0', '0', '0', '2025-12-13 02:33:41');
INSERT INTO `notifications` VALUES ('55', '37', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '96', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=96', '0', '0', '0', '2025-12-13 02:33:41');
INSERT INTO `notifications` VALUES ('56', '45', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '96', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=96', '0', '0', '0', '2025-12-13 02:33:41');
INSERT INTO `notifications` VALUES ('57', '55', NULL, NULL, 'Exam Available: quiz 2', '', 'exam', '96', 'The exam \'quiz 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=96', '0', '0', '0', '2025-12-13 02:33:41');
INSERT INTO `notifications` VALUES ('58', '36', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '1', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=1', '0', '0', '0', '2025-12-16 01:43:01');
INSERT INTO `notifications` VALUES ('59', '37', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '1', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=1', '0', '0', '0', '2025-12-16 01:43:01');
INSERT INTO `notifications` VALUES ('60', '45', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '1', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=1', '0', '0', '0', '2025-12-16 01:43:01');
INSERT INTO `notifications` VALUES ('61', '55', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '1', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=1', '0', '0', '0', '2025-12-16 01:43:01');
INSERT INTO `notifications` VALUES ('62', '36', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '2', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=2', '0', '0', '0', '2025-12-17 17:34:40');
INSERT INTO `notifications` VALUES ('63', '37', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '2', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=2', '0', '0', '0', '2025-12-17 17:34:40');
INSERT INTO `notifications` VALUES ('64', '45', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '2', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=2', '0', '0', '0', '2025-12-17 17:34:40');
INSERT INTO `notifications` VALUES ('65', '55', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '2', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=2', '0', '0', '0', '2025-12-17 17:34:40');
INSERT INTO `notifications` VALUES ('66', '36', NULL, NULL, 'Exam Available: Exam 2', '', 'exam', '3', 'The exam \'Exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=3', '0', '0', '0', '2025-12-17 19:14:21');
INSERT INTO `notifications` VALUES ('67', '37', NULL, NULL, 'Exam Available: Exam 2', '', 'exam', '3', 'The exam \'Exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=3', '0', '0', '0', '2025-12-17 19:14:21');
INSERT INTO `notifications` VALUES ('68', '45', NULL, NULL, 'Exam Available: Exam 2', '', 'exam', '3', 'The exam \'Exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=3', '0', '0', '0', '2025-12-17 19:14:21');
INSERT INTO `notifications` VALUES ('69', '55', NULL, NULL, 'Exam Available: Exam 2', '', 'exam', '3', 'The exam \'Exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=3', '0', '0', '0', '2025-12-17 19:14:21');
INSERT INTO `notifications` VALUES ('70', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation #1 detected: Mark Joseph Martinez in \'Exam 2\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '1', '0', '0', '2025-12-17 19:18:14');
INSERT INTO `notifications` VALUES ('72', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation #1 detected: Mark Joseph Martinez in \'Exam 2\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '0', '0', '0', '2025-12-17 19:18:14');
INSERT INTO `notifications` VALUES ('73', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'Exam 2\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '1', '0', '0', '2025-12-17 19:18:14');
INSERT INTO `notifications` VALUES ('75', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'Exam 2\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '0', '0', '0', '2025-12-17 19:18:14');
INSERT INTO `notifications` VALUES ('76', '5', NULL, NULL, 'Exam Terminated', '', NULL, NULL, 'SYSTEM ACTION: Mark Joseph Martinez was terminated from \'Exam 2\' due to multiple violations.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '1', '0', '0', '2025-12-17 19:18:16');
INSERT INTO `notifications` VALUES ('78', '52', NULL, NULL, 'Exam Terminated', '', NULL, NULL, 'SYSTEM ACTION: Mark Joseph Martinez was terminated from \'Exam 2\' due to multiple violations.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '0', '0', '0', '2025-12-17 19:18:16');
INSERT INTO `notifications` VALUES ('79', '5', NULL, NULL, 'Termination Triggered', '', NULL, NULL, 'Violation #2 detected: Mark Joseph Martinez in \'Exam 2\'. Threshold reached - System terminating exam.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '1', '0', '0', '2025-12-17 19:18:20');
INSERT INTO `notifications` VALUES ('81', '52', NULL, NULL, 'Termination Triggered', '', NULL, NULL, 'Violation #2 detected: Mark Joseph Martinez in \'Exam 2\'. Threshold reached - System terminating exam.', 'danger', 'general', '/NewFolder/admin/frontend/views/violations.php?exam_id=3', '0', '0', '0', '2025-12-17 19:18:20');
INSERT INTO `notifications` VALUES ('82', '36', NULL, NULL, 'Exam Available: exam 2', '', 'exam', '4', 'The exam \'exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=4', '0', '0', '0', '2025-12-18 01:37:22');
INSERT INTO `notifications` VALUES ('83', '37', NULL, NULL, 'Exam Available: exam 2', '', 'exam', '4', 'The exam \'exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=4', '0', '0', '0', '2025-12-18 01:37:22');
INSERT INTO `notifications` VALUES ('84', '45', NULL, NULL, 'Exam Available: exam 2', '', 'exam', '4', 'The exam \'exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=4', '0', '0', '0', '2025-12-18 01:37:22');
INSERT INTO `notifications` VALUES ('85', '55', NULL, NULL, 'Exam Available: exam 2', '', 'exam', '4', 'The exam \'exam 2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=4', '0', '0', '0', '2025-12-18 01:37:22');
INSERT INTO `notifications` VALUES ('86', '36', NULL, NULL, 'Exam Available: Exam 3', '', 'exam', '5', 'The exam \'Exam 3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=5', '0', '0', '0', '2025-12-18 02:45:05');
INSERT INTO `notifications` VALUES ('87', '37', NULL, NULL, 'Exam Available: Exam 3', '', 'exam', '5', 'The exam \'Exam 3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=5', '0', '0', '0', '2025-12-18 02:45:05');
INSERT INTO `notifications` VALUES ('88', '45', NULL, NULL, 'Exam Available: Exam 3', '', 'exam', '5', 'The exam \'Exam 3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=5', '0', '0', '0', '2025-12-18 02:45:05');
INSERT INTO `notifications` VALUES ('89', '55', NULL, NULL, 'Exam Available: Exam 3', '', 'exam', '5', 'The exam \'Exam 3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=5', '0', '0', '0', '2025-12-18 02:45:05');
INSERT INTO `notifications` VALUES ('90', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'quiz 1\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=1', '1', '0', '0', '2025-12-22 08:22:50');
INSERT INTO `notifications` VALUES ('91', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: violation)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=1', '1', '0', '0', '2025-12-22 08:22:50');
INSERT INTO `notifications` VALUES ('94', '5', NULL, NULL, 'Test Title', '', NULL, NULL, 'Test Message', 'info', 'general', '#', '1', '0', '0', '2025-12-22 08:36:36');
INSERT INTO `notifications` VALUES ('95', '5', NULL, NULL, 'Test Title', 'test_action', NULL, NULL, 'Test Message With Action', 'info', 'general', '#', '1', '0', '0', '2025-12-22 08:36:36');
INSERT INTO `notifications` VALUES ('96', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'TEST: 22-08364 has started the exam \'quiz 1\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=1', '1', '0', '0', '2025-12-22 08:37:01');
INSERT INTO `notifications` VALUES ('97', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'TEST: Violation detected: 22-08364 in \'quiz 1\' (Type: violation)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=1', '1', '0', '0', '2025-12-22 08:37:01');
INSERT INTO `notifications` VALUES ('98', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'Quiz 1\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=1', '1', '0', '0', '2025-12-22 08:43:34');
INSERT INTO `notifications` VALUES ('99', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: fullscreen_exit)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=1', '1', '0', '0', '2025-12-22 08:43:34');
INSERT INTO `notifications` VALUES ('100', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'45\' to \'1\'.', 'info', 'general', NULL, '1', '0', '0', '2025-12-25 18:01:51');
INSERT INTO `notifications` VALUES ('102', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'45\' to \'1\'.', 'info', 'general', NULL, '0', '0', '0', '2025-12-25 18:01:51');
INSERT INTO `notifications` VALUES ('103', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'1\' to \'45\'.', 'info', 'general', NULL, '1', '0', '0', '2025-12-25 18:58:30');
INSERT INTO `notifications` VALUES ('105', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'1\' to \'45\'.', 'info', 'general', NULL, '0', '0', '0', '2025-12-25 18:58:30');
INSERT INTO `notifications` VALUES ('106', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'45\' to \'5\'.', 'info', 'general', NULL, '1', '1', '0', '2025-12-25 19:12:07');
INSERT INTO `notifications` VALUES ('108', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'45\' to \'5\'.', 'info', 'general', NULL, '0', '0', '0', '2025-12-25 19:12:07');
INSERT INTO `notifications` VALUES ('109', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'5\' to \'45\'.', 'info', 'general', NULL, '1', '0', '0', '2025-12-26 16:54:45');
INSERT INTO `notifications` VALUES ('110', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'5\' to \'45\'.', 'info', 'general', NULL, '0', '0', '0', '2025-12-26 16:54:45');
INSERT INTO `notifications` VALUES ('111', '36', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '13', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=13', '0', '0', '0', '2026-01-06 15:57:57');
INSERT INTO `notifications` VALUES ('112', '37', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '13', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=13', '0', '0', '0', '2026-01-06 15:57:57');
INSERT INTO `notifications` VALUES ('113', '45', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '13', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=13', '0', '0', '0', '2026-01-06 15:57:57');
INSERT INTO `notifications` VALUES ('114', '55', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '13', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=13', '0', '0', '0', '2026-01-06 15:57:57');
INSERT INTO `notifications` VALUES ('115', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'quiz 1\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=13&student_id=36', '1', '0', '0', '2026-01-06 16:00:17');
INSERT INTO `notifications` VALUES ('116', '38', NULL, NULL, 'Exam Submitted', '', NULL, NULL, 'Mark Joseph Martinez submitted \'quiz 1\' (Score: 0%)', 'success', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=13&student_id=36', '1', '0', '0', '2026-01-06 16:00:38');
INSERT INTO `notifications` VALUES ('117', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=13', '1', '0', '0', '2026-01-06 16:00:40');
INSERT INTO `notifications` VALUES ('118', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=13', '0', '0', '0', '2026-01-06 16:00:40');
INSERT INTO `notifications` VALUES ('119', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: focus_loss)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=13&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '1', '0', '0', '2026-01-06 16:00:40');
INSERT INTO `notifications` VALUES ('120', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz 1\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=13', '1', '0', '0', '2026-01-06 16:00:40');
INSERT INTO `notifications` VALUES ('121', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz 1\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=13', '0', '0', '0', '2026-01-06 16:00:40');
INSERT INTO `notifications` VALUES ('122', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz 1\'', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=13&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '1', '0', '0', '2026-01-06 16:00:40');
INSERT INTO `notifications` VALUES ('123', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'45\' to \'5\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-09 23:09:52');
INSERT INTO `notifications` VALUES ('124', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'45\' to \'5\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-09 23:09:52');
INSERT INTO `notifications` VALUES ('128', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'5\' to \'10\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-12 22:15:21');
INSERT INTO `notifications` VALUES ('129', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'5\' to \'10\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-12 22:15:21');
INSERT INTO `notifications` VALUES ('130', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'10\' to \'60\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-13 18:50:57');
INSERT INTO `notifications` VALUES ('131', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'10\' to \'60\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-13 18:50:57');
INSERT INTO `notifications` VALUES ('132', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'60\' to \'5\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-16 08:59:33');
INSERT INTO `notifications` VALUES ('133', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'60\' to \'5\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-16 08:59:33');
INSERT INTO `notifications` VALUES ('134', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'5\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-16 09:55:48');
INSERT INTO `notifications` VALUES ('135', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_faculty\' updated from \'5\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-16 09:55:48');
INSERT INTO `notifications` VALUES ('136', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration submitted: 22-93263 — pending email verification/review', 'info', 'general', NULL, '1', '0', '0', '2026-01-21 13:48:40');
INSERT INTO `notifications` VALUES ('137', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration submitted: 22-93263 — pending email verification/review', 'info', 'general', NULL, '0', '0', '0', '2026-01-21 13:48:40');
INSERT INTO `notifications` VALUES ('138', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration submitted: 22-36871 — pending email verification/review', 'info', 'general', NULL, '1', '0', '0', '2026-01-21 13:49:54');
INSERT INTO `notifications` VALUES ('139', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration submitted: 22-36871 — pending email verification/review', 'info', 'general', NULL, '0', '0', '0', '2026-01-21 13:49:54');
INSERT INTO `notifications` VALUES ('140', '83', NULL, NULL, 'Registration Approved', '', NULL, NULL, 'Your account registration has been approved. You can now access the student portal.', 'approval', 'general', NULL, '0', '0', '0', '2026-01-21 13:52:10');
INSERT INTO `notifications` VALUES ('141', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_minutes\' updated from \'45\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-21 14:12:11');
INSERT INTO `notifications` VALUES ('142', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_minutes\' updated from \'45\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-21 14:12:11');
INSERT INTO `notifications` VALUES ('143', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'45\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-21 14:12:11');
INSERT INTO `notifications` VALUES ('144', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'45\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-21 14:12:11');
INSERT INTO `notifications` VALUES ('145', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_student\' updated from \'45\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-01-21 14:12:11');
INSERT INTO `notifications` VALUES ('146', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_student\' updated from \'45\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-01-21 14:12:11');
INSERT INTO `notifications` VALUES ('147', '36', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '21', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=21', '0', '0', '0', '2026-01-21 14:29:22');
INSERT INTO `notifications` VALUES ('148', '37', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '21', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=21', '0', '0', '0', '2026-01-21 14:29:22');
INSERT INTO `notifications` VALUES ('149', '45', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '21', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=21', '0', '0', '0', '2026-01-21 14:29:22');
INSERT INTO `notifications` VALUES ('150', '55', NULL, NULL, 'Exam Available: exam 1', '', 'exam', '21', 'The exam \'exam 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=21', '0', '0', '0', '2026-01-21 14:29:22');
INSERT INTO `notifications` VALUES ('151', '38', NULL, NULL, 'Exam Active: exam 1', '', 'exam', '21', 'The exam \'exam 1\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=21', '0', '0', '0', '2026-01-21 14:29:22');
INSERT INTO `notifications` VALUES ('152', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'exam 1\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=21&student_id=36', '1', '0', '0', '2026-01-21 14:31:10');
INSERT INTO `notifications` VALUES ('153', '36', NULL, NULL, 'Exam Available: Test Exam 1769013462', '', 'exam', '22', 'The exam \'Test Exam 1769013462\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=22', '0', '0', '0', '2026-01-22 00:37:42');
INSERT INTO `notifications` VALUES ('154', '37', NULL, NULL, 'Exam Available: Test Exam 1769013462', '', 'exam', '22', 'The exam \'Test Exam 1769013462\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=22', '0', '0', '0', '2026-01-22 00:37:42');
INSERT INTO `notifications` VALUES ('155', '45', NULL, NULL, 'Exam Available: Test Exam 1769013462', '', 'exam', '22', 'The exam \'Test Exam 1769013462\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=22', '0', '0', '0', '2026-01-22 00:37:42');
INSERT INTO `notifications` VALUES ('156', '55', NULL, NULL, 'Exam Available: Test Exam 1769013462', '', 'exam', '22', 'The exam \'Test Exam 1769013462\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=22', '0', '0', '0', '2026-01-22 00:37:42');
INSERT INTO `notifications` VALUES ('157', '38', NULL, NULL, 'Exam Active: Test Exam 1769013462', '', 'exam', '22', 'The exam \'Test Exam 1769013462\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=22', '0', '0', '0', '2026-01-22 00:37:42');
INSERT INTO `notifications` VALUES ('158', '36', NULL, NULL, 'Exam Available: Test Exam 1769013931', '', 'exam', '23', 'The exam \'Test Exam 1769013931\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=23', '0', '0', '0', '2026-01-22 00:45:31');
INSERT INTO `notifications` VALUES ('159', '37', NULL, NULL, 'Exam Available: Test Exam 1769013931', '', 'exam', '23', 'The exam \'Test Exam 1769013931\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=23', '0', '0', '0', '2026-01-22 00:45:31');
INSERT INTO `notifications` VALUES ('160', '45', NULL, NULL, 'Exam Available: Test Exam 1769013931', '', 'exam', '23', 'The exam \'Test Exam 1769013931\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=23', '0', '0', '0', '2026-01-22 00:45:31');
INSERT INTO `notifications` VALUES ('161', '55', NULL, NULL, 'Exam Available: Test Exam 1769013931', '', 'exam', '23', 'The exam \'Test Exam 1769013931\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=23', '0', '0', '0', '2026-01-22 00:45:31');
INSERT INTO `notifications` VALUES ('162', '38', NULL, NULL, 'Exam Active: Test Exam 1769013931', '', 'exam', '23', 'The exam \'Test Exam 1769013931\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=23', '0', '0', '0', '2026-01-22 00:45:31');
INSERT INTO `notifications` VALUES ('163', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'Test Exam 1769013931\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=23&student_id=36', '0', '0', '0', '2026-01-22 00:58:18');
INSERT INTO `notifications` VALUES ('164', '36', NULL, NULL, 'New Resource: pdf2', '', 'resource', '24', 'A new PDF resource has been uploaded to your section.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 17:30:30');
INSERT INTO `notifications` VALUES ('165', '37', NULL, NULL, 'New Resource: pdf2', '', 'resource', '24', 'A new PDF resource has been uploaded to your section.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 17:30:30');
INSERT INTO `notifications` VALUES ('166', '45', NULL, NULL, 'New Resource: pdf2', '', 'resource', '24', 'A new PDF resource has been uploaded to your section.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 17:30:30');
INSERT INTO `notifications` VALUES ('167', '55', NULL, NULL, 'New Resource: pdf2', '', 'resource', '24', 'A new PDF resource has been uploaded to your section.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 17:30:30');
INSERT INTO `notifications` VALUES ('168', '36', NULL, 'Sherwin Quizon', 'New Resource: dasdasd', '', 'resource', '25', 'A new PDF resource has been uploaded to your section Information Assurance and Security.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 18:50:35');
INSERT INTO `notifications` VALUES ('169', '37', NULL, 'Sherwin Quizon', 'New Resource: dasdasd', '', 'resource', '25', 'A new PDF resource has been uploaded to your section Information Assurance and Security.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 18:50:35');
INSERT INTO `notifications` VALUES ('170', '45', NULL, 'Sherwin Quizon', 'New Resource: dasdasd', '', 'resource', '25', 'A new PDF resource has been uploaded to your section Information Assurance and Security.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 18:50:35');
INSERT INTO `notifications` VALUES ('171', '55', NULL, 'Sherwin Quizon', 'New Resource: dasdasd', '', 'resource', '25', 'A new PDF resource has been uploaded to your section Information Assurance and Security.', 'resource_uploaded', 'academic', '/NewFolder/student/frontend/views/resources.php', '0', '0', '0', '2026-01-22 18:50:35');
INSERT INTO `notifications` VALUES ('172', '36', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '24', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=24', '0', '0', '0', '2026-01-29 07:33:37');
INSERT INTO `notifications` VALUES ('173', '37', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '24', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=24', '0', '0', '0', '2026-01-29 07:33:37');
INSERT INTO `notifications` VALUES ('174', '45', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '24', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=24', '0', '0', '0', '2026-01-29 07:33:37');
INSERT INTO `notifications` VALUES ('175', '55', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '24', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=24', '0', '0', '0', '2026-01-29 07:33:37');
INSERT INTO `notifications` VALUES ('176', '38', NULL, NULL, 'Exam Active: quiz 1', '', 'exam', '24', 'The exam \'quiz 1\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=24', '0', '0', '0', '2026-01-29 07:33:37');
INSERT INTO `notifications` VALUES ('177', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'quiz 1\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=24&student_id=36', '0', '0', '0', '2026-01-29 07:37:31');
INSERT INTO `notifications` VALUES ('178', '38', NULL, NULL, 'Exam Submitted: Mark Joseph Martinez', '', 'submission', '24', 'Mark Joseph Martinez has submitted the exam \'quiz 1\'.', 'info', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=24', '0', '0', '0', '2026-01-29 07:37:44');
INSERT INTO `notifications` VALUES ('179', '38', NULL, NULL, 'Exam Submitted', '', NULL, NULL, 'Mark Joseph Martinez submitted \'quiz 1\' (Score: 0%)', 'success', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=24&student_id=36', '0', '0', '0', '2026-01-29 07:37:44');
INSERT INTO `notifications` VALUES ('180', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz 1\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=24', '1', '0', '0', '2026-01-29 07:37:46');
INSERT INTO `notifications` VALUES ('181', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz 1\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=24', '0', '0', '0', '2026-01-29 07:37:46');
INSERT INTO `notifications` VALUES ('182', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz 1\'', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=24&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '0', '0', '0', '2026-01-29 07:37:46');
INSERT INTO `notifications` VALUES ('183', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=24', '1', '0', '0', '2026-01-29 07:37:47');
INSERT INTO `notifications` VALUES ('184', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=24', '0', '0', '0', '2026-01-29 07:37:47');
INSERT INTO `notifications` VALUES ('185', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz 1\' (Type: focus_loss)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=24&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '0', '0', '0', '2026-01-29 07:37:47');
INSERT INTO `notifications` VALUES ('186', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration (pre-approved): 25-09634 — Active', 'info', 'general', NULL, '1', '0', '0', '2026-01-29 17:42:16');
INSERT INTO `notifications` VALUES ('187', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration (pre-approved): 25-09634 — Active', 'info', 'general', NULL, '0', '0', '0', '2026-01-29 17:42:16');
INSERT INTO `notifications` VALUES ('188', '36', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '25', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=25', '0', '0', '0', '2026-01-29 18:05:10');
INSERT INTO `notifications` VALUES ('189', '37', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '25', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=25', '0', '0', '0', '2026-01-29 18:05:10');
INSERT INTO `notifications` VALUES ('190', '45', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '25', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=25', '0', '0', '0', '2026-01-29 18:05:10');
INSERT INTO `notifications` VALUES ('191', '55', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '25', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=25', '0', '0', '0', '2026-01-29 18:05:10');
INSERT INTO `notifications` VALUES ('192', '38', NULL, NULL, 'Exam Active: quiz1', '', 'exam', '25', 'The exam \'quiz1\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=25', '0', '0', '0', '2026-01-29 18:05:10');
INSERT INTO `notifications` VALUES ('193', '36', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '26', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=26', '0', '0', '0', '2026-01-29 18:05:11');
INSERT INTO `notifications` VALUES ('194', '37', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '26', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=26', '0', '0', '0', '2026-01-29 18:05:11');
INSERT INTO `notifications` VALUES ('195', '45', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '26', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=26', '0', '0', '0', '2026-01-29 18:05:11');
INSERT INTO `notifications` VALUES ('196', '55', NULL, NULL, 'Exam Available: quiz1', '', 'exam', '26', 'The exam \'quiz1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=26', '0', '0', '0', '2026-01-29 18:05:11');
INSERT INTO `notifications` VALUES ('197', '38', NULL, NULL, 'Exam Active: quiz1', '', 'exam', '26', 'The exam \'quiz1\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=26', '0', '0', '0', '2026-01-29 18:05:11');
INSERT INTO `notifications` VALUES ('198', '36', NULL, NULL, 'Exam Available: quiz2', '', 'exam', '27', 'The exam \'quiz2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=27', '0', '0', '0', '2026-01-29 18:08:26');
INSERT INTO `notifications` VALUES ('199', '37', NULL, NULL, 'Exam Available: quiz2', '', 'exam', '27', 'The exam \'quiz2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=27', '0', '0', '0', '2026-01-29 18:08:26');
INSERT INTO `notifications` VALUES ('200', '45', NULL, NULL, 'Exam Available: quiz2', '', 'exam', '27', 'The exam \'quiz2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=27', '0', '0', '0', '2026-01-29 18:08:26');
INSERT INTO `notifications` VALUES ('201', '55', NULL, NULL, 'Exam Available: quiz2', '', 'exam', '27', 'The exam \'quiz2\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=27', '0', '0', '0', '2026-01-29 18:08:26');
INSERT INTO `notifications` VALUES ('202', '38', NULL, NULL, 'Exam Active: quiz2', '', 'exam', '27', 'The exam \'quiz2\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=27', '0', '0', '0', '2026-01-29 18:08:26');
INSERT INTO `notifications` VALUES ('203', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'quiz2\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=27&student_id=36', '0', '0', '0', '2026-01-29 18:10:06');
INSERT INTO `notifications` VALUES ('204', '38', NULL, NULL, 'Exam Submitted: Mark Joseph Martinez', '', 'submission', '27', 'Mark Joseph Martinez has submitted the exam \'quiz2\'.', 'info', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=27', '0', '0', '0', '2026-01-29 18:10:15');
INSERT INTO `notifications` VALUES ('205', '38', NULL, NULL, 'Exam Submitted', '', NULL, NULL, 'Mark Joseph Martinez submitted \'quiz2\' (Score: 50%)', 'success', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=27&student_id=36', '0', '0', '0', '2026-01-29 18:10:15');
INSERT INTO `notifications` VALUES ('206', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz2\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=27', '1', '0', '0', '2026-01-29 18:10:17');
INSERT INTO `notifications` VALUES ('207', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz2\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=27', '0', '0', '0', '2026-01-29 18:10:17');
INSERT INTO `notifications` VALUES ('208', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz2\' (Type: focus_loss)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=27&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '0', '0', '0', '2026-01-29 18:10:17');
INSERT INTO `notifications` VALUES ('209', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz2\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=27', '1', '0', '0', '2026-01-29 18:10:17');
INSERT INTO `notifications` VALUES ('210', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz2\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=27', '0', '0', '0', '2026-01-29 18:10:17');
INSERT INTO `notifications` VALUES ('211', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz2\'', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=27&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '0', '0', '0', '2026-01-29 18:10:17');
INSERT INTO `notifications` VALUES ('212', '36', NULL, NULL, 'Exam Available: quiz3', '', 'exam', '28', 'The exam \'quiz3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=28', '0', '0', '0', '2026-01-29 18:14:54');
INSERT INTO `notifications` VALUES ('213', '37', NULL, NULL, 'Exam Available: quiz3', '', 'exam', '28', 'The exam \'quiz3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=28', '0', '0', '0', '2026-01-29 18:14:54');
INSERT INTO `notifications` VALUES ('214', '45', NULL, NULL, 'Exam Available: quiz3', '', 'exam', '28', 'The exam \'quiz3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=28', '0', '0', '0', '2026-01-29 18:14:54');
INSERT INTO `notifications` VALUES ('215', '55', NULL, NULL, 'Exam Available: quiz3', '', 'exam', '28', 'The exam \'quiz3\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=28', '0', '0', '0', '2026-01-29 18:14:54');
INSERT INTO `notifications` VALUES ('216', '38', NULL, NULL, 'Exam Active: quiz3', '', 'exam', '28', 'The exam \'quiz3\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=28', '0', '0', '0', '2026-01-29 18:14:54');
INSERT INTO `notifications` VALUES ('217', '36', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '29', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=29', '0', '0', '0', '2026-01-29 18:15:57');
INSERT INTO `notifications` VALUES ('218', '37', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '29', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=29', '0', '0', '0', '2026-01-29 18:15:57');
INSERT INTO `notifications` VALUES ('219', '45', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '29', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=29', '0', '0', '0', '2026-01-29 18:15:57');
INSERT INTO `notifications` VALUES ('220', '55', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '29', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=29', '0', '0', '0', '2026-01-29 18:15:57');
INSERT INTO `notifications` VALUES ('221', '38', NULL, NULL, 'Exam Active: quiz 1', '', 'exam', '29', 'The exam \'quiz 1\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=29', '0', '0', '0', '2026-01-29 18:15:57');
INSERT INTO `notifications` VALUES ('222', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration (pre-approved): 25-08364 — Active', 'info', 'general', NULL, '1', '0', '0', '2026-01-29 18:19:15');
INSERT INTO `notifications` VALUES ('223', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'New student registration (pre-approved): 25-08364 — Active', 'info', 'general', NULL, '0', '0', '0', '2026-01-29 18:19:15');
INSERT INTO `notifications` VALUES ('224', '36', NULL, NULL, 'Exam Available: quiz123', '', 'exam', '30', 'The exam \'quiz123\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=30', '0', '0', '0', '2026-01-29 18:24:20');
INSERT INTO `notifications` VALUES ('225', '37', NULL, NULL, 'Exam Available: quiz123', '', 'exam', '30', 'The exam \'quiz123\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=30', '0', '0', '0', '2026-01-29 18:24:20');
INSERT INTO `notifications` VALUES ('226', '45', NULL, NULL, 'Exam Available: quiz123', '', 'exam', '30', 'The exam \'quiz123\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=30', '0', '0', '0', '2026-01-29 18:24:20');
INSERT INTO `notifications` VALUES ('227', '55', NULL, NULL, 'Exam Available: quiz123', '', 'exam', '30', 'The exam \'quiz123\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=30', '0', '0', '0', '2026-01-29 18:24:20');
INSERT INTO `notifications` VALUES ('228', '38', NULL, NULL, 'Exam Active: quiz123', '', 'exam', '30', 'The exam \'quiz123\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=30', '0', '0', '0', '2026-01-29 18:24:20');
INSERT INTO `notifications` VALUES ('229', '38', NULL, NULL, 'Exam Started', '', NULL, NULL, 'Mark Joseph Martinez has started the exam \'quiz3\'.', 'info', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=28&student_id=36', '0', '0', '0', '2026-01-29 18:25:41');
INSERT INTO `notifications` VALUES ('230', '38', NULL, NULL, 'Exam Submitted: Mark Joseph Martinez', '', 'submission', '28', 'Mark Joseph Martinez has submitted the exam \'quiz3\'.', 'info', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=28', '0', '0', '0', '2026-01-29 18:25:56');
INSERT INTO `notifications` VALUES ('231', '38', NULL, NULL, 'Exam Submitted', '', NULL, NULL, 'Mark Joseph Martinez submitted \'quiz3\' (Score: 0%)', 'success', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=28&student_id=36', '0', '0', '0', '2026-01-29 18:25:56');
INSERT INTO `notifications` VALUES ('232', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz3\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=28', '1', '0', '0', '2026-01-29 18:25:58');
INSERT INTO `notifications` VALUES ('233', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz3\' (Type: focus_loss)', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=28', '0', '0', '0', '2026-01-29 18:25:58');
INSERT INTO `notifications` VALUES ('234', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Violation detected: Mark Joseph Martinez in \'quiz3\' (Type: focus_loss)', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=28&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '0', '0', '0', '2026-01-29 18:25:58');
INSERT INTO `notifications` VALUES ('235', '5', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz3\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=28', '1', '0', '0', '2026-01-29 18:25:59');
INSERT INTO `notifications` VALUES ('236', '52', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz3\'', 'danger', 'general', '/NewFolder/admin/frontend/views/violation_history.php?exam_id=28', '0', '0', '0', '2026-01-29 18:25:59');
INSERT INTO `notifications` VALUES ('237', '38', NULL, NULL, 'Exam Violation', '', NULL, NULL, 'Focus Loss #1 detected: Mark Joseph Martinez in \'quiz3\'', 'warning', 'general', '/NewFolder/faculty/frontend/views/students_management.php?exam_id=28&student_id=36&student_name=Mark+Joseph+Martinez&tab=violations', '0', '0', '0', '2026-01-29 18:25:59');
INSERT INTO `notifications` VALUES ('238', '36', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '31', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=31', '0', '0', '0', '2026-01-30 23:16:29');
INSERT INTO `notifications` VALUES ('239', '37', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '31', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=31', '0', '0', '0', '2026-01-30 23:16:29');
INSERT INTO `notifications` VALUES ('240', '45', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '31', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=31', '0', '0', '0', '2026-01-30 23:16:29');
INSERT INTO `notifications` VALUES ('241', '55', NULL, NULL, 'Exam Available: quiz 1', '', 'exam', '31', 'The exam \'quiz 1\' is now available to take.', 'exam_available', 'important', '/NewFolder/student/frontend/pages/exams/take.php?id=31', '0', '0', '0', '2026-01-30 23:16:29');
INSERT INTO `notifications` VALUES ('242', '38', NULL, NULL, 'Exam Active: quiz 1', '', 'exam', '31', 'The exam \'quiz 1\' is now active and available to students.', 'exam_available', 'exam', '/NewFolder/faculty/frontend/pages/exams/results.php?exam_id=31', '0', '0', '0', '2026-01-30 23:16:29');
INSERT INTO `notifications` VALUES ('243', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'30\' to \'60\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 07:38:00');
INSERT INTO `notifications` VALUES ('244', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'30\' to \'60\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 07:38:00');
INSERT INTO `notifications` VALUES ('245', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'60\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 07:50:01');
INSERT INTO `notifications` VALUES ('246', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'60\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 07:50:01');
INSERT INTO `notifications` VALUES ('247', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'30\' to \'60\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 09:09:05');
INSERT INTO `notifications` VALUES ('248', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_admin\' updated from \'30\' to \'60\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 09:09:05');
INSERT INTO `notifications` VALUES ('249', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_minutes\' updated from \'30\' to \'0\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:36:50');
INSERT INTO `notifications` VALUES ('250', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'session_timeout_minutes\' updated from \'30\' to \'0\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:36:50');
INSERT INTO `notifications` VALUES ('251', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'0\' to \'10\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('252', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'0\' to \'10\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('253', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Admin Session Timeout\' updated from \'60\' to \'0\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('254', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Admin Session Timeout\' updated from \'60\' to \'0\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('255', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Faculty Session Timeout\' updated from \'30\' to \'0\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('256', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Faculty Session Timeout\' updated from \'30\' to \'0\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('257', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Student Session Timeout\' updated from \'30\' to \'0\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('258', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Student Session Timeout\' updated from \'30\' to \'0\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:40:53');
INSERT INTO `notifications` VALUES ('259', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'10\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:43:05');
INSERT INTO `notifications` VALUES ('260', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'10\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:43:05');
INSERT INTO `notifications` VALUES ('261', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'30\' to \'31\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 10:57:39');
INSERT INTO `notifications` VALUES ('262', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'30\' to \'31\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 10:57:39');
INSERT INTO `notifications` VALUES ('263', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'31\' to \'32\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 11:04:18');
INSERT INTO `notifications` VALUES ('264', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'31\' to \'32\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:04:18');
INSERT INTO `notifications` VALUES ('265', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'32\' to \'33\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 11:07:32');
INSERT INTO `notifications` VALUES ('266', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'32\' to \'33\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:07:32');
INSERT INTO `notifications` VALUES ('267', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'33\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 11:19:23');
INSERT INTO `notifications` VALUES ('268', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'33\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:19:23');
INSERT INTO `notifications` VALUES ('269', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'30\' to \'31\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 11:19:38');
INSERT INTO `notifications` VALUES ('270', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'30\' to \'31\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:19:38');
INSERT INTO `notifications` VALUES ('271', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'31\' to \'30\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 11:21:06');
INSERT INTO `notifications` VALUES ('272', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'31\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:21:06');
INSERT INTO `notifications` VALUES ('273', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'30\' to \'1\'.', 'info', 'general', NULL, '1', '0', '0', '2026-02-08 11:21:21');
INSERT INTO `notifications` VALUES ('274', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'30\' to \'1\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:21:21');
INSERT INTO `notifications` VALUES ('275', '5', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'1\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:21:28');
INSERT INTO `notifications` VALUES ('276', '52', NULL, NULL, 'Admin Alert', '', NULL, NULL, 'Setting \'Global Session Timeout\' updated from \'1\' to \'30\'.', 'info', 'general', NULL, '0', '0', '0', '2026-02-08 11:21:28');


-- Table structure for table `password_otps`
DROP TABLE IF EXISTS `password_otps`;
CREATE TABLE `password_otps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `otp` varchar(6) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `password_otps_token_unique` (`token`),
  KEY `password_otps_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `password_otps`


-- Table structure for table `password_resets`
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `otp` varchar(6) DEFAULT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `password_resets`
INSERT INTO `password_resets` VALUES ('1', 'mechtitan23@gmail.com', '11b821e1b501bc73240f2f79982921e1f5c5becc3534e94c4d6a4ad7d4ae2e28', NULL, '2025-05-30 08:24:01', '2025-05-30 08:24:01', NULL);
INSERT INTO `password_resets` VALUES ('2', 'mechtitan23@gmail.com', '16d0d393193666e763c045ad000391634138f49fec8c343c0657686517a07864', NULL, '2025-05-30 08:24:08', '2025-05-30 08:24:08', NULL);
INSERT INTO `password_resets` VALUES ('3', 'mechtitan23@gmail.com', '81b349ac2eb6052b3e7cbb5a9bbb30b6119219df2946c7fc1c98c443f650818a', NULL, '2025-05-31 18:18:00', '2025-05-31 18:18:00', NULL);


-- Table structure for table `pending_verifications`
DROP TABLE IF EXISTS `pending_verifications`;
CREATE TABLE `pending_verifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `id_number` varchar(20) NOT NULL,
  `verification_token` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_pv_user` (`user_id`),
  KEY `ix_pv_status` (`status`),
  CONSTRAINT `fk_pv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `pending_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `pending_verifications`
INSERT INTO `pending_verifications` VALUES ('12', '44', '22-09757', '7d14097f32eecab9355398367ed03c3169b66e0beb8ee1d0ec1d0bd91fb9a635', 'approved', '2025-11-26 18:20:09', '2025-11-26 18:22:32');
INSERT INTO `pending_verifications` VALUES ('13', '55', '22-09090', 'de823dc2f95f415f8bb316cd3d6e696e97daab4866b89bfb67241c151b9a231b', 'pending', '2025-11-27 12:44:37', '2025-11-27 12:44:37');
INSERT INTO `pending_verifications` VALUES ('15', '61', '22-64938', '50e83747eb2558842e48d34748518158e64e6b924cfe4ebbdb70fdac6fd9e09b', 'pending', '2025-11-28 15:29:48', '2025-11-28 15:29:48');
INSERT INTO `pending_verifications` VALUES ('19', '65', '23-32103', '48a7122d44d09e02db37da1e1790cf54c54a374b3f0d5c27499b71a1c186c1d8', 'pending', '2025-12-07 13:54:03', '2025-12-07 13:54:03');
INSERT INTO `pending_verifications` VALUES ('20', '66', '23-32104', '40bd3dfeac3dde1fce99bcd8c9cd47ffb69cb02400be13341634b2bc87909c9d', 'pending', '2025-12-07 16:22:05', '2025-12-07 16:22:05');
INSERT INTO `pending_verifications` VALUES ('21', '67', '23-94831', '62489af929da2c78477de6055f047871a9b9722b8435f086f72e33748da87c33', 'pending', '2025-12-07 16:28:21', '2025-12-07 16:28:21');
INSERT INTO `pending_verifications` VALUES ('22', '68', '22-03521', 'a491e96fe3b686546622173dcf9f696deefd44c8f81cad7be6a0bac691fa6568', 'pending', '2025-12-07 16:29:43', '2025-12-07 16:29:43');
INSERT INTO `pending_verifications` VALUES ('23', '69', '32-27263', '66790fb95e7465094fe1f10fac200e94e1e94410d38ead06aae1fe719067db26', 'pending', '2025-12-07 16:33:21', '2025-12-07 16:33:21');
INSERT INTO `pending_verifications` VALUES ('24', '70', '22-03974', '5b7cde4eb98422b52e61e1bf84edf2aa62e11cfc51828a654a2b71178e51b994', 'pending', '2025-12-07 16:37:22', '2025-12-07 16:37:22');
INSERT INTO `pending_verifications` VALUES ('25', '71', '23-99764', 'd9f1e488ee44ac03bb492f7916e3ececee57e391009277d09dc08631180e0c41', 'pending', '2025-12-07 16:42:57', '2025-12-07 16:42:57');
INSERT INTO `pending_verifications` VALUES ('26', '82', '22-93263', '4a26fc55676ad5bbcd2a0061744910dcd893f0ff6612e33c8cf6caf1902f852e', 'pending', '2026-01-21 13:48:37', '2026-01-21 13:48:37');
INSERT INTO `pending_verifications` VALUES ('27', '83', '22-36871', '09fe0624e795659dd827a3938abc141ba5e7324b9446f7ee8d900f6dfb343483', 'pending', '2026-01-21 13:49:42', '2026-01-21 13:49:42');


-- Table structure for table `permission_requests`
DROP TABLE IF EXISTS `permission_requests`;
CREATE TABLE `permission_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','denied') NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `permission_requests`


-- Table structure for table `permissions`
DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `permissions`


-- Table structure for table `practice_answers`
DROP TABLE IF EXISTS `practice_answers`;
CREATE TABLE `practice_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` int(10) unsigned NOT NULL,
  `term_id` int(10) unsigned NOT NULL,
  `item_type` enum('mc','tf','sa') NOT NULL,
  `user_answer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`user_answer`)),
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `time_ms` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_practice_answers_term` (`term_id`),
  KEY `idx_practice_answers_session` (`session_id`),
  CONSTRAINT `fk_practice_answers_session` FOREIGN KEY (`session_id`) REFERENCES `practice_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_practice_answers_term` FOREIGN KEY (`term_id`) REFERENCES `practice_terms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `practice_answers`


-- Table structure for table `practice_categories`
DROP TABLE IF EXISTS `practice_categories`;
CREATE TABLE `practice_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#6c757d',
  `icon` varchar(50) DEFAULT 'folder',
  `created_by` int(11) DEFAULT NULL,
  `section_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_name_user` (`name`,`created_by`),
  KEY `idx_name` (`name`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_practice_categories_section` (`section_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `practice_categories`
INSERT INTO `practice_categories` VALUES ('1', 'Science', 'Science related practice sets', '#28a745', 'flask', NULL, NULL, '2025-11-30 00:49:38', '2025-11-30 00:49:38', '1');
INSERT INTO `practice_categories` VALUES ('2', 'Mathematics', 'Math and calculation practice', '#007bff', 'calculator', NULL, NULL, '2025-11-30 00:49:38', '2025-11-30 00:49:38', '1');
INSERT INTO `practice_categories` VALUES ('3', 'English', 'Language and literature practice', '#ffc107', 'book', NULL, NULL, '2025-11-30 00:49:38', '2025-11-30 00:49:38', '1');
INSERT INTO `practice_categories` VALUES ('4', 'History', 'Historical facts and events', '#6f42c1', 'landmark', NULL, NULL, '2025-11-30 00:49:38', '2025-11-30 00:49:38', '1');
INSERT INTO `practice_categories` VALUES ('5', 'Geography', 'Maps, locations, and earth science', '#17a2b8', 'globe', NULL, NULL, '2025-11-30 00:49:38', '2025-11-30 00:49:38', '1');
INSERT INTO `practice_categories` VALUES ('6', 'Uncategorized', 'Default category for uncategorized items', '#6c757d', 'folder', NULL, NULL, '2025-11-30 00:49:38', '2025-11-30 00:49:38', '1');
INSERT INTO `practice_categories` VALUES ('13', 'My Custom Category', 'A custom category for testing', '#ff6b6b', 'star', '1', NULL, '2025-11-30 01:51:02', '2025-11-30 01:51:02', '1');
INSERT INTO `practice_categories` VALUES ('16', 'Biology', NULL, '#6c757d', 'folder', '36', NULL, '2025-12-10 21:01:01', '2025-12-10 21:01:01', '1');


-- Table structure for table `practice_sessions`
DROP TABLE IF EXISTS `practice_sessions`;
CREATE TABLE `practice_sessions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `set_id` int(10) unsigned NOT NULL,
  `mode` enum('flashcards','learn','test') NOT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_practice_sessions_user` (`user_id`),
  KEY `fk_practice_sessions_set` (`set_id`),
  CONSTRAINT `fk_practice_sessions_set` FOREIGN KEY (`set_id`) REFERENCES `practice_sets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_practice_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `practice_sessions`
INSERT INTO `practice_sessions` VALUES ('12', '36', '8', 'flashcards', NULL, '2025-09-21 09:49:04', NULL);
INSERT INTO `practice_sessions` VALUES ('13', '36', '8', 'flashcards', NULL, '2025-09-21 09:50:12', NULL);
INSERT INTO `practice_sessions` VALUES ('18', '36', '8', 'flashcards', NULL, '2025-09-21 19:35:44', NULL);
INSERT INTO `practice_sessions` VALUES ('20', '36', '10', 'flashcards', '{\"type\":\"mc\",\"count\":10,\"shuffle\":true}', '2025-09-25 20:19:45', NULL);
INSERT INTO `practice_sessions` VALUES ('23', '36', '10', 'flashcards', NULL, '2025-11-30 09:50:32', NULL);


-- Table structure for table `practice_set_categories`
DROP TABLE IF EXISTS `practice_set_categories`;
CREATE TABLE `practice_set_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `practice_set_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_set_category` (`practice_set_id`,`category_id`),
  KEY `idx_practice_set_id` (`practice_set_id`),
  KEY `idx_category_id` (`category_id`),
  CONSTRAINT `practice_set_categories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `practice_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `practice_set_categories`
INSERT INTO `practice_set_categories` VALUES ('1', '7', '1', '2025-11-30 01:28:40');
INSERT INTO `practice_set_categories` VALUES ('2', '8', '2', '2025-11-30 01:28:40');
INSERT INTO `practice_set_categories` VALUES ('3', '9', '3', '2025-11-30 01:28:40');
INSERT INTO `practice_set_categories` VALUES ('4', '10', '1', '2025-11-30 01:28:40');


-- Table structure for table `practice_sets`
DROP TABLE IF EXISTS `practice_sets`;
CREATE TABLE `practice_sets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` bigint(20) unsigned NOT NULL,
  `section_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tags`)),
  `visibility` enum('private') NOT NULL DEFAULT 'private',
  `quiz_mode` enum('flashcards','mcq','true_false','short_answer','mixed') NOT NULL DEFAULT 'flashcards',
  `quiz_settings` text DEFAULT NULL,
  `time_limit` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Total time limit in seconds, 0 = no limit',
  `time_per_question` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Time per question in seconds, 0 = no limit',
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
  `category` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_practice_sets_owner` (`owner_id`),
  KEY `idx_practice_sets_category` (`category`),
  KEY `idx_practice_sets_quiz_mode` (`quiz_mode`),
  KEY `idx_practice_sets_last_studied` (`last_studied_at`),
  KEY `idx_practice_sets_section` (`section_id`),
  CONSTRAINT `fk_practice_sets_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `practice_sets`
INSERT INTO `practice_sets` VALUES ('8', '36', NULL, 'Math', NULL, NULL, 'private', 'flashcards', NULL, '0', '0', '0', '0', '1', '0', '0', '1', '0', '0', '1', '2025-09-21 07:58:19', NULL, '2025-09-21 19:34:51', NULL);
INSERT INTO `practice_sets` VALUES ('10', '36', NULL, 'Math 2', NULL, NULL, 'private', 'true_false', NULL, '0', '0', '1', '1', '1', '1', '0', '0', '0', '0', '0', '2025-09-21 08:54:49', NULL, '2025-09-22 01:12:39', NULL);
INSERT INTO `practice_sets` VALUES ('12', '36', NULL, 'Quiz Practice', NULL, '[]', 'private', '', NULL, '0', '0', '0', '0', '1', '0', '0', '1', '0', '0', '1', '2025-11-30 09:53:12', '2025-11-30 09:53:12', NULL, 'Biology');
INSERT INTO `practice_sets` VALUES ('13', '36', NULL, 'Quiz', NULL, '[]', 'private', 'true_false', NULL, '0', '0', '0', '0', '1', '0', '0', '1', '0', '0', '1', '2025-11-30 10:27:51', '2025-11-30 10:52:46', NULL, NULL);
INSERT INTO `practice_sets` VALUES ('14', '36', NULL, 'Math 3', NULL, '[]', 'private', '', NULL, '0', '0', '0', '0', '1', '0', '0', '1', '0', '0', '1', '2026-01-03 21:49:30', '2026-01-03 21:49:30', NULL, NULL);


-- Table structure for table `practice_terms`
DROP TABLE IF EXISTS `practice_terms`;
CREATE TABLE `practice_terms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `set_id` int(10) unsigned NOT NULL,
  `term` varchar(1000) NOT NULL,
  `definition` text NOT NULL,
  `explanation` text DEFAULT NULL,
  `image_url` varchar(1024) DEFAULT NULL,
  `extra` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_practice_terms_set` (`set_id`),
  CONSTRAINT `fk_practice_terms_set` FOREIGN KEY (`set_id`) REFERENCES `practice_sets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `practice_terms`
INSERT INTO `practice_terms` VALUES ('7', '8', '3x3 is 9', 'True', NULL, NULL, NULL, '2025-09-21 07:58:19', NULL);
INSERT INTO `practice_terms` VALUES ('8', '8', '2x5 is 11', 'False', NULL, NULL, NULL, '2025-09-21 07:58:19', NULL);
INSERT INTO `practice_terms` VALUES ('11', '10', '1+1 is 3', 'False', NULL, NULL, NULL, '2025-09-21 11:25:23', NULL);
INSERT INTO `practice_terms` VALUES ('12', '10', '2x2 is 4', 'True', NULL, NULL, NULL, '2025-09-21 11:25:23', NULL);
INSERT INTO `practice_terms` VALUES ('13', '10', '1 + 100 = 100', 'False', NULL, NULL, NULL, '2025-09-21 11:25:23', NULL);
INSERT INTO `practice_terms` VALUES ('20', '12', '1 + 1', '2', NULL, NULL, NULL, '2025-11-30 09:53:12', NULL);
INSERT INTO `practice_terms` VALUES ('21', '12', '2 + 2', '4', NULL, NULL, NULL, '2025-11-30 09:53:12', NULL);
INSERT INTO `practice_terms` VALUES ('28', '13', '1 + 1 is 2', 'True', 'because 1 + 1 is 2', NULL, '{\"tfCorrect\":true,\"explanation\":\"because 1 + 1 is 2\"}', '2025-11-30 10:52:46', NULL);
INSERT INTO `practice_terms` VALUES ('29', '14', '1 + 1', '2', NULL, NULL, '{\"choices\":[\"2\",\"1\",\"3\",\"5\"],\"correctIndex\":0}', '2026-01-03 21:49:31', NULL);


-- Table structure for table `pre_approved_ids`
DROP TABLE IF EXISTS `pre_approved_ids`;
CREATE TABLE `pre_approved_ids` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` varchar(20) NOT NULL COMMENT 'Student ID (22-08364) or Faculty ID (F-23-101)',
  `email` varchar(100) DEFAULT NULL COMMENT 'Optional: Pre-approved email',
  `type` enum('student','faculty') NOT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `status` enum('pending','used') NOT NULL DEFAULT 'pending',
  `user_id` bigint(10) unsigned DEFAULT NULL COMMENT 'Links to users.id after registration',
  `created_by` bigint(10) unsigned DEFAULT NULL COMMENT 'Admin who added this ID',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_id_number` (`id_number`),
  UNIQUE KEY `ux_preapproval_idnumber` (`id_number`),
  KEY `idx_type_status` (`type`,`status`),
  KEY `fk_user` (`user_id`),
  KEY `fk_created_by` (`created_by`),
  KEY `ix_preapproved_status` (`status`),
  KEY `idx_preapproved_section` (`section_id`),
  KEY `idx_subject_id` (`subject_id`),
  CONSTRAINT `fk_preapproval_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_preapproved_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_preapproved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `pre_approved_ids`
INSERT INTO `pre_approved_ids` VALUES ('1', '22-10001', 'student1@example.com', 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, '1', '2025-06-07 06:39:52', '2025-06-07 06:39:52');
INSERT INTO `pre_approved_ids` VALUES ('2', '22-10002', 'student2@example.com', 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, '1', '2025-06-07 06:39:52', '2025-06-07 06:39:52');
INSERT INTO `pre_approved_ids` VALUES ('4', 'F-20002', 'faculty2@example.com', 'faculty', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, '1', '2025-06-07 06:39:52', '2025-06-07 06:39:52');
INSERT INTO `pre_approved_ids` VALUES ('5', 'F-10-10001', NULL, 'faculty', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, '5', '2025-06-11 12:05:29', '2025-06-11 12:05:29');
INSERT INTO `pre_approved_ids` VALUES ('8', '22-08364', NULL, 'student', NULL, NULL, 'Mark Joseph', 'Manalo', 'Martinez', 'used', NULL, '5', '2025-08-14 16:42:35', '2025-08-14 16:43:23');
INSERT INTO `pre_approved_ids` VALUES ('9', '22-08365', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', '37', '5', '2025-11-05 20:05:31', '2025-11-05 20:05:45');
INSERT INTO `pre_approved_ids` VALUES ('11', '22-09876', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, '5', '2025-11-11 08:00:12', '2025-11-11 08:00:21');
INSERT INTO `pre_approved_ids` VALUES ('12', '22-08756', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, '5', '2025-11-13 11:37:28', '2025-11-13 11:37:28');
INSERT INTO `pre_approved_ids` VALUES ('13', '22-11111', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, '5', '2025-11-13 11:38:14', '2025-12-04 09:48:54');
INSERT INTO `pre_approved_ids` VALUES ('14', '22-07704', NULL, 'student', '7', NULL, NULL, NULL, NULL, 'used', NULL, '5', '2025-11-26 16:43:11', '2025-11-26 18:19:10');
INSERT INTO `pre_approved_ids` VALUES ('15', '22-09757', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', '44', '5', '2025-11-26 18:21:16', '2025-11-26 18:22:32');
INSERT INTO `pre_approved_ids` VALUES ('16', '22-45223', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, '5', '2025-11-26 18:23:32', '2025-11-26 18:24:05');
INSERT INTO `pre_approved_ids` VALUES ('18', '22-64521', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-11-28 10:27:11', '2025-11-28 10:28:14');
INSERT INTO `pre_approved_ids` VALUES ('19', '22-08374', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2025-11-28 15:28:25', '2025-11-28 15:28:25');
INSERT INTO `pre_approved_ids` VALUES ('20', '23-00001', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2025-12-09 00:34:10', '2025-12-09 00:34:10');
INSERT INTO `pre_approved_ids` VALUES ('21', '23-00002', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2025-12-09 00:34:10', '2025-12-09 00:34:10');
INSERT INTO `pre_approved_ids` VALUES ('22', '23-00003', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2025-12-09 00:34:10', '2025-12-09 00:34:10');
INSERT INTO `pre_approved_ids` VALUES ('23', '23-00004', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-12-09 00:34:10', '2025-12-09 14:27:01');
INSERT INTO `pre_approved_ids` VALUES ('24', '23-00005', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-12-09 00:34:10', '2025-12-09 14:18:39');
INSERT INTO `pre_approved_ids` VALUES ('25', '23-99764', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-12-09 03:19:39', '2025-12-09 08:40:17');
INSERT INTO `pre_approved_ids` VALUES ('26', '22-03974', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-12-09 08:11:34', '2025-12-09 08:46:13');
INSERT INTO `pre_approved_ids` VALUES ('27', '32-27263', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-12-09 08:52:24', '2025-12-09 08:52:31');
INSERT INTO `pre_approved_ids` VALUES ('28', '22-21343', 'mech0titan23@gmail.com', 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2025-12-09 02:25:27', '2025-12-09 09:25:27');
INSERT INTO `pre_approved_ids` VALUES ('29', '22-63532', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2026-01-06 11:23:43', '2026-01-06 11:23:43');
INSERT INTO `pre_approved_ids` VALUES ('30', '22-36871', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2026-01-21 13:51:52', '2026-01-21 13:52:09');
INSERT INTO `pre_approved_ids` VALUES ('32', '22-03847', NULL, 'student', NULL, NULL, NULL, NULL, NULL, 'used', NULL, NULL, '2026-01-21 13:59:15', '2026-01-21 14:00:19');
INSERT INTO `pre_approved_ids` VALUES ('33', '24-08476', NULL, 'student', NULL, NULL, 'Mark Joseph', 'Manalo', 'Martinez', 'used', NULL, NULL, '2026-01-25 17:13:05', '2026-01-25 17:39:13');
INSERT INTO `pre_approved_ids` VALUES ('34', '25-09634', NULL, 'student', NULL, NULL, 'Mark Joseph', 'Manalo', 'Martinez', 'used', NULL, NULL, '2026-01-29 17:40:56', '2026-01-29 17:42:06');
INSERT INTO `pre_approved_ids` VALUES ('35', '25-08364', NULL, 'student', NULL, NULL, 'Mark Joseph', 'Manalo', 'Martinez', 'used', NULL, NULL, '2026-01-29 18:17:36', '2026-01-29 18:19:08');


-- Table structure for table `resource_access_logs`
DROP TABLE IF EXISTS `resource_access_logs`;
CREATE TABLE `resource_access_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `resource_id` int(11) NOT NULL,
  `action` enum('view','download','stream') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`,`action`),
  KEY `idx_resource_action` (`resource_id`,`action`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_ral_resource_created` (`resource_id`,`created_at`),
  KEY `idx_ral_action` (`action`),
  KEY `idx_ral_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_access_logs`


-- Table structure for table `resource_categories`
DROP TABLE IF EXISTS `resource_categories`;
CREATE TABLE `resource_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `color` varchar(7) DEFAULT '#667eea',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_category_name` (`name`),
  KEY `idx_resource_categories_created_by` (`created_by`),
  CONSTRAINT `fk_resource_categories_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_categories`
INSERT INTO `resource_categories` VALUES ('9', 'Health', '#198754', '38', '2025-11-17 07:07:19', '2025-11-17 07:07:19');
INSERT INTO `resource_categories` VALUES ('10', 'Mathematics', '#192E86', '38', '2025-11-17 10:45:20', '2025-11-17 10:45:20');
INSERT INTO `resource_categories` VALUES ('11', 'Nursing', '#631986', '38', '2025-11-28 09:37:56', '2025-11-28 09:37:56');
INSERT INTO `resource_categories` VALUES ('12', 'Exam', '#6F42C1', '38', '2026-01-06 16:39:40', '2026-01-06 16:39:40');


-- Table structure for table `resource_comment_reactions`
DROP TABLE IF EXISTS `resource_comment_reactions`;
CREATE TABLE `resource_comment_reactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `comment_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `reaction_type` enum('like','love','helpful','insightful') NOT NULL DEFAULT 'like',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_comment_reaction` (`user_id`,`comment_id`),
  KEY `idx_comment_id` (`comment_id`),
  CONSTRAINT `fk_comment_reactions_comment` FOREIGN KEY (`comment_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_comment_reactions`


-- Table structure for table `resource_comments`
DROP TABLE IF EXISTS `resource_comments`;
CREATE TABLE `resource_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `comment` text NOT NULL,
  `is_edited` tinyint(1) DEFAULT 0,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_resource_id` (`resource_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_parent_id` (`parent_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_resource_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `resource_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_comments_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_comments`


-- Table structure for table `resource_notes`
DROP TABLE IF EXISTS `resource_notes`;
CREATE TABLE `resource_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `note_text` text NOT NULL,
  `timestamp_seconds` int(11) DEFAULT NULL,
  `is_private` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_resource_user` (`resource_id`,`user_id`),
  KEY `idx_timestamp` (`timestamp_seconds`),
  KEY `fk_resource_notes_user` (`user_id`),
  CONSTRAINT `fk_resource_notes_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_notes`


-- Table structure for table `resource_progress`
DROP TABLE IF EXISTS `resource_progress`;
CREATE TABLE `resource_progress` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `resource_id` int(11) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `progress_percent` decimal(5,2) DEFAULT 0.00,
  `last_position` int(11) DEFAULT 0,
  `completed` tinyint(1) DEFAULT 0,
  `last_accessed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_resource_progress` (`user_id`,`resource_id`),
  KEY `idx_completed` (`completed`),
  KEY `idx_last_accessed` (`last_accessed_at`),
  KEY `fk_resource_progress_resource` (`resource_id`),
  KEY `idx_rp_user_resource` (`user_id`,`resource_id`),
  CONSTRAINT `fk_resource_progress_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_progress_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_progress`
INSERT INTO `resource_progress` VALUES ('1', '21', '36', '12.00', '73', '0', '2025-12-30 09:58:50', NULL, '2025-12-30 09:58:50', '2025-12-30 09:59:06');


-- Table structure for table `resource_saves`
DROP TABLE IF EXISTS `resource_saves`;
CREATE TABLE `resource_saves` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `resource_id` int(11) NOT NULL,
  `position` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_resource` (`user_id`,`resource_id`),
  UNIQUE KEY `uniq_rs_pair` (`user_id`,`resource_id`),
  KEY `idx_user_position` (`user_id`,`position`),
  KEY `idx_resource_id` (`resource_id`),
  KEY `idx_rs_user` (`user_id`),
  KEY `idx_rs_resource` (`resource_id`),
  KEY `idx_rs_user_resource` (`user_id`,`resource_id`),
  CONSTRAINT `fk_resource_saves_resource` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_saves_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_saves`


-- Table structure for table `resource_user_categories`
DROP TABLE IF EXISTS `resource_user_categories`;
CREATE TABLE `resource_user_categories` (
  `user_id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `category_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`,`resource_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `resource_user_categories`
INSERT INTO `resource_user_categories` VALUES ('36', '5', 'English', '2025-10-06 13:24:17', '2025-10-06 13:24:17');
INSERT INTO `resource_user_categories` VALUES ('36', '6', 'English', '2025-09-27 09:34:31', '2025-09-27 09:34:31');
INSERT INTO `resource_user_categories` VALUES ('36', '7', 'English', '2025-09-25 08:47:23', '2025-09-26 19:07:17');


-- Table structure for table `resource_views`
DROP TABLE IF EXISTS `resource_views`;
CREATE TABLE `resource_views` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `resource_id` int(11) NOT NULL,
  `student_id` bigint(20) unsigned DEFAULT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_resource` (`resource_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_viewed` (`viewed_at`),
  CONSTRAINT `resource_views_ibfk_1` FOREIGN KEY (`resource_id`) REFERENCES `faculty_resources` (`id`) ON DELETE CASCADE,
  CONSTRAINT `resource_views_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `resource_views`


-- Table structure for table `resources`
DROP TABLE IF EXISTS `resources`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `resources` AS select `faculty_resources`.`id` AS `id`,`faculty_resources`.`faculty_id` AS `faculty_id`,`faculty_resources`.`category_id` AS `category_id`,`faculty_resources`.`title` AS `title`,`faculty_resources`.`description` AS `description`,`faculty_resources`.`type` AS `type`,`faculty_resources`.`mime_type` AS `mime_type`,`faculty_resources`.`file_path` AS `file_path`,`faculty_resources`.`file_name` AS `file_name`,`faculty_resources`.`file_size` AS `size_bytes`,`faculty_resources`.`duration` AS `duration`,`faculty_resources`.`views` AS `views`,`faculty_resources`.`downloads` AS `downloads`,1 AS `allow_download`,`faculty_resources`.`is_active` AS `published`,NULL AS `deleted_at`,`faculty_resources`.`created_at` AS `created_at`,`faculty_resources`.`updated_at` AS `updated_at` from `faculty_resources`;

-- Dumping data for table `resources`
INSERT INTO `resources` VALUES ('4', '39', NULL, 'RESOURCE 1', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 11:56:10', '2025-11-15 11:56:10');
INSERT INTO `resources` VALUES ('5', '39', NULL, 'RESOURCE 1', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 12:02:04', '2025-11-15 12:02:04');
INSERT INTO `resources` VALUES ('6', '39', NULL, 'RESOURCE 1', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 12:20:50', '2025-11-15 12:20:50');
INSERT INTO `resources` VALUES ('7', '39', NULL, 'RESOURCE 1', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 12:28:51', '2025-11-15 12:28:51');
INSERT INTO `resources` VALUES ('8', '39', NULL, 'RESOURCE 1', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 12:28:57', '2025-11-15 12:28:57');
INSERT INTO `resources` VALUES ('9', '39', NULL, 'RESOURCE 1', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resource-1.pdf', 'resource-1.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 12:36:08', '2025-11-15 12:36:08');
INSERT INTO `resources` VALUES ('10', '39', NULL, 'resources 2', 'Test resource', 'pdf', 'application/pdf', '/simulated/pdf/resources-2.pdf', 'resources-2.pdf', '512000', NULL, '0', '0', '1', '1', NULL, '2025-11-15 12:37:19', '2025-11-15 12:37:19');
INSERT INTO `resources` VALUES ('11', '38', '9', 'pdf1', '', 'pdf', 'application/pdf', 'uploads/resources/pdf/resource_pdf_691a6c9a421cc.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2025-11-17 08:30:18', '2025-11-17 08:30:18');
INSERT INTO `resources` VALUES ('12', '38', '9', 'pdf2', '', 'pdf', 'application/pdf', 'uploads/resources/pdf/resource_pdf_691a6d8bc8ace.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2025-11-17 08:34:19', '2025-11-17 08:34:19');
INSERT INTO `resources` VALUES ('13', '38', '9', 'pdf3', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a7b08317d8.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2025-11-17 09:31:52', '2025-11-17 09:31:52');
INSERT INTO `resources` VALUES ('14', '38', '9', 'pdf4', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a7bc3d6494.pdf', 'Chapter-2 (1).pdf', '295659', NULL, '0', '0', '1', '1', NULL, '2025-11-17 09:35:00', '2025-11-17 09:35:00');
INSERT INTO `resources` VALUES ('15', '38', '9', 'pdf5', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_691a8190d974f.pdf', 'CHAPTER-3.pdf', '192109', NULL, '0', '0', '1', '1', NULL, '2025-11-17 09:59:44', '2025-11-17 09:59:44');
INSERT INTO `resources` VALUES ('16', '38', '10', 'video1', '', 'video', 'video/mp4', '/NewFolder/uploads/resources/video/resource_video_691a82da93933.mp4', 'Sample-BBB-MP4.mp4', '158008374', NULL, '0', '0', '1', '1', NULL, '2025-11-17 10:05:14', '2025-11-22 01:04:31');
INSERT INTO `resources` VALUES ('17', '38', '9', 'pdf1', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_69209276aebe0.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2025-11-22 00:25:26', '2025-11-22 00:25:26');
INSERT INTO `resources` VALUES ('18', '38', '9', 'pdf 8', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6929026562979.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2025-11-28 10:01:09', '2025-12-09 22:34:44');
INSERT INTO `resources` VALUES ('19', '38', '9', 'Module 1', 'hello', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6944999eef512.pdf', 'Chapter-5-Part1.1-2.pdf', '244841', NULL, '0', '0', '1', '1', NULL, '2025-12-19 08:17:35', '2025-12-19 08:17:35');
INSERT INTO `resources` VALUES ('20', '38', '9', 'pdf 10', 'hi ', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_694573f22b60f.pdf', 'Finals-Requirement-Presentation-Schedule-and-Requirements.pdf', '70035', NULL, '0', '0', '1', '1', NULL, '2025-12-19 23:49:06', '2025-12-19 23:49:06');
INSERT INTO `resources` VALUES ('21', '38', NULL, 'video 2', '', 'video', 'video/mp4', '/NewFolder/uploads/resources/video/resource_video_6945798094487.mp4', 'Sample-BBB-MP4 (1).mp4', '158008374', NULL, '0', '0', '1', '1', NULL, '2025-12-20 00:12:48', '2025-12-20 00:12:48');
INSERT INTO `resources` VALUES ('22', '38', NULL, 'pdf5', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_697068068d06b.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2026-01-21 13:45:42', '2026-01-21 13:45:42');
INSERT INTO `resources` VALUES ('23', '38', NULL, 'pdf 10', '', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_69706cfde7e2c.pdf', 'SIA413-MODULE_CHAPTER1-3.pdf', '4231040', NULL, '0', '0', '1', '1', NULL, '2026-01-21 14:06:53', '2026-01-21 14:06:53');
INSERT INTO `resources` VALUES ('24', '38', NULL, 'pdf2', 'hi', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_6971ee36ced08.pdf', 'Blue Simple Professional CV Resume.pdf', '139554', NULL, '0', '0', '1', '1', NULL, '2026-01-22 17:30:30', '2026-01-22 17:30:30');
INSERT INTO `resources` VALUES ('25', '38', NULL, 'dasdasd', 'asd', 'pdf', 'application/pdf', '/NewFolder/uploads/resources/pdf/resource_pdf_697200fb41727.pdf', 'Blue Simple Professional CV Resume.pdf', '139554', NULL, '0', '0', '1', '1', NULL, '2026-01-22 18:50:35', '2026-01-22 18:50:35');


-- Table structure for table `role_permissions`
DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `role_permissions`


-- Table structure for table `roles`
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `roles`


-- Table structure for table `section_faculty`
DROP TABLE IF EXISTS `section_faculty`;
CREATE TABLE `section_faculty` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_id` bigint(20) unsigned NOT NULL,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `course_id` int(11) NOT NULL DEFAULT 0,
  `primary_contact` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Marks primary faculty for the section',
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_sf_course` (`section_id`,`faculty_id`,`course_id`),
  KEY `idx_section_faculty_section` (`section_id`),
  KEY `idx_section_faculty_faculty` (`faculty_id`),
  KEY `idx_section_faculty_status` (`status`),
  KEY `fk_section_faculty_assigned_by` (`assigned_by`),
  KEY `idx_sf_section` (`section_id`),
  KEY `idx_sf_faculty` (`faculty_id`),
  KEY `idx_sf_section_course` (`section_id`,`course_id`),
  KEY `idx_sf_course_id` (`course_id`),
  KEY `idx_sf_faculty_id` (`faculty_id`),
  KEY `idx_sf_section_id` (`section_id`),
  KEY `idx_sf_status` (`status`),
  KEY `idx_sf_section_faculty` (`section_id`,`faculty_id`),
  CONSTRAINT `fk_section_faculty_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_section_faculty_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_section_faculty_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `section_faculty`
INSERT INTO `section_faculty` VALUES ('44', '7', '38', '33', '0', NULL, '2025-12-17 12:56:41', 'active');


-- Table structure for table `section_students`
DROP TABLE IF EXISTS `section_students`;
CREATE TABLE `section_students` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL COMMENT 'Admin or automation user ID',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','completed','transferred','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_section_student_unique` (`section_id`,`student_id`),
  UNIQUE KEY `uniq_ss_pair` (`section_id`,`student_id`),
  KEY `idx_section_students_section` (`section_id`),
  KEY `idx_section_students_student` (`student_id`),
  KEY `idx_section_students_status` (`status`),
  KEY `fk_section_students_assigned_by` (`assigned_by`),
  KEY `idx_ss_section` (`section_id`),
  KEY `idx_ss_student` (`student_id`),
  KEY `idx_ss_section_id` (`section_id`),
  KEY `idx_ss_student_id` (`student_id`),
  KEY `idx_ss_status` (`status`),
  KEY `idx_ss_student_covering` (`student_id`,`section_id`),
  KEY `idx_ss_student_section` (`student_id`,`section_id`),
  CONSTRAINT `fk_section_students_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_section_students_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_section_students_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `section_students`
INSERT INTO `section_students` VALUES ('8', '7', '36', '5', '2025-11-16 22:33:41', 'active');
INSERT INTO `section_students` VALUES ('11', '7', '45', '5', '2025-11-26 18:30:57', 'active');
INSERT INTO `section_students` VALUES ('12', '7', '55', '5', '2025-12-06 19:31:13', 'active');
INSERT INTO `section_students` VALUES ('13', '7', '37', '5', '2025-12-08 23:59:30', 'active');
INSERT INTO `section_students` VALUES ('14', '3', '43', '5', '2025-12-08 23:59:30', 'active');
INSERT INTO `section_students` VALUES ('15', '3', '44', '5', '2025-12-08 23:59:30', 'active');
INSERT INTO `section_students` VALUES ('16', '4', '45', '5', '2025-12-08 23:59:30', 'active');


-- Table structure for table `section_subjects`
DROP TABLE IF EXISTS `section_subjects`;
CREATE TABLE `section_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `section_id` (`section_id`,`course_id`),
  KEY `idx_ss_section_course` (`section_id`,`course_id`),
  KEY `idx_ss_section_id` (`section_id`),
  KEY `idx_ss_course_id` (`course_id`),
  KEY `idx_ssub_course_id` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `section_subjects`
INSERT INTO `section_subjects` VALUES ('1', '10', '16', '2025-12-07 10:30:13');
INSERT INTO `section_subjects` VALUES ('2', '13', '16', '2025-12-08 13:31:50');
INSERT INTO `section_subjects` VALUES ('3', '13', '17', '2025-12-08 13:31:56');
INSERT INTO `section_subjects` VALUES ('4', '7', '18', '2025-12-08 14:02:19');
INSERT INTO `section_subjects` VALUES ('5', '7', '19', '2025-12-08 14:15:52');
INSERT INTO `section_subjects` VALUES ('6', '7', '20', '2025-12-08 14:20:10');
INSERT INTO `section_subjects` VALUES ('8', '7', '22', '2025-12-08 14:59:49');
INSERT INTO `section_subjects` VALUES ('10', '7', '24', '2025-12-08 15:27:54');
INSERT INTO `section_subjects` VALUES ('17', '7', '33', '2025-12-17 12:58:02');


-- Table structure for table `sections`
DROP TABLE IF EXISTS `sections`;
CREATE TABLE `sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Human readable section label (e.g. Section 1)',
  `code` varchar(50) DEFAULT NULL COMMENT 'Optional short code (e.g. SEC-1)',
  `course_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Optional link to courses table',
  `created_by` bigint(20) unsigned DEFAULT NULL COMMENT 'Admin who created the section',
  `updated_by` bigint(20) unsigned DEFAULT NULL COMMENT 'Admin who last updated the section',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `department` varchar(100) DEFAULT NULL COMMENT 'Department or program name',
  `description` text DEFAULT NULL COMMENT 'Optional section description',
  `capacity` int(10) unsigned DEFAULT NULL COMMENT 'Maximum student capacity',
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active' COMMENT 'Section status',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_sections_name` (`name`),
  UNIQUE KEY `ux_sections_code` (`code`),
  KEY `idx_sections_course` (`course_id`),
  KEY `fk_sections_created_by` (`created_by`),
  KEY `fk_sections_updated_by` (`updated_by`),
  KEY `idx_sections_status` (`status`),
  KEY `idx_sections_course_id` (`course_id`),
  KEY `idx_sections_name` (`name`),
  CONSTRAINT `fk_sections_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sections_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sections_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `sections`
INSERT INTO `sections` VALUES ('3', '4B', '4B - BSIT', NULL, NULL, NULL, '2025-11-15 10:21:27', '2025-11-16 08:10:20', 'BSIT', NULL, NULL, 'active');
INSERT INTO `sections` VALUES ('4', '4C', '4C - BSIT', NULL, NULL, NULL, '2025-11-15 10:51:13', '2025-11-16 08:10:07', 'BSIT', NULL, NULL, 'active');
INSERT INTO `sections` VALUES ('7', '4A', '4A - BSIT', '33', NULL, NULL, '2025-11-16 00:24:46', '2025-12-10 09:47:45', 'BSIT', NULL, NULL, 'active');
INSERT INTO `sections` VALUES ('8', '4D', '4D - BSIT', NULL, NULL, NULL, '2025-11-26 16:57:10', '2025-11-26 16:57:10', 'BSIT', NULL, NULL, 'active');


-- Table structure for table `security_settings`
DROP TABLE IF EXISTS `security_settings`;
CREATE TABLE `security_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `security_settings`
INSERT INTO `security_settings` VALUES ('enable_2fa', '0', '2025-05-30 00:51:51');
INSERT INTO `security_settings` VALUES ('max_login_attempts', '5', '2025-05-30 00:51:51');
INSERT INTO `security_settings` VALUES ('password_min_length', '8', '2025-05-30 00:51:51');
INSERT INTO `security_settings` VALUES ('require_numbers', '1', '2025-05-30 00:51:51');
INSERT INTO `security_settings` VALUES ('require_special', '0', '2025-05-30 00:51:51');
INSERT INTO `security_settings` VALUES ('require_uppercase', '1', '2025-05-30 00:51:51');
INSERT INTO `security_settings` VALUES ('session_timeout_minutes', '30', '2025-05-30 00:51:51');


-- Table structure for table `session_settings`
DROP TABLE IF EXISTS `session_settings`;
CREATE TABLE `session_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `timeout_minutes` int(5) NOT NULL DEFAULT 30,
  `regenerate_id` tinyint(1) NOT NULL DEFAULT 1,
  `http_only` tinyint(1) NOT NULL DEFAULT 1,
  `secure_cookie` tinyint(1) NOT NULL DEFAULT 1,
  `same_site` enum('Lax','Strict','None') NOT NULL DEFAULT 'Lax',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `session_settings`


-- Table structure for table `sessions`
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `sessions`


-- Table structure for table `student_courses`
DROP TABLE IF EXISTS `student_courses`;
CREATE TABLE `student_courses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(50) DEFAULT NULL,
  `faculty_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Assigned faculty/instructor',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','completed','dropped') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_course` (`student_id`,`course_name`,`section`),
  KEY `idx_student` (`student_id`),
  KEY `idx_faculty` (`faculty_id`),
  KEY `idx_course` (`course_name`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_student_course_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_student_course_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `student_courses`
INSERT INTO `student_courses` VALUES ('1', '37', 'Math 201', '4A', '39', '2025-10-19 18:30:13', 'active');


-- Table structure for table `system_settings`
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`),
  UNIQUE KEY `uniq_setting_key` (`setting_key`),
  KEY `idx_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `system_settings`
INSERT INTO `system_settings` VALUES ('annual_reset_date', '2025-01-01', '2025-12-04 19:57:14');
INSERT INTO `system_settings` VALUES ('annual_reset_enabled', '0', '2025-12-04 19:57:14');
INSERT INTO `system_settings` VALUES ('backup_format', 'sql', '2025-12-04 19:57:14');
INSERT INTO `system_settings` VALUES ('backup_frequency', 'daily', '2025-12-04 19:57:14');
INSERT INTO `system_settings` VALUES ('contact_email', 'cnahstestbank@gmail.com', '2025-12-04 21:28:00');
INSERT INTO `system_settings` VALUES ('enable_auto_backup', '1', '2025-12-04 19:57:14');
INSERT INTO `system_settings` VALUES ('last_auto_backup_at', '2026-02-08 14:09:14', '2026-02-08 21:09:14');
INSERT INTO `system_settings` VALUES ('organization_name', 'Pamantasan ng Lungsod ng San Pablo', '2025-12-04 21:28:00');
INSERT INTO `system_settings` VALUES ('session_timeout_admin', '0', '2026-02-08 11:21:28');
INSERT INTO `system_settings` VALUES ('session_timeout_faculty', '0', '2026-02-08 11:21:28');
INSERT INTO `system_settings` VALUES ('session_timeout_minutes', '30', '2026-02-08 11:21:28');
INSERT INTO `system_settings` VALUES ('session_timeout_student', '0', '2026-02-08 11:21:28');
INSERT INTO `system_settings` VALUES ('site_name', 'CNAHS TestBank', '2025-12-04 21:28:00');
INSERT INTO `system_settings` VALUES ('smtp_auth', '1', '2025-12-01 01:23:21');
INSERT INTO `system_settings` VALUES ('smtp_host', 'smtp.gmail.com', '2025-12-01 01:23:21');
INSERT INTO `system_settings` VALUES ('smtp_password', 'znreegfpoxcczhgv', '2025-12-01 01:23:21');
INSERT INTO `system_settings` VALUES ('smtp_port', '587', '2025-12-01 01:23:21');
INSERT INTO `system_settings` VALUES ('smtp_secure', 'tls', '2025-12-01 01:23:21');
INSERT INTO `system_settings` VALUES ('smtp_username', 'cnahstestbank@gmail.com', '2025-12-01 01:23:21');
INSERT INTO `system_settings` VALUES ('timezone', 'Asia/Manila', '2025-12-04 21:28:00');


-- Table structure for table `two_factor_settings`
DROP TABLE IF EXISTS `two_factor_settings`;
CREATE TABLE `two_factor_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `methods` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`methods`)),
  `required_for_admin` tinyint(1) NOT NULL DEFAULT 1,
  `required_for_all` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `two_factor_settings`


-- Table structure for table `user_notification_preferences`
DROP TABLE IF EXISTS `user_notification_preferences`;
CREATE TABLE `user_notification_preferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `preference_key` varchar(50) NOT NULL,
  `preference_value` varchar(10) NOT NULL DEFAULT '1',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_preference` (`user_id`,`preference_key`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `user_notification_preferences`
INSERT INTO `user_notification_preferences` VALUES ('1', '29', 'emailImportant', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('2', '36', 'emailImportant', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('3', '37', 'emailImportant', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('4', '29', 'emailGeneral', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('5', '36', 'emailGeneral', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('6', '37', 'emailGeneral', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('7', '29', 'emailEvent', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('8', '36', 'emailEvent', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('9', '37', 'emailEvent', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('10', '29', 'emailCourse', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('11', '36', 'emailCourse', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('12', '37', 'emailCourse', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('13', '29', 'pushImportant', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('14', '36', 'pushImportant', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('15', '37', 'pushImportant', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('16', '29', 'pushGeneral', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('17', '36', 'pushGeneral', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('18', '37', 'pushGeneral', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('19', '29', 'pushEvent', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('20', '36', 'pushEvent', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('21', '37', 'pushEvent', '0', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('22', '29', 'pushCourse', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('23', '36', 'pushCourse', '1', '2025-09-22 08:17:46');
INSERT INTO `user_notification_preferences` VALUES ('24', '37', 'pushCourse', '1', '2025-09-22 08:17:46');


-- Table structure for table `user_practice_categories`
DROP TABLE IF EXISTS `user_practice_categories`;
CREATE TABLE `user_practice_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `is_favorite` tinyint(1) DEFAULT 0,
  `custom_name` varchar(100) DEFAULT NULL,
  `custom_color` varchar(7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_category` (`user_id`,`category_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_category_id` (`category_id`),
  CONSTRAINT `user_practice_categories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `practice_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `user_practice_categories`
INSERT INTO `user_practice_categories` VALUES ('1', '1', '13', '0', NULL, NULL, '2025-11-30 01:51:02', '2025-11-30 01:51:02');


-- Table structure for table `user_remember_tokens`
DROP TABLE IF EXISTS `user_remember_tokens`;
CREATE TABLE `user_remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_user_remember_tokens_user` (`user_id`),
  CONSTRAINT `fk_user_remember_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `user_remember_tokens`
INSERT INTO `user_remember_tokens` VALUES ('1', '4', '$2y$10$.VrIg/CfKdK3dkvXX4/7E.4eRRBzt0Sf0CmLacFLIxfKqAWo0MC1K', '2025-07-01 05:04:22', '2025-06-01 11:04:22');
INSERT INTO `user_remember_tokens` VALUES ('2', '4', '$2y$10$zOANMUmlZr254QuqeH89meCbgkS1yiRJRncO9ug1CAIeWh4LKQXG2', '2025-07-01 05:18:25', '2025-06-01 11:18:25');
INSERT INTO `user_remember_tokens` VALUES ('3', '5', '$2y$10$n6in7DJbrG8hxZCAvxNwDede0RIiP60s4GWB9V1nyVPXAcdNfcZt6', '2025-07-11 01:45:00', '2025-06-11 07:45:00');
INSERT INTO `user_remember_tokens` VALUES ('4', '5', '$2y$10$jfJDVOk74P64Yy/T1HGxpeczXay3DXYcmDRdRI9evGsggkeDdPoBK', '2025-07-11 01:49:49', '2025-06-11 07:49:49');
INSERT INTO `user_remember_tokens` VALUES ('5', '5', '$2y$10$8rziPqwvhL//h3RdhcZ.F.XLUy5pKbNjBBVv6LAvTzf9AeIdGcGT.', '2025-07-11 01:52:53', '2025-06-11 07:52:53');
INSERT INTO `user_remember_tokens` VALUES ('6', '5', '$2y$10$tyFkzHPQ8b0gXRAi1OZRI.LzRHJ/AL3Dj.I9c5YnRkOMaYxK.KSAa', '2025-07-11 02:38:53', '2025-06-11 08:38:53');
INSERT INTO `user_remember_tokens` VALUES ('7', '5', '$2y$10$QygxMdQkx8y4J5pbNKpW6ewL7vyaI3QrgPgVonNMdLM6UkZQIoiw.', '2025-09-08 11:13:21', '2025-08-09 17:13:21');


-- Table structure for table `user_roles`
DROP TABLE IF EXISTS `user_roles`;
CREATE TABLE `user_roles` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `user_roles`


-- Table structure for table `user_settings`
DROP TABLE IF EXISTS `user_settings`;
CREATE TABLE `user_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `setting_type` varchar(50) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_setting` (`user_id`,`setting_type`,`setting_key`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_setting_type` (`setting_type`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `user_settings`
INSERT INTO `user_settings` VALUES ('1', '38', 'accessibility', 'fontSize', 'small', '2025-10-18 14:16:17', '2025-10-18 14:16:30');
INSERT INTO `user_settings` VALUES ('2', '38', 'accessibility', 'lineHeight', 'normal', '2025-10-18 14:16:17', '2025-10-18 14:16:30');
INSERT INTO `user_settings` VALUES ('3', '38', 'accessibility', 'highContrast', '0', '2025-10-18 14:16:17', '2025-10-18 14:16:30');
INSERT INTO `user_settings` VALUES ('4', '38', 'accessibility', 'reduceMotion', '0', '2025-10-18 14:16:17', '2025-10-18 14:16:30');
INSERT INTO `user_settings` VALUES ('5', '38', 'accessibility', 'focusIndicators', '1', '2025-10-18 14:16:17', '2025-10-18 14:16:30');
INSERT INTO `user_settings` VALUES ('6', '38', 'accessibility', 'screenReaderSupport', '0', '2025-10-18 14:16:17', '2025-10-18 14:16:30');
INSERT INTO `user_settings` VALUES ('79', '38', 'notifications', 'test_setting_1', '1', '2025-10-18 14:25:54', '2025-10-18 15:06:19');
INSERT INTO `user_settings` VALUES ('80', '38', 'notifications', 'test_setting_2', 'test_value', '2025-10-18 14:25:54', '2025-10-18 15:06:19');
INSERT INTO `user_settings` VALUES ('81', '38', 'notifications', 'test_setting_3', '0', '2025-10-18 14:25:54', '2025-10-18 15:06:19');
INSERT INTO `user_settings` VALUES ('100', '38', 'notifications', 'emailNewSubmissions', '0', '2025-10-18 15:09:19', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('101', '38', 'notifications', 'emailTestReminders', '0', '2025-10-18 15:09:19', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('102', '38', 'notifications', 'emailViolations', '1', '2025-10-18 15:09:19', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('106', '38', 'notifications', 'emailSystem', '1', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('107', '38', 'notifications', 'appStudentActivity', '1', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('108', '38', 'notifications', 'appExamCompletion', '1', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('109', '38', 'notifications', 'appQuestionBank', '0', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('110', '38', 'notifications', 'notificationFrequency', 'daily', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('111', '38', 'notifications', 'quietHours', 'night', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('112', '38', 'notifications', 'soundNotifications', '1', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('113', '38', 'notifications', 'browserPushNotifications', '1', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('114', '38', 'notifications', 'desktopNotifications', '0', '2025-10-18 15:09:55', '2025-10-18 16:29:50');
INSERT INTO `user_settings` VALUES ('115', '38', 'appearance', 'theme', 'light', '2025-10-18 15:10:08', '2025-10-18 15:10:08');
INSERT INTO `user_settings` VALUES ('116', '38', 'appearance', 'compactMode', '0', '2025-10-18 15:10:08', '2025-10-18 15:10:08');
INSERT INTO `user_settings` VALUES ('117', '38', 'appearance', 'sidebarExpanded', '0', '2025-10-18 15:10:08', '2025-10-18 15:10:08');
INSERT INTO `user_settings` VALUES ('118', '38', 'appearance', 'smoothAnimations', '1', '2025-10-18 15:10:08', '2025-10-18 15:10:08');


-- Table structure for table `user_single_sessions`
DROP TABLE IF EXISTS `user_single_sessions`;
CREATE TABLE `user_single_sessions` (
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `user_single_sessions`
INSERT INTO `user_single_sessions` VALUES ('4', '51o18vmharfovnss4ljen1cafl', '2025-11-05 20:04:25');
INSERT INTO `user_single_sessions` VALUES ('5', 'r4n8gtc0etmaqldtmrh5kcoa7r', '2026-02-08 19:21:31');
INSERT INTO `user_single_sessions` VALUES ('29', 'r8qt53dovqghoev71g7mbn8om3', '2025-11-11 10:10:30');
INSERT INTO `user_single_sessions` VALUES ('36', 'nkct5c90ll99uo4joa105lv7gt', '2026-01-29 18:25:03');
INSERT INTO `user_single_sessions` VALUES ('38', '68b0146kmtpoblp5vo9qrerjj5', '2026-02-05 13:01:25');
INSERT INTO `user_single_sessions` VALUES ('45', 'csknv6ifpj4tqdf6v1daioq9vr', '2025-11-26 18:27:34');
INSERT INTO `user_single_sessions` VALUES ('59', '9r635vkvrum9jkq7b1v9ke1k04', '2025-11-28 10:31:13');
INSERT INTO `user_single_sessions` VALUES ('87', 'mvvkj8jhjnkeecr3hqaghharok', '2026-01-29 18:22:16');


-- Table structure for table `user_tasks`
DROP TABLE IF EXISTS `user_tasks`;
CREATE TABLE `user_tasks` (
  `user_id` int(11) NOT NULL,
  `task_key` varchar(255) NOT NULL,
  `label` varchar(255) NOT NULL,
  `completed` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`task_key`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `user_tasks`
INSERT INTO `user_tasks` VALUES ('4', 'approve_pending_users', 'Approve pending users', '0');
INSERT INTO `user_tasks` VALUES ('4', 'backup_database', 'Backup database', '0');
INSERT INTO `user_tasks` VALUES ('4', 'review_system_logs', 'Review system logs', '0');
INSERT INTO `user_tasks` VALUES ('4', 'review_violations', 'Review violations', '0');
INSERT INTO `user_tasks` VALUES ('5', 'approve_pending_users', 'Approve pending users', '0');
INSERT INTO `user_tasks` VALUES ('5', 'backup_database', 'Backup database', '0');
INSERT INTO `user_tasks` VALUES ('5', 'review_system_logs', 'Review system logs', '0');
INSERT INTO `user_tasks` VALUES ('19', 'approve_pending_users', 'Approve pending users', '0');
INSERT INTO `user_tasks` VALUES ('19', 'backup_database', 'Backup database', '0');
INSERT INTO `user_tasks` VALUES ('19', 'review_system_logs', 'Review system logs', '0');


-- Table structure for table `users`
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  `status` enum('active','pending','inactive','suspended','deactivated') NOT NULL DEFAULT 'pending',
  `approval_otp` varchar(6) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `verification_token` varchar(255) DEFAULT NULL,
  `verification_expires` datetime DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `theme_preference` varchar(20) DEFAULT 'light',
  `phone` varchar(20) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `two_factor_secret` varchar(64) DEFAULT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `ix_users_idnumber` (`id_number`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_lastname` (`last_name`),
  KEY `idx_users_role_status` (`role`,`status`),
  KEY `idx_users_names` (`last_name`,`first_name`),
  KEY `idx_users_idnumber_status` (`id_number`,`status`),
  KEY `idx_users_email_status` (`email`,`status`),
  KEY `idx_users_username_status` (`username`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `users`
INSERT INTO `users` VALUES ('5', 'admin', 'admin', 'Admin', NULL, '12', 'mechtitan23@gmail.com', NULL, '$2y$10$fc6dcaLO/ACgcaZi6run9uj6GmASBbkluKUvIna1k44Ljm/BBvZDq', '0', 'admin', '0', 'active', NULL, NULL, NULL, NULL, '2025-06-18 07:32:51', NULL, 'dark', NULL, NULL, '2025-05-30 05:40:57', '2025-06-04 00:03:46', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('36', '22-08364', '22-08364', 'Mark Joseph', 'Manalo', 'Martinez', 'mech2titan23@gmail.com', NULL, '$2y$10$LnacpFfSrmcVK.FRRVzC7OeYKIlYIzhRAJB1VRJd9ASwX7e.IZjvi', '0', 'student', '0', 'active', '368855', '2026-02-05 02:25:05', NULL, NULL, '2025-12-17 13:24:04', NULL, 'light', NULL, NULL, NULL, '2025-10-02 09:36:28', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('37', '22-08365', '22-08365', '', '', '', 'martinezmarivic90@gmail.com', NULL, '$2y$10$1Nkc2w0QCWlNT319aIT/feJTSup0mXDcJxFiKGUQtr.6c9v1O77CW', '0', 'student', '0', 'active', '149183', '2025-11-05 20:15:45', NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, '2025-11-05 20:05:45', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('38', NULL, 'faculty_test', 'Sherwin', '', 'Quizon', '', NULL, '$2y$10$VUkCkDdZ6LeF3RZteAyYW..HGrkvOGCFeMwmPNc1CyyGSORMqRAXm', '0', 'faculty', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', '', NULL, '2025-10-05 07:52:54', '2025-11-26 18:29:13', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('39', 'F-12-12122', 'F-12-12122', 'faculty', '', 'faculty', 'faculty12345@gmail.com', NULL, '$2y$10$igTcESL5Ywj465BVC5q1ue3qIfp.y7Stc7uTLb3LdO12jQX1cQJp.', '0', 'faculty', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('43', '22-07704', '22-07704', '', '', '', 'earl.banayo@gmail.com', NULL, '$2y$10$Mt3B07H1867Ut.orud9UvuQXKgxZ6lUMucXdcGDqF4w.7ADI94jn6', '1', 'student', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, '2025-11-27 17:31:57', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('44', '22-09757', '22-09757', '', '', '', 'ramos31408@gmail.com', NULL, '$2y$10$7LwO0ajSnj/xzRJCShL1g.I8ZUEGDaRAZumkPTOf4KAClEIKPLJ9m', '0', 'student', '0', 'active', '206996', '2025-11-26 18:32:32', '7d14097f32eecab9355398367ed03c3169b66e0beb8ee1d0ec1d0bd91fb9a635', '2025-11-27 11:20:09', NULL, NULL, 'light', NULL, NULL, NULL, '2025-11-26 18:22:32', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('45', '22-45223', '22-45223', '', '', '', 'ramosdrei1408@gmail.com', NULL, '$2y$10$K12G0UqgpI0ZvURXs7xPmutF4BhYLMJHZuOhE85LhKzXA5bWcM9Ku', '0', 'student', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('52', NULL, 'earl', 'earl', 'regullano', 'banayo', 'lightningfisr@gmail.com', NULL, '$2y$10$MYjIz1lOrtSjLMJuXbHMAun8VjS332IYFhUz4CKvMF9o4kwo/vyc.', '0', 'admin', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, '2025-11-27 12:24:05', '2025-11-27 12:24:05', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('55', '22-09090', '22-09090', '', '', '', 'earljohn.banayo@gmail.com', NULL, '$2y$10$at/Oqe0UwdqE8WGDW404tunLze5p/93RXAvIj.pimc4Epdi21d/eu', '0', 'student', '0', 'active', NULL, NULL, 'de823dc2f95f415f8bb316cd3d6e696e97daab4866b89bfb67241c151b9a231b', '2025-11-28 05:44:37', NULL, NULL, 'light', NULL, NULL, NULL, '2025-11-27 17:32:10', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('58', NULL, 'dhsdas', 'hdsadjas', '', 'asdashda', 'dsahdsa@gmail.com', NULL, '$2y$10$w.w0ss4ycfQ82km7rZNiIubuUucwuVzIwwqmHg3Kb.hB/68EPXZEm', '0', 'faculty', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, '2025-11-27 23:46:00', '2025-11-27 23:46:00', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('61', '22-64938', '22-64938', '', '', '', 'sdasda@gmail.com', NULL, '$2y$10$RW30CBlJxXujv.0mOsaFx.PnrDON1bR85RSv4ThL0ZJB3V/qnA2Ie', '0', 'student', '0', 'pending', NULL, NULL, '50e83747eb2558842e48d34748518158e64e6b924cfe4ebbdb70fdac6fd9e09b', '2025-11-29 08:29:48', NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('65', '23-32103', '23-32103', '', '', '', 'hasdas@gmail.com', NULL, '$2y$10$UX68o4tozafURkoyl2vuM.1LsOVi4BSRjlx8vFW.BwG5UH6hzNJrG', '0', 'student', '0', 'pending', NULL, NULL, '48a7122d44d09e02db37da1e1790cf54c54a374b3f0d5c27499b71a1c186c1d8', '2025-12-08 06:54:03', NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('66', '23-32104', '23-32104', '', '', '', 'hasdass@gmail.com', NULL, '$2y$10$IcUBu7vR2bS560DSR9zRs.xEog4VnQyeM8R1y71NV8biWPx4JAsim', '0', 'student', '0', 'pending', NULL, NULL, '40bd3dfeac3dde1fce99bcd8c9cd47ffb69cb02400be13341634b2bc87909c9d', '2025-12-08 09:22:05', NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('67', '23-94831', '23-94831', '', '', '', 'dasdasdw@gmail.com', NULL, '$2y$10$xig48Fat62pW9rTCgfqhReFjIrAzx/FOGTAPOp690rLNuL8cm/ppq', '0', 'student', '0', 'pending', NULL, NULL, '62489af929da2c78477de6055f047871a9b9722b8435f086f72e33748da87c33', '2025-12-08 09:28:21', NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('68', '22-03521', '22-03521', '', '', '', 'loklok@gmail.com', NULL, '$2y$10$kpju/cMFVyPaG9upknc/t.rXeJtdVQ0yRf4jXUoSljZfsMv2Icj/i', '0', 'student', '0', 'pending', NULL, NULL, 'a491e96fe3b686546622173dcf9f696deefd44c8f81cad7be6a0bac691fa6568', '2025-12-08 09:29:43', NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('69', '32-27263', '32-27263', '', '', '', 'losdas@gmail.com', NULL, '$2y$10$3oGuAamQWty7LIU5IE92teZBD7rjK8ySRjbFIgbB4TKMF6XZDjWCq', '0', 'student', '0', '', NULL, NULL, '66790fb95e7465094fe1f10fac200e94e1e94410d38ead06aae1fe719067db26', '2025-12-08 09:33:21', NULL, NULL, 'light', NULL, NULL, NULL, '2025-12-09 08:52:31', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('70', '22-03974', '22-03974', '', '', '', 'passsds@gmail.com', NULL, '$2y$10$V/ZLOQOuGLlbi0sjuoJyTewylR5fYAOwD2FemLgegDpTYsBCSuPKS', '0', 'student', '0', 'active', NULL, NULL, '5b7cde4eb98422b52e61e1bf84edf2aa62e11cfc51828a654a2b71178e51b994', '2025-12-08 09:37:22', NULL, NULL, 'light', NULL, NULL, NULL, '2025-12-09 08:46:13', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('71', '23-99764', '23-99764', '', '', '', 'sasdd@gmail.com', NULL, '$2y$10$0fTywzRwjEBL5ydb4iSYBuBEmtj8gRAmOGd8vkDS.Y80hU/KqGWGe', '0', 'student', '0', 'active', NULL, NULL, 'd9f1e488ee44ac03bb492f7916e3ececee57e391009277d09dc08631180e0c41', '2025-12-08 09:42:57', NULL, NULL, 'light', NULL, NULL, NULL, '2025-12-09 08:40:17', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('79', 'TEST-STUDENT-001', 'test_student', 'Test', NULL, 'Student', 'student@test.com', NULL, '$2y$10$iNKRoQnF2fpB1TwqkaEvu.y8pvemfpssHpfdMZm0ymxuzYagtRYDG', '0', 'student', '0', 'active', NULL, NULL, NULL, NULL, '2026-01-12 21:49:04', NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('80', 'TEST-FACULTY-001', 'test_faculty', 'Test', NULL, 'Faculty', 'faculty@test.com', NULL, '$2y$10$iNKRoQnF2fpB1TwqkaEvu.y8pvemfpssHpfdMZm0ymxuzYagtRYDG', '0', 'faculty', '0', 'active', NULL, NULL, NULL, NULL, '2026-01-12 21:49:00', NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('82', '22-93263', '22-93263', '', '', '', 'mech3titan23@gmail.com', NULL, '$2y$10$SSzlaOubaUXV4hlWvlqBQ.ZHN1KMr.hwDGupTxpAHGlte5ELpyX9G', '0', 'student', '0', 'pending', NULL, NULL, '4a26fc55676ad5bbcd2a0061744910dcd893f0ff6612e33c8cf6caf1902f852e', '2026-01-22 06:48:37', NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('83', '22-36871', '22-36871', '', '', '', 'kennethbantugan02@gmail.com', NULL, '$2y$10$nKQ.ZWq8FoHHZ6iHJgOBOOmUz77PGk7bd5282lV.vw0yW409ggS1i', '0', 'student', '0', '', NULL, NULL, '09fe0624e795659dd827a3938abc141ba5e7324b9446f7ee8d900f6dfb343483', '2026-01-22 06:49:42', NULL, NULL, 'light', NULL, NULL, NULL, '2026-01-21 13:52:10', NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('84', '22-03847', '22-03847', '', '', '', 'arcillassimon@gmail.com', NULL, '$2y$10$39tFt8jABfKkDAkSh/x5FeOuphI98/c1DPkeIimXMZc2jDYuKLtxO', '1', 'student', '0', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('85', '24-08476', '24-08476', 'Mark Joseph', 'Manalo', 'Martinez', 'mech0titan23@gmail.com', NULL, '$2y$10$juoG1yQkYk/m5gjPPVjuQeHRseuociYStOQIqCXRTG8Fyqbg5UJDK', '1', 'student', '0', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('86', '25-09634', '25-09634', 'Mark Joseph', 'Manalo', 'Martinez', 'mechmech23@gmail.com', NULL, '$2y$10$0cacSHf74vkDEgFWz2ozjOaFSHIByAoYya48SrftFdQQDAPzAaDry', '1', 'student', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');
INSERT INTO `users` VALUES ('87', '25-08364', '25-08364', 'Mark Joseph', 'Manalo', 'Martinez', 'mech1titan23@gmail.com', NULL, '$2y$10$LLPgzGm3z5Nt8uolmdNijuPlJyg.fIrbTCH2ebWKNNyjA22QwExbq', '0', 'student', '0', 'active', NULL, NULL, NULL, NULL, NULL, NULL, 'light', NULL, NULL, NULL, NULL, NULL, NULL, '0', '0');


-- Table structure for table `violation_appeals`
DROP TABLE IF EXISTS `violation_appeals`;
CREATE TABLE `violation_appeals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `evidence` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`),
  KEY `student_id` (`student_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `violation_appeals`


-- Table structure for table `violation_reports`
DROP TABLE IF EXISTS `violation_reports`;
CREATE TABLE `violation_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(50) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `course` varchar(100) NOT NULL,
  `violation_type` varchar(100) NOT NULL,
  `severity` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `reported_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `violation_reports`


-- Table structure for table `violations`
DROP TABLE IF EXISTS `violations`;
CREATE TABLE `violations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `exam_session_id` int(11) NOT NULL,
  `type` varchar(100) NOT NULL,
  `severity` enum('low','medium','high','critical') DEFAULT 'medium',
  `status` enum('pending','reviewed','dismissed') DEFAULT 'pending',
  `description` text DEFAULT NULL,
  `evidence_path` varchar(255) DEFAULT NULL,
  `detected_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_violations_session` (`exam_session_id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `violations`
INSERT INTO `violations` VALUES ('5', '2', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-09 20:27:52');
INSERT INTO `violations` VALUES ('6', '2', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-09 20:27:52');
INSERT INTO `violations` VALUES ('7', '2', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-09 20:27:56');
INSERT INTO `violations` VALUES ('8', '2', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-09 20:27:56');
INSERT INTO `violations` VALUES ('9', '2', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-09 20:29:06');
INSERT INTO `violations` VALUES ('10', '2', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-09 20:29:06');
INSERT INTO `violations` VALUES ('11', '2', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-09 20:49:43');
INSERT INTO `violations` VALUES ('12', '3', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-09 20:49:43');
INSERT INTO `violations` VALUES ('13', '3', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-09 20:49:46');
INSERT INTO `violations` VALUES ('14', '2', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-09 20:49:59');
INSERT INTO `violations` VALUES ('15', '1', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-10 15:28:52');
INSERT INTO `violations` VALUES ('16', '4', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-10 15:28:52');
INSERT INTO `violations` VALUES ('17', '4', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-10 15:28:54');
INSERT INTO `violations` VALUES ('18', '1', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-10 15:28:57');
INSERT INTO `violations` VALUES ('19', '1', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-10 15:29:01');
INSERT INTO `violations` VALUES ('20', '1', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-10 15:29:01');
INSERT INTO `violations` VALUES ('21', '0', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-12 10:58:16');
INSERT INTO `violations` VALUES ('22', '0', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-12 10:58:19');
INSERT INTO `violations` VALUES ('23', '5', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-12 10:58:21');
INSERT INTO `violations` VALUES ('24', '0', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-12 10:58:32');
INSERT INTO `violations` VALUES ('25', '0', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-12 10:58:32');
INSERT INTO `violations` VALUES ('26', '5', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-12 10:58:34');
INSERT INTO `violations` VALUES ('27', '0', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-12 11:00:44');
INSERT INTO `violations` VALUES ('28', '5', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-12 11:00:46');
INSERT INTO `violations` VALUES ('29', '0', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-12 11:00:49');
INSERT INTO `violations` VALUES ('30', '0', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-12 11:00:52');
INSERT INTO `violations` VALUES ('31', '0', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-12 11:00:52');
INSERT INTO `violations` VALUES ('32', '831', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-16 01:44:33');
INSERT INTO `violations` VALUES ('33', '0', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-16 01:44:35');
INSERT INTO `violations` VALUES ('34', '831', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-16 01:44:40');
INSERT INTO `violations` VALUES ('35', '0', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-16 01:44:43');
INSERT INTO `violations` VALUES ('36', '831', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-16 01:44:53');
INSERT INTO `violations` VALUES ('37', '831', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-16 01:44:53');
INSERT INTO `violations` VALUES ('38', '831', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-16 01:50:43');
INSERT INTO `violations` VALUES ('39', '0', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-16 01:50:45');
INSERT INTO `violations` VALUES ('40', '831', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-16 01:50:58');
INSERT INTO `violations` VALUES ('41', '9', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-17 19:18:14');
INSERT INTO `violations` VALUES ('42', '1', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2025-12-17 19:18:14');
INSERT INTO `violations` VALUES ('43', '1', 'Termination', 'critical', 'pending', 'Automatically detected terminated_focus_loss violation', NULL, '2025-12-17 19:18:16');
INSERT INTO `violations` VALUES ('44', '9', 'violation', 'medium', 'pending', 'Automatically detected violation violation', NULL, '2025-12-17 19:18:20');
INSERT INTO `violations` VALUES ('45', '2', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2026-01-06 16:00:40');
INSERT INTO `violations` VALUES ('46', '0', 'Focus Loss', 'medium', 'pending', 'User navigated away from exam window', NULL, '2026-01-06 16:00:40');
INSERT INTO `violations` VALUES ('47', '0', 'Focus Loss', 'medium', 'pending', 'User navigated away from exam window', NULL, '2026-01-29 07:37:46');
INSERT INTO `violations` VALUES ('48', '6', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2026-01-29 07:37:46');
INSERT INTO `violations` VALUES ('49', '7', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2026-01-29 18:10:16');
INSERT INTO `violations` VALUES ('50', '0', 'Focus Loss', 'medium', 'pending', 'User navigated away from exam window', NULL, '2026-01-29 18:10:17');
INSERT INTO `violations` VALUES ('51', '8', 'focus_loss', 'medium', 'pending', 'Automatically detected focus_loss violation', NULL, '2026-01-29 18:25:58');
INSERT INTO `violations` VALUES ('52', '0', 'Focus Loss', 'medium', 'pending', 'User navigated away from exam window', NULL, '2026-01-29 18:25:58');

SET FOREIGN_KEY_CHECKS=1;
