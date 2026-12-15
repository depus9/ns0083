<?php

namespace AquaVault\Theme\Providers;

use AquaVault\Theme\Carriers\FreeAboveThreshold;
use AquaVault\Theme\Http\Middleware\AttachProductFacts;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class AquaVaultServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/system.php', 'core');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'aquavault');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'aquavault');

        $this->registerFreeDeliveryThreshold();

        $this->app->booted(fn () => $this->app->make(Router::class)->pushMiddlewareToGroup('shop', AttachProductFacts::class));
    }

    /**
     * Run free delivery through the threshold-aware carrier, and add the threshold to its admin settings.
     */
    protected function registerFreeDeliveryThreshold(): void
    {
        config(['carriers.free.class' => FreeAboveThreshold::class]);

        config(['core' => collect(config('core', []))->map(function ($item) {
            if (
                ($item['key'] ?? null) !== 'sales.carriers.free'
                || collect($item['fields'] ?? [])->contains('name', 'free_above')
            ) {
                return $item;
            }

            $item['fields'][] = [
                'name' => 'free_above',
                'title' => 'aquavault::app.admin.free-delivery.free-above',
                'info' => 'aquavault::app.admin.free-delivery.free-above-info',
                'type' => 'text',
                'validation' => 'nullable|numeric|min:0',
                'channel_based' => true,
                'locale_based' => false,
            ];

            return $item;
        })->all()]);
    }
}
