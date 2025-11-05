<?php
header('Content-Type: application/json');

if (!isset($_GET['q'])) {
    echo json_encode([]);
    exit;
}
$query = strtolower(trim($_GET['q']));
$file = 'output_nse_mis_with_symbol.csv';

if (!file_exists($file)) {
    echo json_encode([]);
    exit;
}

// Load BSE symbols mapping for chart display
$bseSymbols = [];
if (file_exists('bse_symbols.json')) {
    $bseSymbolsJson = file_get_contents('bse_symbols.json');
    $bseSymbols = json_decode($bseSymbolsJson, true);
}

$matches = [];
$handle = fopen($file, 'r');
if ($handle !== false) {
    fgetcsv($handle); // skip header row
    while (($data = fgetcsv($handle)) !== false) {
        // Adjust column numbers if needed!
        $symbol = $data[0]; // e.g. SBIN
        $fullname = isset($data[2]) ? $data[2] : ''; // e.g. State Bank of India
        
        // Find BSE symbol for chart display - first check in mapping, then use trading symbol as fallback
        $bseSymbol = '';
        if (isset($bseSymbols[$symbol])) {
            $bseSymbol = $bseSymbols[$symbol];
        } else {
            $bseSymbol = $fullname;
        }

        if (stripos($symbol, $query) !== false || stripos($fullname, $query) !== false) {
            // Keep original format but add BSE symbol as hidden data attribute
            $matches[] = [
                'text' => $symbol . ' - ' . $fullname,
                'symbol' => $fullname,
                'bse_symbol' => $bseSymbol
            ];
        }
        if (count($matches) >= 15) break;
    }
    fclose($handle);
}
echo json_encode($matches);
