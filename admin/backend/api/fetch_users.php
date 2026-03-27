<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'users' => [],
    'total' => 0,
    'message' => ''
];

try {
    // Ensure the user is logged in and has appropriate permissions (e.g., super_admin)
    if (!isset($_SESSION['admin_user_id']) || $_SESSION['role'] !== 'super_admin') {
        throw new Exception('Unauthorized access.');
    }

    // --- Parameters for filtering, sorting, pagination ---
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10; // Default items per page
    $offset = ($page - 1) * $limit;
    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
    $roleFilter = isset($_GET['role']) ? trim($_GET['role']) : ''; // e.g., 'student', 'faculty'

    // --- Build the SQL query ---
    $sqlBase = "FROM admin_users WHERE 1=1"; // Start with a condition that's always true
    $params = [];

    // Add search term filter (search across relevant fields)
    if (!empty($searchTerm)) {
        $sqlBase .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
        $likeTerm = "%" . $searchTerm . "%";
        $params[] = $likeTerm;
        $params[] = $likeTerm;
        $params[] = $likeTerm;
    }

    // Add role filter
    if (!empty($roleFilter) && $roleFilter !== 'all') { // Assuming 'all' means no filter
        $sqlBase .= " AND role = ?";
        $params[] = $roleFilter;
    }

    // --- Get total count for pagination ---
    $countStmt = $pdo->prepare("SELECT COUNT(*) " . $sqlBase);
    $countStmt->execute($params);
    $totalUsers = $countStmt->fetchColumn();

    // --- Get the actual user data with pagination ---
    // Add sorting if needed, e.g., ORDER BY created_at DESC
    $sql = "SELECT id, username, full_name, email, role, student_number, department, status, last_login, created_at " . $sqlBase . " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- Prepare successful response ---
    $response['success'] = true;
    $response['users'] = $users;
    $response['total'] = (int)$totalUsers;
    $response['page'] = $page;
    $response['limit'] = $limit;

} catch (PDOException $e) {
    // Database-specific error
    http_response_code(500); // Internal Server Error
    $response['message'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    // General errors (like unauthorized)
    // Use 401 or 403 for authorization issues if desired
    if ($e->getMessage() === 'Unauthorized access.') {
        http_response_code(403); // Forbidden
    } else {
        http_response_code(400); // Bad Request or other appropriate code
    }
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
