-- Migration: Allow download for sample Big Buck Bunny video
-- Date: 2025-08-27

-- Enable per-resource download for the bundled sample video used in demos/tests.
-- Matches by file_path to avoid touching other records.

UPDATE resources
SET allow_download = 1, updated_at = NOW()
WHERE type = 'video'
  AND (
    file_path LIKE '%sample-bbb.mp4'
    OR file_path LIKE '%sample-bbb%.mp4'
  );
