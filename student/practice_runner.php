<?php
/**
 * Practice Quiz Runner
 * Displays and handles the actual practice quiz interface
 */

// Session management
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('user_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/NewFolder',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Check authentication
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'student') {
    header('Location: /NewFolder/login.php');
    exit;
}

$session_id = $_GET['session_id'] ?? '';
if (!$session_id) {
    header('Location: /NewFolder/student/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Practice Quiz - CNAHS Test Bank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .quiz-container { max-width: 900px; margin: 0 auto; padding: 20px; }
        .quiz-header { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .quiz-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .question-number { background: linear-gradient(45deg, #667eea, #764ba2); color: white; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .choice-btn { border: 2px solid #e9ecef; border-radius: 10px; padding: 15px; margin-bottom: 10px; background: white; transition: all 0.3s; }
        .choice-btn:hover { border-color: #667eea; background: #f8f9ff; }
        .choice-btn.selected { border-color: #667eea; background: #667eea; color: white; }
        .choice-btn.correct { border-color: #28a745; background: #28a745; color: white; }
        .choice-btn.incorrect { border-color: #dc3545; background: #dc3545; color: white; }
        .timer { background: linear-gradient(45deg, #ff6b6b, #ee5a24); color: white; border-radius: 25px; padding: 8px 16px; font-weight: bold; }
        .progress-ring { transform: rotate(-90deg); }
        .progress-ring-circle { transition: stroke-dashoffset 0.35s; transform-origin: 50% 50%; }
        .quiz-navigation { position: sticky; bottom: 20px; background: white; border-radius: 15px; padding: 15px; box-shadow: 0 -4px 15px rgba(0,0,0,0.1); }
        .tf-buttons .btn { min-width: 120px; margin: 0 10px; }
        .sa-input { border: 2px solid #e9ecef; border-radius: 10px; padding: 15px; font-size: 16px; }
        .sa-input:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
    </style>
</head>
<body>
    <div class="quiz-container">
        <!-- Quiz Header -->
        <div class="quiz-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h4 class="mb-1" id="quizTitle">Loading Quiz...</h4>
                    <small class="text-muted" id="quizInfo">Preparing questions...</small>
                </div>
                <div class="col-md-6 text-end">
                    <div class="d-flex align-items-center justify-content-end gap-3">
                        <div id="timerDisplay" class="timer" style="display: none;">
                            <i class="fas fa-clock me-1"></i>
                            <span id="timerText">00:00</span>
                        </div>
                        <div id="questionTimer" class="timer" style="display: none;">
                            <i class="fas fa-stopwatch me-1"></i>
                            <span id="questionTimerText">00:00</span>
                        </div>
                        <button class="btn btn-outline-secondary btn-sm" id="exitQuiz">
                            <i class="fas fa-times me-1"></i> Exit
                        </button>
                    </div>
                </div>
            </div>
            <div class="progress mt-3" style="height: 8px;">
                <div class="progress-bar bg-gradient" id="progressBar" style="width: 0%"></div>
            </div>
        </div>

        <!-- Quiz Content -->
        <div class="quiz-card" id="quizContent">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading your practice quiz...</p>
            </div>
        </div>

        <!-- Quiz Navigation -->
        <div class="quiz-navigation" id="quizNavigation" style="display: none;">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted">Question</span>
                        <span class="fw-bold" id="currentQuestion">1</span>
                        <span class="text-muted">of</span>
                        <span class="fw-bold" id="totalQuestions">10</span>
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <div class="btn-group" role="group">
                        <button class="btn btn-outline-secondary" id="prevBtn" disabled>
                            <i class="fas fa-chevron-left me-1"></i> Previous
                        </button>
                        <button class="btn btn-primary" id="nextBtn">
                            Next <i class="fas fa-chevron-right ms-1"></i>
                        </button>
                        <button class="btn btn-success" id="submitBtn" style="display: none;">
                            <i class="fas fa-check me-1"></i> Submit Quiz
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Modal -->
    <div class="modal fade" id="resultsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-chart-line me-2"></i>
                        Quiz Results
                    </h5>
                </div>
                <div class="modal-body" id="resultsContent">
                    <!-- Results will be populated here -->
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="window.location.href='/NewFolder/student/dashboard.php'">
                        <i class="fas fa-home me-1"></i> Dashboard
                    </button>
                    <button class="btn btn-primary" id="retryQuiz">
                        <i class="fas fa-redo me-1"></i> Try Again
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script>
    <script>
        const sessionId = '<?php echo htmlspecialchars($session_id); ?>';
        const API = {
            session: '/NewFolder/student/backend/api/practice_sessions.php',
            answers: '/NewFolder/student/backend/api/practice_answers.php'
        };
    </script>
    <script src="/NewFolder/student/frontend/js/practice_runner.js?v=<?php echo time(); ?>"></script>
</body>
</html>
