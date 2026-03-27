<?php
// Start session management with admin_session name
session_name('admin_session');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set header to return JSON
header('Content-Type: application/json');

// Include database configuration
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php'; // Adjust path if needed

// Default response
$response = ['success' => false, 'message' => 'Invalid request'];

// Check if username and password are provided via POST
if (isset($_POST['username']) && isset($_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password']; // Don't trim password

    // Basic validation
    if (empty($username) || empty($password)) {
        $response['message'] = 'Username and password are required';
        echo json_encode($response);
        exit;
    }

    try {
        // Ensure $pdo is available from database.php
        if (!isset($pdo)) {
             throw new Exception('Database connection is not available.');
        }

        // Prepare SQL statement to fetch user by username
        $stmt = $pdo->prepare("SELECT id, username, password, full_name, role FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify user exists and password is correct
        if ($user && password_verify($password, $user['password'])) {

            // Check if the user role is allowed admin access
            if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {

                // Regenerate session ID for security
                session_regenerate_id(true);

                // Store user information in session
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                // Update last login time
                $updateStmt = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);

                // Prepare success response
                $response['success'] = true;
                $response['message'] = 'Login successful';
                $response['admin'] = [ // Send back some user info if needed by frontend
                    'id' => $user['id'],
                    'name' => $user['full_name'],
                    'role' => $user['role']
                ];

            } else {
                // User exists but does not have admin privileges
                $response['message'] = 'Access denied. Insufficient privileges.';
            }

        } else {
            // User not found or password incorrect
            $response['message'] = 'Invalid username or password';
        }

    } catch (PDOException $e) {
        // Log database errors securely (don't expose details to user)
        error_log("Database Error in admin_login.php: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Please try again later.';
        // Optionally set a specific error code or flag for debugging
        // $response['db_error'] = true; // For development only

    } catch (Exception $e) {
        // Log general errors
        error_log("General Error in admin_login.php: " . $e->getMessage());
        $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    }

} else {
     $response['message'] = 'Username or password not submitted.';
}

// Output the JSON response and stop script execution
echo json_encode($response);
exit;
?>