-- Migration: add 'pending' status to users.status enum
ALTER TABLE `users`
  MODIFY `status` ENUM('pending','active','inactive','suspended')
  NOT NULL DEFAULT 'pending';
