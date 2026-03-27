<?php


// Require admin or super_admin auth from central auth folder
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);
// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'dashboard';

$dashboardStats = [
    'totalStudents' => 0,
    'activeFaculty' => 0,
    'activeExams' => 0,
    'violationsToday' => 0,
];

try {
    if (!class_exists('Database')) {
        require_once __DIR__ . '/../../../config/database.php';
    }
    $database = new Database();
    $pdo = $database->getConnection();

    // Total students
    $dashboardStats['totalStudents'] = (int)($pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn() ?: 0);

    // Active faculty
    $dashboardStats['activeFaculty'] = (int)($pdo->query("SELECT COUNT(*) FROM users WHERE role = 'faculty' AND status = 'active'")->fetchColumn() ?: 0);

    // Active exams (upcoming or currently running)
    $dashboardStats['activeExams'] = (int)($pdo->query("SELECT COUNT(*) FROM exams WHERE start_time >= NOW() OR (start_time <= NOW() AND end_time > NOW())")->fetchColumn() ?: 0);

    // Violations recorded today
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM violations WHERE DATE(detected_at) = :today");
    $stmt->execute(['today' => date('Y-m-d')]);
    $dashboardStats['violationsToday'] = (int)($stmt->fetchColumn() ?: 0);

} catch (Throwable $e) {
    error_log('Dashboard metrics failed to load: ' . $e->getMessage());
    // Keep the counts at 0 for safety
    $dashboardStats['totalStudents'] = 0;
    $dashboardStats['activeFaculty'] = 0;
    $dashboardStats['activeExams'] = 0;
    $dashboardStats['violationsToday'] = 0;
}

$formattedStats = [
    'totalStudents' => number_format($dashboardStats['totalStudents']),
    'activeFaculty' => number_format($dashboardStats['activeFaculty']),
    'activeExams' => number_format($dashboardStats['activeExams']),
    'violationsToday' => number_format($dashboardStats['violationsToday']),
];

$recentActivity = [];

if (!function_exists('dashboardTableExists')) {
    function dashboardTableExists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            return $stmt && $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('formatTimeAgo')) {
    function formatTimeAgo(?string $timestamp): string
    {
        if (!$timestamp) {
            return 'Just now';
        }

        try {
            $time = new DateTime($timestamp);
            $now  = new DateTime();

            if ($time > $now) {
                $time = $now;
            }

            $diff = $now->diff($time);

            if ($diff->y > 0) {
                return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
            }
            if ($diff->m > 0) {
                return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
            }
            if ($diff->d > 0) {
                return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
            }
            if ($diff->h > 0) {
                return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
            }
            if ($diff->i > 0) {
                return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
            }
            if ($diff->s > 5) {
                return $diff->s . ' seconds ago';
            }
        } catch (Throwable $e) {
            // Ignore parsing errors and fall through to default label.
        }

        return 'Just now';
    }
}

if (!function_exists('humanizeActivityAction')) {
    function humanizeActivityAction(?string $action): string
    {
        $action = trim((string)$action);
        if ($action === '') {
            return 'System Activity';
        }

        $action = str_replace(['_', '-'], ' ', strtolower($action));
        return ucwords($action);
    }
}

if (!function_exists('getActivityStyle')) {
    function getActivityStyle(?string $action): array
    {
        $style = [
            'class' => 'bg-primary-subtle text-primary',
            'icon'  => 'fas fa-info-circle'
        ];

        $action = strtolower((string)$action);

        if ($action === '') {
            return $style;
        }

        if (strpos($action, 'violation') !== false || strpos($action, 'warning') !== false || strpos($action, 'error') !== false) {
            return ['class' => 'bg-danger-subtle text-danger', 'icon' => 'fas fa-exclamation-triangle'];
        }

        if (strpos($action, 'create') !== false || strpos($action, 'add') !== false || strpos($action, 'register') !== false) {
            return ['class' => 'bg-success-subtle text-success', 'icon' => 'fas fa-user-plus'];
        }

        if (strpos($action, 'update') !== false || strpos($action, 'edit') !== false || strpos($action, 'change') !== false) {
            return ['class' => 'bg-warning-subtle text-warning', 'icon' => 'fas fa-edit'];
        }

        if (strpos($action, 'login') !== false || strpos($action, 'access') !== false) {
            return ['class' => 'bg-info-subtle text-info', 'icon' => 'fas fa-sign-in-alt'];
        }

        if (strpos($action, 'complete') !== false || strpos($action, 'finish') !== false || strpos($action, 'submit') !== false) {
            return ['class' => 'bg-success-subtle text-success', 'icon' => 'fas fa-check-circle'];
        }

        return $style;
    }
}

try {
    $stmt = $pdo->prepare('
        SELECT
            al.action,
            al.description,
            al.created_at,
            u.full_name
        FROM audit_logs al
        INNER JOIN users u ON u.id = al.user_id
        ORDER BY al.created_at DESC
        LIMIT 5
    ');
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $style = getActivityStyle($row['action'] ?? '');
        $recentActivity[] = [
            'title'      => humanizeActivityAction($row['action'] ?? ''),
            'description'=> $row['description'] ?? '',
            'user'       => $row['full_name'] ?? 'System',
            'timeAgo'    => formatTimeAgo($row['created_at'] ?? null),
            'timestamp'  => $row['created_at'] ?? null,
            'styleClass' => $style['class'],
            'iconClass'  => $style['icon'],
        ];
    }
} catch (Throwable $e) {
    error_log('Dashboard recent activity failed to load: ' . $e->getMessage());
}

if (!function_exists('dashboardFormatDuration')) {
    function dashboardFormatDuration($minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $minutes = (int)$minutes;
        if ($minutes <= 0) {
            return '—';
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($mins > 0) {
            $parts[] = $mins . 'm';
        }

        return $parts ? implode(' ', $parts) : ($hours > 0 ? $hours . 'h' : $minutes . 'm');
    }
}

$upcomingExams = [];

if ($pdo instanceof PDO) {
    $tz = new DateTimeZone('Asia/Manila');
    $now = new DateTime('now', $tz);
    $windowPast = (clone $now)->modify('-1 day');

    // Inspect exams table columns to adapt to schema differences
    $examColumns = [];
    try {
        $colsStmt = $pdo->query('SHOW COLUMNS FROM exams');
        if ($colsStmt) {
            foreach ($colsStmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                $examColumns[strtolower($col['Field'])] = $col['Field'];
            }
        }
    } catch (Throwable $e) {
        $examColumns = [];
    }

    $orderColumn = 'e.id';
    if (isset($examColumns['start_time'])) {
        $orderColumn = 'e.`' . $examColumns['start_time'] . '`';
    } elseif (isset($examColumns['exam_date'])) {
        $orderColumn = 'e.`' . $examColumns['exam_date'] . '`';
    } elseif (isset($examColumns['available_from'])) {
        $orderColumn = 'e.`' . $examColumns['available_from'] . '`';
    } elseif (isset($examColumns['created_at'])) {
        $orderColumn = 'e.`' . $examColumns['created_at'] . '`';
    }

    try {
        $stmt = $pdo->query("SELECT e.*, u.full_name AS creator_name FROM exams e LEFT JOIN users u ON u.id = e.created_by ORDER BY {$orderColumn} ASC LIMIT 25");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        error_log('Dashboard upcoming exams query failed: ' . $e->getMessage());
        $rows = [];
    }

    $studentCountStmt = null;
    if (dashboardTableExists($pdo, 'exam_attempts')) {
        try {
            $studentCountStmt = $pdo->prepare('SELECT COUNT(DISTINCT student_id) FROM exam_attempts WHERE exam_id = :exam_id');
        } catch (Throwable $e) {
            $studentCountStmt = null;
        }
    } elseif (dashboardTableExists($pdo, 'exam_sessions')) {
        try {
            $sessionColsStmt = $pdo->query('SHOW COLUMNS FROM exam_sessions');
            $sessionCols = $sessionColsStmt ? array_map('strtolower', $sessionColsStmt->fetchAll(PDO::FETCH_COLUMN)) : [];
            $participantColumn = null;
            if (in_array('student_id', $sessionCols, true)) {
                $participantColumn = 'student_id';
            } elseif (in_array('user_id', $sessionCols, true)) {
                $participantColumn = 'user_id';
            }
            if ($participantColumn) {
                $studentCountStmt = $pdo->prepare("SELECT COUNT(DISTINCT {$participantColumn}) FROM exam_sessions WHERE exam_id = :exam_id");
            }
        } catch (Throwable $e) {
            $studentCountStmt = null;
        }
    }

    foreach ($rows as $row) {
        $startRaw = $row['start_time'] ?? $row['available_from'] ?? $row['exam_date'] ?? null;
        $endRaw = $row['end_time'] ?? $row['available_until'] ?? null;

        $startDt = null;
        $endDt = null;

        if ($startRaw) {
            try {
                $startDt = new DateTime($startRaw, $tz);
            } catch (Throwable $e) {
                $startDt = null;
            }
        }
        if (!$startDt && !empty($row['exam_date'])) {
            try {
                $startDt = new DateTime($row['exam_date'] . ' 00:00:00', $tz);
            } catch (Throwable $e) {
                $startDt = null;
            }
        }

        if ($endRaw) {
            try {
                $endDt = new DateTime($endRaw, $tz);
            } catch (Throwable $e) {
                $endDt = null;
            }
        }

        if ($startDt) {
            if ($startDt < $windowPast && (!$endDt || $endDt < $now)) {
                continue;
            }
        } elseif ($endDt && $endDt >= $now) {
            // allow
        } else {
            // Cannot reasonably determine schedule
            continue;
        }

        $statusLabel = 'Upcoming';
        $statusClass = 'bg-warning text-dark';
        if ($startDt && $endDt && $now >= $endDt) {
            $statusLabel = 'Completed';
            $statusClass = 'bg-success';
        } elseif ($startDt && $now >= $startDt && (!$endDt || $now <= $endDt)) {
            $statusLabel = 'In Progress';
            $statusClass = 'bg-info';
        } elseif ($startDt && $startDt > $now) {
            $diffMinutes = (int)floor(($startDt->getTimestamp() - $now->getTimestamp()) / 60);
            if ($diffMinutes <= 60) {
                $statusLabel = 'Starting Soon';
                $statusClass = 'bg-primary';
            }
        }

        $dateLabel = $startDt ? $startDt->format('M d, Y') : (!empty($row['exam_date']) ? date('M d, Y', strtotime($row['exam_date'])) : '—');
        $timeLabel = $startDt ? $startDt->format('g:i A') : '—';

        $durationMinutes = $row['duration_minutes'] ?? $row['duration'] ?? null;
        if ((!$durationMinutes || (int)$durationMinutes <= 0) && $startDt && $endDt) {
            $durationMinutes = (int)max(0, round(($endDt->getTimestamp() - $startDt->getTimestamp()) / 60));
        }
        $durationLabel = dashboardFormatDuration($durationMinutes);

        $studentCount = null;
        if ($studentCountStmt) {
            $examId = $row['id'] ?? $row['exam_id'] ?? null;
            if ($examId !== null) {
                try {
                    $studentCountStmt->execute([':exam_id' => $examId]);
                    $studentCount = (int)$studentCountStmt->fetchColumn();
                } catch (Throwable $e) {
                    $studentCount = null;
                }
            }
        }

        $metaParts = [];
        if (!empty($row['course'])) {
            $metaParts[] = $row['course'];
        } elseif (!empty($row['course_name'])) {
            $metaParts[] = $row['course_name'];
        } elseif (!empty($row['subject'])) {
            $metaParts[] = $row['subject'];
        }
        if (!empty($row['creator_name'])) {
            $metaParts[] = 'By ' . $row['creator_name'];
        }
        $metaText = implode(' • ', $metaParts);

        $upcomingExams[] = [
            'title' => $row['title'] ?? $row['exam_name'] ?? $row['name'] ?? 'Untitled Exam',
            'meta' => $metaText,
            'date' => $dateLabel,
            'time' => $timeLabel,
            'duration' => $durationLabel,
            'students' => $studentCount,
            'statusLabel' => $statusLabel,
            'statusClass' => $statusClass,
        ];

        if (count($upcomingExams) >= 5) {
            break;
        }
    }
}

if (!function_exists('dashboardFormatBytes')) {
    function dashboardFormatBytes(float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $bytes = max($bytes, 0);
        $pow = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        $pow = min($pow, count($units) - 1);
        $value = $bytes / (1024 ** $pow);
        return sprintf('%0.1f %s', $value, $units[$pow]);
    }
}

if (!function_exists('dashboardClampPercent')) {
    function dashboardClampPercent(?float $value): int
    {
        if ($value === null || !is_finite($value)) {
            return 0;
        }
        return (int)max(0, min(100, round($value)));
    }
}

if (!function_exists('dashboardProgressClass')) {
    function dashboardProgressClass(int $percent, string $type = 'default'): string
    {
        if ($percent >= 85) {
            return 'bg-danger';
        }
        if ($percent >= 65) {
            return $type === 'info' ? 'bg-primary' : 'bg-warning';
        }
        if ($percent >= 40) {
            return $type === 'info' ? 'bg-info' : 'bg-success';
        }
        return $type === 'info' ? 'bg-secondary' : 'bg-success';
    }
}

$systemStatus = [
    'server_load' => [
        'label' => 'Server Load',
        'valueText' => 'N/A',
        'percent' => 0,
        'barClass' => 'bg-secondary',
        'subText' => ''
    ],
    'active_users' => [
        'label' => 'Active Users',
        'valueText' => 'N/A',
        'percent' => 0,
        'barClass' => 'bg-secondary',
        'subText' => ''
    ],
    'storage' => [
        'label' => 'Storage Usage',
        'valueText' => 'N/A',
        'percent' => 0,
        'barClass' => 'bg-secondary',
        'subText' => ''
    ]
];

// Database counts for status summary
$counts = [
    'users' => 0,
    'sections' => 0,
    'subjects' => 0,
    'active_exams' => 0,
    'violations_today' => 0,
    'pending_approvals' => 0,
];
if ($pdo instanceof PDO) {
    try { $counts['users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(); } catch (Throwable $e) {}
    try { $counts['sections'] = (int)$pdo->query("SELECT COUNT(*) FROM sections")->fetchColumn(); } catch (Throwable $e) {}
    try { $counts['subjects'] = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn(); } catch (Throwable $e) {}
    try { $counts['active_exams'] = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'active' AND start_time <= NOW() AND end_time > NOW()")->fetchColumn(); } catch (Throwable $e) {}
    try { $counts['violations_today'] = (int)$pdo->query("SELECT COUNT(*) FROM violations WHERE DATE(detected_at) = CURDATE()")->fetchColumn(); } catch (Throwable $e) {}
    try { $counts['pending_approvals'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn(); } catch (Throwable $e) {}
}

// Server load (1-minute average relative to CPU count if available)
$serverLoadPercent = null;
if (function_exists('sys_getloadavg')) {
    try {
        $load = sys_getloadavg();
        if (is_array($load) && isset($load[0])) {
            $cpuCount = (int)getenv('NUMBER_OF_PROCESSORS');
            if ($cpuCount <= 0 && function_exists('shell_exec')) {
                $nproc = @shell_exec('nproc 2>/dev/null');
                if ($nproc !== null) {
                    $cpuCount = (int)trim($nproc);
                }
            }
            if ($cpuCount <= 0) {
                $cpuCount = 1;
            }
            $serverLoadPercent = ($load[0] / max(1, $cpuCount)) * 100;
        }
    } catch (Throwable $e) {
        $serverLoadPercent = null;
    }
}

if ($serverLoadPercent !== null) {
    $percent = dashboardClampPercent($serverLoadPercent);
    $systemStatus['server_load']['percent'] = $percent;
    $systemStatus['server_load']['barClass'] = dashboardProgressClass($percent);
    $systemStatus['server_load']['valueText'] = $percent . '%';
    $systemStatus['server_load']['subText'] = '1 min load average';
}

// Active users using active_sessions if available, fallback to users table
    $activeUsersCount = null;
    $activeUsersScope = '';
    if ($pdo instanceof PDO) {
        try {
            if (dashboardTableExists($pdo, 'active_sessions')) {
                $columnsRaw = $pdo->query('SHOW COLUMNS FROM active_sessions');
                $colNames = $columnsRaw ? array_map('strtolower', $columnsRaw->fetchAll(PDO::FETCH_COLUMN)) : [];
                $sql = 'SELECT COUNT(*) FROM active_sessions';
                $useWindow = false;
                if (in_array('last_activity', $colNames, true)) {
                    $sql .= " WHERE last_activity >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
                    $useWindow = true;
                }
                $activeUsersCount = (int)$pdo->query($sql)->fetchColumn();
                $activeUsersScope = $useWindow ? 'Active in last 30 minutes' : 'Active sessions';
            } elseif (dashboardTableExists($pdo, 'users')) {
                // If no active_sessions table, fallback to showing TOTAL active users (same as sidebar)
                // This aligns the "Active Users" card with the "USERS" count in the sidebar
                // which counts all users with status='active' (or not 'deleted'/'pending')
                $activeUsersCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
                $activeUsersScope = 'Total active accounts';
            }
        } catch (Throwable $e) {
            $activeUsersCount = null;
        }
    }

$totalUsersBaseline = null;
if ($pdo instanceof PDO) {
    try {
        $totalUsersBaseline = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
    } catch (Throwable $e) {
        $totalUsersBaseline = null;
    }
}

if ($activeUsersCount !== null) {
    $percentBase = $totalUsersBaseline && $totalUsersBaseline > 0 ? ($activeUsersCount / $totalUsersBaseline) * 100 : $activeUsersCount;
    $percent = dashboardClampPercent($percentBase);
    $systemStatus['active_users']['percent'] = $percent;
    $systemStatus['active_users']['barClass'] = dashboardProgressClass($percent, 'info');
    $systemStatus['active_users']['valueText'] = number_format($activeUsersCount);
    $systemStatus['active_users']['subText'] = $activeUsersScope ?: 'Tracked users';
}

// Storage usage based on project root disk space
try {
    $projectRoot = dirname(__DIR__, 3);
    $diskTotal = @disk_total_space($projectRoot);
    $diskFree = @disk_free_space($projectRoot);
    if ($diskTotal && $diskTotal > 0) {
        $usedPercent = (($diskTotal - $diskFree) / $diskTotal) * 100;
        $percent = dashboardClampPercent($usedPercent);
        $systemStatus['storage']['percent'] = $percent;
        $systemStatus['storage']['barClass'] = dashboardProgressClass($percent);
        $systemStatus['storage']['valueText'] = $percent . '%';
        $systemStatus['storage']['subText'] = sprintf('Used %s of %s', dashboardFormatBytes($diskTotal - $diskFree), dashboardFormatBytes($diskTotal));
    }
} catch (Throwable $e) {
    // Ignore, keep defaults
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Exam Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <!-- Reuse hero section styles from student/faculty -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/notifications.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    
    <script>
        const CSRF_TOKEN = '<?php echo generate_csrf_token(); ?>';
    </script>
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
</head>

<body class="admin-dashboard" data-user-id="<?= $_SESSION['user_id'] ?? '' ?>">
    <!-- Navbar - moved outside main content to match super_admin structure -->
    <?php include $basePath . '/navbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        <!-- Hero Section (Gray gradient for Admin) -->
    <div class="violation-hero dashboard-hero" style="margin: -1.5rem -1.5rem 2rem -1.5rem; border-radius: 0;">
        <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-tachometer-alt"></i>
                </div>
                <div class="hero-text">
                    <h1>Dashboard</h1>
                    <p class="lead">Welcome back! Here's what's happening in your portal.</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-outline-light" onclick="refreshDashboardMetrics()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                    <button class="btn btn-light" onclick="window.location.href='/NewFolder/admin/frontend/views/user_management';">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            
            <!-- Stats Cards -->
            <div class="row g-4 mb-4">
                <!-- Students Card -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card h-100 dashboard-stat-card" style="border: 1px solid #059669;">
                        <div class="card-body d-flex flex-column p-4">
                            <!-- Header Block -->
                            <div class="p-3 rounded-3 mb-3" style="background-color: #059669; color: white;">
                                <h5 class="fw-bold mb-1">Students</h5>
                                <span class="badge rounded-pill" style="background-color: rgba(255,255,255,0.2); font-weight: 500;">USER MANAGEMENT</span>
                            </div>
                            
                            <!-- Number -->
                            <div class="mt-2 mb-4">
                                <h1 class="display-4 fw-bold stat-count mb-0"><?= $formattedStats['totalStudents']; ?></h1>
                            </div>
                            
                            <!-- Button -->
                            <div class="mt-auto">
                                <a href="/NewFolder/admin/frontend/views/user_management?tab=student" class="btn btn-dashboard-student w-100 d-flex align-items-center justify-content-center">
                                    Manage Students <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Faculty Card -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card h-100 dashboard-stat-card" style="border: 1px solid #4f46e5;">
                        <div class="card-body d-flex flex-column p-4">
                            <!-- Header Block -->
                            <div class="p-3 rounded-3 mb-3" style="background-color: #4f46e5; color: white;">
                                <h5 class="fw-bold mb-1">Faculty</h5>
                                <span class="badge rounded-pill" style="background-color: rgba(255,255,255,0.2); font-weight: 500;">USER MANAGEMENT</span>
                            </div>
                            
                            <!-- Number -->
                            <div class="mt-2 mb-4">
                                <h1 class="display-4 fw-bold stat-count mb-0"><?= $formattedStats['activeFaculty']; ?></h1>
                            </div>
                            
                            <!-- Button -->
                            <div class="mt-auto">
                                <a href="/NewFolder/admin/frontend/views/user_management?tab=faculty" class="btn btn-dashboard-faculty w-100 d-flex align-items-center justify-content-center">
                                    Manage Faculty <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Exams Card -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card h-100 dashboard-stat-card" style="border: 1px solid #f97316;">
                        <div class="card-body d-flex flex-column p-4">
                            <!-- Header Block -->
                            <div class="p-3 rounded-3 mb-3" style="background-color: #f97316; color: white;">
                                <h5 class="fw-bold mb-1">Exams</h5>
                                <span class="badge rounded-pill" style="background-color: rgba(255,255,255,0.2); font-weight: 500;">EXAM MANAGEMENT</span>
                            </div>
                            
                            <!-- Number -->
                            <div class="mt-2 mb-4">
                                <h1 class="display-4 fw-bold stat-count mb-0"><?= $formattedStats['activeExams']; ?></h1>
                            </div>
                            
                            <!-- Button -->
                            <div class="mt-auto">
                                <a href="/NewFolder/admin/frontend/views/exam_management" class="btn btn-dashboard-exams w-100 d-flex align-items-center justify-content-center">
                                    View Exams <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Violations Card -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card h-100 dashboard-stat-card" style="border: 1px solid #dc2626;">
                        <div class="card-body d-flex flex-column p-4">
                            <!-- Header Block -->
                            <div class="p-3 rounded-3 mb-3" style="background-color: #dc2626; color: white;">
                                <h5 class="fw-bold mb-1">Violations</h5>
                                <span class="badge rounded-pill" style="background-color: rgba(255,255,255,0.2); font-weight: 500;">SECURITY</span>
                            </div>
                            
                            <!-- Number -->
                            <div class="mt-2 mb-4">
                                <h1 class="display-4 fw-bold stat-count mb-0"><?= $formattedStats['violationsToday']; ?></h1>
                            </div>
                            
                            <!-- Button -->
                            <div class="mt-auto">
                                <a href="/NewFolder/admin/frontend/views/violation_reports" class="btn btn-dashboard-violations w-100 d-flex align-items-center justify-content-center">
                                    Review Cases <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="row">
                <!-- System Status -->
                <div class="col-md-12">
                    <div class="card border-theme">
                        <div class="card-header">
                            <h5 class="card-title mb-0">System Status</h5>
                        </div>
                        <div class="card-body">
                            <!-- Summary chips -->
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="d-flex align-items-center p-2 border rounded-3 border-theme">
                                        <i class="fas fa-users me-2 text-secondary"></i>
                                        <div>
                                            <div class="fw-bold"><?= number_format($counts['users']); ?></div>
                                            <div class="text-muted small">Users</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center p-2 border rounded-3 border-theme">
                                        <i class="fas fa-layer-group me-2 text-secondary"></i>
                                        <div>
                                            <div class="fw-bold"><?= number_format($counts['sections']); ?></div>
                                            <div class="text-muted small">Sections</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center p-2 border rounded-3 border-theme">
                                        <i class="fas fa-book me-2 text-secondary"></i>
                                        <div>
                                            <div class="fw-bold"><?= number_format($counts['subjects']); ?></div>
                                            <div class="text-muted small">Subjects</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center p-2 border rounded-3 border-theme">
                                        <i class="fas fa-file-alt me-2 text-secondary"></i>
                                        <div>
                                            <div class="fw-bold"><?= number_format($counts['active_exams']); ?></div>
                                            <div class="text-muted small">Active Exams</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center p-2 border rounded-3 border-theme">
                                        <i class="fas fa-bell me-2 text-secondary"></i>
                                        <div>
                                            <div class="fw-bold"><?= number_format($counts['violations_today']); ?></div>
                                            <div class="text-muted small">Violations Today</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center p-2 border rounded-3 border-theme">
                                        <i class="fas fa-user-check me-2 text-secondary"></i>
                                        <div>
                                            <div class="fw-bold"><?= number_format($counts['pending_approvals']); ?></div>
                                            <div class="text-muted small">Pending Approvals</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php foreach ($systemStatus as $status): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><?= htmlspecialchars($status['label']); ?></span>
                                        <span><?= htmlspecialchars($status['valueText']); ?></span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar <?= htmlspecialchars($status['barClass']); ?>" role="progressbar" style="width: <?= $status['percent']; ?>%" aria-valuenow="<?= $status['percent']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <?php if (!empty($status['subText'])): ?>
                                        <small class="text-muted d-block mt-1"><?= htmlspecialchars($status['subText']); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if (array_reduce($systemStatus, fn($carry, $item) => $carry && $item['valueText'] === 'N/A', true)): ?>
                                <div class="text-muted small">Unable to determine system metrics on this environment.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <!-- Notification JS is now included in footer.php -->
    <script src="/NewFolder/admin/frontend/js/dashboard.js"></script>
    <script src="/NewFolder/admin/frontend/js/sidebar-common.js"></script>
    <script>
        // Dashboard metrics refresh functionality
        function refreshDashboardMetrics() {
            const refreshBtn = document.querySelector('button[onclick="refreshDashboardMetrics()"]');
            if (refreshBtn) {
                const icon = refreshBtn.querySelector('i');
                // Show loading state
                icon.classList.add('fa-spin');
                refreshBtn.disabled = true;
                refreshBtn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Refreshing...';
            }
            
            // Reload the page to get fresh data
            setTimeout(() => {
                location.reload();
            }, 500);
        }
        
        // Auto-refresh removed to prevent session timeout bypass
        // If auto-refresh is needed, it should be done via AJAX to dashboard_stats.php
        // which is now excluded from updating last_user_activity in auth_middleware.php
        
        // Show last refresh time
        function showLastRefreshTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString();
            console.log('[Dashboard] Last refreshed at: ' + timeString);
        }
        
        // Call on page load
        showLastRefreshTime();
    </script>
</body>

</html>

<style>
.avatar {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
}

.list-group-item {
    border-left: none;
    border-right: none;
    padding: 1rem;
}

.list-group-item:first-child {
    border-top: none;
}

.progress {
    height: 8px;
    border-radius: 4px;
}

.progress-bar {
    border-radius: 4px;
}

.btn-outline-faculty {
    color: #667eea;
    border-color: #667eea;
}

.btn-outline-faculty:hover {
    color: #fff;
    background-color: #667eea;
    border-color: #667eea;
}
</style>
