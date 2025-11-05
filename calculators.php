<?php
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);

// Include database configuration
require_once 'db_config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Calculators - SHAR Trading</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1E40AF',
                        secondary: '#6B7280',
                    }
                }
            }
        }
    </script>
    
    <!-- Remix Icons -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    
    <!-- Custom Styles -->
    <style>
        /* Custom scrollbar styles */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 3px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }
        
        /* Calculator card styles */
        .calculator-card {
            transition: all 0.3s ease;
        }
        .calculator-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body class="bg-gray-50 font-sans">
    <!-- Main Navigation Header -->
    <!-- Main Navigation Header -->
<header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
  <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16">
      <!-- Logo and Navigation Links -->
      <div class="flex">
        <div class="flex-shrink-0 flex items-center">
          <a href="index.php" class="flex items-center">
            <img src="sosmlogo.png" alt="Logo" class="h-8 w-auto mr-2">
            
          </a>
        </div>
        <nav class="ml-6 flex space-x-8">
          <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Market
          </a>
          <a href="calls.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'calls.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Calls
          </a>
          <a href="screeners.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'screeners.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Screeners
          </a>
          <a href="explore.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'explore.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Explore
          </a>
          <a href="portfolio.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'portfolio.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Portfolio
          </a>
          <a href="calculators.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'calculators.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Calculators
          </a>
          <a href="cry.html" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cry.html' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Crypto
          </a>
          <a href="bonds.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bonds.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Bonds
          </a>
          <a href="consultation.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'consultation.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Consultation
          </a>
        </nav>
      </div>
      
      <!-- User Profile Section -->
      <div class="flex items-center">
        <?php if ($isLoggedIn): ?>
          <div class="ml-3 relative group">
            <div>
              <button type="button" class="max-w-xs bg-white flex items-center text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary" id="user-menu-button">
                <span class="sr-only">Open user menu</span>
                <div class="h-8 w-8 rounded-full bg-primary text-white flex items-center justify-center">
                  <?php echo substr($userName, 0, 1); ?>
                </div>
                <span class="ml-2 text-gray-700"><?php echo htmlspecialchars($userName); ?></span>
                <i class="ri-arrow-down-s-line ml-1 text-gray-400"></i>
              </button>
            </div>
            <div class="hidden group-hover:block absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none" role="menu">
              <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Your Profile</a>
              <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Settings</a>
              <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Sign out</a>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="text-gray-500 hover:text-gray-700 px-3 py-2 rounded-md text-sm font-medium">Login</a>
          <a href="register.php" class="ml-2 bg-primary text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>

    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 text-white py-16 px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl font-bold mb-4">Financial Calculators</h1>
        <p class="text-xl max-w-2xl mx-auto">Plan your financial future with our comprehensive suite of calculators designed to help you make informed decisions</p>
    </div>

    <!-- Calculators Grid -->
    <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Brokerage Calculator -->
            <div class="calculator-card bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
                <div class="p-6">
                    <h3 class="text-xl font-semibold text-primary mb-3">Brokerage Calculator</h3>
                    <p class="text-gray-600 mb-6">Calculate exactly how much you will pay in brokerage charges for equity, commodities, and currency trading. Get detailed breakdown of all charges including STT, transaction charges, and GST.</p>
                    <a href="bigul-calculators/brokerage-calculator.html" class="inline-block bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-medium py-2 px-4 rounded-md hover:from-blue-700 hover:to-indigo-800 transition duration-300 ease-in-out">Calculate Brokerage</a>
                </div>
            </div>

            <!-- SIP Calculator -->
            <div class="calculator-card bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
                <div class="p-6">
                    <h3 class="text-xl font-semibold text-primary mb-3">SIP Calculator</h3>
                    <p class="text-gray-600 mb-6">Calculate your Systematic Investment Plan returns with the power of compounding. Plan your monthly investments and see how they grow over time with step-up options.</p>
                    <a href="bigul-calculators/sip-calculator.html" class="inline-block bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-medium py-2 px-4 rounded-md hover:from-blue-700 hover:to-indigo-800 transition duration-300 ease-in-out">Calculate SIP</a>
                </div>
            </div>

            <!-- Compound Interest Calculator -->
            <div class="calculator-card bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
                <div class="p-6">
                    <h3 class="text-xl font-semibold text-primary mb-3">Compound Interest Calculator</h3>
                    <p class="text-gray-600 mb-6">Discover the magic of compound interest on your investments. Calculate how your money grows exponentially over time with different compounding frequencies.</p>
                    <a href="bigul-calculators/compound-interest-calculator.html" class="inline-block bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-medium py-2 px-4 rounded-md hover:from-blue-700 hover:to-indigo-800 transition duration-300 ease-in-out">Calculate Compound Interest</a>
                </div>
            </div>

            <!-- Fixed Deposit Calculator -->
            <div class="calculator-card bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
                <div class="p-6">
                    <h3 class="text-xl font-semibold text-primary mb-3">Fixed Deposit Calculator</h3>
                    <p class="text-gray-600 mb-6">Calculate your Fixed Deposit returns and maturity amount. Compare different tenure options and understand the impact of taxes on your FD investments.</p>
                    <a href="bigul-calculators/fd-calculator.html" class="inline-block bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-medium py-2 px-4 rounded-md hover:from-blue-700 hover:to-indigo-800 transition duration-300 ease-in-out">Calculate FD Returns</a>
                </div>
            </div>

            <!-- PPF Calculator -->
            <div class="calculator-card bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
                <div class="p-6">
                    <h3 class="text-xl font-semibold text-primary mb-3">PPF Calculator</h3>
                    <p class="text-gray-600 mb-6">Plan your Public Provident Fund investments for long-term wealth creation. Calculate tax benefits, maturity amount, and retirement planning with PPF.</p>
                    <a href="bigul-calculators/ppf-calculator.html" class="inline-block bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-medium py-2 px-4 rounded-md hover:from-blue-700 hover:to-indigo-800 transition duration-300 ease-in-out">Calculate PPF</a>
                </div>
            </div>

            <!-- More Calculators Coming Soon -->
            <div class="calculator-card bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
                <div class="p-6">
                    <h3 class="text-xl font-semibold text-primary mb-3">More Calculators Coming Soon</h3>
                    <p class="text-gray-600 mb-6">We're working on adding more calculators including GST Calculator, Mutual Fund Calculator, ELSS Calculator, and many more financial planning tools.</p>
                    <button disabled class="inline-block bg-gray-300 text-gray-600 font-medium py-2 px-4 rounded-md cursor-not-allowed">Coming Soon</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="bg-gray-100 py-16 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl font-bold text-center mb-12 text-gray-800">Why Use Our Financial Calculators?</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Feature 1 -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="text-primary text-3xl mb-4">
                        <i class="ri-check-double-line"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Accurate Calculations</h3>
                    <p class="text-gray-600">All calculators use precise mathematical formulas and current market rates</p>
                </div>
                
                <!-- Feature 2 -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="text-primary text-3xl mb-4">
                        <i class="ri-time-line"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Real-time Results</h3>
                    <p class="text-gray-600">Get instant results as you adjust input parameters</p>
                </div>
                
                <!-- Feature 3 -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="text-primary text-3xl mb-4">
                        <i class="ri-file-list-3-line"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Detailed Breakdown</h3>
                    <p class="text-gray-600">Understand every component of your financial calculations</p>
                </div>
                
                <!-- Feature 4 -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="text-primary text-3xl mb-4">
                        <i class="ri-smartphone-line"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Mobile Responsive</h3>
                    <p class="text-gray-600">Use our calculators on any device, anywhere, anytime</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center text-gray-500 text-sm">
                <p>&copy; <?php echo date('Y'); ?> SHAR Trading. All rights reserved.</p>
                <p class="mt-2">Disclaimer: Calculators are for informational purposes only. Actual results may vary.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript for interactive elements -->
    <script>
        // Add any JavaScript needed for the calculators page
        document.addEventListener('DOMContentLoaded', function() {
            // Animation for calculator cards
            const cards = document.querySelectorAll('.calculator-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.classList.add('shadow-lg');
                });
                card.addEventListener('mouseleave', () => {
                    card.classList.remove('shadow-lg');
                });
            });
        });
    </script>
</body>
</html>