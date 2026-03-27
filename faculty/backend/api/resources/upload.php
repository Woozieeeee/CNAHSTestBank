<?php
/**
 * Upload Resource API
 * Handles PDF and Video uploads
 */

// Session will be started by AuthMiddleware with proper name

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/shared/lib/Notification.php';

header('Content-Type: application/json');

// Ensure we never leak HTML errors
@ini_set('display_errors','0');
@ini_set('html_errors','0');

$__hasResponded = false;
$emit = function(array $payload,int $status=200) use (&$__hasResponded){
    if($__hasResponded) return; $__hasResponded=true;
    while(ob_get_level()>0){@ob_end_clean();}
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};
set_exception_handler(function($e) use($emit){
    $emit(['success'=>false,'message'=>$e->getMessage()],400);
});
set_error_handler(function($sev,$msg,$file,$line) use($emit){
    if(!(error_reporting() & $sev)){return false;}
    $emit(['success'=>false,'message'=>$msg,'file'=>basename($file),'line'=>$line],400);
    return true;
});
register_shutdown_function(function() use($emit){
    $err=error_get_last();
    if($err && in_array($err['type'],[E_ERROR,E_CORE_ERROR,E_COMPILE_ERROR,E_PARSE])){
        $emit(['success'=>false,'message'=>'Fatal error: '.$err['message']],500);
    }
});

try {
    // Verify faculty authentication
    AuthMiddleware::requireRole('faculty');
    
    $faculty_id = $_SESSION['user_id'];
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Validate input (handle cases where file is larger than php.ini limits and $_FILES is empty)
    if (!isset($_POST['type'])) {
        throw new Exception('Missing "type" field');
    }
    if (!isset($_FILES['file']) || !is_array($_FILES['file']) || ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        // If content length exceeds post_max_size, PHP empties $_FILES and $_POST, check that
        $contentLen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMax    = ini_get('post_max_size');
        // Convert shorthand 512M -> bytes
        $bytes = function(string $val): int {
            if (preg_match('/^(\d+)([KMG]?)$/i', trim($val), $m)) {
                $num = (int)$m[1];
                $unit = strtoupper($m[2]);
                return $num * ($unit === 'G' ? 1024*1024*1024 : ($unit==='M' ? 1024*1024 : ($unit==='K'?1024:1)));
            }
            return (int)$val;
        };
        $limitBytes = $bytes($postMax);
        if ($contentLen > $limitBytes && $limitBytes > 0) {
            throw new Exception('Upload exceeds server limit of ' . $postMax . '. Please compress or contact admin.');
        }
        throw new Exception('File is required');
    }
    
    if (empty($_POST['section_id'])) {
        throw new Exception('Section is required');
    }
    
    $type = $_POST['type'];
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    // Category removed
    $allow_download = isset($_POST['allow_download']) ? (int)($_POST['allow_download'] ? 1 : 0) : 1;
    $section_id = intval($_POST['section_id']);
    
    // Verify faculty is assigned to this section
    $sectionCheck = $pdo->prepare(
        "SELECT COUNT(*) FROM section_faculty WHERE faculty_id = ? AND section_id = ?"
    );
    $sectionCheck->execute([$faculty_id, $section_id]);
    
    if ($sectionCheck->fetchColumn() == 0) {
        throw new Exception('You are not assigned to this section');
    }
    
    if (empty($title)) {
        throw new Exception('Title is required');
    }
    
    $file = $_FILES['file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errMap = [
            UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the server limit.',
            UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the form limit.',
            UPLOAD_ERR_PARTIAL    => 'The file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write the uploaded file to disk.',
            UPLOAD_ERR_EXTENSION  => 'File upload stopped by a PHP extension.'
        ];
        $msg = $errMap[$file['error']] ?? 'File upload error';
        throw new Exception($msg);
    }
    
    // Check file type and size
    $maxSize = $type === 'pdf' ? 10 * 1024 * 1024 : 500 * 1024 * 1024; // 10MB for PDF, 500MB for video
    
    if ($file['size'] > $maxSize) {
        $maxSizeMB = $maxSize / (1024 * 1024);
        throw new Exception("File size exceeds maximum allowed size of {$maxSizeMB}MB");
    }
    
    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if ($type === 'pdf') {
        if ($mimeType !== 'application/pdf') {
            throw new Exception('Only PDF files are allowed');
        }
    } else {
        if (strpos($mimeType, 'video/') !== 0) {
            throw new Exception('Only video files are allowed');
        }
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('resource_' . $type . '_') . '.' . $extension;
    
    // Set upload directory
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/uploads/resources/' . $type . '/';
    $uploadPath = $uploadDir . $filename;
    $relativePath = '/NewFolder/uploads/resources/' . $type . '/' . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Failed to save file');
    }
    
    // Insert into database
    $sql = "INSERT INTO faculty_resources (
                faculty_id, section_id, type, title, description, file_path, file_name, 
                file_size, mime_type, visibility
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    
    if (!$stmt->execute([
        $faculty_id,
        $section_id,
        $type,
        $title,
        $description,
        $relativePath,
        $file['name'],
        $file['size'],
        $mimeType,
        ($allow_download === 1 ? 'published' : 'draft')
    ])) {
        // Delete uploaded file if database insert fails
        unlink($uploadPath);
        throw new Exception("Failed to save resource");
    }
    
    $resource_id = $pdo->lastInsertId();
    
    // Notify students in the section
    try {
        Notification::ensureSchema($pdo);

        // Fetch Faculty Name
        $stmtFaculty = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
        $stmtFaculty->execute([$faculty_id]);
        $faculty = $stmtFaculty->fetch(PDO::FETCH_ASSOC);
        $facultyName = $faculty ? $faculty['last_name'] . ', ' . $faculty['first_name'] : 'Faculty';

        // Fetch Course/Subject Name
        $stmtSubject = $pdo->prepare("
            SELECT c.course_name 
            FROM sections s 
            JOIN courses c ON s.course_id = c.id 
            WHERE s.id = ?
        ");
        $stmtSubject->execute([$section_id]);
        $subjectName = $stmtSubject->fetchColumn() ?: 'Class';

        $stmtStudents = $pdo->prepare("SELECT student_id FROM section_students WHERE section_id = ?");
        $stmtStudents->execute([$section_id]);
        $students = $stmtStudents->fetchAll(PDO::FETCH_COLUMN);

        if ($students) {
            $notifSql = "INSERT INTO notifications 
                (user_id, sender_id, author, title, message, type, link, category, target_type, target_id, created_at, is_read, is_urgent) 
                VALUES (?, ?, ?, ?, ?, 'resource_uploaded', ?, 'academic', 'resource', ?, NOW(), 0, 0)";
            $notifStmt = $pdo->prepare($notifSql);

            $notifTitle = "[" . $subjectName . "] " . $title;
            $notifMsg = "A new " . strtoupper($type) . " resource has been uploaded to your section " . $subjectName . ".";
            $notifLink = "/NewFolder/student/frontend/views/resources.php";

            foreach ($students as $studentId) {
                $notifStmt->execute([
                    $studentId,
                    $faculty_id,
                    $facultyName,
                    $notifTitle,
                    $notifMsg,
                    $notifLink,
                    $resource_id
                ]);
            }
        }
    } catch (Exception $e) {
        // Log error but don't fail the upload
        error_log("Failed to send resource notifications: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Resource uploaded successfully',
        'resource_id' => $resource_id
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
