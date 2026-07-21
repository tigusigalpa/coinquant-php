<?php

require __DIR__ . '/../vendor/autoload.php';

use CoinQuant\CoinQuantClient;
use CoinQuant\Streaming\StreamEvent;

$token = getenv('COINQUANT_TOKEN') ?: '';
$client = new CoinQuantClient($token);

$result = $client->prompt('Generate a simple BTCUSDT 1h EMA crossover strategy.');

foreach ($result->events as $event) {
    if ($event->type === StreamEvent::TYPE_CHAT) {
        echo $event->text;
    }
}
echo "\n";
echo "Stream type: {$result->type}\n";
echo "Chat ID: " . ($result->chatId ?? 'null') . "\n";
echo "Strategy version ID: " . ($result->strategyVersionId ?? 'null') . "\n";

// Materialize schema-only strategies
if ($result->type === StreamEvent::TYPE_STRATEGY && $result->strategyVersionId === null && $result->chatId !== null) {
    $strategy = $client->finalizeChat($result->chatId, 'EMA Crossover', 'Schema-only materialization');
    echo "Materialized strategy: {$strategy['id']}\n";
}
