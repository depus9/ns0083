<?php

namespace AquaVault\Theme\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Category\Contracts\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Contracts\Channel;
use Webkul\Inventory\Repositories\InventorySourceRepository;
use Webkul\Product\Repositories\ProductRepository;

class DemoCatalogSeeder extends Seeder
{
    /**
     * Prefix every demo sku carries, so the demo catalog can be told apart and removed.
     */
    public const SKU_PREFIX = 'demo-';

    /**
     * Folder holding the demo artwork, one webp per product and per category.
     */
    public const IMAGE_PATH = __DIR__.'/demo-images';

    /**
     * Create a new seeder instance.
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected CategoryRepository $categoryRepository,
        protected InventorySourceRepository $inventorySourceRepository,
        protected ProductRepository $productRepository,
    ) {}

    /**
     * Seed the demo aquarium catalog on the default channel once, with mass assignment guarded as an admin save is,
     * because seeders run unguarded and the repositories rely on each model's fillable list to drop form-only keys.
     */
    public function run(): void
    {
        $catalog = require __DIR__.'/demo-catalog.php';

        if ($this->productRepository->findOneByField('sku', self::SKU_PREFIX.$catalog['products'][0]['key'])) {
            return;
        }

        $wasUnguarded = Model::isUnguarded();

        Model::reguard();

        try {
            $this->seedCatalog($catalog);
        } finally {
            if ($wasUnguarded) {
                Model::unguard();
            }
        }

        $this->call(FishCareAttributesSeeder::class);
    }

    /**
     * Create the categories, then the products inside them.
     *
     * @param  array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>}  $catalog
     */
    protected function seedCatalog(array $catalog): void
    {
        $channel = core()->getDefaultChannel();

        $categories = $this->seedCategories($catalog['categories'], $channel);

        foreach ($catalog['products'] as $product) {
            $this->seedProduct($product, $categories, $channel);
        }
    }

    /**
     * Create the categories under the channel's root, parents before children, keyed by their catalog key.
     *
     * @param  list<array{key: string, name: string, parent: ?string}>  $definitions
     * @return array<string, Category>
     */
    protected function seedCategories(array $definitions, Channel $channel): array
    {
        $priceAttributeId = $this->attributeRepository->findOneByField('code', 'price')?->id;

        $categories = [];

        foreach ($definitions as $position => $definition) {
            $category = $this->categoryRepository->create([
                'locale' => 'all',
                'name' => $definition['name'],
                'slug' => $definition['key'],
                'description' => '',
                'status' => 1,
                'position' => $position + 1,
                'display_mode' => 'products_only',
                'parent_id' => $definition['parent']
                    ? $categories[$definition['parent']]->id
                    : $channel->root_category_id,
                'attributes' => array_filter([$priceAttributeId]),
            ]);

            $this->storeCategoryLogo($category, $definition['key']);

            $categories[$definition['key']] = $category;
        }

        return $categories;
    }

    /**
     * Create one simple product with its price, stock, image and categories, then index it as an admin save would.
     *
     * @param  array{key: string, name: string, category: string, price: float, special_price: ?float, qty: int, featured: bool, new: bool, description: string}  $definition
     * @param  array<string, Category>  $categories
     */
    protected function seedProduct(array $definition, array $categories, Channel $channel): void
    {
        $sku = self::SKU_PREFIX.$definition['key'];

        Event::dispatch('catalog.product.create.before');

        $product = $this->productRepository->create([
            'type' => 'simple',
            'attribute_family_id' => 1,
            'sku' => $sku,
        ]);

        Event::dispatch('catalog.product.create.after', $product);

        $category = $categories[$definition['category']];

        Event::dispatch('catalog.product.update.before', $product->id);

        $product = $this->productRepository->update([
            'channel' => $channel->code,
            'locale' => $channel->default_locale->code,
            'sku' => $sku,
            'name' => $definition['name'],
            'url_key' => $definition['key'],
            'short_description' => '<p>'.e($definition['description']).'</p>',
            'description' => '<p>'.e($definition['description']).'</p>',
            'meta_title' => $definition['name'],
            'meta_description' => $definition['description'],
            'price' => $definition['price'],
            'special_price' => $definition['special_price'] ?? '',
            'weight' => 0.2,
            'status' => 1,
            'visible_individually' => 1,
            'guest_checkout' => 1,
            'manage_stock' => 1,
            'new' => $definition['new'],
            'featured' => $definition['featured'],
            'channels' => [$channel->id],
            'categories' => $this->categoryIds($category, $channel),
            'inventories' => [$this->inventorySourceRepository->first()->id => $definition['qty']],
            'images' => [
                'files' => [$this->demoImage($definition['key'])],
            ],
        ], $product->id);

        Event::dispatch('catalog.product.update.after', $product);
    }

    /**
     * The product's own category and, for a subcategory, its parent too, so it lists under both.
     *
     * @return list<int>
     */
    protected function categoryIds(Category $category, Channel $channel): array
    {
        if ($category->parent_id === $channel->root_category_id) {
            return [$category->id];
        }

        return [$category->id, $category->parent_id];
    }

    /**
     * Store a category's demo artwork as its logo, the image the category tiles show.
     */
    protected function storeCategoryLogo(Category $category, string $key): void
    {
        $path = 'categories/'.$category->id.'/'.$key.'.webp';

        Storage::put($path, file_get_contents(self::IMAGE_PATH.'/cat-'.$key.'.webp'));

        $category->logo_path = $path;

        $category->save();
    }

    /**
     * Wrap a product's demo artwork as an upload, the shape the product image repository stores.
     */
    protected function demoImage(string $key): UploadedFile
    {
        $copy = tempnam(sys_get_temp_dir(), 'demo').'.webp';

        copy(self::IMAGE_PATH.'/'.$key.'.webp', $copy);

        return new UploadedFile($copy, $key.'.webp', 'image/webp', null, true);
    }
}
