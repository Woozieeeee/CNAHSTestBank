-- Add status and verification columns to users table
ALTER TABLE `users` 
ADD COLUMN IF NOT EXISTS `status` ENUM('pending', 'active', 'inactive', 'suspended') NOT NULL DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS `verification_token` VARCHAR(64) NULL,
ADD COLUMN IF NOT EXISTS `verification_expires` DATETIME NULL,
ADD COLUMN IF NOT EXISTS `rejection_reason` TEXT NULL;

-- Create pending_verifications table
CREATE TABLE IF NOT EXISTS `pending_verifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `id_number` VARCHAR(50) NOT NULL,
    `verification_token` VARCHAR(64) NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    `admin_notes` TEXT,
    `verified_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add index for faster lookups
CREATE INDEX idx_verification_token ON `pending_verifications`(`verification_token`);
CREATE INDEX idx_user_verification ON `pending_verifications`(`user_id`, `status`);
