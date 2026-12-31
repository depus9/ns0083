<?php

namespace AquaVault\Aquascape\Providers;

use AquaVault\Aquascape\Console\Commands\ApplyBrand;
use AquaVault\Aquascape\Console\Commands\FillPlantFacts;
use AquaVault\Aquascape\Console\Commands\HideFish;
use AquaVault\Aquascape\Http\Middleware\AttachPlantFacts;
use AquaVault\Aquascape\Support\PlantFacts;
use AquaVault\Theme\Support\ProductFacts;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class AquascapeServiceProvider extends ServiceProvider
{
    /**
     * Folder of the AquaVault theme's views, which this theme falls back to.
     */
    public const PARENT_VIEWS = __DIR__.'/../../../Theme/src/Resources/views';

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(ProductFacts::class, PlantFacts::class);
    }

    /**
     * Bootstrap services, listing this theme's views ahead of the parent theme's so any view left out falls through.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ApplyBrand::class, FillPlantFacts::class, HideFish::class]);
        }

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'aquascape');

        $this->loadViewsFrom([__DIR__.'/../Resources/views', self::PARENT_VIEWS], 'aquascape');

        $this->app->booted(fn () => $this->app->make(Router::class)->pushMiddlewareToGroup('shop', AttachPlantFacts::class));
    }
}
