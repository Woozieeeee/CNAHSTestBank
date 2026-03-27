<?php
// admin/backend/cron/scheduler.php

// 1. Setup Environment
// Ensure we are running in CLI mode (mostly for safety, though XAMPP might allow HTTP access if misconfigured)
if (php_sapi_name() !== 'cli' && !defined('CLI_MODE')) {
    // Optional: Deny web access if strictly CLI
    // die('Access Denied'); 
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Correct paths relative to this file
// cron is in admin/backend/cron
// config is in ../../../config
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../services/BackupService.php';
require_once __DIR__ . '/../services/AnnualResetService.php';

// 2. Fetch Settings
function getSettings($pdo) {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

try {
    echo "[" . date('Y-m-d H:i:s') . "] Scheduler Started\n";
    
    // $pdo is available from database.php
    if (!isset($pdo)) {
        throw new Exception("Database connection not initialized.");
    }
    
    $settings = getSettings($pdo);
    
    // --- TASK 1: AUTO BACKUP ---
    if (($settings['enable_auto_backup'] ?? '0') === '1') {
        $frequency = $settings['backup_frequency'] ?? 'daily';
        $lastBackup = $settings['last_auto_backup_at'] ?? null;
        
        $shouldRun = false;
        
        if (!$lastBackup) {
            $shouldRun = true;
        } else {
            $lastTime = strtotime($lastBackup);
            $now = time();
            $diff = $now - $lastTime;
            
            // Allow a small buffer (e.g. run if it's been > 23 hours for daily) to account for slight scheduler drift
            switch ($frequency) {
                case 'daily':
                    if ($diff >= 82800) $shouldRun = true; // 23 hours
                    break;
                case 'weekly':
                    if ($diff >= 604800) $shouldRun = true; // 7 days
                    break;
                case 'monthly':
                    if ($diff >= 2592000) $shouldRun = true; // 30 days
                    break;
                default:
                    // Default to daily if unknown
                    if ($diff >= 82800) $shouldRun = true;
            }
        }
        
        if ($shouldRun) {
            echo "Starting Auto Backup...\n";
            $backupDir = __DIR__ . '/../../backups';
            $backupService = new BackupService($pdo, $backupDir);
            $result = $backupService->createBackup('sql');
            
            if ($result['success']) {
                echo "Backup Success: " . $result['filename'] . "\n";
                // Update last run time
                $now = date('Y-m-d H:i:s');
                $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('last_auto_backup_at', :v1) ON DUPLICATE KEY UPDATE setting_value = :v2");
                $stmt->execute([':v1' => $now, ':v2' => $now]);

                // Cleanup Old Backups
                $retention = (int)($settings['backup_retention'] ?? 30);
                if ($retention > 0) {
                    $deleted = $backupService->cleanupOldBackups($retention);
                    if ($deleted > 0) {
                        echo "Cleanup: Deleted $deleted old backup(s).\n";
                    }
                }
            } else {
                echo "Backup Failed: " . ($result['message'] ?? 'Unknown error') . "\n";
            }
        } else {
            echo "Auto Backup not due yet. Last run: " . ($lastBackup ?? 'Never') . "\n";
        }
    } else {
        echo "Auto Backup disabled.\n";
    }
    
    // --- TASK 2: ANNUAL RESET ---
    if (($settings['annual_reset_enabled'] ?? '0') === '1') {
        $resetDateStr = $settings['annual_reset_date'] ?? ''; // e.g. "06-01" (MM-DD)
        
        if ($resetDateStr) {
            $today = date('m-d');
            
            if ($today === $resetDateStr) {
                $lastReset = $settings['annual_last_reset_at'] ?? null;
                $alreadyResetThisYear = false;
                
                if ($lastReset) {
                    $lastYear = date('Y', strtotime($lastReset));
                    $currentYear = date('Y');
                    if ($lastYear === $currentYear) {
                        $alreadyResetThisYear = true;
                    }
                }
                
                if (!$alreadyResetThisYear) {
                    echo "Starting Annual Reset...\n";
                    $backupDir = __DIR__ . '/../../backups';
                    $backupService = new BackupService($pdo, $backupDir);
                    $resetService = new AnnualResetService($pdo, $backupService);
                    
                    // performReset returns array with success boolean
                    $result = $resetService->performReset();
                    
                    if ($result['success']) {
                        echo "Annual Reset Success.\n";
                        // Note: Service automatically updates 'annual_last_reset_at'
                    } else {
                        echo "Annual Reset Failed.\n";
                    }
                } else {
                    echo "Annual Reset already performed this year.\n";
                }
            } else {
                echo "Not Reset Date (Today: $today, Target: $resetDateStr).\n";
            }
        } else {
            echo "Annual Reset date not configured.\n";
        }
    } else {
        echo "Annual Reset disabled.\n";
    }
    
    echo "[" . date('Y-m-d H:i:s') . "] Scheduler Finished\n";

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
