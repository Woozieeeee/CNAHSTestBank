<?php
session_name('secure_session');
session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
// Super admin only
AuthMiddleware::requireRole([ROLE_SUPER_ADMIN]);

header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
$db = new \Database();
$pdo = $db->getConnection();

// Build filters
$params = [];
$where = [];
if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $where[] = "(username LIKE ? OR first_name LIKE ? OR middle_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $params = array_merge($params, [$search, $search, $search, $search, $search]);
}
if (!empty($_GET['role'])) {
    $where[] = "role = ?";
    $params[] = $_GET['role'];
}
if (!empty($_GET['status'])) {
    $where[] = "status = ?";
    $params[] = $_GET['status'];
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM users $whereSql");
$totalStmt->execute($params);
$total = (int) $totalStmt->fetchColumn();

// Pagination
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $perPage;

$sql = "SELECT id, username, first_name, middle_name, last_name, email, status, role,
               two_factor_enabled, is_locked, profile_picture, last_login, created_at
        FROM users $whereSql
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON response with meta
echo json_encode([
    'success' => true,
    'data' => $users,
    'meta' => [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage
    ]
]);
