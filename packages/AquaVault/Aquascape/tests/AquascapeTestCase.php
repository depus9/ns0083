<?php

namespace AquaVault\Aquascape\Tests;

use AquaVault\Aquascape\Database\Seeders\AquascapeSeeder;
use AquaVault\Theme\Tests\AquaVaultTestCase;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Product\Models\Product;

class AquascapeTestCase extends AquaVaultTestCase
{
    /**
     * Seed the demo plants and sections, and show the default channel with this theme.
     */
    public function useAquascape(): void
    {
        $this->seed(AquascapeSeeder::class);

        Core::clearResolvedInstance(BaseCore::class);
    }

    /**
     * Find a demo product by the key its artwork is named after.
     */
    public function demoProduct(string $key): Product
    {
        return Product::query()->where('sku', 'demo-'.$key)->firstOrFail();
    }
}
