<?php

namespace AquaVault\Aquascape\Support;

use Webkul\Product\Repositories\ProductRepository;

class HeroSlides
{
    /**
     * The plants this theme has its own hero picture for, by sku.
     */
    public const PICTURES = [
        'demo-java-fern' => 'java-fern',
        'demo-ludwigia-super-red' => 'ludwigia-super-red',
        'demo-amazon-sword' => 'amazon-sword',
        'demo-cryptocoryne-wendtii' => 'cryptocoryne-wendtii',
        'demo-anubias-nana' => 'anubias-nana',
        'demo-amazon-frogbit' => 'amazon-frogbit',
    ];

    /**
     * Create a new instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected PlantFacts $plantFacts,
    ) {}

    /**
     * Get what the hero shows for each slide, leaving out any whose product is missing or hidden.
     *
     * @param  array<int, array<string, mixed>>  $slides
     * @return list<array<string, mixed>>
     */
    public function for(array $slides): array
    {
        return collect($slides)
            ->map(fn ($slide) => $this->slide((array) $slide))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Get one slide's product, picture and facts, or null when the shopper could not open the product.
     *
     * @param  array<string, mixed>  $slide
     * @return ?array<string, mixed>
     */
    protected function slide(array $slide): ?array
    {
        $sku = (string) ($slide['sku'] ?? '');

        $product = $sku !== '' ? $this->productRepository->findOneByField('sku', $sku) : null;

        if (
            ! $product
            || ! $product->status
            || ! $product->visible_individually
        ) {
            return null;
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'note' => $slide['note'] ?? '',
            'url' => route('shop.product_or_category.index', $product->url_key),
            'price' => core()->currency($product->getTypeInstance()->getMinimalPrice()),
            'isSaleable' => $product->type === 'simple' && $product->isSaleable(),
            'needs' => $this->plantFacts->needsOf($product),
            'color' => $slide['color'],
            'image' => $this->picture($slide, $sku) ?? product_image()->getProductBaseImage($product)['large_image_url'],
        ];
    }

    /**
     * Get the picture uploaded for a slide, or the theme's own for a plant it ships one for.
     *
     * @param  array<string, mixed>  $slide
     */
    protected function picture(array $slide, string $sku): ?string
    {
        if (filled($slide['image'] ?? null)) {
            return bagisto_theme_storage()->url($slide['image']);
        }

        return isset(self::PICTURES[$sku]) ? bagisto_asset('images/vessels/'.self::PICTURES[$sku].'.webp') : null;
    }
}
