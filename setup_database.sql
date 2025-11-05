-- Create database if not exists
CREATE DATABASE IF NOT EXISTS shar_trading;

-- Use the database
USE shar_trading;

-- Create subscription plans table
CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration_days INT NOT NULL,
    features TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create users table
CREATE TABLE IF NOT EXISTS users (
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
    subscription_id INT(11),
    subscription_start_date TIMESTAMP NULL,
    subscription_end_date TIMESTAMP NULL,
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    payment_id VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscription_id) REFERENCES subscription_plans(id)
);

-- Create watchlist table to store user watchlists
CREATE TABLE IF NOT EXISTS watchlists (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_symbol (user_id, symbol)
);

-- Create a table for user settings
CREATE TABLE IF NOT EXISTS user_settings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    theme VARCHAR(20) DEFAULT 'light',
    default_timeframe VARCHAR(10) DEFAULT '1D',
    notification_enabled BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create a table for user portfolio
CREATE TABLE IF NOT EXISTS portfolio (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    buy_price DECIMAL(10,2) NOT NULL,
    buy_date DATE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create a table for user transactions
CREATE TABLE IF NOT EXISTS transactions (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    transaction_type ENUM('buy', 'sell') NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert subscription plans
INSERT INTO subscription_plans (name, description, price, duration_days, features)
VALUES 
('Basic', 'Basic trading features for beginners', 999.00, 30, 'Stock market access, Basic charts, Limited watchlist'),
('Premium', 'Advanced features for active traders', 1999.00, 90, 'Stock & Crypto market access, Advanced charts, Unlimited watchlist, Screeners access'),
('Pro', 'Professional trading suite for experts', 4999.00, 365, 'Full market access, Real-time data, Advanced analytics, Priority support, API access')
ON DUPLICATE KEY UPDATE id=id;

-- Insert a test user (password is 'password123')
INSERT INTO users (username, email, password, full_name, phone, address, pan_number, aadhar_number, bank_account, ifsc_code, subscription_id, subscription_start_date, subscription_end_date, payment_status)
VALUES ('testuser', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Test User', '9876543210', '123 Test Street, Test City', 'ABCDE1234F', '123456789012', '9876543210123456', 'ABCD0001234', 2, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY), 'completed')
ON DUPLICATE KEY UPDATE id=id;

-- Insert some test watchlist items for the test user
INSERT INTO watchlists (user_id, symbol)
SELECT id, 'RELIANCE' FROM users WHERE username = 'testuser'
ON DUPLICATE KEY UPDATE symbol=symbol;

INSERT INTO watchlists (user_id, symbol)
SELECT id, 'TATASTEEL' FROM users WHERE username = 'testuser'
ON DUPLICATE KEY UPDATE symbol=symbol;

INSERT INTO watchlists (user_id, symbol)
SELECT id, 'INFY' FROM users WHERE username = 'testuser'
ON DUPLICATE KEY UPDATE symbol=symbol;

-- Insert default settings for the test user
INSERT INTO user_settings (user_id, theme, default_timeframe, notification_enabled)
SELECT id, 'light', '1D', TRUE FROM users WHERE username = 'testuser'
ON DUPLICATE KEY UPDATE user_id=user_id;