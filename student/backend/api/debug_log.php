<?php
// student/backend/api/debug_log.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data) {
    $logFile = __DIR__ . '/../../../logs/frontend_debug.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $message = $data['message'] ?? 'No message';
    $context = isset($data['context']) ? json_encode($data['context']) : '';
    
    $entry = "[$timestamp] $message $context\n";
    file_put_contents($logFile, $entry, FILE_APPEND);
}

echo json_encode(['success' => true]);
