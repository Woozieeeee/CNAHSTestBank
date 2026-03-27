<?php
class Audit {
    public static function record($event, $data = []) {
        try {
            $payload = [
                'event' => $event,
                'data' => $data,
                'at' => date('Y-m-d H:i:s'),
            ];
            $logDir = __DIR__ . '/../../logs';
            if (!is_dir($logDir)) { @mkdir($logDir, 0777, true); }
            $file = $logDir . '/question_bank_audit.log';
            file_put_contents($file, json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
        } catch (Exception $e) {
            error_log('Audit write failed: ' . $e->getMessage());
        }
    }
}
?>

