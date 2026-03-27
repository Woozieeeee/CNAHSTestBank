-- 20250830_create_adaptive_tables.sql
-- Adaptive difficulty schema for student-first implementation

START TRANSACTION;

-- Flows: a named sequence tied to a base exam/course context
CREATE TABLE IF NOT EXISTS exam_adaptive_flows (
  id INT AUTO_INCREMENT PRIMARY KEY,
  base_exam_id VARCHAR(64) NULL,
  name VARCHAR(128) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Levels: map each level to a concrete exam_id and required pass threshold
CREATE TABLE IF NOT EXISTS exam_adaptive_levels (
  id INT AUTO_INCREMENT PRIMARY KEY,
  flow_id INT NOT NULL,
  level_index INT NOT NULL,
  exam_id VARCHAR(64) NOT NULL,
  pass_threshold_percent INT NOT NULL,
  is_final TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uniq_flow_level (flow_id, level_index),
  KEY idx_exam (exam_id),
  CONSTRAINT fk_levels_flow FOREIGN KEY (flow_id) REFERENCES exam_adaptive_flows(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cohort stats per level for gating and anomaly detection
CREATE TABLE IF NOT EXISTS exam_adaptive_stats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  flow_id INT NOT NULL,
  level_index INT NOT NULL,
  attempts_count INT NOT NULL DEFAULT 0,
  passed_count INT NOT NULL DEFAULT 0,
  paused TINYINT(1) NOT NULL DEFAULT 0,
  paused_reason TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_stats (flow_id, level_index),
  CONSTRAINT fk_stats_flow FOREIGN KEY (flow_id) REFERENCES exam_adaptive_flows(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extend session states to store scoring and flow mapping (if table exists)
CREATE TABLE IF NOT EXISTS exam_session_states (
  id INT AUTO_INCREMENT PRIMARY KEY
) ENGINE=InnoDB;

-- Add columns if missing
SET @tbl := 'exam_session_states';
SET @col := 'score_percent';
SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = @col) = 0,
  CONCAT('ALTER TABLE ', @tbl, ' ADD COLUMN score_percent INT NULL AFTER answers_json'),
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := 'flow_id';
SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = @col) = 0,
  CONCAT('ALTER TABLE ', @tbl, ' ADD COLUMN flow_id INT NULL AFTER score_percent'),
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := 'level_index';
SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = @col) = 0,
  CONCAT('ALTER TABLE ', @tbl, ' ADD COLUMN level_index INT NULL AFTER flow_id'),
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
