<?php
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['username'] ?? 'User';

// Include database configuration
require_once 'db_config.php';

// Initialize API error variables
$apiError = false;
$errorMessage = '';

// Initialize filter variables
$exchangeFilter = $_GET['exchange'] ?? 'all';
$sectorFilter = $_GET['sector'] ?? 'all';
$priceMinFilter = $_GET['price_min'] ?? '';
$priceMaxFilter = $_GET['price_max'] ?? '';
$marketCapFilter = $_GET['market_cap'] ?? 'all';
$peRatioMinFilter = $_GET['pe_min'] ?? '';
$peRatioMaxFilter = $_GET['pe_max'] ?? '';
$dividendYieldFilter = $_GET['dividend_yield'] ?? 'all';

// Define available exchanges and sectors
$exchanges = ['NSE', 'BSE', 'NYSE', 'NASDAQ'];
$sectors = ['Technology', 'Healthcare', 'Finance', 'Consumer Goods', 'Energy', 'Utilities', 'Real Estate'];
$marketCapOptions = ['all' => 'All', 'small' => 'Small Cap (< ₹5,000 Cr)', 'mid' => 'Mid Cap (₹5,000 - ₹20,000 Cr)', 'large' => 'Large Cap (> ₹20,000 Cr)'];
$dividendYieldOptions = ['all' => 'All', 'low' => '< 1%', 'medium' => '1% - 3%', 'high' => '> 3%'];

// Yahoo Finance API key
$apiKey = "61ee1c4518msh5d5083b2d788379p18c056jsn4fca2f1bb54c";

// Default stock symbols to fetch if no filters are applied
$defaultSymbols = [
    'RELIANCE.NS', 'TCS.NS', 'HDFCBANK.NS', 'INFY.NS', 'AAPL', 'MSFT', 'JNJ', 'PG', 'SUNPHARMA.BO', 'TATASTEEL.BO',
    'AMZN', 'GOOGL', 'META', 'TSLA', 'V', 'JPM', 'UNH', 'HD', 'BAC', 'PFE'
];

// Build query based on filters
$querySymbols = $defaultSymbols;

// If exchange filter is applied, filter symbols
if ($exchangeFilter !== 'all') {
    $exchangeSuffixMap = [
        'NSE' => '.NS',
        'BSE' => '.BO',
        'NYSE' => '',
        'NASDAQ' => ''
    ];
    
    $suffix = $exchangeSuffixMap[$exchangeFilter] ?? '';
    if ($suffix) {
        $querySymbols = array_filter($defaultSymbols, function($symbol) use ($suffix) {
            return strpos($symbol, $suffix) !== false;
        });
    } else {
        // For NYSE and NASDAQ, exclude symbols with .NS and .BO
        $querySymbols = array_filter($defaultSymbols, function($symbol) {
            return strpos($symbol, '.NS') === false && strpos($symbol, '.BO') === false;
        });
    }
}

// Fetch stock data from Yahoo Finance API
$stocks = [];
$symbolsString = implode(',', $querySymbols);

// Initialize loading state
$isLoading = true;

// Initialize cURL session
$ch = curl_init();
$url = "https://query1.finance.yahoo.com/v7/finance/quote?symbols={$symbolsString}";

curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-RapidAPI-Key: {$apiKey}",
    "X-RapidAPI-Host: yahoo-finance15.p.rapidapi.com"
]);

// Execute the API request
$response = curl_exec($ch);
$curlError = curl_error($ch);

// Process the response data
$apiError = false;
$errorMessage = '';
$isLoading = false;

// Check for cURL errors
if (curl_errno($ch)) {
    $apiError = true;
    $errorMessage = 'API Connection Error: ' . $curlError;
}

curl_close($ch);

// Decode the JSON response
$data = json_decode($response, true);

// Check for API errors or empty response
if (!$apiError && !$data) {
    $apiError = true;
    $errorMessage = 'API Error: Unable to parse response. Please try again later.';
} elseif (!$apiError && (!isset($data['quoteResponse']) || isset($data['quoteResponse']['error']))) {
    $apiError = true;
    $errorMessage = isset($data['quoteResponse']['error']['description']) ? 
                    'API Error: ' . $data['quoteResponse']['error']['description'] : 
                    'API Error: Unable to fetch stock data. Please check your API key or try again later.';
} elseif (!$apiError && empty($data['quoteResponse']['result'])) {
    $apiError = true;
    $errorMessage = 'No stock data found for the selected filters. Try different filter criteria or check your API connection.';
} else {
    // Successfully received data
    foreach ($data['quoteResponse']['result'] as $stock) {
        // Determine exchange based on symbol suffix
        $exchange = 'NYSE'; // Default
        if (strpos($stock['symbol'], '.NS') !== false) {
            $exchange = 'NSE';
        } elseif (strpos($stock['symbol'], '.BO') !== false) {
            $exchange = 'BSE';
        } elseif (in_array($stock['fullExchangeName'] ?? '', ['NasdaqGS', 'NasdaqCM', 'Nasdaq'])) {
            $exchange = 'NASDAQ';
        }
        
        // Determine sector (Yahoo Finance doesn't always provide this, so we'll use a mapping or default)
        $sectorMap = [
            'AAPL' => 'Technology',
            'MSFT' => 'Technology',
            'GOOGL' => 'Technology',
            'AMZN' => 'Consumer Goods',
            'META' => 'Technology',
            'TSLA' => 'Consumer Goods',
            'JNJ' => 'Healthcare',
            'PG' => 'Consumer Goods',
            'V' => 'Finance',
            'JPM' => 'Finance',
            'UNH' => 'Healthcare',
            'HD' => 'Consumer Goods',
            'BAC' => 'Finance',
            'PFE' => 'Healthcare',
            'RELIANCE.NS' => 'Energy',
            'TCS.NS' => 'Technology',
            'HDFCBANK.NS' => 'Finance',
            'INFY.NS' => 'Technology',
            'SUNPHARMA.BO' => 'Healthcare',
            'TATASTEEL.BO' => 'Energy'
        ];
        
        $sector = $sectorMap[$stock['symbol']] ?? 'Other';
        
        // Convert market cap from raw value to crores (1 crore = 10 million)
        $marketCap = isset($stock['marketCap']) ? round($stock['marketCap'] / 10000000, 2) : 0;
        
        // Calculate P/E ratio if not provided
        $peRatio = isset($stock['trailingPE']) ? $stock['trailingPE'] : 
                  (isset($stock['regularMarketPrice']) && isset($stock['epsTrailingTwelveMonths']) && $stock['epsTrailingTwelveMonths'] > 0 ? 
                   $stock['regularMarketPrice'] / $stock['epsTrailingTwelveMonths'] : 0);
        
        // Get dividend yield
        $dividendYield = isset($stock['dividendYield']) ? $stock['dividendYield'] * 100 : 0;
        
        $stocks[] = [
            'symbol' => str_replace(['.NS', '.BO'], '', $stock['symbol']),  // Clean symbol for display
            'name' => $stock['longName'] ?? $stock['shortName'] ?? $stock['symbol'],
            'exchange' => $exchange,
            'sector' => $sector,
            'price' => $stock['regularMarketPrice'] ?? 0,
            'change' => $stock['regularMarketChangePercent'] ?? 0,
            'market_cap' => $marketCap,
            'pe_ratio' => $peRatio,
            'dividend_yield' => $dividendYield
        ];
    }
}
// Apply filters to the fetched stocks
$filteredStocks = array_filter($stocks, function($stock) use (
    $exchangeFilter, $sectorFilter, $priceMinFilter, $priceMaxFilter,
    $marketCapFilter, $peRatioMinFilter, $peRatioMaxFilter, $dividendYieldFilter
) {
    // Exchange filter (already applied in the API query for efficiency, but double-check)
    if ($exchangeFilter !== 'all' && $stock['exchange'] !== $exchangeFilter) {
        return false;
    }
    
    // Sector filter
    if ($sectorFilter !== 'all' && $stock['sector'] !== $sectorFilter) {
        return false;
    }
    
    // Price range filter
    if ($priceMinFilter !== '' && $stock['price'] < floatval($priceMinFilter)) {
        return false;
    }
    if ($priceMaxFilter !== '' && $stock['price'] > floatval($priceMaxFilter)) {
        return false;
    }
    
    // Market cap filter (in crores)
    if ($marketCapFilter !== 'all') {
        if ($marketCapFilter === 'small' && $stock['market_cap'] >= 5000) {
            return false;
        } else if ($marketCapFilter === 'mid' && ($stock['market_cap'] < 5000 || $stock['market_cap'] >= 20000)) {
            return false;
        } else if ($marketCapFilter === 'large' && $stock['market_cap'] < 20000) {
            return false;
        }
    }
    
    // P/E ratio filter
    if ($peRatioMinFilter !== '' && $stock['pe_ratio'] < floatval($peRatioMinFilter)) {
        return false;
    }
    if ($peRatioMaxFilter !== '' && $stock['pe_ratio'] > floatval($peRatioMaxFilter)) {
        return false;
    }
    
    // Dividend yield filter
    if ($dividendYieldFilter !== 'all') {
        if ($dividendYieldFilter === 'low' && $stock['dividend_yield'] >= 1) {
            return false;
        } else if ($dividendYieldFilter === 'medium' && ($stock['dividend_yield'] < 1 || $stock['dividend_yield'] >= 3)) {
            return false;
        } else if ($dividendYieldFilter === 'high' && $stock['dividend_yield'] < 3) {
            return false;
        }
    }
    
    return true;
});

// Sort stocks by the selected criteria
$sortBy = $_GET['sort_by'] ?? 'market_cap';
$sortOrder = $_GET['sort_order'] ?? 'desc';

usort($filteredStocks, function($a, $b) use ($sortBy, $sortOrder) {
    if ($sortOrder === 'asc') {
        return $a[$sortBy] <=> $b[$sortBy];
    } else {
        return $b[$sortBy] <=> $a[$sortBy];
    }
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stock Screener - SHAR Trading</title>
  
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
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
          animation: {
            'spin-slow': 'spin 2s linear infinite',
          }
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
    
    /* Loading animation */
    .loader {
      border-top-color: #3B82F6;
      -webkit-animation: spinner 1.5s linear infinite;
      animation: spinner 1.5s linear infinite;
    }
    
    @-webkit-keyframes spinner {
      0% { -webkit-transform: rotate(0deg); }
      100% { -webkit-transform: rotate(360deg); }
    }
    
    @keyframes spinner {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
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
      <h1 class="text-3xl font-bold text-gray-900">Stock Screener</h1>
      <p class="text-gray-600 mt-1">Filter and find stocks that match your investment criteria</p>
    </div>
    
    <!-- Search Box Section -->
    <div class="bg-white shadow-sm rounded-lg p-6 mb-8">
      <h2 class="text-xl font-semibold text-gray-900 mb-4">Search Stock</h2>
      <div class="relative">
        <form action="index.php" method="GET" class="space-y-4">
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <i class="ri-search-line text-gray-400"></i>
            </div>
            <input type="text" name="symbol" id="stock_search" placeholder="Enter stock symbol or name..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
          </div>
          <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
            <i class="ri-search-line mr-1"></i> Search Stock
          </button>
        </form>
      </div>
      <p class="text-sm text-gray-600 mt-2">
    <?php if ($apiError): ?>
      API error occurred. You can still search for stocks directly.
    <?php else: ?>
      Type at least 2 characters to see suggestions. Click on a suggestion to view stock details.
    <?php endif; ?>
  </p>
    </div>
    
    <!-- Filters Section -->
    <div class="bg-white shadow-sm rounded-lg p-6 mb-8">
      <h2 class="text-xl font-semibold text-gray-900 mb-4">Filters</h2>
      <form action="screeners.php" method="GET" id="filter-form" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
          <!-- Exchange Filter -->
          <div>
            <label for="exchange" class="block text-sm font-medium text-gray-700 mb-1">Exchange</label>
            <select id="exchange" name="exchange" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <option value="all" <?php echo $exchangeFilter === 'all' ? 'selected' : ''; ?>>All Exchanges</option>
              <?php foreach ($exchanges as $exchange): ?>
                <option value="<?php echo htmlspecialchars($exchange); ?>" <?php echo $exchangeFilter === $exchange ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($exchange); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <!-- Sector Filter -->
          <div>
            <label for="sector" class="block text-sm font-medium text-gray-700 mb-1">Sector</label>
            <select id="sector" name="sector" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <option value="all" <?php echo $sectorFilter === 'all' ? 'selected' : ''; ?>>All Sectors</option>
              <?php foreach ($sectors as $sector): ?>
                <option value="<?php echo htmlspecialchars($sector); ?>" <?php echo $sectorFilter === $sector ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($sector); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <!-- Price Range Filter -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Price Range (₹)</label>
            <div class="flex space-x-2">
              <input type="number" name="price_min" placeholder="Min" value="<?php echo htmlspecialchars($priceMinFilter); ?>" class="w-1/2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <input type="number" name="price_max" placeholder="Max" value="<?php echo htmlspecialchars($priceMaxFilter); ?>" class="w-1/2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
            </div>
          </div>
          
          <!-- Market Cap Filter -->
          <div>
            <label for="market_cap" class="block text-sm font-medium text-gray-700 mb-1">Market Cap</label>
            <select id="market_cap" name="market_cap" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <?php foreach ($marketCapOptions as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $marketCapFilter === $value ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <!-- P/E Ratio Filter -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">P/E Ratio</label>
            <div class="flex space-x-2">
              <input type="number" name="pe_min" placeholder="Min" value="<?php echo htmlspecialchars($peRatioMinFilter); ?>" class="w-1/2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <input type="number" name="pe_max" placeholder="Max" value="<?php echo htmlspecialchars($peRatioMaxFilter); ?>" class="w-1/2 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
            </div>
          </div>
          
          <!-- Dividend Yield Filter -->
          <div>
            <label for="dividend_yield" class="block text-sm font-medium text-gray-700 mb-1">Dividend Yield</label>
            <select id="dividend_yield" name="dividend_yield" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <?php foreach ($dividendYieldOptions as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $dividendYieldFilter === $value ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <!-- Sort Options -->
          <div>
            <label for="sort_by" class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
            <select id="sort_by" name="sort_by" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <option value="market_cap" <?php echo $sortBy === 'market_cap' ? 'selected' : ''; ?>>Market Cap</option>
              <option value="price" <?php echo $sortBy === 'price' ? 'selected' : ''; ?>>Price</option>
              <option value="pe_ratio" <?php echo $sortBy === 'pe_ratio' ? 'selected' : ''; ?>>P/E Ratio</option>
              <option value="dividend_yield" <?php echo $sortBy === 'dividend_yield' ? 'selected' : ''; ?>>Dividend Yield</option>
            </select>
          </div>
          
          <div>
            <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
            <select id="sort_order" name="sort_order" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
              <option value="desc" <?php echo $sortOrder === 'desc' ? 'selected' : ''; ?>>Descending</option>
              <option value="asc" <?php echo $sortOrder === 'asc' ? 'selected' : ''; ?>>Ascending</option>
            </select>
          </div>
        </div>
        
        <div class="flex space-x-4">
          <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
            <i class="ri-filter-line mr-1"></i> Apply Filters
          </button>
          <a href="screeners.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
            <i class="ri-refresh-line mr-1"></i> Reset Filters
          </a>
        </div>
      </form>
    </div>
    
    <!-- Results Section -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
        <h2 class="text-xl font-semibold text-gray-900">Results</h2>
        <?php if (!$apiError): ?>
          <span class="text-gray-500 text-sm"><?php echo count($filteredStocks); ?> stocks found</span>
        <?php endif; ?>
      </div>
      
      <!-- Loading Indicator -->
      <div id="loading-indicator" class="p-6 text-center" style="display: none;">
        <div class="loader mx-auto h-12 w-12 border-4 border-gray-200 rounded-full"></div>
        <p class="mt-4 text-gray-600">Loading stock data...</p>
      </div>
      
      <?php if ($apiError): ?>
        <div class="p-6 text-center text-red-500">
          <div class="mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <p class="text-lg font-medium"><?php echo htmlspecialchars($errorMessage); ?></p>
          <p class="mt-2 text-gray-600">Please try again later or adjust your search criteria.</p>
        </div>
      <?php elseif (empty($filteredStocks)): ?>
        <div class="p-6 text-center text-gray-500">
          No stocks match your filter criteria. Try adjusting your filters.
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Symbol</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exchange</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sector</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price (₹)</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Change</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Market Cap (Cr)</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">P/E Ratio</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dividend Yield</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <?php foreach ($filteredStocks as $stock): ?>
                <tr class="hover:bg-gray-50 cursor-pointer" data-symbol="<?php echo htmlspecialchars($stock['symbol']); ?>">
                  <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-primary"><?php echo htmlspecialchars($stock['symbol']); ?></td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($stock['name']); ?></td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($stock['exchange']); ?></td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($stock['sector']); ?></td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                    <?php 
                      // Display price with appropriate currency symbol based on exchange
                      $currencySymbol = in_array($stock['exchange'], ['NSE', 'BSE']) ? '₹' : '$';
                      echo $currencySymbol . number_format($stock['price'], 2); 
                    ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm <?php echo $stock['change'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                    <?php echo $stock['change'] >= 0 ? '+' : ''; ?><?php echo number_format($stock['change'], 2); ?>%
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    <?php 
                      // Display market cap with appropriate currency symbol based on exchange
                      $currencySymbol = in_array($stock['exchange'], ['NSE', 'BSE']) ? '₹' : '$';
                      echo $currencySymbol . number_format($stock['market_cap']); 
                    ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    <?php 
                      // Handle cases where P/E ratio might be 0 or invalid
                      echo $stock['pe_ratio'] > 0 ? number_format($stock['pe_ratio'], 2) : 'N/A'; 
                    ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    <?php 
                      // Handle cases where dividend yield might be 0 or invalid
                      echo $stock['dividend_yield'] > 0 ? number_format($stock['dividend_yield'], 2) . '%' : 'N/A'; 
                    ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <a href="index.php?symbol=<?php echo urlencode($stock['symbol']); ?>" class="text-primary hover:text-blue-700 font-medium">View</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
    
    <!-- Screener Tips Section -->
    <div class="mt-8 bg-white shadow-sm rounded-lg p-6">
      <h2 class="text-xl font-semibold text-gray-900 mb-4">Stock Screening Tips</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="bg-blue-50 p-4 rounded-lg">
          <h3 class="font-medium text-blue-800 mb-2">Value Investing</h3>
          <p class="text-sm text-blue-700">Look for stocks with low P/E ratios, high dividend yields, and strong fundamentals for potential value investments.</p>
        </div>
        <div class="bg-green-50 p-4 rounded-lg">
          <h3 class="font-medium text-green-800 mb-2">Growth Investing</h3>
          <p class="text-sm text-green-700">Focus on companies with high earnings growth rates, even if they have higher P/E ratios or don't pay dividends.</p>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
          <h3 class="font-medium text-purple-800 mb-2">Dividend Investing</h3>
          <p class="text-sm text-purple-700">Filter for stocks with consistent dividend payments and yields above 3% for income-focused portfolios.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="bg-white border-t border-gray-200 py-8 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center text-gray-500 text-sm">
        <p>&copy; <?php echo date('Y'); ?> SHAR Trading. All rights reserved.</p>
      </div>
    </div>
  </footer>

  <script>
    // Add any client-side JavaScript functionality here
    document.addEventListener('DOMContentLoaded', function() {
      // Example: Add click event to rows to navigate to stock details
      const stockRows = document.querySelectorAll('tbody tr');
      stockRows.forEach(row => {
        row.addEventListener('click', function(e) {
          // Don't trigger if clicking on the View link
          if (e.target.tagName.toLowerCase() === 'a') return;
          
          const symbol = this.querySelector('td:first-child').textContent;
          window.location.href = `index.php?symbol=${encodeURIComponent(symbol)}`;
        });
      });
    });
  </script>
<script>
  // Show loading indicator when form is submitted
  document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const loadingIndicator = document.getElementById('loading-indicator');
    const searchInput = document.getElementById('stock_search');
    
    if (filterForm && loadingIndicator) {
      filterForm.addEventListener('submit', function() {
        loadingIndicator.style.display = 'block';
      });
    }
    
    // Show loading indicator on page load if PHP variable is set
    <?php if ($isLoading): ?>
    if (loadingIndicator) {
      loadingIndicator.style.display = 'block';
    }
    <?php endif; ?>
    
    // Make table rows clickable
    const tableRows = document.querySelectorAll('table tbody tr');
    tableRows.forEach(row => {
      row.addEventListener('click', function() {
        const symbol = this.getAttribute('data-symbol');
        if (symbol) {
          window.location.href = 'index.php?symbol=' + symbol;
        }
      });
    });
    
    // Autocomplete for stock search
    if (searchInput) {
      // Create suggestions container
      const suggestionsContainer = document.createElement('div');
      suggestionsContainer.className = 'absolute z-10 w-full bg-white border border-gray-300 rounded-b-lg shadow-lg max-h-60 overflow-y-auto';
      suggestionsContainer.style.display = 'none';
      searchInput.parentNode.appendChild(suggestionsContainer);
      
      // Stock symbols and names for autocomplete
      const stockData = [
        <?php if (!$apiError && isset($stocks) && is_array($stocks)): ?>
          <?php foreach ($stocks as $stock): ?>
            { symbol: '<?php echo htmlspecialchars($stock['symbol']); ?>', name: '<?php echo htmlspecialchars($stock['name']); ?>' },
          <?php endforeach; ?>
        <?php endif; ?>
      ];
      
      // Handle input event
      searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        suggestionsContainer.innerHTML = '';
        
        if (query.length < 2) {
          suggestionsContainer.style.display = 'none';
          return;
        }
        
        const matches = stockData.filter(stock => 
          stock.symbol.toLowerCase().includes(query) || 
          stock.name.toLowerCase().includes(query)
        ).slice(0, 10); // Limit to 10 results
        
        if (matches.length > 0) {
          matches.forEach(stock => {
            const div = document.createElement('div');
            div.className = 'p-2 hover:bg-gray-100 cursor-pointer';
            div.innerHTML = `<strong>${stock.symbol}</strong> - ${stock.name}`;
            div.addEventListener('click', function() {
              searchInput.value = stock.symbol;
              suggestionsContainer.style.display = 'none';
              window.location.href = `index.php?symbol=${encodeURIComponent(stock.symbol)}`;
            });
            suggestionsContainer.appendChild(div);
          });
          suggestionsContainer.style.display = 'block';
        } else {
          suggestionsContainer.style.display = 'none';
        }
      });
      
      // Hide suggestions when clicking outside
      document.addEventListener('click', function(e) {
        if (e.target !== searchInput) {
          suggestionsContainer.style.display = 'none';
        }
      });
    }
  });
</script>
</body>
</html>