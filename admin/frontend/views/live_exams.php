<?php

date_default_timezone_set('Asia/Manila');

// Define project base path
define('BASE_PATH', dirname(__DIR__, 3));

// Require authentication middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
// Allow both admin and super_admin
if (empty($_SESSION['user']['authenticated']) || !in_array($_SESSION['user']['role'], ['admin', 'super_admin'])) {
    header('Location: /NewFolder/errors/404.php'); exit();
}

require_once __DIR__ . '/../../../shared/lib/Database.php';
$db = SharedDatabase::getInstance();
$pdo = $db->getConnection();

$webRoot     = '/NewFolder';
$currentPage = 'live_exams';

// Stats
$activeExams = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'active'")->fetchColumn();
$studentsTaking = (int)$pdo->query("SELECT COUNT(DISTINCT student_id) FROM exam_sessions WHERE status = 'in_progress'")->fetchColumn();
$draftExams = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'draft'")->fetchColumn();
$scheduledCount = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'scheduled'")->fetchColumn();
$archivedCount = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'archived'")->fetchColumn();

// Additional stats
// $newThisWeek: integer representing the count of active exams that have started within the last 7 days
$newThisWeek = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'active' AND start_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$upcomingToday = (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status = 'scheduled' AND DATE(start_time) = CURDATE()")->fetchColumn();

// Tab data
$availableExams = $pdo->query("SELECT id, title, department, start_time, status FROM exams WHERE status IN ('active') ORDER BY start_time DESC")->fetchAll(PDO::FETCH_ASSOC);
$liveExamSessions = $pdo->query(
    "SELECT es.id,
             es.exam_id,
             es.student_id,
             es.started_at,
             ex.title,
             ex.department,
             ex.duration,
             ex.total_questions,
             es.online_count,
             (SELECT COUNT(*) FROM exam_sessions WHERE exam_id = es.exam_id AND status='in_progress') AS total_students,
             es.time_remaining,
             es.time_percent
      FROM exam_sessions es
      JOIN exams ex ON es.exam_id = ex.id
     WHERE es.status = 'in_progress'"
)->fetchAll(PDO::FETCH_ASSOC);
$scheduledExams = $pdo->query("SELECT id, title, department, start_time, duration, enrolled FROM exams WHERE status='scheduled' ORDER BY start_time DESC")->fetchAll(PDO::FETCH_ASSOC);
$draftExamList = $pdo->query(
    "SELECT id,
            title,
            department,
            last_updated,
            question_count,
            total_questions,
            created_by,
            ROUND(CASE WHEN total_questions > 0 THEN (question_count/total_questions)*100 ELSE 0 END) AS completion
     FROM exams
    WHERE status = 'draft'
    ORDER BY last_updated DESC"
)->fetchAll(PDO::FETCH_ASSOC);
$archivedExamList = $pdo->query("SELECT id, title, department, start_time FROM exams WHERE status='archived' ORDER BY start_time DESC")->fetchAll(PDO::FETCH_ASSOC);
$departments = array('nursing', 'pharmacy', 'medical');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Management - Admin Dashboard</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.css" rel="stylesheet">
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <script src="/NewFolder/admin/frontend/js/tab-controls.js"></script>
    <script>
    // Update all countdown timers
    function updateAllCountdowns() {
        const countdownElements = document.querySelectorAll('.countdown-text[data-endtime]');
        
        countdownElements.forEach(element => {
            const endTime = new Date(element.getAttribute('data-endtime'));
            const now = new Date();
            const diffMs = endTime - now;
            
            if (diffMs <= 0) {
                element.innerHTML = '<i class="fas fa-flag-checkered me-1"></i> Exam Ended';
                return;
            }
            
            // Calculate time remaining
            const hours = Math.floor(diffMs / (1000 * 60 * 60));
            const minutes = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diffMs % (1000 * 60)) / 1000);
            
            // Update the countdown display
            const countdownSpan = element.querySelector('.live-countdown');
            if (countdownSpan) {
                if (hours > 0) {
                    countdownSpan.textContent = `${hours}h ${minutes}m`;
                } else if (minutes > 0) {
                    countdownSpan.textContent = `${minutes}m ${seconds}s`;
                } else {
                    countdownSpan.textContent = `${seconds}s`;
                }
            }
        });
    }
    
    // Update countdowns every second
    setInterval(updateAllCountdowns, 1000);
    
    // Initial update
    document.addEventListener('DOMContentLoaded', updateAllCountdowns);
    </script>
    <style>
        :root {
            --primary-color: #00573f;
            --primary-hover: #004030;
            --primary-light: #e6f2ef;
            --primary-dark: #003d2c;
        }

        .exam-card {
            transition: transform 0.2s ease-in-out;
            height: 100%;
        }
        .exam-card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
        }
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .text-primary {
            color: var(--primary-color) !important;
        }
        .bg-primary {
            background-color: var(--primary-color) !important;
        }
        .bg-primary.bg-opacity-10 {
            background-color: var(--primary-light) !important;
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary-color);
        }
        .nav-pills .nav-link {
            color: var(--primary-color);
        }
        .progress {
            height: 8px;
        }
        .exam-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .status-active {
            background-color: #28a745;
        }
        .status-draft {
            background-color: #ffc107;
        }
        .status-scheduled {
            background-color: #17a2b8;
        }
        .status-archived {
            background-color: #6c757d;
        }
        
        /* Calendar Styles */
        .fc-event {
            cursor: pointer;
            padding: 2px 4px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        .fc-event.active {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .fc-event.scheduled {
            background-color: #17a2b8;
            border-color: #17a2b8;
        }
        .fc-event.draft {
            background-color: #ffc107;
            border-color: #ffc107;
        }
        .fc-event.archived {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        /* Schedule View Styles */
        .schedule-timeline {
            position: relative;
            padding: 20px 0;
        }
        .schedule-timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e9ecef;
        }
        .schedule-item {
            position: relative;
            margin-bottom: 30px;
        }
        .schedule-item::before {
            content: '';
            position: absolute;
            left: 50%;
            top: 50%;
            width: 12px;
            height: 12px;
            margin-left: -6px;
            margin-top: -6px;
            border-radius: 50%;
            background-color: var(--primary-color);
            z-index: 1;
        }
        .schedule-content {
            position: relative;
            width: calc(50% - 30px);
            padding: 15px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .schedule-item:nth-child(odd) .schedule-content {
            margin-right: auto;
        }
        .schedule-item:nth-child(even) .schedule-content {
            margin-left: auto;
        }
        .schedule-time {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: calc(50% - 30px);
            text-align: center;
            font-weight: 600;
            font-size: 2rem;
            color: var(--primary-dark);
            padding: 1rem;
        }
        .schedule-item:nth-child(odd) .schedule-time {
            right: 0;
            text-align: left;
        }
        .schedule-item:nth-child(even) .schedule-time {
            left: 0;
            text-align: right;
        }
        .time-badge {
            background-color: var(--primary-color);
            color: #fff;
            padding: 0.5rem 1.5rem;
            border-radius: 999px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            font-size: 2rem;
            transition: transform .3s ease;
            line-height: 1.3;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .date-text, .countdown-text {
            margin-top: 0.5rem;
            text-align: center;
            font-weight: 500;
        }
        .date-text { 
            color: #6c757d;
            font-size: 1rem;
        }
        .countdown-text {
            font-size: 1.1rem;
            color: var(--primary-color);
        }
        .schedule-time:hover .time-badge {
            animation: pulse 1s infinite alternate;
        }
        @keyframes pulse {
            from { transform: scale(1); }
            to { transform: scale(1.05); }
        }

        /* Fix for Bootstrap tab-pane visibility */
        .tab-pane {
            display: none;
        }
        .tab-pane.active,
        .tab-pane.show {
            display: block;
        }
        .user-tab-content { display: none; width: 100%; }
        .user-tab-content.active { display: block; }
    </style>
</head>

<body class="admin-dashboard">
    <!-- Navbar -->
    <?php include BASE_PATH . '/admin/frontend/components/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include BASE_PATH . '/admin/frontend/components/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="content-header d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center py-2 mb-3 border-bottom">
            <h1 class="h3 mb-0">Live Exams</h1>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importExamModal">
                    <i class="fas fa-file-import me-1"></i> Import
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSubjectModal">
                    <i class="fas fa-plus me-1"></i> Create Subject
                </button>
            </div>
        </div>
        <div class="content-body">
                <!-- Quick Stats -->
                <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card bg-body-tertiary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Active Exams</h6>
                                    <h3 class="mb-0"><?= $activeExams ?></h3>
                                </div>
                                <div class="stat-icon bg-primary bg-opacity-10">
                                    <i class="fas fa-file-alt text-primary"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-arrow-up text-success me-1"></i> <?= $newThisWeek ?> new this week
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card bg-body-tertiary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Students Taking Exams</h6>
                                    <h3 class="mb-0"><?= $studentsTaking ?></h3>
                                </div>
                                <div class="stat-icon bg-success bg-opacity-10">
                                    <i class="fas fa-users text-success"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-arrow-up text-success me-1"></i> <?= $studentsTaking ?> active now
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card bg-body-tertiary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Draft Exams</h6>
                                    <h3 class="mb-0"><?= $draftExams ?></h3>
                                </div>
                                <div class="stat-icon bg-warning bg-opacity-10">
                                    <i class="fas fa-edit text-warning"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-clock text-warning me-1"></i> <?= $draftExams ?> need review
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card bg-body-tertiary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Scheduled Exams</h6>
                                    <h3 class="mb-0"><?= $scheduledCount ?></h3>
                                </div>
                                <div class="stat-icon bg-info bg-opacity-10">
                                    <i class="fas fa-calendar text-info"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">
                                <i class="fas fa-clock text-info me-1"></i> <?= $upcomingToday ?> upcoming today
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Exam Management Tabs -->
            <div class="card">
                <div class="card-body">
                    <div class="tab-container-wrapper">
                        <div class="tab-container" role="tablist">
                            <div class="tab active" data-tab="available" tabindex="0" role="tab" aria-selected="true" aria-controls="tab-available">Available Exams</div>
                            <div class="tab" data-tab="live" tabindex="0" role="tab" aria-selected="false" aria-controls="tab-live">Live Exams</div>
                            <div class="tab" data-tab="scheduled" tabindex="0" role="tab" aria-selected="false" aria-controls="tab-scheduled">Scheduled</div>
                            <div class="tab" data-tab="draft" tabindex="0" role="tab" aria-selected="false" aria-controls="tab-draft">Drafts</div>
                            <div class="tab" data-tab="archived" tabindex="0" role="tab" aria-selected="false" aria-controls="tab-archived">Archived</div>
                        </div>
                    </div>

                    <div class="content-body">
                        <div id="tab-available" class="user-tab-content active" data-tab-content="available" style="display: block;" role="tabpanel" aria-labelledby="tab-available">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex gap-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-transparent">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" class="form-control" placeholder="Search exams...">
                                    </div>
                                    <select class="form-select" style="width: auto;">
                                        <option value="">All Departments</option>
                                        <option value="nursing">Nursing</option>
                                        <option value="pharmacy">Pharmacy</option>
                                        <option value="medical">Medical</option>
                                    </select>
                                </div>
                                <div class="d-flex gap-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-transparent">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" class="form-control" placeholder="Search exams...">
                                    </div>
                                    <select class="form-select" style="width: auto;">
                                        <option value="">All Departments</option>
                                        <option value="nursing">Nursing</option>
                                        <option value="pharmacy">Pharmacy</option>
                                        <option value="medical">Medical</option>
                                    </select>
                                </div>
                            </div>

                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0" id="currentDate">June 2024</h5>
                                    <div>
                                        <button class="btn btn-outline-primary btn-sm" id="prevBtn" title="Previous">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm mx-2" id="todayBtn">Today</button>
                                        <button class="btn btn-outline-primary btn-sm" id="nextBtn" title="Next">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                    </div>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-primary btn-sm" id="monthBtn">Month</button>
                                        <button class="btn btn-outline-secondary btn-sm" id="weekBtn">Week</button>
                                        <button class="btn btn-outline-secondary btn-sm" id="dayBtn">Day</button>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div id="calendar"></div>
                                </div>
                            </div>

                            <!-- Available Exams Table -->
                            <div class="mt-4">
                                <h4>Available Exams</h4>
                                <div class="d-flex justify-content-between mb-3">
                                    <div>
                                        <button class="btn btn-outline-danger me-2" id="bulkDeleteBtn">Bulk Delete</button>
                                        <button class="btn btn-outline-primary" id="exportBtn">Export</button>
                                    </div>
                                    <div>
                                        <button class="btn btn-outline-secondary" id="filterBtn">Advanced Filters</button>
                                    </div>
                                </div>
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th><input type="checkbox" id="selectAll"></th>
                                            <th>Title</th>
                                            <th>Department</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($availableExams as $ex){ ?>
                                        <tr>
                                            <td><input type="checkbox" class="exam-checkbox" data-id="<?= $ex['id'] ?>"></td>
                                            <td><?= htmlspecialchars($ex['title']) ?></td>
                                            <td><?= htmlspecialchars($ex['department']) ?></td>
                                            <td><?= date('M d, Y', strtotime($ex['start_time'])) ?></td>
                                            <td><span class="badge bg-<?= strtolower($ex['status']) ?>"><?= ucfirst($ex['status']) ?></span></td>
                                            <td>
                                                <button class="btn btn-sm btn-primary view-exam" data-id="<?= $ex['id'] ?>">View</button>
                                                <button class="btn btn-sm btn-warning edit-exam" data-id="<?= $ex['id'] ?>">Edit</button>
                                                <button class="btn btn-sm btn-danger delete-exam" data-id="<?= $ex['id'] ?>">Delete</button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Exam Details Drawer/Modal Placeholder -->
                            <div id="examDetailsDrawer" class="offcanvas offcanvas-end" tabindex="-1" aria-labelledby="examDetailsDrawerLabel">
                                <div class="offcanvas-header">
                                    <h5 class="offcanvas-title" id="examDetailsDrawerLabel">Exam Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                                </div>
                                <div class="offcanvas-body">
                                    <p>Exam details will be displayed here.</p>
                                </div>
                            </div>
                        </div>

                        <div id="tab-live" class="user-tab-content" data-tab-content="live" style="display: none;" role="tabpanel" aria-labelledby="tab-live">
                            <div id="calendar" class="mb-4"></div>
                            <!-- Live Exam Monitor Cards -->
                            <div class="row g-4 mb-4">
                                <?php foreach($liveExamSessions as $s): ?>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="card-title mb-0"><?= htmlspecialchars($s['title']) ?></h5>
                                                <span class="badge bg-success">Live</span>
                                            </div>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">Progress</span>
                                                    <span><?= $s['online_count'] ?>/<?= $s['total_students'] ?> students</span>
                                                </div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= round($s['online_count']/$s['total_students']*100) ?>%;" aria-valuenow="<?= round($s['online_count']/$s['total_students']*100) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">Time Remaining</span>
                                                    <span><?= $s['time_remaining'] ?></span>
                                                </div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $s['time_percent'] ?>%;" aria-valuenow="<?= $s['time_percent'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Department</span><span><?= htmlspecialchars($s['department']) ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Questions</span><span><?= $s['total_questions'] ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Average Time/Question</span><span><?= round($s['duration']/max($s['total_questions'],1),1) ?> min</span>
                                                </li>
                                            </ul>
                                            <div class="d-flex gap-2 mt-3">
                                                <button class="btn btn-success flex-grow-1 monitor-btn" data-id="<?= $s['exam_id'] ?>"><i class="fas fa-eye me-1"></i> Monitor</button>
                                                <button class="btn btn-outline-secondary notification-btn" data-id="<?= $s['exam_id'] ?>"><i class="fas fa-bell"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="schedule-timeline">
                                <?php foreach($liveExamSessions as $s){ ?>
                                <div class="schedule-item">
                                    <div class="schedule-content">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h5 class="card-title mb-0"><?= htmlspecialchars($s['title']) ?></h5>
                                            <span class="badge bg-success">Live</span>
                                        </div>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span class="text-muted">Progress</span>
                                                <span><?= $s['online_count'] ?>/<?= $s['total_students'] ?></span>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-success" style="width: <?= round($s['online_count']/$s['total_students']*100) ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span class="text-muted">Time Remaining</span>
                                                <span><?= $s['time_remaining'] ?></span>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-primary" style="width: <?= $s['time_percent'] ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="list-group list-group-flush">
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Department</span>
                                                <span><?= htmlspecialchars($s['department']) ?></span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Questions</span>
                                                <span><?= $s['total_questions'] ?></span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Average Time/Question</span>
                                                <span><?= round($s['duration']/max($s['total_questions'],1),1) ?> min</span>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-2 mt-3">
                                            <button class="btn btn-primary flex-grow-1">
                                                <i class="fas fa-eye me-1"></i> Monitor
                                            </button>
                                            <button class="btn btn-outline-primary" title="Notifications">
                                                <i class="fas fa-bell"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="schedule-time">
                                        <div class="time-badge">
                                            <i class="far fa-clock me-2"></i><?= date('h:i A', strtotime($s['started_at'])) ?>
                                        </div>
                                        <div class="date-text"><?= date('M d, Y', strtotime($s['started_at'])) ?></div>
                                        <div class="countdown-text" data-endtime="<?= date('Y-m-d H:i:s', strtotime($s['started_at'] . ' + ' . $s['duration'] . ' minutes')) ?>">
                                            <i class="fas fa-hourglass-half me-1"></i> Ends in: <span class="live-countdown"><?= $s['time_remaining'] ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                            </div>

                            <!-- Live Feed Section -->
                            <div class="mt-4">
                                <h4>Live Feed</h4>
                                <div class="card">
                                    <div class="card-body">
                                        <ul class="list-group">
                                            <li class="list-group-item">Student John Doe started the exam.</li>
                                            <li class="list-group-item">Student Jane Smith submitted the exam.</li>
                                            <li class="list-group-item">Flagged behavior detected: Student Alice Johnson.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Student List Modal Placeholder -->
                            <div id="studentListModal" class="modal fade" tabindex="-1" aria-labelledby="studentListModalLabel" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="studentListModalLabel">Student List</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Student list will be displayed here.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="tab-scheduled" class="user-tab-content" data-tab-content="scheduled" style="display: none;" role="tabpanel" aria-labelledby="tab-scheduled">
                            <div class="schedule-timeline">
                                <?php foreach($scheduledExams as $ex){ ?>
                                <div class="schedule-item">
                                    <div class="schedule-content">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h5 class="card-title mb-0"><?= htmlspecialchars($ex['title']) ?></h5>
                                            <span class="badge bg-info">Scheduled</span>
                                        </div>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span class="text-muted">Starts In</span>
                                                <span><?= date('M d, Y h:i A', strtotime($ex['start_time'])) ?></span>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-info" style="width: 85%"></div>
                                            </div>
                                        </div>
                                        <div class="list-group list-group-flush">
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Date</span>
                                                <span><?= date('M d, Y', strtotime($ex['start_time'])) ?></span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Duration</span>
                                                <span><?= $ex['duration'] ?> min</span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Enrolled</span>
                                                <span><?= $ex['enrolled'] ?> students</span>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-2 mt-3">
                                            <button class="btn btn-primary flex-grow-1">
                                                <i class="fas fa-edit me-1"></i> Edit Schedule
                                            </button>
                                            <button class="btn btn-outline-danger" title="Cancel Exam">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="schedule-time"><?= date('h:i A', strtotime($ex['start_time'])) ?></div>
                                </div>
                                <?php } ?>
                            </div>

                            <!-- Upcoming Exams Table -->
                            <div class="mt-4">
                                <h4>Upcoming Exams</h4>
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Department</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Enrolled</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($scheduledExams as $ex){ ?>
                                        <tr>
                                            <td><?= htmlspecialchars($ex['title']) ?></td>
                                            <td><?= htmlspecialchars($ex['department']) ?></td>
                                            <td><?= date('M d, Y', strtotime($ex['start_time'])) ?></td>
                                            <td><?= $ex['duration'] ?> min</td>
                                            <td><?= $ex['enrolled'] ?> students</td>
                                            <td>
                                                <button class="btn btn-sm btn-primary reschedule-exam" data-id="<?= $ex['id'] ?>">Reschedule</button>
                                                <button class="btn btn-sm btn-danger cancel-exam" data-id="<?= $ex['id'] ?>">Cancel</button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Reschedule Modal Placeholder -->
                            <div id="rescheduleModal" class="modal fade" tabindex="-1" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="rescheduleModalLabel">Reschedule Exam</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Reschedule options will be displayed here.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="tab-draft" class="user-tab-content" data-tab-content="draft" style="display: none;" role="tabpanel" aria-labelledby="tab-draft">
                            <div class="row">
                                <?php foreach($draftExamList as $ex){ ?>
                                <div class="col-md-4 mb-4">
                                    <div class="card exam-card">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h5 class="card-title mb-0"><?= htmlspecialchars($ex['title']) ?></h5>
                                            <span class="badge bg-warning">Draft</span>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">Completion</span>
                                                    <span><?= $ex['completion'] ?>%</span>
                                                </div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-warning" style="width: <?= $ex['completion'] ?>%"></div>
                                                </div>
                                            </div>
                                            <div class="list-group list-group-flush">
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Last Updated</span>
                                                    <span><?= date('M d, Y h:i A', strtotime($ex['last_updated'])) ?></span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Questions</span>
                                                    <span><?= $ex['question_count'] ?>/<?= $ex['total_questions'] ?></span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Created By</span>
                                                    <span><?= htmlspecialchars($ex['created_by']) ?></span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Department</span>
                                                    <span><?= htmlspecialchars($ex['department']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-footer">
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-primary flex-grow-1">
                                                    <i class="fas fa-edit me-1"></i> Continue Editing
                                                </button>
                                                <button class="btn btn-outline-success" title="Mark as Complete">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                            </div>

                            <!-- Drafts Table -->
                            <div class="mt-4">
                                <h4>Draft Exams</h4>
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Department</th>
                                            <th>Completion</th>
                                            <th>Last Updated</th>
                                            <th>Created By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($draftExamList as $ex){ ?>
                                        <tr>
                                            <td><?= htmlspecialchars($ex['title']) ?></td>
                                            <td><?= htmlspecialchars($ex['department']) ?></td>
                                            <td><?= $ex['completion'] ?>%</td>
                                            <td><?= date('M d, Y h:i A', strtotime($ex['last_updated'])) ?></td>
                                            <td><?= htmlspecialchars($ex['created_by']) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-primary continue-editing" data-id="<?= $ex['id'] ?>">Continue Editing</button>
                                                <button class="btn btn-sm btn-success convert-to-scheduled" data-id="<?= $ex['id'] ?>">Convert to Scheduled</button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Convert to Scheduled Modal Placeholder -->
                            <div id="convertToScheduledModal" class="modal fade" tabindex="-1" aria-labelledby="convertToScheduledModalLabel" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="convertToScheduledModalLabel">Convert to Scheduled</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Options to convert the draft to a scheduled exam will be displayed here.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="tab-archived" class="user-tab-content" data-tab-content="archived" style="display: none;" role="tabpanel" aria-labelledby="tab-archived">
                            <div class="row">
                                <?php foreach($archivedExamList as $ex){ ?>
                                <div class="col-md-4 mb-4">
                                    <div class="card exam-card">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h5 class="card-title mb-0"><?= htmlspecialchars($ex['title']) ?></h5>
                                            <span class="badge bg-secondary">Archived</span>
                                        </div>
                                        <div class="card-body">
                                            <div class="list-group list-group-flush">
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Date Completed</span>
                                                    <span><?= date('M d, Y', strtotime($ex['start_time'])) ?></span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Average Score</span>
                                                    <span>85%</span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Participants</span>
                                                    <span>95 students</span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Pass Rate</span>
                                                    <span>92%</span>
                                                </div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>Department</span>
                                                    <span><?= htmlspecialchars($ex['department']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-footer">
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-primary flex-grow-1">
                                                    <i class="fas fa-chart-bar me-1"></i> View Results
                                                </button>
                                                <button class="btn btn-outline-primary" title="Clone Exam">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                            </div>

                            <!-- Archived Exams Table -->
                            <div class="mt-4">
                                <h4>Archived Exams</h4>
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Department</th>
                                            <th>Date Completed</th>
                                            <th>Average Score</th>
                                            <th>Participants</th>
                                            <th>Pass Rate</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedExamList as $ex){ ?>
                                        <tr>
                                            <td><?= htmlspecialchars($ex['title']) ?></td>
                                            <td><?= htmlspecialchars($ex['department']) ?></td>
                                            <td><?= date('M d, Y', strtotime($ex['start_time'])) ?></td>
                                            <td>85%</td>
                                            <td>95</td>
                                            <td>92%</td>
                                            <td>
                                                <button class="btn btn-sm btn-primary view-results" data-id="<?= $ex['id'] ?>">View Results</button>
                                                <button class="btn btn-sm btn-success clone-exam" data-id="<?= $ex['id'] ?>">Clone</button>
                                                <button class="btn btn-sm btn-outline-primary export-results" data-id="<?= $ex['id'] ?>">Export</button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Results Modal Placeholder -->
                            <div id="resultsModal" class="modal fade" tabindex="-1" aria-labelledby="resultsModalLabel" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="resultsModalLabel">Exam Results</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Detailed exam results will be displayed here.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include BASE_PATH . '/admin/frontend/components/footer.php'; ?>

    <!-- Create Subject Modal -->
    <div class="modal fade" id="createSubjectModal" tabindex="-1" aria-labelledby="createSubjectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createSubjectModalLabel">Create New Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="createSubjectForm">
                        <div class="mb-3">
                            <label for="subjectName" class="form-label">Subject Name</label>
                            <input type="text" class="form-control" id="subjectName" name="subject_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="subjectDepartment" class="form-label">Department</label>
                            <select class="form-select" id="subjectDepartment" name="department" required>
                                <option value="">Select Department</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>"><?= ucfirst($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="subjectDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="subjectDescription" name="description" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Create Subject</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Exam Modal -->
    <div class="modal fade" id="importExamModal" tabindex="-1" aria-labelledby="importExamModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importExamModalLabel">Import Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="importExamForm">
                        <div class="mb-3">
                            <label for="importFile" class="form-label">Select File</label>
                            <input type="file" class="form-control" id="importFile" accept=".xlsx,.csv">
                            <div class="form-text">Supported formats: Excel (.xlsx), CSV</div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="importQuestions">
                                <label class="form-check-label" for="importQuestions">
                                    Import Questions
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Import</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Required Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var searchInput = document.querySelector('input[placeholder="Search exams..."]');
            var deptSelect = document.querySelector('select.form-select');
            if (calendarEl) {
              var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: false,
                    height: 'auto',
                    datesSet: function(info) {
                        // Update the current date display when view changes
                        document.getElementById('currentDate').textContent = info.view.title;
                        
                        // Update active view buttons
                        ['monthBtn', 'weekBtn', 'dayBtn'].forEach(btnId => {
                            document.getElementById(btnId).classList.remove('btn-primary');
                            document.getElementById(btnId).classList.add('btn-outline-secondary');
                        });
                        
                        const activeView = info.view.type;
                        if (activeView.includes('dayGridMonth')) {
                            document.getElementById('monthBtn').classList.add('btn-primary');
                            document.getElementById('monthBtn').classList.remove('btn-outline-secondary');
                        } else if (activeView.includes('timeGridWeek')) {
                            document.getElementById('weekBtn').classList.add('btn-primary');
                            document.getElementById('weekBtn').classList.remove('btn-outline-secondary');
                        } else if (activeView.includes('timeGridDay')) {
                            document.getElementById('dayBtn').classList.add('btn-primary');
                            document.getElementById('dayBtn').classList.remove('btn-outline-secondary');
                        }
                    },
                    events: {
                        url: '/NewFolder/admin/frontend/api/exam_events.php',
                        method: 'GET',
                        extraParams: function() {
                            return {
                                search: searchInput.value.trim(),
                                department: deptSelect.value
                            };
                        }
                    }
                });
                calendar.render();
                // Set initial date display
                document.getElementById('currentDate').textContent = calendar.view.title;

                // Custom navigation and view buttons
                document.getElementById('todayBtn').addEventListener('click', function() { calendar.today(); });
                document.getElementById('prevBtn').addEventListener('click', function() { calendar.prev(); });
                document.getElementById('nextBtn').addEventListener('click', function() { calendar.next(); });
                document.getElementById('monthBtn').addEventListener('click', function() { calendar.changeView('dayGridMonth'); });
                document.getElementById('weekBtn').addEventListener('click', function() { calendar.changeView('timeGridWeek'); });
                document.getElementById('dayBtn').addEventListener('click', function() { calendar.changeView('timeGridDay'); });
                // Refetch events on filter change
                searchInput.addEventListener('keyup', function() { calendar.refetchEvents(); });
                deptSelect.addEventListener('change', function() { calendar.refetchEvents(); });
            }

            // Handle tab switching
            document.querySelectorAll('.tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    document.querySelectorAll('.user-tab-content').forEach(content => {
                        content.style.display = 'none';
                    });
                    document.getElementById('tab-' + tabId).style.display = 'block';
                });
            });
        });
    </script>
</body>
</html>