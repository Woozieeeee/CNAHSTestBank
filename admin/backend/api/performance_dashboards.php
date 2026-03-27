<?php
/**
 * API for handling dashboard data for different tabs in the Performance Analysis system
 */

// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
$response = ['success' => false, 'message' => '', 'data' => null];

// Check if request method is GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

// Get the dashboard type from the request
$dashboard = isset($_GET['dashboard']) ? trim($_GET['dashboard']) : '';

// If no dashboard type is provided, return an error
if (empty($dashboard)) {
    $response['message'] = 'Dashboard type is required.';
    echo json_encode($response);
    exit;
}

// For now, skip permission check for development purposes
// In production, you would add proper permission checks

// Get the dashboard data based on the requested type
switch ($dashboard) {
    case 'overview':
        $response['data'] = getOverviewDashboardData();
        $response['success'] = true;
        break;
    case 'students':
        $response['data'] = getStudentsDashboardData();
        $response['success'] = true;
        break;
    case 'exams':
        $response['data'] = getExamsDashboardData();
        $response['success'] = true;
        break;
    case 'subjects':
        $response['data'] = getSubjectsDashboardData();
        $response['success'] = true;
        break;
    default:
        $response['message'] = 'Invalid dashboard type.';
        break;
}

echo json_encode($response);
exit;

/**
 * Functions to get dashboard data
 */

/**
 * Get data for the Overview Dashboard
 * 
 * @return array Dashboard data for overview
 */
function getOverviewDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'stats' => [
            'avgScore' => '76.4%',
            'avgScoreTrend' => '+3.2%',
            'passRate' => '84.7%',
            'passRateTrend' => '+5.1%',
            'completionRate' => '92.3%',
            'completionRateTrend' => '+1.8%',
            'avgTime' => '42:15',
            'avgTimeTrend' => '-2.5%'
        ],
        'scoreDistribution' => [
            'labels' => ['0-10%', '11-20%', '21-30%', '31-40%', '41-50%', '51-60%', '61-70%', '71-80%', '81-90%', '91-100%'],
            'data' => [5, 8, 12, 18, 25, 45, 78, 125, 95, 35]
        ],
        'subjectPerformance' => [
            'labels' => ['Anatomy', 'Physiology', 'Pharmacology', 'Pathology', 'Biochemistry', 'Microbiology'],
            'data' => [85, 78, 65, 72, 68, 82]
        ],
        'performanceTrend' => [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'avgScore' => [72, 73, 75, 74, 73, 75, 78, 76, 78, 80, 82, 84],
            'passRate' => [80, 82, 84, 83, 81, 83, 85, 86, 88, 87, 89, 92]
        ],
        'questionType' => [
            'labels' => ['Multiple Choice', 'True/False', 'Fill in the Blank', 'Essay'],
            'data' => [85, 78, 65, 72]
        ],
        'topPerformers' => [
            [
                'name' => 'John Doe',
                'initials' => 'JD',
                'department' => 'Nursing',
                'examsTaken' => 12,
                'avgScore' => '94.2%',
                'completionTime' => '38:12',
                'trend' => '+5.2%'
            ],
            [
                'name' => 'Jane Smith',
                'initials' => 'JS',
                'department' => 'Pharmacy',
                'examsTaken' => 10,
                'avgScore' => '92.8%',
                'completionTime' => '42:05',
                'trend' => '+3.7%'
            ],
            [
                'name' => 'Robert Williams',
                'initials' => 'RW',
                'department' => 'Medicine',
                'examsTaken' => 15,
                'avgScore' => '91.5%',
                'completionTime' => '35:49',
                'trend' => '+2.1%'
            ],
            [
                'name' => 'Sarah Johnson',
                'initials' => 'SJ',
                'department' => 'Dentistry',
                'examsTaken' => 8,
                'avgScore' => '90.7%',
                'completionTime' => '40:22',
                'trend' => '+4.5%'
            ],
            [
                'name' => 'Michael Brown',
                'initials' => 'MB',
                'department' => 'Nursing',
                'examsTaken' => 11,
                'avgScore' => '89.3%',
                'completionTime' => '43:15',
                'trend' => '+1.8%'
            ]
        ],
        'areasForImprovement' => [
            [
                'subject' => 'Pharmacology',
                'category' => 'Drug Interactions',
                'avgScore' => '62.4%',
                'successRate' => 62,
                'attempts' => 245,
                'recommendedAction' => 'Curriculum Review'
            ],
            [
                'subject' => 'Anatomy',
                'category' => 'Nervous System',
                'avgScore' => '67.8%',
                'successRate' => 68,
                'attempts' => 187,
                'recommendedAction' => 'Additional Material'
            ],
            [
                'subject' => 'Pathophysiology',
                'category' => 'Autoimmune Disorders',
                'avgScore' => '70.2%',
                'successRate' => 70,
                'attempts' => 163,
                'recommendedAction' => 'Additional Material'
            ],
            [
                'subject' => 'Biochemistry',
                'category' => 'Metabolic Pathways',
                'avgScore' => '65.1%',
                'successRate' => 65,
                'attempts' => 221,
                'recommendedAction' => 'Curriculum Review'
            ]
        ]
    ];
}

/**
 * Get data for the Students Dashboard
 * 
 * @return array Dashboard data for students
 */
function getStudentsDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'stats' => [
            'totalStudents' => 2450,
            'activeStudents' => 2315,
            'avgExamsTaken' => 8.2,
            'avgGPA' => 3.4
        ],
        'studentDistribution' => [
            'departments' => [
                'labels' => ['Nursing', 'Pharmacy', 'Medicine', 'Dentistry', 'Allied Health'],
                'data' => [875, 520, 425, 380, 250]
            ],
            'academicYear' => [
                'labels' => ['Year 1', 'Year 2', 'Year 3', 'Year 4'],
                'data' => [720, 680, 560, 490]
            ]
        ],
        'performanceByYear' => [
            'labels' => ['Year 1', 'Year 2', 'Year 3', 'Year 4'],
            'avgScore' => [72, 75, 77, 81],
            'passRate' => [86, 88, 91, 94]
        ],
        'studentActivity' => [
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'examsTaken' => [245, 310, 275, 290, 320, 175, 85],
            'studyHours' => [980, 1250, 1100, 1320, 1180, 850, 450]
        ],
        'topImprovements' => [
            [
                'name' => 'Emma Wilson',
                'initials' => 'EW',
                'department' => 'Pharmacy',
                'improvement' => '+12.5%',
                'avgScore' => '85.2%',
                'studyHours' => 48
            ],
            [
                'name' => 'James Johnson',
                'initials' => 'JJ',
                'department' => 'Nursing',
                'improvement' => '+10.8%',
                'avgScore' => '82.7%',
                'studyHours' => 52
            ],
            [
                'name' => 'Sophia Chen',
                'initials' => 'SC',
                'department' => 'Medicine',
                'improvement' => '+9.4%',
                'avgScore' => '88.3%',
                'studyHours' => 65
            ],
            [
                'name' => 'Daniel Martinez',
                'initials' => 'DM',
                'department' => 'Dentistry',
                'improvement' => '+8.9%',
                'avgScore' => '83.1%',
                'studyHours' => 45
            ],
            [
                'name' => 'Olivia Thompson',
                'initials' => 'OT',
                'department' => 'Allied Health',
                'improvement' => '+8.2%',
                'avgScore' => '80.6%',
                'studyHours' => 39
            ]
        ],
        'atRiskStudents' => [
            [
                'name' => 'Alex Johnson',
                'initials' => 'AJ',
                'department' => 'Pharmacy',
                'avgScore' => '58.3%',
                'missedExams' => 2,
                'lastActive' => '21 days ago',
                'riskLevel' => 'High'
            ],
            [
                'name' => 'Melissa Brown',
                'initials' => 'MB',
                'department' => 'Nursing',
                'avgScore' => '63.7%',
                'missedExams' => 1,
                'lastActive' => '14 days ago',
                'riskLevel' => 'Medium'
            ],
            [
                'name' => 'David Wilson',
                'initials' => 'DW',
                'department' => 'Dentistry',
                'avgScore' => '61.2%',
                'missedExams' => 2,
                'lastActive' => '7 days ago',
                'riskLevel' => 'Medium'
            ],
            [
                'name' => 'Sarah Lee',
                'initials' => 'SL',
                'department' => 'Medicine',
                'avgScore' => '54.9%',
                'missedExams' => 3,
                'lastActive' => '5 days ago',
                'riskLevel' => 'High'
            ]
        ]
    ];
}

/**
 * Get data for the Exams Dashboard
 * 
 * @return array Dashboard data for exams
 */
function getExamsDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'stats' => [
            'totalExams' => 87,
            'examsTaken' => 19432,
            'avgCompletionTime' => '38:45',
            'completionRate' => '92.7%'
        ],
        'examTypes' => [
            'labels' => ['Midterm', 'Final', 'Quiz', 'Practice', 'Lab'],
            'data' => [18, 16, 32, 12, 9]
        ],
        'difficultyDistribution' => [
            'labels' => ['Easy', 'Medium', 'Hard', 'Expert'],
            'avgScore' => [86, 74, 62, 48],
            'passRate' => [97, 85, 68, 42]
        ],
        'examActivity' => [
            'labels' => ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6', 'Week 7', 'Week 8'],
            'attempts' => [425, 580, 720, 650, 830, 1150, 1280, 1450]
        ],
        'topExams' => [
            [
                'title' => 'Anatomy: Cardiovascular System',
                'type' => 'Midterm',
                'department' => 'Medicine',
                'completions' => 245,
                'avgScore' => '82.3%',
                'passRate' => '93.5%',
                'difficulty' => 'Medium'
            ],
            [
                'title' => 'Pharmacology: Antibiotics',
                'type' => 'Final',
                'department' => 'Pharmacy',
                'completions' => 178,
                'avgScore' => '79.1%',
                'passRate' => '91.2%',
                'difficulty' => 'Hard'
            ],
            [
                'title' => 'Pathophysiology: Immune System',
                'type' => 'Midterm',
                'department' => 'Nursing',
                'completions' => 310,
                'avgScore' => '84.7%',
                'passRate' => '95.8%',
                'difficulty' => 'Medium'
            ],
            [
                'title' => 'Microbiology: Bacteria',
                'type' => 'Quiz',
                'department' => 'Medicine',
                'completions' => 198,
                'avgScore' => '87.2%',
                'passRate' => '96.3%',
                'difficulty' => 'Easy'
            ],
            [
                'title' => 'Dental Anatomy',
                'type' => 'Final',
                'department' => 'Dentistry',
                'completions' => 165,
                'avgScore' => '80.5%',
                'passRate' => '92.7%',
                'difficulty' => 'Medium'
            ]
        ],
        'challengingExams' => [
            [
                'title' => 'Biochemistry: Metabolic Pathways',
                'type' => 'Final',
                'department' => 'Pharmacy',
                'completions' => 172,
                'avgScore' => '65.8%',
                'passRate' => '72.1%',
                'difficulty' => 'Hard'
            ],
            [
                'title' => 'Neurology: Pathologies',
                'type' => 'Midterm',
                'department' => 'Medicine',
                'completions' => 140,
                'avgScore' => '68.3%',
                'passRate' => '74.5%',
                'difficulty' => 'Hard'
            ],
            [
                'title' => 'Pharmacokinetics: Advanced',
                'type' => 'Final',
                'department' => 'Pharmacy',
                'completions' => 128,
                'avgScore' => '63.7%',
                'passRate' => '69.3%',
                'difficulty' => 'Expert'
            ],
            [
                'title' => 'Immunology: Autoimmune Disorders',
                'type' => 'Midterm',
                'department' => 'Medicine',
                'completions' => 152,
                'avgScore' => '67.2%',
                'passRate' => '73.8%',
                'difficulty' => 'Hard'
            ]
        ]
    ];
}

/**
 * Get data for the Subjects Dashboard
 * 
 * @return array Dashboard data for subjects
 */
function getSubjectsDashboardData() {
    // In a real application, this would fetch data from the database
    // For demonstration, return mock data
    
    return [
        'stats' => [
            'totalSubjects' => 24,
            'totalTopics' => 142,
            'avgTopicsPerSubject' => 5.9,
            'mostPopularSubject' => 'Anatomy'
        ],
        'subjectsOverview' => [
            'labels' => ['Anatomy', 'Physiology', 'Pharmacology', 'Pathology', 'Biochemistry', 'Microbiology', 'Other'],
            'exams' => [14, 12, 18, 10, 8, 9, 16],
            'students' => [1850, 1720, 1620, 1520, 1480, 1390, 1250]
        ],
        'performanceBySubject' => [
            'labels' => ['Anatomy', 'Physiology', 'Pharmacology', 'Pathology', 'Biochemistry', 'Microbiology', 'Immunology', 'Neuroscience'],
            'avgScore' => [81, 79, 72, 76, 68, 82, 74, 71],
            'passRate' => [92, 90, 85, 87, 79, 93, 86, 83]
        ],
        'difficultyBySubject' => [
            'labels' => ['Anatomy', 'Physiology', 'Pharmacology', 'Pathology', 'Biochemistry', 'Microbiology', 'Immunology', 'Neuroscience'],
            'difficulty' => [38, 42, 65, 58, 72, 35, 61, 68]
        ],
        'topSubjects' => [
            [
                'name' => 'Anatomy',
                'department' => 'Medicine',
                'totalExams' => 14,
                'avgScore' => '81.2%',
                'passRate' => '92.3%',
                'popularity' => '95.7%'
            ],
            [
                'name' => 'Microbiology',
                'department' => 'Medicine',
                'totalExams' => 9,
                'avgScore' => '82.5%',
                'passRate' => '93.1%',
                'popularity' => '83.2%'
            ],
            [
                'name' => 'Nursing Fundamentals',
                'department' => 'Nursing',
                'totalExams' => 11,
                'avgScore' => '84.7%',
                'passRate' => '94.5%',
                'popularity' => '92.8%'
            ],
            [
                'name' => 'Clinical Pharmacology',
                'department' => 'Pharmacy',
                'totalExams' => 12,
                'avgScore' => '78.9%',
                'passRate' => '89.2%',
                'popularity' => '88.5%'
            ],
            [
                'name' => 'Dental Materials',
                'department' => 'Dentistry',
                'totalExams' => 8,
                'avgScore' => '83.6%',
                'passRate' => '92.8%',
                'popularity' => '87.1%'
            ]
        ],
        'challengingTopics' => [
            [
                'subject' => 'Biochemistry',
                'topic' => 'Metabolic Pathways',
                'avgScore' => '64.2%',
                'passRate' => '72.8%',
                'commonErrors' => 'Enzyme functions, pathway regulation',
                'recommendedAction' => 'Create additional visual aids'
            ],
            [
                'subject' => 'Pharmacology',
                'topic' => 'Drug Interactions',
                'avgScore' => '67.5%',
                'passRate' => '76.3%',
                'commonErrors' => 'Cytochrome P450 interactions, contraindications',
                'recommendedAction' => 'Develop interactive case studies'
            ],
            [
                'subject' => 'Neuroscience',
                'topic' => 'Brain Pathways',
                'avgScore' => '65.8%',
                'passRate' => '74.1%',
                'commonErrors' => 'Tract identification, functional relationships',
                'recommendedAction' => '3D visualization tools'
            ],
            [
                'subject' => 'Pathology',
                'topic' => 'Autoimmune Disorders',
                'avgScore' => '68.3%',
                'passRate' => '77.5%',
                'commonErrors' => 'Mechanism confusion, diagnostic criteria',
                'recommendedAction' => 'Concept mapping exercises'
            ]
        ]
    ];
} 