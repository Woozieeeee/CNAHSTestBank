<?php

class BackupService {
    private $pdo;
    private $backupDir;

    public function __construct(PDO $pdo, string $backupDir) {
        $this->pdo = $pdo;
        $this->backupDir = rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR;
        
        if (!is_dir($this->backupDir)) {
            if (!mkdir($this->backupDir, 0755, true)) {
                throw new Exception("Failed to create backup directory: " . $this->backupDir);
            }
        }
        
        // Protect directory with .htaccess
        $htaccess = $this->backupDir . '.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Order Deny,Allow\nDeny from all");
        }
    }

    public function createBackup(string $format = 'sql'): array {
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.' . $format;
        $filepath = $this->backupDir . $filename;

        try {
            switch (strtolower($format)) {
                case 'sql':
                    $this->dumpSql($filepath);
                    break;
                case 'csv': // Placeholder
                case 'json': // Placeholder
                    throw new Exception("Format '$format' not fully implemented yet.");
                default:
                    throw new Exception("Unsupported backup format: " . $format);
            }

            return [
                'success' => true, 
                'filename' => $filename, 
                'filepath' => $filepath,
                'download_url' => '/NewFolder/admin/backend/api/download_backup.php?file=' . $filename
            ];
        } catch (Throwable $e) {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
            throw $e;
        }
    }

    public function restoreBackup(string $filename): bool {
        // Security check: prevent directory traversal
        $filename = basename($filename);
        $filepath = $this->backupDir . $filename;

        if (!file_exists($filepath)) {
            throw new Exception("Backup file not found: " . $filename);
        }

        // Disable foreign key checks and increase limits
        $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $handle = fopen($filepath, "r");
        if (!$handle) {
            throw new Exception("Unable to open backup file.");
        }

        $query = "";
        try {
            $this->pdo->beginTransaction();
            
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                
                // Skip comments and empty lines
                if (empty($line) || strpos($line, '--') === 0 || strpos($line, '/*') === 0) {
                    continue;
                }

                $query .= $line;

                // If line ends with semicolon, execute query
                if (substr($line, -1) === ';') {
                    try {
                        $this->pdo->exec($query);
                    } catch (PDOException $e) {
                        // Ignore specific errors if needed, or rethrow
                        // For now, we abort on error to ensure integrity
                        throw $e;
                    }
                    $query = "";
                }
            }
            
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        } finally {
            fclose($handle);
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        }

        return true;
    }

    public function cleanupOldBackups(int $retentionDays): int {
        if ($retentionDays <= 0) return 0;

        $count = 0;
        $files = glob($this->backupDir . '*.sql');
        $now = time();
        $limit = $retentionDays * 24 * 60 * 60;

        foreach ($files as $file) {
            if (is_file($file)) {
                if ($now - filemtime($file) >= $limit) {
                    @unlink($file);
                    $count++;
                }
            }
        }
        return $count;
    }

    private function dumpSql(string $filepath): void {
        $handle = fopen($filepath, 'w');
        if (!$handle) {
            throw new Exception("Cannot open file for writing: " . $filepath);
        }

        fwrite($handle, "-- Database Backup: " . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n\n");

        $tables = $this->pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            try {
                // Get Create Table Statement
                $stmt = $this->pdo->query("SHOW CREATE TABLE `$table`");
                $row = $stmt->fetch(PDO::FETCH_NUM);
                
                fwrite($handle, "\n-- Table structure for table `$table`\n");
                fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");
                fwrite($handle, $row[1] . ";\n\n");

                // Get Data
                fwrite($handle, "-- Dumping data for table `$table`\n");
                $rows = $this->pdo->query("SELECT * FROM `$table`");
                $rows->setFetchMode(PDO::FETCH_ASSOC);

                while ($row = $rows->fetch()) {
                    $columns = array_map(function($value) {
                        if ($value === null) return "NULL";
                        return $this->pdo->quote($value);
                    }, array_values($row));
                    
                    $sql = "INSERT INTO `$table` VALUES (" . implode(", ", $columns) . ");\n";
                    fwrite($handle, $sql);
                }
                fwrite($handle, "\n");
            } catch (PDOException $e) {
                // Log warning in the backup file and server log, then continue
                fwrite($handle, "-- WARNING: Failed to dump table `$table`. Error: " . $e->getMessage() . "\n\n");
                error_log("Backup Warning: Failed to dump table `$table`. " . $e->getMessage());
                // Continue to next table
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }
}
