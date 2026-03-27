<?php
// Session handled by auth_middleware

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Asset helper for cache-busting of CSS/JS
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/includes/asset.php';

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$setId = isset($_GET['set_id']) ? htmlspecialchars((string)$_GET['set_id'], ENT_QUOTES, 'UTF-8') : '';
$mode = isset($_GET['mode']) ? htmlspecialchars((string)$_GET['mode'], ENT_QUOTES, 'UTF-8') : 'flashcards';

if ($setId === '') {
    http_response_code(400);
    echo 'Missing practice set ID';
    exit;
}

// Validate mode
$allowedModes = ['flashcards', 'mcq', 'true_false', 'short_answer'];
if (!in_array($mode, $allowedModes)) {
    $mode = 'flashcards';
}
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Practice Quiz</title>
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
  
  <style>
    /* Spacer to prevent content merging under fixed navbar */
    .navbar-spacer { height: var(--header-height, 60px); }
    /* Remove white gap between navbar and header */
    body {
      margin: 0;
      padding: 0;
    }
    
    /* Practice-specific styling */
    .practice-header {
      background: linear-gradient(135deg, #059669 0%, #10b981 100%);
      color: white;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      position: sticky;
      top: var(--header-height, 60px);
      z-index: 1020;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }
    
    .practice-header .btn-outline-secondary {
      border-color: rgba(255, 255, 255, 0.3);
      color: #2b2b2b;
    }
    
    .practice-header .btn-outline-secondary:hover {
      background-color: rgba(43, 43, 43, 0.1);
      border-color: rgba(43, 43, 43, 0.5);
    }
    
    .flashcard {
      width: 100%;
      height: 400px;
      cursor: pointer;
      perspective: 1000px;
      margin: 0 auto;
      position: relative;
    }
    
    .flashcard-inner {
      position: relative;
      width: 100%;
      height: 100%;
      text-align: center;
      transition: transform 0.8s;
      transform-style: preserve-3d;
      border-radius: 1.25rem;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
    }
    
    .flashcard.flipped .flashcard-inner {
      transform: rotateY(180deg);
    }
    
    .flashcard-front, .flashcard-back {
      position: absolute;
      width: 100%;
      height: 100%;
      -webkit-backface-visibility: hidden;
      backface-visibility: hidden;
      border-radius: 1.25rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 2.5rem;
      text-align: center;
      overflow: hidden;
      border: 2px solid rgba(255, 255, 255, 0.1);
    }
    
    .flashcard-front {
      background: linear-gradient(135deg, #059669 0%, #10b981 100%);
      color: white;
      z-index: 2;
    }
    
    .flashcard-back {
      background: linear-gradient(135deg, #0f766e 0%, #059669 100%);
      color: white;
      transform: rotateY(180deg);
      z-index: 1;
    }
    
    .flashcard-front::before,
    .flashcard-back::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 50%, rgba(255,255,255,0.05) 100%);
      pointer-events: none;
    }
    
    .flashcard-content {
      position: relative;
      z-index: 10;
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }
    
    .flashcard-text {
      font-size: 1.75rem;
      font-weight: 700;
      margin: 0;
      line-height: 1.3;
      word-wrap: break-word;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
      letter-spacing: -0.02em;
      max-width: 100%;
      text-align: center;
    }
    
    .flashcard-hint {
      position: absolute;
      bottom: 1.5rem;
      left: 50%;
      transform: translateX(-50%);
      background: rgba(255, 255, 255, 0.25);
      padding: 0.5rem 1rem;
      border-radius: 1.5rem;
      font-size: 0.8rem;
      font-weight: 600;
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.3);
      display: flex;
      align-items: center;
      gap: 0.4rem;
      z-index: 15;
      transition: all 0.3s ease;
      opacity: 0.9;
      pointer-events: none;
    }
    
    .flashcard:hover .flashcard-inner {
      box-shadow: 0 12px 40px rgba(0, 0, 0, 0.2);
    }
    
    .mt{
      margin-top:-11px;
    }

    .mt1{
      margin-bottom: 15px;
    }
    /* Responsive adjustments */
    @media (max-width: 768px) {
      .flashcard {
        height: 320px;
      }
      
      .flashcard-text {
        font-size: 1.4rem;
      }
      
      .flashcard-front, .flashcard-back {
        padding: 2rem;
      }
    }
    
    .quiz-option {
      padding: 1rem 1.25rem;
      border: 2px solid var(--bs-border-color);
      border-radius: 0.5rem;
      margin-bottom: 0.75rem;
      cursor: pointer;
      transition: all 0.15s ease-in-out;
    }
    
    .quiz-option:hover {
      background-color: var(--bs-secondary-bg);
      border-color: var(--bs-primary);
    }
    
    .quiz-option.selected {
      background-color: var(--bs-primary-bg-subtle);
      border-color: var(--bs-primary);
      color: var(--bs-primary);
    }
    
    .quiz-option.correct {
      background-color: var(--bs-success-bg-subtle);
      border-color: var(--bs-success);
      color: var(--bs-success);
    }
    
    .quiz-option.incorrect {
      background-color: var(--bs-danger-bg-subtle);
      border-color: var(--bs-danger);
      color: var(--bs-danger);
    }
    
    .short-answer-input {
      min-height: 120px;
      resize: vertical;
    }
    
    .mode-badge {
      font-size: 0.75rem;
      padding: 0.25rem 0.5rem;
    }
  </style>
</head>
<body class="bg-light-subtle">
  <?php include $basePath . '/navbar.php'; ?>
  <div class="navbar-spacer"></div>

  <header class="exam-header practice-header sticky-top shadow-sm">
    <div class="container-xxl d-flex align-items-center justify-content-between py-2 mt">
      <div class="d-flex align-items-center gap-3">
        <a href="/NewFolder/student/frontend/views/resources.php?tab=practice" class="btn btn-sm btn-outline-secondary border-0">
          <i class="fas fa-arrow-left fa-fw"></i>
        </a>
        <div>
          <h1 class="h5 mb-0" id="practiceTitle">Loading practice set...</h1>
          <div class="d-flex align-items-center gap-2">
            <small class="text-body-secondary" id="practiceCategory"></small>
            <span class="badge mode-badge bg-dark" id="practiceMode"><?= ucfirst(str_replace('_', ' ', $mode)) ?></span>
          </div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="text-end">
          <div class="small text-body-secondary">Session Time</div>
          <div class="h5 mb-0 fw-bold font-monospace"><span id="timer">00:00</span></div>
        </div>
        <button id="finishPracticeBtn" class="btn btn-success" style="display:none;"><i class="fas fa-check-circle me-2"></i>Finish Practice</button>
      </div>
    </div>
  </header>

  <main class="container-xxl py-4">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card shadow-sm question-card">
          <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h2 class="h6 mb-0 text-body-secondary">
              <span id="currentMode">Flashcard</span> <span id="termIndex">-</span> of <span id="termTotal">-</span>
            </h2>
            <div class="d-flex gap-2">
              <button id="toggleKnown" class="btn btn-sm btn-outline-success" style="display:none;">
                <i class="fas fa-check me-1"></i> I Know This
              </button>
              <button id="toggleDifficult" class="btn btn-sm btn-outline-warning" style="display:none;">
                <i class="fas fa-flag me-1"></i> Mark Difficult
              </button>
            </div>
          </div>
          <div class="card-body p-4">
            <div id="practiceContainer">
              <!-- Flashcard Mode -->
              <div id="flashcardMode" style="display:none;">
                <div class="flashcard" id="flashcard">
                  <div class="flashcard-inner">
                    <div class="flashcard-front">
                      <div class="flashcard-content">
                        <div class="flashcard-text" id="flashcardTerm"></div>
                      </div>
                      <div class="flashcard-hint" id="flashcardHint">✨ Click to reveal definition</div>
                    </div>
                    <div class="flashcard-back">
                      <div class="flashcard-content">
                        <div class="flashcard-text" id="flashcardDefinition"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Quiz Mode (MCQ, True/False, Short Answer) -->
              <div id="quizMode" style="display:none;">
                <div class="lead mb-4" id="quizQuestion"></div>
                <div id="quizOptions"></div>
                <div id="shortAnswerContainer" style="display:none;">
                  <textarea id="shortAnswerInput" class="form-control short-answer-input" placeholder="Type your answer here..."></textarea>
                </div>
                <div id="feedbackContainer" class="mt-3" style="display:none;">
                  <div class="alert" id="feedbackAlert">
                    <div id="feedbackText"></div>
                    <div id="correctAnswer" class="mt-2" style="display:none;">
                      <strong>Correct answer:</strong> <span id="correctAnswerText"></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer bg-transparent d-flex justify-content-between align-items-center py-3 mt1">
             <button id="prevBtn" class="btn btn-outline-secondary" disabled>
               <i class="fas fa-chevron-left me-2"></i> Previous
             </button>
             <div class="d-flex gap-2">
               <button id="flipBtn" class="btn btn-outline-primary" style="display:none;">
                 <i class="fas fa-sync-alt me-1"></i> Flip Card
               </button>
               <button id="submitAnswerBtn" class="btn btn-primary" style="display:none;">
                 Submit Answer <i class="fas fa-paper-plane ms-2"></i>
               </button>
               <button id="nextBtn" class="btn btn-primary">
                 Next <i class="fas fa-chevron-right ms-2"></i>
               </button>
             </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="progress-panel sticky-top">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 mb-0">Progress</h3>
                <div class="small text-body-secondary">
                  <span id="completedCount">0</span>/<span id="termTotalProgress">-</span> completed
                </div>
              </div>
              <div class="progress mb-3" style="height: 8px;">
                <div id="progressBar" class="progress-bar bg-warning" role="progressbar" style="width: 0%"></div>
              </div>
              
              <h3 class="h6 mt-4 mb-2">Terms Grid</h3>
              <div class="question-grid d-flex flex-wrap gap-2" id="termsGrid"></div>
              
              <div class="mt-4">
                <h3 class="h6 mb-2">Statistics</h3>
                <div class="row g-2 text-center">
                  <div class="col-4">
                    <div class="small text-success">Known</div>
                    <div class="fw-bold" id="knownCount">0</div>
                  </div>
                  <div class="col-4">
                    <div class="small text-warning">Difficult</div>
                    <div class="fw-bold" id="difficultCount">0</div>
                  </div>
                  <div class="col-4">
                    <div class="small text-primary">Score</div>
                    <div class="fw-bold" id="currentScore">-</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php include $basePath . '/footer.php'; ?>

  <script>
    window.__PRACTICE_SET_ID__ = '<?php echo $setId; ?>';
    window.__PRACTICE_MODE__ = '<?php echo $mode; ?>';
  </script>
  <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
  <script src="/NewFolder/student/frontend/js/practice_quiz.js"></script>
</body>
</html>
