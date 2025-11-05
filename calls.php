<?php
session_start();

// Check if user is logged in, redirect to login page if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$userId = $_SESSION['user_id'];
$userName = $_SESSION['username'] ?? 'User';
$isLoggedIn = true;

// Database connection
require_once 'db_config.php';

// Fetch active stock calls from database
$stmt = $conn->prepare("SELECT * FROM stock_calls WHERE status = 'Active' ORDER BY created_at DESC");
$stmt->execute();
$activeCalls = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch expired stock calls from database
$stmt = $conn->prepare("SELECT * FROM stock_calls WHERE status = 'Expired' OR status = 'Achieved' ORDER BY created_at DESC");
$stmt->execute();
$expiredCalls = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Stock Calls - Expert Recommendations</title>
  
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { primary: "#3B82F6", secondary: "#10B981" },
          borderRadius: {
            none: "0px",
            sm: "4px",
            DEFAULT: "8px",
            md: "12px",
            lg: "16px",
            xl: "20px",
            "2xl": "24px",
            "3xl": "32px",
            full: "9999px",
            button: "8px",
          },
        },
      },
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet" />
  <style>
    :where([class^="ri-"])::before {
      content: "\f3c2";
    }
    .custom-scrollbar::-webkit-scrollbar {
      width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: #f1f5f9;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 2px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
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

  <!-- Main Content -->
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">Calls</h1>
      <p class="text-gray-600 mt-1">Expert recommendations for your investment decisions</p>
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200 mb-6">
      <div class="flex -mb-px">
        <button id="active-tab" class="px-4 py-2 text-sm font-medium text-primary border-b-2 border-primary">
          <i class="ri-line-chart-line mr-1"></i> Active Calls
        </button>
        <button id="expired-tab" class="px-4 py-2 text-sm font-medium text-gray-500 border-b-2 border-transparent hover:text-gray-700 hover:border-gray-300">
          <i class="ri-history-line mr-1"></i> Expired Calls
        </button>
      </div>
    </div>

    <!-- Filter Categories -->
    <div class="flex space-x-2 mb-6">
      <button class="px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
        Stocks
      </button>
      <button class="px-3 py-1 text-sm font-medium bg-white text-gray-500 rounded-full hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
        F&O
      </button>
      <button class="px-3 py-1 text-sm font-medium bg-white text-gray-500 rounded-full hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
        Mutual Funds
      </button>
      <button class="px-3 py-1 text-sm font-medium bg-white text-gray-500 rounded-full hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
        Bonds
      </button>
    </div>

    <!-- Search and Filter Bar -->
    <div class="flex justify-between items-center mb-6">
      <div class="relative w-64">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
          <i class="ri-search-line text-gray-400"></i>
        </div>
        <input type="text" id="search-input" placeholder="Search by symbol or analysis" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent text-sm">
      </div>
      <div class="flex space-x-2">
        <select class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-transparent">
          <option value="all">All</option>
        </select>
        <select class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-transparent">
          <option value="all">All</option>
        </select>
        <button class="p-2 text-gray-400 hover:text-gray-600 focus:outline-none">
          <i class="ri-refresh-line"></i>
        </button>
      </div>
    </div>

    <!-- Active Calls Section -->
    <div id="active-calls-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($activeCalls as $call): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
          <div class="p-5">
            <div class="flex justify-between items-center mb-4">
              <h3 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($call['symbol']); ?></h3>
              <?php if ($call['recommendation'] == 'Buy'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                  <i class="ri-arrow-up-line mr-1"></i> Buy
                </span>
              <?php elseif ($call['recommendation'] == 'Sell'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                  <i class="ri-arrow-down-line mr-1"></i> Sell
                </span>
              <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                  <i class="ri-pause-line mr-1"></i> Hold
                </span>
              <?php endif; ?>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
              <div>
                <p class="text-xs text-gray-500">Current Price</p>
                <p class="text-base font-medium text-gray-900">₹<?php echo number_format($call['current_price'], 2); ?></p>
              </div>
              <div>
                <p class="text-xs text-gray-500">Target Price</p>
                <p class="text-base font-medium text-gray-900">₹<?php echo number_format($call['target_price'], 2); ?></p>
              </div>
              <div>
                <p class="text-xs text-gray-500">Stop Loss</p>
                <p class="text-base font-medium text-gray-900">₹<?php echo number_format($call['stop_loss'], 2); ?></p>
              </div>
              <div>
                <p class="text-xs text-gray-500">Time Frame</p>
                <p class="text-base font-medium text-gray-900">
                  <?php 
                  if ($call['time_frame'] == 'Short Term') echo "Short Term";
                  elseif ($call['time_frame'] == 'Medium Term') echo "Medium Term";
                  else echo "Long Term";
                  ?>
                </p>
              </div>
            </div>
            
            <p class="text-sm text-gray-600 mb-4"><?php echo htmlspecialchars($call['analysis']); ?></p>
            
            <div class="flex justify-between items-center text-xs text-gray-500">
              <span><?php echo date('d M Y', strtotime($call['created_at'])); ?></span>
              <div class="flex space-x-4">
                <button class="text-gray-500 hover:text-primary focus:outline-none">
                  <i class="ri-heart-line"></i>
                </button>
                <button class="text-gray-500 hover:text-primary focus:outline-none">
                  <i class="ri-share-line"></i>
                </button>
              </div>
            </div>
          </div>
          <div class="flex border-t border-gray-200">
            <button class="flex-1 py-3 text-sm font-medium text-center text-primary hover:bg-blue-50 focus:outline-none">
              Buy
            </button>
            <button class="flex-1 py-3 text-sm font-medium text-center text-red-500 hover:bg-red-50 focus:outline-none">
              Sell
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Expired Calls Section (Hidden by default) -->
    <div id="expired-calls-container" class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($expiredCalls as $call): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden opacity-75">
          <div class="p-5">
            <div class="flex justify-between items-center mb-4">
              <h3 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($call['symbol']); ?></h3>
              <?php if ($call['recommendation'] == 'Buy'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                  <i class="ri-arrow-up-line mr-1"></i> Buy
                </span>
              <?php elseif ($call['recommendation'] == 'Sell'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                  <i class="ri-arrow-down-line mr-1"></i> Sell
                </span>
              <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                  <i class="ri-pause-line mr-1"></i> Hold
                </span>
              <?php endif; ?>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
              <div>
                <p class="text-xs text-gray-500">Current Price</p>
                <p class="text-base font-medium text-gray-900">₹<?php echo number_format($call['current_price'], 2); ?></p>
              </div>
              <div>
                <p class="text-xs text-gray-500">Target Price</p>
                <p class="text-base font-medium text-gray-900">₹<?php echo number_format($call['target_price'], 2); ?></p>
              </div>
              <div>
                <p class="text-xs text-gray-500">Stop Loss</p>
                <p class="text-base font-medium text-gray-900">₹<?php echo number_format($call['stop_loss'], 2); ?></p>
              </div>
              <div>
                <p class="text-xs text-gray-500">Time Frame</p>
                <p class="text-base font-medium text-gray-900">
                  <?php 
                  if ($call['time_frame'] == 'Short Term') echo "Short Term";
                  elseif ($call['time_frame'] == 'Medium Term') echo "Medium Term";
                  else echo "Long Term";
                  ?>
                </p>
              </div>
            </div>
            
            <p class="text-sm text-gray-600 mb-4"><?php echo htmlspecialchars($call['analysis']); ?></p>
            
            <div class="flex justify-between items-center text-xs text-gray-500">
              <span><?php echo date('d M Y', strtotime($call['created_at'])); ?></span>
              <div class="flex space-x-4">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                  <?php echo $call['status']; ?>
                </span>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <script>
    // Tab switching functionality
    document.getElementById('active-tab').addEventListener('click', function() {
      document.getElementById('active-tab').classList.add('text-primary', 'border-primary');
      document.getElementById('active-tab').classList.remove('text-gray-500', 'border-transparent');
      document.getElementById('expired-tab').classList.add('text-gray-500', 'border-transparent');
      document.getElementById('expired-tab').classList.remove('text-primary', 'border-primary');
      document.getElementById('active-calls-container').classList.remove('hidden');
      document.getElementById('expired-calls-container').classList.add('hidden');
    });

    document.getElementById('expired-tab').addEventListener('click', function() {
      document.getElementById('expired-tab').classList.add('text-primary', 'border-primary');
      document.getElementById('expired-tab').classList.remove('text-gray-500', 'border-transparent');
      document.getElementById('active-tab').classList.add('text-gray-500', 'border-transparent');
      document.getElementById('active-tab').classList.remove('text-primary', 'border-primary');
      document.getElementById('expired-calls-container').classList.remove('hidden');
      document.getElementById('active-calls-container').classList.add('hidden');
    });

    // Search functionality
    document.getElementById('search-input').addEventListener('input', function() {
      const searchTerm = this.value.toLowerCase();
      const activeCallsContainer = document.getElementById('active-calls-container');
      const expiredCallsContainer = document.getElementById('expired-calls-container');
      
      // Filter active calls
      Array.from(activeCallsContainer.children).forEach(card => {
        const symbol = card.querySelector('h3').textContent.toLowerCase();
        const analysis = card.querySelector('p.text-sm').textContent.toLowerCase();
        
        if (symbol.includes(searchTerm) || analysis.includes(searchTerm)) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
      
      // Filter expired calls
      Array.from(expiredCallsContainer.children).forEach(card => {
        const symbol = card.querySelector('h3').textContent.toLowerCase();
        const analysis = card.querySelector('p.text-sm').textContent.toLowerCase();
        
        if (symbol.includes(searchTerm) || analysis.includes(searchTerm)) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
    });
  </script>
</body>
</html>