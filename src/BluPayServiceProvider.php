<?php

declare(strict_types=1);

namespace BluPay\Laravel;

use BluPay\Sdk\Client;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class BluPayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/blupay.php', 'blupay');
        $this->app->singleton(Client::class, static function (Application $app): Client {
            $config = $app->make('config');
            return new Client(
                (string) $config->get('blupay.api_key'),
                (string) $config->get('blupay.base_url'),
                (int) $config->get('blupay.timeout_ms'),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([__DIR__ . '/../config/blupay.php' => config_path('blupay.php')], 'blupay-config');
    }
}
