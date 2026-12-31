<?php

namespace AquaVault\Aquascape\Database\Seeders;

use AquaVault\Aquascape\Support\PlantFactWriter;
use AquaVault\Theme\Database\Seeders\DemoCatalogSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Contracts\Category;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Repositories\ProductImageRepository;

class PlantCatalogSeeder extends DemoCatalogSeeder
{
    /**
     * Slug of the category the soil, stone and wood are listed in.
     */
    public const HARDSCAPE_CATEGORY = 'soil-stone-wood';

    /**
     * Folder holding this theme's demo artwork.
     */
    public const ARTWORK_PATH = __DIR__.'/demo-images';

    /**
     * Add the demo plants, soil, stone and wood once, leaving every product that is not a demo one alone.
     */
    public function run(): void
    {
        $wasUnguarded = Model::isUnguarded();

        Model::reguard();

        try {
            $catalog = require __DIR__.'/plant-catalog.php';

            $this->seedPlants($catalog['plants']);

            $this->seedHardscape($catalog['hardscape']);
        } finally {
            if ($wasUnguarded) {
                Model::unguard();
            }
        }
    }

    /**
     * Create each missing demo plant, then give every demo plant its artwork and plant facts.
     *
     * @param  array<string, array<string, mixed>>  $plants
     */
    protected function seedPlants(array $plants): void
    {
        $category = $this->category(PlantAttributesSeeder::PLANT_CATEGORY, trans('aquascape::app.seeders.categories.plants'), 'java-fern');

        foreach ($plants as $key => $plant) {
            $product = $this->findOrSeed($key, $plant['product'] ?? null, $category);

            if (
                ! $product
                || $this->hasPlantFacts($product)
            ) {
                continue;
            }

            $this->replaceImages($product, [$key, 'scene-'.$plant['scene']]);

            app(PlantFactWriter::class)->write($product, $plant['values']);
        }
    }

    /**
     * Create the missing soil, stone and wood products in a category of their own.
     *
     * @param  array<string, array<string, mixed>>  $items
     */
    protected function seedHardscape(array $items): void
    {
        $category = $this->category(self::HARDSCAPE_CATEGORY, trans('aquascape::app.seeders.categories.hardscape'), 'mountain-stone');

        foreach ($items as $key => $item) {
            $this->findOrSeed($key, $item, $category);
        }
    }

    /**
     * Find a demo product by its key, creating it when it has a definition and does not exist yet.
     *
     * @param  ?array<string, mixed>  $definition
     */
    protected function findOrSeed(string $key, ?array $definition, Category $category): ?Product
    {
        $sku = self::SKU_PREFIX.$key;

        $product = $this->productRepository->findOneByField('sku', $sku);

        if (
            $product
            || ! $definition
        ) {
            return $product;
        }

        $this->seedProduct([
            ...$definition,
            'key' => $key,
            'category' => $category->slug,
            'special_price' => null,
        ], [$category->slug => $category], core()->getDefaultChannel());

        return $this->productRepository->findOneByField('sku', $sku);
    }

    /**
     * Find a category by its slug, creating it under the channel's root when it is missing.
     */
    protected function category(string $slug, string $name, string $artwork): Category
    {
        $category = $this->categoryRepository->findBySlug($slug);

        if ($category) {
            return $category;
        }

        $channel = core()->getDefaultChannel();

        $category = $this->categoryRepository->create([
            'locale' => 'all',
            'name' => $name,
            'slug' => $slug,
            'description' => '',
            'status' => 1,
            'position' => 20,
            'display_mode' => 'products_only',
            'parent_id' => $channel->root_category_id,
            'attributes' => array_filter([$this->attributeRepository->findOneByField('code', 'price')?->id]),
        ]);

        $path = 'categories/'.$category->id.'/'.$slug.'.webp';

        Storage::put($path, file_get_contents(self::ARTWORK_PATH.'/'.$artwork.'.webp'));

        $category->logo_path = $path;

        $category->save();

        return $category;
    }

    /**
     * Whether a product already says how much light it needs, so a filled-in plant is never overwritten.
     */
    protected function hasPlantFacts(Product $product): bool
    {
        return filled($product->light_level);
    }

    /**
     * Replace a demo product's pictures with this theme's artwork.
     *
     * @param  list<string>  $names
     */
    protected function replaceImages(Product $product, array $names): void
    {
        app(ProductImageRepository::class)->upload([
            'images' => ['files' => collect($names)->mapWithKeys(fn ($name) => ['new_'.$name => $this->demoImage($name)])->all()],
        ], $product, 'images');
    }

    /**
     * Wrap a piece of this theme's demo artwork as an upload, the shape the product image repository stores.
     */
    protected function demoImage(string $key): UploadedFile
    {
        $copy = tempnam(sys_get_temp_dir(), 'demo').'.webp';

        copy(self::ARTWORK_PATH.'/'.$key.'.webp', $copy);

        return new UploadedFile($copy, $key.'.webp', 'image/webp', null, true);
    }
}
