<?php
/**
 * JWT Helper for Token Authentication
 * Handles token generation and validation
 */

require_once __DIR__ . '/../../../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper {
    // IMPORTANT: Change this secret key to something unique and secure
    private static $secret_key = "cnahs_testbank_secret_key_2025_change_this_in_production";
    private static $issuer = "cnahs-testbank";
    private static $audience = "cnahs-mobile-app";
    private static $token_lifetime = 3600; // 1 hour in seconds
    
    /**
     * Generate JWT access token
     * 
     * @param string $userId User ID
     * @param string $role User role (student, admin, etc.)
     * @param string $email User email
     * @return string JWT token
     */
    public static function generateToken($userId, $role, $email) {
        $issuedAt = time();
        $expirationTime = $issuedAt + self::$token_lifetime;
        
        $payload = [
            'iss' => self::$issuer,
            'aud' => self::$audience,
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'data' => [
                'userId' => $userId,
                'role' => $role,
                'email' => $email
            ]
        ];
        
        return JWT::encode($payload, self::$secret_key, 'HS256');
    }
    
    /**
     * Validate and decode JWT token
     * 
     * @param string $token JWT token
     * @return object|false Decoded token data or false if invalid
     */
    public static function validateToken($token) {
        try {
            $decoded = JWT::decode($token, new Key(self::$secret_key, 'HS256'));
            
            // Check if token is expired
            if ($decoded->exp < time()) {
                return false;
            }
            
            return $decoded->data;
        } catch (Exception $e) {
            error_log('[JWT] Validation error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get Bearer token from request header
     * 
     * @return string|null Token or null if not found
     */
    public static function getBearerToken() {
        $headers = null;
        
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
        }
        
        if ($headers && isset($headers['Authorization'])) {
            $matches = [];
            if (preg_match('/Bearer\s+(.*)$/i', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }
        
        // Fallback: check $_SERVER
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $matches = [];
            if (preg_match('/Bearer\s+(.*)$/i', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }
    
    /**
     * Generate refresh token (longer lifetime)
     * 
     * @param string $userId User ID
     * @return string Refresh token
     */
    public static function generateRefreshToken($userId) {
        $issuedAt = time();
        $expirationTime = $issuedAt + (86400 * 30); // 30 days
        
        $payload = [
            'iss' => self::$issuer,
            'aud' => self::$audience,
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'type' => 'refresh',
            'userId' => $userId
        ];
        
        return JWT::encode($payload, self::$secret_key, 'HS256');
    }
}
?>
