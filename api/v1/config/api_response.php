<?php
/**
 * API Response Helper
 * Standardized JSON responses for API endpoints
 */

class APIResponse {
    /**
     * Send success response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $statusCode HTTP status code
     */
    public static function success($data = null, $message = "Success", $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ], JSON_PRETTY_PRINT);
        
        exit;
    }
    
    /**
     * Send error response
     * 
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @param mixed $errors Additional error details
     */
    public static function error($message = "Error", $statusCode = 400, $errors = null, $data = null) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => time()
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Send unauthorized response (401)
     * 
     * @param string $message Error message
     */
    public static function unauthorized($message = "Unauthorized access") {
        self::error($message, 401);
    }
    
    /**
     * Send forbidden response (403)
     * 
     * @param string $message Error message
     */
    public static function forbidden($message = "Access forbidden") {
        self::error($message, 403);
    }
    
    /**
     * Send not found response (404)
     * 
     * @param string $message Error message
     */
    public static function notFound($message = "Resource not found") {
        self::error($message, 404);
    }
    
    /**
     * Send validation error response (422)
     * 
     * @param array $errors Validation errors
     * @param string $message Error message
     */
    public static function validationError($errors, $message = "Validation failed") {
        self::error($message, 422, $errors);
    }
    
    /**
     * Send server error response (500)
     * 
     * @param string $message Error message
     */
    public static function serverError($message = "Internal server error") {
        self::error($message, 500);
    }
}
?>
