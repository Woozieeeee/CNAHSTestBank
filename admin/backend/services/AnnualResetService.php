<?php

require_once __DIR__ . '/BackupService.php';

class AnnualResetService {
    private $pdo;
    private $backupService;

    public function __construct(PDO $pdo, BackupService $backupService) {
        $this->pdo = $pdo;
        $this->backupService = $backupService;
    }

    public function performReset(): array {
        // 1. Create a Safety Backup First
        try {
            $backupResult = $this->backupService->createBackup('sql');
        } catch (Throwable $e) {
            throw new Exception("Annual Reset Aborted: Failed to create safety backup. " . $e->getMessage());
        }

        // 2. Perform the Reset (Truncate Tables)
        try {
            $this->pdo->beginTransaction();

            // Disable foreign key checks to allow truncation
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS=0");

            // Tables to truncate based on user requirements:
            // "subject of the faculty should be preserve but the section is not"
            // - Preserved: courses (Subjects), users (Faculty/Students), exams, resources
            // - Reset: schedule (Sections), course_enrollments (Students in sections), exam_attempts (History)
            
            $tablesToTruncate = [
                'course_enrollments', // Clear student enrollments
                'schedule',           // Clear sections/schedules
                'exam_attempts',      // Clear exam history
                'exam_answers',       // Clear specific answers
                'violations',         // Clear violation reports
                'notifications',      // Clear old notifications
                // 'audit_logs'       // Optional: keeping audit logs for security reference
            ];

            foreach ($tablesToTruncate as $table) {
                $this->pdo->exec("TRUNCATE TABLE `$table`");
            }

            // Re-enable foreign key checks
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS=1");

            // Update system settings to record this reset
            $now = date('Y-m-d H:i:s');
            $stmt = $this->pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('annual_last_reset_at', :v) ON DUPLICATE KEY UPDATE setting_value = :v");
            $stmt->execute([':v' => $now]);

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Annual reset completed successfully.',
                'backup_file' => $backupResult['filename'],
                'reset_at' => $now
            ];

        } catch (Throwable $e) {
            $this->pdo->rollBack();
            // Attempt to restore FK checks just in case
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS=1");
            throw new Exception("Annual Reset Failed: " . $e->getMessage());
        }
    }
}
