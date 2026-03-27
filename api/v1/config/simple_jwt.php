<?php
/**
 * Simple JWT Implementation (No Composer Required)
 * Basic JWT token generation and validation
 */

class SimpleJWT {
    private static $secret_key = "cnahs_testbank_secret_key_2025_change_this_in_production";
    private static $algorithm = 'HS256';
    
    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
    
    /**
     * Generate JWT token
     */
    public static function encode($payload) {
        // Header
        $header = [
            'typ' => 'JWT',
            'alg' => self::$algorithm
        ];
        
        // Encode header
        $headerEncoded = self::base64UrlEncode(json_encode($header));
        
        // Encode payload
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        
        // Create signature
        $signature = hash_hmac(
            'sha256',
            $headerEncoded . '.' . $payloadEncoded,
            self::$secret_key,
            true
        );
        $signatureEncoded = self::base64UrlEncode($signature);
        
        // Create JWT
        return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
    }
    
    /**
     * Decode and validate JWT token
     */
    public static function decode($jwt) {
        // Split the JWT
        $parts = explode('.', $jwt);
        
        if (count($parts) !== 3) {
            return false;
        }
        
        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;
        
        // Verify signature
        $signature = hash_hmac(
            'sha256',
            $headerEncoded . '.' . $payloadEncoded,
            self::$secret_key,
            true
        );
        $signatureCheck = self::base64UrlEncode($signature);
        
        if ($signatureCheck !== $signatureEncoded) {
            return false;
        }
        
        // Decode payload
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);
        
        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }
        
        return $payload;
    }
    
    /**
     * Generate token with user data
     */
    public static function generateToken($userId, $role, $email) {
        $issuedAt = time();
        $expirationTime = $issuedAt + 3600; // 1 hour
        
        $payload = [
            'iss' => 'cnahs-testbank',
            'aud' => 'cnahs-mobile-app',
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'data' => [
                'userId' => $userId,
                'role' => $role,
                'email' => $email
            ]
        ];
        
        return self::encode($payload);
    }
    
    /**
     * Validate token and return user data
     */
    public static function validateToken($token) {
        $payload = self::decode($token);
        
        if (!$payload || !isset($payload['data'])) {
            return false;
        }
        
        return (object) $payload['data'];
    }
    
    /**
     * Get Bearer token from request header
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
     */
    public static function generateRefreshToken($userId) {
        $issuedAt = time();
        $expirationTime = $issuedAt + (86400 * 30); // 30 days
        
        $payload = [
            'iss' => 'cnahs-testbank',
            'aud' => 'cnahs-mobile-app',
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'type' => 'refresh',
            'userId' => $userId
        ];
        
        return self::encode($payload);
    }
}
?>
