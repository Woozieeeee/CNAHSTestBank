<?php

// Enforce authentication and role with centralized middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'questions';


?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question Bank - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/summernote/dist/summernote-bs5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
</head>

<body class="faculty-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="hero-text">
                    <h1>Question Bank</h1>
                    <p class="lead">Create, manage, and organize examination questions</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#modal-add-question">
                        <i class="fas fa-plus-circle me-2"></i>Create Question
                    </button>
                    <button class="btn btn-outline-light" id="import-questions-btn">
                        <i class="fas fa-file-import me-2"></i>Import Questions
                    </button>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="card mb-4" style="border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 12px;">
            <div class="card-body py-3">
                <div class="input-group" style="max-width: 600px; margin: 0 auto;">
                    <span class="input-group-text bg-white border-end-0" style="border-radius: 10px 0 0 10px;">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" id="search-questions" class="form-control border-start-0 ps-0" placeholder="Search questions by text, exam, or course..." style="border-radius: 0 10px 10px 0;">
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Question Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card analytics-card" style="border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 12px rgba(0,0,0,0.08)'">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Total Questions</h6>
                                    <h3 class="mb-0" id="total-questions-count" style="font-weight: 700; font-size: 2rem; color: #667eea;">0</h3>
                                </div>
                                <div class="stat-icon" style="width: 56px; height: 56px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);">
                                    <i class="fas fa-question-circle" style="color: white; font-size: 24px;"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0" style="font-weight: 500;">
                                <i class="fas fa-arrow-up text-success me-1"></i> <span id="stat-week-count">0</span> added this week
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card" style="border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 12px rgba(0,0,0,0.08)'">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Multiple Choice</h6>
                                    <h3 class="mb-0" id="mc-questions-count" style="font-weight: 700; font-size: 2rem; color: #10b981;">0</h3>
                                </div>
                                <div class="stat-icon" style="width: 56px; height: 56px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">
                                    <i class="fas fa-list-ul" style="color: white; font-size: 24px;"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0" style="font-weight: 500;">
                                <i class="fas fa-percentage text-success me-1"></i> <span id="stat-mc-percent">0</span>% of total
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card" style="border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 12px rgba(0,0,0,0.08)'">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">True/False</h6>
                                    <h3 class="mb-0" id="tf-questions-count" style="font-weight: 700; font-size: 2rem; color: #3b82f6;">0</h3>
                                </div>
                                <div class="stat-icon" style="width: 56px; height: 56px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);">
                                    <i class="fas fa-check-circle" style="color: white; font-size: 24px;"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0" style="font-weight: 500;">
                                <i class="fas fa-percentage text-info me-1"></i> <span id="stat-tf-percent">0</span>% of total
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card" style="border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 12px rgba(0,0,0,0.08)'">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Essay</h6>
                                    <h3 class="mb-0" id="essay-questions-count" style="font-weight: 700; font-size: 2rem; color: #f59e0b;">0</h3>
                                </div>
                                <div class="stat-icon" style="width: 56px; height: 56px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);">
                                    <i class="fas fa-pen" style="color: white; font-size: 24px;"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0" style="font-weight: 500;">
                                <i class="fas fa-percentage text-warning me-1"></i> <span id="stat-essay-percent">0</span>% of total
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4" style="border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08);">
                <div class="card-header bg-white d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #f3f4f6; border-radius: 12px 12px 0 0; padding: 1.25rem 1.5rem;">
                    <div class="d-flex align-items-center">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                            <i class="fas fa-filter" style="color: white; font-size: 18px;"></i>
                        </div>
                        <h5 class="card-title mb-0" style="font-weight: 700; font-size: 1.1rem;">Filter Questions</h5>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary" id="clear-filters" style="border-radius: 8px;">
                        <i class="fas fa-times me-1"></i> Clear All
                    </button>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="filter-exam" class="form-label">Exam</label>
                            <select id="filter-exam" class="form-select select2">
                                <option value="">All Exams</option>
                                <!-- Will be populated dynamically -->
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="filter-type" class="form-label">Question Type</label>
                            <select id="filter-type" class="form-select select2">
                                <option value="">All Types</option>
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="true_false">True/False</option>
                                <option value="essay">Essay</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="filter-difficulty" class="form-label">Difficulty</label>
                            <select id="filter-difficulty" class="form-select select2">
                                <option value="">All Difficulties</option>
                                <option value="easy">Easy</option>
                                <option value="medium">Medium</option>
                                <option value="hard">Hard</option>
                                <option value="expert">Expert</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="button" class="btn btn-primary" id="apply-filters">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Questions Table -->
            <div class="card" style="border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08);">
                <div class="card-header bg-white d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #f3f4f6; border-radius: 12px 12px 0 0; padding: 1.25rem 1.5rem;">
                    <div class="d-flex align-items-center">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                            <i class="fas fa-table" style="color: white; font-size: 18px;"></i>
                        </div>
                        <h5 class="card-title mb-0" style="font-weight: 700; font-size: 1.1rem;">All Questions</h5>
                    </div>
                    <div class="badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 0.5rem 1rem; font-size: 0.9rem; font-weight: 600;" id="question-count-badge">0 questions</div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover m-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th width="30%">Question</th>
                                    <th>Type</th>
                                    <th>Exam</th>
                                    <th>Course</th>
                                    <th>Difficulty</th>
                                    <th>Attempts</th>
                                    <th>Avg Score</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="questions-table-body">
                                <!-- Questions will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <nav aria-label="Questions pagination">
                        <ul class="pagination justify-content-end mb-0" id="pagination">
                            <!-- Pagination will be generated dynamically -->
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </main>

    <!-- Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Add Question Modal -->
    <div class="modal fade" id="modal-add-question" tabindex="-1" aria-labelledby="modal-add-question-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-add-question-label">Add New Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <h6 class="text-primary mb-0"><i class="fas fa-question-circle me-2"></i>Questions &amp; Answers</h6>
                        <small class="text-muted">Use the same builder from the Create Exam modal to browse your bank or craft new multiple-choice items.</small>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <ul class="nav nav-pills" id="qb-question-tab-nav" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="qb-tab-question-bank" data-bs-toggle="pill" data-bs-target="#qb-question-bank-panel" type="button" role="tab">
                                        <i class="fas fa-database me-1"></i> Question Bank
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="qb-tab-custom-question" data-bs-toggle="pill" data-bs-target="#qb-custom-question-panel" type="button" role="tab">
                                        <i class="fas fa-edit me-1"></i> Custom Multiple Choice
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content border rounded-bottom shadow-sm p-3 bg-white" id="qb-question-tab-content">
                                <div class="tab-pane fade show active" id="qb-question-bank-panel" role="tabpanel">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                        <div class="flex-grow-1">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input type="text" class="form-control" id="qb-question-bank-search" placeholder="Search question text, topic, or tags">
                                            </div>
                                        </div>
                                        <div style="min-width: 160px;">
                                            <select class="form-select" id="qb-question-bank-difficulty">
                                                <option value="">All Difficulties</option>
                                                <option value="easy">Easy</option>
                                                <option value="medium">Medium</option>
                                                <option value="hard">Hard</option>
                                                <option value="expert">Expert</option>
                                            </select>
                                        </div>
                                        <button class="btn btn-outline-secondary" id="qb-question-bank-refresh">
                                            <i class="fas fa-sync-alt me-1"></i>Refresh
                                        </button>
                                    </div>

                                    <div class="table-responsive border rounded position-relative">
                                        <div class="loading-overlay d-none" id="qb-question-bank-loading">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <span class="mt-2 fw-semibold">Loading questions...</span>
                                        </div>
                                        <table class="table align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 5%"></th>
                                                    <th>Question</th>
                                                    <th style="width: 90px;">Difficulty</th>
                                                    <th style="width: 90px;">Points</th>
                                                    <th style="width: 70px;">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="qb-question-bank-table-body">
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-4">
                                                        <i class="fas fa-database fa-2x mb-2"></i>
                                                        <div>Use the controls above to load questions.</div>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="qb-custom-question-panel" role="tabpanel">
                                    <form id="add-question-form" class="p-3 border rounded bg-light-subtle">
                                        <input type="hidden" id="question-type" name="type" value="multiple_choice">

                                        <div class="mb-3">
                                            <label for="question-text" class="form-label">Question Stem <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="question-text" name="question_text" rows="3" placeholder="Enter the question prompt" required></textarea>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-md-6">
                                                <label for="difficulty" class="form-label">Difficulty</label>
                                                <select class="form-select" id="difficulty" name="difficulty">
                                                    <option value="easy" selected>Easy</option>
                                                    <option value="medium">Medium</option>
                                                    <option value="hard">Hard</option>
                                                    <option value="expert">Expert</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="points" class="form-label">Points</label>
                                                <input type="number" class="form-control" id="points" name="points" min="0.5" max="100" step="0.5" value="1">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="explanation" class="form-label">Explanation <small class="text-muted">(optional)</small></label>
                                            <textarea class="form-control" id="explanation" name="explanation" rows="2" placeholder="Provide rationale shown after grading (optional)"></textarea>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label">Answer Choices <span class="text-danger">*</span></label>
                                            <small class="text-muted d-block">Enter at least 2 choices and mark the correct answer.</small>
                                        </div>
                                        <div id="multiple-choice-options">
                                            <div id="qb-options-container" class="vstack gap-2">
                                                <!-- Option rows injected via JS to match exam modal builder -->
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 gap-2">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="qb-add-option-row">
                                                    <i class="fas fa-plus me-1"></i>Add Choice
                                                </button>
                                                <small class="text-muted">Minimum of 2 choices required</small>
                                            </div>
                                        </div>
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" id="is-public" name="is_public" checked>
                                            <label class="form-check-label" for="is-public">Make this question available to other faculty</label>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-header bg-light">
                                    <strong><i class="fas fa-lightbulb me-2"></i>Builder Tips</strong>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled small mb-0">
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Use the Question Bank tab to review existing items.</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Switch to Custom Multiple Choice to author new questions.</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Mark at least one option as the correct answer before saving.</li>
                                    </ul>
                                    <div class="alert alert-info mt-3 mb-0">
                                        <i class="fas fa-info-circle me-2"></i>Saved questions immediately appear in your main Question Bank list.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="save-question-btn">Save Question</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Questions Modal -->
    <div class="modal fade" id="modal-import-questions" tabindex="-1" aria-labelledby="modal-import-questions-label" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-import-questions-label">Import Questions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="import-questions-form">
                        <div class="mb-3">
                            <label for="import-format" class="form-label">Import Format</label>
                            <select class="form-select" id="import-format" name="format">
                                <option value="csv">CSV File</option>
                                <option value="xml">XML File</option>
                                <option value="json">JSON File</option>
                                <option value="qti">QTI Format</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="import-file" class="form-label">Select File</label>
                            <input class="form-control" type="file" id="import-file" name="import_file">
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="update-existing" name="update_existing">
                                <label class="form-check-label" for="update-existing">
                                    Update existing questions if question ID exists
                                </label>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>CSV Format Instructions</h6>
                            <p class="mb-1">Your CSV file should include the following columns:</p>
                            <ul class="mb-0">
                                <li>question_text (required)</li>
                                <li>type (multiple_choice, true_false, short_answer, essay)</li>
                                <li>options (for multiple choice, separate with |)</li>
                                <li>correct_answer</li>
                                <li>subject</li>
                                <li>topic</li>
                                <li>difficulty</li>
                                <li>points</li>
                                <li>explanation</li>
                            </ul>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="do-import-btn">Import</button>
                </div>
            </div>
        </div>
    </div>

    <!-- View Question Modal -->
    <div class="modal fade" id="modal-view-question" tabindex="-1" aria-labelledby="modal-view-question-label" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-view-question-label">Question Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="question-detail-content">
                    <!-- Question details will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-outline-primary" id="edit-btn">Edit Question</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/select2/dist/js/select2.full.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/node_modules/summernote/dist/summernote-bs5.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/notification.js"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
    <script src="/NewFolder/faculty/frontend/js/question_bank.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js"></script>
</body>

</html> 