<?php
/**
 * Phase 1: Create Trigger and Stored Procedure
 * Separate script for complex SQL objects
 */

// CLI only
if (php_sapi_name() !== 'cli') {
    die("This script must be run from command line.\n");
}

echo "\n";
echo "Creating trigger and stored procedure...\n\n";

try {
    $db = new PDO(
        "mysql:host=localhost;dbname=exam_system;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'"
        ]
    );
    
    // Drop existing trigger
    echo "Dropping existing trigger...\n";
    try {
        $db->exec("DROP TRIGGER IF EXISTS after_exam_submit");
        echo "  ✅ Dropped\n\n";
    } catch (PDOException $e) {
        echo "  ⚠️  " . $e->getMessage() . "\n\n";
    }
    
    // Create trigger
    echo "Creating trigger: after_exam_submit...\n";
    $trigger = "
CREATE TRIGGER after_exam_submit
AFTER INSERT ON exam_attempts
FOR EACH ROW
BEGIN
    DECLARE exam_course VARCHAR(100);
    DECLARE exam_creator BIGINT(20) UNSIGNED;
    DECLARE exam_start DATETIME;
    DECLARE attempt_start DATETIME;
    DECLARE late_minutes INT;
    DECLARE is_late TINYINT(1);
    
    -- Get exam details
    SELECT course, created_by_id, start_time
    INTO exam_course, exam_creator, exam_start
    FROM exams
    WHERE id = NEW.exam_id
    LIMIT 1;
    
    -- Get attempt start time
    SET attempt_start = NEW.started_at;
    
    -- Calculate if late
    IF exam_start IS NOT NULL AND attempt_start > exam_start THEN
        SET is_late = 1;
        SET late_minutes = TIMESTAMPDIFF(MINUTE, exam_start, attempt_start);
    ELSE
        SET is_late = 0;
        SET late_minutes = 0;
    END IF;
    
    -- Insert or update attendance record
    INSERT INTO exam_attendance (
        student_id,
        exam_id,
        course,
        faculty_id,
        attempt_id,
        status,
        was_late,
        minutes_late,
        marked_at
    ) VALUES (
        NEW.student_id,
        NEW.exam_id,
        exam_course,
        exam_creator,
        NEW.id,
        IF(is_late = 1, 'late', 'present'),
        is_late,
        late_minutes,
        NOW()
    )
    ON DUPLICATE KEY UPDATE
        attempt_id = NEW.id,
        status = IF(is_late = 1, 'late', 'present'),
        was_late = is_late,
        minutes_late = late_minutes,
        marked_at = NOW(),
        updated_at = NOW();
END";
    
    $db->exec($trigger);
    echo "  ✅ Created successfully\n\n";
    
    // Drop existing procedure
    echo "Dropping existing procedure...\n";
    try {
        $db->exec("DROP PROCEDURE IF EXISTS compute_course_grade");
        echo "  ✅ Dropped\n\n";
    } catch (PDOException $e) {
        echo "  ⚠️  " . $e->getMessage() . "\n\n";
    }
    
    // Create procedure
    echo "Creating procedure: compute_course_grade...\n";
    $procedure = "
CREATE PROCEDURE compute_course_grade(
    IN p_student_id BIGINT(20) UNSIGNED,
    IN p_course VARCHAR(100),
    IN p_faculty_id BIGINT(20) UNSIGNED
)
BEGIN
    DECLARE v_weighted_score DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_total_weight DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_final_grade DECIMAL(5,2) DEFAULT 0.00;
    DECLARE v_exams_taken INT DEFAULT 0;
    DECLARE v_exams_total INT DEFAULT 0;
    DECLARE v_completion_rate DECIMAL(5,2) DEFAULT 0.00;
    DECLARE v_letter_grade VARCHAR(5);
    
    -- Calculate weighted score
    SELECT 
        COALESCE(SUM(
            (ea.score / e.total_questions * 100) * (cew.weight / 100)
        ), 0),
        COALESCE(SUM(cew.weight), 0),
        COUNT(DISTINCT ea.exam_id)
    INTO 
        v_weighted_score,
        v_total_weight,
        v_exams_taken
    FROM exam_attempts ea
    INNER JOIN exams e ON ea.exam_id = e.id
    INNER JOIN course_exam_weights cew ON cew.exam_id = e.id 
        AND cew.faculty_id = p_faculty_id 
        AND cew.course = p_course
    WHERE ea.student_id = p_student_id
        AND e.course = p_course
        AND ea.status = 'completed'
    GROUP BY ea.student_id;
    
    -- Get total exams for course
    SELECT COUNT(DISTINCT e.id)
    INTO v_exams_total
    FROM exams e
    INNER JOIN course_exam_weights cew ON cew.exam_id = e.id
    WHERE cew.faculty_id = p_faculty_id
        AND cew.course = p_course;
    
    -- Calculate final grade (normalize if weights don't sum to 100)
    IF v_total_weight > 0 THEN
        SET v_final_grade = (v_weighted_score / v_total_weight) * 100;
    ELSE
        SET v_final_grade = 0.00;
    END IF;
    
    -- Calculate completion rate
    IF v_exams_total > 0 THEN
        SET v_completion_rate = (v_exams_taken / v_exams_total) * 100;
    ELSE
        SET v_completion_rate = 0.00;
    END IF;
    
    -- Determine letter grade
    SET v_letter_grade = CASE
        WHEN v_final_grade >= 97 THEN 'A+'
        WHEN v_final_grade >= 93 THEN 'A'
        WHEN v_final_grade >= 90 THEN 'A-'
        WHEN v_final_grade >= 87 THEN 'B+'
        WHEN v_final_grade >= 83 THEN 'B'
        WHEN v_final_grade >= 80 THEN 'B-'
        WHEN v_final_grade >= 77 THEN 'C+'
        WHEN v_final_grade >= 73 THEN 'C'
        WHEN v_final_grade >= 70 THEN 'C-'
        WHEN v_final_grade >= 67 THEN 'D+'
        WHEN v_final_grade >= 63 THEN 'D'
        WHEN v_final_grade >= 60 THEN 'D-'
        ELSE 'F'
    END;
    
    -- Insert or update computed grade
    INSERT INTO computed_course_grades (
        student_id,
        faculty_id,
        course,
        weighted_score,
        total_weight,
        final_grade,
        letter_grade,
        exams_taken,
        exams_total,
        completion_rate,
        status,
        last_computed
    ) VALUES (
        p_student_id,
        p_faculty_id,
        p_course,
        v_weighted_score,
        v_total_weight,
        v_final_grade,
        v_letter_grade,
        v_exams_taken,
        v_exams_total,
        v_completion_rate,
        IF(v_completion_rate >= 100, 'completed', 'in_progress'),
        NOW()
    )
    ON DUPLICATE KEY UPDATE
        weighted_score = v_weighted_score,
        total_weight = v_total_weight,
        final_grade = v_final_grade,
        letter_grade = v_letter_grade,
        exams_taken = v_exams_taken,
        exams_total = v_exams_total,
        completion_rate = v_completion_rate,
        status = IF(v_completion_rate >= 100, 'completed', 'in_progress'),
        last_computed = NOW(),
        updated_at = NOW();
END";
    
    $db->exec($procedure);
    echo "  ✅ Created successfully\n\n";
    
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║          🎉 Trigger & Procedure Created! 🎉                ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    
} catch (PDOException $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n\n";
    exit(1);
}
