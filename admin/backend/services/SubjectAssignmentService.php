<?php
// admin/backend/services/SubjectAssignmentService.php

require_once __DIR__ . '/../../../config/database.php';

class SubjectAssignmentService {
    private $pdo;
    private $hasAssignedAt;

    public function __construct() {
        $db = new Database();
        $this->pdo = $db->getConnection();
        $this->checkSchema();
    }

    /**
     * One-time check for schema compatibility (e.g., missing columns)
     */
    private function checkSchema() {
        // Check for 'assigned_at' in faculty_courses
        $this->hasAssignedAt = false;
        try {
            $cols = $this->pdo->query("SHOW COLUMNS FROM faculty_courses LIKE 'assigned_at'")->fetchAll();
            if (count($cols) > 0) {
                $this->hasAssignedAt = true;
            }
        } catch (Exception $e) {
            // Log warning but don't fail
            error_log("Schema check warning: " . $e->getMessage());
        }
    }

    /**
     * Get all subjects for a section, including assigned faculty.
     * 
     * @param int $sectionId
     * @return array
     */
    public function getSectionSubjects(int $sectionId): array {
        if ($sectionId <= 0) return [];

        // Ensure strictly scoped query
        $sql = "
            SELECT 
                c.id, 
                c.course_name AS name, 
                c.course_code AS code,
                GROUP_CONCAT(
                    DISTINCT CONCAT(u.last_name, ', ', u.first_name)
                    ORDER BY u.last_name
                    SEPARATOR ' | '
                ) as faculty_clean,
                -- Return raw faculty IDs for frontend logic if needed
                GROUP_CONCAT(DISTINCT u.id) as faculty_ids
            FROM section_subjects ss
            JOIN courses c ON c.id = ss.course_id
            -- Strict Join: Only get faculty assigned to THIS section AND THIS subject
            LEFT JOIN section_faculty sf ON sf.section_id = ss.section_id AND sf.course_id = ss.course_id
            LEFT JOIN users u ON u.id = sf.faculty_id
            WHERE ss.section_id = ?
            GROUP BY c.id
            ORDER BY c.course_code ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$sectionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get list of instructors assigned to a specific subject in a section.
     * Used for populating the modal's 'Already Assigned' list.
     * 
     * @param int $sectionId
     * @param int $subjectId
     * @return array
     */
    public function getAssignedInstructors(int $sectionId, int $subjectId): array {
        if ($sectionId <= 0) return [];

        $sql = "
            SELECT DISTINCT u.id, u.first_name, u.last_name, u.username
            FROM section_faculty sf
            JOIN users u ON u.id = sf.faculty_id
            WHERE sf.section_id = ? 
        ";
        $params = [$sectionId];

        // Strict subject filtering
        if ($subjectId > 0) {
            $sql .= " AND sf.course_id = ?";
            $params[] = $subjectId;
        } else {
             // If no subject ID provided, we return empty or maybe all faculty in section?
             // But for the modal 'Already Assigned' list, we specifically need the subject context.
             // If subjectId is 0, we should probably return empty to avoid confusion.
             return [];
        }

        $sql .= " ORDER BY u.last_name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format names for frontend
        foreach ($rows as &$row) {
            $row['name'] = $row['last_name'] . ', ' . $row['first_name'];
        }
        return $rows;
    }

    /**
     * Assign instructors to a subject in a section.
     * REPLACES any existing assignments for that subject to prevent stacking.
     * 
     * @param int $sectionId
     * @param int $subjectId
     * @param array $instructorIds
     * @return array Result stats
     */
    public function assignInstructors(int $sectionId, int $subjectId, array $instructorIds): array {
        if ($sectionId <= 0 || $subjectId <= 0) {
            throw new InvalidArgumentException("Invalid Section ID or Subject ID");
        }

        try {
            $this->pdo->beginTransaction();

            // 1. Clean up existing assignments for this specific subject/section combo
            // This enforces the "Replace" behavior requested by the user
            $delStmt = $this->pdo->prepare("DELETE FROM section_faculty WHERE section_id = ? AND course_id = ?");
            $delStmt->execute([$sectionId, $subjectId]);
            $deletedCount = $delStmt->rowCount();

            // 2. Prepare Insert Statements
            $insSF = $this->pdo->prepare('INSERT INTO section_faculty (section_id, faculty_id, course_id, status) VALUES (?, ?, ?, "active")');
            
            // Global registry insert (faculty_courses)
            if ($this->hasAssignedAt) {
                $insFC = $this->pdo->prepare('INSERT IGNORE INTO faculty_courses (faculty_id, course_id, assigned_at) VALUES (?, ?, NOW())');
            } else {
                $insFC = $this->pdo->prepare('INSERT IGNORE INTO faculty_courses (faculty_id, course_id) VALUES (?, ?)');
            }

            $addedCount = 0;
            foreach ($instructorIds as $iid) {
                $fid = (int)$iid;
                if ($fid <= 0) continue;

                // Add to global registry
                if ($this->hasAssignedAt) {
                    $insFC->execute([$fid, $subjectId]);
                } else {
                    $insFC->execute([$fid, $subjectId]);
                }

                // Add to section assignment
                // We use try-catch inside loop to handle potential race conditions or duplicates gracefully
                try {
                    $insSF->execute([$sectionId, $fid, $subjectId]);
                    $addedCount++;
                } catch (PDOException $e) {
                    // Ignore duplicate entry errors if they somehow occur despite cleanup
                    if ($e->getCode() != '23000') throw $e;
                }
            }

            $this->pdo->commit();

            return [
                'cleared' => $deletedCount,
                'added' => $addedCount
            ];

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Unassign a specific instructor from a subject in a section.
     * 
     * @param int $sectionId
     * @param int $subjectId
     * @param int $facultyId
     * @return int Number of rows deleted
     */
    public function unassignInstructor(int $sectionId, int $subjectId, int $facultyId): int {
        if ($sectionId <= 0 || $facultyId <= 0) {
            throw new InvalidArgumentException("Invalid IDs provided");
        }

        try {
            $this->pdo->beginTransaction();

            // Strict removal
            $stmt = $this->pdo->prepare("DELETE FROM section_faculty WHERE section_id = ? AND faculty_id = ? AND course_id = ?");
            $stmt->execute([$sectionId, $facultyId, $subjectId]);
            $rows = $stmt->rowCount();

            // Smart Cleanup: If no specific row found, check for legacy '0' course_id rows 
            // ONLY if this instructor is not assigned to other subjects in the same section
            if ($rows === 0) {
                // Check other assignments
                $checkStmt = $this->pdo->prepare("SELECT COUNT(*) FROM section_faculty WHERE section_id = ? AND faculty_id = ? AND course_id > 0");
                $checkStmt->execute([$sectionId, $facultyId]);
                $otherAssignments = $checkStmt->fetchColumn();

                if ($otherAssignments == 0) {
                    // Safe to remove legacy garbage
                    $legacyStmt = $this->pdo->prepare("DELETE FROM section_faculty WHERE section_id = ? AND faculty_id = ? AND course_id = 0");
                    $legacyStmt->execute([$sectionId, $facultyId]);
                    $rows += $legacyStmt->rowCount();
                }
            }

            $this->pdo->commit();
            return $rows;

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
