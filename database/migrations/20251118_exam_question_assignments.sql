-- Migration: Exam question assignment + custom question tables (2025-11-18)
-- This script introduces the structures required to reuse question bank items
-- inside the Create Exam workflow without duplicating content.

START TRANSACTION;

CREATE TABLE IF NOT EXISTS exam_custom_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice','true_false','short_answer','essay') NOT NULL DEFAULT 'multiple_choice',
    difficulty ENUM('easy','medium','hard','expert') NOT NULL DEFAULT 'easy',
    explanation TEXT NULL,
    points DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_custom_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_custom_question_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    custom_question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_custom_option_question FOREIGN KEY (custom_question_id)
        REFERENCES exam_custom_questions(id) ON DELETE CASCADE,
    INDEX idx_custom_question_id (custom_question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_question_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    bank_question_id INT NULL,
    custom_question_id INT NULL,
    points DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    order_index INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assignment_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_assignment_bank_question FOREIGN KEY (bank_question_id) REFERENCES exam_questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_assignment_custom_question FOREIGN KEY (custom_question_id) REFERENCES exam_custom_questions(id) ON DELETE CASCADE,
    CONSTRAINT chk_assignment_source CHECK (
        (bank_question_id IS NOT NULL AND custom_question_id IS NULL)
        OR (bank_question_id IS NULL AND custom_question_id IS NOT NULL)
    ),
    INDEX idx_assignment_exam (exam_id),
    INDEX idx_assignment_bank (bank_question_id),
    INDEX idx_assignment_custom (custom_question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed assignments for existing exams so legacy data remains accessible
SET @current_exam := NULL;
SET @row_number := 0;

INSERT INTO exam_question_assignments (exam_id, bank_question_id, points, order_index)
SELECT
    ranked.exam_id,
    ranked.question_id,
    ranked.points,
    ranked.order_index
FROM (
    SELECT
        eq.exam_id,
        eq.id AS question_id,
        COALESCE(eq.points, 1.00) AS points,
        @row_number := IF(@current_exam = eq.exam_id, @row_number + 1, 1) AS order_index,
        @current_exam := eq.exam_id AS current_exam_tracker
    FROM exam_questions eq
    JOIN exams e ON eq.exam_id = e.id
    CROSS JOIN (SELECT @current_exam := NULL, @row_number := 0) vars
    ORDER BY eq.exam_id, eq.id
) ranked
ON DUPLICATE KEY UPDATE
    points = VALUES(points),
    order_index = VALUES(order_index);

COMMIT;
