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

// --- WATCHLIST INITIALIZATION ---
if (!isset($_SESSION['watchlist'])) {
    $_SESSION['watchlist'] = [];
}

// --- ADD TO WATCHLIST ---
function addToWatchlist($symbol) {
    $symbol = strtoupper(trim($symbol));
    if ($symbol !== '' && !in_array($symbol, $_SESSION['watchlist'])) {
        $_SESSION['watchlist'][] = $symbol;
    }
}

// --- REMOVE FROM WATCHLIST ---
function removeFromWatchlist($symbol) {
    $symbol = strtoupper(trim($symbol));
    
    // Handle both array and string watchlist items
    foreach ($_SESSION['watchlist'] as $idx => $item) {
        $itemSymbol = is_array($item) ? $item['symbol'] : $item;
        if ($itemSymbol === $symbol) {
            array_splice($_SESSION['watchlist'], $idx, 1);
            break;
        }
    }
}

// --- CSV LOOKUP ---
function getInstrumentKeyByName($stockName, $file = 'output.csv') {
    // Handle case when $stockName is an array (from test.php structure)
    if (is_array($stockName)) {
        if (isset($stockName['symbol'])) {
            $stockName = $stockName['symbol'];
        } else {
            return false; // Invalid array structure
        }
    }
    
    if (!file_exists($file)) return false;
    $handle = fopen($file, 'r');
    if ($handle === false) return false;
    fgetcsv($handle); // skip header
    while (($data = fgetcsv($handle)) !== false) {
        if (strtoupper(trim($data[0])) === strtoupper(trim($stockName))) {
            fclose($handle);
            return trim($data[1]); // Instrument key
        }
    }
    fclose($handle);
    return false;
}

// --- FETCH LIVE PRICE ---
function fetchLivePrice($instrumentKey) {
    if (!$instrumentKey) return false;
    $accessToken = 'eyJ0eXAiOiJKV1QiLCJrZXlfaWQiOiJza192MS4wIiwiYWxnIjoiSFMyNTYifQ.eyJzdWIiOiI3QkI4SlAiLCJqdGkiOiI2OGVkZTFhYjJjMzE2MTE5OWU1NzE2ZmEiLCJpc011bHRpQ2xpZW50IjpmYWxzZSwiaXNQbHVzUGxhbiI6ZmFsc2UsImlhdCI6MTc2MDQyMDI2NywiaXNzIjoidWRhcGktZ2F0ZXdheS1zZXJ2aWNlIiwiZXhwIjoxNzYwNDc5MjAwfQ.Pdxs_R_clFocbKuIg1ZeM6A1sZMS-Es93U2DaYL8rFc'; // <-- USE YOUR TOKEN
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => "https://api.upstox.com/v2/market-quote/ltp?instrument_key=$instrumentKey",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer $accessToken"
        ],
        CURLOPT_TIMEOUT => 4,
    ]); 
    $response = curl_exec($curl);
    curl_close($curl);
    $data = json_decode($response, true);
    $priceData = $data['data'] ?? [];
    if (!empty($priceData)) {
        foreach ($priceData as $info) {
            if (isset($info['last_price'])) return $info['last_price'];
        }
    }
    return false;
}

// Handle AJAX requests for stock price
if (isset($_GET['get_price']) && isset($_GET['symbol'])) {
    $symbol = $_GET['symbol'];
    $instrumentKey = getInstrumentKeyByName($symbol);
    
    if ($instrumentKey) {
        $price = fetchLivePrice($instrumentKey);
        header('Content-Type: application/json');
        echo json_encode(['price' => $price ? $price : 'N/A', 'symbol' => $symbol]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['price' => 'N/A', 'symbol' => $symbol, 'error' => 'Instrument key not found']);
    }
    exit;
}

// --- HANDLE FORM/GETS ---
$selectedStock = '';
$livePriceOutput = '';
$errorOutput = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If deleting, handle delete
    if (!empty($_POST['delete_symbol'])) {
        removeFromWatchlist($_POST['delete_symbol']);
    }
    // If adding/fetching, handle add
    else if (!empty($_POST['stock_name'])) {
        $stockName = strtoupper(trim($_POST['stock_name']));
        addToWatchlist($stockName);
        $instrumentKey = getInstrumentKeyByName($stockName);
        if (!$instrumentKey) {
            $errorOutput = "❌ Instrument key not found for <strong>$stockName</strong>";
        } else {
            $ltp = fetchLivePrice($instrumentKey);
            if ($ltp === false) $errorOutput = "⚠️ Price data not available for $stockName.";
            else $livePriceOutput = "📈 Live for <strong>$stockName</strong>: ₹$ltp";
        }
        $selectedStock = $stockName;
    }
}
// Selecting a different symbol from GET
if (!$selectedStock && isset($_GET['symbol'])) {
    $selectedStock = strtoupper(trim($_GET['symbol']));
}

// Fallbacks
if (!$selectedStock && !empty($_SESSION['watchlist'])) {
    // Handle case when first watchlist item is an array (from test.php structure)
    $firstItem = $_SESSION['watchlist'][0];
    $selectedStock = is_array($firstItem) ? $firstItem['symbol'] : $firstItem;
} elseif (!$selectedStock) {
    $selectedStock = 'SBIN';
}

// Fetch all prices for watchlist
$watchlistPrices = [];
foreach ($_SESSION['watchlist'] as $symbol) {
    // Handle case when $symbol is an array (from test.php structure)
    $symbolKey = is_array($symbol) ? $symbol['symbol'] : $symbol;
    $instrumentKey = getInstrumentKeyByName($symbol);
    $watchlistPrices[$symbolKey] = $instrumentKey ? fetchLivePrice($instrumentKey) : false;
}
$selectedInstrumentKey = getInstrumentKeyByName($selectedStock);
$selectedStockPrice = $selectedInstrumentKey ? fetchLivePrice($selectedInstrumentKey) : false;
?>

<?php
// Check if user is logged in
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$userName = $isLoggedIn ? $_SESSION['full_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Stock Watchlist & Chart</title>
  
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
  <script src="https://s3.tradingview.com/tv.js"></script>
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
    /* Scroll area fixed height for World Market Box */
    #worldMarketList {
      max-height: 180px;
      overflow-y: auto;
    }
  </style>
</head>
<body class="bg-gray-50 font-sans">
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
          <a href="plans.php" class="ml-2 bg-primary text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
  <div class="flex h-screen">
    <!-- Left Sidebar -->
    <div class="w-80 bg-white border-r border-gray-200 flex flex-col">
      <!-- Header -->
      <div class="p-4 border-b border-gray-200">
        <div class="text-center text-sm text-gray-500 italic">Search all stocks</div>
        <!-- Search Bar -->
        <div class="relative mt-2">
          <form id="search-form" method="POST" autocomplete="off" class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <i class="ri-search-line text-gray-400"></i>
            </div>
            <input
              type="text"
              name="stock_name"
              id="stock_name"
              placeholder="Search stocks..."
              class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent text-sm"
              autocomplete="off"
              onkeyup="searchStock()"
              required
            />
            <div id="suggestions" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b-lg shadow-lg max-h-60 overflow-y-auto"></div>
            <button type="submit" class="mt-2 w-full bg-primary text-white py-2 px-4 rounded-lg hover:bg-blue-600 transition-colors text-sm font-medium">Add / Get Price</button>
          </form>
        </div>
      </div>

      <!-- Watchlist Container -->
      <div id="watchlistContainer" class="flex-1 overflow-y-auto custom-scrollbar p-4 space-y-3">
        <h3 class="font-semibold text-gray-900 mb-3 select-none">Watchlist</h3>
        <div id="watchlist" class="space-y-2">
        <?php foreach ($_SESSION['watchlist'] as $symbol): 
            // Handle case when $symbol is an array (from test.php structure)
            $symbolText = is_array($symbol) ? $symbol['symbol'] : $symbol;
            $activeClass = ($symbolText === $selectedStock) ? 'bg-blue-50 border-blue-200' : 'bg-gray-50';
            $price = $watchlistPrices[$symbolText];
            $priceFormatted = ($price !== false && $price !== null) ? '₹'.$price : "--";
            $instrumentKey = getInstrumentKeyByName($symbol);
        ?>
            <div class="watchlist-item p-3 <?= $activeClass ?> rounded-lg hover:bg-gray-100 cursor-pointer transition-colors border border-transparent" data-symbol="<?= htmlspecialchars($symbolText) ?>" data-instrument-key="<?= htmlspecialchars($instrumentKey ?: '') ?>">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 bg-gray-400 rounded-full flex items-center justify-center">
                    <i class="ri-currency-line text-white text-sm"></i>
                  </div>
                  <div>
                    <div class="coin-name font-medium text-gray-900"><?= htmlspecialchars($symbolText) ?></div>
                    <div class="coin-symbol text-xs text-gray-500"><?= htmlspecialchars($symbolText) ?></div>
                  </div>
                </div>
                <div class="text-right flex items-center">
                  <div class="coin-price font-medium text-gray-900"><?= $priceFormatted ?></div>
                  <form method="post" action="" class="ml-2">
                    <input type="hidden" name="delete_symbol" value="<?= htmlspecialchars($symbolText) ?>">
                    <button type="submit" class="text-red-500 hover:text-red-700 transition-colors" title="Remove <?= htmlspecialchars($symbolText) ?>">
                      <i class="ri-close-circle-line"></i>
                    </button>
                  </form>
                </div>
              </div>
            </div>
        <?php endforeach; ?>
        </div>
      </div>

      <!-- World Market Info -->
      <div class="p-4 border-t border-gray-200 bg-gray-50">
        <h3 class="font-semibold text-gray-900 mb-3 select-none">Market Info</h3>
        <div id="worldMarketList" class="text-sm space-y-2">
          <!-- Will be populated dynamically -->
          <div class="text-center text-gray-400">Loading market data...</div>
        </div>
      </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Market Overview Header -->
      <div class="bg-white border-b border-gray-200 p-6">
        <div class="grid grid-cols-4 gap-6">
          <div class="text-center">
            <div class="text-sm text-gray-500">Total Market Cap</div>
            <div class="text-2xl font-bold text-gray-900" id="marketCap">₹0.00</div>
            <div class="text-sm text-green-600" id="marketCapChange">+0.00%</div>
          </div>
          <div class="text-center">
            <div class="text-sm text-gray-500">24h Volume</div>
            <div class="text-2xl font-bold text-gray-900" id="volume24h">₹0.00</div>
            <div class="text-sm text-red-600" id="volume24hChange">-0.00%</div>
          </div>
          <div class="text-center">
            <div class="text-sm text-gray-500">BSE Sensex</div>
            <div class="text-2xl font-bold text-gray-900" id="btcDominance">0.0%</div>
            <div class="text-sm text-green-600" id="btcDominanceChange">+0.00%</div>
          </div>
          <div class="text-center">
            <div class="text-sm text-gray-500">Market Sentiment</div>
            <div class="text-2xl font-bold text-green-600" id="marketSentiment">Neutral</div>
            <div class="text-sm text-gray-500" id="fearGreedIndex">Fear & Greed: N/A</div>
          </div>
        </div>
      </div>

      <!-- Main Trading Content -->
      <div class="flex-1 flex overflow-hidden">
        <!-- Chart Section -->
        <div class="flex-1 flex flex-col bg-white shadow-lg">
          <!-- Chart Header -->
          <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-4">
                <div class="flex items-center gap-3">
                  <div
                    class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center"
                    id="selectedCoinIcon"
                    title="Selected Stock Icon"
                  >
                    <i class="ri-currency-line text-white text-lg"></i>
                  </div>
                  <div>
                    <h2
                      class="text-xl font-bold text-gray-900"
                      id="selectedCoin"
                    >
                      <?= htmlspecialchars($selectedStock) ?>
                    </h2>
                    <div class="text-sm text-gray-500" id="selectedCoinRank">Stock</div>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <div
                    class="text-3xl font-bold text-gray-900"
                    id="currentPrice"
                  >
                    <?php if ($selectedStockPrice !== false): ?>
                      ₹<?= htmlspecialchars($selectedStockPrice) ?>
                    <?php elseif ($errorOutput): ?>
                      <span class="text-red-500"><?= $errorOutput ?></span>
                    <?php else: ?>
                      ₹0.00
                    <?php endif; ?>
                  </div>
                  <div class="text-lg text-green-600" id="priceChange">+0.00%</div>
                </div>
              </div>
              <div class="flex gap-2" id="timeframeButtons">
                <button
                  class="timeframe-btn px-3 py-1 text-sm font-medium text-gray-600 bg-gray-100 rounded !rounded-button whitespace-nowrap"
                  data-timeframe="1H"
                >
                  1H
                </button>
                <button
                  class="timeframe-btn px-3 py-1 text-sm font-medium bg-primary text-white rounded !rounded-button whitespace-nowrap"
                  data-timeframe="24H"
                >
                  24H
                </button>
                <button
                  class="timeframe-btn px-3 py-1 text-sm font-medium text-gray-600 bg-gray-100 rounded !rounded-button whitespace-nowrap"
                  data-timeframe="7D"
                >
                  7D
                </button>
                <button
                  class="timeframe-btn px-3 py-1 text-sm font-medium text-gray-600 bg-gray-100 rounded !rounded-button whitespace-nowrap"
                  data-timeframe="30D"
                >
                  30D
                </button>
                <button
                  class="timeframe-btn px-3 py-1 text-sm font-medium text-gray-600 bg-gray-100 rounded !rounded-button whitespace-nowrap"
                  data-timeframe="1Y"
                >
                  1Y
                </button>
              </div>
            </div>
          </div>

          <!-- Chart Container -->
          <div class="flex-1 p-6">
            <div id="chart-container" class="w-full h-full"></div>
          </div>

          <!-- Trading Info Panel -->
          <div class="p-6 border-t border-gray-200" id="tradingInfoPanel">
            <div class="grid grid-cols-6 gap-6">
              <div>
                <div class="text-sm text-gray-500">24h High</div>
                <div class="text-lg font-semibold text-gray-900" id="high24h">₹0.00</div>
              </div>
              <div>
                <div class="text-sm text-gray-500">24h Low</div>
                <div class="text-lg font-semibold text-gray-900" id="low24h">₹0.00</div>
              </div>
              <div>
                <div class="text-sm text-gray-500">Volume</div>
                <div class="text-lg font-semibold text-gray-900" id="volume">₹0.00</div>
              </div>
              <div>
                <div class="text-sm text-gray-500">Market Cap</div>
                <div class="text-lg font-semibold text-gray-900" id="marketCapCoin">N/A</div>
              </div>
              <div>
                <div class="text-sm text-gray-500">Circulating Supply</div>
                <div class="text-lg font-semibold text-gray-900" id="circulatingSupply">N/A</div>
              </div>
              <div>
                <div class="text-sm text-gray-500">Max Supply</div>
                <div class="text-lg font-semibold text-gray-900" id="maxSupply">N/A</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Panel - Order Book & Trades -->
        <div class="w-80 bg-white border-l border-gray-200 flex flex-col shadow-lg">
          <!-- Order Book -->
          <div class="flex-1 border-b border-gray-200 p-4 overflow-y-auto custom-scrollbar">
            <h3 class="font-semibold text-gray-900 mb-3 select-none">Order Book</h3>
            <div class="mb-4">
              <div class="text-xs text-gray-500 mb-2">Sell Orders</div>
              <div id="orderBookSell" class="space-y-1"></div>
            </div>
            <div class="py-2 text-center border-y border-gray-200 mb-4">
              <div class="text-lg font-bold text-green-600" id="orderBookCurrentPrice">₹0.00</div>
              <div class="text-xs text-gray-500">Current Price</div>
            </div>
            <div>
              <div class="text-xs text-gray-500 mb-2">Buy Orders</div>
              <div id="orderBookBuy" class="space-y-1"></div>
            </div>
          </div>

          <!-- Recent Trades -->
          <div class="flex-1 p-4 overflow-y-auto custom-scrollbar">
            <h3 class="font-semibold text-gray-900 mb-3 select-none">Recent Trades</h3>
            <div id="recentTrades" class="space-y-2"></div>
          </div>

          <!-- Quick Trade Buttons -->
          <div class="p-4 border-t border-gray-200">
            <div class="grid grid-cols-2 gap-3">
              <button
                class="py-2 px-4 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors !rounded-button whitespace-nowrap"
                id="btn-buy"
              >
                Buy <?= htmlspecialchars($selectedStock) ?>
              </button>
              <button
                class="py-2 px-4 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors !rounded-button whitespace-nowrap"
                id="btn-sell"
              >
                Sell <?= htmlspecialchars($selectedStock) ?>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
    </div>

    <!-- TradingView Widget JS -->
    <script src="https://s3.tradingview.com/tv.js"></script>
    <script>
        const chartContainerId = "chart-container";
        let currentSymbol = "<?= htmlspecialchars($selectedStock) ?>";
        let selectedTimeframe = "24H";
        
        // Load BSE symbols mapping
        let bseSymbols = {};
        
        // Fetch BSE symbols mapping
        async function loadBseSymbols() {
            try {
                const response = await fetch('bse_symbols.json');
                if (response.ok) {
                    bseSymbols = await response.json();
                    console.log('BSE symbols loaded successfully');
                } else {
                    console.error('Failed to load BSE symbols');
                }
            } catch (error) {
                console.error('Error loading BSE symbols:', error);
            }
        }
        
        // Call this function when the page loads
        loadBseSymbols();
        
        function tvFormat(sym) {
            // Check if we have a mapping for this company name
            if (bseSymbols[sym]) {
                return "BSE:" + bseSymbols[sym];
            }
            
            // Fallback to direct symbol if it looks like a valid stock symbol
            if (/^[A-Z0-9.]+$/.test(sym)) {
                return "BSE:" + sym;
            }
            
            return sym;
        }
        
        const timeframeMap = {
            "1H": "60",
            "24H": "D",
            "7D": "W",
            "30D": "M",
            "1Y": "3M",
        };
        
        // Show tradingview chart
        function showChart(symbol, timeframe = "24H") {
            currentSymbol = symbol;
            selectedTimeframe = timeframe;
            const interval = timeframeMap[timeframe] || "D";
            
            document.getElementById(chartContainerId).innerHTML = '';
            new TradingView.widget({
                autosize: true,
                symbol: tvFormat(symbol),
                interval: interval,
                timezone: "Asia/Kolkata",
                theme: "light",
                style: "1",
                locale: "en",
                toolbar_bg: "#f1f3f6",
                enable_publishing: false,
                hide_side_toolbar: false,
                allow_symbol_change: true,
                container_id: chartContainerId,
                studies: ["RSI@tv-basicstudies", "MASimple@tv-basicstudies", "MACD@tv-basicstudies"],
                show_popup_button: true,
                popup_width: "1000",
                popup_height: "650",
                hide_volume: false,
                withdateranges: true,
                save_image: true,
                details: true,
                hotlist: true,
                calendar: true,
                width: "100%",
                height: "100%"
            });
            highlightActiveWatchlist(symbol);
            // Update trading info panel with stock data
            updateTradingInfoPanel(symbol);
            // Update document title with stock name
            document.title = symbol + " - Stock Chart";
            
            // Get instrument key for the symbol (if available)
            const instrumentKey = getInstrumentKeyForSymbol(symbol);
            // Get live price
            getLivePrice(symbol, instrumentKey);
        }
        
        // Helper function to get instrument key for a symbol
        function getInstrumentKeyForSymbol(symbol) {
            // Try to find the instrument key from the watchlist items
            const watchlistItems = document.querySelectorAll('#watchlist li');
            for (const item of watchlistItems) {
                const link = item.querySelector('a');
                if (link && link.textContent.trim() === symbol) {
                    return item.dataset.instrumentKey || null;
                }
            }
            return null;
        }
        
        // Function to update the trading info panel
function updateTradingInfoPanel(symbol, data = null) {
    // If no data provided, use simulated data
    if (!data) {
        const basePrice = Math.random() * 1000 + 5000;
        data = {
            high24h: (basePrice * 1.05).toFixed(2),
            low24h: (basePrice * 0.95).toFixed(2),
            volume: (basePrice * 10000).toFixed(2),
            marketCap: (basePrice * 1000000).toFixed(2),
            circulatingSupply: (Math.random() * 1000 + 5000).toFixed(2) + 'M',
            maxSupply: (Math.random() * 2000 + 10000).toFixed(2) + 'M'
        };
    }
    
    // Format large numbers
    const formatLargeNumber = (num) => {
        if (typeof num === 'string' && (num.includes('M') || num.includes('B'))) {
            return num; // Already formatted
        }
        
        num = parseFloat(num);
        if (num >= 1000000000) {
            return (num / 1000000000).toFixed(2) + 'B';
        } else if (num >= 1000000) {
            return (num / 1000000).toFixed(2) + 'M';
        } else if (num >= 1000) {
            return (num / 1000).toFixed(2) + 'K';
        }
        return num.toFixed(2);
    };
    
    // Update the trading info panel
    document.getElementById('high24h').textContent = '₹' + data.high24h;
    document.getElementById('low24h').textContent = '₹' + data.low24h;
    document.getElementById('volume').textContent = '₹' + formatLargeNumber(data.volume);
    document.getElementById('marketCapCoin').textContent = '₹' + formatLargeNumber(data.marketCap);
    document.getElementById('circulatingSupply').textContent = data.circulatingSupply;
    document.getElementById('maxSupply').textContent = data.maxSupply;
}
        
        // Function to fetch stock data
        async function fetchStockData(symbol) {
            // This is a mock function that would normally fetch data from an API
            // In a real implementation, you would call your backend API here
            const basePrice = Math.random() * 1000 + 5000;
            return {
                high24h: (basePrice * 1.05).toFixed(2),
                low24h: (basePrice * 0.95).toFixed(2),
                volume: (basePrice * 10000).toFixed(2),
                marketCap: (basePrice * 1000000).toFixed(2),
                circulatingSupply: (Math.random() * 1000 + 5000).toFixed(2) + 'M',
                maxSupply: (Math.random() * 2000 + 10000).toFixed(2) + 'M'
            };
        }
        
        // Function to fetch all coins (simulated)
        function fetchAllCoins() {
            return new Promise((resolve) => {
                // In a real app, fetch this from an API
                setTimeout(() => {
                    const coins = [];
                    // Use the watchlist items to create the coins array
                    document.querySelectorAll('.watchlist-item').forEach(item => {
                        const symbol = item.getAttribute('data-symbol');
                        const price = item.querySelector('.coin-price').textContent;
                        coins.push({
                            symbol: symbol,
                            name: symbol,
                            price: price,
                            change: (Math.random() * 10 - 5).toFixed(2)
                        });
                    });
                    resolve(coins);
                }, 500);
            });
        }
        
        // Function to fetch USD to INR rate (simulated)
        function fetchUsdToInr() {
            return new Promise((resolve) => {
                // In a real app, fetch this from an API
                setTimeout(() => {
                    const rate = 75 + Math.random() * 5;
                    resolve(rate);
                }, 500);
            });
        }
        
        // Function to fetch world market data (simulated)
        function fetchWorldMarketData() {
            updateWorldMarketData();
        }
        
        // Function to get live price
function getLivePrice(symbol, instrumentKey) {
    // If we don't have an instrument key, try to get it
    if (!instrumentKey) {
        // This is a simplified approach - in a real app, you'd have a proper API
        console.log('No instrument key provided, using symbol only');
    }
    
    // Make AJAX request to get price
    fetch('index.php?get_price=1&symbol=' + encodeURIComponent(symbol))
        .then(response => response.json())
        .then(data => {
            if (data && data.price) {
                // Update current price display
                const currentPriceElement = document.getElementById('currentPrice');
                if (currentPriceElement) {
                    currentPriceElement.textContent = '₹' + data.price;
                }
                
                // Update order book current price
                const orderBookCurrentPrice = document.getElementById('orderBookCurrentPrice');
                if (orderBookCurrentPrice) {
                    orderBookCurrentPrice.textContent = '₹' + data.price;
                }
                
                // Also update the price in the watchlist
                const watchlistItem = document.querySelector(`.watchlist-item[data-symbol="${symbol}"] .coin-price`);
                if (watchlistItem) {
                    watchlistItem.textContent = '₹' + data.price;
                }
                
                // Update price change (simulated)
                const priceChange = document.getElementById('priceChange');
                if (priceChange) {
                    const changePercent = (Math.random() * 5 - 2.5).toFixed(2);
                    const isPositive = parseFloat(changePercent) >= 0;
                    priceChange.textContent = (isPositive ? '+' : '') + changePercent + '%';
                    priceChange.className = `text-lg ${isPositive ? 'text-green-600' : 'text-red-600'}`;
                }
                
                // Update trading info panel
                updateTradingInfoPanel(symbol, {
                    high24h: (parseFloat(data.price) * 1.05).toFixed(2),
                    low24h: (parseFloat(data.price) * 0.95).toFixed(2),
                    volume: (parseFloat(data.price) * 10000).toFixed(2),
                    marketCap: (parseFloat(data.price) * 1000000).toFixed(2),
                    circulatingSupply: (Math.random() * 1000 + 5000).toFixed(2) + 'M',
                    maxSupply: (Math.random() * 2000 + 10000).toFixed(2) + 'M'
                });
                
                // Update document title with stock name and price
                document.title = symbol + ' - ₹' + data.price + ' - Stock Chart';
                
                // Update order book and recent trades
                updateOrderBook();
                updateRecentTrades();
            }
            
            // Set up periodic refresh of price data (every 10 seconds)
            setTimeout(() => {
                getLivePrice(symbol, instrumentKey);
            }, 10000);
        })
        .catch(error => {
            console.error('Error fetching price:', error);
            
            // Try again after 30 seconds if there was an error
            setTimeout(() => {
                getLivePrice(symbol, instrumentKey);
            }, 30000);
        });
}

// Function to update coin prices in watchlist
function updateCoinPrices() {
    document.querySelectorAll('.watchlist-item').forEach(item => {
        const symbol = item.getAttribute('data-symbol');
        const instrumentKey = item.getAttribute('data-instrument-key');
        
        if (symbol && instrumentKey) {
            fetch('index.php?get_price=1&symbol=' + encodeURIComponent(symbol))
                .then(response => response.json())
                .then(data => {
                    if (data && data.price) {
                        const priceElement = item.querySelector('.coin-price');
                        if (priceElement) {
                            priceElement.textContent = '₹' + data.price;
                        }
                    }
                })
                .catch(error => {
                    console.error('Error updating coin price:', error);
                });
        }
    });
}

// Function to render watchlist
function renderWatchlist() {
    // This function is not needed as the watchlist is rendered server-side with PHP
    // But we'll keep it for consistency with cry.html
    loadWatchlistData();
}

// Function to load watchlist data
function loadWatchlistData() {
    const watchlistItems = document.querySelectorAll('.watchlist-item');
    watchlistItems.forEach(item => {
        const symbol = item.getAttribute('data-symbol');
        
        // Add click event to watchlist items
        item.addEventListener('click', function(e) {
            // Prevent default only if clicking on the div, not on buttons inside it
            if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'INPUT' && !e.target.closest('form')) {
                e.preventDefault();
                
                // Remove active class from all items
                watchlistItems.forEach(i => i.classList.remove('bg-blue-50', 'border-blue-200'));
                // Add active class to clicked item
                this.classList.add('bg-blue-50', 'border-blue-200');
                
                // Update selected coin
                const symbol = this.getAttribute('data-symbol');
                const instrumentKey = this.getAttribute('data-instrument-key');
                
                // Update UI
                document.getElementById('selectedCoin').textContent = symbol;
                document.getElementById('btn-buy').textContent = `Buy ${symbol}`;
                document.getElementById('btn-sell').textContent = `Sell ${symbol}`;
                
                // Show chart
                showChart(symbol);
                
                // Get live price
                getLivePrice(symbol, instrumentKey);
                
                // Update URL without reloading page
                const url = new URL(window.location.href);
                url.searchParams.set('symbol', symbol);
                window.history.pushState({}, '', url);
            }
        });
    });
}
        // Highlight active in sidebar
        function highlightActiveWatchlist(symbol) {
            document.querySelectorAll('#watchlist li').forEach(li => {
                let a = li.querySelector('a');
                if (!a) return;
                if (a.textContent.trim() === symbol) li.classList.add('active');
                else li.classList.remove('active');
            });
        }
        // Autocomplete
        async function searchStock() {
            const input = document.getElementById('stock_name'), query = input.value.trim();
            const suggestionsBox = document.getElementById('suggestions');
            if (query.length < 1) return suggestionsBox.innerHTML = '';
            try {
                const response = await fetch('suggest.php?q=' + encodeURIComponent(query));
                if (!response.ok) throw new Error('Network bad');
                const data = await response.json();
                suggestionsBox.innerHTML = '';
                data.forEach(stock => {
                    const div = document.createElement('div');
                    div.className = 'p-3 hover:bg-gray-100 cursor-pointer border-b border-gray-100 last:border-0';
                    div.innerHTML = `
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-gray-400 rounded-full flex items-center justify-center">
                                <i class="ri-currency-line text-white text-sm"></i>
                            </div>
                            <div>
                                <div class="font-medium text-gray-900">${stock.text ? stock.text.split(' - ')[0] : stock.split(' - ')[0]}</div>
                                <div class="text-xs text-gray-500">${stock.text ? stock.text.split(' - ')[1] : stock.split(' - ')[1] || ''}</div>
                            </div>
                        </div>
                    `;
                    div.onclick = () => {
                        // Keep original behavior for input value
                        input.value = stock.text ? stock.text.split(' - ')[0] : stock.split(' - ')[0];
                        suggestionsBox.innerHTML = '';
                        
                        // Get the BSE symbol for chart display
                        const symbol = stock.text ? stock.text.split(' - ')[0] : stock.split(' - ')[0];
                        
                        // Show chart with BSE symbol
                        showChart(symbol, selectedTimeframe);
                        
                        // Update URL
                        history.replaceState(null, '', '?symbol=' + encodeURIComponent(symbol));
                        
                        // Update selected stock display
                        document.getElementById('selectedCoin').textContent = symbol;
                    };
                    suggestionsBox.appendChild(div);
                });
            } catch(e) { suggestionsBox.innerHTML = ''; }
        }
        // Initialize chart
        showChart(currentSymbol);

        function setupTimeframeButtons() {
            const buttons = document.querySelectorAll('.timeframe-btn');
            buttons.forEach(btn => {
                btn.addEventListener('click', () => {
                    buttons.forEach(b => {
                        b.classList.remove('bg-primary', 'text-white');
                        b.classList.add('text-gray-600', 'bg-gray-100');
                    });
                    btn.classList.remove('text-gray-600', 'bg-gray-100');
                    btn.classList.add('bg-primary', 'text-white');
                    selectedTimeframe = btn.dataset.timeframe;
                    showChart(currentSymbol, selectedTimeframe);
                });
            });
        }
        
        document.addEventListener('DOMContentLoaded', async function () {
            // Load BSE symbols first
            await loadBseSymbols();
            
            // Watchlist: intercept click for chart
            document.querySelectorAll('.watchlist-item').forEach(item => {
                item.addEventListener('click', ev => {
                    // Prevent default only if clicking on the div, not on buttons inside it
                    if (ev.target.tagName !== 'BUTTON' && ev.target.tagName !== 'INPUT' && !ev.target.closest('form')) {
                        ev.preventDefault();
                        let symbol = item.dataset.symbol;
                        let instrumentKey = item.dataset.instrumentKey || null;
                        
                        // Highlight active item
                        document.querySelectorAll('.watchlist-item').forEach(i => i.classList.remove('bg-blue-50', 'border-blue-200'));
                        item.classList.add('bg-blue-50', 'border-blue-200');
                        
                        // Update selected stock
                        document.getElementById('selectedCoin').textContent = symbol;
                        
                        // Show chart
                        showChart(symbol, selectedTimeframe);
                        
                        // Get live price directly (in addition to the call in showChart)
                        if (instrumentKey) {
                            getLivePrice(symbol, instrumentKey);
                        }
                        
                        // Update order book and recent trades
                        updateOrderBook();
                        updateRecentTrades();
                        
                        // Update URL
                        history.replaceState(null, '', '?symbol=' + encodeURIComponent(symbol));
                    }
                });
            });
            
            // Setup timeframe buttons
            setupTimeframeButtons();
            
            // Buy/Sell demonstration events
            document.getElementById('btn-buy').onclick = () =>
                alert('Buy order for ' + currentSymbol + ' (demo feature)');
            document.getElementById('btn-sell').onclick = () =>
                alert('Sell order for ' + currentSymbol + ' (demo feature)');
            
            // Initialize market overview
            updateMarketOverview();
            
            // Initialize order book and recent trades
            updateOrderBook();
            updateRecentTrades();
        });
        // Close suggestions on outside click
        document.addEventListener('click', e => {
            const suggestionsDiv = document.getElementById('suggestions');
            const searchForm = document.getElementById('search-form');
            if (!searchForm.contains(e.target) && !suggestionsDiv.contains(e.target))
                suggestionsDiv.innerHTML = '';
        });
        
        // Function to update market overview with simulated data
        function updateMarketOverview() {
            document.getElementById('marketCap').textContent = '₹' + (Math.random() * 10000 + 20000).toFixed(2) + 'T';
            document.getElementById('marketCapChange').textContent = '+' + (Math.random() * 5).toFixed(2) + '%';
            
            document.getElementById('volume24h').textContent = '₹' + (Math.random() * 1000 + 500).toFixed(2) + 'B';
            document.getElementById('volume24hChange').textContent = '-' + (Math.random() * 3).toFixed(2) + '%';
            
            document.getElementById('btcDominance').textContent = (Math.random() * 10 + 60).toFixed(1) + '%';
            document.getElementById('btcDominanceChange').textContent = '+' + (Math.random() * 2).toFixed(2) + '%';
            
            const sentiments = ['Fear', 'Neutral', 'Greed', 'Extreme Greed'];
            const sentiment = sentiments[Math.floor(Math.random() * sentiments.length)];
            document.getElementById('marketSentiment').textContent = sentiment;
            document.getElementById('fearGreedIndex').textContent = 'Fear & Greed: ' + Math.floor(Math.random() * 100);
            
            // Update world market data
            updateWorldMarketData();
        }
        
        // Function to update world market data
        function updateWorldMarketData() {
            const worldMarketList = document.getElementById('worldMarketList');
            worldMarketList.innerHTML = '';
            
            // Sample market data - in a real app, fetch this from an API
            const markets = [
                { name: 'S&P 500', value: (Math.random() * 1000 + 4000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'NASDAQ', value: (Math.random() * 2000 + 13000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'DOW JONES', value: (Math.random() * 2000 + 33000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'NIFTY 50', value: (Math.random() * 1000 + 19000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'BSE SENSEX', value: (Math.random() * 3000 + 65000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'FTSE 100', value: (Math.random() * 500 + 7000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'DAX', value: (Math.random() * 1000 + 15000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) },
                { name: 'NIKKEI 225', value: (Math.random() * 2000 + 30000).toFixed(2), change: (Math.random() * 4 - 2).toFixed(2) }
            ];
            
            markets.forEach(market => {
                const isPositive = parseFloat(market.change) >= 0;
                const div = document.createElement('div');
                div.className = 'flex justify-between items-center py-2 border-b border-gray-100 last:border-0';
                div.innerHTML = `
                    <span class="text-gray-900 font-medium">${market.name}</span>
                    <div class="flex items-center gap-2">
                        <span class="text-gray-900">${market.value}</span>
                        <span class="${isPositive ? 'text-green-600' : 'text-red-600'}">
                            ${isPositive ? '+' : ''}${market.change}%
                        </span>
                    </div>
                `;
                worldMarketList.appendChild(div);
            });
            
            // Set up refresh timer
            setTimeout(updateWorldMarketData, 60000); // Update every minute
        }
        
        // Function to update order book with simulated data
        function updateOrderBook() {
            const sellContainer = document.getElementById('orderBookSell');
            const buyContainer = document.getElementById('orderBookBuy');
            const currentPrice = document.getElementById('orderBookCurrentPrice');
            
            if (!sellContainer || !buyContainer || !currentPrice) return;
            
            // Clear containers
            sellContainer.innerHTML = '';
            buyContainer.innerHTML = '';
            
            // Set current price
            const price = parseFloat(document.getElementById('currentPrice').textContent.replace('₹', '')) || 1000;
            currentPrice.textContent = '₹' + price.toFixed(2);
            
            // Generate sell orders
            for (let i = 0; i < 8; i++) {
                const sellPrice = price + (i + 1) * (Math.random() * 10 + 5);
                const volume = Math.random() * 100 + 10;
                const div = document.createElement('div');
                div.className = 'flex justify-between text-sm py-1';
                div.innerHTML = `
                    <span class="text-red-600">₹${sellPrice.toFixed(2)}</span>
                    <span class="text-gray-600">${volume.toFixed(2)}</span>
                    <span class="text-gray-500">₹${(sellPrice * volume).toFixed(2)}</span>
                `;
                sellContainer.appendChild(div);
            }
            
            // Generate buy orders
            for (let i = 0; i < 8; i++) {
                const buyPrice = price - (i + 1) * (Math.random() * 10 + 5);
                const volume = Math.random() * 100 + 10;
                const div = document.createElement('div');
                div.className = 'flex justify-between text-sm py-1';
                div.innerHTML = `
                    <span class="text-green-600">₹${buyPrice.toFixed(2)}</span>
                    <span class="text-gray-600">${volume.toFixed(2)}</span>
                    <span class="text-gray-500">₹${(buyPrice * volume).toFixed(2)}</span>
                `;
                buyContainer.appendChild(div);
            }
            
            // Set up refresh timer for order book
            setTimeout(updateOrderBook, 15000); // Update every 15 seconds
        }
        
        // Function to update recent trades with simulated data
        function updateRecentTrades() {
            const container = document.getElementById('recentTrades');
            container.innerHTML = '';
            
            const price = parseFloat(document.getElementById('currentPrice').textContent.replace('₹', '')) || 1000;
            
            // Generate recent trades
            for (let i = 0; i < 10; i++) {
                const tradePrice = price + (Math.random() * 20 - 10);
                const volume = Math.random() * 50 + 5;
                const isBuy = Math.random() > 0.5;
                const time = new Date();
                time.setMinutes(time.getMinutes() - i * 2);
                
                const div = document.createElement('div');
                div.className = 'flex justify-between items-center text-sm py-2 border-b border-gray-100 last:border-0';
                div.innerHTML = `
                    <span class="${isBuy ? 'text-green-600' : 'text-red-600'}">${isBuy ? 'Buy' : 'Sell'}</span>
                    <span class="text-gray-900">₹${tradePrice.toFixed(2)}</span>
                    <span class="text-gray-600">${volume.toFixed(2)}</span>
                    <span class="text-gray-500 text-xs">${time.toLocaleTimeString()}</span>
                `;
                container.appendChild(div);
            }
        }
    </script>
</body>
</html>
