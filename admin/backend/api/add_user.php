<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';  // Adjust the path as necessary
require_once __DIR__ . '/../../../notifications/Notifier.php';
require_once __DIR__ . '/../../../includes/csrf_helper.php';

header('Content-Type: application/json');

// Verify CSRF token
require_csrf();

$response = ['success' => false, 'message' => ''];

try {
    // Get input data
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $studentNumber = ($role === 'student') ? trim($_POST['studentNumber'] ?? '') : null;
    $department = trim($_POST['department'] ?? '');
    $username = trim($_POST['username'] ?? '');

    // Debugging: Check form data
    // var_dump($_POST); exit(); // Uncomment this line to debug the form data

    // Validate input
    if (empty($firstName) || empty($lastName) || empty($email) || empty($role) || empty($department) || empty($username)) {
        throw new Exception('All required fields must be filled');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }

    // Check if the username already exists in the database
    $username = trim($_POST['username'] ?? '');
    if (empty($username)) {
        throw new Exception('Username is required');
    }

    // Check for existing username
    $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
        throw new Exception('Username already exists');
    }

    // Concatenate first name and last name to create full name
    $fullName = $firstName . ' ' . $lastName;

    // Insert user into database (using full_name instead of first_name and last_name)
    $stmt = $pdo->prepare("INSERT INTO admin_users (username, full_name, email, role, student_number, department) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$username, $fullName, $email, $role, $studentNumber, $department]);  // department is added here

    // Get the last inserted user ID
    $newUserId = $pdo->lastInsertId();

    // Notify admins (and super admins) about user creation via Notifier
    try {
        $notifier = new Notifier($pdo);
        $notifier->notifyAdmins("New user $fullName created with role $role", true);
    } catch (Throwable $t) {
        // best-effort; do not block
    }

    $response['success'] = true;
    $response['message'] = 'User added successfully';
    $response['user'] = [
        'username' => $username,
        'full_name' => $fullName,
        'username' => $username,
        'email' => $email,
        'role' => $role,
        'student_number' => $studentNumber,
        'department' => $department,
        'status' => 'active',
        'last_login' => 'Never'
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
