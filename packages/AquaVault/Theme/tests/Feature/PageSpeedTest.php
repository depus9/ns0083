<?php

use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use AquaVault\Theme\Support\CarouselData;
use Illuminate\Support\Facades\Storage;
use Spatie\ResponseCache\Facades\ResponseCache;

use function Pest\Laravel\seed;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();
});

/**
 * Store a plain PNG of the given size on the public disk and return its path.
 */
function storeBrandPng(string $path, int $width, int $height): string
{
    $image = imagecreatetruecolor($width, $height);

    ob_start();

    imagepng($image);

    Storage::disk('public')->put($path, ob_get_clean());

    return $path;
}

// ============================================================================
// Brand Images
// ============================================================================

it('should serve the uploaded logo and favicon through the resizing templates with the logo proportions', function () {
    Storage::fake('public');

    $channel = $this->createAquaVaultChannel();

    $channel->forceFill([
        'logo' => storeBrandPng('channels/'.$channel->id.'/logo.png', 800, 200),
        'favicon' => storeBrandPng('channels/'.$channel->id.'/favicon.png', 600, 600),
    ])->save();

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee('cache/brand-logo/channels/'.$channel->id.'/logo.png', false)
        ->assertSee('height="33"', false)
        ->assertSee('cache/brand-icon/channels/'.$channel->id.'/favicon.png', false)
        ->assertDontSee(Storage::disk('public')->url('channels/'.$channel->id.'/logo.png').'"', false);
});

it('should cut the logo down to a small WebP and the favicon to a small square PNG', function () {
    Storage::fake('public');

    $channel = $this->createAquaVaultChannel();

    $logoPath = storeBrandPng('channels/'.$channel->id.'/logo.png', 2000, 500);

    $iconPath = storeBrandPng('channels/'.$channel->id.'/favicon.png', 1000, 1000);

    $logo = $this->getOnChannel($channel, '/cache/brand-logo/'.$logoPath)->assertOk();

    expect($logo->headers->get('Content-Type'))->toBe('image/webp')
        ->and(array_slice(getimagesizefromstring($logo->getContent()), 0, 2))->toBe([320, 80]);

    $icon = $this->getOnChannel($channel, '/cache/brand-icon/'.$iconPath)->assertOk();

    expect($icon->headers->get('Content-Type'))->toBe('image/png')
        ->and(array_slice(getimagesizefromstring($icon->getContent()), 0, 2))->toBe([180, 180]);
});

// ============================================================================
// Home Page Loading
// ============================================================================

it('should embed the carousel products and categories and load the font from the theme build', function () {
    $channel = $this->createAquaVaultChannel();

    seed(SectionTableSeeder::class);

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee(':initial-products=', false)
        ->assertSee(':initial-categories=', false)
        ->assertSee('build/assets/archivo-latin-', false)
        ->assertDontSee('fonts.googleapis.com', false);
});

it('should answer a listing url with its product cards less the excluded product', function () {
    $this->createSimpleProduct();

    $this->createSimpleProduct();

    $carouselData = app(CarouselData::class);

    $src = route('shop.api.products.index', ['sort' => 'name-asc', 'limit' => 12]);

    $firstId = $carouselData->products($src)[0]['id'];

    expect($carouselData->products($src, 8, $firstId))
        ->toBeArray()
        ->not->toBeEmpty()
        ->each(fn ($product) => $product->id->not->toBe($firstId));
});

it('should leave search and related product urls to the browser to fetch', function () {
    $product = $this->createSimpleProduct();

    $carouselData = app(CarouselData::class);

    expect($carouselData->products(route('shop.api.products.index', ['query' => 'tetra'])))->toBeNull()
        ->and($carouselData->products(route('shop.api.products.related.index', $product->id)))->toBeNull()
        ->and($carouselData->categories(route('shop.api.products.index')))->toBeNull();
});
