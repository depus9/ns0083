<?php

use AquaVault\Aquascape\Console\Commands\HideFish;
use AquaVault\Theme\Database\Seeders\DemoCatalogSeeder;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductAttributeValue;

use function Pest\Laravel\artisan;
use function Pest\Laravel\seed;

beforeEach(function () {
    Storage::fake();

    Storage::fake('local');

    seed(DemoCatalogSeeder::class);

    $this->useAquascape();
});

/**
 * Empty what a demo plant says about its light, as a plant the merchant added would be.
 */
function forgetLight(Product $product): void
{
    ProductAttributeValue::query()
        ->where('product_id', $product->id)
        ->whereHas('attribute', fn ($query) => $query->where('code', 'light_level'))
        ->delete();
}

// ============================================================================
// Fill Plants
// ============================================================================

it('should fill in a plant it recognises by name only when told to apply', function () {
    $fern = $this->demoProduct('java-fern');

    forgetLight($fern);

    artisan('aquascape:fill-plants', ['--no-interaction' => true])->assertSuccessful();

    expect(Product::query()->find($fern->id)->light_level)->toBeNull();

    artisan('aquascape:fill-plants', ['--apply' => true, '--no-interaction' => true])->assertSuccessful();

    expect(Product::query()->find($fern->id)->light_level)->not->toBeNull();
});

it('should fail when the plant category does not exist', function () {
    artisan('aquascape:fill-plants', ['--category' => 'nowhere', '--no-interaction' => true])->assertFailed();
});

// ============================================================================
// Hide Fish
// ============================================================================

it('should hide the fish, leave the plants, and bring the fish back', function () {
    $tetra = $this->demoProduct('neon-tetra');

    $status = fn () => [
        (bool) app(CategoryRepository::class)->findBySlug('live-fish')->status,
        (bool) Product::query()->find($tetra->id)->status,
        (bool) Product::query()->find($this->demoProduct('java-fern')->id)->status,
    ];

    artisan('aquascape:hide-fish', ['--no-interaction' => true])->assertSuccessful();

    expect($status())->toBe([true, true, true]);

    artisan('aquascape:hide-fish', ['--apply' => true, '--no-interaction' => true])->assertSuccessful();

    expect($status())->toBe([false, false, true]);

    Storage::disk('local')->assertExists(HideFish::RECORD);

    artisan('aquascape:hide-fish', ['--undo' => true, '--no-interaction' => true])->assertSuccessful();

    expect($status())->toBe([true, true, true]);

    Storage::disk('local')->assertMissing(HideFish::RECORD);
});

// ============================================================================
// Brand
// ============================================================================

it('should give the shop its brand only when told to, and bring the old one back', function () {
    $channel = core()->getDefaultChannel();

    $channel->logo = 'channels/'.$channel->id.'/old-logo.png';

    $channel->save();

    Storage::put($channel->logo, 'old');

    $brand = fn () => $channel->fresh()->only(['name', 'logo']);

    $before = $brand();

    artisan('aquascape:brand', ['--no-interaction' => true])->assertSuccessful();

    expect($brand())->toBe($before);

    artisan('aquascape:brand', ['--apply' => true, '--no-interaction' => true])->assertSuccessful();

    artisan('aquascape:brand', ['--apply' => true, '--no-interaction' => true])->assertSuccessful();

    expect($brand()['name'])->toBe('Tankleaf');

    Storage::assertExists([$brand()['logo'], $channel->fresh()->favicon, $before['logo']]);

    artisan('aquascape:brand', ['--undo' => true, '--no-interaction' => true])->assertSuccessful();

    expect($brand())->toBe($before);
});
