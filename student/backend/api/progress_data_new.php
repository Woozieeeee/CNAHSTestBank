<?php
/**
 * BRAND NEW Progress Data API
 * Simple, clean, accurate calculations
 */

// Prevent caching
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

error_reporting(0);
ini_set('display_errors', 0);

// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die(json_encode(['success' => false, 'message' => 'Not authenticated']));
}

$studentId = $_SESSION['user_id'];

// Database
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'exam_session_states'")->fetchColumn();
    if (!$tableCheck) {
        throw new Exception('Table exam_session_states not found');
    }
    
    // Get all completed exam scores (only user_id, no student_id column)
    $sql = "SELECT score_percent 
            FROM exam_session_states 
            WHERE user_id = ? 
            AND (status = 'submitted' OR submitted_at IS NOT NULL)
            AND score_percent IS NOT NULL";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$studentId]);
    $scores = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Calculate averages
    $examAverage = null;
    $gpa = null;
    $coursesCompleted = 0;
    
    if ($scores && count($scores) > 0) {
        $sum = array_sum($scores);
        $count = count($scores);
        $examAverage = round($sum / $count); // 36%
        $gpa = round(($sum / $count) / 25, 2); // 1.44 (4.0 scale)
        
        // Count distinct courses (only user_id)
        $sql2 = "SELECT COUNT(DISTINCT e.course) 
                 FROM exam_session_states s 
                 JOIN exams e ON e.id = s.exam_id 
                 WHERE s.user_id = ? 
                 AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([$studentId]);
        $coursesCompleted = (int)$stmt2->fetchColumn();
    }
    
    // Fetch current courses with instructor information
    $currentCourses = [];
    $performanceTrend = ['semester' => ['labels' => [], 'datasets' => []], 'year' => ['labels' => [], 'datasets' => []], 'all' => ['labels' => [], 'datasets' => []]];
    $subjectPerformance = ['labels' => [], 'datasets' => []];
    
    try {
        // Get student's enrolled courses with faculty information
        $courseSql = "SELECT 
                        sc.id,
                        sc.course_name,
                        sc.section,
                        sc.status,
                        sc.enrolled_at,
                        CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS instructor_name,
                        u.email AS instructor_email,
                        u.id AS faculty_id
                      FROM student_courses sc
                      LEFT JOIN users u ON u.id = sc.faculty_id
                      WHERE sc.student_id = ?
                      AND sc.status = 'active'
                      ORDER BY sc.enrolled_at DESC";
        
        $courseStmt = $pdo->prepare($courseSql);
        $courseStmt->execute([$studentId]);
        $courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For each course, calculate progress and grade from exam scores
        foreach ($courses as $course) {
            $courseName = $course['course_name'];
            
            // Get exam scores for this course
            $examScoreSql = "SELECT 
                                AVG(s.score_percent) as avg_score,
                                COUNT(*) as exam_count
                             FROM exam_session_states s
                             JOIN exams e ON e.id = s.exam_id
                             WHERE s.user_id = ?
                             AND e.course = ?
                             AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)
                             AND s.score_percent IS NOT NULL";
            
            $examScoreStmt = $pdo->prepare($examScoreSql);
            $examScoreStmt->execute([$studentId, $courseName]);
            $examData = $examScoreStmt->fetch(PDO::FETCH_ASSOC);
            
            $avgScore = $examData && $examData['avg_score'] ? round($examData['avg_score']) : 0;
            $examCount = $examData && $examData['exam_count'] ? (int)$examData['exam_count'] : 0;
            
            // Calculate progress (assume 10 exams per course for now)
            $totalExams = 10;
            $progress = $examCount > 0 ? min(100, round(($examCount / $totalExams) * 100)) : 0;
            
            // Determine status badge
            $statusBadge = 'On Track';
            if ($avgScore >= 90) {
                $statusBadge = 'Excellent';
            } elseif ($avgScore >= 80) {
                $statusBadge = 'Good';
            } elseif ($avgScore >= 70) {
                $statusBadge = 'Satisfactory';
            } elseif ($avgScore > 0) {
                $statusBadge = 'Needs Improvement';
            }
            
            $currentCourses[] = [
                'id' => $course['id'],
                'course_name' => $courseName,
                'name' => $courseName,
                'section' => $course['section'] ?? 'N/A',
                'instructor' => trim($course['instructor_name']) ?: 'Not Assigned',
                'instructor_email' => $course['instructor_email'] ?? null,
                'faculty_id' => $course['faculty_id'] ?? null,
                'progress' => $progress,
                'current_grade' => $avgScore,
                'status' => $statusBadge,
                'enrolled_at' => $course['enrolled_at'],
                'exam_count' => $examCount
            ];
        }
        
        // Build performance trend data (last 6 exams)
        $trendSql = "SELECT 
                        e.title,
                        s.score_percent,
                        s.submitted_at,
                        e.course
                     FROM exam_session_states s
                     JOIN exams e ON e.id = s.exam_id
                     WHERE s.user_id = ?
                     AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)
                     AND s.score_percent IS NOT NULL
                     ORDER BY s.submitted_at DESC
                     LIMIT 6";
        
        $trendStmt = $pdo->prepare($trendSql);
        $trendStmt->execute([$studentId]);
        $trendData = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($trendData && count($trendData) > 0) {
            $trendData = array_reverse($trendData); // Oldest to newest
            $labels = [];
            $data = [];
            
            foreach ($trendData as $item) {
                $labels[] = substr($item['title'], 0, 20) . (strlen($item['title']) > 20 ? '...' : '');
                $data[] = (int)$item['score_percent'];
            }
            
            $performanceTrend['semester'] = [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => 'Your Score',
                        'data' => $data,
                        'borderColor' => '#0d6efd',
                        'backgroundColor' => 'rgba(13, 110, 253, 0.1)',
                        'tension' => 0.4,
                        'fill' => true
                    ]
                ]
            ];
            $performanceTrend['year'] = $performanceTrend['semester'];
            $performanceTrend['all'] = $performanceTrend['semester'];
        }
        
        // Build subject performance data (by course)
        $subjectSql = "SELECT 
                          e.course,
                          AVG(s.score_percent) as avg_score,
                          COUNT(*) as exam_count
                       FROM exam_session_states s
                       JOIN exams e ON e.id = s.exam_id
                       WHERE s.user_id = ?
                       AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)
                       AND s.score_percent IS NOT NULL
                       AND e.course IS NOT NULL
                       GROUP BY e.course
                       ORDER BY avg_score DESC
                       LIMIT 10";
        
        $subjectStmt = $pdo->prepare($subjectSql);
        $subjectStmt->execute([$studentId]);
        $subjectData = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($subjectData && count($subjectData) > 0) {
            $subjectLabels = [];
            $yourScores = [];
            $classAvg = [];
            
            foreach ($subjectData as $subject) {
                $subjectLabels[] = $subject['course'];
                $yourScores[] = round($subject['avg_score']);
                // Mock class average (slightly higher than student for demo)
                $classAvg[] = min(100, round($subject['avg_score']) + rand(5, 15));
            }
            
            $subjectPerformance = [
                'labels' => $subjectLabels,
                'datasets' => [
                    [
                        'label' => 'You',
                        'data' => $yourScores,
                        'backgroundColor' => '#0d6efd'
                    ],
                    [
                        'label' => 'Class Avg',
                        'data' => $classAvg,
                        'backgroundColor' => '#198754'
                    ]
                ]
            ];
        }
        
    } catch (Exception $e) {
        error_log('[ProgressDataNew] Course fetch error: ' . $e->getMessage());
    }
    
    // Build learning objectives
    $learningObjectives = [];
    if (count($currentCourses) > 0) {
        foreach (array_slice($currentCourses, 0, 3) as $course) {
            $learningObjectives[] = [
                'title' => 'Master ' . $course['course_name'],
                'description' => 'Complete all assessments with 80% or higher',
                'progress' => $course['progress'],
                'status' => $course['current_grade'] >= 80 ? 'on_track' : 'needs_attention'
            ];
        }
    }
    
    // Build recommendations
    $recommendations = [];
    foreach ($currentCourses as $course) {
        if ($course['current_grade'] < 70 && $course['current_grade'] > 0) {
            $recommendations[] = [
                'type' => 'improvement',
                'title' => 'Focus on ' . $course['course_name'],
                'description' => 'Your current grade is ' . $course['current_grade'] . '%. Review past materials and practice more.',
                'priority' => 'high',
                'icon' => 'fa-exclamation-triangle'
            ];
        } elseif ($course['current_grade'] >= 90) {
            $recommendations[] = [
                'type' => 'achievement',
                'title' => 'Excellent work in ' . $course['course_name'],
                'description' => 'Keep up the great performance!',
                'priority' => 'low',
                'icon' => 'fa-trophy'
            ];
        }
    }
    
    // Add general recommendation if no specific ones
    if (count($recommendations) === 0) {
        $recommendations[] = [
            'type' => 'general',
            'title' => 'Stay Consistent',
            'description' => 'Continue your current study habits and maintain regular practice.',
            'priority' => 'medium',
            'icon' => 'fa-lightbulb'
        ];
    }
    
    // Response
    echo json_encode([
        'success' => true,
        'summary' => [
            'gpa' => [
                'value' => $gpa,
                'change' => null,
                'change_period' => 'last 90 days'
            ],
            'courses_completed' => [
                'completed' => $coursesCompleted,
                'required' => null
            ],
            'exam_average' => [
                'value' => $examAverage,
                'change' => null
            ],
            'exam_completion_rate' => [
                'value' => 100,
                'improvement_pp' => null,
                'period' => 'last 30 days'
            ]
        ],
        'debug' => [ // For troubleshooting
            'scores_count' => count($scores),
            'scores_sum' => array_sum($scores),
            'scores_raw' => $scores,
            'calculated_average' => $scores ? round(array_sum($scores) / count($scores)) : null,
            'calculated_gpa' => $scores ? round((array_sum($scores) / count($scores)) / 25, 2) : null,
            'courses_fetched' => count($currentCourses)
        ],
        'performance_trend' => $performanceTrend,
        'subject_performance' => $subjectPerformance,
        'current_courses' => $currentCourses,
        'learning_objectives' => $learningObjectives,
        'recommendations' => $recommendations
    ]);
    
} catch (Exception $e) {
    error_log('[ProgressDataNew] Error: ' . $e->getMessage());
    error_log('[ProgressDataNew] Trace: ' . $e->getTraceAsString());
    http_response_code(200); // Return 200 to see the error
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load progress data',
        'error' => $e->getMessage(),
        'student_id' => $studentId ?? 'unknown'
    ]);
}
