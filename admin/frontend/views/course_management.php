<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'course_management';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <script>const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses & Enrollment - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    <style>
        .swal2-confirm { background-color: #6b7280 !important; border: none !important; }
        .swal2-styled.swal2-confirm { color: #fff !important; }
        .card-clean { border: 1px solid var(--highlight-border-color) !important; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.06); background: var(--card-bg, #f8f9fa); }
        .list-hover .list-group-item { cursor: pointer; }
        .list-hover .list-group-item:hover { background: #f1f5f9; }
        .tab-pane-body { min-height: 320px; }

        /* Sections list design aligned with User Management */
        .section-directory-table .list-group-item {
            border: 1px solid var(--highlight-border-color);
            padding: 0.75rem 1rem;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            background-color: #f2f4f7;
        }
        .section-directory-table .list-group-item + .list-group-item { border-top: 1px solid var(--highlight-border-color); }
        .section-directory-table .list-group-item .fw-semibold + small { display: block; }
        .section-directory-table .badge { border-radius: 999px; }
        html[data-bs-theme="dark"] .section-directory-table .list-group-item { background-color: rgba(31, 33, 40, 0.92); border-color: var(--highlight-border-color); color: #e5e7eb; }
        html[data-bs-theme="dark"] .section-directory-table .list-group-item + .list-group-item { border-top-color: var(--highlight-border-color); }

        /* Active section state: light & dark modes */
        .section-directory-table .list-group-item.active {
            background: rgba(0, 0, 0, 0.25);
            border: 1px solid var(--highlight-border-color);
            color: inherit;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .section-directory-table .list-group-item.active .fw-semibold { font-weight: 600; }
        .section-directory-table .list-group-item.active small { color: #6b7280; }
        html[data-bs-theme="dark"] .section-directory-table .list-group-item.active {
            background: rgba(16,185,129, 0.22);
            border-color: var(--highlight-border-color);
            color: #f9fafb;
            box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        }
        html[data-bs-theme="dark"] .section-directory-table .list-group-item.active small { color: #cbd5e1; }

        /* Course nav tabs (matching User Management main nav style) */
        .course-nav-tabs { background: #eef2f7; border-radius: 999px; padding: 0.35rem 0.5rem; gap: 0.25rem; display: inline-flex; border: 1px solid #000000 !important; }
        .course-nav-tab {
            padding: 0.5rem 1rem;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.9rem;
            color: #4b5563;
            background: transparent;
            border: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .course-nav-tab:hover { background: rgba(0,0,0,0.05); color: #374151; }
        .course-nav-tab.active { background: #6b7280; color: #fff; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2); }
        .course-nav-tab .badge { background: rgba(107,114,128,0.15); color: #374151; font-size: 0.7rem; margin-left: 0.25rem; }
        .course-nav-tab.active .badge { background: rgba(255, 255, 255, 0.3); color: #fff; }
        html[data-bs-theme="dark"] .course-nav-tabs { background: rgba(75,85,99,0.25); border: 1px solid #198754 !important; }
        html[data-bs-theme="dark"] .course-nav-tab { color: #e5e7eb; }
        html[data-bs-theme="dark"] .course-nav-tab:hover { background: rgba(75,85,99,0.35); color: #fff; }
        html[data-bs-theme="dark"] .course-nav-tab.active { background: #198754; color: #fff; }
        html[data-bs-theme="dark"] .course-nav-tab .badge { background: rgba(255,255,255,0.15); color: #cbd5e1; }

        /* Pane lists align with section directory visuals */
        .course-pane-list .list-group-item {
            border: none;
            border-bottom: 1px solid #e5e7eb;
            padding: 0.65rem 0.9rem;
            border-radius: 0;
            margin: 0;
            background-color: rgba(255, 255, 255, 0.92);
            transition: background-color .15s ease;
        }
        .course-pane-list .list-group-item:first-child { border-top: 1px solid #e5e7eb; }
        .course-pane-list .list-group-item:hover { background-color: #f9fafb; }
        html[data-bs-theme="dark"] .course-pane-list .list-group-item { background-color: rgba(31,33,40,0.92); border-bottom: 1px solid rgba(255,255,255,0.12); color: #e5e7eb; }
        html[data-bs-theme="dark"] .course-pane-list .list-group-item:first-child { border-top: 1px solid rgba(255,255,255,0.12); }
        html[data-bs-theme="dark"] .course-pane-list .list-group-item:hover { background-color: rgba(55,57,64,0.92); }

        /* Member cards (students/instructors) */
        .member-card { background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.20); border-radius: 12px; padding: 10px; }
        html[data-bs-theme="dark"] .member-card { background: rgba(16,185,129,0.14); border-color: rgba(16,185,129,0.35); }
        .avatar-chip { width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }
        .student-avatar { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; border: 1px solid rgba(255,255,255,0.35); }
        html[data-bs-theme="dark"] .student-avatar { background: #16a34a; }
        .instructor-card { background: rgba(139,92,246,0.10); border: 1px solid rgba(139,92,246,0.25); border-radius: 12px; padding: 12px; }
        html[data-bs-theme="dark"] .instructor-card { background: rgba(139,92,246,0.18); border-color: rgba(139,92,246,0.35); }
        .instructor-avatar { background: #8b5cf6; color: #fff; }
        html[data-bs-theme="dark"] .instructor-avatar { background: #7c3aed; }
        .badge-instructor { background: rgba(139,92,246,0.18); border: 1px solid rgba(139,92,246,0.28); color: #6d28d9; }
        html[data-bs-theme="dark"] .badge-instructor { background: rgba(139,92,246,0.25); border-color: rgba(139,92,246,0.38); color: #c4b5fd; }

        /* Extend tint across status and action cells without layout changes */
        /* Ensure tint spans entire row across all cells */
        #enrollmentTable tr.student-row > td { background: rgba(16,185,129,0.08) !important; border-top: 1px solid var(--highlight-border-color); border-bottom: 1px solid var(--highlight-border-color); }
        #enrollmentTable tr.student-row > td:first-child { border-left: 1px solid var(--highlight-border-color); border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        #enrollmentTable tr.student-row > td:last-child { border-right: 1px solid var(--highlight-border-color); border-top-right-radius: 12px; border-bottom-right-radius: 12px; }
        html[data-bs-theme="dark"] #enrollmentTable tr.student-row > td { background: rgba(16,185,129,0.14) !important; border-color: var(--highlight-border-color); }
        /* Avoid double tint inside the first cell */
        .student-row .member-card { background: transparent; border-color: transparent; padding: 0; }
        
        /* Subjects Table Borders */
        #subjectsTable {
            border: 1px solid var(--highlight-border-color) !important;
        }
        #subjectsTable th, #subjectsTable td {
            border-color: var(--highlight-border-color) !important;
        }

        /* Custom Styling for Section Search Bar and Plus Button */
        #sectionSearch,
        .input-group:has(#sectionSearch) .input-group-text,
        #addSectionBtn {
            border-color: #000000 !important;
        }

        html[data-bs-theme="dark"] #sectionSearch,
        html[data-bs-theme="dark"] .input-group:has(#sectionSearch) .input-group-text,
        html[data-bs-theme="dark"] #addSectionBtn {
            border-color: #198754 !important;
        }

        /* Assign Subject Button Dark Mode Styling */
        html[data-bs-theme="dark"] #addSubjectBtn {
            background-color: #2b3035 !important;
            border-color: #198754 !important;
            color: #198754 !important;
        }
        html[data-bs-theme="dark"] #addSubjectBtn:hover {
            background-color: #198754 !important;
            color: #fff !important;
        }

        /* Card Header Bottom Border */
        .card-header {
            border-bottom: 1px solid #000000 !important;
        }
        html[data-bs-theme="dark"] .card-header {
            border-bottom-color: #198754 !important;
        }
    </style>
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>

<body class="admin-dashboard">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>

    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        <!-- Consistent Hero Header -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="hero-text">
                    <h1>Courses & Enrollment</h1>
                    <p class="lead">Manage sections, subjects, offerings and student enrollment in one place.</p>
                </div>
            </div>
        </div>

        <div class="content-body">
            <div class="row g-3">
                <!-- Sections list -->
                <div class="col-md-4">
                    <div class="card card-clean">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Sections</h5>
                            <div class="d-flex gap-2">
                                <div class="input-group input-group-sm" style="max-width: 180px;">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input id="sectionSearch" type="text" class="form-control" placeholder="Search">
                                </div>
                                <button class="btn btn-sm btn-success" id="addSectionBtn" title="Add Section">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body section-directory-table">
                            <div class="list-group list-hover" id="sectionsList"></div>
                            <div class="text-muted small mt-2" id="sectionsEmpty" style="display:none;">No sections found.</div>
                        </div>
                    </div>
                </div>

                <!-- Tabs for selected section -->
                <div class="col-md-8">
                    <div class="card card-clean">
                        <div class="card-header">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h5 class="card-title mb-0" id="selectedSectionTitle">Select a section</h5>
                                    <small class="text-muted" id="selectedSectionSub">Courses, sections, students and instructors</small>
                                </div>
                                <div class="btn-group">
                                    <!-- Assign Instructors button removed -->
                                </div>
                            </div>
                            <div class="course-nav-tabs mt-3" id="courseNavTabs">
                                <button class="course-nav-tab active" data-pane="subjectsPane" id="subjects-tab-btn"><i class="fas fa-book"></i>Subjects (Courses) <span class="badge" id="subjects-count">0</span></button>
                                <button class="course-nav-tab" data-pane="enrollmentPane" id="enrollment-tab-btn"><i class="fas fa-users"></i>Students <span class="badge" id="enrollment-count">0</span></button>
                                <button class="course-nav-tab" data-pane="teachersPane" id="teachers-tab-btn"><i class="fas fa-user-tie"></i>Instructors <span class="badge" id="teachers-count">0</span></button>
                            </div>
                        </div>
                        <div class="card-body tab-pane-body">
                            <div class="tab-content">
                                <div class="tab-pane fade show active course-pane-list" id="subjectsPane" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="text-muted small" id="subjectsInfo"></div>
                                        <button class="btn btn-sm btn-primary" id="addSubjectBtn" style="display:none;">
                                            <i class="fas fa-plus me-2"></i>Assign Subject
                                        </button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle" id="subjectsTable" style="display:none;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 15%;">Code</th>
                                                    <th style="width: 35%;">Name</th>
                                                    <th style="width: 35%;">Faculty</th>
                                                    <th class="text-end" style="width: 15%;">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="subjectsListBody"></tbody>
                                        </table>
                                    </div>
                                    <div id="subjectsList"></div>
                                    <div class="text-muted small" id="subjectsEmpty" style="display:none;">No subjects found.</div>
                                </div>
                                
                                <div class="tab-pane fade course-pane-list" id="enrollmentPane" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <h6 class="mb-0" id="studentsListTitle">Students</h6>
                                            <small class="text-muted" id="studentsListSub">For selected section</small>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="input-group input-group-sm" style="max-width: 180px;">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input id="enrollmentSearch" type="text" class="form-control" placeholder="Search">
                                            </div>
                                            <span class="badge bg-success" id="studentsTotal" style="display:none;">0 Total</span>
                                            <button class="btn btn-sm btn-primary" id="addStudentBtn" style="display:none;">
                                                <i class="fas fa-user-plus me-2"></i>Add Student
                                            </button>
                                        </div>
                                    </div>
                                    <div id="studentsList" class="list-group"></div>
                                    <div class="text-muted small" id="studentsEmpty" style="display:none;">No students in this section.</div>

                                    <div class="pagination-toolbar mt-3" id="students-pagination-toolbar" style="display:none;">
                                        <div class="pagination-toolbar__info">
                                            <span id="students-pagination-info">0 - 0 of 0</span>
                                            <span class="pagination-status-chip" id="students-pagination-status">No items</span>
                                        </div>
                                        <div class="pagination-toolbar__nav">
                                            <button class="pagination-button pagination-button--first" id="students-page-first" disabled>
                                                <i class="fas fa-angle-double-left"></i>
                                            </button>
                                            <button class="pagination-button pagination-button--prev" id="students-page-prev" disabled>
                                                <i class="fas fa-angle-left"></i>
                                            </button>
                                            <div class="pagination-pages">
                                                <button class="pagination-page is-active" id="students-current-page-chip">1</button>
                                            </div>
                                            <button class="pagination-button pagination-button--next" id="students-page-next" disabled>
                                                <i class="fas fa-angle-right"></i>
                                            </button>
                                            <button class="pagination-button pagination-button--last" id="students-page-last" disabled>
                                                <i class="fas fa-angle-double-right"></i>
                                            </button>
                                        </div>
                                        <div class="pagination-toolbar__page-size">
                                            <label for="students-items-per-page">Items per page:</label>
                                            <select id="students-items-per-page">
                                                <option value="9" selected>9</option>
                                                <option value="18">18</option>
                                                <option value="27">27</option>
                                                <option value="36">36</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade course-pane-list" id="teachersPane" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-2" id="teachersHeader" style="display:none;">
                                        <div class="small text-muted">Instructors for selected section</div>
                                        <span class="badge badge-instructor" id="teachersTotal">0 Total</span>
                                    </div>
                                    <div id="teachersList" class="list-group"></div>
                                    <div class="text-muted small" id="teachersEmpty" style="display:none;">No instructors assigned.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Subject Modal -->
    <div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Subject to Section</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select Subject</label>
                        <select class="form-select" id="addSubjectSelect">
                            <option value="">Loading...</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmAddSubjectBtn">Assign</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Students <small class="text-muted ms-2" id="addStudentSectionName"></small></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-2" id="addStudentSearch" placeholder="Search student...">
                    <div id="addStudentList" class="border rounded p-2" style="max-height: 240px; overflow-y: auto;"></div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <small class="text-muted" id="addStudentCount">0 items</small>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="addStudentPrev"><i class="fas fa-chevron-left"></i></button>
                            <span class="small" id="addStudentPage">1</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="addStudentNext"><i class="fas fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmAddStudentBtn">Add Selected</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Assigning Instructor to a Subject -->
    <div class="modal fade" id="assignSubjectModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Assign Subject</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p>Select instructor(s) to assign to <strong id="assignSubjectTitle"></strong>.</p>
            <div class="mb-3">
                <input type="text" class="form-control mb-2" id="assignSubjectSearch" placeholder="Search instructor...">
                <div id="assignSubjectList" class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                    <!-- Loaded via JS -->
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <small class="text-muted" id="assignSubjectCount">0 items</small>
                    <div class="d-flex align-items-center gap-1">
                         <button type="button" class="btn btn-sm btn-outline-secondary" id="assignSubjectPrev"><i class="fas fa-chevron-left"></i></button>
                         <span class="small" id="assignSubjectPage">1</span>
                         <button type="button" class="btn btn-sm btn-outline-secondary" id="assignSubjectNext"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" id="confirmAssignSubjectBtn">Assign</button>
          </div>
        </div>
      </div>
    </div>

    <?php include $basePath . '/footer.php'; ?>

    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <?php
      $cmJsPath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/js/course_management.js';
      $cmJsVer = time();
    ?>
    <script src="/NewFolder/admin/frontend/js/course_management.js?v=<?= htmlspecialchars((string)$cmJsVer, ENT_QUOTES) ?>"></script>
</body>
</html>
