-- ============================================
-- Fix: Create resource_saves Table
-- Purpose: Track student saved/bookmarked resources
-- Date: 2025-10-20
-- ============================================

-- Drop existing table if it exists
DROP TABLE IF EXISTS resource_saves;

-- Create resource_saves table with correct foreign key types
CREATE TABLE IF NOT EXISTS resource_saves (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    resource_id INT(11) NOT NULL,                    -- Matches faculty_resources.id type
    position INT(11) DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (id),
    UNIQUE KEY uniq_user_resource (user_id, resource_id),
    KEY idx_user_position (user_id, position),
    KEY idx_resource_id (resource_id),
    
    CONSTRAINT fk_resource_saves_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_resource_saves_resource
        FOREIGN KEY (resource_id) REFERENCES faculty_resources (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify the table was created
SELECT 'resource_saves table created successfully' AS status;

-- Show table structure
DESCRIBE resource_saves;
