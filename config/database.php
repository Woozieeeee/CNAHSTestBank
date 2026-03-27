<?php
// Load main configuration
require_once __DIR__ . '/app.php';

// Database connection configuration
$dbHost = defined('DB_HOST') ? DB_HOST : 'localhost';
$dbName = defined('DB_NAME') ? DB_NAME : 'exam_system';
$dbUser = defined('DB_USER') ? DB_USER : 'root';
$dbPass = defined('DB_PASS') ? DB_PASS : '';

// Set PDO options
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

try {
    // Create PDO instance
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        $options
    );
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    // Let calling script handle the exception
    throw $e;
}

function getAllNotifications($userId, $userRole, $conn) {
    // For super admin, get all notifications
    if ($userRole === 'super_admin') {
        $stmt = $conn->prepare("SELECT * FROM notifications ORDER BY created_at DESC");
        $stmt->execute();
    } 
    // For regular admin, get only their notifications
    else {
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }
    
    $result = $stmt->get_result();
    $notifications = [];
    
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'notifications' => $notifications]);
}

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn = null;
    private $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        PDO::ATTR_TIMEOUT => 5, // 5 second connection timeout
        PDO::ATTR_PERSISTENT => false // Use non-persistent connections
    ];
    
    // Log file path
    private $logFile;

    public function __construct() {
        // Set up logging
        $logDir = __DIR__ . '/../logs';
        if (!file_exists($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $this->logFile = $logDir . '/database_errors.log';
        
        // Set error log for this class
        ini_set('error_log', $this->logFile);
    }
    
    private function logError($message, $context = []) {
        $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $message;
        if (!empty($context)) {
            $logMessage .= ' ' . json_encode($context, JSON_PRETTY_PRINT);
        }
        error_log($logMessage);
    }
    
    /**
     * Handle database creation if it doesn't exist
     * 
     * @throws PDOException If database creation fails
     */
    private function handleDatabaseCreation() {
        $tempConn = null;
        
        try {
            $this->logError('Database does not exist, attempting to create it');
            
            // Connect without database name
            $tempConn = new PDO(
                "mysql:host={$this->host}",
                $this->username,
                $this->password,
                $this->options
            );
            
            // Create the database with proper character set and collation
            $createDbSql = "CREATE DATABASE IF NOT EXISTS `{$this->db_name}` 
                          CHARACTER SET utf8mb4 
                          COLLATE utf8mb4_unicode_ci";
            
            $tempConn->exec($createDbSql);
            $this->logError('Database created successfully');
            
            // Create required tables if they don't exist
            $this->createDatabaseSchema($tempConn);
            
        } catch (PDOException $e) {
            $this->logError('Failed to create database', [
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ]);
            throw new PDOException('Failed to create database: ' . $e->getMessage(), 0, $e);
        } finally {
            // Always close the temporary connection
            $tempConn = null;
        }
    }
    
    /**
     * Create required database tables
     * 
     * @param PDO $conn Database connection
     */
    private function createDatabaseSchema($conn) {
        try {
            // Switch to the newly created database
            $conn->exec("USE `{$this->db_name}`");
            
            // Create users table if it doesn't exist
            $sql = "CREATE TABLE IF NOT EXISTS `users` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `username` varchar(50) NOT NULL,
                `password` varchar(255) NOT NULL,
                `email` varchar(100) DEFAULT NULL,
                `full_name` varchar(100) DEFAULT NULL,
                `status` enum('active','inactive') DEFAULT 'active',
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `username` (`username`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            $conn->exec($sql);
            
            // Create super_admins table if it doesn't exist
            $sql = "CREATE TABLE IF NOT EXISTS `super_admins` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `is_system_admin` tinyint(1) DEFAULT 0,
                `last_login` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `user_id` (`user_id`),
                CONSTRAINT `super_admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            $conn->exec($sql);
            
            // Create admins table if it doesn't exist
            $sql = "CREATE TABLE IF NOT EXISTS `admins` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `user_id` (`user_id`),
                CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            $conn->exec($sql);

            // Create resource_progress table if it doesn't exist
            $sql = "CREATE TABLE IF NOT EXISTS `resource_progress` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `resource_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `progress_percent` decimal(5,2) DEFAULT 0.00,
                `last_position` int(11) DEFAULT 0,
                `completed` tinyint(1) DEFAULT 0,
                `last_accessed_at` timestamp NULL DEFAULT NULL,
                `completed_at` timestamp NULL DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `user_resource_unique` (`user_id`, `resource_id`),
                KEY `resource_id` (`resource_id`),
                KEY `user_id` (`user_id`),
                CONSTRAINT `resource_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            $conn->exec($sql);
            
            $this->logError('Database schema created successfully');
            
        } catch (PDOException $e) {
            $this->logError('Failed to create database schema', [
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ]);
            throw new PDOException('Failed to initialize database schema: ' . $e->getMessage(), 0, $e);
        }
    }

    public function getConnection($maxRetries = 2) {
        $attempt = 0;
        $lastError = null;
        
        while ($attempt <= $maxRetries) {
            // Return existing connection if available and valid
            if ($this->conn !== null) {
                try {
                    // Test the connection with a simple query
                    $this->conn->query('SELECT 1');
                    return $this->conn;
                } catch (PDOException $e) {
                    $this->logError('Existing connection failed, attempting to reconnect...', [
                        'attempt' => $attempt + 1,
                        'error' => $e->getMessage(),
                        'code' => $e->getCode()
                    ]);
                    $this->conn = null; // Clear the failed connection
                    $lastError = $e;
                }
            }
            
            // If we've reached max retries, break the loop
            if ($attempt >= $maxRetries) {
                break;
            }
            
            // Attempt to establish a new connection
            try {
                $this->logError('Attempting to connect to database', [
                    'attempt' => $attempt + 1,
                    'host' => $this->host,
                    'database' => $this->db_name
                ]);
                
                $this->conn = new PDO(
                    "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                    $this->username,
                    $this->password,
                    $this->options
                );
                
                $this->logError('Database connection successful');
                return $this->conn;
                
            } catch (PDOException $e) {
                $lastError = $e;
                $errorInfo = [
                    'attempt' => $attempt + 1,
                    'error' => $e->getMessage(),
                    'code' => $e->getCode()
                ];
                
                // Special handling for database doesn't exist error
                if ($e->getCode() === 1049) {
                    $this->handleDatabaseCreation();
                    continue; // Retry connection after creating database
                }
                
                $this->logError('Connection attempt failed', $errorInfo);
                
                // Add a small delay before retry (exponential backoff)
                $delay = 100000 * (2 ** $attempt); // 100ms, 200ms, 400ms...
                usleep($delay);
            }
            
            $attempt++;
        }
        
        // If we get here, all connection attempts failed
        $this->logError('All connection attempts failed', [
            'last_error' => $lastError ? $lastError->getMessage() : 'Unknown error',
            'code' => $lastError ? $lastError->getCode() : 0
        ]);
        
        throw new PDOException('Could not connect to the database after multiple attempts. Please try again later.');
    }
}
