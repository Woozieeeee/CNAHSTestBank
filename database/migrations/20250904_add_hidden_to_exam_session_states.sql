-- Migration: Add 'hidden' column to 'exam_session_states' table for soft-delete functionality on completed exams
-- Idempotent: uses IF NOT EXISTS

ALTER TABLE `exam_session_states`
  ADD COLUMN IF NOT EXISTS `hidden` TINYINT(1) NULL DEFAULT 0 AFTER `status`;
