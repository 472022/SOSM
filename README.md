# ShareTrader - Stock Trading Platform

## Overview
ShareTrader is a comprehensive stock and crypto trading platform that allows users to track stocks, view real-time charts, manage watchlists, and simulate trading activities. The platform includes user authentication, subscription plans, payment processing, profile management, and various market analysis tools.

## Features
- User registration and authentication system
- Subscription-based access with multiple plan options
- Razorpay payment integration for subscription purchases
- Demat account registration with KYC details
- Interactive stock and crypto charts using TradingView
- Real-time stock price tracking
- Personalized watchlists
- Market overview with global market data
- Order book and recent trades simulation
- User profile management
- Responsive design with Tailwind CSS

## Pages
- **Market (index.php)**: Main dashboard with charts, watchlist, and market data
- **Login (login.php)**: User login page
- **Register (register.php)**: New user registration with demat account details
- **Plans (plans.php)**: Subscription plan selection page
- **Payment (payment.php)**: Razorpay integration for processing payments
- **Profile (profile.php)**: User profile management
- **Logout (logout.php)**: Session termination

## Installation

### Prerequisites
- XAMPP (or any PHP server with MySQL)
- Web browser
- Razorpay account for payment processing

### Setup Instructions
1. Clone or download the repository to your XAMPP htdocs folder
2. Start Apache and MySQL services in XAMPP
3. Set up the database by visiting `http://localhost/shar/setup_database.php`
4. Update Razorpay API keys in `payment.php`
5. Access the application at `http://localhost/shar/index.php`

### Default Test User
- Username: testuser
- Password: password123

## Database Structure
- **users**: Stores user account, KYC information, and subscription details
- **subscription_plans**: Stores available subscription plans with features and pricing
- **watchlists**: Stores user watchlist items
- **user_settings**: Stores user preferences
- **portfolio**: Tracks user's stock holdings
- **transactions**: Records buy/sell transactions

## Technologies Used
- PHP for server-side processing
- MySQL for database management
- Tailwind CSS for styling
- TradingView for charts
- JavaScript for client-side interactions
- Remixicon for icons
- Razorpay for payment processing

## Future Enhancements
- Implement the Calls, Screeners, Explore, Calculators, and Consultation pages
- Expand cryptocurrency trading features
- Add real API integration for live market data
- Implement portfolio tracking and performance analytics
- Add notification system for price alerts
- Develop mobile application

## License
This project is for educational purposes only.

## Credits
Developed as a demonstration project for stock trading platform capabilities.