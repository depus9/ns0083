<?php

namespace AquaVault\Theme\Database\Seeders;

use AquaVault\Theme\Sections\FooterLinks;
use AquaVault\Theme\Sections\Hero;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Theme\Enums\SectionTypeEnum;
use Webkul\Theme\Sections\SectionType;

class SectionTableSeeder extends Seeder
{
    /**
     * The theme code the seeded sections belong to.
     */
    public const THEME_CODE = 'aquavault';

    /**
     * Seed the AquaVault starter sections on every channel that has none yet.
     */
    public function run(): void
    {
        $channels = DB::table('channels')->pluck('id');

        foreach ($channels as $channelId) {
            $this->seedChannel($channelId);
        }
    }

    /**
     * Seed the starter sections on one channel, leaving a channel that already has AquaVault sections alone.
     */
    protected function seedChannel(int $channelId): void
    {
        $hasSections = DB::table('theme_sections')
            ->where('channel_id', $channelId)
            ->where('theme_code', self::THEME_CODE)
            ->exists();

        if ($hasSections) {
            return;
        }

        $locales = DB::table('channel_locales')
            ->join('locales', 'locales.id', '=', 'channel_locales.locale_id')
            ->where('channel_locales.channel_id', $channelId)
            ->pluck('locales.code');

        foreach ($this->sections() as $sortOrder => $section) {
            $now = Carbon::now();

            $sectionId = DB::table('theme_sections')->insertGetId([
                'theme_code' => self::THEME_CODE,
                'type' => $section['type']->getCode(),
                'name' => trans($section['name'], [], config('app.locale')),
                'sort_order' => $sortOrder + 1,
                'status' => 1,
                'channel_id' => $channelId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('theme_section_translations')->insert(
                $locales->map(fn (string $locale) => [
                    'section_id' => $sectionId,
                    'locale' => $locale,
                    'options' => json_encode($section['type']->sanitize($section['options']($locale))),
                ])->all()
            );
        }
    }

    /**
     * The starter sections in storefront order, each with its options built for a locale.
     *
     * @return array<int, array{type: SectionType, name: string, options: \Closure(string): array<string, mixed>}>
     */
    protected function sections(): array
    {
        return [
            [
                'type' => app(Hero::class),
                'name' => 'aquavault::app.seeders.sections.hero.name',
                'options' => fn (string $locale) => [
                    'eyebrow' => $this->trans('hero.eyebrow', $locale),
                    'heading' => $this->trans('hero.heading', $locale),
                    'heading_highlight' => $this->trans('hero.heading-highlight', $locale),
                    'text' => $this->trans('hero.text', $locale),
                    'primary_button_label' => $this->trans('hero.primary-button', $locale),
                    'primary_button_link' => '/search',
                    'secondary_button_label' => $this->trans('hero.secondary-button', $locale),
                    'secondary_button_link' => '/search?new=1&sort=created_at-desc',
                    'highlights' => collect(['packed', 'arrival', 'dispatch'])->map(fn ($key) => [
                        'title' => $this->trans("hero.highlights.{$key}-title", $locale),
                        'text' => $this->trans("hero.highlights.{$key}-text", $locale),
                    ])->all(),
                    'category_count' => Hero::DEFAULT_CATEGORY_COUNT,
                    'background_image' => '',
                    'slides' => [],
                ],
            ], [
                'type' => $this->coreType(SectionTypeEnum::PRODUCT_CAROUSEL),
                'name' => 'aquavault::app.seeders.sections.best-sellers.name',
                'options' => fn (string $locale) => [
                    'title' => $this->trans('best-sellers.title', $locale),
                    'filters' => ['featured' => 1, 'sort' => 'name-asc', 'limit' => 12],
                ],
            ], [
                'type' => $this->coreType(SectionTypeEnum::CATEGORY_CAROUSEL),
                'name' => 'aquavault::app.seeders.sections.categories.name',
                'options' => fn (string $locale) => [
                    'filters' => ['parent_id' => 1, 'sort' => 'asc', 'limit' => 12],
                ],
            ], [
                'type' => $this->coreType(SectionTypeEnum::PRODUCT_CAROUSEL),
                'name' => 'aquavault::app.seeders.sections.new-arrivals.name',
                'options' => fn (string $locale) => [
                    'title' => $this->trans('new-arrivals.title', $locale),
                    'filters' => ['new' => 1, 'sort' => 'created_at-desc', 'limit' => 12],
                ],
            ], [
                'type' => $this->coreType(SectionTypeEnum::SERVICES_CONTENT),
                'name' => 'aquavault::app.seeders.sections.services.name',
                'options' => fn (string $locale) => [
                    'services' => [
                        $this->service('live-arrival', 'icon-support', $locale),
                        $this->service('delivery', 'icon-truck', $locale),
                        $this->service('checkout', 'icon-dollar-sign', $locale),
                        $this->service('stock', 'icon-product', $locale),
                    ],
                ],
            ], [
                'type' => app(FooterLinks::class),
                'name' => 'aquavault::app.seeders.sections.footer.name',
                'options' => fn (string $locale) => [
                    'heading_1' => $this->trans('footer.help', $locale),
                    'column_1' => [
                        $this->link('contact-us', 'contact-us', $locale),
                        $this->link('page/shipping-policy', 'shipping-policy', $locale),
                        $this->link('page/return-policy', 'return-policy', $locale),
                        $this->link('page/customer-service', 'customer-service', $locale),
                    ],
                    'heading_2' => $this->trans('footer.about', $locale),
                    'column_2' => [
                        $this->link('page/about-us', 'about-us', $locale),
                        $this->link('page/privacy-policy', 'privacy-policy', $locale),
                        $this->link('page/terms-of-use', 'terms-of-use', $locale),
                    ],
                ],
            ],
        ];
    }

    /**
     * One store promise for the services strip.
     *
     * @return array{title: string, description: string, service_icon: string}
     */
    protected function service(string $key, string $icon, string $locale): array
    {
        return [
            'title' => $this->trans("services.{$key}-title", $locale),
            'description' => $this->trans("services.{$key}-description", $locale),
            'service_icon' => $icon,
        ];
    }

    /**
     * One footer link.
     *
     * @return array{url: string, title: string}
     */
    protected function link(string $url, string $key, string $locale): array
    {
        return [
            'url' => $url,
            'title' => $this->trans("footer.{$key}", $locale),
        ];
    }

    /**
     * Resolve a core section type to the class that handles it.
     */
    protected function coreType(SectionTypeEnum $type): SectionType
    {
        return app($type->getClassName());
    }

    /**
     * Translate a key under the seeder's section strings.
     */
    protected function trans(string $key, string $locale): string
    {
        return trans("aquavault::app.seeders.sections.{$key}", [], $locale);
    }
}
