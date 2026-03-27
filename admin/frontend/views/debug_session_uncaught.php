<?php
require_once __DIR__ . '/../../../auth/auth_middleware.php';

AuthMiddleware::requireRole(['admin']);
echo "Access Granted (Admin)\n";
