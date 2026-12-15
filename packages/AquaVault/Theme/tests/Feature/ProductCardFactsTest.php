<?php

use AquaVault\Theme\Database\Seeders\FishCareAttributesSeeder;
use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use Illuminate\Support\Facades\Event;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Product\Models\ProductAttributeValue;

use function Pest\Laravel\seed;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();

    seed(FishCareAttributesSeeder::class);
});

function productWithCareFacts(object $testCase): array
{
    $product = $testCase->createSimpleProduct();

    $parent = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Live Fish']), 'translations')
        ->create(['parent_id' => core()->getDefaultChannel()->root_category_id]);

    $category = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Dwarf Cichlids']), 'translations')
        ->create(['parent_id' => $parent->id]);

    $product->categories()->sync([$parent->id, $category->id]);

    $options = [];

    foreach (['temperament' => 1, 'care_level' => 3] as $code => $sortOrder) {
        $attributeId = Attribute::query()->where('code', $code)->value('id');

        $options[$code] = AttributeOption::query()
            ->where('attribute_id', $attributeId)
            ->where('sort_order', $sortOrder)
            ->firstOrFail();

        ProductAttributeValue::query()->create([
            'product_id' => $product->id,
            'attribute_id' => $attributeId,
            'integer_value' => $options[$code]->id,
        ]);
    }

    Event::dispatch('catalog.product.update.after', $product);

    return [
        'product' => $product,
        'category' => $category,
        'careLevel' => $options['care_level'],
        'temperament' => $options['temperament'],
    ];
}

// ============================================================================
// Product Listing Api
// ============================================================================

it('should give each listed product its deepest category and its care chips in display order', function () {
    core()->getDefaultChannel()->update(['theme' => SectionTableSeeder::THEME_CODE]);

    Core::clearResolvedInstance(BaseCore::class);

    $fixture = productWithCareFacts($this);

    $this->getJson(route('shop.api.products.index', ['category_id' => $fixture['category']->id]))
        ->assertOk()
        ->assertJsonPath('data.0.id', $fixture['product']->id)
        ->assertJsonPath('data.0.facts.category', 'Dwarf Cichlids')
        ->assertJsonPath('data.0.facts.chips', [
            $fixture['careLevel']->admin_name,
            $fixture['temperament']->admin_name,
        ]);
});

it('should leave the product listing untouched on a channel running another theme', function () {
    core()->getDefaultChannel()->update(['theme' => 'default']);

    Core::clearResolvedInstance(BaseCore::class);

    $fixture = productWithCareFacts($this);

    $this->getJson(route('shop.api.products.index', ['category_id' => $fixture['category']->id]))
        ->assertOk()
        ->assertJsonPath('data.0.id', $fixture['product']->id)
        ->assertJsonMissingPath('data.0.facts');
});
