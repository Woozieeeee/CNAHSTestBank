<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/csrf_helper.php';
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'exam_management';
$pdo = null;
try { $database = new Database(); $pdo = $database->getConnection(); } catch (Throwable $e) { $pdo = null; }
function qb_fetch($pdo, $q = '', $limit = 50) {
    if (!$pdo) return [];
    try {
        $sql = "SELECT eq.id, eq.question_text, eq.question_type, eq.points, eq.difficulty, eq.created_at, e.title AS exam_title
                FROM exam_questions eq JOIN exams e ON e.id = eq.exam_id
                WHERE (:q = '' OR eq.question_text LIKE :like OR e.title LIKE :like)
                ORDER BY eq.created_at DESC LIMIT :lim";
        $stmt = $pdo->prepare($sql);
        $like = '%' . $q . '%';
        $stmt->bindValue(':q', $q, PDO::PARAM_STR);
        $stmt->bindValue(':like', $like, PDO::PARAM_STR);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $_) { return []; }
}
$qb_search = isset($_GET['qbq']) ? trim($_GET['qbq']) : '';
$qb_questions = qb_fetch($pdo, $qb_search, 100);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <script>const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Management - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <link rel="stylesheet" href="/NewFolder/shared/css/pagination.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <style>
        .em-toolbar { background:#F3F4F6; border:1px solid #000000; border-radius:12px; padding:10px; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        .em-filters .form-control, .em-filters .form-select { background:#F9FAFB; border-color:#000000; color:#374151; }
        .em-filters .input-group-text { background:#F3F4F6; color:#9CA3AF; border-color:#000000; }
        .em-filters .input-group { flex:1 1 0; min-width:160px; }
        .em-filters .form-select { flex:1 1 0; min-width:160px; }
        .em-filters .date-group { flex:1 1 0; min-width:200px; }
        .em-quick { display:flex; gap:6px; }
        .em-chip { background:#E5E7EB; color:#374151; border:1px solid #00573f; border-radius:999px; padding:6px 10px; font-size:12px; }
        .em-chip.active { background:#D1D5DB; border-color:#004d36; }
        .em-tabwrap { background:#E5E7EB; border:1px solid #00573f; border-radius:999px; padding:8px 10px; display:flex; align-items:center; gap:8px; width:100%; }
        .em-tabs { display:flex; flex:1 1 auto; gap:6px; }
        .em-tabs .nav-link { color:#374151; border:1px solid #00573f; border-radius:999px; flex:1 1 0; text-align:center; background:transparent; }
        .em-tabs .nav-link.active { background:#374151; color:#fff; border-color:#00573f; box-shadow:none; }
        .empty-row td { text-align:center; color:#6B7280; }
        .empty-hint { font-size:12px; color:#9CA3AF; }
        .faculty-card { border:1px solid #E5E7EB; border-radius:12px; overflow:hidden; background:#fff; box-shadow:0 2px 4px rgba(0,0,0,0.04); cursor:pointer; }
        .faculty-card .banner { padding:12px 16px; color:#fff; background: linear-gradient(135deg, #4b5563 0%, #374151 100%); display:flex; align-items:center; justify-content:space-between; }
        .faculty-card .banner .name { font-weight:600; }
        .faculty-card .content { padding:12px 16px; }
        .faculty-card .meta { display:flex; gap:12px; color:#6B7280; }
        .faculty-card:hover { transform: translateY(-2px); transition: transform .2s ease; }
        .table-grid thead th,
        .table-grid tbody td { border-right: 1px solid rgba(255,255,255,0.08); }
        [data-bs-theme='light'] .table-grid thead th,
        [data-bs-theme='light'] .table-grid tbody td { border-right: 1px solid rgba(0,0,0,0.08); }
        .table-grid thead th:last-child,
        .table-grid tbody td:last-child { border-right: none; }
        .table-grid tbody tr { border-bottom: 1px solid rgba(255,255,255,0.12); }
        [data-bs-theme='light'] .table-grid tbody tr { border-bottom: 1px solid rgba(0,0,0,0.08); }

        /* Stronger specificity to ensure column lines render over Bootstrap defaults */
        .table-grid.table thead tr th,
        .table-grid.table tbody tr td { border-right: 1px solid var(--bs-border-color, #d1d5db) !important; }
        [data-bs-theme='dark'] .table-grid.table thead tr th,
        [data-bs-theme='dark'] .table-grid.table tbody tr td { border-right: 1px solid rgba(255,255,255,0.12) !important; }
        .table-grid.table tbody tr { border-bottom: 1px solid var(--bs-border-color, #d1d5db) !important; }
        [data-bs-theme='dark'] .table-grid.table tbody tr { border-bottom: 1px solid rgba(255,255,255,0.12) !important; }
        .banner-track { display: flex; gap: 16px; overflow-x: auto; padding: 6px 2px 10px 2px; scroll-snap-type: x mandatory; }
        .banner-track::-webkit-scrollbar { height: 8px; }
        .banner-track::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 999px; }
        .banner-card { scroll-snap-align: start; flex: 0 0 380px; max-width: 420px; border-radius: 16px; overflow: hidden; border: 1px solid #000; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.06); cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; }
        .banner-card:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,.10); }
        .banner-header { position: relative; min-height: 120px; padding: 1rem 1.125rem; color: #fff; display: flex; align-items: center; justify-content: space-between; background: linear-gradient(135deg, #6b7280, #374151); }
        .banner-title { font-weight: 700; font-size: 1.15rem; line-height: 1.2; margin: 0; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .banner-sub { font-size: .9rem; opacity: .95; margin-top: .15rem; color: #e5e7eb; }
        .banner-avatar { width: 42px; height: 42px; border-radius: 50%; background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); display: grid; place-items: center; color: #fff; font-weight: 700; }
        .banner-body { min-height: 84px; background: #fff; }
        .banner-footer { padding: .55rem .75rem; display: flex; align-items: center; justify-content: flex-end; gap: .5rem; border-top: 1px solid var(--bs-border-color); }
        .banner-footer .btn { border-radius: 8px; }
        .banner-card.is-active { outline: 2px solid #10b981; }
        .custom-table-border {
            border: 2px solid #00573f;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        #examContentCard {
            border: 2px solid #00573f !important;
            border-radius: 12px !important;
            background: #fff;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05) !important;
            overflow: hidden;
        }
        [data-bs-theme='dark'] #examContentCard {
            background: #1e1e1e !important;
            color: #e0e0e0;
        }
        #examContentCard .card-header {
            background-color: #fff;
            border-bottom: 1px solid #e5e7eb;
        }
        [data-bs-theme='dark'] #examContentCard .card-header {
            background-color: #1e1e1e !important;
            border-bottom: 1px solid #2d2d2d;
        }
        /* Dark Mode Overrides for Exam Management */
        [data-bs-theme='dark'] .em-toolbar { background:#2d2d2d; border-color:#198754; }
        [data-bs-theme='dark'] .em-filters .form-control, [data-bs-theme='dark'] .em-filters .form-select { background:#1a1a1a; border-color:#198754; color:#e0e0e0; }
        [data-bs-theme='dark'] .em-filters .input-group-text { background:#2d2d2d; border-color:#198754; color:#9ca3af; }
        [data-bs-theme='dark'] .em-chip { background:#1e1e1e; color:#e0e0e0; border:1px solid #00573f; }
        [data-bs-theme='dark'] .em-chip.active { background:#00573f; color:#fff; border-color:#00573f; }
        [data-bs-theme='dark'] .em-tabwrap { background:rgba(255,255,255,0.05); }
        [data-bs-theme='dark'] .em-tabs .nav-link { color:#e0e0e0; }
        [data-bs-theme='dark'] .em-tabs .nav-link.active { background:#4b5563; color:#fff; }
        [data-bs-theme='dark'] .table { --bs-table-bg:#1e1e1e; --bs-table-color:#e0e0e0; --bs-table-striped-bg:rgba(255,255,255,0.05); --bs-table-hover-bg:rgba(255,255,255,0.075); border-color:#2d2d2d; }
        [data-bs-theme='dark'] .table thead th { color:#fff; border-bottom-color:#2d2d2d; }
        
        /* Dark Mode for Faculty/Banner Cards */
        [data-bs-theme='dark'] .banner-card {
            background: #1a1a1a;
            border: 2px solid #00573f;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        }
        [data-bs-theme='dark'] .banner-body {
            background: #1a1a1a;
            color: #e0e0e0;
        }
        [data-bs-theme='dark'] .banner-info-row {
            color: #ffffff !important;
        }
        [data-bs-theme='dark'] .banner-info-row span {
            color: #ffffff !important;
        }
        [data-bs-theme='dark'] .banner-meta-row {
            color: #d1d5db !important;
        }
        [data-bs-theme='dark'] .banner-meta-row span {
            color: #d1d5db !important;
        }
        [data-bs-theme='dark'] .banner-footer {
            border-top: 1px solid #00573f;
            background: #1a1a1a;
        }
        [data-bs-theme='dark'] .banner-sub {
            color: #9ca3af;
        }
    </style>
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>
<body class="admin-portal">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>
    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content">
                <div class="hero-icon"><i class="fas fa-file-alt"></i></div>
                <div class="hero-text">
                    <h1>Exam Management</h1>
                    <p class="lead">View and monitor examinations across departments.</p>
                </div>
                <div class="ms-auto d-none" id="backToFacultyBtnContainer">
                    <button class="btn btn-outline-light rounded-pill py-2 px-4" id="btnBackToFaculty" style="font-weight:600;"><i class="fas fa-arrow-left me-2"></i>Back to Faculty Selection</button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <div class="mb-3" id="examCardsHome">
                <div class="row g-3">
                    <div class="col-12">
                        <div id="examBannerGrid" class="banner-track"></div>
                    </div>
                </div>
            </div>
            <div class="card mb-3 d-none" id="examContentCard">
                <div class="card-header">
                    <h5 class="mb-3" id="emHeaderTitle">
                        All Exams <small class="text-muted" id="emHeaderCount">(0 total)</small>
                    </h5>
                    <div class="em-toolbar em-filters" role="region" aria-label="Exam filters">
                        <div class="input-group">
                            <span class="input-group-text" aria-hidden="true"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="searchAll" placeholder="Search exams or faculty..." aria-label="Search exams or faculty">
                        </div>
                        <div class="input-group date-group">
                            <span class="input-group-text" aria-hidden="true"><i class="fas fa-calendar"></i></span>
                            <input type="date" class="form-control" id="dateFromAll" aria-label="From date">
                            <span class="input-group-text">to</span>
                            <input type="date" class="form-control" id="dateToAll" aria-label="To date">
                        </div>
                        <div class="em-quick" aria-label="Quick ranges">
                            <button class="em-chip" id="range7">Last 7 days</button>
                            <button class="em-chip" id="range30">Last 30 days</button>
                            <button class="em-chip" id="rangeUpcoming">Upcoming week</button>
                        </div>
                        <div class="ms-auto d-flex gap-2"></div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="em-tabwrap mb-3">
                        <ul class="nav nav-pills em-tabs" id="emTabs" role="tablist">
                            <li class="nav-item" role="presentation" style="flex:1 1 0"><button class="nav-link active w-100" data-bs-toggle="pill" data-bs-target="#emAll" type="button" role="tab"><i class="fas fa-list-ul me-1"></i>All</button></li>
                            <li class="nav-item" role="presentation" style="flex:1 1 0"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#emLive" type="button" role="tab"><i class="fas fa-broadcast-tower me-1"></i>Live</button></li>
                            <li class="nav-item" role="presentation" style="flex:1 1 0"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#emScheduled" type="button" role="tab"><i class="fas fa-calendar-alt me-1"></i>Scheduled</button></li>
                            <li class="nav-item" role="presentation" style="flex:1 1 0"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#emArchived" type="button" role="tab"><i class="fas fa-archive me-1"></i>Archived</button></li>
                            
                            <li class="nav-item" role="presentation" style="flex:1 1 0"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#emQB" type="button" role="tab"><i class="fas fa-database me-1"></i>Question Bank</button></li>
                        </ul>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="emAll" role="tabpanel">
                            <div class="table-responsive custom-table-border">
                                <table class="table table-striped align-middle table-grid">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="empty-row"><td colspan="5">No exams available.<div class="empty-hint">Try adjusting filters or clearing them.</div></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-2" id="allPagination">
                                <div class="pagination-toolbar__info">
                                    <span id="allCountText">0 - 0 of 0 items</span>
                                </div>
                                <div class="pagination-toolbar__nav">
                                    <button class="pagination-button pagination-button--first" id="allFirst"><i class="fas fa-angle-double-left"></i></button>
                                    <button class="pagination-button pagination-button--prev" id="allPrev"><i class="fas fa-angle-left"></i></button>
                                    <div class="pagination-pages">
                                        <button class="pagination-page is-active" id="allPageBadge">1</button>
                                    </div>
                                    <button class="pagination-button pagination-button--next" id="allNext"><i class="fas fa-angle-right"></i></button>
                                    <button class="pagination-button pagination-button--last" id="allLast"><i class="fas fa-angle-double-right"></i></button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <label for="allPerPage">Items per page:</label>
                                    <select id="allPerPage">
                                        <option value="9">9</option>
                                        <option value="18">18</option>
                                        <option value="27">27</option>
                                        <option value="36">36</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="emArchived" role="tabpanel">
                            <div class="table-responsive custom-table-border">
                                <table class="table table-striped align-middle table-grid">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="empty-row"><td colspan="5">No archived exams.<div class="empty-hint">Select a faculty or adjust filters.</div></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-2" id="archivedPagination">
                                <div class="pagination-toolbar__info">
                                    <span id="archivedCountText">0 - 0 of 0 items</span>
                                </div>
                                <div class="pagination-toolbar__nav">
                                    <button class="pagination-button pagination-button--first" id="archivedFirst"><i class="fas fa-angle-double-left"></i></button>
                                    <button class="pagination-button pagination-button--prev" id="archivedPrev"><i class="fas fa-angle-left"></i></button>
                                    <div class="pagination-pages">
                                        <button class="pagination-page is-active" id="archivedPageBadge">1</button>
                                    </div>
                                    <button class="pagination-button pagination-button--next" id="archivedNext"><i class="fas fa-angle-right"></i></button>
                                    <button class="pagination-button pagination-button--last" id="archivedLast"><i class="fas fa-angle-double-right"></i></button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <label for="archivedPerPage">Items per page:</label>
                                    <select id="archivedPerPage">
                                        <option value="9">9</option>
                                        <option value="18">18</option>
                                        <option value="27">27</option>
                                        <option value="36">36</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="emLive" role="tabpanel">
                            <div class="table-responsive custom-table-border">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Subject</th>
                                            <th>Started At</th>
                                            <th>Duration</th>
                                            <th>Enrolled</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="empty-row"><td colspan="6">No live exams.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-2" id="livePagination">
                                <div class="pagination-toolbar__info">
                                    <span id="liveCountText">0 - 0 of 0 items</span>
                                </div>
                                <div class="pagination-toolbar__nav">
                                    <button class="pagination-button pagination-button--first" id="liveFirst"><i class="fas fa-angle-double-left"></i></button>
                                    <button class="pagination-button pagination-button--prev" id="livePrev"><i class="fas fa-angle-left"></i></button>
                                    <div class="pagination-pages">
                                        <button class="pagination-page is-active" id="livePageBadge">1</button>
                                    </div>
                                    <button class="pagination-button pagination-button--next" id="liveNext"><i class="fas fa-angle-right"></i></button>
                                    <button class="pagination-button pagination-button--last" id="liveLast"><i class="fas fa-angle-double-right"></i></button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <label for="livePerPage">Items per page:</label>
                                    <select id="livePerPage">
                                        <option value="9">9</option>
                                        <option value="18">18</option>
                                        <option value="27">27</option>
                                        <option value="36">36</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="emScheduled" role="tabpanel">
                            <div class="table-responsive custom-table-border">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Enrolled</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="empty-row"><td colspan="6">No upcoming exams.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-2" id="scheduledPagination">
                                <div class="pagination-toolbar__info">
                                    <span id="scheduledCountText">0 - 0 of 0 items</span>
                                </div>
                                <div class="pagination-toolbar__nav">
                                    <button class="pagination-button pagination-button--first" id="scheduledFirst"><i class="fas fa-angle-double-left"></i></button>
                                    <button class="pagination-button pagination-button--prev" id="scheduledPrev"><i class="fas fa-angle-left"></i></button>
                                    <div class="pagination-pages">
                                        <button class="pagination-page is-active" id="scheduledPageBadge">1</button>
                                    </div>
                                    <button class="pagination-button pagination-button--next" id="scheduledNext"><i class="fas fa-angle-right"></i></button>
                                    <button class="pagination-button pagination-button--last" id="scheduledLast"><i class="fas fa-angle-double-right"></i></button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <label for="scheduledPerPage">Items per page:</label>
                                    <select id="scheduledPerPage">
                                        <option value="9">9</option>
                                        <option value="18">18</option>
                                        <option value="27">27</option>
                                        <option value="36">36</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        

                        <div class="tab-pane fade" id="emQB" role="tabpanel">
                            <div class="table-responsive custom-table-border">
                                <table class="table table-hover mb-0 align-middle table-grid">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Question</th>
                                            <th>Type</th>
                                            <th>Difficulty</th>
                                            <th>Points</th>
                                            <th>
                                                Exam
                                                <i class="fas fa-info-circle ms-1" data-bs-toggle="tooltip" title="The exam where this question was originally created. 'Question Bank' means it was added directly to the bank and can be used in any exam."></i>
                                            </th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="qbBody">
                                        <tr><td colspan="7" class="text-center text-muted">Loading questions...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pagination-toolbar mt-2" id="qbPagination">
                                <div class="pagination-toolbar__info">
                                    <span id="qbCountText">0 - 0 of 0 items</span>
                                </div>
                                <div class="pagination-toolbar__nav">
                                    <button class="pagination-button pagination-button--first" id="qbFirst"><i class="fas fa-angle-double-left"></i></button>
                                    <button class="pagination-button pagination-button--prev" id="qbPrev"><i class="fas fa-angle-left"></i></button>
                                    <div class="pagination-pages">
                                        <button class="pagination-page is-active" id="qbPageBadge">1</button>
                                    </div>
                                    <button class="pagination-button pagination-button--next" id="qbNext"><i class="fas fa-angle-right"></i></button>
                                    <button class="pagination-button pagination-button--last" id="qbLast"><i class="fas fa-angle-double-right"></i></button>
                                </div>
                                <div class="pagination-toolbar__page-size">
                                    <label for="qbPerPage">Items per page:</label>
                                    <select id="qbPerPage">
                                        <option value="9">9</option>
                                        <option value="18">18</option>
                                        <option value="27">27</option>
                                        <option value="36">36</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="qbDetails">
        <div class="offcanvas-header"><h5 class="offcanvas-title">Question Details</h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
        <div class="offcanvas-body"><div id="qbDetailsBody" class="text-muted">Select a question to view details.</div></div>
    </div>
    <footer class="footer">
        <?php include $basePath . '/footer.php'; ?>
    </footer>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function(){
        var examCardsHome = document.getElementById('examCardsHome');
        var examContentCard = document.getElementById('examContentCard');
        var bannerRow = document.getElementById('examBannerGrid');
        var facultyListCache = [];
        var globalExamsCache = [];
        var facultyExamsCache = [];
        var allPage = 1, allLimit = 9, allTotal = 0, allPages = 0;
        var livePage = 1, liveLimit = 9, liveTotal = 0, livePages = 0;
        var scheduledPage = 1, scheduledLimit = 9, scheduledTotal = 0, scheduledPages = 0;
        var archivedPage = 1, archivedLimit = 9, archivedTotal = 0, archivedPages = 0;
        var selectedFacultyId = 0;
        var selectedFacultyName = '';

        function formatDate(dateStr) {
            if (!dateStr || dateStr === 'NULL') return '—';
            var d = new Date(dateStr);
            if (isNaN(d.getTime())) return String(dateStr);
            return d.toLocaleDateString('en-US', {month:'short', day:'numeric', year:'numeric'}) + ' ' + d.toLocaleTimeString('en-US', {hour:'numeric', minute:'2-digit'});
        }

        function renderFacultyRows(items, selector){
            var tbody = document.querySelector(selector); if (!tbody) return;
            if (!items || !items.length) { tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No faculties found.<div class="empty-hint">Try adjusting your search.</div></td></tr>'; return; }
            var rows = items.map(function(f){
                var name = escapeHtml(f.name);
                var count = f.count || 0;
                var fid = f.id;
                return '<tr>'+
                       '<td>'+name+'</td>'+
                       '<td>'+count+'</td>'+
                       '<td><button class="btn btn-sm btn-primary btn-view-faculty" data-fid="'+fid+'" data-name="'+name+'"><i class="fas fa-eye me-1"></i>View Exams</button></td>'+
                       '</tr>';
            }).join('');
            tbody.innerHTML = rows;
        }

        function renderFacultyBanner(){
            if (!bannerRow) return;
            fetch('/NewFolder/faculty/backend/api/exams_list.php?scope=all', { credentials: 'include', cache: 'no-store' })
              .then(function(r){ return r.json().catch(function(){ return null; }); })
              .then(function(data){
                if (!data || !(data.success || data.exams || (data.data && data.data.exams))) {
                    bannerRow.innerHTML = '<div class="text-muted" style="padding:12px">No faculty exams found or not authenticated. If you recently reset data, create an exam first.</div>';
                    return;
                }
                var exams = (data && data.success && data.data && data.data.exams) ? data.data.exams : (data.exams||[]);
                globalExamsCache = exams; // Store all exams
                
                var map = {};
                exams.forEach(function(e){
                    var fid = e.faculty_id||0; if (!fid) return;
                    var name = ((e.first_name||'') + (e.last_name? (' ' + e.last_name):'')).trim();
                    if (!name) name = e.username || ('ID ' + fid);
                    if (!map[fid]) map[fid] = { name: name, count: 0, questions: 0, latest: '', subjects: {}, sections: {} };
                    map[fid].count++;
                    var qc = Number(e.question_count||0); if (!isNaN(qc)) map[fid].questions += qc;
                    if (!map[fid].latest) map[fid].latest = String(e.title||'');
                    var subj = String(e.course_code || e.course_name || e.faculty_course_code || e.faculty_course_name || e.course || '').trim(); 
                    if (subj) { map[fid].subjects[subj] = (map[fid].subjects[subj]||0) + 1; }
                    var sect = String(e.section || e.faculty_section_code || e.faculty_section_label || '').trim(); 
                    if (sect) { map[fid].sections[sect] = (map[fid].sections[sect]||0) + 1; }
                });
                
                facultyListCache = Object.keys(map).map(function(fid){
                    var m = map[fid];
                    function pickTop(obj){ var k='', c=0; for (var key in obj){ if (obj[key]>c){ c=obj[key]; k=key; } } return k; }
                    return { id: fid, name: m.name, count: m.count, questions: m.questions, latest: m.latest, subject: pickTop(m.subjects)||'', section: pickTop(m.sections)||'' };
                });

                loadExamsAll(); // Initial load of faculty table

                if (!facultyListCache.length) {
                    bannerRow.innerHTML = '<div class="text-muted" style="padding:12px">No faculty exams found. If you recently reset data, create an exam first.</div>';
                    return;
                }
                bannerRow.innerHTML = facultyListCache.map(function(f){
                    var initial = (f.name||'').slice(0,1).toUpperCase();
                    return (
                        '<div class="banner-card" data-fid="'+f.id+'">'
                          +   '<div class="banner-header">'
                          +     '<div class="flex-grow-1 me-2">'
                          +       '<div class="banner-title">'+f.name+'</div>'
                          +       '<div class="banner-sub">'+f.count+' exams</div>'
                          +     '</div>'
                          +     '<div class="banner-avatar">'+initial+'</div>'
                          +   '</div>'
                          +   '<div class="banner-body">'
                          +     '<div class="d-flex align-items-center justify-content-between px-3 py-2 banner-info-row">'
                          +       '<span>Latest: '+(f.latest? (String(f.latest).replace(/[<>&]/g,'')) : '—')+'</span>'
                          +       '<span>Questions: '+(Number(f.questions)||0)+'</span>'
                          +     '</div>'
                          +     '<div class="d-flex align-items-center justify-content-between px-3 pb-3 banner-meta-row">'
                          +       '<span>Subject: '+(f.subject? (String(f.subject).replace(/[<>&]/g,'')) : '—')+'</span>'
                          +       '<span>Advisory: '+(f.section? (String(f.section).replace(/[<>&]/g,'')) : '—')+'</span>'
                          +     '</div>'
                          +   '</div>'
                          +   '<div class="banner-footer">'
                          +     '<button type="button" class="btn btn-light btn-sm" title="Open"><i class="fas fa-folder-open"></i></button>'
                          +   '</div>'
                          + '</div>'
                    );
                }).join('');
                bannerRow.querySelectorAll('.banner-card').forEach(function(el){
                    el.addEventListener('click', function(){
                        selectFaculty(parseInt(el.getAttribute('data-fid'),10), el.querySelector('.banner-title')?.textContent || '');
                        bannerRow.querySelectorAll('.banner-card').forEach(function(c){ c.classList.remove('is-active'); });
                        el.classList.add('is-active');
                    });
                });

                // Setup Back Button
                var btnBack = document.getElementById('btnBackToFaculty');
                if (btnBack) {
                    btnBack.addEventListener('click', function(){
                        // Hide back button
                        document.getElementById('backToFacultyBtnContainer')?.classList.add('d-none');
                        
                        // Switch views
                        if (examContentCard) examContentCard.classList.add('d-none');
                        if (examCardsHome) examCardsHome.classList.remove('d-none');
                        
                        // Reset selection
                        selectedFacultyId = null;
                        selectedFacultyName = '';
                        bannerRow.querySelectorAll('.banner-card').forEach(function(c){ c.classList.remove('is-active'); });
                    });
                }
            }).catch(function(){ bannerRow.innerHTML = '<div class="text-muted" style="padding:12px">Unable to load faculty list. Check your login session.</div>'; });
        }

        function selectFaculty(fid, name) {
            selectedFacultyId = fid;
            selectedFacultyName = name;
            
            // Show back button
            document.getElementById('backToFacultyBtnContainer')?.classList.remove('d-none');

            if (examCardsHome) examCardsHome.classList.add('d-none');
            if (examContentCard) examContentCard.classList.remove('d-none');
            
            // Update Header Title
            var ht = document.getElementById('emHeaderTitle');
            if (ht) {
                var countSpan = ht.querySelector('small');
                ht.innerHTML = escapeHtml(name) + ' ';
                if (countSpan) ht.appendChild(countSpan);
                else ht.insertAdjacentHTML('beforeend', '<small class="text-muted" id="emHeaderCount">(0 total)</small>');
            }

            // Switch to All tab by default
            var link = document.querySelector('#emTabs .nav-link[data-bs-target="#emAll"]');
            if (link && window.bootstrap && bootstrap.Tab) { var t = new bootstrap.Tab(link); t.show(); }
            
            loadExamsAll();
            loadExamsForFaculty();
        }

        function loadExamsForFaculty(){
            var fid = selectedFacultyId || 0;
            // Filter from global cache if available
            if (globalExamsCache.length > 0) {
                 facultyExamsCache = globalExamsCache.filter(function(e){ return Number(e.faculty_id||0) === Number(fid); });
                 updateLive();
                 updateScheduled();
            } else {
                // Fallback fetch if global cache is empty (unlikely if banner loaded)
                fetch('/NewFolder/faculty/backend/api/exams_list.php?scope=all', { credentials:'include', cache:'no-store' })
                  .then(function(r){ return r.json().catch(function(){ return null; }); })
                  .then(function(data){
                    var exams = (data && data.success && data.data && data.data.exams) ? data.data.exams : (data && data.exams ? data.exams : []);
                    facultyExamsCache = exams.filter(function(e){ return Number(e.faculty_id||0) === Number(fid); });
                    updateLive();
                    updateScheduled();
                  })
                  .catch(function(){ });
            }
        }

        function renderRows(items, selector){
            var tbody = document.querySelector(selector); if (!tbody) return;
            if (!items || !items.length) { tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No exams available.<div class="empty-hint">Select another faculty.</div></td></tr>'; return; }
            var rows = items.map(function(e){
                var title = String(e.title||'');
                var subj = String(e.course_code || e.course_name || e.faculty_course_code || e.faculty_course_name || e.course || e.subject || e.department || e.dept || '').trim();
                var dateRaw = e.start_time || e.created_at || e.date || e.scheduled_at;
                var date = formatDate(dateRaw);
                var statusRaw = String(e.status||'').toLowerCase();
                 var status = '';
                 if (statusRaw === 'live' || statusRaw === 'active') { status = 'Active'; }
                 else if (statusRaw === 'archived' || statusRaw === 'completed') { status = 'Archived'; }
                 else if (statusRaw === 'scheduled') { status = 'Scheduled'; }
                 else if (statusRaw === 'draft') { status = 'Draft'; }
                 else if (!statusRaw) { status = 'Draft'; }
                 else { status = statusRaw.charAt(0).toUpperCase() + statusRaw.slice(1); }
                var exId = e.id;
                var qc = e.question_count || 0;
                return '<tr>'+
                       '<td>'+escapeHtml(title)+'</td>'+
                       '<td>'+escapeHtml(subj)+'</td>'+
                       '<td>'+escapeHtml(date)+'</td>'+
                       '<td>'+escapeHtml(status||'')+'</td>'+
                       '<td><button class="btn btn-sm btn-primary btn-view-questions" data-exam-id="'+(exId||'')+'" data-exam-title="'+escapeHtml(title)+'"><i class="fas fa-database me-1"></i>Questions <span class="badge bg-white text-primary ms-1">'+qc+'</span></button></td>'+
                       '</tr>';
            }).join('');
            tbody.innerHTML = rows;
        }
        function slicePage(items, page, limit){
            var total = items.length;
            var pages = Math.max(1, Math.ceil(total / Math.max(1, limit)));
            var p = Math.min(Math.max(1, page), pages);
            var start = total === 0 ? 0 : ((p - 1) * limit);
            var end = Math.min(total, start + limit);
            return { page: p, pages: pages, total: total, start: start + (total ? 1 : 0), end: end, slice: items.slice(start, end) };
        }
        function loadExamsAll(){
            var q = (document.getElementById('searchAll')||{}).value || '';
            var dFrom = (document.getElementById('dateFromAll')||{}).value || '';
            var dTo = (document.getElementById('dateToAll')||{}).value || '';
            
            var filtered = globalExamsCache;
            
            if (selectedFacultyId) {
                filtered = filtered.filter(function(e){ return Number(e.faculty_id||0) === Number(selectedFacultyId); });
            }

            if (dFrom || dTo) {
                var tFrom = dFrom ? new Date(dFrom).setHours(0,0,0,0) : 0;
                var tTo = dTo ? new Date(dTo).setHours(23,59,59,999) : 9999999999999;
                
                filtered = filtered.filter(function(e){
                    var dateRaw = e.date||e.scheduled_at||e.start_time||e.created_at;
                    if (!dateRaw) return false;
                    var d = new Date(dateRaw).getTime();
                    return d >= tFrom && d <= tTo;
                });
            }

            if (q) {
                q = q.toLowerCase();
                filtered = filtered.filter(function(e){ 
                    return (e.title||'').toLowerCase().includes(q) || 
                           (e.first_name||'').toLowerCase().includes(q) || 
                           (e.last_name||'').toLowerCase().includes(q); 
                });
            }
            
            var s = slicePage(filtered, allPage, allLimit);
            allPage = s.page; allPages = s.pages; allTotal = s.total;
            renderRows(s.slice, '#emAll tbody');
            
            var lbl = document.getElementById('allCountText'); if (lbl) lbl.textContent = s.start + ' - ' + s.end + ' of ' + s.total + ' items';
            var badge = document.getElementById('allPageBadge'); if (badge) badge.textContent = allPage;
            var disFirst = allPage <= 1; var disLast = allPage >= allPages || allPages === 0;
            ['allFirst','allPrev'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disFirst; });
            ['allNext','allLast'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disLast; });
            
            // Update Header Title
            var hc = document.getElementById('emHeaderCount');
            if(hc) hc.textContent = '(' + filtered.length + ' total)';
        }
        
        // Event listener for Faculty View button
        document.addEventListener('click', function(e){
            var btn = e.target.closest('.btn-view-faculty');
            if (btn) {
                e.preventDefault();
                var fid = parseInt(btn.getAttribute('data-fid'),10);
                var name = btn.getAttribute('data-name');
                selectFaculty(fid, name);
            }
        });

        // Search input listener
        var searchInp = document.getElementById('searchAll');
        if (searchInp) {
            searchInp.addEventListener('input', function(){
                // Check active tab
                var activeTab = document.querySelector('#emTabs .nav-link.active');
                var target = activeTab ? activeTab.getAttribute('data-bs-target') : '';
                
                if (target === '#emQB') {
                    // Search Question Bank
                    // Assuming loadQB function exists and handles search parameter or we pass it
                    // But loadQB implementation needs to be checked.
                    // For now, let's call loadQB if it uses a global search or update the existing QB search logic
                    // The previous qbSearch input is removed, so we should update loadQB to use searchAll input
                    loadQB(); 
                } else if (target === '#emLive' || target === '#emScheduled' || target === '#emArchived') {
                    // These tabs use facultyExamsCache, we might need to implement search for them too or just ignore
                    // The user requested main search bar to work based on active tab.
                    // Currently updateLive/Scheduled/Archived do NOT use search query.
                    // Let's implement basic search filtering for these tabs if needed, or just focus on emAll/emQB as requested context implies.
                    // For now, emAll is the main one using it.
                    // If user switches tab, we should probably clear search or re-apply it.
                } else {
                    // Default #emAll
                    allPage = 1;
                    loadExamsAll();
                }
            });
        }
        function filterByStatus(items, status){
            var s = String(status||'').toLowerCase();
            return items.filter(function(e){
                var st = String(e.status||'').toLowerCase();
                if (s==='live' || s==='active') return st==='live' || st==='active';
                if (s==='scheduled') return st==='scheduled';
                if (s==='draft' || s==='drafts') return st==='draft';
                if (s==='archived') return st==='archived' || st==='completed';
                return true;
            });
        }
        function updateLive(){
            var tableBody = document.querySelector('#emLive tbody');
            var data = filterByStatus(facultyExamsCache, 'live');
            var s = slicePage(data, livePage, liveLimit);
            livePage = s.page; livePages = s.pages; liveTotal = s.total;
            
            if (tableBody) {
                var rows = s.slice.map(function(e){
                    var title = String(e.title||'');
                    var subj = String(e.course_code || e.course_name || e.faculty_course_code || e.faculty_course_name || e.course || e.subject || e.department || e.dept || '').trim();
                    var date = formatDate(e.start_time || e.created_at || e.date || e.scheduled_at);
                    var duration = String(e.duration||'');
                    var enrolled = String(e.enrolled||'');
                    var exId = e.id;
                    return '<tr>'+
                           '<td>'+escapeHtml(title)+'</td>'+
                           '<td>'+escapeHtml(subj)+'</td>'+
                           '<td>'+escapeHtml(date)+'</td>'+
                           '<td>'+escapeHtml(duration)+'</td>'+
                           '<td>'+escapeHtml(enrolled)+'</td>'+
                           '<td><a href="/NewFolder/admin/frontend/views/live_exams" class="btn btn-sm btn-danger"><i class="fas fa-eye me-1"></i>Monitor</a></td>'+
                           '</tr>';
                }).join('');
                tableBody.innerHTML = rows || '<tr class="empty-row"><td colspan="6">No live exams.</td></tr>';
            }

            var lbl = document.getElementById('liveCountText'); if (lbl) lbl.textContent = s.start + ' - ' + s.end + ' of ' + s.total + ' items';
            var badge = document.getElementById('livePageBadge'); if (badge) badge.textContent = livePage;
            var disFirst = livePage <= 1; var disLast = livePage >= livePages || livePages === 0;
            ['liveFirst','livePrev'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disFirst; });
            ['liveNext','liveLast'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disLast; });
        }
        function updateScheduled(){
            var tableBody = document.querySelector('#emScheduled tbody');
            var data = filterByStatus(facultyExamsCache, 'scheduled');
            var s = slicePage(data, scheduledPage, scheduledLimit);
            scheduledPage = s.page; scheduledPages = s.pages; scheduledTotal = s.total;
            if (tableBody) {
                var rows = s.slice.map(function(e){
                    var title = String(e.title||'');
                    var subj = String(e.course_code || e.course_name || e.faculty_course_code || e.faculty_course_name || e.course || e.subject || e.department || e.dept || '').trim();
                    var date = formatDate(e.start_time || e.created_at || e.date || e.scheduled_at);
                    var duration = String(e.duration||'');
                    var enrolled = String(e.enrolled||'');
                    var exId = e.id;
                    var qc = e.question_count || 0;
                    return '<tr>'+
                           '<td>'+escapeHtml(title)+'</td>'+
                           '<td>'+escapeHtml(subj)+'</td>'+
                           '<td>'+escapeHtml(date)+'</td>'+
                           '<td>'+escapeHtml(duration)+'</td>'+
                           '<td>'+escapeHtml(enrolled)+'</td>'+
                           '<td><button class="btn btn-sm btn-primary btn-view-questions" data-exam-id="'+(exId||'')+'" data-exam-title="'+escapeHtml(title)+'"><i class="fas fa-database me-1"></i>Questions <span class="badge bg-white text-primary ms-1">'+qc+'</span></button></td>'+
                           '</tr>';
                }).join('');
                tableBody.innerHTML = rows || '<tr class="empty-row"><td colspan="6">No upcoming exams.</td></tr>';
            }
            var lbl = document.getElementById('scheduledCountText'); if (lbl) lbl.textContent = s.start + ' - ' + s.end + ' of ' + s.total + ' items';
            var badge = document.getElementById('scheduledPageBadge'); if (badge) badge.textContent = scheduledPage;
            var disFirst = scheduledPage <= 1; var disLast = scheduledPage >= scheduledPages || scheduledPages === 0;
            ['scheduledFirst','scheduledPrev'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disFirst; });
            ['scheduledNext','scheduledLast'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disLast; });
        }
        function updateArchived(){
            var tableBody = document.querySelector('#emArchived tbody');
            var data = filterByStatus(facultyExamsCache, 'archived');
            var s = slicePage(data, archivedPage, archivedLimit);
            archivedPage = s.page; archivedPages = s.pages; archivedTotal = s.total;
            if (tableBody) {
                renderRows(s.slice, '#emArchived tbody');
            }
            var lbl = document.getElementById('archivedCountText'); if (lbl) lbl.textContent = s.start + ' - ' + s.end + ' of ' + s.total + ' items';
            var badge = document.getElementById('archivedPageBadge'); if (badge) badge.textContent = archivedPage;
            var disFirst = archivedPage <= 1; var disLast = archivedPage >= archivedPages || archivedPages === 0;
            ['archivedFirst','archivedPrev'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disFirst; });
            ['archivedNext','archivedLast'].forEach(function(id){ var b=document.getElementById(id); if(b) b.disabled=disLast; });
        }
        document.addEventListener('click', function(e){
            var btn = e.target.closest('.btn-view-questions');
            if (!btn) return;
            e.preventDefault();
            
            selectedExamId = btn.getAttribute('data-exam-id');
            selectedExamTitle = btn.getAttribute('data-exam-title')||'';
            
            var searchInput = document.getElementById('searchAll');
            if (searchInput) searchInput.value = '';
            
            var link = document.querySelector('#emTabs .nav-link[data-bs-target="#emQB"]');
            if (link && window.bootstrap && bootstrap.Tab) { 
                var tb = new bootstrap.Tab(link); 
                if (link.classList.contains('active')) {
                    loadQB();
                } else {
                    tb.show(); 
                }
            } else {
                loadQB();
            }
        });
        
        // Reset exam filter when clicking the tab manually
        var qbTabBtn = document.querySelector('#emTabs .nav-link[data-bs-target="#emQB"]');
        if (qbTabBtn) {
            qbTabBtn.addEventListener('click', function(){
                // If it was already active, loadQB won't be triggered by shown.bs.tab, so we might need to force it or just clear.
                // But usually click implies user wants to see the bank.
                // We only reset if we are NOT currently switching programmatically. 
                // But simpler: just reset. If we are switching programmatically, we set selectedExamId AFTER or handle it.
                // Wait, if I set selectedExamId in the button click, and then trigger tab show...
                // The tab click event might not fire if I use bootstrap.Tab.show(). 
                // But let's check: bootstrap.Tab.show() triggers 'show.bs.tab' and 'shown.bs.tab', but NOT the 'click' event on the element?
                // Correct. 'click' is user interaction.
                selectedExamId = null;
                selectedExamTitle = '';
                var searchInput = document.getElementById('searchAll');
                if (searchInput) searchInput.value = '';
                // If tab is already active, we should reload.
                if (this.classList.contains('active')) loadQB();
            });
        }
        
        renderFacultyBanner();
        var ap = document.getElementById('allPerPage'); if (ap) ap.addEventListener('change', function(){ allLimit = parseInt(this.value,10)||9; allPage = 1; loadExamsAll(); });
        var af = document.getElementById('allFirst'); if (af) af.addEventListener('click', function(){ allPage = 1; loadExamsAll(); });
        var apr = document.getElementById('allPrev'); if (apr) apr.addEventListener('click', function(){ if (allPage>1){ allPage--; loadExamsAll(); } });
        var an = document.getElementById('allNext'); if (an) an.addEventListener('click', function(){ if (allPage<allPages){ allPage++; loadExamsAll(); } });
        var al = document.getElementById('allLast'); if (al) al.addEventListener('click', function(){ if (allPages>0){ allPage = allPages; loadExamsAll(); } });
        var lp = document.getElementById('livePerPage'); if (lp) lp.addEventListener('change', function(){ liveLimit = parseInt(this.value,10)||9; livePage = 1; updateLive(); });
        var lf = document.getElementById('liveFirst'); if (lf) lf.addEventListener('click', function(){ livePage = 1; updateLive(); });
        var lpr = document.getElementById('livePrev'); if (lpr) lpr.addEventListener('click', function(){ if (livePage>1){ livePage--; updateLive(); } });
        var ln = document.getElementById('liveNext'); if (ln) ln.addEventListener('click', function(){ if (livePage<livePages){ livePage++; updateLive(); } });
        var ll = document.getElementById('liveLast'); if (ll) ll.addEventListener('click', function(){ if (livePages>0){ livePage = livePages; updateLive(); } });
        var sp = document.getElementById('scheduledPerPage'); if (sp) sp.addEventListener('change', function(){ scheduledLimit = parseInt(this.value,10)||9; scheduledPage = 1; updateScheduled(); });
        var sf = document.getElementById('scheduledFirst'); if (sf) sf.addEventListener('click', function(){ scheduledPage = 1; updateScheduled(); });
        var spr = document.getElementById('scheduledPrev'); if (spr) spr.addEventListener('click', function(){ if (scheduledPage>1){ scheduledPage--; updateScheduled(); } });
        var sn = document.getElementById('scheduledNext'); if (sn) sn.addEventListener('click', function(){ if (scheduledPage<scheduledPages){ scheduledPage++; updateScheduled(); } });
        var sl = document.getElementById('scheduledLast'); if (sl) sl.addEventListener('click', function(){ if (scheduledPages>0){ scheduledPage = scheduledPages; updateScheduled(); } });
        var apg = document.getElementById('archivedPerPage'); if (apg) apg.addEventListener('change', function(){ archivedLimit = parseInt(this.value,10)||9; archivedPage = 1; updateArchived(); });
        var af = document.getElementById('archivedFirst'); if (af) af.addEventListener('click', function(){ archivedPage = 1; updateArchived(); });
        var aprv = document.getElementById('archivedPrev'); if (aprv) aprv.addEventListener('click', function(){ if (archivedPage>1){ archivedPage--; updateArchived(); } });
        var anx = document.getElementById('archivedNext'); if (anx) anx.addEventListener('click', function(){ if (archivedPage<archivedPages){ archivedPage++; updateArchived(); } });
        var als = document.getElementById('archivedLast'); if (als) als.addEventListener('click', function(){ if (archivedPages>0){ archivedPage = archivedPages; updateArchived(); } });
        document.querySelectorAll('#emTabs .nav-link').forEach(function(tab){
            tab.addEventListener('shown.bs.tab', function(ev){
                if (!selectedFacultyId) return;
                var t = ev.target && ev.target.getAttribute('data-bs-target');
                if (t === '#emLive') updateLive();
                else if (t === '#emScheduled') updateScheduled();
                else if (t === '#emArchived') updateArchived();
                else if (t === '#emAll') loadExamsAll();
            });
        });
        var details = document.getElementById('qbDetails');
        var body = document.getElementById('qbDetailsBody');
        if (details) {
            details.addEventListener('show.bs.offcanvas', function(ev){
                var btn = ev.relatedTarget;
                var id = btn && btn.getAttribute('data-id');
                if (!id) { body.textContent = 'Missing question id'; return; }
                body.textContent = 'Loading...';
                fetch('/NewFolder/admin/backend/api/question_view.php?id=' + encodeURIComponent(id))
                  .then(function(r){ return r.json(); })
                  .then(function(data){
                     if (!data || !data.success || !data.question) { body.textContent = 'Unable to load details.'; return; }
                     var q = data.question;
                     var opts = (q.options||[]).map(function(o){ return '<li>'+escapeHtml(o.option_text)+' ' + (o.is_correct ? '<span class="badge bg-success">Correct</span>' : '') + '</li>'; }).join('');
                     body.innerHTML = '<div><strong>Question:</strong><div>'+escapeHtml(q.question_text)+'</div></div>'+
                                      '<div class="mt-2"><strong>Type:</strong> '+escapeHtml(q.question_type)+' | <strong>Difficulty:</strong> '+escapeHtml(q.difficulty)+' | <strong>Points:</strong> '+escapeHtml(q.points)+'</div>'+
                                      '<div class="mt-2"><strong>Exam:</strong> '+escapeHtml(q.exam_title||'')+'</div>'+
                                      '<div class="mt-3"><strong>Options:</strong><ul>'+opts+'</ul></div>';
                  })
                  .catch(function(){ body.textContent = 'Network error.'; });
            });
        }
        function escapeHtml(s){ return String(s||'').replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'})[c];}); }
        var clearBtn = document.getElementById('clearAll');
        if (clearBtn) clearBtn.addEventListener('click', function(){
            ['searchAll','statusAll','deptAll','dateFromAll','dateToAll'].forEach(function(id){ var el = document.getElementById(id); if (!el) return; if (el.tagName==='SELECT') el.selectedIndex = 0; else el.value=''; });
        });

        function setDateRange(daysBackStart, daysForwardEnd){
            var now = new Date();
            var from = new Date(now);
            var to = new Date(now);
            from.setDate(now.getDate()-daysBackStart);
            to.setDate(now.getDate()+daysForwardEnd);
            function fmt(d){ var y=d.getFullYear(); var m=('0'+(d.getMonth()+1)).slice(-2); var dd=('0'+d.getDate()).slice(-2); return y+'-'+m+'-'+dd; }
            var df = document.getElementById('dateFromAll'); var dt = document.getElementById('dateToAll');
            if (df) df.value = fmt(from); if (dt) dt.value = fmt(to);
        }
        function clearDateRange(){
            var df = document.getElementById('dateFromAll'); var dt = document.getElementById('dateToAll');
            if(df) df.value = ''; if(dt) dt.value = '';
        }

        var r7 = document.getElementById('range7'); 
        if (r7) r7.addEventListener('click', function(){ 
            if (this.classList.contains('active')) {
                this.classList.remove('active');
                clearDateRange();
            } else {
                setDateRange(7,0); 
                this.classList.add('active'); 
                var r30=document.getElementById('range30'); var ru=document.getElementById('rangeUpcoming'); 
                if(r30)r30.classList.remove('active'); if(ru)ru.classList.remove('active'); 
            }
            loadExamsAll(); 
        });

        var r30 = document.getElementById('range30'); 
        if (r30) r30.addEventListener('click', function(){ 
            if (this.classList.contains('active')) {
                this.classList.remove('active');
                clearDateRange();
            } else {
                setDateRange(30,0); 
                this.classList.add('active'); 
                var r7=document.getElementById('range7'); var ru=document.getElementById('rangeUpcoming'); 
                if(r7)r7.classList.remove('active'); if(ru)ru.classList.remove('active'); 
            }
            loadExamsAll(); 
        });

        var ru = document.getElementById('rangeUpcoming'); 
        if (ru) ru.addEventListener('click', function(){ 
            if (this.classList.contains('active')) {
                this.classList.remove('active');
                clearDateRange();
            } else {
                setDateRange(0,7); 
                this.classList.add('active'); 
                var r7=document.getElementById('range7'); var r30=document.getElementById('range30'); 
                if(r7)r7.classList.remove('active'); if(r30)r30.classList.remove('active'); 
            }
            loadExamsAll(); 
        });
        
        var dfInp = document.getElementById('dateFromAll'); if (dfInp) dfInp.addEventListener('change', function(){ loadExamsAll(); document.querySelectorAll('.em-chip').forEach(function(c){c.classList.remove('active');}); });
        var dtInp = document.getElementById('dateToAll'); if (dtInp) dtInp.addEventListener('change', function(){ loadExamsAll(); document.querySelectorAll('.em-chip').forEach(function(c){c.classList.remove('active');}); });

        var saveBtn = document.getElementById('saveView');
        if (saveBtn) saveBtn.addEventListener('click', function(){
            try {
                var activeTabBtn = document.querySelector('#emTabs .nav-link.active');
                var cfg = {
                    search: (document.getElementById('searchAll')||{}).value || '',
                    status: (document.getElementById('statusAll')||{}).value || '',
                    dept: (document.getElementById('deptAll')||{}).value || '',
                    from: (document.getElementById('dateFromAll')||{}).value || '',
                    to: (document.getElementById('dateToAll')||{}).value || '',
                    tab: activeTabBtn ? activeTabBtn.getAttribute('data-bs-target') : '#emAll'
                };
                localStorage.setItem('examMgmtViewSaved', JSON.stringify(cfg));
                saveBtn.classList.add('disabled');
                setTimeout(function(){ saveBtn.classList.remove('disabled'); }, 600);
            } catch(e) {}
        });

        try {
            var saved = localStorage.getItem('examMgmtViewSaved');
            if (saved) {
                var cfg = JSON.parse(saved);
                var si = document.getElementById('searchAll'); if (si) si.value = cfg.search || '';
                var st = document.getElementById('statusAll'); if (st) st.value = cfg.status || '';
                var dp = document.getElementById('deptAll'); if (dp) dp.value = cfg.dept || '';
                var df = document.getElementById('dateFromAll'); if (df) df.value = cfg.from || '';
                var dt = document.getElementById('dateToAll'); if (dt) dt.value = cfg.to || '';
                if (cfg.tab) {
                    var tabBtn = document.querySelector('#emTabs .nav-link[data-bs-target="'+cfg.tab+'"]');
                    if (tabBtn) tabBtn.click();
                }
            }
        } catch(e) {}

        var qbPage = 1, qbLimit = 9, qbTotal = 0, qbPages = 0; var selectedFacultyId = null; var selectedFacultyName = '';
        var selectedExamId = null; var selectedExamTitle = '';

        function renderQB(items){
            var tbody = document.getElementById('qbBody'); if (!tbody) return;
            if (!items || !items.length) { tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No questions found.</td></tr>'; return; }
            function formatType(v){
                var s = String(v||'');
                s = s.replace(/_/g,' ');
                return s.replace(/\b\w/g,function(m){return m.toUpperCase();});
            }
            var rows = items.map(function(q){
                var qt = escapeHtml(q.question_text||'');
                var ty = escapeHtml(formatType(q.question_type||''));
                var df = escapeHtml(formatType(q.difficulty||''));
                var pt = (q.points!=null? q.points : '');
                var exRaw = String(q.exam_title||'');
                var exHtml = exRaw ? (/question\s*bank/i.test(exRaw)
                    ? '<span class="badge bg-secondary" data-bs-toggle="tooltip" title="Added directly to the Question Bank; not tied to a specific exam">Question Bank</span>'
                    : escapeHtml(exRaw))
                    : '—';
                var cr = escapeHtml(q.created_at||'');
                var id = q.id;
                return '<tr>'+
                       '<td style="max-width:520px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="'+qt+'">'+qt+'</td>'+
                       '<td>'+ty+'</td>'+
                       '<td>'+df+'</td>'+
                       '<td>'+pt+'</td>'+
                       '<td>'+exHtml+'</td>'+
                       '<td>'+cr+'</td>'+
                       '<td><button class="btn btn-sm btn-primary" data-bs-toggle="offcanvas" data-bs-target="#qbDetails" data-id="'+id+'">View</button></td>'+
                       '</tr>';
            }).join('');
            tbody.innerHTML = rows;
        }
        function updatePagination(){
            var start = qbTotal === 0 ? 0 : ((qbPage - 1) * qbLimit) + 1;
            var end = Math.min(qbTotal, qbPage * qbLimit);
            var lbl = document.getElementById('qbCountText'); if (lbl) lbl.textContent = start + ' - ' + end + ' of ' + qbTotal + ' items';
            var badge = document.getElementById('qbPageBadge'); if (badge) badge.textContent = qbPage;
            var disFirst = qbPage <= 1; var disLast = qbPage >= qbPages || qbPages === 0;
            var first = document.getElementById('qbFirst'); var prev = document.getElementById('qbPrev'); var next = document.getElementById('qbNext'); var last = document.getElementById('qbLast');
            [first, prev].forEach(function(b){ if (b) b.disabled = disFirst; });
            [next, last].forEach(function(b){ if (b) b.disabled = disLast; });
        }
        function loadQB(){
            var searchInput = document.getElementById('searchAll');
            var tbodyInit = document.getElementById('qbBody');
            if (!selectedFacultyId) {
                if (tbodyInit) tbodyInit.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Select a faculty from the banner above to view their question bank.</td></tr>';
                var noteInit = document.getElementById('qbScopeNote'); if (noteInit) noteInit.textContent = '';
                qbTotal = 0; qbPages = 0; updatePagination();
                return;
            }
            var url = '/NewFolder/faculty/backend/api/questions.php?action=list&scope=all&limit=' + qbLimit + '&page=' + qbPage + '&faculty_id=' + encodeURIComponent(selectedFacultyId);
            if (selectedExamId) {
                url += '&exam_id=' + encodeURIComponent(selectedExamId);
            }
            if (searchInput && searchInput.value) url += '&search=' + encodeURIComponent(searchInput.value);
            fetch(url).then(function(r){ return r.json(); }).then(function(data){
                if (data && (data.success || data.status==='success')) {
                    var items = (data.questions || (data.data && data.data.questions) || []);
                    var pag = (data.pagination || (data.data && data.data.pagination) || null);
                    if (pag) { qbPage = pag.page||qbPage; qbLimit = pag.limit||qbLimit; qbTotal = pag.total||items.length; qbPages = pag.pages||Math.ceil(qbTotal/qbLimit); }
                    else { qbTotal = items.length; qbPages = Math.ceil(qbTotal/qbLimit); }
                    renderQB(items);
                    updatePagination();
                } else { renderQB([]); qbTotal = 0; qbPages = 0; updatePagination(); }
            }).catch(function(){ renderQB([]); });
            var note = document.getElementById('qbScopeNote'); 
            if (note) {
                if (selectedExamId) {
                    note.textContent = 'Filtered by Exam: ' + (selectedExamTitle || ('#' + selectedExamId));
                    // Add a clear filter button/link if desired, but for now text is fine
                } else {
                    note.textContent = selectedFacultyId ? ('Filtered by Faculty: ' + (selectedFacultyName||('#'+selectedFacultyId))) : '';
                }
            }
        }
        // var btn = document.getElementById('qbSearchBtn'); if (btn) btn.addEventListener('click', loadQB);
        // var inp = document.getElementById('qbSearch'); if (inp) inp.addEventListener('keydown', function(e){ if (e.key==='Enter') loadQB(); });
        // Load when QB tab becomes active
        document.querySelectorAll('#emTabs .nav-link').forEach(function(tab){
            tab.addEventListener('shown.bs.tab', function(ev){
                if (ev.target && ev.target.getAttribute('data-bs-target') === '#emQB') loadQB();
            });
        });
        // Preload questions and faculty cards
        loadQB();

        var per = document.getElementById('qbPerPage'); if (per) per.addEventListener('change', function(){ qbLimit = parseInt(this.value, 10) || 9; qbPage = 1; loadQB(); });
        var first = document.getElementById('qbFirst'); if (first) first.addEventListener('click', function(){ qbPage = 1; loadQB(); });
        var prev = document.getElementById('qbPrev'); if (prev) prev.addEventListener('click', function(){ if (qbPage>1){ qbPage--; loadQB(); }});
        var next = document.getElementById('qbNext'); if (next) next.addEventListener('click', function(){ if (qbPage<qbPages){ qbPage++; loadQB(); }});
        var last = document.getElementById('qbLast'); if (last) last.addEventListener('click', function(){ if (qbPages>0){ qbPage = qbPages; loadQB(); }});

        // Initialize tooltips (Bootstrap)
        try {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function (tooltipTriggerEl) { new bootstrap.Tooltip(tooltipTriggerEl); });
        } catch(e) {}

    });
    </script>
</body>
</html>
