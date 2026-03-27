<?php
/**
 * Student Progress Summary API
 * Re-engineered to use ProgressService for unified data fetching
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

// Load dependencies
require_once __DIR__ . '/../../../shared/lib/Database.php';
require_once __DIR__ . '/../../../shared/lib/Response.php';
require_once __DIR__ . '/../../../shared/middleware/AuthMiddleware.php';
require_once __DIR__ . '/ProgressService.php'; // The new service

// Set headers
header('Content-Type: application/json');

// Authenticate
AuthMiddleware::require(['student']);

try {
    $db = Database::getInstance();
    $studentId = $_SESSION['user_id'];
    $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : null;
    $course = isset($_GET['course']) ? trim($_GET['course']) : null;

    // Instantiate Service
    $service = new ProgressService($db, $studentId, $sectionId, $course);
    
    // Execute
    $response = $service->getSummary();
    
    // Send Response
    echo json_encode($response);

} catch (Exception $e) {
    error_log("Progress Summary API Error: " . $e->getMessage());
    Response::serverError('An error occurred while processing your request', $e);
}
