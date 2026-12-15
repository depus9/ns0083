<?php

namespace AquaVault\Theme\Support;

use Illuminate\Support\Collection;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductRepository;

class ProductFacts
{
    /**
     * The select attributes a product card shows as chips, in display order.
     */
    public const CHIP_ATTRIBUTES = ['care_level', 'temperament'];

    /**
     * Create a new instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected AttributeRepository $attributeRepository,
        protected AttributeOptionRepository $attributeOptionRepository,
    ) {}

    /**
     * Add each product card's category label and care chips under `facts`, leaving any other entry as it is.
     *
     * @param  array<int, mixed>  $cards
     * @return array<int, mixed>
     */
    public function attach(array $cards): array
    {
        $ids = collect($cards)
            ->map(fn ($card) => is_array($card) ? ($card['id'] ?? null) : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return $cards;
        }

        $facts = $this->forProducts($ids);

        return array_map(function ($card) use ($facts) {
            if (
                ! is_array($card)
                || ! isset($card['id'])
            ) {
                return $card;
            }

            return [...$card, 'facts' => $facts[$card['id']] ?? ['category' => null, 'chips' => []]];
        }, $cards);
    }

    /**
     * Get the deepest category name and the care chip labels of each product, keyed by product id.
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, array{category: ?string, chips: list<string>}>
     */
    public function forProducts(array $ids): array
    {
        $attributes = $this->attributeRepository->findWhereIn('code', self::CHIP_ATTRIBUTES)->keyBy('id');

        $products = $this->productRepository
            ->with([
                'categories.translations',
                'attribute_values' => fn ($query) => $query->whereIn('attribute_id', $attributes->keys()->all()),
            ])
            ->findWhereIn('id', $ids);

        $labels = $this->optionLabels($products->flatMap->attribute_values->pluck('integer_value'));

        return $products->mapWithKeys(fn ($product) => [
            $product->id => [
                'category' => $product->categories
                    ->whereNotNull('parent_id')
                    ->sortByDesc('_lft')
                    ->first()
                    ?->name,
                'chips' => $product->attribute_values
                    ->sortBy(fn ($value) => array_search($attributes[$value->attribute_id]->code, self::CHIP_ATTRIBUTES))
                    ->map(fn ($value) => $labels[$value->integer_value] ?? null)
                    ->filter()
                    ->values()
                    ->all(),
            ],
        ])->all();
    }

    /**
     * Get the storefront label of each attribute option, keyed by option id.
     *
     * @return Collection<int, string>
     */
    protected function optionLabels(Collection $optionIds): Collection
    {
        $optionIds = $optionIds->filter()->unique()->values();

        if ($optionIds->isEmpty()) {
            return collect();
        }

        return $this->attributeOptionRepository
            ->with('translations')
            ->findWhereIn('id', $optionIds->all())
            ->mapWithKeys(fn ($option) => [$option->id => $option->label ?: $option->admin_name]);
    }
}
