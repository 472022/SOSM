<?php
// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'market';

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
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Create users table if not exists
try {
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        address TEXT NOT NULL,
        pan_number VARCHAR(10) NOT NULL,
        aadhar_number VARCHAR(12) NOT NULL,
        bank_account VARCHAR(50) NOT NULL,
        ifsc_code VARCHAR(20) NOT NULL,
        subscription_id INT(11) NULL,
        subscription_start_date TIMESTAMP NULL,
        subscription_end_date TIMESTAMP NULL,
        payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
        payment_id VARCHAR(100) NULL,
        fnance_connected TINYINT(1) DEFAULT 0,
        fnance_registration_id VARCHAR(100) NULL,
        fnance_access_token VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    
    // Create 5nance_portfolio table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS fnance_portfolio (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        portfolio_data LONGTEXT NULL,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $conn->exec($sql);
    
    // Create stock_calls table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS stock_calls (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        symbol VARCHAR(20) NOT NULL,
        current_price DECIMAL(10,2) NOT NULL,
        target_price DECIMAL(10,2) NOT NULL,
        stop_loss DECIMAL(10,2) NOT NULL,
        time_frame ENUM('Short Term', 'Medium Term', 'Long Term') NOT NULL,
        recommendation ENUM('Buy', 'Sell', 'Hold') NOT NULL,
        analysis TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expiry_date DATE NOT NULL,
        status ENUM('Active', 'Expired', 'Achieved') DEFAULT 'Active'
    )";
    $conn->exec($sql);
    
    // Create educational_videos table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS educational_videos (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        youtube_link VARCHAR(255) NOT NULL,
        thumbnail VARCHAR(255) NOT NULL,
        category VARCHAR(100) NOT NULL,
        duration VARCHAR(20) NOT NULL,
        views INT(11) DEFAULT 0,
        likes INT(11) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
} catch(PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?>