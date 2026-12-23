<?php

namespace AquaVault\ZipPay\Providers;

use Illuminate\Support\ServiceProvider;

class ZipPayServiceProvider extends ServiceProvider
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
        $this->loadTranslationsFrom(dirname(__DIR__).'/Resources/lang', 'zip');

        $this->loadRoutesFrom(dirname(__DIR__).'/Routes/web.php');
    }
}
