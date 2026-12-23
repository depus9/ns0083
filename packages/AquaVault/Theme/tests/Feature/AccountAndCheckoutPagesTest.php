<?php

use AquaVault\Theme\Database\Seeders\AustralianStatesSeeder;
use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Core\Models\CountryState;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerAddress;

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
// Address Fields
// ============================================================================

it('should not ask for a company name or VAT ID when adding an address', function () {
    $this->actingAs(Customer::factory()->create(), 'customer')
        ->get(route('shop.customers.account.addresses.create'))
        ->assertOk()
        ->assertSee('name="first_name"', false)
        ->assertDontSee('name="company_name"', false)
        ->assertDontSee('name="vat_id"', false);
});

it('should not ask for a company name or VAT ID when editing an address', function () {
    $customer = Customer::factory()->create();

    $address = CustomerAddress::factory()->create(['customer_id' => $customer->id]);

    $this->actingAs($customer, 'customer')
        ->get(route('shop.customers.account.addresses.edit', $address->id))
        ->assertOk()
        ->assertSee('name="first_name"', false)
        ->assertDontSee('name="company_name"', false)
        ->assertDontSee('name="vat_id"', false);
});

it('should not ask for a company name or VAT ID at checkout', function () {
    $product = $this->createSimpleProduct();

    $this->actingAs(Customer::factory()->create(), 'customer');

    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
        'is_buy_now' => 0,
    ])->assertOk();

    $this->get(route('shop.checkout.onepage.index'))
        ->assertOk()
        ->assertSee("controlName + '.first_name'", false)
        ->assertDontSee("controlName + '.company_name'", false)
        ->assertDontSee("controlName + '.vat_id'", false);
});

it('should save an address without a company name or VAT ID', function () {
    $this->setConfig('customer.address.countries.allowed', 'AU');

    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')
        ->post(route('shop.customers.account.addresses.store'), [
            'first_name' => 'Sam',
            'last_name' => 'Reef',
            'email' => 'sam@example.com',
            'address' => ['1 Coral Street'],
            'country' => 'AU',
            'state' => 'NSW',
            'city' => 'Sydney',
            'postcode' => '2000',
            'phone' => '0400000000',
        ])
        ->assertRedirect(route('shop.customers.account.addresses.index'));

    $this->assertDatabaseHas('addresses', [
        'customer_id' => $customer->id,
        'first_name' => 'Sam',
        'company_name' => null,
        'vat_id' => null,
    ]);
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
