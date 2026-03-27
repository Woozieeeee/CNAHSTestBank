<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';

// If AuthMiddleware hasn't exited, the session is valid and active.
// AuthMiddleware handles 401 response for AJAX/JSON requests if session is expired/invalid.

header('Content-Type: application/json');
echo json_encode(['status' => 'active']);
?>
