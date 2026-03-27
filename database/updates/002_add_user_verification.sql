-- Add status column to users table
ALTER TABLE users 
ADD COLUMN status ENUM('pending', 'active', 'suspended', 'rejected') DEFAULT 'pending' AFTER `role`,
ADD COLUMN verification_token VARCHAR(255) NULL AFTER `status`,
ADD COLUMN verification_expires DATETIME NULL AFTER `verification_token`,
ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Create pending_verifications table
CREATE TABLE IF NOT EXISTS pending_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    id_number VARCHAR(50) NOT NULL,
    verification_token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Update existing users to active status
UPDATE users SET status = 'active' WHERE status IS NULL;
