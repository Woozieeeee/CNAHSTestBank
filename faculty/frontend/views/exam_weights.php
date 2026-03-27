<?php
/**
 * Faculty Exam Weight Management Page
 * Allows faculty to set and manage exam weights for grade computation
 */

session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header('Location: ../../login.php');
    exit;
}

$pageTitle = 'Exam Weight Management';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Faculty Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/faculty.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
    
    <style>
        .weight-card {
            transition: all 0.3s ease;
            border-left: 4px solid #0d6efd;
        }
        
        .weight-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .weight-badge {
            font-size: 1.2rem;
            padding: 0.5rem 1rem;
        }
        
        .progress-weight {
            height: 30px;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .category-badge {
            font-size: 0.85rem;
            padding: 0.25rem 0.75rem;
        }
        
        .exam-item {
            transition: background-color 0.2s;
        }
        
        .exam-item:hover {
            background-color: #f8f9fa;
        }
        
        .weight-complete {
            border-left-color: #198754;
        }
        
        .weight-incomplete {
            border-left-color: #ffc107;
        }
        
        .weight-over {
            border-left-color: #dc3545;
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include '../components/sidebar.php'; ?>
    
    <div class="main-content">
        <!-- Include Header -->
        <?php include '../components/header.php'; ?>
        
        <div class="container-fluid p-4">
            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">
                                <i class="fas fa-balance-scale text-primary me-2"></i>
                                Exam Weight Management
                            </h2>
                            <p class="text-muted mb-0">Set and manage exam weights for automatic grade computation</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWeightModal">
                            <i class="fas fa-plus me-2"></i>Set Exam Weight
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Course Filter -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-book"></i>
                        </span>
                        <select class="form-select" id="courseFilter">
                            <option value="">Loading courses...</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-outline-secondary" onclick="loadWeightSummary()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                </div>
            </div>
            
            <!-- Weight Summary Cards -->
            <div class="row mb-4" id="summaryCards">
                <!-- Will be populated by JavaScript -->
            </div>
            
            <!-- Exam Weights Table -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>
                        Exam Weights
                        <span id="selectedCourseName" class="text-muted"></span>
                    </h5>
                </div>
                <div class="card-body">
                    <div id="weightsTableContainer">
                        <div class="text-center py-5">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Select a course to view exam weights</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add/Edit Weight Modal -->
    <div class="modal fade" id="addWeightModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-balance-scale me-2"></i>
                        <span id="modalTitle">Set Exam Weight</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="weightForm">
                        <input type="hidden" id="weightId" name="weight_id">
                        <input type="hidden" id="isEdit" name="is_edit" value="0">
                        
                        <div class="mb-3">
                            <label for="weightCourse" class="form-label">Course <span class="text-danger">*</span></label>
                            <select class="form-select" id="weightCourse" name="course" required>
                                <option value="">Select Course</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="weightExam" class="form-label">Exam <span class="text-danger">*</span></label>
                            <select class="form-select" id="weightExam" name="exam_id" required>
                                <option value="">Select Course First</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="weightCategory" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="weightCategory" name="category" required>
                                <option value="quiz">Quiz</option>
                                <option value="midterm">Midterm</option>
                                <option value="final">Final</option>
                                <option value="project">Project</option>
                                <option value="assignment">Assignment</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="weightValue" class="form-label">Weight (%) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="weightValue" name="weight" 
                                   min="0" max="100" step="0.01" required>
                            <div class="form-text">Enter percentage (0-100)</div>
                        </div>
                        
                        <div class="alert alert-info" id="weightInfo" style="display: none;">
                            <i class="fas fa-info-circle me-2"></i>
                            <span id="weightInfoText"></span>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveWeight()">
                        <i class="fas fa-save me-2"></i>Save Weight
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../js/exam_weights.js"></script>
</body>
</html>
