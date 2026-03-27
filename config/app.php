<?php
// Application Configuration

// Determine the base URL automatically if possible, or fallback to a default
// For local XAMPP: '/NewFolder'
// For production root: '' or '/'
if (!defined('BASE_PATH')) define('BASE_PATH', '/NewFolder');

// Database Configuration (You can update these for production)
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'exam_system');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
