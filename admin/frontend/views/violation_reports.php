<?php

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin', 'super_admin']);

// Define base path for components
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'violations';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Violation Reports - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="/NewFolder/admin/frontend/css/main-content.css" rel="stylesheet">
    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
</head>
<body class="admin-dashboard">
    <?php include $basePath . '/navbar.php'; ?>
    <?php include $basePath . '/sidebar.php'; ?>
    <main id="mainContent" class="main-content">
        <div class="content-header d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
            <h1 class="h2">Violation Reports</h1>
            <div class="btn-toolbar"></div>
        </div>
        <div class="content-body">
            <p class="text-muted mb-4">Review and manage violation records</p>
            <div class="card">
                <div class="card-body">
                    <table class="table table-striped" id="violationTable">
                        <thead>
                            <tr>
                                <th>#</th><th>Student ID</th><th>Name</th><th>Course</th>
                                <th>Type</th><th>Severity</th><th>Evidence</th><th>Reported At</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?> 
    
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    async function loadViolations() {
        const res = await fetch('/NewFolder/admin/backend/violation_reports_backend.php?action=list');
        const data = await res.json();
        const tbody = document.querySelector('#violationTable tbody'); tbody.innerHTML='';
        data.forEach((v,i) => {
            const tr = document.createElement('tr');
            const evidenceHtml = v.evidence_path ? 
                `<a href="${v.evidence_path}" target="_blank" class="btn btn-sm btn-info text-white"><i class="fas fa-image"></i> View</a>` : 
                '<span class="text-muted">-</span>';
                
            tr.innerHTML = `
                 <td>${i+1}</td><td>${v.student_id || '-'}</td><td>${v.student_name}</td>
                 <td>${v.course}</td><td>${v.violation_type}</td><td>${v.severity}</td>
                <td>${evidenceHtml}</td>
                <td>${v.reported_at}</td>
                <td><button class="btn btn-sm btn-danger" onclick="deleteViolation(${v.id})">Delete</button></td>`;
            tbody.appendChild(tr);
        });
    }
    async function deleteViolation(id) {
        if(!confirm('Delete this report?')) return;
        const form = new FormData(); form.append('action','delete'); form.append('id',id);
        await fetch('/NewFolder/admin/backend/violation_reports_backend.php',{ method:'POST', body: form });
        loadViolations();
    }
    document.addEventListener('DOMContentLoaded', loadViolations);
    </script>
</body>
</html>
