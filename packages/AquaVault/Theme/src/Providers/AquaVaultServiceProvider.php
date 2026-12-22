<?php

namespace AquaVault\Theme\Providers;

use AquaVault\Theme\Carriers\FreeAboveThreshold;
use AquaVault\Theme\DataGrids\Admin\CategoryDataGrid;
use AquaVault\Theme\Http\Middleware\AttachProductFacts;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Admin\DataGrids\Catalog\CategoryDataGrid as BaseCategoryDataGrid;
use Webkul\Theme\ViewRenderEventManager;

class AquaVaultServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/system.php', 'core');

        $this->app->bind(BaseCategoryDataGrid::class, CategoryDataGrid::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'aquavault');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'aquavault');

        $this->registerFreeDeliveryThreshold();

        $this->registerAdminWhiteLabel();

        $this->hideAppearanceMenu();

        $this->app->booted(fn () => $this->app->make(Router::class)->pushMiddlewareToGroup('shop', AttachProductFacts::class));
    }

    /**
     * Hide Bagisto's "Powered by" credit and the Help & Resources menu item on every admin page.
     */
    protected function registerAdminWhiteLabel(): void
    {
        foreach (['bagisto.admin.layout.head', 'bagisto.admin.layout.head.after'] as $event) {
            Event::listen($event, static function (ViewRenderEventManager $viewRenderEventManager) {
                $viewRenderEventManager->addTemplate('aquavault::admin.white-label');
            });
        }
    }

    /**
     * Remove the Appearance entry and its children from the admin sidebar; the pages stay reachable by URL.
     */
    protected function hideAppearanceMenu(): void
    {
        config(['menu.admin' => collect(config('menu.admin', []))
            ->reject(fn (array $item): bool => $item['key'] === 'appearance' || str_starts_with($item['key'], 'appearance.'))
            ->values()
            ->all()]);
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
