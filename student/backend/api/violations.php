<?php
header('Content-Type: application/json');

// Session handled by auth_middleware

// Enforce authentication and role with centralized middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Placeholder data - replace with database queries later

function getViolationSummary() {
    return [
        'totalViolations' => 3,
        'activeViolations' => 1,
        'resolvedViolations' => 2,
        'academicStanding' => 'Good'
    ];
}

function getViolationRecords($filter) {
    $allViolations = [
        [
            'id' => 'V-2023-001',
            'date' => '2023-10-10',
            'examName' => 'Nursing 101 Midterm',
            'type' => 'Unauthorized Materials',
            'severity' => 'Moderate',
            'status' => 'Under Review'
        ],
        [
            'id' => 'V-2023-002',
            'date' => '2023-09-15',
            'examName' => 'Anatomy 202 Quiz',
            'type' => 'Environmental Disturbance',
            'severity' => 'Minor',
            'status' => 'Resolved'
        ],
        [
            'id' => 'V-2023-003',
            'date' => '2023-08-22',
            'examName' => 'Pharmacology 301 Exam',
            'type' => 'Unauthorized Screen Sharing',
            'severity' => 'Severe',
            'status' => 'Resolved'
        ]
    ];

    if ($filter === 'active') {
        return array_values(array_filter($allViolations, fn($v) => $v['status'] !== 'Resolved'));
    } elseif ($filter === 'resolved') {
        return array_values(array_filter($allViolations, fn($v) => $v['status'] === 'Resolved'));
    }
    return $allViolations;
}

function getViolationTimeline($violationId) {
    // In a real scenario, you'd fetch this based on the violationId
    return [
        [
            'icon' => 'fas fa-exclamation',
            'color' => 'bg-warning',
            'title' => 'Violation Reported',
            'date' => '2023-10-10',
            'description' => 'Unauthorized materials detected during Nursing 101 Midterm Examination.',
            'details' => '<span class="violation-badge moderate me-2">Moderate</span><span class="text-muted">Reported by: Automated Proctoring System</span>'
        ],
        [
            'icon' => 'fas fa-comment',
            'color' => 'bg-primary',
            'title' => 'Faculty Review',
            'date' => '2023-10-12',
            'description' => 'Dr. Sarah Johnson has reviewed the violation report and requested additional information.',
            'details' => '<div class="alert alert-info mb-0" role="alert"><small>"Please provide an explanation for the detected materials in your environment during the exam."</small></div>'
        ],
        [
            'icon' => 'fas fa-paper-plane',
            'color' => 'bg-success',
            'title' => 'Student Response',
            'date' => '2023-10-13',
            'description' => 'You have submitted a response to the violation report.',
            'details' => '<div class="alert alert-light mb-0" role="alert"><small>"The materials detected were my nursing textbook which was on my desk but not used during the exam..."</small></div>'
        ],
        [
            'icon' => 'fas fa-hourglass-half',
            'color' => 'bg-info',
            'title' => 'Current Status',
            'date' => '2023-10-15',
            'description' => 'Your case is currently under review by the Academic Integrity Committee. A decision is expected within 5-7 business days.',
            'details' => null
        ]
    ];
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'summary':
        echo json_encode(getViolationSummary());
        break;
    case 'records':
        $filter = $_GET['filter'] ?? 'all';
        echo json_encode(getViolationRecords($filter));
        break;
    case 'timeline':
        $violationId = $_GET['id'] ?? 'V-2023-001'; // Default for placeholder
        echo json_encode(getViolationTimeline($violationId));
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action specified.']);
        break;
}
