<?php
session_name('user_session');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

if (empty($_GET['exam_id'])) {
    header('Location: /NewFolder/student/frontend/views/exams.php');
    exit;
}
$examId = htmlspecialchars($_GET['exam_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Exam</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .exam-header { background: #fff; border-bottom: 1px solid #dee2e6; padding: 1rem 0; margin-bottom: 2rem; }
        .question-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(40px, 1fr)); gap: 0.5rem; }
        .question-btn { width: 100%; aspect-ratio: 1; display: flex; align-items: center; justify-content: center; border: 1px solid #dee2e6; border-radius: 4px; background: #fff; cursor: pointer; }
        .question-btn.active { background-color: #0d6efd; color: #fff; border-color: #0d6efd; }
        .question-btn.answered { background-color: #198754; color: #fff; border-color: #198754; }
        .timer-box { font-size: 1.5rem; font-weight: bold; font-family: monospace; }
        .exam-active-no-select { user-select: none; }
    </style>
</head>
<body class="exam-active-no-select">
    <div class="exam-header sticky-top">
        <div class="container-fluid px-4">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <h4 id="examTitle" class="mb-0">Loading...</h4>
                    <small id="courseName" class="text-muted"></small>
                </div>
                <div class="col-md-4 text-center">
                    <div id="timer" class="timer-box text-primary">--:--:--</div>
                </div>
                <div class="col-md-4 text-end">
                    <button id="submitExamBtn" class="btn btn-danger" style="visibility: hidden;">Submit Exam</button>
                    <a href="/NewFolder/student/frontend/views/exams.php" id="examBackLink" class="btn btn-outline-secondary ms-2">Exit</a>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

    <div class="container-fluid px-4">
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

        <!-- EXAM INTERFACE -->
        <div id="examInterface" class="d-none">
            <div class="row">
                <div class="col-md-3">
                    <div class="card mb-3 progress-panel">
                    <div class="card-header">Progress</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Answered:</span>
                            <span><span id="answeredCount">0</span> / <span id="qTotalProgress">0</span></span>
                        </div>
                        <div class="progress mb-3">
                            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                        </div>
                        <div id="questionGrid" class="question-grid"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div id="questionContainer" class="card">
                    <div class="card-body">
                        <h5 class="card-title">Question <span id="currentQNum">1</span></h5>
                        <div id="questionText" class="mb-4"></div>
                        <div id="optionsContainer"></div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <button id="prevBtn" class="btn btn-secondary">Previous</button>
                        <button id="nextBtn" class="btn btn-primary">Next</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.__EXAM_ID__ = <?= json_encode($examId) ?>;
    </script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/student/frontend/js/exam_guards.js"></script>
    <script src="/NewFolder/student/frontend/js/take_exam.js"></script>
</body>
</html>