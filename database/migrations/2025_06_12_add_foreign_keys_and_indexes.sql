-- Migration: Ensure pre_approved_ids and related tables have proper indexes and foreign keys

-- 1. Ensure unique index on pre_approved_ids.id_number
ALTER TABLE pre_approved_ids
  ADD UNIQUE INDEX ux_preapproval_idnumber (id_number);

-- 2. Add foreign key on pre_approved_ids.user_id -> users.id
ALTER TABLE pre_approved_ids
  ADD CONSTRAINT fk_preapproved_user
    FOREIGN KEY (user_id)
    REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL;

-- 3. Ensure pending_verifications.user_id exists and index is present
ALTER TABLE pending_verifications
  ADD INDEX ix_pv_user (user_id);
-- 4. Add foreign key on pending_verifications.user_id -> users.id
ALTER TABLE pending_verifications
  ADD CONSTRAINT fk_pv_user
    FOREIGN KEY (user_id)
    REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE;

-- 5. Indexes for status lookups
ALTER TABLE pre_approved_ids
  ADD INDEX ix_preapproved_status (status);
ALTER TABLE pending_verifications
  ADD INDEX ix_pv_status (status);

-- 6. Add foreign keys and indexes for other join tables
-- admins.user_id -> users.id
ALTER TABLE admins
  ADD INDEX ix_admins_user (user_id),
  ADD CONSTRAINT fk_admins_user
    FOREIGN KEY (user_id)
    REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE;

-- audit_logs.user_id -> users.id
ALTER TABLE audit_logs
  ADD INDEX ix_audit_user (user_id),
  ADD CONSTRAINT fk_audit_user
    FOREIGN KEY (user_id)
    REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL;

-- 7. Ensure users.id_number is indexed
ALTER TABLE users
  ADD INDEX ix_users_idnumber (id_number);
