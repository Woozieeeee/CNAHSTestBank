-- Migration: Add auto-stop fields to exam_sessions (idempotent)
-- Date: 2025-09-03

SET @tbl := 'exam_sessions';

-- auto_stopped (TINYINT 0/1)
SET @exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'auto_stopped'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE exam_sessions ADD COLUMN auto_stopped TINYINT(1) NOT NULL DEFAULT 0 AFTER status',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- auto_stop_reason (VARCHAR)
SET @exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'auto_stop_reason'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE exam_sessions ADD COLUMN auto_stop_reason VARCHAR(64) NULL AFTER auto_stopped",
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- auto_stopped_at (DATETIME)
SET @exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'auto_stopped_at'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE exam_sessions ADD COLUMN auto_stopped_at DATETIME NULL AFTER auto_stop_reason',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Optional index to quickly query stopped sessions
SET @exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND INDEX_NAME = 'idx_exam_sessions_auto_stopped'
);
SET @sql := IF(@exists = 0,
  'CREATE INDEX idx_exam_sessions_auto_stopped ON exam_sessions (auto_stopped, exam_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
