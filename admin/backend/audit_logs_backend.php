<?php
// admin/backend/audit_logs_backend.php

require_once __DIR__ . '/../../config/database.php';
$database = new Database();
$pdo      = $database->getConnection();

/**
 * Fetch the latest audit logs, joined with user info.
 */
function fetchAuditLogs(PDO $pdo, int $limit = 500): array {
    $sql = "
      SELECT
        al.id,
        al.created_at,
        al.action,
        al.details,
        al.model,
        al.model_id,
        u.username,
        u.first_name,
        u.last_name
      FROM audit_logs al
      LEFT JOIN users u ON al.user_id = u.id
      ORDER BY al.created_at DESC
      LIMIT :lim
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Clear all audit logs.
 */
function clearAuditLogs(PDO $pdo): void {
    // truncating is faster than delete
    $pdo->exec("TRUNCATE TABLE audit_logs");
}

/**
 * Fetch paginated audit logs and total count.
 */
function fetchAuditLogsPaginated(PDO $pdo, int $page, int $perPage, string $search = ''): array {
    $offset = ($page - 1) * $perPage;
    // Build search filter
    $where = '';
    if ($search !== '') {
        $where = "WHERE al.action LIKE :search OR al.details LIKE :search OR u.username LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search";
    }
    // Total count
    $countSql = "SELECT COUNT(*) FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id $where";
    $countStmt = $pdo->prepare($countSql);
    if ($search !== '') {
        $like = "%{$search}%";
        $countStmt->bindValue(':search', $like, PDO::PARAM_STR);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    // Fetch data with pagination
    $dataSql = "SELECT al.id, al.created_at, al.action, al.details, al.model, al.model_id,
                        u.username, u.first_name, u.last_name
                FROM audit_logs al
                LEFT JOIN users u ON al.user_id = u.id
                $where
                ORDER BY al.created_at DESC
                LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($dataSql);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    if ($search !== '') {
        $stmt->bindValue(':search', $like, PDO::PARAM_STR);
    }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return ['data' => $rows, 'total' => $total];
}

// Handle “Clear Logs” action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_logs') {
    clearAuditLogs($pdo);
    header('Location: ../frontend/views/audit_logs.php');
    exit();
}

// JSON endpoint for pagination
if (isset($_GET['action']) && $_GET['action'] === 'list') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 10;
    $search = trim((string)($_GET['search'] ?? ''));
    $result = fetchAuditLogsPaginated($pdo, $page, $perPage, $search);
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
