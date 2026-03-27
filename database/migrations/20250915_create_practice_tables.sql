-- Practice module tables
-- Created: 2025-09-16
-- Requirements: MySQL 5.7+ (JSON), InnoDB, utf8mb4

START TRANSACTION;

CREATE TABLE IF NOT EXISTS practice_sets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  tags JSON NULL,
  visibility ENUM('private','course','public') NOT NULL DEFAULT 'private',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_practice_sets_owner FOREIGN KEY (owner_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_practice_sets_owner (owner_id),
  INDEX idx_practice_sets_visibility (visibility)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS practice_terms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  set_id INT UNSIGNED NOT NULL,
  term VARCHAR(1000) NOT NULL,
  definition TEXT NOT NULL,
  image_url VARCHAR(1024) NULL,
  extra JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_practice_terms_set FOREIGN KEY (set_id) REFERENCES practice_sets(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_practice_terms_set (set_id),
  FULLTEXT KEY ftx_practice_terms_term (term),
  FULLTEXT KEY ftx_practice_terms_defn (definition)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS practice_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  set_id INT UNSIGNED NOT NULL,
  mode ENUM('flashcards','learn','test') NOT NULL,
  settings JSON NULL,
  started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_practice_sessions_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_practice_sessions_set FOREIGN KEY (set_id) REFERENCES practice_sets(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_practice_sessions_user (user_id),
  INDEX idx_practice_sessions_set (set_id),
  INDEX idx_practice_sessions_mode (mode),
  INDEX idx_practice_sessions_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS practice_answers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id INT UNSIGNED NOT NULL,
  term_id INT UNSIGNED NOT NULL,
  item_type ENUM('mc','tf','sa') NOT NULL,
  user_answer JSON NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  time_ms INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_practice_answers_session FOREIGN KEY (session_id) REFERENCES practice_sessions(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_practice_answers_term FOREIGN KEY (term_id) REFERENCES practice_terms(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_practice_answers_session (session_id),
  INDEX idx_practice_answers_term (term_id),
  INDEX idx_practice_answers_correct (is_correct)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
