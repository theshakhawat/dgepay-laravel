<?php

namespace Shakhawat\DgePay;

use Illuminate\Support\ServiceProvider;

class DgePayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dgepay.php', 'dgepay');

        $this->app->singleton(DgePay::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // php artisan vendor:publish --tag=dgepay-config
        $this->publishes([__DIR__.'/../config/dgepay.php' => config_path('dgepay.php')], 'dgepay-config');
    }
}
