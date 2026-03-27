<?php
// Idempotent migration for adaptive exam schema
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'exam_system';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "=== Adaptive Schema Migration ===\n";

    // Helper checks
    $colExists = function($table, $column) use ($pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        return (bool)$stmt->fetchColumn();
    };

    $indexExists = function($table, $index) use ($pdo) {
        $stmt = $pdo->prepare("SHOW INDEX FROM `$table` WHERE Key_name = ?");
        $stmt->execute([$index]);
        return (bool)$stmt->fetch();
    };

    $tableExists = function($table) use ($pdo) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        return (bool)$stmt->fetch();
    };

    // 1) Ensure exam_adaptive_stats exists
    if (!$tableExists('exam_adaptive_stats')) {
        throw new RuntimeException('Missing table exam_adaptive_stats. Create base tables before migration.');
    }

    // 2) Add paused fields
    if (!$colExists('exam_adaptive_stats','paused')) {
        $pdo->exec("ALTER TABLE exam_adaptive_stats ADD COLUMN `paused` TINYINT(1) NOT NULL DEFAULT 0 AFTER passed_count");
        echo "+ Added exam_adaptive_stats.paused\n";
    }
    if (!$colExists('exam_adaptive_stats','paused_reason')) {
        $pdo->exec("ALTER TABLE exam_adaptive_stats ADD COLUMN `paused_reason` VARCHAR(255) NULL AFTER paused");
        echo "+ Added exam_adaptive_stats.paused_reason\n";
    }

    // 3) Add timestamps
    if (!$colExists('exam_adaptive_stats','created_at')) {
        $pdo->exec("ALTER TABLE exam_adaptive_stats ADD COLUMN `created_at` DATETIME NULL AFTER paused_reason");
        echo "+ Added exam_adaptive_stats.created_at\n";
    }
    if (!$colExists('exam_adaptive_stats','updated_at')) {
        $pdo->exec("ALTER TABLE exam_adaptive_stats ADD COLUMN `updated_at` DATETIME NULL AFTER created_at");
        echo "+ Added exam_adaptive_stats.updated_at\n";
    }

    // 4) Unique key on (flow_id, level_index)
    try {
        // Check if the index exists by querying information_schema
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'exam_adaptive_stats' AND index_name = 'uniq_flow_level'");
        $stmt->execute();
        $indexExists = (bool)$stmt->fetchColumn();

        if (!$indexExists) {
            // First, ensure there are no duplicate rows that would block unique index
            $dupes = $pdo->query("SELECT flow_id, level_index, COUNT(*) c FROM exam_adaptive_stats GROUP BY flow_id, level_index HAVING c>1")->fetchAll();
            if ($dupes) {
                echo "! Warning: Found duplicate stats rows. Collapsing into single row per (flow_id,level_index).\n";
                foreach ($dupes as $d) {
                    $flow = (int)$d['flow_id'];
                    $lvl  = (int)$d['level_index'];
                    $agg = $pdo->prepare("SELECT SUM(attempts_count) a, SUM(passed_count) p FROM exam_adaptive_stats WHERE flow_id=? AND level_index=?");
                    $agg->execute([$flow,$lvl]);
                    $tot = $agg->fetch();
                    $pdo->prepare("DELETE FROM exam_adaptive_stats WHERE flow_id=? AND level_index=?")->execute([$flow,$lvl]);
                    $pdo->prepare("INSERT INTO exam_adaptive_stats (flow_id,level_index,attempts_count,passed_count,paused,paused_reason,created_at,updated_at) VALUES (?,?,?,?,0,NULL,NOW(),NOW())")
                        ->execute([$flow,$lvl,(int)$tot['a'],(int)$tot['p']]);
                }
            }
            $pdo->exec("ALTER TABLE exam_adaptive_stats ADD UNIQUE KEY `uniq_flow_level` (`flow_id`, `level_index`)");
            echo "+ Added unique index exam_adaptive_stats.uniq_flow_level\n";
        } else {
            echo "- Unique key uniq_flow_level already exists, skipping...\n";
        }
    } catch (PDOException $e) {
        // If the error is about duplicate key, just log it and continue
        echo "- Note: Could not check/add unique key (may already exist): " . $e->getMessage() . "\n";
    }

    // 5) Create exam_student_progress
    if (!$tableExists('exam_student_progress')) {
        $pdo->exec("CREATE TABLE `exam_student_progress` (\n  `id` INT AUTO_INCREMENT PRIMARY KEY,\n  `student_id` VARCHAR(64) NOT NULL,\n  `flow_id` INT NOT NULL,\n  `current_level` INT NOT NULL DEFAULT 1,\n  `status` ENUM('in_progress','failed','completed','blocked') NOT NULL DEFAULT 'in_progress',\n  `last_attempt_at` DATETIME NULL,\n  `next_eligible_at` DATETIME NULL,\n  UNIQUE KEY `uniq_student_flow` (`student_id`, `flow_id`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        echo "+ Created table exam_student_progress\n";
    }

    echo "\n✅ Migration complete.\n";

} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
