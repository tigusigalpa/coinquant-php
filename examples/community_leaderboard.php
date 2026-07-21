<?php

require __DIR__ . '/../vendor/autoload.php';

use CoinQuant\CoinQuantClient;

// Token is optional for community leaderboards
$token = getenv('COINQUANT_TOKEN') ?: '';
$client = new CoinQuantClient($token);

$leaderboards = $client->listLeaderboards([
    'season' => 1,
    'limit' => 10,
    'include' => 'entries,current_user',
]);

echo "Season: {$leaderboards['season']}\n";
foreach ($leaderboards['entries'] as $entry) {
    echo "#{$entry['rank']} {$entry['username']}: {$entry['total_points']}\n";
}
if (!empty($leaderboards['current_user'])) {
    $u = $leaderboards['current_user'];
    echo "You: #{$u['rank']} {$u['username']}: {$u['total_points']}\n";
}
