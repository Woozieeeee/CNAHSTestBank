<?php
// Start session and check authentication
session_start();
if (!isset($_SESSION['super_admin_logged_in']) || $_SESSION['super_admin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Include database connection
require_once __DIR__ . '/../../config/database.php';

// Function to validate IP addresses
function validateIPs($ips) {
    $validIPs = [];
    $ipList = array_filter(array_map('trim', explode("\n", $ips)));
    
    foreach ($ipList as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            $validIPs[] = $ip;
        }
    }
    
    return $validIPs;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        // Get the raw POST data
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON data');
        }
        
        // Validate CSRF token if needed
        // if (!isset($input['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
        //     throw new Exception('Invalid CSRF token');
        // }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update password policy
        $stmt = $pdo->prepare("UPDATE security_settings SET 
            min_password_length = :min_length,
            require_uppercase = :require_uppercase,
            require_lowercase = :require_lowercase,
            require_numbers = :require_numbers,
            require_special_chars = :require_special_chars,
            password_expiry_days = :expiry_days,
            password_history = :history,
            max_login_attempts = :max_attempts,
            lockout_minutes = :lockout_minutes,
            updated_at = NOW()
            WHERE id = 1");
            
        $stmt->execute([
            ':min_length' => (int)$input['password_policy']['min_length'],
            ':require_uppercase' => isset($input['password_policy']['require_uppercase']) ? 1 : 0,
            ':require_lowercase' => isset($input['password_policy']['require_lowercase']) ? 1 : 0,
            ':require_numbers' => isset($input['password_policy']['require_numbers']) ? 1 : 0,
            ':require_special_chars' => isset($input['password_policy']['require_special_chars']) ? 1 : 0,
            ':expiry_days' => (int)$input['password_policy']['expiry_days'],
            ':history' => (int)$input['password_policy']['history'],
            ':max_attempts' => (int)$input['password_policy']['max_attempts'],
            ':lockout_minutes' => (int)$input['password_policy']['lockout_minutes']
        ]);
        
        // Update two-factor authentication settings
        $stmt = $pdo->prepare("UPDATE two_factor_settings SET 
            enabled = :enabled,
            methods = :methods,
            required_for_admin = :required_for_admin,
            required_for_all = :required_for_all,
            updated_at = NOW()
            WHERE id = 1");
            
        $stmt->execute([
            ':enabled' => isset($input['two_factor']['enabled']) ? 1 : 0,
            ':methods' => json_encode($input['two_factor']['methods'] ?? []),
            ':required_for_admin' => isset($input['two_factor']['required_for_admin']) ? 1 : 0,
            ':required_for_all' => isset($input['two_factor']['required_for_all']) ? 1 : 0
        ]);
        
        // Update session settings
        $stmt = $pdo->prepare("UPDATE session_settings SET 
            timeout_minutes = :timeout,
            regenerate_id = :regenerate_id,
            http_only = :http_only,
            secure_cookie = :secure_cookie,
            same_site = :same_site,
            updated_at = NOW()
            WHERE id = 1");
            
        $stmt->execute([
            ':timeout' => (int)$input['session']['timeout'],
            ':regenerate_id' => isset($input['session']['regenerate_id']) ? 1 : 0,
            ':http_only' => isset($input['session']['http_only']) ? 1 : 0,
            ':secure_cookie' => isset($input['session']['secure_cookie']) ? 1 : 0,
            ':same_site' => $input['session']['same_site']
        ]);
        
        // Update login security settings
        $stmt = $pdo->prepare("UPDATE login_security SET 
            captcha_enabled = :captcha_enabled,
            ip_whitelist = :ip_whitelist,
            ip_blacklist = :ip_blacklist,
            updated_at = NOW()
            WHERE id = 1");
            
        $stmt->execute([
            ':captcha_enabled' => isset($input['login_security']['captcha_enabled']) ? 1 : 0,
            ':ip_whitelist' => json_encode(validateIPs($input['login_security']['ip_whitelist'] ?? '')),
            ':ip_blacklist' => json_encode(validateIPs($input['login_security']['ip_blacklist'] ?? ''))
        ]);
        
        // Commit transaction
        $pdo->commit();
        
        // Update session variables if needed
        // $_SESSION['security_settings_updated'] = true;
        
        echo json_encode(['success' => true, 'message' => 'Security settings updated successfully']);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Error updating security settings',
            'error' => $e->getMessage()
        ]);
    }
    
    exit;
}

// For GET requests, return the current settings
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $settings = [];
        
        // Get password policy
        $stmt = $pdo->query("SELECT * FROM security_settings WHERE id = 1");
        $settings['password_policy'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get two-factor settings
        $stmt = $pdo->query("SELECT * FROM two_factor_settings WHERE id = 1");
        $twoFactor = $stmt->fetch(PDO::FETCH_ASSOC);
        $settings['two_factor'] = [
            'enabled' => (bool)$twoFactor['enabled'],
            'methods' => json_decode($twoFactor['methods'], true) ?: [],
            'required_for_admin' => (bool)$twoFactor['required_for_admin'],
            'required_for_all' => (bool)$twoFactor['required_for_all']
        ];
        
        // Get session settings
        $stmt = $pdo->query("SELECT * FROM session_settings WHERE id = 1");
        $settings['session'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get login security settings
        $stmt = $pdo->query("SELECT * FROM login_security WHERE id = 1");
        $loginSecurity = $stmt->fetch(PDO::FETCH_ASSOC);
        $settings['login_security'] = [
            'captcha_enabled' => (bool)$loginSecurity['captcha_enabled'],
            'ip_whitelist' => json_decode($loginSecurity['ip_whitelist'], true) ?: [],
            'ip_blacklist' => json_decode($loginSecurity['ip_blacklist'], true) ?: []
        ];
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $settings]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Error retrieving security settings',
            'error' => $e->getMessage()
        ]);
    }
    
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
