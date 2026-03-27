-- Create security settings table
CREATE TABLE IF NOT EXISTS `security_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `min_password_length` int(2) NOT NULL DEFAULT 12,
  `require_uppercase` tinyint(1) NOT NULL DEFAULT 1,
  `require_lowercase` tinyint(1) NOT NULL DEFAULT 1,
  `require_numbers` tinyint(1) NOT NULL DEFAULT 1,
  `require_special_chars` tinyint(1) NOT NULL DEFAULT 1,
  `password_expiry_days` int(5) NOT NULL DEFAULT 90,
  `password_history` int(2) NOT NULL DEFAULT 5,
  `max_login_attempts` int(2) NOT NULL DEFAULT 5,
  `lockout_minutes` int(4) NOT NULL DEFAULT 15,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create two-factor authentication settings table
CREATE TABLE IF NOT EXISTS `two_factor_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `methods` json DEFAULT NULL,
  `required_for_admin` tinyint(1) NOT NULL DEFAULT 1,
  `required_for_all` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create session settings table
CREATE TABLE IF NOT EXISTS `session_settings` (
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

-- Create login security settings table
CREATE TABLE IF NOT EXISTS `login_security` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `captcha_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `ip_whitelist` json DEFAULT NULL,
  `ip_blacklist` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT IGNORE INTO `security_settings` (`id`) VALUES (1);
INSERT IGNORE INTO `two_factor_settings` (`id`, `methods`) VALUES (1, '["authenticator"]');
INSERT IGNORE INTO `session_settings` (`id`) VALUES (1);
INSERT IGNORE INTO `login_security` (`id`, `ip_whitelist`, `ip_blacklist`) VALUES (1, '[]', '[]');
