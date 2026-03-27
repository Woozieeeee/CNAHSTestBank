<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';

echo "Session ID: " . session_id() . "\n";
echo "Session Name: " . session_name() . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NULL') . "\n";
echo "Role: " . ($_SESSION['role'] ?? 'NULL') . "\n";
echo "Actual Role (Normalized): " . (isset($_SESSION['role']) ? strtolower(trim(str_replace(['_','-',' '], '', $_SESSION['role']))) : 'NULL') . "\n";

try {
    AuthMiddleware::requireRole(['admin']);
    echo "Access Granted (Admin)\n";
} catch (Exception $e) {
    echo "Access Denied: " . $e->getMessage() . "\n";
}
