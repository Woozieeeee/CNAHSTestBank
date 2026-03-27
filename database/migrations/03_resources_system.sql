-- ============================================================================
-- FACULTY RESOURCES SYSTEM - Database Migration
-- ============================================================================
-- Description: Tables for faculty resource management (PDF & Video uploads)
-- Created: 2025-01-18
-- ============================================================================

USE exam_system;

-- ============================================================================
-- 1. RESOURCE CATEGORIES TABLE
-- ============================================================================
-- Stores categories for organizing resources (Math, Science, English, etc.)
-- ============================================================================

CREATE TABLE IF NOT EXISTS resource_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    color VARCHAR(7) DEFAULT '#198754' COMMENT 'Hex color code for category badge',
    description TEXT,
    created_by INT COMMENT 'Faculty ID who created this category',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_active (is_active),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. RESOURCES TABLE
-- ============================================================================
-- Stores all faculty-uploaded resources (PDFs and Videos)
-- ============================================================================

CREATE TABLE IF NOT EXISTS resources (
    id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL COMMENT 'Faculty who uploaded this resource',
    type ENUM('pdf', 'video') NOT NULL COMMENT 'Resource type',
    title VARCHAR(255) NOT NULL,
    description TEXT,
    
    -- File information
    file_path VARCHAR(500) COMMENT 'Path to uploaded file',
    file_name VARCHAR(255) COMMENT 'Original filename',
    file_size BIGINT COMMENT 'File size in bytes',
    mime_type VARCHAR(100) COMMENT 'MIME type of file',
    
    -- Video-specific fields
    thumbnail_path VARCHAR(500) COMMENT 'Path to video thumbnail',
    duration INT COMMENT 'Video duration in seconds',
    video_url VARCHAR(500) COMMENT 'YouTube or external video URL',
    
    -- Organization
    category_id INT COMMENT 'Category this resource belongs to',
    tags VARCHAR(500) COMMENT 'Comma-separated tags',
    
    -- Visibility and status
    visibility ENUM('published', 'draft', 'archived') DEFAULT 'published',
    target_audience ENUM('all', 'specific') DEFAULT 'all' COMMENT 'Who can access this',
    
    -- Statistics
    views INT DEFAULT 0 COMMENT 'Number of times viewed',
    downloads INT DEFAULT 0 COMMENT 'Number of times downloaded',
    
    -- Soft delete
    is_deleted BOOLEAN DEFAULT FALSE,
    deleted_at TIMESTAMP NULL,
    deleted_by INT COMMENT 'Who deleted this resource',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES resource_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_faculty (faculty_id),
    INDEX idx_type (type),
    INDEX idx_category (category_id),
    INDEX idx_visibility (visibility),
    INDEX idx_deleted (is_deleted),
    INDEX idx_created (created_at),
    FULLTEXT idx_search (title, description, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. RESOURCE ACCESS LOG TABLE
-- ============================================================================
-- Tracks when students view/download resources
-- ============================================================================

CREATE TABLE IF NOT EXISTS resource_access_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resource_id INT NOT NULL,
    student_id INT NOT NULL COMMENT 'Student who accessed the resource',
    access_type ENUM('view', 'download', 'play') NOT NULL,
    
    -- Additional tracking
    ip_address VARCHAR(45) COMMENT 'IP address of access',
    user_agent TEXT COMMENT 'Browser/device info',
    duration INT COMMENT 'Time spent viewing (seconds)',
    progress INT COMMENT 'Video watch progress percentage',
    
    accessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_resource (resource_id),
    INDEX idx_student (student_id),
    INDEX idx_access_type (access_type),
    INDEX idx_accessed_at (accessed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. RESOURCE BOOKMARKS TABLE
-- ============================================================================
-- Allows students to bookmark/save resources
-- ============================================================================

CREATE TABLE IF NOT EXISTS resource_bookmarks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resource_id INT NOT NULL,
    student_id INT NOT NULL,
    notes TEXT COMMENT 'Personal notes about this resource',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_bookmark (resource_id, student_id),
    INDEX idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. RESOURCE COMMENTS TABLE
-- ============================================================================
-- Allows students to comment on resources (especially videos)
-- ============================================================================

CREATE TABLE IF NOT EXISTS resource_comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resource_id INT NOT NULL,
    user_id INT NOT NULL COMMENT 'Student or faculty who commented',
    parent_id INT COMMENT 'For threaded replies',
    
    comment TEXT NOT NULL,
    
    -- Moderation
    is_approved BOOLEAN DEFAULT TRUE,
    is_flagged BOOLEAN DEFAULT FALSE,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES resource_comments(id) ON DELETE CASCADE,
    
    INDEX idx_resource (resource_id),
    INDEX idx_user (user_id),
    INDEX idx_parent (parent_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. RESOURCE TARGET CLASSES TABLE
-- ============================================================================
-- Maps resources to specific classes (when target_audience = 'specific')
-- ============================================================================

CREATE TABLE IF NOT EXISTS resource_target_classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resource_id INT NOT NULL,
    class_id INT NOT NULL COMMENT 'Class that can access this resource',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    -- Note: Assuming classes table exists or will be created
    -- FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_target (resource_id, class_id),
    INDEX idx_resource (resource_id),
    INDEX idx_class (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- INSERT DEFAULT CATEGORIES
-- ============================================================================

INSERT INTO resource_categories (name, color, description) VALUES
('Mathematics', '#0d6efd', 'Math-related resources and materials'),
('Science', '#198754', 'Science subjects including Physics, Chemistry, Biology'),
('English', '#dc3545', 'English language and literature resources'),
('History', '#ffc107', 'Historical documents and materials'),
('Computer Science', '#6f42c1', 'Programming and computer science resources'),
('Arts', '#fd7e14', 'Arts, music, and creative subjects'),
('Physical Education', '#20c997', 'Sports and physical education materials'),
('General', '#6c757d', 'General educational resources')
ON DUPLICATE KEY UPDATE name=name;

-- ============================================================================
-- CREATE VIEWS FOR EASY QUERYING
-- ============================================================================

-- View: Active resources with category info
CREATE OR REPLACE VIEW v_active_resources AS
SELECT 
    r.id,
    r.faculty_id,
    r.type,
    r.title,
    r.description,
    r.file_path,
    r.file_name,
    r.file_size,
    r.thumbnail_path,
    r.duration,
    r.video_url,
    r.visibility,
    r.views,
    r.downloads,
    r.created_at,
    r.updated_at,
    rc.id AS category_id,
    rc.name AS category_name,
    rc.color AS category_color,
    u.first_name AS faculty_first_name,
    u.last_name AS faculty_last_name,
    CONCAT(u.first_name, ' ', u.last_name) AS faculty_full_name
FROM resources r
LEFT JOIN resource_categories rc ON r.category_id = rc.id
LEFT JOIN users u ON r.faculty_id = u.id
WHERE r.is_deleted = FALSE
  AND r.visibility = 'published';

-- View: Resource statistics
CREATE OR REPLACE VIEW v_resource_statistics AS
SELECT 
    r.id AS resource_id,
    r.title,
    r.type,
    r.views,
    r.downloads,
    COUNT(DISTINCT ral.student_id) AS unique_viewers,
    COUNT(DISTINCT rb.student_id) AS bookmark_count,
    COUNT(DISTINCT rc.id) AS comment_count,
    AVG(ral.duration) AS avg_view_duration
FROM resources r
LEFT JOIN resource_access_log ral ON r.id = ral.resource_id
LEFT JOIN resource_bookmarks rb ON r.id = rb.resource_id
LEFT JOIN resource_comments rc ON r.id = rc.resource_id
WHERE r.is_deleted = FALSE
GROUP BY r.id, r.title, r.type, r.views, r.downloads;

-- ============================================================================
-- STORED PROCEDURES
-- ============================================================================

-- Procedure: Increment view count
DELIMITER //
CREATE PROCEDURE sp_increment_resource_views(IN p_resource_id INT)
BEGIN
    UPDATE resources 
    SET views = views + 1 
    WHERE id = p_resource_id AND is_deleted = FALSE;
END //
DELIMITER ;

-- Procedure: Increment download count
DELIMITER //
CREATE PROCEDURE sp_increment_resource_downloads(IN p_resource_id INT)
BEGIN
    UPDATE resources 
    SET downloads = downloads + 1 
    WHERE id = p_resource_id AND is_deleted = FALSE;
END //
DELIMITER ;

-- Procedure: Soft delete resource
DELIMITER //
CREATE PROCEDURE sp_soft_delete_resource(
    IN p_resource_id INT,
    IN p_deleted_by INT
)
BEGIN
    UPDATE resources 
    SET 
        is_deleted = TRUE,
        deleted_at = NOW(),
        deleted_by = p_deleted_by
    WHERE id = p_resource_id;
END //
DELIMITER ;

-- ============================================================================
-- TRIGGERS
-- ============================================================================

-- Trigger: Log resource access when view count increases
DELIMITER //
CREATE TRIGGER tr_log_resource_view
AFTER UPDATE ON resources
FOR EACH ROW
BEGIN
    IF NEW.views > OLD.views THEN
        -- This is just a placeholder; actual logging happens via API
        -- to capture student_id and other details
        SET @log_message = CONCAT('Resource ', NEW.id, ' viewed');
    END IF;
END //
DELIMITER ;

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Additional composite indexes for common queries
CREATE INDEX idx_faculty_type ON resources(faculty_id, type);
CREATE INDEX idx_category_visibility ON resources(category_id, visibility);
CREATE INDEX idx_type_visibility_deleted ON resources(type, visibility, is_deleted);

-- ============================================================================
-- GRANTS (if needed for specific database user)
-- ============================================================================

-- GRANT SELECT, INSERT, UPDATE, DELETE ON enrollment_system.resources TO 'faculty_user'@'localhost';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON enrollment_system.resource_categories TO 'faculty_user'@'localhost';
-- GRANT SELECT, INSERT ON enrollment_system.resource_access_log TO 'student_user'@'localhost';

-- ============================================================================
-- MIGRATION COMPLETE
-- ============================================================================
-- Tables created:
--   1. resource_categories
--   2. resources
--   3. resource_access_log
--   4. resource_bookmarks
--   5. resource_comments
--   6. resource_target_classes
--
-- Views created:
--   1. v_active_resources
--   2. v_resource_statistics
--
-- Stored procedures created:
--   1. sp_increment_resource_views
--   2. sp_increment_resource_downloads
--   3. sp_soft_delete_resource
--
-- Ready for faculty resource management! 🚀
-- ============================================================================
