-- Migration: add 'student' and 'faculty' to users.role enum
ALTER TABLE `users`
  MODIFY `role` ENUM('super_admin','admin','user','student','faculty')
  NOT NULL DEFAULT 'user';
