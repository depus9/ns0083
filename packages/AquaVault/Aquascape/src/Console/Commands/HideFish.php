<?php

namespace AquaVault\Aquascape\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Repositories\ProductRepository;

class HideFish extends Command
{
    /**
     * File on the local disk that remembers what was hidden, so it can be brought back.
     */
    public const RECORD = 'aquascape/hidden-fish.json';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'aquascape:hide-fish
        {--category=* : Address of a category to hide, with everything in it (live-fish and fish-food when left out)}
        {--apply : Hide them instead of only showing what would be hidden}
        {--undo : Bring back what this command hid}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hide the fish categories and their products from the shop, without deleting anything';

    /**
     * Create a new command instance.
     */
    public function __construct(
        protected CategoryRepository $categoryRepository,
        protected ProductRepository $productRepository,
    ) {
        parent::__construct();
    }

    /**
     * Hide the visible fish categories and the products listed nowhere else, or bring them back.
     */
    public function handle(): int
    {
        if ($this->option('undo')) {
            return $this->restore();
        }

        $categories = collect($this->option('category') ?: ['live-fish', 'fish-food'])
            ->map(fn ($slug) => $this->categoryRepository->findBySlug($slug))
            ->filter()
            ->flatMap(fn ($category) => $category->descendants->prepend($category))
            ->where('status', 1)
            ->unique('id');

        $categoryIds = $categories->pluck('id')->all();

        $keptIds = [...$categoryIds, core()->getDefaultChannel()->root_category_id];

        $products = $this->productRepository
            ->scopeQuery(fn ($query) => $query
                ->whereNull('parent_id')
                ->whereHas('categories', fn ($listed) => $listed->whereIn('categories.id', $categoryIds))
                ->whereDoesntHave('categories', fn ($listed) => $listed->whereNotIn('categories.id', $keptIds)))
            ->all()
            ->filter(fn ($product) => $product->status);

        $categories->each(fn ($category) => $this->line('  '.$category->name));

        $counts = ['categories' => $categories->count(), 'products' => $products->count()];

        if (! $this->option('apply')) {
            $this->info(trans('aquascape::app.commands.fish-to-hide', $counts));

            $this->comment(trans('aquascape::app.commands.preview'));

            return self::SUCCESS;
        }

        $record = $this->record();

        Storage::disk('local')->put(self::RECORD, json_encode([
            'categories' => [...$record['categories'], ...$categoryIds],
            'products' => [...$record['products'], ...$products->pluck('id')->all()],
        ]));

        $this->show($categoryIds, $products->pluck('id')->all(), false);

        $this->info(trans('aquascape::app.commands.fish-hidden', $counts));

        return self::SUCCESS;
    }

    /**
     * Show again everything this command hid, then forget it.
     */
    protected function restore(): int
    {
        $record = $this->record();

        if (! $record['categories'] && ! $record['products']) {
            $this->info(trans('aquascape::app.commands.nothing-hidden'));

            return self::SUCCESS;
        }

        $this->show($record['categories'], $record['products'], true);

        Storage::disk('local')->delete(self::RECORD);

        $this->info(trans('aquascape::app.commands.fish-restored', [
            'categories' => count($record['categories']),
            'products' => count($record['products']),
        ]));

        return self::SUCCESS;
    }

    /**
     * Get what is hidden so far.
     *
     * @return array{categories: list<int>, products: list<int>}
     */
    protected function record(): array
    {
        return json_decode((string) Storage::disk('local')->get(self::RECORD), true) ?? ['categories' => [], 'products' => []];
    }

    /**
     * Turn categories and products on or off, telling the store so its listings and page cache follow.
     *
     * @param  list<int>  $categoryIds
     * @param  list<int>  $productIds
     */
    protected function show(array $categoryIds, array $productIds, bool $isShown): void
    {
        foreach ($this->categoryRepository->findWhereIn('id', $categoryIds) as $category) {
            $category->status = (int) $isShown;

            $category->save();

            Event::dispatch('catalog.category.update.after', $category);
        }

        foreach ($this->productRepository->findWhereIn('id', $productIds) as $product) {
            $product = $this->productRepository->update(['status' => (int) $isShown], $product->id, ['status']);

            Event::dispatch('catalog.product.update.after', $product);
        }

        ResponseCache::clear();
    }
}
