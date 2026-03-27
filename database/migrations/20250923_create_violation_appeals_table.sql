-- Migration: Create violation_appeals table for student appeal system
-- Date: 2025-09-23
-- Description: Creates table to store student appeals for academic integrity violations

CREATE TABLE IF NOT EXISTS `violation_appeals` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `violation_id` int(11) NOT NULL,
    `reason` text NOT NULL COMMENT 'Student reason for appeal',
    `evidence` text DEFAULT NULL COMMENT 'Additional evidence provided by student',
    `status` enum('pending','approved','rejected','under_review') NOT NULL DEFAULT 'pending',
    `response` text DEFAULT NULL COMMENT 'Faculty response to appeal',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    `responded_at` timestamp NULL DEFAULT NULL COMMENT 'When faculty responded',
    `responded_by` int(11) DEFAULT NULL COMMENT 'Faculty member who responded',
    PRIMARY KEY (`id`),
    KEY `idx_violation_appeals_violation_id` (`violation_id`),
    KEY `idx_violation_appeals_status` (`status`),
    KEY `idx_violation_appeals_created_at` (`created_at`),
    KEY `idx_violation_appeals_responded_by` (`responded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Student appeals for academic integrity violations';

-- Add foreign key constraints if violations table exists
-- Note: This will be ignored if the referenced table doesn't exist
ALTER TABLE `violation_appeals` 
ADD CONSTRAINT `fk_violation_appeals_violation_id` 
FOREIGN KEY (`violation_id`) REFERENCES `violations` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;
