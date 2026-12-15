<?php

namespace AquaVault\Theme\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Contracts\Attribute;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Repositories\ProductRepository;

class FishCareAttributesSeeder extends Seeder
{
    /**
     * Code of the attribute group the fish care fields sit in on the product form.
     */
    public const GROUP_CODE = 'fish_care';

    /**
     * The fish care attributes, keyed by code, with their options where they are a select.
     */
    public const ATTRIBUTES = [
        'care_level' => [
            'type' => 'select',
            'is_filterable' => 1,
            'options' => ['beginner', 'intermediate', 'expert'],
        ],
        'temperament' => [
            'type' => 'select',
            'is_filterable' => 1,
            'options' => ['peaceful', 'semi-aggressive', 'aggressive'],
        ],
        'adult_size' => [
            'type' => 'text',
            'is_filterable' => 0,
            'options' => [],
        ],
        'water_temperature' => [
            'type' => 'text',
            'is_filterable' => 0,
            'options' => [],
        ],
    ];

    /**
     * Categories whose listing offers the fish care filters, with the filters each offers.
     */
    public const CATEGORY_FILTERS = [
        'live-fish' => ['care_level', 'temperament'],
        'inverts' => ['care_level', 'temperament'],
        'live-plants' => ['care_level'],
    ];

    /**
     * Create a new seeder instance.
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected AttributeFamilyRepository $attributeFamilyRepository,
        protected CategoryRepository $categoryRepository,
        protected ProductRepository $productRepository,
    ) {}

    /**
     * Add the fish care attributes, offer them as filters, and fill them in for the demo catalog, with mass assignment guarded.
     */
    public function run(): void
    {
        $wasUnguarded = Model::isUnguarded();

        Model::reguard();

        try {
            $attributes = collect(self::ATTRIBUTES)->map(fn ($definition, $code) => $this->attribute($code, $definition));

            $this->addToDefaultFamily($attributes->values()->all());

            $this->offerAsFilters($attributes->all());

            $this->fillDemoProducts($attributes->all());
        } finally {
            if ($wasUnguarded) {
                Model::unguard();
            }
        }
    }

    /**
     * Find a fish care attribute, creating it with its options the first time.
     *
     * @param  array{type: string, is_filterable: int, options: list<string>}  $definition
     */
    protected function attribute(string $code, array $definition): Attribute
    {
        $attribute = $this->attributeRepository->skipCache()->findOneByField('code', $code);

        if ($attribute) {
            return $attribute;
        }

        return $this->attributeRepository->create([
            'code' => $code,
            'admin_name' => $this->label($code, 'name'),
            'en' => ['name' => $this->label($code, 'name')],
            'type' => $definition['type'],
            'position' => array_search($code, array_keys(self::ATTRIBUTES)) + 1,
            'is_required' => 0,
            'is_unique' => 0,
            'value_per_locale' => 0,
            'value_per_channel' => 0,
            'is_filterable' => $definition['is_filterable'],
            'is_configurable' => 0,
            'is_visible_on_front' => 1,
            'is_comparable' => 1,
            'is_user_defined' => 1,
            'options' => collect($definition['options'])->values()->map(fn ($option, $index) => [
                'admin_name' => $this->label($code, 'options.'.$option),
                'sort_order' => $index + 1,
                'en' => ['label' => $this->label($code, 'options.'.$option)],
            ])->all(),
        ]);
    }

    /**
     * Put the attributes in a "Fish care" group of the default family, so the product form shows them.
     *
     * @param  list<Attribute>  $attributes
     */
    protected function addToDefaultFamily(array $attributes): void
    {
        $family = $this->attributeFamilyRepository->findOneByField('code', 'default');

        if (! $family) {
            return;
        }

        $group = $family->attribute_groups()->where('code', self::GROUP_CODE)->first()
            ?? $family->attribute_groups()->create([
                'code' => self::GROUP_CODE,
                'admin_name' => trans('aquavault::app.seeders.fish-care.group'),
                'en' => ['name' => trans('aquavault::app.seeders.fish-care.group')],
                'column' => 1,
                'position' => $family->attribute_groups()->where('column', 1)->max('position') + 1,
                'is_user_defined' => 1,
            ]);

        $group->custom_attributes()->syncWithoutDetaching(collect($attributes)->mapWithKeys(fn ($attribute, $index) => [
            $attribute->id => ['position' => $index + 1],
        ])->all());
    }

    /**
     * Offer the select attributes as filters on the fish, invertebrate and plant listings and their subcategories.
     *
     * @param  array<string, Attribute>  $attributes
     */
    protected function offerAsFilters(array $attributes): void
    {
        foreach (self::CATEGORY_FILTERS as $slug => $codes) {
            $category = $this->categoryRepository->findBySlug($slug);

            if (! $category) {
                continue;
            }

            $attributeIds = collect($codes)->map(fn ($code) => $attributes[$code]->id)->all();

            foreach ($category->descendants->prepend($category) as $listing) {
                $listing->filterableAttributes()->syncWithoutDetaching($attributeIds);
            }
        }
    }

    /**
     * Fill in the fish care values of the demo products that exist and have none yet.
     *
     * @param  array<string, Attribute>  $attributes
     */
    protected function fillDemoProducts(array $attributes): void
    {
        $care = require __DIR__.'/demo-fish-care.php';

        foreach ($care as $key => $values) {
            $product = $this->productRepository->findOneByField('sku', DemoCatalogSeeder::SKU_PREFIX.$key);

            if (
                ! $product
                || $product->attribute_values->whereIn('attribute_id', collect($attributes)->pluck('id'))->isNotEmpty()
            ) {
                continue;
            }

            $data = collect($values)->map(fn ($value, $code) => $attributes[$code]->type === 'select'
                ? $attributes[$code]->options->firstWhere('admin_name', $this->label($code, 'options.'.$value))?->id
                : $value
            )->all();

            $product = $this->productRepository->update($data, $product->id, array_keys($data));

            Event::dispatch('catalog.product.update.after', $product);
        }
    }

    /**
     * Get the English label of an attribute's name or option, whose key is the kebab-case form of its code.
     */
    protected function label(string $code, string $key): string
    {
        return trans('aquavault::app.seeders.fish-care.'.str_replace('_', '-', $code).'.'.$key);
    }
}
