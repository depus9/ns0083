<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Category\Models\Category;

use function Pest\Laravel\getJson;

// ============================================================================
// Admin Category Listing
// ============================================================================

it('should show the logo column first and hide the id column', function () {
    $this->loginAsAdmin();

    $columns = getJson(route('admin.catalog.categories.index'), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->json('columns');

    expect($columns[0]['index'])->toBe('logo_path')
        ->and($columns[0]['visibility'])->toBeTrue()
        ->and(collect($columns)->firstWhere('index', 'category_id')['visibility'])->toBeFalse();
});

it('should render the category logo as an escaped thumbnail with working row actions', function () {
    $category = Category::factory()->hasTranslations()->create([
        'logo_path' => 'category/1/logo "quoted".png',
    ]);

    $this->loginAsAdmin();

    $response = getJson(route('admin.catalog.categories.index', [
        'filters' => ['category_id' => [$category->id]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])->assertOk();

    expect($response->json('records.0.category_id'))->toBe($category->id)
        ->and($response->json('records.0.logo_path'))->toContain('<img src="'.e(Storage::url('category/1/logo "quoted".png')).'"')
        ->and($response->json('records.0.logo_path'))->not->toContain('"quoted"')
        ->and(collect($response->json('records.0.actions'))->pluck('url'))->toContain(route('admin.catalog.categories.edit', $category->id));
});

it('should render a placeholder when a category has no logo', function () {
    $category = Category::factory()->hasTranslations()->create(['logo_path' => null]);

    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.index', [
        'filters' => ['category_id' => [$category->id]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.logo_path', fn (string $html) => ! str_contains($html, '<img') && str_contains($html, '<span'));
});
