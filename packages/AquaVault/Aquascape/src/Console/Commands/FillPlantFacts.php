<?php

namespace AquaVault\Aquascape\Console\Commands;

use AquaVault\Aquascape\Database\Seeders\PlantAttributesSeeder;
use AquaVault\Aquascape\Support\PlantFactWriter;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Repositories\ProductRepository;

class FillPlantFacts extends Command
{
    /**
     * The names of the values in the plant library, in the order it lists them.
     */
    protected const COLUMNS = ['care_level', 'light_level', 'co2_need', 'plant_position', 'growth_rate', 'scientific_name', 'plant_height'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'aquascape:fill-plants
        {--category='.PlantAttributesSeeder::PLANT_CATEGORY.' : Address of the category the plants are listed in}
        {--apply : Save the facts instead of only showing them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill in light, CO2 and place in the tank for plants recognised by name';

    /**
     * Match the store's plants to the library, leaving any plant that already has its light filled in alone.
     */
    public function handle(
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        PlantFactWriter $writer,
        PlantAttributesSeeder $attributes,
    ): int {
        $category = $categoryRepository->findBySlug((string) $this->option('category'));

        if (! $category) {
            $this->error(trans('aquascape::app.commands.no-category', ['slug' => $this->option('category')]));

            return self::FAILURE;
        }

        if ($this->option('apply')) {
            $attributes->run();
        }

        $categoryIds = $category->descendants->pluck('id')->push($category->id)->all();

        $plants = $productRepository
            ->scopeQuery(fn ($query) => $query
                ->whereNull('parent_id')
                ->whereHas('categories', fn ($categories) => $categories->whereIn('categories.id', $categoryIds)))
            ->all()
            ->filter(fn ($product) => blank($product->light_level))
            ->map(fn ($product) => ['product' => $product, 'facts' => $this->factsFor((string) $product->name)]);

        [$known, $unknown] = $plants->partition(fn ($plant) => $plant['facts'] !== null);

        $this->table(
            ['Plant', 'Care', 'Light', 'CO2', 'Place', 'Growth'],
            $known->map(fn ($plant) => [$plant['product']->name, ...array_slice(array_values($plant['facts']), 0, 5)])->all(),
        );

        $this->info(trans('aquascape::app.commands.plants-found', ['count' => $known->count()]));

        $this->listUnknown($unknown);

        if (! $this->option('apply')) {
            $this->comment(trans('aquascape::app.commands.preview'));

            return self::SUCCESS;
        }

        $known->each(fn ($plant) => $writer->write($plant['product'], $plant['facts']));

        ResponseCache::clear();

        return self::SUCCESS;
    }

    /**
     * Get the facts of the longest library name found in a product's name, or null when none is.
     *
     * @return ?array<string, string>
     */
    protected function factsFor(string $name): ?array
    {
        $match = collect(require __DIR__.'/../../Support/plant-library.php')
            ->filter(fn ($values, $words) => str($name)->lower()->contains((string) $words))
            ->sortByDesc(fn ($values, $words) => strlen((string) $words))
            ->first();

        return $match ? array_combine(self::COLUMNS, $match) : null;
    }

    /**
     * Name the plants the library does not know.
     *
     * @param  Collection<int, array{product: object, facts: null}>  $unknown
     */
    protected function listUnknown(Collection $unknown): void
    {
        if ($unknown->isEmpty()) {
            return;
        }

        $this->warn(trans('aquascape::app.commands.plants-unknown'));

        $unknown->each(fn ($plant) => $this->line('  '.$plant['product']->name));
    }
}
