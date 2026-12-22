<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Core\Models\Currency;
use Webkul\Customer\Models\Customer;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.afterpay.active' => '1',
        'sales.payment_methods.afterpay.merchant_id' => 'M1',
        'sales.payment_methods.afterpay.secret_key' => 'S1',
        'sales.payment_methods.afterpay.sandbox' => '1',
    ]);

    Cache::flush();
});

/**
 * Fake a successful checkout creation response.
 */
function fakeAfterpayCheckout(): void
{
    Http::fake([
        '*' => Http::response([
            'token' => 'tok_1',
            'expires' => '2026-12-22T10:00:00Z',
            'redirectCheckoutUrl' => 'https://portal.sandbox.afterpay.com/au/checkout/?token=tok_1',
        ]),
    ]);
}

/**
 * Create a customer cart in AUD, on a channel whose base currency is AUD, ready to pay with Afterpay.
 */
function afterpayReadyCart($test, string $paymentMethod = 'afterpay')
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
function visitAfterpayRedirect($test, $cart)
{
    return $test->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('afterpay.redirect'));
}

// ============================================================================
// Redirect
// ============================================================================

it('should send the customer to afterpay to approve their cart', function () {
    fakeAfterpayCheckout();

    $cart = afterpayReadyCart($this);

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect('https://portal.sandbox.afterpay.com/au/checkout/?token=tok_1');

    $pending = Cache::get('afterpay.checkout.tok_1');

    expect($pending['cart_id'])->toBe($cart->id)
        ->and((float) $pending['base_grand_total'])->toBe((float) $cart->fresh()->base_grand_total);
});

it('should bring the customer back to the cart when afterpay rejects the checkout', function () {
    Http::fake(['*' => Http::response(['errorCode' => 'invalid_object', 'message' => 'Bad'], 422)]);

    $cart = afterpayReadyCart($this);

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.checkout-failed'));
});

it('should bring the customer back when afterpay returns no checkout link', function () {
    Http::fake(['*' => Http::response(['token' => 'tok_1'])]);

    $cart = afterpayReadyCart($this);

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.checkout-failed'));

    expect(Cache::get('afterpay.checkout.tok_1'))->toBeNull();
});

it('should bring the customer back when credentials are missing', function () {
    fakeAfterpayCheckout();
    $this->setConfig('sales.payment_methods.afterpay.secret_key', '');

    $cart = afterpayReadyCart($this);

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.provide-credentials'));

    Http::assertNothingSent();
});

it('should send the checkout amount rounded to two decimals', function () {
    fakeAfterpayCheckout();

    $cart = afterpayReadyCart($this);

    $cart->update(['base_grand_total' => 10.005]);

    Cart::setCart($cart->fresh());

    visitAfterpayRedirect($this, $cart)->assertRedirect();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkouts')
        && $request['amount']['amount'] === '10.01');

    expect((float) Cache::get('afterpay.checkout.tok_1')['base_grand_total'])->toBe(10.005);
});

it('should leave shipping out for a cart without a shipping address', function () {
    fakeAfterpayCheckout();

    $cart = afterpayReadyCart($this);

    $cart->shipping_address()->delete();

    visitAfterpayRedirect($this, $cart)->assertRedirect();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkouts')
        && ! array_key_exists('shipping', $request->data()));
});

it('should not send a cart paying by another method to afterpay', function () {
    fakeAfterpayCheckout();

    $cart = afterpayReadyCart($this, 'cashondelivery');

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.not-available'));

    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkouts'));
});

it('should not send a cart outside the afterpay limits to afterpay', function () {
    Http::fake([
        '*/v2/configuration' => Http::response([
            'minimumAmount' => ['amount' => '1.00', 'currency' => 'AUD'],
            'maximumAmount' => ['amount' => '0.50', 'currency' => 'AUD'],
        ]),
        '*' => Http::response([
            'token' => 'tok_1',
            'expires' => '2026-12-22T10:00:00Z',
            'redirectCheckoutUrl' => 'https://portal.sandbox.afterpay.com/au/checkout/?token=tok_1',
        ]),
    ]);

    $cart = afterpayReadyCart($this);

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.not-available'));

    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkouts'));
});
