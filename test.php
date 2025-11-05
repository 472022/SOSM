<?php
session_start();

// --- WATCHLIST INITIALIZATION ---
if (!isset($_SESSION['watchlist']) || !is_array($_SESSION['watchlist'])) {
    $_SESSION['watchlist'] = [];
}

// --- ADD TO WATCHLIST ---
function addToWatchlist($symbol, $instrumentKey = '') {
    global $_SESSION;
    
    // Ensure watchlist is initialized
    if (!isset($_SESSION['watchlist']) || !is_array($_SESSION['watchlist'])) {
        $_SESSION['watchlist'] = [];
    }
    
    $symbol = strtoupper(trim($symbol));
    
    // Check if symbol already exists in watchlist
    $exists = false;
    foreach ($_SESSION['watchlist'] as $item) {
        if (isset($item['symbol']) && $item['symbol'] === $symbol) {
            $exists = true;
            break;
        }
    }
    
    // Add to watchlist if not exists
    if ($symbol !== '' && !$exists) {
        $_SESSION['watchlist'][] = [
            'symbol' => $symbol,
            'instrument_key' => $instrumentKey
        ];
    }
}

// --- REMOVE FROM WATCHLIST ---
function removeFromWatchlist($symbol) {
    global $_SESSION;
    
    // Ensure watchlist is initialized
    if (!isset($_SESSION['watchlist']) || !is_array($_SESSION['watchlist'])) {
        $_SESSION['watchlist'] = [];
        return;
    }
    
    $symbol = strtoupper(trim($symbol));
    foreach ($_SESSION['watchlist'] as $key => $item) {
        if (isset($item['symbol']) && $item['symbol'] === $symbol) {
            array_splice($_SESSION['watchlist'], $key, 1);
            break;
        }
    }
}

// Read the CSV file and convert it to JSON for search suggestions
$csvFile = 'complete.csv';
$jsonData = [];

// Load BSE symbols from JSON file
$bseSymbols = [];
if (file_exists('bse_symbols.json')) {
    $bseSymbolsJson = file_get_contents('bse_symbols.json');
    $bseSymbols = json_decode($bseSymbolsJson, true);
}

if (($handle = fopen($csvFile, 'r')) !== false) {
    // Skip header row
    fgetcsv($handle);
    
    while (($data = fgetcsv($handle)) !== false) {
        if (isset($data[0]) && isset($data[1]) && !empty($data[0]) && !empty($data[1])) {
            // Get correct symbol from BSE symbols if available, otherwise use first word
            $symbol = '';
            if (isset($bseSymbols[$data[0]])) {
                $symbol = $bseSymbols[$data[0]];
            } else {
                $nameParts = explode(' ', $data[0]);
                $symbol = $nameParts[0];
            }
            
            $jsonData[] = [
                'name' => $data[0],
                'symbol' => $symbol,
                'instrument_key' => $data[1]
            ];
        }
    }
    fclose($handle);
}

// Upstox API credentials
$accessToken = 'eyJ0eXAiOiJKV1QiLCJrZXlfaWQiOiJza192MS4wIiwiYWxnIjoiSFMyNTYifQ.eyJzdWIiOiI4SEEyQzQiLCJqdGkiOiI2ODk2Yzg3ZWUxYzg2NTY1NzcwZWE3NTAiLCJpc011bHRpQ2xpZW50IjpmYWxzZSwiaXNQbHVzUGxhbiI6ZmFsc2UsImlhdCI6MTc1NDcxMjE5MCwiaXNzIjoidWRhcGktZ2F0ZXdheS1zZXJ2aWNlIiwiZXhwIjoxNzU0Nzc2ODAwfQ.sY2V6djtzLxOBhaQRu_Ljzo0omHCKMaaqf8IlJXYCbI'; // Add your Upstox access token here

// Handle AJAX requests for search suggestions
if (isset($_GET['term'])) {
    $term = strtolower($_GET['term']);
    $suggestions = [];
    
    foreach ($jsonData as $item) {
        if (strpos(strtolower($item['name']), $term) !== false) {
            $suggestions[] = [
                'label' => $item['name'],
                'value' => $item['instrument_key'],
                'symbol' => $item['symbol']
            ];
            
            // Limit to 10 suggestions
            if (count($suggestions) >= 10) {
                break;
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($suggestions);
    exit;
}

// Handle AJAX requests for stock price
if (isset($_GET['instrument_key'])) {
    $instrumentKey = $_GET['instrument_key'];
    
    // Call Upstox API to get live price
    // This is a placeholder - you'll need to implement the actual API call
    $price = getLivePrice($instrumentKey, $accessToken);
    
    header('Content-Type: application/json');
    echo json_encode(['price' => $price]);
    exit;
}

// Function to get live price from Upstox API
function getLivePrice($instrumentKey, $accessToken) {
    // Implement the actual API call to Upstox using cURL
    $ch = curl_init();
    
    // Format the URL with the instrument key
    $url = "https://api.upstox.com/v2/market-data/ltp?instrument_key=" . urlencode($instrumentKey);
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    
    // Execute the request
    $response = curl_exec($ch);
    
    // Check for cURL errors
    if (curl_errno($ch)) {
        error_log('cURL Error: ' . curl_error($ch));
        curl_close($ch);
        return 'API Error';
    }
    
    curl_close($ch);
    
    // Decode the JSON response
    $data = json_decode($response, true);
    
    // Log the response for debugging
    error_log('Upstox API Response: ' . $response);
    
    // Extract and return the price from the response according to Upstox API structure
    if (isset($data['data'][$instrumentKey]['last_price'])) {
        return number_format($data['data'][$instrumentKey]['last_price'], 2);
    } elseif (isset($data['data']) && is_array($data['data'])) {
        // If the instrument key doesn't match exactly but we have data
        foreach ($data['data'] as $key => $value) {
            if (isset($value['last_price'])) {
                return number_format($value['last_price'], 2);
            }
        }
    }
    
    // Check for specific error codes
    if (isset($data['status']) && $data['status'] === 'error') {
        if (isset($data['errors'][0]['errorCode']) && $data['errors'][0]['errorCode'] === 'UDAPI100060') {
            error_log('API Error: Resource not found for instrument key: ' . $instrumentKey);
            return 'API Error';
        }
    }
    
    // If we couldn't find the price
    return 'N/A';
}

// --- HANDLE FORM/GETS ---
$selectedStock = '';
$livePriceOutput = '';
$errorOutput = '';

// Handle POST requests for watchlist management
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If deleting from watchlist
    if (!empty($_POST['delete_symbol'])) {
        removeFromWatchlist($_POST['delete_symbol']);
    }
    // If adding to watchlist
    else if (!empty($_POST['add_to_watchlist']) && !empty($_POST['symbol']) && !empty($_POST['instrument_key'])) {
        addToWatchlist($_POST['symbol'], $_POST['instrument_key']);
    }
}

// Get symbol from query parameter or default to TCS
$symbol = isset($_GET['symbol']) ? $_GET['symbol'] : 'BSE:TCS';
$selectedInstrumentKey = isset($_GET['instrument_key']) ? $_GET['instrument_key'] : '';

// Fetch prices for all watchlist items
$watchlistPrices = [];

// Ensure watchlist is initialized and is an array
if (isset($_SESSION['watchlist']) && is_array($_SESSION['watchlist'])) {
    error_log('Fetching prices for watchlist items: ' . count($_SESSION['watchlist']));
    foreach ($_SESSION['watchlist'] as $item) {
        if (is_array($item) && isset($item['symbol'])) {
            if (isset($item['instrument_key']) && !empty($item['instrument_key'])) {
                error_log('Fetching price for ' . $item['symbol'] . ' with key ' . $item['instrument_key']);
                $price = getLivePrice($item['instrument_key'], $accessToken);
                $watchlistPrices[$item['symbol']] = $price;
                error_log('Price for ' . $item['symbol'] . ': ' . $price);
            } else {
                error_log('No instrument key for ' . $item['symbol']);
                $watchlistPrices[$item['symbol']] = 'N/A';
            }
        }
    }
} else {
    error_log('Watchlist not initialized or not an array');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Chart</title>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script type="text/javascript" src="https://s3.tradingview.com/tv.js"></script>
    <style>
        body {
            margin: 0; 
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f6faff;
            color: #16233a;
            display: flex; 
            height: 100vh;
            overflow: hidden;
        }
        #sidebar {
            min-width: 330px; 
            max-width: 350px;
            background: #eef2fa;
            border-right: 1.5px solid #cfdae6;
            padding: 22px 20px 15px 16px;
            box-sizing: border-box; 
            overflow-y: auto;
            box-shadow: 2px 0 7px -6px #b1b4c3;
        }
        #main {
            flex: 1; 
            padding: 30px 36px; 
            min-width: 0;
            display: flex; 
            flex-direction: column;
            overflow-y: auto;
        }
        #search-form {
            user-select: none;
            margin-bottom: 28px;
            background: #dbe7f8;
            padding: 10px 12px 15px 12px; 
            border-radius: 10px;
            box-shadow: 0 1px 6px -4px #b6bfce;
            position: relative;
        }
        #stock_name, #search {
            width: 100%; 
            padding: 8px; 
            font-size: 17px;
            border-radius: 5px; 
            border: 1.2px solid #bad1f6;
            margin-bottom: 10px;
        }
        #search-form button, .add-to-watchlist {
            padding: 7px 19px; 
            font-size: 16px;
            margin-top: 9px;
            background: #377afa; 
            border: none; 
            border-radius: 5px;
            color: #fff; 
            font-weight: 500; 
            cursor: pointer;
            font-family: inherit; 
            transition: background 0.2s;
        }
        #search-form button:hover, .add-to-watchlist:hover { 
            background: #1750cb; 
        }
        #suggestions {
            border: 1px solid #9cc3f8; 
            max-height: 160px;
            overflow-y: auto; 
            background: white;
            position: absolute; 
            left:0; 
            width: 100%; 
            z-index: 40; 
            top: 40px;
            border-radius: 0 0 6px 6px;
        }
        #suggestions div {
            padding: 8px; 
            cursor: pointer; 
            transition: background 0.12s;
        }
        #suggestions div:hover {
            background: #e7f0fe;
        }
        h2, h3 { 
            margin: 0 0 10px 0; 
            font-weight: 700;
        }
        h2 { 
            font-size: 1.15rem;
        }
        #watchlist {
            margin-top: 7px;
            list-style: none; 
            padding: 0;
        }
        #watchlist li {
            background: #fff; 
            margin-bottom: 9px; 
            border-radius: 7px;
            border: 1.2px solid #d0e0f7;
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            font-weight: 600; 
            padding: 9px 12px 9px 0;
            transition: background .18s, box-shadow .18s;
        }
        #watchlist li.active, #watchlist li:hover {
            background: #377afa17 !important; 
            border-color: #377afa;
            box-shadow: 0 2px 20px -10px #7c86a5;
        }
        #watchlist a {
            text-decoration: none; 
            color: inherit; 
            flex-grow: 1;
            padding-left: 15px; 
            font-size: 17px;
        }
        .price {
            display: inline-block; 
            font-size: 15.3px;
            font-weight: normal; 
            background: #e6f4fd;
            color: #1d3e68; 
            border-radius: 4px; 
            padding: 3px 7px;
            min-width: 56px; 
            text-align: right;
            margin-left: 5px;
        }
        .price.error {
            color: #e74c3c;
            background-color: rgba(231, 76, 60, 0.1);
        }
        .btn-delete {
            background: none; 
            border: none; 
            font-size: 1.1em;
            color: #e0312e; 
            margin-left: 13px; 
            cursor: pointer;
            padding: 3px 7px; 
            border-radius: 4px;
            transition: background 0.17s;
        }
        .btn-delete:hover { 
            background: #fde3e2; 
        }
        #stock-info {
            display: flex; 
            align-items: center; 
            justify-content: space-between;
            margin-bottom: 16px; 
            border-bottom: 1.2px solid #ced8ee;
            padding-bottom: 13px;
        }
        .stock-info-left {
            display: flex; 
            align-items: center;
        }
        .stock-info-right {
            display: flex; 
            flex-direction: column; 
            align-items: flex-end;
        }
        #stock-name, #selected_stock { 
            font-size: 2.1rem; 
            font-weight: 700; 
            letter-spacing:.04em;
        }
        #stock-price, #live_price {
            font-size: 1.5rem; 
            color: #13bb6f; 
            margin-left: 24px;
            font-weight: 600;
            padding: 5px 10px;
            background-color: rgba(39, 174, 96, 0.1);
            border-radius: 4px;
            display: inline-block;
        }
        #live_price.loading {
            color: #7f8c8d;
            background-color: rgba(127, 140, 141, 0.1);
        }
        #live_price.error {
            color: #e74c3c;
            background-color: rgba(231, 76, 60, 0.1);
        }
        #stock-error {
            font-size: 1.18rem; 
            margin-left: 26px;
            color: #e31c1a; 
            font-weight: 600;
        }
        #timeframeButtons {
            display: flex; 
            gap: 8px; 
            margin-bottom: 10px;
        }
        .timeframe-btn {
            padding: 6px 12px;
            font-size: 14px;
            border-radius: 6px;
            border: none;
            background: #f1f5f9;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
        }
        .timeframe-btn.active {
            background: #3B82F6;
            color: white;
        }
        .timeframe-btn:hover:not(.active) {
            background: #e2e8f0;
        }
        #chart-container, #tv_chart_container {
            flex: 1; 
            min-height: 500px;
            border-radius: 13px; 
            background: #f8fafc;
            border: 1.5px solid #d6e5fa;
            box-shadow: 0 2px 9px -9px #7891c1;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .ui-autocomplete {
            max-height: 300px;
            overflow-y: auto;
            overflow-x: hidden;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #ddd;
            z-index: 1000;
        }
        .ui-menu-item {
            padding: 8px 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        .ui-menu-item:last-child {
            border-bottom: none;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #7f8c8d;
            font-size: 14px;
        }
        @media (max-width: 700px) {
            body { flex-direction: column; }
            #sidebar { 
                min-width: 100%; 
                max-width: 100%; 
                max-height: 300px;
            }
            #main { padding: 15px; }
            #selected_stock { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    <div id="sidebar">
        <div id="search-form">
            <h2>Search Stocks</h2>
            <input type="text" id="search" placeholder="Enter stock name or symbol...">
            <input type="hidden" id="selected_instrument_key" value="<?php echo $selectedInstrumentKey; ?>">
            <div id="suggestions"></div>
            <button type="button" class="add-to-watchlist" style="display:none;">Add to Watchlist</button>
        </div>
        
        <h2>My Watchlist</h2>
        <ul id="watchlist">
            <?php if (empty($_SESSION['watchlist']) || !is_array($_SESSION['watchlist'])): ?>
                <li style="background: #f0f4fa; text-align: center; padding: 15px; color: #6c757d;">No stocks in watchlist</li>
            <?php else: ?>
                <?php foreach ($_SESSION['watchlist'] as $item): ?>
                    <?php if (is_array($item) && isset($item['symbol'])): ?>
                        <?php 
                            $instrumentKey = isset($item['instrument_key']) ? htmlspecialchars($item['instrument_key']) : '';
                            $symbol = htmlspecialchars($item['symbol']);
                            $price = isset($item['symbol']) && isset($watchlistPrices[$item['symbol']]) ? $watchlistPrices[$item['symbol']] : 'N/A';
                        ?>
                        <li data-instrument-key="<?php echo $instrumentKey; ?>">
                            <a href="#"><?php echo $symbol; ?></a>
                            <span class="price"><?php echo $price; ?></span>
                            <button class="btn-delete" data-symbol="<?php echo $symbol; ?>">&times;</button>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>
    
    <div id="main">
        <div id="stock-info" style="display: none;">
            <div class="stock-info-left">
                <div id="selected_stock"><?php echo $symbol; ?></div>
                <div id="live_price" class="loading">Loading...</div>
            </div>
        </div>
        
        <div id="timeframeButtons">
            <button class="timeframe-btn active" data-timeframe="D">Day</button>
            <button class="timeframe-btn" data-timeframe="W">Week</button>
            <button class="timeframe-btn" data-timeframe="M">Month</button>
        </div>
        
        <div id="tv_chart_container"></div>
        
        <div class="footer">
            <p>Data provided by Upstox API. Prices update automatically every 10 seconds.</p>
        </div>
    </div>
    
    <script type="text/javascript">
        $(document).ready(function() {
            // Initialize TradingView widget with responsive design
            function initChart(symbol, timeframe = 'D') {
                // Clear previous chart
                $('#tv_chart_container').empty();
                
                // Show loading message
                $('#tv_chart_container').html('<div style="display:flex;justify-content:center;align-items:center;height:500px;color:#7f8c8d;">Loading chart...</div>');
                
                // Calculate responsive width
                var containerWidth = $('.container').width() || $(window).width() - 40; // Fallback to window width minus padding
                
                // Create new chart
                new TradingView.widget({
                    "width": containerWidth,
                    "height": 500,
                    "symbol": symbol,
                    "interval": timeframe,
                    "timezone": "Asia/Kolkata",
                    "theme": "light",
                    "style": "1",
                    "locale": "en",
                    "toolbar_bg": "#f1f3f6",
                    "enable_publishing": false,
                    "hide_top_toolbar": false,
                    "save_image": true,
                    "show_popup_button": true,
                    "popup_width": "1000",
                    "popup_height": "650",
                    "container_id": "tv_chart_container",
                    "studies": ["RSI@tv-basicstudies", "MASimple@tv-basicstudies"],
                    "hide_side_toolbar": false,
                    "allow_symbol_change": true,
                    "details": true,
                    "hotlist": true,
                    "calendar": true,
                    "show_popup_button": true,
                    "withdateranges": true
                });
            }
            
            // Initialize autocomplete for search
            $("#search").autocomplete({
                source: "test.php",
                minLength: 2,
                select: function(event, ui) {
                    // Update hidden field with selected instrument key
                    $("#selected_instrument_key").val(ui.item.value);
                    
                    // Update displayed stock name
                    $("#selected_stock").text(ui.item.symbol);
                    $("#stock-info").show();
                    $(".add-to-watchlist").show();
                    
                    // Get exchange and symbol from instrument key
                    // This is a simplified approach - adjust based on your data format
                    var parts = ui.item.value.split('|');
                    var exchange = parts[0];
                    
                    // Map exchange codes to TradingView format
                    var exchangeMap = {
                        'NSE_EQ': 'BSE:',  // Changed from NSE: to BSE:
                        'BSE_EQ': 'BSE:',
                        'NSE_FO': 'BSE:',  // Changed from NSE: to BSE:
                        'NCD_FO': 'BSE:'   // Changed from NSE: to BSE:
                    };
                    
                    var tvSymbol = '';
                    if (exchange in exchangeMap) {
                        // For equity instruments, use the symbol instead of full name
                        tvSymbol = exchangeMap[exchange] + ui.item.symbol;
                    } else {
                        // For other instruments, use a default or adjust as needed
                        tvSymbol = 'BSE:' + ui.item.symbol;  // Changed from NSE: to BSE:
                    }
                    
                    // Initialize chart with the selected symbol and active timeframe
                    var activeTimeframe = $(".timeframe-btn.active").data("timeframe");
                    initChart(tvSymbol, activeTimeframe);
                    
                    // Get live price
                    getLivePrice(ui.item.value);
                    
                    return false;
                }
            });
            
            // Add response format for autocomplete to display symbol and full name with improved styling
            $.ui.autocomplete.prototype._renderItem = function(ul, item) {
                return $('<li>')
                    .append('<div style="display:flex;justify-content:space-between;padding:5px 0;">' +
                            '<span><strong>' + item.symbol + '</strong> - ' + item.label + '</span>' +
                            '<span style="color:#7f8c8d;font-size:0.9em;">' + item.value.split('|')[0] + '</span>' +
                            '</div>')
                    .appendTo(ul);
            };
            
            // Handle window resize to make chart responsive
            $(window).resize(function() {
                var currentSymbol = $('#selected_stock').text();
                if (currentSymbol) {
                    // Debounce the resize event to avoid multiple chart redraws
                    clearTimeout(window.resizeTimer);
                    window.resizeTimer = setTimeout(function() {
                        var activeTimeframe = $(".timeframe-btn.active").data("timeframe");
                        initChart(currentSymbol, activeTimeframe);
                    }, 250);
                }
            });
            
            // Function to get live price
            function getLivePrice(instrumentKey) {
                // Show loading indicator
                $('#live_price').text('Loading...')
                                .removeClass('error')
                                .addClass('loading');
                
                $.ajax({
                    url: 'test.php',
                    data: { instrument_key: instrumentKey },
                    dataType: 'json',
                    success: function(data) {
                        // Update price with animation
                        $('#live_price').fadeOut(200, function() {
                            $(this).removeClass('loading error')
                                   .text('₹' + data.price)
                                   .fadeIn(200);
                        });
                        
                        // Update document title with stock name and price
                        var stockName = $('#selected_stock').text();
                        document.title = stockName + ' - ₹' + data.price + ' - Stock Price Tracker';
                        
                        // Set up periodic refresh of price data (every 10 seconds)
                        setTimeout(function() {
                            getLivePrice(instrumentKey);
                        }, 10000);
                    },
                    error: function(xhr, status, error) {
                        // Show error with animation
                        $('#live_price').fadeOut(200, function() {
                            $(this).removeClass('loading')
                                   .addClass('error')
                                   .text('Price unavailable')
                                   .fadeIn(200);
                        });
                        
                        console.error('Error fetching price:', error);
                        
                        // Try again after 30 seconds if there was an error
                        setTimeout(function() {
                            getLivePrice(instrumentKey);
                        }, 30000);
                    }
                });
            }
            
            // Function to refresh watchlist prices
            function refreshWatchlistPrices() {
                console.log("Refreshing watchlist prices...");
                $("#watchlist li").each(function() {
                    var instrumentKey = $(this).data("instrument-key");
                    var priceElement = $(this).find(".price");
                    
                    console.log("Watchlist item:", $(this).find("a").text(), "Instrument key:", instrumentKey);
                    
                    if (instrumentKey) {
                        $.ajax({
                            url: 'test.php',
                            data: { instrument_key: instrumentKey },
                            dataType: 'json',
                            success: function(data) {
                                console.log("Price data received:", data);
                                if (data && data.price) {
                                    if (data.price === 'API Error') {
                                        priceElement.text("API Error").addClass("error");
                                    } else if (data.price === 'N/A') {
                                        priceElement.text("N/A");
                                    } else {
                                        priceElement.removeClass("error").text(data.price);
                                    }
                                } else {
                                    console.error("Invalid price data:", data);
                                    priceElement.text("Error").addClass("error");
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error("Error fetching price:", error, "Status:", status, "Response:", xhr.responseText);
                                priceElement.text("N/A");
                            }
                        });
                    } else {
                        console.warn("No instrument key for watchlist item");
                    }
                });
                
                // Refresh every 15 seconds
                setTimeout(refreshWatchlistPrices, 15000);
            }
            
            // Handle timeframe buttons
            $(".timeframe-btn").click(function() {
                $(".timeframe-btn").removeClass("active");
                $(this).addClass("active");
                
                var timeframe = $(this).data("timeframe");
                var symbol = $("#selected_stock").text();
                
                if (symbol) {
                    initChart(symbol, timeframe);
                }
            });
            
            // Handle watchlist item click
            $(document).on("click", "#watchlist a", function(e) {
                e.preventDefault();
                
                var listItem = $(this).parent();
                var symbol = $(this).text();
                var instrumentKey = listItem.data("instrument-key");
                
                // Highlight active item
                $("#watchlist li").removeClass("active");
                listItem.addClass("active");
                
                // Update selected stock
                $("#selected_stock").text(symbol);
                $("#selected_instrument_key").val(instrumentKey);
                $("#stock-info").show();
                
                // Initialize chart with selected symbol
                var activeTimeframe = $(".timeframe-btn.active").data("timeframe");
                initChart(symbol, activeTimeframe);
                
                // Get live price
                getLivePrice(instrumentKey);
            });
            
            // Handle delete from watchlist
            $(document).on("click", ".btn-delete", function(e) {
                e.stopPropagation();
                
                var symbol = $(this).data("symbol");
                
                $.ajax({
                    url: 'test.php',
                    method: 'POST',
                    data: {
                        delete_symbol: symbol
                    },
                    success: function() {
                        // Reload the page to refresh watchlist
                        location.reload();
                    }
                });
            });
            
            // Add to watchlist button
            $(".add-to-watchlist").click(function() {
                var symbol = $("#selected_stock").text();
                var instrumentKey = $("#selected_instrument_key").val();
                
                if (symbol && instrumentKey) {
                    $.ajax({
                        url: 'test.php',
                        method: 'POST',
                        data: {
                            add_to_watchlist: 1,
                            symbol: symbol,
                            instrument_key: instrumentKey
                        },
                        success: function() {
                            // Reload the page to refresh watchlist
                            location.reload();
                        }
                    });
                }
            });
            
            // Initialize chart with default symbol
            initChart('<?php echo $symbol; ?>');
            
            // Get live price for default instrument if available
            var defaultInstrumentKey = $("#selected_instrument_key").val();
            if (defaultInstrumentKey) {
                getLivePrice(defaultInstrumentKey);
                $("#stock-info").show();
            }
            
            // Start refreshing watchlist prices
            if ($("#watchlist li").length > 0) {
                console.log("Watchlist has items, starting price refresh...");
                refreshWatchlistPrices();
            } else {
                console.log("No watchlist items found, skipping price refresh.");
            }
        });
    </script>
</body>
</html>
