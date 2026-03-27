<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Installation - CNAHS Test Bank</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #10b981, #059669);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        h1 {
            color: #10b981;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        .success {
            background: #d1fae5;
            border-left: 4px solid #10b981;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .error {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .info {
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .btn {
            background: #10b981;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        .btn:hover {
            background: #059669;
        }
        pre {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            margin: 10px 0;
        }
        .credentials {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .credentials h3 {
            color: #92400e;
            margin-bottom: 10px;
        }
        .credentials p {
            margin: 5px 0;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎓 CNAHS Test Bank - Database Installation</h1>
        <p class="subtitle">Install the complete database schema for the testbank system</p>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Database configuration
            $host = 'localhost';
            $username = 'root';
            $password = '';
            
            try {
                // Connect to MySQL
                $pdo = new PDO("mysql:host=$host", $username, $password);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                echo '<div class="success">✓ Connected to MySQL server</div>';
                
                // Read SQL file (use simple version to avoid timeout)
                $sqlFile = __DIR__ . '/testbank_db_simple.sql';
                if (!file_exists($sqlFile)) {
                    throw new Exception('SQL file not found: ' . $sqlFile);
                }
                
                $sql = file_get_contents($sqlFile);
                echo '<div class="success">✓ SQL file loaded successfully</div>';
                
                // Split SQL into individual statements
                $statements = array_filter(
                    array_map('trim', explode(';', $sql)),
                    function($stmt) {
                        return !empty($stmt) && 
                               !preg_match('/^--/', $stmt) && 
                               !preg_match('/^\/\*/', $stmt);
                    }
                );
                
                echo '<div class="info">📊 Executing ' . count($statements) . ' SQL statements...</div>';
                
                // Execute each statement
                $successCount = 0;
                $errors = [];
                
                foreach ($statements as $statement) {
                    try {
                        $pdo->exec($statement);
                        $successCount++;
                    } catch (PDOException $e) {
                        // Ignore "already exists" errors
                        if (strpos($e->getMessage(), 'already exists') === false) {
                            $errors[] = $e->getMessage();
                        } else {
                            $successCount++;
                        }
                    }
                }
                
                echo '<div class="success">✓ Successfully executed ' . $successCount . ' statements</div>';
                
                if (!empty($errors)) {
                    echo '<div class="error"><strong>Errors encountered:</strong><pre>' . 
                         implode("\n", $errors) . '</pre></div>';
                }
                
                // Verify installation
                $pdo->exec('USE testbank_db');
                $stmt = $pdo->query('SHOW TABLES');
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                echo '<div class="success">';
                echo '<strong>✓ Database installed successfully!</strong><br>';
                echo 'Created ' . count($tables) . ' tables:<br>';
                echo '<pre>' . implode("\n", $tables) . '</pre>';
                echo '</div>';
                
                // Show default credentials
                echo '<div class="credentials">';
                echo '<h3>🔑 Default Login Credentials</h3>';
                echo '<p><strong>Super Admin:</strong></p>';
                echo '<p>ID Number: 00-00001</p>';
                echo '<p>Email: admin@cnahs.edu</p>';
                echo '<p>Password: admin123</p>';
                echo '<br>';
                echo '<p><strong>Test Student:</strong></p>';
                echo '<p>ID Number: 22-00001</p>';
                echo '<p>Email: student@cnahs.edu</p>';
                echo '<p>Password: student123</p>';
                echo '</div>';
                
                echo '<div class="info">';
                echo '<strong>⚠️ Important:</strong><br>';
                echo '1. Change the default passwords immediately<br>';
                echo '2. Delete or secure this installation file<br>';
                echo '3. Configure your database connection in api/v1/config/database.php';
                echo '</div>';
                
                echo '<a href="/NewFolder/auth/login.php" class="btn">Go to Login Page</a>';
                
            } catch (Exception $e) {
                echo '<div class="error">';
                echo '<strong>✗ Installation failed:</strong><br>';
                echo $e->getMessage();
                echo '</div>';
            }
        } else {
            ?>
            <div class="info">
                <strong>📋 Before you begin:</strong><br>
                1. Make sure XAMPP MySQL is running<br>
                2. This will create a database named <code>testbank_db</code><br>
                3. All existing data will be preserved (tables won't be dropped)<br>
                4. Default admin and student accounts will be created
            </div>

            <form method="POST">
                <button type="submit" class="btn">Install Database</button>
            </form>
            <?php
        }
        ?>
    </div>
</body>
</html>
