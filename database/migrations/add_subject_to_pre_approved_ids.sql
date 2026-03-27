-- Migration: Add subject_id column to pre_approved_ids table
-- Description: Adds support for subject assignment in pre-approved IDs
-- Date: 2024

-- Check if subject_id column doesn't exist, then add it
SET @dbname = DATABASE();
SET @tablename = "pre_approved_ids";
SET @columnname = "subject_id";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_NAME = @tablename)
      AND (TABLE_SCHEMA = @dbname)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " INT(11) DEFAULT NULL AFTER section_id, ADD INDEX idx_subject_id (subject_id), ADD CONSTRAINT fk_pre_approved_subject FOREIGN KEY (subject_id) REFERENCES courses(id) ON DELETE SET NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add audit trigger if it doesn't exist
DELIMITER //

CREATE TRIGGER IF NOT EXISTS pre_approved_ids_subject_audit
BEFORE UPDATE ON pre_approved_ids
FOR EACH ROW
BEGIN
  IF OLD.subject_id != NEW.subject_id THEN
    SET NEW.updated_at = NOW();
  END IF;
END//

DELIMITER ;

-- Success message
SELECT 'Migration completed: subject_id column added to pre_approved_ids table' AS message;