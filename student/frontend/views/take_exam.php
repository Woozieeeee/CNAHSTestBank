<?php
// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Asset helper for cache-busting of CSS/JS
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$examId = isset($_GET['id']) ? htmlspecialchars((string)$_GET['id'], ENT_QUOTES, 'UTF-8') : '';
// Adaptive flow integration: accept optional flowId via query
$flowId = isset($_GET['flowId']) ? (int)$_GET['flowId'] : 0;
if ($examId === '') {
    http_response_code(400);
    echo 'Missing exam id';
    exit;
}
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Take Exam</title>
  <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet" />
  <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css">
  <meta name="color-scheme" content="light dark">
  <script>
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', savedTheme);
  </script>
  <link rel="stylesheet" href="<?= asset_url('/NewFolder/student/frontend/css/modern_exam.css') ?>">
  <!-- Adaptive UI styles -->
  <link rel="stylesheet" href="<?= asset_url('/NewFolder/student/frontend/css/adaptive.css') ?>">
</head>
<body class="bg-light-subtle">
  <?php include $basePath . '/navbar.php'; ?>
  <div class="navbar-spacer"></div>

  <header class="exam-header sticky-top bg-body shadow-sm">
    <div class="container-xxl d-flex align-items-center justify-content-between py-2">
      <div class="d-flex align-items-center gap-3">
        <div>
          <h1 class="h5 mb-0" id="examTitle">Loading exam...</h1>
          <small class="text-body-secondary" id="courseName"></small>
        </div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="text-end">
          <div class="small text-body-secondary">Time Remaining</div>
          <div class="h5 mb-0 fw-bold font-monospace"><span id="timer">--:--</span></div>
        </div>
        <button id="submitExamBtn" class="btn btn-success"><i class="fas fa-check-circle me-2"></i>Submit Exam</button>
      </div>
    </div>
  </header>

  <!-- Adaptive Flow Banner: populated by adaptive.js when flowId is present -->
  <div id="adaptiveBanner" class="container-xxl mt-3" style="display:none"></div>

  <!-- LOBBY INTERFACE -->
  <div id="examLobby" class="d-none text-center py-5">
      <div class="card shadow-sm mx-auto" style="max-width: 600px;">
          <div class="card-body p-5">
              <div class="mb-4">
                  <i class="fas fa-chalkboard-teacher fa-4x text-primary mb-3"></i>
                  <h2 id="lobbyTitle" class="card-title">Waiting Room</h2>
                  <p class="text-muted" id="lobbyMessage">Please wait for the instructor to start the exam.</p>
              </div>
              <div class="d-flex justify-content-center align-items-center mb-4">
                  <div class="spinner-border text-primary me-3" role="status">
                      <span class="visually-hidden">Loading...</span>
                  </div>
                  <span class="h5 mb-0">Status: <span id="lobbyStatus" class="fw-bold">Connected</span></span>
              </div>
              <div class="alert alert-info">
                  <i class="fas fa-info-circle me-2"></i>
                  Do not refresh or close this page. The exam will start automatically.
              </div>
          </div>
      </div>
  </div>

  <main class="container-xxl py-4" id="examInterface">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card shadow-sm question-card">
          <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h2 class="h6 mb-0 text-body-secondary">Question <span id="qIndex">-</span> of <span id="qTotal">-</span></h2>
            <button id="toggleReview" class="btn btn-sm btn-outline-warning"><i class="fas fa-flag me-1"></i> Mark for Review</button>
          </div>
          <div class="card-body p-4">
            <div id="questionContainer">
              <div class="lead" id="qText"></div>
              <div id="qOptions" class="mt-4"></div>
            </div>
          </div>
          <div class="card-footer bg-transparent d-flex justify-content-between align-items-center py-3">
             <button id="prevBtn" class="btn btn-outline-secondary" disabled><i class="fas fa-chevron-left me-2"></i> Previous</button>
             <button id="submitAnswerBtn" class="btn btn-primary" disabled>Submit Answer <i class="fas fa-paper-plane ms-2"></i></button>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="progress-panel sticky-top">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 mb-0">Progress</h3>
                <div class="small text-body-secondary"><span id="answeredCount">0</span>/<span id="qTotalProgress">-</span> answered</div>
              </div>
              <div class="progress mb-3" style="height: 8px;">
                <div id="progressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%"></div>
              </div>
              <h3 class="h6 mt-4 mb-2">Question Grid</h3>
              <div class="question-grid d-flex flex-wrap gap-2" id="qGrid"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php include $basePath . '/footer.php'; ?>

  <script>
    window.__EXAM_ID__ = '<?php echo $examId; ?>';
    window.__FLOW_ID__ = <?php echo (int)$flowId; ?>;
  </script>
  <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
  <script src="<?= asset_url('/NewFolder/student/frontend/js/exam_guards.js') ?>"></script>
  <script src="<?= asset_url('/NewFolder/student/frontend/js/adaptive.js') ?>"></script>
  <script src="<?= asset_url('/NewFolder/student/frontend/js/take_exam.js') ?>"></script>
</body>
</html>
