<?php
class Database {
    private static $instance = null;
    private $connection = null;
    private $config = [
        'host' => 'localhost',
        'dbname' => 'exam_system',
        'username' => 'root',
        'password' => '',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]
    ];
    
    private function __construct() {
        $this->connect();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        // Reconnect if connection is lost
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }
    
    private function connect() {
        try {
            // Try to connect to existing database
            $this->connection = new PDO(
                "mysql:host={$this->config['host']};dbname={$this->config['dbname']};charset=utf8mb4",
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );
            
            error_log("Successfully connected to database: {$this->config['dbname']}");
            
        } catch (PDOException $e) {
            if ($e->getCode() === 1049) { // Database doesn't exist
                $this->createDatabase();
            } else {
                error_log("Database connection failed: " . $e->getMessage());
                throw new Exception("Database connection failed: " . $e->getMessage());
            }
        }
    }
    
    private function createDatabase() {
        try {
            // Connect without database name
            $tempConn = new PDO(
                "mysql:host={$this->config['host']}",
                $this->config['username'],
                $this->config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            
            // Create database
            $tempConn->exec("CREATE DATABASE IF NOT EXISTS `{$this->config['dbname']}` 
                           CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Connect to the new database
            $this->connection = new PDO(
                "mysql:host={$this->config['host']};dbname={$this->config['dbname']};charset=utf8mb4",
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );
            
            error_log("Successfully created and connected to database: {$this->config['dbname']}");
            
            // Create tables
            $this->createTables();
            
        } catch (PDOException $e) {
            error_log("Failed to create database: " . $e->getMessage());
            throw new Exception("Failed to create database: " . $e->getMessage());
        }
    }
    
    private function createTables() {
        try {
            $sql = [
                // Users table
                "CREATE TABLE IF NOT EXISTS `users` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `username` varchar(50) NOT NULL,
                    `password` varchar(255) NOT NULL,
                    `email` varchar(100) NOT NULL,
                    `full_name` varchar(100) NOT NULL,
                    `role` enum('admin','faculty','student') NOT NULL,
                    `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
                    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    `last_login` datetime DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `username` (`username`),
                    UNIQUE KEY `email` (`email`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                
                // Super admins table
                "CREATE TABLE IF NOT EXISTS `super_admins` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) NOT NULL,
                    `is_system_admin` tinyint(1) NOT NULL DEFAULT '0',
                    `last_login` datetime DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `user_id` (`user_id`),
                    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ];
            
            foreach ($sql as $query) {
                $this->connection->exec($query);
            }
            
            // Create default super admin if not exists
            $this->createDefaultSuperAdmin();
            
        } catch (PDOException $e) {
            error_log("Failed to create tables: " . $e->getMessage());
            throw new Exception("Failed to create database tables: " . $e->getMessage());
        }
    }
    
    private function createDefaultSuperAdmin() {
        $defaultUsername = 'superadmin';
        $defaultPassword = password_hash('password', PASSWORD_DEFAULT);
        $defaultEmail = 'superadmin@example.com';
        
        // Check if superadmin already exists
        $stmt = $this->connection->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$defaultUsername]);
        
        if ($stmt->rowCount() === 0) {
            // Create user
            $stmt = $this->connection->prepare("
                INSERT INTO users 
                (username, password, email, full_name, role, status) 
                VALUES (?, ?, ?, 'Super Administrator', 'admin', 'active')
            ");
            $stmt->execute([$defaultUsername, $defaultPassword, $defaultEmail]);
            
            $userId = $this->connection->lastInsertId();
            
            // Make super admin
            $stmt = $this->connection->prepare("
                INSERT INTO super_admins (user_id, is_system_admin) 
                VALUES (?, 1)
            ");
            $stmt->execute([$userId]);
            
            error_log("Created default superadmin with username: superadmin and password: password");
        }
    }
    
    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
