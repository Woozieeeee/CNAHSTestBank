<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../shared/lib/Notification.php';

try {
    AuthMiddleware::requireRole('student');
    $uid = AuthMiddleware::getCurrentUserId();
    
    // Release session lock immediately so other requests (like dashboard loading) aren't blocked
    session_write_close();
    
    // Use global $pdo from config/database.php
    if (!isset($pdo)) {
        throw new Exception("Database connection not established");
    }

    // Lazy-check for available exams and generate notifications if missing
    checkAndNotifyAvailableExams($pdo, $uid);

    // Fetch notifications
    $stmt = $pdo->prepare("
        SELECT n.id, n.title, n.message, n.type, n.link, n.category, n.created_at, n.is_read, n.is_urgent, n.is_starred,
               COALESCE(n.author, 'System') as author,
               u.profile_picture as author_avatar
        FROM notifications n
        LEFT JOIN users u ON n.sender_id = u.id
        WHERE n.user_id = ? 
        ORDER BY n.is_read ASC, n.created_at DESC 
        LIMIT 50
    ");
    $stmt->execute([$uid]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count unread
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $countStmt->execute([$uid]);
    $unreadCount = $countStmt->fetchColumn();

    echo json_encode([
        'success' => true, 
        'notifications' => $notifications, 
        'unread_count' => $unreadCount
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Check for exams that are available NOW but haven't been notified yet.
 */
function checkAndNotifyAvailableExams($pdo, $uid) {
    try {
        // Ensure schema exists
        Notification::ensureSchema($pdo);

        // 1. Identify columns for flexibility (handling different schema versions)
        $stmtCols = $pdo->query("SHOW COLUMNS FROM exams");
        $cols = $stmtCols->fetchAll(PDO::FETCH_COLUMN);
        
        $hasCreatedBy = in_array('created_by_id', $cols);
        $hasFacultyId = in_array('faculty_id', $cols);
        $hasSectionId = in_array('section_id', $cols);
        
        // Build the faculty/creator join condition dynamically
        $creatorJoin = "";
        if ($hasCreatedBy && $hasFacultyId) {
            $creatorJoin = "(e.created_by_id = sf.faculty_id OR e.faculty_id = sf.faculty_id)";
        } elseif ($hasCreatedBy) {
            $creatorJoin = "e.created_by_id = sf.faculty_id";
        } elseif ($hasFacultyId) {
            $creatorJoin = "e.faculty_id = sf.faculty_id";
        } else {
            $creatorJoin = "1=0"; // Should not happen in valid schema
        }

        $sectionCol = $hasSectionId ? "e.section_id" : "NULL";

        // Query for available exams for this student
        // We look for exams that started in the last 24 hours (to avoid notifying for very old exams if user logs in after a month)
        // OR exams that are currently active.
        // Actually, "finally available" means start_time just passed.
        // Let's just find ALL currently active exams.
        
        $sql = "
        SELECT e.id, e.title, e.start_time 
        FROM exams e 
        WHERE 
          (e.status = 'active' OR e.status = 'scheduled' OR e.status = 'published')
          AND e.start_time <= NOW() 
          AND e.end_time > NOW()
          AND (
            -- 1. Direct participant
            EXISTS (SELECT 1 FROM exam_participants ep WHERE ep.exam_id = e.id AND ep.student_id = :uid1)
            OR
            -- 2. Section participant
            " . ($hasSectionId ? "EXISTS (SELECT 1 FROM section_students ss WHERE ss.section_id = e.section_id AND ss.student_id = :uid2)" : "1=0") . "
            OR
            -- 3. Faculty section participant (catch-all)
            (
               ($sectionCol IS NULL OR $sectionCol = 0)
               AND EXISTS (
                 SELECT 1 FROM section_students ss
                 JOIN section_faculty sf ON ss.section_id = sf.section_id
                 WHERE ss.student_id = :uid3 AND ($creatorJoin)
               )
            )
          )
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid1' => $uid, ':uid2' => $uid, ':uid3' => $uid]);
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($exams as $exam) {
            // Check if notification exists
            $check = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id = ? AND type = 'exam_available' AND target_id = ? LIMIT 1");
            $check->execute([$uid, $exam['id']]);
            
            if (!$check->fetchColumn()) {
                // Create notification
                $message = "The exam '{$exam['title']}' is now available to take.";
                $link = "/NewFolder/student/frontend/pages/exams/take.php?id=" . $exam['id'];
                
                // Use Notification class helper if possible, or direct insert
                // Direct insert to ensure we control the target_id/type logic
                $insert = $pdo->prepare("
                    INSERT INTO notifications 
                    (user_id, title, message, type, link, category, target_type, target_id, created_at, is_read, is_urgent) 
                    VALUES (?, ?, ?, 'exam_available', ?, 'important', 'exam', ?, NOW(), 0, 1)
                ");
                $insert->execute([
                    $uid, 
                    "Exam Available: {$exam['title']}", 
                    $message, 
                    $link, 
                    $exam['id']
                ]);
            }
        }
    } catch (Exception $e) {
        // Log error but don't fail the request
        error_log("CheckAndNotifyAvailableExams Error: " . $e->getMessage());
    }
}
?>