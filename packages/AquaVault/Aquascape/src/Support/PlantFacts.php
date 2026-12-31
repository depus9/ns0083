<?php

namespace AquaVault\Aquascape\Support;

use AquaVault\Theme\Support\ProductFacts;
use Illuminate\Support\Collection;
use Webkul\Product\Contracts\Product;

class PlantFacts extends ProductFacts
{
    /**
     * Code of the theme the plant facts are shown on.
     */
    public const THEME_CODE = 'aquascape';

    /**
     * The select attributes that say what a plant needs, in display order.
     */
    public const NEEDS = ['light_level', 'co2_need', 'plant_position'];

    /**
     * Whether the storefront is being drawn with this theme.
     */
    public function isThemeActive(): bool
    {
        return themes()->current()?->code === self::THEME_CODE;
    }

    /**
     * Get each product's card facts, with what the plant needs added under `needs` on this theme.
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, array<string, mixed>>
     */
    public function forProducts(array $ids): array
    {
        $facts = parent::forProducts($ids);

        if (! $this->isThemeActive()) {
            return $facts;
        }

        $attributes = $this->needAttributes();

        $products = $this->productRepository
            ->with(['attribute_values' => fn ($query) => $query->whereIn('attribute_id', $attributes->pluck('id')->all())])
            ->findWhereIn('id', $ids);

        foreach ($products as $product) {
            $facts[$product->id]['needs'] = $this->needsOf($product);
        }

        return $facts;
    }

    /**
     * Get what one plant needs, keyed by attribute code, leaving out anything not filled in.
     *
     * @return array<string, array{label: string, rank: int}>
     */
    public function needsOf(Product $product): array
    {
        return $this->needAttributes()
            ->mapWithKeys(function ($attribute) use ($product) {
                $optionId = $product->attribute_values->firstWhere('attribute_id', $attribute->id)?->integer_value;

                $options = $attribute->options->sortBy('sort_order')->values();

                $rank = $options->search(fn ($option) => $option->id === $optionId);

                if ($rank === false) {
                    return [];
                }

                return [$attribute->code => [
                    'label' => $options[$rank]->label ?: $options[$rank]->admin_name,
                    'rank' => $rank,
                ]];
            })
            ->all();
    }

    /**
     * Get the options of light and CO2 with their place on the scale, for asking only for plants that suit a tank.
     *
     * @return array<string, list<array{id: int, rank: int}>>
     */
    public function needOptions(): array
    {
        return $this->needAttributes()
            ->whereIn('code', ['light_level', 'co2_need'])
            ->mapWithKeys(fn ($attribute) => [
                $attribute->code => $attribute->options
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn ($option, $rank) => ['id' => $option->id, 'rank' => $rank])
                    ->all(),
            ])
            ->all();
    }

    /**
     * Get the need attributes that exist, with their options, in display order.
     */
    protected function needAttributes(): Collection
    {
        return $this->attributeRepository
            ->with('options.translations')
            ->findWhereIn('code', self::NEEDS)
            ->sortBy(fn ($attribute) => array_search($attribute->code, self::NEEDS))
            ->values();
    }
}
