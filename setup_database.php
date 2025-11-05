<?php
// Database setup script for main application

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'shar_trading';

try {
    // Create connection to MySQL without database selection first
    $conn_init = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $conn_init->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $conn_init->exec("CREATE DATABASE IF NOT EXISTS $db_name");
    
    // Now connect to the database
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<h2 style='color: #333;'>Setting up database...</h2>";
    
    // Read SQL file
    $sql_file = file_get_contents('setup_database.sql');
    
    // Split SQL file into individual statements
    $sql_statements = explode(';', $sql_file);
    
    // Execute each statement
    foreach ($sql_statements as $statement) {
        $statement = trim($statement);
        
        if (!empty($statement)) {
            try {
                // Execute SQL statement
                $conn->exec($statement);
                // Don't output all SQL for cleaner interface
                // echo "<p style='color: green;'>Success: " . substr($statement, 0, 50) . "...</p>";
            } catch (PDOException $e) {
                echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    // Create admin_users table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        role ENUM('admin', 'editor', 'viewer') DEFAULT 'admin',
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    
    // Check if admin user exists
    $stmt = $conn->prepare("SELECT COUNT(*) FROM admin_users WHERE username = 'admin'");
    $stmt->execute();
    $adminExists = (int)$stmt->fetchColumn();
    
    // Insert default admin user if not exists
    if (!$adminExists) {
        $sql = "INSERT INTO admin_users (username, password, name, email, role) 
               VALUES ('admin', 'admin123', 'Administrator', 'admin@example.com', 'admin')";
        $conn->exec($sql);
        echo "<p style='color: green;'>Default admin user created successfully!</p>";
    } else {
        echo "<p>Admin user already exists.</p>";
    }
    
    // Create bonds table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS bonds (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        issuer VARCHAR(100) NOT NULL,
        interest_rate DECIMAL(5,2) NOT NULL,
        maturity_date DATE NOT NULL,
        minimum_investment DECIMAL(10,2) NOT NULL,
        bond_type ENUM('Government', 'Corporate', 'Municipal') NOT NULL,
        description TEXT NOT NULL,
        status ENUM('Available', 'Sold Out', 'Expired') DEFAULT 'Available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    
    // Create consultations table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS consultations (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('Pending', 'In Progress', 'Completed') DEFAULT 'Pending',
        scheduled_date DATETIME NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $conn->exec($sql);
    
    // Create settings table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS settings (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        setting_group VARCHAR(50) NOT NULL,
        setting_description TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    
    // Insert default settings if not exists
    $defaultSettings = [
        ['site_name', 'SOSM Trading Platform', 'general', 'Name of the website'],
        ['site_description', 'Stock market trading and educational platform', 'general', 'Short description of the website'],
        ['contact_email', 'contact@example.com', 'general', 'Contact email address'],
        ['default_subscription', '1', 'subscription', 'Default subscription plan ID for new users'],
        ['enable_registration', 'true', 'security', 'Allow new user registrations'],
        ['maintenance_mode', 'false', 'maintenance', 'Put site in maintenance mode']
    ];
    
    foreach ($defaultSettings as $setting) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
        $stmt->execute([$setting[0]]);
        $exists = (int)$stmt->fetchColumn();
        
        if (!$exists) {
            $sql = "INSERT INTO settings (setting_key, setting_value, setting_group, setting_description) 
                   VALUES (?, ?, ?, ?)"; 
            $stmt = $conn->prepare($sql);
            $stmt->execute($setting);
        }
    }
    
    echo "<h2 style='color: #333;'>Database Setup Complete</h2>";
    echo "<p>All required tables have been created successfully.</p>";
    echo "<p>The following tables were created or verified:</p>";
    echo "<ul>";
    echo "<li>users</li>";
    echo "<li>subscription_plans</li>";
    echo "<li>watchlists</li>";
    echo "<li>user_settings</li>";
    echo "<li>portfolio</li>";
    echo "<li>transactions</li>";
    echo "<li>stock_calls</li>";
    echo "<li>educational_videos</li>";
    echo "<li>admin_users</li>";
    echo "<li>bonds</li>";
    echo "<li>consultations</li>";
    echo "<li>settings</li>";
    echo "</ul>";
    echo "<p>Default admin credentials:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> admin123</li>";
    echo "</ul>";
    echo "<p><a href='admin/index.php' style='display: inline-block; background-color: #4CAF50; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; margin-right: 10px;'>Go to Admin Login</a>";
    echo "<a href='login.php' style='display: inline-block; background-color: #2196F3; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Go to User Login</a></p>";
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div style='color: red; font-weight: bold;'>Error creating database: " . $e->getMessage() . "</div>";
}
?>