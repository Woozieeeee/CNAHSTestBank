<?php
// Optimized API for Available Exams
// Path: student/backend/api/available.php

// Force timezone
date_default_timezone_set('Asia/Manila');

// Headers
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Error handling
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../auth/auth_middleware.php';

try {
    // Auth
    AuthMiddleware::requireRole('student');
    $userId = AuthMiddleware::getCurrentUserId();

    $db = new Database();
    $pdo = $db->getConnection();

    // Inputs
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = isset($_GET['per_page']) ? max(1, min(50, (int)$_GET['per_page'])) : 10;
    $filterFacultyId = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : 0;
    $filterSectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
    $offset = ($page - 1) * $perPage;
    
    // Base WHERE: Time window and Status
    // Convert NOW() to Manila time for comparison if DB is in UTC, but assuming DB stores datetimes without TZ or as is.
    // The previous code used CONVERT_TZ(NOW(), @@session.time_zone, '+08:00') which implies DB session might be UTC.
    // Let's stick to safe comparison: valid start/end times.
    
    // Note: We'll select exams where:
    // 1. Current time is between start_time and end_time (or start_time passed if no end_time)
    // 2. User has NOT submitted it.
    // 3. User is a participant.

    $now = date('Y-m-d H:i:s');
    
    // 1. Participant check subquery
    $participantCheck = "EXISTS (SELECT 1 FROM exam_participants ep WHERE ep.exam_id = e.id AND ep.student_id = :uid1)";
    
    // 2. Not submitted check subquery
    // Check both session_states and sessions for robustness
    $notSubmittedCheck = "NOT EXISTS (
        SELECT 1 FROM exam_session_states ess 
        WHERE ess.exam_id = e.id AND ess.user_id = :uid2 
        AND (ess.status IN ('submitted','terminated','aborted','expired') OR ess.submitted_at IS NOT NULL)
    ) AND NOT EXISTS (
        SELECT 1 FROM exam_sessions es 
        WHERE es.exam_id = e.id AND es.student_id = :uid3 
        AND (es.status IN ('completed', 'submitted', 'finished', 'terminated') OR es.completed_at IS NOT NULL)
    )";

    // 3. Time window check
    // We use CONVERT_TZ ensures we compare against Manila time if server/DB is UTC
    $timeCheck = "(
        (e.start_time IS NOT NULL AND e.start_time <= CONVERT_TZ(NOW(), @@session.time_zone, '+08:00'))
        AND 
        (e.end_time IS NULL OR e.end_time >= CONVERT_TZ(NOW(), @@session.time_zone, '+08:00'))
    )";

    // Count Total
    $countSql = "SELECT COUNT(*) FROM exams e 
                 WHERE $participantCheck 
                 AND $notSubmittedCheck 
                 AND $timeCheck" . ($filterFacultyId > 0 ? " AND e.created_by_id = :fidCount" : "") . ($filterSectionId > 0 ? " AND e.section_id = :sidCount" : "");
                 
    $stmt = $pdo->prepare($countSql);
    $paramsCount = [':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId];
    if ($filterFacultyId > 0) $paramsCount[':fidCount'] = $filterFacultyId;
    if ($filterSectionId > 0) $paramsCount[':sidCount'] = $filterSectionId;
    $stmt->execute($paramsCount);
    $total = (int)$stmt->fetchColumn();

    // Detect optional columns
    $hasCourseCol = false;
    try {
        $pdo->query("SELECT e.course FROM exams e LIMIT 1");
        $hasCourseCol = true;
    } catch (Throwable $ignored) {
        $hasCourseCol = false;
    }

    $hasWebcamCol = false;
    try {
        $pdo->query("SELECT e.require_webcam FROM exams e LIMIT 1");
        $hasWebcamCol = true;
    } catch (Throwable $ignored) {
        $hasWebcamCol = false;
    }

    // Fetch Items with faculty and section details
    $sql = "SELECT 
                e.id, 
                e.id AS exam_id, 
                e.title AS name,
                e.start_time AS available_from,
                e.end_time AS available_until,
                e.duration AS duration_minutes,
                e.difficulty_level,
                e.question_count AS questions_count,
                e.require_fullscreen,
                e.max_violations,
                e.allow_copy,
                e.auto_submit_on_exit,
                " . ($hasWebcamCol ? "e.require_webcam" : "0") . " AS require_webcam,
                e.section_id,
                e.created_by_id AS faculty_id,
                " . ($hasCourseCol ? "e.course" : "NULL") . " AS course,
                CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS faculty_name,
                s.name AS section_name,
                s.code AS section_code
            FROM exams e
            LEFT JOIN users u ON u.id = e.created_by_id
            LEFT JOIN sections s ON s.id = e.section_id
            WHERE $participantCheck 
            AND $notSubmittedCheck 
            AND $timeCheck
            " . ($filterFacultyId > 0 ? " AND e.created_by_id = :fid" : "") . "
            " . ($filterSectionId > 0 ? " AND e.section_id = :sid" : "") . "
            ORDER BY e.start_time ASC, e.id ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':uid1', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':uid2', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':uid3', $userId, PDO::PARAM_INT);
    if ($filterFacultyId > 0) $stmt->bindValue(':fid', $filterFacultyId, PDO::PARAM_INT);
    if ($filterSectionId > 0) $stmt->bindValue(':sid', $filterSectionId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format items
    $formattedItems = [];
    foreach ($items as $row) {
        // Calculate remaining seconds if needed, or status
        $endTime = $row['available_until'] ? strtotime($row['available_until']) : null;
        $nowTs = time();
        $remaining = $endTime ? max(0, $endTime - $nowTs) : null;
        
        $formattedItems[] = [
            'exam_id' => (string)$row['id'],
            'id' => (string)$row['id'],
            'name' => $row['name'],
            'course' => $row['course'],
            'available_from' => $row['available_from'],
            'available_until' => $row['available_until'],
            'duration_minutes' => (int)$row['duration_minutes'],
            'questions_count' => (int)$row['questions_count'],
            'status' => 'Open',
            'status_badge' => 'success',
            'remaining_seconds' => $remaining,
            'difficulty_level' => $row['difficulty_level'] ?? 'medium',
            
            // Policies
            'require_fullscreen' => (bool)$row['require_fullscreen'],
            'max_violations' => (int)$row['max_violations'],
            'allow_copy' => (bool)$row['allow_copy'],
            'auto_submit_on_exit' => (bool)$row['auto_submit_on_exit'],
            
            'section_id' => $row['section_id'],
            'faculty_id' => $row['faculty_id'],
            'faculty_name' => $row['faculty_name'],
            // For classroom-style chips
            'assigned_faculty_name' => $row['faculty_name'],
            'assigned_subject_name' => $row['course'],
            'assigned_subject_code' => null,
            'section_name' => $row['section_name'],
            'section_code' => $row['section_code']
        ];
    }

    echo json_encode([
        'success' => true,
        'type' => 'available',
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total
        ],
        'items' => $formattedItems,
        'mode' => 'optimized-available'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal Server Error',
        'error' => $e->getMessage()
    ]);
}
