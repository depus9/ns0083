<?php

namespace AquaVault\Aquascape\Database\Seeders;

use AquaVault\Aquascape\Support\PlantFacts;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\ResponseCache\Facades\ResponseCache;

class AquascapeSeeder extends Seeder
{
    /**
     * Add the plant attributes, demo plants and starter sections, then show this theme on the default channel.
     */
    public function run(): void
    {
        $this->call([
            PlantAttributesSeeder::class,
            PlantCatalogSeeder::class,
            AquascapeSectionSeeder::class,
        ]);

        DB::table('channels')
            ->where('id', core()->getDefaultChannel()->id)
            ->update(['theme' => PlantFacts::THEME_CODE]);

        ResponseCache::clear();
    }
}
