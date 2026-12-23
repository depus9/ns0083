<?php

namespace AquaVault\Afterpay\Providers;

use Illuminate\Support\ServiceProvider;

class AfterpayServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/payment-methods.php', 'payment_methods');

        $this->mergeConfigFrom(dirname(__DIR__).'/Config/system.php', 'core');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadTranslationsFrom(dirname(__DIR__).'/Resources/lang', 'afterpay');

        $this->loadRoutesFrom(dirname(__DIR__).'/Routes/web.php');
    }
}
