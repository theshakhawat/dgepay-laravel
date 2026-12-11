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
        // Routes live in your app (routes/dgepay.php) so you can edit them.
        if (file_exists($routes = base_path('routes/dgepay.php'))) {
            $this->loadRoutesFrom($routes);
        }

        if ($this->app->runningInConsole()) {
            // Manual: php artisan vendor:publish --tag=dgepay
            $this->publishes($this->files(), 'dgepay');

            // Automatic: copy the files into your app the first time (right after composer require).
            if (! file_exists(config_path('dgepay.php'))) {
                $this->copyFiles();
            }
        }
    }

    /**
     * Package file => where it goes in your app.
     */
    protected function files(): array
    {
        return [
            __DIR__.'/../config/dgepay.php'               => config_path('dgepay.php'),
            __DIR__.'/../stubs/routes/dgepay.php'         => base_path('routes/dgepay.php'),
            __DIR__.'/../stubs/DgePayPaymentController.php' => app_path('Http/Controllers/DgePayPaymentController.php'),
            __DIR__.'/../stubs/views/success.blade.php'   => resource_path('views/dgepay/success.blade.php'),
            __DIR__.'/../stubs/views/failed.blade.php'    => resource_path('views/dgepay/failed.blade.php'),
        ];
    }

    /**
     * Copy each file only if it does not exist yet (your edits are never overwritten).
     */
    protected function copyFiles(): void
    {
        foreach ($this->files() as $from => $to) {
            if (! file_exists($to)) {
                @mkdir(dirname($to), 0755, true);
                copy($from, $to);
            }
        }
    }
}
