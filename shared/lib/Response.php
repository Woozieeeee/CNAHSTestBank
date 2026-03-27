<?php
/**
 * Unified API Response Formatter
 * Standardizes all API responses across the system
 * 
 * @package Shared
 * @version 1.0.0
 * @date 2025-10-12
 */

class Response {
    
    /**
     * Send success response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $code HTTP status code
     * @param array $meta Additional metadata
     */
    public static function success($data = null, $message = 'Success', $code = 200, $meta = []) {
        http_response_code($code);
        header('Content-Type: application/json');
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => array_merge([
                'timestamp' => date('Y-m-d\TH:i:sP'),
                'timezone' => 'Asia/Manila'
            ], $meta)
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    
    /**
     * Send error response
     * 
     * @param string $message Error message
     * @param int $code HTTP status code
     * @param array $errors Detailed errors
     * @param mixed $data Additional data
     */
    public static function error($message = 'An error occurred', $code = 400, $errors = [], $data = null) {
        http_response_code($code);
        header('Content-Type: application/json');
        
        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'data' => $data,
            'meta' => [
                'timestamp' => date('Y-m-d\TH:i:sP'),
                'timezone' => 'Asia/Manila'
            ]
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    
    /**
     * Send unauthorized response
     * 
     * @param string $message
     */
    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, 401);
    }
    
    /**
     * Send forbidden response
     * 
     * @param string $message
     */
    public static function forbidden($message = 'Access forbidden') {
        self::error($message, 403);
    }
    
    /**
     * Send not found response
     * 
     * @param string $message
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, 404);
    }
    
    /**
     * Send validation error response
     * 
     * @param array $errors Validation errors
     * @param string $message
     */
    public static function validationError($errors, $message = 'Validation failed') {
        self::error($message, 422, $errors);
    }
    
    /**
     * Send server error response
     * 
     * @param string $message
     * @param Exception $exception
     */
    public static function serverError($message = 'Internal server error', $exception = null) {
        if ($exception) {
            error_log("Server Error: " . $exception->getMessage());
            error_log("Stack Trace: " . $exception->getTraceAsString());
        }
        
        // Don't expose internal errors in production
        $isDevelopment = (getenv('APP_ENV') === 'development');
        $errorDetails = $isDevelopment && $exception ? [
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine()
        ] : [];
        
        self::error($message, 500, $errorDetails);
    }
    
    /**
     * Send paginated response
     * 
     * @param array $data
     * @param int $total
     * @param int $page
     * @param int $perPage
     * @param string $message
     */
    public static function paginated($data, $total, $page, $perPage, $message = 'Success') {
        $totalPages = ceil($total / $perPage);
        
        self::success($data, $message, 200, [
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ]);
    }
    
    /**
     * Send JSON response (generic)
     * 
     * @param mixed $data
     * @param int $code
     */
    public static function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
