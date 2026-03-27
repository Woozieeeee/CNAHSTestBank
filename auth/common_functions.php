<?php
// Common functions for authentication
require_once __DIR__ . '/../config/database.php';

/**
 * Get PDO connection
 */
function getPDO() {
    $db = new Database();
    return $db->getConnection();
}

/**
 * Send a JSON response and exit
 */
function getDatabaseConnection() {
    // Alias for getPDO()
    return getPDO();
}

function jsonResponse(array $data, int $code = 200) {
    // Remove any previous output (e.g., warnings) to ensure clean JSON
    if (ob_get_level() > 0) {
        // End and clean all active output buffers
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
