<?php

use AquaVault\Theme\Database\Seeders\DemoCatalogSeeder;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductFlat;

use function Pest\Laravel\getJson;
use function Pest\Laravel\seed;

beforeEach(function () {
    Storage::fake();
});

// ============================================================================
// Demo Catalog
// ============================================================================

it('should seed the demo catalog as listed, sellable products in their categories', function () {
    $catalog = require base_path('packages/AquaVault/Theme/src/Database/Seeders/demo-catalog.php');

    seed(DemoCatalogSeeder::class);

    $products = Product::query()->where('sku', 'like', DemoCatalogSeeder::SKU_PREFIX.'%')->get();

    expect($products)->toHaveCount(count($catalog['products']));

    $neonTetra = $products->firstWhere('sku', DemoCatalogSeeder::SKU_PREFIX.'neon-tetra');

    expect($neonTetra->categories->pluck('slug')->sort()->values()->all())->toBe(['live-fish', 'tetras'])
        ->and($neonTetra->images)->toHaveCount(1)
        ->and($neonTetra->totalQuantity())->toBe(120);

    Storage::assertExists($neonTetra->images->first()->path);

    expect(ProductFlat::query()->where('product_id', $neonTetra->id)->value('name'))->toBe('Neon Tetra');

    getJson(route('shop.api.products.index', ['featured' => 1, 'sort' => 'name-asc', 'limit' => 48]))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Neon Tetra']);
});

it('should give every demo category its artwork', function () {
    seed(DemoCatalogSeeder::class);

    $tetras = app(CategoryRepository::class)->findBySlugOrFail('tetras');

    expect($tetras->logo_path)->not->toBeNull();

    Storage::assertExists($tetras->logo_path);
});

it('should leave the catalog alone when the demo products are already there', function () {
    seed(DemoCatalogSeeder::class);

    seed(DemoCatalogSeeder::class);

    $catalog = require base_path('packages/AquaVault/Theme/src/Database/Seeders/demo-catalog.php');

    expect(Product::query()->where('sku', 'like', DemoCatalogSeeder::SKU_PREFIX.'%')->count())->toBe(count($catalog['products']))
        ->and(CategoryTranslation::query()->where('slug', 'tetras')->where('locale', 'en')->count())->toBe(1);
});
