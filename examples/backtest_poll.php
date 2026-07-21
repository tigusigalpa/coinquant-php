<?php

require __DIR__ . '/../vendor/autoload.php';

use CoinQuant\CoinQuantClient;

$token = getenv('COINQUANT_TOKEN') ?: '';
$versionId = getenv('COINQUANT_STRATEGY_VERSION_ID') ?: '';

if ($token === '' || $versionId === '') {
    fwrite(STDERR, "COINQUANT_TOKEN and COINQUANT_STRATEGY_VERSION_ID are required\n");
    exit(1);
}

$client = new CoinQuantClient($token);
$result = $client->createBacktestAndWait($versionId, 900, 5);

echo "Backtest status: {$result['detail']['status']}\n";
if ($result['results'] !== null) {
    print_r($result['results']);
    echo "Summary CSV length: " . strlen($result['summary_csv'] ?? '') . "\n";
    echo "Trades CSV length: " . strlen($result['trades_csv'] ?? '') . "\n";
}
