<?php

use AquaVault\Aquascape\Database\Seeders\AquascapeSeeder;
use Illuminate\Support\Facades\Storage;
use Webkul\Product\Models\Product;
use Webkul\Theme\Models\Section;

use function Pest\Laravel\seed;

beforeEach(function () {
    Storage::fake();
});

// ============================================================================
// Aquascape Seeder
// ============================================================================

it('should switch the default channel to this theme', function () {
    seed(AquascapeSeeder::class);

    expect(core()->getDefaultChannel()->fresh()->theme)->toBe('aquascape');
});

it('should add nothing a second time and keep what the merchant changed', function () {
    seed(AquascapeSeeder::class);

    $counts = [Product::query()->count(), Section::query()->count()];

    $fern = $this->demoProduct('monte-carlo');

    $images = $fern->images()->pluck('id')->all();

    seed(AquascapeSeeder::class);

    expect([Product::query()->count(), Section::query()->count()])->toBe($counts)
        ->and($fern->images()->pluck('id')->all())->toBe($images);
});
