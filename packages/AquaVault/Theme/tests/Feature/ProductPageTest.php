<?php

use AquaVault\Theme\Database\Seeders\FishCareAttributesSeeder;
use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use Illuminate\Support\Facades\Event;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Product\Models\ProductAttributeValue;
use Webkul\Product\Models\ProductInventory;

use function Pest\Laravel\seed;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();

    core()->getDefaultChannel()->update(['theme' => SectionTableSeeder::THEME_CODE]);

    Core::clearResolvedInstance(BaseCore::class);
});

// ============================================================================
// Product Page
// ============================================================================

it('should render the product page with its category breadcrumb, purchase panel and information panels', function () {
    $product = $this->createSimpleProduct();

    $category = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Tetras']), 'translations')
        ->create(['parent_id' => core()->getDefaultChannel()->root_category_id]);

    $product->categories()->sync([$category->id]);

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSeeInOrder([
            trans('aquavault::app.listing.home'),
            'Tetras',
            $product->name,
        ])
        ->assertSee(trans('aquavault::app.products.view.sku', ['sku' => $product->sku]))
        ->assertSee(trans('aquavault::app.products.view.delivery.title'), false)
        ->assertSee(trans('aquavault::app.products.view.specifications'))
        ->assertSee(trans('aquavault::app.products.view.reviews'), false)
        ->assertSee(trans('aquavault::app.products.card.in-stock'))
        ->assertDontSee('@click="scrollToReview"', false);
});

it('should offer share links that carry the encoded product url', function () {
    $product = $this->createSimpleProduct();

    $encodedUrl = rawurlencode(route('shop.product_or_category.index', $product->url_key));

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSee(trans('aquavault::app.products.view.share.title'))
        ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.$encodedUrl, false)
        ->assertSee('https://t.me/share/url?url='.$encodedUrl, false);
});

it('should mark a product without stock as out of stock', function () {
    $product = $this->createSimpleProduct();

    ProductInventory::where('product_id', $product->id)->update(['qty' => 0]);

    Event::dispatch('catalog.product.update.after', $product);

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSee(trans('aquavault::app.products.view.stock.out'));
});

it('should sum up the care needs of a fish under the price in the order the attributes are seeded', function () {
    seed(FishCareAttributesSeeder::class);

    $product = $this->createSimpleProduct();

    foreach (['water_temperature' => '22–26°C', 'adult_size' => '4 cm'] as $code => $value) {
        ProductAttributeValue::query()->create([
            'product_id' => $product->id,
            'attribute_id' => Attribute::query()->where('code', $code)->value('id'),
            'text_value' => $value,
        ]);
    }

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSeeInOrder([
            trans('aquavault::app.products.view.care-summary'),
            trans('aquavault::app.seeders.fish-care.adult-size.name'),
            '4 cm',
            trans('aquavault::app.seeders.fish-care.water-temperature.name'),
            '22–26°C',
        ]);
});

it('should leave the care summary out for a product without care details', function () {
    $product = $this->createSimpleProduct();

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertDontSee(trans('aquavault::app.products.view.care-summary'));
});

it('should offer a mobile buy bar that adds a simple product straight to the cart', function () {
    $product = $this->createSimpleProduct();

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSee('class="av-buy-bar md:hidden"', false)
        ->assertSee('ref="buyRow"', false)
        ->assertDontSee(trans('aquavault::app.products.view.choose-options'));
});

it('should leave the mobile buy bar out for a product that cannot be bought', function () {
    $product = $this->createSimpleProduct();

    ProductInventory::where('product_id', $product->id)->update(['qty' => 0]);

    Event::dispatch('catalog.product.update.after', $product);

    $this->get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertDontSee('class="av-buy-bar md:hidden"', false);
});
