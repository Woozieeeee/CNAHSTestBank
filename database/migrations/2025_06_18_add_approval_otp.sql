-- Add approval_otp and otp_expires_at columns to users table
ALTER TABLE users
  ADD COLUMN approval_otp VARCHAR(6) NULL AFTER status,
  ADD COLUMN otp_expires_at DATETIME NULL AFTER approval_otp;

COMMIT;
