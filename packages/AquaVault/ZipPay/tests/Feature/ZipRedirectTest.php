<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Core\Models\Currency;
use Webkul\Customer\Models\Customer;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.zip.active' => '1',
        'sales.payment_methods.zip.api_key' => 'K1',
        'sales.payment_methods.zip.sandbox' => '1',
    ]);

    Cache::flush();
});

/**
 * Fake a successful checkout creation response.
 */
function fakeZipCheckout(): void
{
    Http::fake(['*' => Http::response(['id' => 'co_1', 'uri' => 'https://sandbox.zip.co/checkout/co_1', 'state' => 'created'])]);
}

/**
 * Create a customer cart in AUD, on a channel whose base currency is AUD, ready to pay with Zip.
 */
function zipReadyCart($test, string $paymentMethod = 'zip')
{
    $currency = Currency::query()->firstOrCreate(['code' => 'AUD'], ['name' => 'Australian Dollar', 'symbol' => '$']);

    $channel = core()->getCurrentChannel();

    $channel->update(['base_currency_id' => $currency->id]);

    $channel->currencies()->syncWithoutDetaching([$currency->id]);

    app()->forgetInstance(BaseCore::class);

    Core::clearResolvedInstance(BaseCore::class);

    return $test->createCartWithItems($paymentMethod, [
        'cart_currency_code' => 'AUD',
        'base_currency_code' => 'AUD',
    ]);
}

/**
 * Open the redirect route as the owner of the given cart.
 */
function visitZipRedirect($test, $cart)
{
    return $test->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('zip.redirect'));
}

// ============================================================================
// Redirect
// ============================================================================

it('should send the customer to zip to approve their cart', function () {
    fakeZipCheckout();

    $cart = zipReadyCart($this);

    visitZipRedirect($this, $cart)->assertRedirect('https://sandbox.zip.co/checkout/co_1');

    $pending = Cache::get('zip.checkout.co_1');

    expect($pending['cart_id'])->toBe($cart->id)
        ->and((float) $pending['base_grand_total'])->toBe((float) $cart->fresh()->base_grand_total);
});

it('should bring the customer back to the cart when zip rejects the checkout', function () {
    Http::fake(['*' => Http::response(['code' => 'validation_error', 'message' => 'Bad'], 400)]);

    $cart = zipReadyCart($this);

    visitZipRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.checkout-failed'));
});

it('should bring the customer back when zip returns no checkout link', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = zipReadyCart($this);

    visitZipRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.checkout-failed'));

    expect(Cache::get('zip.checkout.co_1'))->toBeNull();
});

it('should bring the customer back when the api key is missing', function () {
    fakeZipCheckout();

    $this->setConfig('sales.payment_methods.zip.api_key', '');

    $cart = zipReadyCart($this);

    visitZipRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.provide-credentials'));

    Http::assertNothingSent();
});

it('should not send a cart paying by another method to zip', function () {
    fakeZipCheckout();

    $cart = zipReadyCart($this, 'cashondelivery');

    visitZipRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.not-available'));

    Http::assertNothingSent();
});

it('should not send a cart above the maximum order total to zip', function () {
    fakeZipCheckout();

    $this->setConfig('sales.payment_methods.zip.maximum_order', '0.50');

    $cart = zipReadyCart($this);

    visitZipRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.not-available'));

    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/checkouts'));
});
