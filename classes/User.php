<?php
require_once __DIR__ . '/../config/database.php';

class User {
    protected $conn;
    protected $table_name = "users";
    
    public $id;
    public $username;
    public $password;
    public $email;
    public $full_name;
    public $role;
    public $status;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // Create new user
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (username, password, email, full_name, role, status)
                VALUES
                (:username, :password, :email, :full_name, :role, :status)";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize and hash password
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->password = password_hash($this->password, PASSWORD_DEFAULT);
        
        // Bind values
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":full_name", $this->full_name);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":status", $this->status);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
    
    // Login user
    public function login($username, $password) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE username = :username AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            if(password_verify($password, $row['password'])) {
                // Start session and store user data
                session_start();
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['full_name'] = $row['full_name'];
                
                // Update last login
                $this->updateLastLogin($row['id']);
                
                return true;
            }
        }
        return false;
    }
    
    // Update last login
    protected function updateLastLogin($user_id) {
        $table = $this->getRoleTable();
        if($table) {
            $query = "UPDATE " . $table . " SET last_login = CURRENT_TIMESTAMP WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
        }
    }
    
    // Get role-specific table name
    protected function getRoleTable() {
        switch($this->role) {
            case 'super_admin':
                return 'super_admins';
            case 'admin':
                return 'admins';
            case 'faculty':
                return 'faculty';
            case 'student':
                return 'students';
            default:
                return null;
        }
    }
    
    // Check if user exists
    public function userExists($username, $email) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE username = :username OR email = :email";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Get user by ID
    public function getUserById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    // Update user
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET
                    email = :email,
                    full_name = :full_name,
                    status = :status
                WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        
        // Bind values
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":full_name", $this->full_name);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
    
    // Change password
    public function changePassword($new_password) {
        $query = "UPDATE " . $this->table_name . "
                SET password = :password
                WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":id", $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
    
    // Logout user
    public function logout() {
        session_start();
        session_unset();
        session_destroy();
        return true;
    }
} 