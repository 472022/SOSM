-- Add stock calls table to the database
USE shar_trading;

-- Create stock calls table
CREATE TABLE IF NOT EXISTS stock_calls (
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
);

-- Insert sample stock calls
INSERT INTO stock_calls (symbol, current_price, target_price, stop_loss, time_frame, recommendation, analysis, expiry_date)
VALUES 
('RELIANCE', 2467.85, 2650.00, 2380.00, 'Medium Term', 'Buy', 'Reliance Industries shows strong momentum with expanding retail and digital business. Technical indicators suggest a breakout from current consolidation pattern. Accumulate at current levels with a medium-term outlook.', DATE_ADD(CURRENT_DATE(), INTERVAL 30 DAY)),
('INFY', 1560.40, 1650.00, 1480.00, 'Medium Term', 'Hold', 'Infosys is showing resilience despite global tech slowdown. Q1 results were in line with expectations, and management has maintained guidance. Hold positions with a medium-term view as the stock may consolidate before next move.', DATE_ADD(CURRENT_DATE(), INTERVAL 45 DAY)),
('HDFCBANK', 1625.75, 1750.00, 1550.00, 'Long Term', 'Buy', 'HDFC Bank has completed its merger with HDFC Ltd. creating a banking behemoth. The synergies from this merger are expected to play out over the next few quarters. The stock is attractively priced considering its long-term growth potential.', DATE_ADD(CURRENT_DATE(), INTERVAL 90 DAY));