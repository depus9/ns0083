<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;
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

    $cart = $this->createCartWithItems('afterpay');

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect('https://portal.sandbox.afterpay.com/au/checkout/?token=tok_1');

    $pending = Cache::get('afterpay.checkout.tok_1');

    expect($pending['cart_id'])->toBe($cart->id)
        ->and((float) $pending['base_grand_total'])->toBe((float) $cart->fresh()->base_grand_total);
});

it('should bring the customer back to the cart when afterpay rejects the checkout', function () {
    Http::fake(['*' => Http::response(['errorCode' => 'invalid_object', 'message' => 'Bad'], 422)]);

    $cart = $this->createCartWithItems('afterpay');

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.checkout-failed'));
});

it('should bring the customer back when afterpay returns no checkout link', function () {
    Http::fake(['*' => Http::response(['token' => 'tok_1'])]);

    $cart = $this->createCartWithItems('afterpay');

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.checkout-failed'));

    expect(Cache::get('afterpay.checkout.tok_1'))->toBeNull();
});

it('should bring the customer back when credentials are missing', function () {
    fakeAfterpayCheckout();
    $this->setConfig('sales.payment_methods.afterpay.secret_key', '');

    $cart = $this->createCartWithItems('afterpay');

    visitAfterpayRedirect($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.provide-credentials'));

    Http::assertNothingSent();
});

it('should send the checkout amount rounded to two decimals', function () {
    fakeAfterpayCheckout();

    $cart = $this->createCartWithItems('afterpay');

    $cart->update(['base_grand_total' => 10.005]);

    Cart::setCart($cart->fresh());

    visitAfterpayRedirect($this, $cart)->assertRedirect();

    Http::assertSent(fn (Request $request) => $request['amount']['amount'] === '10.01');

    expect((float) Cache::get('afterpay.checkout.tok_1')['base_grand_total'])->toBe(10.005);
});

it('should leave shipping out for a cart without a shipping address', function () {
    fakeAfterpayCheckout();

    $cart = $this->createCartWithItems('afterpay');

    $cart->shipping_address()->delete();

    visitAfterpayRedirect($this, $cart)->assertRedirect();

    Http::assertSent(fn (Request $request) => ! array_key_exists('shipping', $request->data()));
});
