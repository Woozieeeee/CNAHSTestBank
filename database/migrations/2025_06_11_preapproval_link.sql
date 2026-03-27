-- Migration: Link users.id_number to pre_approved_ids.id_number
-- 1. Set id_number for pending users from username
UPDATE users
SET id_number = username
WHERE status = 'pending';

-- 2. Set id_number for any existing users already linked in pre_approved_ids
UPDATE users u
JOIN pre_approved_ids p ON u.id = p.user_id
SET u.id_number = p.id_number
WHERE p.user_id IS NOT NULL;

-- 3. Enforce NOT NULL on users.id_number
ALTER TABLE users
MODIFY id_number varchar(20) NOT NULL;

-- 4. Add foreign key on id_number to pre_approved_ids
ALTER TABLE users
ADD CONSTRAINT fk_users_preapproval_idnumber FOREIGN KEY (id_number) REFERENCES pre_approved_ids (id_number) ON UPDATE CASCADE;
