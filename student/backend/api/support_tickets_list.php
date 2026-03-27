<?php
// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

header('Expires: 0');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';

function json_response($code, $data) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

try {
    // Auth: require logged-in student
    if (!isset($_SESSION['user_id'])) {
        json_response(401, [ 'success' => false, 'message' => 'Unauthorized: login required.' ]);
    }
    if (isset($_SESSION['role']) && $_SESSION['role'] !== 'student') {
        json_response(403, [ 'success' => false, 'message' => 'Forbidden: student role required.' ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_response(405, [ 'success' => false, 'message' => 'Method Not Allowed' ]);
    }

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    if ($limit <= 0 || $limit > 100) $limit = 10;

    $userId = $_SESSION['user_id'];
    $tickets = [];

    // Try Database First
    try {
        $db = new Database();
        $pdo = $db->getConnection();
        
        // Check if table exists
        $tableExists = $pdo->query("SHOW TABLES LIKE 'support_tickets'")->rowCount() > 0;
        
        if ($tableExists) {
            $stmt = $pdo->prepare("SELECT ticket_id, created_at as time, category, subject, attachment, status FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
            $stmt->bindValue(1, $userId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        // Fallback to log file if DB fails
        error_log("Support Ticket List DB Error: " . $e->getMessage());
    }

    // If DB empty or failed, try log file (Legacy support)
    if (empty($tickets)) {
        $logFile = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/logs/support_tickets.log';
        if (is_file($logFile)) {
            $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $logTickets = [];
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $entry = json_decode($line, true);
                    if (!is_array($entry)) continue;
                    if (!isset($entry['user_id']) || $entry['user_id'] != $userId) continue;
                    $logTickets[] = $entry;
                }
            }
            
            // Sort by time desc
            usort($logTickets, function($a, $b){
                $ta = isset($a['time']) ? strtotime($a['time']) : 0;
                $tb = isset($b['time']) ? strtotime($b['time']) : 0;
                return $tb <=> $ta;
            });
            
            // Slice
            $tickets = array_slice($logTickets, 0, $limit);
        }
    }

    // Map result
    $result = array_map(function($t){
        return [
            'ticket_id' => $t['ticket_id'] ?? null,
            'time' => $t['time'] ?? null,
            'category' => $t['category'] ?? null,
            'subject' => $t['subject'] ?? null,
            'attachment' => $t['attachment'] ?? null,
            'status' => $t['status'] ?? 'open' // Default for log entries
        ];
    }, $tickets);

    json_response(200, [ 'success' => true, 'tickets' => $result ]);
} catch (Throwable $e) {
    json_response(500, [ 'success' => false, 'message' => 'Internal server error.' ]);
}

