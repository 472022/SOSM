<?php
// Your API key
$apiKey = '61ee1c4518msh5d5083b2d788379p18c056jsn4fca2f1bb54c';
$apiUrl = 'https://apidojo-yahoo-finance-v1.p.rapidapi.com/stock/v2/get-summary';

$defaultSymbols = 'RELIANCE.NS,TCS.NS,INFY.NS,HDFCBANK.NS,SBIN.NS'; // Change as you like

// Get user input or default list
$symbolsInput = isset($_POST['symbols']) && trim($_POST['symbols']) ? $_POST['symbols'] : $defaultSymbols;
$symbols = array_filter(array_map('trim', explode(',', $symbolsInput)));

function fetchStockData($symbol, $apiUrl, $apiKey) {
    $url = $apiUrl . '?symbol=' . urlencode($symbol) . '&region=IN';
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'X-RapidAPI-Host: apidojo-yahoo-finance-v1.p.rapidapi.com',
            "X-RapidAPI-Key: $apiKey"
        ],
    ]);
    $response = curl_exec($curl);
    curl_close($curl);
    return $response ? json_decode($response, true) : null;
}

$stockData = [];
foreach ($symbols as $symbol) {
    $data = fetchStockData($symbol, $apiUrl, $apiKey);
    if ($data) {
        $stockData[$symbol] = $data;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dynamic Stock Screener (Yahoo Finance API)</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f9f9f9; }
        h2 { margin-top: 0; }
        table { border-collapse: collapse; width: 100%; margin-top:18px; }
        th, td { border: 1px solid #aaa; padding: 8px; font-size: 14px; }
        th { background: #e7e7ef; }
        .form-box { padding: 10px; background: #fff; border: 1px solid #ccc; margin-bottom: 18px; max-width: 800px; }
        .small { font-size: 12px; color: #888; }
    </style>
</head>
<body>
    <h2>Dynamic Stock Screener with Yahoo Finance API</h2>
    <div class="form-box">
        <form method="POST">
            <label>Enter symbols (comma separated):</label>
            <input type="text" name="symbols" value="<?php echo htmlspecialchars($symbolsInput); ?>" style="width:250px;">
            <button type="submit">Go</button>
            <span class="small">E.g. RELIANCE.NS, TCS.NS, INFY.NS, HDFCBANK.NS, SBIN.NS</span>
        </form>
    </div>
    <table>
        <tr>
            <th>Symbol</th>
            <th>Name</th>
            <th>Exchange</th>
            <th>Industry</th>
            <th>Sector</th>
            <th>Current Price</th>
            <th>Previous Close</th>
            <th>Open</th>
            <th>Market Cap</th>
            <th>52W High</th>
            <th>52W Low</th>
            <th>PE Ratio</th>
            <th>EPS (TTM)</th>
            <th>Dividend Yield</th>
            <th>Book Value</th>
            <th>Beta</th>
            <th>Avg Volume</th>
            <th>Volume</th>
            <th>Currency</th>
        </tr>
        <?php foreach ($stockData as $symbol => $stock):
            // Helper function to access possibly-nested values
            function val($src, $keys, $default = 'N/A') {
                foreach ($keys as $key) {
                    if (isset($src[$key])) $src = $src[$key];
                    else return $default;
                }
                return is_array($src) && isset($src['fmt']) ? $src['fmt'] : $src;
            }
        ?>
        <tr>
            <td><?php echo htmlspecialchars($symbol); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['price', 'longName'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['price', 'exchangeName'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryProfile', 'industry'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryProfile', 'sector'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['price', 'regularMarketPrice'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'previousClose'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'open'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['price', 'marketCap'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'fiftyTwoWeekHigh'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'fiftyTwoWeekLow'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'trailingPE'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['defaultKeyStatistics', 'trailingEps'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'dividendYield'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['defaultKeyStatistics', 'bookValue'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'beta'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['summaryDetail', 'averageVolume'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['price', 'regularMarketVolume'])); ?></td>
            <td><?php echo htmlspecialchars(val($stock, ['price', 'currency'])); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
