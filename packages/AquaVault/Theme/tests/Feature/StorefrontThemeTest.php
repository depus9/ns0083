<?php

use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use AquaVault\Theme\Sections\Hero;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Theme\Enums\SectionTypeEnum;
use Webkul\Theme\Models\Section;

use function Pest\Laravel\seed;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();
});

// ============================================================================
// Starter Sections
// ============================================================================

it('should seed the starter sections in storefront order on a channel that has none', function () {
    $channel = $this->createAquaVaultChannel();

    seed(SectionTableSeeder::class);

    $sections = Section::query()
        ->where('channel_id', $channel->id)
        ->where('theme_code', SectionTableSeeder::THEME_CODE)
        ->orderBy('sort_order')
        ->get();

    expect($sections->pluck('type')->all())->toBe([
        Hero::CODE,
        SectionTypeEnum::PRODUCT_CAROUSEL->value,
        SectionTypeEnum::CATEGORY_CAROUSEL->value,
        SectionTypeEnum::PRODUCT_CAROUSEL->value,
        SectionTypeEnum::SERVICES_CONTENT->value,
        SectionTypeEnum::FOOTER_LINKS->value,
    ]);

    expect($sections->first()->translate('en')->options)
        ->heading->toBe(trans('aquavault::app.seeders.sections.hero.heading'))
        ->primary_button_link->toBe('/search');
});

it('should leave a channel that already has AquaVault sections untouched when seeded again', function () {
    $channel = $this->createAquaVaultChannel();

    seed(SectionTableSeeder::class);

    seed(SectionTableSeeder::class);

    expect(Section::query()
        ->where('channel_id', $channel->id)
        ->where('theme_code', SectionTableSeeder::THEME_CODE)
        ->count())->toBe(6);
});

// ============================================================================
// Hero Section
// ============================================================================

it('should clear button and slide links whose scheme could run script', function () {
    $options = app(Hero::class)->sanitize([
        'primary_button_link' => 'javascript:alert(1)',
        'secondary_button_link' => '/search?new=1',
        'slides' => [
            ['image' => 'theme/1/slide.png', 'link' => ' JaVaScRiPt:alert(1)'],
            ['image' => 'theme/1/other.png', 'link' => 'https://example.com/fish'],
        ],
    ]);

    expect($options['primary_button_link'])->toBe('')
        ->and($options['secondary_button_link'])->toBe('/search?new=1')
        ->and($options['slides'][0]['link'])->toBe('')
        ->and($options['slides'][1]['link'])->toBe('https://example.com/fish');
});

it('should show the uploaded slides in place of the default illustrations', function () {
    $channel = $this->createAquaVaultChannel();

    seed(SectionTableSeeder::class);

    $hero = Section::query()
        ->where('channel_id', $channel->id)
        ->where('type', Hero::CODE)
        ->firstOrFail();

    $translation = $hero->translate('en');

    $translation->options = array_merge($translation->options, [
        'slides' => [
            ['image' => 'theme/'.$hero->id.'/guppies.webp', 'badge' => 'Staff pick', 'caption' => 'Fancy guppies', 'highlight' => '', 'link' => ''],
        ],
    ]);

    $translation->save();

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee('guppies.webp', false)
        ->assertSee('Fancy guppies')
        ->assertDontSee('build/assets/slide-1-', false);
});

it('should show the hero highlights and category shortcuts, with the store promises once beneath', function () {
    $channel = $this->createAquaVaultChannel();

    $category = Category::factory()->has(CategoryTranslation::factory(), 'translations')->create(['parent_id' => $channel->root_category_id]);

    seed(SectionTableSeeder::class);

    $content = $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee(trans('aquavault::app.seeders.sections.hero.heading-highlight'))
        ->assertSee(trans('aquavault::app.seeders.sections.hero.highlights.arrival-title'))
        ->assertSee(trans('aquavault::app.sections.hero.shortcuts'))
        ->assertSee(url($category->slug), false)
        ->getContent();

    expect(substr_count($content, trans('aquavault::app.seeders.sections.services.live-arrival-title')))->toBe(1)
        ->and(strpos($content, trans('aquavault::app.seeders.sections.services.live-arrival-title')))
        ->toBeLessThan(strpos($content, 'v-products-carousel'));
});

it('should leave out the category shortcuts when the hero asks for none', function () {
    $channel = $this->createAquaVaultChannel();

    Category::factory()->has(CategoryTranslation::factory(), 'translations')->create(['parent_id' => $channel->root_category_id]);

    seed(SectionTableSeeder::class);

    $translation = Section::query()
        ->where('channel_id', $channel->id)
        ->where('type', Hero::CODE)
        ->firstOrFail()
        ->translate('en');

    $translation->options = array_merge($translation->options, ['category_count' => 0]);

    $translation->save();

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertDontSee(trans('aquavault::app.sections.hero.shortcuts'));
});

// ============================================================================
// Storefront
// ============================================================================

it('should render the compact header for scrolling, with the full header no longer sticky', function () {
    $channel = $this->createAquaVaultChannel();

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee('<v-av-compact-header>', false)
        ->assertSee('id="v-av-compact-header-template"', false)
        ->assertSee('class="av-compact-header"', false)
        ->assertDontSee('<header class="sticky', false);
});

it('should attach search suggestions to the desktop, mobile and compact search boxes', function () {
    $channel = $this->createAquaVaultChannel();

    $content = $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee('id="v-av-search-suggest-template"', false)
        ->assertSee(trans('aquavault::app.search.suggest.searching'))
        ->getContent();

    expect(substr_count($content, '<v-av-search-suggest '))->toBe(3);
});

it('should render the home page with the AquaVault assets, header and seeded sections', function () {
    $channel = $this->createAquaVaultChannel();

    seed(SectionTableSeeder::class);

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee('themes/shop/aquavault/build/assets/app-', false)
        ->assertDontSee('themes/shop/default/build/assets/app-', false)
        ->assertSee(trans('aquavault::app.header.bottom.search-placeholder'))
        ->assertSee(trans('aquavault::app.header.bottom.wishlist-title'))
        ->assertSee(trans('aquavault::app.seeders.sections.hero.heading'))
        ->assertSee('build/assets/slide-1-', false)
        ->assertSee(trans('aquavault::app.seeders.sections.services.live-arrival-title'))
        ->assertSee(trans('aquavault::app.seeders.sections.footer.shipping-policy'));
});

it('should keep the default theme on a channel that does not run AquaVault', function () {
    $channel = $this->createAquaVaultChannel('default', 'http://default-theme.test');

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSee('themes/shop/default/build/assets/app-', false)
        ->assertDontSee(trans('aquavault::app.header.bottom.search-placeholder'));
});
