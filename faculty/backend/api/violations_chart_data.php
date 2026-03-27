<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once __DIR__ . '/../../../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get semester filter
    $semester = $_GET['semester'] ?? 'current';
    
    // Build WHERE clause
    $whereClause = "WHERE 1=1";
    $params = [];
    
    if ($semester === 'current') {
        $whereClause .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    } elseif ($semester === 'last') {
        $whereClause .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) AND created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    }
    
    // Get violation types distribution
    $query = "SELECT 
                violation_type,
                COUNT(*) as count
              FROM violations 
              $whereClause 
              GROUP BY violation_type 
              ORDER BY count DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data for Chart.js
    $labels = [];
    $data = [];
    $colors = [
        '#dc3545', // danger - red
        '#ffc107', // warning - yellow
        '#28a745', // success - green
        '#17a2b8', // info - cyan
        '#6c757d', // secondary - gray
        '#fd7e14', // orange
        '#6f42c1', // purple
        '#e83e8c'  // pink
    ];
    
    foreach ($results as $index => $result) {
        $labels[] = $result['violation_type'] ?? 'Unknown';
        $data[] = (int)$result['count'];
    }
    
    // If no data, provide sample data
    if (empty($data)) {
        $labels = ['Tab Switching', 'Copy/Paste', 'Multiple Persons', 'Unauthorized Materials', 'Other'];
        $data = [0, 0, 0, 0, 0];
    }
    
    $response = [
        'success' => true,
        'data' => [
            'labels' => $labels,
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => array_slice($colors, 0, count($data)),
                    'borderWidth' => 1,
                    'borderColor' => '#fff'
                ]
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching chart data',
        'error' => $e->getMessage()
    ]);
}
?>
