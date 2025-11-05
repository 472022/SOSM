<?php
session_start();

header('Content-Type: application/json');

// Lookup instrument key – same as index.php
function getInstrumentKeyByName($stockName, $file = 'output.csv')
{
    if (!file_exists($file)) return false;
    if (($handle = fopen($file, 'r')) === false) return false;
    fgetcsv($handle); // skip header
    while (($data = fgetcsv($handle)) !== false) {
        if (strtoupper(trim($data[0])) === strtoupper(trim($stockName))) {
            fclose($handle);
            return trim($data[1]);
        }
    }
    fclose($handle);
    return false;
}

// Read GET parameters:
$symbol = isset($_GET['symbol']) ? strtoupper(trim($_GET['symbol'])) : '';
$resolution = isset($_GET['resolution']) ? $_GET['resolution'] : 'D';
$from = isset($_GET['from']) ? (int)$_GET['from'] : 0;
$to = isset($_GET['to']) ? (int)$_GET['to'] : time();

// Validate inputs:
if (!$symbol || $from <= 0 || $to <= 0 || $from > $to) {
    echo json_encode(['s' => 'error', 'errmsg' => 'Invalid parameters']);
    exit;
}

// Validate resolution, allowed Upstox resolutions:
$validResolutions = ['1', '5', '15', '30', '60', 'D', 'W', 'M'];
if (!in_array($resolution, $validResolutions)) {
    $resolution = 'D';
}

// Get instrument key:
$instrumentKey = getInstrumentKeyByName($symbol);
if (!$instrumentKey) {
    echo json_encode(['s' => 'error', 'errmsg' => 'Instrument key not found']);
    exit;
}

// Upstox API credentials (replace with your valid token)
$accessToken = 'eyJ0eXAiOiJKV1QiLCJrZXlfaWQiOiJza192MS4wIiwiYWxnIjoiSFMyNTYifQ.eyJzdWIiOiI4SEEyQzQiLCJqdGkiOiI2ODg0NzNhYmE4N2M5ZjQzNGNjNDA4ZDUiLCJpc011bHRpQ2xpZW50IjpmYWxzZSwiaXNQbHVzUGxhbiI6ZmFsc2UsImlhdCI6MTc1MzUxMDgyNywiaXNzIjoidWRhcGktZ2F0ZXdheS1zZXJ2aWNlIiwiZXhwIjoxNzUzNTY3MjAwfQ.MwkpVGRVOuxHZ6ScdDg6EW9Vg7j1sz4a2tqvncVcPA4';

// Upstox history endpoint
$url = "https://api.upstox.com/v2/chart/history?instrument_key=$instrumentKey&resolution=$resolution&from=$from&to=$to";

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Authorization: Bearer $accessToken"
    ],
    CURLOPT_TIMEOUT => 10,
]);
$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);

if ($err) {
    echo json_encode(['s' => 'error', 'errmsg' => 'cURL error: ' . $err]);
    exit;
}

$data = json_decode($response, true);

// Validate response keys - arrays for OHLCV and timestamps
if (
    !isset($data['o']) || !isset($data['h']) || !isset($data['l']) ||
    !isset($data['c']) || !isset($data['v']) || !isset($data['t'])
) {
    echo json_encode(['s' => 'error', 'errmsg' => 'Unexpected API response']);
    exit;
}

// Format bars
$bars = [];
$count = count($data['t']);
for ($i = 0; $i < $count; $i++) {
    $bars[] = [
        "time" => intval($data['t'][$i]), // Timestamp in milliseconds (TradingView expects ms)
        "open" => floatval($data['o'][$i]),
        "high" => floatval($data['h'][$i]),
        "low" => floatval($data['l'][$i]),
        "close" => floatval($data['c'][$i]),
        "volume" => floatval($data['v'][$i])
    ];
}

// Return in TradingView format
echo json_encode([
    's' => 'ok',
    'bars' => $bars
]);
exit;
