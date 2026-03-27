-- Migration: Create exam_participants table to mirror section students per exam
START TRANSACTION;

CREATE TABLE IF NOT EXISTS exam_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id BIGINT(20) UNSIGNED NOT NULL,
    section_id BIGINT(20) UNSIGNED NOT NULL,
    status ENUM('pending','in_progress','completed','absent') NOT NULL DEFAULT 'pending',
    invited_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_exam_student (exam_id, student_id),
    KEY idx_exam_participants_section (section_id),
    KEY idx_exam_participants_status (status),
    CONSTRAINT fk_exam_participants_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_participants_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed participants for existing exams based on their sections
INSERT INTO exam_participants (exam_id, student_id, section_id, status)
SELECT e.id, ss.student_id, e.section_id, 'pending'
FROM exams e
JOIN section_students ss ON ss.section_id = e.section_id
WHERE ss.status = 'active'
ON DUPLICATE KEY UPDATE section_id = VALUES(section_id);

COMMIT;
