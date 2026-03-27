<?php
/**
 * Unified Database Connection Class
 * Used across all portals (Student, Faculty, Admin, Super Admin)
 * 
 * @package Shared
 * @version 1.0.0
 * @date 2025-10-12
 */

class SharedDatabase {
    private static $instance = null;
    private $connection = null;
    
    // Database configuration
    private $host = 'localhost';
    private $dbname = 'exam_system';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $timezone = '+08:00';
    
    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        // Set PHP timezone
        date_default_timezone_set('Asia/Manila');
        
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '{$this->timezone}'"
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new Exception("Database connection failed. Please contact system administrator.");
        }
    }
    
    /**
     * Get singleton instance
     * 
     * @return SharedDatabase
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     * 
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Begin transaction
     * 
     * @return bool
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Commit transaction
     * 
     * @return bool
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     * 
     * @return bool
     */
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    /**
     * Get last insert ID
     * 
     * @return string
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Execute a query
     * 
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw $e;
        }
    }
    
    /**
     * Fetch single row
     * 
     * @param string $sql
     * @param array $params
     * @return array|false
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Fetch all rows
     * 
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Insert record
     * 
     * @param string $table
     * @param array $data
     * @return string Last insert ID
     */
    public function insert($table, $data) {
        $fields = array_keys($data);
        $values = array_values($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $fields) . "`) 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->query($sql, $values);
        return $this->lastInsertId();
    }
    
    /**
     * Update record
     * 
     * @param string $table
     * @param array $data
     * @param string $where
     * @param array $whereParams
     * @return int Affected rows
     */
    public function update($table, $data, $where, $whereParams = []) {
        $fields = [];
        $values = [];
        
        foreach ($data as $field => $value) {
            $fields[] = "`{$field}` = ?";
            $values[] = $value;
        }
        
        $sql = "UPDATE `{$table}` SET " . implode(', ', $fields) . " WHERE {$where}";
        $stmt = $this->query($sql, array_merge($values, $whereParams));
        
        return $stmt->rowCount();
    }
    
    /**
     * Delete record
     * 
     * @param string $table
     * @param string $where
     * @param array $whereParams
     * @return int Affected rows
     */
    public function delete($table, $where, $whereParams = []) {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->query($sql, $whereParams);
        return $stmt->rowCount();
    }
    
    /**
     * Check if record exists
     * 
     * @param string $table
     * @param string $where
     * @param array $whereParams
     * @return bool
     */
    public function exists($table, $where, $whereParams = []) {
        $sql = "SELECT 1 FROM `{$table}` WHERE {$where} LIMIT 1";
        $result = $this->fetchOne($sql, $whereParams);
        return $result !== false;
    }
    
    /**
     * Count records
     * 
     * @param string $table
     * @param string $where
     * @param array $whereParams
     * @return int
     */
    public function count($table, $where = '1=1', $whereParams = []) {
        $sql = "SELECT COUNT(*) as count FROM `{$table}` WHERE {$where}";
        $result = $this->fetchOne($sql, $whereParams);
        return (int)($result['count'] ?? 0);
    }
}

if (!class_exists('Database')) {
    class Database {
        public static function getInstance() {
            return SharedDatabase::getInstance();
        }
    }
}
