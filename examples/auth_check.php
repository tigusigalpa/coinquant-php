<?php

require __DIR__ . '/../vendor/autoload.php';

use CoinQuant\CoinQuantClient;

$token = getenv('COINQUANT_TOKEN') ?: '';
$client = new CoinQuantClient($token);

// Public health check
$health = $client->health();
echo "API health: {$health['status']} service={$health['service']}\n";

// Authenticated credit balance
$credits = $client->getCredits();
echo "Available credits: {$credits['available_credits_total']}\n";
