<?php

use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();
});

// ============================================================================
// Search Page
// ============================================================================

it('should render the search page with the breadcrumb, the query heading and the restyled filters', function () {
    $channel = $this->createAquaVaultChannel();

    $this->getOnChannel($channel, '/search?query=tetra')
        ->assertOk()
        ->assertSee(trans('aquavault::app.listing.breadcrumb'))
        ->assertSee(trans('aquavault::app.listing.search-title', ['query' => 'tetra']))
        ->assertSee(trans('aquavault::app.listing.filters.reset'))
        ->assertSee(trans('aquavault::app.listing.toolbar.sort-by'))
        ->assertSee(trans('aquavault::app.listing.empty.browse'));
});

it('should not offer to browse all products on the page that already lists them all', function () {
    $channel = $this->createAquaVaultChannel();

    $this->getOnChannel($channel, '/search')
        ->assertOk()
        ->assertSee(trans('aquavault::app.listing.search-title-empty'))
        ->assertDontSee(trans('aquavault::app.listing.empty.browse'));
});

it('should escape a search query that carries markup or template syntax', function () {
    $channel = $this->createAquaVaultChannel();

    $this->getOnChannel($channel, '/search?query='.urlencode('<script>alert(1)</script>'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

// ============================================================================
// Category Page
// ============================================================================

it('should render a subcategory with a breadcrumb through its parent', function () {
    $channel = $this->createAquaVaultChannel();

    $parent = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Live Fish']), 'translations')
        ->create();

    $child = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Tetras']), 'translations')
        ->create(['parent_id' => $parent->id]);

    $this->getOnChannel($channel, '/'.$child->translate('en')->url_path)
        ->assertOk()
        ->assertSeeInOrder([
            trans('aquavault::app.listing.home'),
            'Live Fish',
            'Tetras',
        ])
        ->assertSee($parent->url, false)
        ->assertSee(trans('aquavault::app.listing.filters.title'));
});

it('should offer the sub-categories of a category as chips in its banner', function () {
    $channel = $this->createAquaVaultChannel();

    $parent = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Live Fish']), 'translations')
        ->create();

    foreach (['Tetras', 'Cichlids'] as $name) {
        Category::factory()
            ->has(CategoryTranslation::factory()->state(['name' => $name]), 'translations')
            ->create(['parent_id' => $parent->id]);
    }

    Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Hidden Gobies']), 'translations')
        ->create(['parent_id' => $parent->id, 'status' => 0]);

    $this->getOnChannel($channel, '/'.$parent->translate('en')->url_path)
        ->assertOk()
        ->assertSee(trans('aquavault::app.listing.shop-by-category'))
        ->assertSee('Tetras')
        ->assertSee('Cichlids')
        ->assertDontSee('Hidden Gobies');
});

it('should offer the sibling categories of a category without sub-categories, marking its own chip', function () {
    $channel = $this->createAquaVaultChannel();

    $parent = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Live Fish']), 'translations')
        ->create();

    $tetras = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Tetras']), 'translations')
        ->create(['parent_id' => $parent->id]);

    $cichlids = Category::factory()
        ->has(CategoryTranslation::factory()->state(['name' => 'Cichlids']), 'translations')
        ->create(['parent_id' => $parent->id]);

    $content = $this->getOnChannel($channel, '/'.$tetras->translate('en')->url_path)
        ->assertOk()
        ->assertSee(trans('aquavault::app.listing.shop-by-category'))
        ->assertSee($cichlids->url, false)
        ->getContent();

    expect($content)->toMatch('/href="'.preg_quote($tetras->url, '/').'"[^>]*aria-current="page"/');
});
