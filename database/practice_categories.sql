-- Practice Categories Database Schema
-- This creates tables for persistent category storage

-- Categories table for storing practice categories
CREATE TABLE IF NOT EXISTS practice_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    color VARCHAR(7) DEFAULT '#6c757d', -- Hex color code for UI
    icon VARCHAR(50) DEFAULT 'folder', -- Icon class for UI
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_name (name),
    INDEX idx_created_by (created_by),
    INDEX idx_is_active (is_active)
);

-- User-specific category preferences (for custom categories per user)
CREATE TABLE IF NOT EXISTS user_practice_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    is_favorite BOOLEAN DEFAULT FALSE,
    custom_name VARCHAR(100),
    custom_color VARCHAR(7),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_category (user_id, category_id),
    INDEX idx_user_id (user_id),
    INDEX idx_category_id (category_id),
    FOREIGN KEY (category_id) REFERENCES practice_categories(id) ON DELETE CASCADE
);

-- Practice sets to categories relationship
CREATE TABLE IF NOT EXISTS practice_set_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    practice_set_id INT NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_set_category (practice_set_id, category_id),
    INDEX idx_practice_set_id (practice_set_id),
    INDEX idx_category_id (category_id),
    FOREIGN KEY (category_id) REFERENCES practice_categories(id) ON DELETE CASCADE
);

-- Insert default categories
INSERT INTO practice_categories (name, description, color, icon) VALUES
('Science', 'Science related practice sets', '#28a745', 'flask'),
('Mathematics', 'Math and calculation practice', '#007bff', 'calculator'),
('English', 'Language and literature practice', '#ffc107', 'book'),
('History', 'Historical facts and events', '#6f42c1', 'landmark'),
('Geography', 'Maps, locations, and earth science', '#17a2b8', 'globe'),
('Uncategorized', 'Default category for uncategorized items', '#6c757d', 'folder');

-- Create a view for user-specific categories with system categories
CREATE OR REPLACE VIEW user_categories_view AS
SELECT 
    pc.id,
    pc.name,
    COALESCE(upc.custom_name, pc.name) as display_name,
    COALESCE(upc.custom_color, pc.color) as display_color,
    pc.icon,
    pc.description,
    pc.is_active,
    upc.user_id,
    upc.is_favorite,
    pc.created_at,
    pc.updated_at
FROM practice_categories pc
LEFT JOIN user_practice_categories upc ON pc.id = upc.category_id
WHERE pc.is_active = TRUE;