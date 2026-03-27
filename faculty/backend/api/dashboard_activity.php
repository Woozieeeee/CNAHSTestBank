<?php
header('Content-Type: application/json');
@date_default_timezone_set('Asia/Manila');

// Ensure no previous output
if (ob_get_length()) ob_clean();

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('admin_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

try {
    AuthMiddleware::requireRole('faculty');
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$facultyId = $_SESSION['user_id'] ?? null;
if (!$facultyId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Missing faculty identity']);
    exit;
}

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
$limit = max(1, min($limit, 50));
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $limit;

// Fetch more items per source to ensure we have enough after merging
// If we want page 2 (items 13-24), we need at least 24 items from each source to be safe
$perSourceLimit = ($offset + $limit) * 2; 

try {
    $db = new Database();
    $pdo = $db->getConnection();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
    exit;
}

function tableExists(PDO $pdo, string $table): bool {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function getColumns(PDO $pdo, string $table): array {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $lower = strtolower($row['Field'] ?? '');
            if ($lower !== '') {
                $cols[$lower] = $row['Field'];
            }
        }
        return $cols;
    } catch (Throwable $__) {
        return [];
    }
}

function pickColumn(array $cols, array $candidates): ?string {
    foreach ($candidates as $candidate) {
        $lower = strtolower($candidate);
        if (isset($cols[$lower])) {
            return $cols[$lower];
        }
    }
    return null;
}

function formatTimestamp(?string $value): string {
    if ($value) {
        $ts = strtotime($value);
        if ($ts !== false) {
            return date('c', $ts);
        }
    }
    return date('c');
}

function composeName(?string $first, ?string $last, ?string $fallback = null): string {
    $name = trim(($first ?? '') . ' ' . ($last ?? ''));
    if ($name !== '') {
        return $name;
    }
    if ($fallback && trim($fallback) !== '') {
        return trim($fallback);
    }
    return 'Student';
}

function pushActivity(array &$activities, array $activity): void {
    if (empty($activity['timestamp'])) {
        $activity['timestamp'] = date('c');
    }
    $activities[] = $activity;
}

try {
    $activities = [];
    $totalItems = 0;

    // Helper for robust binding
    $bindAndExecute = function($pdo, $sql, $params) {
        try {
            $stmt = $pdo->prepare($sql);
            foreach ($params as $key => $val) {
                $type = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($key, $val, $type);
            }
            $stmt->execute();
            return $stmt;
        } catch (Throwable $e) {
            file_put_contents(__DIR__ . '/debug_activity_error.log', 
                "SQL Error: " . $e->getMessage() . "\n" .
                "SQL: " . $sql . "\n" .
                "Params: " . print_r($params, true) . "\n" .
                "--------------------------------\n", 
                FILE_APPEND
            );
            return false;
        }
    };

    // Helper for counting
    $countAndAdd = function($pdo, $table, $join, $where, $binds) use (&$totalItems) {
        try {
            // Clean binds for count (remove limit)
            $countBinds = [];
            foreach ($binds as $k => $v) {
                if ($k !== ':lim') $countBinds[$k] = $v;
            }
            
            $sql = "SELECT COUNT(*) FROM $table $join WHERE $where";
            $stmt = $pdo->prepare($sql);
            foreach ($countBinds as $key => $val) {
                $type = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($key, $val, $type);
            }
            $stmt->execute();
            $totalItems += (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
             // Silently fail count
        }
    };

    // 1. Resource uploads
    if (tableExists($pdo, 'faculty_resources')) {
        $resourceCols = getColumns($pdo, 'faculty_resources');
        $resourceTitleCol = pickColumn($resourceCols, ['title', 'name']);
        $resourceTypeCol = pickColumn($resourceCols, ['type', 'resource_type']);
        $resourceCreatedCol = pickColumn($resourceCols, ['created_at', 'uploaded_at']);
        $resourceUpdatedCol = pickColumn($resourceCols, ['updated_at']);
        $resourceSectionCol = pickColumn($resourceCols, ['section_id']);

        $resourceSelect = ['r.id AS resource_id'];
        if ($resourceTitleCol) { $resourceSelect[] = "r.`{$resourceTitleCol}` AS resource_title"; }
        if ($resourceTypeCol) { $resourceSelect[] = "r.`{$resourceTypeCol}` AS resource_type"; }
        if ($resourceCreatedCol) { $resourceSelect[] = "r.`{$resourceCreatedCol}` AS created_at"; }
        if ($resourceUpdatedCol) { $resourceSelect[] = "r.`{$resourceUpdatedCol}` AS updated_at"; }
        if ($resourceSectionCol) { $resourceSelect[] = "r.`{$resourceSectionCol}` AS section_id"; }

        $resourceSectionJoin = '';
        if ($resourceSectionCol && tableExists($pdo, 'sections')) {
            $sectionCols = getColumns($pdo, 'sections');
            $sectionNameCol = pickColumn($sectionCols, ['name']);
            $sectionCodeCol = pickColumn($sectionCols, ['code', 'section_code']);
            if ($sectionNameCol) { $resourceSelect[] = "s.`{$sectionNameCol}` AS section_name"; }
            if ($sectionCodeCol) { $resourceSelect[] = "s.`{$sectionCodeCol}` AS section_code"; }
            $resourceSectionJoin = "LEFT JOIN sections s ON s.id = r.`{$resourceSectionCol}`";
        }

        $resourceOrder = $resourceCreatedCol ? "r.`{$resourceCreatedCol}` DESC" : ($resourceUpdatedCol ? "r.`{$resourceUpdatedCol}` DESC" : 'r.id DESC');

        $whereClause = "r.faculty_id = :fid";
        if (pickColumn($resourceCols, ['is_active'])) {
            $whereClause .= " AND r.is_active = 1";
        }
        if (pickColumn($resourceCols, ['visibility'])) {
            $whereClause .= " AND r.visibility = 'published'";
        }

        $sql = "SELECT " . implode(', ', $resourceSelect) . "
                FROM faculty_resources r
                {$resourceSectionJoin}
                WHERE {$whereClause}
                ORDER BY {$resourceOrder}
                LIMIT :lim";

        $binds = [':fid' => $facultyId, ':lim' => $perSourceLimit];
        $countAndAdd($pdo, 'faculty_resources r', $resourceSectionJoin, $whereClause, $binds);
        $stmt = $bindAndExecute($pdo, $sql, $binds);
        
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $resourceTitle = trim($row['resource_title'] ?? '') ?: 'New resource';
                $resourceType = strtoupper($row['resource_type'] ?? 'FILE');
                $sectionLabel = trim(($row['section_name'] ?? '') ?: ($row['section_code'] ?? ''));
                $description = $resourceType . ' · ' . $resourceTitle;
                if ($sectionLabel !== '') {
                    $description .= ' · ' . $sectionLabel;
                }

                $ts = $row['created_at'] ?? $row['updated_at'] ?? null;
                $isRecent = $ts && (time() - strtotime($ts) < 86400); // 24 hours
                pushActivity($activities, [
                    'id' => 'resource-' . ($row['resource_id'] ?? uniqid()),
                    'type' => 'resource',
                    'icon' => 'fa-upload',
                    'title' => 'Resource uploaded',
                    'description' => $description,
                    'badge' => $isRecent ? 'New' : null,
                    'timestamp' => formatTimestamp($ts),
                    'meta' => [
                        'resource_id' => $row['resource_id'] ?? null,
                        'section_id' => $row['section_id'] ?? null,
                        'resource_type' => $row['resource_type'] ?? null
                    ]
                ]);
            }
        }
    }

    $hasUsersTable = tableExists($pdo, 'users');
    
    // 2. Exams (created / updated)
    if (tableExists($pdo, 'exams')) {
        $examCols = getColumns($pdo, 'exams');
        $titleCol = pickColumn($examCols, ['title', 'name']);
        $createdCol = pickColumn($examCols, ['created_at']);
        $updatedCol = pickColumn($examCols, ['updated_at']);
        $startCol = pickColumn($examCols, ['start_time', 'available_from']);

        $select = ["e.id AS exam_id"];
        if ($titleCol) { $select[] = "e.`{$titleCol}` AS exam_title"; }
        if ($createdCol) { $select[] = "e.`{$createdCol}` AS created_at"; }
        if ($updatedCol) { $select[] = "e.`{$updatedCol}` AS updated_at"; }
        if ($startCol) { $select[] = "e.`{$startCol}` AS start_at"; }

        $orderParts = [];
        if ($updatedCol) { $orderParts[] = "e.`{$updatedCol}` DESC"; }
        if ($createdCol) { $orderParts[] = "e.`{$createdCol}` DESC"; }
        if ($startCol) { $orderParts[] = "e.`{$startCol}` DESC"; }
        $orderParts[] = "e.id DESC";

        $binds = [':lim' => $perSourceLimit];
        if (isset($examCols['faculty_id']) && isset($examCols['created_by_id'])) {
             $whereClause = "(e.faculty_id = :fid1 OR e.created_by_id = :fid2)";
             $binds[':fid1'] = $facultyId;
             $binds[':fid2'] = $facultyId;
        } elseif (isset($examCols['faculty_id'])) {
             $whereClause = "(e.faculty_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by_id'])) {
             $whereClause = "(e.created_by_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by'])) {
             $whereClause = "(e.created_by = :fid)";
             $binds[':fid'] = $facultyId;
        } else {
             $whereClause = "1=0";
        }

        $sql = "SELECT " . implode(', ', $select) . " FROM exams e
                WHERE {$whereClause}
                ORDER BY " . implode(', ', $orderParts) . "
                LIMIT :lim";
        
        $countAndAdd($pdo, 'exams e', '', $whereClause, $binds);
        $stmt = $bindAndExecute($pdo, $sql, $binds);
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $examTitle = trim($row['exam_title'] ?? '') ?: ('Exam #' . ($row['exam_id'] ?? ''));
                $createdAt = $row['created_at'] ?? null;
                $updatedAt = $row['updated_at'] ?? null;
                $startAt = $row['start_at'] ?? null;
                $isUpdated = $updatedAt && $createdAt && $updatedAt !== $createdAt;
                $ts = $isUpdated ? $updatedAt : ($createdAt ?: $startAt);
                $isRecent = $ts && (time() - strtotime($ts) < 86400); // 24 hours
                pushActivity($activities, [
                    'id' => 'exam-' . ($row['exam_id'] ?? uniqid()),
                    'type' => 'exam',
                    'icon' => 'fa-file-alt',
                    'badge' => $isRecent ? ($isUpdated ? 'Updated' : 'New') : null,
                    'title' => $isUpdated ? 'Exam updated' : 'Exam published',
                    'description' => $examTitle,
                    'timestamp' => formatTimestamp($ts),
                    'meta' => ['exam_id' => $row['exam_id'] ?? null]
                ]);
            }
        }
    }

    // 3. New participants
    if (tableExists($pdo, 'exam_participants') && tableExists($pdo, 'exams')) {
        $participantCols = getColumns($pdo, 'exam_participants');
        $participantCreatedCol = pickColumn($participantCols, ['created_at', 'invited_at']);
        $participantStatusCol = pickColumn($participantCols, ['status']);

        $select = [
            "ep.id AS participant_id",
            "ep.exam_id AS exam_id"
        ];
        if ($participantCreatedCol) { $select[] = "ep.`{$participantCreatedCol}` AS created_at"; }
        if ($participantStatusCol) { $select[] = "ep.`{$participantStatusCol}` AS participant_status"; }
        
        // Use previous exam title col logic or fetch again
        $examCols = getColumns($pdo, 'exams');
        $titleCol = pickColumn($examCols, ['title', 'name']);
        if ($titleCol) {
            $select[] = "e.`{$titleCol}` AS exam_title";
        } else {
            $select[] = "e.id AS exam_title";
        }

        if ($hasUsersTable) {
            $select[] = "u.first_name AS student_first_name";
            $select[] = "u.last_name AS student_last_name";
            $userJoin = "LEFT JOIN users u ON u.id = ep.student_id";
        } else {
            $userJoin = '';
            $select[] = "NULL AS student_first_name";
            $select[] = "NULL AS student_last_name";
        }

        // Where clause logic
        $binds = [':lim' => $perSourceLimit];
        if (isset($examCols['faculty_id']) && isset($examCols['created_by_id'])) {
             $whereClause = "(e.faculty_id = :fid1 OR e.created_by_id = :fid2)";
             $binds[':fid1'] = $facultyId;
             $binds[':fid2'] = $facultyId;
        } elseif (isset($examCols['faculty_id'])) {
             $whereClause = "(e.faculty_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by_id'])) {
             $whereClause = "(e.created_by_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by'])) {
             $whereClause = "(e.created_by = :fid)";
             $binds[':fid'] = $facultyId;
        } else {
             $whereClause = "1=0";
        }

        $sql = "SELECT " . implode(', ', $select) . "
                FROM exam_participants ep
                INNER JOIN exams e ON e.id = ep.exam_id
                {$userJoin}
                WHERE {$whereClause}
                ORDER BY " . ($participantCreatedCol ? "ep.`{$participantCreatedCol}` DESC" : "ep.id DESC") . "
                LIMIT :lim";
        
        $countAndAdd($pdo, 'exam_participants ep', "INNER JOIN exams e ON e.id = ep.exam_id {$userJoin}", $whereClause, $binds);
        $stmt = $bindAndExecute($pdo, $sql, $binds);
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $studentName = composeName($row['student_first_name'] ?? null, $row['student_last_name'] ?? null);
                $examTitle = trim($row['exam_title'] ?? '') ?: ('Exam #' . ($row['exam_id'] ?? ''));
                pushActivity($activities, [
                    'id' => 'participant-' . ($row['participant_id'] ?? uniqid()),
                    'type' => 'student',
                    'icon' => 'fa-user-plus',
                    'title' => 'Participant added',
                    'description' => $studentName . ' joined ' . $examTitle,
                    'timestamp' => formatTimestamp($row['created_at'] ?? null),
                    'meta' => [
                        'exam_id' => $row['exam_id'] ?? null,
                        'status' => $row['participant_status'] ?? null
                    ]
                ]);
            }
        }
    }

    // 4. Violations / integrity events
    if (tableExists($pdo, 'exam_events') && tableExists($pdo, 'exams')) {
        $eventsCols = getColumns($pdo, 'exam_events');
        $statusCol = pickColumn($eventsCols, ['status']);
        $typeCol = pickColumn($eventsCols, ['type']);
        $createdCol = pickColumn($eventsCols, ['created_at']);

        $select = [
            "ee.id AS event_id",
            "ee.exam_id AS exam_id"
        ];
        if ($typeCol) { $select[] = "ee.`{$typeCol}` AS event_type"; }
        if ($statusCol) { $select[] = "ee.`{$statusCol}` AS event_status"; }
        if ($createdCol) { $select[] = "ee.`{$createdCol}` AS created_at"; }
        
        $examCols = getColumns($pdo, 'exams');
        $titleCol = pickColumn($examCols, ['title', 'name']);
        if ($titleCol) {
            $select[] = "e.`{$titleCol}` AS exam_title";
        } else {
            $select[] = "e.id AS exam_title";
        }

        if ($hasUsersTable) {
            $select[] = "u.first_name AS student_first_name";
            $select[] = "u.last_name AS student_last_name";
            $userJoin = "LEFT JOIN users u ON u.id = ee.user_id";
        } else {
            $userJoin = '';
            $select[] = "NULL AS student_first_name";
            $select[] = "NULL AS student_last_name";
        }

        $binds = [':lim' => $perSourceLimit];
        if (isset($examCols['faculty_id']) && isset($examCols['created_by_id'])) {
             $whereClause = "(e.faculty_id = :fid1 OR e.created_by_id = :fid2)";
             $binds[':fid1'] = $facultyId;
             $binds[':fid2'] = $facultyId;
        } elseif (isset($examCols['faculty_id'])) {
             $whereClause = "(e.faculty_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by_id'])) {
             $whereClause = "(e.created_by_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by'])) {
             $whereClause = "(e.created_by = :fid)";
             $binds[':fid'] = $facultyId;
        } else {
             $whereClause = "1=0";
        }

        $sql = "SELECT " . implode(', ', $select) . "
                FROM exam_events ee
                INNER JOIN exams e ON e.id = ee.exam_id
                {$userJoin}
                WHERE {$whereClause}
                ORDER BY " . ($createdCol ? "ee.`{$createdCol}` DESC" : "ee.id DESC") . "
                LIMIT :lim";
        
        $countAndAdd($pdo, 'exam_events ee', "INNER JOIN exams e ON e.id = ee.exam_id {$userJoin}", $whereClause, $binds);
        $stmt = $bindAndExecute($pdo, $sql, $binds);
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $studentName = composeName($row['student_first_name'] ?? null, $row['student_last_name'] ?? null);
                $examTitle = trim($row['exam_title'] ?? '') ?: ('Exam #' . ($row['exam_id'] ?? ''));
                $status = strtolower($row['event_status'] ?? 'pending');
                $typeLabel = str_replace('_', ' ', $row['event_type'] ?? 'Violation');
                $title = match ($status) {
                    'resolved', 'dismissed', 'verified' => ucfirst($status) . ' violation',
                    default => 'Violation detected'
                };
                pushActivity($activities, [
                    'id' => 'event-' . ($row['event_id'] ?? uniqid()),
                    'type' => 'violation',
                    'icon' => 'fa-exclamation-triangle',
                    'title' => $title,
                    'description' => trim($typeLabel) . ' · ' . $studentName . ' · ' . $examTitle,
                    'timestamp' => formatTimestamp($row['created_at'] ?? null),
                    'meta' => [
                        'exam_id' => $row['exam_id'] ?? null,
                        'status' => $row['event_status'] ?? null
                    ]
                ]);
            }
        }
    }

    // 5. Exam submissions (Try student_exams first, fallback to exam_participants)
    $submissionsFound = false;
    if (tableExists($pdo, 'student_exams') && tableExists($pdo, 'exams')) {
        $select = [
            "se.id AS session_state_id",
            "se.exam_id AS exam_id",
            "se.submitted_at AS submitted_at",
            "se.updated_at AS updated_at",
            "se.status AS state_status",
            "se.student_id AS student_id"
        ];
        
        $examCols = getColumns($pdo, 'exams');
        $titleCol = pickColumn($examCols, ['title', 'name']);
        if ($titleCol) {
            $select[] = "e.`{$titleCol}` AS exam_title";
        } else {
            $select[] = "e.id AS exam_title";
        }

        if ($hasUsersTable) {
            $select[] = "u.first_name AS student_first_name";
            $select[] = "u.last_name AS student_last_name";
            $userJoin = "LEFT JOIN users u ON u.id = se.student_id";
        } else {
            $userJoin = '';
            $select[] = "NULL AS student_first_name";
            $select[] = "NULL AS student_last_name";
        }

        $binds = [':lim' => $perSourceLimit];
        if (isset($examCols['faculty_id']) && isset($examCols['created_by_id'])) {
             $whereClause = "(e.faculty_id = :fid1 OR e.created_by_id = :fid2)";
             $binds[':fid1'] = $facultyId;
             $binds[':fid2'] = $facultyId;
        } elseif (isset($examCols['faculty_id'])) {
             $whereClause = "(e.faculty_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by_id'])) {
             $whereClause = "(e.created_by_id = :fid)";
             $binds[':fid'] = $facultyId;
        } elseif (isset($examCols['created_by'])) {
             $whereClause = "(e.created_by = :fid)";
             $binds[':fid'] = $facultyId;
        } else {
             $whereClause = "1=0";
        }

        $sql = "SELECT " . implode(', ', $select) . "
                FROM student_exams se
                INNER JOIN exams e ON e.id = se.exam_id
                {$userJoin}
                WHERE {$whereClause}
                AND se.status = 'submitted'
                ORDER BY se.submitted_at DESC
                LIMIT :lim";
        
        $countAndAdd($pdo, 'student_exams se', "INNER JOIN exams e ON e.id = se.exam_id {$userJoin}", "$whereClause AND se.status = 'submitted'", $binds);
        $stmt = $bindAndExecute($pdo, $sql, $binds);
        if ($stmt) {
            $submissionsFound = true;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $studentName = composeName($row['student_first_name'] ?? null, $row['student_last_name'] ?? null);
                $examTitle = trim($row['exam_title'] ?? '') ?: ('Exam #' . ($row['exam_id'] ?? ''));
                
                $ts = $row['submitted_at'] ?? $row['updated_at'] ?? null;
                pushActivity($activities, [
                    'id' => 'submission-' . ($row['session_state_id'] ?? uniqid()),
                    'type' => 'student',
                    'icon' => 'fa-check-circle',
                    'title' => 'Exam submitted',
                    'description' => $studentName . ' submitted ' . $examTitle,
                    'timestamp' => formatTimestamp($ts),
                    'meta' => [
                        'exam_id' => $row['exam_id'] ?? null,
                        'student_id' => $row['student_id'] ?? null
                    ]
                ]);
            }
        }
    }
    
    // Fallback: Check exam_participants for completion
    if (!$submissionsFound && tableExists($pdo, 'exam_participants') && tableExists($pdo, 'exams')) {
        $participantCols = getColumns($pdo, 'exam_participants');
        $completedCol = pickColumn($participantCols, ['completed_at', 'finished_at']);
        
        if ($completedCol) {
             $select = [
                "ep.id AS participant_id",
                "ep.exam_id AS exam_id",
                "ep.{$completedCol} AS completed_at"
            ];
            
            $examCols = getColumns($pdo, 'exams');
            $titleCol = pickColumn($examCols, ['title', 'name']);
            if ($titleCol) { $select[] = "e.`{$titleCol}` AS exam_title"; }

            if ($hasUsersTable) {
                $select[] = "u.first_name AS student_first_name";
                $select[] = "u.last_name AS student_last_name";
                $userJoin = "LEFT JOIN users u ON u.id = ep.student_id";
            } else {
                $userJoin = '';
                $select[] = "NULL AS student_first_name";
                $select[] = "NULL AS student_last_name";
            }
            
            $binds = [':lim' => $perSourceLimit];
            if (isset($examCols['faculty_id']) && isset($examCols['created_by_id'])) {
                 $whereClause = "(e.faculty_id = :fid1 OR e.created_by_id = :fid2)";
                 $binds[':fid1'] = $facultyId;
                 $binds[':fid2'] = $facultyId;
            } elseif (isset($examCols['faculty_id'])) {
                 $whereClause = "(e.faculty_id = :fid)";
                 $binds[':fid'] = $facultyId;
            } elseif (isset($examCols['created_by_id'])) {
                 $whereClause = "(e.created_by_id = :fid)";
                 $binds[':fid'] = $facultyId;
            } elseif (isset($examCols['created_by'])) {
                 $whereClause = "(e.created_by = :fid)";
                 $binds[':fid'] = $facultyId;
            } else {
                 $whereClause = "1=0";
            }

            $sql = "SELECT " . implode(', ', $select) . "
                    FROM exam_participants ep
                    INNER JOIN exams e ON e.id = ep.exam_id
                    {$userJoin}
                    WHERE {$whereClause}
                    AND ep.{$completedCol} IS NOT NULL
                    ORDER BY ep.{$completedCol} DESC
                    LIMIT :lim";
            
            $countAndAdd($pdo, 'exam_participants ep', "INNER JOIN exams e ON e.id = ep.exam_id $userJoin", "$whereClause AND ep.{$completedCol} IS NOT NULL", $binds);
            $stmt = $bindAndExecute($pdo, $sql, $binds);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $studentName = composeName($row['student_first_name'] ?? null, $row['student_last_name'] ?? null);
                    $examTitle = trim($row['exam_title'] ?? '') ?: ('Exam #' . ($row['exam_id'] ?? ''));
                    
                    pushActivity($activities, [
                        'id' => 'submission-ep-' . ($row['participant_id'] ?? uniqid()),
                        'type' => 'student',
                        'icon' => 'fa-check-circle',
                        'title' => 'Exam submitted',
                        'description' => $studentName . ' completed ' . $examTitle,
                        'timestamp' => formatTimestamp($row['completed_at']),
                        'meta' => [
                            'exam_id' => $row['exam_id'] ?? null
                        ]
                    ]);
                }
            }
        }
    }

    usort($activities, function ($a, $b) {
        $tsA = strtotime($a['timestamp'] ?? '') ?: 0;
        $tsB = strtotime($b['timestamp'] ?? '') ?: 0;
        return $tsB <=> $tsA;
    });

    $activities = array_slice($activities, $offset, $limit);

    $responsePayload = [
        'success' => true,
        'activities' => $activities,
        'count' => count($activities),
        'total' => $totalItems,
        'page' => $page,
        'limit' => $limit,
        'generated_at' => date('c')
    ];

    // Debug logging (removed for production)
    // file_put_contents(__DIR__ . '/debug_pagination.log', json_encode($responsePayload) . "\n", FILE_APPEND);

    echo json_encode($responsePayload);

} catch (Throwable $e) {
    // Catch-all to prevent HTML error output
    // Log actual error for admin
    $logMsg = date('c') . " Error in dashboard_activity.php: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    @file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/backend/api/debug_activity_error.log', $logMsg, FILE_APPEND);
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load activities',
        'debug_error' => $e->getMessage() // Optional: remove in production
    ]);
}
