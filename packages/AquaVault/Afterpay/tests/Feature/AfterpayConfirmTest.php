<?php

use AquaVault\Afterpay\Http\Controllers\AfterpayController;
use AquaVault\Afterpay\Payment\Afterpay;
use AquaVault\Afterpay\Services\AfterpayClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;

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
 * Fake an approved capture response.
 */
function fakeAfterpayCapture(): void
{
    Http::fake([
        '*' => Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']),
    ]);
}

/**
 * Seed the pending checkout the redirect step would have cached.
 */
function seedAfterpayCheckout($cart, float $offset = 0.0): void
{
    Cache::put('afterpay.checkout.tok_1', [
        'cart_id' => $cart->id,
        'base_grand_total' => (string) ((float) $cart->fresh()->base_grand_total + $offset),
    ], 10800);
}

/**
 * Open the confirm route as the owner of the given cart.
 */
function visitAfterpayConfirm($test, $cart, string $query = 'orderToken=tok_1&status=SUCCESS')
{
    Cart::setCart($cart->fresh());

    return $test->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('afterpay.confirm').'?'.$query);
}

// ============================================================================
// Confirm
// ============================================================================

it('should place a processing, invoiced order when afterpay approves the payment', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    $orders = Order::query()->where('cart_id', $cart->id)->get();

    expect($orders)->toHaveCount(1)
        ->and($orders->first()->status)->toBe('processing')
        ->and($orders->first()->invoices)->toHaveCount(1)
        ->and($orders->first()->payment->additional)->toMatchArray([
            'afterpay_order_id' => '100101',
            'afterpay_token' => 'tok_1',
            'afterpay_status' => 'CAPTURED',
        ])
        ->and($cart->fresh()->is_active)->toBeFalsy();

    $this->assertDatabaseHas('order_transactions', [
        'transaction_id' => '100101',
        'payment_method' => 'afterpay',
        'order_id' => $orders->first()->id,
        'status' => 'CAPTURED',
    ]);
});

it('should place only one order and capture once when the customer returns twice', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);

    Http::assertSentCount(1);
});

it('should not capture when the cart total changed after the checkout started', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart, 5.0);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.cart-changed'));

    Http::assertNothingSent();

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and($cart->fresh()->is_active)->toBeTruthy();
});

it('should not capture for an unknown token', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    visitAfterpayConfirm($this, $cart, 'orderToken=unknown&status=SUCCESS')
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.invalid-token'));

    Http::assertNothingSent();
});

it('should treat a confirm without success status as a cancel', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart, 'orderToken=tok_1&status=CANCELLED')
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.cancelled'));

    Http::assertNothingSent();

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
});

it('should place the order for a buy now cart', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay', ['is_active' => 0, 'is_buy_now' => 1]);

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

// ============================================================================
// Cancel
// ============================================================================

it('should bring the customer back to the cart when they cancel at afterpay', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    $this->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('afterpay.cancel'))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.cancelled'));

    Http::assertNothingSent();
});

// ============================================================================
// Concurrency
// ============================================================================

it('should not create a second order when one appeared while capturing', function () {
    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    Http::fake(function () use ($cart) {
        Order::factory()->create(['cart_id' => $cart->id]);

        return Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']);
    });

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should ask the customer to refresh when the order lock stays busy', function () {
    Http::fake();

    app()->bind(AfterpayController::class, fn () => new class(app(CartRepository::class), app(OrderRepository::class), app(OrderTransactionRepository::class), app(InvoiceRepository::class), app(Afterpay::class), app(AfterpayClient::class)) extends AfterpayController
    {
        protected int $lockWaitSeconds = 1;
    });

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    $lock = Cache::lock('afterpay.order.'.$cart->id, 120);

    $lock->get();

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.unconfirmed'));

    Http::assertNothingSent();

    $lock->release();
});
