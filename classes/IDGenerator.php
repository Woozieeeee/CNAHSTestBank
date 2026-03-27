<?php
require_once __DIR__ . '/../config/database.php';

class IDGenerator {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Generate a new student ID
     * Format: YY-XXXXX (e.g., 24-08364)
     * YY = Current year (last 2 digits)
     * XXXXX = Sequential number
     */
    public function generateStudentID() {
        try {
            $stmt = $this->conn->prepare("CALL generate_student_id(@new_id)");
            $stmt->execute();
            
            $stmt = $this->conn->query("SELECT @new_id as new_id");
            $result = $stmt->fetch();
            
            return $result['new_id'];
        } catch (PDOException $e) {
            error_log("Error generating student ID: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Generate a new faculty ID
     * Format: FAC-YYYY-XXXX (e.g., FAC-2024-0001)
     * FAC = Faculty prefix
     * YYYY = Current year
     * XXXX = Sequential number
     */
    public function generateFacultyID() {
        try {
            $stmt = $this->conn->prepare("CALL generate_faculty_id(@new_id)");
            $stmt->execute();
            
            $stmt = $this->conn->query("SELECT @new_id as new_id");
            $result = $stmt->fetch();
            
            return $result['new_id'];
        } catch (PDOException $e) {
            error_log("Error generating faculty ID: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Validate student ID format
     * @param string $studentID
     * @return bool
     */
    public function validateStudentID($studentID) {
        return preg_match('/^[0-9]{2}-[0-9]{5}$/', $studentID) === 1;
    }
    
    /**
     * Validate faculty ID format
     * @param string $facultyID
     * @return bool
     */
    public function validateFacultyID($facultyID) {
        return preg_match('/^FAC-[0-9]{4}-[0-9]{4}$/', $facultyID) === 1;
    }
    
    /**
     * Check if student ID exists
     * @param string $studentID
     * @return bool
     */
    public function studentIDExists($studentID) {
        $query = "SELECT id FROM students WHERE student_id = :student_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':student_id', $studentID);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Check if faculty ID exists
     * @param string $facultyID
     * @return bool
     */
    public function facultyIDExists($facultyID) {
        $query = "SELECT id FROM faculty WHERE faculty_id = :faculty_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':faculty_id', $facultyID);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
} 