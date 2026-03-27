<?php
/**
 * Exams List API
 * Returns list of exams for dropdowns and filters
 */

require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';

// Set timezone
date_default_timezone_set('Asia/Manila');

// Initialize session properly
AuthMiddleware::initSession();

header('Content-Type: application/json');

try {
    // Check authentication manually to avoid middleware conflicts
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        Response::error('Not authenticated', 401);
        exit;
    }
    
    $userRole = $_SESSION['role'] ?? null;
    if (!in_array($userRole, ['faculty', 'admin', 'super_admin'])) {
        Response::error('Forbidden: faculty or admin only', 403);
        exit;
    }
    
    $db = SharedDatabase::getInstance();
    $facultyId = $_SESSION['user_id'];
    $isAdmin = in_array($_SESSION['role'] ?? null, ['admin','super_admin']);
    $scopeAll = isset($_GET['scope']) && $_GET['scope'] === 'all';
    
    if (!$facultyId) {
        Response::error('Faculty ID not found in session', 401);
        exit;
    }
    
    // Build query defensively for variable schemas
    $columnExists = function($table, $column) use ($db) {
        try { return $db->fetchOne("SHOW COLUMNS FROM {$table} LIKE ?", [$column]) ? true : false; } catch (Exception $_) { return false; }
    };

    $hasCourseName = $columnExists('exams', 'course_name');
    $hasCourse     = $columnExists('exams', 'course');
    $hasSection    = $columnExists('exams', 'section');
    $hasSectionId  = $columnExists('exams', 'section_id');
    $hasExamType   = $columnExists('exams', 'exam_type');
    
    // Core columns that should always exist (skipping check for performance and reliability)
    $hasCreatedAt  = true;
    $hasStatus     = true;
    $hasDuration   = true;
    $hasStartTime  = true;

    // Safe table checks
    $tableExists = function($table) use ($db) {
        try { return $db->fetchOne("SHOW TABLES LIKE '{$table}'") ? true : false; } catch (Exception $_) { return false; }
    };
    $hasSectionsTbl = $tableExists('sections');
    $hasCoursesTbl  = $tableExists('courses');
    $hasUsersTbl    = $tableExists('users');

    // User-assigned subject/section (for banner display)
    $uHasSubjectCode = $columnExists('users', 'subject_code');
    $uHasSubject     = $columnExists('users', 'subject');
    $uHasCourseName  = $columnExists('users', 'course_name');
    $uHasCourse      = $columnExists('users', 'course');
    $uHasDepartment  = $columnExists('users', 'department');
    $uHasSection     = $columnExists('users', 'section');
    $uHasSectionName = $columnExists('users', 'section_name');
    $uHasSectionLbl  = $columnExists('users', 'section_label');
    $uHasStrand      = $columnExists('users', 'strand');

    $facultySubjectCol = 'NULL AS faculty_subject';
    if ($uHasSubjectCode)      { $facultySubjectCol = 'u.subject_code AS faculty_subject'; }
    else if ($uHasSubject)     { $facultySubjectCol = 'u.subject AS faculty_subject'; }
    else if ($uHasCourseName)  { $facultySubjectCol = 'u.course_name AS faculty_subject'; }
    else if ($uHasCourse)      { $facultySubjectCol = 'u.course AS faculty_subject'; }
    else if ($uHasDepartment)  { $facultySubjectCol = 'u.department AS faculty_subject'; }

    $facultySectionCol = 'NULL AS faculty_section';
    if ($uHasSection)          { $facultySectionCol = 'u.section AS faculty_section'; }
    else if ($uHasSectionName) { $facultySectionCol = 'u.section_name AS faculty_section'; }
    else if ($uHasSectionLbl)  { $facultySectionCol = 'u.section_label AS faculty_section'; }
    else if ($uHasStrand)      { $facultySectionCol = 'u.strand AS faculty_section'; }


    $joinParts = [];
    if ($hasSectionId && $hasSectionsTbl) { $joinParts[] = 'LEFT JOIN sections s ON s.id = exams.section_id'; }
    if ($hasUsersTbl) { $joinParts[] = 'LEFT JOIN users u ON u.id = exams.faculty_id'; }
    if ($hasCoursesTbl) { $joinParts[] = 'LEFT JOIN courses c ON c.id = exams.course_id'; }
    $join = implode(' ', $joinParts);
    
    $select = [
        'exams.id',
        'exams.title',
        // Prioritize joined course name when available
        ($hasCoursesTbl ? 'COALESCE(c.course_name, ' : 'COALESCE(') . ($hasCourseName ? 'exams.course_name' : ($hasCourse ? 'exams.course' : "''")) . ') AS course_name',
        ($hasCoursesTbl ? 'c.course_code' : "NULL AS course_code"),
        $hasSection ? 'exams.section' : ($hasSectionId ? 's.name AS section' : "NULL AS section"),
        $hasExamType ? 'exams.exam_type' : "NULL AS exam_type",
        $hasStatus ? 'exams.status' : "NULL AS status",
        $hasDuration ? 'exams.duration' : "NULL AS duration",
        $hasStartTime ? 'exams.start_time' : "NULL AS start_time",
        $hasCreatedAt ? 'exams.created_at' : "NULL AS created_at",
        '(SELECT COUNT(*) FROM exam_questions WHERE exam_id = exams.id) AS question_count',
        'exams.faculty_id',
        ($hasUsersTbl ? 'u.first_name' : "NULL AS first_name"),
        ($hasUsersTbl ? 'u.last_name' : "NULL AS last_name"),
        ($hasUsersTbl ? 'u.username' : "NULL AS username"),
        $facultySubjectCol,
        $facultySectionCol,
        // Subject from faculty_courses (improved to use joined course info if available)
        ($hasCoursesTbl ? '(SELECT COALESCE(c2.course_code, fc.course_code) FROM faculty_courses fc LEFT JOIN courses c2 ON c2.id = fc.course_id WHERE fc.faculty_id = exams.faculty_id ORDER BY fc.id DESC LIMIT 1)' : 'NULL') . ' AS faculty_course_code',
        ($hasCoursesTbl ? '(SELECT COALESCE(c2.course_name, fc.course_name) FROM faculty_courses fc LEFT JOIN courses c2 ON c2.id = fc.course_id WHERE fc.faculty_id = exams.faculty_id ORDER BY fc.id DESC LIMIT 1)' : 'NULL') . ' AS faculty_course_name',
        // Section from section_faculty → sections
        ($hasSectionsTbl ? '(SELECT s2.code FROM section_faculty sf LEFT JOIN sections s2 ON s2.id = sf.section_id WHERE sf.faculty_id = exams.faculty_id ORDER BY s2.created_at DESC, s2.id DESC LIMIT 1)' : 'NULL') . ' AS faculty_section_code',
        ($hasSectionsTbl ? '(SELECT CONCAT(COALESCE(s2.name,\'\'), CASE WHEN s2.department IS NULL OR s2.department=\'\' THEN \'\' ELSE CONCAT(\' - \', s2.department) END) FROM section_faculty sf LEFT JOIN sections s2 ON s2.id = sf.section_id WHERE sf.faculty_id = exams.faculty_id ORDER BY s2.created_at DESC, s2.id DESC LIMIT 1)' : 'NULL') . ' AS faculty_section_label'
    ];
    $order = $hasCreatedAt ? 'ORDER BY exams.created_at DESC' : 'ORDER BY exams.id DESC';

    if ($isAdmin && $scopeAll) {
        $sql = "SELECT " . implode(', ', $select) . " FROM exams {$join} WHERE exams.title != 'Question Bank' {$order}";
        $exams = $db->fetchAll($sql);
    } else {
        $sql = "SELECT " . implode(', ', $select) . " FROM exams {$join} WHERE exams.faculty_id = ? AND exams.title != 'Question Bank' {$order}";
        $exams = $db->fetchAll($sql, [$facultyId]);
    }
    
    Response::success(['exams' => $exams]);
    
} catch (Exception $e) {
    Response::error('Server error: ' . $e->getMessage(), 500);
}
