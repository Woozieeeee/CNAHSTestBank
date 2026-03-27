<?php
// Redirect or include the auth/login.php script for user login
$id_number = $_POST['id_number'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($id_number) || empty($password)) {
    require __DIR__ . '/auth/login.php';
}
