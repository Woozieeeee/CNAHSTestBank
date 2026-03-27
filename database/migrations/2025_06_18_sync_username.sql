-- Migration 2025-06-18: Sync username with id_number for all users

START TRANSACTION;

-- For any existing user where username is NULL or differs from id_number, set username = id_number
UPDATE users
SET username = id_number
WHERE username IS NULL OR username <> id_number;

COMMIT;
