-- ============================================
-- CNAHS Test Bank Database Schema
-- Database: testbank_db
-- ============================================

-- Create database
CREATE DATABASE IF NOT EXISTS testbank_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE testbank_db;

-- ============================================
-- 1. USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_number VARCHAR(20) UNIQUE NOT NULL COMMENT 'Student/Faculty ID (e.g., 22-08364)',
    email VARCHAR(100) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE DEFAULT NULL,
    password VARCHAR(255) NOT NULL COMMENT 'Hashed password',
    
    -- Personal Information
    first_name VARCHAR(50) DEFAULT NULL,
    last_name VARCHAR(50) DEFAULT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    middle_name VARCHAR(50) DEFAULT NULL,
    
    -- Role and Status
    role ENUM('super_admin', 'admin', 'faculty', 'student') NOT NULL DEFAULT 'student',
    status ENUM('active', 'pending', 'suspended', 'inactive') NOT NULL DEFAULT 'pending',
    
    -- Additional Info
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    
    -- Indexes
    INDEX idx_id_number (id_number),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. PASSWORD RESET TOKENS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    otp VARCHAR(10) DEFAULT NULL,
    expires_at TIMESTAMP NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. EXAMS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    subject VARCHAR(100) DEFAULT NULL,
    
    -- Exam Configuration
    duration INT NOT NULL COMMENT 'Duration in minutes',
    total_questions INT NOT NULL DEFAULT 0,
    passing_score DECIMAL(5,2) DEFAULT 60.00,
    
    -- Scheduling
    start_time TIMESTAMP NULL DEFAULT NULL,
    end_time TIMESTAMP NULL DEFAULT NULL,
    
    -- Settings
    shuffle_questions TINYINT(1) DEFAULT 1,
    show_results TINYINT(1) DEFAULT 1,
    allow_review TINYINT(1) DEFAULT 0,
    
    -- Status
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    
    -- Creator
    created_by INT NOT NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. QUESTIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false', 'essay') DEFAULT 'multiple_choice',
    points DECIMAL(5,2) DEFAULT 1.00,
    order_number INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    INDEX idx_exam_id (exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. QUESTION OPTIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS question_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) DEFAULT 0,
    order_number INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    INDEX idx_question_id (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. STUDENT EXAMS TABLE (Exam Attempts)
-- ============================================
CREATE TABLE IF NOT EXISTS student_exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    exam_id INT NOT NULL,
    
    -- Attempt Info
    attempt_number INT DEFAULT 1,
    started_at TIMESTAMP NULL DEFAULT NULL,
    submitted_at TIMESTAMP NULL DEFAULT NULL,
    
    -- Scoring
    score DECIMAL(5,2) DEFAULT NULL,
    total_points DECIMAL(5,2) DEFAULT NULL,
    percentage DECIMAL(5,2) DEFAULT NULL,
    
    -- Status
    status ENUM('in_progress', 'submitted', 'graded', 'incomplete') DEFAULT 'in_progress',
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_exam_id (exam_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. STUDENT ANSWERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS student_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_exam_id INT NOT NULL,
    question_id INT NOT NULL,
    option_id INT DEFAULT NULL COMMENT 'For multiple choice',
    answer_text TEXT DEFAULT NULL COMMENT 'For essay questions',
    
    -- Grading
    is_correct TINYINT(1) DEFAULT NULL,
    points_earned DECIMAL(5,2) DEFAULT 0.00,
    
    -- Timestamps
    answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_exam_id) REFERENCES student_exams(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    FOREIGN KEY (option_id) REFERENCES question_options(id) ON DELETE SET NULL,
    INDEX idx_student_exam_id (student_exam_id),
    INDEX idx_question_id (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. VIOLATIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS violations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_exam_id INT NOT NULL,
    student_id INT NOT NULL,
    exam_id INT NOT NULL,
    
    -- Violation Details
    violation_type ENUM('tab_switch', 'copy_paste', 'right_click', 'fullscreen_exit', 'suspicious_activity') NOT NULL,
    description TEXT DEFAULT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    
    -- Status
    status ENUM('pending', 'reviewed', 'resolved', 'dismissed') DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    admin_notes TEXT DEFAULT NULL,
    
    -- Timestamps
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_exam_id) REFERENCES student_exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student_id (student_id),
    INDEX idx_exam_id (exam_id),
    INDEX idx_status (status),
    INDEX idx_violation_type (violation_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 9. SESSIONS TABLE (For tracking active sessions)
-- ============================================
CREATE TABLE IF NOT EXISTS sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_session_token (session_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 10. AUDIT LOG TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50) DEFAULT NULL,
    record_id INT DEFAULT NULL,
    old_values JSON DEFAULT NULL,
    new_values JSON DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 11. NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT DEFAULT ADMIN USER
-- ============================================
-- Password: admin123 (hashed with bcrypt)
INSERT INTO users (id_number, email, password, first_name, last_name, role, status, email_verified_at) 
VALUES (
    '00-00001',
    'admin@cnahs.edu',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'System',
    'Administrator',
    'super_admin',
    'active',
    NOW()
) ON DUPLICATE KEY UPDATE id=id;

-- ============================================
-- INSERT SAMPLE STUDENT (for testing)
-- ============================================
-- Password: student123
INSERT INTO users (id_number, email, password, first_name, last_name, role, status, email_verified_at) 
VALUES (
    '22-00001',
    'student@cnahs.edu',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Test',
    'Student',
    'student',
    'active',
    NOW()
) ON DUPLICATE KEY UPDATE id=id;

-- ============================================
-- VIEWS FOR COMMON QUERIES
-- ============================================

-- View: Active Students
CREATE OR REPLACE VIEW active_students AS
SELECT 
    id, id_number, email, first_name, last_name, full_name,
    created_at, last_login
FROM users
WHERE role = 'student' AND status = 'active';

-- View: Exam Results Summary
CREATE OR REPLACE VIEW exam_results_summary AS
SELECT 
    se.id,
    se.student_id,
    CONCAT(u.first_name, ' ', u.last_name) as student_name,
    u.id_number,
    se.exam_id,
    e.title as exam_title,
    se.score,
    se.total_points,
    se.percentage,
    se.status,
    se.started_at,
    se.submitted_at
FROM student_exams se
JOIN users u ON se.student_id = u.id
JOIN exams e ON se.exam_id = e.id;

-- View: Violation Summary
CREATE OR REPLACE VIEW violation_summary AS
SELECT 
    v.id,
    v.student_id,
    CONCAT(u.first_name, ' ', u.last_name) as student_name,
    u.id_number,
    v.exam_id,
    e.title as exam_title,
    v.violation_type,
    v.severity,
    v.status,
    v.detected_at
FROM violations v
JOIN users u ON v.student_id = u.id
JOIN exams e ON v.exam_id = e.id;

-- ============================================
-- STORED PROCEDURES
-- ============================================

DELIMITER //

-- Procedure: Calculate Exam Score
CREATE PROCEDURE IF NOT EXISTS calculate_exam_score(IN p_student_exam_id INT)
BEGIN
    DECLARE v_total_points DECIMAL(10,2);
    DECLARE v_earned_points DECIMAL(10,2);
    DECLARE v_percentage DECIMAL(5,2);
    
    -- Calculate total possible points
    SELECT SUM(q.points) INTO v_total_points
    FROM questions q
    JOIN student_exams se ON q.exam_id = se.exam_id
    WHERE se.id = p_student_exam_id;
    
    -- Calculate earned points
    SELECT SUM(sa.points_earned) INTO v_earned_points
    FROM student_answers sa
    WHERE sa.student_exam_id = p_student_exam_id;
    
    -- Calculate percentage
    IF v_total_points > 0 THEN
        SET v_percentage = (v_earned_points / v_total_points) * 100;
    ELSE
        SET v_percentage = 0;
    END IF;
    
    -- Update student exam record
    UPDATE student_exams
    SET 
        score = v_earned_points,
        total_points = v_total_points,
        percentage = v_percentage,
        status = 'graded'
    WHERE id = p_student_exam_id;
END //

DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

DELIMITER //

-- Trigger: Auto-update full_name on user insert/update
CREATE TRIGGER IF NOT EXISTS before_user_insert
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
    IF NEW.full_name IS NULL OR NEW.full_name = '' THEN
        SET NEW.full_name = CONCAT_WS(' ', NEW.first_name, NEW.middle_name, NEW.last_name);
    END IF;
END //

CREATE TRIGGER IF NOT EXISTS before_user_update
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    IF NEW.full_name IS NULL OR NEW.full_name = '' THEN
        SET NEW.full_name = CONCAT_WS(' ', NEW.first_name, NEW.middle_name, NEW.last_name);
    END IF;
END //

DELIMITER ;

-- ============================================
-- INDEXES FOR PERFORMANCE
-- ============================================

-- Additional composite indexes
CREATE INDEX idx_student_exam_status ON student_exams(student_id, exam_id, status);
CREATE INDEX idx_violation_student_exam ON violations(student_id, exam_id, status);
CREATE INDEX idx_user_role_status ON users(role, status);

-- ============================================
-- GRANT PERMISSIONS (Optional)
-- ============================================
-- GRANT ALL PRIVILEGES ON testbank_db.* TO 'testbank_user'@'localhost' IDENTIFIED BY 'your_password';
-- FLUSH PRIVILEGES;

-- ============================================
-- END OF SCHEMA
-- ============================================

SELECT 'Database schema created successfully!' as message;
