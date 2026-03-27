<?php
require_once __DIR__ . '/../config/database.php';

try {
    echo "Applying migrations...\n";

    // 1. Add columns to 'exams'
    try {
        $pdo->exec("ALTER TABLE exams ADD COLUMN mode ENUM('async', 'sync_room') DEFAULT 'async'");
        echo "Added 'mode' to exams.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "'mode' already exists in exams.\n";
        } else {
            throw $e;
        }
    }

    try {
        $pdo->exec("ALTER TABLE exams ADD COLUMN room_status ENUM('closed', 'lobby_open', 'in_progress', 'paused', 'ended') DEFAULT 'closed'");
        echo "Added 'room_status' to exams.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "'room_status' already exists in exams.\n";
        } else {
            throw $e;
        }
    }

    try {
        $pdo->exec("ALTER TABLE exams ADD COLUMN room_key VARCHAR(10) NULL");
        echo "Added 'room_key' to exams.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "'room_key' already exists in exams.\n";
        } else {
            throw $e;
        }
    }

    // 2. Add columns to 'exam_sessions'
    try {
        $pdo->exec("ALTER TABLE exam_sessions ADD COLUMN connection_status ENUM('offline', 'waiting', 'active', 'disconnected') DEFAULT 'offline'");
        echo "Added 'connection_status' to exam_sessions.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "'connection_status' already exists in exam_sessions.\n";
        } else {
            throw $e;
        }
    }

    try {
        $pdo->exec("ALTER TABLE exam_sessions ADD COLUMN last_heartbeat TIMESTAMP NULL");
        echo "Added 'last_heartbeat' to exam_sessions.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "'last_heartbeat' already exists in exam_sessions.\n";
        } else {
            throw $e;
        }
    }

    echo "Migration completed successfully.\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
