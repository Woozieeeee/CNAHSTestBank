-- ============================================================================
-- FACULTY RESOURCES SYSTEM - Clean Migration
-- ============================================================================

USE exam_system;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS resource_views;
DROP TABLE IF EXISTS faculty_resources;
DROP TABLE IF EXISTS resource_categories;

-- ============================================================================
-- Table: resource_categories
-- ============================================================================
CREATE TABLE resource_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    color VARCHAR(7) DEFAULT '#667eea',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_category_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Table: faculty_resources
-- ============================================================================
CREATE TABLE faculty_resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    category_id INT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    type ENUM('pdf', 'video') NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size BIGINT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    duration INT NULL COMMENT 'Video duration in seconds',
    views INT DEFAULT 0,
    downloads INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_faculty (faculty_id),
    INDEX idx_category (category_id),
    INDEX idx_type (type),
    INDEX idx_active (is_active),
    INDEX idx_created (created_at),
    
    FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES resource_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Table: resource_views
-- ============================================================================
CREATE TABLE resource_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    student_id INT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    
    INDEX idx_resource (resource_id),
    INDEX idx_student (student_id),
    INDEX idx_viewed (viewed_at),
    
    FOREIGN KEY (resource_id) REFERENCES faculty_resources(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Insert Default Categories
-- ============================================================================
INSERT INTO resource_categories (name, color) VALUES
('Mathematics', '#667eea'),
('Science', '#11998e'),
('English', '#f093fb'),
('History', '#ffc107'),
('General', '#6c757d');

-- ============================================================================
-- Sample Data (Optional - for testing)
-- ============================================================================
-- Uncomment to insert sample resources
/*
INSERT INTO faculty_resources (faculty_id, category_id, title, description, type, file_path, file_name, file_size, mime_type) VALUES
(1, 1, 'Algebra Basics', 'Introduction to algebraic expressions', 'pdf', '/NewFolder/uploads/resources/pdf/algebra_basics.pdf', 'algebra_basics.pdf', 1024000, 'application/pdf'),
(1, 2, 'Physics Lecture 1', 'Newton\'s Laws of Motion', 'video', '/NewFolder/uploads/resources/video/physics_lecture_1.mp4', 'physics_lecture_1.mp4', 50240000, 'video/mp4');
*/

-- ============================================================================
-- Verification Queries
-- ============================================================================
SELECT 'Tables created successfully!' as status;
SELECT COUNT(*) as category_count FROM resource_categories;
