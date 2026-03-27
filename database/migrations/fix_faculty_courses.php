<?php
/**
 * Fix faculty_courses schema by adding course_id mappings.
 * Run via browser: http://localhost/NewFolder/database/migrations/fix_faculty_courses.php
 */

require_once __DIR__ . '/../../config/database.php';

date_default_timezone_set('Asia/Manila');

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Fix faculty_courses</title><style>body{background:#121212;color:#e0e0e0;font-family:monospace;padding:24px;}h1{color:#90caf9;}p{margin:6px 0;}code{color:#ffb74d;} .ok{color:#81c784;} .warn{color:#ffb74d;} .err{color:#ef5350;} .info{color:#64b5f6;}</style></head><body>";

echo "<h1>faculty_courses Schema Fix</h1>";

try {
    $database = new Database();
    $db = $database->getConnection();

    $columns = [];
    $stmt = $db->query("SHOW COLUMNS FROM faculty_courses");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $columns[$col['Field']] = $col;
    }

    if (!isset($columns['course_id'])) {
        $db->exec("ALTER TABLE faculty_courses ADD COLUMN course_id BIGINT UNSIGNED NULL AFTER faculty_id");
        echo "<p class='ok'>Added <code>course_id</code> column to <code>faculty_courses</code>.</p>";
    } else {
        echo "<p class='info'><code>course_id</code> column already exists.</p>";
    }

    // Ensure status column exists for filtering
    if (!isset($columns['status'])) {
        $db->exec("ALTER TABLE faculty_courses ADD COLUMN status ENUM('active','inactive','archived') DEFAULT 'active' AFTER academic_year");
        echo "<p class='ok'>Added <code>status</code> column to <code>faculty_courses</code>.</p>";
    }

    // Drop conflicting unique indexes
    $indexes = $db->query("SHOW INDEX FROM faculty_courses")->fetchAll(PDO::FETCH_ASSOC);
    $indexNames = array_unique(array_column($indexes, 'Key_name'));
    foreach ($indexNames as $key) {
        if (in_array($key, ['uniq_faculty_course', 'uniq_faculty_course_id'])) {
            try {
                $db->exec("ALTER TABLE faculty_courses DROP INDEX `$key`");
                echo "<p class='info'>Dropped legacy index <code>$key</code>.</p>";
            } catch (PDOException $dropEx) {
                echo "<p class='warn'>Could not drop index <code>$key</code>: " . htmlspecialchars($dropEx->getMessage()) . "</p>";
            }
        }
    }

    try {
        $db->exec("ALTER TABLE faculty_courses ADD UNIQUE KEY uniq_faculty_course_pair (faculty_id, course_id)");
        echo "<p class='ok'>Added unique key <code>uniq_faculty_course_pair</code>.</p>";
    } catch (PDOException $ex) {
        if (strpos($ex->getMessage(), 'Duplicate') !== false) {
            echo "<p class='warn'>Duplicate faculty/course pairs exist. Mapping will resolve before re-adding index.</p>";
        } else {
            echo "<p class='info'>Unique key already present.</p>";
        }
    }

    // Ensure courses records exist for each faculty course (by course_code)
    $insertByCode = "INSERT INTO courses (course_code, course_name, description, credits, created_by)
        SELECT DISTINCT fc.course_code, fc.course_name, fc.description, 3, fc.faculty_id
        FROM faculty_courses fc
        LEFT JOIN courses c ON c.course_code = fc.course_code
        WHERE fc.course_code IS NOT NULL AND fc.course_code <> '' AND c.id IS NULL";
    $rowsCode = $db->exec($insertByCode);
    echo "<p class='info'>Inserted $rowsCode course records by <code>course_code</code>.</p>";

    // Insert by course_name when course_code missing
    $insertByName = "INSERT INTO courses (course_code, course_name, description, credits, created_by)
        SELECT DISTINCT CONCAT('AUTO_', fc.id), fc.course_name, fc.description, 3, fc.faculty_id
        FROM faculty_courses fc
        LEFT JOIN courses c ON c.course_name = fc.course_name
        WHERE (fc.course_code IS NULL OR fc.course_code = '') AND c.id IS NULL";
    $rowsName = $db->exec($insertByName);
    echo "<p class='info'>Inserted $rowsName course records by <code>course_name</code>.</p>";

    // Update faculty_courses.course_id using course_code
    $updateByCode = "UPDATE faculty_courses fc
        JOIN courses c ON c.course_code = fc.course_code
        SET fc.course_id = c.id
        WHERE fc.course_code IS NOT NULL AND fc.course_code <> ''";
    $rowsUpdateCode = $db->exec($updateByCode);
    echo "<p class='ok'>Mapped $rowsUpdateCode faculty courses using <code>course_code</code>.</p>";

    // Fill remaining using course_name
    $updateByName = "UPDATE faculty_courses fc
        JOIN courses c ON c.course_name = fc.course_name
        SET fc.course_id = c.id
        WHERE (fc.course_id IS NULL OR fc.course_id = 0)";
    $rowsUpdateName = $db->exec($updateByName);
    echo "<p class='ok'>Mapped $rowsUpdateName faculty courses using <code>course_name</code>.</p>";

    // Check for unmapped faculty courses
    $unmapped = $db->query("SELECT COUNT(*) as missing FROM faculty_courses WHERE course_id IS NULL")->fetch(PDO::FETCH_ASSOC);
    if (($unmapped['missing'] ?? 0) > 0) {
        echo "<p class='warn'>There are still {$unmapped['missing']} faculty course rows without course_id. Please review manually.</p>";
    } else {
        echo "<p class='ok'>All faculty_courses rows now have <code>course_id</code>.</p>";
    }

    echo "<p class='ok'><strong>Schema fix completed.</strong></p>";
    echo "<p class='info'>Next: re-run <code>seed_sample_data.php</code> (optional) and refresh Student Progress page.</p>";

} catch (Exception $e) {
    echo "<p class='err'><strong>ERROR:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre class='err'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</body></html>";
