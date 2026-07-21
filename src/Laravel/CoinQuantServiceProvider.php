<?php

declare(strict_types=1);

namespace CoinQuant\Laravel;

use CoinQuant\CoinQuantClient;
use Illuminate\Support\ServiceProvider;

class CoinQuantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/coinquant.php',
            'coinquant'
        );

        $this->app->singleton(CoinQuantClient::class, function ($app) {
            $config = $app['config']['coinquant'];
            return new CoinQuantClient(
                $config['token'] ?? '',
                null,
                $config['base_url'] ?? 'https://api.coinquant.ai'
            );
        });

        $this->app->alias(CoinQuantClient::class, 'coinquant');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/coinquant.php' => config_path('coinquant.php'),
            ], 'coinquant-config');
        }
    }
}
