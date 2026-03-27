-- Migration: Add 'hidden' column to 'exam_sessions' table for soft-delete functionality
-- Adds a tinyint(1) flag default 0. Using IF NOT EXISTS to keep idempotent.

ALTER TABLE `exam_sessions`
  ADD COLUMN IF NOT EXISTS `hidden` TINYINT(1) NULL DEFAULT 0 AFTER `status`;
