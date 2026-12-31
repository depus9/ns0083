<?php

namespace AquaVault\Aquascape\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Webkul\Attribute\Contracts\Attribute;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Category\Repositories\CategoryRepository;

class PlantAttributesSeeder extends Seeder
{
    /**
     * Code of the attribute group the plant fields sit in on the product form.
     */
    public const GROUP_CODE = 'plant_care';

    /**
     * The plant attributes, keyed by code, with the options of each select from least to most demanding.
     */
    public const ATTRIBUTES = [
        'light_level' => ['low', 'medium', 'high'],
        'co2_need' => ['none', 'helpful', 'needed'],
        'plant_position' => ['foreground', 'midground', 'background', 'floating'],
        'growth_rate' => ['slow', 'medium', 'fast'],
        'scientific_name' => [],
        'plant_height' => [],
        'ph_range' => [],
        'plant_origin' => [],
    ];

    /**
     * The attributes the plant listing offers as filters.
     */
    public const FILTERS = ['plant_position', 'light_level', 'co2_need'];

    /**
     * Slug of the category that offers the plant filters.
     */
    public const PLANT_CATEGORY = 'live-plants';

    /**
     * Create a new seeder instance.
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected AttributeFamilyRepository $attributeFamilyRepository,
        protected CategoryRepository $categoryRepository,
    ) {}

    /**
     * Add the plant attributes to the product form and offer them as filters, with mass assignment guarded.
     */
    public function run(): void
    {
        $wasUnguarded = Model::isUnguarded();

        Model::reguard();

        try {
            $attributes = collect(self::ATTRIBUTES)->map(fn ($options, $code) => $this->attribute($code, $options));

            $this->addToDefaultFamily($attributes->values()->all());

            $this->offerAsFilters($attributes->only(self::FILTERS)->pluck('id')->all());
        } finally {
            if ($wasUnguarded) {
                Model::unguard();
            }
        }
    }

    /**
     * Find a plant attribute, creating it with its options the first time.
     *
     * @param  list<string>  $options
     */
    protected function attribute(string $code, array $options): Attribute
    {
        $attribute = $this->attributeRepository->skipCache()->findOneByField('code', $code);

        if ($attribute) {
            return $attribute;
        }

        return $this->attributeRepository->create([
            'code' => $code,
            'admin_name' => $this->label($code, 'name'),
            'en' => ['name' => $this->label($code, 'name')],
            'type' => $options ? 'select' : 'text',
            'position' => 10 + array_search($code, array_keys(self::ATTRIBUTES)),
            'is_required' => 0,
            'is_unique' => 0,
            'value_per_locale' => 0,
            'value_per_channel' => 0,
            'is_filterable' => in_array($code, self::FILTERS) ? 1 : 0,
            'is_configurable' => 0,
            'is_visible_on_front' => 1,
            'is_comparable' => 1,
            'is_user_defined' => 1,
            'options' => collect($options)->map(fn ($option, $index) => [
                'admin_name' => $this->label($code, 'options.'.$option),
                'sort_order' => $index + 1,
                'en' => ['label' => $this->label($code, 'options.'.$option)],
            ])->all(),
        ]);
    }

    /**
     * Put the attributes in a "Plant care" group of the default family, so the product form shows them.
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
                'admin_name' => trans('aquascape::app.seeders.plant-care.group'),
                'en' => ['name' => trans('aquascape::app.seeders.plant-care.group')],
                'column' => 1,
                'position' => $family->attribute_groups()->where('column', 1)->max('position') + 1,
                'is_user_defined' => 1,
            ]);

        $group->custom_attributes()->syncWithoutDetaching(collect($attributes)->mapWithKeys(fn ($attribute, $index) => [
            $attribute->id => ['position' => $index + 1],
        ])->all());
    }

    /**
     * Offer the attributes as filters on the plant category and its subcategories, where that category exists.
     *
     * @param  list<int>  $attributeIds
     */
    protected function offerAsFilters(array $attributeIds): void
    {
        $category = $this->categoryRepository->findBySlug(self::PLANT_CATEGORY);

        if (! $category) {
            return;
        }

        foreach ($category->descendants->prepend($category) as $listing) {
            $listing->filterableAttributes()->syncWithoutDetaching($attributeIds);
        }
    }

    /**
     * Get the English label of an attribute's name or option, whose key is the kebab-case form of its code.
     */
    protected function label(string $code, string $key): string
    {
        return trans('aquascape::app.seeders.plant-care.'.str_replace('_', '-', $code).'.'.$key);
    }
}
