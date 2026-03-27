                                                                                                                                                        
-- Table for admin violation reports
CREATE TABLE IF NOT EXISTS `violation_reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(50) NOT NULL,
  `student_name` VARCHAR(255) NOT NULL,
  `course` VARCHAR(100) NOT NULL,
  `violation_type` VARCHAR(100) NOT NULL,
  `severity` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `reported_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Table for system announcements
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Table for 'Remember Me' tokens
CREATE TABLE IF NOT EXISTS `user_remember_tokens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
