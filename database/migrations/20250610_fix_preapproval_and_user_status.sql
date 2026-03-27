-- Migration: Fix empty user status and enforce pre-approval linkage

-- 1. Correct existing users with empty status
UPDATE users
  SET status = 'pending'
  WHERE status = '';

-- 1a. Correct existing users with empty or null role to student
UPDATE users
  SET role = 'student'
  WHERE role = '' OR role IS NULL;

-- 2. Enforce non-empty status in users
ALTER TABLE users
  MODIFY COLUMN status ENUM('active','pending','inactive','suspended') NOT NULL DEFAULT 'pending';

-- 3. Add foreign key constraint on pre_approved_ids.user_id
ALTER TABLE pre_approved_ids
  ADD CONSTRAINT fk_preapproval_user
  FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL;
