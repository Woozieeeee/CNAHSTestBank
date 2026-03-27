-- Add per-resource download permission flag for videos (default off)
ALTER TABLE resources
  ADD COLUMN allow_download TINYINT(1) NOT NULL DEFAULT 0 AFTER duration_seconds;
