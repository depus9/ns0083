<?php

namespace AquaVault\Aquascape\Database\Seeders;

use AquaVault\Aquascape\Sections\PlantHero;
use AquaVault\Aquascape\Sections\PlantPlaces;
use AquaVault\Aquascape\Sections\TankBuilder;
use AquaVault\Aquascape\Sections\TankStyles;
use AquaVault\Aquascape\Support\PlantFacts;
use AquaVault\Theme\Sections\FooterLinks;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Theme\Enums\SectionTypeEnum;

class AquascapeSectionSeeder extends Seeder
{
    /**
     * The hero's plants, each with the colour behind it.
     */
    public const HERO_PLANTS = [
        'java-fern' => '#cfe4d6',
        'ludwigia-super-red' => '#f6d0c2',
        'amazon-sword' => '#dee8b8',
        'cryptocoryne-wendtii' => '#f0e0be',
        'anubias-nana' => '#c6e0e4',
        'amazon-frogbit' => '#d6e8ec',
    ];

    /**
     * Seed the starter sections on every channel that has none for this theme yet.
     */
    public function run(): void
    {
        foreach (DB::table('channels')->pluck('id') as $channelId) {
            $hasSections = DB::table('theme_sections')
                ->where('channel_id', $channelId)
                ->where('theme_code', PlantFacts::THEME_CODE)
                ->exists();

            if (! $hasSections) {
                $this->seedChannel($channelId);
            }
        }
    }

    /**
     * Seed the starter sections on one channel, in each of its locales.
     */
    protected function seedChannel(int $channelId): void
    {
        $locales = DB::table('channel_locales')
            ->join('locales', 'locales.id', '=', 'channel_locales.locale_id')
            ->where('channel_locales.channel_id', $channelId)
            ->pluck('locales.code');

        $now = Carbon::now();

        foreach ($this->sections() as $index => [$code, $name, $options]) {
            $sectionId = DB::table('theme_sections')->insertGetId([
                'theme_code' => PlantFacts::THEME_CODE,
                'type' => $code,
                'name' => $name,
                'sort_order' => $index + 1,
                'status' => 1,
                'channel_id' => $channelId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('theme_section_translations')->insert($locales->map(fn ($locale) => [
                'section_id' => $sectionId,
                'locale' => $locale,
                'options' => json_encode($options),
            ])->all());
        }
    }

    /**
     * The starter sections in storefront order: type code, name and options.
     *
     * @return list<array{string, string, array<string, mixed>}>
     */
    protected function sections(): array
    {
        return [
            [PlantHero::CODE, $this->text('hero.name'), [
                'heading' => $this->text('hero.heading'),
                'text' => $this->text('hero.text'),
                'button_label' => $this->text('hero.button'),
                'button_link' => '/'.PlantAttributesSeeder::PLANT_CATEGORY,
                'slides' => collect(self::HERO_PLANTS)->map(fn ($color, $key) => [
                    'sku' => PlantCatalogSeeder::SKU_PREFIX.$key,
                    'note' => $this->text('hero.notes.'.$key),
                    'image' => '',
                    'color' => $color,
                ])->values()->all(),
            ]],
            [PlantPlaces::CODE, $this->text('places.name'), [
                'heading' => $this->text('places.heading'),
                'text' => $this->text('places.text'),
                'places' => collect(['foreground', 'midground', 'background', 'floating'])->map(fn ($place) => [
                    'title' => $this->text("places.{$place}.title"),
                    'text' => $this->text("places.{$place}.text"),
                    'image' => '',
                    'link' => $this->placeLink($place),
                ])->all(),
            ]],
            [SectionTypeEnum::PRODUCT_CAROUSEL->value, $this->text('favourites.name'), [
                'title' => $this->text('favourites.heading'),
                'filters' => ['category_id' => $this->categoryId(PlantAttributesSeeder::PLANT_CATEGORY), 'sort' => 'name-asc', 'limit' => 8],
            ]],
            [TankBuilder::CODE, $this->text('builder.name'), [
                'heading' => $this->text('builder.heading'),
                'text' => $this->text('builder.text'),
                'steps' => collect(['soil' => '/aqua-soil', 'stone' => '/mountain-stone', 'wood' => '/branch-driftwood', 'plants' => '/live-plants', 'life' => ''])->map(fn ($link, $step) => [
                    'title' => $this->text("builder.{$step}.title"),
                    'text' => $this->text("builder.{$step}.text"),
                    'image' => '',
                    'link_label' => $link ? $this->text("builder.{$step}.link") : '',
                    'link' => $link,
                ])->values()->all(),
            ]],
            [TankStyles::CODE, $this->text('styles.name'), [
                'heading' => $this->text('styles.heading'),
                'text' => $this->text('styles.text'),
                'styles' => collect(['nature', 'dutch', 'iwagumi', 'nano', 'low-tech', 'high-tech'])->map(fn ($style) => [
                    'title' => $this->text("styles.{$style}.title"),
                    'text' => $this->text("styles.{$style}.text"),
                    'image' => '',
                    'link' => '/'.PlantAttributesSeeder::PLANT_CATEGORY,
                ])->all(),
            ]],
            [(new FooterLinks)->getCode(), $this->text('footer.name'), [
                'heading_1' => $this->text('footer.help'),
                'column_1' => [
                    ['url' => 'contact-us', 'title' => $this->text('footer.contact')],
                    ['url' => 'page/shipping-policy', 'title' => $this->text('footer.shipping')],
                    ['url' => 'page/return-policy', 'title' => $this->text('footer.returns')],
                ],
                'heading_2' => $this->text('footer.about'),
                'column_2' => [
                    ['url' => 'page/about-us', 'title' => $this->text('footer.story')],
                    ['url' => 'page/privacy-policy', 'title' => $this->text('footer.privacy')],
                    ['url' => 'page/terms-of-use', 'title' => $this->text('footer.terms')],
                ],
            ]],
        ];
    }

    /**
     * Link to the plant listing filtered to one place in the tank.
     */
    protected function placeLink(string $place): string
    {
        $label = trans('aquascape::app.seeders.plant-care.plant-position.options.'.$place);

        $optionId = app(AttributeRepository::class)
            ->findOneByField('code', 'plant_position')
            ?->options
            ->firstWhere('admin_name', $label)
            ?->id;

        return '/'.PlantAttributesSeeder::PLANT_CATEGORY.($optionId ? '?plant_position='.$optionId : '');
    }

    /**
     * Get the id of a category by its slug, or null when it does not exist.
     */
    protected function categoryId(string $slug): ?int
    {
        return DB::table('category_translations')->where('slug', $slug)->value('category_id');
    }

    /**
     * Translate a key under the starter sections' strings.
     */
    protected function text(string $key): string
    {
        return trans('aquascape::app.seeders.sections.'.$key);
    }
}
