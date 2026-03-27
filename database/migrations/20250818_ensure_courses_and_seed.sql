-- Ensure courses table exists and seed sample data for testing
-- Safe to run multiple times; uses IF NOT EXISTS and INSERT IGNORE

-- 1) Ensure courses table exists
CREATE TABLE IF NOT EXISTS courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    description TEXT,
    credits INT NOT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Seed sample courses (idempotent)
INSERT IGNORE INTO courses (course_code, course_name, description, credits) VALUES
('CS101',  'Introduction to Computer Science', 'Basics of programming and problem solving', 3),
('MATH201','Calculus I',                       'Differential and integral calculus',         4),
('ENG105', 'Academic Writing',                 'College-level writing skills',               3),
('PHYS210','General Physics',                  'Mechanics, waves, and thermodynamics',       4);
