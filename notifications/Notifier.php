<?php
// notifications/Notifier.php
// Centralized notification fan-out service

class Notifier {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->ensureSchema();
    }

    // Public API
    public function notifyUsers(array $userIds, string $message, string $type = 'info', string $title = 'Notification', ?string $link = null): void {
        if (empty($userIds) || $message === '') return;
        
        // Ensure columns exist (best effort)
        $this->ensureExtendedSchema();
        
        $stmt = $this->pdo->prepare("INSERT INTO notifications (user_id, message, type, title, link, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
        foreach (array_unique(array_map('intval', $userIds)) as $uid) {
            if ($uid > 0) {
                $stmt->execute([$uid, $message, $type, $title, $link]);
            }
        }
    }

    public function notifySuperAdmins(string $message, string $type = 'info', string $title = 'System', ?string $link = null): void {
        $ids = $this->getActiveUserIdsByRole('super_admin');
        $this->notifyUsers($ids, $message, $type, $title, $link);
    }

    public function notifyAdmins(string $message, bool $includeSuperAdmins = false, string $type = 'info', string $title = 'Admin Alert', ?string $link = null): void {
        $ids = $this->getActiveUserIdsByRole('admin');
        if ($includeSuperAdmins) {
            $ids = array_merge($ids, $this->getActiveUserIdsByRole('super_admin'));
        }
        $this->notifyUsers($ids, $message, $type, $title, $link);
    }

    public function notifyFaculty(string $message, string $type = 'info', string $title = 'Faculty Notice', ?string $link = null): void {
        $ids = $this->getActiveUserIdsByRole('faculty');
        $this->notifyUsers($ids, $message, $type, $title, $link);
    }

    public function notifyStudents(string $message, string $type = 'info', string $title = 'Student Notice', ?string $link = null): void {
        $ids = $this->getActiveUserIdsByRole('student');
        $this->notifyUsers($ids, $message, $type, $title, $link);
    }

    public function notifyAllRoles(string $message, string $type = 'info', string $title = 'Announcement', ?string $link = null): void {
        $roles = ['super_admin','admin','faculty','student'];
        $all = [];
        foreach ($roles as $r) {
            $all = array_merge($all, $this->getActiveUserIdsByRole($r));
        }
        $this->notifyUsers($all, $message, $type, $title, $link);
    }

    // Internal helpers
    private function ensureSchema(): void {
        try {
            // Ensure notifications table exists with required columns
            $cols = $this->describeTable('notifications');
            if (!isset($cols['is_read'])) {
                // Add is_read if missing
                $this->pdo->exec("ALTER TABLE notifications ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message");
            }
            if (!isset($cols['is_starred'])) {
                // Add is_starred if missing
                $this->pdo->exec("ALTER TABLE notifications ADD COLUMN is_starred TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read");
            }
            // Migrate read_status -> is_read if legacy column exists
            $cols = $this->describeTable('notifications');
            if (isset($cols['read_status']) && isset($cols['is_read'])) {
                $this->pdo->exec("UPDATE notifications SET is_read = COALESCE(read_status, 0) WHERE 1");
                try { $this->pdo->exec("ALTER TABLE notifications DROP COLUMN read_status"); } catch (Throwable $t) { /* ignore */ }
            }
            $this->ensureExtendedSchema($cols);
        } catch (Throwable $e) {
            // best-effort, do not block
        }
    }
    
    private function ensureExtendedSchema(?array $cols = null): void {
        if ($cols === null) $cols = $this->describeTable('notifications');
        try {
            if (!isset($cols['type'])) {
                $this->pdo->exec("ALTER TABLE notifications ADD COLUMN type VARCHAR(32) DEFAULT 'info' AFTER message");
            }
            if (!isset($cols['title'])) {
                $this->pdo->exec("ALTER TABLE notifications ADD COLUMN title VARCHAR(255) DEFAULT 'Notification' AFTER id");
            }
            if (!isset($cols['link'])) {
                $this->pdo->exec("ALTER TABLE notifications ADD COLUMN link VARCHAR(255) DEFAULT NULL AFTER type");
            }
             if (!isset($cols['category'])) {
                $this->pdo->exec("ALTER TABLE notifications ADD COLUMN category VARCHAR(50) DEFAULT 'general' AFTER type");
            }
        } catch (Throwable $e) {}
    }

    private function describeTable(string $table): array {
        $stmt = $this->pdo->query("DESCRIBE `".$table."`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $r) {
            $map[$r['Field']] = $r;
        }
        return $map;
    }

    private function getActiveUserIdsByRole(string $role): array {
        switch ($role) {
            case 'super_admin':
                $sql = "SELECT u.id FROM users u INNER JOIN super_admins sa ON sa.user_id = u.id WHERE u.status = 'active'";
                break;
            case 'admin':
                $sql = "SELECT u.id FROM users u INNER JOIN admins a ON a.user_id = u.id WHERE u.status = 'active'";
                break;
            case 'faculty':
                // faculty table is present in schema .sql files
                $sql = "SELECT u.id FROM users u INNER JOIN faculty f ON f.user_id = u.id WHERE u.status = 'active'";
                break;
            case 'student':
                $sql = "SELECT u.id FROM users u INNER JOIN students s ON s.user_id = u.id WHERE u.status = 'active'";
                break;
            default:
                return [];
        }
        try {
            $stmt = $this->pdo->query($sql);
            return array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id'));
        } catch (Throwable $e) {
            return [];
        }
    }
}
