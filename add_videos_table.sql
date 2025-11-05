-- Add educational videos table to the database
USE shar_trading;

-- Create educational videos table
CREATE TABLE IF NOT EXISTS educational_videos (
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
);

-- Insert sample educational videos
INSERT INTO educational_videos (title, description, youtube_link, thumbnail, category, duration, views, likes)
VALUES 
('Understanding Stock Market Basics', 'Learn the fundamentals of stock market investing in this comprehensive guide for beginners. This video covers key concepts, terminology, and strategies to help you start your investment journey.', 'https://www.youtube.com/embed/Xn7KWR9EOGQ', 'https://img.youtube.com/vi/Xn7KWR9EOGQ/maxresdefault.jpg', 'Basics', '10:15', 1542, 120),
('Technical Analysis Explained', 'Master the art of technical analysis with this in-depth tutorial. Learn how to read charts, identify patterns, and make informed trading decisions based on technical indicators.', 'https://www.youtube.com/embed/lJ7QRP4VxUo', 'https://img.youtube.com/vi/lJ7QRP4VxUo/maxresdefault.jpg', 'Technical Analysis', '15:30', 2345, 210),
('Fundamental Analysis for Long-term Investing', 'Discover how to analyze company fundamentals for long-term investment success. This video explains financial statements, valuation metrics, and how to identify undervalued stocks.', 'https://www.youtube.com/embed/7gkQHSW3hkE', 'https://img.youtube.com/vi/7gkQHSW3hkE/maxresdefault.jpg', 'Fundamental Analysis', '12:45', 1876, 156),
('Options Trading Strategies', 'Explore various options trading strategies for different market conditions. Learn about calls, puts, spreads, and how to manage risk effectively in options trading.', 'https://www.youtube.com/embed/kmQ20J_3K7Q', 'https://img.youtube.com/vi/kmQ20J_3K7Q/maxresdefault.jpg', 'Options', '18:20', 3210, 275),
('Cryptocurrency Investment Guide', 'A comprehensive guide to investing in cryptocurrencies. Learn about blockchain technology, different types of cryptocurrencies, and strategies for building a crypto portfolio.', 'https://www.youtube.com/embed/VYWc9dFqROI', 'https://img.youtube.com/vi/VYWc9dFqROI/maxresdefault.jpg', 'Cryptocurrency', '14:50', 4532, 320);