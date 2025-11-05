<?php
session_start();

// Check if user is logged in, redirect to login page if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// For simplicity, we'll assume admin has user_id = 1
// In a real application, you would have proper admin roles
if ($_SESSION['user_id'] != 1) {
    header("Location: index.php");
    exit();
}

// Get user information
$userId = $_SESSION['user_id'];
$userName = $_SESSION['username'] ?? 'Admin';
$isLoggedIn = true;

// Database connection
require_once 'db_config.php';

// Handle form submission for adding new stock call
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        // Add new stock call
        $symbol = strtoupper(trim($_POST['symbol']));
        $currentPrice = floatval($_POST['current_price']);
        $targetPrice = floatval($_POST['target_price']);
        $stopLoss = floatval($_POST['stop_loss']);
        $timeFrame = $_POST['time_frame'];
        $recommendation = $_POST['recommendation'];
        $analysis = trim($_POST['analysis']);
        $expiryDate = $_POST['expiry_date'];
        
        $stmt = $conn->prepare("INSERT INTO stock_calls (symbol, current_price, target_price, stop_loss, time_frame, recommendation, analysis, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$symbol, $currentPrice, $targetPrice, $stopLoss, $timeFrame, $recommendation, $analysis, $expiryDate]);
        
        $successMessage = "Stock call for $symbol added successfully!";
    } elseif ($_POST['action'] === 'update' && isset($_POST['call_id'])) {
        // Update existing stock call
        $callId = intval($_POST['call_id']);
        $status = $_POST['status'];
        
        $stmt = $conn->prepare("UPDATE stock_calls SET status = ? WHERE id = ?");
        $stmt->execute([$status, $callId]);
        
        $successMessage = "Stock call status updated successfully!";
    } elseif ($_POST['action'] === 'delete' && isset($_POST['call_id'])) {
        // Delete stock call
        $callId = intval($_POST['call_id']);
        
        $stmt = $conn->prepare("DELETE FROM stock_calls WHERE id = ?");
        $stmt->execute([$callId]);
        
        $successMessage = "Stock call deleted successfully!";
    }
}

// Fetch all stock calls from database
$stmt = $conn->prepare("SELECT * FROM stock_calls ORDER BY created_at DESC");
$stmt->execute();
$stockCalls = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin - Manage Stock Calls</title>
  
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
      <h1 class="text-3xl font-bold text-gray-900">Admin - Manage Stock Calls</h1>
      <p class="text-gray-600 mt-1">Add, update, or delete stock calls for users</p>
    </div>

    <?php if (isset($successMessage)): ?>
      <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
        <span class="block sm:inline"><?php echo $successMessage; ?></span>
      </div>
    <?php endif; ?>

    <!-- Add New Stock Call Form -->
    <div class="bg-white shadow-sm rounded-lg p-6 mb-8">
      <h2 class="text-xl font-semibold text-gray-900 mb-4">Add New Stock Call</h2>
      <form action="admin_calls.php" method="POST">
        <input type="hidden" name="action" value="add">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div>
            <label for="symbol" class="block text-sm font-medium text-gray-700 mb-1">Stock Symbol</label>
            <input type="text" id="symbol" name="symbol" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div>
            <label for="current_price" class="block text-sm font-medium text-gray-700 mb-1">Current Price</label>
            <input type="number" id="current_price" name="current_price" step="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div>
            <label for="target_price" class="block text-sm font-medium text-gray-700 mb-1">Target Price</label>
            <input type="number" id="target_price" name="target_price" step="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div>
            <label for="stop_loss" class="block text-sm font-medium text-gray-700 mb-1">Stop Loss</label>
            <input type="number" id="stop_loss" name="stop_loss" step="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div>
            <label for="time_frame" class="block text-sm font-medium text-gray-700 mb-1">Time Frame</label>
            <select id="time_frame" name="time_frame" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <option value="Short Term">Short Term</option>
              <option value="Medium Term">Medium Term</option>
              <option value="Long Term">Long Term</option>
            </select>
          </div>
          <div>
            <label for="recommendation" class="block text-sm font-medium text-gray-700 mb-1">Recommendation</label>
            <select id="recommendation" name="recommendation" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <option value="Buy">Buy</option>
              <option value="Sell">Sell</option>
              <option value="Hold">Hold</option>
            </select>
          </div>
          <div>
            <label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
            <input type="date" id="expiry_date" name="expiry_date" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div class="md:col-span-2 lg:col-span-3">
            <label for="analysis" class="block text-sm font-medium text-gray-700 mb-1">Analysis</label>
            <textarea id="analysis" name="analysis" rows="4" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary"></textarea>
          </div>
        </div>
        <div class="mt-6">
          <button type="submit" class="px-4 py-2 bg-primary text-white rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
            Add Stock Call
          </button>
        </div>
      </form>
    </div>

    <!-- Existing Stock Calls Table -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <h2 class="text-xl font-semibold text-gray-900 p-6 border-b border-gray-200">Existing Stock Calls</h2>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Symbol</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current Price</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Target Price</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stop Loss</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time Frame</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recommendation</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($stockCalls as $call): ?>
              <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $call['id']; ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($call['symbol']); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">₹<?php echo number_format($call['current_price'], 2); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">₹<?php echo number_format($call['target_price'], 2); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">₹<?php echo number_format($call['stop_loss'], 2); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $call['time_frame']; ?></td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <?php if ($call['recommendation'] == 'Buy'): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                      Buy
                    </span>
                  <?php elseif ($call['recommendation'] == 'Sell'): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                      Sell
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                      Hold
                    </span>
                  <?php endif; ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $call['status'] == 'Active' ? 'bg-blue-100 text-blue-800' : ($call['status'] == 'Expired' ? 'bg-gray-100 text-gray-800' : 'bg-green-100 text-green-800'); ?>">
                    <?php echo $call['status']; ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d', strtotime($call['created_at'])); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d', strtotime($call['expiry_date'])); ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <div class="flex space-x-2">
                    <form action="admin_calls.php" method="POST" class="inline">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="call_id" value="<?php echo $call['id']; ?>">
                      <select name="status" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-primary focus:border-primary">
                        <option value="Active" <?php echo $call['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Expired" <?php echo $call['status'] == 'Expired' ? 'selected' : ''; ?>>Expired</option>
                        <option value="Achieved" <?php echo $call['status'] == 'Achieved' ? 'selected' : ''; ?>>Achieved</option>
                      </select>
                    </form>
                    <form action="admin_calls.php" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this stock call?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="call_id" value="<?php echo $call['id']; ?>">
                      <button type="submit" class="text-red-600 hover:text-red-900 focus:outline-none">
                        <i class="ri-delete-bin-line"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($stockCalls)): ?>
              <tr>
                <td colspan="11" class="px-6 py-4 text-center text-sm text-gray-500">No stock calls found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>