<?php

class ProgressService {
    private $pdo;
    private $studentId;
    private $sectionId;
    private $courseName;
    private $log = [];

    public function __construct($db, $studentId, $sectionId = null, $courseName = null) {
        // Handle different DB connection types
        if ($db instanceof PDO) {
            $this->pdo = $db;
        } elseif (is_object($db) && method_exists($db, 'getConnection')) {
            $this->pdo = $db->getConnection();
        } else {
             // Fallback: assume it might be a PDO object or compatible
             $this->pdo = $db; 
        }

        $this->studentId = $studentId;
        $this->sectionId = $sectionId;
        $this->courseName = $courseName;
    }
    
    // Helper to replace $this->db->fetchAll
    private function fetchAll($sql, $params = []) {
        if (!$this->pdo) {
            throw new Exception("Database connection is null");
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Helper to replace $this->db->fetchOne
    private function fetchOne($sql, $params = []) {
        if (!$this->pdo) {
            throw new Exception("Database connection is null");
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Main entry point to get all progress data
     */
    public function getSummary() {
        // 1. Auto-detect section if missing
        if (!$this->sectionId) {
            $this->detectSection();
        }

        // 2. Fetch Core Data
        $ranking = $this->getRankingData();
        $grades = $this->getGradesData();
        $exams = $this->getExamsData();
        $courses = $this->getCoursesData();
        
        // 3. Construct Overview Stats (The "Cards")
        $overview = $this->buildOverview($ranking, $grades, $exams, $courses);

        return [
            'success' => true,
            'data' => [
                'student_id' => $this->studentId,
                'section_id' => $this->sectionId,
                'course_name' => $this->courseName,
                'overview' => $overview,
                'ranking' => $ranking,
                'grades' => $grades,
                'exams' => $exams,
                'courses' => $courses,
                'debug_log' => $this->log
            ]
        ];
    }

    private function log($msg) {
        $this->log[] = $msg;
    }

    /**
     * Robust Section Detection
     */
    private function detectSection() {
        try {
            // Strategy 1: Check section_students (Many-to-Many)
            $sql = "SELECT section_id FROM section_students WHERE student_id = ?";
            $enrollments = $this->fetchAll($sql, [$this->studentId]);
            
            if (count($enrollments) === 1) {
                $this->sectionId = (int)$enrollments[0]['section_id'];
                $this->log("Auto-detected Section ID via section_students: {$this->sectionId}");
            } elseif (count($enrollments) > 1) {
                // If multiple, pick the first one but log it. Frontend might want to force a selection.
                $this->sectionId = (int)$enrollments[0]['section_id'];
                $this->log("Multiple sections found. Defaulting to first: {$this->sectionId}");
            } else {
                // Strategy 2: Check users table (Direct assignment)
                // Check if column exists first to avoid fatal error
                $cols = $this->fetchAll("SHOW COLUMNS FROM users LIKE 'section_id'");
                if (!empty($cols)) {
                    $userSection = $this->fetchOne("SELECT section_id FROM users WHERE id = ?", [$this->studentId]);
                    if ($userSection && !empty($userSection['section_id'])) {
                        $this->sectionId = (int)$userSection['section_id'];
                        $this->log("Auto-detected Section ID via users table: {$this->sectionId}");
                    }
                }
            }
        } catch (Exception $e) {
            $this->log("Section detection error: " . $e->getMessage());
        }
    }

    /**
     * Get Ranking Data
     * Crucial for "Single Subject" view
     */
    private function getRankingData() {
        if (!$this->sectionId) {
            return ['is_ranked' => false, 'rank' => null, 'total_students' => 0];
        }

        try {
            // 1. Get Total Students in Section
            $totalSql = "SELECT COUNT(*) as total FROM section_students WHERE section_id = ?";
            $totalRes = $this->fetchOne($totalSql, [$this->sectionId]);
            $totalStudents = intval($totalRes['total'] ?? 0);

            // 2. Calculate Rank based on Exam Session States (Performance)
            // Note: We use exam_session_states as it tracks specific exam performance
            // Use LEFT JOIN to ensure we count attempts even if exam is deleted (though unlikely for ranking)
            $rankSql = "SELECT 
                            ess.user_id, 
                            AVG(ess.score_percent) as avg_score
                        FROM exam_session_states ess
                        LEFT JOIN exams e ON e.id = ess.exam_id
                        WHERE (e.section_id = ? OR e.section_id IS NULL)
                            AND (ess.status = 'submitted' OR ess.submitted_at IS NOT NULL)
                        GROUP BY ess.user_id
                        ORDER BY avg_score DESC";
            
            $rankings = $this->fetchAll($rankSql, [$this->sectionId]);
            
            // Fallback: If exam_session_states is empty, try exam_attempts
            if (empty($rankings)) {
                $rankSqlAttempts = "SELECT 
                                        ea.student_id as user_id, 
                                        AVG(ea.percentage) as avg_score
                                    FROM exam_attempts ea
                                    LEFT JOIN exams e ON e.id = ea.exam_id
                                    WHERE (e.section_id = ? OR e.section_id IS NULL)
                                        AND ea.status = 'completed'
                                    GROUP BY ea.student_id
                                    ORDER BY avg_score DESC";
                $rankings = $this->fetchAll($rankSqlAttempts, [$this->sectionId]);
            }
            
            // If totalStudents is 0 (maybe section_students is empty), fallback to unique users in rankings
            if ($totalStudents === 0 && count($rankings) > 0) {
                $totalStudents = count($rankings);
            }

            // Find current student rank
            $myRank = null;
            $myAvgScore = 0;
            foreach ($rankings as $index => $r) {
                if ($r['user_id'] == $this->studentId) {
                    $myRank = $index + 1;
                    $myAvgScore = $r['avg_score'];
                    break;
                }
            }

            return [
                'is_ranked' => ($myRank !== null),
                'rank' => $myRank, // Can be null if no exams taken
                'total_students' => $totalStudents,
                'avg_score' => $myRank ? number_format($myAvgScore, 1) : 0
            ];

        } catch (Exception $e) {
            $this->log("Ranking error: " . $e->getMessage());
            return ['is_ranked' => false, 'rank' => null, 'total_students' => 0];
        }
    }

    /**
     * Get Grades Data
     */
    private function getGradesData() {
        try {
            $sql = "SELECT 
                        ccg.course,
                        ccg.final_grade,
                        ccg.completion_rate
                    FROM computed_course_grades ccg
                    WHERE ccg.student_id = ?";
            
            $params = [$this->studentId];
            if ($this->courseName) {
                $sql .= " AND ccg.course = ?";
                $params[] = $this->courseName;
            }

            $grades = $this->fetchAll($sql, $params);
            
            $totalGrade = 0;
            $count = 0;
            foreach ($grades as $g) {
                if ($g['final_grade'] > 0) {
                    $totalGrade += $g['final_grade'];
                    $count++;
                }
            }
            
            $avg = $count > 0 ? round($totalGrade / $count) : 0;

            return [
                'items' => $grades,
                'average' => $avg,
                'count' => count($grades)
            ];
        } catch (Exception $e) {
            return ['items' => [], 'average' => 0, 'count' => 0];
        }
    }

    /**
     * Get Exams Data
     */
    private function getExamsData() {
        try {
            // 1. Fetch from exam_attempts (Legacy/Standard)
            $sql = "SELECT 
                        ea.exam_id as exam_id,
                        COALESCE(e.title, 'Unknown Exam') as title,
                        ea.score,
                        ea.submitted_at as completed_at,
                        COALESCE(e.total_questions, 0) as total_questions,
                        ea.percentage
                    FROM exam_attempts ea
                    LEFT JOIN exams e ON e.id = ea.exam_id
                    WHERE ea.student_id = ? AND ea.status = 'completed'"; 

            $attempts = $this->fetchAll($sql, [$this->studentId]);

            // 2. Fetch from exam_session_states (Newer)
            // This is crucial if the sidebar shows stats but the graph doesn't
            // Use LEFT JOIN to capture deleted exams
            $sql2 = "SELECT 
                        ess.exam_id as exam_id,
                        COALESCE(e.title, 'Unknown Exam') as title,
                        CAST(ess.score_percent / 100 * COALESCE(e.total_questions, 100) AS UNSIGNED) as score,
                        ess.submitted_at as completed_at,
                        COALESCE(e.total_questions, 0) as total_questions,
                        ess.score_percent as percentage
                     FROM exam_session_states ess
                     LEFT JOIN exams e ON e.id = ess.exam_id
                     WHERE ess.user_id = ? 
                     AND (ess.status = 'submitted' OR ess.submitted_at IS NOT NULL)";
            
            $states = [];
            try {
                $states = $this->fetchAll($sql2, [$this->studentId]);
            } catch (Exception $ex) {
                // Table might not exist or other error, ignore
            }

            // 3. Merge and Deduplicate
            // Key by exam_id to prevent duplicates
            $mergedMap = [];
            foreach ($attempts as $a) {
                $mergedMap[$a['exam_id']] = $a;
            }
            foreach ($states as $s) {
                if (!isset($mergedMap[$s['exam_id']])) {
                    $mergedMap[$s['exam_id']] = $s;
                }
            }
            
            $allAttempts = array_values($mergedMap);

            // Sort by completed_at ASC for the graph
            usort($allAttempts, function($a, $b) {
                return strtotime($a['completed_at']) - strtotime($b['completed_at']);
            });
            
            $completedCount = count($allAttempts);
            
            // Pending exams count (Available but not completed)
            $pendingCount = 0;
            if ($this->sectionId) {
                // Get IDs of completed exams
                $completedIds = array_column($allAttempts, 'exam_id');
                $completedIdsStr = empty($completedIds) ? '0' : implode(',', array_map('intval', $completedIds));

                $sqlPending = "SELECT COUNT(*) as total FROM exams 
                               WHERE section_id = ? 
                               AND id NOT IN ($completedIdsStr)";
                $pendingRes = $this->fetchOne($sqlPending, [$this->sectionId]);
                $pendingCount = intval($pendingRes['total'] ?? 0);
            }

            return [
                'history' => $allAttempts, // For graph
                'completed_count' => $completedCount,
                'pending_count' => $pendingCount
            ];
        } catch (Exception $e) {
            $this->log("Exams Data Error: " . $e->getMessage());
            return ['history' => [], 'completed_count' => 0, 'pending_count' => 0];
        }
    }

    /**
     * Get Enrolled Courses Data
     */
    private function getCoursesData() {
        try {
             // Basic enrollment check
             $sql = "SELECT COUNT(DISTINCT course_name) as total FROM enrollments WHERE student_id = ? AND status = 'enrolled'";
             $res = $this->fetchOne($sql, [$this->studentId]);
             $totalCourses = intval($res['total'] ?? 0);
             
             // If 0, check section_students -> sections -> courses
             if ($totalCourses === 0 && $this->sectionId) {
                 $sql2 = "SELECT COUNT(DISTINCT course_id) as total FROM sections WHERE id = ?";
                 $res2 = $this->fetchOne($sql2, [$this->sectionId]);
                 $totalCourses = intval($res2['total'] ?? 0);
             }

             return ['total_enrolled' => $totalCourses];
        } catch (Exception $e) {
            return ['total_enrolled' => 0];
        }
    }

    /**
     * Build the Overview (Cards) Logic
     * This logic determines what the user sees on the dashboard cards
     */
    private function buildOverview($ranking, $grades, $exams, $courses) {
        $cards = [
            'card1' => ['label' => 'Total Subjects', 'value' => $courses['total_enrolled'], 'icon' => 'tasks'],
            'card2' => ['label' => 'Graded Subjects', 'value' => $grades['count'], 'icon' => 'graduation-cap'],
            'card3' => ['label' => 'Average Grade', 'value' => $grades['average'] . '%', 'icon' => 'chart-bar']
        ];

        // Logic Override: Single Subject / Ranking Mode
        // If the student is enrolled in exactly 1 subject OR if they have a section_id (implying a specific class context)
        // We prefer showing Rank instead of "Total Subjects: 1"
        $isSingleSubject = ($courses['total_enrolled'] === 1) || ($this->sectionId && $courses['total_enrolled'] <= 1);
        
        if ($isSingleSubject) {
            $cards['card1']['label'] = 'Class Rank';
            $cards['card1']['icon'] = 'trophy';
            
            if ($ranking['is_ranked']) {
                $cards['card1']['value'] = "#{$ranking['rank']} of {$ranking['total_students']}";
            } else {
                // Not ranked yet (no exams taken), but we know the class size
                $cards['card1']['value'] = "N/A of {$ranking['total_students']}";
            }
        }

        return $cards;
    }
}
