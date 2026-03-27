<?php
// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'schedule';
// When embedded in a modal iframe, we should hide global chrome (navbar/sidebar/footer)
$embedded = isset($_GET['embedded']) && $_GET['embedded'] === '1';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule - Student Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- FullCalendar CSS from CDN -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.css" rel="stylesheet">
    <link href="/NewFolder/student/frontend/css/calendar.css" rel="stylesheet">
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
    <script>
        // Expose current user role for frontend RBAC
        window.currentUserRole = <?php echo json_encode(strtolower((string)AuthMiddleware::getCurrentUserRole())); ?>;
    </script>
    
        <style>        .tab-container {            display: flex;            gap: 1px;            background-color: var(--bs-border-color);            padding: 1px;            border-radius: 8px;            margin-bottom: 1.5rem;        }                .tab {            flex: 1;            text-align: center;            padding: 0.75rem 1rem;            background-color: var(--bs-body-bg);            cursor: pointer;            transition: all 0.2s ease;            font-weight: 500;            color: var(--bs-gray-600);            border: none;        }                .tab:first-child {            border-top-left-radius: 7px;            border-bottom-left-radius: 7px;        }                .tab:last-child {            border-top-right-radius: 7px;            border-bottom-right-radius: 7px;        }                .tab:hover {            background-color: rgba(32, 201, 151, 0.1);            color: var(--bs-success);        }                .tab.active {            background-color: var(--bs-success);            color: white;        }                /* Event details modal styling */        .event-details-modal .modal-body {            padding: 1.5rem;        }                .event-details-modal .event-info {            margin-bottom: 1rem;        }                .event-details-modal .event-info:last-child {            margin-bottom: 0;        }                .event-details-modal .event-label {            font-weight: 600;            color: var(--bs-gray-600);            margin-bottom: 0.25rem;        }                .event-details-modal .event-value {            color: var(--bs-body-color);        }        /* Themed modal headers to match navbar */        .modal .modal-header {            background-color: var(--navbar-bg);            color: #ffffff;            border-bottom: 1px solid var(--navbar-border);        }        .modal .modal-title {            color: #ffffff;        }        .modal .btn-close {            filter: invert(1) grayscale(100%);            opacity: 0.85;        }        .modal .btn-close:hover {            opacity: 1;        }    </style>
    <?php if ($embedded): ?>
    <style>
        /* Embedded mode: use full height and thin, floating scrollbars */
        html, body { height: 100%; }
        body.student-dashboard { overflow: auto; overscroll-behavior-y: contain; }

        /* Firefox */
        html { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.28) transparent; }
        [data-bs-theme="dark"] html { scrollbar-color: rgba(255,255,255,0.25) transparent; }

        /* WebKit */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb {
            background-clip: content-box;
            border: 2px solid transparent;
            border-radius: 8px;
            background-color: rgba(0,0,0,0.28);
        }
        ::-webkit-scrollbar-thumb:hover { background-color: rgba(0,0,0,0.42); }
        [data-bs-theme="dark"] ::-webkit-scrollbar-thumb {
            background-color: rgba(255,255,255,0.25);
        }
        [data-bs-theme="dark"] ::-webkit-scrollbar-thumb:hover {
            background-color: rgba(255,255,255,0.35);
        }

        /* Reduce inner gaps so content fills modal area */
        main.main-content { padding: 0; min-height: 100%; display: flex; flex-direction: column; margin-left: 0 !important; width: 100% !important; background: var(--bs-body-bg) !important; }
        .content-header { margin: 0 0 0.5rem 0; padding: 0 0 0.25rem 0; }
        .content-header h1 { font-size: 1.5rem; margin-bottom: 0.25rem; }
        .content-header p { margin-bottom: 0.5rem; }
        .tab-container-wrapper { margin-top: 0.25rem; }
        /* Remove dashboard watermark/background in embedded mode */
        body.student-dashboard .main-content { background: none !important; }
        body.student-dashboard .main-content::before { content: none !important; }
        .content-body { padding: 0; flex: 1 1 auto; display: flex; flex-direction: column; min-height: 0; }
        /* Ensure calendar tab fills available height */
        #calendar-tab { flex: 1 1 auto; display: flex; flex-direction: column; min-height: 0; }
        #calendar-tab > .row { flex: 1 1 auto; min-height: 0; }
        #calendar-tab > .row > .col-md-9,
        #calendar-tab > .row > .col-md-3 { display: flex; flex-direction: column; min-height: 0; }
        #calendar-tab .card { flex: 1 1 auto; min-height: 0; }
        #calendar-tab .card-body { display: flex; flex-direction: column; min-height: 0; }
        .row { --bs-gutter-x: 0.75rem; }
        .card.mb-4 { margin-bottom: 0.75rem !important; }
        .calendar-filters { padding: 0.5rem 0.5rem !important; }
        #calendar { padding: 0 !important; height: 100% !important; min-height: 0 !important; }
        /* Remove row side gutters impact */
        .content-body > .row { margin-left: 0; margin-right: 0; }
        .content-body > .row > [class^="col-"] { padding-left: 0.5rem; padding-right: 0.5rem; }
        .calendar-control-panel { padding: 0.75rem; background: var(--bs-body-bg); border-radius: 0.5rem; }
    </style>
    <?php endif; ?>
</head>

<body class="<?php echo $embedded ? '' : 'student-dashboard'; ?>">
    <?php if (!$embedded): ?>
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>
    <?php endif; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <div class="content-header">
            <h1>Class Schedule</h1>
            <p class="text-muted">Manage your daily and weekly class schedule</p>
            
            <div class="tab-container-wrapper">
                <div class="tab-container">
                    <div class="tab active" data-tab="calendar">Calendar View</div>
                    <div class="tab" data-tab="weekly">Weekly Schedule</div>
                    <div class="tab" data-tab="upcoming">Upcoming Events</div>
                </div>
            </div>
        </div>
        
        <div class="content-body">
            <!-- Calendar View Tab Content -->
            <div id="calendar-tab" class="tab-content">
                <div class="row">
                    <div class="col-md-9">
                        <div class="card mb-4">
                            <div class="card-body p-0">
                                <div class="calendar-filters p-3 border-bottom">
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-outline-primary active" data-filter="all">All Events</button>
                                        <button type="button" class="btn btn-outline-primary" data-filter="class">Classes</button>
                                        <button type="button" class="btn btn-outline-primary" data-filter="exam">Exams</button>
                                        <button type="button" class="btn btn-outline-primary" data-filter="lab">Labs</button>
                                        <button type="button" class="btn btn-outline-primary" data-filter="other">Other</button>
                                    </div>
                                </div>
                                <div id="calendar"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="calendar-control-panel">
                            <h5 class="mb-3">Schedule Legend</h5>
                            <div class="legend-item" data-filter="class">
                                <div class="legend-color" style="background-color: #3788d8;"></div>
                                <span>Classes</span>
                            </div>
                            <div class="legend-item" data-filter="exam">
                                <div class="legend-color" style="background-color: #ff6b6b;"></div>
                                <span>Exams</span>
                            </div>
                            <div class="legend-item" data-filter="lab">
                                <div class="legend-color" style="background-color: #20c997;"></div>
                                <span>Labs</span>
                            </div>
                            <div class="legend-item" data-filter="office_hours">
                                <div class="legend-color" style="background-color: #f39c12;"></div>
                                <span>Office Hours</span>
                            </div>
                            <div class="legend-item" data-filter="study">
                                <div class="legend-color" style="background-color: #6f42c1;"></div>
                                <span>Study Groups</span>
                            </div>
                            <div class="legend-item" data-filter="other">
                                <div class="legend-color" style="background-color: #6c757d;"></div>
                                <span>Other</span>
                            </div>
                            
                            <hr>
                            
                            <h5 class="mb-3">Quick Actions</h5>
                            <button class="btn btn-success btn-sm mb-2 w-100" id="quickAddSubject" data-bs-toggle="modal" data-bs-target="#addEventModal" data-prefill-type="class">
                                <i class="fas fa-book-medical me-2"></i> Add Subject
                            </button>
                            <button class="btn btn-outline-primary btn-sm mb-2 w-100" data-bs-toggle="modal" data-bs-target="#addEventModal">
                                <i class="fas fa-plus-circle me-2"></i> Add Event
                            </button>
                            <button class="btn btn-outline-secondary btn-sm w-100" id="exportSchedule">
                                <i class="fas fa-file-export me-2"></i> Export Schedule
                            </button>
                            
                            <hr>
                            
                            <h5 class="mb-3">Today's Classes</h5>
                            <div class="today-classes">
                                <!-- Will be populated dynamically -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Weekly Schedule Tab Content -->
            <div id="weekly-tab" class="tab-content" style="display: none;">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered weekly-schedule-table">
                                <thead>
                                    <tr>
                                        <th width="12%">Time</th>
                                        <th width="16%">Monday</th>
                                        <th width="16%">Tuesday</th>
                                        <th width="16%">Wednesday</th>
                                        <th width="16%">Thursday</th>
                                        <th width="16%">Friday</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>8:00 - 9:00</td>
                                        <td></td>
                                        <td class="bg-primary-subtle">Medical Ethics 101</td>
                                        <td></td>
                                        <td class="bg-primary-subtle">Medical Ethics 101</td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>9:00 - 10:30</td>
                                        <td class="bg-primary-subtle">Nursing 201</td>
                                        <td></td>
                                        <td class="bg-primary-subtle">Nursing 201</td>
                                        <td></td>
                                        <td class="bg-primary-subtle">Nursing 201</td>
                                    </tr>
                                    <tr>
                                        <td>10:30 - 12:00</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td class="bg-warning-subtle">Office Hours</td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>12:00 - 1:00</td>
                                        <td class="bg-light text-muted" colspan="5">Lunch Break</td>
                                    </tr>
                                    <tr>
                                        <td>1:00 - 2:30</td>
                                        <td class="bg-success-subtle">Anatomy 202 (Lab)</td>
                                        <td></td>
                                        <td class="bg-success-subtle">Anatomy 202 (Lab)</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>2:30 - 4:00</td>
                                        <td></td>
                                        <td class="bg-primary-subtle">Patient Care 301</td>
                                        <td></td>
                                        <td class="bg-primary-subtle">Patient Care 301</td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>4:00 - 5:30</td>
                                        <td></td>
                                        <td></td>
                                        <td class="bg-purple-subtle">Study Group</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Upcoming Events Tab Content -->
            <div id="upcoming-tab" class="tab-content" style="display: none;">
                <div class="row">
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Upcoming Events</h5>
                                <div>
                                    <select class="form-select form-select-sm">
                                        <option selected>All Event Types</option>
                                        <option>Classes</option>
                                        <option>Exams</option>
                                        <option>Labs</option>
                                        <option>Study Groups</option>
                                    </select>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <!-- Today's Events -->
                                    <div class="list-group-item bg-light">
                                        <strong>Today</strong>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Nursing 201</h6>
                                            <span class="badge bg-primary">Class</span>
                                        </div>
                                        <p class="mb-1">9:00 AM - 10:30 AM</p>
                                        <small class="text-muted">Room 305, Health Sciences Building</small>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Anatomy 202 Lab</h6>
                                            <span class="badge bg-success">Lab</span>
                                        </div>
                                        <p class="mb-1">1:00 PM - 2:30 PM</p>
                                        <small class="text-muted">Lab 112, Medical Building</small>
                                    </div>
                                    
                                    <!-- Tomorrow's Events -->
                                    <div class="list-group-item bg-light">
                                        <strong>Tomorrow</strong>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Medical Ethics 101</h6>
                                            <span class="badge bg-primary">Class</span>
                                        </div>
                                        <p class="mb-1">8:00 AM - 9:00 AM</p>
                                        <small class="text-muted">Room 201, Liberal Arts Building</small>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Patient Care 301</h6>
                                            <span class="badge bg-primary">Class</span>
                                        </div>
                                        <p class="mb-1">2:30 PM - 4:00 PM</p>
                                        <small class="text-muted">Room 405, Health Sciences Building</small>
                                    </div>
                                    
                                    <!-- Oct 20, 2023 -->
                                    <div class="list-group-item bg-light">
                                        <strong>Oct 20, 2023</strong>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Medical Ethics 101 Quiz</h6>
                                            <span class="badge bg-danger">Exam</span>
                                        </div>
                                        <p class="mb-1">10:30 AM - 11:00 AM</p>
                                        <small class="text-muted">Room 201, Liberal Arts Building</small>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Study Group - Anatomy</h6>
                                            <span class="badge bg-purple">Study</span>
                                        </div>
                                        <p class="mb-1">4:00 PM - 5:30 PM</p>
                                        <small class="text-muted">Library, Study Room 4</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Add to Calendar</h5>
                            </div>
                            <div class="card-body">
                                <form id="quickAddForm">
                                    <div class="mb-3">
                                        <label class="form-label" for="quickTitle">Event Title</label>
                                        <input type="text" id="quickTitle" class="form-control" placeholder="Enter event title">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="quickType">Event Type</label>
                                        <select class="form-select" id="quickType" name="event_type">
                                            <option value="class">Class</option>
                                            <option value="exam">Exam</option>
                                            <option value="lab">Lab</option>
                                            <option value="office_hours">Office Hours</option>
                                            <option value="study">Study Group</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label" for="quickStartDate">Start Date</label>
                                                <input type="date" id="quickStartDate" name="start_date" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label" for="quickStartTime">Start Time</label>
                                                <input type="time" id="quickStartTime" name="start_time" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label" for="quickEndDate">End Date</label>
                                                <input type="date" id="quickEndDate" name="end_date" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label" for="quickEndTime">End Time</label>
                                                <input type="time" id="quickEndTime" name="end_time" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="quickDuration">Duration</label>
                                        <select class="form-select" id="quickDuration">
                                            <option>30 minutes</option>
                                            <option>1 hour</option>
                                            <option>1.5 hours</option>
                                            <option>2 hours</option>
                                            <option>2.5 hours</option>
                                            <option>3 hours</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="quickLocation">Location</label>
                                        <input type="text" id="quickLocation" class="form-control" placeholder="Enter location">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="quickNotes">Notes</label>
                                        <textarea id="quickNotes" class="form-control" rows="3" placeholder="Enter any additional notes"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Add to Calendar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Add Event Modal -->
    <div class="modal fade" id="addEventModal" tabindex="-1" aria-labelledby="addEventModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEventModalLabel">Add New Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addEventForm">
                        <input type="hidden" id="eventIdInput">
                        <div class="mb-3">
                            <label class="form-label" for="eventTitleInput">Event Title</label>
                            <input type="text" id="eventTitleInput" class="form-control" placeholder="Enter event title">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="eventTypeSelect">Event Type</label>
                            <select class="form-select" id="eventTypeSelect" name="event_type">
                                <option value="class">Class</option>
                                <option value="exam">Exam</option>
                                <option value="lab">Lab</option>
                                <option value="office_hours">Office Hours</option>
                                <option value="study">Study Group</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="startDateInput">Start Date</label>
                                    <input type="date" id="startDateInput" name="start_date" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="startTimeInput">Start Time</label>
                                    <input type="time" id="startTimeInput" name="start_time" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="endDateInput">End Date</label>
                                    <input type="date" id="endDateInput" name="end_date" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="endTimeInput">End Time</label>
                                    <input type="time" id="endTimeInput" name="end_time" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="repeatEvent">
                                <label class="form-check-label" for="repeatEvent">
                                    Repeat Event
                                </label>
                            </div>
                        </div>
                        <div class="mb-3 repeat-options" id="repeatOptions" style="display: none;">
                            <label class="form-label" for="repeatPatternSelect">Repeat Pattern</label>
                            <select class="form-select mb-2" id="repeatPatternSelect">
                                <option>Daily</option>
                                <option>Weekly</option>
                                <option>Bi-weekly</option>
                                <option>Monthly</option>
                            </select>
                            <div class="d-flex align-items-center">
                                <span class="me-2">Until</span>
                                <input type="date" id="repeatUntilInput" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="eventLocationInput">Location</label>
                            <input type="text" id="eventLocationInput" class="form-control" placeholder="Enter location">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="eventNotesInput">Notes</label>
                            <textarea id="eventNotesInput" class="form-control" rows="3" placeholder="Enter any additional notes"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="saveEventBtn" class="btn btn-primary">Save Event</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Event Details Modal -->
    <div class="modal fade event-details-modal" id="eventDetailsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Event Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="event-info">
                        <div class="event-label">Title</div>
                        <div class="event-value" id="eventTitle"></div>
                    </div>
                    <div class="event-info">
                        <div class="event-label">Time</div>
                        <div class="event-value" id="eventTime"></div>
                    </div>
                    <div class="event-info">
                        <div class="event-label">Location</div>
                        <div class="event-value" id="eventLocation"></div>
                    </div>
                    <div class="event-info">
                        <div class="event-label">Instructor</div>
                        <div class="event-value" id="eventInstructor"></div>
                    </div>
                    <div class="event-info">
                        <div class="event-label">Type</div>
                        <div class="event-value" id="eventType"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="editEventBtn">Edit Event</button>
                    <button type="button" class="btn btn-danger" id="deleteEventBtn">Delete Event</button>
                </div>
            </div>
        </div>
    </div>
    <?php if (!$embedded): ?>
    <?php include $basePath . '/footer.php'; ?>
    <?php endif; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <!-- SweetAlert2 for consistent alerts/modals -->
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <!-- FullCalendar JS from CDN -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.js"></script>
    <script src="/NewFolder/student/frontend/js/calendar-data.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tab switching logic
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabName = this.getAttribute('data-tab');
                    
                    // Update active tab
                    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Show selected tab content
                    document.querySelectorAll('.tab-content').forEach(content => {
                        content.style.display = 'none';
                    });
                    document.getElementById(tabName + '-tab').style.display = 'block';
                    
                    // If switching to calendar tab, resize the calendar
                    if (tabName === 'calendar' && window.studentCalendar) {
                        window.studentCalendar.updateSize();
                    }
                });
            });
            
            // Notify parent (dashboard) when child modals open/close to control background scroll
            try {
                const notifyParentChildModal = (open) => {
                    try {
                        if (window.parent && window.parent !== window) {
                            window.parent.postMessage({
                                source: 'student-schedule',
                                action: open ? 'modal-open' : 'modal-closed'
                            }, window.location.origin);
                        }
                    } catch (e) {
                        console.error('Failed to postMessage to parent:', e);
                    }
                };

                const addEventModalEl = document.getElementById('addEventModal');
                if (addEventModalEl) {
                    addEventModalEl.addEventListener('show.bs.modal', () => notifyParentChildModal(true));
                    addEventModalEl.addEventListener('hidden.bs.modal', () => notifyParentChildModal(false));
                }

                const eventDetailsModalEl = document.getElementById('eventDetailsModal');
                if (eventDetailsModalEl) {
                    eventDetailsModalEl.addEventListener('show.bs.modal', () => notifyParentChildModal(true));
                    eventDetailsModalEl.addEventListener('hidden.bs.modal', () => notifyParentChildModal(false));
                }
            } catch (e) {
                console.error('Error wiring child modal scroll notifications:', e);
            }
            
            // Make sure calendar is visible and properly sized when page loads
            setTimeout(() => {
                if (window.studentCalendar) {
                    window.studentCalendar.updateSize();
                    console.log("Calendar updated and resized");
                } else {
                    console.error("Calendar not initialized: studentCalendar object not found");
                    
                    // Debug info
            const calendarEl = document.getElementById('calendar');
                    if (!calendarEl) {
                        console.error("Calendar container element not found");
                    } else {
                        console.log("Calendar container exists:", calendarEl);
                        
                        // Force calendar initialization if needed
                        if (typeof FullCalendar !== 'undefined') {
                            console.log("FullCalendar exists, attempting to create calendar");
                            
                            try {
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'timeGridWeek',
                height: 'auto',
                                    themeSystem: 'bootstrap5'
                                });
                                calendar.render();
                                console.log("Emergency calendar initialization complete");
                            } catch (error) {
                                console.error("Calendar initialization failed:", error);
                            }
                        } else {
                            console.error("FullCalendar library not loaded");
                        }
                    }
                }
            }, 500);
        });
    </script>
</body>
</html>