-- ============================================
-- Fix: Create Optional Resource Tables
-- Purpose: Support comments, notes, and progress tracking
-- Date: 2025-10-20
-- ============================================

-- ============================================
-- 1. Resource Comments Table
-- ============================================
DROP TABLE IF EXISTS resource_comment_reactions;
DROP TABLE IF EXISTS resource_comments;

CREATE TABLE IF NOT EXISTS resource_comments (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    resource_id INT(11) NOT NULL,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    parent_id BIGINT(20) UNSIGNED NULL,              -- For nested replies
    comment TEXT NOT NULL,
    is_edited TINYINT(1) DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    KEY idx_resource_id (resource_id),
    KEY idx_user_id (user_id),
    KEY idx_parent_id (parent_id),
    KEY idx_created_at (created_at),
    
    CONSTRAINT fk_resource_comments_resource
        FOREIGN KEY (resource_id) REFERENCES faculty_resources (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_resource_comments_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_resource_comments_parent
        FOREIGN KEY (parent_id) REFERENCES resource_comments (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. Resource Comment Reactions Table
-- ============================================
CREATE TABLE IF NOT EXISTS resource_comment_reactions (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    comment_id BIGINT(20) UNSIGNED NOT NULL,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    reaction_type ENUM('like', 'love', 'helpful', 'insightful') NOT NULL DEFAULT 'like',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    UNIQUE KEY uniq_user_comment_reaction (user_id, comment_id),
    KEY idx_comment_id (comment_id),
    
    CONSTRAINT fk_comment_reactions_comment
        FOREIGN KEY (comment_id) REFERENCES resource_comments (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_comment_reactions_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. Resource Notes Table
-- ============================================
DROP TABLE IF EXISTS resource_notes;

CREATE TABLE IF NOT EXISTS resource_notes (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    resource_id INT(11) NOT NULL,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    note_text TEXT NOT NULL,
    timestamp_seconds INT(11) NULL,                  -- For video timestamps
    is_private TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    KEY idx_resource_user (resource_id, user_id),
    KEY idx_timestamp (timestamp_seconds),
    
    CONSTRAINT fk_resource_notes_resource
        FOREIGN KEY (resource_id) REFERENCES faculty_resources (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_resource_notes_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. Resource Progress Table
-- ============================================
DROP TABLE IF EXISTS resource_progress;

CREATE TABLE IF NOT EXISTS resource_progress (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    resource_id INT(11) NOT NULL,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    progress_percent DECIMAL(5,2) DEFAULT 0.00,      -- 0.00 to 100.00
    last_position INT(11) DEFAULT 0,                 -- For videos: seconds, PDFs: page
    completed TINYINT(1) DEFAULT 0,
    last_accessed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    UNIQUE KEY uniq_user_resource_progress (user_id, resource_id),
    KEY idx_completed (completed),
    KEY idx_last_accessed (last_accessed_at),
    
    CONSTRAINT fk_resource_progress_resource
        FOREIGN KEY (resource_id) REFERENCES faculty_resources (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_resource_progress_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify all tables were created
SELECT 'All optional resource tables created successfully' AS status;

-- Show table structures
SHOW TABLES LIKE 'resource_%';
