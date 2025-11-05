<?php
require_once '../db_config.php';

// Create admin_users table if not exists
try {
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        role ENUM('admin', 'editor', 'viewer') NOT NULL DEFAULT 'admin',
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    
    // Check if default admin user exists
    $stmt = $conn->prepare("SELECT COUNT(*) FROM admin_users WHERE username = ?");
    $stmt->execute(['admin']);
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert default admin user (password: admin123)
        $sql = "INSERT INTO admin_users (username, password, name, email, role) 
                VALUES (?, ?, ?, ?, ?)"; 
        $stmt = $conn->prepare($sql);
        $stmt->execute(['admin', 'admin123', 'Administrator', 'admin@example.com', 'admin']);
        
        echo "<p>Default admin user created successfully!</p>";
        echo "<p>Username: admin</p>";
        echo "<p>Password: admin123</p>";
        echo "<p><strong>Please change this password immediately after first login!</strong></p>";
    } else {
        echo "<p>Admin user already exists.</p>";
    }
    
    echo "<p>Admin setup completed successfully!</p>";
    echo "<p><a href='index.php'>Go to Admin Login</a></p>";
    
} catch(PDOException $e) {
    echo "<p>Error setting up admin: " . $e->getMessage() . "</p>";
}
?>