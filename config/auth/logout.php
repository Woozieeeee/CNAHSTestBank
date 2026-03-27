<?php
session_start();

// Clear admin session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_role']);
unset($_SESSION['admin_name']);

// Redirect to login page
header('Location: /NewFolder/errors/404.php');
exit;
?>