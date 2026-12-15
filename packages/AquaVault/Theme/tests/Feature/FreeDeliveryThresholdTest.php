<?php

use AquaVault\Theme\Carriers\FreeAboveThreshold;
use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\Cart as CartModel;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;

beforeEach(function () {
    $this->setConfig('sales.carriers.free.active', 1);
});

// ============================================================================
// Carrier
// ============================================================================

it('should register the free delivery carrier that honours a threshold', function () {
    expect(config('carriers.free.class'))->toBe(FreeAboveThreshold::class);

    $fields = collect(config('core'))->firstWhere('key', 'sales.carriers.free')['fields'];

    expect(collect($fields)->where('name', 'free_above'))->toHaveCount(1);
});

it('should offer free delivery on every order when no threshold is set', function () {
    Cart::shouldReceive('getCart')->andReturn((new CartModel)->forceFill(['base_sub_total' => 5]));

    expect(FreeAboveThreshold::threshold())->toBeNull()
        ->and((new FreeAboveThreshold)->isAvailable())->toBeTrue();
});

it('should withhold free delivery from a cart below the threshold', function () {
    $this->setConfig(FreeAboveThreshold::THRESHOLD_CONFIG, '100');

    Cart::shouldReceive('getCart')->andReturn((new CartModel)->forceFill(['base_sub_total' => 99.99]));

    expect((new FreeAboveThreshold)->isAvailable())->toBeFalse();
});

it('should offer free delivery to a cart that reaches the threshold', function () {
    $this->setConfig(FreeAboveThreshold::THRESHOLD_CONFIG, '100');

    Cart::shouldReceive('getCart')->andReturn((new CartModel)->forceFill(['base_sub_total' => 100]));

    expect((new FreeAboveThreshold)->isAvailable())->toBeTrue();
});

it('should withhold free delivery when the carrier is switched off whatever the cart', function () {
    $this->setConfig('sales.carriers.free.active', 0);

    Cart::shouldReceive('getCart')->andReturn((new CartModel)->forceFill(['base_sub_total' => 500]));

    expect((new FreeAboveThreshold)->isAvailable())->toBeFalse();
});

// ============================================================================
// Mini Cart Progress
// ============================================================================

it('should give the mini cart the free delivery threshold to show progress towards', function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();

    core()->getDefaultChannel()->update(['theme' => SectionTableSeeder::THEME_CODE]);

    Core::clearResolvedInstance(BaseCore::class);

    $this->setConfig(FreeAboveThreshold::THRESHOLD_CONFIG, '100');

    $this->get(route('shop.home.index'))
        ->assertOk()
        ->assertSee('freeDeliveryFrom: 100', false)
        ->assertSee(trans('aquavault::app.checkout.cart.free-delivery.unlocked'), false);
});
