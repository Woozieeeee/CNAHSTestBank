-- ============================================
-- Seed Student Courses for Testing
-- Populates student_courses table with sample data
-- Date: 2025-10-10
-- ============================================

USE `exam_system`;

-- Insert sample courses for student ID 36 (adjust student_id as needed)
-- Faculty IDs: 5, 6, 7 (adjust based on your faculty users)

INSERT INTO `student_courses` (`student_id`, `course_name`, `section`, `faculty_id`, `status`, `enrolled_at`) VALUES
(36, 'General Science', 'A', 5, 'active', '2025-09-01 08:00:00'),
(36, 'Mathematics', 'B', 5, 'active', '2025-09-01 08:00:00'),
(36, 'English Literature', 'A', 6, 'active', '2025-09-01 08:00:00'),
(36, 'History', 'C', 7, 'active', '2025-09-01 08:00:00'),
(36, 'Computer Science', 'A', 5, 'active', '2025-09-01 08:00:00')
ON DUPLICATE KEY UPDATE 
    `section` = VALUES(`section`),
    `faculty_id` = VALUES(`faculty_id`),
    `status` = VALUES(`status`);

-- Verify insertion
SELECT 
    sc.id,
    sc.course_name,
    sc.section,
    CONCAT(u.first_name, ' ', u.last_name) AS instructor_name,
    sc.status,
    sc.enrolled_at
FROM student_courses sc
LEFT JOIN users u ON u.id = sc.faculty_id
WHERE sc.student_id = 36
ORDER BY sc.enrolled_at DESC;

-- Show summary
SELECT 
    COUNT(*) AS total_courses,
    COUNT(DISTINCT faculty_id) AS total_instructors
FROM student_courses
WHERE student_id = 36 AND status = 'active';
