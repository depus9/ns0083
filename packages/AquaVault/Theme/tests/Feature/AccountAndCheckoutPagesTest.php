<?php

use AquaVault\Theme\Database\Seeders\AustralianStatesSeeder;
use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Core\Models\CountryState;
use Webkul\Customer\Models\Customer;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();

    core()->getDefaultChannel()->update(['theme' => SectionTableSeeder::THEME_CODE]);

    Core::clearResolvedInstance(BaseCore::class);
});

// ============================================================================
// Sign In And Register
// ============================================================================

it('should render the sign in page inside the storefront header and footer', function () {
    $this->get(route('shop.customer.session.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.header.bottom.cart-title'))
        ->assertSee(trans('aquavault::app.customers.sign-in.title'))
        ->assertSee(trans('aquavault::app.customers.sign-in.create-account'))
        ->assertSee(route('shop.customers.forgot_password.create'), false);
});

it('should render the register page inside the storefront header and footer', function () {
    $this->get(route('shop.customers.register.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.header.bottom.cart-title'))
        ->assertSee(trans('aquavault::app.customers.sign-up.title'))
        ->assertSee(trans('aquavault::app.customers.sign-up.have-account'));
});

it('should render the forgot password page inside the storefront header and footer', function () {
    $this->get(route('shop.customers.forgot_password.create'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.header.bottom.cart-title'))
        ->assertSee(trans('aquavault::app.customers.forgot-password.title'));
});

// ============================================================================
// Cart And Checkout
// ============================================================================

it('should render the cart page with the page header and the empty cart state', function () {
    $this->get(route('shop.checkout.cart.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.header.bottom.cart-title'))
        ->assertSee(trans('aquavault::app.checkout.cart.title'))
        ->assertSee(trans('aquavault::app.checkout.cart.empty-title'))
        ->assertSee(trans('aquavault::app.checkout.cart.start-shopping'));
});

// ============================================================================
// Single Country Addresses
// ============================================================================

it('should fix the address country to the only allowed country instead of offering a list', function () {
    $this->setConfig('customer.address.countries.allowed', 'AU');

    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')
        ->get(route('shop.customers.account.addresses.create'))
        ->assertOk()
        ->assertSee('country: "AU"', false)
        ->assertSee('hidden!', false)
        ->assertSee('Australia');
});

it('should keep the country list when several countries are allowed', function () {
    $this->setConfig('customer.address.countries.allowed', 'AU,NZ');

    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')
        ->get(route('shop.customers.account.addresses.create'))
        ->assertOk()
        ->assertSee('country: ""', false)
        ->assertDontSee('hidden!', false);
});

// ============================================================================
// Australian States
// ============================================================================

it('should seed the eight Australian states and territories once', function () {
    CountryState::where('country_code', 'AU')->delete();

    $this->seed(AustralianStatesSeeder::class);

    $this->seed(AustralianStatesSeeder::class);

    expect(CountryState::where('country_code', 'AU')->pluck('code')->sort()->values()->all())
        ->toBe(collect(AustralianStatesSeeder::STATES)->keys()->sort()->values()->all());
});
