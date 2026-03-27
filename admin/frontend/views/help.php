<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'help';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & Documentation - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    
    <style>
        .help-card {
            height: 100%;
            transition: transform 0.2s;
        }
        
        .help-card:hover {
            transform: translateY(-5px);
        }
        
        .help-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
        }
        
        .search-box .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--bs-gray-500);
        }

        .ticket-item {
            border-left: 4px solid var(--bs-primary);
            padding-left: 1rem;
            margin-bottom: 1rem;
        }
        
        .ticket-item.resolved {
            border-left-color: var(--bs-success);
        }
        
        .ticket-item.pending {
            border-left-color: var(--bs-warning);
        }
        
        .ticket-item.closed {
            border-left-color: var(--bs-danger);
        }
        /* Gray Theme for Help page */
        .help-page { background-color: #F3F4F6; }
        .help-page .card { border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
        .help-page .help-icon { background: #D1D5DB; color: #374151; }
        .help-page .btn-gray { background-color: #6B7280; border-color: #6B7280; color: #FFFFFF; }
        .help-page .btn-gray:hover { background-color: #4B5563; border-color: #4B5563; }
        .help-page .search-box .form-control { background: #F9FAFB; border-color: #D1D5DB; color: #6B7280; }
        .help-page .search-box .search-icon { color: #9CA3AF; }
        .help-page .nav-pills .nav-link { color: #374151; border-radius: 8px; }
        .help-page .nav-pills .nav-link:hover { background: #F3F4F6; }
        .help-page .nav-pills .nav-link.active { background: #E5E7EB; color: #111827; border-left: 4px solid #9CA3AF; }
        .help-feature-card .card-body { min-height: 240px; }
        .help-feature-card .feature-desc { color: #6B7280; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 44px; }
        .help-feature-card .btn { margin-top: auto; }
    </style>
</head>

<body class="admin-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content help-page" style="padding-top: 70px;">
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon">
                    <i class="fas fa-life-ring"></i>
                </div>
                <div class="hero-text">
                    <h1>Help & Documentation</h1>
                    <p class="lead">Find answers, guides, and support resources for the admin portal.</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-gray" data-bs-toggle="modal" data-bs-target="#faqModal" style="box-shadow: 0 2px 6px rgba(0,0,0,0.25);">
                        <i class="fas fa-question-circle me-2"></i>Quick FAQs
                    </button>
                </div>
            </div>
        </div>
        
        <div class="content-body">
            
            
            <!-- Search Box -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="form-control" placeholder="Search for help topics...">
                    </div>
                </div>
            </div>

            <!-- Sidebar-style tabs with concise explanations -->
            <div class="row">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-header"><h5 class="card-title mb-0">Help Categories</h5></div>
                        <div class="card-body p-0">
                            <div class="nav flex-column nav-pills" role="tablist" aria-orientation="vertical">
                                <button class="nav-link active text-start py-3 ps-3 border-bottom" data-bs-toggle="pill" data-bs-target="#help-dashboard" type="button" role="tab"><i class="fas fa-home me-2"></i>Dashboard</button>
                                <button class="nav-link text-start py-3 ps-3 border-bottom" data-bs-toggle="pill" data-bs-target="#help-users" type="button" role="tab"><i class="fas fa-users me-2"></i>User Management</button>
                                <button class="nav-link text-start py-3 ps-3 border-bottom" data-bs-toggle="pill" data-bs-target="#help-courses" type="button" role="tab"><i class="fas fa-graduation-cap me-2"></i>Courses & Enrollment</button>
                                <button class="nav-link text-start py-3 ps-3 border-bottom" data-bs-toggle="pill" data-bs-target="#help-reports" type="button" role="tab"><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</button>
                                <button class="nav-link text-start py-3 ps-3 border-bottom" data-bs-toggle="pill" data-bs-target="#help-settings" type="button" role="tab"><i class="fas fa-cog me-2"></i>System Settings</button>
                                <button class="nav-link text-start py-3 ps-3" data-bs-toggle="pill" data-bs-target="#help-support" type="button" role="tab"><i class="fas fa-question-circle me-2"></i>Help & Support</button>
                                <?php $isSuperAdmin = (($_SESSION['role'] ?? '') === 'super_admin'); if ($isSuperAdmin): ?>
                                <button class="nav-link text-start py-3 ps-3 border-top" data-bs-toggle="pill" data-bs-target="#help-overview" type="button" role="tab"><i class="fas fa-chart-line me-2"></i>System Overview</button>
                                <button class="nav-link text-start py-3 ps-3" data-bs-toggle="pill" data-bs-target="#help-admins" type="button" role="tab"><i class="fas fa-user-shield me-2"></i>Admin Management</button>
                                <button class="nav-link text-start py-3 ps-3" data-bs-toggle="pill" data-bs-target="#help-backup" type="button" role="tab"><i class="fas fa-database me-2"></i>Backup & Restore</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-9">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="help-dashboard" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">Dashboard</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Top header with page title and welcome text.</li>
                                        <li>Stat cards showing Users, Sections, Exams, and key trends.</li>
                                        <li>Notifications and system messages for quick actions.</li>
                                        <li>System Status grid summarizing counts and alerts.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Quick links to common modules (Users, Courses, Reports).</li>
                                        <li>Refresh controls to update stats.</li>
                                        <li>Navigation sidebar items for switching modules.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Tips</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Use filters on analytics cards to focus on a timeframe.</li>
                                        <li>Check notifications for pending approvals or errors.</li>
                                        <li>Hover over cards to see tooltips and drill-down options.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-users" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">User Management</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Table of users with search, filters, and paging.</li>
                                        <li>Detail drawer/modal with profile, role, and status.</li>
                                        <li>Bulk actions for enable/disable or role updates.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Add User: create accounts with role selection.</li>
                                        <li>Edit: update name, email, role, and permissions.</li>
                                        <li>Enable/Disable: control login access.</li>
                                        <li>Approve/Reject: for accounts pending approval.</li>
                                        <li>Reset Password: send password reset instructions.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Tips</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Use filters to quickly find users by role or status.</li>
                                        <li>Review admin accounts regularly for security.</li>
                                        <li>Capture audit notes when changing user access.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-courses" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">Courses & Enrollment</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Course list with sections and subject management.</li>
                                        <li>Enrollment tools for assigning students to sections.</li>
                                        <li>Subject catalog with tagging and difficulty metadata.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Create Course/Section: define titles, codes, schedules.</li>
                                        <li>Add Subject: attach subjects to sections.</li>
                                        <li>Enroll/Unenroll: manage student membership.</li>
                                        <li>Import/Export: CSV for bulk enrollment changes.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Tips</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Keep naming consistent for easier reporting.</li>
                                        <li>Use bulk actions for large enrollment updates.</li>
                                        <li>Archive inactive sections to reduce clutter.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-reports" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">Reports & Analytics</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Report builder with time range and category filters.</li>
                                        <li>Charts and tables for performance and activity.</li>
                                        <li>Summary KPIs with trend indicators.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Export: download CSV/JSON for offline analysis.</li>
                                        <li>Filter: focus on course, section, or user subsets.</li>
                                        <li>Share: copy link with applied filters for peers.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Tips</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Save common filters for faster repeat runs.</li>
                                        <li>Combine charts with exports for comprehensive reviews.</li>
                                        <li>Use date comparisons to highlight improvement areas.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-settings" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">System Settings</h6>
                                    <div class="text-muted">Tabs & contents</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li><strong>Global</strong>: site name, organization, contact email, timezone.</li>
                                        <li><strong>Authentication & Session</strong>: role-based session timeouts and global fallback.</li>
                                        <li><strong>Email / SMTP</strong>: host, port, secure (TLS/SSL/None), auth toggle, username, password.</li>
                                        <li><strong>Data & Backup</strong>: auto-backup toggle, frequency, export format, annual reset.</li>
                                        <li><strong>Save buttons</strong>: each tab has its own Save to commit changes.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Save Changes per tab to persist settings.</li>
                                        <li>Run annual reset to archive and clean up data.</li>
                                        <li>Toggle SMTP Authentication to require credentials when sending mail.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Tips</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Use TLS with port 587 or SSL with port 465 for SMTP.</li>
                                        <li>Set realistic timeouts to balance security and usability.</li>
                                        <li>Match From address to authenticated account to avoid rejections.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-support" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">Help & Support</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>FAQs: quick answers to common questions.</li>
                                        <li>Documentation: detailed guides for workflows.</li>
                                        <li>Video Tutorials: step-by-step walkthroughs.</li>
                                        <li>Search bar: find topics by keywords.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Open FAQs, Docs, or Tutorials modals for details.</li>
                                        <li>Use the gray theme buttons for consistent actions.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <?php $isSuperAdmin = (($_SESSION['role'] ?? '') === 'super_admin'); if ($isSuperAdmin): ?>
                        <div class="tab-pane fade" id="help-overview" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">System Overview</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Aggregate metrics across users, sections, and exams.</li>
                                        <li>Trend charts for activity and performance.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Time range and scope filters for charts.</li>
                                        <li>Export snapshots for reporting.</li>
                                        <li>Refresh data to ensure latest metrics.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-admins" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">Admin Management</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>List of administrators with roles and status.</li>
                                        <li>Create/edit admin accounts and privileges.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Add Admin: create admin or elevate roles.</li>
                                        <li>Enable/Disable: control access immediately.</li>
                                        <li>Reset credentials: rotate passwords when needed.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="help-backup" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="mb-2">Backup & Restore</h6>
                                    <div class="text-muted">What's inside</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Backup scheduling and export formats.</li>
                                        <li>Manual run options and annual reset controls.</li>
                                    </ul>
                                    <div class="text-muted mt-2">Buttons & actions</div>
                                    <ul class="text-muted" style="padding-left:1rem;">
                                        <li>Run backup: create snapshot in chosen format.</li>
                                        <li>Run annual reset: archive and clean data.</li>
                                        <li>Download exports: SQL/CSV/JSON files for storage.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FAQ Modal -->
    <div class="modal fade" id="faqModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Frequently Asked Questions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="faqSearch" placeholder="Search questions...">
                        <button class="btn btn-gray" type="button" id="faqExpandAll">Expand all</button>
                        <button class="btn btn-outline-secondary" type="button" id="faqCollapseAll">Collapse all</button>
                    </div>
                    <div class="accordion accordion-flush" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q1">How do I create a new exam?</button>
                            </h2>
                            <div id="q1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Go to Exams, click Create New Exam, enter details, add questions from the question bank, set schedule, then publish.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q2">How do I manage the question bank?</button>
                            </h2>
                            <div id="q2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Open Question Bank to add, edit, delete, and tag questions by category and difficulty for quick reuse.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q3">How do I monitor live exams?</button>
                            </h2>
                            <div id="q3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Use Live Exams to view real-time progress, submissions, and timing; pause or end if needed and handle issues immediately.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q4">What do dashboard cards show?</button>
                            </h2>
                            <div id="q4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Users, Sections, Exams counts and trends, plus notifications for approvals, errors, or scheduled tasks.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q5">How do I update System Settings?</button>
                            </h2>
                            <div id="q5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Open System Settings. Each tab has its own Save: Global, Authentication & Session, Email/SMTP, Data & Backup. Update fields and click Save Changes.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q6">How do I configure Email/SMTP?</button>
                            </h2>
                            <div id="q6" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Set Host, Port, Secure (TLS/SSL/None), Username, Password. Keep SMTP Authentication on. Use TLS 587 or SSL 465 as recommended by your provider.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q7">Why does session timeout sometimes return to dashboard?</button>
                            </h2>
                            <div id="q7" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Ensure timeout sends users to login with the expired flag and clears admin/faculty session before redirect. Use gray modal actions to login again.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q8">How do I generate and export reports?</button>
                            </h2>
                            <div id="q8" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">Open Reports & Analytics, pick a time range and filters, view charts/tables, then export CSV/JSON for sharing or offline review.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    

    <!-- Documentation Modal -->
    <div class="modal fade" id="docsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Documentation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group">
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">User Manual</h6>
                                <small class="text-muted">PDF</small>
                            </div>
                            <p class="mb-1">Complete guide to using the Faculty Examination System</p>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Exam Creation Guide</h6>
                                <small class="text-muted">PDF</small>
                            </div>
                            <p class="mb-1">Step-by-step guide to creating and managing exams</p>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Question Bank Guide</h6>
                                <small class="text-muted">PDF</small>
                            </div>
                            <p class="mb-1">Learn how to effectively use the question bank</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Video Tutorials Modal -->
    <div class="modal fade" id="tutorialsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Video Tutorials</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group">
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Getting Started</h6>
                                <small class="text-muted">5:30</small>
                            </div>
                            <p class="mb-1">Introduction to the Faculty Examination System</p>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Creating Exams</h6>
                                <small class="text-muted">8:15</small>
                            </div>
                            <p class="mb-1">How to create and schedule exams</p>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Managing Questions</h6>
                                <small class="text-muted">6:45</small>
                            </div>
                            <p class="mb-1">Using the question bank effectively</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="/NewFolder/admin/frontend/js/sidebar-common.js"></script>

    <script>
      document.addEventListener('DOMContentLoaded', function() {
        var input = document.getElementById('faqSearch');
        var items = Array.prototype.slice.call(document.querySelectorAll('#faqAccordion .accordion-item'));
        var expand = document.getElementById('faqExpandAll');
        var collapse = document.getElementById('faqCollapseAll');
        function filter(){
          var q = (input && input.value ? input.value : '').toLowerCase();
          items.forEach(function(it){
            var text = it.textContent.toLowerCase();
            it.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
          });
        }
        if (input) input.addEventListener('input', filter);
        if (expand) expand.addEventListener('click', function(){
          items.forEach(function(it){ var c = it.querySelector('.accordion-collapse'); if (c) new bootstrap.Collapse(c, {toggle:false}).show(); });
        });
        if (collapse) collapse.addEventListener('click', function(){
          items.forEach(function(it){ var c = it.querySelector('.accordion-collapse'); if (c) new bootstrap.Collapse(c, {toggle:false}).hide(); });
        });
      });
    </script>
</body>

</html>
