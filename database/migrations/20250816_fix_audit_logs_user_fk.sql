  -- Purpose: Prevent FK violations on audit_logs.user_id when invalid/unknown user IDs are provided.
  -- Strategy: Clean existing bad rows; add BEFORE INSERT/UPDATE triggers to coerce invalid user_id to NULL.

  -- Clean existing bad references
  UPDATE `audit_logs`
  SET `user_id` = NULL
  WHERE `user_id` IS NOT NULL
    AND `user_id` NOT IN (SELECT `id` FROM `users`);

  -- Recreate triggers idempotently
  DROP TRIGGER IF EXISTS `audit_logs_bi`;
  DROP TRIGGER IF EXISTS `audit_logs_bu`;

  CREATE TRIGGER `audit_logs_bi` BEFORE INSERT ON `audit_logs`
  FOR EACH ROW
  SET NEW.`user_id` = CASE
    WHEN NEW.`user_id` IS NULL OR NEW.`user_id` = 0
         OR NOT EXISTS (SELECT 1 FROM `users` WHERE `id` = NEW.`user_id`)
    THEN NULL
    ELSE NEW.`user_id`
  END;

  CREATE TRIGGER `audit_logs_bu` BEFORE UPDATE ON `audit_logs`
  FOR EACH ROW
  SET NEW.`user_id` = CASE
    WHEN NEW.`user_id` IS NULL OR NEW.`user_id` = 0
         OR NOT EXISTS (SELECT 1 FROM `users` WHERE `id` = NEW.`user_id`)
    THEN NULL
    ELSE NEW.`user_id`
  END;
