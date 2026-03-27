<?php
// Use custom session name for admin area
session_name('admin_session');
session_start();

function isAdminLoggedIn() {
    return !empty($_SESSION['authenticated']) 
        && isset($_SESSION['user_id'])
        && in_array($_SESSION['role'], ['admin','super_admin']);
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: /NewFolder/errors/404.php');
        exit;
    }
}

function getAdminInfo() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'name' => $_SESSION['user']['full_name'] ?? '',
        'role' => $_SESSION['role']
    ];
}

function isAdminRole($role) {
    if (!isAdminLoggedIn()) {
        return false;
    }
    
    return $_SESSION['role'] === $role;
}

function isSuperAdmin() {
    return isAdminRole('super_admin');
}
?>