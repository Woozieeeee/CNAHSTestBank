-- Migration: add must_change_password flag to users
-- Ensures pending students are forced to change password after OTP

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `must_change_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `password`;

-- Optional: initialize flag for any existing pending students
UPDATE `users`
   SET `must_change_password` = 1
 WHERE LOWER(`role`) = 'student' AND LOWER(`status`) = 'pending';
