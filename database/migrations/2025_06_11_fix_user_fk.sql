-- Migration: Clean up users.id_number and add FK safely
-- 1. Drop existing FK if partially created
ALTER TABLE users DROP FOREIGN KEY fk_users_preapproval_idnumber;

-- 2. Set id_number to NULL for any values not present in pre_approved_ids
UPDATE users
SET id_number = NULL
WHERE id_number IS NOT NULL
  AND id_number NOT IN (
    SELECT id_number FROM pre_approved_ids
  );

-- 3. Drop NOT NULL constraint (allow NULLs)
ALTER TABLE users
MODIFY id_number VARCHAR(20) NULL;

-- 4. Add FK with ON DELETE SET NULL
ALTER TABLE users
ADD CONSTRAINT fk_users_preapproval_idnumber
  FOREIGN KEY (id_number)
  REFERENCES pre_approved_ids (id_number)
  ON UPDATE CASCADE
  ON DELETE SET NULL;
