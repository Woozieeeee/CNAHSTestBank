-- Migration: Update resource_access_logs to match current schema (idempotent)
-- Date: 2025-08-20

-- Detect table
SET @tbl_exists := (
  SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs'
);

-- 1) Normalize created_at: fill NULLs, then enforce NOT NULL DEFAULT CURRENT_TIMESTAMP
SET @sql := IF(
  @tbl_exists = 1,
  'UPDATE `resource_access_logs` SET `created_at` = NOW() WHERE `created_at` IS NULL',
  'SELECT 1'
);
PREPARE _u1 FROM @sql; EXECUTE _u1; DEALLOCATE PREPARE _u1;

SET @sql := IF(
  @tbl_exists = 1,
  'ALTER TABLE `resource_access_logs` MODIFY COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
  'SELECT 1'
);
PREPARE _u2 FROM @sql; EXECUTE _u2; DEALLOCATE PREPARE _u2;

-- 2) Normalize action enum to expected set
SET @sql := IF(
  @tbl_exists = 1,
  'ALTER TABLE `resource_access_logs` MODIFY COLUMN `action` ENUM(''view'',''download'',''stream'') NOT NULL',
  'SELECT 1'
);
PREPARE _u3 FROM @sql; EXECUTE _u3; DEALLOCATE PREPARE _u3;

-- 3) Index maintenance

-- 3a) If legacy user index exists and new doesn't, ADD new then DROP legacy
SET @has_legacy_user := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_user_id'
);
SET @has_new_user := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_user'
);
SET @sql := IF(
  @tbl_exists = 1 AND @has_legacy_user > 0 AND @has_new_user = 0,
  'ALTER TABLE `resource_access_logs` ADD INDEX `idx_logs_user` (`user_id`), DROP INDEX `idx_logs_user_id`',
  'SELECT 1'
);
PREPARE _i1 FROM @sql; EXECUTE _i1; DEALLOCATE PREPARE _i1;

-- 3b) If legacy resource index exists and new doesn't, ADD new then DROP legacy
SET @has_legacy_res := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_resource_id'
);
SET @has_new_res := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_resource'
);
SET @sql := IF(
  @tbl_exists = 1 AND @has_legacy_res > 0 AND @has_new_res = 0,
  'ALTER TABLE `resource_access_logs` ADD INDEX `idx_logs_resource` (`resource_id`), DROP INDEX `idx_logs_resource_id`',
  'SELECT 1'
);
PREPARE _i2 FROM @sql; EXECUTE _i2; DEALLOCATE PREPARE _i2;

-- 3c) Ensure required indexes exist (add if missing)
SET @has_idx_user := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_user'
);
SET @sql := IF(
  @tbl_exists = 1 AND @has_idx_user = 0,
  'ALTER TABLE `resource_access_logs` ADD INDEX `idx_logs_user` (`user_id`)',
  'SELECT 1'
);
PREPARE _i3 FROM @sql; EXECUTE _i3; DEALLOCATE PREPARE _i3;

SET @has_idx_res := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_resource'
);
SET @sql := IF(
  @tbl_exists = 1 AND @has_idx_res = 0,
  'ALTER TABLE `resource_access_logs` ADD INDEX `idx_logs_resource` (`resource_id`)',
  'SELECT 1'
);
PREPARE _i4 FROM @sql; EXECUTE _i4; DEALLOCATE PREPARE _i4;

SET @has_idx_action := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_action'
);
SET @sql := IF(
  @tbl_exists = 1 AND @has_idx_action = 0,
  'ALTER TABLE `resource_access_logs` ADD INDEX `idx_logs_action` (`action`)',
  'SELECT 1'
);
PREPARE _i5 FROM @sql; EXECUTE _i5; DEALLOCATE PREPARE _i5;

SET @has_idx_created := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resource_access_logs' AND INDEX_NAME = 'idx_logs_created_at'
);
SET @sql := IF(
  @tbl_exists = 1 AND @has_idx_created = 0,
  'ALTER TABLE `resource_access_logs` ADD INDEX `idx_logs_created_at` (`created_at`)',
  'SELECT 1'
);
PREPARE _i6 FROM @sql; EXECUTE _i6; DEALLOCATE PREPARE _i6;

-- 4) Ensure FK fk_logs_resource is present and correct (CASCADE rules, references resources(id))
SET @fk_exists := (
  SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'resource_access_logs'
    AND CONSTRAINT_NAME = 'fk_logs_resource'
);
SET @fk_ok := (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
   AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
   AND rc.TABLE_NAME = kcu.TABLE_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'resource_access_logs'
    AND rc.CONSTRAINT_NAME = 'fk_logs_resource'
    AND rc.UPDATE_RULE = 'CASCADE'
    AND rc.DELETE_RULE = 'CASCADE'
    AND kcu.REFERENCED_TABLE_NAME = 'resources'
    AND kcu.REFERENCED_COLUMN_NAME = 'id'
);
-- If FK exists but is not OK, drop and recreate. If missing, create.
SET @sql := IF(
  @tbl_exists = 1 AND @fk_exists = 1 AND @fk_ok = 0,
  'ALTER TABLE `resource_access_logs` DROP FOREIGN KEY `fk_logs_resource`',
  'SELECT 1'
);
PREPARE _fk_drop FROM @sql; EXECUTE _fk_drop; DEALLOCATE PREPARE _fk_drop;

SET @fk_exists2 := (
  SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'resource_access_logs'
    AND CONSTRAINT_NAME = 'fk_logs_resource'
);

SET @sql := IF(
  @tbl_exists = 1 AND @fk_exists2 = 0,
  'ALTER TABLE `resource_access_logs` ADD CONSTRAINT `fk_logs_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE _fk_add FROM @sql; EXECUTE _fk_add; DEALLOCATE PREPARE _fk_add;

-- End of migration