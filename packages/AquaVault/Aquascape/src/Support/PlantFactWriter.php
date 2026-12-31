<?php

namespace AquaVault\Aquascape\Support;

use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Repositories\ProductRepository;

class PlantFactWriter
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected ProductRepository $productRepository,
    ) {}

    /**
     * Save a plant's facts, turning each select's option name into its id.
     *
     * @param  array<string, string>  $values
     */
    public function write(Product $product, array $values): void
    {
        $data = collect($values)
            ->map(function ($value, $code) {
                $attribute = $this->attributeRepository->findOneByField('code', $code);

                if ($attribute?->type !== 'select') {
                    return $attribute ? $value : null;
                }

                return $attribute->options->first(fn ($option) => str($option->admin_name)->lower()->startsWith($this->optionStart($code, $value)))?->id;
            })
            ->filter()
            ->all();

        $product = $this->productRepository->update($data, $product->id, array_keys($data));

        Event::dispatch('catalog.product.update.after', $product);
    }

    /**
     * Get the lowercase admin name of an option, as this theme or the parent theme seeded it.
     */
    protected function optionStart(string $code, string $value): string
    {
        $key = 'aquascape::app.seeders.plant-care.'.str_replace('_', '-', $code).'.options.'.$value;

        return str(trans()->has($key) ? trans($key) : $value)->lower()->value();
    }
}
