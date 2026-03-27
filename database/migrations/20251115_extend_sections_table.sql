-- ============================================
-- Migration: Extend sections table with missing columns
-- Purpose: Add department, description, capacity, status, created_by, updated_by
-- Date: 2025-11-15
-- ============================================

USE `exam_system`;

-- Add missing columns to sections table (ignore errors if they exist)
ALTER TABLE `sections` 
ADD COLUMN `department` VARCHAR(100) NULL COMMENT 'Department or program name';

ALTER TABLE `sections` 
ADD COLUMN `description` TEXT NULL COMMENT 'Optional section description';

ALTER TABLE `sections` 
ADD COLUMN `capacity` INT UNSIGNED NULL COMMENT 'Maximum student capacity';

ALTER TABLE `sections` 
ADD COLUMN `status` ENUM('active','inactive','archived') NOT NULL DEFAULT 'active' COMMENT 'Section status';

ALTER TABLE `sections` 
ADD COLUMN `created_by` BIGINT(20) UNSIGNED NULL COMMENT 'Admin who created the section';

ALTER TABLE `sections` 
ADD COLUMN `updated_by` BIGINT(20) UNSIGNED NULL COMMENT 'Admin who last updated the section';

-- Add foreign key constraints (ignore errors if they exist)
ALTER TABLE `sections` 
ADD CONSTRAINT `fk_sections_created_by` 
FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `sections` 
ADD CONSTRAINT `fk_sections_updated_by` 
FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

SELECT 'Sections table extension complete' AS status_message;
