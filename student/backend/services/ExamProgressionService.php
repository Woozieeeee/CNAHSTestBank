<?php
/**
 * Exam Progression Service
 * Handles difficulty-based progression logic, pass rate calculations, and lock enforcement
 */

class ExamProgressionService {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Check if a difficulty level is unlocked for a student
     * @param int $studentId
     * @param string $difficulty (easy|medium|hard|expert)
     * @param int|null $examSeriesId Optional series ID
     * @return array ['unlocked' => bool, 'reason' => string, 'progress' => array]
     */
    public function isDifficultyUnlocked($studentId, $difficulty, $examSeriesId = null) {
        // Easy is always unlocked
        if ($difficulty === 'easy') {
            return [
                'unlocked' => true,
                'reason' => 'Easy level is always accessible',
                'progress' => null
            ];
        }
        
        // Get previous difficulty level
        $previousLevel = $this->getPreviousDifficulty($difficulty);
        if (!$previousLevel) {
            return [
                'unlocked' => false,
                'reason' => 'Invalid difficulty level',
                'progress' => null
            ];
        }
        
        // Check if previous level is completed
        $progress = $this->getLevelProgress($studentId, $previousLevel, $examSeriesId);
        
        if ($progress['status'] === 'completed') {
            return [
                'unlocked' => true,
                'reason' => "Previous level ({$previousLevel}) completed",
                'progress' => $progress
            ];
        }
        
        return [
            'unlocked' => false,
            'reason' => "Must complete {$previousLevel} level first (requires {$progress['required_pass_rate']}% class pass rate)",
            'progress' => $progress
        ];
    }
    
    /**
     * Get progression status for a difficulty level
     * @param int $studentId
     * @param string $difficulty
     * @param int|null $examSeriesId
     * @return array
     */
    public function getLevelProgress($studentId, $difficulty, $examSeriesId = null) {
        // Get all exams for this difficulty level
        $sql = "SELECT id, title, required_pass_rate 
                FROM exams 
                WHERE difficulty_level = :difficulty 
                AND status = 'active'";
        
        if ($examSeriesId) {
            $sql .= " AND exam_series_id = :series_id";
        }
        
        $stmt = $this->pdo->prepare($sql);
        $params = [':difficulty' => $difficulty];
        if ($examSeriesId) {
            $params[':series_id'] = $examSeriesId;
        }
        $stmt->execute($params);
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($exams)) {
            return [
                'status' => 'no_exams',
                'message' => 'No exams available for this level',
                'required_pass_rate' => 0,
                'current_pass_rate' => 0,
                'exams_count' => 0
            ];
        }
        
        // Calculate aggregate pass rate across all exams in this level
        $totalPassRate = 0;
        $examCount = 0;
        $minRequiredPassRate = 100;
        
        foreach ($exams as $exam) {
            $examPassRate = $this->calculateExamPassRate($exam['id']);
            $totalPassRate += $examPassRate;
            $examCount++;
            
            // Track the minimum required pass rate
            if ($exam['required_pass_rate'] < $minRequiredPassRate) {
                $minRequiredPassRate = $exam['required_pass_rate'];
            }
        }
        
        $averagePassRate = $examCount > 0 ? ($totalPassRate / $examCount) : 0;
        
        // Determine if level is completed
        $isCompleted = $averagePassRate >= $minRequiredPassRate;
        
        return [
            'status' => $isCompleted ? 'completed' : 'open',
            'message' => $isCompleted 
                ? "Level completed with {$averagePassRate}% pass rate" 
                : "In progress - {$averagePassRate}% of {$minRequiredPassRate}% required",
            'required_pass_rate' => $minRequiredPassRate,
            'current_pass_rate' => round($averagePassRate, 2),
            'exams_count' => $examCount,
            'exams' => $exams
        ];
    }
    
    /**
     * Calculate pass rate for a specific exam (class-wide)
     * @param int $examId
     * @return float Pass rate percentage
     */
    public function calculateExamPassRate($examId) {
        // Get exam details
        $examStmt = $this->pdo->prepare("
            SELECT required_pass_rate, duration 
            FROM exams 
            WHERE id = :exam_id
        ");
        $examStmt->execute([':exam_id' => $examId]);
        $exam = $examStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$exam) {
            return 0;
        }
        
        // Get all completed attempts for this exam
        $sql = "
            SELECT 
                COUNT(*) as total_attempts,
                SUM(CASE 
                    WHEN score >= :pass_threshold THEN 1 
                    ELSE 0 
                END) as passed_attempts,
                SUM(CASE 
                    WHEN violations_count >= 3 THEN 1 
                    ELSE 0 
                END) as violation_penalties
            FROM exam_attempts
            WHERE exam_id = :exam_id
            AND status = 'completed'
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':exam_id' => $examId,
            ':pass_threshold' => $exam['required_pass_rate']
        ]);
        
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($stats['total_attempts'] == 0) {
            return 0;
        }
        
        // Apply violation penalties
        $adjustedPasses = max(0, $stats['passed_attempts'] - $stats['violation_penalties']);
        $passRate = ($adjustedPasses / $stats['total_attempts']) * 100;
        
        return round($passRate, 2);
    }
    
    /**
     * Get student's exam attempt status
     * @param int $studentId
     * @param int $examId
     * @return array|null
     */
    public function getStudentAttemptStatus($studentId, $examId) {
        $sql = "
            SELECT 
                id,
                score,
                status,
                violations_count,
                penalty_percent,
                adjusted_score,
                completed_at
            FROM exam_attempts
            WHERE student_id = :student_id
            AND exam_id = :exam_id
            ORDER BY completed_at DESC
            LIMIT 1
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':student_id' => $studentId,
            ':exam_id' => $examId
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all locked exams for a student
     * @param int $studentId
     * @return array List of locked exam IDs with reasons
     */
    public function getLockedExams($studentId) {
        $lockedExams = [];
        
        // Get all active exams
        $sql = "SELECT id, title, difficulty_level, exam_series_id 
                FROM exams 
                WHERE status = 'active'
                ORDER BY 
                    FIELD(difficulty_level, 'easy', 'medium', 'hard', 'expert'),
                    start_time ASC";
        
        $stmt = $this->pdo->query($sql);
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($exams as $exam) {
            $unlockStatus = $this->isDifficultyUnlocked(
                $studentId, 
                $exam['difficulty_level'], 
                $exam['exam_series_id']
            );
            
            if (!$unlockStatus['unlocked']) {
                $lockedExams[] = [
                    'exam_id' => $exam['id'],
                    'title' => $exam['title'],
                    'difficulty' => $exam['difficulty_level'],
                    'reason' => $unlockStatus['reason'],
                    'progress' => $unlockStatus['progress']
                ];
            }
        }
        
        return $lockedExams;
    }
    
    /**
     * Get previous difficulty level
     * @param string $difficulty
     * @return string|null
     */
    private function getPreviousDifficulty($difficulty) {
        $levels = ['easy', 'medium', 'hard', 'expert'];
        $index = array_search($difficulty, $levels);
        
        if ($index === false || $index === 0) {
            return null;
        }
        
        return $levels[$index - 1];
    }
    
    /**
     * Get next difficulty level
     * @param string $difficulty
     * @return string|null
     */
    public function getNextDifficulty($difficulty) {
        $levels = ['easy', 'medium', 'hard', 'expert'];
        $index = array_search($difficulty, $levels);
        
        if ($index === false || $index === count($levels) - 1) {
            return null;
        }
        
        return $levels[$index + 1];
    }
    
    /**
     * Get complete progression overview for a student
     * @param int $studentId
     * @return array
     */
    public function getProgressionOverview($studentId) {
        $levels = ['easy', 'medium', 'hard', 'expert'];
        $overview = [];
        
        foreach ($levels as $level) {
            $progress = $this->getLevelProgress($studentId, $level);
            $unlockStatus = $this->isDifficultyUnlocked($studentId, $level);
            
            $overview[$level] = [
                'unlocked' => $unlockStatus['unlocked'],
                'status' => $progress['status'],
                'current_pass_rate' => $progress['current_pass_rate'],
                'required_pass_rate' => $progress['required_pass_rate'],
                'exams_count' => $progress['exams_count'],
                'message' => $unlockStatus['reason']
            ];
        }
        
        return $overview;
    }
}
