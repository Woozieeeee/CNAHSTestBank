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

-- Create user_ids table for pre-approved IDs
CREATE TABLE IF NOT EXISTS user_ids (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_number VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('student', 'faculty') NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    used_by INT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (used_by) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Create a stored procedure for generating student IDs
DELIMITER //
CREATE PROCEDURE generate_student_id(OUT new_id VARCHAR(20))
BEGIN
    DECLARE year_part VARCHAR(2);
    DECLARE last_sequence INT;
    DECLARE new_sequence INT;
    
    -- Get current year (last 2 digits)
    SET year_part = DATE_FORMAT(CURRENT_DATE, '%y');
    
    -- Get the last sequence number for this year
    SELECT COALESCE(MAX(CAST(SUBSTRING(student_id, 4) AS UNSIGNED)), 0)
    INTO last_sequence
    FROM students
    WHERE student_id LIKE CONCAT(year_part, '-%');
    
    -- Generate new sequence
    SET new_sequence = last_sequence + 1;
    
    -- Format the new ID
    SET new_id = CONCAT(year_part, '-', LPAD(new_sequence, 5, '0'));
END //
DELIMITER ;

-- Create a stored procedure for generating faculty IDs
DELIMITER //
CREATE PROCEDURE generate_faculty_id(OUT new_id VARCHAR(20))
BEGIN
    DECLARE year_part VARCHAR(4);
    DECLARE last_sequence INT;
    DECLARE new_sequence INT;
    
    -- Get current year
    SET year_part = DATE_FORMAT(CURRENT_DATE, '%Y');
    
    -- Get the last sequence number for this year
    SELECT COALESCE(MAX(CAST(SUBSTRING(faculty_id, 9) AS UNSIGNED)), 0)
    INTO last_sequence
    FROM faculty
    WHERE faculty_id LIKE CONCAT('FAC-', year_part, '-%');
    
    -- Generate new sequence
    SET new_sequence = last_sequence + 1;
    
    -- Format the new ID
    SET new_id = CONCAT('FAC-', year_part, '-', LPAD(new_sequence, 4, '0'));
END //
DELIMITER ;

-- Insert default super admin user (password: admin123)
INSERT INTO users (username, password, email, full_name, role) VALUES 
('superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin@example.com', 'Super Administrator', 'super_admin');

INSERT INTO super_admins (user_id, is_system_admin) VALUES (1, TRUE); 