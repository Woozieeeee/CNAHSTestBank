<?php
// Database configuration
$host = 'localhost';
$dbname = 'exam_system';
$username = 'root';
$password = '';

try {
    // Connect to MySQL server without selecting a database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    // Read and execute the schema file
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($schema);

    // Check if super admin already exists
    $stmt = $pdo->query("SELECT id FROM users WHERE username = 'superadmin'");
    if ($stmt->rowCount() === 0) {
        // Create super admin user
        $hashedPassword = password_hash('password', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, password, email, full_name, role, status) 
                   VALUES ('superadmin', '$hashedPassword', 'superadmin@example.com', 'Super Admin', 'super_admin', 'active')");
        $userId = $pdo->lastInsertId();
        $pdo->exec("INSERT INTO super_admins (user_id, is_system_admin) VALUES ($userId, 1)");
        
        echo "✅ Database and tables created successfully.\n";
        echo "✅ Super admin user created.\n";
        echo "   Username: superadmin\n";
        echo "   Password: password\n";
    } else {
        echo "✅ Database already exists. Super admin user not modified.\n";
    }

} catch (PDOException $e) {
    die("❌ Error: " . $e->getMessage() . "\n");
}

echo "\nSetup complete. You can now access the system.\n";
?>
