-- Create table to track active sessions across the system
-- Tracks per-session last activity to compute "users online" metrics

CREATE TABLE IF NOT EXISTS active_sessions (
  session_id VARCHAR(128) PRIMARY KEY,
  user_id INT NULL,
  role ENUM('super_admin','admin','faculty','student') NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  last_activity DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_active_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_active_sessions_last_activity ON active_sessions (last_activity);
CREATE INDEX IF NOT EXISTS idx_active_sessions_user ON active_sessions (user_id);
