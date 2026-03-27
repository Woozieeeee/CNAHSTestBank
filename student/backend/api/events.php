<?php
// Events API for student schedule
// Supports: GET (list), POST (create), DELETE (remove), GET ?export=ics (download iCalendar)

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../../auth/auth_middleware.php';
// Allow both students (personal events) and staff (official events)
AuthMiddleware::requireRole(['student','faculty','admin','super_admin']);

$userId = AuthMiddleware::getCurrentUserId();
if (!$userId) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$storageDir = __DIR__ . '/../data/events';
if (!is_dir($storageDir)) {
    if (!@mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
        http_response_code(500);
        header('Content-Type: application/json');
        error_log('Events API: failed to create storage directory: ' . $storageDir);
        echo json_encode(['success' => false, 'message' => 'Storage directory not available']);
        exit;
    }
}
if (!is_writable($storageDir)) {
    http_response_code(500);
    header('Content-Type: application/json');
    error_log('Events API: storage directory not writable: ' . $storageDir);
    echo json_encode(['success' => false, 'message' => 'Storage directory is not writable']);
    exit;
}
$filePath = $storageDir . '/' . $userId . '.json';
$officialFile = $storageDir . '/official.json';

function load_events($filePath) {
    if (!file_exists($filePath)) { return []; }
    $json = file_get_contents($filePath);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function save_events($filePath, $events) {
    $dir = dirname($filePath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        throw new RuntimeException('Storage directory is not writable: ' . $dir);
    }
    $tmp = $filePath . '.tmp';
    $payload = json_encode(array_values($events), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $bytes = @file_put_contents($tmp, $payload);
    if ($bytes === false) {
        throw new RuntimeException('Failed to write temporary file: ' . $tmp);
    }
    if (!@rename($tmp, $filePath)) {
        // Attempt direct write fallback
        $bytes2 = @file_put_contents($filePath, $payload);
        @unlink($tmp);
        if ($bytes2 === false) {
            throw new RuntimeException('Failed to persist events file: ' . $filePath);
        }
    }
}

function sanitize_str($s) { return trim((string)$s); }

$method = $_SERVER['REQUEST_METHOD'];
// Define event type categories for RBAC
$personalTypes = ['study','other'];
$officialTypes = ['class','exam','lab','office_hours'];
$currentRole = strtolower((string) AuthMiddleware::getCurrentUserRole());
$isStudent = ($currentRole === 'student');
$isStaff = in_array($currentRole, ['faculty','admin','super_admin'], true);

// Export ICS
if ($method === 'GET' && isset($_GET['export']) && strtolower($_GET['export']) === 'ics') {
    // Export merged (official + personal) for the current user
    $merged = array_merge(
        load_events($officialFile),
        load_events($filePath)
    );
    $events = $merged;
    $lines = [];
    $lines[] = 'BEGIN:VCALENDAR';
    $lines[] = 'VERSION:2.0';
    $lines[] = 'PRODID:-//StudentSchedule//EN';
    $lines[] = 'CALSCALE:GREGORIAN';
    $nowUtc = gmdate('Ymd\THis\Z');

    foreach ($events as $e) {
        // Basic validation
        if (empty($e['start']) || empty($e['end']) || empty($e['title'])) { continue; }
        $dtStart = gmdate('Ymd\THis\Z', strtotime($e['start']));
        $dtEnd   = gmdate('Ymd\THis\Z', strtotime($e['end']));
        $uid = !empty($e['id']) ? $e['id'] : bin2hex(random_bytes(8));
        $summary = str_replace(["\n","\r"], ' ', $e['title']);
        $desc = isset($e['notes']) ? str_replace(["\n","\r"], ' ', $e['notes']) : '';
        $loc = isset($e['location']) ? str_replace(["\n","\r"], ' ', $e['location']) : '';

        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:' . $uid . '@studentschedule';
        $lines[] = 'DTSTAMP:' . $nowUtc;
        $lines[] = 'DTSTART:' . $dtStart;
        $lines[] = 'DTEND:' . $dtEnd;
        $lines[] = 'SUMMARY:' . $summary;
        if ($loc !== '') { $lines[] = 'LOCATION:' . $loc; }
        if ($desc !== '') { $lines[] = 'DESCRIPTION:' . $desc; }
        $lines[] = 'END:VEVENT';
    }

    $lines[] = 'END:VCALENDAR';
    $ics = implode("\r\n", $lines) . "\r\n";

    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="schedule.ics"');
    echo $ics;
    exit;
}

if ($method === 'GET') {
    header('Content-Type: application/json');
    // Merge official (shared) and personal (per user)
    $official = load_events($officialFile);
    foreach ($official as &$oe) { $oe['is_official'] = true; }
    unset($oe);
    $personal = load_events($filePath);
    foreach ($personal as &$pe) { $pe['is_official'] = false; }
    unset($pe);
    $events = array_merge($official, $personal);
    // Optional range filtering
    $start = isset($_GET['start']) ? $_GET['start'] : null;
    $end   = isset($_GET['end']) ? $_GET['end'] : null;
    if ($start && $end) {
        $startTs = strtotime($start);
        $endTs   = strtotime($end);
        $events = array_values(array_filter($events, function($e) use ($startTs, $endTs) {
            $s = strtotime($e['start'] ?? '');
            return $s !== false && $s >= $startTs && $s <= $endTs;
        }));
    }
    echo json_encode(['success' => true, 'events' => $events]);
    exit;
}

if ($method === 'POST') {
    header('Content-Type: application/json');
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    if (!is_array($data)) { $data = $_POST; }

    $title = sanitize_str($data['title'] ?? '');
    $type  = sanitize_str($data['type'] ?? 'other');
    $start = sanitize_str($data['start'] ?? '');
    $end   = sanitize_str($data['end'] ?? '');
    $location = sanitize_str($data['location'] ?? '');
    $notes    = sanitize_str($data['notes'] ?? '');

    if ($title === '' || $start === '' || $end === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    // RBAC: students may only create personal events; staff create official events
    if ($isStudent) {
        if (!in_array($type, $personalTypes, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Students can only create personal events']);
            exit;
        }
    } elseif ($isStaff) {
        if (!in_array($type, $officialTypes, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Staff must use an official event type']);
            exit;
        }
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized role']);
        exit;
    }

    $targetFile = $isStudent ? $filePath : $officialFile;
    $events = load_events($targetFile);
    $id = bin2hex(random_bytes(8));
    $new = [
        'id' => $id,
        'title' => $title,
        'type' => $type,
        'start' => $start,
        'end' => $end,
        'location' => $location,
        'notes' => $notes
    ];
    $events[] = $new;
    try {
        save_events($targetFile, $events);
    } catch (Throwable $e) {
        http_response_code(500);
        error_log('Events API save (POST) failed: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to save event']);
        exit;
    }

    echo json_encode(['success' => true, 'event' => $new]);
    exit;
}

// Update an existing event (partial update allowed)
if ($method === 'PUT' || $method === 'PATCH') {
    header('Content-Type: application/json');
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) { $data = []; }

    $id = sanitize_str($data['id'] ?? '');
    if ($id === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing id']);
        exit;
    }

    // Students may only update their own personal events; Staff only official events
    if ($isStudent) {
        $events = load_events($filePath);
        $updated = null;
        foreach ($events as &$e) {
            if (($e['id'] ?? '') === $id) {
                // Prevent changing to an official type
                if (array_key_exists('type', $data)) {
                    $newType = sanitize_str($data['type']);
                    if (!in_array($newType, $personalTypes, true)) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'message' => 'Students can only set personal event types']);
                        exit;
                    }
                    $e['type'] = $newType;
                }
                if (array_key_exists('title', $data))    { $e['title']    = sanitize_str($data['title']); }
                if (array_key_exists('start', $data))    { $e['start']    = sanitize_str($data['start']); }
                if (array_key_exists('end', $data))      { $e['end']      = sanitize_str($data['end']); }
                if (array_key_exists('location', $data)) { $e['location'] = sanitize_str($data['location']); }
                if (array_key_exists('notes', $data))    { $e['notes']    = sanitize_str($data['notes']); }
                $updated = $e;
                break;
            }
        }
        unset($e);
        if ($updated === null) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Not allowed to update this event']);
            exit;
        }
        try {
            save_events($filePath, $events);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('Events API save (PUT student) failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to update event']);
            exit;
        }
        echo json_encode(['success' => true, 'event' => $updated]);
        exit;
    } elseif ($isStaff) {
        $events = load_events($officialFile);
        $updated = null;
        foreach ($events as &$e) {
            if (($e['id'] ?? '') === $id) {
                if (array_key_exists('type', $data)) {
                    $newType = sanitize_str($data['type']);
                    if (!in_array($newType, $officialTypes, true)) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'message' => 'Official events must have an official type']);
                        exit;
                    }
                    $e['type'] = $newType;
                }
                if (array_key_exists('title', $data))    { $e['title']    = sanitize_str($data['title']); }
                if (array_key_exists('start', $data))    { $e['start']    = sanitize_str($data['start']); }
                if (array_key_exists('end', $data))      { $e['end']      = sanitize_str($data['end']); }
                if (array_key_exists('location', $data)) { $e['location'] = sanitize_str($data['location']); }
                if (array_key_exists('notes', $data))    { $e['notes']    = sanitize_str($data['notes']); }
                $updated = $e;
                break;
            }
        }
        unset($e);
        if ($updated === null) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Event not found']);
            exit;
        }
        try {
            save_events($officialFile, $events);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('Events API save (PUT staff) failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to update event']);
            exit;
        }
        echo json_encode(['success' => true, 'event' => $updated]);
        exit;
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized role']);
        exit;
    }
    exit;
}

if ($method === 'DELETE') {
    header('Content-Type: application/json');
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    $id = isset($_GET['id']) ? $_GET['id'] : ($payload['id'] ?? null);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing id']);
        exit;
    }
    if ($isStudent) {
        $events = load_events($filePath);
        $before = count($events);
        $events = array_values(array_filter($events, function($e) use ($id) { return ($e['id'] ?? '') !== $id; }));
        if ($before === count($events)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Not allowed to delete this event']);
            exit;
        }
        try {
            save_events($filePath, $events);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('Events API save (DELETE student) failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to delete event']);
            exit;
        }
        echo json_encode(['success' => true, 'removed' => ($before - count($events))]);
    } elseif ($isStaff) {
        $events = load_events($officialFile);
        $before = count($events);
        $events = array_values(array_filter($events, function($e) use ($id) { return ($e['id'] ?? '') !== $id; }));
        if ($before === count($events)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Event not found']);
            exit;
        }
        try {
            save_events($officialFile, $events);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('Events API save (DELETE staff) failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to delete event']);
            exit;
        }
        echo json_encode(['success' => true, 'removed' => ($before - count($events))]);
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized role']);
    }
    exit;
}

http_response_code(405);
header('Content-Type: application/json');
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
