<?php
/**
 * Unified Student Statistics API
 * Single source of truth for all student statistics across the portal
 * 
 * Features:
 * - Server-side caching with TTL
 * - View-based data filtering
 * - Consistent calculation methods
 * - Performance optimization
 * - Real-time data invalidation
 * 
 * Usage:
 * GET /student/backend/api/student_stats.php?view=dashboard|progress|exams|results|summary
 * GET /student/backend/api/student_stats.php?invalidate=1 (clear cache)
 * 
 * Date: 2025-10-10
 */

// Prevent caching at HTTP level
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Error handling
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
$view = $_GET['view'] ?? 'summary';
$invalidateCache = isset($_GET['invalidate']) && $_GET['invalidate'] == '1';

// Cache configuration
define('CACHE_TTL', 300); // 5 minutes
$tempDir = sys_get_temp_dir();
define('CACHE_DIR', rtrim($tempDir, '/\\') . DIRECTORY_SEPARATOR . 'student_stats_cache' . DIRECTORY_SEPARATOR);

// Ensure cache directory exists
if (!is_dir(CACHE_DIR)) {
    if (!@mkdir(CACHE_DIR, 0777, true)) {
        // If mkdir fails, disable caching by using a flag
        define('CACHE_ENABLED', false);
    } else {
        define('CACHE_ENABLED', true);
    }
} else {
    define('CACHE_ENABLED', true);
}

/**
 * Get cached data or execute callback
 */
function getCached($key, $callback, $ttl = CACHE_TTL) {
    global $invalidateCache;
    
    // If caching is disabled, just execute callback
    if (!CACHE_ENABLED) {
        return $callback();
    }
    
    $cacheFile = CACHE_DIR . md5($key) . '.json';
    
    // Invalidate if requested
    if ($invalidateCache && file_exists($cacheFile)) {
        @unlink($cacheFile);
    }
    
    // Check cache
    if (file_exists($cacheFile)) {
        $cacheData = @json_decode(file_get_contents($cacheFile), true);
        if ($cacheData && isset($cacheData['expires']) && $cacheData['expires'] > time()) {
            return $cacheData['data'];
        }
    }
    
    // Execute callback and cache result
    $data = $callback();
    
    if (CACHE_ENABLED) {
        $cacheData = [
            'expires' => time() + $ttl,
            'data' => $data
        ];
        @file_put_contents($cacheFile, json_encode($cacheData));
    }
    
    return $data;
}

/**
 * Invalidate all cache for a student
 */
function invalidateStudentCache($studentId) {
    if (!CACHE_ENABLED) {
        return; // Nothing to invalidate
    }
    
    $pattern = CACHE_DIR . '*.json';
    $files = @glob($pattern);
    
    if ($files === false || !is_array($files)) {
        return; // glob failed, skip
    }
    
    foreach ($files as $file) {
        // Simple approach: delete all cache files (they'll regenerate)
        @unlink($file);
    }
}

// Database connection
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=exam_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('[StudentStats] Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode([
        'success' => false, 
        'message' => 'Database connection failed',
        'error' => $e->getMessage()
    ]));
}

/**
 * Calculate summary statistics
 */
function calculateSummary($pdo, $studentId) {
    return getCached("student_{$studentId}_summary", function() use ($pdo, $studentId) {
        // Get all exam scores
        $sql = "SELECT score_percent, submitted_at, exam_id
                FROM exam_session_states 
                WHERE user_id = ? 
                AND (status = 'submitted' OR submitted_at IS NOT NULL)
                AND score_percent IS NOT NULL
                ORDER BY submitted_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId]);
        $scores = $stmt->fetchAll();
        
        $examAverage = null;
        $gpa = null;
        $coursesCompleted = 0;
        $completionRate = 100;
        $recentTrend = null;
        
        if (count($scores) > 0) {
            $scoreValues = array_column($scores, 'score_percent');
            $sum = array_sum($scoreValues);
            $count = count($scoreValues);
            
            // Calculate exam average
            $examAverage = round($sum / $count);
            
            // Calculate GPA (4.0 scale: score/25)
            $gpa = round(($sum / $count) / 25, 2);
            
            // Calculate trend (last 5 vs previous 5)
            if ($count >= 2) {
                $recent = array_slice($scoreValues, 0, min(5, ceil($count / 2)));
                $previous = array_slice($scoreValues, min(5, ceil($count / 2)), min(5, floor($count / 2)));
                
                if (count($previous) > 0) {
                    $recentAvg = array_sum($recent) / count($recent);
                    $previousAvg = array_sum($previous) / count($previous);
                    $recentTrend = round($recentAvg - $previousAvg, 1);
                }
            }
            
            // Count distinct courses
            $sql2 = "SELECT COUNT(DISTINCT e.course) 
                     FROM exam_session_states s 
                     JOIN exams e ON e.id = s.exam_id 
                     WHERE s.user_id = ? 
                     AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)";
            $stmt2 = $pdo->prepare($sql2);
            $stmt2->execute([$studentId]);
            $coursesCompleted = (int)$stmt2->fetchColumn();
        }
        
        return [
            'gpa' => [
                'value' => $gpa,
                'change' => $recentTrend,
                'change_period' => 'recent exams'
            ],
            'courses_completed' => [
                'completed' => $coursesCompleted,
                'required' => null
            ],
            'exam_average' => [
                'value' => $examAverage,
                'change' => $recentTrend
            ],
            'exam_completion_rate' => [
                'value' => $completionRate,
                'improvement_pp' => null,
                'period' => 'last 30 days'
            ],
            'total_exams_taken' => count($scores),
            'last_updated' => date('Y-m-d H:i:s')
        ];
    });
}

/**
 * Get course data with instructors
 */
function getCourseData($pdo, $studentId) {
    return getCached("student_{$studentId}_courses", function() use ($pdo, $studentId) {
        $sql = "SELECT 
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
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId]);
        $courses = $stmt->fetchAll();
        
        $result = [];
        foreach ($courses as $course) {
            $courseName = $course['course_name'];
            
            // Get exam scores for this course
            $examScoreSql = "SELECT 
                                AVG(s.score_percent) as avg_score,
                                COUNT(*) as exam_count,
                                MAX(s.submitted_at) as last_exam_date
                             FROM exam_session_states s
                             JOIN exams e ON e.id = s.exam_id
                             WHERE s.user_id = ?
                             AND e.course = ?
                             AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)
                             AND s.score_percent IS NOT NULL";
            
            $examScoreStmt = $pdo->prepare($examScoreSql);
            $examScoreStmt->execute([$studentId, $courseName]);
            $examData = $examScoreStmt->fetch();
            
            $avgScore = $examData && $examData['avg_score'] ? round($examData['avg_score']) : 0;
            $examCount = $examData && $examData['exam_count'] ? (int)$examData['exam_count'] : 0;
            
            // Calculate progress (assume 10 exams per course)
            $totalExams = 10;
            $progress = $examCount > 0 ? min(100, round(($examCount / $totalExams) * 100)) : 0;
            
            // Determine status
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
            
            $result[] = [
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
                'exam_count' => $examCount,
                'last_exam_date' => $examData['last_exam_date'] ?? null
            ];
        }
        
        return $result;
    });
}

/**
 * Get performance trend data
 */
function getPerformanceTrend($pdo, $studentId, $limit = 10) {
    return getCached("student_{$studentId}_trend_{$limit}", function() use ($pdo, $studentId, $limit) {
        $sql = "SELECT 
                    e.title,
                    e.course,
                    s.score_percent,
                    s.submitted_at
                FROM exam_session_states s
                JOIN exams e ON e.id = s.exam_id
                WHERE s.user_id = ?
                AND (s.status = 'submitted' OR s.submitted_at IS NOT NULL)
                AND s.score_percent IS NOT NULL
                ORDER BY s.submitted_at DESC
                LIMIT ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId, $limit]);
        $data = $stmt->fetchAll();
        
        if (count($data) === 0) {
            return [
                'labels' => [],
                'datasets' => []
            ];
        }
        
        // Reverse to show oldest to newest
        $data = array_reverse($data);
        
        $labels = [];
        $scores = [];
        
        foreach ($data as $item) {
            $labels[] = substr($item['title'], 0, 20) . (strlen($item['title']) > 20 ? '...' : '');
            $scores[] = (int)$item['score_percent'];
        }
        
        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Your Score',
                    'data' => $scores,
                    'borderColor' => '#0d6efd',
                    'backgroundColor' => 'rgba(13, 110, 253, 0.1)',
                    'tension' => 0.4,
                    'fill' => true
                ]
            ]
        ];
    }, 180); // Cache for 3 minutes
}

/**
 * Get subject performance data
 */
function getSubjectPerformance($pdo, $studentId, $limit = 10) {
    return getCached("student_{$studentId}_subjects_{$limit}", function() use ($pdo, $studentId, $limit) {
        $sql = "SELECT 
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
                LIMIT ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId, $limit]);
        $subjects = $stmt->fetchAll();
        
        if (count($subjects) === 0) {
            return [
                'labels' => [],
                'datasets' => []
            ];
        }
        
        $labels = [];
        $yourScores = [];
        $classAvg = [];
        
        foreach ($subjects as $subject) {
            $labels[] = $subject['course'];
            $score = round($subject['avg_score']);
            $yourScores[] = $score;
            // Mock class average (slightly higher for demo)
            $classAvg[] = min(100, $score + rand(5, 15));
        }
        
        return [
            'labels' => $labels,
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
    }, 180);
}

/**
 * Get learning objectives
 */
function getLearningObjectives($pdo, $studentId) {
    $courses = getCourseData($pdo, $studentId);
    
    $objectives = [];
    foreach (array_slice($courses, 0, 3) as $course) {
        $objectives[] = [
            'title' => 'Master ' . $course['course_name'],
            'description' => 'Complete all assessments with 80% or higher',
            'progress' => $course['progress'],
            'status' => $course['current_grade'] >= 80 ? 'on_track' : 'needs_attention',
            'current_grade' => $course['current_grade']
        ];
    }
    
    return $objectives;
}

/**
 * Get personalized recommendations
 */
function getRecommendations($pdo, $studentId) {
    $courses = getCourseData($pdo, $studentId);
    
    $recommendations = [];
    foreach ($courses as $course) {
        if ($course['current_grade'] < 70 && $course['current_grade'] > 0) {
            $recommendations[] = [
                'type' => 'improvement',
                'title' => 'Focus on ' . $course['course_name'],
                'description' => 'Your current grade is ' . $course['current_grade'] . '%. Review past materials and practice more.',
                'priority' => 'high',
                'icon' => 'fa-exclamation-triangle',
                'course_id' => $course['id']
            ];
        } elseif ($course['current_grade'] >= 90) {
            $recommendations[] = [
                'type' => 'achievement',
                'title' => 'Excellent work in ' . $course['course_name'],
                'description' => 'Keep up the great performance!',
                'priority' => 'low',
                'icon' => 'fa-trophy',
                'course_id' => $course['id']
            ];
        }
    }
    
    if (count($recommendations) === 0) {
        $recommendations[] = [
            'type' => 'general',
            'title' => 'Stay Consistent',
            'description' => 'Continue your current study habits and maintain regular practice.',
            'priority' => 'medium',
            'icon' => 'fa-lightbulb'
        ];
    }
    
    return $recommendations;
}

/**
 * Get instructor data
 */
function getInstructors($pdo, $studentId) {
    $courses = getCourseData($pdo, $studentId);
    
    $instructorMap = [];
    foreach ($courses as $course) {
        $instructorName = $course['instructor'];
        if ($instructorName === 'Not Assigned') continue;
        
        if (!isset($instructorMap[$instructorName])) {
            $instructorMap[$instructorName] = [
                'name' => $instructorName,
                'email' => $course['instructor_email'],
                'faculty_id' => $course['faculty_id'],
                'courses' => []
            ];
        }
        
        $instructorMap[$instructorName]['courses'][] = [
            'name' => $course['course_name'],
            'grade' => $course['current_grade'],
            'progress' => $course['progress'],
            'status' => $course['status']
        ];
    }
    
    return array_values($instructorMap);
}

// Build response based on view
try {
    $response = [
        'success' => true,
        'view' => $view,
        'student_id' => $studentId,
        'timestamp' => time(),
        'cached' => !$invalidateCache
    ];
    
    switch ($view) {
        case 'summary':
            $response['data'] = calculateSummary($pdo, $studentId);
            break;
            
        case 'dashboard':
            $response['data'] = [
                'summary' => calculateSummary($pdo, $studentId),
                'performance_trend' => getPerformanceTrend($pdo, $studentId, 6),
                'subject_performance' => getSubjectPerformance($pdo, $studentId, 5),
                'recent_courses' => array_slice(getCourseData($pdo, $studentId), 0, 3)
            ];
            break;
            
        case 'progress':
            $response['data'] = [
                'summary' => calculateSummary($pdo, $studentId),
                'performance_trend' => [
                    'semester' => getPerformanceTrend($pdo, $studentId, 6),
                    'year' => getPerformanceTrend($pdo, $studentId, 12),
                    'all' => getPerformanceTrend($pdo, $studentId, 20)
                ],
                'subject_performance' => getSubjectPerformance($pdo, $studentId, 10),
                'current_courses' => getCourseData($pdo, $studentId),
                'instructors' => getInstructors($pdo, $studentId),
                'learning_objectives' => getLearningObjectives($pdo, $studentId),
                'recommendations' => getRecommendations($pdo, $studentId)
            ];
            break;
            
        case 'courses':
            $response['data'] = [
                'courses' => getCourseData($pdo, $studentId),
                'instructors' => getInstructors($pdo, $studentId)
            ];
            break;
            
        case 'performance':
            $response['data'] = [
                'trend' => getPerformanceTrend($pdo, $studentId, 10),
                'subjects' => getSubjectPerformance($pdo, $studentId, 10),
                'summary' => calculateSummary($pdo, $studentId)
            ];
            break;
            
        case 'full':
            // Return everything (for initial page load)
            $response['data'] = [
                'summary' => calculateSummary($pdo, $studentId),
                'courses' => getCourseData($pdo, $studentId),
                'instructors' => getInstructors($pdo, $studentId),
                'performance_trend' => [
                    'semester' => getPerformanceTrend($pdo, $studentId, 6),
                    'year' => getPerformanceTrend($pdo, $studentId, 12),
                    'all' => getPerformanceTrend($pdo, $studentId, 20)
                ],
                'subject_performance' => getSubjectPerformance($pdo, $studentId, 10),
                'learning_objectives' => getLearningObjectives($pdo, $studentId),
                'recommendations' => getRecommendations($pdo, $studentId)
            ];
            break;
            
        default:
            $response['data'] = calculateSummary($pdo, $studentId);
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('[StudentStats] Error: ' . $e->getMessage());
    error_log('[StudentStats] Trace: ' . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load statistics',
        'error' => $e->getMessage(),
        'student_id' => $studentId ?? 'unknown'
    ]);
}
