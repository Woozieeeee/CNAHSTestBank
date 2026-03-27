<?php
// AdaptiveExamService: centralizes adaptive flow enforcement and stats updates
// Usage: $svc = new AdaptiveExamService($pdo);
// Methods:
// - getCurrentLevel(studentId, flowId)
// - canAttemptLevel(studentId, flowId, levelIndex): [allowed, reason]
// - beginOrResume(studentId, flowId): returns current level number
// - submitResult(studentId, flowId, levelIndex, passed, attemptTime): advances or blocks, updates stats

class AdaptiveExamService
{
    private \PDO $pdo;

    public function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    }

    public function getFlowLevels(int $flowId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM exam_adaptive_levels WHERE flow_id = ? ORDER BY level_index");
        $stmt->execute([$flowId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getCurrentLevel(string $studentId, int $flowId): int
    {
        $row = $this->getProgress($studentId, $flowId);
        if ($row) return (int)$row['current_level'];
        return 1;
    }

    public function beginOrResume(string $studentId, int $flowId): int
    {
        $progress = $this->getProgress($studentId, $flowId);
        if (!$progress) {
            $this->upsertProgress($studentId, $flowId, 1, 'in_progress', null, null);
            return 1;
        }
        return (int)$progress['current_level'];
    }

    public function canAttemptLevel(string $studentId, int $flowId, int $levelIndex): array
    {
        // Check level paused
        $paused = $this->isLevelPaused($flowId, $levelIndex);
        if ($paused[0] === true) {
            return [false, 'Level paused: ' . ($paused[1] ?? 'Under review')];
        }

        // Check student progress blocking/cooldown
        $row = $this->getProgress($studentId, $flowId);
        if (!$row) return [true, null];

        $status = $row['status'];
        $currentLevel = (int)$row['current_level'];
        $nextEligible = $row['next_eligible_at'];

        if ($status === 'blocked' || $status === 'failed') {
            if ($nextEligible && strtotime($nextEligible) > time()) {
                return [false, 'Blocked until ' . $nextEligible];
            }
            // If cooldown passed, allow only at same failed level (admin may reset schedule)
            if ($levelIndex !== $currentLevel) {
                return [false, 'Must resume at level ' . $currentLevel];
            }
        }

        if ($levelIndex !== $currentLevel) {
            return [false, 'Out of sequence. Current level is ' . $currentLevel];
        }

        return [true, null];
    }

    public function submitResult(string $studentId, int $flowId, int $levelIndex, bool $passed, ?string $attemptTime = null): array
    {
        // Default attempt time is now
        $ts = $attemptTime ?: date('Y-m-d H:i:s');

        // Get levels and identify final
        $levels = $this->getFlowLevels($flowId);
        $maxLevel = 0; $isFinal = false;
        foreach ($levels as $lvl) {
            $idx = (int)$lvl['level_index'];
            if ($idx === $levelIndex) $isFinal = (bool)$lvl['is_final'];
            if ($idx > $maxLevel) $maxLevel = $idx;
        }

        // Update stats
        $this->upsertStats($flowId, $levelIndex, 1, $passed ? 1 : 0);

        // Update progress
        if ($passed) {
            if ($isFinal || $levelIndex >= $maxLevel) {
                // Completed the flow
                $this->upsertProgress($studentId, $flowId, $levelIndex, 'completed', $ts, null);
                return ['status' => 'completed', 'next_level' => null];
            }
            $nextLevel = $levelIndex + 1;
            $this->upsertProgress($studentId, $flowId, $nextLevel, 'in_progress', $ts, null);
            return ['status' => 'advance', 'next_level' => $nextLevel];
        } else {
            // Block with cooldown (policy: 7 days)
            $cooldown = (new DateTimeImmutable('now'))->modify('+7 days')->format('Y-m-d H:i:s');
            $this->upsertProgress($studentId, $flowId, $levelIndex, 'blocked', $ts, $cooldown);
            return ['status' => 'blocked', 'next_eligible_at' => $cooldown];
        }
    }

    public function isLevelPaused(int $flowId, int $levelIndex): array
    {
        $stmt = $this->pdo->prepare("SELECT paused, paused_reason FROM exam_adaptive_stats WHERE flow_id=? AND level_index=?");
        $stmt->execute([$flowId, $levelIndex]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) return [false, null];
        return [(bool)$row['paused'], $row['paused_reason'] ?? null];
    }

    private function getProgress(string $studentId, int $flowId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM exam_student_progress WHERE student_id=? AND flow_id=? LIMIT 1");
        $stmt->execute([$studentId, $flowId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function upsertProgress(string $studentId, int $flowId, int $currentLevel, string $status, ?string $lastAttemptAt, ?string $nextEligibleAt): void
    {
        $sql = "INSERT INTO exam_student_progress (student_id, flow_id, current_level, status, last_attempt_at, next_eligible_at)
                VALUES (:student_id, :flow_id, :current_level, :status, :last_attempt_at, :next_eligible_at)
                ON DUPLICATE KEY UPDATE current_level=VALUES(current_level), status=VALUES(status), last_attempt_at=VALUES(last_attempt_at), next_eligible_at=VALUES(next_eligible_at)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':student_id' => $studentId,
            ':flow_id' => $flowId,
            ':current_level' => $currentLevel,
            ':status' => $status,
            ':last_attempt_at' => $lastAttemptAt,
            ':next_eligible_at' => $nextEligibleAt,
        ]);
    }

    private function upsertStats(int $flowId, int $levelIndex, int $attemptInc, int $passInc): void
    {
        // Discover columns to avoid referencing non-existent fields
        static $meta = null;
        if ($meta === null) {
            $cols = $this->pdo->query('DESCRIBE exam_adaptive_stats')->fetchAll(\PDO::FETCH_COLUMN);
            $meta = [
                'hasUpdatedAt' => in_array('updated_at', $cols, true),
                'hasCreatedAt' => in_array('created_at', $cols, true),
                'hasPaused' => in_array('paused', $cols, true),
                'hasPausedReason' => in_array('paused_reason', $cols, true),
            ];
        }

        $insertCols = ['flow_id','level_index','attempts_count','passed_count'];
        $insertVals = [':flow_id', ':level_index', ':attemptInc', ':passInc'];
        if ($meta['hasPaused']) { $insertCols[]='paused'; $insertVals[]='0'; }
        if ($meta['hasPausedReason']) { $insertCols[]='paused_reason'; $insertVals[]='NULL'; }
        if ($meta['hasCreatedAt']) { $insertCols[]='created_at'; $insertVals[]='NOW()'; }
        if ($meta['hasUpdatedAt']) { $insertCols[]='updated_at'; $insertVals[]='NOW()'; }

        $update = ['attempts_count=attempts_count+VALUES(attempts_count)','passed_count=passed_count+VALUES(passed_count)'];
        if ($meta['hasUpdatedAt']) $update[] = 'updated_at=NOW()';

        $sql = sprintf(
            'INSERT INTO exam_adaptive_stats (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s',
            implode(',', $insertCols), implode(',', $insertVals), implode(',', $update)
        );

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':flow_id' => $flowId,
                ':level_index' => $levelIndex,
                ':attemptInc' => $attemptInc,
                ':passInc' => $passInc,
            ]);
        } catch (\PDOException $e) {
            // Fallback if no unique key
            $sel = $this->pdo->prepare('SELECT id FROM exam_adaptive_stats WHERE flow_id=? AND level_index=?');
            $sel->execute([$flowId, $levelIndex]);
            if ($sel->fetchColumn()) {
                $upd = 'UPDATE exam_adaptive_stats SET attempts_count=attempts_count+:a, passed_count=passed_count+:p';
                if ($meta['hasUpdatedAt']) $upd .= ', updated_at=NOW()';
                $upd .= ' WHERE flow_id=:f AND level_index=:l';
                $st = $this->pdo->prepare($upd);
                $st->execute([':a'=>$attemptInc, ':p'=>$passInc, ':f'=>$flowId, ':l'=>$levelIndex]);
            } else {
                $ins = 'INSERT INTO exam_adaptive_stats (flow_id,level_index,attempts_count,passed_count';
                if ($meta['hasPaused']) $ins .= ',paused';
                if ($meta['hasPausedReason']) $ins .= ',paused_reason';
                if ($meta['hasCreatedAt']) $ins .= ',created_at';
                if ($meta['hasUpdatedAt']) $ins .= ',updated_at';
                $ins .= ') VALUES (:f,:l,:a,:p';
                if ($meta['hasPaused']) $ins .= ',0';
                if ($meta['hasPausedReason']) $ins .= ',NULL';
                if ($meta['hasCreatedAt']) $ins .= ',NOW()';
                if ($meta['hasUpdatedAt']) $ins .= ',NOW()';
                $ins .= ')';
                $st = $this->pdo->prepare($ins);
                $st->execute([':f'=>$flowId, ':l'=>$levelIndex, ':a'=>$attemptInc, ':p'=>$passInc]);
            }
        }
    }
}
