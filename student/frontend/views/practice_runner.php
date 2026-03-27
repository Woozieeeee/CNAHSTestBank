<?php
// student/frontend/views/practice_runner.php
// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$sessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Practice Runner</title>
  <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css?v=<?= filemtime('/NewFolder/student/frontend/css/main-content.css') ?>">
  <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
  <script>
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', savedTheme);
  </script>
  <style>
    /* Full-width overrides */
    .main-content { max-width: 100% !important; margin-left: 0 !important; width: 100% !important; }
    .content-body .container-fluid { padding-left: 0; padding-right: 0; }
    /* Question/choices visuals */
    .question-card { border-radius: 12px; }
    .choice { width: 100%; border: 1px solid var(--bs-border-color); border-radius: 8px; padding: .75rem 1rem; cursor: pointer; }
    .choice:hover { background: var(--bs-secondary-bg); }
    .choice.selected { border-color: var(--bs-primary); background: var(--bs-primary-bg-subtle); }
    /* tighter vertical rhythm between choices */
    #qChoices .choice + .choice{ margin-top: .5rem; }
    .sticky-header { position: sticky; top: 0; z-index: 3; background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color); }
    .sticky-header .container-fluid{ padding-left: 1rem; padding-right: 1rem; }
    .timer { font-variant-numeric: tabular-nums; }
    .pill { padding: .25rem .5rem; border-radius: .5rem; font-size: .75rem; border: 1px solid var(--bs-border-color); color: var(--bs-gray-700); background: var(--bs-body-bg); }
  </style>
</head>
<body class="student-dashboard" data-sidebar-default="collapsed">
  <?php include $basePath . '/navbar.php'; ?>
  <main id="mainContent" class="main-content">
    <!-- Original runner header (no sidebar) -->
    <div class="sticky-header">
      <div class="container-fluid py-2">
        <div class="d-flex align-items-center">
          <div class="me-2 d-flex align-items-center gap-2">
            <a href="/NewFolder/student/frontend/views/resources.php" class="btn btn-sm btn-outline-secondary" id="btnExit" title="Back"><i class="fas fa-arrow-left"></i></a>
            <div class="text-start">
              <div class="fw-semibold" id="headerTitle">Practice Quiz</div>
              <div class="small text-muted" id="headerSubtitle">—</div>
            </div>
          </div>
          <div class="flex-grow-1 text-center">
            <div class="small text-muted">Time Remaining</div>
            <div class="fw-semibold" id="headerTimer">—:—</div>
          </div>
          <div class="ms-2 d-flex align-items-center gap-2">
            <span class="pill" id="badgeType">MC</span>
            <span class="pill" id="badgeCount">0/0</span>
            <span class="pill timer d-none" id="badgeTimer">Untimed</span>
            <button class="btn btn-primary btn-sm d-none" id="btnSubmit"><i class="fas fa-paper-plane me-1"></i> Submit</button>
          </div>
        </div>
      </div>
    </div>
    <div class="content-body">
      <div class="container-fluid py-3">
        <div id="runnerAlert" class="alert alert-warning d-none" role="alert"></div>
        <div class="row g-3">
          <!-- Left: Question card -->
          <div id="leftCol" class="col-12 col-lg-8 col-xl-8">
            <div id="qContainer" class="card question-card">
              <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                  <div class="small text-muted" id="qMeta">Question</div>
                  <div class="ms-auto">
                    <button id="btnFlag" class="btn btn-sm btn-warning-subtle border text-warning"><i class="fas fa-flag me-1"></i> Mark for Review</button>
                  </div>
                </div>
                <hr class="my-2">
                <h5 id="qStem" class="mb-3">Loading…</h5>
                <div id="qChoices" class="v-stack gap-2"></div>
                <div id="qSa" class="d-none">
                  <input type="text" class="form-control" id="qSaInput" placeholder="Type your answer">
                </div>
                <div class="d-flex justify-content-end mt-3 pt-2 border-top">
                  <button class="btn btn-success" id="btnSubmitAnswer"><i class="fas fa-paper-plane me-1"></i> Submit Answer</button>
                </div>
              </div>
            </div>
          </div>
          <!-- Right: Sidebar (Progress + Grid) -->
          <div class="col-12 col-lg-4 col-xl-4">
            <div class="card">
              <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                  <div class="fw-semibold">Progress</div>
                  <div class="small text-muted ms-auto" id="progressLabel">0/0 answered</div>
                </div>
                <div class="progress mb-3" style="height:10px;">
                  <div id="progressBar" class="progress-bar bg-success" role="progressbar" style="width:0%"></div>
                </div>
                <div class="d-flex align-items-center mb-2">
                  <div class="fw-semibold">Question Grid</div>
                </div>
                <div id="qGrid" class="">
                  <div id="qGridContainer" class="d-flex flex-wrap gap-2"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <script>window.PRACTICE_SESSION_ID = <?php echo json_encode($sessionId); ?>;</script>
  <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
  <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
  <script src="/NewFolder/student/frontend/js/notification.js"></script>
  <?php include $basePath . '/footer.php'; ?>
  <script src="/NewFolder/student/frontend/js/practice_runner.js"></script>
</body>
</html>
