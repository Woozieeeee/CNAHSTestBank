-- Create faculty_courses join table to assign courses to faculty users
CREATE TABLE IF NOT EXISTS faculty_courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL,
    course_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_faculty_course (faculty_id, course_id),
    KEY idx_faculty (faculty_id),
    KEY idx_course (course_id),
    CONSTRAINT fk_faculty_courses_faculty
        FOREIGN KEY (faculty_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_faculty_courses_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
);
