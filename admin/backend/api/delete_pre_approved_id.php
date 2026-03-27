<?php
/**
 * Delete a row from pre_approved_ids (admin only)
 */
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);                // no HTML errors to the browser
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../../logs/php_errors.log');

/* ---------- shared admin session ---------- */
session_name('admin_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/NewFolder',              //  same path used in login
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

/* ---------- helper ---------- */
function json($ok, $msg='', $code=200) {
    http_response_code($code);
    echo json_encode($ok ? ['success'=>true,'message'=>$msg]
                         : ['success'=>false,'error'=>$msg]);
    exit;
}

/* ---------- auth & method ---------- */
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin','super_admin'], true)
) {
    json(false,'Unauthorized',401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json(false,'Method not allowed',405);
}

require_csrf();

/* ---------- validate param ---------- */
$id = $_GET['id'] ?? '';
if (!ctype_digit($id)) {
    json(false,'Valid numeric id required',400);
}

/* ---------- DB ---------- */
require_once __DIR__ . '/../../../config/database.php';
$pdo = (new Database())->getConnection();

try {
    /* 1. fetch row for audit */
    $stm = $pdo->prepare(
        "SELECT id_number, type FROM pre_approved_ids WHERE id = :id LIMIT 1"
    );
    $stm->execute([':id'=>$id]);
    $row = $stm->fetch(PDO::FETCH_ASSOC);
    if (!$row) json(false,'Pre-approved ID not found',404);

    /* 2. delete */
    $pdo->prepare("DELETE FROM pre_approved_ids WHERE id = :id")
        ->execute([':id'=>$id]);

    /* 3. audit log (all named placeholders — no mix-up) */
    $details = sprintf('Deleted pre-approved ID %s (%s)',
                       $row['id_number'], $row['type']);
    $pdo->prepare(
        "INSERT INTO audit_logs (user_id, action, details)
         VALUES (:uid, 'delete_pre_approved_id', :det)"
    )->execute([
        ':uid' => $_SESSION['user_id'],
        ':det' => $details
    ]);

    json(true,'Pre-approved ID deleted');
}
catch (PDOException $e) {
    error_log('Delete pre-approved ID error: '.$e->getMessage());
    json(false,'Database error',500);
}
