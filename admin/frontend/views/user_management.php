<?php
// Centralized auth (includes inactivity timeout)
require_once __DIR__ . '/../../../auth/auth_middleware.php';
AuthMiddleware::requireRole(['admin']);

// DB connection for pending users
require_once __DIR__ . '/../../../auth/includes/db_connect.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

function formatUserCreatedAt($value) {
    if (empty($value)) {
        return '—';
    }
    try {
        $date = new DateTime($value);
        return htmlspecialchars($date->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8');
    } catch (Exception $e) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';
$currentPage = 'user_management';

/**
 * Get user avatar URL with proper fallbacks
 * Uses same logic as sidebar profile
 */
function getUserAvatarUrl($userData) {
    // Check for profile_picture first (primary source)
    if (!empty($userData['profile_picture'])) {
        return $userData['profile_picture'];
    }
    
    // Check for avatar field (secondary source)
    if (!empty($userData['avatar'])) {
        return $userData['avatar'];
    }
    
    // Fall back to default avatar
    return '/NewFolder/resources/img/default-avatar.png';
}

/**
 * Generate user initials for avatar fallback
 */
function getUserInitials($userData) {
    $fn = trim($userData['first_name'] ?? '');
    $mn = trim($userData['middle_name'] ?? '');
    $ln = trim($userData['last_name'] ?? '');
    
    if ($ln !== '' && $fn !== '') {
        return strtoupper(substr($ln, 0, 1) . substr($fn, 0, 1));
    } elseif ($ln !== '') {
        return strtoupper(substr($ln, 0, 1));
    } elseif ($fn !== '') {
        return strtoupper(substr($fn, 0, 1));
    }
    
    // Use username if no name available
    return strtoupper(substr($userData['username'] ?? 'U', 0, 1));
}

/**
 * Get role-based avatar colors
 * Matches the section badge colors for consistency
 */
function getRoleAvatarColors($role) {
    $role = strtolower(trim($role));
    
    switch ($role) {
        case 'student':
            return [
                'bg' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)', // Green theme
                'text' => '#ffffff'
            ];
        case 'faculty':
            return [
                'bg' => 'linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%)', // Purple theme
                'text' => '#ffffff'
            ];
        case 'admin':
        case 'super_admin':
        case 'administrator':
            return [
                'bg' => 'linear-gradient(135deg, #6b7280 0%, #4b5563 100%)', // Updated gray theme
                'text' => '#ffffff'
            ];
        default:
            return [
                'bg' => 'linear-gradient(135deg, #6b7280 0%, #4b5563 100%)', // Gray for unknown roles
                'text' => '#ffffff'
            ];
    }
}

function time_elapsed_string($datetime) {
    if (empty($datetime)) return 'Never';
    try {
        $now = new DateTime();
        $ago = is_numeric($datetime) ? (new DateTime('@' . $datetime)) : new DateTime($datetime);
        $ago->setTimezone($now->getTimezone());
        $diff = $now->diff($ago);
        $units = [
            'y' => 'year',
            'm' => 'month',
            'd' => 'day',
            'h' => 'hour',
            'i' => 'minute',
            's' => 'second'
        ];
        foreach ($units as $k => $label) {
            $val = (int)$diff->{$k};
            if ($val > 0) {
                return $val . ' ' . $label . ($val > 1 ? 's' : '') . ' ago';
            }
        }
        return 'just now';
    } catch (Exception $e) {
        return 'Unknown';
    }
}

// Function to get faculty courses with enhanced details
function getFacultyCoursesWithDetails($facultyId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.id,
                c.course_code,
                c.course_name,
                c.description,
                c.created_at,
                c.updated_at,
                c.status,
                c.created_by,
                u.first_name,
                u.last_name,
                u.username
            FROM courses c
            LEFT JOIN users u ON c.created_by = u.id
            WHERE c.id IN (
                SELECT course_id 
                FROM faculty_courses 
                WHERE faculty_id = :faculty_id
            )
            ORDER BY c.course_code ASC
        ");
        $stmt->execute(['faculty_id' => $facultyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting faculty courses: " . $e->getMessage());
        return [];
    }
}

// Get current tab from URL parameter
$currentTab = $_GET['tab'] ?? 'users';
$validTabs = ['users', 'preapproved', 'subjects'];
if (!in_array($currentTab, $validTabs)) {
    $currentTab = 'users';
}

// Get user type filter for users tab
$userType = $_GET['user_type'] ?? 'all';
$validUserTypes = ['all', 'faculty', 'students', 'administrators', 'deactivated'];
if (!in_array($userType, $validUserTypes)) {
    $userType = 'all';
}

// Check permissions
$userRole = $_SESSION['role'] ?? 'guest';
$canManageFaculty = in_array($userRole, ['admin', 'super_admin']);
$canManageAdmins = $userRole === 'super_admin';

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/admin/frontend/components';

// Get data for each tab
$users = [];
$preApprovedIds = [];
$sections = [];
$subjects = [];
// Filters for preapproved tab
$preapprovedType = 'student';

// Pagination settings
$itemsPerPage = isset($_GET['items_per_page']) ? intval($_GET['items_per_page']) : 9; // Default to 9 like faculty page
$usersCurrentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($usersCurrentPage - 1) * $itemsPerPage;

// Verified ID list pagination
$preapprovedItemsPerPage = isset($_GET['preapproved_items_per_page']) ? intval($_GET['preapproved_items_per_page']) : 9;
$preapprovedCurrentPage = isset($_GET['preapproved_page']) ? max(1, intval($_GET['preapproved_page'])) : 1;
$preapprovedOffset = ($preapprovedCurrentPage - 1) * $preapprovedItemsPerPage;

// Subjects pagination
$subjectsItemsPerPage = isset($_GET['subjects_items_per_page']) ? intval($_GET['subjects_items_per_page']) : 9;
$subjectsCurrentPage = isset($_GET['subjects_page']) ? max(1, intval($_GET['subjects_page'])) : 1;
$subjectsOffset = ($subjectsCurrentPage - 1) * $subjectsItemsPerPage;
// Filter removed as per user request (assumed student only)
// $preapprovedTypeFilter = $_GET['preapproved_type'] ?? 'all';
$preapprovedStatusFilter = $_GET['preapproved_status'] ?? 'pending';

// Initialize totals to avoid undefined variable warnings
$totalUsers = 0;
$totalPreApprovedIds = 0;
$countPreApprovedPending = 0;
$countPreApprovedUsed = 0;
$totalSections = 0;
$totalSubjects = 0;

// Get search query
$search = $_GET['search'] ?? null;

// Get users based on tab and filter
try {
    // Always calculate totals for badges, regardless of active tab
    // Note: totalUsers will reflect search query if present, which is correct for pagination
    $totalUsers = getUsersCountByType($userType, $search);
    
    // Get specific counts for Verified IDs
    $countPreApprovedPending = getPreApprovedIdsCount('pending');
    $countPreApprovedUsed = getPreApprovedIdsCount('used');
    $totalPreApprovedIds = $countPreApprovedPending + $countPreApprovedUsed; // Total for tab badge
    
    $totalSections = getSectionsCount();
    $totalSubjects = getSubjectsCount();
    
    if ($currentTab === 'users') {
        // Get users based on type filter with pagination
        $users = getUsersByType($userType, $itemsPerPage, $offset, $search);
        $totalPages = ceil($totalUsers / $itemsPerPage);
    } elseif ($currentTab === 'preapproved') {
        $preApprovedIds = getPreApprovedIds('all', $preapprovedStatusFilter, $preapprovedItemsPerPage, $preapprovedOffset);
        
        // Check which of these IDs are linked to existing users (active or otherwise)
        // This is used to disable actions for IDs that are currently in use by a registered user account
        $activeUserIds = [];
        $displayedIdNumbers = array_column($preApprovedIds, 'id_number');
        
        if (!empty($displayedIdNumbers)) {
            try {
                $placeholders = implode(',', array_fill(0, count($displayedIdNumbers), '?'));
                $checkStmt = $pdo->prepare("SELECT id_number FROM users WHERE id_number IN ($placeholders)");
                $checkStmt->execute($displayedIdNumbers);
                $activeUserIds = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (Exception $e) {
                // Keep activeUserIds empty on error
            }
        }
        
        // Determine total based on filter for correct pagination
        $currentFilteredTotal = 0;
        if ($preapprovedStatusFilter === 'all') {
            $currentFilteredTotal = $totalPreApprovedIds;
        } elseif ($preapprovedStatusFilter === 'pending') {
            $currentFilteredTotal = $countPreApprovedPending;
        } else {
            $currentFilteredTotal = $countPreApprovedUsed;
        }
        
        $totalPreApprovedPages = ceil(max(0, $currentFilteredTotal) / max(1, $preapprovedItemsPerPage));
    } elseif ($currentTab === 'subjects') {
        $subjects = getSubjects($subjectsItemsPerPage, $subjectsOffset);
        $totalSubjectsPages = ceil($totalSubjects / $subjectsItemsPerPage);
    }
} catch (Exception $e) {
    error_log("Error loading data: " . $e->getMessage());
}

// Helper functions to get data
function getUsersByType($type, $limit = null, $offset = null, $search = null) {
    global $pdo;
    
    $sql = "
        SELECT 
            u.*, 
            MAX(as_sess.last_activity) as latest_activity,
            GROUP_CONCAT(DISTINCT COALESCE(s.code, '') SEPARATOR ', ') as section_code, 
            GROUP_CONCAT(DISTINCT COALESCE(s.name, '') SEPARATOR ', ') as section_name, 
            GROUP_CONCAT(DISTINCT COALESCE(s.department, '') SEPARATOR ', ') as section_department,
            GROUP_CONCAT(DISTINCT COALESCE(c.course_code, '') SEPARATOR ', ') as course_code, 
            GROUP_CONCAT(DISTINCT COALESCE(c.course_name, '') SEPARATOR ', ') as course_name,
            GROUP_CONCAT(DISTINCT COALESCE(fc.course_code, '') SEPARATOR ', ') as faculty_course_code,
            GROUP_CONCAT(DISTINCT COALESCE(fc.course_name, '') SEPARATOR ', ') as faculty_course_name
        FROM users u
        LEFT JOIN active_sessions as_sess ON u.id = as_sess.user_id
        LEFT JOIN section_students ss ON u.id = ss.student_id AND u.role = 'student' AND ss.status = 'active'
        LEFT JOIN section_faculty sf ON u.id = sf.faculty_id AND u.role = 'faculty' AND sf.status = 'active'
        LEFT JOIN sections s ON (ss.section_id = s.id OR sf.section_id = s.id)
        LEFT JOIN courses c ON s.course_id = c.id
        LEFT JOIN faculty_courses fc ON u.id = fc.faculty_id AND u.role = 'faculty'
        WHERE 1=1
    ";
    
    switch ($type) {
        case 'faculty':
            $sql .= " AND u.role = 'faculty' AND u.status = 'active'";
            break;
        case 'students':
            $sql .= " AND u.role = 'student' AND u.status = 'active'";
            break;
        case 'administrators':
            $sql .= " AND u.role IN ('admin', 'super_admin') AND u.status = 'active'";
            break;
        case 'deactivated':
            $sql .= " AND u.status IN ('inactive', 'deactivated')";
            break;
        case 'all':
        default:
            $sql .= " AND u.status = 'active'";
            if (isset($_SESSION['user_id'])) {
                $sql .= " AND u.id != :current_user_id";
            }
            break;
    }

    if (!empty($search)) {
        $sql .= " AND (u.username LIKE :search OR u.email LIKE :search OR CONCAT(u.first_name, ' ', u.last_name) LIKE :search OR u.id_number LIKE :search)";
    }
    
    $sql .= " GROUP BY u.id ";
    
    $sql .= " ORDER BY u.role ASC, u.username ASC";
    
    if ($limit !== null) {
        $sql .= " LIMIT :limit";
    }
    if ($offset !== null) {
        $sql .= " OFFSET :offset";
    }
    
    $stmt = $pdo->prepare($sql);
    
    if ($limit !== null) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    }
    if ($offset !== null) {
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    if (!empty($search)) {
        $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
    }

    if (isset($_SESSION['user_id']) && ($type === 'all' || !in_array($type, ['faculty', 'students', 'administrators', 'deactivated']))) {
        $stmt->bindValue(':current_user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSubjectsCount() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) AS c FROM courses");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

function getSubjects($limit = null, $offset = null) {
    global $pdo;
    try {
        $sql = "
            SELECT 
                c.id,
                c.course_name AS name,
                c.course_code AS code,
                c.description,
                c.credits,
                GROUP_CONCAT(
                    DISTINCT CONCAT(u.last_name, ', ', u.first_name)
                    ORDER BY u.last_name
                    SEPARATOR ' | '
                ) AS faculty_names
            FROM courses c
            LEFT JOIN section_faculty sf ON sf.course_id = c.id
            LEFT JOIN users u ON u.id = sf.faculty_id
            GROUP BY c.id, c.course_name, c.course_code, c.description, c.credits
            ORDER BY c.course_name ASC
        ";

        if ($limit !== null) {
            $sql .= " LIMIT " . intval($limit);
        }
        if ($offset !== null) {
            $sql .= " OFFSET " . intval($offset);
        }

        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) { return []; }
}







function getPreApprovedIdsCount($status = 'all') {
    global $pdo;
    
    // Check columns
    $colUserType = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'user_type'");
    $colUserType->execute();
    $hasUserType = $colUserType->fetch() !== false;
    $colRole = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'role'");
    $colRole->execute();
    $hasRole = $colRole->fetch() !== false;
    $colStatus = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'status'");
    $colStatus->execute();
    $hasStatus = $colStatus->fetch() !== false;

    // Build WHERE clause to count only student-type pre-approvals
    $where = [];
    if ($hasStatus) {
        if ($status === 'pending') {
            $where[] = "p.status = 'pending'";
        } elseif ($status === 'used' || $status === 'claimed') {
            $where[] = "p.status IN ('used', 'claimed')";
        }
    }

    if ($hasUserType) {
        $where[] = "LOWER(p.user_type) = 'student'";
    } elseif ($hasRole) {
        $where[] = "LOWER(p.role) = 'student'";
    } else {
        // Fallback by ID pattern (NN-NNNNN indicates student IDs)
        $where[] = "p.id_number REGEXP '^[0-9]{2}-[0-9]{5}$'";
    }

    $sql = "SELECT COUNT(*) as total FROM pre_approved_ids p";
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)($result['total'] ?? 0);
}

function getSectionsCount() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM sections s
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}
function getUsersCountByType($type, $search = null) {
    global $pdo;
    
    $sql = "
        SELECT COUNT(*) as total
        FROM users u
        WHERE 1=1
    ";
    
    switch ($type) {
        case 'faculty':
            $sql .= " AND u.role = 'faculty' AND u.status = 'active'";
            break;
        case 'students':
            $sql .= " AND u.role = 'student' AND u.status = 'active'";
            break;
        case 'administrators':
            $sql .= " AND u.role IN ('admin', 'super_admin') AND u.status = 'active'";
            break;
        case 'deactivated':
            $sql .= " AND u.status IN ('inactive', 'deactivated')";
            break;
        case 'all':
        default:
            $sql .= " AND u.status = 'active'";
            break;
    }

    if (!empty($search)) {
        $sql .= " AND (u.username LIKE :search OR u.email LIKE :search OR CONCAT(u.first_name, ' ', u.last_name) LIKE :search OR u.id_number LIKE :search)";
    }
    
    $stmt = $pdo->prepare($sql);
    if (!empty($search)) {
        $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
    }
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}



function getPreApprovedIds($type = 'all', $status = 'pending', $limit = null, $offset = null) {
    global $pdo;
    // Detect columns
    $colUserType = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'user_type'");
    $colUserType->execute();
    $hasUserType = $colUserType->fetch() !== false;
    $colRole = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'role'");
    $colRole->execute();
    $hasRole = $colRole->fetch() !== false;
    $colSection = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'section_id'");
    $colSection->execute();
    $hasSectionId = $colSection->fetch() !== false;
    $colStatus = $pdo->prepare("SHOW COLUMNS FROM pre_approved_ids LIKE 'status'");
    $colStatus->execute();
    $hasStatus = $colStatus->fetch() !== false;

    // Base SELECT with user_type ensured
    if ($hasUserType) {
        $select = "SELECT p.*"; // user_type already exists on table
    } elseif ($hasRole) {
        $select = "SELECT p.*, p.role AS user_type";
    } else {
        // Derive user_type from ID number when column is missing
        $select = "SELECT p.*, CASE 
                    WHEN p.id_number REGEXP '^[0-9]{2}-[0-9]{5}$' THEN 'student' 
                    WHEN p.id_number REGEXP '^F-' THEN 'faculty' 
                    ELSE '' END AS user_type";
    }

    if ($hasSectionId) {
        $sql = $select . " , s.code AS section_code, s.name AS section_name FROM pre_approved_ids p LEFT JOIN sections s ON p.section_id = s.id";
    } else {
        $sql = $select . " FROM pre_approved_ids p";
    }

    $clauses = [];
    if ($hasStatus) {
        if ($status === 'all') {
            // No filter
        } elseif ($status === 'pending') {
            $clauses[] = "p.status = 'pending'";
        } elseif ($status === 'used' || $status === 'claimed') {
            $clauses[] = "p.status IN ('used', 'claimed')";
        }
    }
    // Force student filter - user requested to remove faculty from this list
    if ($hasUserType) {
        $clauses[] = "LOWER(p.user_type) = 'student'";
    } elseif ($hasRole) {
        $clauses[] = "LOWER(p.role) = 'student'";
    } else {
        // Fallback: Student IDs typically follow the pattern XX-XXXXX
        $clauses[] = "p.id_number REGEXP '^[0-9]{2}-[0-9]{5}$'";
    }

    /* Old type filter logic removed to enforce student-only view
    if ($type !== 'all' && in_array($type, ['student', 'faculty'])) {
        if ($hasUserType) {
            $clauses[] = "p.user_type = :type";
        } elseif ($hasRole) {
            $clauses[] = "p.role = :type";
        } else {
            if ($type === 'student') {
                $clauses[] = "p.id_number REGEXP '^[0-9]{2}-[0-9]{5}$'";
            } else {
                $clauses[] = "p.id_number LIKE 'F-%'";
            }
        }
    }
    */
    
    if (!empty($clauses)) {
        $sql .= ' WHERE ' . implode(' AND ', $clauses);
    }
    
    // Custom sorting based on user request
    if ($status === 'all' && $hasStatus) {
        // Pending first, then by ID number ascending
        $sql .= " ORDER BY CASE WHEN p.status = 'pending' THEN 0 ELSE 1 END ASC, p.id_number ASC";
    } else {
        // Default sort by ID number ascending for other views too (cleaner than ID desc)
        $sql .= " ORDER BY p.id_number ASC";
    }
    
    if ($limit !== null) { $sql .= " LIMIT :limit"; }
    if ($offset !== null) { $sql .= " OFFSET :offset"; }
    $stmt = $pdo->prepare($sql);
    /* Old binding logic removed
    if ($hasUserType && $type !== 'all' && in_array($type, ['student', 'faculty'])) {
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);
    } elseif ($hasRole && $type !== 'all' && in_array($type, ['student', 'faculty'])) {
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);
    }
    */
    if ($limit !== null) { $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT); }
    if ($offset !== null) { $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT); }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSectionsWithDetails() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            s.id,
            s.code,
            s.name,
            s.department,
            s.status,
            s.created_at,
            COALESCE((SELECT COUNT(*) FROM section_faculty sf WHERE sf.section_id = s.id AND sf.status = 'active'), 0) AS faculty_count,
            COALESCE((SELECT COUNT(*) FROM section_students ss WHERE ss.section_id = s.id AND ss.status = 'active'), 0) AS student_count
        FROM sections s
        ORDER BY s.code ASC, s.name ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSectionFacultyList($sectionId) {
    global $pdo;
    $stmt = $pdo->prepare("\n        SELECT u.id, u.username, u.first_name, u.middle_name, u.last_name, u.email, u.status\n        FROM section_faculty sf\n        JOIN users u ON sf.faculty_id = u.id\n        WHERE sf.section_id = :sid AND (sf.status = 'active' OR sf.status IS NULL)\n        ORDER BY u.last_name ASC, u.first_name ASC\n    ");
    $stmt->execute(['sid' => $sectionId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSectionStudentList($sectionId, $limit = 20) {
    global $pdo;
    $stmt = $pdo->prepare("\n        SELECT u.id, u.username, u.first_name, u.middle_name, u.last_name, u.email, u.status, u.id_number\n        FROM section_students ss\n        JOIN users u ON ss.student_id = u.id\n        WHERE ss.section_id = :sid AND (ss.status = 'active' OR ss.status IS NULL)\n        ORDER BY u.last_name ASC, u.first_name ASC\n        LIMIT :lim\n    ");
    $stmt->bindValue(':sid', $sectionId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSectionSubjectList($sectionId) {
    global $pdo;
    $hasCourseId = false;
    try { $q = $pdo->query("SHOW COLUMNS FROM sections LIKE 'course_id'"); $hasCourseId = (bool)$q->fetch(); } catch (Throwable $_) {}
    
    if ($hasCourseId) {
        $sql = "SELECT DISTINCT c.id, c.course_name AS name, c.course_code AS code FROM section_faculty sf JOIN faculty_courses fc ON fc.faculty_id = sf.faculty_id JOIN courses c ON c.id = fc.course_id WHERE sf.section_id = :sid UNION SELECT c2.id, c2.course_name AS name, c2.course_code AS code FROM sections s JOIN courses c2 ON c2.id = s.course_id WHERE s.id = :sid2 ORDER BY name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':sid', $sectionId);
        $stmt->bindValue(':sid2', $sectionId);
    } else {
        $sql = "SELECT DISTINCT c.id, c.course_name AS name, c.course_code AS code FROM section_faculty sf JOIN faculty_courses fc ON fc.faculty_id = sf.faculty_id JOIN courses c ON c.id = fc.course_id WHERE sf.section_id = :sid ORDER BY name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':sid', $sectionId);
    }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Admin Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/admin-theme.css">
    <link rel="stylesheet" href="/NewFolder/shared/css/pagination.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/admin/frontend/css/notifications.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    
    <script>const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";</script>
    <script src="/NewFolder/admin/frontend/js/admin-init.js"></script>
    
    <style>
        /* Column separators for better readability */
        .table-grid thead th,
        .table-grid tbody td { border-right: 1px solid rgba(255,255,255,0.08); }
        [data-bs-theme='light'] .table-grid thead th,
        [data-bs-theme='light'] .table-grid tbody td { border-right: 1px solid rgba(0,0,0,0.08); }
        .table-grid thead th:last-child,
        .table-grid tbody td:last-child { border-right: none; }
        .table-grid tbody tr { border-bottom: 1px solid rgba(255,255,255,0.12); }
        [data-bs-theme='light'] .table-grid tbody tr { border-bottom: 1px solid rgba(0,0,0,0.08); }

        /* Prevent pagination info line from wrapping/clipping */
        .pagination-toolbar__info { white-space: nowrap; }

        /* One-line toolbar for search, export, add user */
        .action-buttons { display: flex; align-items: center; gap: 0.5rem; flex-wrap: nowrap; }
        .action-buttons .input-group { max-width: 280px; }
        .action-buttons .btn { white-space: nowrap; }
        @media (max-width: 576px) {
            .action-buttons { flex-wrap: wrap; }
        }
        
        /* Tab content transitions */
        .tab-content {
            transition: opacity 0.3s ease, transform 0.3s ease;
            opacity: 1;
            transform: translateY(0);
        }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }
        
        .tab-content.d-none {
            opacity: 0;
            transform: translateY(10px);
        }
        
        /* Enhanced card styling */
        .management-card {
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            background: white;
        }
        
        .management-card .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-bottom: 1px solid #e2e8f0;
            border-radius: 12px 12px 0 0 !important;
            padding: 1rem 1.5rem;
        }
        
        /* Action buttons styling */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-outline-primary {
            border-color: var(--bs-primary);
            color: var(--bs-primary);
        }
        
        .btn-outline-primary:hover {
            background: var(--bs-primary);
            border-color: var(--bs-primary);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .action-buttons {
                justify-content: center;
            }
        }
        
        /* Assign Section Button Styling */
        #bulkAssignSectionBtn {
            transition: all 0.3s ease;
        }
        
        #bulkAssignSectionBtn:disabled {
            background-color: transparent !important;
            border-color: transparent !important;
            color: var(--bs-secondary-color, #6c757d) !important;
            opacity: 0.7;
        }

        #bulkAssignSectionBtn:not(:disabled) {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
            color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* Dark theme support */
        html[data-bs-theme="dark"] .management-card {
            background: var(--card-bg);
            color: var(--bs-body-color);
        }
        
        html[data-bs-theme="dark"] .management-card .card-header {
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            border-bottom-color: #4a5568;
        }
        
        /* Existing styles from original file */
        .user-stats-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        /* fades the status badge to invisible */
        .fade-out {
          opacity: 0;
          transition: opacity 0.5s ease;
        }

        
        .user-stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 24px;
        }
        
        .user-badge {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
            border-radius: 4px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-avatar.admin-avatar {
            filter: grayscale(100%);
        }
        
        .filter-dropdown {
            min-width: 200px;
        }

        /* Dark theme main content */
        html[data-bs-theme="dark"] .main-content,
        html[data-bs-theme="dark"] .main-content .content-header,
        html[data-bs-theme="dark"] .main-content .content-body {
            background-color: var(--bs-body-bg);
        }
        
        .form-check { margin-bottom: 0.5rem; }
        
        /* Dropdown styling - keep position as-is, only adjust z-index */
        .dropdown-menu {
            z-index: 9999 !important;
        }
        
        .section-directory-table .section-detail-divider {
            border-color: rgba(15, 23, 42, 0.1) !important;
            opacity: 1;
        }

        .section-directory-table .list-group-item {
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            margin-bottom: 0.35rem;
            background-color: rgba(255, 255, 255, 0.75);
        }

        .section-directory-table .list-group-item + .list-group-item {
            border-top: 1px solid rgba(15, 23, 42, 0.08);
        }

        .section-directory-table .list-group-item .fw-semibold + small {
            display: block;
        }

        .section-directory-table .section-detail-block {
            background: rgba(15, 23, 42, 0.02);
            border: 1px solid rgba(15, 23, 42, 0.05);
            border-radius: 12px;
            padding: 1rem;
            height: 100%;
        }

        .section-directory-table .section-detail-block.section-detail-block--faculty {
            background: rgba(149, 128, 255, 0.12);
            border-color: rgba(149, 128, 255, 0.35);
        }

        .section-directory-table .section-detail-block.section-detail-block--student {
            background: rgba(16, 185, 129, 0.12);
            border-color: rgba(16, 185, 129, 0.35);
        }
        
        #sectionsTable tbody tr.section-row { cursor: pointer; }
        #sectionsTable tbody tr.section-row:hover { background-color: rgba(15, 23, 42, 0.04); }

        .student-item { display: flex; align-items: center; gap: 0.75rem; }
        .student-avatar { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; background: linear-gradient(135deg, #10b981, #059669); color: #fff; }
        .student-info { flex: 1; }
        .student-name { font-weight: 600; }
        .student-meta { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem; flex-wrap: wrap; }
        .badge.student-id { background-color: #374151; color: #fff; font-weight: 500; border-radius: 999px; padding: 0.25rem 0.5rem; }
        .student-email { color: #4b5563; text-decoration: none; }
        .student-email:hover { text-decoration: underline; }
        .info-line { margin-top: 0.25rem; font-size: 0.875rem; }
        .info-label { font-weight: 600; color: #6b7280; margin-right: 0.25rem; }
        
        /* Enhanced Course Assignment Styling */
        .course-card {
            border: 2px solid transparent;
            transition: all 0.2s ease;
            border-radius: 8px;
        }
        
        .course-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-color: var(--bs-primary);
        }
        
        .course-card.border-primary {
            border-color: var(--bs-primary) !important;
            background-color: rgba(var(--bs-primary-rgb), 0.05);
        }
        
        .course-card .form-check-input {
            transform: scale(1.2);
        }
        
        .course-card.border-primary .form-check-input {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
        }
        
        #coursesGridContainer.row {
            margin: 0;
        }
        
        #coursesGridContainer .col-md-6,
        #coursesGridContainer .col-lg-4 {
            padding: 0.5rem;
        }
        
        .list-group-item.active {
            background-color: rgba(var(--bs-primary-rgb), 0.1);
            border-color: var(--bs-primary);
            color: var(--bs-primary);
        }
        
        .list-group-item.active .form-check-input {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
        }
        
        .modal-header.bg-primary {
            background: linear-gradient(135deg, var(--bs-primary), #0a58ca) !important;
        }
        
        #selectedCoursesSummary {
            background: linear-gradient(135deg, rgba(var(--bs-info-rgb), 0.1), rgba(var(--bs-info-rgb), 0.05)) !important;
        }
        
        .view-toggle-btn {
            min-width: 80px;
        }
        
        .view-toggle-btn.active {
            background-color: var(--bs-primary) !important;
            border-color: var(--bs-primary) !important;
            color: white !important;
        }
        
        /* Faculty courses display styling */
        .faculty-courses-cell {
            min-width: 200px;
        }
        
        .faculty-courses-cell .badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            margin: 0.125rem;
        }
        
        .faculty-courses-cell .badge.bg-primary {
            background: linear-gradient(135deg, var(--bs-primary), #0a58ca) !important;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .faculty-courses-cell .badge.bg-secondary {
            background: linear-gradient(135deg, var(--bs-secondary), #6c757d) !important;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .no-subjects-text {
            font-style: italic;
            opacity: 0.7;
        }
        
        /* Visible purple badge for Faculty */
        .badge.bg-purple {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .faculty-item { display: flex; align-items: center; gap: 0.75rem; }
        .faculty-avatar { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: #fff; }
        .faculty-info { flex: 1; }
        .faculty-name { font-weight: 600; }
        .faculty-meta { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem; flex-wrap: wrap; }
        .faculty-username { color: #6b7280; }
        
        /* Student ID validation styling */
        #studentIdField .form-control.is-valid {
            border-color: #198754;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        
        #studentIdField .form-control.is-invalid {
            border-color: #dc3545;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        
        /* Modal improvements for better visibility */
        #addPreApprovedModal .modal-dialog {
            max-height: 90vh;
            margin: 1.75rem auto;
        }
        
        #addPreApprovedModal .modal-content {
            max-height: calc(90vh - 3.5rem);
            display: flex;
            flex-direction: column;
        }
        
        #addPreApprovedModal .modal-body {
            max-height: calc(90vh - 200px);
            overflow-y: auto;
            flex: 1 1 auto;
        }
        
        #addPreApprovedModal .modal-footer {
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
            padding: 1rem;
            flex-shrink: 0;
            position: sticky;
            bottom: 0;
            z-index: 10;
        }
        
        /* Dark theme support for modal */
        html[data-bs-theme="dark"] #addPreApprovedModal .modal-footer {
            background-color: #2d3748;
            border-top-color: #4a5568;
        }

        /* Admin color theming for Add Pre-approved ID modal */
        #addPreApprovedModal .admin-modal-header {
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%) !important;
        }
        #addPreApprovedModal .modal-title,
        #addPreApprovedModal .admin-modal-header .btn-close {
            color: #ffffff;
        }
        #addPreApprovedModal .modal-footer .btn-primary {
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
        }
        #addPreApprovedModal .modal-footer .btn-primary:hover {
            background: linear-gradient(135deg, #374151 0%, #4b5563 100%);
        }

        /* Ensure modal is responsive */
        @media (max-height: 600px) {
            #addPreApprovedModal .modal-dialog {
                margin: 0.5rem auto;
                max-height: calc(100vh - 1rem);
            }
            
            #addPreApprovedModal .modal-content {
                max-height: calc(100vh - 1rem);
            }
            
            #addPreApprovedModal .modal-body {
                max-height: calc(100vh - 150px);
            }
        }
        
        /* Enhanced button styling */
        #addPreApprovedModal .modal-footer .btn {
            min-width: 100px;
            font-weight: 500;
            padding: 0.5rem 1rem;
        }
        
        #addPreApprovedModal .modal-footer .btn-primary {
            background: linear-gradient(135deg, var(--bs-primary), #0a58ca);
            border: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        #addPreApprovedModal .modal-footer .btn-primary:hover {
            background: linear-gradient(135deg, #0a58ca, var(--bs-primary));
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        #addPreApprovedModal .modal-footer .btn-secondary {
            background: #6c757d;
            border: none;
            color: white;
        }
        
        #addPreApprovedModal .modal-footer .btn-secondary:hover {
            background: #5a6268;
        }

        .scrollable-dropdown-menu {
            max-height: 250px;
            overflow-y: auto;
        }
    
        /* Custom styles for bulk approve/reject buttons */
        #heroBulkApproveBtn {
            background-color: #198754 !important; /* Bootstrap success green */
            border-color: #198754 !important;
            color: white !important;
        }

        #heroBulkApproveBtn:disabled {
            background-color: transparent !important;
            border-color: transparent !important;
            color: #75b798 !important; /* Subtle green (Bootstrap success-300 approx) */
            opacity: 0.6 !important;
        }
        
        #heroBulkRejectBtn {
            background-color: #dc3545 !important; /* Bootstrap danger red */
            border-color: #dc3545 !important;
            color: white !important;
        }

        #heroBulkRejectBtn:disabled {
            background-color: transparent !important;
            border-color: transparent !important;
            color: #ea868f !important; /* Subtle red (Bootstrap danger-300 approx) */
            opacity: 0.6 !important;
        }

        /* Search bar green border in dark mode */
        html[data-bs-theme="dark"] .management-card .input-group .input-group-text,
        html[data-bs-theme="dark"] .management-card .input-group #userSearch {
            border-color: #198754 !important;
        }

        /* Assign Section Button States */
        #bulkAssignSectionBtn:disabled {
            background-color: transparent !important;
            border-color: transparent !important;
            color: #6c757d !important;
        }
        
        #bulkAssignSectionBtn:not(:disabled) {
            background-color: #198754 !important;
            border-color: #198754 !important;
            color: #ffffff !important;
        }
    </style>
</head>

<body class="admin-dashboard">
<script>
/**
 * Check whether an ID number is in pre_approved_ids.
 * Shows result for 3 s, then fades it. Every click resets the badge.
 */
// Pre-approval is now computed server-side and displayed automatically in the table
</script>

    <!-- Navbar - moved outside main content to match super_admin structure -->
    <?php include $basePath . '/navbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content" style="padding-top: 70px;">
        
        <!-- Success Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="container-fluid px-4 mb-3">
                <?php if ($_GET['success'] === 'add'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Success!</strong> New user has been added successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php elseif ($_GET['success'] === 'edit'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Success!</strong> User has been updated successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php elseif ($_GET['success'] === 'delete'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Success!</strong> User has been deleted successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php elseif ($_GET['success'] === 'revert_pending'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-undo me-2"></i>
                        <strong>Success!</strong> ID status reverted to pending.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Error Messages -->
        <?php if (isset($_GET['error'])): ?>
            <div class="container-fluid px-4 mb-3">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Error!</strong> <?= htmlspecialchars($_GET['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
        <!-- Hero Section (Gray gradient for Admin) -->
        <div class="violation-hero dashboard-hero" style="background: linear-gradient(135deg, #4b5563 0%, #374151 100%); margin: -1.5rem -1.5rem 1.5rem -1.5rem; padding-bottom: 2.5rem; border-radius: 0;">
            <div class="hero-content" style="padding-bottom: 1.25rem;">
                <div class="hero-icon">
                    <i class="fas fa-users-cog"></i>
                </div>
                <div class="hero-text">
                    <h1>User Management</h1>
                    <p class="lead">Manage users, roles, and permissions across the portal.</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-outline-light" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                    <?php if ($currentTab === 'subjects'): ?>
                    <button class="btn btn-outline-light" id="umAddSubjectHeroBtn">
                        <i class="fas fa-plus me-2"></i>Add Subject
                    </button>
                    <?php elseif ($currentTab === 'preapproved'): ?>
                    <button class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#addPreApprovedModal">
                        <i class="fas fa-plus me-2"></i>Add ID
                    </button>
                    <?php else: ?>
                    <button class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-user-plus me-2"></i>Add User
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Scope Tabs CSS -->
        <link rel="stylesheet" href="/NewFolder/admin/frontend/css/scope-tabs.css?v=<?= time() ?>">

        <div class="container-fluid px-4">
            <!-- Main Navigation Tabs (Card Style) -->
            <div class="scope-tabs-container">
                <div class="scope-tab-card border-theme <?= $currentTab === 'users' ? 'active' : '' ?>" onclick="switchTab('users')">
                    <div class="icon-wrapper"><i class="fas fa-users"></i></div>
                    <div class="content-wrapper">
                        <div class="tab-title">Users</div>
                        <div class="tab-subtitle"><?= $totalUsers ?> Users</div>
                    </div>
                    <div class="active-indicator"><i class="fas fa-check-circle" style="color: #1cc88a;"></i></div>
                </div>

                <div class="scope-tab-card border-theme <?= $currentTab === 'preapproved' ? 'active' : '' ?>" onclick="switchTab('preapproved')">
                    <div class="icon-wrapper"><i class="fas fa-list-check"></i></div>
                    <div class="content-wrapper">
                        <div class="tab-title">Verified ID List</div>
                        <div class="tab-subtitle">
                            <?php 
                            if ($currentTab === 'preapproved') {
                                if ($preapprovedStatusFilter === 'all') {
                                    echo $totalPreApprovedIds;
                                } elseif ($preapprovedStatusFilter === 'used' || $preapprovedStatusFilter === 'claimed') {
                                    echo $countPreApprovedUsed;
                                } else {
                                    echo $countPreApprovedPending;
                                }
                            } else {
                                echo $countPreApprovedPending;
                            }
                            ?> IDs
                        </div>
                    </div>
                    <div class="active-indicator"><i class="fas fa-check-circle" style="color: #1cc88a;"></i></div>
                </div>

                <div class="scope-tab-card border-theme <?= $currentTab === 'subjects' ? 'active' : '' ?>" onclick="switchTab('subjects')">
                    <div class="icon-wrapper"><i class="fas fa-book"></i></div>
                    <div class="content-wrapper">
                        <div class="tab-title">Subjects</div>
                        <div class="tab-subtitle"><?= (int)$totalSubjects ?> Subjects</div>
                    </div>
                    <div class="active-indicator"><i class="fas fa-check-circle" style="color: #1cc88a;"></i></div>
                </div>
            </div>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- Users Tab -->
                <div id="users-tab" class="tab-pane <?= $currentTab === 'users' ? 'active' : '' ?>">
                <!-- User Type Filter Tabs (Pill Style) -->
                <div class="tab-container-wrapper mb-2">
                    <div class="tab-container">
                        <div class="tab border-theme <?= $userType === 'all' ? 'active' : '' ?>" 
                                onclick="switchUserType('all')">Active Users</div>
                        <?php if ($canManageFaculty): ?>
                        <div class="tab border-theme <?= $userType === 'faculty' ? 'active' : '' ?>" 
                                onclick="switchUserType('faculty')">Faculty</div>
                        <?php endif; ?>
                        <div class="tab border-theme <?= $userType === 'students' ? 'active' : '' ?>" 
                                onclick="switchUserType('students')">Students</div>
                        <?php if ($canManageAdmins || $userRole === 'admin'): ?>
                        <div class="tab border-theme <?= $userType === 'administrators' ? 'active' : '' ?>" 
                                onclick="switchUserType('administrators')">Administrators</div>
                        <?php endif; ?>
                        <div class="tab border-theme <?= $userType === 'deactivated' ? 'active' : '' ?>" 
                                onclick="switchUserType('deactivated')">Deactivated</div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="card management-card border-theme">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <?php 
                                switch($userType) {
                                    case 'faculty': echo 'Faculty Members'; break;
                                    case 'students': echo 'Students'; break;
                                    case 'administrators': echo 'Administrators'; break;
                                    case 'deactivated': echo 'Deactivated Users'; break;
                                    default: echo 'Active Users'; break;
                                }
                            ?>
                            <small class="text-muted">(<?= count($users) ?> total)</small>
                        </h5>
                        <div class="action-buttons d-flex gap-2">
                            <?php if ($userType !== 'deactivated'): ?>
                            <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip" title="Select users to assign section" id="bulkAssignSectionBtnWrapper">
                                <button class="btn btn-success btn-sm" id="bulkAssignSectionBtn" disabled style="pointer-events: none;">
                                    <i class="fas fa-layer-group me-1"></i>Assign Section
                                </button>
                            </span>
                            <?php endif; ?>
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" placeholder="Search users..." id="userSearch">
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 table-grid" id="usersTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 40px;" class="text-center" data-bs-toggle="tooltip" title="Select All">
                                            <div class="form-check d-inline-block">
                                                <input class="form-check-input" type="checkbox" id="selectAllUsers">
                                            </div>
                                        </th>
                                        <th>Avatar</th>
                                        <th>Username</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Role</th>
                                        <th>Date Registered</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="usersTableBody">
                                    <?php foreach ($users as $user): 
                                        $isOnline = false;
                                        if (!empty($user['latest_activity'])) {
                                            $lastActivityTime = strtotime($user['latest_activity']);
                                            if (time() - $lastActivityTime < 300) { // 5 minutes
                                                $isOnline = true;
                                            }
                                        }
                                    ?>
                                    <tr data-user-id="<?= $user['id'] ?>"
                                        data-first-name="<?= htmlspecialchars($user['first_name'] ?? '') ?>"
                                        data-middle-name="<?= htmlspecialchars($user['middle_name'] ?? '') ?>"
                                        data-last-name="<?= htmlspecialchars($user['last_name'] ?? '') ?>"
                                        data-email="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                        data-role="<?= htmlspecialchars(strtolower($user['role'] ?? '')) ?>"
                                        data-status="<?= htmlspecialchars(strtolower($user['status'] ?? '')) ?>">
                                        <td>
                                            <div class="form-check">
                                                <input class="form-check-input user-checkbox" type="checkbox" value="<?= $user['id'] ?>" data-role="<?= $user['role'] ?>">
                                            </div>
                                        </td>
                                        <td>
                                            <div class="position-relative d-inline-block">
                                                <?php 
                                                $avatarUrl = getUserAvatarUrl($user);
                                                $hasProfilePic = !empty($user['profile_picture']) || !empty($user['avatar']);
                                                $roleColors = getRoleAvatarColors($user['role']);
                                                ?>
                                                <?php if ($hasProfilePic): ?>
                                                    <img src="<?= htmlspecialchars($avatarUrl) ?>" class="user-avatar <?= in_array(strtolower($user['role']), ['admin', 'super_admin', 'administrator']) ? 'admin-avatar' : '' ?>" alt="Avatar" onerror="this.src='/NewFolder/resources/img/default-avatar.png'">
                                                <?php else: ?>
                                                    <div class="user-avatar-placeholder" style="width: 40px; height: 40px; border-radius: 50%; background: <?= $roleColors['bg'] ?>; display: flex; align-items: center; justify-content: center; color: <?= $roleColors['text'] ?>; font-weight: 600; font-size: 0.8rem;">
                                                        <?= htmlspecialchars(getUserInitials($user)) ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($isOnline): ?>
                                                    <span class="position-absolute bottom-0 end-0 bg-success border border-white rounded-circle" 
                                                          style="width: 12px; height: 12px; transform: translate(10%, 10%);" 
                                                          data-bs-toggle="tooltip" title="Online"></span>
                                                <?php else: ?>
                                                    <span class="position-absolute bottom-0 end-0 bg-secondary border border-white rounded-circle" 
                                                          style="width: 12px; height: 12px; transform: translate(10%, 10%);" 
                                                          data-bs-toggle="tooltip" title="Offline (Last active: <?= !empty($user['latest_activity']) ? time_elapsed_string($user['latest_activity']) : 'Never' ?>)"></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                        <td>
                                            <?php
                                            $fn = trim($user['first_name'] ?? '');
                                            $mn = trim($user['middle_name'] ?? '');
                                            $ln = trim($user['last_name'] ?? '');
                                            if ($ln !== '' && $fn !== '') {
                                                echo htmlspecialchars($ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : ''));
                                            } elseif ($ln !== '') {
                                                echo htmlspecialchars($ln);
                                            } else {
                                                echo htmlspecialchars(trim($fn . ($mn !== '' ? ' ' . $mn : '')));
                                            }
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $user['status'] === 'active' ? 'success' : ($user['status'] === 'pending' ? 'warning' : 'secondary') ?>">
                                                <?= ucfirst($user['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= ucfirst($user['role']) ?></td>
                                        <td><?= formatUserCreatedAt($user['email_verified_at'] ?? $user['created_at'] ?? $user['updated_at']) ?></td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="openEditUserModal(<?= $user['id'] ?>)" data-bs-toggle="tooltip" title="Edit User">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" onclick="deleteUser(<?= $user['id'] ?>)" data-bs-toggle="tooltip" title="Delete User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (empty($users)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-users fa-2x mb-3"></i>
                            <p>No <?= $userType ?> users found.</p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($currentTab === 'users'): ?>
                        <!-- Standardized Pagination Toolbar -->
                        <div class="pagination-toolbar m-3" id="users-pagination-toolbar">
                            <!-- Left: Info and status -->
                            <div class="pagination-toolbar__info">
                                <span id="users-pagination-info"><?= ($usersCurrentPage - 1) * $itemsPerPage + 1 ?> - <?= min($usersCurrentPage * $itemsPerPage, $totalUsers) ?> of <?= $totalUsers ?> items</span>
                            </div>
                            
                            <!-- Center: Navigation capsule -->
                            <div class="pagination-toolbar__nav">
                                <button class="pagination-button pagination-button--first" 
                                        onclick="changeUsersPage(1)" 
                                        <?= $usersCurrentPage <= 1 ? 'disabled' : '' ?>>
                                    <i class="fas fa-angle-double-left"></i>
                                </button>
                                <button class="pagination-button pagination-button--prev" 
                                        onclick="changeUsersPage(<?= $usersCurrentPage - 1 ?>)" 
                                        <?= $usersCurrentPage <= 1 ? 'disabled' : '' ?>>
                                    <i class="fas fa-angle-left"></i>
                                </button>
                                
                                <div class="pagination-pages">
                                    <button class="pagination-page is-active" data-page="<?= $usersCurrentPage ?>">
                                        <?= $usersCurrentPage ?>
                                    </button>
                                </div>
                                
                                <button class="pagination-button pagination-button--next" 
                                        onclick="changeUsersPage(<?= $usersCurrentPage + 1 ?>)" 
                                        <?= $usersCurrentPage >= $totalPages ? 'disabled' : '' ?>>
                                    <i class="fas fa-angle-right"></i>
                                </button>
                                <button class="pagination-button pagination-button--last" 
                                        onclick="changeUsersPage(<?= $totalPages ?>)" 
                                        <?= $usersCurrentPage >= $totalPages ? 'disabled' : '' ?>>
                                    <i class="fas fa-angle-double-right"></i>
                                </button>
                            </div>
                            
                            <!-- Right: Items per page selector -->
                            <div class="pagination-toolbar__page-size">
                                <label for="users-items-per-page">Items per page:</label>
                                <select id="users-items-per-page" onchange="changeUsersItemsPerPage(this.value)">
                                    <option value="9" <?= $itemsPerPage == 9 ? 'selected' : '' ?>>9</option>
                                    <option value="18" <?= $itemsPerPage == 18 ? 'selected' : '' ?>>18</option>
                                    <option value="27" <?= $itemsPerPage == 27 ? 'selected' : '' ?>>27</option>
                                    <option value="36" <?= $itemsPerPage == 36 ? 'selected' : '' ?>>36</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Hidden inputs for pagination state -->
                        <input type="hidden" id="users-current-page" value="<?= $usersCurrentPage ?>">
                        <input type="hidden" id="users-total-pages" value="<?= $totalPages ?>">
                        <input type="hidden" id="users-total-items" value="<?= $totalUsers ?>">
                        <input type="hidden" id="users-current-type" value="<?= $userType ?>">
                        <?php endif; ?>
                    </div>
                </div>
            </div>



        
        <!-- Verified ID List Tab -->
        <div id="preapproved-tab" class="tab-pane <?= $currentTab === 'preapproved' ? 'active' : '' ?>">
                <div class="card management-card border-theme">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Verified ID List
                            <small class="text-muted" style="font-size: 0.85em;">
                                <?php if ($preapprovedStatusFilter === 'pending'): ?>
                                    (<span class="text-warning"><?= $countPreApprovedPending ?> Pending</span>)
                                <?php elseif ($preapprovedStatusFilter === 'used' || $preapprovedStatusFilter === 'claimed'): ?>
                                    (<span class="text-success"><?= $countPreApprovedUsed ?> Claimed</span>)
                                <?php else: ?>
                                    (<?= $totalPreApprovedIds ?> Total)
                                <?php endif; ?>
                            </small>
                        </h5>
                        <div class="action-buttons d-flex gap-2">
                            <div class="d-flex gap-2">
                                <select class="form-select form-select-sm" id="preapprovedStatusFilter" style="max-width: 150px;">
                                    <option value="all" <?= $preapprovedStatusFilter === 'all' ? 'selected' : '' ?>>All Status</option>
                                    <option value="pending" <?= $preapprovedStatusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="used" <?= ($preapprovedStatusFilter === 'used' || $preapprovedStatusFilter === 'claimed') ? 'selected' : '' ?>>Claimed/Used</option>
                                </select>
                                <div class="input-group input-group-sm" style="width: 200px;">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" placeholder="Search IDs..." id="preapprovedSearch">
                                </div>
                            </div>
                            <button class="btn btn-secondary btn-sm" id="csvImportBtn" onclick="openCsvImportModal()" data-bs-toggle="tooltip" title="Import verified student IDs from CSV">
                                <i class="fas fa-file-csv me-1"></i>Import CSV
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="preApprovedTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID Number</th>
                                        <th>Full Name</th>
                                        <th>User Type</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="preApprovedTableBody">
                                    <?php 
                                    // Ensure activeUserIds is defined
                                    $activeUserIds = $activeUserIds ?? [];
                                    foreach ($preApprovedIds as $preapproved): 
                                        $isActiveUser = in_array($preapproved['id_number'], $activeUserIds);
                                        $disabledAttr = $isActiveUser ? 'disabled' : '';
                                        $tooltipSuffix = $isActiveUser ? ' (Active User)' : '';
                                        // Specific tooltips for disabled actions
                                        $editTooltip = $isActiveUser ? 'Cannot edit active user ID' : 'Edit';
                                        $revertTooltip = $isActiveUser ? 'Cannot revert active user ID' : 'Revert to Pending';
                                        $deleteTooltip = $isActiveUser ? 'Cannot delete active user ID' : 'Delete';
                                        $claimTooltip = $isActiveUser ? 'Cannot change status of active user ID' : 'Mark as Claimed';
                                    ?>
                                    <tr data-preid="<?= $preapproved['id'] ?>">
                                        <td><?= htmlspecialchars($preapproved['id_number']) ?></td>
                                        <td>
                                            <?php 
                                            $nameParts = [];
                                            if (!empty($preapproved['last_name'])) $nameParts[] = $preapproved['last_name'] . ',';
                                            if (!empty($preapproved['first_name'])) $nameParts[] = $preapproved['first_name'];
                                            if (!empty($preapproved['middle_name'])) $nameParts[] = $preapproved['middle_name'];
                                            echo htmlspecialchars(implode(' ', $nameParts));
                                            ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($preapproved['user_type'])): ?>
                                                <?= ucfirst($preapproved['user_type']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= ($preapproved['status'] === 'used' || $preapproved['status'] === 'claimed') ? 'success' : ($preapproved['status'] === 'pending' ? 'warning' : 'secondary') ?>">
                                                <?= ucfirst($preapproved['status']) ?>
                                            </span>
                                            <?php if ($isActiveUser): ?>
                                                <span class="badge bg-info ms-1" data-bs-toggle="tooltip" title="Linked to an active user account">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatUserCreatedAt($preapproved['created_at']) ?></td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="editPreApproved(<?= $preapproved['id'] ?>)" title="<?= $editTooltip ?>" data-bs-toggle="tooltip" <?= $disabledAttr ?>>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($preapproved['status'] === 'pending'): ?>
                                                    <button class="btn btn-outline-success" onclick="markPreApprovedUsed(<?= $preapproved['id'] ?>)" title="<?= $claimTooltip ?>" data-bs-toggle="tooltip" <?= $disabledAttr ?>>
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php elseif ($preapproved['status'] === 'used' || $preapproved['status'] === 'claimed'): ?>
                                                    <button class="btn btn-outline-warning" onclick="revertPreApprovedPending(<?= $preapproved['id'] ?>)" title="<?= $revertTooltip ?>" data-bs-toggle="tooltip" <?= $disabledAttr ?>>
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-danger" onclick="deletePreApproved(<?= $preapproved['id'] ?>)" title="<?= $deleteTooltip ?>" data-bs-toggle="tooltip" <?= $disabledAttr ?>>
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (empty($preApprovedIds)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-list-check fa-2x mb-3"></i>
                            <p>No verified IDs found.</p>
                        </div>
                        <?php endif; ?>

                        <?php if ($currentTab === 'preapproved'): ?>
                        <div class="pagination-toolbar m-3" id="preapproved-pagination-toolbar">
                            <div class="pagination-toolbar__info">
                                <span id="preapproved-pagination-info">
                                    <?= ($preapprovedCurrentPage - 1) * $preapprovedItemsPerPage + 1 ?> - <?= min($preapprovedCurrentPage * $preapprovedItemsPerPage, $currentFilteredTotal ?? $totalPreApprovedIds) ?> of <?= $currentFilteredTotal ?? $totalPreApprovedIds ?> items
                                </span>
                            </div>
                            <div class="pagination-toolbar__nav">
                                <button class="pagination-button pagination-button--first" onclick="changePreapprovedPage(1)" <?= $preapprovedCurrentPage <= 1 ? 'disabled' : '' ?>><i class="fas fa-angle-double-left"></i></button>
                                <button class="pagination-button pagination-button--prev" onclick="changePreapprovedPage(<?= $preapprovedCurrentPage - 1 ?>)" <?= $preapprovedCurrentPage <= 1 ? 'disabled' : '' ?>><i class="fas fa-angle-left"></i></button>
                                <div class="pagination-pages">
                                    <button class="pagination-page is-active" data-page="<?= $preapprovedCurrentPage ?>"><?= $preapprovedCurrentPage ?></button>
                                </div>
                                <button class="pagination-button pagination-button--next" onclick="changePreapprovedPage(<?= $preapprovedCurrentPage + 1 ?>)" <?= ($totalPreApprovedPages ?? 1) <= $preapprovedCurrentPage ? 'disabled' : '' ?>><i class="fas fa-angle-right"></i></button>
                                <button class="pagination-button pagination-button--last" onclick="changePreapprovedPage(<?= ($totalPreApprovedPages ?? 1) ?>)" <?= ($totalPreApprovedPages ?? 1) <= $preapprovedCurrentPage ? 'disabled' : '' ?>><i class="fas fa-angle-double-right"></i></button>
                            </div>
                            <div class="pagination-toolbar__page-size">
                                <label for="preapproved-items-per-page">Items per page:</label>
                                <select id="preapproved-items-per-page" onchange="changePreapprovedItemsPerPage(this.value)">
                                    <option value="9" <?= $preapprovedItemsPerPage == 9 ? 'selected' : '' ?>>9</option>
                                    <option value="18" <?= $preapprovedItemsPerPage == 18 ? 'selected' : '' ?>>18</option>
                                    <option value="27" <?= $preapprovedItemsPerPage == 27 ? 'selected' : '' ?>>27</option>
                                    <option value="36" <?= $preapprovedItemsPerPage == 36 ? 'selected' : '' ?>>36</option>
                                </select>
                            </div>
                        </div>
                        <input type="hidden" id="preapproved-current-page" value="<?= $preapprovedCurrentPage ?>">
                        <input type="hidden" id="preapproved-total-pages" value="<?= ($totalPreApprovedPages ?? 1) ?>">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sections Tab -->
            <div id="sections-tab" class="tab-pane <?= $currentTab === 'sections' ? 'active' : '' ?>">
                <div class="card management-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Section Directory
                            <small class="text-muted">(<?= count($sections) ?> total)</small>
                        </h5>
                        <div class="action-buttons">
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                                <i class="fas fa-plus me-1"></i>Create Section
                            </button>
                            <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                                <i class="fas fa-plus me-1"></i>Create Subject
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 section-directory-table" id="sectionsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Section</th>
                                        <th>Department</th>
                                        <th>Code</th>
                                        <th>Faculty</th>
                                        <th>Students</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="sectionsTableBody">
                                    <?php foreach ($sections as $section): ?>
                                    <tr class="section-row" data-section-id="<?= $section['id'] ?>">
                                        <td>
                                            <strong><?= htmlspecialchars($section['name']) ?></strong>
                                            <?php $displayCode = !empty($section['code']) ? $section['code'] : ($section['name'] . ' - ' . $section['department']); ?>
                                            <?php if (!empty($displayCode)): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($displayCode) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($section['department']) ?></td>
                                        <td>
                                            <?php $displayCodeCol = !empty($section['code']) ? $section['code'] : ($section['name'] . ' - ' . $section['department']); ?>
                                            <?= htmlspecialchars($displayCodeCol) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-purple"><?= $section['faculty_count'] ?> Faculty</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success"><?= $section['student_count'] ?> Students</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $section['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($section['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= formatUserCreatedAt($section['created_at']) ?></td>
                                        <td class="text-end">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a class="dropdown-item" href="#" onclick="editSection(<?= $section['id'] ?>)"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                                    <li><a class="dropdown-item text-danger" href="#" onclick="deleteSection(<?= $section['id'] ?>)"><i class="fas fa-trash me-2"></i>Delete</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr id="section-details-<?= $section['id'] ?>" class="d-none">
                                        <td colspan="8">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <div class="section-detail-block section-detail-block--faculty">
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <h6 class="mb-0">Faculty</h6>
                                                            <span class="badge bg-purple"><?= (int)$section['faculty_count'] ?> Total</span>
                                                        </div>
                                                        <ul class="list-group">
                                                            <?php $facList = getSectionFacultyList($section['id']); if (empty($facList)): ?>
                                                                <li class="list-group-item">No faculty assigned</li>
                                                            <?php else: foreach ($facList as $f): ?>
                                                                <?php
                                                                $ffn = trim($f['first_name'] ?? '');
                                                                $fmn = trim($f['middle_name'] ?? '');
                                                                $fln = trim($f['last_name'] ?? '');
                                                                $femail = trim($f['email'] ?? '');
                                                                $fusername = trim($f['username'] ?? '');
                                                                $fdisplayName = '';
                                                                if ($fln !== '' && $ffn !== '') { $fdisplayName = $fln . ', ' . $ffn . ($fmn !== '' ? ' ' . $fmn : ''); }
                                                                elseif ($fln !== '') { $fdisplayName = $fln; }
                                                                elseif ($ffn !== '') { $fdisplayName = $ffn; }
                                                                elseif ($femail !== '') { $fdisplayName = ucfirst(explode('@', $femail)[0]); }
                                                                elseif ($fusername !== '') { $fdisplayName = $fusername; }
                                                                else { $fdisplayName = 'Name unavailable'; }
                                                                $finitials = strtoupper(substr($fln !== '' ? $fln : ($fusername !== '' ? $fusername : 'F'), 0, 1) . substr($ffn !== '' ? $ffn : ($fusername !== '' ? $fusername : 'A'), 0, 1));
                                                                ?>
                                                                <li class="list-group-item faculty-item">
                                                                    <div class="faculty-avatar"><?= htmlspecialchars($finitials) ?></div>
                                                                    <div class="faculty-info">
                                                                        <div class="faculty-name"><?= htmlspecialchars($fdisplayName) ?></div>
                                                                        <div class="faculty-meta">
                                                                            <?php if (!empty($fusername)): ?>
                                                                                <span class="faculty-username"><i class="fas fa-user me-1"></i>@<?= htmlspecialchars($fusername) ?></span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <?php if (!empty($femail)): ?>
                                                                            <div class="info-line"><span class="info-label">Email:</span><a class="student-email" href="mailto:<?= htmlspecialchars($femail) ?>"><?= htmlspecialchars($femail) ?></a></div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <?php if (!empty($fusername)): ?>
                                                                        <button class="btn btn-sm btn-outline-secondary faculty-copy" data-value="<?= htmlspecialchars($fusername) ?>" title="Copy username"><i class="fas fa-copy"></i></button>
                                                                    <?php endif; ?>
                                                                </li>
                                                            <?php endforeach; endif; ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="section-detail-block section-detail-block--student">
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <h6 class="mb-0">Students</h6>
                                                            <span class="badge bg-success"><?= (int)$section['student_count'] ?> Total</span>
                                                        </div>
                                                        <ul class="list-group">
                                                            <?php $stuList = getSectionStudentList($section['id']); if (empty($stuList)): ?>
                                                                <li class="list-group-item">No students in this section</li>
                                                            <?php else: foreach ($stuList as $s): ?>
                                                                <?php
                                                                $fn = trim($s['first_name'] ?? '');
                                                                $mn = trim($s['middle_name'] ?? '');
                                                                $ln = trim($s['last_name'] ?? '');
                                                                $email = trim($s['email'] ?? '');
                                                                $username = trim($s['username'] ?? '');
                                                                $displayName = '';
                                                                if ($ln !== '' && $fn !== '') { $displayName = $ln . ', ' . $fn . ($mn !== '' ? ' ' . $mn : ''); }
                                                                elseif ($ln !== '') { $displayName = $ln; }
                                                                elseif ($fn !== '') { $displayName = $fn; }
                                                                elseif ($email !== '') { $displayName = ucfirst(explode('@', $email)[0]); }
                                                                elseif ($username !== '') { $displayName = $username; }
                                                                else { $displayName = 'Name unavailable'; }
                                                                $initials = strtoupper(substr($ln !== '' ? $ln : ($username !== '' ? $username : 'S'), 0, 1) . substr($fn !== '' ? $fn : ($username !== '' ? $username : 'T'), 0, 1));
                                                                ?>
                                                                <li class="list-group-item student-item">
                                                                    <div class="student-avatar"><?= htmlspecialchars($initials) ?></div>
                                                                    <div class="student-info">
                                                                        <div class="student-name"><?= htmlspecialchars($displayName) ?></div>
                                                                        <div class="student-meta">
                                                                            <?php if (!empty($s['id_number'])): ?>
                                                                                <span class="badge student-id" data-id="<?= htmlspecialchars($s['id_number']) ?>">ID: <?= htmlspecialchars($s['id_number']) ?></span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <?php if (!empty($email)): ?>
                                                                            <div class="info-line"><span class="info-label">Email:</span><a class="student-email" href="mailto:<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></a></div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <?php if (!empty($s['id_number'])): ?>
                                                                        <button class="btn btn-sm btn-outline-secondary student-copy" data-id="<?= htmlspecialchars($s['id_number']) ?>" title="Copy ID"><i class="fas fa-copy"></i></button>
                                                                    <?php endif; ?>
                                                                </li>
                                                            <?php endforeach; endif; ?>
                                                        </ul>
                                                        <small class="text-muted">Showing up to 20 students</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="section-detail-block section-detail-block--subjects">
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <h6 class="mb-0">Subjects</h6>
                                                        </div>
                                                        <ul class="list-group">
                                                            <?php $subList = getSectionSubjectList($section['id']); if (empty($subList)): ?>
                                                                <li class="list-group-item">No subjects assigned</li>
                                                            <?php else: foreach ($subList as $sub): ?>
                                                                <li class="list-group-item">
                                                                    <div class="fw-bold"><?= htmlspecialchars($sub['name']) ?></div>
                                                                    <small class="text-muted"><?= htmlspecialchars($sub['code']) ?></small>
                                                                </li>
                                                            <?php endforeach; endif; ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (empty($sections)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-layer-group fa-2x mb-3"></i>
                            <p>No sections found. Create a section to get started.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- Subjects Tab -->
        <div id="subjects-tab" class="tab-pane <?= $currentTab === 'subjects' ? 'active' : '' ?>">
            <div class="card management-card border-theme">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Subjects <small class="text-muted">(<?= (int)($totalSubjects ?? 0) ?> total)</small></h5>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-outline-secondary" id="refreshSubjects"><i class="fas fa-sync"></i></button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Faculty</th>
                                    <th style="width:160px" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($subjects)): foreach ($subjects as $sub): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($sub['code'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($sub['name'] ?? '') ?></td>
                                        <td>
                                            <?php if (!empty($sub['faculty_names'])): ?>
                                                <?= htmlspecialchars($sub['faculty_names']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-secondary btn-assign-subject me-1" data-subject-id="<?= (int)$sub['id'] ?>" data-subject-name="<?= htmlspecialchars($sub['name'] ?? '') ?>" title="Assign to Section"><i class="fas fa-link"></i></button>
                                            <button class="btn btn-sm btn-outline-secondary btn-delete-subject" data-subject-id="<?= (int)$sub['id'] ?>" title="Delete Subject"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">No subjects found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($currentTab === 'subjects'): ?>
                    <div class="pagination-toolbar m-3" id="subjects-pagination-toolbar">
                        <div class="pagination-toolbar__info">
                            <span id="subjects-pagination-info">
                                <?= ($subjectsCurrentPage - 1) * $subjectsItemsPerPage + 1 ?> - <?= min($subjectsCurrentPage * $subjectsItemsPerPage, $totalSubjects) ?> of <?= $totalSubjects ?> items
                            </span>
                        </div>
                        <div class="pagination-toolbar__nav">
                            <button class="pagination-button pagination-button--first" onclick="changeSubjectsPage(1)" <?= $subjectsCurrentPage <= 1 ? 'disabled' : '' ?>><i class="fas fa-angle-double-left"></i></button>
                            <button class="pagination-button pagination-button--prev" onclick="changeSubjectsPage(<?= $subjectsCurrentPage - 1 ?>)" <?= $subjectsCurrentPage <= 1 ? 'disabled' : '' ?>><i class="fas fa-angle-left"></i></button>
                            <div class="pagination-pages">
                                <button class="pagination-page is-active" data-page="<?= $subjectsCurrentPage ?>"><?= $subjectsCurrentPage ?></button>
                            </div>
                            <button class="pagination-button pagination-button--next" onclick="changeSubjectsPage(<?= $subjectsCurrentPage + 1 ?>)" <?= ($totalSubjectsPages ?? 1) <= $subjectsCurrentPage ? 'disabled' : '' ?>><i class="fas fa-angle-right"></i></button>
                            <button class="pagination-button pagination-button--last" onclick="changeSubjectsPage(<?= ($totalSubjectsPages ?? 1) ?>)" <?= ($totalSubjectsPages ?? 1) <= $subjectsCurrentPage ? 'disabled' : '' ?>><i class="fas fa-angle-double-right"></i></button>
                        </div>
                        <div class="pagination-toolbar__page-size">
                            <label for="subjects-items-per-page">Items per page:</label>
                            <select id="subjects-items-per-page" onchange="changeSubjectsItemsPerPage(this.value)">
                                <option value="9" <?= $subjectsItemsPerPage == 9 ? 'selected' : '' ?>>9</option>
                                <option value="18" <?= $subjectsItemsPerPage == 18 ? 'selected' : '' ?>>18</option>
                                <option value="27" <?= $subjectsItemsPerPage == 27 ? 'selected' : '' ?>>27</option>
                                <option value="36" <?= $subjectsItemsPerPage == 36 ? 'selected' : '' ?>>36</option>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" id="subjects-current-page" value="<?= $subjectsCurrentPage ?>">
                    <input type="hidden" id="subjects-total-pages" value="<?= ($totalSubjectsPages ?? 1) ?>">
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div> <!-- End tab-content -->
</div> <!-- End container-fluid -->

<script>
        document.addEventListener('DOMContentLoaded', function(){
            var ref = document.getElementById('refreshSubjects'); if (ref) ref.addEventListener('click', function(){ location.href = '?tab=subjects'; });
            var heroAddBtn = document.getElementById('umAddSubjectHeroBtn');
            if (heroAddBtn) heroAddBtn.addEventListener('click', async function(){
                const ret = await Swal.fire({
                    title: 'Add Subject',
                    html: '<div class="text-start"><label class="form-label">Code</label><input id="umSubCode" class="form-control"><label class="form-label mt-3">Name</label><input id="umSubName" class="form-control"></div>',
                    showCancelButton: true,
                    confirmButtonText: 'Create',
                    confirmButtonColor: '#6b7280',
                    preConfirm: () => ({ code: document.getElementById('umSubCode').value, name: document.getElementById('umSubName').value })
                });
                if (!ret.isConfirmed) return;
                try {
                    const resp = await fetch('/NewFolder/admin/backend/api/create_subject.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ course_code: ret.value.code, course_name: ret.value.name }) });
                    const data = await resp.json().catch(()=>null);
                    if (!resp.ok || !data || data.success === false) { Swal.fire({ icon:'error', title:'Create failed', text:(data&&data.error)||'Error' }); return; }
                    Swal.fire({ icon:'success', title:'Created', timer:1200, showConfirmButton:false });
                    location.href='?tab=subjects';
                } catch(e){ Swal.fire({ icon:'error', title:'Network error' }); }
            });
            var addBtn = document.getElementById('umAddSubjectBtn');
            if (addBtn) addBtn.addEventListener('click', async function(){
                const ret = await Swal.fire({
                    title: 'Add Subject',
                    html: '<div class="text-start"><label class="form-label">Code</label><input id="umSubCode" class="form-control"><label class="form-label mt-3">Name</label><input id="umSubName" class="form-control"></div>',
                    showCancelButton: true,
                    confirmButtonText: 'Create',
                    confirmButtonColor: '#6b7280',
                    preConfirm: () => ({ code: document.getElementById('umSubCode').value, name: document.getElementById('umSubName').value })
                });
                if (!ret.isConfirmed) return;
                try {
                    const resp = await fetch('/NewFolder/admin/backend/api/create_subject.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ course_code: ret.value.code, course_name: ret.value.name }) });
                    const data = await resp.json().catch(()=>null);
                    if (!resp.ok || !data || data.success === false) { Swal.fire({ icon:'error', title:'Create failed', text:(data&&data.error)||'Error' }); return; }
                    Swal.fire({ icon:'success', title:'Created', timer:1200, showConfirmButton:false });
                    location.href='?tab=subjects';
                } catch(e){ Swal.fire({ icon:'error', title:'Network error' }); }
            });
            document.querySelectorAll('.btn-assign-subject').forEach(function(btn){
                btn.addEventListener('click', async function(){
                    const sid = parseInt(btn.getAttribute('data-subject-id'),10)||0;
                    const sname = btn.getAttribute('data-subject-name')||'Subject';
                    if (!sid) return;
                    
                    // Load sections
                    let sections = [];
                    try {
                        const resp = await fetch('/NewFolder/admin/backend/api/sections_simple.php');
                        const data = await resp.json().catch(()=>null);
                        sections = Array.isArray(data && data.data) ? data.data : [];
                    } catch(e){}
                    
                    // Load faculty
                    let faculty = [];
                    try {
                        const resp = await fetch('/NewFolder/admin/backend/api/faculty_list_simple.php');
                        const data = await resp.json().catch(()=>null);
                        faculty = Array.isArray(data && data.data) ? data.data : [];
                    } catch(e){}
                    
                    const html = `
                        <div class="text-start">
                            <div class="mb-3">
                                <label class="form-label">Assign <strong>${sname}</strong> to Instructors:</label>
                                <div class="form-text">Sections are managed in Courses & Enrollment. Here you can assign instructors to this subject globally.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Add Instructors (Optional):</label>
                                <div class="border rounded p-0 position-relative">
                                    <div class="d-flex align-items-center justify-content-between p-2 bg-light border-bottom" style="cursor: pointer;" onclick="document.getElementById('facultyDropdownContent').classList.toggle('d-none')">
                                        <span id="facultyDropdownLabel">Select Instructors...</span>
                                        <i class="fas fa-chevron-down text-muted"></i>
                                    </div>
                                    <div id="facultyDropdownContent" class="p-2 d-none bg-white w-100" style="position: absolute; top: 100%; left: 0; z-index: 1000; border: 1px solid #dee2e6; border-radius: 0 0 0.375rem 0.375rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                        <div id="facultyListContainer" style="max-height: 200px; overflow-y: auto;">
                                            <!-- Checkboxes will be rendered here by JS -->
                                        </div>
                                        
                                        <!-- Pagination Toolbar -->
                                        <div class="pagination-toolbar mt-2 pt-2 border-top" style="font-size: 0.75rem; display: grid; grid-template-columns: 1fr auto 1fr; align-items: center;">
                                            <!-- Left: Info -->
                                            <div id="fac-pagination-info" class="text-muted" style="justify-self: start; white-space: nowrap;"></div>
                                            
                                            <!-- Center: Pagination Controls -->
                                            <div class="d-flex align-items-center gap-1 bg-light rounded-pill px-2 py-0 border" style="justify-self: center;">
                                                <button type="button" class="btn btn-sm btn-link text-dark p-0" id="fac-page-first" title="First"><i class="fas fa-angle-double-left" style="font-size: 0.7rem;"></i></button>
                                                <button type="button" class="btn btn-sm btn-link text-dark p-0" id="fac-page-prev" title="Previous"><i class="fas fa-angle-left" style="font-size: 0.7rem;"></i></button>
                                                <span id="fac-current-page-badge" class="badge bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-1" style="width: 18px; height: 18px; font-size: 0.7rem;">1</span>
                                                <button type="button" class="btn btn-sm btn-link text-dark p-0" id="fac-page-next" title="Next"><i class="fas fa-angle-right" style="font-size: 0.7rem;"></i></button>
                                                <button type="button" class="btn btn-sm btn-link text-dark p-0" id="fac-page-last" title="Last"><i class="fas fa-angle-double-right" style="font-size: 0.7rem;"></i></button>
                                            </div>
                                            
                                            <!-- Right: Items per page -->
                                            <div class="d-flex align-items-center gap-1" style="justify-self: end; white-space: nowrap;">
                                                <span>Items:</span>
                                                <select id="fac-items-per-page" class="form-select form-select-sm py-0 ps-1 pe-3" style="width: auto; font-size: 0.75rem;">
                                                    <option value="6">6</option>
                                                    <option value="9" selected>9</option>
                                                    <option value="12">12</option>
                                                    <option value="18">18</option>
                                                    <option value="24">24</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;

                    // Pagination State
                    let facState = {
                        all: faculty, // All faculty from DB
                        assigned: new Set(), // IDs of faculty already assigned to current section
                        available: [], // all filtered by assigned
                        page: 1,
                        perPage: 9,
                        selected: new Set() // IDs selected to be added
                    };

                    async function loadAssignedInstructors(secId) {
                        const area = document.getElementById('assignedInstructorsArea');
                        const list = document.getElementById('assignedInstructorsList');
                        if (!secId) { area.style.display = 'none'; return; }

                        area.style.display = 'block';
                        list.innerHTML = '<div class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';

                        try {
                            const resp = await fetch('/NewFolder/admin/backend/api/get_section_instructors.php?section_id=' + secId + '&subject_id=' + sid);
                            const res = await resp.json();
                            const assigned = (res.success && Array.isArray(res.data)) ? res.data : [];
                            
                            facState.assigned.clear();
                            assigned.forEach(a => facState.assigned.add(String(a.id)));
                            
                            // Render Assigned List
                            if (assigned.length === 0) {
                                area.style.display = 'none';
                            } else {
                                area.style.display = 'block';
                                list.innerHTML = assigned.map(a => `
                                    <div class="d-flex justify-content-between align-items-center mb-1 border-bottom pb-1 last-border-0">
                                        <span class="small">${a.name} <span class="text-muted">(${a.username})</span></span>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 unassign-btn" data-id="${a.id}" data-name="${a.name}" style="font-size: 0.7rem;">Unassign</button>
                                    </div>
                                `).join('');
                                
                                // Bind Unassign Buttons
                                list.querySelectorAll('.unassign-btn').forEach(btn => {
                                    btn.onclick = () => unassignInstructor(btn.getAttribute('data-id'), btn.getAttribute('data-name'));
                                });
                            }
                            
                            // Update Available List
                            updateAvailableFaculty();
                            
                        } catch(e) {
                            console.error(e);
                            list.innerHTML = '<div class="text-danger small">Failed to load assigned instructors</div>';
                        }
                    }
                    
                    async function unassignInstructor(fid, name) {
                        const secId = document.getElementById('umAssignSection').value;
                        const conf = await Swal.fire({
                            title: 'Unassign Instructor?',
                            text: `Remove ${name} from this subject?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            confirmButtonText: 'Yes, unassign'
                        });
                        
                        if (conf.isConfirmed) {
                            try {
                                const resp = await fetch('/NewFolder/admin/backend/api/unassign_instructor_from_section.php', {
                                    method: 'POST',
                                    headers: {'Content-Type': 'application/json'},
                                    body: JSON.stringify({ section_id: secId, faculty_id: fid, subject_id: sid })
                                });
                                const data = await resp.json();
                                if (data.success) {
                                    Swal.fire('Unassigned', 'Instructor removed successfully', 'success');
                                    loadAssignedInstructors(secId); // Reload lists
                                    // Refresh the main page if needed (to update the background list)
                                    // We can try to reload the page or trigger a specific refresh
                                    setTimeout(() => {
                                         const url = new URL(window.location);
                                         url.searchParams.set('tab', 'subjects');
                                         window.location.href = url.toString();
                                    }, 1000);
                                } else {
                                    Swal.fire('Error', data.error || 'Failed to unassign', 'error');
                                }
                            } catch(e) {
                                Swal.fire('Error', 'Network error', 'error');
                            }
                        }
                    }

                    function updateAvailableFaculty() {
                        // Filter facState.all where id is NOT in facState.assigned
                        facState.available = facState.all.filter(f => !facState.assigned.has(String(f.id)));
                        facState.page = 1;
                        renderFacPage();
                    }

                    function renderFacPage() {
                        const container = document.getElementById('facultyListContainer');
                        if(!container) return;
                        
                        const total = facState.available.length;
                        const totalPages = Math.ceil(total / facState.perPage) || 1;
                        facState.page = Math.min(Math.max(1, facState.page), totalPages);
                        
                        const start = (facState.page - 1) * facState.perPage;
                        const end = Math.min(start + facState.perPage, total);
                        const slice = facState.available.slice(start, end);
                        
                        if(slice.length === 0) {
                            container.innerHTML = '<div class="text-muted small text-center py-2">No available instructors found</div>';
                        } else {
                            container.innerHTML = slice.map(f => {
                                const isChecked = facState.selected.has(String(f.id)) ? 'checked' : '';
                                return `<div class="form-check mb-1">
                                    <input class="form-check-input fac-checkbox" type="checkbox" value="${f.id}" id="fac${f.id}" ${isChecked}>
                                    <label class="form-check-label" for="fac${f.id}">
                                        ${f.name} <small class="text-muted">(${f.username})</small>
                                    </label>
                                </div>`;
                            }).join('');
                            
                            // Re-attach listeners to new checkboxes
                            container.querySelectorAll('.fac-checkbox').forEach(cb => {
                                cb.addEventListener('change', e => {
                                    if(e.target.checked) facState.selected.add(e.target.value);
                                    else facState.selected.delete(e.target.value);
                                    updateLabel();
                                });
                            });
                        }
                        
                        // Update Pagination UI
                        document.getElementById('fac-pagination-info').textContent = total > 0 ? `${start + 1} - ${end} of ${total} items` : '0 items';
                        document.getElementById('fac-current-page-badge').textContent = facState.page;
                        
                        document.getElementById('fac-page-first').disabled = facState.page <= 1;
                        document.getElementById('fac-page-prev').disabled = facState.page <= 1;
                        document.getElementById('fac-page-next').disabled = facState.page >= totalPages;
                        document.getElementById('fac-page-last').disabled = facState.page >= totalPages;
                    }

                    function updateLabel() {
                        const count = facState.selected.size;
                        const label = document.getElementById('facultyDropdownLabel');
                        if(count === 0) label.textContent = 'Select Instructors...';
                        else label.textContent = `${count} Instructor${count > 1 ? 's' : ''} Selected`;
                    }

                    const ret = await Swal.fire({
                        title: 'Assign Subject',
                        html: html,
                        didOpen: () => {
                            // Initial Load: show available faculty list
                            updateAvailableFaculty();
                            // Pagination Listeners
                            document.getElementById('fac-page-first').onclick = () => { facState.page = 1; renderFacPage(); };
                            document.getElementById('fac-page-prev').onclick = () => { facState.page--; renderFacPage(); };
                            document.getElementById('fac-page-next').onclick = () => { facState.page++; renderFacPage(); };
                            document.getElementById('fac-page-last').onclick = () => { facState.page = Math.ceil(facState.available.length / facState.perPage); renderFacPage(); };
                            
                            document.getElementById('fac-items-per-page').onchange = (e) => {
                                facState.perPage = Number(e.target.value);
                                facState.page = 1;
                                renderFacPage();
                            };
                        },
                        showCancelButton: true,
                        confirmButtonText: 'Assign',
                        confirmButtonColor: '#6b7280',
                        preConfirm: () => {
                            // Convert Set to Array
                            const facIds = Array.from(facState.selected);
                            return { instructor_ids: facIds };
                        }
                    });
                    
                    if (!ret.isConfirmed) return;
                    
                    try {
                        const resp = await fetch('/NewFolder/admin/backend/api/assign_course_instructors.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                course_id: sid,
                                faculty_ids: ret.value.instructor_ids
                            })
                        });
                        const data = await resp.json().catch(()=>null);
                        if (!resp.ok || !data || data.success === false) {
                            Swal.fire({ icon:'error', title:'Assignment failed', text:(data&&data.error)||'Error' });
                            return;
                        }
                        
                        await Swal.fire({ icon:'success', title:'Assigned successfully', timer:1200, showConfirmButton:false });
                        
                        // Force refresh of the subjects tab to show updated data immediately
                        // Using URL param to ensure we stay on the tab
                        setTimeout(() => {
                             const url = new URL(window.location);
                             url.searchParams.set('tab', 'subjects');
                             window.location.href = url.toString();
                        }, 500);

                    } catch(e){ Swal.fire({ icon:'error', title:'Network error' }); }
                });
            });
            document.querySelectorAll('.btn-delete-subject').forEach(function(btn){
                btn.addEventListener('click', async function(){
                    var sid = parseInt(btn.getAttribute('data-subject-id'),10)||0; if (!sid) return;
                    const conf = await Swal.fire({
                        icon: 'warning',
                        title: 'Are you sure?',
                        text: "You are about to delete this subject. This will remove it from all sections and faculty assignments. This action cannot be undone!",
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete it',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d'
                    });
                    if (!conf.isConfirmed) return;
                    try { const resp = await fetch('/NewFolder/admin/backend/api/delete_subject.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body: JSON.stringify({ course_id: sid }) }); const data = await resp.json().catch(()=>null); if (!resp.ok || !data || data.success===false){ Swal.fire({ icon:'error', title:'Delete failed', text:(data&&data.error)||'Error' }); return; } location.href='?tab=subjects'; } catch(e){ Swal.fire({ icon:'error', title:'Network error' }); }
                });
            });
        });
        </script>
    </main>

    <!-- Modals will go here -->
    
    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addUserForm" method="POST" action="/NewFolder/admin/backend/user_management_backend.php">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="debug" value="1">
                        
                        <!-- Basic Information -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-4">
                                <label for="middle_name" class="form-label">Middle Name</label>
                                <input type="text" class="form-control" id="middle_name" name="middle_name">
                            </div>
                            <div class="col-md-4">
                                <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        
                        <!-- Account Details -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <div class="form-text">Must be unique, 3-20 characters</div>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        
                        <!-- Password -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">Minimum 8 characters</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Role -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="faculty">Faculty</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <input type="hidden" name="status" value="active">
                                <div class="form-control-plaintext text-success fw-bold">Active</div>
                            </div>
                        </div>
                        
                        <!-- Hidden fields for default settings -->
                        <input type="hidden" name="two_factor_enabled" value="0">
                        <input type="hidden" name="send_welcome_email" value="0">
                        
                        <!-- Validation Messages -->
                        <div id="addUserValidation" class="alert alert-danger" style="display: none;"></div>
                        
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="addUserSubmitBtn">
                            <i class="fas fa-user-plus me-1"></i>Add User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    


    <!-- CSV Import Modal (for Pre-approved IDs) -->
    <div class="modal fade" id="csvImportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-csv me-2"></i>Import Verified IDs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Upload a CSV file to bulk import verified student IDs. The file should have no header or a header row (auto-detected) and contain:</p>
                    <ul class="text-muted small">
                        <li><strong>Column 1:</strong> Student ID Number (Required)</li>
                        <li><strong>Column 2:</strong> Full Name (Required). Accepted formats:
                            <ul>
                                <li><em>First Middle Last</em> (e.g., "Juan A. Dela Cruz")</li>
                                <li><em>Last, First Middle</em> (e.g., "Dela Cruz, Juan A.")</li>
                            </ul>
                        </li>
                    </ul>
                    <div class="mb-3">
                        <label class="form-label d-flex justify-content-between align-items-center">
                            Select CSV File
                            <a href="/NewFolder/admin/sample_verified_ids.csv" download class="btn btn-link btn-sm p-0 text-decoration-none">
                                <i class="fas fa-download me-1"></i>Download Sample
                            </a>
                        </label>
                        <input class="form-control" type="file" id="csvFile" accept=".csv">
                    </div>
                    <div id="csvPreview" class="d-none">
                        <h6>Preview (First 5 rows)</h6>
                        <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="csvPreviewTable">
                                <thead><tr><th>ID Number</th><th>Full Name</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="btnProcessCsv" onclick="processCsv()" disabled>Import</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Section Modal -->
    <div class="modal fade" id="assignSectionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-layer-group me-2"></i>Assign Section</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="assignSectionUserId">
                    <input type="hidden" id="assignSectionUserRole">
                    <input type="hidden" id="assignSectionIsBulk" value="0">
                    <div id="assignSectionCurrent" class="mb-3 text-muted small"></div>
                    <div class="mb-3">
                        <label class="form-label">Select Section</label>
                        <select class="form-select" id="assignSectionSelect">
                            <option value="">Loading...</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitAssignSection()">Assign</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching functions
        function switchTab(tab) {
            // Update URL without page reload
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            
            // Reset pagination when switching tabs
            if (tab === 'pending') {
                url.searchParams.set('pending_page', '1');
            } else if (tab === 'users') {
                url.searchParams.set('page', '1');
            }
            
            window.history.pushState({}, '', url);
            
            // Reload page to show new tab content
            location.reload();
        }
        
        function switchUserType(type) {
            // Update URL without page reload
            const url = new URL(window.location);
            url.searchParams.set('tab', 'users');
            url.searchParams.set('user_type', type);
            url.searchParams.set('page', '1'); // Reset to first page when changing type
            window.history.pushState({}, '', url);
            
            // Reload page to show filtered users
            location.reload();
        }
        
        // Pagination functions
        function changeUsersPage(page) {
            const url = new URL(window.location);
            url.searchParams.set('page', page);
            window.location.href = url.toString();
        }
        
        function changeUsersItemsPerPage(itemsPerPage) {
            const url = new URL(window.location);
            url.searchParams.set('page', '1'); // Reset to first page when changing items per page
            url.searchParams.set('items_per_page', itemsPerPage);
            window.location.href = url.toString();
        }
        
        // Pending registration pagination functions
        function changePendingPage(page) {
            const url = new URL(window.location);
            url.searchParams.set('tab', 'pending');
            url.searchParams.set('pending_page', page);
            window.location.href = url.toString();
        }
        
        function changePendingItemsPerPage(itemsPerPage) {
            const url = new URL(window.location);
            url.searchParams.set('tab', 'pending');
            url.searchParams.set('pending_page', '1'); // Reset to first page when changing items per page
            url.searchParams.set('pending_items_per_page', itemsPerPage);
            window.location.href = url.toString();
        }
        
        // Verified ID pagination functions
        function changePreapprovedPage(page) {
            const url = new URL(window.location);
            url.searchParams.set('tab', 'preapproved');
            url.searchParams.set('preapproved_page', page);
            window.location.href = url.toString();
        }
        function changePreapprovedItemsPerPage(itemsPerPage) {
            const url = new URL(window.location);
            url.searchParams.set('tab', 'preapproved');
            url.searchParams.set('preapproved_page', '1');
            url.searchParams.set('preapproved_items_per_page', itemsPerPage);
            window.location.href = url.toString();
        }
        
        // User management functions
        async function openAssignSubjectModal(userId) {
            document.getElementById('assignSubjectUserId').value = userId;
            const select = document.getElementById('assignSubjectSelect');
            select.innerHTML = '<option value="">Loading...</option>';
            
            // Update Current Subject Info
            const currentInfo = document.getElementById('assignSubjectCurrent');
            if (currentInfo) {
                currentInfo.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading assignments...';
                try {
                    const userRes = await fetch('/NewFolder/admin/backend/api/get_user.php?id=' + userId, { credentials: 'include' });
                    const userData = await userRes.json();
                    if (userData.success && userData.data.courses) {
                        const courses = userData.data.courses;
                        if (courses.length > 0) {
                            const courseNames = courses.map(c => {
                                let label = `${c.course_code} - ${c.course_name}`;
                                let date = c.created_at ? new Date(c.created_at).toLocaleDateString() : '';
                                let desc = c.description ? `<div class="text-muted small mt-1 text-truncate">${c.description}</div>` : '';
                                return `
                                    <div class="alert alert-light border mb-2 py-2">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <strong>${label}</strong>
                                                ${desc}
                                            </div>
                                            <span class="badge bg-secondary text-light ms-2">${date}</span>
                                        </div>
                                    </div>`;
                            }).join('');
                            currentInfo.innerHTML = '<label class="form-label text-muted small">Currently Assigned:</label>' + courseNames;
                        } else {
                            currentInfo.innerHTML = '<div class="alert alert-secondary py-2 text-center text-muted small">No subjects currently assigned</div>';
                        }
                    } else {
                        currentInfo.innerHTML = '<div class="alert alert-secondary py-2 text-center text-muted small">No subjects currently assigned</div>';
                    }
                } catch (e) {
                    console.error(e);
                    currentInfo.innerHTML = '<div class="alert alert-danger py-2 text-center small">Failed to load current assignments</div>';
                }
            }

            const modal = new bootstrap.Modal(document.getElementById('assignSubjectModal'));
            modal.show();
            
            try {
                const res = await fetch('/NewFolder/admin/backend/api/list_courses.php', { credentials: 'include' });
                const data = await res.json();
                if (data.success) {
                    if (data.items.length === 0) {
                        select.innerHTML = '<option value="">No subjects available</option>';
                    } else {
                        select.innerHTML = '<option value="">Select Subject</option>' + 
                            data.items.map(c => `<option value="${c.id}">${c.course_code} - ${c.course_name}</option>`).join('');
                    }
                } else {
                    select.innerHTML = '<option value="">Error loading subjects</option>';
                }
            } catch (e) {
                select.innerHTML = '<option value="">Error loading subjects</option>';
            }
        }
        
        async function submitAssignSubject() {
            const userId = document.getElementById('assignSubjectUserId').value;
            const subjectId = document.getElementById('assignSubjectSelect').value;
            
            if (!subjectId) {
                Swal.fire({ icon: 'warning', title: 'Required', text: 'Please select a subject' });
                return;
            }
            
            try {
                const res = await fetch('/NewFolder/admin/backend/api/assign_subject.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
                    },
                    body: JSON.stringify({ user_id: userId, subject_id: subjectId, user_role: 'faculty' })
                });
                const data = await res.json();
                
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('assignSubjectModal')).hide();
                    Swal.fire({ icon: 'success', title: 'Assigned', text: 'Subject assigned successfully', timer: 1500, showConfirmButton: false });
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to assign' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Network error' });
            }
        }
        
        function resetPassword(id) {
            Swal.fire({
                title: 'Reset Password?',
                text: 'This will reset the user\'s password to the default.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0dcaf0',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reset it'
            }).then((result) => {
                if (result.isConfirmed) {
                    submitUserAction('reset_password', id, 'Password reset successfully');
                }
            });
        }
        
        function deleteUser(id) {
             Swal.fire({
                title: 'Delete User?',
                text: "This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete'
            }).then((result) => {
                if (result.isConfirmed) {
                    submitUserAction('delete', id, 'User deleted successfully');
                }
            });
        }

        function submitUserAction(action, id, successMsg) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('id', id);
            
            fetch('/NewFolder/admin/backend/user_management_backend.php', {
                method: 'POST',
                headers: { 
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
                },
                body: formData
            })
            .then(async response => {
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.indexOf("application/json") !== -1) {
                    const data = await response.json();
                    if (data.success) {
                        // If it's a delete action, remove the row instantly
                        if (action === 'delete') {
                            const row = document.querySelector(`tr[data-user-id="${id}"]`) || document.getElementById(`user-row-${id}`);
                            if (row) {
                                row.style.transition = 'opacity 0.5s';
                                row.style.opacity = '0';
                                setTimeout(() => row.remove(), 500);

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted',
                                    text: successMsg,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                return; // Skip reload
                            }
                        }
                        
                        if (data.rows_affected !== undefined && data.rows_affected === 0) {
                             Swal.fire('Warning', 'No changes were made. The user might already be in that state.', 'warning').then(() => location.reload());
                        } else {
                             Swal.fire('Success', successMsg, 'success').then(() => location.reload());
                        }
                    } else {
                        Swal.fire('Error', data.message || data.error || 'Action failed', 'error');
                    }
                } else {
                    // Fallback for redirects or non-JSON responses
                    if (response.ok) {
                         // If it's a delete action, remove the row instantly even for non-JSON success (fallback)
                        if (action === 'delete') {
                            const row = document.querySelector(`tr[data-user-id="${id}"]`) || document.getElementById(`user-row-${id}`);
                            if (row) {
                                row.remove();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted',
                                    text: successMsg,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                return; 
                            }
                        }
                        Swal.fire('Success', successMsg, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', 'Action failed (HTTP ' + response.status + ')', 'error');
                    }
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Error', 'Network error', 'error');
            });
        }
        
        let csvData = [];

        function openCsvImportModal() {
            document.getElementById('csvFile').value = '';
            document.getElementById('csvPreview').classList.add('d-none');
            document.getElementById('btnProcessCsv').disabled = true;
            csvData = [];
            new bootstrap.Modal(document.getElementById('csvImportModal')).show();
        }

        (function() {
            var _csvEl = document.getElementById('csvFile');
            if (!_csvEl) return;
            _csvEl.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const text = e.target.result;
                const lines = text.split('\n').map(l => l.trim()).filter(l => l);
                if (lines.length === 0) {
                    alert('Empty file');
                    return;
                }
                
                // Parse CSV (handles quotes)
                csvData = lines.map(line => {
                    const row = [];
                    let inQuote = false;
                    let start = 0;
                    for (let i = 0; i < line.length; i++) {
                        if (line[i] === '"') inQuote = !inQuote;
                        else if (line[i] === ',' && !inQuote) {
                            row.push(line.substring(start, i).trim().replace(/^"|"$/g, ''));
                            start = i + 1;
                        }
                    }
                    row.push(line.substring(start).trim().replace(/^"|"$/g, ''));
                    return row;
                });
                
                // Show preview
                const tbody = document.querySelector('#csvPreviewTable tbody');
                tbody.innerHTML = '';
                csvData.slice(0, 5).forEach(row => {
                    if (row.length >= 1) {
                        let html = `<td>${row[0]}</td>`;
                        html += `<td>${row[1] || ''}</td>`;
                        html += `<td>${row[3] || ''}</td>`;
                        tbody.innerHTML += `<tr>${html}</tr>`;
                    }
                });
                document.getElementById('csvPreview').classList.remove('d-none');
                document.getElementById('btnProcessCsv').disabled = false;
            };
            reader.readAsText(file);
            });
        })();

        async function processCsv() {
            if (csvData.length === 0) return;
            
            // Confirm
            const conf = await Swal.fire({
                title: 'Import Verified IDs?',
                text: `Ready to import ${csvData.length} IDs. This might take a moment.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Start Import',
                confirmButtonColor: '#6c757d', // Gray color to match
            });
            
            if (!conf.isConfirmed) return;
            
            // Send to backend
            try {
                const btn = document.getElementById('btnProcessCsv');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                
                const res = await fetch('/NewFolder/admin/backend/api/import_verified_ids.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
                    },
                    body: JSON.stringify({ rows: csvData })
                });
                const data = await res.json();
                
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Import Complete', text: data.message, confirmButtonColor: '#6c757d' });
                    bootstrap.Modal.getInstance(document.getElementById('csvImportModal')).hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire({ icon: 'error', title: 'Import Failed', text: data.error || 'Unknown error', confirmButtonColor: '#6c757d' });
                    btn.disabled = false;
                    btn.innerHTML = 'Import';
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Network Error', text: e.message, confirmButtonColor: '#6c757d' });
                document.getElementById('btnProcessCsv').disabled = false;
                document.getElementById('btnProcessCsv').innerHTML = 'Import';
            }
        }

        async function openAssignSectionModal(userId, role) {
            console.log('openAssignSectionModal', userId, role);
            const modalEl = document.getElementById('assignSectionModal');
            if (!modalEl) {
                Swal.fire('Error', 'Modal not found', 'error');
                return;
            }
            
            document.getElementById('assignSectionUserId').value = userId;
            document.getElementById('assignSectionUserRole').value = role;
            document.getElementById('assignSectionIsBulk').value = '0'; // Set to single mode
            const select = document.getElementById('assignSectionSelect');
            select.innerHTML = '<option value="">Loading...</option>';
            
            // Update Current Section Info
            const currentInfo = document.getElementById('assignSectionCurrent');
            if (currentInfo) {
                currentInfo.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading assignments...';
                try {
                    const userRes = await fetch('/NewFolder/admin/backend/api/get_user.php?id=' + userId, { credentials: 'include' });
                    const userData = await userRes.json();
                    if (userData.success && userData.data.sections) {
                        const sections = userData.data.sections;
                        if (sections.length > 0) {
                            const sectionNames = sections.map(s => {
                                let label = s.name;
                                if (s.code && s.code !== s.name) {
                                    if (s.code.includes(s.name)) {
                                        label = s.code;
                                    } else if (s.name.includes(s.code)) {
                                        label = s.name;
                                    } else {
                                        label = `${s.code} - ${s.name}`;
                                    }
                                }
                                return `<span class="badge bg-info text-dark me-1">${label}</span>`;
                            }).join('');
                            currentInfo.innerHTML = 'Currently assigned to: ' + sectionNames;
                        } else {
                            currentInfo.innerHTML = 'Currently not assigned to any section.';
                        }
                    } else {
                        currentInfo.innerHTML = '';
                    }
                } catch (e) {
                    console.error(e);
                    currentInfo.innerHTML = '';
                }
            }
            
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
            
            try {
                const res = await fetch('/NewFolder/admin/backend/api/sections_simple.php', { credentials: 'include' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                if (data.success) {
                    if (Array.isArray(data.data) && data.data.length > 0) {
                        select.innerHTML = '<option value="">Select Section</option>' + 
                            data.data.map(s => {
                                let label = s.name;
                                if (s.code && s.code !== s.name) {
                                    if (s.code.includes(s.name)) {
                                        label = s.code;
                                    } else if (s.name.includes(s.code)) {
                                        label = s.name;
                                    } else {
                                        label = `${s.code} - ${s.name}`;
                                    }
                                }
                                return `<option value="${s.id}">${label}</option>`;
                            }).join('');
                    } else {
                        select.innerHTML = '<option value="">No sections found</option>';
                    }
                } else {
                    select.innerHTML = '<option value="">' + (data.error || 'Error loading sections') + '</option>';
                }
            } catch (e) {
                console.error(e);
                select.innerHTML = '<option value="">Error: ' + e.message + '</option>';
            }
        }
        
        // Bulk Assign Section Function
        async function openBulkAssignSectionModal() {
            const checkboxes = document.querySelectorAll('.user-checkbox:checked');
            if (checkboxes.length === 0) return;
            
            const selectedCount = checkboxes.length;
            
            // Validate roles
            let hasFaculty = false;
            let hasAdmin = false;
            let hasStudent = false;
            
            checkboxes.forEach(cb => {
                const role = cb.getAttribute('data-role');
                if (role === 'faculty') hasFaculty = true;
                else if (role === 'admin' || role === 'super_admin') hasAdmin = true;
                else if (role === 'student') hasStudent = true;
            });

            // Rule 1: Admins can NEVER be assigned sections
            if (hasAdmin) {
                 Swal.fire({
                    icon: 'warning',
                    title: 'Action Not Allowed',
                    text: 'You cannot assign sections to Administrators.'
                });
                return;
            }

            // Rule 2: Faculty cannot be mixed with Students
            if (hasFaculty && hasStudent) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Action Not Allowed',
                    text: 'You cannot assign sections to both Faculty and Students at the same time. Please select only one user type.'
                });
                return;
            }

            // Rule 3: Faculty can ONLY be assigned individually (Count == 1)
            if (hasFaculty && selectedCount > 1) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Action Not Allowed',
                    text: 'You cannot bulk assign sections to Faculty. Assigning a section to a faculty member sets them as the Class Advisor, which must be done individually to ensure one advisor per section.'
                });
                return;
            }
            
            // If we are here:
            // 1. It's either all Students (Bulk OK)
            // 2. Or it's a SINGLE Faculty (Individual OK)
            
            // If Single Faculty, redirect to individual assignment modal
            if (hasFaculty && selectedCount === 1) {
                const userId = checkboxes[0].value;
                openAssignSectionModal(userId, 'faculty');
                return;
            }
            
            // Otherwise, proceed with Bulk Assignment (Students only)
            const userIds = Array.from(checkboxes).map(cb => cb.value);
            
            const modalEl = document.getElementById('assignSectionModal');
            if (!modalEl) return;
            
            document.getElementById('assignSectionUserId').value = JSON.stringify(userIds);
            document.getElementById('assignSectionUserRole').value = 'student'; // Default to student for bulk
            document.getElementById('assignSectionIsBulk').value = '1'; // Set to bulk mode
            
            // Hide current info for bulk
            const currentInfo = document.getElementById('assignSectionCurrent');
            if (currentInfo) currentInfo.innerHTML = `<div class="alert alert-info py-2"><i class="fas fa-users me-2"></i>Assigning section to <strong>${userIds.length}</strong> selected users</div>`;
            
            const select = document.getElementById('assignSectionSelect');
            select.innerHTML = '<option value="">Loading...</option>';
            
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
            
            // Load sections
            try {
                const res = await fetch('/NewFolder/admin/backend/api/sections_simple.php', { credentials: 'include' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                if (data.success && Array.isArray(data.data)) {
                    select.innerHTML = '<option value="">Select Section</option>' + 
                        data.data.map(s => {
                             let label = s.name;
                                if (s.code && s.code !== s.name) {
                                    if (s.code.includes(s.name)) {
                                        label = s.code;
                                    } else if (s.name.includes(s.code)) {
                                        label = s.name;
                                    } else {
                                        label = `${s.code} - ${s.name}`;
                                    }
                                }
                            return `<option value="${s.id}">${label}</option>`;
                        }).join('');
                } else {
                    select.innerHTML = '<option value="">No sections found</option>';
                }
            } catch (e) {
                select.innerHTML = '<option value="">Error loading sections</option>';
            }
        }
        
        async function submitAssignSection() {
            const isBulk = document.getElementById('assignSectionIsBulk').value === '1';
            const userIdVal = document.getElementById('assignSectionUserId').value;
            const sectionId = document.getElementById('assignSectionSelect').value;
            const role = document.getElementById('assignSectionUserRole').value;
            
            if (!sectionId) {
                Swal.fire({ icon: 'warning', title: 'Required', text: 'Please select a section' });
                return;
            }
            
            try {
                // Determine payload based on mode
                let payload = {};
                if (isBulk) {
                    payload = {
                        user_ids: JSON.parse(userIdVal),
                        section_id: sectionId,
                        user_role: role,
                        is_bulk: true
                    };
                } else {
                    payload = {
                        user_id: userIdVal,
                        section_id: sectionId,
                        user_role: role
                    };
                }

                const res = await fetch('/NewFolder/admin/backend/api/assign_section.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('assignSectionModal')).hide();
                    Swal.fire({ icon: 'success', title: 'Assigned', text: data.message, timer: 1500, showConfirmButton: false });
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to assign' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Network error' });
            }
        }
        
            // Pre-approved IDs Filter
            const preapprovedTypeFilter = document.getElementById('preapprovedTypeFilter');
            const preapprovedSectionFilter = document.getElementById('preapprovedSectionFilter');
            const preapprovedSearch = document.getElementById('preapprovedSearch');
            
            function filterPreApproved() {
                const type = preapprovedTypeFilter ? preapprovedTypeFilter.value : 'all';
                const section = preapprovedSectionFilter ? preapprovedSectionFilter.value : 'all';
                const query = preapprovedSearch ? preapprovedSearch.value.toLowerCase().trim() : '';
                
                const rows = document.querySelectorAll('#preApprovedTableBody tr');
                
                rows.forEach(row => {
                    // Assuming columns: 0=ID, 1=Type, 2=Status
                    const idCell = row.children[0];
                    const typeCell = row.children[1];
                    
                    if (!idCell || !typeCell) return;
                    
                    const idText = idCell.textContent.toLowerCase();
                    const typeText = typeCell.textContent.toLowerCase();
                    
                    const matchesType = (type === 'all') || (typeText.includes(type));
                    const matchesQuery = (query === '') || (idText.includes(query));
                    
                    if (matchesType && matchesQuery) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
            
            if (preapprovedTypeFilter) preapprovedTypeFilter.addEventListener('change', filterPreApproved);
            if (preapprovedSectionFilter) preapprovedSectionFilter.addEventListener('change', filterPreApproved);
            if (preapprovedSearch) preapprovedSearch.addEventListener('input', filterPreApproved);
        
        // Section functions
        function editSection(id) {
            // Load section data and open edit modal
            fetch('/NewFolder/admin/backend/api/sections.php', { credentials: 'include' })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) throw new Error(data.error || 'Failed to load sections');
                    const section = (data.data || []).find(s => Number(s.id) === Number(id));
                    if (!section) throw new Error('Section not found');
                    document.getElementById('edit_section_id').value = section.id;
                    document.getElementById('edit_section_name').value = section.name || '';
                    document.getElementById('edit_section_department').value = section.department || '';
                    document.getElementById('edit_section_code').value = section.code || '';
                    document.getElementById('editSectionValidation').style.display = 'none';
                    document.getElementById('editSectionValidation').innerHTML = '';
                    const modalEl = document.getElementById('editSectionModal');
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                })
                .catch(err => {
                    Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Unable to edit section' });
                });
        }
        
        function viewSectionDetails(id) {
        }
        
        async function updateSectionStatus(id, status) {
            try {
                const payload = { id: Number(id), name: '', department: '', status };
                // We will fetch current name/department to satisfy backend validation
                const resS = await fetch('/NewFolder/admin/backend/api/sections.php', { credentials: 'include' });
                const js = await resS.json();
                const section = (js.data || []).find(s => Number(s.id) === Number(id));
                if (!section) throw new Error('Section not found');
                payload.name = section.name || '';
                payload.department = section.department || '';
                const res = await fetch('/NewFolder/admin/backend/api/update_section.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                const text = await res.text();
                let data; try { data = JSON.parse(text); } catch { throw new Error('Invalid server response'); }
                if (!res.ok || !data.success) throw new Error(data.error || ('HTTP ' + res.status));
                const row = document.querySelector(`#sectionsTableBody tr.section-row[data-section-id="${id}"]`);
                if (row) {
                    const statusCell = row.children[5];
                    if (statusCell) {
                        statusCell.innerHTML = `<span class="badge bg-${status === 'active' ? 'success' : 'secondary'}">${(status.charAt(0).toUpperCase()+status.slice(1))}</span>`;
                    }
                }
                Swal.fire({ icon: 'success', title: 'Updated', text: `Section ${status}.`, timer: 1200, showConfirmButton: false });
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Failed to update status' });
            }
        }
        
        function deactivateSection(id) { updateSectionStatus(id, 'inactive'); }
        function activateSection(id) { updateSectionStatus(id, 'active'); }
        
        function deleteSection(id) {
            Swal.fire({
                title: 'Delete Section?',
                text: 'This action cannot be undone. Sections with assignments cannot be deleted.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Delete'
            }).then(async (r) => {
                if (!r.isConfirmed) return;
                try {
                    const res = await fetch('/NewFolder/admin/backend/api/delete_section.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'include',
                        body: JSON.stringify({ id: Number(id) })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) throw new Error(data.message || ('HTTP ' + res.status));
                    const row = document.querySelector(`#sectionsTableBody tr.section-row[data-section-id="${id}"]`);
                    const detail = document.getElementById('section-details-' + id);
                    if (row) row.remove();
                    if (detail) detail.remove();
                    Swal.fire({ icon: 'success', title: 'Deleted', text: data.message || 'Section deleted', timer: 1200, showConfirmButton: false });
                } catch (err) {
                    Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Failed to delete section' });
                }
            });
        }
        
        function toggleSectionDetails(id) {
            const row = document.getElementById('section-details-' + id);
            if (!row) return;
            const isHidden = row.classList.contains('d-none');
            if (isHidden) {
                row.classList.remove('d-none');
            } else {
                row.classList.add('d-none');
            }
        }
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Add event listeners for search and filters
            const userSearch = document.getElementById('userSearch');
            if (userSearch) {
                userSearch.addEventListener('input', function() {
                    // Implementation for user search
                });
            }
            
            // Add checkbox select all functionality
            const selectAllUsers = document.getElementById('selectAllUsers');
            const bulkBtn = document.getElementById('bulkAssignSectionBtn');
            const userCheckboxes = document.querySelectorAll('.user-checkbox');

            function updateBulkBtn() {
                const checkboxes = document.querySelectorAll('.user-checkbox:checked');
                const checked = checkboxes.length;
                const wrapper = document.getElementById('bulkAssignSectionBtnWrapper');
                
                let hasRestrictedRole = false;
                checkboxes.forEach(cb => {
                    const role = cb.getAttribute('data-role');
                    if (role === 'admin' || role === 'super_admin' || role === 'faculty') {
                        hasRestrictedRole = true;
                    }
                });
                
                if (bulkBtn) {
                    if (checked > 0) {
                        if (hasRestrictedRole) {
                            bulkBtn.disabled = true;
                            bulkBtn.style.pointerEvents = 'none';
                            bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section (${checked})`;
                            if (wrapper) {
                                wrapper.setAttribute('data-bs-original-title', "Cannot assign sections to Admins or Faculty in bulk");
                                const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                                if (tooltip) {
                                    tooltip.setContent({ '.tooltip-inner': "Cannot assign sections to Admins or Faculty in bulk" });
                                } else {
                                     new bootstrap.Tooltip(wrapper, { title: "Cannot assign sections to Admins or Faculty in bulk" });
                                }
                            }
                        } else {
                            bulkBtn.disabled = false;
                            bulkBtn.style.pointerEvents = 'auto';
                            bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section (${checked})`;
                            if (wrapper) {
                                wrapper.setAttribute('data-bs-original-title', "Assign section to selected users");
                                const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                                if (tooltip) {
                                    tooltip.setContent({ '.tooltip-inner': "Assign section to selected users" });
                                }
                            }
                        }
                    } else {
                        bulkBtn.disabled = true;
                        bulkBtn.style.pointerEvents = 'none';
                        bulkBtn.innerHTML = `<i class="fas fa-layer-group me-1"></i>Assign Section`;
                        if (wrapper) {
                            wrapper.setAttribute('data-bs-original-title', "Select users to assign section");
                            const tooltip = bootstrap.Tooltip.getInstance(wrapper);
                            if (tooltip) {
                                tooltip.setContent({ '.tooltip-inner': "Select users to assign section" });
                            }
                        }
                    }
                }
            }

            if (selectAllUsers) {
                selectAllUsers.addEventListener('change', function() {
                    const checkboxes = document.querySelectorAll('.user-checkbox');
                    checkboxes.forEach(cb => cb.checked = this.checked);
                    updateBulkBtn();
                });
            }
            
            // Event delegation for individual checkboxes
            (function() {
                var _usersTableEl = document.getElementById('usersTable');
                if (!_usersTableEl) return;
                _usersTableEl.addEventListener('change', function(e) {
                    if (e.target.classList.contains('user-checkbox')) {
                        updateBulkBtn();
                    }
                });
            })();

            // Bind click event
            if (bulkBtn) {
                bulkBtn.addEventListener('click', openBulkAssignSectionModal);
            }
            
            const selectAllPending = document.getElementById('selectAllPending');
            const heroBulkApproveBtn = document.getElementById('heroBulkApproveBtn');
            const heroBulkRejectBtn = document.getElementById('heroBulkRejectBtn');
            
            function updateHeroBulkButtons() {
                const checked = document.querySelectorAll('.pending-checkbox:checked').length;
                
                if (heroBulkApproveBtn) {
                    heroBulkApproveBtn.disabled = checked === 0;
                    if (checked > 0) {
                        heroBulkApproveBtn.innerHTML = `<i class="fas fa-check me-2"></i>Bulk Approve (${checked})`;
                        heroBulkApproveBtn.style.opacity = '1';
                    } else {
                        heroBulkApproveBtn.innerHTML = `<i class="fas fa-check me-2"></i>Bulk Approve`;
                    }
                }
                
                if (heroBulkRejectBtn) {
                    heroBulkRejectBtn.disabled = checked === 0;
                    if (checked > 0) {
                        heroBulkRejectBtn.innerHTML = `<i class="fas fa-times me-2"></i>Bulk Reject (${checked})`;
                        heroBulkRejectBtn.style.opacity = '1';
                    } else {
                        heroBulkRejectBtn.innerHTML = `<i class="fas fa-times me-2"></i>Bulk Reject`;
                    }
                }
            }

            if (selectAllPending) {
                selectAllPending.addEventListener('change', function() {
                    const checkboxes = document.querySelectorAll('.pending-checkbox');
                    checkboxes.forEach(cb => cb.checked = this.checked);
                    updateHeroBulkButtons();
                });
            }
            
            // Event delegation for pending checkboxes
            (function() {
                var _pendingTableEl = document.getElementById('pendingTable');
                if (!_pendingTableEl) return;
                _pendingTableEl.addEventListener('change', function(e) {
                    if (e.target.classList.contains('pending-checkbox')) {
                        updateHeroBulkButtons();
                        if (selectAllPending) {
                            const total = document.querySelectorAll('.pending-checkbox').length;
                            const checked = document.querySelectorAll('.pending-checkbox:checked').length;
                            selectAllPending.checked = total > 0 && total === checked;
                            selectAllPending.indeterminate = checked > 0 && checked < total;
                        }
                    }
                });
            })();

            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        });
        
        // Add User Modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const addUserModal = document.getElementById('addUserModal');
            const addUserForm = document.getElementById('addUserForm');
            const roleSelect = document.getElementById('role');
            const passwordToggle = document.getElementById('togglePassword');
            const confirmPasswordToggle = document.getElementById('toggleConfirmPassword');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const validationDiv = document.getElementById('addUserValidation');
            const emailInput = document.getElementById('email');
            const usernameInput = document.getElementById('username');
            
            // Role selection (no additional fields to show/hide)
            
            // Password toggle functionality
            if (passwordToggle && passwordInput) {
                passwordToggle.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    this.querySelector('i').className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
                });
            }
            
            if (confirmPasswordToggle && confirmPasswordInput) {
                confirmPasswordToggle.addEventListener('click', function() {
                    const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    confirmPasswordInput.setAttribute('type', type);
                    this.querySelector('i').className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
                });
            }
            
            // Real-time validation for email and username
            let validationTimeout;
            
            function validateField(field, type) {
                clearTimeout(validationTimeout);
                const value = field.value.trim();
                if (value.length === 0) return;
                
                validationTimeout = setTimeout(async () => {
                    try {
                        const response = await fetch('/NewFolder/admin/backend/api/validate_user_field.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                field: type,
                                value: value
                            })
                        });
                        
                        const data = await response.json();
                        
                        if (validationDiv) {
                            if (!data.available) {
                                validationDiv.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i>${data.message}`;
                                validationDiv.style.display = 'block';
                                field.classList.add('is-invalid');
                            } else {
                                // Remove error for this field if it exists
                                if (validationDiv.innerHTML.includes(data.message)) {
                                    validationDiv.style.display = 'none';
                                    validationDiv.innerHTML = '';
                                }
                                field.classList.remove('is-invalid');
                                field.classList.add('is-valid');
                            }
                        }
                    } catch (error) {
                        // Handle validation error silently
                    }
                }, 500);
            }
            
            if (emailInput) {
                emailInput.addEventListener('blur', () => validateField(emailInput, 'email'));
                emailInput.addEventListener('input', () => {
                    emailInput.classList.remove('is-valid', 'is-invalid');
                });
            }
            
            if (usernameInput) {
                usernameInput.addEventListener('blur', () => validateField(usernameInput, 'username'));
                usernameInput.addEventListener('input', () => {
                    usernameInput.classList.remove('is-valid', 'is-invalid');
                });
            }
            
            // Form validation and submission
            if (addUserForm) {
                addUserForm.addEventListener('submit', function(e) {
                    // Clear previous validation messages
                    if (validationDiv) {
                        validationDiv.style.display = 'none';
                        validationDiv.innerHTML = '';
                    }
                    
                    let hasError = false;
                    let errorMessages = [];

                    // Strict Name Validation (No numbers, max 20 chars)
                    const firstNameInput = document.getElementById('first_name');
                    const lastNameInput = document.getElementById('last_name');
                    const nameRegex = /^[^0-9]*$/;

                    if (firstNameInput) {
                        const fn = firstNameInput.value.trim();
                        if (fn.length > 20) {
                            hasError = true;
                            errorMessages.push('First Name must not exceed 20 characters');
                        }
                        if (!nameRegex.test(fn)) {
                            hasError = true;
                            errorMessages.push('First Name must not contain numbers');
                        }
                    }

                    if (lastNameInput) {
                        const ln = lastNameInput.value.trim();
                        if (ln.length > 20) {
                            hasError = true;
                            errorMessages.push('Last Name must not exceed 20 characters');
                        }
                        if (!nameRegex.test(ln)) {
                            hasError = true;
                            errorMessages.push('Last Name must not contain numbers');
                        }
                    }
                    
                    // Validate passwords match
                    if (passwordInput.value !== confirmPasswordInput.value) {
                        hasError = true;
                        errorMessages.push('Passwords do not match');
                    }
                    
                    // Validate password length
                    if (passwordInput.value.length < 8) {
                        hasError = true;
                        errorMessages.push('Password must be at least 8 characters long');
                    }
                    
                    // Validate username length
                    if (usernameInput.value.length < 3 || usernameInput.value.length > 20) {
                        hasError = true;
                        errorMessages.push('Username must be between 3 and 20 characters');
                    }
                    
                    // Check if fields have validation errors
                    if (emailInput.classList.contains('is-invalid') || usernameInput.classList.contains('is-invalid')) {
                        hasError = true;
                        errorMessages.push('Please fix the validation errors above');
                    }
                    
                    // Display all error messages
                    if (hasError && validationDiv) {
                        validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + errorMessages.join('<br>');
                        validationDiv.style.display = 'block';
                    }
                    
                    // If any validation fails, prevent form submission
                    if (hasError) {
                        e.preventDefault();
                        return false;
                    }
                    
                    // If all validations pass, allow form submission
                    return true;
                });
            }
            
            // Reset form when modal is closed
            if (addUserModal) {
                addUserModal.addEventListener('hidden.bs.modal', function() {
                    if (addUserForm) {
                        addUserForm.reset();
                        if (validationDiv) {
                            validationDiv.style.display = 'none';
                            validationDiv.innerHTML = '';
                        }
                        
                        // Reset password toggle buttons
                        if (passwordInput) passwordInput.setAttribute('type', 'password');
                        if (confirmPasswordInput) confirmPasswordInput.setAttribute('type', 'password');
                        if (passwordToggle) passwordToggle.querySelector('i').className = 'fas fa-eye';
                        if (confirmPasswordToggle) confirmPasswordToggle.querySelector('i').className = 'fas fa-eye';
                        
                        // Reset validation states
                        if (emailInput) emailInput.classList.remove('is-valid', 'is-invalid');
                        if (usernameInput) usernameInput.classList.remove('is-valid', 'is-invalid');
                    }
                });
            }
        });
    </script>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    
    <script>
        // Live update: User Management stats cards (no page refresh) - <?= time() ?>
        (function() {
            const els = {
                totalUsers: document.getElementById('stat-totalUsers'),
                activeStudents: document.getElementById('stat-activeStudents'),
                facultyMembers: document.getElementById('stat-facultyMembers'),
                pendingApproval: document.getElementById('stat-pendingApproval'),
                activeUsers: document.getElementById('stat-activeUsers')
            };
            async function fetchUserStats() {
                const res = await fetch('/NewFolder/admin/backend/api/user_stats.php', {
                    credentials: 'include',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                });
                const text = await res.text();
                let json; try { json = JSON.parse(text); } catch (e) { throw new Error('Invalid JSON'); }
                if (json.success && json.data) {
                    const d = json.data;
                    if (els.totalUsers) els.totalUsers.textContent = d.totalUsers ?? 0;
                    if (els.activeStudents) els.activeStudents.textContent = d.activeStudents ?? 0;
                    if (els.facultyMembers) els.facultyMembers.textContent = d.facultyMembers ?? 0;
                    if (els.pendingApproval) els.pendingApproval.textContent = d.pendingApproval ?? 0;
                    if (els.activeUsers) els.activeUsers.textContent = d.activeUsers ?? 0;
                }
            }
            fetchUserStats();
            setInterval(fetchUserStats, 30000); // refresh every 30s
        })();
    </script>
    
    <!-- Pagination JavaScript -->
    <script src="/NewFolder/shared/js/pagination.js?v=<?= time() ?>"></script>
    
    <!-- User Management JavaScript -->
    
    <script>
        // Clean JavaScript for pending registration functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Handle approve user with confirmation
            window.handleApproveUser = function(userId, button) {
                Swal.fire({
                    title: 'Approve User?',
                    text: 'Approve this pending registration?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, approve',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        processApproveUser(userId, button);
                    }
                });
            };
            
            // Process approve user (separate function to avoid duplication)
            function processApproveUser(userId, button) {
                // Disable button to prevent double-clicking
                const originalButton = button;
                originalButton.disabled = true;
                originalButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                
                // Send AJAX request to new backend
                fetch('/NewFolder/admin/backend/pending_registration_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: 'action=approve&id=' + encodeURIComponent(userId)
                })
                .then(response => {
                    // Handle different response statuses
                    if (response.status === 401) {
                        return response.json().then(data => {
                            throw new Error(data.message || 'Authentication required. Please log in as admin.');
                        });
                    } else if (response.status === 500) {
                        throw new Error('Server error. Please try again later.');
                    } else if (!response.ok) {
                        throw new Error('Network error. Status: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Show success message with SweetAlert
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                        // Remove the row from the table
                        const row = originalButton.closest('tr');
                        if (row) {
                            row.style.transition = 'opacity 0.3s';
                            row.style.opacity = '0';
                            setTimeout(() => {
                                row.remove();
                                // Update pending count if element exists
                                updatePendingCount();
                            }, 300);
                        }
                    } else {
                        // Show error message with SweetAlert
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: data.message
                        });
                        // Re-enable button
                        originalButton.disabled = false;
                        originalButton.innerHTML = '<i class="fas fa-check"></i> Approve';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Show error message with SweetAlert
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: error.message || 'An error occurred while approving the user.'
                    });
                    // Re-enable button
                    originalButton.disabled = false;
                    originalButton.innerHTML = '<i class="fas fa-check"></i> Approve';
                });
            }
            
            // Handle reject user with confirmation
            window.handleRejectUser = function(userId, button) {
                Swal.fire({
                    title: 'Reject User?',
                    text: 'Are you sure you want to reject this user?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, reject it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        processRejectUser(userId, button);
                    }
                });
            };
            
            // Process reject user (separate function to avoid duplication)
            function processRejectUser(userId, button) {
                // Disable button to prevent double-clicking
                const originalButton = button;
                originalButton.disabled = true;
                originalButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                
                // Send AJAX request to new backend
                fetch('/NewFolder/admin/backend/pending_registration_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: 'action=reject&id=' + encodeURIComponent(userId)
                })
                .then(response => {
                    // Handle different response statuses
                    if (response.status === 401) {
                        throw new Error('Authentication required. Please log in as admin.');
                    } else if (response.status === 500) {
                        throw new Error('Server error. Please try again later.');
                    } else if (!response.ok) {
                        throw new Error('Network error. Status: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Show success message with SweetAlert
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                        // Remove the row from the table
                        const row = originalButton.closest('tr');
                        if (row) {
                            row.style.transition = 'opacity 0.3s';
                            row.style.opacity = '0';
                            setTimeout(() => {
                                row.remove();
                                // Update pending count if element exists
                                updatePendingCount();
                            }, 300);
                        }
                    } else {
                        // Show error message with SweetAlert
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: data.message
                        });
                        // Re-enable button
                        originalButton.disabled = false;
                        originalButton.innerHTML = '<i class="fas fa-times"></i> Reject';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Show error message with SweetAlert
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: error.message || 'An error occurred while rejecting the user.'
                    });
                    // Re-enable button
                    originalButton.disabled = false;
                    originalButton.innerHTML = '<i class="fas fa-times"></i> Reject';
                });
            }
            
            // Function to update pending count
            function updatePendingCount() {
                const pendingTableBody = document.querySelector('#pendingTableBody');
                if (pendingTableBody) {
                    const remainingRows = pendingTableBody.querySelectorAll('tr').length;
                    const noDataDiv = document.querySelector('#pending-registration-tab .text-center.py-4');
                    
                    if (remainingRows === 0 && noDataDiv) {
                        noDataDiv.style.display = 'block';
                    }
                    
                    // Update pagination if it exists
                    const paginationInfo = document.getElementById('pending-pagination-info');
                    if (paginationInfo && remainingRows === 0) {
                        paginationInfo.textContent = 'No pending registrations';
                    }
                }
            }
        });
    </script>

    <script>
        // Pre-approved IDs functions
        async function editPreApproved(id) {
            try {
                const res = await fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'include',
                    body: 'action=get&id=' + encodeURIComponent(id)
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'Failed to load record');
                const r = data.data || {};
                document.getElementById('edit_preapproved_id').value = r.id;
                const typeSelect = document.getElementById('edit_preapproved_user_type');
                if (typeSelect) typeSelect.value = 'student';
                const idInput = document.getElementById('edit_preapproved_id_number');
                idInput.value = r.id_number || '';
                applyEditValidation();
                document.getElementById('editPreApprovedValidation').style.display = 'none';
                document.getElementById('editPreApprovedValidation').innerHTML = '';
                const modal = new bootstrap.Modal(document.getElementById('editPreApprovedModal'));
                modal.show();
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Unable to edit' });
            }
        }

        function markPreApprovedUsed(id) {
            Swal.fire({
                title: 'Mark as Claimed?',
                text: 'This will update the status to "Claimed", indicating the ID has been used for registration.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, mark as claimed!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Send AJAX request
                    fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        credentials: 'include',
                        body: 'action=mark_used&id=' + encodeURIComponent(id)
                    })
                    .then(response => {
                        if (response.status === 401) {
                            throw new Error('Authentication required. Please log in as admin.');
                        } else if (!response.ok) {
                            throw new Error('Network error. Status: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: data.message || 'Pre-approved ID marked as claimed!',
                                timer: 2000,
                                showConfirmButton: false
                            });
                            // Reload page to update status
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                        } else {
                            throw new Error(data.message || 'Unknown error occurred');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: error.message || 'An error occurred while marking as used.'
                        });
                    });
                }
            });
        }

        function revertPreApprovedPending(id, force = false) {
            if (!force) {
                Swal.fire({
                    title: 'Revert to Pending?',
                    text: 'This will make the ID available for registration again.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#ffc107',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, revert it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        performRevert(id, false);
                    }
                });
            } else {
                performRevert(id, true);
            }
        }

        function performRevert(id, force) {
            let body = 'action=revert_pending&id=' + encodeURIComponent(id);
            if (force) body += '&force=true';

            fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                credentials: 'include',
                body: body
            })
            .then(response => {
                if (response.status === 401) throw new Error('Authentication required.');
                if (!response.ok) throw new Error('Network error.');
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Reverted!',
                        text: data.message || 'ID status reverted to pending.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    setTimeout(() => window.location.reload(), 2000);
                } else if (data.error_code === 'ACTIVE_USER_EXISTS') {
                    Swal.fire({
                        title: 'Active User Found!',
                        html: `<p class="mb-3">${data.message}</p>
                               <div class="alert alert-warning text-start small">
                                 <i class="fas fa-exclamation-triangle me-1"></i> ${data.details}
                               </div>
                               <p class="small">Are you sure you want to proceed?</p>`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Revert Anyway',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            revertPreApprovedPending(id, true);
                        }
                    });
                } else {
                    throw new Error(data.message || 'Unknown error');
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Error', text: error.message });
            });
        }

        function deletePreApproved(id) {
            Swal.fire({
                title: 'Delete Pre-approved ID?',
                text: 'Are you sure you want to delete this pre-approved ID? This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    const triggerBtn = document.querySelector(`[onclick="deletePreApproved(${id})"]`);
                    if (triggerBtn && 'disabled' in triggerBtn) { triggerBtn.disabled = true; }
                    fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                        credentials: 'include',
                        body: 'action=delete&id=' + encodeURIComponent(id)
                    })
                    .then(res => res.json().catch(() => ({ success: false, message: 'Invalid server response' })))
                    .then(data => {
                        if (data.success) {
                            const row = document.querySelector(`tr[data-preid="${id}"]`) || (triggerBtn ? triggerBtn.closest('tr') : null);
                            if (row) {
                                row.style.transition = 'opacity 0.25s';
                                row.style.opacity = '0';
                                setTimeout(() => { row.remove(); }, 250);
                            }
                            const badge = document.querySelector('#preapproved-tab .badge');
                            if (badge) {
                                const currentCount = parseInt(badge.textContent) || 0;
                                badge.textContent = Math.max(0, currentCount - 1);
                            }
                            const body = document.getElementById('preApprovedTableBody');
                            if (body && body.querySelectorAll('tr').length === 0) {
                                const empty = document.querySelector('#preapproved-tab .text-center.py-4');
                                if (empty) empty.style.display = 'block';
                            }
                            Swal.fire({ icon: 'success', title: 'Deleted', text: data.message || 'Pre-approved ID deleted.', timer: 1200, showConfirmButton: false });
                        } else {
                            Swal.fire({ icon: 'error', title: 'Delete Failed', text: data.message || 'Unable to delete.' });
                        }
                    })
                    .finally(() => {
                        if (triggerBtn && 'disabled' in triggerBtn) { triggerBtn.disabled = false; }
                    });
                }
            });
        }
    </script>

    <script>
        function applyEditValidation() {
            // Force student type validation since we only support students now
            const idInput = document.getElementById('edit_preapproved_id_number');
            const label = document.getElementById('editIdLabel');
            const help = document.getElementById('editIdHelp');
            
            label.innerHTML = 'Student ID Number <span class="text-danger">*</span>';
            help.textContent = 'Enter student ID in format: XX-XXXXX (e.g., 22-08364)';
            idInput.setAttribute('pattern', '^\\d{2}-\\d{5}$');
        }
        document.addEventListener('DOMContentLoaded', function() {
            const idInput = document.getElementById('edit_preapproved_id_number');
            if (idInput) idInput.addEventListener('input', function() {
                const pattern = /^\d{2}-\d{5}$/;
                const value = this.value.trim();
                if (value && pattern.test(value)) { this.classList.add('is-valid'); this.classList.remove('is-invalid'); }
                else if (value) { this.classList.add('is-invalid'); this.classList.remove('is-valid'); }
                else { this.classList.remove('is-invalid','is-valid'); }
            });
            const form = document.getElementById('editPreApprovedForm');
            if (form) form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const id = document.getElementById('edit_preapproved_id').value;
                // Force student type
                const type = 'student';
                const idnum = document.getElementById('edit_preapproved_id_number').value.trim();
                const validation = document.getElementById('editPreApprovedValidation');
                const submit = document.getElementById('editPreApprovedSubmit');
                validation.style.display = 'none'; validation.innerHTML='';
                submit.disabled = true; submit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
                if (!/^\d{2}-\d{5}$/.test(idnum)) {
                    validation.style.display = 'block'; validation.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Enter ID in 00-00000 format (e.g., 22-08364)';
                    submit.disabled = false; submit.innerHTML = '<i class="fas fa-save me-1"></i>Save';
                    return;
                }
                try {
                    const body = new URLSearchParams();
                    body.append('action','update');
                    body.append('id', id);
                    body.append('user_type', type);
                    body.append('id_number', idnum);
                    const res = await fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        credentials: 'include',
                        body: body.toString()
                    });
                    const data = await res.json();
                    if (!data.success) throw new Error(data.message || 'Failed to save');
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editPreApprovedModal'));
                    if (modal) modal.hide();
                    Swal.fire({ icon: 'success', title: 'Saved', text: data.message || 'Updated.', timer: 1200, showConfirmButton: false });
                    const row = document.querySelector(`tr[data-preid="${id}"]`);
                    if (row) {
                        const cells = row.querySelectorAll('td');
                        if (cells[0]) cells[0].textContent = idnum;
                        if (cells[1]) cells[1].textContent = 'Student';
                    }
                } catch (err) {
                    validation.style.display = 'block'; validation.innerHTML = err.message || 'Error saving';
                } finally {
                    submit.disabled = false; submit.innerHTML = '<i class="fas fa-save me-1"></i>Save';
                }
            });
        });
    </script>

    <!-- Add Pre-approved ID Modal -->
    <div class="modal fade" id="addPreApprovedModal" tabindex="-1" aria-labelledby="addPreApprovedModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header text-white admin-modal-header">
                    <h5 class="modal-title" id="addPreApprovedModalLabel">
                        <i class="fas fa-plus me-2"></i>Add Pre-approved ID
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addPreApprovedForm" method="POST" action="/NewFolder/admin/backend/pre_approved_backend.php">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <!-- ID Number -->
                        <div class="mb-3" id="studentIdField">
                            <label for="preapproved_id_number" class="form-label" id="idNumberLabel">Student ID Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="preapproved_id_number" name="id_number" required>
                            <div class="form-text" id="idNumberHelp">Enter student ID in format: XX-XXXXX (e.g., 22-08364)</div>
                        </div>

                        <!-- Name Fields -->
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="preapproved_last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="preapproved_last_name" name="last_name" required placeholder="e.g. Dela Cruz">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="preapproved_first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="preapproved_first_name" name="first_name" required placeholder="e.g. Juan">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="preapproved_middle_name" class="form-label">Middle Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="preapproved_middle_name" name="middle_name" required placeholder="e.g. Santos">
                            </div>
                        </div>
                        
                        <!-- User Type -->
                        <div class="mb-3" style="display: none;">
                            <label for="preapproved_user_type" class="form-label">User Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="preapproved_user_type" name="user_type">
                                <option value="student" selected>Student</option>
                                <option value="faculty">Faculty</option>
                            </select>
                        </div>
                        
                        
                        <!-- Validation Messages -->
                        <div id="addPreApprovedValidation" class="alert alert-danger alert-sm" style="display: none; margin-bottom: 0;"></div>
                        
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-secondary" id="addPreApprovedSubmitBtn">
                            <i class="fas fa-plus me-1"></i>Add ID
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Pre-approved ID Modal -->
    <div class="modal fade" id="editPreApprovedModal" tabindex="-1" aria-labelledby="editPreApprovedModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header admin-modal-header text-white">
                    <h5 class="modal-title" id="editPreApprovedModalLabel"><i class="fas fa-edit me-2"></i>Edit Pre-approved ID</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editPreApprovedForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_preapproved_id">
                        <div class="mb-3">
                            <label class="form-label">User Type</label>
                            <div class="form-control-plaintext">Student</div>
                            <input type="hidden" id="edit_preapproved_user_type" value="student">
                        </div>
                        <div class="mb-3">
                            <label for="edit_preapproved_id_number" class="form-label" id="editIdLabel">ID Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_preapproved_id_number" required>
                            <div class="form-text" id="editIdHelp">Enter student ID in format: XX-XXXXX (e.g., 22-08364)</div>
                        </div>
                        
                        <!-- Name Fields for Edit -->
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_preapproved_last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_preapproved_last_name" required placeholder="e.g. Dela Cruz">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_preapproved_first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_preapproved_first_name" required placeholder="e.g. Juan">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_preapproved_middle_name" class="form-label">Middle Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_preapproved_middle_name" required placeholder="e.g. Santos">
                            </div>
                        </div>
                        <div id="editPreApprovedValidation" class="alert alert-danger" style="display:none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
                        <button type="submit" class="btn btn-primary" id="editPreApprovedSubmit"><i class="fas fa-save me-1"></i>Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Section Modal -->
    <div class="modal fade" id="addSectionModal" tabindex="-1" aria-labelledby="addSectionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header admin-modal-header text-white">
                    <h5 class="modal-title" id="addSectionModalLabel"><i class="fas fa-layer-group me-2"></i>Create Section</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createSectionForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="section_name" class="form-label">Section Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="section_name" name="name" required>
                        </div>
                        <!-- Section Code removed: will be auto-set as "Name - Department" -->
                        <div class="mb-3">
                            <label for="section_department" class="form-label">Department <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="section_department" name="department" required placeholder="e.g., BSIT">
                        </div>
                        <div id="createSectionValidation" class="alert alert-danger" style="display:none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
                        <button type="submit" class="btn btn-primary" id="createSectionSubmit"><i class="fas fa-plus me-1"></i>Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Section Modal -->
    <div class="modal fade" id="editSectionModal" tabindex="-1" aria-labelledby="editSectionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header admin-modal-header text-white">
                    <h5 class="modal-title" id="editSectionModalLabel"><i class="fas fa-edit me-2"></i>Edit Section</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editSectionForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_section_id">
                        <div class="mb-3">
                            <label for="edit_section_name" class="form-label">Section Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_section_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_section_department" class="form-label">Department <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_section_department" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_section_code" class="form-label">Section Code</label>
                            <input type="text" class="form-control" id="edit_section_code" placeholder="e.g., 3A">
                            <div class="form-text">If left blank, code becomes "Name - Department"</div>
                        </div>
                        <div id="editSectionValidation" class="alert alert-danger" style="display:none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
                        <button type="submit" class="btn btn-primary" id="editSectionSubmit"><i class="fas fa-save me-1"></i>Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Subject Modal -->
    <div class="modal fade" id="addSubjectModal" tabindex="-1" aria-labelledby="addSubjectModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header admin-modal-header text-white">
                    <h5 class="modal-title" id="addSubjectModalLabel"><i class="fas fa-book me-2"></i>Create Subject</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createSubjectForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="subject_name" class="form-label">Subject Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="subject_name" required placeholder="e.g., Data Structures">
                        </div>
                        <div class="mb-3">
                            <label for="subject_code" class="form-label">Subject Code</label>
                            <input type="text" class="form-control" id="subject_code" placeholder="Auto from name if empty">
                        </div>
                        <div class="mb-3">
                            <label for="subject_faculty" class="form-label">Assign to Faculty <span class="text-danger">*</span></label>
                            <select class="form-select" id="subject_faculty" required>
                                <option value="">Select Faculty</option>
                            </select>
                            <div class="form-text">Only active faculty are listed</div>
                        </div>
                        <div id="createSubjectValidation" class="alert alert-danger" style="display:none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
                        <button type="submit" class="btn btn-primary" id="createSubjectSubmit"><i class="fas fa-plus me-1"></i>Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        // Bind toggle for section details on entire row
        document.addEventListener('DOMContentLoaded', function() {
            // Active Users Search (Server-side)
            const userSearch = document.getElementById('userSearch');
            if (userSearch) {
                // Restore value from URL
                const params = new URLSearchParams(window.location.search);
                if (params.has('search')) {
                    userSearch.value = params.get('search');
                }
                
                let timeout = null;
                userSearch.addEventListener('input', function() {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        const url = new URL(window.location);
                        const val = userSearch.value.trim();
                        if (val) {
                            url.searchParams.set('search', val);
                        } else {
                            url.searchParams.delete('search');
                        }
                        url.searchParams.set('page', '1');
                        window.location.href = url.toString();
                    }, 800);
                });
                
                userSearch.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(timeout);
                        const url = new URL(window.location);
                        const val = userSearch.value.trim();
                        if (val) {
                            url.searchParams.set('search', val);
                        } else {
                            url.searchParams.delete('search');
                        }
                        url.searchParams.set('page', '1');
                        window.location.href = url.toString();
                    }
                });
            }

            const rows = document.querySelectorAll('#sectionsTable tbody tr.section-row');
            rows.forEach(function(row) {
                row.addEventListener('click', function(e) {
                    if (e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a')) return;
                    const id = this.getAttribute('data-section-id');
                    toggleSectionDetails(id);
                });
            });
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.student-copy');
                if (btn) {
                    const id = btn.getAttribute('data-id');
                    if (id) {
                        if (navigator.clipboard) {
                            navigator.clipboard.writeText(id).then(() => {
                                Swal.fire({ icon: 'success', title: 'Copied', text: 'Student ID copied: ' + id, timer: 1200, showConfirmButton: false });
                            }).catch(() => {
                                Swal.fire({ icon: 'info', title: 'Copy failed', text: id, timer: 1200, showConfirmButton: false });
                            });
                        } else {
                            Swal.fire({ icon: 'info', title: 'Copy failed', text: id, timer: 1200, showConfirmButton: false });
                        }
                    }
                }
                const fbtn = e.target.closest('.faculty-copy');
                if (fbtn) {
                    const val = fbtn.getAttribute('data-value');
                    if (val) {
                        if (navigator.clipboard) {
                            navigator.clipboard.writeText(val).then(() => {
                                Swal.fire({ icon: 'success', title: 'Copied', text: 'Username copied: ' + val, timer: 1200, showConfirmButton: false });
                            }).catch(() => {
                                Swal.fire({ icon: 'info', title: 'Copy failed', text: val, timer: 1200, showConfirmButton: false });
                            });
                        } else {
                            Swal.fire({ icon: 'info', title: 'Copy failed', text: val, timer: 1200, showConfirmButton: false });
                        }
                    }
                }
                
                // Create Section form
                const form = document.getElementById('createSectionForm');
                if (form && !form._bound) {
                    form._bound = true;
                    form.addEventListener('submit', async function(ev) {
                        ev.preventDefault();
                        const nameEl = document.getElementById('section_name');
                        const deptEl = document.getElementById('section_department');
                        const validationDiv = document.getElementById('createSectionValidation');
                        const submitBtn = document.getElementById('createSectionSubmit');
                        validationDiv.style.display = 'none';
                        validationDiv.innerHTML = '';
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';
                        try {
                            const payload = {
                                name: nameEl.value.trim(),
                                department: deptEl.value.trim()
                            };
                            const res = await fetch('/NewFolder/admin/backend/api/create_section.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                credentials: 'include',
                                body: JSON.stringify(payload)
                            });
                            const text = await res.text();
                            let data; try { data = JSON.parse(text); } catch { data = { success: false, error: 'Invalid server response' }; }
                            if (!res.ok || !data.success) {
                                throw new Error(data.error || ('Network error: ' + res.status));
                            }
                            const modal = bootstrap.Modal.getInstance(document.getElementById('addSectionModal'));
                            if (modal) modal.hide();
                            Swal.fire({ icon: 'success', title: 'Section Created', text: data.message || 'The section was created.', timer: 1200, showConfirmButton: false });
                            if (data.data) {
                                appendSectionToTable(data.data);
                            }
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Create';
                        } catch (err) {
                            validationDiv.style.display = 'block';
                            validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + (err.message || 'Failed to create section');
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Create';
                        }
                    });
                }
                // Edit Section form
                const eForm = document.getElementById('editSectionForm');
                if (eForm && !eForm._bound) {
                    eForm._bound = true;
                    eForm.addEventListener('submit', async function(ev) {
                        ev.preventDefault();
                        const idEl = document.getElementById('edit_section_id');
                        const nameEl = document.getElementById('edit_section_name');
                        const deptEl = document.getElementById('edit_section_department');
                        const codeEl = document.getElementById('edit_section_code');
                        const validationDiv = document.getElementById('editSectionValidation');
                        const submitBtn = document.getElementById('editSectionSubmit');
                        validationDiv.style.display = 'none';
                        validationDiv.innerHTML = '';
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
                        try {
                            const payload = {
                                id: Number(idEl.value),
                                name: nameEl.value.trim(),
                                department: deptEl.value.trim(),
                                code: codeEl.value.trim()
                            };
                            const res = await fetch('/NewFolder/admin/backend/api/update_section.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                credentials: 'include',
                                body: JSON.stringify(payload)
                            });
                            const text = await res.text();
                            let data; try { data = JSON.parse(text); } catch { data = { success: false, error: 'Invalid server response' }; }
                            if (!res.ok || !data.success) {
                                throw new Error(data.error || ('Network error: ' + res.status));
                            }
                            const modal = bootstrap.Modal.getInstance(document.getElementById('editSectionModal'));
                            modal?.hide();
                            Swal.fire({ icon: 'success', title: 'Section Updated', text: data.message || 'The section was updated.', timer: 1200, showConfirmButton: false });
                            // Update row in place
                            const id = payload.id;
                            const row = document.querySelector(`#sectionsTableBody tr.section-row[data-section-id="${id}"]`);
                            if (row) {
                                const cells = row.querySelectorAll('td');
                                if (cells[0]) {
                                    cells[0].innerHTML = `<strong>${escapeHtml(payload.name)}</strong>${payload.code ? `<br><small class="text-muted">${escapeHtml(payload.code)}</small>` : ''}`;
                                }
                                if (cells[1]) cells[1].textContent = payload.department;
                                if (cells[2]) cells[2].textContent = payload.code || `${payload.name} - ${payload.department}`;
                            }
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
                        } catch (err) {
                            validationDiv.style.display = 'block';
                            validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + (err.message || 'Failed to update section');
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
                        }
                    });
                }

                // Create Subject modal: load faculty
                const subjModalEl = document.getElementById('addSubjectModal');
                if (subjModalEl) subjModalEl.addEventListener('show.bs.modal', async function() {
                    const select = document.getElementById('subject_faculty');
                    if (!select) return;
                    select.innerHTML = '<option value="">Loading faculty...</option>';
                    try {
                        const res = await fetch('/NewFolder/admin/backend/api/users.php?role=faculty', { credentials: 'include' });
                        const data = await res.json();
                        const list = data.data || [];
                        if (list.length === 0) {
                            select.innerHTML = '<option value="">No active faculty</option>';
                        } else {
                            // Filter to only faculty with no subject assignments
                            const checks = await Promise.all(list.map(async (u) => {
                                try {
                                    const r = await fetch(`/NewFolder/admin/backend/api/get_subject_assignments.php?user_id=${encodeURIComponent(u.id)}&user_role=faculty`, { credentials: 'include' });
                                    const j = await r.json();
                                    const hasSubject = Array.isArray(j.data) && j.data.length > 0;
                                    return { u, hasSubject };
                                } catch { return { u, hasSubject: true }; }
                            }));
                            const available = checks.filter(x => !x.hasSubject).map(x => x.u);
                            if (available.length === 0) {
                                select.innerHTML = '<option value="">All active faculty already have subjects</option>';
                            } else {
                                select.innerHTML = '<option value="">Select Faculty</option>' + available.map(u => {
                                    const name = [u.last_name, u.first_name].filter(Boolean).join(', ');
                                    return `<option value="${u.id}">${name} (@${u.username || 'user'})</option>`;
                                }).join('');
                            }
                        }
                    } catch (e) {
                        select.innerHTML = '<option value="">Failed to load faculty</option>';
                    }
                });

                // Create Subject submit
                const subjForm = document.getElementById('createSubjectForm');
                if (subjForm && !subjForm._bound) {
                    subjForm._bound = true;
                    subjForm.addEventListener('submit', async function(ev) {
                        ev.preventDefault();
                        const nameEl = document.getElementById('subject_name');
                        const codeEl = document.getElementById('subject_code');
                        const facEl = document.getElementById('subject_faculty');
                        const validationDiv = document.getElementById('createSubjectValidation');
                        const submitBtn = document.getElementById('createSubjectSubmit');
                        validationDiv.style.display = 'none'; validationDiv.innerHTML = '';
                        submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';
                        try {
                            const name = nameEl.value.trim();
                            let code = codeEl.value.trim();
                            const facultyId = parseInt(facEl.value, 10);
                            if (!name || !facultyId) throw new Error('Subject name and faculty are required');
                            if (!code) {
                                code = name.toUpperCase().replace(/[^A-Z0-9]+/g, '-').replace(/^-|-$|--+/g, '').slice(0,20);
                            }
                            const payload = { course_name: name, course_code: code, description: '', faculty_id: facultyId };
                            const res = await fetch('/NewFolder/admin/backend/api/create_subject.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                credentials: 'include',
                                body: JSON.stringify(payload)
                            });
                            const text = await res.text();
                            let data; try { data = JSON.parse(text); } catch { data = { success: false, error: 'Invalid server response' }; }
                            if (!res.ok || !data.success) throw new Error(data.error || ('Network error: ' + res.status));
                            const modal = bootstrap.Modal.getInstance(document.getElementById('addSubjectModal'));
                            if (modal) modal.hide();
                            Swal.fire({ icon: 'success', title: 'Subject Created', text: data.message || 'The subject was created and assigned.', timer: 1500, showConfirmButton: false });
                            // Optional: we could append to a faculty courses list UI if present
                        } catch (err) {
                            validationDiv.style.display = 'block'; validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + (err.message || 'Failed to create subject');
                        } finally {
                            submitBtn.disabled = false; submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Create';
                        }
                    });
                }
            });
        });

        function appendSectionToTable(section) {
            const tbody = document.getElementById('sectionsTableBody');
            if (!tbody) return;
            const id = section.id;
            const name = section.name || '';
            const code = section.code || '';
            const department = section.department || '';
            const status = (section.status || 'active');
            const createdAt = section.created_at || '';
            const facultyCount = Number(section.faculty_count ?? 0);
            const studentCount = Number(section.student_count ?? 0);
            const displayCode = (code && code.trim().length > 0) ? code : `${name} - ${department}`;
            const summaryRow = `
                <tr class="section-row" data-section-id="${id}">
                    <td>
                        <strong>${escapeHtml(name)}</strong>
                        ${displayCode ? `<br><small class="text-muted">${escapeHtml(displayCode)}</small>` : ''}
                    </td>
                    <td>${escapeHtml(department)}</td>
                    <td>${escapeHtml(displayCode)}</td>
                    <td><span class="badge bg-purple">${facultyCount} Faculty</span></td>
                    <td><span class="badge bg-success">${studentCount} Students</span></td>
                    <td><span class="badge bg-${status === 'active' ? 'success' : 'secondary'}">${capitalize(status)}</span></td>
                    <td>${escapeHtml(createdAt || '—')}</td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" onclick="editSection(${id})"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                <li><a class="dropdown-item" href="#" onclick="viewSectionDetails(${id})"><i class="fas fa-eye me-2"></i>View Details</a></li>
                                ${status === 'active' ? `<li><a class="dropdown-item text-warning" href="#" onclick="deactivateSection(${id})"><i class="fas fa-pause me-2"></i>Deactivate</a></li>` : `<li><a class="dropdown-item text-success" href="#" onclick="activateSection(${id})"><i class="fas fa-play me-2"></i>Activate</a></li>`}
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="deleteSection(${id})"><i class="fas fa-trash me-2"></i>Delete</a></li>
                            </ul>
                        </div>
                    </td>
                </tr>`;
            const detailRow = `
                <tr id="section-details-${id}" class="d-none">
                    <td colspan="8">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="section-detail-block section-detail-block--faculty">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Faculty</h6>
                                        <span class="badge bg-purple">${facultyCount} Total</span>
                                    </div>
                                    <ul class="list-group"><li class="list-group-item">No faculty assigned</li></ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="section-detail-block section-detail-block--student">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Students</h6>
                                        <span class="badge bg-success">${studentCount} Total</span>
                                    </div>
                                    <ul class="list-group"><li class="list-group-item">No students in this section</li></ul>
                                    <small class="text-muted">Showing up to 20 students</small>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>`;
            tbody.insertAdjacentHTML('afterbegin', summaryRow + detailRow);
            const totalEl = document.querySelector('#sections-tab h5 small');
            if (totalEl) {
                const m = totalEl.textContent.match(/\((\d+) total\)/);
                if (m) {
                    const n = parseInt(m[1], 10) + 1;
                    totalEl.textContent = `(${n} total)`;
                }
            }
            const badge = document.querySelector('.main-nav-tab[data-tab="sections"] .badge');
            if (badge) {
                const c = parseInt(badge.textContent || '0', 10) + 1;
                badge.textContent = c.toString();
            }
        }

        function escapeHtml(str) {
            return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
        }
        function capitalize(s) { s = String(s||''); return s.charAt(0).toUpperCase() + s.slice(1); }
        // Initialize checkboxes for Pending Registration tab
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('selectAllPending');
            const checkboxes = document.querySelectorAll('.pending-checkbox');
            const bulkApproveBtn = document.getElementById('bulkApproveBtn');
            const heroBulkApproveBtn = document.getElementById('heroBulkApproveBtn');
            const heroBulkRejectBtn = document.getElementById('heroBulkRejectBtn');
            
            function updateBulkButtons() {
                const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
                if (bulkApproveBtn) bulkApproveBtn.disabled = !anyChecked;
                if (heroBulkApproveBtn) heroBulkApproveBtn.disabled = !anyChecked;
                if (heroBulkRejectBtn) heroBulkRejectBtn.disabled = !anyChecked;
            }
            
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    checkboxes.forEach(cb => cb.checked = this.checked);
                    updateBulkButtons();
                });
            }
            
            checkboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    if (!this.checked && selectAll) selectAll.checked = false;
                    else if (selectAll && Array.from(checkboxes).every(c => c.checked)) selectAll.checked = true;
                    updateBulkButtons();
                });
            });
            
            // Pending search handler
            const pendingSearch = document.getElementById('pendingSearch');
            if (pendingSearch) {
                const params = new URLSearchParams(window.location.search);
                if (params.has('pending_search')) pendingSearch.value = params.get('pending_search');

                let timeout;
                pendingSearch.addEventListener('input', function() {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        const url = new URL(window.location);
                        if (this.value.trim()) url.searchParams.set('pending_search', this.value.trim());
                        else url.searchParams.delete('pending_search');
                        url.searchParams.set('tab', 'pending');
                        url.searchParams.set('pending_page', '1');
                        window.location.href = url.toString();
                    }, 800);
                });
                
                pendingSearch.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(timeout);
                        const url = new URL(window.location);
                        if (this.value.trim()) url.searchParams.set('pending_search', this.value.trim());
                        else url.searchParams.delete('pending_search');
                        url.searchParams.set('tab', 'pending');
                        url.searchParams.set('pending_page', '1');
                        window.location.href = url.toString();
                    }
                });
            }

            // Pre-approved filters
            const preapprovedStatusFilter = document.getElementById('preapprovedStatusFilter');
            const preapprovedSearch = document.getElementById('preapprovedSearch');

            if (preapprovedStatusFilter) {
                preapprovedStatusFilter.addEventListener('change', function() {
                    const url = new URL(window.location);
                    url.searchParams.set('tab', 'preapproved');
                    url.searchParams.set('preapproved_page', '1');
                    url.searchParams.set('preapproved_status', this.value);
                    window.location.href = url.toString();
                });
            }

            if (preapprovedSearch) {
                let timeout;
                preapprovedSearch.addEventListener('input', function() {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        // Implement search logic if needed
                    }, 800);
                });
            }
        });
        document.addEventListener('DOMContentLoaded', function() {
            const studentIdField = document.getElementById('studentIdField');
            const idNumberInput = document.getElementById('preapproved_id_number');
            const userTypeSelect = document.getElementById('preapproved_user_type');
            const idNumberLabel = document.getElementById('idNumberLabel');
            const idNumberHelp = document.getElementById('idNumberHelp');
            if (studentIdField && idNumberInput) {
                studentIdField.style.display = 'block';
                idNumberInput.required = true;

                function applyValidation() {
                    const isStudent = (userTypeSelect && userTypeSelect.value === 'student');
                    if (isStudent) {
                        idNumberLabel.innerHTML = 'Student ID Number <span class="text-danger">*</span>';
                        idNumberHelp.textContent = 'Enter student ID in format: XX-XXXXX (e.g., 22-08364)';
                        idNumberInput.setAttribute('pattern', '^\\d{2}-\\d{5}$');
                        idNumberInput.setAttribute('placeholder', '22-08364');
                    } else {
                        idNumberLabel.innerHTML = 'ID Number <span class="text-danger">*</span>';
                        idNumberHelp.textContent = 'Enter an ID number';
                        idNumberInput.removeAttribute('pattern');
                        idNumberInput.removeAttribute('placeholder');
                        idNumberInput.classList.remove('is-invalid','is-valid');
                    }
                }

                applyValidation();
                if (userTypeSelect) userTypeSelect.addEventListener('change', applyValidation);

                idNumberInput.addEventListener('input', function() {
                    const isStudent = (userTypeSelect && userTypeSelect.value === 'student');
                    if (isStudent) {
                        const value = this.value;
                        const pattern = /^\d{2}-\d{5}$/;
                        if (value && !pattern.test(value)) {
                            this.classList.add('is-invalid');
                            this.classList.remove('is-valid');
                        } else if (value && pattern.test(value)) {
                            this.classList.add('is-valid');
                            this.classList.remove('is-invalid');
                        } else {
                            this.classList.remove('is-valid', 'is-invalid');
                        }
                    } else {
                        this.classList.remove('is-invalid','is-valid');
                    }
                });
            }
        });
        
        // Add Pre-approved ID form submission
        (function() {
            var _addFormEl = document.getElementById('addPreApprovedForm');
            if (!_addFormEl) return;
            _addFormEl.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const submitBtn = document.getElementById('addPreApprovedSubmitBtn');
            const validationDiv = document.getElementById('addPreApprovedValidation');
            const idNumberInput = document.getElementById('preapproved_id_number');
            const userTypeSelect = document.getElementById('preapproved_user_type');
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Adding...';
            
            // Hide previous validation messages
            validationDiv.style.display = 'none';
            validationDiv.innerHTML = '';
            
            if (idNumberInput) {
                const isStudent = (userTypeSelect && userTypeSelect.value === 'student');
                if (isStudent) {
                    const studentIdPattern = /^\d{2}-\d{5}$/;
                    if (!studentIdPattern.test(idNumberInput.value)) {
                        validationDiv.style.display = 'block';
                        validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Enter ID in 00-00000 format (e.g., 22-08364)';
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Add ID';
                        idNumberInput.focus();
                        return;
                    }
                } else {
                    if (!idNumberInput.value.trim()) {
                        validationDiv.style.display = 'block';
                        validationDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>ID Number is required';
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Add ID';
                        idNumberInput.focus();
                        return;
                    }
                }
            }
            
            // Create FormData object
            const formData = new FormData(form);
            
            // Submit form
            fetch('/NewFolder/admin/backend/pre_approved_backend.php', {
                method: 'POST',
                body: formData,
                credentials: 'include'
            })
            .then(response => {
                if (response.status === 401) {
                    throw new Error('Authentication required. Please log in as admin.');
                } else if (!response.ok) {
                    throw new Error('Network error. Status: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addPreApprovedModal'));
                    modal.hide();
                    
                    // Show success message
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'Pre-approved ID added successfully!',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    
                    // Reload page to show new ID
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    // Show validation error
                    validationDiv.style.display = 'block';
                    validationDiv.innerHTML = data.message || 'An error occurred';
                    
                    // Re-enable button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Add ID';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                validationDiv.style.display = 'block';
                validationDiv.innerHTML = error.message || 'An error occurred while adding the pre-approved ID.';
                
                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-plus me-1"></i>Add ID';
            });
            });
        })();
    </script>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Edit User</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editUserForm">
              <input type="hidden" id="editUserId">
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label">First Name</label>
                  <input type="text" class="form-control" id="editFirstName" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Middle Name</label>
                  <input type="text" class="form-control" id="editMiddleName">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Last Name</label>
                  <input type="text" class="form-control" id="editLastName" required>
                </div>
              </div>
              <div class="mt-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" id="editEmail" required>
              </div>
              <div class="row g-2 mt-3">
                <div class="col-md-6">
                  <label class="form-label">Role</label>
                  <select class="form-select" id="editRole">
                    <option value="student">Student</option>
                    <option value="faculty">Faculty</option>
                    <option value="admin">Admin</option>
                    <option value="super_admin">Super Admin</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select class="form-select" id="editStatus">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="pending">Pending</option>
                    <option value="rejected">Rejected</option>
                  </select>
                </div>
              </div>
              <div class="mt-4 p-3 border rounded">
                <div class="form-check form-switch mb-2">
                  <input class="form-check-input" type="checkbox" id="togglePasswordFields">
                  <label class="form-check-label" for="togglePasswordFields">Set New Password</label>
                </div>
                <div id="passwordFields" style="display:none;">
                  <div class="row g-2">
                    <div class="col-md-6">
                      <label class="form-label">New Password</label>
                      <input type="password" class="form-control" id="editPassword" minlength="8" autocomplete="new-password">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Confirm Password</label>
                      <input type="password" class="form-control" id="editPasswordConfirm" minlength="8" autocomplete="new-password">
                    </div>
                  </div>
                  <div class="form-text">Minimum 8 characters.</div>
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveUserBtn">Save Changes</button>
          </div>
        </div>
      </div>
    </div>

    <script>
      window.openEditUserModal = function(userId) {
        try {
          const row = document.querySelector('tr[data-user-id=\"' + userId + '\"]');
          if (!row) { Swal.fire('Error','User row not found','error'); return; }
          document.getElementById('editUserId').value = userId;
          document.getElementById('editFirstName').value = row.getAttribute('data-first-name') || '';
          document.getElementById('editMiddleName').value = row.getAttribute('data-middle-name') || '';
          document.getElementById('editLastName').value = row.getAttribute('data-last-name') || '';
          document.getElementById('editEmail').value = row.getAttribute('data-email') || '';
          document.getElementById('editRole').value = row.getAttribute('data-role') || 'student';
          document.getElementById('editStatus').value = row.getAttribute('data-status') || 'active';
          document.getElementById('togglePasswordFields').checked = false;
          document.getElementById('passwordFields').style.display = 'none';
          document.getElementById('editPassword').value = '';
          document.getElementById('editPasswordConfirm').value = '';
          new bootstrap.Modal(document.getElementById('editUserModal')).show();
        } catch (e) {
          console.error(e);
        }
      }
      document.getElementById('togglePasswordFields')?.addEventListener('change', function(){
        document.getElementById('passwordFields').style.display = this.checked ? 'block' : 'none';
      });
      document.getElementById('saveUserBtn')?.addEventListener('click', async function(){
        const id = document.getElementById('editUserId').value;
        const body = {
          user_id: Number(id),
          first_name: document.getElementById('editFirstName').value.trim(),
          middle_name: document.getElementById('editMiddleName').value.trim(),
          last_name: document.getElementById('editLastName').value.trim(),
          email: document.getElementById('editEmail').value.trim(),
          role: document.getElementById('editRole').value,
          status: document.getElementById('editStatus').value
        };
        if (document.getElementById('togglePasswordFields').checked) {
          body.password = document.getElementById('editPassword').value;
          body.confirm_password = document.getElementById('editPasswordConfirm').value;
        }
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class=\"fas fa-spinner fa-spin\"></i> Saving';
        try {
          const res = await fetch('/NewFolder/admin/backend/api/update_user.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''
            },
            body: JSON.stringify(body)
          });
          const data = await res.json().catch(()=>({success:false,error:'Invalid response'}));
          if (!res.ok || !data.success) { throw new Error(data.error || ('HTTP '+res.status)); }
          const row = document.querySelector('tr[data-user-id=\"' + id + '\"]');
          if (row) {
            row.setAttribute('data-first-name', body.first_name);
            row.setAttribute('data-middle-name', body.middle_name);
            row.setAttribute('data-last-name', body.last_name);
            row.setAttribute('data-email', body.email);
            row.setAttribute('data-role', body.role);
            row.setAttribute('data-status', body.status);
            const nameCell = row.children[3];
            const emailCell = row.children[4];
            const statusCell = row.children[5];
            const roleCell = row.children[6];
            if (nameCell) {
              const ln = body.last_name, fn = body.first_name, mn = body.middle_name;
              nameCell.innerHTML = (ln && fn) ? (ln + ', ' + fn + (mn ? ' ' + mn : '')) : (ln || (fn + (mn ? ' ' + mn : '')));
            }
            if (emailCell) emailCell.textContent = body.email;
            if (roleCell) roleCell.textContent = body.role.charAt(0).toUpperCase() + body.role.slice(1);
            if (statusCell) {
              statusCell.innerHTML = '<span class=\"badge bg-' + (body.status==='active'?'success':(body.status==='pending'?'warning':'secondary')) + '\">' + (body.status.charAt(0).toUpperCase()+body.status.slice(1)) + '</span>';
            }
          }
          bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
          Swal.fire({ icon:'success', title:'Saved', text:'User updated successfully', timer: 1200, showConfirmButton:false });
        } catch (e) {
          console.error(e);
          Swal.fire({ icon:'error', title:'Update failed', text: e.message || 'Unknown error' });
        } finally {
          btn.disabled = false;
          btn.textContent = 'Save Changes';
        }
      });
    </script>

    <script src="../js/admin-init.js"></script>
    <script src="../js/user_management.js?v=<?= time() ?>"></script>
</body>
</html>
