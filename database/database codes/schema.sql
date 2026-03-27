-- Create database if not exists
CREATE DATABASE IF NOT EXISTS exam_system;
USE exam_system;

-- Users table (base table for all user types)
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'faculty', 'student') NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Super Admin table
CREATE TABLE IF NOT EXISTS super_admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    is_system_admin BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin table
CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    department VARCHAR(100),
    permissions JSON,
    last_login TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Faculty table
CREATE TABLE IF NOT EXISTS faculty (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    faculty_id VARCHAR(20) UNIQUE NOT NULL, -- Format: FAC-YYYY-XXXX (e.g., FAC-2024-0001)
    department VARCHAR(100),
    specialization VARCHAR(100),
    last_login TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Students table
CREATE TABLE IF NOT EXISTS students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    student_id VARCHAR(20) UNIQUE NOT NULL, -- Format: YY-XXXXX (e.g., 24-08364)
    course VARCHAR(100),
    year_level INT,
    section VARCHAR(20),
    last_login TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ID Format Validation Functions
DELIMITER //

-- Function to validate student ID format (YY-XXXXX)
CREATE FUNCTION validate_student_id(student_id VARCHAR(20)) 
RETURNS BOOLEAN
DETERMINISTIC
BEGIN
    RETURN student_id REGEXP '^[0-9]{2}-[0-9]{5}$';
END //

-- Function to validate faculty ID format (FAC-YYYY-XXXX)
CREATE FUNCTION validate_faculty_id(faculty_id VARCHAR(20)) 
RETURNS BOOLEAN
DETERMINISTIC
BEGIN
    RETURN faculty_id REGEXP '^FAC-[0-9]{4}-[0-9]{4}$';
END //

-- Trigger to validate student ID before insert
CREATE TRIGGER before_student_insert 
BEFORE INSERT ON students
FOR EACH ROW
BEGIN
    IF NOT validate_student_id(NEW.student_id) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Invalid student ID format. Must be YY-XXXXX (e.g., 24-08364)';
    END IF;
END //

-- Trigger to validate student ID before update
CREATE TRIGGER before_student_update 
BEFORE UPDATE ON students
FOR EACH ROW
BEGIN
    IF NOT validate_student_id(NEW.student_id) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Invalid student ID format. Must be YY-XXXXX (e.g., 24-08364)';
    END IF;
END //

-- Trigger to validate faculty ID before insert
CREATE TRIGGER before_faculty_insert 
BEFORE INSERT ON faculty
FOR EACH ROW
BEGIN
    IF NOT validate_faculty_id(NEW.faculty_id) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Invalid faculty ID format. Must be FAC-YYYY-XXXX (e.g., FAC-2024-0001)';
    END IF;
END //

-- Trigger to validate faculty ID before update
CREATE TRIGGER before_faculty_update 
BEFORE UPDATE ON faculty
FOR EACH ROW
BEGIN
    IF NOT validate_faculty_id(NEW.faculty_id) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Invalid faculty ID format. Must be FAC-YYYY-XXXX (e.g., FAC-2024-0001)';
    END IF;
END //

DELIMITER ;

-- Roles table
CREATE TABLE IF NOT EXISTS roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Permissions table
CREATE TABLE IF NOT EXISTS permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Role-Permission mapping
CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Exams table
CREATE TABLE IF NOT EXISTS exams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    duration INT NOT NULL, -- in minutes
    total_points INT NOT NULL,
    passing_score INT NOT NULL,
    created_by INT NOT NULL,
    status ENUM('draft', 'scheduled', 'active', 'completed', 'cancelled') DEFAULT 'draft',
    start_time DATETIME,
    end_time DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Questions table
CREATE TABLE IF NOT EXISTS questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    exam_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false', 'essay') NOT NULL,
    points INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- Question Options table (for multiple choice)
CREATE TABLE IF NOT EXISTS question_options (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- Exam Attempts table
CREATE TABLE IF NOT EXISTS exam_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME,
    score INT,
    status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id),
    FOREIGN KEY (student_id) REFERENCES students(id)
);

-- Violations table
CREATE TABLE IF NOT EXISTS violations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    exam_attempt_id INT NOT NULL,
    violation_type ENUM('tab_switch', 'multiple_windows', 'copy_paste', 'other') NOT NULL,
    description TEXT,
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'reviewed', 'dismissed') DEFAULT 'pending',
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (exam_attempt_id) REFERENCES exam_attempts(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
);

-- Audit Logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default super admin role and permissions
INSERT INTO roles (name, description) VALUES 
('super_admin', 'System Super Administrator with full access');

INSERT INTO permissions (name, description) VALUES 
('manage_users', 'Can manage all users'),
('manage_roles', 'Can manage roles and permissions'),
('manage_exams', 'Can manage exams and questions'),
('view_reports', 'Can view system reports'),
('manage_settings', 'Can manage system settings'),
('manage_backup', 'Can manage system backup and restore');

-- Assign all permissions to super_admin role
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Create default super admin user (password: admin123)
INSERT INTO users (username, password, email, full_name, role) VALUES 
('superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin@example.com', 'Super Administrator', 'super_admin');

INSERT INTO super_admins (user_id, is_system_admin) VALUES (1, TRUE); 