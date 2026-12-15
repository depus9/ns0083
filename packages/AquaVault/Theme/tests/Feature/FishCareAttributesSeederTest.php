<?php

use AquaVault\Theme\Database\Seeders\DemoCatalogSeeder;
use AquaVault\Theme\Database\Seeders\FishCareAttributesSeeder;
use Illuminate\Support\Facades\Storage;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeGroup;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductAttributeValue;

use function Pest\Laravel\getJson;
use function Pest\Laravel\seed;

beforeEach(function () {
    Storage::fake();
});

/**
 * Get a fish care attribute by its code.
 */
function fishCareAttribute(string $code): Attribute
{
    return Attribute::query()->where('code', $code)->firstOrFail();
}

/**
 * Get the id of a select attribute's option by its English label.
 */
function fishCareOptionId(string $code, string $label): int
{
    return fishCareAttribute($code)->options->firstWhere('admin_name', $label)->id;
}

/**
 * Get the value a product stores for a fish care attribute, read from the column its type uses.
 */
function fishCareValue(Product $product, string $code): mixed
{
    $attribute = fishCareAttribute($code);

    return ProductAttributeValue::query()
        ->where('product_id', $product->id)
        ->where('attribute_id', $attribute->id)
        ->value($attribute->column_name);
}

// ============================================================================
// Fish Care Attributes
// ============================================================================

it('should add the fish care fields to the product form and fill them in for the demo fish', function () {
    seed(DemoCatalogSeeder::class);

    $group = AttributeGroup::query()->where('code', FishCareAttributesSeeder::GROUP_CODE)->firstOrFail();

    expect($group->custom_attributes->pluck('code')->all())->toBe(array_keys(FishCareAttributesSeeder::ATTRIBUTES));

    $neonTetra = Product::query()->where('sku', DemoCatalogSeeder::SKU_PREFIX.'neon-tetra')->firstOrFail();

    expect(fishCareValue($neonTetra, 'care_level'))->toBe(fishCareOptionId('care_level', 'Beginner'))
        ->and(fishCareValue($neonTetra, 'temperament'))->toBe(fishCareOptionId('temperament', 'Peaceful'))
        ->and(fishCareValue($neonTetra, 'adult_size'))->toBe('3 cm')
        ->and(fishCareValue($neonTetra, 'water_temperature'))->toBe('20–26°C');
});

it('should offer care level and temperament as filters on the fish listings, and care level alone on plants', function () {
    seed(DemoCatalogSeeder::class);

    $categoryRepository = app(CategoryRepository::class);

    expect($categoryRepository->findBySlug('tetras')->filterableAttributes->pluck('code')->all())
        ->toContain('care_level', 'temperament')
        ->and($categoryRepository->findBySlug('live-plants')->filterableAttributes->pluck('code')->all())
        ->toContain('care_level')
        ->not->toContain('temperament');

    $tetras = $categoryRepository->findBySlug('tetras');

    $names = collect(getJson(route('shop.api.products.index', [
        'category_id' => $tetras->id,
        'care_level' => fishCareOptionId('care_level', 'Intermediate'),
    ]))->assertOk()->json('data'))->pluck('name')->sort()->values()->all();

    expect($names)->toBe(['Cardinal Tetra', 'Rummy Nose Tetra']);
});

it('should leave the attributes, group and values as they are when seeded again', function () {
    seed(DemoCatalogSeeder::class);

    seed(FishCareAttributesSeeder::class);

    $neonTetra = Product::query()->where('sku', DemoCatalogSeeder::SKU_PREFIX.'neon-tetra')->firstOrFail();

    expect(Attribute::query()->whereIn('code', array_keys(FishCareAttributesSeeder::ATTRIBUTES))->count())->toBe(4)
        ->and(AttributeGroup::query()->where('code', FishCareAttributesSeeder::GROUP_CODE)->count())->toBe(1)
        ->and(ProductAttributeValue::query()
            ->where('product_id', $neonTetra->id)
            ->where('attribute_id', fishCareAttribute('care_level')->id)
            ->count())->toBe(1);
});
