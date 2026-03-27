<?php
/**
 * Unified Helper Functions
 * Common utility functions used across all portals
 * 
 * @package Shared
 * @version 1.0.0
 * @date 2025-10-12
 */

class Helpers {
    
    /**
     * Convert datetime to Manila timezone ISO format
     * 
     * @param string $datetime
     * @return string
     */
    public static function toManilaIso($datetime) {
        if (!$datetime) return null;
        
        try {
            $dt = new DateTime($datetime, new DateTimeZone('Asia/Manila'));
            return $dt->format('Y-m-d\TH:i:sP');
        } catch (Exception $e) {
            error_log("Date conversion error: " . $e->getMessage());
            return $datetime;
        }
    }
    
    /**
     * Format datetime for display
     * 
     * @param string $datetime
     * @param string $format
     * @return string
     */
    public static function formatDateTime($datetime, $format = 'M d, Y h:i A') {
        if (!$datetime) return '';
        
        try {
            return date($format, strtotime($datetime));
        } catch (Exception $e) {
            return $datetime;
        }
    }
    
    /**
     * Format date for display
     * 
     * @param string $date
     * @param string $format
     * @return string
     */
    public static function formatDate($date, $format = 'M d, Y') {
        if (!$date) return '';
        
        try {
            return date($format, strtotime($date));
        } catch (Exception $e) {
            return $date;
        }
    }
    
    /**
     * Get time ago string
     * 
     * @param string $datetime
     * @return string
     */
    public static function timeAgo($datetime) {
        if (!$datetime) return '';
        
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) {
            return "just now";
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . " minute" . ($mins > 1 ? "s" : "") . " ago";
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . " day" . ($days > 1 ? "s" : "") . " ago";
        } elseif ($diff < 2592000) {
            $weeks = floor($diff / 604800);
            return $weeks . " week" . ($weeks > 1 ? "s" : "") . " ago";
        } else {
            return date('M d, Y', $time);
        }
    }
    
    /**
     * Generate random string
     * 
     * @param int $length
     * @param string $characters
     * @return string
     */
    public static function randomString($length = 10, $characters = null) {
        $characters = $characters ?? '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        $max = strlen($characters) - 1;
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $max)];
        }
        
        return $randomString;
    }
    
    /**
     * Generate secure token
     * 
     * @param int $length
     * @return string
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Truncate string
     * 
     * @param string $string
     * @param int $length
     * @param string $append
     * @return string
     */
    public static function truncate($string, $length = 100, $append = '...') {
        if (strlen($string) <= $length) {
            return $string;
        }
        
        return substr($string, 0, $length) . $append;
    }
    
    /**
     * Slugify string
     * 
     * @param string $string
     * @return string
     */
    public static function slugify($string) {
        $string = strtolower(trim($string));
        $string = preg_replace('/[^a-z0-9-]/', '-', $string);
        $string = preg_replace('/-+/', '-', $string);
        return trim($string, '-');
    }
    
    /**
     * Get user's IP address
     * 
     * @return string
     */
    public static function getIpAddress() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
    }
    
    /**
     * Get user agent
     * 
     * @return string
     */
    public static function getUserAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
    
    /**
     * Check if request is AJAX
     * 
     * @return bool
     */
    public static function isAjax() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Check if request is POST
     * 
     * @return bool
     */
    public static function isPost() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
    
    /**
     * Check if request is GET
     * 
     * @return bool
     */
    public static function isGet() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }
    
    /**
     * Redirect to URL
     * 
     * @param string $url
     * @param int $code
     */
    public static function redirect($url, $code = 302) {
        header("Location: {$url}", true, $code);
        exit;
    }
    
    /**
     * Get base URL
     * 
     * @return string
     */
    public static function baseUrl() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // Force localhost without port by stripping any ":port" if present
        $hostname = explode(':', $host)[0] ?: 'localhost';
        return "{$protocol}://{$hostname}/NewFolder";
    }
    
    /**
     * Get current URL
     * 
     * @return string
     */
    public static function currentUrl() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // Strip any port for consistency
        $hostname = explode(':', $host)[0] ?: 'localhost';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return "{$protocol}://{$hostname}{$uri}";
    }
    
    /**
     * Calculate percentage
     * 
     * @param float $value
     * @param float $total
     * @param int $decimals
     * @return float
     */
    public static function percentage($value, $total, $decimals = 2) {
        if ($total == 0) return 0;
        return round(($value / $total) * 100, $decimals);
    }
    
    /**
     * Format file size
     * 
     * @param int $bytes
     * @param int $decimals
     * @return string
     */
    public static function formatFileSize($bytes, $decimals = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $decimals) . ' ' . $units[$pow];
    }
    
    /**
     * Array get with default value
     * 
     * @param array $array
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function arrayGet($array, $key, $default = null) {
        return $array[$key] ?? $default;
    }
    
    /**
     * Convert array to CSV string
     * 
     * @param array $data
     * @return string
     */
    public static function arrayToCsv($data) {
        if (empty($data)) return '';
        
        $output = fopen('php://temp', 'r+');
        
        // Add header
        fputcsv($output, array_keys($data[0]));
        
        // Add rows
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }
}
