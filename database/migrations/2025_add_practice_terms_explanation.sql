-- Add explanation and extra columns to practice_terms for TF/MCQ metadata
-- Safe to run multiple times: uses conditional checks

ALTER TABLE `practice_terms`
  ADD COLUMN IF NOT EXISTS `explanation` TEXT NULL AFTER `definition`;

-- Use TEXT for broad MySQL compatibility; JSON can be used if available
ALTER TABLE `practice_terms`
  ADD COLUMN IF NOT EXISTS `extra` TEXT NULL AFTER `explanation`;

-- Optional index to speed up text searches on explanation
-- CREATE FULLTEXT INDEX IF NOT EXISTS `ft_explanation` ON `practice_terms` (`explanation`);

